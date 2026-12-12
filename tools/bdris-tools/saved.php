<?php
defined('FF_CACHE') || define('FF_CACHE', __DIR__ . '/cache/');
ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

require __DIR__ . '/guard.php';
require_once __DIR__ . '/house-ad.php';

$svAjax = (string)($_GET['ajax'] ?? '') === '1';

function sv_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sv_num($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function sv_apps_dir(): string
{
    return bt_apps_dir();
}

function sv_app_time(array $row): int
{
    $iso = trim((string)($row['submitted_iso'] ?? ''));
    if ($iso !== '') {
        $t = strtotime($iso);
        if ($t !== false) {
            return $t;
        }
    }
    $txt = trim((string)($row['submitted_at'] ?? ''));
    if ($txt !== '') {
        $dt = DateTime::createFromFormat('d/m/Y, h:i A', $txt);
        if ($dt instanceof DateTime) {
            return $dt->getTimestamp();
        }
    }
    $file = sv_apps_dir() . (string)($row['file'] ?? '');
    return is_file($file) ? (int)filemtime($file) : 0;
}

function sv_row_from_details(array $d): array
{
    return bt_apps_row_from_details($d);
}

function sv_split_addr(string $addr): array
{
    return array_values(array_filter(array_map('trim', explode(',', $addr)), 'strlen'));
}

function sv_addr_chain(string $addr): array
{
    $p = sv_split_addr($addr);
    $last = $p ? mb_strtolower((string)end($p)) : '';
    if ($last === 'বাংলাদেশ' || $last === 'bangladesh') {
        array_pop($p);
    }
    $last = $p ? (string)end($p) : '';
    if ($last !== '' && preg_match('/(বিভাগ|division)\s*$/iu', $last)) {
        array_pop($p);
    }
    return $p;
}

function sv_print_relation(string $label): string
{
    return [
        'পিতা' => 'Father',
        'মাতা' => 'Mother',
        'নিজ' => 'Self',
        'দাদা' => 'PaternalGrandfather',
        'দাদি' => 'PaternalGrandmother',
        'নানা' => 'MaternalGrandfather',
        'নানি' => 'MaternalGrandmother',
        'অভিভাবক' => 'Guardian',
        'অন্যান্য' => 'Others',
    ][$label] ?? '';
}

function sv_apps_index(bool $all = false): array
{
    $items = [];
    foreach (bt_apps_index() as $key => $row) {
        if (!is_array($row)) {
            continue;
        }
        $row['key'] = (string)$key;
        $items[] = $row;
    }
    if (!$items) {
        foreach (bt_apps_keys() as $key) {
            $d = bt_app_get($key);
            if (!is_array($d)) {
                continue;
            }
            $row = sv_row_from_details($d);
            $row['key'] = $key;
            $row['file'] = $key . '.json';
            $items[] = $row;
        }
    }
    foreach ($items as &$it) {
        $it['kind'] = (string)($it['kind'] ?? 'birth');
        $it['time'] = sv_app_time($it);
        $it['key'] = (string)($it['key'] ?? '');
    }
    unset($it);
    usort($items, function ($a, $b) {
        return (int)$b['time'] <=> (int)$a['time'];
    });
    // Per-user scoping: by default this page lists only the signed-in
    // user's own applications. Admin "all" mode ($all — requested via
    // ?view=all, honoured only for admins by the caller) skips the
    // filter so the admin can review every user's applications here.
    if ($all) {
        return $items;
    }
    $myId = bt_my_user_id();
    $items = array_values(array_filter($items, function ($it) use ($myId) {
        return (int)($it['user_id'] ?? 0) === $myId;
    }));
    return $items;
}

function sv_app_load(string $key): ?array
{
    $j = bt_app_get($key);
    if (!is_array($j)) {
        return null;
    }
    // Ownership: only the owner may open a saved application. The one
    // exception is an admin arriving from the Tool Manager with
    // admin_view=1 (view/print review of another user's application).
    if ((int)($j['user_id'] ?? 0) !== bt_my_user_id()) {
        if (!(is_admin() && (string)($_GET['admin_view'] ?? '') === '1')) {
            return null;
        }
    }
    return $j;
}

function sv_icon(string $name): string
{
    $paths = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'speaker' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/><path d="M19 6a8 8 0 0 1 0 12"/>',
        'doc' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/>',
        'check' => '<path d="m20 6-11 11-5-5"/>',
        'arrow' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
    ];
    $path = $paths[$name] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function sv_ajax_out(string $title, string $main, string $typeLinks, bool $print = false, string $layout = 'report', ?int $count = null): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'title' => $title,
        'main' => $main,
        'typeLinks' => $typeLinks,
        'print' => $print,
        'layout' => $layout === 'detail' ? 'detail' : 'report',
        'count' => $count,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sv_en_num($v): string
{
    // Bengali digits → English digits (dates of birth are shown with
    // English digits in the redesign, as in the preview).
    return strtr((string)$v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
}

function sv_time_bn(string $v): string
{
    // Stored as "d/m/Y, h:i A" (English digits) — the preview shows
    // the same moment in Bengali digits with a day-part word.
    $dt = DateTime::createFromFormat('d/m/Y, h:i A', trim($v));
    if (!$dt instanceof DateTime) {
        return $v;
    }
    $h = (int)$dt->format('G');
    if ($h >= 5 && $h < 12) {
        $part = 'সকাল';
    } elseif ($h >= 12 && $h < 15) {
        $part = 'দুপুর';
    } elseif ($h >= 15 && $h < 18) {
        $part = 'বিকাল';
    } elseif ($h >= 18 && $h < 20) {
        $part = 'সন্ধ্যা';
    } else {
        $part = 'রাত';
    }
    return sv_num($dt->format('d/m/Y')) . ', ' . $part . ' ' . sv_num($dt->format('h:i'));
}

function sv_page_open(string $title, string $layout = 'report', string $quickLinks = ''): void
{
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    $layout = $layout === 'detail' ? 'detail' : 'report';
    // ── Shell context (presentation only; reads the existing session) ──
    // Same role-aware shell as the BDRIS Tools dashboard (index.php):
    // admins get the admin tag/panel link, entrepreneurs the UDC one.
    $svMe = function_exists('current_user') ? current_user() : null;
    $svIsAdmin = function_exists('is_admin') ? is_admin() : false;
    $svName = $svMe
        ? (trim((string)($svMe['fullname'] ?? '')) !== '' ? (string)$svMe['fullname'] : (string)($svMe['email'] ?? ''))
        : '';
    $svPhoto = ($svMe && function_exists('repdoc_profile_photo_url')) ? repdoc_profile_photo_url((int)($svMe['id'] ?? 0)) : '';
    $svAvatar = 'https://repdoc.xyz' . ($svPhoto !== '' ? $svPhoto : repdoc_url($svIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
    $svPanelHome = $svIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
    $svProfile = $svIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
    $svRoleTag = $svIsAdmin ? 'Admin' : 'UDC Panel';
    $svLogout = repdoc_url('public/logout.php');
    $svSite = repdoc_url('');
    echo '<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>' . sv_h($title) . '</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=31">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem(\'bdris-tools-rail\') === \'1\') document.documentElement.classList.add(\'bt-rail\'); } catch (e) {}</script>
</head>
<body class="bt-saved ' . $layout . '">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar ' . ($svIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc') . '" id="btSidebar" aria-label="' . sv_h($svRoleTag) . ' panel">
  ' . ($svIsAdmin ? '
  <div class="bt-brand-row">
    <a class="bt-brand" href="' . sv_h($svPanelHome) . '" aria-label="Repdoc ' . sv_h($svRoleTag) . ' — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
      <span class="bt-brand-tag">Admin</span>
    </a>
    <button type="button" class="bt-icon-btn bt-collapse" id="btCollapse" aria-label="সাইডবার ছোট করুন" title="সাইডবার ছোট করুন">
      <span class="mi" aria-hidden="true">chevron_left</span>
    </button>
  </div>

  <div class="bt-nav-search">
    <span class="mi" aria-hidden="true">search</span>
    <input type="search" id="btNavSearch" placeholder="Search menu..." autocomplete="off" aria-label="মেনু খুঁজুন">
    <kbd aria-hidden="true">/</kbd>
  </div>' : '
  <a class="bt-brand-udc" href="' . sv_h($svPanelHome) . '" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="assets/repdoc/logo.png" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>') . '

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="index.php"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="form.php"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="death.php"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="correction.php"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link is-active" href="saved.php" aria-current="page"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    ' . bd_sidebar_link('') . '
    <a class="bt-link" href="merge.php"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="find/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    ' . ($svIsAdmin ? '<a class="bt-link" href="find-v2/index.php"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a>' : '') . '
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="/genaretor/birth/"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="/genaretor/birth-v2/"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="/genaretor/death/"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="/tools/nid/"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="' . sv_h($svProfile) . '" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
    <img class="bt-avatar" src="' . sv_h($svAvatar) . '" alt="" aria-hidden="true">
    <span class="bt-who"><strong>' . sv_h($svName) . '</strong><span>' . sv_h($svRoleTag) . '</span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="' . sv_h($svSite) . '" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="' . sv_h($svLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </span>
  </div>
</aside>

<div class="bt-content">
  <header class="bt-topbar">
    <button type="button" class="bt-icon-btn bt-menu-btn" id="btMenuBtn" aria-label="মেনু খুলুন" aria-controls="btSidebar" aria-expanded="false">
      <span class="mi" aria-hidden="true">menu</span>
    </button>
    <button type="button" class="bt-icon-btn bt-rail-btn" id="btRailBtn" aria-label="সাইডবার দেখান/লুকান" title="সাইডবার দেখান/লুকান" aria-pressed="false">
      <span class="mi" aria-hidden="true">view_sidebar</span>
    </button>
    <a class="bt-topbar-brand" href="' . sv_h($svPanelHome) . '" aria-label="Repdoc ' . sv_h($svRoleTag) . ' — প্যানেল হোম">
      <img src="assets/repdoc/logo.png" alt="Repdoc" height="30">
    </a>
    <p class="bt-topbar-title">' . ($svIsAdmin ? '' : 'UDC<span class="bt-crumb-sep">/</span>') . '<span class="bt-crumb-cur" id="svHeroTitle">' . sv_h($title) . '</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="find/index.php" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="' . sv_h($svProfile) . '" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="' . sv_h($svAvatar) . '" alt="" aria-hidden="true">
        <span class="bt-who"><strong>' . sv_h($svName) . '</strong></span>
      </a>
      <a class="bt-icon-btn" href="' . sv_h($svLogout) . '" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap">';
    // Announcement marquee — full-page render only; the ajax path
    // (sv_ajax_out JSON) never reaches this function.
    require __DIR__ . '/marquee.php';
    echo '</div>
';
}

function sv_page_close(): void
{
    // Footer last-updated date (owner rule): latest mtime of this page,
    // the shared shell CSS and the shell JS, in Bangla (Dhaka).
    $svUpdatedTs = max(
        (int)@filemtime(__FILE__),
        (int)@filemtime(__DIR__ . '/assets/bdris-redesign.css'),
        (int)@filemtime(__DIR__ . '/assets/bdris-shell.js')
    );
    if ($svUpdatedTs <= 0) {
        $svUpdatedTs = time();
    }
    $svUpdatedDt = (new DateTimeImmutable('@' . $svUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
    $svBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    $svUpdated = strtr(
        $svUpdatedDt->format('j') . ' ' . $svBnMonths[(int)$svUpdatedDt->format('n') - 1] . ' ' . $svUpdatedDt->format('Y'),
        ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
    );
    echo str_replace('%%BDRIS_UPDATED%%', sv_h($svUpdated), <<<'HTML'
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS টুলস</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="../../index.php">হোম</a><a href="index.php">BDRIS টুলস</a><a href="saved.php">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: %%BDRIS_UPDATED%%</span></div></div></footer>
</div>
</div>

<div id="svLive" class="sv-sr-only" role="status" aria-live="polite"></div>
<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="index.php"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="form.php"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="correction.php"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="death.php"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a class="is-active" href="saved.php" aria-current="page"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<script>
(function () {
    'use strict';
    var rootMain = document.getElementById('svMain');
    var rootLinks = document.getElementById('svTypeLinks');
    if (!rootMain || !rootLinks) {
        return;
    }
    var seq = 0;
    var bar = document.createElement('div');
    bar.className = 'sv-ajax-bar';
    document.body.appendChild(bar);

    /* Error popup (preview errbox shell) with optional retry.
       Error popups may be dismissed with Esc/backdrop/ঠিক আছে —
       unlike confirm/failure popups, which are button-only. */
    var lastFocus = null;
    function closePopup() {
        var ov = document.getElementById('svErrOverlay');
        if (ov) {
            ov.remove();
        }
        document.removeEventListener('keydown', popupKeys, true);
        if (lastFocus && document.contains(lastFocus)) {
            lastFocus.focus({ preventScroll: true });
        }
        lastFocus = null;
    }
    function popupKeys(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            closePopup();
        }
    }
    function showError(message, retry) {
        closePopup();
        lastFocus = document.activeElement;
        var ov = document.createElement('div');
        ov.className = 'bd-modal-overlay';
        ov.id = 'svErrOverlay';
        ov.innerHTML = '<div class="bd-modal" role="alertdialog" aria-modal="true" aria-label="ত্রুটি">'
            + '<div class="bd-modal-icon"><span class="mi" aria-hidden="true">error</span></div>'
            + '<p class="bd-modal-msg"></p>'
            + '<div class="bd-modal-actions">'
            + (retry ? '<button type="button" class="bd-btn bd-btn-ghost" data-sv-close>ঠিক আছে</button>'
                + '<button type="button" class="bd-btn bd-btn-main" data-sv-retry><span class="mi" aria-hidden="true">refresh</span>আবার চেষ্টা করুন</button>'
                : '<button type="button" class="bd-btn bd-btn-main" data-sv-close>ঠিক আছে</button>')
            + '</div></div>';
        ov.querySelector('.bd-modal-msg').textContent = message;
        ov.addEventListener('click', function (event) {
            if (event.target === ov || event.target.closest('[data-sv-close]')) {
                closePopup();
            } else if (event.target.closest('[data-sv-retry]')) {
                closePopup();
                if (retry) {
                    retry();
                }
            }
        });
        document.body.appendChild(ov);
        document.addEventListener('keydown', popupKeys, true);
        var first = ov.querySelector('[data-sv-retry]') || ov.querySelector('[data-sv-close]');
        if (first) {
            first.focus();
        }
    }
    /* Print helpers (print.js) report failures through here so the
       user sees the same popup instead of a browser alert. */
    window.svPrintError = function (message) {
        showError(message || 'প্রিন্ট করা যায়নি। আবার চেষ্টা করুন।', null);
    };

    function setBusy(on) {
        var main = document.getElementById('svMain');
        var links = document.getElementById('svTypeLinks');
        var card = document.getElementById('svListCard');
        if (card) {
            card.classList.toggle('sv-loading', on);
        }
        var wrap = document.getElementById('svSearchWrap');
        if (wrap) {
            wrap.classList.toggle('is-loading', on);
        }
        if (main) {
            main.classList.toggle('sv-pending', on);
            main.setAttribute('aria-busy', on ? 'true' : 'false');
        }
        if (links) {
            links.classList.toggle('sv-pending', on);
        }
        bar.classList.toggle('on', on);
    }

    function savedUrl(value, base) {
        try {
            var url = new URL(value, base || location.href);
            if (url.origin !== location.origin) {
                return null;
            }
            if (url.pathname.replace(/\/+$/, '') !== location.pathname.replace(/\/+$/, '')) {
                return null;
            }
            return url;
        } catch (err) {
            return null;
        }
    }

    function plainUrl(url) {
        var clean = new URL(url.href);
        clean.searchParams.delete('ajax');
        return clean;
    }

    function script(src) {
        return new Promise(function (resolve, reject) {
            var el = document.createElement('script');
            el.src = src + (src.indexOf('?') === -1 ? '?' : '&') + 'v=' + Date.now();
            el.async = false;
            el.onload = resolve;
            el.onerror = function () { reject(new Error(src)); };
            document.body.appendChild(el);
        });
    }

    function printAssets() {
        var jobs = [];
        if (!window.PDFLib) {
            jobs.push(script('assets/bdris-print/pdf-lib.min.js'));
        }
        if (!window.pdfjsLib) {
            jobs.push(script('assets/bdris-print/pdf.min.js'));
        }
        return Promise.all(jobs).then(function () {
            return script('assets/bdris-print/print.js');
        });
    }

    function apply(data, url, push, scroll, focusState) {
        var oldMain = document.getElementById('svMain');
        var oldLinks = document.getElementById('svTypeLinks');
        if (!oldMain || !oldLinks || typeof data.main !== 'string') {
            throw new Error('invalid');
        }
        oldMain.outerHTML = data.main;
        if (typeof data.typeLinks === 'string') {
            oldLinks.innerHTML = data.typeLinks;
        }
        var hero = document.getElementById('svHeroTitle');
        if (hero && data.title) {
            hero.textContent = data.title;
        }
        if (data.title) {
            document.title = data.title;
        }
        document.body.classList.remove('report', 'detail');
        document.body.classList.add(data.layout === 'detail' ? 'detail' : 'report');
        if (push === 'replace') {
            history.replaceState({ sv: 1 }, '', plainUrl(url).href);
        } else if (push) {
            history.pushState({ sv: 1 }, '', plainUrl(url).href);
        }
        if (typeof data.count === 'number') {
            var live = document.getElementById('svLive');
            if (live) {
                live.textContent = String(data.count).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) + 'টি আবেদন পাওয়া গেছে';
            }
        }
        if (focusState) {
            var target = null;
            if (focusState.id) {
                target = document.getElementById(focusState.id === 'svQClear' ? 'svQ' : focusState.id);
            }
            if (!target && focusState.href) {
                var scope = document.querySelectorAll('#svMain a[href], #svTypeLinks a[href]');
                for (var fi = 0; fi < scope.length; fi++) {
                    if (scope[fi].getAttribute('href') === focusState.href) {
                        target = scope[fi];
                        break;
                    }
                }
            }
            if (!target && focusState.inside) {
                /* The focused control was replaced (e.g. the clicked
                   pager number is now the current page) — land on the
                   list/detail container instead of losing focus to
                   <body>. */
                target = document.getElementById('svListCard') || document.querySelector('.sv-detail');
                if (target && !target.hasAttribute('tabindex')) {
                    target.setAttribute('tabindex', '-1');
                }
            }
            if (target) {
                target.focus({ preventScroll: true });
                if (typeof focusState.start === 'number' && target.setSelectionRange) {
                    try { target.setSelectionRange(focusState.start, focusState.start); } catch (err) {}
                }
            }
        }
        var main = document.getElementById('svMain');
        if (main) {
            main.classList.remove('sv-pending');
            main.setAttribute('aria-busy', 'false');
        }
        var links = document.getElementById('svTypeLinks');
        if (links) {
            links.classList.remove('sv-pending');
        }
        if (data.print) {
            var buttons = document.querySelectorAll('#bdrisPrintNowBtn, #bdrisPrintBtn');
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].disabled = true;
            }
            printAssets().then(function () {
                for (var j = 0; j < buttons.length; j++) {
                    buttons[j].disabled = false;
                }
            }).catch(function () {
                for (var k = 0; k < buttons.length; k++) {
                    buttons[k].disabled = false;
                }
                showError('প্রিন্টের প্রয়োজনীয় ফাইল লোড করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।', function () {
                    printAssets().catch(function () {
                        showError('প্রিন্টের প্রয়োজনীয় ফাইল এখনো লোড করা যায়নি। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।', null);
                    });
                });
            });
        }
        if (scroll === 'top') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else if (scroll === 'list') {
            var listCard = document.getElementById('svListCard');
            if (listCard) {
                var y = listCard.getBoundingClientRect().top + window.pageYOffset - 84;
                window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
            }
        }
    }

    function load(url, push, scroll) {
        var target = plainUrl(url);
        var token = ++seq;
        var active = document.activeElement;
        var focusState = null;
        if (active && active !== document.body) {
            focusState = {
                id: active.id || '',
                href: active.getAttribute ? (active.getAttribute('href') || '') : '',
                inside: !!(active.closest && active.closest('#svMain, #svTypeLinks')),
                start: typeof active.selectionStart === 'number' ? active.selectionStart : null
            };
        }
        setBusy(true);
        var request = new URL(target.href);
        request.searchParams.set('ajax', '1');
        fetch(request.href, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('http');
            }
            return response.json();
        }).then(function (data) {
            if (token !== seq) {
                return;
            }
            apply(data, target, push, scroll, focusState);
        }).catch(function () {
            if (token === seq) {
                /* No silent full-page reload: keep the current view
                   and offer a retry in a popup. */
                showError('তথ্য লোড করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।', function () {
                    load(target, push, scroll);
                });
            }
        }).then(function () {
            if (token === seq) {
                setBusy(false);
            }
        });
    }

    function clickable(node) {
        if (!node) {
            return null;
        }
        return node.closest ? node.closest('a') : null;
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        var link = clickable(event.target);
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }
        var href = link.getAttribute('href') || '';
        if (href === '' || href.charAt(0) === '#') {
            return;
        }
        var url = savedUrl(href);
        if (!url) {
            return;
        }
        if (link.getAttribute('data-range') === 'date') {
            var form = document.getElementById('svDates');
            if (form && form.hidden) {
                event.preventDefault();
                form.hidden = false;
                var chips = link.closest('.sv-seg') ? link.closest('.sv-seg').querySelectorAll('.sv-seg-link') : [];
                for (var ci = 0; ci < chips.length; ci++) {
                    var on = chips[ci] === link;
                    chips[ci].classList.toggle('on', on);
                    if (on) {
                        chips[ci].setAttribute('aria-current', 'true');
                    } else {
                        chips[ci].removeAttribute('aria-current');
                    }
                }
                var from = document.getElementById('svFrom');
                if (from) {
                    from.focus();
                }
                return;
            }
        }
        event.preventDefault();
        /* Detail opens at the top; pager/filter/tab/back land on
           the head of the list. */
        load(url, true, url.searchParams.get('id') ? 'top' : 'list');
    });

    function rangeError(form) {
        var from = form.querySelector('[name="from"]');
        var to = form.querySelector('[name="to"]');
        var err = document.getElementById('svRangeErr');
        var bad = !!(from && to && from.value && to.value && from.value > to.value);
        if (from) {
            from.classList.toggle('err', bad);
            from.setAttribute('aria-invalid', bad ? 'true' : 'false');
        }
        if (to) {
            to.classList.toggle('err', bad);
            to.setAttribute('aria-invalid', bad ? 'true' : 'false');
        }
        if (err) {
            err.hidden = !bad;
        }
        return bad ? from : null;
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.classList) {
            return;
        }
        if (form.classList.contains('sv-search-form')) {
            event.preventDefault();
            var surl = savedUrl(form.getAttribute('action') || location.href);
            if (!surl) {
                return;
            }
            surl.search = '';
            new FormData(form).forEach(function (value, key) {
                if (value !== '') {
                    surl.searchParams.set(key, value);
                }
            });
            load(surl, true, false);
            return;
        }
        if (!form.classList.contains('dates')) {
            return;
        }
        event.preventDefault();
        var badFrom = rangeError(form);
        if (badFrom) {
            badFrom.focus();
            return;
        }
        var btn = form.querySelector('.sv-report-btn');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('is-loading');
            btn.innerHTML = '<span class="bd-spinner" aria-hidden="true"></span>রিপোর্ট তৈরি হচ্ছে…';
        }
        var url = savedUrl(form.getAttribute('action') || location.href);
        if (!url) {
            return;
        }
        url.search = '';
        var data = new FormData(form);
        data.forEach(function (value, key) {
            if (value !== '') {
                url.searchParams.set(key, value);
            }
        });
        load(url, true, 'list');
    });

    var searchTimer = null;
    document.addEventListener('input', function (event) {
        var el = event.target;
        if (!el || el.id !== 'svQ') {
            return;
        }
        var wrap = document.getElementById('svSearchWrap');
        if (wrap) {
            wrap.classList.toggle('has-q', el.value.trim() !== '');
        }
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            var url = savedUrl(location.href);
            if (!url) {
                return;
            }
            url.searchParams.delete('id');
            url.searchParams.delete('page');
            var q = el.value.trim();
            if (q === '') {
                url.searchParams.delete('q');
            } else {
                url.searchParams.set('q', q);
            }
            load(url, 'replace', false);
        }, 400);
    });

    document.addEventListener('change', function (event) {
        var el = event.target;
        if (el && (el.id === 'svFrom' || el.id === 'svTo')) {
            var form = document.getElementById('svDates');
            if (form) {
                rangeError(form);
            }
        }
    });

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        if (!window.matchMedia || !window.matchMedia('(max-width: 720px)').matches) {
            return;
        }
        var row = event.target && event.target.closest ? event.target.closest('tr[data-href]') : null;
        if (!row || (event.target.closest && event.target.closest('a, button'))) {
            return;
        }
        var url = savedUrl(row.getAttribute('data-href') || '');
        if (url) {
            event.preventDefault();
            load(url, true, url.searchParams.get('id') ? 'top' : 'list');
        }
    });

    /* Keyboard: line-rows are focusable (tabindex/role in markup);
       Enter/Space opens the row like a tap. */
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        var row = event.target && event.target.closest ? event.target.closest('tr[data-href]') : null;
        if (!row || event.target !== row) {
            return;
        }
        var url = savedUrl(row.getAttribute('data-href') || '');
        if (url) {
            event.preventDefault();
            load(url, true, url.searchParams.get('id') ? 'top' : 'list');
        }
    });

    /* Full-page birth detail: print asset <script> tags report a
       load failure through this flag (onerror in markup). */
    if (window.__svPrintErr) {
        showError('প্রিন্টের প্রয়োজনীয় ফাইল লোড করা যায়নি। ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।', function () {
            printAssets().catch(function () {
                showError('প্রিন্টের প্রয়োজনীয় ফাইল এখনো লোড করা যায়নি। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।', null);
            });
        });
    }

    window.addEventListener('popstate', function () {
        var url = savedUrl(location.href);
        if (url) {
            load(url, false, false);
        }
    });
})();
</script>
<script>
(function () {
    /* Detail ID-card copy button (event-delegated: the detail view
       can arrive through the AJAX swap above). Copies the exact
       multi-line summary held in data-copy-text. */
    document.addEventListener('click', function (event) {
        var btn = event.target && event.target.closest ? event.target.closest('.bd-copy-btn[data-copy-text]') : null;
        if (!btn) {
            return;
        }
        var data = btn.getAttribute('data-copy-text') || '';
        var txt = btn.querySelector('.bd-copy-txt');
        function done() {
            btn.classList.add('is-copied');
            if (txt) {
                txt.textContent = 'কপি হয়েছে';
            }
            setTimeout(function () {
                btn.classList.remove('is-copied');
                if (txt) {
                    txt.textContent = 'কপি করুন';
                }
            }, 2200);
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = data;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok=false; try { ok=document.execCommand('copy'); } catch (e) {} if(ok){done();}else if(txt){txt.textContent='কপি করা যায়নি';setTimeout(function(){txt.textContent='কপি করুন';},2600);}
            document.body.removeChild(ta);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(data).then(done, fallback);
        } else {
            fallback();
        }
    });
})();
</script>
<script>
(function () {
  var sidebar = document.getElementById('btSidebar');
  var scrim = document.getElementById('btScrim');
  var menuBtn = document.getElementById('btMenuBtn');
  function setDrawer(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (menuBtn) menuBtn.addEventListener('click', function () {
    setDrawer(!sidebar.classList.contains('is-open'));
  });
  if (scrim) scrim.addEventListener('click', function () { setDrawer(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setDrawer(false);
  });

  function setRail(on) {
    document.documentElement.classList.toggle('bt-rail', on);
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
    var rb = document.getElementById('btRailBtn');
    if (rb) rb.setAttribute('aria-pressed', on ? 'true' : 'false');
    var cb = document.getElementById('btCollapse');
    if (cb) cb.innerHTML = '<span class="mi" aria-hidden="true">' + (on ? 'chevron_right' : 'chevron_left') + '</span>';
  }
  var railBtn = document.getElementById('btRailBtn');
  if (railBtn) railBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  var collapseBtn = document.getElementById('btCollapse');
  if (collapseBtn) collapseBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  if (document.documentElement.classList.contains('bt-rail')) setRail(true);

  /* Sidebar menu filter (same behaviour as the panel layouts). */
  var search = document.getElementById('btNavSearch');
  if (search) {
    var links = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-link'));
    var labels = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-side-label'));
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      links.forEach(function (a) {
        a.style.display = q === '' || a.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
      labels.forEach(function (p) { p.style.display = q === '' ? '' : 'none'; });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/^(input|textarea|select)$/i.test((e.target && e.target.tagName) || '')) {
        e.preventDefault();
        search.focus();
      }
    });
  }
})();
</script>
<script src="assets/bdris-shell.js?v=2"></script>
</body>
</html>
HTML);
}

