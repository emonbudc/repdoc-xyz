<?php
declare(strict_types=1);

/**
 * Repdoc — tools subdomain gate (deployed copy).
 *
 * This file deploys to public_html/tools.repdoc.xyz/gate.php — the
 * subdomain's own document root — where the subdomain .htaccess
 * loads it via php_value auto_prepend_file before every PHP page.
 * The canonical source copy is kept at scripts/tools-subdomain/
 * gate.php; keep the two in sync. (scripts/** and *.htaccess are
 * excluded from the FTP deploy, which is why this deployable copy
 * exists: gate fixes must reach the host through a normal push.)
 *
 * Rules:
 *  - install.php endpoints never run on the subdomain.
 *  - The BDRIS photo-relay phone page (relay.php) is exempt from
 *    the login gate: the phone scanning the QR is NOT logged in;
 *    its only credential is the single-use relay token, checked
 *    inside relay.php itself (create actions there still require a
 *    logged-in BDRIS session).
 *  - Login/register/logout live only on the apex; bootstrap bounces
 *    those paths, so the gate lets them through.
 *  - Everything else needs a logged-in session; guests go to the
 *    apex login and return to the exact tools URL afterwards
 *    (repdoc_safe_next allows own-domain absolute URLs). The
 *    session cookie domain is .repdoc.xyz, so the apex login is
 *    valid here immediately.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) && $path !== '' ? $path : '/';
$path = '/' . ltrim($path, '/');

if (preg_match('#^/(?:tools/(?:.*/)?install\.php|genaretor/birth/install\.php)$#', $path)) {
    http_response_code(404);
    exit;
}

if ($path === '/tools/bdris-tools/relay.php') {
    return;
}

if (preg_match('#^/public/(?:login(?:/|$)|logout\.php$|register(?:/|$))#', $path)) {
    return;
}

$wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
    || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || (string) ($_GET['ajax'] ?? '') === '1';

if (!is_logged_in()) {
    if ($wantsJson) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'login_required',
            'message' => 'Login required.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $next = $path;
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    if ($query !== '') {
        $next .= '?' . $query;
    }
    // Single login page: always the apex login, returning to this
    // subdomain afterwards (repdoc_safe_next allows own-domain URLs).
    redirect('https://repdoc.xyz/public/login/?next=' . rawurlencode('https://tools.repdoc.xyz' . $next));
}

require_login();
