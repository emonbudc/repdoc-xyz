<?php
if (is_file(__DIR__ . '/guard.php')) {
    require __DIR__ . '/guard.php';
}
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $dpHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('bdrisdeath');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $dpHttps,
    ]);
    @session_start();
}

const DP_BASE = 'https://bdris.gov.bd';
const DP_HOME = 'https://bdris.gov.bd/';
const DP_DEATH = 'https://bdris.gov.bd/dr/application';
const DP_SEARCH = 'https://bdris.gov.bd/api/br/search-by-ubrn-and-dob';
const DP_VALIDATE = 'https://bdris.gov.bd/api/dr/application/is-valid-app';
const DP_UPLOAD = 'https://bdris.gov.bd/admin/doc/upload';
const DP_OTP_SEND = 'https://bdris.gov.bd/api/otp/sent';
const DP_OTP_VERIFY = 'https://bdris.gov.bd/api/otp/verify';
const DP_SUBMIT = 'https://bdris.gov.bd/dr/application';

$dpUA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36';
$dpUADesktop = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

$dpCauses = [
    '800256' => 'ক্রনিক লিভার রোগ',
    '979673' => 'উচ্চ জায়গা হতে পড়ে গিয়ে মৃত্যু',
    '1432490' => 'বার্ধক্য ও শ্বাসজনিত',
    '1432492' => 'সেপটিক শক',
    '1432493' => 'কার্ডিওজেনিক শক',
    '1432494' => 'ব্রট ডেড',
    '1432495' => 'আনএটেনডেন্ট ডেথ',
    '1432496' => 'এ্যাসপিরেশন নিউমোনিয়া',
    '1432497' => 'সড়ক দুর্ঘটনা জনিত কারণ',
    '1432498' => 'এআরডিএস',
    '1432499' => 'এমআই',
    '1432500' => 'সেপটিসেমিয়া',
    '1432501' => 'সিওপিডি',
    '1432502' => 'ডায়াবেটিস',
    '1432503' => 'উচ্চ রক্তচাপ',
    '1432504' => 'হৃদক্রিয়া বন্ধ হয়ে',
    '1432505' => 'আত্মহত্যা',
    '1432506' => 'সিকেডি - কিডনি জনিত রোগ',
    '1432507' => 'হেমারেজিক ডেঙ্গু',
    '1432509' => 'পানিতে ডুবে',
    '1432510' => 'ইলেক্ট্রোলাইট ইমব্যালেন্স',
    '1432511' => 'হত্যা',
    '1432592' => 'কোভিড ১৯',
    '1432642' => 'প্রাকৃতিক দুর্যোগ',
    '1432643' => 'সর্পদংশন',
    '1432692' => 'মোডসের সাথে অ্যাকিউট স্টেমি, ট্রান্সমিনিটিস, এআরডিএস, এমএইচডি, ডিএম, এইচএন, এসএসআরডি',
    '1432693' => 'আগুনে পুড়ে মৃত্যু',
    '1432742' => 'শারীরিক অসুস্থতা',
    '1432792' => 'বৈদ্যুতিক শক',
    '1432842' => 'মাতৃমৃত্যু',
    '1432892' => 'পোস্ট সিএবিজি কার্ডিয়াক আরএসটি',
    '1432942' => 'উদরাময়',
    '1432992' => 'স্বাভাবিক অবস্থায় মৃত্যুবরণ',
    '1433042' => 'ক্যান্সারে আক্রান্ত হয়ে মৃত্যুবরণ',
    '1433142' => 'ট্রেন দুর্ঘটনা',
    '1433143' => 'প্যারালাইসিস',
    '1433242' => 'স্ট্রোক',
    '1433292' => 'ফুসফুসের সংক্রমণ',
    '1433342' => 'বাঘের আক্রমণ',
    '1433392' => 'নিউমোনিয়া',
    '1433442' => 'সেপটিক শক',
    '1433492' => 'জলাতঙ্ক',
    '1433493' => 'জলাতঙ্ক',
    '1433542' => 'বজ্রপাতে মৃত্যু',
    '1433543' => 'ফাঁসির মাধ্যমে আইনগত মৃত্যুদণ্ড কার্যকরজনিত মৃত্যু',
    '1433592' => 'ইনফেক্টিভ এন্ডোকার্ডাইটিস উইথ সেপটিক শক',
    '1433593' => 'ইনফেক্টিভ এন্ডোকার্ডাইটিস উইথ সেপটিক শক',
    '1433594' => 'দুর্ঘটনায় মৃত্যু',
];

$dpRelations = [
    'OTHERS' => 'অন্যান্য',
    'SON' => 'পুত্র',
    'DAUGHTER' => 'কন্যা',
    'HUSBANDORWIFE' => 'স্বামী/স্ত্রী',
    'FATHER' => 'পিতা',
    'MOTHER' => 'মাতা',
];

$dpWards = [
    '30471' => 'ওয়ার্ড ১',
    '30472' => 'ওয়ার্ড ২',
    '30473' => 'ওয়ার্ড ৩',
    '30474' => 'ওয়ার্ড ৪',
    '30475' => 'ওয়ার্ড ৫',
    '30476' => 'ওয়ার্ড ৬',
    '30477' => 'ওয়ার্ড ৭',
    '30478' => 'ওয়ার্ড ৮',
    '30479' => 'ওয়ার্ড ৯',
];

$dpVoterAreas = [
    '101866' => ['bn' => 'বাগবাড়ী', 'en' => 'Bagbari', 'ward' => 1],
    '101867' => ['bn' => 'কুশারঘোপ', 'en' => 'Kusharghop', 'ward' => 1],
    '101868' => ['bn' => 'চক সৈয়দপুর', 'en' => 'Chak Sayedpur', 'ward' => 1],
    '101869' => ['bn' => 'জনার্দনপুর', 'en' => 'Jonardanpur', 'ward' => 1],
    '101871' => ['bn' => 'মোকন্দপুর', 'en' => 'Mokondopur', 'ward' => 1],
    '101872' => ['bn' => 'রাখালগাছী', 'en' => 'Rakhalgachi', 'ward' => 1],
    '101873' => ['bn' => 'গবারপাড়া', 'en' => 'Gobarpara', 'ward' => 3],
    '101874' => ['bn' => 'ছোট বালুয়া', 'en' => 'Choto Balua', 'ward' => 3],
    '101875' => ['bn' => 'দীঘিরপাড়া', 'en' => 'Dighirpara', 'ward' => 2],
    '101893' => ['bn' => 'দাউদপুর', 'en' => 'Daudpur', 'ward' => 2],
    '101894' => ['bn' => 'আগাবরগাছা', 'en' => 'Agaborgacha', 'ward' => 2],
    '101895' => ['bn' => 'কর্ণীপাড়া', 'en' => 'Kornipara', 'ward' => 2],
    '101870' => ['bn' => 'পুরকায়েত', 'en' => 'Purkayet', 'ward' => 2],
    '101877' => ['bn' => 'উত্তর আটকরিয়া', 'en' => 'Uttor Atkoria', 'ward' => 4],
    '101878' => ['bn' => 'ঝিনারপাড়া', 'en' => 'Jhinarpara', 'ward' => 4],
    '101879' => ['bn' => 'দক্ষিণ আটকরিয়া', 'en' => 'Dokkhin Atkoria', 'ward' => 5],
    '101880' => ['bn' => 'বামুনিয়া', 'en' => 'Bamunia', 'ward' => 5],
    '101881' => ['bn' => 'উত্তর দিঘলকান্দি', 'en' => 'Uttor Digholkandi', 'ward' => 6],
    '101882' => ['bn' => 'বালুয়াপাড়া', 'en' => 'Baluapara', 'ward' => 6],
    '101883' => ['bn' => 'হাড়িয়াকান্দি', 'en' => 'Hariakandi', 'ward' => 6],
    '101884' => ['bn' => 'পাতিলাকুড়া', 'en' => 'Patilakura', 'ward' => 7],
    '101885' => ['bn' => 'রশিদপুর', 'en' => 'Roshidpur', 'ward' => 7],
    '101886' => ['bn' => 'রশিনাবাড়ী', 'en' => 'Roshinabari', 'ward' => 7],
    '101887' => ['bn' => 'ধর্মকুল', 'en' => 'Dhormokul', 'ward' => 8],
    '101888' => ['bn' => 'পুগলিয়া', 'en' => 'Puglia', 'ward' => 8],
    '101889' => ['bn' => 'মহিষাবাড়ী', 'en' => 'Mohishabari', 'ward' => 8],
    '101890' => ['bn' => 'নগরপাড়া', 'en' => 'Nogorpara', 'ward' => 9],
    '101891' => ['bn' => 'বড় বালুয়া', 'en' => 'Boro Balua', 'ward' => 9],
    '101892' => ['bn' => 'সমজাতাইড়', 'en' => 'Somjatair', 'ward' => 9],
];

$dpWardNos = [
    '30471' => 1, '30472' => 2, '30473' => 3, '30474' => 4, '30475' => 5,
    '30476' => 6, '30477' => 7, '30478' => 8, '30479' => 9,
];

$dpAttachmentTypes = [
    '40' => 'চিকিৎসকের প্রত্যয়নপত্র',
    '41' => 'ট্যাক্স / ঠিকানার প্রমাণ',
    '44' => 'ইস্যু সম্পর্কিত ফাইল',
    '16' => 'জাতীয় পরিচয়পত্র',
    '46' => 'নিবন্ধকের প্রত্যয়নপত্র',
];

$dpDefaults = [
    'brn' => '',
    'dob' => '',
    'dod' => '',
    'cause' => '',
    'spouseBrn' => '',
    'spouseNameBn' => '',
    'spouseNameEn' => '',
    'deathWard' => '30479',
    'deathVillage' => '101891',
    'deathVillageBn' => 'বড় বালুয়া',
    'deathVillageEn' => 'Boro Balua',
    'deathHouse' => 'বালুয়া বাজার',
    'deathHouseEn' => 'Balua Bazar',
    'sameResidence' => true,
    'resVillage' => '101891',
    'resVillageBn' => 'বড় বালুয়া',
    'resVillageEn' => 'Boro Balua',
    'resHouse' => 'বালুয়া বাজার',
    'resHouseEn' => 'Balua Bazar',
    'relation' => 'OTHERS',
    'applicantBrn' => '20041019510113908',
    'applicantDob' => '18/01/2004',
    'applicantName' => 'MD ABDULLAH AL EMON',
    'phone' => '',
    'email' => '',
    'declaration' => false,
];

function dp_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dp_json(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function dp_mask_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if (strlen($digits) >= 4) {
        return str_repeat('*', max(0, strlen($digits) - 4)) . substr($digits, -4);
    }
    return $phone;
}

function dp_attachments_html(array $attachments): string
{
    if (!$attachments) {
        return '';
    }
    $html = '<div class="file-list">';
    foreach ($attachments as $i => $a) {
        $html .= '<div class="file-item"><div><strong>' . dp_h($a['name'] ?? 'সংযুক্তি') . '</strong><br><small>' . dp_h($a['original'] ?? '') . '</small></div>'
            . '<button type="submit" name="dp_action" value="remove_' . (int)$i . '" class="btn btn-danger" style="padding:5px 9px;font-size:11px">সরান</button></div>';
    }
    return $html . '</div>';
}

function dp_digits(string $v): string
{
    return strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
}

