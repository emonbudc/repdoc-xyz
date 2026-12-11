<?php
declare(strict_types=1);

/**
 * Repdoc — admin: entrepreneur panel marquee.
 *
 * One announcement bar shown under the UDC panel header. Text, optional
 * link, scroll speed and the enabled switch all live here.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .dash-grid /
 * .field / .field-row / .adm-switch-row / .admin-row-actions / .admin-empty;
 * the preview marquee keeps the shared .panel-marquee markup but its
 * saved scroll speed is no longer applied here (the inline duration var
 * was removed with the page style block, so the preview runs at the
 * shared 30s default); the form submits via data-live with the
 * repdoc:live-applied reload listener; no inline styles, no own style
 * block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/panel_marquee.php';


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$mqFinish = static function (string $url, array|string|null $field = null): void {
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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'সেশন শেষ হয়ে গেছে — আবার চেষ্টা করুন।');
        $mqFinish('panel-marquee.php');
    }

    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'reset') {
        $result = repdoc_marquee_save(repdoc_marquee_defaults());
        flash_set($result['ok'] ? 'ok' : 'error', $result['ok']
            ? 'মার্কি সেটিংস রিসেট হয়েছে।'
            : 'love/panel_marquee.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
        $mqFinish('panel-marquee.php');
    }

    $text    = (string) ($_POST['text'] ?? '');
    $enabled = !empty($_POST['enabled']);
    $result  = repdoc_marquee_save([
        'enabled'    => $enabled,
        'text'       => $text,
        'link'       => (string) ($_POST['link'] ?? ''),
        'link_label' => (string) ($_POST['link_label'] ?? ''),
        'speed'      => (string) ($_POST['speed'] ?? '30'),
    ]);

    if (!$result['ok']) {
        flash_set('error', 'love/panel_marquee.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
    } elseif ($enabled && !$result['enabled']) {
        flash_set('warn', 'মেসেজ খালি থাকায় মার্কি চালু করা হয়নি — টেক্সট লিখে সেভ করুন।');
        $mqFinish('panel-marquee.php', 'text');
    } else {
        flash_set('ok', 'প্যানেল মার্কি সেভ হয়েছে।');
    }
    $mqFinish('panel-marquee.php');
}

$settings = repdoc_marquee_settings();
$preview  = repdoc_marquee_text((string) ($_POST['text'] ?? $settings['text']));
$previewLink  = repdoc_marquee_url((string) ($_POST['link'] ?? $settings['link']));
$previewLabel = repdoc_marquee_text((string) ($_POST['link_label'] ?? $settings['link_label']), 80);

admin_page_start('প্যানেল মার্কি', 'panel-marquee.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <span class="kicker">কনটেন্ট</span>
        <h1 class="admin-title">প্যানেল মার্কি</h1>
        <p class="admin-sub">সব প্যানেলের ওপরে স্ক্রলিং নোটিশ বার — মেসেজ, লিংক ও গতি এখান থেকে বদলান।</p>
    </div>
    <span class="adm-chip <?= $settings['enabled'] ? 'adm-chip-ok' : 'adm-chip-amber' ?>"><?= $settings['enabled'] ? 'চালু আছে' : 'বন্ধ আছে' ?></span>
</div>

<div class="dash-grid">
    <div class="dash-main panel">
        <div class="panel-head">মেসেজ ও সেটিংস</div>
        <div class="panel-body">
            <form method="post" action="panel-marquee.php" data-live>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">

                <label class="field adm-switch-row">
                    <span class="adm-switch">
                        <input type="checkbox" name="enabled" value="1"<?= $settings['enabled'] ? ' checked' : '' ?>>
                        <span class="track"></span>
                    </span>
                    <span class="adm-switch-text">
                        <strong>মার্কি চালু রাখুন</strong>
                        <small>বন্ধ থাকলে প্যানেলে কিছুই দেখাবে না।</small>
                    </span>
                </label>

                <div class="field">
                    <label for="mq-text">মেসেজ (সর্বোচ্চ ৫০০ অক্ষর)</label>
                    <textarea id="mq-text" name="text" rows="4" maxlength="500" placeholder="যেমন: আজ বিকাল ৫টার পর নতুন দাম কার্যকর হবে।"><?= e((string) $settings['text']) ?></textarea>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="mq-link">লিংক (ঐচ্ছিক)</label>
                        <input type="text" id="mq-link" name="link" value="<?= e((string) $settings['link']) ?>" placeholder="https://... অথবা /Entrepreneur/panel/...">
                    </div>
                    <div class="field">
                        <label for="mq-link-label">লিংক লেবেল</label>
                        <input type="text" id="mq-link-label" name="link_label" maxlength="80" value="<?= e((string) $settings['link_label']) ?>" placeholder="বিস্তারিত দেখুন">
                    </div>
                </div>

                <div class="field">
                    <label for="mq-speed">স্ক্রল গতি (সেকেন্ড, ১০–১২০ — কম মানে দ্রুত)</label>
                    <input type="number" id="mq-speed" name="speed" min="10" max="120" step="1" value="<?= (int) $settings['speed'] ?>">
                </div>

                <div class="admin-row-actions">
                    <button type="submit" class="btn btn-primary">সেভ করুন</button>
                    <button type="submit" class="btn btn-secondary" name="action" value="reset" formnovalidate data-confirm="মার্কি সেটিংস ডিফল্টে ফিরিয়ে দেবেন?">রিসেট</button>
                </div>

            </form>
        </div>
    </div>

    <div class="dash-side panel">
        <div class="panel-head">লাইভ প্রিভিউ</div>
        <div class="panel-body">
            <?php if ($settings['enabled']): ?>
                <p><span class="adm-status-dot is-on"></span> প্যানেলে দেখানো হচ্ছে</p>
            <?php else: ?>
                <p class="cell-sub">এখন বন্ধ</p>
            <?php endif; ?>
            <?php if ($preview === ''): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">campaign</span></div>
                    <div class="ae-title">এখনো কোনো মেসেজ নেই</div>
                    <div class="ae-text">মেসেজ লিখলে এখানে প্রিভিউ দেখা যাবে।</div>
                </div>
            <?php else: ?>
                <div class="panel-marquee" role="status" aria-label="নোটিশ">
                    <span class="panel-marquee-badge">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15 8a5 5 0 0 1 0 8"/><path d="M18 5a9 9 0 0 1 0 14"/></svg>
                        নোটিশ
                    </span>
                    <div class="panel-marquee-viewport">
                        <div class="panel-marquee-track">
                            <?php for ($i = 0; $i < 2; $i++): ?>
                                <span class="panel-marquee-copy"<?= $i === 1 ? ' aria-hidden="true"' : '' ?>>
                                    <span><?= e($preview) ?></span>
                                    <?php if ($previewLink !== ''): ?>
                                        <a href="<?= e($previewLink) ?>"><?= e($previewLabel !== '' ? $previewLabel : 'বিস্তারিত') ?></a>
                                    <?php endif; ?>
                                </span>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function () {
    /* Live submit refresh: the shell handler ignores res.refresh, so the
       page reloads itself after the toast (same pattern as admin/seo.php). */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>
<?php
admin_page_end();
