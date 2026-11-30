<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: shared helpers.
 *
 * Phase 1 is read-only: these helpers only fetch and cache public or
 * API-read data. Settings live in love/portal_settings.json (web-denied,
 * never committed); the file is created by hand or by a later settings
 * form — see settings.example.json next to this file for the shape.
 * Cache files live in love/portal_cache/ with a per-key TTL.
 */

if (!defined('REPDOC_PORTAL_SETTINGS')) {
    $portalLove = defined('REPDOC_LOVE') ? REPDOC_LOVE : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'love';
    define('REPDOC_PORTAL_SETTINGS', $portalLove . DIRECTORY_SEPARATOR . 'portal_settings.json');
    define('REPDOC_PORTAL_CACHE_DIR', $portalLove . DIRECTORY_SEPARATOR . 'portal_cache');
}

if (!function_exists('portal_settings')) {
    /** @return array<string,mixed> */
    function portal_settings(): array
    {
        static $cache = null;
        if (is_array($cache)) return $cache;
        $cache = [];
        if (is_file(REPDOC_PORTAL_SETTINGS)) {
            $raw = @file_get_contents(REPDOC_PORTAL_SETTINGS);
            $json = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($json)) $cache = $json;
        }
        return $cache;
    }
}

if (!function_exists('portal_cache_get')) {
    /** @return array{data:mixed,at:int}|null Fresh entry only (within TTL). */
    function portal_cache_get(string $key, int $ttl): ?array
    {
        $file = REPDOC_PORTAL_CACHE_DIR . DIRECTORY_SEPARATOR . preg_replace('/[^a-z0-9_-]/i', '_', $key) . '.json';
        if (!is_file($file)) return null;
        $raw = @file_get_contents($file);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($json) || !isset($json['at'])) return null;
        if (time() - (int) $json['at'] > $ttl) return null;
        return ['data' => $json['data'] ?? null, 'at' => (int) $json['at']];
    }
}

if (!function_exists('portal_cache_put')) {
    function portal_cache_put(string $key, mixed $data): bool
    {
        $dir = REPDOC_PORTAL_CACHE_DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return false;
        $file = $dir . DIRECTORY_SEPARATOR . preg_replace('/[^a-z0-9_-]/i', '_', $key) . '.json';
        $json = json_encode(['at' => time(), 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) return false;
        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $json . "\n") === false) return false;
        @chmod($tmp, 0600);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }
}

if (!function_exists('portal_http_get')) {
    /**
     * @param array<int,string> $headers
     * @return array{ok:bool,status:int,body:string,error:string}
     */
    function portal_http_get(string $url, array $headers = [], int $timeout = 12, bool $follow = false): array
    {
        $headers[] = 'User-Agent: RepdocPortal/1.0 (+https://repdoc.xyz)';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => $follow,
                CURLOPT_MAXREDIRS      => 3,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $raw = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            return [
                'ok'     => $raw !== false && $status >= 200 && $status < 300,
                'status' => $status,
                'body'   => is_string($raw) ? $raw : '',
                'error'  => $raw === false ? ($error !== '' ? $error : 'network error') : '',
            ];
        }
        $ctx = stream_context_create([
            'http' => ['method' => 'GET', 'header' => implode("\r\n", $headers), 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => $follow ? 1 : 0],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        return [
            'ok'     => $raw !== false,
            'status' => $raw === false ? 0 : 200,
            'body'   => is_string($raw) ? $raw : '',
            'error'  => $raw === false ? 'network error' : '',
        ];
    }
}

if (!function_exists('portal_http_status')) {
    /** Status code only (HEAD-like via GET with no body retention). */
    function portal_http_status(string $url, int $timeout = 10): int
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_HTTPHEADER     => ['User-Agent: RepdocPortal/1.0 (+https://repdoc.xyz)'],
            ]);
            curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            return $status;
        }
        $res = portal_http_get($url, [], $timeout);
        return $res['status'];
    }
}

