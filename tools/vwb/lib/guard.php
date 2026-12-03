<?php
/**
 * VWB আবেদন — Admin-only guard (TCB টুলের মতো)।
 * Repdoc লগইন সেশন থেকে admin যাচাই করে; admin না হলে 403।
 * এই টুল PHP সেশনে কিছু রাখে না, তাই সেশন আলাদা করার দরকার নেই।
 */
declare(strict_types=1);

(function (): void {
    $root = dirname(__DIR__, 3);
    if (!function_exists('is_admin') && is_file($root . '/src/bootstrap.php')) {
        if (!defined('REPDOC_ROOT')) {
            define('REPDOC_ROOT', $root);
        }
        require_once $root . '/src/bootstrap.php';
    }
    if (!function_exists('is_admin') || !is_admin()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>403 — Admin Only</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:60px 20px">'
            . '<h1>শুধুমাত্র Admin-এর জন্য</h1><p>এই টুলটি শুধু Admin ব্যবহার করতে পারবেন।</p>'
            . '<p><a href="https://repdoc.xyz/public/login/">লগইন করুন</a></p></body></html>';
        exit;
    }
})();
