<?php
require __DIR__ . '/guard.php';
require_once __DIR__ . '/house-ad.php';
require_once dirname(__DIR__, 2) . '/src/find_v2_autofill.php';
require_once dirname(__DIR__, 2) . '/src/bdris-v2.php';

defined('FF_UP') || define('FF_UP', 'https://bdris.gov.bd');
defined('FF_TTL') || define('FF_TTL', 1500);
defined('FF_SUBMIT_FRESH') || define('FF_SUBMIT_FRESH', 600);
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

$ffHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('bdrisform');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $ffHttps,
    ]);
    @session_start();
}

function ff_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ff_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ff_wants_json(): bool
{
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
}

function ff_input(): array
{
    $ct = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($ct, 'application/json')) {
        $raw = file_get_contents('php://input');
        $j = json_decode((string)$raw, true);
        return is_array($j) ? $j : [];
    }
    return $_POST;
}

function ff_val(array $a, string $k, string $d = ''): string
{
    $v = $a[$k] ?? $d;
    return is_scalar($v) ? trim((string)$v) : $d;
}

function ff_post(string $k, string $d = ''): string
{
    return ff_val($_POST, $k, $d);
}

function ff_sid(): string
{
    $sid = (string)($_SESSION['ff_sid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
        $sid = bin2hex(random_bytes(16));
        $_SESSION['ff_sid'] = $sid;
    }
    return $sid;
}

function ff_state_path(string $sid): string
{
    return FF_CACHE . 'ff/' . $sid . '.json';
}

function ff_jar_path(string $sid): string
{
    return FF_CACHE . 'ff/' . $sid . '.jar';
}

function ff_lock_path(string $sid): string
{
    return FF_CACHE . 'ff/' . $sid . '.lock';
}

function ff_prepare(): void
{
    $dir = FF_CACHE . 'ff/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

function ff_lock(string $sid)
{
    ff_prepare();
    $h = @fopen(ff_lock_path($sid), 'c+');
    if ($h === false) {
        throw new RuntimeException('Cache directory is not writable');
    }
    @flock($h, LOCK_EX);
    return $h;
}

function ff_unlock($h): void
{
    if ($h) {
        @flock($h, LOCK_UN);
        @fclose($h);
    }
}

function ff_state_default(): array
{
    return [
        'token' => '',
        'header' => 'X-CSRF-TOKEN',
        'fetched_at' => 0,
        'attachments' => [],
        'verified' => false,
        'otp_phone' => '',
        'verified_at' => 0,
        'otp_code' => '',
        'verified_location' => 0,
        'verified_applicant' => '',
        'types_dob' => '',
        'required_types' => [],
        'submit_key' => '',
        'submitted_result' => null,
    ];
}

/**
 * Sonatola offices (unions + pourasava) — the only offices a birth
 * application may target from this form. Loaded from
 * sonatola-offices.json (probed from the BDRIS geo API); when the file
 * is missing or unreadable, fall back to Balua only so the form keeps
 * its pre-feature behaviour and never breaks.
 *
 * @return array<int, array{id:int, bn:string, en:string, level:int, wards:array<int, array{id:int, no:int, bn:string, en:string}>}>
 */
function ff_offices(): array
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

function ff_office(int $id): ?array
{
    $offices = ff_offices();
    return $offices[$id] ?? null;
}

function ff_office_label(array $office): string
{
    return (int)$office['level'] === 4 ? (string)$office['bn'] : (string)$office['bn'] . ' ইউনিয়ন পরিষদ';
}

/**
 * Server-side Sonatola lock: returns a Bengali error message when the
 * submitted office selection is not a listed Sonatola office, or null
 * when it is valid. Ward membership is checked whenever a ward is given.
 */
function ff_office_error(int $city, int $union, int $locationId, int $ward): ?string
{
    if ($city !== 121) {
        return 'কার্যালয় শুধু সোনাতলা উপজেলার মধ্যে হতে হবে';
    }
    $office = ff_office($union);
    if ($office === null) {
        return 'কার্যালয় শুধু সোনাতলার তালিকাভুক্ত অফিস হতে হবে';
    }
    if ($locationId !== $union) {
        return 'কার্যালয়ের তথ্য মিলছে না, আবার নির্বাচন করুন';
    }
    if ($ward > 0) {
        $ok = false;
        foreach ($office['wards'] as $w) {
            if ((int)$w['id'] === $ward) {
                $ok = true;
                break;
            }
        }
        if (!$ok) {
            return 'নির্বাচিত কার্যালয়ের ওয়ার্ড সঠিক নয়';
        }
    }
    return null;
}

/** The signed-in user's saved default office id (user_settings), or Balua. */
function ff_default_office_id(): int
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
                if ($v > 0 && ff_office($v) !== null) {
                    return $v;
                }
            } catch (Throwable $e) {
                // Fall through to the Balua default.
            }
        }
    }
    return 1356;
}

function ff_default_office_save(int $officeId): bool
{
    if (ff_office($officeId) === null) {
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

function ff_action_set_default_office(string $sid, array $state): array
{
    $in = ff_input();
    $id = (int)ff_val($in, 'office');
    if (ff_office($id) === null) {
        return ['ok' => false, 'message' => 'সঠিক কার্যালয় নির্বাচন করুন'];
    }
    // No signed-in user: nothing to save, but the selection still applies
    // to this form session, so report success (guard.php normally
    // requires a granted user before this action is reachable anyway).
    ff_default_office_save($id);
    return ['ok' => true, 'message' => 'ডিফল্ট কার্যালয় সংরক্ষিত হয়েছে'];
}

/**
 * The signed-in user's saved default applicant (user_settings key
 * `bdris_default_applicant`, JSON {name_en, brn, dob}), or null when
 * the user has never saved one. The returned shape is validated:
 * name trimmed, BRN digits-only, dob kept as the stored DD/MM/YYYY
 * string.
 */
function ff_default_applicant(): ?array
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

function ff_default_applicant_save(array $applicant): bool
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
 * Legacy hardcoded applicant values. Since 2026-12-04 these are used
 * ONLY as the admin's own initial default (approved decision: the
 * admin-only fallback) until the admin saves his own setting. No other
 * user ever receives these values — everyone else must set their own
 * applicant.
 */
function ff_applicant_legacy(): array
{
    return ['name_en' => 'Md Abdullah Al Emon', 'brn' => '20041019510113908', 'dob' => '18/01/2004'];
}

/**
 * The applicant an application actually goes out under: the user's
 * saved default when present, else (admin only) the legacy values,
 * else null — meaning the user must set their own applicant first.
 */
function ff_effective_applicant(): ?array
{
    $saved = ff_default_applicant();
    if ($saved !== null) {
        return $saved;
    }
    if (function_exists('is_admin') && is_admin()) {
        return ff_applicant_legacy();
    }
    return null;
}

/** Binding hash for the OTP-verified applicant (cf. verified_location). */
function ff_applicant_hash(array $applicant): string
{
    $name = trim((string)($applicant['name_en'] ?? ''));
    $brn = preg_replace('/\D+/', '', (string)($applicant['brn'] ?? '')) ?? '';
    $dobRaw = trim((string)($applicant['dob'] ?? ''));
    $dob = ff_date($dobRaw);
    return hash('sha256', $name . '|' . $brn . '|' . ($dob !== '' ? $dob : $dobRaw));
}

function ff_action_set_default_applicant(string $sid, array $state): array
{
    $in = ff_input();
    $patch = [];
    if (array_key_exists('applicantName', $in)) {
        $name = ff_val($in, 'applicantName');
        if ($name !== '' && !preg_match("/^[A-Za-z][A-Za-z0-9 .,'\\-()\\/&]*$/", $name)) {
            return ['ok' => false, 'message' => 'আবেদনকারীর নাম ইংরেজিতে সঠিকভাবে লিখুন'];
        }
        $patch['name_en'] = $name;
    }
    if (array_key_exists('applicantBrn', $in)) {
        $brn = preg_replace('/\D+/', '', ff_digits(ff_val($in, 'applicantBrn'))) ?? '';
        if ($brn !== '' && strlen($brn) !== 17) {
            return ['ok' => false, 'message' => 'জন্ম নিবন্ধন নম্বর ঠিক ১৭ ডিজিটের হতে হবে'];
        }
        $patch['brn'] = $brn;
    }
    if (array_key_exists('applicantDob', $in)) {
        $dobRaw = ff_val($in, 'applicantDob');
        $dob = $dobRaw === '' ? '' : ff_date($dobRaw);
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
    $cur = ff_effective_applicant() ?? ['name_en' => '', 'brn' => '', 'dob' => ''];
    $merged = array_merge($cur, $patch);
    // No signed-in user: nothing to save (guard.php normally requires a
    // granted user before this action is reachable anyway).
    ff_default_applicant_save($merged);
    return ['ok' => true, 'message' => 'ডিফল্ট আবেদনকারী সংরক্ষিত হয়েছে', 'applicant' => $merged];
}

function ff_state(string $sid): array
{
    $p = ff_state_path($sid);
    $base = ff_state_default();
    if (!is_file($p)) {
        return $base;
    }
    $j = json_decode((string)@file_get_contents($p), true);
    if (!is_array($j)) {
        return $base;
    }
    $j = array_merge($base, $j);
    if (!is_array($j['attachments'])) {
        $j['attachments'] = [];
    }
    if (!is_array($j['required_types'])) {
        $j['required_types'] = [];
    }
    return $j;
}

function ff_state_save(string $sid, array $state): void
{
    ff_prepare();
    $p = ff_state_path($sid);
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

function ff_files_dir(string $sid): string
{
    $dir = FF_CACHE . 'ff/files/' . $sid . '/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

function ff_file_ext(string $mime): string
{
    return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$mime] ?? '';
}

function ff_file_mime(string $ext): string
{
    return ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'][strtolower($ext)] ?? '';
}

function ff_ini_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '') {
        return 0;
    }
    $unit = strtolower(substr($v, -1));
    $mult = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824][$unit] ?? 1;
    return (int)round((float)$v * $mult);
}

function ff_upload_cap(): int
{
    $cap = 5 * 1024 * 1024;
    $up = ff_ini_bytes((string)ini_get('upload_max_filesize'));
    if ($up > 0) {
        $cap = min($cap, $up);
    }
    $post = ff_ini_bytes((string)ini_get('post_max_size'));
    if ($post > 0) {
        $cap = min($cap, max(0, $post - 262144));
    }
    return $cap;
}

function ff_upload_cap_label(): string
{
    $mb = ff_upload_cap() / 1048576;
    $s = rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.');
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function ff_file_drop(string $sid, array $meta): void
{
    $key = (string)($meta['file'] ?? '');
    if (preg_match('/^[a-f0-9]{64}\.(jpg|png|pdf)$/', $key)) {
        @unlink(FF_CACHE . 'ff/files/' . $sid . '/' . $key);
    }
}

/**
 * BDRIS closed hours (Sat–Thu 09:00–21:00, Friday closed): actions
 * that talk to BDRIS stop here with the Bangla closed message,
 * before any request. Drafts/photos stay open — uploads made while
 * closed are stored locally as pending attachments and pushed to
 * BDRIS by ff_flush_pending_attachments() once service reopens.
 */
function ff_closed_block(): ?array
{
    return bdris_closed_now()
        ? ['ok' => false, 'error' => 'bdris_closed', 'message' => bdris_closed_message()]
        : null;
}

function ff_store_pending_attachment(string $sid, array $state, int $type, string $typeName, string $srcPath, string $mime, string $name, int $size): array
{
    $ext = ff_file_ext($mime);
    if ($ext === '') {
        return ['ok' => false, 'message' => 'শুধু JPG, PNG বা PDF ফাইল দিন'];
    }
    $id = 'local-' . bin2hex(random_bytes(8));
    $fileKey = hash('sha256', $id . '|' . $type) . '.' . $ext;
    $dir = ff_files_dir($sid);
    if (!@copy($srcPath, $dir . $fileKey)) {
        return ['ok' => false, 'message' => 'সংযুক্তি সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন'];
    }
    @chmod($dir . $fileKey, 0600);
    foreach ($state['attachments'] as $aid => $meta) {
        if (is_array($meta) && (int)($meta['type'] ?? 0) === $type) {
            ff_file_drop($sid, $meta);
            unset($state['attachments'][$aid]);
        }
    }
    $state['attachments'][$id] = [
        'id' => $id,
        'type' => $type,
        'typeName' => mb_substr($typeName !== '' ? $typeName : ('সংযুক্তি #' . $type), 0, 220),
        'name' => $name,
        'size' => $size,
        'url' => '',
        'file' => $fileKey,
        'pending' => true,
    ];
    ff_state_save($sid, $state);
    return ['ok' => true, 'item' => $state['attachments'][$id], 'items' => array_values($state['attachments']), 'pending' => true,
        'message' => 'ছবি খসড়ায় সেভ হয়েছে — BDRIS খুললে আবেদনের সঙ্গে পাঠানো হবে'];
}

/** Push locally-stored pending attachments to BDRIS (service open). */
function ff_flush_pending_attachments(string $sid, array $state): array
{
    foreach ($state['attachments'] as $aid => $meta) {
        if (!is_array($meta) || empty($meta['pending'])) {
            continue;
        }
        $key = (string)($meta['file'] ?? '');
        $path = FF_CACHE . 'ff/files/' . $sid . '/' . $key;
        $mime = ff_file_mime((string)pathinfo($key, PATHINFO_EXTENSION));
        if (!preg_match('/^[a-f0-9]{64}\.(jpg|png|pdf)$/', $key) || $mime === '' || !is_file($path)) {
            return ['ok' => false, 'message' => 'খসড়ার একটি ছবি পাওয়া যায়নি — আবার আপলোড করুন', 'state' => $state];
        }
        $up = ff_remote_upload($sid, $state, (int)$meta['type'], $path, $mime, (string)($meta['name'] ?? 'file'));
        $state = $up['state'];
        if (!$up['ok']) {
            return ['ok' => false, 'message' => (string)($up['message'] ?? 'সংযুক্তি আপলোড হয়নি'), 'state' => $state];
        }
        $item = $up['item'];
        $newId = (string)$item['id'];
        unset($state['attachments'][$aid]);
        $meta['id'] = $newId;
        $meta['url'] = (string)($item['url'] ?? '');
        unset($meta['pending']);
        $state['attachments'][$newId] = $meta;
        ff_state_save($sid, $state);
    }
    return ['ok' => true, 'state' => $state];
}

function ff_action_file(string $sid, string $id): void
{
    $state = ff_state($sid);
    $meta = $state['attachments'][$id] ?? null;
    $key = is_array($meta) ? (string)($meta['file'] ?? '') : '';
    if (!preg_match('/^[a-f0-9]{64}\.(jpg|png|pdf)$/', $key)) {
        http_response_code(404);
        exit;
    }
    $path = FF_CACHE . 'ff/files/' . $sid . '/' . $key;
    $mime = ff_file_mime((string)pathinfo($key, PATHINFO_EXTENSION));
    if ($mime === '' || !is_file($path)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($path));
    header('Content-Disposition: inline');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=300');
    readfile($path);
    exit;
}

function ff_apps_dir(): string
{
    return bt_apps_dir();
}

function ff_app_save(array $details): void
{
    $dir = ff_apps_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return;
    }
    $owner = bt_app_owner();
    $details['user_id'] = $owner['user_id'];
    $details['user_name'] = $owner['user_name'];
    $app = preg_replace('/[^0-9A-Za-z_-]/', '', (string)($details['application'] ?? ''));
    $iso = (string)($details['submitted_iso'] ?? date('c'));
    $key = $app !== '' ? $app : 'app-' . date('Ymd-His', strtotime($iso) ?: time());
    bt_app_save($key, $details, [
        'kind' => 'birth',
        'user_id' => (int)($details['user_id'] ?? 0),
        'user_name' => (string)($details['user_name'] ?? ''),
        'application' => (string)($details['application'] ?? ''),
        'submitted_at' => (string)($details['submitted_at'] ?? ''),
        'submitted_iso' => $iso,
        'office' => (string)($details['office'] ?? ''),
        'office_union_id' => (int)($details['office_union_id'] ?? 0),
        'office_union_bn' => (string)($details['office_union_bn'] ?? ''),
        'deadline' => (string)($details['deadline'] ?? ''),
        'name_bn' => (string)($details['name_bn'] ?? ''),
        'name_en' => (string)($details['name_en'] ?? ''),
        'dob' => (string)($details['dob'] ?? ''),
        'gender' => (string)($details['gender'] ?? ''),
        'phone' => (string)($details['phone'] ?? ''),
        'email' => (string)($details['email'] ?? ''),
        'file' => $key . '.json',
    ], false);
}

function ff_apps_list(): array
{
    return bt_apps_list();
}

function ff_http(string $sid, string $url, $body, array $headers, bool $follow = false): array
{
    ff_prepare();
    return bc_http_map($url, $body, $headers, [
        'jar' => ff_jar_path($sid),
        'follow' => $follow,
        'timeout' => 75,
    ]);
}

function ff_abs(string $loc): string
{
    return bc_abs($loc, FF_UP);
}

function ff_is_login(string $url): bool
{
    return bc_is_login($url);
}

function ff_ensure(string $sid, array $state, bool $force = false): array
{
    $jar = ff_jar_path($sid);
    if (!$force && $state['token'] !== '' && (time() - (int)$state['fetched_at']) < FF_TTL && is_file($jar)) {
        return $state;
    }
    ff_prepare();
    $t = bc_ensure_token([
        'base' => FF_UP,
        'page' => '/br/application',
        'jar' => $jar,
        'timeout' => 75,
    ]);
    $state['token'] = $t['token'];
    $state['header'] = $t['header'];
    $state['fetched_at'] = time();
    ff_state_save($sid, $state);
    return $state;
}

function ff_plain(string $html): string
{
    $html = preg_replace('~<(script|style|noscript)[^>]*>.*?</\1>~is', ' ', $html) ?? '';
    // Icon-font elements (Material Icons/Symbols) carry their ligature
    // name as text ("check_circle"); drop the whole element so the
    // name never leaks into extracted messages as literal text. Toast
    // and alert close buttons likewise contribute a stray "×".
    $html = preg_replace('~<(i|span|em|div)[^>]*class="[^"]*(?:material-icons|material-symbols)[^"]*"[^>]*>.*?</\1>~is', ' ', $html) ?? '';
    $html = preg_replace('~<button[^>]*>\s*(?:×|&times;)\s*</button>~is', ' ', $html) ?? '';
    $text = strip_tags($html);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? '';
    return trim($text);
}

function ff_digits(string $v): string
{
    $map = [
        '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
        '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
    ];
    return strtr($v, $map);
}

function ff_phone_key(string $raw): string
{
    $d = preg_replace('/\D+/', '', ff_digits($raw)) ?? '';
    if (strlen($d) === 13 && str_starts_with($d, '880')) {
        $d = '0' . substr($d, 3);
    }
    return $d;
}

function ff_phone(string $raw): string
{
    $v = ff_digits(trim($raw));
    $d = ff_phone_key($v);
    if (strlen($d) !== 11 || $d[0] !== '0') {
        return '';
    }
    return $v;
}

function ff_phone_display(string $raw): string
{
    $v = ff_phone($raw);
    return $v !== '' ? $v : (string)preg_replace('/\D+/', '', ff_digits($raw));
}

function ff_date(string $raw): string
{
    $v = ff_digits(trim($raw));
    if (!preg_match('~^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$~', $v, $m)) {
        return '';
    }
    $d = (int)$m[1];
    $mo = (int)$m[2];
    $y = (int)$m[3];
    if (!checkdate($mo, $d, $y)) {
        return '';
    }
    return sprintf('%02d/%02d/%04d', $d, $mo, $y);
}

function ff_extract_errors(string $body): string
{
    $messages = [];
    if (class_exists('DOMDocument')) {
        $d = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        @$d->loadHTML('<?xml encoding="utf-8" ?>' . $body);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $x = new DOMXPath($d);
        $q = "//*[contains(concat(' ', normalize-space(@class), ' '), ' alert-danger ') or contains(concat(' ', normalize-space(@class), ' '), ' invalid-feedback ') or contains(concat(' ', normalize-space(@class), ' '), ' toast-message ') or contains(concat(' ', normalize-space(@class), ' '), ' swal2-content ')]";
        foreach ($x->query($q) as $node) {
            $t = ff_plain((string)$d->saveHTML($node));
            if ($t !== '' && !in_array($t, $messages, true)) {
                $messages[] = mb_substr($t, 0, 220);
            }
        }
    }
    if (!$messages) {
        $t = ff_plain($body);
        if ($t !== '') {
            $messages[] = mb_substr($t, 0, 280);
        }
    }
    return implode(' | ', array_slice($messages, 0, 4));
}

function ff_extract_success(string $body, string $url): array
{
    $plain = ff_plain($body);
    $app = '';
    foreach ([
        '~আবেদনপত্র\s*নম্বর\s*[:：]?\s*([0-9০-৯]{3,})~u',
        '~আবেদন\s*নম্বর\s*[:：]?\s*([0-9০-৯]{3,})~u',
        '~Application\s*(?:No|Number)\.?\s*[:：]?\s*([0-9]{3,})~i',
    ] as $p) {
        if (preg_match($p, $plain, $m)) {
            $app = ff_digits($m[1]);
            break;
        }
    }
    if ($app === '') {
        if (preg_match('~/(?:success|saved|view|application)/([0-9]{5,})~i', $url, $m)) {
            $app = $m[1];
        }
    }
    $office = '';
    foreach ([
        '~কার্যাল[য়য়]ের?\s*নাম[^:：]{0,30}[:：]\s*(.{3,200}?)(?=\s*(?:নির্ধারিত|ভবিষ্যত|আবেদনপত্র|জমা\s*দেওয়|নিচের|আপনাকে|$))~u',
        '~কার্যাল[য়য়]\s*[:：]\s*(.{3,200}?)(?=\s*(?:জমা\s*দেওয়|আবেদনপত্র|নির্ধারিত|ভবিষ্যত|$))~u',
    ] as $p) {
        if (preg_match($p, $plain, $m)) {
            $office = trim(preg_replace('/^[\s\-–—]+/u', '', $m[1]));
            break;
        }
    }
    $deadline = '';
    foreach ([
        '~আগামী\s*([0-9০-৯]{1,4}[\/.\-][0-9০-৯]{1,2}[\/.\-][0-9০-৯]{2,4})~u',
        '~([0-9০-৯]{1,4}[\/.\-][0-9০-৯]{1,2}[\/.\-][0-9০-৯]{2,4})\s*তারিখের\s*মধ্যে~u',
        '~শেষ\s*তারিখ\s*[:：]?\s*([0-9০-৯]{1,4}[\/.\-][0-9০-৯]{1,2}[\/.\-][0-9০-৯]{2,4})~u',
    ] as $p) {
        if (preg_match($p, $plain, $m)) {
            $deadline = ff_digits($m[1]);
            break;
        }
    }
    return [$app, $office, $deadline, $plain];
}

function ff_normalize_names($in): array
{
    $keys = [
        'personInfoForBirth.personNameBn',
        'personInfoForBirth.personNameEn',
        'personInfoForBirth.father.personNameBn',
        'personInfoForBirth.father.personNameEn',
        'personInfoForBirth.mother.personNameBn',
        'personInfoForBirth.mother.personNameEn',
    ];
    $src = is_array($in) ? $in : [];
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = ff_val($src, $k);
    }
    return $out;
}

function ff_relation(string $v): string
{
    $ok = ['SELF', 'FATHER', 'MOTHER', 'GRANDFATHER', 'GRANDMOTHER', 'MATERNALGRANDFATHER', 'MATERNALGRANDMOTHER', 'GUARDIAN', 'OTHERS'];
    return in_array($v, $ok, true) ? $v : '';
}

function ff_action_geo(string $sid, array $state): array
{
    $in = ff_input();
    $parent = (int)ff_val($in, 'parent');
    $order = (int)ff_val($in, 'order');
    $type = (int)ff_val($in, 'type');
    $ward = ff_val($in, 'ward') === '1' || ff_val($in, 'ward') === 'true';
    if ($parent <= 0 || $order < 1 || $type < 1) {
        return ['ok' => false, 'message' => 'অবস্থান তথ্য সঠিক নয়'];
    }
    $state = ff_ensure($sid, $state);
    $q = http_build_query([
        'geoGroup' => 'birthPlace',
        'geoOrder' => $order,
        'geoType' => $type,
        'ward' => $ward ? 'true' : 'false',
    ]);
    $url = FF_UP . '/v1/api/geo/parentGeoIdWithGeoGroupAndGeoOrder/' . $parent . '?' . $q;
    $headers = [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'X-Requested-With: XMLHttpRequest',
        $state['header'] . ': ' . $state['token'],
        'Referer: ' . FF_UP . '/br/application',
    ];
    $r = ff_http($sid, $url, null, $headers);
    if (ff_is_login((string)$r['redirect'])) {
        $state['token'] = '';
        $state['fetched_at'] = 0;
        $state = ff_ensure($sid, $state, true);
        $headers[2] = $state['header'] . ': ' . $state['token'];
        $r = ff_http($sid, $url, null, $headers);
    }
    $j = json_decode((string)$r['body'], true);
    if (!is_array($j) || !isset($j['geoObject']) || !is_array($j['geoObject'])) {
        return ['ok' => false, 'message' => 'অবস্থান তালিকা আনা যায়নি'];
    }
    $items = [];
    foreach ($j['geoObject'] as $g) {
        if (!is_array($g) || empty($g['id'])) {
            continue;
        }
        $items[] = [
            'id' => (int)$g['id'],
            'nameBn' => (string)($g['nameBn'] ?? ''),
            'nameEn' => (string)($g['nameEn'] ?? ''),
            'level' => (int)($g['geoLevelId'] ?? 0),
            'parent' => (int)($g['parentGeoId'] ?? 0),
        ];
    }
    return ['ok' => true, 'items' => $items];
}

function ff_types_age_band(string $dob): string
{
    $dt = DateTimeImmutable::createFromFormat('d/m/Y', $dob, new DateTimeZone('Asia/Dhaka'));
    if (!$dt) {
        return 'unknown';
    }
    $days = (int)floor((time() - $dt->getTimestamp()) / 86400);
    if ($days <= 45) return 'd45';
    if ($days <= 365) return 'y1';
    if ($days <= 1825) return 'y5';
    if ($days <= 6570) return 'y18';
    return 'adult';
}

function ff_types_cache_path(): string
{
    return FF_CACHE . 'attachment-types-cache.json';
}

function ff_types_cache_read(string $band): ?array
{
    $data = json_decode((string)@file_get_contents(ff_types_cache_path()), true);
    $row = is_array($data) ? ($data[$band] ?? null) : null;
    return is_array($row) && !empty($row['items']) ? $row : null;
}

function ff_types_cache_write(string $band, array $items, array $ids): void
{
    $data = json_decode((string)@file_get_contents(ff_types_cache_path()), true);
    if (!is_array($data)) {
        $data = [];
    }
    $data[$band] = ['items' => $items, 'required' => $ids, 'fetched_at' => time()];
    $tmp = ff_types_cache_path() . '.tmp';
    if (@file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE)) !== false) {
        @rename($tmp, ff_types_cache_path());
    }
}

function ff_action_types(string $sid, array $state): array
{
    $in = ff_input();
    $dob = ff_date(ff_val($in, 'dob'));
    if ($dob === '') {
        return ['ok' => false, 'message' => 'জন্ম তারিখ সঠিকভাবে দিন'];
    }
    $band = ff_types_age_band($dob);
    // Closed hours: serve the last known types for this age band (or
    // the father/mother certificate defaults) so photo slots appear
    // and drafts with photos can be prepared. Real types re-verify
    // on submit once BDRIS reopens; photos are never dropped.
    if (bdris_closed_now()) {
        $cached = ff_types_cache_read($band);
        if ($cached !== null) {
            $items = $cached['items'];
            $ids = array_map('intval', (array)$cached['required']);
        } else {
            $items = [
                ['id' => 22, 'nameBn' => 'জন্ম নিবন্ধনাধীন ব্যক্তির পিতার জন্ম নিবন্ধন নম্বরসহ সনদ', 'nameEn' => 'Father birth certificate'],
                ['id' => 23, 'nameBn' => 'জন্ম নিবন্ধনাধীন ব্যক্তির মাতার জন্ম নিবন্ধন নম্বরসহ সনদ', 'nameEn' => 'Mother birth certificate'],
            ];
            $ids = [22, 23];
        }
        $state['types_dob'] = $dob;
        $state['required_types'] = $ids;
        ff_state_save($sid, $state);
        return ['ok' => true, 'items' => $items, 'required' => $ids, 'closed' => true,
            'message' => 'BDRIS বন্ধ আছে — সংরক্ষিত সংযুক্তির ধরন দেখানো হচ্ছে, খুললে আবার যাচাই হবে'];
    }
    $state = ff_ensure($sid, $state);
    $url = FF_UP . '/api/br/attachment-types-by-dob?dob=' . urlencode($dob);
    $r = ff_http($sid, $url, null, [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'X-Requested-With: XMLHttpRequest',
        $state['header'] . ': ' . $state['token'],
        'Referer: ' . FF_UP . '/br/application',
    ]);
    $j = json_decode((string)$r['body'], true);
    if (!is_array($j)) {
        return ['ok' => false, 'message' => 'সংযুক্তির ধরন আনা যায়নি'];
    }
    $items = [];
    $ids = [];
    foreach ($j as $t) {
        if (!is_array($t) || empty($t['id'])) {
            continue;
        }
        $id = (int)$t['id'];
        $ids[] = $id;
        $items[] = [
            'id' => $id,
            'nameBn' => preg_replace('/\s+/u', ' ', (string)($t['attachmentNameBn'] ?? '')) ?: ('সংযুক্তি #' . $id),
            'nameEn' => preg_replace('/\s+/u', ' ', (string)($t['attachmentNameEn'] ?? '')) ?: ('Attachment #' . $id),
        ];
    }
    $state['types_dob'] = $dob;
    $state['required_types'] = $ids;
    ff_state_save($sid, $state);
    if ($items !== []) {
        ff_types_cache_write($band, $items, $ids);
    }
    return ['ok' => true, 'items' => $items, 'required' => $ids];
}


function ff_parent_age_warning(string $label, string $parentDob, string $childDob): string
{
    $pd = ff_date($parentDob); $cd = ff_date($childDob);
    if ($pd === '' || $cd === '') return '';
    [$d1,$m1,$y1]=array_map('intval',explode('/',$pd));
    [$d2,$m2,$y2]=array_map('intval',explode('/',$cd));
    $age=$y2-$y1; if ($m2<$m1 || ($m2===$m1 && $d2<$d1)) $age--;
    if ($age>=14) return '';
    return $label.' নিবন্ধিত জন্ম তারিখ '.$pd.' — শিশুর জন্মের সময় বয়স ১৪ বছরের কম, তাই আবেদন গ্রহণ (receive) হবে না। আগে '.$label.' জন্ম তারিখ সংশোধন করে বয়স ১৪ বা বেশি করতে হবে।';
}

function ff_action_parent_info(string $sid, array $state): array
{
    if (($closed = ff_closed_block()) !== null) {
        return $closed;
    }
    $in = ff_input();
    $type = ff_val($in, 'type') === 'mother' ? 'mother' : 'father';
    $label = $type === 'father' ? 'পিতার' : 'মাতার';
    $ubrn = preg_replace('/\D+/', '', ff_digits(ff_val($in, 'ubrn'))) ?? '';
    $dob = ff_date(ff_val($in, 'dob'));
    $nameEn = ff_val($in, 'nameEn');
    $childDob = ff_date(ff_val($in, 'childDob'));
    if (strlen($ubrn) !== 17) {
        return ['ok' => false, 'message' => '১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন'];
    }
    if ($dob === '') {
        return ['ok' => false, 'message' => $label . ' জন্ম তারিখ সঠিকভাবে দিন'];
    }
    if ($nameEn === '') {
        return ['ok' => false, 'message' => $label . ' নাম ইংরেজিতে দিন'];
    }
    if ($childDob === '') {
        return ['ok' => false, 'message' => 'আগে শিশুর জন্ম তারিখ দিন'];
    }
    $state = ff_ensure($sid, $state);
    $post = http_build_query([
        'ubrn' => $ubrn,
        'dob' => $dob,
        'nameEn' => $nameEn,
        'childBirthDate' => $childDob,
        'gender' => $type === 'father' ? 'MALE' : 'FEMALE',
    ]);
    $headers = [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With: XMLHttpRequest',
        $state['header'] . ': ' . $state['token'],
        'Origin: ' . FF_UP,
        'Referer: ' . FF_UP . '/br/application',
    ];
    $r = ff_http($sid, FF_UP . '/api/br/parent-info', $post, $headers);
    if (ff_is_login((string)$r['redirect'])) {
        $state['token'] = '';
        $state['fetched_at'] = 0;
        $state = ff_ensure($sid, $state, true);
        $headers[4] = $state['header'] . ': ' . $state['token'];
        $r = ff_http($sid, FF_UP . '/api/br/parent-info', $post, $headers);
    }
    $j = json_decode((string)$r['body'], true);
    if (!is_array($j)) {
        $msg = ff_extract_errors((string)$r['body']);
        return ['ok' => false, 'message' => $msg !== '' ? $msg : 'পিতামাতার তথ্য যাচাই করা যায়নি'];
    }
    if (!array_is_list($j)) {
        $msg = trim((string)($j['message'] ?? ''));
        if ($msg !== '' || isset($j['error']) || (isset($j['success']) && !$j['success'])) {
            return ['ok' => false, 'message' => $msg !== '' ? $msg : 'পিতামাতার তথ্য যাচাই করা যায়নি'];
        }
        $j = [$j];
    }
    if ($j === []) {
        return ['ok' => false, 'message' => 'এই জন্ম নিবন্ধন নম্বর, জন্ম তারিখ ও নামে কোনো রেকর্ড পাওয়া যায়নি'];
    }
    if (count($j) > 1) {
        return ['ok' => false, 'message' => 'একাধিক রেকর্ড পাওয়া গেছে, নম্বর ও জন্ম তারিখ যাচাই করুন'];
    }
    $p = is_array($j[0]) ? $j[0] : [];
    $expected = $type === 'father' ? 0 : 1;
    if (isset($p['gender']) && (int)$p['gender'] !== $expected) {
        return ['ok' => false, 'message' => $label . ' রেকর্ডের লিঙ্গ মেলেনি'];
    }
    $nameBn = trim((string)($p['personNameBn'] ?? ''));
    $nameEnOut = trim((string)($p['personNameEn'] ?? ''));
    $regDob = '';
    foreach (['personBirthDate','personDob','dob','birthDate'] as $k) {
        if (!empty($p[$k])) { $regDob = ff_date((string)$p[$k]); if ($regDob !== '') break; }
    }
    if ($regDob === '') $regDob = $dob; // matched record: entered DOB is registered DOB
    return [
        'ok' => true,
        'message' => $label . ' তথ্য যাচাই হয়েছে',
        'nameBn' => $nameBn,
        'nameEn' => $nameEnOut,
        'registeredDob' => $regDob,
        'ageWarning' => ff_parent_age_warning($label, $regDob, $childDob),
    ];
}

