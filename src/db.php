<?php
/**
 * db.php - the ONE place your pages get a database connection.
 *
 * Usage in any page:
 *     require __DIR__ . '/../src/db.php';
 *     $db = getDb();
 *
 * Why it looks like this:
 * - __DIR__ builds the path from where THIS file lives, so the project runs on
 *   any computer (Codespaces, a college PC, the moderator's PC) with no changes.
 * - ERRMODE_EXCEPTION makes a failed query stop with a clear error message
 *   instead of failing silently.
 * - foreign_keys must be switched on for every connection in SQLite.
 *
 * You write your own queries, pages and routines. Do not hard-code
 * machine-specific paths (such as C:\ or /home/...) anywhere in your project.
 */

function getDb(): PDO
{
    $file = __DIR__ . '/../database/app.sqlite';

    $db = new PDO('sqlite:' . $file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');

    return $db;
}
