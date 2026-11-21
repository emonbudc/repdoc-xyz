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

<style>
    .mu-profile-body { display: flex; gap: 22px; flex-wrap: wrap; align-items: flex-start; padding: 20px 22px; }
    .mu-photo-wrap { display: grid; gap: 10px; justify-items: center; width: 132px; }
    .mu-photo {
        width: 132px; height: 132px;
        display: flex; align-items: center; justify-content: center;
        border: 1px solid var(--border-color); border-radius: 20px;
        background: var(--a-lilac); color: var(--a-lilac-deep);
        font-size: 2.6rem; font-weight: 800;
        overflow: hidden;
    }
    .mu-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .mu-photo-form { display: grid; gap: 6px; width: 132px; }
    .mu-photo-form input[type="file"] { font-size: .68rem; max-width: 132px; }
    .mu-photo-form .btn { width: 100%; justify-content: center; }
    .mu-info { flex: 1 1 340px; min-width: 0; }
    .mu-name { margin: 0 0 2px; font-size: 1.25rem; font-weight: 800; letter-spacing: -.01em; }
    .mu-role { margin: 0 0 16px; color: var(--text-muted); font-size: .84rem; font-weight: 600; }
    .mu-dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin: 0 0 18px; }
    .mu-dl dt { color: var(--text-muted); font-size: .66rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .mu-dl dd { margin: 3px 0 0; font-weight: 700; overflow-wrap: anywhere; }
    .mu-edit summary { display: inline-flex; cursor: pointer; list-style: none; }
    .mu-edit summary::-webkit-details-marker { display: none; }
    .mu-edit summary::marker { content: ""; }
    .mu-edit-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border-color); }
    .mu-edit-form label { display: grid; gap: 6px; }
    .mu-edit-form label > span { color: var(--text-muted); font-size: .68rem; font-weight: 700; letter-spacing: .03em; }
    .mu-edit-form input {
        width: 100%; min-height: 42px; padding: 9px 12px;
        border: 1px solid var(--border-color); border-radius: 8px;
        background: #fff; color: var(--text-primary); font: inherit; font-size: .86rem;
    }
    .mu-edit-form .mu-submit { grid-column: 1 / -1; justify-self: start; }

</style>

<div class="admin-page-head">
    <h1 class="admin-title">My Union — Chairman</h1>
</div>

    <div id="muChairman">
    <div class="panel" style="margin-bottom:16px">
        <div class="panel-head">Chairman information</div>
        <div class="mu-profile-body">
            <div class="mu-photo-wrap">
                <div class="mu-photo">
                    <?php if ($photo !== ''): ?>
                        <img src="my-union-file.php?kind=photo&amp;v=<?= e($photoVersion) ?>" alt="<?= e($profile['name']) ?>">
                    <?php else: ?>
                        <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></span>
                    <?php endif; ?>
                </div>
                <form class="mu-photo-form" method="post" enctype="multipart/form-data" data-live action="my-union-chairman.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-photo">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" required>
                    <button type="submit" class="btn btn-primary">Upload photo</button>
                </form>
                <?php if ($photo !== ''): ?>
                    <form class="mu-photo-form" method="post" data-live action="my-union-chairman.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove-photo">
                        <button type="submit" class="btn btn-secondary">Remove photo</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="mu-info">
                <h2 class="mu-name"><?= e($profile['name']) ?></h2>
                <p class="mu-role"><?= e($profile['title']) ?></p>

                <dl class="mu-dl">
                    <div><dt>Name</dt><dd><?= e($profile['name']) ?></dd></div>
                    <div><dt>Title</dt><dd><?= e($profile['title']) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= e($profile['phone']) ?></dd></div>
                    <div><dt>NID</dt><dd><?= e($profile['nid']) ?></dd></div>
                </dl>

                <details class="mu-edit">
                    <summary class="btn btn-secondary">Edit info</summary>
                    <form class="mu-edit-form" method="post" data-live action="my-union-chairman.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save-info">
                        <label><span>Name</span><input type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="160" required></label>
                        <label><span>Title</span><input type="text" name="title" value="<?= e($profile['title']) ?>" maxlength="160"></label>
                        <label><span>Phone</span><input type="text" name="phone" value="<?= e($profile['phone']) ?>" maxlength="40"></label>
                        <label><span>NID</span><input type="text" name="nid" value="<?= e($profile['nid']) ?>" maxlength="40"></label>
                        <button type="submit" class="btn btn-primary mu-submit">Save changes</button>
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
