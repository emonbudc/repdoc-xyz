<?php
declare(strict_types=1);

/**
 * Repdoc — device-approval endpoint (JSON only).
 *
 * Actions:
 *  - GET  ?action=poll    — the logged-in (old) device asks whether a
 *                           new device is waiting for its approval.
 *  - GET  ?action=status  — the waiting (new) device asks whether its
 *                           request was approved; on approval this very
 *                           response performs the login + binding.
 *  - POST action=approve|reject (old device, CSRF-protected; approve
 *    also requires the code shown on the NEW device's screen)
 *  - POST action=cancel   (the waiting device cancels its own request)
 *
 * The path is exempt from the per-request idle/device guard in
 * bootstrap (polling must not count as activity); every action does its
 * own auth checks below.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$json = static function (array $payload, int $code = 200): void {
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');

if ($action === 'poll') {
    $user = current_user();
    if ($user === null) {
        $json(['ok' => false, 'pending' => null]);
    }
    $userId = (int) $user['id'];
    // The binding moved away from this browser (another device was
    // approved): tell the shell to bounce to the login page.
    $row = repdoc_device_row($userId);
    if ($row !== null && !repdoc_device_cookie_matches($userId)) {
        $json(['ok' => true, 'kicked' => true, 'pending' => null]);
    }
    $req = repdoc_device_request_pending_for_user($userId);
    $json([
        'ok'      => true,
        'pending' => $req ? [
            'id'         => (int) $req['id'],
            'label'      => (string) $req['label'],
            'created_at' => (string) $req['created_at'],
            'expires_at' => (string) $req['expires_at'],
        ] : null,
    ]);
}

if ($action === 'status') {
    $req = repdoc_device_request_by_cookie();
    if ($req === null) {
        $json(['ok' => false, 'state' => 'none', 'error' => 'অনুরোধ পাওয়া যায়নি — আবার লগইন করুন।']);
    }
    $status = (string) $req['status'];
    if ($status === 'pending' && strtotime((string) $req['expires_at']) < time()) {
        $status = 'expired';
    }
    if ($status === 'pending') {
        $json(['ok' => true, 'state' => 'pending']);
    }
    if ($status === 'approved') {
        $dest = repdoc_device_request_complete($req);
        if ($dest === null) {
            $json(['ok' => false, 'state' => 'error', 'error' => 'লগইন সম্পূর্ণ করা যায়নি — আবার চেষ্টা করুন।']);
        }
        $json(['ok' => true, 'state' => 'approved', 'redirect' => $dest]);
    }
    // rejected / expired: drop the waiting cookie so the form is clean.
    repdoc_device_set_cookie(REPDOC_DEVICE_PENDING_COOKIE, '', time() - 3600);
    if ($status === 'rejected') {
        $json(['ok' => false, 'state' => 'rejected', 'error' => 'অনুরোধটি বাতিল করা হয়েছে।']);
    }
    $json(['ok' => false, 'state' => 'expired', 'error' => 'অনুরোধের মেয়াদ শেষ হয়ে গেছে — আবার লগইন করুন।']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'approve' || $action === 'reject')) {
    $user = current_user();
    if ($user === null) {
        $json(['ok' => false, 'error' => 'not_logged_in'], 401);
    }
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $json(['ok' => false, 'error' => 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।', 'csrf' => csrf_token()], 403);
    }
    $requestId = (int) ($_POST['request_id'] ?? 0);
    if ($action === 'approve') {
        // Approval requires the code shown on the NEW device's screen —
        // it is never sent to or displayed on this (old) device.
        $res = repdoc_device_request_approve($requestId, (int) $user['id'], (string) ($_POST['code'] ?? ''));
        $json(['ok' => $res['ok'], 'csrf' => csrf_token(), 'error' => $res['error'], 'cancelled' => $res['cancelled']]);
    }
    $done = repdoc_device_request_decide($requestId, (int) $user['id'], false);
    $json(['ok' => $done, 'csrf' => csrf_token(), 'error' => $done ? '' : 'অনুরোধটি আর সক্রিয় নেই।']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cancel') {
    repdoc_device_request_cancel_own();
    $json(['ok' => true]);
}

$json(['ok' => false, 'error' => 'Unknown action.'], 400);
