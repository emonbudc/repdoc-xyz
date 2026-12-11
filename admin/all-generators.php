<?php
declare(strict_types=1);

/**
 * Repdoc — admin: সব জেনারেটর (H4 redesign, 2026-12-08).
 * Direct-access link cards for every generator, grouped by the
 * generator sub-categories — including রিপোর্ট ও চিঠি, অফলাইন
 * প্রত্যয়ন and মাতৃত্বকালীন ভাতা (owner corrections, 2026-12-08).
 * Cards only — prices live in the Generator Manager.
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

$map     = admin_nav_tool_map();
$subcats = admin_nav_generators_subcats();
$tools   = [];
foreach (array_merge(admin_tool_registry(), admin_nav_extra_tools()) as $tool) {
    $tools[(string) ($tool['slug'] ?? '')] = $tool;
}

$groups = [];
foreach ($map as $slug => $dest) {
    if ($dest[0] !== 'generators' || !isset($tools[$slug])) continue;
    $tool = $tools[$slug];
    if (!is_file(__DIR__ . '/' . (string) ($tool['check'] ?? ''))) continue;
    $groups[(string) $dest[1]][] = [
        'name'  => (string) $tool['name'],
        'url'   => (string) $tool['url'],
        'icon'  => adm_catalogue_icon($slug),
        'image' => adm_generator_image($slug),
    ];
}

// Document-editor generators (admin modules, owner-required entries).
$groups['docs'][] = ['name' => 'রিপোর্ট ও চিঠি', 'url' => 'my-union-reports.php', 'icon' => 'a-file', 'image' => adm_generator_image('reports-letters')];
$groups['cert'][] = ['name' => 'অফলাইন প্রত্যয়ন', 'url' => 'my-union-offline-prottoyon.php', 'icon' => 'a-shield', 'image' => adm_generator_image('offline-prottoyon')];

admin_page_start('সব জেনারেটর', 'all-generators.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">জেনারেটর</p>
        <h1 class="admin-title">সব জেনারেটর</h1>
        <p class="admin-sub">সব জেনারেটরের ডিরেক্ট অ্যাক্সেস — কার্ডে ক্লিক করলেই জেনারেটরটি খুলবে। দাম ও সেটিংসের জন্য জেনারেটর ম্যানেজার।</p>
    </div>
    <a class="btn btn-primary btn-sm" href="generator-manager.php">জেনারেটর ম্যানেজার</a>
</div>

<?php adm_catalogue_search(); ?>
<?php foreach ($subcats as $sub => $meta): ?>
    <?php if (empty($groups[$sub])) continue; ?>
    <?php adm_catalogue_head((string) $meta['label'], count($groups[$sub]), (string) $meta['icon']); ?>
    <div class="adm-tools-grid adm-tools-grid-auto">
<?php foreach ($groups[$sub] as $g): ?>
            <?php adm_catalogue_card($g['name'], $g['url'], (string) $meta['label'], $g['icon'], (string) ($g['image'] ?? '')); ?>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php admin_page_end(); ?>
