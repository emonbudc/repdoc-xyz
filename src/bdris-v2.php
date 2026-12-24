<?php
// BDRIS main-portal (প্রতিলিপি V2 API) client for the birth form's
// "BDRIS থেকে তথ্য আনুন" parent-name lookup (owner 2026-12-24).
// Same mechanism as genaretor/birth-v2 (correction-portal session +
// captcha -> POST /api/br/search-by-ubrn-and-dob), kept as a separate
// copy with its own session namespace so প্রতিলিপি stays untouched and
// the two captchas never clobber each other in one browser session.
// Captcha is one-shot; session window 120 seconds.
define('BV2_BASE', 'https://bdris.gov.bd');
define('BV2_UA', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

/**
 * One HTTP request against the portal.
 * $cookieStore is updated in place when $captureCookies is true (GET steps).
 * Redirects are NOT followed for POSTs: a 302 from the API means the
 * session/CSRF was rejected and must be reported, not chased to /login.
 */
function bv2_request($url, $method = 'GET', $postData = null, $cookieStore = '', $extraHeaders = [], $captureCookies = false, $referer = '', $timeout = 30) {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => BV2_UA,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($postData ?? []);
        $opts[CURLOPT_FOLLOWLOCATION] = false;
    } else {
        $opts[CURLOPT_FOLLOWLOCATION] = true;
    }
    if ($captureCookies) {
        $opts[CURLOPT_HEADER] = true;
    }
    if ($cookieStore) {
        $opts[CURLOPT_COOKIE] = $cookieStore;
    }
    if ($referer) {
        $opts[CURLOPT_REFERER] = $referer;
    }
    $headers = $extraHeaders;
    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded; charset=UTF-8';
    }
    if ($headers) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    unset($ch);

    if ($error || $response === false) {
        return ['ok' => false, 'error' => $error ?: 'Empty response', 'code' => $httpCode];
    }

    $body = $response;
    $cookies = $cookieStore;
    if ($captureCookies) {
        $headerStr = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        preg_match_all('/^Set-Cookie:\s*([^;]+)/mi', $headerStr, $m);
        if (!empty($m[1])) {
            // Merge by cookie name so rotated values (SESSION, TS…) win.
            $jar = [];
            foreach (array_filter(array_map('trim', explode(';', $cookieStore))) as $pair) {
                $kv = explode('=', $pair, 2);
                if (count($kv) === 2) $jar[trim($kv[0])] = trim($kv[1]);
            }
            foreach ($m[1] as $pair) {
                $kv = explode('=', trim($pair), 2);
                if (count($kv) === 2) $jar[trim($kv[0])] = trim($kv[1]);
            }
            $pairs = [];
            foreach ($jar as $k => $v) $pairs[] = $k . '=' . $v;
            $cookies = implode('; ', $pairs);
        }
    }

    return ['ok' => true, 'body' => $body, 'code' => $httpCode, 'cookies' => $cookies];
}

function bv2_extract_meta($html, $name) {
    $patterns = [
        '/<meta[^>]*name=["\']' . preg_quote($name, '/') . '["\'][^>]*content=["\']([^"\']*)["\']/i',
        '/<meta[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']' . preg_quote($name, '/') . '["\']/i',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            return $m[1];
        }
    }
    return null;
}

function bv2_extract_captcha($html) {
    $patterns = [
        '/<img[^>]*id=["\']captcha["\'][^>]*src=["\']data:image\/png;base64,([^"\']+)["\']/i',
        '/<img[^>]*src=["\']data:image\/png;base64,([^"\']+)["\'][^>]*id=["\']captcha["\']/i',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            return $m[1];
        }
    }
    return null;
}

/**
 * Build a fresh portal session: root visit, then the correction page.
 * Stores cookies + CSRF token + captcha in $_SESSION['ff_bdris_v2'].
 * Retries the whole sequence once — the portal connection can be
 * intermittently reset from some networks. The GET steps use a shorter
 * timeout than the search POST so a slow portal fails faster here.
 */
function bv2_init_session() {
    $lastError = 'Failed to initialize session';
    for ($attempt = 1; $attempt <= 2; $attempt++) {
        if ($attempt > 1) {
            sleep(1); // connection resets tend to come in bursts — space retries out
        }
        $cookies = '';

        $root = bv2_request(BV2_BASE . '/', 'GET', null, $cookies, [], true, '', 20);
        if (!$root['ok']) {
            $lastError = $root['error'];
            continue;
        }
        $cookies = $root['cookies'];

        $page = bv2_request(BV2_BASE . '/br/correction', 'GET', null, $cookies, [], true, BV2_BASE . '/', 20);
        if (!$page['ok']) {
            $lastError = $page['error'];
            continue;
        }
        $cookies = $page['cookies'];
        $html = $page['body'];

        $csrf = bv2_extract_meta($html, '_csrf');
        $csrfHeader = bv2_extract_meta($html, '_csrf_headerName') ?: 'X-CSRF-TOKEN';
        $captcha = bv2_extract_captcha($html);

        if (!$csrf || !$captcha) {
            $lastError = 'Could not read CSRF token or captcha from the correction page (HTTP ' . $page['code'] . ').';
            continue;
        }

        $_SESSION['ff_bdris_v2'] = [
            'cookies' => $cookies,
            'csrf' => $csrf,
            'csrf_header' => $csrfHeader,
            'captcha_base64' => $captcha,
            'marker' => bin2hex(random_bytes(8)),
            'last_fetch' => time(),
        ];
        return ['ok' => true];
    }
    return ['ok' => false, 'error' => $lastError];
}

