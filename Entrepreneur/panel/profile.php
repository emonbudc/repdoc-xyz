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
            repdoc_device_unbind($userId);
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

/* Premium subscription card values (dates already loaded above). */
$subPct = null;
if ($hasSub && $latestGrant) {
    $gs = strtotime((string) $latestGrant['starts_at']);
    $ge = strtotime((string) $latestGrant['expires_at']);
    if ($gs && $ge && $ge > $gs) {
        $subPct = max(0, min(100, (int) round(($ge - time()) / ($ge - $gs) * 100)));
    }
}
$planLabel = 'সাবস্ক্রিপশন';
if ($latestGrant) {
    $planLabel = match ((int) $latestGrant['months']) {
        1 => 'মাসিক সাবস্ক্রিপশন',
        6 => '৬ মাসের সাবস্ক্রিপশন',
        12 => 'বার্ষিক সাবস্ক্রিপশন',
        default => prottoyon_bn_digits((string) (int) $latestGrant['months']) . ' মাসের সাবস্ক্রিপশন',
    };
}
$officeName = (string) ($office['office_name'] ?? '');

udc_page_start('প্রোফাইল', 'profile.php');
udc_notice();
?>

<div class="udc-profile-banner">
    <img class="pb-avatar" src="<?= e($avatarSrc) ?>" alt="প্রোফাইল ছবি">
    <div class="pb-main">
        <div class="pb-name"><?= e((string) ($row['fullname'] ?? '')) ?></div>
        <div class="pb-contact"><?= e((string) ($row['email'] ?? '')) ?><?php if ((string) ($row['phone'] ?? '') !== ''): ?> · <?= e((string) $row['phone']) ?><?php endif; ?></div>
        <div class="pb-pills">
            <span class="udc-pill-glass">UDC উদ্যোক্তা<?= ($row['status'] ?? '') === 'approved' ? ' · অনুমোদিত' : '' ?></span>
            <?php if ($officeName !== ''): ?>
                <span class="udc-pill-glass"><?= e($officeName) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <div class="udc-banner-stats">
        <div class="udc-bstat">
            <span class="k">ব্যালেন্স</span>
            <span class="v"><?= e(prottoyon_bn_digits((string) (int) ($row['balance'] ?? 0))) ?> ক্রেডিট</span>
        </div>
        <div class="udc-bstat">
            <span class="k">সাবস্ক্রিপশন</span>
            <span class="v"><?= $hasSub ? 'চলমান · ' . e(prottoyon_bn_digits((string) $daysLeft)) . ' দিন বাকি' : 'নেই' ?></span>
        </div>
        <div class="udc-bstat">
            <span class="k">সদস্য হয়েছেন</span>
            <span class="v"><?= e($fmtDate($row['created_at'] ?? '')) ?></span>
        </div>
    </div>
</div>

