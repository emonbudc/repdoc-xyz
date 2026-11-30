<?php
declare(strict_types=1);

/**
 * BDRIS forms + record search — shared access guard.
 *
 * Admin always passes; UDC users need the per-application grant
 * (entrepreneur_apps.birth_search_access), same rule as the old tool.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/bdris_tools.php';

/**
 * Per-user saved applications (2026-11-30): every saved application is
 * stamped with its owner's user_id/user_name. saved.php and the tool
 * dashboard only ever show the signed-in user's own applications;
 * admins review other users' applications from the Tool Manager
 * (admin/tool-manager.php?tool=bdris-tools).
 */
function bt_app_owner(): array
{
    $u = current_user();
    return [
        'user_id' => $u ? (int) ($u['id'] ?? 0) : 0,
        'user_name' => $u ? (string) ($u['fullname'] ?? ($u['email'] ?? '')) : '',
    ];
}

function bt_my_user_id(): int
{
    $u = current_user();
    return $u ? (int) ($u['id'] ?? 0) : 0;
}

/**
 * One-time migration: applications saved before per-user ownership
 * existed carry no user_id — assign them to the admin (user_id 1),
 * in both the payload files and index.json. Runs once; the
 * .owners_v1 marker file in the apps folder records completion.
 */
function bt_apps_migrate_owners(): void
{
    $dir = __DIR__ . '/cache/apps/';
    if (!is_dir($dir) || is_file($dir . '.owners_v1')) {
        return;
    }
    $adminName = 'Admin';
    try {
        $st = db()->prepare('SELECT fullname, email FROM users WHERE id = 1');
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $adminName = trim((string) ($row['fullname'] ?? '')) !== ''
                ? (string) $row['fullname']
                : (string) ($row['email'] ?? 'Admin');
        }
    } catch (Throwable $e) {
        // Keep the fallback name; ownership ids still get stamped.
    }
    foreach (glob($dir . '*.json') ?: [] as $file) {
        if (basename($file) === 'index.json') {
            continue;
        }
        $d = json_decode((string) @file_get_contents($file), true);
        if (!is_array($d) || (int) ($d['user_id'] ?? 0) > 0) {
            continue;
        }
        $d['user_id'] = 1;
        $d['user_name'] = $adminName;
        $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            continue;
        }
        $tmp = $file . '.tmp';
        if (@file_put_contents($tmp, $json) !== false) {
            @rename($tmp, $file);
        } else {
            @file_put_contents($file, $json);
        }
        @chmod($file, 0600);
    }
    $indexPath = $dir . 'index.json';
    if (is_file($indexPath)) {
        $lock = @fopen($indexPath . '.lock', 'c+');
        if ($lock !== false) {
            @flock($lock, LOCK_EX);
            $index = json_decode((string) @file_get_contents($indexPath), true);
            if (is_array($index)) {
                $changed = false;
                foreach ($index as $k => $row) {
                    if (is_array($row) && (int) ($row['user_id'] ?? 0) <= 0) {
                        $index[$k]['user_id'] = 1;
                        $index[$k]['user_name'] = $adminName;
                        $changed = true;
                    }
                }
                if ($changed) {
                    $json = json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                    if ($json !== false) {
                        $tmp = $indexPath . '.tmp';
                        if (@file_put_contents($tmp, $json) !== false) {
                            @rename($tmp, $indexPath);
                        } else {
                            @file_put_contents($indexPath, $json);
                        }
                        @chmod($indexPath, 0600);
                    }
                }
            }
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }
    @file_put_contents($dir . '.owners_v1', date('c'));
    @chmod($dir . '.owners_v1', 0600);
}

if (is_logged_in()) {
    try {
        bt_apps_migrate_owners();
    } catch (Throwable $e) {
        // Migration must never break the tools; it retries next visit.
    }
}

if (is_admin() || has_birth_search_access()) {
    return;
}

$script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
$wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
    || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || (string) ($_GET['ajax'] ?? '') === '1'
    || basename($script) === 'birth-search.php'
    || str_contains($script, '/find/data/');

if ($wantsJson) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'forbidden',
        'message' => 'BDRIS Tools access not granted.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (is_logged_in()) {
    flash_set('error', 'বিডিআরআইএস টুলস ব্যবহারের জন্য অ্যাডমিনের অনুমোদন প্রয়োজন।');
    redirect(repdoc_url(is_udc() ? 'Entrepreneur/panel/' : ''));
}

require_login();
