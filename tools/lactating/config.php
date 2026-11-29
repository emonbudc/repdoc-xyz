<?php
declare(strict_types=1);

/**
 * মাতৃত্বকালীন ভাতা প্যাকেজ — access guard + shared paths.
 *
 * Admin-only tool (owner's decision, 2026-11-29): entrepreneurs and
 * regular users never reach these pages, and there is no charge.
 */

if (!defined('REPDOC_ROOT')) {
    $root = getenv('REPDOC_ROOT');
    if (!is_string($root) || $root === '' || !is_file($root . '/src/bootstrap.php')) {
        $root = dirname(__DIR__, 2); // tools/lactating -> project root
    }
    define('REPDOC_ROOT', $root);
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/my_union.php';
require_once REPDOC_ROOT . '/src/lactating.php';

require_login();

if (!is_admin()) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>অনুমতি নেই | Repdoc</title></head>'
        . '<body style="font-family:sans-serif;text-align:center;padding:60px 20px">'
        . '<h1>এই টুলটি শুধু অ্যাডমিনের জন্য</h1>'
        . '<p>মাতৃত্বকালীন ভাতা প্যাকেজ টুলটি শুধু অ্যাডমিন অ্যাকাউন্টে ব্যবহার করা যায়।</p>'
        . '<p><a href="' . e(repdoc_url('public/login/')) . '">লগইন পেজে যান</a></p>'
        . '</body></html>';
    exit;
}
