<?php
/**
 * Repdoc — VWB ক্যাপচা রিভার্স প্রক্সি (PayStation)।
 *
 * সমস্যা: PayStation ক্যাপচা লোডার ব্রাউজারে টোকেন মিন্ট করে
 * (POST {base}/v1/token)। টুলের ডোমেইন (tools.repdoc.xyz) অনুমোদিত
 * তালিকায় নেই বলে ব্রাউজার থেকে সরাসরি টোকেন আসে না
 * ('captcha_not_loaded')। লোডার নিজেই baseUrl বদলের রাস্তা রেখেছে:
 * window.CAPTCHA_BASE_URL — তাই টোকেনের অনুরোধ এই রিলে দিয়ে
 * ঘুরিয়ে পাঠানো হয়।
 *
 * এই রিলে যা করে:
 *  - GET  ?route=/captcha/loader.js&app=vwb → লোডার এনে দেওয়া
 *  - POST ?route=/v1/token (raw JSON) → ক্যাপচা সার্ভারে ফরওয়ার্ড
 *  - ক্যাপচা সার্ভারের কুকি সার্ভার-সাইড জারে ধরে রাখা হয়
 *    (sessions/captcha_jar.txt), BDRIS-পদ্ধতির কুকি-জারের মতো।
 *
 * এই রিলে যা করে না:
 *  - অনুরোধের বডি এক অক্ষরও বদলানো হয় না — location.hostname সহ
 *    ব্রাউজার যা পাঠায়, হুবহু তাই যায়। হোস্টনেম বদলে অনুমোদিত
 *    তালিকা ফাঁকি দেওয়া হয় না; সার্ভার hostname দেখে বাতিল করলে
 *    সেই উত্তরই ফেরত আসবে — তখন একমাত্র পথ অনুমোদিত তালিকায়
 *    ডোমেইন যোগ করা।
 *  - বডি কোথাও লগ/সংরক্ষণ করা হয় না।
 *
 * রুট allowlist: শুধু উপরের দুটোই; বাকি সব 404।
 */

declare(strict_types=1);

require_once __DIR__ . '/guard.php';

define('CAPTCHA_BASE', 'https://capcha.paystation.com.bd');
define('CAPTCHA_JAR', __DIR__ . '/../sessions/captcha_jar.txt');
define('CAPTCHA_UA_FALLBACK', 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36');

// শেয়ার্ড BDRIS পরিবহন কোর — শুধু পড়া/require; ওই ফাইলে কিছু বদলানো হয় না।
$vwbSharedClient = dirname(__DIR__, 3) . '/src/bdris_client.php';
if (is_file($vwbSharedClient)) {
    require_once $vwbSharedClient;
}

function captcha_fail(int $code, string $msg): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => false, 'errorMsg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function captcha_prepare(): void
{
    $dir = dirname(CAPTCHA_JAR);
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    // .htaccess গিটে রাখা যায় না (FlyPanel FTP 553) — রানটাইমে লেখা হয়
    // (vwb_api.php-র vwb_prepare-এর মতোই)।
    $ht = $dir . '/.htaccess';
    if (is_dir($dir) && !is_file($ht)) {
        @file_put_contents($ht, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n<IfModule mod_access_compat.c>\n"
            . "Order allow,deny\nDeny from all\n</IfModule>\n</IfModule>\n");
    }
}

function captcha_call(string $url, ?string $rawBody): array
{
    if (!function_exists('bc_curl')) {
        throw new RuntimeException('সার্ভারের শেয়ার্ড ক্লায়েন্ট পাওয়া যায়নি');
    }
    $opt = [
        'jar' => CAPTCHA_JAR,
        'ua' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? CAPTCHA_UA_FALLBACK),
        'timeout' => 15,
        'connect_timeout' => 10,
        'headers' => [],
    ];
    if ($rawBody !== null) {
        $opt['post'] = $rawBody;
        $opt['headers'][] = 'Content-Type: application/json';
    }
    // Origin/Referer পাঠানো হয় না — অনুরোধ সার্ভার থেকে আসছে,
    // ব্রাউজার থেকে নয়। বডি হুবহু ফরওয়ার্ড করা হয়।
    [$status, $head, $body, $final, $redirect] = bc_curl($url, $opt, 'ক্যাপচা সার্ভারে সংযোগ ব্যর্থ: ');
    return [$status, $body];
}

$route = (string) ($_GET['route'] ?? '');
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    captcha_prepare();

    if ($route === '/captcha/loader.js' && $method === 'GET') {
        $app = (string) ($_GET['app'] ?? '');
        if ($app !== 'vwb') {
            captcha_fail(400, 'অজানা অ্যাপ।');
        }
        [$status, $body] = captcha_call(CAPTCHA_BASE . '/captcha/loader.js?app=vwb', null);
        if ($status < 200 || $status >= 400 || $body === '') {
            captcha_fail(502, 'ক্যাপচা লোডার পাওয়া যায়নি (HTTP ' . (int) $status . ')।');
        }
        http_response_code(200);
        header('Content-Type: application/javascript; charset=utf-8');
        header('Cache-Control: no-store');
        echo $body;
        exit;
    }

    if ($route === '/v1/token' && $method === 'POST') {
        $raw = (string) file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['app'] ?? '') !== 'vwb') {
            captcha_fail(400, 'অবৈধ টোকেন অনুরোধ।');
        }
        [$status, $body] = captcha_call(CAPTCHA_BASE . '/v1/token', $raw);
        http_response_code($status >= 100 && $status < 600 ? $status : 502);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo $body !== '' ? $body : '{"error":"empty_upstream"}';
        exit;
    }

    captcha_fail(404, 'এই রুটে কিছু নেই।');
} catch (Throwable $e) {
    captcha_fail(502, $e->getMessage() !== '' ? $e->getMessage() : 'ক্যাপচা সার্ভারে সংযোগ ব্যর্থ।');
}
