<?php
/**
 * TCB Card PHP — API ক্লায়েন্ট
 *
 * TCB Card Sheba অ্যাপের "frontend" হেডারগুলো এখানে তৈরি হয়।
 * সতর্কতা: এই ফাইলে অ্যাপের অথ অ্যালগরিদমের ধ্রুবক অংশ আছে —
 * এগুলো সার্ভার-সাইডেই থাকবে। এই ফাইল ব্রাউজারে পাঠানো HTML/JS-এ
 * কখনো অন্তর্ভুক্ত করবে না, আর এর মান চ্যাট/রিপোর্ট/মেমোরিতে
 * লিখবে না।
 *
 * গঠন (Blutter disassembly থেকে পুনরুদ্ধার, captcha-get লাইভ
 * পরীক্ষায় যাচাই করা — HTTP 200):
 *   basic-auth-code           = ধ্রুবক + yyyyMMdd + ধ্রুবক
 *   basic-auth-code-frontend  = ধ্রুবক + yyyy + ধ্রুবক + MM + ধ্রুবক + dd + ধ্রুবক
 *   Authorization             = "Basic " + base64(username + ":" + password)
 *   username                  = ধ্রুবক + yyyyMMdd + ধ্রুবক
 *   password                  = ধ্রুবক + dd + ধ্রুবক + MMyyyy + ধ্রুবক
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * তারিখের অংশ (Asia/Dhaka স্থানীয় সময়)।
 */
function tcb_date_parts(): array
{
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
    return [
        'yyyy'     => $now->format('Y'),  // 2026
        'MM'       => $now->format('m'),  // 12
        'dd'       => $now->format('d'),  // 01
        'yyyyMMdd' => $now->format('Ymd'), // 20261201
        'MMyyyy'   => $now->format('mY'),  // 122026
    ];
}

/**
 * generateBasicAuthCode() — basic-auth-code হেডার।
 */
function tcb_basic_auth_code(): string
{
    $d = tcb_date_parts();
    return 'UPO-0904' . $d['yyyyMMdd'] . '003201857ASE';
}

/**
 * generateBasicAuthCodeFrontend() — basic-auth-code-frontend হেডার।
 */
function tcb_basic_auth_code_frontend(): string
{
    $d = tcb_date_parts();
    return 'TcFnQr' . $d['yyyy'] . '03K4' . $d['MM'] . '57F' . $d['dd'] . 'NaS';
}

/**
 * generateFrontendUsername() — Basic অথের username।
 */
function tcb_frontend_username(): string
{
    $d = tcb_date_parts();
    return 'AlL0oATcV25' . $d['yyyyMMdd'] . '2458*09gkl';
}

/**
 * generateFrontendPassword() — Basic অথের password।
 */
function tcb_frontend_password(): string
{
    $d = tcb_date_parts();
    return 'paSsjHG*(klTcV' . $d['dd'] . 'eShlo0' . $d['MMyyyy'] . '25(j23KI';
}

/**
 * generateFrontendBasicAuth() — Authorization হেডার।
 */
function tcb_frontend_basic_auth(): string
{
    $plain = tcb_frontend_username() . ':' . tcb_frontend_password();
    return 'Basic ' . base64_encode($plain);
}

/**
 * প্রতি সেশনে একবার তৈরি করা ডিভাইস পরিচয়।
 * (লাইভ পরীক্ষায় দেখা গেছে captcha-get-এ সার্ভার deviceSerial /
 * api-info কঠোরভাবে যাচাই করে না। তবে সার্চ ধাপে 403 আসছে —
 * তাই deviceSerial আসল Android ID-র মতো রাখা হলো: ১৬ hex অক্ষর,
 * কোনো WEB- prefix ছাড়া, যাতে ফরম্যাট যাচাই থাকলেও না আটকায়।)
 */
function tcb_device_identity(): array
{
    if (empty($_SESSION['tcb_device_serial'])) {
        $_SESSION['tcb_device_serial'] = bin2hex(random_bytes(8));
    }
    if (empty($_SESSION['tcb_api_info'])) {
        $_SESSION['tcb_api_info'] = 'Android 13 (SDK 33); Manufacturer: Generic; '
            . 'Model: Web Client; Board: web; Device: web; '
            . 'Serial: ' . $_SESSION['tcb_device_serial'];
    }
    return [
        'deviceSerial' => $_SESSION['tcb_device_serial'],
        'api-info'     => $_SESSION['tcb_api_info'],
    ];
}

/**
 * buildHeadersFontEnd() — ৭টি frontend হেডার (অ্যাপের ক্রমেই)।
 */
