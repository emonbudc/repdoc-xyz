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

<div class="panel">
    <div class="panel-head">Blog — কমেন্ট মডারেশন (অপেক্ষমাণ: <?= (int) $pending ?>)</div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <p style="margin:0 0 12px;font-weight:600;color:<?= $noticeOk ? '#0E7A3D' : '#B3261E' ?>"><?= e($notice) ?></p>
        <?php endif; ?>
        <p style="margin:0 0 14px">
            <?php foreach (['pending' => 'অপেক্ষমাণ', 'approved' => 'অনুমোদিত', 'reported' => 'রিপোর্ট করা', 'all' => 'সব'] as $k => $l): ?>
                <a class="btn" href="?filter=<?= $k ?>" style="<?= $filter === $k ? 'outline:2px solid #0B1424' : 'opacity:.75' ?>"><?= $l ?></a>
            <?php endforeach; ?>
            <a class="btn" href="index.php" style="opacity:.75">← পোস্ট তালিকা</a>
        </p>
        <?php if (!$comments): ?>
            <p>এই ফিল্টারে কোনো কমেন্ট নেই।</p>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table class="table" style="width:100%;border-collapse:collapse">
            <thead><tr>
                <th style="text-align:left;padding:8px">কমেন্ট</th>
                <th style="text-align:left;padding:8px">লেখক</th>
                <th style="text-align:left;padding:8px">পোস্ট</th>
                <th style="text-align:left;padding:8px">স্ট্যাটাস</th>
                <th style="text-align:left;padding:8px">অ্যাকশন</th>
            </tr></thead>
            <tbody>
            <?php foreach ($comments as $c): ?>
                <tr style="border-top:1px solid #E2E8F0;vertical-align:top">
                    <td style="padding:8px;max-width:380px"><?= e(mb_strimwidth((string) $c['body'], 0, 220, '…')) ?>
                        <?php if ((int) $c['report_count'] > 0): ?><br><span style="color:#B3261E;font-weight:700">⚑ <?= (int) $c['report_count'] ?>টি রিপোর্ট</span><?php endif; ?>
                        <br><small><?= e((string) $c['created_at']) ?><?= (int) $c['parent_id'] > 0 ? ' · রিপ্লাই' : '' ?></small></td>
                    <td style="padding:8px"><?= e((string) ($c['user_name'] ?? '')) ?><br><small><?= e((string) ($c['user_email'] ?? '')) ?></small></td>
                    <td style="padding:8px"><a href="../../blogs/<?= e((string) $c['post_slug']) ?>/" target="_blank" rel="noopener"><?= e(mb_strimwidth((string) $c['post_title'], 0, 40, '…')) ?></a></td>
                    <td style="padding:8px"><?= e((string) $c['status']) ?></td>
                    <td style="padding:8px;white-space:nowrap">
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?><input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                            <?php if ($c['status'] !== 'approved'): ?><button type="submit" name="action" value="approved" style="background:none;border:none;color:#0E7A3D;cursor:pointer;padding:0;font-weight:700">Approve</button> ·<?php endif; ?>
                            <?php if ($c['status'] === 'approved'): ?><button type="submit" name="action" value="pending" style="background:none;border:none;color:#B45309;cursor:pointer;padding:0">Hold</button> ·<?php endif; ?>
                            <button type="submit" name="action" value="deleted" onclick="return confirm('কমেন্টটি মুছে ফেলতে চান?')" style="background:none;border:none;color:#B3261E;cursor:pointer;padding:0">মুছুন</button>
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