function dp_num($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function dp_date(string $v): string
{
    $v = trim(dp_digits($v));
    if (!preg_match('~^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$~', $v, $m)) {
        return '';
    }
    if (!checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        return '';
    }
    return sprintf('%02d/%02d/%04d', $m[1], $m[2], $m[3]);
}

function dp_post(string $k, string $d = ''): string
{
    $v = $_POST[$k] ?? $d;
    return is_scalar($v) ? trim((string)$v) : $d;
}

function dp_phone_key(string $raw): string
{
    $d = preg_replace('/\D+/', '', dp_digits($raw)) ?? '';
    if (strlen($d) === 13 && str_starts_with($d, '880')) {
        $d = '0' . substr($d, 3);
    }
    return $d;
}

function dp_phone(string $raw): string
{
    $v = dp_digits(trim($raw));
    $d = dp_phone_key($v);
    if (strlen($d) !== 11 || $d[0] !== '0') {
        return '';
    }
    return $v;
}

function dp_dir(string $sub = ''): string
{
    $d = FF_CACHE . 'death/' . ($sub !== '' ? $sub . '/' : '');
    if (!is_dir($d)) {
        @mkdir($d, 0775, true);
    }
    return $d;
}

function dp_sid(): string
{
    $sid = (string)($_SESSION['dp_sid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
        $sid = bin2hex(random_bytes(16));
        $_SESSION['dp_sid'] = $sid;
    }
    return $sid;
}

function dp_state_file(string $sid): string
{
    return dp_dir('state') . $sid . '.json';
}

function dp_jar_file(string $sid): string
{
    return dp_dir('state') . $sid . '.jar';
}

function dp_state_default(): array
{
    return [
        'csrf' => '',
        'captcha' => '',
        'captcha_ans' => '',
        'fetched_at' => 0,
        'search' => ['ubrn' => '', 'dob' => '', 'rows' => []],
        'attachments' => [],
        'otp_sent' => false,
        'otp_phone' => '',
        'otp_email' => '',
        'verified' => false,
        'form' => [],
        'result' => null,
        'completed' => false,
    ];
}

function dp_state_load(string $sid): array
{
    $file = dp_state_file($sid);
    $st = [];
    if (is_file($file)) {
        $st = json_decode((string)@file_get_contents($file), true);
        if (!is_array($st)) {
            $st = [];
        }
    }
    return array_replace_recursive(dp_state_default(), $st);
}

function dp_state_save(string $sid, array $st): void
{
    $file = dp_state_file($sid);
    $json = json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return;
    }
    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $json) !== false) {
        @rename($tmp, $file);
    } else {
        @file_put_contents($file, $json);
    }
    @chmod($file, 0600);
}

function dp_state_reset(string $sid): void
{
    @unlink(dp_state_file($sid));
    @unlink(dp_jar_file($sid));
}

function dp_flash(string $type, string $message): void
{
    $_SESSION['dp_flash'] = ['type' => $type, 'message' => $message];
}

function dp_redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

function dp_http(string $url, array $o = []): array
{
    global $dpUA, $dpUADesktop;
    $jar = (string)($o['jar'] ?? '');
    $headers = $o['headers'] ?? [];
    $ua = (string)($o['ua'] ?? $dpUA);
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
        CURLOPT_TIMEOUT => 90,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_ENCODING => '',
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
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('BDRIS সংযোগ ব্যর্থ: ' . $err);
    }
    return [$status, substr($raw, 0, $hsize), substr($raw, $hsize), $final];
}

function dp_api_headers(string $csrf): array
{
    return [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'X-Requested-With: XMLHttpRequest',
        'X-CSRF-TOKEN: ' . $csrf,
        'Origin: https://bdris.gov.bd',
        'Referer: https://bdris.gov.bd/dr/application',
        'Sec-Fetch-Dest: empty',
        'Sec-Fetch-Mode: cors',
        'Sec-Fetch-Site: same-origin',
    ];
}