function ff_remote_upload(string $sid, array $state, int $type, string $path, string $mime, string $name): array
{
    $state = ff_ensure($sid, $state);
    $send = static function (array $st) use ($sid, $type, $path, $mime, $name): array {
        $post = [
            '_csrf' => $st['token'],
            'attachmentType' => (string)$type,
            'attachmentSubType' => '-1',
            'files' => new CURLFile($path, $mime, $name),
        ];
        $r = ff_http($sid, FF_UP . '/admin/doc/upload', $post, [
            'client: bris',
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            $st['header'] . ': ' . $st['token'],
            'Referer: ' . FF_UP . '/br/application',
        ]);
        $j = json_decode((string)$r['body'], true);
        $item = is_array($j) && isset($j['files'][0]) && is_array($j['files'][0]) ? $j['files'][0] : null;
        return [$r, $item];
    };
    [$r, $item] = $send($state);
    if (!$item || empty($item['id'])) {
        // Silent dead-session recovery + ONE retry (same pattern as the
        // correction upload fix bdc0426d and this form's own parent-info
        // retry): ff_ensure trusts a cached token for FF_TTL based only
        // on fetch time, but the BDRIS session behind it can die
        // server-side well inside that window — BDRIS then answers the
        // upload with a login redirect / error page and no file. Force
        // a fresh bootstrap in the same jar (ff_ensure only replaces
        // token/header/fetched_at, so attachments, OTP verification and
        // every other state field carry over) and send the file once
        // more. Direct upload, reuse and the relay attach all share
        // this path, so all three recover together.
        $state['token'] = '';
        $state['fetched_at'] = 0;
        $renewed = false;
        try {
            $state = ff_ensure($sid, $state, true);
            $renewed = true;
        } catch (Throwable $e) {
            $renewed = false;
        }
        if ($renewed) {
            [$r, $item] = $send($state);
        }
    }
    if (!$item || empty($item['id'])) {
        $msg = ff_extract_errors((string)($r['body'] ?? ''));
        return ['ok' => false, 'message' => $msg !== '' ? $msg : 'সংযুক্তি আপলোড হয়নি', 'state' => $state];
    }
    return ['ok' => true, 'item' => $item, 'state' => $state];
}

function ff_action_upload(string $sid, array $state): array
{
    $type = (int)($_POST['attachmentType'] ?? 0);
    $typeName = trim((string)($_POST['attachmentName'] ?? ''));
    if ($type <= 0) {
        return ['ok' => false, 'message' => 'সংযুক্তির ধরন নির্বাচন করুন'];
    }
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        return ['ok' => false, 'message' => 'ফাইল নির্বাচন করুন'];
    }
    $f = $_FILES['file'];
    $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'ফাইল আপলোডে সমস্যা হয়েছে'];
    }
    $tmp = (string)($f['tmp_name'] ?? '');
    $size = (int)($f['size'] ?? 0);
    $cap = ff_upload_cap();
    if ($size <= 0 || $size > $cap) {
        return ['ok' => false, 'message' => 'ফাইলের আকার ' . ff_upload_cap_label() . ' মেগাবাইটের মধ্যে হতে হবে'];
    }
    $mime = '';
    if (function_exists('mime_content_type')) {
        $mime = (string)@mime_content_type($tmp);
    }
    if ($mime === '') {
        $mime = (string)($f['type'] ?? '');
    }
    $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'message' => 'শুধু JPG, PNG বা PDF ফাইল দিন'];
    }
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string)($f['name'] ?? 'file'))) ?: 'file';
    if (bdris_closed_now()) {
        return ff_store_pending_attachment($sid, $state, $type, $typeName, $tmp, $mime, $name, $size);
    }
    $up = ff_remote_upload($sid, $state, $type, $tmp, $mime, $name);
    $state = $up['state'];
    if (!$up['ok']) {
        return ['ok' => false, 'message' => (string)($up['message'] ?? 'সংযুক্তি আপলোড হয়নি')];
    }
    $item = $up['item'];
    $id = (string)$item['id'];
    $fileKey = '';
    $ext = ff_file_ext($mime);
    if ($ext !== '') {
        $dir = ff_files_dir($sid);
        $fileKey = hash('sha256', $id) . '.' . $ext;
        if (@copy($tmp, $dir . $fileKey)) {
            @chmod($dir . $fileKey, 0600);
        } else {
            $fileKey = '';
        }
    }
    foreach ($state['attachments'] as $aid => $meta) {
        if ((int)($meta['type'] ?? 0) === $type) {
            ff_file_drop($sid, $meta);
            unset($state['attachments'][$aid]);
        }
    }
    $state['attachments'][$id] = [
        'id' => $id,
        'type' => $type,
        'typeName' => mb_substr($typeName !== '' ? $typeName : ('সংযুক্তি #' . $type), 0, 220),
        'name' => $name,
        'size' => $size,
        'url' => (string)($item['url'] ?? ''),
        'file' => $fileKey,
    ];
    ff_state_save($sid, $state);
    return ['ok' => true, 'item' => $state['attachments'][$id], 'items' => array_values($state['attachments'])];
}

function ff_action_reuse(string $sid, array $state): array
{
    $in = ff_input();
    $id = ff_val($in, 'id');
    $type = (int)ff_val($in, 'type');
    $typeName = trim((string)ff_val($in, 'typeName'));
    $src = $id !== '' && isset($state['attachments'][$id]) && is_array($state['attachments'][$id]) ? $state['attachments'][$id] : null;
    if (!is_array($src)) {
        return ['ok' => false, 'message' => 'সংযুক্তি পাওয়া যায়নি, আবার আপলোড করুন'];
    }
    if ($type <= 0) {
        return ['ok' => false, 'message' => 'সংযুক্তির ধরন নির্বাচন করুন'];
    }
    if ((int)($src['type'] ?? 0) === $type) {
        return ['ok' => false, 'message' => 'একই ধরনের সংযুক্তিতে ফাইলটি ব্যবহার করা যাবে না'];
    }
    $key = (string)($src['file'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}\.(jpg|png|pdf)$/', $key)) {
        return ['ok' => false, 'message' => 'এই ফাইলটি পুনরায় ব্যবহার করা যাবে না, আবার আপলোড করুন'];
    }
    $path = FF_CACHE . 'ff/files/' . $sid . '/' . $key;
    $mime = ff_file_mime((string)pathinfo($key, PATHINFO_EXTENSION));
    if ($mime === '' || !is_file($path)) {
        return ['ok' => false, 'message' => 'সংরক্ষিত ফাইল পাওয়া যায়নি, আবার আপলোড করুন'];
    }
    $size = (int)@filesize($path);
    if ($size <= 0) {
        return ['ok' => false, 'message' => 'সংরক্ষিত ফাইল পাওয়া যায়নি, আবার আপলোড করুন'];
    }
    $name = (string)($src['name'] ?? 'file');
    if (bdris_closed_now()) {
        return ff_store_pending_attachment($sid, $state, $type, $typeName !== '' ? $typeName : (string)($src['typeName'] ?? ''), $path, $mime, $name, $size);
    }
    $up = ff_remote_upload($sid, $state, $type, $path, $mime, $name);
    $state = $up['state'];
    if (!$up['ok']) {
        return ['ok' => false, 'message' => (string)($up['message'] ?? 'সংযুক্তি আপলোড হয়নি')];
    }
    $item = $up['item'];
    $newId = (string)$item['id'];
    $ext = ff_file_ext($mime);
    $newKey = '';
    if ($ext !== '') {
        $dir = ff_files_dir($sid);
        $newKey = hash('sha256', $newId) . '.' . $ext;
        if ($newKey === $key) {
            $newKey = $key;
        } elseif (@copy($path, $dir . $newKey)) {
            @chmod($dir . $newKey, 0600);
        } else {
            $newKey = '';
        }
    }
    foreach ($state['attachments'] as $aid => $meta) {
        if (is_array($meta) && (int)($meta['type'] ?? 0) === $type) {
            ff_file_drop($sid, $meta);
            unset($state['attachments'][$aid]);
        }
    }
    $state['attachments'][$newId] = [
        'id' => $newId,
        'type' => $type,
        'typeName' => mb_substr($typeName !== '' ? $typeName : ((string)($src['typeName'] ?? '') !== '' ? (string)$src['typeName'] : ('সংযুক্তি #' . $type)), 0, 220),
        'name' => $name,
        'size' => $size,
        'url' => (string)($item['url'] ?? ''),
        'file' => $newKey,
    ];
    ff_state_save($sid, $state);
    return ['ok' => true, 'item' => $state['attachments'][$newId], 'items' => array_values($state['attachments'])];
}

/**
 * Photo relay poll (Phase 2, step 2ka): the laptop form polls this
 * while the relay QR modal is open. When the phone's upload has
 * landed (token status `received`), the photo is pushed to BDRIS
 * under THIS laptop session — the exact ff_remote_upload path the
 * direct-upload and reuse actions use — registered in the form
 * state, and the token is consumed. A failed BDRIS upload leaves the
 * token `received` so the operator can retry from the modal.
 */
function ff_action_relay_poll(string $sid, array $state): array
{
    $in = ff_input();
    $token = trim((string) ff_val($in, 'token'));
    if (!function_exists('pr_find')) {
        return ['ok' => false, 'message' => 'রিলে ব্যবস্থা পাওয়া যায়নি'];
    }
    $row = pr_find($token);
    $owner = bt_app_owner();
    if ($row === null
        || (int) ($row['user_id'] ?? 0) !== (int) $owner['user_id']
        || (string) ($row['form_kind'] ?? '') !== 'birth'
        || (string) ($row['state_ref'] ?? '') !== $sid) {
        return ['ok' => false, 'message' => 'রিলে লিংকটি পাওয়া যায়নি'];
    }
    $status = (string) ($row['status'] ?? '');
    if ($status === 'consumed') {
        return ['ok' => true, 'relay' => 'consumed', 'items' => array_values($state['attachments'])];
    }
    if ($status !== 'received') {
        if ($status === 'expired' || pr_is_expired($row)) {
            pr_mark_expired((int) $row['id']);
            return ['ok' => true, 'relay' => 'expired'];
        }
        return ['ok' => true, 'relay' => 'pending'];
    }
    $att = ff_relay_attach_photo($sid, $state, $row);
    if (!$att['ok']) {
        if (!empty($att['gone'])) {
            pr_mark_expired((int) $row['id']);
            return ['ok' => true, 'relay' => 'expired', 'message' => (string) $att['message']];
        }
        return ['ok' => true, 'relay' => 'received', 'message' => (string) $att['message']];
    }
    return ['ok' => true, 'relay' => 'consumed', 'item' => $att['item'], 'items' => array_values($att['state']['attachments'])];
}

/**
 * Shared relay attach step (single poll + session poll): take one
 * `received` relay row's stored photo, push it to BDRIS under THIS
 * laptop session (the exact ff_remote_upload path the direct-upload
 * and reuse actions use), register it in the form state, consume the
 * token row and delete the relay copy. A failed BDRIS upload leaves
 * the row `received` so the operator can retry; 'gone' means the
 * stored file vanished and the row should be expired by the caller.
 */
function ff_relay_attach_photo(string $sid, array $state, array $row): array
{
    $path = (string) ($row['file_path'] ?? '');
    $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? '';
    if ($mime === '' || $path === '' || !is_file($path)) {
        return ['ok' => false, 'gone' => true, 'state' => $state, 'message' => 'ছবির ফাইলটি পাওয়া যায়নি — নতুন QR কোড নিন'];
    }
    $type = (int) ($row['attachment_type'] ?? 0);
    $typeName = (string) ($row['attachment_name'] ?? '');
    $size = (int) @filesize($path);
    $name = 'phone-photo.' . $ext;
    if (bdris_closed_now()) {
        $stored = ff_store_pending_attachment($sid, $state, $type, $typeName, $path, $mime, $name, $size);
        if (!$stored['ok']) {
            return ['ok' => false, 'state' => $state, 'message' => (string) $stored['message']];
        }
        $state = ff_state($sid);
        pr_mark_consumed((int) $row['id']);
        @unlink($path);
        return ['ok' => true, 'state' => $state, 'item' => $stored['item']];
    }
    $up = ff_remote_upload($sid, $state, $type, $path, $mime, $name);
    $state = $up['state'];
    if (!$up['ok']) {
        return ['ok' => false, 'state' => $state, 'message' => (string) ($up['message'] ?? 'সংযুক্তি আপলোড হয়নি')];
    }
    $item = $up['item'];
    $id = (string) $item['id'];
    $fileKey = hash('sha256', $id) . '.' . $ext;
    $dir = ff_files_dir($sid);
    if (@copy($path, $dir . $fileKey)) {
        @chmod($dir . $fileKey, 0600);
    } else {
        $fileKey = '';
    }
    foreach ($state['attachments'] as $aid => $meta) {
        if (is_array($meta) && (int) ($meta['type'] ?? 0) === $type) {
            ff_file_drop($sid, $meta);
            unset($state['attachments'][$aid]);
        }
    }
    $state['attachments'][$id] = [
        'id' => $id,
        'type' => $type,
        'typeName' => mb_substr($typeName !== '' ? $typeName : ('সংযুক্তি #' . $type), 0, 220),
        'name' => $name,
        'size' => $size,
        'url' => (string) ($item['url'] ?? ''),
        'file' => $fileKey,
    ];
    ff_state_save($sid, $state);
    pr_mark_consumed((int) $row['id']);
    @unlink($path);
    return ['ok' => true, 'state' => $state, 'item' => $state['attachments'][$id]];
}

/**
 * "Muse থেকে খসড়ায়" confirm: upload the draft's pending person /
 * father / mother files through the same ff_remote_upload path as a manual
 * or phone-relay upload, under the operator's BDRIS session. The
 * attachment type for each slot comes from the form's loaded
 * attachment-types list (validated against required_types when the
 * state has it) — never a hardcoded guess. A failed file stays
 * pending so the owner can retry; confirmed data is never lost.
 */
function ff_action_claude_confirm(string $sid, array $state): array
{
    $in = ff_input();
    $uid = function_exists('bt_my_user_id') ? bt_my_user_id() : 0;
    $draftId = (int) ff_val($in, 'draft_id');
    if ($uid <= 0 || $draftId <= 0 || !function_exists('md_files_for_draft')) {
        return ['ok' => false, 'message' => 'খসড়া পাওয়া যায়নি'];
    }
    $pending = array_values(array_filter(
        md_files_for_draft($uid, $draftId),
        static fn($f) => ($f['status'] ?? '') === 'pending'
    ));
    if ($pending === []) {
        return ['ok' => false, 'message' => 'নিশ্চিত করার মতো ছবি নেই'];
    }
    $required = is_array($state['required_types'] ?? null) ? array_map('intval', $state['required_types']) : [];
    $done = [];
    $errors = [];
    foreach ($pending as $file) {
        $slot = (string) ($file['slot'] ?? '');
        $type = (int) ff_val($in, $slot . '_type');
        $typeName = trim((string) ff_val($in, $slot . '_type_name'));
        $label = $slot === 'person' ? 'আবেদনকারীর' : ($slot === 'father' ? 'পিতার' : 'মাতার');
        if ($type <= 0 || ($required !== [] && !in_array($type, $required, true))) {
            $errors[] = $label . ' সংযুক্তির ধরন মেলেনি — জন্ম তারিখ দিয়ে আবার চেষ্টা করুন';
            continue;
        }
        $row = md_file_row($uid, (int) $file['id']);
        $path = is_array($row) ? (string) ($row['file_path'] ?? '') : '';
        if ($path === '' || !is_file($path)) {
            $errors[] = $label . ' ছবির ফাইলটি পাওয়া যায়নি';
            continue;
        }
        $mime = (string) ($row['mime'] ?? 'image/jpeg');
        $ext = $mime === 'image/png' ? 'png' : 'jpg';
        $name = 'claude-' . $slot . '.' . $ext;
        if (bdris_closed_now()) {
            $stored = ff_store_pending_attachment($sid, $state, $type, $typeName, $path, $mime, $name, (int) @filesize($path));
            if (!$stored['ok']) {
                $errors[] = $label . ' ছবি ওঠেনি: ' . (string) $stored['message'];
                continue;
            }
            $state = ff_state($sid);
            md_mark_attached($uid, (int) $file['id'], $type, $typeName);
            $done[] = $slot;
            continue;
        }
        $up = ff_remote_upload($sid, $state, $type, $path, $mime, $name);
        $state = $up['state'];
        if (empty($up['ok'])) {
            $errors[] = $label . ' ছবি ওঠেনি: ' . (string) ($up['message'] ?? 'আবার চেষ্টা করুন');
            continue;
        }
        $item = $up['item'];
        $id = (string) $item['id'];
        $fileKey = hash('sha256', $id) . '.' . $ext;
        $dir = ff_files_dir($sid);
        if (@copy($path, $dir . $fileKey)) {
            @chmod($dir . $fileKey, 0600);
        } else {
            $fileKey = '';
        }
        foreach ($state['attachments'] as $aid => $meta) {
            if (is_array($meta) && (int) ($meta['type'] ?? 0) === $type) {
                ff_file_drop($sid, $meta);
                unset($state['attachments'][$aid]);
            }
        }
        $state['attachments'][$id] = [
            'id' => $id,
            'type' => $type,
            'typeName' => mb_substr($typeName !== '' ? $typeName : ('সংযুক্তি #' . $type), 0, 220),
            'name' => $name,
            'size' => (int) @filesize($path),
            'url' => (string) ($item['url'] ?? ''),
            'file' => $fileKey,
        ];
        ff_state_save($sid, $state);
        md_mark_attached($uid, (int) $file['id'], $type, $typeName);
        $done[] = $slot;
    }
    $items = array_values(is_array($state['attachments'] ?? null) ? $state['attachments'] : []);
    if ($done === []) {
        return ['ok' => false, 'message' => implode(' ', $errors) ?: 'ছবি ওঠেনি — আবার চেষ্টা করুন', 'items' => $items, 'errors' => $errors];
    }
    return [
        'ok' => true,
        'message' => $errors === [] ? 'সব ছবি সংযুক্তি হিসেবে উঠেছে' : 'কিছু ছবি উঠেছে, বাকি আবার চেষ্টা করুন',
        'items' => $items, 'done' => $done, 'errors' => $errors,
    ];
}

/**
 * Session relay poll: like ff_action_relay_poll, but the token is a
 * session parent — every `received` slot is attached into ITS OWN
 * attachment type in this one call, and per-slot progress is
 * returned for the session modal. The session completes (parent
 * consumed) when every slot has been consumed.
 */
function ff_action_relay_poll_session(string $sid, array $state): array
{
    $in = ff_input();
    $token = trim((string) ff_val($in, 'token'));
    if (!function_exists('pr_find')) {
        return ['ok' => false, 'message' => 'রিলে ব্যবস্থা পাওয়া যায়নি'];
    }
    $row = pr_find($token);
    $owner = bt_app_owner();
    if ($row === null
        || (string) ($row['mode'] ?? '') !== 'session'
        || (int) ($row['user_id'] ?? 0) !== (int) $owner['user_id']
        || (string) ($row['form_kind'] ?? '') !== 'birth'
        || (string) ($row['state_ref'] ?? '') !== $sid) {
        return ['ok' => false, 'message' => 'রিলে লিংকটি পাওয়া যায়নি'];
    }
    $parentId = (int) $row['id'];
    $progress = static function (array $slots) use (&$state): array {
        $out = [];
        $done = 0;
        foreach ($slots as $s) {
            $st = (string) ($s['status'] ?? '');
            if ($st === 'consumed') {
                $done++;
            }
            $out[] = [
                'type' => (int) ($s['attachment_type'] ?? 0),
                'name' => (string) ($s['attachment_name'] ?? ''),
                'status' => $st,
            ];
        }
        return ['slots' => $out, 'done' => $done, 'total' => count($out), 'items' => array_values($state['attachments'])];
    };
    if ((string) ($row['status'] ?? '') === 'consumed') {
        return ['ok' => true, 'relay' => 'complete'] + $progress(pr_session_slots($parentId));
    }
    if ((string) ($row['status'] ?? '') === 'expired' || pr_is_expired($row)) {
        pr_session_expire($parentId);
        return ['ok' => true, 'relay' => 'expired'];
    }
    $messages = [];
    foreach (pr_session_slots($parentId) as $slot) {
        if ((string) ($slot['status'] ?? '') !== 'received') {
            continue;
        }
        $att = ff_relay_attach_photo($sid, $state, $slot);
        $state = $att['state'];
        if (!$att['ok']) {
            if (!empty($att['gone'])) {
                pr_mark_expired((int) $slot['id']);
            } else {
                $messages[(int) $slot['attachment_type']] = (string) $att['message'];
            }
        }
    }
    $slotsNow = pr_session_slots($parentId);
    $complete = pr_session_finish($parentId);
    $res = $progress($slotsNow);
    foreach ($res['slots'] as $i => $s) {
        if (isset($messages[$s['type']])) {
            $res['slots'][$i]['message'] = $messages[$s['type']];
        }
    }
    $res['ok'] = true;
    $res['relay'] = $complete ? 'complete' : 'active';
    return $res;
}

function ff_action_remove(string $sid, array $state): array
{
    $in = ff_input();
    $id = ff_val($in, 'id');
    if ($id === '') {
        return ['ok' => false, 'message' => 'সংযুক্তি পাওয়া যায়নি'];
    }
    if (isset($state['attachments'][$id])) {
        if (is_array($state['attachments'][$id])) {
            ff_file_drop($sid, $state['attachments'][$id]);
        }
        unset($state['attachments'][$id]);
        ff_state_save($sid, $state);
    }
    return ['ok' => true, 'items' => array_values($state['attachments'])];
}

