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
        return ['ok' => false, 'message' => 'সঠিক কার্যালয় নির্বাচন করুন', 'field_errors' => ['office' => 'সঠিক কার্যালয় নির্বাচন করুন']];
    }
    // No signed-in user: nothing to save, but the selection still
    // applies to this form session (guard.php normally requires a
    // granted user before this action is reachable anyway).
    cp_default_office_save($id);
    // An office change after an OTP was sent invalidates that OTP.
    $otpReset = false;
    if (!empty($st['otp_sent']) || !empty($st['verified'])) {
        $otpOffice = (int)($st['otp_office_id'] ?? 0);
        if ($otpOffice > 0 && $otpOffice !== $id) {
            $otpReset = cp_clear_otp($st);
            cp_state_save($sid, $st);
        }
    }
    return ['ok' => true, 'message' => 'ডিফল্ট কার্যালয় সংরক্ষিত হয়েছে', 'otp_reset' => $otpReset];
}

function cp_action_set_default_applicant(string $sid, array $st): array
{
    $patch = [];
    if (array_key_exists('applicantName', $_POST)) {
        $name = cp_post('applicantName');
        if ($name !== '' && !preg_match("/^[A-Za-z][A-Za-z0-9 .,'\\-()\\/&]*$/", $name)) {
            return ['ok' => false, 'message' => 'আবেদনকারীর নাম ইংরেজিতে সঠিকভাবে লিখুন', 'field_errors' => ['applicantName' => 'আবেদনকারীর নাম ইংরেজিতে সঠিকভাবে লিখুন']];
        }
        $patch['name_en'] = $name;
    }
    if (array_key_exists('applicantBrn', $_POST)) {
        $brn = preg_replace('/\D+/', '', cp_digits(cp_post('applicantBrn'))) ?? '';
        if ($brn !== '' && strlen($brn) !== 17) {
            return ['ok' => false, 'message' => 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ঠিক ১৭ ডিজিটের হতে হবে', 'field_errors' => ['applicantBrn' => 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ঠিক ১৭ ডিজিটের হতে হবে']];
        }
        $patch['brn'] = $brn;
    }
    if (array_key_exists('applicantDob', $_POST)) {
        $dobRaw = cp_post('applicantDob');
        $dob = $dobRaw === '' ? '' : cp_date($dobRaw);
        if ($dobRaw !== '' && $dob === '') {
            return ['ok' => false, 'message' => 'আবেদনকারীর জন্ম তারিখ DD/MM/YYYY আকারে সঠিকভাবে দিন', 'field_errors' => ['applicantDob' => 'আবেদনকারীর জন্ম তারিখ DD/MM/YYYY আকারে সঠিকভাবে দিন']];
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
    $otpReset = false;
    // An applicant change after an OTP was sent/verified invalidates it.
    if ((!empty($st['otp_sent']) || !empty($st['verified'])) && !empty($st['otp_binding'])) {
        try {
            $probe = is_array($st['form'] ?? null) ? $st['form'] : [];
            $newBinding = hash('sha256', cp_applicant_hash($merged) . '|' . (int)($probe['office'] ?? cp_default_office_id()));
            $bound = (string)($st['verified_binding'] !== '' ? $st['verified_binding'] : $st['otp_binding']);
            // SELF applications bind to the searched person, not the
            // default applicant — leave those OTPs untouched.
            if ((string)($probe['relation'] ?? '') !== 'SELF' && $bound !== '' && $newBinding !== $bound) {
                $otpReset = cp_clear_otp($st);
                cp_state_save($sid, $st);
            }
        } catch (Throwable $e) {
            // Binding maintenance must never block the save itself.
        }
    }
    return ['ok' => true, 'message' => 'ডিফল্ট আবেদনকারী সংরক্ষিত হয়েছে', 'applicant' => $merged, 'otp_reset' => $otpReset];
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
        'correctedNationality' => ['id' => 'personNationality', 'label' => 'জাতীয়তা', 'type' => 'nationality'],
        'correctedNid' => ['id' => 'personNid', 'label' => 'জাতীয় পরিচয়পত্র নম্বর', 'type' => 'number', 'placeholder' => 'NID নম্বর', 'maxlength' => 17],
        'correctedPassport' => ['id' => 'passportNumber', 'label' => 'পাসপোর্ট নম্বর', 'type' => 'text', 'placeholder' => 'পাসপোর্ট নম্বর'],
        'correctedFatherNationality' => ['id' => 'fatherNationality', 'label' => 'পিতার জাতীয়তা', 'type' => 'nationality'],
        'correctedMotherNationality' => ['id' => 'motherNationality', 'label' => 'মাতার জাতীয়তা', 'type' => 'nationality'],
    ];
}

// Nationality is a dropdown on BDRIS itself and travels as a code:
// the birth form sends personNationality='1' for বাংলাদেশী
// (form.php). Only that code is evidenced in this repo, so the
// correction dropdown offers বাংলাদেশী (1) only; legacy free-text
// values from old drafts are mapped to the code, and any other
// legacy value is preserved as-is rather than silently dropped.
function cp_nationality_options(): array
{
    return ['1' => 'বাংলাদেশী'];
}

function cp_nationality_code(string $v): string
{
    $v = trim($v);
    $low = mb_strtolower($v);
    if (in_array($low, ['1', 'বাংলাদেশী', 'বাংলাদেশি', 'বাংলাদেশ', 'bangladeshi', 'bangladesh'], true)) {
        return '1';
    }
    return $v;
}

function cp_nationality_label(string $v): string
{
    $code = cp_nationality_code($v);
    return cp_nationality_options()[$code] ?? trim($v);
}

// Guarded fields (owner-verified 2026-12-13): BDRIS validate
// accepts an unchanged gender/nationality, but the final submit
// then fails. When the current record value is unknown (search
// row carries none), a filled value is therefore NOT sent as a
// correction unless the user explicitly ticks 'এটা সত্যিই
// সংশোধন' for that field. Known current values keep the old
// rule: equal = excluded automatically, different = sent.
function cp_guarded_correction_fields(): array
{
    return ['correctedGender', 'correctedNationality', 'correctedFatherNationality', 'correctedMotherNationality'];
}

function cp_confirm_key(string $field): string
{
    return 'confirm_' . $field;
}

