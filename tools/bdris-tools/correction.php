<?php
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);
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

$cpUA = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36';
$cpUADesktop = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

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

function cp_phone_raw(string $v): string
{
    $v = trim(cp_digits($v));
    $plus = str_ends_with($v, '+');
    $v = preg_replace('/\D+/', '', $v) ?? '';
    if (strlen($v) === 13 && str_starts_with($v, '880')) {
        $v = '0' . substr($v, 3);
    }
    return $v . ($plus ? '+' : '');
}

function cp_phone_digits(string $v): string
{
    return rtrim(cp_phone_raw($v), '+');
}

function cp_phone_ok(string $v): bool
{
    return (bool)preg_match('/^01[3-9]\d{8}$/', cp_phone_digits($v));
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

function cp_redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

function cp_http(string $url, array $o = []): array
{
    global $cpUA, $cpUADesktop;
    $jar = (string)($o['jar'] ?? '');
    $headers = $o['headers'] ?? [];
    $ua = (string)($o['ua'] ?? $cpUA);
    $base = [
        'Accept-Language: en-US,en;q=0.9,bn;q=0.8',
        'User-Agent: ' . $ua,
        'Cache-Control: no-cache',
        'Pragma: no-cache',
    ];
    if (!empty($o['referer'])) {
        $headers[] = 'Referer: ' . $o['referer'];
    }
    $opt = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => !empty($o['follow']),
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_ENCODING => '',
        CURLOPT_HTTPHEADER => array_merge($base, $headers),
    ];
    if ($jar !== '') {
        $opt[CURLOPT_COOKIEJAR] = $jar;
        $opt[CURLOPT_COOKIEFILE] = $jar;
    }
    if (array_key_exists('post', $o)) {
        $opt[CURLOPT_POST] = true;
        $opt[CURLOPT_POSTFIELDS] = $o['post'];
    }
    if (array_key_exists('raw', $o)) {
        $opt[CURLOPT_POST] = true;
        $opt[CURLOPT_POSTFIELDS] = $o['raw'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, $opt);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hsize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('BDRIS সংযোগ ব্যর্থ: ' . $err);
    }
    return [$status, substr($raw, 0, $hsize), substr($raw, $hsize), $final];
}

function cp_api_headers(string $csrf): array
{
    return [
        'client: bris',
        'Accept: application/json, text/plain, */*',
        'X-Requested-With: XMLHttpRequest',
        'X-CSRF-TOKEN: ' . $csrf,
        'Origin: https://bdris.gov.bd',
        'Referer: https://bdris.gov.bd/br/correction',
        'Sec-Fetch-Dest: empty',
        'Sec-Fetch-Mode: cors',
        'Sec-Fetch-Site: same-origin',
    ];
}

function cp_bootstrap(string $sid, bool $force = false): array
{
    global $cpUADesktop;
    $st = cp_state_load($sid);
    if (!$force && $st['csrf'] !== '' && $st['captcha'] !== '') {
        return $st;
    }
    $jar = cp_jar_file($sid);
    $accept = 'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8';
    cp_http(CP_HOME, ['jar' => $jar, 'ua' => $cpUADesktop, 'headers' => [$accept]]);
    [$s, $h, $b, $u] = cp_http(CP_CORR, [
        'jar' => $jar,
        'ua' => $cpUADesktop,
        'referer' => CP_HOME,
        'headers' => [$accept],
    ]);
    if ($s === 403 || stripos($b, 'Please type on browser') !== false) {
        cp_http(CP_HOME, ['jar' => $jar, 'ua' => $cpUADesktop, 'headers' => [$accept]]);
        [$s, $h, $b, $u] = cp_http(CP_CORR, [
            'jar' => $jar,
            'ua' => $cpUADesktop,
            'referer' => CP_HOME,
            'headers' => [$accept],
        ]);
    }
    if ($s !== 200) {
        throw new RuntimeException('BDRIS পেজ লোড হয়নি (HTTP ' . $s . ')');
    }
    if (stripos($b, 'Please type on browser') !== false) {
        throw new RuntimeException('BDRIS নিরাপত্তা ফিল্টার অনুরোধটি আটকে দিয়েছে। আবার চেষ্টা করুন।');
    }
    if (!preg_match('~<input[^>]+name="_csrf"[^>]+value="([^"]+)"~i', $b, $m)) {
        throw new RuntimeException('BDRIS পেজে CSRF টোকেন পাওয়া যায়নি');
    }
    if (!preg_match('~<img[^>]*id="captcha"[^>]*>~i', $b, $im) || !preg_match('~src="data:image/png;base64,([^"]+)"~i', $im[0], $cm)) {
        throw new RuntimeException('BDRIS ক্যাপচা পাওয়া যায়নি');
    }
    $st['csrf'] = $m[1];
    $st['captcha'] = $cm[1];
    $st['fetched_at'] = time();
    if ($force) {
        $st['captcha_ans'] = '';
    }
    cp_state_save($sid, $st);
    return $st;
}

