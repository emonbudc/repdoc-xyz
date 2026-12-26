<?php
declare(strict_types=1);

/**
 * SSC certificate generator API (owner-approved 2026-12-26).
 *  GET  api.php?action=captcha -> board CAPTCHA image
 *  POST api.php?action=result  -> official result JSON; fields are stored
 *                                 server-side in the session (locked)
 *  POST api.php?action=pdf     -> direct PDF download; uses ONLY the
 *                                 session-stored official result plus the
 *                                 manual serial/centre/RBCC fields.
 * Generating requires an active subscription (admin free).
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once __DIR__ . '/cert.php';
require_login();
repdoc_security_headers();

const SSC_BOARD_BASE = 'https://www.educationboardresults.gov.bd';
const SSC_BOARD_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.0.0 Safari/537.36';

$sscUser = current_user();
$sscUid = (int) ($sscUser['id'] ?? 0);
$sscAction = (string) ($_GET['action'] ?? '');

function ssc_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ssc_can_generate(int $uid): bool
{
    return is_admin() || user_has_active_subscription($uid);
}

/** Simple per-user session rate limit: max $max hits per hour per key. */
function ssc_rate(string $key, int $max): bool
{
    $now = time();
    $hits = $_SESSION['ssc_rate'][$key] ?? [];
    if (!is_array($hits)) {
        $hits = [];
    }
    $hits = array_values(array_filter($hits, static fn ($t) => (int) $t > $now - 3600));
    if (count($hits) >= $max) {
        $_SESSION['ssc_rate'][$key] = $hits;
        return false;
    }
    $hits[] = $now;
    $_SESSION['ssc_rate'][$key] = $hits;
    return true;
}

try {
    if ($sscAction === 'captcha') {
        if (!ssc_rate('captcha', 60)) {
            http_response_code(429);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন।';
            exit;
        }
        sscb_send_captcha();
    }

    if (!in_array($sscAction, ['result', 'pdf'], true)) {
        ssc_json(['ok' => false, 'error' => 'অজানা অনুরোধ।'], 404);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
        ssc_json(['ok' => false, 'code' => 'csrf', 'error' => 'নিরাপত্তা টোকেন মেলেনি — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।', 'csrf_token' => csrf_token()], 403);
    }

    if ($sscAction === 'result') {
        if (!ssc_rate('result', 20)) {
            ssc_json(['ok' => false, 'error' => 'ঘণ্টায় সর্বোচ্চ ২০ বার রেজাল্ট খোঁজা যাবে। কিছুক্ষণ পরে আবার চেষ্টা করুন।', 'csrf_token' => csrf_token()], 429);
        }
        sscb_send_result();
    }

    // ── PDF generation: subscription gate + locked session result ──
    if (!ssc_can_generate($sscUid)) {
        ssc_json([
            'ok' => false,
            'code' => 'subscription',
            'error' => 'সার্টিফিকেট তৈরি করতে সক্রিয় সাবস্ক্রিপশন প্রয়োজন।',
            'subscribe_url' => repdoc_url('public/subscribe/'),
            'csrf_token' => csrf_token(),
        ], 403);
    }
    if (!ssc_rate('pdf', 30)) {
        ssc_json(['ok' => false, 'error' => 'ঘণ্টায় সর্বোচ্চ ৩০টি সার্টিফিকেট তৈরি করা যাবে।', 'csrf_token' => csrf_token()], 429);
    }
    $locked = $_SESSION['ssc_result'] ?? null;
    if (!is_array($locked) || empty($locked['fields']) || (int) ($locked['expires'] ?? 0) < time()) {
        ssc_json(['ok' => false, 'code' => 'no_result', 'error' => 'আগে অফিসিয়াল রেজাল্ট খুঁজুন, তারপর PDF তৈরি করুন।', 'csrf_token' => csrf_token()], 422);
    }
    $fields = $locked['fields'];
    // Manual fields only (not supplied by the board result).
    $serial = preg_replace('/[^0-9A-Za-z\-]/', '', (string) ($_POST['serial'] ?? ''));
    // Certificate prints a fixed "Serial No. RB19-" prefix; strip any
    // RB19-/RB- prefix the user typed so it never doubles.
    $serial = preg_replace('/^RB(?:19)?-/i', '', (string) $serial);
    $rbcc = preg_replace('/[^0-9A-Za-z\-]/', '', (string) ($_POST['rbcc'] ?? ''));
    $center = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($_POST['center'] ?? ''))) ?? '');
    if (strlen($serial) > 20 || strlen($rbcc) > 20 || mb_strlen($center) > 60) {
        ssc_json(['ok' => false, 'error' => 'সিরিয়াল/কেন্দ্রের তথ্য ঠিকমতো দিন।', 'csrf_token' => csrf_token()], 422);
    }
    $fields['serial'] = $serial;
    $fields['rbcc'] = $rbcc;
    $fields['center'] = $center;
    if (empty($fields['dob'])) {
        $dob = (string) ($_POST['dob'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
            $fields['dob'] = $dob;
        }
    }

    $pdf = ssc_certificate_pdf($fields);

    // Generation log (who/when/which roll) via existing document log.
    log_document('ssc', (string) ($fields['roll'] ?? ''), (string) ($fields['dob'] ?? ''), '', '', [
        'board' => $locked['board'] ?? 'rajshahi',
        'exam_year' => $fields['exam_year'] ?? '',
        'roll' => $fields['roll'] ?? '',
        'registration' => $fields['registration'] ?? '',
        'name' => $fields['name'] ?? '',
        'gpa' => $fields['gpa'] ?? '',
        'serial' => $serial,
        'center' => $center,
        'rbcc' => $rbcc,
    ]);
    log_usage($sscUid, 'ssc', 'ok', is_admin() ? 'admin-free' : 'subscription');

    $rollSafe = preg_replace('/\D+/', '', (string) ($fields['roll'] ?? '')) ?: 'certificate';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="ssc-certificate-' . $rollSafe . '.pdf"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, no-store');
    echo $pdf;
    exit;
} catch (InvalidArgumentException $e) {
    ssc_json(['ok' => false, 'error' => $e->getMessage(), 'csrf_token' => csrf_token()], 422);
} catch (Throwable $e) {
    error_log('[ssc api] ' . $e->getMessage());
    if ($sscAction === 'captcha') {
        http_response_code(502);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'ক্যাপচা লোড করা যায়নি।';
        exit;
    }
    ssc_json(['ok' => false, 'error' => 'বোর্ডের সার্ভার থেকে তথ্য আনা যায়নি। আবার চেষ্টা করুন।', 'csrf_token' => csrf_token()], 502);
}

