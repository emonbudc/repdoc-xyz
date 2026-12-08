<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Pdf Tools setup & status.
 *
 * The PDF converters (tools/pdf-tools/) run on the host's python3 with
 * libraries pip-installed into love/pytools/pylibs (private, not in
 * Git). This page installs/repairs them and shows a live self-check.
 * If the hosting account is ever reset, run the install again here.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';

$installLog = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'install') {
    if (csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $res = pdf_tools_install();
        $installLog = $res['log'];
    } else {
        $installLog = 'CSRF যাচাই ব্যর্থ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    }
}
$st = pdf_tools_status();

admin_page_start('Pdf Tools Setup', 'pdf-tools-setup.php');
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">System</p>
        <h1 class="admin-title">Pdf Tools Setup</h1>
        <p class="admin-sub">PDF কনভার্টার টুলগুলোর সার্ভার সেটআপ অবস্থা।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">সেটআপ অবস্থা</div>
    <div class="panel-body">
        <table class="data">
            <tr><td>Python</td><td><?= e($st['python'] !== '' ? $st['python'] : 'পাওয়া যায়নি') ?></td></tr>
            <tr><td>PyPDF2 (ভোটার কনভার্টার)</td><td><?= $st['pypdf_ok'] ? '<span class="adm-chip adm-chip-ok"><span class="material-icons">check_circle</span>' . e($st['pypdf']) . '</span>' : '<span class="adm-chip adm-chip-bad"><span class="material-icons">cancel</span>বসানো নেই</span>' ?></td></tr>
            <tr><td>PyMuPDF / fitz (জন্ম বই কনভার্টার)</td><td><?= $st['fitz_ok'] ? '<span class="adm-chip adm-chip-ok"><span class="material-icons">check_circle</span>' . e($st['fitz']) . '</span>' : '<span class="adm-chip adm-chip-bad"><span class="material-icons">cancel</span>বসানো নেই</span>' ?></td></tr>
            <tr><td>আপলোড ফোল্ডার লেখা যায়</td><td><?= $st['jobs_writable'] ? '<span class="adm-chip adm-chip-ok"><span class="material-icons">check_circle</span>হ্যাঁ</span>' : '<span class="adm-chip adm-chip-bad"><span class="material-icons">cancel</span>না</span>' ?></td></tr>
            <tr><td>PHP আপলোড সীমা</td><td>upload <?= e((string) $st['upload_max']) ?> · post <?= e((string) $st['post_max']) ?> (টুলের ক্যাপ 50 MB)</td></tr>
            <tr><td>শেষ সেটআপ</td><td><?= e((string) ($st['state']['installed_at'] ?? 'কখনো নয়')) ?></td></tr>
            <tr><td>সার্বিক অবস্থা</td><td><?= $st['ready'] ? '<span class="adm-chip adm-chip-ok"><span class="material-icons">check_circle</span>কনভার্টার প্রস্তুত</span>' : '<span class="adm-chip adm-chip-amber"><span class="material-icons">warning</span>সেটআপ বাকি</span>' ?></td></tr>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">লাইব্রেরি ইন্সটল / মেরামত</div>
    <div class="panel-body">
        <p style="margin:0 0 12px;line-height:1.7">
            pip দিয়ে <code>PyPDF2 2.12.1</code> ও <code>PyMuPDF 1.18.19</code> (হোস্টের Python 3.6-এ চলা সংস্করণ)
            <code>love/pytools/pylibs</code> ফোল্ডারে বসানো হয়। ইন্সটলে আধা মিনিট পর্যন্ত লাগতে পারে।
        </p>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="install">
            <button type="submit" class="btn btn-primary">এখনই ইন্সটল করুন</button>
            <a class="btn btn-secondary" href="<?= e(repdoc_url('tools/pdf-tools/')) ?>">Pdf Tools খুলুন</a>
        </form>
        <?php if ($installLog !== null): ?>
            <pre style="margin:14px 0 0;background:#0B1424;color:#D6E4FF;border-radius:10px;padding:12px;white-space:pre-wrap;word-break:break-word;font-size:12.5px"><?= e($installLog) ?></pre>
        <?php endif; ?>
    </div>
</div>

<?php admin_page_end(); ?>
