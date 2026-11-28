<?php
declare(strict_types=1);

/**
 * Pdf Tools — access guard + shared paths.
 *
 * Login-only area. The subscription gate itself lives in
 * src/pdf_tools.php (pdf_tools_gate) and is checked per tool by the
 * pages and endpoints.
 */

if (!defined('REPDOC_ROOT')) {
    $root = getenv('REPDOC_ROOT');
    if (!is_string($root) || $root === '' || !is_file($root . '/src/bootstrap.php')) {
        $root = dirname(__DIR__, 2); // tools/pdf-tools -> project root
    }
    define('REPDOC_ROOT', $root);
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/pdf_tools.php';

if (!is_logged_in()) {
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if (str_ends_with($script, '/convert.php')) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => false, 'error' => 'লগইন প্রয়োজন।'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // download.php does its own auth: session owner OR the job's
    // one-time token (phone download managers fetch without cookies).
    if (!str_ends_with($script, '/download.php')) {
        require_login();
    }
}
