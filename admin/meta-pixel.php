<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Meta (Facebook) Pixel settings.
 *
 * Stores the Pixel ID in love/meta_pixel_settings.json (same pattern as
 * the Turnstile settings). The environment value META_PIXEL_ID takes
 * precedence when set. When an ID is configured, the pixel base code
 * (PageView) is printed in the head of every public page that renders
 * repdoc_seo_head(). The ID is a public identifier, so it is shown here.
 */

require_once __DIR__ . '/includes/layout.php';

$envId = trim(repdoc_env('META_PIXEL_ID', ''));
$storedId = '';
$file = repdoc_meta_pixel_settings_file();
if (is_file($file)) {
    $data = json_decode((string) @file_get_contents($file), true);
    if (is_array($data)) {
        $storedId = trim((string) ($data['pixel_id'] ?? ''));
    }
}
$activeId = repdoc_meta_pixel_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        redirect('meta-pixel.php');
    }

    if ($envId !== '') {
        flash_set('error', 'Pixel ID এখন environment (META_PIXEL_ID) থেকে আসছে — সেখানে বদলাতে হবে।');
        redirect('meta-pixel.php');
    }

    $id = trim((string) ($_POST['pixel_id'] ?? ''));
    if (!empty($_POST['clear'])) {
        $id = '';
    }

    if ($id !== '' && preg_match('/^\d{6,20}$/', $id) !== 1) {
        flash_set('error', 'Pixel ID সঠিক নয় — শুধু সংখ্যার আইডিটা বসান (যেমন 123456789012345)।');
        redirect('meta-pixel.php');
    }

    $payload = json_encode(
        ['pixel_id' => $id],
        JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
    );
    if (@file_put_contents($file, $payload . "\n", LOCK_EX) === false) {
        flash_set('error', 'love/meta_pixel_settings.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
    } elseif ($id === '') {
        flash_set('ok', 'Pixel ID মুছে ফেলা হয়েছে — পিক্সেল এখন নিষ্ক্রিয়।');
    } else {
        flash_set('ok', 'Meta Pixel সেটিংস সেভ হয়েছে — পিক্সেল এখন সক্রিয়।');
    }
    redirect('meta-pixel.php');
}

admin_page_start('Meta Pixel', 'meta-pixel.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">SEO &amp; Monetization</p>
        <h1 class="admin-title">Meta Pixel</h1>
        <p class="admin-sub">Facebook/Instagram বিজ্ঞাপনের জন্য ভিজিটর ট্র্যাকিং। Pixel ID থাকলেই সব পাবলিক পেইজে পিক্সেল কোড (PageView) বসে।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">বর্তমান অবস্থা</div>
    <div class="panel-body">
        <?php if ($activeId === ''): ?>
            <p style="margin:0"><strong style="color:#b45309">নিষ্ক্রিয়</strong> — কোনো Pixel ID সেট করা নেই। নিচে আইডিটা বসিয়ে সেভ করলেই পিক্সেল চালু হবে।</p>
        <?php elseif ($envId !== ''): ?>
            <p style="margin:0"><strong style="color:#047857">সক্রিয়</strong> — Pixel ID: <code><?= e($activeId) ?></code> (environment থেকে)। এই পেইজ থেকে বদলানো যাবে না।</p>
        <?php else: ?>
            <p style="margin:0"><strong style="color:#047857">সক্রিয়</strong> — Pixel ID: <code><?= e($activeId) ?></code> (এই পেইজে সেভ করা)।</p>
        <?php endif; ?>
    </div>
</div>

<form class="panel" method="post" action="meta-pixel.php">
    <div class="panel-head">Pixel ID</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <div class="field">
            <label for="pixel_id">Pixel ID (শুধু সংখ্যা)</label>
            <input type="text" id="pixel_id" name="pixel_id" autocomplete="off" spellcheck="false"
                   inputmode="numeric" value="<?= e($storedId) ?>" placeholder="যেমন 123456789012345"
                   <?= $envId !== '' ? 'disabled' : '' ?>>
        </div>
        <label class="field checkbox-inline" style="margin-top:10px">
            <input type="checkbox" name="clear" value="1" <?= $envId !== '' ? 'disabled' : '' ?>>
            Pixel ID মুছে পিক্সেল বন্ধ করুন
        </label>
        <div class="field" style="margin-top:16px">
            <button type="submit" class="btn btn-primary" <?= $envId !== '' ? 'disabled' : '' ?>>সেভ করুন</button>
        </div>
        <p style="margin:14px 0 0;color:#5d6470;font-size:.85rem;line-height:1.6">
            আইডি পাবেন: Meta Events Manager → <strong>Data Sources</strong> → আপনার Pixel →
            <strong>Settings</strong> ট্যাবে <strong>Pixel ID</strong>। সেভ করার পর যাচাই:
            Chrome-এর <strong>Meta Pixel Helper</strong> এক্সটেনশন দিয়ে সাইট খুললেই পিক্সেল ধরা পড়বে।
        </p>
    </div>
</form>

<?php admin_page_end(); ?>
