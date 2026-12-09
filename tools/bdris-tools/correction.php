<?php
if (is_file(__DIR__ . '/guard.php')) {
    require __DIR__ . '/guard.php';
}
require_once __DIR__ . '/house-ad.php';
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const CP_BASE = 'https://bdris.gov.bd';
const CP_HOME = 'https://bdris.gov.bd/';
const CP_CORR = 'https://bdris.gov.bd/br/correction';
const CP_SEARCH = 'https://bdris.gov.bd/api/br/search-by-ubrn-and-dob';
const CP_VALIDATE = 'https://bdris.gov.bd/api/br/correction/is-valid-app';
const CP_UPLOAD = 'https://bdris.gov.bd/admin/doc/upload';
const CP_OTP_SEND = 'https://bdris.gov.bd/api/otp/sent';
const CP_OTP_VERIFY = 'https://bdris.gov.bd/api/otp/verify';
const CP_SUBMIT = 'https://bdris.gov.bd/br/correction';
const CP_APP_TYPE = 'BIRTH_INFORMATION_CORRECTION_APPLICATION';
const CP_REASON = 'ভুল লিপিবদ্ধ হয়েছিলো';
const CP_APPLICANT_RELATION = 'OTHERS';
const CP_BIRTH_PLACE_LOCATION_ID = '1356';
const CP_POST_OFFICE_BN = 'বালুয়াহাট ৫৮২৬';
const CP_POST_OFFICE_EN = 'Baluahat -5826';
const CP_POST_CODE = '5826';
const CP_ADDRESS_VILLAGE_BN = 'গ্রামঃ ';
const CP_ADDRESS_VILLAGE_EN = 'Village: ';
const CP_ADDRESS_POST_BN = 'ডাকঘরঃ';
const CP_ADDRESS_POST_EN = 'Post:';

$cpUA = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36';
$cpUADesktop = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

function cp_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cp_address_fill(array $area, ?array $post = null): array
{
    // $post carries the resolved post-office display strings for the
    // selected office (Balua defaults when null): the CP_POST_OFFICE_*
    // constants are only the Balua values; other Sonatola offices use
    // the manually typed post office + post code (see cp_resolve_address).
    $postBn = $post !== null ? (string)($post['bn'] ?? '') : CP_POST_OFFICE_BN;
    $postEn = $post !== null ? (string)($post['en'] ?? '') : CP_POST_OFFICE_EN;
    $houseBn = CP_ADDRESS_VILLAGE_BN . (string)($area['bn'] ?? '');
    $houseEn = CP_ADDRESS_VILLAGE_EN . (string)($area['en'] ?? '');
    return [
        'villageBn' => CP_ADDRESS_POST_BN,
        'villageEn' => CP_ADDRESS_POST_EN,
        'houseBn' => $houseBn,
        'houseEn' => $houseEn,
        'fullBn' => trim($houseBn . ' ' . CP_ADDRESS_POST_BN . ' ' . $postBn),
        'fullEn' => trim($houseEn . ' ' . CP_ADDRESS_POST_EN . ' ' . $postEn),
    ];
}

/**
 * Sonatola offices (unions + pourasava) — same list and same source
 * file as the birth form (form.php ff_offices): the only offices an
 * application may target. Falls back to Balua only when the JSON file
 * is missing/unreadable, so the form keeps its pre-feature behaviour.
 *
 * @return array<int, array{id:int, bn:string, en:string, level:int, wards:array<int, array{id:int, no:int, bn:string, en:string}>}>
 */
function cp_offices(): array
{
    static $offices = null;
    if (is_array($offices)) {
        return $offices;
    }
    $offices = [];
    $raw = @file_get_contents(__DIR__ . '/sonatola-offices.json');
    $j = $raw !== false ? json_decode((string)$raw, true) : null;
    if (is_array($j) && !empty($j['offices']) && is_array($j['offices'])) {
        foreach ($j['offices'] as $o) {
            if (!is_array($o) || empty($o['id'])) {
                continue;
            }
            $wards = [];
            foreach ((array)($o['wards'] ?? []) as $w) {
                if (!is_array($w) || empty($w['id'])) {
                    continue;
                }
                $wards[] = [
                    'id' => (int)$w['id'],
                    'no' => (int)($w['no'] ?? 0),
                    'bn' => (string)($w['bn'] ?? ''),
                    'en' => (string)($w['en'] ?? ''),
                ];
            }
            if (!$wards) {
                continue;
            }
            $offices[(int)$o['id']] = [
                'id' => (int)$o['id'],
                'bn' => trim((string)($o['bn'] ?? '')),
                'en' => trim((string)($o['en'] ?? '')),
                'level' => (int)($o['level'] ?? 5),
                'wards' => $wards,
            ];
        }
    }
    if (!$offices) {
        $wards = [];
        for ($i = 1; $i <= 9; $i++) {
            $wards[] = ['id' => 30470 + $i, 'no' => $i, 'bn' => 'ওয়ার্ড - ' . $i, 'en' => 'Ward - ' . $i];
        }
        $offices = [1356 => ['id' => 1356, 'bn' => 'বালুয়া', 'en' => 'BALUA', 'level' => 5, 'wards' => $wards]];
    }
    return $offices;
}

function cp_office(int $id): ?array
{
    $offices = cp_offices();
    return $offices[$id] ?? null;
}

function cp_office_label(array $office): string
{
    return (int)$office['level'] === 4 ? (string)$office['bn'] : (string)$office['bn'] . ' ইউনিয়ন পরিষদ';
}

/** The signed-in user's saved default office id (shared user_settings key), or Balua. */
function cp_default_office_id(): int
{
    $u = function_exists('current_user') ? current_user() : null;
    $uid = $u ? (int)($u['id'] ?? 0) : 0;
    if ($uid > 0 && function_exists('repdoc_db')) {
        $db = repdoc_db();
        if ($db) {
            try {
                $st = $db->prepare('SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_key = ?');
                $st->execute([$uid, 'bdris_default_office']);
                $v = (int)($st->fetchColumn() ?: 0);
                if ($v > 0 && cp_office($v) !== null) {
                    return $v;
                }
            } catch (Throwable $e) {
                // Fall through to the Balua default.
            }
        }
    }
    return 1356;
}

function cp_default_office_save(int $officeId): bool
{
    if (cp_office($officeId) === null) {
        return false;
    }
    $u = function_exists('current_user') ? current_user() : null;
    $uid = $u ? (int)($u['id'] ?? 0) : 0;
    if ($uid <= 0 || !function_exists('repdoc_db')) {
        return false;
    }
    $db = repdoc_db();
    if (!$db) {
        return false;
    }
    $now = date('Y-m-d H:i:s');
    try {
        $st = $db->prepare('UPDATE user_settings SET setting_value = ?, updated_at = ? WHERE user_id = ? AND setting_key = ?');
        $st->execute([(string)$officeId, $now, $uid, 'bdris_default_office']);
        if ($st->rowCount() === 0) {
            $db->prepare('INSERT INTO user_settings (user_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, ?)')
                ->execute([$uid, 'bdris_default_office', (string)$officeId, $now]);
        }
        return true;
    } catch (Throwable $e) {
        try {
            $db->prepare('UPDATE user_settings SET setting_value = ?, updated_at = ? WHERE user_id = ? AND setting_key = ?')
                ->execute([(string)$officeId, $now, $uid, 'bdris_default_office']);
            return true;
        } catch (Throwable $ignored) {
            return false;
        }
    }
}

/**
 * The signed-in user's saved default applicant (shared user_settings
 * key `bdris_default_applicant`, JSON {name_en, brn, dob} — the same
 * key the birth form uses), or null when never saved. Mirrors
 * form.php ff_default_applicant.
 */
