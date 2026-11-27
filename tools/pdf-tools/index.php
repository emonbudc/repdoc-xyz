<?php
declare(strict_types=1);

/** Pdf Tools — hub: the two PDF converters + own conversion history. */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/_ui.php';

$me = current_user();
$defs = pdf_tools_defs();
$history = $me ? pdf_tools_history((int) $me['id'], 8) : [];

pdf_ui_head('Pdf Tools');
pdf_ui_hero('Pdf Tools', 'PDF থেকে JSON কনভার্টার টুলসমূহ — ভোটার তালিকা ও জন্ম নিবন্ধন বইয়ের PDF আপলোড করলেই গোছানো JSON ডেটা।');
?>
<main><div class="wrap">
    <section class="tool-grid">
    <?php foreach ($defs as $slug => $def):
        $gate = pdf_tools_gate($slug);
    ?>
        <article class="tool-card">
            <span class="tool-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg></span>
            <h2><?= e($def['title_bn']) ?></h2>
            <p><?= e($def['desc_bn']) ?></p>
            <div class="tool-foot">
                <?php if ($gate['ok']): ?>
                    <span class="badge badge-ok">ব্যবহার করা যাবে</span>
                    <a class="btn btn-primary" href="<?= e(repdoc_url('tools/pdf-tools/' . $slug . '/')) ?>">খুলুন</a>
                <?php elseif ($gate['reason'] === 'inactive'): ?>
                    <span class="badge badge-off">বর্তমানে বন্ধ</span>
                    <a class="btn btn-primary is-disabled" aria-disabled="true">খুলুন</a>
                <?php else: ?>
                    <span class="badge badge-sub">সাবস্ক্রিপশন প্রয়োজন</span>
                    <a class="btn btn-primary" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রাইব করুন</a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </section>

    <section class="panel how-panel">
        <h2 class="panel-title">কীভাবে কাজ করে</h2>
        <ol class="steps">
            <li>টুল খুলে PDF ফাইলটি আপলোড করুন (সর্বোচ্চ ৫০ MB)।</li>
            <li>কনভার্সন শেষ হলে রেকর্ড সংখ্যার সারসংক্ষেপ দেখতে পাবেন।</li>
            <li>JSON ফাইলটি ডাউনলোড করুন — আপলোড করা PDF সার্ভার থেকে মুছে যাবে।</li>
        </ol>
        <p class="privacy-note">আপনার আপলোড করা PDF কোথাও পাবলিক হয় না; কনভার্সনের পর ফাইলটি স্বয়ংক্রিয়ভাবে মুছে ফেলা হয়।</p>
    </section>

    <?php pdf_ui_history($history, $defs); ?>
</div></main>
<?php pdf_ui_foot(); ?>
