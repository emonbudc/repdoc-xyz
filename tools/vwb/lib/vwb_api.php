<?php
/**
 * VWB এক পাতার আবেদন — ব্যাকএন্ড প্রক্সি (BDRIS-পদ্ধতিতে)
 *
 * BDRIS টুলের পদ্ধতি অনুসরণ করে (src/bdris_client.php + form.php):
 *  - একটাই পরিবহন কোর: bc_curl() — শেয়ার্ড ক্লায়েন্ট, শুধু require
 *    করা হয়েছে; ওই ফাইলে কিছু বদলানো হয়নি। VWB-র হেডার/URL/
 *    টাইমআউট আলাদা করে দেওয়া হয়।
 *  - প্রতি ব্যবহারকারীর আলাদা সেশন: vwb_session কুকি (৩২ হেক্স) →
 *    sessions/jar_<token>.txt (upstream কুকি-জার) +
 *    sessions/state_<token>.json (প্রবাহের অবস্থা; NID/মোবাইল/OTP
 *    কোড এতে রাখা হয় না)।
 *  - generateOtp-র আগে OTP পাতাটা GET করে সেশন বসানো হয়
 *    (bc_bootstrap_page-এর ধাঁচে; dwavwb-তে CSRF/ক্যাপচা ছবি
 *    স্ক্র্যাপ করার কিছু নেই)।
 *  - সব upstream কলে Origin + Referer + X-Requested-With হেডার
 *    (bc_api_headers-এর ধাঁচে)।
 *  - সফল জমা tools/vwb/apps/-এ সংরক্ষণ করা হয় (BDRIS-এর
 *    cache/apps/ পদ্ধতি; রেফারেন্স VWB-YYYYMMDD-HHMMSS-NNN)।
 *  - OTP পাঠানোয় হার-সীমা: এক নম্বরে ৫ বার/ঘণ্টা (BDRIS-এর
 *    ৫-বারের সীমার ধাঁচে; স্টেট ফাইলে গোনা হয়)।
 *
 * BDRIS-এর সঙ্গে ইচ্ছাকৃত পার্থক্য:
 *  - CSRF নেই — dwavwb _csrf ব্যবহার করে না; বদলে PayStation
 *    ক্যাপচা টোকেন (recaptchaResponse) ব্রাউজার থেকে আসে।
 *  - ক্যাপচা ছবি নয় — PayStation JS উইজেট; টোকেন প্রতি অ্যাকশনে
 *    ব্রাউজারে নতুন করে মিন্ট হয় (index.php-তে grecaptcha.execute)।
 *  - OTP: BDRIS-এর GET+query নয় — dwavwb-র নেটিভ ফরম POST
 *    (generateOtp) + অজানা verify এন্ডপয়েন্ট (স্টাব)।
 *  - জমা: BDRIS-এর multipart নয় — dwavwb-র AJAX JSON POST।
 *  - সেশন PHP $_SESSION-এ নয় — vwb_session কুকিতে (guard.php-র
 *    মন্তব্য অনুযায়ী এই টুল PHP সেশনে কিছু রাখে না)।
 *
 * এন্ডপয়েন্ট (POST, JSON: {"action": "...", "data": {...}}):
 *   - generateOtp : POST https://dwavwb.gov.bd/vwb/generateOtp (form-encoded)
 *   - verifyOtp   : STUB — এন্ডপয়েন্ট এখনো জানা যায়নি (৫০১)
 *   - submitForm  : POST https://dwavwb.gov.bd/vwb/applicant/vgd/form (JSON, 70s)
 *   - print       : GET  https://dwavwb.gov.bd/vwb/ExternalUserFormPrintAfterSubmit?nid=&captchaToken=
 *   - geo / providerList / bankList / branchList / mfsConfig / validateMfsWallet
 *   - saveApp     : সফল জমা সংরক্ষণ (apps/<ref>.json + index.json)
 *
 * যাচাই করা (২০২৬-১২-০৩, লাইভ):
 *   - পেমেন্ট প্রদানকারী: GET /mobile/get-mobile-provider-list — বিকাশ
 *     (id 1, ১১ সংখ্যা), রকেট (id 2, ১২ সংখ্যা — তবে যাচাইয়ে ১১/১২
 *     দুটোই চলে), নগদ (id 30, ১১ সংখ্যা; যোগ হয়েছে ২৪-০৯-২০২৬)।
 *   - ব্যাংক: GET /bank/get-bank-list; শাখা: GET
 *     /branch/get-branch-list?bankId=&districtId=
 *   - MFS ওয়ালেট যাচাই: POST /validateMfsWallet (providerId, accountNo,
 *     nid, nid10, nid17, beneficiaryId) — ওয়ালেট NID-র সঙ্গে না মিললে
 *     জমা আটকে যায়; কনফিগ: GET /mfsValidationConfig।
 * অমীমাংসিত (লাইভ পরীক্ষা ছাড়া এগোনো যাবে না):
 *   - OTP যাচাইয়ের এন্ডপয়েন্ট: generateOtp-র ফেরত OTP পাতা
 *     (ক্যাপচার) থেকে শিখতে হবে।
 *   - PayStation ক্যাপচা: allowedHosts-এ repdoc.xyz নেই — টোকেন
 *     মিন্ট এই ডোমেইনে চলবে কি না, ডেপ্লয়ের পর পরীক্ষা করতে হবে।
 *   - dwavwb.gov.bd এই VM থেকে curl-এ 403 দেয় — FlyPanel হোস্ট
 *     গ্রহণযোগ্য কি না, ডেপ্লয়ের পর পরীক্ষা করতে হবে।
 */
