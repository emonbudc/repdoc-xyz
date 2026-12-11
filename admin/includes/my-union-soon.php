<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/my_union.php';

$muSubtitle = $muSubtitle ?? 'এই বিভাগটি শীঘ্রই চালু হবে।';
?>

<div class="muf-page">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon('clock') ?></div>
        <div class="muf-head-text">
            <h1>আমার ইউনিয়ন – <?= e($muLabel) ?></h1>
            <p><?= e($muSubtitle) ?></p>
        </div>
        <nav class="muf-crumb-pill" aria-label="ব্রেডক্রাম্ব">
            <a href="index.php" aria-label="ড্যাশবোর্ড"><?= muf_icon('home') ?></a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <a href="my-union.php">আমার ইউনিয়ন</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now"><?= e($muLabel) ?></span>
        </nav>
    </div>

    <div class="muf-card">
        <div class="muf-soon">
            <span class="muf-soon-icon"><?= muf_icon('clock') ?></span>
            <h2>শীঘ্রই আসছে</h2>
            <p><?= e($muLabel) ?> বিভাগটি তৈরি হচ্ছে। প্রস্তুত হলেই এখানে চালু হবে।</p>
        </div>
    </div>
</div>
