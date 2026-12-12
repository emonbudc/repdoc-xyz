<?php
declare(strict_types=1);

/**
 * Repdoc — admin: data backups.
 *
 * The runtime databases in love/ are not tracked in Git (security
 * decision, 2026-11-27), so this page is the control point for the
 * replacement routine in src/backup.php: manual sets, a status view
 * (including whether the hosting cron is really running), downloads
 * streamed to the admin only, and the cron command to install.
 *
 * Group 3 admin-theme conversion, 2026-12-11: shared .panel / .admin-table
 * + card-rows / .admin-chip-status / .admin-empty / .admin-skel; the
 * manual-backup form submits via data-live with a skeleton + progress
 * text (aria-busy) while the slow create runs; all forms submit via
 * data-live, with the repdoc:live-applied reload listener for stale
 * content. No inline styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/backup.php';

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$backupFinish = static function (string $url, array|string|null $field = null): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        $payload = [
            'ok'      => $flash !== null && $type !== 'error' && $field === null,
            'type'       => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url'     => $url,
        ];
        if (is_array($field) && $field !== []) $payload['fields'] = $field;
        elseif (is_string($field) && $field !== '') $payload['field'] = $field;
        admin_live_json($payload);
    }
    redirect($url);
};

// --- Download one set as ZIP (before any page output) -------------------
if (isset($_GET['download'])) {
    $set = (string) $_GET['download'];
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $set . '.zip';
    if (repdoc_backup_zip($set, $zipPath) && is_file($zipPath)) {
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($zipPath));
        header('Content-Disposition: attachment; filename="' . $set . '.zip"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($zipPath);
        @unlink($zipPath);
        exit;
    }
    flash_set('error', 'ZIP তৈরি করা যায়নি — সেটের নাম ঠিক আছে কিনা বা সার্ভারে ZipArchive আছে কিনা দেখুন।');
    redirect('backup.php');
}

// --- Actions -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        $backupFinish('backup.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $result = repdoc_backup_create('manual');
        if (!empty($result['ok'])) {
            flash_set('ok', 'ব্যাকআপ তৈরি হয়েছে: ' . $result['set'] . ' (' . $result['files'] . 'টি ফাইল)।');
        } else {
            flash_set('error', (string) ($result['error'] ?? 'ব্যাকআপ ব্যর্থ হয়েছে।'));
        }
        $backupFinish('backup.php');
    }
    if ($action === 'delete') {
        $set = (string) ($_POST['set'] ?? '');
        $path = repdoc_backup_set_path($set);
        if ($path !== null && repdoc_backup_remove_tree($path)) {
            flash_set('ok', 'ব্যাকআপ সেট মোছা হয়েছে: ' . $set);
        } else {
            flash_set('error', 'সেট মোছা যায়নি — নামটি ঠিক আছে কিনা দেখুন।');
        }
        $backupFinish('backup.php');
    }
    flash_set('error', 'অজানা অ্যাকশন।');
    $backupFinish('backup.php');
}

// --- View data -------------------------------------------------------------
$backupDir = repdoc_backup_dir();
$sets = repdoc_backup_sets();
$lastRun = repdoc_backup_last_run();
$totalBytes = 0;
foreach ($sets as $s) {
    $totalBytes += $s['bytes'];
}
$cronSeen = $lastRun !== null && ($lastRun['source'] ?? '') === 'cron';
$fmtBytes = static function (int $b): string {
    if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
    if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
    return $b . ' B';
};
$cronCommand = 'php -q ' . REPDOC_ROOT . '/scripts/backup.php';

admin_page_start('ব্যাকআপ', 'backup.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">সিস্টেম ও ইউজার</p>
        <h1 class="admin-title">ব্যাকআপ</h1>
        <p class="admin-sub">ডাটাবেস ও সেটিংসের ব্যাকআপ — Git-এর বাইরে, সার্ভারেই নিরাপদ ফোল্ডারে। সর্বশেষ <?= REPDOC_BACKUP_KEEP ?>টা সেট থাকে, পুরনো নিজে থেকে মুছে যায়।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">বর্তমান অবস্থা</div>
    <div class="panel-body">
        <?php if ($backupDir === null): ?>
            <p><span class="admin-chip-status is-revoked">সমস্যা</span> — কোনো ব্যাকআপ ফোল্ডার লেখা যাচ্ছে না। হোস্টিংয়ে public_html-এর বাইরের ফোল্ডার বা love/ ফোল্ডারের লেখার অনুমতি দেখুন।</p>
        <?php else: ?>
            <p>
                <span class="admin-chip-status is-approved">সক্রিয়</span> — ব্যাকআপ ফোল্ডার:
                <?php if (str_starts_with($backupDir, REPDOC_ROOT)): ?>
                    <br><span class="admin-chip-status is-pending">সতর্কতা</span> ফোল্ডারটা ওয়েবরুটের ভিতরে পড়েছে (love/backups) — .htaccess দিয়ে বন্ধ আছে, তবে বাইরের জায়গা পেলে সেটাই ভালো।
                <?php else: ?>
                    <br>ফোল্ডারটা ওয়েবরুটের <strong>বাইরে</strong> — ওয়েব থেকে পৌঁছানো যায় না।
                <?php endif; ?>
            </p>
            <div class="adm-code-row"><span>ব্যাকআপ ফোল্ডার</span><code><?= e($backupDir) ?></code></div>
            <p>সেট আছে: <strong><?= count($sets) ?></strong>টা, মোট <?= e($fmtBytes($totalBytes)) ?>।
                <?php if ($lastRun !== null): ?>
                    শেষ ব্যাকআপ: <strong><?= e((string) $lastRun['set']) ?></strong>
                    (<?= e((string) $lastRun['at']) ?>, উৎস: <?= ($lastRun['source'] ?? '') === 'cron' ? 'cron (স্বয়ংক্রিয়)' : 'ম্যানুয়াল' ?>)।
                <?php else: ?>
                    এখনো কোনো ব্যাকআপ হয়নি — নিচের বোতামে প্রথমটা বানান।
                <?php endif; ?>
            </p>
            <p>
                Cron: <?php if ($cronSeen): ?>
                    <span class="admin-chip-status is-approved">চলছে</span> — স্বয়ংক্রিয় ব্যাকআপের চিহ্ন পাওয়া গেছে।
                <?php else: ?>
                    <span class="admin-chip-status is-pending">এখনো ধরা পড়েনি</span> — FlyPanel-এ cron job বসানো না থাকলে নিচের কমান্ডটা বসান।
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<form class="panel" id="backupCreateForm" method="post" data-live action="backup.php">
    <div class="panel-head">ম্যানুয়াল ব্যাকআপ</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <button type="submit" class="btn btn-primary" <?= $backupDir === null ? 'disabled' : '' ?>><span class="material-icons" aria-hidden="true">backup</span> এখনই ব্যাকআপ নিন</button>
        <div id="backupProgress" class="admin-skel-stack" hidden>
            <span class="admin-skel is-row" aria-hidden="true"></span>
            <span class="admin-skel is-row" aria-hidden="true"></span>
            <p class="admin-sub" role="status">ব্যাকআপ তৈরি হচ্ছে — ডাটাবেস কপি চলছে, একটু অপেক্ষা করুন…</p>
        </div>
        <p class="admin-sub">
            যা যা কপি হবে: love/ ফোল্ডার ও তার সাবফোল্ডারের সব ডাটাবেস (VACUUM INTO দিয়ে নিরাপদ কপি), সেটিংস JSON, আর MySQL-এর পুরো ডাম্প (mysql-dump.sql.gz — ইউজার, সাবস্ক্রিপশন ও পেমেন্টের ডেটা)।
            গোপন ফাইল (hosting-config, মেইল কনফিগ, GSC টোকেন, Turnstile সিক্রেট) <strong>কপি হবে না</strong> —
            রিস্টোরের সময় ওগুলো হাতে বসাতে হবে; কোনগুলো বাদ গেল তা প্রতিটা সেটের manifest.json-এ লেখা থাকে।
        </p>
    </div>
</form>

<div class="panel">
    <div class="panel-head">ব্যাকআপ সেটসমূহ <span class="count"><?= count($sets) ?>টি</span></div>
    <div class="panel-body">
        <?php if ($sets === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">archive</span></div>
                <div class="ae-title">কোনো ব্যাকআপ সেট নেই</div>
                <div class="ae-text">এখনো কোনো ব্যাকআপ হয়নি — প্রথম সেটটি এখনই বানান।</div>
                <a class="btn btn-primary" href="#backupCreateForm">এখনই ব্যাকআপ নিন</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead>
                        <tr><th>সেট</th><th>সময়</th><th>উৎস</th><th>ফাইল</th><th>সাইজ</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sets as $s): ?>
                        <tr>
                            <td class="admin-cell-title"><code><?= e($s['set']) ?></code></td>
                            <td data-label="সময়"><?= e($s['created_at']) ?></td>
                            <td data-label="উৎস"><?php if ($s['source'] === 'cron'): ?><span class="admin-chip-status is-approved">Cron</span><?php else: ?><span class="admin-chip-status is-muted">ম্যানুয়াল</span><?php endif; ?></td>
                            <td class="num" data-label="ফাইল"><?= (int) $s['files'] ?></td>
                            <td data-label="সাইজ"><?= e($fmtBytes($s['bytes'])) ?></td>
                            <td class="admin-actions">
                                <span class="admin-row-actions">
                                    <a class="btn btn-secondary btn-sm" href="backup.php?download=<?= e(urlencode($s['set'])) ?>"><span class="material-icons" aria-hidden="true">download</span> ডাউনলোড (ZIP)</a>
                                    <form method="post" data-live action="backup.php" data-confirm="«<?= e($s['set']) ?>» ব্যাকআপ সেটটি মুছে ফেলবেন?" data-confirm-danger>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="set" value="<?= e($s['set']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><span class="material-icons" aria-hidden="true">delete</span> মুছুন</button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="admin-sub">
                মাসে অন্তত একবার একটা ZIP নামিয়ে নিজের Google Drive-এ রাখুন — হোস্টিং সার্ভারই নষ্ট হলেও ডেটা বাঁচবে।
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">স্বয়ংক্রিয় ব্যাকআপ (Cron)</div>
    <div class="panel-body">
        <p>FlyPanel → <strong>Cron Jobs</strong>-এ একটা job যোগ করুন — প্রতিদিন রাত ২:৩০ (Once Per Day) বেছে এই কমান্ডটা বসান:</p>
        <div class="adm-code-row"><span>Cron কমান্ড</span><code><?= e($cronCommand) ?></code></div>
        <p class="admin-sub">
            cron চালু হলে এই পেজের "Cron: চলছে" লেখাটা নিজে থেকে সবুজ হয়ে যাবে (শেষ চালানোর চিহ্ন থেকে বোঝা যায়)।
        </p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">রিস্টোর কীভাবে করবেন</div>
    <div class="panel-body">
        <p>
            ১) দরকারি সেটের ZIP নামিয়ে খুলুন। ২) FlyPanel File Manager দিয়ে ফাইলগুলো <code>love/</code> ফোল্ডারে তুলুন
            (repdoc.db ইত্যাদি একই নামে বসবে)। ৩) সাইট খুলে যাচাই করুন। কোড GitHub থেকে আসে, ডেটা এই ব্যাকআপ থেকে —
            দুটো মিললেই পুরো সাইট ফিরে আসে। গোপন কনফিগ ফাইলগুলো (hosting-config.php ইত্যাদি) ব্যাকআপে থাকে না,
            সেগুলো আলাদা করে আবার বসাতে হবে।
        </p>
    </div>
</div>

<script>
(function () {
    /* Manual backup is the one slow action on this page: show skeleton +
       progress text with aria-busy while it runs, never a frozen UI.
       The shell handler disables the submit button + .is-busy; this
       reveals the progress region on submit (form-level listener runs
       before the shell's delegated handler). */
    var createForm = document.getElementById('backupCreateForm');
    var progress = document.getElementById('backupProgress');
    if (createForm && progress) {
        createForm.addEventListener('submit', function () {
            progress.hidden = false;
            progress.setAttribute('aria-busy', 'true');
        });
    }

    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/seo.php — the shell handler itself does not
       act on res.refresh, so the page listens for repdoc:live-applied.
       On a failed live result the progress region is hidden again. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
            return;
        }
        if (progress && res.ok === false) {
            progress.hidden = true;
            progress.removeAttribute('aria-busy');
        }
    });
})();
</script>

<?php admin_page_end(); ?>
