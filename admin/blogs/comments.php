<?php
declare(strict_types=1);

/** Repdoc Admin — Blog: comment moderation (approve / hold / delete / reports).
 *
 * Group 4 admin-theme conversion, 2026-12-11: the moderation queue as a
 * shared .panel with .admin-filterbar (segments + pending count),
 * .admin-table + card-rows, .admin-chip-status chips and .admin-empty;
 * all actions submit via data-live with the repdoc:live-applied reload
 * listener for stale content. No inline styles, no own style block.
 * Backend logic unchanged.
 */

require_once dirname(__DIR__) . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/src/blog.php';

blog_ensure_tables();
$db = repdoc_db();
$notice = '';
$noticeOk = true;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $db) {
    if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'CSRF যাচাই ব্যর্থ।';
        $noticeOk = false;
    } else {
        $cid = (int) ($_POST['comment_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        if ($cid > 0 && in_array($action, ['approved', 'pending', 'deleted'], true)) {
            $db->prepare('UPDATE blog_comments SET status = ? WHERE id = ?')->execute([$action, $cid]);
            $notice = 'কমেন্ট আপডেট হয়েছে: ' . ['approved' => 'অনুমোদিত', 'pending' => 'অপেক্ষমাণ', 'deleted' => 'মুছে ফেলা'][$action] . '।';
        }
    }
    /* Live (Ajax) finish for data-live forms: JSON + page refresh, following
       the admin/subscriptions.php precedent. The no-JS path keeps the
       existing in-page notice. */
    if (admin_live_request()) {
        admin_live_json([
            'ok'      => $notice !== '' && $noticeOk,
            'message' => $notice !== '' ? $notice : 'কমেন্ট আপডেট হয়নি।',
            'refresh' => true,
            'url'     => 'blogs/comments.php?filter=' . urlencode((string) ($_GET['filter'] ?? 'pending')),
        ]);
    }
}

$filter = (string) ($_GET['filter'] ?? 'pending');
$where = '';
$args = [];
if ($filter === 'pending') { $where = "WHERE cm.status = 'pending'"; }
elseif ($filter === 'approved') { $where = "WHERE cm.status = 'approved'"; }
elseif ($filter === 'reported') { $where = "WHERE cm.id IN (SELECT comment_id FROM blog_comment_reports) AND cm.status <> 'deleted'"; }
elseif ($filter === 'all') { $where = "WHERE cm.status <> 'deleted'"; }

