<?php
// Connection file to be included with include/require
// Expects DB_HOST, DB_NAME, DB_USER, DB_PASS to be defined (e.g., in config.php)

function get_db()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            $passwordStatus = DB_PASS === '' ? 'no password' : 'a configured password';
            throw new RuntimeException(
                "Database connection failed for MySQL user '" . DB_USER . "' on host '" . DB_HOST .
                "' using " . $passwordStatus . ". Check D:\\emailSystem\\config.php and set DB_USER/DB_PASS " .
                "to the same credentials you use for MySQL. Original error: " . $e->getMessage(),
                0,
                $e
            );
        }
    }
    return $pdo;
}
