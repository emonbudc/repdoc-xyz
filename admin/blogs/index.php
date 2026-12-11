<?php
declare(strict_types=1);

/** Repdoc Admin — Blog: post list (search / status filter / actions).
 *
 * Group 4 admin-theme conversion, 2026-12-11: shared .admin-page-head /
 * .stat-grid / .panel / .admin-filterbar / .admin-table + card-rows /
 * .admin-chip-status / .admin-empty; row actions via data-live with the
 * repdoc:live-applied reload listener for stale content. No inline
 * styles, no own style block. Backend logic unchanged.
 */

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
                $notice = 'স্ট্যাটাস বদলানো হয়েছে: ' . ['published' => 'প্রকাশিত', 'draft' => 'খসড়া', 'archived' => 'আর্কাইভ'][$status] . '।';
            }
        }
    }
    /* Live (Ajax) finish for data-live forms: JSON + page refresh, following
       the admin/subscriptions.php precedent. The no-JS path keeps the
       existing in-page notice. */
    if (admin_live_request()) {
        admin_live_json([
            'ok'      => $notice !== '' && $noticeOk,
            'message' => $notice !== '' ? $notice : 'পোস্টটি পাওয়া যায়নি।',
            'refresh' => true,
            'url'     => 'blogs/index.php',
        ]);
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$posts = blog_admin_posts($q, $status);
$pendingComments = blog_pending_comment_count();

admin_page_start('ব্লগ — সব পোস্ট', 'blogs/index.php');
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
        <p class="kicker">ব্লগ</p>
        <h1 class="admin-title">ব্লগ পোস্ট ম্যানেজ</h1>
        <p class="admin-sub">সব পোস্ট, স্ট্যাটাস ও কমেন্ট এক জায়গায়।</p>
    </div>
    <div>
        <a class="btn btn-primary btn-sm" href="blogs/edit.php"><span class="material-icons" aria-hidden="true">add</span> নতুন পোস্ট</a>
        <a class="btn btn-secondary btn-sm" href="../../blogs/" target="_blank" rel="noopener"><span class="material-icons" aria-hidden="true">open_in_new</span> পাবলিক ব্লগ</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-file"/></svg></span>
        <span class="stat-text"><span class="k">মোট পোস্ট</span><span class="v"><?= number_format($statTotal) ?></span><span class="s">সব স্ট্যাটাস মিলিয়ে</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">প্রকাশিত</span><span class="v"><?= number_format($statPub) ?></span><span class="s">লাইভ পোস্ট</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-layout"/></svg></span>
        <span class="stat-text"><span class="k">খসড়া</span><span class="v"><?= number_format($statDraft) ?></span><span class="s">অপ্রকাশিত</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-mail"/></svg></span>
        <span class="stat-text"><span class="k">পেন্ডিং কমেন্ট</span><span class="v"><?= number_format($pendingComments) ?></span><span class="s">মডারেশনের অপেক্ষায়</span></span>
    </div>
</div>

<div class="panel">
    <div class="panel-head">পোস্ট তালিকা <span class="count"><?= count($posts) ?>টি</span>
        <a class="btn btn-secondary btn-sm" href="blogs/comments.php"><span class="material-icons" aria-hidden="true">comment</span> কমেন্ট মডারেশন<?= $pendingComments > 0 ? ' (' . (int) $pendingComments . ')' : '' ?></a>
        <a class="btn btn-secondary btn-sm" href="blogs/categories.php"><span class="material-icons" aria-hidden="true">category</span> ক্যাটাগরি ও ট্যাগ</a>
    </div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <div class="alert <?= $noticeOk ? 'alert-success' : 'alert-error' ?>" role="status"><?= e($notice) ?></div>
        <?php endif; ?>
        <form class="admin-filterbar" method="get" role="search">
            <div class="admin-search">
                <span class="material-icons" aria-hidden="true">search</span>
                <input type="search" id="bq" name="q" value="<?= e($q) ?>" placeholder="শিরোনাম বা slug খুঁজুন…" aria-label="শিরোনাম বা slug খুঁজুন">
            </div>
            <div class="field">
                <label for="bstatus">স্ট্যাটাস</label>
                <select id="bstatus" name="status">
                    <option value="">সব স্ট্যাটাস</option>
                    <?php foreach (['published' => 'প্রকাশিত', 'draft' => 'খসড়া', 'scheduled' => 'নির্ধারিত', 'archived' => 'আর্কাইভ'] as $v => $l): ?>
                    <option value="<?= $v ?>"<?= $status === $v ? ' selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">খুঁজুন</button>
        </form>
        <?php if (!$posts): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">article</span></div>
                <div class="ae-title">কোনো পোস্ট পাওয়া যায়নি</div>
                <div class="ae-text">খোঁজার শব্দ বা স্ট্যাটাস ফিল্টার বদলে আবার চেষ্টা করুন, অথবা নতুন পোস্ট লিখুন।</div>
                <a class="btn btn-primary" href="blogs/edit.php">নতুন পোস্ট</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
        <table class="data adm-blog-table admin-table admin-table--cards">
            <thead><tr>
                <th>কভার</th>
                <th>শিরোনাম</th>
                <th>ক্যাটাগরি</th>
                <th>স্ট্যাটাস</th>
                <th class="num">ভিউ</th>
                <th class="num">কমেন্ট</th>
                <th>আপডেট</th>
                <th>অ্যাকশন</th>
            </tr></thead>
            <tbody>
            <?php foreach ($posts as $p): ?>
                <?php
                $stChip = ['published' => 'is-approved', 'draft' => 'is-muted', 'scheduled' => 'is-pending', 'archived' => 'is-revoked'][(string) $p['status']] ?? 'is-muted';
                ?>
                <tr>
                    <td data-label="কভার">
                        <?php if (!empty($p['cover_image'])): ?>
                            <img class="adm-blog-thumb" src="../../<?= e((string) $p['cover_image']) ?>" alt="">
                        <?php else: ?>
                            <span class="adm-blog-thumb is-none"><span class="material-icons">image</span></span>
                        <?php endif; ?>
                    </td>
                    <td class="admin-cell-title"><span class="cell-name adm-blog-title"><?= e((string) $p['title']) ?></span><span class="adm-blog-slug">/blogs/<?= e((string) $p['slug']) ?>/<?= !empty($p['featured']) ? ' · ফিচার্ড' : '' ?></span></td>
                    <td data-label="ক্যাটাগরি"><?= e((string) ($p['cat_name'] ?? '—')) ?></td>
                    <td data-label="স্ট্যাটাস"><span class="admin-chip-status <?= $stChip ?>"><?= e(['published' => 'প্রকাশিত', 'draft' => 'খসড়া', 'scheduled' => 'নির্ধারিত', 'archived' => 'আর্কাইভ'][(string) $p['status']] ?? (string) $p['status']) ?></span><?php if ($p['status'] === 'scheduled' && !empty($p['published_at'])): ?><span class="cell-sub"><?= e((string) $p['published_at']) ?></span><?php endif; ?></td>
                    <td class="num" data-label="ভিউ"><?= (int) $p['views'] ?></td>
                    <td class="num" data-label="কমেন্ট"><?= (int) $p['comment_total'] ?><?php if ((int) $p['comment_pending'] > 0): ?> <span class="admin-chip-status is-pending"><?= (int) $p['comment_pending'] ?>টি অপেক্ষমাণ</span><?php endif; ?></td>
                    <td data-label="আপডেট"><span class="cell-sub"><?= e(substr((string) $p['updated_at'], 0, 10)) ?></span></td>
                    <td class="admin-actions">
                        <span class="admin-row-actions">
                            <a class="btn btn-ghost btn-sm" href="blogs/edit.php?id=<?= (int) $p['id'] ?>">এডিট</a>
                            <?php if ($p['status'] === 'published'): ?><a class="btn btn-ghost btn-sm" href="../../blogs/<?= e((string) $p['slug']) ?>/" target="_blank" rel="noopener">দেখুন</a><?php endif; ?>
                            <form method="post" data-live>
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="slug" value="<?= e((string) $p['slug']) ?>">
                                <span class="admin-row-actions">
                                    <?php if ($p['status'] !== 'published'): ?><button type="submit" name="action" value="publish" class="btn btn-secondary btn-sm">প্রকাশ করুন</button><?php endif; ?>
                                    <?php if ($p['status'] === 'published'): ?><button type="submit" name="action" value="draft" class="btn btn-secondary btn-sm">খসড়া করুন</button><?php endif; ?>
                                    <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm" data-confirm="«<?= e((string) $p['title']) ?>» পোস্টটি স্থায়ীভাবে মুছে ফেলতে চান?" data-confirm-danger>মুছুন</button>
                                </span>
                            </form>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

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
