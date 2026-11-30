<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Security Center (Phase 1).
 *
 * Read-only reporting: checklist, token inventory (names/states only)
 * and the file-integrity table. The single write on this page is
 * saving a fresh hash baseline, behind CSRF, when the admin confirms
 * that the current file states are the trusted ones.
 */

require_once __DIR__ . '/_ui.php';
require_once dirname(__DIR__, 2) . '/src/portal/cloudflare.php';
require_once dirname(__DIR__, 2) . '/src/portal/security.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
    } elseif ((string) ($_POST['action'] ?? '') === 'save_baseline') {
        $result = portal_security_baseline_save();
        if (!empty($result['ok'])) {
            flash_set('ok', 'নতুন বেসলাইন সংরক্ষিত হয়েছে (' . $result['count'] . 'টি ফাইলের হ্যাশ)। এখন থেকে অচেনা বদল ধরা পড়বে।');
        } else {
            flash_set('error', (string) ($result['error'] ?? 'বেসলাইন সংরক্ষণ করা যায়নি।'));
        }
    }
    header('Location: security.php');
    exit;
}

$checklist = portal_security_checklist();
$inventory = portal_security_token_inventory();
$hash = portal_security_hash_check();

portal_page_start('Site Portal — সিকিউরিটি সেন্টার', 'portal/security.php');
?>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">সুরক্ষা চেকলিস্ট</div>
    <div class="panel-body">
        <table class="admin-table" style="width:100%">
            <thead><tr><th>বিষয়</th><th>অবস্থা</th><th>বিবরণ</th></tr></thead>
            <tbody>
            <?php foreach ($checklist as $row): ?>
                <tr>
                    <td><strong><?= e($row['label']) ?></strong></td>
                    <td><?= portal_state_word($row['state'], 'ঠিক আছে') ?></td>
                    <td><?= e($row['detail']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="portal-muted" style="margin:10px 0 0;font-size:.85rem;line-height:1.6">প্রতিটা চেক এই সার্ভারের আসল ফাইল ও রেকর্ড পড়ে করা — অনুমান নয়। কোনো চেক ব্যর্থ হলে বিবরণেই পরের পদক্ষেপ বলা আছে।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">টোকেন ইনভেন্টরি</div>
    <div class="panel-body">
        <table class="admin-table" style="width:100%">
            <thead><tr><th>টোকেন / কী</th><th>অবস্থা</th><th>বিবরণ</th></tr></thead>
            <tbody>
            <?php foreach ($inventory as $row): ?>
                <tr>
                    <td><strong><?= e($row['name']) ?></strong></td>
                    <td><?= portal_state_word($row['state'], 'সক্রিয়') ?></td>
                    <td><?= e($row['detail']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="portal-muted" style="margin:10px 0 0;font-size:.85rem;line-height:1.6">এখানে শুধু নাম ও অবস্থা থাকে — কোনো টোকেনের মান এই পেজে কখনো দেখানো হয় না।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">ফাইল ইন্টিগ্রিটি</div>
    <div class="panel-body">
        <?php if ($hash['has_baseline']): ?>
            <p style="margin:0 0 10px">বেসলাইন: <strong><?= e(portal_fmt_date($hash['saved_at'])) ?></strong> · বদলেছে <?= e(portal_bn_num($hash['changed'])) ?>টি · পাওয়া যাচ্ছে না <?= e(portal_bn_num($hash['missing'])) ?>টি।</p>
        <?php else: ?>
            <p style="margin:0 0 10px"><span class="portal-warn">বেসলাইন নেই</span> — নিচের বোতামে বর্তমান অবস্থার হ্যাশ সংরক্ষণ করুন; এরপর থেকে এই টেবিলেই অচেনা বদল ধরা পড়বে।</p>
        <?php endif; ?>
        <table class="admin-table" style="width:100%">
            <thead><tr><th>ফাইল</th><th>অবস্থা</th><th>SHA-256 (প্রথম ১৬ অক্ষর)</th></tr></thead>
            <tbody>
            <?php foreach ($hash['rows'] as $row): ?>
                <tr>
                    <td class="portal-mono"><?= e($row['file']) ?></td>
                    <td><?= match ($row['state']) {
                        'ok' => '<span class="portal-ok">মিলছে</span>',
                        'changed' => '<span class="portal-fail">বদলেছে</span>',
                        'missing' => '<span class="portal-fail">পাওয়া যাচ্ছে না</span>',
                        default => '<span class="portal-muted">বেসলাইনে নেই</span>',
                    } ?></td>
                    <td class="portal-mono"><?= e(substr($row['hash'], 0, 16)) ?><?= $row['hash'] !== '' ? '…' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <form method="post" action="portal/security.php" style="margin-top:14px" onsubmit="return confirm('বর্তমান ফাইলগুলোকেই বিশ্বস্ত ধরে নতুন বেসলাইন সেভ করবেন? অচেনা বদল থাকলে তা এই বেসলাইনে ঢুকে যাবে।');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_baseline">
            <button type="submit" class="btn btn-primary">বর্তমান অবস্থা দিয়ে বেসলাইন সেভ করুন</button>
        </form>
        <p class="portal-muted" style="margin:10px 0 0;font-size:.85rem;line-height:1.6">নিজের ডিপ্লয়ের পর ফাইল বদলানো স্বাভাবিক — তখন যাচাই করে বেসলাইন আবার সেভ করুন। এই পেজ থেকে কোনো ফাইল মোছা বা বদলানো যায় না।</p>
    </div>
</div>

<?php portal_page_end(); ?>
