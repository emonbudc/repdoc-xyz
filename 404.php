<?php
declare(strict_types=1);

/**
 * Repdoc — 404 / 403 entry point.
 *
 * Served via ErrorDocument (404 and 403) and safe to open directly.
 * Design: src/error_page.php (owner-approved 2026-12-12). Bad-request
 * logging is best-effort: a DB/bootstrap failure must never block the
 * error page itself.
 */

/* Legacy URLs Google still knows (GSC crawled-not-indexed, Dec 2026):
 * 301 them to their closest live equivalents instead of a bare 404.
 * .htaccess cannot carry these — host FTP rejects .htaccess uploads. */
$__legacyRedirects = [
    '/jonmo-nibondhon-songsodhon/'          => '/blogs/jonmo-nibondhon-songshodhon-guide/',
    '/namjari-khoroch/'                     => '/blogs/namjari-mutation-guide/',
    '/dolil-likhon-shikkha/'                => '/blogs/sokol-doliler-format/',
    '/land/'                                => '/fee-calculator/',
    '/land/land-registration-fee-calculator/' => '/fee-calculator/',
];
$__reqPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
if (isset($__legacyRedirects[$__reqPath])) {
    header('Location: https://repdoc.xyz' . $__legacyRedirects[$__reqPath], true, 301);
    exit;
}

$status = (int) ($_SERVER['REDIRECT_STATUS'] ?? 404);
if (!in_array($status, [403, 404], true)) $status = 404;

// Track unauthorized / missing URLs (admin → Bad Requests). Only genuine
// ErrorDocument hits are logged; opening /404.php directly is not a bad URL.
// Guarded: any failure here still renders the error page below.
$badSig = null;
if (isset($_SERVER['REDIRECT_STATUS'])) {
    try {
        if (!defined('REPDOC_NO_AUTO_SESSION')) {
            define('REPDOC_NO_AUTO_SESSION', true);
        }
        ob_start();
        require_once __DIR__ . '/src/bootstrap.php';
        $sig = repdoc_log_bad_request($status);
        ob_end_clean();
        $badSig = is_string($sig) ? $sig : null;
    } catch (Throwable $e) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        $badSig = null;
    }
}

require_once __DIR__ . '/src/error_page.php';
repdoc_error_page($status, $badSig);
