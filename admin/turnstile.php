<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Cloudflare Turnstile settings.
 *
 * Stores the widget keys in love/turnstile_settings.json (same pattern as
 * love/passport_settings.json). Environment keys (GitHub Secrets →
 * hosting-config.php) take precedence when set; this page is the fallback
 * so the captcha can be switched on without touching the repo. The secret
 * is never printed back — the form only reports whether one is stored.
 *
 * Group 8 admin-theme conversion, 2026-12-11: shared .panel / .field /
 * .adm-switch / .admin-chip-status / .adm-note / .admin-mono / .form-actions;
 * the form submits via data-live with the repdoc:live-applied reload
 * listener for the stale status panel. No inline styles. Backend logic
 * unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

$keys = repdoc_turnstile_keys();
$stored = ['site_key' => '', 'secret_key' => ''];
$file = repdoc_turnstile_settings_file();
if (is_file($file)) {
    $data = json_decode((string) @file_get_contents($file), true);
    if (is_array($data)) {
        $stored['site_key'] = trim((string) ($data['site_key'] ?? ''));
        $stored['secret_key'] = trim((string) ($data['secret_key'] ?? ''));
    }
}

/**
 * Live (Ajax) finish for the data-live form: JSON + page refresh,
 * following the admin/seo.php precedent ('refresh' => true, 'url' => ...).
 * The no-JS path keeps the existing flash + redirect. flash_get()
 * consumes the flash, so it is read only on the live path.
 */
$turnstileFinish = static function (string $url, array|string|null $field = null): void {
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
        $turnstileFinish('turnstile.php');
    }

    if ($keys['source'] === 'env') {
        flash_set('error', 'কীগুলো এখন GitHub Secrets (environment) থেকে আসছে — সেখানে বদলাতে হবে।');
        $turnstileFinish('turnstile.php');
    }

    $site = trim((string) ($_POST['site_key'] ?? ''));
    $secretInput = trim((string) ($_POST['secret_key'] ?? ''));
    $secret = $secretInput !== '' ? $secretInput : $stored['secret_key'];
    if (!empty($_POST['clear'])) {
        $site = '';
        $secret = '';
    }

    $payload = json_encode(
        ['site_key' => $site, 'secret_key' => $secret],
        JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
    );
    if (@file_put_contents($file, $payload . "\n", LOCK_EX) === false) {
        flash_set('error', 'love/turnstile_settings.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
    } elseif ($site === '' && $secret === '') {
        flash_set('ok', 'Turnstile কী মুছে ফেলা হয়েছে — ক্যাপচা এখন নিষ্ক্রিয়।');
    } else {
        flash_set('ok', 'Turnstile সেটিংস সেভ হয়েছে।');
    }
    $turnstileFinish('turnstile.php');
}

admin_page_start('Turnstile ক্যাপচা', 'turnstile.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">সিস্টেম ও ইউজার</p>
        <h1 class="admin-title">Turnstile ক্যাপচা</h1>
        <p class="admin-sub">লগইন ও উদ্যোক্তা আবেদন পেজের বট-প্রতিরোধ। দুটো কী থাকলেই ক্যাপচা সক্রিয় হয়।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">বর্তমান অবস্থা</div>
    <div class="panel-body">
        <?php if ($keys['source'] === 'none'): ?>
            <p><span class="admin-chip-status is-pending">নিষ্ক্রিয়</span> — কোনো কী সেট করা নেই। নিচে কী দুটো বসিয়ে সেভ করলেই লগইন ও আবেদন পেইজে ক্যাপচা চালু হবে।</p>
        <?php elseif ($keys['source'] === 'env'): ?>
            <p><span class="admin-chip-status is-approved">সক্রিয়</span> — কী আসছে GitHub Secrets (environment) থেকে। এই পেইজ থেকে বদলানো যাবে না।</p>
        <?php else: ?>
            <p><span class="admin-chip-status is-approved">সক্রিয়</span> — কী আসছে এই পেইজের সেভ করা সেটিংস থেকে।</p>
        <?php endif; ?>
    </div>
</div>

<form class="panel" method="post" data-live action="turnstile.php">
    <div class="panel-head">উইজেট কী</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <div class="field">
            <label for="site_key">সাইট কী (পাবলিক)</label>
            <input type="text" id="site_key" name="site_key" autocomplete="off" spellcheck="false" class="admin-mono"
                   value="<?= e($keys['source'] === 'env' ? $keys['site'] : $stored['site_key']) ?>"
                   placeholder="0x4AAAAAAA...">
        </div>
        <div class="field">
            <label for="secret_key">সিক্রেট কী (গোপন)</label>
            <input type="password" id="secret_key" name="secret_key" autocomplete="new-password" spellcheck="false"
                   placeholder="<?= $stored['secret_key'] !== '' ? 'সংরক্ষিত আছে — বদলাতে চাইলে নতুনটা লিখুন' : 'Cloudflare ড্যাশবোর্ড থেকে সিক্রেট কী-টা বসান' ?>">
            <p class="admin-sub">নিরাপত্তার জন্য সংরক্ষিত সিক্রেট কী কখনো দেখানো হয় না। খালি রাখলে আগেরটাই থাকবে।</p>
        </div>
        <label class="field adm-switch-row">
            <span class="adm-switch"><input type="checkbox" id="ts-clear" name="clear" value="1"><span class="track"></span></span>
            <span class="adm-switch-text">দুটো কী-ই মুছে ক্যাপচা বন্ধ করুন</span>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" <?= $keys['source'] === 'env' ? 'disabled' : '' ?>>সেভ করুন</button>
        </div>
        <p class="adm-note">
            কী পাবেন: Cloudflare ড্যাশবোর্ড → Turnstile → <strong>Repdoc Login + Apply</strong> উইজেট —
            সেখানে সাইট কী ও সিক্রেট কী দুটোই দেওয়া আছে।
        </p>
        <div class="adm-code-row"><span>জানা সাইট কী</span><code>0x4AAAAAAGPvukJe0paK7s_Z</code></div>
    </div>
</form>

<script>
(function () {
    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/seo.php — the shell handler itself does not
       act on res.refresh, so the page listens for repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        if ((ev.detail || {}).refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });

    /* Clearing both keys disables the captcha site-wide: require the
       shell's named confirm, but only when the clear switch is on —
       an ordinary save stays one click. */
    var clearBox = document.getElementById('ts-clear');
    var form = clearBox ? clearBox.closest('form') : null;
    if (clearBox && form) {
        var syncConfirm = function () {
            if (clearBox.checked) {
                form.setAttribute('data-confirm', 'দুটো Turnstile কী-ই মুছে ক্যাপচা বন্ধ করে দেবেন? লগইন ও আবেদন পেজে বট-প্রতিরোধ থাকবে না।');
                form.setAttribute('data-confirm-danger', '');
            } else {
                form.removeAttribute('data-confirm');
                form.removeAttribute('data-confirm-danger');
            }
        };
        clearBox.addEventListener('change', syncConfirm);
        syncConfirm();
    }
})();
</script>

<?php admin_page_end(); ?>
