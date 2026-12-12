<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

/**
 * BDRIS Tools — per-user saved villages Ajax endpoint (2026-12-12).
 * Non-Balua offices only in the UI; Balua's hardcoded list is
 * untouched. Selecting a saved village fills the existing manual
 * fields, so the submitted address format never changes.
 */

require __DIR__ . '/guard.php';
require_once REPDOC_ROOT . '/src/user_villages.php';

function uv_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$uvUid = bt_my_user_id();
$uvAction = (string) ($_GET['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify_request()) {
    uv_json(['ok' => false, 'code' => 'csrf', 'message' => 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।'], 403);
}
if ($uvUid <= 0) {
    uv_json(['ok' => false, 'message' => 'লগইন প্রয়োজন'], 403);
}

if ($uvAction === 'list') {
    uv_json(['ok' => true, 'villages' => uv_list($uvUid, (int) ($_POST['office_id'] ?? 0))]);
}
if ($uvAction === 'save') {
    $res = uv_save($uvUid, (int) ($_POST['id'] ?? 0), $_POST);
    uv_json($res, $res['ok'] ? 200 : 422);
}
if ($uvAction === 'delete') {
    $res = uv_delete($uvUid, (int) ($_POST['id'] ?? 0));
    uv_json($res, $res['ok'] ? 200 : 404);
}
uv_json(['ok' => false, 'message' => 'অজানা অনুরোধ'], 400);
