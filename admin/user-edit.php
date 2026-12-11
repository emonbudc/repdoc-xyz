<?php
declare(strict_types=1);

/**
 * Repdoc — admin: User Edit (single-user deep view).
 *
 * Companion to admin/users.php, matching the preview Space's User
 * Edit view: identity card + cards for basic info, role & status,
 * balance (with the user's ledger), subscription (extend/cancel),
 * entrepreneur profile + tool access, password, a dedicated 2FA
 * card, a device card, and the danger zone. Every card posts to the
 * handlers below, which reuse the same src/ helpers as users.php.
 * There is deliberately NO direct 2FA reset here — resets happen
 * only through the NID + selfie + email-code queue on users.php.
 *
 * Group 13 fresh redo, 2026-12-11: inline styles removed; the
 * approved .ub-card / .ub-field / .ub-idcard page components (defined
 * in admin-users.css, the page stylesheet) are kept as the approved
 * layout, with shared .adm-switch, tinted chips and .admin-table
 * patterns where they already applied. The subscription progress
 * width is data-driven (data-pct + JS) instead of an inline style.
 * Backend logic unchanged; forms stay plain POST → flash → redirect.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user-admin.php';
require_once dirname(__DIR__) . '/src/entrepreneur_account.php';

$db     = repdoc_db();
$me     = current_user();
$selfId = (int) $me['id'];
$uid    = (int) ($_REQUEST['id'] ?? $_POST['user_id'] ?? 0);

$user = ($db && $uid > 0) ? admin_user_find($db, $uid) : null;
if (!$user) {
    flash_set('error', 'ইউজার পাওয়া যায়নি।');
    redirect('users.php');
}

// ── POST handlers ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        redirect('user-edit.php?id=' . $uid);
    }
    $action = (string) ($_POST['action'] ?? '');
    $back = 'user-edit.php?id=' . $uid;

    try {
        switch ($action) {
            case 'profile': {
                $name  = trim((string) ($_POST['fullname'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $email = trim((string) ($_POST['email'] ?? ''));
                $addr  = trim((string) ($_POST['address'] ?? ''));
                $profileOld = ['fullname' => $name, 'phone' => $phone, 'email' => $email, 'address' => $addr];
                if ($name === '') {
                    ua_old_store('ue_profile_' . $uid, $profileOld, ['fullname' => 'নাম খালি রাখা যাবে না।']);
                    flash_set('error', 'নাম খালি রাখা যাবে না।');
                    break;
                }
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    ua_old_store('ue_profile_' . $uid, $profileOld, ['email' => 'সঠিক ইমেইল ঠিকানা দিন।']);
                    flash_set('error', 'সঠিক ইমেইল ঠিকানা দিন।');
                    break;
                }
                if ($phone !== '' && !preg_match('/^[+0-9][0-9\s\-()]{6,19}$/', $phone)) {
                    ua_old_store('ue_profile_' . $uid, $profileOld, ['phone' => 'মোবাইল নম্বরটি সঠিক নয়।']);
                    flash_set('error', 'মোবাইল নম্বরটি সঠিক নয়।');
                    break;
                }
                $st = $db->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
                $st->execute([$email, $uid]);
                if ($st->fetchColumn()) {
                    ua_old_store('ue_profile_' . $uid, $profileOld, ['email' => 'এই ইমেইল অন্য অ্যাকাউন্টে ব্যবহৃত হচ্ছে।']);
                    flash_set('error', 'এই ইমেইল অন্য অ্যাকাউন্টে ব্যবহৃত হচ্ছে।');
                    break;
                }
                $db->prepare('UPDATE users SET fullname = ?, phone = ?, email = ? WHERE id = ?')
                   ->execute([$name, $phone, $email, $uid]);
                ua_set_user_setting($db, $uid, 'profile_address', $addr);
                flash_set('ok', 'মৌলিক তথ্য সংরক্ষণ করা হয়েছে।');
                break;
            }

            case 'role_status': {
                $target = (string) ($_POST['role_target'] ?? 'user');
                $newStatus = (string) ($_POST['status'] ?? '');
                $statusSaved = false;
                if (in_array($newStatus, ['approved', 'pending', 'rejected'], true)) {
                    if ($newStatus === 'rejected' && $uid === $selfId) {
                        flash_set('error', 'নিজের অ্যাকাউন্ট বন্ধ করা যাবে না — কিছুই সেভ হয়নি।');
                        break;
                    }
                    $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $uid]);
                    $statusSaved = true;
                }
                $res = ua_apply_role($db, $uid, $target, $selfId);
                if ($res['ok']) {
                    flash_set('ok', 'রোল ও অবস্থা সংরক্ষণ করা হয়েছে।');
                } elseif ($statusSaved) {
                    // Partial save must be unmistakable (G2-05).
                    flash_set('warn', 'আংশিক সেভ হয়েছে: অবস্থা বদলেছে, কিন্তু রোল বদলায়নি — ' . $res['message']);
                } else {
                    flash_set('error', $res['message'] . ' কিছুই সেভ হয়নি।');
                }
                break;
            }

            case 'approve':
                $db->prepare("UPDATE users SET status = 'approved' WHERE id = ?")->execute([$uid]);
                flash_set('ok', 'অ্যাকাউন্ট অনুমোদন করা হয়েছে।');
                break;

            case 'balance': {
                $amount = (int) ($_POST['amount'] ?? 0);
                $note   = trim((string) ($_POST['note'] ?? ''));
                if ($amount === 0) {
                    ua_old_store('ue_balance_' . $uid, ['amount' => (string) ($_POST['amount'] ?? ''), 'note' => $note], ['amount' => 'সঠিক পরিমাণ লিখুন (যেমন 500 বা -200)।']);
                    flash_set('error', 'সঠিক পরিমাণ লিখুন (যেমন 500 বা -200)।');
                    break;
                }
                $result = adjust_balance($uid, $amount, $note !== '' ? $note : 'admin-adjust', $selfId);
                flash_set($result['ok'] ? 'ok' : 'error', $result['ok']
                    ? 'ব্যালেন্স আপডেট হয়েছে। নতুন ব্যালেন্স: ' . ua_bn_money((int) ($result['balance'] ?? 0))
                    : $result['message']);
                break;
            }

            case 'sub_extend': {
                $plan = repdoc_subscription_plan((string) ($_POST['plan_key'] ?? ''));
                if ($plan === null) {
                    flash_set('error', 'প্ল্যানটি পাওয়া যায়নি।');
                    break;
                }
                $expires = repdoc_subscription_grant($uid, (int) $plan['months'], (int) $plan['price'], 'manual', 'admin-edit', $selfId);
                flash_set($expires ? 'ok' : 'error', $expires
                    ? 'সাবস্ক্রিপশনের মেয়াদ বাড়ানো হয়েছে। নতুন মেয়াদ শেষ: ' . ua_bn_date($expires)
                    : 'মেয়াদ বাড়ানো যায়নি।');
                break;
            }

            case 'sub_cancel':
                $db->prepare('UPDATE subscription_grants SET expires_at = ? WHERE user_id = ? AND expires_at > ?')
                   ->execute([date('Y-m-d H:i:s'), $uid, date('Y-m-d H:i:s')]);
                flash_set('ok', 'সাবস্ক্রিপশন বাতিল করা হয়েছে।');
                break;

            case 'ent_save': {
                $prof = office_profile($uid);
                $prof['office_name']   = trim((string) ($_POST['office_name'] ?? ''));
                $prof['chairman_name'] = trim((string) ($_POST['chairman_name'] ?? ''));
                $prof['upazila']       = trim((string) ($_POST['upazila'] ?? ''));
                $prof['district']      = trim((string) ($_POST['district'] ?? ''));
                save_office_profile($uid, $prof);
                foreach (['bdris' => 'tool_access_bdris', 'prottoyon' => 'tool_access_prottoyon', 'generator' => 'tool_access_generator'] as $field => $key) {
                    ua_set_user_setting($db, $uid, $key, !empty($_POST['tool_' . $field]) ? '1' : '0');
                }
                flash_set('ok', 'উদ্যোক্তা প্রোফাইল সংরক্ষণ করা হয়েছে।');
                break;
            }

            case 'password': {
                $new = (string) ($_POST['new_password'] ?? '');
                $confirm = (string) ($_POST['new_password2'] ?? '');
                if (strlen($new) < 8) {
                    ua_old_store('ue_password_' . $uid, [], ['new_password' => 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।']);
                    flash_set('error', 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।');
                    break;
                }
                if ($new !== $confirm) {
                    ua_old_store('ue_password_' . $uid, [], ['new_password2' => 'দুটি পাসওয়ার্ড মিলছে না।']);
                    flash_set('error', 'দুটি পাসওয়ার্ড মিলছে না।');
                    break;
                }
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                   ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
                repdoc_device_unbind($uid);
                flash_set('ok', 'পাসওয়ার্ড সেট করা হয়েছে। ইউজারের সব সেশন শেষ হয়ে গেছে।');
                break;
            }

            case 'device_reset':
                repdoc_device_unbind($uid);
                flash_set('ok', 'ডিভাইস রিসেট হয়েছে — পরের লগইনে নতুন ডিভাইস বাঁধা হবে।');
                break;

            case 'close_account':
                if ($uid === $selfId) {
                    flash_set('error', 'নিজের অ্যাকাউন্ট বন্ধ করা যাবে না।');
                    break;
                }
                $db->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$uid]);
                flash_set('ok', 'অ্যাকাউন্ট বন্ধ করা হয়েছে।');
                break;

            case 'delete_account':
                if ($uid === $selfId) {
                    flash_set('error', 'নিজের অ্যাকাউন্ট মুছা যাবে না।');
                    break;
                }
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
                flash_set('ok', 'ইউজার মুছে ফেলা হয়েছে। (লেনদেনের রেকর্ড থেকে যাবে।)');
                redirect('users.php');

            default:
                flash_set('error', 'অজানা অ্যাকশন।');
        }
    } catch (Throwable $e) {
        flash_set('error', 'কাজটি সম্পন্ন হয়নি — আবার চেষ্টা করুন।');
    }

    redirect($back);
}

// ── View data ──
$user    = admin_user_find($db, $uid) ?: $user;
$roleKey = ua_role_key($db, $user);
$isEnt   = $roleKey === 'entrepreneur';
$prof    = office_profile($uid);
if ($isEnt && $db) {
    // Prefill empty office fields from the approved entrepreneur
    // application — that is where the union/chairman data first lives.
    try {
        $st = $db->prepare("SELECT * FROM entrepreneur_apps WHERE LOWER(email) = ? AND status = 'approved' ORDER BY id DESC");
        $st->execute([strtolower((string) $user['email'])]);
        $app = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        $app = null;
    }
    if ($app) {
        if (trim((string) ($prof['office_name'] ?? '')) === '')   $prof['office_name']   = (string) ($app['union_parishad'] ?? '');
        if (trim((string) ($prof['chairman_name'] ?? '')) === '') $prof['chairman_name'] = (string) (($app['chairman_name_bn'] ?? '') !== '' ? $app['chairman_name_bn'] : ($app['chairman_name_en'] ?? ''));
        if (trim((string) ($prof['upazila'] ?? '')) === '')       $prof['upazila']       = (string) ($app['upazila'] ?? '');
        if (trim((string) ($prof['district'] ?? '')) === '')      $prof['district']      = (string) ($app['district'] ?? '');
    }
}
$address = ua_user_setting($db, $uid, 'profile_address', '');
$devRow  = ua_device_map($db)[$uid] ?? null;
$devLabel = $devRow ? trim((string) ($devRow['label'] ?? '')) : '';
$totpMap = admin_totp_map();
$totpEnrolled = array_key_exists($uid, $totpMap);
$totpEnrolledAt = $totpMap[$uid] ?? null;
$pendingReset = $db ? repdoc_totp_reset_pending_for_user($uid) : null;
$subInfo = ua_sub_info($db, $uid);
$plans   = repdoc_subscription_plans();
$ledgerRows = $db ? ledger(5, $uid) : [];
$downloads = 0;
if ($db) {
    try {
        $st = $db->prepare('SELECT COUNT(*) FROM usage_log WHERE user_id = ?');
        $st->execute([$uid]);
        $downloads = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $downloads = 0;
    }
}
$toolAccess = [
    'bdris'     => ua_user_setting($db, $uid, 'tool_access_bdris', '1') === '1',
    'prottoyon' => ua_user_setting($db, $uid, 'tool_access_prottoyon', '1') === '1',
    'generator' => ua_user_setting($db, $uid, 'tool_access_generator', '1') === '1',
];
$statusChip = match ((string) $user['status']) {
    'approved' => '<span class="adm-chip adm-chip-ok">সক্রিয়</span>',
    'pending'  => '<span class="adm-chip adm-chip-amber">পেন্ডিং</span>',
    default    => '<span class="adm-chip adm-chip-bad">বন্ধ</span>',
};
$roleChip = match ($roleKey) {
    'admin'        => '<span class="adm-chip adm-chip-role-admin">অ্যাডমিন</span>',
    'entrepreneur' => '<span class="adm-chip adm-chip-role-ent">উদ্যোক্তা</span>',
    default        => '<span class="adm-chip adm-chip-role-user">সাধারণ ইউজার</span>',
};

$oldProfile = ua_old_take('ue_profile_' . $uid);
$oldBalance = ua_old_take('ue_balance_' . $uid);
$oldPassword = ua_old_take('ue_password_' . $uid);

admin_page_start('ইউজার সম্পাদনা', 'users.php');
admin_notice();
?>

<p class="ub-field"><a class="ub-backlink" href="users.php"><span class="material-icons" aria-hidden="true">arrow_back</span>সব ইউজার</a></p>
<div class="admin-page-head">
    <div>
        <h1 class="admin-title">ইউজার সম্পাদনা</h1>
        <p class="admin-sub">এক পেজেই প্রোফাইল, রোল, ব্যালেন্স, সাবস্ক্রিপশন ও উদ্যোক্তা তথ্য।</p>
    </div>
</div>

<div class="ub-idcard">
    <span class="admin-avatar" aria-hidden="true"><?= e(ua_initials((string) ($user['fullname'] ?? ''), (string) ($user['email'] ?? ''))) ?></span>
    <div class="ub-id-main">
        <div class="ub-id-name"><?= e($user['fullname'] ?: '—') ?></div>
        <div class="ub-id-meta"><?= e((string) $user['email']) ?><?= !empty($user['phone']) ? ' · ' . e((string) $user['phone']) : '' ?> · যোগদান: <?= ua_bn_date((string) ($user['created_at'] ?? '')) ?></div>
        <div class="ub-id-chips">
            <?= $roleChip ?>
            <?= $statusChip ?>
            <?php if ($totpEnrolled): ?>
                <span class="adm-chip adm-chip-info">2FA: চালু আছে</span>
            <?php else: ?>
                <span class="adm-chip adm-chip-sub-off">2FA: সেটআপ হয়নি</span>
            <?php endif; ?>
            <span class="adm-chip adm-chip-cat">ডিভাইস: <?= $devLabel !== '' ? e($devLabel) : 'বাঁধা নেই' ?></span>
            <span class="adm-chip adm-chip-cat">আইডি #<?= ua_bn_num($uid) ?></span>
        </div>
    </div>
    <div class="ub-id-side">
        <div>শেষ লগইন: <b><?= !empty($user['last_login_at']) ? ua_bn_date((string) $user['last_login_at'], true) : '—' ?></b></div>
        <div>মোট ডাউনলোড: <b><?= ua_bn_num(number_format($downloads)) ?>টি</b></div>
    </div>
</div>

<div class="ub-edit-grid">

    <!-- ১) মৌলিক তথ্য -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">person</span>মৌলিক তথ্য</div>
        <form class="ub-card-body" method="post" action="user-edit.php?id=<?= $uid ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="ub-field"><label for="ue-name">নাম</label><input type="text" id="ue-name" name="fullname" required value="<?= e($oldProfile['values']['fullname'] ?? (string) ($user['fullname'] ?? '')) ?>"<?= ua_field_attrs($oldProfile['errors'], 'fullname', 'ue-err-name') ?>><?= ua_field_error_html($oldProfile['errors'], 'fullname', 'ue-err-name') ?></div>
            <div class="ub-field"><label for="ue-phone">মোবাইল</label><input type="tel" id="ue-phone" name="phone" inputmode="tel" value="<?= e($oldProfile['values']['phone'] ?? (string) ($user['phone'] ?? '')) ?>"<?= ua_field_attrs($oldProfile['errors'], 'phone', 'ue-err-phone') ?>><?= ua_field_error_html($oldProfile['errors'], 'phone', 'ue-err-phone') ?></div>
            <div class="ub-field"><label for="ue-email">ইমেইল</label><input type="email" id="ue-email" name="email" required value="<?= e($oldProfile['values']['email'] ?? (string) ($user['email'] ?? '')) ?>"<?= ua_field_attrs($oldProfile['errors'], 'email', 'ue-err-email') ?>><?= ua_field_error_html($oldProfile['errors'], 'email', 'ue-err-email') ?></div>
            <div class="ub-field"><label for="ue-addr">ঠিকানা</label><textarea id="ue-addr" name="address"><?= e($oldProfile['values']['address'] ?? $address) ?></textarea></div>
            <button type="submit" class="btn btn-primary"><span class="material-icons" aria-hidden="true">save</span> সংরক্ষণ করুন</button>
        </form>
    </div>

    <!-- ২) রোল ও অবস্থা -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">admin_panel_settings</span>রোল ও অবস্থা</div>
        <form class="ub-card-body" method="post" action="user-edit.php?id=<?= $uid ?>" id="ueRoleForm" data-user-name="<?= e((string) ($user['fullname'] ?: $user['email'])) ?>" data-current-role="<?= e($roleKey) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="role_status">
            <div class="ub-field"><label for="ue-role">রোল</label>
                <select id="ue-role" name="role_target">
                    <option value="user"<?= $roleKey === 'user' ? ' selected' : '' ?>>সাধারণ ইউজার</option>
                    <option value="entrepreneur"<?= $roleKey === 'entrepreneur' ? ' selected' : '' ?>>উদ্যোক্তা</option>
                    <option value="admin"<?= $roleKey === 'admin' ? ' selected' : '' ?>>অ্যাডমিন</option>
                </select>
            </div>
            <div class="ub-field"><label for="ue-status">অবস্থা</label>
                <select id="ue-status" name="status">
                    <option value="approved"<?= $user['status'] === 'approved' ? ' selected' : '' ?>>সক্রিয়</option>
                    <option value="pending"<?= $user['status'] === 'pending' ? ' selected' : '' ?>>পেন্ডিং</option>
                    <option value="rejected"<?= $user['status'] === 'rejected' ? ' selected' : '' ?>>বন্ধ</option>
                </select>
            </div>
            <div class="ub-field"><p class="ub-hint">নিজের রোল বদলানো যাবে না। রোল "উদ্যোক্তা" করলে অনুমোদিত উদ্যোক্তা প্রোফাইল সক্রিয় হয়; "সাধারণ ইউজার" করলে তা বন্ধ হয়ে যায়।</p></div>
            <button type="submit" class="btn btn-primary"><span class="material-icons" aria-hidden="true">save</span> সংরক্ষণ করুন</button>
        </form>
        <?php if ($user['status'] !== 'approved'): ?>
            <form class="ub-card-body" method="post" action="user-edit.php?id=<?= $uid ?>" data-confirm="“<?= e((string) ($user['fullname'] ?: $user['email'])) ?>”-এর অ্যাকাউন্ট অনুমোদন করবেন? তিনি লগইন করতে পারবেন।" data-confirm-ok="হ্যাঁ, অনুমোদন করুন">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <button type="submit" class="btn btn-secondary"><span class="material-icons" aria-hidden="true">check_circle</span> অ্যাকাউন্ট অনুমোদন</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- ৩) ব্যালেন্স -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">account_balance_wallet</span>ব্যালেন্স</div>
        <div class="ub-card-body">
            <p class="ub-big-balance"><?= ua_bn_money((int) $user['balance']) ?> <small>বর্তমান ব্যালেন্স</small></p>
            <form method="post" action="user-edit.php?id=<?= $uid ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="balance">
                <div class="ub-field"><label for="ue-amt">পরিমাণ (+ যোগ / − বিয়োগ)</label><input type="number" id="ue-amt" name="amount" step="1" required inputmode="numeric" value="<?= e($oldBalance['values']['amount'] ?? '') ?>" placeholder="যেমন: 500 বা -200"<?= ua_field_attrs($oldBalance['errors'], 'amount', 'ue-err-amt') ?>><?= ua_field_error_html($oldBalance['errors'], 'amount', 'ue-err-amt') ?></div>
                <div class="ub-field"><label for="ue-note">কারণ / নোট</label><input type="text" id="ue-note" name="note" value="<?= e($oldBalance['values']['note'] ?? '') ?>" placeholder="যেমন: বিকাশ টপ-আপ যাচাই"></div>
                <div class="ub-field"><p class="ub-hint">প্রতিটি পরিবর্তন লেজারে লেখা হয় — লেনদেনের লেজার পেজে দেখা যাবে।</p></div>
                <button type="submit" class="btn btn-primary"><span class="material-icons" aria-hidden="true">payments</span> ব্যালেন্স আপডেট</button>
            </form>
            <?php if ($ledgerRows): ?>
                <div class="ub-ledger">
                    <?php foreach ($ledgerRows as $t): ?>
                        <?php $delta = (int) ($t['delta'] ?? 0); ?>
                        <div class="ub-ledger-row">
                            <div class="ub-ledger-main">
                                <div class="ub-ledger-note"><?= e((string) (($t['reason'] ?? '') !== '' ? $t['reason'] : ($t['tool_key'] ?? '—'))) ?></div>
                                <div class="ub-ledger-time"><?= ua_bn_date((string) ($t['created_at'] ?? ''), true) ?><?= !empty($t['ref']) ? ' · ' . e((string) $t['ref']) : '' ?></div>
                            </div>
                            <span class="ub-ledger-amt <?= $delta >= 0 ? 'is-plus' : 'is-minus' ?>"><?= $delta >= 0 ? '+' : '−' ?><?= ua_bn_money(abs($delta)) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="ub-ledger">
                    <p class="ub-ledger-empty">এখনো কোনো লেনদেন নেই</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ৪) সাবস্ক্রিপশন -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">workspace_premium</span>সাবস্ক্রিপশন</div>
        <div class="ub-card-body">
            <?php if ($subInfo['until'] !== '' && $subInfo['grant']): ?>
                <?php
                $g = $subInfo['grant'];
                $start = strtotime((string) $g['starts_at']) ?: time();
                $end = strtotime((string) $g['expires_at']) ?: time();
                $totalDays = max(1, (int) round(($end - $start) / 86400));
                $leftDays = max(0, (int) floor(($end - time()) / 86400));
                $pct = $subInfo['active'] ? max(0, min(100, (int) round((time() - $start) / max(1, $end - $start) * 100))) : 100;
                ?>
                <div>
                    <?php if ($subInfo['active']): ?>
                        <span class="adm-chip adm-chip-sub-on">সক্রিয় · <?= e($subInfo['plan_label']) ?></span>
                        <span class="admin-sub">শেষ হতে <?= ua_bn_num($leftDays) ?> দিন বাকি</span>
                    <?php else: ?>
                        <span class="adm-chip adm-chip-sub-exp">মেয়াদ শেষ</span>
                    <?php endif; ?>
                </div>
                <div class="ub-progress" role="progressbar" aria-label="সাবস্ক্রিপশনের মেয়াদ অতিবাহিত" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><span data-pct="<?= $pct ?>"></span></div>
                <div class="ub-kv"><span>শুরু</span><b><?= ua_bn_date((string) $g['starts_at']) ?></b></div>
                <div class="ub-kv"><span>মেয়াদ শেষ</span><b><?= ua_bn_date((string) $g['expires_at']) ?></b></div>
                <div class="ub-kv"><span>অবশিষ্ট</span><b><?= ua_bn_num($leftDays) ?> / <?= ua_bn_num($totalDays) ?> দিন</b></div>
            <?php else: ?>
                <div class="ub-field"><p class="ub-note-muted">এই ইউজারের কোনো সাবস্ক্রিপশন নেই (ফ্রি)। নিচে থেকে প্ল্যান বেছে মেয়াদ বাড়িয়ে দিন।</p></div>
            <?php endif; ?>
            <form method="post" action="user-edit.php?id=<?= $uid ?>" class="ub-field" id="ueSubExtendForm" data-confirm="“<?= e((string) ($user['fullname'] ?: $user['email'])) ?>”-এর সাবস্ক্রিপশনের মেয়াদ বাড়াবেন?" data-confirm-ok="হ্যাঁ, মেয়াদ বাড়ান">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="sub_extend">
                <div class="ub-field">
                    <label for="ue-plan">প্ল্যান</label>
                    <select id="ue-plan" name="plan_key">
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= e((string) $p['key']) ?>"><?= e((string) $p['label']) ?> — <?= ua_bn_money((int) $p['price']) ?> (<?= ua_bn_num((int) $p['months']) ?> মাস)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><span class="material-icons" aria-hidden="true">event_available</span> মেয়াদ বাড়ান</button>
            </form>
            <?php if ($subInfo['active']): ?>
                <form method="post" action="user-edit.php?id=<?= $uid ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="sub_cancel">
                    <button type="submit" class="btn ub-btn-danger-o" data-ub-arm data-arm-label="নিশ্চিত? <?= e((string) ($user['fullname'] ?: $user['email'])) ?>-এর সাবস্ক্রিপশন বাতিল হবে — আবার চাপুন">সাবস্ক্রিপশন বাতিল</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- ৫) উদ্যোক্তা প্রোফাইল -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">storefront</span>উদ্যোক্তা প্রোফাইল</div>
        <?php if ($isEnt): ?>
            <form class="ub-card-body" method="post" action="user-edit.php?id=<?= $uid ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="ent_save">
                <div class="ub-field"><label for="ue-office">ইউনিয়ন পরিষদ</label><input type="text" id="ue-office" name="office_name" value="<?= e((string) ($prof['office_name'] ?? '')) ?>"></div>
                <div class="ub-field"><label for="ue-chair">চেয়ারম্যানের নাম</label><input type="text" id="ue-chair" name="chairman_name" value="<?= e((string) ($prof['chairman_name'] ?? '')) ?>"></div>
                <div class="ub-field"><label for="ue-upz">উপজেলা</label><input type="text" id="ue-upz" name="upazila" value="<?= e((string) ($prof['upazila'] ?? '')) ?>"></div>
                <div class="ub-field"><label for="ue-dist">জেলা</label><input type="text" id="ue-dist" name="district" value="<?= e((string) ($prof['district'] ?? '')) ?>"></div>
                <div class="ub-toggle-row">
                    <span class="ub-toggle-label">BDRIS Tools</span>
                    <label class="adm-switch"><input type="checkbox" name="tool_bdris" aria-label="BDRIS Tools অ্যাক্সেস" value="1"<?= $toolAccess['bdris'] ? ' checked' : '' ?>><span class="track"></span></label>
                </div>
                <div class="ub-toggle-row">
                    <span class="ub-toggle-label">প্রত্যয়ন (Prottoyon)</span>
                    <label class="adm-switch"><input type="checkbox" name="tool_prottoyon" aria-label="প্রত্যয়ন অ্যাক্সেস" value="1"<?= $toolAccess['prottoyon'] ? ' checked' : '' ?>><span class="track"></span></label>
                </div>
                <div class="ub-toggle-row">
                    <span class="ub-toggle-label">ডকুমেন্ট জেনারেটর</span>
                    <label class="adm-switch"><input type="checkbox" name="tool_generator" aria-label="ডকুমেন্ট জেনারেটর অ্যাক্সেস" value="1"<?= $toolAccess['generator'] ? ' checked' : '' ?>><span class="track"></span></label>
                </div>
                <div class="ub-field"><p class="ub-hint">টুল অ্যাক্সেস প্রতি ইউজারের জন্য আলাদা করে সংরক্ষিত থাকে।</p></div>
                <button type="submit" class="btn btn-primary"><span class="material-icons" aria-hidden="true">save</span> সংরক্ষণ করুন</button>
            </form>
        <?php else: ?>
            <div class="ub-card-body">
                <p class="ub-note-muted">এই ইউজার উদ্যোক্তা নন। "রোল ও অবস্থা" কার্ড থেকে রোল "উদ্যোক্তা" করলে অফিস প্রোফাইল ও টুল অ্যাক্সেস এখানে সম্পাদনা করা যাবে।</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- ৬) পাসওয়ার্ড -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">lock_reset</span>পাসওয়ার্ড</div>
        <form class="ub-card-body" method="post" action="user-edit.php?id=<?= $uid ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="ub-field"><label for="ue-pw1">নতুন পাসওয়ার্ড</label><input type="password" id="ue-pw1" name="new_password" required minlength="8" autocomplete="new-password"<?= ua_field_attrs($oldPassword['errors'], 'new_password', 'ue-err-pw1') ?>><?= ua_field_error_html($oldPassword['errors'], 'new_password', 'ue-err-pw1') ?></div>
            <div class="ub-field"><label for="ue-pw2">আবার লিখুন</label><input type="password" id="ue-pw2" name="new_password2" required minlength="8" autocomplete="new-password"<?= ua_field_attrs($oldPassword['errors'], 'new_password2', 'ue-err-pw2') ?>><?= ua_field_error_html($oldPassword['errors'], 'new_password2', 'ue-err-pw2') ?></div>
            <div class="ub-field"><p class="ub-hint">পাসওয়ার্ড বদলালে ইউজারের সব সেশন থেকে লগআউট হয়ে যাবে এবং বাঁধা ডিভাইসের আস্থা বাতিল হবে (কমপক্ষে ৮ অক্ষর)।</p></div>
            <button type="submit" class="btn btn-primary"><span class="material-icons" aria-hidden="true">lock</span> পাসওয়ার্ড সেট করুন</button>
        </form>
    </div>

    <!-- ৭) 2FA — আলাদা কার্ড (মালিকের নির্দেশ) -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">verified_user</span>2FA (দুই ধাপের যাচাই)</div>
        <div class="ub-card-body">
            <div class="adm-stat-chips">
                <?php if ($totpEnrolled): ?>
                    <span class="adm-chip adm-chip-info">চালু আছে</span>
                <?php else: ?>
                    <span class="adm-chip adm-chip-sub-off">সেটআপ হয়নি</span>
                <?php endif; ?>
                <span class="admin-sub">Google Authenticator (TOTP)</span>
            </div>
            <div class="ub-kv"><span>সেটআপের তারিখ</span><b><?= $totpEnrolledAt ? ua_bn_date((string) $totpEnrolledAt, true) : '—' ?></b></div>

            <div class="ub-kv"><span>রিসেট আবেদন</span><b><?= $pendingReset ? 'পেন্ডিং আছে' : 'নেই' ?></b></div>
            <div class="ub-field"><p class="ub-hint">2FA ঐচ্ছিক — ইউজার চাইলে নিজে চালু করেন; চালু থাকলে শুধু নতুন ডিভাইসে লগইনের সময় কোড ব্যবহার করা যায়। প্যানেল থেকে সরাসরি 2FA রিসেট হয় না; রিসেট শুধু ইউজারের NID + সেলফি + ইমেইল কোডের আবেদন অনুমোদন হলে।</p></div>
            <a class="btn btn-secondary" href="users.php#tfa-queue"><span class="material-icons" aria-hidden="true">inbox</span> রিসেট আবেদন দেখুন</a>
        </div>
    </div>

    <!-- ৮) ডিভাইস -->
    <div class="ub-card">
        <div class="ub-card-head"><span class="material-icons" aria-hidden="true">devices</span>ডিভাইস</div>
        <div class="ub-card-body">
            <?php if ($devRow): ?>
                <div class="ub-kv"><span>বাঁধা ডিভাইস</span><b><?= $devLabel !== '' ? e($devLabel) : '—' ?></b></div>
                <div class="ub-kv"><span>বাঁধা হয়েছে</span><b><?= ua_bn_date((string) ($devRow['bound_at'] ?? ''), true) ?></b></div>
                <div class="ub-kv"><span>সর্বশেষ সক্রিয়</span><b><?= ua_bn_date((string) ($devRow['last_seen'] ?? ''), true) ?></b></div>
            <?php else: ?>
                <div class="ub-field"><p class="ub-note-muted">কোনো ডিভাইস বাঁধা নেই<?= !empty($_GET['reset']) ? ' (রিসেট হয়েছে)' : '' ?> — ইউজার পরের লগইনে পাসওয়ার্ড + 2FA দিয়ে নতুন ডিভাইস বাঁধবেন।</p></div>
            <?php endif; ?>
            <div class="ub-field"><p class="ub-hint">নিয়ম: এক অ্যাকাউন্ট = একটি ডিভাইস। পুরনো ডিভাইস হারালে ডিভাইস রিসেটই একমাত্র পুনরুদ্ধারের পথ।</p></div>
            <button type="button" class="btn ub-btn-danger-o" id="ueDeviceResetBtn" <?= $devRow ? '' : 'disabled' ?>>
                <span class="material-icons" aria-hidden="true">phonelink_erase</span> ডিভাইস রিসেট
            </button>
        </div>
    </div>

</div><!-- /.ub-edit-grid -->

<!-- ৯) বিপজ্জনক এলাকা -->
<div class="ub-danger-zone">
    <div class="ub-danger-head"><span class="material-icons" aria-hidden="true">warning</span>বিপজ্জনক এলাকা</div>
    <p class="ub-hint">অ্যাকাউন্ট বন্ধ করলে ইউজার লগইন করতে পারবেন না, তবে সব তথ্য থেকে যাবে — পরে আবার সক্রিয় করা যাবে। অ্যাকাউন্ট মুছলে ইউজারের রেকর্ড স্থায়ীভাবে মুছে যাবে (লেনদেনের ইতিহাস থেকে যাবে)। দুটো কাজেই দুবার চাপ দিয়ে নিশ্চিত করতে হয়।</p>
    <div class="ub-qi-actions">
        <form method="post" action="user-edit.php?id=<?= $uid ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="close_account">
            <button type="submit" class="btn ub-btn-danger-o" data-ub-arm data-arm-label="নিশ্চিত? <?= e((string) ($user['fullname'] ?: $user['email'])) ?>-এর অ্যাকাউন্ট বন্ধ হবে — আবার চাপুন"><span class="material-icons" aria-hidden="true">block</span> অ্যাকাউন্ট বন্ধ করুন</button>
        </form>
        <form method="post" action="user-edit.php?id=<?= $uid ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_account">
            <button type="submit" class="btn btn-danger" data-ub-arm data-arm-label="নিশ্চিত? <?= e((string) ($user['fullname'] ?: $user['email'])) ?>-এর অ্যাকাউন্ট স্থায়ীভাবে মুছবে — আবার চাপুন"><span class="material-icons" aria-hidden="true">delete_forever</span> অ্যাকাউন্ট মুছুন</button>
        </form>
    </div>
</div>

<!-- Device reset confirm modal (same copy as users.php) -->
<div class="ub-backdrop" id="ueBackdrop" hidden>
    <div class="ub-modal" role="dialog" aria-modal="true" aria-labelledby="ueModalTitle">
        <div class="ub-modal-head">
            <span class="material-icons" aria-hidden="true">phonelink_erase</span>
            <h3 id="ueModalTitle">ডিভাইস রিসেট</h3>
            <button type="button" class="ub-modal-x" data-ue-close aria-label="বন্ধ করুন"><span class="material-icons" aria-hidden="true">close</span></button>
        </div>
        <form method="post" action="user-edit.php?id=<?= $uid ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="device_reset">
            <div class="ub-modal-body">
                <div class="ub-field"><p>আপনি <b><?= e($user['fullname'] ?: (string) $user['email']) ?></b>-এর বাঁধা ডিভাইস (<?= $devLabel !== '' ? e($devLabel) : '—' ?>) রিসেট করতে যাচ্ছেন।</p></div>
                <p class="ub-hint">রিসেট হলে ওই ডিভাইসের সেশন সঙ্গে সঙ্গে শেষ হয়ে যাবে। ইউজার পরের লগইনে পাসওয়ার্ড + 2FA কোড দিয়ে নতুন ডিভাইস বাঁধতে পারবেন — এটাই পুরনো ডিভাইস হারালে একমাত্র পুনরুদ্ধারের পথ।</p>
            </div>
            <div class="ub-modal-foot">
                <button type="button" class="btn btn-secondary" data-ue-close>ফিরে যান</button>
                <button type="submit" class="btn btn-danger"><span class="material-icons" aria-hidden="true">phonelink_erase</span> হ্যাঁ, ডিভাইস রিসেট করুন</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';
    // Subscription progress bar: the fill width is data (data-pct),
    // applied here so the markup carries no inline style.
    document.querySelectorAll('.ub-progress > span[data-pct]').forEach(function (el) {
        var pct = Math.max(0, Math.min(100, parseInt(el.getAttribute('data-pct') || '0', 10) || 0));
        el.style.width = pct + '%';
    });

    // Two-step confirm buttons: first click arms (with the user's
    // name), second submits exactly once — the shell plain-POST guard
    // locks the form, and this flag blocks any further clicks.
    document.querySelectorAll('[data-ub-arm]').forEach(function (btn) {
        var original = btn.innerHTML, timer = null;
        btn.addEventListener('click', function (e) {
            if (btn.dataset.fired === '1') { e.preventDefault(); return; }
            if (btn.dataset.armed === '1') { btn.dataset.fired = '1'; return; }
            e.preventDefault();
            btn.dataset.armed = '1';
            btn.textContent = btn.getAttribute('data-arm-label') || 'নিশ্চিত? আবার চাপুন';
            btn.classList.add('ub-armed');
            timer = setTimeout(function () {
                btn.dataset.armed = '';
                btn.innerHTML = original;
                btn.classList.remove('ub-armed');
            }, 5000);
        });
    });

    /* Sub-extend confirm names the chosen plan too. */
    var extendForm = document.getElementById('ueSubExtendForm');
    var planSel = document.getElementById('ue-plan');
    if (extendForm && planSel) {
        var baseConfirm = extendForm.getAttribute('data-confirm') || '';
        var syncConfirm = function () {
            var opt = planSel.options[planSel.selectedIndex];
            extendForm.setAttribute('data-confirm', baseConfirm + (opt ? ' প্ল্যান: ' + opt.textContent.trim() + '।' : ''));
        };
        planSel.addEventListener('change', syncConfirm);
        syncConfirm();
    }

    var firstInvalid = document.querySelector('[aria-invalid="true"]');
    if (firstInvalid) firstInvalid.focus({ preventScroll: false });

    // Device reset modal: focus trap, focus return, scroll-lock,
    // initial focus on the safe (cancel) button.
    var backdrop = document.getElementById('ueBackdrop');
    var openBtn = document.getElementById('ueDeviceResetBtn');
    function closeModal() {
        backdrop.hidden = true;
        document.body.classList.remove('admin-drawer-open');
        if (openBtn) openBtn.focus({ preventScroll: true });
    }
    if (openBtn && backdrop) {
        openBtn.addEventListener('click', function () {
            backdrop.hidden = false;
            document.body.classList.add('admin-drawer-open');
            var cancel = backdrop.querySelector('.ub-modal-foot [data-ue-close]');
            if (cancel) cancel.focus();
        });
        backdrop.addEventListener('click', function (e) { if (e.target === backdrop) closeModal(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !backdrop.hidden) closeModal(); });
        backdrop.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab' || backdrop.hidden) return;
            var f = Array.prototype.slice.call(backdrop.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])'))
                .filter(function (el) { return el.offsetParent !== null; });
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        });
        backdrop.querySelectorAll('[data-ue-close]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });
    }
})();
</script>

<script>
(function () {
    /* G2-05: admin role grant/remove confirm with name. */
    var form = document.getElementById('ueRoleForm');
    if (!form) return;
    var sel = form.querySelector('[name="role_target"]');
    var current = form.getAttribute('data-current-role');
    var name = form.getAttribute('data-user-name') || '';
    function sync() {
        if ((sel.value === 'admin') !== (current === 'admin')) {
            form.setAttribute('data-confirm', sel.value === 'admin'
                ? '“' + name + '”-কে অ্যাডমিন রোল দেবেন? তিনি পুরো অ্যাডমিন প্যানেলে ঢুকতে পারবেন।'
                : '“' + name + '”-এর অ্যাডমিন রোল সরিয়ে নেবেন?');
            form.setAttribute('data-confirm-ok', 'হ্যাঁ, নিশ্চিত করুন');
            if (sel.value !== 'admin') form.setAttribute('data-confirm-danger', '');
            else form.removeAttribute('data-confirm-danger');
        } else {
            form.removeAttribute('data-confirm');
        }
    }
    sel.addEventListener('change', sync); sync();
})();
</script>
<?php admin_page_end(); ?>
