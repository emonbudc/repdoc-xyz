<?php
declare(strict_types=1);

/**
 * Repdoc — IndexNow integration (Bing & partner engines).
 *
 * IndexNow lets the site notify participating search engines (Bing first
 * among them) the moment URLs are added or change, instead of waiting for
 * the next sitemap crawl. It is a notification, not an indexing guarantee.
 *
 * Ownership of the key:
 *   - The key itself lives in a static file at the site root,
 *     /<key>.txt, whose entire content is the key (same pattern as the
 *     Google verification file). That file is part of the repo and MUST
 *     stay deployed — deleting it breaks the protocol.
 *   - Runtime state (the key copy + the last submission log) lives in
 *     love/indexnow_settings.json, following the site's other settings
 *     files (meta_pixel_settings.json, gsc-oauth.json). The key is not a
 *     secret credential — the protocol publishes it in the root file —
 *     but it is kept with the other settings for one-glance auditing.
 *
 * The key is resolved settings-first, then by scanning the root for the
 * key file, so a fresh deploy works before any settings file exists.
 *
 * Nothing in here runs on a public page load: submissions happen only
 * from the admin SEO page's explicit button (admin/seo.php).
 */

require_once __DIR__ . '/bootstrap.php';

if (!function_exists('repdoc_indexnow_settings_file')) {
    function repdoc_indexnow_settings_file(): string
    {
        return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'indexnow_settings.json';
    }
}

if (!function_exists('repdoc_indexnow_settings_load')) {
    /** @return array<string,mixed> */
    function repdoc_indexnow_settings_load(): array
    {
        $file = repdoc_indexnow_settings_file();
        if (!is_file($file)) return [];
        $data = json_decode((string) @file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }
}

if (!function_exists('repdoc_indexnow_settings_save')) {
    /** @param array<string,mixed> $settings */
    function repdoc_indexnow_settings_save(array $settings): bool
    {
        $file = repdoc_indexnow_settings_file();
        $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) return false;
        if (@file_put_contents($file, $json . "\n", LOCK_EX) === false) return false;
        @chmod($file, 0600);
        return true;
    }
}

if (!function_exists('repdoc_indexnow_key_file_path')) {
    /**
     * Path of the static key file at the site root, found by its shape:
     * a 32-char lowercase hex name with a .txt extension whose content is
     * exactly that name. Returns '' when no such file exists.
     */
    function repdoc_indexnow_key_file_path(): string
    {
        foreach (glob(REPDOC_ROOT . '/*.txt') ?: [] as $file) {
            $name = basename($file, '.txt');
            if (!preg_match('/^[a-f0-9]{32}$/', $name)) continue;
            if (trim((string) @file_get_contents($file)) === $name) return $file;
        }
        return '';
    }
}

if (!function_exists('repdoc_indexnow_key')) {
    /**
     * The IndexNow key: settings copy first, then the root key file.
     * '' when neither exists (integration not deployed).
     */
    function repdoc_indexnow_key(): string
    {
        $settings = repdoc_indexnow_settings_load();
        $key = trim((string) ($settings['key'] ?? ''));
        if (preg_match('/^[a-f0-9]{32}$/', $key)) return $key;
        $path = repdoc_indexnow_key_file_path();
        return $path !== '' ? basename($path, '.txt') : '';
    }
}

if (!function_exists('repdoc_indexnow_host')) {
    /** Bare host for the IndexNow payload, derived from the canonical base. */
    function repdoc_indexnow_host(): string
    {
        $base = function_exists('repdoc_canonical') ? repdoc_canonical() : 'https://repdoc.xyz/';
        $host = (string) (parse_url($base, PHP_URL_HOST) ?: 'repdoc.xyz');
        return $host;
    }
}

if (!function_exists('repdoc_indexnow_key_location')) {
    /** Public URL of the key file ('' when no key is deployed). */
    function repdoc_indexnow_key_location(): string
    {
        $key = repdoc_indexnow_key();
        if ($key === '') return '';
        $base = function_exists('repdoc_canonical') ? repdoc_canonical() : 'https://repdoc.xyz/';
        return rtrim($base, '/') . '/' . $key . '.txt';
    }
}

if (!function_exists('repdoc_indexnow_key_file_ok')) {
    /** Local check: the root key file exists and matches the resolved key. */
    function repdoc_indexnow_key_file_ok(): bool
    {
        $key = repdoc_indexnow_key();
        if ($key === '') return false;
        $path = REPDOC_ROOT . DIRECTORY_SEPARATOR . $key . '.txt';
        return is_file($path) && trim((string) @file_get_contents($path)) === $key;
    }
}

if (!function_exists('repdoc_indexnow_key_remote_ok')) {
    /**
     * Live check: fetch the key file over HTTPS from the public site and
     * compare. Only called from the admin submit action — never on load.
     * Returns null when the check itself could not be performed.
     */
    function repdoc_indexnow_key_remote_ok(): ?bool
    {
        $url = repdoc_indexnow_key_location();
        $key = repdoc_indexnow_key();
        if ($url === '' || $key === '') return null;
        $res = repdoc_indexnow_http('GET', $url, [], null, 15);
        if ($res['status'] === 0) return null;
        return $res['status'] === 200 && trim($res['body']) === $key;
    }
}

