<?php
declare(strict_types=1);

/**
 * Repdoc — UDC panel: my profile.
 * Profile photo, name/phone editing, and password change
 * (the current password is always required).
 */

require_once __DIR__ . '/includes/layout.php';

$me = current_user();
$userId = (int) $me['id'];
$row = repdoc_user_by_id($userId);
if ($row === null) {
    redirect(repdoc_url('Entrepreneur/panel/index.php'));
}
$selfUrl = repdoc_url('Entrepreneur/panel/profile.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        redirect($selfUrl);
    }
    $db = repdoc_db();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile' && $db) {
        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $fullname = function_exists('mb_substr') ? mb_substr($fullname, 0, 120, 'UTF-8') : substr($fullname, 0, 120);
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $phone = function_exists('mb_substr') ? mb_substr($phone, 0, 32, 'UTF-8') : substr($phone, 0, 32);

        if ($fullname === '') {
            flash_set('error', 'নাম খালি রাখা যাবে না।');
            redirect($selfUrl);
        }
        if ($phone !== '' && preg_match('/^[0-9+\-\s]+$/', $phone) !== 1) {
            flash_set('error', 'ফোন নম্বরটি সঠিক নয়।');
            redirect($selfUrl);
        }

        $oldPhoto = (string) ($row['photo'] ?? '');
        $newPhoto = $oldPhoto;
        if (isset($_FILES['photo']) && is_array($_FILES['photo'])
            && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = repdoc_store_profile_photo($_FILES['photo'], $userId);
            if (empty($stored['ok'])) {
                flash_set('error', (string) ($stored['message'] ?? 'ছবি আপলোড হয়নি।'));
                redirect($selfUrl);
            }
            $newPhoto = (string) $stored['path'];
        } elseif (!empty($_POST['remove_photo'])) {
            $newPhoto = '';
        }

        try {
            $db->prepare('UPDATE users SET fullname = ?, phone = ?, photo = ? WHERE id = ?')
               ->execute([$fullname, $phone, $newPhoto, $userId]);
        } catch (Throwable $ex) {
            if ($newPhoto !== $oldPhoto && $newPhoto !== '') {
                repdoc_remove_profile_photo($newPhoto, $userId);
            }
            flash_set('error', 'প্রোফাইল সেভ হয়নি — আবার চেষ্টা করুন।');
            redirect($selfUrl);
        }
        if ($newPhoto !== $oldPhoto && $oldPhoto !== '') {
            repdoc_remove_profile_photo($oldPhoto, $userId);
        }
        $_SESSION['repdoc_fullname'] = $fullname;
        flash_set('ok', 'প্রোফাইল সেভ হয়েছে।');
        redirect($selfUrl);
    }

    if ($action === 'password' && $db) {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) ($row['password'] ?? ''))) {
            flash_set('error', 'বর্তমান পাসওয়ার্ড মেলেনি।');
            redirect($selfUrl);
        }
        if (strlen($new) < 6) {
            flash_set('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।');
            redirect($selfUrl);
        }
        if ($new !== $confirm) {
            flash_set('error', 'নতুন পাসওয়ার্ড দুই জায়গায় এক হয়নি।');
            redirect($selfUrl);
        }
        try {
            $db->prepare('UPDATE users SET password = ? WHERE id = ?')
               ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        } catch (Throwable $ex) {
            flash_set('error', 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।');
            redirect($selfUrl);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }
        flash_set('ok', 'পাসওয়ার্ড বদল হয়েছে।');
        redirect($selfUrl);
    }

    flash_set('error', 'অনুরোধটি বোঝা যায়নি — আবার চেষ্টা করুন।');
    redirect($selfUrl);
}