function ff_otp_context(array $in): array
{
    $phone = ff_phone(ff_val($in, 'phone'));
    $relation = ff_relation(ff_val($in, 'relation'));
    $names = ff_normalize_names($in['names'] ?? []);
    $missing = [];
    foreach ($names as $k => $v) {
        if ($v === '') {
            $missing[] = $k;
        }
    }
    if ($phone === '') {
        return ['error' => 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন'];
    }
    if ($relation === '') {
        return ['error' => 'আবেদনকারীর সম্পর্ক নির্বাচন করুন'];
    }
    if ($missing) {
        return ['error' => 'শিশু ও পিতা-মাতার নামের সব ঘর পূরণ করুন'];
    }
    // Applicant identity comes from the signed-in user's saved default
    // (ff_effective_applicant). Posted applicant fields are ignored, so
    // an application can never go out under someone else's identity.
    $effApplicant = ff_effective_applicant();
    if ($effApplicant === null || trim((string)($effApplicant['name_en'] ?? '')) === '') {
        return ['error' => 'আগে নিজের আবেদনকারীর তথ্য সেট করুন (নাম, জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ)'];
    }
    $applicantName = (string)$effApplicant['name_en'];
    // Sonatola lock: a tampered office/ward must be rejected here,
    // before any OTP request reaches BDRIS.
    $geoCity = (int)ff_val($in, 'geoCity');
    $geoUnion = (int)ff_val($in, 'geoUnion');
    $geoWard = (int)ff_val($in, 'geoWard');
    $geoLocationId = (int)ff_val($in, 'geoLocationId');
    $officeError = ff_office_error($geoCity, $geoUnion, $geoLocationId, $geoWard);
    if ($officeError !== null) {
        return ['error' => $officeError];
    }
    if ($geoWard <= 0) {
        return ['error' => 'ওয়ার্ড নির্বাচন করুন'];
    }
    return [
        'phone' => $phone,
        'relation' => $relation,
        'names' => $names,
        'email' => ff_val($in, 'email'),
        'applicantName' => $applicantName,
        'applicantBrn' => (string)($effApplicant['brn'] ?? ''),
        'applicantDob' => (string)($effApplicant['dob'] ?? ''),
        'geoLocationId' => $geoLocationId,
        'geoCity' => $geoCity,
        'geoUnion' => $geoUnion,
        'geoWard' => $geoWard,
    ];
}

function ff_otp_query(array $c, string $withOtp = '', string $otp = ''): string
{
    $q = [
        'appType' => 'BIRTH_REGISTRATION_APPLICATION',
        'phone' => $c['phone'],
        'email' => $c['email'],
        'officeId' => '0',
        'personUbrn' => '',
        'relation' => $c['relation'],
        'applicantName' => $c['applicantName'],
        'applicantBrn' => $c['applicantBrn'],
        'applicantDob' => $withOtp !== '' ? ff_date($c['applicantDob']) : $c['applicantDob'],
        'officeAddressType' => 'BIRTHPLACE',
    ];
    if ($withOtp !== '') {
        $q['otp'] = $otp;
        $q['geoLocationId'] = (string)$c['geoLocationId'];
    }
    return http_build_query($q);
}

function ff_action_send_otp(string $sid, array $state): array
{
    if (($closed = ff_closed_block()) !== null) {
        return $closed;
    }
    $flush = ff_flush_pending_attachments($sid, $state);
    $state = $flush['state'];
    if (!$flush['ok']) {
        return ['ok' => false, 'message' => (string)$flush['message']];
    }
    // Fake BDRIS outage at OTP-send time, controlled by the
    // "Fake Server Down" toggle in Admin → BDRIS Tools: while on, no
    // real OTP request reaches BDRIS for non-admin users.
    if (bdris_fake_down_blocks_user()) {
        return ['ok' => false, 'error' => 'server_down', 'message' => 'BDRIS সার্ভার সাময়িকভাবে ডাউন আছে। OTP পাঠানো যাচ্ছে না — অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।'];
    }
    $in = ff_input();
    foreach ([['পিতার','fatherDob'],['মাতার','motherDob']] as [$lbl,$key]) {
        $w = ff_parent_age_warning($lbl, ff_val($in,$key), ff_val($in,'childDob'));
        if ($w !== '') return ['ok'=>false,'message'=>$w];
    }
    $c = ff_otp_context($in);
    if (isset($c['error'])) {
        return ['ok' => false, 'message' => $c['error']];
    }
    $state = ff_ensure($sid, $state);
    $url = FF_UP . '/api/otp/sent?' . ff_otp_query($c);
    $r = ff_http($sid, $url, http_build_query($c['names']), [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With: XMLHttpRequest',
        $state['header'] . ': ' . $state['token'],
        'Origin: ' . FF_UP,
        'Referer: ' . FF_UP . '/br/application',
    ]);
    $j = json_decode((string)$r['body'], true);
    $okHttp = $r['status'] >= 200 && $r['status'] < 300;
    $flag = null;
    $message = '';
    if (is_array($j)) {
        $flag = $j['isSuccess'] ?? $j['success'] ?? null;
        $message = trim((string)($j['message'] ?? $j['msg'] ?? ''));
    } else {
        $message = trim(ff_plain((string)$r['body']));
    }
    if (!$okHttp || $flag === false || ff_is_login((string)$r['redirect'])) {
        return ['ok' => false, 'message' => $message !== '' ? $message : 'ওটিপি পাঠানো যায়নি'];
    }
    $state['otp_phone'] = $c['phone'];
    $state['verified'] = false;
    $state['verified_at'] = 0;
    $state['otp_code'] = '';
    $state['verified_location'] = 0;
    $state['verified_applicant'] = '';
    ff_state_save($sid, $state);
    return ['ok' => true, 'message' => $message !== '' ? $message : 'ওটিপি পাঠানো হয়েছে', 'phone' => ff_phone_display($c['phone'])];
}

function ff_action_verify_otp(string $sid, array $state): array
{
    if (($closed = ff_closed_block()) !== null) {
        return $closed;
    }
    $in = ff_input();
    $otp = preg_replace('/\D+/', '', ff_digits(ff_val($in, 'otp'))) ?? '';
    if (strlen($otp) < 4 || strlen($otp) > 8) {
        return ['ok' => false, 'message' => 'ওটিপি কোড সঠিকভাবে দিন'];
    }
    $c = ff_otp_context($in);
    if (isset($c['error'])) {
        return ['ok' => false, 'message' => $c['error']];
    }
    if ($c['geoLocationId'] <= 0) {
        return ['ok' => false, 'message' => 'জন্মস্থানের ঠিকানা নির্বাচন করুন'];
    }
    $state = ff_ensure($sid, $state);
    if ($state['otp_phone'] !== '' && ff_phone_key($state['otp_phone']) !== ff_phone_key($c['phone'])) {
        return ['ok' => false, 'message' => 'এই নম্বরে ওটিপি পাঠানো হয়নি'];
    }
    $url = FF_UP . '/api/otp/verify?' . ff_otp_query($c, '1', $otp);
    $r = ff_http($sid, $url, http_build_query($c['names']), [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With: XMLHttpRequest',
        $state['header'] . ': ' . $state['token'],
        'Origin: ' . FF_UP,
        'Referer: ' . FF_UP . '/br/application',
    ]);
    $j = json_decode((string)$r['body'], true);
    $verified = is_array($j) && (($j['isVerified'] ?? false) === true || ($j['verified'] ?? false) === true);
    if (!$verified) {
        $message = is_array($j) ? trim((string)($j['message'] ?? $j['msg'] ?? '')) : '';
        if ($message === '') {
            $message = 'ওটিপি যাচাই হয়নি';
        }
        return ['ok' => false, 'message' => $message];
    }
    $state['verified'] = true;
    $state['otp_phone'] = $c['phone'];
    $state['verified_at'] = time();
    $state['otp_code'] = $otp;
    $state['verified_location'] = $c['geoLocationId'];
    $state['verified_applicant'] = ff_applicant_hash([
        'name_en' => (string)($c['applicantName'] ?? ''),
        'brn' => (string)($c['applicantBrn'] ?? ''),
        'dob' => (string)($c['applicantDob'] ?? ''),
    ]);
    ff_state_save($sid, $state);
    return ['ok' => true, 'message' => 'মোবাইল নম্বর যাচাই হয়েছে'];
}

function ff_group_values(string $phrase, array $c): array
{
    return [
        $phrase . 'Country' => '1',
        $phrase . 'Div' => $c['div'],
        $phrase . 'Dist' => $c['dist'],
        $phrase . 'CityCorpCantOrUpazila' => $c['city'],
        $phrase . 'PaurasavaOrUnion' => $c['union'],
        $phrase . 'WardInCityCorp' => $c['kind'] === 'city' ? $c['ward'] : '',
        $phrase . 'Area' => $c['area'],
        $phrase . 'WardInPaurasavaOrUnion' => $c['kind'] === 'union' ? $c['ward'] : '',
        $phrase . 'PostOfc' => $c['postOfcBn'],
        $phrase . 'PostOfcEn' => $c['postOfcEn'],
        $phrase . 'VilAreaTownBn' => $c['villageBn'],
        $phrase . 'VilAreaTownEn' => $c['villageEn'],
        $phrase . 'HouseRoadBn' => $c['houseBn'],
        $phrase . 'HouseRoadEn' => $c['houseEn'],
        $phrase . 'PostCode' => $c['postCode'],
        $phrase . 'LocationId' => $c['location'],
        $phrase . 'Bn' => $c['addrBn'],
        $phrase . 'En' => $c['addrEn'],
    ];
}

function ff_action_submit(string $sid, array $state): array
{
    // Idempotency: the client sends a per-intent submit key. If this
    // key already produced a successful submission — e.g. the success
    // response was lost to a network failure and the client called
    // again — return the stored result instead of submitting twice.
    $submitKey = ff_post('submitKey');
    if ($submitKey !== '' && (string)($state['submit_key'] ?? '') === $submitKey
        && is_array($state['submitted_result'] ?? null)) {
        $dup = $state['submitted_result'];
        $dup['duplicate'] = true;
        return $dup;
    }
    if (($closed = ff_closed_block()) !== null) {
        return $closed;
    }
    $flush = ff_flush_pending_attachments($sid, $state);
    $state = $flush['state'];
    if (!$flush['ok']) {
        return ['ok' => false, 'message' => (string)$flush['message']];
    }
    $state = ff_ensure($sid, $state);
    // Pre-submit freshness: a token older than FF_SUBMIT_FRESH may
    // belong to a BDRIS session that has since died server-side.
    // Silently re-bootstrap (same jar, so a live session continues;
    // a dead one is replaced together with its matching CSRF token)
    // instead of sending the user to a "session expired" error.
    if ($state['token'] === '' || (time() - (int)$state['fetched_at']) > FF_SUBMIT_FRESH) {
        $state = ff_ensure($sid, $state, true);
    }
    $firstBn = ff_post('personFirstBn');
    $lastBn = ff_post('personLastBn');
    $firstEn = ff_post('personFirstEn');
    $lastEn = ff_post('personLastEn');
    $fullBn = trim($firstBn . ' ' . $lastBn);
    $fullEn = trim($firstEn . ' ' . $lastEn);
    $dob = ff_date(ff_post('dob'));
    $gender = ff_post('gender');
    $thChild = (int)ff_post('thChild');
    $nid = preg_replace('/\D+/', '', ff_digits(ff_post('nid'))) ?? '';
    $fatherFullBn = ff_post('fatherNameBn');
    $fatherFullEn = ff_post('fatherNameEn');
    $motherFullBn = ff_post('motherNameBn');
    $motherFullEn = ff_post('motherNameEn');
    $fatherUbrn = preg_replace('/\D+/', '', ff_digits(ff_post('fatherUbrn'))) ?? '';
    $motherUbrn = preg_replace('/\D+/', '', ff_digits(ff_post('motherUbrn'))) ?? '';
    $fatherDob = ff_date(ff_post('fatherDob'));
    $motherDob = ff_date(ff_post('motherDob'));
    $phone = ff_phone(ff_post('phone'));
    $otp = preg_replace('/\D+/', '', ff_digits(ff_post('otp'))) ?? '';
    if ($otp === '' && !empty($state['otp_code'])) {
        $otp = (string)$state['otp_code'];
    }
    $relationInput = ff_post('relationWithApplicant');
    if ($relationInput === '') {
        $relationInput = ff_post('relation');
    }
    $relation = ff_relation($relationInput);
    $geoDiv = (int)ff_post('geoDiv');
    $geoDist = (int)ff_post('geoDist');
    $geoCity = (int)ff_post('geoCity');
    $geoUnion = (int)ff_post('geoUnion');
    $geoWard = (int)ff_post('geoWard');
    $geoArea = (int)ff_post('geoArea');
    $cityLevel = (int)ff_post('geoCityLevel');
    $wardKind = ff_post('geoWardKind') === 'city' ? 'city' : 'union';
    $locationId = (int)ff_post('geoLocationId');
    $geoDivName = ff_post('geoDivName');
    $geoDistName = ff_post('geoDistName');
    $geoCityName = ff_post('geoCityName');
    $geoUnionName = ff_post('geoUnionName');
    $geoWardName = ff_post('geoWardName');
    $geoDivNameEn = ff_post('geoDivNameEn');
    $geoDistNameEn = ff_post('geoDistNameEn');
    $geoCityNameEn = ff_post('geoCityNameEn');
    $geoUnionNameEn = ff_post('geoUnionNameEn');
    $geoWardNameEn = ff_post('geoWardNameEn');
    $postOfcBn = ff_post('birthPlacePostOfc');
    $postOfcEn = ff_post('birthPlacePostOfcEn');
    $villageBn = ff_post('birthPlaceVilAreaTownBn');
    $villageEn = ff_post('birthPlaceVilAreaTownEn');
    $houseBn = ff_post('birthPlaceHouseRoadBn');
    $houseEn = ff_post('birthPlaceHouseRoadEn');
    $postCode = preg_replace('/\D+/', '', ff_digits(ff_post('birthPlacePostCode'))) ?? '';
    $email = ff_post('email');
    $applicantNameInput = ff_post('applicantName');
    $applicantBrnInput = preg_replace('/\D+/', '', ff_digits(ff_post('applicantBrn'))) ?? '';
    $applicantDobInput = ff_date(ff_post('applicantDob'));
    $applicantNid = preg_replace('/\D+/', '', ff_digits(ff_post('applicantNotParentsNid'))) ?? '';
    // Non-Balua offices: village + post office are typed by hand in both
    // languages. The server composes the BDRIS address fields from those
    // manual fields itself — JS-composed hidden values are not trusted.
    $manualVillageBn = ff_post('manualVillageBn');
    $manualVillageEn = ff_post('manualVillageEn');
    $manualPostBn = ff_post('manualPostBn');
    $manualPostEn = ff_post('manualPostEn');
    $ffOffice = ff_office($geoUnion);
    $isBaluaOffice = $geoUnion === 1356;
    if (!$isBaluaOffice) {
        $houseBn = 'গ্রামঃ ' . $manualVillageBn;
        $houseEn = 'Village: ' . $manualVillageEn;
        $postOfcBn = $manualPostBn;
        $postOfcEn = $manualPostEn;
        $villageBn = 'ডাকঘরঃ';
        $villageEn = 'Post:';
    }

    $errors = [];
    $errorFields = [];
    $addError = function (string $field, string $message) use (&$errors, &$errorFields): void {
        $errors[] = $message;
        $errorFields[] = $field;
    };
    if ($lastBn === '' || $lastEn === '') {
        $addError('personLastBn', 'শিশুর নাম (বাংলা ও ইংরেজি) দিন');
    }
    if ($dob === '') {
        $addError('dob', 'জন্ম তারিখ DD/MM/YYYY আকারে দিন');
    }
    if (!in_array($gender, ['MALE', 'FEMALE', 'THIRD_GENDER'], true)) {
        $addError('gender', 'লিঙ্গ নির্বাচন করুন');
    }
    if ($thChild < 1 || $thChild > 11) {
        $addError('thChild', 'সন্তান সংখ্যা ১ থেকে ১১ এর মধ্যে দিন');
    }
    if ($fatherFullBn === '' || $fatherFullEn === '' || $motherFullBn === '' || $motherFullEn === '') {
        $addError('fatherNameBn', 'পিতা ও মাতার নাম (বাংলা ও ইংরেজি) দিন');
    }
    foreach ([['পিতার',$fatherDob,'fatherDob'],['মাতার',$motherDob,'motherDob']] as [$lbl,$pdob,$fld]) {
        $w = ff_parent_age_warning($lbl, (string)$pdob, (string)$dob);
        if ($w !== '') $addError($fld, $w);
    }
    if ($geoDiv <= 0 || $geoDist <= 0 || $geoCity <= 0) {
        $addError('voterArea', 'বিভাগ, জেলা ও উপজেলা নির্বাচন করুন');
    }
    if (in_array($cityLevel, [3, 4, 5], true) && $geoUnion <= 0) {
        $addError('birthPlaceWardInPaurasavaOrUnion', 'ইউনিয়ন বা পৌরসভা নির্বাচন করুন');
    }
    if (in_array($cityLevel, [3, 4, 5], true) && $geoWard <= 0) {
        $addError('birthPlaceWardInPaurasavaOrUnion', 'ওয়ার্ড নির্বাচন করুন');
    }
    if ($locationId <= 0) {
        $addError('voterArea', 'জন্মস্থানের ঠিকানা নির্বাচন করুন');
    }
    $officeError = ff_office_error($geoCity, $geoUnion, $locationId, $geoWard);
    if ($officeError !== null) {
        $addError('birthPlaceWardInPaurasavaOrUnion', $officeError);
    }
    if (!$isBaluaOffice && ($manualVillageBn === '' || $manualVillageEn === '' || $manualPostBn === '' || $manualPostEn === '')) {
        $addError('manualVillageBn', 'গ্রাম ও ডাকঘর বাংলায় ও ইংরেজিতে লিখুন');
    }
    if ($villageBn === '' || $villageEn === '' || $postOfcBn === '' || $postOfcEn === '') {
        $addError('voterArea', 'গ্রাম ও ডাকঘরের নাম বাংলা ও ইংরেজিতে দিন');
    }
    if ($phone === '') {
        $addError('phone', 'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন');
    }
    if ($relation === '') {
        $addError('phone', 'আবেদনকারীর সম্পর্ক নির্বাচন করুন');
    }
    if (strlen($otp) < 4) {
        $addError('otp', 'ওটিপি কোড দিন');
    }
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $addError('email', 'ইমেইল ঠিকানা সঠিক নয়');
    }
    if ($nid !== '' && (strlen($nid) < 10 || strlen($nid) > 17)) {
        $addError('nid', 'জাতীয় পরিচয়পত্র নম্বর সঠিক নয়');
    }
    if (!$state['verified'] || ff_phone_key($state['otp_phone']) !== ff_phone_key($phone)) {
        $addError('phone', 'মোবাইল নম্বর ওটিপি দিয়ে যাচাই করুন');
    }
    if (!empty($state['verified']) && (int)($state['verified_location'] ?? 0) !== $locationId) {
        $addError('phone', 'অফিস বদলানো হয়েছে — আবার ওটিপি যাচাই করুন');
    }
    if (!empty($state['verified'])) {
        $effAppForHash = ff_effective_applicant();
        $curApplicantHash = $effAppForHash !== null ? ff_applicant_hash($effAppForHash) : '';
        if ((string)($state['verified_applicant'] ?? '') !== $curApplicantHash) {
            $addError('applicantName', 'আবেদনকারী বদলানো হয়েছে — আবার ওটিপি যাচাই করুন');
        }
    }
    if ($relation !== 'SELF' && $relation !== 'FATHER' && $relation !== 'MOTHER') {
        $effAppForSubmit = ff_effective_applicant();
        if ($effAppForSubmit === null || trim((string)($effAppForSubmit['name_en'] ?? '')) === '') {
            $addError('applicantName', 'আগে নিজের আবেদনকারীর তথ্য সেট করুন (নাম, জন্ম নিবন্ধন নম্বর ও জন্ম তারিখ)');
        }
    }
    $attachments = array_values($state['attachments']);
    if (!$attachments) {
        $addError('attachmentType', 'প্রয়োজনীয় সংযুক্তি আপলোড করুন');
    }
    if ($state['required_types'] && $attachments) {
        $have = [];
        foreach ($attachments as $a) {
            $have[(int)($a['type'] ?? 0)] = true;
        }
        foreach ($state['required_types'] as $rt) {
            if (!isset($have[(int)$rt])) {
                $addError('attachmentType', 'প্রয়োজনীয় সংযুক্তি সম্পূর্ণ হয়নি (টাইপ #' . (int)$rt . ')');
                break;
            }
        }
    }
    if ($relation === 'SELF') {
        $applicantName = $fullEn;
        $applicantBrn = '';
        $applicantDob = '';
    } elseif ($relation === 'FATHER') {
        $applicantName = $fatherFullEn;
        $applicantBrn = $fatherUbrn;
        $applicantDob = $fatherDob;
    } elseif ($relation === 'MOTHER') {
        $applicantName = $motherFullEn;
        $applicantBrn = $motherUbrn;
        $applicantDob = $motherDob;
    } else {
        // OTHERS (the only reachable relation today): the applicant is
        // the signed-in user's saved default — posted applicant fields
        // are ignored, exactly as in ff_otp_context().
        $effApplicant = ff_effective_applicant();
        $applicantName = $effApplicant !== null ? (string)($effApplicant['name_en'] ?? '') : '';
        $applicantBrn = $effApplicant !== null ? (preg_replace('/\D+/', '', (string)($effApplicant['brn'] ?? '')) ?? '') : '';
        $applicantDob = $effApplicant !== null ? ff_date((string)($effApplicant['dob'] ?? '')) : '';
    }
    if ($applicantName === '') {
        $addError('phone', 'আবেদনকারীর নাম দিন');
    }
    if ($errors) {
        return [
            'ok' => false,
            'message' => implode(' • ', array_slice($errors, 0, 5)),
            'errors' => $errors,
            'fields' => $errorFields,
        ];
    }

    // Owner 2026-12-15: hand-typed village+ward+post persist server-side
    // per user+office; correction/birth then offer it ward-filtered.
    if (!$isBaluaOffice) {
        require_once REPDOC_ROOT . '/src/user_villages.php';
        $ffWardNo = 0;
        foreach ((array)($ffOffice['wards'] ?? []) as $ffW) {
            if ((int)$ffW['id'] === $geoWard) { $ffWardNo = (int)$ffW['no']; break; }
        }
        uv_autosave(bt_my_user_id(), $geoUnion, $ffWardNo, $manualVillageBn, $manualVillageEn, $manualPostBn, $manualPostEn, $postCode);
    }

    $addrPartsBn = trim($houseBn . ' ' . $villageBn . ' ' . $postOfcBn);
    $addrPartsEn = trim($houseEn . ' ' . $villageEn . ' ' . $postOfcEn);
    $addr = [
        'div' => (string)$geoDiv,
        'dist' => (string)$geoDist,
        'city' => (string)$geoCity,
        'union' => $geoUnion > 0 ? (string)$geoUnion : '',
        'ward' => $geoWard > 0 ? (string)$geoWard : '',
        'area' => $geoArea > 0 ? (string)$geoArea : '',
        'kind' => $wardKind,
        'postOfcBn' => $postOfcBn,
        'postOfcEn' => $postOfcEn,
        'villageBn' => $villageBn,
        'villageEn' => $villageEn,
        'houseBn' => $houseBn,
        'houseEn' => $houseEn,
        'postCode' => $postCode,
        'location' => (string)$locationId,
        'addrBn' => $addrPartsBn,
        'addrEn' => $addrPartsEn,
    ];
    $addrFullBn = implode(', ', array_filter([
        $houseBn,
        $villageBn,
        $postOfcBn,
        $geoUnionName,
        $geoCityName,
        $geoDistName,
        $geoDivName,
        'বাংলাদেশ',
    ], function ($v) {
        return trim((string)$v) !== '';
    }));
    $addrFullEn = implode(', ', array_filter([
        $houseEn,
        $villageEn,
        $postOfcEn,
        $geoUnionNameEn,
        $geoCityNameEn,
        $geoDistNameEn,
        $geoDivNameEn,
        'BANGLADESH',
    ], function ($v) {
        return trim((string)$v) !== '';
    }));
    $genderLabel = ['MALE' => 'পুরুষ', 'FEMALE' => 'মহিলা', 'THIRD_GENDER' => 'তৃতীয় লিঙ্গ'][$gender] ?? $gender;
    $relationLabel = [
        'SELF' => 'নিজে',
        'FATHER' => 'পিতা',
        'MOTHER' => 'মাতা',
        'GRANDFATHER' => 'দাদা',
        'GRANDMOTHER' => 'দাদি',
        'MATERNALGRANDFATHER' => 'নানা',
        'MATERNALGRANDMOTHER' => 'নানি',
        'GUARDIAN' => 'অভিভাবক',
        'OTHERS' => 'অন্যান্য',
    ][$relation] ?? $relation;
    $attachmentSummary = [];
    foreach ($attachments as $a) {
        $attachmentSummary[] = [
            'type' => (string)($a['type'] ?? ''),
            'type_name' => (string)($a['typeName'] ?? ''),
            'name' => (string)($a['name'] ?? ''),
        ];
    }
    $body = [
        '_csrf' => $state['token'],
        'officeAddressType' => 'BIRTHPLACE',
        'officeId' => '0',
        'geoLocationId' => (string)$locationId,
        'officeAddrCountry' => '1',
        'officeAddrCity' => '-1',
        'officeAddrOffice' => '',
        'personNameBn' => $fullBn,
        'personNameEn' => $fullEn,
        'personInfoForBirth.personNameBn' => $fullBn,
        'personInfoForBirth.personNameEn' => $fullEn,
        'personInfoForBirth.personFirstNameBn' => $firstBn,
        'personInfoForBirth.personLastNameBn' => $lastBn,
        'personInfoForBirth.personFirstNameEn' => $firstEn,
        'personInfoForBirth.personLastNameEn' => $lastEn,
        'personInfoForBirth.personBirthDate' => $dob,
        'personInfoForBirth.thChild' => (string)$thChild,
        'personInfoForBirth.gender' => $gender,
        'personInfoForBirth.personNid' => $nid,
        'religion' => 'NOT_APPLICABLE',
        'personInfoForBirth.religionOther' => '',
        'father.id' => '',
        'personInfoForBirth.father.ubrn' => $fatherUbrn,
        'personInfoForBirth.father.personBirthDate' => $fatherDob,
        'personInfoForBirth.father.personNameBn' => $fatherFullBn,
        'personInfoForBirth.father.personNameEn' => $fatherFullEn,
        'personInfoForBirth.father.passportNumber' => ff_post('fatherPassport'),
        'personInfoForBirth.father.personNationality' => '1',
        'mother.id' => '',
        'personInfoForBirth.mother.ubrn' => $motherUbrn,
        'personInfoForBirth.mother.personBirthDate' => $motherDob,
        'personInfoForBirth.mother.personNameBn' => $motherFullBn,
        'personInfoForBirth.mother.personNameEn' => $motherFullEn,
        'personInfoForBirth.mother.passportNumber' => ff_post('motherPassport'),
        'personInfoForBirth.mother.personNationality' => '1',
        'copyBirthPlaceToPermAddr' => 'yes',
        'copyPermAddrToPrsntAddr' => 'yes',
        'relationWithApplicant' => $relation,
        'applicantName' => $applicantName,
        'applicantBrn' => $applicantBrn,
        'applicantDob' => $applicantDob,
        'applicantNotParentsNid' => $applicantNid,
        'applicantAddress' => $addrPartsEn,
        'phone' => $phone,
        'email' => $email,
        'otp' => $otp,
        'declaration' => 'on',
        'personImage' => '',
        'redirect' => '',
    ];
    $body += ff_group_values('birthPlace', $addr);
    $body += ff_group_values('permAddr', $addr);
    $body += ff_group_values('prsntAddr', $addr);
    $body['attachments'] = [];
    foreach ($attachments as $a) {
        $body['attachments'][] = (string)$a['id'];
    }
    $postHeaders = [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        'Origin: ' . FF_UP,
        'Referer: ' . FF_UP . '/br/application',
        'Sec-Fetch-Dest: document',
        'Sec-Fetch-Mode: navigate',
        'Sec-Fetch-Site: same-origin',
        'Sec-Fetch-User: ?1',
        'Upgrade-Insecure-Requests: 1',
    ];
    $getHeaders = [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
        'Referer: ' . FF_UP . '/br/application',
        'Sec-Fetch-Dest: document',
        'Sec-Fetch-Mode: navigate',
        'Sec-Fetch-Site: same-origin',
        'Sec-Fetch-User: ?1',
        'Upgrade-Insecure-Requests: 1',
    ];
    // One full submit attempt against BDRIS with the given state's
    // CSRF token, following redirects like a browser navigation.
    // 'login' in the result means BDRIS bounced us to its login
    // screen mid-flow — its server-side session is dead.
    $attempt = static function (array $st) use ($sid, $body, $postHeaders, $getHeaders): array {
        $b = $body;
        $b['_csrf'] = (string)$st['token'];
        $pairs = [];
        foreach ($b as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $vv) {
                    $pairs[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$vv);
                }
            } else {
                $pairs[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
            }
        }
        $page = ff_http($sid, FF_UP . '/br/application', implode('&', $pairs), $postHeaders);
        $loc = ff_abs((string)$page['redirect']);
        $hops = 0;
        while ($loc !== '' && $hops < 4) {
            if (ff_is_login($loc)) {
                return ['page' => $page, 'login' => true];
            }
            $page = ff_http($sid, $loc, null, $getHeaders);
            $loc = ff_abs((string)$page['redirect']);
            $hops++;
        }
        return ['page' => $page, 'login' => false];
    };
    // A BDRIS session expiry is a pre-submission rejection: BDRIS
    // answers with its login screen, or with the application page
    // carrying a "session has expired" toast, and records nothing.
    // Detect exactly that outcome — an extracted application number
    // means the submission DID go through and must never be retried.
    $isExpired = static function (array $att): bool {
        if (!empty($att['login'])) {
            return true;
        }
        $html = (string)($att['page']['body'] ?? '');
        [$appNo] = ff_extract_success($html, (string)($att['page']['url'] ?? ''));
        if ($appNo !== '') {
            return false;
        }
        return preg_match('/session\s+(?:has\s+)?expired/i', ff_plain($html)) === 1;
    };
    $att = $attempt($state);
    $retries = 0;
    while ($isExpired($att) && $retries < 2) {
        // Silently re-bootstrap — a fresh BDRIS session with its
        // matching CSRF token, exactly what the "please refresh the
        // page" message would make the user do by hand — and resend
        // the same form data. At most 2 retries (3 attempts total),
        // and only for this expiry outcome; any other error is
        // returned to the user without a retry.
        $state = ff_ensure($sid, $state, true);
        $att = $attempt($state);
        $retries++;
    }
    if ($isExpired($att)) {
        return ['ok' => false, 'message' => 'BDRIS সেশন শেষ হয়েছে, আবার চেষ্টা করুন'];
    }
    $page = $att['page'];
    $status = (int)$page['status'];
    $html = (string)$page['body'];
    if ($status < 200 || $status >= 400) {
        $msg = ff_extract_errors($html);
        return ['ok' => false, 'message' => $msg !== '' ? $msg : ('BDRIS HTTP ' . $status), 'debug' => mb_substr(ff_plain($html), 0, 500)];
    }
    [$app, $office, $deadline, $plain] = ff_extract_success($html, (string)$page['url']);
    if ($app !== '' || str_contains($plain, 'সফলভাবে') || (str_contains($plain, 'সফল') && (str_contains((string)$page['url'], 'success') || str_contains((string)$page['url'], 'application')))) {
        $details = [
            'application' => $app,
            'office' => $office,
            'office_union_id' => $geoUnion,
            'office_union_bn' => $ffOffice !== null ? (string)$ffOffice['bn'] : $geoUnionName,
            'deadline' => $deadline,
            'submitted_at' => date('d/m/Y, h:i A'),
            'submitted_iso' => date('c'),
            'name_bn' => $fullBn,
            'name_en' => $fullEn,
            'dob' => $dob,
            'gender' => $genderLabel,
            'th_child' => (string)$thChild,
            'nid' => $nid,
            'father_bn' => $fatherFullBn,
            'father_en' => $fatherFullEn,
            'father_dob' => $fatherDob,
            'father_ubrn' => $fatherUbrn,
            'mother_bn' => $motherFullBn,
            'mother_en' => $motherFullEn,
            'mother_dob' => $motherDob,
            'mother_ubrn' => $motherUbrn,
            'relation' => $relationLabel,
            'applicant_name' => $applicantName,
            'phone' => ff_phone_display($phone),
            'email' => $email,
            'address_bn' => $addrFullBn,
            'address_en' => $addrFullEn,
            'postcode' => $postCode,
            'attachments' => $attachmentSummary,
        ];
        ff_app_save($details);
        // Successful submit removes its own server draft (the one
        // exception to drafts-page-only deletion).
        $ffDraftId = (int) ff_post('serverDraftId');
        if ($ffDraftId > 0 && function_exists('bd_delete')) {
            bd_delete(bt_my_user_id(), $ffDraftId);
        }
        foreach ($state['attachments'] as $a) {
            if (is_array($a)) {
                ff_file_drop($sid, $a);
            }
        }
        $state['attachments'] = [];
        $state['verified'] = false;
        $state['otp_phone'] = '';
        $state['verified_at'] = 0;
        $state['otp_code'] = '';
        $state['verified_location'] = 0;
        $state['verified_applicant'] = '';
        $state['required_types'] = [];
        $result = [
            'ok' => true,
            'application' => $app,
            'office' => $office,
            'deadline' => $deadline,
            'message' => $app !== '' ? 'আবেদনপত্র সফলভাবে জমা হয়েছে' : 'আবেদন জমা হয়েছে',
            'details' => $details,
        ];
        if ($submitKey !== '') {
            // Remember which client intent produced this submission
            // so a repeated call with the same key (lost response,
            // network retry) returns this result instead of creating
            // a duplicate application.
            $state['submit_key'] = $submitKey;
            $state['submitted_result'] = $result;
        }
        ff_state_save($sid, $state);
        return $result;
    }
    $msg = ff_extract_errors($html);
    if ($msg === '' || strlen($msg) > 400) {
        $msg = 'আবেদন জমা হয়নি, তথ্য যাচাই করুন';
    }
    if (preg_match('/ওটিপি|otp/i', $msg)) {
        $state['verified'] = false;
        $state['verified_at'] = 0;
        $state['otp_phone'] = '';
        $state['otp_code'] = '';
        $state['verified_location'] = 0;
        $state['verified_applicant'] = '';
        ff_state_save($sid, $state);
    }
    return ['ok' => false, 'message' => $msg, 'debug' => mb_substr($plain, 0, 500)];
}

function ff_page_open(string $title): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    // ── Shell context (presentation only; reads the existing session) ──
    // Same role-aware shell as the BDRIS Tools dashboard (index.php):
    // admins get the admin tag/panel link, entrepreneurs the UDC one.
    $ffMe = function_exists('current_user') ? current_user() : null;
    $ffIsAdmin = function_exists('is_admin') ? is_admin() : false;
    $ffName = $ffMe
        ? (trim((string)($ffMe['fullname'] ?? '')) !== '' ? (string)$ffMe['fullname'] : (string)($ffMe['email'] ?? ''))
        : '';
    $ffPhoto = ($ffMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($ffMe['id'] ?? 0)) : '';
    $ffAvatar = 'https://repdoc.xyz' . ($ffPhoto !== '' ? $ffPhoto : repdoc_url($ffIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
    $ffPanelHome = $ffIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
    $ffProfile = $ffIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
    $ffRoleTag = $ffIsAdmin ? 'Admin' : 'UDC Panel';
    $ffLogout = repdoc_url('public/logout.php');
    $ffSite = repdoc_url('');
    $ffTopTitle = $title === 'জন্ম নিবন্ধন আবেদন ফর্ম' ? 'জন্ম নিবন্ধন' : ($title === 'আবেদন জমা হয়েছে' ? 'জন্ম আবেদন — রেজাল্ট' : $title);
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>' . ff_h($title) . '</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=39">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem(\'bdris-tools-rail\') === \'1\') document.documentElement.classList.add(\'bt-rail\'); } catch (e) {}</script>
</head>
<body class="bt-form">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar ' . ($ffIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc') . '" id="btSidebar" aria-label="' . ff_h($ffRoleTag) . ' panel">
  ' . ($ffIsAdmin ? '
  <div class="bt-brand-row">
    <a class="bt-brand" href="' . ff_h($ffPanelHome) . '" aria-label="Repdoc ' . ff_h($ffRoleTag) . ' — প্যানেল হোম">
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
  <a class="bt-brand-udc" href="' . ff_h($ffPanelHome) . '" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>') . '

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link is-active" href="form.php" aria-current="page"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    ' . bd_sidebar_link('') . '
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    ' . ($ffIsAdmin ? '<a class="bt-link" href="find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a>' : '') . '
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="' . ff_h($ffProfile) . '" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="' . ff_h($ffAvatar) . '" alt="" aria-hidden="true">
    <span class="bt-who"><strong>' . ff_h($ffName) . '</strong><span>' . ff_h($ffRoleTag) . '</span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="' . ff_h($ffSite) . '" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="' . ff_h($ffLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="' . ff_h($ffPanelHome) . '" aria-label="Repdoc ' . ff_h($ffRoleTag) . ' — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title">' . ($ffIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>') . '<span class="bt-crumb-cur">' . ff_h($ffTopTitle) . '</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="' . ff_h($ffProfile) . '" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="' . ff_h($ffAvatar) . '" alt="" aria-hidden="true">
        <span class="bt-who"><strong>' . ff_h($ffName) . '</strong></span>
      </a>
      <a class="bt-icon-btn" href="' . ff_h($ffLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap">';
    require __DIR__ . '/marquee.php';
    echo '</div>
';
}

function ff_page_close(): void
{
    // Footer last-updated date (owner rule): latest mtime of this page,
    // the shared shell CSS and the shell JS, in Bangla (Dhaka).
    $ffUpdatedTs = max(
        (int)@filemtime(__FILE__),
        (int)@filemtime(__DIR__ . '/assets/bdris-redesign.css'),
        (int)@filemtime(__DIR__ . '/assets/bdris-shell.js')
    );
    if ($ffUpdatedTs <= 0) {
        $ffUpdatedTs = time();
    }
    $ffUpdatedDt = (new DateTimeImmutable('@' . $ffUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
    $ffBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    $ffUpdated = strtr(
        $ffUpdatedDt->format('j') . ' ' . $ffBnMonths[(int)$ffUpdatedDt->format('n') - 1] . ' ' . $ffUpdatedDt->format('Y'),
        ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
    );
    echo str_replace('%%BDRIS_UPDATED%%', ff_h($ffUpdated), <<<'HTML'
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: %%BDRIS_UPDATED%%</span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a class="is-active" href="form.php" aria-current="page"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<div class="err-pop-overlay" id="ffErrPop" hidden>
    <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="ffErrPopMsg">
        <span class="err-pop-icon" aria-hidden="true"><span class="mi">error</span></span>
        <p class="err-pop-msg" id="ffErrPopMsg"></p>
        <button type="button" class="btn btn-main err-pop-btn" id="ffErrPopBtn">ঠিক আছে</button>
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
<script>
(function () {
    var pop = document.getElementById('ffErrPop');
    if (!pop) return;
    var popMsg = document.getElementById('ffErrPopMsg');
    var popBtn = document.getElementById('ffErrPopBtn');
    var lastFocus = null;
    // Same behaviour as the login page popup: the error floats over
    // the page — the page itself never scrolls or moves.
    function showErrPop(msg) {
        if (!msg) return;
        if (pop.hidden) lastFocus = document.activeElement;
        popMsg.textContent = msg;
        pop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (popBtn) popBtn.focus();
    }
    function closeErrPop() {
        if (pop.hidden) return;
        pop.hidden = true;
        document.body.style.overflow = '';
        if (lastFocus && lastFocus.focus && document.contains(lastFocus)) lastFocus.focus();
        lastFocus = null;
    }
    window.ffShowErrPop = showErrPop;
    window.ffCloseErrPop = closeErrPop;
    if (popBtn) popBtn.addEventListener('click', closeErrPop);
    // Error popup only: Esc / backdrop dismiss it (the confirm and
    // failure popups stay button-only). Tab is trapped inside.
    pop.addEventListener('click', function (e) { if (e.target === pop) closeErrPop(); });
    document.addEventListener('keydown', function (e) {
        if (pop.hidden) return;
        if (e.key === 'Escape') { e.preventDefault(); closeErrPop(); return; }
        if (e.key === 'Tab') {
            e.preventDefault();
            if (popBtn) popBtn.focus();
        }
    });
    if (window.__ffBootError) { showErrPop(window.__ffBootError); window.__ffBootError = ''; }
})();
</script>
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

  function setRail(on) {
    document.documentElement.classList.toggle('bt-rail', on);
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
    var rb = document.getElementById('btRailBtn');
    if (rb) rb.setAttribute('aria-pressed', on ? 'true' : 'false');
    var cb = document.getElementById('btCollapse');
    if (cb) cb.innerHTML = '<span class="mi" aria-hidden="true">' + (on ? 'chevron_right' : 'chevron_left') + '</span>';
  }
  var railBtn = document.getElementById('btRailBtn');
  if (railBtn) railBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  var collapseBtn = document.getElementById('btCollapse');
  if (collapseBtn) collapseBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  if (document.documentElement.classList.contains('bt-rail')) setRail(true);

  /* Sidebar menu filter (same behaviour as the panel layouts). */
  var search = document.getElementById('btNavSearch');
  if (search) {
    var links = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-link'));
    var labels = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-side-label'));
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      links.forEach(function (a) {
        a.style.display = q === '' || a.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
      labels.forEach(function (p) { p.style.display = q === '' ? '' : 'none'; });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/^(input|textarea|select)$/i.test((e.target && e.target.tagName) || '')) {
        e.preventDefault();
        search.focus();
      }
    });
  }
})();
</script>
<script src="assets/bdris-shell.js?v=2"></script>
</body>
</html>
HTML);
}

