<?php
declare(strict_types=1);

/**
 * Repdoc — UDC panel dashboard.
 * Live clock, account details, balance and quick links at a glance.
 */

require_once __DIR__ . '/includes/layout.php';

$me = current_user();
$db = repdoc_db();

$stats = ['balance' => 0, 'last_login' => ''];

$udcTools = udc_tools();

if ($db) {
    try {
        $stats['balance'] = user_balance($me['id']);
        $st = $db->prepare('SELECT last_login_at FROM users WHERE id = ?');
        $st->execute([$me['id']]);
        $stats['last_login'] = (string) ($st->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $dbErr = $e->getMessage();
        $db = null;
    }
}

$lastLogin = $stats['last_login'] !== '' && strtotime($stats['last_login'])
    ? prottoyon_bn_digits(date('d/m/Y h:i A', (int) strtotime($stats['last_login'])))
    : '—';
$lastLoginDate = $stats['last_login'] !== '' && strtotime($stats['last_login'])
    ? prottoyon_bn_digits(date('d/m/Y', (int) strtotime($stats['last_login'])))
    : '—';
$displayName = $me['fullname'] !== '' ? $me['fullname'] : $me['email'];
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
if ($ip === '') $ip = '—';

/* Subscription summary — same helpers profile.php uses. */
$subUntil = user_subscription_until((int) $me['id']);
$hasSub = $subUntil !== null && strtotime((string) $subUntil) >= time();
$daysLeft = $hasSub ? max(0, (int) ceil(((int) strtotime((string) $subUntil) - time()) / 86400)) : 0;
$daysLeftLabel = $daysLeft > 1825 ? 'দীর্ঘমেয়াদি' : 'আরও ' . prottoyon_bn_digits((string) $daysLeft) . ' দিন বাকি';
$latestGrant = null;
if ($db) {
    try {
        $gst = $db->prepare('SELECT months, price, starts_at, expires_at FROM subscription_grants WHERE user_id = ? ORDER BY expires_at DESC LIMIT 1');
        $gst->execute([(int) $me['id']]);
        $grow = $gst->fetch();
        if (is_array($grow)) $latestGrant = $grow;
    } catch (Throwable $e) {}
}
$subPlanLabel = 'সাবস্ক্রিপশন';
if ($latestGrant) {
    $subPlanLabel = match ((int) $latestGrant['months']) {
        1 => 'মাসিক সাবস্ক্রিপশন',
        6 => '৬ মাসের সাবস্ক্রিপশন',
        12 => 'বার্ষিক সাবস্ক্রিপশন',
        default => prottoyon_bn_digits((string) (int) $latestGrant['months']) . ' মাসের সাবস্ক্রিপশন',
    };
}
$subPct = null;
if ($hasSub && $latestGrant) {
    $gs = strtotime((string) $latestGrant['starts_at']);
    $ge = strtotime((string) $latestGrant['expires_at']);
    if ($gs && $ge && $ge > $gs) {
        $subPct = max(0, min(100, (int) round(($ge - time()) / ($ge - $gs) * 100)));
    }
}
$subUntilBn = $hasSub ? prottoyon_bn_digits(date('d M Y', (int) strtotime((string) $subUntil))) : '';

/* BDRIS hero cards — same gate udc_tools() applies to admin_only tools. */
$showBdris = has_birth_search_access();

/* Short Bengali labels for the tool-card visuals. */
$toolShort = [
    'birth' => 'জন্ম নিবন্ধন',
    'birth-v2' => 'জন্ম নিবন্ধন V2',
    'death' => 'মৃত্যু নিবন্ধন',
    'bdris-tools' => 'BDRIS টুলস',
    'votersearch' => 'ভোটার সার্চ',
    'votersearch-v2' => 'ভোটার সার্চ V2',
    'pdf-tools' => 'Pdf Tools',
    'pdf-tools-pro' => 'PDF Tools Pro',
    'pdf-voter' => 'ভোটার লিস্ট',
    'pdf-birth' => 'জন্ম বই',
    'nid' => 'NID',
    'smartnid' => 'স্মার্ট NID',
    'passport' => 'পাসপোর্ট ছবি',
    'nidface' => 'ফেস ভেরিফাই',
    'certificate' => 'শিক্ষা সনদ',
    'prottoyon-tool' => 'প্রত্যয়ন',
    'cvmaker' => 'সিভি মেকার',
    'land' => 'খতিয়ান',
    'dwamcbp' => 'DWAMCBP',
    'tcb-card' => 'টিসিবি কার্ড',
    'showcase' => 'শোকেস',
    'offlinefiles' => 'PSD / AI / PLP',
    'officefiles' => 'Word / Excel',
];

/* Navy card images — same set as the admin Dashboard (src/assets/image/dashboard/)
   and All Generators page (src/assets/image/all-generators/). A missing file falls
   back to the SVG watermark + short label. */
$toolImages = [
    'birth' => 'all-generators/birth-certificate.webp',
    'birth-v2' => 'all-generators/birth-certificate-v2.webp',
    'death' => 'all-generators/death-certificate.webp',
    'bdris-tools' => 'dashboard/bdris-tools.webp',
    'votersearch' => 'dashboard/votersearch.webp',
    'votersearch-v2' => 'dashboard/votersearch-v2.webp',
    'pdf-tools' => 'dashboard/pdf-tools.webp',
    'pdf-voter' => 'dashboard/pdf-voter-list.webp',
    'pdf-birth' => 'dashboard/pdf-birth-book.webp',
    'nid' => 'all-generators/nid.webp',
    'smartnid' => 'all-generators/smart-nid.webp',
    'passport' => 'dashboard/passport-photo.webp',
    'nidface' => 'dashboard/nid-face.webp',
    'certificate' => 'all-generators/education-certificates.webp',
    'prottoyon-tool' => 'all-generators/prottoyon.webp',
    'cvmaker' => 'all-generators/cv-maker.webp',
    'land' => 'dashboard/land-records.webp',
    'dwamcbp' => 'all-generators/dwamcbp.webp',
    'tcb-card' => 'dashboard/tcb-card.webp',
    'showcase' => 'dashboard/template-showcase.webp',
    'offlinefiles' => 'dashboard/psd-ai-files.webp',
    'officefiles' => 'dashboard/word-excel-files.webp',
];
$udcSiteRoot = dirname(__DIR__, 2);

udc_page_start('ড্যাশবোর্ড', 'index.php');
udc_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <h1 class="admin-title">ড্যাশবোর্ড</h1>
    </div>
    <div style="display:flex; flex-wrap:wrap; gap:8px">
        <?php if (has_archive_access()): ?>
            <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_url('Entrepreneur/panel/landing.php')) ?>">ডকুমেন্ট আর্কাইভ</a>
        <?php endif; ?>
        <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_url('genaretor/prottoyon/')) ?>">নতুন প্রত্যয়ন</a>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেস পাওয়া যাচ্ছে না।<?= isset($dbErr) && $dbErr !== '' ? ' (' . e($dbErr) . ')' : '' ?></div>
