<?php
declare(strict_types=1);

/**
 * BDRIS Tools — saved-applications JSON → DB migration (Phase 1, step 1খ).
 *
 * One-shot but IDEMPOTENT: records already identical in the
 * bdris_applications table are skipped, changed ones updated, so it
 * can be re-run safely at any time. The JSON store is never deleted
 * or modified — dual-write keeps it current as the rollback path.
 *
 * Two ways to run:
 *   CLI:  php tools/bdris-tools/migrate-apps-db.php [--dry-run]
 *   Web:  open this URL while logged in as an admin (add ?dry_run=1
 *         for a no-write preview). Non-admins get 403.
 *
 * Note: the migration also runs automatically, once, on the first
 * saved-applications list read that finds an empty DB under a
 * non-empty JSON store (see bt_apps_index() in src/bdris_apps.php) —
 * this script exists to run it explicitly and to see the report.
 */

if (PHP_SAPI === 'cli') {
    if (!defined('REPDOC_ROOT')) {
        define('REPDOC_ROOT', dirname(__DIR__, 2));
    }
    require_once REPDOC_ROOT . '/src/bootstrap.php';
    require_once REPDOC_ROOT . '/src/bdris_apps.php';
    $dryRun = in_array('--dry-run', $argv ?? [], true);
    $report = bt_apps_migrate_to_db($dryRun);
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit($report['db_available'] ? 0 : 1);
}

require __DIR__ . '/guard.php';

if (!is_admin()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden: admin only.';
    exit;
}

$dryRun = isset($_GET['dry_run']);
$report = bt_apps_migrate_to_db($dryRun);
header('Content-Type: application/json; charset=utf-8');
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
