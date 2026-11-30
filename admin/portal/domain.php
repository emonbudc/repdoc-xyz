<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Domain & Hosting Health (Phase 1 parts).
 *
 * Domain expiry via RDAP, SSL expiry from the live handshake, email
 * DNS (SPF/DMARC/MX) and the DNS/proxy picture. Hosting gauges
 * (disk/bandwidth) need the cPanel API and arrive in Phase 2 — that
 * section says so instead of showing invented numbers.
 */

require_once __DIR__ . '/_ui.php';
require_once dirname(__DIR__, 2) . '/src/portal/domain_health.php';

$rdap = portal_domain_rdap('repdoc.xyz');
$ssl = portal_domain_ssl();
$email = portal_domain_email_dns('repdoc.xyz');
$dns = portal_domain_dns_rows();

portal_page_start('Site Portal — ডোমেইন ও হোস্টিং হেলথ', 'portal/domain.php');
?>

<div class="portal-grid">
    <?php if ($rdap['ok']): ?>
        <?= portal_stat_card(
            'ডোমেইন মেয়াদ (repdoc.xyz)',
            $rdap['days_left'] !== null ? portal_bn_num($rdap['days_left']) . ' দিন বাকি' : '—',
            'মেয়াদ শেষ: ' . e($rdap['expires'] !== '' ? portal_fmt_date((int) strtotime($rdap['expires'])) : '—')
            . ($rdap['registrar'] !== '' ? ' · রেজিস্ট্রার: ' . e($rdap['registrar']) : '')
            . ($rdap['registered'] !== '' ? ' · নিবন্ধন: ' . e(portal_fmt_date((int) strtotime($rdap['registered']))) : '')
        ) ?>
    <?php else: ?>
        <?= portal_stat_card('ডোমেইন মেয়াদ (repdoc.xyz)', '<span class="portal-muted">যাচাই করা যায়নি</span>', 'RDAP সার্ভিস থেকে তথ্য আনা যায়নি — মেয়াদের তারিখ অনুমান করে দেখানো হচ্ছে না। রেজিস্ট্রার প্যানেলে (Amar Hoster) হাতে যাচাই করুন।') ?>
    <?php endif; ?>
    <?php foreach (['repdoc.xyz', 'tools.repdoc.xyz'] as $host): ?>
        <?php $info = $ssl[$host] ?? null; ?>
        <?php if (is_array($info) && !empty($info['ok'])): ?>
            <?= portal_stat_card(
                'SSL (' . e($host) . ')',
                ($info['days_left'] <= 30 ? '<span class="portal-warn">' : '') . portal_bn_num($info['days_left']) . ' দিন বাকি' . ($info['days_left'] <= 30 ? '</span>' : ''),
                'মেয়াদ: ' . e(portal_fmt_date($info['from'])) . ' → ' . e(portal_fmt_date($info['to'])) . ' · ইস্যুকারী: ' . e($info['issuer'])
            ) ?>
        <?php else: ?>
            <?= portal_stat_card('SSL (' . e($host) . ')', '<span class="portal-muted">যাচাই করা যায়নি</span>', 'TLS হ্যান্ডশেক থেকে সার্টিফিকেট পড়া যায়নি।') ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php if ($rdap['ok'] && $rdap['days_left'] !== null && $rdap['days_left'] <= 30): ?>
    <div class="panel" style="margin-bottom:16px">
        <div class="panel-head">ডোমেইন নবায়নের সতর্কতা</div>
        <div class="panel-body">
            <p style="margin:0;line-height:1.7"><span class="portal-warn">মনোযোগ দিন</span> — repdoc.xyz-এর মেয়াদ শেষ হতে <?= e(portal_bn_num($rdap['days_left'])) ?> দিন বাকি। অটো-রিনিউ চালু আছে কিনা রেজিস্ট্রার প্যানেলে যাচাই করুন; মেয়াদ শেষ হয়ে গেলে পুরো সাইট বন্ধ হয়ে যাবে।</p>
        </div>
    </div>
