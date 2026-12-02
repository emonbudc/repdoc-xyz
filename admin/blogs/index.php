<?php
declare(strict_types=1);

/** Repdoc Admin — Blog: post list (search / status filter / actions). */

require_once dirname(__DIR__) . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/src/blog.php';

$notice = '';
$noticeOk = true;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'CSRF যাচাই ব্যর্থ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        $noticeOk = false;
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        if ($id > 0 && $action === 'delete') {
            $noticeOk = blog_admin_delete_post($id);
            $notice = $noticeOk ? 'পোস্ট মুছে ফেলা হয়েছে।' : 'মোছা যায়নি।';
        } elseif ($id > 0 && in_array($action, ['publish', 'draft', 'archive'], true)) {
            $p = blog_post_by_slug((string) ($_POST['slug'] ?? ''), true);
            if ($p) {
                $status = $action === 'publish' ? 'published' : ($action === 'draft' ? 'draft' : 'archived');
                $db = repdoc_db();
                $pub = $status === 'published' && empty($p['published_at']) ? date('Y-m-d H:i:s') : $p['published_at'];
                $db->prepare('UPDATE blog_posts SET status = ?, published_at = ?, updated_at = ? WHERE id = ?')
                   ->execute([$status, $pub, date('Y-m-d H:i:s'), $id]);
                $notice = 'স্ট্যাটাস বদলানো হয়েছে: ' . $status;
            }
        }
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$posts = blog_admin_posts($q, $status);
$pendingComments = blog_pending_comment_count();

admin_page_start('Blog — সব পোস্ট', 'blogs/index.php');
?>

<div class="panel">
    <div class="panel-head">Blog — পোস্ট তালিকা</div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <p style="margin:0 0 12px;font-weight:600;color:<?= $noticeOk ? '#0E7A3D' : '#B3261E' ?>"><?= e($notice) ?></p>
        <?php endif; ?>
        <p style="margin:0 0 14px">
            <a class="btn" href="edit.php">+ নতুন পোস্ট লিখুন</a>
            <a class="btn" href="comments.php" style="margin-left:8px">কমেন্ট মডারেশন<?php if ($pendingComments > 0): ?> (<?= (int) $pendingComments ?>টি অপেক্ষমাণ)<?php endif; ?></a>
            <a class="btn" href="categories.php" style="margin-left:8px">ক্যাটাগরি ও ট্যাগ</a>
            <a class="btn" href="../../blogs/" target="_blank" rel="noopener" style="margin-left:8px">পাবলিক ব্লগ দেখুন</a>
        </p>
        <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="শিরোনাম বা slug খুঁজুন…" style="padding:8px 12px;border:1px solid #CBD5E1;border-radius:8px;min-width:220px">
            <select name="status" style="padding:8px 12px;border:1px solid #CBD5E1;border-radius:8px">
                <option value="">সব স্ট্যাটাস</option>
                <?php foreach (['published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled', 'archived' => 'Archived'] as $v => $l): ?>
                <option value="<?= $v ?>"<?= $status === $v ? ' selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">খুঁজুন</button>
        </form>
        <?php if (!$posts): ?>
            <p>কোনো পোস্ট পাওয়া যায়নি।</p>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table class="table" style="width:100%;border-collapse:collapse">
            <thead><tr>
                <th style="text-align:left;padding:8px">শিরোনাম</th>
                <th style="text-align:left;padding:8px">ক্যাটাগরি</th>
                <th style="text-align:left;padding:8px">স্ট্যাটাস</th>
                <th style="text-align:right;padding:8px">Views</th>
                <th style="text-align:right;padding:8px">কমেন্ট</th>
                <th style="text-align:left;padding:8px">আপডেট</th>
                <th style="text-align:left;padding:8px">অ্যাকশন</th>
            </tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <tr style="border-top:1px solid #E2E8F0">
                    <td style="padding:8px"><strong><?= e((string) $p['title']) ?></strong><br><small>/blogs/<?= e((string) $p['slug']) ?>/<?= !empty($p['featured']) ? ' · ★ Featured' : '' ?></small></td>
                    <td style="padding:8px"><?= e((string) ($p['cat_name'] ?? '—')) ?></td>
                    <td style="padding:8px"><?= e((string) $p['status']) ?><?php if ($p['status'] === 'scheduled' && !empty($p['published_at'])): ?><br><small><?= e((string) $p['published_at']) ?></small><?php endif; ?></td>
                    <td style="padding:8px;text-align:right"><?= (int) $p['views'] ?></td>
                    <td style="padding:8px;text-align:right"><?= (int) $p['comment_total'] ?><?php if ((int) $p['comment_pending'] > 0): ?> <span style="color:#B3261E;font-weight:700">(<?= (int) $p['comment_pending'] ?> pending)</span><?php endif; ?></td>
                    <td style="padding:8px"><?= e(substr((string) $p['updated_at'], 0, 10)) ?></td>
                    <td style="padding:8px;white-space:nowrap">
                        <a href="edit.php?id=<?= (int) $p['id'] ?>">এডিট</a> ·
                        <?php if ($p['status'] === 'published'): ?><a href="../../blogs/<?= e((string) $p['slug']) ?>/" target="_blank" rel="noopener">দেখুন</a> ·<?php endif; ?>
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="slug" value="<?= e((string) $p['slug']) ?>">
                            <?php if ($p['status'] !== 'published'): ?><button type="submit" name="action" value="publish" style="background:none;border:none;color:#1E4FE0;cursor:pointer;padding:0">Publish</button> ·<?php endif; ?>
                            <?php if ($p['status'] === 'published'): ?><button type="submit" name="action" value="draft" style="background:none;border:none;color:#1E4FE0;cursor:pointer;padding:0">Draft</button> ·<?php endif; ?>
                            <button type="submit" name="action" value="delete" onclick="return confirm('পোস্টটি স্থায়ীভাবে মুছে ফেলতে চান?')" style="background:none;border:none;color:#B3261E;cursor:pointer;padding:0">মুছুন</button>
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

<?php admin_page_end(); ?>
