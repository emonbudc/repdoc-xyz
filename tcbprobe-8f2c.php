<?php
declare(strict_types=1);
// TEMPORARY diagnostic probe (key-gated). Reports only metadata about
// the server-side captcha-get call — never secrets or image data.
if (($_GET['k'] ?? '') !== 'tcb8f2c41') {
    http_response_code(404);
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
require __DIR__ . '/tools/tcb-card/lib/tcb_api.php';
$r = tcb_api_post('captcha-get', ['json' => (object) []]);
echo 'http: ' . (int) ($r['http'] ?? 0) . "\n";
echo 'error: ' . (string) ($r['error'] ?? '') . "\n";
$d = $r['data'] ?? null;
echo 'data_type: ' . gettype($d) . "\n";
if (is_array($d)) {
    echo 'data_keys: ' . implode(',', array_keys($d)) . "\n";
    $cap = $d['captcha'] ?? $d;
    if (is_array($cap)) {
        echo 'captcha_keys: ' . implode(',', array_keys($cap)) . "\n";
        echo 'img_len: ' . strlen((string) ($cap['img'] ?? '')) . "\n";
        echo 'key_len: ' . strlen((string) ($cap['key'] ?? '')) . "\n";
    }
}
echo 'raw_head: ' . substr((string) ($r['raw'] ?? ''), 0, 200) . "\n";
$cv = curl_version();
echo 'curl: ' . ($cv['version'] ?? '?') . ' ssl: ' . ($cv['ssl_version'] ?? '?') . "\n";
echo 'php: ' . PHP_VERSION . "\n";
echo 'server_time_utc: ' . gmdate('Y-m-d H:i:s') . "\n";
