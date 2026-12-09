<?php
if (is_file(__DIR__ . '/guard.php')) {
    require __DIR__ . '/guard.php';
}
require_once __DIR__ . '/house-ad.php';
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
    $html = '<div class="files">';
    foreach ($attachments as $i => $a) {
        $html .= '<div class="file"><div class="t"><strong>' . dp_h($a['name'] ?? 'সংযুক্তি') . '</strong><small>' . dp_h($a['original'] ?? '') . '</small></div>'
            . '<button type="submit" name="dp_action" value="remove_' . (int)$i . '" class="adel" aria-label="সংযুক্তি সরান" title="সংযুক্তি সরান"><span class="mi" aria-hidden="true">delete</span></button></div>';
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
    global $dpUA;
    $o['ua'] = (string)($o['ua'] ?? $dpUA);
    $o['timeout'] = (int)($o['timeout'] ?? 90);
    return bc_http($url, $o);
}

function dp_api_headers(string $csrf): array
{
    return bc_api_headers($csrf, DP_DEATH);
}

function dp_bootstrap(string $sid, bool $force = false): array
{
    global $dpUA, $dpUADesktop;
    $st = dp_state_load($sid);
    if (!$force && $st['csrf'] !== '' && $st['captcha'] !== '') {
        return $st;
    }
    return bc_bootstrap_page($st, [
        'home' => DP_HOME,
        'page' => DP_DEATH,
        'jar' => dp_jar_file($sid),
        'timeout' => 90,
        'ua_first' => $dpUA,
        'ua_retry' => $dpUADesktop,
        'retry_mode' => 'not200_or_marker',
        'csrf_patterns' => ['~<input type="hidden" name="_csrf" value="([^"]+)"~i'],
        'captcha_mode' => 'attr',
        'force' => $force,
        'save' => static function (array $s) use ($sid): void {
            dp_state_save($sid, $s);
        },
    ]);
}

function dp_search_api(string $sid, string $brn, string $dob, string $cap): array
{
    $st = dp_bootstrap($sid);
    return bc_search_by_ubrn_dob(dp_jar_file($sid), (string)$st['csrf'], DP_SEARCH, DP_DEATH, $brn, $dob, $cap, 90);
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
    $up = bc_upload_doc(dp_jar_file($sid), (string)$st['csrf'], DP_UPLOAD, DP_DEATH, new CURLFile((string)$file['tmp_name'], $mime, (string)$file['name']), $type, 90);
    $f = $up['file'];
    $st['csrf'] = $up['csrf'];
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
    $j = bc_otp_send(DP_OTP_SEND, dp_jar_file($sid), (string)$st['csrf'], DP_DEATH, [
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
    ], 90);
    $st['otp_sent'] = true;
    $st['otp_phone'] = (string)($f['phone'] ?? '');
    $st['otp_email'] = (string)($f['email'] ?? '');
    $st['form'] = dp_form_state($f);
    dp_state_save($sid, $st);
    return $j;
}

function dp_otp_verify_live(string $sid, array $st, array $f, string $otp): array
{
    $j = bc_otp_verify(DP_OTP_VERIFY, dp_jar_file($sid), (string)$st['csrf'], DP_DEATH, [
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
    ], 90);
    $st['verified'] = true;
    $st['form'] = dp_form_state($f);
    dp_state_save($sid, $st);
    return $j;
}

function dp_multipart(array $fields): array
{
    return bc_multipart($fields);
}

function dp_extract_application_no(string $html): string
{
    return bc_extract_application_no($html, true);
}

function dp_extract_deadline(string $html): string
{
    return bc_extract_deadline($html);
}

