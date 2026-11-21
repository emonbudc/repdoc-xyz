<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/my_union.php';

$muSubtitle = $muSubtitle ?? 'এই বিভাগটি শীঘ্রই চালু হবে।';
?>

<div class="muf-page">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon('clock') ?></div>
        <div class="muf-head-text">
            <h1>My Union – <?= e($muLabel) ?></h1>
            <p><?= e($muSubtitle) ?></p>
        </div>
        <nav class="muf-crumb-pill" aria-label="Breadcrumb">
            <a href="index.php" aria-label="Dashboard"><?= muf_icon('home') ?></a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <a href="my-union-chairman.php">My Union</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now"><?= e($muLabel) ?></span>
        </nav>
    </div>

    <div class="muf-card">
        <div class="muf-soon">
            <span class="muf-soon-icon"><?= muf_icon('clock') ?></span>
            <h2>Coming Soon</h2>
            <p>The <?= e($muLabel) ?> section is under construction. It will open here once it is ready.</p>
        </div>
    </div>
</div>
