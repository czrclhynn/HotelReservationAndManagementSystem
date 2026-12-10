<?php

declare(strict_types=1);

require __DIR__ . '/database.php';
require __DIR__ . '/hotel.php';
require __DIR__ . '/accounts.php';
require __DIR__ . '/view-helpers.php';

const DESK_PAGES = [
    'home' => ['./', 'Home', 'Availability'],
    'booking' => ['booking.php', 'Book a Room', 'Book a room'],
    'reservations' => ['reservations.php', 'Reservations', 'Reservations'],
    'guests' => ['guests.php', 'Guests', 'Guests'],
    'rooms' => ['rooms.php', 'Rooms', 'Rooms'],
    'payments' => ['payments.php', 'Payments', 'Payments'],
    'audit' => ['audit.php', 'Audit Log', 'Reservation audit log'],
    'signin' => ['signin.php', 'Sign in', 'Guest sign-in'],
    'register' => ['register.php', 'Create account', 'Create a guest account'],
    'staff-login' => ['staff-login.php', 'Staff sign-in', 'Staff sign-in'],
    'account' => ['account.php', 'Account', 'Account'],
];

const AUTH_PAGES = ['signin', 'register', 'staff-login'];
const STAFF_PAGES = ['guests', 'audit'];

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

function bookingUrl(array $booking, bool $checked = false, string $base = 'booking.php'): string
{
    $query = $checked ? ['availability' => '1'] + $booking : $booking;
    return $base . '?' . http_build_query($query);
}

/** Loads availability results for the booking workflow (used by the desk and the booking page). */
function bookingContext(PDO $db, bool $isAdmin): array
{
    $booking = bookingValues($_GET, true);
    $checked = isset($_GET['availability']);
    $proof = null;
    $available = [];
    $error = null;
    $guests = $isAdmin ? $db->query('SELECT * FROM guests ORDER BY full_name, id')->fetchAll(PDO::FETCH_ASSOC) : [];
    if ($checked) {
        try {
            $available = availableRooms($db, $booking);
            $proof = availabilityProof($booking);
        } catch (InvalidArgumentException $exception) {
            $error = ['error', $exception->getMessage()];
        }
    }
    return [$booking, $checked, $proof, $available, $guests, $error];
}

function availabilityProof(array $booking): string
{
    $_SESSION['availability_key'] ??= bin2hex(random_bytes(32));
    return hash_hmac('sha256', http_build_query($booking), $_SESSION['availability_key']);
}

function submitDeskAction(PDO $db, string $page, string $roomSearch, ?array $user): never
{
    $action = $_POST['action'] ?? '';
    $booking = $page === 'booking' ? bookingValues($_POST) : [];
    $location = $page === 'rooms' ? roomDirectoryUrl($roomSearch) : DESK_PAGES[$page][0];
    $selections = [];
    $flashPage = $page;
    $returnToDesk = ($_POST['return'] ?? '') === 'desk' && in_array($page, ['booking', 'reservations'], true);
    if ($returnToDesk) {
        $location = './';
        $flashPage = 'home';
    }
    if (in_array($page, ['signin', 'register'], true) && ($_GET['next'] ?? '') === 'booking') {
        $location .= '?next=booking';
    }

    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            throw new InvalidArgumentException('Your form expired. Reload the page and try again.');
        }

        if ($page === 'account' && $action === 'logout' && $user) {
            $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
            session_regenerate_id(true);
            header('Location: ./', true, 303);
            exit;
        }
        if (in_array($page, AUTH_PAGES, true) && !$user) {
            $signedIn = match ($page) {
                'signin' => signIn($db, $_POST, 'guest'),
                'staff-login' => signIn($db, $_POST, 'admin'),
                'register' => registerGuest($db, $_POST),
            };
            $destination = $page === 'staff-login' ? './'
                : (($_POST['next'] ?? '') === 'booking' ? 'booking.php' : 'reservations.php');
            header('Location: ' . $destination, true, 303);
            exit;
        }

        if ($page === 'booking' && $action === 'book') {
            $proof = $_POST['availability_proof'] ?? null;
            if (!is_string($proof) || !hash_equals(availabilityProof($booking), $proof)) {
                $location = bookingUrl($booking, false, $returnToDesk ? './' : 'booking.php');
                throw new InvalidArgumentException('Check availability for these stay details before creating a reservation.');
            }

            $base = $returnToDesk ? './' : 'booking.php';
            $location = bookingUrl($booking, true, $base);
            $selections = ['guest_id' => $_POST['guest_id'] ?? '', 'room_id' => $_POST['room_id'] ?? ''];
        }

        $bookingInput = $_POST;
        if ($page === 'booking' && $user['role'] === 'guest') {
            $bookingInput['guest_id'] = $user['guest_id'];
        }
        $message = match ([$page, $action]) {
            ['guests', 'guest'] => saveGuest($db, $_POST),
            ['rooms', 'room'] => saveRoom($db, $_POST),
            ['rooms', 'room_type'] => saveRoomType($db, $_POST),
            ['booking', 'book'] => createReservation($db, $bookingInput),
            ['reservations', 'status'] => changeStatus($db, $_POST, $user),
            ['payments', 'payment'] => recordMockPayment($db, $_POST, $user),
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

    $_SESSION['desk_flash'][$flashPage] = $flash;
    header('Location: ' . $location, true, 303);
    exit;
}

