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
            flash_set($noticeOk ? 'ok' : 'error', $noticeOk ? 'প্যাকেজটি মুছে ফেলা হয়েছে।' : 'মুছে ফেলা যায়নি।');
            header('Location: my-union-lactating.php');
            exit;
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

admin_page_start('আমার ইউনিয়ন — মাতৃত্বকালীন ভাতা', 'my-union-lactating.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">আমার ইউনিয়ন</p>
        <h1 class="admin-title">মাতৃত্বকালীন ভাতা</h1>
        <p class="admin-sub">একবার উপকারভোগীর তালিকা দিলেই তিনটি ডকুমেন্ট তৈরি হয়।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">মাতৃত্বকালীন ভাতা — প্যাকেজ তালিকা</div>
    <div class="panel-body">
        <p>
            একবার উপকারভোগীর তালিকা দিলেই তিনটি ডকুমেন্ট তৈরি হয় — সভার রেজোলিউশন, ফরওয়ার্ডিং চিঠি ও প্রত্যয়নপত্র।
            আগের মাসের প্যাকেজ <strong>কপি</strong> করে পরের মাসের কাজ দ্রুত করা যায়। এই টুলটি শুধু অ্যাডমিনের জন্য, কোনো চার্জ নেই।
        </p>
        <?php if ($notice !== ''): ?>
            <div class="alert <?= $noticeOk ? 'alert-success' : 'alert-error' ?>" role="status"><?= e($notice) ?></div>
        <?php endif; ?>
        <p><a class="btn btn-primary" href="../tools/lactating/form.php">+ নতুন প্যাকেজ তৈরি করুন</a></p>
        <?php if (!$packages): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">pregnant_woman</span></div>
                <div class="ae-title">এখনো কোনো প্যাকেজ সেভ করা হয়নি</div>
                <div class="ae-text">উপকারভোগীর তালিকা দিয়ে প্রথম প্যাকেজটি তৈরি করুন — রেজোলিউশন, ফরওয়ার্ডিং চিঠি ও প্রত্যয়নপত্র একসাথে তৈরি হবে।</div>
                <a class="btn btn-primary" href="../tools/lactating/form.php">নতুন প্যাকেজ তৈরি করুন</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
        <table class="admin-table admin-table--cards">
            <thead>
            <tr><th>ভাতার মাস</th><th>অর্থবছর</th><th>উপকারভোগী</th><th>সর্বশেষ সম্পাদনা</th><th><span class="muf-sr-only">অ্যাকশন</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($packages as $p): ?>
            <tr>
                <td class="admin-cell-title"><strong><?= e($p['month_label'] !== '' ? $p['month_label'] : '(মাস দেওয়া হয়নি)') ?></strong></td>
                <td data-label="অর্থবছর"><?= e($p['fiscal_year']) ?></td>
                <td data-label="উপকারভোগী"><?= e(repdoc_bn_digits((string) $p['beneficiaries'])) ?> জন</td>
                <td data-label="সর্বশেষ সম্পাদনা"><?= e(repdoc_bn_digits(substr($p['updated_at'], 0, 10))) ?></td>
                <td class="admin-actions">
                    <span class="admin-row-actions">
                        <a class="admin-icon-btn" href="../tools/lactating/form.php?id=<?= $p['id'] ?>" title="সম্পাদনা" aria-label="সম্পাদনা"><span class="material-icons" aria-hidden="true">edit</span></a>
                        <a class="admin-icon-btn" href="../tools/lactating/print.php?id=<?= $p['id'] ?>" title="প্রিন্ট" aria-label="প্রিন্ট"><span class="material-icons" aria-hidden="true">print</span></a>
                        <form method="post" data-confirm="“<?= e($p['month_label'] !== '' ? $p['month_label'] : 'মাস দেওয়া হয়নি') ?>” প্যাকেজটি কপি করবেন?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="admin-icon-btn" title="কপি" aria-label="কপি"><span class="material-icons" aria-hidden="true">content_copy</span></button>
                        </form>
                        <form method="post" data-confirm="“<?= e($p['month_label'] !== '' ? $p['month_label'] : 'মাস দেওয়া হয়নি') ?>” প্যাকেজটি মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="admin-icon-btn is-danger" title="মুছুন" aria-label="মুছুন"><span class="material-icons" aria-hidden="true">delete</span></button>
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

<?php admin_page_end(); ?>
