<?php
declare(strict_types=1);

/**
 * VoterSearch — access guard + shared paths.
 *
 * Login-only: any authenticated Repdoc user (admin or approved UDC) may use
 * this tool. No per-application grant and no credit charge.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2)); // tools/votersearch → project root
}
require_once REPDOC_ROOT . '/src/bootstrap.php';

if (!defined('REPDOC_SKIP_AUTH') && !is_logged_in()) {
    $isApi = strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false;
    if ($isApi) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => false, 'error' => 'Login required.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    require_login();
}

if (!defined('APP_ROOT'))    define('APP_ROOT', __DIR__);
if (!defined('DATA_DIR'))    define('DATA_DIR', APP_ROOT . '/data');
if (!defined('DB_PATH'))     define('DB_PATH', DATA_DIR . '/voters.sqlite');
if (!defined('SECRET_PATH')) define('SECRET_PATH', DATA_DIR . '/secret.key');
if (!defined('PDF_DIR'))     define('PDF_DIR', DATA_DIR . '/pdfs');
