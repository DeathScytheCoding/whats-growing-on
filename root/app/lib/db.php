<?php

declare(strict_types=1);
// Shared by every page: require_once __DIR__ . '/../lib/db.php';
// This folder is outside the web root, so nginx never serves it directly.

// Tests define their own path first, so they never touch real data.
defined('DB_PATH') || define('DB_PATH', '/app/data/whats-growing-on.sqlite');

/** The one database connection for this request. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null)
    {
        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

/** Escape a value for HTML text or a quoted attribute. */
function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
