<?php
declare(strict_types=1);

/**
 * Repdoc — SMPG checkout Ajax endpoint (public/subscribe/).
 *
 * GET  ?action=wallets&plan_key=monthly → receiving bKash/Nagad
 *      numbers for the plan amount (from SMPG /v1/store), or the
 *      manual bKash number when SMPG is not configured.
 * POST action=submit (csrf, plan_key, method, wallet_id, trx_id,
 *      sender_phone) → creates the subscription_requests row FIRST,
 *      then submits to SMPG; the signed webhook
 *      (smpg-webhook.php) is the only path that grants. When SMPG is
 *      off/unreachable the row stays pending for manual admin review.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/smpg.php';

header('Content-Type: application/json; charset=utf-8');
$out = static function (array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

$user = current_user();
if (!$user) $out(['ok' => false, 'message' => 'আগে লগইন করুন।'], 401);

$action = (string) ($_REQUEST['action'] ?? '');
$plan = repdoc_subscription_plan((string) ($_REQUEST['plan_key'] ?? ''));
if ($plan === null) $out(['ok' => false, 'message' => 'প্ল্যানটি পাওয়া যায়নি।'], 400);
$amount = (int) $plan['price'];

if ($action === 'wallets') {
    if (repdoc_smpg_enabled()) {
        $res = repdoc_smpg_wallets($amount);
        if ($res['ok']) {
            $out(['ok' => true, 'smpg' => true, 'amount' => $amount, 'store' => $res['data']]);
        }
    }
    $bkash = repdoc_subscription_settings()['bkash_number'];
    $out(['ok' => true, 'smpg' => false, 'amount' => $amount,
          'wallets' => $bkash !== '' ? [['method' => 'bkash', 'number' => $bkash]] : []]);
}

if ($action === 'submit') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
        $out(['ok' => false, 'message' => 'নিরাপত্তা টোকেন মিলেনি — পেজ রিফ্রেশ করুন।'], 400);
    }
    $method = (string) ($_POST['method'] ?? 'bkash') === 'nagad' ? 'nagad' : 'bkash';
    $walletId = substr(trim((string) ($_POST['wallet_id'] ?? '')), 0, 64);
    $trxId = (string) ($_POST['trx_id'] ?? '');
    $sender = trim((string) ($_POST['sender_phone'] ?? ''));
    if (!preg_match('/^01[3-9]\d{8}$/', preg_replace('/\D/', '', $sender) ?? '')) {
        $out(['ok' => false, 'message' => 'সঠিক মোবাইল নম্বর দিন (01XXXXXXXXX)।'], 400);
    }

    $created = repdoc_subscription_request_create((int) $user['id'], (string) $plan['key'], $trxId, $sender, $method);
    if (!$created['ok']) $out(['ok' => false, 'message' => $created['message']], 400);
    $requestId = (int) ($created['id'] ?? 0);

    if (repdoc_smpg_enabled() && $requestId > 0) {
        $webhook = repdoc_canonical('public/subscribe/smpg-webhook.php');
        $res = repdoc_smpg_submit_payment(
            $requestId, $amount, $method, $walletId,
            strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $trxId) ?? ''),
            $sender, (string) ($user['fullname'] ?? ''), $webhook
        );
        if ($res['ok']) {
            $pid = (string) ($res['data']['id'] ?? $res['data']['payment_id'] ?? '');
            if ($pid !== '' && ($db = repdoc_db())) {
                try {
                    $db->prepare('UPDATE subscription_requests SET smpg_payment_id = ? WHERE id = ?')
                       ->execute([substr($pid, 0, 64), $requestId]);
                } catch (Throwable $e) {}
            }
            $out(['ok' => true, 'status' => 'verifying',
                  'message' => 'পেমেন্ট জমা হয়েছে — যাচাই হচ্ছে। অনুমোদন হলেই সাবস্ক্রিপশন চালু হয়ে যাবে।']);
        }
        // SMPG unreachable/rejected the submit: keep the pending row
        // for manual admin review instead of losing the payment.
        $out(['ok' => true, 'status' => 'pending_manual',
              'message' => 'পেমেন্ট অনুরোধ জমা হয়েছে — ম্যানুয়াল যাচাইয়ে সাবস্ক্রিপশন চালু হবে।']);
    }

    $out(['ok' => true, 'status' => 'pending_manual', 'message' => $created['message']]);
}

$out(['ok' => false, 'message' => 'অজানা অ্যাকশন।'], 400);
