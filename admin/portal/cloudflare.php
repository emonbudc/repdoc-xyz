<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Cloudflare (Phase 1, read-only).
 *
 * Zone summary + the full DNS record table. Nothing here can change
 * anything: no purge, no edit — those arrive in Phase 3 behind
 * confirmation dialogs and an audit log.
 *
 * Group 5 admin-theme conversion, 2026-12-11: shared .stat-grid,
 * .admin-pill-* statuses, .admin-mono and .admin-table + card-rows in
 * .table-wrap. No inline styles, no own style block. Backend logic
 * unchanged.
 */

require_once __DIR__ . '/_ui.php';
require_once dirname(__DIR__, 2) . '/src/portal/cloudflare.php';
require_once dirname(__DIR__, 2) . '/src/portal/domain_health.php';

$zone = portal_cf_zone();
$dns = portal_domain_dns_rows();

portal_page_start('সাইট পোর্টাল — Cloudflare', 'portal/cloudflare.php');
?>

<?php if ($zone['state'] === 'not-configured'): ?>
    <div class="panel">
        <div class="panel-head">Cloudflare <span class="admin-pill-fail">সংযুক্ত নয়</span></div>
        <div class="panel-body">
            <p>Cloudflare API টোকেন এখনো পোর্টালে বসানো হয়নি। বসাতে হলে সার্ভারে <code>love/portal_settings.json</code> ফাইলে টোকেন ও zone_id রাখুন — নমুনা কাঠামো <code>src/portal/settings.example.json</code>-এ আছে।</p>
            <p class="admin-sub">টোকেনটি Cloudflare ড্যাশবোর্ড → API Tokens থেকে তৈরি করুন (Zone Read + DNS Read হলেই ফেজ ১ চলবে)। টোকেনের মান এই পোর্টালে কখনো দেখানো হয় না — শুধু API কলেই ব্যবহৃত হয়।</p>
        </div>
    </div>
<?php elseif ($zone['state'] === 'error'): ?>
    <div class="panel">
        <div class="panel-head">Cloudflare <span class="admin-pill-warn">তথ্য আনা যায়নি</span></div>
        <div class="panel-body">
            <p>টোকেন বসানো আছে, কিন্তু Cloudflare API সাড়া দিচ্ছে না। টোকেনের মেয়াদ ও অনুমতি (Zone Read, শুধু repdoc.xyz জোন) ঠিক আছে কিনা যাচাই করুন।</p>
        </div>
    </div>
<?php else: ?>
    <?php $z = (array) $zone['zone']; ?>
    <div class="stat-grid">
        <?= portal_stat_card('জোন', e((string) ($z['name'] ?? '')), 'Zone ID পোর্টালের সেটিংসে সংরক্ষিত · ' . e(portal_cache_age_text($zone['at']))) ?>
        <?= portal_stat_card('অবস্থা', '<span class="admin-pill-ok">' . e((string) ($z['status'] ?? '')) . '</span>', !empty($z['paused']) ? 'জোন বর্তমানে paused আছে।' : 'জোন সক্রিয়ভাবে ট্রাফিক সামলাচ্ছে।') ?>
        <?= portal_stat_card('প্ল্যান', e((string) ($z['plan']['name'] ?? '—')), 'Cloudflare অ্যাকাউন্টের বর্তমান প্ল্যান।') ?>
        <?= portal_stat_card('DNS রেকর্ড', portal_bn_num(count($dns['rows'])), 'নিচের টেবিলে পুরো তালিকা — প্রক্সি অবস্থাসহ।') ?>
    </div>

    <div class="panel">
        <div class="panel-head">DNS রেকর্ডসমূহ</div>
        <div class="panel-body">
            <?php if ($dns['state'] !== 'ok'): ?>
                <p>DNS তালিকা আনা যায়নি।</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table admin-table--cards">
                        <thead><tr><th>ধরন</th><th>নাম</th><th>মান</th><th>প্রক্সি</th><th>নোট</th></tr></thead>
                        <tbody>
                        <?php foreach ($dns['rows'] as $r): ?>
                            <tr>
                                <td data-label="ধরন"><strong><?= e($r['type']) ?></strong></td>
                                <td class="admin-cell-title admin-mono wrap"><?= e($r['name']) ?></td>
                                <td class="admin-mono wrap" data-label="মান"><?= e($r['content']) ?></td>
                                <td data-label="প্রক্সি"><?= $r['proxied'] ? '<span class="admin-pill-ok">প্রক্সিড</span>' : '<span class="admin-pill-muted">DNS-only</span>' ?></td>
                                <td data-label="নোট"><?= $r['leak_risk'] ? '<span class="admin-pill-warn">origin IP দেখা যেতে পারে</span>' : '' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="admin-sub"><?= e(portal_cache_age_text($dns['at'])) ?> — তালিকা ৬ ঘণ্টা ক্যাশে থাকে। DNS-only A/AAAA/CNAME রেকর্ডে origin সার্ভারের IP বাইরে থেকে দেখা যায়; কোনগুলো প্রক্সি করা নিরাপদ তা ডোমেইন হেলথ পেজে ব্যাখ্যা আছে। সম্পাদনা ফেজ ৩-তে আসবে।</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">এই ধাপে যা নেই</div>
    <div class="panel-body">
        <p>Cache Purge, DNS সম্পাদনা, SSL মোড বদল ও Under Attack Mode — সবই ফেজ ৩-এর কাজ। সেগুলোর জন্য বর্তমান টোকেনে Cache Purge ও Zone Settings অনুমতি যোগ করে নতুন টোকেন লাগবে; প্রতিটা অ্যাকশনের আগে কনফার্মেশন ও পরে audit log থাকবে।</p>
    </div>
</div>

<?php portal_page_end(); ?>
