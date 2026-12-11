<?php
declare(strict_types=1);

/**
 * Repdoc — admin: my profile.
 * Profile photo, name/phone editing, and password change
 * (the current password is always required).
 *
 * Group 12 fresh redo, 2026-12-11: banner with glass pills kept as the
 * reference device (status pill tinted blue/amber per the shared chip
 * scale), account info as a shared .panel with .adm-info-rows. The
 * edit form lives in the banner pen modal and the password/2FA forms in
 * the account-security renderer (src/account_security.php, untouched);
 * both already submit via Ajax with in-place updates, so no
 * repdoc:live-applied reload listener is needed here. The POST →
 * flash → redirect path below stays as the no-JS fallback. No inline
 * styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

$me = current_user();
$userId = (int) $me['id'];
$row = repdoc_user_by_id($userId);
if ($row === null) {
    redirect('index.php');
}

if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
    && in_array((string) ($_POST['action'] ?? ''), ['password', 'totp_secret', 'totp_confirm', 'totp_disable'], true)) {
    require_once dirname(__DIR__) . '/src/account_security.php';
    repdoc_acctsec_handle_ajax($me);
}
if (($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "XMLHttpRequest"
    && (string) ($_POST["action"] ?? "") === "profile") {
    require_once dirname(__DIR__) . "/src/account_security.php";
    repdoc_profile_edit_ajax($me);
}
/* No-JS fallback for the security forms (password/2FA): plain POST,
   same rules as Ajax, flash + redirect (G1-07). Profile action is
   left for the handler below. */
require_once dirname(__DIR__) . '/src/account_security.php';
repdoc_acctsec_handle_plain($me, 'profile.php', '#security/');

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
        if (strlen($new) < 8) {
            flash_set('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।');
            redirect('profile.php#security/password');
        }
        if ($new === $current) {
            flash_set('error', 'নতুন পাসওয়ার্ড আগেরটার মতো হতে পারবে না।');
            redirect('profile.php#security/password');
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
$status = (string) ($row['status'] ?? '');
/* Glass-pill tint per the shared chip scale: approved is blue by design
   (not green); pending amber. No red glass variant exists in
   admin-theme.css, so rejected/other statuses stay untinted. */
$statusPill = ['approved' => ' is-blue', 'pending' => ' is-amber'][$status] ?? '';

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
    <?php require_once dirname(__DIR__) . "/src/account_security.php"; repdoc_profile_edit_pen(); ?>
    <img class="pb-avatar" src="<?= e($avatarSrc) ?>" alt="প্রোফাইল ছবি">
    <div class="pb-main">
        <div class="pb-name"><?= e((string) ($row['fullname'] ?? '')) ?></div>
        <div class="pb-contact"><?= e((string) ($row['email'] ?? '')) ?></div>
        <div class="pb-pills">
            <span class="adm-pill-glass is-blue">অ্যাডমিন</span>
            <span class="adm-pill-glass<?= $statusPill ?>"><?= e($status) ?></span>
            <span class="adm-pill-glass is-amber"><?= (int) ($row['balance'] ?? 0) ?> ক্রেডিট</span>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/src/account_security.php';
repdoc_profile_section_tabs();
?>

<div data-profile-section="personal" id="section-personal" role="tabpanel" aria-labelledby="tab-personal">

<div class="adm-profile-grid">

<div class="panel adm-p-account">
    <div class="panel-head">অ্যাকাউন্টের তথ্য
        <button type="button" class="btn btn-secondary btn-sm" data-profile-edit-open>
            <span class="material-icons" aria-hidden="true">edit</span> তথ্য এডিট করুন
        </button>
    </div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">নাম</span><span class="v pb-name"><?= e((string) ($row['fullname'] ?? '')) ?></span></div>
            <div class="adm-info-row"><span class="k">ইমেইল</span><span class="v"><?= e((string) ($row['email'] ?? '')) ?></span></div>
            <div class="adm-info-row"><span class="k">ফোন</span><span class="v" data-profile-phone><?= e((string) ($row['phone'] ?? '') !== '' ? (string) $row['phone'] : '—') ?></span></div>
            <div class="adm-info-row"><span class="k">রোল</span><span class="v">অ্যাডমিন</span></div>
            <div class="adm-info-row"><span class="k">ব্যালেন্স</span><span class="v"><?= (int) ($row['balance'] ?? 0) ?> ক্রেডিট</span></div>
            <div class="adm-info-row"><span class="k">যোগদান</span><span class="v"><?= e($fmtDate($row['created_at'] ?? '')) ?></span></div>
            <div class="adm-info-row"><span class="k">সর্বশেষ লগইন</span><span class="v"><?= e($fmtDate($row['last_login_at'] ?? '')) ?></span></div>
        </div>
    </div>
</div>

</div>
</div>

<div data-profile-section="security" id="section-security" role="tabpanel" aria-labelledby="tab-security" hidden>
<?php repdoc_acctsec_render($me, true); ?>
</div>

<?php repdoc_profile_edit_modal($row, $avatarSrc, $photoUrl !== ""); ?>
<?php admin_page_end(); ?>