$comments = [];
$reports = [];
if ($db) {
    try {
        $st = $db->prepare(
            "SELECT cm.*, u.fullname AS user_name, u.email AS user_email, p.title AS post_title, p.slug AS post_slug,
             (SELECT COUNT(*) FROM blog_comment_reports r WHERE r.comment_id = cm.id) AS report_count
             FROM blog_comments cm
             LEFT JOIN users u ON u.id = cm.user_id
             LEFT JOIN blog_posts p ON p.id = cm.post_id
             $where ORDER BY cm.created_at DESC LIMIT 200"
        );
        $st->execute($args);
        $comments = $st->fetchAll(PDO::FETCH_ASSOC);
        $reports = $db->query(
            "SELECT r.*, u.fullname AS user_name FROM blog_comment_reports r LEFT JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC LIMIT 50"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
}
$pending = blog_pending_comment_count();
$cmChip = [
    'pending'  => ['is-pending', 'অপেক্ষমাণ'],
    'approved' => ['is-approved', 'অনুমোদিত'],
    'deleted'  => ['is-revoked', 'মুছে ফেলা'],
];

admin_page_start('ব্লগ — কমেন্ট মডারেশন', 'blogs/comments.php');
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">ব্লগ</p>
        <h1 class="admin-title">কমেন্ট মডারেশন</h1>
        <p class="admin-sub">অপেক্ষমাণ কমেন্ট: <?= (int) $pending ?>টি — অনুমোদন, হোল্ড বা মুছে ফেলা এখান থেকেই।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="blogs/index.php"><span class="material-icons" aria-hidden="true">arrow_back</span> পোস্ট তালিকা</a>
</div>

<div class="admin-filterbar">
    <div class="adm-segments" role="group" aria-label="কমেন্ট ছাঁকুন">
        <?php foreach (['pending' => 'অপেক্ষমাণ', 'approved' => 'অনুমোদিত', 'reported' => 'রিপোর্ট করা', 'all' => 'সব'] as $k => $l): ?>
            <a class="adm-seg<?= $filter === $k ? ' is-active' : '' ?>" href="blogs/comments.php?filter=<?= $k ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a>
        <?php endforeach; ?>
    </div>
    <span class="spacer"></span>
    <span class="admin-chip-status is-pending"><?= (int) $pending ?>টি অপেক্ষমাণ</span>
</div>

<div class="panel">
    <div class="panel-head">কমেন্ট তালিকা <span class="count"><?= count($comments) ?>টি</span></div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <div class="alert <?= $noticeOk ? 'alert-success' : 'alert-error' ?>" role="status"><?= e($notice) ?></div>
        <?php endif; ?>
        <?php if (!$comments): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">forum</span></div>
                <div class="ae-title">এই ফিল্টারে কোনো কমেন্ট নেই</div>
                <div class="ae-text">অন্য ফিল্টার বেছে দেখুন, অথবা সব কমেন্ট একসাথে দেখুন।</div>
                <a class="btn btn-primary" href="blogs/comments.php?filter=all">সব কমেন্ট দেখুন</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
        <table class="admin-table admin-table--cards">
            <thead><tr>
                <th>কমেন্ট</th>
                <th>লেখক</th>
                <th>পোস্ট</th>
                <th>স্ট্যাটাস</th>
                <th>অ্যাকশন</th>
            </tr></thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <?php $chip = $cmChip[(string) $c['status']] ?? ['is-muted', (string) $c['status']]; ?>
                <tr>
                    <td class="wrap" data-label="কমেন্ট"><div><?= e(mb_strimwidth((string) $c['body'], 0, 220, '…')) ?>
                        <?php if ((int) $c['report_count'] > 0): ?><br><span class="admin-chip-status is-revoked"><?= (int) $c['report_count'] ?>টি রিপোর্ট</span><?php endif; ?>
                        <br><small><?= e((string) $c['created_at']) ?><?= (int) $c['parent_id'] > 0 ? ' · রিপ্লাই' : '' ?></small></div></td>
                    <td data-label="লেখক"><div><?= e((string) ($c['user_name'] ?? '')) ?><br><small><?= e((string) ($c['user_email'] ?? '')) ?></small></div></td>
                    <td data-label="পোস্ট"><a href="../../blogs/<?= e((string) $c['post_slug']) ?>/" target="_blank" rel="noopener"><?= e(mb_strimwidth((string) $c['post_title'], 0, 40, '…')) ?></a></td>
                    <td data-label="স্ট্যাটাস"><span class="admin-chip-status <?= $chip[0] ?>"><?= e($chip[1]) ?></span></td>
                    <td class="admin-actions">
                        <form method="post" data-live>
                            <?= csrf_field() ?><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                            <span class="admin-row-actions">
                                <?php if ($c['status'] !== 'approved'): ?><button type="submit" name="action" value="approved" class="btn btn-secondary btn-sm">অনুমোদন</button><?php endif; ?>
                                <?php if ($c['status'] === 'approved'): ?><button type="submit" name="action" value="pending" class="btn btn-secondary btn-sm">হোল্ড</button><?php endif; ?>
                                <button type="submit" name="action" value="deleted" class="btn btn-danger btn-sm" data-confirm="<?= e((string) ($c['user_name'] ?? '')) ?>-এর কমেন্টটি মুছে ফেলতে চান?" data-confirm-danger>মুছুন</button>
                            </span>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($reports): ?>
<div class="panel">
    <div class="panel-head">সাম্প্রতিক রিপোর্ট <span class="count"><?= count($reports) ?>টি</span></div>
    <div class="panel-body">
        <ul>
            <?php foreach ($reports as $r): ?>
            <li>কমেন্ট #<?= (int) $r['comment_id'] ?> — রিপোর্ট করেছেন <?= e((string) ($r['user_name'] ?? '')) ?> (<?= e((string) $r['created_at']) ?>)</li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/subscriptions.php — the shell handler
       itself does not act on res.refresh, so the page listens for
       repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) setTimeout(function () { location.reload(); }, 1200);
    });
})();
</script>

<?php admin_page_end(); ?>
