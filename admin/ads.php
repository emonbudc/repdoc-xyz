<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Ad Manager.
 *
 * Group 9 admin-theme conversion, 2026-12-11: shared .admin-page-head /
 * .panel / .field / .adm-switch / .admin-chip-status / .admin-empty;
 * all submits via data-live with the repdoc:live-applied reload
 * listener; no inline styles. Backend logic, queries and the Round 6
 * first-spot preselect are unchanged. The proportional demo-shape
 * sizes had no shared-class equivalent (admin-ads.css is out of scope
 * for this group), so each shape is now a kind-coloured label chip
 * carrying the size text — see the report.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/ad-catalog.php';

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/turnstile.php precedent ('refresh' => true, 'url' => ...).
 * The no-JS path keeps the existing flash + redirect. flash_get()
 * consumes the flash, so it is read only on the live path.
 */
$adsFinish = static function (string $url, array|string|null $field = null): void {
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

$db = repdoc_db();
$editId = isset($_GET['edit']) ? max(0, (int) $_GET['edit']) : 0;
$editAd = null;
$positions = [];
$ads = [];
$selectedPosition = trim((string) ($_GET['position'] ?? ''));
$globalEnabled = repdoc_ads_enabled();

if ($db) {
    try {
        $positions = $db->query('SELECT * FROM ad_positions WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
        $ads = $db->query('SELECT a.*, p.slug AS position_slug, p.name AS position_name,
                                  aa.page_slug, aa.device_type, aa.id AS assignment_id
                           FROM ads a
                           LEFT JOIN ad_assignments aa ON aa.id = (
                               SELECT x.id FROM ad_assignments x WHERE x.ad_id = a.id ORDER BY x.id DESC LIMIT 1
                           )
                           LEFT JOIN ad_positions p ON p.id = aa.position_id
                           ORDER BY a.id DESC')->fetchAll();

        if ($editId > 0) {
            $st = $db->prepare('SELECT * FROM ads WHERE id = ? LIMIT 1');
            $st->execute([$editId]);
            $editAd = $st->fetch();
            if ($editAd) {
                $assignment = $db->prepare('SELECT aa.*, p.slug AS position_slug
                                            FROM ad_assignments aa
                                            LEFT JOIN ad_positions p ON p.id = aa.position_id
                                            WHERE aa.ad_id = ?
                                            ORDER BY aa.id DESC
                                            LIMIT 1');
                $assignment->execute([$editId]);
                $editAssignment = $assignment->fetch();
                if ($editAssignment) {
                    $editAd['position_slug'] = (string) ($editAssignment['position_slug'] ?? '');
                    $editAd['page_slug'] = (string) ($editAssignment['page_slug'] ?? 'all');
                    $editAd['device_type'] = (string) ($editAssignment['device_type'] ?? 'all');
                    $editAd['assignment_id'] = (int) $editAssignment['id'];
                }
                $selectedPosition = (string) ($editAd['position_slug'] ?? '');
            }
        }
    } catch (Throwable $e) {
        $db = null;
    }
}

/* Round 6: preselect the first active spot when no valid position was
   chosen (no ?position= and not editing an ad). A radio group with
   nothing selected never shows the selected-dot state and fails the
   required validation until a spot is picked by hand. */
if ($positions) {
    $positionSlugs = array_map(static fn($p) => (string) $p['slug'], $positions);
    if (!in_array($selectedPosition, $positionSlugs, true)) {
        $selectedPosition = $positionSlugs[0];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
        $adsFinish('ads.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save-settings') {
        $enabled = isset($_POST['ads_enabled']) ? '1' : '0';
        $check = $db->prepare('SELECT 1 FROM ad_settings WHERE setting_key = ? LIMIT 1');
        $check->execute(['ads_enabled']);
        if ($check->fetch()) {
            $save = $db->prepare('UPDATE ad_settings SET setting_value = ? WHERE setting_key = ?');
            $save->execute([$enabled, 'ads_enabled']);
        } else {
            $save = $db->prepare('INSERT INTO ad_settings (setting_key, setting_value) VALUES (?, ?)');
            $save->execute(['ads_enabled', $enabled]);
        }
        flash_set('ok', $enabled === '1' ? 'সাইটের বিজ্ঞাপন চালু হয়েছে।' : 'সাইটের বিজ্ঞাপন বন্ধ হয়েছে।');
        $adsFinish('ads.php');
    }

    if ($action === 'save-ad') {
        $adId = isset($_POST['ad_id']) ? max(0, (int) $_POST['ad_id']) : 0;
        $name = trim((string) ($_POST['name'] ?? ''));
        $code = (string) ($_POST['code'] ?? '');
        $status = isset($_POST['is_live']) ? 'active' : 'paused';
        $startDate = trim((string) ($_POST['start_date'] ?? ''));
        $endDate = trim((string) ($_POST['end_date'] ?? ''));
        $priority = max(1, min(100, (int) ($_POST['priority'] ?? 10)));
        $rotationWeight = max(1, min(100, (int) ($_POST['rotation_weight'] ?? 10)));
        $deviceTarget = in_array((string) ($_POST['device_target'] ?? 'all'), ['all', 'desktop', 'mobile'], true)
            ? (string) $_POST['device_target']
            : 'all';
        $positionSlug = trim((string) ($_POST['position_slug'] ?? ''));
        $pageSlug = trim((string) ($_POST['page_slug'] ?? 'all')) !== '' ? trim((string) $_POST['page_slug']) : 'all';
        $type = repdoc_ad_type_for_slug($positionSlug);

        if ($name === '' || $code === '' || $positionSlug === '') {
            $fieldErrors = [];
            if ($positionSlug === '') $fieldErrors['position_slug'] = 'প্লেসমেন্ট বেছে নিন।';
            if ($name === '') $fieldErrors['name'] = 'বিজ্ঞাপনের নাম দিন।';
            if ($code === '') $fieldErrors['code'] = 'বিজ্ঞাপনের কোড বসান।';
            flash_set('error', 'নাম ও বিজ্ঞাপনের কোড দিন এবং প্লেসমেন্ট বেছে নিন।');
            $adsFinish('ads.php' . ($adId > 0 ? '?edit=' . $adId : ''), $fieldErrors);
        }

        $posCheck = $db->prepare('SELECT id FROM ad_positions WHERE slug = ? LIMIT 1');
        $posCheck->execute([$positionSlug]);
        $positionId = $posCheck->fetchColumn();
        if ($positionId === false || $positionId === null || $positionId === '') {
            flash_set('error', 'ওই প্লেসমেন্টটি আর নেই — অন্য একটি বেছে নিন।');
            $adsFinish('ads.php' . ($adId > 0 ? '?edit=' . $adId : ''), 'position_slug');
        }

        if ($adId > 0) {
            $st = $db->prepare('UPDATE ads SET name = ?, type = ?, code = ?, status = ?, start_date = ?, end_date = ?, priority = ?, rotation_weight = ?, device_target = ?, is_active = 1, updated_at = ? WHERE id = ?');
            $st->execute([$name, $type, $code, $status, $startDate !== '' ? $startDate : null, $endDate !== '' ? $endDate : null, $priority, $rotationWeight, $deviceTarget, date('Y-m-d H:i:s'), $adId]);
            $targetId = $adId;
        } else {
            $st = $db->prepare('INSERT INTO ads (name, type, code, status, start_date, end_date, priority, rotation_weight, device_target, is_active, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?, ?)');
            $st->execute([$name, $type, $code, $status, $startDate !== '' ? $startDate : null, $endDate !== '' ? $endDate : null, $priority, $rotationWeight, $deviceTarget, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
            $targetId = (int) $db->lastInsertId();
        }

        $assignmentId = 0;
        if ($adId > 0) {
            $latest = $db->prepare('SELECT id FROM ad_assignments WHERE ad_id = ? ORDER BY id DESC LIMIT 1');
            $latest->execute([$targetId]);
            $assignmentId = (int) ($latest->fetchColumn() ?: 0);
        }

        if ($assignmentId > 0) {
            $updAssign = $db->prepare('UPDATE ad_assignments SET position_id = ?, page_slug = ?, device_type = ?, priority = ?, rotation_weight = ?, start_date = ?, end_date = ?, is_enabled = 1 WHERE id = ?');
            $updAssign->execute([(int) $positionId, $pageSlug, $deviceTarget, $priority, $rotationWeight, $startDate !== '' ? $startDate : null, $endDate !== '' ? $endDate : null, $assignmentId]);
        } else {
            $insAssign = $db->prepare('INSERT INTO ad_assignments (ad_id, position_id, page_slug, device_type, is_enabled, priority, rotation_weight, start_date, end_date, created_at) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?, ?)');
            $insAssign->execute([$targetId, (int) $positionId, $pageSlug, $deviceTarget, $priority, $rotationWeight, $startDate !== '' ? $startDate : null, $endDate !== '' ? $endDate : null, date('Y-m-d H:i:s')]);
        }

        flash_set('ok', $adId > 0 ? 'বিজ্ঞাপন হালনাগাদ হয়েছে।' : 'বিজ্ঞাপন তৈরি করে বসানো হয়েছে।');
        $adsFinish('ads.php');
    }

    if ($action === 'delete-ad') {
        $adId = max(0, (int) ($_POST['ad_id'] ?? 0));
        if ($adId > 0) {
            $st = $db->prepare('DELETE FROM ads WHERE id = ?');
            $st->execute([$adId]);
            flash_set('ok', 'বিজ্ঞাপন সরানো হয়েছে।');
        }
        $adsFinish('ads.php');
    }

    if ($action === 'toggle-ad') {
        $adId = max(0, (int) ($_POST['ad_id'] ?? 0));
        if ($adId > 0) {
            $st = $db->prepare('SELECT status, is_active FROM ads WHERE id = ? LIMIT 1');
            $st->execute([$adId]);
            $row = $st->fetch();
            if ($row) {
                $isLive = (int) $row['is_active'] === 1 && (string) $row['status'] === 'active';
                $upd = $db->prepare('UPDATE ads SET status = ?, is_active = 1, updated_at = ? WHERE id = ?');
                $upd->execute([$isLive ? 'paused' : 'active', date('Y-m-d H:i:s'), $adId]);
                flash_set('ok', $isLive ? 'বিজ্ঞাপন থামানো হয়েছে।' : 'বিজ্ঞাপন লাইভ হয়েছে।');
            }
        }
        $adsFinish('ads.php');
    }
}

$liveCount = 0;
foreach ($ads as $adRow) {
    if ((int) $adRow['is_active'] === 1 && (string) $adRow['status'] === 'active') {
        $liveCount++;
    }
}

$pageLabels = [
    'all' => 'সব পেজ',
    'home' => 'হোমপেজ',
    'birth' => 'জন্ম ফর্ম',
    'death' => 'মৃত্যু ফর্ম',
    'nid' => 'NID ফর্ম',
    'smartnid' => 'স্মার্ট NID ফর্ম',
];
$deviceLabels = ['all' => 'সব ডিভাইস', 'desktop' => 'ডেস্কটপ', 'mobile' => 'মোবাইল'];
$currentPage = (string) ($editAd['page_slug'] ?? 'all');
if (!isset($pageLabels[$currentPage])) {
    $pageLabels[$currentPage] = $currentPage;
}

admin_page_start('বিজ্ঞাপন ব্যবস্থাপনা', 'ads.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">বিজ্ঞাপন</p>
        <h1 class="admin-title">বিজ্ঞাপন ব্যবস্থাপনা</h1>
        <p class="admin-sub">উদাহরণ থেকে জায়গা বেছে নিন, Adsterra কোড বসান, সেভ করুন। স্লাগ বা আলাদা সেটআপ লাগবে না।</p>
    </div>
    <div class="ad-head-actions">
        <a class="btn btn-secondary btn-sm" href="ad-positions.php">প্লেসমেন্টের উদাহরণ</a>
        <a class="btn btn-secondary btn-sm" href="ad-logs.php">লগ</a>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেসে সংযোগ করা যায়নি।</div>
<?php else: ?>

<form class="ad-global-bar" method="post" action="ads.php" data-live>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save-settings">
    <label class="ad-switch" for="adsEnabled">
        <input id="adsEnabled" type="checkbox" name="ads_enabled" value="1" <?= $globalEnabled ? 'checked' : '' ?>>
        <span class="ad-switch-track" aria-hidden="true"></span>
        <span class="ad-switch-copy">
            <strong id="adsSwitchTitle"><?= $globalEnabled ? 'সাইটের বিজ্ঞাপন চালু আছে' : 'সাইটের বিজ্ঞাপন বন্ধ আছে' ?></strong>
            <small id="adsSwitchSub"><?= $globalEnabled ? 'প্রতিটি লাইভ প্লেসমেন্ট দেখাতে পারবে।' : 'আবার চালু না করা পর্যন্ত সব প্লেসমেন্ট লুকানো থাকবে।' ?></small>
        </span>
    </label>
    <div class="ad-global-actions">
        <button class="btn btn-primary btn-sm" type="submit">সুইচ সেভ করুন</button>
        <a href="ad-settings.php">আরও সেটিংস</a>
    </div>
</form>

<form class="panel ad-builder" id="ad-builder" method="post" action="ads.php" data-live>
    <div class="panel-head">
        <span><?= $editAd ? 'বিজ্ঞাপন এডিট করুন' : 'বিজ্ঞাপন যোগ করুন' ?></span>
        <span class="count">২টি সহজ ধাপ</span>
    </div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save-ad">
        <?php if ($editAd): ?>
            <input type="hidden" name="ad_id" value="<?= (int) $editAd['id'] ?>">
        <?php endif; ?>

        <section class="ad-step">
            <div class="ad-step-head">
                <span class="ad-step-num">1</span>
                <div>
                    <h2>জায়গা বেছে নিন</h2>
                    <p>প্রতিটি কার্ড আসল উদাহরণ। Adsterra-তে তৈরি বিজ্ঞাপনের সাইজের সঙ্গে মেলে এমনটি বেছে নিন।</p>
                </div>
            </div>

            <?php if (empty($positions)): ?>
                <div class="alert alert-warning" role="status">কোনো প্লেসমেন্ট পাওয়া যায়নি। আগে <a href="ad-positions.php">প্লেসমেন্ট তৈরি বা ফিরিয়ে আনুন</a>।</div>
            <?php else: ?>
                <div class="ad-spot-grid">
                    <?php foreach ($positions as $pos): ?>
                        <?php
                        $slug = (string) $pos['slug'];
                        $info = repdoc_ad_example($slug, (string) $pos['name'], (string) ($pos['description'] ?? ''));
                        $checked = $slug === $selectedPosition;
                        ?>
                        <label class="ad-spot">
                            <input type="radio" name="position_slug" value="<?= e($slug) ?>" data-ad-name="<?= e((string) $info['label']) ?>" <?= $checked ? 'checked' : '' ?> required>
                            <span class="ad-spot-radio" aria-hidden="true"></span>
                            <span class="ad-spot-demo" aria-hidden="true">
                                <span class="ad-demo-shape is-<?= e((string) $info['kind']) ?>"><span class="ad-demo-text"><?= e((string) $info['size']) ?></span></span>
                            </span>
                            <span class="ad-spot-copy">
                                <strong><?= e((string) $info['label']) ?></strong>
                                <span><?= e((string) $info['size']) ?></span>
                                <small><?= e((string) $info['where']) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="ad-step">
            <div class="ad-step-head">
                <span class="ad-step-num">2</span>
                <div>
                    <h2>বিজ্ঞাপনের কোড বসান</h2>
                    <p>Adsterra-তে বিজ্ঞাপন ইউনিট খুলে “Get code” বেছে নিন, তারপর পুরো স্ক্রিপ্টটি এখানে বসান।</p>
                </div>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="ad-name">বিজ্ঞাপনের নাম</label>
                    <input id="ad-name" name="name" type="text" value="<?= e((string) ($editAd['name'] ?? '')) ?>" placeholder="যেমন: হোমপেজের উপরের ব্যানার" required>
                </div>
                <div class="field">
                    <label for="device-target">কোথায় দেখাবে</label>
                    <select id="device-target" name="device_target">
                        <option value="all" <?= (($editAd['device_target'] ?? 'all') === 'all') ? 'selected' : '' ?>>সব ডিভাইস</option>
                        <option value="desktop" <?= (($editAd['device_target'] ?? 'all') === 'desktop') ? 'selected' : '' ?>>শুধু ডেস্কটপ</option>
                        <option value="mobile" <?= (($editAd['device_target'] ?? 'all') === 'mobile') ? 'selected' : '' ?>>শুধু মোবাইল</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="ad-code">বিজ্ঞাপনের কোড</label>
                <textarea id="ad-code" name="code" rows="8" placeholder="স্ক্রিপ্ট ট্যাগসহ পুরো Adsterra কোডটি এখানে বসান।" required><?= e((string) ($editAd['code'] ?? '')) ?></textarea>
                <p class="ad-hint">টিপস: Adsterra যা দেয় সবটাই কপি করুন। শুধু URL বসাবেন না।</p>
                <details class="ad-help">
                    <summary>কী বসাবেন তার উদাহরণ দেখুন</summary>
                    <pre>&lt;script type="text/javascript"&gt;
  atOptions = {
    'key' : 'YOUR_ADSTERRA_KEY',
    'format' : 'iframe',
    'height' : 90,
    'width' : 728,
    'params' : {}
  };
&lt;/script&gt;
&lt;script src="//www.highperformanceformat.com/YOUR_ADSTERRA_KEY/invoke.js"&gt;&lt;/script&gt;</pre>
                </details>
            </div>

            <label class="ad-live-toggle">
                <span class="adm-switch"><input type="checkbox" name="is_live" value="1" <?= (!$editAd || (string) ($editAd['status'] ?? 'active') === 'active') ? 'checked' : '' ?>><span class="track" aria-hidden="true"></span></span>
                <span>
                    <strong>এই বিজ্ঞাপনটি দেখানো শুরু করুন</strong>
                    <small>থামানো অবস্থায় সেভ করতে টিক তুলে দিন।</small>
                </span>
            </label>

            <details class="ad-advanced">
                <summary>উন্নত অপশন</summary>
                <div class="field-row">
                    <div class="field">
                        <label for="page-slug">কোন পেজে দেখাবে</label>
                        <select id="page-slug" name="page_slug">
                            <?php foreach ($pageLabels as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= (($editAd['page_slug'] ?? 'all') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="priority">অগ্রাধিকার</label>
                        <input id="priority" name="priority" type="number" min="1" max="100" value="<?= (int) ($editAd['priority'] ?? 10) ?>">
                    </div>
                    <div class="field">
                        <label for="rotation-weight">রোটেশন ওজন</label>
                        <input id="rotation-weight" name="rotation_weight" type="number" min="1" max="100" value="<?= (int) ($editAd['rotation_weight'] ?? 10) ?>">
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="start-date">শুরুর তারিখ</label>
                        <input id="start-date" name="start_date" type="datetime-local" value="<?= e(($editAd['start_date'] ?? '') !== '' ? date('Y-m-d\TH:i', strtotime((string) ($editAd['start_date'] ?? ''))) : '') ?>">
                    </div>
                    <div class="field">
                        <label for="end-date">শেষের তারিখ</label>
                        <input id="end-date" name="end_date" type="datetime-local" value="<?= e(($editAd['end_date'] ?? '') !== '' ? date('Y-m-d\TH:i', strtotime((string) ($editAd['end_date'] ?? ''))) : '') ?>">
                    </div>
                </div>
            </details>

            <div class="ad-form-actions">
                <button class="btn btn-primary" type="submit"><?= $editAd ? 'বিজ্ঞাপন হালনাগাদ করুন' : 'বিজ্ঞাপন সেভ করুন' ?></button>
                <?php if ($editAd): ?>
                    <a class="btn btn-secondary" href="ads.php">এডিট বাতিল</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</form>

<div class="panel ad-list-panel">
    <div class="panel-head">
        <span>আপনার বিজ্ঞাপন</span>
        <span class="count">মোট <?= count($ads) ?>টি · <?= (int) $liveCount ?>টি লাইভ</span>
    </div>
    <div class="panel-body">
        <?php if (empty($ads)): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">ads_click</span></div>
                <div class="ae-title">এখনো কোনো বিজ্ঞাপন নেই</div>
                <div class="ae-text">উপরের ফর্ম দিয়ে প্রথম Adsterra ব্যানার যোগ করুন।</div>
                <a class="btn btn-primary btn-sm" href="#ad-builder">প্রথম বিজ্ঞাপন যোগ করুন</a>
            </div>
        <?php else: ?>
            <div class="ad-live-grid">
                <?php foreach ($ads as $row): ?>
                    <?php
                    $slug = (string) ($row['position_slug'] ?? '');
                    $info = $slug !== '' ? repdoc_ad_example($slug, (string) ($row['position_name'] ?? '')) : ['label' => 'প্লেসমেন্ট নেই', 'size' => '—'];
                    $isLive = (int) $row['is_active'] === 1 && (string) $row['status'] === 'active';
                    $page = (string) ($row['page_slug'] ?? 'all');
                    $device = (string) ($row['device_type'] ?? 'all');
                    ?>
                    <article class="ad-live-card<?= $isLive ? '' : ' is-paused' ?>">
                        <div class="ad-live-top">
                            <span class="admin-chip-status <?= $isLive ? 'is-approved' : 'is-pending' ?>"><?= $isLive ? 'লাইভ' : 'থামানো' ?></span>
                            <span class="ad-live-size"><?= e((string) $info['size']) ?></span>
                        </div>
                        <h3><?= e((string) $row['name']) ?></h3>
                        <p><?= e((string) $info['label']) ?> · <?= e($pageLabels[$page] ?? $page) ?> · <?= e($deviceLabels[$device] ?? $device) ?></p>
                        <div class="ad-live-actions">
                            <a class="btn btn-secondary btn-sm" href="ads.php?edit=<?= (int) $row['id'] ?>">এডিট</a>
                            <form method="post" action="ads.php" data-live>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle-ad">
                                <input type="hidden" name="ad_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= $isLive ? 'btn-secondary' : 'btn-primary' ?>"><?= $isLive ? 'থামান' : 'লাইভ করুন' ?></button>
                            </form>
                            <form method="post" action="ads.php" data-live data-confirm="«<?= e((string) $row['name']) ?>» বিজ্ঞাপনটি মুছে ফেলবেন?" data-confirm-danger>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete-ad">
                                <input type="hidden" name="ad_id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">মুছুন</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var enabled = document.getElementById('adsEnabled');
    var title = document.getElementById('adsSwitchTitle');
    var sub = document.getElementById('adsSwitchSub');
    if (enabled && title && sub) {
        enabled.addEventListener('change', function () {
            title.textContent = enabled.checked ? 'সাইটের বিজ্ঞাপন চালু আছে' : 'সাইটের বিজ্ঞাপন বন্ধ আছে';
            sub.textContent = enabled.checked ? 'প্রতিটি লাইভ প্লেসমেন্ট দেখাতে পারবে।' : 'আবার চালু না করা পর্যন্ত সব প্লেসমেন্ট লুকানো থাকবে।';
        });
    }

    var nameInput = document.getElementById('ad-name');
    var spots = document.querySelectorAll('.ad-spot input[type="radio"]');
    function syncSpotSelection() {
        var labels = document.querySelectorAll('.ad-spot');
        for (var j = 0; j < labels.length; j++) {
            var field = labels[j].querySelector('input[type="radio"]');
            labels[j].classList.toggle('is-selected', !!(field && field.checked));
        }
    }
    for (var i = 0; i < spots.length; i++) {
        spots[i].addEventListener('change', function () {
            if (nameInput && nameInput.value.trim() === '') {
                nameInput.value = this.getAttribute('data-ad-name') || '';
            }
            syncSpotSelection();
        });
    }
    syncSpotSelection();

    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/documents.php — the shell handler itself
       does not act on res.refresh, so the page listens for
       repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>

<?php endif; ?>

<?php admin_page_end(); ?>
