<?php
declare(strict_types=1);

/**
 * Temp Mail — AJAX endpoint (guest).
 * Guards: CSRF + per-IP rate limits. The mailbox account lives in the
 * visitor's session (see src/temp_mail.php); actions:
 *   state    → current address (if any) + preferred domain
 *   create   → new mailbox; POST name = custom local part, empty = random
 *   messages → inbox list for the session mailbox
 *   message  → one message body; POST id
 *   delete   → delete the mailbox and clear the session
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/temp_mail.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function tm_reply(array $payload): never
{
    $payload['csrf'] = csrf_token();
    $a = tm_account();
    $payload['address'] = $a['address'] ?? null;
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    tm_reply(['ok' => false, 'error' => 'ভুল অনুরোধ।']);
}
if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    tm_reply(['ok' => false, 'error' => 'সেশন মেয়াদোত্তীর্ণ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।']);
}

$ip = function_exists('repdoc_request_ip') ? (string) repdoc_request_ip() : (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$action = (string) ($_POST['action'] ?? '');

if ($action === 'create' || $action === 'delete') {
    $limit = repdoc_rate_limit('tm_create', $ip, 10, 3600);
    if (empty($limit['ok'])) {
        tm_reply(['ok' => false, 'error' => 'অনেকবার অ্যাড্রেস তৈরি করা হয়েছে — এক ঘণ্টা পরে আবার চেষ্টা করুন।']);
    }
} elseif ($action === 'messages' || $action === 'message') {
    $limit = repdoc_rate_limit('tm_read', $ip, 300, 3600);
    if (empty($limit['ok'])) {
        tm_reply(['ok' => false, 'error' => 'অনেকবার ইনবক্স দেখা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন।']);
    }
}

switch ($action) {
    case 'state':
        tm_reply(['ok' => true, 'domain' => tm_preferred_domain()]);

    case 'create':
        $raw = trim((string) ($_POST['name'] ?? ''));
        if ($raw !== '') {
            $name = tm_clean_name($raw);
            if ($name === null) {
                tm_reply(['ok' => false, 'error' => 'নামটি ঠিক নয় — শুধু ইংরেজি ছোট হাতের অক্ষর, সংখ্যা, ডট (.), ড্যাশ (-) ও আন্ডারস্কোর (_) ব্যবহার করুন (৩–৩০ অক্ষর)।']);
            }
            $r = tm_start($name);
        } else {
            $r = tm_start('');
        }
        tm_reply($r);

    case 'messages':
        tm_reply(tm_messages());

    case 'message':
        tm_reply(tm_message((string) ($_POST['id'] ?? '')));

    case 'delete':
        tm_reply(tm_delete_account());

    default:
        tm_reply(['ok' => false, 'error' => 'অজানা অনুরোধ।']);
}
