<?php
declare(strict_types=1);

/**
 * BDRIS "Muse থেকে খসড়ায়" — token intake endpoint.
 *
 * Deliberately does NOT load guard.php: Muse posts here with the
 * one-draft link token as its only credential (64-hex, 15-minute
 * life, SHA-256 hash stored — see src/claude_draft.php). The link
 * can only SEND; nothing about the draft is ever read back here.
 *
 * Paths:
 *   POST ?action=data   JSON {token, person?, father?, mother?}
 *                       each person: {nameBn, nameEn, number, dob,
 *                       fatherBn, fatherEn, motherBn, motherEn,
 *                       villageBn, villageEn, villageForce?;
 *                       person also thChild (1-11) + phone}
 *                       (the autofill box shape; dob DD/MM/YYYY).
 *                       Village: father's first, then mother's;
 *                       response `village.status` unmatched means
 *                       offer options and re-post the choice as
 *                       person village + villageForce:true.
 *   POST ?action=file   multipart {token, slot: person|father|mother, file}
 *                       JPG/PNG; processed server-side, waits as a
 *                       pending thumbnail for the owner's confirm.
 *   GET  ?t=<token>     plain status page (no draft data shown).
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/bdris_tools.php';
require_once REPDOC_ROOT . '/src/photo_relay.php';
require_once REPDOC_ROOT . '/src/bdris_drafts.php';
require_once REPDOC_ROOT . '/src/claude_draft.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

function cr_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cr_ip(): string
{
    if (function_exists('repdoc_request_ip')) {
        return (string) repdoc_request_ip();
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function cr_limit(string $bucket, int $max, int $window): bool
{
    if (!function_exists('repdoc_rate_limit')) {
        return true;
    }
    try {
        $r = repdoc_rate_limit($bucket, cr_ip(), $max, $window);
        return !empty($r['ok']);
    } catch (Throwable $e) {
        return true;
    }
}

function cr_fail(string $code): void
{
    $map = [
        'not_found' => [404, 'লিংকটি সঠিক নয়'],
        'expired' => [410, 'লিংকটির মেয়াদ শেষ হয়ে গেছে — ফর্ম থেকে নতুন লিংক নিন'],
        'cancelled' => [410, 'লিংকটি বাতিল করা হয়েছে — ফর্ম থেকে নতুন লিংক নিন'],
        'disabled' => [403, 'এই সুবিধাটি এখন বন্ধ আছে'],
        'invalid' => [422, 'তথ্য সঠিক আকারে পাঠান'],
        'invalid_person' => [422, 'ব্যক্তির নম্বর বা জন্ম তারিখ সঠিক নয়'],
        'invalid_slot' => [422, 'সংযুক্তির ঘর সঠিক নয় — person, father বা mother দিন'],
        'invalid_type' => [422, 'শুধু JPG বা PNG ছবি দিন'],
        'too_large' => [422, 'ছবির আকার বেশি বড়'],
        'unavailable' => [500, 'এখন পাঠানো যাচ্ছে না — আবার চেষ্টা করুন'],
    ];
    [$http, $msg] = $map[$code] ?? [422, 'অনুরোধটি সঠিক নয়'];
    cr_json(['ok' => false, 'code' => $code, 'message' => $msg], $http);
}

$crAction = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

if ($crAction === 'data') {
    if (!cr_limit('claude_data', 30, 600)) {
        cr_json(['ok' => false, 'code' => 'rate', 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    $in = [];
    if (str_contains($ct, 'application/json')) {
        $j = json_decode((string) file_get_contents('php://input'), true);
        $in = is_array($j) ? $j : [];
    } else {
        $in = $_POST;
        foreach (['person', 'father', 'mother'] as $k) {
            if (isset($in[$k]) && is_string($in[$k])) {
                $decoded = json_decode($in[$k], true);
                $in[$k] = is_array($decoded) ? $decoded : null;
            }
        }
    }
    $token = trim((string) ($in['token'] ?? ''));
    $res = md_receive_data($token, $in);
    if (empty($res['ok'])) {
        cr_fail((string) ($res['code'] ?? 'invalid'));
    }
    cr_json([
        'ok' => true,
        'message' => 'তথ্য খসড়ায় পৌঁছেছে',
        'fields_filled' => (int) ($res['fields_filled'] ?? 0),
        'notes' => $res['notes'] ?? [],
        // Village outcome: status unmatched means neither parent's
        // village is on the Balua list — offer WhatsApp options,
        // then re-post the choice as person.villageBn/villageEn
        // with villageForce:true on this same link.
        'village' => $res['village'] ?? null,
    ]);
}

if ($crAction === 'file') {
    if (!cr_limit('claude_file', 30, 600)) {
        cr_json(['ok' => false, 'code' => 'rate', 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $token = trim((string) ($_POST['token'] ?? ''));
    $slot = trim((string) ($_POST['slot'] ?? ''));
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])
        || (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        cr_json(['ok' => false, 'code' => 'invalid', 'message' => 'ছবি নির্বাচন করুন'], 422);
    }
    $res = md_receive_file(
        $token,
        $slot,
        (string) ($_FILES['file']['tmp_name'] ?? ''),
        (int) ($_FILES['file']['size'] ?? 0)
    );
    if (empty($res['ok'])) {
        cr_fail((string) ($res['code'] ?? 'invalid'));
    }
    cr_json(['ok' => true, 'message' => 'ছবি খসড়ায় পৌঁছেছে', 'slot' => $slot]);
}

if ($crAction !== '') {
    cr_json(['ok' => false, 'code' => 'unknown', 'message' => 'অজানা অনুরোধ'], 400);
}

// Plain status page for a human who opens the link — shows no data.
$crToken = trim((string) ($_GET['t'] ?? ''));
$crLive = $crToken !== '' ? md_link_live($crToken) : ['link' => null, 'code' => 'not_found'];
$crTitle = 'Muse থেকে খসড়ায়';
$crMsg = 'এই লিংকটি Muse-কে WhatsApp-এ পাঠান। ছবি আগে পাঠানো থাকলে Muse তথ্য ও তিনটি ছবি খসড়ায় পাঠিয়ে দেবে।';
if ($crLive['code'] === 'expired') {
    $crMsg = 'লিংকটির মেয়াদ শেষ হয়ে গেছে — ফর্ম থেকে নতুন লিংক নিন।';
} elseif ($crLive['code'] === 'cancelled') {
    $crMsg = 'লিংকটি বাতিল করা হয়েছে — ফর্ম থেকে নতুন লিংক নিন।';
} elseif ($crLive['code'] !== 'ok') {
    $crMsg = 'লিংকটি সঠিক নয়।';
    http_response_code(404);
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title><?php echo htmlspecialchars($crTitle, ENT_QUOTES, 'UTF-8'); ?> — BDRIS Tools</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
body{margin:0;font-family:'Anek Bangla',sans-serif;background:#eef3fb;color:#141a26;min-height:100vh;display:grid;place-items:center;padding:16px;box-sizing:border-box}
.card{background:#fff;border:1px solid #e4e8f0;border-radius:16px;box-shadow:0 18px 44px rgba(2,8,23,.16);max-width:420px;width:100%;padding:26px 22px;text-align:center;box-sizing:border-box}
h1{font-size:20px;margin:0 0 10px}
p{margin:0;font-size:15px;font-weight:600;line-height:1.65;color:#3d4659}
</style>
</head>
<body>
<div class="card">
<h1><?php echo htmlspecialchars($crTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
<p><?php echo htmlspecialchars($crMsg, ENT_QUOTES, 'UTF-8'); ?></p>
</div>
</body>
</html>