<?php endif; ?>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">ইমেইল ডেলিভারেবিলিটি (DNS)</div>
    <div class="panel-body">
        <table class="admin-table" style="width:100%">
            <thead><tr><th>রেকর্ড</th><th>অবস্থা</th><th>মান</th></tr></thead>
            <tbody>
                <tr>
                    <td><strong>SPF</strong></td>
                    <td><?= $email['spf']['found'] ? '<span class="portal-ok">আছে</span>' : '<span class="portal-warn">পাওয়া যায়নি</span>' ?></td>
                    <td class="portal-mono"><?= e($email['spf']['value']) ?></td>
                </tr>
                <tr>
                    <td><strong>DMARC</strong></td>
                    <td><?= $email['dmarc']['found'] ? '<span class="portal-ok">আছে</span>' : '<span class="portal-warn">পাওয়া যায়নি</span>' ?></td>
                    <td class="portal-mono"><?= e($email['dmarc']['value']) ?></td>
                </tr>
                <tr>
                    <td><strong>MX</strong></td>
                    <td><?= $email['mx'] !== [] ? '<span class="portal-ok">আছে</span>' : '<span class="portal-muted">যাচাই করা যায়নি</span>' ?></td>
                    <td class="portal-mono"><?= e(implode(', ', $email['mx'])) ?></td>
                </tr>
                <tr>
                    <td><strong>DKIM</strong></td>
                    <td><span class="portal-muted">যাচাই হয়নি</span></td>
                    <td>সিলেক্টরের নাম জানা ছাড়া DKIM যাচাই করা যায় না — cPanel → Email Deliverability থেকে দেখুন।</td>
                </tr>
            </tbody>
        </table>
        <p class="portal-muted" style="margin:10px 0 0;font-size:.85rem;line-height:1.6">SPF/DMARC না থাকলে সাইটের পাঠানো ইমেইল (পাসওয়ার্ড রিসেট, নোটিফিকেশন) স্প্যামে যাওয়ার ঝুঁকি বাড়ে। WHOIS ID Protection-এর অবস্থা RDAP থেকে নির্ভরযোগ্যভাবে বোঝা যায় না — ওটা Amar Hoster টিকিটের বিষয়, প্যানেলেই যাচাই করতে হবে।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">DNS ও প্রক্সি অবস্থা</div>
    <div class="panel-body">
        <?php if ($dns['state'] === 'not-configured'): ?>
            <p style="margin:0;line-height:1.7">Cloudflare পোর্টালে সংযুক্ত নয় — তাই DNS তালিকা এখানে দেখানো যাচ্ছে না। টোকেন বসালে (Cloudflare ট্যাবের নির্দেশনা) পুরো তালিকা ও প্রক্সি অবস্থা এখানে আসবে। জানা তথ্য: apex ও tools সাবডোমেইন প্রক্সিড; www.tools, checker, mail, cpanel, webmail জাতীয় রেকর্ড এখনো DNS-only — origin-bypass hardening-এর ধাপ ২/৩ বাকি আছে।</p>
        <?php elseif ($dns['state'] === 'error'): ?>
            <p style="margin:0">Cloudflare API থেকে DNS তালিকা আনা যায়নি।</p>
        <?php else: ?>
            <?php $leaks = array_filter($dns['rows'], static fn(array $r): bool => $r['leak_risk']); ?>
            <p style="margin:0 0 10px;line-height:1.7">মোট <?= e(portal_bn_num(count($dns['rows']))) ?>টি রেকর্ড। DNS-only A/AAAA/CNAME আছে <?= e(portal_bn_num(count($leaks))) ?>টি — এগুলোতে origin সার্ভারের IP বাইরে থেকে দেখা যায় (সব DNS-only রেকর্ডই ঝুঁকি নয়: mail/MX জাতীয় রেকর্ড প্রক্সি করা যায় না; ওয়েব-সার্ভিসের রেকর্ডগুলোই আসল বিবেচনা)।</p>
            <table class="admin-table" style="width:100%">
                <thead><tr><th>ধরন</th><th>নাম</th><th>মান</th><th>প্রক্সি</th></tr></thead>
                <tbody>
                <?php foreach ($dns['rows'] as $r): ?>
                    <tr>
                        <td><strong><?= e($r['type']) ?></strong></td>
                        <td class="portal-mono"><?= e($r['name']) ?></td>
                        <td class="portal-mono"><?= e($r['content']) ?></td>
                        <td><?= $r['proxied'] ? '<span class="portal-ok">প্রক্সিড</span>' : ($r['leak_risk'] ? '<span class="portal-warn">DNS-only</span>' : '<span class="portal-muted">DNS-only</span>') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">হোস্টিং গেজ (ফেজ ২)</div>
    <div class="panel-body">
        <p style="margin:0;line-height:1.7">ডিস্ক, ব্যান্ডউইথ ও ইনোড ব্যবহারের গেজ cPanel API ছাড়া পাওয়া যায় না — সংখ্যা অনুমান করে দেখানো হচ্ছে না। ফেজ ২-তে cPanel API Token বসালেই এই অংশে আসল ব্যবহারের হিসাব আসবে, সীমার ৮০% ছাড়ালে সতর্কতাসহ।</p>
    </div>
</div>

<?php portal_page_end(); ?>