function bv2_refresh_session() {
    unset($_SESSION['ff_bdris_v2']);
    return bv2_init_session();
}

function bv2_get_session() {
    if (empty($_SESSION['ff_bdris_v2'])) {
        return null;
    }
    // Same working window as V1's everify session; the captcha is the real
    // constraint and it dies with the first search attempt anyway.
    if (time() - $_SESSION['ff_bdris_v2']['last_fetch'] > 120) {
        return null;
    }
    return $_SESSION['ff_bdris_v2'];
}

/**
 * Run the correction-portal birth search.
 * $dobDdMmYyyy must be DD/MM/YYYY (the portal's own field format).
 * Returns ['ok'=>true,'records'=>[...]] or
 *         ['ok'=>false,'errors'=>[...],'captcha_expired'=>true] or
 *         ['ok'=>false,'error'=>'...','captcha_expired'=>bool].
 */
function bv2_search($ubrn, $dobDdMmYyyy, $captchaAns) {
    $session = bv2_get_session();
    if (!$session) {
        return ['ok' => false, 'errors' => ['Session expired. A new captcha has been loaded — please try again.'], 'captcha_expired' => true];
    }

    $postData = [
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'search' => ['value' => '', 'regex' => 'false'],
        'ubrn' => $ubrn,
        'personBirthDate' => $dobDdMmYyyy,
        // The portal picks MISSION only for embassy-registered BRNs via its
        // own isMission() check; ordinary Bangladeshi registrations use
        // BANGLADESH (the overwhelmingly common case for this tool).
        'officeAddressType' => 'BANGLADESH',
        'captchaAns' => $captchaAns,
    ];
    $headers = [
        $session['csrf_header'] . ': ' . $session['csrf'],
        'X-Requested-With: XMLHttpRequest',
    ];

    $raw = null;
    for ($attempt = 1; $attempt <= 2; $attempt++) {
        $raw = bv2_request(
            BV2_BASE . '/api/br/search-by-ubrn-and-dob',
            'POST',
            $postData,
            $session['cookies'],
            $headers,
            false,
            BV2_BASE . '/br/correction'
        );
        if ($raw['ok']) break;
    }
    if (!$raw['ok']) {
        return ['ok' => false, 'error' => 'Could not connect to the verification service.', 'captcha_expired' => true];
    }

    $body = trim((string) $raw['body']);
    $decoded = json_decode($body, true);

    if ($raw['code'] === 200 && is_array($decoded)) {
        // Success payload is a bare JSON array of record objects.
        return ['ok' => true, 'records' => $decoded];
    }
    if (is_array($decoded) && isset($decoded['message'])) {
        // Portal error payload: {"code":"EXCEPTION","message":"...","success":false}
        return ['ok' => false, 'errors' => [(string) $decoded['message']], 'captcha_expired' => true];
    }
    if ($raw['code'] === 302 || stripos($body, '<!DOCTYPE') !== false || stripos($body, '<html') !== false) {
        // Session/CSRF rejected (redirect to /login) or an HTML error page.
        return ['ok' => false, 'errors' => ['Session expired. A new captcha has been loaded — please try again.'], 'captcha_expired' => true];
    }
    return ['ok' => false, 'errors' => ['Unexpected response from the verification service (HTTP ' . $raw['code'] . ').'], 'captcha_expired' => true];
}


/** Bengali digits -> English digits, strip non-digits. */
function bv2_normalize_brn(string $v): string
{
    $v = strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    return preg_replace('/\D+/', '', $v) ?? '';
}

/** DD/MM/YYYY (Bangla digits ok) -> YYYY-MM-DD, '' when invalid. */
function bv2_dob_to_ymd(string $raw): string
{
    $v = strtr(trim($raw), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    if (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $v, $m)) {
        [$y, $mo, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } elseif (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})$~', $v, $m)) {
        [$d, $mo, $y] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } else {
        return '';
    }
    if (!checkdate($mo, $d, $y) || $y < 1900 || $y > (int)date('Y')) {
        return '';
    }
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

/** Mask a BRN for audit logs: keep only the last 4 digits. */
function bv2_mask_brn(string $brn): string
{
    $d = bv2_normalize_brn($brn);
    return strlen($d) <= 4 ? '****' : str_repeat('*', strlen($d) - 4) . substr($d, -4);
}
