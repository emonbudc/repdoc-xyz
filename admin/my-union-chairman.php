<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'Session expired — please try again.', 'my-union.php?tab=staff');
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
            'my-union.php?tab=staff'
        );
    }

    if ($action === 'upload-photo') {
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            repdoc_union_done('error', 'No photo received.', 'my-union.php?tab=staff');
        }
        if ((int) ($file['size'] ?? 0) <= 0 || (int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            repdoc_union_done('error', 'Photo must be 1 B – 5 MB.', 'my-union.php?tab=staff');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $info = $tmp !== '' ? @getimagesize($tmp) : false;
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        $ext = $info !== false ? (string) ($map[(int) $info[2]] ?? '') : '';
        if ($ext === '') {
            repdoc_union_done('error', 'Photo must be JPG, PNG, WebP or GIF.', 'my-union.php?tab=staff');
        }
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) {
            repdoc_union_done('error', 'Storage folder is not writable.', 'my-union.php?tab=staff');
        }
        $old = repdoc_union_photo_path();
        $target = $root . '/photo.' . $ext;
        if (!is_uploaded_file($tmp) || !@move_uploaded_file($tmp, $target)) {
            repdoc_union_done('error', 'Photo upload failed — please retry.', 'my-union.php?tab=staff');
        }
        @chmod($target, 0644);
        if ($old !== '' && $old !== $target) @unlink($old);
        repdoc_union_done('ok', 'Chairman photo updated.', 'my-union.php?tab=staff');
    }

    if ($action === 'remove-photo') {
        $photo = repdoc_union_photo_path();
        if ($photo !== '' && @unlink($photo)) {
            repdoc_union_done('ok', 'Chairman photo removed.', 'my-union.php?tab=staff');
        }
        repdoc_union_done('error', 'No photo to remove.', 'my-union.php?tab=staff');
    }

    redirect('my-union.php?tab=staff');
}

/* Render moved to my-union.php?tab=staff (H6). GET falls through to the tab. */
redirect('my-union.php?tab=staff');