<?php else: ?>

<div class="udc-dash-top">
    <div class="udc-balance-card">
        <div class="udc-balance-row">
            <div>
                <span class="bc-k">ব্যালেন্স</span>
                <div class="bc-v"><?= e(prottoyon_bn_digits(number_format($stats['balance']))) ?> <small>ক্রেডিট</small></div>
            </div>
        </div>
        <div class="udc-sub-block">
            <?php if ($hasSub && $subPct !== null): ?>
                <?php $ringC = 2 * M_PI * 24; ?>
                <span class="udc-sub-ring" aria-hidden="true">
                    <svg width="62" height="62" viewBox="0 0 62 62">
                        <defs>
                            <linearGradient id="udcRingGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#1677FF"/>
                                <stop offset="100%" stop-color="#1E4FE0"/>
                            </linearGradient>
                        </defs>
                        <circle class="ring-bg" cx="31" cy="31" r="24" fill="none" stroke-width="5"/>
                        <circle class="ring-fg" cx="31" cy="31" r="24" fill="none" stroke-width="5" stroke-linecap="round"
                                stroke-dasharray="<?= round($ringC, 1) ?>" stroke-dashoffset="<?= round($ringC * (1 - $subPct / 100), 1) ?>"/>
                    </svg>
                    <span class="ring-c"><?= e(prottoyon_bn_digits((string) $subPct)) ?>%</span>
                </span>
            <?php endif; ?>
            <div class="udc-sub-info">
                <?php if ($hasSub): ?>
                    <span class="sp-name"><?= e($subPlanLabel) ?> <span class="udc-pill-live">চলমান</span></span>
                    <div class="sp-meta">মেয়াদ শেষ: <?= e($subUntilBn) ?></div>
                    <div class="sp-days"><?= e($daysLeftLabel) ?></div>
                <?php else: ?>
                    <span class="sp-name">সাবস্ক্রিপশন</span>
                    <div class="sp-meta">কোনো সক্রিয় সাবস্ক্রিপশন নেই</div>
                <?php endif; ?>
            </div>
            <a class="udc-btn-ghost" href="<?= e(repdoc_url('public/subscribe/')) ?>"><?= $hasSub ? 'সাবস্ক্রিপশন বাড়ান' : 'সাবস্ক্রিপশন কিনুন' ?></a>
        </div>
    </div>

    <div class="udc-profile-mini">
        <div>
            <div class="pm-clock" id="dashClockTime">--:--:--</div>
            <div class="pm-date"><span id="dashClockDate">--/--/----</span> · <span id="dashClockDay">আজকে —</span></div>
        </div>
        <div class="pm-user">
            <div class="pm-name"><?= e($displayName) ?></div>
            <div class="pm-meta">সর্বশেষ লগইন - <?= e($lastLogin) ?></div>
            <div class="pm-meta">আইপি - <?= e($ip) ?></div>
        </div>
    </div>
