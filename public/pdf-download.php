<?php
declare(strict_types=1);

/**
 * Pdf Tools — JSON result download (apex host).
 *
 * Why this lives on the apex: the tools subdomain sits behind a
 * host-level login guard that bounces every cookieless request to the
 * login page, so a phone download manager (which fetches the URL
 * without the browser's cookies) could never reach the tools-host
 * endpoint. The apex serves /public/ paths directly, and the job's
 * one-time token in the URL is the credential. The session cookie is
 * shared on .repdoc.xyz, so the logged-in owner path works here too.
 * All logic lives in pdf_tools_send_download().
 */

if (!defined('REPDOC_ROOT')) {
    $root = getenv('REPDOC_ROOT');
    if (!is_string($root) || $root === '' || !is_file($root . '/src/bootstrap.php')) {
        $root = dirname(__DIR__);
    }
    define('REPDOC_ROOT', $root);
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/pdf_tools.php';

pdf_tools_send_download(
    (string) ($_GET['tool'] ?? ''),
    (string) ($_GET['job'] ?? ''),
    (string) ($_GET['t'] ?? '')
);