function tcb_headers(): array
{
    $device = tcb_device_identity();
    return [
        'Accept: application/json',
        'basic-auth-code: ' . tcb_basic_auth_code(),
        'api-info: ' . $device['api-info'],
        'basic-auth-code-frontend: ' . tcb_basic_auth_code_frontend(),
        'Authorization: ' . tcb_frontend_basic_auth(),
        'deviceSerial: ' . $device['deviceSerial'],
        'app-version: ' . TCB_APP_VERSION,
    ];
}

/**
 * cURL দিয়ে TCB API-তে একটা POST কল।
 *
 * @param string $endpoint  যেমন 'captcha-get'
 * @param array  $options   ['json' => array] অথবা ['multipart' => ['fields'=>[], 'files'=>['field'=>'/path']]]
 * @return array ['http'=>int, 'data'=>mixed|null, 'raw'=>string, 'error'=>string|null]
 */
function tcb_api_post(string $endpoint, array $options = []): array
{
    $url = TCB_API_BASE . $endpoint;
    $ch = curl_init($url);
    if ($ch === false) {
        return ['http' => 0, 'data' => null, 'raw' => '', 'error' => 'cURL চালু করা যায়নি।'];
    }

    $headers = tcb_headers();
    $postFields = null;

    if (isset($options['json'])) {
        $headers[] = 'Content-Type: application/json';
        $postFields = json_encode($options['json'], JSON_UNESCAPED_UNICODE);
    } elseif (isset($options['multipart'])) {
        $postFields = [];
        foreach ($options['multipart']['fields'] ?? [] as $k => $v) {
            $postFields[$k] = (string) $v;
        }
        foreach ($options['multipart']['files'] ?? [] as $field => $path) {
            if (!is_file($path)) {
                curl_close($ch);
                return ['http' => 0, 'data' => null, 'raw' => '', 'error' => "ফাইল পাওয়া যায়নি: {$field}"];
            }
            // সার্ভারে পাঠানো ফাইলের নাম হবে শুধু basename (পথের '..' বা '/'
            // যাবে না) আর MIME হবে আসল ছবির ধরন। নইলে আপলোডের পথে থাকা
            // '..' ফাইলের নামে চলে যায়, সার্ভার সেটাকে পাথ-ট্রাভার্সাল
            // সন্দেহে 403 দিতে পারে; MIME না দিলে octet-stream যায়।
            $mime = @mime_content_type($path);
            if ($mime === false || $mime === '') {
                $mime = 'application/octet-stream';
            }
            $postFields[$field] = new CURLFile($path, $mime, basename($path));
        }
        // multipart-এ Content-Type curl নিজে (boundary-সহ) বসায়।
    }

    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postFields,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => TCB_API_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => false,
    ]);

    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $errmsg = curl_error($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['http' => 0, 'data' => null, 'raw' => '', 'error' => "সার্ভারে পৌঁছানো যায়নি (cURL #{$errno}): {$errmsg}"];
    }

    $data = json_decode($raw, true);
    return [
        'http'  => $http,
        'data'  => is_array($data) ? $data : null,
        'raw'   => (string) $raw,
        'error' => null,
    ];
}

/**
 * HTTP 419 এলে অ্যাপ যেমন সেশন মুছে দেয়, PHP-তেও তাই:
 * আপলোড মুছে, সেশন শেষ করে, শুরুতে ফেরত।
 */
function tcb_handle_419(array $result): void
{
    if (($result['http'] ?? 0) === 419) {
        tcb_clear_uploads();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('Location: index.php?err=session_expired');
        exit;
    }
}

/**
 * সেশনে রাখা আপলোড ফাইলগুলো মুছে ফেলা।
 */
function tcb_clear_uploads(): void
{
    foreach (['card_image_path', 'face_image_path'] as $key) {
        $path = $_SESSION[$key] ?? null;
        if (is_string($path) && is_file($path)) {
            @unlink($path);
        }
        unset($_SESSION[$key]);
    }
}

/**
 * সার্ভারের রেসপন্স থেকে দেখানোর মতো বার্তা বের করা।
 * (অ্যাপ OTP-তে 404 হলে data["message"] দেখায়।)
 */
function tcb_server_message(array $result, string $fallback): string
{
    $data = $result['data'] ?? null;
    if (is_array($data)) {
        foreach (['message', 'error'] as $k) {
            if (!empty($data[$k]) && is_string($data[$k])) {
                return $data[$k];
            }
        }
        if (isset($data['data']) && is_array($data['data'])) {
            foreach (['message', 'error'] as $k) {
                if (!empty($data['data'][$k]) && is_string($data['data'][$k])) {
                    return (string) $data['data'][$k];
                }
            }
        }
    }
    return $fallback;
}
