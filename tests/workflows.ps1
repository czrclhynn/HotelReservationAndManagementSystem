param([string]$BaseUrl = 'http://127.0.0.1:8080/', [string]$AdminEmail = 'desk@example.test')

$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/') + '/'
$session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()

function Require-Text([string]$Page, [string]$Expected) {
    if (!$Page.Contains($Expected)) { throw "Expected page content: $Expected" }
}

function Read-Page([string]$Route = '') {
    (Invoke-WebRequest -Uri ($BaseUrl + $Route) -WebSession $session).Content
}

function Send-Form([hashtable]$Fields, [string]$Expected) {
    $Fields.csrf ??= $script:csrf
    $route = @{guest='guests.php'; room='rooms.php'; room_type='rooms.php'; book='booking.php'; status='reservations.php'; payment='payments.php'}[$Fields.action]
    $response = (Invoke-WebRequest -Uri ($BaseUrl + $route) -WebSession $session -Method Post -Body $Fields).Content
    Require-Text $response $Expected
    return $response
}

function Find-Id([string]$Page, [string]$Label) {
    $match = [regex]::Match($Page, '<option value="(\d+)"(?: selected)?>' + [regex]::Escape($Label))
    if (!$match.Success) { throw "No option found for $Label" }
    return $match.Groups[1].Value
}

function Find-Booking([string]$Page) {
    $match = [regex]::Match($Page, 'Reservation #(\d+) created')
    if (!$match.Success) { throw 'Could not read the new reservation ID.' }
    return $match.Groups[1].Value
}

function Check-Stay([string]$Arrival, [string]$Departure, [string]$PartySize) {
    Read-Page "booking.php?availability=1&arrival=$Arrival&departure=$Departure&party_size=$PartySize"
}

function Checked-Booking([string]$Arrival, [string]$Departure, [string]$PartySize) {
    $page = Check-Stay $Arrival $Departure $PartySize
    $proof = [regex]::Match($page, 'name="availability_proof" value="([a-f0-9]+)"').Groups[1].Value
    if (!$proof) { throw 'The availability check did not produce a reservation form.' }
    return @{
        action = 'book'; guest_id = $script:guestId; room_id = $script:roomId
        arrival = $Arrival; departure = $Departure; party_size = $PartySize; availability_proof = $proof
    }
}