if (!function_exists('portal_ssl_info')) {
    /**
     * Certificate facts for a host, straight from the TLS handshake.
     * @return array{ok:bool,subject:string,issuer:string,from:int,to:int,days_left:int,error:string}
     */
    function portal_ssl_info(string $host): array
    {
        $fail = ['ok' => false, 'subject' => '', 'issuer' => '', 'from' => 0, 'to' => 0, 'days_left' => 0, 'error' => 'সংযোগ করা যায়নি'];
        $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $client = @stream_socket_client('ssl://' . $host . ':443', $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if ($client === false) {
            // Fallback: some environments block direct TCP but allow curl.
            if (function_exists('curl_init')) {
                $ch = curl_init('https://' . $host . '/');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_NOBODY         => true,
                    CURLOPT_CERTINFO       => true,
                    CURLOPT_CONNECTTIMEOUT => 6,
                    CURLOPT_TIMEOUT        => 10,
                ]);
                curl_exec($ch);
                $certs = curl_getinfo($ch, CURLINFO_CERTINFO);
                $cert = is_array($certs) ? (array) ($certs[0] ?? []) : [];
                $toTs = isset($cert['Expire date']) ? strtotime((string) $cert['Expire date']) : false;
                if ($toTs !== false) {
                    $fromTs = isset($cert['Start date']) ? strtotime((string) $cert['Start date']) : false;
                    return [
                        'ok'        => true,
                        'subject'   => (string) ($cert['Subject'] ?? $host),
                        'issuer'    => (string) ($cert['Issuer'] ?? ''),
                        'from'      => $fromTs !== false ? (int) $fromTs : 0,
                        'to'        => (int) $toTs,
                        'days_left' => (int) floor(((int) $toTs - time()) / 86400),
                        'error'     => '',
                    ];
                }
            }
            return $fail;
        }
        $params = stream_context_get_params($client);
        fclose($client);
        $cert = $params['options']['ssl']['peer_certificate'] ?? null;
        if (!is_resource($cert) && !($cert instanceof OpenSSLCertificate)) return $fail;
        $parsed = @openssl_x509_parse($cert);
        if (!is_array($parsed)) return $fail;
        $to = (int) ($parsed['validTo_time_t'] ?? 0);
        return [
            'ok'        => true,
            'subject'   => (string) ($parsed['subject']['CN'] ?? $host),
            'issuer'    => (string) ($parsed['issuer']['O'] ?? ($parsed['issuer']['CN'] ?? '')),
            'from'      => (int) ($parsed['validFrom_time_t'] ?? 0),
            'to'        => $to,
            'days_left' => $to > 0 ? (int) floor(($to - time()) / 86400) : 0,
            'error'     => '',
        ];
    }
}

if (!function_exists('portal_site_health')) {
    /**
     * HTTP health of the public entry points. Cached 15 minutes so the
     * dashboard never blocks on the network for long.
     * @return array{at:int,checks:array<int,array{label:string,url:string,status:int,ok:bool}>}
     */
    function portal_site_health(): array
    {
        $cached = portal_cache_get('site_health', 900);
        if ($cached !== null && is_array($cached['data'])) {
            return ['at' => $cached['at'], 'checks' => (array) $cached['data']];
        }
        $targets = [
            ['label' => 'হোমপেজ', 'url' => 'https://repdoc.xyz/'],
            ['label' => 'সাইটম্যাপ', 'url' => 'https://repdoc.xyz/sitemap.xml'],
            ['label' => 'লগইন পেজ', 'url' => 'https://repdoc.xyz/public/login/'],
            ['label' => 'টুলস সাবডোমেইন', 'url' => 'https://tools.repdoc.xyz/'],
        ];
        $checks = [];
        foreach ($targets as $t) {
            $status = portal_http_status($t['url']);
            // tools subdomain redirects guests to login (302) — that is alive.
            $ok = ($status >= 200 && $status < 400);
            $checks[] = ['label' => $t['label'], 'url' => $t['url'], 'status' => $status, 'ok' => $ok];
        }
        portal_cache_put('site_health', $checks);
        return ['at' => time(), 'checks' => $checks];
    }
}

if (!function_exists('portal_backup_state')) {
    /**
     * @return array{has:bool,at:string,age_days:?int,source:string,sets:int}
     */
    function portal_backup_state(): array
    {
        $out = ['has' => false, 'at' => '', 'age_days' => null, 'source' => '', 'sets' => 0];
        $backupFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backup.php';
        if (!is_file($backupFile)) return $out;
        require_once $backupFile;
        if (!function_exists('repdoc_backup_last_run')) return $out;
        try {
            $last = repdoc_backup_last_run();
            $out['sets'] = count(repdoc_backup_sets());
            if (is_array($last)) {
                $out['has'] = true;
                $out['at'] = (string) ($last['at'] ?? '');
                $out['source'] = (string) ($last['source'] ?? '');
                $ts = strtotime($out['at']);
                if ($ts !== false) $out['age_days'] = (int) floor((time() - $ts) / 86400);
            }
        } catch (Throwable $e) {
            // Backup module unavailable in this environment — report empty.
        }
        return $out;
    }
}

if (!function_exists('portal_bn_num')) {
    /** Latin digits → Bengali digits, for display counters. */
    function portal_bn_num(int|float|string $n): string
    {
        return strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (!function_exists('portal_fmt_date')) {
    function portal_fmt_date(int $ts): string
    {
        return $ts > 0 ? date('d M Y', $ts) : '—';
    }
}

if (!function_exists('portal_cache_age_text')) {
    function portal_cache_age_text(int $at): string
    {
        if ($at <= 0) return '';
        $mins = (int) floor((time() - $at) / 60);
        if ($mins < 1) return 'এইমাত্র যাচাই করা';
        if ($mins < 60) return portal_bn_num($mins) . ' মিনিট আগের তথ্য';
        $hours = (int) floor($mins / 60);
        if ($hours < 24) return portal_bn_num($hours) . ' ঘণ্টা আগের তথ্য';
        return portal_bn_num((int) floor($hours / 24)) . ' দিন আগের তথ্য';
    }
}
