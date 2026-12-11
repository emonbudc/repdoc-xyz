<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Ad Assignments.
 *
 * Group 9 admin-theme conversion, 2026-12-11: shared .admin-page-head /
 * .panel / .field / .adm-switch / .admin-table + card-rows /
 * .admin-chip-status / .admin-empty; the create form submits via
 * data-live with the repdoc:live-applied reload listener; no inline
 * styles. Backend logic and queries unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/turnstile.php precedent ('refresh' => true, 'url' => ...).
 * The no-JS path keeps the existing flash + redirect. flash_get()
 * consumes the flash, so it is read only on the live path.
 */
$assignFinish = static function (string $url, array|string|null $field = null): void {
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
$positions = [];
$ads = [];
$assignments = [];

if ($db) {
    try {
        $positions = $db->query('SELECT * FROM ad_positions ORDER BY name ASC')->fetchAll();
        $ads = $db->query('SELECT * FROM ads ORDER BY name ASC')->fetchAll();
        $assignments = $db->query('SELECT aa.*, p.slug AS position_slug, p.name AS position_name, a.name AS ad_name
                                   FROM ad_assignments aa
                                   LEFT JOIN ad_positions p ON p.id = aa.position_id
                                   LEFT JOIN ads a ON a.id = aa.ad_id
                                   ORDER BY aa.id DESC')->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
        $assignFinish('ad-assignments.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save-assignment') {
        $id = max(0, (int) ($_POST['id'] ?? 0));
        $adId = max(0, (int) ($_POST['ad_id'] ?? 0));
        $positionId = max(0, (int) ($_POST['position_id'] ?? 0));
        $pageSlug = trim((string) ($_POST['page_slug'] ?? 'all')) !== '' ? trim((string) $_POST['page_slug']) : 'all';
        $deviceType = in_array((string) ($_POST['device_type'] ?? 'all'), ['all', 'desktop', 'mobile'], true) ? (string) $_POST['device_type'] : 'all';
        $enabled = isset($_POST['is_enabled']) ? 1 : 0;
        $priority = max(1, min(100, (int) ($_POST['priority'] ?? 10)));
        $weight = max(1, min(100, (int) ($_POST['rotation_weight'] ?? 10)));
        $start = trim((string) ($_POST['start_date'] ?? ''));
        $end = trim((string) ($_POST['end_date'] ?? ''));

        if ($adId < 1 || $positionId < 1) {
            $fieldErrors = [];
            if ($adId < 1) $fieldErrors['ad_id'] = 'বিজ্ঞাপন বেছে নিন।';
            if ($positionId < 1) $fieldErrors['position_id'] = 'প্লেসমেন্ট বেছে নিন।';
            flash_set('error', 'বিজ্ঞাপন ও প্লেসমেন্ট দুটোই বেছে নিন।');
            $assignFinish('ad-assignments.php', $fieldErrors);
        }

        if ($id > 0) {
            $st = $db->prepare('UPDATE ad_assignments SET ad_id = ?, position_id = ?, page_slug = ?, device_type = ?, is_enabled = ?, priority = ?, rotation_weight = ?, start_date = ?, end_date = ? WHERE id = ?');
            $st->execute([$adId, $positionId, $pageSlug, $deviceType, $enabled, $priority, $weight, $start !== '' ? $start : null, $end !== '' ? $end : null, $id]);
            flash_set('ok', 'অ্যাসাইনমেন্ট হালনাগাদ হয়েছে।');
        } else {
            $st = $db->prepare('INSERT INTO ad_assignments (ad_id, position_id, page_slug, device_type, is_enabled, priority, rotation_weight, start_date, end_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$adId, $positionId, $pageSlug, $deviceType, $enabled, $priority, $weight, $start !== '' ? $start : null, $end !== '' ? $end : null, date('Y-m-d H:i:s')]);
            flash_set('ok', 'অ্যাসাইনমেন্ট তৈরি হয়েছে।');
        }
        $assignFinish('ad-assignments.php');
    }

    if ($action === 'delete-assignment') {
        $id = max(0, (int) ($_POST['id'] ?? 0));
        if ($id > 0) {
            $st = $db->prepare('DELETE FROM ad_assignments WHERE id = ?');
            $st->execute([$id]);
            flash_set('ok', 'অ্যাসাইনমেন্ট মুছে ফেলা হয়েছে।');
        }
        $assignFinish('ad-assignments.php');
    }
}

admin_page_start('বিজ্ঞাপন অ্যাসাইনমেন্ট', 'ad-assignments.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">বিজ্ঞাপন</p>
        <h1 class="admin-title">বিজ্ঞাপন অ্যাসাইনমেন্ট</h1>
        <p class="admin-sub">বিজ্ঞাপনকে প্লেসমেন্টের সঙ্গে যুক্ত করুন ও কোথায় দেখাবে তা নিয়ন্ত্রণ করুন।</p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেস সংযোগ পাওয়া যাচ্ছে না।</div>
<?php else: ?>

<form class="panel" id="assign-form" method="post" action="ad-assignments.php" data-live>
    <div class="panel-head">নতুন অ্যাসাইনমেন্ট</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save-assignment">

        <div class="field-row">
            <div class="field">
                <label for="ad-id">বিজ্ঞাপন</label>
                <select id="ad-id" name="ad_id" required>
                    <option value="">বিজ্ঞাপন বেছে নিন</option>
                    <?php foreach ($ads as $ad): ?>
                        <option value="<?= (int) $ad['id'] ?>"><?= e((string) $ad['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="position-id">প্লেসমেন্ট</label>
                <select id="position-id" name="position_id" required>
                    <option value="">প্লেসমেন্ট বেছে নিন</option>
                    <?php foreach ($positions as $pos): ?>
                        <option value="<?= (int) $pos['id'] ?>"><?= e((string) $pos['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="page-slug">পেজ স্লাগ</label>
                <input id="page-slug" type="text" name="page_slug" value="all" placeholder="all অথবা home">
            </div>
            <div class="field">
                <label for="device-type">ডিভাইস</label>
                <select id="device-type" name="device_type">
                    <option value="all">সব</option>
                    <option value="desktop">ডেস্কটপ</option>
                    <option value="mobile">মোবাইল</option>
                </select>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="priority">অগ্রাধিকার</label>
                <input id="priority" type="number" name="priority" min="1" max="100" value="10">
            </div>
            <div class="field">
                <label for="rotation-weight">রোটেশন ওজন</label>
                <input id="rotation-weight" type="number" name="rotation_weight" min="1" max="100" value="10">
            </div>
            <div class="field">
                <label for="is-enabled">চালু</label>
                <span class="adm-switch"><input id="is-enabled" type="checkbox" name="is_enabled" value="1" checked><span class="track" aria-hidden="true"></span></span>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="start-date">শুরুর তারিখ</label>
                <input id="start-date" type="datetime-local" name="start_date">
            </div>
            <div class="field">
                <label for="end-date">শেষের তারিখ</label>
                <input id="end-date" type="datetime-local" name="end_date">
            </div>
        </div>

        <div class="ad-form-actions">
            <button type="submit" class="btn btn-primary">অ্যাসাইনমেন্ট সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">সব অ্যাসাইনমেন্ট</div>
    <div class="panel-body">
        <?php if (empty($assignments)): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">link</span></div>
                <div class="ae-title">এখনো কোনো অ্যাসাইনমেন্ট নেই</div>
                <div class="ae-text">উপরের ফর্ম দিয়ে বিজ্ঞাপনকে প্লেসমেন্টের সঙ্গে যুক্ত করুন।</div>
                <a class="btn btn-primary btn-sm" href="#assign-form">প্রথম অ্যাসাইনমেন্ট তৈরি করুন</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead>
                        <tr>
                            <th>বিজ্ঞাপন</th>
                            <th>প্লেসমেন্ট</th>
                            <th>পেজ</th>
                            <th>ডিভাইস</th>
                            <th>অবস্থা</th>
                            <th>অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $row): ?>
                            <tr>
                                <td class="admin-cell-title"><span class="cell-name"><?= e((string) ($row['ad_name'] ?? '—')) ?></span></td>
                                <td data-label="প্লেসমেন্ট"><span class="cell-sub"><?= e((string) ($row['position_name'] ?? $row['position_slug'] ?? '—')) ?></span></td>
                                <td data-label="পেজ"><span class="admin-chip-status is-muted"><?= e(($row['page_slug'] ?? 'all') === 'all' ? 'সব পেজ' : (string) $row['page_slug']) ?></span></td>
                                <td data-label="ডিভাইস"><span class="admin-chip-status is-muted"><?= e(['all' => 'সব ডিভাইস', 'desktop' => 'ডেস্কটপ', 'mobile' => 'মোবাইল'][(string) ($row['device_type'] ?? 'all')] ?? (string) $row['device_type']) ?></span></td>
                                <td data-label="অবস্থা"><span class="admin-chip-status <?= ((int) $row['is_enabled']) === 1 ? 'is-approved' : 'is-muted' ?>"><?= ((int) $row['is_enabled']) === 1 ? 'চালু' : 'বন্ধ' ?></span></td>
                                <td class="admin-actions">
                                    <span class="admin-row-actions">
                                        <form method="post" action="ad-assignments.php" data-live data-confirm="«<?= e((string) ($row['ad_name'] ?? '—')) ?>» বিজ্ঞাপনের এই অ্যাসাইনমেন্টটি মুছে ফেলবেন?" data-confirm-danger>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete-assignment">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">মুছুন</button>
                                        </form>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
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

<?php admin_page_end(); ?>
