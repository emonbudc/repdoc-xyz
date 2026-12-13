<?php
/**
 * Shared eVerify (everify.bdris.gov.bd) client — owner, 2026-12-13.
 *
 * Used by:
 *  - Birth form father/mother "E-Search" (tools/bdris-tools/form.php):
 *    BRN + DOB + human-solved captcha -> name bn/en only.
 *  - Birth certificate generator (genaretor/birth/api/fetch-birth.php):
 *    result-table parsing (ev_parse_birth_result), behaviour unchanged.
 *
 * The eVerify ASP.NET session (cookies + request token + captcha
 * token) lives server-side only; callers store it in their own PHP
 * session and never send it to the browser. Captcha is always solved
 * by the human user — never auto-solved.
 *
 * Pure helpers (ev_normalize_brn / ev_dob_to_ymd / ev_parse_*) have
 * no bootstrap dependency so they can be unit-tested from CLI with
 * fictional fixtures.
 */

if (!defined('EV_BASE_URL')) {
    define('EV_BASE_URL', 'https://everify.bdris.gov.bd');
}

/** Bengali digits -> English digits, strip spaces/dashes (paste). */
function ev_normalize_brn(string $v): string
{
    $v = strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    return preg_replace('/\D+/', '', $v) ?? '';
}

/** DD/MM/YYYY (Bangla digits ok) -> YYYY-MM-DD, '' when invalid. */
function ev_dob_to_ymd(string $raw): string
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
function ev_mask_brn(string $brn): string
{
    $d = ev_normalize_brn($brn);
    return strlen($d) <= 4 ? '****' : str_repeat('*', strlen($d) - 4) . substr($d, -4);
}

function ev_hidden_value(string $html, string $name): ?string
{
    $patterns = [
        '/<input[^>]*name=["\']' . preg_quote($name, '/') . '["\'][^>]*value=["\']([^"\']*)["\']/i',
        '/<input[^>]*value=["\']([^"\']*)["\'][^>]*name=["\']' . preg_quote($name, '/') . '["\']/i',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            return $m[1];
        }
    }
    return null;
}

/**
 * Parse an eVerify birth-record result page.
 * Returns the same shape the generator has always used
 * (reg_date/reg_office/issuance_date/dob/brn/sex/name_bn/name_en/
 * place_of_birth, mother/father names, photo) or null when
 * no result table is present.
 */
function ev_parse_birth_result(string $html): ?array
{
    if (!class_exists('DOMDocument')) {
        return null;
    }
    $doc = new DOMDocument();
    @$doc->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
    $xpath = new DOMXPath($doc);

    $tables = $xpath->query('//table[contains(@class, "table-hover")]');
    if (!$tables || $tables->length === 0) {
        return null;
    }

    $r = [];

    // First table: registration info (label row, then value row).
    $rows = $xpath->query('.//tr', $tables->item(0));
    for ($i = 0; $i < $rows->length; $i++) {
        $cells = $xpath->query('.//td', $rows->item($i));
        $vals = [];
        foreach ($cells as $cell) {
            $vals[] = trim($cell->textContent);
        }
        $text = implode(' | ', $vals);

        if (stripos($text, 'Registration Date') !== false && $i + 1 < $rows->length) {
            $next = [];
            foreach ($xpath->query('.//td', $rows->item($i + 1)) as $cell) {
                $next[] = trim($cell->textContent);
            }
            $r['reg_date'] = $next[0] ?? '';
            $r['reg_office'] = $next[1] ?? '';
            $r['issuance_date'] = $next[2] ?? '';
        }

        if (stripos($text, 'Date of Birth') !== false && $i + 1 < $rows->length) {
            $next = [];
            foreach ($xpath->query('.//td', $rows->item($i + 1)) as $cell) {
                $next[] = trim($cell->textContent);
            }
            $r['dob'] = $next[0] ?? '';
            $r['brn'] = $next[1] ?? '';
            $r['sex'] = $next[2] ?? '';
        }
    }

    // Second table: person details (label_bn, value_bn, label_en, value_en).
    if ($tables->length > 1) {
        foreach ($xpath->query('.//tr', $tables->item(1)) as $row) {
            $cellData = [];
            foreach ($xpath->query('.//td', $row) as $cell) {
                $img = $xpath->query('.//img', $cell);
                if ($img->length > 0) {
                    $src = $img->item(0)->getAttribute('src');
                    if (strpos($src, 'base64') !== false && empty($r['photo'])) {
                        $r['photo'] = $src;
                    }
                    continue;
                }
                $cellData[] = trim($cell->textContent);
            }
            if (count($cellData) < 4) {
                continue;
            }
            [$labelBn, $valueBn, $labelEn, $valueEn] = [$cellData[0], $cellData[1], $cellData[2], $cellData[3]];
            $combined = $labelBn . $labelEn;

            if (strpos($combined, 'নিবন্ধিত ব্যক্তির নাম') !== false || strpos($combined, 'Registered Person Name') !== false) {
                $r['name_bn'] = $valueBn;
                $r['name_en'] = $valueEn;
            } elseif (strpos($combined, 'জন্মস্থান') !== false || strpos($combined, 'Place of Birth') !== false) {
                $r['place_of_birth_bn'] = $valueBn;
                $r['place_of_birth_en'] = $valueEn;
            } elseif (strpos($combined, 'মাতার নাম') !== false || stripos($combined, "Mother's Name") !== false) {
                $r['mother_name_bn'] = $valueBn;
                $r['mother_name_en'] = $valueEn;
            } elseif (strpos($combined, 'পিতার নাম') !== false || stripos($combined, "Father's Name") !== false) {
                $r['father_name_bn'] = $valueBn;
                $r['father_name_en'] = $valueEn;
            }
        }
    }

    return empty($r) ? null : $r;
}

