<?php
declare(strict_types=1);

/** Pdf Tools — AJAX convert endpoint (upload + run + summary JSON). */

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pdf_convert_reply(array $payload): never
{
    $payload['csrf'] = csrf_token();
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    pdf_convert_reply(['ok' => false, 'error' => 'ভুল অনুরোধ।']);
}
if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
    pdf_convert_reply(['ok' => false, 'error' => 'সেশন মেয়াদোত্তীর্ণ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।']);
}

$slug = (string) ($_POST['tool'] ?? '');
$defs = pdf_tools_defs();
if (!isset($defs[$slug])) {
    pdf_convert_reply(['ok' => false, 'error' => 'অজানা টুল।']);
}
$gate = pdf_tools_gate($slug);
if (!$gate['ok']) {
    pdf_convert_reply(['ok' => false, 'error' => $gate['message']]);
}
$me = current_user();
if ($me === null) {
    pdf_convert_reply(['ok' => false, 'error' => 'লগইন প্রয়োজন।']);
}
if (!isset($_FILES['pdf'])) {
    pdf_convert_reply(['ok' => false, 'error' => 'কোনো ফাইল পাওয়া যায়নি।']);
}

$stored = pdf_tools_store_upload((int) $me['id'], $_FILES['pdf']);
if (!$stored['ok']) {
    pdf_convert_reply(['ok' => false, 'error' => $stored['error']]);
}

$result = pdf_tools_convert($me, $slug, (string) $stored['job_id']);
if (!$result['ok']) {
    pdf_convert_reply(['ok' => false, 'error' => $result['error']]);
}

// Display-ready summary items (Bengali labels; the JS renders them raw).
$stats = $result['stats'];
$meta = $result['meta'];
$items = [
    ['label' => 'মোট রেকর্ড', 'value' => $result['records']],
    ['label' => 'মোট পেজ', 'value' => $result['pages']],
];
if ($slug === 'voter-list') {
    if (isset($stats['active'])) $items[] = ['label' => 'সক্রিয় ভোটার', 'value' => (int) $stats['active']];
    if (isset($stats['cancelled']) && is_array($stats['cancelled'])) $items[] = ['label' => 'কর্তনকৃত', 'value' => count($stats['cancelled'])];
    if (!empty($meta['area_name'])) $items[] = ['label' => 'এলাকা', 'value' => (string) $meta['area_name']];
    if (!empty($meta['upazila'])) $items[] = ['label' => 'উপজেলা', 'value' => (string) $meta['upazila']];
} else {
    if (isset($stats['male'])) $items[] = ['label' => 'ছেলে', 'value' => (int) $stats['male']];
    if (isset($stats['female'])) $items[] = ['label' => 'মেয়ে', 'value' => (int) $stats['female']];
    if (!empty($meta['book_bn'])) $items[] = ['label' => 'বই নম্বর', 'value' => (string) $meta['book_bn']];
    if (!empty($meta['union'])) $items[] = ['label' => 'ইউনিয়ন', 'value' => (string) $meta['union']];
}

pdf_convert_reply([
    'ok' => true,
    'job_id' => $result['job_id'],
    'orig_name' => $result['orig_name'],
    'items' => $items,
    // Apex host on purpose: the tools subdomain's host-level login
    // guard bounces cookieless requests (phone download managers) to
    // the login page; /public/ on the apex is reachable and the job
    // token in the URL is the credential.
    'download_url' => 'https://repdoc.xyz' . repdoc_url('public/pdf-download.php') . '?tool=' . rawurlencode($slug) . '&job=' . rawurlencode((string) $result['job_id']) . '&t=' . rawurlencode((string) ($result['token'] ?? '')),
]);