function dp_bootstrap(string $sid, bool $force = false): array
{
    global $dpUADesktop;
    $st = dp_state_load($sid);
    if (!$force && $st['csrf'] !== '' && $st['captcha'] !== '') {
        return $st;
    }
    $jar = dp_jar_file($sid);
    dp_http(DP_HOME, ['jar' => $jar, 'headers' => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']]);
    [$s, $h, $b, $u] = dp_http(DP_DEATH, [
        'jar' => $jar,
        'referer' => DP_HOME,
        'headers' => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
    ]);
    if ($s !== 200 || stripos($b, 'Please type on browser') !== false) {
        dp_http(DP_HOME, ['jar' => $jar, 'ua' => $dpUADesktop, 'headers' => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8']]);
        [$s, $h, $b, $u] = dp_http(DP_DEATH, [
            'jar' => $jar,
            'referer' => DP_HOME,
            'ua' => $dpUADesktop,
            'headers' => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'],
        ]);
    }
    if ($s !== 200) {
        throw new RuntimeException('BDRIS পেজ লোড হয়নি (HTTP ' . $s . ')');
    }
    if (stripos($b, 'Please type on browser') !== false) {
        throw new RuntimeException('BDRIS নিরাপত্তা ফিল্টার অনুরোধটি আটকে দিয়েছে। আবার চেষ্টা করুন।');
    }
    if (!preg_match('~<input type="hidden" name="_csrf" value="([^"]+)"~i', $b, $m)) {
        throw new RuntimeException('BDRIS পেজে CSRF টোকেন পাওয়া যায়নি');
    }
    if (!preg_match('~<img id="captcha" src="data:image/png;base64,([^"]+)"~i', $b, $cm)) {
        throw new RuntimeException('BDRIS ক্যাপচা পাওয়া যায়নি');
    }
    $st['csrf'] = $m[1];
    $st['captcha'] = $cm[1];
    $st['fetched_at'] = time();
    if ($force) {
        $st['captcha_ans'] = '';
    }
    dp_state_save($sid, $st);
    return $st;
}

function dp_search_api(string $sid, string $brn, string $dob, string $cap): array
{
    $st = dp_bootstrap($sid);
    $body = http_build_query([
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'officeAddressType' => 'BANGLADESH',
        'ubrn' => $brn,
        'personBirthDate' => $dob,
        'captchaAns' => $cap,
    ]);
    [$s, $h, $b, $u] = dp_http(DP_SEARCH, [
        'jar' => dp_jar_file($sid),
        'post' => $body,
        'referer' => DP_DEATH,
        'headers' => array_merge(dp_api_headers($st['csrf']), [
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

function dp_upload_file(string $sid, array $file, string $type): array
{
    $st = dp_bootstrap($sid);
    if (empty($st['search']['ubrn'])) {
        throw new RuntimeException('আগে মৃত ব্যক্তির জন্ম তথ্য সার্চ করুন');
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('ফাইল নির্বাচন করুন');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('প্রতিটি ফাইলের সর্বোচ্চ সাইজ ২ মেগাবাইট');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file((string)$file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('শুধুমাত্র JPG, PNG বা GIF ছবি আপলোড করা যাবে');
    }
    $post = [
        '_csrf' => $st['csrf'],
        'attachmentType' => $type,
        'attachmentSubType' => '-1',
        'files' => new CURLFile((string)$file['tmp_name'], $mime, (string)$file['name']),
    ];
    [$s, $h, $b, $u] = dp_http(DP_UPLOAD, [
        'jar' => dp_jar_file($sid),
        'post' => $post,
        'referer' => DP_DEATH,
        'headers' => array_merge(dp_api_headers($st['csrf']), [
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
            $st['csrf'] = (string)$q['_csrf'];
        }
    }
    $st['attachments'][] = [
        'id' => (string)$f['id'],
        'name' => (string)($f['attachmentType'] ?? 'সংযুক্তি'),
        'typeId' => (string)($f['attachmentTypeId'] ?? $type),
        'original' => (string)$file['name'],
        'added_at' => time(),
    ];
    dp_state_save($sid, $st);
    return $st;
}

function dp_build_fields(array $st, array $f, string $otp = ''): array
{
    $ward = (string)($f['deathWard'] ?? '30471');
    $same = !empty($f['sameResidence']);
    $deathPlaceBn = trim(implode(' ', array_filter([
        (string)($f['deathHouse'] ?? ''),
        (string)($f['deathVillageBn'] ?? ''),
        'বালুয়াহাট',
    ], static fn($v) => trim((string)$v) !== '')));
    $deathPlaceEn = trim(implode(' ', array_filter([
        (string)($f['deathHouseEn'] ?? ''),
        (string)($f['deathVillageEn'] ?? ''),
        'Baluahat',
    ], static fn($v) => trim((string)$v) !== '')));
    $resVillageBn = $same ? (string)($f['deathVillageBn'] ?? '') : (string)($f['resVillageBn'] ?? '');
    $resVillageEn = $same ? (string)($f['deathVillageEn'] ?? '') : (string)($f['resVillageEn'] ?? '');
    $resHouseBn = $same ? (string)($f['deathHouse'] ?? '') : (string)($f['resHouse'] ?? '');
    $resHouseEn = $same ? (string)($f['deathHouseEn'] ?? '') : (string)($f['resHouseEn'] ?? '');
    $residenceBn = trim(implode(' ', array_filter([
        $resHouseBn,
        $resVillageBn,
        'বালুয়াহাট',
    ], static fn($v) => trim((string)$v) !== '')));
    $residenceEn = trim(implode(' ', array_filter([
        $resHouseEn,
        $resVillageEn,
        'Baluahat',
    ], static fn($v) => trim((string)$v) !== '')));

    $fields = [
        '_csrf' => (string)$st['csrf'],
        'brSearchAliveBrnCorr' => (string)($f['brn'] ?? ''),
        'birthRegisterId' => '',
        'brSearchDob' => (string)($f['dob'] ?? ''),
        'captchaAns' => (string)($st['captcha_ans'] ?? ''),
        'personDeathDate' => (string)($f['dod'] ?? ''),
        'causeOfDeath' => (string)($f['cause'] ?? ''),
        'spouseBrn' => (string)($f['spouseBrn'] ?? ''),
        'spouseNid' => '',
        'spouseName' => (string)($f['spouseNameBn'] ?? ''),
        'spouseNameEn' => (string)($f['spouseNameEn'] ?? ''),
        'deathPlaceCountry' => '1',
        'deathPlaceDiv' => '6',
        'deathPlaceDist' => '52',
        'deathPlaceCityCorpCantOrUpazila' => '121',
        'deathPlacePaurasavaOrUnion' => '1356',
        'deathPlaceWardInPaurasavaOrUnion' => $ward,
        'deathPlaceWardInCityCorp' => '-1',
        'deathPlaceArea' => '-1',
        'deathPlacePostOfc' => 'বালুয়াহাট',
        'deathPlacePostOfcEn' => 'Baluahat',
        'deathPlacePostCode' => '5826',
        'deathPlaceVilAreaTownBn' => (string)($f['deathVillageBn'] ?? ''),
        'deathPlaceVilAreaTownEn' => (string)($f['deathVillageEn'] ?? ''),
        'deathPlaceHouseRoadBn' => (string)($f['deathHouse'] ?? ''),
        'deathPlaceHouseRoadEn' => (string)($f['deathHouseEn'] ?? ''),
        'deathPlaceLocationId' => '1356',
        'deathPlaceEn' => $deathPlaceEn,
        'deathPlaceBn' => $deathPlaceBn,
        'deathResidenceCountry' => '1',
        'deathResidenceDiv' => '6',
        'deathResidenceDist' => '52',
        'deathResidenceCityCorpCantOrUpazila' => '121',
        'deathResidencePaurasavaOrUnion' => '1356',
        'deathResidenceWardInPaurasavaOrUnion' => $ward,
        'deathResidenceWardInCityCorp' => '-1',
        'deathResidenceArea' => '-1',
        'deathResidencePostOfc' => 'বালুয়াহাট',
        'deathResidencePostOfcEn' => 'Baluahat',
        'deathResidencePostCode' => '5826',
        'deathResidenceVilAreaTownBn' => $resVillageBn,
        'deathResidenceVilAreaTownEn' => $resVillageEn,
        'deathResidenceHouseRoadBn' => $resHouseBn,
        'deathResidenceHouseRoadEn' => $resHouseEn,
        'deathResidenceLocationId' => '1356',
        'deathResidenceEn' => $residenceEn,
        'deathResidenceBn' => $residenceBn,
        'declaration' => 'on',
        'redirect' => 'https://blueimp.github.io/jQuery-File-Upload/',
        'relationWithApplicant' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)($f['applicantName'] ?? ''),
        'email' => (string)($f['email'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'otp' => $otp,
    ];
    if ($same) {
        $fields['copyDeathPlaceToDeathResidence'] = 'yes';
    }
    $ids = [];
    foreach (($st['attachments'] ?? []) as $a) {
        if (!empty($a['id'])) {
            $ids[] = (string)$a['id'];
        }
    }
    $fields['attachments'] = $ids;
    if (($f['relation'] ?? '') === 'SELF') {
        $fields['applicantBrn'] = (string)($f['brn'] ?? '');
        $fields['applicantDob'] = (string)($f['dob'] ?? '');
    } else {
        $fields['applicantBrn'] = (string)($f['applicantBrn'] ?? '');
        $fields['applicantDob'] = (string)($f['applicantDob'] ?? '');
    }
    return $fields;
}

function dp_validate_live(string $sid, array $st, array $f): array
{
    $fields = dp_build_fields($st, $f);
    [$s, $h, $b, $u] = dp_http(DP_VALIDATE, [
        'jar' => dp_jar_file($sid),
        'post' => $fields,
        'referer' => DP_DEATH,
        'headers' => array_merge(dp_api_headers((string)$st['csrf']), [
            'Accept: */*',
        ]),
    ]);
    $j = json_decode($b, true);
    if ($s === 200 && is_array($j) && ($j['success'] ?? false) === true) {
        return $j;
    }
    $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
    throw new RuntimeException($msg !== '' ? $msg : 'আবেদনটি বিআরআইএস যাচাইয়ে উত্তীর্ণ হয়নি');
}

function dp_otp_send_live(string $sid, array $st, array $f): array
{
    $q = http_build_query([
        'appType' => 'DEATH_REGISTRATION_APPLICATION',
        'phone' => (string)($f['phone'] ?? ''),
        'email' => (string)($f['email'] ?? ''),
        'officeId' => '0',
        'personUbrn' => (string)($f['brn'] ?? ''),
        'relation' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)($f['applicantName'] ?? ''),
        'applicantBrn' => (string)(($f['relation'] ?? '') === 'SELF' ? ($f['brn'] ?? '') : ($f['applicantBrn'] ?? '')),
        'applicantDob' => (string)(($f['relation'] ?? '') === 'SELF' ? ($f['dob'] ?? '') : ($f['applicantDob'] ?? '')),
        'officeAddressType' => '',
    ]);
    [$s, $h, $b, $u] = dp_http(DP_OTP_SEND . '?' . $q, [
        'jar' => dp_jar_file($sid),
        'post' => '',
        'referer' => DP_DEATH,
        'headers' => dp_api_headers((string)$st['csrf']),
    ]);
    $j = json_decode($b, true);
    if (!is_array($j) || $s !== 200 || empty($j['success'])) {
        $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
        throw new RuntimeException($msg !== '' ? $msg : 'OTP পাঠানো যায়নি');
    }
    $st['otp_sent'] = true;
    $st['otp_phone'] = (string)($f['phone'] ?? '');
    $st['otp_email'] = (string)($f['email'] ?? '');
    $st['form'] = dp_form_state($f);
    dp_state_save($sid, $st);
    return $j;
}

function dp_otp_verify_live(string $sid, array $st, array $f, string $otp): array
{
    $q = http_build_query([
        'otp' => $otp,
        'appType' => 'DEATH_REGISTRATION_APPLICATION',
        'personUbrn' => (string)($f['brn'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'geoLocationId' => '0',
        'email' => (string)($f['email'] ?? ''),
        'officeId' => '0',
        'relation' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)($f['applicantName'] ?? ''),
        'applicantBrn' => (string)(($f['relation'] ?? '') === 'SELF' ? ($f['brn'] ?? '') : ($f['applicantBrn'] ?? '')),
        'applicantDob' => (string)(($f['relation'] ?? '') === 'SELF' ? ($f['dob'] ?? '') : ($f['applicantDob'] ?? '')),
        'officeAddressType' => '',
    ]);
    [$s, $h, $b, $u] = dp_http(DP_OTP_VERIFY . '?' . $q, [
        'jar' => dp_jar_file($sid),
        'post' => '',
        'referer' => DP_DEATH,
        'headers' => dp_api_headers((string)$st['csrf']),
    ]);
    $j = json_decode($b, true);
    if (!is_array($j) || empty($j['isVerified'])) {
        $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
        throw new RuntimeException($msg !== '' ? $msg : 'OTP মেলেনি বা মেয়াদোত্তীর্ণ হয়েছে');
    }
    $st['verified'] = true;
    $st['form'] = dp_form_state($f);
    dp_state_save($sid, $st);
    return $j;
}

function dp_multipart(array $fields): array
{
    $boundary = '----BDRIS' . bin2hex(random_bytes(12));
    $eol = "\r\n";
    $body = '';
    foreach ($fields as $name => $value) {
        if (is_array($value)) {
            foreach ($value as $v) {
                $body .= '--' . $boundary . $eol;
                $body .= 'Content-Disposition: form-data; name="' . str_replace(['"', "\r", "\n"], ['%22', '', ''], (string)$name) . '"' . $eol . $eol;
                $body .= (string)$v . $eol;
            }
        } else {
            $body .= '--' . $boundary . $eol;
            $body .= 'Content-Disposition: form-data; name="' . str_replace(['"', "\r", "\n"], ['%22', '', ''], (string)$name) . '"' . $eol . $eol;
            $body .= (string)$value . $eol;
        }
    }
    $body .= '--' . $boundary . '--' . $eol;
    return [$body, 'multipart/form-data; boundary=' . $boundary];
}

function dp_extract_application_no(string $html): string
{
    $patterns = [
        '~আপনার\s*আবেদন\s*পত্রের\s*নম্বর\s*:\s*(?:<[^>]*>\s*)*([0-9]{6,})~u',
        '~আবেদন\s*পত্রের\s*নম্বর\s*:\s*(?:<[^>]*>\s*)*([0-9]{6,})~u',
        '~আবেদন\s*(?:নম্বর|নং|আইডি)[^0-9]{0,80}([0-9]{6,})~u',
        '~Application\s*(?:No|Number|ID)[^0-9]{0,80}([0-9]{6,})~i',
        '~\b(DR[0-9]{6,})\b~i',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $html, $m)) {
            return trim($m[1]);
        }
    }
    return '';
}

function dp_extract_deadline(string $html): string
{
    if (preg_match('~([0-9]{2}/[0-9]{2}/[0-9]{4})[^0-9]{0,160}তারিখের\s*মধ্যে~u', $html, $m)) {
        return $m[1];
    }
    return '';
}

function dp_extract_errors(string $html): array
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

function dp_submit_live(string $sid, array $st, array $f, string $otp): array
{
    $fields = dp_build_fields($st, $f, $otp);
    [$body, $ctype] = dp_multipart($fields);
    [$s, $h, $b, $final] = dp_http(DP_SUBMIT, [
        'jar' => dp_jar_file($sid),
        'raw' => $body,
        'follow' => true,
        'referer' => DP_DEATH,
        'headers' => array_merge([
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Content-Type: ' . $ctype,
            'Origin: https://bdris.gov.bd',
            'X-CSRF-TOKEN: ' . (string)$st['csrf'],
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: same-origin',
        ]),
    ]);
    $debug = dp_dir('debug') . 'submit_' . $sid . '_' . date('Ymd-His') . '.html';
    @file_put_contents($debug, $b);
    if ($s >= 500) {
        return [false, 'BDRIS সার্ভার ত্রুটি (HTTP ' . $s . ')', '', $final, $b];
    }
    $appNo = dp_extract_application_no($b);
    $isForm = str_contains($b, 'death_application_form');
    $successWords = (stripos($b, 'সফলভাবে') !== false) || (stripos($b, 'সফল ভাবে') !== false) || (stripos($b, 'successfully') !== false) || (stripos($b, 'দাখিল হয়েছে') !== false);
    $failureWords = (stripos($b, 'সফল হয়নি') !== false) || (stripos($b, 'not successful') !== false) || (stripos($b, 'ব্যর্থ') !== false) || (stripos($b, 'দাখিল হয়নি') !== false);
    $finalLooksDone = (bool)preg_match('~/(?:success|acknowledg|done|preview)(?:[/?#]|$)~i', $final);
    if ($appNo !== '' || $finalLooksDone || ($successWords && !$failureWords && !$isForm)) {
        return [true, 'আবেদন সফলভাবে জমা হয়েছে', $appNo, $final, $b];
    }
    if ($s === 302 && $final === DP_DEATH) {
        $errors = dp_extract_errors($b);
        return [false, $errors ? implode(' | ', $errors) : 'বিআরআইএস আবেদনটি গ্রহণ করেনি', '', $final, $b];
    }
    $errors = dp_extract_errors($b);
    if ($errors) {
        return [false, implode(' | ', $errors), '', $final, $b];
    }
    if ($isForm) {
        return [false, 'আবেদন জমা হয়নি; ফর্মটি আবার দেখা যাচ্ছে', '', $final, $b];
    }
    return [false, 'আবেদনের ফলাফল নিশ্চিত করা যায়নি (HTTP ' . $s . ')', '', $final, $b];
}

function dp_apps_dir(): string
{
    $dir = FF_CACHE . 'apps/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function dp_save(array $details): bool
{
    $dir = dp_apps_dir();
    $ref = (string)($details['application'] ?? '');
    if ($ref === '' || !is_dir($dir) || !is_writable($dir)) {
        return false;
    }
    $owner = bt_app_owner();
    $details['user_id'] = $owner['user_id'];
    $details['user_name'] = $owner['user_name'];
    $payload = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($payload === false) {
        return false;
    }
    $file = $dir . $ref . '.json';
    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $payload) !== false) {
        @rename($tmp, $file);
    } else {
        @file_put_contents($file, $payload);
    }
    @chmod($file, 0600);
    $indexPath = $dir . 'index.json';
    $lock = @fopen($indexPath . '.lock', 'c+');
    if ($lock === false) {
        return true;
    }
    @flock($lock, LOCK_EX);
    $index = json_decode((string)@file_get_contents($indexPath), true);
    if (!is_array($index)) {
        $index = [];
    }
    $index[$ref] = [
        'kind' => 'death',
        'user_id' => (int)($details['user_id'] ?? 0),
        'user_name' => (string)($details['user_name'] ?? ''),
        'application' => $ref,
        'live' => true,
        'live_application_no' => (string)($details['live_application_no'] ?? ''),
        'submitted_at' => (string)($details['submitted_at'] ?? ''),
        'submitted_iso' => (string)($details['submitted_iso'] ?? ''),
        'office' => (string)($details['office'] ?? ''),
        'deadline' => (string)($details['deadline'] ?? ''),
        'name_bn' => (string)($details['name_bn'] ?? ''),
        'name_en' => (string)($details['name_en'] ?? ''),
        'dob' => (string)($details['dob'] ?? ''),
        'dod' => (string)($details['dod'] ?? ''),
        'gender' => (string)($details['gender'] ?? ''),
        'phone' => (string)($details['phone'] ?? ''),
        'email' => (string)($details['email'] ?? ''),
        'file' => $ref . '.json',
    ];
    ksort($index);
    $json = json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json !== false) {
        $tmp = $indexPath . '.tmp';
        if (@file_put_contents($tmp, $json) !== false) {
            @rename($tmp, $indexPath);
        } else {
            @file_put_contents($indexPath, $json);
        }
        @chmod($indexPath, 0600);
    }
    @flock($lock, LOCK_UN);
    @fclose($lock);
    return true;
}

function dp_collect_form(): array
{
    global $dpDefaults, $dpVoterAreas;
    $f = $dpDefaults;
    $f['brn'] = preg_replace('/\D+/', '', dp_digits(dp_post('brn'))) ?? '';
    $f['dob'] = dp_date(dp_post('dob'));
    $f['dod'] = dp_date(dp_post('dod'));
    $f['cause'] = dp_post('cause');
    $f['spouseBrn'] = preg_replace('/\D+/', '', dp_digits(dp_post('spouseBrn'))) ?? '';
    $f['spouseNameBn'] = dp_post('spouseNameBn');
    $f['spouseNameEn'] = dp_post('spouseNameEn');
    $f['deathWard'] = dp_post('deathWard', $dpDefaults['deathWard']);
    $f['deathVillage'] = dp_post('deathVillage', $dpDefaults['deathVillage']);
    $area = $dpVoterAreas[$f['deathVillage']] ?? null;
    $f['deathVillageBn'] = $area ? (string)$area['bn'] : '';
    $f['deathVillageEn'] = $area ? (string)$area['en'] : '';
    $f['deathHouse'] = dp_post('deathHouse', $dpDefaults['deathHouse']);
    $f['deathHouseEn'] = dp_post('deathHouseEn', $dpDefaults['deathHouseEn']);
    $f['sameResidence'] = dp_post('sameResidence') === 'on';
    $f['resVillage'] = dp_post('resVillage', $dpDefaults['resVillage']);
    $area = $dpVoterAreas[$f['resVillage']] ?? null;
    $f['resVillageBn'] = $area ? (string)$area['bn'] : '';
    $f['resVillageEn'] = $area ? (string)$area['en'] : '';
    $f['resHouse'] = dp_post('resHouse', $dpDefaults['resHouse']);
    $f['resHouseEn'] = dp_post('resHouseEn', $dpDefaults['resHouseEn']);
    $f['relation'] = strtoupper(dp_post('relation', $dpDefaults['relation']));
    $f['applicantBrn'] = preg_replace('/\D+/', '', dp_digits(dp_post('applicantBrn'))) ?? '';
    $f['applicantDob'] = dp_date(dp_post('applicantDob'));
    $f['applicantName'] = dp_post('applicantName');
    $f['phone'] = dp_phone(dp_post('phone'));
    $f['email'] = dp_post('email');
    if ($f['relation'] !== 'SELF') {
        if ($f['applicantName'] === '') $f['applicantName'] = 'MD ABDULLAH AL EMON';
        if ($f['applicantBrn'] === '') $f['applicantBrn'] = '20041019510113908';
        if ($f['applicantDob'] === '') $f['applicantDob'] = '18/01/2004';
    }
    $f['declaration'] = dp_post('declaration') === 'on';
    $f['captchaAns'] = dp_post('captchaAns');
    $f['otp'] = dp_post('otp');
    return $f;
}

function dp_form_state(array $f): array
{
    $f['otp'] = '';
    return $f;
}

function dp_form_errors(array &$f, array $st, bool $requireOtp = false): array
{
    global $dpCauses, $dpRelations, $dpWards, $dpVoterAreas, $dpWardNos;
    $e = [];
    if (empty($st['search']['ubrn'])) {
        $e[] = 'প্রথমে মৃত ব্যক্তির জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ দিয়ে সার্চ করুন';
    } elseif ($f['brn'] !== $st['search']['ubrn'] || $f['dob'] !== $st['search']['dob']) {
        $e[] = 'সার্চ করা জন্ম তথ্যের সাথে নিবন্ধন নম্বর/জন্ম তারিখ মিলছে না';
    }
    if (!preg_match('/^\d{17}$/', $f['brn'])) {
        $e[] = 'জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if ($f['dob'] === '') {
        $e[] = 'মৃত ব্যক্তির জন্ম তারিখ সঠিকভাবে দিন';
    }
    if ($f['dod'] === '') {
        $e[] = 'মৃত্যুর তারিখ সঠিকভাবে দিন';
    } elseif ($f['dob'] !== '') {
        $d1 = DateTime::createFromFormat('d/m/Y', $f['dob']);
        $d2 = DateTime::createFromFormat('d/m/Y', $f['dod']);
        if ($d1 && $d2 && $d2 < $d1) {
            $e[] = 'মৃত্যুর তারিখ জন্ম তারিখের আগে হতে পারে না';
        }
    }
    if (!isset($dpCauses[$f['cause']])) {
        $e[] = 'মৃত্যুর কারণ নির্বাচন করুন';
    }
    if ($f['spouseBrn'] !== '' && !preg_match('/^\d{17}$/', $f['spouseBrn'])) {
        $e[] = 'স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if (!isset($dpWards[$f['deathWard']])) {
        $e[] = 'ওয়ার্ড নির্বাচন করুন';
    }
    if (!isset($dpVoterAreas[$f['deathVillage']])) {
        $e[] = 'মৃত্যুস্থানের গ্রাম/এলাকা নির্বাচন করুন';
    } elseif (isset($dpWards[$f['deathWard']]) && (int)$dpVoterAreas[$f['deathVillage']]['ward'] !== (int)($dpWardNos[$f['deathWard']] ?? 0)) {
        $e[] = 'মৃত্যুস্থানের ওয়ার্ড ও গ্রাম/এলাকা মিলছে না';
    }
    if (!$f['sameResidence']) {
        if (!isset($dpVoterAreas[$f['resVillage']])) {
            $e[] = 'বসবাসের ঠিকানার গ্রাম/এলাকা নির্বাচন করুন';
        } elseif (isset($dpWards[$f['deathWard']]) && (int)$dpVoterAreas[$f['resVillage']]['ward'] !== (int)($dpWardNos[$f['deathWard']] ?? 0)) {
            $e[] = 'বসবাসের ঠিকানার ওয়ার্ড ও গ্রাম/এলাকা মিলছে না';
        }
    }
    if (!isset($dpRelations[$f['relation']])) {
        $e[] = 'আবেদনকারীর সম্পর্ক নির্বাচন করুন';
    }
    if ($f['relation'] === 'SELF') {
        $f['applicantBrn'] = $f['brn'];
        $f['applicantDob'] = $f['dob'];
        if ($f['applicantName'] === '' && !empty($st['search']['rows'][0]['personNameEn'])) {
            $f['applicantName'] = (string)$st['search']['rows'][0]['personNameEn'];
        }
    } else {
        if (!preg_match('/^\d{17}$/', $f['applicantBrn'])) {
            $e[] = 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
        }
        if ($f['applicantDob'] === '') {
            $e[] = 'আবেদনকারীর জন্ম তারিখ সঠিকভাবে দিন';
        }
    }
    if ($f['applicantName'] === '') {
        $e[] = 'আবেদনকারীর নাম (English) দিন';
    } elseif (!preg_match('/^[A-Za-z][A-Za-z0-9 .,\'\-()\/&]*$/', $f['applicantName'])) {
        $e[] = 'আবেদনকারীর নাম ইংরেজি অক্ষরে দিন';
    }
    if (!preg_match('/^01[3-9]\d{8}$/', dp_phone_key($f['phone']))) {
        $e[] = 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন';
    }
    if ($f['email'] !== '' && filter_var($f['email'], FILTER_VALIDATE_EMAIL) === false) {
        $e[] = 'ইমেইল ঠিকানা সঠিক নয়';
    }
    if (empty($st['attachments'])) {
        $e[] = 'অন্তত একটি সংযুক্তি (ছবি) আপলোড করুন';
    }
    if (!$f['declaration']) {
        $e[] = 'ঘোষণা সম্মতি দিন';
    }
    if ($requireOtp && !preg_match('/^\d{4,8}$/', $f['otp'])) {
        $e[] = 'OTP কোড দিন';
    }
    return $e;
}

function dp_page_open(string $title): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    ob_start();
    require __DIR__ . '/marquee.php';
    $mqHtml = (string) ob_get_clean();
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>' . dp_h($title) . '</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#132a20;--muted:#63766c;--line:#e2eae5;--paper:#f3f7f4;--card:#fff;--brand:#0f5e43;--brand-deep:#0a4230;--danger:#b42318;--ok:#0d7a4c;--radius:15px;--shadow-1:0 1px 2px rgba(16,42,34,.04),0 2px 8px -2px rgba(16,42,34,.05);--shadow-2:0 1px 2px rgba(16,42,34,.04),0 18px 40px -24px rgba(16,42,34,.18);--font-bn:\'Anek Bangla\',\'Noto Sans Bengali\',system-ui,-apple-system,\'Segoe UI\',sans-serif;--font-en:\'Inter\',system-ui,-apple-system,\'Segoe UI\',sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--ink);font-family:var(--font-bn);font-size:14px;line-height:1.55;background-image:radial-gradient(700px 320px at 50% -160px,rgba(15,94,67,.08),transparent 70%)}
a{color:var(--brand)}
.wrap{width:min(980px,calc(100% - 32px));margin:0 auto}
.top{padding:18px 0 8px}
.top .wrap{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:11px}
.seal{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(160deg,#127a55,#0a4230);color:#fff;font-size:18px;font-weight:700;box-shadow:0 10px 18px -12px rgba(10,66,48,.8)}
.brand strong{display:block;font-size:17px;letter-spacing:.1px}
.brand small{display:block;font-size:11.5px;color:var(--muted);letter-spacing:.3px}
.actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border:1px solid transparent;border-radius:9px;padding:9px 14px;font-family:inherit;font-size:13px;font-weight:600;line-height:1;cursor:pointer;text-decoration:none;transition:background .15s,border-color .15s}
.btn-main{background:linear-gradient(180deg,#127a55,#0c563e);border-color:#0a4a35;color:#fff;box-shadow:0 1px 2px rgba(10,66,48,.28),0 10px 20px -12px rgba(10,66,48,.6)}
.btn-main:hover{background:linear-gradient(180deg,#168761,#0e5f45)}
.btn-ghost{background:#fff;border-color:#cbd9d1;color:var(--brand-deep);box-shadow:var(--shadow-1)}
.btn-ghost:hover{background:#f5faf7;border-color:#b7cbc0}
.btn-soft{background:#eaf3ee;border-color:#d5e6dc;color:var(--brand-deep)}
.btn-danger{background:#fef3f2;border-color:#f3c5bf;color:#912018}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow-2);margin:16px 0;overflow:hidden}
.card-head{padding:18px 22px 0}
.card-head h1{font-size:19px;margin:0 0 4px}
.card-head p{margin:0;color:var(--muted);font-size:12.5px}
.card-body{padding:18px 22px 22px}
.num{display:inline-grid;place-items:center;width:26px;height:26px;border-radius:8px;background:#eaf3ee;color:var(--brand-deep);font-size:12.5px;font-weight:700;margin-right:8px}
.sec-title{display:flex;align-items:center;font-size:16px;font-weight:700;margin:0 0 14px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.field{display:flex;flex-direction:column;gap:5px;font-size:12.5px;color:#3d5247;font-weight:600}
.field b{color:var(--danger)}
.field input,.field select,.field textarea{font-family:inherit;font-size:14px;color:var(--ink);background:#fff;border:1px solid #cfded5;border-radius:9px;padding:9px 11px;outline:none;width:100%}
.field input:focus,.field select:focus,.field textarea:focus{border-color:#8fb7a4;box-shadow:0 0 0 3px rgba(15,94,67,.10)}
.field small{font-size:11px;color:var(--muted);font-weight:400}
.full{grid-column:1/-1}
.check{display:flex;align-items:center;gap:9px;font-size:13px;font-weight:500;color:#3d5247;margin:12px 0}
.check input{width:17px;height:17px;accent-color:var(--brand)}
.alert{font-size:12.5px;line-height:1.6;padding:12px 15px;border-radius:11px;margin-bottom:16px;border:1px solid #f3c5bf;background:#fef5f4;color:#7a1f17}
.alert.ok{border-color:#bfe3d1;background:#f0faf5;color:#0a5c3d}
.alert.info{border-color:#c9dcf5;background:#f3f8ff;color:#244f86}
.alert ul{margin:6px 0 0;padding-left:18px}
.hero{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:linear-gradient(120deg,#0a4230,#0f5e43 60%,#13724f);color:#fff;border-radius:13px;padding:18px 20px;margin:4px 0 8px;box-shadow:0 18px 32px -22px rgba(10,66,48,.85)}
.hero span{display:block;font-size:11.5px;letter-spacing:.4px;opacity:.82}
.hero strong{display:block;font-size:23px;font-family:var(--font-en);letter-spacing:.4px}
.hero .time{font-size:14px;font-family:var(--font-bn);font-weight:600}
.kv{display:grid;grid-template-columns:190px 1fr;gap:9px 16px;font-size:13px;background:#f8faf9;border:1px solid var(--line);border-radius:11px;padding:15px;margin:12px 0}
.kv span{color:var(--muted)}
.kv strong{font-weight:600}
.notice{font-size:12.5px;line-height:1.6;padding:11px 14px;border-radius:10px;border:1px solid #eee2c6;background:#fdfbf4;color:#6a5624;margin-top:14px}
footer{padding:10px 0 34px;color:var(--muted);font-size:11.5px;text-align:center}
.hidden{display:none!important}
.live-pill{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:5px 11px;background:#eaf3ee;color:#0a5138;border:1px solid #cfe4d7;font-size:11.5px;font-weight:700}
.live-pill i{width:7px;height:7px;border-radius:50%;background:#12a065;display:inline-block}
.captcha-box{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.captcha-box img{height:52px;max-width:220px;border:1px solid #d8e4dd;border-radius:8px;background:#fff;padding:3px}
.record{border:1px solid #cfe4d7;background:#f7fcf9;border-radius:12px;padding:14px 16px;margin-top:12px}
.record h3{margin:0 0 4px;font-size:16px}
.record p{margin:2px 0;color:#4d6257;font-size:12.5px}
.file-list{display:flex;flex-direction:column;gap:7px;margin:10px 0}
.file-item{display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px solid #dbe8e1;background:#f8fbf9;border-radius:9px;padding:8px 11px;font-size:12.5px}
.file-item strong{font-size:12.5px;color:#274c3a}
.save-state{float:right;font-size:11px;color:#63766c;background:#f4f9f6;border:1px solid #e2eae5;border-radius:999px;padding:5px 9px;margin-top:4px}
.save-state.saving{color:#8a6d1d;background:#fff8e8;border-color:#f0e0b8}
.save-state.saved{color:#0d7b4f;background:#eef9f2;border-color:#c9ebd8}
.save-state.error{color:#b42318;background:#fef5f4;border-color:#f3c5bf}
.otp-box{border:1px solid #d9e3ef;background:#f6faff;border-radius:12px;padding:14px 16px;margin-top:12px}
.otp-box h3{margin:0 0 4px;font-size:15px}
.otp-box p{margin:0 0 10px;color:#526573;font-size:12px}
.steps{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 12px}
.steps span{font-size:11px;border:1px solid #d8e5dd;background:#fff;border-radius:999px;padding:4px 9px;color:#4d6558}
.steps span.on{background:#eaf3ee;border-color:#b9d8c8;color:#0a5138;font-weight:700}
@media(max-width:700px){.grid2{grid-template-columns:1fr}.kv{grid-template-columns:1fr}.card-head,.card-body{padding-left:16px;padding-right:16px}.hero strong{font-size:20px}.save-state{float:none;display:inline-flex;margin:8px 0 0;max-width:100%;white-space:nowrap}}
@media print{:root{--font-bn:\'Hind Siliguri\',\'Noto Sans Bengali\',system-ui,-apple-system,\'Segoe UI\',sans-serif}.top,.actions,.notice,footer,.no-print{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%}.card{box-shadow:none;border:0;margin:0;border-radius:0}.hero{background:#fff;color:#000;border:1px solid #bbb;box-shadow:none}.hero span{opacity:1;color:#444}.kv{break-inside:avoid}}
</style>
<link rel="stylesheet" href="assets/repdoc/forms.css?v=1">
</head>
<body>' . $mqHtml . '
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="index.php" aria-label="Repdoc"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>জন্ম সার্চ</a><a href="saved.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>সংরক্ষিত আবেদন</a><a class="active" href="death.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>মৃত্যু নিবন্ধন</a><a href="correction.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 20 9-9-4-4-9 9-1 5z"/><path d="m14 8 4 4"/></svg>সংশোধন আবেদন</a></nav><a class="login-pill" href="form.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>মৃত্যু নিবন্ধন আবেদন</h1><p>মৃত ব্যক্তির তথ্য, মৃত্যুর কারণ ও ঠিকানা দিয়ে আবেদন সম্পন্ন করুন।</p></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/><path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/><rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/><rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/><rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/><circle cx="230" cy="82" r="28" fill="#12a065"/><path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/><path d="M19 6a8 8 0 0 1 0 12"/></svg></span><div><strong>আবেদন ফর্ম</strong><small>তথ্য পূরণ করে মৃত্যু নিবন্ধনের আবেদন জমা দিন</small></div></div><form class="quick-search" action="find/index.php" method="get" role="search"><input type="search" name="q" placeholder="নাম বা নিবন্ধন নম্বর..." aria-label="জন্ম রেকর্ড খুঁজুন"><button type="submit"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></form><div class="qb-links"><a class="qb-link" href="form.php">জন্ম নিবন্ধন</a><a class="qb-link" href="death.php">মৃত্যু নিবন্ধন</a><a class="qb-link" href="correction.php">সংশোধন</a><a class="qb-link" href="find/index.php">জন্ম সার্চ</a><a class="qb-link primary" href="saved.php">সংরক্ষিত আবেদন</a></div></div></div>
';
}

function dp_page_close(): void
{
    echo '<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="index.php">হোম</a><a href="saved.php">সংরক্ষিত আবেদন</a><a href="form.php">জন্ম নিবন্ধন</a><a href="death.php">মৃত্যু নিবন্ধন</a><a href="correction.php">সংশোধন আবেদন</a><a href="find/index.php">জন্ম সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
</body>
</html>';
}

$dpSid = dp_sid();
$dpApSid = $dpSid . 'a';
$dpAction = $_SERVER['REQUEST_METHOD'] === 'POST' ? dp_post('dp_action') : '';
$dpAjax = isset($_GET['ajax']) && (string)$_GET['ajax'] === '1';
$dpFlash = $_SESSION['dp_flash'] ?? null;
unset($_SESSION['dp_flash']);
$dpShowApplicant = isset($_GET['ap']) && $_GET['ap'] === '1';

if (isset($_GET['restart']) && $_GET['restart'] === '1') {
    dp_state_reset($dpSid);
    dp_state_reset($dpApSid);
    dp_flash('success', 'নতুন আবেদন শুরু হয়েছে');
    dp_redirect('death.php');
}

if ($dpAction === 'applicant_search') {
    try {
        dp_bootstrap($dpApSid);
        $brn = preg_replace('/\D+/', '', dp_digits(dp_post('applicantBrnLookup'))) ?? '';
        $dob = dp_date(dp_post('applicantDobLookup'));
        $cap = dp_post('applicantCaptchaAns');
        if (!preg_match('/^\d{17}$/', $brn) || $dob === '' || $cap === '') {
            throw new RuntimeException('আবেদনকারীর ১৭ ডিজিটের জন্ম নিবন্ধন নম্বর, জন্ম তারিখ ও ক্যাপচা দিন');
        }
        $j = dp_search_api($dpApSid, $brn, $dob, $cap);
        $row = $j['data'][0];
        $nameEn = trim((string)($row['personNameEn'] ?? ''));
        if ($nameEn === '') {
            throw new RuntimeException('আবেদনকারীর ইংরেজি নাম পাওয়া যায়নি');
        }
        $st = dp_state_load($dpSid);
        $st['form']['applicantBrn'] = $brn;
        $st['form']['applicantDob'] = $dob;
        $st['form']['applicantName'] = $nameEn;
        dp_state_save($dpSid, $st);
        dp_state_reset($dpApSid);
        dp_flash('success', 'আবেদনকারীর নাম পাওয়া গেছে: ' . $nameEn);
        dp_redirect('death.php');
    } catch (Throwable $e) {
        try {
            dp_bootstrap($dpApSid, true);
        } catch (Throwable $e2) {
        }
        dp_flash('error', $e->getMessage());
        dp_redirect('death.php?ap=1');
    }
}

if ($dpAction !== '') {
    try {
        $st = dp_state_load($dpSid);
        $needsForm = in_array($dpAction, ['search', 'validate', 'send_otp', 'submit', 'upload', 'autosave'], true) || str_starts_with($dpAction, 'remove_');
        $form = $needsForm ? dp_collect_form() : array_replace($dpDefaults, is_array($st['form'] ?? null) ? $st['form'] : []);

        if ($dpAction === 'autosave') {
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            if ($dpAjax) {
                dp_json(['ok' => true, 'autosave' => true, 'saved_at' => date('h:i:s A')]);
            }
            dp_redirect('death.php');
        }

        if ($dpAction === 'search') {
            if (!preg_match('/^\d{17}$/', $form['brn'])) {
                throw new RuntimeException('জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে');
            }
            if ($form['dob'] === '') {
                throw new RuntimeException('জন্ম তারিখ সঠিকভাবে দিন');
            }
            if ($form['captchaAns'] === '') {
                throw new RuntimeException('ক্যাপচা কোড দিন');
            }
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            $j = dp_search_api($dpSid, $form['brn'], $form['dob'], $form['captchaAns']);
            $st['search'] = ['ubrn' => $form['brn'], 'dob' => $form['dob'], 'rows' => $j['data']];
            $st['captcha_ans'] = $form['captchaAns'];
            $st['form'] = dp_form_state($form);
            $st['otp_sent'] = false;
            $st['verified'] = false;
            dp_state_save($dpSid, $st);
            $msg = 'জন্ম তথ্য পাওয়া গেছে। এখন মৃত্যুর তথ্য ও ঠিকানা পূরণ করুন।';
            if ($dpAjax) {
                dp_json(['ok' => true, 'message' => $msg, 'redirect' => 'death.php', 'search' => true]);
            }
            dp_flash('success', $msg);
            dp_redirect('death.php');
        }

        if ($dpAction === 'upload') {
            if (empty($_FILES['attachment']['name'])) {
                throw new RuntimeException('সংযুক্তি ফাইল নির্বাচন করুন');
            }
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            $type = dp_post('attachmentType', '44');
            if (!isset($dpAttachmentTypes[$type])) {
                $type = '44';
            }
            $st = dp_upload_file($dpSid, $_FILES['attachment'], $type);
            $msg = 'সংযুক্তি আপলোড হয়েছে';
            if ($dpAjax) {
                dp_json([
                    'ok' => true,
                    'message' => $msg,
                    'attachments_html' => dp_attachments_html($st['attachments'] ?? []),
                    'count' => count($st['attachments'] ?? []),
                ]);
            }
            dp_flash('success', $msg);
            dp_redirect('death.php');
        }

        if (str_starts_with($dpAction, 'remove_')) {
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            $idx = (int)substr($dpAction, 7);
            if (isset($st['attachments'][$idx])) {
                array_splice($st['attachments'], $idx, 1);
                $st['attachments'] = array_values($st['attachments']);
                dp_state_save($dpSid, $st);
            }
            $msg = 'সংযুক্তি সরানো হয়েছে';
            if ($dpAjax) {
                dp_json([
                    'ok' => true,
                    'message' => $msg,
                    'attachments_html' => dp_attachments_html($st['attachments'] ?? []),
                    'count' => count($st['attachments'] ?? []),
                ]);
            }
            dp_flash('success', $msg);
            dp_redirect('death.php');
        }

        if ($dpAction === 'validate') {
            $errs = dp_form_errors($form, $st, false);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            dp_validate_live($dpSid, $st, $form);
            $msg = 'বিআরআইএস যাচাই সফল হয়েছে। এখন OTP পাঠান।';
            if ($dpAjax) {
                dp_json(['ok' => true, 'message' => $msg, 'validated' => true]);
            }
            dp_flash('success', $msg);
            dp_redirect('death.php');
        }

        if ($dpAction === 'send_otp') {
            // Fake BDRIS outage at OTP-send time, controlled by the
            // "Fake Server Down" toggle in Admin → BDRIS Tools: while on,
            // no real OTP request reaches BDRIS for non-admin users.
            if (bdris_fake_down_blocks_user()) {
                throw new RuntimeException('BDRIS সার্ভার সাময়িকভাবে ডাউন আছে। OTP পাঠানো যাচ্ছে না — অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।');
            }
            $errs = dp_form_errors($form, $st, false);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            dp_validate_live($dpSid, $st, $form);
            $j = dp_otp_send_live($dpSid, $st, $form);
            $msg = trim((string)($j['message'] ?? 'OTP পাঠানো হয়েছে'));
            if ($dpAjax) {
                $stAfter = dp_state_load($dpSid);
                dp_json([
                    'ok' => true,
                    'message' => $msg,
                    'otp_sent' => true,
                    'otp_phone' => dp_mask_phone((string)($stAfter['otp_phone'] ?? '')),
                    'otp_time' => !empty($stAfter['otp_sent_at']) ? date('d/m/Y, h:i A', (int)$stAfter['otp_sent_at']) : '',
                    'attachments_html' => dp_attachments_html($stAfter['attachments'] ?? []),
                    'count' => count($stAfter['attachments'] ?? []),
                ]);
            }
            dp_flash('success', $msg);
            dp_redirect('death.php');
        }

        if ($dpAction === 'submit') {
            $errs = dp_form_errors($form, $st, true);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = dp_form_state($form);
            dp_state_save($dpSid, $st);
            dp_otp_verify_live($dpSid, $st, $form, (string)$form['otp']);
            [$ok, $msg, $appNo, $final, $html] = dp_submit_live($dpSid, $st, $form, (string)$form['otp']);
            if (!$ok) {
                throw new RuntimeException($msg);
            }
            $row = $st['search']['rows'][0] ?? [];
            $deadline = dp_extract_deadline($html);
            $result = [
                'ok' => true,
                'message' => $msg,
                'application_no' => $appNo,
                'final_url' => $final,
                'submitted_at' => date('d/m/Y, h:i A'),
                'submitted_iso' => date('c'),
                'deadline' => $deadline,
                'form' => $form,
                'record' => $row,
                'attachments' => $st['attachments'],
            ];
            $st['result'] = $result;
            $st['completed'] = true;
            dp_state_save($dpSid, $st);
            $ref = 'DR-' . date('Ymd-His') . '-' . random_int(100, 999);
            $details = [
                'kind' => 'death',
                'application' => $ref,
                'live' => true,
                'live_application_no' => $appNo,
                'submitted_at' => $result['submitted_at'],
                'submitted_iso' => $result['submitted_iso'],
                'office' => 'বালুয়া ইউনিয়ন পরিষদ',
                'deadline' => $deadline,
                'name_bn' => (string)($row['personNameBn'] ?? ''),
                'name_en' => (string)($row['personNameEn'] ?? ''),
                'dob' => $form['dob'],
                'dod' => $form['dod'],
                'brn' => $form['brn'],
                'gender' => (string)($row['gender'] ?? ''),
                'father_bn' => (string)($row['fatherNameBn'] ?? ''),
                'father_en' => (string)($row['fatherNameEn'] ?? ''),
                'mother_bn' => (string)($row['motherNameBn'] ?? ''),
                'mother_en' => (string)($row['motherNameEn'] ?? ''),
                'applicant_dob' => $form['relation'] === 'SELF' ? $form['dob'] : $form['applicantDob'],
                'cause' => $dpCauses[$form['cause']] ?? '',
                'spouse_brn' => (string)($form['spouseBrn'] ?? ''),
                'spouse_name_bn' => (string)($form['spouseNameBn'] ?? ''),
                'spouse_name_en' => (string)($form['spouseNameEn'] ?? ''),
                'death_place' => trim((string)(($form['deathHouse'] ?? '') . ' ' . ($form['deathVillageBn'] ?? '') . ' বালুয়াহাট')),
                'residence' => $form['sameResidence'] ? trim((string)(($form['deathHouse'] ?? '') . ' ' . ($form['deathVillageBn'] ?? '') . ' বালুয়াহাট')) : trim((string)(($form['resHouse'] ?? '') . ' ' . ($form['resVillageBn'] ?? '') . ' বালুয়াহাট')),
                'relation' => $form['relation'],
                'applicant_name' => $form['applicantName'],
                'applicant_brn' => $form['relation'] === 'SELF' ? $form['brn'] : $form['applicantBrn'],
                'applicant_nid' => '',
                'applicant_address' => '',
                'attachments_note' => implode(', ', array_map(static fn($a) => trim((string)($a['name'] ?? '') . ' — ' . (string)($a['original'] ?? '')), $st['attachments'] ?? [])),
                'attachments' => array_map(static fn($a) => [
                    'name' => (string)($a['original'] ?? ''),
                    'type_name' => (string)($a['name'] ?? ''),
                ], $st['attachments'] ?? []),
                'phone' => $form['phone'],
                'email' => $form['email'],
                'declaration' => true,
                'bdris_result_url' => $final,
            ];
            dp_save($details);
            @unlink(dp_jar_file($dpSid));
            $msg = 'আবেদন সফলভাবে জমা হয়েছে' . ($appNo !== '' ? ' (নম্বর: ' . $appNo . ')' : '');
            if ($dpAjax) {
                dp_json(['ok' => true, 'message' => $msg, 'redirect' => 'death.php?done=1', 'done' => true]);
            }
            dp_flash('success', $msg);
            dp_redirect('death.php?done=1');
        }

        throw new RuntimeException('অজানা অনুরোধ');
    } catch (Throwable $e) {
        if (in_array($dpAction, ['search', 'applicant_search'], true)) {
            try {
                dp_bootstrap($dpSid, true);
            } catch (Throwable $e2) {
            }
        }
        if ($dpAjax) {
            $stAfter = dp_state_load($dpSid);
            dp_flash('error', $e->getMessage());
            $extra = [
                'attachments_html' => dp_attachments_html($stAfter['attachments'] ?? []),
                'count' => count($stAfter['attachments'] ?? []),
            ];
            if ($dpAction === 'search') {
                $extra['captcha'] = (string)($stAfter['captcha'] ?? '');
                $extra['clear_captcha'] = true;
            }
            dp_json(array_merge(['ok' => false, 'message' => $e->getMessage()], $extra));
        }
        dp_flash('error', $e->getMessage());
        dp_redirect($dpShowApplicant ? 'death.php?ap=1' : 'death.php');
    }
}

$dpBootError = '';
$st = dp_state_load($dpSid);
$done = isset($_GET['done']) && $_GET['done'] === '1';
$hasDone = $done && !empty($st['result']);
if (!$hasDone) {
    if ($dpShowApplicant) {
        try {
            $apSt = dp_bootstrap($dpApSid);
        } catch (Throwable $e) {
            $dpBootError = $e->getMessage();
            $apSt = dp_state_default();
        }
    } else {
        try {
            if ($st['csrf'] === '' || $st['captcha'] === '') {
                $st = dp_bootstrap($dpSid);
            }
        } catch (Throwable $e) {
            $dpBootError = $e->getMessage();
        }
    }
}

if ($hasDone) {
    $r = $st['result'];
    $f = array_replace($dpDefaults, is_array($r['form'] ?? null) ? $r['form'] : []);
    $row = is_array($r['record'] ?? null) ? $r['record'] : [];
    dp_page_open('আবেদন সফলভাবে জমা হয়েছে');
    ?>
    <main><div class="wrap">
    <div class="card"><div class="card-body">
    <div class="hero"><div><span>বিআরআইএস আবেদন নম্বর</span><strong><?php echo dp_h(($r['application_no'] ?? '') !== '' ? $r['application_no'] : 'জমা হয়েছে'); ?></strong></div><div><span>জমার সময়</span><strong class="time"><?php echo dp_h($r['submitted_at'] ?? ''); ?></strong></div><?php if (($r['deadline'] ?? '') !== ''): ?><div><span>দাখিলের শেষ তারিখ</span><strong class="time"><?php echo dp_h($r['deadline']); ?></strong></div><?php endif; ?></div>
    <div class="alert ok" style="margin-top:16px">আবেদনটি বিআরআইএস-এ সফলভাবে জমা হয়েছে। নিচের তথ্য প্রিন্ট করে সংরক্ষণ করুন।</div>
    <div class="sec-title" style="margin-top:18px"><span class="num">১</span>আবেদনের তথ্য</div>
    <div class="kv">
    <?php
    $rows = [
        'কার্যালয়' => 'বালুয়া ইউনিয়ন পরিষদ',
        'দাখিলের শেষ তারিখ' => (string)($r['deadline'] ?? ''),
        'সম্পর্ক' => $dpRelations[$f['relation']] ?? '',
        'মোবাইল' => (string)($f['phone'] ?? ''),
        'ইমেইল' => (string)($f['email'] ?? ''),
    ];
    foreach ($rows as $k => $v) {
        if (trim($v) !== '') {
            echo '<span>' . dp_h($k) . '</span><strong>' . dp_h($v) . '</strong>';
        }
    }
    ?>
    </div>
    <div class="sec-title"><span class="num">২</span>মৃত ব্যক্তির তথ্য</div>
    <div class="kv">
    <?php
    $rows = [
        'নাম (বাংলা)' => (string)($row['personNameBn'] ?? ''),
        'নাম (English)' => (string)($row['personNameEn'] ?? ''),
        'জন্ম নিবন্ধন নম্বর' => (string)($f['brn'] ?? ''),
        'জন্ম তারিখ' => (string)($f['dob'] ?? ''),
        'মৃত্যুর তারিখ' => (string)($f['dod'] ?? ''),
        'লিঙ্গ' => (string)($row['gender'] ?? ''),
    ];
    foreach ($rows as $k => $v) {
        if (trim($v) !== '') {
            echo '<span>' . dp_h($k) . '</span><strong>' . dp_h($v) . '</strong>';
        }
    }
    ?>
    </div>
    <div class="sec-title"><span class="num">৩</span>পিতা-মাতার তথ্য</div>
    <div class="kv">
    <?php
    $rows = [
        'পিতার নাম (বাংলা)' => (string)($row['fatherNameBn'] ?? ''),
        'পিতার নাম (English)' => (string)($row['fatherNameEn'] ?? ''),
        'মাতার নাম (বাংলা)' => (string)($row['motherNameBn'] ?? ''),
        'মাতার নাম (English)' => (string)($row['motherNameEn'] ?? ''),
    ];
    foreach ($rows as $k => $v) {
        if (trim($v) !== '') {
            echo '<span>' . dp_h($k) . '</span><strong>' . dp_h($v) . '</strong>';
        }
    }
    ?>
    </div>
    <div class="sec-title"><span class="num">৪</span>মৃত্যুর তথ্য</div>
    <div class="kv">
    <?php
    $rows = [
        'মৃত্যুর কারণ' => $dpCauses[$f['cause']] ?? '',
        'মৃত্যুস্থান' => trim((string)(($f['deathHouse'] ?? '') . ' ' . ($f['deathVillageBn'] ?? '') . ' বালুয়াহাট')),
        'বসবাসের ঠিকানা' => $f['sameResidence'] ? trim((string)(($f['deathHouse'] ?? '') . ' ' . ($f['deathVillageBn'] ?? '') . ' বালুয়াহাট')) : trim((string)(($f['resHouse'] ?? '') . ' ' . ($f['resVillageBn'] ?? '') . ' বালুয়াহাট')),
        'ওয়ার্ড' => $dpWards[$f['deathWard']] ?? '',
        'নিবন্ধন অফিস' => 'বালুয়া ইউনিয়ন পরিষদ, সোনাতলা, বগুড়া',
    ];
    foreach ($rows as $k => $v) {
        if (trim($v) !== '') {
            echo '<span>' . dp_h($k) . '</span><strong>' . dp_h($v) . '</strong>';
        }
    }
    ?>
    </div>
    <div class="sec-title"><span class="num">৫</span>তথ্য প্রদানকারী/আবেদনকারী</div>
    <div class="kv">
    <?php
    $rows = [
        'সম্পর্ক' => $dpRelations[$f['relation']] ?? '',
        'নাম' => (string)($f['applicantName'] ?? ''),
        'জন্ম নিবন্ধন নম্বর' => $f['relation'] === 'SELF' ? (string)($f['brn'] ?? '') : (string)($f['applicantBrn'] ?? ''),
        'জন্ম তারিখ' => $f['relation'] === 'SELF' ? (string)($f['dob'] ?? '') : (string)($f['applicantDob'] ?? ''),
        'মোবাইল' => (string)($f['phone'] ?? ''),
        'ইমেইল' => (string)($f['email'] ?? ''),
    ];
    foreach ($rows as $k => $v) {
        if (trim($v) !== '') {
            echo '<span>' . dp_h($k) . '</span><strong>' . dp_h($v) . '</strong>';
        }
    }
    ?>
    </div>
    <div class="sec-title"><span class="num">৬</span>সংযুক্তি</div>
    <div class="kv">
    <?php
    $atts = is_array($r['attachments'] ?? null) ? $r['attachments'] : [];
    if ($atts) {
        foreach ($atts as $a) {
            $label = trim((string)($a['name'] ?? 'সংযুক্তি'));
            $file = trim((string)($a['original'] ?? ''));
            echo '<span>সংযুক্তি</span><strong>' . dp_h($label . ($file !== '' ? ' — ' . $file : '')) . '</strong>';
        }
    } else {
        echo '<span>সংযুক্তি</span><strong>—</strong>';
    }
    ?>
    </div>
    <div class="notice">এই আবেদনটি লাইভ বিআরআইএস-এ জমা হয়েছে। আবেদনের বর্তমান অবস্থা বিআরআইএস পোর্টালে দেখতে পারবেন।</div>
    <div class="actions no-print" style="margin-top:18px"><button type="button" class="btn btn-main" onclick="window.print()">প্রিন্ট / PDF</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a><a class="btn btn-ghost" href="death.php?restart=1">নতুন মৃত্যু আবেদন</a></div>
    </div></div>
    </div></main>
    <?php
    dp_page_close();
    exit;
}

$form = array_replace($dpDefaults, is_array($st['form'] ?? null) ? $st['form'] : []);
if ($form['relation'] !== 'SELF') {
    if (trim((string)$form['applicantName']) === '') $form['applicantName'] = 'MD ABDULLAH AL EMON';
    if (trim((string)$form['applicantBrn']) === '') $form['applicantBrn'] = '20041019510113908';
    if (trim((string)$form['applicantDob']) === '') $form['applicantDob'] = '18/01/2004';
}
if (!empty($st['search']['ubrn'])) {
    $form['brn'] = (string)$st['search']['ubrn'];
    $form['dob'] = (string)$st['search']['dob'];
}
$hasSearch = !empty($st['search']['ubrn']);
$row = $hasSearch ? ($st['search']['rows'][0] ?? []) : [];
$hasAttachments = !empty($st['attachments']);
$otpSent = !empty($st['otp_sent']);
$currentStep = $hasSearch ? ($otpSent ? 3 : 2) : 1;

dp_page_open('মৃত্যু নিবন্ধন আবেদন');
?>
<main><div class="wrap">
<?php if ($dpBootError !== '') { ?>
<div class="alert"><strong>বিআরআইএস সংযোগে সমস্যা</strong><br><?php echo dp_h($dpBootError); ?><br><a class="btn btn-ghost" style="margin-top:8px" href="death.php?restart=1">আবার চেষ্টা করুন</a></div>
<?php } ?>
<?php if (is_array($dpFlash) && !empty($dpFlash['message'])) { ?>
<div class="alert <?php echo ($dpFlash['type'] ?? '') === 'success' ? 'ok' : (($dpFlash['type'] ?? '') === 'info' ? 'info' : ''); ?>"><?php echo dp_h($dpFlash['message']); ?></div>
<?php } ?>

<?php if ($dpShowApplicant) { ?>
<section class="card"><div class="card-head"><h1><span class="num">?</span>আবেদনকারীর জন্ম তথ্য সার্চ</h1><p>আবেদনকারীর জন্ম নিবন্ধন সনদ থেকে ইংরেজি নাম আনুন।</p></div><div class="card-body">
<?php if ($dpBootError !== '') { ?>
<div class="alert"><?php echo dp_h($dpBootError); ?></div>
<?php } elseif (empty($apSt['captcha'])) { ?>
<div class="alert">ক্যাপচা লোড হয়নি। <a href="death.php?ap=1">আবার চেষ্টা করুন</a></div>
<?php } else { ?>
<form method="post" action="death.php?ap=1">
<input type="hidden" name="dp_action" value="applicant_search">
<div class="grid2">
<label class="field"><span>আবেদনকারীর জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="applicantBrnLookup" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['applicantBrn']); ?>" required></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="applicantDobLookup" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['applicantDob']); ?>" placeholder="DD/MM/YYYY" required></label>
<label class="field full"><span>ক্যাপচা কোড <b>*</b></span><input name="applicantCaptchaAns" autocomplete="off" required></label>
<div class="captcha-box full"><img src="data:image/png;base64,<?php echo dp_h($apSt['captcha']); ?>" alt="BDRIS captcha"><small>ছবিতে দেখা কোডটি লিখুন।</small></div>
</div>
<div class="actions" style="margin-top:16px"><button type="submit" class="btn btn-main">নাম খুঁজুন</button><a class="btn btn-ghost" href="death.php">ফিরে যান</a></div>
</form>
<?php } ?>
</div></section>
<?php } ?>

<form method="post" action="death.php" enctype="multipart/form-data" novalidate id="dpForm">
<div id="dpAlert"></div>
<?php if (!$hasSearch) { ?>
<div class="alert info">প্রথমে জন্ম তথ্য সার্চ করুন। সার্চের পর মৃত ব্যক্তির তথ্য ও বাকি ঘরগুলোতে দেখানো হবে।</div>
<?php } ?>
<section class="card"><div class="card-head"><h1><span class="num">১</span>মৃত ব্যক্তির জন্ম তথ্য</h1><p>জন্ম নিবন্ধন সনদ অনুযায়ী নম্বর ও জন্ম তারিখ দিয়ে সার্চ করুন।</p></div><div class="card-body">
<?php if (!$hasSearch) { ?>
<div class="grid2">
<label class="field"><span>জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="brn" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['brn']); ?>" placeholder="১৭ ডিজিট" required></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="dob" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['dob']); ?>" placeholder="DD/MM/YYYY" required></label>
<label class="field full"><span>ক্যাপচা কোড <b>*</b></span><input name="captchaAns" autocomplete="off" required></label>
<?php if (!empty($st['captcha'])) { ?>
<div class="captcha-box full"><img id="dpCaptchaImg" src="data:image/png;base64,<?php echo dp_h($st['captcha']); ?>" alt="BDRIS captcha"><small>ছবিতে দেখা কোডটি লিখুন।</small></div>
<?php } ?>
</div>
<div class="actions" style="margin-top:16px"><button type="submit" name="dp_action" value="search" class="btn btn-main">জন্ম তথ্য সার্চ করুন</button><a class="btn btn-ghost" href="death.php?restart=1">নতুন আবেদন</a></div>
<?php } else { ?>
<input type="hidden" name="brn" value="<?php echo dp_h($form['brn']); ?>">
<input type="hidden" name="dob" value="<?php echo dp_h($form['dob']); ?>">
<input type="hidden" name="captchaAns" value="<?php echo dp_h($st['captcha_ans']); ?>">
<div class="record">
<h3><?php echo dp_h(($row['personNameBn'] ?? '') . (($row['personNameEn'] ?? '') !== '' ? ' — ' . $row['personNameEn'] : '')); ?></h3>
<p>জন্ম নিবন্ধন: <?php echo dp_h($form['brn']); ?> · জন্ম তারিখ: <?php echo dp_h($form['dob']); ?></p>
<?php if (!empty($row['fatherNameBn'])) { ?><p>পিতা: <?php echo dp_h($row['fatherNameBn']); ?></p><?php } ?>
<?php if (!empty($row['motherNameBn'])) { ?><p>মাতা: <?php echo dp_h($row['motherNameBn']); ?></p><?php } ?>
<?php if (!empty($row['registrationOfficeNameBn'])) { ?><p>নিবন্ধন অফিস: <?php echo dp_h($row['registrationOfficeNameBn']); ?></p><?php } ?>
<?php if (!empty($row['phone'])) { ?><p>নিবন্ধিত মোবাইল: <?php echo dp_h($row['phone']); ?></p><?php } ?>
</div>
<div class="actions" style="margin-top:12px"><a class="btn btn-ghost" href="death.php?restart=1">ভিন্ন জন্ম তথ্য সার্চ</a></div>
<?php } ?>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">২</span>মৃত্যুর তথ্য</h1><div class="save-state" id="dpSaveState">স্বয়ংক্রিয় সংরক্ষণ চালু</div></div><div class="card-body">
<div class="grid2">
<label class="field"><span>মৃত্যুর তারিখ <b>*</b></span><input name="dod" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['dod']); ?>" placeholder="DD/MM/YYYY" required></label>
<label class="field"><span>মৃত্যুর কারণ <b>*</b></span><select name="cause" required><option value="">নির্বাচন করুন</option><?php foreach ($dpCauses as $id => $name) { echo '<option value="' . dp_h($id) . '"' . ((string)$form['cause'] === (string)$id ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<label class="field"><span>স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর</span><input name="spouseBrn" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['spouseBrn']); ?>"></label>
<label class="field"><span>স্বামী/স্ত্রীর নাম (বাংলা)</span><input name="spouseNameBn" value="<?php echo dp_h($form['spouseNameBn']); ?>"></label>
<label class="field"><span>স্বামী/স্ত্রীর নাম (English)</span><input name="spouseNameEn" value="<?php echo dp_h($form['spouseNameEn']); ?>"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৩</span>মৃত্যুস্থান</h1><p>বালুয়া ইউনিয়ন পরিষদ, সোনাতলা, বগুড়া — ঠিকানা স্থির।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>বিভাগ / জেলা / উপজেলা</span><input value="রাজশাহী / বগুড়া / সোনাতলা" disabled></label>
<label class="field"><span>ইউনিয়ন পরিষদ</span><input value="বালুয়া ইউনিয়ন পরিষদ" disabled></label>
<label class="field"><span>ওয়ার্ড <b>*</b></span><select name="deathWard" id="deathWard" required><?php foreach ($dpWards as $id => $name) { echo '<option value="' . dp_h($id) . '" data-no="' . (int)($dpWardNos[$id] ?? 0) . '"' . ((string)$form['deathWard'] === (string)$id ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<label class="field"><span>ডাকঘর / পোস্ট কোড</span><input value="বালুয়াহাট / ৫৮২৬" disabled></label>
<label class="field"><span>গ্রাম/পাড়া/এলাকা <b>*</b></span><select name="deathVillage" id="deathVillage" required><option value="">এলাকা নির্বাচন করুন</option><?php $dpDeathWardNo = (int)($dpWardNos[$form['deathWard']] ?? 0); foreach ($dpVoterAreas as $areaId => $area) { if ($dpDeathWardNo > 0 && (int)$area['ward'] !== $dpDeathWardNo) { continue; } echo '<option value="' . dp_h($areaId) . '"' . ((string)$form['deathVillage'] === (string)$areaId ? ' selected' : '') . '>' . dp_h($area['bn']) . '</option>'; } ?></select></label>
<label class="field"><span>বাসা ও সড়ক (বাংলা)</span><input name="deathHouse" value="<?php echo dp_h($form['deathHouse']); ?>"></label>
<label class="field"><span>বাসা ও সড়ক (English)</span><input name="deathHouseEn" value="<?php echo dp_h($form['deathHouseEn']); ?>"></label>
</div>
<label class="check"><input type="checkbox" name="sameResidence" id="sameResidence"<?php echo $form['sameResidence'] ? ' checked' : ''; ?>> মৃত্যুর সময় বসবাসের ঠিকানা মৃত্যুস্থানের সমান</label>
</div></section>

<section class="card" id="residenceCard"<?php echo $form['sameResidence'] ? ' style="display:none"' : ''; ?>><div class="card-head"><h1><span class="num">৪</span>বসবাসের ঠিকানা</h1><p>ইউনিয়ন/ওয়ার্ড মৃত্যুস্থানের মতোই থাকবে।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>গ্রাম/এলাকা <b>*</b></span><select name="resVillage" id="resVillage"><option value="">এলাকা নির্বাচন করুন</option><?php $dpResWardNo = (int)($dpWardNos[$form['deathWard']] ?? 0); foreach ($dpVoterAreas as $areaId => $area) { if ($dpResWardNo > 0 && (int)$area['ward'] !== $dpResWardNo) { continue; } echo '<option value="' . dp_h($areaId) . '"' . ((string)$form['resVillage'] === (string)$areaId ? ' selected' : '') . '>' . dp_h($area['bn']) . '</option>'; } ?></select></label>
<label class="field"><span>বাসা ও সড়ক (বাংলা)</span><input name="resHouse" value="<?php echo dp_h($form['resHouse']); ?>"></label>
<label class="field"><span>বাসা ও সড়ক (English)</span><input name="resHouseEn" value="<?php echo dp_h($form['resHouseEn']); ?>"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৫</span>আবেদনকারী</h1><p>যিনি আবেদন করছেন তার জন্ম নিবন্ধন তথ্য দিন।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>মৃত ব্যক্তির সাথে সম্পর্ক <b>*</b></span><select name="relation" id="relation" required><?php foreach ($dpRelations as $id => $name) { echo '<option value="' . dp_h($id) . '"' . ($form['relation'] === $id ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<label class="field"><span>আবেদনকারীর জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="applicantBrn" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['applicantBrn']); ?>"></label>
<label class="field"><span>আবেদনকারীর জন্ম তারিখ <b>*</b></span><input name="applicantDob" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['applicantDob']); ?>" placeholder="DD/MM/YYYY"></label>
<label class="field"><span>আবেদনকারীর নাম (English) <b>*</b></span><input name="applicantName" value="<?php echo dp_h($form['applicantName']); ?>" placeholder="MD ABDULLAH AL EMON"></label>
<label class="field full"><span>মোবাইল নম্বর <b>*</b></span><input name="phone" inputmode="tel" maxlength="14" value="<?php echo dp_h($form['phone']); ?>" placeholder="01XXXXXXXXX" required></label>
<label class="field"><span>ইমেইল</span><input name="email" type="email" value="<?php echo dp_h($form['email']); ?>"></label>
</div>
<div class="actions" style="margin-top:12px"><a class="btn btn-soft" href="death.php?ap=1">আবেদনকারীর নাম সার্চ করুন</a><small style="color:#63766c">নাম অবশ্যই জন্ম সনদের ইংরেজি বানানের সাথে মিলতে হবে।</small></div>
<?php if ($form['relation'] === 'SELF') { ?>
<div class="notice">সম্পর্ক “নিজ” হলে আবেদনকারীর জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ সার্চ করা মৃত ব্যক্তির তথ্যের সাথে মিলবে। নাম স্বয়ংক্রিয়ভাবে বসবে।</div>
<?php } ?>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৬</span>সংযুক্তি</h1><p>শুধুমাত্র ছবি (JPG/PNG), প্রতিটি সর্বোচ্চ ২ মেগাবাইট। অন্তত একটি দিতে হবে।</p></div><div class="card-body">
<div id="dpFileList"><?php echo dp_attachments_html(is_array($st['attachments'] ?? null) ? $st['attachments'] : []); ?></div>
<div class="grid2" style="margin-top:6px">
<label class="field"><span>ফাইল নির্বাচন <b>*</b></span><input type="file" name="attachment" accept="image/jpeg,image/png,image/gif"></label>
<label class="field"><span>সংযুক্তির ধরন</span><select name="attachmentType"><?php foreach ($dpAttachmentTypes as $id => $name) { echo '<option value="' . dp_h($id) . '"' . ((string)$id === '44' ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<div class="full"><button type="submit" name="dp_action" value="upload" class="btn btn-soft">সংযুক্তি আপলোড করুন</button></div>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৭</span>OTP ও চূড়ান্ত জমা</h1><p>আবেদনকারীর মোবাইলে OTP যাবে। OTP যাচাইয়ের পর আবেদন বিআরআইএস-এ জমা হবে।</p></div><div class="card-body">
<input type="hidden" name="declaration" value="on">
<div class="actions" style="margin-top:12px"><button type="submit" name="dp_action" value="validate" class="btn btn-ghost">বিআরআইএস যাচাই</button><button type="submit" name="dp_action" value="send_otp" class="btn btn-main">OTP পাঠান</button></div>
<div class="otp-box" id="dpOtpBox"<?php echo $otpSent ? '' : ' style="display:none"'; ?>>
<h3>OTP যাচাই</h3>
<p>OTP পাঠানো হয়েছে <span id="dpOtpPhone"><?php echo dp_h(dp_mask_phone((string)($st['otp_phone'] ?? ''))); ?></span> নম্বরে। কোডটি নিচে দিন।</p>
<p class="muted" id="dpOtpTime" style="margin:0 0 8px<?php echo !empty($st['otp_sent_at']) ? '' : ';display:none'; ?>"><?php echo dp_h(!empty($st['otp_sent_at']) ? date('d/m/Y, h:i A', (int)$st['otp_sent_at']) : ''); ?></p>
<div class="grid2">
<label class="field"><span>OTP কোড <b>*</b></span><input name="otp" inputmode="numeric" maxlength="8" autocomplete="one-time-code"></label>
</div>
<div class="actions" style="margin-top:12px"><button type="submit" name="dp_action" value="submit" class="btn btn-main">OTP যাচাই ও আবেদন জমা দিন</button></div>
</div>
<div class="notice" id="dpOtpNotice"<?php echo $otpSent ? ' style="display:none"' : ''; ?>>OTP পাঠানোর আগে “বিআরআইএস যাচাই” চাপলে সংযুক্তি ও তথ্য আগেই যাচাই করা যাবে।</div>
</div></section>
</form>
</div></main>
<script>
(function () {
    var form = document.getElementById('dpForm');
    if (!form) return;
    var same = document.getElementById('sameResidence');
    var card = document.getElementById('residenceCard');
    var alertBox = document.getElementById('dpAlert');
    var saveState = document.getElementById('dpSaveState');
    var hasSearch = <?php echo $hasSearch ? 'true' : 'false'; ?>;
    var endpoint = form.getAttribute('action') + '?ajax=1';
    var busy = false;
    var saveTimer = null;
    var saveSeq = 0;
    var dpAreas = <?php $dpAreaJson = []; foreach ($dpVoterAreas as $dpAreaId => $dpArea) { $dpAreaJson[] = ['id' => (string)$dpAreaId, 'bn' => (string)$dpArea['bn'], 'ward' => (int)$dpArea['ward']]; } echo json_encode($dpAreaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var deathWardEl = document.getElementById('deathWard');
    var deathVillageEl = document.getElementById('deathVillage');
    var resVillageEl = document.getElementById('resVillage');

    function dpFillVillage(el, wardNo, keep) {
        if (!el) return;
        var current = keep ? el.value : '';
        el.innerHTML = '';
        var first = document.createElement('option');
        first.value = '';
        first.textContent = wardNo ? 'এলাকা নির্বাচন করুন' : 'আগে ওয়ার্ড নির্বাচন করুন';
        el.appendChild(first);
        el.disabled = !wardNo;
        if (!wardNo) return;
        dpAreas.forEach(function (a) {
            if (Number(a.ward) !== wardNo) return;
            var o = document.createElement('option');
            o.value = String(a.id);
            o.textContent = a.bn;
            if (String(a.id) === current) o.selected = true;
            el.appendChild(o);
        });
    }
    function dpFillVillages(keep) {
        if (!deathWardEl) return;
        var opt = deathWardEl.options[deathWardEl.selectedIndex];
        var wardNo = opt ? (parseInt(opt.getAttribute('data-no'), 10) || 0) : 0;
        dpFillVillage(deathVillageEl, wardNo, keep);
        dpFillVillage(resVillageEl, wardNo, keep);
    }
    if (deathWardEl) deathWardEl.addEventListener('change', function () { dpFillVillages(false); scheduleSave(); });
    if (deathVillageEl) deathVillageEl.addEventListener('change', scheduleSave);
    if (resVillageEl) resVillageEl.addEventListener('change', scheduleSave);
    dpFillVillages(true);

    function setAlert(type, msg) {
        if (!alertBox) return;
        alertBox.textContent = '';
        if (!msg) return;
        var d = document.createElement('div');
        d.className = 'alert' + (type === 'success' ? ' ok' : (type === 'info' ? ' info' : ''));
        d.textContent = msg;
        alertBox.appendChild(d);
        try { alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) { alertBox.scrollIntoView(); }
    }

    function setSave(cls, msg) {
        if (!saveState) return;
        saveState.className = 'save-state' + (cls ? ' ' + cls : '');
        saveState.textContent = msg;
    }

    function applyAttachments(html) {
        var box = document.getElementById('dpFileList');
        if (box && typeof html === 'string') box.innerHTML = html;
    }

    function applyCaptcha(j) {
        if (j && j.captcha) {
            var img = document.getElementById('dpCaptchaImg');
            if (img) img.src = 'data:image/png;base64,' + j.captcha;
        }
        if (j && j.clear_captcha) {
            var input = form.querySelector('input[name="captchaAns"]');
            if (input) { input.value = ''; input.focus(); }
        }
    }

    function applyOtp(j) {
        if (!j || !j.otp_sent) return;
        var box = document.getElementById('dpOtpBox');
        var notice = document.getElementById('dpOtpNotice');
        var phone = document.getElementById('dpOtpPhone');
        var time = document.getElementById('dpOtpTime');
        if (box) box.style.display = '';
        if (notice) notice.style.display = 'none';
        if (phone) phone.textContent = j.otp_phone || '';
        if (time) {
            if (j.otp_time) { time.textContent = j.otp_time; time.style.display = ''; }
            else { time.style.display = 'none'; }
        }
        var otp = form.querySelector('input[name="otp"]');
        if (otp) setTimeout(function () { otp.focus(); }, 250);
    }

    async function post(action, fd) {
        fd.set('dp_action', action);
        var r = await fetch(endpoint, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        var j = null;
        try { j = await r.json(); } catch (e) { throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি'); }
        if (!r.ok || !j || !j.ok) {
            throw new Error((j && j.message) || 'অনুরোধ ব্যর্থ হয়েছে');
        }
        return j;
    }

    function lock(on) {
        busy = on;
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
            b.disabled = on;
            b.style.opacity = on ? '0.65' : '';
        });
    }

    function sync() {
        var on = same && same.checked;
        if (card) card.style.display = on ? 'none' : '';
    }

    form.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        if (busy) return;
        var action = ev.submitter && ev.submitter.name === 'dp_action' ? ev.submitter.value : (hasSearch ? 'submit' : 'search');
        var fd = new FormData(form);
        setAlert('', '');
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        lock(true);
        try {
            var j = await post(action, fd);
            setAlert('success', j.message || '');
            setSave('saved', 'সংরক্ষিত');
            applyAttachments(j.attachments_html);
            applyCaptcha(j);
            applyOtp(j);
            if (action === 'upload') {
                var file = form.querySelector('input[name="attachment"]');
                if (file) file.value = '';
            }
            if (j.redirect) {
                setTimeout(function () { location.href = j.redirect; }, action === 'search' ? 450 : 600);
                return;
            }
            lock(false);
        } catch (e) {
            setAlert('error', e.message || 'সংযোগে সমস্যা হয়েছে');
            setSave('error', 'সংরক্ষণ ব্যর্থ');
            if (action === 'search') applyCaptcha({ clear_captcha: true });
            lock(false);
        }
    });

    function saveDraft() {
        if (!saveState || busy) return;
        var seq = ++saveSeq;
        var fd = new FormData(form);
        fd.delete('attachment');
        fd.delete('otp');
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        post('autosave', fd).then(function (j) {
            if (seq !== saveSeq) return;
            setSave('saved', 'সংরক্ষিত');
            if (saveState) saveState.title = j.saved_at ? 'সংরক্ষিত · ' + j.saved_at : 'সংরক্ষিত';
        }).catch(function () {
            if (seq !== saveSeq) return;
            setSave('error', 'সংরক্ষণ ব্যর্থ');
        });
    }

    function scheduleSave() {
        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(saveDraft, 900);
    }

    form.addEventListener('input', scheduleSave);
    form.addEventListener('change', scheduleSave);

    if (same) same.addEventListener('change', sync);
    document.querySelectorAll('input.date').forEach(function (el) {
        el.addEventListener('blur', function () {
            var d = String(el.value || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\D/g, '');
            if (d.length === 8) {
                el.value = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
                scheduleSave();
            }
        });
    });
    var relation = document.getElementById('relation');
    if (relation) relation.addEventListener('change', function () {
        if (relation.value === 'SELF') {
            var brn = document.querySelector('input[name="brn"]');
            var dob = document.querySelector('input[name="dob"]');
            var ab = document.querySelector('input[name="applicantBrn"]');
            var ad = document.querySelector('input[name="applicantDob"]');
            var an = document.querySelector('input[name="applicantName"]');
            if (ab && brn) ab.value = brn.value;
            if (ad && dob) ad.value = dob.value;
            <?php if (!empty($row['personNameEn'])) { ?>if (an) an.value = <?php echo json_encode((string)$row['personNameEn'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;<?php } ?>
        }
    });

    window.addEventListener('beforeunload', function () {
        if (!saveTimer) return;
        var fd = new FormData(form);
        fd.delete('attachment');
        fd.delete('otp');
        fd.set('dp_action', 'autosave');
        try { navigator.sendBeacon(endpoint, fd); } catch (e) {}
    });

    sync();
})();
</script>
<?php
dp_page_close();
