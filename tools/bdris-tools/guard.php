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