declare(strict_types=1);

require_once __DIR__ . '/guard.php';

define('VWB_BASE', 'https://dwavwb.gov.bd');
define('VWB_API', VWB_BASE . '/vwb');
define('VWB_DATA_DIR', __DIR__ . '/sessions');
define('VWB_APPS_DIR', __DIR__ . '/apps');
define('VWB_OTP_CAPTURE_PATH', '/home/hatch/workspace/vwb-analysis/analysis/vwb-otp-page-capture.html');
define('VWB_UA', 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36');
define('VWB_OTP_MAX_PER_MOBILE', 5);
define('VWB_OTP_WINDOW', 3600);

// শেয়ার্ড BDRIS পরিবহন কোর — শুধু পড়া/require; ওই ফাইলে কিছু
// বদলানো হয় না। না থাকলে JSON ভুল বার্তা দেওয়া হয়, fatal নয়।
$vwbSharedClient = dirname(__DIR__, 3) . '/src/bdris_client.php';
if (is_file($vwbSharedClient)) {
    require_once $vwbSharedClient;
}

function vwb_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function vwb_prepare(): void
{
    // .htaccess গিটে রাখা যায় না — FlyPanel FTP 553 দিয়ে আটকায়,
    // তাই ডিরেক্টরি বানানোর সময় সুরক্ষা ফাইলটা রানটাইমে লেখা হয়।
    $deny = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
        . "<IfModule !mod_authz_core.c>\n<IfModule mod_access_compat.c>\n"
        . "Order allow,deny\nDeny from all\n</IfModule>\n</IfModule>\n";
    foreach ([VWB_DATA_DIR, VWB_APPS_DIR] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $ht = $dir . '/.htaccess';
        if (is_dir($dir) && !is_file($ht)) {
            @file_put_contents($ht, $deny);
        }
    }
}

function vwb_token(): string
{
    $token = (string) ($_COOKIE['vwb_session'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) {
        $token = bin2hex(random_bytes(16));
        // HTTPS-এ secure, নইলে (লোকাল/স্টেজিং HTTP) secure ছাড়া —
        // নইলে HTTP-তে কুকি বসবে না আর প্রতি কলে নতুন জার হবে।
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('vwb_session', $token, time() + 3600, '/', '', $secure, true);
    }
    return $token;
}

function vwb_jar_path(string $token): string
{
    return VWB_DATA_DIR . '/jar_' . $token . '.txt';
}

function vwb_state_path(string $token): string
{
    return VWB_DATA_DIR . '/state_' . $token . '.json';
}

function vwb_state_default(): array
{
    return [
        'otp_sent' => false,
        'otp_sent_at' => 0,
        'otp_mobile' => '',
        'otp_sends' => [],
        'capture_saved' => false,
        'verified' => false,
        'verified_at' => 0,
        'submit_at' => 0,
        'submit_ref' => '',
    ];
}

function vwb_state(string $token): array
{
    $base = vwb_state_default();
    $p = vwb_state_path($token);
    if (!is_file($p)) {
        return $base;
    }
    $j = json_decode((string) @file_get_contents($p), true);
    if (!is_array($j)) {
        return $base;
    }
    $j = array_merge($base, $j);
    if (!is_array($j['otp_sends'])) {
        $j['otp_sends'] = [];
    }
    return $j;
}

function vwb_state_save(string $token, array $state): void
{
    vwb_prepare();
    $p = vwb_state_path($token);
    $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return;
    }
    $tmp = $p . '.tmp';
    if (@file_put_contents($tmp, $json) !== false) {
        @rename($tmp, $p);
    } else {
        @file_put_contents($p, $json);
    }
    @chmod($p, 0600);
}

/**
 * BDRIS-এর bc_api_headers-এর ধাঁচে — তবে dwavwb-র জন্য: CSRF নেই,
 * বদলে Origin + Referer + XHR হেডার। Referer আলাদা করে দেওয়া হয়
 * (bc_curl-এ $o['referer'] হিসেবে) যাতে দুবার না যায়।
 */
function vwb_headers(bool $xhr): array
{
    $h = [
        'Accept: ' . ($xhr ? 'application/json, text/plain, */*' : 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'),
        'Origin: ' . VWB_BASE,
    ];
    if ($xhr) {
        $h[] = 'X-Requested-With: XMLHttpRequest';
        $h[] = 'Sec-Fetch-Dest: empty';
        $h[] = 'Sec-Fetch-Mode: cors';
        $h[] = 'Sec-Fetch-Site: same-origin';
    } else {
        $h[] = 'Sec-Fetch-Dest: document';
        $h[] = 'Sec-Fetch-Mode: navigate';
        $h[] = 'Sec-Fetch-Site: same-origin';
        $h[] = 'Sec-Fetch-User: ?1';
        $h[] = 'Upgrade-Insecure-Requests: 1';
    }
    return $h;
}

/**
 * Upstream কল — শেয়ার্ড BDRIS পরিবহন কোর (bc_curl) দিয়ে।
 * ফেরত: [status, body, effectiveUrl, redirectLocation]।
 * পরিবহন ব্যর্থ হলে বাংলায় RuntimeException।
 */
function vwb_call(string $url, string $jar, array $o = []): array
{
    if (!function_exists('bc_curl')) {
        throw new RuntimeException('সার্ভারের শেয়ার্ড ক্লায়েন্ট পাওয়া যায়নি');
    }
    $opt = [
        'jar' => $jar,
        'ua' => VWB_UA,
        'timeout' => (int) ($o['timeout'] ?? 30),
        'connect_timeout' => 20,
        'headers' => $o['headers'] ?? [],
    ];
    if (!empty($o['referer'])) {
        $opt['referer'] = $o['referer'];
    }
    if (!empty($o['follow'])) {
        $opt['follow'] = true;
    }
    if (array_key_exists('post', $o)) {
        $opt['post'] = $o['post'];
    }
    if (array_key_exists('raw', $o)) {
        $opt['raw'] = $o['raw'];
    }
    [$status, $head, $body, $final, $redirect] = bc_curl($url, $opt, 'সরকারি সার্ভারে সংযোগ ব্যর্থ: ');
    return [$status, $body, $final, $redirect];
}

/**
 * Bootstrap — OTP পাতাটা আগে GET করে সেশন কুকি বসানো হয়
 * (bc_bootstrap_page-এর ধাঁচে; dwavwb-তে CSRF/ক্যাপচা ছবি
 * স্ক্র্যাপ করার কিছু নেই)।
 */
function vwb_bootstrap(string $jar): void
{
    [$status] = vwb_call(VWB_API . '/external-user-otp', $jar, [
        'timeout' => 30,
        'referer' => VWB_BASE . '/',
        'headers' => vwb_headers(false),
    ]);
    if ($status !== 200) {
        throw new RuntimeException('সরকারি OTP পাতা খোলা যায়নি (HTTP ' . $status . ')');
    }
}

function vwb_bn_digits(string $s): string
{
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

/**
 * আবেদনকারীর নিজের মানগুলো HTML থেকে লুকানো হয় — আসল মান, বাংলা
 * সংখ্যার রূপ, আর URL-এনকোড করা রূপ — তিনটেই।
 */
function vwb_redact(string $html, array $values): string
{
    foreach ($values as $v) {
        $v = trim((string) $v);
        if ($v === '') {
            continue;
        }
        foreach ([$v, vwb_bn_digits($v), rawurlencode($v)] as $variant) {
            if ($variant !== '') {
                $html = str_replace($variant, '[REDACTED]', $html);
            }
        }
    }
    return $html;
}

/**
 * OTP পাতার ক্যাপচার সংরক্ষণ — শুধু ডেভ VM-এ (পথটা থাকলে)।
 * লাইভ হোস্টে পথটা থাকে না; তখন ব্রাউজার-ডাউনলোডই উপায়।
 */
function vwb_save_otp_capture(string $html): bool
{
    $dir = dirname(VWB_OTP_CAPTURE_PATH);
    if (!is_dir($dir) || !is_writable($dir)) {
        return false;
    }
    $tmp = VWB_OTP_CAPTURE_PATH . '.tmp';
    if (@file_put_contents($tmp, $html) === false) {
        return false;
    }
    if (!@rename($tmp, VWB_OTP_CAPTURE_PATH)) {
        @unlink($tmp);
        return false;
    }
    @chmod(VWB_OTP_CAPTURE_PATH, 0600);
    return true;
}

function vwb_otp_rate_ok(array $state, string $mobile): bool
{
    $cutoff = time() - VWB_OTP_WINDOW;
    $count = 0;
    foreach ($state['otp_sends'] as $s) {
        if (($s['mobile'] ?? '') === $mobile && (int) ($s['at'] ?? 0) >= $cutoff) {
            $count++;
        }
    }
    return $count < VWB_OTP_MAX_PER_MOBILE;
}

function vwb_apps_index(): array
{
    $p = VWB_APPS_DIR . '/index.json';
    if (!is_file($p)) {
        return [];
    }
    $j = json_decode((string) @file_get_contents($p), true);
    return is_array($j) ? $j : [];
}

function vwb_apps_write_index(array $index): void
{
    vwb_prepare();
    $p = VWB_APPS_DIR . '/index.json';
    $json = json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        return;
    }
    $tmp = $p . '.tmp';
    if (@file_put_contents($tmp, $json) !== false) {
        @rename($tmp, $p);
    } else {
        @file_put_contents($p, $json);
    }
    @chmod($p, 0600);
}

/**
 * সফল জমা সংরক্ষণ — BDRIS-এর cache/apps/ পদ্ধতি (bt_app_save-এর
 * ধাঁচে, VWB-র নিজের apps/ ডিরেক্টরিতে)। রেফারেন্স
 * VWB-YYYYMMDD-HHMMSS-NNN। ব্যর্থ হলে নীরবে এড়িয়ে যাওয়া হয় —
 * সংরক্ষণ জমা আটকাবে না।
 */
function vwb_app_save(array $details): string
{
    vwb_prepare();
    $index = vwb_apps_index();
    $today = date('Ymd');
    $n = 0;
    foreach ($index as $row) {
        if (is_array($row) && str_starts_with((string) ($row['ref'] ?? ''), 'VWB-' . $today)) {
            $n++;
        }
    }
    $ref = sprintf('VWB-%s-%03d', date('Ymd-His'), $n + 1);
    $owner = function_exists('current_user') ? current_user() : null;
    $details['ref'] = $ref;
    $details['kind'] = 'vwb';
    $details['user_id'] = $owner ? (int) ($owner['id'] ?? 0) : 0;
    $details['user_name'] = $owner ? (string) ($owner['fullname'] ?? ($owner['email'] ?? '')) : '';
    $details['saved_at'] = date('c');
    $json = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json !== false) {
        $p = VWB_APPS_DIR . '/' . $ref . '.json';
        if (@file_put_contents($p, $json) !== false) {
            @chmod($p, 0600);
        }
    }
    $index[$ref] = [
        'ref' => $ref,
        'submitted_at' => (string) ($details['submitted_at'] ?? ''),
        'name_en' => (string) ($details['name_en'] ?? ''),
        'nid' => (string) ($details['nid'] ?? ''),
        'mobile' => (string) ($details['mobile'] ?? ''),
        'application_no' => (string) ($details['application_no'] ?? ''),
    ];
    vwb_apps_write_index($index);
    return $ref;
}

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = (string) ($input['action'] ?? '');
$data = is_array($input['data'] ?? null) ? $input['data'] : [];
$token = vwb_token();
$jar = vwb_jar_path($token);
$state = vwb_state($token);

try {
    switch ($action) {
        case 'generateOtp': {
            $mobile = preg_replace('/\D/', '', (string) ($data['applicationNumber'] ?? ''));
            if ($mobile === '' || !preg_match('/^01\d{9}$/', $mobile)) {
                vwb_json(['ok' => false, 'errorMsg' => 'মোবাইল নম্বর ০১ দিয়ে ১১ সংখ্যার হতে হবে।'], 422);
            }
            if (!vwb_otp_rate_ok($state, $mobile)) {
                vwb_json(['ok' => false, 'errorMsg' => 'এই নম্বরে অনেকবার OTP পাঠানো হয়েছে — ১ ঘণ্টা পরে আবার চেষ্টা করুন।'], 429);
            }
            $captcha = trim((string) ($data['recaptchaResponse'] ?? ''));
            if ($captcha === '') {
                vwb_json(['ok' => false, 'errorMsg' => 'যাচাইকরণ সম্পন্ন হয়নি — ক্যাপচা টোকেন পাওয়া যায়নি। আবার চেষ্টা করুন।'], 422);
            }
            // Bootstrap: OTP পাতা GET করে সেশন বসানো, তারপর নেটিভ POST।
            vwb_bootstrap($jar);
            $fields = [
                'applicationType' => (string) ($data['applicationType'] ?? '1'),
                'shopNumber' => (string) ($data['shopNumber'] ?? ''),
                'applicationNumber' => $mobile,
                'applicantNameEn' => trim((string) ($data['applicantNameEn'] ?? '')),
                'applicationNid' => preg_replace('/\D/', '', (string) ($data['applicationNid'] ?? '')),
                'applicationDob' => trim((string) ($data['applicationDob'] ?? '')),
                'applicantGender' => 'female',
                'divisionIdPresent' => (string) ($data['divisionIdPresent'] ?? ''),
                'districtIdPresent' => (string) ($data['districtIdPresent'] ?? ''),
                'upazilaIdPresent' => (string) ($data['upazilaIdPresent'] ?? ''),
                'unionIdPresent' => (string) ($data['unionIdPresent'] ?? ''),
                'declarationAccepted' => '1',
                'recaptchaResponse' => $captcha,
            ];
            [$status, $body, $final] = vwb_call(VWB_API . '/generateOtp', $jar, [
                'post' => http_build_query($fields),
                'timeout' => 30,
                'follow' => true,
                'referer' => VWB_API . '/external-user-otp',
                'headers' => array_merge(vwb_headers(false), ['Content-Type: application/x-www-form-urlencoded']),
            ]);
            $state['otp_sends'][] = ['mobile' => $mobile, 'at' => time()];
            $state['otp_sends'] = array_values(array_filter(
                $state['otp_sends'],
                fn($s) => (int) ($s['at'] ?? 0) >= time() - VWB_OTP_WINDOW
            ));
            $sent = ($status >= 200 && $status < 400 && $body !== '');
            $state['otp_sent'] = $sent;
            $state['otp_sent_at'] = $sent ? time() : (int) ($state['otp_sent_at'] ?? 0);
            $state['otp_mobile'] = $mobile;
            // ফেরত পাতা থেকে আবেদনকারীর মানগুলো লুকিয়ে তারপর ফেরত/সংরক্ষণ।
            $body = vwb_redact($body, [
                $fields['applicationNid'], $fields['applicationNumber'], $fields['shopNumber'],
                $fields['applicantNameEn'], $fields['applicationDob'],
            ]);
            $captured = false;
            if ($sent) {
                $captured = vwb_save_otp_capture($body);
                $state['capture_saved'] = $captured;
            }
            vwb_state_save($token, $state);
            if (!$sent) {
                vwb_json(['ok' => false, 'http' => $status, 'body' => $body, 'errorMsg' => 'OTP পাঠানো যায়নি (HTTP ' . $status . ')। আবার চেষ্টা করুন।'], 200);
            }
            vwb_json(['ok' => true, 'http' => $status, 'body' => $body, 'captured' => $captured, 'effectiveUrl' => $final]);
        }

        case 'verifyOtp': {
            // ── STUB ──────────────────────────────────────────────
            // OTP যাচাইয়ের এন্ডপয়েন্ট এখনো জানা যায়নি — generateOtp-র
            // ফেরত OTP পাতা (ক্যাপচার) থেকে শিখে তারপর লিখতে হবে।
            // URL, মেথড বা ফিল্ডের নাম অনুমান করা যাবে না। এই স্টাব
            // কোনো upstream কল করে না।
            vwb_json([
                'ok' => false,
                'errorMsg' => 'OTP যাচাইয়ের এন্ডপয়েন্ট এখনো জানা যায়নি — প্রথমে OTP পাঠিয়ে পাতার কপি সংরক্ষণ করুন, তারপর এন্ডপয়েন্ট শিখে যাচাই চালু করা হবে।',
            ], 501);
        }

        case 'submitForm': {
            $captcha = trim((string) ($data['recaptchaResponse'] ?? ''));
            if ($captcha === '') {
                vwb_json(['ok' => false, 'isError' => true, 'errorMsg' => 'যাচাইকরণ সম্পন্ন হয়নি — ক্যাপচা টোকেন পাওয়া যায়নি। আবার চেষ্টা করুন।'], 422);
            }
            [$status, $body] = vwb_call(VWB_API . '/applicant/vgd/form', $jar, [
                'raw' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'timeout' => 70,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => array_merge(vwb_headers(true), ['Content-Type: application/json; charset=utf-8']),
            ]);
            $j = json_decode($body, true);
            if (!is_array($j)) {
                vwb_json(['ok' => false, 'isError' => true, 'errorMsg' => 'সার্ভার থেকে সঠিক উত্তর আসেনি (HTTP ' . $status . ')।'], 200);
            }
            if (($j['isError'] ?? true) === false) {
                $state['submit_at'] = time();
                vwb_state_save($token, $state);
            }
            http_response_code(200);
            echo json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        case 'print': {
            $nid = preg_replace('/\D/', '', (string) ($data['nid'] ?? ''));
            $captcha = trim((string) ($data['captchaToken'] ?? ''));
            if ($nid === '' || $captcha === '') {
                vwb_json(['ok' => false, 'errorMsg' => 'প্রিন্টের জন্য NID ও নতুন ক্যাপচা টোকেন লাগবে।'], 422);
            }
            $url = VWB_API . '/ExternalUserFormPrintAfterSubmit?nid=' . rawurlencode($nid) . '&captchaToken=' . rawurlencode($captcha);
            [$status, $body] = vwb_call($url, $jar, [
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => vwb_headers(false),
            ]);
            vwb_json(['ok' => $status === 200 && $body !== '', 'http' => $status, 'body' => $body]);
        }

        case 'geo': {
            // data: {kind: districts|upazilas|unions, parent: id}
            $kind = $data['kind'] ?? '';
            $parent = (int) ($data['parent'] ?? 0);
            $q = $kind === 'districts' ? 'divisionId' : ($kind === 'upazilas' ? 'districtId' : 'upazilaId');
            [$status, $body] = vwb_call(VWB_API . "/public-geo/{$kind}?{$q}={$parent}", $jar, [
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => vwb_headers(true),
            ]);
            http_response_code(200);
            echo $body !== '' ? $body : '[]';
            exit;
        }

        case 'providerList': {
            // মোবাইল ব্যাংকিং প্রদানকারী — লাইভ যাচাই ২০২৬-১২-০৩
            [$status, $body] = vwb_call(VWB_API . '/mobile/get-mobile-provider-list', $jar, [
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => vwb_headers(true),
            ]);
            http_response_code(200);
            echo $body !== '' ? $body : '[]';
            exit;
        }

        case 'bankList': {
            [$status, $body] = vwb_call(VWB_API . '/bank/get-bank-list', $jar, [
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => vwb_headers(true),
            ]);
            http_response_code(200);
            echo $body !== '' ? $body : '[]';
            exit;
        }

        case 'branchList': {
            // data: {bankId, districtId}
            $bankId = (int) ($data['bankId'] ?? 0);
            $distId = (int) ($data['districtId'] ?? 0);
            [$status, $body] = vwb_call(VWB_API . "/branch/get-branch-list?bankId={$bankId}&districtId={$distId}", $jar, [
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => vwb_headers(true),
            ]);
            http_response_code(200);
            echo $body !== '' ? $body : '[]';
            exit;
        }

        case 'mfsConfig': {
            [$status, $body] = vwb_call(VWB_API . '/mfsValidationConfig', $jar, [
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => vwb_headers(true),
            ]);
            http_response_code(200);
            echo $body !== '' ? $body : '{}';
            exit;
        }

        case 'validateMfsWallet': {
            // data: providerId, accountNo, nid, nid10, nid17, beneficiaryId
            // (ফরম ডেটা হিসেবে পাঠানো হয় — আসল NID/নম্বর ছাড়া পরীক্ষা করা যাবে না)
            [$status, $body] = vwb_call(VWB_API . '/validateMfsWallet', $jar, [
                'post' => http_build_query($data),
                'timeout' => 30,
                'referer' => VWB_API . '/applicant/vgd/form',
                'headers' => array_merge(vwb_headers(true), ['Content-Type: application/x-www-form-urlencoded']),
            ]);
            http_response_code(200);
            echo $body !== '' ? $body : json_encode(['valid' => false, 'message' => 'Empty response']);
            exit;
        }

        case 'saveApp': {
            // সফল জমার সংরক্ষণ — ফরম পাতা submitForm সফল হলে ডাকে।
            $ref = vwb_app_save($data);
            $state['submit_ref'] = $ref;
            vwb_state_save($token, $state);
            vwb_json(['ok' => true, 'ref' => $ref]);
        }

        default:
            vwb_json(['ok' => false, 'isError' => true, 'errorMsg' => 'Unknown action'], 400);
    }
} catch (RuntimeException $e) {
    vwb_json(['ok' => false, 'isError' => true, 'errorMsg' => $e->getMessage()], 200);
}
