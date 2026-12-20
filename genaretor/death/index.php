<?php
// Central auth + wallet (replaces the old per-tool auth/config.php).
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/bdris_drafts.php';
require_login();

// BDRIS Tools house ads (own tool promos, no ad network) — the same
// component the BDRIS Tools pages render.
require_once dirname(__DIR__, 2) . '/tools/bdris-tools/house-ad.php';

// index.php — Death Certificate Generator (মৃত্যু নিবন্ধন প্রতিলিপি).
// Presentation: the BDRIS Tools theme (genaretor/assets/gen-shell.css)
// + js/form.js; the certificate itself is rendered by output.php.
function gen_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── Shell context (same pattern as the BDRIS Tools pages) ──
$gMe        = current_user();
$gIsAdmin   = is_admin();
$gName      = $gMe
    ? (trim((string)($gMe['fullname'] ?? '')) !== '' ? (string)$gMe['fullname'] : (string)($gMe['email'] ?? ''))
    : '';
$gPhoto     = $gMe ? repdoc_profile_photo_url((int)($gMe['id'] ?? 0)) : '';
$gAvatar    = 'https://repdoc.xyz' . ($gPhoto !== '' ? $gPhoto : repdoc_url($gIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
$gPanelHome = $gIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$gProfile   = $gIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$gRoleTag   = $gIsAdmin ? 'Admin' : 'UDC Panel';
$gLogout    = repdoc_url('public/logout.php');
$gSite      = repdoc_url('');
$gLogo      = repdoc_url('tools/bdris-tools/assets/repdoc/logo.png');
$gTools     = repdoc_url('tools/bdris-tools/');

// Footer last-updated date (owner rule): latest mtime of this page,
// the shared shell CSS and this tool's form.js, in Bangla (Dhaka).
$gUpdatedTs = max(
    (int)@filemtime(__FILE__),
    (int)@filemtime(dirname(__DIR__) . '/assets/gen-shell.css'),
    (int)@filemtime(__DIR__ . '/js/form.js')
);
if ($gUpdatedTs <= 0) {
    $gUpdatedTs = time();
}
$gUpdatedDt = (new DateTimeImmutable('@' . $gUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$gBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$gUpdated = strtr(
    $gUpdatedDt->format('j') . ' ' . $gBnMonths[(int)$gUpdatedDt->format('n') - 1] . ' ' . $gUpdatedDt->format('Y'),
    ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
);


// Admin-only preview record. Open /genaretor/death/?demo=1 to load it.
$repdocDemoMode = $gIsAdmin && (($_GET['demo'] ?? '') === '1');
$repdocDemoRecord = [
    'drn'            => '19621019510120806',
    'reg_date'       => '2025-06-24',
    'issue_date'     => '2025-06-24',
    'dob'            => '1962-08-06',
    'dod'            => '2025-06-04',
    'sex'            => 'Male',
    'name_bn'        => 'মোঃ মকবুল আকন্দ',
    'name_en'        => 'MD MAKBUL AKONDO',
    'mother_name_bn' => 'মৃত জায়দা',
    'mother_name_en' => 'Late Jayeda',
    'mother_nat_bn'  => 'বাংলাদেশী',
    'mother_nat_en'  => 'Bangladeshi',
    'father_name_bn' => 'মৃত আমির আকন্দ',
    'father_name_en' => 'Late Amir Akondo',
    'father_nat_bn'  => 'বাংলাদেশী',
    'father_nat_en'  => 'Bangladeshi',
    'pod_bn'         => 'বালুয়া, সোনাতলা, বগুড়া',
    'pod_en'         => 'Balua, Sonatola, Bogura',
    'cause_bn'       => 'স্বাভাবিক অবস্থায় মৃত্যুবরন',
    'cause_en'       => 'Natural Death',
    'reg_office'     => 'Balua Union Parishad',
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>মৃত্যু নিবন্ধন প্রতিলিপি — Repdoc</title>
    <meta name="robots" content="noindex">
    <meta name="description" content="নিবন্ধন তথ্য দিয়ে প্রিন্ট-রেডি মৃত্যু নিবন্ধন সনদ তৈরি করুন — যাচাই করে অটো-ফিল সহ।">
    <meta name="theme-color" content="#0A2540">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('genaretor/assets/gen-shell.css?v=10')) ?>">
    <script>/* Rail state before paint, so the sidebar never flashes wide. */
    try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body class="bt-form">
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $gIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo gen_h($gRoleTag); ?> panel">
  <?php if ($gIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc <?php echo gen_h($gRoleTag); ?> — প্যানেল হোম">
      <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="30">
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
  </div>
  <?php } else { ?>
  <a class="bt-brand-udc" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php } ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="<?php echo gen_h($gTools . 'index.php'); ?>"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'form.php'); ?>"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'death.php'); ?>"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'correction.php'); ?>"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'saved.php'); ?>"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link($gTools); ?>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'merge.php'); ?>"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'find/index.php'); ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($gIsAdmin) { ?><a class="bt-link" href="<?php echo gen_h($gTools . 'find-v2/index.php'); ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/birth/')); ?>"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/birth-v2/')); ?>"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link is-active" href="<?php echo gen_h(repdoc_url('genaretor/death/')); ?>" aria-current="page"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('tools/nid/')); ?>"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo gen_h($gProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
      <img class="bt-avatar" src="<?php echo gen_h($gAvatar); ?>" alt="" aria-hidden="true">
      <span class="bt-who"><strong><?php echo gen_h($gName); ?></strong><span><?php echo gen_h($gRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo gen_h($gSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo gen_h($gLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc <?php echo gen_h($gRoleTag); ?> — প্যানেল হোম">
      <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="28">
    </a>
    <p class="bt-topbar-title"><?php if (!$gIsAdmin) { ?>UDC<span class="bt-crumb-sep">/</span><?php } ?><span class="bt-crumb-cur">মৃত্যু নিবন্ধন প্রতিলিপি</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="<?php echo gen_h($gTools . 'find/index.php'); ?>" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo gen_h($gProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo gen_h($gAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo gen_h($gName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo gen_h($gLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require dirname(__DIR__, 2) . '/tools/bdris-tools/marquee.php'; ?></div>

    <!-- Verify (permanent entry point) -->
    <section class="card gen-col verify-card" aria-label="তথ্য যাচাই"<?= $repdocDemoMode ? ' hidden' : '' ?>>
        <div class="card-head">
            <span class="card-ic"><span class="mi" aria-hidden="true">verified_user</span></span>
            <h2>তথ্য যাচাই</h2>
            <span class="card-sub">Death Record Search</span>
        </div>
        <div class="card-body">
            <div class="grid2">
                <div class="field">
                    <label for="fetchUbrn">মৃত্যু নিবন্ধন নম্বর (UDRN) *</label>
                    <input type="text" id="fetchUbrn" inputmode="numeric" pattern="[0-9]{17}" maxlength="17" placeholder="১৭ অংকের নিবন্ধন নম্বর লিখুন">
                </div>
                <div class="field">
                    <label for="fetchDod">মৃত্যুর তারিখ *</label>
                    <input type="date" id="fetchDod">
                </div>
            </div>
            <div class="field" style="margin-top:12px">
                <label for="fetchCaptchaInput">ক্যাপচার উত্তর *</label>
                <div class="gen-captcha-row">
                    <img id="fetchCaptchaImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="ক্যাপচা ছবি">
                    <button class="btn btn-ghost" type="button" onclick="refreshCaptcha(false, true)" aria-label="নতুন ক্যাপচা নিন" title="নতুন ক্যাপচা নিন">
                        <span class="mi" aria-hidden="true">refresh</span>
                    </button>
                    <input type="text" id="fetchCaptchaInput" inputmode="numeric" pattern="[0-9]*" maxlength="10" placeholder="ছবির সংখ্যাগুলো লিখুন" autocomplete="off">
                </div>
                <input type="hidden" id="fetchCaptchaToken">
            </div>
            <div class="gen-status" id="fetchStatus" role="status" aria-live="polite"></div>
            <div class="actions">
                <button class="btn btn-main gen-verify-btn" type="button" onclick="doDirectFetch()">
                    <span class="mi" aria-hidden="true">search</span>
                    যাচাই করুন
                </button>
            </div>
        </div>
    </section>

    <!-- Certificate form (hidden until verify-and-fill succeeds) -->
    <div id="formCard" hidden>
        <form action="output.php" method="post" id="deathForm" novalidate>
            <?= csrf_field() ?>
            <!-- মৃত্যুর তারিখ কথায় (dodt): মৃত্যুর তারিখ থেকে নিজে তৈরি
                 হয় (updateDodText), তাই লেআউটে আলাদা ঘর নেই — কার্যালয়
                 কার্ডের disabled ঘরটি মৃত্যুর তারিখের প্রতিচ্ছবি। -->
            <input type="hidden" id="dodt" name="dodt">
            <div hidden aria-hidden="true"><div id="formProgress"></div></div>

            <!-- নিবন্ধন কার্যালয় -->
            <section class="card gen-col">
                <div class="card-head">
                    <span class="card-ic"><span class="mi" aria-hidden="true">apartment</span></span>
                    <h2>নিবন্ধন কার্যালয় / Registration Office</h2>
                    <span class="save-indicator" id="saveIndicator"><span class="mi" aria-hidden="true">radio_button_unchecked</span> স্বয়ংক্রিয় সংরক্ষণ প্রস্তুত</span>
                </div>
                <div class="card-body">
                    <div class="grid2">
                        <div class="field">
                            <label for="nibkar">নিবন্ধন কার্যালয়ের নাম *</label>
                            <input type="text" id="nibkar" name="nibkar" required placeholder="নিবন্ধন কার্যালয়ের নাম লিখুন" value="Balua Union Parishad">
                        </div>
                        <div class="field">
                            <label for="thanaandzilla">থানা ও জেলা *</label>
                            <input type="text" id="thanaandzilla" name="thanaandzilla" required placeholder="থানা ও জেলা লিখুন" value="Sonatola, Bogura">
                        </div>
                        <div class="field">
                            <label for="death_registration_number">নিবন্ধন নম্বর *</label>
                            <input type="text" id="death_registration_number" name="death_registration_number" required placeholder="১৭ সংখ্যার নিবন্ধন নম্বর লিখুন" maxlength="17">
                        </div>
                        <div class="field">
                            <label for="dodDisplay">মৃত্যুর তারিখ</label>
                            <input type="text" id="dodDisplay" disabled placeholder="উপরের তারিখ থেকে স্বয়ংক্রিয়ভাবে পূরণ হবে">
                        </div>
                        <div class="field">
                            <label for="reg_date">নিবন্ধনের তারিখ *</label>
                            <input type="date" id="reg_date" name="reg_date" required>
                        </div>
                        <div class="field">
                            <label for="issue_date">সনদের ইস্যু তারিখ *</label>
                            <input type="date" id="issue_date" name="issue_date" required>
                        </div>
                        <div class="field">
                            <label for="reg_code">নিবন্ধন কোড</label>
                            <input type="text" id="reg_code" name="reg_code" placeholder="যেমন: ZTDEI" value="ZTDEI">
                        </div>
                    </div>
                </div>
            </section>

            <!-- মৃত ব্যক্তির তথ্য -->
            <section class="card gen-col">
                <div class="card-head">
                    <span class="card-ic"><span class="mi" aria-hidden="true">person</span></span>
                    <h2>মৃত ব্যক্তির তথ্য / Deceased Information</h2>
                </div>
                <div class="card-body">
                    <div class="field row">
                        <label>নাম *</label>
                        <div class="pair-row">
                            <input type="text" id="name_bn" name="name_bn" required placeholder="বাংলায় নাম লিখুন" aria-label="নাম (বাংলায়)">
                            <input type="text" id="name_en" name="name_en" required placeholder="ইংরেজিতে পূর্ণ নাম লিখুন" aria-label="নাম (ইংরেজিতে)">
                        </div>
                    </div>
                    <div class="grid2">
                        <div class="field">
                            <label id="genderLabel">লিঙ্গ *</label>
                            <div class="gen-gender" role="radiogroup" aria-labelledby="genderLabel">
                                <button type="button" role="radio" aria-checked="false" data-value="Male">পুরুষ</button>
                                <button type="button" role="radio" aria-checked="false" data-value="Female">মহিলা</button>
                                <button type="button" role="radio" aria-checked="false" data-value="Third Gender">তৃতীয় লিঙ্গ</button>
                            </div>
                            <select id="gender" name="gender" class="bd-sr-select" required aria-label="লিঙ্গ">
                                <option value="">-- নির্বাচন করুন --</option>
                                <option value="Male">পুরুষ</option>
                                <option value="Female">মহিলা</option>
                                <option value="Third Gender">তৃতীয় লিঙ্গ</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="dob">জন্ম তারিখ *</label>
                            <input type="date" id="dob" name="dob" required>
                        </div>
                    </div>
                    <div class="field row">
                        <label>মাতার নাম *</label>
                        <div class="pair-row">
                            <input type="text" id="mother_name_bn" name="mother_name_bn" required placeholder="মাতার নাম বাংলায়" aria-label="মাতার নাম (বাংলায়)">
                            <input type="text" id="mother_name_en" name="mother_name_en" required placeholder="ইংরেজিতে মাতার নাম লিখুন" aria-label="মাতার নাম (ইংরেজিতে)">
                        </div>
                    </div>
                    <div class="field row">
                        <label>মাতার জাতীয়তা</label>
                        <div class="pair-row">
                            <input type="text" id="mother_nat_bn" name="mother_nat_bn" value="বাংলাদেশী" aria-label="মাতার জাতীয়তা (বাংলায়)">
                            <input type="text" id="mother_nat_en" name="mother_nat_en" value="Bangladeshi" aria-label="মাতার জাতীয়তা (ইংরেজিতে)">
                        </div>
                    </div>
                    <div class="field row">
                        <label>পিতার নাম *</label>
                        <div class="pair-row">
                            <input type="text" id="father_name_bn" name="father_name_bn" required placeholder="পিতার নাম বাংলায়" aria-label="পিতার নাম (বাংলায়)">
                            <input type="text" id="father_name_en" name="father_name_en" required placeholder="ইংরেজিতে পিতার নাম লিখুন" aria-label="পিতার নাম (ইংরেজিতে)">
                        </div>
                    </div>
                    <div class="field row">
                        <label>পিতার জাতীয়তা</label>
                        <div class="pair-row">
                            <input type="text" id="father_nat_bn" name="father_nat_bn" value="বাংলাদেশী" aria-label="পিতার জাতীয়তা (বাংলায়)">
                            <input type="text" id="father_nat_en" name="father_nat_en" value="Bangladeshi" aria-label="পিতার জাতীয়তা (ইংরেজিতে)">
                        </div>
                    </div>
                </div>
            </section>

            <!-- মৃত্যুর বিবরণ -->
            <section class="card gen-col">
                <div class="card-head">
                    <span class="card-ic"><span class="mi" aria-hidden="true">medical_information</span></span>
                    <h2>মৃত্যুর বিবরণ / Death Details</h2>
                </div>
                <div class="card-body">
                    <div class="grid2">
                        <div class="field">
                            <label for="dod">মৃত্যুর তারিখ *</label>
                            <input type="date" id="dod" name="dod" required onchange="updateDodText()">
                        </div>
                    </div>
                    <div class="field row">
                        <label>মৃত্যুর স্থান *</label>
                        <div class="pair-row">
                            <input type="text" id="pod_bn" name="pod_bn" required placeholder="মৃত্যুর স্থান বাংলায়" aria-label="মৃত্যুর স্থান (বাংলায়)">
                            <input type="text" id="pod_en" name="pod_en" required placeholder="ইংরেজিতে মৃত্যুর স্থান লিখুন" aria-label="মৃত্যুর স্থান (ইংরেজিতে)">
                        </div>
                    </div>
                    <div class="field row">
                        <label>মৃত্যুর কারণ *</label>
                        <div class="pair-row">
                            <input type="text" id="cause_bn" name="cause_bn" required placeholder="মৃত্যুর কারণ বাংলায়" aria-label="মৃত্যুর কারণ (বাংলায়)">
                            <input type="text" id="cause_en" name="cause_en" required placeholder="ইংরেজিতে মৃত্যুর কারণ লিখুন" aria-label="মৃত্যুর কারণ (ইংরেজিতে)">
                        </div>
                    </div>

                    <div class="gen-checks">
                        <label class="gen-check">
                            <input type="checkbox" id="is_duplicate" name="is_duplicate">
                            প্রতিলিপি
                        </label>
                        <label class="gen-check">
                            <input type="checkbox" id="is_corrected" name="is_corrected">
                            সংশোধিত
                        </label>
                    </div>

                    <div class="actions end">
                        <button type="button" id="resetBtn" class="btn btn-ghost" disabled>
                            <span class="mi" aria-hidden="true">restart_alt</span>
                            রিসেট করুন
                        </button>
                        <button type="submit" id="submitBtn" class="btn btn-main" disabled>
                            <span class="mi" aria-hidden="true">workspace_premium</span>
                            সনদ তৈরি করুন
                        </button>
                    </div>
                </div>
            </section>
        </form>
    </div><!-- /formCard -->

    <div class="gen-col">
        <?php bt_house_ad(); ?>
    </div>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>মৃত্যু নিবন্ধন প্রতিলিপি</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="<?php echo gen_h($gSite); ?>">হোম</a><a href="<?php echo gen_h($gTools . 'index.php'); ?>">BDRIS টুলস</a><a href="<?php echo gen_h($gTools . 'saved.php'); ?>">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo gen_h($gUpdated); ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="<?php echo gen_h($gTools . 'index.php'); ?>"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="<?php echo gen_h($gTools . 'form.php'); ?>"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="<?php echo gen_h($gTools . 'correction.php'); ?>"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="<?php echo gen_h($gTools . 'death.php'); ?>"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="<?php echo gen_h($gTools . 'saved.php'); ?>"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<!-- Loading overlay -->
<div class="loading-overlay" id="loadingOverlay" role="status" aria-live="polite">
    <div class="loading-spinner" aria-hidden="true"></div>
    <div class="loading-text">সনদ তৈরি হচ্ছে…</div>
</div>

<!-- In-page error popup (same pattern as the BDRIS forms): failures
     float over the form — the page never navigates away and no
     entered data is lost. Driven from js/form.js. -->
<div class="err-pop-overlay" id="genErrPop" hidden>
    <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="genErrPopMsg">
        <span class="err-pop-icon" aria-hidden="true"><span class="mi">lock</span></span>
        <p class="err-pop-msg" id="genErrPopMsg"></p>
        <button type="button" class="btn btn-main err-pop-btn" id="genErrPopBtn">ঠিক আছে</button>
    </div>
</div>

<script>
/* Shell behaviour — same IIFE the BDRIS Tools pages run. */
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

/* Generator UI wiring: gender pills drive the real <select>, and the
   disabled মৃত্যুর তারিখ box in the office card mirrors the form's
   dod field (the words version, dodt, stays hidden — js/form.js
   builds it from dod). */
document.addEventListener('DOMContentLoaded', function () {
  var sel = document.getElementById('gender');
  var pills = Array.prototype.slice.call(document.querySelectorAll('.gen-gender [data-value]'));
  function syncPills() {
    pills.forEach(function (b) {
      var on = sel && b.getAttribute('data-value') === sel.value;
      b.classList.toggle('is-on', !!on);
      b.setAttribute('aria-checked', on ? 'true' : 'false');
    });
  }
  pills.forEach(function (b) {
    b.addEventListener('click', function () {
      if (!sel || sel.disabled) return;
      sel.value = b.getAttribute('data-value');
      sel.dispatchEvent(new Event('change'));
      syncPills();
    });
  });
  if (sel) {
    sel.addEventListener('change', syncPills);
    sel.addEventListener('input', syncPills);
  }
  syncPills();

  var dod = document.getElementById('dod');
  var disp = document.getElementById('dodDisplay');
  function syncDod() {
    if (!dod || !disp) return;
    disp.value = dod.value ? dod.value.split('-').reverse().join('/') : '';
  }
  if (dod) {
    dod.addEventListener('change', syncDod);
    dod.addEventListener('input', syncDod);
  }
  var form = document.getElementById('deathForm');
  if (form) {
    form.addEventListener('reset', function () {
      setTimeout(function () { syncPills(); syncDod(); }, 0);
    });
  }
  syncDod();
});
</script>

<?php if ($repdocDemoMode): ?>
<script>
    window.REPDOC_DEATH_DEMO = <?= json_encode($repdocDemoRecord, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php endif; ?>
<script src="js/form.js?v=12" defer></script>
</body>
</html>
