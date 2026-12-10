<?php

declare(strict_types=1);

const STATUS_LABELS = [
    'pending' => 'Pending', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked in',
    'checked_out' => 'Checked out', 'cancelled' => 'Cancelled',
];

const STATUS_ACTIONS = [
    'pending' => ['confirmed' => 'Confirm', 'cancelled' => 'Cancel'],
    'confirmed' => ['checked_in' => 'Check In Guest', 'cancelled' => 'Cancel'],
    'checked_in' => ['checked_out' => 'Check Out Guest'],
];

function fieldText(array $input, string $key, string $label, int $limit, bool $required = true): string
{
    $value = trim(is_string($input[$key] ?? null) ? $input[$key] : '');
    if (($required && $value === '') || mb_strlen($value) > $limit) {
        throw new InvalidArgumentException("$label must have at most $limit characters and is " .
            ($required ? 'required.' : 'optional.'));
    }
    return $value;
}

function fieldInt(array $input, string $key, string $label, int $maximum = 4_294_967_295): int
{
    $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => $maximum],
    ]);
    if ($value === false) {
        throw new InvalidArgumentException("Select a valid $label.");
    }
    return $value;
}

function fieldDate(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    $date = is_string($value) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $value)
        : false;
    if (!$date || $date->format('Y-m-d') !== $value || $value < '1000-01-01') {
        throw new InvalidArgumentException('Enter valid arrival and departure dates.');
    }
    return $value;
}

function stayDates(array $input): array
{
    $arrival = fieldDate($input, 'arrival');
    $departure = fieldDate($input, 'departure');
    if ($arrival < date('Y-m-d') || $departure <= $arrival) {
        throw new InvalidArgumentException('Choose an arrival today or later and a departure after arrival.');
    }
    return [$arrival, $departure];
}

function saveGuest(PDO $db, array $input): string
{
    $name = fieldText($input, 'full_name', 'Guest name', 120);
    $email = fieldText($input, 'email', 'Email', 254);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    $phone = fieldText($input, 'phone', 'Phone', 30, false);
    $values = [$name, $email, $phone === '' ? null : $phone];
    if (isset($input['id'])) {
        $values[] = fieldInt($input, 'id', 'guest');
        $db->prepare('UPDATE guests SET full_name = ?, email = ?, phone = ? WHERE id = ?')->execute($values);
        return 'Guest updated.';
    }
    $db->prepare('INSERT INTO guests (full_name, email, phone) VALUES (?, ?, ?)')->execute($values);
    return 'Guest added.';
}

function saveRoom(PDO $db, array $input): string
{
    $number = fieldText($input, 'room_number', 'Room number', 12);
    $type = fieldInt($input, 'room_type_id', 'room type');
    $service = $input['service_status'] ?? '';
    $floorInput = $input['floor'] ?? '';
    $floor = $floorInput === '' ? null : filter_var($floorInput, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => -32768, 'max_range' => 32767]]);
    if ($floor === false || !in_array($service, ['available', 'maintenance'], true)) {
        throw new InvalidArgumentException('Enter a valid floor and room service status.');
    }
    if (!isset($input['id'])) {
        $db->prepare('INSERT INTO rooms (room_number, room_type_id, floor, service_status) VALUES (?, ?, ?, ?)')
            ->execute([$number, $type, $floor, $service]);
        return 'Room added.';
    }

    $id = fieldInt($input, 'id', 'room');
    $db->beginTransaction();
    try {
        $lock = $db->prepare('SELECT id FROM rooms WHERE id = ? FOR UPDATE');
        $lock->execute([$id]);
        if (!$lock->fetchColumn()) {
            throw new InvalidArgumentException('The selected room does not exist.');
        }
        $lock->closeCursor();
        if ($service === 'maintenance') {
            $occupied = $db->prepare("SELECT id FROM reservations WHERE room_id = ? AND status = 'checked_in' LIMIT 1 FOR UPDATE");
            $occupied->execute([$id]);
            if ($occupied->fetchColumn()) {
                throw new InvalidArgumentException('Check out the current guest before placing this room in maintenance.');
            }
            $occupied->closeCursor();
        }
        $db->prepare('UPDATE rooms SET room_number = ?, room_type_id = ?, floor = ?, service_status = ? WHERE id = ?')
            ->execute([$number, $type, $floor, $service, $id]);
        $db->commit();
        return 'Room updated.';
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function saveRoomType(PDO $db, array $input): string
{
    $name = fieldText($input, 'name', 'Type name', 100);
    $description = fieldText($input, 'description', 'Description', 500, false);
    $capacity = fieldInt($input, 'capacity', 'capacity', 255);
    $rate = fieldText($input, 'nightly_rate', 'Nightly rate', 11);
    if (!preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $rate)) {
        throw new InvalidArgumentException('Enter a nightly rate from 0.00 to 99999999.99.');
    }
    $values = [$name, $description, $capacity, $rate];
    if (isset($input['id'])) {
        $values[] = fieldInt($input, 'id', 'room type');
        $db->prepare('UPDATE room_types SET name = ?, description = ?, capacity = ?, nightly_rate = ? WHERE id = ?')
            ->execute($values);
        return 'Room type updated.';
    }
    $db->prepare('INSERT INTO room_types (name, description, capacity, nightly_rate) VALUES (?, ?, ?, ?)')
        ->execute($values);
    return 'Room type added.';
}

