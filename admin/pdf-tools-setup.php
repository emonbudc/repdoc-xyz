<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Pdf Tools setup & status.
 *
 * The PDF converters (tools/pdf-tools/) run on the host's python3 with
 * libraries pip-installed into love/pytools/pylibs (private, not in
 * Git). This page installs/repairs them and shows a live self-check.
 * If the hosting account is ever reset, run the install again here.
 *
 * Group 8 admin-theme conversion, 2026-12-11: shared .panel / .table.data /
 * .admin-chip-status / .admin-mono / .admin-sub; the install form submits
 * via data-live and the status + install panels are replaced in place
 * (pdfsetup_panels) so the pip log survives the Ajax round-trip — a
 * refresh would wipe it. No inline styles. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/pdf_tools.php';

/**
 * Renders the status + install panels (inside #pdfSetupPanels) for the
 * initial page load and for the data-live replace after an install —
 * same markup both paths, following the admin/tool-manager.php
 * tm_price_row() precedent. $st is a pdf_tools_status() array.
 */
function pdfsetup_panels(array $st, ?string $installLog): string
{
    ob_start();
    ?>
    <div class="panel">
        <div class="panel-head">সেটআপ অবস্থা</div>
        <div class="panel-body">
            <div class="table-wrap"><table class="data admin-table--cards">
                <tr><td>Python</td><td><?= e($st['python'] !== '' ? $st['python'] : 'পাওয়া যায়নি') ?></td></tr>
                <tr><td>PyPDF2 (ভোটার কনভার্টার)</td><td><?= $st['pypdf_ok'] ? '<span class="admin-chip-status is-approved"><span class="material-icons">check_circle</span>' . e($st['pypdf']) . '</span>' : '<span class="admin-chip-status is-revoked"><span class="material-icons">cancel</span>বসানো নেই</span>' ?></td></tr>
                <tr><td>PyMuPDF / fitz (জন্ম বই কনভার্টার)</td><td><?= $st['fitz_ok'] ? '<span class="admin-chip-status is-approved"><span class="material-icons">check_circle</span>' . e($st['fitz']) . '</span>' : '<span class="admin-chip-status is-revoked"><span class="material-icons">cancel</span>বসানো নেই</span>' ?></td></tr>
                <tr><td>আপলোড ফোল্ডার লেখা যায়</td><td><?= $st['jobs_writable'] ? '<span class="admin-chip-status is-approved"><span class="material-icons">check_circle</span>হ্যাঁ</span>' : '<span class="admin-chip-status is-revoked"><span class="material-icons">cancel</span>না</span>' ?></td></tr>
                <tr><td>PHP আপলোড সীমা</td><td>আপলোড <?= e((string) $st['upload_max']) ?> · পোস্ট <?= e((string) $st['post_max']) ?> (টুলের সর্বোচ্চ 50 MB)</td></tr>
                <tr><td>শেষ সেটআপ</td><td><?= e((string) ($st['state']['installed_at'] ?? 'কখনো নয়')) ?></td></tr>
                <tr><td>সার্বিক অবস্থা</td><td><?= $st['ready'] ? '<span class="admin-chip-status is-approved"><span class="material-icons">check_circle</span>কনভার্টার প্রস্তুত</span>' : '<span class="admin-chip-status is-pending"><span class="material-icons">warning</span>সেটআপ বাকি</span>' ?></td></tr>
            </table></div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">লাইব্রেরি ইন্সটল / মেরামত</div>
        <div class="panel-body">
            <p class="admin-sub">
                pip দিয়ে <code>PyPDF2 2.12.1</code> ও <code>PyMuPDF 1.18.19</code> (হোস্টের Python 3.6-এ চলা সংস্করণ)
                <code>love/pytools/pylibs</code> ফোল্ডারে বসানো হয়। ইন্সটলে আধা মিনিট পর্যন্ত লাগতে পারে।
            </p>
            <form method="post" data-live id="pdfInstallForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="install">
                <button type="submit" class="btn btn-primary">এখনই ইন্সটল করুন</button>
                <a class="btn btn-secondary" href="<?= e(repdoc_url('tools/pdf-tools/')) ?>">পিডিএফ টুলস খুলুন</a>
            </form>
            <p class="admin-sub" id="pdfInstallProgress" role="status" hidden>লাইব্রেরি ইন্সটল হচ্ছে — আধা মিনিট পর্যন্ত লাগতে পারে, পেজটি বন্ধ করবেন না…</p>
            <?php if ($installLog !== null): ?>
                <pre class="admin-mono"><?= e($installLog) ?></pre>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return '<div id="pdfSetupPanels">' . (string) ob_get_clean() . '</div>';
}

$installLog = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'install') {
    if (csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $res = pdf_tools_install();
        $installLog = $res['log'];
        $fresh = $res['status'];
        $installOk = !empty($fresh['ready']);
        $liveMessage = $installOk
            ? 'লাইব্রেরি ইন্সটল হয়েছে — কনভার্টার প্রস্তুত।'
            : 'ইন্সটল চলেছে, তবে কনভার্টার এখনো প্রস্তুত নয় — লগটি দেখুন।';
    } else {
        $installLog = 'CSRF যাচাই ব্যর্থ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        $fresh = pdf_tools_status();
        $installOk = false;
        $liveMessage = $installLog;
    }
    /* Live (Ajax) finish: replace the panels in place so the pip log
       stays visible — a refresh would wipe it. The no-JS path falls
       through and renders the page below, as before. */
    if (admin_live_request()) {
        admin_live_json([
            'ok'      => $installOk,
            'message' => $liveMessage,
            'replace' => [
                'selector' => '#pdfSetupPanels',
                'html'     => pdfsetup_panels($fresh, $installLog),
            ],
        ]);
    }
}
$st = pdf_tools_status();

admin_page_start('পিডিএফ টুলস সেটআপ', 'pdf-tools-setup.php');
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">সিস্টেম</p>
        <h1 class="admin-title">পিডিএফ টুলস সেটআপ</h1>
        <p class="admin-sub">PDF কনভার্টার টুলগুলোর সার্ভার সেটআপ অবস্থা।</p>
    </div>
</div>

<?= pdfsetup_panels($st, $installLog) ?>

<script>
(function () {
    /* Slow install (~30s): show the progress line while the live submit
       runs. Delegated, so it survives the in-place panel replace. The
       panels are replaced on the live result, so the fresh markup hides
       it again. */
    document.addEventListener('submit', function (ev) {
        if (ev.target && ev.target.id === 'pdfInstallForm') {
            var progress = document.getElementById('pdfInstallProgress');
            if (progress) {
                progress.hidden = false;
                progress.setAttribute('aria-busy', 'true');
            }
        }
    });
})();
</script>

<?php admin_page_end(); ?>
