<?php
date_default_timezone_set('Asia/Colombo');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps
    ]);
    session_start();
}

/*
 * Database credentials:
 * - Local XAMPP defaults are shown below.
 * - On InfinityFree, replace these 4 values with the MySQL details
 *   from your InfinityFree Control Panel (VistaPanel -> MySQL Databases):
 *     $host     = 'sqlXXX.infinityfree.com';
 *     $dbname   = 'if0_XXXXXXXX_electricity';
 *     $username = 'if0_XXXXXXXX';
 *     $password = 'YOUR_MYSQL_PASSWORD';
 */
$host = 'localhost';
$dbname = 'electricity_monitoring';
$username = 'root';
$password = '';

$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        $pdoOptions
    );
    try {
        $pdo->exec("SET time_zone = '+05:30'");
    } catch (PDOException $tzEx) {
        // Ignore if host restricts session time_zone changes.
    }
} catch (PDOException $e) {
    error_log('PowerWatch database connection error: ' . $e->getMessage());
    http_response_code(503);
    die('Service temporarily unavailable. Please try again later.');
}
