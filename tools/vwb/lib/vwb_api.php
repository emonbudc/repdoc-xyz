<?php
/**
 * VWB এক পাতার আবেদন — ব্যাকএন্ড প্রক্সি (খসড়া)
 *
 * কাজ: ব্রাউজার থেকে dwavwb.gov.bd-তে সরাসরি কল যায় না (CORS + সেশন কুকি)।
 * এই ফাইলটি একই হোস্টে রেখে index.html-এর fetch() কলগুলো এখানে পাঠাতে হবে।
 *
 * এন্ডপয়েন্ট (POST, JSON: {"action": "...", "data": {...}}):
 *   - generateOtp : POST https://dwavwb.gov.bd/vwb/generateOtp
 *   - submitForm  : POST https://dwavwb.gov.bd/vwb/applicant/vgd/form (JSON)
 *   - geo         : GET  https://dwavwb.gov.bd/vwb/public-geo/{districts|upazilas|unions}
 *
 * সেশন: generateOtp সার্ভার-সাইড সেশন কুকি দেয়; পরের কলগুলোতে একই কুকি
 * লাগে। তাই প্রতি ব্যবহারকারীর জন্য আলাদা কুকি-জার ফাইল রাখা হয়েছে
 * (token কুকিতে দেওয়া হয়)। প্রোডাকশনে টোকেন শক্তিশালী করুন ও জার
 * ফাইল নিয়মিত মুছুন।
 *
 * অমীমাংসিত (লাইভ পরীক্ষা ছাড়া এগোনো যাবে না):
 *   - OTP যাচাইয়ের এন্ডপয়েন্ট: generateOtp-র পর সার্ভার কোথায়
 *     রিডাইরেক্ট করে / OTP পাতাটি কী POST করে — আসল NID+মোবাইল দিয়ে
 *     একবার generateOtp চালিয়ে দেখতে হবে।
 *   - PayStation ক্যাপচা: টোকেন ব্রাউজার থেকে আসে (recaptchaResponse),
 *     প্রক্সি শুধু ফরওয়ার্ড করে।
 *   - পেমেন্ট প্রদানকারী/ব্যাংক/শাখার তালিকার এন্ডপয়েন্ট এখনো অজানা
 *     (সরাসরি আনতে গেলে 403) — লাইভ ব্রাউজারে নেটওয়ার্ক ট্যাব থেকে
 *     দেখে নিতে হবে।
 */
declare(strict_types=1);

require_once __DIR__ . '/guard.php';

define('VWB_BASE', 'https://dwavwb.gov.bd/vwb');
define('COOKIE_DIR', __DIR__ . '/sessions');

function jar_path(string $token): string
{
    if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) {
        http_response_code(400);
        exit(json_encode(['isError' => true, 'errorMsg' => 'Invalid session token']));
    }
    if (!is_dir(COOKIE_DIR)) {
        mkdir(COOKIE_DIR, 0700, true);
    }
    return COOKIE_DIR . '/jar_' . $token . '.txt';
}

function vwb_call(string $method, string $path, $body, string $jar, bool $is_json = true): array
{
    $ch = curl_init(VWB_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 70,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36',
        CURLOPT_HTTPHEADER => ['Accept: application/json, text/html, */*'],
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($is_json) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json; charset=utf-8', 'Accept: application/json']);
        } else {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
    }
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $resp === false ? '' : $resp];
}

header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $input['action'] ?? '';
$data = $input['data'] ?? [];
$token = $_COOKIE['vwb_session'] ?? '';
if ($token === '') {
    $token = bin2hex(random_bytes(16));
    setcookie('vwb_session', $token, time() + 3600, '/', '', true, true);
}
$jar = jar_path($token);

switch ($action) {
    case 'generateOtp':
        // data: applicationType, shopNumber, applicationNumber, applicantNameEn,
        // applicationNid, applicationDob, applicantGender, divisionIdPresent,
        // districtIdPresent, upazilaIdPresent, unionIdPresent, declarationAccepted,
        // recaptchaResponse
        [$code, $resp] = vwb_call('POST', '/generateOtp', $data, $jar, false);
        http_response_code($code >= 200 && $code < 400 ? 200 : $code);
        echo json_encode(['http' => $code, 'body' => $resp]);
        break;

    case 'submitForm':
        // data: পুরো ফরমের JSON (index.html যেভাবে পাঠায়)
        [$code, $resp] = vwb_call('POST', '/applicant/vgd/form', $data, $jar, true);
        http_response_code(200);
        echo $resp !== '' ? $resp : json_encode(['isError' => true, 'errorMsg' => 'Empty response']);
        break;

    case 'geo':
        // data: {kind: districts|upazilas|unions, parent: id}
        $kind = $data['kind'] ?? '';
        $parent = (int) ($data['parent'] ?? 0);
        $q = $kind === 'districts' ? 'divisionId' : ($kind === 'upazilas' ? 'districtId' : 'upazilaId');
        [$code, $resp] = vwb_call('GET', "/public-geo/{$kind}?{$q}={$parent}", null, $jar);
        http_response_code(200);
        echo $resp !== '' ? $resp : '[]';
        break;

    default:
        http_response_code(400);
        echo json_encode(['isError' => true, 'errorMsg' => 'Unknown action']);
}
