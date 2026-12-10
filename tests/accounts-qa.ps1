param(
    [Parameter(Mandatory)][string]$BaseUrl,
    [Parameter(Mandatory)][string]$StaffOneEmail,
    [Parameter(Mandatory)][string]$StaffTwoEmail
)
$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/') + '/'
if (!$env:HOTEL_TEST_ADMIN_PASSWORD -or !$env:HOTEL_TEST_SECOND_ADMIN_PASSWORD) {
    throw 'Supply the two disposable staff passwords through the test environment.'
}

function Get-QaPage($Session, [string]$Path) {
    (Invoke-WebRequest -Uri ($BaseUrl + $Path) -WebSession $Session).Content
}

function Get-QaField([string]$Html, [string]$Name) {
    $match = [regex]::Match($Html, 'name="' + [regex]::Escape($Name) + '" value="([^"]+)"')
    if (!$match.Success) { throw "Missing $Name field." }
    $match.Groups[1].Value
}

function Assert-QaText([string]$Html, [string]$Text) {
    if (!$Html.Contains($Text)) { throw "Expected response text: $Text" }
}

function Send-Qa($Session, [string]$Path, [hashtable]$Data, [int]$Status = 200) {
    $response = Invoke-WebRequest -Uri ($BaseUrl + $Path) -WebSession $Session -Method Post -Body $Data -SkipHttpErrorCheck
    if ($response.StatusCode -ne $Status) { throw "Expected HTTP $Status at $Path, got $($response.StatusCode)." }
    $response.Content
}

function Open-QaStaff([string]$Email, [string]$Password) {
    $session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $csrf = Get-QaField (Get-QaPage $session 'staff-login.php') 'csrf'
    $desk = Send-Qa $session 'staff-login.php' @{csrf=$csrf;email=$Email;password=$Password}
    Assert-QaText $desk 'Active reservations'
    $session
}

function Open-QaGuest([string]$LastName, [string]$Contact) {
    $session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $csrf = Get-QaField (Get-QaPage $session 'register.php') 'csrf'
    $password = [guid]::NewGuid().ToString('N')
    $email = "qa-$($LastName.ToLowerInvariant())-$runId@example.test"
    $created = Send-Qa $session 'register.php' @{
        csrf=$csrf;first_name='QA';last_name=$LastName;email=$email;phone=$Contact;password=$password;password_confirm=$password
    }
    Assert-QaText $created 'No reservations to show.'
    Assert-QaText $created "QA $LastName"

    $session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $csrf = Get-QaField (Get-QaPage $session 'signin.php') 'csrf'
    $signedIn = Send-Qa $session 'signin.php' @{csrf=$csrf;email=$email;password=$password}
    Assert-QaText $signedIn "QA $LastName · Guest"
    @{session=$session;email=$email;password=$password}
}

function Get-QaBooking($Session, [string]$Arrival, [string]$Departure, [int]$Party, [string]$Room) {
    $page = Get-QaPage $Session "booking.php?availability=1&arrival=$Arrival&departure=$Departure&party_size=$Party"
    $match = [regex]::Match($page, 'name="room_id" value="(\d+)"[^>]*aria-label="Select room ' + [regex]::Escape($Room) + '"')
    if (!$match.Success) { throw "Room $Room was not selectable." }
    @{
        csrf=(Get-QaField $page 'csrf');action='book';arrival=$Arrival;departure=$Departure;party_size=$Party
        availability_proof=(Get-QaField $page 'availability_proof');room_id=$match.Groups[1].Value
    }
}

function Book-Qa($Session, [hashtable]$Booking) {
    $page = Send-Qa $Session 'booking.php' $Booking
    $match = [regex]::Match($page, 'Reservation #(\d+) created')
    if (!$match.Success) { throw 'Reservation did not create.' }
    [int]$match.Groups[1].Value
}

function Set-QaStatus($Session, [int]$Id, [string]$Status, [string]$Expected) {
    $csrf = Get-QaField (Get-QaPage $Session 'reservations.php') 'csrf'
    Assert-QaText (Send-Qa $Session 'reservations.php' @{csrf=$csrf;action='status';id=$Id;status=$Status}) $Expected
}

function Add-QaPayment($Session, [int]$Reservation, [string]$Amount, [string]$Method, [string]$Outcome, [string]$Expected) {
    $payments = Get-QaPage $Session 'payments.php'
    $data = @{csrf=(Get-QaField $payments 'csrf');action='payment';reservation_id=$Reservation;amount=$Amount
        method=$Method;outcome=$Outcome;request_token=(Get-QaField $payments 'request_token')}
    Assert-QaText (Send-Qa $Session 'payments.php' $data) $Expected
}

$runId = [guid]::NewGuid().ToString('N').Substring(0,8)
$staffOne = Open-QaStaff $StaffOneEmail $env:HOTEL_TEST_ADMIN_PASSWORD
$staffTwo = Open-QaStaff $StaffTwoEmail $env:HOTEL_TEST_SECOND_ADMIN_PASSWORD
Assert-QaText (Get-QaPage $staffOne 'audit.php') 'Reservation activity'
Assert-QaText (Get-QaPage $staffTwo 'guests.php') 'Guest directory'

$dates = (0..5 | ForEach-Object { [DateTime]::UtcNow.AddHours(8).Date.AddDays($_).ToString('yyyy-MM-dd') })
$solo = Open-QaGuest 'Solo' '09171234001'
$cancel = Open-QaGuest 'Cancel' '09171234002'
$adjacent = Open-QaGuest 'Adjacent' '09171234003'
$family = Open-QaGuest 'Family' '09171234004'
Write-Output 'PASS Four guest registrations and separate email-and-password sign-ins.'