$svIsAdmin = is_admin();
$viewAll = $svIsAdmin && (string)($_GET['view'] ?? '') === 'all';
$userFilter = $viewAll && isset($_GET['user']) && $_GET['user'] !== '' ? (int)$_GET['user'] : null;
$items = sv_apps_index($viewAll);
$mode = (string)($_GET['range'] ?? '7');
if (!in_array($mode, ['today', '7', '30', 'date'], true)) {
    $mode = '7';
}
$fromInput = trim((string)($_GET['from'] ?? ''));
$toInput = trim((string)($_GET['to'] ?? ''));
$searchQ = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
$pageReq = max(1, (int)($_GET['page'] ?? 1));
$rangeError = false;
$today = new DateTimeImmutable('today');
if ($mode === 'today') {
    $start = $today;
    $end = $today;
} elseif ($mode === '7') {
    $start = $today->modify('-6 days');
    $end = $today;
} elseif ($mode === '30') {
    $start = $today->modify('-29 days');
    $end = $today;
} else {
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $fromInput);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d', $toInput);
    if (!$start) {
        $start = $today->modify('-6 days');
    }
    if (!$end) {
        $end = $today;
    }
    if ($start > $end) {
        // Direct-URL fallback only: the page script blocks from>to
        // inline before anything reaches the server.
        $rangeError = true;
        [$start, $end] = [$end, $start];
    }
}
$fromInput = $start->format('Y-m-d');
$toInput = $end->format('Y-m-d');
$startTs = $start->getTimestamp();
$endTs = $end->setTime(23, 59, 59)->getTimestamp();
$report = array_values(array_filter($items, function ($it) use ($startTs, $endTs) {
    return (int)$it['time'] >= $startTs && (int)$it['time'] <= $endTs;
}));
$period = $start->format('d/m/Y') . ' – ' . $end->format('d/m/Y');
// Admin all-mode: per-user summary for the selected period (who filed
// how many, split by kind), then the optional single-user filter. The
// summary is computed BEFORE the filter so it always shows everyone.
$ownerSummary = [];
if ($viewAll) {
    foreach ($report as $it) {
        $uid = (int)($it['user_id'] ?? 0);
        if (!isset($ownerSummary[$uid])) {
            $ownerSummary[$uid] = ['user_id' => $uid, 'name' => '', 'total' => 0, 'birth' => 0, 'death' => 0, 'correction' => 0];
        }
        $ownerSummary[$uid]['total']++;
        $k = (string)($it['kind'] ?? 'birth');
        if ($k === 'death') {
            $ownerSummary[$uid]['death']++;
        } elseif ($k === 'correction') {
            $ownerSummary[$uid]['correction']++;
        } else {
            $ownerSummary[$uid]['birth']++;
        }
        if ($ownerSummary[$uid]['name'] === '' && (string)($it['user_name'] ?? '') !== '') {
            $ownerSummary[$uid]['name'] = (string)$it['user_name'];
        }
    }
    uasort($ownerSummary, static fn($a, $b) => $b['total'] <=> $a['total']);
    if ($userFilter !== null) {
        $report = array_values(array_filter($report, static fn($it) => (int)($it['user_id'] ?? 0) === $userFilter));
    }
}
$birthCount = 0;
$deathCount = 0;
$correctionCount = 0;
foreach ($report as $it) {
    $k = (string)($it['kind'] ?? 'birth');
    if ($k === 'death') {
        $deathCount++;
    } elseif ($k === 'correction') {
        $correctionCount++;
    } else {
        $birthCount++;
    }
}
$reportAll = $report;
$typeFilter = (string)($_GET['type'] ?? 'all');
if (!in_array($typeFilter, ['all', 'birth', 'death', 'correction'], true)) {
    $typeFilter = 'all';
}
$typeLabels = ['all' => 'সব ধরন', 'birth' => 'জন্ম নিবন্ধন', 'death' => 'মৃত্যু নিবন্ধন', 'correction' => 'সংশোধন আবেদন'];
$typeFilterLabel = $typeLabels[$typeFilter];
if ($typeFilter !== 'all') {
    $report = array_values(array_filter($report, function ($it) use ($typeFilter) {
        $kind = (string)($it['kind'] ?? 'birth');
        if (!in_array($kind, ['birth', 'death', 'correction'], true)) {
            $kind = 'birth';
        }
        return $kind === $typeFilter;
    }));
}
// Search (preview saved-search row): application no / name / mobile,
// within the current period + type + user scope. Bengali digits in
// the query match English digits in the record and vice versa.
if ($searchQ !== '') {
    $svNorm = static function (string $v): string {
        return mb_strtolower(sv_en_num($v));
    };
    $needle = $svNorm($searchQ);
    $needleCompact = preg_replace('/[^a-z0-9\x{0980}-\x{09FF}]/u', '', $needle);
    $report = array_values(array_filter($report, static function ($it) use ($svNorm, $needle, $needleCompact) {
        foreach (['application', 'name_bn', 'name_en', 'phone', 'key'] as $field) {
            $hay = $svNorm((string)($it[$field] ?? ''));
            if ($hay !== '' && mb_strpos($hay, $needle) !== false) {
                return true;
            }
            if (in_array($field, ['application', 'phone', 'key'], true) && $needleCompact !== '' && $needleCompact !== null) {
                $hayCompact = preg_replace('/[^a-z0-9\x{0980}-\x{09FF}]/u', '', $hay);
                if ($hayCompact !== '' && $hayCompact !== null && mb_strpos($hayCompact, $needleCompact) !== false) {
                    return true;
                }
            }
        }
        return false;
    }));
}
$perPage = 20;
$totalFiltered = count($report);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$page = min($pageReq, $totalPages);
$pageRows = array_slice($report, ($page - 1) * $perPage, $perPage);
$qSuffix = $searchQ !== '' ? '&q=' . rawurlencode($searchQ) : '';
$typeUrl = function (string $type) use ($mode, $fromInput, $toInput, $viewAll, $userFilter, $qSuffix): string {
    $url = 'saved.php?range=' . rawurlencode($mode) . '&type=' . rawurlencode($type);
    if ($viewAll) {
        $url .= '&view=all';
        if ($userFilter !== null) {
            $url .= '&user=' . $userFilter;
        }
    }
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url . $qSuffix;
};
$detailUrl = function (string $key) use ($mode, $typeFilter, $fromInput, $toInput, $viewAll, $userFilter, $qSuffix, $page): string {
    $url = 'saved.php?id=' . rawurlencode($key) . '&range=' . rawurlencode($mode) . '&type=' . rawurlencode($typeFilter);
    if ($viewAll) {
        // admin_view=1 is what sv_app_load() requires for an admin to
        // open another user's application.
        $url .= '&view=all&admin_view=1';
        if ($userFilter !== null) {
            $url .= '&user=' . $userFilter;
        }
    }
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url . $qSuffix . ($page > 1 ? '&page=' . $page : '');
};
$ownerUrl = function (int $uid) use ($mode, $typeFilter, $fromInput, $toInput, $qSuffix): string {
    $url = 'saved.php?view=all&user=' . $uid . '&range=' . rawurlencode($mode) . '&type=' . rawurlencode($typeFilter);
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url . $qSuffix;
};
$pagerUrl = function (int $pg) use ($mode, $typeFilter, $fromInput, $toInput, $viewAll, $userFilter, $qSuffix): string {
    $url = 'saved.php?range=' . rawurlencode($mode) . '&type=' . rawurlencode($typeFilter);
    if ($viewAll) {
        $url .= '&view=all';
        if ($userFilter !== null) {
            $url .= '&user=' . $userFilter;
        }
    }
    if ($mode === 'date') {
        $url .= '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput);
    }
    return $url . $qSuffix . ($pg > 1 ? '&page=' . $pg : '');
};
$clearUrl = 'saved.php?range=' . rawurlencode($mode) . '&type=all' . ($viewAll ? '&view=all' : '')
    . ($mode === 'date' ? '&from=' . rawurlencode($fromInput) . '&to=' . rawurlencode($toInput) : '');