function ff_render_result(array $result): void
{
    $ok = !empty($result['ok']);
    if (!$ok) {
        ff_page_open('আবেদন সম্পন্ন হয়নি');
        ?>
        <div class="result bad">
        <div class="result-top"><div class="result-mark">!</div><h1>আবেদন সম্পন্ন হয়নি</h1><p><?php echo ff_h((string)($result['message'] ?? 'আবার চেষ্টা করুন')); ?></p></div>
        <div class="result-body">
        <div class="notice" style="border-color:#f3c5bf;background:#fef5f4;color:#7a1f17"><?php echo ff_h((string)($result['message'] ?? 'অনুগ্রহ করে তথ্য যাচাই করে আবার চেষ্টা করুন')); ?></div>
        <?php if (!empty($result['debug'])) { ?><details class="debug"><summary>প্রযুক্তিগত তথ্য</summary><pre><?php echo ff_h((string)$result['debug']); ?></pre></details><?php } ?>
        <div class="actions"><a class="btn btn-main" href="<?php echo ff_h(basename(__FILE__)); ?>">ফিরে যান</a></div>
        </div></div>
        <?php
        ff_page_close();
        return;
    }
    $d = is_array($result['details'] ?? null) ? $result['details'] : [];
    $val = function (string $k, string $fallback = '—') use ($d): string {
        $v = $d[$k] ?? '';
        return trim((string)$v) !== '' ? (string)$v : $fallback;
    };
    $row = function (string $label, string $value): void {
        if (trim($value) === '' || $value === '—') {
            return;
        }
        echo '<span>' . ff_h($label) . '</span><strong>' . ff_h($value) . '</strong>';
    };
    $app = $val('application', (string)($result['application'] ?? '—'));
    // The saved record's key is the application number sanitized the
    // exact same way ff_app_save() derives it; copy.php?id= takes
    // that key (the same link saved.php builds for a record).
    $copyKey = preg_replace('/[^0-9A-Za-z_-]/', '', $app);
    $copyUrl = $copyKey !== '' ? 'copy.php?id=' . rawurlencode($copyKey) : '';
    $bnDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    $dobEn = str_replace($bnDigits, ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $val('dob'));
    $nameBn = $val('name_bn');
    $fatherBn = $val('father_bn');
    $motherBn = $val('mother_bn');
    $copyText = "জন্ম নিবন্ধন\n\n" . $app . "\n\n" . $nameBn . ' | ' . $fatherBn . ' | ' . $motherBn;
    $deadline = trim((string)($d['deadline'] ?? ($result['deadline'] ?? '')));
    if ($deadline === '—') $deadline = '';
    $deadlineBn = strtr($deadline, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    ff_page_open('আবেদন জমা হয়েছে');
    ?>
    <div class="bd-result">
    <div class="bd-id-card">
    <div><span class="bd-result-success"><span class="mi" aria-hidden="true">check_circle</span>সফলভাবে জমা হয়েছে</span></div>
    <span class="bd-id-label">আবেদন আইডি</span>
    <div class="bd-id-row">
    <strong class="bd-id-value"><?php echo ff_h($app); ?></strong>
    <button type="button" class="bd-copy-btn" id="bdCopyBtn"><span class="mi" aria-hidden="true">content_copy</span><span id="bdCopyBtnText">কপি করুন</span></button>
    </div>
    <div class="bd-id-summary">
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>নাম</span><strong><?php echo ff_h($nameBn); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">calendar_month</span>জন্ম তারিখ</span><strong><?php echo ff_h($dobEn); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>পিতার নাম</span><strong><?php echo ff_h($fatherBn); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>মাতার নাম</span><strong><?php echo ff_h($motherBn); ?></strong></div>
    </div>
    <?php if ($deadlineBn !== '') { ?><div class="bd-result-deadline"><span class="mi" aria-hidden="true">schedule</span><span>সনদ সংগ্রহের শেষ তারিখ: <b><?php echo ff_h($deadlineBn); ?></b> — এই তারিখের মধ্যে আবেদন কপি নিয়ে কার্যালয়ে যোগাযোগ করুন।</span></div><?php } ?>
    </div>
    <div class="bd-result-actions">
    <?php if ($copyUrl !== '') { ?><a class="bd-btn bd-btn-main" href="<?php echo ff_h($copyUrl); ?>" target="_blank" rel="noopener"><span class="mi" aria-hidden="true">description</span>আবেদন কপি প্রিন্ট</a><?php } ?>
    <a class="bd-btn bd-btn-ghost" href="<?php echo ff_h(basename(__FILE__) . '?new=1'); ?>"><span class="mi" aria-hidden="true">add</span>নতুন আবেদন</a>
    <a class="bd-btn bd-btn-ghost" href="saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত আবেদন</a>
    </div>
    </div>
    <?php bt_house_ad('birth-result'); ?>
    <script>
    (function () {
        var btn = document.getElementById('bdCopyBtn');
        if (!btn) return;
        var txt = document.getElementById('bdCopyBtnText');
        var data = <?php echo json_encode($copyText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        var copyLock = false;
        function unlockCopy(delay) {
            setTimeout(function () {
                copyLock = false;
                btn.disabled = false;
                btn.classList.remove('btn-busy');
                btn.removeAttribute('aria-busy');
                btn.classList.remove('is-copied');
                if (txt) txt.textContent = 'কপি করুন';
            }, delay);
        }
        function done() {
            btn.classList.add('is-copied');
            if (txt) txt.textContent = 'কপি হয়েছে';
            if (typeof toast === 'function') toast('কপি হয়েছে');
            unlockCopy(2200);
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = data;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok=false; try { ok=document.execCommand('copy'); } catch (e) {} if(ok){done();}else{if(txt)txt.textContent='কপি করা যায়নি';unlockCopy(2600);}
            document.body.removeChild(ta);
        }
        btn.addEventListener('click', function () {
            if (copyLock || btn.disabled) return;
            copyLock = true;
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
    ff_page_close();
}

/**
 * লোকাল সার্চ (owner 2026-12-13): exact 17-digit BRN lookup in the
 * private Balua dataset for the father/mother sections. Balua-union
 * users only (entrepreneur or admin), enforced here server-side —
 * non-eligible users get a generic 403 and never see the button.
 * Returns name bn/en + dob + brn only. Audit-logged with a masked
 * BRN (never the full number).
 */
function ff_action_local_search(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        ff_json(['ok' => false, 'message' => 'অজানা অনুরোধ'], 405);
    }
    $in = ff_input();
    if (!csrf_verify_request() && !csrf_verify(is_string($in['csrf_token'] ?? null) ? $in['csrf_token'] : null)) {
        ff_json(['ok' => false, 'code' => 'csrf', 'message' => 'নিরাপত্তা টোকেন মেলেনি — আবার চেষ্টা করুন।'], 403);
    }
    if (!ls_current_user_balua_eligible()) {
        ff_json(['ok' => false, 'message' => 'এই সুবিধাটি আপনার অ্যাকাউন্টের জন্য নয়।'], 403);
    }
    $me = current_user();
    $uid = $me ? (int)($me['id'] ?? 0) : 0;
    $rl = repdoc_rate_limit('local_search', (string)$uid, 30, 3600);
    if (empty($rl['ok'])) {
        ff_json(['ok' => false, 'message' => 'অনেক বেশি সার্চ হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন।'], 429);
    }
    $type = ff_val($in, 'type') === 'mother' ? 'mother' : 'father';
    $brn = ls_normalize_brn(ff_val($in, 'ubrn'));
    if (strlen($brn) !== 17) {
        ff_json(['ok' => false, 'message' => '১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন।'], 422);
    }
    $pdo = ls_open_db();
    if ($pdo === null) {
        ff_json(['ok' => false, 'message' => 'লোকাল রেকর্ড এখন পাওয়া যাচ্ছে না — হাতে লিখুন।'], 503);
    }
    $row = ls_lookup_parent($brn, $pdo);
    $found = is_array($row);
    try {
        $db = repdoc_db();
        if ($db) {
            $db->prepare('INSERT INTO usage_log (user_id, tool_key, status, detail, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, 'local_search', $found ? 'matched' : 'no_match',
                    json_encode(['parent' => $type, 'brn' => ls_mask_brn($brn)], JSON_UNESCAPED_UNICODE),
                    date('Y-m-d H:i:s')]);
        }
    } catch (Throwable $e) {
        // Audit failure must not break the search.
    }
    if (!$found) {
        ff_json(['ok' => true, 'found' => false,
            'message' => 'বালুয়ার রেকর্ডে তথ্য নেই — হাতে লিখুন']);
    }
    $gender = strtoupper(trim((string)($row['gender'] ?? '')));
    $mismatch = ($type === 'father' && $gender === 'FEMALE')
        || ($type === 'mother' && $gender === 'MALE');
    $clean = static function ($v): string {
        $s = trim((string)($v ?? ''));
        return $s === 'N/A' ? '' : $s;
    };
    ff_json(['ok' => true, 'found' => true,
        'name_bn' => $clean($row['name_bn'] ?? ''),
        'name_en' => $clean($row['name_en'] ?? ''),
        'dob' => $clean($row['dob'] ?? ''),
        'brn' => $brn,
        'gender_mismatch' => $mismatch,
        'message' => 'তথ্য পাওয়া গেছে']);
}

/**
 * E-Search (owner 2026-12-13): father/mother name lookup on the
 * main BDRIS portal (প্রতিলিপি V2 API) by BRN + DOB, open to every form user
 * (login + subscription via guard.php; no Balua limit). The human
 * solves the portal captcha in a popup; the portal session stays
 * server-side, bound to this user + parent type + BRN + DOB, and is
 * single-use, 120-second expiry. Returns name bn/en only
 * (V2 API gives no gender — owner accepted 2026-12-24). Rate limit 50 verify attempts per
 * hour per user; audit-logged with a masked BRN. E-Search only
 * brings the name — সরকারি যাচাই (2013+ rule) is unchanged.
 */
function ff_everify_guard(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        ff_json(['ok' => false, 'message' => 'অজানা অনুরোধ'], 405);
    }
    $in = ff_input();
    if (!csrf_verify_request() && !csrf_verify(is_string($in['csrf_token'] ?? null) ? $in['csrf_token'] : null)) {
        ff_json(['ok' => false, 'code' => 'csrf', 'message' => 'নিরাপত্তা টোকেন মেলেনি — আবার চেষ্টা করুন।'], 403);
    }
    $me = current_user();
    $uid = $me ? (int)($me['id'] ?? 0) : 0;
    if ($uid <= 0) {
        ff_json(['ok' => false, 'message' => 'আগে লগইন করুন।'], 403);
    }
    $type = ff_val($in, 'type') === 'mother' ? 'mother' : 'father';
    $brn = bv2_normalize_brn(ff_val($in, 'ubrn'));
    if (strlen($brn) !== 17) {
        ff_json(['ok' => false, 'message' => '১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন।'], 422);
    }
    $dob = bv2_dob_to_ymd(ff_val($in, 'dob'));
    if ($dob === '') {
        ff_json(['ok' => false, 'message' => 'জন্ম তারিখ DD/MM/YYYY আকারে দিন।'], 422);
    }
    return [$in, $uid, $type, $brn, $dob];
}

function ff_action_everify_captcha(): void
{
    if (bdris_closed_now()) {
        ff_json(['ok' => false, 'code' => 'bdris_closed', 'message' => bdris_closed_message()], 503);
    }
    [, $uid, $type, $brn, $dob] = ff_everify_guard();
    // প্রতিলিপি V2 API (main BDRIS portal) — captcha inline base64 PNG,
    // one-shot, 120-second window (owner 2026-12-24).
    $init = bv2_init_session();
    $session = !empty($init['ok']) ? bv2_get_session() : null;
    if (!$session || empty($session['captcha_base64'])) {
        ff_json(['ok' => false, 'code' => 'down',
            'message' => 'BDRIS সার্ভিস এখন পাওয়া যাচ্ছে না — কিছুক্ষণ পরে আবার চেষ্টা করুন।'], 503);
    }
    $_SESSION['ff_everify'] = [
        'uid' => $uid,
        'type' => $type,
        'brn' => $brn,
        'dob' => $dob,
        'expires' => time() + 120,
    ];
    ff_json(['ok' => true,
        'captcha_base64' => (string)$session['captcha_base64'],
        'captcha_mime' => 'image/png']);
}

function ff_action_everify_verify(): void
{
    if (bdris_closed_now()) {
        ff_json(['ok' => false, 'code' => 'bdris_closed', 'message' => bdris_closed_message()], 503);
    }
    [$in, $uid, $type, $brn, $dob] = ff_everify_guard();
    $answer = ff_val($in, 'captcha_answer');
    if ($answer === '') {
        ff_json(['ok' => false, 'code' => 'captcha', 'message' => 'ক্যাপচার উত্তরটি লিখুন।'], 422);
    }
    $rl = repdoc_rate_limit('everify_search', (string)$uid, 50, 3600);
    if (empty($rl['ok'])) {
        ff_json(['ok' => false, 'message' => 'অনেক বেশি যাচাই হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন।'], 429);
    }
    $saved = $_SESSION['ff_everify'] ?? null;
    unset($_SESSION['ff_everify']); // single-use, whatever happens next
    if (!is_array($saved)
        || (int)($saved['uid'] ?? 0) !== $uid
        || ($saved['type'] ?? '') !== $type
        || ($saved['brn'] ?? '') !== $brn
        || ($saved['dob'] ?? '') !== $dob
        || (int)($saved['expires'] ?? 0) < time()) {
        ff_json(['ok' => false, 'code' => 'captcha_expired',
            'message' => 'ক্যাপচার মেয়াদ শেষ — নতুন ক্যাপচা নিয়ে আবার চেষ্টা করুন।'], 410);
    }
    // Portal wants DD/MM/YYYY; guard normalized to YYYY-MM-DD.
    $dobPortal = date('d/m/Y', strtotime($dob));
    $result = bv2_search($brn, $dobPortal, $answer);
    // Captcha is one-shot — next attempt needs a fresh portal session.
    unset($_SESSION['ff_bdris_v2']);
    if (!empty($result['ok'])) {
        $kind = !empty($result['records']) ? 'ok' : 'no_match';
    } else {
        $errText = implode(' ', array_map('strval', (array)($result['errors'] ?? [])));
        if (stripos($errText, 'captcha') !== false || stripos($errText, 'ক্যাপচা') !== false) {
            $kind = 'captcha';
        } elseif (stripos($errText, 'expired') !== false) {
            $kind = 'captcha_expired';
        } else {
            $kind = 'down';
        }
    }
    try {
        $db = repdoc_db();
        if ($db) {
            $db->prepare('INSERT INTO usage_log (user_id, tool_key, status, detail, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, 'everify_search', $kind,
                    json_encode(['parent' => $type, 'brn' => bv2_mask_brn($brn)], JSON_UNESCAPED_UNICODE),
                    date('Y-m-d H:i:s')]);
        }
    } catch (Throwable $e) {
        // Audit failure must not break the search.
    }
    if ($kind === 'captcha') {
        ff_json(['ok' => false, 'code' => 'captcha',
            'message' => 'ক্যাপচা মেলেনি — নতুন ক্যাপচা দেখে আবার লিখুন।'], 422);
    }
    if ($kind === 'captcha_expired') {
        ff_json(['ok' => false, 'code' => 'captcha_expired',
            'message' => 'ক্যাপচার মেয়াদ শেষ (২ মিনিট) — নতুন ক্যাপচা নিয়ে আবার চেষ্টা করুন।'], 410);
    }
    if ($kind === 'no_match') {
        ff_json(['ok' => true, 'found' => false,
            'message' => 'তথ্য পাওয়া যায়নি — নম্বর ও জন্ম তারিখ মিলিয়ে দেখুন']);
    }
    if ($kind !== 'ok') {
        ff_json(['ok' => false, 'code' => 'down',
            'message' => 'BDRIS সার্ভিস এখন পাওয়া যাচ্ছে না — কিছুক্ষণ পরে আবার চেষ্টা করুন।'], 503);
    }
    $record = is_array($result['records'][0] ?? null) ? $result['records'][0] : [];
    $clean = static function ($v): string {
        $s = trim((string)($v ?? ''));
        return $s === 'N/A' ? '' : $s;
    };
    // V2 API লিঙ্গ দেয় না — gender mismatch সতর্কতা নেই (মালিকের সিদ্ধান্ত
    // 2026-12-24: মূল যাচাইয়ে আছে)। নামই বসে, আগের মতো।
    ff_json(['ok' => true, 'found' => true,
        'name_bn' => $clean($record['personNameBn'] ?? ''),
        'name_en' => $clean($record['personNameEn'] ?? ''),
        'gender_mismatch' => false,
        'message' => 'তথ্য পাওয়া গেছে']);
}

$ffAction = isset($_GET['action']) ? trim((string)$_GET['action']) : '';
if ($ffAction !== '') {
    if ($ffAction === 'local_search') {
        ff_action_local_search();
    }
    if ($ffAction === 'everify_captcha') {
        ff_action_everify_captcha();
    }
    if ($ffAction === 'everify_verify') {
        ff_action_everify_verify();
    }
    $ffSid = ff_sid();
    if ($ffAction === 'file') {
        ff_action_file($ffSid, ff_val($_GET, 'id'));
    }
    $ffLock = null;
    $ffCode = 200;
    try {
        $ffLock = ff_lock($ffSid);
        $ffState = ff_state($ffSid);
        switch ($ffAction) {
            case 'geo':
                $ffResult = ff_action_geo($ffSid, $ffState);
                break;
            case 'attachment_types':
                $ffResult = ff_action_types($ffSid, $ffState);
                break;
            case 'parent_info':
                $ffResult = ff_action_parent_info($ffSid, $ffState);
                break;
            case 'upload':
                $ffResult = ff_action_upload($ffSid, $ffState);
                break;
            case 'remove':
                $ffResult = ff_action_remove($ffSid, $ffState);
                break;
            case 'reuse':
                $ffResult = ff_action_reuse($ffSid, $ffState);
                break;
            case 'relay_poll':
                $ffResult = ff_action_relay_poll($ffSid, $ffState);
                break;
            case 'relay_poll_session':
                $ffResult = ff_action_relay_poll_session($ffSid, $ffState);
                break;
            case 'claude_confirm':
                $ffResult = ff_action_claude_confirm($ffSid, $ffState);
                break;
            case 'send_otp':
                $ffResult = ff_action_send_otp($ffSid, $ffState);
                break;
            case 'verify_otp':
                $ffResult = ff_action_verify_otp($ffSid, $ffState);
                break;
            case 'set_default_office':
                $ffResult = ff_action_set_default_office($ffSid, $ffState);
                break;
            case 'set_default_applicant':
                $ffResult = ff_action_set_default_applicant($ffSid, $ffState);
                break;
            case 'submit':
                $ffResult = ff_action_submit($ffSid, $ffState);
                break;
            default:
                $ffResult = ['ok' => false, 'message' => 'অজানা অনুরোধ'];
                $ffCode = 400;
        }
    } catch (Throwable $ffEx) {
        $ffResult = ['ok' => false, 'message' => $ffEx->getMessage()];
        $ffCode = 500;
    }
    if ($ffLock) {
        ff_unlock($ffLock);
        $ffLock = null;
    }
    if ($ffAction === 'submit' && !empty($ffResult['ok'])) {
        $ffResult['ff_done_at'] = time();
        $_SESSION['ff_result'] = $ffResult;
        // The application has moved on: no relay photo may still
        // arrive for this form state — cancel every open relay token
        // (single + session) bound to it.
        if (function_exists('pr_cancel_for_state')) {
            $ffOwner = bt_app_owner();
            pr_cancel_for_state((int) $ffOwner['user_id'], $ffSid);
        }
    }
    if ($ffAction === 'submit' && !ff_wants_json()) {
        unset($_SESSION['ff_result']);
        ff_render_result($ffResult);
        exit;
    }
    if (!isset($ffResult['ok']) || $ffResult['ok'] !== true) {
        $ffCode = $ffCode === 200 ? 422 : $ffCode;
    }
    ff_json($ffResult, $ffCode);
}

if (isset($_GET['new']) && $_GET['new'] === '1') {
    unset($_SESSION['ff_result']);
    header('Location: ' . basename(__FILE__));
    exit;
}
if (isset($_GET['done']) && $_GET['done'] === '1') {
    $ffDone = $_SESSION['ff_result'] ?? null;
    if (is_array($ffDone) && time() - (int)($ffDone['ff_done_at'] ?? 0) > 1800) {
        unset($_SESSION['ff_result']);
        $ffDone = null;
    }
    if (is_array($ffDone) && !empty($ffDone['ok'])) {
        ff_render_result($ffDone);
    } else {
        header('Location: ' . basename(__FILE__));
    }
    exit;
}

$ffSid = ff_sid();
$ffState = ff_state($ffSid);
$ffBootError = '';
$ffClosed = bdris_closed_now();
if (!$ffClosed) {
    try {
        $ffLock = ff_lock($ffSid);
        try {
            $ffState = ff_ensure($ffSid, $ffState);
        } finally {
            ff_unlock($ffLock);
        }
    } catch (Throwable $ffEx) {
        $ffBootError = $ffEx->getMessage();
    }
}
$ffAttachments = array_values($ffState['attachments']);
$ffVerified = !empty($ffState['verified']);
// While closed the form still opens for drafts/photos, so the UI
// must not treat the missing BDRIS session as "not ready".
$ffTokenReady = $ffState['token'] !== '' || $ffClosed;
$ffAttachJson = json_encode($ffAttachments, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$ffLocalSearch = ls_current_user_balua_eligible();
$ffOffices = ff_offices();
$ffDefaultOfficeId = ff_default_office_id();
$ffDefaultOffice = $ffOffices[$ffDefaultOfficeId] ?? $ffOffices[1356];
$ffOfficesList = [];
foreach ($ffOffices as $ffOff) {
    $ffOfficesList[] = [
        'id' => (int)$ffOff['id'],
        'bn' => (string)$ffOff['bn'],
        'en' => (string)$ffOff['en'],
        'level' => (int)$ffOff['level'],
        'wards' => array_values($ffOff['wards']),
    ];
}
$ffOfficesJson = json_encode($ffOfficesList, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$ffEffectiveApplicant = ff_effective_applicant();
$ffApplicantNeedsSetup = $ffEffectiveApplicant === null;
$ffApplicantName = $ffEffectiveApplicant !== null ? (string)$ffEffectiveApplicant['name_en'] : '';
$ffApplicantBrn = $ffEffectiveApplicant !== null ? (string)$ffEffectiveApplicant['brn'] : '';
$ffApplicantDob = $ffEffectiveApplicant !== null ? (string)$ffEffectiveApplicant['dob'] : '';
if ($ffApplicantNeedsSetup) {
    // No saved default and no admin fallback: offer the profile name
    // as a starting point when it is a valid English name.
    $ffCu = function_exists('current_user') ? current_user() : null;
    $ffProfileName = $ffCu ? trim((string)($ffCu['fullname'] ?? '')) : '';
    if ($ffProfileName !== '' && preg_match("/^[A-Za-z][A-Za-z0-9 .,'\\-()\\/&]*$/", $ffProfileName)) {
        $ffApplicantName = $ffProfileName;
    }
}
$ffAppCount = count(ff_apps_list());
ff_page_open('জন্ম নিবন্ধন আবেদন ফর্ম');
echo bdris_closed_banner_html();
?>
<?php if ($ffBootError !== '') { ?>
<script>window.__ffBootError=<?php echo json_encode('BDRIS সেশনে সংযোগ করা যায়নি: ' . $ffBootError . ' — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।', JSON_UNESCAPED_UNICODE); ?>;</script>
<?php } ?>
<div class="alert ok hidden bd-draft-bar" id="draftBar" role="status"><span class="bd-draft-ic" aria-hidden="true"><span class="mi">drafts</span></span><span class="bd-draft-txt">খসড়া থেকে তথ্য পুনরুদ্ধার করা হয়েছে<span class="bd-draft-time">সর্বশেষ সংরক্ষণ: <span id="draftTime">—</span></span><span class="bd-draft-bar-note">সার্ভারের খসড়া মুছতে খসড়া পেজে যান</span></span><button type="button" class="btn btn-ghost btn-sm" id="discardDraftBtn"><span class="mi" aria-hidden="true">delete</span>ব্রাউজার খসড়া মুছুন</button></div>
<form id="appForm" action="?action=submit" method="post" novalidate>

<div class="claude-banner hidden" id="claudeBanner" role="status"><span class="mi" aria-hidden="true">auto_awesome</span><span id="claudeBannerText">Muse থেকে তথ্য এসেছে</span><button type="button" class="x" id="claudeBannerX" aria-label="বারটি বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>
<div class="bd-autofill-bar"><button type="button" class="btn btn-ghost" id="bdDraftBtn"><span class="mi" aria-hidden="true">drafts</span>খসড়া <span data-bd-btn-count></span></button><?php if (function_exists('md_enabled') && md_enabled()) { ?><button type="button" class="btn btn-ghost" id="claudeSendBtn"><span class="mi" aria-hidden="true">auto_awesome</span>Muse-কে পাঠান</button><?php } ?></div>

<?php echo bd_popup_html(); ?>
<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">apartment</span></span><h2>নিবন্ধন কার্যালয়</h2><span class="bd-save-chip" id="autosaveChip"><span class="bd-save-ic" id="autosaveChipIcon"><span class="mi" aria-hidden="true">cloud_done</span></span><span id="autosaveChipText">অটো-সেভ চালু</span></span><span class="card-sub">জন্মস্থান অনুযায়ী কার্যালয় নির্ধারিত হবে</span></div><div class="card-body">
<div class="office"><span class="ic"><span class="mi" aria-hidden="true">apartment</span></span><div style="flex:1;min-width:220px"><strong id="officeTitle"><?php echo ff_h(ff_office_label($ffDefaultOffice)); ?></strong><small><span id="officeSub"><?php echo ff_h($ffDefaultOffice['bn']); ?>, সোনাতলা, বগুড়া, রাজশাহী</span> · ডিফল্ট কার্যালয়</small></div></div>
<label class="field" style="margin-top:12px"><span class="bd-sr-only">কার্যালয় নির্বাচন করুন</span><select id="officeSelect" style="width:100%" aria-label="কার্যালয় নির্বাচন করুন"><?php foreach ($ffOffices as $ffOff) { echo '<option value="' . (int)$ffOff['id'] . '"' . ((int)$ffOff['id'] === (int)$ffDefaultOffice['id'] ? ' selected' : '') . '>' . ff_h(ff_office_label($ffOff)) . '</option>'; } ?></select></label>
<input type="hidden" name="geoDiv" id="geoDiv" value="6">
<input type="hidden" name="geoDist" id="geoDist" value="52">
<input type="hidden" name="geoCity" id="geoCity" value="121">
<input type="hidden" name="geoUnion" id="geoUnion" value="<?php echo (int)$ffDefaultOffice['id']; ?>">
<input type="hidden" name="geoWard" id="geoWard" value="">
<input type="hidden" name="geoArea" id="geoArea" value="">
<input type="hidden" name="geoLocationId" id="geoLocationId" value="<?php echo (int)$ffDefaultOffice['id']; ?>">
<input type="hidden" name="geoCityLevel" id="geoCityLevel" value="3">
<input type="hidden" name="geoWardKind" id="geoWardKind" value="union">
<input type="hidden" name="geoDivName" id="geoDivName" value="রাজশাহী বিভাগ">
<input type="hidden" name="geoDistName" id="geoDistName" value="বগুড়া">
<input type="hidden" name="geoCityName" id="geoCityName" value="সোনাতলা">
<input type="hidden" name="geoUnionName" id="geoUnionName" value="<?php echo ff_h($ffDefaultOffice['bn']); ?>">
<input type="hidden" name="geoWardName" id="geoWardName" value="">
<input type="hidden" name="geoDivNameEn" id="geoDivNameEn" value="RAJSHAHI DIVISION">
<input type="hidden" name="geoDistNameEn" id="geoDistNameEn" value="BOGURA">
<input type="hidden" name="geoCityNameEn" id="geoCityNameEn" value="SONATOLA">
<input type="hidden" name="geoUnionNameEn" id="geoUnionNameEn" value="<?php echo ff_h($ffDefaultOffice['en']); ?>">
<input type="hidden" name="geoWardNameEn" id="geoWardNameEn" value="">
</div></section>

<section class="card" id="secChild"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">person</span></span><h2>আবেদনকারীর তথ্য</h2></div><div class="card-body">
<div class="grid2">
<input type="hidden" name="personFirstBn" id="personFirstBn" value="">
<label class="field"><span class="bd-sr-only">পুরো নাম (বাংলায়) *</span><input name="personLastBn" id="personLastBn" autocomplete="off" placeholder="পুরো নাম (বাংলায়) *" required></label>
<input type="hidden" name="personFirstEn" id="personFirstEn" value="">
<label class="field"><span class="bd-sr-only">পুরো নাম (ইংরেজিতে) *</span><input name="personLastEn" id="personLastEn" autocomplete="off" placeholder="পুরো নাম (ইংরেজিতে) *" required></label>
<label class="field"><span class="bd-sr-only">জন্ম তারিখ *</span><input name="dob" id="dob" placeholder="জন্ম তারিখ — DD/MM/YYYY *" inputmode="numeric" maxlength="10" required></label>
<div class="field"><span class="bd-sr-only" id="genderLabel">লিঙ্গ *</span><div class="bd-gender-picker" role="radiogroup" aria-labelledby="genderLabel"><button type="button" class="bd-gender-opt" data-gender="MALE" role="radio" aria-checked="false">পুরুষ</button><button type="button" class="bd-gender-opt" data-gender="FEMALE" role="radio" aria-checked="false">মহিলা</button><button type="button" class="bd-gender-opt" data-gender="THIRD_GENDER" role="radio" aria-checked="false">তৃতীয় লিঙ্গ</button></div><select name="gender" id="gender" class="bd-sr-select" required aria-label="লিঙ্গ"><option value="">লিঙ্গ নির্বাচন করুন</option><option value="FEMALE">মহিলা</option><option value="MALE">পুরুষ</option><option value="THIRD_GENDER">তৃতীয় লিঙ্গ</option></select></div>
<label class="field"><span class="bd-field-label">সন্তান সংখ্যা *</span><select name="thChild" id="thChild" required>
<option value="">সন্তান সংখ্যা *</option>
<?php $ffOrdinals = ['১ম সন্তান', '২য় সন্তান', '৩য় সন্তান', '৪র্থ সন্তান', '৫ম সন্তান', '৬ষ্ঠ সন্তান', '৭ম সন্তান', '৮ম সন্তান', '৯ম সন্তান', '১০ম সন্তান', '১১তম সন্তান']; foreach ($ffOrdinals as $ffOi => $ffOl) { echo '<option value="' . ($ffOi + 1) . '">' . ff_h($ffOl) . '</option>'; } ?>
</select></label>
<label class="field"><span class="bd-sr-only">জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)</span><input name="nid" id="nid" inputmode="numeric" maxlength="17" placeholder="জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)"></label>
</div>
<div class="name-preview">পুরো নাম: <strong id="namePreviewBn">—</strong> / <strong id="namePreviewEn">—</strong></div>
</div></section>

<section class="card" id="secAddress"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">home</span></span><h2>জন্মস্থানের ঠিকানা</h2></div><div class="card-body">
<div class="grid2">
<label class="field hidden"><span>দেশ <b>*</b></span><select id="birthPlaceCountry" disabled><option value="1" data-level="0" data-name-en="BANGLADESH" selected>বাংলাদেশ</option></select></label>
<label class="field hidden"><span>বিভাগ <b>*</b></span><select id="birthPlaceDiv" disabled><option value="6" data-level="1" data-name-en="RAJSHAHI DIVISION" selected>রাজশাহী বিভাগ</option></select></label>
<label class="field hidden"><span>জেলা <b>*</b></span><select id="birthPlaceDist" disabled><option value="52" data-level="2" data-name-en="BOGURA" selected>বগুড়া</option></select></label>
<label class="field hidden"><span>সিটি কর্পোরেশন,ক্যান্টনমেন্ট/উপজেলা <b>*</b></span><select id="birthPlaceCityCorpCantOrUpazila" disabled><option value="121" data-level="3" data-name-en="SONATOLA" selected>সোনাতলা</option></select></label>
<label class="field geo-union-row hidden"><span>পৌরসভা/ইউনিয়ন <b>*</b></span><select id="birthPlacePaurasavaOrUnion" disabled><option value="<?php echo (int)$ffDefaultOffice['id']; ?>" data-level="<?php echo (int)$ffDefaultOffice['level']; ?>" data-name-en="<?php echo ff_h($ffDefaultOffice['en']); ?>" selected><?php echo ff_h($ffDefaultOffice['bn']); ?></option></select></label>
<label class="field geo-ward-row"><span class="bd-sr-only">ওয়ার্ড *</span><select id="birthPlaceWardInPaurasavaOrUnion" required><option value="">ওয়ার্ড নির্বাচন করুন</option></select></label>
<label class="field hidden"><span>ডাকঘর (বাংলায়) <b>*</b></span><input id="birthPlacePostOfc" value="বালুয়াহাট ৫৮২৬" disabled><input type="hidden" name="birthPlacePostOfc" value="বালুয়াহাট ৫৮২৬"></label>
<label class="field hidden"><span>ডাকঘর (ইংরেজিতে) <b>*</b></span><input id="birthPlacePostOfcEn" value="Baluahat -5826" disabled><input type="hidden" name="birthPlacePostOfcEn" value="Baluahat -5826"></label>
<label class="field hidden"><span>গ্রাম/পাড়া/মহল্লা <b>*</b></span><input id="birthPlaceVilAreaTownBn" value="ডাকঘরঃ" disabled><input type="hidden" name="birthPlaceVilAreaTownBn" value="ডাকঘরঃ"></label>
<label class="field hidden"><span>গ্রাম/পাড়া/মহল্লা (ইংরেজি) <b>*</b></span><input id="birthPlaceVilAreaTownEn" value="Post:" disabled><input type="hidden" name="birthPlaceVilAreaTownEn" value="Post:"></label>
<label class="field" id="voterAreaRow"><span class="bd-sr-only">গ্রাম/এলাকা নির্বাচন</span><select id="voterArea" disabled><option value="">আগে ওয়ার্ড নির্বাচন করুন</option></select></label>
<div class="field span2" id="userVillagesMount" style="display:none"></div>
<label class="field hidden" id="manualVillageBnRow"><span class="bd-sr-only">গ্রাম (বাংলায়) *</span><input name="manualVillageBn" id="manualVillageBn" autocomplete="off" placeholder="গ্রাম (বাংলায়)"></label>
<label class="field hidden" id="manualVillageEnRow"><span class="bd-sr-only">Village (English) *</span><input name="manualVillageEn" id="manualVillageEn" autocomplete="off" placeholder="Village (English)"></label>
<label class="field hidden" id="manualPostBnRow"><span class="bd-sr-only">ডাকঘর (বাংলায়) *</span><input name="manualPostBn" id="manualPostBn" autocomplete="off" placeholder="ডাকঘর (বাংলায়) — যেমন: সোনাতলা ৫৮২০"></label>
<label class="field hidden" id="manualPostEnRow"><span class="bd-sr-only">Post office (English) *</span><input name="manualPostEn" id="manualPostEn" autocomplete="off" placeholder="Post office (English) — e.g. Sonatala -5820"></label>
<label class="field hidden"><span>বাসা ও সড়ক (নাম, নম্বর)</span><input name="birthPlaceHouseRoadBn" id="birthPlaceHouseRoadBn" value="গ্রামঃ "></label>
<label class="field hidden"><span>বাসা ও সড়ক (নাম, নম্বর) (ইংরেজি)</span><input name="birthPlaceHouseRoadEn" id="birthPlaceHouseRoadEn" value="Village: "></label>
</div>
</div></section>

<div class="parent-pair" id="secParents">
<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">person</span></span><h2>পিতার তথ্য</h2></div><div class="card-body">
<div class="grid2 parent-verify-fields ls-eligible" style="margin-bottom:12px">
<div class="field ls-brn-field"><span class="bd-sr-only">পিতার জন্ম নিবন্ধন নম্বর (ঐচ্ছিক)</span><div class="input-group ls-group"><input name="fatherUbrn" id="fatherUbrn" inputmode="numeric" maxlength="25" placeholder="পিতার জন্ম নিবন্ধন নম্বর (ঐচ্ছিক)" aria-label="পিতার জন্ম নিবন্ধন নম্বর"><?php if ($ffLocalSearch) { ?><button type="button" class="btn btn-ghost ls-btn" id="fatherLocalSearchBtn" data-type="father" aria-label="পিতার লোকাল সার্চ"><span class="mi" aria-hidden="true">search</span><span class="ls-btn-label">লোকাল সার্চ</span></button><?php } ?></div><?php if ($ffLocalSearch) { ?><span class="ls-status" id="fatherLocalSearchStatus" role="status" aria-live="polite"></span><?php } ?></div>
<div class="field"><span class="bd-sr-only">পিতার জন্ম তারিখ (ঐচ্ছিক)</span><div class="input-group ls-group"><input name="fatherDob" id="fatherDob" placeholder="পিতার জন্ম তারিখ (ঐচ্ছিক) — DD/MM/YYYY" inputmode="numeric" maxlength="14" aria-label="পিতার জন্ম তারিখ"><button type="button" class="btn btn-ghost ls-btn es-btn" id="fatherESearchBtn" data-type="father" aria-label="পিতার তথ্য BDRIS থেকে আনুন"><span class="mi" aria-hidden="true">travel_explore</span><span class="ls-btn-label">BDRIS</span></button></div><span class="ls-status" id="fatherESearchStatus" role="status" aria-live="polite"></span></div>
</div>
<div class="grid2">
<label class="field"><span class="bd-sr-only">পিতার নাম (বাংলায়) *</span><input name="fatherNameBn" id="fatherNameBn" placeholder="পিতার নাম (বাংলায়) *" required></label>
<div class="field"><span class="bd-sr-only">পিতার নাম (English) *</span><div class="input-group"><input name="fatherNameEn" id="fatherNameEn" aria-label="পিতার নাম (English)" placeholder="Father's name (English) *" required><button type="button" class="btn btn-ghost verify-btn hidden" id="fatherVerifyBtn" data-type="father" title="সরকারি যাচাই" aria-label="পিতার সরকারি যাচাই">যাচাই</button></div></div>
</div>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">person</span></span><h2>মাতার তথ্য</h2></div><div class="card-body">
<div class="grid2 parent-verify-fields ls-eligible" style="margin-bottom:12px">
<div class="field ls-brn-field"><span class="bd-sr-only">মাতার জন্ম নিবন্ধন নম্বর (ঐচ্ছিক)</span><div class="input-group ls-group"><input name="motherUbrn" id="motherUbrn" inputmode="numeric" maxlength="25" placeholder="মাতার জন্ম নিবন্ধন নম্বর (ঐচ্ছিক)" aria-label="মাতার জন্ম নিবন্ধন নম্বর"><?php if ($ffLocalSearch) { ?><button type="button" class="btn btn-ghost ls-btn" id="motherLocalSearchBtn" data-type="mother" aria-label="মাতার লোকাল সার্চ"><span class="mi" aria-hidden="true">search</span><span class="ls-btn-label">লোকাল সার্চ</span></button><?php } ?></div><?php if ($ffLocalSearch) { ?><span class="ls-status" id="motherLocalSearchStatus" role="status" aria-live="polite"></span><?php } ?></div>
<div class="field"><span class="bd-sr-only">মাতার জন্ম তারিখ (ঐচ্ছিক)</span><div class="input-group ls-group"><input name="motherDob" id="motherDob" placeholder="মাতার জন্ম তারিখ (ঐচ্ছিক) — DD/MM/YYYY" inputmode="numeric" maxlength="14" aria-label="মাতার জন্ম তারিখ"><button type="button" class="btn btn-ghost ls-btn es-btn" id="motherESearchBtn" data-type="mother" aria-label="মাতার তথ্য BDRIS থেকে আনুন"><span class="mi" aria-hidden="true">travel_explore</span><span class="ls-btn-label">BDRIS</span></button></div><span class="ls-status" id="motherESearchStatus" role="status" aria-live="polite"></span></div>
</div>
<div class="grid2">
<label class="field"><span class="bd-sr-only">মাতার নাম (বাংলায়) *</span><input name="motherNameBn" id="motherNameBn" placeholder="মাতার নাম (বাংলায়) *" required></label>
<div class="field"><span class="bd-sr-only">মাতার নাম (English) *</span><div class="input-group"><input name="motherNameEn" id="motherNameEn" aria-label="মাতার নাম (English)" placeholder="Mother's name (English) *" required><button type="button" class="btn btn-ghost verify-btn hidden" id="motherVerifyBtn" data-type="mother" title="সরকারি যাচাই" aria-label="মাতার সরকারি যাচাই">যাচাই</button></div></div>
</div>
</div></section>
</div>

<input type="hidden" name="relationWithApplicant" id="relationWithApplicant" value="OTHERS">
<input type="hidden" name="applicantNotParentsNid" id="applicantNotParentsNid" value="">

<section class="card" id="secDocs"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">upload_file</span></span><h2>সংযুক্তি</h2></div><div class="card-body">
<div class="uploader"><label class="field type-select"><span class="bd-sr-only">সংযুক্তির ধরন *</span><select id="attachmentType"><option value="">আগে জন্ম তারিখ দিন</option></select></label><div><button type="button" class="btn btn-ghost" id="uploadBtn"><span class="mi" aria-hidden="true">upload_file</span>আপলোড</button></div><div><button type="button" class="btn btn-ghost" id="pasteBtn"><span class="mi" aria-hidden="true">content_paste</span>পেস্ট</button></div><?php if (function_exists('pr_enabled') && pr_enabled()) { ?><div><button type="button" class="btn btn-ghost" id="relayAllBtn"><span class="mi" aria-hidden="true">smartphone</span>মোবাইল থেকে</button></div><?php } ?></div>
<div class="upload-prog hidden" id="uploadProg" role="status" aria-live="polite"><div class="bar"><i id="uploadFill"></i></div><span id="uploadProgText">0%</span></div>
<input type="file" id="fileInput" accept="image/jpeg,image/png,application/pdf" class="hidden">
<p class="paste-hint" style="margin:8px 0 0;font-size:12.5px;color:#5b6579">ছবি/ফাইল কপি করে <b>Ctrl+V</b> চাপলেও সংযুক্তি যোগ হবে — সিলেক্ট করা ধরনে, সেটা ভরা থাকলে পরের খালি ধরনে।</p>
<div id="typeHint" class="notice hidden"></div>
<div class="claude-pending hidden" id="claudePending" role="status" aria-live="polite">
<p class="claude-pending-head"><span class="mi" aria-hidden="true">photo_library</span>Muse থেকে ছবি এসেছে — নিশ্চিত করুন</p>
<p class="claude-pending-note">থাম্বনেইল দেখে নিন ছবি ঠিক ঘরে আছে কি না। প্রতিটি কার্ডে সংযুক্তির ধরন বদলানো যাবে। ভুল ছবি থাকলে বাদ দিন। নিশ্চিত করলে ছবি সংযুক্তি হিসেবে উঠবে।</p>
<div class="claude-thumbs" id="claudeThumbs"></div>
<button type="button" class="btn btn-main claude-confirm" id="claudeConfirmBtn"><span class="mi" aria-hidden="true">check_circle</span><span id="claudeConfirmText">সব ছবি নিশ্চিত করুন</span></button>
</div>
<div class="files" id="fileList"></div>
</div></section>

<?php if (function_exists('md_modal_html')) { echo md_modal_html(); } ?>
<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<div class="relay-modal hidden" id="relaySessionModal" role="dialog" aria-modal="true" aria-labelledby="relaySessionTitle">
<div class="relay-box wide">
<div class="relay-head"><span class="relay-hicon" aria-hidden="true"><span class="mi">qr_code_2</span></span><h3 id="relaySessionTitle">মোবাইল থেকে ছবি</h3><button type="button" class="relay-x" id="relaySessX" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button></div>
<div class="relay-body">
<div class="relay-qrcard">
<div class="relay-qr" id="relaySessQr"></div>
<div class="relay-count"><span class="mi" aria-hidden="true">timer</span><b id="relaySessCount">১০:০০</b></div>
</div>
<div class="relay-linkrow hidden" id="relaySessLinkRow">
<span class="relay-linktext" id="relaySessLinkText"></span>
<button type="button" class="relay-copybtn" id="relaySessCopyBtn"><span class="mi" aria-hidden="true">content_copy</span><span>কপি</span></button>
</div>
<div class="relay-slots" id="relaySessSlots"></div>
<p class="relay-status" id="relaySessStatus">তৈরি হচ্ছে…</p>
</div>
<div class="relay-foot">
<button type="button" class="btn btn-ghost hidden" id="relaySessRetry">নতুন QR কোড নিন</button>
<button type="button" class="btn btn-main" id="relaySessClose">বন্ধ করুন</button>
</div>
</div>
</div>
<style>
.relay-modal{position:fixed;inset:0;z-index:1200;background:rgba(8,15,30,.5);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);display:grid;place-items:center;padding:16px;overflow-y:auto}
.relay-modal.hidden{display:none}
.relay-box{background:#fff;border:1px solid #e4e8f0;border-radius:16px;box-shadow:0 24px 60px rgba(2,8,23,.35),0 4px 16px rgba(2,8,23,.18);max-width:420px;width:100%;min-width:0;max-height:calc(100dvh - 32px);overflow-y:auto;text-align:left}
.relay-head{display:flex;align-items:center;gap:9px;padding:14px 16px;border-bottom:1px solid #e4e8f0;position:sticky;top:0;background:#fff;z-index:1}
.relay-head h3{margin:0;font-size:15px;font-weight:700;color:#141a26}
.relay-hicon{width:32px;height:32px;flex:0 0 32px;border-radius:9px;display:grid;place-items:center;background:#e6f0ff;color:#1677ff}
.relay-hicon .mi{font-size:19px}
.relay-x{margin-left:auto;border:0;background:#f7f8fb;border-radius:50%;width:44px;height:44px;min-width:44px;min-height:44px;flex:0 0 44px;display:grid;place-items:center;color:#5b6579;cursor:pointer;padding:0}
.relay-x:hover{background:#e4e8f0;color:#141a26}
.relay-x .mi{font-size:19px}
.relay-body{padding:16px;display:flex;flex-direction:column;gap:14px}
.relay-qrcard{background:#fff;border:1px solid #e4e8f0;border-radius:14px;box-shadow:0 1px 3px rgba(16,24,40,.06),0 8px 24px rgba(16,24,40,.06);padding:20px 16px 16px;display:flex;flex-direction:column;align-items:center;gap:14px}
.relay-qr{display:grid;place-items:center;line-height:0}
.relay-qr svg{width:164px;height:164px;max-width:70vw;display:block}
.relay-count{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:700;color:#3c465c;background:#eef1f6;border-radius:99px;padding:4px 11px;font-variant-numeric:tabular-nums}
.relay-count .mi{font-size:15px;color:#5b6579}
.relay-count b{font-weight:700}
.relay-status{margin:0;font-size:13.5px;font-weight:600;color:#5b6579;text-align:center}
.relay-status.relay-ok{color:#16a34a}
.relay-status.relay-expired{color:#dc2626}
.relay-count.relay-expired{background:#fdecec;color:#dc2626}
.relay-count.relay-expired .mi{color:#dc2626}
.relay-copybtn[disabled]{opacity:.6;cursor:not-allowed}
.relay-foot{padding:0 16px 16px;display:flex;flex-direction:column;gap:8px}
.relay-foot .btn{width:100%;min-height:44px}
.relay-linkrow{display:flex;gap:8px;align-items:stretch}
.relay-linkrow.hidden{display:none}
.relay-linktext{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:#f7f8fb;border:1px solid #e4e8f0;border-radius:9px;padding:0 11px;height:44px;min-height:44px;font-size:12.5px;color:#5b6579;display:flex;align-items:center;text-align:left}
.relay-copybtn{flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;gap:7px;height:44px;min-height:44px;min-width:44px;padding:0 16px;border:1px solid #e4e8f0;border-radius:9px;background:#fff;color:#141a26;font:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:background .18s,border-color .18s,color .18s}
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
.relay-slot.is-received .st{background:#fdf3e3;color:#d97706}
.relay-slot.is-done .st{background:#e8f7ee;color:#16a34a}
@media(max-width:520px){.relay-modal{padding:12px}.relay-body{padding:14px}.relay-foot{padding:0 14px 14px}.relay-qrcard{padding:16px 12px 14px}.relay-qr svg{width:156px;height:156px}}
</style>
<?php } ?>

<section class="card" id="secApplicant"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">badge</span></span><h2>আবেদনকারী</h2><span class="bd-saved-chip<?php echo $ffApplicantNeedsSetup ? '' : ' is-saved'; ?>" id="applicantSavedChip"><span class="mi" aria-hidden="true"><?php echo $ffApplicantNeedsSetup ? 'info' : 'check_circle'; ?></span><span id="applicantSavedChipText"><?php echo $ffApplicantNeedsSetup ? 'এখনো সংরক্ষিত হয়নি' : 'সংরক্ষিত তথ্য'; ?></span></span><span class="card-sub">যিনি আবেদন জমা দিচ্ছেন — তার নিজের তথ্য</span></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-field-label">আবেদনকারীর নাম (English) *</span><input name="applicantName" id="applicantName" value="<?php echo ff_h($ffApplicantName); ?>" autocomplete="off" placeholder="আবেদনকারীর নাম (English) *" required></label>
<label class="field"><span class="bd-field-label">আবেদনকারীর জন্ম নিবন্ধন নম্বর</span><input name="applicantBrn" id="applicantBrn" value="<?php echo ff_h($ffApplicantBrn); ?>" inputmode="numeric" maxlength="17" placeholder="আবেদনকারীর জন্ম নিবন্ধন নম্বর (১৭ ডিজিট)"></label>
<label class="field"><span class="bd-field-label">আবেদনকারীর জন্ম তারিখ</span><input name="applicantDob" id="applicantDob" value="<?php echo ff_h($ffApplicantDob); ?>" placeholder="আবেদনকারীর জন্ম তারিখ — DD/MM/YYYY" inputmode="numeric" maxlength="10"></label>
</div>
<?php if ($ffApplicantNeedsSetup) { ?>
<div class="notice" style="margin-top:12px">আপনার নিজের আবেদনকারীর তথ্য একবার সেট করুন — তথ্য বদলালেই আপনার ডিফল্ট আবেদনকারী হিসেবে সংরক্ষিত হবে এবং পরের আবেদনগুলোতে স্বয়ংক্রিয়ভাবে বসবে।</div>
<?php } else { ?>

<?php } ?>
</div></section>

<section class="card" id="secReview"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">fact_check</span></span><h2>পর্যালোচনা</h2><span class="card-sub">জমা দেওয়ার আগে তথ্যগুলো মিলিয়ে নিন</span></div>
<div class="bd-review-grid" id="reviewGrid">
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">person</span>নাম (বাংলায়)</span><strong class="bd-cell-value" id="rvNameBn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">language</span>নাম (ইংরেজিতে)</span><strong class="bd-cell-value" id="rvNameEn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">calendar_month</span>জন্ম তারিখ</span><strong class="bd-cell-value" id="rvDob">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">wc</span>লিঙ্গ</span><strong class="bd-cell-value bd-gender-val"><span class="bd-gic" aria-hidden="true"><span class="mi" id="rvGenderIcon"></span></span><span id="rvGenderText">—</span></strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">person</span>পিতার নাম (বাংলায়)</span><strong class="bd-cell-value" id="rvFatherBn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">language</span>পিতার নাম (ইংরেজিতে)</span><strong class="bd-cell-value" id="rvFatherEn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">person</span>মাতার নাম (বাংলায়)</span><strong class="bd-cell-value" id="rvMotherBn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">language</span>মাতার নাম (ইংরেজিতে)</span><strong class="bd-cell-value" id="rvMotherEn">—</strong></div>
</div>
</section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">smartphone</span></span><h2>মোবাইল যাচাই</h2><span class="card-sub">ওটিপি কোড দিয়ে আবেদন নিশ্চিত করুন</span></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">মোবাইল নম্বর *</span><input name="phone" id="phone" placeholder="মোবাইল নম্বর * — 01XXXXXXXXX" inputmode="tel" maxlength="14" required></label>
<div style="display:flex;align-items:flex-end"><button type="button" class="btn btn-ghost" id="sendOtpBtn"><span class="mi" aria-hidden="true">send</span>ওটিপি পাঠান</button></div>
</div>
<div class="grid2 hidden" id="otpBox" style="margin-top:12px">
<label class="field"><span class="bd-sr-only">ওটিপি কোড *</span><input id="otp" name="otp" inputmode="numeric" maxlength="8" autocomplete="one-time-code" placeholder="ওটিপি কোড *"></label>
<div style="display:flex;align-items:flex-end"><button type="button" class="btn btn-ghost" id="verifyOtpBtn"><span class="mi" aria-hidden="true">check_circle</span>যাচাই করুন</button></div>
</div>
<div class="status" id="verifyStatus"><span>মোবাইল যাচাই —</span><b>হয়নি</b></div>
</div></section>

<input type="hidden" name="declaration" value="on">
<div class="alert err hidden" id="submitErr" role="alert" style="margin-bottom:12px"></div>
<div class="alert ok hidden" id="submitOk" role="status" style="margin-bottom:12px"></div>
<div class="actions end"><button type="submit" class="btn btn-main" id="submitBtn"<?php echo $ffVerified ? '' : ' disabled'; ?>><span class="mi" aria-hidden="true">send</span>আবেদন জমা দিন</button><span class="hint" id="submitHint" role="status"><?php echo $ffVerified ? 'ওটিপি যাচাই হয়েছে — এখন আবেদন জমা দিন' : 'আগে মোবাইল নম্বর যাচাই করুন'; ?></span><button type="button" class="btn btn-ghost btn-sm hidden" id="clearDraftBtn"><span class="mi" aria-hidden="true">restart_alt</span>খসড়া রিসেট</button></div>
</form>
<?php bt_house_ad('birth-form'); ?>
<div class="bd-modal-overlay" id="bdConfirmPop" hidden>
    <div class="bd-modal wide" role="alertdialog" aria-modal="true" aria-labelledby="bdConfirmTitle">
        <div class="bd-confirm-head">
            <span class="bd-confirm-ic" aria-hidden="true"><span class="mi">fact_check</span></span>
            <h3 class="bd-modal-title" id="bdConfirmTitle">জমা দেওয়ার আগে আবার মিলিয়ে নিন</h3>
        </div>
        <div class="bd-confirm-review" id="bdConfirmReview"></div>
        <div class="bd-modal-actions">
            <button type="button" class="bd-btn bd-btn-ghost" id="bdConfirmBack"><span class="mi" aria-hidden="true">arrow_back</span>আবার দেখুন</button>
            <button type="button" class="bd-btn bd-btn-main" id="bdConfirmGo"><span class="mi" aria-hidden="true">check_circle</span>নিশ্চিত করে জমা দিন</button>
        </div>
    </div>
</div>
<div class="bd-modal-overlay" id="bdFailPop" hidden>
    <div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="bdFailMsg">
        <span class="bd-modal-icon" aria-hidden="true"><span class="mi">error</span></span>
        <p class="bd-modal-msg" id="bdFailMsg"></p>
        <details class="bd-fail-debug" id="bdFailDebug" hidden><summary><span class="mi" aria-hidden="true">code</span>প্রযুক্তিগত তথ্য</summary><pre id="bdFailDebugText"></pre></details>
        <div class="bd-modal-actions single">
            <button type="button" class="bd-btn bd-btn-main" id="bdFailBack"><span class="mi" aria-hidden="true">arrow_back</span>ফিরে যান</button>
        </div>
    </div>
</div>
<div class="bd-modal-overlay" id="bdActionPop" hidden>
    <div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="bdActionTitle" aria-describedby="bdActionMsg">
        <span class="bd-modal-icon" aria-hidden="true"><span class="mi" id="bdActionIcon">delete</span></span>
        <h3 class="bd-modal-title" id="bdActionTitle" style="text-align:center;margin-bottom:8px"></h3>
        <p class="bd-modal-msg" id="bdActionMsg"></p>
        <div class="bd-modal-actions">
            <button type="button" class="bd-btn bd-btn-ghost" id="bdActionBack">বাতিল</button>
            <button type="button" class="bd-btn bd-btn-main" id="bdActionGo">নিশ্চিত করুন</button>
        </div>
    </div>
</div>
<style>
/* Top action bar (খসড়া / Muse-কে পাঠান) + shared modal head styles
   (E-Search popup reuses bd-af-head/ic/sub). Paste-autofill removed
   2026-12-13 at owner order — Muse automation replaces it. */
.bd-autofill-bar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.bd-autofill-bar .btn{min-height:44px;padding:0 22px;font-size:15px}
.bd-af-head{display:flex;align-items:center;gap:10px;margin-bottom:6px}
.bd-af-ic{display:grid;place-items:center;width:38px;height:38px;flex:0 0 38px;border-radius:10px;background:#e6f0ff;color:var(--bd-blue,#1677ff)}
.bd-af-ic .mi{font-size:22px}
.bd-af-sub{margin:0 0 14px;font-size:13.5px;font-weight:600;line-height:1.55;color:var(--bd-muted,#5b6579)}
input.bd-af-filled{border-color:var(--bd-green,#16a34a)!important;background:#ecfdf5!important;box-shadow:0 0 0 3px rgba(22,163,74,.18)!important}
</style>
<div class="bd-modal-overlay" id="bdESearchPop" hidden>
    <div class="bd-modal" role="dialog" aria-modal="true" aria-labelledby="bdESearchTitle" aria-describedby="bdESearchSub">
        <div class="bd-af-head">
            <span class="bd-af-ic" aria-hidden="true"><span class="mi">travel_explore</span></span>
            <h3 class="bd-modal-title" id="bdESearchTitle">BDRIS থেকে তথ্য আনুন</h3>
        </div>
        <p class="bd-af-sub" id="bdESearchSub">BDRIS থেকে নাম আনতে নিচের ক্যাপচাটি লিখুন।</p>
        <div class="es-cap-row">
            <span class="es-cap-img"><img id="bdESearchImg" alt="ক্যাপচা ছবি"></span>
            <button type="button" class="btn btn-ghost es-cap-refresh" id="bdESearchRefresh"><span class="mi" aria-hidden="true">refresh</span>নতুন ক্যাপচা</button>
        </div>
        <label class="field"><span class="bd-sr-only">ক্যাপচার উত্তর</span><input class="es-cap-input" id="bdESearchAnswer" autocomplete="off" autocapitalize="off" placeholder="ক্যাপচায় যা দেখছেন লিখুন" aria-label="ক্যাপচার উত্তর"></label>
        <p class="es-cap-err" id="bdESearchErr" role="alert"></p>
        <div class="bd-modal-actions">
            <button type="button" class="bd-btn bd-btn-ghost" id="bdESearchBack">বাতিল</button>
            <button type="button" class="bd-btn bd-btn-main" id="bdESearchGo"><span class="mi" aria-hidden="true">search</span>নাম আনুন</button>
        </div>
    </div>
</div>

<script src="assets/bd-csrf.js?v=1"></script>
<script src="assets/bdris-drafts.js?v=6"></script>
<script src="assets/claude-draft.js?v=7"></script>
<script src="assets/user-villages.js?v=7"></script>
<script src="assets/paste-attach.js?v=1"></script>
<script>
const initialAttachments=<?php echo $ffAttachJson !== false ? $ffAttachJson : '[]'; ?>;
const bootReady=<?php echo $ffTokenReady ? 'true' : 'false'; ?>;
const $=function(s){return document.querySelector(s)};
const $$=function(s){return Array.prototype.slice.call(document.querySelectorAll(s))};
const api=function(n){return location.pathname+'?action='+n};
function toast(msg,bad){if(bad&&window.__popMsgAt&&window.__popMsgAt.msg===msg&&Date.now()-window.__popMsgAt.at<2500)return;const t=document.getElementById('toast');t.textContent=msg;t.className='toast show'+(bad?' bad':'');clearTimeout(window.__tt);window.__tt=setTimeout(function(){t.className='toast'},bad?5200:3500)}
const SESSION_EXPIRED_MSG='সেশন শেষ হয়ে গেছে — আবার লগইন করুন';
function isSessionExpired(r){try{return !!(r&&(r.redirected||/login/i.test(String(r.url||''))))}catch(e){return false}}
async function post(name,data){const r=await fetch(api(name),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(data||{})});let j=null;try{j=await r.json()}catch(e){if(isSessionExpired(r)){showFormError(SESSION_EXPIRED_MSG);throw new Error(SESSION_EXPIRED_MSG)}throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি')}if(!r.ok||!j||!j.ok){throw new Error((j&&(j.message||j.error))||'অনুরোধ ব্যর্থ হয়েছে')}return j}
function val(id){const e=document.getElementById(id);return e?String(e.value||'').trim():''}
function enDigits(v){return String(v||'').replace(/[০-৯]/g,function(d){return String('০১২৩৪৫৬৭৮৯'.indexOf(d))})}
/* Father/mother BRN + DOB: Bangla digits auto-convert to English while
   typing/pasting (same logic as child DOB). Capture phase so draft-save,
   review and verify listeners all read the converted value. */
document.addEventListener('input',function(ev){const e=ev.target;if(!e||!e.id)return;let v=null;if(e.id==='fatherUbrn'||e.id==='motherUbrn')v=enDigits(e.value).replace(/[\s-]/g,'');else if(e.id==='fatherDob'||e.id==='motherDob')v=enDigits(e.value).replace(/[-.]/g,'/');if(v!==null&&v!==e.value){const pos=e.selectionStart;e.value=v;try{const p=Math.min(v.length,pos==null?v.length:pos);e.setSelectionRange(p,p)}catch(_){}}},true);
function fullName(a,b){return (val(a)+' '+val(b)).trim()}
function updateNames(){const bn=fullName('personFirstBn','personLastBn');const en=fullName('personFirstEn','personLastEn');$('#namePreviewBn').textContent=bn||'—';$('#namePreviewEn').textContent=en||'—'}
['personFirstBn','personLastBn','personFirstEn','personLastEn','fatherNameBn','fatherNameEn','motherNameBn','motherNameEn'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',updateNames)});
['dob','fatherDob','motherDob','applicantDob'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('blur',function(){const before=e.value;const d=enDigits(e.value).replace(/\D/g,'');if(d.length===8){e.value=d.slice(0,2)+'/'+d.slice(2,4)+'/'+d.slice(4)}else{e.value=String(e.value).replace(/[^0-9\/০-৯]/g,'')}if(e.value!==before){e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}))}})});
function normDob(v){const d=enDigits(v).replace(/\D/g,'');return d.length===8?d.slice(0,2)+'/'+d.slice(2,4)+'/'+d.slice(4):''}
function dobValue(id){return normDob(val(id))}
function parentVerifyAllowed(){const d=dobValue('dob');if(!d)return false;return Number(d.split('/')[2])>=2013}
const LS_ELIGIBLE=<?php echo $ffLocalSearch ? 'true' : 'false'; ?>;
const LS_CSRF=<?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>;
function toggleVerifyButtons(){const on=parentVerifyAllowed();$$('.verify-btn').forEach(function(b){b.classList.toggle('hidden',!on);b.disabled=!on});/* E-Search is open to all users, so the father/mother BRN+DOB row always shows; only the সরকারি যাচাই button keeps the 2013+ rule. */$$('.parent-verify-fields').forEach(function(box){box.classList.remove('hidden');Array.prototype.forEach.call(box.querySelectorAll('input'),function(inp){inp.disabled=false})})}
function resetVerifyButton(type){const b=document.getElementById(type+'VerifyBtn');if(!b)return;b.classList.remove('is-done');b.textContent='যাচাই'}
async function verifyParent(btn,opts){opts=opts||{};let errMsg='';let okMsg='';const type=btn.dataset.type==='mother'?'mother':'father';const label=type==='father'?'পিতার':'মাতার';const ubrn=enDigits(val(type+'Ubrn')).replace(/\D/g,'');const dob=dobValue(type+'Dob');const nameEn=val(type+'NameEn');const childDob=dobValue('dob');if(btn.disabled)return{ok:false,message:''};if(!parentVerifyAllowed()){fieldError('dob','শিশুর জন্ম তারিখ ২০১৩ বা পরে হলে যাচাই করা যাবে');return{ok:false,message:'শিশুর জন্ম তারিখ ২০১৩ বা পরে হলে যাচাই করা যাবে'}}if(ubrn.length!==17){fieldError(type+'Ubrn','১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন');return{ok:false,message:label+' ১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন'}}if(!dob){fieldError(type+'Dob',label+' জন্ম তারিখ DD/MM/YYYY আকারে দিন');return{ok:false,message:label+' জন্ম তারিখ DD/MM/YYYY আকারে দিন'}}if(!nameEn){fieldError(type+'NameEn',label+' নাম ইংরেজিতে দিন');return{ok:false,message:label+' নাম ইংরেজিতে দিন'}}resetVerifyButton(type);setBusy(btn,true);let done=false;try{const j=await post('parent_info',{type:type,ubrn:ubrn,dob:dob,nameEn:nameEn,childDob:childDob});if(j.nameBn)document.getElementById(type+'NameBn').value=j.nameBn;if(j.nameEn)document.getElementById(type+'NameEn').value=j.nameEn;['NameBn','NameEn'].forEach(function(sfx){const e=document.getElementById(type+sfx);if(e){e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}))}});updateNames();if(typeof updateReview==='function')updateReview();if(typeof scheduleDraft==='function')scheduleDraft();okMsg=j.message||label+' তথ্য যাচাই হয়েছে';if(j.ageWarning){fieldError(type+'Dob',j.ageWarning);showFormError(j.ageWarning)}else if(!opts.quiet)toast(okMsg);done=true}catch(e){const fid=/জন্ম তারিখ/.test(e.message)?type+'Dob':(/নাম/.test(e.message)?type+'NameEn':type+'Ubrn');errMsg=e.message;showFieldErrors([e.message],[fid],{focus:false});if(!opts.quiet)showFormError(e.message)}finally{setBusy(btn,false);if(done){btn.textContent='যাচাই হয়েছে';btn.classList.add('is-done')}}return{ok:done,message:done?okMsg:errMsg}}
$$('.verify-btn').forEach(function(btn){btn.addEventListener('click',function(){verifyParent(btn)})});
/* লোকাল সার্চ (Balua-only): exact BRN → name bn/en + dob from the
   local Balua record. No-match never touches typed data; overwriting
   differing typed data, same BRN for both parents, or a gender
   mismatch asks first. সরকারি যাচাই stays a separate step. */
function lsMark(el){if(!el)return;el.classList.add('ls-autofill');const field=el.closest('.field');if(field){const old=field.querySelector('.ls-autofill-tag[data-for="'+el.id+'"]');if(old)old.remove()}const tag=document.createElement('span');tag.className='ls-autofill-tag';tag.dataset.for=el.id;tag.textContent='অটোফিল';const group=el.closest('.input-group');(group||el).insertAdjacentElement('afterend',tag);const clear=function(){el.classList.remove('ls-autofill');tag.remove()};el.addEventListener('input',clear,{once:true});el.addEventListener('change',clear,{once:true})}
function lsStatus(type,msg,ok){const el=document.getElementById(type+'LocalSearchStatus');if(el){el.textContent=msg||'';el.className='ls-status'+(msg?(ok?' is-ok':' is-bad'):'')}}
async function lsFetch(type,brn,retried){
 const tok=(window.BdCsrf&&BdCsrf.get())||LS_CSRF;
 const r=await fetch(api('local_search'),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({type:type,ubrn:brn,csrf_token:tok})});
 if(window.BdCsrf)BdCsrf.adoptResponse(r);
 let j=null;try{j=await r.json()}catch(e){}
 if(j&&j.code==='csrf'&&!retried&&window.BdCsrf){await BdCsrf.refresh();return lsFetch(type,brn,true)}
 if(!r.ok||!j||!j.ok)throw new Error((j&&j.message)||'লোকাল সার্চ করা যায়নি — আবার চেষ্টা করুন।');
 return j;
}
function lsApply(type,j){
 const label=type==='father'?'পিতার':'মাতার';
 const fields=[[type+'NameBn',j.name_bn||''],[type+'NameEn',j.name_en||''],[type+'Dob',j.dob||'']];
 fields.forEach(function(pair){const el=document.getElementById(pair[0]);if(!el||!pair[1])return;el.value=pair[1];el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));lsMark(el)});
 resetVerifyButton(type);updateNames();if(typeof updateReview==='function')updateReview();if(typeof scheduleDraft==='function')scheduleDraft();
 lsStatus(type,label+' তথ্য পাওয়া গেছে — বসানো হয়েছে।',true);toast(label+' তথ্য পাওয়া গেছে');
}
async function localSearch(btn){
 const type=btn.dataset.type==='mother'?'mother':'father';
 const label=type==='father'?'পিতার':'মাতার';
 const other=type==='father'?'mother':'father';
 const brn=enDigits(val(type+'Ubrn')).replace(/\D/g,'');
 if(brn.length!==17){lsStatus(type,'১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন।',false);fieldError(type+'Ubrn','১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন');return}
 if(btn.disabled)return;
 setBusy(btn,true);lsStatus(type,'খোঁজা হচ্ছে…',true);
 try{
  const j=await lsFetch(type,brn,false);
  if(!j.found){lsStatus(type,j.message||'বালুয়ার রেকর্ডে তথ্য নেই — হাতে লিখুন',false);toast(j.message||'বালুয়ার রেকর্ডে তথ্য নেই — হাতে লিখুন',true);return}
  const warnings=[];
  const otherBrn=enDigits(val(other+'Ubrn')).replace(/\D/g,'');
  if(otherBrn&&otherBrn===brn)warnings.push('পিতা ও মাতা দুই জায়গাতেই একই নম্বর বসানো আছে।');
  if(j.gender_mismatch)warnings.push(label+' জায়গায় '+(type==='father'?'মহিলা':'পুরুষ')+' রেকর্ড পাওয়া গেছে — নম্বরটি ঠিক আছে তো?');
  const differs=[[type+'NameBn',j.name_bn],[type+'NameEn',j.name_en],[type+'Dob',j.dob]].some(function(pair){const cur=val(pair[0]);return cur&&pair[1]&&cur!==String(pair[1]).trim()});
  if(differs)warnings.push('আগের তথ্য বদলে যাবে।');
  if(warnings.length&&typeof openActionConfirm==='function'){
   lsStatus(type,'',true);
   openActionConfirm({title:'লোকাল সার্চের তথ্য বসাবেন?',message:warnings.join(' '),goLabel:'তথ্য বসান',goIcon:'check_circle',icon:'search',returnFocus:btn},function(){lsApply(type,j)});
  }else{
   lsApply(type,j);
  }
 }catch(e){
  lsStatus(type,e.message||'লোকাল সার্চ করা যায়নি।',false);toast(e.message||'লোকাল সার্চ করা যায়নি।',true);
 }finally{setBusy(btn,false)}
}
$$('.ls-btn:not(.es-btn)').forEach(function(btn){btn.addEventListener('click',function(){localSearch(btn)})});
/* E-Search (BDRIS V2 API, all users): BRN + DOB + human-solved captcha ->
   name bn/en only. No-match/captcha errors never touch typed data;
   overwriting differing names, same BRN for both parents, or a
   gender mismatch asks first. সরকারি যাচাই stays a separate step. */
function esStatus(type,msg,ok){const el=document.getElementById(type+'ESearchStatus');if(el){el.textContent=msg||'';el.className='ls-status'+(msg?(ok?' is-ok':' is-bad'):'')}}
async function esFetch(action,payload,retried){
 const tok=(window.BdCsrf&&BdCsrf.get())||LS_CSRF;
 const r=await fetch(api(action),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(Object.assign({},payload,{csrf_token:tok}))});
 if(window.BdCsrf)BdCsrf.adoptResponse(r);
 let j=null;try{j=await r.json()}catch(e){}
 if(j&&j.code==='csrf'&&!retried&&window.BdCsrf){await BdCsrf.refresh();return esFetch(action,payload,true)}
 return {r:r,j:j};
}
function esApply(type,j){
 const label=type==='father'?'পিতার':'মাতার';
 [[type+'NameBn',j.name_bn||''],[type+'NameEn',j.name_en||'']].forEach(function(pair){const el=document.getElementById(pair[0]);if(!el||!pair[1])return;el.value=pair[1];el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));lsMark(el)});
 resetVerifyButton(type);updateNames();if(typeof updateReview==='function')updateReview();if(typeof scheduleDraft==='function')scheduleDraft();
 esStatus(type,label+' নাম পাওয়া গেছে — বসানো হয়েছে।',true);toast(label+' নাম পাওয়া গেছে');
}
(function(){
 const pop=document.getElementById('bdESearchPop');
 if(!pop)return;
 const img=document.getElementById('bdESearchImg'),ans=document.getElementById('bdESearchAnswer'),err=document.getElementById('bdESearchErr'),go=document.getElementById('bdESearchGo'),refresh=document.getElementById('bdESearchRefresh');
 let ctx=null,busy=false,lastFocus=null;
 function closePop(){pop.hidden=true;document.body.style.overflow='';ctx=null;if(lastFocus&&lastFocus.focus)lastFocus.focus()}
 async function loadCaptcha(){
  err.textContent='';ans.value='';
  img.removeAttribute('src');img.alt='ক্যাপচা আনা হচ্ছে…';
  setBusy(refresh,true);setBusy(go,true);
  try{
   const out=await esFetch('everify_captcha',{type:ctx.type,ubrn:ctx.brn,dob:ctx.dob},false);
   if(!out.r.ok||!out.j||!out.j.ok)throw new Error((out.j&&out.j.message)||'BDRIS সার্ভিস এখন পাওয়া যাচ্ছে না — কিছুক্ষণ পরে আবার চেষ্টা করুন।');
   img.src='data:'+(out.j.captcha_mime||'image/png')+';base64,'+out.j.captcha_base64;
   img.alt='ক্যাপচা ছবি';
   setTimeout(function(){try{ans.focus()}catch(e){}},60);
  }catch(e){
   err.textContent=e.message||'ক্যাপচা আনা যায়নি — আবার চেষ্টা করুন।';
  }finally{setBusy(refresh,false);setBusy(go,false)}
 }
 async function submit(){
  if(busy||!ctx)return;
  const answer=ans.value.trim();
  if(!answer){err.textContent='ক্যাপচার উত্তরটি লিখুন।';ans.focus();return}
  busy=true;err.textContent='';setBusy(go,true);
  const type=ctx.type,brn=ctx.brn,label=type==='father'?'পিতার':'মাতার',other=type==='father'?'mother':'father',btn=ctx.btn;
  try{
   const out=await esFetch('everify_verify',{type:type,ubrn:brn,dob:ctx.dob,captcha_answer:answer},false);
   const j=out.j;
   if(j&&j.ok&&j.found){
    closePop();
    const warnings=[];
    const otherBrn=enDigits(val(other+'Ubrn')).replace(/\D/g,'');
    if(otherBrn&&otherBrn===brn)warnings.push('পিতা ও মাতা দুই জায়গাতেই একই নম্বর বসানো আছে।');
    if(j.gender_mismatch)warnings.push(label+' জায়গায় '+(type==='father'?'মহিলা':'পুরুষ')+' রেকর্ড পাওয়া গেছে — নম্বরটি ঠিক আছে তো?');
    const differs=[[type+'NameBn',j.name_bn],[type+'NameEn',j.name_en]].some(function(pair){const cur=val(pair[0]);return cur&&pair[1]&&cur!==String(pair[1]).trim()});
    if(differs)warnings.push('আগের নাম বদলে যাবে।');
    if(warnings.length&&typeof openActionConfirm==='function'){
     openActionConfirm({title:'BDRIS-এর নাম বসাবেন?',message:warnings.join(' '),goLabel:'নাম বসান',goIcon:'check_circle',icon:'travel_explore',returnFocus:btn},function(){esApply(type,j)});
    }else{
     esApply(type,j);
    }
    return;
   }
   if(j&&j.ok&&!j.found){
    closePop();
    esStatus(type,j.message||'তথ্য পাওয়া যায়নি — নম্বর ও জন্ম তারিখ মিলিয়ে দেখুন',false);
    toast(j.message||'তথ্য পাওয়া যায়নি — নম্বর ও জন্ম তারিখ মিলিয়ে দেখুন',true);
    return;
   }
   if(j&&(j.code==='captcha'||j.code==='captcha_expired')){
    err.textContent=j.message||'ক্যাপচা মেলেনি — নতুন ক্যাপচা দেখে আবার লিখুন।';
    await loadCaptcha();
    return;
   }
   throw new Error((j&&j.message)||'BDRIS থেকে তথ্য আনা যায়নি — আবার চেষ্টা করুন।');
  }catch(e){
   err.textContent=e.message||'BDRIS থেকে তথ্য আনা যায়নি — আবার চেষ্টা করুন।';
  }finally{busy=false;setBusy(go,false)}
 }
 function openESearch(btn){
  const type=btn.dataset.type==='mother'?'mother':'father';
  const label=type==='father'?'পিতার':'মাতার';
  const brn=enDigits(val(type+'Ubrn')).replace(/\D/g,'');
  if(brn.length!==17){esStatus(type,'১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন।',false);fieldError(type+'Ubrn','১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন');return}
  const dob=dobValue(type+'Dob');
  if(!dob){esStatus(type,label+' জন্ম তারিখ DD/MM/YYYY আকারে দিন।',false);fieldError(type+'Dob',label+' জন্ম তারিখ DD/MM/YYYY আকারে দিন');return}
  ctx={type:type,brn:brn,dob:dob,btn:btn};
  lastFocus=btn;
  document.getElementById('bdESearchTitle').textContent=label+' তথ্য — BDRIS';
  pop.hidden=false;
  document.body.style.overflow='hidden';
  loadCaptcha();
 }
 $$('.es-btn').forEach(function(btn){btn.addEventListener('click',function(){openESearch(btn)})});
 document.getElementById('bdESearchBack').addEventListener('click',closePop);
 refresh.addEventListener('click',function(){if(ctx&&!busy)loadCaptcha()});
 go.addEventListener('click',submit);
 ans.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();submit()}});
 pop.addEventListener('click',function(e){if(e.target===pop)closePop()});
 document.addEventListener('keydown',function(e){
  if(pop.hidden)return;
  const errPop=document.getElementById('ffErrPop');
  if(errPop&&!errPop.hidden)return;
  if(e.key==='Escape'){e.preventDefault();closePop()}
  else if(e.key==='Tab'&&typeof trapTab==='function')trapTab(pop,e);
 });
 ['fatherUbrn','fatherDob','motherUbrn','motherDob'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',function(){esStatus(id.indexOf('father')===0?'father':'mother','',true)})});
})();
['fatherUbrn','motherUbrn'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',function(){lsStatus(id.indexOf('father')===0?'father':'mother','',true)})});
['fatherUbrn','fatherDob','fatherNameEn','motherUbrn','motherDob','motherNameEn'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',function(){resetVerifyButton(id.indexOf('father')===0?'father':'mother')})});
$('#dob').addEventListener('input',toggleVerifyButtons);
toggleVerifyButtons();
</script>

<script>
const uploaded=Array.isArray(initialAttachments)?initialAttachments.slice():[];
const UPLOAD_MAX=<?php echo ff_upload_cap(); ?>;
const UPLOAD_MAX_LABEL='<?php echo ff_upload_cap_label(); ?>';
function fileUrl(a){return location.pathname+'?action=file&id='+encodeURIComponent(String(a.id))}
function isImg(a){return /\.(jpe?g|png)$/i.test(String(a.name||''))}
function missingTypes(){const sel=$('#attachmentType');if(!sel)return[];const have=uploaded.map(function(a){return Number(a.type)});return Array.from(sel.options).filter(function(o){return o.value}).map(function(o){return{id:Number(o.value),name:o.textContent}}).filter(function(t){return have.indexOf(t.id)<0})}
function renderFiles(){
 const box=$('#fileList');box.innerHTML='';
 if(!uploaded.length){box.innerHTML='<div class="hint" style="padding:10px 0">এখনো কোনো সংযুক্তি নেই</div>';return}
 const missing=missingTypes();
 uploaded.forEach(function(a){
  const row=document.createElement('div');row.className='file';
  const link=document.createElement('a');link.className='thumb';link.href=fileUrl(a);link.target='_blank';link.rel='noopener';link.setAttribute('aria-label',(a.typeName||'সংযুক্তি')+' দেখুন');
  if(a.file&&isImg(a)){const img=document.createElement('img');img.src=fileUrl(a);img.alt=a.typeName||'সংযুক্তি';link.appendChild(img)}
  else{link.textContent=a.file?(/\.pdf$/i.test(String(a.name||''))?'PDF':'FILE'):'—'}
  row.appendChild(link);
  const t=document.createElement('div');t.className='t';
  const s=document.createElement('strong');s.textContent=a.typeName||('সংযুক্তি #'+a.type);
  const m=document.createElement('small');m.textContent=(a.name||'file')+' · '+Math.max(1,Math.round((Number(a.size)||0)/1024))+' KB';
  t.appendChild(s);t.appendChild(m);
  row.appendChild(t);
  if(missing.length&&a.file){
   const rb=document.createElement('button');rb.type='button';rb.className='btn btn-ghost btn-sm';rb.textContent='একই ফাইল';rb.title='এই ফাইলটি পরের সংযুক্তিতেও ব্যবহার করুন';
   rb.addEventListener('click',async function(){if(rb.disabled)return;const targets=missingTypes();if(!targets.length){fieldError('attachmentType','অন্য কোনো সংযুক্তি বাকি নেই');return}const target=targets[0];setBusy(rb,true);uploadProg('forward');try{const j=await post('reuse',{id:String(a.id),type:target.id,typeName:target.name});uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});renderFiles();updateTypeHint();updateReview();uploadProg('done');setTimeout(hideUploadProg,700);toast('একই ফাইল "'+target.name+'"-এ যোগ হয়েছে')}catch(e){hideUploadProg();showFieldErrors([e.message],['attachmentType'],{focus:false});showFormError(e.message)}finally{setBusy(rb,false)}});
   row.appendChild(rb);
  }
  const b=document.createElement('button');b.type='button';b.className='adel';b.setAttribute('aria-label','সংযুক্তি মুছুন');b.innerHTML='<span class="mi" aria-hidden="true">delete</span>';
  b.addEventListener('click',function(){
   if(b.disabled)return;
   openActionConfirm({title:'সংযুক্তি মুছবেন?',message:'"'+(a.typeName||('সংযুক্তি #'+a.type))+'" সংযুক্তিটি মুছে ফেলা হবে। পরে দরকার হলে আবার আপলোড করতে হবে।',goLabel:'মুছুন',goIcon:'delete',icon:'delete',returnFocus:b},async function(){
    b.disabled=true;b.classList.add('btn-busy');b.setAttribute('aria-busy','true');
    try{
     const j=await post('remove',{id:String(a.id)});
     uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});
     renderFiles();updateTypeHint();updateReview();toast('সংযুক্তি মুছে ফেলা হয়েছে');
    }catch(e){
     b.disabled=false;b.classList.remove('btn-busy');b.removeAttribute('aria-busy');
     showFieldErrors([e.message],['attachmentType'],{focus:false});
     throw e;
    }
   });
  });
  row.appendChild(b);
  box.appendChild(row);
 });
}
function updateTypeHint(){const hint=$('#typeHint');const sel=$('#attachmentType');const ids=Array.from(sel.options).filter(function(o){return o.value}).map(function(o){return Number(o.value)});if(!ids.length){hint.classList.add('hidden');return}const have=uploaded.map(function(a){return Number(a.type)});const missing=ids.filter(function(id){return have.indexOf(id)<0});hint.classList.remove('hidden');if(missing.length){hint.textContent='এখনো বাকি: '+missing.map(function(id){const o=Array.from(sel.options).find(function(x){return Number(x.value)===id});return o?o.textContent:('#'+id)}).join(', ')}else{hint.textContent='প্রয়োজনীয় সংযুক্তি সম্পূর্ণ হয়েছে'}}
let typesSeq=0;let typesLockedUp=false;let typesLockedRelay=false;
async function loadTypes(){
 const dob=dobValue('dob');const sel=$('#attachmentType');const seq=++typesSeq;
 if(!dob){sel.innerHTML='<option value="">আগে জন্ম তারিখ দিন</option>';updateTypeHint();renderFiles();return}
 sel.innerHTML='<option value="">আন হচ্ছে…</option>';sel.disabled=true;sel.setAttribute('aria-busy','true');
 const wrap=sel.closest('.field');if(wrap)wrap.classList.add('is-loading');
 const upBtn=$('#uploadBtn');const relayBtn=document.getElementById('relayAllBtn');
 if(upBtn&&!upBtn.disabled){typesLockedUp=true;upBtn.disabled=true}
 if(relayBtn&&!relayBtn.disabled){typesLockedRelay=true;relayBtn.disabled=true}
 try{
  const j=await post('attachment_types',{dob:dob});
  if(seq!==typesSeq)return;
  sel.innerHTML='';
  if(!j.items.length){sel.innerHTML='<option value="">কোনো ধরন পাওয়া যায়নি</option>';updateTypeHint();renderFiles();return}
  j.items.forEach(function(t){const o=document.createElement('option');o.value=String(t.id);o.textContent=t.nameBn;sel.appendChild(o)});
  clearFieldError(sel);updateTypeHint();renderFiles();
 }catch(e){
  if(seq!==typesSeq)return;
  const ids=[40,41];sel.innerHTML='';
  ids.forEach(function(id){const o=document.createElement('option');o.value=String(id);o.textContent='সংযুক্তি #'+id;sel.appendChild(o)});
  updateTypeHint();renderFiles();
  showFieldErrors([e.message+' — সাময়িক সংযুক্তির ধরন বসানো হয়েছে'],['attachmentType'],{focus:false});
  toast(e.message,true);
 }finally{
  if(seq===typesSeq){
   document.dispatchEvent(new CustomEvent('bd:types-loaded'));
   sel.disabled=false;sel.removeAttribute('aria-busy');
   if(wrap)wrap.classList.remove('is-loading');
   if(typesLockedUp&&upBtn){upBtn.disabled=false;typesLockedUp=false}
   if(typesLockedRelay&&relayBtn){relayBtn.disabled=false;typesLockedRelay=false}
  }
 }
}
let typeTimer=null;$('#dob').addEventListener('input',function(){clearTimeout(typeTimer);typeTimer=setTimeout(loadTypes,500)});

function fmtSize(n){const b=Number(n)||0;if(b>=1048576)return (Math.round(b/104857.6)/10).toFixed(1)+' MB';return Math.max(1,Math.round(b/1024))+' KB'}
function uploadProg(mode,loaded,total){const w=$('#uploadProg'),fill=$('#uploadFill'),t=$('#uploadProgText');if(!w||!fill||!t)return;w.classList.remove('hidden');if(mode==='determinate'){w.classList.remove('indeterminate');const pct=total>0?Math.min(100,Math.round(loaded/total*100)):0;fill.style.width=pct+'%';t.textContent=pct+'%'+(total>0?' · '+fmtSize(loaded)+' / '+fmtSize(total):'');return}if(mode==='forward'){w.classList.add('indeterminate');fill.style.width='';t.textContent='BDRIS-এ পাঠানো হচ্ছে…';return}w.classList.remove('indeterminate');fill.style.width='100%';t.textContent='সম্পন্ন'}
function hideUploadProg(){const w=$('#uploadProg');if(!w)return;w.classList.add('hidden');w.classList.remove('indeterminate');const f=$('#uploadFill');if(f)f.style.width='0%';const t=$('#uploadProgText');if(t)t.textContent='0%'}
function uploadXhr(f,type,typeName,onProgress){return new Promise(function(resolve,reject){const xhr=new XMLHttpRequest();xhr.open('POST',api('upload'));xhr.setRequestHeader('Accept','application/json');xhr.upload.onprogress=function(e){if(e.lengthComputable)onProgress(e.loaded,e.total)};xhr.upload.onload=function(){uploadProg('forward')};xhr.onload=function(){let j=null;try{j=JSON.parse(xhr.responseText)}catch(e){}if(!j&&xhr.responseURL&&/login/i.test(String(xhr.responseURL))){showFormError(SESSION_EXPIRED_MSG);reject(new Error(SESSION_EXPIRED_MSG));return}if(xhr.status<200||xhr.status>=300||!j||!j.ok){reject(new Error((j&&(j.message||j.error))||'আপলোড হয়নি'));return}resolve(j)};xhr.onerror=function(){reject(new Error('নেটওয়ার্ক সমস্যা হয়েছে, আবার চেষ্টা করুন'))};const fd=new FormData();fd.append('file',f);fd.append('attachmentType',String(type));fd.append('attachmentName',typeName);xhr.send(fd)})}

function setHidden(k,v){const map={div:'geoDiv',dist:'geoDist',city:'geoCity',union:'geoUnion',ward:'geoWard',area:'geoArea',locationId:'geoLocationId',cityLevel:'geoCityLevel',wardKind:'geoWardKind'};const e=document.getElementById(map[k]);if(e)e.value=String(v)}
function syncGeoName(selId,hidBn,hidEn){const el=document.getElementById(selId);const o=el?el.options[el.selectedIndex]:null;const bn=document.getElementById(hidBn);const en=document.getElementById(hidEn);if(!bn||!en)return;if(!o||!o.value){bn.value='';en.value='';return}bn.value=o.textContent;en.value=o.dataset.nameEn||''}
function syncGeoNames(){syncGeoName('birthPlaceDiv','geoDivName','geoDivNameEn');syncGeoName('birthPlaceDist','geoDistName','geoDistNameEn');syncGeoName('birthPlaceCityCorpCantOrUpazila','geoCityName','geoCityNameEn');syncGeoName('birthPlacePaurasavaOrUnion','geoUnionName','geoUnionNameEn');syncGeoName('birthPlaceWardInPaurasavaOrUnion','geoWardName','geoWardNameEn')}
function clearSelect(el,ph){if(!el)return;el.innerHTML='';const o=document.createElement('option');o.value='';o.textContent=ph;el.appendChild(o)}
function fillSelect(el,items,ph){clearSelect(el,ph);items.forEach(function(it){const o=document.createElement('option');o.value=String(it.id);o.textContent=it.nameBn||it.nameEn||('#'+it.id);o.dataset.level=String(it.level||'');o.dataset.parent=String(it.parent||'');o.dataset.nameEn=String(it.nameEn||'');el.appendChild(o)})}
function selectedLevel(el){const o=el&&el.options[el.selectedIndex];return o?Number(o.dataset.level||0):0}
async function loadGeo(parent,order,type,ward,el,ph){fillSelect(el,[],'আন হচ্ছে…');try{const q=await post('geo',{parent:parent,order:order,type:type,ward:ward?'1':'0'});fillSelect(el,q.items,ph);return q.items}catch(e){fillSelect(el,[],ph);showFormError(e.message);return []}}
async function onDivision(){const v=Number(val('birthPlaceDiv'));setHidden('div',v);setHidden('dist',0);setHidden('city',0);setHidden('union',0);setHidden('ward',0);setHidden('area',0);setHidden('locationId',0);clearSelect($('#birthPlaceDist'),'জেলা নির্বাচন করুন');clearSelect($('#birthPlaceCityCorpCantOrUpazila'),'উপজেলা / সিটি নির্বাচন করুন');clearSelect($('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন');clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v>0)await loadGeo(v,2,2,false,$('#birthPlaceDist'),'জেলা নির্বাচন করুন')}
async function onDistrict(){const v=Number(val('birthPlaceDist'));setHidden('dist',v);setHidden('city',0);setHidden('union',0);setHidden('ward',0);setHidden('area',0);setHidden('locationId',0);clearSelect($('#birthPlaceCityCorpCantOrUpazila'),'উপজেলা / সিটি নির্বাচন করুন');clearSelect($('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন');clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v>0)await loadGeo(v,3,3,false,$('#birthPlaceCityCorpCantOrUpazila'),'উপজেলা / সিটি নির্বাচন করুন')}
async function onCity(){const el=$('#birthPlaceCityCorpCantOrUpazila');const v=Number(val('birthPlaceCityCorpCantOrUpazila'));const lvl=selectedLevel(el);setHidden('city',v);setHidden('cityLevel',lvl);setHidden('union',0);setHidden('ward',0);setHidden('area',0);setHidden('locationId',0);const unionRow=document.querySelector('.geo-union-row');const wardRow=document.querySelector('.geo-ward-row');clearSelect($('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন');clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v<=0)return;if(lvl===3){unionRow.classList.remove('hidden');wardRow.classList.remove('hidden');setHidden('wardKind','union');$('#birthPlacePaurasavaOrUnion').disabled=false;await loadGeo(v,4,5,false,$('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন')}else if(lvl===4||lvl===5){unionRow.classList.remove('hidden');wardRow.classList.remove('hidden');setHidden('wardKind','union');const opt=el.options[el.selectedIndex];const u=$('#birthPlacePaurasavaOrUnion');u.innerHTML='';const o=document.createElement('option');o.value=String(v);o.textContent=opt.textContent;o.dataset.nameEn=opt.dataset.nameEn||'';u.appendChild(o);setHidden('union',v);setHidden('locationId',v);await loadGeo(v,4,lvl,true,$('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন')}else if(lvl===7){unionRow.classList.add('hidden');wardRow.classList.add('hidden');setHidden('wardKind','city');setHidden('locationId',v)}else if(lvl===8){unionRow.classList.add('hidden');wardRow.classList.add('hidden');setHidden('wardKind','city');setHidden('locationId',v)}else{unionRow.classList.remove('hidden');wardRow.classList.remove('hidden');setHidden('wardKind','union');await loadGeo(v,4,5,false,$('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন')}}
async function onUnion(){const v=Number(val('birthPlacePaurasavaOrUnion'));setHidden('union',v);setHidden('locationId',v);setHidden('ward',0);clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v>0){const lvl=Number(val('geoCityLevel'))||3;await loadGeo(v,4,lvl===4?4:5,true,$('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন')}}
const officesData=<?php echo $ffOfficesJson !== false ? $ffOfficesJson : '[]'; ?>;
/* Balua villages: rendered from md_balua_villages() (src/claude_draft.php)
   so the form options and the Muse village matcher share one list. */
const voterAreas=<?php echo json_encode(function_exists('md_balua_villages') ? md_balua_villages() : [], JSON_UNESCAPED_UNICODE); ?>;
function selectedWardNo(){const s=$('#birthPlaceWardInPaurasavaOrUnion');const o=s&&s.options[s.selectedIndex];return o&&o.value?Number(o.dataset.ward||0):0}
function officeById(id){return officesData.find(function(o){return Number(o.id)===Number(id)})||null}
function currentOffice(){return officeById(val('geoUnion'))||officeById(1356)||officesData[0]||null}
function isBaluaOffice(){return Number(val('geoUnion'))===1356}
function officeLabel(o){return Number(o.level)===4?o.bn:o.bn+' ইউনিয়ন পরিষদ'}
function buildWardOptions(){const s=$('#birthPlaceWardInPaurasavaOrUnion');if(!s)return;clearSelect(s,'ওয়ার্ড নির্বাচন করুন');const o=currentOffice();if(o)o.wards.forEach(function(w){const op=document.createElement('option');op.value=String(w.id);op.textContent=w.bn;op.dataset.ward=String(w.no);op.dataset.nameEn=w.en;s.appendChild(op)});setHidden('ward',0);syncGeoNames()}
function setPostHidden(bn,en){const b=document.querySelector('input[name="birthPlacePostOfc"]');const e=document.querySelector('input[name="birthPlacePostOfcEn"]');if(b)b.value=bn;if(e)e.value=en;const bd=$('#birthPlacePostOfc');const ed=$('#birthPlacePostOfcEn');if(bd)bd.value=bn;if(ed)ed.value=en}
function syncManualAddress(){if(isBaluaOffice())return;const hb=$('#birthPlaceHouseRoadBn');const he=$('#birthPlaceHouseRoadEn');if(hb)hb.value='গ্রামঃ '+val('manualVillageBn');if(he)he.value='Village: '+val('manualVillageEn');setPostHidden(val('manualPostBn'),val('manualPostEn'))}
function applyVillageMode(){const balua=isBaluaOffice();const vr=$('#voterAreaRow');if(vr)vr.classList.toggle('hidden',!balua);const vs=$('#voterArea');if(vs&&!balua){vs.value='';vs.disabled=true}
['manualVillageBnRow','manualVillageEnRow','manualPostBnRow','manualPostEnRow'].forEach(function(id){const r=document.getElementById(id);if(r)r.classList.toggle('hidden',balua)});
['manualVillageBn','manualVillageEn','manualPostBn','manualPostEn'].forEach(function(id){const e=document.getElementById(id);if(e){e.disabled=balua;e.required=!balua}});
if(balua){setPostHidden('বালুয়াহাট ৫৮২৬','Baluahat -5826');fillVoterAreas()}else{syncManualAddress()}}
function resetVerifiedForOfficeChange(msg,silent){if(!verified)return;verified=false;verifiedPhone='';verifiedLocation=0;const vs=$('#verifyStatus');if(vs){vs.className='status';vs.querySelector('b').textContent='হয়নি'}const sb=$('#submitBtn');if(sb)sb.disabled=true;const sh=$('#submitHint');if(sh)sh.textContent='আগে মোবাইল নম্বর যাচাই করুন';const ob=$('#otpBox');if(ob)ob.classList.add('hidden');const oi=$('#otp');if(oi)oi.value='';if(!silent)toast(msg||'অফিস বদলানো হয়েছে — আবার ওটিপি যাচাই করুন',true)}
let lastOfficeId=Number(val('geoUnion'))||1356;
function verifiedSnapshot(){
 const vs=$('#verifyStatus');const sb=$('#submitBtn');const sh=$('#submitHint');const ob=$('#otpBox');const oi=$('#otp');
 return {verified:verified,verifiedPhone:verifiedPhone,verifiedLocation:verifiedLocation,
  statusClass:vs?vs.className:'status',statusText:vs&&vs.querySelector('b')?vs.querySelector('b').textContent:'',
  submitDisabled:sb?sb.disabled:true,hint:sh?sh.textContent:'',
  otpHidden:ob?ob.classList.contains('hidden'):true,otpValue:oi?oi.value:''};
}
function restoreVerifiedSnapshot(snap){
 verified=snap.verified;verifiedPhone=snap.verifiedPhone;verifiedLocation=snap.verifiedLocation;
 const vs=$('#verifyStatus');if(vs){vs.className=snap.statusClass;const b=vs.querySelector('b');if(b)b.textContent=snap.statusText}
 const sb=$('#submitBtn');if(sb)sb.disabled=snap.submitDisabled;
 const sh=$('#submitHint');if(sh)sh.textContent=snap.hint;
 const ob=$('#otpBox');if(ob)ob.classList.toggle('hidden',snap.otpHidden);
 const oi=$('#otp');if(oi)oi.value=snap.otpValue;
}
function applyOffice(opts){
 opts=opts||{};const sel=$('#officeSelect');const o=officeById(sel?sel.value:val('geoUnion'));if(!o)return;
 const prevOfficeId=lastOfficeId;
 const snap=opts.save?verifiedSnapshot():null;
 const prevWard=val('birthPlaceWardInPaurasavaOrUnion');
 const prevVoter=val('voterArea');
 setHidden('union',o.id);setHidden('locationId',o.id);
 const gn=document.getElementById('geoUnionName');if(gn)gn.value=o.bn;
 const ge=document.getElementById('geoUnionNameEn');if(ge)ge.value=o.en;
 const u=$('#birthPlacePaurasavaOrUnion');
 if(u){u.innerHTML='';const op=document.createElement('option');op.value=String(o.id);op.textContent=o.bn;op.dataset.level=String(o.level);op.dataset.nameEn=o.en;u.appendChild(op)}
 const t=$('#officeTitle');if(t)t.textContent=officeLabel(o);
 const sub=$('#officeSub');if(sub)sub.textContent=o.bn+', সোনাতলা, বগুড়া, রাজশাহী';
 buildWardOptions();applyVillageMode();syncGeoNames();updateReview();
 if(!opts.save){lastOfficeId=Number(o.id);scheduleDraft();return}
 const wasVerified=!!(snap&&snap.verified);
 resetVerifiedForOfficeChange(null,true);
 const osel=$('#officeSelect');
 const wrap=osel?osel.closest('.field'):null;
 if(osel){osel.disabled=true;osel.setAttribute('aria-busy','true')}
 if(wrap)wrap.classList.add('is-loading');
 bdSaveChip('saving');
 post('set_default_office',{office:o.id}).then(function(){
  lastOfficeId=Number(o.id);
  bdSaveChip('saved');clearFieldError(osel);toast(wasVerified?'অফিস বদলানো হয়েছে — আবার ওটিপি যাচাই করুন':'ডিফল্ট কার্যালয় সংরক্ষিত হয়েছে',wasVerified);
 }).catch(function(e){
  // Roll the whole office UI (and any OTP-verified state) back to
  // the previous office — the save did not happen, so the form must
  // not pretend the new office is the default.
  bdSaveChip('idle');
  if(osel)osel.value=String(prevOfficeId);
  applyOffice({save:false});
  const ws=$('#birthPlaceWardInPaurasavaOrUnion');
  if(ws&&prevWard){ws.value=prevWard;if(ws.value===prevWard)ws.dispatchEvent(new Event('change'))}
  const vs2=$('#voterArea');
  if(vs2&&prevVoter){vs2.value=prevVoter;if(vs2.value===prevVoter)vs2.dispatchEvent(new Event('change'))}
  if(snap)restoreVerifiedSnapshot(snap);
  showFieldErrors([e.message],['officeSelect'],{focus:false});
  showFormError(e.message+' — আগের কার্যালয় ফিরিয়ে দেওয়া হয়েছে');
 }).finally(function(){
  if(osel){osel.disabled=false;osel.removeAttribute('aria-busy')}
  if(wrap)wrap.classList.remove('is-loading');
 });
 scheduleDraft();
}
$('#officeSelect').addEventListener('change',function(){applyOffice({save:true})});
let applicantDirty=false;let applicantSavePromise=null;
function applicantPayload(){return {applicantName:val('applicantName'),applicantBrn:enDigits(val('applicantBrn')).replace(/\D/g,''),applicantDob:dobValue('applicantDob')||val('applicantDob')}}
function applicantChip(state){
 const chip=$('#applicantSavedChip');if(!chip)return;
 const tx=$('#applicantSavedChipText');const ic=chip.querySelector('.mi');
 chip.classList.remove('is-saved','is-saving','is-error');
 if(state==='saving'){chip.classList.add('is-saving');if(ic)ic.textContent='sync';if(tx)tx.textContent='সংরক্ষণ হচ্ছে…'}
 else if(state==='saved'){chip.classList.add('is-saved');if(ic)ic.textContent='check_circle';if(tx)tx.textContent='সংরক্ষিত তথ্য'}
 else if(state==='error'){chip.classList.add('is-error');if(ic)ic.textContent='error';if(tx)tx.textContent='সংরক্ষণ হয়নি'}
 else{if(ic)ic.textContent='info';if(tx)tx.textContent='পরিবর্তন সংরক্ষণ হয়নি'}
}
function handleApplicantSaveError(e){
 const msg=String((e&&e.message)||'আবেদনকারীর তথ্য সংরক্ষণ হয়নি');
 if(/জন্ম নিবন্ধন/.test(msg)){fieldError('applicantBrn',msg);return true}
 if(/জন্ম তারিখ/.test(msg)){fieldError('applicantDob',msg);return true}
 if(/আবেদনকারীর নাম|নাম ইংরেজি/.test(msg)){fieldError('applicantName',msg);return true}
 return false;
}
function saveApplicantDefault(){
 if(applicantSavePromise)return applicantSavePromise;
 if(!applicantDirty)return Promise.resolve();
 const p=(async function(){
  while(applicantDirty){
   applicantDirty=false;
   applicantChip('saving');bdSaveChip('saving');
   const sec=$('#secApplicant');if(sec)sec.setAttribute('aria-busy','true');
   try{
    await post('set_default_applicant',applicantPayload());
    applicantChip('saved');bdSaveChip('saved');
    toast('ডিফল্ট আবেদনকারী সংরক্ষিত হয়েছে');
   }catch(e){
    applicantDirty=true;
    applicantChip('error');bdSaveChip('idle');
    throw e;
   }finally{
    if(sec)sec.removeAttribute('aria-busy');
   }
  }
 })();
 applicantSavePromise=p;
 p.then(function(){if(applicantSavePromise===p)applicantSavePromise=null},function(){if(applicantSavePromise===p)applicantSavePromise=null});
 return p;
}
function markApplicantChanged(){applicantDirty=true;applicantChip('dirty');resetVerifiedForOfficeChange('আবেদনকারী বদলানো হয়েছে — আবার ওটিপি যাচাই করুন')}
['applicantName','applicantBrn','applicantDob'].forEach(function(id){const e=document.getElementById(id);if(!e)return;e.addEventListener('input',markApplicantChanged);e.addEventListener('change',function(){saveApplicantDefault().catch(function(err){if(!handleApplicantSaveError(err))showFormError(err.message)})});e.addEventListener('blur',function(){saveApplicantDefault().catch(function(err){if(!handleApplicantSaveError(err))showFormError(err.message)})})});
['manualVillageBn','manualVillageEn','manualPostBn','manualPostEn'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',function(){syncManualAddress();updateReview()})});
function setCustomVillage(on,clear){const bn=$('#birthPlaceVilAreaTownBn');const en=$('#birthPlaceVilAreaTownEn');if(!bn||!en)return;const hb=document.querySelector('input[name="birthPlaceVilAreaTownBn"]');const he=document.querySelector('input[name="birthPlaceVilAreaTownEn"]');const lb=bn.closest('label');const le=en.closest('label');if(on){if(lb)lb.classList.remove('hidden');if(le)le.classList.remove('hidden');bn.disabled=false;en.disabled=false;if(clear){bn.value='';en.value='';if(hb)hb.value='';if(he)he.value='';bn.placeholder='গ্রাম/পাড়া/মহল্লার নাম (বাংলা)';en.placeholder='Village/area name (English)'}}else{if(lb)lb.classList.add('hidden');if(le)le.classList.add('hidden');bn.disabled=true;en.disabled=true;bn.value='ডাকঘরঃ';en.value='Post:';if(hb)hb.value='ডাকঘরঃ';if(he)he.value='Post:'}}
function resetVoterAreaFields(){const bn=$('#birthPlaceHouseRoadBn');const en=$('#birthPlaceHouseRoadEn');if(bn)bn.value='গ্রামঃ ';if(en)en.value='Village: ';setCustomVillage(false);const s=$('#voterArea');if(s)s.dataset.applied=''}
function fillVoterAreas(){const s=$('#voterArea');if(!s)return;if(!isBaluaOffice()){s.disabled=true;return}const w=selectedWardNo();clearSelect(s,w?'এলাকা নির্বাচন করুন':'আগে ওয়ার্ড নির্বাচন করুন');s.disabled=!w;if(!w)return;voterAreas.filter(function(a){return a.ward===w}).forEach(function(a){const o=document.createElement('option');o.value=a.id;o.textContent=a.bn;o.dataset.bn=a.bn;o.dataset.en=a.en;s.appendChild(o)});const o=document.createElement('option');o.value='__other';o.textContent='অন্যান্য (নিজে লিখুন)';s.appendChild(o)}
function customVillageValue(id){const e=document.getElementById(id);const v=e?String(e.value||'').trim():'';return(v&&v!=='ডাকঘরঃ'&&v!=='Post:')?v:''}
function hasCustomVillage(){return!!(customVillageValue('birthPlaceVilAreaTownBn')||customVillageValue('birthPlaceVilAreaTownEn'))}
function showCustomVillage(){const bn=customVillageValue('birthPlaceVilAreaTownBn'),en=customVillageValue('birthPlaceVilAreaTownEn');setCustomVillage(true,false);const b=$('#birthPlaceVilAreaTownBn'),e=$('#birthPlaceVilAreaTownEn');if(b)b.value=bn;if(e)e.value=en;const hb=document.querySelector('input[name="birthPlaceVilAreaTownBn"]'),he=document.querySelector('input[name="birthPlaceVilAreaTownEn"]');if(hb)hb.value=bn;if(he)he.value=en;const hbn=$('#birthPlaceHouseRoadBn'),hen=$('#birthPlaceHouseRoadEn');if(hbn)hbn.value='গ্রামঃ '+bn;if(hen)hen.value='Village: '+en;const s=$('#voterArea');if(s)s.dataset.applied='1'}
function onWardVoterChange(){if(!isBaluaOffice()){syncManualAddress();return}const s=$('#voterArea');const keep=hasCustomVillage();if(s&&s.dataset.applied==='1'&&!keep)resetVoterAreaFields();fillVoterAreas();if(keep&&s){s.value='__other';if(s.value==='__other')showCustomVillage()}}
function applyVoterArea(){const s=$('#voterArea');const o=s&&s.options[s.selectedIndex];if(!o||!o.value){if(s&&s.dataset.applied==='1'&&!hasCustomVillage())resetVoterAreaFields();return}if(o.value==='__other'){if(hasCustomVillage()){showCustomVillage();return}const hb=$('#birthPlaceHouseRoadBn');const he=$('#birthPlaceHouseRoadEn');if(hb)hb.value='গ্রামঃ ';if(he)he.value='Village: ';setCustomVillage(true,true);s.dataset.applied='1';const inp=$('#birthPlaceVilAreaTownBn');if(inp)try{inp.focus({preventScroll:true})}catch(e){}return}setCustomVillage(false);const bn=$('#birthPlaceHouseRoadBn');const en=$('#birthPlaceHouseRoadEn');if(bn)bn.value='গ্রামঃ '+o.dataset.bn;if(en)en.value='Village: '+o.dataset.en;s.dataset.applied='1'}
$('#birthPlaceDiv').addEventListener('change',onDivision);
$('#birthPlaceDist').addEventListener('change',onDistrict);
$('#birthPlaceCityCorpCantOrUpazila').addEventListener('change',onCity);
$('#birthPlacePaurasavaOrUnion').addEventListener('change',onUnion);
$('#birthPlaceWardInPaurasavaOrUnion').addEventListener('change',function(){setHidden('ward',Number(val('birthPlaceWardInPaurasavaOrUnion')))});
$('#birthPlaceWardInPaurasavaOrUnion').addEventListener('change',onWardVoterChange);
$('#voterArea').addEventListener('change',applyVoterArea);
['birthPlaceDiv','birthPlaceDist','birthPlaceCityCorpCantOrUpazila','birthPlacePaurasavaOrUnion','birthPlaceWardInPaurasavaOrUnion'].forEach(function(id){const el=document.getElementById(id);if(el)el.addEventListener('change',function(){setTimeout(syncGeoNames,0)})});
['birthPlaceVilAreaTownBn','birthPlaceVilAreaTownEn'].forEach(function(id){const el=document.getElementById(id);const h=document.querySelector('input[name="'+id+'"]');if(el&&h)el.addEventListener('input',function(){h.value=el.value})});

function setBusy(btn,on){if(!btn)return;btn.disabled=on;btn.classList.toggle('btn-busy',on);btn.setAttribute('aria-busy',on?'true':'false');if(on){if(!btn.dataset.old)btn.dataset.old=btn.innerHTML;btn.textContent='অপেক্ষা করুন…'}else if(btn.dataset.old){btn.innerHTML=btn.dataset.old;delete btn.dataset.old}}
function otpNames(){return {'personInfoForBirth.personNameBn':fullName('personFirstBn','personLastBn'),'personInfoForBirth.personNameEn':fullName('personFirstEn','personLastEn'),'personInfoForBirth.father.personNameBn':val('fatherNameBn'),'personInfoForBirth.father.personNameEn':val('fatherNameEn'),'personInfoForBirth.mother.personNameBn':val('motherNameBn'),'personInfoForBirth.mother.personNameEn':val('motherNameEn')}}
function otpPayload(){return {fatherDob:val('fatherDob'),motherDob:val('motherDob'),childDob:val('dob'),phone:val('phone'),relation:val('relationWithApplicant'),applicantName:val('applicantName'),applicantBrn:val('applicantBrn'),applicantDob:val('applicantDob'),officeAddressType:'BIRTHPLACE',geoLocationId:Number(val('geoLocationId')),geoCity:Number(val('geoCity')),geoUnion:Number(val('geoUnion')),geoWard:Number(val('geoWard')),names:otpNames()}}
let verified=<?php echo $ffVerified ? 'true' : 'false'; ?>;
let verifiedLocation=<?php echo (int)($ffState['verified_location'] ?? 0); ?>;
let verifiedPhone=<?php echo json_encode((string)preg_replace('/\D+/', '', (string)($ffState['otp_phone'] ?? ''))); ?>;
if(verified){const vs=$('#verifyStatus');vs.className='status ok';vs.querySelector('b').textContent='যাচাই হয়েছে';$('#submitBtn').disabled=false;$('#submitHint').textContent='ওটিপি যাচাই হয়েছে — এখন আবেদন জমা দিন'}
$('#phone').addEventListener('input',function(){if(verified&&enDigits(val('phone')).replace(/\D/g,'')!==verifiedPhone)resetVerifiedForOfficeChange('মোবাইল নম্বর বদলানো হয়েছে — আবার ওটিপি যাচাই করুন')});
function requireBasic(){
 if(!bootReady){showFormError('BDRIS সেশন প্রস্তুত নয়, পেজ রিফ্রেশ করুন');return false}
 if(!fullName('personFirstBn','personLastBn'))return fieldError('personLastBn','শিশুর নাম আগে দিন');
 if(!fullName('personFirstEn','personLastEn'))return fieldError('personLastEn','শিশুর নাম ইংরেজিতে দিন');
 if(!val('fatherNameBn'))return fieldError('fatherNameBn','পিতার নাম বাংলায় দিন');
 if(!val('fatherNameEn'))return fieldError('fatherNameEn','পিতার নাম ইংরেজিতে দিন');
 if(!val('motherNameBn'))return fieldError('motherNameBn','মাতার নাম বাংলায় দিন');
 if(!val('motherNameEn'))return fieldError('motherNameEn','মাতার নাম ইংরেজিতে দিন');
 if(!val('birthPlaceWardInPaurasavaOrUnion'))return fieldError('birthPlaceWardInPaurasavaOrUnion','ওয়ার্ড নির্বাচন করুন');
 if(!/^(01\d{9}|8801\d{9})$/.test(enDigits(val('phone')).replace(/\D/g,'')))return fieldError('phone','সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন');
 if(!val('applicantName'))return fieldError('applicantName','আবেদনকারীর নাম ইংরেজিতে দিন');
 if(!val('relationWithApplicant'))return fieldError('applicantName','আবেদনকারীর সম্পর্ক নির্বাচন করুন');
 return true;
}
function otpSendError(e){
 if(handleApplicantSaveError(e))return;
 const msg=String((e&&e.message)||'ওটিপি পাঠানো যায়নি');
 if(/ওয়ার্ড/.test(msg)){fieldError('birthPlaceWardInPaurasavaOrUnion',msg);return}
 if(/কার্যালয়|অফিস/.test(msg)){fieldError('officeSelect',msg);return}
 if(/আবেদনকারী/.test(msg)){fieldError('applicantName',msg);return}
 if(/নাম/.test(msg)){fieldError(firstEmptyId(['personLastBn','personLastEn','fatherNameBn','fatherNameEn','motherNameBn','motherNameEn']),msg);return}
 if(/মোবাইল|নম্বর|phone/i.test(msg)){fieldError('phone',msg);return}
 showFieldErrors([msg],['phone'],{focus:false});
 showFormError(msg);
}
function otpVerifyError(e){
 if(handleApplicantSaveError(e))return;
 const msg=String((e&&e.message)||'ওটিপি যাচাই হয়নি');
 if(/এই নম্বরে|মোবাইল নম্বর/.test(msg)){fieldError('phone',msg);return}
 if(/ওয়ার্ড/.test(msg)){fieldError('birthPlaceWardInPaurasavaOrUnion',msg);return}
 if(/কার্যালয়|অফিস/.test(msg)){fieldError('officeSelect',msg);return}
 if(/আবেদনকারী/.test(msg)){fieldError('applicantName',msg);return}
 fieldError('otp',msg);
}

function parentAgeWarning(){const cd=dobValue('dob');if(!cd)return'';const cp=cd.split('/').map(Number);for(const t of ['father','mother']){const pd=dobValue(t+'Dob');if(!pd)continue;const pp=pd.split('/').map(Number);let age=cp[2]-pp[2];if(cp[1]<pp[1]||(cp[1]===pp[1]&&cp[0]<pp[0]))age--;if(age<14){const label=t==='father'?'পিতার':'মাতার';const msg=label+' নিবন্ধিত জন্ম তারিখ '+pd+' — শিশুর জন্মের সময় বয়স ১৪ বছরের কম, তাই আবেদন গ্রহণ (receive) হবে না। আগে '+label+' জন্ম তারিখ সংশোধন করে বয়স ১৪ বা বেশি করতে হবে।';fieldError(t+'Dob',msg);showFormError(msg);return msg}}return''}
$('#sendOtpBtn').addEventListener('click',async function(){
 if(this.disabled||!requireBasic()||parentAgeWarning())return;
 const b=this;setBusy(b,true);
 try{
  await saveApplicantDefault();
  const j=await post('send_otp',otpPayload());
  // A fresh OTP supersedes any earlier verification (the server
  // resets it too) — submit stays locked until this code verifies.
  verified=false;verifiedPhone='';verifiedLocation=0;
  const sb=$('#submitBtn');if(sb)sb.disabled=true;
  const sh=$('#submitHint');if(sh)sh.textContent='ওটিপি কোড দিয়ে যাচাই করুন';
  clearFieldError(document.getElementById('phone'));
  toast(j.message||'ওটিপি পাঠানো হয়েছে');
  $('#otpBox').classList.remove('hidden');
  const oe=$('#otp');if(oe){oe.value='';try{oe.focus({preventScroll:true})}catch(e){}}
  $('#verifyStatus').className='status';$('#verifyStatus').querySelector('b').textContent='ওটিপি পাঠানো হয়েছে';
 }catch(e){otpSendError(e)}finally{setBusy(b,false)}
});
$('#verifyOtpBtn').addEventListener('click',async function(){
 if(this.disabled)return;
 const code=enDigits(val('otp')).replace(/\D/g,'');
 if(code.length<4){fieldError('otp','ওটিপি কোড দিন');return}
 if(!requireBasic())return;
 const b=this;setBusy(b,true);
 try{
  await saveApplicantDefault();
  const p=otpPayload();p.otp=code;
  const j=await post('verify_otp',p);
  verified=true;verifiedLocation=Number(val('geoLocationId'))||0;verifiedPhone=enDigits(val('phone')).replace(/\D/g,'');
  clearFieldError(document.getElementById('otp'));clearFieldError(document.getElementById('phone'));
  toast(j.message||'যাচাই হয়েছে');
  $('#verifyStatus').className='status ok';$('#verifyStatus').querySelector('b').textContent='যাচাই হয়েছে';
  $('#submitBtn').disabled=false;$('#submitHint').textContent='ওটিপি যাচাই হয়েছে — এখন আবেদন জমা দিন';
 }catch(e){otpVerifyError(e)}finally{setBusy(b,false)}
});

$('#uploadBtn').addEventListener('click',async function(){if(this.disabled)return;if(!bootReady){showFormError('BDRIS সেশন প্রস্তুত নয়, পেজ রিফ্রেশ করুন');return}let type=val('attachmentType');if(!type&&dobValue('dob')){setBusy(this,true);try{await loadTypes()}catch(e){}setBusy(this,false);type=val('attachmentType')}if(!type){fieldError(dobValue('dob')?'attachmentType':'dob',dobValue('dob')?'সংযুক্তির ধরন আনা যায়নি — একটু পরে আবার চেষ্টা করুন':'আগে জন্ম তারিখ দিন');return}if(uploaded.some(function(a){return Number(a.type)===Number(type)})){fieldError('attachmentType','এই ধরনের সংযুক্তি আগেই আছে, মুছে আবার চেষ্টা করুন');return}$('#fileInput').click()});
async function uploadAttachmentFile(f){
 if(!f)return false;
 const okType=['image/jpeg','image/png','application/pdf'].indexOf(f.type)>=0||/\.(jpe?g|png|pdf)$/i.test(String(f.name||''));
 if(!okType){fieldError('attachmentType','শুধু JPG, PNG বা PDF ফাইল দিন');return false}
 if(f.size>UPLOAD_MAX){fieldError('attachmentType','ফাইলের আকার সর্বোচ্চ '+UPLOAD_MAX_LABEL+' মেগাবাইটের মধ্যে হতে হবে');return false}
 const sel=$('#attachmentType');const o=sel.options[sel.selectedIndex];const type=Number(sel.value);const typeName=o?o.textContent:'';
 if(!type){fieldError('attachmentType','আগে সংযুক্তির ধরন নির্বাচন করুন');return false}
 if(uploaded.some(function(a){return Number(a.type)===type})){fieldError('attachmentType','এই ধরনের সংযুক্তি আগেই আছে, মুছে আবার চেষ্টা করুন');return false}
 const b=$('#uploadBtn');setBusy(b,true);uploadProg('determinate',0,f.size);let ok=false;
 try{const j=await uploadXhr(f,type,typeName,function(loaded,total){uploadProg('determinate',loaded,total)});uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});renderFiles();updateTypeHint();updateReview();ok=true;uploadProg('done');clearFieldError(sel);toast('সংযুক্তি যোগ হয়েছে — '+typeName)}
 catch(e){showFieldErrors([e.message],['attachmentType'],{focus:false});showFormError(e.message)}
 finally{$('#fileInput').value='';setBusy(b,false);if(ok)setTimeout(hideUploadProg,900);else hideUploadProg()}
 return ok;
}
$('#fileInput').addEventListener('change',async function(){const f=this.files&&this.files[0];if(f)await uploadAttachmentFile(f);this.value=''});
async function pasteAttachments(files){
 if(!files||!files.length)return;
 if(!bootReady){showFormError('BDRIS সেশন প্রস্তুত নয়, পেজ রিফ্রেশ করুন');return}
 const sel=$('#attachmentType');
 if(!sel.value&&dobValue('dob')){try{await loadTypes()}catch(e){}}
 const opts=Array.prototype.slice.call(sel.options).filter(function(o){return o.value});
 if(!opts.length){fieldError(dobValue('dob')?'attachmentType':'dob',dobValue('dob')?'সংযুক্তির ধরন আনা যায়নি — একটু পরে আবার চেষ্টা করুন':'আগে জন্ম তারিখ দিন, তারপর পেস্ট করুন');return}
 for(const f of files){
   const empty=opts.filter(function(o){return !uploaded.some(function(a){return Number(a.type)===Number(o.value)})});
   if(!empty.length){fieldError('attachmentType','সব সংযুক্তির ধরন ভরা আছে — কোনোটি মুছে তারপর পেস্ট করুন');toast('সব সংযুক্তির ধরন ভরা আছে',true);return}
   const target=empty.filter(function(o){return o.value===sel.value})[0]||empty[0];
   sel.value=target.value;
   await uploadAttachmentFile(f);
 }
}
document.addEventListener('paste',function(ev){
 if(!window.BdPaste)return;
 const files=BdPaste.filesFromEvent(ev);
 if(!files.length)return;
 ev.preventDefault();
 pasteAttachments(files);
});
const pasteBtnEl=$('#pasteBtn');
if(pasteBtnEl)pasteBtnEl.addEventListener('click',async function(){
 if(!window.BdPaste)return;
 setBusy(this,true);
 try{await pasteAttachments(await BdPaste.readClipboardFiles())}
 catch(e){toast(e.message||'পেস্ট করা যায়নি',true);showFormError(e.message||'পেস্ট করা যায়নি')}
 finally{setBusy(this,false)}
});

const appForm=$('#appForm');
function setText(id,v){const e=document.getElementById(id);if(e)e.textContent=String(v||'').trim()||'—'}
function updateReview(){
 setText('rvNameBn',fullName('personFirstBn','personLastBn'));
 setText('rvNameEn',fullName('personFirstEn','personLastEn'));
 setText('rvDob',enDigits(val('dob')));
 const g=$('#gender');const gv=g?g.value:'';
 setText('rvGenderText',g&&gv?g.options[g.selectedIndex].textContent:'');
 const gi=$('#rvGenderIcon');if(gi)gi.textContent=gv==='FEMALE'?'face_3':(gv==='THIRD_GENDER'?'face_2':(gv?'face':''));
 setText('rvFatherBn',val('fatherNameBn'));
 setText('rvFatherEn',val('fatherNameEn'));
 setText('rvMotherBn',val('motherNameBn'));
 setText('rvMotherEn',val('motherNameEn'));
}
function clearFormError(){if(window.ffCloseErrPop)window.ffCloseErrPop()}
function showFormError(msg,quiet){window.__popMsgAt={msg:msg,at:Date.now()};if(window.ffShowErrPop){window.ffShowErrPop(msg)}else{toast(msg,true)}}
function clearFieldErrors(){$$('.field-err').forEach(function(n){n.remove()});$$('.is-invalid').forEach(function(n){n.classList.remove('is-invalid');n.removeAttribute('aria-invalid')})}
function isVisibleField(el){
 if(!el||el.type==='hidden')return false;
 let n=el;
 while(n&&n!==document.body){if(n.hidden||(n.classList&&n.classList.contains('hidden')))return false;n=n.parentElement}
 return !!(el.offsetParent||(el.getClientRects&&el.getClientRects().length));
}
function firstEmptyId(ids){for(let i=0;i<ids.length;i++){if(!val(ids[i]))return ids[i]}return ids[0]}
// Server error keys do not always name a visible control (voterArea is
// disabled until a ward is picked and hidden for non-Balua offices,
// there is no email input, one parent-name error covers four fields,
// gender is a 1px select behind the text pills). Map every key to
// visible field(s) so an error is never marked on an invisible box.
function mapErrorField(id,msg){
 msg=String(msg||'');
 const manual=['manualVillageBn','manualVillageEn','manualPostBn','manualPostEn'];
 if(id==='gender')return['gender'];
 if(id==='email')return['phone'];
 if(id==='relationWithApplicant'||id==='relation')return['applicantName'];
 if(id==='voterArea'){
  if(!isBaluaOffice())return[manual.filter(function(m){return !val(m)})[0]||'manualVillageBn'];
  const vs=document.getElementById('voterArea');
  if(vs&&vs.value==='__other')return[firstEmptyId(['birthPlaceVilAreaTownBn','birthPlaceVilAreaTownEn'])];
  if(vs&&!vs.disabled&&isVisibleField(vs)&&!vs.value)return['voterArea'];
  return['birthPlaceWardInPaurasavaOrUnion'];
 }
 if(id==='manualVillageBn'||id==='manualVillageEn'||id==='manualPostBn'||id==='manualPostEn'){
  if(isBaluaOffice())return['birthPlaceWardInPaurasavaOrUnion'];
  const empty=manual.filter(function(m){return !val(m)});
  return empty.length?empty:[id];
 }
 if(id==='fatherNameBn'||id==='fatherNameEn'||id==='motherNameBn'||id==='motherNameEn'){
  const names=['fatherNameBn','fatherNameEn','motherNameBn','motherNameEn'];
  const empty=names.filter(function(m){return !val(m)});
  return empty.length?empty:[id];
 }
 if(id==='personLastBn'||id==='personLastEn'){
  const names=['personLastBn','personLastEn'];
  const empty=names.filter(function(m){return !val(m)});
  return empty.length?empty:[id];
 }
 if(id==='birthPlaceWardInPaurasavaOrUnion'&&/কার্যালয়|অফিস/.test(msg))return['officeSelect'];
 if(id==='phone'&&/সম্পর্ক/.test(msg))return['applicantName'];
 if(id==='phone'&&/আবেদনকারী/.test(msg)&&!/মোবাইল|নম্বর|ওটিপি/.test(msg))return['applicantName'];
 if(id==='otp'){const ob=document.getElementById('otpBox');if(ob)ob.classList.remove('hidden');return['otp']}
 const el=document.getElementById(id);
 if(el&&(id==='gender'||(isVisibleField(el)&&!el.disabled)))return[id];
 if(el&&isVisibleField(el))return[id];
 return['phone'];
}
function showFieldErrors(errors,fields,opts){
 opts=opts||{};
 clearFieldErrors();
 const list=Array.isArray(errors)?errors:[];const map=Array.isArray(fields)?fields:[];
 let first=null;const seen={};
 list.forEach(function(msg,i){
  const rawId=map[i]||'';if(!rawId)return;
  mapErrorField(rawId,msg).forEach(function(id){
   if(seen[id])return;seen[id]=true;
   const n=document.createElement('small');n.className='field-err';n.dataset.for=id;n.textContent=msg;
   if(id==='gender'){
    const picker=document.querySelector('.bd-gender-picker');
    const sel=document.getElementById('gender');
    if(picker){picker.classList.add('is-invalid');picker.insertAdjacentElement('afterend',n)}
    if(sel){sel.classList.add('is-invalid');sel.setAttribute('aria-invalid','true')}
    if(!first)first=(picker&&picker.querySelector('.bd-gender-opt'))||sel;
    return;
   }
   const el=document.getElementById(id);if(!el)return;
   el.classList.add('is-invalid');el.setAttribute('aria-invalid','true');
   const host=el.closest('.input-group')||el;
   host.insertAdjacentElement('afterend',n);
   if(!first)first=el;
  });
 });
 if(first&&opts.focus!==false&&!window.__bdFailOpen){try{first.scrollIntoView({behavior:'smooth',block:'center'})}catch(e){}setTimeout(function(){try{first.focus({preventScroll:true})}catch(e){}},250)}
 return first;
}
function fieldError(id,msg){showFieldErrors([msg],[id]);toast(msg,true);return false}
function clearFieldError(el){
 if(!el||!el.id)return;
 const n=document.querySelector('.field-err[data-for="'+el.id+'"]');if(n)n.remove();
 el.classList.remove('is-invalid');el.removeAttribute('aria-invalid');
 if(el.id==='gender'){const p=document.querySelector('.bd-gender-picker');if(p)p.classList.remove('is-invalid')}
}
const FIELD_MSGS={personLastBn:'শিশুর পুরো নাম বাংলায় দিন',personLastEn:'শিশুর পুরো নাম ইংরেজিতে দিন',dob:'জন্ম তারিখ DD/MM/YYYY আকারে দিন',gender:'লিঙ্গ নির্বাচন করুন',thChild:'সন্তান সংখ্যা নির্বাচন করুন',birthPlaceWardInPaurasavaOrUnion:'ওয়ার্ড নির্বাচন করুন',voterArea:'গ্রাম/এলাকা নির্বাচন করুন',manualVillageBn:'গ্রাম বাংলায় লিখুন',manualVillageEn:'গ্রাম ইংরেজিতে লিখুন',manualPostBn:'ডাকঘর বাংলায় লিখুন',manualPostEn:'ডাকঘর ইংরেজিতে লিখুন',fatherNameBn:'পিতার নাম বাংলায় দিন',fatherNameEn:'পিতার নাম ইংরেজিতে দিন',motherNameBn:'মাতার নাম বাংলায় দিন',motherNameEn:'মাতার নাম ইংরেজিতে দিন',applicantName:'আবেদনকারীর নাম ইংরেজিতে দিন',phone:'সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন',otp:'ওটিপি কোড দিন',attachmentType:'সংযুক্তির ধরন নির্বাচন করুন',officeSelect:'কার্যালয় নির্বাচন করুন'};
function validDobValue(id){
 const d=dobValue(id);if(!d)return false;
 const p=d.split('/').map(Number);
 const dt=new Date(p[2],p[1]-1,p[0]);
 return dt.getFullYear()===p[2]&&dt.getMonth()===p[1]-1&&dt.getDate()===p[0];
}
function validateRequiredVisible(){
 const errors=[];const fields=[];
 const add=function(id,msg){if(fields.indexOf(id)<0){fields.push(id);errors.push(msg||FIELD_MSGS[id]||'এই ঘরটি পূরণ করুন')}};
 Array.prototype.forEach.call(appForm.querySelectorAll('[required]'),function(el){
  if(el.id==='gender'){if(!el.value)add('gender');return}
  if(el.disabled||!isVisibleField(el))return;
  if(!String(el.value||'').trim())add(el.id);
 });
 if(val('dob')&&!validDobValue('dob'))add('dob');
 ['fatherDob','motherDob','applicantDob'].forEach(function(id){
  const el=document.getElementById(id);
  if(el&&!el.disabled&&isVisibleField(el)&&val(id)&&!validDobValue(id))add(id,(FIELD_MSGS[id]||'জন্ম তারিখ DD/MM/YYYY আকারে দিন'));
 });
 const phoneDigits=enDigits(val('phone')).replace(/\D/g,'');
 if(val('phone')&&!/^(01\d{9}|8801\d{9})$/.test(phoneDigits))add('phone');
 if(val('nid')){const d=enDigits(val('nid')).replace(/\D/g,'');if(d.length<10||d.length>17)add('nid','জাতীয় পরিচয়পত্র নম্বর সঠিক নয়')}
 if(val('applicantBrn')&&enDigits(val('applicantBrn')).replace(/\D/g,'').length!==17)add('applicantBrn','আবেদনকারীর জন্ম নিবন্ধন নম্বর ঠিক ১৭ ডিজিটের হতে হবে');
 ['fatherUbrn','motherUbrn'].forEach(function(id){
  const el=document.getElementById(id);
  if(el&&!el.disabled&&isVisibleField(el)&&val(id)&&enDigits(val(id)).replace(/\D/g,'').length!==17)add(id,'জন্ম নিবন্ধন নম্বর ঠিক ১৭ ডিজিটের হতে হবে');
 });
 if(isBaluaOffice()&&val('birthPlaceWardInPaurasavaOrUnion')){
  const vs=document.getElementById('voterArea');
  if(vs&&vs.value==='__other'){
   if(!val('birthPlaceVilAreaTownBn'))add('birthPlaceVilAreaTownBn','গ্রাম/এলাকার নাম বাংলায় লিখুন');
   if(!val('birthPlaceVilAreaTownEn'))add('birthPlaceVilAreaTownEn','গ্রাম/এলাকার নাম ইংরেজিতে লিখুন');
  }
 }
 if(errors.length){showFieldErrors(errors,fields);toast(errors[0],true);return false}
 return true;
}
function trapTab(container,e){
 const f=Array.prototype.slice.call(container.querySelectorAll('button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),summary,[tabindex]:not([tabindex="-1"])')).filter(function(el){return el.offsetParent!==null||el.getClientRects().length});
 if(!f.length){e.preventDefault();return}
 const first=f[0];const last=f[f.length-1];
 if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus()}
 else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus()}
 else if(!container.contains(document.activeElement)){e.preventDefault();first.focus()}
}
// Generic button-only confirm (attachment delete, draft reset):
// focus trapped inside, returned to the invoking control on close,
// the confirm button carries the busy spinner while the action runs.
let bdActionCb=null;let bdActionLastFocus=null;let bdActionBusy=false;
function closeActionConfirm(restore){
 const pop=$('#bdActionPop');if(pop)pop.hidden=true;
 document.body.style.overflow='';
 bdActionCb=null;bdActionBusy=false;
 const go=$('#bdActionGo');const back=$('#bdActionBack');
 if(go){setBusy(go,false);go.disabled=false}
 if(back)back.disabled=false;
 if(restore!==false&&bdActionLastFocus&&bdActionLastFocus.focus&&document.contains(bdActionLastFocus))bdActionLastFocus.focus();
 else if(restore!==false){const fb=document.getElementById('attachmentType')||document.getElementById('uploadBtn');if(fb&&fb.focus)fb.focus()}
 bdActionLastFocus=null;
}
function openActionConfirm(opts,onGo){
 const pop=$('#bdActionPop');if(!pop||!pop.hidden)return;
 opts=opts||{};
 bdActionCb=onGo;bdActionBusy=false;
 bdActionLastFocus=opts.returnFocus||document.activeElement;
 const t=$('#bdActionTitle');if(t)t.textContent=opts.title||'নিশ্চিত করুন';
 const m=$('#bdActionMsg');if(m)m.textContent=opts.message||'';
 const ic=$('#bdActionIcon');if(ic)ic.textContent=opts.icon||'delete';
 const go=$('#bdActionGo');const back=$('#bdActionBack');
 if(go){delete go.dataset.old;go.innerHTML='';const gi=document.createElement('span');gi.className='mi';gi.setAttribute('aria-hidden','true');gi.textContent=opts.goIcon||'check_circle';go.appendChild(gi);go.appendChild(document.createTextNode(opts.goLabel||'নিশ্চিত করুন'));go.disabled=false}
 if(back){back.textContent=opts.backLabel||'বাতিল';back.disabled=false}
 pop.hidden=false;document.body.style.overflow='hidden';
 if(back)back.focus();
}
$('#bdActionBack').addEventListener('click',function(){if(bdActionBusy)return;closeActionConfirm()});
$('#bdActionGo').addEventListener('click',async function(){
 if(bdActionBusy||!bdActionCb)return;
 bdActionBusy=true;
 const go=this;const back=$('#bdActionBack');
 setBusy(go,true);if(back)back.disabled=true;
 try{
  await bdActionCb();
  closeActionConfirm();
 }catch(e){
  const rf=bdActionLastFocus;
  closeActionConfirm(false);
  if(rf&&rf.focus&&document.contains(rf))rf.focus();
  else{const fb=document.getElementById('attachmentType')||document.getElementById('uploadBtn');if(fb&&fb.focus)fb.focus()}
  showFormError((e&&e.message)||'কাজটি করা যায়নি');
 }
});
document.addEventListener('keydown',function(e){
 const pop=$('#bdActionPop');
 if(!pop||pop.hidden)return;
 if(e.key==='Escape'){e.preventDefault();return}
 if(e.key==='Tab')trapTab(pop,e);
});
appForm.addEventListener('input',function(e){clearFieldError(e.target);updateReview();scheduleDraft()});
appForm.addEventListener('change',function(e){clearFieldError(e.target);updateReview();scheduleDraft()});
$$('[data-goto]').forEach(function(b){b.addEventListener('click',function(){const t=document.getElementById(b.dataset.goto);if(!t)return;t.scrollIntoView({behavior:'smooth',block:'start'});const f=t.querySelector('input:not([type=hidden]),select');if(f)setTimeout(function(){try{f.focus({preventScroll:true})}catch(e){}},350)})});
// Per-intent idempotency key for the final submit: one key per
// submission intent, regenerated after a successful response. If a
// network failure hides the server's answer, re-calling with the
// same key is safe — the server returns the stored result for an
// already-processed key instead of submitting a duplicate.
let submitKey='';
function newSubmitKey(){try{submitKey=(window.crypto&&crypto.randomUUID)?crypto.randomUUID():'k'+Date.now().toString(36)+Math.random().toString(36).slice(2,12)}catch(e){submitKey='k'+Date.now().toString(36)+Math.random().toString(36).slice(2,12)}}
newSubmitKey();
function hideSubmitBoxes(){const e=$('#submitErr');if(e){e.classList.add('hidden');e.textContent=''}const o=$('#submitOk');if(o){o.classList.add('hidden');o.innerHTML=''}}
function showSubmitError(msg){const box=$('#submitErr');if(box){box.textContent=msg;box.classList.remove('hidden')}else{showFormError(msg,true)}}
function showSubmitSuccess(j){
 // A successful submit (including the server's duplicate-key replay
 // of an earlier success) goes straight to the application print
 // page — the one allowed page change in this form.
 window.location.href=location.pathname+'?done=1';
}
// ── Redesign popups (confirm + failure) ──────────────────────
// Same modal shell as the form's error popup, but these two are
// dismissed ONLY by their buttons — no Esc / backdrop handler is
// registered for them on purpose. Tab is trapped inside each and
// focus returns to the invoking control when it closes.
let bdConfirmCb=null;
let bdConfirmOpen=false;
let bdConfirmLastFocus=null;
let bdFailLastFocus=null;
let submitInFlight=false;
function resetConfirmButtons(){
 const go=$('#bdConfirmGo');const back=$('#bdConfirmBack');
 if(go){setBusy(go,false);go.disabled=false}
 if(back)back.disabled=false;
}
function openBdConfirm(cb){
 const pop=$('#bdConfirmPop');if(!pop){cb();return}
 if(bdConfirmOpen||submitInFlight)return;
 bdConfirmCb=cb;bdConfirmOpen=true;
 bdConfirmLastFocus=$('#submitBtn')||document.activeElement;
 resetConfirmButtons();
 const grid=$('#reviewGrid');const host=$('#bdConfirmReview');
 if(grid&&host){host.innerHTML='';const clone=grid.cloneNode(true);clone.removeAttribute('id');clone.querySelectorAll('[id]').forEach(function(n){n.removeAttribute('id')});host.appendChild(clone)}
 pop.hidden=false;document.body.style.overflow='hidden';
 const go=$('#bdConfirmGo');if(go)go.focus();
}
function closeBdConfirm(restore){
 const pop=$('#bdConfirmPop');if(pop)pop.hidden=true;
 bdConfirmOpen=false;bdConfirmCb=null;
 resetConfirmButtons();
 if(!window.__bdFailOpen)document.body.style.overflow='';
 if(restore&&bdConfirmLastFocus&&bdConfirmLastFocus.focus&&document.contains(bdConfirmLastFocus))bdConfirmLastFocus.focus();
 bdConfirmLastFocus=null;
}
$('#bdConfirmBack').addEventListener('click',function(){if(submitInFlight)return;closeBdConfirm(true)});
$('#bdConfirmGo').addEventListener('click',function(){
 if(submitInFlight||!bdConfirmCb)return;
 const cb=bdConfirmCb;bdConfirmCb=null;
 cb();
});
function showBdFail(msg,debug){window.__bdFailOpen=true;
 const pop=$('#bdFailPop');if(!pop){showFormError(msg);return}
 bdFailLastFocus=$('#submitBtn')||document.activeElement;
 const m=$('#bdFailMsg');if(m)m.textContent=msg;
 const d=$('#bdFailDebug');const pre=$('#bdFailDebugText');
 if(d&&pre){if(debug){pre.textContent=debug;d.hidden=false;d.open=false}else{d.hidden=true;pre.textContent=''}}
 pop.hidden=false;document.body.style.overflow='hidden';
 const b=$('#bdFailBack');if(b)b.focus();
}
function closeBdFail(){
 const pop=$('#bdFailPop');if(pop)pop.hidden=true;
 document.body.style.overflow='';window.__bdFailOpen=false;
 const f=document.querySelector('.is-invalid');
 if(f){
  const target=f.id==='gender'?(document.querySelector('.bd-gender-opt')||f):f;
  try{target.scrollIntoView({behavior:'smooth',block:'center'})}catch(e){}
  setTimeout(function(){try{target.focus({preventScroll:true})}catch(e){}},250);
 }else if(bdFailLastFocus&&bdFailLastFocus.focus&&document.contains(bdFailLastFocus)){
  bdFailLastFocus.focus();
 }
 bdFailLastFocus=null;
}
$('#bdFailBack').addEventListener('click',closeBdFail);
document.addEventListener('keydown',function(e){
 const cp=$('#bdConfirmPop');const fp=$('#bdFailPop');
 const open=(cp&&!cp.hidden)?cp:((fp&&!fp.hidden)?fp:null);
 if(!open)return;
 if(e.key==='Escape'){e.preventDefault();return}
 if(e.key==='Tab')trapTab(open,e);
});
appForm.addEventListener('submit',function(e){
 e.preventDefault();
 // In-flight / confirm-open guard: Enter (or a second click) can
 // never start a parallel confirm or a parallel send.
 if(submitInFlight||bdConfirmOpen)return;
 if(!validateRequiredVisible())return;
 if(!verified){fieldError('phone','আগে মোবাইল নম্বর ওটিপি দিয়ে যাচাই করুন');return}
 if(verifiedPhone&&verifiedPhone!==enDigits(val('phone')).replace(/\D/g,'')){fieldError('phone','নম্বর বদলেছে, আবার ওটিপি যাচাই করুন');return}
 if(!uploaded.length){fieldError('attachmentType','প্রয়োজনীয় সংযুক্তি দিন');return}
 const sel=$('#attachmentType');const ids=Array.from(sel.options).filter(function(o){return o.value}).map(function(o){return Number(o.value)});const have=uploaded.map(function(a){return Number(a.type)});
 if(ids.some(function(id){return have.indexOf(id)<0})){fieldError('attachmentType','প্রতিটি প্রয়োজনীয় সংযুক্তি যোগ করুন');return}
 // All validations passed — the redesign's double-check popup
 // comes first; the original submit flow below runs unchanged
 // only after the user confirms there. The popup stays open with
 // its confirm button spinning while the send is in flight.
 openBdConfirm(function(){
 if(submitInFlight)return;
 submitInFlight=true;
 clearFormError();clearFieldErrors();hideSubmitBoxes();
 const go=$('#bdConfirmGo');const back=$('#bdConfirmBack');
 if(go)setBusy(go,true);
 if(back)back.disabled=true;
 const b=$('#submitBtn');setBusy(b,true);b.classList.add('btn-busy');
 let netTries=0;
 const send=function(){
  const fd=new FormData(appForm);fd.set('submitKey',submitKey);
  /* Pre-2013 child: parent BRN/DOB boxes may now be visible for
     লোকাল সার্চ, but the BDRIS payload stays exactly as before
     (parent ubrn/dob empty) — only the filled names go. */
  if(!parentVerifyAllowed()){fd.set('fatherUbrn','');fd.set('fatherDob','');fd.set('motherUbrn','');fd.set('motherDob','')}if(window.BdDrafts&&BdDrafts.currentId())fd.set('serverDraftId',String(BdDrafts.currentId()));
  fetch(api('submit'),{method:'POST',headers:{'Accept':'application/json'},body:fd})
  .then(function(r){return r.json().catch(function(){if(isSessionExpired(r)){const se=new Error(SESSION_EXPIRED_MSG);se.server=true;se.sessionExpired=true;throw se}throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি')}).then(function(j){if(!r.ok||!j||!j.ok){const err=new Error((j&&(j.message||j.error))||'আবেদন জমা হয়নি');err.payload=j;err.server=true;throw err}return j})})
  .then(function(j){
   // Keep submitInFlight set: the page is leaving for the result.
   closeBdConfirm(false);
   setBusy(b,false);b.classList.remove('btn-busy');
   draftOff=true;draftDirty=false;dropDraft();hideDraftBar();updateDraftAffordance();
   if(window.BdDrafts)BdDrafts.clearCurrent();
   newSubmitKey();
   showSubmitSuccess(j);
   b.disabled=true;const sh=$('#submitHint');if(sh)sh.textContent='আবেদন জমা হয়েছে';
  })
  .catch(function(err){
   // No JSON answer from the server (network failure): the request
   // may or may not have been processed. Retry with the SAME submit
   // key — the server-side idempotency guard makes this safe.
   if(!err.server&&netTries<2){netTries++;send();return}
   submitInFlight=false;
   closeBdConfirm(false);
   setBusy(b,false);b.classList.remove('btn-busy');
   if(err&&err.sessionExpired){if(b&&b.focus)b.focus();showFormError(SESSION_EXPIRED_MSG);return}
   const p=(err&&err.payload)||{};const hasFields=Array.isArray(p.errors)&&p.errors.length>0;
   if(hasFields)showFieldErrors(p.errors,p.fields,{focus:false});
   showBdFail(p.message||err.message||'আবেদন জমা হয়নি',typeof p.debug==='string'?p.debug:'');
  });
 };
 send();
 });
});

const DRAFT_KEY='bdrisBirthDraftV1';
const draftFields=['personFirstBn','personLastBn','personFirstEn','personLastEn','dob','gender','thChild','nid','fatherUbrn','fatherDob','fatherNameBn','fatherNameEn','motherUbrn','motherDob','motherNameBn','motherNameEn','officeSelect','birthPlaceWardInPaurasavaOrUnion','voterArea','birthPlaceVilAreaTownBn','birthPlaceVilAreaTownEn','manualVillageBn','manualVillageEn','manualPostBn','manualPostEn','phone'];
let draftDirty=false;let draftOff=false;
function draftHasData(d){return !!(d&&d.fields&&Object.keys(d.fields).some(function(k){return k!=='officeSelect'&&String(d.fields[k]||'').trim()!==''}))}
function readDraft(){try{const raw=localStorage.getItem(DRAFT_KEY);if(!raw)return null;const d=JSON.parse(raw);return d&&d.fields?d:null}catch(e){return null}}
function dropDraft(){try{localStorage.removeItem(DRAFT_KEY)}catch(e){}}
const BD_CHIP_IDLE='<span class="mi" aria-hidden="true">cloud_done</span>';
const BD_CHIP_CHECK='<span class="mi" aria-hidden="true">check</span>';
const BD_CHIP_SYNC='<span class="mi" aria-hidden="true">sync</span>';
let bdChipTimer=0;
function bdSaveChip(state){
 const chip=$('#autosaveChip');if(!chip)return;
 const ic=$('#autosaveChipIcon');const tx=$('#autosaveChipText');
 chip.classList.remove('is-saving','is-saved');
 clearTimeout(bdChipTimer);
 if(state==='saving'){chip.classList.add('is-saving');if(ic)ic.innerHTML=BD_CHIP_SYNC;if(tx)tx.textContent='সেভ হচ্ছে…'}
 else if(state==='saved'){chip.classList.add('is-saved');if(ic)ic.innerHTML=BD_CHIP_CHECK;if(tx)tx.textContent='ব্রাউজার+সার্ভারে সেভ হয়েছে';bdChipTimer=setTimeout(function(){bdSaveChip('idle')},4000)}
 else{if(ic)ic.innerHTML=BD_CHIP_IDLE;if(tx)tx.textContent='অটো-সেভ চালু'}
}
function saveDraft(){if(draftOff)return;try{const f={};draftFields.forEach(function(id){const e=document.getElementById(id);if(e&&!e.disabled)f[id]=e.value});const d={v:1,at:Date.now(),fields:f};if(draftHasData(d)){bdSaveChip('saving');localStorage.setItem(DRAFT_KEY,JSON.stringify(d));setTimeout(function(){bdSaveChip('saved')},450)}else{dropDraft();bdSaveChip('idle')}updateDraftAffordance()}catch(e){}}
function scheduleDraft(){draftDirty=true;updateDraftAffordance();if(window.BdDrafts)BdDrafts.saveSoon()}
setInterval(function(){if(draftDirty&&!draftOff){draftDirty=false;saveDraft()}},1000);
window.addEventListener('pagehide',function(){if(draftDirty&&!draftOff)saveDraft()});
function hideDraftBar(){const b=$('#draftBar');if(b)b.classList.add('hidden')}
function updateDraftAffordance(){
 const b=$('#clearDraftBtn');if(!b)return;
 const stored=draftHasData(readDraft());
 const current=draftFields.some(function(id){
  if(id==='officeSelect')return false;
  const e=document.getElementById(id);
  return !!(e&&String(e.value||'').trim()!=='');
 });
 b.classList.toggle('hidden',!(stored||current));
}
function draftStamp(ms){try{return new Date(Number(ms)||Date.now()).toLocaleString('bn-BD',{dateStyle:'short',timeStyle:'short'})}catch(e){return new Date(Number(ms)||Date.now()).toLocaleString()}}
function showDraftBar(d){const b=$('#draftBar');if(!b)return;const t=$('#draftTime');if(t)t.textContent=draftStamp(d.at);b.classList.remove('hidden')}
function applyDraft(d){
 const f=(d&&d.fields)||{};
 if(f.personFirstBn){f.personLastBn=((f.personFirstBn+' '+(f.personLastBn||'')).trim());f.personFirstBn=''}
 if(f.personFirstEn){f.personLastEn=((f.personFirstEn+' '+(f.personLastEn||'')).trim());f.personFirstEn=''}
 draftFields.forEach(function(id){if(id==='voterArea'||id==='birthPlaceWardInPaurasavaOrUnion'||id==='officeSelect'||id==='manualVillageBn'||id==='manualVillageEn'||id==='manualPostBn'||id==='manualPostEn')return;const e=document.getElementById(id);if(e&&(id in f))e.value=f[id]});
 const os=$('#officeSelect');
 if(os&&f['officeSelect']){os.value=f['officeSelect'];if(os.value===String(f['officeSelect']))applyOffice()}
 ['manualVillageBn','manualVillageEn','manualPostBn','manualPostEn'].forEach(function(id){const e=document.getElementById(id);if(e&&(id in f))e.value=f[id]});
 /* Custom village is part of the draft now; an old draft without
    the keys must not inherit whatever is typed in the form. */
 ['birthPlaceVilAreaTownBn','birthPlaceVilAreaTownEn'].forEach(function(id){const e=document.getElementById(id);if(e)e.value=f[id]||''});
 syncManualAddress();
 const ws=$('#birthPlaceWardInPaurasavaOrUnion');const w=f['birthPlaceWardInPaurasavaOrUnion']||'';
 if(ws&&w){ws.value=w;if(ws.value===w)ws.dispatchEvent(new Event('change'));else fillVoterAreas()}else{fillVoterAreas()}
 const vs=$('#voterArea');const va=f['voterArea']||'';
 if(vs&&va){vs.value=va;if(vs.value===va)vs.dispatchEvent(new Event('change'))}
 /* Muse forced custom village (__other) may arrive before a ward
    is chosen — keep it visible instead of losing it. */
 if(isBaluaOffice()&&hasCustomVillage()&&(!vs||vs.value!=='__other'))showCustomVillage();
 toggleVerifyButtons();updateNames();updateReview();showDraftBar(d);
 /* Draft may carry a non-Balua village without ward (pre-fix relay):
    let the village widget match it and set ward -> village. */
 if(window.UserVillages)UserVillages.refresh();
 // A restored draft can carry a different phone/office than the one
 // OTP was verified for — revalidate before trusting the old state.
 if(verified){
  const phoneDigits=enDigits(val('phone')).replace(/\D/g,'');
  if(phoneDigits!==verifiedPhone)resetVerifiedForOfficeChange('খসড়ার মোবাইল নম্বর যাচাই করা নম্বরের সঙ্গে মেলেনি — আবার ওটিপি যাচাই করুন');
  else if(verifiedLocation&&Number(val('geoLocationId'))!==verifiedLocation)resetVerifiedForOfficeChange('খসড়ার কার্যালয় যাচাই করা কার্যালয়ের সঙ্গে মেলেনি — আবার ওটিপি যাচাই করুন');
 }
 updateDraftAffordance();
 if(val('dob')){clearTimeout(typeTimer);loadTypes()}
 toast('খসড়া পুনরুদ্ধার হয়েছে');
}
function clearDraft(ask,btn){
 const doClear=async function(){
  draftOff=true;draftDirty=false;dropDraft();hideDraftBar();updateDraftAffordance();
  if(window.BdDrafts)BdDrafts.clearCurrent();
  toast('ব্রাউজার খসড়া মুছে ফেলা হয়েছে');
  await new Promise(function(r){setTimeout(r,450)});
  location.href=location.pathname;
 };
 if(!ask){doClear();return}
 openActionConfirm({
  title:'ব্রাউজার খসড়া মুছবেন?',
  message:'শুধু এই ব্রাউজারে সংরক্ষিত খসড়ার লেখা মুছে ফর্ম নতুন হবে। সার্ভারের খসড়া মুছবে না — সেটি মুছতে খসড়া পেজে যান। আপলোড করা সংযুক্তি, ওটিপি যাচাই এবং সংরক্ষিত কার্যালয়/আবেদনকারীর তথ্য মুছবে না।',
  goLabel:'খসড়া মুছুন',goIcon:'delete',icon:'restart_alt',
  returnFocus:btn||document.activeElement
 },doClear);
}
$('#discardDraftBtn').addEventListener('click',function(){clearDraft(true,this)});
$('#clearDraftBtn').addEventListener('click',function(){clearDraft(true,this)});

buildWardOptions();
applyVillageMode();
syncGeoNames();
fillVoterAreas();
renderFiles();
updateTypeHint();
updateReview();
if(verified&&verifiedLocation&&Number(val('geoLocationId'))!==verifiedLocation)resetVerifiedForOfficeChange();
if(val('dob'))loadTypes();
const autoDraft=readDraft();
if(draftHasData(autoDraft))applyDraft(autoDraft);
updateDraftAffordance();
if(window.BdDrafts){
 BdDrafts.init({
  kind:'birth',buttonId:'bdDraftBtn',storageKey:'bdrisBirthServerDraft',
  csrf:<?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>,
  toast:function(m,e){toast(m,e)},
  chip:function(st){bdSaveChip(st)},
  collect:function(){
   const f={};draftFields.forEach(function(id){const e=document.getElementById(id);if(e&&!e.disabled)f[id]=e.value});
   const ot=document.getElementById('officeTitle');
   return {fields:f,office:ot?ot.textContent.trim():'',hasData:draftHasData({fields:f})};
  },
  apply:function(fields,d){applyDraft({fields:fields,at:(d.updated_ts||0)*1000});saveDraft()},
  onNew:function(){draftOff=true;draftDirty=false;dropDraft();location.href=location.pathname}
 });
 if(!new URLSearchParams(location.search).get('draft'))BdDrafts.syncOnLoad(autoDraft&&autoDraft.at?autoDraft.at:0);
}
/* "Muse থেকে খসড়ায়" (2026-12-12): link creates a new server
   draft; Muse posts data + person/father/mother files; data fills with
   the autofill rules (already applied server-side), parents
   auto-verify for 2013+, files wait as thumbnails for one confirm. */
if(window.ClaudeDraft){
 const CD_CSRF=<?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>;
 let cdDraftId=0,cdFiles=[],cdApplying=false,cdTypeChoice={};
 const cdBn=function(v){return String(v).replace(/\d/g,function(d){return '০১২৩৪৫৬৭৮৯'.charAt(Number(d))})};
 function cdAckKey(st){return 'claudeAck_'+cdDraftId+'_'+String(st.data_received_at||'')}
 function cdBanner(msg){
  const b=document.getElementById('claudeBanner'),t=document.getElementById('claudeBannerText');
  if(!b)return; if(t&&msg)t.textContent=msg; b.classList.remove('hidden');
 }
 function cdTypeOptions(){
  const sel=document.getElementById('attachmentType');
  return sel?Array.from(sel.options).filter(function(o){return o.value})
   .map(function(o){return{id:Number(o.value),name:o.textContent.trim()}}):[];
 }
 function cdRenderPending(){
  const card=document.getElementById('claudePending'),box=document.getElementById('claudeThumbs');
  const pending=cdFiles.filter(function(f){return f.status==='pending'});
  if(!card||!box)return;
  if(!pending.length){card.classList.add('hidden');box.innerHTML='';return}
  box.innerHTML='';
  pending.forEach(function(f){
   const wrap=document.createElement('div');wrap.className='claude-thumb';
   const img=document.createElement('img');
   img.src='drafts.php?action=claude_thumb&id='+encodeURIComponent(String(f.id));
   img.alt=f.label||'ছবি';img.loading='lazy';
   const big=document.createElement('a');
   big.href=img.src;big.target='_blank';big.rel='noopener';
   big.setAttribute('aria-label',(f.label||'ছবি')+' বড় করে দেখুন');
   big.appendChild(img);wrap.appendChild(big);
   const cap=document.createElement('div');cap.className='cap';
   cap.innerHTML='<span class="mi" aria-hidden="true">image</span>';
   const nm=document.createElement('span');nm.textContent=f.label||'ছবি';cap.appendChild(nm);
   const rej=document.createElement('button');rej.type='button';rej.className='rej';rej.textContent='বাদ দিন';
   rej.setAttribute('aria-label',(f.label||'ছবি')+' বাদ দিন');
   rej.addEventListener('click',async function(){
    if(rej.disabled)return;setBusy(rej,true);
    try{
     const j=await ClaudeDraft.reject(f.id);
     if(!j||!j.ok)throw new Error((j&&j.message)||'বাদ দেওয়া যায়নি');
     cdFiles=cdFiles.filter(function(x){return x.id!==f.id});delete cdTypeChoice[f.id];
     cdRenderPending();toast('ছবিটি বাদ দেওয়া হয়েছে');
    }catch(e){setBusy(rej,false);toast(e.message||'বাদ দেওয়া যায়নি',true)}
   });
   cap.appendChild(rej);wrap.appendChild(cap);
   /* Group B-2 + owner order 2026-12-13: the deterministic pick
      is the initial selection, but the owner can change the
      attachment type on the card before confirming. */
   const typeSel=ClaudeDraft.buildTypeSelect(cdTypeOptions(),f.slot,null,cdTypeChoice[f.id],f.label,function(id){cdTypeChoice[f.id]=id});
   if(typeSel)wrap.appendChild(typeSel);
   else{
    const typeLine=document.createElement('div');typeLine.className='claude-thumb-type';
    typeLine.textContent=dobValue('dob')?'ধরন: নিশ্চিত করার সময় আনা হবে':'ধরন: জন্ম তারিখ দিলে আসবে';
    wrap.appendChild(typeLine);
   }
   box.appendChild(wrap);
  });
  const ct=document.getElementById('claudeConfirmText');
  if(ct)ct.textContent='সব ছবি নিশ্চিত করুন ('+cdBn(pending.length)+'টি)';
  card.classList.remove('hidden');
 }
 async function cdApplyData(st){
  if(cdApplying||!cdDraftId)return;cdApplying=true;
  try{
   /* Shared token store + silent CSRF retry — the frozen
      page-load token died after two autosave/poll rotations. */
   const j=window.BdCsrf?await BdCsrf.post('get',{id:String(cdDraftId)}).catch(function(){return null}):null;
   if(j&&j.ok&&j.draft){
    const before={};draftFields.forEach(function(id){const e=document.getElementById(id);if(e)before[id]=e.value});
    applyDraft({fields:j.draft.fields||{},at:(j.draft.updated_ts||0)*1000});
    const filled=[];
    draftFields.forEach(function(id){
     const e=document.getElementById(id);
     if(e&&e.value&&e.value!==before[id]){e.classList.add('bd-af-filled');filled.push(id)}
    });
    setTimeout(function(){filled.forEach(function(id){const e=document.getElementById(id);if(e)e.classList.remove('bd-af-filled')})},6000);
    if(window.BdDrafts)BdDrafts.setCurrent(cdDraftId,j.draft.updated_ts||0);
    saveDraft();updateReview();scheduleDraft();
    const villageNote=String((j.draft.fields||{}).claudeVillageUnmatched||'').trim();
    if(villageNote)toast('গ্রাম তালিকায় মেলেনি ('+villageNote+') — গ্রাম নিজে নির্বাচন করুন',true);
   }
   cdBanner('Muse থেকে তথ্য এসেছে — মিলিয়ে দেখে ওটিপি দিয়ে জমা দিন');
   try{localStorage.setItem(cdAckKey(st),'1')}catch(e){}
   const verify=Array.isArray(st.verify)?st.verify:[];
   for(const type of verify){
    const btn=document.getElementById(type+'VerifyBtn');
    if(btn&&typeof verifyParent==='function'){
     const res=await verifyParent(btn,{quiet:true});
     toast(res&&res.ok?(type==='father'?'পিতার':'মাতার')+' তথ্য যাচাই হয়েছে'
       :((type==='father'?'পিতার':'মাতার')+' যাচাই হয়নি — '+(res&&res.message?res.message:'আবার চেষ্টা করুন')),!(res&&res.ok));
    }
   }
  }catch(e){/* data stays in the server draft; opening it retries */}
  cdApplying=false;
 }
 function cdHandleStatus(st,force){
  if(!st||!st.ok)return;
  cdFiles=Array.isArray(st.files)?st.files:[];
  cdRenderPending();
  if(st.data_received_at){
   let acked=false;
   try{acked=!!localStorage.getItem(cdAckKey(st))}catch(e){}
   if(force||!acked)cdApplyData(st);
   else cdBanner('Muse থেকে তথ্য এসেছে — মিলিয়ে দেখে ওটিপি দিয়ে জমা দিন');
  }else if(cdFiles.some(function(f){return f.status==='pending'})){
   cdBanner('Muse থেকে ছবি এসেছে — সংযুক্তি অংশে নিশ্চিত করুন');
  }
 }
 ClaudeDraft.init({
  csrf:CD_CSRF,buttonId:'claudeSendBtn',
  toast:function(m,e){toast(m,e)},
  onError:function(msg,retry){
   openActionConfirm({
    title:'লিংক তৈরি করা যায়নি',message:msg,
    goLabel:'আবার চেষ্টা করুন',goIcon:'refresh',icon:'error',
    returnFocus:document.getElementById('claudeSendBtn')
   },function(){retry()});
  },
  onCreated:function(id){cdDraftId=id;cdFiles=[];cdTypeChoice={};cdRenderPending();
   if(window.BdDrafts)BdDrafts.setCurrent(id,Math.floor(Date.now()/1000));},
  onReceived:function(st,first){cdDraftId=Number(st.draft_id)||cdDraftId;cdHandleStatus(st,first)},
  onCancelled:function(){toast('লিংক বাতিল করা হয়েছে')},
  onExpire:function(){if(window.BdDrafts)BdDrafts.refreshCount()}
 });
 const cdBannerX=document.getElementById('claudeBannerX');
 if(cdBannerX)cdBannerX.addEventListener('click',function(){
  document.getElementById('claudeBanner').classList.add('hidden');
 });
 /* UX-001: the link always creates a NEW draft and binds the form
    to it — warn first when the form already holds typed data, so
    work is never silently moved away from its draft. */
 const cdSendBtn=document.getElementById('claudeSendBtn');
 if(cdSendBtn)cdSendBtn.addEventListener('click',function(e){
  const f={};draftFields.forEach(function(id){const el=document.getElementById(id);if(el)f[id]=el.value});
  if(!draftHasData({fields:f}))return;
  e.stopPropagation();e.preventDefault();
  openActionConfirm({
   title:'নতুন খসড়া তৈরি হবে',
   message:'Muse-কে পাঠান চাপলে নতুন একটি খসড়া তৈরি হয়ে ফর্ম সেটির সঙ্গে যুক্ত হবে। এখন ফর্মে লেখা তথ্য আগের খসড়াতেই থাকবে, আর Muse-এর পাঠানো তথ্য এই ফর্মে বসবে। চালিয়ে যাবেন?',
   goLabel:'নতুন খসড়া তৈরি করুন',goIcon:'auto_awesome',icon:'auto_awesome',
   returnFocus:cdSendBtn
  },function(){ClaudeDraft.create()});
 },true);
 const cdConfirmBtn=document.getElementById('claudeConfirmBtn');
 if(cdConfirmBtn)cdConfirmBtn.addEventListener('click',async function(){
  if(cdConfirmBtn.disabled)return;
  if(!cdDraftId&&window.BdDrafts)cdDraftId=BdDrafts.currentId();
  const pending=cdFiles.filter(function(f){return f.status==='pending'});
  if(!pending.length){toast('নিশ্চিত করার মতো ছবি নেই',true);return}
  const cdPick=function(){
   const opts=cdTypeOptions();
   const forSlot=function(slot){
    const f=pending.filter(function(x){return x.slot===slot})[0];
    return ClaudeDraft.chosenType(opts,slot,null,f?cdTypeChoice[f.id]:0);
   };
   return{opts:opts,person:forSlot('person'),father:forSlot('father'),mother:forSlot('mother')};
  };
  const cdMissing=function(p){
   return (pending.some(function(f){return f.slot==='person'})&&!p.person)
    ||(pending.some(function(f){return f.slot==='father'})&&!p.father)
    ||(pending.some(function(f){return f.slot==='mother'})&&!p.mother);
  };
  let picked=cdPick();
  /* Owner bug 2026-12-13: dob was filled by the Muse draft, yet
     confirm said "আগে শিশুর জন্ম তারিখ দিন". The type list loads
     async after the fill (and a failed load leaves generic
     fallback types pickType cannot match), so a missing pick does
     NOT mean a missing dob. With a valid dob, reload the types
     once and pick again before complaining. */
  if(cdMissing(picked)&&dobValue('dob')){
   setBusy(cdConfirmBtn,true);
   try{await loadTypes()}catch(e){}
   setBusy(cdConfirmBtn,false);
   cdRenderPending();
   picked=cdPick();
  }
  const person=picked.person,father=picked.father,mother=picked.mother;
  if(cdMissing(picked)){
   if(!dobValue('dob')){
    fieldError('dob','আগে শিশুর জন্ম তারিখ দিন — সংযুক্তির ধরন সেখান থেকে আসে');
    showFormError('আগে শিশুর জন্ম তারিখ দিন, তারপর ছবি নিশ্চিত করুন');
   }else if(!picked.opts.length){
    fieldError('attachmentType','সংযুক্তির ধরন আনা যায়নি');
    showFormError('সংযুক্তির ধরন আনা যায়নি — একটু পরে আবার ছবি নিশ্চিত করুন');
   }else{
    fieldError('attachmentType','ছবির জন্য উপযুক্ত সংযুক্তির ধরন মেলেনি');
    showFormError('ছবির জন্য উপযুক্ত সংযুক্তির ধরন মেলেনি — সংযুক্তির ধরন তালিকা দেখে আবার চেষ্টা করুন');
   }
   return;
  }
  setBusy(cdConfirmBtn,true);uploadProg('forward');
  try{
   const j=await post('claude_confirm',{
    draft_id:cdDraftId,
    person_type:person?person.id:0,person_type_name:person?person.name:'',
    father_type:father?father.id:0,father_type_name:father?father.name:'',
    mother_type:mother?mother.id:0,mother_type_name:mother?mother.name:''
   });
   if(Array.isArray(j.items)){uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)})}
   renderFiles();updateTypeHint();updateReview();
   uploadProg('done');setTimeout(hideUploadProg,700);
   toast(j.message||'ছবি সংযুক্তি হিসেবে উঠেছে');
   const st=await ClaudeDraft.status(cdDraftId).catch(function(){return null});
   if(st)cdHandleStatus(st,false);
  }catch(e){
   hideUploadProg();
   showFormError(e.message||'ছবি ওঠেনি — ছবি অপেক্ষমাণ আছে, আবার চেষ্টা করুন');
   const st=await ClaudeDraft.status(cdDraftId).catch(function(){return null});
   if(st)cdHandleStatus(st,false);
  }finally{setBusy(cdConfirmBtn,false)}
 });
 /* Opened a Muse draft (or reloaded mid-flow): surface pending
    files / unacknowledged data once. */
 document.addEventListener('bd:types-loaded',function(){cdRenderPending()});
 setTimeout(function(){
  const id=window.BdDrafts?BdDrafts.currentId():0;
  if(id>0){cdDraftId=id;ClaudeDraft.status(id).then(function(st){cdHandleStatus(st,false)}).catch(function(){})}
 },600);
}
if(window.UserVillages){
 UserVillages.init({
  mountId:'userVillagesMount',selectId:'userVillageSelect',
  csrf:<?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>,
  toast:function(m,e){toast(m,e)},
  getOffice:function(){return Number(val('geoUnion'))||1356},
  getWardNo:function(){return selectedWardNo()},
  setWard:function(no){const s=$('#birthPlaceWardInPaurasavaOrUnion');if(!s)return;for(const o of s.options){if(Number(o.dataset.ward||0)===Number(no)){if(s.value!==o.value){s.value=o.value;s.dispatchEvent(new Event('change',{bubbles:true}))}break}}},
  fields:{villageBn:'manualVillageBn',villageEn:'manualVillageEn',postBn:'manualPostBn',postEn:'manualPostEn'},
  onFill:function(){syncManualAddress();updateReview();scheduleDraft()},
  watchIds:['officeSelect'],wardWatchId:'birthPlaceWardInPaurasavaOrUnion'
 });
}
</script>

<script>
(function(){
var relayAllBtn=document.getElementById('relayAllBtn');
var sModal=document.getElementById('relaySessionModal');
if(!relayAllBtn||!sModal)return;
var ICO_CHECK_SM='<span class="mi" aria-hidden="true">check</span>';
function wireCopy(btn,getText){
  if(!btn)return;
  var orig=btn.innerHTML,lock=false;
  btn.addEventListener('click',async function(){
    var text=getText();
    if(!text||lock||btn.disabled)return;
    lock=true;btn.disabled=true;btn.classList.add('btn-busy');btn.setAttribute('aria-busy','true');
    var ok=false;
    try{await navigator.clipboard.writeText(text);ok=true}
    catch(e){
      try{var ta=document.createElement('textarea');ta.value=text;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();ok=document.execCommand('copy');ta.remove()}catch(e2){}
    }
    if(ok){
      btn.innerHTML=ICO_CHECK_SM+'<span>কপি হয়েছে</span>';btn.classList.add('copied');
      setTimeout(function(){btn.innerHTML=orig;btn.classList.remove('copied');btn.classList.remove('btn-busy');btn.removeAttribute('aria-busy');btn.disabled=false;lock=false},2500);
    }else{
      lock=false;btn.classList.remove('btn-busy');btn.removeAttribute('aria-busy');btn.disabled=false;
      var st=document.getElementById('relaySessStatus');if(st)st.textContent='কপি করা যায়নি — লিংকটি চেপে ধরে সিলেক্ট করে কপি করুন';
      toast('কপি করা যায়নি — লিংকটি চেপে ধরে সিলেক্ট করে কপি করুন',true);
    }
  });
}
function relayBn(s){return String(s).replace(/\d/g,function(d){return '০১২৩৪৫৬৭৮৯'.charAt(Number(d))})}
function fmtLeft(ms){if(ms<0)ms=0;var s=Math.ceil(ms/1000);var m=Math.floor(s/60);var r=s%60;return relayBn(m)+':'+relayBn((r<10?'0':'')+r)}

/* ── Session relay: one QR for every empty slot ─────────────────── */
var sQr=document.getElementById('relaySessQr'),sStatus=document.getElementById('relaySessStatus'),
    sCount=document.getElementById('relaySessCount'),sSlots=document.getElementById('relaySessSlots'),
    sRetry=document.getElementById('relaySessRetry'),sClose=document.getElementById('relaySessClose'),
    sLinkRow=document.getElementById('relaySessLinkRow'),sLinkText=document.getElementById('relaySessLinkText'),
    sCopyBtn=document.getElementById('relaySessCopyBtn');
var sTimer=null,sCountTimer=null,sToken=null,sDeadline=0,sBusy=false,sUrl='',sCreating=false;
wireCopy(sCopyBtn,function(){return sUrl});
var ICO_CLOCK_SM='<span class="mi" aria-hidden="true">schedule</span>';
var ICO_UP_SM='<span class="mi" aria-hidden="true">upload</span>';
function sStopTimers(){if(sTimer){clearInterval(sTimer);sTimer=null}if(sCountTimer){clearInterval(sCountTimer);sCountTimer=null}}
var sLastFocus=null;
function sCloseModal(){
 sStopTimers();sModal.classList.add('hidden');document.body.style.overflow='';sToken=null;sUrl='';
 if(relayAllBtn){relayAllBtn.disabled=false;relayAllBtn.classList.remove('btn-busy');relayAllBtn.removeAttribute('aria-busy')}
 if(sLastFocus&&sLastFocus.focus&&document.contains(sLastFocus))sLastFocus.focus();
}
function sExpire(){
 sStopTimers();
 sStatus.textContent='QR কোডের মেয়াদ শেষ হয়েছে — নতুন QR কোড নিন';
 sStatus.classList.remove('relay-ok');sStatus.classList.add('relay-expired');
 var countWrap=sCount?sCount.closest('.relay-count'):null;
 if(sCount)sCount.textContent='০:০০';
 if(countWrap)countWrap.classList.add('relay-expired');
 if(sRetry){setBusy(sRetry,false);sRetry.disabled=false;sRetry.classList.remove('hidden');sRetry.focus()}
}
function sTickCount(){sCount.textContent=fmtLeft(sDeadline-Date.now());if(Date.now()>sDeadline)sExpire()}
function slotStateHtml(st){
  if(st==='consumed')return {cls:'is-done',html:ICO_CHECK_SM+'<span>যুক্ত হয়েছে</span>'};
  if(st==='received')return {cls:'is-received',html:ICO_UP_SM+'<span>এসেছে</span>'};
  if(st==='expired')return {cls:'',html:'<span>মেয়াদ শেষ</span>'};
  return {cls:'',html:ICO_CLOCK_SM+'<span>অপেক্ষমাণ</span>'};
}
function renderSessSlots(slots){
  sSlots.innerHTML='';
  (slots||[]).forEach(function(s){
    var row=document.createElement('div');row.className='relay-slot';row.setAttribute('data-type',String(s.type));
    var nm=document.createElement('span');nm.className='nm';nm.textContent=s.name||('সংযুক্তি #'+s.type);
    var st=document.createElement('span');st.className='st';
    row.appendChild(nm);row.appendChild(st);sSlots.appendChild(row);
    updateSessSlot(s);
  });
}
function updateSessSlot(s){
  var row=sSlots.querySelector('[data-type="'+s.type+'"]');
  if(!row)return;
  var info=slotStateHtml(s.status);
  row.classList.remove('is-done','is-received');
  if(info.cls)row.classList.add(info.cls);
  var st=row.querySelector('.st');
  st.innerHTML=info.html;
}
async function sPoll(){
  if(!sToken||sBusy)return;sBusy=true;
  try{
    var j=await post('relay_poll_session',{token:sToken});
    if(!sToken)return;
    if(j.items){uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});renderFiles();updateTypeHint();updateReview()}
    (j.slots||[]).forEach(updateSessSlot);
    if(j.relay==='complete'){
      sStopTimers();
      sStatus.textContent=relayBn(j.done||0)+'/'+relayBn(j.total||0)+'টি এসেছে';
      sStatus.classList.remove('relay-expired');sStatus.classList.add('relay-ok');
      toast('ফোন থেকে সব ছবি এসেছে');
      setTimeout(sCloseModal,1200);
    }else if(j.relay==='expired'){
      sExpire();
    }else{
      var slotMsg=(j.slots||[]).filter(function(x){return x.message})[0];
      if(slotMsg){
        sStatus.textContent=slotMsg.message+' — আবার চেষ্টা চলছে';
        sStatus.classList.add('relay-expired');
      }else{
        sStatus.textContent=relayBn(j.done||0)+'/'+relayBn(j.total||0)+'টি এসেছে';
        sStatus.classList.remove('relay-expired');
      }
    }
  }catch(e){
    /* Transient poll errors retry on the next tick; say so in the
       modal instead of leaving a stale status. */
    if(sToken&&!sModal.classList.contains('hidden'))sStatus.textContent='সংযোগে সমস্যা হচ্ছে — আবার চেষ্টা চলছে';
  }
  sBusy=false;
}
async function startSessRelay(fromRetry){
  if(sCreating)return;
  var missing=(typeof missingTypes==='function')?missingTypes():[];
  if(!missing.length){
    var typeSel=document.getElementById('attachmentType');
    var hasTypes=!!(typeSel&&Array.prototype.some.call(typeSel.options,function(o){return o.value}));
    if(!hasTypes){var dobOk=(typeof dobValue==='function')&&dobValue('dob');fieldError(dobOk?'attachmentType':'dob',dobOk?'সংযুক্তির ধরন আন হচ্ছে — একটু পরে চেষ্টা করুন':'আগে জন্ম তারিখ দিন');return}
    fieldError('attachmentType','সব সংযুক্তি ইতিমধ্যে যোগ হয়েছে');return;
  }
  // The outer button stays disabled while the modal is open; only
  // the in-modal retry may start a fresh session from that state.
  if(relayAllBtn.disabled&&!fromRetry)return;
  sCreating=true;
  sStopTimers();sToken=null;sUrl='';
  relayAllBtn.disabled=true;relayAllBtn.classList.add('btn-busy');relayAllBtn.setAttribute('aria-busy','true');
  if(!fromRetry)sLastFocus=document.activeElement;
  sModal.classList.remove('hidden');document.body.style.overflow='hidden';
  if(fromRetry&&sRetry)setBusy(sRetry,true);
  else if(sClose)sClose.focus();
  sQr.innerHTML='';sSlots.innerHTML='';
  sStatus.classList.remove('relay-ok','relay-expired');sStatus.textContent='তৈরি হচ্ছে…';
  var countWrap=sCount?sCount.closest('.relay-count'):null;
  if(countWrap)countWrap.classList.remove('relay-expired');
  if(!fromRetry)sRetry.classList.add('hidden');
  sCount.textContent='১০:০০';
  if(sLinkRow)sLinkRow.classList.add('hidden');
  try{
    var r=await fetch('relay.php?action=create_session',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({slots:missing.map(function(t){return {type:t.id,typeName:t.name}})})});
    var j=null;try{j=await r.json()}catch(e){}
    if(sModal.classList.contains('hidden'))return;
    if(!j&&(r.redirected||/login/i.test(String(r.url||''))))throw new Error('সেশন শেষ হয়ে গেছে — আবার লগইন করুন');
    if(!r.ok||!j||!j.ok)throw new Error((j&&j.message)||'QR কোড তৈরি করা যায়নি');
    sToken=j.token;
    sUrl=j.url||'';
    if(sLinkRow&&sUrl){sLinkText.textContent=sUrl;sLinkRow.classList.remove('hidden')}
    sQr.innerHTML=j.qr_svg||'';
    renderSessSlots(j.slots||missing.map(function(t){return {type:t.id,name:t.name,status:'pending'}}));
    sDeadline=Date.now()+((Number(j.ttl)||600)*1000);
    sStatus.textContent='০/'+relayBn((j.slots||[]).length||missing.length)+'টি এসেছে';
    if(sRetry){setBusy(sRetry,false);sRetry.classList.add('hidden')}
    sCountTimer=setInterval(sTickCount,500);sTickCount();
    sTimer=setInterval(sPoll,2000);sPoll();
  }catch(e){
    if(sModal.classList.contains('hidden'))return;
    sStatus.textContent=e.message;
    sStatus.classList.add('relay-expired');
    if(sRetry){setBusy(sRetry,false);sRetry.disabled=false;sRetry.classList.remove('hidden');sRetry.focus()}
  }finally{
    sCreating=false;
  }
}
relayAllBtn.addEventListener('click',function(){startSessRelay(false)});
sRetry.addEventListener('click',function(){if(sRetry.disabled||sCreating)return;startSessRelay(true)});
sClose.addEventListener('click',sCloseModal);
var sX=document.getElementById('relaySessX');
if(sX)sX.addEventListener('click',sCloseModal);
sModal.addEventListener('click',function(e){if(e.target===sModal)sCloseModal()});
document.addEventListener('keydown',function(e){
  if(sModal.classList.contains('hidden'))return;
  if(e.key==='Escape')sCloseModal();
  else if(e.key==='Tab'&&typeof trapTab==='function')trapTab(sModal,e);
});
})();
</script>
<script>
/* Gender text-option pills: display-only front for the hidden
   #gender select, which stays the single source of truth for the
   draft, review and submit code. */
(function () {
    var sel = document.getElementById('gender');
    if (!sel) return;
    var opts = Array.prototype.slice.call(document.querySelectorAll('.bd-gender-opt'));
    function sync() {
        opts.forEach(function (b) {
            var on = b.getAttribute('data-gender') === sel.value;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
    }
    opts.forEach(function (b) {
        b.addEventListener('click', function () {
            sel.value = b.getAttribute('data-gender');
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            sel.dispatchEvent(new Event('input', { bubbles: true }));
            sync();
        });
    });
    sel.addEventListener('change', sync);
    if (typeof window.updateReview === 'function') {
        var origReview = window.updateReview;
        window.updateReview = function () { origReview(); sync(); };
    }
    sync();
})();
</script>
<?php ff_page_close(); ?>