function sscb_cookie_header(string $requestPath): string
{
    $cookies = $_SESSION['sscb_cookies'] ?? [];
    if (!is_array($cookies) || $cookies === []) {
        return '';
    }

    $parts = [];
    foreach ($cookies as $name => $cookie) {
        if (is_array($cookie)) {
            $value = (string) ($cookie['value'] ?? '');
            $path = (string) ($cookie['path'] ?? '/');
        } else {
            $value = (string) $cookie;
            $path = '/';
        }

        if ($name !== '' && $value !== '' && sscb_cookie_path_matches($requestPath, $path)) {
            $parts[] = $name . '=' . $value;
        }
    }

    return implode('; ', $parts);
}

function sscb_cookie_path_matches(string $requestPath, string $cookiePath): bool
{
    if ($cookiePath === '' || $cookiePath === '/') {
        return true;
    }

    if ($requestPath === $cookiePath) {
        return true;
    }

    return strpos($requestPath, rtrim($cookiePath, '/') . '/') === 0;
}

function sscb_store_cookies(array $setCookieHeaders): void
{
    if (!isset($_SESSION['sscb_cookies']) || !is_array($_SESSION['sscb_cookies'])) {
        $_SESSION['sscb_cookies'] = [];
    }

    foreach ($setCookieHeaders as $header) {
        $segments = array_map('trim', explode(';', (string) $header));
        $pair = array_shift($segments) ?? '';
        if ($pair === '') {
            continue;
        }

        $equals = strpos($pair, '=');
        if ($equals === false) {
            continue;
        }

        $name = trim(substr($pair, 0, $equals));
        $value = trim(substr($pair, $equals + 1));
        if ($name === '') {
            continue;
        }

        $path = '/';
        foreach ($segments as $segment) {
            if (stripos($segment, 'path=') === 0) {
                $path = substr($segment, 5);
                if ($path === '' || $path[0] !== '/') {
                    $path = '/';
                }
            }
        }

        if ($value === '' || strcasecmp($value, 'deleted') === 0) {
            unset($_SESSION['sscb_cookies'][$name]);
        } else {
            $_SESSION['sscb_cookies'][$name] = [
                'value' => $value,
                'path' => $path,
            ];
        }
    }
}

