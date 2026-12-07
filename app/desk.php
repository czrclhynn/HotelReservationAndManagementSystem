<?php

declare(strict_types=1);

require __DIR__ . '/database.php';
require __DIR__ . '/hotel.php';
require __DIR__ . '/view-helpers.php';

const DESK_PAGES = [
    'home' => ['./', 'Home', 'A warm welcome starts here.'],
    'booking' => ['booking.php', 'Book a room', 'Book a room'],
    'reservations' => ['reservations.php', 'Reservations', 'Reservations'],
    'guests' => ['guests.php', 'Guests', 'Guests'],
    'rooms' => ['rooms.php', 'Rooms', 'Rooms'],
];

date_default_timezone_set('Asia/Manila');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function bookingValues(array $input, bool $useDefaults = false): array
{
    $values = [];
    $defaults = [
        'arrival' => date('Y-m-d'),
        'departure' => date('Y-m-d', strtotime('+1 day')),
        'party_size' => '1',
    ];
    foreach ($defaults as $field => $default) {
        $value = $input[$field] ?? ($useDefaults ? $default : '');
        $values[$field] = is_string($value) ? $value : '';
    }
    return $values;
}

function bookingUrl(array $booking, bool $checked = false): string
{
    $query = $checked ? ['availability' => '1'] + $booking : $booking;
    return DESK_PAGES['booking'][0] . '?' . http_build_query($query);
}

function availabilityProof(array $booking): string
{
    $_SESSION['availability_key'] ??= bin2hex(random_bytes(32));
    return hash_hmac('sha256', http_build_query($booking), $_SESSION['availability_key']);
}

function submitDeskAction(PDO $db, string $page, string $roomSearch): never
{
    $action = $_POST['action'] ?? '';
    $booking = $page === 'booking' ? bookingValues($_POST) : [];
    $location = $page === 'rooms' ? roomDirectoryUrl($roomSearch) : DESK_PAGES[$page][0];
    $selections = [];

    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            throw new InvalidArgumentException('Your form expired. Reload the page and try again.');
        }

        if ($page === 'booking' && $action === 'book') {
            $proof = $_POST['availability_proof'] ?? null;
            if (!is_string($proof) || !hash_equals(availabilityProof($booking), $proof)) {
                $location = bookingUrl($booking);
                throw new InvalidArgumentException('Check availability for these stay details before creating a reservation.');
            }

            $location = bookingUrl($booking, true);
            $selections = ['guest_id' => $_POST['guest_id'] ?? '', 'room_id' => $_POST['room_id'] ?? ''];
        }

        $message = match ([$page, $action]) {
            ['guests', 'guest'] => saveGuest($db, $_POST),
            ['rooms', 'room'] => saveRoom($db, $_POST),
            ['booking', 'book'] => createReservation($db, $_POST),
            ['reservations', 'status'] => changeStatus($db, $_POST),
            default => throw new InvalidArgumentException('Unknown hotel action.'),
        };
        $flash = ['ok', $message];
    } catch (InvalidArgumentException $error) {
        $flash = ['error', $error->getMessage(), $selections];
    } catch (PDOException $error) {
        $message = databaseMessage($error);
        if (str_contains($message, 'server log')) {
            error_log($error->getMessage());
        }
        $flash = ['error', $message, $selections];
    }

    $_SESSION['desk_flash'][$page] = $flash;
    header('Location: ' . $location, true, 303);
    exit;
}

$flash = $_SESSION['desk_flash'][$page] ?? null;
unset($_SESSION['desk_flash'][$page]);
$unavailable = false;
$roomSearch = $page === 'rooms' && is_string($_GET['q'] ?? null)
    ? mb_substr(trim($_GET['q']), 0, 80)
    : '';

try {
    if (!is_file(dirname(__DIR__) . '/config.local.php')) {
        throw new RuntimeException('Missing config.local.php');
    }
    $db = connectDatabase();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        submitDeskAction($db, $page, $roomSearch);
    }

    switch ($page) {
        case 'home':
            $rooms = $db->query('SELECT * FROM rooms ORDER BY room_number LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
            break;
        case 'booking':
            $booking = bookingValues($_GET, true);
            $checked = isset($_GET['availability']);
            $proof = null;
            $available = [];
            $guests = $db->query('SELECT * FROM guests ORDER BY full_name, id')->fetchAll(PDO::FETCH_ASSOC);
            if ($checked) {
                try {
                    $available = availableRooms($db, $booking);
                    $proof = availabilityProof($booking);
                } catch (InvalidArgumentException $error) {
                    $flash = ['error', $error->getMessage()];
                }
            }
            break;
        case 'reservations':
            $reservations = $db->query('SELECT * FROM v_reservation_report ORDER BY arrival DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
            $audit = $db->query('SELECT * FROM reservation_audit ORDER BY id DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);
            break;
        case 'guests':
            $guests = $db->query('SELECT * FROM guests ORDER BY full_name, id')->fetchAll(PDO::FETCH_ASSOC);
            break;
        case 'rooms':
            $rooms = $db->query('SELECT * FROM rooms ORDER BY room_number')->fetchAll(PDO::FETCH_ASSOC);
            if ($roomSearch !== '') {
                $words = preg_split('/\s+/', $roomSearch, -1, PREG_SPLIT_NO_EMPTY);
                $rooms = array_filter($rooms, static function (array $room) use ($words): bool {
                    $searchable = $room['room_number'] . ' ' . $room['room_type'] . ' ' . roomPackage($room['room_type']);
                    foreach ($words as $word) {
                        if (mb_stripos($searchable, $word) === false) {
                            return false;
                        }
                    }
                    return true;
                });
            }
            break;
    }
} catch (RuntimeException $error) {
    error_log(get_class($error) . ' while loading the hotel desk.');
    http_response_code(503);
    $unavailable = true;
}

require __DIR__ . '/views/layout.php';
