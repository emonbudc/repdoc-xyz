<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'সেশন শেষ হয়ে গেছে — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।', 'my-union.php?tab=staff');
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'save-info') {
        if (trim((string) ($_POST['name'] ?? '')) === '') {
            repdoc_union_done('error', 'নাম লিখুন।', 'my-union.php?tab=staff', 'name');
        }
        $ok = repdoc_union_profile_save([
            'name'  => (string) ($_POST['name'] ?? ''),
            'title' => (string) ($_POST['title'] ?? ''),
            'phone' => (string) ($_POST['phone'] ?? ''),
            'nid'   => (string) ($_POST['nid'] ?? ''),
        ]);
        repdoc_union_done(
            $ok ? 'ok' : 'error',
            $ok ? 'চেয়ারম্যানের তথ্য সেভ হয়েছে।' : 'সেভ করা যায়নি — স্টোরেজে লেখা যাচ্ছে না।',
            'my-union.php?tab=staff'
        );
    }

    if ($action === 'upload-photo') {
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            repdoc_union_done('error', 'কোনো ছবি পাওয়া যায়নি — ছবি বেছে আবার চেষ্টা করুন।', 'my-union.php?tab=staff', 'photo');
        }
        if ((int) ($file['size'] ?? 0) <= 0 || (int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            repdoc_union_done('error', 'ছবির আকার সর্বোচ্চ ৫ MB হতে পারবে।', 'my-union.php?tab=staff', 'photo');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $info = $tmp !== '' ? @getimagesize($tmp) : false;
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        $ext = $info !== false ? (string) ($map[(int) $info[2]] ?? '') : '';
        if ($ext === '') {
            repdoc_union_done('error', 'ছবি JPG, PNG, WebP বা GIF হতে হবে।', 'my-union.php?tab=staff', 'photo');
        }
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) {
            repdoc_union_done('error', 'স্টোরেজ ফোল্ডারে লেখা যাচ্ছে না।', 'my-union.php?tab=staff');
        }
        $old = repdoc_union_photo_path();
        $target = $root . '/photo.' . $ext;
        if (!is_uploaded_file($tmp) || !@move_uploaded_file($tmp, $target)) {
            repdoc_union_done('error', 'ছবি আপলোড হয়নি — আবার চেষ্টা করুন।', 'my-union.php?tab=staff', 'photo');
        }
        @chmod($target, 0644);
        if ($old !== '' && $old !== $target) @unlink($old);
        repdoc_union_done('ok', 'চেয়ারম্যানের ছবি হালনাগাদ হয়েছে।', 'my-union.php?tab=staff');
    }

    if ($action === 'remove-photo') {
        $photo = repdoc_union_photo_path();
        if ($photo !== '' && @unlink($photo)) {
            repdoc_union_done('ok', 'চেয়ারম্যানের ছবি সরানো হয়েছে।', 'my-union.php?tab=staff');
        }
        repdoc_union_done('error', 'সরানোর মতো কোনো ছবি নেই।', 'my-union.php?tab=staff');
    }

    redirect('my-union.php?tab=staff');
}

/* Render moved to my-union.php?tab=staff (H6). GET falls through to the tab. */
redirect('my-union.php?tab=staff');
