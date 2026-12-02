<?php
declare(strict_types=1);
// TEMPORARY diagnostic probe (key-gated) — delete after use.
if (($_GET['k'] ?? '') !== 'tm5c1a') {
    http_response_code(404);
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
require __DIR__ . '/src/temp_mail.php';

function probe_raw(string $url, array $headers): void
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    curl_close($ch);
    echo "RAW {$url} headers=[" . implode('; ', $headers) . "]\n";
    echo "  status={$code} errno={$errno} err={$err}\n";
    echo '  body: ' . substr((string) $raw, 0, 400) . "\n\n";
}

$r = tm_http('GET', '/domains');
echo "ENGINE tm_http GET /domains => status={$r['status']} err=" . ($r['error'] ?? '') . "\n";
echo '  json: ' . substr((string) json_encode($r['json']), 0, 400) . "\n\n";

probe_raw('https://api.mail.tm/domains', ['Accept: application/json']);
probe_raw('https://api.mail.tm/domains', ['Accept: application/json', 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36']);
probe_raw('https://api.mail.gw/domains', ['Accept: application/json', 'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36']);

$cv = curl_version();
echo 'php=' . PHP_VERSION . ' curl=' . ($cv['version'] ?? '?') . ' ssl=' . ($cv['ssl_version'] ?? '?') . "\n";
