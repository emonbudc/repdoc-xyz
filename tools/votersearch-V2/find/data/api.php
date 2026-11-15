<?php
declare(strict_types=1);

if (!defined('VOTER_SEARCH')) {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');
ini_set('memory_limit', '512M');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

const DATA_FILE = __DIR__ . '/all_records.json';
const PARTS_GLOB = __DIR__ . '/parts/all_records_part_*.json';
const TEXT_FIELDS = ['name', 'father', 'mother', 'address', 'occupation', 'area', 'union', 'upazila', 'district'];
const Q_FIELDS = ['name', 'father', 'mother', 'address', 'occupation', 'area', 'union', 'upazila', 'district', 'gender', 'gender_bn', 'voter_no', 'voter_no_en', 'nid', 'dob', 'ward', 'area_no', 'area_code', 'serial', 'serial_bn'];
const DIGITS = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'];

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (!empty($_GET['pretty'])) {
        $flags |= JSON_PRETTY_PRINT;
    }
    echo json_encode($payload, $flags);
    exit;
}

function fail(string $message, int $status = 400): never
{
    respond(['ok' => false, 'error' => $message], $status);
}

function input(): array
{
    $params = $_GET;
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $body = json_decode($raw, true);
        if (is_array($body)) {
            $params = array_merge($params, $body);
        } elseif (!empty($_POST)) {
            $params = array_merge($params, $_POST);
        }
    } elseif (!empty($_POST)) {
        $params = array_merge($params, $_POST);
    }
    return $params;
}

function text($value): string
{
    return is_scalar($value) ? trim((string) $value) : '';
}

function en_digits(string $s): string
{
    return strtr($s, DIGITS);
}

function bn(string $s): string
{
    if (class_exists('Normalizer')) {
        $n = Normalizer::normalize($s, Normalizer::FORM_C);
        if ($n !== false) {
            $s = $n;
        }
    }
    return strtr($s, [
        "\u{09A1}\u{09BC}" => "\u{09DC}",
        "\u{09A2}\u{09BC}" => "\u{09DD}",
        "\u{09AF}\u{09BC}" => "\u{09DF}",
    ]);
}

function contains(string $needle, ?string $haystack): bool
{
    if ($needle === '' || $haystack === null || $haystack === '') {
        return false;
    }
    if (str_contains($haystack, "\u{09BC}")) {
        $haystack = bn($haystack);
    }
    if (preg_match('/[A-Za-z]/', $needle)) {
        return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
    }
    return str_contains($haystack, $needle);
}

function date_matches(string $needle, string $haystack): bool
{
    $n = en_digits(preg_replace('/\s+/', '', $needle) ?? '');
    $h = en_digits(preg_replace('/\s+/', '', $haystack) ?? '');
    return $n === '' || $h === '' || str_contains($h, $n);
}

function matches(array $r, array $f): bool
{
    foreach (TEXT_FIELDS as $field) {
        $v = $f[$field] ?? '';
        if ($v !== '' && !contains($v, (string) ($r[$field] ?? ''))) {
            return false;
        }
    }
    if (($f['gender'] ?? '') !== '') {
        $g = strtoupper((string) ($r['gender'] ?? ''));
        if ($g !== strtoupper($f['gender'])) {
            return false;
        }
    }
    foreach (['voter_no', 'nid', 'ward', 'area_no', 'area_code', 'serial'] as $field) {
        $v = $f[$field] ?? '';
        if ($v !== '') {
            $v = en_digits($v);
            $a = en_digits((string) ($r[$field] ?? ''));
            $b = en_digits((string) ($r[$field . '_en'] ?? ''));
            if (!str_contains($a, $v) && !str_contains($b, $v)) {
                return false;
            }
        }
    }
    if (($f['dob'] ?? '') !== '') {
        if (!date_matches($f['dob'], (string) ($r['dob'] ?? ''))) {
            return false;
        }
    }
    if (($f['record_page'] ?? '') !== '') {
        if ((string) ($r['page'] ?? '') !== (string) (int) $f['record_page']) {
            return false;
        }
    }
    if (($f['q'] ?? '') !== '') {
        $hit = false;
        $q = $f['q'];
        $fields = $GLOBALS['QF'] ?? Q_FIELDS;
        foreach ($fields as $field) {
            if (contains($q, (string) ($r[$field] ?? ''))) {
                $hit = true;
                break;
            }
        }
        if (!$hit) {
            return false;
        }
    }
    return true;
}

