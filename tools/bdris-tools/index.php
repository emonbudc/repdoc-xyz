<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/guard.php';

function ix_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ix_bn($v): string
{
    return strtr((string)$v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function ix_apps(): array
{
    $rows = bt_apps_list(true);
    foreach ($rows as &$row) {
        $row['key'] = (string)($row['key'] ?? '');
    }
    unset($row);
    return $rows;
}

$apps = ix_apps();
// Per-user scoping: counts and recent list cover only the signed-in
// user's own applications.
$ixMyId = bt_my_user_id();
$apps = array_values(array_filter($apps, function ($row) use ($ixMyId) {
    return (int)($row['user_id'] ?? 0) === $ixMyId;
}));
$total = count($apps);
$birthCount = 0;
$deathCount = 0;
$correctionCount = 0;
foreach ($apps as $appRow) {
    $kind = (string)($appRow['kind'] ?? 'birth');
    if ($kind === 'death') {
        $deathCount++;
    } elseif ($kind === 'correction') {
        $correctionCount++;
    } else {
        $birthCount++;
    }
}
$recent = array_slice($apps, 0, 5);
$kindLabel = function (string $kind): string {
    return $kind === 'death' ? 'মৃত্যু' : ($kind === 'correction' ? 'সংশোধন' : 'জন্ম');
};
$kindClass = function (string $kind): string {
    return $kind === 'death' ? 'death' : ($kind === 'correction' ? 'correction' : 'birth');
};
$appLink = function (array $row): string {
    $key = (string)($row['key'] ?? $row['application'] ?? '');
    return $key !== '' ? 'saved.php?id=' . rawurlencode($key) : 'saved.php';
};
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0A2540">
<title>Repdoc — জন্ম, মৃত্যু ও সংশোধন আবেদন</title>
<link rel="icon" href="assets/repdoc/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/repdoc/favicon.png">
<link rel="apple-touch-icon" href="assets/repdoc/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/bdris-redesign.css?v=1">
</head>
<body>
<?php require __DIR__ . '/marquee.php'; ?>
<header class="site-head"><div class="wrap head-inner"><a class="brand" href="index.php" aria-label="Repdoc"><img src="assets/repdoc/logo.png" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>সনদপত্রের সহজ সমাধান</small></span></a><nav class="main-nav" aria-label="প্রধান মেনু"><a class="active" href="index.php" aria-current="page"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>হোম</a><a href="saved.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg>সংরক্ষিত আবেদন</a><a href="find/index.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg>জন্ম সার্চ</a><a href="death.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>মৃত্যু নিবন্ধন</a><a href="correction.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>সংশোধন আবেদন</a></nav><a class="login-pill" href="form.php"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>নতুন আবেদন</a></div></header>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy"><h1>সনদপত্রের জন্য<br>আবেদন করুন</h1><p>জন্ম, মৃত্যু ও সংশোধন—সব আবেদন এক জায়গায়। সহজ ফর্ম, নিরাপদ সংযুক্তি এবং সংরক্ষিত রেকর্ডের সম্পূর্ণ ব্যবস্থাপনা।</p><div class="hero-actions"><a class="btn btn-white" href="form.php">জন্ম নিবন্ধন শুরু করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="saved.php">সংরক্ষিত আবেদন</a></div></div><svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true"><path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/><path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/><rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/><rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/><rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/><rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/><circle cx="230" cy="82" r="28" fill="#12a065"/><path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>
<div class="wrap"><div class="quickbar"><div class="qb-note"><span class="qb-badge"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M16 9a4 4 0 0 1 0 6"/><path d="M19 6a8 8 0 0 1 0 12"/></svg></span><div><strong>আপনার প্রয়োজনীয় সেবা বেছে নিন</strong><small>জন্ম, মৃত্যু ও সংশোধন আবেদন এক জায়গায়</small></div></div><form class="quick-search" action="find/index.php" method="get" role="search"><input type="search" name="q" placeholder="নাম বা নিবন্ধন নম্বর..." aria-label="জন্ম রেকর্ড খুঁজুন"><button type="submit"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></form><div class="qb-links"><a class="qb-link primary" href="form.php">জন্ম নিবন্ধন</a><a class="qb-link" href="death.php">মৃত্যু নিবন্ধন</a><a class="qb-link" href="correction.php">সংশোধন</a><a class="qb-link" href="find/index.php">জন্ম সার্চ</a></div></div></div>
<main><div class="wrap">
<div class="stats-grid">
<div class="stat-card"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg></span><div><span>মোট সংরক্ষিত</span><strong><?php echo ix_bn($total); ?></strong></div></div>
<div class="stat-card birth"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-7-10a7 7 0 0 1 14 0c0 5.5-7 10-7 10Z"/><circle cx="12" cy="11" r="2.5"/></svg></span><div><span>জন্ম নিবন্ধন</span><strong><?php echo ix_bn($birthCount); ?></strong></div></div>
<div class="stat-card death"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg></span><div><span>মৃত্যু নিবন্ধন</span><strong><?php echo ix_bn($deathCount); ?></strong></div></div>
<div class="stat-card correction"><span class="stat-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 20 9-9-4-4-9 9-1 5z"/><path d="m14 8 4 4"/></svg></span><div><span>সংশোধন আবেদন</span><strong><?php echo ix_bn($correctionCount); ?></strong></div></div>
</div>
<section class="section"><div class="section-head"><div><span class="eyebrow">আমাদের সেবা</span><h2>কোন সেবা প্রয়োজন?</h2><p>প্রয়োজনীয় আবেদন বেছে নিন এবং সরাসরি ফর্ম পূরণ শুরু করুন।</p></div><a class="btn btn-ghost" href="saved.php">সব আবেদন দেখুন</a></div>
<div class="service-grid">
<a class="service-card birth" href="form.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.5-7-10a7 7 0 0 1 14 0c0 5.5-7 10-7 10Z"/><circle cx="12" cy="11" r="2.5"/></svg></span><span class="service-body"><span class="service-kicker">নতুন আবেদন</span><h3>জন্ম নিবন্ধন</h3><p>শিশুর তথ্য, পিতা-মাতা, ঠিকানা ও সংযুক্তিসহ জন্ম সনদের আবেদন সম্পন্ন করুন।</p><span class="service-foot">ফর্ম পূরণ করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
<a class="service-card correction" href="correction.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 20 9-9-4-4-9 9-1 5z"/><path d="m14 8 4 4"/></svg></span><span class="service-body"><span class="service-kicker">বর্তমান সনদ</span><h3>সংশোধন আবেদন</h3><p>নাম, জন্ম তারিখ বা অন্যান্য তথ্য সংশোধনের জন্য আবেদন জমা দিন।</p><span class="service-foot">আবেদন করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
<a class="service-card death" href="death.php"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg></span><span class="service-body"><span class="service-kicker">নতুন আবেদন</span><h3>মৃত্যু নিবন্ধন</h3><p>মৃত ব্যক্তির তথ্য, মৃত্যুর তারিখ ও প্রয়োজনীয় কাগজপত্রসহ নিবন্ধন করুন।</p><span class="service-foot">ফর্ম পূরণ করুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span></span></a>
<div class="service-card search"><span class="service-icon"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M8 11h6"/></svg></span><span class="service-body"><span class="service-kicker">রেকর্ড আর্কাইভ</span><h3>জন্ম রেকর্ড অনুসন্ধান</h3><p>পুরনো জন্ম নিবন্ধন বইয়ে নাম, নিবন্ধন নম্বর বা পিতা-মাতার নাম দিয়ে রেকর্ড খুঁজুন।</p><form class="service-search" action="find/index.php" method="get" role="search"><input type="search" name="q" placeholder="নাম বা নিবন্ধন নম্বর..." aria-label="জন্ম রেকর্ড খুঁজুন"><button type="submit"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>খুঁজুন</button></form><a class="service-foot" href="find/index.php">রেকর্ড খুঁজুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a></span></div>
</div></section>
<section class="section"><div class="section-head"><div><span class="eyebrow">কেন Repdoc</span><h2>সহজ, নিরাপদ ও সংরক্ষিত</h2><p>আবেদনের প্রতিটি ধাপে সহায়তা, নিরাপদ ফাইল সংযুক্তি এবং পরে ব্যবহারের জন্য রেকর্ড।</p></div></div>
<div class="feature-grid">
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg></span><h3>সহজ ধাপে ফর্ম</h3><p>স্পষ্ট বিভাগে সাজানো ফর্ম, যাচাই ও পর্যালোচনা একসাথে।</p></div>
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><h3>নিরাপদ যাচাই</h3><p>মোবাইল ওটিপি যাচাই এবং সুরক্ষিত ফাইল আপলোড ব্যবস্থা।</p></div>
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg></span><h3>সংরক্ষিত রেকর্ড</h3><p>সফল আবেদনপত্র ও বিস্তারিত তথ্য পরে দেখার সুবিধা।</p></div>
<div class="feature-card"><span class="feature-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg></span><h3>প্রিন্ট ও PDF</h3><p>আবেদনপত্র প্রিন্ট করুন অথবা PDF হিসেবে সংরক্ষণ করুন।</p></div>
</div></section>
<section class="section"><div class="section-head"><div><span class="eyebrow">প্রক্রিয়া</span><h2>আবেদন করবেন যেভাবে</h2><p>মাত্র কয়েকটি ধাপে আবেদন সম্পন্ন করুন।</p></div></div>
<ol class="steps">
<li><span class="step-no">১</span><h3>সেবা নির্বাচন</h3><p>জন্ম, মৃত্যু বা সংশোধন—প্রয়োজনীয় আবেদন বেছে নিন।</p></li>
<li><span class="step-no">২</span><h3>তথ্য পূরণ</h3><p>নির্দেশনা অনুযায়ী সঠিক তথ্য ও সংযুক্তি দিন।</p></li>
<li><span class="step-no">৩</span><h3>যাচাই ও জমা</h3><p>মোবাইল ওটিপি যাচাই করে আবেদন জমা দিন।</p></li>
<li><span class="step-no">৪</span><h3>সংরক্ষণ ও প্রিন্ট</h3><p>সফল আবেদন সংরক্ষণ করুন এবং প্রিন্ট বা PDF নিন।</p></li>
</ol></section>
<section class="panel-card"><div class="panel-head"><div><span class="eyebrow">সংরক্ষিত</span><h2>সাম্প্রতিক আবেদন</h2><p>সর্বশেষ জমা হওয়া আবেদনের সারসংক্ষেপ</p></div><div class="actions"><a class="btn btn-ghost" href="saved.php">সব দেখুন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a></div></div>
<?php if ($recent) { ?>
<div class="table-wrap"><table><thead><tr><th>আবেদন নম্বর</th><th>নাম</th><th>ধরন</th><th>জমার সময়</th><th>কার্যালয়</th><th></th></tr></thead><tbody>
<?php foreach ($recent as $row) { $kind = (string)($row['kind'] ?? 'birth'); $name = trim((string)($row['name_bn'] ?? $row['name_en'] ?? '')); ?>
<tr><td class="app"><?php echo ix_h((string)($row['application'] ?? '—')); ?></td><td class="name"><?php echo ix_h($name !== '' ? $name : '—'); ?></td><td><span class="badge <?php echo ix_h($kindClass($kind)); ?>"><?php echo ix_h($kindLabel($kind)); ?></span></td><td class="muted"><?php echo ix_h((string)($row['submitted_at'] ?? '—')); ?></td><td class="muted"><?php echo ix_h((string)($row['office'] ?? '—')); ?></td><td><a class="row-link" href="<?php echo ix_h($appLink($row)); ?>">বিস্তারিত</a></td></tr>
<?php } ?>
</tbody></table></div>
<?php } else { ?>
<div class="empty">এখনো কোনো আবেদন সংরক্ষিত হয়নি। প্রথম আবেদন সম্পন্ন করলে এখানে দেখা যাবে।</div>
<?php } ?>
</section>
<section class="cta-band"><div><span class="eyebrow" style="background:rgba(255,255,255,.14);color:#fff">শুরু করুন</span><h2>আজই আপনার আবেদন সম্পন্ন করুন</h2><p>জন্ম নিবন্ধন, মৃত্যু নিবন্ধন ও সংশোধন—সবকিছু এক জায়গায়।</p></div><div class="cta-actions"><a class="btn btn-white" href="form.php">নতুন আবেদন<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a><a class="btn btn-clear" href="saved.php">সংরক্ষিত আবেদন</a></div></section>
</div></main>
<footer class="site-footer"><div class="wrap footer-inner"><div class="footer-brand"><img src="assets/repdoc/logo.png" alt="Repdoc" width="114" height="38" loading="lazy"><div><strong>Repdoc</strong><small>BDRIS আবেদন ব্যবস্থাপনা</small></div></div><nav class="footer-nav" aria-label="ফুটার মেনু"><a href="index.php">হোম</a><a href="saved.php">সংরক্ষিত আবেদন</a><a href="form.php">জন্ম নিবন্ধন</a><a href="death.php">মৃত্যু নিবন্ধন</a><a href="correction.php">সংশোধন আবেদন</a><a href="find/index.php">জন্ম সার্চ</a></nav><div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div></div></footer>
</body>
</html>
