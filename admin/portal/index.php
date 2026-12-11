<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Overview (Phase 1, read-only).
 *
 * One screen of site health: public entry points, Search Console,
 * Cloudflare, SSL, backups and the security checklist's verdict.
 * Every provider degrades to an honest empty state — a missing
 * integration shows "সংযুক্ত নয়", never a broken page.
 *
 * Group 5 admin-theme conversion, 2026-12-11: shared .admin-page-head
 * (via _ui.php), .stat-grid, .admin-pill-* statuses, .admin-mono and
 * .admin-table + card-rows in .table-wrap. No inline styles, no own
 * style block. Backend logic unchanged.
 */

require_once __DIR__ . '/_ui.php';
require_once dirname(__DIR__, 2) . '/src/portal/cloudflare.php';
require_once dirname(__DIR__, 2) . '/src/portal/gsc.php';
require_once dirname(__DIR__, 2) . '/src/portal/security.php';
require_once dirname(__DIR__, 2) . '/src/portal/domain_health.php';

$health = portal_site_health();
$healthOk = 0;
foreach ($health['checks'] as $c) if ($c['ok']) $healthOk++;

$gscState = portal_gsc_state();
$gsc = portal_gsc_summary(28);
$cf = portal_cf_summary();
$ssl = portal_domain_ssl();
$backup = portal_backup_state();
$checklist = portal_security_checklist();
$secFail = 0;
$secWarn = 0;
foreach ($checklist as $row) {
    if ($row['state'] === 'fail') $secFail++;
    if ($row['state'] === 'warn') $secWarn++;
}

$alerts = [];
foreach ($health['checks'] as $c) {
    if (!$c['ok']) $alerts[] = ['fail', $c['label'] . ' সাড়া দিচ্ছে না (HTTP ' . ($c['status'] > 0 ? portal_bn_num($c['status']) : '—') . ') — ' . $c['url']];
}
foreach ($ssl as $host => $info) {
    if (!empty($info['ok']) && $info['days_left'] <= 30) {
        $alerts[] = ['warn', $host . '-এর SSL মেয়াদ শেষ হতে ' . portal_bn_num($info['days_left']) . ' দিন বাকি।'];
    }
}
if ($backup['has'] && $backup['age_days'] !== null && $backup['age_days'] > 7) {
    $alerts[] = ['warn', 'শেষ ব্যাকআপ ' . portal_bn_num($backup['age_days']) . ' দিন আগে — cron চালু আছে কিনা দেখুন।'];
}
if ($secFail > 0) {
    $alerts[] = ['fail', 'সিকিউরিটি সেন্টারে ' . portal_bn_num($secFail) . 'টি সমস্যা চিহ্নিত — বিস্তারিত সেখানে।'];
}

portal_page_start('সাইট পোর্টাল — ওভারভিউ', 'portal/index.php');
?>

<?php if ($alerts !== []): ?>
    <div class="panel">
        <div class="panel-head">সতর্কতা</div>
        <div class="panel-body">
            <?php foreach ($alerts as [$kind, $text]): ?>
                <p><span class="<?= $kind === 'fail' ? 'admin-pill-fail' : 'admin-pill-warn' ?>"><?= $kind === 'fail' ? 'সমস্যা' : 'মনোযোগ দিন' ?></span> — <?= e($text) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <?= portal_stat_card(
        'সাইটের অবস্থা',
        portal_bn_num($healthOk) . ' / ' . portal_bn_num(count($health['checks'])) . ' ঠিক আছে',
        e(portal_cache_age_text($health['at'])) . ' — হোমপেজ, সাইটম্যাপ, লগইন ও টুলস সাবডোমেইন মিলিয়ে।'
    ) ?>
    <?php if ($gscState['connected'] && $gsc['state'] === 'ok'): ?>
        <?= portal_stat_card(
            'Google Search Console (২৮ দিন)',
            portal_bn_num(number_format($gsc['clicks'])) . ' ক্লিক',
            'ইমপ্রেশন ' . e(portal_bn_num(number_format($gsc['impressions']))) . ' · গড় পজিশন ' . e(portal_bn_num(number_format($gsc['position'], 1))) . ' · ' . e(portal_cache_age_text($gsc['at']))
        ) ?>
    <?php elseif ($gscState['connected']): ?>
        <?= portal_stat_card('Google Search Console', '<span class="admin-pill-warn">তথ্য আসেনি</span>', 'সংযুক্ত (' . e($gscState['mode']) . ' মোড), কিন্তু এখন তথ্য দেখানো যাচ্ছে না — Admin → SEO পেজে রিফ্রেশ করে দেখুন।') ?>
    <?php else: ?>
        <?= portal_stat_card('Google Search Console', '<span class="admin-pill-muted">সংযুক্ত নয়</span>', 'Admin → SEO পেজ থেকে OAuth টোকেন বসালে এখানে ক্লিক/ইমপ্রেশন দেখা যাবে।') ?>
    <?php endif; ?>
    <?php if ($cf['state'] === 'ok'): ?>
        <?= portal_stat_card(
            'Cloudflare (' . e($cf['name']) . ')',
            '<span class="admin-pill-ok">' . e($cf['status'] === 'active' ? 'সক্রিয়' : $cf['status']) . '</span>',
            'DNS রেকর্ড ' . e(portal_bn_num($cf['records'])) . 'টি · প্রক্সিড ' . e(portal_bn_num($cf['proxied'])) . 'টি · DNS-only ' . e(portal_bn_num($cf['dns_only'])) . 'টি' . ($cf['plan'] !== '' ? ' · প্ল্যান: ' . e($cf['plan']) : '')
        ) ?>
    <?php elseif ($cf['state'] === 'error'): ?>
        <?= portal_stat_card('Cloudflare', '<span class="admin-pill-warn">তথ্য আসেনি</span>', 'টোকেন বসানো আছে, কিন্তু API সাড়া দিচ্ছে না — টোকেনের অনুমতি (Zone Read) ঠিক আছে কিনা দেখুন।') ?>
    <?php else: ?>
        <?= portal_stat_card('Cloudflare', '<span class="admin-pill-muted">সংযুক্ত নয়</span>', 'love/portal_settings.json-এ API টোকেন ও zone_id বসালে DNS ও জোনের তথ্য এখানে আসবে। নমুনা: src/portal/settings.example.json।') ?>
    <?php endif; ?>
    <?php
    $apexSsl = $ssl['repdoc.xyz'] ?? null;
    if (is_array($apexSsl) && !empty($apexSsl['ok'])) {
        echo portal_stat_card('SSL (repdoc.xyz)', portal_bn_num($apexSsl['days_left']) . ' দিন বাকি', 'মেয়াদ শেষ: ' . e(portal_fmt_date($apexSsl['to'])) . ' · ইস্যুকারী: ' . e($apexSsl['issuer']));
    } else {
        echo portal_stat_card('SSL (repdoc.xyz)', '<span class="admin-pill-muted">যাচাই করা যায়নি</span>', 'TLS হ্যান্ডশেক থেকে সার্টিফিকেট পড়া যায়নি — নেটওয়ার্ক বা সার্ভার অবস্থা দেখুন।');
    }
    ?>
    <?php if ($backup['has']): ?>
        <?= portal_stat_card('সর্বশেষ ব্যাকআপ', e($backup['at']), ($backup['age_days'] !== null ? portal_bn_num($backup['age_days']) . ' দিন আগে · ' : '') . 'মোট ' . portal_bn_num($backup['sets']) . 'টি সেট · বিস্তারিত: Admin → Backup') ?>
    <?php else: ?>
        <?= portal_stat_card('সর্বশেষ ব্যাকআপ', '<span class="admin-pill-warn">রেকর্ড নেই</span>', 'Admin → Backup থেকে প্রথম ব্যাকআপ নিন।') ?>
    <?php endif; ?>
    <?= portal_stat_card(
        'সিকিউরিটি চেকলিস্ট',
        $secFail > 0 ? '<span class="admin-pill-fail">' . portal_bn_num($secFail) . 'টি সমস্যা</span>' : ($secWarn > 0 ? '<span class="admin-pill-warn">' . portal_bn_num($secWarn) . 'টি বিষয়ে মনোযোগ দিন</span>' : '<span class="admin-pill-ok">সব ঠিক আছে</span>'),
        'বিস্তারিত: সিকিউরিটি সেন্টার ট্যাব।'
    ) ?>
