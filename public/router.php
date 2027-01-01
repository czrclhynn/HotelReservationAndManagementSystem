<?php

// Router for the PHP built-in server: php -S 127.0.0.1:8000 -t public public/router.php
// Sends /api/... requests to the JSON API and serves every other file as usual.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
if (preg_match('#^/api(?:/|$)#', $path) && !is_file(__DIR__ . $path)) {
    require __DIR__ . '/api/index.php';
    return true;
}
return false;