function cp_field_confirmed(array $f, string $field): bool
{
    $v = $f[cp_confirm_key($field)] ?? '';
    return $v === true || $v === 1 || $v === '1' || $v === 'on';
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
    if (in_array($id, ['personNationality', 'fatherNationality', 'motherNationality'], true) && $value !== '') {
        return cp_nationality_label($value);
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
        'draft_saved_at' => 0,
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
    $st['draft_saved_at'] = (int)($st['draft_saved_at'] ?? 0);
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

/** Clear every OTP/verification marker (phone/applicant/office/record change). */
function cp_clear_otp(array &$st): bool
{
    $had = !empty($st['otp_sent']) || !empty($st['verified']) || (string)($st['otp_binding'] ?? '') !== '';
    $st['otp_sent'] = false;
    $st['otp_phone'] = '';
    $st['otp_email'] = '';
    $st['otp_sent_at'] = 0;
    $st['otp_binding'] = '';
    $st['otp_office_id'] = 0;
    $st['verified_binding'] = '';
    $st['verified'] = false;
    return $had;
}

/**
 * A successful (re-)search starts a clean correction for that record:
 * corrected values, address choice, attachments, phone and OTP from a
 * previous record must never carry over. The applicant/office defaults
 * (and relation/contact details belonging to the applicant) survive.
 */
function cp_reset_for_new_search(array &$st, array $f): void
{
    global $cpDefaults;
    $form = $cpDefaults;
    foreach (array_keys(cp_correction_fields()) as $reasonField) {
        $form['reason_' . $reasonField] = CP_REASON;
    }
    $form['brn'] = (string)$f['brn'];
    $form['dob'] = (string)$f['dob'];
    $form['office'] = (int)($f['office'] ?? cp_default_office_id());
    $form['relation'] = (string)($f['relation'] ?? 'OTHERS');
    // SELF derives the applicant from the searched record at render/
    // collect time — never carry the previous record's identity over.
    $isSelf = (string)$form['relation'] === 'SELF';
    $form['applicantName'] = $isSelf ? '' : (string)($f['applicantName'] ?? '');
    $form['applicantBrn'] = $isSelf ? '' : (string)($f['applicantBrn'] ?? '');
    $form['applicantDob'] = $isSelf ? '' : (string)($f['applicantDob'] ?? '');
    $form['applicantNid'] = (string)($f['applicantNid'] ?? '');
    $form['email'] = (string)($f['email'] ?? '');
    $form['attachmentType'] = (string)($f['attachmentType'] ?? '44');
    $st['form'] = cp_form_state(array_merge($f, $form));
    $st['attachments'] = [];
    cp_clear_otp($st);
    $st['result'] = null;
    $st['completed'] = false;
    $st['draft_saved_at'] = time();
}

/**
 * Map validation messages to the field they belong to, so Ajax
 * responses can mark the exact input (field_errors) instead of only
 * showing a popup. Applicant fields are matched before the searched
 * record's own BRN/DOB, so an applicant error never lands on the
 * (hidden) search inputs.
 */
function cp_field_error_map(array $messages): array
{
    $rules = [
        ['/আবেদনকারীর জন্ম নিবন্ধন/u', 'applicantBrn'],
        ['/আবেদনকারীর নাম/u', 'applicantName'],
        ['/আবেদনকারীর জন্ম তারিখ/u', 'applicantDob'],
        ['/আবেদনকারীর জাতীয়/u', 'applicantNid'],
        ['/সংশোধিত জন্ম তারিখ/u', 'correctedDob'],
        ['/সংশোধিত লিঙ্গ/u', 'correctedGender'],
        ['/কততম সন্তান/u', 'correctedThChild'],
        ['/জাতীয় পরিচয়পত্র নম্বর সঠিকভাবে/u', 'correctedNid'],
        ['/সম্পর্ক নির্বাচন/u', 'relation'],
        ['/কার্যালয় শুধু|সঠিক কার্যালয়/u', 'office'],
        ['/ওয়ার্ড ও গ্রাম/u', 'birthPlaceVillage'],
        ['/ঠিকানার ওয়ার্ড/u', 'birthPlaceWard'],
        ['/গ্রাম\/এলাকা/u', 'birthPlaceVillage'],
        ['/পোস্ট কোড/u', 'addrPostCode'],
        ['/মোবাইল নম্বর|মোবাইল নম্বর পরিবর্তন/u', 'phone'],
        ['/ইমেইল/u', 'email'],
        ['/OTP কোড|আগে OTP|আবার OTP/u', 'otp'],
        ['/ক্যাপচা/u', 'captchaAns'],
        ['/সংযুক্তি/u', 'attachmentType'],
        ['/ঘোষণা/u', 'declaration'],
        ['/অন্তত একটি সংশোধিত|কোনো পরিবর্তন পাওয়া যায়নি/u', 'correctedNameBn'],
        ['/জন্ম তারিখ/u', 'dob'],
        ['/জন্ম নিবন্ধন নম্বর|সার্চ করা জন্ম তথ্য|আগে জন্ম তথ্য সার্চ/u', 'brn'],
    ];
    $out = [];
    foreach ($messages as $msg) {
        $msg = trim((string)$msg);
        if ($msg === '') {
            continue;
        }
        foreach ($rules as [$pattern, $field]) {
            if (preg_match($pattern, $msg)) {
                if (!isset($out[$field])) {
                    $out[$field] = $msg;
                }
                break;
            }
        }
    }
    return $out;
}

/** Structured field errors for the current form (see cp_form_errors). */
function cp_form_field_errors(array $f, array $st, bool $requireOtp = false): array
{
    $messages = cp_form_errors($f, $st, $requireOtp);
    $out = cp_field_error_map($messages);
    foreach ($messages as $msg) {
        if (str_contains($msg, 'নিজের আবেদনকারীর তথ্য সেট')) {
            // Applicant not set yet: point at the first missing piece,
            // BRN first (it is the identity key).
            if (strlen((string)($f['applicantBrn'] ?? '')) !== 17) {
                $out['applicantBrn'] = $msg;
            } elseif (trim((string)($f['applicantName'] ?? '')) === '') {
                $out['applicantName'] = $msg;
            } else {
                $out['applicantDob'] = $msg;
            }
        }
        if (str_contains($msg, 'গ্রাম ও ডাকঘরের নাম')) {
            foreach (['addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn'] as $k) {
                if (trim((string)($f[$k] ?? '')) === '') {
                    $out[$k] = $msg;
                }
            }
        }
    }
    return $out;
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

/**
 * BDRIS closed hours: BDRIS actions stop with the Bangla closed
 * message before any request; photos uploaded while closed are
 * stored locally as pending attachments and pushed to BDRIS by
 * cp_flush_pending_attachments() once service reopens.
 */
function cp_closed_guard(): void
{
    if (bdris_closed_now()) {
        throw new RuntimeException(bdris_closed_message());
    }
}

function cp_pending_dir(string $sid): string
{
    $d = cp_dir('pending') . $sid . '/';
    if (!is_dir($d)) {
        @mkdir($d, 0700, true);
    }
    return $d;
}

function cp_store_pending_attachment(string $sid, array $file, string $type, string $mime, string $ext): array
{
    global $cpAttachmentTypes;
    $st = cp_state_load($sid);
    $key = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!@copy((string)$file['tmp_name'], cp_pending_dir($sid) . $key)) {
        throw new RuntimeException('সংযুক্তি সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন');
    }
    @chmod(cp_pending_dir($sid) . $key, 0600);
    $st['attachments'][] = [
        'id' => '',
        'name' => (string)($cpAttachmentTypes[$type] ?? 'সংযুক্তি'),
        'typeId' => $type,
        'original' => (string)$file['name'],
        'added_at' => time(),
        'pending' => true,
        'local_file' => $key,
        'mime' => $mime,
    ];
    cp_state_save($sid, $st);
    return $st;
}

function cp_flush_pending_attachments(string $sid): void
{
    $st = cp_state_load($sid);
    $pending = [];
    $kept = [];
    foreach (($st['attachments'] ?? []) as $a) {
        if (!empty($a['pending'])) {
            $pending[] = $a;
        } else {
            $kept[] = $a;
        }
    }
    if ($pending === []) {
        return;
    }
    $st['attachments'] = $kept;
    cp_state_save($sid, $st);
    foreach ($pending as $i => $a) {
        $path = cp_pending_dir($sid) . (string)($a['local_file'] ?? '');
        try {
            if (!is_file($path)) {
                throw new RuntimeException('খসড়ার একটি ছবি পাওয়া যায়নি — আবার আপলোড করুন');
            }
            cp_upload_file($sid, [
                'name' => (string)($a['original'] ?? 'file'),
                'tmp_name' => $path,
                'size' => (int)@filesize($path),
                'error' => UPLOAD_ERR_OK,
            ], (string)($a['typeId'] ?? '44'));
        } catch (Throwable $e) {
            // Keep this and the remaining photos pending for retry.
            $st = cp_state_load($sid);
            for ($j = $i; $j < count($pending); $j++) {
                $st['attachments'][] = $pending[$j];
            }
            cp_state_save($sid, $st);
            throw $e;
        }
        @unlink($path);
    }
}

function cp_upload_file(string $sid, array $file, string $type): array
{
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
    if (bdris_closed_now()) {
        return cp_store_pending_attachment($sid, $file, $type, $mime, $allowed[$mime]);
    }
    $st = cp_bootstrap($sid);
    if (empty($st['search']['ubrn'])) {
        throw new RuntimeException('আগে জন্ম তথ্য সার্চ করুন');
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

/**
 * Muse correction diff rule (owner 2026-12-13): only corrected
 * fields that DIFFER from the current record land in the form —
 * same values never fill (autofill paste rule, data-current
 * comparison). Gender/nationality/thChild never come from Muse.
 * Returns [filteredFields, filledCount, sameCount].
 */
function cp_claude_diff_filter(array $fields, array $row, array $form): array
{
    $norm = static function (string $v): string {
        $v = strtr($v, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $v) ?? $v));
    };
    $candidates = [
        'correctedNameBn' => 'personNameBn', 'correctedNameEn' => 'personNameEn',
        'correctedDob' => 'personBirthDate', 'correctedFatherBn' => 'fatherNameBn',
        'correctedFatherEn' => 'fatherNameEn', 'correctedMotherBn' => 'motherNameBn',
        'correctedMotherEn' => 'motherNameEn', 'correctedNid' => 'personNid',
    ];
    $out = [];
    $filled = 0;
    $same = 0;
    foreach ($fields as $k => $v) {
        if (in_array($k, ['correctedGender', 'correctedNationality', 'correctedThChild',
            'correctedPassport', 'correctedFatherNationality', 'correctedMotherNationality',
            'claudeCorrection'], true)) {
            continue;
        }
        if (isset($candidates[$k])) {
            $val = trim((string)$v);
            if ($val === '') {
                continue;
            }
            $current = cp_current_info($row, $form, $candidates[$k]);
            $a = $k === 'correctedDob' || $k === 'correctedNid'
                ? preg_replace('/\D+/', '', strtr($val, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'])) ?? ''
                : $norm($val);
            $b = $k === 'correctedDob' || $k === 'correctedNid'
                ? preg_replace('/\D+/', '', strtr($current, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9'])) ?? ''
                : $norm($current);
            if ($a === $b) {
                $same++;
                continue;
            }
            $filled++;
            $out[$k] = $v;
            continue;
        }
        $out[$k] = $v;
    }
    return [$out, $filled, $same];
}

/**
 * "Muse থেকে খসড়ায়" confirm (correction): upload the draft's
 * pending issue files through cp_upload_file() under the
 * operator's BDRIS session, each with the type picked from the
 * correction type list (validated against correction-types.php,
 * never hardcoded). A failed file stays pending for retry.
 */
function cp_action_claude_confirm(string $sid, array $st, array $f): array
{
    global $cpAttachmentTypes;
    $uid = bt_my_user_id();
    $draftId = (int)cp_post('draft_id');
    if ($uid <= 0 || $draftId <= 0 || !function_exists('md_files_for_draft')) {
        return ['ok' => false, 'message' => 'খসড়া পাওয়া যায়নি'];
    }
    $draft = function_exists('bd_get') ? bd_get($uid, $draftId) : null;
    if (!is_array($draft) || (string)($draft['kind'] ?? '') !== 'correction') {
        return ['ok' => false, 'message' => 'খসড়া পাওয়া যায়নি'];
    }
    $pending = array_values(array_filter(
        md_files_for_draft($uid, $draftId),
        static fn($x) => ($x['status'] ?? '') === 'pending'
    ));
    if ($pending === []) {
        return ['ok' => false, 'message' => 'নিশ্চিত করার মতো ছবি নেই'];
    }
    $types = json_decode((string)cp_post('types'), true);
    $types = is_array($types) ? $types : [];
    $st['form'] = cp_form_state($f);
    cp_state_save($sid, $st);
    $done = [];
    $errors = [];
    foreach ($pending as $file) {
        $label = (string)($file['label'] ?? 'ছবি');
        $type = (string)(int)($types[(string)$file['id']] ?? $types[$file['id']] ?? 0);
        if (!isset($cpAttachmentTypes[$type])) {
            $errors[] = $label . ': সংযুক্তির ধরন মেলেনি';
            continue;
        }
        $row = md_file_row($uid, (int)$file['id']);
        $path = is_array($row) ? (string)($row['file_path'] ?? '') : '';
        if ($path === '' || !is_file($path)) {
            $errors[] = $label . ': ছবির ফাইলটি পাওয়া যায়নি';
            continue;
        }
        $ext = strtolower((string)pathinfo($path, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
        try {
            cp_upload_file($sid, [
                'name' => 'claude-' . (string)$file['slot'] . '.' . $ext,
                'tmp_name' => $path,
                'size' => (int)@filesize($path),
                'error' => UPLOAD_ERR_OK,
            ], $type);
        } catch (Throwable $e) {
            $errors[] = $label . ': ' . $e->getMessage();
            continue;
        }
        md_mark_attached($uid, (int)$file['id'], (int)$type, (string)$cpAttachmentTypes[$type]);
        $done[] = (int)$file['id'];
    }
    $stAfter = cp_state_load($sid);
    if ($done === []) {
        return ['ok' => false, 'message' => implode(' ', $errors) ?: 'ছবি ওঠেনি — আবার চেষ্টা করুন',
            'attachments_html' => cp_attachments_html($stAfter['attachments'] ?? []),
            'count' => count($stAfter['attachments'] ?? []), 'errors' => $errors];
    }
    return ['ok' => true,
        'message' => $errors === [] ? 'সব ছবি সংযুক্তি হিসেবে উঠেছে' : 'কিছু ছবি উঠেছে, বাকি আবার চেষ্টা করুন',
        'attachments_html' => cp_attachments_html($stAfter['attachments'] ?? []),
        'count' => count($stAfter['attachments'] ?? []), 'done' => $done, 'errors' => $errors];
}

function cp_attachments_html(array $attachments): string
{
    $html = '';
    foreach ($attachments as $i => $a) {
        $name = (string)($a['original'] ?? 'সংযুক্তি');
        $type = (string)($a['name'] ?? '');
        $html .= '<div class="file-row"><span>' . cp_h($name) . ($type !== '' ? ' · ' . cp_h($type) : '') . '</span>'
            . '<button type="submit" name="cp_action" value="remove_' . (int)$i . '" class="btn btn-danger cp-remove-btn" aria-label="সংযুক্তি সরান"><span class="mi" aria-hidden="true">delete</span>সরান</button></div>';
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
    $excludedGuarded = [];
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
        } elseif (in_array($id, ['personNationality', 'fatherNationality', 'motherNationality'], true)) {
            // Wire value is the BDRIS code ('1' = বাংলাদেশী), never
            // the Bangla label; legacy draft text maps to the code.
            $val = cp_nationality_code($raw);
        }
        $currentKey = $id === 'personBirthDate' ? 'personDob' : $id;
        $currentRaw = $id === 'personBirthDate'
            ? trim((string)($f['dob'] ?? ($row['personDob'] ?? '')))
            : trim((string)($row[$currentKey] ?? ''));
        if (in_array($id, ['personNationality', 'fatherNationality', 'motherNationality'], true)) {
            // Covers the 'nationality' alias key too; compare codes.
            $currentRaw = cp_nationality_code(cp_current_info($row, $f, $id));
        }
        if (in_array($field, cp_guarded_correction_fields(), true)
            && $currentRaw === ''
            && !cp_field_confirmed($f, $field)) {
            $excludedGuarded[] = cp_info_label($id);
            continue;
        }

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
        if ($excludedGuarded) {
            throw new RuntimeException(implode(', ', $excludedGuarded) . ' বাদ যাবে — সত্যিই সংশোধন হলে ওই ঘরের নিচে টিক দিন, অথবা অন্য তথ্য সংশোধন করুন।');
        }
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
    foreach (cp_guarded_correction_fields() as $cpGuardedField) {
        $f[cp_confirm_key($cpGuardedField)] = cp_post(cp_confirm_key($cpGuardedField)) === 'on';
    }
    foreach (['correctedNationality', 'correctedFatherNationality', 'correctedMotherNationality'] as $cpNatField) {
        $f[$cpNatField] = cp_nationality_code((string)($f[$cpNatField] ?? ''));
    }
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
        'confirm_correctedGender', 'confirm_correctedNationality',
        'confirm_correctedFatherNationality', 'confirm_correctedMotherNationality',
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
        'corrected_nationality' => cp_nationality_label((string)($f['correctedNationality'] ?? '')),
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
    // The redesign's component styles live in the shared stylesheet
    // (assets/bdris-redesign.css); nothing page-local remains.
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
    'confirm_correctedGender' => false,
    'confirm_correctedNationality' => false,
    'confirm_correctedFatherNationality' => false,
    'confirm_correctedMotherNationality' => false,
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
$cpLastFieldErrors = [];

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
            if (!$cpAjax) {
                cp_flash('success', (string)$res['message']);
            }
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
            if (!$cpAjax) {
                cp_flash('success', (string)$res['message']);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'autosave') {
            $cpPrevForm = is_array($st['form'] ?? null) ? $st['form'] : [];
            $st['form'] = cp_form_state($f);
            $st['draft_saved_at'] = time();
            // Phone/relation edits after an OTP invalidate it server-side
            // too (the client resets its OTP box at the same moment).
            if (!empty($st['otp_sent']) && ((string)($st['otp_phone'] ?? '') !== (string)$f['phone']
                || (string)($cpPrevForm['relation'] ?? '') !== (string)$f['relation'])) {
                cp_clear_otp($st);
            }
            cp_state_save($cpSid, $st);
            if ($cpAjax) {
                cp_json(['ok' => true, 'autosave' => true, 'saved_at' => date('h:i:s A')]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'refresh_captcha') {
            cp_closed_guard();
            // Fresh captcha for a new/other-record search (also the
            // non-destructive retry when the captcha failed to load).
            // Bootstrapping rotates csrf + captcha and clears the old
            // answer, so the previous record can no longer be submitted
            // until it is searched again — the client confirms first.
            $st = cp_bootstrap($cpSid, true);
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => '', 'captcha' => (string)($st['captcha'] ?? ''), 'clear_captcha' => true]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'search') {
            cp_closed_guard();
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
                $cpLastFieldErrors = cp_field_error_map($errs);
                throw new RuntimeException(implode(' | ', $errs));
            }
            $j = cp_search_api($cpSid, (string)$f['brn'], (string)$f['dob'], (string)$f['captchaAns']);
            $st = cp_state_load($cpSid);
            $st['search'] = [
                'ubrn' => (string)$f['brn'],
                'dob' => (string)$f['dob'],
                'rows' => array_values(is_array($j['data'] ?? null) ? $j['data'] : []),
            ];
            $st['captcha_ans'] = (string)$f['captchaAns'];
            // Clean slate for this record — nothing from a previous
            // record (corrected values/attachments/phone/OTP) survives.
            cp_reset_for_new_search($st, $f);
            // A server draft opened from the drafts page waits in the
            // session; searching its record restores the corrected
            // fields into the fresh state (attachments/OTP never
            // carry over — they are re-done for this record).
            $cpPending = $_SESSION['cp_pending_draft'] ?? null;
            if (!is_array($cpPending) && (int)cp_post('claudeDraftId') > 0 && function_exists('bd_get')) {
                // Link created on this very page: Muse data arrived
                // before search, the form carries the draft id.
                $cpBound = bd_get(bt_my_user_id(), (int)cp_post('claudeDraftId'));
                if (is_array($cpBound) && (string)($cpBound['kind'] ?? '') === 'correction') {
                    $cpBoundFields = is_array($cpBound['fields'] ?? null) ? $cpBound['fields'] : [];
                    $cpPending = ['id' => (int)$cpBound['id'], 'brn' => (string)($cpBoundFields['brn'] ?? ''), 'fields' => $cpBoundFields];
                }
            }
            if (is_array($cpPending) && (string)($cpPending['brn'] ?? '') === (string)$f['brn']) {
                $cpPendingFields = is_array($cpPending['fields'] ?? null) ? $cpPending['fields'] : [];
                if (!empty($cpPendingFields['claudeCorrection'])) {
                    // Muse draft: only fields differing from the
                    // loaded record fill; same values never fill.
                    [$cpPendingFields, $cpClaudeFilled, $cpClaudeSame] = cp_claude_diff_filter(
                        $cpPendingFields, $st['search']['rows'][0] ?? [], $st['form']);
                    $_SESSION['cp_claude_notice'] = [
                        'draft_id' => (int)($cpPending['id'] ?? 0),
                        'filled' => $cpClaudeFilled, 'same' => $cpClaudeSame,
                        'village' => (string)($cpPendingFields['claudeVillageUnmatched'] ?? ''),
                    ];
                }
                $st['form'] = cp_form_state(array_merge($st['form'], $cpPendingFields));
                $_SESSION['cp_draft_id'] = (int)($cpPending['id'] ?? 0);
                unset($_SESSION['cp_pending_draft']);
            }
            cp_state_save($cpSid, $st);
            $message = 'জন্ম তথ্য পাওয়া গেছে। এখন সংশোধনের তথ্য ও সংযুক্তি দিন।';
            if (!$cpAjax) {
                cp_flash('success', $message);
            }
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => $message, 'refresh' => true, 'search' => true]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'upload') {
            if (empty($_FILES['attachmentFile']['name'])) {
                $cpLastFieldErrors = ['attachmentType' => 'সংযুক্তি ফাইল নির্বাচন করুন'];
                throw new RuntimeException('সংযুক্তি ফাইল নির্বাচন করুন');
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            $st = cp_upload_file($cpSid, $_FILES['attachmentFile'], (string)$f['attachmentType']);
            $message = bdris_closed_now()
                ? 'ছবি খসড়ায় সেভ হয়েছে — BDRIS খুললে আবেদনের সঙ্গে পাঠানো হবে'
                : 'সংযুক্তি আপলোড হয়েছে';
            if (!$cpAjax) {
                cp_flash('success', $message);
            }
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

        if ($cpAction === 'claude_confirm') {
            $res = cp_action_claude_confirm($cpSid, $st, $f);
            if ($cpAjax) {
                cp_json($res);
            }
            if (!$res['ok']) {
                throw new RuntimeException((string)$res['message']);
            }
            cp_flash('success', (string)$res['message']);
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
                if (!empty($st['attachments'][$idx]['pending'])) {
                    @unlink(cp_pending_dir($cpSid) . (string)($st['attachments'][$idx]['local_file'] ?? ''));
                }
                array_splice($st['attachments'], $idx, 1);
                $st['attachments'] = array_values($st['attachments']);
                cp_state_save($cpSid, $st);
            }
            $message = 'সংযুক্তি সরানো হয়েছে';
            if (!$cpAjax) {
                cp_flash('success', $message);
            }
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
            cp_closed_guard();
            cp_flush_pending_attachments($cpSid);
            $st = cp_state_load($cpSid);
            $errs = cp_form_errors($f, $st, false);
            if ($errs) {
                $cpLastFieldErrors = cp_form_field_errors($f, $st, false);
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_validate_live($cpSid, $st, $f);
            $message = 'বিআরআইএস যাচাই সফল হয়েছে। এখন OTP পাঠান।';
            if (!$cpAjax) {
                cp_flash('success', $message);
            }
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => $message, 'validated' => true]);
            }
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'send_otp') {
            cp_closed_guard();
            cp_flush_pending_attachments($cpSid);
            $st = cp_state_load($cpSid);
            // Fake BDRIS outage at OTP-send time, controlled by the
            // "Fake Server Down" toggle in Admin → BDRIS Tools: while on,
            // no real OTP request reaches BDRIS for non-admin users.
            if (bdris_fake_down_blocks_user()) {
                throw new RuntimeException('BDRIS সার্ভার সাময়িকভাবে ডাউন আছে। OTP পাঠানো যাচ্ছে না — অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।');
            }
            $errs = cp_form_errors($f, $st, false);
            if ($errs) {
                $cpLastFieldErrors = cp_form_field_errors($f, $st, false);
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_validate_live($cpSid, $st, $f);
            $j = cp_otp_send_live($cpSid, $st, $f);
            $message = trim((string)($j['message'] ?? 'OTP পাঠানো হয়েছে'));
            if (!$cpAjax) {
                cp_flash('success', $message);
            }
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
            cp_closed_guard();
            cp_flush_pending_attachments($cpSid);
            $st = cp_state_load($cpSid);
            $errs = cp_form_errors($f, $st, true);
            if ($errs) {
                $cpLastFieldErrors = cp_form_field_errors($f, $st, true);
                throw new RuntimeException(implode(' | ', $errs));
            }
            if (empty($st['otp_sent'])) {
                $cpLastFieldErrors = ['otp' => 'আগে OTP পাঠান'];
                throw new RuntimeException('আগে OTP পাঠান');
            }
            if ((string)$st['otp_phone'] !== (string)$f['phone']) {
                $cpLastFieldErrors = ['phone' => 'মোবাইল নম্বর পরিবর্তন হয়েছে; আবার OTP পাঠান'];
                throw new RuntimeException('মোবাইল নম্বর পরিবর্তন হয়েছে; আবার OTP পাঠান');
            }
            // OTP is bound to the applicant + office it was sent under:
            // changing either after the OTP forces a fresh OTP.
            $cpCurBinding = cp_otp_binding($st, $f);
            if ((string)($st['otp_binding'] ?? '') === '' || !hash_equals((string)$st['otp_binding'], $cpCurBinding)) {
                $cpLastFieldErrors = ['otp' => 'আবেদনকারী বা কার্যালয় পরিবর্তন হয়েছে; আবার OTP পাঠান'];
                throw new RuntimeException('আবেদনকারী বা কার্যালয় পরিবর্তন হয়েছে; আবার OTP পাঠান');
            }
            // Owner 2026-12-15: hand-typed village+ward+post persist
            // server-side per user+office (same list as birth form).
            if ((int)$f['office'] !== 1356 && !empty($f['birthPlaceCorrection'])) {
                require_once REPDOC_ROOT . '/src/user_villages.php';
                $cpWardNo = 0;
                $cpOff = cp_office((int)$f['office']);
                foreach ((array)($cpOff['wards'] ?? []) as $cpW) {
                    if ((string)$cpW['id'] === (string)$f['birthPlaceWard']) { $cpWardNo = (int)$cpW['no']; break; }
                }
                uv_autosave(bt_my_user_id(), (int)$f['office'], $cpWardNo, (string)$f['addrVillageBn'], (string)$f['addrVillageEn'], (string)$f['addrPostBn'], (string)$f['addrPostEn'], (string)$f['addrPostCode']);
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_otp_verify_live($cpSid, $st, $f, (string)$f['otp']);
            [$ok, $msg, $appNo, $final, $html] = cp_submit_live($cpSid, $st, $f, (string)$f['otp']);
            if (!$ok) {
                throw new RuntimeException($msg);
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
            // Successful submit removes its own server draft (the one
            // exception to drafts-page-only deletion).
            $cpDraftId = (int)($_SESSION['cp_draft_id'] ?? 0);
            if ($cpDraftId <= 0) {
                $cpDraftId = (int)cp_post('serverDraftId');
            }
            if ($cpDraftId <= 0) {
                $cpDraftId = (int)cp_post('claudeDraftId');
            }
            if ($cpDraftId > 0 && function_exists('bd_delete')) {
                bd_delete(bt_my_user_id(), $cpDraftId);
            }
            unset($_SESSION['cp_draft_id'], $_SESSION['cp_pending_draft']);
            // The application has moved on: no relay photo may still
            // arrive for this form state — cancel every open token.
            if (function_exists('pr_cancel_for_state')) {
                $cpOwner = bt_app_owner();
                pr_cancel_for_state((int)$cpOwner['user_id'], $cpSid);
            }
            $message = $saved ? 'আবেদন সফলভাবে জমা হয়েছে' : 'আবেদন সফলভাবে জমা হয়েছে, তবে স্থানীয়ভাবে সংরক্ষণ করা যায়নি';
            if (!$cpAjax) {
                cp_flash('success', $message);
            }
            if ($cpAjax) {
                cp_json(['ok' => true, 'message' => $message, 'refresh' => true, 'url' => $cpSelf . '?done=1', 'done' => true]);
            }
            cp_redirect($cpSelf . '?done=1');
        }

        throw new RuntimeException('অজানা অনুরোধ');
    } catch (Throwable $e) {
        if ($cpAction === 'search' && !bdris_closed_now()) {
            try {
                cp_bootstrap($cpSid, true);
            } catch (Throwable $e2) {
            }
        }
        if ($cpAjax) {
            $stAfter = cp_state_load($cpSid);
            $extra = [
                'attachments_html' => cp_attachments_html($stAfter['attachments'] ?? []),
                'count' => count($stAfter['attachments'] ?? []),
                'field_errors' => $cpLastFieldErrors ?: cp_field_error_map([$e->getMessage()]),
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
    // ── Shell context (presentation only; reads the existing session) ──
    // Same role-aware shell as the birth form (form.php): admins get
    // the admin tag/panel link, entrepreneurs the UDC one.
    $cpMe = function_exists('current_user') ? current_user() : null;
    $cpIsAdmin = function_exists('is_admin') ? is_admin() : false;
    $cpName = $cpMe
        ? (trim((string)($cpMe['fullname'] ?? '')) !== '' ? (string)$cpMe['fullname'] : (string)($cpMe['email'] ?? ''))
        : '';
    $cpPhoto = ($cpMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($cpMe['id'] ?? 0)) : '';
    $cpAvatar = 'https://repdoc.xyz' . ($cpPhoto !== '' ? $cpPhoto : repdoc_url($cpIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
    $cpPanelHome = $cpIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
    $cpProfile = $cpIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
    $cpRoleTag = $cpIsAdmin ? 'Admin' : 'UDC Panel';
    $cpLogout = repdoc_url('public/logout.php');
    $cpSite = repdoc_url('');
    $cpTopTitle = $title === 'সংশোধন আবেদন সফল' ? 'সংশোধন আবেদন — রেজাল্ট' : 'সংশোধন আবেদন';
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>' . cp_h($title) . '</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=36">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem(\'bdris-tools-rail\') === \'1\') document.documentElement.classList.add(\'bt-rail\'); } catch (e) {}</script>
</head>
<body class="bt-form">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar ' . ($cpIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc') . '" id="btSidebar" aria-label="' . cp_h($cpRoleTag) . ' panel">
  ' . ($cpIsAdmin ? '
  <div class="bt-brand-row">
    <a class="bt-brand" href="' . cp_h($cpPanelHome) . '" aria-label="Repdoc ' . cp_h($cpRoleTag) . ' — প্যানেল হোম">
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
  <a class="bt-brand-udc" href="' . cp_h($cpPanelHome) . '" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>') . '

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link is-active" href="correction.php" aria-current="page"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    ' . bd_sidebar_link('') . '
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    ' . ($cpIsAdmin ? '<a class="bt-link" href="find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a>' : '') . '
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="' . cp_h($cpProfile) . '" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="' . cp_h($cpAvatar) . '" alt="" aria-hidden="true">
    <span class="bt-who"><strong>' . cp_h($cpName) . '</strong><span>' . cp_h($cpRoleTag) . '</span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="' . cp_h($cpSite) . '" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="' . cp_h($cpLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="' . cp_h($cpPanelHome) . '" aria-label="Repdoc ' . cp_h($cpRoleTag) . ' — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title">' . ($cpIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>') . '<span class="bt-crumb-cur">' . cp_h($cpTopTitle) . '</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="' . cp_h($cpProfile) . '" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="' . cp_h($cpAvatar) . '" alt="" aria-hidden="true">
        <span class="bt-who"><strong>' . cp_h($cpName) . '</strong></span>
      </a>
      <a class="bt-icon-btn" href="' . cp_h($cpLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>
';
}

function cp_page_close(): void
{
    // Footer last-updated date (owner rule): latest mtime of this page,
    // the shared shell CSS and the shell JS, in Bangla (Dhaka).
    $cpUpdatedTs = max(
        (int)@filemtime(__FILE__),
        (int)@filemtime(__DIR__ . '/assets/bdris-redesign.css'),
        (int)@filemtime(__DIR__ . '/assets/bdris-shell.js')
    );
    if ($cpUpdatedTs <= 0) {
        $cpUpdatedTs = time();
    }
    $cpUpdatedDt = (new DateTimeImmutable('@' . $cpUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
    $cpBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    $cpUpdated = strtr(
        $cpUpdatedDt->format('j') . ' ' . $cpBnMonths[(int)$cpUpdatedDt->format('n') - 1] . ' ' . $cpUpdatedDt->format('Y'),
        ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
    );
    echo str_replace('%%BDRIS_UPDATED%%', cp_h($cpUpdated), <<<'HTML'
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: %%BDRIS_UPDATED%%</span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a class="is-active" href="correction.php" aria-current="page"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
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
<script src="assets/bdris-shell.js?v=2"></script>
</body>
</html>
HTML);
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
    unset($_SESSION['cp_draft_id'], $_SESSION['cp_pending_draft']);
    if ($cpAjax) {
        cp_json(['ok' => true, 'refresh' => true, 'url' => $cpSelf, 'restart' => true]);
    }
    cp_redirect($cpSelf);
}

$st = cp_state_load($cpSid);

// Open a server draft (from drafts.php): stash its corrected fields
// as pending and prefill the search identity; the fields land in
// the form after that record is searched again.
if (isset($_GET['draft']) && ctype_digit((string)$_GET['draft'])) {
    $cpOpenDraft = function_exists('bd_get') ? bd_get(bt_my_user_id(), (int)$_GET['draft']) : null;
    if (is_array($cpOpenDraft) && ($cpOpenDraft['kind'] ?? '') === 'correction') {
        $cpOpenFields = is_array($cpOpenDraft['fields'] ?? null) ? $cpOpenDraft['fields'] : [];
        $_SESSION['cp_pending_draft'] = [
            'id' => (int)$cpOpenDraft['id'],
            'brn' => (string)($cpOpenFields['brn'] ?? ''),
            'fields' => $cpOpenFields,
        ];
        $st['form'] = cp_form_state(array_merge(is_array($st['form'] ?? null) ? $st['form'] : [], [
            'brn' => (string)($cpOpenFields['brn'] ?? ''),
            'dob' => (string)($cpOpenFields['dob'] ?? ''),
        ]));
        cp_state_save($cpSid, $st);
        cp_flash('success', 'খসড়া খোলা হয়েছে — ক্যাপচা দিয়ে সার্চ করলেই সংশোধিত তথ্য বসে যাবে।');
    } else {
        cp_flash('error', 'খসড়াটি পাওয়া যায়নি — মেয়াদ শেষ হয়ে থাকতে পারে।');
    }
    cp_redirect($cpSelf);
}

if (isset($_GET['done'])) {
    if (!is_array($st['result'] ?? null)) {
        if ($cpAjax) {
            cp_json(['ok' => false, 'message' => 'সফল আবেদনের তথ্য পাওয়া যায়নি; নতুন করে চেষ্টা করুন।']);
        }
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
    // Result view — the preview's minimal ID card (same as the birth
    // form's): white card, black outline, copy button, 4-cell summary
    // and the three actions. The full record lives in saved.php.
    $cpRef = (string)($d['application'] ?? '');
    $cpCopyUrl = $cpRef !== '' ? 'copy.php?id=' . rawurlencode($cpRef) : '';
    $cpBnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    $cpDobEn = str_replace($cpBnDigits, ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $pick('dob'));
    $cpIdShown = $appNo !== '' ? $appNo : $cpRef;
    $cpCopyText = "সংশোধন\n\n" . $cpIdShown . "\n\n" . $pick('name_bn') . ' | ' . $pick('father_bn') . ' | ' . $pick('mother_bn');
    ?>
    <main class="bt-main" id="cpApp">
    <div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>
    <?php $cpDeadlineBn = strtr(trim($deadline), ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']); ?>
    <div class="bd-result">
    <div class="bd-id-card">
    <div><span class="bd-result-success"><span class="mi" aria-hidden="true">check_circle</span>সফলভাবে জমা হয়েছে</span></div>
    <span class="bd-id-label">আবেদন আইডি</span>
    <div class="bd-id-row">
    <strong class="bd-id-value"><?php echo cp_h($cpIdShown !== '' ? $cpIdShown : '—'); ?></strong>
    <button type="button" class="bd-copy-btn" id="bdCopyBtn" data-copy-text="<?php echo cp_h($cpCopyText); ?>"><span class="mi" id="bdCopyBtnIcon" aria-hidden="true">content_copy</span><span id="bdCopyBtnText">কপি করুন</span></button>
    </div>
    <div class="bd-id-summary">
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>নাম</span><strong><?php echo cp_h($pick('name_bn')); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">calendar_month</span>জন্ম তারিখ</span><strong><?php echo cp_h($cpDobEn); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>পিতার নাম</span><strong><?php echo cp_h($pick('father_bn')); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>মাতার নাম</span><strong><?php echo cp_h($pick('mother_bn')); ?></strong></div>
    </div>
    <?php if ($cpDeadlineBn !== '') { ?><div class="bd-result-deadline"><span class="mi" aria-hidden="true">schedule</span><span>সনদ সংগ্রহের শেষ তারিখ: <b><?php echo cp_h($cpDeadlineBn); ?></b> — এই তারিখের মধ্যে আবেদন কপি নিয়ে কার্যালয়ে যোগাযোগ করুন।</span></div><?php } ?>
    </div>
    <div class="bd-result-actions">
    <?php if ($cpCopyUrl !== '') { ?><a class="bd-btn bd-btn-main" data-cp-result-action href="<?php echo cp_h($cpCopyUrl); ?>" target="_blank" rel="noopener"><span class="mi" aria-hidden="true">description</span>আবেদন কপি প্রিন্ট</a><?php } ?>
    <a class="bd-btn bd-btn-ghost" data-cp-result-action href="<?php echo cp_h($cpSelf); ?>?restart=1"><span class="mi" aria-hidden="true">add</span>নতুন আবেদন</a>
    <a class="bd-btn bd-btn-ghost" data-cp-result-action href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত আবেদন</a>
    </div>
    </div>
    <div class="toast" id="cpResultToast" role="status" aria-live="polite"></div>
    <span class="bd-sr-only" id="cpResultLive" role="status" aria-live="polite"></span>
    <?php bt_house_ad('correction-result'); ?>
    </main>
    <script>
    (function () {
        var btn = document.getElementById('bdCopyBtn');
        if (!btn) return;
        var txt = document.getElementById('bdCopyBtnText');
        var icon = document.getElementById('bdCopyBtnIcon');
        var data = <?php echo json_encode($cpCopyText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        function announce(msg, bad) {
            var t = document.getElementById('cpResultToast');
            var live = document.getElementById('cpResultLive');
            if (live) live.textContent = msg;
            if (t) { t.textContent = msg; t.className = 'toast show' + (bad ? ' bad' : ''); setTimeout(function () { t.className = 'toast'; }, 3500); }
        }
        function unlock(delay) {
            setTimeout(function () {
                btn.disabled = false;
                btn.classList.remove('btn-busy', 'is-copied');
                btn.removeAttribute('aria-busy');
                if (icon) icon.textContent = 'content_copy';
                if (txt) txt.textContent = 'কপি করুন';
            }, delay);
        }
        function done() {
            btn.classList.remove('btn-busy');
            btn.classList.add('is-copied');
            if (icon) icon.textContent = 'check_circle';
            if (txt) txt.textContent = 'কপি হয়েছে';
            announce('কপি হয়েছে');
            unlock(2200);
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = data;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok=false; try { ok=document.execCommand('copy'); } catch (e) {} if(ok){done();}else{btn.classList.remove('btn-busy');if(txt)txt.textContent='কপি করা যায়নি';announce('কপি করা যায়নি',true);unlock(2600);}
            document.body.removeChild(ta);
        }
        document.querySelectorAll('[data-cp-result-action]').forEach(function (a) {
            a.addEventListener('click', function () { a.classList.add('btn-busy', 'is-nav-loading'); a.setAttribute('aria-busy', 'true'); });
        });
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            btn.disabled = true;
            btn.classList.add('btn-busy');
            btn.setAttribute('aria-busy', 'true');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(data).then(done, fallback);
            } else {
                fallback();
            }
        });
    })();
    </script>
    <?php
    cp_page_close();
    exit;
}

if (bdris_closed_now()) {
    $st = cp_state_load($cpSid);
} else {
    try {
        $st = cp_bootstrap($cpSid);
    } catch (Throwable $e) {
        $cpBootError = $e->getMessage();
    }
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
$cpClaudeNotice = $_SESSION['cp_claude_notice'] ?? null;
unset($_SESSION['cp_claude_notice']);
$cpClaudeDraftId = (int)($_SESSION['cp_draft_id'] ?? 0);
if ($cpClaudeDraftId <= 0 && is_array($_SESSION['cp_pending_draft'] ?? null)) {
    $cpClaudeDraftId = (int)($_SESSION['cp_pending_draft']['id'] ?? 0);
}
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
<main class="bt-main" id="cpApp" data-has-search="<?php echo $hasSearch ? '1' : '0'; ?>" data-claude-draft-id="<?php echo $cpClaudeDraftId; ?>"<?php if (is_array($cpClaudeNotice)) { ?> data-claude-filled="<?php echo (int)($cpClaudeNotice['filled'] ?? 0); ?>" data-claude-same="<?php echo (int)($cpClaudeNotice['same'] ?? 0); ?>"<?php } ?>>
<div class="bt-marquee-wrap"><?php require __DIR__ . '/marquee.php'; ?></div>
<?php echo bdris_closed_banner_html(); ?>
<?php if ($cpBootError !== '') { ?>
<div class="alert err"><strong>বিআরআইএস সংযোগে সমস্যা</strong><br><?php echo cp_h($cpBootError); ?><br><button type="button" class="btn btn-ghost btn-sm" style="margin-top:8px" data-cp-boot-retry><span class="mi" aria-hidden="true">refresh</span>আবার চেষ্টা করুন</button></div>
<?php } ?>
<?php if (is_array($cpFlash) && !empty($cpFlash['message'])) {
    $flashType = (string)($cpFlash['type'] ?? 'error');
    $flashClass = $flashType === 'success' ? 'alert ok' : 'alert err';
    // Error flashes are not rendered as a top banner: init() picks the
    // hidden node up and shows it in the error popup instead.
    $flashExtra = $flashType === 'error' ? ' data-cp-flash-error hidden' : '';
    echo '<div class="' . $flashClass . '"' . $flashExtra . '>' . cp_h((string)$cpFlash['message']) . '</div>';
} ?>
<?php
// Draft-restore bar (server-side autosave is the draft store — see
// the autosave action): shown when a previous session's entries are
// back in the form, mirroring the birth form's draft bar.
$cpDraftData = false;
if (empty($st['completed'])) {
    foreach (['correctedNameBn', 'correctedNameEn', 'correctedDob', 'correctedGender', 'correctedFatherBn', 'correctedFatherEn', 'correctedMotherBn', 'correctedMotherEn', 'correctedThChild', 'correctedNationality', 'correctedNid', 'correctedPassport', 'correctedFatherNationality', 'correctedMotherNationality', 'correctionDetails', 'phone', 'email', 'applicantNid', 'birthPlaceWard', 'birthPlaceVillage', 'addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn', 'addrPostCode'] as $cpDk) {
        if (trim((string)($form[$cpDk] ?? '')) !== '') {
            $cpDraftData = true;
            break;
        }
    }
    if (!$cpDraftData && !empty($attachments)) {
        $cpDraftData = true;
    }
    if (!$cpDraftData && $hasSearch && !empty($st['otp_sent'])) {
        $cpDraftData = true;
    }
}
if ($cpDraftData) { ?>
<div class="cp-draft-wrap"><div class="alert ok bd-draft-bar" role="status"><span class="bd-draft-ic" aria-hidden="true"><span class="mi">drafts</span></span><span class="bd-draft-txt">খসড়া থেকে তথ্য পুনরুদ্ধার করা হয়েছে<?php if (!empty($st['draft_saved_at'])) { ?><span class="bd-draft-time">সর্বশেষ সংরক্ষণ: <?php echo cp_h(date('d/m/Y, h:i A', (int)$st['draft_saved_at'])); ?></span><?php } ?><span class="bd-draft-bar-note">সার্ভারের খসড়া মুছতে খসড়া পেজে যান</span></span><button type="button" class="btn btn-ghost btn-sm" data-cp-restart><span class="mi" aria-hidden="true">delete</span>ব্রাউজার খসড়া মুছুন</button></div></div>
<?php } ?>
<form method="post" action="<?php echo cp_h($cpSelf); ?>" enctype="multipart/form-data" novalidate id="cpForm" data-otp-sent="<?php echo $otpSent ? '1' : '0'; ?>" data-otp-phone="<?php echo cp_h(preg_replace('/\D+/', '', (string)($st['otp_phone'] ?? '')) ?? ''); ?>">
<div id="cpAlert"></div>
<input type="hidden" name="claudeDraftId" id="cpClaudeDraftId" value="<?php echo $cpClaudeDraftId; ?>">
<div class="claude-banner<?php echo is_array($cpClaudeNotice) ? '' : ' hidden'; ?>" id="claudeBanner" role="status" aria-live="polite"><span class="mi" aria-hidden="true">auto_awesome</span><span id="claudeBannerText"><?php echo is_array($cpClaudeNotice) ? 'Muse থেকে তথ্য এসেছে — শুধু যে ঘর বর্তমান রেকর্ড থেকে আলাদা, সেটাই সংশোধনের ঘরে বসেছে। একই তথ্য বসেনি — নিচে মিলিয়ে দেখুন।' : 'Muse থেকে তথ্য এসেছে'; ?></span><button type="button" class="x" id="claudeBannerX" aria-label="বারটি বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>
<div class="bd-autofill-bar"><button type="button" class="btn btn-main" id="cpAutofillBtn"<?php echo $hasSearch ? '' : ' style="display:none"'; ?>><span class="mi" aria-hidden="true">bolt</span>অটোফিল</button><button type="button" class="btn btn-ghost" id="cpDraftBtn"><span class="mi" aria-hidden="true">drafts</span>খসড়া <span data-bd-btn-count></span></button><?php if (function_exists('md_enabled') && md_enabled()) { ?><button type="button" class="btn btn-ghost" id="claudeSendBtn"><span class="mi" aria-hidden="true">auto_awesome</span>Muse-কে পাঠান</button><?php } ?><span class="bd-autofill-hint" id="cpBarHint"><?php echo $hasSearch ? 'সঠিক তথ্য (NID / জন্ম সনদ) পেস্ট করে সংশোধনের ঘর দ্রুত ভরুন' : 'WhatsApp-এ /update দিয়ে কাগজ পাঠালে Muse সার্চের নম্বর-তারিখ বসিয়ে দেবে'; ?></span></div>
<?php echo bd_popup_html(); ?>

<section class="card" id="cpSearchCard"<?php echo $hasSearch ? ' style="display:none"' : ''; ?>>
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">search</span></span><h2>জন্ম তথ্য সার্চ</h2><span class="bd-save-chip" id="cpSaveState"><span class="bd-save-ic"><span class="mi" id="cpSaveIcon" aria-hidden="true">cloud_done</span></span><span id="cpSaveText">অটো-সেভ চালু</span></span></div>
<div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">জন্ম নিবন্ধন নম্বর *</span><input name="brn" inputmode="numeric" maxlength="25" value="<?php echo $v('brn'); ?>" placeholder="জন্ম নিবন্ধন নম্বর * (১৭ ডিজিট)"></label>
<label class="field"><span class="bd-sr-only">জন্ম তারিখ *</span><input name="dob" class="date" inputmode="numeric" maxlength="14" value="<?php echo $v('dob'); ?>" placeholder="জন্ম তারিখ — DD/MM/YYYY *"></label>
</div>
<?php if (!empty($st['captcha'])) { ?>
<div class="cp-captcha-row">
<img id="cpCaptchaImg" src="data:image/png;base64,<?php echo cp_h($st['captcha']); ?>" alt="BDRIS captcha">
<button type="button" class="btn btn-ghost cp-captcha-refresh" data-cp-captcha-refresh aria-label="নতুন ক্যাপচা নিন" title="নতুন ক্যাপচা নিন"><span class="mi" aria-hidden="true">refresh</span></button>
<label class="field"><span class="bd-sr-only">ক্যাপচা কোড *</span><input name="captchaAns" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="ক্যাপচা কোড *" value=""></label>
<button type="submit" name="cp_action" value="search" class="btn btn-main"><span class="mi" aria-hidden="true">search</span><span class="cp-search-btn-txt">সার্চ করুন</span></button>
</div>
<?php } else { ?>
<div class="alert err" style="margin:12px 0 0">ক্যাপচা লোড হয়নি। <button type="button" class="btn btn-ghost btn-sm" data-cp-captcha-refresh><span class="mi" aria-hidden="true">refresh</span>আবার চেষ্টা করুন</button></div>
<?php } ?>
</div>
</section>

<div id="cpAfterSearch"<?php echo $hasSearch ? '' : ' style="display:none"'; ?>>

<div class="cp-record-strip"><span class="cp-rs-ic"><span class="mi" aria-hidden="true">person</span></span><span class="cp-rs-txt"><strong><?php echo cp_h(trim((string)($row['personNameBn'] ?? '')) !== '' ? (string)$row['personNameBn'] : (string)($row['personNameEn'] ?? '')); ?></strong><span> · জন্ম তারিখ: <?php echo cp_h((string)$form['dob']); ?></span></span><button type="button" class="btn btn-ghost btn-sm" id="cpReSearchBtn"><span class="mi" aria-hidden="true">search</span>অন্য রেকর্ড সার্চ করুন</button></div>


<section class="card">
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">edit_note</span></span><h2>সংশোধনের তথ্য</h2><span class="bd-save-chip" id="cpSaveState2"><span class="bd-save-ic"><span class="mi" id="cpSaveIcon2" aria-hidden="true">cloud_done</span></span><span id="cpSaveText2">অটো-সেভ চালু</span></span></div>
<div class="office cp-office-box"><span class="ic"><span class="mi" aria-hidden="true">apartment</span></span><div style="flex:1;min-width:200px"><strong id="cpRecordOffice"><?php echo cp_h(trim((string)($row['registrationOfficeNameBn'] ?? '')) !== '' ? (string)$row['registrationOfficeNameBn'] : 'বালুয়া ইউনিয়ন পরিষদ'); ?></strong><small>নিবন্ধন কার্যালয়</small></div></div>
<div class="cp-diff" id="cpDiff">
<div class="cp-dhead"><span>সংশোধনের ধরন</span><span>বর্তমান তথ্য</span><span>সংশোধিত তথ্য</span></div>
<?php foreach ($cpFieldMap as $field => $meta) {
    $current = cp_current_info($row, $form, (string)$meta['id']);
    $type = (string)($meta['type'] ?? 'text');
    $max  = isset($meta['maxlength']) ? ' maxlength="' . (int)$meta['maxlength'] . '"' : '';
    $ph   = (string)($meta['placeholder'] ?? '');
    $curCode = $type === 'gender' ? cp_gender_code((string)($row['gender'] ?? '')) : '';
    $guarded = in_array($field, cp_guarded_correction_fields(), true);
    $fieldVal = (string)($form[$field] ?? '');
    if ($type === 'nationality') {
        $fieldVal = cp_nationality_code($fieldVal);
    }
    $showConfirm = $guarded && $current === '' && trim($fieldVal) !== '';
    $confirmHtml = '';
    if ($guarded) {
        $confirmHtml = '<label class="cp-confirm" data-confirm-for="' . cp_h($field) . '"' . ($showConfirm ? '' : ' hidden')
            . '><input type="checkbox" name="' . cp_h(cp_confirm_key($field)) . '" value="on"'
            . (cp_field_confirmed($form, $field) ? ' checked' : '')
            . '><span>এটা সত্যিই সংশোধন — টিক না দিলে এই তথ্য বাদ যাবে</span></label>';
    }
?>
<div class="cp-drow" data-field="<?php echo cp_h($field); ?>" data-label="<?php echo cp_h($meta['label']); ?>" data-current="<?php echo cp_h($current); ?>"<?php echo $type === 'gender' ? ' data-current-code="' . cp_h($curCode) . '"' : ''; ?>>
<span class="cp-dl"><?php echo cp_h($meta['label']); ?><?php if ($current === '') { ?><small>বর্তমান তথ্য পাওয়া যায়নি</small><?php } ?></span>
<span class="cp-old"><?php echo $current !== '' ? cp_h($current) : '—'; ?></span>
<?php if ($type === 'gender') { ?>
<div class="cp-gender-cell"><div class="bd-gender-picker" role="radiogroup" aria-label="সংশোধিত লিঙ্গ"><button type="button" class="bd-gender-opt" data-gender="MALE" role="radio" aria-checked="false">পুরুষ</button><button type="button" class="bd-gender-opt" data-gender="FEMALE" role="radio" aria-checked="false">মহিলা</button><button type="button" class="bd-gender-opt" data-gender="THIRD_GENDER" role="radio" aria-checked="false">তৃতীয় লিঙ্গ</button></div><select name="<?php echo cp_h($field); ?>" id="cpCorrectedGender" class="bd-sr-select" aria-label="সংশোধিত লিঙ্গ"><option value="">প্রযোজ্য নয়</option><?php foreach ($cpGenders as $code => $label) { echo '<option value="' . cp_h($code) . '"' . $isSel($code, (string)$form[$field]) . '>' . cp_h($label) . '</option>'; } ?></select><?php echo $confirmHtml; ?></div>
<?php } elseif ($type === 'nationality') { ?>
<div class="cp-corrected-cell"><select name="<?php echo cp_h($field); ?>" aria-label="<?php echo cp_h($meta['label']); ?>"><option value="">প্রযোজ্য নয়</option><?php foreach (cp_nationality_options() as $code => $label) { echo '<option value="' . cp_h($code) . '"' . $isSel($code, $fieldVal) . '>' . cp_h($label) . '</option>'; } if ($fieldVal !== '' && !isset(cp_nationality_options()[$fieldVal])) { echo '<option value="' . cp_h($fieldVal) . '" selected>' . cp_h($fieldVal) . '</option>'; } ?></select><?php echo $confirmHtml; ?></div>
<?php } else { ?>
<input name="<?php echo cp_h($field); ?>"<?php echo $type === 'date' ? ' class="date" inputmode="numeric" maxlength="14"' : ($type === 'number' ? ' inputmode="numeric"' : ''); ?><?php echo $max; ?> value="<?php echo $v($field); ?>" placeholder="<?php echo cp_h($ph); ?>" aria-label="<?php echo cp_h($meta['label']); ?>">
<?php } ?><input type="hidden" name="reason_<?php echo cp_h($field); ?>" value="<?php echo $v('reason_' . $field); ?>">
</div>
<?php } ?>
</div>
<div style="display:none"><label class="field"><span class="bd-sr-only">অতিরিক্ত বিবরণ (ঐচ্ছিক)</span><textarea name="correctionDetails" rows="2" placeholder="অতিরিক্ত বিবরণ (ঐচ্ছিক)"><?php echo $v('correctionDetails'); ?></textarea></label></div>
</section>

<section class="card">
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">home</span></span><h2>ঠিকানা</h2></div>
<div class="card-body">
<div class="grid2">
<label class="field span2"><span class="bd-sr-only">কার্যালয় (ইউনিয়ন/পৌরসভা)</span><select name="office" id="cpOfficeSelect" aria-label="কার্যালয় (ইউনিয়ন/পৌরসভা)"><?php foreach ($cpOffices as $cpOff) { echo '<option value="' . (int)$cpOff['id'] . '"' . ((int)$cpOff['id'] === $cpSelOfficeId ? ' selected' : '') . '>' . cp_h(cp_office_label($cpOff)) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-sr-only">ঠিকানার ওয়ার্ড</span><select name="birthPlaceWard" id="birthPlaceWard" aria-label="ঠিকানার ওয়ার্ড"><option value="">ওয়ার্ড নির্বাচন করুন</option><?php foreach ($cpSelOffice['wards'] as $ward) { $wardId = (string)$ward['id']; echo '<option value="' . cp_h($wardId) . '" data-no="' . (int)$ward['no'] . '"' . ((string)$form['birthPlaceWard'] === $wardId ? ' selected' : '') . '>ওয়ার্ড ' . cp_h(cp_num($ward['no'])) . '</option>'; } ?></select></label>
<label class="field" id="cpVillageRow"<?php echo $cpIsBaluaOffice ? '' : ' style="display:none"'; ?>><span class="bd-sr-only">ঠিকানার গ্রাম/এলাকা</span><select name="birthPlaceVillage" id="birthPlaceVillage" aria-label="ঠিকানার গ্রাম/এলাকা"><option value="">আগে ওয়ার্ড নির্বাচন করুন</option><?php $cpAddrWardNo = 0; foreach ($cpSelOffice['wards'] as $ward) { if ((string)$ward['id'] === (string)$form['birthPlaceWard']) { $cpAddrWardNo = (int)$ward['no']; break; } } foreach ($cpVoterAreas as $areaId => $area) { if (!$cpIsBaluaOffice) { break; } if ($cpAddrWardNo > 0 && (int)$area['ward'] !== $cpAddrWardNo) { continue; } echo '<option value="' . cp_h($areaId) . '"' . ((string)$form['birthPlaceVillage'] === (string)$areaId ? ' selected' : '') . '>' . cp_h($area['bn']) . '</option>'; } ?></select></label>
<div class="field span2" id="userVillagesMount" style="display:none"></div>
<label class="field" id="cpAddrVillageBnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span class="bd-sr-only">গ্রাম (বাংলা) *</span><input name="addrVillageBn" id="addrVillageBn" value="<?php echo $v('addrVillageBn'); ?>" autocomplete="off" placeholder="গ্রাম (বাংলায়) *"></label>
<label class="field" id="cpAddrVillageEnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span class="bd-sr-only">গ্রাম (English) *</span><input name="addrVillageEn" id="addrVillageEn" value="<?php echo $v('addrVillageEn'); ?>" autocomplete="off" placeholder="Village (English) *"></label>
<label class="field" id="cpAddrPostBnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span class="bd-sr-only">ডাকঘর (বাংলা) *</span><input name="addrPostBn" id="addrPostBn" value="<?php echo $v('addrPostBn'); ?>" autocomplete="off" placeholder="ডাকঘর (বাংলায়) *"></label>
<label class="field" id="cpAddrPostEnRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span class="bd-sr-only">ডাকঘর (English) *</span><input name="addrPostEn" id="addrPostEn" value="<?php echo $v('addrPostEn'); ?>" autocomplete="off" placeholder="Post office (English) *"></label>
<label class="field" id="cpAddrPostCodeRow"<?php echo $cpIsBaluaOffice ? ' style="display:none"' : ''; ?>><span class="bd-sr-only">পোস্ট কোড *</span><input name="addrPostCode" id="addrPostCode" value="<?php echo $v('addrPostCode'); ?>" inputmode="numeric" maxlength="4" placeholder="পোস্ট কোড *"></label>
</div>
</div>
</section>

<section class="card" id="cpApplicantCard">
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">badge</span></span><h2>আবেদনকারী</h2><span class="card-sub">যিনি আবেদন জমা দিচ্ছেন — তার নিজের তথ্য</span></div>
<div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-field-label">সম্পর্ক *</span><select name="relation" id="cpRelation" aria-label="সম্পর্ক"><?php foreach ($cpRelations as $rCode => $rLabel) { echo '<option value="' . cp_h($rCode) . '"' . $isSel($rCode, (string)$form['relation']) . '>' . cp_h($rLabel) . '</option>'; } ?></select></label>
<label class="field"><span class="bd-field-label">আবেদনকারীর নাম (English) *</span><input name="applicantName" id="cpApplicantName" value="<?php echo cp_h($cpApplicantName); ?>" autocomplete="off" placeholder="আবেদনকারীর নাম (English) *"></label>
<label class="field"><span class="bd-field-label">আবেদনকারীর জন্ম নিবন্ধন নম্বর *</span><input name="applicantBrn" id="cpApplicantBrn" value="<?php echo cp_h($cpApplicantBrn); ?>" inputmode="numeric" maxlength="17" placeholder="আবেদনকারীর জন্ম নিবন্ধন নম্বর (১৭ ডিজিট)"></label>
<label class="field"><span class="bd-field-label">আবেদনকারীর জন্ম তারিখ *</span><input name="applicantDob" id="cpApplicantDob" class="date" value="<?php echo cp_h($cpApplicantDob); ?>" placeholder="আবেদনকারীর জন্ম তারিখ — DD/MM/YYYY" inputmode="numeric" maxlength="10"></label>
<label class="field"><span class="bd-field-label">আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)</span><input name="applicantNid" value="<?php echo $v('applicantNid'); ?>" inputmode="numeric" maxlength="17" placeholder="আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)"></label>
</div>
<?php if ($cpEffApplicant === null && (string)$form['relation'] !== 'SELF') { ?>
<div class="notice" style="margin-top:12px">আপনার নিজের আবেদনকারীর তথ্য এখনো সেট করা হয়নি — উপরের ঘরগুলো পূরণ করুন, তথ্য বদলালেই ডিফল্ট হিসেবে সংরক্ষিত হবে। তথ্য সেট না থাকলে যাচাই/OTP পাঠানো যাবে না।</div>
<?php } ?>
</div>
</section>

<section class="card">
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">upload_file</span></span><h2>সংযুক্তি</h2></div>
<div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">সংযুক্তির ধরন</span><select name="attachmentType" aria-label="সংযুক্তির ধরন"><?php foreach ($cpAttachmentTypes as $typeId => $typeName) { echo '<option value="' . cp_h($typeId) . '"' . $isSel((string)$typeId, (string)$form['attachmentType']) . '>' . cp_h($typeName) . '</option>'; } ?></select></label>
<div class="field"><span class="bd-sr-only">সংযুক্তি ফাইল (JPG, PNG, GIF বা PDF, সর্বোচ্চ ২MB)</span>
<div class="file-picker">
<input type="file" name="attachmentFile" id="cpAttachmentFile" accept=".jpg,.jpeg,.png,.gif,.pdf">
<label class="file-pick-btn" for="cpAttachmentFile" id="cpFilePickBtn" tabindex="0" role="button" aria-label="সংযুক্তি ফাইল নির্বাচন করুন"><span class="mi" aria-hidden="true">upload_file</span>আপলোড</label>
<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<button type="button" class="btn btn-ghost" id="cpRelayBtn"><span class="mi" aria-hidden="true">smartphone</span>মোবাইল থেকে</button>
<?php } ?>
<button type="button" class="btn btn-ghost" id="cpPasteBtn"><span class="mi" aria-hidden="true">content_paste</span>পেস্ট</button>
<span class="file-pick-name" id="cpFileName">কোনো ফাইল নির্বাচিত হয়নি</span>
</div>
<div class="file-preview hidden" id="cpFilePreview">
<img id="cpFilePreviewImg" alt="সংযুক্তির প্রিভিউ">
<span class="file-preview-pdf hidden" id="cpFilePreviewPdf">PDF ফাইল</span>
</div>
</div>
</div>
<p class="paste-hint" style="margin:8px 0 0;font-size:12.5px;color:#5b6579">ছবি/ফাইল কপি করে <b>Ctrl+V</b> চাপলেও সংযুক্তি যোগ হবে — সিলেক্ট করা ধরনে।</p>
<div class="upload-progress hidden" id="cpUploadProgress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
<div class="upload-progress-top"><span id="cpUploadText">আপলোড হচ্ছে…</span><span id="cpUploadPct">0%</span></div>
<div class="upload-bar"><i id="cpUploadBar"></i></div>
</div>
<div class="claude-pending hidden" id="claudePending" role="status" aria-live="polite">
<p class="claude-pending-head"><span class="mi" aria-hidden="true">photo_library</span>Muse থেকে ছবি এসেছে — নিশ্চিত করুন</p>
<p class="claude-pending-note">ইস্যু সম্পর্কিত সব ফাইল Muse পাঠিয়েছে, এখনো সংযুক্তি হিসেবে ওঠেনি। প্রতিটি কার্ডে সংযুক্তির ধরন বদলানো যাবে (প্রাথমিক বাছাই ফর্মের তালিকা থেকে মিলিয়ে করা)। থাম্বনেইলে চাপ দিলে বড় ছবি দেখা যাবে, ভুল ছবি থাকলে বাদ দিন।</p>
<div class="claude-thumbs" id="claudeThumbs"></div>
<button type="button" class="btn btn-main claude-confirm" id="claudeConfirmBtn"><span class="mi" aria-hidden="true">check_circle</span><span id="claudeConfirmText">সব ছবি নিশ্চিত করুন</span></button>
</div>
<div id="cpFileList"><?php echo cp_attachments_html($attachments); ?></div>
<input type="hidden" name="declaration" value="on">
</div>
</section>

<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<div class="relay-modal hidden" id="cpRelayModal" role="dialog" aria-modal="true" aria-labelledby="cpRelayTitle">
<div class="relay-box wide">
<div class="relay-head"><span class="relay-hicon" aria-hidden="true"><span class="mi">qr_code_2</span></span><h3 id="cpRelayTitle">মোবাইল থেকে ছবি পাঠান</h3><button type="button" class="relay-x" id="cpRelayX" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>
<div class="relay-body">
<div class="relay-qrcard">
<div class="relay-qr" id="cpRelayQr"></div>
<div class="relay-count"><span class="mi" aria-hidden="true">timer</span><b id="cpRelayCount">১০:০০</b></div>
</div>
<div class="relay-linkrow hidden" id="cpRelayLinkRow">
<span class="relay-linktext" id="cpRelayLinkText"></span>
<button type="button" class="relay-copybtn" id="cpRelayCopyBtn"><span class="mi" aria-hidden="true">content_copy</span><span>কপি</span></button>
</div>
<div class="relay-slots" id="cpRelaySlots"></div>
<p class="relay-status" id="cpRelayStatus">তৈরি হচ্ছে…</p>
</div>
<div class="relay-foot">
<button type="button" class="btn btn-ghost hidden" id="cpRelayRetry">নতুন QR কোড নিন</button>
<button type="button" class="btn btn-main" id="cpRelayClose">বন্ধ করুন</button>
</div>
</div>
</div>
<style>
.relay-modal{position:fixed;inset:0;z-index:1200;background:rgba(8,15,30,.5);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);display:grid;place-items:center;padding:16px;overflow-y:auto}
.relay-modal.hidden{display:none}
.relay-box{background:#fff;border:1px solid #e4e8f0;border-radius:16px;box-shadow:0 24px 60px rgba(2,8,23,.35),0 4px 16px rgba(2,8,23,.18);max-width:360px;width:100%;min-width:0;max-height:calc(100dvh - 32px);overflow-y:auto;text-align:left}
.relay-box.wide{max-width:430px}
.relay-head{display:flex;align-items:center;gap:9px;padding:14px 16px;border-bottom:1px solid #e4e8f0;position:sticky;top:0;background:#fff;z-index:1}
.relay-head h3{margin:0;font-size:15px;font-weight:700;color:#141a26}
.relay-hicon{width:32px;height:32px;flex:0 0 32px;border-radius:9px;display:grid;place-items:center;background:#e6f0ff;color:#1677ff}
.relay-hicon .mi{font-size:19px}
.relay-x{margin-left:auto;border:0;background:#f7f8fb;border-radius:50%;width:44px;height:44px;flex:0 0 44px;display:grid;place-items:center;color:#5b6579;cursor:pointer;padding:0}
.relay-x:hover{background:#e4e8f0;color:#141a26}
.relay-x .mi{font-size:19px}
.relay-body{padding:16px;display:flex;flex-direction:column;gap:14px}
.relay-qrcard{background:#fff;border:1px solid #e4e8f0;border-radius:14px;box-shadow:0 1px 3px rgba(16,24,40,.06),0 8px 24px rgba(16,24,40,.06);padding:20px 16px 16px;display:flex;flex-direction:column;align-items:center;gap:14px}
.relay-qr{display:grid;place-items:center;line-height:0;min-height:164px}
.relay-qr svg{width:164px;height:164px;max-width:70vw;display:block}
.relay-count{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:700;color:#3c465c;background:#eef1f6;border-radius:99px;padding:4px 11px;font-variant-numeric:tabular-nums}
.relay-count .mi{font-size:15px;color:#5b6579}
.relay-count b{font-weight:700}
.relay-status{margin:0;font-size:13.5px;font-weight:600;color:#5b6579;text-align:center}
.relay-status.relay-ok{color:#16a34a}
.relay-foot{padding:0 16px 16px;display:flex;flex-direction:column;gap:8px}
.relay-foot .btn{width:100%;min-height:44px}
.relay-linkrow{display:flex;gap:8px;align-items:stretch}
.relay-linkrow.hidden{display:none}
.relay-linktext{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:#f7f8fb;border:1px solid #e4e8f0;border-radius:9px;padding:0 11px;height:44px;min-height:44px;font-size:12.5px;color:#5b6579;display:flex;align-items:center;text-align:left}
.relay-copybtn{flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;gap:7px;height:44px;min-height:44px;padding:0 16px;border:1px solid #e4e8f0;border-radius:9px;background:#fff;color:#141a26;font:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:background .18s,border-color .18s,color .18s}
.relay-copybtn .mi{font-size:18px}
.relay-copybtn:hover{background:#f7f8fb}
.relay-copybtn:focus-visible{outline:3px solid rgba(22,119,255,.35);outline-offset:2px}
.relay-copybtn.copied{background:#16a34a;border-color:transparent;color:#fff}
.relay-slots{display:flex;flex-direction:column;min-width:0;max-height:min(248px,36dvh);overflow-y:auto}
.relay-slots:empty{display:none}
.relay-slot{display:flex;align-items:center;gap:10px;padding:11px 2px;border-bottom:1px solid #e4e8f0;font-size:13.5px;background:#fff;min-width:0}
.relay-slot:last-child{border-bottom:0;padding-bottom:2px}
.relay-slot:first-child{padding-top:2px}
.relay-slot .nm{flex:1 1 auto;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.45;font-weight:600;color:#141a26}
.relay-slot .st{flex:0 0 auto;display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:99px;background:#f7f8fb;color:#5b6579;white-space:nowrap}
.relay-slot .st .mi{font-size:14px}
.relay-slot .st svg{width:14px;height:14px;flex:0 0 auto}
.relay-slot.is-received .st{background:#fdf3e3;color:#d97706}
.relay-slot.is-done .st{background:#e8f7ee;color:#16a34a}
.relay-slot .msg{flex:1 1 100%;font-size:12px;color:#dc2626;line-height:1.45}
@media(max-width:520px){.relay-modal{padding:12px}.relay-body{padding:14px}.relay-foot{padding:0 14px 14px}.relay-qrcard{padding:16px 12px 14px}.relay-qr svg{width:156px;height:156px}}
</style>
<?php } ?>

<?php $cpCurrentAddress = trim((string)($row['birthPlaceBn'] ?? ($row['permAddrBn'] ?? ($row['prsntAddrBn'] ?? '')))); ?>
<section class="card" id="cpReviewCard" data-current-address="<?php echo cp_h($cpCurrentAddress); ?>">
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">fact_check</span></span><h2>পর্যালোচনা</h2><span class="card-sub">জমা দেওয়ার আগে সংশোধনগুলো মিলিয়ে নিন</span></div>
<div class="cp-review-grid" id="cpReviewGrid" role="table" aria-label="সংশোধন পর্যালোচনা">
<span class="cp-rv-head"><span class="mi" aria-hidden="true">label</span>কি তথ্য</span><span class="cp-rv-head"><span class="mi" aria-hidden="true">history</span>বর্তমান</span><span class="cp-rv-head"><span class="mi" aria-hidden="true">edit_note</span>চাহিত সংশোধিত তথ্য</span>
</div>
<div class="cp-review-empty" id="cpReviewEmpty">এখনো কোনো সংশোধন দেওয়া হয়নি</div>
</section>

<section class="card" id="cpOtpCard">
<div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">smartphone</span></span><h2>মোবাইল যাচাই</h2><span class="card-sub">ওটিপি কোড দিয়ে আবেদন নিশ্চিত করুন</span></div>
<div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">মোবাইল নম্বর *</span><input name="phone" inputmode="tel" maxlength="14" value="<?php echo $v('phone'); ?>" placeholder="মোবাইল নম্বর * — 01XXXXXXXXX"></label>
<div class="cp-phone-actions">
<button type="submit" name="cp_action" value="validate" class="btn btn-ghost"><span class="mi" aria-hidden="true">fact_check</span>বিআরআইএস যাচাই</button>
<button type="submit" name="cp_action" value="send_otp" class="btn btn-main" id="cpSendOtpBtn"><span class="mi" aria-hidden="true">send</span><span id="cpSendOtpLabel"><?php echo $otpSent ? 'আবার OTP পাঠান' : 'OTP পাঠান'; ?></span></button>
</div>
</div>
<div class="cp-otp-box" id="cpOtpBox"<?php echo $otpSent ? '' : ' style="display:none"'; ?>>
<p><strong>OTP পাঠানো হয়েছে:</strong> <span id="cpOtpPhone"><?php echo cp_h(cp_mask_phone((string)($st['otp_phone'] ?? ''))); ?></span></p>
<p class="muted" style="margin:0 0 10px<?php echo !empty($st['otp_sent_at']) ? '' : ';display:none'; ?>" id="cpOtpTime">পাঠানোর সময়: <?php echo cp_h(!empty($st['otp_sent_at']) ? date('d/m/Y, h:i A', (int)$st['otp_sent_at']) : ''); ?></p>
<label class="field"><span class="bd-sr-only">OTP কোড *</span><input name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="8" value="<?php echo $v('otp'); ?>" placeholder="OTP কোড *"></label>
<div class="actions"><button type="submit" name="cp_action" value="submit" class="btn btn-main" id="cpSubmitBtn"><span class="mi" aria-hidden="true">send</span>OTP যাচাই ও আবেদন জমা দিন</button></div>
<p class="muted" id="cpSubmitHint" style="margin:8px 0 0">OTP কোডটি দিয়ে জমা দিন — মোবাইল নম্বর, আবেদনকারী বা কার্যালয় বদলালে আবার OTP পাঠাতে হবে।</p>
<p class="muted" style="margin:10px 0 0">একটি মোবাইল নম্বরে সর্বোচ্চ ৫ বার OTP পাঠানো যায়; বারবার চেষ্টা করবেন না।</p>
</div>
<div class="notice" id="cpOtpNotice"<?php echo $otpSent ? ' style="display:none"' : ''; ?>>OTP এখনো পাঠানো হয়নি। <strong>OTP পাঠান</strong> বাটনে ক্লিক করলে তথ্য যাচাই করে মোবাইলে কোড পাঠানো হবে।</div>
</div>
</section>

</div>
</form>
<?php bt_house_ad('correction-form'); ?>
</main>
<div class="toast" id="cpToast" role="status" aria-live="polite"></div>
<div class="err-pop-overlay" id="cpErrPop" hidden>
    <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="cpErrPopMsg">
        <span class="err-pop-icon" aria-hidden="true"><span class="mi">error</span></span>
        <p class="err-pop-msg" id="cpErrPopMsg"></p>
        <button type="button" class="btn btn-main err-pop-btn" id="cpErrPopBtn">ঠিক আছে</button>
    </div>
</div>
<div class="bd-modal-overlay" id="cpConfirmPop" hidden>
    <div class="bd-modal wide" role="alertdialog" aria-modal="true" aria-labelledby="cpConfirmTitle">
        <div class="bd-confirm-head">
            <span class="bd-confirm-ic" aria-hidden="true"><span class="mi">fact_check</span></span>
            <h3 class="bd-modal-title" id="cpConfirmTitle">জমা দেওয়ার আগে আবার মিলিয়ে নিন</h3>
        </div>
        <div class="bd-confirm-review" id="cpConfirmReview"></div>
        <p class="cp-confirm-body" id="cpConfirmBody" hidden></p>
        <div class="bd-modal-actions">
            <button type="button" class="bd-btn bd-btn-ghost" id="cpConfirmBack"><span class="mi" aria-hidden="true">arrow_back</span>আবার দেখুন</button>
            <button type="button" class="bd-btn bd-btn-main" id="cpConfirmGo"><span class="mi" aria-hidden="true">check_circle</span><span id="cpConfirmGoLabel">নিশ্চিত করে জমা দিন</span></button>
        </div>
    </div>
</div>
<?php if (function_exists('md_modal_html')) { echo md_modal_html('correction'); } ?>
<style>
/* Autofill popup (correction form, after search only). Overlay sits
   below the error popup (z 200) and toast (z 300). */
.bd-autofill-bar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:14px 0}
.bd-autofill-bar .btn{min-height:44px;padding:0 22px;font-size:15px}
.bd-autofill-hint{font-size:13px;font-weight:600;color:var(--bd-muted,#5b6579)}
#cpAutofillPop{z-index:190}
.bd-af-head{display:flex;align-items:center;gap:10px;margin-bottom:6px}
.bd-af-ic{display:grid;place-items:center;width:38px;height:38px;flex:0 0 38px;border-radius:10px;background:#e6f0ff;color:var(--bd-blue,#1677ff)}
.bd-af-ic .mi{font-size:22px}
.bd-af-sub{margin:0 0 14px;font-size:13.5px;font-weight:600;line-height:1.55;color:var(--bd-muted,#5b6579)}
.bd-af-box{margin-bottom:14px}
.bd-af-box-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:6px}
.bd-af-label{font-size:14px;font-weight:800;color:var(--bd-ink,#141a26)}
.bd-af-paste{appearance:none;display:inline-flex;align-items:center;gap:5px;border:1px solid var(--bd-line,#e4e8f0);border-radius:8px;padding:0 12px;height:32px;font:inherit;font-size:13px;font-weight:700;cursor:pointer;background:#fff;color:var(--bd-blue-deep,#1e4fe0)}
.bd-af-paste:hover{background:var(--bd-surface2,#f7f9fc)}
.bd-af-paste .mi{font-size:16px}
.bd-af-box textarea{min-height:110px;width:100%;box-sizing:border-box}
input.bd-af-filled{border-color:var(--bd-green,#16a34a)!important;background:#ecfdf5!important;box-shadow:0 0 0 3px rgba(22,163,74,.18)!important}
@media(max-width:560px){.bd-autofill-bar .btn{flex:1}.bd-autofill-hint{flex-basis:100%}}
</style>
<div class="bd-modal-overlay" id="cpAutofillPop" hidden>
    <div class="bd-modal wide" role="dialog" aria-modal="true" aria-labelledby="cpAutofillTitle">
        <div class="bd-af-head">
            <span class="bd-af-ic" aria-hidden="true"><span class="mi">bolt</span></span>
            <h3 class="bd-modal-title" id="cpAutofillTitle">অটোফিল</h3>
        </div>
        <p class="bd-af-sub">সঠিক তথ্যটা নিচের ঘরে পেস্ট করুন। বর্তমান রেকর্ড থেকে যেসব তথ্য আলাদা, শুধু সেগুলোই সংশোধনের ঘরে বসবে — মিলে যাওয়া তথ্য বসবে না।</p>
        <div class="bd-af-box">
            <div class="bd-af-box-head"><label class="bd-af-label" for="cpAfText">সঠিক তথ্য (NID / জন্ম সনদ)</label><button type="button" class="bd-af-paste" id="cpAfPaste"><span class="mi" aria-hidden="true">content_paste</span>পেস্ট</button></div>
            <textarea id="cpAfText" rows="6" placeholder="সঠিক তথ্য এখানে পেস্ট করুন"></textarea>
        </div>
        <div class="bd-modal-actions">
            <button type="button" class="bd-btn bd-btn-ghost" id="cpAutofillBack">বাতিল</button>
            <button type="button" class="bd-btn bd-btn-main" id="cpAutofillGo"><span class="mi" aria-hidden="true">bolt</span>অটো ফিল করুন</button>
        </div>
    </div>
</div>
<style>
.err-pop-overlay{position:fixed;inset:0;z-index:200;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(8,15,30,.5);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px)}
.err-pop-overlay[hidden]{display:none}
.err-pop{background:#fff;border:1px solid #e4e8f0;border-radius:16px;box-shadow:0 24px 60px rgba(2,8,23,.35),0 4px 16px rgba(2,8,23,.18);max-width:340px;width:100%;padding:22px 20px 18px;text-align:center;animation:errPopIn .2s ease}
@keyframes errPopIn{from{opacity:0;transform:scale(.96) translateY(8px)}to{opacity:1;transform:none}}
.err-pop-icon{display:grid;place-items:center;width:52px;height:52px;border-radius:50%;background:#fdecec;color:#dc2626;margin:0 auto 12px}
.err-pop-icon .mi{font-size:28px}
.err-pop-msg{margin:0 0 16px;font-size:14.5px;font-weight:600;line-height:1.55;color:#141a26}
.err-pop-btn{width:100%}
</style>
<script src="assets/bd-csrf.js?v=1"></script>
<script src="assets/claude-draft.js?v=7"></script>
<script src="assets/bdris-drafts.js?v=5"></script>
<script src="assets/user-villages.js?v=7"></script>
<script src="assets/paste-attach.js?v=1"></script>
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
    var otpSentClient = false;
    var otpPhoneClient = '';
    var pendingSave = false;
    var saveRetryCount = 0;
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
        cpScrollToPendingField();
    }
    if (errPopBtn) errPopBtn.addEventListener('click', closeErrPop);
    if (errPop) errPop.addEventListener('click', function (ev) { if (ev.target === errPop) closeErrPop(); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && errPop && !errPop.hidden) closeErrPop(); });

    function setAlert(type, msg, scroll, fieldErrors) {
        if (!alertBox) return;
        if (type === 'error') {
            // Form-level errors go to the popup, never the top banner;
            // the offending fields are marked and scrolled to on close.
            alertBox.textContent = '';
            if (msg) {
                if (fieldErrors && Object.keys(fieldErrors).length) cpShowFieldErrors(fieldErrors);
                else { var gf = cpGuessField(msg); if (gf) cpShowFieldError(gf, msg); }
                showErrPop(msg);
            }
            return;
        }
        if (type === 'success' && msg) { alertBox.textContent = ''; cpToast(msg); return; }
        alertBox.textContent = '';
        if (!msg) return;
        var d = document.createElement('div');
        d.className = 'alert' + (type === 'success' ? ' ok' : (type === 'info' ? ' info' : ''));
        d.textContent = msg;
        alertBox.appendChild(d);
    }

    var cpSaveRevertTimer = 0;
    function setSave(cls, msg) {
        clearTimeout(cpSaveRevertTimer);
        var text = msg || (cls === 'saving' ? 'সংরক্ষণ হচ্ছে…' : (cls === 'saved' ? 'অটো-সেভ হয়েছে' : (cls === 'error' ? 'সংরক্ষণ ব্যর্থ' : 'অটো-সেভ চালু')));
        ['', '2'].forEach(function (sfx) {
            var chip = document.getElementById('cpSaveState' + sfx);
            if (!chip) return;
            chip.className = 'bd-save-chip' + (cls === 'saved' ? ' is-saved' : (cls === 'saving' ? ' is-saving' : (cls === 'error' ? ' is-error' : '')));
            var t = document.getElementById('cpSaveText' + sfx);
            if (t) t.textContent = text;
            var ic = document.getElementById('cpSaveIcon' + sfx);
            if (ic) ic.textContent = cls === 'saving' ? 'sync' : (cls === 'error' ? 'error' : (cls === 'saved' ? 'check_circle' : 'cloud_done'));
        });
        if (cls === 'saved') cpSaveRevertTimer = setTimeout(function () { setSave('idle'); }, 4000);
    }
    var cpToastTimer = 0;
    function cpToast(msg, bad) {
        var t = document.getElementById('cpToast');
        if (!t) return;
        t.textContent = msg;
        t.className = 'toast show' + (bad ? ' bad' : '');
        clearTimeout(cpToastTimer);
        cpToastTimer = setTimeout(function () { t.className = 'toast'; }, bad ? 5200 : 3500);
    }
    // Field-level errors (birth-form pattern): red border + message
    // under the field; scroll/focus to the first one. When the error
    // popup is up, the scroll waits until it closes.
    var cpPendingField = null;
    function cpFieldEl(name) { return form ? form.querySelector('[name="' + name + '"]') : null; }
    function cpClearFieldErrors() {
        document.querySelectorAll('#cpForm .field-err').forEach(function (n) { n.remove(); });
        document.querySelectorAll('#cpForm .is-invalid').forEach(function (n) {
            n.classList.remove('is-invalid');
            n.removeAttribute('aria-invalid');
            n.removeAttribute('aria-describedby');
        });
        cpPendingField = null;
    }
    function cpRevealSearchCard() {
        var card = document.getElementById('cpSearchCard');
        if (card && card.style.display === 'none') card.style.display = '';
    }
    function cpShowFieldError(name, msg) {
        var el = cpFieldEl(name);
        if (!el) return false;
        // Never mark a hidden input: search fields reveal their card,
        // the gender select marks its pills, the declaration (hidden
        // by design) marks the submit area, attachments mark the picker.
        var focusEl = el;
        var anchor = el;
        if (name === 'brn' || name === 'dob' || name === 'captchaAns') cpRevealSearchCard();
        if (name === 'correctedGender') {
            var picker = document.querySelector('.bd-gender-picker');
            if (picker) {
                picker.classList.add('is-invalid');
                anchor = picker;
                focusEl = picker.querySelector('.bd-gender-opt.is-on') || picker.querySelector('.bd-gender-opt') || el;
            }
        } else if (name === 'declaration') {
            anchor = document.getElementById('cpSubmitBtn') || el;
            focusEl = anchor;
        } else if (name === 'attachmentType') {
            var pick = document.getElementById('cpFilePickBtn');
            if (pick) { pick.classList.add('is-invalid'); focusEl = pick; }
            el.classList.add('is-invalid');
        } else {
            el.classList.add('is-invalid');
        }
        el.setAttribute('aria-invalid', 'true');
        var errId = 'cp-err-' + name;
        var old = document.getElementById(errId);
        if (old) old.remove();
        var n = document.createElement('small');
        n.className = 'field-err';
        n.id = errId;
        n.setAttribute('data-for', name);
        n.setAttribute('role', 'alert');
        var ic = document.createElement('span');
        ic.className = 'mi';
        ic.setAttribute('aria-hidden', 'true');
        ic.textContent = 'error';
        n.appendChild(ic);
        n.appendChild(document.createTextNode(msg));
        if (anchor.parentNode) anchor.insertAdjacentElement('afterend', n);
        el.setAttribute('aria-describedby', errId);
        if (focusEl !== el && focusEl.setAttribute) focusEl.setAttribute('aria-describedby', errId);
        if (!cpPendingField) cpPendingField = focusEl;
        return true;
    }
    function cpShowFieldErrors(map) {
        if (!map || !form) return;
        // DOM order decides the first field scrolled to/focused.
        var names = Object.keys(map).sort(function (a, b) {
            var ea = cpFieldEl(a), eb = cpFieldEl(b);
            if (!ea || !eb) return ea ? -1 : 1;
            return (ea.compareDocumentPosition(eb) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
        });
        cpPendingField = null;
        names.forEach(function (name) { cpShowFieldError(name, map[name]); });
    }
    function cpScrollToPendingField() {
        var el = cpPendingField;
        cpPendingField = null;
        if (!el || !document.contains(el)) return;
        try { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}
        setTimeout(function () { try { el.focus({ preventScroll: true }); } catch (e) {} }, 300);
    }
    function cpGuessField(msg) {
        var m = String(msg || '');
        var map = [
            [/আবেদনকারীর জন্ম নিবন্ধন/i, 'applicantBrn'], [/আবেদনকারীর নাম/i, 'applicantName'],
            [/আবেদনকারীর জন্ম তারিখ/i, 'applicantDob'], [/আবেদনকারীর জাতীয়/i, 'applicantNid'],
            [/সংশোধিত জন্ম তারিখ/i, 'correctedDob'], [/সংশোধিত লিঙ্গ/i, 'correctedGender'],
            [/কততম সন্তান/i, 'correctedThChild'], [/জাতীয় পরিচয়পত্র নম্বর সঠিকভাবে/i, 'correctedNid'],
            [/সম্পর্ক নির্বাচন/i, 'relation'], [/কার্যালয় শুধু|সঠিক কার্যালয়/i, 'office'],
            [/ওয়ার্ড ও গ্রাম/i, 'birthPlaceVillage'], [/ঠিকানার ওয়ার্ড/i, 'birthPlaceWard'],
            [/গ্রাম\/এলাকা/i, 'birthPlaceVillage'], [/পোস্ট কোড/i, 'addrPostCode'],
            [/মোবাইল/i, 'phone'], [/ইমেইল/i, 'email'], [/OTP|ওটিপি/i, 'otp'],
            [/ক্যাপচা|captcha/i, 'captchaAns'], [/সংযুক্তি/i, 'attachmentType'],
            [/ঘোষণা/i, 'declaration'], [/জন্ম তারিখ/i, 'dob'], [/জন্ম নিবন্ধন নম্বর|BRN/i, 'brn']
        ];
        for (var i = 0; i < map.length; i++) if (map[i][0].test(m)) return map[i][1];
        return '';
    }

    // ── Gender pills (inline text options; the clipped select holds
    // the value, exactly like the birth form) ──
    var CP_GENDER_LABELS = { MALE: 'পুরুষ', FEMALE: 'মহিলা', THIRD_GENDER: 'তৃতীয় লিঙ্গ' };
    function syncGenderPills() {
        var sel = document.getElementById('cpCorrectedGender');
        document.querySelectorAll('.bd-gender-opt[data-gender]').forEach(function (b) {
            var on = !!sel && sel.value === b.getAttribute('data-gender');
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
    }
    function bindGenderPills() {
        var sel = document.getElementById('cpCorrectedGender');
        if (!sel) return;
        document.querySelectorAll('.bd-gender-opt[data-gender]').forEach(function (b) {
            b.addEventListener('click', function () {
                if (busy || b.disabled) return;
                var g = b.getAttribute('data-gender');
                sel.value = sel.value === g ? '' : g;
                syncGenderPills();
                var picker = document.querySelector('.bd-gender-picker');
                if (picker) picker.classList.remove('is-invalid');
                var err = document.getElementById('cp-err-correctedGender');
                if (err) err.remove();
                sel.dispatchEvent(new Event('change', { bubbles: true }));
                buildReview();
            });
        });
        sel.addEventListener('change', syncGenderPills);
        syncGenderPills();
    }

    // ── Review grid + the no-change guard ──
    // A row counts as a change only when the wanted value is filled
    // AND differs from the record's current value (the server blocks
    // a fully empty correction; this guard also blocks values that
    // merely repeat the current ones).
    function cpNormVal(s) {
        return String(s || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\s+/g, ' ').trim().toLowerCase();
    }
    function cpNormDate(s) {
        var d = String(s || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\D/g, '');
        if (d.length === 8) return d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
        return cpNormVal(s);
    }
    var CP_GUARDED_FIELDS = ['correctedGender', 'correctedNationality', 'correctedFatherNationality', 'correctedMotherNationality'];
    var CP_NATIONALITY_FIELDS = ['correctedNationality', 'correctedFatherNationality', 'correctedMotherNationality'];
    function cpNatNorm(v) {
        var t = String(v || '').trim();
        if (t === '1' || t === 'বাংলাদেশী' || t === 'বাংলাদেশি' || t === 'বাংলাদেশ' || t.toLowerCase() === 'bangladeshi' || t.toLowerCase() === 'bangladesh') return '1';
        return cpNormVal(t);
    }
    function cpNatLabel(v) { return cpNatNorm(v) === '1' ? 'বাংলাদেশী' : String(v || ''); }
    // Show the 'এটা সত্যিই সংশোধন' tick only while a guarded field
    // is filled and the current record value is unknown — the
    // exact state where the server excludes it without the tick.
    function syncGuardedConfirms() {
        if (!form) return;
        CP_GUARDED_FIELDS.forEach(function (field) {
            var label = form.querySelector('[data-confirm-for="' + field + '"]');
            var row = form.querySelector('.cp-drow[data-field="' + field + '"]');
            var el = form.querySelector('[name="' + field + '"]');
            if (!label || !row || !el) return;
            var current = row.getAttribute('data-current') || '';
            label.hidden = !(String(el.value || '').trim() !== '' && current === '');
        });
    }
    function collectChanges() {
        var out = [];
        if (!form) return out;
        document.querySelectorAll('.cp-drow').forEach(function (row) {
            var field = row.getAttribute('data-field');
            var el = form.querySelector('[name="' + field + '"]');
            if (!el) return;
            var raw = String(el.value || '');
            if (!raw.trim()) return;
            var current = row.getAttribute('data-current') || '';
            var isGender = field === 'correctedGender';
            var isDate = field === 'correctedDob';
            var isNat = CP_NATIONALITY_FIELDS.indexOf(field) !== -1;
            var curNorm = isGender ? (row.getAttribute('data-current-code') || '') : (isDate ? cpNormDate(current) : (isNat ? cpNatNorm(current) : cpNormVal(current)));
            var newNorm = isGender ? raw : (isDate ? cpNormDate(raw) : (isNat ? cpNatNorm(raw) : cpNormVal(raw)));
            var excluded = false;
            if (CP_GUARDED_FIELDS.indexOf(field) !== -1 && current === '') {
                var tick = form.querySelector('[name="confirm_' + field + '"]');
                excluded = !(tick && tick.checked);
            }
            out.push({
                label: row.getAttribute('data-label') || '',
                current: current,
                wanted: isGender ? (CP_GENDER_LABELS[raw] || raw) : (isNat ? cpNatLabel(raw) : raw),
                changed: !excluded && newNorm !== curNorm,
                excluded: excluded
            });
        });
        // Address: choosing a ward/village (or typing the manual
        // address for other offices) is an address correction — but
        // only a real change vs the record's current address counts,
        // so re-picking the same ward/village is not a false change.
        var ward = document.getElementById('birthPlaceWard');
        var village = document.getElementById('birthPlaceVillage');
        var mv = document.getElementById('addrVillageBn');
        var manual = ['addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn'].some(function (id) {
            var e = document.getElementById(id);
            return e && !e.disabled && String(e.value || '').trim() !== '';
        });
        if ((ward && ward.value) || (village && village.value) || manual) {
            var parts = [];
            var wardNo = '';
            if (ward && ward.value && ward.selectedIndex > 0) {
                parts.push(ward.options[ward.selectedIndex].textContent);
                wardNo = String(ward.options[ward.selectedIndex].getAttribute('data-no') || '');
            }
            var villageName = '';
            if (!manual && village && village.value && village.selectedIndex > 0) {
                villageName = village.options[village.selectedIndex].textContent.trim();
                parts.push(villageName);
            }
            if (manual && mv && String(mv.value || '').trim()) {
                villageName = mv.value.trim();
                parts.push(villageName);
                var mp = document.getElementById('addrPostBn');
                if (mp && String(mp.value || '').trim()) parts.push(mp.value.trim());
            }
            var reviewCard = document.getElementById('cpReviewCard');
            var currentAddr = reviewCard ? (reviewCard.getAttribute('data-current-address') || '') : '';
            var changed = true;
            if (currentAddr) {
                var curNorm = cpNormVal(currentAddr);
                var wardMatch = currentAddr.match(/ওয়ার্ড[^0-9০-৯]*([0-9০-৯]+)/);
                var curWard = wardMatch ? cpNormVal(wardMatch[1]) : '';
                var villageSame = !villageName || curNorm.indexOf(cpNormVal(villageName)) !== -1;
                var wardSame = !wardNo || !curWard || curWard === cpNormVal(wardNo);
                changed = !(villageSame && wardSame && (villageName || wardNo));
            }
            out.push({ label: 'ঠিকানা', current: currentAddr, wanted: parts.join(' · '), changed: changed });
        }
        return out;
    }
    function cpAnyChange() {
        return collectChanges().some(function (c) { return c.changed; });
    }
    function rvCell(cls, text) {
        var s = document.createElement('span');
        s.className = cls;
        s.textContent = text;
        return s;
    }
    function reviewGridEl(changes) {
        var grid = document.createElement('div');
        grid.className = 'cp-review-grid';
        [['label', 'কি তথ্য'], ['history', 'বর্তমান'], ['edit_note', 'চাহিত সংশোধিত তথ্য']].forEach(function (h) {
            var s = document.createElement('span');
            s.className = 'cp-rv-head';
            s.innerHTML = '<span class="mi" aria-hidden="true">' + h[0] + '</span>' + h[1];
            grid.appendChild(s);
        });
        changes.forEach(function (c) {
            grid.appendChild(rvCell('cp-rv-field', c.label));
            grid.appendChild(rvCell('cp-rv-cur', c.current !== '' ? c.current : '—'));
            var want = rvCell('cp-rv-want' + (c.excluded ? ' cp-rv-excluded' : ''), c.wanted);
            if (c.excluded) {
                var note = document.createElement('span');
                note.className = 'cp-rv-note';
                note.textContent = 'বাদ যাবে — সত্যিই সংশোধন হলে টিক দিন';
                want.appendChild(note);
            }
            grid.appendChild(want);
        });
        return grid;
    }
    function buildReview() {
        syncGuardedConfirms();
        var host = document.getElementById('cpReviewGrid');
        if (!host) return;
        var changes = collectChanges().filter(function (c) { return c.changed || c.excluded; });
        var empty = document.getElementById('cpReviewEmpty');
        host.innerHTML = reviewGridEl(changes).innerHTML;
        host.style.display = changes.length ? '' : 'none';
        if (empty) empty.style.display = changes.length ? 'none' : '';
    }

    // ── Confirm popup before the final submit (same rule as the
    // birth form: only its own buttons close it) ──
    var confirmPop = document.getElementById('cpConfirmPop');
    var confirmReview = document.getElementById('cpConfirmReview');
    var confirmGo = document.getElementById('cpConfirmGo');
    var confirmBack = document.getElementById('cpConfirmBack');
    var confirmProceed = null;
    function openCpConfirm(proceed, opts) {
        opts = opts || {};
        if (!confirmPop || !confirmReview) { proceed(); return; }
        var title = document.getElementById('cpConfirmTitle');
        var body = document.getElementById('cpConfirmBody');
        var goLabel = document.getElementById('cpConfirmGoLabel');
        if (title) title.textContent = opts.title || 'জমা দেওয়ার আগে আবার মিলিয়ে নিন';
        if (goLabel) goLabel.textContent = opts.goLabel || 'নিশ্চিত করে জমা দিন';
        confirmReview.innerHTML = '';
        if (opts.body) {
            confirmReview.hidden = true;
            if (body) { body.textContent = opts.body; body.hidden = false; }
        } else {
            confirmReview.hidden = false;
            if (body) body.hidden = true;
            confirmReview.appendChild(reviewGridEl(collectChanges().filter(function (c) { return c.changed || c.excluded; })));
        }
        confirmProceed = proceed;
        confirmPop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (confirmGo) confirmGo.focus();
    }
    function closeCpConfirm() {
        if (!confirmPop) return;
        confirmPop.hidden = true;
        document.body.style.overflow = '';
        confirmProceed = null;
    }
    if (confirmBack) confirmBack.addEventListener('click', closeCpConfirm);
    if (confirmGo) confirmGo.addEventListener('click', function () {
        var p = confirmProceed;
        closeCpConfirm();
        if (p) p();
    });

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

    function resetOtpUi(warn) {
        if (!otpSentClient) return;
        otpSentClient = false;
        otpPhoneClient = '';
        var box = document.getElementById('cpOtpBox');
        var notice = document.getElementById('cpOtpNotice');
        var label = document.getElementById('cpSendOtpLabel');
        if (box) box.style.display = 'none';
        if (notice) {
            notice.style.display = '';
            notice.innerHTML = '<strong>OTP বাতিল হয়েছে।</strong> তথ্য বদলানো হয়েছে — আবার <strong>OTP পাঠান</strong> বাটনে ক্লিক করুন।';
        }
        if (label) label.textContent = 'OTP পাঠান';
        var otp = form && form.querySelector('input[name="otp"]');
        if (otp) otp.value = '';
        if (warn) cpToast(warn, true);
    }
    function applyOtp(j) {
        if (!j || !j.otp_sent) return;
        otpSentClient = true;
        var phoneEl = form && form.querySelector('input[name="phone"]');
        otpPhoneClient = phoneEl ? cpDigits(phoneEl.value) : '';
        var box = document.getElementById('cpOtpBox');
        var notice = document.getElementById('cpOtpNotice');
        var phone = document.getElementById('cpOtpPhone');
        var time = document.getElementById('cpOtpTime');
        if (box) box.style.display = '';
        if (notice) notice.style.display = 'none';
        var sendLabel = document.getElementById('cpSendOtpLabel');
        if (sendLabel) sendLabel.textContent = 'আবার OTP পাঠান';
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
            var err = new Error((j && j.message) || 'অনুরোধ ব্যর্থ হয়েছে');
            err.data = j || {};
            throw err;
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
                    var uerr = new Error((j && j.message) || 'আপলোড ব্যর্থ হয়েছে');
                    uerr.data = j || {};
                    reject(uerr);
                    return;
                }
                resolve(j);
            });
            xhr.addEventListener('error', function () { reject(new Error('সংযোগে সমস্যা হয়েছে')); });
            xhr.addEventListener('abort', function () { reject(new Error('আপলোড বাতিল হয়েছে')); });
            xhr.send(fd);
        });
    }

    var cpBusyBtn = null;
    var cpLockedEls = [];
    var cpLockActive = false;
    function lock(on, btn) {
        busy = on;
        cpLockActive = on;
        if (on && btn && btn.classList) {
            cpBusyBtn = btn;
            if (!btn.dataset.old) btn.dataset.old = btn.innerHTML;
            btn.innerHTML = '<span>অপেক্ষা করুন…</span>';
            btn.classList.add('btn-busy');
            btn.setAttribute('aria-busy', 'true');
        }
        if (!on && cpBusyBtn) {
            if (document.contains(cpBusyBtn) && cpBusyBtn.dataset.old) {
                cpBusyBtn.innerHTML = cpBusyBtn.dataset.old;
                delete cpBusyBtn.dataset.old;
            }
            cpBusyBtn.classList.remove('btn-busy');
            cpBusyBtn.removeAttribute('aria-busy');
            cpBusyBtn = null;
        }
        if (on) {
            cpLockedEls = [];
            var scope = form || document;
            scope.querySelectorAll('input:not([type="hidden"]), select, textarea, button').forEach(function (el) {
                cpLockedEls.push({ el: el, was: !!el.disabled });
                el.disabled = true;
            });
            document.querySelectorAll('[data-cp-restart], [data-cp-boot-retry], [data-cp-captcha-refresh]').forEach(function (el) {
                cpLockedEls.push({ el: el, was: !!el.disabled });
                el.disabled = true;
                el.setAttribute('aria-disabled', 'true');
                el.classList.add('cp-locked');
            });
            var pick = document.getElementById('cpFilePickBtn');
            if (pick) { pick.classList.add('cp-locked'); pick.setAttribute('aria-disabled', 'true'); }
        } else {
            cpLockedEls.forEach(function (item) {
                if (!document.contains(item.el)) return;
                item.el.disabled = item.was;
                item.el.removeAttribute('aria-disabled');
                item.el.classList.remove('cp-locked');
            });
            cpLockedEls = [];
            var pick2 = document.getElementById('cpFilePickBtn');
            if (pick2) { pick2.classList.remove('cp-locked'); pick2.removeAttribute('aria-disabled'); }
            if (form) applyAddressMode();
        }
        if (form) form.setAttribute('aria-busy', on ? 'true' : 'false');
        if (!on && pendingSave) { pendingSave = false; scheduleSave(); }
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
        } finally {
            document.querySelectorAll('[data-cp-restart]').forEach(function (a) {
                delete a.dataset.busy;
                a.classList.remove('is-nav-loading');
                a.removeAttribute('aria-busy');
                a.disabled = false;
            });
        }
    }

    function bindLinks() {
        document.querySelectorAll('[data-cp-restart]').forEach(function (a) {
            a.addEventListener('click', function (ev) {
                ev.preventDefault();
                if (busy || a.dataset.busy) return;
                openCpConfirm(function () {
                    a.dataset.busy = '1';
                    a.disabled = true;
                    a.classList.add('is-nav-loading');
                    a.setAttribute('aria-busy', 'true');
                    restartApp();
                }, {
                    title: 'ব্রাউজার খসড়া মুছবেন?',
                    body: 'এই ব্রাউজারের খসড়া ও সার্চ করা রেকর্ড মুছে নতুন ফর্ম খুলবে। সার্ভারের খসড়া মুছবে না — সেটি মুছতে খসড়া পেজে যান। এগিয়ে যাবেন?',
                    goLabel: 'হ্যাঁ, মুছে ফেলুন'
                });
            });
        });
        document.querySelectorAll('[data-cp-boot-retry], [data-cp-captcha-refresh]').forEach(function (b) {
            b.addEventListener('click', function () { refreshCaptcha(b); });
        });
    }

    async function refreshCaptcha(btn) {
        if (busy) return;
        setAlert('', '');
        cpClearFieldErrors();
        lock(true, btn);
        try {
            var j = await post('refresh_captcha', new FormData());
            var img = document.getElementById('cpCaptchaImg');
            if (j.captcha && img) {
                applyCaptcha(j);
                lock(false);
                cpToast('নতুন ক্যাপচা এসেছে');
            } else {
                // Captcha markup was missing entirely: swap in the
                // fresh page (state/draft preserved server-side).
                await refreshApp(pageUrl);
            }
        } catch (e) {
            lock(false);
            setAlert('error', e.message || 'ক্যাপচা আনা যায়নি', false, e.data && e.data.field_errors);
        }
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
        var wardSel = document.getElementById('birthPlaceWard');
        if (village) village.disabled = !balua || !(wardSel && wardSel.value);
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
            sel.disabled = true;
            sel.setAttribute('aria-busy', 'true');
            setSave('saving', 'সংরক্ষণ হচ্ছে…');
            if (otpSentClient) resetOtpUi('কার্যালয় বদলানো হয়েছে — আবার OTP পাঠান');
            post('set_default_office', fd).then(function (j) {
                setSave('saved', 'ডিফল্ট কার্যালয় সংরক্ষিত');
                cpToast('ডিফল্ট কার্যালয় সংরক্ষিত হয়েছে');
                if (j && j.otp_reset) resetOtpUi('কার্যালয় বদলানো হয়েছে — আবার OTP পাঠান');
            }).catch(function (e) {
                setSave('error', 'সংরক্ষণ ব্যর্থ');
                setAlert('error', e.message || 'কার্যালয় সংরক্ষণ ব্যর্থ', false, e.data && e.data.field_errors);
            }).finally(function () {
                if (!cpLockActive) sel.disabled = false;
                sel.removeAttribute('aria-busy');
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
        var card = document.getElementById('cpApplicantCard');
        var inputs = [n, b, d].filter(Boolean);
        inputs.forEach(function (e) { e.disabled = true; });
        if (card) card.setAttribute('aria-busy', 'true');
        setSave('saving', 'আবেদনকারী সংরক্ষণ হচ্ছে…');
        var p = post('set_default_applicant', fd).then(function (j) {
            setSave('saved', 'ডিফল্ট আবেদনকারী সংরক্ষিত');
            if (j && j.otp_reset) resetOtpUi('আবেদনকারী বদলানো হয়েছে — আবার OTP পাঠান');
        }).catch(function (e) {
            applicantDirty = true;
            setSave('error', 'সংরক্ষণ ব্যর্থ');
            throw e;
        }).finally(function () {
            if (!cpLockActive) inputs.forEach(function (e) { e.disabled = false; });
            if (card) card.removeAttribute('aria-busy');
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
                if (otpSentClient) resetOtpUi('আবেদনকারী বদলানো হয়েছে — আবার OTP পাঠান');
                saveApplicantDefault().catch(function (err) {
                    setAlert('error', err.message || 'আবেদনকারী সংরক্ষণ ব্যর্থ', false, err.data && err.data.field_errors);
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

    /* Clipboard paste (2026-12-22): pasted file goes into the
       selected attachment type through the same picker path
       (preview + validation + upload). Multiple files queue
       one by one; same type appends, never overwrites. */
    async function pasteFiles(files) {
        if (!files || !files.length || !attachmentFile) return;
        if (!hasSearch) { setAlert('error', 'প্রথমে জন্ম তথ্য সার্চ করুন'); cpToast('প্রথমে জন্ম তথ্য সার্চ করুন', true); return; }
        var sel = form ? form.querySelector('select[name="attachmentType"]') : null;
        var typeName = sel && sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].textContent.trim() : '';
        for (var i = 0; i < files.length; i++) {
            var guard = 0;
            while (busy && guard++ < 100) await new Promise(function (r) { setTimeout(r, 200); });
            if (busy) { cpToast('আগের আপলোড শেষ হয়নি — একটু পরে আবার পেস্ট করুন', true); return; }
            resetUploadProgress();
            if (!BdPaste.intoInput(attachmentFile, files[i])) {
                cpToast('এই ব্রাউজারে পেস্ট চলবে না — আপলোড বাটনে ফাইল বাছুন', true);
                return;
            }
            if (typeName) cpToast('পেস্ট হচ্ছে — ' + typeName);
        }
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
        cpClearFieldErrors();
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        var pickBtn = document.getElementById('cpFilePickBtn');
        if (pickBtn) pickBtn.classList.add('is-loading');
        var uploadFd = new FormData(form);
        lock(true);
        if (uploadBox) uploadBox.setAttribute('aria-live', 'polite');
        setUploadProgress(0, 'আপলোড হচ্ছে…');
        try {
            var j = await uploadPost('upload', uploadFd);
            setUploadProgress(100, 'আপলোড সম্পন্ন');
            uploadHideTimer = setTimeout(resetUploadProgress, 1400);
            setAlert('success', j.message || 'সংযুক্তি আপলোড হয়েছে', false);
            setSave('saved', 'সংরক্ষিত');
            applyAttachments(j.attachments_html);
        } catch (e) {
            setUploadProgress(0, e.message || 'আপলোড ব্যর্থ হয়েছে', 'error');
            setAlert('error', e.message || 'আপলোড ব্যর্থ হয়েছে', false, e.data && e.data.field_errors);
            setSave('error', 'সংরক্ষণ ব্যর্থ');
            attachmentFile.value = '';
            clearPreview();
            syncFileName();
        } finally {
            if (pickBtn) pickBtn.classList.remove('is-loading');
            lock(false);
        }
    }

    async function onSubmit(ev) {
        ev.preventDefault();
        if (busy || !form) return;
        var action = ev.submitter && ev.submitter.name === 'cp_action' ? ev.submitter.value : (hasSearch ? 'submit' : 'search');
        cpClearFieldErrors();
        if (!cpPreValidate(action)) return;
        if (action === 'validate' || action === 'send_otp' || action === 'submit') {
            // Owner's guard: nothing actually changed vs the record
            // → no submission, just the popup.
            if (!cpAnyChange()) {
                showErrPop('কোনো তথ্য বদলানো হয়নি');
                return;
            }
        }
        if (action === 'submit') {
            var sb = ev.submitter; openCpConfirm(function () { runAction('submit', sb); });
            return;
        }
        runAction(action, ev.submitter);
    }

    function cpVal(name) { var e = cpFieldEl(name); return e ? String(e.value || '').trim() : ''; }
    function cpDigits(v) { return String(v || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/\D/g, ''); }
    /* Search BRN/DOB + corrected DOB: Bangla digits auto-convert to
       English while typing/pasting (same logic as birth form). Capture
       phase + delegation so it survives refreshApp swaps and draft-save
       / review listeners read the converted value. */
    if (!window.__cpDigitConvert) {
        window.__cpDigitConvert = true;
        document.addEventListener('input', function (ev) {
            var e = ev.target;
            if (!e || !e.name) return;
            var v = null;
            var en = String(e.value || '').replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); });
            if (e.name === 'brn') v = en.replace(/[\s-]/g, '');
            else if (e.name === 'dob' || e.name === 'correctedDob') v = en.replace(/[-.]/g, '/');
            if (v !== null && v !== e.value) {
                var pos = e.selectionStart;
                e.value = v;
                try { var p = Math.min(v.length, pos == null ? v.length : pos); e.setSelectionRange(p, p); } catch (_) {}
            }
        }, true);
    }
    function cpPreValidate(action) {
        var bad = function (name, msg) { cpShowFieldError(name, msg); cpToast(msg, true); cpScrollToPendingField(); return false; };
        if (action === 'search') {
            if (cpDigits(cpVal('brn')).length !== 17) return bad('brn', '১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন');
            if (cpDigits(cpVal('dob')).length !== 8) return bad('dob', 'জন্ম তারিখ DD/MM/YYYY আকারে দিন');
            if (!cpVal('captchaAns')) return bad('captchaAns', 'ক্যাপচা কোড দিন');
            return true;
        }
        if (action === 'validate' || action === 'send_otp' || action === 'submit') {
            // Applicant BRN first — it is the identity key.
            var relation = cpVal('relation');
            if (relation !== 'SELF' && cpDigits(cpVal('applicantBrn')).length !== 17) return bad('applicantBrn', 'আবেদনকারীর জন্ম নিবন্ধন নম্বর ১৭ ডিজিটের হতে হবে');
            if (!cpVal('applicantName')) return bad('applicantName', 'আবেদনকারীর নাম (English) দিন');
            if (relation !== 'SELF' && cpDigits(cpVal('applicantDob')).length !== 8) return bad('applicantDob', 'আবেদনকারীর জন্ম তারিখ DD/MM/YYYY আকারে দিন');
            if (cpVal('applicantNid') && (cpDigits(cpVal('applicantNid')).length < 10 || cpDigits(cpVal('applicantNid')).length > 17)) return bad('applicantNid', 'আবেদনকারীর জাতীয় পরিচয়পত্র নম্বর সঠিক নয়');
            if (cpVal('correctedDob') && cpDigits(cpVal('correctedDob')).length !== 8) return bad('correctedDob', 'সংশোধিত জন্ম তারিখ DD/MM/YYYY আকারে দিন');
            if (cpVal('correctedGender') && !CP_GENDER_LABELS[cpVal('correctedGender')]) return bad('correctedGender', 'সংশোধিত লিঙ্গ সঠিকভাবে নির্বাচন করুন');
            if (cpVal('correctedThChild')) {
                var th = parseInt(cpDigits(cpVal('correctedThChild')), 10);
                if (!th || th < 1 || th > 15) return bad('correctedThChild', 'পিতা-মাতার কততম সন্তান ১ থেকে ১৫ এর মধ্যে দিন');
            }
            if (cpVal('correctedNid') && (cpDigits(cpVal('correctedNid')).length < 10 || cpDigits(cpVal('correctedNid')).length > 17)) return bad('correctedNid', 'জাতীয় পরিচয়পত্র নম্বর সঠিকভাবে দিন');
            var officeEl = document.getElementById('cpOfficeSelect');
            if (officeEl && !officeEl.value) return bad('office', 'কার্যালয় নির্বাচন করুন');
            var wardEl = document.getElementById('birthPlaceWard');
            var villageEl = document.getElementById('birthPlaceVillage');
            var manualIds = ['addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn'];
            var manualAny = manualIds.some(function (id) { var e = cpFieldEl(id); return e && !e.disabled && cpVal(id); });
            if (wardEl && wardEl.value && isBaluaOfficeSelected() && villageEl && !villageEl.value) return bad('birthPlaceVillage', 'ঠিকানার গ্রাম/এলাকা নির্বাচন করুন');
            if (manualAny || (wardEl && wardEl.value && !isBaluaOfficeSelected())) {
                for (var i = 0; i < manualIds.length; i++) {
                    var me = cpFieldEl(manualIds[i]);
                    if (me && !me.disabled && !cpVal(manualIds[i])) return bad(manualIds[i], 'ঠিকানার এই তথ্যটি দিন');
                }
                if (cpDigits(cpVal('addrPostCode')).length !== 4) return bad('addrPostCode', 'ডাকঘরের পোস্ট কোড (৪ ডিজিট) লিখুন');
            }
            if (cpDigits(cpVal('phone')).length !== 11) return bad('phone', 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন');
            if (cpVal('email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cpVal('email'))) return bad('email', 'ইমেইল ঠিকানা সঠিক নয়');
        }
        if (action === 'submit' && cpDigits(cpVal('otp')).length < 4) return bad('otp', 'OTP কোড দিন');
        return true;
    }
    async function runAction(action, btn) {
        if (busy || !form) return;
        setAlert('', '');
        cpClearFieldErrors();
        if (!cpPreValidate(action)) return;
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        busy = true;
        var navigating = false;
        try {
            if (action === 'validate' || action === 'send_otp' || action === 'submit') {
                await saveApplicantDefault();
            }
            // Capture the payload BEFORE locking: disabled controls
            // are excluded from FormData.
            var fd = new FormData(form);
            lock(true, btn);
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
                navigating = true;
                await refreshApp(pageUrl);
                return;
            }
            if (j.done) {
                // Ajax result swap (spinner stays until it lands);
                // full navigation only as the fallback.
                navigating = true;
                try {
                    await refreshApp(j.url || (pageUrl + '?done=1'));
                } catch (swapErr) {
                    window.location.href = j.url || (pageUrl + '?done=1');
                }
                return;
            }
            if (j.redirect) {
                navigating = true;
                await refreshApp(j.redirect);
                return;
            }
        } catch (e) {
            var data = e.data || {};
            if (data.attachments_html) applyAttachments(data.attachments_html);
            if (action === 'search') applyCaptcha(data.captcha ? data : { clear_captcha: true });
            setAlert('error', e.message || 'সংযোগে সমস্যা হয়েছে', false, data.field_errors);
            setSave('error', 'সংরক্ষণ ব্যর্থ');
            if (action === 'upload') setUploadProgress(0, e.message || 'আপলোড ব্যর্থ হয়েছে', 'error');
        } finally {
            if (!navigating) lock(false);
        }
    }

    function saveDraft() {
        if (!form) return;
        if (busy) { pendingSave = true; return; }
        var seq = ++saveSeq;
        var fd = new FormData(form);
        fd.delete('attachmentFile');
        fd.delete('otp');
        setSave('saving', 'সংরক্ষণ হচ্ছে…');
        post('autosave', fd).then(function (j) {
            if (seq !== saveSeq) return;
            saveRetryCount = 0;
            setSave('saved', 'অটো-সেভ হয়েছে');
            if (saveState) saveState.title = j.saved_at ? 'সংরক্ষিত · ' + j.saved_at : 'সংরক্ষিত';
        }).catch(function () {
            if (seq !== saveSeq) return;
            setSave('error', 'সংরক্ষণ ব্যর্থ — আবার চেষ্টা হবে');
            if (saveRetryCount < 3) {
                saveRetryCount++;
                setTimeout(saveDraft, 3000 * saveRetryCount);
            }
        });
    }

    function scheduleSave() {
        if (!form) return;
        if (busy) { pendingSave = true; return; }
        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(saveDraft, 900);
        if (window.BdDrafts) BdDrafts.saveSoon();
    }

    function bindResultActions() {
        document.querySelectorAll('[data-cp-result-action]').forEach(function (a) {
            if (a.dataset.cpBound) return;
            a.dataset.cpBound = '1';
            a.addEventListener('click', function () {
                a.classList.add('btn-busy', 'is-nav-loading');
                a.setAttribute('aria-busy', 'true');
            });
        });
        var btn = document.getElementById('bdCopyBtn');
        if (!btn || btn.dataset.cpBound) return;
        btn.dataset.cpBound = '1';
        var txt = document.getElementById('bdCopyBtnText');
        var icon = document.getElementById('bdCopyBtnIcon');
        var data = btn.getAttribute('data-copy-text') || '';
        function announce(msg, bad) {
            var t = document.getElementById('cpResultToast');
            var live = document.getElementById('cpResultLive');
            if (live) live.textContent = msg;
            if (t) { t.textContent = msg; t.className = 'toast show' + (bad ? ' bad' : ''); setTimeout(function () { t.className = 'toast'; }, 3500); }
        }
        function unlockCopy(delay) {
            setTimeout(function () {
                btn.disabled = false;
                btn.classList.remove('btn-busy', 'is-copied');
                btn.removeAttribute('aria-busy');
                if (icon) icon.textContent = 'content_copy';
                if (txt) txt.textContent = 'কপি করুন';
            }, delay);
        }
        function done() {
            btn.classList.remove('btn-busy');
            btn.classList.add('is-copied');
            if (icon) icon.textContent = 'check_circle';
            if (txt) txt.textContent = 'কপি হয়েছে';
            announce('কপি হয়েছে');
            unlockCopy(2200);
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = data;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(ta);
            if (ok) done();
            else { btn.classList.remove('btn-busy'); if (txt) txt.textContent = 'কপি করা যায়নি'; announce('কপি করা যায়নি', true); unlockCopy(2600); }
        }
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            btn.disabled = true;
            btn.classList.add('btn-busy');
            btn.setAttribute('aria-busy', 'true');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(data).then(done, fallback);
            } else {
                fallback();
            }
        });
    }

    /* cp-autofill:start — pure parser/mapping (no DOM), unit-tested in node.
       Parser duplicated from the birth form autofill (form.php). */
function afEnDigits(v){return String(v||'').replace(/[০-৯]/g,function(d){return String('০১২৩৪৫৬৭৮৯'.indexOf(d))})}
function afNormLabel(s){return String(s||'').replace(/[\u0332*_#]/g,'').replace(/\s+/g,' ').trim().toLowerCase()}
var AF_HEADINGS=['name','date of birth','dob',"father's name",'fathers name',"mother's name",'mothers name','nid','nid number','id no','brn','birth registration number','নাম','পিতার নাম','মাতার নাম','পিতা','মাতা','জন্ম তারিখ','জাতীয় পরিচয়পত্র নম্বর','জন্ম নিবন্ধন নম্বর','নম্বর'];
function afCleanLines(text){
 var out=[];
 String(text||'').split(/\r?\n/).forEach(function(raw){
  var line=String(raw||'').replace(/\u0332/g,'').trim();
  while(line.charAt(0)==='>')line=line.slice(1).trim();
  line=line.replace(/^\*+|\*+$/g,'').trim();
  if(!line)return;
  if(/^[-─—_=]{3,}$/.test(line))return;
  if(AF_HEADINGS.indexOf(afNormLabel(line))>=0)return;
  var colon=line.search(/[:：]/);
  if(colon>0&&colon<=34){
   var prefix=afNormLabel(line.slice(0,colon));
   if(AF_HEADINGS.indexOf(prefix)>=0)line=line.slice(colon+1).trim();
  }
  if(line)out.push(line);
 });
 return out;
}
function afParseDate(line){
 var m=afEnDigits(line).match(/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/);
 if(!m)return null;
 var d=Number(m[1]),mo=Number(m[2]),y=Number(m[3]);
 var dt=new Date(Date.UTC(y,mo-1,d));
 if(dt.getUTCFullYear()!==y||dt.getUTCMonth()!==mo-1||dt.getUTCDate()!==d)return 'invalid';
 function pad(n){return (n<10?'0':'')+n}
 return pad(d)+'/'+pad(mo)+'/'+y;
}
function afParse(text,label){
 var lines=afCleanLines(text);
 if(!lines.length)return null;
 var dob='',number='',dobIdx=-1,numIdx=-1,i,line,digits;
 for(i=0;i<lines.length;i++){
  line=lines[i];
  var pd=afParseDate(line);
  if(pd==='invalid')throw new Error(label+' ঘরে জন্ম তারিখ ঠিক নেই — DD/MM/YYYY আকারে দিন');
  if(pd&&dobIdx<0){dob=pd;dobIdx=i;continue}
  digits=afEnDigits(line).replace(/[\s\-]/g,'');
  if(/^\d+$/.test(digits)&&digits.length>=5){
   if([10,13,17].indexOf(digits.length)<0)throw new Error(label+' ঘরে নম্বর ঠিক নেই — ১০, ১৩ বা ১৭ ডিজিটের নম্বর দিন');
   if(numIdx<0){number=digits;numIdx=i}
  }
 }
 if(dobIdx<0&&numIdx<0)throw new Error(label+' ঘরের তথ্য বোঝা যায়নি — নাম, নম্বর ও জন্ম তারিখসহ পুরো তথ্য পেস্ট করুন');
 var anchor=Math.min(dobIdx<0?lines.length:dobIdx,numIdx<0?lines.length:numIdx);
 var lastAnchor=Math.max(dobIdx,numIdx);
 var nameLines=lines.slice(0,anchor);
 var rest=[];
 for(i=anchor;i<lines.length;i++){if(i!==dobIdx&&i!==numIdx)rest.push(lines[i])}
 if(nameLines.length<1||nameLines.length>2||rest.length>4)throw new Error(label+' ঘরের তথ্য বোঝা যায়নি — নাম, নম্বর ও জন্ম তারিখসহ পুরো তথ্য পেস্ট করুন');
 function splitPair(pair){
  var bn='',en='';
  pair.forEach(function(l){
   if(/[\u0980-\u09FF]/.test(l)){if(!bn)bn=l;else if(!en)en=l}
   else if(!en)en=l;else if(!bn)bn=l;
  });
  return{bn:bn,en:en};
 }
 var name=splitPair(nameLines);
 if(!name.bn&&!name.en)throw new Error(label+' ঘরে নাম পাওয়া যায়নি');
 var father=splitPair(rest.slice(0,2));
 var mother=splitPair(rest.slice(2,4));
 return{nameBn:name.bn,nameEn:name.en,number:number,dob:dob,
  fatherBn:father.bn,fatherEn:father.en,motherBn:mother.bn,motherEn:mother.en};
}
function cpAfNormVal(s){return String(s||'').replace(/[০-৯]/g,function(c){return '০১২৩৪৫৬৭৮৯'.indexOf(c)}).replace(/\s+/g,' ').trim().toLowerCase()}
function cpAfNormDate(s){var d=String(s||'').replace(/[০-৯]/g,function(c){return '০১২৩৪৫৬৭৮৯'.indexOf(c)}).replace(/\D/g,'');if(d.length===8)return d.slice(0,2)+'/'+d.slice(2,4)+'/'+d.slice(4);return cpAfNormVal(s)}
function cpAfBuildFields(p,currents){
 var cand=[['correctedNameBn',p.nameBn],['correctedNameEn',p.nameEn],['correctedDob',p.dob],['correctedFatherBn',p.fatherBn],['correctedFatherEn',p.fatherEn],['correctedMotherBn',p.motherBn],['correctedMotherEn',p.motherEn]];
 var fields={},notes=[],same=0;
 if(p.number){
  if(p.number.length===17)notes.push('১৭ ডিজিটের নম্বরটি জন্ম নিবন্ধন নম্বর ধরে বসানো হয়নি');
  else cand.push(['correctedNid',p.number]);
 }
 cand.forEach(function(c){
  var id=c[0],v=c[1];
  if(!v)return;
  var cur=(currents&&currents[id])||'';
  var a,b;
  if(id==='correctedDob'){a=cpAfNormDate(v);b=cpAfNormDate(cur)}
  else if(id==='correctedNid'){a=afEnDigits(v).replace(/\D/g,'');b=afEnDigits(cur).replace(/\D/g,'')}
  else{a=cpAfNormVal(v);b=cpAfNormVal(cur)}
  if(a===b){same++;return}
  fields[id]=v;
 });
 return{fields:fields,same:same,notes:notes};
}
    /* cp-autofill:end */

    // Correction autofill (after search only): paste the correct
    // NID/birth-cert info, fill only corrected fields that differ
    // from the current record. Popup markup lives outside #cpApp;
    // the button is re-created on refreshApp swaps, so bindCpAutofill
    // runs from init() and guards the static popup listeners.
    function bindCpAutofill() {
        var pop = document.getElementById('cpAutofillPop');
        var openBtn = document.getElementById('cpAutofillBtn');
        if (!pop) return;
        function openPop() {
            pop.hidden = false;
            document.body.style.overflow = 'hidden';
            var ta = document.getElementById('cpAfText');
            if (ta) setTimeout(function () { try { ta.focus(); } catch (e) {} }, 60);
        }
        function closePop() {
            pop.hidden = true;
            document.body.style.overflow = '';
            var b = document.getElementById('cpAutofillBtn');
            if (b) b.focus();
        }
        if (openBtn && !openBtn.dataset.cpAfBound) {
            openBtn.dataset.cpAfBound = '1';
            openBtn.addEventListener('click', function () { if (!busy) openPop(); });
        }
        if (pop.dataset.cpAfBound) return;
        pop.dataset.cpAfBound = '1';
        document.getElementById('cpAutofillBack').addEventListener('click', closePop);
        pop.addEventListener('click', function (ev) { if (ev.target === pop) closePop(); });
        document.addEventListener('keydown', function (ev) {
            if (pop.hidden) return;
            var err = document.getElementById('cpErrPop');
            if (err && !err.hidden) return;
            if (ev.key === 'Escape') { ev.preventDefault(); closePop(); }
        });
        document.getElementById('cpAfPaste').addEventListener('click', async function () {
            var ta = document.getElementById('cpAfText');
            if (!ta) return;
            try {
                var text = await navigator.clipboard.readText();
                if (text) { ta.value = text; ta.focus(); }
                else cpToast('ক্লিপবোর্ডে কিছু পাওয়া যায়নি — ঘরে চেপে ধরে পেস্ট করুন', true);
            } catch (e) {
                ta.focus();
                cpToast('পেস্ট করা যায়নি — ঘরে চেপে ধরে পেস্ট করুন', true);
            }
        });
        document.getElementById('cpAutofillGo').addEventListener('click', function () {
            var ta = document.getElementById('cpAfText');
            var text = ta ? ta.value.trim() : '';
            if (!text) { showErrPop('আগে সঠিক তথ্যটা পেস্ট করুন'); return; }
            var parsed;
            try { parsed = afParse(text, 'সঠিক তথ্য'); }
            catch (e) { showErrPop(e.message); return; }
            if (!parsed) { showErrPop('আগে সঠিক তথ্যটা পেস্ট করুন'); return; }
            var currents = {};
            document.querySelectorAll('.cp-drow').forEach(function (row) {
                currents[row.getAttribute('data-field')] = row.getAttribute('data-current') || '';
            });
            var built = cpAfBuildFields(parsed, currents);
            var ids = Object.keys(built.fields);
            if (!ids.length) {
                ta.value = '';
                closePop();
                cpToast('সব তথ্য বর্তমান রেকর্ডের সঙ্গেই মিলে গেছে — কোনো সংশোধন বসানো হয়নি' + (built.notes.length ? ' (' + built.notes.join(', ') + ')' : ''), true);
                return;
            }
            ids.forEach(function (id) {
                var el = form ? form.querySelector('[name="' + id + '"]') : null;
                if (!el) return;
                el.value = built.fields[id];
                el.classList.add('bd-af-filled');
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });
            ta.value = '';
            closePop();
            setTimeout(function () {
                ids.forEach(function (id) {
                    var el = form ? form.querySelector('[name="' + id + '"]') : null;
                    if (el) el.classList.remove('bd-af-filled');
                });
            }, 2600);
            function bnNum(n) { return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[Number(d)]; }); }
            var msg = bnNum(ids.length) + 'টি সংশোধনের ঘর অটো ফিল হয়েছে';
            if (built.same) msg += ' — ' + bnNum(built.same) + 'টি তথ্য বর্তমান রেকর্ডের সঙ্গে মিলে যাওয়ায় বসানো হয়নি';
            if (built.notes.length) msg += ' (' + built.notes.join(', ') + ')';
            cpToast(msg);
        });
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
        cpLockActive = false;
        cpLockedEls = [];
        cpBusyBtn = null;
        saveSeq = 0;
        bindLinks();
        if (!form) { bindResultActions(); return; }
        otpSentClient = form.getAttribute('data-otp-sent') === '1';
        otpPhoneClient = form.getAttribute('data-otp-phone') || '';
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
        var pasteBtn = document.getElementById('cpPasteBtn');
        if (pasteBtn && !pasteBtn.__bdPasteBound) {
            pasteBtn.__bdPasteBound = true;
            pasteBtn.addEventListener('click', function () {
                if (!window.BdPaste || busy) return;
                BdPaste.readClipboardFiles().then(function (files) { pasteFiles(files); })
                    .catch(function (e) { cpToast(e.message || 'পেস্ট করা যায়নি', true); });
            });
        }
        if (!window.__cpPasteBound) {
            window.__cpPasteBound = true;
            document.addEventListener('paste', function (ev) {
                if (!window.BdPaste || !form || !attachmentFile) return;
                var files = BdPaste.filesFromEvent(ev);
                if (!files.length) return;
                ev.preventDefault();
                pasteFiles(files);
            });
        }
        form.addEventListener('submit', onSubmit);
        form.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Enter') return;
            var t = ev.target;
            if (!t || t.tagName !== 'INPUT' || t.type === 'file') return;
            // Enter inside a field must never submit the correction;
            // only the search card treats Enter as "search".
            ev.preventDefault();
            var card = document.getElementById('cpSearchCard');
            if (card && card.contains(t) && card.style.display !== 'none') {
                var searchBtn = card.querySelector('button[value="search"]');
                if (searchBtn && !busy) searchBtn.click();
            }
        });
        var phoneEl = form.querySelector('input[name="phone"]');
        if (phoneEl) phoneEl.addEventListener('input', function () {
            if (otpSentClient && otpPhoneClient && cpDigits(phoneEl.value) !== otpPhoneClient) {
                resetOtpUi('মোবাইল নম্বর বদলানো হয়েছে — আবার OTP পাঠান');
            }
        });
        var relationEl = document.getElementById('cpRelation');
        if (relationEl) relationEl.addEventListener('change', function () {
            if (otpSentClient) resetOtpUi('সম্পর্ক বদলানো হয়েছে — আবার OTP পাঠান');
        });
        var pickBtn = document.getElementById('cpFilePickBtn');
        if (pickBtn && attachmentFile) {
            pickBtn.addEventListener('keydown', function (ev) {
                if (ev.key !== 'Enter' && ev.key !== ' ') return;
                ev.preventDefault();
                if (!busy && !attachmentFile.disabled) attachmentFile.click();
            });
            pickBtn.addEventListener('click', function (ev) {
                if (busy) ev.preventDefault();
            });
        }
        form.addEventListener('input', function (ev) { var t = ev.target; if (t && t.name) { var n = form.querySelector('.field-err[data-for="' + t.name + '"]'); if (n) n.remove(); t.classList.remove('is-invalid'); t.removeAttribute('aria-invalid'); } });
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
        bindGenderPills();
        bindCpAutofill();
        buildReview();
        form.addEventListener('input', buildReview);
        form.addEventListener('change', buildReview);
        var reBtn = document.getElementById('cpReSearchBtn');
        if (reBtn) reBtn.addEventListener('click', function () {
            if (busy) return;
            openCpConfirm(async function () {
                // Confirmed: fetch a fresh captcha first; only when it
                // lands does the old record's form hide, so a failed
                // refresh leaves the current correction untouched.
                setAlert('', '');
                lock(true, reBtn);
                try {
                    var j = await post('refresh_captcha', new FormData());
                    var card = document.getElementById('cpSearchCard');
                    var after = document.getElementById('cpAfterSearch');
                    if (after) after.style.display = 'none';
                    if (card) card.style.display = '';
                    hasSearch = false;
                    var afBtn = document.getElementById('cpAutofillBtn');
                    if (afBtn) afBtn.style.display = 'none';
                    resetOtpUi();
                    otpSentClient = false;
                    applyCaptcha(j.captcha ? j : { clear_captcha: true });
                    var captchaIn = form.querySelector('input[name="captchaAns"]');
                    if (captchaIn) captchaIn.value = '';
                    lock(false);
                    if (card) {
                        try { card.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (e) { card.scrollIntoView(); }
                    }
                    var brnIn = card && card.querySelector('input[name="brn"]');
                    if (brnIn) setTimeout(function () { try { brnIn.focus({ preventScroll: true }); brnIn.select(); } catch (e) {} }, 350);
                } catch (e) {
                    lock(false);
                    setAlert('error', e.message || 'নতুন ক্যাপচা আনা যায়নি', false, e.data && e.data.field_errors);
                }
            }, {
                title: 'অন্য রেকর্ড সার্চ করবেন?',
                body: 'বর্তমান রেকর্ডের সংশোধিত তথ্য, সংযুক্তি, মোবাইল নম্বর ও OTP মুছে যাবে। আবেদনকারী ও কার্যালয়ের ডিফল্ট থাকবে।',
                goLabel: 'হ্যাঁ, অন্য রেকর্ড সার্চ করুন'
            });
        });
        if (typeof window.cpInitRelay === 'function') window.cpInitRelay();
        initUserVillages();
    }



    /* "Muse থেকে খসড়ায়" correction (2026-12-13): link creates a
       new correction draft; Muse posts search identity + correct
       values + issue files. Before search only brn/dob fill (owner
       does captcha+search); after the record loads, only fields
       differing from the current record fill (autofill diff rule).
       Gender/nationality never come from Muse. */
    var cdDraftId = 0, cdFiles = [], cdApplying = false, cdTypeChoice = {};
    function cdBn(v) { return String(v).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'.charAt(Number(d)); }); }
    function cdBanner(msg) {
        var b = document.getElementById('claudeBanner'), t = document.getElementById('claudeBannerText');
        if (!b) return;
        if (t && msg) t.textContent = msg;
        b.classList.remove('hidden');
    }
    function cdTypeOptions() {
        var sel = form ? form.querySelector('select[name="attachmentType"]') : null;
        return sel ? Array.prototype.slice.call(sel.options).filter(function (o) { return o.value; })
            .map(function (o) { return { id: Number(o.value), name: o.textContent.trim() }; }) : [];
    }
    function cdRenderPending() {
        var card = document.getElementById('claudePending'), box = document.getElementById('claudeThumbs');
        var pending = cdFiles.filter(function (f) { return f.status === 'pending'; });
        if (!card || !box) return;
        if (!pending.length) { card.classList.add('hidden'); box.innerHTML = ''; return; }
        box.innerHTML = '';
        pending.forEach(function (f) {
            var wrap = document.createElement('div'); wrap.className = 'claude-thumb';
            var img = document.createElement('img');
            img.src = 'drafts.php?action=claude_thumb&id=' + encodeURIComponent(String(f.id));
            img.alt = f.label || 'ছবি'; img.loading = 'lazy';
            var big = document.createElement('a');
            big.href = img.src; big.target = '_blank'; big.rel = 'noopener';
            big.setAttribute('aria-label', (f.label || 'ছবি') + ' বড় করে দেখুন');
            big.appendChild(img); wrap.appendChild(big);
            var cap = document.createElement('div'); cap.className = 'cap';
            cap.innerHTML = '<span class="mi" aria-hidden="true">image</span>';
            var nm = document.createElement('span'); nm.textContent = f.label || 'ছবি'; cap.appendChild(nm);
            var rej = document.createElement('button'); rej.type = 'button'; rej.className = 'rej'; rej.textContent = 'বাদ দিন';
            rej.setAttribute('aria-label', (f.label || 'ছবি') + ' বাদ দিন');
            rej.addEventListener('click', function () {
                if (rej.disabled) return;
                rej.disabled = true; rej.classList.add('btn-busy');
                ClaudeDraft.reject(f.id).then(function (j) {
                    if (!j || !j.ok) throw new Error((j && j.message) || 'বাদ দেওয়া যায়নি');
                    cdFiles = cdFiles.filter(function (x) { return x.id !== f.id; });
                    delete cdTypeChoice[f.id];
                    cdRenderPending(); cpToast('ছবিটি বাদ দেওয়া হয়েছে');
                }).catch(function (e) {
                    rej.disabled = false; rej.classList.remove('btn-busy');
                    cpToast(e.message || 'বাদ দেওয়া যায়নি', true);
                });
            });
            cap.appendChild(rej); wrap.appendChild(cap);
            /* Owner order 2026-12-13: deterministic pick is the
               initial selection; the type can be changed on the
               card and the changed type is what confirm sends. */
            var typeSel = ClaudeDraft.buildTypeSelect(cdTypeOptions(), f.slot, 'correction',
                cdTypeChoice[f.id], f.label, function (id) { cdTypeChoice[f.id] = id; });
            if (typeSel) wrap.appendChild(typeSel);
            else {
                var typeLine = document.createElement('div'); typeLine.className = 'claude-thumb-type';
                typeLine.textContent = 'ধরন: মেলেনি — বাদ দিয়ে আবার পাঠান';
                wrap.appendChild(typeLine);
            }
            box.appendChild(wrap);
        });
        var ct = document.getElementById('claudeConfirmText');
        if (ct) ct.textContent = 'সব ছবি নিশ্চিত করুন (' + cdBn(pending.length) + 'টি)';
        card.classList.remove('hidden');
    }
    function cdSetField(name, value, highlight) {
        var el = cpFieldEl(name);
        if (!el || value === undefined || value === null || String(value) === '') return false;
        el.value = String(value);
        if (highlight) el.classList.add('bd-af-filled');
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
    }
    function cdAckKey(st, stage) { return 'claudeAckCorr_' + cdDraftId + '_' + stage + '_' + String(st.data_received_at || ''); }
    function cdApplyData(st) {
        if (cdApplying || !cdDraftId || !window.BdCsrf) return;
        cdApplying = true;
        BdCsrf.post('get', { id: String(cdDraftId) }).then(function (j) {
            cdApplying = false;
            if (!j || !j.ok || !j.draft) return;
            var f = j.draft.fields || {};
            var hid = document.getElementById('cpClaudeDraftId');
            if (hid) hid.value = String(cdDraftId);
            if (window.BdDrafts) BdDrafts.setCurrent(cdDraftId, j.draft.updated_ts || 0);
            if (!hasSearch) {
                var filledSearch = [];
                if (cdSetField('brn', f.brn, true)) filledSearch.push('brn');
                if (cdSetField('dob', f.dob, true)) filledSearch.push('dob');
                setTimeout(function () {
                    filledSearch.forEach(function (n) { var e = cpFieldEl(n); if (e) e.classList.remove('bd-af-filled'); });
                }, 6000);
                cdBanner('Muse থেকে তথ্য এসেছে — সার্চের নম্বর ও তারিখ বসানো আছে, ক্যাপচা দিয়ে সার্চ চাপুন');
                try { localStorage.setItem(cdAckKey(st, 'pre'), '1'); } catch (e) {}
                var cap = cpFieldEl('captchaAns');
                if (cap) setTimeout(function () { try { cap.focus({ preventScroll: true }); } catch (e) {} }, 350);
                return;
            }
            var currents = {};
            document.querySelectorAll('.cp-drow').forEach(function (row) {
                currents[row.getAttribute('data-field')] = row.getAttribute('data-current') || '';
            });
            var built = cpAfBuildFields({
                nameBn: f.correctedNameBn || '', nameEn: f.correctedNameEn || '',
                dob: f.correctedDob || '', number: f.correctedNid || '',
                fatherBn: f.correctedFatherBn || '', fatherEn: f.correctedFatherEn || '',
                motherBn: f.correctedMotherBn || '', motherEn: f.correctedMotherEn || ''
            }, currents);
            var ids = Object.keys(built.fields);
            ids.forEach(function (id) { cdSetField(id, built.fields[id], true); });
            setTimeout(function () {
                ids.forEach(function (id) { var e = cpFieldEl(id); if (e) e.classList.remove('bd-af-filled'); });
            }, 6000);
            cdSetField('phone', f.phone, true);
            if (f.office) cdSetField('office', f.office, false);
            if (f.birthPlaceWard) cdSetField('birthPlaceWard', f.birthPlaceWard, false);
            if (f.birthPlaceVillage) cdSetField('birthPlaceVillage', f.birthPlaceVillage, false);
            ['addrVillageBn', 'addrVillageEn', 'addrPostBn', 'addrPostEn', 'addrPostCode'].forEach(function (n) {
                if (f[n]) cdSetField(n, f[n], false);
            });
            buildReview(); scheduleSave();
            cdBanner('Muse থেকে তথ্য এসেছে — শুধু যে ঘর বর্তমান রেকর্ড থেকে আলাদা, সেটাই সংশোধনের ঘরে বসেছে। একই তথ্য বসেনি — নিচে মিলিয়ে দেখুন।');
            var msg = cdBn(ids.length) + 'টি সংশোধনের ঘর বসেছে';
            if (built.same) msg += ' — ' + cdBn(built.same) + 'টি তথ্য বর্তমান রেকর্ডের সঙ্গে মিলে যাওয়ায় বসানো হয়নি';
            cpToast(msg);
            var villageNote = String(f.claudeVillageUnmatched || '').trim();
            if (villageNote) cpToast('গ্রাম তালিকায় মেলেনি (' + villageNote + ') — গ্রাম নিজে নির্বাচন করুন', true);
            try { localStorage.setItem(cdAckKey(st, 'post'), '1'); } catch (e) {}
        }).catch(function () { cdApplying = false; });
    }
    function cdHandleStatus(st, force) {
        if (!st || !st.ok) return;
        cdFiles = Array.isArray(st.files) ? st.files : [];
        cdRenderPending();
        if (st.data_received_at) {
            var acked = false;
            try { acked = !!localStorage.getItem(cdAckKey(st, hasSearch ? 'post' : 'pre')); } catch (e) {}
            if (force || !acked) cdApplyData(st);
            else cdBanner(hasSearch
                ? 'Muse থেকে তথ্য এসেছে — শুধু যে ঘর বর্তমান রেকর্ড থেকে আলাদা, সেটাই সংশোধনের ঘরে বসেছে। একই তথ্য বসেনি — নিচে মিলিয়ে দেখুন।'
                : 'Muse থেকে তথ্য এসেছে — সার্চের নম্বর ও তারিখ বসানো আছে, ক্যাপচা দিয়ে সার্চ চাপুন');
        } else if (cdFiles.some(function (f) { return f.status === 'pending'; })) {
            cdBanner('Muse থেকে ছবি এসেছে — সংযুক্তি অংশে নিশ্চিত করুন');
        }
    }
    if (window.ClaudeDraft) {
        ClaudeDraft.init({
            csrf: <?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>,
            buttonId: 'claudeSendBtn', kind: 'correction',
            toast: function (m, e) { cpToast(m, e); },
            onError: function (msg, retry) {
                openCpConfirm(function () { retry(); }, {
                    title: 'লিংক তৈরি করা যায়নি', body: msg, goLabel: 'আবার চেষ্টা করুন'
                });
            },
            onCreated: function (id) {
                cdDraftId = id; cdFiles = []; cdTypeChoice = {}; cdRenderPending();
                var hid = document.getElementById('cpClaudeDraftId');
                if (hid) hid.value = String(id);
                if (window.BdDrafts) BdDrafts.setCurrent(id, Math.floor(Date.now() / 1000));
            },
            onReceived: function (st, first) { cdDraftId = Number(st.draft_id) || cdDraftId; cdHandleStatus(st, first); },
            onCancelled: function () { cdDraftId = 0; cpToast('লিংক বাতিল করা হয়েছে'); },
            onExpire: function () { cdDraftId = 0; if (window.BdDrafts) BdDrafts.refreshCount(); }
        });
        document.addEventListener('click', function (e) {
            var t = e.target;
            if (t.closest && t.closest('#claudeBannerX')) {
                var b = document.getElementById('claudeBanner');
                if (b) b.classList.add('hidden');
                return;
            }
            var confirmBtn = t.closest ? t.closest('#claudeConfirmBtn') : null;
            if (!confirmBtn || confirmBtn.disabled) return;
            if (!cdDraftId && window.BdDrafts) cdDraftId = BdDrafts.currentId();
            var pending = cdFiles.filter(function (f) { return f.status === 'pending'; });
            if (!pending.length) { cpToast('নিশ্চিত করার মতো ছবি নেই', true); return; }
            var opts = cdTypeOptions(), types = {}, missing = false;
            pending.forEach(function (f) {
                var picked = ClaudeDraft.chosenType(opts, f.slot, 'correction', cdTypeChoice[f.id]);
                if (!picked) missing = true;
                else types[String(f.id)] = picked.id;
            });
            if (missing) { showErrPop('কোনো ছবির সংযুক্তির ধরন মেলেনি — কার্ডে ধরন নির্বাচন করুন, না হলে ওই ছবি বাদ দিন'); return; }
            confirmBtn.disabled = true; confirmBtn.classList.add('btn-busy');
            var fd = new FormData(form);
            fd.delete('attachmentFile'); fd.delete('otp');
            fd.set('draft_id', String(cdDraftId));
            fd.set('types', JSON.stringify(types));
            post('claude_confirm', fd).then(function (j) {
                applyAttachments(j.attachments_html);
                cpToast(j.message || 'ছবি সংযুক্তি হিসেবে উঠেছে');
                if (j.errors && j.errors.length) showErrPop(j.errors.join(' '));
                return ClaudeDraft.status(cdDraftId).catch(function () { return null; });
            }).then(function (st) {
                if (st) cdHandleStatus(st, false);
            }).catch(function (e) {
                showErrPop(e.message || 'ছবি ওঠেনি — ছবি অপেক্ষমাণ আছে, আবার চেষ্টা করুন');
                if (e.data) applyAttachments(e.data.attachments_html);
                ClaudeDraft.status(cdDraftId).then(function (st) { cdHandleStatus(st, false); }).catch(function () {});
            }).finally(function () {
                var b2 = document.getElementById('claudeConfirmBtn');
                if (b2) { b2.disabled = false; b2.classList.remove('btn-busy'); }
            });
        });
        /* UX-001 twin: warn before moving typed work to a new draft. */
        document.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('#claudeSendBtn') : null;
            if (!btn) return;
            var typed = ['brn', 'correctedNameBn', 'correctedNameEn', 'correctedFatherBn', 'correctedMotherBn', 'phone']
                .some(function (n) { var el = cpFieldEl(n); return el && String(el.value || '').trim() !== ''; });
            if (!typed || cdDraftId) return;
            e.stopPropagation(); e.preventDefault();
            openCpConfirm(function () { ClaudeDraft.create(); }, {
                title: 'নতুন খসড়া তৈরি হবে',
                body: 'Muse-কে পাঠান চাপলে নতুন একটি সংশোধন খসড়া তৈরি হয়ে ফর্ম সেটির সঙ্গে যুক্ত হবে। এখন ফর্মে লেখা তথ্য আগের খসড়াতেই থাকবে, আর Muse-এর পাঠানো তথ্য এই ফর্মে বসবে। চালিয়ে যাবেন?',
                goLabel: 'নতুন খসড়া তৈরি করুন'
            });
        }, true);
        setTimeout(function () {
            var app = document.getElementById('cpApp');
            var id = app ? Number(app.getAttribute('data-claude-draft-id')) || 0 : 0;
            if (!id && window.BdDrafts) id = BdDrafts.currentId();
            if (id > 0) {
                cdDraftId = id;
                var hid = document.getElementById('cpClaudeDraftId');
                if (hid) hid.value = String(id);
                ClaudeDraft.status(id).then(function (st) { cdHandleStatus(st, false); }).catch(function () {});
            }
            if (app && app.getAttribute('data-claude-filled') !== null) {
                var filled = Number(app.getAttribute('data-claude-filled')) || 0;
                var same = Number(app.getAttribute('data-claude-same')) || 0;
                var msg = cdBn(filled) + 'টি সংশোধনের ঘর বসেছে';
                if (same) msg += ' — ' + cdBn(same) + 'টি তথ্য বর্তমান রেকর্ডের সঙ্গে মিলে যাওয়ায় বসানো হয়নি';
                cpToast(msg);
            }
        }, 600);
    }

    /* Server drafts (2026-12-12): mirror corrected fields to the
       server beside the existing session autosave. Opening a draft
       for another record goes through ?draft=ID (pending restore
       after search); the same record applies in place. */
    if (window.BdDrafts) {
        var CP_DRAFT_FIELDS = ['brn','dob','correctedNameBn','correctedNameEn','correctedDob','correctedGender','correctedFatherBn','correctedFatherEn','correctedMotherBn','correctedMotherEn','correctedThChild','correctedNationality','correctedNid','correctedPassport','correctedFatherNationality','correctedMotherNationality','correctionDetails','relation','office','phone','email','applicantNid','attachmentType','addrVillageBn','addrVillageEn','addrPostBn','addrPostEn','addrPostCode','birthPlaceWard','birthPlaceVillage','birthPlaceVillageBn','birthPlaceVillageEn','permWard','permVillage','permVillageBn','permVillageEn','confirm_correctedGender','confirm_correctedNationality','confirm_correctedFatherNationality','confirm_correctedMotherNationality'];
        BdDrafts.init({
            kind: 'correction', buttonId: 'cpDraftBtn', storageKey: 'bdrisCorrectionServerDraft',
            handleParam: false,
            initialId: <?php echo (int)($_SESSION['cp_draft_id'] ?? 0); ?>,
            csrf: <?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>,
            toast: function (m, e) { cpToast(m, e); },
            chip: function (st) { if (st === 'saved') setSave('saved', 'ব্রাউজার+সার্ভারে সেভ হয়েছে'); },
            canSave: function () { return hasSearch && cpDigits(cpVal('brn')).length === 17; },
            collect: function () {
                var f = {}, has = false;
                CP_DRAFT_FIELDS.forEach(function (name) {
                    var e = cpFieldEl(name);
                    f[name] = e ? (e.type === 'checkbox' ? (e.checked ? 'on' : '') : String(e.value || '')) : '';
                    if (name.indexOf('corrected') === 0 && f[name].trim() !== '') has = true;
                });
                var strip = document.querySelector('.cp-record-strip strong');
                f.recordNameBn = strip ? strip.textContent.trim() : '';
                var officeEl = document.getElementById('cpOfficeSelect');
                var office = officeEl && officeEl.selectedOptions.length ? officeEl.selectedOptions[0].textContent.trim() : '';
                return { fields: f, office: office, hasData: has };
            },
            apply: function (fields, d) {
                if (!hasSearch || cpDigits(cpVal('brn')) !== cpDigits(fields.brn || '')) {
                    location.href = pageUrl + '?draft=' + d.id;
                    return;
                }
                CP_DRAFT_FIELDS.forEach(function (name) {
                    if (name === 'brn' || name === 'dob' || !(name in fields)) return;
                    var e = cpFieldEl(name);
                    if (!e) return;
                    if (e.type === 'checkbox') {
                        // Old drafts have no confirm flags: unchecked
                        // is the safe default (field excluded).
                        e.checked = fields[name] === 'on' || fields[name] === true || fields[name] === '1';
                    } else if (CP_NATIONALITY_FIELDS.indexOf(name) !== -1) {
                        // Legacy draft text ('বাংলাদেশী') maps to the
                        // dropdown code; unknown values stay as-is.
                        var nv = cpNatNorm(fields[name]);
                        e.value = nv === '1' ? '1' : String(fields[name] || '');
                        if (e.value === '' && String(fields[name] || '').trim() !== '') {
                            var opt = document.createElement('option');
                            opt.value = String(fields[name]);
                            opt.textContent = String(fields[name]);
                            e.appendChild(opt);
                            e.value = String(fields[name]);
                        }
                    } else {
                        e.value = fields[name];
                    }
                    e.dispatchEvent(new Event('input', { bubbles: true }));
                    e.dispatchEvent(new Event('change', { bubbles: true }));
                });
                scheduleSave();
            },
            onNew: function () { restartApp(); }
        });
    }

    /* Saved-village dropdown: init() calls this on first load AND
       after every refreshApp #cpApp swap (search, captcha refresh,
       draft open, restart) — the swap replaces the mount with an
       empty div, so without re-init the dropdown never comes back
       for non-Balua offices. Token: freshest from the BdCsrf store,
       falling back to the page-embedded one. */
    function initUserVillages() {
        if (!window.UserVillages) return;
        UserVillages.init({
            mountId: 'userVillagesMount', selectId: 'userVillageSelect',
            csrf: (window.BdCsrf && BdCsrf.get()) || <?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>,
            toast: function (m, e) { cpToast(m, e); },
            getOffice: function () { var s = document.getElementById('cpOfficeSelect'); return s ? Number(s.value) || 1356 : 1356; },
            getWardNo: function () { var s = document.getElementById('birthPlaceWard'); var o = s && s.options[s.selectedIndex]; return o ? Number(o.dataset.no || 0) : 0; },
            setWard: function (no) { var s = document.getElementById('birthPlaceWard'); if (!s) return; for (var i = 0; i < s.options.length; i++) { if (Number(s.options[i].dataset.no || 0) === Number(no)) { if (s.value !== s.options[i].value) { s.value = s.options[i].value; s.dispatchEvent(new Event('change', { bubbles: true })); } break; } } },
            fields: { villageBn: 'addrVillageBn', villageEn: 'addrVillageEn', postBn: 'addrPostBn', postEn: 'addrPostEn', postCode: 'addrPostCode' },
            onFill: function () { scheduleSave(); },
            watchIds: ['cpOfficeSelect'], wardWatchId: 'birthPlaceWard'
        });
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
window.cpInitRelay=function(){
var relayBtn=document.getElementById('cpRelayBtn');
var modal=document.getElementById('cpRelayModal');
if(!relayBtn||!modal||relayBtn.dataset.cpRelayBound)return;
relayBtn.dataset.cpRelayBound='1';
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
if(window.__cpRelayStop)window.__cpRelayStop();
window.__cpRelayStop=function(){stopTimers();modal.classList.add('hidden');token=null;url=''};
var lastFocus=null;function closeModal(){stopTimers();modal.classList.add('hidden');document.body.style.overflow='';token=null;url='';relayBtn.disabled=false;relayBtn.classList.remove('btn-busy');if(lastFocus&&lastFocus.focus)lastFocus.focus()}
function tickCount(){countEl.textContent=fmtLeft(deadline-Date.now());if(Date.now()>deadline){stopTimers();statusEl.textContent='মেয়াদ শেষ';retryBtn.classList.remove('hidden')}}
if(copyBtn){copyBtn.addEventListener('click',async function(){
  if(!url)return;
  var ok=false;
  try{await navigator.clipboard.writeText(url);ok=true}catch(e){
    try{var ta=document.createElement('textarea');ta.value=url;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();ok=document.execCommand('copy');ta.remove()}catch(e2){}
  }
  if(ok){var orig=copyBtn.innerHTML;copyBtn.innerHTML=ICO_CHECK_SM+'<span>কপি হয়েছে</span>';copyBtn.classList.add('copied');setTimeout(function(){copyBtn.innerHTML=orig;copyBtn.classList.remove('copied')},2500)}else{var o2=copyBtn.innerHTML;copyBtn.innerHTML='<span>কপি করা যায়নি</span>';setTimeout(function(){copyBtn.innerHTML=o2},2600)}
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
      statusEl.textContent='এসেছে: '+bn(j.done||0)+'/'+bn(j.total||j.done||0)+'টি';
      if(j.relay==='complete'||((j.total||0)>0&&(j.done||0)>=(j.total||0))){stopTimers();statusEl.textContent='সব ছবি এসেছে — '+bn(j.done||0)+'টি';statusEl.classList.add('relay-ok');setTimeout(closeModal,1600);}
      if((j.done||0)>0)statusEl.classList.add('relay-ok');
    }
  }catch(e){/* transient poll errors are ignored; the next tick retries */}
  busy=false;
}
async function startRelay(){
  if(relayBtn.disabled)return;relayBtn.disabled=true;relayBtn.classList.add('btn-busy');lastFocus=document.activeElement;stopTimers();token=null;url='';
  modal.classList.remove('hidden');document.body.style.overflow='hidden';if(closeBtn)closeBtn.focus();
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
var xBtn=document.getElementById('cpRelayX');if(xBtn)xBtn.addEventListener('click',closeModal);
modal.addEventListener('click',function(e){if(e.target===modal)closeModal()});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&document.contains(modal)&&!modal.classList.contains('hidden'))closeModal()});
};
window.cpInitRelay();
</script>
<?php } ?>
<?php
cp_page_close();
