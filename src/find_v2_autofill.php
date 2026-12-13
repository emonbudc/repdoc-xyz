<?php
/**
 * জন্ম সার্চ V2 অটোফিল + জন্ম ফর্ম লোকাল সার্চ (owner, 2026-12-13).
 *
 * Two features share the private Balua birth-record dataset
 * (love/brn-search-v2/brn.db, read-only):
 *
 * 1. Search V2 (admin-only) → প্রতিলিপি V1/V2 autofill via a one-time
 *    server token (15 min, hash stored, single-use, admin-only on
 *    create AND redeem). No personal data in the URL.
 * 2. Birth form father/mother "লোকাল সার্চ": exact 17-digit BRN
 *    lookup, ONLY for Balua-union users (entrepreneur or admin),
 *    checked server-side. Returns name bn/en + dob + brn only —
 *    never address/ward/office/JSON. Search V2 stays admin-only.
 *
 * Pure helpers (ls_*) have no bootstrap dependency so they can be
 * unit-tested from CLI with fictional fixtures.
 */

if (!defined('LS_DATA_DIR')) {
    define('LS_DATA_DIR', dirname(__DIR__) . '/love/brn-search-v2');
}

/** Bengali digits → English digits, then strip everything non-digit
 *  (spaces/dashes from paste). Returns digits only. */
function ls_normalize_brn(string $v): string
{
    $v = strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    return preg_replace('/\D+/', '', $v) ?? '';
}

/** Mask a BRN for audit logs: keep only the last 4 digits. */
function ls_mask_brn(string $brn): string
{
    $d = ls_normalize_brn($brn);
    return strlen($d) <= 4 ? '****' : str_repeat('*', strlen($d) - 4) . substr($d, -4);
}

/**
 * Does a free-text place field name the expected place (Bangla or
 * English variant)? Substring match on normalised text, so
 * "০২নং বালুয়া ইউনিয়ন পরিষদ" / "Balua Union Parishad" both match.
 */
function ls_place_matches(string $value, array $variants): bool
{
    $v = mb_strtolower(trim($value), 'UTF-8');
    if ($v === '') {
        return false;
    }
    foreach ($variants as $variant) {
        if (mb_strpos($v, mb_strtolower($variant, 'UTF-8')) !== false) {
            return true;
        }
    }
    return false;
}

function ls_is_balua_union(string $value): bool
{
    return ls_place_matches($value, ['বালুয়া', 'balua']);
}

function ls_is_sonatola(string $value): bool
{
    return ls_place_matches($value, ['সোনাতলা', 'sonatola', 'sonatala']);
}

function ls_is_bogura(string $value): bool
{
    return ls_place_matches($value, ['বগুড়া', 'bogura', 'bogra']);
}

/**
 * Pure Balua-eligibility decision (unit-testable).
 *
 * $user:   ['status' => ..., 'email' => ...]
 * $office: office_profiles row or null (office_name[/_en],
 *          upazila[/_en], district[/_en])
 * $apps:   entrepreneur_apps rows for the same email
 *          (union_parishad, upazila, district, status)
 *
 * Eligible = site admin (role=admin — Search V2's full dataset is
 * already admin-only, local search is a subset; admin accounts may
 * have no office profile / entrepreneur row of their own, owner
 * bug report 2026-12-13) OR approved account AND (office profile
 * is Balua union, Sonatola, Bogura — each field matched in Bangla
 * or English) OR (an approved entrepreneur application for the
 * same email names Balua union). Non-admins stay Balua-only.
 */
function ls_balua_eligible_from(array $user, ?array $office, array $apps): bool
{
    if (($user['role'] ?? '') === 'admin') {
        return true;
    }
    if (($user['status'] ?? '') !== 'approved') {
        return false;
    }
    if (is_array($office)) {
        $unionOk = ls_is_balua_union((string)($office['office_name'] ?? ''))
            || ls_is_balua_union((string)($office['office_name_en'] ?? ''));
        $upazilaOk = ls_is_sonatola((string)($office['upazila'] ?? ''))
            || ls_is_sonatola((string)($office['upazila_en'] ?? ''));
        $districtOk = ls_is_bogura((string)($office['district'] ?? ''))
            || ls_is_bogura((string)($office['district_en'] ?? ''));
        if ($unionOk && $upazilaOk && $districtOk) {
            return true;
        }
    }
    foreach ($apps as $app) {
        if (!is_array($app) || ($app['status'] ?? '') !== 'approved') {
            continue;
        }
        if (ls_is_balua_union((string)($app['union_parishad'] ?? ''))) {
            return true;
        }
    }
    return false;
}