$ref = [guid]::NewGuid().ToString('N').Substring(0,8)
$homePage = Read-Page
Require-Text $homePage 'A warm welcome starts here.'
Require-Text $homePage 'View all rooms'
if ($homePage.Contains('method="post"')) { throw 'The home page unexpectedly contains a management form.' }
$searchPage = Read-Page 'rooms.php?q=LuXuRy+202'
Require-Text $searchPage 'Luxury Room'
Require-Text $searchPage 'Room 202'
if ($searchPage.Contains('Standard Room')) { throw 'Room search returned a non-matching package.' }
Require-Text (Read-Page 'rooms.php?q=unmatched') '0 rooms found'
Require-Text (Read-Page 'booking.php') 'Check availability to see matching rooms'
$login = Read-Page 'account.php'
$loginToken = [regex]::Match($login, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
if (!$env:HOTEL_TEST_ADMIN_PASSWORD) { throw 'Set HOTEL_TEST_ADMIN_PASSWORD for the disposable admin account.' }
$login = (Invoke-WebRequest -Uri (${BaseUrl} + 'account.php') -WebSession $session -Method Post -Body @{
    action='login'; csrf=$loginToken; email=$AdminEmail; password=$env:HOTEL_TEST_ADMIN_PASSWORD
}).Content
Require-Text $login 'Recent reservation activity'
Require-Text (Read-Page 'reservations.php') 'Recent reservation activity'
Require-Text (Read-Page 'rooms.php') 'Room directory'
$page = Read-Page 'guests.php'
$script:csrf = [regex]::Match($page, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
if (!$script:csrf) { throw 'Missing CSRF field. Check app setup.' }
Write-Output 'PASS Home, booking, reservations, rooms and guests load directly.'

$today = [DateTime]::UtcNow.AddHours(8)
$arrival = $today.ToString('yyyy-MM-dd')
$departure = $today.AddDays(2).ToString('yyyy-MM-dd')
$nextDeparture = $today.AddDays(3).ToString('yyyy-MM-dd')

$guest = @{action='guest';full_name="Integration $ref";email="$ref@example.test"}
[void](Send-Form ($guest + @{csrf='invalid'}) 'Your form expired.')
[void](Send-Form $guest 'Guest added.')
$script:guestId = Find-Id (Check-Stay $arrival $departure '1') $guest.full_name
$page = Send-Form @{action='guest';id=$guestId;full_name="Edited $ref";email=$guest.email;phone='09171112222'} 'Guest updated.'
Require-Text $page "Edited $ref"
[void](Send-Form $guest 'already in use.')
Write-Output 'PASS Guest create, directory, edit, duplicate email and CSRF handling.'

$number = "T$ref"
$typeName = "Courtyard $ref"
$page = Send-Form @{action='room_type';name=$typeName;capacity='2';nightly_rate='1500.00'} 'Room type added.'
$typeId = Find-Id $page $typeName
$page = Send-Form @{action='room';room_number=$number;room_type_id=$typeId;floor='2';service_status='available'} 'Room added.'
$card = [regex]::Matches($page, '(?s)<article class="room-card">.*?</article>') | Where-Object { $_.Value.Contains("Room $number") }
Require-Text $card.Value 'room-fallback.webp'
Require-Text $card.Value 'Illustrative photo'
Require-Text $card.Value 'Floor 2'
$script:roomId = Find-Id (Check-Stay $arrival $departure '2') $number
$roomEdit = @{csrf=$script:csrf;action='room';id=$roomId;room_number=$number;room_type_id=$typeId;floor='2';service_status='maintenance'}
$page = (Invoke-WebRequest -Uri ($BaseUrl + "rooms.php?q=$number") -WebSession $session -Method Post -Body $roomEdit).Content
Require-Text $page 'Room updated.'
Require-Text $page '1 room found for'
Require-Text $page 'Maintenance'
if ((Check-Stay $arrival $departure '2').Contains($number)) { throw 'Availability listed a maintenance room.' }
$roomEdit.service_status = 'available'
[void](Send-Form $roomEdit 'Room updated.')
$page = Send-Form @{action='room_type';id=$typeId;name=$typeName;capacity='3';nightly_rate='1700.00'} 'Room type updated.'
Require-Text $page 'PHP 1,700.00'
Write-Output 'PASS Room types, floor, photo fallback, search, edit, shared pricing and maintenance.'
$checked = Check-Stay $arrival $departure '3'
[void](Find-Id $checked $number)
Require-Text (Check-Stay $arrival $arrival '2') 'departure after arrival.'
Require-Text (Check-Stay $arrival $departure '255') 'No rooms match these dates and party size.'
$booking = Checked-Booking $arrival $departure '2'
$stale = $booking.Clone()
$stale.party_size = '3'
[void](Send-Form $stale 'Check availability for these stay details')
[void](Send-Form (Checked-Booking $arrival $departure '4') 'Party size must be within room capacity.')
$page = Send-Form $booking 'created and pending confirmation.'
Require-Text $page 'View reservations'
$first = Find-Booking $page
$reservations = Read-Page 'reservations.php'
Require-Text $reservations ('id="reservation-' + $first + '"')
Require-Text (Read-Page 'reservations.php') "Edited $ref"
$page = Check-Stay $arrival $departure '3'
if ($page -match ('<option value="\d+"(?: selected)?>' + [regex]::Escape($number))) { throw 'Availability listed an occupied room.' }
[void](Send-Form $booking 'already reserved')
[void](Send-Form @{action='status';id=$first;status='checked_in'} 'status change is invalid.')
Write-Output 'PASS Availability, changed criteria, capacity and date validation, overlap rejection, reservation creation and refresh.'

$adjacent = Checked-Booking $departure $nextDeparture '1'
$next = Find-Booking (Send-Form $adjacent 'created and pending confirmation.')
[void](Send-Form @{action='status';id=$next;status='confirmed'} 'updated to confirmed.')
[void](Send-Form @{action='status';id=$next;status='checked_in'} 'Check-in is allowed during the reserved dates.')
[void](Send-Form @{action='status';id=$next;status='cancelled'} 'updated to cancelled.')
[void](Find-Booking (Send-Form (Checked-Booking $departure $nextDeparture '1') 'created and pending confirmation.'))
Write-Output 'PASS Adjacent stays, early check-in rejected, cancellation and rebooking.'

[void](Send-Form @{action='status';id=$first;status='confirmed'} 'updated to confirmed.')
[void](Send-Form @{action='status';id=$first;status='checked_in'} 'updated to checked in.')
$page = Send-Form @{action='status';id=$first;status='checked_out'} 'updated to checked out.'
Require-Text ($page -replace '<[^>]+>', '') "#$first · Checked in → Checked out"
Require-Text $page 'PHP 3,400.00'
[void](Find-Id (Check-Stay $arrival $departure '3') $number)
Write-Output 'PASS Confirmation, check-in, checkout, PHP total, audit history and availability after checkout.'


$adminSession = $session
$session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
$registration = Read-Page 'account.php'
$guestToken = [regex]::Match($registration, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
$page = (Invoke-WebRequest -Uri ($BaseUrl + 'account.php') -WebSession $session -Method Post -Body @{
    action='register';csrf=$guestToken;full_name="Portal $ref";email="portal-$ref@example.test";password=$env:HOTEL_TEST_ADMIN_PASSWORD
}).Content
Require-Text $page 'No reservations yet.'
$check = Check-Stay $arrival $departure '1'
$script:csrf = [regex]::Match($check, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
$guestBooking = Checked-Booking $arrival $departure '1'
$own = Find-Booking (Send-Form $guestBooking 'created and pending confirmation.')
$page = Read-Page 'reservations.php'
Require-Text $page "Portal $ref"
if ($page.Contains("Edited $ref") -or $page.Contains('Recent reservation activity')) { throw 'Guest saw staff data.' }
$denied = Invoke-WebRequest -Uri ($BaseUrl + 'guests.php') -WebSession $session -SkipHttpErrorCheck
if ($denied.StatusCode -ne 403) { throw 'Guest accessed staff directory.' }
$denied = Invoke-WebRequest -Uri ($BaseUrl + 'reservations.php') -WebSession $session -SkipHttpErrorCheck -Method Post -Body @{
    action='status';csrf=$script:csrf;id=$own;status='confirmed'
}
if ($denied.StatusCode -ne 403) { throw 'Guest changed a staff-controlled status.' }
$payment = @{action='payment'; reservation_id=$first; amount='100.00'; method='card'; outcome='success'; request_token=('a' * 64)}
[void](Send-Form $payment 'Reservation not found.')
$payment.reservation_id = $own
$payment.outcome = 'failed'
[void](Send-Form $payment 'Mock payment failure recorded.')
$payment.request_token = 'b' * 64
$payment.outcome = 'success'
[void](Send-Form $payment 'Mock payment recorded.')
[void](Send-Form $payment 'Mock payment recorded.')
$page = Read-Page 'payments.php'
if ([regex]::Matches($page, '<strong>PHP 100.00</strong>').Count -ne 2) { throw 'Payment replay was recorded twice.' }
Require-Text $page 'PHP 3,300.00 due'
$payment.amount = '3300.01'
$payment.request_token = 'c' * 64
[void](Send-Form $payment 'within the remaining balance')
$session = $adminSession
Require-Text (Read-Page 'payments.php') "Portal $ref"
Write-Output 'PASS Guest registration, self-booking, access isolation, mock outcomes, payment retry, balance and admin history.'
