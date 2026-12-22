<?php
declare(strict_types=1);

/**
 * Repdoc — admin backup panel DISABLED (owner order, 2026-12-23).
 *
 * Backup creation/download/delete from the admin panel is turned off so
 * an admin session alone cannot take a bulk data ZIP. The underlying
 * backup engine (src/backup.php) and the CLI cron entry point
 * (scripts/backup.php, CLI-only) are untouched — scheduled server-side
 * backups keep working. To re-enable the panel, restore this file from
 * git history (commit before this change) and re-add the menu entries
 * in admin/includes/layout.php.
 */

http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
exit('ব্যাকআপ প্যানেল বন্ধ আছে।');
