<?php
/**
 * โหลด Config และเชื่อมต่อ PDO MySQL
 */

function app_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $path = __DIR__ . '/../config/config.php';
    if (!is_file($path)) {
        http_response_code(500);
        exit('ไม่พบไฟล์ config/config.php กรุณาคัดลอกจาก config/config.sample.php');
    }
    $cfg = require $path;
    date_default_timezone_set($cfg['app']['timezone'] ?? 'Asia/Bangkok');
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $db = app_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        (int)($db['port'] ?? 3306),
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    require_once __DIR__ . '/migrator.php';
    rmut17_auto_migrate($pdo, $db);
    return $pdo;
}

function tbl(string $name): string
{
    $prefix = app_config()['db']['prefix'] ?? 'rmut17_';
    return $prefix . $name;
}