function cp_default_applicant(): ?array
{
    $u = function_exists('current_user') ? current_user() : null;
    $uid = $u ? (int)($u['id'] ?? 0) : 0;
    if ($uid <= 0 || !function_exists('repdoc_db')) {
        return null;
    }
    $db = repdoc_db();
    if (!$db) {
        return null;
    }
    try {
        $st = $db->prepare('SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_key = ?');
        $st->execute([$uid, 'bdris_default_applicant']);
        $raw = $st->fetchColumn();
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }
        $j = json_decode($raw, true);
        if (!is_array($j)) {
            return null;
        }
        return [
            'name_en' => trim((string)($j['name_en'] ?? '')),
            'brn' => preg_replace('/\D+/', '', (string)($j['brn'] ?? '')) ?? '',
            'dob' => trim((string)($j['dob'] ?? '')),
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function cp_default_applicant_save(array $applicant): bool
{
    $u = function_exists('current_user') ? current_user() : null;
    $uid = $u ? (int)($u['id'] ?? 0) : 0;
    if ($uid <= 0 || !function_exists('repdoc_db')) {
        return false;
    }
    $db = repdoc_db();
    if (!$db) {
        return false;
    }
    $value = json_encode([
        'name_en' => trim((string)($applicant['name_en'] ?? '')),
        'brn' => preg_replace('/\D+/', '', (string)($applicant['brn'] ?? '')) ?? '',
        'dob' => trim((string)($applicant['dob'] ?? '')),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($value === false) {
        return false;
    }
    $now = date('Y-m-d H:i:s');
    try {
        $st = $db->prepare('UPDATE user_settings SET setting_value = ?, updated_at = ? WHERE user_id = ? AND setting_key = ?');
        $st->execute([$value, $now, $uid, 'bdris_default_applicant']);
        if ($st->rowCount() === 0) {
            $db->prepare('INSERT INTO user_settings (user_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, ?)')
                ->execute([$uid, 'bdris_default_applicant', $value, $now]);
        }
        return true;
    } catch (Throwable $e) {
        try {
            $db->prepare('UPDATE user_settings SET setting_value = ?, updated_at = ? WHERE user_id = ? AND setting_key = ?')
                ->execute([$value, $now, $uid, 'bdris_default_applicant']);
            return true;
        } catch (Throwable $ignored) {
            return false;
        }
    }
}

/**
 * Legacy hardcoded applicant values. Since the per-user default
 * applicant rule (same as the birth form, 2026-12-07) these are used
 * ONLY as the admin's own initial default until the admin saves his
 * own setting. No other user ever receives these values.
 */
function cp_applicant_legacy(): array
{
    return ['name_en' => 'MD ABDULLAH AL EMON', 'brn' => '20041019510113908', 'dob' => '18/01/2004'];
}

/**
 * The applicant an application actually goes out under: the user's
 * saved default when present, else (admin only) the legacy values,
 * else null — meaning the user must set their own applicant first.
 */
function cp_effective_applicant(): ?array
{
    $saved = cp_default_applicant();
    if ($saved !== null) {
        return $saved;
    }
    if (function_exists('is_admin') && is_admin()) {
        return cp_applicant_legacy();
    }
    return null;
}

/** Binding hash for an applicant (mirrors form.php ff_applicant_hash). */
function cp_applicant_hash(array $applicant): string
{
    $name = trim((string)($applicant['name_en'] ?? ''));
    $brn = preg_replace('/\D+/', '', (string)($applicant['brn'] ?? '')) ?? '';
    $dobRaw = trim((string)($applicant['dob'] ?? ''));
    $dob = cp_date($dobRaw);
    return hash('sha256', $name . '|' . $brn . '|' . ($dob !== '' ? $dob : $dobRaw));
}

/**
 * Resolve the applicant for validate/OTP/submit, server-side. Posted
 * applicant fields are never trusted: relation SELF uses the searched
 * person's own BRN/DOB/name; every other relation uses the saved
 * per-user default applicant. Throws before any BDRIS call when a
 * non-admin has no saved applicant.
 *
 * @return array{name_en:string, brn:string, dob:string}
 */
function cp_resolve_applicant(array $st, array $f): array
{
    if ((string)($f['relation'] ?? '') === 'SELF') {
        $row = $st['search']['rows'][0] ?? [];
        $name = trim((string)($row['personNameEn'] ?? ''));
        if ($name === '') {
            $name = trim((string)($f['applicantName'] ?? ''));
        }
        return [
            'name_en' => $name,
            'brn' => (string)($f['brn'] ?? ''),
            'dob' => (string)($f['dob'] ?? ''),
        ];
    }
    $eff = cp_effective_applicant();
    if ($eff === null) {
        throw new RuntimeException('আগে নিজের আবেদনকারীর তথ্য সেট করুন (নাম, জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ)');
    }
    return $eff;
}

/**
 * OTP binding: applicant hash + selected office id. Stored in state
 * when an OTP is sent/verified; changing either afterwards makes the
 * stored binding mismatch and forces a fresh OTP (same rule as the
 * birth form's verified_applicant + verified_location).
 */
function cp_otp_binding(array $st, array $f): string
{
    $app = cp_resolve_applicant($st, $f);
    $officeId = (int)($f['office'] ?? 0);
    if (cp_office($officeId) === null) {
        $officeId = cp_default_office_id();
    }
    return hash('sha256', cp_applicant_hash($app) . '|' . $officeId);
}

/** Non-throwing variant of cp_resolve_address for display/stamping. */
function cp_resolve_address_safe(array $f): array
{
    try {
        return cp_resolve_address($f);
    } catch (Throwable $e) {
        return [];
    }
}

function cp_action_set_default_office(string $sid, array $st): array
{
    $id = (int)preg_replace('/\D+/', '', cp_digits(cp_post('office'))) ?: 0;
    if (cp_office($id) === null) {
        return ['ok' => false, 'message' => 'সঠিক কার্যালয় নির্বাচন করুন'];
    }
    // No signed-in user: nothing to save, but the selection still
    // applies to this form session (guard.php normally requires a
    // granted user before this action is reachable anyway).
    cp_default_office_save($id);
    // An office change after an OTP was sent invalidates that OTP.
    if (!empty($st['otp_sent']) || !empty($st['verified'])) {
        $otpOffice = (int)($st['otp_office_id'] ?? 0);
        if ($otpOffice > 0 && $otpOffice !== $id) {
            $st['otp_sent'] = false;
            $st['otp_phone'] = '';
            $st['otp_email'] = '';
            $st['otp_sent_at'] = 0;
            $st['otp_binding'] = '';
            $st['verified_binding'] = '';
            $st['verified'] = false;
            cp_state_save($sid, $st);
        }
    }
    return ['ok' => true, 'message' => 'ডিফল্ট কার্যালয় সংরক্ষিত হয়েছে'];
}

function cp_action_set_default_applicant(string $sid, array $st): array
{
    $patch = [];
    if (array_key_exists('applicantName', $_POST)) {
        $name = cp_post('applicantName');
        if ($name !== '' && !preg_match("/^[A-Za-z][A-Za-z0-9 .,'\\-()\\/&]*$/", $name)) {
            return ['ok' => false, 'message' => 'আবেদনকারীর নাম ইংরেজিতে সঠিকভাবে লিখুন'];
        }
        $patch['name_en'] = $name;
    }
    if (array_key_exists('applicantBrn', $_POST)) {
        $brn = preg_replace('/\D+/', '', cp_digits(cp_post('applicantBrn'))) ?? '';
        if ($brn !== '' && strlen($brn) !== 17) {
            return ['ok' => false, 'message' => 'জন্ম নিবন্ধন নম্বর ঠিক ১৭ ডিজিটের হতে হবে'];
        }
        $patch['brn'] = $brn;
    }
    if (array_key_exists('applicantDob', $_POST)) {
        $dobRaw = cp_post('applicantDob');
        $dob = $dobRaw === '' ? '' : cp_date($dobRaw);
        if ($dobRaw !== '' && $dob === '') {
            return ['ok' => false, 'message' => 'আবেদনকারীর জন্ম তারিখ DD/MM/YYYY আকারে সঠিকভাবে দিন'];
        }
        $patch['dob'] = $dob;
    }
    if (!$patch) {
        return ['ok' => false, 'message' => 'আবেদনকারীর তথ্য দিন'];
    }
    // Partial saves merge over the current effective applicant so one
    // edited field never wipes the others.
    $cur = cp_effective_applicant() ?? ['name_en' => '', 'brn' => '', 'dob' => ''];
    $merged = array_merge($cur, $patch);
    // No signed-in user: nothing to save (guard.php normally requires a
    // granted user before this action is reachable anyway).
    cp_default_applicant_save($merged);
    // An applicant change after an OTP was sent/verified invalidates it.
    if ((!empty($st['otp_sent']) || !empty($st['verified'])) && !empty($st['otp_binding'])) {
        try {
            $probe = is_array($st['form'] ?? null) ? $st['form'] : [];
            $newBinding = hash('sha256', cp_applicant_hash($merged) . '|' . (int)($probe['office'] ?? cp_default_office_id()));
            $bound = (string)($st['verified_binding'] !== '' ? $st['verified_binding'] : $st['otp_binding']);
            // SELF applications bind to the searched person, not the
            // default applicant — leave those OTPs untouched.
            if ((string)($probe['relation'] ?? '') !== 'SELF' && $bound !== '' && $newBinding !== $bound) {
                $st['otp_sent'] = false;
                $st['otp_phone'] = '';
                $st['otp_email'] = '';
                $st['otp_sent_at'] = 0;
                $st['otp_binding'] = '';
                $st['verified_binding'] = '';
                $st['verified'] = false;
                cp_state_save($sid, $st);
            }
        } catch (Throwable $e) {
            // Binding maintenance must never block the save itself.
        }
    }
    return ['ok' => true, 'message' => 'ডিফল্ট আবেদনকারী সংরক্ষিত হয়েছে', 'applicant' => $merged];
}

/**
 * Resolve the correction address for the selected office. Balua keeps
 * the database village list (ward → voter area); every other Sonatola
 * office requires the village (Bn+En) and post office (Bn+En) typed by
 * hand plus a manual post code. Throws with a Bengali message on any
 * invalid/missing part — callers run this before any BDRIS call.
 */
function cp_resolve_address(array $f): array
{
    global $cpWards, $cpVoterAreas;
    $officeId = (int)($f['office'] ?? 0);
    $office = cp_office($officeId);
    if ($office === null) {
        throw new RuntimeException('কার্যালয় শুধু সোনাতলার তালিকাভুক্ত অফিস হতে হবে');
    }
    $isBalua = $officeId === (int)CP_BIRTH_PLACE_LOCATION_ID;
    $wardId = (string)($f['birthPlaceWard'] ?? '');
    $wardNo = 0;
    foreach ($office['wards'] as $w) {
        if ((string)$w['id'] === $wardId) {
            $wardNo = (int)$w['no'];
            break;
        }
    }
    if ($wardId === '' || $wardNo === 0) {
        throw new RuntimeException('ঠিকানার ওয়ার্ড নির্বাচন করুন');
    }
    if ($isBalua) {
        $areaId = (string)($f['birthPlaceVillage'] ?? '');
        $area = $cpVoterAreas[$areaId] ?? null;
        if (!$area) {
            throw new RuntimeException('ঠিকানার গ্রাম/এলাকা নির্বাচন করুন');
        }
        if ((int)$area['ward'] !== $wardNo) {
            throw new RuntimeException('ঠিকানার ওয়ার্ড ও গ্রাম/এলাকা মিলছে না');
        }
        $villageBn = (string)$area['bn'];
        $villageEn = (string)$area['en'];
        $postBn = CP_POST_OFFICE_BN;
        $postEn = CP_POST_OFFICE_EN;
        $postCode = CP_POST_CODE;
    } else {
        $villageBn = trim((string)($f['addrVillageBn'] ?? ''));
        $villageEn = trim((string)($f['addrVillageEn'] ?? ''));
        $postNameBn = trim((string)($f['addrPostBn'] ?? ''));
        $postNameEn = trim((string)($f['addrPostEn'] ?? ''));
        $postCode = preg_replace('/\D+/', '', cp_digits((string)($f['addrPostCode'] ?? ''))) ?? '';
        if ($villageBn === '' || $villageEn === '' || $postNameBn === '' || $postNameEn === '') {
            throw new RuntimeException('বালুয়া ছাড়া অন্য ইউনিয়নে গ্রাম ও ডাকঘরের নাম বাংলায় ও ইংরেজিতে লিখুন');
        }
        if (!preg_match('/^\d{4}$/', $postCode)) {
            throw new RuntimeException('ডাকঘরের পোস্ট কোড (৪ ডিজিট) লিখুন');
        }
        $postBn = $postNameBn . ' ' . cp_num($postCode);
        $postEn = $postNameEn . ' -' . $postCode;
    }
    return [
        'office' => $office,
        'officeId' => $officeId,
        'isBalua' => $isBalua,
        'wardId' => $wardId,
        'wardNo' => $wardNo,
        'villageBn' => $villageBn,
        'villageEn' => $villageEn,
        'postBn' => $postBn,
        'postEn' => $postEn,
        'postCode' => $postCode,
        'fill' => cp_address_fill(['bn' => $villageBn, 'en' => $villageEn], ['bn' => $postBn, 'en' => $postEn]),
    ];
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
    return bt_apps_dir();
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
    $owner = bt_app_owner();
    $details['user_id'] = $owner['user_id'];
    $details['user_name'] = $owner['user_name'];
    return bt_app_save($ref, $details, [
        'kind' => 'correction',
        'user_id' => (int)($details['user_id'] ?? 0),
        'user_name' => (string)($details['user_name'] ?? ''),
        'application' => $ref,
        'submitted_at' => (string)($details['submitted_at'] ?? ''),
        'submitted_iso' => (string)($details['submitted_iso'] ?? ''),
        'office' => (string)($details['office'] ?? ''),
        'deadline' => (string)($details['deadline'] ?? ''),
        'live' => !empty($details['live']),
        'live_application_no' => (string)($details['live_application_no'] ?? ''),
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
    ]);
}

function cp_phone_raw(string $v): string
{
    return trim(cp_digits($v));
}

function cp_phone_digits(string $v): string
{
    $v = preg_replace('/\D+/', '', cp_digits($v)) ?? '';
    if (strlen($v) === 13 && str_starts_with($v, '880')) {
        $v = '0' . substr($v, 3);
    }
    return $v;
}

function cp_phone_ok(string $v): bool
{
    $digits = cp_phone_digits($v);
    return strlen($digits) === 11 && $digits[0] === '0';
}

function cp_mask_phone(string $v): string
{
    $digits = cp_phone_digits($v);
    $plus = str_ends_with($v, '+') ? '+' : '';
    if (strlen($digits) < 7) {
        return $v;
    }
    return substr($digits, 0, 3) . str_repeat('*', max(0, strlen($digits) - 7)) . substr($digits, -4) . $plus;
}

function cp_gender_code(string $v): string
{
    $v = trim($v);
    $map = [
        'পুরুষ' => 'MALE',
        'মহিলা' => 'FEMALE',
        'তৃতীয় লিঙ্গ' => 'THIRD_GENDER',
        'MALE' => 'MALE',
        'FEMALE' => 'FEMALE',
        'THIRD_GENDER' => 'THIRD_GENDER',
    ];
    return $map[$v] ?? strtoupper($v);
}

function cp_info_label(string $id): string
{
    $labels = [
        'personNameBn' => 'নাম (বাংলা)',
        'personNameEn' => 'নাম (English)',
        'personFirstNameBn' => 'নামের প্রথম অংশ (বাংলা)',
        'personLastNameBn' => 'নামের শেষ অংশ (বাংলা)',
        'personFirstNameEn' => 'নামের প্রথম অংশ (English)',
        'personLastNameEn' => 'নামের শেষ অংশ (English)',
        'personBirthDate' => 'জন্ম তারিখ',
        'gender' => 'লিঙ্গ',
        'fatherNameBn' => 'পিতার নাম (বাংলা)',
        'fatherNameEn' => 'পিতার নাম (English)',
        'motherNameBn' => 'মাতার নাম (বাংলা)',
        'motherNameEn' => 'মাতার নাম (English)',
        'thChild' => 'পিতা-মাতার কততম সন্তান',
        'personNationality' => 'জাতীয়তা',
        'personNid' => 'জাতীয় পরিচয়পত্র নম্বর',
        'passportNumber' => 'পাসপোর্ট নম্বর',
        'fatherNationality' => 'পিতার জাতীয়তা',
        'motherNationality' => 'মাতার জাতীয়তা',
        'birthPlaceLocationId' => 'জন্মস্থানের ঠিকানা',
        'birthPlaceWardInPaurasavaOrUnion' => 'জন্মস্থানের ওয়ার্ড',
        'birthPlaceEn' => 'জন্মস্থানের ঠিকানা',
        'birthPlaceBn' => 'জন্মস্থানের ঠিকানা',
        'permAddrLocationId' => 'স্থায়ী ঠিকানা',
        'prsntAddrLocationId' => 'বর্তমান ঠিকানা',
        'permAddrWardInPaurasavaOrUnion' => 'স্থায়ী ঠিকানার ওয়ার্ড',
        'prsntAddrWardInPaurasavaOrUnion' => 'বর্তমান ঠিকানার ওয়ার্ড',
        'permAddrEn' => 'স্থায়ী ঠিকানা',
        'prsntAddrEn' => 'বর্তমান ঠিকানা',
        'permAddrBn' => 'স্থায়ী ঠিকানা',
        'prsntAddrBn' => 'বর্তমান ঠিকানা',
    ];
    return $labels[$id] ?? $id;
}

function cp_info_labels(array $info): array
{
    $out = [];
    foreach ($info as $i) {
        $id = (string)($i['id'] ?? '');
        if ($id !== '') {
            $out[cp_info_label($id)] = true;
        }
    }
    return array_keys($out);
}

function cp_correction_fields(): array
{
    return [
        'correctedNameBn' => ['id' => 'personNameBn', 'label' => 'পুরো নাম (বাংলা)', 'type' => 'text', 'placeholder' => 'যেমন: মোছাঃ সুরাইয়া আকতার'],
        'correctedNameEn' => ['id' => 'personNameEn', 'label' => 'পুরো নাম (English)', 'type' => 'text', 'placeholder' => 'e.g. MOSSAH SURAIYA AKTAR'],
        'correctedDob' => ['id' => 'personBirthDate', 'label' => 'জন্ম তারিখ', 'type' => 'date', 'placeholder' => 'DD/MM/YYYY'],
        'correctedGender' => ['id' => 'gender', 'label' => 'লিঙ্গ', 'type' => 'gender'],
        'correctedFatherBn' => ['id' => 'fatherNameBn', 'label' => 'পিতার নাম (বাংলা)', 'type' => 'text', 'placeholder' => 'পিতার পূর্ণ নাম'],
        'correctedFatherEn' => ['id' => 'fatherNameEn', 'label' => 'পিতার নাম (English)', 'type' => 'text', 'placeholder' => 'FATHER NAME IN ENGLISH'],
        'correctedMotherBn' => ['id' => 'motherNameBn', 'label' => 'মাতার নাম (বাংলা)', 'type' => 'text', 'placeholder' => 'মাতার পূর্ণ নাম'],
        'correctedMotherEn' => ['id' => 'motherNameEn', 'label' => 'মাতার নাম (English)', 'type' => 'text', 'placeholder' => 'MOTHER NAME IN ENGLISH'],
        'correctedThChild' => ['id' => 'thChild', 'label' => 'পিতা-মাতার কততম সন্তান', 'type' => 'number', 'placeholder' => '১ থেকে ১৫', 'maxlength' => 2],
        'correctedNationality' => ['id' => 'personNationality', 'label' => 'জাতীয়তা', 'type' => 'text', 'placeholder' => 'যেমন: বাংলাদেশী'],
        'correctedNid' => ['id' => 'personNid', 'label' => 'জাতীয় পরিচয়পত্র নম্বর', 'type' => 'number', 'placeholder' => 'NID নম্বর', 'maxlength' => 17],
        'correctedPassport' => ['id' => 'passportNumber', 'label' => 'পাসপোর্ট নম্বর', 'type' => 'text', 'placeholder' => 'পাসপোর্ট নম্বর'],
        'correctedFatherNationality' => ['id' => 'fatherNationality', 'label' => 'পিতার জাতীয়তা', 'type' => 'text', 'placeholder' => 'পিতার জাতীয়তা'],
        'correctedMotherNationality' => ['id' => 'motherNationality', 'label' => 'মাতার জাতীয়তা', 'type' => 'text', 'placeholder' => 'মাতার জাতীয়তা'],
    ];
}

function cp_name_parts(string $full): array
{
    $full = trim(preg_replace('/\s+/u', ' ', $full) ?? '');
    if ($full === '') {
        return ['', ''];
    }
    $pos = mb_strrpos($full, ' ');
    if ($pos === false) {
        return ['', $full];
    }
    return [trim(mb_substr($full, 0, $pos)), trim(mb_substr($full, $pos + 1))];
}

function cp_current_info(array $row, array $f, string $id): string
{
    global $cpGenders;
    if ($id === 'personBirthDate') {
        return cp_date((string)($f['dob'] ?? ''));
    }
    $nameParts = [
        'personFirstNameBn' => ['personFirstNameBn', 'personNameBn', 0],
        'personLastNameBn' => ['personLastNameBn', 'personNameBn', 1],
        'personFirstNameEn' => ['personFirstNameEn', 'personNameEn', 0],
        'personLastNameEn' => ['personLastNameEn', 'personNameEn', 1],
    ];
    if (isset($nameParts[$id])) {
        [$directKey, $fullKey, $index] = $nameParts[$id];
        $direct = trim((string)($row[$directKey] ?? ''));
        if ($direct !== '') {
            return $direct;
        }
        $parts = cp_name_parts((string)($row[$fullKey] ?? ''));
        return (string)($parts[$index] ?? '');
    }
    $keys = [
        'personNameBn' => ['personNameBn'],
        'personNameEn' => ['personNameEn'],
        'gender' => ['gender'],
        'fatherNameBn' => ['fatherNameBn'],
        'fatherNameEn' => ['fatherNameEn'],
        'motherNameBn' => ['motherNameBn'],
        'motherNameEn' => ['motherNameEn'],
        'thChild' => ['thChild'],
        'personNationality' => ['personNationality', 'nationality'],
        'personNid' => ['personNid', 'nid'],
        'passportNumber' => ['passportNumber', 'passport'],
        'fatherNationality' => ['fatherNationality'],
        'motherNationality' => ['motherNationality'],
    ];
    $value = '';
    foreach (($keys[$id] ?? [$id]) as $key) {
        $value = trim((string)($row[$key] ?? ''));
        if ($value !== '') {
            break;
        }
    }
    if ($id === 'gender' && $value !== '') {
        return $cpGenders[cp_gender_code($value)] ?? $value;
    }
    return $value;
}

function cp_dir(string $sub = ''): string
{
    $d = FF_CACHE . 'correction/' . ($sub !== '' ? $sub . '/' : '');
    if (!is_dir($d)) {
        @mkdir($d, 0775, true);
    }
    return $d;
}

function cp_sid(): string
{
    $sid = (string)($_SESSION['cp_sid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
        $sid = bin2hex(random_bytes(16));
        $_SESSION['cp_sid'] = $sid;
    }
    return $sid;
}

function cp_state_file(string $sid): string
{
    return cp_dir('state') . $sid . '.json';
}

function cp_jar_file(string $sid): string
{
    return cp_dir('state') . $sid . '.jar';
}

function cp_state_default(): array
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
        'otp_sent_at' => 0,
        'otp_binding' => '',
        'otp_office_id' => 0,
        'verified_binding' => '',
        'verified' => false,
        'form' => [],
        'result' => null,
        'completed' => false,
    ];
}

function cp_state_load(string $sid): array
{
    $st = [];
    $file = cp_state_file($sid);
    if (is_file($file)) {
        $st = json_decode((string)@file_get_contents($file), true);
        if (!is_array($st)) {
            $st = [];
        }
    }
    $st = array_replace(cp_state_default(), $st);
    $st['search'] = array_replace(['ubrn' => '', 'dob' => '', 'rows' => []], is_array($st['search'] ?? null) ? $st['search'] : []);
    $st['attachments'] = is_array($st['attachments'] ?? null) ? $st['attachments'] : [];
    $st['form'] = is_array($st['form'] ?? null) ? $st['form'] : [];
    return $st;
}

function cp_state_save(string $sid, array $st): void
{
    $file = cp_state_file($sid);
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

function cp_state_reset(string $sid): void
{
    @unlink(cp_state_file($sid));
    @unlink(cp_jar_file($sid));
}

function cp_flash(string $type, string $message): void
{
    $_SESSION['cp_flash'] = ['type' => $type, 'message' => $message];
}

function cp_json(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cp_redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

function cp_http(string $url, array $o = []): array
{
    global $cpUA;
    $o['ua'] = (string)($o['ua'] ?? $cpUA);
    $o['timeout'] = (int)($o['timeout'] ?? 90);
    return bc_http($url, $o);
}

function cp_api_headers(string $csrf): array
{
    return bc_api_headers($csrf, CP_CORR);
}

function cp_bootstrap(string $sid, bool $force = false): array
{
    global $cpUADesktop;
    $st = cp_state_load($sid);
    if (!$force && $st['csrf'] !== '' && $st['captcha'] !== '') {
        return $st;
    }
    return bc_bootstrap_page($st, [
        'home' => CP_HOME,
        'page' => CP_CORR,
        'jar' => cp_jar_file($sid),
        'timeout' => 90,
        'ua_first' => $cpUADesktop,
        'ua_retry' => $cpUADesktop,
        'retry_mode' => 'status403_or_marker',
        'csrf_patterns' => ['~<input[^>]+name="_csrf"[^>]+value="([^"]+)"~i'],
        'captcha_mode' => 'tag',
        'force' => $force,
        'save' => static function (array $s) use ($sid): void {
            cp_state_save($sid, $s);
        },
    ]);
}

function cp_search_api(string $sid, string $brn, string $dob, string $cap): array
{
    $st = cp_bootstrap($sid);
    return bc_search_by_ubrn_dob(cp_jar_file($sid), (string)$st['csrf'], CP_SEARCH, CP_CORR, $brn, $dob, $cap, 90);
}

function cp_upload_file(string $sid, array $file, string $type): array
{
    $st = cp_bootstrap($sid);
    if (empty($st['search']['ubrn'])) {
        throw new RuntimeException('আগে জন্ম তথ্য সার্চ করুন');
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('ফাইল নির্বাচন করুন');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('প্রতিটি ফাইলের সর্বোচ্চ সাইজ ২ মেগাবাইট');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file((string)$file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('শুধুমাত্র JPG, PNG, GIF বা PDF ফাইল আপলোড করা যাবে');
    }
    // Upload with ONE silent session renewal + retry: the correction
    // state can be hours old (a search restored from disk), and by
    // upload time the underlying BDRIS session may be dead — BDRIS
    // then rejects the doc with no message ('ফাইল আপলোড হয়নি').
    // Renewing re-bootstraps the page in the same jar; the search
    // record survives (bootstrap only touches csrf/captcha) and the
    // captcha answer is restored so the later submit binding is
    // unchanged whenever BDRIS still honours it.
    $up = null;
    $lastErr = null;
    for ($attempt = 0; $attempt < 2; $attempt++) {
        try {
            $up = bc_upload_doc(cp_jar_file($sid), (string)$st['csrf'], CP_UPLOAD, CP_CORR, new CURLFile((string)$file['tmp_name'], $mime, (string)$file['name']), $type, 90);
            break;
        } catch (RuntimeException $e) {
            $lastErr = $e;
            if ($attempt === 0) {
                $keepAns = (string)($st['captcha_ans'] ?? '');
                $st = cp_bootstrap($sid, true);
                if ($keepAns !== '' && (string)($st['captcha_ans'] ?? '') !== $keepAns) {
                    $st['captcha_ans'] = $keepAns;
                    cp_state_save($sid, $st);
                }
            }
        }
    }
    if ($up === null) {
        throw $lastErr ?? new RuntimeException('ফাইল আপলোড হয়নি');
    }
    $f = $up['file'];
    $st['csrf'] = $up['csrf'];
    $st['attachments'][] = [
        'id' => (string)$f['id'],
        'name' => (string)($f['attachmentType'] ?? 'সংযুক্তি'),
        'typeId' => (string)($f['attachmentTypeId'] ?? $type),
        'original' => (string)$file['name'],
        'added_at' => time(),
    ];
    cp_state_save($sid, $st);
    return $st;
}

/**
 * Photo relay attach step (correction): take one `received` relay
 * row's stored photo and push it to BDRIS through the EXACT desktop
 * path — cp_upload_file() under this laptop session, with the type
 * the phone user picked. On success the token row is consumed and
 * the relay copy deleted; a failure leaves the row `received` so the
 * operator can retry from the modal ('gone' = stored file vanished).
 */
function cp_relay_attach_photo(string $sid, array $row): array
{
    $path = (string)($row['file_path'] ?? '');
    $ext = strtolower((string)pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'png'], true) || $path === '' || !is_file($path)) {
        return ['ok' => false, 'gone' => true, 'message' => 'ছবির ফাইলটি পাওয়া যায়নি — নতুন QR কোড নিন'];
    }
    $file = [
        'name' => 'phone-photo.' . $ext,
        'tmp_name' => $path,
        'size' => (int)@filesize($path),
        'error' => UPLOAD_ERR_OK,
    ];
    try {
        cp_upload_file($sid, $file, (string)(int)($row['attachment_type'] ?? 0));
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
    pr_mark_consumed((int)$row['id']);
    @unlink($path);
    return ['ok' => true];
}

/**
 * Correction relay session poll: the laptop correction form polls
 * this while the relay QR modal is open. Every `received` slot (one
 * phone-sent photo, type chosen on the phone) is attached into the
 * form under its own type via cp_relay_attach_photo(); per-slot
 * progress + the refreshed attachment list go back for the modal.
 * Correction sessions never "complete" — photos may keep arriving
 * until the session expires or the application is submitted.
 */
function cp_action_relay_poll_session(string $sid): array
{
    if (!function_exists('pr_find')) {
        return ['ok' => false, 'message' => 'রিলে ব্যবস্থা পাওয়া যায়নি'];
    }
    $token = trim(cp_post('relay_token'));
    $row = pr_find($token);
    $owner = bt_app_owner();
    if ($row === null
        || (string)($row['mode'] ?? '') !== 'session'
        || (int)($row['user_id'] ?? 0) !== (int)$owner['user_id']
        || (string)($row['form_kind'] ?? '') !== 'correction'
        || (string)($row['state_ref'] ?? '') !== $sid) {
        return ['ok' => false, 'message' => 'রিলে লিংকটি পাওয়া যায়নি'];
    }
    $parentId = (int)$row['id'];
    $build = static function () use ($parentId, $sid): array {
        $slots = [];
        $done = 0;
        foreach (pr_session_slots($parentId) as $s) {
            if ((string)($s['status'] ?? '') === 'consumed') {
                $done++;
            }
            $slots[] = [
                'id' => (int)$s['id'],
                'type' => (int)($s['attachment_type'] ?? 0),
                'name' => (string)($s['attachment_name'] ?? ''),
                'status' => (string)($s['status'] ?? ''),
            ];
        }
        $stNow = cp_state_load($sid);
        return [
            'slots' => $slots,
            'done' => $done,
            'total' => count($slots),
            'attachments_html' => cp_attachments_html($stNow['attachments'] ?? []),
            'count' => count($stNow['attachments'] ?? []),
        ];
    };
    if ((string)($row['status'] ?? '') === 'expired' || pr_is_expired($row)) {
        pr_session_expire($parentId);
        return ['ok' => true, 'relay' => 'expired'] + $build();
    }
    $messages = [];
    foreach (pr_session_slots($parentId) as $slot) {
        if ((string)($slot['status'] ?? '') !== 'received') {
            continue;
        }
        $att = cp_relay_attach_photo($sid, $slot);
        if (!$att['ok']) {
            if (!empty($att['gone'])) {
                pr_mark_expired((int)$slot['id']);
            } else {
                $messages[(int)$slot['id']] = (string)$att['message'];
            }
        }
    }
    $res = $build();
    foreach ($res['slots'] as $i => $s) {
        if (isset($messages[$s['id']])) {
            $res['slots'][$i]['message'] = $messages[$s['id']];
        }
    }
    $res['ok'] = true;
    $res['relay'] = 'active';
    return $res;
}

function cp_attachments_html(array $attachments): string
{
    $html = '';
    foreach ($attachments as $i => $a) {
        $name = (string)($a['original'] ?? 'সংযুক্তি');
        $type = (string)($a['name'] ?? '');
        $html .= '<div class="file-row"><span>' . cp_h($name) . ($type !== '' ? ' · ' . cp_h($type) : '') . '</span>'
            . '<button type="submit" name="cp_action" value="remove_' . (int)$i . '" class="btn btn-danger" style="padding:5px 9px;font-size:11px">সরান</button></div>';
    }
    return $html;
}

function cp_correction_info(array $f, array $row): array
{
    global $cpWards, $cpVoterAreas;
    $map = [
        'correctedNameBn' => 'personNameBn',
        'correctedNameEn' => 'personNameEn',
        'correctedDob' => 'personBirthDate',
        'correctedGender' => 'gender',
        'correctedFatherBn' => 'fatherNameBn',
        'correctedFatherEn' => 'fatherNameEn',
        'correctedMotherBn' => 'motherNameBn',
        'correctedMotherEn' => 'motherNameEn',
        'correctedThChild' => 'thChild',
        'correctedNationality' => 'personNationality',
        'correctedNid' => 'personNid',
        'correctedPassport' => 'passportNumber',
        'correctedFatherNationality' => 'fatherNationality',
        'correctedMotherNationality' => 'motherNationality',
    ];
    $info = [];
    foreach ($map as $field => $id) {
        $raw = trim((string)($f[$field] ?? ''));
        if ($raw === '') {
            continue;
        }
        $val = $raw;
        if ($id === 'personBirthDate') {
            $val = cp_date($raw);
            if ($val === '') {
                throw new RuntimeException('সংশোধিত জন্ম তারিখ সঠিকভাবে দিন');
            }
        } elseif ($id === 'gender') {
            $val = cp_gender_code($raw);
            if (!in_array($val, ['MALE', 'FEMALE', 'THIRD_GENDER'], true)) {
                throw new RuntimeException('সংশোধিত লিঙ্গ সঠিকভাবে নির্বাচন করুন');
            }
        } elseif ($id === 'thChild') {
            $val = preg_replace('/\D+/', '', cp_digits($raw)) ?? '';
            if ($val === '' || (int)$val < 1 || (int)$val > 15) {
                throw new RuntimeException('পিতা-মাতার কততম সন্তান ১ থেকে ১৫ এর মধ্যে দিন');
            }
        } elseif ($id === 'personNid') {
            $val = preg_replace('/\D+/', '', cp_digits($raw)) ?? '';
            if ($val === '') {
                throw new RuntimeException('জাতীয় পরিচয়পত্র নম্বর সঠিকভাবে দিন');
            }
        }
        $currentKey = $id === 'personBirthDate' ? 'personDob' : $id;
        $currentRaw = $id === 'personBirthDate'
            ? trim((string)($f['dob'] ?? ($row['personDob'] ?? '')))
            : trim((string)($row[$currentKey] ?? ''));

        if ($currentRaw !== '') {
            if ($id === 'personBirthDate') {
                if (cp_date($currentRaw) === $val) {
                    continue;
                }
            } elseif ($id === 'gender') {
                if (cp_gender_code($currentRaw) === $val) {
                    continue;
                }
            } elseif ($id === 'personNid' || $id === 'thChild') {
                $cur = preg_replace('/\D+/', '', cp_digits($currentRaw)) ?? '';
                if ($cur === $val) {
                    continue;
                }
            } elseif (mb_strtolower($currentRaw) === mb_strtolower($val)) {
                continue;
            }
        }
        $reason = trim((string)($f['reason_' . $field] ?? ''));
        if ($reason === '') {
            $reason = CP_REASON;
        }
        $info[] = [
            'id' => $id,
            'val' => $val,
            'cause' => '2',
            'label' => cp_info_label($id),
            'current' => cp_current_info($row, $f, $id),
            'reason' => $reason,
        ];
    }
    if (!empty($f['birthPlaceCorrection'])) {
        $addr = cp_resolve_address($f);
        $wardId = $addr['wardId'];
        $addressEn = $addr['fill']['fullEn'];
        $addressBn = $addr['fill']['fullBn'];
        foreach ([
            ['birthPlaceLocationId', (string)$addr['officeId']],
            ['birthPlaceWardInPaurasavaOrUnion', $wardId],
            ['birthPlaceEn', $addressEn],
            ['birthPlaceBn', $addressBn],
        ] as [$id, $val]) {
            $info[] = [
                'id' => $id,
                'val' => $val,
                'cause' => '2',
                'label' => cp_info_label($id),
                'current' => '',
                'reason' => CP_REASON,
            ];
        }
    }
    if (!empty($f['permPresentCorrection'])) {
        $addr = cp_resolve_address($f);
        $wardId = $addr['wardId'];
        $addressEn = $addr['fill']['fullEn'];
        $addressBn = $addr['fill']['fullBn'];
        foreach ([
            ['permAddrLocationId', (string)$addr['officeId']],
            ['permAddrWardInPaurasavaOrUnion', $wardId],
            ['permAddrEn', $addressEn],
            ['permAddrBn', $addressBn],
            ['prsntAddrLocationId', (string)$addr['officeId']],
            ['prsntAddrWardInPaurasavaOrUnion', $wardId],
            ['prsntAddrEn', $addressEn],
            ['prsntAddrBn', $addressBn],
        ] as [$id, $val]) {
            $info[] = [
                'id' => $id,
                'val' => $val,
                'cause' => '2',
                'label' => cp_info_label($id),
                'current' => '',
                'reason' => CP_REASON,
            ];
        }
    }
    if (!$info) {
        throw new RuntimeException('কোনো পরিবর্তন পাওয়া যায়নি। অন্তত একটি তথ্য সংশোধন করে দিন।');
    }
    return $info;
}

function cp_build_fields(array $st, array $f, string $otp = ''): array
{
    $row = $st['search']['rows'][0] ?? [];
    if (empty($st['search']['ubrn']) || !is_array($row) || !$row) {
        throw new RuntimeException('আগে জন্ম তথ্য সার্চ করুন');
    }
    $info = cp_correction_info($f, $row);
    $wire = [];
    foreach ($info as $item) {
        $entry = [
            'id' => (string)($item['id'] ?? ''),
            'val' => (string)($item['val'] ?? ''),
        ];
        if (array_key_exists('cause', $item)) {
            $entry['cause'] = (string)$item['cause'];
        }
        $wire[] = $entry;
    }
    $json = json_encode($wire, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('সংশোধনের তথ্য প্রস্তুত করা যায়নি');
    }
    // Applicant is resolved server-side (saved per-user default, or the
    // searched person for SELF) — posted applicant fields are ignored.
    $cpApplicant = cp_resolve_applicant($st, $f);
    $fields = [
        '_csrf' => (string)$st['csrf'],
        'brSearchAliveBrnCorr' => (string)($f['brn'] ?? ''),
        'birthRegisterId' => '',
        'brSearchDob' => (string)($f['dob'] ?? ''),
        'captchaAns' => (string)($st['captcha_ans'] ?? ''),
        'correctionInfoJson' => $json,
        'declaration' => 'on',
        'redirect' => 'https://blueimp.github.io/jQuery-File-Upload/',
        'relationWithApplicant' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)$cpApplicant['name_en'],
        'applicantBrn' => (string)$cpApplicant['brn'],
        'applicantDob' => (string)$cpApplicant['dob'],
        'email' => (string)($f['email'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'otp' => $otp,
    ];
    if (!empty($f['birthPlaceCorrection'])) {
        $addr = cp_resolve_address($f);
        $fill = $addr['fill'];
        $officeId = (string)$addr['officeId'];
        $fields['birthPlaceCorrectionCheckbox'] = 'yes';
        $fields['birthPlaceCountry'] = '1';
        $fields['birthPlaceDiv'] = '6';
        $fields['birthPlaceDist'] = '52';
        $fields['birthPlaceCityCorpCantOrUpazila'] = '121';
        $fields['birthPlacePaurasavaOrUnion'] = $officeId;
        $fields['birthPlaceWardInPaurasavaOrUnion'] = (string)$addr['wardId'];
        $fields['birthPlaceWardInCityCorp'] = '-1';
        $fields['birthPlaceArea'] = '-1';
        $fields['birthPlacePostOfc'] = $addr['postBn'];
        $fields['birthPlacePostOfcEn'] = $addr['postEn'];
        $fields['birthPlacePostCode'] = $addr['postCode'];
        $fields['birthPlaceVilAreaTownBn'] = $fill['villageBn'];
        $fields['birthPlaceVilAreaTownEn'] = $fill['villageEn'];
        $fields['birthPlaceHouseRoadBn'] = $fill['houseBn'];
        $fields['birthPlaceHouseRoadEn'] = $fill['houseEn'];
        $fields['birthPlaceLocationId'] = $officeId;
        $fields['birthPlaceEn'] = $fill['fullEn'];
        $fields['birthPlaceBn'] = $fill['fullBn'];
    }
    if (!empty($f['permPresentCorrection'])) {
        $addr = cp_resolve_address($f);
        $fill = $addr['fill'];
        $officeId = (string)$addr['officeId'];
        $addrEn = $fill['fullEn'];
        $addrBn = $fill['fullBn'];
        $fields['permAddrCorrectionCheckbox'] = 'yes';
        $fields['permAddrCountry'] = '1';
        $fields['permAddrDiv'] = '6';
        $fields['permAddrDist'] = '52';
        $fields['permAddrCityCorpCantOrUpazila'] = '121';
        $fields['permAddrPaurasavaOrUnion'] = $officeId;
        $fields['permAddrWardInPaurasavaOrUnion'] = (string)$addr['wardId'];
        $fields['permAddrWardInCityCorp'] = '-1';
        $fields['permAddrArea'] = '-1';
        $fields['permAddrPostOfc'] = $addr['postBn'];
        $fields['permAddrPostOfcEn'] = $addr['postEn'];
        $fields['permAddrPostCode'] = $addr['postCode'];
        $fields['permAddrVilAreaTownBn'] = $fill['villageBn'];
        $fields['permAddrVilAreaTownEn'] = $fill['villageEn'];
        $fields['permAddrHouseRoadBn'] = $fill['houseBn'];
        $fields['permAddrHouseRoadEn'] = $fill['houseEn'];
        $fields['permAddrLocationId'] = $officeId;
        $fields['permAddrEn'] = $addrEn;
        $fields['permAddrBn'] = $addrBn;
        $fields['copyPermAddrToPrsntAddr'] = 'yes';
        $fields['prsntAddrCorrectionCheckbox'] = 'yes';
        $fields['prsntAddrCountry'] = '1';
        $fields['prsntAddrDiv'] = '6';
        $fields['prsntAddrDist'] = '52';
        $fields['prsntAddrCityCorpCantOrUpazila'] = '121';
        $fields['prsntAddrPaurasavaOrUnion'] = $officeId;
        $fields['prsntAddrWardInPaurasavaOrUnion'] = (string)$addr['wardId'];
        $fields['prsntAddrWardInCityCorp'] = '-1';
        $fields['prsntAddrArea'] = '-1';
        $fields['prsntAddrPostOfc'] = $addr['postBn'];
        $fields['prsntAddrPostOfcEn'] = $addr['postEn'];
        $fields['prsntAddrPostCode'] = $addr['postCode'];
        $fields['prsntAddrVilAreaTownBn'] = $fill['villageBn'];
        $fields['prsntAddrVilAreaTownEn'] = $fill['villageEn'];
        $fields['prsntAddrHouseRoadBn'] = $fill['houseBn'];
        $fields['prsntAddrHouseRoadEn'] = $fill['houseEn'];
        $fields['prsntAddrLocationId'] = $officeId;
        $fields['prsntAddrEn'] = $addrEn;
        $fields['prsntAddrBn'] = $addrBn;
    }
    $ids = [];
    foreach (($st['attachments'] ?? []) as $a) {
        if (!empty($a['id'])) {
            $ids[] = (string)$a['id'];
        }
    }
    $fields['attachments'] = $ids;
    return $fields;
}

function cp_multipart(array $fields): array
{
    return bc_multipart($fields);
}

function cp_validate_live(string $sid, array $st, array $f): array
{
    $fields = cp_build_fields($st, $f);
    [$body, $ctype] = cp_multipart($fields);
    [$s, $h, $b, $u] = cp_http(CP_VALIDATE, [
        'jar' => cp_jar_file($sid),
        'raw' => $body,
        'referer' => CP_CORR,
        'headers' => array_merge(cp_api_headers((string)$st['csrf']), [
            'Content-Type: ' . $ctype,
            'Accept: */*',
        ]),
    ]);
    $j = json_decode($b, true);
    if ($s === 200 && is_array($j) && ((($j['success'] ?? false) === true) || (($j['code'] ?? '') === 'VALID'))) {
        return $j;
    }
    $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
    throw new RuntimeException($msg !== '' ? $msg : 'আবেদনটি বিআরআইএস যাচাইয়ে উত্তীর্ণ হয়নি');
}

function cp_otp_send_live(string $sid, array $st, array $f): array
{
    // Resolved server-side before any BDRIS call (throws when a
    // non-admin has no saved applicant).
    $cpApplicant = cp_resolve_applicant($st, $f);
    $j = bc_otp_send(CP_OTP_SEND, cp_jar_file($sid), (string)$st['csrf'], CP_CORR, [
        'appType' => CP_APP_TYPE,
        'phone' => (string)($f['phone'] ?? ''),
        'email' => (string)($f['email'] ?? ''),
        'officeId' => '0',
        'personUbrn' => (string)($f['brn'] ?? ''),
        'relation' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)$cpApplicant['name_en'],
        'applicantBrn' => (string)$cpApplicant['brn'],
        'applicantDob' => (string)$cpApplicant['dob'],
        'officeAddressType' => '',
    ], 90);
    $st['otp_sent'] = true;
    $st['otp_phone'] = (string)($f['phone'] ?? '');
    $st['otp_email'] = (string)($f['email'] ?? '');
    $st['otp_sent_at'] = time();
    $st['otp_binding'] = cp_otp_binding($st, $f);
    $cpOfficeId = (int)($f['office'] ?? 0);
    $st['otp_office_id'] = cp_office($cpOfficeId) !== null ? $cpOfficeId : cp_default_office_id();
    $st['verified_binding'] = '';
    $st['verified'] = false;
    cp_state_save($sid, $st);
    return $j;
}

function cp_otp_verify_live(string $sid, array $st, array $f, string $otp): array
{
    $cpApplicant = cp_resolve_applicant($st, $f);
    $j = bc_otp_verify(CP_OTP_VERIFY, cp_jar_file($sid), (string)$st['csrf'], CP_CORR, [
        'otp' => $otp,
        'appType' => CP_APP_TYPE,
        'personUbrn' => (string)($f['brn'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'geoLocationId' => '0',
        'email' => (string)($f['email'] ?? ''),
        'officeId' => '0',
        'relation' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)$cpApplicant['name_en'],
        'applicantBrn' => (string)$cpApplicant['brn'],
        'applicantDob' => (string)$cpApplicant['dob'],
        'officeAddressType' => '',
    ], 90);
    $st['verified'] = true;
    $st['verified_binding'] = cp_otp_binding($st, $f);
    cp_state_save($sid, $st);
    return $j;
}

function cp_extract_application_no(string $html): string
{
    return bc_extract_application_no($html);
}

function cp_extract_deadline(string $html): string
{
    return bc_extract_deadline($html);
}

function cp_extract_errors(string $html): array
{
    return bc_extract_errors($html);
}

function cp_submit_live(string $sid, array $st, array $f, string $otp): array
{
    // Tier-plan monthly BDRIS quota (src/subscription.php): binds only
    // active Pro/Heavy/Max holders; everyone else passes untouched and
    // admins are exempt. Checked before any BDRIS network call.
    if (!is_admin()) {
        $cpGate = repdoc_plan_quota_gate(bt_my_user_id(), 'bdris');
        if (!$cpGate['allowed']) {
            return [false, 'আপনার প্ল্যানের মাসিক BDRIS লিমিট শেষ হয়ে গেছে। প্ল্যান আপগ্রেড করুন: https://repdoc.xyz/public/subscribe/', '', '', ''];
        }
    }
    $fields = cp_build_fields($st, $f, $otp);
    [$body, $ctype] = cp_multipart($fields);
    [$s, $h, $b, $final] = cp_http(CP_SUBMIT, [
        'jar' => cp_jar_file($sid),
        'raw' => $body,
        'follow' => true,
        'referer' => CP_CORR,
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
    $debug = cp_dir('debug') . 'submit_' . $sid . '_' . date('Ymd-His') . '.html';
    @file_put_contents($debug, $b);
    if (stripos($b, 'Please type on browser') !== false) {
        return [false, 'BDRIS নিরাপত্তা ফিল্টার আবেদনটি আটকে দিয়েছে; আবার চেষ্টা করুন।', '', $final, $b];
    }
    if ($s >= 500) {
        return [false, 'BDRIS সার্ভার ত্রুটি (HTTP ' . $s . ')', '', $final, $b];
    }
    $appNo = cp_extract_application_no($b);
    $isForm = str_contains($b, 'birth_info_correction_application_form');
    $successWords = (stripos($b, 'সফল ভাবে') !== false) || (stripos($b, 'সফলভাবে') !== false) || (stripos($b, 'successfully') !== false) || (stripos($b, 'দাখিল হয়েছে') !== false);
    $failureWords = (stripos($b, 'সফল হয়নি') !== false) || (stripos($b, 'not successful') !== false) || (stripos($b, 'ব্যর্থ') !== false) || (stripos($b, 'দাখিল হয়নি') !== false);
    if ($appNo !== '' || ($successWords && !$failureWords && !$isForm)) {
        return [true, 'আবেদন সফলভাবে জমা হয়েছে', $appNo, $final, $b];
    }
    $errors = cp_extract_errors($b);
    if ($errors) {
        return [false, implode(' | ', $errors), '', $final, $b];
    }
    if ($isForm) {
        return [false, 'আবেদন জমা হয়নি; ফর্মটি আবার দেখা যাচ্ছে', '', $final, $b];
    }
    return [false, 'আবেদনের ফলাফল নিশ্চিত করা যায়নি (HTTP ' . $s . ')', '', $final, $b];
}

function cp_collect_form(?array $st = null): array
{
    global $cpDefaults, $cpWards, $cpVoterAreas, $cpAttachmentTypes;
    $f = [];
    foreach ($cpDefaults as $k => $d) {
        $f[$k] = cp_post($k, is_bool($d) ? '' : (string)$d);
    }
    // Selected office: posted select wins; when absent, the user's
    // saved default office applies. A posted value outside the Sonatola
    // allowlist is kept as-is so cp_form_errors can reject it.
    $officeRaw = cp_post('office');
    $f['office'] = $officeRaw === '' ? cp_default_office_id() : (int)(preg_replace('/\D+/', '', cp_digits($officeRaw)) ?? '');
    // Manual address parts for non-Balua offices (village + post office
    // typed by hand in both languages, plus the post code).
    $f['addrVillageBn'] = cp_post('addrVillageBn');
    $f['addrVillageEn'] = cp_post('addrVillageEn');
    $f['addrPostBn'] = cp_post('addrPostBn');
    $f['addrPostEn'] = cp_post('addrPostEn');
    $f['addrPostCode'] = preg_replace('/\D+/', '', cp_digits(cp_post('addrPostCode'))) ?? '';
    $f['declaration'] = cp_post('declaration') === 'on';
    $f['brn'] = preg_replace('/\D+/', '', cp_digits((string)$f['brn'])) ?? '';
    $f['dob'] = cp_date((string)$f['dob']);
    $f['correctedDob'] = cp_date((string)$f['correctedDob']);
    $f['applicantBrn'] = preg_replace('/\D+/', '', cp_digits((string)$f['applicantBrn'])) ?? '';
    $f['applicantDob'] = cp_date((string)$f['applicantDob']);
    $f['applicantNid'] = preg_replace('/\D+/', '', cp_digits((string)$f['applicantNid'])) ?? '';
    $f['correctedNid'] = preg_replace('/\D+/', '', cp_digits((string)$f['correctedNid'])) ?? '';
    $f['correctedThChild'] = preg_replace('/\D+/', '', cp_digits((string)$f['correctedThChild'])) ?? '';
    $f['phone'] = cp_phone_raw((string)$f['phone']);
    $f['otp'] = preg_replace('/\D+/', '', cp_digits((string)$f['otp'])) ?? '';
    $f['relation'] = strtoupper(trim((string)$f['relation']));
    $f['attachmentType'] = (string)($f['attachmentType'] ?? '44');
    if (!isset($cpAttachmentTypes[$f['attachmentType']])) {
        $f['attachmentType'] = '44';
    }
    foreach (array_keys(cp_correction_fields()) as $reasonField) {
        if (trim((string)($f['reason_' . $reasonField] ?? '')) === '') {
            $f['reason_' . $reasonField] = CP_REASON;
        }
    }
    // Applicant comes from the saved per-user default (server-side);
    // posted applicant fields are never trusted. For SELF the searched
    // person's own record supplies the applicant identity.
    if ((string)$f['relation'] === 'SELF') {
        $selfRow = ($st !== null && is_array($st['search']['rows'][0] ?? null)) ? $st['search']['rows'][0] : [];
        if (trim((string)$f['applicantName']) === '' && trim((string)($selfRow['personNameEn'] ?? '')) !== '') {
            $f['applicantName'] = trim((string)$selfRow['personNameEn']);
        }
        $f['applicantBrn'] = (string)$f['brn'];
        $f['applicantDob'] = (string)$f['dob'];
    } else {
        $effApplicant = cp_effective_applicant();
        if ($effApplicant !== null) {
            $f['applicantName'] = (string)$effApplicant['name_en'];
            $f['applicantBrn'] = preg_replace('/\D+/', '', (string)$effApplicant['brn']) ?? '';
            $f['applicantDob'] = cp_date((string)$effApplicant['dob']);
        } else {
            $f['applicantName'] = '';
            $f['applicantBrn'] = '';
            $f['applicantDob'] = '';
        }
    }
    $f['birthPlaceWard'] = (string)($f['birthPlaceWard'] ?? '');
    $f['birthPlaceVillage'] = (string)($f['birthPlaceVillage'] ?? '');
    $officeForArea = cp_office((int)$f['office']);
    if ($officeForArea !== null && (int)$f['office'] !== 1356) {
        // Non-Balua: the village is typed by hand, not picked from the
        // Balua database list.
        $f['birthPlaceVillageBn'] = (string)$f['addrVillageBn'];
        $f['birthPlaceVillageEn'] = (string)$f['addrVillageEn'];
    } else {
        $area = $cpVoterAreas[$f['birthPlaceVillage']] ?? null;
        $f['birthPlaceVillageBn'] = $area ? (string)$area['bn'] : '';
        $f['birthPlaceVillageEn'] = $area ? (string)$area['en'] : '';
    }
    $f['birthPlaceCorrection'] = $f['birthPlaceWard'] !== '' || $f['birthPlaceVillage'] !== '';
    $f['permPresentCorrection'] = $f['birthPlaceCorrection'];
    $f['permWard'] = $f['birthPlaceWard'];
    $f['permVillage'] = $f['birthPlaceVillage'];
    $f['permVillageBn'] = $f['birthPlaceVillageBn'];
    $f['permVillageEn'] = $f['birthPlaceVillageEn'];
    return $f;
}

function cp_form_state(array $f): array
{
    $keys = [
        'brn', 'dob', 'correctedNameBn', 'correctedNameEn', 'correctedDob', 'correctedGender',
        'correctedFatherBn', 'correctedFatherEn', 'correctedMotherBn', 'correctedMotherEn',
        'correctedThChild', 'correctedNationality', 'correctedNid', 'correctedPassport',
        'correctedFatherNationality', 'correctedMotherNationality', 'correctionDetails',
        'relation', 'applicantName', 'applicantBrn', 'applicantDob', 'applicantNid',
        'office', 'addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn', 'addrPostCode',
        'birthPlaceCorrection', 'birthPlaceWard', 'birthPlaceVillage',
        'birthPlaceVillageBn', 'birthPlaceVillageEn',
        'permPresentCorrection', 'permWard', 'permVillage', 'permVillageBn', 'permVillageEn',
        'phone', 'email', 'attachmentType', 'declaration',
    ];
    foreach (array_keys(cp_correction_fields()) as $reasonField) {
        $keys[] = 'reason_' . $reasonField;
    }
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = $f[$k] ?? '';
    }
    return $out;
}

function cp_form_errors(array &$f, array $st, bool $requireOtp = false): array
{
    global $cpRelations, $cpGenders, $cpWards, $cpVoterAreas;
    $errors = [];
    $hasSearch = !empty($st['search']['ubrn']);
    if (strlen((string)$f['brn']) !== 17) {
        $errors[] = 'জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
    }
    if ((string)$f['dob'] === '') {
        $errors[] = 'জন্ম তারিখ DD/MM/YYYY আকারে দিন';
    }
    if (!$hasSearch) {
        $errors[] = 'আগে জন্ম তথ্য সার্চ করুন';
    } else {
        if ((string)$f['brn'] !== (string)$st['search']['ubrn'] || (string)$f['dob'] !== (string)$st['search']['dob']) {
            $errors[] = 'সার্চ করা জন্ম তথ্যের সাথে নম্বর/তারিখ মিলছে না; আবার সার্চ করুন';
        }
        if (empty($st['captcha_ans'])) {
            $errors[] = 'ক্যাপচা যাচাই হয়নি; আবার সার্চ করুন';
        }
    }
    if (!isset($cpRelations[(string)$f['relation']])) {
        $errors[] = 'আবেদনকারীর সম্পর্ক নির্বাচন করুন';
    }
    // Server-side Sonatola lock for the selected office.
    $cpOfficeSel = cp_office((int)($f['office'] ?? 0));
    if ($cpOfficeSel === null) {
        $errors[] = 'কার্যালয় শুধু সোনাতলার তালিকাভুক্ত অফিস হতে হবে';
    }
    if (!empty($f['birthPlaceCorrection']) && $cpOfficeSel !== null) {
        $wardOk = false;
        foreach ($cpOfficeSel['wards'] as $w) {
            if ((string)$w['id'] === (string)$f['birthPlaceWard']) {
                $wardOk = true;
                break;
            }
        }
        if (!$wardOk) {
            $errors[] = 'ঠিকানার ওয়ার্ড নির্বাচন করুন';
        } elseif ((int)$f['office'] === 1356) {
            if (!isset($cpVoterAreas[$f['birthPlaceVillage']])) {
                $errors[] = 'ঠিকানার গ্রাম/এলাকা নির্বাচন করুন';
            } elseif ((int)$cpVoterAreas[$f['birthPlaceVillage']]['ward'] !== (int)$cpWards[$f['birthPlaceWard']]['no']) {
                $errors[] = 'ঠিকানার ওয়ার্ড ও গ্রাম/এলাকা মিলছে না';
            }
        } else {
            if (trim((string)($f['addrVillageBn'] ?? '')) === '' || trim((string)($f['addrVillageEn'] ?? '')) === ''
                || trim((string)($f['addrPostBn'] ?? '')) === '' || trim((string)($f['addrPostEn'] ?? '')) === '') {
                $errors[] = 'বালুয়া ছাড়া অন্য ইউনিয়নে গ্রাম ও ডাকঘরের নাম বাংলায় ও ইংরেজিতে লিখুন';
            }
            if (!preg_match('/^\d{4}$/', (string)($f['addrPostCode'] ?? ''))) {
                $errors[] = 'ডাকঘরের পোস্ট কোড (৪ ডিজিট) লিখুন';
            }
        }
    }
    if ((string)$f['relation'] !== 'SELF' && cp_effective_applicant() === null) {
        // Non-admin without a saved applicant: blocked here, before any
        // BDRIS call is made (same message as the birth form).
        $errors[] = 'আগে নিজের আবেদনকারীর তথ্য সেট করুন (নাম, জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ)';
    } else {
        if (trim((string)$f['applicantName']) === '') {
            $errors[] = 'আবেদনকারীর নাম (English) দিন';
        }
        if ((string)$f['relation'] !== 'SELF') {
            if (strlen((string)$f['applicantBrn']) !== 17) {
                $errors[] = 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
            }
            if ((string)$f['applicantDob'] === '') {
                $errors[] = 'আবেদনকারীর জন্ম তারিখ DD/MM/YYYY আকারে দিন';
            }
        }
    }
    if ((string)$f['applicantNid'] !== '' && (strlen((string)$f['applicantNid']) < 10 || strlen((string)$f['applicantNid']) > 17)) {
        $errors[] = 'আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর সঠিক নয়';
    }
    if (!cp_phone_ok((string)$f['phone'])) {
        $errors[] = 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন';
    }
    if ((string)$f['email'] !== '' && filter_var((string)$f['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'ইমেইল ঠিকানা সঠিক নয়';
    }
    if (cp_post('correctedDob') !== '' && (string)$f['correctedDob'] === '') {
        $errors[] = 'সংশোধিত জন্ম তারিখ DD/MM/YYYY আকারে দিন';
    }
    if ((string)$f['correctedGender'] !== '' && !isset($cpGenders[(string)$f['correctedGender']])) {
        $errors[] = 'সংশোধিত লিঙ্গ সঠিকভাবে নির্বাচন করুন';
    }
    if ((string)$f['correctedThChild'] !== '' && ((int)$f['correctedThChild'] < 1 || (int)$f['correctedThChild'] > 15)) {
        $errors[] = 'পিতা-মাতার কততম সন্তান ১ থেকে ১৫ এর মধ্যে দিন';
    }
    $any = !empty($f['birthPlaceCorrection']) || !empty($f['permPresentCorrection']);
    foreach (['correctedNameBn', 'correctedNameEn', 'correctedDob', 'correctedGender', 'correctedFatherBn', 'correctedFatherEn', 'correctedMotherBn', 'correctedMotherEn', 'correctedThChild', 'correctedNationality', 'correctedNid', 'correctedPassport', 'correctedFatherNationality', 'correctedMotherNationality'] as $k) {
        if (trim((string)($f[$k] ?? '')) !== '') {
            $any = true;
            break;
        }
    }
    if (!$any) {
        $errors[] = 'অন্তত একটি সংশোধিত তথ্য দিন';
    }
    if ($hasSearch) {
        try {
            cp_correction_info($f, $st['search']['rows'][0] ?? []);
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
    if (empty($st['attachments'])) {
        $errors[] = 'অন্তত একটি সংযুক্তি আপলোড করুন';
    }
    if (empty($f['declaration'])) {
        $errors[] = 'ঘোষণা সম্মতি দিন';
    }
    if ($requireOtp && !preg_match('/^\d{4,8}$/', (string)$f['otp'])) {
        $errors[] = 'OTP কোড দিন';
    }
    return array_values(array_unique($errors));
}

function cp_result_details(array $st, array $f, array $info, string $appNo, string $deadline, string $ref): array
{
    global $cpRelations, $cpGenders;
    $row = $st['search']['rows'][0] ?? [];
    $office = trim((string)($row['registrationOfficeNameBn'] ?? ''));
    if ($office === '') {
        $office = 'বালুয়া ইউনিয়ন পরিষদ';
    }
    $currentGender = (string)($row['gender'] ?? '');
    $genderLabel = $cpGenders[cp_gender_code($currentGender)] ?? $currentGender;
    $relation = (string)($f['relation'] ?? 'OTHERS');
    $isSelf = $relation === 'SELF';
    $attachments = [];
    foreach (($st['attachments'] ?? []) as $a) {
        $attachments[] = [
            'id' => (string)($a['id'] ?? ''),
            'name' => (string)($a['original'] ?? ''),
            'type_name' => (string)($a['name'] ?? ''),
        ];
    }
    $correctedNameBn = trim((string)($f['correctedNameBn'] ?? ''));
    $correctedNameEn = trim((string)($f['correctedNameEn'] ?? ''));
    $cpStampOffice = cp_office((int)($f['office'] ?? 0));
    return [
        'kind' => 'correction',
        'application' => $ref,
        'live' => true,
        'live_application_no' => $appNo,
        'deadline' => $deadline,
        'submitted_at' => date('d/m/Y, h:i A'),
        'submitted_iso' => date('c'),
        'office' => $office,
        'office_union_id' => $cpStampOffice !== null ? (int)$cpStampOffice['id'] : (int)($f['office'] ?? 0),
        'office_union_bn' => $cpStampOffice !== null ? (string)$cpStampOffice['bn'] : '',
        'office_union_en' => $cpStampOffice !== null ? (string)$cpStampOffice['en'] : '',
        'brn' => (string)($f['brn'] ?? ''),
        'name_bn' => (string)($row['personNameBn'] ?? ''),
        'name_en' => (string)($row['personNameEn'] ?? ''),
        'dob' => cp_date((string)($row['personDob'] ?? '')) ?: (string)($f['dob'] ?? ''),
        'gender' => $genderLabel,
        'father_bn' => (string)($row['fatherNameBn'] ?? ''),
        'father_en' => (string)($row['fatherNameEn'] ?? ''),
        'mother_bn' => (string)($row['motherNameBn'] ?? ''),
        'mother_en' => (string)($row['motherNameEn'] ?? ''),
        'correction_type' => implode(', ', cp_info_labels($info)),
        'corrections' => $info,
        'corrected_name_bn' => $correctedNameBn,
        'corrected_name_en' => $correctedNameEn,
        'corrected_dob' => (string)($f['correctedDob'] ?? ''),
        'corrected_father_bn' => (string)($f['correctedFatherBn'] ?? ''),
        'corrected_father_en' => (string)($f['correctedFatherEn'] ?? ''),
        'corrected_mother_bn' => (string)($f['correctedMotherBn'] ?? ''),
        'corrected_mother_en' => (string)($f['correctedMotherEn'] ?? ''),
        'corrected_gender' => $cpGenders[(string)($f['correctedGender'] ?? '')] ?? (string)($f['correctedGender'] ?? ''),
        'corrected_th_child' => (string)($f['correctedThChild'] ?? ''),
        'corrected_nationality' => (string)($f['correctedNationality'] ?? ''),
        'corrected_nid' => (string)($f['correctedNid'] ?? ''),
        'corrected_passport' => (string)($f['correctedPassport'] ?? ''),
        'correction_details' => (string)($f['correctionDetails'] ?? ''),
        'relation' => $cpRelations[$relation] ?? $relation,
        'relation_bdris' => $relation,
        'applicant_name' => (string)($f['applicantName'] ?? ''),
        'applicant_brn' => $isSelf ? (string)($f['brn'] ?? '') : (string)($f['applicantBrn'] ?? ''),
        'applicant_dob' => $isSelf ? (string)($f['dob'] ?? '') : (string)($f['applicantDob'] ?? ''),
        'applicant_nid' => (string)($f['applicantNid'] ?? ''),
        'address_correction' => !empty($f['birthPlaceCorrection']),
        'corrected_address_post_bn' => !empty($f['birthPlaceCorrection']) ? (string)(cp_resolve_address_safe($f)['postBn'] ?? '') : '',
        'corrected_address_post_en' => !empty($f['birthPlaceCorrection']) ? (string)(cp_resolve_address_safe($f)['postEn'] ?? '') : '',
        'corrected_address_post_code' => !empty($f['birthPlaceCorrection']) ? (string)(cp_resolve_address_safe($f)['postCode'] ?? '') : '',
        'corrected_birth_place_ward' => (string)($f['birthPlaceWard'] ?? ''),
        'corrected_birth_place_village' => (string)($f['birthPlaceVillageBn'] ?? ''),
        'corrected_birth_place_village_en' => (string)($f['birthPlaceVillageEn'] ?? ''),
        'perm_present_correction' => !empty($f['permPresentCorrection']),
        'corrected_perm_ward' => (string)($f['permWard'] ?? ''),
        'corrected_perm_village' => (string)($f['permVillageBn'] ?? ''),
        'corrected_perm_village_en' => (string)($f['permVillageEn'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'otp_phone' => (string)($f['phone'] ?? ''),
        'email' => (string)($f['email'] ?? ''),
        'attachments_note' => implode(', ', array_map(static fn($a) => (string)($a['name'] ?? ''), $attachments)),
        'attachments' => $attachments,
        'declaration' => true,
    ];
}

function cp_extra_styles(): void
{
    echo '<style>
.steps{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:10px 0 2px;font-size:12px}
.steps>span{display:inline-flex;align-items:center;gap:6px;padding:7px 11px;border:1px solid #d7e5dc;border-radius:999px;background:#fff;color:#63766c;font-weight:600}
.steps>span.on{background:#eaf6ef;border-color:#b9ddc9;color:#0f5e43}
.steps .live-pill{margin-left:auto;border-color:#cfe3d8;background:#f6fbf8;color:#0d6b43}
.steps .live-pill i{width:7px;height:7px;border-radius:50%;background:#16a34a;display:inline-block}
.captcha-box{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#f8fbf9;border:1px dashed #cfe0d7;border-radius:11px;padding:12px}
.captcha-box img{height:48px;width:auto;border-radius:6px;background:#fff;border:1px solid #e2eae5;padding:3px}
.captcha-box small{color:#63766c}
.record{background:#f8fbf9;border:1px solid #e2eae5;border-radius:11px;padding:14px 16px;margin:4px 0 12px}
.record h3{margin:0 0 4px;font-size:16px}
.record p{margin:2px 0;color:#52665b;font-size:12.5px}
.btn-danger{background:#fef5f4;border-color:#f3c5bf;color:#b42318}
.btn-danger:hover{background:#fdecea}
.btn-soft{background:#eef6f2;border-color:#cfe3d8;color:#0f5e43}
.btn-soft:hover{background:#e3f1e9}
.alert.ok{background:#f0fbf5;border-color:#bfe6d2;color:#0d6b43}
.alert.info{background:#f2f7ff;border-color:#c9dbf5;color:#1d4e89}
.file-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border:1px solid #e2eae5;border-radius:9px;margin-top:8px;font-size:12.5px;background:#fbfdfc}
.file-row span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.otp-box{background:#f6fbf8;border:1px solid #d7e5dc;border-radius:11px;padding:14px 16px;margin-top:12px}
.muted{color:#63766c;font-size:12px}
.corr-table-wrap{overflow-x:auto;border:1px solid #e2eae5;border-radius:11px;background:#fff}
.corr-table{width:100%;border-collapse:separate;border-spacing:0;min-width:760px;font-size:12.5px}
.corr-table th,.corr-table td{padding:10px 11px;border-bottom:1px solid #eef3f0;vertical-align:middle;text-align:left}
.corr-table thead th{background:#f4f9f6;color:#3d5247;font-size:11.5px;letter-spacing:.2px;position:sticky;top:0;z-index:1}
.corr-table tbody tr:last-child th,.corr-table tbody tr:last-child td{border-bottom:0}
.corr-table tbody th{width:21%;font-weight:600;color:#243b30;background:#fbfdfc}
.corr-table tbody th small{display:block;font-weight:400;color:#8a9a90;font-size:10.5px;margin-top:2px}
.corr-table td.cur{width:22%;color:#52665b;background:#fbfdfc}
.corr-table td:nth-child(3){width:30%}
.corr-table td:nth-child(4){width:27%}
.corr-table input,.corr-table select{width:100%;font-family:inherit;font-size:12.5px;color:var(--ink);background:#fff;border:1px solid #cfded5;border-radius:8px;padding:8px 9px;outline:none}
.corr-table input:focus,.corr-table select:focus{border-color:#8fb7a4;box-shadow:0 0 0 3px rgba(15,94,67,.10)}
.corr-table td:nth-child(4) input{background:#fbfdfc;color:#3d5247}
.save-state{float:right;font-size:11px;color:#63766c;background:#f4f9f6;border:1px solid #e2eae5;border-radius:999px;padding:5px 9px;margin-top:4px}
.save-state.saving{color:#8a6d1d;background:#fff8e8;border-color:#f0e0b8}
.save-state.saved{color:#0d7b4f;background:#eef9f2;border-color:#c9ebd8}
.save-state.error{color:#b42318;background:#fef5f4;border-color:#f3c5bf}
.addr-correction{margin-top:10px;padding:14px;border:1px solid #dbe8df;border-radius:12px;background:#f8fbf9}
.addr-correction .hint{display:block;margin-top:10px;font-size:11px;color:#63766c;font-weight:400}
.file-picker{display:flex;align-items:center;gap:10px;flex-wrap:wrap;position:relative}
.file-picker input[type=file]{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}
.file-pick-btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:8px 13px;border:1px solid #cfe3d8;border-radius:8px;background:#eef6f2;color:#0f5e43;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap}
.file-pick-btn:hover{background:#e3f1e9}
.file-pick-name{font-size:11.5px;color:#63766c;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
.file-preview{margin-top:10px;padding:8px;border:1px solid #d9e5de;border-radius:10px;background:#f7faf8;max-width:220px}
.file-preview img{display:block;width:100%;max-height:180px;object-fit:contain;border-radius:7px}
.file-preview-pdf{display:inline-flex;align-items:center;justify-content:center;min-width:74px;min-height:42px;padding:6px 12px;border-radius:7px;background:#fdeceb;color:#a0251c;font-size:12px;font-weight:700}
.upload-progress{margin-top:10px}
.upload-progress-top{display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:6px;font-size:11.5px;color:#63766c}
.upload-bar{height:8px;border-radius:999px;background:#e4eee9;overflow:hidden}
.upload-bar i{display:block;height:100%;width:0;border-radius:999px;background:#0f5e43;transition:width .2s ease}
.upload-progress.error .upload-bar i{background:#b3261e}
.upload-progress.error .upload-progress-top{color:#b3261e}
.phone-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:end}
.phone-actions{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end}
@media(max-width:700px){.phone-row{grid-template-columns:1fr}.phone-actions{justify-content:flex-start}}
@media(max-width:640px){.corr-table-wrap{border-radius:10px}.corr-table{min-width:700px}}
</style>';
}

$cpRelations = [
    'FATHER' => 'পিতা',
    'MOTHER' => 'মাতা',
    'SELF' => 'নিজ',
    'GRANDFATHER' => 'দাদা',
    'GRANDMOTHER' => 'দাদি',
    'MATERNALGRANDFATHER' => 'নানা',
    'MATERNALGRANDMOTHER' => 'নানি',
    'GUARDIAN' => 'অভিভাবক',
    'OTHERS' => 'অন্যান্য',
];

$cpAttachmentTypes = require __DIR__ . '/correction-types.php';
$cpGenders = [
    'MALE' => 'পুরুষ',
    'FEMALE' => 'মহিলা',
    'THIRD_GENDER' => 'তৃতীয় লিঙ্গ',
];
$cpWards = [
    '30471' => ['no' => 1, 'label' => 'ওয়ার্ড ১'],
    '30472' => ['no' => 2, 'label' => 'ওয়ার্ড ২'],
    '30473' => ['no' => 3, 'label' => 'ওয়ার্ড ৩'],
    '30474' => ['no' => 4, 'label' => 'ওয়ার্ড ৪'],
    '30475' => ['no' => 5, 'label' => 'ওয়ার্ড ৫'],
    '30476' => ['no' => 6, 'label' => 'ওয়ার্ড ৬'],
    '30477' => ['no' => 7, 'label' => 'ওয়ার্ড ৭'],
    '30478' => ['no' => 8, 'label' => 'ওয়ার্ড ৮'],
    '30479' => ['no' => 9, 'label' => 'ওয়ার্ড ৯'],
];
$cpVoterAreas = [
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
$cpDefaults = [
    'brn' => '',
    'dob' => '',
    'captchaAns' => '',
    'correctedNameBn' => '',
    'correctedNameEn' => '',
    'correctedDob' => '',
    'correctedGender' => '',
    'correctedFatherBn' => '',
    'correctedFatherEn' => '',
    'correctedMotherBn' => '',
    'correctedMotherEn' => '',
    'correctedThChild' => '',
    'correctedNationality' => '',
    'correctedNid' => '',
    'correctedPassport' => '',
    'correctedFatherNationality' => '',
    'correctedMotherNationality' => '',
    'correctionDetails' => '',
    'relation' => CP_APPLICANT_RELATION,
    // Applicant defaults are empty on purpose: the real applicant is
    // resolved server-side from the per-user saved default (admin-only
    // legacy fallback in cp_applicant_legacy). No legacy values may be
    // rendered into a non-admin's page.
    'applicantName' => '',
    'applicantBrn' => '',
    'applicantDob' => '',
    'applicantNid' => '',
    'office' => '',
    'addrVillageBn' => '',
    'addrVillageEn' => '',
    'addrPostBn' => '',
    'addrPostEn' => '',
    'addrPostCode' => '',
    'birthPlaceCorrection' => false,
    'birthPlaceWard' => '',
    'birthPlaceVillage' => '',
    'birthPlaceVillageBn' => '',
    'birthPlaceVillageEn' => '',
    'permPresentCorrection' => false,
    'permWard' => '',
    'permVillage' => '',
    'permVillageBn' => '',
    'permVillageEn' => '',
    'phone' => '',
    'email' => '',
    'attachmentType' => '44',
    'otp' => '',
    'declaration' => false,
];
foreach (array_keys(cp_correction_fields()) as $cpReasonField) {
    $cpDefaults['reason_' . $cpReasonField] = CP_REASON;
}

$cpSid = cp_sid();
$cpSelf = basename(__FILE__);
$cpFlash = $_SESSION['cp_flash'] ?? null;
unset($_SESSION['cp_flash']);
$cpBootError = '';
$cpAjax = isset($_GET['ajax']) && (string)$_GET['ajax'] === '1';
$cpAction = $_SERVER['REQUEST_METHOD'] === 'POST' ? cp_post('cp_action', 'submit') : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = cp_state_load($cpSid);
    $f = cp_collect_form($st);
    try {
        if ($cpAction === 'set_default_office') {
            $res = cp_action_set_default_office($cpSid, $st);
            if ($cpAjax) {
                cp_json($res);
            }
            if (!$res['ok']) {
                throw new RuntimeException((string)$res['message']);
            }
            cp_flash('success', (string)$res['message']);
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'set_default_applicant') {
            $res = cp_action_set_default_applicant($cpSid, $st);
            if ($cpAjax) {
                cp_json($res);
            }
            if (!$res['ok']) {
                throw new RuntimeException((string)$res['message']);
            }
            cp_flash('success', (string)$res['message']);
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'autosave') {
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            if ($cpAjax) {
                cp_json(['ok' => true, 'autosave' => true, 'saved_at' => date('h:i:s A')]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'search') {
            $errs = [];
            if (strlen((string)$f['brn']) !== 17) {
                $errs[] = 'জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে';
            }
            if ((string)$f['dob'] === '') {
                $errs[] = 'জন্ম তারিখ DD/MM/YYYY আকারে দিন';
            }
            if ((string)$f['captchaAns'] === '') {
                $errs[] = 'ক্যাপচা কোড দিন';
            }
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            $j = cp_search_api($cpSid, (string)$f['brn'], (string)$f['dob'], (string)$f['captchaAns']);
            $st = cp_state_load($cpSid);
            $st['search'] = [
                'ubrn' => (string)$f['brn'],
                'dob' => (string)$f['dob'],
                'rows' => array_values(is_array($j['data'] ?? null) ? $j['data'] : []),
            ];
            $st['captcha_ans'] = (string)$f['captchaAns'];
            $st['form'] = cp_form_state($f);
            $st['otp_sent'] = false;
            $st['otp_phone'] = '';
            $st['otp_email'] = '';
            $st['otp_sent_at'] = 0;
            $st['otp_binding'] = '';
            $st['otp_office_id'] = 0;
            $st['verified_binding'] = '';
            $st['verified'] = false;
            $st['result'] = null;
            $st['completed'] = false;
            cp_state_save($cpSid, $st);
            $message = 'জন্ম তথ্য পাওয়া গেছে। এখন সংশোধনের তথ্য ও সংযুক্তি দিন।';
            cp_flash('success', $message);
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => $message, 'refresh' => true, 'search' => true]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'upload') {
            if (empty($_FILES['attachmentFile']['name'])) {
                throw new RuntimeException('সংযুক্তি ফাইল নির্বাচন করুন');
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            $st = cp_upload_file($cpSid, $_FILES['attachmentFile'], (string)$f['attachmentType']);
            $message = 'সংযুক্তি আপলোড হয়েছে';
            cp_flash('success', $message);
            if ($cpAjax) {
                cp_json([
                    'ok' => true,
                    'message' => $message,
                    'attachments_html' => cp_attachments_html($st['attachments'] ?? []),
                    'count' => count($st['attachments'] ?? []),
                ]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'relay_poll_session') {
            $res = cp_action_relay_poll_session($cpSid);
            if ($cpAjax) {
                cp_json($res);
            }
            cp_redirect($cpSelf);
        }

        if (str_starts_with($cpAction, 'remove_')) {
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            $idx = (int)substr($cpAction, 7);
            if (isset($st['attachments'][$idx])) {
                array_splice($st['attachments'], $idx, 1);
                $st['attachments'] = array_values($st['attachments']);
                cp_state_save($cpSid, $st);
            }
            $message = 'সংযুক্তি সরানো হয়েছে';
            cp_flash('success', $message);
            if ($cpAjax) {
                cp_json([
                    'ok' => true,
                    'message' => $message,
                    'attachments_html' => cp_attachments_html($st['attachments'] ?? []),
                    'count' => count($st['attachments'] ?? []),
                ]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'validate') {
            $errs = cp_form_errors($f, $st, false);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_validate_live($cpSid, $st, $f);
            $message = 'বিআরআইএস যাচাই সফল হয়েছে। এখন OTP পাঠান।';
            cp_flash('success', $message);
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => $message, 'validated' => true]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'send_otp') {
            // Fake BDRIS outage at OTP-send time, controlled by the
            // "Fake Server Down" toggle in Admin → BDRIS Tools: while on,
            // no real OTP request reaches BDRIS for non-admin users.
            if (bdris_fake_down_blocks_user()) {
                throw new RuntimeException('BDRIS সার্ভার সাময়িকভাবে ডাউন আছে। OTP পাঠানো যাচ্ছে না — অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।');
            }
            $errs = cp_form_errors($f, $st, false);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_validate_live($cpSid, $st, $f);
            $j = cp_otp_send_live($cpSid, $st, $f);
            $message = trim((string)($j['message'] ?? 'OTP পাঠানো হয়েছে'));
            cp_flash('success', $message);
            if ($cpAjax) {
                $stAfter = cp_state_load($cpSid);
                cp_json([
                    'ok' => true,
                    'message' => $message,
                    'otp_sent' => true,
                    'otp_phone' => cp_mask_phone((string)($stAfter['otp_phone'] ?? '')),
                    'otp_time' => !empty($stAfter['otp_sent_at']) ? date('d/m/Y, h:i A', (int)$stAfter['otp_sent_at']) : '',
                    'attachments_html' => cp_attachments_html($stAfter['attachments'] ?? []),
                    'count' => count($stAfter['attachments'] ?? []),
                ]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'submit') {
            $errs = cp_form_errors($f, $st, true);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            if (empty($st['otp_sent'])) {
                throw new RuntimeException('আগে OTP পাঠান');
            }
            if ((string)$st['otp_phone'] !== (string)$f['phone']) {
                throw new RuntimeException('মোবাইল নম্বর পরিবর্তন হয়েছে; আবার OTP পাঠান');
            }
            // OTP is bound to the applicant + office it was sent under:
            // changing either after the OTP forces a fresh OTP.
            $cpCurBinding = cp_otp_binding($st, $f);
            if ((string)($st['otp_binding'] ?? '') === '' || !hash_equals((string)$st['otp_binding'], $cpCurBinding)) {
                throw new RuntimeException('আবেদনকারী বা কার্যালয় পরিবর্তন হয়েছে; আবার OTP পাঠান');
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_otp_verify_live($cpSid, $st, $f, (string)$f['otp']);
            [$ok, $msg, $appNo, $final, $html] = cp_submit_live($cpSid, $st, $f, (string)$f['otp']);
            if (!$ok) {
                throw new RuntimeException($msg);
            }
            // BDRIS accepted the submission: count it against the tier
            // plan's monthly BDRIS quota (no-op without a tier plan).
            if (user_current_plan(bt_my_user_id()) !== null) {
                log_usage(bt_my_user_id(), 'bdris_submit', 'ok', 'subscription');
            }
            $st = cp_state_load($cpSid);
            $info = cp_correction_info($f, $st['search']['rows'][0] ?? []);
            $deadline = cp_extract_deadline($html);
            $ref = cp_new_ref();
            $details = cp_result_details($st, $f, $info, $appNo, $deadline, $ref);
            $saved = cp_save($details);
            $st['result'] = [
                'ok' => true,
                'message' => $msg,
                'app_no' => $appNo,
                'deadline' => $deadline,
                'final_url' => $final,
                'saved' => $details,
                'saved_ok' => $saved,
            ];
            $st['completed'] = true;
            $st['verified'] = true;
            cp_state_save($cpSid, $st);
            // The application has moved on: no relay photo may still
            // arrive for this form state — cancel every open token.
            if (function_exists('pr_cancel_for_state')) {
                $cpOwner = bt_app_owner();
                pr_cancel_for_state((int)$cpOwner['user_id'], $cpSid);
            }
            $message = $saved ? 'আবেদন সফলভাবে জমা হয়েছে' : 'আবেদন সফলভাবে জমা হয়েছে, তবে স্থানীয়ভাবে সংরক্ষণ করা যায়নি';
            cp_flash('success', $message);
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => $message, 'refresh' => true, 'url' => $cpSelf . '?done=1', 'done' => true]);
            }
            cp_redirect($cpSelf . '?done=1');
        }

        throw new RuntimeException('অজানা অনুরোধ');
    } catch (Throwable $e) {
        if ($cpAction === 'search') {
            try {
                cp_bootstrap($cpSid, true);
            } catch (Throwable $e2) {
            }
        }
        if ($cpAjax) {
            $stAfter = cp_state_load($cpSid);
            cp_flash('error', $e->getMessage());
            $extra = [
                'attachments_html' => cp_attachments_html($stAfter['attachments'] ?? []),
                'count' => count($stAfter['attachments'] ?? []),
            ];
            if ($cpAction === 'search') {
                $extra['captcha'] = (string)($stAfter['captcha'] ?? '');
                $extra['clear_captcha'] = true;
            }
            cp_json(array_merge(['ok' => false, 'message' => $e->getMessage()], $extra));
        }
        cp_flash('error', $e->getMessage());
        cp_redirect($cpSelf);
    }
}

function cp_page_open(string $title): void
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
<title>' . cp_h($title) . '</title>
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
@media(max-width:700px){.grid2{grid-template-columns:1fr}.kv{grid-template-columns:1fr}.card-head,.card-body{padding-left:16px;padding-right:16px}.hero strong{font-size:20px}.save-state{float:none;display:inline-flex;margin:8px 0 0;max-width:100%;white-space:nowrap}}
@media print{:root{--font-bn:\'Hind Siliguri\',\'Noto Sans Bengali\',system-ui,-apple-system,\'Segoe UI\',sans-serif}.top,.actions,.notice,footer,.no-print{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%}.card{box-shadow:none;border:0;margin:0;border-radius:0}.hero{background:#fff;color:#000;border:1px solid #bbb;box-shadow:none}.hero span{opacity:1;color:#444}.kv{break-inside:avoid}}
</style>
<link rel="stylesheet" href="assets/repdoc/forms.css?v=1">
</head>
<body>' . $mqHtml . '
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

if (isset($_GET['restart'])) {
    cp_state_reset($cpSid);
    if ($cpAjax) {
        cp_json(['ok' => true, 'refresh' => true, 'url' => $cpSelf, 'restart' => true]);
    }
    cp_redirect($cpSelf);
}

$st = cp_state_load($cpSid);

if (isset($_GET['done'])) {
    if (!is_array($st['result'] ?? null)) {
        cp_flash('error', 'সফল আবেদনের তথ্য পাওয়া যায়নি; নতুন করে চেষ্টা করুন।');
        cp_redirect($cpSelf);
    }
    $res = $st['result'];
    $d = is_array($res['saved'] ?? null) ? $res['saved'] : [];
    $appNo = (string)($res['app_no'] ?? ($d['live_application_no'] ?? ''));
    $deadline = (string)($res['deadline'] ?? ($d['deadline'] ?? ''));
    $pick = function (string $k, string $fallback = '—') use ($d): string {
        $v = trim((string)($d[$k] ?? ''));
        return $v !== '' ? $v : $fallback;
    };
    cp_page_open('সংশোধন আবেদন সফল');
    cp_extra_styles();
    ?>
    <main id="cpApp"><div class="wrap">
    <div class="steps"><span class="on">১. জন্ম তথ্য সার্চ</span><span class="on">২. তথ্য ও সংযুক্তি</span><span class="on">৩. OTP ও জমা</span><span class="live-pill"><i></i> Live BDRIS</span></div>
    <div class="card"><div class="card-body">
    <div class="hero"><div><span>বিআরআইএস আবেদন নম্বর</span><strong><?php echo cp_h($appNo !== '' ? $appNo : '—'); ?></strong></div><div><span>জমা দেওয়ার শেষ তারিখ</span><strong class="time"><?php echo cp_h($deadline !== '' ? $deadline : '—'); ?></strong></div><div><span>জমার সময়</span><strong class="time"><?php echo cp_h($pick('submitted_at')); ?></strong></div></div>
    <div class="alert ok" style="margin-top:16px"><strong>আবেদন সফলভাবে জমা হয়েছে।</strong> আবেদনটি সংশ্লিষ্ট কার্যালয়ে দাখিল হয়েছে।</div>
    <div class="sec-title" style="margin-top:18px"><span class="num">১</span>আবেদনের তথ্য</div>
    <div class="kv">
    <?php cp_row('কার্যালয়', $pick('office')); cp_row('জমা দেওয়ার শেষ তারিখ', $deadline); cp_row('সম্পর্ক', $pick('relation')); cp_row('মোবাইল', $pick('phone')); cp_row('ইমেইল', $pick('email')); cp_row('স্থানীয় রেফারেন্স', $pick('application')); ?>
    </div>
    <div class="sec-title"><span class="num">২</span>জন্মগ্রহণকারীর তথ্য</div>
    <div class="kv">
    <?php cp_row('নাম (বাংলা)', $pick('name_bn')); cp_row('নাম (English)', $pick('name_en')); cp_row('জন্ম নিবন্ধন নম্বর', $pick('brn')); cp_row('জন্ম তারিখ', $pick('dob')); cp_row('লিঙ্গ', $pick('gender')); ?>
    </div>
    <div class="sec-title"><span class="num">৩</span>পিতা-মাতার তথ্য</div>
    <div class="kv">
    <?php cp_row('পিতার নাম (বাংলা)', $pick('father_bn')); cp_row('পিতার নাম (English)', $pick('father_en')); cp_row('মাতার নাম (বাংলা)', $pick('mother_bn')); cp_row('মাতার নাম (English)', $pick('mother_en')); ?>
    </div>
    <div class="sec-title"><span class="num">৪</span>সংশোধনের অনুরোধ</div>
    <div class="corr-table-wrap"><table class="corr-table">
    <thead><tr><th>সংশোধনের ধরন</th><th>বর্তমান তথ্য</th><th>সংশোধিত তথ্য</th></tr></thead>
    <tbody>
    <?php
    if (!empty($d['corrections']) && is_array($d['corrections'])) {
        foreach ($d['corrections'] as $c) {
            $label = (string)($c['label'] ?? cp_info_label((string)($c['id'] ?? '')));
            $current = (string)($c['current'] ?? '');
            echo '<tr><th>' . cp_h($label) . '</th><td class="cur">' . ($current !== '' ? cp_h($current) : '<span class="muted">—</span>') . '</td><td>' . cp_h((string)($c['val'] ?? '')) . '</td></tr>';
        }
    } else {
        cp_row('সংশোধনের ধরন', $pick('correction_type'));
        cp_row('সংশোধিত নাম (বাংলা)', $pick('corrected_name_bn'));
        cp_row('সংশোধিত নাম (English)', $pick('corrected_name_en'));
        cp_row('সংশোধিত জন্ম তারিখ', $pick('corrected_dob'));
        cp_row('সংশোধিত লিঙ্গ', $pick('corrected_gender'));
    }
    ?>
    </tbody></table></div>
    <?php cp_row('অতিরিক্ত বিবরণ', $pick('correction_details')); ?>
    <div class="sec-title"><span class="num">৫</span>তথ্য প্রদানকারী/আবেদনকারী</div>
    <div class="kv">
    <?php cp_row('নাম', $pick('applicant_name')); cp_row('জন্ম নিবন্ধন নম্বর', $pick('applicant_brn')); cp_row('জন্ম তারিখ', $pick('applicant_dob')); cp_row('জাতীয় পরিচয়পত্র নম্বর', $pick('applicant_nid')); cp_row('ঠিকানা', $pick('applicant_address')); ?>
    </div>
    <div class="sec-title"><span class="num">৬</span>সংযুক্তি</div>
    <div class="kv">
    <?php
    $att = is_array($d['attachments'] ?? null) ? $d['attachments'] : [];
    if ($att) {
        foreach ($att as $a) {
            cp_row('সংযুক্তি', trim((string)($a['type_name'] ?? '') . (($a['name'] ?? '') !== '' ? ' — ' . (string)$a['name'] : '')));
        }
    } else {
        cp_row('সংযুক্তি', $pick('attachments_note'));
    }
    ?>
    </div>
    <div class="notice">নিচের প্রিন্ট বাটনে ক্লিক করে আবেদনপত্রটি প্রিন্ট করে প্রয়োজনীয় কাগজপত্রসহ আগামী <strong><?php echo cp_h($deadline !== '' ? $deadline : '—'); ?></strong> তারিখের মধ্যে সংশ্লিষ্ট নিবন্ধকের নিকট দাখিল করুন। আবেদন পত্রের নম্বরটি সংরক্ষণ করুন।</div>
    <div class="actions no-print" style="margin-top:18px"><button type="button" class="btn btn-main" onclick="window.print()">প্রিন্ট / PDF</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a><a class="btn btn-ghost" href="<?php echo cp_h($cpSelf); ?>?restart=1" data-cp-restart>নতুন সংশোধন আবেদন</a></div>
    </div></div>
    <?php bt_house_ad('correction-result'); ?>
    </div></main>
    <?php
    cp_page_close();
    exit;
}

try {
    $st = cp_bootstrap($cpSid);
} catch (Throwable $e) {
    $cpBootError = $e->getMessage();
}

$form = array_replace($cpDefaults, is_array($st['form'] ?? null) ? $st['form'] : []);
// Applicant shown in the আবেদনকারী card is the effective applicant
// (saved per-user default; legacy values only ever reach an admin).
$cpEffApplicant = cp_effective_applicant();
$cpApplicantName = $cpEffApplicant !== null ? (string)$cpEffApplicant['name_en'] : '';
$cpApplicantBrn = $cpEffApplicant !== null ? (string)$cpEffApplicant['brn'] : '';
$cpApplicantDob = $cpEffApplicant !== null ? (string)$cpEffApplicant['dob'] : '';
if ((string)$form['relation'] === 'SELF' && !empty($st['search']['rows'][0]['personNameEn'])) {
    $cpApplicantName = (string)$st['search']['rows'][0]['personNameEn'];
    $cpApplicantBrn = (string)($st['search']['ubrn'] ?? $cpApplicantBrn);
    $cpApplicantDob = (string)($st['search']['dob'] ?? $cpApplicantDob);
}
$form['applicantName'] = $cpApplicantName;
$form['applicantBrn'] = $cpApplicantBrn;
$form['applicantDob'] = $cpApplicantDob;
// Selected office: form state wins, else the saved default office.
$cpOffices = cp_offices();
$cpSelOfficeId = (int)($form['office'] ?? 0);
if (!isset($cpOffices[$cpSelOfficeId])) {
    $cpSelOfficeId = cp_default_office_id();
}
$cpSelOffice = $cpOffices[$cpSelOfficeId];
$form['office'] = $cpSelOfficeId;
$cpIsBaluaOffice = $cpSelOfficeId === 1356;
$hasSearch = !empty($st['search']['ubrn']) && !empty($st['captcha_ans']);
if ($hasSearch) {
    $form['brn'] = (string)$st['search']['ubrn'];
    $form['dob'] = (string)$st['search']['dob'];
}
$row = $hasSearch ? ($st['search']['rows'][0] ?? []) : [];
$cpFieldMap = cp_correction_fields();
$attachments = is_array($st['attachments'] ?? null) ? $st['attachments'] : [];
$otpSent = !empty($st['otp_sent']);
$currentStep = $hasSearch ? ($otpSent ? 3 : 2) : 1;
$rowGender = (string)($row['gender'] ?? '');
$rowGenderLabel = $cpGenders[cp_gender_code($rowGender)] ?? $rowGender;
$v = function (string $k, string $d = '') use ($form): string {
    $val = $form[$k] ?? $d;
    return cp_h(is_bool($val) ? ($val ? 'on' : '') : (string)$val);
};
$isSel = function (string $value, string $current): string {
    return $value === $current ? ' selected' : '';
};
cp_page_open('জন্ম নিবন্ধন সংশোধন আবেদন');
cp_extra_styles();
?>
<main id="cpApp" data-has-search="<?php echo $hasSearch ? '1' : '0'; ?>"><div class="wrap">
<?php if ($cpBootError !== '') { ?>
<div class="alert"><strong>বিআরআইএস সংযোগে সমস্যা</strong><br><?php echo cp_h($cpBootError); ?><br><a class="btn btn-ghost" style="margin-top:8px" href="<?php echo cp_h($cpSelf); ?>?restart=1" data-cp-restart>আবার চেষ্টা করুন</a></div>
<?php } ?>
<?php if (is_array($cpFlash) && !empty($cpFlash['message'])) {
    $flashType = (string)($cpFlash['type'] ?? 'error');
    $flashClass = $flashType === 'success' ? 'alert ok' : ($flashType === 'info' ? 'alert info' : 'alert');
    // Error flashes are not rendered as a top banner: init() picks the
    // hidden node up and shows it in the error popup instead.
    $flashExtra = $flashType === 'error' ? ' data-cp-flash-error hidden' : '';
    echo '<div class="' . $flashClass . '"' . $flashExtra . '>' . cp_h((string)$cpFlash['message']) . '</div>';
} ?>
<form method="post" action="<?php echo cp_h($cpSelf); ?>" enctype="multipart/form-data" novalidate id="cpForm">
<div id="cpAlert"></div>
<?php if ($hasSearch) { ?>

<input type="hidden" name="brn" value="<?php echo cp_h($form['brn']); ?>">
<input type="hidden" name="dob" value="<?php echo cp_h($form['dob']); ?>">
<input type="hidden" name="captchaAns" value="<?php echo cp_h((string)($st['captcha_ans'] ?? '')); ?>">

<section class="card"><div class="card-head"><h1><span class="num">১</span>নির্বাচিত জন্ম তথ্য</h1><p>নিচের তথ্যগুলোই সংশোধনের ভিত্তি। ভিন্ন তথ্য হলে নতুন করে সার্চ করুন।</p></div><div class="card-body">
<div class="record">
<h3><?php echo cp_h(trim((string)($row['personNameBn'] ?? '') . ' — ' . (string)($row['personNameEn'] ?? ''), ' —')); ?></h3>
<p>জন্ম নিবন্ধন: <?php echo cp_h($form['brn']); ?> · জন্ম তারিখ: <?php echo cp_h($form['dob']); ?></p>
<?php
$rowParts = [];
if ($rowGenderLabel !== '') {
    $rowParts[] = 'লিঙ্গ: ' . $rowGenderLabel;
}
if ((string)($row['fatherNameBn'] ?? '') !== '') {
    $rowParts[] = 'পিতা: ' . (string)$row['fatherNameBn'];
}
if ((string)($row['motherNameBn'] ?? '') !== '') {
    $rowParts[] = 'মাতা: ' . (string)$row['motherNameBn'];
}
if ($rowParts) {
    echo '<p>' . cp_h(implode(' · ', $rowParts)) . '</p>';
}
?>
<?php if ((string)($row['registrationOfficeNameBn'] ?? '') !== '') { ?><p>নিবন্ধন অফিস: <?php echo cp_h((string)$row['registrationOfficeNameBn']); ?></p><?php } ?>
<?php if ((string)($row['phone'] ?? '') !== '') { ?><p>নিবন্ধিত মোবাইল: <?php echo cp_h((string)$row['phone']); ?></p><?php } ?>
</div>
<div class="actions" style="margin-top:12px"><a class="btn btn-ghost" href="<?php echo cp_h($cpSelf); ?>?restart=1" data-cp-restart>ভিন্ন জন্ম তথ্য সার্চ</a></div>
</div></section>


<?php } else { ?>

<section class="card"><div class="card-head"><h1><span class="num">১</span>জন্ম তথ্য সার্চ</h1><p>জন্ম নিবন্ধন সনদ অনুযায়ী নম্বর ও জন্ম তারিখ দিয়ে সার্চ করুন।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="brn" inputmode="numeric" maxlength="17" value="<?php echo $v('brn'); ?>" placeholder="১৭ ডিজিট"></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="dob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('dob'); ?>" placeholder="DD/MM/YYYY"></label>
<label class="field full"><span>ক্যাপচা কোড <b>*</b></span><input name="captchaAns" autocomplete="off" placeholder="ছবিতে দেখা কোড"></label>
<?php if (!empty($st['captcha'])) { ?>
<div class="captcha-box full"><img id="cpCaptchaImg" src="data:image/png;base64,<?php echo cp_h($st['captcha']); ?>" alt="BDRIS captcha"><small>ছবিতে দেখা কোডটি লিখুন।</small></div>
<?php } else { ?>
<div class="alert full">ক্যাপচা লোড হয়নি; পেজ রিফ্রেশ করে আবার চেষ্টা করুন।</div>
<?php } ?>
</div>
<div class="actions" style="margin-top:16px"><button type="submit" name="cp_action" value="search" class="btn btn-main">জন্ম তথ্য সার্চ করুন</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a></div>
</div></section>

<?php } ?>
<?php if (!$hasSearch) { ?>
<div class="alert info">প্রথমে জন্ম তথ্য সার্চ করুন। সার্চের পর বর্তমান তথ্য ও সংশোধনের ঘরগুলো দেখানো হবে।</div>
<?php } ?>
<section class="card"><div class="card-head"><h1><span class="num">২</span>সংশোধনের তথ্য</h1><p>বর্তমান তথ্য দেখে শুধু যেটুকু সংশোধন করতে চান সেই ঘরটি পূরণ করুন।</p><div class="save-state" id="cpSaveState">স্বয়ংক্রিয় সংরক্ষণ চালু</div></div><div class="card-body">
<div class="corr-table-wrap">
<table class="corr-table">
<thead><tr><th>সংশোধনের ধরন</th><th>বর্তমান তথ্য</th><th>সংশোধিত তথ্য</th></tr></thead>
<tbody>
<?php foreach ($cpFieldMap as $field => $meta) {
    $current = cp_current_info($row, $form, (string)$meta['id']);
    $type = (string)($meta['type'] ?? 'text');
    $max  = isset($meta['maxlength']) ? ' maxlength="' . (int)$meta['maxlength'] . '"' : '';
    $ph   = (string)($meta['placeholder'] ?? '');
?>
<tr>
<th><span><?php echo cp_h($meta['label']); ?></span><?php if ($current === '') { ?><small>বর্তমান তথ্য পাওয়া যায়নি</small><?php } ?></th>
<td class="cur"><?php echo $current !== '' ? cp_h($current) : '<span class="muted">—</span>'; ?></td>
<td><?php if ($type === 'gender') { ?>
<select name="<?php echo cp_h($field); ?>"><option value="">প্রযোজ্য নয়</option><?php foreach ($cpGenders as $code => $label) { echo '<option value="' . cp_h($code) . '"' . $isSel($code, (string)$form[$field]) . '>' . cp_h($label) . '</option>'; } ?></select>
<?php } else { ?>
<input name="<?php echo cp_h($field); ?>"<?php echo $type === 'date' ? ' class="date" inputmode="numeric" maxlength="10"' : ($type === 'number' ? ' inputmode="numeric"' : ''); ?><?php echo $max; ?> value="<?php echo $v($field); ?>" placeholder="<?php echo cp_h($ph); ?>">
<?php } ?><input type="hidden" name="reason_<?php echo cp_h($field); ?>" value="<?php echo $v('reason_' . $field); ?>"></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
<div class="addr-correction" id="cpAddressBox">
<small class="hint" style="display:block;margin-bottom:10px">কার্যালয়, ওয়ার্ড ও গ্রাম/এলাকা নির্বাচন করলে জন্মস্থান, স্থায়ী ও বর্তমান ঠিকানা একই তথ্য দিয়ে স্বয়ংক্রিয়ভাবে সংশোধন হবে। কার্যালয় শুধু সোনাতলার মধ্যে থেকে বাছা যাবে; বদলালে আপনার ডিফল্ট কার্যালয় হিসেবে সংরক্ষিত হবে। বালুয়া ছাড়া অন্য ইউনিয়নে গ্রাম ও ডাকঘরের নাম হাতে লিখতে হবে।</small>
<div class="grid2">
<label class="field full"><span>কার্যালয় (ইউনিয়ন/পৌরসভা)</span><select name="office" id="cpOfficeSelect"><?php foreach ($cpOffices as $cpOff) { echo '<option value="' . (int)$cpOff['id'] . '"' . ((int)$cpOff['id'] === $cpSelOfficeId ? ' selected' : '') . '>' . cp_h(cp_office_label($cpOff)) . '</option>'; } ?></select></label>
<label class="field"><span>ঠিকানার ওয়ার্ড</span><select name="birthPlaceWard" id="birthPlaceWard"><option value="">ওয়ার্ড নির্বাচন করুন</option><?php foreach ($cpSelOffice['wards'] as $ward) { $wardId = (string)$ward['id']; echo '<option value="' . cp_h($wardId) . '" data-no="' . (int)$ward['no'] . '"' . ((string)$form['birthPlaceWard'] === $wardId ? ' selected' : '') . '>ওয়ার্ড ' . cp_h(cp_num($ward['no'])) . '</option>'; } ?></select></label>
<label class="field" id="cpVillageRow"<?php echo $cpIsBaluaOffice ? '' : ' style="display:none"'; ?>><span>ঠিকানার গ্রাম/এলাকা</span><select name="birthPlaceVillage" id="birthPlaceVillage"><option value="">আগে ওয়ার্ড নির্বাচন করুন</option><?php $cpAddrWardNo = 0; foreach ($cpSelOffice['wards'] as $ward) { if ((string)$ward['id'] === (string)$form['birthPlaceWard']) { $cpAddrWardNo = (int)$ward['no']; break; } } foreach ($cpVoterAreas as $areaId => $area) { if (!$cpIsBaluaOffice) { break; } if ($cpAddrWardNo > 0 && (int)$area['ward'] !== $cpAddrWardNo) { continue; } echo '<option value="' . cp_h($areaId) . '"' . ((string)$form['birthPlaceVillage'] === (string)$areaId ? ' selected' : '') . '>' . cp_h($area['bn']) . '</option>'; } ?></select><small class="hint">ওয়ার্ড নির্বাচন করলে এলাকার তালিকা আসবে।</small></label>
<label class="field" id="cpAddrVillageBnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span>গ্রাম (বাংলা) <b>*</b></span><input name="addrVillageBn" id="addrVillageBn" value="<?php echo $v('addrVillageBn'); ?>" autocomplete="off"></label>
<label class="field" id="cpAddrVillageEnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span>গ্রাম (English) <b>*</b></span><input name="addrVillageEn" id="addrVillageEn" value="<?php echo $v('addrVillageEn'); ?>" autocomplete="off"></label>
<label class="field" id="cpAddrPostBnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span>ডাকঘর (বাংলা) <b>*</b></span><input name="addrPostBn" id="addrPostBn" value="<?php echo $v('addrPostBn'); ?>" autocomplete="off"></label>
<label class="field" id="cpAddrPostEnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span>ডাকঘর (English) <b>*</b></span><input name="addrPostEn" id="addrPostEn" value="<?php echo $v('addrPostEn'); ?>" autocomplete="off"></label>
<label class="field" id="cpAddrPostCodeRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span>পোস্ট কোড <b>*</b></span><input name="addrPostCode" id="addrPostCode" value="<?php echo $v('addrPostCode'); ?>" inputmode="numeric" maxlength="4" placeholder="5820"></label>
</div>
</div>
<label class="field" style="margin-top:14px"><span>অতিরিক্ত বিবরণ (ঐচ্ছিক)</span><textarea name="correctionDetails" rows="2" placeholder="প্রয়োজনে সংক্ষেপে লিখুন"><?php echo $v('correctionDetails'); ?></textarea></label>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৩</span>সংযুক্তি</h1><p>সংশোধনের সহায়ক দলিল (জন্ম সনদ, এনআইডি, পাসপোর্ট ইত্যাদি) সংযুক্ত করুন।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>সংযুক্তির ধরন</span><select name="attachmentType"><?php foreach ($cpAttachmentTypes as $typeId => $typeName) { echo '<option value="' . cp_h($typeId) . '"' . $isSel((string)$typeId, (string)$form['attachmentType']) . '>' . cp_h($typeName) . '</option>'; } ?></select></label>
<div class="field"><span>সংযুক্তি ফাইল (JPG, PNG, GIF বা PDF, সর্বোচ্চ ২MB)</span>
<div class="file-picker">
<input type="file" name="attachmentFile" id="cpAttachmentFile" accept=".jpg,.jpeg,.png,.gif,.pdf">
<label class="file-pick-btn" for="cpAttachmentFile">ফাইল নির্বাচন করুন</label>
<span class="file-pick-name" id="cpFileName">কোনো ফাইল নির্বাচিত হয়নি</span>
</div>
<small class="hint">ফাইল নির্বাচন করলেই স্বয়ংক্রিয়ভাবে আপলোড শুরু হবে।</small>
<div class="file-preview hidden" id="cpFilePreview">
<img id="cpFilePreviewImg" alt="সংযুক্তির প্রিভিউ">
<span class="file-preview-pdf hidden" id="cpFilePreviewPdf">PDF ফাইল</span>
</div>
</div>
</div>
<div class="upload-progress hidden" id="cpUploadProgress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
<div class="upload-progress-top"><span id="cpUploadText">আপলোড হচ্ছে…</span><span id="cpUploadPct">0%</span></div>
<div class="upload-bar"><i id="cpUploadBar"></i></div>
</div>
<div id="cpFileList" style="margin-top:10px"><?php echo cp_attachments_html($attachments); ?></div>
<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<div style="margin-top:12px"><button type="button" class="btn btn-ghost" id="cpRelayBtn"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/><path d="M10.5 6.5a1.8 1.8 0 1 0 3 0"/></svg>মোবাইল থেকে ছবি পাঠান</button></div>
<?php } ?>
<input type="hidden" name="declaration" value="on">
</div></section>

<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<div class="relay-modal hidden" id="cpRelayModal" role="dialog" aria-modal="true" aria-labelledby="cpRelayTitle">
<div class="relay-box wide">
<div class="relay-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/><path d="M10.5 6.5a1.8 1.8 0 1 0 3 0"/></svg></div>
<h3 id="cpRelayTitle">মোবাইল থেকে ছবি পাঠান</h3>
<div class="relay-qr" id="cpRelayQr"></div>
<div class="relay-linkrow hidden" id="cpRelayLinkRow">
<span class="relay-linktext" id="cpRelayLinkText"></span>
<button type="button" class="relay-copybtn" id="cpRelayCopyBtn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg><span>লিংক কপি করুন</span></button>
</div>
<div class="relay-slots" id="cpRelaySlots"></div>
<p class="relay-status" id="cpRelayStatus">তৈরি হচ্ছে…</p>
<p class="relay-count">মেয়াদ বাকি: <b id="cpRelayCount">১০:০০</b></p>
<div class="relay-actions">
<button type="button" class="btn btn-main hidden" id="cpRelayRetry">নতুন QR কোড নিন</button>
<button type="button" class="btn btn-ghost" id="cpRelayClose">বন্ধ করুন</button>
</div>
</div>
</div>
<style>
.relay-modal{position:fixed;inset:0;z-index:1200;background:rgba(9,25,54,.55);display:grid;place-items:center;padding:18px;overflow-y:auto}
.relay-modal.hidden{display:none}
.relay-box{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 30px 70px -30px rgba(10,66,48,.35);max-width:360px;width:100%;min-width:0;max-height:calc(100dvh - 36px);overflow-y:auto;padding:24px;text-align:center}
.relay-ico{width:48px;height:48px;border-radius:12px;background:#eaf3ee;color:var(--brand);display:grid;place-items:center;margin:0 auto 12px}
.relay-ico svg{width:24px;height:24px}
.relay-box h3{margin:0 0 4px;font-size:19px}
.relay-qr{display:grid;place-items:center;min-height:180px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px}
.relay-qr svg{width:210px;height:210px;max-width:70vw}
.relay-status{margin:12px 0 2px;font-weight:600}
.relay-status.relay-ok{color:var(--ok)}
.relay-count{margin:0;color:var(--muted);font-size:13.5px}
.relay-actions{display:flex;gap:10px;justify-content:center;margin-top:16px}
.relay-actions .btn{min-height:44px}
.relay-box.wide{max-width:430px}
.relay-linkrow{display:flex;gap:8px;align-items:stretch;margin-top:12px}
.relay-linkrow.hidden{display:none}
.relay-linktext{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:#f4f7f5;border:1px solid var(--line);border-radius:10px;padding:9px 11px;font-size:12.5px;color:var(--muted);display:flex;align-items:center;text-align:left}
.relay-copybtn{flex:0 0 auto;display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:8px 13px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--brand);font:inherit;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .18s,border-color .18s,color .18s}
.relay-copybtn svg{width:15px;height:15px;flex:0 0 auto}
.relay-copybtn:hover{background:#f5faf7}
.relay-copybtn:focus-visible{outline:3px solid rgba(15,94,67,.35);outline-offset:2px}
.relay-copybtn.copied{color:var(--ok);border-color:var(--ok)}
.relay-slots{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;margin-top:14px;text-align:left;min-width:0;max-height:min(248px,36dvh);overflow-y:auto}
.relay-slots:empty{display:none}
.relay-slot{display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:10px;padding:9px 12px;font-size:14px;background:#fff;min-width:0}
.relay-slot .nm{flex:1 1 auto;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.45}
.relay-slot .st{flex:0 0 auto;flex-shrink:0;display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:700;color:var(--muted)}
.relay-slot .st svg{width:15px;height:15px;flex:0 0 auto}
.relay-slot.is-received .st{color:#b45309}
.relay-slot.is-done{border-color:#bbf7d0;background:#f0fdf4}
.relay-slot.is-done .st{color:var(--ok)}
.relay-slot .msg{flex:1 1 100%;font-size:12px;color:var(--danger);line-height:1.45}
</style>
<?php } ?>

<section class="card" id="cpApplicantCard"><div class="card-head"><h1><span class="num">৪</span>আবেদনকারী</h1><p>যিনি আবেদন জমা দিচ্ছেন — তার নিজের তথ্য। একবার সেট করলে আপনার ডিফল্ট আবেদনকারী হিসেবে সংরক্ষিত হবে এবং সব আবেদনে (জন্ম, মৃত্যু, সংশোধন) স্বয়ংক্রিয়ভাবে বসবে।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>আবেদনকারীর নাম (English) <b>*</b></span><input name="applicantName" id="cpApplicantName" value="<?php echo cp_h($cpApplicantName); ?>" autocomplete="off"><small class="hint">জন্ম নিবন্ধন অনুযায়ী ইংরেজিতে লিখুন</small></label>
<label class="field"><span>আবেদনকারীর জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="applicantBrn" id="cpApplicantBrn" value="<?php echo cp_h($cpApplicantBrn); ?>" inputmode="numeric" maxlength="17"><small class="hint">১৭ ডিজিটের নম্বর</small></label>
<label class="field"><span>আবেদনকারীর জন্ম তারিখ <b>*</b></span><input name="applicantDob" id="cpApplicantDob" class="date" value="<?php echo cp_h($cpApplicantDob); ?>" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10"></label>
<label class="field"><span>আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)</span><input name="applicantNid" value="<?php echo $v('applicantNid'); ?>" inputmode="numeric" maxlength="17"></label>
</div>
<?php if ($cpEffApplicant === null && (string)$form['relation'] !== 'SELF') { ?>
<div class="notice" style="margin-top:12px">আপনার নিজের আবেদনকারীর তথ্য এখনো সেট করা হয়নি — উপরের ঘরগুলো পূরণ করুন, তথ্য বদলালেই ডিফল্ট হিসেবে সংরক্ষিত হবে। তথ্য সেট না থাকলে যাচাই/OTP পাঠানো যাবে না।</div>
<?php } ?>
</div></section>

<section class="card" id="cpOtpCard"><div class="card-head"><h1><span class="num">৫</span>মোবাইল যাচাই ও আবেদন জমা</h1></div><div class="card-body">
<div class="phone-row">
<label class="field"><span>মোবাইল নম্বর <b>*</b></span><input name="phone" inputmode="tel" maxlength="14" value="<?php echo $v('phone'); ?>" placeholder="01XXXXXXXXX"><small class="hint">সাধারণত ১১ ডিজিট; ড্যাশ/স্পেস ও শেষে + রাখা যাবে।</small></label>
<div class="phone-actions">
<button type="submit" name="cp_action" value="validate" class="btn btn-ghost">বিআরআইএস যাচাই</button>
<button type="submit" name="cp_action" value="send_otp" class="btn btn-main" id="cpSendOtpBtn"><?php echo $otpSent ? 'আবার OTP পাঠান' : 'OTP পাঠান'; ?></button>
<a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a>
</div>
</div>
<div class="notice" style="margin-top:12px">OTP পাঠানোর আগে তথ্য বিআরআইএস যাচাই করে নেওয়া হয়। OTP পাঠানোর পর কোডটি দিয়ে আবেদন জমা দিন।</div>
<div class="otp-box" id="cpOtpBox"<?php echo $otpSent ? '' : ' style="display:none"'; ?>>
<p style="margin:0 0 8px"><strong>OTP পাঠানো হয়েছে:</strong> <span id="cpOtpPhone"><?php echo cp_h(cp_mask_phone((string)($st['otp_phone'] ?? ''))); ?></span></p>
<p class="muted" style="margin:0 0 10px<?php echo !empty($st['otp_sent_at']) ? '' : ';display:none'; ?>" id="cpOtpTime">পাঠানোর সময়: <?php echo cp_h(!empty($st['otp_sent_at']) ? date('d/m/Y, h:i A', (int)$st['otp_sent_at']) : ''); ?></p>
<div class="grid2">
<label class="field full"><span>OTP কোড <b>*</b></span><input name="otp" inputmode="numeric" maxlength="8" value="<?php echo $v('otp'); ?>" placeholder="SMS-এ পাওয়া কোড"></label>
</div>
<div class="actions" style="margin-top:12px"><button type="submit" name="cp_action" value="submit" class="btn btn-main">OTP যাচাই ও আবেদন জমা দিন</button></div>
<p class="muted" style="margin:10px 0 0">একটি মোবাইল নম্বরে সর্বোচ্চ ৫ বার OTP পাঠানো যায়; বারবার চেষ্টা করবেন না।</p>
</div>
<div class="notice" id="cpOtpNotice" style="margin-top:0<?php echo $otpSent ? ';display:none' : ''; ?>">OTP এখনো পাঠানো হয়নি। উপরের <strong>OTP পাঠান</strong> বাটনে ক্লিক করলে তথ্য যাচাই করে মোবাইলে কোড পাঠানো হবে।</div>
</div></section>

</form>
<?php bt_house_ad('correction-form'); ?>
</div></main>
<div class="err-pop-overlay" id="cpErrPop" hidden>
    <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="cpErrPopMsg">
        <span class="err-pop-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.6" x2="12" y2="16.7"/></svg></span>
        <p class="err-pop-msg" id="cpErrPopMsg"></p>
        <button type="button" class="btn btn-main err-pop-btn" id="cpErrPopBtn">ঠিক আছে</button>
    </div>
</div>
<style>
.err-pop-overlay{position:fixed;inset:0;z-index:200;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(7,20,40,.52);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}
.err-pop-overlay[hidden]{display:none}
.err-pop{background:var(--bg-surface,#fff);border-radius:18px;box-shadow:var(--shadow-lg,0 18px 40px rgba(15,23,42,.25));max-width:340px;width:100%;padding:24px 20px 18px;text-align:center;animation:errPopIn .18s ease}
@keyframes errPopIn{from{opacity:0;transform:scale(.94) translateY(6px)}to{opacity:1;transform:none}}
.err-pop-icon{display:inline-flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:50%;background:var(--danger-bg,#FEF5F4);color:var(--danger,#B42318);margin-bottom:12px}
.err-pop-icon svg{width:26px;height:26px}
.err-pop-msg{margin:0 0 18px;font-size:15.5px;font-weight:600;line-height:1.55;color:var(--text-primary,#12233F)}
.err-pop-btn{width:100%}
</style>
<script>
(function () {
    var pageUrl = <?php echo json_encode($cpSelf, JSON_UNESCAPED_SLASHES); ?>;
    var cpAreas = <?php $cpAreaJson = []; foreach ($cpVoterAreas as $cpAreaId => $cpArea) { $cpAreaJson[] = ['id' => (string)$cpAreaId, 'bn' => (string)$cpArea['bn'], 'en' => (string)$cpArea['en'], 'ward' => (int)$cpArea['ward']]; } echo json_encode($cpAreaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var cpOffices = <?php $cpOfficeJson = []; foreach ($cpOffices as $cpOff) { $cpOfficeJson[] = ['id' => (int)$cpOff['id'], 'bn' => (string)$cpOff['bn'], 'wards' => array_map(static fn($w) => ['id' => (int)$w['id'], 'no' => (int)$w['no']], $cpOff['wards'])]; } echo json_encode($cpOfficeJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var applicantDirty = false;
    var applicantSavePromise = null;
    var form = null;
    var alertBox = null;
    var saveState = null;
    var hasSearch = false;
    var endpoint = '';
    var busy = false;
    var saveTimer = null;
    var saveSeq = 0;
    var attachmentFile = null;
    var fileNameText = null;
    var uploadBox = null;
    var uploadText = null;
    var uploadPct = null;
    var uploadBar = null;
    var uploadHideTimer = null;
    var previewWrap = null;
    var previewImg = null;
    var previewPdf = null;
    var previewUrl = null;

    // Error popup, same mechanism as the login page: the error floats
    // over the page — the page itself never scrolls or moves. The
    // markup lives outside #cpApp so refreshApp swaps keep it.
    var errPop = document.getElementById('cpErrPop');
    var errPopMsg = document.getElementById('cpErrPopMsg');
    var errPopBtn = document.getElementById('cpErrPopBtn');
    function showErrPop(msg) {
        if (!msg) return;
        if (!errPop || !errPopMsg) { window.alert(msg); return; }
        errPopMsg.textContent = msg;
        errPop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (errPopBtn) errPopBtn.focus();
    }
    function closeErrPop() {
        if (!errPop) return;
        errPop.hidden = true;
        document.body.style.overflow = '';
    }
    if (errPopBtn) errPopBtn.addEventListener('click', closeErrPop);
    if (errPop) errPop.addEventListener('click', function (ev) { if (ev.target === errPop) closeErrPop(); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && errPop && !errPop.hidden) closeErrPop(); });

    function setAlert(type, msg, scroll) {
        if (!alertBox) return;
        if (type === 'error') {
            // Form-level errors go to the popup, never the top banner.
            alertBox.textContent = '';
            if (msg) showErrPop(msg);
            return;
        }
        alertBox.textContent = '';
        if (!msg) return;
        var d = document.createElement('div');
        d.className = 'alert' + (type === 'success' ? ' ok' : (type === 'info' ? ' info' : ''));
        d.textContent = msg;
        alertBox.appendChild(d);
    }

    function setSave(cls, msg) {
        if (!saveState) return;
        saveState.className = 'save-state' + (cls ? ' ' + cls : '');
        saveState.textContent = msg;
    }

    function applyAttachments(html) {
        var box = document.getElementById('cpFileList');
        if (box && typeof html === 'string') box.innerHTML = html;
    }

    function applyCaptcha(j) {
        if (j && j.captcha) {
            var img = document.getElementById('cpCaptchaImg');
            if (img) img.src = 'data:image/png;base64,' + j.captcha;
        }
        if (j && j.clear_captcha) {
            var input = form && form.querySelector('input[name="captchaAns"]');
            if (input) { input.value = ''; try { input.focus({ preventScroll: true }); } catch (e) {} }
        }
    }

    function applyOtp(j) {
        if (!j || !j.otp_sent) return;
        var box = document.getElementById('cpOtpBox');
        var notice = document.getElementById('cpOtpNotice');
        var phone = document.getElementById('cpOtpPhone');
        var time = document.getElementById('cpOtpTime');
        if (box) box.style.display = '';
        if (notice) notice.style.display = 'none';
        var sendBtn = document.getElementById('cpSendOtpBtn');
        if (sendBtn) sendBtn.textContent = 'আবার OTP পাঠান';
        if (phone) phone.textContent = j.otp_phone || '';
        if (time) {
            if (j.otp_time) { time.textContent = 'পাঠানোর সময়: ' + j.otp_time; time.style.display = ''; }
            else { time.style.display = 'none'; }
        }
        var otp = form && form.querySelector('input[name="otp"]');
        if (otp) setTimeout(function () { try { otp.focus({ preventScroll: true }); } catch (e) {} }, 250);
    }

    function setUploadProgress(pct, msg, state) {
        if (!uploadBox || !uploadBar || !uploadPct || !uploadText) return;
        if (uploadHideTimer) { clearTimeout(uploadHideTimer); uploadHideTimer = null; }
        var p = Math.max(0, Math.min(100, Math.round(Number(pct) || 0)));
        uploadBox.classList.remove('hidden');
        uploadBox.classList.toggle('error', state === 'error');
        uploadBar.style.width = p + '%';
        uploadPct.textContent = p + '%';
        uploadText.textContent = msg || 'আপলোড হচ্ছে…';
        uploadBox.setAttribute('aria-valuenow', String(p));
    }

    function resetUploadProgress() {
        if (uploadHideTimer) { clearTimeout(uploadHideTimer); uploadHideTimer = null; }
        if (!uploadBox || !uploadBar || !uploadPct) return;
        uploadBox.classList.add('hidden');
        uploadBox.classList.remove('error');
        uploadBar.style.width = '0%';
        uploadPct.textContent = '0%';
        uploadBox.setAttribute('aria-valuenow', '0');
    }

    function clearPreview() {
        if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
        if (previewImg) { previewImg.removeAttribute('src'); previewImg.classList.add('hidden'); }
        if (previewPdf) previewPdf.classList.add('hidden');
        if (previewWrap) previewWrap.classList.add('hidden');
    }

    function showPreview(file) {
        clearPreview();
        if (!file) return;
        if (previewWrap) previewWrap.classList.remove('hidden');
        if (file.type && file.type.indexOf('image/') === 0) {
            previewUrl = URL.createObjectURL(file);
            if (previewImg) { previewImg.src = previewUrl; previewImg.classList.remove('hidden'); }
        } else if (previewPdf) {
            previewPdf.classList.remove('hidden');
        }
    }

    function syncFileName() {
        if (!fileNameText) return null;
        var f = attachmentFile && attachmentFile.files ? attachmentFile.files[0] : null;
        if (!f) {
            fileNameText.textContent = 'কোনো ফাইল নির্বাচিত হয়নি';
            return null;
        }
        var ext = (f.name.split('.').pop() || '').toUpperCase();
        var kb = Math.max(1, Math.round(f.size / 1024));
        fileNameText.textContent = f.name + ' · ' + (ext || 'ফাইল') + ' · ' + kb + ' KB';
        return f;
    }

    var SESSION_EXPIRED_MSG = 'সেশন শেষ হয়ে গেছে — আবার লগইন করুন';
    function sessExpired(r) {
        try { return !!(r && (r.redirected || /login/i.test(String(r.url || '')))); } catch (e) { return false; }
    }

    async function post(action, fd) {
        fd.set('cp_action', action);
        var r = await fetch(endpoint, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        var j = null;
        try { j = await r.json(); } catch (e) { throw new Error(sessExpired(r) ? SESSION_EXPIRED_MSG : 'সার্ভার থেকে সঠিক উত্তর আসেনি'); }
        if (!r.ok || !j || !j.ok) {
            throw new Error((j && j.message) || 'অনুরোধ ব্যর্থ হয়েছে');
        }
        return j;
    }

    function uploadPost(action, fd) {
        fd.set('cp_action', action);
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', endpoint, true);
            xhr.withCredentials = true;
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.upload.addEventListener('progress', function (ev) {
                if (!ev.lengthComputable || !ev.total) return;
                var pct = Math.max(1, Math.min(99, Math.round((ev.loaded / ev.total) * 100)));
                var loaded = Math.max(1, Math.round(ev.loaded / 1024));
                var total = Math.max(1, Math.round(ev.total / 1024));
                setUploadProgress(pct, 'আপলোড হচ্ছে… ' + loaded + '/' + total + ' KB');
            });
            xhr.upload.addEventListener('load', function () {
                setUploadProgress(100, 'ফাইল পাঠানো হয়েছে, প্রক্রিয়া হচ্ছে…');
            });
            xhr.addEventListener('load', function () {
                var j = null;
                try { j = JSON.parse(xhr.responseText || '{}'); } catch (e) { j = null; }
                if (!j && xhr.responseURL && /login/i.test(String(xhr.responseURL))) {
                    reject(new Error(SESSION_EXPIRED_MSG));
                    return;
                }
                if (xhr.status < 200 || xhr.status >= 300 || !j || !j.ok) {
                    reject(new Error((j && j.message) || 'আপলোড ব্যর্থ হয়েছে'));
                    return;
                }
                resolve(j);
            });
            xhr.addEventListener('error', function () { reject(new Error('সংযোগে সমস্যা হয়েছে')); });
            xhr.addEventListener('abort', function () { reject(new Error('আপলোড বাতিল হয়েছে')); });
            xhr.send(fd);
        });
    }

    function lock(on) {
        busy = on;
        if (!form) return;
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
            b.disabled = on;
            b.style.opacity = on ? '0.65' : '';
        });
    }

    async function refreshApp(url) {
        var target = url || pageUrl;
        var r = await fetch(target, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!r.ok) throw new Error('পৃষ্ঠা আপডেট করা যায়নি');
        var text = await r.text();
        var doc = new DOMParser().parseFromString(text, 'text/html');
        var next = doc.getElementById('cpApp');
        var current = document.getElementById('cpApp');
        if (!next || !current) throw new Error('পৃষ্ঠার মূল অংশ পাওয়া যায়নি');
        current.replaceWith(document.importNode(next, true));
        if (doc.title) document.title = doc.title;
        history.replaceState(null, '', target);
        init();
    }

    async function restartApp() {
        try {
            var r = await fetch(pageUrl + '?restart=1&ajax=1', {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var j = null;
            try { j = await r.json(); } catch (e) { j = null; }
            if (!j && sessExpired(r)) throw new Error(SESSION_EXPIRED_MSG);
            if (!r.ok || !j || !j.ok) throw new Error((j && j.message) || 'নতুন ফর্ম খোলা যায়নি');
            await refreshApp(pageUrl);
        } catch (e) {
            if (alertBox) setAlert('error', e.message || 'সংযোগে সমস্যা হয়েছে');
            else showErrPop(e.message || 'সংযোগে সমস্যা হয়েছে');
        }
    }

    function bindLinks() {
        document.querySelectorAll('[data-cp-restart]').forEach(function (a) {
            a.addEventListener('click', function (ev) {
                ev.preventDefault();
                restartApp();
            });
        });
    }

    function isBaluaOfficeSelected() {
        var sel = document.getElementById('cpOfficeSelect');
        return !sel || Number(sel.value) === 1356;
    }

    function applyAddressMode() {
        var balua = isBaluaOfficeSelected();
        var villageRow = document.getElementById('cpVillageRow');
        if (villageRow) villageRow.style.display = balua ? '' : 'none';
        ['cpAddrVillageBnRow', 'cpAddrVillageEnRow', 'cpAddrPostBnRow', 'cpAddrPostEnRow', 'cpAddrPostCodeRow'].forEach(function (id) {
            var r = document.getElementById(id);
            if (r) r.style.display = balua ? 'none' : '';
        });
        ['addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn', 'addrPostCode'].forEach(function (id) {
            var e = document.getElementById(id);
            if (e) { e.disabled = balua; e.required = !balua; }
        });
        var village = document.getElementById('birthPlaceVillage');
        if (village) village.disabled = !balua;
    }

    function rebuildWards(keep) {
        var sel = document.getElementById('cpOfficeSelect');
        var ward = document.getElementById('birthPlaceWard');
        if (!sel || !ward) return;
        var current = keep ? ward.value : '';
        var office = null;
        cpOffices.forEach(function (o) { if (Number(o.id) === Number(sel.value)) office = o; });
        ward.innerHTML = '';
        var first = document.createElement('option');
        first.value = '';
        first.textContent = 'ওয়ার্ড নির্বাচন করুন';
        ward.appendChild(first);
        if (office) {
            office.wards.forEach(function (w) {
                var o = document.createElement('option');
                o.value = String(w.id);
                o.setAttribute('data-no', String(w.no));
                o.textContent = 'ওয়ার্ড ' + String(w.no).replace(/[0-9]/g, function (c) { return '০১২৩৪৫৬৭৮৯'[Number(c)]; });
                ward.appendChild(o);
            });
        }
        if (current) ward.value = current;
    }

    function bindOffice() {
        var sel = document.getElementById('cpOfficeSelect');
        if (!sel) return;
        sel.addEventListener('change', function () {
            rebuildWards(false);
            var village = document.getElementById('birthPlaceVillage');
            if (village) village.value = '';
            applyAddressMode();
            var fd = new FormData();
            fd.set('office', sel.value);
            post('set_default_office', fd).then(function () {
                setSave('saved', 'ডিফল্ট কার্যালয় সংরক্ষিত');
            }).catch(function (e) {
                setAlert('error', e.message || 'কার্যালয় সংরক্ষণ ব্যর্থ');
            });
            scheduleSave();
        });
        applyAddressMode();
    }

    function saveApplicantDefault() {
        if (!applicantDirty) return applicantSavePromise || Promise.resolve();
        applicantDirty = false;
        var fd = new FormData();
        var n = document.getElementById('cpApplicantName');
        var b = document.getElementById('cpApplicantBrn');
        var d = document.getElementById('cpApplicantDob');
        fd.set('applicantName', n ? n.value : '');
        fd.set('applicantBrn', b ? b.value : '');
        fd.set('applicantDob', d ? d.value : '');
        var p = post('set_default_applicant', fd).then(function () {
            setSave('saved', 'ডিফল্ট আবেদনকারী সংরক্ষিত');
        }).catch(function (e) {
            applicantDirty = true;
            throw e;
        });
        applicantSavePromise = p;
        p.then(function () { if (applicantSavePromise === p) applicantSavePromise = null; }, function () { if (applicantSavePromise === p) applicantSavePromise = null; });
        return p;
    }

    function bindApplicant() {
        ['cpApplicantName', 'cpApplicantBrn', 'cpApplicantDob'].forEach(function (id) {
            var e = document.getElementById(id);
            if (!e) return;
            e.addEventListener('change', function () {
                applicantDirty = true;
                saveApplicantDefault().catch(function (err) {
                    setAlert('error', err.message || 'আবেদনকারী সংরক্ষণ ব্যর্থ');
                });
            });
            e.addEventListener('input', function () { applicantDirty = true; });
        });
    }

    function bindAddress() {
        var ward = document.getElementById('birthPlaceWard');
        var village = document.getElementById('birthPlaceVillage');
        if (!ward || !village) return;
        function fill(keep) {
            if (!isBaluaOfficeSelected()) return;
            var current = keep ? village.value : '';
            var opt = ward.options[ward.selectedIndex];
            var wardNo = opt ? (parseInt(opt.getAttribute('data-no'), 10) || 0) : 0;
            village.innerHTML = '';
            var first = document.createElement('option');
            first.value = '';
            first.textContent = wardNo ? 'এলাকা নির্বাচন করুন' : 'আগে ওয়ার্ড নির্বাচন করুন';
            village.appendChild(first);
            village.disabled = !wardNo;
            if (!wardNo) return;
            cpAreas.forEach(function (a) {
                if (Number(a.ward) !== wardNo) return;
                var o = document.createElement('option');
                o.value = String(a.id);
                o.textContent = a.bn;
                village.appendChild(o);
            });
            if (current) village.value = current;
        }
        ward.addEventListener('change', function () { fill(false); scheduleSave(); });
        village.addEventListener('change', scheduleSave);
        fill(true);
    }

    async function doUpload() {
        if (!form || !attachmentFile || !attachmentFile.files || !attachmentFile.files[0]) return;
        if (!hasSearch) {
            setAlert('error', 'প্রথমে জন্ম তথ্য সার্চ করুন');
            attachmentFile.value = '';
            clearPreview();
            syncFileName();
            return;
        }
        if (busy) return;
        setAlert('', '');
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        lock(true);
        setUploadProgress(0, 'আপলোড হচ্ছে…');
        try {
            var fd = new FormData(form);
            var j = await uploadPost('upload', fd);
            setUploadProgress(100, 'আপলোড সম্পন্ন');
            uploadHideTimer = setTimeout(resetUploadProgress, 1400);
            setAlert('success', j.message || 'সংযুক্তি আপলোড হয়েছে', false);
            setSave('saved', 'সংরক্ষিত');
            applyAttachments(j.attachments_html);
        } catch (e) {
            setUploadProgress(0, e.message || 'আপলোড ব্যর্থ হয়েছে', 'error');
            setAlert('error', e.message || 'আপলোড ব্যর্থ হয়েছে', false);
            setSave('error', 'সংরক্ষণ ব্যর্থ');
            attachmentFile.value = '';
            clearPreview();
            syncFileName();
        } finally {
            lock(false);
        }
    }

    async function onSubmit(ev) {
        ev.preventDefault();
        if (busy || !form) return;
        var action = ev.submitter && ev.submitter.name === 'cp_action' ? ev.submitter.value : (hasSearch ? 'submit' : 'search');
        setAlert('', '');
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        lock(true);
        try {
            if (action === 'validate' || action === 'send_otp' || action === 'submit') {
                await saveApplicantDefault();
            }
            var fd = new FormData(form);
            var j = await post(action, fd);
            setAlert('success', j.message || '');
            setSave('saved', 'সংরক্ষিত');
            applyAttachments(j.attachments_html);
            applyCaptcha(j);
            applyOtp(j);
            if (action.indexOf('remove_') === 0) {
                if (attachmentFile) attachmentFile.value = '';
                resetUploadProgress();
                clearPreview();
                syncFileName();
            }
            if (j.refresh && action === 'search') {
                await refreshApp(pageUrl);
                return;
            }
            if (j.done) {
                // Successful submit: straight to the application print
                // page — the one allowed page change in this form.
                window.location.href = j.url || (pageUrl + '?done=1');
                return;
            }
            if (j.redirect) {
                await refreshApp(j.redirect);
                return;
            }
            lock(false);
        } catch (e) {
            setAlert('error', e.message || 'সংযোগে সমস্যা হয়েছে');
            setSave('error', 'সংরক্ষণ ব্যর্থ');
            if (action === 'upload') setUploadProgress(0, e.message || 'আপলোড ব্যর্থ হয়েছে', 'error');
            if (action === 'search') applyCaptcha({ clear_captcha: true });
            lock(false);
        }
    }

    function saveDraft() {
        if (!saveState || busy || !form) return;
        var seq = ++saveSeq;
        var fd = new FormData(form);
        fd.delete('attachmentFile');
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
        if (!form) return;
        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(saveDraft, 900);
    }

    function init() {
        if (uploadHideTimer) { clearTimeout(uploadHideTimer); uploadHideTimer = null; }
        if (saveTimer) { clearTimeout(saveTimer); saveTimer = null; }
        clearPreview();
        form = document.getElementById('cpForm');
        alertBox = document.getElementById('cpAlert');
        var flashErr = document.querySelector('[data-cp-flash-error]');
        if (flashErr) {
            var flashMsg = flashErr.textContent.trim();
            flashErr.remove();
            if (flashMsg) showErrPop(flashMsg);
        }
        saveState = document.getElementById('cpSaveState');
        busy = false;
        saveSeq = 0;
        bindLinks();
        if (!form) return;
        hasSearch = <?php echo $hasSearch ? 'true' : 'false'; ?>;
        var cpAppEl = document.getElementById('cpApp');
        if (cpAppEl && cpAppEl.getAttribute('data-has-search') !== null) {
            hasSearch = cpAppEl.getAttribute('data-has-search') === '1';
        }
        endpoint = form.getAttribute('action') + '?ajax=1';
        attachmentFile = document.getElementById('cpAttachmentFile');
        fileNameText = document.getElementById('cpFileName');
        uploadBox = document.getElementById('cpUploadProgress');
        uploadText = document.getElementById('cpUploadText');
        uploadPct = document.getElementById('cpUploadPct');
        uploadBar = document.getElementById('cpUploadBar');
        previewWrap = document.getElementById('cpFilePreview');
        previewImg = document.getElementById('cpFilePreviewImg');
        previewPdf = document.getElementById('cpFilePreviewPdf');
        resetUploadProgress();
        if (attachmentFile) {
            attachmentFile.addEventListener('change', function () {
                resetUploadProgress();
                var file = syncFileName();
                showPreview(file);
                if (file) doUpload();
            });
        }
        form.addEventListener('submit', onSubmit);
        form.addEventListener('input', scheduleSave);
        form.addEventListener('change', scheduleSave);
        document.querySelectorAll('input.date').forEach(function (el) {
            el.addEventListener('blur', function () {
                var d = String(el.value || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\D/g, '');
                if (d.length === 8) {
                    el.value = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
                    scheduleSave();
                }
            });
        });
        bindAddress();
        bindOffice();
        bindApplicant();
    }

    init();

    window.addEventListener('beforeunload', function () {
        if (!form || !saveTimer) return;
        var fd = new FormData(form);
        fd.delete('attachmentFile');
        fd.delete('otp');
        fd.set('cp_action', 'autosave');
        try { navigator.sendBeacon(endpoint, fd); } catch (e) {}
    });
})();

</script>
<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<script>
(function(){
var relayBtn=document.getElementById('cpRelayBtn');
var modal=document.getElementById('cpRelayModal');
if(!relayBtn||!modal)return;
var qrBox=document.getElementById('cpRelayQr'),slotsBox=document.getElementById('cpRelaySlots'),
    statusEl=document.getElementById('cpRelayStatus'),countEl=document.getElementById('cpRelayCount'),
    retryBtn=document.getElementById('cpRelayRetry'),closeBtn=document.getElementById('cpRelayClose'),
    linkRow=document.getElementById('cpRelayLinkRow'),linkText=document.getElementById('cpRelayLinkText'),
    copyBtn=document.getElementById('cpRelayCopyBtn'),fileList=document.getElementById('cpFileList');
var ICO_CHECK_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_CLOCK_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
var ICO_UP_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>';
var timer=null,countTimer=null,token=null,deadline=0,busy=false,url='';
function bn(s){return String(s).replace(/\d/g,function(d){return '০১২৩৪৫৬৭৮৯'.charAt(Number(d))})}
function fmtLeft(ms){if(ms<0)ms=0;var s=Math.ceil(ms/1000);var m=Math.floor(s/60);var r=s%60;return bn(m)+':'+bn((r<10?'0':'')+r)}
function stopTimers(){if(timer){clearInterval(timer);timer=null}if(countTimer){clearInterval(countTimer);countTimer=null}}
function closeModal(){stopTimers();modal.classList.add('hidden');token=null;url=''}
function tickCount(){countEl.textContent=fmtLeft(deadline-Date.now());if(Date.now()>deadline){stopTimers();statusEl.textContent='মেয়াদ শেষ';retryBtn.classList.remove('hidden')}}
if(copyBtn){copyBtn.addEventListener('click',async function(){
  if(!url)return;
  var ok=false;
  try{await navigator.clipboard.writeText(url);ok=true}catch(e){
    try{var ta=document.createElement('textarea');ta.value=url;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();ok=document.execCommand('copy');ta.remove()}catch(e2){}
  }
  if(ok){var orig=copyBtn.innerHTML;copyBtn.innerHTML=ICO_CHECK_SM+'<span>কপি হয়েছে</span>';copyBtn.classList.add('copied');setTimeout(function(){copyBtn.innerHTML=orig;copyBtn.classList.remove('copied')},2500)}
})}
function slotStateHtml(st){
  if(st==='consumed')return {cls:'is-done',html:ICO_CHECK_SM+'<span>যুক্ত হয়েছে</span>'};
  if(st==='received')return {cls:'is-received',html:ICO_UP_SM+'<span>এসেছে</span>'};
  if(st==='expired')return {cls:'',html:'<span>মেয়াদ শেষ</span>'};
  return {cls:'',html:ICO_CLOCK_SM+'<span>অপেক্ষমাণ</span>'};
}
function renderSlots(slots){
  (slots||[]).forEach(function(s){
    var row=slotsBox.querySelector('[data-id="'+s.id+'"]');
    if(!row){
      row=document.createElement('div');row.className='relay-slot';row.setAttribute('data-id',String(s.id));
      var nm=document.createElement('span');nm.className='nm';nm.textContent=s.name||('সংযুক্তি #'+s.type);
      var st=document.createElement('span');st.className='st';
      row.appendChild(nm);row.appendChild(st);slotsBox.appendChild(row);
    }
    var info=slotStateHtml(s.status);
    row.classList.remove('is-done','is-received');
    if(info.cls)row.classList.add(info.cls);
    row.querySelector('.st').innerHTML=info.html;
    var old=row.querySelector('.msg');if(old)old.remove();
    if(s.message){var m=document.createElement('span');m.className='msg';m.textContent=s.message;row.appendChild(m)}
  });
}
async function poll(){
  if(!token||busy)return;busy=true;
  try{
    var form=document.getElementById('cpForm');
    var endpoint=(form?form.getAttribute('action'):'correction.php')+'?ajax=1';
    var fd=new FormData();
    fd.set('cp_action','relay_poll_session');
    fd.set('relay_token',token);
    var r=await fetch(endpoint,{method:'POST',body:fd,credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
    var j=null;try{j=await r.json()}catch(e){}
    if(!token||!j||!j.ok){busy=false;return}
    if(typeof j.attachments_html==='string'&&fileList)fileList.innerHTML=j.attachments_html;
    renderSlots(j.slots||[]);
    if(j.relay==='expired'){
      stopTimers();statusEl.textContent='মেয়াদ শেষ';retryBtn.classList.remove('hidden');
    }else{
      statusEl.textContent='এসেছে: '+bn(j.done||0)+'টি';
      if((j.done||0)>0)statusEl.classList.add('relay-ok');
    }
  }catch(e){/* transient poll errors are ignored; the next tick retries */}
  busy=false;
}
async function startRelay(){
  stopTimers();token=null;url='';
  modal.classList.remove('hidden');
  qrBox.innerHTML='';slotsBox.innerHTML='';statusEl.classList.remove('relay-ok');statusEl.textContent='তৈরি হচ্ছে…';
  retryBtn.classList.add('hidden');countEl.textContent='১০:০০';
  if(linkRow)linkRow.classList.add('hidden');
  try{
    var r=await fetch('relay.php?action=create_session',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({form_kind:'correction'})});
    var j=null;try{j=await r.json()}catch(e){}
    if(!j&&(r.redirected||/login/i.test(String(r.url||''))))throw new Error('সেশন শেষ হয়ে গেছে — আবার লগইন করুন');
    if(!r.ok||!j||!j.ok)throw new Error((j&&j.message)||'QR কোড তৈরি করা যায়নি');
    token=j.token;url=j.url||'';
    if(linkRow&&url){linkText.textContent=url;linkRow.classList.remove('hidden')}
    qrBox.innerHTML=j.qr_svg||'';
    deadline=Date.now()+((Number(j.ttl)||600)*1000);
    statusEl.textContent='এসেছে: ০টি';
    countTimer=setInterval(tickCount,500);tickCount();
    timer=setInterval(poll,2000);poll();
  }catch(e){
    statusEl.textContent=e.message;retryBtn.classList.remove('hidden');
  }
}
relayBtn.addEventListener('click',startRelay);
retryBtn.addEventListener('click',function(){retryBtn.classList.add('hidden');startRelay()});
closeBtn.addEventListener('click',closeModal);
modal.addEventListener('click',function(e){if(e.target===modal)closeModal()});
})();
</script>
<?php } ?>
<?php
cp_page_close();