$soloId = Book-Qa $solo.session (Get-QaBooking $solo.session $dates[0] $dates[2] 1 '104')
Add-QaPayment $solo.session $soloId '3600.00' 'card' 'success' 'Mock payment recorded.'
Assert-QaText (Get-QaPage $solo.session 'payments.php') 'No reservations have a balance to pay.'
Set-QaStatus $staffOne $soloId 'confirmed' 'updated to confirmed.'
Set-QaStatus $staffTwo $soloId 'checked_in' 'updated to checked in.'
Assert-QaText (Get-QaPage $staffOne 'rooms.php?q=104&status=occupied') '1 room found'
Set-QaStatus $staffOne $soloId 'checked_out' 'updated to checked out.'
$reference = 'R-{0:0000}' -f $soloId
Assert-QaText (Get-QaPage $staffTwo "reservations.php?q=$reference&status=checked_out") ('id="reservation-' + $soloId + '"')
Write-Output "PASS QA Solo #$soloId fully paid, confirmed by staff 1, checked in by staff 2, checked out by staff 1, then found by displayed reference."

$cancelBooking = Get-QaBooking $cancel.session $dates[1] $dates[3] 2 '105'
$overlap = Get-QaBooking $adjacent.session $dates[2] $dates[4] 2 '105'
$cancelId = Book-Qa $cancel.session $cancelBooking
Assert-QaText (Send-Qa $adjacent.session 'booking.php' $overlap) 'already reserved'
$adjacentId = Book-Qa $adjacent.session (Get-QaBooking $adjacent.session $dates[3] $dates[5] 2 '105')
Set-QaStatus $staffTwo $cancelId 'confirmed' 'updated to confirmed.'
Set-QaStatus $cancel.session $cancelId 'cancelled' 'updated to cancelled.'
Assert-QaText (Get-QaPage $cancel.session 'reservations.php') 'CANCELLED'
Set-QaStatus $adjacent.session $cancelId 'cancelled' 'You can only cancel your own reservations.'
[void](Get-QaBooking $cancel.session $dates[1] $dates[3] 2 '105')
if ((Get-QaPage $adjacent.session 'reservations.php').Contains('id="reservation-' + $cancelId + '"')) {
    throw 'Guest saw another guest reservation.'
}
Write-Output "PASS QA Cancel #$cancelId cancelled own confirmed booking and released room 105."
Write-Output "PASS QA Adjacent #$adjacentId rejected an overlapping stay, booked the same room at the departure boundary, and could not cancel another guest's reservation."

$familySearch = Get-QaPage $family.session "booking.php?availability=1&arrival=$($dates[1])&departure=$($dates[3])&party_size=5"
if ($familySearch.Contains('aria-label="Select room 104"') -or $familySearch.Contains('aria-label="Select room 108"')) {
    throw 'Family availability included an undersized or maintenance room.'
}
$familyId = Book-Qa $family.session (Get-QaBooking $family.session $dates[1] $dates[3] 5 '302')
Add-QaPayment $family.session $familyId '500.00' 'bank_transfer' 'failed' 'Mock payment failure recorded.'
Assert-QaText (Get-QaPage $family.session 'payments.php') 'PHP 7,800.00 due'
Add-QaPayment $family.session $familyId '500.00' 'cash' 'success' 'Mock payment recorded.'
Assert-QaText (Get-QaPage $family.session 'payments.php') 'PHP 7,300.00 due'
foreach ($path in 'guests.php','audit.php') {
    $response = Invoke-WebRequest -Uri ($BaseUrl + $path) -WebSession $family.session -SkipHttpErrorCheck
    if ($response.StatusCode -ne 403) { throw "Guest accessed $path." }
}
Assert-QaText (Get-QaPage $staffTwo 'payments.php') 'QA Family'
Write-Output "PASS QA Family #$familyId booked for five, recorded failed and partial mock payments, and was blocked from staff pages."

$wrongPortal = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
$csrf = Get-QaField (Get-QaPage $wrongPortal 'signin.php') 'csrf'
Assert-QaText (Send-Qa $wrongPortal 'signin.php' @{csrf=$csrf;email=$StaffOneEmail;password=$env:HOTEL_TEST_ADMIN_PASSWORD}) 'Staff accounts sign in on the staff sign-in page.'
$csrf = Get-QaField (Get-QaPage $wrongPortal 'staff-login.php') 'csrf'
Assert-QaText (Send-Qa $wrongPortal 'staff-login.php' @{csrf=$csrf;email=$solo.email;password=$solo.password}) 'This sign-in is for hotel staff only.'
foreach ($login in @(@{path='signin.php';email=$solo.email}, @{path='staff-login.php';email=$StaffOneEmail})) {
    $page = Get-QaPage $wrongPortal $login.path
    if ($page -match 'name="(first_name|last_name|phone)"') {
        throw "Registration fields appeared on $($login.path)."
    }
    $csrf = Get-QaField $page 'csrf'
    Assert-QaText (Send-Qa $wrongPortal $login.path @{csrf=$csrf;email=$login.email;password=[guid]::NewGuid().ToString('N')}) 'Email or password is incorrect.'
}
Write-Output 'PASS Two independent staff accounts, email-and-password forms, role checks, and incorrect-password rejection.'