/** Validation error texts from an eVerify response page (may be []). */
function ev_validation_errors(string $html): array
{
    if (!class_exists('DOMDocument')) {
        return [];
    }
    $doc = new DOMDocument();
    @$doc->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
    $xpath = new DOMXPath($doc);
    $errors = [];
    foreach ($xpath->query('//*[contains(@class, "validation-summary-errors")]//li') as $node) {
        $t = trim($node->textContent);
        if ($t !== '') {
            $errors[] = $t;
        }
    }
    if (!$errors) {
        foreach ($xpath->query('//span[contains(@class, "field-validation-error")]') as $node) {
            $t = trim($node->textContent);
            if ($t !== '') {
                $errors[] = $t;
            }
        }
    }
    return $errors;
}

/** True when the response looks like a captcha/input validation failure. */
function ev_is_validation_failure(string $html): bool
{
    return stripos($html, 'validation-summary-errors') !== false
        || stripos($html, 'field-validation-error') !== false;
}

function ev_http(string $url, ?array $post, string $cookies, int $timeout, array $headers = []): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8,
    ];
    if ($post !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    if ($headers) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    if ($cookies !== '') {
        $opts[CURLOPT_COOKIE] = $cookies;
    }
    curl_setopt_array($ch, $opts);
    $response = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $error = curl_error($ch);
    unset($ch);
    if ($error || $response === false) {
        return ['ok' => false, 'error' => $error ?: 'connection failed', 'code' => $code];
    }
    $headerStr = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    if (preg_match_all('/^Set-Cookie:\s*([^;]+)/mi', $headerStr, $m) && !empty($m[1])) {
        $cookies = implode('; ', $m[1]);
    }
    return ['ok' => true, 'body' => $body, 'code' => $code, 'cookies' => $cookies, 'content_type' => $contentType];
}

/**
 * Start a fresh eVerify session.
 * Returns ['ok'=>true,'cookies'=>..,'request_token'=>..,'captcha_token'=>..]
 * or ['ok'=>false] when eVerify is unreachable / shape changed.
 */
function ev_new_session(): array
{
    $res = ev_http(EV_BASE_URL . '/', null, '', 15);
    if (!$res['ok'] || $res['code'] >= 400) {
        return ['ok' => false];
    }
    $requestToken = ev_hidden_value($res['body'], '__RequestVerificationToken');
    $captchaToken = ev_hidden_value($res['body'], 'CaptchaDeText');
    if (!$requestToken || !$captchaToken) {
        return ['ok' => false];
    }
    return [
        'ok' => true,
        'cookies' => (string)($res['cookies'] ?? ''),
        'request_token' => $requestToken,
        'captcha_token' => $captchaToken,
    ];
}