</div>

<div class="panel">
    <div class="panel-head">সাইট হেলথ চেক</div>
    <div class="panel-body">
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>এন্ট্রি পয়েন্ট</th><th>URL</th><th>HTTP</th><th>অবস্থা</th></tr></thead>
                <tbody>
                <?php foreach ($health['checks'] as $c): ?>
                    <tr>
                        <td class="admin-cell-title"><?= e($c['label']) ?></td>
                        <td class="admin-mono wrap" data-label="URL"><?= e($c['url']) ?></td>
                        <td data-label="HTTP"><?= $c['status'] > 0 ? e(portal_bn_num($c['status'])) : '—' ?></td>
                        <td data-label="অবস্থা"><?= $c['ok'] ? '<span class="admin-pill-ok">চলছে</span>' : '<span class="admin-pill-fail">সাড়া নেই</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-sub"><?= e(portal_cache_age_text($health['at'])) ?> — ফলাফল ১৫ মিনিট ক্যাশে থাকে।</p>
    </div>
</div>

<?php if ($gscState['connected'] && $gsc['state'] === 'ok' && $gsc['queries'] !== []): ?>
    <div class="panel">
        <div class="panel-head">শীর্ষ সার্চ কোয়েরি (শেষ ২৮ দিন)</div>
        <div class="panel-body">
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead><tr><th>কোয়েরি</th><th>ক্লিক</th><th>ইমপ্রেশন</th><th>পজিশন</th></tr></thead>
                    <tbody>
                    <?php foreach ($gsc['queries'] as $q): ?>
                        <tr>
                            <td class="admin-cell-title wrap"><?= e((string) ($q['keys'][0] ?? '')) ?></td>
                            <td class="num" data-label="ক্লিক"><?= e(portal_bn_num(number_format((float) ($q['clicks'] ?? 0)))) ?></td>
                            <td class="num" data-label="ইমপ্রেশন"><?= e(portal_bn_num(number_format((float) ($q['impressions'] ?? 0)))) ?></td>
                            <td class="num" data-label="পজিশন"><?= e(portal_bn_num(number_format((float) ($q['position'] ?? 0), 1))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="admin-sub">সাইটম্যাপ জমা আছে <?= e(portal_bn_num(count($gsc['sitemaps']))) ?>টি · বিস্তারিত: Admin → SEO।</p>
        </div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">এরপরের ধাপ (ফেজ ২–৩)</div>
    <div class="panel-body">
        <p>ফেজ ২-তে আসবে Bing Webmaster ও cPanel সংযোগ এবং Unified Indexing Center (মালিকের Bing API Key ও cPanel API Token লাগবে)। ফেজ ৩-তে আসবে Cache Purge ও DNS সম্পাদনার মতো অ্যাকশন — প্রতিটা কনফার্মেশন ও audit log-সহ। ততদিন এই পোর্টাল শুধু দেখায়, কিছু বদলায় না।</p>
    </div>
</div>

<?php portal_page_end(); ?>