function cp_search_api(string $sid, string $brn, string $dob, string $cap): array
{
    $st = cp_bootstrap($sid);
    $body = http_build_query([
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'officeAddressType' => 'BANGLADESH',
        'ubrn' => $brn,
        'personBirthDate' => $dob,
        'captchaAns' => $cap,
    ]);
    [$s, $h, $b, $u] = cp_http(CP_SEARCH, [
        'jar' => cp_jar_file($sid),
        'post' => $body,
        'referer' => CP_CORR,
        'headers' => array_merge(cp_api_headers((string)$st['csrf']), [
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
            'Accept: application/json, text/javascript, */*; q=0.01',
        ]),
    ]);
    $j = json_decode($b, true);
    if (!is_array($j)) {
        throw new RuntimeException('জন্ম তথ্য সার্চ সার্ভার থেকে সঠিক উত্তর আসেনি');
    }
    if ($s === 200) {
        if (!empty($j['data']) && is_array($j['data'])) {
            return $j;
        }
        if (array_is_list($j) && !empty($j)) {
            return ['data' => $j];
        }
    }
    $msg = trim((string)($j['message'] ?? ''));
    if ($msg === '') {
        $msg = 'এই জন্ম নিবন্ধন নম্বর ও তারিখে কোনো তথ্য পাওয়া যায়নি';
    }
    throw new RuntimeException($msg);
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
    $post = [
        '_csrf' => $st['csrf'],
        'attachmentType' => $type,
        'attachmentSubType' => '-1',
        'files' => new CURLFile((string)$file['tmp_name'], $mime, (string)$file['name']),
    ];
    [$s, $h, $b, $u] = cp_http(CP_UPLOAD, [
        'jar' => cp_jar_file($sid),
        'post' => $post,
        'referer' => CP_CORR,
        'headers' => array_merge(cp_api_headers($st['csrf']), [
            'Accept: application/json, text/plain, */*',
        ]),
    ]);
    $j = json_decode($b, true);
    if ($s !== 200 || empty($j['files'][0]['id'])) {
        $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
        throw new RuntimeException($msg !== '' ? $msg : 'ফাইল আপলোড হয়নি');
    }
    $f = $j['files'][0];
    if (!empty($f['deleteUrl'])) {
        $q = [];
        parse_str((string)parse_url((string)$f['deleteUrl'], PHP_URL_QUERY), $q);
        if (!empty($q['_csrf'])) {
            $st['csrf'] = (string)$q['_csrf'];
        }
    }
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

function cp_correction_info(array $f, array $row): array
{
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
        $current = $id === 'personBirthDate'
            ? trim((string)($f['dob'] ?? ($row['personDob'] ?? '')))
            : trim((string)($row[$currentKey] ?? ''));
        if ($current !== '') {
            if ($id === 'personBirthDate') {
                if (cp_date($current) === $val) {
                    continue;
                }
            } elseif ($id === 'gender') {
                if (cp_gender_code($current) === $val) {
                    continue;
                }
            } elseif ($id === 'personNid' || $id === 'thChild') {
                $cur = preg_replace('/\D+/', '', cp_digits($current)) ?? '';
                if ($cur === $val) {
                    continue;
                }
            } elseif (mb_strtolower($current) === mb_strtolower($val)) {
                continue;
            }
        }
        $info[] = ['id' => $id, 'val' => $val, 'cause' => '2'];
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
    $json = json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('সংশোধনের তথ্য প্রস্তুত করা যায়নি');
    }
    $isSelf = ($f['relation'] ?? '') === 'SELF';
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
        'applicantName' => (string)($f['applicantName'] ?? ''),
        'applicantBrn' => $isSelf ? (string)($f['brn'] ?? '') : (string)($f['applicantBrn'] ?? ''),
        'applicantDob' => $isSelf ? (string)($f['dob'] ?? '') : (string)($f['applicantDob'] ?? ''),
        'email' => (string)($f['email'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'otp' => $otp,
    ];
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
    $boundary = '----BDRIS' . bin2hex(random_bytes(12));
    $eol = "\r\n";
    $body = '';
    foreach ($fields as $name => $value) {
        $items = is_array($value) ? $value : [$value];
        foreach ($items as $v) {
            $body .= '--' . $boundary . $eol;
            $body .= 'Content-Disposition: form-data; name="' . str_replace(['"', "\r", "\n"], ['%22', '', ''], (string)$name) . '"' . $eol . $eol;
            $body .= (string)$v . $eol;
        }
    }
    $body .= '--' . $boundary . '--' . $eol;
    return [$body, 'multipart/form-data; boundary=' . $boundary];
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
    $isSelf = ($f['relation'] ?? '') === 'SELF';
    $q = http_build_query([
        'appType' => CP_APP_TYPE,
        'phone' => (string)($f['phone'] ?? ''),
        'email' => (string)($f['email'] ?? ''),
        'officeId' => '0',
        'personUbrn' => (string)($f['brn'] ?? ''),
        'relation' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)($f['applicantName'] ?? ''),
        'applicantBrn' => $isSelf ? (string)($f['brn'] ?? '') : (string)($f['applicantBrn'] ?? ''),
        'applicantDob' => $isSelf ? (string)($f['dob'] ?? '') : (string)($f['applicantDob'] ?? ''),
        'officeAddressType' => '',
    ]);
    [$s, $h, $b, $u] = cp_http(CP_OTP_SEND . '?' . $q, [
        'jar' => cp_jar_file($sid),
        'post' => '',
        'referer' => CP_CORR,
        'headers' => cp_api_headers((string)$st['csrf']),
    ]);
    $j = json_decode($b, true);
    if (!is_array($j) || $s !== 200 || empty($j['success'])) {
        $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
        throw new RuntimeException($msg !== '' ? $msg : 'OTP পাঠানো যায়নি');
    }
    $st['otp_sent'] = true;
    $st['otp_phone'] = (string)($f['phone'] ?? '');
    $st['otp_email'] = (string)($f['email'] ?? '');
    $st['otp_sent_at'] = time();
    cp_state_save($sid, $st);
    return $j;
}