/**
 * Token state decision (unit-testable): given a token row (or null)
 * and the current timestamp, return 'ok' | 'not_found' | 'used' |
 * 'expired'. Redeem additionally marks used_at atomically.
 */
function ls_token_state(?array $row, int $now): string
{
    if (!is_array($row) || $row === []) {
        return 'not_found';
    }
    if (!empty($row['used_at'])) {
        return 'used';
    }
    $expires = strtotime((string)($row['expires_at'] ?? ''));
    if ($expires === false || $expires < $now) {
        return 'expired';
    }
    return 'ok';
}

/** DD/MM/YYYY (dataset format) → YYYY-MM-DD, '' when unparseable. */
function ls_dob_iso(string $v): string
{
    $v = strtr(trim($v), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $v, $m)) {
        return $m[3] . '-' . $m[2] . '-' . $m[1];
    }
    if (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', trim($v), $m)) {
        return trim($v);
    }
    return '';
}

/** Open the private record DB read-only; null when missing. */
function ls_open_db(?string $dir = null): ?PDO
{
    $dir = $dir ?? LS_DATA_DIR;
    $path = is_file($dir . '/brn.db') ? $dir . '/brn.db' : $dir . '/brn.sqlite';
    if (!is_file($path)) {
        return null;
    }
    try {
        $pdo = new PDO('sqlite:file:' . $path . '?mode=ro', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA query_only = ON');
        return $pdo;
    } catch (Throwable $e) {
        error_log('local-search: cannot open record db: ' . $e->getMessage());
        return null;
    }
}

/**
 * Exact-BRN lookup for the birth-form local search. Returns ONLY
 * name_bn, name_en, dob, gender (gender is used server-side for the
 * mismatch warning and is not sent to the client as record data —
 * the endpoint converts it to a warning flag), or null.
 */
function ls_lookup_parent(string $brn, ?PDO $pdo = null): ?array
{
    $pdo = $pdo ?? ls_open_db();
    if ($pdo === null) {
        return null;
    }
    $st = $pdo->prepare('SELECT ubrn, name_bn, name_en, dob, gender FROM records WHERE ubrn = ? LIMIT 1');
    $st->execute([$brn]);
    $row = $st->fetch();
    return is_array($row) ? $row : null;
}

/** Full record row for the প্রতিলিপি autofill payload (admin-only). */
function ls_lookup_record(string $brn, ?PDO $pdo = null): ?array
{
    $pdo = $pdo ?? ls_open_db();
    if ($pdo === null) {
        return null;
    }
    $st = $pdo->prepare(
        'SELECT ubrn, name_bn, name_en, father_bn, father_en, mother_bn, mother_en,'
        . ' dob, gender, full_perm_addr_bn, full_perm_addr_en, office_name,'
        . ' office_addr_en, reg_date FROM records WHERE ubrn = ? LIMIT 1'
    );
    $st->execute([$brn]);
    $row = $st->fetch();
    return is_array($row) ? $row : null;
}

/** Shape a record row into the generator autofill payload. */
function ls_autofill_payload(array $r): array
{
    $clean = static function ($v): string {
        $s = trim((string)($v ?? ''));
        return $s === 'N/A' ? '' : $s;
    };
    $gender = strtoupper($clean($r['gender'] ?? ''));
    return [
        'brn' => $clean($r['ubrn'] ?? ''),
        'name_bn' => $clean($r['name_bn'] ?? ''),
        'name_en' => $clean($r['name_en'] ?? ''),
        'gender' => $gender === 'MALE' ? 'Male' : ($gender === 'FEMALE' ? 'Female' : ''),
        'dob' => ls_dob_iso($clean($r['dob'] ?? '')),
        'father_bn' => $clean($r['father_bn'] ?? ''),
        'father_en' => $clean($r['father_en'] ?? ''),
        'mother_bn' => $clean($r['mother_bn'] ?? ''),
        'mother_en' => $clean($r['mother_en'] ?? ''),
        'address_bn' => $clean($r['full_perm_addr_bn'] ?? ''),
        'address_en' => $clean($r['full_perm_addr_en'] ?? ''),
        'office' => $clean($r['office_name'] ?? ''),
        'reg_date' => ls_dob_iso($clean($r['reg_date'] ?? '')),
    ];
}

/**
 * Balua eligibility for the signed-in user (DB-backed wrapper).
 * Fail-closed: any error means not eligible (button absent, 403).
 */
function ls_current_user_balua_eligible(): bool
{
    try {
        $me = function_exists('current_user') ? current_user() : null;
        if (!$me || (int)($me['id'] ?? 0) <= 0) {
            return false;
        }
        $db = function_exists('repdoc_db') ? repdoc_db() : null;
        if (!$db) {
            return false;
        }
        $st = $db->prepare('SELECT status, email, role FROM users WHERE id = ? LIMIT 1');
        $st->execute([(int)$me['id']]);
        $user = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($user)) {
            return false;
        }
        $office = null;
        try {
            $st = $db->prepare('SELECT office_name, office_name_en, upazila, upazila_en, district, district_en FROM office_profiles WHERE user_id = ? LIMIT 1');
            $st->execute([(int)$me['id']]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            $office = is_array($row) ? $row : null;
        } catch (Throwable $e) {
            $office = null;
        }
        $apps = [];
        $email = trim((string)($user['email'] ?? ''));
        if ($email !== '') {
            try {
                $st = $db->prepare('SELECT union_parishad, upazila, district, status FROM entrepreneur_apps WHERE email = ?');
                $st->execute([$email]);
                $apps = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $e) {
                $apps = [];
            }
        }
        return ls_balua_eligible_from($user, $office, $apps);
    } catch (Throwable $e) {
        error_log('local-search eligibility failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Create a one-time autofill token. Returns the raw token (only its
 * sha256 hash is stored) or null on failure. Expired/used rows are
 * cleaned up opportunistically.
 */
function ls_token_create(int $userId, string $target, array $payload): ?string
{
    try {
        $db = repdoc_db();
        if (!$db) {
            return null;
        }
        $now = date('Y-m-d H:i:s');
        try {
            $db->prepare('DELETE FROM find_v2_autofill_tokens WHERE expires_at < ? OR used_at IS NOT NULL')
                ->execute([$now]);
        } catch (Throwable $e) {
        }
        $raw = bin2hex(random_bytes(32));
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return null;
        }
        $st = $db->prepare(
            'INSERT INTO find_v2_autofill_tokens (token_hash, user_id, target, payload, expires_at, used_at, created_at)'
            . ' VALUES (?, ?, ?, ?, ?, NULL, ?)'
        );
        $st->execute([
            hash('sha256', $raw),
            $userId,
            $target === 'v2' ? 'v2' : 'v1',
            $json,
            date('Y-m-d H:i:s', time() + 900),
            $now,
        ]);
        return $raw;
    } catch (Throwable $e) {
        error_log('autofill token create failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Redeem a token exactly once (atomic used_at stamp). Returns
 * ['state' => 'ok'|'not_found'|'used'|'expired'|'wrong_target',
 *  'payload' => array|null]. Caller must already have verified the
 * user is admin; the token is also bound to its creator.
 */
function ls_token_redeem(string $raw, int $userId, string $target): array
{
    try {
        $db = repdoc_db();
        if (!$db || $raw === '') {
            return ['state' => 'not_found', 'payload' => null];
        }
        $hash = hash('sha256', $raw);
        $st = $db->prepare('SELECT id, user_id, target, payload, expires_at, used_at FROM find_v2_autofill_tokens WHERE token_hash = ? LIMIT 1');
        $st->execute([$hash]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row) || (int)$row['user_id'] !== $userId) {
            return ['state' => 'not_found', 'payload' => null];
        }
        if ((string)$row['target'] !== ($target === 'v2' ? 'v2' : 'v1')) {
            return ['state' => 'wrong_target', 'payload' => null];
        }
        $state = ls_token_state($row, time());
        if ($state !== 'ok') {
            return ['state' => $state, 'payload' => null];
        }
        // Atomic single-use: only the request that stamps used_at wins.
        $up = $db->prepare('UPDATE find_v2_autofill_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL AND expires_at >= ?');
        $now = date('Y-m-d H:i:s');
        $up->execute([$now, (int)$row['id'], $now]);
        if ($up->rowCount() !== 1) {
            return ['state' => 'used', 'payload' => null];
        }
        $payload = json_decode((string)$row['payload'], true);
        return ['state' => 'ok', 'payload' => is_array($payload) ? $payload : null];
    } catch (Throwable $e) {
        error_log('autofill token redeem failed: ' . $e->getMessage());
        return ['state' => 'not_found', 'payload' => null];
    }
}