function sscb_request(string $url, array $options = []): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Could not initialise the Education Board connection.');
    }

    $responseHeaders = [];
    $requestHeaders = $options['headers'] ?? [];
    $requestHeaders[] = 'Accept-Language: en-US,en;q=0.9';
    $requestHeaders[] = 'User-Agent: ' . SSC_BOARD_UA;
    $requestHeaders[] = 'Referer: ' . SSC_BOARD_BASE . '/v2/home';
    $requestHeaders[] = 'Origin: ' . SSC_BOARD_BASE;
    $requestHeaders[] = 'Expect:';

    $curlOptions = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => !empty($options['follow']),
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_TIMEOUT => (int) ($options['timeout'] ?? 45),
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => $requestHeaders,
        CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$responseHeaders): int {
            $length = strlen($line);

            if (stripos($line, 'HTTP/') === 0) {
                // Keep cookies collected from earlier redirects in the chain.
                $responseHeaders = ['set-cookie' => $responseHeaders['set-cookie'] ?? []];
                return $length;
            }

            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $name = strtolower(trim($parts[0]));
                $responseHeaders[$name][] = trim($parts[1]);
            }

            return $length;
        },
    ];

    $requestPath = parse_url($url, PHP_URL_PATH);
    $cookieHeader = sscb_cookie_header(is_string($requestPath) ? $requestPath : '/');
    if ($cookieHeader !== '') {
        $curlOptions[CURLOPT_COOKIE] = $cookieHeader;
    }

    if (array_key_exists('post', $options)) {
        $curlOptions[CURLOPT_POST] = true;
        $curlOptions[CURLOPT_POSTFIELDS] = (string) $options['post'];
    }

    curl_setopt_array($ch, $curlOptions);

    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($body === false || $errno !== 0) {
        throw new RuntimeException('Education Board connection failed: ' . ($error !== '' ? $error : 'unknown error'));
    }

    sscb_store_cookies($responseHeaders['set-cookie'] ?? []);

    return [
        'status' => $status,
        'body' => (string) $body,
        'content_type' => $contentType,
        'headers' => $responseHeaders,
    ];
}

