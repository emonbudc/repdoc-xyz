<?php
declare(strict_types=1);

/** মাতৃত্বকালীন ভাতা — saved package list (admin only). */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/_ui.php';

$me = current_user();
$userId = (int) ($me['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_request()) {
        $_SESSION['lac_flash_err'] = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে — আবার চেষ্টা করুন।';
        header('Location: index.php');
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete' && $id > 0) {
        if (lactating_delete($id, $userId)) {
            $_SESSION['lac_flash_ok'] = 'প্যাকেজটি মুছে ফেলা হয়েছে।';
        } else {
            $_SESSION['lac_flash_err'] = 'মুছে ফেলা যায়নি।';
        }
    } elseif ($action === 'duplicate' && $id > 0) {
        $pkg = lactating_get($id, $userId);
        if ($pkg) {
            $newId = lactating_save($userId, $pkg['data'], 0);
            if ($newId > 0) {
                $_SESSION['lac_flash_ok'] = 'প্যাকেজটি কপি করা হয়েছে — মাস বদলে সেভ করুন।';
                header('Location: form.php?id=' . $newId);
                exit;
            }
        }
        $_SESSION['lac_flash_err'] = 'কপি করা যায়নি।';
    }
    header('Location: index.php');
    exit;
}

$packages = lactating_list($userId);

lac_ui_head('মাতৃত্বকালীন ভাতা প্যাকেজ');
?>
<main><div class="wrap">
    <div class="hero">
        <h1>মাতৃত্বকালীন ভাতা প্যাকেজ</h1>
        <p>একবার উপকারভোগীর তালিকা দিলেই তিনটি ডকুমেন্ট তৈরি — সভার রেজোলিউশন, ফরওয়ার্ডিং চিঠি ও প্রত্যয়নপত্র। আগের মাসের প্যাকেজ কপি করে পরের মাসের কাজ আরও দ্রুত করা যায়।</p>
    </div>
    <?php lac_flash(); ?>
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px">
            <h2 class="sec-title" style="margin:0">সেভ করা প্যাকেজ</h2>
            <a class="btn" href="form.php">+ নতুন প্যাকেজ</a>
        </div>
        <?php if (!$packages): ?>
            <p style="color:var(--mut);margin:6px 0 2px">এখনো কোনো প্যাকেজ সেভ করা হয়নি। "নতুন প্যাকেজ" দিয়ে শুরু করুন।</p>
        <?php else: ?>
        <div class="tblwrap"><table class="list">
            <thead><tr><th>ভাতার মাস</th><th>অর্থবছর</th><th>উপকারভোগী</th><th>সর্বশেষ সম্পাদনা</th><th style="text-align:right">অ্যাকশন</th></tr></thead>
            <tbody>
            <?php foreach ($packages as $p): ?>
                <tr>
                    <td><strong><?= e($p['month_label'] !== '' ? $p['month_label'] : '(মাস দেওয়া হয়নি)') ?></strong></td>
                    <td><?= e($p['fiscal_year']) ?></td>
                    <td><?= e(repdoc_bn_digits((string) $p['beneficiaries'])) ?> জন</td>
                    <td><?= e(repdoc_bn_digits(substr($p['updated_at'], 0, 10))) ?></td>
                    <td style="text-align:right;white-space:nowrap">
                        <a class="btn small ghost" href="form.php?id=<?= $p['id'] ?>">সম্পাদনা</a>
                        <a class="btn small" href="print.php?id=<?= $p['id'] ?>">প্রিন্ট</a>
                        <form method="post" style="display:inline" onsubmit="return confirm('এই প্যাকেজটি কপি করবেন?')">
                            <?= csrf_field() ?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn small ghost" type="submit">কপি</button>
                        </form>
                        <form method="post" style="display:inline" onsubmit="return confirm('প্যাকেজটি মুছে ফেলবেন? এটি ফেরত আনা যাবে না।')">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn small danger" type="submit">মুছুন</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</div></main>
<?php lac_ui_foot(); ?>
