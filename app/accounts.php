<?php

declare(strict_types=1);

function signedInUser(PDO $db): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $query = $db->prepare('SELECT id, role, guest_id, full_name FROM users WHERE id = ?');
    $query->execute([$_SESSION['user_id']]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function startAccountSession(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $id, 'csrf' => bin2hex(random_bytes(32))];
}

function signIn(PDO $db, array $input, ?string $requiredRole = null): void
{
    $email = fieldText($input, 'email', 'Email', 254);
    $password = $input['password'] ?? '';
    $query = $db->prepare('SELECT u.id, u.role, u.password_hash, COALESCE(g.full_name, u.full_name) AS full_name, g.phone
        FROM users AS u LEFT JOIN guests AS g ON g.id = u.guest_id WHERE u.email = ?');
    $query->execute([$email]);
    $account = $query->fetch(PDO::FETCH_ASSOC);
    $hash = $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!is_string($password) || strlen($password) > 72 || str_contains($password, "\0")
        || !password_verify($password, $hash) || !$account) {
        throw new InvalidArgumentException('Email or password is incorrect.');
    }
    if ($requiredRole !== null && $account['role'] !== $requiredRole) {
        throw new InvalidArgumentException($requiredRole === 'admin'
            ? 'This sign-in is for hotel staff only. Guests: use guest sign-in.'
            : 'Staff accounts sign in on the staff sign-in page.');
    }
    verifySignInDetails($input, $account);
    startAccountSession((int) $account['id']);
}

function verifySignInDetails(array $input, array $account): void
{
    $first = fieldText($input, 'first_name', 'First name', 119, false);
    $last = fieldText($input, 'last_name', 'Last name', 119, false);
    $phone = fieldText($input, 'phone', 'Contact number', 30, false);
    $normalizeName = static fn (string $name): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)) ?? $name);
    $name = $normalizeName($account['full_name']);
    $nameMatches = match (true) {
        $first !== '' && $last !== '' => $name === $normalizeName($first . ' ' . $last),
        $first !== '' => $name === $normalizeName($first) || str_starts_with($name, $normalizeName($first) . ' '),
        $last !== '' => $name === $normalizeName($last) || str_ends_with($name, ' ' . $normalizeName($last)),
        default => true,
    };
    $digits = preg_replace('/\D/', '', $phone);
    $storedDigits = preg_replace('/\D/', '', $account['phone'] ?? '');
    if (!$nameMatches || ($phone !== '' && ($digits === '' || $digits !== $storedDigits))) {
        throw new InvalidArgumentException('The optional sign-in details do not match your account. Check them or leave them blank.');
    }
}

function accountPasswordHash(mixed $password): string
{
    if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InvalidArgumentException('Use a password between 12 and 72 bytes.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function registerGuest(PDO $db, array $input): void
{
    $hash = accountPasswordHash($input['password'] ?? null);
    if (array_key_exists('password_confirm', $input) && $input['password_confirm'] !== $input['password']) {
        throw new InvalidArgumentException('The two passwords do not match.');
    }
    $first = fieldText($input, 'first_name', 'First name', 119);
    $last = fieldText($input, 'last_name', 'Last name', 119);
    $phone = fieldText($input, 'phone', 'Contact number', 30);
    if (!preg_match('/^[+0-9().\s-]+$/D', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
        throw new InvalidArgumentException('Enter a valid contact number.');
    }
    $guest = ['full_name' => "$first $last", 'email' => $input['email'] ?? '', 'phone' => $phone];
    $db->beginTransaction();
    try {
        saveGuest($db, $guest);
        $guestId = (int) $db->lastInsertId();
        $query = $db->prepare('INSERT INTO users (email, full_name, password_hash, role, guest_id)
            SELECT email, full_name, ?, \'guest\', id FROM guests WHERE id = ?');
        $query->execute([$hash, $guestId]);
        $id = (int) $db->lastInsertId();
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
    startAccountSession($id);
}

const PAYMENT_METHODS = ['card' => 'Card', 'cash' => 'Cash', 'bank_transfer' => 'Bank transfer'];

function recordMockPayment(PDO $db, array $input, array $actor): string
{
    $id = fieldInt($input, 'reservation_id', 'reservation');
    $amount = fieldText($input, 'amount', 'Amount', 17);
    $method = $input['method'] ?? '';
    $status = $input['outcome'] ?? '';
    $token = $input['request_token'] ?? '';
    if (!preg_match('/^[0-9]{1,14}(?:\.[0-9]{1,2})?$/D', $amount)
        || !is_string($method) || !isset(PAYMENT_METHODS[$method])
        || !in_array($status, ['success', 'failed'], true)
        || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new InvalidArgumentException('Enter a valid amount, method and mock outcome.');
    }
    $query = $db->prepare('CALL record_mock_payment(?, ?, ?, ?, ?, ?)');
    $query->execute([$actor['id'], $id, $token, $amount, $method, $status]);
    $query->closeCursor();
    return $status === 'success' ? 'Mock payment recorded.' : 'Mock payment failure recorded.';
}

function paymentRecords(PDO $db, ?int $guestId): array
{
    $query = $db->prepare('SELECT p.id, p.reservation_id, p.amount, p.method, p.status, p.paid_at, g.full_name
        FROM payments AS p JOIN reservations AS r ON r.id = p.reservation_id
        JOIN guests AS g ON g.id = r.guest_id
        WHERE (? IS NULL OR r.guest_id = ?) ORDER BY p.id DESC');
    $query->execute([$guestId, $guestId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function paymentBalances(PDO $db, ?int $guestId): array
{
    $query = $db->prepare("SELECT r.id, r.room_number, r.guest_name,
        r.estimated_stay_total - COALESCE(SUM(p.amount), 0) AS balance
        FROM v_reservation_report AS r
        LEFT JOIN payments AS p ON p.reservation_id = r.id AND p.status = 'success'
        WHERE r.status <> 'cancelled' AND (? IS NULL OR r.guest_id = ?)
        GROUP BY r.id, r.room_number, r.guest_name, r.estimated_stay_total
        HAVING balance > 0 ORDER BY r.id DESC");
    $query->execute([$guestId, $guestId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}
