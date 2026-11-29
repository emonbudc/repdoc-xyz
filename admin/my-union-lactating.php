<?php
declare(strict_types=1);

/**
 * Repdoc — admin: My Union → মাতৃত্বকালীন ভাতা.
 *
 * Module page for the lactating-allowance package tool. The data and
 * the form/print engine live in src/lactating.php + tools/lactating/;
 * this page is the My Union entry point (package list + actions),
 * sitting under Reports And Letters in the My Union section.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';
require_once dirname(__DIR__) . '/src/lactating.php';

$me = current_user();
$userId = (int) ($me['id'] ?? 0);
$notice = '';
$noticeOk = true;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify((string) ($_POST['csrf_token'] ?? ''))) {
        $notice = 'CSRF যাচাই ব্যর্থ — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        $noticeOk = false;
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'delete' && $id > 0) {
            $noticeOk = lactating_delete($id, $userId);
            $notice = $noticeOk ? 'প্যাকেজটি মুছে ফেলা হয়েছে।' : 'মুছে ফেলা যায়নি।';
        } elseif ($action === 'duplicate' && $id > 0) {
            $pkg = lactating_get($id, $userId);
            $newId = $pkg ? lactating_save($userId, $pkg['data'], 0) : 0;
            if ($newId > 0) {
                header('Location: ../tools/lactating/form.php?id=' . $newId);
                exit;
            }
            $notice = 'কপি করা যায়নি।';
            $noticeOk = false;
        }
    }
}

$packages = lactating_list($userId);

admin_page_start('My Union — মাতৃত্বকালীন ভাতা', 'my-union-lactating.php');
?>

<div class="panel">
    <div class="panel-head">মাতৃত্বকালীন ভাতা — প্যাকেজ তালিকা</div>
    <div class="panel-body">
        <p style="margin:0 0 12px;line-height:1.7">
            একবার উপকারভোগীর তালিকা দিলেই তিনটি ডকুমেন্ট তৈরি হয় — সভার রেজোলিউশন, ফরওয়ার্ডিং চিঠি ও প্রত্যয়নপত্র।
            আগের মাসের প্যাকেজ <strong>কপি</strong> করে পরের মাসের কাজ দ্রুত করা যায়। এই টুলটি শুধু অ্যাডমিনের জন্য, কোনো চার্জ নেই।
        </p>
        <?php if ($notice !== ''): ?>
            <p style="margin:0 0 12px;font-weight:600;color:<?= $noticeOk ? '#0E7A3D' : '#B3261E' ?>"><?= e($notice) ?></p>
        <?php endif; ?>
        <p style="margin:0 0 14px"><a class="btn" href="../tools/lactating/form.php">+ নতুন প্যাকেজ তৈরি করুন</a></p>
        <?php if (!$packages): ?>
            <p style="margin:0;color:#5A6B8A">এখনো কোনো প্যাকেজ সেভ করা হয়নি।</p>
        <?php else: ?>
        <table class="data">
            <tr><th>ভাতার মাস</th><th>অর্থবছর</th><th>উপকারভোগী</th><th>সর্বশেষ সম্পাদনা</th><th>অ্যাকশন</th></tr>
            <?php foreach ($packages as $p): ?>
            <tr>
                <td><strong><?= e($p['month_label'] !== '' ? $p['month_label'] : '(মাস দেওয়া হয়নি)') ?></strong></td>
                <td><?= e($p['fiscal_year']) ?></td>
                <td><?= e(repdoc_bn_digits((string) $p['beneficiaries'])) ?> জন</td>
                <td><?= e(repdoc_bn_digits(substr($p['updated_at'], 0, 10))) ?></td>
                <td style="white-space:nowrap">
                    <a href="../tools/lactating/form.php?id=<?= $p['id'] ?>">সম্পাদনা</a> ·
                    <a href="../tools/lactating/print.php?id=<?= $p['id'] ?>">প্রিন্ট</a> ·
                    <form method="post" style="display:inline" onsubmit="return confirm('এই প্যাকেজটি কপি করবেন?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" style="background:none;border:0;padding:0;color:#1E4FE0;cursor:pointer;font:inherit">কপি</button>
                    </form> ·
                    <form method="post" style="display:inline" onsubmit="return confirm('প্যাকেজটি মুছে ফেলবেন? এটি ফেরত আনা যাবে না।')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" style="background:none;border:0;padding:0;color:#B3261E;cursor:pointer;font:inherit">মুছুন</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php admin_page_end(); ?>
