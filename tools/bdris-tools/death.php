<?php
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/guard.php';

function dp_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dp_num($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function dp_digits(string $v): string
{
    return strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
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

function dp_apps_dir(): string
{
    $dir = FF_CACHE . 'apps/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function dp_new_ref(): string
{
    $dir = dp_apps_dir();
    do {
        $ref = 'DR-' . date('Ymd-His') . '-' . random_int(100, 999);
    } while (is_file($dir . $ref . '.json'));
    return $ref;
}

function dp_save(array $details): bool
{
    $dir = dp_apps_dir();
    $ref = (string)($details['application'] ?? '');
    if ($ref === '' || !is_dir($dir) || !is_writable($dir)) {
        return false;
    }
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
        'application' => $ref,
        'submitted_at' => (string)($details['submitted_at'] ?? ''),
        'submitted_iso' => (string)($details['submitted_iso'] ?? ''),
        'office' => (string)($details['office'] ?? ''),
        'deadline' => '',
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

$dpCauses = [
    'ক্রনিক লিভার রোগ', 'উচ্চ জায়গা হতে পড়ে গিয়ে মৃত্যু', 'কার্ডিওজেনিক শক', 'ব্রট ডেড',
    'আনএটেনডেন্ট ডেথ', 'এ্যাসপিরেশন নিউমোনিয়া', 'সড়ক দুর্ঘটনা জনিত কারণ', 'এআরডিএস',
    'এমআই', 'সেপটিসেমিয়া', 'সিওপিডি', 'ডায়াবেটিস', 'উচ্চ রক্তচাপ', 'হৃদক্রিয়া বন্ধ হয়ে',
    'আত্মহত্যা', 'সিকেডি - কিডনি জনিত রোগ', 'হেমারেজিক ডেঙ্গু', 'পানিতে ডুবে',
    'ইলেক্ট্রোলাইট ইমব্যালেন্স', 'হত্যা', 'কোভিড ১৯', 'প্রাকৃতিক দুর্যোগ', 'সর্পদংশন',
    'মোডসের সাথে অ্যাকুট স্টেমি', 'ট্রান্সমিনিটিস', 'আগুনে পুড়ে মৃত্যু', 'শারীরিক অসুস্থতা',
    'বৈদ্যুতিক শক', 'মাতৃমৃত্যু', 'পোস্ট সিএবিজি', 'কার্ডিয়াক আরএসটি', 'উদরাময়',
    'স্বাভাবিক অবস্থায় মৃত্যুবরণ', 'ক্যান্সারে আক্রান্ত হয়ে মৃত্যুবরণ', 'ট্রেন দুর্ঘটনা',
    'প্যারালাইসিস', 'স্ট্রোক', 'ফুসফুসের সংক্রমণ', 'অন্যান্য',
];
$dpDivisions = ['বরিশাল বিভাগ', 'চট্টগ্রাম বিভাগ', 'ঢাকা বিভাগ', 'খুলনা বিভাগ', 'ময়মনসিংহ বিভাগ', 'রাজশাহী বিভাগ', 'রংপুর বিভাগ', 'সিলেট বিভাগ'];
$dpRelations = ['পিতা', 'মাতা', 'স্বামী/স্ত্রী', 'পুত্র', 'কন্যা', 'ভাই', 'বোন', 'অভিভাবক', 'অন্যান্য'];
$dpGenders = ['পুরুষ', 'মহিলা', 'তৃতীয় লিঙ্গ'];

$dpErrors = [];
$dpSuccess = null;
$dpSelf = basename(__FILE__);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brn = preg_replace('/\D+/', '', dp_digits(dp_post('brn'))) ?? '';
    $dob = dp_date(dp_post('dob'));
    $dod = dp_date(dp_post('dod'));
    $nameBn = dp_post('nameBn');
    $nameEn = dp_post('nameEn');
    $fatherBn = dp_post('fatherBn');
    $fatherEn = dp_post('fatherEn');
    $motherBn = dp_post('motherBn');
    $motherEn = dp_post('motherEn');
    $gender = dp_post('gender');
    $cause = dp_post('cause');
    $spouseBrn = preg_replace('/\D+/', '', dp_digits(dp_post('spouseBrn'))) ?? '';
    $spouseNameBn = dp_post('spouseNameBn');
    $spouseNameEn = dp_post('spouseNameEn');
    $deathDiv = dp_post('deathDiv');
    $deathDist = dp_post('deathDist');
    $deathCity = dp_post('deathCity');
    $deathUnion = dp_post('deathUnion');
    $deathVillage = dp_post('deathVillage');
    $deathPost = dp_post('deathPost');
    $deathHouse = dp_post('deathHouse');
    $residenceSame = dp_post('residenceSame') === 'on';
    $resDiv = dp_post('resDiv');
    $resDist = dp_post('resDist');
    $resCity = dp_post('resCity');
    $resUnion = dp_post('resUnion');
    $resVillage = dp_post('resVillage');
    $resPost = dp_post('resPost');
    $resHouse = dp_post('resHouse');
    $relation = dp_post('relation');
    $applicantName = dp_post('applicantName');
    $applicantBrn = preg_replace('/\D+/', '', dp_digits(dp_post('applicantBrn'))) ?? '';
    $applicantNid = preg_replace('/\D+/', '', dp_digits(dp_post('applicantNid'))) ?? '';
    $applicantAddress = dp_post('applicantAddress');
    $phone = preg_replace('/\D+/', '', dp_digits(dp_post('phone'))) ?? '';
    if (strlen($phone) === 13 && str_starts_with($phone, '880')) {
        $phone = '0' . substr($phone, 3);
    }
    $email = dp_post('email');
    $attachmentsNote = dp_post('attachmentsNote');

    if (strlen($brn) !== 17) {
        $dpErrors[] = 'জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if ($dob === '') {
        $dpErrors[] = 'মৃত ব্যক্তির জন্ম তারিখ DD/MM/YYYY আকারে দিন';
    }
    if ($nameBn === '') {
        $dpErrors[] = 'মৃত ব্যক্তির নাম (বাংলা) দিন';
    }
    if (!in_array($gender, $dpGenders, true)) {
        $dpErrors[] = 'লিঙ্গ নির্বাচন করুন';
    }
    if ($dod === '') {
        $dpErrors[] = 'মৃত্যুর তারিখ DD/MM/YYYY আকারে দিন';
    }
    if ($dob !== '' && $dod !== '') {
        $dobTs = strtotime(str_replace('/', '-', $dob));
        $dodTs = strtotime(str_replace('/', '-', $dod));
        if ($dodTs !== false && $dobTs !== false && $dodTs < $dobTs) {
            $dpErrors[] = 'মৃত্যুর তারিখ জন্ম তারিখের আগে হতে পারে না';
        }
    }
    if (!in_array($cause, $dpCauses, true)) {
        $dpErrors[] = 'মৃত্যুর কারণ নির্বাচন করুন';
    }
    if ($spouseBrn !== '' && strlen($spouseBrn) !== 17) {
        $dpErrors[] = 'স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if (!in_array($deathDiv, $dpDivisions, true)) {
        $dpErrors[] = 'মৃত্যুস্থানের বিভাগ নির্বাচন করুন';
    }
    if ($deathDist === '' || $deathCity === '' || $deathVillage === '') {
        $dpErrors[] = 'মৃত্যুস্থানের জেলা, উপজেলা ও গ্রাম/এলাকা দিন';
    }
    if (!$residenceSame) {
        if (!in_array($resDiv, $dpDivisions, true)) {
            $dpErrors[] = 'বসবাসের ঠিকানার বিভাগ নির্বাচন করুন';
        }
        if ($resDist === '' || $resCity === '' || $resVillage === '') {
            $dpErrors[] = 'বসবাসের ঠিকানার জেলা, উপজেলা ও গ্রাম/এলাকা দিন';
        }
    }
    if (!in_array($relation, $dpRelations, true)) {
        $dpErrors[] = 'আবেদনকারীর সম্পর্ক নির্বাচন করুন';
    }
    if ($applicantName === '') {
        $dpErrors[] = 'আবেদনকারীর নাম দিন';
    }
    if ($applicantBrn !== '' && strlen($applicantBrn) !== 17) {
        $dpErrors[] = 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if ($applicantNid !== '' && (strlen($applicantNid) < 10 || strlen($applicantNid) > 17)) {
        $dpErrors[] = 'আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর সঠিক নয়';
    }
    if ($applicantBrn === '' && $applicantNid === '') {
        $dpErrors[] = 'আবেদনকারীর জন্ম নিবন্ধন বা জাতীয় পরিচয়পত্র নম্বর দিন';
    }
    if (!preg_match('/^01[3-9]\d{8}$/', $phone)) {
        $dpErrors[] = 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন';
    }
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $dpErrors[] = 'ইমেইল ঠিকানা সঠিক নয়';
    }
    if (dp_post('declaration') !== 'on') {
        $dpErrors[] = 'ঘোষণা সম্মতি দিন';
    }

    if (!$dpErrors) {
        $deathPlace = implode(', ', array_filter([
            $deathHouse, $deathVillage, $deathUnion, $deathCity, $deathDist, $deathDiv, 'বাংলাদেশ',
        ], function ($v) {
            return trim((string)$v) !== '';
        }));
        if ($residenceSame) {
            $resDiv = $deathDiv;
            $resDist = $deathDist;
            $resCity = $deathCity;
            $resUnion = $deathUnion;
            $resVillage = $deathVillage;
            $resPost = $deathPost;
            $resHouse = $deathHouse;
        }
        $residence = implode(', ', array_filter([
            $resHouse, $resVillage, $resUnion, $resCity, $resDist, $resDiv, 'বাংলাদেশ',
        ], function ($v) {
            return trim((string)$v) !== '';
        }));
        $ref = dp_new_ref();
        $details = [
            'kind' => 'death',
            'application' => $ref,
            'submitted_at' => date('d/m/Y, h:i A'),
            'submitted_iso' => date('c'),
            'office' => 'বালুয়া ইউনিয়ন পরিষদ',
            'name_bn' => $nameBn,
            'name_en' => $nameEn,
            'dob' => $dob,
            'dod' => $dod,
            'brn' => $brn,
            'gender' => $gender,
            'father_bn' => $fatherBn,
            'father_en' => $fatherEn,
            'mother_bn' => $motherBn,
            'mother_en' => $motherEn,
            'cause' => $cause,
            'spouse_brn' => $spouseBrn,
            'spouse_name_bn' => $spouseNameBn,
            'spouse_name_en' => $spouseNameEn,
            'death_place' => $deathPlace,
            'death_div' => $deathDiv,
            'death_dist' => $deathDist,
            'death_city' => $deathCity,
            'death_union' => $deathUnion,
            'death_village' => $deathVillage,
            'death_post' => $deathPost,
            'death_house' => $deathHouse,
            'residence_same' => $residenceSame,
            'residence' => $residence,
            'relation' => $relation,
            'applicant_name' => $applicantName,
            'applicant_brn' => $applicantBrn,
            'applicant_nid' => $applicantNid,
            'applicant_address' => $applicantAddress,
            'phone' => $phone,
            'email' => $email,
            'attachments_note' => $attachmentsNote,
            'declaration' => true,
        ];
        if (dp_save($details)) {
            $dpSuccess = $details;
        } else {
            $dpErrors[] = 'আবেদন সংরক্ষণ করা যায়নি, আবার চেষ্টা করুন';
        }
    }
}

function dp_page_open(string $title): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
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
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--ink:#132a20;--muted:#63766c;--line:#e2eae5;--paper:#f3f7f4;--card:#fff;--brand:#0f5e43;--brand-deep:#0a4230;--danger:#b42318;--ok:#0d7a4c;--radius:15px;--shadow-1:0 1px 2px rgba(16,42,34,.04),0 2px 8px -2px rgba(16,42,34,.05);--shadow-2:0 1px 2px rgba(16,42,34,.04),0 18px 40px -24px rgba(16,42,34,.18);--font-bn:\'Hind Siliguri\',\'Noto Sans Bengali\',system-ui,-apple-system,\'Segoe UI\',sans-serif;--font-en:\'Inter\',system-ui,-apple-system,\'Segoe UI\',sans-serif}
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
@media(max-width:700px){.grid2{grid-template-columns:1fr}.kv{grid-template-columns:1fr}.card-head,.card-body{padding-left:16px;padding-right:16px}.hero strong{font-size:20px}}
@media print{.top,.actions,.notice,footer,.no-print{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%}.card{box-shadow:none;border:0;margin:0;border-radius:0}.hero{background:#fff;color:#000;border:1px solid #bbb;box-shadow:none}.hero span{opacity:1;color:#444}.kv{break-inside:avoid}}
</style>
<link rel="stylesheet" href="assets/repdoc/forms.css">
</head>
<body>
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

function dp_row(string $label, string $value): void
{
    if (trim($value) === '' || $value === '—') {
        return;
    }
    echo '<span>' . dp_h($label) . '</span><strong>' . dp_h($value) . '</strong>';
}

if ($dpSuccess !== null) {
    $d = $dpSuccess;
    $pick = function (string $k, string $fallback = '—') use ($d): string {
        $v = trim((string)($d[$k] ?? ''));
        return $v !== '' ? $v : $fallback;
    };
    dp_page_open('আবেদন সংরক্ষিত হয়েছে');
    ?>
    <main><div class="wrap">
    <div class="card"><div class="card-body">
    <div class="hero"><div><span>আবেদন রেফারেন্স নম্বর</span><strong><?php echo dp_h($pick('application')); ?></strong></div><div><span>জমার সময়</span><strong class="time"><?php echo dp_h($pick('submitted_at')); ?></strong></div></div>
    <div class="sec-title" style="margin-top:18px"><span class="num">১</span>মৃত ব্যক্তির তথ্য</div>
    <div class="kv">
    <?php dp_row('নাম (বাংলা)', $pick('name_bn')); dp_row('নাম (English)', $pick('name_en')); dp_row('জন্ম নিবন্ধন নম্বর', $pick('brn')); dp_row('জন্ম তারিখ', $pick('dob')); dp_row('মৃত্যুর তারিখ', $pick('dod')); dp_row('লিঙ্গ', $pick('gender')); dp_row('পিতার নাম', $pick('father_bn')); dp_row('মাতার নাম', $pick('mother_bn')); ?>
    </div>
    <div class="sec-title"><span class="num">২</span>মৃত্যুর তথ্য</div>
    <div class="kv">
    <?php dp_row('মৃত্যুর কারণ', $pick('cause')); dp_row('স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর', $pick('spouse_brn')); dp_row('স্বামী/স্ত্রীর নাম (বাংলা)', $pick('spouse_name_bn')); dp_row('স্বামী/স্ত্রীর নাম (English)', $pick('spouse_name_en')); ?>
    </div>
    <div class="sec-title"><span class="num">৩</span>মৃত্যুস্থান ও বসবাসের ঠিকানা</div>
    <div class="kv">
    <?php dp_row('মৃত্যুস্থান', $pick('death_place')); dp_row('মৃত্যুর সময় বসবাসের ঠিকানা', $pick('residence')); ?>
    </div>
    <div class="sec-title"><span class="num">৪</span>তথ্য প্রদানকারী/আবেদনকারী</div>
    <div class="kv">
    <?php dp_row('সম্পর্ক', $pick('relation')); dp_row('আবেদনকারীর নাম', $pick('applicant_name')); dp_row('জন্ম নিবন্ধন নম্বর', $pick('applicant_brn')); dp_row('জাতীয় পরিচয়পত্র নম্বর', $pick('applicant_nid')); dp_row('ঠিকানা', $pick('applicant_address')); dp_row('মোবাইল', $pick('phone')); dp_row('ইমেইল', $pick('email')); dp_row('সংযুক্তির বিবরণ', $pick('attachments_note')); ?>
    </div>
    <div class="notice">আবেদনটি স্থানীয়ভাবে সংরক্ষণ হয়েছে। প্রিন্ট করে রেখে নিবন্ধক কার্যালয়ে প্রয়োজনীয় কাগজপত্রসহ যোগাযোগ করুন।</div>
    <div class="actions no-print" style="margin-top:18px"><button type="button" class="btn btn-main" onclick="window.print()">প্রিন্ট / PDF</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a><a class="btn btn-ghost" href="<?php echo dp_h($dpSelf); ?>">নতুন মৃত্যু আবেদন</a></div>
    </div></div>
    </div></main>
    <?php
    dp_page_close();
    exit;
}

$v = function (string $k, string $d = '') {
    return dp_h(dp_post($k, $d));
};
$isSel = function (string $value, string $current): string {
    return $value === $current ? ' selected' : '';
};
$sameChecked = dp_post('residenceSame') === 'on';
dp_page_open('মৃত্যু নিবন্ধন আবেদন');
?>
<main><div class="wrap">
<?php if ($dpErrors) { ?>
<div class="alert"><strong>আবেদন সম্পন্ন হয়নি</strong><ul><?php foreach ($dpErrors as $e) { echo '<li>' . dp_h($e) . '</li>'; } ?></ul></div>
<?php } ?>
<form method="post" action="<?php echo dp_h($dpSelf); ?>" novalidate>

<section class="card"><div class="card-head"><h1><span class="num">১</span>মৃত ব্যক্তির তথ্য</h1><p>জন্ম নিবন্ধন সনদ অনুযায়ী তথ্য দিন।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="brn" inputmode="numeric" maxlength="17" value="<?php echo $v('brn'); ?>" placeholder="১৭ ডিজিট" required></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="dob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('dob'); ?>" placeholder="DD/MM/YYYY" required></label>
<label class="field"><span>নাম (বাংলা) <b>*</b></span><input name="nameBn" value="<?php echo $v('nameBn'); ?>" required></label>
<label class="field"><span>নাম (English)</span><input name="nameEn" value="<?php echo $v('nameEn'); ?>"></label>
<label class="field"><span>লিঙ্গ <b>*</b></span><select name="gender" required><option value="">নির্বাচন করুন</option><?php foreach ($dpGenders as $g) { echo '<option value="' . dp_h($g) . '"' . $isSel($g, dp_post('gender')) . '>' . dp_h($g) . '</option>'; } ?></select></label>
<label class="field"><span>পিতার নাম (বাংলা)</span><input name="fatherBn" value="<?php echo $v('fatherBn'); ?>"></label>
<label class="field"><span>মাতার নাম (বাংলা)</span><input name="motherBn" value="<?php echo $v('motherBn'); ?>"></label>
<label class="field"><span>পিতার নাম (English)</span><input name="fatherEn" value="<?php echo $v('fatherEn'); ?>"></label>
<label class="field"><span>মাতার নাম (English)</span><input name="motherEn" value="<?php echo $v('motherEn'); ?>"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">২</span>মৃত্যুর তথ্য</h1></div><div class="card-body">
<div class="grid2">
<label class="field"><span>মৃত্যুর তারিখ <b>*</b></span><input name="dod" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('dod'); ?>" placeholder="DD/MM/YYYY" required></label>
<label class="field"><span>মৃত্যুর কারণ <b>*</b></span><select name="cause" required><option value="">নির্বাচন করুন</option><?php foreach ($dpCauses as $c) { echo '<option value="' . dp_h($c) . '"' . $isSel($c, dp_post('cause')) . '>' . dp_h($c) . '</option>'; } ?></select></label>
<label class="field"><span>স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর</span><input name="spouseBrn" inputmode="numeric" maxlength="17" value="<?php echo $v('spouseBrn'); ?>"></label>
<label class="field"><span>স্বামী/স্ত্রীর নাম (বাংলা)</span><input name="spouseNameBn" value="<?php echo $v('spouseNameBn'); ?>"></label>
<label class="field"><span>স্বামী/স্ত্রীর নাম (English)</span><input name="spouseNameEn" value="<?php echo $v('spouseNameEn'); ?>"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৩</span>মৃত্যুস্থান</h1></div><div class="card-body">
<div class="grid2">
<label class="field"><span>বিভাগ <b>*</b></span><select name="deathDiv" required><option value="">নির্বাচন করুন</option><?php foreach ($dpDivisions as $dv) { echo '<option value="' . dp_h($dv) . '"' . $isSel($dv, dp_post('deathDiv')) . '>' . dp_h($dv) . '</option>'; } ?></select></label>
<label class="field"><span>জেলা <b>*</b></span><input name="deathDist" value="<?php echo $v('deathDist'); ?>" required></label>
<label class="field"><span>উপজেলা/সিটি কর্পোরেশন <b>*</b></span><input name="deathCity" value="<?php echo $v('deathCity'); ?>" required></label>
<label class="field"><span>ইউনিয়ন/পৌরসভা</span><input name="deathUnion" value="<?php echo $v('deathUnion'); ?>"></label>
<label class="field"><span>গ্রাম/পাড়া/এলাকা <b>*</b></span><input name="deathVillage" value="<?php echo $v('deathVillage'); ?>" required></label>
<label class="field"><span>ডাকঘর</span><input name="deathPost" value="<?php echo $v('deathPost'); ?>"></label>
<label class="field"><span>বাসা ও সড়ক</span><input name="deathHouse" value="<?php echo $v('deathHouse'); ?>"></label>
</div>
<label class="check"><input type="checkbox" name="residenceSame" id="residenceSame"<?php echo $sameChecked ? ' checked' : ''; ?>> মৃত্যুর সময় বসবাসের ঠিকানা মৃত্যুস্থানের সমান</label>
</div></section>

<section class="card" id="residenceCard"><div class="card-head"><h1><span class="num">৪</span>মৃত্যুর সময় বসবাসের ঠিকানা</h1></div><div class="card-body">
<div class="grid2">
<label class="field"><span>বিভাগ <b>*</b></span><select name="resDiv" id="resDiv"><option value="">নির্বাচন করুন</option><?php foreach ($dpDivisions as $dv) { echo '<option value="' . dp_h($dv) . '"' . $isSel($dv, dp_post('resDiv')) . '>' . dp_h($dv) . '</option>'; } ?></select></label>
<label class="field"><span>জেলা <b>*</b></span><input name="resDist" id="resDist" value="<?php echo $v('resDist'); ?>"></label>
<label class="field"><span>উপজেলা/সিটি কর্পোরেশন <b>*</b></span><input name="resCity" id="resCity" value="<?php echo $v('resCity'); ?>"></label>
<label class="field"><span>ইউনিয়ন/পৌরসভা</span><input name="resUnion" id="resUnion" value="<?php echo $v('resUnion'); ?>"></label>
<label class="field"><span>গ্রাম/পাড়া/এলাকা <b>*</b></span><input name="resVillage" id="resVillage" value="<?php echo $v('resVillage'); ?>"></label>
<label class="field"><span>ডাকঘর</span><input name="resPost" id="resPost" value="<?php echo $v('resPost'); ?>"></label>
<label class="field"><span>বাসা ও সড়ক</span><input name="resHouse" id="resHouse" value="<?php echo $v('resHouse'); ?>"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৫</span>তথ্য প্রদানকারী/আবেদনকারী</h1></div><div class="card-body">
<div class="grid2">
<label class="field"><span>মৃত ব্যক্তির সাথে সম্পর্ক <b>*</b></span><select name="relation" required><option value="">নির্বাচন করুন</option><?php foreach ($dpRelations as $r) { echo '<option value="' . dp_h($r) . '"' . $isSel($r, dp_post('relation')) . '>' . dp_h($r) . '</option>'; } ?></select></label>
<label class="field"><span>আবেদনকারীর নাম <b>*</b></span><input name="applicantName" value="<?php echo $v('applicantName'); ?>" required></label>
<label class="field"><span>জন্ম নিবন্ধন নম্বর</span><input name="applicantBrn" inputmode="numeric" maxlength="17" value="<?php echo $v('applicantBrn'); ?>"></label>
<label class="field"><span>জাতীয় পরিচয়পত্র নম্বর</span><input name="applicantNid" inputmode="numeric" maxlength="17" value="<?php echo $v('applicantNid'); ?>"><small>জন্ম নিবন্ধন বা জাতীয় পরিচয়পত্রের যেকোনো একটি দিন।</small></label>
<label class="field"><span>মোবাইল নম্বর <b>*</b></span><input name="phone" inputmode="tel" maxlength="14" value="<?php echo $v('phone'); ?>" placeholder="01XXXXXXXXX" required></label>
<label class="field"><span>ইমেইল</span><input name="email" type="email" value="<?php echo $v('email'); ?>"></label>
<label class="field full"><span>আবেদনকারীর ঠিকানা</span><textarea name="applicantAddress" rows="2"><?php echo $v('applicantAddress'); ?></textarea></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৬</span>সংযুক্তি ও ঘোষণা</h1></div><div class="card-body">
<label class="field"><span>সংযুক্তির বিবরণ (ঐচ্ছিক)</span><textarea name="attachmentsNote" rows="2" placeholder="যেমন: মৃত্যুর প্রত্যয়নপত্র, জন্ম নিবন্ধন সনদের কপি"><?php echo $v('attachmentsNote'); ?></textarea></label>
<label class="check"><input type="checkbox" name="declaration" required> আমি সজ্ঞানে ঘোষণা করছি যে, উপরোক্ত তথ্য সঠিক এবং অন্য কোথাও মৃত্যু নিবন্ধন হয়নি। <b>*</b></label>
<div class="notice">এই ফর্মটি আবেদনের তথ্য স্থানীয়ভাবে সংরক্ষণ করে। সংরক্ষিত আবেদন তালিকা ও রিপোর্ট <a href="saved.php">সংরক্ষিত আবেদন</a> পেজে দেখা যাবে।</div>
<div class="actions" style="margin-top:16px"><button type="submit" class="btn btn-main">আবেদন জমা দিন</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a></div>
</div></section>
</form>
</div></main>
<script>
(function () {
    var same = document.getElementById('residenceSame');
    var card = document.getElementById('residenceCard');
    var pairs = [['resDiv','deathDiv'],['resDist','deathDist'],['resCity','deathCity'],['resUnion','deathUnion'],['resVillage','deathVillage'],['resPost','deathPost'],['resHouse','deathHouse']];
    function sync() {
        var on = same && same.checked;
        if (card) card.classList.toggle('hidden', !!on);
        pairs.forEach(function (p) {
            var to = document.getElementsByName(p[0])[0];
            var from = document.getElementsByName(p[1])[0];
            if (on && to && from) to.value = from.value;
        });
    }
    if (same) same.addEventListener('change', sync);
    pairs.forEach(function (p) {
        var from = document.getElementsByName(p[1])[0];
        var to = document.getElementsByName(p[0])[0];
        if (from && to) from.addEventListener('input', function () { if (same && same.checked) to.value = from.value; });
        if (from && to) from.addEventListener('change', function () { if (same && same.checked) to.value = from.value; });
    });
    document.querySelectorAll('input.date').forEach(function (el) {
        el.addEventListener('blur', function () {
            var d = String(el.value || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\D/g, '');
            if (d.length === 8) el.value = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
        });
    });
    sync();
})();
</script>
<?php
dp_page_close();
