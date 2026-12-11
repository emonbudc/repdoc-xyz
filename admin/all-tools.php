<?php
declare(strict_types=1);

/**
 * Repdoc — admin: সব টুলস (H4 redesign, 2026-12-08).
 * Direct-access link cards for every tool, grouped by category.
 * Cards only — management lives in the Tool Manager.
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

$map = admin_nav_tool_map();

// Tools = registry entries NOT mapped to the generators area.
$groups = [];
foreach (array_merge(admin_tool_registry(), admin_nav_extra_tools()) as $tool) {
    $slug = (string) ($tool['slug'] ?? '');
    if (($map[$slug][0] ?? '') === 'generators') continue;
    if (!is_file(__DIR__ . '/' . (string) ($tool['check'] ?? ''))) continue;
    $cat = (string) ($tool['cat'] ?? 'Other');
    $groups[$cat][] = $tool;
}
ksort($groups);

// Admin review pages that belong with the tools.
$extras = [
    'Birth' => [
        ['name' => 'Saved Applications (BDRIS)', 'url' => '../tools/bdris-tools/saved.php', 'icon' => 'a-file', '_image' => 'saved-applications'],
    ],
    'Identity' => [
        ['name' => 'Passport Reviews', 'url' => 'passport.php', 'icon' => 'a-camera', '_image' => 'passport-reviews'],
    ],
];
foreach ($extras as $cat => $items) {
    foreach ($items as $item) {
        $groups[$cat][] = ['name' => $item['name'], 'url' => $item['url'], 'slug' => '', 'cat' => $cat, '_icon' => $item['icon']];
    }
}

$total = 0;
foreach ($groups as $items) $total += count($items);

admin_page_start('সব টুলস', 'all-tools.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">টুলস</p>
        <h1 class="admin-title">সব টুলস</h1>
        <p class="admin-sub">সব টুলের ডিরেক্ট অ্যাক্সেস — কার্ডে ক্লিক করলেই টুলটি খুলবে। দাম ও সেটিংসের জন্য টুল ম্যানেজার।</p>
    </div>
    <a class="btn btn-primary btn-sm" href="tool-manager.php">টুল ম্যানেজার</a>
</div>

<?php adm_catalogue_search(); ?>
<?php foreach ($groups as $cat => $items): ?>
    <?php adm_catalogue_head($cat, count($items), 'build'); ?>
    <div class="adm-tools-grid adm-tools-grid-auto">
        <?php foreach ($items as $tool): ?>
            <?php adm_catalogue_card(
                (string) $tool['name'],
                (string) $tool['url'],
                $cat,
                (string) ($tool['_icon'] ?? adm_catalogue_icon((string) ($tool['slug'] ?? ''))),
                adm_catalogue_image((string) ($tool['_image'] ?? $tool['slug'] ?? ''))
            ); ?>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php admin_page_end(); ?>
