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
 * Shared phone-page stylesheet — the owner-approved redesign from
 * the "BDRIS Relay পেজ — রিডিজাইন প্রিভিউ" Space: iOS-style frosted
 * glass (translucent blurred cards/header/buttons/chips with white
 * highlight borders) over a soft blue/violet gradient backdrop,
 * green-tinted glass for received states, primary #1E4FE0, compact
 * production scale (base 15px, buttons 48px), Anek Bangla only,
 * Material Icons only, minimal copy. Used by the message pages and
 * all upload pages so they never drift apart.
 */
function relay_page_css(): string
{
    return <<<'CSS'
:root{--blue:#1E4FE0;--blue-dark:#163BB0;--ink:#0F1B2E;--muted:#5B6B84;--green:#16A34A;--green-dark:#15803D}
*{box-sizing:border-box}
[hidden]{display:none!important}
body{margin:0;font-family:'Anek Bangla',sans-serif;background:linear-gradient(165deg,#D7E5FF 0%,#E4E1FB 48%,#D8EEE6 125%);background-attachment:fixed;color:var(--ink);font-size:15px;line-height:1.45;-webkit-font-smoothing:antialiased;min-height:100vh}
body::before{content:'';position:fixed;inset:0;background:radial-gradient(420px 300px at 88% -60px,rgba(126,162,255,.5),transparent 70%),radial-gradient(380px 300px at -90px 34%,rgba(167,139,250,.38),transparent 70%),radial-gradient(340px 260px at 110% 78%,rgba(52,211,153,.28),transparent 70%);pointer-events:none;z-index:0}
.app{position:relative;z-index:1;max-width:430px;margin:0 auto}
.mi{font-family:'Material Icons';font-weight:normal;font-style:normal;font-size:20px;line-height:1;display:inline-block;white-space:nowrap;letter-spacing:normal;text-transform:none;-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility;font-feature-settings:'liga'}
.mi-sm{font-size:13px}
.brand{position:relative;background:linear-gradient(145deg,rgba(13,26,48,.88),rgba(11,20,36,.84));-webkit-backdrop-filter:blur(14px) saturate(150%);backdrop-filter:blur(14px) saturate(150%);border-bottom:1px solid rgba(255,255,255,.16);padding:13px 16px;color:#fff}
.brand-row{position:relative;display:flex;align-items:center;gap:10px}
.logo-pill{background:rgba(255,255,255,.92);border:1px solid rgba(255,255,255,.8);border-radius:999px;padding:5px 11px;box-shadow:0 2px 10px rgba(0,0,0,.25);display:inline-flex;align-items:center;flex:0 0 auto}
.logo-pill img{height:24px;width:auto;display:block}
.wordmark{font-weight:700;font-size:18px;letter-spacing:.2px;color:#fff;line-height:1.2}
.brand-sub{position:relative;margin:6px 0 0;font-size:12.5px;line-height:1.45;color:#B9C8E4}
.brand-sub strong{color:#fff;font-weight:600}
.body-pad{padding:12px 12px calc(20px + env(safe-area-inset-bottom));display:flex;flex-direction:column;gap:11px}
.card{background:rgba(255,255,255,.58);-webkit-backdrop-filter:blur(18px) saturate(160%);backdrop-filter:blur(18px) saturate(160%);border:1px solid rgba(255,255,255,.65);border-radius:18px;box-shadow:inset 0 1px 0 rgba(255,255,255,.75),0 10px 30px rgba(31,52,99,.13);padding:14px}
.card.accepted{background:rgba(220,252,231,.55);border-color:rgba(22,163,74,.35)}
.slot-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
.slot-name{font-size:15px;font-weight:600;line-height:1.45;margin:0;flex:1;min-width:0;overflow-wrap:anywhere}
.chip{display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:600;line-height:1;padding:6px 9px;border-radius:999px;flex:none;margin-top:1px;background:rgba(30,79,224,.10);color:var(--blue-dark);border:1px solid rgba(30,79,224,.25);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px)}
.chip .mi{font-size:13px}
.chip.neutral{background:rgba(91,107,132,.12);color:var(--muted);border-color:rgba(91,107,132,.22)}
.chip.green{background:rgba(22,163,74,.13);color:var(--green-dark);border-color:rgba(22,163,74,.35)}
.btn{appearance:none;display:flex;align-items:center;justify-content:center;gap:7px;width:100%;min-height:48px;border:1px solid transparent;border-radius:14px;padding:10px 14px;font:inherit;font-weight:600;font-size:15px;line-height:1.3;cursor:pointer;text-decoration:none;transition:background .18s,border-color .18s,opacity .18s}
.btn .mi{font-size:19px}
.btn:focus-visible{outline:2px solid var(--blue);outline-offset:2px}
.btn-primary{background:linear-gradient(180deg,#2B5BF2,#1E4FE0 55%,#1A45C8);color:#fff;border-color:rgba(255,255,255,.25);box-shadow:inset 0 1px 0 rgba(255,255,255,.35),0 6px 16px rgba(30,79,224,.32)}
.btn-primary:hover{background:linear-gradient(180deg,#2B5BF2,#1E4FE0 55%,#1A45C8);color:#fff}
.btn-glass{background:rgba(255,255,255,.5);-webkit-backdrop-filter:blur(12px) saturate(150%);backdrop-filter:blur(12px) saturate(150%);color:var(--ink);border-color:rgba(255,255,255,.7);box-shadow:inset 0 1px 0 rgba(255,255,255,.6)}
.btn[disabled]{opacity:.7;cursor:not-allowed}
.btn.is-success{background:linear-gradient(180deg,#22C55E,#16A34A);border-color:rgba(255,255,255,.3);color:#fff;opacity:1;cursor:default}
.btn .spin{width:18px;height:18px;flex:0 0 auto;border-radius:50%;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;animation:relay-spin .8s linear infinite}
@keyframes relay-spin{to{transform:rotate(360deg)}}
[data-waiting]{display:flex;flex-direction:column;gap:9px;margin-top:12px}
.pv{margin-top:12px;border-radius:14px;overflow:hidden;border:1px solid rgba(255,255,255,.65);background:rgba(255,255,255,.35);aspect-ratio:4/3}
.pv img{width:100%;height:100%;object-fit:contain;display:block}
.size-row{display:flex;margin-top:8px}
.size-chip{display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:600;line-height:1;padding:5px 8px;border-radius:999px;background:rgba(255,255,255,.5);border:1px solid rgba(255,255,255,.65);color:var(--muted)}
.size-chip .mi{font-size:13px}
.filters{display:flex;gap:8px;margin-top:10px}
.fopt{flex:1 1 0;appearance:none;border:2px solid rgba(255,255,255,.55);background:rgba(255,255,255,.45);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);border-radius:12px;padding:5px 5px 4px;cursor:pointer;font:inherit;min-width:0}
.fopt.sel{border-color:var(--blue);box-shadow:0 0 0 1px var(--blue)}
.fopt .fth{display:block;height:38px;border-radius:8px;overflow:hidden;background:rgba(255,255,255,.4)}
.fopt .fth img{width:100%;height:100%;object-fit:cover;display:block}
.f-magic{filter:brightness(1.08) contrast(1.18) saturate(1.25)}
.f-gray{filter:grayscale(1) contrast(1.05)}
.f-bw{filter:grayscale(1) contrast(1.6) brightness(1.1)}
.flab{display:block;font-size:11.5px;font-weight:600;line-height:1.25;margin-top:4px;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.row-btns{display:flex;gap:9px;margin-top:10px}
.row-btns .btn{flex:1 1 0}
.send-main{margin-top:10px}
.progress{display:none;margin-top:12px;height:8px;background:rgba(255,255,255,.55);border:1px solid rgba(255,255,255,.6);border-radius:999px;overflow:hidden}
.progress i{display:block;height:100%;width:0;background:linear-gradient(90deg,#2B5BF2,#1E4FE0);border-radius:999px;transition:width .15s}
.status{display:none;align-items:flex-start;gap:7px;margin-top:11px;font-size:14px;font-weight:600;line-height:1.45}
.status .mi{font-size:18px;flex:0 0 auto;margin-top:1px}
.status.bad{display:flex;color:#B91C1C}
.state-page{text-align:center;padding:30px 20px 26px}
.icon-circle{width:72px;height:72px;border-radius:50%;display:grid;place-items:center;margin:0 auto 16px;border:1px solid rgba(255,255,255,.65);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
.icon-circle .mi{font-size:36px}
.icon-circle.green{background:rgba(22,163,74,.14);color:var(--green-dark)}
.icon-circle.amber{background:rgba(245,158,11,.16);color:#B45309}
.icon-circle.grey{background:rgba(91,107,132,.13);color:var(--muted)}
.state-page h2{font-size:19px;font-weight:700;line-height:1.4;margin:0}
.slot-card.is-done [data-waiting],.slot-card.is-done [data-picked],.slot-card.is-done .progress{display:none}
.slot-card.is-sent [data-filters],.slot-card.is-sent .row-btns{opacity:.45;pointer-events:none}
.type-select{appearance:none;width:100%;min-height:48px;border:1px solid rgba(255,255,255,.7);border-radius:12px;background-color:rgba(255,255,255,.55);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);color:var(--ink);font:inherit;font-size:15px;font-weight:500;line-height:1.4;padding:10px 38px 10px 13px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%235B6B84' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;background-size:17px}
.type-select:focus{outline:2px solid var(--blue);outline-offset:1px;border-color:var(--blue)}
.sent-row{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:9px 0;border-top:1px solid rgba(15,27,46,.08)}
.sent-row:first-child{padding-top:2px;border-top:0}
.sent-name{font-size:15px;font-weight:600;line-height:1.45;flex:1;min-width:0;overflow-wrap:anywhere}
.sent-list:empty{display:none}
.new-title{font-size:15px;font-weight:600;margin:0 0 10px}
.sheet{position:fixed;inset:0;z-index:80;display:none}
.sheet.open{display:block}
.cam-sheet{background:#04070C}
.cam-sheet video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.cam-guide{position:absolute;left:50%;top:45%;transform:translate(-50%,-50%);width:min(84vw,330px);aspect-ratio:1/1.3;border:2px solid rgba(255,255,255,.85);border-radius:14px;box-shadow:0 0 0 9999px rgba(3,6,12,.45);pointer-events:none}
.cam-top{position:absolute;top:0;left:0;right:0;display:flex;justify-content:space-between;align-items:flex-start;padding:14px;padding-top:calc(14px + env(safe-area-inset-top))}
.round-btn{width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,.5);background:rgba(20,28,44,.45);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);color:#fff;display:grid;place-items:center;cursor:pointer;padding:0}
.round-btn .mi{font-size:22px}
.round-btn.on{background:rgba(245,158,11,.88);border-color:rgba(255,255,255,.7)}
.cam-bottom{position:absolute;left:0;right:0;bottom:0;display:flex;flex-direction:column;align-items:center;gap:9px;padding:18px;padding-bottom:calc(20px + env(safe-area-inset-bottom))}
.capture-btn{width:70px;height:70px;border-radius:50%;background:#fff;border:5px solid rgba(255,255,255,.45);background-clip:padding-box;box-shadow:0 4px 18px rgba(0,0,0,.4);cursor:pointer;padding:0}
.capture-btn:active{transform:scale(.94)}
.sys-link{appearance:none;background:none;border:0;color:rgba(255,255,255,.88);font:inherit;font-size:13.5px;font-weight:600;text-decoration:underline;text-underline-offset:3px;cursor:pointer;padding:4px 8px}
.crop-sheet{background:rgba(6,10,18,.94);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px)}
.crop-sheet.open{display:flex;flex-direction:column}
.crop-main{flex:1;display:flex;align-items:center;justify-content:center;padding:16px;min-height:0}
.crop-stage{position:relative;display:inline-block;max-width:min(94vw,520px)}
.crop-stage>img{display:block;max-width:100%;max-height:calc(100vh - 180px);width:auto;height:auto;border-radius:6px}
.crop-frame{position:absolute;border:2px solid #fff;border-radius:4px;box-shadow:0 0 0 9999px rgba(0,0,0,.5);cursor:move;touch-action:none;background-image:linear-gradient(to right,rgba(255,255,255,.5) 1px,transparent 1px),linear-gradient(to bottom,rgba(255,255,255,.5) 1px,transparent 1px);background-size:33.334% 100%,100% 33.334%}
.crop-frame .h{position:absolute;width:24px;height:24px;border-radius:50%;background:var(--blue);border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.45);transform:translate(-50%,-50%);touch-action:none;padding:0}
.h-tl{left:0;top:0;cursor:nwse-resize}
.h-tr{left:100%;top:0;cursor:nesw-resize}
.h-bl{left:0;top:100%;cursor:nesw-resize}
.h-br{left:100%;top:100%;cursor:nwse-resize}
.crop-bar{display:flex;gap:10px;padding:14px;padding-bottom:calc(14px + env(safe-area-inset-bottom))}
.crop-bar .btn{flex:1}
.crop-bar .btn-glass{color:#fff;background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.35);box-shadow:none}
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
    $icons = ['check' => 'check_circle', 'clock' => 'schedule', 'linkoff' => 'link_off'];
    $icon = $icons[$name] ?? 'link_off';
    return '<span class="mi">' . $icon . '</span>';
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
        . '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">'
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

/** Full-screen camera + crop sheets, shared by every phone page. */
function relay_sheets_html(): string
{
    return <<<'HTML'
<div class="sheet cam-sheet" id="camSheet" aria-hidden="true">
  <video id="camVideo" autoplay playsinline muted></video>
  <div class="cam-guide"></div>
  <div class="cam-top">
    <button type="button" class="round-btn" id="camTorch" hidden aria-label="টর্চ"><span class="mi">flashlight_on</span></button>
    <span></span>
    <button type="button" class="round-btn" id="camClose" aria-label="বন্ধ করুন"><span class="mi">close</span></button>
  </div>
  <div class="cam-bottom">
    <button type="button" class="capture-btn" id="camCapture" aria-label="ছবি তুলুন"></button>
    <button type="button" class="sys-link" id="camSys">সিস্টেম ক্যামেরা</button>
  </div>
</div>
<div class="sheet crop-sheet" id="cropSheet" aria-hidden="true">
  <div class="crop-main">
    <div class="crop-stage" id="cropStage">
      <img id="cropImg" alt="ক্রপের ছবি">
      <div class="crop-frame" id="cropFrame">
        <span class="h h-tl" data-h="tl"></span><span class="h h-tr" data-h="tr"></span><span class="h h-bl" data-h="bl"></span><span class="h h-br" data-h="br"></span>
      </div>
    </div>
  </div>
  <div class="crop-bar">
    <button type="button" class="btn btn-glass" id="cropCancel">বাতিল</button>
    <button type="button" class="btn btn-primary" id="cropApply">ক্রপ করুন</button>
  </div>
</div>
HTML;
}

/**
 * Shared capture engine for the phone pages: in-browser camera
 * (getUserMedia + frame guide + torch when the track offers it,
 * ImageCapture when available, native-capture fallback), gallery
 * pick, CamScanner-style filters (ম্যাজিক কালার default), draggable
 * crop, and the export pipeline — crop → filter → ≤1600px →
 * JPEG quality ladder into the 200–300 KB band (floor 1200px /
 * q0.52, smallest achieved wins past the floor). Emitted once per
 * page; per-page scripts only wire pickers to their send semantics.
 */
function relay_picker_js(): string
{
    return <<<'JS'
function bnNum(n){return String(n).replace(/[0-9]/g,function(d){return '০১২৩৪৫৬৭৮৯'.charAt(+d)})}
function fmtSize(b){if(!b)return '';return bnNum(Math.max(1,Math.round(b/1024)))+' KB'}
function canvasBlob(c,q){return new Promise(function(r){c.toBlob(function(b){r(b)},'image/jpeg',q)})}
function blobToCanvas(blob){
  return new Promise(function(resolve,reject){
    function viaImg(){
      var url=URL.createObjectURL(blob);
      var img=new Image();
      img.onload=function(){try{var c=document.createElement('canvas');c.width=img.naturalWidth;c.height=img.naturalHeight;c.getContext('2d').drawImage(img,0,0);URL.revokeObjectURL(url);resolve(c)}catch(e){URL.revokeObjectURL(url);reject(e)}};
      img.onerror=function(){URL.revokeObjectURL(url);reject(new Error('img'))};
      img.src=url;
    }
    if('createImageBitmap' in window){
      var opts={};
      try{opts={imageOrientation:'from-image'}}catch(e){}
      createImageBitmap(blob,opts).then(function(bmp){
        var c=document.createElement('canvas');c.width=bmp.width;c.height=bmp.height;
        c.getContext('2d').drawImage(bmp,0,0);
        if(bmp.close)bmp.close();
        resolve(c);
      }).catch(viaImg);
    }else{viaImg()}
  });
}
function applyFilter(ctx,w,h,name){
  if(name==='none')return;
  var img=ctx.getImageData(0,0,w,h),d=img.data,i,lum,t;
  if(name==='gray'){
    for(i=0;i<d.length;i+=4){lum=(d[i]*299+d[i+1]*587+d[i+2]*114)/1000;d[i]=lum;d[i+1]=lum;d[i+2]=lum}
  }else if(name==='bw'){
    for(i=0;i<d.length;i+=4){lum=(d[i]*299+d[i+1]*587+d[i+2]*114)/1000;t=lum/255;t=t*t*(3-2*t);t=t*t*(3-2*t);lum=t*255;d[i]=lum;d[i+1]=lum;d[i+2]=lum}
  }else if(name==='magic'){
    var n=w*h,hr=new Uint32Array(256),hg=new Uint32Array(256),hb=new Uint32Array(256);
    for(i=0;i<d.length;i+=4){hr[d[i]]++;hg[d[i+1]]++;hb[d[i+2]]++}
    function pct(hist,p){var target=n*p,cum=0,k;for(k=0;k<256;k++){cum+=hist[k];if(cum>=target)return k}return 255}
    function lut(hist){
      var lo=pct(hist,0.004),hi=pct(hist,0.996);
      if(hi-lo<40){lo=Math.max(0,lo-12);hi=Math.min(255,hi+12)}
      if(hi<=lo){hi=lo+1}
      var L=new Uint8ClampedArray(256),v,x;
      for(v=0;v<256;v++){x=(v-lo)*255/(hi-lo);x=(x-128)*1.10+128;L[v]=x<0?0:(x>255?255:x)}
      return L;
    }
    var LR=lut(hr),LG=lut(hg),LB=lut(hb),r,g,b;
    for(i=0;i<d.length;i+=4){
      r=LR[d[i]];g=LG[d[i+1]];b=LB[d[i+2]];
      lum=(r*299+g*587+b*114)/1000;
      r=lum+(r-lum)*1.28;g=lum+(g-lum)*1.28;b=lum+(b-lum)*1.28;
      d[i]=r<0?0:(r>255?255:r);d[i+1]=g<0?0:(g>255?255:g);d[i+2]=b<0?0:(b>255?255:b);
    }
  }
  ctx.putImageData(img,0,0);
}
function renderWork(p,maxEdge){
  var src=p.srcCanvas,r=p.crop||{x:0,y:0,w:1,h:1};
  var sx=Math.round(r.x*src.width),sy=Math.round(r.y*src.height);
  var sw=Math.max(1,Math.round(r.w*src.width)),sh=Math.max(1,Math.round(r.h*src.height));
  var scale=Math.min(1,maxEdge/Math.max(sw,sh));
  var w=Math.max(1,Math.round(sw*scale)),h=Math.max(1,Math.round(sh*scale));
  var c=document.createElement('canvas');c.width=w;c.height=h;
  var ctx=c.getContext('2d');
  ctx.drawImage(src,sx,sy,sw,sh,0,0,w,h);
  applyFilter(ctx,w,h,p.filter);
  return c;
}
function produceBlob(p){
  var TARGET=300*1024,FLOOR=190*1024,edge=1600,smallest=null;
  function track(b){if(b&&(!smallest||b.size<smallest.size))smallest=b;return b}
  function atEdge(){
    var c=renderWork(p,edge);
    return canvasBlob(c,0.82).then(function(b0){
      track(b0);
      if(!b0)return null;
      if(b0.size>TARGET){
        var qs=[0.76,0.70,0.64,0.58,0.52],i=0;
        function dn(){
          if(i>=qs.length){
            if(edge>1200){edge=Math.max(1200,Math.round(edge*0.88));return atEdge()}
            return smallest;
          }
          return canvasBlob(c,qs[i++]).then(function(b){
            track(b);
            if(b&&b.size<=TARGET)return b;
            return dn();
          });
        }
        return dn();
      }
      if(b0.size<FLOOR){
        return canvasBlob(c,0.88).then(function(b1){
          track(b1);
          if(!b1||b1.size>TARGET)return b0;
          return canvasBlob(c,0.94).then(function(b2){
            track(b2);
            if(b2&&b2.size<=TARGET)return b2;
            return b1;
          });
        });
      }
      return b0;
    });
  }
  return atEdge().then(function(b){return b||smallest});
}
var CamSheet=(function(){
  var sheet=document.getElementById('camSheet');
  if(!sheet)return {open:function(p){p.nativeCam()}};
  var video=document.getElementById('camVideo'),closeBtn=document.getElementById('camClose'),
      torchBtn=document.getElementById('camTorch'),capBtn=document.getElementById('camCapture'),
      sysBtn=document.getElementById('camSys');
  var stream=null,track=null,picker=null,torchOn=false;
  function stop(){
    if(stream){stream.getTracks().forEach(function(t){t.stop()});stream=null;track=null}
    try{video.srcObject=null}catch(e){}
  }
  function close(){sheet.classList.remove('open');sheet.setAttribute('aria-hidden','true');stop();picker=null}
  function open(p){
    if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){p.nativeCam();return}
    picker=p;
    sheet.classList.add('open');sheet.setAttribute('aria-hidden','false');
    navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'},audio:false}).then(function(s){
      if(!picker){s.getTracks().forEach(function(t){t.stop()});return}
      stream=s;track=s.getVideoTracks()[0]||null;
      video.srcObject=s;
      var caps=null;
      try{caps=track&&track.getCapabilities?track.getCapabilities():null}catch(e){}
      torchBtn.hidden=!(caps&&caps.torch);
      torchOn=false;torchBtn.classList.remove('on');
    }).catch(function(){
      window.__camNative=true;
      var pp=picker;close();
      if(pp)pp.nativeCam();
    });
  }
  capBtn.addEventListener('click',function(){
    if(!track)return;
    function done(blob){var pp=picker;close();if(pp&&blob)pp.setSource(blob)}
    function shot(){
      var c=document.createElement('canvas');
      c.width=video.videoWidth||1280;c.height=video.videoHeight||960;
      c.getContext('2d').drawImage(video,0,0,c.width,c.height);
      c.toBlob(function(b){done(b)},'image/jpeg',0.95);
    }
    if(window.ImageCapture&&track){
      try{new ImageCapture(track).takePhoto().then(done).catch(shot)}catch(e){shot()}
    }else{shot()}
  });
  torchBtn.addEventListener('click',function(){
    if(!track)return;
    var want=!torchOn;
    track.applyConstraints({advanced:[{torch:want}]}).then(function(){
      torchOn=want;torchBtn.classList.toggle('on',torchOn);
    }).catch(function(){});
  });
  sysBtn.addEventListener('click',function(){var pp=picker;close();if(pp)pp.nativeCam()});
  closeBtn.addEventListener('click',close);
  return {open:open,close:close};
})();
var CropSheet=(function(){
  var sheet=document.getElementById('cropSheet');
  if(!sheet)return {open:function(){}};
  var stage=document.getElementById('cropStage'),img=document.getElementById('cropImg'),
      frame=document.getElementById('cropFrame'),
      cancelBtn=document.getElementById('cropCancel'),applyBtn=document.getElementById('cropApply');
  var picker=null,rect={x:0.05,y:0.05,w:0.9,h:0.9},drag=null;
  function clamp(v,a,b){return v<a?a:(v>b?b:v)}
  function place(){
    frame.style.left=(rect.x*100)+'%';frame.style.top=(rect.y*100)+'%';
    frame.style.width=(rect.w*100)+'%';frame.style.height=(rect.h*100)+'%';
  }
  function open(p){
    if(!p.srcCanvas)return;
    picker=p;
    rect=p.crop?{x:p.crop.x,y:p.crop.y,w:p.crop.w,h:p.crop.h}:{x:0.05,y:0.05,w:0.9,h:0.9};
    p.srcCanvas.toBlob(function(b){
      if(b)img.src=URL.createObjectURL(b);
      sheet.classList.add('open');sheet.setAttribute('aria-hidden','false');
      requestAnimationFrame(place);
    },'image/jpeg',0.85);
  }
  function close(){sheet.classList.remove('open');sheet.setAttribute('aria-hidden','true');picker=null;drag=null}
  frame.addEventListener('pointerdown',function(e){
    var h=e.target&&e.target.getAttribute?e.target.getAttribute('data-h'):null;
    drag={mode:h?'resize':'move',h:h,sx:e.clientX,sy:e.clientY,r:{x:rect.x,y:rect.y,w:rect.w,h:rect.h}};
    try{frame.setPointerCapture(e.pointerId)}catch(err){}
    e.preventDefault();
  });
  frame.addEventListener('pointermove',function(e){
    if(!drag)return;
    var sr=stage.getBoundingClientRect();
    if(!sr.width||!sr.height)return;
    var dx=(e.clientX-drag.sx)/sr.width,dy=(e.clientY-drag.sy)/sr.height,r={x:drag.r.x,y:drag.r.y,w:drag.r.w,h:drag.r.h};
    if(drag.mode==='move'){
      r.x=clamp(r.x+dx,0,1-r.w);r.y=clamp(r.y+dy,0,1-r.h);
    }else{
      if(drag.h.indexOf('l')>=0){var nx=clamp(r.x+dx,0,r.x+r.w-0.15);r.w=r.x+r.w-nx;r.x=nx}
      if(drag.h.indexOf('r')>=0){r.w=clamp(r.w+dx,0.15,1-r.x)}
      if(drag.h.indexOf('t')>=0){var ny=clamp(r.y+dy,0,r.y+r.h-0.15);r.h=r.y+r.h-ny;r.y=ny}
      if(drag.h.indexOf('b')>=0){r.h=clamp(r.h+dy,0.15,1-r.y)}
    }
    rect=r;place();
  });
  function endDrag(){drag=null}
  frame.addEventListener('pointerup',endDrag);
  frame.addEventListener('pointercancel',endDrag);
  cancelBtn.addEventListener('click',close);
  applyBtn.addEventListener('click',function(){
    if(picker){picker.crop={x:rect.x,y:rect.y,w:rect.w,h:rect.h};picker.refresh()}
    close();
  });
  return {open:open,close:close};
})();
function createPicker(root,opts){
  opts=opts||{};
  function q(s){return root.querySelector(s)}
  var waiting=q('[data-waiting]'),pickedWrap=q('[data-picked]');
  var camBtn=q('[data-cam-btn]'),galIn=q('[data-gal]'),sysIn=q('[data-syscam]');
  var pvImg=q('[data-pv-img]'),sizeChip=q('[data-size-chip]'),sizeTxt=q('[data-size-txt]');
  var filtersEl=q('[data-filters]');
  var retakeBtn=q('[data-retake]'),cropBtn=q('[data-crop]');
  var sendBtn=q('[data-send]'),bar=q('[data-bar]'),barFill=q('[data-bar-fill]'),statusEl=q('[data-status]');
  var procSeq=0;
  var p={
    root:root,srcCanvas:null,srcUrl:'',crop:null,filter:'magic',outBlob:null,
    nativeCam:function(){sysIn.click()},
    setSource:function(blob){setSource(blob)},
    refresh:function(){renderPreview();produce()},
    reset:function(){reset()},
    showStatus:function(msg){showStatus(msg)},
    sendFailed:function(msg){sendFailed(msg)},
    markSuccess:function(){markSuccess()}
  };
  function sendLabelEl(){return sendBtn.querySelector('[data-send-label]')}
  function showStatus(msg){
    statusEl.innerHTML='<span class="mi">error</span><span></span>';
    statusEl.querySelectorAll('span')[1].textContent=msg;
    statusEl.className='status bad';
  }
  function clearStatus(){statusEl.className='status';statusEl.innerHTML=''}
  function resetSendBtn(){
    sendBtn.disabled=!p.outBlob;
    sendBtn.classList.remove('is-success');
    sendBtn.innerHTML='<span class="mi">send</span><span data-send-label>ছবি পাঠান</span>';
  }
  function setFilterUI(name){
    filtersEl.querySelectorAll('[data-filter]').forEach(function(b){
      b.classList.toggle('sel',b.getAttribute('data-filter')===name);
    });
  }
  function renderPreview(){
    if(!p.srcCanvas)return;
    var c=renderWork(p,900);
    c.toBlob(function(b){
      if(!b)return;
      var u=URL.createObjectURL(b),old=pvImg.getAttribute('src');
      pvImg.src=u;
      if(old&&old.indexOf('blob:')===0)setTimeout(function(){URL.revokeObjectURL(old)},500);
    },'image/jpeg',0.85);
  }
  function produce(){
    if(!p.srcCanvas)return;
    var seq=++procSeq;
    sizeChip.hidden=false;sizeTxt.textContent='কমপ্রেস হচ্ছে…';
    sendBtn.disabled=true;
    produceBlob(p).then(function(blob){
      if(seq!==procSeq)return;
      p.outBlob=blob;
      if(blob){sizeTxt.textContent=fmtSize(blob.size);sendBtn.disabled=false}
      else{sizeTxt.textContent=''}
    }).catch(function(){if(seq===procSeq)sizeTxt.textContent=''});
  }
  function setSource(blob){
    if(!blob)return;
    p.outBlob=null;
    blobToCanvas(blob).then(function(c){
      p.srcCanvas=c;p.crop=null;p.filter='magic';
      if(p.srcUrl)URL.revokeObjectURL(p.srcUrl);
      p.srcUrl=URL.createObjectURL(blob);
      root.querySelectorAll('[data-fth-img]').forEach(function(im){im.src=p.srcUrl});
      setFilterUI('magic');
      waiting.style.display='none';
      pickedWrap.hidden=false;
      clearStatus();
      bar.style.display='none';barFill.style.width='0';
      resetSendBtn();
      renderPreview();produce();
    }).catch(function(){showStatus('ছবিটি খোলা যায়নি — আবার চেষ্টা করুন')});
  }
  function reset(){
    procSeq++;
    p.srcCanvas=null;p.outBlob=null;p.crop=null;p.filter='magic';
    setFilterUI('magic');
    pickedWrap.hidden=true;
    waiting.style.display='';
    sizeChip.hidden=true;sizeTxt.textContent='';
    bar.style.display='none';barFill.style.width='0';
    clearStatus();
    resetSendBtn();
  }
  function markSuccess(){
    barFill.style.width='100%';
    sendBtn.disabled=true;
    sendBtn.classList.add('is-success');
    sendBtn.innerHTML='<span class="mi">check</span><span>পাঠানো হয়েছে</span>';
  }
  function sendFailed(msg){
    showStatus(msg);
    sendBtn.disabled=false;
    sendBtn.classList.remove('is-success');
    sendBtn.innerHTML='<span class="mi">send</span><span data-send-label>আবার চেষ্টা করুন</span>';
  }
  camBtn.addEventListener('click',function(){
    if(window.__camNative){p.nativeCam();return}
    CamSheet.open(p);
  });
  galIn.addEventListener('change',function(){
    var f=galIn.files&&galIn.files[0];galIn.value='';
    if(f)setSource(f);
  });
  sysIn.addEventListener('change',function(){
    var f=sysIn.files&&sysIn.files[0];sysIn.value='';
    if(f)setSource(f);
  });
  filtersEl.querySelectorAll('[data-filter]').forEach(function(b){
    b.addEventListener('click',function(){
      var name=b.getAttribute('data-filter');
      if(name===p.filter)return;
      p.filter=name;setFilterUI(name);
      renderPreview();produce();
    });
  });
  retakeBtn.addEventListener('click',reset);
  cropBtn.addEventListener('click',function(){CropSheet.open(p)});
  sendBtn.addEventListener('click',function(){
    if(!p.outBlob)return;
    if(opts.validate&&!opts.validate(p))return;
    sendBtn.disabled=true;
    sendBtn.innerHTML='<span class="spin"></span><span data-send-label>পাঠানো হচ্ছে…</span>';
    clearStatus();
    bar.style.display='block';barFill.style.width='0';
    var fd=new FormData();
    fd.append('token',TOKEN);
    var slotVal=null;
    if(typeof opts.slot==='function')slotVal=opts.slot();
    else if(opts.slot!=null)slotVal=opts.slot;
    if(slotVal!=null&&slotVal!=='')fd.append('slot',slotVal);
    fd.append('file',p.outBlob,'phone-photo.jpg');
    var xhr=new XMLHttpRequest();
    xhr.open('POST','relay.php?action=upload');
    xhr.setRequestHeader('Accept','application/json');
    xhr.upload.onprogress=function(e){if(e.lengthComputable)barFill.style.width=Math.round(e.loaded/e.total*100)+'%'};
    xhr.onload=function(){
      var j=null;try{j=JSON.parse(xhr.responseText)}catch(e){}
      if(xhr.status>=200&&xhr.status<300&&j&&j.ok){
        markSuccess();
        if(opts.onSuccess)opts.onSuccess(p,xhr,j);
      }else{
        sendFailed((j&&j.message)||'ছবি পাঠানো যায়নি — আবার চেষ্টা করুন');
        if(opts.onFailure)opts.onFailure(p,xhr,j);
      }
    };
    xhr.onerror=function(){sendFailed('নেটওয়ার্ক সমস্যা হয়েছে — আবার চেষ্টা করুন')};
    xhr.send(fd);
  });
  return p;
}
JS;
}

/**
 * The capture card body shared by every phone page: waiting state
 * (ক্যামেরা / গ্যালারি), picked state (preview, size chip, filter
 * strip with ম্যাজিক কালার default, আবার তুলুন / ক্রপ, ছবি পাঠান),
 * progress + status. Wired by createPicker() from relay_picker_js().
 */
function relay_picker_html(string $galId): string
{
    $filters = '<div class="filters" data-filters>'
        . '<button type="button" class="fopt" data-filter="none"><span class="fth"><img data-fth-img alt=""></span><span class="flab">আসল</span></button>'
        . '<button type="button" class="fopt sel" data-filter="magic"><span class="fth"><img data-fth-img class="f-magic" alt=""></span><span class="flab">ম্যাজিক কালার</span></button>'
        . '<button type="button" class="fopt" data-filter="gray"><span class="fth"><img data-fth-img class="f-gray" alt=""></span><span class="flab">গ্রেস্কেল</span></button>'
        . '<button type="button" class="fopt" data-filter="bw"><span class="fth"><img data-fth-img class="f-bw" alt=""></span><span class="flab">সাদা-কালো</span></button>'
        . '</div>';
    return '<div data-waiting>'
        . '<button type="button" class="btn btn-primary" data-cam-btn><span class="mi">photo_camera</span>ক্যামেরা</button>'
        . '<label class="btn btn-glass" for="' . relay_h($galId) . '"><span class="mi">photo_library</span>গ্যালারি</label>'
        . '</div>'
        . '<input type="file" id="' . relay_h($galId) . '" data-gal accept="image/*" hidden>'
        . '<input type="file" data-syscam accept="image/*" capture="environment" hidden>'
        . '<div data-picked hidden>'
        . '<div class="pv"><img data-pv-img alt="নির্বাচিত ছবি"></div>'
        . '<div class="size-row"><span class="size-chip" data-size-chip hidden><span class="mi">compress</span><span data-size-txt></span></span></div>'
        . $filters
        . '<div class="row-btns">'
        . '<button type="button" class="btn btn-glass" data-retake><span class="mi">replay</span>আবার তুলুন</button>'
        . '<button type="button" class="btn btn-glass" data-crop><span class="mi">crop</span>ক্রপ</button>'
        . '</div>'
        . '<button type="button" class="btn btn-primary send-main" data-send disabled><span class="mi">send</span><span data-send-label>ছবি পাঠান</span></button>'
        . '</div>'
        . '<div class="progress" data-bar role="progressbar" aria-label="আপলোডের অগ্রগতি"><i data-bar-fill></i></div>'
        . '<div class="status" data-status role="status" aria-live="polite"></div>';
}

/** The session phone page: one card per attachment slot. */
function relay_session_page(array $parent, string $token): void
{
    $slots = pr_session_slots((int) $parent['id']);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $chipFor = static function (string $st): array {
        switch ($st) {
            case 'received':
                return ['', 'upload', 'পাঠানো হয়েছে'];
            case 'consumed':
                return ['green', 'check', 'গৃহীত হয়েছে'];
            case 'expired':
                return ['neutral', 'schedule', 'মেয়াদ শেষ'];
            default:
                return ['neutral', 'schedule', 'অপেক্ষমাণ'];
        }
    };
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
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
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
      <span class="chip<?php echo $chipCls !== '' ? ' ' . relay_h($chipCls) : ''; ?>" data-chip><span class="mi"><?php echo relay_h($chipIco); ?></span><span data-chip-label><?php echo relay_h($chipLabel); ?></span></span>
    </div>
    <?php echo relay_picker_html('gal-' . $type); ?>
  </div>
  <?php } ?>
  </div>
</div>
<?php echo relay_sheets_html(); ?>
<script>
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
<?php echo relay_picker_js(); ?>
(function(){
function setChip(card,cls,label,icon){
  var chip=card.querySelector('[data-chip]');
  chip.className='chip'+(cls?' '+cls:'');
  chip.innerHTML='<span class="mi"></span><span data-chip-label></span>';
  chip.querySelector('.mi').textContent=icon;
  chip.querySelector('[data-chip-label]').textContent=label;
}
document.querySelectorAll('[data-slot-card]').forEach(function(card){
  createPicker(card,{
    slot:card.getAttribute('data-type'),
    onSuccess:function(p){
      card.setAttribute('data-state','received');
      card.classList.add('is-sent');
      setChip(card,'','পাঠানো হয়েছে','upload');
    },
    onFailure:function(p,xhr){
      if(xhr.status===409){
        card.setAttribute('data-state','received');
        card.classList.add('is-sent');
        setChip(card,'','পাঠানো হয়েছে','upload');
      }
      if(xhr.status===410){setTimeout(function(){window.location.reload()},600)}
    }
  });
});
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
        setChip(card,'green','গৃহীত হয়েছে','check');
      }else if(s.status==='received'&&card.getAttribute('data-state')==='pending'){
        card.setAttribute('data-state','received');
        card.classList.add('is-sent');
        setChip(card,'','পাঠানো হয়েছে','upload');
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
    $chipFor = static function (string $st): array {
        switch ($st) {
            case 'received':
                return ['', 'upload', 'পাঠানো হয়েছে'];
            case 'consumed':
                return ['green', 'check', 'গৃহীত হয়েছে'];
            case 'expired':
                return ['neutral', 'schedule', 'মেয়াদ শেষ'];
            default:
                return ['neutral', 'schedule', 'অপেক্ষমাণ'];
        }
    };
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
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<style><?php echo relay_page_css(); ?></style>
</head>
<body>
<div class="app">
  <?php echo relay_brand_header(); ?>
  <div class="body-pad">
  <div class="card" id="sentCard"<?php echo $slots !== [] ? '' : ' style="display:none"'; ?>>
    <div class="sent-list" id="sentList">
    <?php foreach ($slots as $s) {
        [$chipCls, $chipIco, $chipLabel] = $chipFor((string) $s['status']);
        ?>
    <div class="sent-row" data-sent-row data-id="<?php echo (int) $s['id']; ?>">
      <span class="sent-name"><?php echo relay_h((string) $s['attachment_name']); ?></span>
      <span class="chip<?php echo $chipCls !== '' ? ' ' . relay_h($chipCls) : ''; ?>" data-chip><span class="mi"><?php echo relay_h($chipIco); ?></span><span data-chip-label><?php echo relay_h($chipLabel); ?></span></span>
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
    <div style="height:12px"></div>
    <?php echo relay_picker_html('cpGal'); ?>
  </div>
  </div>
</div>
<?php echo relay_sheets_html(); ?>
<script>
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
<?php echo relay_picker_js(); ?>
(function(){
var typeSel=document.getElementById('cpType');
var picker=createPicker(document.getElementById('newCard'),{
  slot:function(){return typeSel.value},
  validate:function(p){
    if(!typeSel.value){p.showStatus('আগে সংযুক্তির ধরন বেছে নিন');typeSel.focus();return false}
    return true;
  },
  onSuccess:function(p){
    refreshStatus();
    setTimeout(function(){p.reset()},900);
  },
  onFailure:function(p,xhr){
    if(xhr.status===410){setTimeout(function(){window.location.reload()},600)}
  }
});
function chipFor(st){
  if(st==='consumed')return ['green','check','গৃহীত হয়েছে'];
  if(st==='received')return ['','upload','পাঠানো হয়েছে'];
  if(st==='expired')return ['neutral','schedule','মেয়াদ শেষ'];
  return ['neutral','schedule','অপেক্ষমাণ'];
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
      chip.innerHTML='<span class="mi"></span><span></span>';
      chip.querySelector('.mi').textContent=c[1];
      chip.querySelectorAll('span')[1].textContent=c[2];
    });
    if((j.slots||[]).length){card2.style.display=''}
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
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<style><?php echo relay_page_css(); ?></style>
</head>
<body>
<div class="app">
  <?php echo relay_brand_header(); ?>
  <div class="body-pad">
  <div class="card" id="singleCard">
    <div class="slot-head">
      <h3 class="slot-name"><?php echo relay_h($attachName); ?></h3>
      <span class="chip neutral"><span class="mi">schedule</span><span>অপেক্ষমাণ</span></span>
    </div>
    <?php echo relay_picker_html('galInput'); ?>
  </div>
  </div>
</div>
<?php echo relay_sheets_html(); ?>
<script>
var TOKEN=<?php echo json_encode($token, JSON_UNESCAPED_SLASHES); ?>;
<?php echo relay_picker_js(); ?>
createPicker(document.getElementById('singleCard'),{});
</script>
</body>
</html>
    <?php
    exit;
}
relay_message_page('লিংকটি ব্যবহার করা যাচ্ছে না', 404, 'bad');
