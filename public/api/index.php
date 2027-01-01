<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/database.php';
require dirname(__DIR__, 2) . '/app/hotel.php';
require dirname(__DIR__, 2) . '/app/accounts.php';
require dirname(__DIR__, 2) . '/app/api.php';

date_default_timezone_set('Asia/Manila');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Optional CORS: list allowed origins in config.local.php under 'api_cors_origins'.
// The bundled pages are served from the same origin, so they do not need CORS.
$config = is_file(dirname(__DIR__, 2) . '/config.local.php') ? require dirname(__DIR__, 2) . '/config.local.php' : [];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $config['api_cors_origins'] ?? [], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Vary: Origin');
}
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Path after /api, for example /guests/3. Works with the router and with /api/index.php/guests/3.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$path = preg_replace('#^.*?/api(?:/index\.php)?#', '', $path);
$segments = array_values(array_filter(explode('/', trim($path, '/')), static fn ($s) => $s !== ''));
$method = $_SERVER['REQUEST_METHOD'];
$resource = $segments[0] ?? '';
$id = $segments[1] ?? null;
$sub = $segments[2] ?? null;
if (count($segments) > 3) {
    apiSend(404, ['error' => 'Not found.']);
}

function apiAllow(string $method, array $allowed): void
{
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        throw new ApiError(405, 'Method ' . $method . ' is not allowed here.');
    }
}