/** Captcha image bytes for a session: ['ok'=>true,'bytes'=>..,'mime'=>..]. */
function ev_captcha_image(array $session): array
{
    $url = EV_BASE_URL . '/DefaultCaptcha/Generate?t=' . urlencode((string)($session['captcha_token'] ?? ''));
    // Referer is required: without it eVerify returns a black
    // placeholder GIF instead of the captcha (owner-reported
    // 2026-12-13; the generator fetch has always sent it).
    $res = ev_http($url, null, (string)($session['cookies'] ?? ''), 10, ['Referer: ' . EV_BASE_URL . '/']);
    if (!$res['ok'] || $res['code'] !== 200 || ($res['body'] ?? '') === '') {
        return ['ok' => false];
    }
    $mime = trim(explode(';', (string)($res['content_type'] ?? ''))[0]);
    if (strpos($mime, 'image/') !== 0) {
        $mime = 'image/png';
    }
    // Reject non-image bodies (e.g. an HTML error page) so the popup
    // shows an honest error instead of a broken/black box.
    $magic = substr((string)$res['body'], 0, 8);
    if (strpos($magic, 'GIF8') !== 0 && strpos($magic, "\x89PNG") !== 0 && strpos($magic, "\xFF\xD8") !== 0) {
        return ['ok' => false];
    }
    return ['ok' => true, 'bytes' => $res['body'], 'mime' => $mime];
}

/**
 * Search eVerify by BRN + DOB (YYYY-MM-DD) with the human's captcha
 * answer. Result kinds:
 *  - ['kind'=>'ok','record'=>parsed array]
 *  - ['kind'=>'captcha']   wrong/expired captcha or input validation
 *  - ['kind'=>'no_match']  search ran, no record parsed
 *  - ['kind'=>'down']      eVerify unreachable / unexpected response
 */
function ev_search(array $session, string $brn, string $dobYmd, string $captchaAnswer): array
{
    $cookies = (string)($session['cookies'] ?? '');
    $res = ev_http(EV_BASE_URL . '/UBRNVerification/Search', [
        'UBRN' => $brn,
        'BirthDate' => $dobYmd,
        'CaptchaDeText' => (string)($session['captcha_token'] ?? ''),
        'CaptchaInputText' => $captchaAnswer,
        '__RequestVerificationToken' => (string)($session['request_token'] ?? ''),
    ], $cookies, 30);
    if (!$res['ok']) {
        return ['kind' => 'down'];
    }
    $body = (string)$res['body'];
    // eVerify sometimes answers with a JS redirect to the result page.
    if (preg_match('/<script[^>]*>\s*window\.location\s*=\s*[\'"]([^\'"]+)[\'"]/i', $body, $m)) {
        $url = $m[1];
        if (strpos($url, 'http') !== 0) {
            $url = EV_BASE_URL . $url;
        }
        $res2 = ev_http($url, null, (string)($res['cookies'] ?? $cookies), 20);
        if (!$res2['ok']) {
            return ['kind' => 'down'];
        }
        $body = (string)$res2['body'];
    }
    if (ev_is_validation_failure($body)) {
        return ['kind' => 'captcha', 'errors' => ev_validation_errors($body)];
    }
    $record = ev_parse_birth_result($body);
    if ($record === null || (empty($record['name_bn']) && empty($record['name_en']))) {
        return ['kind' => 'no_match'];
    }
    return ['kind' => 'ok', 'record' => $record];
}

/**
 * Gender-mismatch flag for the father/mother sections, from the
 * record's sex value (English or Bangla). Returns true only on a
 * definite mismatch; unknown sex never warns.
 */
function ev_gender_mismatch(string $type, string $sex): bool
{
    $s = mb_strtolower(trim($sex), 'UTF-8');
    if ($s === '') {
        return false;
    }
    $female = strpos($s, 'female') !== false || strpos($s, 'মহিলা') !== false || $s === 'f';
    $male = (!$female && strpos($s, 'male') !== false) || strpos($s, 'পুরুষ') !== false || $s === 'm';
    return ($type === 'father' && $female) || ($type === 'mother' && $male);
}
