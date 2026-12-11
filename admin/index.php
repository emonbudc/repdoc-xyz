<?php
declare(strict_types=1);

/**
 * Repdoc — admin dashboard.
 * Overview of users and credits in circulation, plus launch cards for
 * every tool, generator and the My Union document pages. No logs or
 * history are shown here by design.
 */

require_once __DIR__ . '/includes/layout.php';

$db = repdoc_db();

$stats = [
    'users'       => 0,
    'pending'     => 0,
    'approved'    => 0,
    'balance'     => 0,
    'pendingApps' => 0,
];

if ($db) {
    try {
        $stats['users']    = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $stats['pending']  = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
        $stats['approved'] = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'approved'")->fetchColumn();
        $stats['balance']  = (int) $db->query('SELECT COALESCE(SUM(balance), 0) FROM users')->fetchColumn();
        $stats['pendingApps'] = (int) $db->query("SELECT COUNT(*) FROM entrepreneur_apps WHERE status = 'pending'")->fetchColumn();
    } catch (Throwable $e) {
        $db = null;
    }
}

/* Launch cards come straight from the tool registry: anything filed under
   ../tools/ is a Tool, anything under ../genaretor/ is a Generator. */
$dashTools      = [];
$dashGenerators = [];
foreach (admin_tool_registry() as $tool) {
    $url = (string) ($tool['url'] ?? '');
    if (str_starts_with($url, '../tools/')) {
        $dashTools[] = $tool;
    } elseif (str_starts_with($url, '../genaretor/')) {
        $dashGenerators[] = $tool;
    }
}

/** Dashboard icon per registry slug (SVG sprite ids from the layout). */
$dashIcons = [
    'birth-certificate'     => 'a-id',
    'death-certificate'     => 'a-file',
    'bdris-tools'           => 'a-layout',
    'votersearch'           => 'a-search',
    'votersearch-v2'        => 'a-search',
    'nid'                   => 'a-id',
    'smart-nid'             => 'a-id',
    'passport-photo'        => 'a-camera',
    'nid-face'              => 'a-shield',
    'education-certificates' => 'a-file',
    'prottoyon'             => 'a-shield',
    'cv-maker'              => 'a-file',
    'land-records'          => 'a-target',
    'dwamcbp'               => 'a-grid',
];

/* "মনোযোগ দরকার" row — every number below comes from a real, existing
   source: the dashboard's own pending counts, subscription_grants
   expiries, and the backup module's last-run record. A card is only
   shown when its source has something to say. */
$attention = [];
if ($db) {
    if ($stats['pending'] > 0) {
        $attention[] = ['icon' => 'group', 'value' => number_format($stats['pending']), 'label' => 'ব্যবহারকারী অনুমোদনের অপেক্ষায়', 'href' => 'users.php?status=pending'];
    }
    if ($stats['pendingApps'] > 0) {
        $attention[] = ['icon' => 'storefront', 'value' => number_format($stats['pendingApps']), 'label' => 'Entrepreneur আবেদন অপেক্ষায়', 'href' => 'entrepreneur.php?status=pending'];
    }
    try {
        $untils = $db->query('SELECT MAX(expires_at) AS until FROM subscription_grants GROUP BY user_id')->fetchAll(PDO::FETCH_COLUMN);
        $now = time();
        $expiring = 0;
        foreach ($untils as $until) {
            $t = strtotime((string) $until);
            if ($t !== false && $t > $now && $t <= $now + 7 * 86400) $expiring++;
        }
        if ($expiring > 0) {
            $attention[] = ['icon' => 'card_membership', 'value' => number_format($expiring), 'label' => 'Subscription ৭ দিনে শেষ হবে', 'href' => 'subscriptions.php'];
        }
    } catch (Throwable $e) {}
}
try {
    if (!function_exists('repdoc_backup_last_run')) {
        require_once dirname(__DIR__) . '/src/backup.php';
    }
    $lastRun = repdoc_backup_last_run();
    if (is_array($lastRun) && !empty($lastRun['at'])) {
        $attention[] = ['icon' => 'backup', 'value' => date('d M, h:i A', (int) strtotime((string) $lastRun['at'])), 'label' => 'শেষ ব্যাকআপ', 'href' => 'backup.php'];
    }
} catch (Throwable $e) {}

