<?php
declare(strict_types=1);

/**
 * Database connection singleton using PHP PDO (SQLite for zero-config demo).
 * Easily portable to PostgreSQL/MySQL by changing the DSN and driver.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbDir = dirname(__DIR__) . '/database';
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0755, true);
    }

    $dbPath = $dbDir . '/auto_ihssen.sqlite';
    $isNew = !file_exists($dbPath) || filesize($dbPath) === 0;

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = WAL;');

    if ($isNew) {
        $schemaFile = $dbDir . '/schema.sql';
        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            if ($sql !== false) {
                $pdo->exec($sql);
            }
        }
        $seedFile = $dbDir . '/seed.php';
        if (file_exists($seedFile)) {
            require_once $seedFile;
            if (function_exists('seedDatabase')) {
                seedDatabase($pdo);
            }
        }
    }

    return $pdo;
}