function load_records(): array
{
    $records = [];
    if (is_file(DATA_FILE) && is_readable(DATA_FILE)) {
        $json = file_get_contents(DATA_FILE);
        if ($json === false) {
            fail('cannot read data file', 500);
        }
        $data = json_decode($json, true);
        unset($json);
        if (!is_array($data)) {
            fail('data file is not valid JSON', 500);
        }
        return $data;
    }
    $files = glob(PARTS_GLOB) ?: [];
    sort($files, SORT_STRING);
    if (!$files) {
        fail('record data is not ready — run tools/votersearch-V2/tools/build_model.py', 503);
    }
    foreach ($files as $file) {
        $raw = @file_get_contents($file);
        if ($raw === false) {
            fail('cannot read data part ' . basename($file), 500);
        }
        $chunk = json_decode($raw, true);
        unset($raw);
        if (!is_array($chunk)) {
            fail('invalid data part ' . basename($file), 500);
        }
        foreach ($chunk as $row) {
            $records[] = $row;
        }
        unset($chunk);
    }
    return $records;
}

$params = input();
$f = [];
foreach (['q', 'name', 'father', 'mother', 'occupation', 'address', 'area', 'union', 'upazila', 'district', 'gender', 'ward', 'area_no', 'area_code', 'serial', 'voter_no', 'nid', 'dob'] as $key) {
    $v = text($params[$key] ?? '');
    if (mb_strlen($v) > 120) {
        fail("parameter '$key' is too long");
    }
    $f[$key] = $v;
}
if ($f['gender'] !== '') {
    $g = strtoupper(bn($f['gender']));
    $g = match ($g) {
        'M', 'MALE', 'পুরুষ' => 'MALE',
        'F', 'FEMALE', 'মহিলা' => 'FEMALE',
        default => $f['gender'],
    };
    $f['gender'] = $g;
}
$f['record_page'] = text($params['record_page'] ?? '');
if ($f['record_page'] !== '' && (!ctype_digit($f['record_page']) || (int) $f['record_page'] < 1)) {
    fail('record_page must be a positive integer');
}
foreach ($f as $key => $value) {
    $f[$key] = bn($value);
}
$pageParam = text($params['page'] ?? '');
if ($pageParam !== '' && (!ctype_digit($pageParam) || (int) $pageParam < 1)) {
    fail('page must be a positive integer');
}
$pageNo = max(1, (int) ($pageParam !== '' ? $pageParam : '1'));
$perPage = (int) text($params['per_page'] ?? $params['limit'] ?? '20');
$perPage = max(1, min(200, $perPage));

if (!empty($params['stats'])) {
    $manifest = __DIR__ . '/_manifest.json';
    if (!is_file($manifest)) {
        fail('manifest not found', 500);
    }
    $m = json_decode((string) file_get_contents($manifest), true);
    respond([
        'ok' => true,
        'data' => [
            'generated_at' => $m['generated_at'] ?? null,
            'totals' => $m['totals'] ?? null,
        ],
    ]);
}

$started = microtime(true);
$data = load_records();

$GLOBALS['QF'] = Q_FIELDS;
if (($f['q'] ?? '') !== '' && !preg_match('/[A-Za-z0-9০-৯]/', $f['q'])) {
    $GLOBALS['QF'] = ['name', 'father', 'mother', 'address', 'occupation', 'area', 'union', 'upazila', 'district'];
}

$total = 0;
$offset = ($pageNo - 1) * $perPage;
$results = [];
foreach ($data as $record) {
    if (!is_array($record) || !matches($record, $f)) {
        continue;
    }
    if ($total >= $offset && count($results) < $perPage) {
        $results[] = $record;
    }
    $total++;
}
unset($data);

respond([
    'ok' => true,
    'query' => array_filter($f, static fn ($v, $k) => $v !== '' && !str_starts_with((string) $k, '_'), ARRAY_FILTER_USE_BOTH),
    'total' => $total,
    'page' => $pageNo,
    'per_page' => $perPage,
    'pages' => (int) ceil($total / $perPage),
    'count' => count($results),
    'took_ms' => (int) round((microtime(true) - $started) * 1000),
    'results' => $results,
]);
