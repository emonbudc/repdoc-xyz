<?php
declare(strict_types=1);

/**
 * Pdf Tools — one converter page. The per-tool index.php sets
 * $pdfToolSlug ('voter-list' | 'birth-book') and requires this file.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/_ui.php';

$slug = (string) ($pdfToolSlug ?? '');
$defs = pdf_tools_defs();
if (!isset($defs[$slug])) {
    redirect(repdoc_url('tools/pdf-tools/'));
}
$def = $defs[$slug];
$me = current_user();
$gate = pdf_tools_gate($slug);
$history = $me ? array_values(array_filter(
    pdf_tools_history((int) $me['id'], 8),
    fn ($r) => (string) $r['tool_key'] === $def['key']
)) : [];

pdf_ui_head($def['title_bn']);
pdf_ui_hero($def['title_bn'], $def['desc_bn']);
?>
<main><div class="wrap">
<?php if (!$gate['ok']): ?>
    <section class="panel locked-panel">
        <span class="lock-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
        <h2><?= e($gate['message']) ?></h2>
        <?php if ($gate['reason'] === 'subscription'): ?>
            <p>সাবস্ক্রিপশন নিলে সব জেনারেটর টুলের পাশাপাশি Pdf Tools-ও ব্যবহার করা যাবে।</p>
            <a class="btn btn-primary" href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন দেখুন</a>
        <?php endif; ?>
        <a class="btn btn-ghost" href="<?= e(repdoc_url('tools/pdf-tools/')) ?>">সব Pdf Tools</a>
    </section>
<?php else: ?>
    <section class="panel convert-panel">
        <h2 class="panel-title">PDF আপলোড করুন</h2>
        <form id="convertForm" method="post" enctype="multipart/form-data" action="<?= e(repdoc_url('tools/pdf-tools/convert.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="tool" value="<?= e($slug) ?>">
            <label class="dropzone" id="dropzone">
                <input type="file" name="pdf" id="pdfInput" accept=".pdf,application/pdf" hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                <strong>PDF ফাইল এখানে ছাড়ুন, অথবা ছুঁয়ে বেছে নিন</strong>
                <small>শুধুমাত্র .pdf · সর্বোচ্চ ৫০ MB</small>
            </label>
            <div class="file-chip" id="fileChip" hidden>
                <span class="fc-name" id="fileName"></span>
                <span class="fc-size" id="fileSize"></span>
                <button type="button" class="fc-x" id="fileClear" aria-label="ফাইল সরান">×</button>
            </div>
            <button type="submit" class="btn btn-primary btn-big" id="convertBtn" disabled>কনভার্ট করুন</button>
            <p class="convert-note" id="convertNote" hidden>কনভার্সন চলছে… বড় ফাইলে একটু সময় লাগতে পারে। পেজটি বন্ধ করবেন না।</p>
        </form>
    </section>

    <section class="panel result-panel" id="resultPanel" hidden>
        <h2 class="panel-title">কনভার্সন সম্পন্ন</h2>
        <div class="stats-grid" id="statsGrid"></div>
        <p class="result-file" id="resultFile"></p>
        <a class="btn btn-primary btn-big" id="downloadBtn" href="#" download>JSON ডাউনলোড করুন</a>
        <p class="convert-note">ডাউনলোড একবারই করা যাবে — এরপর ফাইলটি সার্ভার থেকে মুছে যাবে।</p>
    </section>
<?php endif; ?>

    <?php pdf_ui_history($history, $defs); ?>
</div></main>
<?php pdf_ui_foot(); ?>
