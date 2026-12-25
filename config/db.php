<?php
// config/db.php - Dual-mode database connection (MySQL on WAMP/Server + SQLite3 on Android APK)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Karachi');

require_once __DIR__ . '/sqlite_mysqli.php';

function bakery_db_driver(): string {
    $envDriver = getenv('APP_DB_DRIVER') ?: getenv('BAKERY_DB_DRIVER') ?: getenv('KIRYANA_DB_DRIVER');
    if ($envDriver) {
        return strtolower(trim($envDriver));
    }
    if (getenv('APP_SQLITE_PATH') || getenv('BAKERY_SQLITE_PATH') || getenv('KIRYANA_SQLITE_PATH')) {
        return 'sqlite';
    }
    return extension_loaded('mysqli') ? 'mysql' : 'sqlite';
}

function bakery_sqlite_path(): string {
    return getenv('APP_SQLITE_PATH')
        ?: getenv('BAKERY_SQLITE_PATH')
        ?: getenv('KIRYANA_SQLITE_PATH')
        ?: (__DIR__ . '/../database/bakery.db');
}

function get_db() {
    static $conn = null;
    if ($conn !== null) {
        return $conn;
    }

    $driver = bakery_db_driver();

    if ($driver === 'sqlite') {
        $sqlitePath = bakery_sqlite_path();
        $needsInit = !file_exists($sqlitePath) || filesize($sqlitePath) === 0;
        $conn = new SqliteMysqliConn($sqlitePath);
        if ($conn->connect_error) {
            die('SQLite Connection Error: ' . htmlspecialchars($conn->connect_error));
        }
        if (!$needsInit) {
            $chk = $conn->query("SHOW TABLES LIKE 'branches'");
            $chkExp = $conn->query("SHOW TABLES LIKE 'expenses'");
            if (!$chk || $chk->num_rows === 0 || !$chkExp || $chkExp->num_rows === 0) {
                $needsInit = true;
            }
        }
        if ($needsInit) {
            require_once __DIR__ . '/../database/setup.php';
            bakery_run_setup($conn, 'sqlite');
        }
        return $conn;
    }

    // MySQL Mode (WAMP / Online Server)
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'Lakhawaja@090078601';
    $dbName = getenv('DB_NAME') ?: 'bakery_karkhana';
    $port = (int)(getenv('DB_PORT') ?: 3306);

    $tmp = @new mysqli($host, $user, $pass, '', $port);
    if ($tmp->connect_error) {
        die('MySQL Connection Error: ' . htmlspecialchars($tmp->connect_error));
    }
    $tmp->set_charset('utf8mb4');
    $tmp->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $tmp->select_db($dbName);
    $conn = $tmp;

    $chk = $conn->query("SHOW TABLES LIKE 'branches'");
    $chkExp = $conn->query("SHOW TABLES LIKE 'expenses'");
    if (!$chk || $chk->num_rows === 0 || !$chkExp || $chkExp->num_rows === 0) {
        require_once __DIR__ . '/../database/setup.php';
        bakery_run_setup($conn, 'mysql');
    }

    return $conn;
}