</div>

<?php if ($showBdris): ?>
    <div class="udc-bdris-head">
        <h2>BDRIS Tools</h2>
        <a href="<?= e(repdoc_url('tools/bdris-tools/saved.php')) ?>">সংরক্ষিত আবেদন →</a>
    </div>
    <div class="udc-bdris-grid">
        <a class="udc-bdris-card" href="<?= e(repdoc_url('tools/bdris-tools/form.php')) ?>">
            <svg class="bh-wm" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>
            <span class="bh-t">নতুন আবেদন</span>
            <span class="bh-go"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg></span>
        </a>
        <a class="udc-bdris-card" href="<?= e(repdoc_url('tools/bdris-tools/correction.php')) ?>">
            <svg class="bh-wm" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>
            <span class="bh-t">সংশোধনের আবেদন</span>
            <span class="bh-go"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg></span>
        </a>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-grid"/></svg></span>
        <span class="stat-text"><span class="k">মোট টুলস</span><span class="v"><?= e(prottoyon_bn_digits((string) count($udcTools))) ?></span><span class="s">টি টুল</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">সাবস্ক্রিপশন</span><span class="v"><?= $hasSub ? 'চলমান' : 'নেই' ?></span><span class="s"><?= $hasSub ? e($daysLeftLabel) : 'সক্রিয় নয়' ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-clock"/></svg></span>
        <span class="stat-text"><span class="k">সর্বশেষ লগইন</span><span class="v" style="font-size:1.05rem"><?= e($lastLoginDate) ?></span><span class="s">তারিখ</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-link"/></svg></span>
        <span class="stat-text"><span class="k">আইপি ঠিকানা</span><span class="v" style="font-size:1.05rem"><?= e($ip) ?></span><span class="s">বর্তমান সেশন</span></span>
    </div>
</div>

