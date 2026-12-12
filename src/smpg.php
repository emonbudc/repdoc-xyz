<?php
declare(strict_types=1);

/**
 * Repdoc — SMPG (Send Money Payment Gateway) client.
 *
 * SMPG is self-hosted (github.com/siam19/smpg): a Cloudflare Worker +
 * D1 + private Telegram bot. Customers send money via bKash/Nagad
 * Personal Send Money and submit the TrxID; the owner approves in
 * Telegram; SMPG then calls our webhook with an HMAC signature.
 *
 * Config: love/smpg-config.php (server-side only, never in repo)
 * returning ['smpg_url' => 'smpg://smpg_xxx@host.workers.dev'].
 * The store secret in that URL authenticates /v1/* Bearer calls and
 * signs webhooks: HMAC-SHA256(secret, "<timestamp>.<rawBody>"),
 * header x-smpg-signature: t=<unix>,v1=<hex>.
 */

if (!function_exists('repdoc_smpg_config')) {
    /** @return array{base:string,secret:string}|null */
    function repdoc_smpg_config(): ?array
    {
        static $cfg = false;
        if ($cfg !== false) return $cfg;
        $cfg = null;
        $file = (defined('REPDOC_LOVE') ? REPDOC_LOVE : dirname(__DIR__) . '/love')
            . DIRECTORY_SEPARATOR . 'smpg-config.php';
        if (is_file($file)) {
            $raw = require $file;
            $url = is_array($raw) ? trim((string) ($raw['smpg_url'] ?? '')) : '';
            if ($url !== '') {
                $cfg = repdoc_smpg_parse_url($url);
            }
        }
        return $cfg;
    }
}

if (!function_exists('repdoc_smpg_parse_url')) {
    /** Parse smpg://SECRET@host[:port] (smpg+http:// for local dev). */
    function repdoc_smpg_parse_url(string $url): ?array
    {
        if (!preg_match('#^(smpg(?:\+(https?))?)://([^@]+)@([^/]+)/?$#', trim($url), $m)) {
            return null;
        }
        $scheme = ($m[2] ?? '') !== '' ? $m[2] : 'https';
        $host = $m[4];
        if ($scheme === 'https' && preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host)) {
            $scheme = 'http';
        }
        return ['base' => $scheme . '://' . $host, 'secret' => urldecode($m[3])];
    }
}

if (!function_exists('repdoc_smpg_enabled')) {
    function repdoc_smpg_enabled(): bool
    {
        return repdoc_smpg_config() !== null;
    }
}

if (!function_exists('repdoc_smpg_call')) {
    /**
     * @return array{ok:bool,status:int,data:array,error:string}
     */
    function repdoc_smpg_call(string $method, string $path, ?array $body = null, ?string $idempotencyKey = null): array
    {
        $cfg = repdoc_smpg_config();
        if ($cfg === null) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'smpg_not_configured'];
        }
        $ch = curl_init($cfg['base'] . $path);
        $headers = [
            'Authorization: Bearer ' . $cfg['secret'],
            'Accept: application/json',
        ];
        if ($body !== null) $headers[] = 'Content-Type: application/json';
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $resp = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => $err !== '' ? $err : 'curl_failed'];
        }
        $data = json_decode((string) $resp, true);
        if (!is_array($data)) $data = [];
        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'data' => $data,
            'error' => $status >= 200 && $status < 300 ? '' : (string) ($data['error'] ?? ('http_' . $status)),
        ];
    }
}

if (!function_exists('repdoc_smpg_wallets')) {
    /** Recommended bKash/Nagad receiving numbers for an amount. */
    function repdoc_smpg_wallets(int $amount): array
    {
        return repdoc_smpg_call('GET', '/v1/store?amount=' . max(0, $amount));
    }
}

if (!function_exists('repdoc_smpg_submit_payment')) {
    /**
     * 1-shot create + submit. Local subscription_requests row must exist
     * FIRST; its id is external_order_id + idempotency key. Status
     * SUBMITTED only means awaiting owner approval — never grant here.
     */
    function repdoc_smpg_submit_payment(
        int $requestId,
        int $amount,
        string $method,
        string $walletId,
        string $trxId,
        string $senderPhone,
        string $customerName,
        string $webhookUrl
    ): array {
        return repdoc_smpg_call('POST', '/v1/payments', [
            'amount' => $amount,
            'method' => $method === 'nagad' ? 'nagad' : 'bkash',
            'wallet_id' => $walletId,
            'trx_id' => $trxId,
            'sender_number' => $senderPhone,
            'external_order_id' => (string) $requestId,
            'customer' => ['name' => $customerName, 'phone' => $senderPhone],
            'webhook_url' => $webhookUrl,
        ], 'repdoc-sub-' . $requestId);
    }
}

if (!function_exists('repdoc_smpg_verify_signature')) {
    /** Verify x-smpg-signature over the untouched raw body. */
    function repdoc_smpg_verify_signature(string $rawBody, ?string $header, int $toleranceSeconds = 300): bool
    {
        $cfg = repdoc_smpg_config();
        if ($cfg === null || $header === null || $header === '') return false;
        if (!preg_match('/(?:^|,)t=(\d+)(?:,|$)/', $header, $tm)) return false;
        if (!preg_match('/(?:^|,)v1=([a-f0-9]{64})(?:,|$)/i', $header, $vm)) return false;
        $ts = (int) $tm[1];
        if (abs(time() - $ts) > $toleranceSeconds) return false;
        $expected = hash_hmac('sha256', $ts . '.' . $rawBody, $cfg['secret']);
        return hash_equals($expected, strtolower($vm[1]));
    }
}

if (!function_exists('repdoc_smpg_save_config')) {
    /**
     * Admin pastes the SMPG_URL (from bot /stores) in
     * admin/subscriptions.php; stored only in love/smpg-config.php
     * (backup-excluded, never committed). Empty string clears it.
     */
    function repdoc_smpg_save_config(string $smpgUrl): array
    {
        $smpgUrl = trim($smpgUrl);
        $file = (defined('REPDOC_LOVE') ? REPDOC_LOVE : dirname(__DIR__) . '/love')
            . DIRECTORY_SEPARATOR . 'smpg-config.php';
        if ($smpgUrl === '') {
            if (is_file($file)) @unlink($file);
            return ['ok' => true, 'message' => 'SMPG বন্ধ করা হয়েছে — ম্যানুয়াল বিকাশ যাচাই চলবে।'];
        }
        if (repdoc_smpg_parse_url($smpgUrl) === null) {
            return ['ok' => false, 'message' => 'SMPG_URL-এর ফরম্যাট ঠিক নেই (smpg://…@….workers.dev)।'];
        }
        $dir = dirname($file);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $php = "<?php\nreturn ['smpg_url' => " . var_export($smpgUrl, true) . "];\n";
        if (@file_put_contents($file, $php, LOCK_EX) === false) {
            return ['ok' => false, 'message' => 'love/ ফোল্ডারে লেখা যায়নি — অনুমতি দেখুন।'];
        }
        @chmod($file, 0600);
        return ['ok' => true, 'message' => 'SMPG সেভ হয়েছে।'];
    }
}
