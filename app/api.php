<?php

declare(strict_types=1);

// JSON REST API for the hotel desk. Routes live in public/api/index.php.
// Responses use the shape {"data": ...} on success and {"error": "..."} on failure.

final class ApiError extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}

function apiSend(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit;
}

/** Reads a JSON request body, or form fields when the request is form encoded. */
function apiInput(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type === 'application/json') {
        $raw = file_get_contents('php://input');
        if (trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || (array_is_list($data) && $data !== [])) {
            throw new ApiError(400, 'Request body must be a JSON object.');
        }
        // Validation helpers expect strings, so numbers become strings.
        return array_map(static fn ($v) => is_int($v) || is_float($v) ? (string) $v : $v, $data);
    }
    if (in_array($type, ['application/x-www-form-urlencoded', 'multipart/form-data', ''], true)) {
        return $_POST;
    }
    throw new ApiError(415, 'Send the request body as application/json.');
}

function apiRequireUser(?array $user): array
{
    if (!$user) {
        throw new ApiError(401, 'Sign in to continue.');
    }
    return $user;
}

function apiRequireStaff(?array $user): array
{
    apiRequireUser($user);
    if ($user['role'] !== 'admin') {
        throw new ApiError(403, 'This action is available to staff only.');
    }
    return $user;
}

/** Write requests must carry the session CSRF token in the X-CSRF-Token header. */
function apiCheckCsrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
        throw new ApiError(403, 'Missing or invalid CSRF token. Send the csrf_token from GET /api/session in the X-CSRF-Token header.');
    }
}

function apiId(string $value): int
{
    if (!preg_match('/^[1-9][0-9]*$/D', $value)) {
        throw new ApiError(404, 'Not found.');
    }
    return (int) $value;
}

function apiRow(PDO $db, string $sql, array $params, string $missing): array
{
    $query = $db->prepare($sql);
    $query->execute($params);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new ApiError(404, $missing);
    }
    return $row;
}

function apiGuest(PDO $db, int $id): array
{
    return apiRow($db, 'SELECT id, full_name, email, phone FROM guests WHERE id = ?', [$id], 'Guest not found.');
}

function apiRoom(PDO $db, int $id): array
{
    return apiRow($db, 'SELECT * FROM v_room_catalogue WHERE id = ?', [$id], 'Room not found.');
}

function apiRoomType(PDO $db, int $id): array
{
    return apiRow($db, 'SELECT * FROM room_types WHERE id = ?', [$id], 'Room type not found.');
}

function apiReservation(PDO $db, int $id, ?array $user): array
{
    $row = apiRow($db, 'SELECT * FROM v_reservation_report WHERE id = ?', [$id], 'Reservation not found.');
    if ($user['role'] !== 'admin' && (int) $row['guest_id'] !== (int) $user['guest_id']) {
        throw new ApiError(404, 'Reservation not found.');
    }
    $paid = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE reservation_id = ? AND status = 'success'");
    $paid->execute([$id]);
    $row['amount_paid'] = number_format((float) $paid->fetchColumn(), 2, '.', '');
    $row['balance'] = number_format((float) $row['estimated_stay_total'] - (float) $row['amount_paid'], 2, '.', '');
    $row['reference'] = 'R-' . str_pad((string) $row['id'], 4, '0', STR_PAD_LEFT);
    return $row;
}

function apiReservations(PDO $db, array $user, array $query): array
{
    $guestId = $user['role'] === 'admin' ? null : (int) $user['guest_id'];
    if ($guestId === null && isset($query['guest_id']) && $query['guest_id'] !== '') {
        $guestId = fieldInt($query, 'guest_id', 'guest');
    }
    $status = $query['status'] ?? '';
    if ($status !== '' && !isset(STATUS_LABELS[$status])) {
        throw new InvalidArgumentException('Choose a valid reservation status.');
    }
    $search = is_string($query['q'] ?? null) ? mb_substr(trim($query['q']), 0, 80) : '';
    $statement = $db->prepare('SELECT * FROM v_reservation_report WHERE (? IS NULL OR guest_id = ?) ORDER BY arrival DESC, id DESC');
    $statement->execute([$guestId, $guestId]);
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    $reference = preg_match('/^(?:R-|#)0*([1-9][0-9]*)$/iD', $search, $match) ? $match[1] : null;
    return array_values(array_filter($rows, static fn (array $r): bool =>
        ($status === '' || $r['status'] === $status)
        && ($reference !== null ? (string) $r['id'] === $reference
            : ($search === '' || mb_stripos($r['guest_name'] . ' ' . $r['room_number'], $search) !== false))));
}

/** Maps a database error to an HTTP status and a readable message. */
function apiDatabaseError(PDOException $error): ApiError
{
    $message = databaseMessage($error);
    $state = $error->errorInfo[0] ?? '';
    $code = (int) ($error->errorInfo[1] ?? 0);
    $status = match (true) {
        $code === 1142 => 403,
        $state === '23000' && $code === 1062 => 409,
        $state === '23000' => 400,
        $state === '40001', $code === 1205 => 409,
        $state === '45000' && str_contains($message, 'does not exist') => 404,
        $state === '45000' && $message === 'Reservation not found.' => 404,
        $state === '45000' && (str_contains($message, 'already reserved') || str_contains($message, 'status change')
            || str_contains($message, 'out of service') || str_contains($message, 'Cancel and rebook')) => 409,
        $state === '45000' => 400,
        default => 500,
    };
    if ($code === 1142) {
        $message = 'The database account is not allowed to delete records. Run database/09_api_grants.sql.';
    }
    if ($status === 500) {
        error_log($error->getMessage());
    }
    return new ApiError($status, $message);
}
