<?php
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/guard.php';

function cp_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cp_num($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function cp_digits(string $v): string
{
    return strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
}

function cp_date(string $v): string
{
    $v = trim(cp_digits($v));
    if (!preg_match('~^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$~', $v, $m)) {
        return '';
    }
    if (!checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
        return '';
    }
    return sprintf('%02d/%02d/%04d', $m[1], $m[2], $m[3]);
}

function cp_post(string $k, string $d = ''): string
{
    $v = $_POST[$k] ?? $d;
    return is_scalar($v) ? trim((string)$v) : $d;
}

function cp_apps_dir(): string
{
    $dir = FF_CACHE . 'apps/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function cp_new_ref(): string
{
    $dir = cp_apps_dir();
    do {
        $ref = 'CR-' . date('Ymd-His') . '-' . random_int(100, 999);
    } while (is_file($dir . $ref . '.json'));
    return $ref;
}

function cp_save(array $details): bool
{
    $dir = cp_apps_dir();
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
        'kind' => 'correction',
        'application' => $ref,
        'submitted_at' => (string)($details['submitted_at'] ?? ''),
        'submitted_iso' => (string)($details['submitted_iso'] ?? ''),
        'office' => (string)($details['office'] ?? ''),
        'deadline' => '',
        'name_bn' => (string)($details['name_bn'] ?? ''),
        'name_en' => (string)($details['name_en'] ?? ''),
        'dob' => (string)($details['dob'] ?? ''),
        'gender' => (string)($details['gender'] ?? ''),
        'phone' => (string)($details['phone'] ?? ''),
        'email' => (string)($details['email'] ?? ''),
        'correction_type' => (string)($details['correction_type'] ?? ''),
        'corrected_name_bn' => (string)($details['corrected_name_bn'] ?? ''),
        'corrected_name_en' => (string)($details['corrected_name_en'] ?? ''),
        'corrected_dob' => (string)($details['corrected_dob'] ?? ''),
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

$cpTypes = [
    'নামের বানান সংশোধন', 'জন্ম তারিখ সংশোধন', 'পিতা-মাতার নাম সংশোধন',
    'লিঙ্গ সংশোধন', 'ঠিকানা সংশোধন', 'জন্ম নিবন্ধন নম্বর সংশোধন', 'অন্যান্য',
];
$cpGenders = ['পুরুষ', 'মহিলা', 'তৃতীয় লিঙ্গ'];
$cpRelations = ['পিতা', 'মাতা', 'স্বামী/স্ত্রী', 'পুত্র', 'কন্যা', 'ভাই', 'বোন', 'অভিভাবক', 'অন্যান্য'];

$cpErrors = [];
$cpSuccess = null;
$cpSelf = basename(__FILE__);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brn = preg_replace('/\D+/', '', cp_digits(cp_post('brn'))) ?? '';
    $nameBn = cp_post('nameBn');
    $nameEn = cp_post('nameEn');
    $dob = cp_date(cp_post('dob'));
    $gender = cp_post('gender');
    $fatherBn = cp_post('fatherBn');
    $motherBn = cp_post('motherBn');
    $correctionType = cp_post('correctionType');
    $correctedNameBn = cp_post('correctedNameBn');
    $correctedNameEn = cp_post('correctedNameEn');
    $correctedDobRaw = cp_post('correctedDob');
    $correctedDob = cp_date($correctedDobRaw);
    $correctedFatherBn = cp_post('correctedFatherBn');
    $correctedMotherBn = cp_post('correctedMotherBn');
    $correctedGender = cp_post('correctedGender');
    $correctionDetails = cp_post('correctionDetails');
    $relation = cp_post('relation');
    $applicantName = cp_post('applicantName');
    $applicantBrn = preg_replace('/\D+/', '', cp_digits(cp_post('applicantBrn'))) ?? '';
    $applicantNid = preg_replace('/\D+/', '', cp_digits(cp_post('applicantNid'))) ?? '';
    $applicantAddress = cp_post('applicantAddress');
    $phone = preg_replace('/\D+/', '', cp_digits(cp_post('phone'))) ?? '';
    if (strlen($phone) === 13 && str_starts_with($phone, '880')) {
        $phone = '0' . substr($phone, 3);
    }
    $email = cp_post('email');
    $attachmentsNote = cp_post('attachmentsNote');

    if (strlen($brn) !== 17) {
        $cpErrors[] = 'জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if ($nameBn === '') {
        $cpErrors[] = 'বর্তমান নাম (বাংলা) দিন';
    }
    if ($dob === '') {
        $cpErrors[] = 'বর্তমান জন্ম তারিখ DD/MM/YYYY আকারে দিন';
    }
    if (!in_array($gender, $cpGenders, true)) {
        $cpErrors[] = 'বর্তমান লিঙ্গ নির্বাচন করুন';
    }
    if (!in_array($correctionType, $cpTypes, true)) {
        $cpErrors[] = 'সংশোধনের ধরন নির্বাচন করুন';
    }
    if ($correctedDobRaw !== '' && $correctedDob === '') {
        $cpErrors[] = 'সংশোধিত জন্ম তারিখ DD/MM/YYYY আকারে দিন';
    }
    if ($correctedGender !== '' && !in_array($correctedGender, $cpGenders, true)) {
        $cpErrors[] = 'সংশোধিত লিঙ্গ নির্বাচন করুন';
    }
    if ($correctionDetails === '') {
        $cpErrors[] = 'সংশোধনের বিবরণ ও কারণ লিখুন';
    }
    if ($correctionType === 'নামের বানান সংশোধন' && $correctedNameBn === '' && $correctedNameEn === '') {
        $cpErrors[] = 'সংশোধিত নাম (বাংলা বা English) দিন';
    }
    if ($correctionType === 'জন্ম তারিখ সংশোধন' && $correctedDob === '') {
        $cpErrors[] = 'সংশোধিত জন্ম তারিখ দিন';
    }
    if ($correctionType === 'পিতা-মাতার নাম সংশোধন' && $correctedFatherBn === '' && $correctedMotherBn === '') {
        $cpErrors[] = 'সংশোধিত পিতা বা মাতার নাম দিন';
    }
    if ($correctionType === 'লিঙ্গ সংশোধন' && $correctedGender === '') {
        $cpErrors[] = 'সংশোধিত লিঙ্গ নির্বাচন করুন';
    }
    if (!in_array($relation, $cpRelations, true)) {
        $cpErrors[] = 'আবেদনকারীর সম্পর্ক নির্বাচন করুন';
    }
    if ($applicantName === '') {
        $cpErrors[] = 'আবেদনকারীর নাম দিন';
    }
    if ($applicantBrn !== '' && strlen($applicantBrn) !== 17) {
        $cpErrors[] = 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if ($applicantNid !== '' && (strlen($applicantNid) < 10 || strlen($applicantNid) > 17)) {
        $cpErrors[] = 'আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর সঠিক নয়';
    }
    if ($applicantBrn === '' && $applicantNid === '') {
        $cpErrors[] = 'আবেদনকারীর জন্ম নিবন্ধন বা জাতীয় পরিচয়পত্র নম্বর দিন';
    }
    if (!preg_match('/^01[3-9]\d{8}$/', $phone)) {
        $cpErrors[] = 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন';
    }
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $cpErrors[] = 'ইমেইল ঠিকানা সঠিক নয়';
    }
    if (cp_post('declaration') !== 'on') {
        $cpErrors[] = 'ঘোষণা সম্মতি দিন';
    }

    if (!$cpErrors) {
        $ref = cp_new_ref();
        $details = [
            'kind' => 'correction',
            'application' => $ref,
            'submitted_at' => date('d/m/Y, h:i A'),
            'submitted_iso' => date('c'),
            'office' => 'বালুয়া ইউনিয়ন পরিষদ',
            'brn' => $brn,
            'name_bn' => $nameBn,
            'name_en' => $nameEn,
            'dob' => $dob,
            'gender' => $gender,
            'father_bn' => $fatherBn,
            'mother_bn' => $motherBn,
            'correction_type' => $correctionType,
            'corrected_name_bn' => $correctedNameBn,
            'corrected_name_en' => $correctedNameEn,
            'corrected_dob' => $correctedDob,
            'corrected_father_bn' => $correctedFatherBn,
            'corrected_mother_bn' => $correctedMotherBn,
            'corrected_gender' => $correctedGender,
            'correction_details' => $correctionDetails,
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
        if (cp_save($details)) {
            $cpSuccess = $details;
        } else {
            $cpErrors[] = 'আবেদন সংরক্ষণ করা যায়নি, আবার চেষ্টা করুন';
        }
    }
}

function cp_page_open(string $title): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b57d0">
<title>' . cp_h($title) . '</title>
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
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="index.php" aria-label="Repdoc"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>জন্ম সার্চ</a><a href="saved.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>সংরক্ষিত আবেদন</a><a href="death.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>মৃত্যু নিবন্ধন</a><a class="active" href="correction.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 20 9-9-4-4-9 9-1 5z"/><path d="m14 8 4 4"/></svg>সংশোধন আবেদন</a></nav><a class="login-pill" href="form.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>জন্ম নিবন্ধন সংশোধন</h1><p>নাম, জন্ম তারিখ ও অন্যান্য তথ্য সংশোধনের আবেদন সহজে জমা দিন।</p></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/><path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/><rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/><rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/><rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/><circle cx="230" cy="82" r="28" fill="#12a065"/><path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/><path d="M19 6a8 8 0 0 1 0 12"/></svg></span><div><strong>আবেদন ফর্ম</strong><small>তথ্য পূরণ করে সংশোধনের আবেদন জমা দিন</small></div></div><form class="quick-search" action="find/index.php" method="get" role="search"><input type="search" name="q" placeholder="নাম বা নিবন্ধন নম্বর..." aria-label="জন্ম রেকর্ড খুঁজুন"><button type="submit"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></form><div class="qb-links"><a class="qb-link" href="form.php">জন্ম নিবন্ধন</a><a class="qb-link" href="death.php">মৃত্যু নিবন্ধন</a><a class="qb-link" href="correction.php">সংশোধন</a><a class="qb-link" href="find/index.php">জন্ম সার্চ</a><a class="qb-link primary" href="saved.php">সংরক্ষিত আবেদন</a></div></div></div>
';
}

function cp_page_close(): void
{
    echo '<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="index.php">হোম</a><a href="saved.php">সংরক্ষিত আবেদন</a><a href="form.php">জন্ম নিবন্ধন</a><a href="death.php">মৃত্যু নিবন্ধন</a><a href="correction.php">সংশোধন আবেদন</a><a href="find/index.php">জন্ম সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
</body>
</html>';
}

function cp_row(string $label, string $value): void
{
    if (trim($value) === '' || $value === '—') {
        return;
    }
    echo '<span>' . cp_h($label) . '</span><strong>' . cp_h($value) . '</strong>';
}

if ($cpSuccess !== null) {
    $d = $cpSuccess;
    $pick = function (string $k, string $fallback = '—') use ($d): string {
        $v = trim((string)($d[$k] ?? ''));
        return $v !== '' ? $v : $fallback;
    };
    cp_page_open('আবেদন সংরক্ষিত হয়েছে');
    ?>
    <main><div class="wrap">
    <div class="card"><div class="card-body">
    <div class="hero"><div><span>আবেদন রেফারেন্স নম্বর</span><strong><?php echo cp_h($pick('application')); ?></strong></div><div><span>জমার সময়</span><strong class="time"><?php echo cp_h($pick('submitted_at')); ?></strong></div></div>
    <div class="sec-title" style="margin-top:18px"><span class="num">১</span>মূল নিবন্ধনের তথ্য</div>
    <div class="kv">
    <?php cp_row('নাম (বাংলা)', $pick('name_bn')); cp_row('নাম (English)', $pick('name_en')); cp_row('জন্ম নিবন্ধন নম্বর', $pick('brn')); cp_row('জন্ম তারিখ', $pick('dob')); cp_row('লিঙ্গ', $pick('gender')); cp_row('পিতার নাম', $pick('father_bn')); cp_row('মাতার নাম', $pick('mother_bn')); ?>
    </div>
    <div class="sec-title"><span class="num">২</span>সংশোধনের অনুরোধ</div>
    <div class="kv">
    <?php cp_row('সংশোধনের ধরন', $pick('correction_type')); cp_row('সংশোধিত নাম (বাংলা)', $pick('corrected_name_bn')); cp_row('সংশোধিত নাম (English)', $pick('corrected_name_en')); cp_row('সংশোধিত জন্ম তারিখ', $pick('corrected_dob')); cp_row('সংশোধিত পিতার নাম', $pick('corrected_father_bn')); cp_row('সংশোধিত মাতার নাম', $pick('corrected_mother_bn')); cp_row('সংশোধিত লিঙ্গ', $pick('corrected_gender')); cp_row('বিবরণ ও কারণ', $pick('correction_details')); ?>
    </div>
    <div class="sec-title"><span class="num">৩</span>তথ্য প্রদানকারী/আবেদনকারী</div>
    <div class="kv">
    <?php cp_row('সম্পর্ক', $pick('relation')); cp_row('আবেদনকারীর নাম', $pick('applicant_name')); cp_row('জন্ম নিবন্ধন নম্বর', $pick('applicant_brn')); cp_row('জাতীয় পরিচয়পত্র নম্বর', $pick('applicant_nid')); cp_row('ঠিকানা', $pick('applicant_address')); cp_row('মোবাইল', $pick('phone')); cp_row('ইমেইল', $pick('email')); cp_row('সংযুক্তির বিবরণ', $pick('attachments_note')); ?>
    </div>
    <div class="notice">আবেদনটি স্থানীয়ভাবে সংরক্ষণ হয়েছে। প্রিন্ট করে রেখে সংশ্লিষ্ট নিবন্ধক কার্যালয়ে প্রয়োজনীয় কাগজপত্রসহ যোগাযোগ করুন।</div>
    <div class="actions no-print" style="margin-top:18px"><button type="button" class="btn btn-main" onclick="window.print()">প্রিন্ট / PDF</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a><a class="btn btn-ghost" href="<?php echo cp_h($cpSelf); ?>">নতুন সংশোধন আবেদন</a></div>
    </div></div>
    </div></main>
    <?php
    cp_page_close();
    exit;
}

$v = function (string $k, string $d = '') {
    return cp_h(cp_post($k, $d));
};
$isSel = function (string $value, string $current): string {
    return $value === $current ? ' selected' : '';
};
cp_page_open('জন্ম নিবন্ধন সংশোধন আবেদন');
?>
<main><div class="wrap">
<?php if ($cpErrors) { ?>
<div class="alert"><strong>আবেদন সম্পন্ন হয়নি</strong><ul><?php foreach ($cpErrors as $e) { echo '<li>' . cp_h($e) . '</li>'; } ?></ul></div>
<?php } ?>
<form method="post" action="<?php echo cp_h($cpSelf); ?>" novalidate>

<section class="card"><div class="card-head"><h1><span class="num">১</span>মূল নিবন্ধনের তথ্য</h1><p>জন্ম নিবন্ধন সনদ অনুযায়ী বর্তমান তথ্য দিন।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="brn" inputmode="numeric" maxlength="17" value="<?php echo $v('brn'); ?>" placeholder="১৭ ডিজিট" required></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="dob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('dob'); ?>" placeholder="DD/MM/YYYY" required></label>
<label class="field"><span>বর্তমান নাম (বাংলা) <b>*</b></span><input name="nameBn" value="<?php echo $v('nameBn'); ?>" required></label>
<label class="field"><span>বর্তমান নাম (English)</span><input name="nameEn" value="<?php echo $v('nameEn'); ?>"></label>
<label class="field"><span>বর্তমান লিঙ্গ <b>*</b></span><select name="gender" required><option value="">নির্বাচন করুন</option><?php foreach ($cpGenders as $g) { echo '<option value="' . cp_h($g) . '"' . $isSel($g, cp_post('gender')) . '>' . cp_h($g) . '</option>'; } ?></select></label>
<label class="field"><span>পিতার নাম (বাংলা)</span><input name="fatherBn" value="<?php echo $v('fatherBn'); ?>"></label>
<label class="field"><span>মাতার নাম (বাংলা)</span><input name="motherBn" value="<?php echo $v('motherBn'); ?>"></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">২</span>সংশোধনের অনুরোধ</h1><p>যে তথ্য সংশোধন করতে চান সেটি নিচে লিখুন। প্রযোজ্য নয় এমন ঘর খালি রাখুন।</p></div><div class="card-body">
<div class="grid2">
<label class="field full"><span>সংশোধনের ধরন <b>*</b></span><select name="correctionType" required><option value="">নির্বাচন করুন</option><?php foreach ($cpTypes as $t) { echo '<option value="' . cp_h($t) . '"' . $isSel($t, cp_post('correctionType')) . '>' . cp_h($t) . '</option>'; } ?></select></label>
<label class="field"><span>সংশোধিত নাম (বাংলা)</span><input name="correctedNameBn" value="<?php echo $v('correctedNameBn'); ?>"></label>
<label class="field"><span>সংশোধিত নাম (English)</span><input name="correctedNameEn" value="<?php echo $v('correctedNameEn'); ?>"></label>
<label class="field"><span>সংশোধিত জন্ম তারিখ</span><input name="correctedDob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('correctedDob'); ?>" placeholder="DD/MM/YYYY"></label>
<label class="field"><span>সংশোধিত লিঙ্গ</span><select name="correctedGender"><option value="">প্রযোজ্য নয়</option><?php foreach ($cpGenders as $g) { echo '<option value="' . cp_h($g) . '"' . $isSel($g, cp_post('correctedGender')) . '>' . cp_h($g) . '</option>'; } ?></select></label>
<label class="field"><span>সংশোধিত পিতার নাম</span><input name="correctedFatherBn" value="<?php echo $v('correctedFatherBn'); ?>"></label>
<label class="field"><span>সংশোধিত মাতার নাম</span><input name="correctedMotherBn" value="<?php echo $v('correctedMotherBn'); ?>"></label>
<label class="field full"><span>সংশোধনের বিবরণ ও কারণ <b>*</b></span><textarea name="correctionDetails" rows="3" placeholder="কী সংশোধন করতে চান এবং কেন, সংক্ষেপে লিখুন" required><?php echo $v('correctionDetails'); ?></textarea></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৩</span>তথ্য প্রদানকারী/আবেদনকারী</h1></div><div class="card-body">
<div class="grid2">
<label class="field"><span>নিবন্ধনকারীর সাথে সম্পর্ক <b>*</b></span><select name="relation" required><option value="">নির্বাচন করুন</option><?php foreach ($cpRelations as $r) { echo '<option value="' . cp_h($r) . '"' . $isSel($r, cp_post('relation')) . '>' . cp_h($r) . '</option>'; } ?></select></label>
<label class="field"><span>আবেদনকারীর নাম <b>*</b></span><input name="applicantName" value="<?php echo $v('applicantName'); ?>" required></label>
<label class="field"><span>জন্ম নিবন্ধন নম্বর</span><input name="applicantBrn" inputmode="numeric" maxlength="17" value="<?php echo $v('applicantBrn'); ?>"></label>
<label class="field"><span>জাতীয় পরিচয়পত্র নম্বর</span><input name="applicantNid" inputmode="numeric" maxlength="17" value="<?php echo $v('applicantNid'); ?>"><small>জন্ম নিবন্ধন বা জাতীয় পরিচয়পত্রের যেকোনো একটি দিন।</small></label>
<label class="field"><span>মোবাইল নম্বর <b>*</b></span><input name="phone" inputmode="tel" maxlength="14" value="<?php echo $v('phone'); ?>" placeholder="01XXXXXXXXX" required></label>
<label class="field"><span>ইমেইল</span><input name="email" type="email" value="<?php echo $v('email'); ?>"></label>
<label class="field full"><span>আবেদনকারীর ঠিকানা</span><textarea name="applicantAddress" rows="2"><?php echo $v('applicantAddress'); ?></textarea></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৪</span>সংযুক্তি ও ঘোষণা</h1></div><div class="card-body">
<label class="field"><span>সংযুক্তির বিবরণ (ঐচ্ছিক)</span><textarea name="attachmentsNote" rows="2" placeholder="যেমন: জন্ম নিবন্ধন সনদের কপি, সংশোধনের সহায়ক দলিল"><?php echo $v('attachmentsNote'); ?></textarea></label>
<label class="check"><input type="checkbox" name="declaration" required> আমি সজ্ঞানে ঘোষণা করছি যে, উপরোক্ত তথ্য সঠিক এবং সংশোধনের পক্ষে প্রয়োজনীয় দলিল সংযুক্ত করেছি। <b>*</b></label>
<div class="notice">এই ফর্মটি আবেদনের তথ্য স্থানীয়ভাবে সংরক্ষণ করে। সংরক্ষিত আবেদন তালিকা ও রিপোর্ট <a href="saved.php">সংরক্ষিত আবেদন</a> পেজে দেখা যাবে।</div>
<div class="actions" style="margin-top:16px"><button type="submit" class="btn btn-main">আবেদন জমা দিন</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a></div>
</div></section>
</form>
</div></main>
<script>
(function () {
    document.querySelectorAll('input.date').forEach(function (el) {
        el.addEventListener('blur', function () {
            var d = String(el.value || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\D/g, '');
            if (d.length === 8) el.value = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
        });
    });
})();
</script>
<?php
cp_page_close();
