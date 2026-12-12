<?php
declare(strict_types=1);

/**
 * BDRIS forms + record search — shared access guard.
 *
 * Admin always passes; UDC users need the per-application grant
 * (entrepreneur_apps.birth_search_access), same rule as the old tool.
 */

date_default_timezone_set('Asia/Dhaka');

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__, 2));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_once REPDOC_ROOT . '/src/bdris_tools.php';
require_once REPDOC_ROOT . '/src/bdris_apps.php';
require_once REPDOC_ROOT . '/src/bdris_client.php';
require_once REPDOC_ROOT . '/src/photo_relay.php';
require_once REPDOC_ROOT . '/src/bdris_drafts.php';
require_once REPDOC_ROOT . '/src/claude_draft.php';

/**
 * Per-user saved applications (2026-11-30): every saved application is
 * stamped with its owner's user_id/user_name. saved.php and the tool
 * dashboard only ever show the signed-in user's own applications;
 * admins review other users' applications from the Tool Manager
 * (admin/tool-manager.php?tool=bdris-tools).
 */
function bt_app_owner(): array
{
    $u = current_user();
    return [
        'user_id' => $u ? (int) ($u['id'] ?? 0) : 0,
        'user_name' => $u ? (string) ($u['fullname'] ?? ($u['email'] ?? '')) : '',
    ];
}

function bt_my_user_id(): int
{
    $u = current_user();
    return $u ? (int) ($u['id'] ?? 0) : 0;
}

/**
 * One-time migration: applications saved before per-user ownership
 * existed carry no user_id — assign them to the admin (user_id 1),
 * in both the payload files and index.json. Runs once; the
 * .owners_v1 marker file in the apps folder records completion.
 */
function bt_apps_migrate_owners(): void
{
    $dir = bt_apps_dir();
    if (!is_dir($dir) || is_file($dir . '.owners_v1')) {
        return;
    }
    $adminName = 'Admin';
    try {
        $st = db()->prepare('SELECT fullname, email FROM users WHERE id = 1');
        $st->execute();
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (is_array($row)) {
            $adminName = trim((string) ($row['fullname'] ?? '')) !== ''
                ? (string) $row['fullname']
                : (string) ($row['email'] ?? 'Admin');
        }
    } catch (Throwable $e) {
        // Keep the fallback name; ownership ids still get stamped.
    }
    foreach (bt_apps_keys() as $key) {
        $d = bt_app_get($key);
        if (!is_array($d) || (int) ($d['user_id'] ?? 0) > 0) {
            continue;
        }
        $d['user_id'] = 1;
        $d['user_name'] = $adminName;
        bt_app_put_payload($key, $d);
    }
    $indexPath = $dir . 'index.json';
    if (is_file($indexPath)) {
        $index = bt_apps_index();
        $changed = false;
        foreach ($index as $k => $row) {
            if (is_array($row) && (int) ($row['user_id'] ?? 0) <= 0) {
                $index[$k]['user_id'] = 1;
                $index[$k]['user_name'] = $adminName;
                $changed = true;
            }
        }
        if ($changed) {
            bt_apps_write_index($index);
        }
    }
    @file_put_contents($dir . '.owners_v1', date('c'));
    @chmod($dir . '.owners_v1', 0600);
}

if (is_logged_in()) {
    try {
        bt_apps_migrate_owners();
    } catch (Throwable $e) {
        // Migration must never break the tools; it retries next visit.
    }
}