$flash = $_SESSION['desk_flash'][$page] ?? null;
unset($_SESSION['desk_flash'][$page]);
$unavailable = false;
$user = null;
$isAdmin = false;
$accessMessage = null;
$roomSearch = $page === 'rooms' && is_string($_GET['q'] ?? null)
    ? mb_substr(trim($_GET['q']), 0, 80)
    : '';

try {
    if (!is_file(dirname(__DIR__) . '/config.local.php')) {
        throw new RuntimeException('Missing config.local.php');
    }
    $db = connectDatabase();
    $user = signedInUser($db);
    $isAdmin = ($user['role'] ?? '') === 'admin';
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    $accessLogin = in_array($page, STAFF_PAGES, true) ? 'staff-login.php' : 'signin.php';
    $guestCancelOnly = $isPost && $page === 'reservations' && !$isAdmin && ($_POST['status'] ?? '') !== 'cancelled';
    if ($user && in_array($page, AUTH_PAGES, true) && !$isPost) {
        header('Location: ' . ($isAdmin ? './' : 'reservations.php'), true, 303);
        exit;
    }
    if (!$user && $page === 'account' && !$isPost) {
        header('Location: signin.php', true, 303);
        exit;
    }
    if ((!$isAdmin && (in_array($page, STAFF_PAGES, true) || ($isPost && $page === 'rooms') || $guestCancelOnly))
        || (!$user && (in_array($page, ['reservations', 'payments'], true) || ($isPost && $page === 'booking')))) {
        http_response_code($user ? 403 : 401);
        $accessMessage = $user ? 'This action is available to staff only.' : 'Sign in to continue.';
    } elseif ($isPost) {
        submitDeskAction($db, $page, $roomSearch, $user);
    }

    if ($accessMessage === null) {
        switch ($page) {
            case 'home':
                $roomTypes = $db->query("SELECT room_type, capacity, nightly_rate, COUNT(*) AS total,
                    SUM(room_status = 'available') AS free
                    FROM v_room_catalogue GROUP BY room_type_id, room_type, capacity, nightly_rate
                    ORDER BY nightly_rate")->fetchAll(PDO::FETCH_ASSOC);
                if ($isAdmin) {
                    [$booking, $checked, $proof, $available, $guests, $bookingError] = bookingContext($db, true);
                    $flash = $flash ?? $bookingError;
                    $active = $db->query("SELECT * FROM v_reservation_report
                        WHERE status IN ('pending', 'confirmed', 'checked_in')
                        ORDER BY FIELD(status, 'checked_in', 'confirmed', 'pending'), arrival, id LIMIT 30")
                        ->fetchAll(PDO::FETCH_ASSOC);
                } elseif ($user) {
                    $query = $db->prepare("SELECT * FROM v_reservation_report WHERE guest_id = ?
                        AND status IN ('pending', 'confirmed', 'checked_in') ORDER BY arrival, id LIMIT 10");
                    $query->execute([$user['guest_id']]);
                    $active = $query->fetchAll(PDO::FETCH_ASSOC);
                }
                if (!$isAdmin) {
                    $preview = $db->query("SELECT * FROM v_room_catalogue
                        WHERE id IN (SELECT MIN(id) FROM rooms GROUP BY room_type_id)
                        ORDER BY (room_type IN ('Standard', 'Deluxe', 'Family')) DESC, nightly_rate, room_type_id LIMIT 3")
                        ->fetchAll(PDO::FETCH_ASSOC);
                }
                break;
            case 'booking':
                [$booking, $checked, $proof, $available, $guests, $bookingError] = bookingContext($db, $isAdmin);
                $flash = $flash ?? $bookingError;
                break;
            case 'reservations':
                $query = $db->prepare('SELECT * FROM v_reservation_report WHERE (? IS NULL OR guest_id = ?) ORDER BY arrival DESC, id DESC');
                $query->execute([$user['guest_id'], $user['guest_id']]);
                $reservations = $query->fetchAll(PDO::FETCH_ASSOC);
                $statusFilter = is_string($_GET['status'] ?? null) && isset(STATUS_LABELS[$_GET['status']]) ? $_GET['status'] : '';
                $reservationSearch = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
                $referenceId = preg_match('/^(?:R-|#)0*([1-9][0-9]*)$/iD', $reservationSearch, $reference)
                    ? $reference[1] : null;
                $reservations = array_values(array_filter($reservations, static fn (array $r): bool =>
                    ($statusFilter === '' || $r['status'] === $statusFilter)
                    && ($referenceId !== null ? (string) $r['id'] === $referenceId
                        : ($reservationSearch === '' || mb_stripos($r['guest_name'] . ' ' . $r['room_number'], $reservationSearch) !== false))));
                [$reservations, $pager] = paginate($reservations, 20);
                break;
            case 'audit':
                $audit = $db->query('SELECT a.*, g.full_name AS guest_name, rm.room_number
                    FROM reservation_audit AS a
                    JOIN reservations AS r ON r.id = a.reservation_id
                    JOIN guests AS g ON g.id = r.guest_id
                    JOIN rooms AS rm ON rm.id = r.room_id
                    ORDER BY a.id DESC LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);
                [$audit, $pager] = paginate($audit, 30);
                break;
            case 'payments':
                $guestId = $isAdmin ? null : (int) $user['guest_id'];
                $balances = paymentBalances($db, $guestId);
                $payments = paymentRecords($db, $guestId);
                break;
            case 'guests':
                $guests = $db->query('SELECT * FROM guests ORDER BY full_name, id')->fetchAll(PDO::FETCH_ASSOC);
                $editGuest = null;
                foreach ($guests as $guest) {
                    if (isset($_GET['edit']) && (string) $guest['id'] === $_GET['edit']) {
                        $editGuest = $guest;
                    }
                }
                [$guests, $pager] = paginate($guests, 25);
                break;
            case 'rooms':
                $rooms = $db->query('SELECT * FROM v_room_catalogue ORDER BY room_number')->fetchAll(PDO::FETCH_ASSOC);
                $types = $db->query('SELECT * FROM room_types ORDER BY nightly_rate, name')->fetchAll(PDO::FETCH_ASSOC);
                $floors = array_values(array_unique(array_filter(array_column($rooms, 'floor'), static fn ($f): bool => $f !== null)));
                sort($floors);
                $editRoom = null;
                foreach ($rooms as $room) {
                    if ($isAdmin && isset($_GET['edit']) && (string) $room['id'] === $_GET['edit']) {
                        $editRoom = $room;
                    }
                }
                $filter = [
                    'type' => is_string($_GET['type'] ?? null) ? $_GET['type'] : '',
                    'floor' => is_string($_GET['floor'] ?? null) ? $_GET['floor'] : '',
                    'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
                ];
                $words = preg_split('/\s+/', $roomSearch, -1, PREG_SPLIT_NO_EMPTY);
                $rooms = array_values(array_filter($rooms, static function (array $room) use ($words, $filter): bool {
                    if (($filter['type'] !== '' && (string) $room['room_type_id'] !== $filter['type'])
                        || ($filter['floor'] !== '' && (string) $room['floor'] !== $filter['floor'])
                        || ($filter['status'] !== '' && $room['room_status'] !== $filter['status'])) {
                        return false;
                    }
                    $searchable = $room['room_number'] . ' ' . $room['room_type'] . ' ' . roomPackage($room['room_type']);
                    foreach ($words as $word) {
                        if (mb_stripos($searchable, $word) === false) {
                            return false;
                        }
                    }
                    return true;
                }));
                [$rooms, $pager] = paginate($rooms, 16);
                break;
        }
    }
} catch (RuntimeException $error) {
    error_log(get_class($error) . ' while loading the hotel desk.');
    http_response_code(503);
    $unavailable = true;
}

require __DIR__ . '/views/layout.php';
