<?php
/**
 * PDO connection (singleton). Prepared statements ONLY — never concatenate user input into SQL.
 * Usage:  $stmt = db()->prepare('SELECT * FROM classes WHERE id = ?'); $stmt->execute([$id]);
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ]);
    } catch (PDOException $ex) {
        error_log('DB connection failed: ' . $ex->getMessage());
        http_response_code(500);
        exit(APP_ENV === 'development'
            ? 'Database connection failed: ' . e($ex->getMessage())
            : 'Service temporarily unavailable. Please try again shortly.');
    }

    return $pdo;
}