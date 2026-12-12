<?php
declare(strict_types=1);

/**
 * Repdoc — SMPG webhook receiver.
 *
 * SMPG POSTs payment.paid / payment.rejected / payment.reopened /
 * payment.cancelled / payment.expired here, signed with
 * x-smpg-signature (HMAC-SHA256 over "<t>.<rawBody>"). Only a
 * verified payment.paid grants the subscription; processing is
 * idempotent (a request already decided returns 200 untouched).
 * external_order_id is our subscription_requests.id.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/smpg.php';

header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
if ($raw === false) $raw = '';
$sig = $_SERVER['HTTP_X_SMPG_SIGNATURE'] ?? null;

if (!repdoc_smpg_verify_signature($raw, is_string($sig) ? $sig : null)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'bad_signature']);
    exit;
}

$event = json_decode($raw, true);
if (!is_array($event)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'bad_json']);
    exit;
}

$type = (string) ($event['type'] ?? '');
$data = is_array($event['data'] ?? null) ? $event['data'] : [];
$requestId = (int) ($data['external_order_id'] ?? 0);
$amount = (int) round((float) ($data['amount'] ?? 0));

$db = repdoc_db();
if (!$db || $requestId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'bad_event']);
    exit;
}

try {
    $st = $db->prepare('SELECT * FROM subscription_requests WHERE id = ?');
    $st->execute([$requestId]);
    $req = $st->fetch();
    if (!$req) {
        // Unknown order: ack so SMPG stops retrying.
        echo json_encode(['ok' => true, 'ignored' => 'unknown_request']);
        exit;
    }

    if ($type === 'payment.paid') {
        if ((string) $req['status'] === 'approved') {
            echo json_encode(['ok' => true, 'duplicate' => true]);
            exit;
        }
        if ((string) $req['status'] !== 'pending') {
            echo json_encode(['ok' => true, 'ignored' => 'already_' . $req['status']]);
            exit;
        }
        // Amount must match the plan price we recorded at checkout.
        if ($amount !== (int) $req['price']) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'amount_mismatch']);
            exit;
        }
        $db->prepare("UPDATE subscription_requests SET status = 'approved', decided_at = ?, decided_by = 0 WHERE id = ? AND status = 'pending'")
           ->execute([date('Y-m-d H:i:s'), $requestId]);
        $expires = repdoc_subscription_grant(
            (int) $req['user_id'],
            (int) $req['months'],
            (int) $req['price'],
            'smpg',
            (string) $req['trx_id'],
            0
        );
        if ($expires === null) {
            // Let SMPG retry; admin can also grant manually.
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'grant_failed']);
            exit;
        }
        echo json_encode(['ok' => true, 'expires_at' => $expires]);
        exit;
    }

    if ($type === 'payment.rejected' || $type === 'payment.cancelled' || $type === 'payment.expired') {
        if ((string) $req['status'] === 'pending') {
            $db->prepare("UPDATE subscription_requests SET status = 'rejected', decided_at = ? WHERE id = ? AND status = 'pending'")
               ->execute([date('Y-m-d H:i:s'), $requestId]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($type === 'payment.reopened') {
        if ((string) $req['status'] === 'rejected') {
            $db->prepare("UPDATE subscription_requests SET status = 'pending', decided_at = NULL WHERE id = ? AND status = 'rejected'")
               ->execute([$requestId]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => true, 'ignored' => $type]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error']);
}
