<?php
declare(strict_types=1);

/**
 * Public Pdf Tools — AJAX process endpoint (guest).
 * Guards: CSRF + own math captcha + per-IP rate limit.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';
require_once dirname(__DIR__) . '/src/pdf_tools_public.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pub_reply(array $payload): never
{
    $payload['csrf'] = csrf_token();
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    pub_reply(['ok' => false, 'error' => 'ভুল অনুরোধ।']);
}
if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    pub_reply(['ok' => false, 'error' => 'সেশন মেয়াদোত্তীর্ণ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।']);
}
if (!repdoc_math_captcha_verify(isset($_POST['captcha_answer']) ? (string) $_POST['captcha_answer'] : null)) {
    pub_reply(['ok' => false, 'error' => 'ক্যাপচার উত্তর ভুল হয়েছে — আবার চেষ্টা করুন।']);
}
$ip = function_exists('repdoc_request_ip') ? (string) repdoc_request_ip() : (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$limit = repdoc_rate_limit('pdf_pub', $ip, 15, 3600);
if (empty($limit['ok'])) {
    pub_reply(['ok' => false, 'error' => 'অনেকবার চেষ্টা করা হয়েছে — এক ঘণ্টা পরে আবার চেষ্টা করুন।']);
}

$slug = (string) ($_POST['tool'] ?? '');
$defs = pdf_pub_defs();
if (!isset($defs[$slug])) {
    pub_reply(['ok' => false, 'error' => 'অজানা টুল।']);
}
if (!isset($_FILES['files'])) {
    pub_reply(['ok' => false, 'error' => 'কোনো ফাইল পাওয়া যায়নি।']);
}

$opt = pdf_pub_options($slug, $_POST);
if (!$opt['ok']) {
    pub_reply(['ok' => false, 'error' => $opt['error']]);
}
$stored = pdf_pub_store($slug, $_FILES['files']);
if (!$stored['ok']) {
    pub_reply(['ok' => false, 'error' => $stored['error']]);
}
$result = pdf_pub_run($slug, (string) $stored['job_id'], (string) $opt['engine'], $opt['options']);
if (!$result['ok']) {
    pub_reply(['ok' => false, 'error' => $result['error']]);
}

pub_reply([
    'ok' => true,
    'items' => $result['items'],
    'download_url' => repdoc_url('pdf-tools/download.php') . '?job=' . rawurlencode((string) $result['job_id']) . '&t=' . rawurlencode((string) $result['token']),
]);