function cp_otp_verify_live(string $sid, array $st, array $f, string $otp): array
{
    $isSelf = ($f['relation'] ?? '') === 'SELF';
    $q = http_build_query([
        'otp' => $otp,
        'appType' => CP_APP_TYPE,
        'personUbrn' => (string)($f['brn'] ?? ''),
        'phone' => (string)($f['phone'] ?? ''),
        'geoLocationId' => '0',
        'email' => (string)($f['email'] ?? ''),
        'officeId' => '0',
        'relation' => (string)($f['relation'] ?? 'OTHERS'),
        'applicantName' => (string)($f['applicantName'] ?? ''),
        'applicantBrn' => $isSelf ? (string)($f['brn'] ?? '') : (string)($f['applicantBrn'] ?? ''),
        'applicantDob' => $isSelf ? (string)($f['dob'] ?? '') : (string)($f['applicantDob'] ?? ''),
        'officeAddressType' => '',
    ]);
    [$s, $h, $b, $u] = cp_http(CP_OTP_VERIFY . '?' . $q, [
        'jar' => cp_jar_file($sid),
        'post' => '',
        'referer' => CP_CORR,
        'headers' => cp_api_headers((string)$st['csrf']),
    ]);
    $j = json_decode($b, true);
    if (!is_array($j) || empty($j['isVerified'])) {
        $msg = is_array($j) ? trim((string)($j['message'] ?? '')) : '';
        throw new RuntimeException($msg !== '' ? $msg : 'OTP মেলেনি বা মেয়াদোত্তীর্ণ হয়েছে');
    }
    $st['verified'] = true;
    cp_state_save($sid, $st);
    return $j;
}

function cp_extract_application_no(string $html): string
{
    $patterns = [
        '~আপনার\s*আবেদন\s*পত্রের\s*নম্বর\s*:\s*(?:<[^>]*>\s*)*([0-9]{6,})~u',
        '~আবেদন\s*পত্রের\s*নম্বর\s*:\s*(?:<[^>]*>\s*)*([0-9]{6,})~u',
        '~আবেদন\s*(?:নম্বর|নং|আইডি)[^0-9]{0,80}([0-9]{6,})~u',
        '~Application\s*(?:No|Number|ID)[^0-9]{0,80}([0-9]{6,})~i',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $html, $m)) {
            return trim($m[1]);
        }
    }
    return '';
}

function cp_extract_deadline(string $html): string
{
    if (preg_match('~([0-9]{2}/[0-9]{2}/[0-9]{4})[^0-9]{0,160}তারিখের\s*মধ্যে~u', $html, $m)) {
        return $m[1];
    }
    return '';
}

