<?php
declare(strict_types=1);

/**
 * Repdoc — admin: my profile.
 * Profile photo, name/phone editing, and password change
 * (the current password is always required).
 */

require_once __DIR__ . '/includes/layout.php';

$me = current_user();
$userId = (int) $me['id'];
$row = repdoc_user_by_id($userId);
if ($row === null) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        redirect('profile.php');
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
            redirect('profile.php');
        }
        if ($phone !== '' && preg_match('/^[0-9+\-\s]+$/', $phone) !== 1) {
            flash_set('error', 'ফোন নম্বরটি সঠিক নয়।');
            redirect('profile.php');
        }

        $oldPhoto = (string) ($row['photo'] ?? '');
        $newPhoto = $oldPhoto;
        if (isset($_FILES['photo']) && is_array($_FILES['photo'])
            && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = repdoc_store_profile_photo($_FILES['photo'], $userId);
            if (empty($stored['ok'])) {
                flash_set('error', (string) ($stored['message'] ?? 'ছবি আপলোড হয়নি।'));
                redirect('profile.php');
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
            redirect('profile.php');
        }
        if ($newPhoto !== $oldPhoto && $oldPhoto !== '') {
            repdoc_remove_profile_photo($oldPhoto, $userId);
        }
        $_SESSION['repdoc_fullname'] = $fullname;
        flash_set('ok', 'প্রোফাইল সেভ হয়েছে।');
        redirect('profile.php');
    }

    if ($action === 'password' && $db) {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) ($row['password'] ?? ''))) {
            flash_set('error', 'বর্তমান পাসওয়ার্ড মেলেনি।');
            redirect('profile.php');
        }
        if (strlen($new) < 6) {
            flash_set('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।');
            redirect('profile.php');
        }
        if ($new !== $confirm) {
            flash_set('error', 'নতুন পাসওয়ার্ড দুই জায়গায় এক হয়নি।');
            redirect('profile.php');
        }
        try {
            $db->prepare('UPDATE users SET password = ? WHERE id = ?')
               ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            repdoc_device_unbind($userId);
        } catch (Throwable $ex) {
            flash_set('error', 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।');
            redirect('profile.php');
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }
        flash_set('ok', 'পাসওয়ার্ড বদল হয়েছে।');
        redirect('profile.php');
    }

    flash_set('error', 'অনুরোধটি বোঝা যায়নি — আবার চেষ্টা করুন।');
    redirect('profile.php');
}

$photoUrl = repdoc_profile_photo_url($userId);
$avatarSrc = $photoUrl !== '' ? $photoUrl : 'assets/image/avatar.svg?v=1';
$fmtDate = static function ($value): string {
    $ts = strtotime((string) ($value ?? ''));
    return $ts ? date('d M Y', $ts) : '—';
};

admin_page_start('My Profile', 'profile.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">Account</p>
        <h1 class="admin-title">আমার প্রোফাইল</h1>
        <p class="admin-sub">ছবি, নাম ও ফোন বদলান — আর বর্তমান পাসওয়ার্ড দিয়ে নতুন পাসওয়ার্ড সেট করুন।</p>
    </div>
</div>

<div class="adm-profile-banner">
    <img class="pb-avatar" src="<?= e($avatarSrc) ?>" alt="প্রোফাইল ছবি">
    <div class="pb-main">
        <div class="pb-name"><?= e((string) ($row['fullname'] ?? '')) ?></div>
        <div class="pb-contact"><?= e((string) ($row['email'] ?? '')) ?></div>
        <div class="pb-pills">
            <span class="adm-pill-glass is-blue">অ্যাডমিন</span>
            <span class="adm-pill-glass<?= ($row['status'] ?? '') === 'approved' ? ' is-green' : '' ?>"><?= e((string) ($row['status'] ?? '')) ?></span>
            <span class="adm-pill-glass is-amber"><?= (int) ($row['balance'] ?? 0) ?> ক্রেডিট</span>
        </div>
    </div>
</div>

<div class="adm-profile-grid">
<form class="panel adm-p-form" method="post" action="profile.php" enctype="multipart/form-data">
    <div class="panel-head">তথ্য ও ছবি</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <div class="field">
            <label for="photo">প্রোফাইল ছবি (JPG/PNG, সর্বোচ্চ ২ MB)</label>
            <span class="adm-filepick"><input type="file" id="photo" name="photo" class="adm-file-input" style="display:none !important" accept="image/jpeg,image/png" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'No file chosen';}"><label class="btn btn-secondary btn-sm" for="photo">ছবি বাছুন</label><span class="adm-file-name">No file chosen</span></span>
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

<div class="panel adm-p-account">
    <div class="panel-head">অ্যাকাউন্টের তথ্য</div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">রোল</span><span class="v">অ্যাডমিন</span></div>
            <div class="adm-info-row"><span class="k">ব্যালেন্স</span><span class="v"><?= (int) ($row['balance'] ?? 0) ?> ক্রেডিট</span></div>
            <div class="adm-info-row"><span class="k">যোগদান</span><span class="v"><?= e($fmtDate($row['created_at'] ?? '')) ?></span></div>
            <div class="adm-info-row"><span class="k">সর্বশেষ লগইন</span><span class="v"><?= e($fmtDate($row['last_login_at'] ?? '')) ?></span></div>
            <div class="adm-info-row"><span class="k">দুই ধাপ যাচাই (2FA)</span><span class="v"><a href="<?= e(repdoc_url('public/2fa/')) ?>">সেটিংস — ঐচ্ছিক</a></span></div>
        </div>
    </div>
</div>

<form class="panel adm-p-pass" method="post" action="profile.php">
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
</div>

<?php admin_page_end(); ?>