function sscb_ensure_session(bool $force = false): void
{
    $expires = isset($_SESSION['sscb_session_expires']) ? (int) $_SESSION['sscb_session_expires'] : 0;
    $hasHumanSession = !empty($_SESSION['sscb_cookies']['human_session']);

    if (!$force && $hasHumanSession && $expires > time()) {
        return;
    }

    $_SESSION['sscb_cookies'] = [];
    $_SESSION['sscb_session_expires'] = 0;

    $home = sscb_request(SSC_BOARD_BASE . '/v2/home', [
        'follow' => true,
        'timeout' => 30,
    ]);

    if (!preg_match('/var\s+challenge\s*=\s*(\{.*?\});/s', $home['body'], $match)) {
        // The service can return the form directly when it does not challenge.
        if (strpos($home['body'], 'id="form"') !== false || strpos($home['body'], 'name="captcha"') !== false) {
            $_SESSION['sscb_session_expires'] = time() + 3000;
            return;
        }

        throw new RuntimeException('Could not start the Education Board verification.');
    }

    $challenge = json_decode($match[1], true);
    if (!is_array($challenge) || empty($challenge['token']) || !isset($challenge['seed'], $challenge['salt'])) {
        throw new RuntimeException('The Education Board verification response was not understood.');
    }

    $answer = 'hash:' . hash('sha256', 'browser-proof:' . $challenge['seed'] . ':' . $challenge['salt']);
    $verify = sscb_request(SSC_BOARD_BASE . '/_challenge-verify', [
        'post' => json_encode([
            'token' => $challenge['token'],
            'answer' => $answer,
        ], JSON_UNESCAPED_SLASHES),
        'headers' => [
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        'timeout' => 30,
    ]);

    $result = json_decode($verify['body'], true);
    if (!is_array($result) || empty($result['ok'])) {
        throw new RuntimeException('Education Board browser verification failed.');
    }

    if (empty($_SESSION['sscb_cookies']['human_session'])) {
        throw new RuntimeException('The Education Board session could not be established.');
    }

    $_SESSION['sscb_session_expires'] = time() + 3000;
}

function sscb_send_captcha(): void
{
    sscb_ensure_session();

    $url = SSC_BOARD_BASE . '/v2/captcha?t=' . (int) round(microtime(true) * 1000);
    $response = sscb_request($url, [
        'follow' => true,
        'timeout' => 35,
    ]);

    if (stripos($response['content_type'], 'image/') !== 0) {
        sscb_ensure_session(true);
        $response = sscb_request($url . '&retry=1', [
            'follow' => true,
            'timeout' => 35,
        ]);
    }

    if (stripos($response['content_type'], 'image/') !== 0) {
        throw new RuntimeException('The Education Board did not return a CAPTCHA image.');
    }

    header('Content-Type: ' . $response['content_type']);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Content-Length: ' . strlen($response['body']));
    echo $response['body'];
    exit;
}

function sscb_send_result(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        ssc_json(['ok' => false, 'error' => 'Use POST for result lookups.'], 405);
    }

    // Certificate background is the Rajshahi board layout only (for now).
    $board = sscb_choice((string) ($_POST['board'] ?? 'rajshahi'), ['rajshahi'], 'board');
    $exam = sscb_choice((string) ($_POST['exam'] ?? 'ssc'), ['ssc'], 'examination');
    $year = (int) ($_POST['year'] ?? 0);
    if ($year < 1996 || $year > ((int) date('Y') + 1)) {
        throw new InvalidArgumentException('Please choose a valid examination year.');
    }

    $roll = preg_replace('/\D+/', '', (string) ($_POST['roll'] ?? ''));
    if ($roll === '' || strlen($roll) > 20) {
        throw new InvalidArgumentException('Please enter a valid roll number.');
    }

    $registration = trim((string) ($_POST['registration'] ?? ''));
    // The certificate form keeps the registration as "1712825969/2018-49".
    // The board only accepts the leading registration number.
    if (preg_match('/^(\d{6,20})/', $registration, $registrationMatch)) {
        $registrationDigits = $registrationMatch[1];
    } else {
        $registrationDigits = preg_replace('/\D+/', '', $registration);
    }
    if ($registrationDigits === '' || strlen($registrationDigits) < 6 || strlen($registrationDigits) > 20) {
        throw new InvalidArgumentException('Please enter a valid registration number.');
    }

    $captcha = preg_replace('/\D+/', '', (string) ($_POST['captcha'] ?? ''));
    if ($captcha === '' || strlen($captcha) > 10) {
        throw new InvalidArgumentException('Please enter the CAPTCHA code.');
    }

    sscb_ensure_session();

    $payload = http_build_query([
        'board' => $board,
        'exam' => $exam,
        'year' => (string) $year,
        'result_type' => '1',
        'roll' => $roll,
        'reg' => $registrationDigits,
        'captcha' => $captcha,
        'submit' => 'View Result',
    ]);

    $response = sscb_request(SSC_BOARD_BASE . '/v2/getres', [
        'post' => $payload,
        'headers' => [
            'Content-Type: application/x-www-form-urlencoded',
            'X-Requested-With: XMLHttpRequest',
            'Accept: application/json, text/javascript, */*; q=0.01',
        ],
        'timeout' => 45,
    ]);

    $data = json_decode($response['body'], true);
    if (!is_array($data)) {
        $_SESSION['sscb_session_expires'] = 0;
        ssc_json([
            'ok' => false,
            'error' => 'The Education Board session has expired. Please reload the CAPTCHA and try again.',
        ], 502);
    }

    $status = isset($data['status']) ? (int) $data['status'] : 1;
    if ($status !== 0) {
        $message = sscb_clean_text((string) ($data['msg'] ?? 'Result not found.'));
        $captchaInvalid = stripos($message, 'captcha') !== false || stripos($message, 'security key') !== false;

        ssc_json([
            'ok' => false,
            'error' => $captchaInvalid
                ? 'The CAPTCHA code did not match. Please try the new code.'
                : $message,
            'captcha_invalid' => $captchaInvalid,
            'sscb_message' => $message,
        ]);
    }

    $res = isset($data['res']) && is_array($data['res']) ? $data['res'] : [];
    $fields = sscb_map_fields($res, $registration);
    if ($fields === []) {
        ssc_json([
            'ok' => false,
            'error' => 'The Education Board returned no usable student information.',
        ], 502);
    }

    $fields['exam_year'] = (string) $year;
    // Lock the official result server-side; PDF uses only this copy.
    $_SESSION['ssc_result'] = [
        'fields' => $fields,
        'board' => $board,
        'expires' => time() + 1800,
    ];
    ssc_json([
        'ok' => true,
        'fields' => $fields,
        'csrf_token' => csrf_token(),
        'meta' => [
            'board' => sscb_title_case((string) ($res['sscb_name'] ?? '')),
            'session' => sscb_clean_text((string) ($res['session'] ?? '')),
            'result' => sscb_clean_text((string) ($res['res_detail'] ?? '')),
            'center_area' => trim(
                sscb_title_case((string) ($res['t_name'] ?? '')) . ', ' .
                sscb_title_case((string) ($res['z_name'] ?? '')),
                ', '
            ),
        ],
    ]);
}

