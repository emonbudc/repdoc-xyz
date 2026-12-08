<?php
declare(strict_types=1);

/** Repdoc Admin — Blog: comment moderation (approve / hold / delete / reports). */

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
            $notice = 'কমেন্ট আপডেট হয়েছে: ' . $action;
        }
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

admin_page_start('Blog — কমেন্ট মডারেশন', 'blogs/comments.php');
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Blog</p>
        <h1 class="admin-title">কমেন্ট মডারেশন</h1>
        <p class="admin-sub">অপেক্ষমাণ কমেন্ট: <?= (int) $pending ?>টি — অনুমোদন, হোল্ড বা মুছে ফেলা এখান থেকেই।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="blogs/index.php">← পোস্ট তালিকা</a>
</div>

<div class="adm-segments">
    <?php foreach (['pending' => 'অপেক্ষমাণ', 'approved' => 'অনুমোদিত', 'reported' => 'রিপোর্ট করা', 'all' => 'সব'] as $k => $l): ?>
        <a class="adm-seg<?= $filter === $k ? ' is-active' : '' ?>" href="?filter=<?= $k ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>

<div class="panel">
    <div class="panel-head">কমেন্ট তালিকা</div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <p style="margin:0 0 12px;font-weight:600;color:<?= $noticeOk ? '#0E7A3D' : '#B3261E' ?>"><?= e($notice) ?></p>
        <?php endif; ?>
        <?php if (!$comments): ?>
            <p>এই ফিল্টারে কোনো কমেন্ট নেই।</p>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data">
            <thead><tr>
                <th>কমেন্ট</th>
                <th>লেখক</th>
                <th>পোস্ট</th>
                <th>স্ট্যাটাস</th>
                <th>অ্যাকশন</th>
            </tr></thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <tr>
                    <td style="max-width:380px"><?= e(mb_strimwidth((string) $c['body'], 0, 220, '…')) ?>
                        <?php if ((int) $c['report_count'] > 0): ?><br><span style="color:#B3261E;font-weight:700"><?= (int) $c['report_count'] ?>টি রিপোর্ট</span><?php endif; ?>
                        <br><small><?= e((string) $c['created_at']) ?><?= (int) $c['parent_id'] > 0 ? ' · রিপ্লাই' : '' ?></small></td>
                    <td><?= e((string) ($c['user_name'] ?? '')) ?><br><small><?= e((string) ($c['user_email'] ?? '')) ?></small></td>
                    <td><a href="../../blogs/<?= e((string) $c['post_slug']) ?>/" target="_blank" rel="noopener"><?= e(mb_strimwidth((string) $c['post_title'], 0, 40, '…')) ?></a></td>
                    <td><?= e((string) $c['status']) ?></td>
                    <td style="white-space:nowrap">
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                            <?php if ($c['status'] !== 'approved'): ?><button type="submit" name="action" value="approved" class="btn btn-secondary btn-sm">Approve</button><?php endif; ?>
                            <?php if ($c['status'] === 'approved'): ?><button type="submit" name="action" value="pending" class="btn btn-secondary btn-sm">Hold</button><?php endif; ?>
                            <button type="submit" name="action" value="deleted" class="btn btn-danger btn-sm" onclick="return confirm('কমেন্টটি মুছে ফেলতে চান?')">মুছুন</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>

        <?php if ($reports): ?>
        <h3 style="margin:22px 0 8px">সাম্প্রতিক রিপোর্ট</h3>
        <ul style="margin:0;padding-left:18px">
            <?php foreach ($reports as $r): ?>
            <li>কমেন্ট #<?= (int) $r['comment_id'] ?> — রিপোর্ট করেছেন <?= e((string) ($r['user_name'] ?? '')) ?> (<?= e((string) $r['created_at']) ?>)</li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<?php admin_page_end(); ?>
