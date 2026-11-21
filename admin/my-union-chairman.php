<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'Session expired — please try again.', 'my-union-chairman.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save-info') {
        $ok = repdoc_union_profile_save([
            'name'  => (string) ($_POST['name'] ?? ''),
            'title' => (string) ($_POST['title'] ?? ''),
            'phone' => (string) ($_POST['phone'] ?? ''),
            'nid'   => (string) ($_POST['nid'] ?? ''),
        ]);
        repdoc_union_done(
            $ok ? 'ok' : 'error',
            $ok ? 'Chairman information saved.' : 'Could not save — love/my-union is not writable.',
            'my-union-chairman.php'
        );
    }

    if ($action === 'upload-photo') {
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            repdoc_union_done('error', 'No photo received.', 'my-union-chairman.php');
        }
        if ((int) ($file['size'] ?? 0) <= 0 || (int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            repdoc_union_done('error', 'Photo must be 1 B – 5 MB.', 'my-union-chairman.php');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $info = $tmp !== '' ? @getimagesize($tmp) : false;
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        $ext = $info !== false ? (string) ($map[(int) $info[2]] ?? '') : '';
        if ($ext === '') {
            repdoc_union_done('error', 'Photo must be JPG, PNG, WebP or GIF.', 'my-union-chairman.php');
        }
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) {
            repdoc_union_done('error', 'Storage folder is not writable.', 'my-union-chairman.php');
        }
        $old = repdoc_union_photo_path();
        $target = $root . '/photo.' . $ext;
        if (!is_uploaded_file($tmp) || !@move_uploaded_file($tmp, $target)) {
            repdoc_union_done('error', 'Photo upload failed — please retry.', 'my-union-chairman.php');
        }
        @chmod($target, 0644);
        if ($old !== '' && $old !== $target) @unlink($old);
        repdoc_union_done('ok', 'Chairman photo updated.', 'my-union-chairman.php');
    }

    if ($action === 'remove-photo') {
        $photo = repdoc_union_photo_path();
        if ($photo !== '' && @unlink($photo)) {
            repdoc_union_done('ok', 'Chairman photo removed.', 'my-union-chairman.php');
        }
        repdoc_union_done('error', 'No photo to remove.', 'my-union-chairman.php');
    }

    redirect('my-union-chairman.php');
}

admin_page_start('My Union — Chairman', 'my-union-chairman.php');
admin_notice();

$profile = repdoc_union_profile();
$photo = repdoc_union_photo_path();
$photoVersion = $photo !== '' ? filemtime($photo) . '-' . filesize($photo) : '0';

?>

<div class="muf-page" id="muChairman">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon('id') ?></div>
        <div class="muf-head-text">
            <h1>My Union – Chairman</h1>
            <p>চেয়ারম্যানের তথ্য ও ছবি পরিচালনা করুন</p>
        </div>
        <nav class="muf-crumb-pill" aria-label="Breadcrumb">
            <a href="index.php" aria-label="Dashboard"><?= muf_icon('home') ?></a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <a href="my-union-chairman.php">My Union</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now">Chairman</span>
        </nav>
    </div>

    <div class="muf-card">
        <div class="muf-card-head">
            <span class="muf-tile muf-tile-blue"><?= muf_icon('id') ?></span>
            <h2 class="muf-card-title">Chairman information</h2>
        </div>

        <div class="muf-profile">
            <div>
                <div class="muf-photo">
                    <?php if ($photo !== ''): ?>
                        <img src="my-union-file.php?kind=photo&amp;v=<?= e($photoVersion) ?>" alt="<?= e($profile['name']) ?>">
                    <?php else: ?>
                        <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></span>
                    <?php endif; ?>
                </div>
                <form class="muf-photo-forms" method="post" enctype="multipart/form-data" data-live action="my-union-chairman.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-photo">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" required>
                    <button type="submit" class="muf-btn muf-btn-primary"><?= muf_icon('camera') ?> Upload photo</button>
                </form>
                <?php if ($photo !== ''): ?>
                    <form class="muf-photo-forms" method="post" data-live action="my-union-chairman.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove-photo">
                        <button type="submit" class="muf-btn muf-btn-outline"><?= muf_icon('trash') ?> Remove photo</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="muf-profile-info">
                <h2><?= e($profile['name']) ?></h2>
                <p class="muf-profile-role"><?= e($profile['title']) ?></p>

                <dl class="muf-dl">
                    <div><dt>Name</dt><dd><?= e($profile['name']) ?></dd></div>
                    <div><dt>Title</dt><dd><?= e($profile['title']) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= e($profile['phone']) ?></dd></div>
                    <div><dt>NID</dt><dd><?= e($profile['nid']) ?></dd></div>
                </dl>

                <details class="muf-edit">
                    <summary class="muf-btn muf-btn-outline muf-btn-sm"><?= muf_icon('edit') ?> Edit info</summary>
                    <form class="muf-form-grid muf-edit-form" method="post" data-live action="my-union-chairman.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save-info">
                        <label class="muf-field"><span>Name</span><input class="muf-input" type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="160" required></label>
                        <label class="muf-field"><span>Title</span><input class="muf-input" type="text" name="title" value="<?= e($profile['title']) ?>" maxlength="160"></label>
                        <label class="muf-field"><span>Phone</span><input class="muf-input" type="text" name="phone" value="<?= e($profile['phone']) ?>" maxlength="40"></label>
                        <label class="muf-field"><span>NID</span><input class="muf-input" type="text" name="nid" value="<?= e($profile['nid']) ?>" maxlength="40"></label>
                        <div class="muf-form-actions">
                            <button type="submit" class="muf-btn muf-btn-primary"><?= muf_icon('save') ?> Save changes</button>
                        </div>
                    </form>
                </details>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var host = document.getElementById('muChairman');
    if (!host) return;
    var busy = false;

    function load(url) {
        if (busy) return;
        busy = true;
        host.classList.add('is-busy');
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('muChairman');
                if (!next) { location.href = url; return; }
                host.innerHTML = next.innerHTML;
            })
            .catch(function () { location.href = url; })
            .finally(function () {
                busy = false;
                host.classList.remove('is-busy');
            });
    }

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh && res.url) load(res.url);
    });

})();
</script>

<?php
admin_page_end();
