<?php
declare(strict_types=1);

/** Pdf Tools — shared page chrome (head, hero, popup, footer). */

function pdf_ui_bn($v): string
{
    return strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function pdf_ui_head(string $title): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: SAMEORIGIN');
    ?>
<!doctype html>
<html lang="bn" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0B1424">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Repdoc</title>
<link rel="icon" href="<?= e(repdoc_url('public/favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
<link rel="stylesheet" href="<?= e(repdoc_url('tools/pdf-tools/assets/app.css?v=2')) ?>">
</head>
<body>
<header class="site-head"><div class="wrap head-inner">
    <a class="brand" href="<?= e(repdoc_url('')) ?>" aria-label="Repdoc"><img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="Repdoc" width="120" height="40" decoding="async"><span class="brand-copy"><strong>Repdoc</strong><small>Pdf Tools</small></span></a>
    <nav class="main-nav" aria-label="প্রধান মেনু">
        <a href="<?= e(repdoc_url('')) ?>">হোম</a>
        <a href="<?= e(repdoc_url('tools/pdf-tools/')) ?>">Pdf Tools</a>
        <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a>
    </nav>
</div></header>
<?php
}

function pdf_ui_hero(string $title, string $desc): void
{
    ?>
<section class="hero-banner"><div class="wrap hero-inner"><div class="hero-copy">
    <span class="hero-badge">সাবস্ক্রিপশন টুল</span>
    <h1><?= e($title) ?></h1>
    <p><?= e($desc) ?></p>
</div></div></section>
<?php
}

function pdf_ui_foot(): void
{
    ?>
<div class="pop-overlay" id="pdfPop" hidden>
    <div class="pop" role="alertdialog" aria-modal="true" aria-labelledby="pdfPopMsg">
        <span class="pop-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.6" x2="12" y2="16.7"/></svg></span>
        <p class="pop-msg" id="pdfPopMsg"></p>
        <button type="button" class="btn btn-primary pop-btn" id="pdfPopBtn">ঠিক আছে</button>
    </div>
</div>
<script src="<?= e(repdoc_url('tools/pdf-tools/assets/app.js?v=1')) ?>"></script>
</body>
</html>
<?php
}

/** Server-rendered history list for the current user. */
function pdf_ui_history(array $rows, array $defs): void
{
    if (!$rows) return;
    $labelByKey = [];
    foreach ($defs as $slug => $def) $labelByKey[$def['key']] = $def['title_bn'];
    ?>
<section class="panel history-panel">
    <h2 class="panel-title">আপনার সাম্প্রতিক কনভার্সন</h2>
    <ul class="history-list">
    <?php foreach ($rows as $r): ?>
        <li>
            <span class="h-tool"><?= e($labelByKey[(string) $r['tool_key']] ?? 'Pdf Tool') ?></span>
            <span class="h-name"><?= e((string) $r['filename']) ?></span>
            <span class="h-meta"><?= pdf_ui_bn((string) $r['records']) ?> রেকর্ড · <?= pdf_ui_bn(date('d/m/Y', strtotime((string) $r['created_at']))) ?></span>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php
}
