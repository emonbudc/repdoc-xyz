<?php
declare(strict_types=1);

/**
 * BDRIS photo relay — web endpoints (Phase 2, step 2ka).
 *
 * Deliberately does NOT load guard.php: the phone page is reached by
 * scanning a QR code on a phone that is NOT logged in. Its only
 * credential is the relay token itself (64-hex, single use, 10-minute
 * life, SHA-256 hash stored server-side — see src/photo_relay.php).
 *
 * Paths:
 *   POST ?action=create   logged-in browser session (same access rule
 *                         as the BDRIS tools) → mints a token + QR SVG.
 *   POST ?action=create_session
 *                         same login rule → mints ONE session token
 *                         (15 min) whose phone page lists every empty
 *                         attachment slot; each slot takes one photo.
 *   GET  ?t=<token>       the phone page: attachment name only (or, for
 *                         a session token, the slot list), camera /
 *                         gallery buttons, in-browser compression.
 *   GET  ?action=session_status&t=<token>
 *                         JSON slot statuses for the session phone
 *                         page's live refresh (token-authenticated).
 *   POST ?action=upload   multipart {token, file[, slot]} → stores the
 *                         photo under love/relay/ and marks the token
 *                         (or the addressed session slot) received.
 *                         The laptop form then polls form.php
 *                         ?action=relay_poll / relay_poll_session,
 *                         which uploads the photo to BDRIS under the
 *                         laptop's own BDRIS session. The phone never
 *                         sees BDRIS or any applicant data.
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/bdris_tools.php';
require_once REPDOC_ROOT . '/src/photo_relay.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

function relay_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function relay_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function relay_ip(): string
{
    if (function_exists('repdoc_request_ip')) {
        return (string) repdoc_request_ip();
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function relay_limit(string $bucket, string $subject, int $max, int $window): bool
{
    if (!function_exists('repdoc_rate_limit')) {
        return true;
    }
    try {
        $r = repdoc_rate_limit($bucket, $subject, $max, $window);
        return !empty($r['ok']);
    } catch (Throwable $e) {
        return true;
    }
}

function relay_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'repdoc.xyz');
    $path = (string) ($_SERVER['SCRIPT_NAME'] ?? '/tools/bdris-tools/relay.php');
    return ($https ? 'https' : 'http') . '://' . $host . $path;
}

/**
 * Shared phone-page stylesheet — Ant + Bento tokens in Repdoc's
 * established application (Anek Bangla only, Ant blue #1677ff primary
 * with the UDC-style blue gradient on primary actions, white card
 * surfaces on the forms.css paper tone, 4/8/12/16/24/32 spacing rhythm,
 * every interaction state explicit). Used by both the message page
 * and the upload page so the two never drift apart.
 */
