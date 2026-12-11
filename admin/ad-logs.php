<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Ad Logs.
 *
 * Group 9 admin-theme conversion, 2026-12-11: shared .admin-page-head /
 * .panel / .admin-table + card-rows / .admin-chip-status / .admin-empty;
 * no inline styles. Read-only page — no forms, no data-live. Backend
 * logic and queries unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

$db = repdoc_db();
$logs = [];

if ($db) {
    try {
        $logs = $db->query('SELECT al.*, a.name AS ad_name, p.name AS position_name
                            FROM ad_logs al
                            LEFT JOIN ads a ON a.id = al.ad_id
                            LEFT JOIN ad_positions p ON p.id = al.position_id
                            ORDER BY al.id DESC LIMIT 100')->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}

admin_page_start('বিজ্ঞাপন লগ', 'ad-logs.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">বিজ্ঞাপন</p>
        <h1 class="admin-title">বিজ্ঞাপন লগ</h1>
        <p class="admin-sub">সাজানো সব প্লেসমেন্টে সাম্প্রতিক বিজ্ঞাপন দেখানোর হিসাব।</p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেস সংযোগ পাওয়া যাচ্ছে না।</div>
<?php else: ?>
    <div class="panel">
        <div class="panel-head">সাম্প্রতিক ইমপ্রেশন</div>
        <div class="panel-body">
            <?php if (empty($logs)): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">visibility</span></div>
                    <div class="ae-title">এখনো কোনো বিজ্ঞাপন দেখানো হয়নি</div>
                    <div class="ae-text">সাইটে লাইভ বিজ্ঞাপন দেখানো শুরু হলে ইমপ্রেশন এখানে আসবে।</div>
                    <a class="btn btn-secondary btn-sm" href="ads.php">আপনার বিজ্ঞাপন দেখুন</a>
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
                                <th>IP</th>
                                <th>সময়</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="admin-cell-title"><span class="cell-name"><?= e((string) ($log['ad_name'] ?? 'অজানা')) ?></span></td>
                                    <td data-label="প্লেসমেন্ট"><span class="cell-sub"><?= e((string) ($log['position_name'] ?? '—')) ?></span></td>
                                    <td data-label="পেজ"><span class="admin-chip-status is-muted"><?= e((string) ($log['page_slug'] ?? 'all')) ?></span></td>
                                    <td data-label="ডিভাইস"><span class="admin-chip-status is-muted"><?= e((string) ($log['device_type'] ?? 'all')) ?></span></td>
                                    <td data-label="IP"><span class="cell-sub"><?= e((string) ($log['user_ip'] ?? '')) ?></span></td>
                                    <td data-label="সময়"><span class="cell-sub"><?= e((string) ($log['viewed_at'] ?? '')) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php admin_page_end(); ?>
