<?php
declare(strict_types=1);

/**
 * Repdoc — grace notice scheduled-send trigger (2026-12-13).
 *
 * Token endpoint (no admin session): POST only, header X-Grace-Token
 * checked against the sha256 hash below. mode=dry-run returns counts
 * and sends nothing. mode=send is hard-gated to
 * 2026-12-13 11:00:00–23:59:59 Asia/Dhaka and sends one batch
 * (limit default 25, max 50) per call; repeat until remaining = 0.
 * Idempotent via mail_log (see src/grace_notice_mail.php).
 */

define('REPDOC_NO_AUTO_SESSION', true);
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/grace_notice_mail.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function grace_trigger_reply(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    grace_trigger_reply(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

// sha256 of the trigger token; the token itself is never stored in code.
$expectedHash = 'bc1376b1f3c3adae5a14bfc0d60d71d2cfeb50149682f260698fcacf3830f34c';
$given = (string) ($_SERVER['HTTP_X_GRACE_TOKEN'] ?? '');
if ($given === '' || !hash_equals($expectedHash, hash('sha256', $given))) {
    grace_trigger_reply(403, ['ok' => false, 'error' => 'forbidden']);
}

$mode = (string) ($_POST['mode'] ?? '');
if (!in_array($mode, ['dry-run', 'send'], true)) {
    grace_trigger_reply(400, ['ok' => false, 'error' => 'bad_mode']);
}

$db = repdoc_db();
if (!$db) {
    grace_trigger_reply(503, ['ok' => false, 'error' => 'db_unavailable']);
}

try {
    if ($mode === 'dry-run') {
        $counts = repdoc_grace_notice_counts($db);
        grace_trigger_reply(200, [
            'ok' => true,
            'mode' => 'dry-run',
            'eligible_remaining' => $counts['eligible_remaining'],
            'already_sent' => $counts['already_sent'],
            'window' => repdoc_grace_notice_send_window(),
        ]);
    }

    $window = repdoc_grace_notice_send_window();
    if ($window !== 'ok') {
        grace_trigger_reply(403, ['ok' => false, 'error' => $window, 'sent' => 0]);
    }

    $limit = (int) ($_POST['limit'] ?? 25);
    $limit = max(1, min(50, $limit));
    $result = repdoc_grace_notice_send_batch($db, $limit);
    grace_trigger_reply(200, [
        'ok' => true,
        'mode' => 'send',
        'sent' => $result['sent'],
        'failed' => $result['failed'],
        'remaining' => $result['remaining'],
    ]);
} catch (Throwable $e) {
    error_log('grace-notice-trigger failed: ' . $e->getMessage());
    grace_trigger_reply(500, ['ok' => false, 'error' => 'internal']);
}
