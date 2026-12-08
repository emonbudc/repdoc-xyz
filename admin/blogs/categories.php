<?php
declare(strict_types=1);

/** Repdoc Admin — Blog: categories (name/description drive the category
 *  page's SEO) + tag list. */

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
            } else { $notice = 'নাম ও slug দরকার।'; $noticeOk = false; }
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
}

$categories = blog_categories();
$tags = blog_all_tags();
$edit = null;
if (isset($_GET['edit'])) {
    foreach ($categories as $c) if ((int) $c['id'] === (int) $_GET['edit']) $edit = $c;
}

admin_page_start('Blog — ক্যাটাগরি ও ট্যাগ', 'blogs/categories.php');
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Blog</p>
        <h1 class="admin-title">ক্যাটাগরি ও ট্যাগ</h1>
        <p class="admin-sub">ব্লগের ক্যাটাগরি ও ট্যাগ ব্যবস্থাপনা।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="blogs/index.php">← পোস্ট তালিকা</a>
</div>

<div class="panel">
    <div class="panel-head">ক্যাটাগরি</div>
    <div class="panel-body">
        <?php if ($notice !== ''): ?>
            <p style="margin:0 0 12px;font-weight:600;color:<?= $noticeOk ? '#0E7A3D' : '#B3261E' ?>"><?= e($notice) ?></p>
        <?php endif; ?>
        <p style="margin:0 0 12px;color:#475569">ক্যাটাগরির <strong>description</strong>-টাই ক্যাটাগরি পেজের meta description ও পরিচিতি হিসেবে যায় — প্রতিটির জন্য আলাদা বাংলা বর্ণনা রাখুন।</p>
        <div class="table-wrap" style="margin-bottom:18px">
        <table class="data">
            <thead><tr><th>নাম</th><th>Slug</th><th>বর্ণনা</th><th style="text-align:right">পোস্ট</th><th>অ্যাকশন</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><span class="cell-name"><?= e((string) $c['name_bn']) ?></span></td>
                    <td><?= e((string) $c['slug']) ?></td>
                    <td style="max-width:340px"><?= e(mb_strimwidth((string) $c['description'], 0, 120, '…')) ?></td>
                    <td style="text-align:right"><?= (int) ($c['post_count'] ?? 0) ?></td>
                    <td style="white-space:nowrap">
                        <a class="btn btn-secondary btn-sm" href="?edit=<?= (int) $c['id'] ?>">এডিট</a>
                        <a class="btn btn-secondary btn-sm" href="../../blogs/category/<?= e((string) $c['slug']) ?>/" target="_blank" rel="noopener">দেখুন</a>
                        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('ক্যাটাগরি মুছতে চান?')">মুছুন</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <h3 style="margin:0 0 10px"><?= $edit ? 'ক্যাটাগরি এডিট' : 'নতুন ক্যাটাগরি' ?></h3>
        <form method="post" id="blog-cat-form" style="max-width:560px">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
            <p style="margin:0 0 10px"><label>নাম (বাংলা)</label><br><input type="text" name="name_bn" required value="<?= e((string) ($edit['name_bn'] ?? '')) ?>"></p>
            <p style="margin:0 0 10px"><label>Slug (ইংরেজি)</label><br><input type="text" name="slug" value="<?= e((string) ($edit['slug'] ?? '')) ?>"></p>
            <p style="margin:0 0 10px"><label>Description (বাংলা — SEO)</label><br><textarea name="description" rows="3"><?= e((string) ($edit['description'] ?? '')) ?></textarea></p>
            <p style="margin:0 0 12px"><label>ক্রম (sort order)</label><br><input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 0) ?>" style="width:110px"></p>
            <button class="btn btn-primary" type="submit">সংরক্ষণ করুন</button>
            <?php if ($edit): ?><a href="blogs/categories.php" style="margin-left:10px">বাতিল</a><?php endif; ?>
        </form>
    </div>
</div>

<div class="panel" style="margin-top:18px">
    <div class="panel-head">ট্যাগ</div>
    <div class="panel-body">
        <?php if (!$tags): ?><p>এখনো কোনো ট্যাগ নেই — পোস্ট এডিটরে ট্যাগ দিলে এখানে আসবে।</p>
        <?php else: ?>
        <p style="margin:0;line-height:2.2">
        <?php foreach ($tags as $t): ?>
            <span class="adm-chip adm-chip-cat" style="margin:0 6px 6px 0">#<?= e((string) $t['name']) ?>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_tag"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button type="submit" onclick="return confirm('ট্যাগ মুছতে চান?')" title="মুছুন" style="background:none;border:none;color:#B3261E;cursor:pointer;padding:0">×</button></form></span>
        <?php endforeach; ?>
        </p>
        <?php endif; ?>
    </div>
</div>

<?php admin_page_end(); ?>