$photoUrl = repdoc_profile_photo_url($userId);
$avatarSrc = $photoUrl !== '' ? $photoUrl : repdoc_url('src/assets/image/avatar-udc.svg?v=1');
$office = office_profile($userId);
$subUntil = user_subscription_until($userId);
$hasSub = $subUntil !== null && strtotime((string) $subUntil) >= time();
$pendingReq = repdoc_subscription_user_pending_request($userId);
$latestGrant = null;
$gdb = repdoc_db();
if ($gdb) {
    try {
        $gst = $gdb->prepare('SELECT months, price, starts_at, expires_at, source FROM subscription_grants WHERE user_id = ? ORDER BY expires_at DESC LIMIT 1');
        $gst->execute([$userId]);
        $grow = $gst->fetch();
        if (is_array($grow)) $latestGrant = $grow;
    } catch (Throwable $e) {}
}
$daysLeft = $hasSub ? max(0, (int) ceil(((int) strtotime((string) $subUntil) - time()) / 86400)) : 0;
$pendingPlanLabel = '';
if ($pendingReq) {
    $pp = repdoc_subscription_plan((string) ($pendingReq['plan_key'] ?? ''));
    $pendingPlanLabel = $pp ? (string) $pp['label'] : ((int) ($pendingReq['months'] ?? 0)) . ' মাস';
}
$fmtDate = static function ($value): string {
    $ts = strtotime((string) ($value ?? ''));
    return $ts ? date('d M Y', $ts) : '—';
};

udc_page_start('প্রোফাইল', 'profile.php');
udc_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">অ্যাকাউন্ট</p>
        <h1 class="admin-title">আমার প্রোফাইল</h1>
        <p class="admin-sub">ছবি, নাম ও ফোন বদলান — আর বর্তমান পাসওয়ার্ড দিয়ে নতুন পাসওয়ার্ড সেট করুন।</p>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-body" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
        <img src="<?= e($avatarSrc) ?>" alt="প্রোফাইল ছবি" style="width:96px;height:96px;border-radius:18px;object-fit:cover;border:1px solid #dfe7f2;background:#eef3fa">
        <div>
            <strong style="display:block;font-size:19px;color:#142747"><?= e((string) ($row['fullname'] ?? '')) ?></strong>
            <span style="display:block;color:#66758c;font-size:12.5px"><?= e((string) ($row['email'] ?? '')) ?></span>
            <span style="display:block;color:#66758c;font-size:12.5px">উদ্যোক্তা (UDC) · <?= ($row['status'] ?? '') === 'approved' ? 'অনুমোদিত' : e((string) ($row['status'] ?? '')) ?></span>
        </div>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">সাবস্ক্রিপশন</div>
    <div class="panel-body">
        <?php if ($hasSub): ?>
            <p style="margin:0 0 10px"><strong style="color:#047857">সক্রিয়</strong> — মেয়াদ শেষ: <strong><?= e($fmtDate($subUntil)) ?></strong> (আরও <?= $daysLeft ?> দিন বাকি)</p>
        <?php elseif ($latestGrant): ?>
            <p style="margin:0 0 10px"><strong style="color:#b45309">মেয়াদ শেষ</strong> — সর্বশেষ সাবস্ক্রিপশন শেষ হয়েছে <?= e($fmtDate($latestGrant['expires_at'])) ?>।</p>
        <?php else: ?>
            <p style="margin:0 0 10px"><strong style="color:#b45309">কোনো সাবস্ক্রিপশন নেই</strong> — জেনারেটর টুলগুলো পুরোপুরি ব্যবহার করতে সাবস্ক্রিপশন কিনুন।</p>
        <?php endif; ?>
        <?php if ($latestGrant): ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 18px;margin-bottom:12px">
                <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">সর্বশেষ প্ল্যান</span><strong><?= (int) $latestGrant['months'] ?> মাস — ৳<?= (int) $latestGrant['price'] ?></strong></div>
                <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">শুরু</span><strong><?= e($fmtDate($latestGrant['starts_at'])) ?></strong></div>
            </div>
        <?php endif; ?>
        <?php if ($pendingReq): ?>
            <p style="margin:0 0 12px;padding:10px 12px;background:#fff7e6;border:1px solid #f0dfae;border-radius:10px;font-size:12.5px;color:#7a5b12">আপনার একটি সাবস্ক্রিপশন অনুরোধ যাচাইয়ের অপেক্ষায় আছে — প্ল্যান: <?= e($pendingPlanLabel) ?>, TrxID: <?= e((string) ($pendingReq['trx_id'] ?? '')) ?> (<?= e($fmtDate($pendingReq['created_at'] ?? '')) ?>)।</p>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= e(repdoc_url('public/subscribe/')) ?>"><?= $hasSub ? 'সাবস্ক্রিপশন বাড়ান' : 'সাবস্ক্রিপশন কিনুন' ?></a>
        <p style="margin:12px 0 0;font-size:12.5px;color:#66758c">ওই পেজে প্ল্যান বেছে bKash-এ টাকা পাঠিয়ে Trx ID জমা দিলেই অ্যাডমিন যাচাই করে মেয়াদ বাড়িয়ে দেবেন — নতুন মেয়াদ বর্তমান মেয়াদের শেষে যোগ হয়, আগে কিনলেও দিন নষ্ট হয় না।</p>
    </div>