admin_page_start('Dashboard', 'index.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Overview</p>
        <h1 class="admin-title">Dashboard</h1>
        <p class="admin-sub">Users, credits and quick access to every tool and generator.</p>
    </div>
    <?php if ($db && $stats['pending'] > 0): ?>
        <a class="btn btn-primary btn-sm" href="users.php?status=pending">ব্যবহারকারী অনুমোদন (<?= number_format($stats['pending']) ?>)</a>
    <?php endif; ?>
    <?php if ($db && $stats['pendingApps'] > 0): ?>
        <a class="btn btn-primary btn-sm" href="entrepreneur.php?status=pending">Entrepreneur আবেদন (<?= number_format($stats['pendingApps']) ?>)</a>
    <?php endif; ?>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">
        ডাটাবেসে সংযোগ করা যায়নি — সংখ্যাগুলো দেখানো যাচ্ছে না, তবে নিচের টুলস ও জেনারেটর ব্যবহার করা যাবে।
        <a class="btn btn-secondary btn-sm" href="index.php">আবার চেষ্টা করুন</a>
    </div>
<?php else: ?>

<div class="adm-dash-top">
    <div class="adm-hero-card">
        <div class="adm-hero-row">
            <div>
                <div class="hc-k">সাইটের অবস্থা</div>
                <div class="hc-v"><?= number_format($stats['users']) ?> <small>মোট ব্যবহারকারী</small></div>
            </div>
            <a class="adm-btn-light" href="users.php">ব্যবহারকারী দেখুন</a>
        </div>
        <div class="adm-hero-stats">
            <span class="hs"><span class="k">সক্রিয় ব্যবহারকারী</span><span class="v"><?= number_format($stats['approved']) ?></span></span>
            <span class="hs"><span class="k">অনুমোদনের অপেক্ষায়</span><span class="v"><?= number_format($stats['pending']) ?></span></span>
            <span class="hs"><span class="k">Entrepreneur আবেদন</span><span class="v"><?= number_format($stats['pendingApps']) ?></span></span>
            <span class="hs"><span class="k">ক্রেডিট সার্কুলেশন</span><span class="v"><?= number_format($stats['balance']) ?></span></span>
        </div>
    </div>
    <div class="adm-profile-mini">
        <div>
            <div class="pm-clock"><?= e(date('h:i A')) ?></div>
            <div class="pm-date"><?= e(date('l, d M Y')) ?></div>
        </div>
        <div class="pm-user">
            <?php $dashMe = current_user(); ?>
            <div class="pm-name"><?= e(($dashMe['fullname'] ?? '') !== '' ? (string) $dashMe['fullname'] : (string) ($dashMe['email'] ?? 'Repdoc Admin')) ?></div>
            <div class="pm-meta">অ্যাডমিন প্যানেল · <a href="profile.php">আমার প্রোফাইল</a></div>
        </div>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-users"/></svg></span>
        <span class="stat-text"><span class="k">Total users</span><span class="v"><?= number_format($stats['users']) ?></span><span class="s"><?= number_format($stats['approved']) ?> active</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-id"/></svg></span>
        <span class="stat-text"><span class="k">Pending approval</span><span class="v"><?= number_format($stats['pending']) ?></span><span class="s"><?= number_format($stats['pendingApps']) ?> entrepreneur apps</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">Active users</span><span class="v"><?= number_format($stats['approved']) ?></span><span class="s">approved accounts</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-wallet"/></svg></span>
        <span class="stat-text"><span class="k">Credits in circulation</span><span class="v"><?= number_format($stats['balance']) ?></span><span class="s">across all users</span></span>
    </div>
</div>

<?php endif; ?>

<?php if ($attention): ?>
<section class="attn-section" aria-label="মনোযোগ দরকার">
    <div class="ld-section-head">
        <h2 class="ld-section-title">মনোযোগ দরকার</h2>
        <span class="ld-section-count"><?= count($attention) ?></span>
    </div>
    <div class="attn-grid">
        <?php foreach ($attention as $attn): ?>
            <a class="attn-card" href="<?= e($attn['href']) ?>">
                <span class="attn-icon" aria-hidden="true"><span class="material-icons"><?= e($attn['icon']) ?></span></span>
                <span class="attn-meta">
                    <span class="attn-value"><?= e($attn['value']) ?></span>
                    <span class="attn-label"><?= e($attn['label']) ?></span>
                </span>
                <span class="material-icons attn-arrow" aria-hidden="true">arrow_forward</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php
$dashSections = [
    ['title' => 'Tools', 'items' => $dashTools],
    ['title' => 'Generators', 'items' => $dashGenerators],
];
?>
<?php foreach ($dashSections as $section): ?>
    <?php if ($section['items']): ?>
    <section class="ld-section" aria-label="<?= e($section['title']) ?>">
        <div class="ld-section-head">
            <h2 class="ld-section-title"><?= e($section['title']) ?></h2>
            <span class="ld-section-count"><?= count($section['items']) ?></span>
        </div>
        <div class="adm-tools-grid">
            <?php foreach ($section['items'] as $tool): ?>
                <?php
                $icon = $dashIcons[(string) ($tool['slug'] ?? '')] ?? 'a-grid';
                $toolStatus = admin_tool_status($tool);
                $toolUrl = (string) ($tool['slug'] ?? '') === 'bdris-tools'
                    ? 'https://tools.repdoc.xyz/tools/bdris-tools/'
                    : (string) $tool['url'];
                $toolBroken = $toolStatus['state'] === 'missing';
                $dashImg = (string) ($tool['slug'] ?? '');
                $dashImg = ($dashImg !== '' && is_file(__DIR__ . '/../src/assets/image/dashboard/' . $dashImg . '.webp')) ? '../src/assets/image/dashboard/' . $dashImg . '.webp' : '';
                ?>
                <?php if ($toolBroken): ?>
                <span class="adm-tool-card is-disabled" aria-disabled="true" title="<?= e($toolStatus['title']) ?>" data-cat="<?= e((string) ($tool['cat'] ?? '')) ?>">
                <?php else: ?>
                <a class="adm-tool-card" href="<?= e($toolUrl) ?>" title="<?= e($toolStatus['title']) ?>" data-cat="<?= e((string) ($tool['cat'] ?? '')) ?>">
                <?php endif; ?>
                    <span class="adm-tool-visual" aria-hidden="true">
                        <span class="adm-tool-dot is-<?= e($toolStatus['state']) ?>"></span>
                        <?php if ($dashImg !== ''): ?>
                            <img src="<?= e($dashImg) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <svg class="wm" viewBox="0 0 24 24"><use href="#<?= e($icon) ?>"/></svg>
                            <span class="tv"><?= e((string) $tool['name']) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="adm-tool-name"><?= e((string) $tool['name']) ?></span>
                    <span class="adm-tool-cat"><?= e((string) ($tool['cat'] ?? '')) ?></span>
                    <?php if ($toolStatus['state'] !== 'ok'): ?>
                    <span class="adm-tool-status is-<?= e($toolStatus['state']) ?>"><?= e($toolStatus['title']) ?></span>
                    <?php endif; ?>
                <?php if ($toolBroken): ?></span><?php else: ?></a><?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
<?php endforeach; ?>

<section class="ld-section" aria-label="My Union">
    <div class="ld-section-head">
        <h2 class="ld-section-title">My Union</h2>
        <span class="ld-section-count">3</span>
    </div>
    <div class="adm-tools-grid adm-tools-grid-3">
        <a class="adm-tool-card" href="my-union-offline-prottoyon.php" data-cat="Union">
            <span class="adm-tool-visual" aria-hidden="true">
                <img src="../src/assets/image/dashboard/offline-prottoyon.webp" alt="" loading="lazy">
            </span>
            <span class="adm-tool-name">Offline Prottoyon</span>
            <span class="adm-tool-cat">অফলাইন প্রত্যয়ন তৈরি ও প্রিন্ট করুন</span>
        </a>
        <a class="adm-tool-card" href="my-union-reports.php" data-cat="Union">
            <span class="adm-tool-visual" aria-hidden="true">
                <img src="../src/assets/image/dashboard/reports-letters.webp" alt="" loading="lazy">
            </span>
            <span class="adm-tool-name">Reports And Letters</span>
            <span class="adm-tool-cat">চিঠি, প্রতিবেদন ও আবেদন তৈরি করুন</span>
        </a>
        <a class="adm-tool-card" href="my-union-lactating.php" data-cat="Union">
            <span class="adm-tool-visual" aria-hidden="true">
                <img src="../src/assets/image/dashboard/maternity-allowance.webp" alt="" loading="lazy">
            </span>
            <span class="adm-tool-name">মাতৃত্বকালীন ভাতা</span>
            <span class="adm-tool-cat">রেজোলিউশন, ফরওয়ার্ডিং ও প্রত্যয়ন একসাথে তৈরি করুন</span>
        </a>
    </div>
</section>

<script>
/* Live clock in the profile mini card (presentation only). */
(function () {
    var el = document.querySelector('.adm-profile-mini .pm-clock');
    if (!el) return;
    function tick() {
        var d = new Date(), h = d.getHours(), m = d.getMinutes();
        var ap = h >= 12 ? 'PM' : 'AM'; h = h % 12 || 12;
        el.textContent = (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ' ' + ap;
    }
    tick();
    setInterval(tick, 20000);
})();
</script>
<?php admin_page_end(); ?>
