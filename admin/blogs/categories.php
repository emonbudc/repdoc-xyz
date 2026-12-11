<?php
declare(strict_types=1);

/** Repdoc Admin — Blog: categories (name/description drive the category
 *  page's SEO) + tag list.
 *
 * Group 4 admin-theme conversion, 2026-12-11: shared .panel /
 * .admin-table + card-rows / .admin-chip-status / .admin-empty /
 * .admin-chip; all forms submit via data-live with the
 * repdoc:live-applied reload listener for stale content. No inline
 * styles, no own style block. Backend logic unchanged.
 */

require_once dirname(__DIR__) . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/src/blog.php';

blog_ensure_tables();
$db = repdoc_db();
$notice = '';
$noticeOk = true;
$fieldErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $db) {
    if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'CSRF যাচাই ব্যর্থ।';
        $noticeOk = false;
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save') {
            $cid = (int) ($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name_bn'] ?? ''));
            $slug = blog_slugify((string) ($_POST['slug'] ?? ''));
            if ($slug === 'post') $slug = blog_slugify($name);
            $desc = trim((string) ($_POST['description'] ?? ''));
            $sort = (int) ($_POST['sort_order'] ?? 0);
            if ($name !== '' && $slug !== '') {
                if ($cid > 0) {
                    $db->prepare('UPDATE blog_categories SET slug = ?, name_bn = ?, description = ?, sort_order = ? WHERE id = ?')
                       ->execute([$slug, $name, $desc, $sort, $cid]);
                } else {
                    $db->prepare('INSERT INTO blog_categories (slug, name_bn, description, sort_order) VALUES (?, ?, ?, ?)')
                       ->execute([$slug, $name, $desc, $sort]);
                }
                $notice = 'ক্যাটাগরি সংরক্ষিত হয়েছে।';
            } else {
                $notice = 'নাম ও স্লাগ দরকার।'; $noticeOk = false;
                if ($name === '') $fieldErrors['name_bn'] = 'ক্যাটাগরির নাম দিন।';
                if ($slug === '') $fieldErrors['slug'] = 'স্লাগ দিন (ইংরেজি অক্ষরে)।';
            }
        } elseif ($action === 'delete') {
            $cid = (int) ($_POST['id'] ?? 0);
            $used = (int) $db->query("SELECT COUNT(*) FROM blog_posts WHERE category_id = $cid")->fetchColumn();
            if ($used > 0) { $notice = 'এই ক্যাটাগরিতে পোস্ট আছে — আগে পোস্টগুলো সরান।'; $noticeOk = false; }
            else {
                $db->prepare('DELETE FROM blog_categories WHERE id = ?')->execute([$cid]);
                $notice = 'ক্যাটাগরি মুছে ফেলা হয়েছে।';
            }
        } elseif ($action === 'delete_tag') {
            $tid = (int) ($_POST['id'] ?? 0);
            $db->prepare('DELETE FROM blog_post_tags WHERE tag_id = ?')->execute([$tid]);
            $db->prepare('DELETE FROM blog_tags WHERE id = ?')->execute([$tid]);
            $notice = 'ট্যাগ মুছে ফেলা হয়েছে।';
        }
    }
    /* Live (Ajax) finish for data-live forms: JSON + page refresh, following
       the admin/subscriptions.php precedent. The no-JS path keeps the
       existing in-page notice. */
    if (admin_live_request()) {
        $payload = [
            'ok'      => $notice !== '' && $noticeOk && $fieldErrors === [],
            'message' => $notice !== '' ? $notice : 'কিছুই বদলায়নি — আবার চেষ্টা করুন।',
            'refresh' => true,
            'url'     => 'blogs/categories.php',
        ];
        if ($fieldErrors !== []) $payload['fields'] = $fieldErrors;
        admin_live_json($payload);
    }
}

$categories = blog_categories();
$tags = blog_all_tags();
$edit = null;
if (isset($_GET['edit'])) {
    foreach ($categories as $c) if ((int) $c['id'] === (int) $_GET['edit']) $edit = $c;
}

admin_page_start('ব্লগ — ক্যাটাগরি ও ট্যাগ', 'blogs/categories.php');
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">ব্লগ</p>
        <h1 class="admin-title">ক্যাটাগরি ও ট্যাগ</h1>
        <p class="admin-sub">ব্লগের ক্যাটাগরি ও ট্যাগ ব্যবস্থাপনা।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="blogs/index.php"><span class="material-icons" aria-hidden="true">arrow_back</span> পোস্ট তালিকা</a>
</div>