function dp_extract_errors(string $html): array
{
    return bc_extract_errors($html);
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
    return bt_apps_dir();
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
    return bt_app_save($ref, $details, [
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
    ]);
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
    // ── Shell context (presentation only; reads the existing session) ──
    // Same role-aware shell as the birth/correction forms: admins get
    // the admin tag/panel link, entrepreneurs the UDC one.
    $dpMe = function_exists('current_user') ? current_user() : null;
    $dpIsAdmin = function_exists('is_admin') ? is_admin() : false;
    $dpName = $dpMe
        ? (trim((string)($dpMe['fullname'] ?? '')) !== '' ? (string)$dpMe['fullname'] : (string)($dpMe['email'] ?? ''))
        : '';
    $dpPhoto = ($dpMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($dpMe['id'] ?? 0)) : '';
    $dpAvatar = $dpPhoto !== '' ? $dpPhoto : repdoc_url('src/assets/image/avatar-udc.svg?v=1');
    $dpPanelHome = $dpIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
    $dpRoleTag = $dpIsAdmin ? 'Admin' : 'UDC Panel';
    $dpLogout = repdoc_url('public/logout.php');
    $dpSite = repdoc_url('');
    $dpTopTitle = $title === 'আবেদন সফলভাবে জমা হয়েছে' ? 'মৃত্যু নিবন্ধন — রেজাল্ট' : 'মৃত্যু নিবন্ধন';
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>' . dp_h($title) . '</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=14">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem(\'bdris-tools-rail\') === \'1\') document.documentElement.classList.add(\'bt-rail\'); } catch (e) {}</script>
</head>
<body class="bt-form">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar ' . ($dpIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc') . '" id="btSidebar" aria-label="' . dp_h($dpRoleTag) . ' panel">
  ' . ($dpIsAdmin ? '
  <div class="bt-brand-row">
    <a class="bt-brand" href="' . dp_h($dpPanelHome) . '" aria-label="Repdoc ' . dp_h($dpRoleTag) . ' — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
      <span class="bt-brand-tag">Admin</span>
    </a>
    <button type="button" class="bt-icon-btn bt-collapse" id="btCollapse" aria-label="সাইডবার ছোট করুন" title="সাইডবার ছোট করুন">
      <span class="mi" aria-hidden="true">chevron_left</span>
    </button>
  </div>

  <div class="bt-nav-search">
    <span class="mi" aria-hidden="true">search</span>
    <input type="search" id="btNavSearch" placeholder="Search menu..." autocomplete="off" aria-label="মেনু খুঁজুন">
    <kbd aria-hidden="true">/</kbd>
  </div>' : '
  <a class="bt-brand-udc" href="' . dp_h($dpPanelHome) . '" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>') . '

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link is-active" href="death.php" aria-current="page"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
  </nav>

  <div class="bt-side-user">
    <img class="bt-avatar" src="' . dp_h($dpAvatar) . '" alt="" aria-hidden="true">
    <span class="bt-who"><strong>' . dp_h($dpName) . '</strong><span>' . dp_h($dpRoleTag) . '</span></span>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="' . dp_h($dpSite) . '" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="' . dp_h($dpLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </span>
  </div>
</aside>

<div class="bt-content">
  <header class="bt-topbar">
    <button type="button" class="bt-icon-btn bt-menu-btn" id="btMenuBtn" aria-label="মেনু খুলুন" aria-controls="btSidebar" aria-expanded="false">
      <span class="mi" aria-hidden="true">menu</span>
    </button>
    <button type="button" class="bt-icon-btn bt-rail-btn" id="btRailBtn" aria-label="সাইডবার দেখান/লুকান" title="সাইডবার দেখান/লুকান" aria-pressed="false">
      <span class="mi" aria-hidden="true">view_sidebar</span>
    </button>
    <a class="bt-topbar-brand" href="' . dp_h($dpPanelHome) . '" aria-label="Repdoc ' . dp_h($dpRoleTag) . ' — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title">' . ($dpIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>') . '<span class="bt-crumb-cur">' . dp_h($dpTopTitle) . '</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <span class="bt-topbar-user"' . ($dpMe ? ' title="' . dp_h((string)($dpMe['email'] ?? '')) . '"' : '') . '>
        <img class="bt-avatar" src="' . dp_h($dpAvatar) . '" alt="" aria-hidden="true">
        <span class="bt-who"><strong>' . dp_h($dpName) . '</strong></span>
      </span>
      <a class="bt-icon-btn" href="' . dp_h($dpLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>
';
}

