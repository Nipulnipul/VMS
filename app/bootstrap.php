<?php
declare(strict_types=1);

$secureCookie = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
// Keep session cookies unavailable to scripts and restrict cross-site sending.
session_set_cookie_params([
    'httponly' => true,
    'secure' => $secureCookie,
    'samesite' => 'Lax',
]);
// Start the session before any route reads or updates the signed-in user.
session_start();

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Setup required: copy config.example.php to config.php and configure the database.');
}

$config = require $configPath;
date_default_timezone_set($config['timezone'] ?? 'Asia/Colombo');
$database = $config['database'];
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $database['host'],
    $database['port'],
    $database['name'],
    $database['charset']
);

try {
    $pdo = new PDO($dsn, $database['username'], $database['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    exit('Could not connect to MySQL. Check config.php and make sure MySQL is running.');
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