function availableRooms(PDO $db, array $input): array
{
    [$arrival, $departure] = stayDates($input);
    $party = fieldInt($input, 'party_size', 'party size', 255);
    $query = $db->prepare("
        SELECT rm.id, rm.room_number, rm.room_type, rm.capacity, rm.nightly_rate
        FROM v_room_catalogue AS rm
        WHERE rm.service_status = 'available' AND rm.capacity >= ? AND NOT EXISTS (
            SELECT 1 FROM reservations AS r
            WHERE r.room_id = rm.id AND r.status IN ('pending', 'confirmed', 'checked_in')
              AND r.arrival < ? AND r.departure > ?
        )
        ORDER BY rm.room_number
    ");
    $query->execute([$party, $departure, $arrival]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function createReservation(PDO $db, array $input): string
{
    [$arrival, $departure] = stayDates($input);
    $call = $db->prepare('CALL book_room(?, ?, ?, ?, ?, @new_reservation)');
    $call->execute([
        fieldInt($input, 'guest_id', 'guest'), fieldInt($input, 'room_id', 'room'),
        $arrival, $departure, fieldInt($input, 'party_size', 'party size', 255),
    ]);
    $call->closeCursor();
    $id = (int) $db->query('SELECT @new_reservation')->fetchColumn();
    return "Reservation #$id created and pending confirmation.";
}

function changeStatus(PDO $db, array $input, ?array $actor = null): string
{
    $id = fieldInt($input, 'id', 'reservation');
    $status = $input['status'] ?? '';
    if (($actor['role'] ?? '') === 'guest') {
        // Guests may only cancel their own reservation; staff run every other transition.
        $own = $db->prepare('SELECT 1 FROM reservations WHERE id = ? AND guest_id = ?');
        $own->execute([$id, $actor['guest_id']]);
        if ($status !== 'cancelled' || !$own->fetchColumn()) {
            throw new InvalidArgumentException('You can only cancel your own reservations.');
        }
    }
    if (!is_string($status) || $status === 'pending' || !isset(STATUS_LABELS[$status])) {
        throw new InvalidArgumentException('Choose a valid reservation action.');
    }
    $call = $db->prepare('CALL change_reservation_status(?, ?)');
    $call->execute([$id, $status]);
    $call->closeCursor();
    return "Reservation #$id updated to " . strtolower(STATUS_LABELS[$status]) . '.';
}

function databaseMessage(PDOException $error): string
{
    return match ($error->errorInfo[0] ?? '') {
        '45000' => $error->errorInfo[2],
        '23000' => match ((int) ($error->errorInfo[1] ?? 0)) {
            1062 => 'That email address, room number or room type name is already in use.',
            1452 => 'The selected record no longer exists.',
            default => 'The database rejected the change because it violates a data constraint.',
        },
        '40001' => 'Two changes overlapped. Reload and try again.',
        default => (int) ($error->errorInfo[1] ?? 0) === 1205
            ? 'The database is busy with another change. Try again.'
            : 'The database could not complete that change. Check the server log.',
    };
}