<div class="panel">
    <div class="panel-head">ক্যাটাগরি <span class="count"><?= count($categories) ?>টি</span></div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <div class="alert <?= $noticeOk ? 'alert-success' : 'alert-error' ?>" role="status"><?= e($notice) ?></div>
        <?php endif; ?>
        <p class="adm-note">ক্যাটাগরির <strong>description</strong>-টাই ক্যাটাগরি পেজের meta description ও পরিচিতি হিসেবে যায় — প্রতিটির জন্য আলাদা বাংলা বর্ণনা রাখুন।</p>
        <?php if (!$categories): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">category</span></div>
                <div class="ae-title">এখনো কোনো ক্যাটাগরি নেই</div>
                <div class="ae-text">নিচের ফর্ম থেকে প্রথম ক্যাটাগরিটি যোগ করুন।</div>
            </div>
        <?php else: ?>
        <div class="table-wrap">
        <table class="admin-table admin-table--cards">
            <thead><tr><th>নাম</th><th>স্লাগ</th><th>বর্ণনা</th><th class="num">পোস্ট</th><th>অ্যাকশন</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td class="admin-cell-title"><span class="cell-name"><?= e((string) $c['name_bn']) ?></span></td>
                    <td data-label="স্লাগ"><?= e((string) $c['slug']) ?></td>
                    <td class="wrap" data-label="বর্ণনা"><?= e(mb_strimwidth((string) $c['description'], 0, 120, '…')) ?></td>
                    <td class="num" data-label="পোস্ট"><?= (int) ($c['post_count'] ?? 0) ?></td>
                    <td class="admin-actions">
                        <span class="admin-row-actions">
                            <a class="btn btn-ghost btn-sm" href="blogs/categories.php?edit=<?= (int) $c['id'] ?>">এডিট</a>
                            <a class="btn btn-ghost btn-sm" href="../../blogs/category/<?= e((string) $c['slug']) ?>/" target="_blank" rel="noopener">দেখুন</a>
                            <form method="post" data-live>
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <span class="admin-row-actions"><button type="submit" class="btn btn-danger btn-sm" data-confirm="«<?= e((string) $c['name_bn']) ?>» ক্যাটাগরিটি মুছতে চান?" data-confirm-danger>মুছুন</button></span>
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

<div class="panel">
    <div class="panel-head"><?= $edit ? 'ক্যাটাগরি এডিট' : 'নতুন ক্যাটাগরি' ?></div>
    <div class="panel-body">
        <form method="post" id="blog-cat-form" data-live>
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <div class="field"><label for="c-name">নাম (বাংলা)</label><input type="text" id="c-name" name="name_bn" required value="<?= e((string) ($edit['name_bn'] ?? '')) ?>"></div>
            <div class="field"><label for="c-slug">স্লাগ (ইংরেজি)</label><input type="text" id="c-slug" name="slug" value="<?= e((string) ($edit['slug'] ?? '')) ?>"></div>
            <div class="field"><label for="c-desc">বর্ণনা (বাংলা — SEO)</label><textarea id="c-desc" name="description" rows="3"><?= e((string) ($edit['description'] ?? '')) ?></textarea></div>
            <div class="field"><label for="c-sort">ক্রম</label><input type="number" id="c-sort" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 0) ?>"></div>
            <div class="field">
                <button class="btn btn-primary" type="submit">সংরক্ষণ করুন</button>
                <?php if ($edit): ?><a class="btn btn-ghost" href="blogs/categories.php">বাতিল</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">ট্যাগ <span class="count"><?= count($tags) ?>টি</span></div>
    <div class="panel-body">
        <?php if (!$tags): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">sell</span></div>
            <div class="ae-title">এখনো কোনো ট্যাগ নেই</div>
            <div class="ae-text">পোস্ট এডিটরে ট্যাগ দিলে এখানে আসবে।</div>
            <a class="btn btn-primary" href="blogs/index.php">পোস্ট তালিকা</a>
        </div>
        <?php else: ?>
        <div class="adm-stat-chips">
        <?php foreach ($tags as $t): ?>
            <span class="adm-chip adm-chip-cat">#<?= e((string) $t['name']) ?>
            <form method="post" data-live><?= csrf_field() ?><input type="hidden" name="action" value="delete_tag"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button type="submit" class="admin-icon-btn is-danger" data-confirm="«<?= e((string) $t['name']) ?>» ট্যাগটি মুছতে চান?" data-confirm-danger title="মুছুন" aria-label="ট্যাগ মুছুন: <?= e((string) $t['name']) ?>"><span class="material-icons" aria-hidden="true">close</span></button></form></span>
        <?php endforeach; ?>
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