function dp_page_close(): void
{
    echo <<<'HTML'
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a class="is-active" href="death.php" aria-current="page"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>
<script>
(function () {
  var sidebar = document.getElementById('btSidebar');
  var scrim = document.getElementById('btScrim');
  var menuBtn = document.getElementById('btMenuBtn');
  function setDrawer(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (menuBtn) menuBtn.addEventListener('click', function () {
    setDrawer(!sidebar.classList.contains('is-open'));
  });
  if (scrim) scrim.addEventListener('click', function () { setDrawer(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setDrawer(false);
  });
  var railBtn = document.getElementById('btRailBtn');
  var collapse = document.getElementById('btCollapse');
  function setRail(on) {
    document.documentElement.classList.toggle('bt-rail', on);
    if (railBtn) railBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
  }
  if (railBtn) railBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  if (collapse) collapse.addEventListener('click', function () { setRail(true); });
  var navSearch = document.getElementById('btNavSearch');
  if (navSearch) navSearch.addEventListener('input', function () {
    var q = navSearch.value.trim().toLowerCase();
    document.querySelectorAll('.bt-nav .bt-link').forEach(function (a) {
      var label = a.querySelector('.bt-link-label');
      var t = label ? label.textContent.toLowerCase() : '';
      a.style.display = !q || t.indexOf(q) !== -1 ? '' : 'none';
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && navSearch && document.activeElement !== navSearch && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
      e.preventDefault();
      navSearch.focus();
    }
  });
})();
</script>
</body>
</html>
HTML;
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
    $dpRef = (string)($r['application'] ?? '');
    $dpCopyUrl = $dpRef !== '' ? 'copy.php?id=' . rawurlencode($dpRef) : '';
    $dpIdShown = (string)($r['application_no'] ?? '') !== '' ? (string)$r['application_no'] : $dpRef;
    $dpPick = static function (string $k) use ($row): string {
        return trim((string)($row[$k] ?? ''));
    };
    $dpShow = static function (string $v): string {
        return $v !== '' ? $v : '—';
    };
    $dpCopyText = "মৃত্যু\n\n" . $dpIdShown . "\n\n" . $dpPick('personNameBn') . ' | ' . $dpPick('fatherNameBn') . ' | ' . $dpPick('motherNameBn');
    ?>
    <main class="bt-main" id="dpApp">
    <div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>
    <div class="bd-result">
    <div class="bd-id-card">
    <span class="bd-id-label">আবেদন আইডি</span>
    <div class="bd-id-row">
    <strong class="bd-id-value"><?php echo dp_h($dpShow($dpIdShown)); ?></strong>
    <button type="button" class="bd-copy-btn" id="bdCopyBtn"><span class="mi" aria-hidden="true">content_copy</span><span id="bdCopyBtnText">কপি করুন</span></button>
    </div>
    <div class="bd-id-summary">
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>নাম</span><strong><?php echo dp_h($dpShow($dpPick('personNameBn'))); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">calendar_month</span>জন্ম তারিখ</span><strong><?php echo dp_h($dpShow((string)($f['dob'] ?? ''))); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>পিতার নাম</span><strong><?php echo dp_h($dpShow($dpPick('fatherNameBn'))); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>মাতার নাম</span><strong><?php echo dp_h($dpShow($dpPick('motherNameBn'))); ?></strong></div>
    </div>
    </div>
    <div class="bd-result-actions">
    <?php if ($dpCopyUrl !== '') { ?><a class="bd-btn bd-btn-main" href="<?php echo dp_h($dpCopyUrl); ?>" target="_blank" rel="noopener"><span class="mi" aria-hidden="true">description</span>আবেদন কপি প্রিন্ট</a><?php } ?>
    <a class="bd-btn bd-btn-ghost" href="death.php?restart=1"><span class="mi" aria-hidden="true">add</span>নতুন আবেদন</a>
    <a class="bd-btn bd-btn-ghost" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত আবেদন</a>
    </div>
    </div>
    <?php bt_house_ad('death-result'); ?>
    </main>
    <script>
    (function () {
      var copyBtn = document.getElementById('bdCopyBtn');
      var copyText = document.getElementById('bdCopyBtnText');
      var copyTimer = 0;
      if (copyBtn && copyText) {
        copyBtn.addEventListener('click', function () {
          var text = <?php echo json_encode($dpCopyText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
          function done() {
            copyText.textContent = 'কপি হয়েছে';
            copyBtn.classList.add('is-done');
            window.clearTimeout(copyTimer);
            copyTimer = window.setTimeout(function () {
              copyText.textContent = 'কপি করুন';
              copyBtn.classList.remove('is-done');
            }, 2000);
          }
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(function () { fallback(); });
          } else { fallback(); }
          function fallback() {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
          }
        });
      }
    })();
    </script>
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
<main class="bt-main" id="dpApp">
<div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>
<?php if ($dpBootError !== '') { ?>
<div class="alert err"><strong>বিআরআইএস সংযোগে সমস্যা</strong><br><?php echo dp_h($dpBootError); ?><br><a class="btn btn-ghost btn-sm" style="margin-top:8px" href="death.php?restart=1">আবার চেষ্টা করুন</a></div>
<?php } ?>
<?php if (is_array($dpFlash) && !empty($dpFlash['message'])) { ?>
<div class="alert <?php echo ($dpFlash['type'] ?? '') === 'success' ? 'ok' : (($dpFlash['type'] ?? '') === 'info' ? 'info' : 'err'); ?>"><?php echo dp_h($dpFlash['message']); ?></div>
<?php } ?>

<?php if ($dpShowApplicant) { ?>
<section class="card dp-narrow"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">search</span></span><h2>আবেদনকারীর জন্ম তথ্য সার্চ</h2></div><div class="card-body">
<?php if ($dpBootError !== '') { ?>
<div class="alert err"><?php echo dp_h($dpBootError); ?></div>
<?php } elseif (empty($apSt['captcha'])) { ?>
<div class="alert err">ক্যাপচা লোড হয়নি। <a href="death.php?ap=1">আবার চেষ্টা করুন</a></div>
<?php } else { ?>
<form method="post" action="death.php?ap=1">
<input type="hidden" name="dp_action" value="applicant_search">
<div class="grid2">
<label class="field"><span class="bd-sr-only">আবেদনকারীর জন্ম নিবন্ধন নম্বর *</span><input name="applicantBrnLookup" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['applicantBrn']); ?>" placeholder="আবেদনকারীর জন্ম নিবন্ধন নম্বর *" required></label>
<label class="field"><span class="bd-sr-only">জন্ম তারিখ *</span><input name="applicantDobLookup" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['applicantDob']); ?>" placeholder="জন্ম তারিখ — DD/MM/YYYY *" required></label>
</div>
<div class="dp-captcha-row">
<img src="data:image/png;base64,<?php echo dp_h($apSt['captcha']); ?>" alt="BDRIS captcha">
<label class="field"><span class="bd-sr-only">ক্যাপচা কোড *</span><input name="applicantCaptchaAns" autocomplete="off" placeholder="ক্যাপচা কোড *" required></label>
<button type="submit" class="btn btn-main"><span class="mi" aria-hidden="true">search</span>নাম খুঁজুন</button>
</div>
<div class="actions"><a class="btn btn-ghost" href="death.php"><span class="mi" aria-hidden="true">arrow_back</span>ফিরে যান</a></div>
</form>
<?php } ?>
</div></section>
<?php } ?>

<form method="post" action="death.php" enctype="multipart/form-data" novalidate id="dpForm">
<div id="dpAlert"></div>
<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">search</span></span><h2>মৃত ব্যক্তির জন্ম তথ্য</h2><span class="bd-save-chip" id="dpSaveState"><span class="bd-save-ic"><span class="mi" id="dpSaveIcon">cloud_done</span></span><span id="dpSaveText">অটো-সেভ চালু</span></span></div><div class="card-body">
<?php if (!$hasSearch) { ?>
<div class="grid2">
<label class="field"><span class="bd-sr-only">জন্ম নিবন্ধন নম্বর * (১৭ ডিজিট)</span><input name="brn" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['brn']); ?>" placeholder="জন্ম নিবন্ধন নম্বর * (১৭ ডিজিট)" required></label>
<label class="field"><span class="bd-sr-only">জন্ম তারিখ *</span><input name="dob" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['dob']); ?>" placeholder="জন্ম তারিখ — DD/MM/YYYY *" required></label>
</div>
<?php if (!empty($st['captcha'])) { ?>
<div class="dp-captcha-row">
<img id="dpCaptchaImg" src="data:image/png;base64,<?php echo dp_h($st['captcha']); ?>" alt="BDRIS captcha">
<label class="field"><span class="bd-sr-only">ক্যাপচা কোড *</span><input name="captchaAns" autocomplete="off" placeholder="ক্যাপচা কোড *" required></label>
<button type="submit" name="dp_action" value="search" class="btn btn-main"><span class="mi" aria-hidden="true">search</span>সার্চ করুন</button>
</div>
<?php } else { ?>
<div class="alert err" style="margin-top:14px">ক্যাপচা লোড হয়নি; পেজ রিফ্রেশ করে আবার চেষ্টা করুন।</div>
<?php } ?>
<div class="actions"><a class="btn btn-ghost" href="death.php?restart=1"><span class="mi" aria-hidden="true">restart_alt</span>নতুন আবেদন</a></div>
<?php } else { ?>
<input type="hidden" name="brn" value="<?php echo dp_h($form['brn']); ?>">
<input type="hidden" name="dob" value="<?php echo dp_h($form['dob']); ?>">
<input type="hidden" name="captchaAns" value="<?php echo dp_h($st['captcha_ans']); ?>">
<div class="dp-record">
<h3><?php echo dp_h(($row['personNameBn'] ?? '') . (($row['personNameEn'] ?? '') !== '' ? ' — ' . $row['personNameEn'] : '')); ?></h3>
<p>জন্ম নিবন্ধন: <?php echo dp_h($form['brn']); ?> · জন্ম তারিখ: <?php echo dp_h($form['dob']); ?></p>
<?php if (!empty($row['fatherNameBn'])) { ?><p>পিতা: <?php echo dp_h($row['fatherNameBn']); ?></p><?php } ?>
<?php if (!empty($row['motherNameBn'])) { ?><p>মাতা: <?php echo dp_h($row['motherNameBn']); ?></p><?php } ?>
<?php if (!empty($row['gender'])) { ?><p>লিঙ্গ: <?php echo dp_h($row['gender']); ?></p><?php } ?>
<?php if (!empty($row['registrationOfficeNameBn'])) { ?><p>নিবন্ধন অফিস: <?php echo dp_h($row['registrationOfficeNameBn']); ?></p><?php } ?>
<?php if (!empty($row['phone'])) { ?><p>নিবন্ধিত মোবাইল: <?php echo dp_h($row['phone']); ?></p><?php } ?>
</div>
<div class="actions"><a class="btn btn-ghost" href="death.php?restart=1"><span class="mi" aria-hidden="true">search</span>ভিন্ন জন্ম তথ্য সার্চ</a></div>
<?php } ?>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">event</span></span><h2>মৃত্যুর তথ্য</h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">মৃত্যুর তারিখ *</span><input name="dod" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['dod']); ?>" placeholder="মৃত্যুর তারিখ — DD/MM/YYYY *" required></label>
<label class="field"><span class="bd-sr-only">মৃত্যুর কারণ *</span><select name="cause" required><option value="">মৃত্যুর কারণ নির্বাচন করুন</option><?php foreach ($dpCauses as $id => $name) { echo '<option value="' . dp_h($id) . '"' . ((string)$form['cause'] === (string)$id ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-sr-only">স্বামী / স্ত্রীর জন্ম নিবন্ধন নম্বর (১৭ ডিজিট)</span><input name="spouseBrn" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['spouseBrn']); ?>" placeholder="স্বামী / স্ত্রীর জন্ম নিবন্ধন নম্বর (১৭ ডিজিট)"></label>
<label class="field"><span class="bd-sr-only">স্বামী / স্ত্রীর নাম (বাংলায়)</span><input name="spouseNameBn" value="<?php echo dp_h($form['spouseNameBn']); ?>" placeholder="স্বামী / স্ত্রীর নাম (বাংলায়)"></label>
<label class="field"><span class="bd-sr-only">Spouse name (English)</span><input name="spouseNameEn" value="<?php echo dp_h($form['spouseNameEn']); ?>" placeholder="Spouse name (English)"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">place</span></span><h2>মৃত্যুস্থান</h2><p class="card-sub">বালুয়া ইউনিয়ন পরিষদ, সোনাতলা, বগুড়া — ঠিকানা স্থির।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">বিভাগ / জেলা / উপজেলা</span><input value="রাজশাহী / বগুড়া / সোনাতলা" disabled></label>
<label class="field"><span class="bd-sr-only">ইউনিয়ন পরিষদ</span><input value="বালুয়া ইউনিয়ন পরিষদ" disabled></label>
<label class="field"><span class="bd-sr-only">ওয়ার্ড *</span><select name="deathWard" id="deathWard" required><?php foreach ($dpWards as $id => $name) { echo '<option value="' . dp_h($id) . '" data-no="' . (int)($dpWardNos[$id] ?? 0) . '"' . ((string)$form['deathWard'] === (string)$id ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-sr-only">ডাকঘর / পোস্ট কোড</span><input value="বালুয়াহাট / ৫৮২৬" disabled></label>
<label class="field"><span class="bd-sr-only">গ্রাম/পাড়া/এলাকা *</span><select name="deathVillage" id="deathVillage" required><option value="">এলাকা নির্বাচন করুন</option><?php $dpDeathWardNo = (int)($dpWardNos[$form['deathWard']] ?? 0); foreach ($dpVoterAreas as $areaId => $area) { if ($dpDeathWardNo > 0 && (int)$area['ward'] !== $dpDeathWardNo) { continue; } echo '<option value="' . dp_h($areaId) . '"' . ((string)$form['deathVillage'] === (string)$areaId ? ' selected' : '') . '>' . dp_h($area['bn']) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-sr-only">বাসা ও সড়ক (বাংলায়)</span><input name="deathHouse" value="<?php echo dp_h($form['deathHouse']); ?>" placeholder="বাসা ও সড়ক (বাংলায়)"></label>
<label class="field"><span class="bd-sr-only">বাসা ও সড়ক (English)</span><input name="deathHouseEn" value="<?php echo dp_h($form['deathHouseEn']); ?>" placeholder="House &amp; road (English)"></label>
</div>
<label class="dp-check"><input type="checkbox" name="sameResidence" id="sameResidence"<?php echo $form['sameResidence'] ? ' checked' : ''; ?>> মৃত্যুর সময় বসবাসের ঠিকানা মৃত্যুস্থানের সমান</label>
</div></section>

<section class="card" id="residenceCard"<?php echo $form['sameResidence'] ? ' style="display:none"' : ''; ?>><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">home</span></span><h2>বসবাসের ঠিকানা</h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">গ্রাম/এলাকা *</span><select name="resVillage" id="resVillage"><option value="">এলাকা নির্বাচন করুন</option><?php $dpResWardNo = (int)($dpWardNos[$form['deathWard']] ?? 0); foreach ($dpVoterAreas as $areaId => $area) { if ($dpResWardNo > 0 && (int)$area['ward'] !== $dpResWardNo) { continue; } echo '<option value="' . dp_h($areaId) . '"' . ((string)$form['resVillage'] === (string)$areaId ? ' selected' : '') . '>' . dp_h($area['bn']) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-sr-only">বাসা ও সড়ক (বাংলায়)</span><input name="resHouse" value="<?php echo dp_h($form['resHouse']); ?>" placeholder="বাসা ও সড়ক (বাংলায়)"></label>
<label class="field"><span class="bd-sr-only">বাসা ও সড়ক (English)</span><input name="resHouseEn" value="<?php echo dp_h($form['resHouseEn']); ?>" placeholder="House &amp; road (English)"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">badge</span></span><h2>আবেদনকারী</h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">মৃত ব্যক্তির সাথে সম্পর্ক *</span><select name="relation" id="relation" required><?php foreach ($dpRelations as $id => $name) { echo '<option value="' . dp_h($id) . '"' . ($form['relation'] === $id ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-sr-only">আবেদনকারীর জন্ম নিবন্ধন নম্বর *</span><input name="applicantBrn" inputmode="numeric" maxlength="17" value="<?php echo dp_h($form['applicantBrn']); ?>" placeholder="আবেদনকারীর জন্ম নিবন্ধন নম্বর *"></label>
<label class="field"><span class="bd-sr-only">আবেদনকারীর জন্ম তারিখ *</span><input name="applicantDob" class="date" inputmode="numeric" maxlength="10" value="<?php echo dp_h($form['applicantDob']); ?>" placeholder="আবেদনকারীর জন্ম তারিখ — DD/MM/YYYY *"></label>
<label class="field"><span class="bd-sr-only">আবেদনকারীর নাম (English) *</span><input name="applicantName" value="<?php echo dp_h($form['applicantName']); ?>" placeholder="আবেদনকারীর নাম (English) *"></label>
<label class="field full"><span class="bd-sr-only">মোবাইল নম্বর *</span><input name="phone" inputmode="tel" maxlength="14" value="<?php echo dp_h($form['phone']); ?>" placeholder="মোবাইল নম্বর * — 01XXXXXXXXX" required></label>
<label class="field"><span class="bd-sr-only">ইমেইল</span><input name="email" type="email" value="<?php echo dp_h($form['email']); ?>" placeholder="ইমেইল"></label>
</div>
<div class="actions"><a class="btn btn-ghost btn-sm" href="death.php?ap=1"><span class="mi" aria-hidden="true">search</span>আবেদনকারীর নাম সার্চ করুন</a></div>
<?php if ($form['relation'] === 'SELF') { ?>
<div class="notice">সম্পর্ক “নিজ” হলে আবেদনকারীর জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ সার্চ করা মৃত ব্যক্তির তথ্যের সাথে মিলবে। নাম স্বয়ংক্রিয়ভাবে বসবে।</div>
<?php } ?>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">upload_file</span></span><h2>সংযুক্তি</h2></div><div class="card-body">
<div id="dpFileList"><?php echo dp_attachments_html(is_array($st['attachments'] ?? null) ? $st['attachments'] : []); ?></div>
<div class="grid2" style="margin-top:6px">
<label class="field"><span class="bd-sr-only">ফাইল নির্বাচন *</span><input type="file" name="attachment" accept="image/jpeg,image/png,image/gif"></label>
<label class="field"><span class="bd-sr-only">সংযুক্তির ধরন</span><select name="attachmentType"><?php foreach ($dpAttachmentTypes as $id => $name) { echo '<option value="' . dp_h($id) . '"' . ((string)$id === '44' ? ' selected' : '') . '>' . dp_h($name) . '</option>'; } ?></select></label>
</div>
<div class="actions"><button type="submit" name="dp_action" value="upload" class="btn btn-ghost"><span class="mi" aria-hidden="true">upload</span>সংযুক্তি আপলোড করুন</button></div>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">smartphone</span></span><h2>মোবাইল যাচাই</h2></div><div class="card-body">
<input type="hidden" name="declaration" value="on">
<div class="actions" style="margin-top:0"><button type="submit" name="dp_action" value="validate" class="btn btn-ghost"><span class="mi" aria-hidden="true">fact_check</span>বিআরআইএস যাচাই</button><button type="submit" name="dp_action" value="send_otp" class="btn btn-main"><span class="mi" aria-hidden="true">send</span>OTP পাঠান</button></div>
<div class="dp-otp-box" id="dpOtpBox"<?php echo $otpSent ? '' : ' style="display:none"'; ?>>
<p>OTP পাঠানো হয়েছে <strong id="dpOtpPhone"><?php echo dp_h(dp_mask_phone((string)($st['otp_phone'] ?? ''))); ?></strong> নম্বরে। কোডটি নিচে দিন।</p>
<p class="muted" id="dpOtpTime" style="margin:0 0 8px<?php echo !empty($st['otp_sent_at']) ? '' : ';display:none'; ?>"><?php echo dp_h(!empty($st['otp_sent_at']) ? date('d/m/Y, h:i A', (int)$st['otp_sent_at']) : ''); ?></p>
<label class="field"><span class="bd-sr-only">OTP কোড *</span><input name="otp" inputmode="numeric" maxlength="8" autocomplete="one-time-code" placeholder="OTP কোড *"></label>
<div class="actions"><button type="submit" name="dp_action" value="submit" class="btn btn-main"><span class="mi" aria-hidden="true">send</span>OTP যাচাই ও আবেদন জমা দিন</button></div>
</div>
<div class="notice" id="dpOtpNotice"<?php echo $otpSent ? ' style="display:none"' : ''; ?>>OTP পাঠানোর আগে “বিআরআইএস যাচাই” চাপলে সংযুক্তি ও তথ্য আগেই যাচাই করা যাবে।</div>
</div></section>
</form>
<?php bt_house_ad('death-form'); ?>
</main>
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
        saveState.className = 'bd-save-chip' + (cls === 'saving' ? ' is-saving' : (cls === 'saved' ? ' is-saved' : (cls === 'error' ? ' is-error' : '')));
        var t = document.getElementById('dpSaveText');
        if (t) t.textContent = msg;
        var i = document.getElementById('dpSaveIcon');
        if (i) i.textContent = cls === 'saving' ? 'sync' : (cls === 'error' ? 'error' : 'cloud_done');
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