function cp_extract_errors(string $html): array
{
    $errors = [];
    if (preg_match_all('~<div[^>]*class="[^"]*(?:alert-danger|alert-error|toast-message|invalid-feedback|error)[^"]*"[^>]*>(.*?)</div>~is', $html, $mm)) {
        foreach ($mm[1] as $t) {
            $t = trim((string)preg_replace('~\s+~u', ' ', strip_tags($t)));
            if ($t !== '') {
                $errors[] = mb_substr($t, 0, 300, 'UTF-8');
            }
        }
    }
    if (!$errors && preg_match('~<title>(.*?)</title>~is', $html, $m)) {
        $t = trim(strip_tags($m[1]));
        if (stripos($t, 'error') !== false || str_contains($t, 'ভুল')) {
            $errors[] = $t;
        }
    }
    return array_values(array_unique($errors));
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

function cp_collect_form(): array
{
    global $cpDefaults;
    $f = [];
    foreach ($cpDefaults as $k => $d) {
        $f[$k] = cp_post($k, is_bool($d) ? '' : (string)$d);
    }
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
        'applicantAddress', 'phone', 'email', 'declaration',
    ];
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = $f[$k] ?? '';
    }
    return $out;
}

function cp_form_errors(array &$f, array $st, bool $requireOtp = false): array
{
    global $cpRelations, $cpGenders;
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
    $any = false;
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
    return [
        'kind' => 'correction',
        'application' => $ref,
        'live' => true,
        'live_application_no' => $appNo,
        'deadline' => $deadline,
        'submitted_at' => date('d/m/Y, h:i A'),
        'submitted_iso' => date('c'),
        'office' => $office,
        'brn' => (string)($f['brn'] ?? ''),
        'name_bn' => (string)($row['personNameBn'] ?? ''),
        'name_en' => (string)($row['personNameEn'] ?? ''),
        'dob' => cp_date((string)($row['personDob'] ?? '')) ?: (string)($f['dob'] ?? ''),
        'gender' => $genderLabel,
        'father_bn' => (string)($row['fatherNameBn'] ?? ''),
        'mother_bn' => (string)($row['motherNameBn'] ?? ''),
        'correction_type' => implode(', ', cp_info_labels($info)),
        'corrections' => $info,
        'corrected_name_bn' => (string)($f['correctedNameBn'] ?? ''),
        'corrected_name_en' => (string)($f['correctedNameEn'] ?? ''),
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
        'applicant_address' => (string)($f['applicantAddress'] ?? ''),
        'phone' => cp_phone_digits((string)($f['phone'] ?? '')),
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
$cpGenders = [
    'MALE' => 'পুরুষ',
    'FEMALE' => 'মহিলা',
    'THIRD_GENDER' => 'তৃতীয় লিঙ্গ',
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
    'relation' => 'OTHERS',
    'applicantName' => '',
    'applicantBrn' => '',
    'applicantDob' => '',
    'applicantNid' => '',
    'applicantAddress' => '',
    'phone' => '',
    'email' => '',
    'otp' => '',
    'declaration' => false,
];

$cpSid = cp_sid();
$cpSelf = basename(__FILE__);
$cpFlash = $_SESSION['cp_flash'] ?? null;
unset($_SESSION['cp_flash']);
$cpBootError = '';
$cpAction = $_SERVER['REQUEST_METHOD'] === 'POST' ? cp_post('cp_action', 'submit') : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = cp_state_load($cpSid);
    $f = cp_collect_form();
    try {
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
            $st['verified'] = false;
            $st['result'] = null;
            $st['completed'] = false;
            cp_state_save($cpSid, $st);
            cp_flash('success', 'জন্ম তথ্য পাওয়া গেছে। এখন সংশোধনের তথ্য ও সংযুক্তি দিন।');
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'upload') {
            if (empty($_FILES['attachmentFile']['name'])) {
                throw new RuntimeException('সংযুক্তি ফাইল নির্বাচন করুন');
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_upload_file($cpSid, $_FILES['attachmentFile'], '44');
            cp_flash('success', 'সংযুক্তি আপলোড হয়েছে');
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
            cp_flash('success', 'সংযুক্তি সরানো হয়েছে');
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
            cp_flash('success', 'বিআরআইএস যাচাই সফল হয়েছে। এখন OTP পাঠান।');
            cp_redirect($cpSelf);
        }

        if ($cpAction === 'send_otp') {
            $errs = cp_form_errors($f, $st, false);
            if ($errs) {
                throw new RuntimeException(implode(' | ', $errs));
            }
            $st['form'] = cp_form_state($f);
            cp_state_save($cpSid, $st);
            cp_validate_live($cpSid, $st, $f);
            $j = cp_otp_send_live($cpSid, $st, $f);
            $msg = trim((string)($j['message'] ?? 'OTP পাঠানো হয়েছে'));
            cp_flash('success', $msg);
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
            cp_flash('success', $saved ? 'আবেদন সফলভাবে জমা হয়েছে' : 'আবেদন সফলভাবে জমা হয়েছে, তবে স্থানীয়ভাবে সংরক্ষণ করা যায়নি');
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
        cp_flash('error', $e->getMessage());
        cp_redirect($cpSelf);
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

if (isset($_GET['restart'])) {
    cp_state_reset($cpSid);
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
    <main><div class="wrap">
    <div class="steps"><span class="on">১. জন্ম তথ্য সার্চ</span><span class="on">২. তথ্য ও সংযুক্তি</span><span class="on">৩. OTP ও জমা</span><span class="live-pill"><i></i> Live BDRIS</span></div>
    <div class="card"><div class="card-body">
    <div class="hero"><div><span>বিআরআইএস আবেদন নম্বর</span><strong><?php echo cp_h($appNo !== '' ? $appNo : '—'); ?></strong></div><div><span>জমা দেওয়ার শেষ তারিখ</span><strong class="time"><?php echo cp_h($deadline !== '' ? $deadline : '—'); ?></strong></div></div>
    <div class="alert ok" style="margin-top:16px"><strong>আবেদন সফলভাবে জমা হয়েছে।</strong> আবেদনটি সংশ্লিষ্ট কার্যালয়ে দাখিল হয়েছে।</div>
    <div class="sec-title" style="margin-top:18px"><span class="num">১</span>মূল নিবন্ধনের তথ্য</div>
    <div class="kv">
    <?php cp_row('নাম (বাংলা)', $pick('name_bn')); cp_row('নাম (English)', $pick('name_en')); cp_row('জন্ম নিবন্ধন নম্বর', $pick('brn')); cp_row('জন্ম তারিখ', $pick('dob')); cp_row('লিঙ্গ', $pick('gender')); cp_row('পিতার নাম', $pick('father_bn')); cp_row('মাতার নাম', $pick('mother_bn')); cp_row('কার্যালয়', $pick('office')); ?>
    </div>
    <div class="sec-title"><span class="num">২</span>সংশোধনের অনুরোধ</div>
    <div class="kv">
    <?php
    if (!empty($d['corrections']) && is_array($d['corrections'])) {
        foreach ($d['corrections'] as $c) {
            cp_row(cp_info_label((string)($c['id'] ?? '')), (string)($c['val'] ?? ''));
        }
    } else {
        cp_row('সংশোধনের ধরন', $pick('correction_type'));
        cp_row('সংশোধিত নাম (বাংলা)', $pick('corrected_name_bn'));
        cp_row('সংশোধিত নাম (English)', $pick('corrected_name_en'));
        cp_row('সংশোধিত জন্ম তারিখ', $pick('corrected_dob'));
        cp_row('সংশোধিত লিঙ্গ', $pick('corrected_gender'));
    }
    cp_row('বিবরণ', $pick('correction_details'));
    ?>
    </div>
    <div class="sec-title"><span class="num">৩</span>তথ্য প্রদানকারী/আবেদনকারী</div>
    <div class="kv">
    <?php cp_row('সম্পর্ক', $pick('relation')); cp_row('আবেদনকারীর নাম', $pick('applicant_name')); cp_row('জন্ম নিবন্ধন নম্বর', $pick('applicant_brn')); cp_row('জন্ম তারিখ', $pick('applicant_dob')); cp_row('জাতীয় পরিচয়পত্র নম্বর', $pick('applicant_nid')); cp_row('মোবাইল', $pick('phone')); cp_row('ইমেইল', $pick('email')); cp_row('সংযুক্তি', $pick('attachments_note')); cp_row('স্থানীয় রেফারেন্স', $pick('application')); cp_row('জমার সময়', $pick('submitted_at')); ?>
    </div>
    <div class="notice">নিচের প্রিন্ট বাটনে ক্লিক করে আবেদনপত্রটি প্রিন্ট করে প্রয়োজনীয় কাগজপত্রসহ আগামী <strong><?php echo cp_h($deadline !== '' ? $deadline : '—'); ?></strong> তারিখের মধ্যে সংশ্লিষ্ট নিবন্ধকের নিকট দাখিল করুন। আবেদন পত্রের নম্বরটি সংরক্ষণ করুন।</div>
    <div class="actions no-print" style="margin-top:18px"><button type="button" class="btn btn-main" onclick="window.print()">প্রিন্ট / PDF</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a><a class="btn btn-ghost" href="<?php echo cp_h($cpSelf); ?>?restart=1">নতুন সংশোধন আবেদন</a></div>
    </div></div>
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
$hasSearch = !empty($st['search']['ubrn']) && !empty($st['captcha_ans']);
if ($hasSearch) {
    $form['brn'] = (string)$st['search']['ubrn'];
    $form['dob'] = (string)$st['search']['dob'];
}
$row = $hasSearch ? ($st['search']['rows'][0] ?? []) : [];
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
<main><div class="wrap">
<div class="steps"><span class="<?php echo $currentStep >= 1 ? 'on' : ''; ?>">১. জন্ম তথ্য সার্চ</span><span class="<?php echo $currentStep >= 2 ? 'on' : ''; ?>">২. তথ্য ও সংযুক্তি</span><span class="<?php echo $currentStep >= 3 ? 'on' : ''; ?>">৩. OTP ও জমা</span><span class="live-pill"><i></i> Live BDRIS</span></div>
<?php if ($cpBootError !== '') { ?>
<div class="alert"><strong>বিআরআইএস সংযোগে সমস্যা</strong><br><?php echo cp_h($cpBootError); ?><br><a class="btn btn-ghost" style="margin-top:8px" href="<?php echo cp_h($cpSelf); ?>?restart=1">আবার চেষ্টা করুন</a></div>
<?php } ?>
<?php if (is_array($cpFlash) && !empty($cpFlash['message'])) {
    $flashType = (string)($cpFlash['type'] ?? 'error');
    $flashClass = $flashType === 'success' ? 'alert ok' : ($flashType === 'info' ? 'alert info' : 'alert');
    echo '<div class="' . $flashClass . '">' . cp_h((string)$cpFlash['message']) . '</div>';
} ?>
<form method="post" action="<?php echo cp_h($cpSelf); ?>" enctype="multipart/form-data" novalidate>
<?php if (!$hasSearch) { ?>
<section class="card"><div class="card-head"><h1><span class="num">১</span>জন্ম তথ্য সার্চ</h1><p>জন্ম নিবন্ধন সনদ অনুযায়ী নম্বর ও জন্ম তারিখ দিয়ে সার্চ করুন।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>জন্ম নিবন্ধন নম্বর <b>*</b></span><input name="brn" inputmode="numeric" maxlength="17" value="<?php echo $v('brn'); ?>" placeholder="১৭ ডিজিট"></label>
<label class="field"><span>জন্ম তারিখ <b>*</b></span><input name="dob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('dob'); ?>" placeholder="DD/MM/YYYY"></label>
<label class="field full"><span>ক্যাপচা কোড <b>*</b></span><input name="captchaAns" autocomplete="off" placeholder="ছবিতে দেখা কোড"></label>
<?php if (!empty($st['captcha'])) { ?>
<div class="captcha-box full"><img src="data:image/png;base64,<?php echo cp_h($st['captcha']); ?>" alt="BDRIS captcha"><small>ছবিতে দেখা কোডটি লিখুন।</small></div>
<?php } else { ?>
<div class="alert full">ক্যাপচা লোড হয়নি; পেজ রিফ্রেশ করে আবার চেষ্টা করুন।</div>
<?php } ?>
</div>
<div class="actions" style="margin-top:16px"><button type="submit" name="cp_action" value="search" class="btn btn-main">জন্ম তথ্য সার্চ করুন</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a></div>
</div></section>
<?php } else { ?>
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
<div class="actions" style="margin-top:12px"><a class="btn btn-ghost" href="<?php echo cp_h($cpSelf); ?>?restart=1">ভিন্ন জন্ম তথ্য সার্চ</a></div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">২</span>সংশোধনের তথ্য</h1><p>যে তথ্যগুলো সংশোধন করতে চান শুধু সেগুলো পূরণ করুন; অপরিবর্তিত ঘর খালি রাখুন। কারণ: ভুল লিপিবদ্ধ করা হয়েছে।</p></div><div class="card-body">
<div class="grid2">
<label class="field"><span>সংশোধিত নাম (বাংলা)</span><input name="correctedNameBn" value="<?php echo $v('correctedNameBn'); ?>" placeholder="পূর্ণ নাম বাংলায়"></label>
<label class="field"><span>সংশোধিত নাম (English)</span><input name="correctedNameEn" value="<?php echo $v('correctedNameEn'); ?>" placeholder="FULL NAME IN ENGLISH"></label>
<label class="field"><span>সংশোধিত জন্ম তারিখ</span><input name="correctedDob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('correctedDob'); ?>" placeholder="DD/MM/YYYY"></label>
<label class="field"><span>সংশোধিত লিঙ্গ</span><select name="correctedGender"><option value="">প্রযোজ্য নয়</option><?php foreach ($cpGenders as $code => $label) { echo '<option value="' . cp_h($code) . '"' . $isSel($code, (string)$form['correctedGender']) . '>' . cp_h($label) . '</option>'; } ?></select></label>
<label class="field"><span>সংশোধিত পিতার নাম (বাংলা)</span><input name="correctedFatherBn" value="<?php echo $v('correctedFatherBn'); ?>"></label>
<label class="field"><span>সংশোধিত পিতার নাম (English)</span><input name="correctedFatherEn" value="<?php echo $v('correctedFatherEn'); ?>"></label>
<label class="field"><span>সংশোধিত মাতার নাম (বাংলা)</span><input name="correctedMotherBn" value="<?php echo $v('correctedMotherBn'); ?>"></label>
<label class="field"><span>সংশোধিত মাতার নাম (English)</span><input name="correctedMotherEn" value="<?php echo $v('correctedMotherEn'); ?>"></label>
<label class="field"><span>পিতা-মাতার কততম সন্তান</span><input name="correctedThChild" inputmode="numeric" maxlength="2" value="<?php echo $v('correctedThChild'); ?>" placeholder="১ থেকে ১৫"></label>
<label class="field"><span>জাতীয়তা</span><input name="correctedNationality" value="<?php echo $v('correctedNationality'); ?>" placeholder="যেমন: বাংলাদেশী"></label>
<label class="field"><span>জাতীয় পরিচয়পত্র নম্বর</span><input name="correctedNid" inputmode="numeric" maxlength="17" value="<?php echo $v('correctedNid'); ?>"></label>
<label class="field"><span>পাসপোর্ট নম্বর</span><input name="correctedPassport" value="<?php echo $v('correctedPassport'); ?>"></label>
<label class="field"><span>পিতার জাতীয়তা</span><input name="correctedFatherNationality" value="<?php echo $v('correctedFatherNationality'); ?>"></label>
<label class="field"><span>মাতার জাতীয়তা</span><input name="correctedMotherNationality" value="<?php echo $v('correctedMotherNationality'); ?>"></label>
<label class="field full"><span>সংশোধনের বিবরণ (ঐচ্ছিক)</span><textarea name="correctionDetails" rows="2" placeholder="কী সংশোধন করতে চান এবং কেন, সংক্ষেপে লিখুন"><?php echo $v('correctionDetails'); ?></textarea></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৩</span>তথ্য প্রদানকারী/আবেদনকারী</h1></div><div class="card-body">
<div class="grid2">
<label class="field"><span>নিবন্ধনকারীর সাথে সম্পর্ক <b>*</b></span><select name="relation"><?php foreach ($cpRelations as $code => $label) { echo '<option value="' . cp_h($code) . '"' . $isSel($code, (string)$form['relation']) . '>' . cp_h($label) . '</option>'; } ?></select></label>
<label class="field"><span>আবেদনকারীর নাম (English) <b>*</b></span><input name="applicantName" value="<?php echo $v('applicantName'); ?>" placeholder="MD ABDULLAH AL EMON"></label>
<label class="field"><span>আবেদনকারীর জন্ম নিবন্ধন নম্বর</span><input name="applicantBrn" inputmode="numeric" maxlength="17" value="<?php echo $v('applicantBrn'); ?>"><small>সম্পর্ক 'নিজ' হলে খালি রাখা যাবে।</small></label>
<label class="field"><span>আবেদনকারীর জন্ম তারিখ</span><input name="applicantDob" class="date" inputmode="numeric" maxlength="10" value="<?php echo $v('applicantDob'); ?>" placeholder="DD/MM/YYYY"></label>
<label class="field"><span>জাতীয় পরিচয়পত্র নম্বর (ঐচ্ছিক)</span><input name="applicantNid" inputmode="numeric" maxlength="17" value="<?php echo $v('applicantNid'); ?>"></label>
<label class="field"><span>মোবাইল নম্বর <b>*</b></span><input name="phone" inputmode="tel" maxlength="15" value="<?php echo $v('phone'); ?>" placeholder="01XXXXXXXXX"><small>সাধারণত ১১ ডিজিট; প্রয়োজনে শেষে + যোগ করা যাবে।</small></label>
<label class="field"><span>ইমেইল (ঐচ্ছিক)</span><input name="email" type="email" value="<?php echo $v('email'); ?>"></label>
<label class="field full"><span>আবেদনকারীর ঠিকানা (ঐচ্ছিক)</span><textarea name="applicantAddress" rows="2"><?php echo $v('applicantAddress'); ?></textarea></label>
</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৪</span>সংযুক্তি ও ঘোষণা</h1><p>সংশোধনের সহায়ক দলিল (জন্ম সনদ, এনআইডি, পাসপোর্ট ইত্যাদি) সংযুক্ত করুন।</p></div><div class="card-body">
<label class="field"><span>সংযুক্তি ফাইল (JPG, PNG, GIF বা PDF, সর্বোচ্চ ২MB)</span><input type="file" name="attachmentFile" accept=".jpg,.jpeg,.png,.gif,.pdf"></label>
<div class="actions" style="margin-top:10px"><button type="submit" name="cp_action" value="upload" class="btn btn-soft">সংযুক্তি আপলোড করুন</button></div>
<?php if ($attachments) { ?>
<div style="margin-top:10px">
<?php foreach ($attachments as $i => $a) { ?>
<div class="file-row"><span><?php echo cp_h((string)($a['original'] ?? 'সংযুক্তি')); ?> · <?php echo cp_h((string)($a['name'] ?? '')); ?></span><button type="submit" name="cp_action" value="remove_<?php echo (int)$i; ?>" class="btn btn-danger" style="padding:5px 9px;font-size:11px">সরান</button></div>
<?php } ?>
</div>
<?php } ?>
<label class="check" style="margin-top:14px"><input type="checkbox" name="declaration"<?php echo !empty($form['declaration']) ? ' checked' : ''; ?>> আমি সজ্ঞানে ঘোষণা করছি যে, উপরোক্ত তথ্য সঠিক এবং সংশোধনের পক্ষে প্রয়োজনীয় দলিল সংযুক্ত করেছি। <b>*</b></label>
<div class="actions" style="margin-top:12px"><button type="submit" name="cp_action" value="validate" class="btn btn-ghost">বিআরআইএস যাচাই</button><button type="submit" name="cp_action" value="send_otp" class="btn btn-main">OTP পাঠান</button><a class="btn btn-ghost" href="saved.php">সংরক্ষিত আবেদন</a></div>
<div class="notice">OTP পাঠানোর আগে তথ্য বিআরআইএস যাচাই করে নেওয়া হয়। OTP পাঠানোর পর কোডটি দিয়ে আবেদন জমা দিন।</div>
</div></section>

<section class="card"><div class="card-head"><h1><span class="num">৫</span>OTP ও আবেদন জমা</h1></div><div class="card-body">
<?php if ($otpSent) { ?>
<div class="otp-box">
<p style="margin:0 0 8px"><strong>OTP পাঠানো হয়েছে:</strong> <?php echo cp_h(cp_mask_phone((string)($st['otp_phone'] ?? ''))); ?></p>
<?php if (!empty($st['otp_sent_at'])) { ?><p class="muted" style="margin:0 0 10px">পাঠানোর সময়: <?php echo cp_h(date('d/m/Y, h:i A', (int)$st['otp_sent_at'])); ?></p><?php } ?>
<div class="grid2">
<label class="field full"><span>OTP কোড <b>*</b></span><input name="otp" inputmode="numeric" maxlength="8" value="<?php echo $v('otp'); ?>" placeholder="SMS-এ পাওয়া কোড"></label>
</div>
<div class="actions" style="margin-top:12px"><button type="submit" name="cp_action" value="submit" class="btn btn-main">OTP যাচাই ও আবেদন জমা দিন</button><button type="submit" name="cp_action" value="send_otp" class="btn btn-ghost">আবার OTP পাঠান</button></div>
<p class="muted" style="margin:10px 0 0">একটি মোবাইল নম্বরে সর্বোচ্চ ৫ বার OTP পাঠানো যায়; বারবার চেষ্টা করবেন না।</p>
</div>
<?php } else { ?>
<div class="notice" style="margin-top:0">OTP এখনো পাঠানো হয়নি। উপরের <strong>OTP পাঠান</strong> বাটনে ক্লিক করলে তথ্য যাচাই করে মোবাইলে কোড পাঠানো হবে।</div>
<?php } ?>
</div></section>
<?php } ?>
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
