<?php
declare(strict_types=1);

/**
 * Repdoc — shared BDRIS transport client (Phase 1, step 1গ).
 *
 * ONE implementation of everything the three BDRIS forms
 * (tools/bdris-tools/form.php, correction.php, death.php) used to
 * copy-paste under ff_/cp_/dp_ prefixes: the cURL transport, the
 * page bootstrap (home page -> application page -> _csrf token +
 * captcha scrape, with the "Please type on browser" retry), the API
 * header set, the OTP send/verify calls, the document upload call,
 * the manual multipart builder and the result-page extractors.
 *
 * Behaviour is preserved EXACTLY as the per-form copies behaved —
 * including each form's own timeouts (form 75s, correction/death 90s,
 * connect 20s), user agents, retry conditions and Bengali error
 * messages. Those per-form choices arrive here as config/parameters;
 * nothing is "unified" beyond the code itself. Form-specific logic
 * (field mapping, build_fields, validation, state management, page
 * rendering) stays in the forms.
 *
 * The death/correction bootstraps scrape a hidden _csrf input plus a
 * captcha image; the birth form's bootstrap (bc_ensure_token) scrapes
 * the meta/input _csrf token and its header name instead and watches
 * for a login redirect. Both flows live here, configured per form.
 */

if (!defined('BC_UA_MOBILE_PIXEL')) {
    define('BC_UA_MOBILE_PIXEL', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36');
    define('BC_UA_MOBILE_K', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36');
    define('BC_UA_DESKTOP_WIN', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36');
    define('BC_UA_DESKTOP_LINUX', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36');
    define('BC_BASE', 'https://bdris.gov.bd');
}

if (!function_exists('bc_curl')) {
    /**
     * Raw cURL core shared by bc_http()/bc_http_map().
     * Returns [status, rawHeaders, body, effectiveUrl, redirectLocation].
     * Throws RuntimeException with $errorPrefix . curl error on failure.
     */
    function bc_curl(string $url, array $o, string $errorPrefix): array
    {
        $jar = (string)($o['jar'] ?? '');
        $headers = $o['headers'] ?? [];
        $ua = (string)($o['ua'] ?? BC_UA_MOBILE_PIXEL);
        $base = [
            'Accept-Language: en-US,en;q=0.9,bn;q=0.8',
            'User-Agent: ' . $ua,
            'Cache-Control: no-cache',
            'Pragma: no-cache',
        ];
        if (!empty($o['referer'])) {
            $headers[] = 'Referer: ' . $o['referer'];
        }
        $opt = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => !empty($o['follow']),
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => (int)($o['timeout'] ?? 90),
            CURLOPT_CONNECTTIMEOUT => (int)($o['connect_timeout'] ?? 20),
            CURLOPT_ENCODING => '',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array_merge($base, $headers),
        ];
        if ($jar !== '') {
            $opt[CURLOPT_COOKIEJAR] = $jar;
            $opt[CURLOPT_COOKIEFILE] = $jar;
        }
        if (array_key_exists('post', $o)) {
            $opt[CURLOPT_POST] = true;
            $opt[CURLOPT_POSTFIELDS] = $o['post'];
        }
        if (array_key_exists('raw', $o)) {
            $opt[CURLOPT_POST] = true;
            $opt[CURLOPT_POSTFIELDS] = $o['raw'];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, $opt);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException($errorPrefix . $err);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        $head = substr($raw, 0, $hsize);
        $body = substr($raw, $hsize);
        // BDRIS closed-hours page (503 + "Currently Closed"): surface
        // the Bangla closed message everywhere instead of the English
        // page / generic errors. Other 503s pass through unchanged.
        if (function_exists('bdris_response_is_closed')
            && bdris_response_is_closed($status, $body)) {
            throw new RuntimeException(bdris_closed_message());
        }
        $redirect = '';
        if (preg_match('/^Location:\s*(.+?)\s*$/mi', $head, $m)) {
            $redirect = trim($m[1]);
        }
        return [$status, $head, $body, $final, $redirect];
    }
}

if (!function_exists('bc_http')) {
    /**
     * List-style transport used by death/correction:
     * returns [status, rawHeaders, body, effectiveUrl].
     * Options: jar, headers, referer, follow, post, raw, ua,
     * timeout (default 90), connect_timeout (default 20).
     */
    function bc_http(string $url, array $o = []): array
    {
        [$status, $head, $body, $final] = bc_curl($url, $o, 'BDRIS সংযোগ ব্যর্থ: ');
        return [$status, $head, $body, $final];
    }
}

if (!function_exists('bc_http_map')) {
    /**
     * Map-style transport used by the birth form: $body === null is a
     * GET, anything else is POSTed as-is. Returns the ff_http() shape:
     * ['status','head','body','redirect','url'].
     * Options: jar, follow, ua, timeout (default 75), connect_timeout.
     */
    function bc_http_map(string $url, $body, array $headers, array $o = []): array
    {
        $o['headers'] = $headers;
        $o['timeout'] = (int)($o['timeout'] ?? 75);
        if ($body !== null) {
            $o['post'] = $body;
        }
        [$status, $head, $resBody, $final, $redirect] = bc_curl($url, $o, 'BDRIS connection failed: ');
        return [
            'status' => $status,
            'head' => $head,
            'body' => $resBody,
            'redirect' => $redirect,
            'url' => $final,
        ];
    }
}

if (!function_exists('bc_api_headers')) {
    /** The shared XHR header set; only the Referer differs per form. */
    function bc_api_headers(string $csrf, string $referer): array
    {
        return [
            'client: bris',
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            'X-CSRF-TOKEN: ' . $csrf,
            'Origin: https://bdris.gov.bd',
            'Referer: ' . $referer,
            'Sec-Fetch-Dest: empty',
            'Sec-Fetch-Mode: cors',
            'Sec-Fetch-Site: same-origin',
        ];
    }
}

if (!function_exists('bc_bootstrap_page')) {
    /**
     * death/correction bootstrap: home page, then the application
     * page, scraping the hidden _csrf input and the captcha image
     * into $st (keys csrf, captcha, fetched_at; captcha_ans cleared
     * when $cfg['force']). $cfg:
     *   home, page          URLs
     *   jar                 cookie jar path
     *   timeout             per-form timeout (90 for both forms today)
     *   ua_first, ua_retry  user agents for attempt / retry
     *   retry_mode          'not200_or_marker' (death) |
     *                       'status403_or_marker' (correction)
     *   csrf_patterns       regex list, first match wins
     *   captcha_mode        'attr' (death: src= on the #captcha img) |
     *                       'tag'  (correction: src inside the img tag)
     *   force               bool
     *   save                callable(array $st): void — state persister
     * Returns the updated state; throws RuntimeException with the
     * forms' original Bengali messages.
     */
    function bc_bootstrap_page(array $st, array $cfg): array
    {
        $jar = (string)$cfg['jar'];
        $timeout = (int)($cfg['timeout'] ?? 90);
        $accept = 'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
        $fetch = static function (string $ua) use ($cfg, $jar, $timeout, $accept): array {
            bc_http((string)$cfg['home'], [
                'jar' => $jar,
                'ua' => $ua,
                'timeout' => $timeout,
                'headers' => [$accept],
            ]);
            return bc_http((string)$cfg['page'], [
                'jar' => $jar,
                'ua' => $ua,
                'timeout' => $timeout,
                'referer' => (string)$cfg['home'],
                'headers' => [$accept],
            ]);
        };
        [$s, $h, $b, $u] = $fetch((string)$cfg['ua_first']);
        $marker = stripos($b, 'Please type on browser') !== false;
        $retry = (($cfg['retry_mode'] ?? 'not200_or_marker') === 'status403_or_marker')
            ? ($s === 403 || $marker)
            : ($s !== 200 || $marker);
        if ($retry) {
            [$s, $h, $b, $u] = $fetch((string)($cfg['ua_retry'] ?? $cfg['ua_first']));
        }
        if ($s !== 200) {
            throw new RuntimeException('BDRIS পেজ লোড হয়নি (HTTP ' . $s . ')');
        }
        if (stripos($b, 'Please type on browser') !== false) {
            throw new RuntimeException('BDRIS নিরাপত্তা ফিল্টার অনুরোধটি আটকে দিয়েছে। আবার চেষ্টা করুন।');
        }
        $csrf = '';
        foreach ((array)$cfg['csrf_patterns'] as $p) {
            if (preg_match($p, $b, $m)) {
                $csrf = $m[1];
                break;
            }
        }
        if ($csrf === '') {
            throw new RuntimeException('BDRIS পেজে CSRF টোকেন পাওয়া যায়নি');
        }
        $captcha = '';
        if (($cfg['captcha_mode'] ?? 'attr') === 'tag') {
            if (preg_match('~<img[^>]*id="captcha"[^>]*>~i', $b, $im)
                && preg_match('~src="data:image/png;base64,([^"]+)"~i', $im[0], $cm)) {
                $captcha = $cm[1];
            }
        } elseif (preg_match('~<img id="captcha" src="data:image/png;base64,([^"]+)"~i', $b, $cm)) {
            $captcha = $cm[1];
        }
        if ($captcha === '') {
            throw new RuntimeException('BDRIS ক্যাপচা পাওয়া যায়নি');
        }
        $st['csrf'] = $csrf;
        $st['captcha'] = $captcha;
        $st['fetched_at'] = time();
        if (!empty($cfg['force'])) {
            $st['captcha_ans'] = '';
        }
        ($cfg['save'])($st);
        return $st;
    }
}

if (!function_exists('bc_abs')) {
    /** Resolve a possibly-relative redirect Location against a base. */
    function bc_abs(string $loc, string $base): string
    {
        if ($loc === '') {
            return '';
        }
        if (preg_match('~^https?://~i', $loc)) {
            return $loc;
        }
        if (str_starts_with($loc, '//')) {
            return 'https:' . $loc;
        }
        if (str_starts_with($loc, '/')) {
            return $base . $loc;
        }
        return $base . '/' . ltrim($loc, '/');
    }
}

if (!function_exists('bc_is_login')) {
    function bc_is_login(string $url): bool
    {
        $u = strtolower($url);
        return str_contains($u, '/login') || str_contains($u, 'signin');
    }
}

if (!function_exists('bc_ensure_token')) {
    /**
     * Birth-form bootstrap: home page, then /br/application,
     * scraping the _csrf token (meta or hidden input) and the CSRF
     * header name. Retries once when the "Please type on browser"
     * filter page comes back; throws when the page redirects to a
     * login screen or no token is present. $cfg:
     *   base    e.g. 'https://bdris.gov.bd'
     *   page    e.g. '/br/application'
     *   jar     cookie jar path
     *   timeout per-form timeout (75 for the birth form)
     * Returns ['token' => string, 'header' => string].
     */
    function bc_ensure_token(array $cfg): array
    {
        $base = (string)$cfg['base'];
        $jar = (string)$cfg['jar'];
        $timeout = (int)($cfg['timeout'] ?? 75);
        $docHeaders = [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: none',
            'Sec-Fetch-User: ?1',
            'Upgrade-Insecure-Requests: 1',
        ];
        $pageHeaders = [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: same-origin',
            'Sec-Fetch-User: ?1',
            'Upgrade-Insecure-Requests: 1',
            'Referer: ' . $base . '/',
        ];
        $fetch = static function () use ($base, $cfg, $jar, $timeout, $docHeaders, $pageHeaders): array {
            bc_http_map($base . '/', null, $docHeaders, ['jar' => $jar, 'timeout' => $timeout]);
            return bc_http_map($base . (string)$cfg['page'], null, $pageHeaders, ['jar' => $jar, 'timeout' => $timeout]);
        };
        $page = $fetch();
        $html = (string)$page['body'];
        if (str_contains($html, 'Please type on browser')) {
            $page = $fetch();
            $html = (string)$page['body'];
        }
        if (bc_is_login((string)$page['redirect'])) {
            throw new RuntimeException('BDRIS session could not be established');
        }
        $token = '';
        $patterns = [
            '~<meta[^>]+name=["\']_csrf["\'][^>]+content=["\']([^"\']+)["\']~i',
            '~<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']_csrf["\']~i',
            '~<input[^>]+name=["\']_csrf["\'][^>]+value=["\']([^"\']+)["\']~i',
            '~<input[^>]+value=["\']([^"\']+)["\'][^>]+name=["\']_csrf["\']~i',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $html, $m)) {
                $token = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                break;
            }
        }
        $header = 'X-CSRF-TOKEN';
        if (preg_match('~<meta[^>]+name=["\']_csrf_headerName["\'][^>]+content=["\']([^"\']+)["\']~i', $html, $m)) {
            $h = trim($m[1]);
            if ($h !== '') {
                $header = $h;
            }
        }
        if ($token === '') {
            throw new RuntimeException('BDRIS session token not found');
        }
        return ['token' => $token, 'header' => $header];
    }
}

if (!function_exists('bc_search_by_ubrn_dob')) {
    /**
     * The shared DataTables-style birth-record search used by the
     * death and correction forms (identical bodies; only the search
     * URL and the page referer differ).
     */
    function bc_search_by_ubrn_dob(string $jar, string $csrf, string $searchUrl, string $referer, string $brn, string $dob, string $cap, int $timeout = 90): array
    {
        $body = http_build_query([
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'officeAddressType' => 'BANGLADESH',
            'ubrn' => $brn,
            'personBirthDate' => $dob,
            'captchaAns' => $cap,
        ]);
        [$s, $h, $b, $u] = bc_http($searchUrl, [
            'jar' => $jar,
            'post' => $body,
            'timeout' => $timeout,
            'referer' => $referer,
            'headers' => array_merge(bc_api_headers($csrf, $referer), [
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                'Accept: application/json, text/javascript, */*; q=0.01',
            ]),
        ]);
        $j = json_decode($b, true);
        if (!is_array($j)) {
            throw new RuntimeException('জন্ম তথ্য সার্চ সার্ভার থেকে সঠিক উত্তর আসেনি');
        }
        if ($s === 200) {
            if (!empty($j['data']) && is_array($j['data'])) {
                return $j;
            }
            if (array_is_list($j) && !empty($j)) {
                return ['data' => $j];
            }
        }
        $msg = trim((string)($j['message'] ?? ''));
        if ($msg === '') {
            $msg = 'এই জন্ম নিবন্ধন নম্বর ও তারিখে কোনো তথ্য পাওয়া যায়নি';
        }
        throw new RuntimeException($msg);
    }
}

if (!function_exists('bc_otp_send')) {
    /**
     * POST (empty body) to the OTP-send endpoint with $query in the
     * query string — the call shape shared by death and correction.
     * Returns the decoded JSON on success.
     */
    function bc_otp_send(string $sendUrl, string $jar, string $csrf, string $referer, array $query, int $timeout = 90): array
    {
        [$s, $h, $b, $u] = bc_http($sendUrl . '?' . http_build_query($query), [
            'jar' => $jar,
            'post' => '',
            'timeout' => $timeout,
            'referer' => $referer,
            'headers' => bc_api_headers($csrf, $referer),
        ]);
        $j = json_decode($b, true);
        if (!is_array($j) || $s !== 200 || empty($j['success'])) {
            $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
            throw new RuntimeException($msg !== '' ? $msg : 'OTP পাঠানো যায়নি');
        }
        return $j;
    }
}

if (!function_exists('bc_otp_verify')) {
    /** OTP-verify counterpart of bc_otp_send() (checks isVerified). */
    function bc_otp_verify(string $verifyUrl, string $jar, string $csrf, string $referer, array $query, int $timeout = 90): array
    {
        [$s, $h, $b, $u] = bc_http($verifyUrl . '?' . http_build_query($query), [
            'jar' => $jar,
            'post' => '',
            'timeout' => $timeout,
            'referer' => $referer,
            'headers' => bc_api_headers($csrf, $referer),
        ]);
        $j = json_decode($b, true);
        if (!is_array($j) || empty($j['isVerified'])) {
            $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
            throw new RuntimeException($msg !== '' ? $msg : 'OTP মেলেনি বা মেয়াদোত্তীর্ণ হয়েছে');
        }
        return $j;
    }
}

if (!function_exists('bc_upload_doc')) {
    /**
     * The /admin/doc/upload call shared by death and correction:
     * posts _csrf + attachmentType + the file, and adopts the
     * rotated _csrf token from the returned deleteUrl when present.
     * Validation and state bookkeeping stay in the forms.
     * Returns ['file' => array, 'csrf' => string].
     */
    function bc_upload_doc(string $jar, string $csrf, string $uploadUrl, string $referer, CURLFile $file, string $type, int $timeout = 90): array
    {
        $post = [
            '_csrf' => $csrf,
            'attachmentType' => $type,
            'attachmentSubType' => '-1',
            'files' => $file,
        ];
        [$s, $h, $b, $u] = bc_http($uploadUrl, [
            'jar' => $jar,
            'post' => $post,
            'timeout' => $timeout,
            'referer' => $referer,
            'headers' => array_merge(bc_api_headers($csrf, $referer), [
                'Accept: application/json, text/plain, */*',
            ]),
        ]);
        $j = json_decode($b, true);
        if ($s !== 200 || empty($j['files'][0]['id'])) {
            $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
            throw new RuntimeException($msg !== '' ? $msg : 'ফাইল আপলোড হয়নি');
        }
        $f = $j['files'][0];
        if (!empty($f['deleteUrl'])) {
            $q = [];
            parse_str((string)parse_url((string)$f['deleteUrl'], PHP_URL_QUERY), $q);
            if (!empty($q['_csrf'])) {
                $csrf = (string)$q['_csrf'];
            }
        }
        return ['file' => $f, 'csrf' => $csrf];
    }
}

if (!function_exists('bc_multipart')) {
    /** Manual multipart/form-data body builder (death/correction submit). */
    function bc_multipart(array $fields): array
    {
        $boundary = '----BDRIS' . bin2hex(random_bytes(12));
        $eol = "\r\n";
        $body = '';
        foreach ($fields as $name => $value) {
            $items = is_array($value) ? $value : [$value];
            foreach ($items as $v) {
                $body .= '--' . $boundary . $eol;
                $body .= 'Content-Disposition: form-data; name="' . str_replace(['"', "\r", "\n"], ['%22', '', ''], (string)$name) . '"' . $eol . $eol;
                $body .= (string)$v . $eol;
            }
        }
        $body .= '--' . $boundary . '--' . $eol;
        return [$body, 'multipart/form-data; boundary=' . $boundary];
    }
}

if (!function_exists('bc_extract_application_no')) {
    /**
     * Application-number scrape from a BDRIS result page. The death
     * form's copy also carried a DR-prefixed pattern ($extraDr).
     */
    function bc_extract_application_no(string $html, bool $extraDr = false): string
    {
        $patterns = [
            '~আপনার\s*আবেদন\s*পত্রের\s*নম্বর\s*:\s*(?:<[^>]*>\s*)*([0-9]{6,})~u',
            '~আবেদন\s*পত্রের\s*নম্বর\s*:\s*(?:<[^>]*>\s*)*([0-9]{6,})~u',
            '~আবেদন\s*(?:নম্বর|নং|আইডি)[^0-9]{0,80}([0-9]{6,})~u',
            '~Application\s*(?:No|Number|ID)[^0-9]{0,80}([0-9]{6,})~i',
        ];
        if ($extraDr) {
            $patterns[] = '~\b(DR[0-9]{6,})\b~i';
        }
        foreach ($patterns as $p) {
            if (preg_match($p, $html, $m)) {
                return trim($m[1]);
            }
        }
        return '';
    }
}

if (!function_exists('bc_extract_deadline')) {
    function bc_extract_deadline(string $html): string
    {
        if (preg_match('~([0-9]{2}/[0-9]{2}/[0-9]{4})[^0-9]{0,160}তারিখের\s*মধ্যে~u', $html, $m)) {
            return $m[1];
        }
        return '';
    }
}

if (!function_exists('bc_extract_errors')) {
    /** Error-banner scrape from a BDRIS result page (death/correction). */
    function bc_extract_errors(string $html): array
    {
        $errors = [];
        if (preg_match_all('~<div[^>]*class="[^"]*(?:alert-danger|alert-error|toast-message|invalid-feedback|error)[^"]*"[^>]*>(.*?)</div>~is', $html, $mm)) {
            foreach ($mm[1] as $t) {
                $t = trim((string)preg_replace('~\s+~u', ' ', strip_tags($t)));
                if ($t !== '') {
                    $errors[] = mb_substr($t, 0, 300, 'UTF-8');
                }
            }
        }
        if (!$errors && preg_match('~<title>(.*?)</title>~is', $html, $m)) {
            $t = trim(strip_tags($m[1]));
            if (stripos($t, 'error') !== false || str_contains($t, 'ভুল')) {
                $errors[] = $t;
            }
        }
        return array_values(array_unique($errors));
    }
}
