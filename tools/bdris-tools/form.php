<?php
require __DIR__ . '/guard.php';

defined('FF_UP') || define('FF_UP', 'https://bdris.gov.bd');
defined('FF_TTL') || define('FF_TTL', 1500);
defined('FF_SUBMIT_FRESH') || define('FF_SUBMIT_FRESH', 600);
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);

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
    if (!preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})$~', $v, $m)) {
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

function ff_action_types(string $sid, array $state): array
{
    $in = ff_input();
    $dob = ff_date(ff_val($in, 'dob'));
    if ($dob === '') {
        return ['ok' => false, 'message' => 'জন্ম তারিখ সঠিকভাবে দিন'];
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
    return ['ok' => true, 'items' => $items, 'required' => $ids];
}

function ff_action_parent_info(string $sid, array $state): array
{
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
    return [
        'ok' => true,
        'message' => $label . ' তথ্য যাচাই হয়েছে',
        'nameBn' => $nameBn,
        'nameEn' => $nameEnOut,
    ];
}

function ff_remote_upload(string $sid, array $state, int $type, string $path, string $mime, string $name): array
{
    $state = ff_ensure($sid, $state);
    $post = [
        '_csrf' => $state['token'],
        'attachmentType' => (string)$type,
        'attachmentSubType' => '-1',
        'files' => new CURLFile($path, $mime, $name),
    ];
    $r = ff_http($sid, FF_UP . '/admin/doc/upload', $post, [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'X-Requested-With: XMLHttpRequest',
        $state['header'] . ': ' . $state['token'],
        'Referer: ' . FF_UP . '/br/application',
    ]);
    $j = json_decode((string)$r['body'], true);
    $item = is_array($j) && isset($j['files'][0]) && is_array($j['files'][0]) ? $j['files'][0] : null;
    if (!$item || empty($item['id'])) {
        $msg = ff_extract_errors((string)$r['body']);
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
    // Fake BDRIS outage at OTP-send time, controlled by the
    // "Fake Server Down" toggle in Admin → BDRIS Tools: while on, no
    // real OTP request reaches BDRIS for non-admin users.
    if (bdris_fake_down_blocks_user()) {
        return ['ok' => false, 'error' => 'server_down', 'message' => 'BDRIS সার্ভার সাময়িকভাবে ডাউন আছে। OTP পাঠানো যাচ্ছে না — অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।'];
    }
    $in = ff_input();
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
        $addError('personLastBn', 'শিশুর নাম (বাংলা ও ইংরেজি) দিন — এক শব্দের নাম হলে শুধু শেষ অংশে লিখুন');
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
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0c4a35">
<title>' . ff_h($title) . '</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=4">
<style>/* The shared redesign sheet is dashboard-first: keep the base
font size and bottom padding of this page exactly as they were. */
body{font-size:16px}
@media(max-width:860px){body{padding-bottom:0}}
</style>
';
    echo <<<'HTML'
<style>
:root{--ink:#132a20;--ink-soft:#344940;--muted:#63766c;--line:#e2eae5;--line-strong:#cfded5;--paper:#f3f7f4;--card:#fff;--brand:#0f5e43;--brand-deep:#0a4230;--brand-soft:#ecf4ef;--gold:#c19a4b;--gold-deep:#9c7729;--gold-soft:#fbf6e9;--danger:#b42318;--ok:#0d7a4c;--ok-soft:#edf9f2;--radius:15px;--radius-sm:10px;--shadow-1:0 1px 2px rgba(16,42,34,.04),0 2px 8px -2px rgba(16,42,34,.05);--shadow-2:0 1px 2px rgba(16,42,34,.04),0 18px 40px -24px rgba(16,42,34,.18);--shadow-3:0 2px 4px rgba(16,42,34,.04),0 30px 70px -30px rgba(16,42,34,.28);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}
body{margin:0;padding:0;font-family:var(--font-bn);color:var(--ink);line-height:1.55;background-color:var(--paper);background-image:radial-gradient(900px 340px at 50% -160px,rgba(15,94,67,.10),transparent 65%),radial-gradient(620px 320px at 100% 0,rgba(193,154,75,.07),transparent 62%),linear-gradient(180deg,#f8faf8 0,#f3f7f4 480px,#f3f7f4 100%);-webkit-font-smoothing:antialiased}
::selection{background:rgba(15,94,67,.16)}
a{color:var(--brand);text-decoration:none}
.wrap{width:min(1180px,calc(100% - 32px));margin:0 auto}
.top{position:relative;overflow:hidden;background:linear-gradient(115deg,#082d21 0%,#0c4a35 45%,#116b4c 100%);color:#fff;border-bottom:3px solid var(--gold)}
.top::before{content:"";position:absolute;inset:0;background:repeating-linear-gradient(65deg,rgba(255,255,255,.045) 0 1px,transparent 1px 15px),repeating-linear-gradient(-65deg,rgba(255,255,255,.035) 0 1px,transparent 1px 15px);pointer-events:none}
.top::after{content:"";position:absolute;right:-130px;top:-180px;width:440px;height:440px;border-radius:50%;background:radial-gradient(circle,rgba(193,154,75,.22),transparent 62%);pointer-events:none}
.top .wrap{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 0}
.brand{display:flex;align-items:center;gap:14px;min-width:0}
.seal{width:48px;height:48px;flex:0 0 auto;border-radius:50%;display:grid;place-items:center;color:#0b3a2a;background:radial-gradient(circle at 30% 25%,#e8ce8b,#c19a4b 58%,#a37a2c);box-shadow:inset 0 0 0 1px rgba(255,255,255,.45),inset 0 0 0 4px rgba(255,255,255,.18),0 10px 22px -10px rgba(0,0,0,.55)}
.seal svg{width:26px;height:26px;display:block}
.brand-text strong{display:block;font-size:19px;font-weight:700;letter-spacing:.2px;line-height:1.25}
.brand-text small{display:block;margin-top:2px;font-family:var(--font-en);font-size:10.5px;font-weight:500;letter-spacing:1.6px;text-transform:uppercase;color:rgba(255,255,255,.62)}
.pill{display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18);padding:7px 13px;border-radius:999px;font-size:12px;font-weight:500;white-space:nowrap;backdrop-filter:blur(6px)}
.pill svg{width:14px;height:14px;opacity:.85}
main{padding:22px 0 44px}
.parent-pair{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px;align-items:stretch}
.parent-pair .card{margin:0}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow-2);margin-bottom:18px;overflow:hidden}
.card-head{display:flex;gap:12px;align-items:center;padding:16px 20px;border-bottom:1px solid var(--line);background:linear-gradient(180deg,#fdfefd,#f7faf8)}
.num{width:34px;height:34px;border-radius:10px;background:linear-gradient(150deg,#12724f,#0b4a35);color:#fff;display:grid;place-items:center;font-family:var(--font-bn);font-weight:700;font-size:13.5px;flex:0 0 auto;box-shadow:0 8px 16px -10px rgba(10,66,48,.7),inset 0 1px 0 rgba(255,255,255,.18)}
.card-head h2{font-size:15px;font-weight:700;margin:0;line-height:1.35;color:var(--ink)}
.card-head small{display:block;color:var(--muted);font-size:11.5px;font-weight:400;margin-top:2px}
.card-body{padding:20px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.span2{grid-column:1/-1}
.grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.field{display:block;min-width:0}
.field>span{display:flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;color:#31453b;margin-bottom:7px;line-height:1.4}
.field>span b{color:var(--danger);font-weight:700;font-size:13px;line-height:1}
input,select,textarea{width:100%;border:1px solid #d8e3dc;background:#fcfdfc;border-radius:var(--radius-sm);padding:11px 13px;font:inherit;font-size:14px;color:var(--ink);outline:none;transition:border-color .16s,box-shadow .16s,background .16s;box-shadow:inset 0 1px 1px rgba(16,42,34,.02)}
input::placeholder,textarea::placeholder{color:#a2b0a8}
input:hover,select:hover,textarea:hover{border-color:#c2d2c8}
input:focus,select:focus,textarea:focus{border-color:var(--brand);background:#fff;box-shadow:0 0 0 4px rgba(15,94,67,.10)}
input[readonly]{background:#f3f7f4;color:#5b6e64;border-color:var(--line);box-shadow:none}
input:disabled,select:disabled,textarea:disabled{background:#f3f7f4;color:#5b6e64;border-color:var(--line);cursor:not-allowed;opacity:1}
select:disabled{background-image:none;padding-right:13px}
textarea:disabled{resize:none}
input[type=checkbox]{width:18px;height:18px;padding:0;border:0;background:transparent;box-shadow:none;accent-color:var(--brand);cursor:pointer}
input[type=file]{padding:10px;background:#fff}
select{appearance:none;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2363766c' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-size:15px;padding-right:38px;cursor:pointer}
textarea{min-height:84px;resize:vertical}
.input-group{display:flex;gap:8px;align-items:stretch}
.input-group input{flex:1;min-width:0}
.input-group .btn{flex:0 0 auto}
.verify-btn{padding:0 16px;font-size:12.5px}
.verify-btn.is-done{background:var(--ok-soft);border-color:#bfe6d2;color:var(--ok)}
.hint{display:block;font-size:11.5px;line-height:1.45;color:var(--muted);margin-top:5px}
.field-err{display:block;font-size:11.5px;line-height:1.45;color:var(--danger);font-weight:600;margin-top:5px}
.is-invalid,.is-invalid:hover{border-color:#e0a39c}
.is-invalid:focus{border-color:#c9564b;box-shadow:0 0 0 4px rgba(180,35,24,.12)}
.row{margin-bottom:16px}
.row:last-child{margin-bottom:0}
.office{position:relative;display:flex;gap:14px;align-items:center;border:1px solid #e8dec4;background:linear-gradient(120deg,#fdfaf2,#faf5e9);border-radius:12px;padding:14px 16px;margin-bottom:0;overflow:hidden}
.office .ic{width:44px;height:44px;border-radius:12px;background:#fff;border:1px solid #ecdfc0;color:var(--gold-deep);display:grid;place-items:center;flex:0 0 auto;box-shadow:0 6px 14px -10px rgba(156,119,41,.55)}
.office .ic svg{width:22px;height:22px}
.office strong{display:block;font-size:14px;color:#40350f}
.office small{display:block;color:#7b6a3e;font-size:11.5px;margin-top:2px}
.status{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 14px;border-radius:10px;background:#f6f9f7;border:1px solid var(--line);font-size:12.5px;color:var(--muted);margin-top:12px}
.status b{font-weight:700;color:var(--ink)}
.status.ok{background:var(--ok-soft);border-color:#bfe6d2;color:var(--ok)}
.status.ok b{color:var(--ok)}
.btn{appearance:none;border:1px solid transparent;border-radius:var(--radius-sm);padding:11px 18px;font:inherit;font-weight:600;font-size:13.5px;line-height:1.2;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;white-space:nowrap;transition:background .18s,border-color .18s,box-shadow .18s,transform .06s}
.btn:focus-visible{outline:3px solid rgba(15,94,67,.25);outline-offset:2px}
.btn:active{transform:translateY(1px)}
.btn[disabled]{opacity:.55;cursor:not-allowed;box-shadow:none;transform:none}
.btn-main{background:linear-gradient(180deg,#127a55,#0c563e);color:#fff;border-color:#0a4a35;box-shadow:0 1px 2px rgba(10,66,48,.28),0 10px 20px -12px rgba(10,66,48,.6),inset 0 1px 0 rgba(255,255,255,.14)}
.btn-main:hover{background:linear-gradient(180deg,#168761,#0e5f45)}
.btn-ghost{background:#fff;border-color:#cbd9d1;color:var(--brand-deep);box-shadow:var(--shadow-1)}
.btn-ghost:hover{background:#f5faf7;border-color:#b7cbc0}
.btn-danger{background:#fff;border-color:#f0cfcb;color:var(--danger)}
.btn-danger:hover{background:#fdf4f3}
.btn-sm{padding:7px 11px;font-size:12px;border-radius:8px}
.actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:14px}
.apps-bar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid var(--line);border-radius:13px;padding:14px 18px;margin:0 0 18px;box-shadow:var(--shadow-1)}
.apps-bar strong{display:block;font-size:14px;color:var(--ink)}
.apps-bar small{display:block;font-size:12px;color:var(--muted);margin-top:2px}
.uploader{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:end}
.upload-prog{display:flex;align-items:center;gap:10px;margin-top:12px;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:#f8faf9;font-size:12px;color:var(--muted)}
.upload-prog .bar{flex:1;height:7px;border-radius:999px;background:#e5efe9;overflow:hidden}
.upload-prog .bar i{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,var(--brand),#1a8a61);transition:width .18s ease}
.upload-prog span{min-width:118px;text-align:right;font-variant-numeric:tabular-nums}
.upload-prog.indeterminate .bar i{width:34%!important;animation:uploadSlide 1.1s ease-in-out infinite}
@keyframes uploadSlide{0%{margin-left:-34%}100%{margin-left:100%}}
@media(max-width:640px){.upload-prog span{min-width:92px}}
.type-select{min-width:0}
.files{margin-top:14px;border-top:1px solid var(--line)}
.file{display:flex;gap:12px;align-items:center;padding:11px 2px;border-bottom:1px solid var(--line);font-size:12.5px}
.file:last-child{border-bottom:0}
.file .t{flex:1;min-width:0}
.file .t strong{display:block;font-size:12.5px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.file .t small{color:var(--muted);font-size:11.5px}
.file .id{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:10.5px;color:var(--brand-deep);background:var(--brand-soft);border:1px solid #d9e9e0;padding:3px 7px;border-radius:6px}
.file .thumb{width:46px;height:46px;flex:0 0 auto;border-radius:8px;border:1px solid var(--line);background:#f3f7f4;overflow:hidden;display:grid;place-items:center;color:var(--muted);font-family:var(--font-en);font-size:9.5px;font-weight:700;letter-spacing:.4px;text-decoration:none}
.file .thumb img{width:100%;height:100%;object-fit:cover;display:block}
.notice{position:relative;font-size:12.5px;line-height:1.6;padding:11px 14px 11px 17px;border-radius:10px;border:1px solid #eee2c6;background:linear-gradient(120deg,#fdfbf4,#faf6ea);color:#6a5624;margin-top:12px}
.notice::before{content:"";position:absolute;left:0;top:10px;bottom:10px;width:3px;border-radius:0 3px 3px 0;background:var(--gold)}
.notice strong{color:#4d3d14}
.name-preview{margin-top:14px;padding-top:12px;border-top:1px dashed var(--line);font-size:12px;line-height:1.6;color:var(--muted)}
.name-preview strong{color:var(--ink-soft);font-weight:600}
.name-preview span{display:block;font-size:11.5px;margin-top:2px}
.declaration{display:flex;gap:11px;align-items:flex-start;font-size:13px;line-height:1.55;background:#f8faf9;border:1px solid var(--line);border-radius:11px;padding:13px 15px;cursor:pointer}
.declaration input{width:18px;height:18px;margin-top:2px;flex:0 0 auto;accent-color:var(--brand)}
.alert{display:flex;gap:10px;align-items:flex-start;font-size:13px;line-height:1.55;padding:13px 16px;border-radius:11px;margin-bottom:16px}
.alert.err{background:#fdf1ef;border:1px solid #f1c7c2;color:#8a1f15}
.alert.ok{background:var(--ok-soft);border:1px solid #bfe6d2;color:#0a5c3f}
.hidden{display:none!important}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(14px);background:#0c3326;color:#fff;padding:12px 18px;border:1px solid rgba(255,255,255,.12);border-radius:12px;font-size:13px;line-height:1.45;box-shadow:0 18px 40px -16px rgba(0,0,0,.5);opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;z-index:50;max-width:min(92vw,560px);text-align:center}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast.bad{background:#7a1f17;border-color:#8f2c22}
.result{max-width:760px;margin:36px auto;background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:var(--shadow-3)}
.result.wide{max-width:960px}
.result-top{position:relative;padding:34px 30px 24px;text-align:center;background:radial-gradient(420px 200px at 50% -80px,rgba(15,94,67,.10),transparent 70%),linear-gradient(180deg,#fbfdfc,#fff)}
.result-top::after{content:"";position:absolute;left:30px;right:30px;bottom:0;height:1px;background:linear-gradient(90deg,transparent,var(--line),transparent)}
.result-mark{width:64px;height:64px;border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;font-size:28px;font-weight:800}
.result.ok .result-mark{background:linear-gradient(160deg,#e6f7ee,#d2f0e1);color:var(--ok);box-shadow:0 0 0 6px rgba(13,122,76,.06),0 12px 24px -14px rgba(13,122,76,.45)}
.result.bad .result-mark{background:#fdeceb;color:var(--danger);box-shadow:0 0 0 6px rgba(180,35,24,.05)}
.result h1{font-size:22px;font-weight:700;letter-spacing:.1px;margin:0 0 6px}
.result p{margin:0;color:var(--muted);font-size:13px}
.result-body{padding:0 30px 28px}
.app-hero{position:relative;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;overflow:hidden;background:linear-gradient(120deg,#0a4230,#0f5e43 60%,#13724f);color:#fff;border:1px solid rgba(255,255,255,.08);border-radius:13px;padding:18px 20px;margin:18px 0;box-shadow:0 18px 32px -22px rgba(10,66,48,.85)}
.app-hero::after{content:"";position:absolute;right:-60px;top:-90px;width:240px;height:240px;border-radius:50%;background:radial-gradient(circle,rgba(193,154,75,.30),transparent 62%)}
.app-hero span{position:relative;z-index:1;font-family:var(--font-en);font-size:11px;font-weight:600;letter-spacing:1.4px;text-transform:uppercase;opacity:.75}
.app-hero strong{position:relative;z-index:1;font-family:var(--font-en);font-size:26px;font-weight:700;letter-spacing:1.4px}
.info-sec{border:1px solid var(--line);border-radius:12px;margin:14px 0;overflow:hidden;background:#fff;box-shadow:var(--shadow-1)}
.info-sec h3{margin:0;padding:11px 16px;background:linear-gradient(180deg,#fbfdfc,#f6f9f7);border-bottom:1px solid var(--line);font-size:13px;font-weight:700;color:var(--ink-soft);letter-spacing:.1px}
.info-sec .kv{margin:0;border:0;border-radius:0;background:#fff;grid-template-columns:190px 1fr;padding:14px 16px}
.kv{display:grid;grid-template-columns:160px 1fr;gap:9px 16px;font-size:13px;background:#f8faf9;border:1px solid var(--line);border-radius:11px;padding:15px;margin:16px 0}
.kv span{color:var(--muted)}
.kv strong{font-weight:600;color:var(--ink);overflow-wrap:anywhere}
.appno{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:18px;letter-spacing:.5px;color:var(--brand-deep)}
.debug{margin-top:14px;font-size:11px;color:var(--muted)}
.debug summary{cursor:pointer}
.debug pre{white-space:pre-wrap;background:#f7faf8;border:1px solid var(--line);border-radius:8px;padding:10px;max-height:220px;overflow:auto;font-size:11px}
footer{position:relative;margin-top:10px;padding:22px 0 30px;color:var(--muted);font-size:11.5px;text-align:center}
footer::before{content:"";position:absolute;top:0;left:50%;transform:translateX(-50%);width:min(1180px,calc(100% - 32px));height:1px;background:linear-gradient(90deg,transparent,var(--line),transparent)}
@media(max-width:960px){.parent-pair{grid-template-columns:1fr}.grid3{grid-template-columns:1fr 1fr}}
@media(max-width:640px){.grid2,.grid3{grid-template-columns:1fr}.uploader{grid-template-columns:1fr}.brand-text strong{font-size:17px}.pill{display:none}.card-head{padding:14px 15px}.card-body{padding:15px}.kv{grid-template-columns:1fr}.top .wrap{padding:13px 0}.result{margin:18px auto}.result-body{padding:0 18px 22px}.result-top{padding:26px 18px 20px}.app-hero strong{font-size:22px}.info-sec .kv{grid-template-columns:1fr}input,select,textarea{font-size:16px}}
@media print{:root{--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}.top,footer,.actions,.notice,.result-top .result-mark{display:none!important}body{background:#fff;background-image:none}.wrap{width:100%}.result{box-shadow:none;border:0;margin:0;max-width:none;border-radius:0}.info-sec{break-inside:avoid;box-shadow:none}.result-top{padding:0 0 8px;background:#fff}.app-hero{background:#fff;color:#000;border:1px solid #bbb;box-shadow:none}.app-hero strong{color:#000}.app-hero span{opacity:1;color:#444}}
@media(prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
</style>
<style>
:root{--blue:#0b57d0;--blue-dark:#093b9c;--blue-deep:#061c54;--blue-soft:#eef4ff;--ink:#12233f;--ink-soft:#1e3554;--muted:#66758c;--line:#dfe7f2;--line-strong:#cfdcf0;--paper:#f4f7fc;--card:#fff;--brand:#0b57d0;--brand-deep:#093b9c;--brand-soft:#eef4ff;--gold:#0b57d0;--gold-deep:#093b9c;--gold-soft:#eef4ff;--danger:#b42318;--ok:#12a065;--ok-soft:#eaf8f1;--radius:16px;--radius-sm:10px;--shadow-1:0 1px 2px rgba(16,48,110,.04),0 2px 8px -2px rgba(16,48,110,.05);--shadow-2:0 1px 2px rgba(16,48,110,.04),0 18px 40px -24px rgba(16,48,110,.18);--shadow-3:0 2px 4px rgba(16,48,110,.04),0 30px 70px -30px rgba(16,48,110,.24);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif;--font-en:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif}
body{background:var(--paper);background-image:radial-gradient(900px 320px at 50% -180px,rgba(11,87,208,.08),transparent 68%),linear-gradient(180deg,#f8fbff 0,#f4f7fc 420px,#f4f7fc 100%);color:var(--ink);-webkit-font-smoothing:antialiased}
::selection{background:rgba(11,87,208,.14)}
a{color:var(--blue)}
.wrap{width:min(1120px,calc(100% - 32px))}
.ico{width:15px;height:15px;flex:0 0 auto;display:inline-block;vertical-align:-2px}
.site-head{background:#fff;border-bottom:1px solid #e8eef8;position:relative;z-index:5}
.head-inner{display:flex;align-items:center;gap:24px;min-height:76px}
.brand{display:flex;align-items:center;gap:11px;text-decoration:none;flex:0 0 auto;color:var(--ink);min-width:0}
.brand img{height:40px;width:auto;display:block}
.brand-copy{display:flex;flex-direction:column;gap:1px;min-width:0}
.brand-copy strong{font-size:14px;line-height:1.3;color:#142747;font-weight:700;white-space:nowrap}
.brand-copy small{font-size:10px;color:#6c7c94;letter-spacing:.2px;padding-left:1px;white-space:nowrap}
.main-nav{display:flex;align-items:center;gap:18px;margin-left:auto;font-size:12.5px;font-weight:600}
.main-nav a{color:#25324a;text-decoration:none;display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.main-nav a:hover{color:var(--blue)}
.login-pill{display:inline-flex;align-items:center;justify-content:center;gap:7px;background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;padding:9px 17px;border-radius:999px;font-size:12.5px;font-weight:600;text-decoration:none;white-space:nowrap;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.login-pill:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.login-pill .ico{width:14px;height:14px}
.hero-banner{background:linear-gradient(112deg,#083ea9 0%,#0b57d0 55%,#1d7ae6 100%);color:#fff;padding:40px 0 62px;position:relative;overflow:hidden}
.hero-banner:before{content:"";position:absolute;inset:0;background:radial-gradient(420px 220px at 80% -20%,rgba(255,255,255,.22),transparent 70%),radial-gradient(300px 200px at 12% 120%,rgba(0,20,80,.28),transparent 70%)}
.hero-inner{display:flex;align-items:center;justify-content:space-between;gap:28px;position:relative;z-index:1}
.hero-copy h1{font-size:30px;line-height:1.35;margin:0 0 7px;font-weight:700;letter-spacing:-.2px}
.hero-copy p{margin:0;color:#d9e8ff;font-size:14px;max-width:640px}
.hero-art{width:300px;max-width:36%;height:auto;flex:0 0 auto;opacity:.96}
main{padding:0 0 44px}
.apps-bar{position:relative;z-index:4;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:#fff;border:1px solid #e2eaf7;border-radius:14px;padding:13px 16px;margin:-34px 0 18px;box-shadow:0 18px 40px -30px rgba(18,47,100,.45)}
.apps-bar strong{display:block;font-size:13.5px;color:#142747}
.apps-bar small{display:block;font-size:11.5px;color:var(--muted);margin-top:2px}
.apps-bar .actions{margin-top:0}
.parent-pair{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:0;align-items:stretch}
.parent-pair .card{margin:0}
.card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 8px 26px -24px rgba(17,45,96,.45);margin:0 0 16px;overflow:hidden}
.card-head{display:flex;gap:12px;align-items:center;padding:18px 20px 0;border-bottom:0;background:#fff}
.num{width:29px;height:29px;border-radius:50%;background:linear-gradient(160deg,#1a73e8,#0b57d0);color:#fff;display:grid;place-items:center;font-family:var(--font-en);font-weight:700;font-size:12.5px;flex:0 0 auto;box-shadow:0 6px 12px -8px rgba(11,87,208,.9)}
.card-head h2{font-size:15.5px;font-weight:700;margin:0;line-height:1.35;color:var(--ink)}
.card-head small{display:block;color:var(--muted);font-size:11.5px;font-weight:400;margin-top:2px;line-height:1.5}
.card-body{padding:14px 20px 20px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.span2{grid-column:1/-1}
.grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.field{display:block;min-width:0}
.field>span{display:flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;color:#314766;margin-bottom:7px;line-height:1.4}
.field>span b{color:var(--danger);font-weight:700;font-size:13px;line-height:1}
input,select,textarea{width:100%;border:1px solid #cfdcf0;background:#fff;border-radius:10px;padding:10px 12px;font:inherit;font-size:13.5px;color:var(--ink);outline:none;transition:border-color .16s,box-shadow .16s,background .16s;box-shadow:none}
input::placeholder,textarea::placeholder{color:#9aabc2}
input:hover,select:hover,textarea:hover{border-color:#b8ccec}
input:focus,select:focus,textarea:focus{border-color:#7ea8ea;background:#fff;box-shadow:0 0 0 3px rgba(11,87,208,.10)}
input[readonly]{background:#f5f8fd;color:#5f6f86;border-color:#dce6f4;box-shadow:none}
input:disabled,select:disabled,textarea:disabled{background:#f5f8fd;color:#5f6f86;border-color:#dce6f4;cursor:not-allowed;opacity:1}
select:disabled{background-image:none;padding-right:13px}
textarea:disabled{resize:none}
input[type=checkbox]{width:18px;height:18px;padding:0;border:0;background:transparent;box-shadow:none;accent-color:var(--blue);cursor:pointer}
input[type=file]{padding:10px;background:#fff}
select{appearance:none;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2366758c' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-size:15px;padding-right:38px;cursor:pointer}
textarea{min-height:84px;resize:vertical}
.input-group{display:flex;gap:8px;align-items:stretch}
.input-group input{flex:1;min-width:0}
.input-group .btn{flex:0 0 auto}
.verify-btn{padding:0 16px;font-size:12.5px}
.verify-btn.is-done{background:var(--ok-soft);border-color:#bfe6d2;color:var(--ok)}
.hint{display:block;font-size:11.5px;line-height:1.5;color:var(--muted);margin-top:5px}
.field-err{display:block;font-size:11.5px;line-height:1.45;color:var(--danger);font-weight:600;margin-top:5px}
.is-invalid,.is-invalid:hover{border-color:#e0a39c}
.is-invalid:focus{border-color:#c9564b;box-shadow:0 0 0 4px rgba(180,35,24,.12)}
.row{margin-bottom:16px}
.row:last-child{margin-bottom:0}
.office{position:relative;display:flex;gap:14px;align-items:center;border:1px solid #cfe0ff;background:linear-gradient(120deg,#f5f9ff,#eef5ff);border-radius:12px;padding:14px 16px;margin-bottom:16px;overflow:hidden}
.office .ic{width:44px;height:44px;border-radius:12px;background:#fff;border:1px solid #d5e4fa;color:var(--blue);display:grid;place-items:center;flex:0 0 auto;box-shadow:0 6px 14px -10px rgba(11,87,208,.35)}
.office .ic svg{width:22px;height:22px}
.office strong{display:block;font-size:14px;color:#173a72}
.office small{display:block;color:#4d6b96;font-size:11.5px;margin-top:2px}
.status{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 14px;border-radius:10px;background:#f5f8fd;border:1px solid #dce6f4;font-size:12.5px;color:var(--muted);margin-top:12px}
.status b{font-weight:700;color:var(--ink)}
.status.ok{background:var(--ok-soft);border-color:#bfe6d2;color:var(--ok)}
.status.ok b{color:var(--ok)}
.btn{appearance:none;border:1px solid transparent;border-radius:999px;padding:10px 16px;font:inherit;font-weight:600;font-size:12.5px;line-height:1;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:nowrap;text-decoration:none;transition:background .18s,border-color .18s,box-shadow .18s,transform .06s}
.btn:focus-visible{outline:3px solid rgba(11,87,208,.25);outline-offset:2px}
.btn:active{transform:translateY(1px)}
.btn[disabled]{opacity:.55;cursor:not-allowed;box-shadow:none;transform:none}
.btn-main{background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;border-color:#0b57d0;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn-busy::after{content:'';flex:0 0 auto;width:14px;height:14px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:ffspin .7s linear infinite}
@keyframes ffspin{to{transform:rotate(360deg)}}
.btn-main:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc);color:#fff}
.btn-ghost{background:#fff;border-color:#cfdcf0;color:#153a7a;box-shadow:0 1px 2px rgba(15,40,80,.04)}
.btn-ghost:hover{background:#f5f9ff;border-color:#b8ccec;color:#0b3fae}
.btn-danger{background:#fff;border-color:#f0cfcb;color:var(--danger)}
.btn-danger:hover{background:#fdf4f3}
.btn-sm{padding:7px 12px;font-size:11.5px;border-radius:999px}
.actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:14px}
.uploader{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:end}
.upload-prog{display:flex;align-items:center;gap:10px;margin-top:12px;padding:10px 12px;border:1px solid #dce6f4;border-radius:10px;background:#f8fbff;font-size:12px;color:var(--muted)}
.upload-prog .bar{flex:1;height:7px;border-radius:999px;background:#e7effb;overflow:hidden}
.upload-prog .bar i{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,var(--blue),#3b82f6);transition:width .18s ease}
.upload-prog span{min-width:118px;text-align:right;font-variant-numeric:tabular-nums}
.upload-prog.indeterminate .bar i{width:34%!important;animation:uploadSlide 1.1s ease-in-out infinite}
.type-select{min-width:0}
.files{margin-top:14px;border-top:1px solid var(--line)}
.file{display:flex;gap:12px;align-items:center;padding:11px 2px;border-bottom:1px solid var(--line);font-size:12.5px}
.file:last-child{border-bottom:0}
.file .t{flex:1;min-width:0}
.file .t strong{display:block;font-size:12.5px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.file .t small{color:var(--muted);font-size:11.5px}
.file .id{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:10.5px;color:var(--blue-dark);background:var(--blue-soft);border:1px solid #d9e6fb;padding:3px 7px;border-radius:6px}
.file .thumb{width:46px;height:46px;flex:0 0 auto;border-radius:8px;border:1px solid var(--line);background:#f4f7fc;overflow:hidden;display:grid;place-items:center;color:var(--muted);font-family:var(--font-en);font-size:9.5px;font-weight:700;letter-spacing:.4px;text-decoration:none}
.notice{position:relative;display:flex;align-items:flex-start;gap:9px;font-size:12.5px;line-height:1.6;padding:12px 14px;border-radius:10px;border:1px solid #cfe0ff;background:#eff6ff;color:#1e4f9c;margin-top:12px}
.notice::before{display:none}
.notice strong{color:#173a72}
.name-preview{margin-top:14px;padding-top:12px;border-top:1px dashed #dbe5f3;font-size:12px;line-height:1.6;color:var(--muted)}
.name-preview strong{color:#1e3554;font-weight:600}
.name-preview span{display:block;font-size:11.5px;margin-top:2px}
.declaration{display:flex;gap:11px;align-items:flex-start;font-size:13px;line-height:1.55;background:#f8fbff;border:1px solid #dce6f4;border-radius:11px;padding:13px 15px;cursor:pointer}
.declaration input{width:18px;height:18px;margin-top:2px;flex:0 0 auto;accent-color:var(--blue)}
.alert{display:flex;gap:10px;align-items:flex-start;font-size:13px;line-height:1.55;padding:13px 16px;border-radius:11px;margin-bottom:16px}
.alert.err{background:#fdf1ef;border:1px solid #f1c7c2;color:#8a1f15}
.alert.ok{background:var(--ok-soft);border:1px solid #bfe6d2;color:#0a5c3f}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(14px);background:#082a66;color:#fff;padding:12px 18px;border:1px solid rgba(255,255,255,.14);border-radius:12px;font-size:13px;line-height:1.45;box-shadow:0 18px 40px -16px rgba(0,0,0,.5);opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;z-index:50;max-width:min(92vw,560px);text-align:center}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
.toast.bad{background:#7a1f17;border-color:#8f2c22}
.result{max-width:760px;margin:24px auto;background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:var(--shadow-3)}
.result.wide{max-width:960px}
.result-top{position:relative;padding:30px 30px 22px;text-align:center;background:radial-gradient(420px 200px at 50% -80px,rgba(11,87,208,.10),transparent 70%),linear-gradient(180deg,#fbfdff,#fff)}
.result-top::after{content:"";position:absolute;left:30px;right:30px;bottom:0;height:1px;background:linear-gradient(90deg,transparent,var(--line),transparent)}
.result-mark{width:64px;height:64px;border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;font-size:28px;font-weight:800}
.result.ok .result-mark{background:linear-gradient(160deg,#e6f7ee,#d2f0e1);color:var(--ok);box-shadow:0 0 0 6px rgba(18,160,101,.06),0 12px 24px -14px rgba(18,160,101,.45)}
.result.bad .result-mark{background:#fdeceb;color:var(--danger);box-shadow:0 0 0 6px rgba(180,35,24,.05)}
.result h1{font-size:22px;font-weight:700;letter-spacing:.1px;margin:0 0 6px;color:var(--ink)}
.result p{margin:0;color:var(--muted);font-size:13px}
.result-body{padding:0 30px 28px}
.app-hero{position:relative;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;overflow:hidden;background:linear-gradient(120deg,#083ea9,#0b57d0 60%,#1d7ae6);color:#fff;border:1px solid rgba(255,255,255,.12);border-radius:13px;padding:18px 20px;margin:18px 0;box-shadow:0 18px 32px -22px rgba(11,87,208,.75)}
.app-hero::after{content:"";position:absolute;right:-60px;top:-90px;width:240px;height:240px;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.18),transparent 62%)}
.app-hero span{position:relative;z-index:1;font-family:var(--font-en);font-size:11px;font-weight:600;letter-spacing:1.4px;text-transform:uppercase;opacity:.78}
.app-hero strong{position:relative;z-index:1;font-family:var(--font-en);font-size:26px;font-weight:700;letter-spacing:1.4px}
.info-sec{border:1px solid var(--line);border-radius:12px;margin:14px 0;overflow:hidden;background:#fff;box-shadow:var(--shadow-1)}
.info-sec h3{margin:0;padding:11px 16px;background:linear-gradient(180deg,#fbfdff,#f5f9ff);border-bottom:1px solid var(--line);font-size:13px;font-weight:700;color:var(--ink-soft);letter-spacing:.1px}
.info-sec .kv{margin:0;border:0;border-radius:0;background:#fff;grid-template-columns:190px 1fr;padding:14px 16px}
.kv{display:grid;grid-template-columns:190px 1fr;gap:9px 16px;font-size:13px;background:transparent;border:0;border-radius:0;padding:0;margin:0}
.kv span{color:var(--muted);font-size:12.5px;font-weight:600;padding-top:7px}
.kv strong{font-weight:600;color:#142747;background:#f8faff;border:1px solid #e3eaf6;border-radius:9px;padding:7px 10px;word-break:break-word;overflow-wrap:anywhere}
.appno{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:18px;letter-spacing:.5px;color:var(--blue-dark)}
.debug{margin-top:14px;font-size:11px;color:var(--muted)}
.debug summary{cursor:pointer}
.debug pre{white-space:pre-wrap;background:#f7faff;border:1px solid var(--line);border-radius:8px;padding:10px;max-height:220px;overflow:auto;font-size:11px}
.site-footer{position:relative;background:linear-gradient(112deg,#072c78,#0a3a9e 60%,#0b4bb8);color:#eaf2ff;padding:28px 0;margin-top:36px;font-size:12px;text-align:left}
.site-footer::before{display:none}
.footer-inner{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap}
.footer-brand{display:flex;align-items:center;gap:12px}
.footer-brand img{height:38px;width:auto;filter:brightness(0) invert(1);opacity:.96}
.footer-brand strong{display:block;font-size:15px;color:#fff}
.footer-brand small{display:block;font-size:11px;color:#c7d8fa}
.footer-nav{display:flex;gap:15px;flex-wrap:wrap;font-size:12px}
.footer-nav a{color:#dce9ff;text-decoration:none}
.footer-nav a:hover{color:#fff}
.footer-tag{font-size:12px;text-align:right;color:#d7e5ff;line-height:1.6}
@media(max-width:980px){.main-nav{gap:12px}.main-nav a:nth-child(4){display:none}}
@media(max-width:820px){.main-nav{display:none}.head-inner{min-height:68px;justify-content:space-between}.hero-banner{padding:32px 0 54px}.hero-copy h1{font-size:25px}.hero-art{max-width:32%}}
@media(max-width:640px){.wrap{width:calc(100% - 22px)}.brand img{height:35px}.brand-copy small{display:none}.login-pill{padding:8px 13px;font-size:12px}.hero-inner{display:block}.hero-art{display:none}.hero-banner{padding:28px 0 50px}.hero-copy h1{font-size:22px}.hero-copy p{font-size:13px}.apps-bar{margin:-28px 0 16px;padding:12px}.apps-bar .actions{width:100%}.apps-bar .actions .btn{flex:1;justify-content:center}.parent-pair{grid-template-columns:1fr;gap:16px}.grid2,.grid3{grid-template-columns:1fr}.uploader{grid-template-columns:1fr}.card-head{padding:16px 15px 0}.card-body{padding:12px 15px 16px}.kv{grid-template-columns:1fr;gap:4px}.kv span{padding-top:0}.kv strong{margin-bottom:5px}.info-sec .kv{grid-template-columns:1fr}.result{margin:18px auto}.result-body{padding:0 18px 22px}.result-top{padding:26px 18px 20px}.app-hero strong{font-size:22px}.footer-inner{display:block;text-align:center}.footer-brand{justify-content:center;margin-bottom:10px}.footer-nav{justify-content:center;margin:10px 0}.footer-tag{text-align:center}input,select,textarea{font-size:16px}}
@media print{:root{--font-bn:'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}.site-head,.hero-banner,.apps-bar,.site-footer,.actions,.notice,.toast{display:none!important}body{background:#fff!important;background-image:none!important}.wrap{width:100%;max-width:none;margin:0}main{padding:0}.card,.result{box-shadow:none!important;border:0!important;margin:0 0 12px!important;border-radius:0!important;overflow:visible!important}.card-head,.card-body{padding-left:0!important;padding-right:0!important}.card-head{padding-top:0!important}.num{box-shadow:none!important}.office{background:#fff!important;border-color:#bbb!important}.kv{grid-template-columns:190px 1fr!important}.kv strong{background:transparent!important;border:0!important;padding:0!important}.result-top{padding:0 0 8px!important;background:#fff!important}.app-hero{background:#fff!important;color:#000!important;border-color:#bbb!important;box-shadow:none!important}.app-hero span,.app-hero strong{color:#000!important;opacity:1!important}.info-sec{box-shadow:none!important;break-inside:avoid}}
@media(prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
</style>
</head>
<body>
<?php require __DIR__ . '/marquee.php'; ?>
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="index.php" aria-label="Repdoc"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>জন্ম নিবন্ধন · বিডিআরআইএস</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a href="index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>জন্ম সার্চ</a><a href="saved.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>সংরক্ষিত আবেদন</a><a href="death.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>মৃত্যু নিবন্ধন</a><a href="correction.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>সংশোধন আবেদন</a></nav><a class="login-pill" href="form.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>জন্ম নিবন্ধন আবেদন</h1><p>সহজ, দ্রুত ও সম্পূর্ণ অনলাইন প্রক্রিয়ায় আবেদন জমা দিন</p></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/><path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/><rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/><rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/><rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/><circle cx="230" cy="82" r="28" fill="#12a065"/><path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>
HTML;
}

function ff_page_close(): void
{
    echo <<<'HTML'
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>জন্ম নিবন্ধন আবেদন ব্যবস্থাপনা</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="index.php">হোম</a><a href="saved.php">সংরক্ষিত আবেদন</a><a href="death.php">মৃত্যু নিবন্ধন</a><a href="correction.php">সংশোধন আবেদন</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
<div class="toast" id="toast"></div>
<div class="err-pop-overlay" id="ffErrPop" hidden>
    <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="ffErrPopMsg">
        <span class="err-pop-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.6" x2="12" y2="16.7"/></svg></span>
        <p class="err-pop-msg" id="ffErrPopMsg"></p>
        <button type="button" class="btn btn-main err-pop-btn" id="ffErrPopBtn">ঠিক আছে</button>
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
    var pop = document.getElementById('ffErrPop');
    if (!pop) return;
    var popMsg = document.getElementById('ffErrPopMsg');
    var popBtn = document.getElementById('ffErrPopBtn');
    // Same behaviour as the login page popup: the error floats over
    // the page — the page itself never scrolls or moves.
    function showErrPop(msg) {
        if (!msg) return;
        popMsg.textContent = msg;
        pop.hidden = false;
        document.body.style.overflow = 'hidden';
        if (popBtn) popBtn.focus();
    }
    function closeErrPop() {
        pop.hidden = true;
        document.body.style.overflow = '';
    }
    window.ffShowErrPop = showErrPop;
    window.ffCloseErrPop = closeErrPop;
    if (popBtn) popBtn.addEventListener('click', closeErrPop);
    pop.addEventListener('click', function (ev) { if (ev.target === pop) closeErrPop(); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !pop.hidden) closeErrPop(); });
    if (window.__ffBootError) { showErrPop(window.__ffBootError); window.__ffBootError = ''; }
})();
</script>
</body>
</html>
HTML;
}

function ff_render_result(array $result): void
{
    $ok = !empty($result['ok']);
    if (!$ok) {
        ff_page_open('আবেদন সম্পন্ন হয়নি');
        ?>
        <main><div class="wrap"><div class="result bad">
        <div class="result-top"><div class="result-mark">!</div><h1>আবেদন সম্পন্ন হয়নি</h1><p><?php echo ff_h((string)($result['message'] ?? 'আবার চেষ্টা করুন')); ?></p></div>
        <div class="result-body">
        <div class="notice" style="border-color:#f3c5bf;background:#fef5f4;color:#7a1f17"><?php echo ff_h((string)($result['message'] ?? 'অনুগ্রহ করে তথ্য যাচাই করে আবার চেষ্টা করুন')); ?></div>
        <?php if (!empty($result['debug'])) { ?><details class="debug"><summary>প্রযুক্তিগত তথ্য</summary><pre><?php echo ff_h((string)$result['debug']); ?></pre></details><?php } ?>
        <div class="actions"><a class="btn btn-main" href="<?php echo ff_h(basename(__FILE__)); ?>">ফিরে যান</a></div>
        </div></div></div></main>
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
    ff_page_open('আবেদন জমা হয়েছে');
    ?>
    <main><div class="wrap"><div class="bd-result">
    <div class="bd-id-card">
    <div class="bd-id-top">
    <div class="bd-id-main"><span class="bd-id-label">আবেদন আইডি</span><strong class="bd-id-value"><?php echo ff_h($app); ?></strong></div>
    <button type="button" class="bd-copy-btn" id="bdCopyBtn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg><span id="bdCopyBtnText">কপি করুন</span></button>
    </div>
    <div class="bd-id-summary">
    <div class="bd-sum-cell"><span>নাম</span><strong><?php echo ff_h($nameBn); ?></strong></div>
    <div class="bd-sum-cell"><span>জন্ম তারিখ</span><strong><?php echo ff_h($dobEn); ?></strong></div>
    <div class="bd-sum-cell"><span>পিতার নাম</span><strong><?php echo ff_h($fatherBn); ?></strong></div>
    <div class="bd-sum-cell"><span>মাতার নাম</span><strong><?php echo ff_h($motherBn); ?></strong></div>
    </div>
    </div>
    <div class="bd-result-actions">
    <?php if ($copyUrl !== '') { ?><a class="bd-btn bd-btn-main" href="<?php echo ff_h($copyUrl); ?>" target="_blank" rel="noopener">আবেদন কপি প্রিন্ট</a><?php } ?>
    <a class="bd-btn bd-btn-ghost" href="<?php echo ff_h(basename(__FILE__)); ?>">নতুন আবেদন</a>
    <a class="bd-btn bd-btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a>
    </div>
    </div></div></main>
    <script>
    (function () {
        var btn = document.getElementById('bdCopyBtn');
        if (!btn) return;
        var txt = document.getElementById('bdCopyBtnText');
        var data = <?php echo json_encode($copyText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        function done() {
            btn.classList.add('is-copied');
            if (txt) txt.textContent = 'কপি হয়েছে';
            if (typeof toast === 'function') toast('কপি হয়েছে');
            setTimeout(function () { btn.classList.remove('is-copied'); if (txt) txt.textContent = 'কপি করুন'; }, 2200);
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = data;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
            document.body.removeChild(ta);
        }
        btn.addEventListener('click', function () {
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

$ffAction = isset($_GET['action']) ? trim((string)$_GET['action']) : '';
if ($ffAction !== '') {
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

if (isset($_GET['done']) && $_GET['done'] === '1') {
    $ffDone = $_SESSION['ff_result'] ?? null;
    unset($_SESSION['ff_result']);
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
$ffAttachments = array_values($ffState['attachments']);
$ffVerified = !empty($ffState['verified']);
$ffTokenReady = $ffState['token'] !== '';
$ffAttachJson = json_encode($ffAttachments, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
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
?>
<main><div class="wrap">
<?php if ($ffBootError !== '') { ?>
<script>window.__ffBootError=<?php echo json_encode('BDRIS সেশনে সংযোগ করা যায়নি: ' . $ffBootError . ' — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।', JSON_UNESCAPED_UNICODE); ?>;</script>
<?php } ?>
<div class="apps-bar">
<div><strong>সংরক্ষিত আবেদন</strong><small><?php echo $ffAppCount > 0 ? 'সফলভাবে জমা হওয়া ' . $ffAppCount . 'টি আবেদনের তালিকা ও বিস্তারিত দেখুন' : 'সফলভাবে জমা হওয়া আবেদনের তালিকা ও বিস্তারিত দেখুন'; ?></small></div>
<div class="actions" style="margin-top:0"><a class="btn btn-ghost" href="death.php">মৃত্যু নিবন্ধন আবেদন</a><a class="btn btn-ghost" href="correction.php">সংশোধন আবেদন</a><a class="btn btn-ghost" href="saved.php">সফল আবেদনসমূহ</a></div>
</div>
<div class="bd-save-row"><span class="bd-save-chip" id="autosaveChip"><span class="bd-save-ic" id="autosaveChipIcon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><span id="autosaveChipText">অটো-সেভ চালু</span></span></div>
<div class="alert ok hidden bd-draft-bar" id="draftBar" role="status"><span class="bd-draft-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg></span><span style="flex:1;min-width:180px">খসড়া থেকে তথ্য পুনরুদ্ধার করা হয়েছে (<b id="draftTime">—</b>)।</span><button type="button" class="btn btn-danger btn-sm" id="discardDraftBtn">খসড়া মুছুন</button></div>
<form id="appForm" action="?action=submit" method="post" novalidate>

<section class="card"><div class="card-head"><span class="num">১</span><h2>নিবন্ধন কার্যালয়<small>জন্মস্থান অনুযায়ী কার্যালয় নির্ধারিত হবে</small></h2></div><div class="card-body">
<div class="office"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/><path d="M9 11h.01M15 11h.01"/></svg></span><div style="flex:1;min-width:220px"><strong id="officeTitle"><?php echo ff_h(ff_office_label($ffDefaultOffice)); ?></strong><small><span id="officeSub"><?php echo ff_h($ffDefaultOffice['bn']); ?>, সোনাতলা, বগুড়া, রাজশাহী</span> · ডিফল্ট কার্যালয়</small>
<label class="field" style="margin-top:10px"><span>কার্যালয় নির্বাচন করুন</span><select id="officeSelect" style="width:100%"><?php foreach ($ffOffices as $ffOff) { echo '<option value="' . (int)$ffOff['id'] . '"' . ((int)$ffOff['id'] === (int)$ffDefaultOffice['id'] ? ' selected' : '') . '>' . ff_h(ff_office_label($ffOff)) . '</option>'; } ?></select><small class="hint">বদলালে আপনার ডিফল্ট কার্যালয় হিসেবে সংরক্ষিত হবে। কার্যালয় শুধু সোনাতলার মধ্যে থেকে বাছা যাবে।</small></label>
</div></div>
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

<section class="card" id="secChild"><div class="card-head"><span class="num">২</span><h2>শিশুর তথ্য<small>জন্ম সনদের নাম অনুযায়ী</small></h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span>নামের প্রথম অংশ (বাংলা)</span><input name="personFirstBn" id="personFirstBn" autocomplete="off"><small class="hint">এক শব্দের নাম হলে খালি রাখুন</small></label>
<label class="field"><span>নামের শেষ অংশ (বাংলা) <b>*</b></span><input name="personLastBn" id="personLastBn" autocomplete="off" required><small class="hint">এক শব্দের নাম হলে পুরো নাম এখানে দিন</small></label>
<label class="field"><span>First name (English)</span><input name="personFirstEn" id="personFirstEn" autocomplete="off"><small class="hint">Leave blank for a single-word name</small></label>
<label class="field"><span>Last name (English) <b>*</b></span><input name="personLastEn" id="personLastEn" autocomplete="off" required><small class="hint">Put the full single-word name here</small></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="dob" id="dob" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10" required><small class="hint">যেমন: 05/08/2007</small></label>
<label class="field"><span>লিঙ্গ <b>*</b></span><select name="gender" id="gender" required><option value="">নির্বাচন করুন</option><option value="FEMALE">মহিলা</option><option value="MALE">পুরুষ</option><option value="THIRD_GENDER">তৃতীয় লিঙ্গ</option></select></label>
<label class="field"><span>সন্তান সংখ্যা <b>*</b></span><select name="thChild" id="thChild" required>
<?php for ($i = 1; $i <= 11; $i++) { echo '<option value="' . $i . '">' . $i . '</option>'; } ?>
</select></label>
<label class="field"><span>জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)</span><input name="nid" id="nid" inputmode="numeric" maxlength="17"><small class="hint">১৮ বছরের বেশি হলে প্রযোজ্য</small></label>
</div>
<div class="name-preview">পুরো নাম: <strong id="namePreviewBn">—</strong> / <strong id="namePreviewEn">—</strong><span>এক শব্দের নাম হলে প্রথম অংশ খালি রেখে পুরো নাম শেষ অংশে লিখুন।</span></div>
</div></section>

<section class="card" id="secAddress"><div class="card-head"><span class="num">৩</span><h2>জন্মস্থানের ঠিকানা</h2></div><div class="card-body">
<div class="grid2">
<label class="field hidden"><span>দেশ <b>*</b></span><select id="birthPlaceCountry" disabled><option value="1" data-level="0" data-name-en="BANGLADESH" selected>বাংলাদেশ</option></select></label>
<label class="field hidden"><span>বিভাগ <b>*</b></span><select id="birthPlaceDiv" disabled><option value="6" data-level="1" data-name-en="RAJSHAHI DIVISION" selected>রাজশাহী বিভাগ</option></select></label>
<label class="field hidden"><span>জেলা <b>*</b></span><select id="birthPlaceDist" disabled><option value="52" data-level="2" data-name-en="BOGURA" selected>বগুড়া</option></select></label>
<label class="field hidden"><span>সিটি কর্পোরেশন,ক্যান্টনমেন্ট/উপজেলা <b>*</b></span><select id="birthPlaceCityCorpCantOrUpazila" disabled><option value="121" data-level="3" data-name-en="SONATOLA" selected>সোনাতলা</option></select></label>
<label class="field geo-union-row hidden"><span>পৌরসভা/ইউনিয়ন <b>*</b></span><select id="birthPlacePaurasavaOrUnion" disabled><option value="<?php echo (int)$ffDefaultOffice['id']; ?>" data-level="<?php echo (int)$ffDefaultOffice['level']; ?>" data-name-en="<?php echo ff_h($ffDefaultOffice['en']); ?>" selected><?php echo ff_h($ffDefaultOffice['bn']); ?></option></select></label>
<label class="field geo-ward-row"><span>ওয়ার্ড <b>*</b></span><select id="birthPlaceWardInPaurasavaOrUnion" required><option value="">ওয়ার্ড নির্বাচন করুন</option></select></label>
<label class="field hidden"><span>ডাকঘর (বাংলায়) <b>*</b></span><input id="birthPlacePostOfc" value="বালুয়াহাট ৫৮২৬" disabled><input type="hidden" name="birthPlacePostOfc" value="বালুয়াহাট ৫৮২৬"></label>
<label class="field hidden"><span>ডাকঘর (ইংরেজিতে) <b>*</b></span><input id="birthPlacePostOfcEn" value="Baluahat -5826" disabled><input type="hidden" name="birthPlacePostOfcEn" value="Baluahat -5826"></label>
<label class="field hidden"><span>গ্রাম/পাড়া/মহল্লা <b>*</b></span><input id="birthPlaceVilAreaTownBn" value="ডাকঘরঃ" disabled><input type="hidden" name="birthPlaceVilAreaTownBn" value="ডাকঘরঃ"></label>
<label class="field hidden"><span>গ্রাম/পাড়া/মহল্লা (ইংরেজি) <b>*</b></span><input id="birthPlaceVilAreaTownEn" value="Post:" disabled><input type="hidden" name="birthPlaceVilAreaTownEn" value="Post:"></label>
<label class="field" id="voterAreaRow"><span>গ্রাম/এলাকা নির্বাচন</span><select id="voterArea" disabled><option value="">আগে ওয়ার্ড নির্বাচন করুন</option></select><small class="hint">ওয়ার্ড নির্বাচন করলে এলাকার তালিকা আসবে। তালিকায় না থাকলে “অন্যান্য” বেছে নাম লিখুন।</small></label>
<label class="field hidden" id="manualVillageBnRow"><span>গ্রাম (বাংলা) <b>*</b></span><input name="manualVillageBn" id="manualVillageBn" autocomplete="off"></label>
<label class="field hidden" id="manualVillageEnRow"><span>Village (English) <b>*</b></span><input name="manualVillageEn" id="manualVillageEn" autocomplete="off"></label>
<label class="field hidden" id="manualPostBnRow"><span>ডাকঘর (বাংলা) <b>*</b></span><input name="manualPostBn" id="manualPostBn" autocomplete="off"><small class="hint">নাম ও পোস্টকোডসহ লিখুন, যেমন “সোনাতলা ৫৮২০”</small></label>
<label class="field hidden" id="manualPostEnRow"><span>Post office (English) <b>*</b></span><input name="manualPostEn" id="manualPostEn" autocomplete="off"><small class="hint">নাম ও পোস্টকোডসহ লিখুন, যেমন “Sonatala -5820”</small></label>
<label class="field hidden"><span>বাসা ও সড়ক (নাম, নম্বর)</span><input name="birthPlaceHouseRoadBn" id="birthPlaceHouseRoadBn" value="গ্রামঃ "></label>
<label class="field hidden"><span>বাসা ও সড়ক (নাম, নম্বর) (ইংরেজি)</span><input name="birthPlaceHouseRoadEn" id="birthPlaceHouseRoadEn" value="Village: "></label>
</div>
</div></section>

<div class="parent-pair" id="secParents">
<section class="card"><div class="card-head"><span class="num">৪</span><h2>পিতার তথ্য<small>নাম বাংলা ও ইংরেজিতে দিন</small></h2></div><div class="card-body">
<div class="grid2 parent-verify-fields" style="margin-bottom:16px">
<label class="field"><span>জন্ম নিবন্ধন নম্বর (ঐচ্ছিক)</span><input name="fatherUbrn" id="fatherUbrn" inputmode="numeric" maxlength="17"></label>
<label class="field"><span>জন্ম তারিখ (ঐচ্ছিক)</span><input name="fatherDob" id="fatherDob" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10"></label>
</div>
<label class="field"><span>পিতার নাম (বাংলা) <b>*</b></span><input name="fatherNameBn" id="fatherNameBn" required></label>
<div class="field" style="margin-top:16px"><span>পিতার নাম (English) <b>*</b></span><div class="input-group"><input name="fatherNameEn" id="fatherNameEn" aria-label="পিতার নাম (English)" required><button type="button" class="btn btn-ghost verify-btn hidden" id="fatherVerifyBtn" data-type="father">যাচাই</button></div></div>
</div></section>

<section class="card"><div class="card-head"><span class="num">৫</span><h2>মাতার তথ্য<small>নাম বাংলা ও ইংরেজিতে দিন</small></h2></div><div class="card-body">
<div class="grid2 parent-verify-fields" style="margin-bottom:16px">
<label class="field"><span>জন্ম নিবন্ধন নম্বর (ঐচ্ছিক)</span><input name="motherUbrn" id="motherUbrn" inputmode="numeric" maxlength="17"></label>
<label class="field"><span>জন্ম তারিখ (ঐচ্ছিক)</span><input name="motherDob" id="motherDob" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10"></label>
</div>
<label class="field"><span>মাতার নাম (বাংলা) <b>*</b></span><input name="motherNameBn" id="motherNameBn" required></label>
<div class="field" style="margin-top:16px"><span>মাতার নাম (English) <b>*</b></span><div class="input-group"><input name="motherNameEn" id="motherNameEn" aria-label="মাতার নাম (English)" required><button type="button" class="btn btn-ghost verify-btn hidden" id="motherVerifyBtn" data-type="mother">যাচাই</button></div></div>
</div></section>
</div>

<input type="hidden" name="relationWithApplicant" id="relationWithApplicant" value="OTHERS">
<input type="hidden" name="applicantNotParentsNid" id="applicantNotParentsNid" value="">

<section class="card" id="secDocs"><div class="card-head"><span class="num">৬</span><h2>সংযুক্তি<small>জন্ম তারিখ অনুযায়ী প্রয়োজনীয় কাগজ</small></h2></div><div class="card-body">
<div class="uploader"><label class="field type-select"><span>সংযুক্তির ধরন <b>*</b></span><select id="attachmentType"><option value="">আগে জন্ম তারিখ দিন</option></select></label><div><button type="button" class="btn btn-main" id="uploadBtn">আপলোড</button></div><?php if (function_exists('pr_enabled') && pr_enabled()) { ?><div><button type="button" class="btn btn-ghost" id="relayAllBtn"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/><path d="M10.5 6.5a1.8 1.8 0 1 0 3 0"/></svg>মোবাইল থেকে ছবি পাঠান</button></div><?php } ?></div>
<div class="upload-prog hidden" id="uploadProg" role="status" aria-live="polite"><div class="bar"><i id="uploadFill"></i></div><span id="uploadProgText">0%</span></div>
<input type="file" id="fileInput" accept="image/jpeg,image/png,application/pdf" class="hidden">
<div class="hint">JPG, PNG বা PDF · সর্বোচ্চ <?php echo ff_upload_cap_label(); ?> মেগাবাইট · প্রতিটি ধরনের জন্য আলাদা ফাইল</div>
<div id="typeHint" class="notice hidden"></div>
<div class="files" id="fileList"></div>
</div></section>

<?php if (function_exists('pr_enabled') && pr_enabled()) { ?>
<div class="relay-modal hidden" id="relaySessionModal" role="dialog" aria-modal="true" aria-labelledby="relaySessionTitle">
<div class="relay-box wide">
<div class="relay-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M12 18h.01"/><path d="M10.5 6.5a1.8 1.8 0 1 0 3 0"/></svg></div>
<h3 id="relaySessionTitle">মোবাইল থেকে ছবি পাঠান</h3>
<div class="relay-qr" id="relaySessQr"></div>
<div class="relay-linkrow hidden" id="relaySessLinkRow">
<span class="relay-linktext" id="relaySessLinkText"></span>
<button type="button" class="relay-copybtn" id="relaySessCopyBtn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg><span>লিংক কপি করুন</span></button>
</div>
<div class="relay-slots" id="relaySessSlots"></div>
<p class="relay-status" id="relaySessStatus">তৈরি হচ্ছে…</p>
<p class="relay-count">মেয়াদ বাকি: <b id="relaySessCount">১০:০০</b></p>
<div class="relay-actions">
<button type="button" class="btn btn-main hidden" id="relaySessRetry">নতুন QR কোড নিন</button>
<button type="button" class="btn btn-ghost" id="relaySessClose">বন্ধ করুন</button>
</div>
</div>
</div>
<style>
.relay-modal{position:fixed;inset:0;z-index:1200;background:rgba(9,25,54,.55);display:grid;place-items:center;padding:18px;overflow-y:auto}
.relay-modal.hidden{display:none}
.relay-box{background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 30px 70px -30px rgba(16,48,110,.35);max-width:360px;width:100%;min-width:0;max-height:calc(100dvh - 36px);overflow-y:auto;padding:24px;text-align:center}
.relay-ico{width:48px;height:48px;border-radius:12px;background:var(--brand-soft,#eef4ff);color:var(--brand);display:grid;place-items:center;margin:0 auto 12px}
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
.relay-linktext{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:#f4f7fc;border:1px solid var(--line);border-radius:10px;padding:9px 11px;font-size:12.5px;color:var(--muted);display:flex;align-items:center;text-align:left}
.relay-copybtn{flex:0 0 auto;display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:8px 13px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--brand);font:inherit;font-size:13.5px;font-weight:600;cursor:pointer;transition:background .18s,border-color .18s,color .18s}
.relay-copybtn svg{width:15px;height:15px;flex:0 0 auto}
.relay-copybtn:hover{background:#f5f9ff}
.relay-copybtn:focus-visible{outline:3px solid rgba(22,119,255,.35);outline-offset:2px}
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
</style>
<?php } ?>

<section class="card" id="secApplicant"><div class="card-head"><span class="num">৭</span><h2>আবেদনকারী<small>যিনি আবেদন জমা দিচ্ছেন — তার নিজের তথ্য</small></h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span>আবেদনকারীর নাম (English) <b>*</b></span><input name="applicantName" id="applicantName" value="<?php echo ff_h($ffApplicantName); ?>" autocomplete="off" required><small class="hint">জন্ম নিবন্ধন অনুযায়ী ইংরেজিতে লিখুন</small></label>
<label class="field"><span>আবেদনকারীর জন্ম নিবন্ধন নম্বর</span><input name="applicantBrn" id="applicantBrn" value="<?php echo ff_h($ffApplicantBrn); ?>" inputmode="numeric" maxlength="17"><small class="hint">১৭ ডিজিটের নম্বর</small></label>
<label class="field"><span>আবেদনকারীর জন্ম তারিখ</span><input name="applicantDob" id="applicantDob" value="<?php echo ff_h($ffApplicantDob); ?>" placeholder="DD/MM/YYYY" inputmode="numeric" maxlength="10"><small class="hint">যেমন: 18/01/2004</small></label>
</div>
<?php if ($ffApplicantNeedsSetup) { ?>
<div class="notice" style="margin-top:12px">আপনার নিজের আবেদনকারীর তথ্য একবার সেট করুন — তথ্য বদলালেই আপনার ডিফল্ট আবেদনকারী হিসেবে সংরক্ষিত হবে এবং পরের আবেদনগুলোতে স্বয়ংক্রিয়ভাবে বসবে।</div>
<?php } else { ?>
<small class="hint">তথ্য বদলালে আপনার ডিফল্ট আবেদনকারী হিসেবে সংরক্ষিত হবে।</small>
<?php } ?>
</div></section>

<section class="card"><div class="card-head"><span class="num">৮</span><h2>মোবাইল যাচাই<small>ওটিপি কোড দিয়ে আবেদন নিশ্চিত করুন</small></h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span>মোবাইল নম্বর <b>*</b></span><input name="phone" id="phone" placeholder="01XXXXXXXXX" inputmode="tel" maxlength="14" required><small class="hint">একই নম্বরে বারবার আবেদন করা যাবে</small></label>
<label class="field"><span>ইমেইল (ঐচ্ছিক)</span><input name="email" id="email" type="email" maxlength="120"></label>
</div>
<div class="actions"><button type="button" class="btn btn-ghost" id="sendOtpBtn">ওটিপি পাঠান</button></div>
<div class="grid2 hidden" id="otpBox" style="margin-top:14px">
<label class="field"><span>ওটিপি কোড <b>*</b></span><input id="otp" name="otp" inputmode="numeric" maxlength="8" autocomplete="one-time-code"></label>
<div style="display:flex;align-items:flex-end"><button type="button" class="btn btn-main" id="verifyOtpBtn">যাচাই করুন</button></div>
</div>
<div class="status" id="verifyStatus"><span>মোবাইল যাচাই</span><b>হয়নি</b></div>
</div></section>

<section class="card" id="secReview"><div class="card-head"><span class="num">৯</span><h2>পর্যালোচনা<small>জমা দেওয়ার আগে তথ্য মিলিয়ে নিন</small></h2></div><div class="card-body">
<div class="bd-review-grid" id="reviewGrid">
<div class="bd-cell"><span class="bd-cell-label">নাম (বাংলায়)</span><strong class="bd-cell-value" id="rvNameBn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label">নাম (ইংরেজিতে)</span><strong class="bd-cell-value" id="rvNameEn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label">জন্ম তারিখ</span><strong class="bd-cell-value" id="rvDob">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label">লিঙ্গ</span><strong class="bd-cell-value bd-gender-val"><span class="bd-face" id="rvGenderIcon" aria-hidden="true"></span><span class="bd-sr-only" id="rvGenderText">—</span></strong></div>
<div class="bd-cell"><span class="bd-cell-label">পিতার নাম (বাংলায়)</span><strong class="bd-cell-value" id="rvFatherBn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label">পিতার নাম (ইংরেজিতে)</span><strong class="bd-cell-value" id="rvFatherEn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label">মাতার নাম (বাংলায়)</span><strong class="bd-cell-value" id="rvMotherBn">—</strong></div>
<div class="bd-cell"><span class="bd-cell-label">মাতার নাম (ইংরেজিতে)</span><strong class="bd-cell-value" id="rvMotherEn">—</strong></div>
</div>
<div class="actions"><button type="button" class="btn btn-ghost btn-sm" data-goto="secChild">শিশুর তথ্য</button><button type="button" class="btn btn-ghost btn-sm" data-goto="secAddress">ঠিকানা</button><button type="button" class="btn btn-ghost btn-sm" data-goto="secParents">পিতা-মাতা</button><button type="button" class="btn btn-ghost btn-sm" data-goto="secDocs">সংযুক্তি</button></div>
</div></section>

<section class="card"><div class="card-head"><span class="num">১০</span><h2>চূড়ান্ত জমা<small>তথ্য সঠিক থাকলে জমা দিন</small></h2></div><div class="card-body">
<input type="hidden" name="declaration" value="on">
<div class="alert err hidden" id="submitErr" role="alert" style="margin-bottom:12px"></div>
<div class="alert ok hidden" id="submitOk" role="status" style="margin-bottom:12px"></div>
<div class="actions"><button type="submit" class="btn btn-main" id="submitBtn"<?php echo $ffVerified ? '' : ' disabled'; ?>>আবেদন জমা দিন</button><span class="hint" id="submitHint"><?php echo $ffVerified ? 'ওটিপি যাচাই হয়েছে — এখন আবেদন জমা দিন' : 'আগে মোবাইল নম্বর যাচাই করুন'; ?></span><button type="button" class="btn btn-ghost btn-sm" id="clearDraftBtn">খসড়া মুছুন</button></div>
</div></section>
</form>
<div class="bd-modal-overlay" id="bdConfirmPop" hidden>
    <div class="bd-modal wide" role="alertdialog" aria-modal="true" aria-labelledby="bdConfirmTitle">
        <h3 class="bd-modal-title" id="bdConfirmTitle">জমা দেওয়ার আগে আবার মিলিয়ে নিন</h3>
        <div class="bd-confirm-review" id="bdConfirmReview"></div>
        <div class="bd-modal-actions">
            <button type="button" class="bd-btn bd-btn-ghost" id="bdConfirmBack">আবার দেখুন</button>
            <button type="button" class="bd-btn bd-btn-main" id="bdConfirmGo">নিশ্চিত করে জমা দিন</button>
        </div>
    </div>
</div>
<div class="bd-modal-overlay" id="bdFailPop" hidden>
    <div class="bd-modal" role="alertdialog" aria-modal="true" aria-labelledby="bdFailMsg">
        <span class="bd-modal-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.6" x2="12" y2="16.7"/></svg></span>
        <p class="bd-modal-msg" id="bdFailMsg"></p>
        <details class="bd-fail-debug" id="bdFailDebug" hidden><summary>প্রযুক্তিগত তথ্য</summary><pre id="bdFailDebugText"></pre></details>
        <div class="bd-modal-actions single">
            <button type="button" class="bd-btn bd-btn-main" id="bdFailBack">ফিরে যান</button>
        </div>
    </div>
</div>
</main>

<script>
const initialAttachments=<?php echo $ffAttachJson !== false ? $ffAttachJson : '[]'; ?>;
const bootReady=<?php echo $ffTokenReady ? 'true' : 'false'; ?>;
const $=function(s){return document.querySelector(s)};
const $$=function(s){return Array.prototype.slice.call(document.querySelectorAll(s))};
const api=function(n){return location.pathname+'?action='+n};
function toast(msg,bad){if(bad&&window.__popMsgAt&&window.__popMsgAt.msg===msg&&Date.now()-window.__popMsgAt.at<2500)return;const t=document.getElementById('toast');t.textContent=msg;t.className='toast show'+(bad?' bad':'');clearTimeout(window.__tt);window.__tt=setTimeout(function(){t.className='toast'},4200)}
const SESSION_EXPIRED_MSG='সেশন শেষ হয়ে গেছে — আবার লগইন করুন';
function isSessionExpired(r){try{return !!(r&&(r.redirected||/login/i.test(String(r.url||''))))}catch(e){return false}}
async function post(name,data){const r=await fetch(api(name),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(data||{})});let j=null;try{j=await r.json()}catch(e){if(isSessionExpired(r)){showFormError(SESSION_EXPIRED_MSG);throw new Error(SESSION_EXPIRED_MSG)}throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি')}if(!r.ok||!j||!j.ok){throw new Error((j&&(j.message||j.error))||'অনুরোধ ব্যর্থ হয়েছে')}return j}
function val(id){const e=document.getElementById(id);return e?String(e.value||'').trim():''}
function enDigits(v){return String(v||'').replace(/[০-৯]/g,function(d){return String('০১২৩৪৫৬৭৮৯'.indexOf(d))})}
function fullName(a,b){return (val(a)+' '+val(b)).trim()}
function updateNames(){const bn=fullName('personFirstBn','personLastBn');const en=fullName('personFirstEn','personLastEn');$('#namePreviewBn').textContent=bn||'—';$('#namePreviewEn').textContent=en||'—'}
['personFirstBn','personLastBn','personFirstEn','personLastEn','fatherNameBn','fatherNameEn','motherNameBn','motherNameEn'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',updateNames)});
['dob','fatherDob','motherDob','applicantDob'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('blur',function(){const d=enDigits(e.value).replace(/\D/g,'');if(d.length===8){e.value=d.slice(0,2)+'/'+d.slice(2,4)+'/'+d.slice(4)}else{e.value=String(e.value).replace(/[^0-9\/০-৯]/g,'')}})});
function dobValue(id){const d=enDigits(val(id));return /^\d{2}\/\d{2}\/\d{4}$/.test(d)?d:''}
function parentVerifyAllowed(){const d=dobValue('dob');if(!d)return false;return Number(d.split('/')[2])>=2013}
function toggleVerifyButtons(){const on=parentVerifyAllowed();$$('.verify-btn').forEach(function(b){b.classList.toggle('hidden',!on);b.disabled=!on});$$('.parent-verify-fields').forEach(function(box){box.classList.toggle('hidden',!on);Array.prototype.forEach.call(box.querySelectorAll('input'),function(inp){inp.disabled=!on})})}
function resetVerifyButton(type){const b=document.getElementById(type+'VerifyBtn');if(!b)return;b.classList.remove('is-done');b.textContent='যাচাই'}
async function verifyParent(btn){const type=btn.dataset.type==='mother'?'mother':'father';const label=type==='father'?'পিতার':'মাতার';const ubrn=enDigits(val(type+'Ubrn')).replace(/\D/g,'');const dob=dobValue(type+'Dob');const nameEn=val(type+'NameEn');const childDob=dobValue('dob');if(!parentVerifyAllowed()){toast('শিশুর জন্ম তারিখ ২০১৩ বা পরে হলে যাচাই করা যাবে',true);return}if(ubrn.length!==17){toast('১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন',true);return}if(!dob){toast(label+' জন্ম তারিখ DD/MM/YYYY আকারে দিন',true);return}if(!nameEn){toast(label+' নাম ইংরেজিতে দিন',true);return}resetVerifyButton(type);setBusy(btn,true);let done=false;try{const j=await post('parent_info',{type:type,ubrn:ubrn,dob:dob,nameEn:nameEn,childDob:childDob});if(j.nameBn)document.getElementById(type+'NameBn').value=j.nameBn;if(j.nameEn)document.getElementById(type+'NameEn').value=j.nameEn;updateNames();toast(j.message||label+' তথ্য যাচাই হয়েছে');done=true}catch(e){toast(e.message,true)}finally{setBusy(btn,false);if(done){btn.textContent='যাচাই হয়েছে';btn.classList.add('is-done')}}}
$$('.verify-btn').forEach(function(btn){btn.addEventListener('click',function(){verifyParent(btn)})});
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
  const link=document.createElement('a');link.className='thumb';link.href=fileUrl(a);link.target='_blank';link.rel='noopener';
  if(a.file&&isImg(a)){const img=document.createElement('img');img.src=fileUrl(a);img.alt=a.typeName||'সংযুক্তি';link.appendChild(img)}
  else{link.textContent=a.file?(/\.pdf$/i.test(String(a.name||''))?'PDF':'FILE'):'—'}
  row.appendChild(link);
  const t=document.createElement('div');t.className='t';
  const s=document.createElement('strong');s.textContent=a.typeName||('সংযুক্তি #'+a.type);
  const m=document.createElement('small');m.textContent=(a.name||'file')+' · '+Math.max(1,Math.round((Number(a.size)||0)/1024))+' KB';
  t.appendChild(s);t.appendChild(m);
  const id=document.createElement('span');id.className='id';id.textContent='#'+a.type;
  row.appendChild(t);row.appendChild(id);
  if(missing.length&&a.file){
   const rb=document.createElement('button');rb.type='button';rb.className='btn btn-ghost btn-sm';rb.textContent='একই ফাইল';rb.title='এই ফাইলটি পরের সংযুক্তিতেও ব্যবহার করুন';
   rb.addEventListener('click',async function(){const targets=missingTypes();if(!targets.length){toast('অন্য কোনো সংযুক্তি বাকি নেই',true);return}const target=targets[0];setBusy(rb,true);uploadProg('forward');try{const j=await post('reuse',{id:String(a.id),type:target.id,typeName:target.name});uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});renderFiles();updateTypeHint();updateReview();uploadProg('done');setTimeout(hideUploadProg,700);toast('একই ফাইল "'+target.name+'"-এ যোগ হয়েছে')}catch(e){hideUploadProg();toast(e.message,true);setBusy(rb,false)}});
   row.appendChild(rb);
  }
  const b=document.createElement('button');b.type='button';b.className='btn btn-danger btn-sm';b.textContent='মুছুন';
  b.addEventListener('click',async function(){b.disabled=true;try{const j=await post('remove',{id:String(a.id)});uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});renderFiles();updateTypeHint();updateReview();toast('সংযুক্তি মুছে ফেলা হয়েছে')}catch(e){toast(e.message,true);b.disabled=false}});
  row.appendChild(b);
  box.appendChild(row);
 });
}
function updateTypeHint(){const hint=$('#typeHint');const sel=$('#attachmentType');const ids=Array.from(sel.options).filter(function(o){return o.value}).map(function(o){return Number(o.value)});if(!ids.length){hint.classList.add('hidden');return}const have=uploaded.map(function(a){return Number(a.type)});const missing=ids.filter(function(id){return have.indexOf(id)<0});hint.classList.remove('hidden');if(missing.length){hint.textContent='এখনো বাকি: '+missing.map(function(id){const o=Array.from(sel.options).find(function(x){return Number(x.value)===id});return o?o.textContent:('#'+id)}).join(', ')}else{hint.textContent='প্রয়োজনীয় সংযুক্তি সম্পূর্ণ হয়েছে'}}
async function loadTypes(){const dob=val('dob');const sel=$('#attachmentType');if(!/^\d{2}\/\d{2}\/\d{4}$/.test(enDigits(dob))){sel.innerHTML='<option value="">আগে জন্ম তারিখ দিন</option>';updateTypeHint();renderFiles();return}sel.innerHTML='<option value="">আন হচ্ছে…</option>';try{const j=await post('attachment_types',{dob:enDigits(dob)});sel.innerHTML='';if(!j.items.length){sel.innerHTML='<option value="">কোনো ধরন পাওয়া যায়নি</option>';updateTypeHint();renderFiles();return}j.items.forEach(function(t){const o=document.createElement('option');o.value=String(t.id);o.textContent=t.nameBn;sel.appendChild(o)});updateTypeHint();renderFiles()}catch(e){const ids=[40,41];sel.innerHTML='';ids.forEach(function(id){const o=document.createElement('option');o.value=String(id);o.textContent='সংযুক্তি #'+id;sel.appendChild(o)});updateTypeHint();renderFiles();toast(e.message,true)}}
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
async function loadGeo(parent,order,type,ward,el,ph){fillSelect(el,[],'আন হচ্ছে…');try{const q=await post('geo',{parent:parent,order:order,type:type,ward:ward?'1':'0'});fillSelect(el,q.items,ph);return q.items}catch(e){fillSelect(el,[],ph);toast(e.message,true);return []}}
async function onDivision(){const v=Number(val('birthPlaceDiv'));setHidden('div',v);setHidden('dist',0);setHidden('city',0);setHidden('union',0);setHidden('ward',0);setHidden('area',0);setHidden('locationId',0);clearSelect($('#birthPlaceDist'),'জেলা নির্বাচন করুন');clearSelect($('#birthPlaceCityCorpCantOrUpazila'),'উপজেলা / সিটি নির্বাচন করুন');clearSelect($('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন');clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v>0)await loadGeo(v,2,2,false,$('#birthPlaceDist'),'জেলা নির্বাচন করুন')}
async function onDistrict(){const v=Number(val('birthPlaceDist'));setHidden('dist',v);setHidden('city',0);setHidden('union',0);setHidden('ward',0);setHidden('area',0);setHidden('locationId',0);clearSelect($('#birthPlaceCityCorpCantOrUpazila'),'উপজেলা / সিটি নির্বাচন করুন');clearSelect($('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন');clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v>0)await loadGeo(v,3,3,false,$('#birthPlaceCityCorpCantOrUpazila'),'উপজেলা / সিটি নির্বাচন করুন')}
async function onCity(){const el=$('#birthPlaceCityCorpCantOrUpazila');const v=Number(val('birthPlaceCityCorpCantOrUpazila'));const lvl=selectedLevel(el);setHidden('city',v);setHidden('cityLevel',lvl);setHidden('union',0);setHidden('ward',0);setHidden('area',0);setHidden('locationId',0);const unionRow=document.querySelector('.geo-union-row');const wardRow=document.querySelector('.geo-ward-row');clearSelect($('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন');clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v<=0)return;if(lvl===3){unionRow.classList.remove('hidden');wardRow.classList.remove('hidden');setHidden('wardKind','union');$('#birthPlacePaurasavaOrUnion').disabled=false;await loadGeo(v,4,5,false,$('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন')}else if(lvl===4||lvl===5){unionRow.classList.remove('hidden');wardRow.classList.remove('hidden');setHidden('wardKind','union');const opt=el.options[el.selectedIndex];const u=$('#birthPlacePaurasavaOrUnion');u.innerHTML='';const o=document.createElement('option');o.value=String(v);o.textContent=opt.textContent;o.dataset.nameEn=opt.dataset.nameEn||'';u.appendChild(o);setHidden('union',v);setHidden('locationId',v);await loadGeo(v,4,lvl,true,$('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন')}else if(lvl===7){unionRow.classList.add('hidden');wardRow.classList.add('hidden');setHidden('wardKind','city');setHidden('locationId',v)}else if(lvl===8){unionRow.classList.add('hidden');wardRow.classList.add('hidden');setHidden('wardKind','city');setHidden('locationId',v)}else{unionRow.classList.remove('hidden');wardRow.classList.remove('hidden');setHidden('wardKind','union');await loadGeo(v,4,5,false,$('#birthPlacePaurasavaOrUnion'),'ইউনিয়ন / পৌরসভা নির্বাচন করুন')}}
async function onUnion(){const v=Number(val('birthPlacePaurasavaOrUnion'));setHidden('union',v);setHidden('locationId',v);setHidden('ward',0);clearSelect($('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন');if(v>0){const lvl=Number(val('geoCityLevel'))||3;await loadGeo(v,4,lvl===4?4:5,true,$('#birthPlaceWardInPaurasavaOrUnion'),'ওয়ার্ড নির্বাচন করুন')}}
const officesData=<?php echo $ffOfficesJson !== false ? $ffOfficesJson : '[]'; ?>;
const voterAreas=[
{id:'101866',bn:'বাগবাড়ী',en:'Bagbari',ward:1},
{id:'101867',bn:'কুশারঘোপ',en:'Kusharghop',ward:1},
{id:'101868',bn:'চক সৈয়দপুর',en:'Chak Sayedpur',ward:1},
{id:'101869',bn:'জনার্দনপুর',en:'Jonardanpur',ward:1},
{id:'101871',bn:'মোকন্দপুর',en:'Mokondopur',ward:1},
{id:'101872',bn:'রাখালগাছী',en:'Rakhalgachi',ward:1},
{id:'101873',bn:'গবারপাড়া',en:'Gobarpara',ward:3},
{id:'101874',bn:'ছোট বালুয়া',en:'Choto Balua',ward:3},
{id:'101875',bn:'দীঘিরপাড়া',en:'Dighirpara',ward:2},
{id:'101893',bn:'দাউদপুর',en:'Daudpur',ward:2},
{id:'101894',bn:'আগাবরগাছা',en:'Agaborgacha',ward:2},
{id:'101895',bn:'কর্ণীপাড়া',en:'Kornipara',ward:2},
{id:'101870',bn:'পুরকায়েত',en:'Purkayet',ward:2},
{id:'101877',bn:'উত্তর আটকরিয়া',en:'Uttor Atkoria',ward:4},
{id:'101878',bn:'ঝিনারপাড়া',en:'Jhinarpara',ward:4},
{id:'101879',bn:'দক্ষিণ আটকরিয়া',en:'Dokkhin Atkoria',ward:5},
{id:'101880',bn:'বামুনিয়া',en:'Bamunia',ward:5},
{id:'101881',bn:'উত্তর দিঘলকান্দি',en:'Uttor Digholkandi',ward:6},
{id:'101882',bn:'বালুয়াপাড়া',en:'Baluapara',ward:6},
{id:'101883',bn:'হাড়িয়াকান্দি',en:'Hariakandi',ward:6},
{id:'101884',bn:'পাতিলাকুড়া',en:'Patilakura',ward:7},
{id:'101885',bn:'রশিদপুর',en:'Roshidpur',ward:7},
{id:'101886',bn:'রশিনাবাড়ী',en:'Roshinabari',ward:7},
{id:'101887',bn:'ধর্মকুল',en:'Dhormokul',ward:8},
{id:'101888',bn:'পুগলিয়া',en:'Puglia',ward:8},
{id:'101889',bn:'মহিষাবাড়ী',en:'Mohishabari',ward:8},
{id:'101890',bn:'নগরপাড়া',en:'Nogorpara',ward:9},
{id:'101891',bn:'বড় বালুয়া',en:'Boro Balua',ward:9},
{id:'101892',bn:'সমজাতাইড়',en:'Somjatair',ward:9}
];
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
function resetVerifiedForOfficeChange(msg){if(!verified)return;verified=false;verifiedPhone='';const vs=$('#verifyStatus');if(vs){vs.className='status';vs.querySelector('b').textContent='হয়নি'}const sb=$('#submitBtn');if(sb)sb.disabled=true;const sh=$('#submitHint');if(sh)sh.textContent='আগে মোবাইল নম্বর যাচাই করুন';const ob=$('#otpBox');if(ob)ob.classList.add('hidden');const oi=$('#otp');if(oi)oi.value='';toast(msg||'অফিস বদলানো হয়েছে — আবার ওটিপি যাচাই করুন',true)}
function applyOffice(opts){opts=opts||{};const sel=$('#officeSelect');const o=officeById(sel?sel.value:val('geoUnion'));if(!o)return;setHidden('union',o.id);setHidden('locationId',o.id);const gn=document.getElementById('geoUnionName');if(gn)gn.value=o.bn;const ge=document.getElementById('geoUnionNameEn');if(ge)ge.value=o.en;const u=$('#birthPlacePaurasavaOrUnion');if(u){u.innerHTML='';const op=document.createElement('option');op.value=String(o.id);op.textContent=o.bn;op.dataset.level=String(o.level);op.dataset.nameEn=o.en;u.appendChild(op)}const t=$('#officeTitle');if(t)t.textContent=officeLabel(o);const sub=$('#officeSub');if(sub)sub.textContent=o.bn+', সোনাতলা, বগুড়া, রাজশাহী';buildWardOptions();applyVillageMode();syncGeoNames();updateReview();if(opts.save){resetVerifiedForOfficeChange();post('set_default_office',{office:o.id}).then(function(){toast('ডিফল্ট কার্যালয় সংরক্ষিত হয়েছে')}).catch(function(e){toast(e.message,true)})}scheduleDraft()}
$('#officeSelect').addEventListener('change',function(){applyOffice({save:true})});
let applicantDirty=false;let applicantSavePromise=null;
function applicantPayload(){return {applicantName:val('applicantName'),applicantBrn:enDigits(val('applicantBrn')).replace(/\D/g,''),applicantDob:dobValue('applicantDob')||val('applicantDob')}}
function saveApplicantDefault(){if(applicantDirty){applicantDirty=false;const p=post('set_default_applicant',applicantPayload()).then(function(){toast('ডিফল্ট আবেদনকারী সংরক্ষিত হয়েছে')}).catch(function(e){applicantDirty=true;throw e});applicantSavePromise=p;p.then(function(){if(applicantSavePromise===p)applicantSavePromise=null},function(){if(applicantSavePromise===p)applicantSavePromise=null});return p}return applicantSavePromise||Promise.resolve()}
function markApplicantChanged(){applicantDirty=true;resetVerifiedForOfficeChange('আবেদনকারী বদলানো হয়েছে — আবার ওটিপি যাচাই করুন')}
['applicantName','applicantBrn','applicantDob'].forEach(function(id){const e=document.getElementById(id);if(!e)return;e.addEventListener('input',markApplicantChanged);e.addEventListener('change',function(){saveApplicantDefault().catch(function(err){toast(err.message,true)})});e.addEventListener('blur',function(){saveApplicantDefault().catch(function(err){toast(err.message,true)})})});
['manualVillageBn','manualVillageEn','manualPostBn','manualPostEn'].forEach(function(id){const e=document.getElementById(id);if(e)e.addEventListener('input',function(){syncManualAddress();updateReview()})});
function setCustomVillage(on,clear){const bn=$('#birthPlaceVilAreaTownBn');const en=$('#birthPlaceVilAreaTownEn');if(!bn||!en)return;const hb=document.querySelector('input[name="birthPlaceVilAreaTownBn"]');const he=document.querySelector('input[name="birthPlaceVilAreaTownEn"]');const lb=bn.closest('label');const le=en.closest('label');if(on){if(lb)lb.classList.remove('hidden');if(le)le.classList.remove('hidden');bn.disabled=false;en.disabled=false;if(clear){bn.value='';en.value='';if(hb)hb.value='';if(he)he.value='';bn.placeholder='গ্রাম/পাড়া/মহল্লার নাম (বাংলা)';en.placeholder='Village/area name (English)'}}else{if(lb)lb.classList.add('hidden');if(le)le.classList.add('hidden');bn.disabled=true;en.disabled=true;bn.value='ডাকঘরঃ';en.value='Post:';if(hb)hb.value='ডাকঘরঃ';if(he)he.value='Post:'}}
function resetVoterAreaFields(){const bn=$('#birthPlaceHouseRoadBn');const en=$('#birthPlaceHouseRoadEn');if(bn)bn.value='গ্রামঃ ';if(en)en.value='Village: ';setCustomVillage(false);const s=$('#voterArea');if(s)s.dataset.applied=''}
function fillVoterAreas(){const s=$('#voterArea');if(!s)return;if(!isBaluaOffice()){s.disabled=true;return}const w=selectedWardNo();clearSelect(s,w?'এলাকা নির্বাচন করুন':'আগে ওয়ার্ড নির্বাচন করুন');s.disabled=!w;if(!w)return;voterAreas.filter(function(a){return a.ward===w}).forEach(function(a){const o=document.createElement('option');o.value=a.id;o.textContent=a.bn;o.dataset.bn=a.bn;o.dataset.en=a.en;s.appendChild(o)});const o=document.createElement('option');o.value='__other';o.textContent='অন্যান্য (নিজে লিখুন)';s.appendChild(o)}
function onWardVoterChange(){if(!isBaluaOffice()){syncManualAddress();return}const s=$('#voterArea');if(s&&s.dataset.applied==='1')resetVoterAreaFields();fillVoterAreas()}
function applyVoterArea(){const s=$('#voterArea');const o=s&&s.options[s.selectedIndex];if(!o||!o.value){if(s&&s.dataset.applied==='1')resetVoterAreaFields();return}if(o.value==='__other'){const hb=$('#birthPlaceHouseRoadBn');const he=$('#birthPlaceHouseRoadEn');if(hb)hb.value='গ্রামঃ ';if(he)he.value='Village: ';setCustomVillage(true,true);s.dataset.applied='1';const inp=$('#birthPlaceVilAreaTownBn');if(inp)try{inp.focus({preventScroll:true})}catch(e){}return}setCustomVillage(false);const bn=$('#birthPlaceHouseRoadBn');const en=$('#birthPlaceHouseRoadEn');if(bn)bn.value='গ্রামঃ '+o.dataset.bn;if(en)en.value='Village: '+o.dataset.en;s.dataset.applied='1'}
$('#birthPlaceDiv').addEventListener('change',onDivision);
$('#birthPlaceDist').addEventListener('change',onDistrict);
$('#birthPlaceCityCorpCantOrUpazila').addEventListener('change',onCity);
$('#birthPlacePaurasavaOrUnion').addEventListener('change',onUnion);
$('#birthPlaceWardInPaurasavaOrUnion').addEventListener('change',function(){setHidden('ward',Number(val('birthPlaceWardInPaurasavaOrUnion')))});
$('#birthPlaceWardInPaurasavaOrUnion').addEventListener('change',onWardVoterChange);
$('#voterArea').addEventListener('change',applyVoterArea);
['birthPlaceDiv','birthPlaceDist','birthPlaceCityCorpCantOrUpazila','birthPlacePaurasavaOrUnion','birthPlaceWardInPaurasavaOrUnion'].forEach(function(id){const el=document.getElementById(id);if(el)el.addEventListener('change',function(){setTimeout(syncGeoNames,0)})});
['birthPlaceVilAreaTownBn','birthPlaceVilAreaTownEn'].forEach(function(id){const el=document.getElementById(id);const h=document.querySelector('input[name="'+id+'"]');if(el&&h)el.addEventListener('input',function(){h.value=el.value})});

function setBusy(btn,on){if(!btn)return;btn.disabled=on;if(on){btn.dataset.old=btn.textContent;btn.textContent='অপেক্ষা করুন…'}else if(btn.dataset.old){btn.textContent=btn.dataset.old}}
function otpNames(){return {'personInfoForBirth.personNameBn':fullName('personFirstBn','personLastBn'),'personInfoForBirth.personNameEn':fullName('personFirstEn','personLastEn'),'personInfoForBirth.father.personNameBn':val('fatherNameBn'),'personInfoForBirth.father.personNameEn':val('fatherNameEn'),'personInfoForBirth.mother.personNameBn':val('motherNameBn'),'personInfoForBirth.mother.personNameEn':val('motherNameEn')}}
function otpPayload(){return {phone:val('phone'),email:val('email'),relation:val('relationWithApplicant'),applicantName:val('applicantName'),applicantBrn:val('applicantBrn'),applicantDob:val('applicantDob'),officeAddressType:'BIRTHPLACE',geoLocationId:Number(val('geoLocationId')),geoCity:Number(val('geoCity')),geoUnion:Number(val('geoUnion')),geoWard:Number(val('geoWard')),names:otpNames()}}
let verified=<?php echo $ffVerified ? 'true' : 'false'; ?>;
let verifiedLocation=<?php echo (int)($ffState['verified_location'] ?? 0); ?>;
let verifiedPhone=<?php echo json_encode((string)preg_replace('/\D+/', '', (string)($ffState['otp_phone'] ?? ''))); ?>;
if(verified){const vs=$('#verifyStatus');vs.className='status ok';vs.querySelector('b').textContent='যাচাই হয়েছে';$('#submitBtn').disabled=false;$('#submitHint').textContent='ওটিপি যাচাই হয়েছে — এখন আবেদন জমা দিন'}
function requireBasic(){if(!bootReady){toast('BDRIS সেশন প্রস্তুত নয়, পেজ রিফ্রেশ করুন',true);return false}if(!fullName('personFirstEn','personLastEn')||!fullName('personFirstBn','personLastBn')){toast('শিশুর নাম আগে দিন',true);return false}if(!/^\d{11}$/.test(enDigits(val('phone')).replace(/\D/g,''))){toast('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন',true);return false}if(!val('relationWithApplicant')||!val('applicantName')){toast('আবেদনকারীর তথ্য দিন',true);return false}return true}
$('#sendOtpBtn').addEventListener('click',async function(){if(!requireBasic())return;const b=this;setBusy(b,true);try{await saveApplicantDefault();const j=await post('send_otp',otpPayload());toast(j.message||'ওটিপি পাঠানো হয়েছে');$('#otpBox').classList.remove('hidden');const oe=$('#otp');if(oe)try{oe.focus({preventScroll:true})}catch(e){}$('#verifyStatus').className='status';$('#verifyStatus').querySelector('b').textContent='ওটিপি পাঠানো হয়েছে'}catch(e){toast(e.message,true)}finally{setBusy(b,false)}});
$('#verifyOtpBtn').addEventListener('click',async function(){const code=enDigits(val('otp')).replace(/\D/g,'');if(code.length<4){toast('ওটিপি কোড দিন',true);return}const b=this;setBusy(b,true);try{await saveApplicantDefault();const p=otpPayload();p.otp=code;const j=await post('verify_otp',p);verified=true;verifiedLocation=Number(val('geoLocationId'))||0;verifiedPhone=enDigits(val('phone')).replace(/\D/g,'');toast(j.message||'যাচাই হয়েছে');$('#verifyStatus').className='status ok';$('#verifyStatus').querySelector('b').textContent='যাচাই হয়েছে';$('#submitBtn').disabled=false;$('#submitHint').textContent='ওটিপি যাচাই হয়েছে — এখন আবেদন জমা দিন'}catch(e){toast(e.message,true)}finally{setBusy(b,false)}});

$('#uploadBtn').addEventListener('click',function(){if(!bootReady){toast('BDRIS সেশন প্রস্তুত নয়, পেজ রিফ্রেশ করুন',true);return}const type=val('attachmentType');if(!type){toast('আগে জন্ম তারিখ দিন',true);return}if(uploaded.some(function(a){return Number(a.type)===Number(type)})){toast('এই ধরনের সংযুক্তি আগেই আছে, মুছে আবার চেষ্টা করুন',true);return}$('#fileInput').click()});
$('#fileInput').addEventListener('change',async function(){const f=this.files&&this.files[0];if(!f)return;const okType=['image/jpeg','image/png','application/pdf'].indexOf(f.type)>=0||/\.(jpe?g|png|pdf)$/i.test(String(f.name||''));if(!okType){toast('শুধু JPG, PNG বা PDF ফাইল দিন',true);this.value='';return}if(f.size>UPLOAD_MAX){toast('ফাইলের আকার সর্বোচ্চ '+UPLOAD_MAX_LABEL+' মেগাবাইটের মধ্যে হতে হবে',true);this.value='';return}const sel=$('#attachmentType');const o=sel.options[sel.selectedIndex];const type=Number(sel.value);const typeName=o?o.textContent:'';const b=$('#uploadBtn');setBusy(b,true);uploadProg('determinate',0,f.size);let ok=false;try{const j=await uploadXhr(f,type,typeName,function(loaded,total){uploadProg('determinate',loaded,total)});uploaded.length=0;j.items.forEach(function(x){uploaded.push(x)});renderFiles();updateTypeHint();updateReview();ok=true;uploadProg('done');toast('সংযুক্তি যোগ হয়েছে')}catch(e){toast(e.message,true)}finally{$('#fileInput').value='';setBusy(b,false);if(ok)setTimeout(hideUploadProg,900);else hideUploadProg()}});

const appForm=$('#appForm');
function setText(id,v){const e=document.getElementById(id);if(e)e.textContent=String(v||'').trim()||'—'}
const BD_FACES={
 MALE:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.4"/><path d="M4.2 11.1a8.4 8.4 0 0 1 15.6 0l-2 .4a6.5 6.5 0 0 0-11.6 0z" fill="currentColor" stroke="none"/><path d="M9.2 13.4h.01M14.8 13.4h.01"/><path d="M9.3 16.2c.8.8 1.7 1.2 2.7 1.2s1.9-.4 2.7-1.2"/></svg>',
 FEMALE:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.4"/><path d="M4.2 11.1a8.4 8.4 0 0 1 15.6 0l-2 .4a6.5 6.5 0 0 0-11.6 0z" fill="currentColor" stroke="none"/><path d="M4.9 10.8c-.5 2.9-.4 5.9.3 8.6M19.1 10.8c.5 2.9.4 5.9-.3 8.6"/><path d="M9.2 13.4h.01M14.8 13.4h.01"/><path d="M9.3 16.2c.8.8 1.7 1.2 2.7 1.2s1.9-.4 2.7-1.2"/></svg>',
 THIRD_GENDER:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.4"/><path d="M9.2 13.2h.01M14.8 13.2h.01"/><path d="M9.5 16.4h5"/></svg>'
};
function updateReview(){
 setText('rvNameBn',fullName('personFirstBn','personLastBn'));
 setText('rvNameEn',fullName('personFirstEn','personLastEn'));
 setText('rvDob',enDigits(val('dob')));
 const g=$('#gender');const gv=g?g.value:'';
 setText('rvGenderText',g&&gv?g.options[g.selectedIndex].textContent:'');
 const gi=$('#rvGenderIcon');if(gi)gi.innerHTML=gv?(BD_FACES[gv]||''):'';
 setText('rvFatherBn',val('fatherNameBn'));
 setText('rvFatherEn',val('fatherNameEn'));
 setText('rvMotherBn',val('motherNameBn'));
 setText('rvMotherEn',val('motherNameEn'));
}
function clearFormError(){if(window.ffCloseErrPop)window.ffCloseErrPop()}
function showFormError(msg,quiet){window.__popMsgAt={msg:msg,at:Date.now()};if(window.ffShowErrPop){window.ffShowErrPop(msg)}else{toast(msg,true)}}
function clearFieldErrors(){$$('.field-err').forEach(function(n){n.remove()});$$('.is-invalid').forEach(function(n){n.classList.remove('is-invalid');n.removeAttribute('aria-invalid')})}
function showFieldErrors(errors,fields){
 clearFieldErrors();
 const list=Array.isArray(errors)?errors:[];const map=Array.isArray(fields)?fields:[];let first=null;const seen={};
 list.forEach(function(msg,i){
  const id=map[i]||'';if(!id||seen[id])return;const el=document.getElementById(id);if(!el)return;
  seen[id]=true;
  el.classList.add('is-invalid');el.setAttribute('aria-invalid','true');
  const n=document.createElement('small');n.className='field-err';n.dataset.for=id;n.textContent=msg;
  const host=el.closest('.input-group')||el;
  host.insertAdjacentElement('afterend',n);
  if(!first)first=el;
 });
 if(first){try{first.focus({preventScroll:true})}catch(e){}}
}
function clearFieldError(el){if(!el||!el.id)return;const n=document.querySelector('.field-err[data-for="'+el.id+'"]');if(n)n.remove();el.classList.remove('is-invalid');el.removeAttribute('aria-invalid')}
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
// registered for them on purpose.
let bdConfirmCb=null;
function openBdConfirm(cb){
 const pop=$('#bdConfirmPop');if(!pop){cb();return}
 bdConfirmCb=cb;
 const grid=$('#reviewGrid');const host=$('#bdConfirmReview');
 if(grid&&host){host.innerHTML='';const clone=grid.cloneNode(true);clone.removeAttribute('id');clone.querySelectorAll('[id]').forEach(function(n){n.removeAttribute('id')});host.appendChild(clone)}
 pop.hidden=false;document.body.style.overflow='hidden';
 const go=$('#bdConfirmGo');if(go)go.focus();
}
function closeBdConfirm(){const pop=$('#bdConfirmPop');if(pop)pop.hidden=true;document.body.style.overflow=''}
$('#bdConfirmBack').addEventListener('click',function(){bdConfirmCb=null;closeBdConfirm()});
$('#bdConfirmGo').addEventListener('click',function(){const cb=bdConfirmCb;bdConfirmCb=null;closeBdConfirm();if(cb)cb()});
function showBdFail(msg,debug){
 const pop=$('#bdFailPop');if(!pop){showFormError(msg);return}
 const m=$('#bdFailMsg');if(m)m.textContent=msg;
 const d=$('#bdFailDebug');const pre=$('#bdFailDebugText');
 if(d&&pre){if(debug){pre.textContent=debug;d.hidden=false;d.open=false}else{d.hidden=true;pre.textContent=''}}
 pop.hidden=false;document.body.style.overflow='hidden';
 const b=$('#bdFailBack');if(b)b.focus();
}
function closeBdFail(){const pop=$('#bdFailPop');if(pop)pop.hidden=true;document.body.style.overflow=''}
$('#bdFailBack').addEventListener('click',closeBdFail);
appForm.addEventListener('submit',function(e){
 e.preventDefault();
 if(!verified){toast('আগে মোবাইল নম্বর যাচাই করুন',true);return}
 if(verifiedPhone&&verifiedPhone!==enDigits(val('phone')).replace(/\D/g,'')){toast('নম্বর বদলেছে, আবার ওটিপি যাচাই করুন',true);return}
 if(!uploaded.length){toast('প্রয়োজনীয় সংযুক্তি দিন',true);return}
 const sel=$('#attachmentType');const ids=Array.from(sel.options).filter(function(o){return o.value}).map(function(o){return Number(o.value)});const have=uploaded.map(function(a){return Number(a.type)});
 if(ids.some(function(id){return have.indexOf(id)<0})){toast('প্রতিটি প্রয়োজনীয় সংযুক্তি যোগ করুন',true);return}
 if(!appForm.checkValidity()){appForm.reportValidity();return}
 // All validations passed — the redesign's double-check popup
 // comes first; the original submit flow below runs unchanged
 // only after the user confirms there.
 openBdConfirm(function(){
 clearFormError();clearFieldErrors();hideSubmitBoxes();
 const b=$('#submitBtn');setBusy(b,true);b.classList.add('btn-busy');
 let netTries=0;
 const send=function(){
  const fd=new FormData(appForm);fd.set('submitKey',submitKey);
  fetch(api('submit'),{method:'POST',headers:{'Accept':'application/json'},body:fd})
  .then(function(r){return r.json().catch(function(){if(isSessionExpired(r)){const se=new Error(SESSION_EXPIRED_MSG);se.server=true;se.sessionExpired=true;throw se}throw new Error('সার্ভার থেকে সঠিক উত্তর আসেনি')}).then(function(j){if(!r.ok||!j||!j.ok){const err=new Error((j&&(j.message||j.error))||'আবেদন জমা হয়নি');err.payload=j;err.server=true;throw err}return j})})
  .then(function(j){
   setBusy(b,false);b.classList.remove('btn-busy');
   draftOff=true;draftDirty=false;dropDraft();hideDraftBar();
   newSubmitKey();
   showSubmitSuccess(j);
   b.disabled=true;const sh=$('#submitHint');if(sh)sh.textContent='আবেদন জমা হয়েছে';
  })
  .catch(function(err){
   // No JSON answer from the server (network failure): the request
   // may or may not have been processed. Retry with the SAME submit
   // key — the server-side idempotency guard makes this safe.
   if(!err.server&&netTries<2){netTries++;send();return}
   setBusy(b,false);b.classList.remove('btn-busy');
   if(err&&err.sessionExpired){showFormError(SESSION_EXPIRED_MSG);return}
   const p=(err&&err.payload)||{};const hasFields=Array.isArray(p.errors)&&p.errors.length>0;
   if(hasFields)showFieldErrors(p.errors,p.fields);
   showBdFail(p.message||err.message||'আবেদন জমা হয়নি',typeof p.debug==='string'?p.debug:'');
  });
 };
 send();
 });
});

const DRAFT_KEY='bdrisBirthDraftV1';
const draftFields=['personFirstBn','personLastBn','personFirstEn','personLastEn','dob','gender','thChild','nid','fatherUbrn','fatherDob','fatherNameBn','fatherNameEn','motherUbrn','motherDob','motherNameBn','motherNameEn','officeSelect','birthPlaceWardInPaurasavaOrUnion','voterArea','manualVillageBn','manualVillageEn','manualPostBn','manualPostEn','phone','email'];
let draftDirty=false;let draftOff=false;
function draftHasData(d){return !!(d&&d.fields&&Object.keys(d.fields).some(function(k){return String(d.fields[k]||'').trim()!==''}))}
function readDraft(){try{const raw=localStorage.getItem(DRAFT_KEY);if(!raw)return null;const d=JSON.parse(raw);return d&&d.fields?d:null}catch(e){return null}}
function dropDraft(){try{localStorage.removeItem(DRAFT_KEY)}catch(e){}}
const BD_CHIP_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
const BD_CHIP_SYNC='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>';
let bdChipTimer=0;
function bdSaveChip(state){
 const chip=$('#autosaveChip');if(!chip)return;
 const ic=$('#autosaveChipIcon');const tx=$('#autosaveChipText');
 chip.classList.remove('is-saving','is-saved');
 clearTimeout(bdChipTimer);
 if(state==='saving'){chip.classList.add('is-saving');if(ic)ic.innerHTML=BD_CHIP_SYNC;if(tx)tx.textContent='সেভ হচ্ছে…'}
 else if(state==='saved'){chip.classList.add('is-saved');if(ic)ic.innerHTML=BD_CHIP_CHECK;if(tx)tx.textContent='অটো-সেভ হয়েছে';bdChipTimer=setTimeout(function(){bdSaveChip('idle')},4000)}
 else{if(ic)ic.innerHTML=BD_CHIP_CHECK;if(tx)tx.textContent='অটো-সেভ চালু'}
}
function saveDraft(){if(draftOff)return;try{const f={};draftFields.forEach(function(id){const e=document.getElementById(id);if(e&&!e.disabled)f[id]=e.value});const d={v:1,at:Date.now(),fields:f};if(draftHasData(d)){bdSaveChip('saving');localStorage.setItem(DRAFT_KEY,JSON.stringify(d));setTimeout(function(){bdSaveChip('saved')},450)}else{dropDraft();bdSaveChip('idle')}}catch(e){}}
function scheduleDraft(){draftDirty=true}
setInterval(function(){if(draftDirty&&!draftOff){draftDirty=false;saveDraft()}},1000);
window.addEventListener('pagehide',function(){if(draftDirty&&!draftOff)saveDraft()});
function hideDraftBar(){const b=$('#draftBar');if(b)b.classList.add('hidden')}
function draftStamp(ms){try{return new Date(Number(ms)||Date.now()).toLocaleString('bn-BD',{dateStyle:'short',timeStyle:'short'})}catch(e){return new Date(Number(ms)||Date.now()).toLocaleString()}}
function showDraftBar(d){const b=$('#draftBar');if(!b)return;const t=$('#draftTime');if(t)t.textContent=draftStamp(d.at);b.classList.remove('hidden')}
function applyDraft(d){
 const f=(d&&d.fields)||{};
 draftFields.forEach(function(id){if(id==='voterArea'||id==='birthPlaceWardInPaurasavaOrUnion'||id==='officeSelect'||id==='manualVillageBn'||id==='manualVillageEn'||id==='manualPostBn'||id==='manualPostEn')return;const e=document.getElementById(id);if(e&&(id in f))e.value=f[id]});
 const os=$('#officeSelect');
 if(os&&f['officeSelect']){os.value=f['officeSelect'];if(os.value===String(f['officeSelect']))applyOffice()}
 ['manualVillageBn','manualVillageEn','manualPostBn','manualPostEn'].forEach(function(id){const e=document.getElementById(id);if(e&&(id in f))e.value=f[id]});
 syncManualAddress();
 const ws=$('#birthPlaceWardInPaurasavaOrUnion');const w=f['birthPlaceWardInPaurasavaOrUnion']||'';
 if(ws&&w){ws.value=w;if(ws.value===w)ws.dispatchEvent(new Event('change'));else fillVoterAreas()}else{fillVoterAreas()}
 const vs=$('#voterArea');const va=f['voterArea']||'';
 if(vs&&va){vs.value=va;if(vs.value===va)vs.dispatchEvent(new Event('change'))}
 toggleVerifyButtons();updateNames();updateReview();showDraftBar(d);
 if(val('dob')){clearTimeout(typeTimer);loadTypes()}
 toast('খসড়া পুনরুদ্ধার হয়েছে');
}
function clearDraft(ask){if(ask&&!window.confirm('সংরক্ষিত খসড়া মুছে ফেলবেন?'))return;dropDraft();hideDraftBar();toast('খসড়া মুছে ফেলা হয়েছে')}
$('#discardDraftBtn').addEventListener('click',function(){clearDraft(false)});
$('#clearDraftBtn').addEventListener('click',function(){clearDraft(true)});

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
</script>

<script>
(function(){
var relayAllBtn=document.getElementById('relayAllBtn');
var sModal=document.getElementById('relaySessionModal');
if(!relayAllBtn||!sModal)return;
var ICO_CHECK_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
function wireCopy(btn,getText){
  if(!btn)return;
  var orig=btn.innerHTML,lock=false;
  btn.addEventListener('click',async function(){
    var text=getText();
    if(!text||lock)return;
    lock=true;
    var ok=false;
    try{await navigator.clipboard.writeText(text);ok=true}
    catch(e){
      try{var ta=document.createElement('textarea');ta.value=text;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();ok=document.execCommand('copy');ta.remove()}catch(e2){}
    }
    if(ok){
      btn.innerHTML=ICO_CHECK_SM+'<span>কপি হয়েছে</span>';btn.classList.add('copied');
      setTimeout(function(){btn.innerHTML=orig;btn.classList.remove('copied');lock=false},2500);
    }else{
      lock=false;toast('কপি করা যায়নি — লিংকটি চেপে ধরে সিলেক্ট করে কপি করুন',true);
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
var sTimer=null,sCountTimer=null,sToken=null,sDeadline=0,sBusy=false,sUrl='';
wireCopy(sCopyBtn,function(){return sUrl});
var ICO_CLOCK_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
var ICO_UP_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>';
function sStopTimers(){if(sTimer){clearInterval(sTimer);sTimer=null}if(sCountTimer){clearInterval(sCountTimer);sCountTimer=null}}
function sCloseModal(){sStopTimers();sModal.classList.add('hidden');sToken=null;sUrl=''}
function sTickCount(){sCount.textContent=fmtLeft(sDeadline-Date.now());if(Date.now()>sDeadline){sStopTimers();sStatus.textContent='মেয়াদ শেষ';sRetry.classList.remove('hidden')}}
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
      sStatus.textContent=relayBn(j.done||0)+'/'+relayBn(j.total||0)+'টি এসেছে';sStatus.classList.add('relay-ok');
      toast('ফোন থেকে সব ছবি এসেছে');
      setTimeout(sCloseModal,1200);
    }else if(j.relay==='expired'){
      sStopTimers();sStatus.textContent='মেয়াদ শেষ';sRetry.classList.remove('hidden');
    }else{
      sStatus.textContent=relayBn(j.done||0)+'/'+relayBn(j.total||0)+'টি এসেছে';
    }
  }catch(e){/* transient poll errors are ignored; the next tick retries */}
  sBusy=false;
}
async function startSessRelay(){
  var missing=(typeof missingTypes==='function')?missingTypes():[];
  if(!missing.length){toast('সব সংযুক্তি ইতিমধ্যে যোগ হয়েছে',true);return}
  sStopTimers();sToken=null;sUrl='';
  sModal.classList.remove('hidden');
  sQr.innerHTML='';sSlots.innerHTML='';sStatus.classList.remove('relay-ok');sStatus.textContent='তৈরি হচ্ছে…';
  sRetry.classList.add('hidden');sCount.textContent='১০:০০';
  if(sLinkRow)sLinkRow.classList.add('hidden');
  try{
    var r=await fetch('relay.php?action=create_session',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({slots:missing.map(function(t){return {type:t.id,typeName:t.name}})})});
    var j=null;try{j=await r.json()}catch(e){}
    if(!j&&(r.redirected||/login/i.test(String(r.url||''))))throw new Error('সেশন শেষ হয়ে গেছে — আবার লগইন করুন');
    if(!r.ok||!j||!j.ok)throw new Error((j&&j.message)||'QR কোড তৈরি করা যায়নি');
    sToken=j.token;
    sUrl=j.url||'';
    if(sLinkRow&&sUrl){sLinkText.textContent=sUrl;sLinkRow.classList.remove('hidden')}
    sQr.innerHTML=j.qr_svg||'';
    renderSessSlots(j.slots||missing.map(function(t){return {type:t.id,name:t.name,status:'pending'}}));
    sDeadline=Date.now()+((Number(j.ttl)||600)*1000);
    sStatus.textContent='০/'+relayBn((j.slots||[]).length||missing.length)+'টি এসেছে';
    sCountTimer=setInterval(sTickCount,500);sTickCount();
    sTimer=setInterval(sPoll,2000);sPoll();
  }catch(e){
    sStatus.textContent=e.message;sRetry.classList.remove('hidden');
  }
}
relayAllBtn.addEventListener('click',startSessRelay);
sRetry.addEventListener('click',function(){sRetry.classList.add('hidden');startSessRelay()});
sClose.addEventListener('click',sCloseModal);
sModal.addEventListener('click',function(e){if(e.target===sModal)sCloseModal()});
})();
</script>
<?php ff_page_close(); ?>
