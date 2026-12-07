<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/database.php';
require dirname(__DIR__) . '/app/hotel.php';

date_default_timezone_set('Asia/Manila');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function h(mixed $value): string
{
    return htmlspecialchars((string) (is_scalar($value) ? $value : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): void
{
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

try {
    if (!is_file(dirname(__DIR__) . '/config.local.php')) {
        throw new RuntimeException('Missing config.local.php');
    }
    $db = connectDatabase();
} catch (Throwable $error) {
    error_log(get_class($error) . ' while opening the hotel database.');
    http_response_code(503);
    exit('Database unavailable. Check config.local.php and follow the setup steps in README.md.');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $section = match ($action) {
        'guest' => 'guests', 'room' => 'rooms', 'status' => 'reservations', default => 'booking',
    };
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            throw new InvalidArgumentException('Your form expired. Reload the page and try again.');
        }
        $message = match ($action) {
            'guest' => saveGuest($db, $_POST),
            'room' => saveRoom($db, $_POST),
            'book' => createReservation($db, $_POST),
            'status' => changeStatus($db, $_POST),
            default => throw new InvalidArgumentException('Unknown hotel action.'),
        };
        $_SESSION['flash'] = ['ok', $message];
    } catch (InvalidArgumentException $error) {
        $_SESSION['flash'] = ['error', $error->getMessage()];
    } catch (PDOException $error) {
        $message = databaseMessage($error);
        if (str_contains($message, 'server log')) {
            error_log($error->getMessage());
        }
        $_SESSION['flash'] = ['error', $message];
    }
    header("Location: ./#$section", true, 303);
    exit;
}

$rooms = $db->query('SELECT * FROM rooms ORDER BY room_number')->fetchAll(PDO::FETCH_ASSOC);
$guests = $db->query('SELECT * FROM guests ORDER BY full_name, id')->fetchAll(PDO::FETCH_ASSOC);
$reservations = $db->query('SELECT * FROM v_reservation_report ORDER BY arrival DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$audit = $db->query('SELECT * FROM reservation_audit ORDER BY id DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);

$booking = [
    'arrival' => $_GET['arrival'] ?? date('Y-m-d'),
    'departure' => $_GET['departure'] ?? date('Y-m-d', strtotime('+1 day')),
    'party_size' => $_GET['party_size'] ?? 1,
];
$filtered = isset($_GET['availability']);
$available = $rooms;
if ($filtered) {
    try {
        $available = availableRooms($db, $booking);
    } catch (InvalidArgumentException $error) {
        $flash = ['error', $error->getMessage()];
        $available = [];
    }
}

function guestFields(array $guest = []): void
{
    ?>
    <label>Full name<input name="full_name" required maxlength="120" value="<?= h($guest['full_name'] ?? '') ?>"></label>
    <label>Email<input name="email" type="email" required maxlength="254" value="<?= h($guest['email'] ?? '') ?>"></label>
    <label>Phone<input name="phone" type="tel" maxlength="30" value="<?= h($guest['phone'] ?? '') ?>"></label>
    <?php
}

function roomFields(array $room = []): void
{
    ?>
    <label>Room number<input name="room_number" required maxlength="12" value="<?= h($room['room_number'] ?? '') ?>"></label>
    <label>Room type<input name="room_type" required maxlength="40" value="<?= h($room['room_type'] ?? '') ?>"></label>
    <label>Capacity<input name="capacity" type="number" min="1" max="255" required value="<?= h($room['capacity'] ?? '') ?>"></label>
    <label>Nightly rate (PHP)<input name="nightly_rate" type="number" min="0" max="99999999.99" step="0.01" required value="<?= h($room['nightly_rate'] ?? '') ?>"></label>
    <?php
}

function stayFields(array $booking): void
{
    ?>
    <label>Arrival<input name="arrival" type="date" min="<?= h(date('Y-m-d')) ?>" required value="<?= h($booking['arrival']) ?>"></label>
    <label>Departure<input name="departure" type="date" min="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>" required value="<?= h($booking['departure']) ?>"></label>
    <label>Party size<input name="party_size" type="number" min="1" max="255" required value="<?= h($booking['party_size']) ?>"></label>
    <?php
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hotel Reservation Desk</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="bar">
    <div class="wrap">
        <a class="brand" href="./">Hotel Reservation Desk</a>
        <nav aria-label="Main"><a href="#booking">Book a room</a><a href="#reservations">Reservations</a><a href="#guests">Guests</a><a href="#rooms">Rooms</a></nav>
    </div>
</header>
<main class="wrap">
    <h1>Front desk</h1>
    <?php if ($flash): ?>
        <p class="flash <?= h($flash[0]) ?>" role="status"><?= h($flash[1]) ?></p>
    <?php endif; ?>
    <section id="booking">
        <h2>Book a room</h2>
        <form method="get" class="fields" action="./#booking">
            <input type="hidden" name="availability" value="1">
            <?php stayFields($booking); ?>
            <button type="submit" class="secondary">Check availability</button>
        </form>
        <?php if ($filtered): ?>
            <p><?= count($available) ?> matching room<?= count($available) === 1 ? '' : 's' ?>. Changing the stay dates or party size requires a new availability check.</p>
        <?php endif; ?>
        <?php if ($available && $guests): ?>
            <form method="post" class="fields divided">
                <?php csrf(); ?><input type="hidden" name="action" value="book">
                <?php if ($filtered): ?>
                    <?php foreach ($booking as $key => $value): ?>
                        <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>">
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php stayFields($booking); ?>
                <?php endif; ?>
                <label>Guest<select name="guest_id" required>
                    <option value="">Select guest</option>
                    <?php foreach ($guests as $guest): ?>
                        <option value="<?= h($guest['id']) ?>"><?= h($guest['full_name']) ?> (<?= h($guest['email']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
                <label>Room<select name="room_id" required>
                    <option value="">Select room</option>
                    <?php foreach ($available as $room): ?>
                        <option value="<?= h($room['id']) ?>"><?= h($room['room_number']) ?> · <?= h($room['room_type']) ?> (max <?= h($room['capacity']) ?>, PHP <?= h($room['nightly_rate']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
                <button type="submit">Create reservation</button>
            </form>
        <?php elseif (!$guests || !$rooms): ?>
            <p>Add a guest and a room to start taking reservations.</p>
        <?php endif; ?>
    </section>
    <section id="reservations">
        <h2>Reservations</h2>
        <div class="scroll">
            <table>
                <thead><tr><th>ID</th><th>Guest / room</th><th>Stay</th><th>Party</th><th>Est. total</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td>#<?= h($reservation['id']) ?></td>
                        <td><?= h($reservation['guest_name']) ?><small>Room <?= h($reservation['room_number']) ?></small></td>
                        <td><?= h($reservation['arrival']) ?><small>to <?= h($reservation['departure']) ?></small></td>
                        <td><?= h($reservation['party_size']) ?></td>
                        <td class="nowrap">PHP <?= h(number_format((float) $reservation['estimated_stay_total'], 2)) ?></td>
                        <td><span class="status <?= h($reservation['status']) ?>"><?= h(STATUS_LABELS[$reservation['status']]) ?></span></td>
                        <td><div class="actions">
                            <?php foreach (STATUS_ACTIONS[$reservation['status']] ?? [] as $target => $label): ?>
                                <form method="post">
                                    <?php csrf(); ?><input type="hidden" name="action" value="status">
                                    <input type="hidden" name="id" value="<?= h($reservation['id']) ?>">
                                    <button class="secondary" name="status" value="<?= h($target) ?>"><?= h($label) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reservations): ?><tr><td colspan="7">No reservations yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <details class="activity"><summary>Recent reservation activity</summary>
            <ul>
            <?php foreach ($audit as $entry): ?>
                <li>#<?= h($entry['reservation_id']) ?> · <?= h($entry['previous_status'] ? STATUS_LABELS[$entry['previous_status']] . ' → ' : '') ?><?= h(STATUS_LABELS[$entry['new_status']]) ?> · <?= h($entry['changed_at']) ?></li>
            <?php endforeach; ?>
            <?php if (!$audit): ?><li>No status activity yet.</li><?php endif; ?>
            </ul>
        </details>
    </section>
    <div class="columns">
        <section id="guests">
            <h2>Guests</h2>
            <form method="post" class="fields">
                <?php csrf(); ?><input type="hidden" name="action" value="guest">
                <?php guestFields(); ?><button type="submit">Add guest</button>
            </form>
            <ul class="records">
            <?php foreach ($guests as $guest): ?>
                <li><details><summary><?= h($guest['full_name']) ?><small><?= h($guest['email']) ?></small></summary>
                    <form method="post" class="fields">
                        <?php csrf(); ?><input type="hidden" name="action" value="guest">
                        <input type="hidden" name="id" value="<?= h($guest['id']) ?>">
                        <?php guestFields($guest); ?><button type="submit" class="secondary">Save guest</button>
                    </form>
                </details></li>
            <?php endforeach; ?>
            </ul>
        </section>
        <section id="rooms">
            <h2>Rooms</h2>
            <form method="post" class="fields">
                <?php csrf(); ?><input type="hidden" name="action" value="room">
                <?php roomFields(); ?><button type="submit">Add room</button>
            </form>
            <ul class="records">
            <?php foreach ($rooms as $room): ?>
                <li><details><summary><?= h($room['room_number']) ?> · <?= h($room['room_type']) ?><small>Up to <?= h($room['capacity']) ?> guests · PHP <?= h($room['nightly_rate']) ?>/night</small></summary>
                    <form method="post" class="fields">
                        <?php csrf(); ?><input type="hidden" name="action" value="room">
                        <input type="hidden" name="id" value="<?= h($room['id']) ?>">
                        <?php roomFields($room); ?><button type="submit" class="secondary">Save room</button>
                    </form>
                </details></li>
            <?php endforeach; ?>
            </ul>
        </section>
    </div>
</main>
</body>
</html>
