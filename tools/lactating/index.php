<?php
declare(strict_types=1);

/** মাতৃত্বকালীন ভাতা — saved package list (admin only). */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/_ui.php';

$me = current_user();
$userId = (int) ($me['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $ok = false;
    $msg = '';
    $redirect = '';
    if (!csrf_verify_request()) {
        $msg = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে — আবার চেষ্টা করুন।';
    } elseif ($action === 'delete' && $id > 0) {
        $ok = lactating_delete($id, $userId);
        $msg = $ok ? 'প্যাকেজটি মুছে ফেলা হয়েছে।' : 'মুছে ফেলা যায়নি।';
    } elseif ($action === 'duplicate' && $id > 0) {
        $pkg = lactating_get($id, $userId);
        $newId = $pkg ? lactating_save($userId, $pkg['data'], 0) : 0;
        if ($newId > 0) {
            $ok = true;
            $msg = 'প্যাকেজটি কপি করা হয়েছে — মাস বদলে সেভ করুন।';
            $redirect = 'form.php?id=' . $newId;
        } else {
            $msg = 'কপি করা যায়নি।';
        }
    }
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'error' => $ok ? '' : $msg, 'msg' => $msg, 'redirect' => $redirect], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($ok && $redirect !== '') {
        $_SESSION['lac_flash_ok'] = $msg;
        header('Location: ' . $redirect);
        exit;
    }
    $_SESSION[$ok ? 'lac_flash_ok' : 'lac_flash_err'] = $msg;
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
    <div id="ajaxFlash"></div>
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
                <tr data-pkg="<?= $p['id'] ?>">
                    <td><strong><?= e($p['month_label'] !== '' ? $p['month_label'] : '(মাস দেওয়া হয়নি)') ?></strong></td>
                    <td><?= e($p['fiscal_year']) ?></td>
                    <td><?= e(repdoc_bn_digits((string) $p['beneficiaries'])) ?> জন</td>
                    <td><?= e(repdoc_bn_digits(substr($p['updated_at'], 0, 10))) ?></td>
                    <td style="text-align:right;white-space:nowrap">
                        <a class="btn small ghost" href="form.php?id=<?= $p['id'] ?>">সম্পাদনা</a>
                        <a class="btn small" href="print.php?id=<?= $p['id'] ?>">প্রিন্ট</a>
                        <form method="post" class="ajax-act" style="display:inline" data-confirm="এই প্যাকেজটি কপি করবেন?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn small ghost" type="submit">কপি</button>
                        </form>
                        <form method="post" class="ajax-act" style="display:inline" data-confirm="প্যাকেজটি মুছে ফেলবেন? এটি ফেরত আনা যাবে না।">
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
<script>
document.querySelectorAll('form.ajax-act').forEach(function(f){
  f.addEventListener('submit', function(ev){
    ev.preventDefault();
    if (!confirm(f.getAttribute('data-confirm') || 'নিশ্চিত তো?')) return;
    var action = f.querySelector('input[name=action]').value;
    var row = f.closest('tr');
    fetch('index.php', { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function(r){ return r.json(); })
      .then(function(res){
        if (res.ok) {
          if (action === 'delete' && row) row.remove();
          if (res.redirect) { window.location = res.redirect; return; }
          document.getElementById('ajaxFlash').innerHTML = '<div class="flash ok">' + res.msg + '</div>';
        } else {
          document.getElementById('ajaxFlash').innerHTML = '<div class="flash err">' + (res.error || 'কাজটি করা যায়নি।') + '</div>';
        }
      })
      .catch(function(){
        document.getElementById('ajaxFlash').innerHTML = '<div class="flash err">নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।</div>';
      });
  });
});
</script>
<?php lac_ui_foot(); ?>