</div>

<form class="panel" method="post" action="profile.php" enctype="multipart/form-data" style="margin-bottom:16px">
    <div class="panel-head">তথ্য ও ছবি</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <div class="field">
            <label for="photo">প্রোফাইল ছবি (JPG/PNG, সর্বোচ্চ ২ MB)</label>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png">
        </div>
        <?php if ($photoUrl !== ''): ?>
            <label class="field checkbox-inline" style="margin-top:8px">
                <input type="checkbox" name="remove_photo" value="1">
                বর্তমান ছবিটি মুছে ফেলুন
            </label>
        <?php endif; ?>
        <div class="field" style="margin-top:12px">
            <label for="fullname">নাম</label>
            <input type="text" id="fullname" name="fullname" required maxlength="120" value="<?= e((string) ($row['fullname'] ?? '')) ?>">
        </div>
        <div class="field">
            <label for="phone">ফোন</label>
            <input type="text" id="phone" name="phone" maxlength="32" inputmode="tel" value="<?= e((string) ($row['phone'] ?? '')) ?>">
        </div>
        <div class="field">
            <label for="email_ro">ইমেইল (লগইন আইডি — বদলানো যায় না)</label>
            <input type="text" id="email_ro" value="<?= e((string) ($row['email'] ?? '')) ?>" disabled>
        </div>
        <div class="field" style="margin-top:16px">
            <button type="submit" class="btn btn-primary">সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">অ্যাকাউন্টের তথ্য</div>
    <div class="panel-body">
        <div class="detail-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px 18px">
            <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">ব্যালেন্স</span><strong><?= (int) ($row['balance'] ?? 0) ?> ক্রেডিট</strong></div>
            <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">অফিস</span><strong><?= e((string) ($office['office_name'] ?? '') !== '' ? (string) $office['office_name'] : '—') ?></strong></div>
            <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">এলাকা</span><strong><?= e(trim((string) ($office['upazila'] ?? '') . ', ' . (string) ($office['district'] ?? ''), ', ') ?: '—') ?></strong></div>
            <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">যোগদান</span><strong><?= e($fmtDate($row['created_at'] ?? '')) ?></strong></div>
            <div><span style="display:block;font-size:11px;font-weight:700;color:#66758c">সর্বশেষ লগইন</span><strong><?= e($fmtDate($row['last_login_at'] ?? '')) ?></strong></div>
        </div>
        <p style="margin:14px 0 0;font-size:12.5px;color:#66758c">অফিসের নাম, চেয়ারম্যান ও লোগো/সিল বদলাতে <a href="office.php">অফিস সেটিংস</a> পেজে যান।</p>
    </div>
</div>

<form class="panel" method="post" action="profile.php">
    <div class="panel-head">পাসওয়ার্ড পরিবর্তন</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="field">
            <label for="current_password">বর্তমান পাসওয়ার্ড</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="new_password">নতুন পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)</label>
            <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="6" required>
        </div>
        <div class="field">
            <label for="confirm_password">নতুন পাসওয়ার্ড আবার লিখুন</label>
            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="6" required>
        </div>
        <div class="field" style="margin-top:16px">
            <button type="submit" class="btn btn-primary">পাসওয়ার্ড বদলান</button>
        </div>
    </div>
</form>

<?php if (function_exists('repdoc_pw_toggle_script')) echo repdoc_pw_toggle_script(); ?>

<?php udc_page_end(); ?>
