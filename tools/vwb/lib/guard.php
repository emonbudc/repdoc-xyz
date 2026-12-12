<?php
/**
 * VWB আবেদন — access guard (TCB টুলের মতো)।
 * Repdoc লগইন সেশন থেকে যাচাই করে: admin অথবা admin অনুমোদিত ব্যবহারকারী
 * (users.vwb_access = 1) — দেখুন tools/vwb/lib/vwb_access.php।
 * অনুমোদিত না হলে 403। এই টুল PHP সেশনে কিছু রাখে না, তাই সেশন আলাদা
 * করার দরকার নেই।
 */
declare(strict_types=1);

(function (): void {
    $root = dirname(__DIR__, 3);
    if (!function_exists('is_admin') && is_file($root . '/src/bootstrap.php')) {
        if (!defined('REPDOC_ROOT')) {
            define('REPDOC_ROOT', $root);
        }
        require_once $root . '/src/bootstrap.php';
    }
    if (!function_exists('vwb_user_can_access') && is_file(__DIR__ . '/vwb_access.php')) {
        require_once __DIR__ . '/vwb_access.php';
    }
    if (!function_exists('vwb_user_can_access') || !vwb_user_can_access()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'tools.repdoc.xyz');
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/tools/vwb/');
        $loginUrl = 'https://repdoc.xyz/public/login/?next=' . rawurlencode('https://' . $host . $uri);
        // UX-112: লগইন করা কিন্তু অ্যাক্সেস না-পাওয়া ব্যবহারকারীকে লগইন
        // বোতামে ঘুরিয়ে একই 403-এ ফেরত পাঠানো যাবে না — তাদের জন্য
        // আলাদা বার্তা + ড্যাশবোর্ডের লিংক।
        $loggedIn = function_exists('is_logged_in') && is_logged_in();
        $guardTitle = $loggedIn ? 'এই টুলের অ্যাক্সেস নেই — Repdoc' : 'শুধুমাত্র Admin-এর জন্য — Repdoc';
        $guardHeading = $loggedIn ? 'এই টুলের অ্যাক্সেস নেই' : 'শুধুমাত্র Admin-এর জন্য';
        $guardText = $loggedIn
            ? 'এই টুলের অ্যাক্সেস আপনার অ্যাকাউন্টে নেই — অ্যাডমিনের সঙ্গে যোগাযোগ করুন।'
            : 'এই টুলটি শুধু Admin অথবা Admin অনুমোদিত ব্যবহারকারী ব্যবহার করতে পারবেন।';
        $guardCta = $loggedIn
            ? '<a class="btn" href="/">ড্যাশবোর্ডে ফিরুন</a>'
            : '<a class="btn" href="' . $loginUrl . '">লগইন করুন</a>';
        echo <<<HTML
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0b57d0"><title>{$guardTitle}</title>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
<style>
:root{--blue:#0b57d0;--ink:#12233f;--muted:#66758c;--line:#dfe7f2;--page:#f4f7fc;--radius:16px;--shadow:0 12px 32px -24px rgba(16,48,110,.35);--font-bn:'Anek Bangla','Noto Sans Bengali',system-ui,-apple-system,'Segoe UI',sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--page);color:var(--ink);font-family:var(--font-bn);font-size:15px;line-height:1.6;-webkit-font-smoothing:antialiased}
.wrap{max-width:960px;margin:0 auto;padding:0 16px}
.hero{background:linear-gradient(112deg,#083ea9 0%,#0b57d0 55%,#1d7ae6 100%);color:#fff;padding:30px 0 26px}
.hero h1{margin:0 0 6px;font-size:24px;line-height:1.35}
.hero p{margin:0;opacity:.92;font-size:14.5px;max-width:640px}
.card{max-width:560px;margin:28px auto;background:#fff;border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:36px 28px;text-align:center}
.card .material-symbols-outlined{font-size:46px;color:var(--blue);display:block;margin-bottom:10px}
.card h2{margin:0 0 8px;font-size:21px;line-height:1.4}
.card p{margin:0 0 20px;color:var(--muted)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:999px;padding:11px 22px;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;background:linear-gradient(180deg,#1a73e8,#0b57d0);color:#fff;box-shadow:0 10px 20px -14px rgba(11,87,208,.9)}
.footer{color:var(--muted);font-size:12.5px;text-align:center;padding:8px 0 34px}
</style></head><body>
<header class="hero"><div class="wrap"><h1>ভিডব্লিউবি আবেদন</h1><p>২০২৭–২০২৯ চক্রের সংরক্ষিত আবেদন — খসড়া থেকে সরাসরি সরকারি ফরমে পাঠান।</p></div></header>
<main class="wrap"><div class="card">
<span class="material-symbols-outlined">lock</span>
<h2>{$guardHeading}</h2>
<p>{$guardText}</p>
{$guardCta}
</div><p class="footer">VWB আবেদন · Repdoc</p></main>
</body></html>
HTML;
        exit;
    }
})();
