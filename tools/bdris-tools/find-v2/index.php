<?php
/**
 * জন্ম নিবন্ধন সার্চ V2 — admin-only birth record search.
 *
 * Page + JSON API (?ajax=1) in one file, modelled on the find/ page
 * shell (tools/bdris-tools/find/index.php). Unlike find/, this tool is
 * ADMIN ONLY: guard.php is deliberately not used (it also grants UDC
 * users with birth-search access); the admin check below is its own.
 *
 * Data: data/brn.sqlite (built offline by the importer, uploaded to
 * the host; never committed — see .gitignore). The data/ folder is
 * web-denied by data/.htaccess, which this file also recreates at
 * runtime because the FlyPanel FTP deploy cannot upload .htaccess
 * files (553) and the deploy workflow skips them.
 *
 * Schema (importer-owned, do not change here):
 *   records(ubrn TEXT PK, year INT, name_bn, name_en, father_bn,
 *     father_en, mother_bn, mother_en, dob TEXT DD/MM/YYYY, dob_iso,
 *     gender, ward_no, ward_name_bn, ward_name_en, book_number,
 *     page_number, line_number, reg_date, reg_date_iso,
 *     full_perm_addr_bn, full_perm_addr_en, office_name,
 *     office_addr_bn, office_addr_en, father_nationality_bn,
 *     father_nationality_en, mother_nationality_bn,
 *     mother_nationality_en)
 *   record_blobs(ubrn TEXT PK, record_json_gz BLOB) — schema v2;
 *     v1 kept the blob on records. Search never selects it; the
 *     detail dialog lazy-loads one record via ?ajax=1&detail=<ubrn>.
 *   records_fts FTS5 trigram (ubrn UNINDEXED, name_bn, name_en,
 *     father_bn, father_en, mother_bn, mother_en, full_perm_addr_bn,
 *     full_perm_addr_en)
 *   meta(key, value): total_records, built_at
 * record_json_gz never contains encryptedId / mobile (importer strips
 * them before gzipping).
 *
 * The search logic lives in fv2_* functions with no bootstrap
 * dependency, so it can be unit-tested from CLI: define FV2_LIB_ONLY
 * before including this file and it returns right after the function
 * definitions (no guard, no output). Only server-side code can define
 * that constant, so this is not reachable from a web request.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

if (!defined('FV2_DATA_DIR')) {
    // Runtime DB lives under love/ (its .htaccess deny is proven on this
    // host); a PHP-created find-v2/data/.htaccess was NOT honoured by
    // LiteSpeed here and the DB was web-readable — do not move it back.
    define('FV2_DATA_DIR', dirname(__DIR__, 3) . '/love/brn-search-v2');
}

function fv2_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Bengali digits for display. */
function fv2_bn($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

/** Bengali digits → English digits (input normalisation). */
function fv2_en_digits(string $v): string
{
    return strtr($v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
}

function fv2_is_ajax(): bool
{
    return (string)($_GET['ajax'] ?? '') === '1';
}

function fv2_json_out(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: no-store');
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $json === false
        ? '{"ok":false,"error":"encode_failed","message":"ফলাফল তৈরি করা যায়নি।"}'
        : $json;
}

/**
 * Make sure data/ exists and is web-denied. The .htaccess / index.html
 * are (re)created at runtime because the FTP deploy cannot upload
 * .htaccess files; the copies in the repo are documentation only.
 * Failures are silent — a read-only data dir must not break search
 * (the parent tools/bdris-tools/.htaccess also blocks find-v2/data).
 */
function fv2_ensure_data_dir(?string $dir = null): void
{
    $dir = $dir ?? FV2_DATA_DIR;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir)) {
        return;
    }
    $htaccess = $dir . '/.htaccess';
    $current = is_file($htaccess) ? (string)@file_get_contents($htaccess) : '';
    if (strpos($current, 'FilesMatch') === false) {
        // love/.htaccess style: the IfModule-wrapped variant did not take
        // effect on this LiteSpeed host for a PHP-created data dir.
        @file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \".*\">\n  Require all denied\n</FilesMatch>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    }
    if (is_file($dir . '/brn.sqlite') && !is_file($dir . '/brn.db')) {
        @rename($dir . '/brn.sqlite', $dir . '/brn.db');
    }
    // One-time migration from the old find-v2/data location.
    $legacy = __DIR__ . '/data';
    if ($dir !== $legacy && is_dir($legacy)) {
        foreach (['brn.db', 'brn.sqlite', 'audit.log', 'rate.json'] as $name) {
            $target = $dir . '/' . ($name === 'brn.sqlite' ? 'brn.db' : $name);
            if (is_file($legacy . '/' . $name) && !is_file($target)) {
                @rename($legacy . '/' . $name, $target);
            }
        }
    }
    $index = $dir . '/index.html';
    if (!is_file($index)) {
        @file_put_contents($index, "<!doctype html>\n<html lang=\"bn\"><head><meta charset=\"utf-8\"><meta name=\"robots\" content=\"noindex,nofollow\"><title>Forbidden</title></head><body>Forbidden</body></html>\n");
    }
}

function fv2_db_path(?string $dir = null): string
{
    $dir = $dir ?? FV2_DATA_DIR;
    return is_file($dir . '/brn.db') ? $dir . '/brn.db' : $dir . '/brn.sqlite';
}

/** Open the record DB read-only; null when missing/unreadable. */
function fv2_open_db(?string $path = null): ?PDO
{
    $path = $path ?? fv2_db_path();
    if (!is_file($path)) {
        return null;
    }
    try {
        $pdo = new PDO('sqlite:file:' . $path . '?mode=ro', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA query_only = ON');
        // Weak shared host, cold page cache per request: bigger cache +
        // mmap keep FTS/index pages resident across the COUNT+SELECT pair.
        $pdo->exec('PRAGMA cache_size = -16000');
        $pdo->exec('PRAGMA mmap_size = 268435456');
        $pdo->exec('PRAGMA temp_store = MEMORY');
        return $pdo;
    } catch (Throwable $e) {
        error_log('find-v2: cannot open brn.sqlite read-only: ' . $e->getMessage());
        return null;
    }
}

/** meta table → ['total_records' => int, 'built_at' => string] */
function fv2_meta(PDO $pdo): array
{
    $meta = ['total_records' => 0, 'built_at' => ''];
    try {
        $st = $pdo->query("SELECT key, value FROM meta WHERE key IN ('total_records', 'built_at')");
        foreach ($st->fetchAll() as $row) {
            if ($row['key'] === 'total_records') {
                $meta['total_records'] = (int)$row['value'];
            } elseif ($row['key'] === 'built_at') {
                $meta['built_at'] = (string)$row['value'];
            }
        }
    } catch (Throwable $e) {
        // Fall through to the COUNT below.
    }
    if ($meta['total_records'] <= 0) {
        try {
            $meta['total_records'] = (int)$pdo->query('SELECT COUNT(*) FROM records')->fetchColumn();
        } catch (Throwable $e) {
            $meta['total_records'] = 0;
        }
    }
    return $meta;
}

/**
 * Normalise raw request params into filters + paging.
 * Returns ['filters' => [...non-empty only...], 'page' => int,
 *          'per_page' => int, 'query' => echo array for the response]
 */
function fv2_normalize_params(array $raw): array
{
    $get = static function (string $key) use ($raw): string {
        $v = $raw[$key] ?? '';
        return is_scalar($v) ? trim((string)$v) : '';
    };

    $filters = [];

    $q = $get('q');
    if ($q !== '') {
        // Normalise any Bengali digits inside q (BRN typed in Bangla).
        $filters['q'] = fv2_en_digits($q);
    }
    foreach (['name', 'father', 'mother'] as $key) {
        $v = $get($key);
        if ($v !== '') {
            $filters[$key] = $v;
        }
    }
    $regNo = preg_replace('/\D+/', '', fv2_en_digits($get('reg_no')));
    if ($regNo !== '' && $regNo !== null) {
        $filters['reg_no'] = $regNo;
    }
    $dob = fv2_en_digits($get('dob'));
    if ($dob !== '') {
        $filters['dob'] = $dob;
    }
    $gender = strtoupper($get('gender'));
    if ($gender !== '') {
        $filters['gender'] = $gender;
    }
    foreach (['ward', 'record_page'] as $key) {
        $v = preg_replace('/\D+/', '', fv2_en_digits($get($key)));
        if ($v !== '' && $v !== null) {
            $filters[$key] = (string)(int)$v;
        }
    }

    $page = max(1, (int)fv2_en_digits($get('page')));
    $perPage = (int)fv2_en_digits($get('per_page'));
    if (!in_array($perPage, [20, 50, 100], true)) {
        $perPage = 20;
    }

    return [
        'filters' => $filters,
        'page' => $page,
        'per_page' => $perPage,
        'query' => $filters,
    ];
}

/** DD/MM/YYYY or YYYY-MM-DD → YYYY-MM-DD, or null when invalid. */
function fv2_dob_to_iso(string $dob): ?string
{
    $dob = trim($dob);
    if (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})$#', $dob, $m)) {
        [$y, $mo, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } elseif (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $dob, $m)) {
        [$d, $mo, $y] = [(int)$m[1], (int)$m[2], (int)$m[3]];
    } else {
        return null;
    }
    if (!checkdate($mo, $d, $y)) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

function fv2_like_escape(string $v): string
{
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
}

/**
 * Decide how q is matched: 'brn' (digit-led → ubrn prefix), 'fts'
 * (FTS5 trigram), 'like' (short query), or 'none'.
 */
function fv2_q_mode(string $q): string
{
    if ($q === '') {
        return 'none';
    }
    $digitsOnly = preg_replace('/[\s\-]+/', '', $q);
    if ($digitsOnly !== '' && $digitsOnly !== null && ctype_digit($digitsOnly)) {
        return 'brn';
    }
    $tokens = preg_split('/\s+/u', $q) ?: [];
    foreach ($tokens as $token) {
        if ($token !== '' && mb_strlen($token, 'UTF-8') < 3) {
            return 'like';
        }
    }
    return mb_strlen($q, 'UTF-8') >= 3 ? 'fts' : 'like';
}

/**
 * Build WHERE clause + bound params. $qMode is one of fv2_q_mode()'s
 * results ('like' also serves as the FTS-failure fallback).
 *
 * @return array{0:string,1:array<int,mixed>} SQL fragment ('' or
 *         ' WHERE ...') and positional params.
 */
/** Tokens of a search value, or null when any token is too short for trigram FTS. */
function fv2_fts_tokens(string $value): ?array
{
    $tokens = array_values(array_filter(preg_split('/\s+/u', trim($value)) ?: [], static fn($t) => $t !== ''));
    if (!$tokens) {
        return null;
    }
    foreach ($tokens as $token) {
        if (mb_strlen($token, 'UTF-8') < 3) {
            return null;
        }
    }
    return $tokens;
}

function fv2_build_where(array $filters, string $qMode, bool $forceLike = false): array
{
    $where = [];
    $params = [];
    // All FTS conditions (q + name/father/mother) merge into ONE MATCH
    // so the trigram index is walked once. LIKE '%..%' on the name
    // columns full-scans the records table (~90 MiB with blobs) and was
    // the main reason search felt slow on the shared host.
    $matchParts = [];
    $quote = static fn(string $t): string => '"' . str_replace('"', '""', $t) . '"';

    if (isset($filters['q']) && $qMode !== 'none') {
        $q = $filters['q'];
        if ($qMode === 'brn') {
            $digits = preg_replace('/\D+/', '', $q);
            // GLOB (not LIKE): case-sensitive prefix match uses the PK index;
            // LIKE on a BINARY-collation TEXT PK full-scans the big table.
            $where[] = 'r.ubrn GLOB ?';
            $params[] = $digits . '*';
        } elseif ($qMode === 'fts' && !$forceLike) {
            foreach (fv2_fts_tokens($q) ?? [] as $token) {
                $matchParts[] = $quote($token);
            }
        } else { // like
            $like = '%' . fv2_like_escape($q) . '%';
            $cols = ['name_bn', 'name_en', 'father_bn', 'father_en', 'mother_bn', 'mother_en', 'full_perm_addr_bn', 'full_perm_addr_en'];
            $parts = [];
            foreach ($cols as $col) {
                $parts[] = "r.$col LIKE ? ESCAPE '\\'";
                $params[] = $like;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
    }

    foreach (['name' => ['name_bn', 'name_en'], 'father' => ['father_bn', 'father_en'], 'mother' => ['mother_bn', 'mother_en']] as $key => $cols) {
        if (!isset($filters[$key])) {
            continue;
        }
        $tokens = $forceLike ? null : fv2_fts_tokens($filters[$key]);
        if ($tokens !== null) {
            $scope = '{' . implode(' ', $cols) . '}';
            foreach ($tokens as $token) {
                $matchParts[] = $scope . ' : ' . $quote($token);
            }
        } else {
            $like = '%' . fv2_like_escape($filters[$key]) . '%';
            $where[] = "(r.{$cols[0]} LIKE ? ESCAPE '\\' OR r.{$cols[1]} LIKE ? ESCAPE '\\')";
            $params[] = $like;
            $params[] = $like;
        }
    }

    if ($matchParts) {
        $where[] = 'r.ubrn IN (SELECT ubrn FROM records_fts WHERE records_fts MATCH ?)';
        $params[] = implode(' AND ', $matchParts);
    }

    if (isset($filters['reg_no'])) {
        $where[] = 'r.ubrn GLOB ?'; // prefix via PK index, see q-brn note
        $params[] = preg_replace('/\D+/', '', $filters['reg_no']) . '*';
    }

    if (isset($filters['dob'])) {
        $iso = fv2_dob_to_iso($filters['dob']);
        if ($iso === null) {
            $where[] = '1 = 0'; // unparseable date matches nothing, never silently ignored
        } else {
            $where[] = 'r.dob_iso = ?';
            $params[] = $iso;
        }
    }

    if (isset($filters['gender'])) {
        if (in_array($filters['gender'], ['MALE', 'FEMALE'], true)) {
            // Stored values are already uppercase; plain equality keeps
            // the gender index usable (UPPER() would defeat it).
            $where[] = 'r.gender = ?';
            $params[] = $filters['gender'];
        } else {
            $where[] = '1 = 0';
        }
    }

    if (isset($filters['ward'])) {
        // ward_no is stored as TEXT ('1'..'9'); CAST() defeated the index.
        $where[] = 'r.ward_no = ?';
        $params[] = (string)(int)$filters['ward'];
    }

    if (isset($filters['record_page'])) {
        $where[] = 'r.page_number = ?';
        $params[] = (string)(int)$filters['record_page'];
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function fv2_decode_record_json($blob)
{
    if (!is_string($blob) || $blob === '') {
        return null;
    }
    $raw = @gzuncompress($blob);
    if ($raw === false) {
        $raw = @gzdecode($blob);
    }
    if ($raw === false) {
        $raw = $blob; // tolerate an uncompressed JSON blob
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Run a search. $raw is the raw request param array (q, name, reg_no,
 * father, mother, dob, gender, ward, record_page, page, per_page).
 * Returns the API response payload (without transport concerns).
 */
function fv2_search(PDO $pdo, array $raw): array
{
    $started = microtime(true);
    $norm = fv2_normalize_params($raw);
    $filters = $norm['filters'];
    $page = $norm['page'];
    $perPage = $norm['per_page'];

    $qMode = isset($filters['q']) ? fv2_q_mode($filters['q']) : 'none';

    $columns = 'r.ubrn, r.year, r.name_bn, r.name_en, r.father_bn, r.father_en,'
        . ' r.mother_bn, r.mother_en, r.dob, r.dob_iso, r.gender, r.ward_no,'
        . ' r.ward_name_bn, r.ward_name_en, r.book_number, r.page_number,'
        . ' r.line_number, r.reg_date, r.reg_date_iso, r.full_perm_addr_bn,'
        . ' r.full_perm_addr_en, r.office_name, r.office_addr_bn, r.office_addr_en,'
        . ' r.father_nationality_bn, r.father_nationality_en,'
        . ' r.mother_nationality_bn, r.mother_nationality_en';
    // record_json_gz is NOT selected here: 20 compressed blobs per page
    // meant overflow-page reads + gzuncompress + ~78 KB extra JSON per
    // search. The detail dialog lazy-loads it via ?ajax=1&detail=<ubrn>.

    $run = static function (string $mode, bool $forceLike = false) use ($pdo, $filters, $columns, $page, $perPage): array {
        [$whereSql, $params] = fv2_build_where($filters, $mode, $forceLike);

        $countSt = $pdo->prepare('SELECT COUNT(*) FROM records r' . $whereSql);
        $countSt->execute($params);
        $total = (int)$countSt->fetchColumn();

        $pages = $total > 0 ? (int)ceil($total / $perPage) : 0;
        $effectivePage = $pages > 0 ? min($page, $pages) : 1;
        $offset = ($effectivePage - 1) * $perPage;

        $st = $pdo->prepare(
            'SELECT ' . $columns . ' FROM records r' . $whereSql
            . ' ORDER BY r.ubrn DESC LIMIT ? OFFSET ?' // ubrn starts with year: newest first via PK index
        );
        $i = 1;
        foreach ($params as $param) {
            $st->bindValue($i++, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $st->bindValue($i++, $perPage, PDO::PARAM_INT);
        $st->bindValue($i, $offset, PDO::PARAM_INT);
        $st->execute();

        return [$total, $pages, $effectivePage, $st->fetchAll()];
    };

    try {
        [$total, $pages, $effectivePage, $rows] = $run($qMode);
    } catch (PDOException $e) {
        // FTS table missing / MATCH rejected → LIKE fallback for every
        // text condition (q and name/father/mother alike).
        error_log('find-v2: FTS search failed, falling back to LIKE: ' . $e->getMessage());
        [$total, $pages, $effectivePage, $rows] = $run($qMode === 'brn' ? 'brn' : 'like', true);
    }

    $results = [];
    foreach ($rows as $row) {
        foreach (['year', 'book_number', 'page_number', 'line_number'] as $intCol) {
            if (isset($row[$intCol]) && is_numeric($row[$intCol])) {
                $row[$intCol] = (int)$row[$intCol];
            }
        }
        $results[] = $row;
    }

    return [
        'ok' => true,
        'total' => $total,
        'page' => $effectivePage,
        'pages' => $pages,
        'per_page' => $perPage,
        'took_ms' => (int)round((microtime(true) - $started) * 1000),
        'query' => $norm['query'],
        'results' => $results,
    ];
}

/**
 * Full record JSON for one ubrn (detail dialog's JSON viewer).
 * Schema v2 keeps blobs in record_blobs; v1 kept them on records.
 * Returns the decoded record array, or null when not found.
 */
function fv2_detail(PDO $pdo, string $ubrn): ?array
{
    $hasBlobs = (bool)$pdo->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'record_blobs'"
    )->fetchColumn();
    $sql = $hasBlobs
        ? 'SELECT record_json_gz FROM record_blobs WHERE ubrn = ?'
        : 'SELECT record_json_gz FROM records WHERE ubrn = ?';
    $st = $pdo->prepare($sql);
    $st->execute([$ubrn]);
    $blob = $st->fetchColumn();
    return $blob === false ? null : fv2_decode_record_json($blob);
}

/**
 * Rate limit: 120 requests / 10 minutes per user+IP, tracked in
 * data/rate.json under flock. Any storage failure allows the search
 * (the limiter must never take the tool down).
 */
function fv2_rate_limit_ok(int $userId, string $ip, ?string $dir = null): bool
{
    $file = ($dir ?? FV2_DATA_DIR) . '/rate.json';
    $fh = @fopen($file, 'c+');
    if ($fh === false) {
        return true;
    }
    try {
        if (!flock($fh, LOCK_EX)) {
            return true;
        }
        $now = time();
        $windowStart = $now - 600;
        $raw = stream_get_contents($fh);
        $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            $data = [];
        }
        $key = $userId . '|' . $ip;
        $hits = [];
        foreach ((array)($data[$key] ?? []) as $ts) {
            if (is_numeric($ts) && (int)$ts > $windowStart) {
                $hits[] = (int)$ts;
            }
        }
        if (count($hits) >= 120) {
            // Persist the pruned list, then refuse.
            $data[$key] = $hits;
            fv2_rate_write($fh, $data, $windowStart);
            return false;
        }
        $hits[] = $now;
        $data[$key] = $hits;
        fv2_rate_write($fh, $data, $windowStart);
        return true;
    } catch (Throwable $e) {
        return true;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

/** Rewrite rate.json (caller holds the lock), pruning stale keys. */
function fv2_rate_write($fh, array $data, int $windowStart): void
{
    foreach ($data as $k => $list) {
        $kept = array_values(array_filter((array)$list, static fn($ts) => is_numeric($ts) && (int)$ts > $windowStart));
        if ($kept) {
            $data[$k] = $kept;
        } else {
            unset($data[$k]);
        }
    }
    $json = json_encode($data);
    if ($json === false) {
        return;
    }
    rewind($fh);
    ftruncate($fh, 0);
    fwrite($fh, $json);
    fflush($fh);
}

/**
 * Audit log (admin-only tool): one JSON line per search with time,
 * user id, IP and the filter keys WITH values. Truncated past 5 MB.
 * Failures are silent.
 */
function fv2_audit(int $userId, string $ip, array $filters, ?string $dir = null): void
{
    $file = ($dir ?? FV2_DATA_DIR) . '/audit.log';
    try {
        if (is_file($file) && filesize($file) > 5 * 1024 * 1024) {
            @file_put_contents($file, '');
        }
        $line = json_encode([
            'time' => date('Y-m-d H:i:s'),
            'user_id' => $userId,
            'ip' => $ip,
            'filters' => $filters,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($line !== false) {
            @file_put_contents($file, $line . "\n", FILE_APPEND | LOCK_EX);
        }
    } catch (Throwable $e) {
        // Auditing must never break search.
    }
}

if (defined('FV2_LIB_ONLY') && FV2_LIB_ONLY) {
    return;
}

// ── Main flow (web request) ──────────────────────────────────────────
// Admin only. guard.php is NOT used: it also passes UDC users holding
// the birth-search grant, and this tool must never open to them.
if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 3));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/bdris_drafts.php';
require_once REPDOC_ROOT . '/src/find_v2_autofill.php';
require_once __DIR__ . '/../house-ad.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');

// Protect the data dir on every request, even before the admin guard,
// so the DB is never web-readable while waiting for an admin visit.
fv2_ensure_data_dir();

$fv2Ajax = fv2_is_ajax();

if (!is_admin()) {
    if ($fv2Ajax) {
        fv2_json_out(403, [
            'ok' => false,
            'error' => 'forbidden',
            'message' => 'এই টুলটি শুধু অ্যাডমিনের জন্য।',
        ]);
        exit;
    }
    if (is_logged_in()) {
        flash_set('error', 'জন্ম নিবন্ধন সার্চ V2 শুধু অ্যাডমিনের জন্য।');
        redirect(repdoc_url(''));
    }
    require_login();
    exit;
}

fv2_ensure_data_dir();

$fv2Me = current_user();
$fv2UserId = $fv2Me ? (int)($fv2Me['id'] ?? 0) : 0;
$fv2Ip = function_exists('repdoc_request_ip')
    ? repdoc_request_ip()
    : (string)($_SERVER['REMOTE_ADDR'] ?? '');

if ($fv2Ajax) {
    // প্রতিলিপি অটোফিল token create (admin-only guard above, CSRF,
    // one-time 15-min token; payload never travels in the URL).
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
        && (string)($_GET['action'] ?? '') === 'autofill_token') {
        if (!csrf_verify_request()) {
            fv2_json_out(403, ['ok' => false, 'code' => 'csrf', 'error' => 'csrf',
                'message' => 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।']);
            exit;
        }
        if (!fv2_rate_limit_ok($fv2UserId, $fv2Ip)) {
            fv2_json_out(429, ['ok' => false, 'error' => 'rate_limited',
                'message' => 'অনেক বেশি অনুরোধ হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।']);
            exit;
        }
        $fv2Target = (string)($_POST['target'] ?? '') === 'v2' ? 'v2' : 'v1';
        $fv2Ubrn = ls_normalize_brn((string)($_POST['ubrn'] ?? ''));
        fv2_audit($fv2UserId, $fv2Ip, ['autofill_token' => $fv2Target, 'ubrn' => ls_mask_brn($fv2Ubrn)]);
        if (strlen($fv2Ubrn) !== 17) {
            fv2_json_out(422, ['ok' => false, 'error' => 'bad_brn',
                'message' => '১৭ ডিজিটের জন্ম নিবন্ধন নম্বর দিন।']);
            exit;
        }
        $fv2Record = ls_lookup_record($fv2Ubrn);
        if ($fv2Record === null) {
            fv2_json_out(404, ['ok' => false, 'error' => 'not_found',
                'message' => 'রেকর্ড পাওয়া যায়নি।']);
            exit;
        }
        $fv2Raw = ls_token_create($fv2UserId, $fv2Target, ls_autofill_payload($fv2Record));
        if ($fv2Raw === null) {
            fv2_json_out(500, ['ok' => false, 'error' => 'token_failed',
                'message' => 'অটোফিল লিংক তৈরি করা যায়নি। আবার চেষ্টা করুন।']);
            exit;
        }
        fv2_json_out(200, ['ok' => true,
            'url' => '../../../genaretor/' . ($fv2Target === 'v2' ? 'birth-v2' : 'birth') . '/?autofill=' . $fv2Raw]);
        exit;
    }
    $fv2DetailUbrn = preg_replace('/\D+/', '', fv2_en_digits((string)($_GET['detail'] ?? '')));
    $norm = fv2_normalize_params($_GET);
    fv2_audit($fv2UserId, $fv2Ip, $fv2DetailUbrn !== '' && $fv2DetailUbrn !== null
        ? ['detail' => $fv2DetailUbrn]
        : $norm['filters']);

    if (!fv2_rate_limit_ok($fv2UserId, $fv2Ip)) {
        fv2_json_out(429, [
            'ok' => false,
            'error' => 'rate_limited',
            'message' => 'অনেক বেশি অনুরোধ হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।',
        ]);
        exit;
    }

    $pdo = fv2_open_db();
    if ($pdo === null) {
        fv2_json_out(503, [
            'ok' => false,
            'error' => 'db_not_ready',
            'message' => 'ডাটাবেজ এখনো প্রস্তুত নয়। কিছুক্ষণ পরে আবার চেষ্টা করুন।',
        ]);
        exit;
    }

    try {
        if ($fv2DetailUbrn !== '' && $fv2DetailUbrn !== null) {
            $record = fv2_detail($pdo, $fv2DetailUbrn);
            if ($record === null) {
                fv2_json_out(404, [
                    'ok' => false,
                    'error' => 'not_found',
                    'message' => 'রেকর্ড পাওয়া যায়নি।',
                ]);
            } else {
                fv2_json_out(200, ['ok' => true, 'ubrn' => $fv2DetailUbrn, 'record_json' => $record]);
            }
        } else {
            fv2_json_out(200, fv2_search($pdo, $_GET));
        }
    } catch (Throwable $e) {
        error_log('find-v2 search failed: ' . $e->getMessage());
        fv2_json_out(500, [
            'ok' => false,
            'error' => 'search_failed',
            'message' => 'অনুসন্ধান সম্পন্ন হয়নি। আবার চেষ্টা করুন।',
        ]);
    }
    exit;
}

// ── Page ─────────────────────────────────────────────────────────────
$fv2Pdo = fv2_open_db();
$fv2DbReady = $fv2Pdo !== null;
$fv2Meta = ['total_records' => 0, 'built_at' => ''];
if ($fv2DbReady) {
    try {
        // Probe the records table so a corrupt/partial DB shows the
        // friendly "not ready" message instead of a broken page.
        $fv2Pdo->query('SELECT ubrn FROM records LIMIT 1');
        $fv2Meta = fv2_meta($fv2Pdo);
    } catch (Throwable $e) {
        error_log('find-v2: records table probe failed: ' . $e->getMessage());
        $fv2DbReady = false;
    }
}

$fxMe = $fv2Me;
$fxIsAdmin = true; // guard above guarantees admin
$fxName = $fxMe
    ? (trim((string)($fxMe['fullname'] ?? '')) !== '' ? (string)$fxMe['fullname'] : (string)($fxMe['email'] ?? ''))
    : '';
$fxPhoto = ($fxMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($fxMe['id'] ?? 0)) : '';
$fxAvatar = 'https://repdoc.xyz' . ($fxPhoto !== '' ? $fxPhoto : repdoc_url($fxIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
$fxPanelHome = repdoc_url('admin/index.php');
$fxProfile = repdoc_url('admin/profile.php');
$fxRoleTag = 'Admin';
$fxLogout = repdoc_url('public/logout.php');
$fxSite = repdoc_url('');

// Footer last-updated date (owner rule): latest mtime of this page,
// the shared shell CSS and the shell JS, in Bangla (Dhaka).
$fxUpdatedTs = max(
    (int)@filemtime(__FILE__),
    (int)@filemtime(dirname(__DIR__) . '/assets/bdris-redesign.css'),
    (int)@filemtime(dirname(__DIR__) . '/assets/bdris-shell.js')
);
if ($fxUpdatedTs <= 0) {
    $fxUpdatedTs = time();
}
$fxUpdatedDt = (new DateTimeImmutable('@' . $fxUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$fxBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$fxUpdated = strtr(
    $fxUpdatedDt->format('j') . ' ' . $fxBnMonths[(int)$fxUpdatedDt->format('n') - 1] . ' ' . $fxUpdatedDt->format('Y'),
    ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
);
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>জন্ম নিবন্ধন সার্চ V2 — Repdoc</title>
<link rel="icon" href="../assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="../assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="../assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="../assets/bdris-redesign.css?v=36">
<style>
/* জন্ম নিবন্ধন সার্চ V2 — page-local styles on top of bt-find.
   Kept here so assets/bdris-redesign.css stays untouched. */
body.bt-find .fv2-stack{display:block;line-height:1.35}
body.bt-find .fv2-sub{display:block;font-size:13px;font-weight:500;color:#3c465c;line-height:1.45;margin-top:1px;overflow-wrap:anywhere}
body.bt-find .fv2-sub-label{font-size:11.5px;font-weight:700;color:var(--muted)}
body.bt-find .fv2-db-note{display:flex;gap:12px;align-items:flex-start;padding:18px}
body.bt-find .fv2-db-note .mi{font-size:26px;color:#d48806;flex:0 0 auto}
body.bt-find .fv2-db-note strong{display:block;font-size:15px;margin-bottom:3px}
body.bt-find .fv2-db-note p{margin:0;font-size:13.5px;color:var(--muted);line-height:1.55}
body.bt-find .fv2-total-chip{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#1e4fe0;background:#e8f0fe;border:1px solid #c7dbfc;border-radius:999px;padding:4px 11px}
body.bt-find .fv2-total-chip .mi{font-size:16px}

/* Detail dialog */
body.bt-find .fv2-dialog{width:min(880px,calc(100% - 24px));max-height:calc(100dvh - 40px)}
body.bt-find .fv2-dialog[open]{display:flex;flex-direction:column}
body.bt-find .fv2-dialog .dialog-head{position:sticky;top:0;z-index:3;flex:0 0 auto}
body.bt-find .fv2-dialog .detail-body{flex:1 1 auto;min-height:0;overflow:auto;max-height:none}
body.bt-find .fv2-sheet-handle{display:none}
body.bt-find .fv2-dialog .dialog-head{background:linear-gradient(120deg,#05080f,#0a2540 60%,#1677ff);border-bottom:0;color:#fff;padding:16px 18px}
body.bt-find .fv2-dialog .dialog-head h3{display:flex;align-items:center;gap:10px;font-size:16px;color:#fff}
body.bt-find .fv2-dialog .dialog-head h3 .mi{font-size:22px}
body.bt-find .fv2-dialog .fv2-head-sub{display:block;font-size:12px;font-weight:500;color:rgba(255,255,255,.82);margin-top:1px}
body.bt-find .fv2-dialog .dialog-close{background:rgba(255,255,255,.14);border-color:transparent;color:#fff}
body.bt-find .fv2-dialog .dialog-close:hover{background:rgba(255,255,255,.26)}
body.bt-find .fv2-hero{display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px;background:var(--surface2);border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:16px}
body.bt-find .fv2-hero-main{flex:1 1 220px;min-width:0}
body.bt-find .fv2-hero-name{font-size:18px;font-weight:800;line-height:1.3;overflow-wrap:anywhere}
body.bt-find .fv2-hero-name-en{font-size:13px;color:var(--muted);overflow-wrap:anywhere}
body.bt-find .fv2-brn-chip{display:inline-flex;align-items:center;gap:8px;background:#1677ff;color:#fff;font-weight:700;font-size:14px;letter-spacing:.4px;border-radius:999px;padding:6px 8px 6px 14px}
body.bt-find .fv2-copy-btn{display:inline-flex;align-items:center;gap:4px;min-height:44px;background:rgba(255,255,255,.2);color:#fff;border:0;border-radius:999px;padding:10px 14px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer}
body.bt-find .fv2-copy-btn:hover{background:rgba(255,255,255,.34)}
body.bt-find .fv2-copy-btn .mi{font-size:15px}
body.bt-find .fv2-actions{flex:0 0 auto;display:flex;flex-wrap:wrap;gap:10px;align-items:center;background:#fff;border-top:1px solid var(--line);padding:12px 18px calc(12px + env(safe-area-inset-bottom))}
body.bt-find .fv2-actions[hidden]{display:none}
body.bt-find .fv2-actions .fv2-actions-note{flex:1 1 180px;font-size:12.5px;color:var(--muted);line-height:1.5}
body.bt-find .fv2-gen-btn{display:inline-flex;align-items:center;gap:7px;min-height:44px;padding:10px 18px;border:0;border-radius:11px;background:#1e4fe0;color:#fff;font:inherit;font-size:14.5px;font-weight:700;cursor:pointer}
body.bt-find .fv2-gen-btn:hover{background:#1a43c4}
body.bt-find .fv2-gen-btn:disabled{opacity:.55;cursor:wait}
body.bt-find .fv2-gen-btn .mi{font-size:19px}
body.bt-find .fv2-gen-btn.fv2-gen-v2{background:#0a2540}
body.bt-find .fv2-gen-btn.fv2-gen-v2:hover{background:#12325c}
body.bt-find .fv2-actions-status{flex:1 1 100%;font-size:13px;font-weight:600;color:#b3261e}
body.bt-find .fv2-actions-status:empty{display:none}
@media(max-width:640px){body.bt-find .fv2-gen-btn{flex:1 1 0;justify-content:center}}
body.bt-find .fv2-hero-chips{display:flex;flex-wrap:wrap;gap:7px;width:100%}
body.bt-find .fv2-chip{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;color:var(--ink);background:#fff;border:1px solid var(--line);border-radius:999px;padding:4px 11px}
body.bt-find .fv2-chip .mi{font-size:16px;color:#1677ff}
body.bt-find .fv2-group{margin-bottom:16px}
body.bt-find .fv2-group:last-of-type{margin-bottom:0}
body.bt-find .fv2-group-title{display:flex;align-items:center;gap:7px;font-size:13.5px;font-weight:800;color:#0a2540;margin:0 0 9px}
body.bt-find .fv2-group-title .mi{font-size:18px;color:#1677ff}
body.bt-find .fv2-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
body.bt-find .fv2-cell{min-width:0;background:#fff;border:1px solid var(--line);border-radius:11px;padding:9px 12px}
body.bt-find .fv2-cell.fv2-wide{grid-column:1/-1}
body.bt-find .fv2-cell .d-label{display:block;font-size:11px;font-weight:700;letter-spacing:.4px;color:var(--muted);margin-bottom:2px}
body.bt-find .fv2-cell .d-value{display:block;font-size:13.5px;line-height:1.5;overflow-wrap:anywhere}
body.bt-find .fv2-rule-note{margin:9px 0 0;font-size:12px;color:var(--muted);line-height:1.55}
body.bt-find .fv2-json{margin-top:16px;border:1px solid var(--line);border-radius:11px;background:var(--surface2)}
body.bt-find .fv2-json summary{display:flex;align-items:center;gap:7px;min-height:44px;padding:11px 14px;font-size:13px;font-weight:700;cursor:pointer;list-style:none}
body.bt-find .fv2-json-tools{display:flex;justify-content:flex-end;padding:10px 14px 0}
body.bt-find .fv2-json-copy{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:10px 16px;border:1px solid var(--line);border-radius:11px;background:#fff;color:#1e4fe0;font:inherit;font-size:13px;font-weight:700;cursor:pointer}
body.bt-find .fv2-json-copy:disabled{opacity:.5;cursor:not-allowed}
body.bt-find .fv2-json-copy .mi{font-size:18px}
body.bt-find .fv2-json summary::-webkit-details-marker{display:none}
body.bt-find .fv2-json summary .mi{font-size:19px;color:#1677ff}
body.bt-find .fv2-json summary .fv2-json-chev{margin-left:auto;transition:transform .18s}
body.bt-find .fv2-json[open] summary .fv2-json-chev{transform:rotate(180deg)}
body.bt-find .fv2-json pre{margin:0;padding:13px 14px;font-size:12.5px;line-height:1.6;overflow:visible;white-space:pre-wrap;overflow-wrap:anywhere}
@media(max-width:900px){body.bt-find .fv2-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:720px){
  body.bt-find #printBtn{display:none!important}
  body.bt-find #results tr[data-detail]:active{background:#e8f0fe}
  body.bt-find .pager{padding:12px}
  body.bt-find .pager-btns{justify-content:center}
}
@media(max-width:640px){
  body.bt-find .fv2-grid{grid-template-columns:1fr}
  body.bt-find .fv2-hero-name{font-size:16px}
  body.bt-find .fv2-brn-chip{font-size:13px;flex-wrap:wrap}
  /* Mobile bottom-sheet: slides from bottom, close always reachable,
     actions footer fixed below scroll area with safe-area padding */
  body.bt-find .fv2-dialog{width:100%;max-width:100%;max-height:92dvh;margin:auto auto 0;border-radius:20px 20px 0 0}
  body.bt-find .fv2-dialog[open]{animation:fv2SheetUp .22s ease-out}
  body.bt-find .fv2-sheet-handle{display:block;width:44px;height:5px;border-radius:99px;background:rgba(255,255,255,.55);margin:8px auto 0}
  body.bt-find .fv2-dialog .dialog-head{padding-top:8px}
  body.bt-find .fv2-actions{padding:10px 14px calc(10px + env(safe-area-inset-bottom))}
  body.bt-find .fv2-actions .fv2-actions-note{flex:1 1 100%;font-size:12px}
}
@keyframes fv2SheetUp{from{transform:translateY(48px);opacity:.6}to{transform:translateY(0);opacity:1}}
@media(prefers-reduced-motion:reduce){body.bt-find .fv2-dialog[open]{animation:none}}
@media print{body.bt-find .fv2-dialog{display:none!important}}
</style>
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body class="bt-form bt-find">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar bt-sidebar-admin" id="btSidebar" aria-label="<?php echo fv2_h($fxRoleTag); ?> panel">
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo fv2_h($fxPanelHome); ?>" aria-label="Repdoc Admin — প্যানেল হোম">
      <img src="../assets/repdoc/logo.png" alt="Repdoc" height="30">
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
  </div>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="../index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="../form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="../death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="../correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="../saved.php"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link('../'); ?>
    <a class="bt-link" href="../merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="../find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <a class="bt-link is-active" href="index.php" aria-current="page"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo fv2_h($fxProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="<?php echo fv2_h($fxAvatar); ?>" alt="" aria-hidden="true">
    <span class="bt-who"><strong><?php echo fv2_h($fxName); ?></strong><span><?php echo fv2_h($fxRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo fv2_h($fxSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo fv2_h($fxLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?php echo fv2_h($fxPanelHome); ?>" aria-label="Repdoc <?php echo fv2_h($fxRoleTag); ?> — প্যানেল হোম">
      <img src="../assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title"><span class="bt-crumb-cur">জন্ম নিবন্ধন সার্চ V2</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="index.php" aria-label="জন্ম নিবন্ধন সার্চ V2" title="জন্ম নিবন্ধন সার্চ V2" aria-current="page"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo fv2_h($fxProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo fv2_h($fxAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo fv2_h($fxName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo fv2_h($fxLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

<main class="bt-main" id="fxApp">
<div class="bt-marquee-wrap"><?php require __DIR__ . '/../marquee.php'; ?></div>

<?php if (!$fv2DbReady) { ?>
<section class="panel-card"><div class="fv2-db-note">
<span class="mi" aria-hidden="true">database</span>
<div>
<strong>ডাটাবেজ এখনো প্রস্তুত নয়</strong>
<p>জন্ম নিবন্ধন সার্চ V2-এর রেকর্ড ডাটাবেজ এখনো সার্ভারে বসানো হয়নি। ডাটাবেজ আপলোড হলেই এই পেজ থেকে অনুসন্ধান করা যাবে। ততক্ষণ পুরনো <a href="../find/index.php">জন্ম সার্চ</a> ব্যবহার করুন।</p>
</div>
</div></section>
<?php } else { ?>
<form id="searchForm" autocomplete="off">
<section class="card fx-search-card"><div class="card-body">
<div class="fx-search-row">
<span class="mi fx-search-ic" aria-hidden="true">search</span>
<input type="text" id="q" name="q" placeholder="নাম, নিবন্ধন নম্বর, পিতা-মাতার নাম বা ঠিকানা লিখুন — বাংলা / English" aria-label="মূল অনুসন্ধান">
<button type="submit" class="btn btn-main fx-search-btn">খুঁজুন</button>
</div>
</div></section>

<section class="card"><div class="card-head"><span class="card-ic"><span class="mi" aria-hidden="true">filter_alt</span></span><h2>ফিল্টার</h2></div><div class="card-body">
<div class="grid2">
<label class="field"><span class="bd-sr-only">নাম</span><input type="text" id="name" name="name" placeholder="নাম — বাংলা / English"></label>
<label class="field"><span class="bd-sr-only">নিবন্ধন নম্বর</span><input type="text" id="reg_no" name="reg_no" inputmode="numeric" placeholder="নিবন্ধন নম্বর"></label>
<label class="field"><span class="bd-sr-only">পিতার নাম</span><input type="text" id="father" name="father" placeholder="পিতার নাম — বাংলা / English"></label>
<label class="field"><span class="bd-sr-only">মাতার নাম</span><input type="text" id="mother" name="mother" placeholder="মাতার নাম — বাংলা / English"></label>
<label class="field"><span class="bd-sr-only">জন্ম তারিখ</span><input type="text" id="dob" name="dob" inputmode="numeric" placeholder="জন্ম তারিখ — DD/MM/YYYY"></label>
<label class="field"><span class="bd-sr-only">লিঙ্গ</span><select id="gender" name="gender"><option value="">লিঙ্গ — সবাই</option><option value="MALE">পুরুষ</option><option value="FEMALE">মহিলা</option></select></label>
<label class="field"><span class="bd-sr-only">ওয়ার্ড</span><input type="text" id="ward" name="ward" inputmode="numeric" placeholder="ওয়ার্ড"></label>
<label class="field"><span class="bd-sr-only">বইয়ের পৃষ্ঠা</span><input type="text" id="record_page" name="record_page" inputmode="numeric" placeholder="বইয়ের পৃষ্ঠা"></label>
</div>
<div class="fx-filter-actions"><button type="reset" class="btn btn-ghost">সব মুছুন</button><button type="submit" class="btn btn-main fx-grow"><span class="mi" aria-hidden="true">search</span>খুঁজুন</button></div>
</div></section>
</form>

<div class="sec-head"><h2 id="resultTitle">সর্বশেষ রেকর্ড</h2><?php if ($fv2Meta['total_records'] > 0) { ?><span class="fv2-total-chip"><span class="mi" aria-hidden="true">database</span>মোট <?php echo fv2_h(fv2_bn(number_format($fv2Meta['total_records']))); ?>টি রেকর্ড</span><?php } ?><span class="sp"></span><span class="fx-meta" id="resultMeta" role="status" aria-live="polite">রেকর্ড লোড হচ্ছে…</span><label class="fx-perpage"><span>প্রতি পৃষ্ঠায়</span><select class="mini-select" id="perPage"><option value="20">২০</option><option value="50">৫০</option><option value="100">১০০</option></select></label><button type="button" class="btn btn-ghost btn-sm" id="printBtn"><span class="mi" aria-hidden="true">print</span>প্রিন্ট</button></div>
<section class="panel-card" id="results" aria-busy="false">
<div class="table-wrap"><table><thead><tr><th>নিবন্ধন নম্বর</th><th>নাম (বাংলা / English)</th><th>জন্ম তারিখ</th><th>লিঙ্গ</th><th>পিতা (বাংলা / English)</th><th>মাতা (বাংলা / English)</th><th>ওয়ার্ড</th><th>পৃষ্ঠা</th><th>বিস্তারিত</th></tr></thead><tbody id="resultBody"></tbody></table></div>
<div class="empty" id="resultEmpty" hidden><strong>কোনো রেকর্ড পাওয়া যায়নি</strong>অন্য নাম, নিবন্ধন নম্বর বা তারিখ দিয়ে আবার চেষ্টা করুন।</div>
<div class="pager" id="pager" hidden><span class="pager-info" id="pagerInfo"></span><div class="pager-btns" id="pagerBtns"></div></div>
</section>
<?php } ?>

<?php bt_house_ad('find-v2'); ?>
</main>

  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="../assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../../index.php">হোম</a><a href="../index.php">BDRIS টুলস</a><a href="../saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo fv2_h($fxUpdated); ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="../index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="../form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="../correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="../death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="../saved.php"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<dialog class="fx-dialog fv2-dialog" id="detailDialog" aria-labelledby="detailTitle">
<div class="dialog-head">
<div style="flex:1;min-width:0"><div class="fv2-sheet-handle" aria-hidden="true"></div>
<h3 id="detailTitle"><span class="mi" aria-hidden="true">badge</span><span>রেকর্ডের বিস্তারিত<span class="fv2-head-sub" id="detailSub"></span></span></h3></div>
<button type="button" class="dialog-close" id="detailClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button>
</div>
<div class="detail-body" id="detailBody"></div>
<div class="fv2-actions" id="detailActions" hidden></div>
</dialog>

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
<?php if ($fv2DbReady) { ?>
<script>
(function () {
    var form = document.getElementById('searchForm');
    var results = document.getElementById('results');
    var body = document.getElementById('resultBody');
    var emptyBox = document.getElementById('resultEmpty');
    var pager = document.getElementById('pager');
    var pagerInfo = document.getElementById('pagerInfo');
    var pagerBtns = document.getElementById('pagerBtns');
    var resultTitle = document.getElementById('resultTitle');
    var resultMeta = document.getElementById('resultMeta');
    var perPage = document.getElementById('perPage');
    var dialog = document.getElementById('detailDialog');
    var detailBody = document.getElementById('detailBody');
    var detailSub = document.getElementById('detailSub');
    var detailClose = document.getElementById('detailClose');
    var detailActions = document.getElementById('detailActions');
    var lastTrigger = null;
    var lastPage = 1;
    var printBtn = document.getElementById('printBtn');
    var controller = null;
    var csrfToken = <?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>;
    var lastResults = [];
    var lastPages = 0;

    function bn(value) {
        var digits = '০১২৩৪৫৬৭৮৯';
        return String(value === null || value === undefined ? '' : value).replace(/[0-9]/g, function (d) {
            return digits.charAt(Number(d));
        });
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function show(value) {
        var s = String(value === null || value === undefined ? '' : value).trim();
        return s === '' || s === 'N/A' ? '—' : s;
    }

    function genderBn(value) {
        var g = String(value || '').toUpperCase();
        if (g === 'MALE') { return 'পুরুষ'; }
        if (g === 'FEMALE') { return 'মহিলা'; }
        return show(value);
    }

    function stacked(bnValue, enValue, enLabel) {
        var html = '<span class="fv2-stack">' + esc(show(bnValue)) + '</span>';
        var en = String(enValue === null || enValue === undefined ? '' : enValue).trim();
        if (en !== '' && en !== 'N/A') {
            html += '<span class="fv2-sub">' + (enLabel ? '<span class="fv2-sub-label">' + esc(enLabel) + ' — </span>' : '') + esc(en) + '</span>';
        }
        return html;
    }

    var searchKeys = ['q', 'name', 'reg_no', 'father', 'mother', 'dob', 'gender', 'ward', 'record_page', 'page', 'per_page', 'ajax'];

    function collect(page) {
        var params = new URLSearchParams();
        var data = new FormData(form);
        data.forEach(function (value, key) {
            var text = String(value).trim();
            if (text !== '' && text !== '0') {
                params.set(key, text);
            }
        });
        params.set('page', String(page || 1));
        params.set('per_page', perPage.value);
        return params;
    }

    function endpoint(params) {
        var url = new URL(window.location.href);
        url.hash = '';
        searchKeys.forEach(function (key) {
            url.searchParams.delete(key);
        });
        url.searchParams.set('ajax', '1');
        params.forEach(function (value, key) {
            url.searchParams.set(key, value);
        });
        return url.toString();
    }

    function prefill() {
        var url = new URL(window.location.href);
        searchKeys.forEach(function (key) {
            if (key === 'page' || key === 'per_page' || key === 'ajax') { return; }
            var value = url.searchParams.get(key);
            var field = form.elements.namedItem(key);
            if (value !== null && field) {
                field.value = value;
            }
        });
        var pp = url.searchParams.get('per_page');
        if (pp === '20' || pp === '50' || pp === '100') {
            perPage.value = pp;
        }
        return Math.max(1, Number(url.searchParams.get('page')) || 1);
    }

    function syncUrl(params) {
        var url = new URL(window.location.href);
        url.hash = '';
        searchKeys.forEach(function (key) {
            url.searchParams.delete(key);
        });
        params.forEach(function (value, key) {
            url.searchParams.set(key, value);
        });
        if (url.toString() !== window.location.href) {
            window.history.replaceState(null, '', url.toString());
        }
    }

    function renderPager(page, pages, total) {
        if (pages <= 1) {
            pager.hidden = true;
            return;
        }
        pager.hidden = false;
        var from = (page - 1) * Number(perPage.value) + 1;
        var to = Math.min(total, page * Number(perPage.value));
        pagerInfo.textContent = bn(from) + '–' + bn(to) + ' / ' + bn(total) + ' রেকর্ড';
        var start = Math.max(1, page - 2);
        var end = Math.min(pages, start + 4);
        start = Math.max(1, end - 4);
        var html = '<button type="button" class="pg" data-page="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>আগের</button>';
        if (start > 1) {
            html += '<button type="button" class="pg" data-page="1">১</button>';
            if (start > 2) { html += '<button type="button" class="pg" disabled>…</button>'; }
        }
        for (var i = start; i <= end; i++) {
            html += '<button type="button" class="pg' + (i === page ? ' active' : '') + '" data-page="' + i + '">' + bn(i) + '</button>';
        }
        if (end < pages) {
            if (end < pages - 1) { html += '<button type="button" class="pg" disabled>…</button>'; }
            html += '<button type="button" class="pg" data-page="' + pages + '">' + bn(pages) + '</button>';
        }
        html += '<button type="button" class="pg" data-page="' + (page + 1) + '"' + (page >= pages ? ' disabled' : '') + '>পরের</button>';
        pagerBtns.innerHTML = html;
    }

    function showEmptyState(isError, message) {
        body.innerHTML = '';
        emptyBox.hidden = false;
        emptyBox.className = 'fx-empty-state' + (isError ? ' err' : '');
        emptyBox.innerHTML = '<span class="fx-es-ic"><span class="mi" aria-hidden="true">' + (isError ? 'error' : 'search_off') + '</span></span>'
            + '<span class="fx-es-title">' + (isError ? 'অনুসন্ধান সম্পন্ন হয়নি' : 'কোনো রেকর্ড পাওয়া যায়নি') + '</span>'
            + '<span class="fx-es-sub">' + esc(message) + '</span>'
            + '<span class="fx-es-actions"><button type="button" class="btn btn-main" data-retry="1"><span class="mi" aria-hidden="true">refresh</span>আবার চেষ্টা করুন</button></span>';
    }

    function renderRows(rows) {
        if (!rows.length) {
            showEmptyState(false, 'অন্য নাম, নিবন্ধন নম্বর বা তারিখ দিয়ে আবার চেষ্টা করুন।');
            return;
        }
        emptyBox.hidden = true;
        var html = '';
        rows.forEach(function (r, index) {
            // Whole row opens the detail dialog (like find V1): on
            // mobile the tile CSS hides the last column's button, so
            // the tile itself must be the tap target.
            html += '<tr data-detail="' + index + '" tabindex="0" role="button" aria-label="' + esc(show(r.name_bn)) + ' — বিস্তারিত দেখুন">';
            html += '<td class="app" data-l="নিবন্ধন নম্বর">' + esc(show(r.ubrn)) + '</td>';
            html += '<td class="name">' + stacked(r.name_bn, r.name_en, 'নাম (English)') + '</td>';
            html += '<td class="muted" data-l="জন্ম তারিখ">' + esc(bn(show(r.dob))) + '</td>';
            html += '<td data-l="লিঙ্গ"><span class="fv2-stack">' + esc(genderBn(r.gender)) + '</span></td>';
            html += '<td data-l="পিতা">' + stacked(r.father_bn, r.father_en, 'পিতা (English)') + '</td>';
            html += '<td data-l="মাতা">' + stacked(r.mother_bn, r.mother_en, 'মাতা (English)') + '</td>';
            html += '<td class="muted" data-l="ওয়ার্ড">' + esc(bn(show(r.ward_no))) + '</td>';
            html += '<td class="muted" data-l="পৃষ্ঠা">' + esc(bn(show(r.page_number))) + '</td>';
            html += '<td><button type="button" class="row-link link-btn" data-detail="' + index + '">বিস্তারিত</button></td>';
            html += '</tr>';
        });
        body.innerHTML = html;
    }

    function setLoading(loading) {
        results.classList.toggle('results-loading', loading);
        results.setAttribute('aria-busy', loading ? 'true' : 'false');
        if (loading) {
            resultMeta.textContent = 'খোঁজা হচ্ছে…';
        }
    }

    function search(page) {
        page = Math.max(1, Number(page) || 1);
        lastPage = page;
        if (controller) { controller.abort(); }
        controller = new AbortController();
        setLoading(true);
        var params = collect(page);
        syncUrl(params);
        fetch(endpoint(params), {
            signal: controller.signal,
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            return response.text().then(function (text) {
                var data = null;
                try {
                    data = JSON.parse(text);
                } catch (error) {
                    throw new Error('সার্ভার সঠিক ফলাফল ফেরত দেয়নি (HTTP ' + response.status + ')');
                }
                if (!response.ok || !data || !data.ok) {
                    throw new Error(data && data.message ? data.message : 'অনুসন্ধান ব্যর্থ হয়েছে');
                }
                return data;
            });
        }).then(function (data) {
            lastResults = Array.isArray(data.results) ? data.results : [];
            lastPages = Number(data.pages) || 0;
            resultTitle.textContent = Object.keys(data.query || {}).length ? 'অনুসন্ধানের ফলাফল' : 'সর্বশেষ রেকর্ড';
            resultMeta.textContent = bn(data.total) + 'টি রেকর্ড পাওয়া গেছে · ' + bn(data.took_ms) + ' মিলিসেকেন্ড';
            renderRows(lastResults);
            renderPager(Number(data.page) || 1, lastPages, Number(data.total) || 0);
        }).catch(function (error) {
            if (error && error.name === 'AbortError') { return; }
            lastResults = [];
            showEmptyState(true, error.message || 'আবার চেষ্টা করুন।');
            pager.hidden = true;
            resultTitle.textContent = 'অনুসন্ধানের ফলাফল';
            resultMeta.textContent = 'সমস্যা হয়েছে';
        }).finally(function () {
            setLoading(false);
        });
    }

    function cell(label, value, wide) {
        return '<div class="fv2-cell' + (wide ? ' fv2-wide' : '') + '">'
            + '<span class="d-label">' + esc(label) + '</span>'
            + '<span class="d-value">' + esc(show(value)) + '</span></div>';
    }

    function group(icon, title, cellsHtml, noteHtml) {
        return '<section class="fv2-group"><h4 class="fv2-group-title">'
            + '<span class="mi" aria-hidden="true">' + esc(icon) + '</span>' + esc(title) + '</h4>'
            + '<div class="fv2-grid">' + cellsHtml + '</div>' + (noteHtml || '') + '</section>';
    }

    function pairBnEn(bnValue, enValue) {
        var parts = [];
        [bnValue, enValue].forEach(function (v) {
            var s = String(v === null || v === undefined ? '' : v).trim();
            if (s !== '' && s !== 'N/A') { parts.push(s); }
        });
        return parts.join(' · ');
    }

    function openDetail(index, trigger) {
        if (dialog.open) { return; }
        var r = lastResults[index];
        if (!r) { return; }
        lastTrigger = trigger || null;
        detailSub.textContent = 'জন্ম নিবন্ধন নম্বর: ' + show(r.ubrn);

        var wardText = show(r.ward_no) === '—' ? '—'
            : 'ওয়ার্ড ' + bn(r.ward_no) + (pairBnEn(r.ward_name_bn, r.ward_name_en) ? ' · ' + pairBnEn(r.ward_name_bn, r.ward_name_en) : '');

        var html = '<div class="fv2-hero">'
            + '<div class="fv2-hero-main">'
            + '<div class="fv2-hero-name">' + esc(show(r.name_bn)) + '</div>'
            + (String(r.name_en || '').trim() ? '<div class="fv2-hero-name-en">' + esc(r.name_en) + '</div>' : '')
            + '</div>'
            + '<span class="fv2-brn-chip">' + esc(show(r.ubrn))
            + '<button type="button" class="fv2-copy-btn" id="fv2CopyBrn" data-brn="' + esc(show(r.ubrn)) + '">'
            + '<span class="mi" aria-hidden="true">content_copy</span><span class="fv2-copy-label">নম্বর কপি</span></button></span>'
            + '<div class="fv2-hero-chips">'
            + '<span class="fv2-chip"><span class="mi" aria-hidden="true">person</span>' + esc(genderBn(r.gender)) + '</span>'
            + '<span class="fv2-chip"><span class="mi" aria-hidden="true">cake</span>জন্ম: ' + esc(bn(show(r.dob))) + '</span>'
            + '<span class="fv2-chip"><span class="mi" aria-hidden="true">location_on</span>' + esc(wardText) + '</span>'
            + '</div></div>';

        var parentCells = cell('পিতার নাম (বাংলা)', r.father_bn)
            + cell("Father's Name (English)", r.father_en)
            + cell('মাতার নাম (বাংলা)', r.mother_bn)
            + cell("Mother's Name (English)", r.mother_en);
        if (pairBnEn(r.father_nationality_bn, r.father_nationality_en)) {
            parentCells += cell('পিতার জাতীয়তা (বাংলা / English)', pairBnEn(r.father_nationality_bn, r.father_nationality_en));
        }
        if (pairBnEn(r.mother_nationality_bn, r.mother_nationality_en)) {
            parentCells += cell('মাতার জাতীয়তা (বাংলা / English)', pairBnEn(r.mother_nationality_bn, r.mother_nationality_en));
        }
        html += group('family_restroom', 'পিতা ও মাতা', parentCells);

        html += group('home', 'ঠিকানা',
            cell('পূর্ণ স্থায়ী ঠিকানা (বাংলা)', r.full_perm_addr_bn, true)
            + cell('Full Permanent Address (English)', r.full_perm_addr_en, true),
            '<p class="fv2-rule-note">নিয়ম: ঠিকানায় শুধু পূর্ণ স্থায়ী ঠিকানা দেখানো হয় — বাংলা ও English দুটোই।</p>');

        html += group('assignment', 'নিবন্ধন বিবরণ',
            cell('নিবন্ধন কার্যালয়', r.office_name)
            + cell('নিবন্ধনের তারিখ', r.reg_date ? bn(r.reg_date) : '')
            + cell('কার্যালয়ের ঠিকানা (বাংলা)', r.office_addr_bn, true)
            + cell('Office Address (English)', r.office_addr_en, true)
            + cell('বই নম্বর', r.book_number !== null && r.book_number !== undefined && r.book_number !== '' ? bn(r.book_number) : '')
            + cell('পৃষ্ঠা', r.page_number !== null && r.page_number !== undefined && r.page_number !== '' ? bn(r.page_number) : '')
            + cell('সারি', r.line_number !== null && r.line_number !== undefined && r.line_number !== '' ? bn(r.line_number) : ''));

        // JSON is lazy-loaded on first expand: search results no longer
        // carry every row's full record (that bloated each search).
        html += '<details class="fv2-json" data-ubrn="' + esc(show(r.ubrn)) + '"><summary>'
            + '<span class="mi" aria-hidden="true">data_object</span>JSON আউটপুট'
            + '<span class="mi fv2-json-chev" aria-hidden="true">expand_more</span></summary>'
            + '<div class="fv2-json-tools"><button type="button" class="fv2-json-copy" disabled>'
            + '<span class="mi" aria-hidden="true">content_copy</span><span class="fv2-json-copy-label">JSON কপি</span></button></div>'
            + '<pre>লোড হচ্ছে…</pre></details>';

        detailBody.innerHTML = html;
        detailBody.scrollTop = 0;

        // প্রতিলিপি অটোফিল: one-time token → generator in a new tab.
        // Footer lives outside the scroll area so it never covers content.
        detailActions.innerHTML = '<span class="fv2-actions-note">এই রেকর্ডের তথ্য প্রতিলিপি জেনারেটরে অটোফিল করে নতুন ট্যাবে খুলবে। জন্মস্থান হাতে বসাতে হবে।</span>'
            + '<button type="button" class="fv2-gen-btn" data-gen="v1" data-ubrn="' + esc(show(r.ubrn)) + '">'
            + '<span class="mi" aria-hidden="true">badge</span><span class="fv2-gen-label">প্রতিলিপি V1</span></button>'
            + '<button type="button" class="fv2-gen-btn fv2-gen-v2" data-gen="v2" data-ubrn="' + esc(show(r.ubrn)) + '">'
            + '<span class="mi" aria-hidden="true">card_membership</span><span class="fv2-gen-label">প্রতিলিপি V2</span></button>'
            + '<span class="fv2-actions-status" role="status" aria-live="polite"></span>';
        detailActions.hidden = false;

        var jsonDetails = detailBody.querySelector('details.fv2-json');
        if (jsonDetails) {
            jsonDetails.addEventListener('toggle', function () {
                if (!jsonDetails.open || jsonDetails.dataset.loaded) { return; }
                jsonDetails.dataset.loaded = '1';
                var pre = jsonDetails.querySelector('pre');
                var jsonCopy = jsonDetails.querySelector('.fv2-json-copy');
                var params = new URLSearchParams();
                params.set('detail', jsonDetails.getAttribute('data-ubrn') || '');
                fetch(endpoint(params), { headers: { 'Accept': 'application/json' } })
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        var okJson = !!(data && data.ok && data.record_json);
                        pre.textContent = okJson ? JSON.stringify(data.record_json, null, 2) : '—';
                        if (jsonCopy) { jsonCopy.disabled = !okJson; }
                    })
                    .catch(function () {
                        jsonDetails.dataset.loaded = '';
                        pre.textContent = 'JSON লোড করা যায়নি। আবার চেষ্টা করুন।';
                    });
            });
        }

        var jsonCopyBtn = detailBody.querySelector('.fv2-json-copy');
        if (jsonCopyBtn) {
            jsonCopyBtn.addEventListener('click', function () {
                var pre = detailBody.querySelector('.fv2-json pre');
                var text = pre ? pre.textContent : '';
                var label = jsonCopyBtn.querySelector('.fv2-json-copy-label');
                function done() {
                    if (label) {
                        label.textContent = 'কপি হয়েছে';
                        window.setTimeout(function () { label.textContent = 'JSON কপি'; }, 1600);
                    }
                }
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(function () { fallbackCopy(text); done(); });
                } else {
                    fallbackCopy(text);
                    done();
                }
            });
        }

        var copyBtn = document.getElementById('fv2CopyBrn');
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                var text = copyBtn.getAttribute('data-brn') || '';
                var label = copyBtn.querySelector('.fv2-copy-label');
                function done() {
                    if (label) {
                        label.textContent = 'কপি হয়েছে';
                        window.setTimeout(function () { label.textContent = 'নম্বর কপি'; }, 1600);
                    }
                }
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done).catch(function () { fallbackCopy(text); done(); });
                } else {
                    fallbackCopy(text);
                    done();
                }
            });
        }

        detailActions.querySelectorAll('.fv2-gen-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) { return; }
                var status = detailActions.querySelector('.fv2-actions-status');
                var label = btn.querySelector('.fv2-gen-label');
                var oldLabel = label ? label.textContent : '';
                // Open the tab synchronously in the click handler so
                // popup blockers allow it; navigate once the one-time
                // token is ready.
                var tab = window.open('', '_blank');
                if (tab) {
                    try {
                        tab.document.write('<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>অটোফিল হচ্ছে…</title></head>'
                            + '<body style="font:600 16px/1.6 sans-serif;text-align:center;padding:48px 16px;color:#0a2540">প্রতিলিপি জেনারেটর খোলা হচ্ছে…</body></html>');
                        tab.document.close();
                    } catch (e) {}
                }
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                if (label) { label.textContent = 'অপেক্ষা করুন…'; }
                if (status) { status.textContent = ''; }
                var fd = new FormData();
                fd.set('csrf_token', csrfToken);
                fd.set('ubrn', btn.getAttribute('data-ubrn') || '');
                fd.set('target', btn.getAttribute('data-gen') || 'v1');
                var url = new URL(window.location.href);
                url.hash = '';
                url.search = '';
                url.searchParams.set('ajax', '1');
                url.searchParams.set('action', 'autofill_token');
                fetch(url.toString(), { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
                    .then(function (response) {
                        var fresh = response.headers.get('X-CSRF-Token');
                        if (fresh) { csrfToken = fresh; }
                        return response.json().catch(function () { return null; })
                            .then(function (data) { return { ok: response.ok, data: data }; });
                    })
                    .then(function (res) {
                        if (!res.ok || !res.data || !res.data.ok || !res.data.url) {
                            throw new Error(res.data && res.data.message ? res.data.message : 'অটোফিল লিংক তৈরি করা যায়নি। আবার চেষ্টা করুন।');
                        }
                        var target = new URL(res.data.url, window.location.href).toString();
                        if (tab && !tab.closed) {
                            tab.location.href = target;
                        } else {
                            window.location.href = target;
                        }
                    })
                    .catch(function (error) {
                        if (tab && !tab.closed) { tab.close(); }
                        if (status) { status.textContent = error.message || 'অটোফিল করা যায়নি। আবার চেষ্টা করুন।'; }
                    })
                    .finally(function () {
                        btn.disabled = false;
                        btn.removeAttribute('aria-busy');
                        if (label) { label.textContent = oldLabel; }
                    });
            });
        });

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', 'open');
        }
        if (detailClose) { detailClose.focus(); }
    }

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    }

    if (typeof dialog.showModal !== 'function') {
        dialog.style.display = 'block';
        dialog.style.position = 'fixed';
        dialog.style.left = '50%';
        dialog.style.top = '50%';
        dialog.style.transform = 'translate(-50%,-50%)';
        dialog.style.zIndex = '50';
        dialog.style.background = '#fff';
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        search(1);
        document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    form.addEventListener('reset', function () {
        window.setTimeout(function () { search(1); }, 0);
    });

    perPage.addEventListener('change', function () {
        search(1);
    });

    emptyBox.addEventListener('click', function (event) {
        if (event.target.closest('[data-retry]')) { search(lastPage); }
    });

    pagerBtns.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-page]');
        if (!button || button.disabled) { return; }
        search(Number(button.getAttribute('data-page')));
        document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    body.addEventListener('click', function (event) {
        var row = event.target.closest('tr[data-detail]');
        if (!row) { return; }
        openDetail(Number(row.getAttribute('data-detail')), row);
    });

    body.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') { return; }
        var row = event.target.closest('tr[data-detail]');
        if (!row) { return; }
        event.preventDefault();
        openDetail(Number(row.getAttribute('data-detail')), row);
    });

    detailClose.addEventListener('click', function () {
        dialog.close();
    });

    dialog.addEventListener('close', function () {
        detailActions.hidden = true;
        detailActions.innerHTML = '';
        if (lastTrigger && document.contains(lastTrigger)) { lastTrigger.focus(); }
        lastTrigger = null;
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) { dialog.close(); }
    });

    printBtn.addEventListener('click', function () {
        window.print();
    });

    search(prefill());
})();
</script>
<?php } ?>
<script src="../assets/bdris-shell.js?v=2"></script>
</body>
</html>
