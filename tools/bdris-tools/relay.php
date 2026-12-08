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
 * Shared phone-page stylesheet — the homepage design system, exactly
 * as approved in the "BDRIS Relay পেজ — মোবাইল UI প্রিভিউ" Space:
 * homepage palette (primary #1E4FE0, navy header gradient, paper
 * #F3F6FC), white 22px-radius cards with the homepage shadow, solid
 * primary buttons, Anek Bangla + Sora, minimal copy. Used by the
 * message pages and both upload pages so they never drift apart.
 */
function relay_page_css(): string
{
    return <<<'CSS'
:root{--blue:#1E4FE0;--blue-dark:#163BB0;--blue-soft:#EAF0FF;--logo-accent:#7EA2FF;--navy:#0B1424;--paper:#F3F6FC;--card:#FFFFFF;--border:#E3EAF6;--border-strong:#D4DEF2;--ink:#0F1B2E;--muted:#5B6B84;--muted2:#7A8AA3;--green:#16A34A;--green-bg:#EAF7EE;--amber:#B45309;--amber-bg:#FEF3C7;--shadow:0 4px 24px rgba(11,20,36,.06),0 1px 3px rgba(11,20,36,.04)}
*{box-sizing:border-box}
body{margin:0;font-family:'Anek Bangla','Sora',sans-serif;background:var(--paper);color:var(--ink);line-height:1.55;-webkit-font-smoothing:antialiased}
.app{max-width:430px;margin:0 auto}
.brand{position:relative;overflow:hidden;background:linear-gradient(145deg,#0D1A30 0%,#0B1424 52%,#0A1830 100%);padding:18px;color:#fff}
.brand::before{content:'';position:absolute;inset:0;background:radial-gradient(320px 170px at 85% -30px,rgba(30,79,224,.45),transparent 70%),radial-gradient(240px 140px at -40px 110%,rgba(126,162,255,.22),transparent 70%);pointer-events:none}
.brand-row{position:relative;display:flex;align-items:center;gap:11px}
.logo-pill{background:#fff;border-radius:999px;padding:6px 12px;box-shadow:0 2px 10px rgba(0,0,0,.25);display:inline-flex;align-items:center;flex:0 0 auto}
.logo-pill img{height:24px;width:auto;display:block}
.wordmark{font-family:'Sora','Anek Bangla',sans-serif;font-weight:700;font-size:19px;letter-spacing:.2px;color:#fff;line-height:1.2}
.brand-sub{position:relative;margin:9px 0 0;font-size:13.5px;line-height:1.5;color:#B9C8E4}
.brand-sub strong{color:#fff;font-weight:600}
.body-pad{padding:14px 14px calc(22px + env(safe-area-inset-bottom));display:flex;flex-direction:column;gap:12px}
.card{background:var(--card);border:1px solid var(--border);border-radius:22px;box-shadow:var(--shadow);padding:16px}
.card.accepted{border-color:#BEE6CB;background:linear-gradient(180deg,#F4FBF6,#FFFFFF 55%)}
.slot-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.slot-name{font-size:16px;font-weight:600;line-height:1.55;margin:0;flex:1;min-width:0;overflow-wrap:anywhere}
.chip{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;line-height:1;padding:7px 10px;border-radius:999px;flex:none;margin-top:2px;background:var(--blue-soft);color:var(--blue-dark);border:1px solid #D7E2FB}
.chip svg{width:13px;height:13px;flex:0 0 auto}
.chip.neutral{background:#F1F5FB;color:var(--muted);border-color:var(--border)}
.chip.green{background:var(--green-bg);color:var(--green);border-color:#CDEED8}
.btn{appearance:none;display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:50px;border:1px solid transparent;border-radius:12px;padding:12px 14px;font:inherit;font-weight:600;font-size:15.5px;line-height:1.3;cursor:pointer;text-decoration:none;transition:background .18s,border-color .18s,opacity .18s}
.btn svg{width:19px;height:19px;flex:0 0 auto}
.btn:focus-visible{outline:2px solid var(--blue);outline-offset:2px}
.btn-primary{background:var(--blue);color:#fff}
.btn-primary:hover{background:var(--blue-dark);color:#fff}
.btn-outline{background:#fff;color:var(--ink);border-color:var(--border-strong);margin-top:9px}
.btn-outline:hover{border-color:var(--muted2)}
.btn[disabled]{opacity:.75;cursor:not-allowed}
.btn.is-disabled{opacity:.55;cursor:not-allowed;pointer-events:none}
.btn.is-success{background:var(--green);border-color:var(--green);color:#fff;opacity:1;cursor:default}
.btn .spin{width:18px;height:18px;flex:0 0 auto;border-radius:50%;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;animation:relay-spin .8s linear infinite}
@keyframes relay-spin{to{transform:rotate(360deg)}}
.btn-stack{margin-top:14px}
.thumb{display:none;margin-top:14px;height:168px;border-radius:14px;border:1px solid var(--border);overflow:hidden;background:linear-gradient(150deg,#DCE8FF 0%,#EAF0FF 45%,#F4F8FF 100%)}
.thumb img{width:100%;height:100%;object-fit:cover;display:block}
.progress{display:none;margin-top:14px;height:9px;background:var(--blue-soft);border-radius:999px;overflow:hidden}
.progress i{display:block;height:100%;width:0;background:var(--blue);border-radius:999px;transition:width .15s}
.send-wrap{display:none;margin-top:14px}
.send-wrap.show{display:block}
.status{display:none;align-items:flex-start;gap:8px;margin-top:12px;font-size:14.5px;font-weight:600;line-height:1.5}
.status svg{width:18px;height:18px;flex:0 0 auto;margin-top:2px}
.status.bad{display:flex;color:#B91C1C}
.state-page{text-align:center;padding:34px 22px 30px}
.icon-circle{width:78px;height:78px;border-radius:50%;display:grid;place-items:center;margin:0 auto 18px}
.icon-circle svg{width:38px;height:38px}
.icon-circle.green{background:var(--green-bg);color:var(--green)}
.icon-circle.amber{background:var(--amber-bg);color:var(--amber)}
.icon-circle.grey{background:#EEF2F9;color:var(--muted)}
.state-page h2{font-size:20px;font-weight:700;line-height:1.4;margin:0}
.slot-card.is-done .btn-stack,.slot-card.is-done .thumb,.slot-card.is-done .progress,.slot-card.is-done .send-wrap{display:none}
.slot-card.is-sent .btn-stack{opacity:.45;pointer-events:none}
.type-select{appearance:none;width:100%;min-height:50px;border:1px solid var(--border-strong);border-radius:12px;background:#fff;color:var(--ink);font:inherit;font-size:15px;font-weight:500;line-height:1.4;padding:11px 38px 11px 13px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%235B6B84' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-size:17px}
.type-select:focus{outline:2px solid var(--blue);outline-offset:1px;border-color:var(--blue)}
.sent-row{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:10px 0;border-top:1px solid var(--border)}
.sent-row:first-child{padding-top:2px;border-top:0}
.sent-name{font-size:15px;font-weight:600;line-height:1.5;flex:1;min-width:0;overflow-wrap:anywhere}
.sent-list:empty{display:none}
.new-title{font-size:16px;font-weight:600;margin:0 0 12px}
CSS;
}

/** The navy brand header shared by every phone page. */
function relay_brand_header(): string
{
    return '<header class="brand"><div class="brand-row">'
        . '<span class="logo-pill"><img src="assets/repdoc/logo.png" alt="Repdoc লোগো"></span>'
        . '<span class="wordmark">Repdoc</span></div>'
        . '<p class="brand-sub"><strong>BDRIS Tools</strong></p></header>';
}

/** State-page icon (38px, preview stroke weights) for message pages. */
function relay_state_icon(string $name): string
{
    $paths = [
        'check' => ['2.6', '<path d="M20 6 9 17l-5-5"/>'],
        'clock' => ['2.2', '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
        'linkoff' => ['2.2', '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/><path d="M4 4l16 16"/>'],
    ];
    [$w, $p] = $paths[$name] ?? $paths['linkoff'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $w . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Generic phone-side message page — one line only, never leaks more. */
function relay_message_page(string $title, int $code = 200, string $state = 'bad'): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $icon = ['ok' => 'check', 'warn' => 'clock', 'bad' => 'linkoff'][$state] ?? 'linkoff';
    $cls = ['ok' => 'green', 'warn' => 'amber', 'bad' => 'grey'][$state] ?? 'grey';
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="theme-color" content="#0B1424">'
        . '<title>' . relay_h($title) . ' — Repdoc</title>'
        . '<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com">'
        . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">'
        . '<style>' . relay_page_css() . '</style></head><body>'
        . '<div class="app">'
        . relay_brand_header()
        . '<div class="body-pad"><div class="card state-page"><div class="icon-circle ' . relay_h($cls) . '">' . relay_state_icon($icon) . '</div>'
        . '<h2>' . relay_h($title) . '</h2></div></div>'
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
    $formKind = (string) ($in['form_kind'] ?? 'birth');
    if ($formKind === 'correction') {
        // Correction model: NO pre-set slots — the phone picks the
        // attachment type per photo, slots are created at upload time.
        // Bound to the correction form's BDRIS state (cp_sid).
        $sid = (string) ($_SESSION['cp_sid'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $sid)) {
            relay_json(['ok' => false, 'message' => 'ফর্মের পেজটি একবার রিফ্রেশ করে আবার চেষ্টা করুন'], 422);
        }
        $made = pr_create_session_open($uid, 'correction', $sid);
        if ($made === null) {
            relay_json(['ok' => false, 'message' => 'QR কোড তৈরি করা যায়নি — আবার চেষ্টা করুন'], 500);
        }
        $url = relay_base_url() . '?t=' . $made['raw'];
        relay_json([
            'ok' => true,
            'token' => $made['raw'],
            'url' => $url,
            'qr_svg' => pr_qr_svg($url),
            'expires_at' => (string) ($made['row']['expires_at'] ?? ''),
            'ttl' => 900,
            'slots' => [],
        ]);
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
            if ((string) ($parent['form_kind'] ?? '') === 'correction') {
                // Correction sessions have no pre-set slots: the phone
                // picks the type per photo. STRICT server-side check —
                // the type must be in correction.php's own list (the
                // shared correction-types.php), anything else is a 422.
                $cpTypes = require __DIR__ . '/correction-types.php';
                if ($slotType <= 0 || !isset($cpTypes[(string) $slotType])) {
                    relay_json(['ok' => false, 'message' => 'সংযুক্তির ধরন সঠিক নয় — তালিকা থেকে ধরন বেছে নিন'], 422);
                }
                if ($slot === null || in_array((string) ($slot['status'] ?? ''), ['received', 'consumed', 'expired'], true)) {
                    // First photo of this type, or a repeat (the
                    // correction form appends same-type attachments):
                    // mint the next slot row for the type.
                    $slot = pr_session_slot_create($parent, $token, $slotType, (string) $cpTypes[(string) $slotType]);
                    if ($slot === null) {
                        relay_json(['ok' => false, 'message' => 'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন'], 500);
                    }
                }
            }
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
        $slots[] = ['id' => (int) $s['id'], 'type' => (int) $s['attachment_type'], 'name' => (string) $s['attachment_name'], 'status' => $st];
    }
    $total = count($slots);
    $kind = (string) ($row['form_kind'] ?? 'birth');
    relay_json([
        'ok' => true,
        'expired' => false,
        // Open (correction) sessions never "complete" — more photos
        // may follow until the session itself expires.
        'complete' => $kind !== 'correction' && $total > 0 && $done === $total,
        'form_kind' => $kind,
        'done' => $done,
        'total' => $total,
        'slots' => $slots,
    ]);
}

/** The session phone page: one card per attachment slot. */
function relay_session_page(array $parent, string $token): void
{
    $slots = pr_session_slots((int) $parent['id']);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $icoCheckSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    $icoClockSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
    $icoUpSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>';
    $chipFor = static function (string $st) use ($icoCheckSm, $icoClockSm, $icoUpSm): array {
        switch ($st) {
            case 'received':
                return ['', $icoUpSm, 'পাঠানো হয়েছে'];
            case 'consumed':
                return ['green', $icoCheckSm, 'গৃহীত হয়েছে'];
            case 'expired':
                return ['neutral', $icoClockSm, 'মেয়াদ শেষ'];
            default:
                return ['neutral', $icoClockSm, 'অপেক্ষমাণ'];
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
<meta name="theme-color" content="#0B1424">
<title>ছবি পাঠান — Repdoc</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
<style><?php echo relay_page_css(); ?></style>
</head>
<body>
<div class="app">
  <?php echo relay_brand_header(); ?>
  <div class="body-pad">
  <?php foreach ($slots as $s) {
        $type = (int) $s['attachment_type'];
        $st = (string) $s['status'];
        [$chipCls, $chipIco, $chipLabel] = $chipFor($st);
        $cardCls = $st === 'consumed' ? ' accepted is-done' : ($st === 'received' ? ' is-sent' : '');
        ?>
  <div class="card slot-card<?php echo $cardCls; ?>" data-slot-card data-type="<?php echo $type; ?>" data-state="<?php echo relay_h($st); ?>">
    <div class="slot-head">
      <h3 class="slot-name"><?php echo relay_h((string) $s['attachment_name']); ?></h3>
      <span class="chip<?php echo $chipCls !== '' ? ' ' . relay_h($chipCls) : ''; ?>" data-chip><?php echo $chipIco; ?><span data-chip-label><?php echo relay_h($chipLabel); ?></span></span>
    </div>
    <div class="btn-stack" data-actions>
      <label class="btn btn-primary" data-cam-label for="cam-<?php echo $type; ?>"><?php echo $icoCam; ?>ক্যামেরা</label>
      <label class="btn btn-outline" data-gal-label for="gal-<?php echo $type; ?>"><?php echo $icoGal; ?>গ্যালারি</label>
    </div>
    <input type="file" id="cam-<?php echo $type; ?>" data-cam accept="image/*" capture="environment" hidden>
    <input type="file" id="gal-<?php echo $type; ?>" data-gal accept="image/*" hidden>
    <div class="thumb" data-preview><img data-preview-img alt="নির্বাচিত ছবি"></div>
    <div class="progress" data-bar role="progressbar" aria-label="আপলোডের অগ্রগতি"><i data-bar-fill></i></div>
    <div class="send-wrap" data-send-wrap><button type="button" class="btn btn-primary" data-send disabled><?php echo $icoSend; ?><span data-send-label>ছবি পাঠান</span></button></div>
    <div class="status" data-status role="status" aria-live="polite"></div>
  </div>
  <?php } ?>
  </div>
</div>
<script>
(function(){
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
var ICO_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_CHECK_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_UP='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>';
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
  chip.className='chip'+(cls?' '+cls:'');
  chip.innerHTML=(icon||'')+'<span></span>';
  chip.querySelector('span').textContent=label;
}
function wireCard(card){
  var type=card.getAttribute('data-type');
  var cam=card.querySelector('[data-cam]'),gal=card.querySelector('[data-gal]');
  var actions=card.querySelector('[data-actions]'),sendWrap=card.querySelector('[data-send-wrap]');
  var sendBtn=card.querySelector('[data-send]'),sendLabel=card.querySelector('[data-send-label]');
  var statusEl=card.querySelector('[data-status]');
  var preview=card.querySelector('[data-preview]'),previewImg=card.querySelector('[data-preview-img]');
  var bar=card.querySelector('[data-bar]'),barFill=card.querySelector('[data-bar-fill]');
  var picked=null;
  function showStatus(msg){statusEl.innerHTML=ICO_ALERT+'<span></span>';statusEl.querySelector('span').textContent=msg;statusEl.className='status bad'}
  function onPick(input){
    var f=input.files&&input.files[0];
    input.value='';
    if(!f)return;
    picked=f;
    previewImg.src=URL.createObjectURL(f);
    preview.style.display='block';
    actions.style.display='none';
    sendWrap.classList.add('show');
    sendBtn.disabled=false;sendBtn.classList.remove('is-success');
    var sSvg=sendBtn.querySelector('svg');if(sSvg)sSvg.style.display='';
    sendLabel.textContent='ছবি পাঠান';
    bar.style.display='none';barFill.style.width='0';
    statusEl.className='status';statusEl.innerHTML='';
  }
  cam.addEventListener('change',function(){onPick(cam)});
  gal.addEventListener('change',function(){onPick(gal)});
  function sendFailed(msg){
    showStatus(msg);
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
          setChip(card,'','পাঠানো হয়েছে',ICO_UP);
          sendBtn.classList.add('is-success');
          sendBtn.innerHTML=ICO_CHECK+'<span>পাঠানো হয়েছে</span>';
        }else{
          sendFailed((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন');
          if(xhr.status===409){card.setAttribute('data-state','received');card.classList.add('is-sent');setChip(card,'','পাঠানো হয়েছে',ICO_UP)}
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
        card.classList.remove('is-sent');card.classList.add('accepted','is-done');
        setChip(card,'green','গৃহীত হয়েছে',ICO_CHECK_SM);
      }else if(s.status==='received'&&card.getAttribute('data-state')==='pending'){
        card.setAttribute('data-state','received');
        card.classList.add('is-sent');
        setChip(card,'','পাঠানো হয়েছে',ICO_UP);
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

/**
 * The correction session phone page: NO pre-set slots. The top card
 * lists the photos sent so far (type name + status); below it, a
 * "new photo" card where the phone user picks the attachment type
 * (correction.php's own list) for each photo before sending. Any
 * number of photos, the same type more than once included.
 */
function relay_correction_page(array $parent, string $token): void
{
    $cpTypes = require __DIR__ . '/correction-types.php';
    $slots = pr_session_slots((int) $parent['id']);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $icoCheckSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    $icoClockSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
    $icoUpSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>';
    $chipFor = static function (string $st) use ($icoCheckSm, $icoClockSm, $icoUpSm): array {
        switch ($st) {
            case 'received':
                return ['', $icoUpSm, 'পাঠানো হয়েছে'];
            case 'consumed':
                return ['green', $icoCheckSm, 'গৃহীত হয়েছে'];
            case 'expired':
                return ['neutral', $icoClockSm, 'মেয়াদ শেষ'];
            default:
                return ['neutral', $icoClockSm, 'অপেক্ষমাণ'];
        }
    };
    $icoCam = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3.5"/></svg>';
    $icoGal = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>';
    $icoSend = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>';
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0B1424">
<title>ছবি পাঠান — Repdoc</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
<style><?php echo relay_page_css(); ?></style>
</head>
<body>
<div class="app">
  <?php echo relay_brand_header(); ?>
  <div class="body-pad">
  <div class="card<?php echo $slots !== [] ? '' : ' hidden'; ?>" id="sentCard"<?php echo $slots !== [] ? '' : ' style="display:none"'; ?>>
    <div class="sent-list" id="sentList">
    <?php foreach ($slots as $s) {
        [$chipCls, $chipIco, $chipLabel] = $chipFor((string) $s['status']);
        ?>
    <div class="sent-row" data-sent-row data-id="<?php echo (int) $s['id']; ?>">
      <span class="sent-name"><?php echo relay_h((string) $s['attachment_name']); ?></span>
      <span class="chip<?php echo $chipCls !== '' ? ' ' . relay_h($chipCls) : ''; ?>" data-chip><?php echo $chipIco; ?><span data-chip-label><?php echo relay_h($chipLabel); ?></span></span>
    </div>
    <?php } ?>
    </div>
  </div>
  <div class="card" id="newCard">
    <h3 class="new-title">নতুন ছবি</h3>
    <select class="type-select" id="cpType" aria-label="সংযুক্তির ধরন">
      <option value="">সংযুক্তির ধরন বেছে নিন</option>
      <?php foreach ($cpTypes as $tid => $tname) { ?>
      <option value="<?php echo relay_h((string) $tid); ?>"><?php echo relay_h((string) $tname); ?></option>
      <?php } ?>
    </select>
    <div class="btn-stack" data-actions>
      <label class="btn btn-primary" data-cam-label for="cpCam"><?php echo $icoCam; ?>ক্যামেরা</label>
      <label class="btn btn-outline" data-gal-label for="cpGal"><?php echo $icoGal; ?>গ্যালারি</label>
    </div>
    <input type="file" id="cpCam" accept="image/*" capture="environment" hidden>
    <input type="file" id="cpGal" accept="image/*" hidden>
    <div class="thumb" data-preview><img data-preview-img alt="নির্বাচিত ছবি"></div>
    <div class="progress" data-bar role="progressbar" aria-label="আপলোডের অগ্রগতি"><i data-bar-fill></i></div>
    <div class="send-wrap" data-send-wrap><button type="button" class="btn btn-primary" data-send disabled><?php echo $icoSend; ?><span data-send-label>ছবি পাঠান</span></button></div>
    <div class="status" data-status role="status" aria-live="polite"></div>
  </div>
  </div>
</div>
<script>
(function(){
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
var ICO_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_CHECK_SM='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_UP='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>';
var ICO_CLOCK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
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
var card=document.getElementById('newCard');
var typeSel=document.getElementById('cpType');
var cam=document.getElementById('cpCam'),gal=document.getElementById('cpGal');
var actions=card.querySelector('[data-actions]'),sendWrap=card.querySelector('[data-send-wrap]');
var sendBtn=card.querySelector('[data-send]'),sendLabel=card.querySelector('[data-send-label]');
var statusEl=card.querySelector('[data-status]');
var preview=card.querySelector('[data-preview]'),previewImg=card.querySelector('[data-preview-img]');
var bar=card.querySelector('[data-bar]'),barFill=card.querySelector('[data-bar-fill]');
var picked=null;
function showStatus(msg){statusEl.innerHTML=ICO_ALERT+'<span></span>';statusEl.querySelector('span').textContent=msg;statusEl.className='status bad'}
function resetCard(){
  picked=null;
  preview.style.display='none';previewImg.removeAttribute('src');
  actions.style.display='';
  sendWrap.classList.remove('show');
  bar.style.display='none';barFill.style.width='0';
  statusEl.className='status';statusEl.innerHTML='';
  sendBtn.disabled=false;sendBtn.classList.remove('is-success');
  sendBtn.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg><span data-send-label>ছবি পাঠান</span>';
  sendLabel=sendBtn.querySelector('[data-send-label]');
}
function onPick(input){
  var f=input.files&&input.files[0];
  input.value='';
  if(!f)return;
  picked=f;
  previewImg.src=URL.createObjectURL(f);
  preview.style.display='block';
  actions.style.display='none';
  sendWrap.classList.add('show');
  sendBtn.disabled=false;sendBtn.classList.remove('is-success');
  var sv=sendBtn.querySelector('svg');if(sv)sv.style.display='';
  if(sendLabel)sendLabel.textContent='ছবি পাঠান';
  bar.style.display='none';barFill.style.width='0';
  statusEl.className='status';statusEl.innerHTML='';
}
cam.addEventListener('change',function(){onPick(cam)});
gal.addEventListener('change',function(){onPick(gal)});
function sendFailed(msg){
  showStatus(msg);
  sendBtn.disabled=false;sendBtn.classList.remove('is-success');
  var sv=sendBtn.querySelector('svg');if(sv)sv.style.display='';
  if(sendLabel)sendLabel.textContent='আবার চেষ্টা করুন';
}
sendBtn.addEventListener('click',function(){
  if(!picked)return;
  var type=typeSel.value;
  if(!type){showStatus('আগে সংযুক্তির ধরন বেছে নিন');typeSel.focus();return}
  sendBtn.disabled=true;
  var sv=sendBtn.querySelector('svg');if(sv)sv.style.display='none';
  var spin=document.createElement('span');spin.className='spin';spin.setAttribute('data-spin','');
  sendBtn.insertBefore(spin,sendLabel);
  if(sendLabel)sendLabel.textContent='পাঠানো হচ্ছে…';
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
        sendBtn.classList.add('is-success');
        sendBtn.innerHTML=ICO_CHECK+'<span>পাঠানো হয়েছে</span>';
        refreshStatus();
        setTimeout(resetCard,900);
      }else{
        sendFailed((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন');
        if(xhr.status===410){setTimeout(function(){window.location.reload()},600)}
      }
    };
    xhr.onerror=function(){var sp=sendBtn.querySelector('[data-spin]');if(sp)sp.remove();sendFailed('নেটওয়ার্ক সমস্যা হয়েছে — আবার চেষ্টা করুন')};
    xhr.send(fd);
  });
});
function chipFor(st){
  if(st==='consumed')return ['green',ICO_CHECK_SM,'গৃহীত হয়েছে'];
  if(st==='received')return ['',ICO_UP,'পাঠানো হয়েছে'];
  if(st==='expired')return ['neutral',ICO_CLOCK,'মেয়াদ শেষ'];
  return ['neutral',ICO_CLOCK,'অপেক্ষমাণ'];
}
function refreshStatus(){
  fetch('relay.php?action=session_status&t='+encodeURIComponent(TOKEN),{headers:{'Accept':'application/json'}}).then(function(r){return r.json()}).then(function(j){
    if(!j||!j.ok)return;
    if(j.expired){window.location.reload();return}
    var list=document.getElementById('sentList'),card2=document.getElementById('sentCard');
    (j.slots||[]).forEach(function(s){
      var row=list.querySelector('[data-id="'+s.id+'"]');
      var c=chipFor(s.status);
      if(!row){
        row=document.createElement('div');row.className='sent-row';row.setAttribute('data-id',String(s.id));
        var nm=document.createElement('span');nm.className='sent-name';nm.textContent=s.name||'';
        var chip=document.createElement('span');chip.setAttribute('data-chip','');
        row.appendChild(nm);row.appendChild(chip);list.appendChild(row);
      }
      var chip=row.querySelector('[data-chip]');
      chip.className='chip'+(c[0]?' '+c[0]:'');
      chip.innerHTML=c[1]+'<span></span>';
      chip.querySelector('span').textContent=c[2];
    });
    if((j.slots||[]).length){card2.style.display='';card2.classList.remove('hidden')}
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
        relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 404, 'bad');
    }
    $mode = (string) ($row['mode'] ?? 'single');
    if ($mode === 'session' && (string) ($row['form_kind'] ?? '') === 'correction') {
        if ((string) $row['status'] !== 'pending' || pr_is_expired($row)) {
            pr_session_expire((int) $row['id']);
            relay_message_page('লিংকটির মেয়াদ শেষ', 410, 'warn');
        }
        relay_correction_page($row, $token);
    }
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
            relay_message_page('সব ছবি পাঠানো হয়েছে', 200, 'ok');
        }
        if ((string) $row['status'] !== 'pending' || pr_is_expired($row)) {
            pr_session_expire((int) $row['id']);
            relay_message_page('লিংকটির মেয়াদ শেষ', 410, 'warn');
        }
        relay_session_page($row, $token);
    }
    if ($mode === 'slot') {
        // Slot rows are addressed through their session token only.
        relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 404, 'bad');
    }
    $status = (string) $row['status'];
    if ($status === 'received') {
        relay_message_page('ছবি পাঠানো হয়েছে', 200, 'ok');
    }
    if ($status === 'consumed') {
        relay_message_page('ছবি গৃহীত হয়েছে', 200, 'ok');
    }
    if ($status !== 'pending' || pr_is_expired($row)) {
        pr_mark_expired((int) $row['id']);
        relay_message_page('লিংকটির মেয়াদ শেষ', 410, 'warn');
    }
    $attachName = (string) ($row['attachment_name'] ?? '');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $icoClockSm = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0B1424">
<title>ছবি পাঠান — Repdoc</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Sora:wght@400;600;700&display=swap" rel="stylesheet">
<style><?php echo relay_page_css(); ?></style>
</head>
<body>
<div class="app">
  <?php echo relay_brand_header(); ?>
  <div class="body-pad">
  <div class="card">
    <div class="slot-head">
      <h3 class="slot-name"><?php echo relay_h($attachName); ?></h3>
      <span class="chip neutral"><?php echo $icoClockSm; ?><span>অপেক্ষমাণ</span></span>
    </div>
    <div class="btn-stack" id="actions">
      <label class="btn btn-primary" id="camLabel" for="camInput"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3.5"/></svg>ক্যামেরা</label>
      <label class="btn btn-outline" id="galLabel" for="galInput"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>গ্যালারি</label>
    </div>
    <input type="file" id="camInput" accept="image/*" capture="environment" hidden>
    <input type="file" id="galInput" accept="image/*" hidden>
    <div class="thumb" id="preview"><img id="previewImg" alt="নির্বাচিত ছবি"></div>
    <div class="progress" id="bar" role="progressbar" aria-label="আপলোডের অগ্রগতি"><i id="barFill"></i></div>
    <div class="send-wrap" id="sendWrap"><button type="button" class="btn btn-primary" id="sendBtn" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg><span id="sendLabel">ছবি পাঠান</span></button></div>
    <div class="status" id="status" role="status" aria-live="polite"></div>
  </div>
  </div>
</div>
<script>
(function(){
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
var picked=null;
var cam=document.getElementById('camInput'),gal=document.getElementById('galInput');
var actions=document.getElementById('actions'),sendWrap=document.getElementById('sendWrap');
var sendBtn=document.getElementById('sendBtn'),sendLabel=document.getElementById('sendLabel'),statusEl=document.getElementById('status');
var preview=document.getElementById('preview'),previewImg=document.getElementById('previewImg');
var bar=document.getElementById('bar'),barFill=document.getElementById('barFill');
var ICO_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
var ICO_ALERT='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>';
function showStatus(msg){statusEl.innerHTML=ICO_ALERT+'<span></span>';statusEl.querySelector('span').textContent=msg;statusEl.className='status bad'}
function onPick(input){
  var f=input.files&&input.files[0];
  input.value='';
  if(!f)return;
  picked=f;
  previewImg.src=URL.createObjectURL(f);
  preview.style.display='block';
  actions.style.display='none';
  sendWrap.classList.add('show');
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
  showStatus(msg);
  sendBtn.disabled=false;sendBtn.classList.remove('is-success');
  sendBtn.querySelector('svg').style.display='';
  sendLabel.textContent='আবার চেষ্টা করুন';
}
sendBtn.addEventListener('click',function(){
  if(!picked)return;
  sendBtn.disabled=true;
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
        sendBtn.classList.add('is-success');
        sendBtn.innerHTML=ICO_CHECK+'<span>পাঠানো হয়েছে</span>';
      }else{
        sendFailed((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন');
      }
    };
    xhr.onerror=function(){var spin=document.getElementById('sendSpin');if(spin)spin.remove();sendFailed('নেটওয়ার্ক সমস্যা হয়েছে — আবার চেষ্টা করুন')};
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

relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 404, 'bad');