function sscb_choice(string $value, array $allowed, string $label): string
{
    if (!in_array($value, $allowed, true)) {
        throw new InvalidArgumentException('Please choose a valid ' . $label . '.');
    }

    return $value;
}

function sscb_clean_text(string $value): string
{
    $value = strip_tags($value);
    $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';

    return trim($value);
}

function sscb_title_case(string $value): string
{
    $value = sscb_clean_text($value);
    if ($value === '') {
        return '';
    }

    return mb_convert_case(mb_strtolower($value, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

function sscb_map_fields(array $res, string $registration): array
{
    $fields = [];

    $name = sscb_title_case((string) ($res['name'] ?? ''));
    if ($name !== '') {
        $fields['name'] = $name;
    }

    $father = sscb_title_case((string) ($res['fname'] ?? ''));
    if ($father !== '') {
        $fields['fathers_name'] = $father;
    }

    $mother = sscb_title_case((string) ($res['mname'] ?? ''));
    if ($mother !== '') {
        $fields['mothers_name'] = $mother;
    }

    $school = sscb_title_case((string) ($res['inst_name'] ?? ''));
    if ($school !== '') {
        $fields['school'] = $school;
    }

    $roll = sscb_clean_text((string) ($res['roll_no'] ?? ''));
    if ($roll !== '') {
        $fields['roll'] = $roll;
    }

    if ($registration !== '') {
        $fields['registration'] = $registration;
    }

    $group = strtoupper(sscb_clean_text((string) ($res['stud_group'] ?? '')));
    $groups = [
        'SCIENCE' => 'Science group',
        'HUMANITIES' => 'Humanities group',
        'BUSINESS STUDIES' => 'Business Studies group',
        'BUSINESS_STUDIES' => 'Business Studies group',
        'BUSINESS' => 'Business Studies group',
        'COMMERCE' => 'Business Studies group',
    ];
    if (isset($groups[$group])) {
        $fields['group'] = $groups[$group];
    }

    $gpa = '';
    if (preg_match('/GPA\s*=\s*([0-9]+(?:\.[0-9]+)?)/i', (string) ($res['res_detail'] ?? ''), $match)) {
        $gpa = $match[1];
    } elseif (isset($res['gpa']) && is_scalar($res['gpa'])) {
        $gpa = sscb_clean_text((string) $res['gpa']);
    }
    if ($gpa !== '') {
        $fields['gpa'] = $gpa;
    }

    $dob = sscb_clean_text((string) ($res['dob'] ?? ''));
    if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $dob, $match)) {
        $fields['dob'] = $match[3] . '-' . $match[2] . '-' . $match[1];
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $fields['dob'] = $dob;
    }

    return $fields;
}
