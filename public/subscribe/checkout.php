<?php
declare(strict_types=1);

/**
 * Repdoc — SMPG checkout Ajax endpoint (public/subscribe/).
 *
 * GET  ?action=wallets&plan_key=monthly → receiving bKash/Nagad
 *      numbers for the plan amount (from SMPG /v1/store), or the
 *      manual bKash number when SMPG is not configured.
 * GET  ?action=status[&request_id=N] → the user's latest (or given)
 *      payment request state for the payment-page polling UI:
 *      pending/approved/rejected + receipt data.
 * POST action=submit (csrf, plan_key, method, wallet_id, trx_id,
 *      sender_phone, sent_amount?) → creates the
 *      subscription_requests row FIRST, then submits to SMPG with
 *      the claimed sent_amount (so the owner's Telegram approval
 *      shows the real claimed amount); the signed webhook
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

if ($action === 'status') {
    $req = null;
    $rid = (int) ($_REQUEST['request_id'] ?? 0);
    if ($rid > 0 && ($db = repdoc_db())) {
        try {
            $st = $db->prepare('SELECT * FROM subscription_requests WHERE id = ? AND user_id = ?');
            $st->execute([$rid, (int) $user['id']]);
            $req = $st->fetch() ?: null;
        } catch (Throwable $e) {}
    }
    if (!$req) $req = repdoc_subscription_user_latest_request((int) $user['id']);
    if (!$req) $out(['ok' => true, 'status' => 'none']);
    $plan = repdoc_subscription_plan((string) $req['plan_key']);
    $out([
        'ok' => true,
        'status' => (string) $req['status'],
        'request_id' => (int) $req['id'],
        'order_id' => 'RD-' . (int) $req['id'],
        'plan_key' => (string) $req['plan_key'],
        'plan_label' => $plan['label'] ?? (string) $req['plan_key'],
        'price' => (int) $req['price'],
        'received_amount' => (int) ($req['received_amount'] ?? 0),
        'granted_days' => (int) ($req['granted_days'] ?? 0),
        'method' => (string) ($req['payment_method'] ?? 'bkash'),
        'trx_id' => (string) $req['trx_id'],
        'sender_phone' => (string) $req['sender_phone'],
        'created_at' => (string) ($req['created_at'] ?? ''),
        'decided_at' => (string) ($req['decided_at'] ?? ''),
        'subscription_until' => user_subscription_until((int) $user['id']),
    ]);
}

$plan = repdoc_subscription_plan((string) ($_REQUEST['plan_key'] ?? ''));
if ($plan === null) $out(['ok' => false, 'message' => 'প্ল্যানটি পাওয়া যায়নি।'], 400);
$amount = (int) $plan['price'];

if ($action === 'wallets') {
    if (repdoc_smpg_enabled()) {
        $res = repdoc_smpg_wallets($amount);
        if ($res['ok']) {
            $raw = [];
            if (isset($res['data']['wallets']) && is_array($res['data']['wallets'])) $raw = $res['data']['wallets'];
            elseif (isset($res['data']['store']['wallets']) && is_array($res['data']['store']['wallets'])) $raw = $res['data']['store']['wallets'];
            $wallets = [];
            foreach ($raw as $w) {
                if (!is_array($w)) continue;
                $method = (string) ($w['method'] ?? $w['type'] ?? '');
                $number = (string) ($w['number'] ?? $w['phone'] ?? $w['wallet_number'] ?? '');
                if ($number === '') continue;
                $wallets[] = [
                    'method' => $method === 'nagad' ? 'nagad' : 'bkash',
                    'number' => $number,
                    'wallet_id' => (string) ($w['id'] ?? $w['wallet_id'] ?? ''),
                ];
            }
            $out(['ok' => true, 'smpg' => true, 'amount' => $amount, 'wallets' => $wallets, 'store' => $res['data']]);
        }
    }
    $bkash = repdoc_subscription_settings()['bkash_number'];
    $out(['ok' => true, 'smpg' => false, 'amount' => $amount,
          'wallets' => $bkash !== '' ? [['method' => 'bkash', 'number' => $bkash, 'wallet_id' => '']] : []]);
}

if ($action === 'submit') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
        $out(['ok' => false, 'code' => 'csrf', 'message' => 'নিরাপত্তা টোকেন মিলেনি — পেজ রিফ্রেশ করুন।'], 400);
    }
    $method = (string) ($_POST['method'] ?? 'bkash') === 'nagad' ? 'nagad' : 'bkash';
    $walletId = substr(trim((string) ($_POST['wallet_id'] ?? '')), 0, 64);
    $trxId = (string) ($_POST['trx_id'] ?? '');
    $sender = preg_replace('/\D/', '', (string) ($_POST['sender_phone'] ?? '')) ?? '';
    if (str_starts_with($sender, '880') && strlen($sender) === 13) $sender = '0' . substr($sender, 3);
    if (!preg_match('/^01[3-9]\d{8}$/', $sender)) {
        $out(['ok' => false, 'code' => 'sender', 'message' => 'সঠিক মোবাইল নম্বর দিন (01XXXXXXXXX)।'], 400);
    }
    $sentAmount = (int) preg_replace('/\D/', '', (string) ($_POST['sent_amount'] ?? '')) ;
    if ($sentAmount < 0 || $sentAmount > 100000) {
        $out(['ok' => false, 'code' => 'sent_amount', 'message' => 'পাঠানো পরিমাণ ঠিকমতো লিখুন।'], 400);
    }

    $created = repdoc_subscription_request_create((int) $user['id'], (string) $plan['key'], $trxId, $sender, $method, '', $sentAmount);
    if (!$created['ok']) $out(['ok' => false, 'code' => (string) ($created['code'] ?? 'create'), 'message' => $created['message']], 400);
    $requestId = (int) ($created['id'] ?? 0);
    $claimAmount = $sentAmount > 0 ? $sentAmount : $amount;

    if (repdoc_smpg_enabled() && $requestId > 0) {
        $webhook = repdoc_canonical('public/subscribe/smpg-webhook.php');
        $res = repdoc_smpg_submit_payment(
            $requestId, $claimAmount, $method, $walletId,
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
            $out(['ok' => true, 'status' => 'verifying', 'request_id' => $requestId,
                  'message' => 'পেমেন্ট জমা হয়েছে — যাচাই হচ্ছে (সর্বোচ্চ ৫ মিনিট)। অনুমোদন হলেই সাবস্ক্রিপশন চালু হয়ে যাবে, খবর ইমেইলেও পাবেন।']);
        }
        // SMPG unreachable/rejected the submit: keep the pending row
        // for manual admin review instead of losing the payment.
        $out(['ok' => true, 'status' => 'pending_manual', 'request_id' => $requestId,
              'message' => 'পেমেন্ট অনুরোধ জমা হয়েছে — ম্যানুয়াল যাচাইয়ে সাবস্ক্রিপশন চালু হবে।']);
    }

    $out(['ok' => true, 'status' => 'pending_manual', 'request_id' => $requestId, 'message' => $created['message']]);
}

$out(['ok' => false, 'message' => 'অজানা অ্যাকশন।'], 400);
