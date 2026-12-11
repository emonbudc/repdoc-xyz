<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Ad Health.
 *
 * Group 9 admin-theme conversion, 2026-12-11: shared .admin-page-head /
 * .panel / .admin-table + card-rows / .admin-chip-status; no inline
 * styles. Read-only page — no forms, no data-live. Backend logic,
 * eligibility checks and queries unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

$db = repdoc_db();
$globalEnabled = repdoc_ads_enabled();
$detectedDevice = repdoc_detect_device();
$slots = [
    'home_top_banner' => 'Desktop/top banner',
    'home_middle_banner' => 'Content banner',
    'sidebar_right' => 'Sidebar banner',
    'home_rail_tall' => 'Tall sidebar banner',
    'home_rail_medium' => 'Medium sidebar banner',
    'home_mobile_banner' => 'Mobile 320×50 banner',
    'home_native_banner' => 'Native banner',
    'sitewide_social_bar' => 'Social Bar',
];
$reports = [];
$probeTransaction = false;

if ($db) {
    try {
        $db->beginTransaction();
        $probeTransaction = $db->inTransaction();
    } catch (Throwable $e) {}

    $st = $db->prepare('SELECT a.name, a.status, a.is_active, a.device_target, a.start_date, a.end_date,
                               aa.page_slug, aa.device_type, aa.is_enabled
                        FROM ad_positions p
                        INNER JOIN ad_assignments aa ON aa.position_id = p.id
                        INNER JOIN ads a ON a.id = aa.ad_id
                        WHERE p.slug = ?
                        ORDER BY a.priority DESC, a.id DESC');

    foreach ($slots as $slug => $label) {
        $device = $slug === 'home_mobile_banner' ? 'mobile' : $detectedDevice;
        $eligible = [];
        $candidates = [];
        $rendererBytes = 0;
        try {
            $st->execute([$slug]);
            $candidates = $st->fetchAll();
            $rendererBytes = strlen(repdoc_render_ad_slot($slug, 'home', $device));
            $now = time();
            foreach ($candidates as $candidate) {
                $start = trim((string) ($candidate['start_date'] ?? ''));
                $end = trim((string) ($candidate['end_date'] ?? ''));
                $pageMatches = in_array((string) ($candidate['page_slug'] ?? 'all'), ['all', 'home'], true);
                $deviceMatches = in_array((string) ($candidate['device_target'] ?? 'all'), ['all', '', $device], true);
                $startMatches = $start === '' || (strtotime($start) !== false && strtotime($start) <= $now);
                $endMatches = $end === '' || (strtotime($end) !== false && strtotime($end) >= $now);
                if ($globalEnabled
                    && (int) ($candidate['is_enabled'] ?? 0) === 1
                    && (int) ($candidate['is_active'] ?? 0) === 1
                    && (string) ($candidate['status'] ?? '') === 'active'
                    && $pageMatches
                    && $deviceMatches
                    && $startMatches
                    && $endMatches) {
                    $eligible[] = (string) $candidate['name'];
                }
            }
        } catch (Throwable $e) {
            $candidates = [];
        }
        $reports[] = [
            'slug' => $slug,
            'label' => $label,
            'device' => $device,
            'candidate_count' => count($candidates),
            'eligible' => $eligible,
            'renderer_bytes' => $rendererBytes,
            'candidates' => $candidates,
        ];
    }

    if ($probeTransaction && $db->inTransaction()) {
        try { $db->rollBack(); } catch (Throwable $e) {}
    }
}

admin_page_start('বিজ্ঞাপনের অবস্থা', 'ad-health.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">বিজ্ঞাপন</p>
        <h1 class="admin-title">বিজ্ঞাপনের অবস্থা</h1>
        <p class="admin-sub">হোমপেজের প্লেসমেন্টগুলো লাইভ রেন্ডারারের ফিল্টারে পাস করছে কিনা যাচাই করুন।</p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেস সংযোগ পাওয়া যাচ্ছে না।</div>
<?php else: ?>
    <div class="panel">
        <div class="panel-head">হোমপেজে দেখানোর যোগ্যতা</div>
        <div class="panel-body">
            <p>সারা সাইটের বিজ্ঞাপন: <span class="admin-chip-status <?= $globalEnabled ? 'is-approved' : 'is-muted' ?>"><?= $globalEnabled ? 'চালু' : 'বন্ধ' ?></span> · শনাক্ত ডিভাইস: <span class="admin-chip-status is-muted"><?= e($detectedDevice) ?></span></p>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead>
                        <tr>
                            <th>প্লেসমেন্ট</th>
                            <th>পরীক্ষার ডিভাইস</th>
                            <th>অ্যাসাইনমেন্ট</th>
                            <th>যোগ্য বিজ্ঞাপন</th>
                            <th>রেন্ডারার বাইট</th>
                            <th>ফিল্টারের বিবরণ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <td class="admin-cell-title"><span class="cell-name"><?= e($report['label']) ?></span><span class="cell-sub"><?= e($report['slug']) ?></span></td>
                                <td data-label="পরীক্ষার ডিভাইস"><span class="admin-chip-status is-muted"><?= e($report['device']) ?></span></td>
                                <td class="num" data-label="অ্যাসাইনমেন্ট"><?= (int) $report['candidate_count'] ?></td>
                                <td data-label="যোগ্য বিজ্ঞাপন"><?php if (count($report['eligible']) > 0): ?><span class="admin-chip-status is-approved"><?= count($report['eligible']) ?>টি লাইভ</span><?php else: ?><span class="admin-chip-status is-muted">নেই</span><?php endif; ?></td>
                                <td class="num" data-label="রেন্ডারার বাইট"><?= (int) $report['renderer_bytes'] ?></td>
                                <td class="wrap" data-label="ফিল্টারের বিবরণ">
                                    <?php if ($report['eligible']): ?>
                                        <?= e(implode(', ', $report['eligible'])) ?>
                                    <?php elseif ($report['candidates']): ?>
                                        <?php foreach ($report['candidates'] as $candidate): ?>
                                            <?= e((string) $candidate['name']) ?>:
                                            status=<?= e((string) ($candidate['status'] ?? '')) ?>,
                                            ad=<?= (int) ($candidate['is_active'] ?? 0) ?>,
                                            assignment=<?= (int) ($candidate['is_enabled'] ?? 0) ?>,
                                            page=<?= e((string) ($candidate['page_slug'] ?? '')) ?>,
                                            target=<?= e((string) ($candidate['device_target'] ?? '')) ?>,
                                            dates=<?= e((string) ($candidate['start_date'] ?? '')) ?>…<?= e((string) ($candidate['end_date'] ?? '')) ?><br>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        এই প্লেসমেন্টের জন্য কোনো অ্যাসাইনমেন্ট পাওয়া যায়নি।
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php admin_page_end(); ?>
