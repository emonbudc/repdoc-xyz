<?php
declare(strict_types=1);

/**
 * BDRIS forms + record search — shared access guard.
 *
 * Admin always passes; UDC users need the per-application grant
 * (entrepreneur_apps.birth_search_access), same rule as the old tool.
 */

/* ---------------------------------------------------------------------
 * TEMPORARY FAKE OUTAGE (owner request, 2026-11-29): show the BDRIS
 * server as down for every BDRIS Tools page. To restore the tool,
 * set $bdrisFakeDown to false (or delete this whole block) and push.
 * Runs before bootstrap/auth on purpose: everyone sees the same 503,
 * no data or files are touched, and saved records stay untouched.
 * ------------------------------------------------------------------- */
$bdrisFakeDown = true;
if ($bdrisFakeDown) {
    $downScript = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $downWantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
        || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || (string) ($_GET['ajax'] ?? '') === '1'
        || basename($downScript) === 'birth-search.php'
        || str_contains($downScript, '/find/data/');
    $downMessage = 'BDRIS সার্ভার সাময়িকভাবে ডাউন আছে। অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।';
    http_response_code(503);
    header('Retry-After: 600');
    if ($downWantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'server_down',
            'message' => $downMessage,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>BDRIS সার্ভার ডাউন — Repdoc</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f7fc;background-image:radial-gradient(900px 320px at 50% -180px,rgba(11,87,208,.10),transparent 68%);color:#12233f;font-family:'Hind Siliguri','Noto Sans Bengali',system-ui,sans-serif;padding:20px}
.card{background:#fff;border:1px solid #dfe7f2;border-radius:18px;box-shadow:0 18px 40px -28px rgba(16,48,110,.45);max-width:480px;width:100%;padding:36px 28px;text-align:center}
.badge{width:72px;height:72px;margin:0 auto 18px;border-radius:50%;background:#fdf3e7;color:#d38212;display:grid;place-items:center}
.badge svg{width:34px;height:34px}
.pill{display:inline-block;background:#fdf3e7;color:#8a4b16;font-size:12px;font-weight:700;border-radius:999px;padding:4px 12px;letter-spacing:.3px}
h1{font-size:24px;line-height:1.35;margin:14px 0 8px;color:#112240}
p{margin:0;color:#66758c;font-size:14.5px;line-height:1.7}
.btn{display:inline-flex;align-items:center;gap:7px;margin-top:22px;background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;text-decoration:none;font-weight:600;font-size:14px;border-radius:999px;padding:11px 22px;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.btn:hover{background:linear-gradient(180deg,#2b82f0,#0d5edc)}
.note{margin-top:16px;font-size:12.5px;color:#9aa8bd}
</style>
</head>
<body>
<div class="card">
<div class="badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></div>
<span class="pill">সার্ভার ডাউন</span>
<h1>BDRIS সার্ভার সাময়িকভাবে ডাউন আছে</h1>
<p>দুঃখিত, এই মুহূর্তে BDRIS সার্ভারের সঙ্গে সংযোগ করা যাচ্ছে না, তাই বিডিআরআইএস টুলসের সেবা সাময়িকভাবে বন্ধ আছে। অনুগ্রহ করে কিছুক্ষণ পরে আবার চেষ্টা করুন।</p>
<a class="btn" href="" onclick="location.reload();return false;">আবার চেষ্টা করুন</a>
<p class="note">আপনার আগের সংরক্ষিত আবেদনগুলো নিরাপদে আছে — সার্ভার চালু হলেই আবার দেখা যাবে।</p>
</div>
</body>
</html>
    <?php
    exit;
}

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';

if (is_admin() || has_birth_search_access()) {
    return;
}

$script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
$wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
    || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || (string) ($_GET['ajax'] ?? '') === '1'
    || basename($script) === 'birth-search.php'
    || str_contains($script, '/find/data/');

if ($wantsJson) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'forbidden',
        'message' => 'BDRIS Tools access not granted.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (is_logged_in()) {
    flash_set('error', 'বিডিআরআইএস টুলস ব্যবহারের জন্য অ্যাডমিনের অনুমোদন প্রয়োজন।');
    redirect(repdoc_url(is_udc() ? 'Entrepreneur/panel/' : ''));
}

require_login();