<div class="udc-profile-grid">

    <section class="udc-sub-card udc-p-sub" aria-label="সাবস্ক্রিপশন">
        <div class="sc-head">
            <span class="sc-name"><?= e($planLabel) ?></span>
            <?php if ($hasSub): ?>
                <span class="udc-pill-live">চলমান</span>
            <?php elseif ($latestGrant): ?>
                <span class="udc-pill-glass">মেয়াদ শেষ</span>
            <?php else: ?>
                <span class="udc-pill-glass">নেই</span>
            <?php endif; ?>
        </div>
        <?php if ($hasSub): ?>
            <div class="sc-body">
                <?php if ($subPct !== null): ?>
                    <?php $ringC = 2 * M_PI * 30; ?>
                    <span class="udc-sub-ring" aria-hidden="true">
                        <svg width="76" height="76" viewBox="0 0 76 76">
                            <defs>
                                <linearGradient id="udcRingGrad" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0%" stop-color="#1677FF"/>
                                    <stop offset="100%" stop-color="#1E4FE0"/>
                                </linearGradient>
                            </defs>
                            <circle class="ring-bg" cx="38" cy="38" r="30" fill="none" stroke-width="6"/>
                            <circle class="ring-fg" cx="38" cy="38" r="30" fill="none" stroke-width="6" stroke-linecap="round"
                                    stroke-dasharray="<?= round($ringC, 1) ?>" stroke-dashoffset="<?= round($ringC * (1 - $subPct / 100), 1) ?>"/>
                        </svg>
                        <span class="ring-c"><?= e(prottoyon_bn_digits((string) $subPct)) ?>%</span>
                    </span>
                <?php endif; ?>
                <div>
                    <div class="sc-days"><?= e(prottoyon_bn_digits((string) $daysLeft)) ?> দিন বাকি</div>
                    <div class="sc-meta">মেয়াদ শেষ: <?= e($fmtDate($subUntil)) ?></div>
                </div>
            </div>
        <?php elseif ($latestGrant): ?>
            <div class="sc-meta" style="margin-top:12px;position:relative">সর্বশেষ সাবস্ক্রিপশন শেষ হয়েছে <?= e($fmtDate($latestGrant['expires_at'])) ?>।</div>
        <?php else: ?>
            <div class="sc-meta" style="margin-top:12px;position:relative">কোনো সাবস্ক্রিপশন নেই।</div>
        <?php endif; ?>
        <?php if ($latestGrant): ?>
            <div class="sc-rows">
                <div><span class="k">সর্বশেষ প্ল্যান</span><span class="v"><?= e(prottoyon_bn_digits((string) (int) $latestGrant['months'])) ?> মাস — ৳<?= e(prottoyon_bn_digits(number_format((int) $latestGrant['price']))) ?></span></div>
                <div><span class="k">শুরু</span><span class="v"><?= e($fmtDate($latestGrant['starts_at'])) ?></span></div>
            </div>
        <?php endif; ?>
        <?php if ($pendingReq): ?>
            <p class="sc-note">আপনার একটি সাবস্ক্রিপশন অনুরোধ যাচাইয়ের অপেক্ষায় আছে — প্ল্যান: <?= e($pendingPlanLabel) ?>, TrxID: <?= e((string) ($pendingReq['trx_id'] ?? '')) ?> (<?= e($fmtDate($pendingReq['created_at'] ?? '')) ?>)।</p>
        <?php endif; ?>
        <a class="udc-btn-light sc-cta" href="<?= e(repdoc_url('public/subscribe/')) ?>"><?= $hasSub ? 'সাবস্ক্রিপশন বাড়ান' : 'সাবস্ক্রিপশন কিনুন' ?></a>
    </section>

    <div class="panel udc-p-account">
        <div class="panel-head">অ্যাকাউন্টের তথ্য</div>
        <div class="panel-body">
            <div class="udc-info-rows">
                <div class="udc-info-row"><span class="k">ব্যালেন্স</span><span class="v"><?= e(prottoyon_bn_digits((string) (int) ($row['balance'] ?? 0))) ?> ক্রেডিট</span></div>
                <div class="udc-info-row"><span class="k">অফিস</span><span class="v"><?= e($officeName !== '' ? $officeName : '—') ?></span></div>
                <div class="udc-info-row"><span class="k">এলাকা</span><span class="v"><?= e(trim((string) ($office['upazila'] ?? '') . ', ' . (string) ($office['district'] ?? ''), ', ') ?: '—') ?></span></div>
                <div class="udc-info-row"><span class="k">যোগদান</span><span class="v"><?= e($fmtDate($row['created_at'] ?? '')) ?></span></div>
                <div class="udc-info-row"><span class="k">সর্বশেষ লগইন</span><span class="v"><?= e($fmtDate($row['last_login_at'] ?? '')) ?></span></div>
            </div>
            <p style="margin:12px 0 0;font-size:.78rem;color:var(--text-muted)">অফিসের তথ্য বদলাতে <a href="office.php">অফিস সেটিংস</a> পেজে যান।</p>
            <p style="margin:6px 0 0;font-size:.78rem;color:var(--text-muted)">পাসওয়ার্ড, দুই ধাপ যাচাই (2FA) ও লগড ইন ব্রাউজারের সেটিংস <a href="<?= e(repdoc_url('Entrepreneur/panel/accountsecurity.php')) ?>">অ্যাকাউন্ট সিকিউরিটি</a> পেজে পাবেন।</p>
        </div>
    </div>

    <form class="panel udc-p-form" method="post" action="profile.php" enctype="multipart/form-data">
        <div class="panel-head">তথ্য ও ছবি</div>
        <div class="panel-body">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="field">
                <label for="photo">প্রোফাইল ছবি (JPG/PNG, সর্বোচ্চ ২ MB)</label>
                <div class="udc-photo-row">
                    <img src="<?= e($avatarSrc) ?>" alt="বর্তমান ছবি">
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png">
                </div>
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
            <div class="field" style="margin-top:14px">
                <button type="submit" class="btn btn-primary">সেভ করুন</button>
            </div>
        </div>
    </form>

    <form class="panel udc-p-pass" method="post" action="profile.php">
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
            <div class="field" style="margin-top:14px">
                <button type="submit" class="btn btn-primary">পাসওয়ার্ড বদলান</button>
            </div>
        </div>
    </form>

</div>

<?php if (function_exists('repdoc_pw_toggle_script')) echo repdoc_pw_toggle_script(); ?>

<?php udc_page_end(); ?>
