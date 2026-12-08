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
$allPosts = blog_admin_posts('', '');
$statTotal = count($allPosts);
$statPub = $statDraft = 0;
foreach ($allPosts as $ap) {
    if (($ap['status'] ?? '') === 'published') $statPub++;
    if (($ap['status'] ?? '') === 'draft') $statDraft++;
}
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Blog</p>
        <h1 class="admin-title">ব্লগ পোস্ট ম্যানেজ</h1>
        <p class="admin-sub">সব পোস্ট, স্ট্যাটাস ও কমেন্ট এক জায়গায়।</p>
    </div>
    <div>
        <a class="btn btn-primary btn-sm" href="blogs/edit.php">+ নতুন পোস্ট</a>
        <a class="btn btn-secondary btn-sm" href="../../blogs/" target="_blank" rel="noopener">পাবলিক ব্লগ</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-file"/></svg></span>
        <span class="stat-text"><span class="k">মোট পোস্ট</span><span class="v"><?= number_format($statTotal) ?></span><span class="s">সব স্ট্যাটাস মিলিয়ে</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">Published</span><span class="v"><?= number_format($statPub) ?></span><span class="s">লাইভ পোস্ট</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-layout"/></svg></span>
        <span class="stat-text"><span class="k">Draft</span><span class="v"><?= number_format($statDraft) ?></span><span class="s">অপ্রকাশিত</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-mail"/></svg></span>
        <span class="stat-text"><span class="k">পেন্ডিং কমেন্ট</span><span class="v"><?= number_format($pendingComments) ?></span><span class="s">মডারেশনের অপেক্ষায়</span></span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">পোস্ট তালিকা <span class="count"><?= count($posts) ?>টি</span>
        <span style="margin-inline-start:auto;display:inline-flex;gap:8px">
            <a class="btn btn-secondary btn-sm" href="blogs/comments.php">কমেন্ট মডারেশন<?= $pendingComments > 0 ? ' (' . (int) $pendingComments . ')' : '' ?></a>
            <a class="btn btn-secondary btn-sm" href="blogs/categories.php">ক্যাটাগরি ও ট্যাগ</a>
        </span>
    </div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <p style="margin:0 0 12px;font-weight:600;color:<?= $noticeOk ? '#0E7A3D' : '#B3261E' ?>"><?= e($notice) ?></p>
        <?php endif; ?>
        <form class="filter-bar" method="get" style="margin-bottom:14px">
            <div class="field" style="flex:1 1 220px">
                <label for="bq">খুঁজুন</label>
                <input type="search" id="bq" name="q" value="<?= e($q) ?>" placeholder="শিরোনাম বা slug খুঁজুন…">
            </div>
            <div class="field">
                <label for="bstatus">স্ট্যাটাস</label>
                <select id="bstatus" name="status">
                    <option value="">সব স্ট্যাটাস</option>
                    <?php foreach (['published' => 'Published', 'draft' => 'Draft', 'scheduled' => 'Scheduled', 'archived' => 'Archived'] as $v => $l): ?>
                    <option value="<?= $v ?>"<?= $status === $v ? ' selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="flex:0 0 auto">
                <button class="btn btn-primary btn-sm" type="submit">খুঁজুন</button>
            </div>
        </form>
        <?php if (!$posts): ?>
            <div class="empty-state-sm">কোনো পোস্ট পাওয়া যায়নি।</div>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data adm-blog-table">
            <thead><tr>
                <th>কভার</th>
                <th>শিরোনাম</th>
                <th>ক্যাটাগরি</th>
                <th>স্ট্যাটাস</th>
                <th style="text-align:right">Views</th>
                <th style="text-align:right">কমেন্ট</th>
                <th>আপডেট</th>
                <th>অ্যাকশন</th>
            </tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <?php
                $stCls = ['published' => 'pill-approved', 'draft' => 'pill-user', 'scheduled' => 'pill-pending', 'archived' => 'pill-rejected'][(string) $p['status']] ?? '';
                ?>
                <tr>
                    <td>
                        <?php if (!empty($p['cover_image'])): ?>
                            <img class="adm-blog-thumb" src="../../<?= e((string) $p['cover_image']) ?>" alt="">
                        <?php else: ?>
                            <span class="adm-blog-thumb is-none"><span class="material-icons">image</span></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="cell-name adm-blog-title"><?= e((string) $p['title']) ?></span><span class="adm-blog-slug">/blogs/<?= e((string) $p['slug']) ?>/<?= !empty($p['featured']) ? ' · ★ Featured' : '' ?></span></td>
                    <td><?= e((string) ($p['cat_name'] ?? '—')) ?></td>
                    <td><span class="pill <?= $stCls ?>"><?= e((string) $p['status']) ?></span><?php if ($p['status'] === 'scheduled' && !empty($p['published_at'])): ?><span class="cell-sub"><?= e((string) $p['published_at']) ?></span><?php endif; ?></td>
                    <td style="text-align:right"><?= (int) $p['views'] ?></td>
                    <td style="text-align:right"><?= (int) $p['comment_total'] ?><?php if ((int) $p['comment_pending'] > 0): ?> <span style="color:#B3261E;font-weight:700">(<?= (int) $p['comment_pending'] ?> pending)</span><?php endif; ?></td>
                    <td class="cell-sub"><?= e(substr((string) $p['updated_at'], 0, 10)) ?></td>
                    <td style="white-space:nowrap">
                        <a class="btn btn-secondary btn-sm" href="blogs/edit.php?id=<?= (int) $p['id'] ?>">এডিট</a>
                        <?php if ($p['status'] === 'published'): ?><a class="btn btn-ghost btn-sm" href="../../blogs/<?= e((string) $p['slug']) ?>/" target="_blank" rel="noopener">দেখুন</a><?php endif; ?>
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="slug" value="<?= e((string) $p['slug']) ?>">
                            <?php if ($p['status'] !== 'published'): ?><button type="submit" name="action" value="publish" class="btn btn-secondary btn-sm">Publish</button><?php endif; ?>
                            <?php if ($p['status'] === 'published'): ?><button type="submit" name="action" value="draft" class="btn btn-secondary btn-sm">Draft</button><?php endif; ?>
                            <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('পোস্টটি স্থায়ীভাবে মুছে ফেলতে চান?')">মুছুন</button>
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
