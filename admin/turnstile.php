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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        redirect('turnstile.php');
    }

    if ($keys['source'] === 'env') {
        flash_set('error', 'কীগুলো এখন GitHub Secrets (environment) থেকে আসছে — সেখানে বদলাতে হবে।');
        redirect('turnstile.php');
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
    redirect('turnstile.php');
}

admin_page_start('Turnstile Captcha', 'turnstile.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">System &amp; Users</p>
        <h1 class="admin-title">Turnstile Captcha</h1>
        <p class="admin-sub">লগইন ও Entrepreneur Application পেইজের বট-প্রতিরোধ। দুটো কী থাকলেই ক্যাপচা সক্রিয় হয়।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">বর্তমান অবস্থা</div>
    <div class="panel-body">
        <?php if ($keys['source'] === 'none'): ?>
            <p style="margin:0"><span class="adm-chip adm-chip-amber">নিষ্ক্রিয়</span> — কোনো কী সেট করা নেই। নিচে কী দুটো বসিয়ে সেভ করলেই লগইন ও আবেদন পেইজে ক্যাপচা চালু হবে।</p>
        <?php elseif ($keys['source'] === 'env'): ?>
            <p style="margin:0"><span class="adm-chip adm-chip-ok">সক্রিয়</span> — কী আসছে GitHub Secrets (environment) থেকে। এই পেইজ থেকে বদলানো যাবে না।</p>
        <?php else: ?>
            <p style="margin:0"><span class="adm-chip adm-chip-ok">সক্রিয়</span> — কী আসছে এই পেইজের সেভ করা সেটিংস থেকে।</p>
        <?php endif; ?>
    </div>
</div>

<form class="panel" method="post" action="turnstile.php">
    <div class="panel-head">Widget কী</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <div class="field">
            <label for="site_key">Site Key (পাবলিক)</label>
            <input type="text" id="site_key" name="site_key" autocomplete="off" spellcheck="false" style="font-family:var(--font-mono)"
                   value="<?= e($keys['source'] === 'env' ? $keys['site'] : $stored['site_key']) ?>"
                   placeholder="0x4AAAAAAA...">
        </div>
        <div class="field">
            <label for="secret_key">Secret Key (গোপন)</label>
            <input type="password" id="secret_key" name="secret_key" autocomplete="new-password" spellcheck="false"
                   placeholder="<?= $stored['secret_key'] !== '' ? 'সংরক্ষিত আছে — বদলাতে চাইলে নতুনটা লিখুন' : 'Cloudflare ড্যাশবোর্ড থেকে Secret Key-টা বসান' ?>">
            <p style="margin:6px 0 0;color:#5d6470;font-size:.85rem">নিরাপত্তার জন্য সংরক্ষিত Secret Key কখনো দেখানো হয় না। খালি রাখলে আগেরটাই থাকবে।</p>
        </div>
        <label class="field adm-switch-row" style="margin-top:10px">
            <span class="adm-switch"><input type="checkbox" name="clear" value="1"><span class="track"></span></span>
            <span class="adm-switch-text">দুটো কী-ই মুছে ক্যাপচা বন্ধ করুন</span>
        </label>
        <div class="field" style="margin-top:16px">
            <button type="submit" class="btn btn-primary" <?= $keys['source'] === 'env' ? 'disabled' : '' ?>>সেভ করুন</button>
        </div>
        <p style="margin:14px 0 0;color:#5d6470;font-size:.85rem;line-height:1.6">
            কী পাবেন: Cloudflare ড্যাশবোর্ড → Turnstile → <strong>Repdoc Login + Apply</strong> widget —
            সেখানে Site Key ও Secret Key দুটোই দেওয়া আছে।
        </p>
        <div class="adm-code-row"><span>জানা Site Key</span><code>0x4AAAAAAGPvukJe0paK7s_Z</code></div>
    </div>
</form>

<?php admin_page_end(); ?>
