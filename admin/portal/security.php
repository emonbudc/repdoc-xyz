<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Security Center (Phase 1).
 *
 * Read-only reporting: checklist, token inventory (names/states only)
 * and the file-integrity table. The single write on this page is
 * saving a fresh hash baseline, behind CSRF, when the admin confirms
 * that the current file states are the trusted ones.
 *
 * Group 5 admin-theme conversion, 2026-12-11: shared .admin-pill-*
 * statuses, .admin-mono and .admin-table + card-rows in .table-wrap;
 * the baseline form submits via data-live with the
 * repdoc:live-applied reload listener for stale content. No inline
 * styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/_ui.php';
require_once dirname(__DIR__, 2) . '/src/portal/cloudflare.php';
require_once dirname(__DIR__, 2) . '/src/portal/security.php';

/**
 * Live (Ajax) finish for the data-live baseline form: JSON + page
 * refresh, following the admin/backup.php precedent ('refresh' => true,
 * 'url' => ...). The no-JS path keeps the existing flash + redirect.
 * flash_get() consumes the flash, so it is read only on the live path.
 */
$securityFinish = static function (string $url, array|string|null $field = null): void {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        $securityFinish('security.php');
    }
    if ((string) ($_POST['action'] ?? '') === 'save_baseline') {
        $result = portal_security_baseline_save();
        if (!empty($result['ok'])) {
            flash_set('ok', 'নতুন বেসলাইন সংরক্ষিত হয়েছে (' . $result['count'] . 'টি ফাইলের হ্যাশ)। এখন থেকে অচেনা বদল ধরা পড়বে।');
        } else {
            flash_set('error', (string) ($result['error'] ?? 'বেসলাইন সংরক্ষণ করা যায়নি।'));
        }
        $securityFinish('security.php');
    }
    $securityFinish('security.php');
}

$checklist = portal_security_checklist();
$inventory = portal_security_token_inventory();
$hash = portal_security_hash_check();

portal_page_start('সাইট পোর্টাল — সিকিউরিটি সেন্টার', 'portal/security.php');
?>

<div class="panel">
    <div class="panel-head">সুরক্ষা চেকলিস্ট</div>
    <div class="panel-body">
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>বিষয়</th><th>অবস্থা</th><th>বিবরণ</th></tr></thead>
                <tbody>
                <?php foreach ($checklist as $row): ?>
                    <tr>
                        <td class="admin-cell-title"><strong><?= e($row['label']) ?></strong></td>
                        <td data-label="অবস্থা"><?= portal_state_word($row['state'], 'ঠিক আছে') ?></td>
                        <td class="wrap" data-label="বিবরণ"><?= e($row['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-sub">প্রতিটা চেক এই সার্ভারের আসল ফাইল ও রেকর্ড পড়ে করা — অনুমান নয়। কোনো চেক ব্যর্থ হলে বিবরণেই পরের পদক্ষেপ বলা আছে।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">টোকেন ইনভেন্টরি</div>
    <div class="panel-body">
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>টোকেন / কী</th><th>অবস্থা</th><th>বিবরণ</th></tr></thead>
                <tbody>
                <?php foreach ($inventory as $row): ?>
                    <tr>
                        <td class="admin-cell-title"><strong><?= e($row['name']) ?></strong></td>
                        <td data-label="অবস্থা"><?= portal_state_word($row['state'], 'সক্রিয়') ?></td>
                        <td class="wrap" data-label="বিবরণ"><?= e($row['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-sub">এখানে শুধু নাম ও অবস্থা থাকে — কোনো টোকেনের মান এই পেজে কখনো দেখানো হয় না।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">ফাইল ইন্টিগ্রিটি</div>
    <div class="panel-body">
        <?php if ($hash['has_baseline']): ?>
            <p>বেসলাইন: <strong><?= e(portal_fmt_date($hash['saved_at'])) ?></strong> · বদলেছে <?= e(portal_bn_num($hash['changed'])) ?>টি · পাওয়া যাচ্ছে না <?= e(portal_bn_num($hash['missing'])) ?>টি।</p>
        <?php else: ?>
            <p><span class="admin-pill-warn">বেসলাইন নেই</span> — নিচের বোতামে বর্তমান অবস্থার হ্যাশ সংরক্ষণ করুন; এরপর থেকে এই টেবিলেই অচেনা বদল ধরা পড়বে।</p>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>ফাইল</th><th>অবস্থা</th><th>SHA-256 (প্রথম ১৬ অক্ষর)</th></tr></thead>
                <tbody>
                <?php foreach ($hash['rows'] as $row): ?>
                    <tr>
                        <td class="admin-cell-title admin-mono wrap"><?= e($row['file']) ?></td>
                        <td data-label="অবস্থা"><?= match ($row['state']) {
                            'ok' => '<span class="admin-pill-ok">মিলছে</span>',
                            'changed' => '<span class="admin-pill-fail">বদলেছে</span>',
                            'missing' => '<span class="admin-pill-fail">পাওয়া যাচ্ছে না</span>',
                            default => '<span class="admin-pill-muted">বেসলাইনে নেই</span>',
                        } ?></td>
                        <td class="admin-mono wrap" data-label="SHA-256 (প্রথম ১৬ অক্ষর)"><?= e(substr($row['hash'], 0, 16)) ?><?= $row['hash'] !== '' ? '…' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form method="post" data-live action="portal/security.php" data-confirm="বর্তমান ফাইলগুলোকেই বিশ্বস্ত ধরে নতুন বেসলাইন সেভ করবেন? অচেনা বদল থাকলে তা এই বেসলাইনে ঢুকে যাবে।">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_baseline">
            <button type="submit" class="btn btn-primary">বর্তমান অবস্থা দিয়ে বেসলাইন সেভ করুন</button>
        </form>
        <p class="admin-sub">নিজের ডিপ্লয়ের পর ফাইল বদলানো স্বাভাবিক — তখন যাচাই করে বেসলাইন আবার সেভ করুন। এই পেজ থেকে কোনো ফাইল মোছা বা বদলানো যায় না।</p>
    </div>
</div>

<script>
(function () {
    /* Baseline save refreshes the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/backup.php — the shell handler itself does
       not act on res.refresh, so the page listens for repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>

<?php portal_page_end(); ?>