// Subscription model (owner, 2026-12-12): BDRIS Tools requires an
// active subscription; admins always pass. Existing subscribers keep
// their current expiry. Grace (owner shortened 2026-12-12 evening):
// accounts created before 2026-12-12 keep access until
// 2026-12-13 23:59:59 Asia/Dhaka, with a banner + popup on HTML
// pages; newer accounts need a subscription now.
// Server-side: every BDRIS page/endpoint that includes this guard
// is covered, not only the UI.
$btUser = current_user();
$btUid = $btUser ? (int) ($btUser['id'] ?? 0) : 0;
$btSubscribed = $btUid > 0 && user_has_active_subscription($btUid);
$btGraceUntil = (!$btSubscribed && $btUid > 0) ? repdoc_bdris_grace_until($btUid) : null;
if (is_admin() || $btSubscribed) {
    return;
}
if ($btGraceUntil !== null) {
    // Grace-only user: banner injected right after <body...> on
    // HTML responses; JSON/Ajax responses pass through untouched.
    $btSubUrl = htmlspecialchars(repdoc_url('public/subscribe/'), ENT_QUOTES, 'UTF-8');
    $btGraceBanner = '<div role="status" style="position:relative;z-index:60;background:#FFF4E0;color:#7A4A00;'
        . 'border-bottom:1px solid #F0D9A8;padding:10px 16px;font:600 14px/1.5 \'Anek Bangla\',sans-serif;text-align:center">'
        . 'BDRIS Tools এখন সাবস্ক্রিপশন-ভিত্তিক — আপনার ফ্রি গ্রেস চলবে <b>১৩ ডিসেম্বর ২০২৬ রাত ১১:৫৯</b> পর্যন্ত। '
        . '<a href="' . $btSubUrl . '" style="color:#1E4FE0;font-weight:800">এখনই সাবস্ক্রাইব করুন</a></div>'
        // Owner-ordered popup for grace (entrepreneur) users: shown
        // once per browser session, dismissible, subscribe CTA.
        . '<div id="btGracePopup" role="dialog" aria-modal="true" aria-labelledby="btGracePopupTitle" hidden '
        . 'style="position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(11,20,36,.55)">'
        . '<div style="background:#fff;color:#0B1424;border-radius:16px;max-width:420px;width:100%;padding:24px;'
        . 'font:400 15px/1.6 \'Anek Bangla\',sans-serif;box-shadow:0 20px 50px rgba(0,0,0,.3)">'
        . '<h2 id="btGracePopupTitle" style="margin:0 0 10px;font-size:20px;line-height:1.35">BDRIS Tools এখন সাবস্ক্রিপশন-ভিত্তিক</h2>'
        . '<p style="margin:0 0 10px">আপনার ফ্রি গ্রেস চলবে <b>১৩ ডিসেম্বর ২০২৬ রাত ১১:৫৯</b> পর্যন্ত। '
        . 'এরপর সাবস্ক্রিপশন ছাড়া BDRIS Tools ব্যবহার করা যাবে না।</p>'
        . '<p style="margin:0 0 18px">প্ল্যান: মাসিক <b>৳৪৯৯</b> · ৬ মাস <b>৳৮৯৯</b> · ১ বছর <b>৳১,২৯৯</b> — '
        . 'বিকাশ/নগদে সেন্ড মানি করে TrxID দিলেই চালু।</p>'
        . '<div style="display:flex;gap:10px;flex-wrap:wrap">'
        . '<a href="' . $btSubUrl . '" style="flex:1;text-align:center;background:#1E4FE0;color:#fff;font-weight:800;'
        . 'text-decoration:none;padding:12px 16px;border-radius:10px;min-height:44px">এখনই সাবস্ক্রাইব করুন</a>'
        . '<button type="button" id="btGracePopupClose" style="flex:1;background:#EEF2FB;color:#0B1424;font-weight:700;'
        . 'border:0;padding:12px 16px;border-radius:10px;min-height:44px;cursor:pointer;font-family:inherit">পরে করব</button>'
        . '</div></div></div>'
        . '<script>(function(){try{if(sessionStorage.getItem("btGracePopupSeen"))return;'
        . 'sessionStorage.setItem("btGracePopupSeen","1");}catch(e){}'
        . 'var p=document.getElementById("btGracePopup");if(!p)return;p.hidden=false;p.style.display="flex";'
        . 'var c=document.getElementById("btGracePopupClose");'
        . 'function close(){p.hidden=true;p.style.display="none";}'
        . 'if(c){c.addEventListener("click",close);c.focus();}'
        . 'p.addEventListener("click",function(ev){if(ev.target===p)close();});'
        . 'document.addEventListener("keydown",function(ev){if(ev.key==="Escape")close();});})();</script>';
    ob_start(static function (string $html) use ($btGraceBanner): string {
        if (stripos($html, '<body') === false || stripos($html, '<!doctype') === false) {
            return $html;
        }
        return preg_replace('/<body\b[^>]*>/i', '$0' . $btGraceBanner, $html, 1) ?? $html;
    });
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
        'message' => 'BDRIS Tools ব্যবহারে সক্রিয় সাবস্ক্রিপশন প্রয়োজন।',
        'subscribe_url' => repdoc_url('public/subscribe/'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (is_logged_in()) {
    flash_set('error', 'বিডিআরআইএস টুলস ব্যবহারে সক্রিয় সাবস্ক্রিপশন প্রয়োজন — প্ল্যান বেছে পেমেন্ট করুন।');
    redirect(repdoc_url('public/subscribe/'));
}

require_login();
