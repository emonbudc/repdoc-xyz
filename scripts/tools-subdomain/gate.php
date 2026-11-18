<?php
declare(strict_types=1);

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

require_login();