$viewSuffix = ($viewAll ? '&amp;view=all' . ($userFilter !== null ? '&amp;user=' . $userFilter : '') : '')
    . ($searchQ !== '' ? '&amp;q=' . sv_h(rawurlencode($searchQ)) : '');
$typeCounts = ['all' => count($reportAll), 'birth' => $birthCount, 'death' => $deathCount, 'correction' => $correctionCount];
$typeShortLabels = ['all' => 'সব', 'birth' => 'জন্ম', 'death' => 'মৃত্যু', 'correction' => 'সংশোধন'];
$typeQuickLinks = '';
foreach ($typeShortLabels as $typeKey => $typeShortLabel) {
    $active = $typeFilter === $typeKey;
    $typeQuickLinks .= '<a class="sv-seg-link' . ($active ? ' on' : '') . '"' . ($active ? ' aria-current="true"' : '') . ' href="' . sv_h($typeUrl($typeKey)) . '"><span class="mi chk" aria-hidden="true">check</span>' . $typeShortLabel . '</a>';
}

$viewId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
if ($viewId !== '') {
    $app = sv_app_load($viewId);
    $viewTitle = $app ? 'সংরক্ষিত আবেদন · ' . (string)($app['application'] ?? '') : 'সংরক্ষিত আবেদন';
    if (!$app) {
        ob_start();
        ?>
        <div id="svMain"><div class="panel-card"><div class="sv-empty-state">
        <span class="sv-es-ic"><span class="mi" aria-hidden="true">search_off</span></span>
        <span class="sv-es-title">সংরক্ষিত আবেদনটি পাওয়া যায়নি</span>
        <span class="sv-es-sub">আবেদনটি মুছে ফেলা হয়ে থাকতে পারে, অথবা লিংকটি ভুল। রিপোর্টে ফিরে গিয়ে তালিকা থেকে আবার খুলুন।</span>
        <span class="sv-es-actions"><a class="bd-btn bd-btn-main" href="<?php echo sv_h($pagerUrl($page)); ?>"><span class="mi" aria-hidden="true">arrow_back</span>রিপোর্টে ফিরে যান</a><a class="bd-btn bd-btn-ghost" href="form.php"><span class="mi" aria-hidden="true">add</span>নতুন আবেদন</a></span>
        </div></div><div id="svTypeLinks" hidden><?php echo $typeQuickLinks; ?></div></div>
        <?php
        $detailMain = ob_get_clean();
        if ($svAjax) {
            sv_ajax_out($viewTitle, $detailMain, $typeQuickLinks, false, 'detail');
        }
        sv_page_open($viewTitle, 'detail', $typeQuickLinks);
        echo $detailMain;
        sv_page_close();
        exit;
    }
    $val = function (string $k, string $fallback = '—') use ($app): string {
        $v = trim((string)($app[$k] ?? ''));
        return $v !== '' ? $v : $fallback;
    };
    $kindRaw = (string)($app['kind'] ?? 'birth');
    $kind = in_array($kindRaw, ['death', 'correction'], true) ? $kindRaw : 'birth';
    $kindLabel = $kind === 'death' ? 'মৃত্যু নিবন্ধন' : ($kind === 'correction' ? 'সংশোধন আবেদন' : 'জন্ম নিবন্ধন');
    $attachments = is_array($app['attachments'] ?? null) ? $app['attachments'] : [];
    // Review-grid cell (preview .review-cell): small grey label with
    // an icon + bold value; empty values are skipped, as before.
    $cell = function (string $icon, string $label, string $value, bool $full = false): void {
        if (trim($value) === '' || $value === '—') {
            return;
        }
        echo '<div class="bd-cell' . ($full ? ' full' : '') . '"><span class="bd-cell-label"><span class="mi" aria-hidden="true">' . sv_h($icon) . '</span>' . sv_h($label) . '</span><span class="bd-cell-value">' . sv_h($value) . '</span></div>';
    };
    // Sections buffer their cells first: a section whose cells are
    // all empty is not rendered at all (no hollow card left behind).
    $secHead = '';
    $secOpen = function (string $icon, string $title) use (&$secHead): void {
        $secHead = '<section class="sv-sec"><h3><span class="mi" aria-hidden="true">' . sv_h($icon) . '</span>' . sv_h($title) . '</h3><div class="bd-review-grid">';
        ob_start();
    };
    $secClose = function () use (&$secHead): void {
        $cells = (string)ob_get_clean();
        if (strpos($cells, 'bd-cell') !== false) {
            echo $secHead . $cells . '</div></section>';
        }
        $secHead = '';
    };
    // Attachments list (preview .attach-list): one row per file,
    // type name — file name. Shared by all three record types.
    $attachCells = function () use ($app, $val, $cell, $attachments): void {
        if ($attachments) {
            echo '<div class="bd-cell full"><div class="sv-attach-list">';
            foreach ($attachments as $a) {
                $text = trim((string)($a['type_name'] ?? ''));
                $file = trim((string)($a['name'] ?? ''));
                $label = $text !== '' ? mb_substr($text, 0, 120) . ($file !== '' ? ' — ' . $file : '') : $file;
                if ($label === '') {
                    continue;
                }
                echo '<div class="sv-attach-item"><span class="sv-aic"><span class="mi" aria-hidden="true">image</span></span><span class="sv-anm">' . sv_h($label) . '</span></div>';
            }
            echo '</div></div>';
        } elseif (trim((string)($app['attachments_note'] ?? '')) !== '') {
            $cell('attach_file', 'সংযুক্তি', $val('attachments_note'), true);
        } else {
            echo '<div class="bd-cell full"><span class="bd-cell-label"><span class="mi" aria-hidden="true">attach_file</span>সংযুক্তি</span><span class="bd-cell-value">—</span></div>';
        }
    };
    // ID-card summary + copy text (the approved multi-line format;
    // the first line is the bare record-type name).
    $copyKind = $kind === 'death' ? 'মৃত্যু নিবন্ধন' : ($kind === 'correction' ? 'সংশোধন' : 'জন্ম নিবন্ধন');
    $copyText = $copyKind . "\n\n" . $val('application', '') . "\n\n" . $val('name_bn') . ' | ' . $val('father_bn') . ' | ' . $val('mother_bn');
    $genderRaw = trim((string)($app['gender'] ?? ''));
    $genderIcon = in_array($genderRaw, ['পুরুষ', 'MALE'], true) ? 'face' : (in_array($genderRaw, ['মহিলা', 'FEMALE'], true) ? 'face_3' : 'face_2');
    $genderCell = function () use ($val, $genderIcon): void {
        $g = $val('gender', '');
        if ($g === '') {
            return;
        }
        echo '<div class="bd-cell"><span class="bd-cell-label"><span class="mi" aria-hidden="true">wc</span>লিঙ্গ</span><span class="bd-cell-value"><span class="bd-gender-val"><span class="bd-gic"><span class="mi" aria-hidden="true">' . sv_h($genderIcon) . '</span></span>' . sv_h($g) . '</span></span></div>';
    };
    $printData = null;
    if ($kind === 'birth') {
        $addrBnRaw = $val('address_bn', '');
        $addrEnRaw = $val('address_en', '');
        $addrBnParts = sv_addr_chain($addrBnRaw);
        $addrEnParts = sv_addr_chain($addrEnRaw);
        if (count($addrBnParts) > 1) {
            array_pop($addrBnParts);
        }
        if (count($addrEnParts) > 1) {
            array_pop($addrEnParts);
        }
        $addrBn = implode(', ', $addrBnParts);
        $addrEn = implode(', ', $addrEnParts);
        $office = $val('office', '');
        $officeParts = sv_addr_chain($office);
        if (count($officeParts) > 1) {
            array_pop($officeParts);
        }
        $officePrint = implode(', ', $officeParts);
        $bnChain = sv_addr_chain($office !== '' ? $office : $addrBnRaw);
        $enChain = sv_addr_chain($addrEnRaw);
        $bnTail = count($bnChain) >= 3 ? array_slice($bnChain, -3) : ['', '', ''];
        $enTail = count($enChain) >= 3 ? array_slice($enChain, -3) : ['', '', ''];
        $genderPrintRaw = trim((string)($app['gender'] ?? ''));
        $genderPrint = in_array($genderPrintRaw, ['পুরুষ', 'MALE'], true) ? 'Male' : (in_array($genderPrintRaw, ['মহিলা', 'FEMALE'], true) ? 'Female' : 'Other');
        $submitted = trim((string)($app['submitted_at'] ?? ''));
        $printDate = preg_match('~^\d{1,2}/\d{1,2}/\d{4}~', $submitted, $dm) ? $dm[0] : $submitted;
        $applicantName = $val('applicant_name', '');
        if ($applicantName === '') {
            $applicantName = $val('father_bn', '');
        }
        $printData = [
            'applicationNumber' => $val('application', ''),
            'applicationNumber2' => $val('application', ''),
            'nameBangla' => $val('name_bn', ''),
            'nameEnglish' => $val('name_en', ''),
            'dateOfBirth' => $val('dob', ''),
            'gender' => $genderPrint,
            'birthOrder' => $val('th_child', ''),
            'fatherNameBangla' => $val('father_bn', ''),
            'fatherNameEnglish' => $val('father_en', ''),
            'motherNameBangla' => $val('mother_bn', ''),
            'motherNameEnglish' => $val('mother_en', ''),
            'birthPlaceAddressBN' => $addrBn,
            'birthPlaceAddressEN' => $addrEn,
            'permanentAddressBN' => $addrBn,
            'permanentAddressEN' => $addrEn,
            'presentAddressBN' => $addrBn,
            'presentAddressEN' => $addrEn,
            'applicatonDate' => $printDate,
            'applicatonDate2' => $printDate,
            'applicatonDate3' => $printDate,
            'applicatonDate4' => $printDate,
            'applicatonDate5' => $printDate,
            'applicatonDate6' => $printDate,
            'applicantName' => $applicantName,
            'applicantNameFirstPage' => $applicantName,
            'officeAddress' => $officePrint,
            'officeAddress2' => $officePrint,
            'applicantRelation' => sv_print_relation($val('relation', '')),
            'presentAddressWardOrArea' => $enTail[0],
            'presentAddressWardOrAreaBN' => $bnTail[0],
            'permanentAddressWardOrArea' => $enTail[0],
            'permanentAddressWardOrAreaBN' => $bnTail[0],
            'birthAddressWardOrArea' => $enTail[0],
            'birthAddressWardOrAreaBN' => $bnTail[0],
            'presentAddressDistrict' => $enTail[2],
            'presentAddressDistrictBN' => $bnTail[2],
            'permanentAddressDistrict' => $enTail[2],
            'permanentAddressDistrictBN' => $bnTail[2],
            'birthAddressDistrict' => $enTail[2],
            'birthAddressDistrictBN' => $bnTail[2],
        ];
        $printJson = json_encode($printData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } else {
        $printJson = '';
    }
    $adminView = is_admin() && (string)($_GET['admin_view'] ?? '') === '1';
    $copyUrl = 'copy.php?id=' . rawurlencode($viewId) . ($adminView ? '&admin_view=1' : '');
    $newUrl = $kind === 'death' ? 'death.php' : ($kind === 'correction' ? 'correction.php' : 'form.php');
    ob_start();
    ?>
    <div id="svMain"><div class="sv-detail">
    <div class="bd-result">
    <div class="bd-id-card">
    <span class="bd-id-label">আবেদন আইডি</span>
    <div class="bd-id-row">
    <strong class="bd-id-value"><?php echo sv_h($val('application')); ?></strong>
    <button type="button" class="bd-copy-btn" data-copy-text="<?php echo sv_h($copyText); ?>"><span class="mi" aria-hidden="true">content_copy</span><span class="bd-copy-txt">কপি করুন</span></button>
    </div>
    <div class="bd-id-summary">
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>নাম</span><strong><?php echo sv_h($val('name_bn')); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">calendar_month</span>জন্ম তারিখ</span><strong><?php echo sv_h(sv_en_num($val('dob'))); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>পিতার নাম</span><strong><?php echo sv_h($val('father_bn')); ?></strong></div>
    <div class="bd-sum-cell"><span class="bd-sum-label"><span class="mi" aria-hidden="true">person</span>মাতার নাম</span><strong><?php echo sv_h($val('mother_bn')); ?></strong></div>
    </div>
    </div>
    </div>
    <div class="sv-detail-actions">
    <a class="bd-btn bd-btn-main" href="<?php echo sv_h($copyUrl); ?>" target="_blank" rel="noopener"><span class="mi" aria-hidden="true">description</span>আবেদন কপি প্রিন্ট</a>
    <?php if ($kind === 'birth') { ?><button type="button" class="bd-btn bd-btn-ghost" id="bdrisPrintNowBtn"><span class="mi" aria-hidden="true">print</span>প্রিন্ট</button><button type="button" class="bd-btn bd-btn-ghost" id="bdrisPrintBtn"><span class="mi" aria-hidden="true">picture_as_pdf</span>PDF ডাউনলোড</button><?php } else { ?><button type="button" class="bd-btn bd-btn-ghost" onclick="window.print()"><span class="mi" aria-hidden="true">print</span>প্রিন্ট / PDF</button><?php } ?>
    <a class="bd-btn bd-btn-ghost" href="<?php echo sv_h($newUrl); ?>"><span class="mi" aria-hidden="true">add</span>নতুন আবেদন</a>
    <a class="bd-btn bd-btn-ghost" href="<?php echo sv_h($pagerUrl($page)); ?>"><span class="mi" aria-hidden="true">arrow_back</span>রিপোর্টে ফিরে যান</a>
    <?php if ($adminView) { ?><a class="bd-btn bd-btn-ghost" href="https://repdoc.xyz/admin/tool-manager.php?tool=bdris-tools&user=<?php echo (int)($app['user_id'] ?? 0); ?>"><span class="mi" aria-hidden="true">admin_panel_settings</span>Admin তালিকায় ফিরুন</a><?php } ?>
    </div>
    <?php if ($kind === 'death') { ?>
    <?php $secOpen('info', 'আবেদনের তথ্য'); ?>
    <?php $cell('apartment', 'কার্যালয়', $val('office')); $cell('tag', 'লাইভ আবেদন নম্বর', $val('live_application_no')); $cell('event', 'জমা দেওয়ার শেষ তারিখ', $val('deadline')); $cell('bookmark', 'স্থানীয় রেফারেন্স', $val('application')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('person', 'মৃত ব্যক্তির তথ্য'); ?>
    <?php $cell('person', 'নাম (বাংলায়)', $val('name_bn')); $cell('language', 'নাম (ইংরেজিতে)', $val('name_en')); $cell('badge', 'জন্ম নিবন্ধন নম্বর', $val('brn')); $cell('calendar_month', 'জন্ম তারিখ', sv_en_num($val('dob'))); $genderCell(); ?>
    <?php $secClose(); ?>
    <?php $secOpen('family_restroom', 'পিতা-মাতার তথ্য'); ?>
    <?php $cell('person', 'পিতার নাম (বাংলায়)', $val('father_bn')); $cell('language', 'পিতার নাম (ইংরেজিতে)', $val('father_en')); $cell('person', 'মাতার নাম (বাংলায়)', $val('mother_bn')); $cell('language', 'মাতার নাম (ইংরেজিতে)', $val('mother_en')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('church', 'মৃত্যুর তথ্য'); ?>
    <?php $cell('calendar_month', 'মৃত্যুর তারিখ', $val('dod')); $cell('medical_services', 'মৃত্যুর কারণ', $val('cause')); $cell('place', 'মৃত্যুস্থান', $val('death_place')); $cell('home', 'মৃত্যুর সময় বসবাসের ঠিকানা', $val('residence')); $cell('badge', 'স্বামী/স্ত্রীর জন্ম নিবন্ধন নম্বর', $val('spouse_brn')); $cell('person', 'স্বামী/স্ত্রীর নাম (বাংলায়)', $val('spouse_name_bn')); $cell('language', 'স্বামী/স্ত্রীর নাম (ইংরেজিতে)', $val('spouse_name_en')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('badge', 'আবেদনকারী'); ?>
    <?php $cell('person', 'নাম', $val('applicant_name')); $cell('family_restroom', 'সম্পর্ক', $val('relation')); $cell('badge', 'জন্ম নিবন্ধন নম্বর', $val('applicant_brn')); $cell('calendar_month', 'জন্ম তারিখ', sv_en_num($val('applicant_dob'))); $cell('credit_card', 'জাতীয় পরিচয়পত্র নম্বর', $val('applicant_nid')); $cell('home', 'ঠিকানা', $val('applicant_address'), true); ?>
    <?php $secClose(); ?>
    <?php $secOpen('smartphone', 'যোগাযোগ'); ?>
    <?php $cell('smartphone', 'মোবাইল নম্বর', $val('phone'), true); ?>
    <?php $secClose(); ?>
    <?php $secOpen('upload_file', 'সংযুক্তি'); ?>
    <?php $attachCells(); ?>
    <?php $secClose(); ?>
    <?php } elseif ($kind === 'correction') { ?>
    <?php $secOpen('info', 'আবেদনের তথ্য'); ?>
    <?php $cell('apartment', 'কার্যালয়', $val('office')); $cell('tag', 'লাইভ আবেদন নম্বর', $val('live_application_no')); $cell('event', 'জমা দেওয়ার শেষ তারিখ', $val('deadline')); $cell('bookmark', 'স্থানীয় রেফারেন্স', $val('application')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('person', 'ব্যক্তির তথ্য'); ?>
    <?php $cell('person', 'নাম (বাংলায়)', $val('name_bn')); $cell('language', 'নাম (ইংরেজিতে)', $val('name_en')); $cell('badge', 'জন্ম নিবন্ধন নম্বর', $val('brn')); $cell('calendar_month', 'জন্ম তারিখ', sv_en_num($val('dob'))); $genderCell(); ?>
    <?php $secClose(); ?>
    <?php $secOpen('family_restroom', 'পিতা-মাতার তথ্য'); ?>
    <?php $cell('person', 'পিতার নাম (বাংলায়)', $val('father_bn')); $cell('language', 'পিতার নাম (ইংরেজিতে)', $val('father_en')); $cell('person', 'মাতার নাম (বাংলায়)', $val('mother_bn')); $cell('language', 'মাতার নাম (ইংরেজিতে)', $val('mother_en')); ?>
    <?php $secClose(); ?>
    <?php $corrections = is_array($app['corrections'] ?? null) ? $app['corrections'] : []; ?>
    <?php $hasCorrSection = (bool)$corrections;
    foreach (['correction_type', 'corrected_name_bn', 'corrected_name_en', 'corrected_dob', 'corrected_father_bn', 'corrected_mother_bn', 'corrected_gender', 'address_correction', 'perm_present_correction', 'correction_details'] as $corrKey) {
        if ($val($corrKey, '') !== '') {
            $hasCorrSection = true;
            break;
        }
    } ?>
    <?php if ($hasCorrSection) { ?>
    <section class="sv-sec"><h3><span class="mi" aria-hidden="true">edit_note</span>সংশোধনের অনুরোধ</h3>
    <?php if ($corrections) { ?>
    <div class="sv-corr-wrap"><table class="sv-corr-table">
    <thead><tr><th>সংশোধনের ধরন</th><th>বর্তমান তথ্য</th><th>সংশোধিত তথ্য</th><th>কারণ</th></tr></thead>
    <tbody>
    <?php
    $corrLabels = [
        'personNameBn' => 'নাম (বাংলা)', 'personNameEn' => 'নাম (English)', 'personBirthDate' => 'জন্ম তারিখ',
        'gender' => 'লিঙ্গ', 'fatherNameBn' => 'পিতার নাম (বাংলা)', 'fatherNameEn' => 'পিতার নাম (English)',
        'motherNameBn' => 'মাতার নাম (বাংলা)', 'motherNameEn' => 'মাতার নাম (English)', 'thChild' => 'পিতা-মাতার কততম সন্তান',
        'personNationality' => 'জাতীয়তা', 'personNid' => 'জাতীয় পরিচয়পত্র নম্বর', 'passportNumber' => 'পাসপোর্ট নম্বর',
        'fatherNationality' => 'পিতার জাতীয়তা', 'motherNationality' => 'মাতার জাতীয়তা',
    ];
    foreach ($corrections as $c) {
        $cid = (string)($c['id'] ?? '');
        $label = (string)($c['label'] ?? '');
        if ($label === '') $label = $corrLabels[$cid] ?? $cid;
        $current = (string)($c['current'] ?? '');
        $reason = (string)($c['reason'] ?? '');
        echo '<tr><th>' . sv_h($label) . '</th><td class="cur" data-l="বর্তমান তথ্য">' . ($current !== '' ? sv_h($current) : '—') . '</td><td data-l="সংশোধিত তথ্য">' . sv_h((string)($c['val'] ?? '')) . '</td><td data-l="কারণ">' . sv_h($reason !== '' ? $reason : 'ভুল লিপিবদ্ধ হয়েছিলো') . '</td></tr>';
    } ?>
    </tbody></table></div>
    <?php } ?>
    <div class="bd-review-grid">
    <?php
    if (!$corrections) {
        $cell('edit_note', 'সংশোধনের ধরন', $val('correction_type'));
        $cell('person', 'সংশোধিত নাম (বাংলায়)', $val('corrected_name_bn'));
        $cell('language', 'সংশোধিত নাম (ইংরেজিতে)', $val('corrected_name_en'));
        $cell('calendar_month', 'সংশোধিত জন্ম তারিখ', sv_en_num($val('corrected_dob')));
        $cell('person', 'সংশোধিত পিতার নাম', $val('corrected_father_bn'));
        $cell('person', 'সংশোধিত মাতার নাম', $val('corrected_mother_bn'));
        $cell('wc', 'সংশোধিত লিঙ্গ', $val('corrected_gender'));
    }
    if ($val('address_correction', '') !== '') {
        $cell('home', 'জন্মস্থান সংশোধন', 'হ্যাঁ');
        $cell('location_on', 'সংশোধিত জন্মস্থানের ওয়ার্ড', $val('corrected_birth_place_ward'));
        $cell('home', 'সংশোধিত জন্মস্থানের গ্রাম/এলাকা', $val('corrected_birth_place_village'));
    }
    if ($val('perm_present_correction', '') !== '') {
        $cell('home', 'স্থায়ী ও বর্তমান ঠিকানা সংশোধন', 'হ্যাঁ (একই)');
        $cell('location_on', 'সংশোধিত স্থায়ী/বর্তমান ওয়ার্ড', $val('corrected_perm_ward'));
        $cell('home', 'সংশোধিত স্থায়ী/বর্তমান গ্রাম/এলাকা', $val('corrected_perm_village'));
    }
    $cell('notes', 'অতিরিক্ত বিবরণ', $val('correction_details'), true);
    ?>
    </div>
    </section>
    <?php } ?>
    <?php $secOpen('badge', 'আবেদনকারী'); ?>
    <?php $cell('person', 'নাম', $val('applicant_name')); $cell('family_restroom', 'সম্পর্ক', $val('relation')); $cell('badge', 'জন্ম নিবন্ধন নম্বর', $val('applicant_brn')); $cell('calendar_month', 'জন্ম তারিখ', sv_en_num($val('applicant_dob'))); $cell('credit_card', 'জাতীয় পরিচয়পত্র নম্বর', $val('applicant_nid')); $cell('home', 'ঠিকানা', $val('applicant_address'), true); ?>
    <?php $secClose(); ?>
    <?php $secOpen('smartphone', 'যোগাযোগ'); ?>
    <?php $cell('smartphone', 'মোবাইল নম্বর', $val('phone'), true); ?>
    <?php $secClose(); ?>
    <?php $secOpen('upload_file', 'সংযুক্তি'); ?>
    <?php $attachCells(); ?>
    <?php $secClose(); ?>
    <?php } else { ?>
    <?php $secOpen('info', 'আবেদনের তথ্য'); ?>
    <?php $cell('apartment', 'কার্যালয়', $val('office')); $cell('event', 'জমা দেওয়ার শেষ তারিখ', $val('deadline')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('person', 'ব্যক্তির তথ্য'); ?>
    <?php $cell('person', 'নাম (বাংলায়)', $val('name_bn')); $cell('language', 'নাম (ইংরেজিতে)', $val('name_en')); $cell('calendar_month', 'জন্ম তারিখ', sv_en_num($val('dob'))); $genderCell(); $cell('format_list_numbered', 'পিতা-মাতার কততম সন্তান', $val('th_child')); $cell('credit_card', 'জাতীয় পরিচয়পত্র নম্বর', $val('nid')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('family_restroom', 'পিতা-মাতার তথ্য'); ?>
    <?php $cell('person', 'পিতার নাম (বাংলায়)', $val('father_bn')); $cell('language', 'পিতার নাম (ইংরেজিতে)', $val('father_en')); $cell('badge', 'পিতার জন্ম নিবন্ধন নম্বর', $val('father_ubrn')); $cell('calendar_month', 'পিতার জন্ম তারিখ', sv_en_num($val('father_dob'))); $cell('person', 'মাতার নাম (বাংলায়)', $val('mother_bn')); $cell('language', 'মাতার নাম (ইংরেজিতে)', $val('mother_en')); $cell('badge', 'মাতার জন্ম নিবন্ধন নম্বর', $val('mother_ubrn')); $cell('calendar_month', 'মাতার জন্ম তারিখ', sv_en_num($val('mother_dob'))); ?>
    <?php $secClose(); ?>
    <?php $secOpen('home', 'জন্মস্থান'); ?>
    <?php $cell('home', 'ঠিকানা (বাংলায়)', $val('address_bn')); $cell('language', 'ঠিকানা (ইংরেজিতে)', $val('address_en')); $cell('local_post_office', 'পোস্ট কোড', $val('postcode')); $cell('apartment', 'নিবন্ধন অফিস (ইউনিয়ন/পৌরসভা)', $val('office_union_bn', '')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('badge', 'আবেদনকারী'); ?>
    <?php $cell('person', 'নাম', $val('applicant_name')); $cell('family_restroom', 'সম্পর্ক', $val('relation')); ?>
    <?php $secClose(); ?>
    <?php $secOpen('smartphone', 'যোগাযোগ'); ?>
    <?php $cell('smartphone', 'মোবাইল নম্বর', $val('phone'), true); ?>
    <?php $secClose(); ?>
    <?php $secOpen('upload_file', 'সংযুক্তি'); ?>
    <?php $attachCells(); ?>
    <?php $secClose(); ?>
    <?php } ?>
    </div>
    <?php bt_house_ad('saved-detail'); ?>
    <div id="svTypeLinks" hidden><?php echo $typeQuickLinks; ?></div>
    <?php if ($kind === 'birth') { ?>
    <script type="application/json" id="bdrisPrintData"><?php echo $printJson; ?></script>
    <?php } ?>
    </div>
    <?php
    $detailMain = ob_get_clean();
    if ($svAjax) {
        sv_ajax_out($viewTitle, $detailMain, $typeQuickLinks, $kind === 'birth', 'detail');
    }
    sv_page_open($viewTitle, 'detail', $typeQuickLinks);
    echo $detailMain;
    if ($kind === 'birth') {
        echo '<script src="assets/bdris-print/pdf-lib.min.js?v=2" onerror="window.__svPrintErr=1"></script><script src="assets/bdris-print/pdf.min.js?v=2" onerror="window.__svPrintErr=1"></script><script src="assets/bdris-print/print.js?v=2" onerror="window.__svPrintErr=1"></script>';
    }
    sv_page_close();
    exit;
}

$reportTitle = 'সংরক্ষিত আবেদন';
ob_start();
?>
<div id="svMain">
<?php if ($svIsAdmin) { ?>
<div class="sv-seg sv-seg-big" role="group" aria-label="আবেদনের তালিকা নির্বাচন করুন">
<a class="sv-seg-link<?php echo !$viewAll ? ' on' : ''; ?>"<?php echo !$viewAll ? ' aria-current="true"' : ''; ?> href="saved.php?range=<?php echo sv_h($mode); ?>&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $mode === 'date' ? '&amp;from=' . sv_h($fromInput) . '&amp;to=' . sv_h($toInput) : ''; ?><?php echo $searchQ !== '' ? '&amp;q=' . sv_h(rawurlencode($searchQ)) : ''; ?>"><span class="mi chk" aria-hidden="true">check</span>আমার আবেদন</a>
<a class="sv-seg-link<?php echo $viewAll ? ' on' : ''; ?>"<?php echo $viewAll ? ' aria-current="true"' : ''; ?> href="saved.php?view=all&amp;range=<?php echo sv_h($mode); ?>&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $mode === 'date' ? '&amp;from=' . sv_h($fromInput) . '&amp;to=' . sv_h($toInput) : ''; ?><?php echo $searchQ !== '' ? '&amp;q=' . sv_h(rawurlencode($searchQ)) : ''; ?>"><span class="mi chk" aria-hidden="true">check</span>সকল আবেদন (অ্যাডমিন)</a>
</div>
<?php } ?>
<div class="sv-period-row">
<div class="sv-seg" role="group" aria-label="সময়কাল নির্বাচন করুন">
<a class="sv-seg-link<?php echo $mode === 'today' ? ' on' : ''; ?>" data-range="today"<?php echo $mode === 'today' ? ' aria-current="true"' : ''; ?> href="saved.php?range=today&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $viewSuffix; ?>"><span class="mi chk" aria-hidden="true">check</span>আজ</a>
<a class="sv-seg-link<?php echo $mode === '7' ? ' on' : ''; ?>" data-range="7"<?php echo $mode === '7' ? ' aria-current="true"' : ''; ?> href="saved.php?range=7&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $viewSuffix; ?>"><span class="mi chk" aria-hidden="true">check</span>শেষ ৭ দিন</a>
<a class="sv-seg-link<?php echo $mode === '30' ? ' on' : ''; ?>" data-range="30"<?php echo $mode === '30' ? ' aria-current="true"' : ''; ?> href="saved.php?range=30&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $viewSuffix; ?>"><span class="mi chk" aria-hidden="true">check</span>শেষ ৩০ দিন</a>
<a class="sv-seg-link<?php echo $mode === 'date' ? ' on' : ''; ?>" data-range="date"<?php echo $mode === 'date' ? ' aria-current="true"' : ''; ?> href="saved.php?range=date&amp;type=<?php echo sv_h($typeFilter); ?>&amp;from=<?php echo sv_h($fromInput); ?>&amp;to=<?php echo sv_h($toInput); ?><?php echo $viewSuffix; ?>"><span class="mi chk" aria-hidden="true">check</span>তারিখ অনুযায়ী<?php echo $mode === 'date' ? ' (' . sv_num($start->format('d/m/Y')) . ' – ' . sv_num($end->format('d/m/Y')) . ')' : ''; ?></a>
</div>
<form method="get" class="dates sv-dates" id="svDates"<?php echo $mode === 'date' ? '' : ' hidden'; ?>>
<input type="hidden" name="range" value="date">
<input type="hidden" name="type" value="<?php echo sv_h($typeFilter); ?>">
<?php if ($searchQ !== '') { ?><input type="hidden" name="q" value="<?php echo sv_h($searchQ); ?>"><?php } ?>
<?php if ($viewAll) { ?><input type="hidden" name="view" value="all"><?php if ($userFilter !== null) { ?><input type="hidden" name="user" value="<?php echo $userFilter; ?>"><?php } } ?>
<label class="sv-date-field" for="svFrom"><span>শুরুর তারিখ</span><input type="date" id="svFrom" name="from" value="<?php echo sv_h($fromInput); ?>" required></label>
<label class="sv-date-field" for="svTo"><span>শেষ তারিখ</span><input type="date" id="svTo" name="to" value="<?php echo sv_h($toInput); ?>" required></label>
<button type="submit" class="bd-btn bd-btn-main sv-report-btn"><span class="mi" aria-hidden="true">assessment</span>রিপোর্ট তৈরি করুন</button>
</form>
</div>
<div class="sv-inline-err" id="svRangeErr" role="alert"<?php echo $rangeError ? '' : ' hidden'; ?>><span class="mi" aria-hidden="true">error</span><span>শুরুর তারিখ শেষ তারিখের পরে হতে পারবে না — তারিখ দুটি ঠিক করে আবার চেষ্টা করুন।</span></div>
<div class="sv-stats">
<div class="sv-stat"><div class="sv-ic blue"><span class="mi" aria-hidden="true">folder_open</span></div><div style="min-width:0"><div class="sv-sl">মোট আবেদন</div><div class="sv-sv"><?php echo sv_num(count($reportAll)); ?></div></div></div>
<div class="sv-stat"><div class="sv-ic green"><span class="mi" aria-hidden="true">child_care</span></div><div style="min-width:0"><div class="sv-sl">জন্ম নিবন্ধন</div><div class="sv-sv"><?php echo sv_num($birthCount); ?></div></div></div>
<div class="sv-stat"><div class="sv-ic amber"><span class="mi" aria-hidden="true">church</span></div><div style="min-width:0"><div class="sv-sl">মৃত্যু নিবন্ধন</div><div class="sv-sv"><?php echo sv_num($deathCount); ?></div></div></div>
<div class="sv-stat"><div class="sv-ic violet"><span class="mi" aria-hidden="true">edit_note</span></div><div style="min-width:0"><div class="sv-sl">সংশোধন আবেদন</div><div class="sv-sv"><?php echo sv_num($correctionCount); ?></div></div></div>
<div class="sv-stat"><div class="sv-ic cyan"><span class="mi" aria-hidden="true">storage</span></div><div style="min-width:0"><div class="sv-sl">সর্বমোট সংরক্ষিত</div><div class="sv-sv"><?php echo sv_num(count($items)); ?></div></div></div>
</div>
<?php bt_house_ad('saved-list-stats'); ?>
<?php if ($viewAll && $ownerSummary) { ?>
<div class="sec-head" style="margin-top:6px"><h2>ইউজার অনুযায়ী সারাংশ</h2></div>
<div class="panel-card sv-summary-card">
<div class="table-wrap" id="svAdminWrap">
<table>
<thead><tr><th>ইউজার</th><th>মোট</th><th>জন্ম</th><th>মৃত্যু</th><th>সংশোধন</th><th></th></tr></thead>
<tbody>
<?php foreach ($ownerSummary as $ow) { $owName = $ow['name'] !== '' ? $ow['name'] : ('User #' . $ow['user_id']); $owActive = $userFilter !== null && $userFilter === $ow['user_id']; ?>
<tr tabindex="0" role="link" aria-label="<?php echo sv_h($owName); ?>-এর আবেদন দেখুন" data-href="<?php echo sv_h($ownerUrl($ow['user_id'])); ?>"<?php echo $owActive ? ' class="sv-row-active"' : ''; ?>>
<td class="name"><?php echo sv_h($owName); ?></td>
<td data-l="মোট"><strong><?php echo sv_num($ow['total']); ?></strong></td>
<td data-l="জন্ম"><?php echo sv_num($ow['birth']); ?></td>
<td data-l="মৃত্যু"><?php echo sv_num($ow['death']); ?></td>
<td data-l="সংশোধন"><?php echo sv_num($ow['correction']); ?></td>
<td><a class="sv-link" href="<?php echo sv_h($ownerUrl($ow['user_id'])); ?>">আবেদন দেখুন <span class="mi" aria-hidden="true">arrow_forward</span></a></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
</div>
<?php } ?>
<?php if ($viewAll && $userFilter !== null) { $filterName = isset($ownerSummary[$userFilter]) && $ownerSummary[$userFilter]['name'] !== '' ? $ownerSummary[$userFilter]['name'] : ('User #' . $userFilter); ?>
<div class="sv-userbar"><span class="mi" aria-hidden="true">person</span><span>নির্বাচিত ইউজার: <?php echo sv_h($filterName); ?></span><div class="sp"></div><a class="sv-link" href="saved.php?view=all&amp;range=<?php echo sv_h($mode); ?>&amp;type=<?php echo sv_h($typeFilter); ?><?php echo $mode === 'date' ? '&amp;from=' . sv_h($fromInput) . '&amp;to=' . sv_h($toInput) : ''; ?><?php echo $searchQ !== '' ? '&amp;q=' . sv_h(rawurlencode($searchQ)) : ''; ?>">সবাইকে দেখুন</a></div>
<?php } ?>
<div class="sv-filters">
<div class="sv-seg" id="svTypeLinks" role="group" aria-label="আবেদনের ধরন নির্বাচন করুন"><?php echo $typeQuickLinks; ?></div>
<div class="sp"></div>
<button type="button" class="bd-btn bd-btn-ghost sv-print-btn" onclick="window.print()"><span class="mi" aria-hidden="true">print</span>প্রিন্ট / PDF</button>
</div>
<form method="get" class="sv-search-form" action="saved.php" role="search">
<input type="hidden" name="range" value="<?php echo sv_h($mode); ?>">
<input type="hidden" name="type" value="<?php echo sv_h($typeFilter); ?>">
<?php if ($mode === 'date') { ?><input type="hidden" name="from" value="<?php echo sv_h($fromInput); ?>"><input type="hidden" name="to" value="<?php echo sv_h($toInput); ?>"><?php } ?>
<?php if ($viewAll) { ?><input type="hidden" name="view" value="all"><?php if ($userFilter !== null) { ?><input type="hidden" name="user" value="<?php echo $userFilter; ?>"><?php } } ?>
<label class="sv-search<?php echo $searchQ !== '' ? ' has-q' : ''; ?>" id="svSearchWrap"><span class="mi" aria-hidden="true">search</span><input type="search" id="svQ" name="q" value="<?php echo sv_h($searchQ); ?>" enterkeyhint="search" autocomplete="off" placeholder="আবেদন নম্বর, নাম বা মোবাইল দিয়ে খুঁজুন" aria-label="আবেদন নম্বর, নাম বা মোবাইল দিয়ে খুঁজুন"><span class="sv-search-spin" aria-hidden="true"></span><a class="sv-search-clear" id="svQClear" href="<?php echo sv_h(str_replace($qSuffix, '', $pagerUrl(1))); ?>" aria-label="খোঁজা পরিষ্কার করুন" title="খোঁজা পরিষ্কার করুন"><span class="mi" aria-hidden="true">close</span></a></label>
</form>
<p class="sv-search-scope"><span class="mi" aria-hidden="true">info</span>খোঁজা হবে বর্তমান সময়কাল<?php echo $typeFilter !== 'all' ? ' ও “' . sv_h($typeFilterLabel) . '” ধরনের' : ''; ?> আবেদনের মধ্যে<?php echo $searchQ !== '' ? ' — এখন খোঁজা হচ্ছে: “' . sv_h($searchQ) . '”' : ''; ?>।</p>
<div class="panel-card" id="svListCard">
<?php if (!$pageRows) { ?>
<div class="sv-empty-state">
<span class="sv-es-ic"><span class="mi" aria-hidden="true">search_off</span></span>
<span class="sv-es-title">কোনো আবেদন পাওয়া যায়নি</span>
<span class="sv-es-sub">বর্তমান ফিল্টার ও খোঁজায় কোনো আবেদন মিলছে না। ফিল্টার পরিষ্কার করে আবার দেখুন, অথবা নতুন আবেদন করুন।</span>
<span class="sv-es-actions"><a class="bd-btn bd-btn-ghost" href="<?php echo sv_h($clearUrl); ?>"><span class="mi" aria-hidden="true">filter_alt_off</span>ফিল্টার পরিষ্কার করুন</a><a class="bd-btn bd-btn-main" href="form.php"><span class="mi" aria-hidden="true">add</span>নতুন আবেদন</a></span>
</div>
<?php } else { ?>
<div class="table-wrap" id="svSavedTableWrap">
<table>
<thead><tr><th>আবেদন নম্বর</th><th>জমার সময়</th><th>নাম (বাংলা)</th><th>জন্ম / মৃত্যু</th><th>মোবাইল</th><th>কার্যালয়</th><?php if ($viewAll) { ?><th>ইউজার</th><?php } ?><th></th></tr></thead>
<tbody>
<?php foreach ($pageRows as $it) { $key = (string)($it['key'] ?? ''); if ($key === '') { continue; } $kindRaw = (string)($it['kind'] ?? 'birth'); $kind = in_array($kindRaw, ['death', 'correction'], true) ? $kindRaw : 'birth'; $badge = $kind === 'death' ? 'মৃত্যু' : ($kind === 'correction' ? 'সংশোধন' : 'জন্ম'); $dateVal = $kind === 'death' ? ($it['dod'] ?? '—') : ($it['dob'] ?? '—'); ?>
<tr tabindex="0" role="link" aria-label="<?php echo sv_h(trim((string)($it['name_bn'] ?? '')) !== '' ? (string)$it['name_bn'] : (string)($it['application'] ?? '')); ?> — বিস্তারিত দেখুন" data-type="<?php echo $kind === 'correction' ? 'corr' : $kind; ?>" data-href="<?php echo sv_h($detailUrl($key)); ?>">
<td data-l="আবেদন নম্বর"><span class="sv-app-no"><?php echo sv_h((string)($it['application'] ?? '—')); ?></span><br><span class="badge <?php echo $kind; ?>"><?php echo $badge; ?></span></td>
<td data-l="জমার সময়"><?php echo sv_h(sv_time_bn((string)($it['submitted_at'] ?? '')) ?: '—'); ?></td>
<td class="name"><span class="nm"><?php echo sv_h((string)($it['name_bn'] ?? '')); ?></span><?php $en = trim((string)($it['name_en'] ?? '')); echo $en !== '' ? '<br><small class="muted">' . sv_h($en) . '</small>' : ''; ?></td>
<td data-l="জন্ম / মৃত্যু"><?php echo sv_h((string)$dateVal); ?></td>
<td data-l="মোবাইল"><?php echo sv_h((string)($it['phone'] ?? '—')); ?></td>
<td data-l="কার্যালয়"><?php echo sv_h((string)($it['office'] ?? '—')); ?><?php $unionBn = trim((string)($it['office_union_bn'] ?? '')); echo $unionBn !== '' ? '<br><small class="muted">' . sv_h($unionBn) . '</small>' : ''; ?></td>
<?php if ($viewAll) { ?><td class="admin-col" data-l="ইউজার"><?php $owCell = trim((string)($it['user_name'] ?? '')); echo sv_h($owCell !== '' ? $owCell : ('User #' . (int)($it['user_id'] ?? 0))); ?></td><?php } ?>
<td><a class="row-link" href="<?php echo sv_h($detailUrl($key)); ?>">বিস্তারিত</a></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
<?php } ?>
</div>
<?php if ($totalFiltered > 0) { ?>
<nav class="sv-pager" aria-label="সংরক্ষিত আবেদনের পেজ">
<span class="sv-pager-info">মোট <?php echo sv_num($totalFiltered); ?>টি · প্রতি পেজে <?php echo sv_num($perPage); ?>টি</span>
<?php if ($page > 1) { ?><a class="sv-pg" href="<?php echo sv_h($pagerUrl($page - 1)); ?>" aria-label="আগের পেজ"><span class="mi" aria-hidden="true">chevron_left</span>আগের</a><?php } else { ?><span class="sv-pg is-disabled" aria-disabled="true"><span class="mi" aria-hidden="true">chevron_left</span>আগের</span><?php } ?>
<?php
$pgWindow = [];
for ($i = 1; $i <= $totalPages; $i++) {
    if ($i === 1 || $i === $totalPages || abs($i - $page) <= 1) {
        $pgWindow[] = $i;
    }
}
$pgPrev = 0;
foreach ($pgWindow as $i) {
    if ($pgPrev && $i - $pgPrev > 1) {
        echo '<span class="sv-pg-gap" aria-hidden="true">…</span>';
    }
    if ($i === $page) {
        echo '<span class="sv-pg on" aria-current="page">' . sv_num($i) . '</span>';
    } else {
        echo '<a class="sv-pg" href="' . sv_h($pagerUrl($i)) . '" aria-label="পেজ ' . sv_num($i) . '">' . sv_num($i) . '</a>';
    }
    $pgPrev = $i;
}
?>
<?php if ($page < $totalPages) { ?><a class="sv-pg" href="<?php echo sv_h($pagerUrl($page + 1)); ?>" aria-label="পরের পেজ">পরের<span class="mi" aria-hidden="true">chevron_right</span></a><?php } else { ?><span class="sv-pg is-disabled" aria-disabled="true">পরের<span class="mi" aria-hidden="true">chevron_right</span></span><?php } ?>
</nav>
<?php } ?>
<?php bt_house_ad('saved-list-bottom'); ?>
</div>
<?php
$reportMain = ob_get_clean();
if ($svAjax) {
    sv_ajax_out($reportTitle, $reportMain, $typeQuickLinks, false, 'report', $totalFiltered);
}
sv_page_open($reportTitle, 'report', $typeQuickLinks);
echo $reportMain;
sv_page_close();
