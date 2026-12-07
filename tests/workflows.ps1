param([string]$BaseUrl = 'http://127.0.0.1:8080/')

$ErrorActionPreference = 'Stop'
$BaseUrl = $BaseUrl.TrimEnd('/') + '/'
$session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()

function Require-Text([string]$Page, [string]$Expected) {
    if (!$Page.Contains($Expected)) { throw "Expected page content: $Expected" }
}

function Send-Form([hashtable]$Fields, [string]$Expected) {
    $Fields.csrf ??= $script:csrf
    $response = (Invoke-WebRequest -Uri $BaseUrl -WebSession $session -Method Post -Body $Fields).Content
    Require-Text $response $Expected
    return $response
}

function Find-Id([string]$Page, [string]$Label) {
    $match = [regex]::Match($Page, '<option value="(\d+)">' + [regex]::Escape($Label))
    if (!$match.Success) { throw "No option found for $Label" }
    return $match.Groups[1].Value
}

function Find-Booking([string]$Page) {
    $match = [regex]::Match($Page, 'Reservation #(\d+) created')
    if (!$match.Success) { throw 'Could not read the new reservation ID.' }
    return $match.Groups[1].Value
}

$ref = [guid]::NewGuid().ToString('N').Substring(0,8)
$page = (Invoke-WebRequest -Uri $BaseUrl -WebSession $session).Content
Require-Text $page 'Front desk'
$script:csrf = [regex]::Match($page, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
if (!$script:csrf) { throw 'Missing CSRF field. Check app setup.' }

$guest = @{action='guest';full_name="Integration $ref";email="$ref@example.test"}
$page = Send-Form ($guest + @{csrf='invalid'}) 'Your form expired.'
$page = Send-Form $guest 'Guest added.'
$guestId = Find-Id $page $guest.full_name
$page = Send-Form @{action='guest';id=$guestId;full_name="Edited $ref";email=$guest.email;phone='09171112222'} 'Guest updated.'
Require-Text $page "Edited $ref"
$page = Send-Form $guest 'already in use.'
Write-Output 'PASS Guest create, list and edit, duplicate email and CSRF handling.'

$number = "T$ref"
$page = Send-Form @{action='room';room_number=$number;room_type='Standard';capacity='2';nightly_rate='1500.00'} 'Room added.'
$roomId = Find-Id $page $number
$page = Send-Form @{action='room';id=$roomId;room_number=$number;room_type='Deluxe';capacity='3';nightly_rate='1700.00'} 'Room updated.'
Require-Text $page 'PHP 1700.00/night'
Write-Output 'PASS Room create, list and edit.'

$today = [DateTime]::UtcNow.AddHours(8)
$arrival = $today.ToString('yyyy-MM-dd')
$departure = $today.AddDays(2).ToString('yyyy-MM-dd')
$nextDeparture = $today.AddDays(3).ToString('yyyy-MM-dd')
$check = "${BaseUrl}?availability=1&arrival=$arrival&departure=$departure&party_size=3"
[void](Find-Id ((Invoke-WebRequest -Uri $check -WebSession $session).Content) $number)
$booking = @{action='book';guest_id=$guestId;room_id=$roomId;arrival=$arrival;departure=$departure}
[void](Send-Form ($booking + @{party_size='4'}) 'Party size must be within room capacity.')
$invalid = $booking.Clone()
$invalid.departure = $arrival
[void](Send-Form ($invalid + @{party_size='2'}) 'departure after arrival.')
$page = Send-Form ($booking + @{party_size='2'}) 'created and pending confirmation.'
$first = Find-Booking $page
$page = (Invoke-WebRequest -Uri $check -WebSession $session).Content
if ($page -match ('<option value="\d+">' + [regex]::Escape($number))) { throw 'Availability listed an occupied room.' }
[void](Send-Form ($booking + @{party_size='2'}) 'already reserved')
[void](Send-Form @{action='status';id=$first;status='checked_in'} 'status change is invalid.')
Write-Output 'PASS Availability, pending booking, capacity and date validation, overlap rejection and invalid transition.'

$adjacent = $booking.Clone()
$adjacent.arrival = $departure
$adjacent.departure = $nextDeparture
$page = Send-Form ($adjacent + @{party_size='1'}) 'created and pending confirmation.'
$next = Find-Booking $page
[void](Send-Form @{action='status';id=$next;status='confirmed'} 'updated to confirmed.')
[void](Send-Form @{action='status';id=$next;status='checked_in'} 'Check-in is allowed during the reserved dates.')
[void](Send-Form @{action='status';id=$next;status='cancelled'} 'updated to cancelled.')
[void](Find-Booking (Send-Form ($adjacent + @{party_size='1'}) 'created and pending confirmation.'))
Write-Output 'PASS Adjacent stays, early check-in rejected, cancellation and rebooking.'

[void](Send-Form @{action='status';id=$first;status='confirmed'} 'updated to confirmed.')
[void](Send-Form @{action='status';id=$first;status='checked_in'} 'updated to checked in.')
$page = Send-Form @{action='status';id=$first;status='checked_out'} 'updated to checked out.'
Require-Text $page "#$first · Checked in → Checked out"
Require-Text $page 'PHP 3,400.00'
[void](Find-Id ((Invoke-WebRequest -Uri $check -WebSession $session).Content) $number)
Write-Output 'PASS Confirmation, check-in, checkout, view estimate, audit trigger and room availability after checkout.'