if (!function_exists('repdoc_indexnow_http')) {
    /**
     * Minimal HTTP client in the src/gsc.php style (curl, stream fallback).
     *
     * @param array<int,string> $headers
     * @return array{ok:bool,status:int,body:string,error:string}
     */
    function repdoc_indexnow_http(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 30): array
    {
        $method = strtoupper($method);
        $headers[] = 'User-Agent: RepdocIndexNow/1.0 (+https://' . repdoc_indexnow_host() . '/)';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CUSTOMREQUEST  => $method,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            $raw    = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error  = curl_error($ch);
            return [
                'ok'     => $raw !== false && $status >= 200 && $status < 300,
                'status' => $status,
                'body'   => is_string($raw) ? $raw : '',
                'error'  => $raw === false ? ($error !== '' ? $error : 'network error') : '',
            ];
        }

        $ctx = stream_context_create([
            'http' => [
                'method'        => $method,
                'header'        => implode("\r\n", $headers),
                'content'       => $body ?? '',
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $line) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $line, $m)) $status = (int) $m[1];
            }
        }
        return [
            'ok'     => $raw !== false && $status >= 200 && $status < 300,
            'status' => $status,
            'body'   => is_string($raw) ? $raw : '',
            'error'  => $raw === false ? 'network error' : '',
        ];
    }
}

if (!function_exists('repdoc_indexnow_submit')) {
    /**
     * Submit a batch of URLs to IndexNow. Tries api.indexnow.org first
     * (it fans out to every participating engine, Bing included) and
     * falls back to Bing's own endpoint on a non-2xx answer.
     *
     * @param array<int,string> $urls absolute URLs on this host
     * @return array{ok:bool,status:int,endpoint:string,error:string,count:int}
     */
    function repdoc_indexnow_submit(array $urls): array
    {
        $key = repdoc_indexnow_key();
        if ($key === '') {
            return ['ok' => false, 'status' => 0, 'endpoint' => '', 'error' => 'IndexNow key পাওয়া যায়নি — key ফাইল ডিপ্লয় হয়নি।', 'count' => 0];
        }
        $urls = array_values(array_unique(array_filter(array_map(
            static fn($u): string => trim((string) $u),
            $urls
        ))));
        if ($urls === []) {
            return ['ok' => false, 'status' => 0, 'endpoint' => '', 'error' => 'পাঠানোর মতো কোনো URL নেই।', 'count' => 0];
        }

        $host = repdoc_indexnow_host();
        $endpoints = ['https://api.indexnow.org/indexnow', 'https://www.bing.com/indexnow'];
        $last = ['ok' => false, 'status' => 0, 'endpoint' => '', 'error' => 'কোনো endpoint-এ পৌঁছানো যায়নি।', 'count' => count($urls)];

        foreach ($endpoints as $endpoint) {
            $payload = json_encode([
                'host'        => $host,
                'key'         => $key,
                'keyLocation' => repdoc_indexnow_key_location(),
                'urlList'     => $urls,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($payload === false) {
                return ['ok' => false, 'status' => 0, 'endpoint' => $endpoint, 'error' => 'Payload তৈরি করা যায়নি।', 'count' => count($urls)];
            }
            $res = repdoc_indexnow_http('POST', $endpoint, ['Content-Type: application/json; charset=utf-8'], $payload, 60);
            $last = [
                'ok'       => $res['ok'],
                'status'   => $res['status'],
                'endpoint' => $endpoint,
                'error'    => $res['ok'] ? '' : ($res['error'] !== '' ? $res['error'] : 'HTTP ' . $res['status']),
                'count'    => count($urls),
            ];
            if ($res['ok']) return $last;
        }
        return $last;
    }
}

if (!function_exists('repdoc_indexnow_submit_all')) {
    /**
     * Submit every sitemap URL (the dynamic sitemap already contains only
     * indexable public pages) and record the run in the settings file.
     *
     * @return array{ok:bool,status:int,endpoint:string,error:string,count:int,key_remote:?bool}
     */
    function repdoc_indexnow_submit_all(): array
    {
        if (!function_exists('repdoc_sitemap_entries')) {
            require_once __DIR__ . '/sitemap.php';
        }
        $urls = [];
        // 'all' = main + blog sitemaps combined (DEC-021).
        foreach (repdoc_sitemap_entries('all') as $entry) {
            $loc = trim((string) ($entry['loc'] ?? ''));
            if ($loc !== '') $urls[] = $loc;
        }

        $remoteOk = repdoc_indexnow_key_remote_ok();
        $result = repdoc_indexnow_submit($urls);
        $result['key_remote'] = $remoteOk;

        $settings = repdoc_indexnow_settings_load();
        $key = repdoc_indexnow_key();
        if ($key !== '') $settings['key'] = $key;
        $settings['last_run'] = [
            'at'         => time(),
            'count'      => $result['count'],
            'ok'         => $result['ok'],
            'status'     => $result['status'],
            'endpoint'   => $result['endpoint'],
            'error'      => $result['error'],
            'key_remote' => $remoteOk,
        ];
        repdoc_indexnow_settings_save($settings);

        return $result;
    }
}

if (!function_exists('repdoc_indexnow_last_run')) {
    /** @return array<string,mixed>|null the recorded last submission, if any */
    function repdoc_indexnow_last_run(): ?array
    {
        $settings = repdoc_indexnow_settings_load();
        $run = $settings['last_run'] ?? null;
        return is_array($run) ? $run : null;
    }
}
