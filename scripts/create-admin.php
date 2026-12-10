<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__) . '/app/database.php';
require dirname(__DIR__) . '/app/hotel.php';
require dirname(__DIR__) . '/app/accounts.php';

try {
    $email = fieldText(['email' => $argv[1] ?? null], 'email', 'Email', 254);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Supply a valid email address.');
    }
    $name = fieldText(['name' => $argv[2] ?? null], 'name', 'Name', 120);
    $password = stream_get_line(STDIN, 256, "\n");
    $hash = accountPasswordHash(rtrim((string) $password, "\r"));
    $db = connectDatabase();
    $query = $db->prepare("INSERT INTO users (email, full_name, password_hash, role) VALUES (?, ?, ?, 'admin')");
    $query->execute([$email, $name, $hash]);
    echo "Admin account created.\n";
} catch (InvalidArgumentException | PDOException $error) {
    fwrite(STDERR, ($error instanceof PDOException ? databaseMessage($error) : $error->getMessage()) . PHP_EOL);
    exit(1);
}