<div class="panel" style="margin-bottom:14px">
    <div class="panel-head">সব টুলস <span class="count"><?= e(prottoyon_bn_digits((string) count($udcTools))) ?>টি</span></div>
    <div class="udc-tools-grid">
        <?php foreach ($udcTools as $t): ?>
            <?php
                $udcImg = '';
                $udcRel = $toolImages[$t['key']] ?? '';
                if ($udcRel !== '' && is_file($udcSiteRoot . '/src/assets/image/' . $udcRel)) {
                    $udcImg = repdoc_url('src/assets/image/' . $udcRel);
                }
            ?>
            <a class="udc-tool-card" href="<?= e(repdoc_url($t['url'])) ?>">
                <span class="udc-tool-visual<?= $udcImg !== '' ? ' has-img' : '' ?>">
                    <?php if ($udcImg !== ''): ?>
                        <img src="<?= e($udcImg) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <svg class="wm" viewBox="0 0 24 24" aria-hidden="true"><use href="#<?= e($t['icon']) ?>"/></svg>
                        <span class="tv"><?= e($toolShort[$t['key']] ?? $t['nav']) ?></span>
                    <?php endif; ?>
                </span>
                <span class="udc-tool-name"><?= e($t['name']) ?><?php if (!empty($t['hot'])): ?> <span style="background:linear-gradient(120deg,#C21807,#C2410C);color:#fff;font-size:10.5px;font-weight:800;letter-spacing:.6px;padding:2px 8px;border-radius:999px">HOT</span><?php endif; ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">দ্রুত লিংক</div>
    <div class="quick-grid">
        <?php if ($showBdris): ?>
            <a class="quick-link" href="<?= e(repdoc_url('tools/bdris-tools/form.php')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>নতুন আবেদন (BDRIS)</a>
            <a class="quick-link" href="<?= e(repdoc_url('tools/bdris-tools/correction.php')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>সংশোধনের আবেদন (BDRIS)</a>
            <a class="quick-link" href="<?= e(repdoc_url('tools/bdris-tools/saved.php')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-log"/></svg>সংরক্ষিত আবেদন</a>
        <?php endif; ?>
        <a class="quick-link" href="<?= e(repdoc_url('Entrepreneur/panel/prottoyons.php')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-award"/></svg>প্রত্যয়নসমূহ</a>
        <a class="quick-link" href="<?= e(repdoc_url('tools/tcb-card/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-id"/></svg>TCB কার্ড অ্যাক্টিভেশন</a>
        <a class="quick-link" href="<?= e(repdoc_url('genaretor/prottoyon/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>নতুন প্রত্যয়ন</a>
        <a class="quick-link" href="<?= e(repdoc_url('Entrepreneur/panel/office.php')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-lock"/></svg>অফিস সেটিংস</a>
        <?php if (has_archive_access()): ?>
            <a class="quick-link" href="<?= e(repdoc_url('Entrepreneur/panel/landing.php')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>ডকুমেন্ট আর্কাইভ</a>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<script>
(function () {
    var timeEl = document.getElementById('dashClockTime');
    var dateEl = document.getElementById('dashClockDate');
    var dayEl = document.getElementById('dashClockDay');
    if (!timeEl || !dateEl || !dayEl) return;

    var bnDigits = '০১২৩৪৫৬৭৮৯';
    var weekdays = {
        Sunday: 'রবিবার',
        Monday: 'সোমবার',
        Tuesday: 'মঙ্গলবার',
        Wednesday: 'বুধবার',
        Thursday: 'বৃহস্পতিবার',
        Friday: 'শুক্রবার',
        Saturday: 'শনিবার'
    };

    function toBn(value) {
        return String(value).replace(/[0-9]/g, function (digit) {
            return bnDigits.charAt(parseInt(digit, 10));
        });
    }

    function tick() {
        var now = new Date();
        var time = new Intl.DateTimeFormat('en-US', {
            timeZone: 'Asia/Dhaka',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        }).format(now);
        var date = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Dhaka',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).format(now);
        var weekday = new Intl.DateTimeFormat('en-US', {
            timeZone: 'Asia/Dhaka',
            weekday: 'long'
        }).format(now);

        timeEl.textContent = toBn(time);
        dateEl.textContent = toBn(date);
        dayEl.textContent = 'আজকে ' + (weekdays[weekday] || weekday);
    }

    tick();
    setInterval(tick, 1000);
})();
</script>
<?php udc_page_end(); ?>
