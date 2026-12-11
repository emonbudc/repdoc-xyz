<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Advanced Ad Settings.
 *
 * Group 9 admin-theme conversion, 2026-12-11: shared .admin-page-head /
 * .panel / .field / .adm-switch-row / .ad-form-actions; the form
 * submits via data-live with the repdoc:live-applied reload listener;
 * no inline styles. Backend logic and queries unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

/**
 * Live (Ajax) finish for the data-live form: JSON + page refresh,
 * following the admin/turnstile.php precedent ('refresh' => true,
 * 'url' => ...). The no-JS path keeps the existing flash + redirect.
 * flash_get() consumes the flash, so it is read only on the live path.
 */
$settingsFinish = static function (string $url): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        admin_live_json([
            'ok'      => $flash !== null && $type !== 'error',
            'type'       => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url'     => $url,
        ]);
    }
    redirect($url);
};

$db = repdoc_db();
$settings = [];

if ($db) {
    try {
        $st = $db->query('SELECT setting_key, setting_value FROM ad_settings ORDER BY setting_key ASC');
        foreach ($st->fetchAll() as $row) {
            $settings[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
    } catch (Throwable $e) {
        $db = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch.');
        $settingsFinish('ad-settings.php');
    }

    $keys = ['default_rotation_mode', 'allow_popunder', 'ads_debug_mode'];
    foreach ($keys as $key) {
        $val = isset($_POST[$key]) ? '1' : '0';
        if ($key === 'default_rotation_mode') {
            $val = in_array((string) ($_POST[$key] ?? 'weighted'), ['weighted', 'priority', 'random'], true) ? (string) $_POST[$key] : 'weighted';
        }
        $check = $db->prepare('SELECT 1 FROM ad_settings WHERE setting_key = ? LIMIT 1');
        $check->execute([$key]);
        if ($check->fetch()) {
            $save = $db->prepare('UPDATE ad_settings SET setting_value = ? WHERE setting_key = ?');
            $save->execute([$val, $key]);
        } else {
            $save = $db->prepare('INSERT INTO ad_settings (setting_key, setting_value) VALUES (?, ?)');
            $save->execute([$key, $val]);
        }
    }

    flash_set('ok', 'Ad settings updated.');
    $settingsFinish('ad-settings.php');
}

admin_page_start('Advanced Ad Settings', 'ad-settings.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">Monetization</p>
        <h1 class="admin-title">Advanced Ad Settings</h1>
        <p class="admin-sub">Rotation and popunder rules. The site-wide on/off switch lives in Ad Manager.</p>
    </div>
    <div class="ad-head-actions">
        <a class="btn btn-secondary btn-sm" href="ads.php">Back to Ad Manager</a>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">Database connection unavailable.</div>
<?php else: ?>

<form class="panel" method="post" action="ad-settings.php" data-live>
    <div class="panel-head">Advanced configuration</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <div class="field-row">
            <label class="field adm-switch-row">
                <span class="adm-switch"><input type="checkbox" name="allow_popunder" value="1" <?= ((string) ($settings['allow_popunder'] ?? '0')) === '1' ? 'checked' : '' ?>><span class="track" aria-hidden="true"></span></span>
                <span class="adm-switch-text">Allow popunder ads</span>
            </label>
            <label class="field adm-switch-row">
                <span class="adm-switch"><input type="checkbox" name="ads_debug_mode" value="1" <?= ((string) ($settings['ads_debug_mode'] ?? '0')) === '1' ? 'checked' : '' ?>><span class="track" aria-hidden="true"></span></span>
                <span class="adm-switch-text">Debug mode active</span>
            </label>
        </div>

        <div class="field">
            <label for="default_rotation_mode">Default rotation mode</label>
            <select id="default_rotation_mode" name="default_rotation_mode">
                <option value="weighted" <?= ((string) ($settings['default_rotation_mode'] ?? 'weighted')) === 'weighted' ? 'selected' : '' ?>>Weighted rotation</option>
                <option value="priority" <?= ((string) ($settings['default_rotation_mode'] ?? 'weighted')) === 'priority' ? 'selected' : '' ?>>Priority order</option>
                <option value="random" <?= ((string) ($settings['default_rotation_mode'] ?? 'weighted')) === 'random' ? 'selected' : '' ?>>Random</option>
            </select>
        </div>

        <div class="ad-form-actions">
            <button type="submit" class="btn btn-primary">Save settings</button>
        </div>
    </div>
</form>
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
