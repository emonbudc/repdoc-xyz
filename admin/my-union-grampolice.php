<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'সেশন শেষ হয়ে গেছে — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।', 'my-union.php?tab=staff');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'gp-save') {
        $id = trim((string) ($_POST['id'] ?? ''));
        $result = repdoc_union_grampolice_upsert($id, [
            'name'        => (string) ($_POST['name'] ?? ''),
            'designation' => (string) ($_POST['designation'] ?? ''),
            'union'       => (string) ($_POST['union'] ?? ''),
            'nid'         => (string) ($_POST['nid'] ?? ''),
            'phone'       => (string) ($_POST['phone'] ?? ''),
            'remark'      => (string) ($_POST['remark'] ?? ''),
        ]);
        if (!$result['ok']) {
            repdoc_union_done('error', (string) ($result['error'] ?? 'সেভ করা যায়নি।'), 'my-union.php?tab=staff', trim((string) ($_POST['name'] ?? '')) === '' ? 'name' : '');
        }
        repdoc_union_done('ok', $id !== '' ? 'গ্রাম পুলিশের তথ্য হালনাগাদ হয়েছে।' : 'গ্রাম পুলিশ যোগ হয়েছে।', 'my-union.php?tab=staff');
    }

    if ($action === 'gp-delete') {
        $id = (string) ($_POST['id'] ?? '');
        if (!repdoc_union_grampolice_remove($id)) {
            repdoc_union_done('error', 'রেকর্ডটি পাওয়া যায়নি।', 'my-union.php?tab=staff');
        }
        repdoc_union_done('ok', 'গ্রাম পুলিশ মুছে ফেলা হয়েছে।', 'my-union.php?tab=staff');
    }

    redirect('my-union.php?tab=staff');
}

$members = repdoc_union_grampolice_all();

/* Render moved to my-union.php?tab=staff (H6). GET falls through to the tab. */
redirect('my-union.php?tab=staff');
