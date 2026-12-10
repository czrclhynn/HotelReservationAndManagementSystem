<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/database.php';
require dirname(__DIR__) . '/app/hotel.php';

date_default_timezone_set('Asia/Manila');

if (PHP_SAPI !== 'cli') {
    exit(1);
}

if (($argv[1] ?? '') === '--worker') {
    $db = connectDatabase();
    $db->exec('SET SESSION innodb_lock_wait_timeout = 15');
    echo $db->query('SELECT CONNECTION_ID()')->fetchColumn() . PHP_EOL;
    flush();
    try {
        echo createReservation($db, [
            'guest_id' => $argv[2], 'room_id' => $argv[3], 'arrival' => $argv[4],
            'departure' => $argv[5], 'party_size' => 1,
        ]) . PHP_EOL;
    } catch (PDOException $error) {
        if (($error->errorInfo[0] ?? null) !== '45000') {
            throw $error;
        }
        echo databaseMessage($error) . PHP_EOL;
    }
    exit;
}

// This creates fictional fixtures. Run against a disposable setup.
$monitorUser = getenv('HOTEL_TEST_DBA_USER');
if (!$monitorUser) {
    throw new RuntimeException('Set HOTEL_TEST_DBA_USER to a local account with PROCESS privilege.');
}
$config = require dirname(__DIR__) . '/config.local.php';
$monitor = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'], $config['port']),
    $monitorUser, getenv('HOTEL_TEST_DBA_PASSWORD') ?: '');
$lockWaits = $monitor->prepare('
    SELECT COUNT(DISTINCT waiter.trx_mysql_thread_id)
    FROM information_schema.INNODB_LOCK_WAITS AS waits
    JOIN information_schema.INNODB_TRX AS waiter ON waiter.trx_id = waits.requesting_trx_id
    JOIN information_schema.INNODB_TRX AS blocker ON blocker.trx_id = waits.blocking_trx_id
    WHERE waiter.trx_mysql_thread_id IN (?, ?) AND blocker.trx_mysql_thread_id = ?
');
$db = connectDatabase();
$gateId = (int) $db->query('SELECT CONNECTION_ID()')->fetchColumn();
$ref = bin2hex(random_bytes(4));
saveRoomType($db, ['name' => "Concurrency $ref", 'capacity' => 2, 'nightly_rate' => '1000']);
saveRoom($db, ['room_number' => "R$ref", 'room_type_id' => $db->lastInsertId(), 'service_status' => 'available']);
$room = (int) $db->lastInsertId();
$guests = [];
foreach ([1, 2] as $number) {
    saveGuest($db, ['full_name' => "Race Guest $number", 'email' => "race-$ref-$number@example.test"]);
    $guests[] = (int) $db->lastInsertId();
}

$workers = [];
$db->beginTransaction();
$db->query("SELECT id FROM rooms WHERE id = $room FOR UPDATE")->fetchColumn();
try {
    foreach ($guests as $guest) {
        $command = [PHP_BINARY, __FILE__, '--worker', (string) $guest, (string) $room,
            date('Y-m-d', strtotime('+1 day')), date('Y-m-d', strtotime('+3 days'))];
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not launch a booking worker.');
        }
        fclose($pipes[0]);
        $workers[] = [$process, $pipes[1], $pipes[2], (int) fgets($pipes[1])];
    }

    $workerIds = array_column($workers, 3);
    $deadline = microtime(true) + 8;
    do {
        $lockWaits->execute([$workerIds[0], $workerIds[1], $gateId]);
        $waiting = (int) $lockWaits->fetchColumn();
        $lockWaits->closeCursor();
        if ($waiting < 2) {
            usleep(50_000);
        }
    } while ($waiting < 2 && microtime(true) < $deadline);
} finally {
    $db->rollBack();
}

$outcomes = [];
foreach ($workers as [$process, $stdout, $stderr, $connectionId]) {
    $outcomes[] = trim(stream_get_contents($stdout));
    $errors = trim(stream_get_contents($stderr));
    fclose($stdout);
    fclose($stderr);
    if (proc_close($process) !== 0) {
        throw new RuntimeException("Booking session $connectionId failed: $errors");
    }
}

$reservationCount = (int) $db->query("SELECT COUNT(*) FROM reservations WHERE room_id = $room")->fetchColumn();
$auditCount = (int) $db->query("SELECT COUNT(*) FROM reservation_audit AS a
    JOIN reservations AS r ON r.id = a.reservation_id WHERE r.room_id = $room")->fetchColumn();
$successCount = count(array_filter($outcomes, static fn(string $result): bool => str_starts_with($result, 'Reservation #')));
$conflictCount = count(array_filter($outcomes, static fn(string $result): bool => str_contains($result, 'already reserved')));
if ($waiting !== 2 || $successCount !== 1 || $conflictCount !== 1 || $reservationCount !== 1 || $auditCount !== 1) {
    throw new RuntimeException(json_encode(compact('waiting', 'outcomes', 'reservationCount', 'auditCount')));
}

echo "PASS Two independent sessions waited on the same room lock." . PHP_EOL;
echo implode(PHP_EOL, $outcomes) . PHP_EOL;
echo "PASS One reservation and one audit row were committed." . PHP_EOL;
