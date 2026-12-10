<?php

declare(strict_types=1);

function h(mixed $value): string
{
    return htmlspecialchars((string) (is_scalar($value) ? $value : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): void
{
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function peso(mixed $amount): string
{
    return 'PHP ' . number_format((float) $amount, 2);
}

function showFlash(?array $flash, bool $booking = false): void
{
    if ($flash): ?>
        <div class="flash <?= h($flash[0]) ?>" role="<?= $flash[0] === 'error' ? 'alert' : 'status' ?>">
            <?= h($flash[1]) ?>
            <?php if ($booking && $flash[0] === 'ok'): ?>
                <a href="reservations.php">View reservations</a>
            <?php endif; ?>
        </div>
    <?php endif;
}

function registrationIdentityFields(): void
{
    ?>
    <div class="auth-identity">
        <label>Last Name<input name="last_name" autocomplete="family-name" maxlength="119" required></label>
        <label>First Name<input name="first_name" autocomplete="given-name" maxlength="119" required></label>
        <label>Email<input type="email" name="email" autocomplete="email" required maxlength="254"></label>
        <label>Contact number<input type="tel" name="phone" autocomplete="tel" maxlength="30" required></label>
    </div>
    <?php
}

function passwordField(string $name, string $label, bool $registration = false): void
{
    $id = 'auth-' . $name;
    $controlLabel = $name === 'password_confirm' ? 'password confirmation' : 'password';
    ?>
    <div class="password-field">
        <label for="<?= h($id) ?>"><?= h($label) ?></label>
        <div class="password-control">
            <input id="<?= h($id) ?>" type="password" name="<?= h($name) ?>" autocomplete="<?= $registration ? 'new-password' : 'current-password' ?>"<?= $registration ? ' minlength="12" maxlength="72"' : '' ?> required>
            <button class="secondary password-toggle" type="button" aria-controls="<?= h($id) ?>" aria-label="Show <?= h($controlLabel) ?>" data-password-toggle="<?= h($controlLabel) ?>" hidden>Show</button>
        </div>
    </div>
    <?php
}

function guestFields(array $guest = []): void
{
    ?>
    <label>Full name<input name="full_name" placeholder="e.g. Alex Reyes" required maxlength="120" value="<?= h($guest['full_name'] ?? '') ?>"></label>
    <label>Email<input name="email" type="email" placeholder="name@site.test" required maxlength="254" value="<?= h($guest['email'] ?? '') ?>"></label>
    <label>Phone<input name="phone" type="tel" placeholder="0917 123 4567" maxlength="30" value="<?= h($guest['phone'] ?? '') ?>"></label>
    <?php
}

function roomFields(array $types, array $room = []): void
{
    ?>
    <label>Room number<input name="room_number" placeholder="e.g. 101" required maxlength="12" value="<?= h($room['room_number'] ?? '') ?>"></label>
    <label>Room type<select name="room_type_id" required>
        <option value="">Select room type</option>
        <?php foreach ($types as $type): ?>
            <option value="<?= h($type['id']) ?>"<?= ($room['room_type_id'] ?? null) === $type['id'] ? ' selected' : '' ?>><?= h($type['name']) ?></option>
        <?php endforeach; ?>
    </select></label>
    <label>Floor<input name="floor" type="number" min="-32768" max="32767" value="<?= h($room['floor'] ?? '') ?>"></label>
    <label>Service status<select name="service_status">
        <option value="available">In service</option>
        <option value="maintenance"<?= ($room['service_status'] ?? '') === 'maintenance' ? ' selected' : '' ?>>Maintenance</option>
    </select></label>
    <?php
}

function roomTypeFields(array $type = []): void
{
    ?>
    <label>Type name<input name="name" placeholder="e.g. Deluxe" required maxlength="100" value="<?= h($type['name'] ?? '') ?>"></label>
    <label>Description<input name="description" maxlength="500" value="<?= h($type['description'] ?? '') ?>"></label>
    <label>Capacity<input name="capacity" type="number" min="1" max="255" required value="<?= h($type['capacity'] ?? '') ?>"></label>
    <label>Nightly rate (PHP)<input name="nightly_rate" type="number" min="0" max="99999999.99" step="0.01" required value="<?= h($type['nightly_rate'] ?? '') ?>"></label>
    <?php
}

function stayFields(array $booking, bool $locked): void
{
    ?>
    <label>Arrival<input name="arrival" type="date" min="<?= h(date('Y-m-d')) ?>" required value="<?= h($booking['arrival']) ?>"<?= $locked ? ' readonly' : '' ?>></label>
    <label>Departure<input name="departure" type="date" min="<?= h(date('Y-m-d', strtotime('+1 day'))) ?>" required value="<?= h($booking['departure']) ?>"<?= $locked ? ' readonly' : '' ?>></label>
    <label>Party size<input name="party_size" type="number" placeholder="e.g. 2" min="1" max="255" required value="<?= h($booking['party_size']) ?>"<?= $locked ? ' readonly' : '' ?>></label>
    <?php
}

function roomPhoto(string $type): string
{
    $image = match (strtolower(trim($type))) {
        'standard' => 'standard',
        'deluxe' => 'deluxe',
        'family' => 'family',
        default => 'fallback',
    };
    return "room-$image.webp";
}

function roomPackage(string $type): string
{
    return match (strtolower(trim($type))) {
        'standard' => 'Standard Room',
        'deluxe' => 'Luxury Room',
        'twin' => 'Twin Room',
        'suite' => 'Suite',
        'family' => 'Family Room',
        default => $type,
    };
}

function roomDirectoryUrl(string $search): string
{
    return $search === '' ? 'rooms.php' : 'rooms.php?' . http_build_query(['q' => $search]);
}

/** Slices rows for the current ?page= and returns [rows, pager]. */
function paginate(array $rows, int $perPage): array
{
    $total = count($rows);
    $pages = max(1, (int) ceil($total / $perPage));
    $current = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return [array_slice($rows, ($current - 1) * $perPage, $perPage),
        ['page' => $current, 'pages' => $pages, 'total' => $total, 'from' => $total ? ($current - 1) * $perPage + 1 : 0,
         'to' => min($total, $current * $perPage)]];
}

function pager(array $pager): void
{
    $query = $_GET;
    unset($query['page'], $query['edit']);
    $link = static fn (int $n): string => '?' . http_build_query($query + ['page' => $n]);
    ?>
    <nav class="pager" aria-label="Pages">
        <span class="num">Showing <?= h($pager['from']) ?>–<?= h($pager['to']) ?> of <?= h($pager['total']) ?></span>
        <?php if ($pager['pages'] > 1): ?>
            <?php if ($pager['page'] > 1): ?><a href="<?= h($link($pager['page'] - 1)) ?>">Prev</a><?php endif; ?>
            <?php for ($n = 1; $n <= $pager['pages']; $n++): ?>
                <a href="<?= h($link($n)) ?>"<?= $n === $pager['page'] ? ' aria-current="page"' : '' ?>><?= $n ?></a>
            <?php endfor; ?>
            <?php if ($pager['page'] < $pager['pages']): ?><a href="<?= h($link($pager['page'] + 1)) ?>">Next</a><?php endif; ?>
        <?php endif; ?>
    </nav>
    <?php
}

function pill(string $status): string
{
    $labels = STATUS_LABELS + ['available' => 'Available', 'occupied' => 'Occupied', 'maintenance' => 'Maintenance',
        'success' => 'Success', 'failed' => 'Failed'];
    return '<span class="pill ' . h($status) . '">' . h(strtoupper($labels[$status] ?? $status)) . '</span>';
}

function statusActions(array $reservation, string $returnTo = '', bool $cancelOnly = false): void
{
    foreach (STATUS_ACTIONS[$reservation['status']] ?? [] as $target => $label):
        if ($cancelOnly && $target !== 'cancelled') {
            continue;
        } ?>
        <form method="post" action="reservations.php" class="inline">
            <?php csrf(); ?><input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= h($reservation['id']) ?>">
            <?php if ($returnTo !== ''): ?><input type="hidden" name="return" value="<?= h($returnTo) ?>"><?php endif; ?>
            <button type="submit" class="<?= $target === 'cancelled' ? 'secondary ' : '' ?>small" name="status" value="<?= h($target) ?>"><?= h($label) ?></button>
        </form>
    <?php endforeach;
}