try {
    if ($resource === 'openapi.json' || $resource === 'docs') {
        apiAllow($method, ['GET']);
        if ($resource === 'docs') {
            header('Content-Type: text/html; charset=utf-8');
            readfile(__DIR__ . '/docs.html');
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        readfile(__DIR__ . '/openapi.json');
        exit;
    }
    if (!is_file(dirname(__DIR__, 2) . '/config.local.php')) {
        throw new ApiError(503, 'Missing config.local.php.');
    }
    $db = connectDatabase();
    $user = signedInUser($db);

    // Public routes
    if ($resource === '' ) {
        apiAllow($method, ['GET']);
        apiSend(200, ['data' => ['name' => 'Garden Stay API', 'docs' => '/api/docs', 'openapi' => '/api/openapi.json']]);
    }
    if ($resource === 'health') {
        apiAllow($method, ['GET']);
        $db->query('SELECT 1');
        apiSend(200, ['data' => ['status' => 'ok', 'database' => 'connected']]);
    }
    if ($resource === 'session') {
        if ($method === 'GET') {
            apiSend(200, ['data' => [
                'user' => $user ? ['id' => (int) $user['id'], 'full_name' => $user['full_name'], 'role' => $user['role'],
                    'guest_id' => $user['guest_id'] === null ? null : (int) $user['guest_id']] : null,
                'csrf_token' => $_SESSION['csrf'],
            ]]);
        }
        if ($method === 'POST') {
            $input = apiInput();
            apiCheckCsrf();
            $role = $input['role'] ?? null;
            if ($role !== null && !in_array($role, ['guest', 'admin'], true)) {
                throw new InvalidArgumentException('Role must be guest or admin.');
            }
            try {
                signIn($db, $input, $role);
            } catch (InvalidArgumentException $error) {
                throw new ApiError(401, $error->getMessage());
            }
            $user = signedInUser($db);
            apiSend(200, ['data' => ['user' => ['id' => (int) $user['id'], 'full_name' => $user['full_name'], 'role' => $user['role']],
                'csrf_token' => $_SESSION['csrf']]]);
        }
        if ($method === 'DELETE') {
            apiCheckCsrf();
            $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
            session_regenerate_id(true);
            apiSend(200, ['data' => ['signed_out' => true, 'csrf_token' => $_SESSION['csrf']]]);
        }
        apiAllow($method, ['GET', 'POST', 'DELETE']);
    }

    if ($resource === 'room-types' && $method === 'GET' && $id === null) {
        apiSend(200, ['data' => $db->query('SELECT * FROM room_types ORDER BY nightly_rate, name')->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($resource === 'rooms' && $method === 'GET' && $id === null) {
        apiSend(200, ['data' => $db->query('SELECT * FROM v_room_catalogue ORDER BY room_number')->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if ($resource === 'rooms' && $id === 'availability') {
        apiAllow($method, ['GET']);
        $rooms = availableRooms($db, $_GET);
        apiSend(200, ['data' => $rooms, 'meta' => ['arrival' => $_GET['arrival'] ?? null,
            'departure' => $_GET['departure'] ?? null, 'party_size' => $_GET['party_size'] ?? null, 'count' => count($rooms)]]);
    }
    if ($resource === 'rooms' && $method === 'GET' && $id !== null && $sub === null) {
        apiSend(200, ['data' => apiRoom($db, apiId($id))]);
    }

    // Everything below needs a signed-in user.
    apiRequireUser($user);
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        apiCheckCsrf();
    }

    switch ($resource) {
        case 'guests':
            apiRequireStaff($user);
            if ($id === null) {
                if ($method === 'GET') {
                    $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
                    $rows = $db->query('SELECT id, full_name, email, phone FROM guests ORDER BY full_name, id')->fetchAll(PDO::FETCH_ASSOC);
                    if ($search !== '') {
                        $rows = array_values(array_filter($rows, static fn ($g) => mb_stripos($g['full_name'] . ' ' . $g['email'], $search) !== false));
                    }
                    apiSend(200, ['data' => $rows, 'meta' => ['count' => count($rows)]]);
                }
                apiAllow($method, ['GET', 'POST']);
                $input = apiInput();
                unset($input['id']);
                saveGuest($db, $input);
                $guest = apiGuest($db, (int) $db->lastInsertId());
                header('Location: /api/guests/' . $guest['id']);
                apiSend(201, ['data' => $guest]);
            }
            $guestId = apiId($id);
            if ($sub !== null) {
                throw new ApiError(404, 'Not found.');
            }
            if ($method === 'GET') {
                apiSend(200, ['data' => apiGuest($db, $guestId)]);
            }
            if ($method === 'PUT' || $method === 'PATCH') {
                apiGuest($db, $guestId);
                $input = apiInput();
                if ($method === 'PATCH') {
                    $input += apiGuest($db, $guestId);
                }
                $input['id'] = (string) $guestId;
                saveGuest($db, $input);
                apiSend(200, ['data' => apiGuest($db, $guestId)]);
            }
            if ($method === 'DELETE') {
                apiGuest($db, $guestId);
                $used = $db->prepare('SELECT (SELECT COUNT(*) FROM reservations WHERE guest_id = ?) + (SELECT COUNT(*) FROM users WHERE guest_id = ?)');
                $used->execute([$guestId, $guestId]);
                if ((int) $used->fetchColumn() > 0) {
                    throw new ApiError(409, 'This guest has reservations or an account and cannot be deleted.');
                }
                $db->prepare('DELETE FROM guests WHERE id = ?')->execute([$guestId]);
                apiSend(200, ['data' => ['deleted' => true, 'id' => $guestId]]);
            }
            apiAllow($method, ['GET', 'PUT', 'PATCH', 'DELETE']);
            break;

        case 'rooms':
            apiRequireStaff($user);
            if ($id === null) {
                apiAllow($method, ['POST']);
                $input = apiInput();
                unset($input['id']);
                $input += ['floor' => '', 'service_status' => 'available'];
                saveRoom($db, $input);
                $room = apiRoom($db, (int) $db->lastInsertId());
                header('Location: /api/rooms/' . $room['id']);
                apiSend(201, ['data' => $room]);
            }
            $roomId = apiId($id);
            if ($method === 'PUT' || $method === 'PATCH') {
                $current = apiRoom($db, $roomId);
                $input = apiInput();
                if ($method === 'PATCH') {
                    $input += ['room_number' => $current['room_number'], 'room_type_id' => $current['room_type_id'],
                        'floor' => $current['floor'] ?? '', 'service_status' => $current['service_status']];
                }
                $input += ['floor' => ''];
                $input['floor'] = $input['floor'] === null ? '' : (string) $input['floor'];
                $input['id'] = (string) $roomId;
                saveRoom($db, $input);
                apiSend(200, ['data' => apiRoom($db, $roomId)]);
            }
            apiAllow($method, ['GET', 'PUT', 'PATCH']);
            break;

        case 'room-types':
            apiRequireStaff($user);
            if ($id === null) {
                apiAllow($method, ['GET', 'POST']);
                $input = apiInput();
                unset($input['id']);
                $input += ['description' => ''];
                saveRoomType($db, $input);
                $type = apiRoomType($db, (int) $db->lastInsertId());
                header('Location: /api/room-types/' . $type['id']);
                apiSend(201, ['data' => $type]);
            }
            $typeId = apiId($id);
            apiRoomType($db, $typeId);
            if ($method === 'GET') {
                apiSend(200, ['data' => apiRoomType($db, $typeId)]);
            }
            if ($method === 'PUT' || $method === 'PATCH') {
                $input = apiInput();
                if ($method === 'PATCH') {
                    $input += apiRoomType($db, $typeId);
                }
                $input += ['description' => ''];
                $input['id'] = (string) $typeId;
                saveRoomType($db, $input);
                apiSend(200, ['data' => apiRoomType($db, $typeId)]);
            }
            apiAllow($method, ['GET', 'PUT', 'PATCH']);
            break;

        case 'reservations':
            if ($id === null) {
                if ($method === 'GET') {
                    $rows = apiReservations($db, $user, $_GET);
                    apiSend(200, ['data' => $rows, 'meta' => ['count' => count($rows)]]);
                }
                apiAllow($method, ['GET', 'POST']);
                $input = apiInput();
                if ($user['role'] === 'guest') {
                    $input['guest_id'] = (string) $user['guest_id'];
                }
                [$arrival, $departure] = stayDates($input);
                $call = $db->prepare('CALL book_room(?, ?, ?, ?, ?, @new_reservation)');
                $call->execute([fieldInt($input, 'guest_id', 'guest'), fieldInt($input, 'room_id', 'room'),
                    $arrival, $departure, fieldInt($input, 'party_size', 'party size', 255)]);
                $call->closeCursor();
                $newId = (int) $db->query('SELECT @new_reservation')->fetchColumn();
                header('Location: /api/reservations/' . $newId);
                apiSend(201, ['data' => apiReservation($db, $newId, $user)]);
            }
            $reservationId = apiId($id);
            if ($sub === null) {
                if ($method === 'GET') {
                    apiSend(200, ['data' => apiReservation($db, $reservationId, $user)]);
                }
                if ($method === 'DELETE') {
                    apiReservation($db, $reservationId, $user);
                    changeStatus($db, ['id' => (string) $reservationId, 'status' => 'cancelled'], $user);
                    apiSend(200, ['data' => apiReservation($db, $reservationId, $user)]);
                }
                apiAllow($method, ['GET', 'DELETE']);
            }
            if ($sub === 'status') {
                apiAllow($method, ['PATCH', 'PUT']);
                apiReservation($db, $reservationId, $user);
                $input = apiInput();
                changeStatus($db, ['id' => (string) $reservationId, 'status' => $input['status'] ?? ''], $user);
                apiSend(200, ['data' => apiReservation($db, $reservationId, $user)]);
            }
            if ($sub === 'payments') {
                if ($method === 'GET') {
                    apiReservation($db, $reservationId, $user);
                    $query = $db->prepare('SELECT id, reservation_id, amount, method, status, paid_at FROM payments WHERE reservation_id = ? ORDER BY id');
                    $query->execute([$reservationId]);
                    apiSend(200, ['data' => $query->fetchAll(PDO::FETCH_ASSOC)]);
                }
                apiAllow($method, ['GET', 'POST']);
                apiReservation($db, $reservationId, $user);
                $input = apiInput();
                $input['reservation_id'] = (string) $reservationId;
                $input['request_token'] ??= bin2hex(random_bytes(32));
                $input['outcome'] = $input['outcome'] ?? 'success';
                recordMockPayment($db, $input, $user);
                apiSend(201, ['data' => apiReservation($db, $reservationId, $user)]);
            }
            throw new ApiError(404, 'Not found.');

        case 'payments':
            apiAllow($method, ['GET']);
            apiSend(200, ['data' => paymentRecords($db, $user['role'] === 'admin' ? null : (int) $user['guest_id'])]);

        case 'audit':
            apiRequireStaff($user);
            apiAllow($method, ['GET']);
            apiSend(200, ['data' => $db->query('SELECT a.*, g.full_name AS guest_name, rm.room_number
                FROM reservation_audit AS a
                JOIN reservations AS r ON r.id = a.reservation_id
                JOIN guests AS g ON g.id = r.guest_id
                JOIN rooms AS rm ON rm.id = r.room_id
                ORDER BY a.id DESC LIMIT 500')->fetchAll(PDO::FETCH_ASSOC)]);
    }

    throw new ApiError(404, 'Not found.');
} catch (ApiError $error) {
    apiSend($error->status, ['error' => $error->getMessage()]);
} catch (InvalidArgumentException $error) {
    apiSend(400, ['error' => $error->getMessage()]);
} catch (PDOException $error) {
    $mapped = apiDatabaseError($error);
    apiSend($mapped->status, ['error' => $mapped->getMessage()]);
} catch (Throwable $error) {
    error_log(get_class($error) . ' in the hotel API: ' . $error->getMessage());
    apiSend(500, ['error' => 'The server could not complete that request.']);
}
