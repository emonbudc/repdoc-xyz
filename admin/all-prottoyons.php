<?php
declare(strict_types=1);

/**
 * Repdoc — admin: সব প্রত্যয়ন (H4 redesign, 2026-12-08).
 * Direct-access link cards for every certificate type, grouped by
 * the type registry's own groups. Each card opens that type's form.
 * Cards only — fees live in the Prottoyon Manager.
 *
 * Group 14 fresh redo, 2026-12-11: verified already on the shared
 * catalogue-grid component (.adm-tools-grid.adm-tools-grid-auto +
 * adm_catalogue_head() / adm_catalogue_card() from
 * admin/includes/catalogue.php) with the shared .admin-page-head;
 * zero inline styles, zero <style>. Same groups, same items, same
 * data — no markup change needed. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/catalogue.php';
require_once dirname(__DIR__) . '/genaretor/prottoyon/types.php';

$types = prottoyon_all_types();

$groups = [];
foreach ($types as $slug => $t) {
    $group = !empty($t['legacy']) ? 'পুরাতন সনদ' : (string) ($t['group'] ?? 'অন্যান্য');
    $groups[$group][] = ['slug' => (string) $slug] + $t;
}

admin_page_start('সব প্রত্যয়ন', 'all-prottoyons.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">প্রত্যয়ন</p>
        <h1 class="admin-title">সব প্রত্যয়ন</h1>
        <p class="admin-sub">সব প্রত্যয়নের ডিরেক্ট অ্যাক্সেস — কার্ডে ক্লিক করলেই ওই ধরনের ফর্ম খুলবে। ফি ও সেটিংসের জন্য প্রত্যয়ন ম্যানেজার।</p>
    </div>
    <a class="btn btn-primary btn-sm" href="prottoyon-manager.php">প্রত্যয়ন ম্যানেজার</a>
</div>

<?php adm_catalogue_search(); ?>
<?php foreach ($groups as $group => $items): ?>
    <?php adm_catalogue_head($group, count($items), 'verified'); ?>
    <div class="adm-tools-grid adm-tools-grid-auto">
        <?php foreach ($items as $t): ?>
            <?php adm_catalogue_card(
                (string) ($t['title'] ?? $t['slug']),
                '../genaretor/prottoyon/form.php?type=' . rawurlencode($t['slug']),
                (string) ($t['title_en'] ?? $group),
                'a-file'
            ); ?>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php admin_page_end(); ?>
