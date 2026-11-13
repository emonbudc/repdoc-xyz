<?php
declare(strict_types=1);

/**
 * VoterSearch — access guard + shared paths.
 *
 * Login-only: any authenticated Repdoc user (admin or approved UDC) may use
 * this tool. No per-application grant and no credit charge.
 */

if (!defined('REPDOC_ROOT')) {
    $root = getenv('REPDOC_ROOT');
    if (!is_string($root) || $root === '' || !is_file($root . '/src/bootstrap.php')) {
        $root = dirname(__DIR__, 2); // tools/votersearch → project root
    }
    define('REPDOC_ROOT', $root);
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

$vsLegacyData = REPDOC_ROOT . '/SEARCH-VOTERLIST/data';
$vsLegacyRoot = REPDOC_ROOT . '/SEARCH-VOTERLIST';

if (!defined('JSON_DIR')) {
    $vsPath = DATA_DIR . '/json';
    foreach ([APP_ROOT . '/json', DATA_DIR . '/json', $vsLegacyData . '/json', $vsLegacyRoot . '/json'] as $vsCandidate) {
        if (is_dir($vsCandidate)) { $vsPath = $vsCandidate; break; }
    }
    define('JSON_DIR', $vsPath);
}
if (!defined('COORD_DIR')) {
    $vsPath = DATA_DIR . '/coords';
    foreach ([APP_ROOT . '/coords', DATA_DIR . '/coords', $vsLegacyData . '/coords', $vsLegacyRoot . '/coords'] as $vsCandidate) {
        if (is_dir($vsCandidate)) { $vsPath = $vsCandidate; break; }
    }
    define('COORD_DIR', $vsPath);
}
if (!defined('PDF_DIR')) {
    $vsPath = DATA_DIR . '/pdfs';
    foreach ([APP_ROOT . '/pdf', APP_ROOT . '/pdfs', DATA_DIR . '/pdfs', DATA_DIR . '/pdf', $vsLegacyData . '/pdfs', $vsLegacyData . '/pdf'] as $vsCandidate) {
        if (is_dir($vsCandidate)) { $vsPath = $vsCandidate; break; }
    }
    define('PDF_DIR', $vsPath);
}
if (!defined('README_PATH')) {
    $vsPath = DATA_DIR . '/SOURCE-README.md';
    foreach ([APP_ROOT . '/README.md', DATA_DIR . '/SOURCE-README.md', $vsLegacyData . '/SOURCE-README.md', $vsLegacyRoot . '/README.md'] as $vsCandidate) {
        if (is_file($vsCandidate)) { $vsPath = $vsCandidate; break; }
    }
    define('README_PATH', $vsPath);
}
if (!defined('DB_PATH'))     define('DB_PATH', DATA_DIR . '/voters.sqlite');
if (!defined('SECRET_PATH')) define('SECRET_PATH', DATA_DIR . '/secret.key');

if (!is_dir(DATA_DIR)) {
    @mkdir(DATA_DIR, 0755, true);
}
if (is_dir(DATA_DIR) && !is_file(DATA_DIR . '/.htaccess')) {
    @file_put_contents(
        DATA_DIR . '/.htaccess',
        "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
        . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n"
    );
}
