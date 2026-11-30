<?php
declare(strict_types=1);

/**
 * Repdoc — portal subdomain gate (auto_prepend_file).
 *
 * Deployed copy lives at public_html/portal.repdoc.xyz/gate.php and is
 * wired in via the docroot .htaccess (php_value auto_prepend_file);
 * the canonical source is kept at scripts/portal-subdomain/gate.php.
 * Modelled on the tools subdomain gate, with one difference: the
 * portal is admins-only, so a logged-in non-admin gets a 403 here,
 * before any page code runs. The portal pages themselves re-check via
 * require_admin() in the admin layout — this gate is the outer door,
 * not the only lock.
 *
 * Login state is shared with the main site: bootstrap sets the
 * repdoc_sid session cookie on .repdoc.xyz, so the same session works
 * on every *.repdoc.xyz subdomain with no extra plumbing.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) && $path !== '' ? $path : '/';
$path = '/' . ltrim($path, '/');

if (preg_match('#^/(?:tools/(?:.*/)?(?:install|merge)\.php|genaretor/birth/install\.php)$#', $path)) {
    http_response_code(404);
    exit;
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
    redirect(repdoc_url('public/login/') . '?next=' . rawurlencode($next));
}

if (!is_admin()) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>403</title>'
        . '<p style="font:16px/1.6 system-ui,sans-serif;padding:40px;text-align:center">'
        . 'Access denied (403) — the Site Portal is for admins only.<br><br>'
        . '<a href="' . e(repdoc_url('/')) . '">Back to homepage</a></p>';
    exit;
}

require_login();
