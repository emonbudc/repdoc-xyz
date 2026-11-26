<?php
// Death Generator V2 — session layer for the main BDRIS portal
// (https://bdris.gov.bd/dr/correction), mirroring Birth V2's proxy.
//
// The portal is a Spring app behind F5 bot protection:
//   1. GET /               → F5 TS cookies + SESSION cookie
//   2. GET /dr/correction  → page HTML carrying a Spring CSRF token
//      (meta _csrf), the session-bound captcha as an inline base64 PNG
//      and the search JS. Deep links without step 1 are rejected
//      ("Please type on browser").
//   3. GET /api/dr/search-by-udrn-and-dod?udrn=…&personDeathDate=…&captchaAns=…
//      with the X-CSRF-TOKEN header → DataTables-style JSON
//      {data: [record, …]}. Unlike the birth search (a bare array), the
//      death search wraps its rows and reports errors as
//      {error: true, message} or an HTTP error JSON with a message.
// The captcha is one-shot: any search attempt consumes it, so the session
// is refreshed after every attempt, exactly like Birth V2.

if (!defined('BDRIS_DR_V2_BASE')) {
    define('BDRIS_DR_V2_BASE', 'https://bdris.gov.bd');
}

function bdrisDrV2Request(string $url, ?array $postFields, array $cookies, int $timeout, array $headers = [], ?string $referer = null): array
{
    $ch = curl_init($url);
    $reqHeaders = $headers;
    if ($referer !== null) $reqHeaders[] = 'Referer: ' . $referer;

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER => $reqHeaders,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    if ($postFields !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
    }
    if ($cookies) {
        $pairs = [];
        foreach ($cookies as $name => $value) $pairs[] = $name . '=' . $value;
        curl_setopt($ch, CURLOPT_COOKIE, implode('; ', $pairs));
    }

    $raw = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    unset($ch);

    if ($raw === false || $error !== '') {
        return ['ok' => false, 'error' => $error !== '' ? $error : 'Empty response', 'http' => $httpCode, 'cookies' => $cookies, 'body' => ''];
    }

    $headerText = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);

    if (preg_match_all('/^Set-Cookie:\s*([^=;\s]+)=([^;\r\n]*)/im', $headerText, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $c) {
            $cookies[trim($c[1])] = trim($c[2]);
        }
    }

    return ['ok' => true, 'error' => '', 'http' => $httpCode, 'cookies' => $cookies, 'body' => $body];
}

function bdrisDrV2InitSession(): array
{
    $lastError = 'Failed to initialize session';

    // The portal connection can refuse in bursts; retry the whole build a
    // few times before giving up (same approach as Birth V2).
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        if ($attempt > 1) sleep(1);

        $root = bdrisDrV2Request(BDRIS_DR_V2_BASE . '/', null, [], 20);
        if (!$root['ok'] || empty($root['cookies']['SESSION'])) {
            $lastError = 'BDRIS portal did not start a session (connection problem).';
            continue;
        }
        $cookies = $root['cookies'];

        $page = bdrisDrV2Request(
            BDRIS_DR_V2_BASE . '/dr/correction',
            null,
            $cookies,
            30,
            ['Accept: text/html,application/xhtml+xml'],
            BDRIS_DR_V2_BASE . '/'
        );
        if (!$page['ok'] || $page['body'] === '') {
            $lastError = 'BDRIS correction page could not be loaded.';
            continue;
        }
        $cookies = $page['cookies'];
        $html = $page['body'];

        if (!preg_match('/<meta\s+name="_csrf"\s+content="([^"]+)"/', $html, $mCsrf)
            || !preg_match('/<meta\s+name="_csrf_headerName"\s+content="([^"]+)"/', $html, $mHdr)) {
            $lastError = 'BDRIS session could not be prepared (security token missing).';
            continue;
        }
        if (!preg_match('/<img[^>]+id="captcha"[^>]+src="data:(image\/[a-zA-Z0-9.+-]+);base64,([A-Za-z0-9+\/=]+)"/', $html, $mCap)) {
            $lastError = 'BDRIS captcha could not be read from the page.';
            continue;
        }

        $_SESSION['bdris_dr_v2'] = [
            'cookies' => $cookies,
            'csrf_token' => $mCsrf[1],
            'csrf_header' => $mHdr[1],
            'captcha_base64' => $mCap[2],
            'captcha_mime' => $mCap[1],
            'created_at' => time(),
        ];

        return ['ok' => true, 'captcha_base64' => $mCap[2], 'captcha_mime' => $mCap[1]];
    }

    return ['ok' => false, 'error' => $lastError];
}

function bdrisDrV2GetSession(): ?array
{
    $s = $_SESSION['bdris_dr_v2'] ?? null;
    if (!$s) return null;
    if ((time() - (int) ($s['created_at'] ?? 0)) > 120) {
        unset($_SESSION['bdris_dr_v2']);
        return null;
    }
    return $s;
}

function bdrisDrV2RefreshSession(): void
{
    unset($_SESSION['bdris_dr_v2']);
    bdrisDrV2InitSession();
}

// $dodDdMmYyyy is the date of death in DD/MM/YYYY, the format the portal's
// own datepicker submits.
function bdrisDrV2Search(array $session, string $udrn, string $dodDdMmYyyy, string $captchaAns): array
{
    $query = [
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'search[value]' => '',
        'search[regex]' => 'false',
        'udrn' => $udrn,
        'personDeathDate' => $dodDdMmYyyy,
        'captchaAns' => $captchaAns,
    ];
    $url = BDRIS_DR_V2_BASE . '/api/dr/search-by-udrn-and-dod?' . http_build_query($query);

    $res = bdrisDrV2Request($url, null, $session['cookies'], 30, [
        ($session['csrf_header'] ?? 'X-CSRF-TOKEN') . ': ' . ($session['csrf_token'] ?? ''),
        'X-Requested-With: XMLHttpRequest',
        'Accept: application/json, text/javascript, */*; q=0.01',
    ], BDRIS_DR_V2_BASE . '/dr/correction');

    if (!$res['ok']) {
        return ['ok' => false, 'error' => 'Could not connect to the BDRIS portal. Please try again.'];
    }

    $body = trim($res['body']);
    $json = json_decode($body, true);

    if (is_array($json)) {
        if (!empty($json['error']) && !empty($json['message'])) {
            return ['ok' => false, 'error' => (string) $json['message']];
        }
        if (isset($json['data']) && is_array($json['data'])) {
            return ['ok' => true, 'records' => $json['data']];
        }
        // Some error responses carry only a message (e.g. wrong captcha).
        if (!empty($json['message'])) {
            return ['ok' => false, 'error' => (string) $json['message']];
        }
        if ($res['http'] >= 200 && $res['http'] < 300) {
            return ['ok' => true, 'records' => []];
        }
    }

    // A redirect (to /login) or an HTML page means the portal session died.
    if ($res['http'] >= 300 && $res['http'] < 400) {
        return ['ok' => false, 'error' => 'Session expired. Please solve the new captcha and try again.', 'session_expired' => true];
    }
    if (str_starts_with($body, '<')) {
        return ['ok' => false, 'error' => 'Session expired. Please solve the new captcha and try again.', 'session_expired' => true];
    }

    return ['ok' => false, 'error' => 'The BDRIS portal returned an unexpected response (HTTP ' . $res['http'] . ').'];
}
