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
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/backup.php';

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
        redirect('backup.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $result = repdoc_backup_create('manual');
        if (!empty($result['ok'])) {
            flash_set('ok', 'ব্যাকআপ তৈরি হয়েছে: ' . $result['set'] . ' (' . $result['files'] . 'টি ফাইল)।');
        } else {
            flash_set('error', (string) ($result['error'] ?? 'ব্যাকআপ ব্যর্থ হয়েছে।'));
        }
        redirect('backup.php');
    }
    if ($action === 'delete') {
        $set = (string) ($_POST['set'] ?? '');
        $path = repdoc_backup_set_path($set);
        if ($path !== null && repdoc_backup_remove_tree($path)) {
            flash_set('ok', 'ব্যাকআপ সেট মোছা হয়েছে: ' . $set);
        } else {
            flash_set('error', 'সেট মোছা যায়নি — নামটি ঠিক আছে কিনা দেখুন।');
        }
        redirect('backup.php');
    }
    flash_set('error', 'অজানা অ্যাকশন।');
    redirect('backup.php');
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

admin_page_start('Backup', 'backup.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">System &amp; Users</p>
        <h1 class="admin-title">Backup</h1>
        <p class="admin-sub">ডাটাবেস ও সেটিংসের ব্যাকআপ — Git-এর বাইরে, সার্ভারেই নিরাপদ ফোল্ডারে। সর্বশেষ <?= REPDOC_BACKUP_KEEP ?>টা সেট থাকে, পুরনো নিজে থেকে মুছে যায়।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">বর্তমান অবস্থা</div>
    <div class="panel-body">
        <?php if ($backupDir === null): ?>
            <p style="margin:0"><span class="adm-chip adm-chip-bad">সমস্যা</span> — কোনো ব্যাকআপ ফোল্ডার লেখা যাচ্ছে না। হোস্টিংয়ে public_html-এর বাইরের ফোল্ডার বা love/ ফোল্ডারের লেখার অনুমতি দেখুন।</p>
        <?php else: ?>
            <p style="margin:0 0 8px">
                <span class="adm-chip adm-chip-ok">সক্রিয়</span> — ব্যাকআপ ফোল্ডার:
                <?php if (str_starts_with($backupDir, REPDOC_ROOT)): ?>
                    <br><span style="color:#b45309">সতর্কতা:</span> ফোল্ডারটা ওয়েবরুটের ভিতরে পড়েছে (love/backups) — .htaccess দিয়ে বন্ধ আছে, তবে বাইরের জায়গা পেলে সেটাই ভালো।
                <?php else: ?>
                    <br>ফোল্ডারটা ওয়েবরুটের <strong>বাইরে</strong> — ওয়েব থেকে পৌঁছানো যায় না।
                <?php endif; ?>
            </p>
            <div class="adm-code-row"><span>ব্যাকআপ ফোল্ডার</span><code><?= e($backupDir) ?></code></div>
            <p style="margin:8px 0 8px">সেট আছে: <strong><?= count($sets) ?></strong>টা, মোট <?= e($fmtBytes($totalBytes)) ?>।
                <?php if ($lastRun !== null): ?>
                    শেষ ব্যাকআপ: <strong><?= e((string) $lastRun['set']) ?></strong>
                    (<?= e((string) $lastRun['at']) ?>, উৎস: <?= ($lastRun['source'] ?? '') === 'cron' ? 'cron (স্বয়ংক্রিয়)' : 'ম্যানুয়াল' ?>)।
                <?php else: ?>
                    এখনো কোনো ব্যাকআপ হয়নি — নিচের বোতামে প্রথমটা বানান।
                <?php endif; ?>
            </p>
            <p style="margin:0">
                Cron: <?php if ($cronSeen): ?>
                    <span class="adm-chip adm-chip-ok">চলছে</span> — স্বয়ংক্রিয় ব্যাকআপের চিহ্ন পাওয়া গেছে।
                <?php else: ?>
                    <span class="adm-chip adm-chip-amber">এখনো ধরা পড়েনি</span> — cPanel-এ cron job বসানো না থাকলে নিচের কমান্ডটা বসান।
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</div>

<form class="panel" method="post" action="backup.php" style="margin-bottom:16px">
    <div class="panel-head">ম্যানুয়াল ব্যাকআপ</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <button type="submit" class="btn btn-primary" <?= $backupDir === null ? 'disabled' : '' ?>>এখনই ব্যাকআপ নিন</button>
        <p style="margin:12px 0 0;color:#5d6470;font-size:.85rem;line-height:1.6">
            যা যা কপি হবে: love/ ফোল্ডারের সব ডাটাবেস (VACUUM INTO দিয়ে নিরাপদ কপি) ও সেটিংস JSON।
            গোপন ফাইল (hosting-config, মেইল কনফিগ, GSC টোকেন, Turnstile সিক্রেট) <strong>কপি হবে না</strong> —
            রিস্টোরের সময় ওগুলো হাতে বসাতে হবে; কোনগুলো বাদ গেল তা প্রতিটা সেটের manifest.json-এ লেখা থাকে।
        </p>
    </div>
</form>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">ব্যাকআপ সেটসমূহ</div>
    <div class="panel-body">
        <?php if ($sets === []): ?>
            <p style="margin:0">কোনো সেট নেই।</p>
        <?php else: ?>
            <table class="data">
                <thead>
                    <tr><th>সেট</th><th>সময়</th><th>উৎস</th><th>ফাইল</th><th>সাইজ</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($sets as $s): ?>
                    <tr>
                        <td><code><?= e($s['set']) ?></code></td>
                        <td><?= e($s['created_at']) ?></td>
                        <td><?= $s['source'] === 'cron' ? 'Cron' : 'ম্যানুয়াল' ?></td>
                        <td><?= (int) $s['files'] ?></td>
                        <td><?= e($fmtBytes($s['bytes'])) ?></td>
                        <td style="white-space:nowrap">
                            <a class="btn btn-secondary btn-sm" href="backup.php?download=<?= e(urlencode($s['set'])) ?>">ডাউনলোড (ZIP)</a>
                            <form method="post" action="backup.php" style="display:inline" onsubmit="return confirm('এই ব্যাকআপ সেটটি মুছে ফেলবেন?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="set" value="<?= e($s['set']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin:12px 0 0;color:#5d6470;font-size:.85rem;line-height:1.6">
                মাসে অন্তত একবার একটা ZIP নামিয়ে নিজের Google Drive-এ রাখুন — হোস্টিং সার্ভারই নষ্ট হলেও ডেটা বাঁচবে।
            </p>
        <?php endif; ?>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">স্বয়ংক্রিয় ব্যাকআপ (Cron)</div>
    <div class="panel-body">
        <p style="margin:0 0 8px">cPanel → <strong>Cron Jobs</strong>-এ একটা job যোগ করুন — প্রতিদিন রাত ২:৩০ (Once Per Day) বেছে এই কমান্ডটা বসান:</p>
        <div class="adm-code-row"><span>Cron command</span><code><?= e($cronCommand) ?></code></div>
        <p style="margin:0;color:#5d6470;font-size:.85rem;line-height:1.6">
            cron চালু হলে এই পেজের "Cron: চলছে" লেখাটা নিজে থেকে সবুজ হয়ে যাবে (শেষ চালানোর চিহ্ন থেকে বোঝা যায়)।
        </p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">রিস্টোর কীভাবে করবেন</div>
    <div class="panel-body">
        <p style="margin:0;line-height:1.7">
            ১) দরকারি সেটের ZIP নামিয়ে খুলুন। ২) cPanel File Manager দিয়ে ফাইলগুলো <code>love/</code> ফোল্ডারে তুলুন
            (repdoc.db ইত্যাদি একই নামে বসবে)। ৩) সাইট খুলে যাচাই করুন। কোড GitHub থেকে আসে, ডেটা এই ব্যাকআপ থেকে —
            দুটো মিললেই পুরো সাইট ফিরে আসে। গোপন কনফিগ ফাইলগুলো (hosting-config.php ইত্যাদি) ব্যাকআপে থাকে না,
            সেগুলো আলাদা করে আবার বসাতে হবে।
        </p>
    </div>
</div>

<?php admin_page_end(); ?>