function relay_page_css(): string
{
    return <<<'CSS'
:root{--primary:#1677ff;--primary-deep:#0958d9;--primary-soft:#eef4ff;--ink:#111827;--ink-soft:#314766;--muted:#66758c;--line:#dfe7f2;--line-strong:#cfdcf0;--paper:#f4f7fc;--card:#fff;--success:#16a34a;--success-soft:#f0fdf4;--danger:#dc2626;--danger-soft:#fef2f2;--warning:#d97706;--warning-soft:#fffbeb;--radius:16px;--radius-sm:12px;--shadow:0 1px 2px rgba(16,48,110,.04),0 18px 40px -24px rgba(16,48,110,.18)}
*{box-sizing:border-box}
body{margin:0;font-family:'Anek Bangla','Noto Sans Bengali',system-ui,sans-serif;background:var(--paper);background-image:radial-gradient(900px 320px at 50% -180px,rgba(22,119,255,.08),transparent 68%),linear-gradient(180deg,#f8fbff 0,#f4f7fc 420px,#f4f7fc 100%);color:var(--ink);line-height:1.55;-webkit-font-smoothing:antialiased}
.wrap{width:min(480px,calc(100% - 32px));margin:0 auto;padding:24px 0 40px}
.brand{display:flex;align-items:center;gap:12px;background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:14px 16px;margin-bottom:16px}
.brand img{height:38px;width:auto;display:block;flex:0 0 auto}
.brand-copy{display:flex;flex-direction:column;min-width:0}
.brand-copy strong{font-size:16px;line-height:1.3;font-weight:700;color:var(--ink)}
.brand-copy small{font-size:12px;color:var(--muted);line-height:1.4}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;margin-bottom:16px}
.card-label{font-size:12px;font-weight:600;letter-spacing:.2px;color:var(--muted);margin:0 0 4px}
.attach{font-size:19px;font-weight:700;line-height:1.4;margin:0;overflow-wrap:anywhere}
.hint{color:var(--muted);font-size:13.5px;margin:8px 0 0}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.chip{display:inline-flex;align-items:center;gap:6px;background:var(--primary-soft);color:var(--ink-soft);border:1px solid var(--line);border-radius:999px;padding:5px 11px;font-size:12px;font-weight:600}
.chip svg{width:13px;height:13px;flex:0 0 auto}
.btn{appearance:none;display:flex;align-items:center;justify-content:center;gap:10px;width:100%;min-height:52px;border:1px solid transparent;border-radius:var(--radius-sm);padding:13px 16px;font:inherit;font-weight:600;font-size:16px;line-height:1.25;cursor:pointer;text-decoration:none;transition:background .18s,border-color .18s,box-shadow .18s,transform .06s}
.btn svg{width:20px;height:20px;flex:0 0 auto}
.btn:focus-visible{outline:3px solid rgba(22,119,255,.35);outline-offset:2px}
.btn:active{transform:translateY(1px)}
.btn-main{background:linear-gradient(180deg,#4096ff,#1677ff);border-color:var(--primary);color:#fff;box-shadow:0 10px 20px -12px rgba(22,119,255,.65)}
.btn-main:hover{background:linear-gradient(180deg,#69b1ff,#4096ff);color:#fff}
.btn-ghost{background:#fff;border-color:var(--line-strong);color:#153a7a;box-shadow:0 1px 2px rgba(15,40,80,.04)}
.btn-ghost:hover{background:#f5f9ff;border-color:#b8ccec;color:var(--primary-deep)}
.btn[disabled],.btn.is-disabled{opacity:.55;cursor:not-allowed;box-shadow:none;transform:none;pointer-events:none}
.btn.is-success{background:linear-gradient(180deg,#22c55e,#16a34a);border-color:var(--success);color:#fff;box-shadow:0 10px 20px -12px rgba(22,163,74,.6);opacity:1;cursor:default}
.btn .spin{width:18px;height:18px;flex:0 0 auto;border-radius:50%;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;animation:relay-spin .7s linear infinite}
@keyframes relay-spin{to{transform:rotate(360deg)}}
.actions{display:grid;gap:12px}
.preview{display:none;margin-top:16px}
.preview figure{margin:0;background:var(--paper);border:1px solid var(--line);border-radius:var(--radius-sm);padding:8px;text-align:center}
.preview img{max-width:100%;max-height:300px;border-radius:8px;display:block;margin:0 auto}
.preview .meta{color:var(--muted);font-size:13px;margin-top:8px;text-align:center;word-break:break-all}
.bar{display:none;height:8px;background:var(--line);border-radius:99px;overflow:hidden;margin-top:16px}
.bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#4096ff,#1677ff);border-radius:99px;transition:width .15s}
.status{display:none;align-items:flex-start;gap:10px;margin-top:16px;border-radius:var(--radius-sm);padding:12px 14px;font-size:15px;line-height:1.5;border:1px solid transparent}
.status svg{width:20px;height:20px;flex:0 0 auto;margin-top:1px}
.status.ok{display:flex;background:var(--success-soft);border-color:#bbf7d0;color:#166534}
.status.bad{display:flex;background:var(--danger-soft);border-color:#fecaca;color:#991b1b}
.state-ico{width:64px;height:64px;border-radius:50%;display:grid;place-items:center;margin:4px auto 16px}
.state-ico svg{width:32px;height:32px}
.state-ico.ok{background:var(--success-soft);color:var(--success);border:1px solid #bbf7d0}
.state-ico.warn{background:var(--warning-soft);color:var(--warning);border:1px solid #fde68a}
.state-ico.bad{background:var(--danger-soft);color:var(--danger);border:1px solid #fecaca}
.msg-card{text-align:center;padding:28px 24px}
.msg-card h1{font-size:20px;line-height:1.4;margin:0 0 8px;font-weight:700}
.msg-card p{margin:0;color:var(--muted);font-size:15px;line-height:1.65}
CSS;
}

/** Small inline-SVG icon set (stroke style matches the BDRIS forms). */
function relay_icon(string $name): string
{
    $paths = [
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
    ];
    $p = $paths[$name] ?? $paths['info'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Generic phone-side message page — never leaks why beyond the basics. */
function relay_message_page(string $title, string $body, int $code = 200, string $state = 'bad'): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $icon = ['ok' => 'check', 'warn' => 'clock', 'bad' => 'link'][$state] ?? 'link';
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="theme-color" content="#1677ff">'
        . '<title>' . relay_h($title) . ' — Repdoc</title>'
        . '<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com">'
        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
        . '<style>' . relay_page_css() . '</style></head><body>'
        . '<div class="wrap">'
        . '<div class="brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40"><span class="brand-copy"><strong>Repdoc</strong><small>BDRIS Tools — ফোন থেকে ছবি পাঠান</small></span></div>'
        . '<div class="card msg-card"><div class="state-ico ' . relay_h($state) . '">' . relay_icon($icon) . '</div>'
        . '<h1>' . relay_h($title) . '</h1><p>' . relay_h($body) . '</p></div>'
        . '</div></body></html>';
    exit;
}

$relayAction = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

/* ── Create (logged-in laptop/desktop browser) ───────────────────── */
if ($relayAction === 'create') {
    if (!is_logged_in() || !(is_admin() || has_birth_search_access())) {
        relay_json(['ok' => false, 'message' => 'অনুমতি নেই — আগে লগইন করুন'], 403);
    }
    if (!pr_enabled()) {
        relay_json(['ok' => false, 'message' => 'ফোন থেকে ছবি নেওয়ার সুবিধাটি এখন বন্ধ আছে'], 403);
    }
    $u = current_user();
    $uid = $u ? (int) ($u['id'] ?? 0) : 0;
    if (!relay_limit('relay_create', 'u' . $uid . '|' . relay_ip(), 10, 600)) {
        relay_json(['ok' => false, 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    $in = [];
    if (str_contains($ct, 'application/json')) {
        $j = json_decode((string) file_get_contents('php://input'), true);
        $in = is_array($j) ? $j : [];
    } else {
        $in = $_POST;
    }
    $type = (int) ($in['type'] ?? 0);
    $typeName = trim((string) ($in['typeName'] ?? ''));
    if ($type <= 0) {
        relay_json(['ok' => false, 'message' => 'আগে সংযুক্তির ধরন নির্বাচন করুন'], 422);
    }
    // The relay is bound to the birth form's BDRIS state (ff_sid),
    // which the form page stored in this very session.
    $sid = (string) ($_SESSION['ff_sid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
        relay_json(['ok' => false, 'message' => 'ফর্মের পেজটি একবার রিফ্রেশ করে আবার চেষ্টা করুন'], 422);
    }
    $made = pr_create($uid, 'birth', $sid, $type, $typeName !== '' ? $typeName : ('সংযুক্তি #' . $type));
    if ($made === null) {
        relay_json(['ok' => false, 'message' => 'QR কোড তৈরি করা যায়নি — আবার চেষ্টা করুন'], 500);
    }
    $url = relay_base_url() . '?t=' . $made['raw'];
    relay_json([
        'ok' => true,
        'token' => $made['raw'],
        'url' => $url,
        'qr_svg' => pr_qr_svg($url),
        'attachment_name' => (string) ($made['row']['attachment_name'] ?? ''),
        'expires_at' => (string) ($made['row']['expires_at'] ?? ''),
        'ttl' => 600,
    ]);
}

/* ── Create session (logged-in laptop/desktop browser) ─────────── */
if ($relayAction === 'create_session') {
    if (!is_logged_in() || !(is_admin() || has_birth_search_access())) {
        relay_json(['ok' => false, 'message' => 'অনুমতি নেই — আগে লগইন করুন'], 403);
    }
    if (!pr_enabled()) {
        relay_json(['ok' => false, 'message' => 'ফোন থেকে ছবি নেওয়ার সুবিধাটি এখন বন্ধ আছে'], 403);
    }
    $u = current_user();
    $uid = $u ? (int) ($u['id'] ?? 0) : 0;
    if (!relay_limit('relay_create', 'u' . $uid . '|' . relay_ip(), 10, 600)) {
        relay_json(['ok' => false, 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $ct = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    $in = [];
    if (str_contains($ct, 'application/json')) {
        $j = json_decode((string) file_get_contents('php://input'), true);
        $in = is_array($j) ? $j : [];
    } else {
        $in = $_POST;
    }
    $slotsIn = isset($in['slots']) && is_array($in['slots']) ? $in['slots'] : [];
    $slots = [];
    foreach ($slotsIn as $s) {
        if (!is_array($s)) {
            continue;
        }
        $t = (int) ($s['type'] ?? 0);
        if ($t <= 0) {
            continue;
        }
        $slots[] = ['type' => $t, 'name' => trim((string) ($s['typeName'] ?? ''))];
    }
    if ($slots === []) {
        relay_json(['ok' => false, 'message' => 'কোনো খালি সংযুক্তি পাওয়া যায়নি'], 422);
    }
    // Bound to the birth form's BDRIS state (ff_sid), as with create.
    $sid = (string) ($_SESSION['ff_sid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
        relay_json(['ok' => false, 'message' => 'ফর্মের পেজটি একবার রিফ্রেশ করে আবার চেষ্টা করুন'], 422);
    }
    $made = pr_create_session($uid, 'birth', $sid, $slots);
    if ($made === null) {
        relay_json(['ok' => false, 'message' => 'QR কোড তৈরি করা যায়নি — আবার চেষ্টা করুন'], 500);
    }
    $url = relay_base_url() . '?t=' . $made['raw'];
    $slotOut = [];
    foreach ($made['slots'] as $s) {
        $slotOut[] = ['type' => (int) $s['attachment_type'], 'name' => (string) $s['attachment_name'], 'status' => (string) $s['status']];
    }
    relay_json([
        'ok' => true,
        'token' => $made['raw'],
        'url' => $url,
        'qr_svg' => pr_qr_svg($url),
        'expires_at' => (string) ($made['row']['expires_at'] ?? ''),
        'ttl' => 900,
        'slots' => $slotOut,
    ]);
}

/* ── Upload (phone, token-authenticated) ─────────────────────────── */
if ($relayAction === 'upload') {
    if (!relay_limit('relay_upload', relay_ip(), 30, 600)) {
        relay_json(['ok' => false, 'message' => 'অনেকবার চেষ্টা হয়েছে — কিছুক্ষণ পরে আবার চেষ্টা করুন'], 429);
    }
    $token = trim((string) ($_POST['token'] ?? ''));
    $row = pr_find($token);
    if ($row === null) {
        relay_json(['ok' => false, 'message' => 'লিংকটি সঠিক নয়'], 404);
    }
    // Session tokens address ONE slot per upload: the session parent
    // row resolves to the slot row named by the `slot` (attachment
    // type) field; every check below then runs against the slot row.
    $target = $row;
    $mode = (string) ($row['mode'] ?? 'single');
    if ($mode === 'session' || $mode === 'slot') {
        $parent = $mode === 'session' ? $row : pr_get((int) ($row['session_id'] ?? 0));
        if ($parent === null || (string) ($parent['mode'] ?? '') !== 'session') {
            relay_json(['ok' => false, 'message' => 'লিংকটি সঠিক নয়'], 404);
        }
        if (pr_is_expired($parent) || (string) $parent['status'] === 'expired') {
            pr_session_expire((int) $parent['id']);
            relay_json(['ok' => false, 'message' => 'লিংকটির মেয়াদ শেষ হয়ে গেছে — ল্যাপটপ থেকে নতুন QR কোড নিন'], 410);
        }
        if ($mode === 'slot') {
            $target = $row;
        } else {
            $slotType = (int) ($_POST['slot'] ?? 0);
            $slot = $slotType > 0 ? pr_slot_find((int) $parent['id'], $slotType) : null;
            if ($slot === null) {
                relay_json(['ok' => false, 'message' => 'সংযুক্তির স্লটটি পাওয়া যায়নি'], 422);
            }
            $target = $slot;
        }
    }
    if ((string) $target['status'] === 'received') {
        relay_json(['ok' => false, 'message' => $mode === 'single' ? 'এই লিংকে ইতিমধ্যে ছবি পাঠানো হয়েছে' : 'এই স্লটে ইতিমধ্যে ছবি পাঠানো হয়েছে'], 409);
    }
    if ((string) $target['status'] !== 'pending' || pr_is_expired($target)) {
        if ($mode === 'single') {
            pr_mark_expired((int) $target['id']);
        } else {
            pr_session_expire((int) ($target['session_id'] ?? 0));
        }
        relay_json(['ok' => false, 'message' => 'লিংকটির মেয়াদ শেষ হয়ে গেছে — ল্যাপটপ থেকে নতুন QR কোড নিন'], 410);
    }
    $row = $target;
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        relay_json(['ok' => false, 'message' => 'ছবি নির্বাচন করুন'], 422);
    }
    $f = $_FILES['file'];
    if ((int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        relay_json(['ok' => false, 'message' => 'ছবি আপলোডে সমস্যা হয়েছে'], 422);
    }
    $tmp = (string) ($f['tmp_name'] ?? '');
    $size = (int) ($f['size'] ?? 0);
    $cap = pr_upload_cap();
    if ($size <= 0 || $size > $cap) {
        relay_json(['ok' => false, 'message' => 'ছবির আকার বেশি বড় — ছোট করে আবার চেষ্টা করুন'], 422);
    }
    $mime = '';
    if (function_exists('mime_content_type')) {
        $mime = (string) @mime_content_type($tmp);
    }
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? '';
    if ($ext === '') {
        relay_json(['ok' => false, 'message' => 'শুধু JPG বা PNG ছবি দিন'], 422);
    }
    $dir = pr_dir();
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $dir . $name;
    if (!@move_uploaded_file($tmp, $dest)) {
        relay_json(['ok' => false, 'message' => 'ছবি সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন'], 500);
    }
    @chmod($dest, 0600);
    if (!pr_mark_received((int) $row['id'], $dest)) {
        @unlink($dest);
        relay_json(['ok' => false, 'message' => 'এই লিংকটি আর ব্যবহার করা যাচ্ছে না'], 409);
    }
    relay_json(['ok' => true, 'message' => 'ছবি পাঠানো হয়েছে']);
}

/* ── Session status (phone page live refresh, token-auth) ─────── */
if ($relayAction === 'session_status') {
    $token = trim((string) ($_GET['t'] ?? ''));
    $row = pr_find($token);
    if ($row === null || (string) ($row['mode'] ?? '') !== 'session') {
        relay_json(['ok' => false, 'message' => 'লিংকটি সঠিক নয়'], 404);
    }
    $expired = pr_is_expired($row) || (string) $row['status'] === 'expired';
    if ($expired) {
        pr_session_expire((int) $row['id']);
        relay_json(['ok' => true, 'expired' => true, 'complete' => false, 'slots' => []]);
    }
    $slots = [];
    $done = 0;
    foreach (pr_session_slots((int) $row['id']) as $s) {
        $st = (string) $s['status'];
        if ($st === 'consumed') {
            $done++;
        }
        $slots[] = ['type' => (int) $s['attachment_type'], 'status' => $st];
    }
    $total = count($slots);
    relay_json([
        'ok' => true,
        'expired' => false,
        'complete' => $total > 0 && $done === $total,
        'done' => $done,
        'total' => $total,
        'slots' => $slots,
    ]);
}

/** The session phone page: one card per attachment slot. */
function relay_session_page(array $parent, string $token): void
{
    $slots = pr_session_slots((int) $parent['id']);
    $capMb = rtrim(rtrim(number_format(pr_upload_cap() / 1048576, 1, '.', ''), '0'), '.');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $chipFor = static function (string $st): array {
        switch ($st) {
            case 'received':
                return ['sent', 'পাঠানো হয়েছে'];
            case 'consumed':
                return ['done', 'গৃহীত হয়েছে'];
            case 'expired':
                return ['done', 'মেয়াদ শেষ'];
            default:
                return ['wait', 'অপেক্ষমাণ'];
        }
    };
    $icoCam = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3.5"/></svg>';
    $icoGal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>';
    $icoSend = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>';
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#1677ff">
<title>ছবি পাঠান — Repdoc</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style><?php echo relay_page_css(); ?>
.send-wrap{margin-top:16px}
.slot-top{display:flex;align-items:flex-start;gap:12px}
.slot-top>div{flex:1;min-width:0}
.slot-chip{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:5px 11px;font-size:12px;font-weight:700;border:1px solid var(--line);background:var(--primary-soft);color:var(--ink-soft)}
.slot-chip svg{width:13px;height:13px;flex:0 0 auto}
.slot-chip.sent{background:var(--warning-soft);color:#92400e;border-color:#fde68a}
.slot-chip.done{background:var(--success-soft);color:#166534;border-color:#bbf7d0}
.slot-card.is-done{border-color:#bbf7d0}
.slot-card.is-done .actions,.slot-card.is-done .send-wrap{display:none}
.slot-card.is-sent .actions{opacity:.45;pointer-events:none}
</style>
</head>
<body>
<div class="wrap">
  <div class="brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40"><span class="brand-copy"><strong>Repdoc</strong><small>BDRIS Tools — ফোন থেকে ছবি পাঠান</small></span></div>
  <div class="card">
    <p class="attach">সংযুক্তির ছবি পাঠান</p>
    <p class="hint">প্রতিটি স্লটে ঠিক সেই সংযুক্তির একটি করে ছবি তুলুন বা গ্যালারি থেকে বেছে পাঠান। সবগুলো পাঠানো হলে এই পেজটি বন্ধ করতে পারেন।</p>
    <div class="chips">
      <span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>JPG বা PNG</span>
      <span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>সর্বোচ্চ <?php echo relay_h($capMb); ?> মেগাবাইট</span>
      <span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>মেয়াদ ১৫ মিনিট</span>
    </div>
  </div>
  <?php foreach ($slots as $s) {
        $type = (int) $s['attachment_type'];
        $st = (string) $s['status'];
        [$chipCls, $chipLabel] = $chipFor($st);
        $cardCls = $st === 'consumed' ? ' is-done' : ($st === 'received' ? ' is-sent' : '');
        ?>
  <div class="card slot-card<?php echo $cardCls; ?>" data-slot-card data-type="<?php echo $type; ?>" data-state="<?php echo relay_h($st); ?>">
    <div class="slot-top">
      <div><p class="card-label">সংযুক্তি</p><p class="attach"><?php echo relay_h((string) $s['attachment_name']); ?></p></div>
      <span class="slot-chip <?php echo relay_h($chipCls); ?>" data-chip><?php echo relay_h($chipLabel); ?></span>
    </div>
    <div class="actions">
      <label class="btn btn-main" data-cam-label for="cam-<?php echo $type; ?>"><?php echo $icoCam; ?>ক্যামেরা দিয়ে ছবি তুলুন</label>
      <label class="btn btn-ghost" data-gal-label for="gal-<?php echo $type; ?>"><?php echo $icoGal; ?>গ্যালারি থেকে বেছে নিন</label>
    </div>
    <input type="file" id="cam-<?php echo $type; ?>" data-cam accept="image/*" capture="environment" hidden>
    <input type="file" id="gal-<?php echo $type; ?>" data-gal accept="image/*" hidden>
    <div class="preview" data-preview><figure><img data-preview-img alt="নির্বাচিত ছবি"></figure><div class="meta" data-preview-meta></div></div>
    <div class="bar" data-bar role="progressbar" aria-label="আপলোডের অগ্রগতি"><i data-bar-fill></i></div>
    <div class="send-wrap"><button type="button" class="btn btn-main" data-send disabled><?php echo $icoSend; ?><span data-send-label>ছবি পাঠান</span></button></div>
    <div class="status" data-status role="status" aria-live="polite"></div>
  </div>
  <?php } ?>
</div>
<script>
(function(){
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
var ICO_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_ALERT='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
function compress(file){
  return new Promise(function(resolve){
    if(!('createImageBitmap' in window)){resolve(file);return}
    var opts={};
    try{opts={imageOrientation:'from-image'}}catch(e){}
    createImageBitmap(file,opts).then(function(bmp){
      var scale=Math.min(1,2000/Math.max(bmp.width,bmp.height));
      if(scale>=1&&(file.type==='image/jpeg'||file.type==='image/png')&&file.size<=2*1024*1024){resolve(file);return}
      var w=Math.max(1,Math.round(bmp.width*scale)),h=Math.max(1,Math.round(bmp.height*scale));
      var c=document.createElement('canvas');c.width=w;c.height=h;
      var ctx=c.getContext('2d');ctx.drawImage(bmp,0,0,w,h);
      if(bmp.close)bmp.close();
      c.toBlob(function(b){resolve(b||file)},'image/jpeg',0.85);
    }).catch(function(){
      var url=URL.createObjectURL(file);
      var img=new Image();
      img.onload=function(){
        try{
          var scale=Math.min(1,2000/Math.max(img.naturalWidth,img.naturalHeight));
          var w=Math.max(1,Math.round(img.naturalWidth*scale)),h=Math.max(1,Math.round(img.naturalHeight*scale));
          var c=document.createElement('canvas');c.width=w;c.height=h;
          c.getContext('2d').drawImage(img,0,0,w,h);
          URL.revokeObjectURL(url);
          c.toBlob(function(b){resolve(b||file)},'image/jpeg',0.85);
        }catch(e){URL.revokeObjectURL(url);resolve(file)}
      };
      img.onerror=function(){URL.revokeObjectURL(url);resolve(file)};
      img.src=url;
    });
  });
}
function setChip(card,cls,label,icon){
  var chip=card.querySelector('[data-chip]');
  chip.className='slot-chip '+cls;
  chip.innerHTML=(icon||'')+'<span></span>';
  chip.querySelector('span').textContent=label;
}
function wireCard(card){
  var type=card.getAttribute('data-type');
  var cam=card.querySelector('[data-cam]'),gal=card.querySelector('[data-gal]');
  var sendBtn=card.querySelector('[data-send]'),sendLabel=card.querySelector('[data-send-label]');
  var statusEl=card.querySelector('[data-status]');
  var preview=card.querySelector('[data-preview]'),previewImg=card.querySelector('[data-preview-img]'),previewMeta=card.querySelector('[data-preview-meta]');
  var bar=card.querySelector('[data-bar]'),barFill=card.querySelector('[data-bar-fill]');
  var picked=null;
  function showStatus(msg,ok){statusEl.innerHTML=(ok?ICO_CHECK:ICO_ALERT)+'<span></span>';statusEl.querySelector('span').textContent=msg;statusEl.className='status '+(ok?'ok':'bad')}
  function onPick(input){
    var f=input.files&&input.files[0];
    input.value='';
    if(!f)return;
    picked=f;
    previewImg.src=URL.createObjectURL(f);
    previewMeta.textContent=f.name+' · '+Math.max(1,Math.round(f.size/1024))+' KB';
    preview.style.display='block';
    sendBtn.disabled=false;sendBtn.classList.remove('is-success');
    var sSvg=sendBtn.querySelector('svg');if(sSvg)sSvg.style.display='';
    sendLabel.textContent='ছবি পাঠান';
    bar.style.display='none';barFill.style.width='0';
    statusEl.className='status';statusEl.innerHTML='';
  }
  cam.addEventListener('change',function(){onPick(cam)});
  gal.addEventListener('change',function(){onPick(gal)});
  function sendFailed(msg){
    showStatus(msg,false);
    sendBtn.disabled=false;sendBtn.classList.remove('is-success');
    var sv=sendBtn.querySelector('svg');if(sv)sv.style.display='';
    sendLabel.textContent='আবার চেষ্টা করুন';
  }
  sendBtn.addEventListener('click',function(){
    if(!picked||card.getAttribute('data-state')!=='pending')return;
    sendBtn.disabled=true;
    var sv=sendBtn.querySelector('svg');if(sv)sv.style.display='none';
    var spin=document.createElement('span');spin.className='spin';spin.setAttribute('data-spin','');
    sendBtn.insertBefore(spin,sendLabel);
    sendLabel.textContent='পাঠানো হচ্ছে…';
    statusEl.className='status';statusEl.innerHTML='';
    bar.style.display='block';barFill.style.width='0';
    compress(picked).then(function(blob){
      var fd=new FormData();
      fd.append('token',TOKEN);
      fd.append('slot',type);
      var name=(blob&&blob.type==='image/png')?'photo.png':'photo.jpg';
      fd.append('file',blob,name);
      var xhr=new XMLHttpRequest();
      xhr.open('POST','relay.php?action=upload');
      xhr.setRequestHeader('Accept','application/json');
      xhr.upload.onprogress=function(e){if(e.lengthComputable)barFill.style.width=Math.round(e.loaded/e.total*100)+'%'};
      xhr.onload=function(){
        var sp=sendBtn.querySelector('[data-spin]');if(sp)sp.remove();
        var j=null;try{j=JSON.parse(xhr.responseText)}catch(e){}
        if(xhr.status>=200&&xhr.status<300&&j&&j.ok){
          barFill.style.width='100%';
          card.setAttribute('data-state','received');
          card.classList.add('is-sent');
          setChip(card,'sent','পাঠানো হয়েছে','');
          showStatus('ছবি পাঠানো হয়েছে — ল্যাপটপে যুক্ত হওয়ার অপেক্ষায়।',true);
          sendBtn.classList.add('is-success');
          sendBtn.innerHTML=ICO_CHECK+'<span>পাঠানো হয়েছে</span>';
        }else{
          sendFailed((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন');
          if(xhr.status===409){card.setAttribute('data-state','received');card.classList.add('is-sent');setChip(card,'sent','পাঠানো হয়েছে','')}
          if(xhr.status===410){setTimeout(function(){window.location.reload()},600)}
        }
      };
      xhr.onerror=function(){var sp=sendBtn.querySelector('[data-spin]');if(sp)sp.remove();sendFailed('নেটওয়ার্ক সমস্যা হয়েছে — আবার চেষ্টা করুন')};
      xhr.send(fd);
    });
  });
}
document.querySelectorAll('[data-slot-card]').forEach(wireCard);
function refreshStatus(){
  fetch('relay.php?action=session_status&t='+encodeURIComponent(TOKEN),{headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(j){
    if(!j||!j.ok)return;
    if(j.expired||j.complete){window.location.reload();return}
    (j.slots||[]).forEach(function(s){
      var card=document.querySelector('[data-slot-card][data-type="'+s.type+'"]');
      if(!card)return;
      if(s.status==='consumed'&&card.getAttribute('data-state')!=='consumed'){
        card.setAttribute('data-state','consumed');
        card.classList.remove('is-sent');card.classList.add('is-done');
        setChip(card,'done','গৃহীত হয়েছে',ICO_CHECK);
        var st=card.querySelector('[data-status]');
        st.innerHTML=ICO_CHECK+'<span></span>';st.querySelector('span').textContent='ছবিটি আবেদনে যুক্ত হয়েছে।';st.className='status ok';
      }else if(s.status==='received'&&card.getAttribute('data-state')==='pending'){
        card.setAttribute('data-state','received');
        card.classList.add('is-sent');
        setChip(card,'sent','পাঠানো হয়েছে','');
      }
    });
  }).catch(function(){});
}
setInterval(refreshStatus,4000);
})();
</script>
</body>
</html>
    <?php
    exit;
}

/* ── Phone page (token in the query string) ──────────────────────── */
if (isset($_GET['t'])) {
    pr_cleanup();
    $token = trim((string) $_GET['t']);
    $row = pr_find($token);
    if ($row === null) {
        relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 'লিংকটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 404, 'bad');
    }
    $mode = (string) ($row['mode'] ?? 'single');
    if ($mode === 'session') {
        $slots = pr_session_slots((int) $row['id']);
        $allDone = $slots !== [];
        foreach ($slots as $s) {
            if ((string) $s['status'] !== 'consumed') {
                $allDone = false;
                break;
            }
        }
        if ($allDone || (string) $row['status'] === 'consumed') {
            relay_message_page('সব ছবি পাঠানো হয়েছে', 'সবগুলো সংযুক্তির ছবি আবেদনে যুক্ত হয়েছে। এই পেজটি বন্ধ করতে পারেন।', 200, 'ok');
        }
        if ((string) $row['status'] !== 'pending' || pr_is_expired($row)) {
            pr_session_expire((int) $row['id']);
            relay_message_page('লিংকটির মেয়াদ শেষ', 'এই QR কোডটির মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 410, 'warn');
        }
        relay_session_page($row, $token);
    }
    if ($mode === 'slot') {
        // Slot rows are addressed through their session token only.
        relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 'লিংকটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 404, 'bad');
    }
    $status = (string) $row['status'];
    if ($status === 'received') {
        relay_message_page('ছবি পাঠানো হয়েছে', 'আপনার ছবিটি পাঠানো হয়েছে। এই পেজটি বন্ধ করতে পারেন।', 200, 'ok');
    }
    if ($status === 'consumed') {
        relay_message_page('ছবি গৃহীত হয়েছে', 'আপনার ছবিটি আবেদনে যুক্ত হয়েছে। এই পেজটি বন্ধ করতে পারেন।', 200, 'ok');
    }
    if ($status !== 'pending' || pr_is_expired($row)) {
        pr_mark_expired((int) $row['id']);
        relay_message_page('লিংকটির মেয়াদ শেষ', 'এই QR কোডটির মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 410, 'warn');
    }
    $attachName = (string) ($row['attachment_name'] ?? '');
    $capMb = rtrim(rtrim(number_format(pr_upload_cap() / 1048576, 1, '.', ''), '0'), '.');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#1677ff">
<title>ছবি পাঠান — Repdoc</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style><?php echo relay_page_css(); ?>
.send-wrap{margin-top:16px}
</style>
</head>
<body>
<div class="wrap">
  <div class="brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40"><span class="brand-copy"><strong>Repdoc</strong><small>BDRIS Tools — ফোন থেকে ছবি পাঠান</small></span></div>
  <div class="card">
    <p class="card-label">সংযুক্তি</p>
    <p class="attach"><?php echo relay_h($attachName); ?></p>
    <p class="hint">এই সংযুক্তির জন্য একটি ছবি তুলুন বা গ্যালারি থেকে বেছে নিন। ছবি পাঠালেই এই লিংকটি শেষ হয়ে যাবে।</p>
    <div class="chips">
      <span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>JPG বা PNG</span>
      <span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>সর্বোচ্চ <?php echo relay_h($capMb); ?> মেগাবাইট</span>
      <span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>একবারই পাঠানো যাবে</span>
    </div>
  </div>
  <div class="card">
    <div class="actions">
      <label class="btn btn-main" id="camLabel" for="camInput"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3.5"/></svg>ক্যামেরা দিয়ে ছবি তুলুন</label>
      <label class="btn btn-ghost" id="galLabel" for="galInput"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>গ্যালারি থেকে বেছে নিন</label>
    </div>
    <input type="file" id="camInput" accept="image/*" capture="environment" hidden>
    <input type="file" id="galInput" accept="image/*" hidden>
    <div class="preview" id="preview"><figure><img id="previewImg" alt="নির্বাচিত ছবি"></figure><div class="meta" id="previewMeta"></div></div>
    <div class="bar" id="bar" role="progressbar" aria-label="আপলোডের অগ্রগতি"><i id="barFill"></i></div>
    <div class="send-wrap"><button type="button" class="btn btn-main" id="sendBtn" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg><span id="sendLabel">ছবি পাঠান</span></button></div>
    <div class="status" id="status" role="status" aria-live="polite"></div>
  </div>
</div>
<script>
(function(){
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
var picked=null;
var cam=document.getElementById('camInput'),gal=document.getElementById('galInput');
var camLabel=document.getElementById('camLabel'),galLabel=document.getElementById('galLabel');
var sendBtn=document.getElementById('sendBtn'),sendLabel=document.getElementById('sendLabel'),statusEl=document.getElementById('status');
var preview=document.getElementById('preview'),previewImg=document.getElementById('previewImg'),previewMeta=document.getElementById('previewMeta');
var bar=document.getElementById('bar'),barFill=document.getElementById('barFill');
var ICO_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_ALERT='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
function showStatus(msg,ok){statusEl.innerHTML=(ok?ICO_CHECK:ICO_ALERT)+'<span></span>';statusEl.querySelector('span').textContent=msg;statusEl.className='status '+(ok?'ok':'bad')}
function setActionsEnabled(on){[camLabel,galLabel].forEach(function(l){if(l)l.classList.toggle('is-disabled',!on)})}
function onPick(input){
  var f=input.files&&input.files[0];
  input.value='';
  if(!f)return;
  picked=f;
  previewImg.src=URL.createObjectURL(f);
  previewMeta.textContent=f.name+' · '+Math.max(1,Math.round(f.size/1024))+' KB';
  preview.style.display='block';
  sendBtn.disabled=false;sendBtn.classList.remove('is-success');
  var sSvg=sendBtn.querySelector('svg');if(sSvg)sSvg.style.display='';
  sendLabel.textContent='ছবি পাঠান';
  bar.style.display='none';barFill.style.width='0';
  statusEl.className='status';statusEl.innerHTML='';
}
cam.addEventListener('change',function(){onPick(cam)});
gal.addEventListener('change',function(){onPick(gal)});
function compress(file){
  // Shrink to ~2000px JPEG in the browser, honouring EXIF orientation
  // where the platform supports it; fall back to the original file.
  return new Promise(function(resolve){
    if(!('createImageBitmap' in window)){resolve(file);return}
    var opts={};
    try{opts={imageOrientation:'from-image'}}catch(e){}
    createImageBitmap(file,opts).then(function(bmp){
      var scale=Math.min(1,2000/Math.max(bmp.width,bmp.height));
      if(scale>=1&&(file.type==='image/jpeg'||file.type==='image/png')&&file.size<=2*1024*1024){resolve(file);return}
      var w=Math.max(1,Math.round(bmp.width*scale)),h=Math.max(1,Math.round(bmp.height*scale));
      var c=document.createElement('canvas');c.width=w;c.height=h;
      var ctx=c.getContext('2d');ctx.drawImage(bmp,0,0,w,h);
      if(bmp.close)bmp.close();
      c.toBlob(function(b){resolve(b||file)},'image/jpeg',0.85);
    }).catch(function(){
      // Older browsers: <img> honours EXIF orientation when drawing.
      var url=URL.createObjectURL(file);
      var img=new Image();
      img.onload=function(){
        try{
          var scale=Math.min(1,2000/Math.max(img.naturalWidth,img.naturalHeight));
          var w=Math.max(1,Math.round(img.naturalWidth*scale)),h=Math.max(1,Math.round(img.naturalHeight*scale));
          var c=document.createElement('canvas');c.width=w;c.height=h;
          c.getContext('2d').drawImage(img,0,0,w,h);
          URL.revokeObjectURL(url);
          c.toBlob(function(b){resolve(b||file)},'image/jpeg',0.85);
        }catch(e){URL.revokeObjectURL(url);resolve(file)}
      };
      img.onerror=function(){URL.revokeObjectURL(url);resolve(file)};
      img.src=url;
    });
  });
}
function sendFailed(msg){
  showStatus(msg,false);
  sendBtn.disabled=false;sendBtn.classList.remove('is-success');
  sendBtn.querySelector('svg').style.display='';
  sendLabel.textContent='আবার চেষ্টা করুন';
}
sendBtn.addEventListener('click',function(){
  if(!picked)return;
  sendBtn.disabled=true;setActionsEnabled(false);
  sendBtn.querySelector('svg').style.display='none';
  var spin=document.createElement('span');spin.className='spin';spin.id='sendSpin';
  sendBtn.insertBefore(spin,sendLabel);
  sendLabel.textContent='পাঠানো হচ্ছে…';
  statusEl.className='status';statusEl.innerHTML='';
  bar.style.display='block';barFill.style.width='0';
  compress(picked).then(function(blob){
    var fd=new FormData();
    fd.append('token',TOKEN);
    var name=(blob&&blob.type==='image/png')?'photo.png':'photo.jpg';
    fd.append('file',blob,name);
    var xhr=new XMLHttpRequest();
    xhr.open('POST','relay.php?action=upload');
    xhr.setRequestHeader('Accept','application/json');
    xhr.upload.onprogress=function(e){if(e.lengthComputable)barFill.style.width=Math.round(e.loaded/e.total*100)+'%'};
    xhr.onload=function(){
      var spin=document.getElementById('sendSpin');if(spin)spin.remove();
      var j=null;try{j=JSON.parse(xhr.responseText)}catch(e){}
      if(xhr.status>=200&&xhr.status<300&&j&&j.ok){
        barFill.style.width='100%';
        showStatus('ছবি পাঠানো হয়েছে — এই পেজটি বন্ধ করতে পারেন।',true);
        sendBtn.classList.add('is-success');
        sendBtn.innerHTML=ICO_CHECK+'<span>পাঠানো হয়েছে</span>';
      }else{
        setActionsEnabled(true);
        sendFailed((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন');
      }
    };
    xhr.onerror=function(){var spin=document.getElementById('sendSpin');if(spin)spin.remove();setActionsEnabled(true);sendFailed('নেটওয়ার্ক সমস্যা হয়েছে — আবার চেষ্টা করুন')};
    xhr.send(fd);
  });
});
})();
</script>
</body>
</html>
    <?php
    exit;
}

relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 'লিংকটি সঠিক নয় অথবা এর মেয়াদ শেষ হয়ে গেছে। ল্যাপটপ থেকে নতুন QR কোড স্ক্যান করুন।', 404, 'bad');
