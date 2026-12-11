<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Users & Balance (unified user page).
 *
 * UI + actions follow the approved preview Space exactly: stat grid,
 * segment/search filter bar, the 2FA reset queue as its OWN card,
 * the subscription-payment and entrepreneur-application queues, a
 * 7-column user table (with the নিরাপত্তা (2FA · ডিভাইস) column),
 * a per-row action menu and ONE reusable modal shell whose forms
 * POST to the handlers below. Per-user deep editing lives in
 * admin/user-edit.php. Backend logic stays in src/ (subscription,
 * entrepreneur_account, totp, device_auth, bootstrap).
 *
 * Group 13 fresh redo, 2026-12-11: markup rebuilt on the shared
 * components (admin-table + card-rows, admin-filterbar, admin-empty,
 * field-row, admin-row-actions); all inline styles removed. Approved
 * layout/behaviour kept: stat grid, segments, 2FA queue card, 7-column
 * table, row action menu, one modal shell, POST → flash → redirect
 * (the modal/queue forms stay plain POST, not data-live — the shell
 * handler only binds form[data-live] and the modal must close on
 * submit, which a live submit would not do). Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user-admin.php';
require_once dirname(__DIR__) . '/src/entrepreneur_account.php';

$db    = repdoc_db();
$me    = current_user();
$selfId = (int) $me['id'];

// ── Handle actions (POST → flash → redirect, so a refresh never re-posts) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch — please try again.');
        redirect('users.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $userId = (int) ($_POST['user_id'] ?? 0);
    $returnQ      = (string) ($_POST['return_q'] ?? '');
    $returnStatus = (string) ($_POST['return_status'] ?? '');
    $returnRole   = (string) ($_POST['return_role'] ?? '');
    $returnSeg    = (string) ($_POST['return_seg'] ?? '');
    $returnPage   = (int) ($_POST['return_page'] ?? 0);
    $back   = 'users.php?' . http_build_query(array_filter([
        'q'      => $returnQ,
        'status' => $returnStatus,
        'role'   => $returnRole,
        'seg'    => $returnSeg,
        'page'   => $returnPage > 1 ? $returnPage : '',
    ], static fn($v) => $v !== ''));

    // ── Queue + settings actions (no user_id target) ──
    try {
        if ($action === 'totp_reset_decide') {
            // 2FA reset queue (src/totp.php): approve deletes the TOTP
            // enrollment (the user may re-enroll if they wish), reject just closes the
            // request, lock also closes the account. Documents are
            // deleted on any decision. There is deliberately NO direct
            // per-user 2FA reset here — this queue is the only route.
            $reqId = (int) ($_POST['request_id'] ?? 0);
            $decision = (string) ($_POST['decision'] ?? '');
            $res = repdoc_totp_reset_decide($reqId, $decision);
            flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
            redirect($back);
        }

        if ($action === 'create_user') {
            $name  = trim((string) ($_POST['fullname'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $target = (string) ($_POST['role_target'] ?? 'user');
            if (!in_array($target, ['user', 'entrepreneur', 'admin'], true)) $target = 'user';
            if ($name === '') {
                flash_set('error', 'ইউজারের নাম লিখুন।');
                redirect($back);
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash_set('error', 'সঠিক ইমেইল ঠিকানা দিন।');
                redirect($back);
            }
            $st = $db->prepare('SELECT id FROM users WHERE email = ?');
            $st->execute([$email]);
            if ($st->fetchColumn()) {
                flash_set('error', 'এই ইমেইল দিয়ে ইতিমধ্যে একটি অ্যাকাউন্ট আছে।');
                redirect($back);
            }
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            $tempPw = 'Rd';
            for ($i = 0; $i < 8; $i++) $tempPw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            $db->prepare("INSERT INTO users (fullname, email, phone, password, role, status, balance, created_at)
                          VALUES (?, ?, ?, ?, 'user', 'approved', 0, ?)")
               ->execute([$name, $email, $phone, password_hash($tempPw, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
            $newId = (int) $db->lastInsertId();
            if ($target !== 'user' && $newId > 0) {
                ua_apply_role($db, $newId, $target, $selfId);
            }
            flash_set('ok', 'নতুন ইউজার তৈরি হয়েছে। অস্থায়ী পাসওয়ার্ড: ' . $tempPw . ' — ইউজারকে এখনই জানিয়ে দিন; পরে এটি আর দেখা যাবে না।');
            redirect($back);
        }

        if ($action === 'sub_decide') {
            $reqId = (int) ($_POST['request_id'] ?? 0);
            $approve = (string) ($_POST['decision'] ?? '') === 'approve';
            $res = repdoc_subscription_request_decide($reqId, $approve, $selfId);
            flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
            redirect($back);
        }

        if ($action === 'sub_settings') {
            $plans = [];
            foreach (repdoc_subscription_default_plans() as $def) {
                $key = $def['key'];
                $label = trim((string) ($_POST['label_' . $key] ?? $def['label']));
                $months = max(1, (int) ($_POST['months_' . $key] ?? $def['months']));
                $price = max(0, (int) ($_POST['price_' . $key] ?? $def['price']));
                $plans[] = ['key' => $key, 'label' => $label !== '' ? $label : $def['label'], 'months' => $months, 'price' => $price];
            }
            $saved = repdoc_subscription_save_settings([
                'bkash_number'      => trim((string) ($_POST['bkash_number'] ?? '')),
                'subscription_only' => !empty($_POST['subscription_only']),
                'plans'             => $plans,
            ]);
            flash_set($saved ? 'ok' : 'error', $saved ? 'সাবস্ক্রিপশন সেটিংস সেভ হয়েছে।' : 'সেটিংস সেভ করা যায়নি — love/ ফোল্ডারের অনুমতি দেখুন।');
            redirect($back);
        }

        if ($action === 'sub_migrate') {
            $done = 0; $monthsTotal = 0; $creditTotal = 0;
            $rows = $db->query('SELECT id, balance FROM users WHERE balance >= 100')->fetchAll();
            foreach ($rows as $row) {
                $months = intdiv((int) $row['balance'], 100);
                if ($months <= 0) continue;
                $expires = repdoc_subscription_grant((int) $row['id'], $months, $months * 100, 'migration', 'balance-convert', $selfId);
                if ($expires === null) continue;
                $adj = adjust_balance((int) $row['id'], -$months * 100, 'subscription-migration', $selfId);
                if (!empty($adj['ok'])) { $done++; $monthsTotal += $months; $creditTotal += $months * 100; }
            }
            flash_set('ok', "মাইগ্রেশন শেষ: {$done} জন ব্যবহারকারীর মোট ৳{$creditTotal} ব্যালেন্স {$monthsTotal} মাসের সাবস্ক্রিপশনে রূপান্তরিত হয়েছে।");
            redirect($back);
        }

        if ($action === 'app_approve' || $action === 'app_reject') {
            $appId = (int) ($_POST['app_id'] ?? 0);
            if ($appId <= 0) {
                flash_set('error', 'আবেদন পাওয়া যায়নি।');
                redirect($back);
            }
            if ($action === 'app_reject') {
                $db->prepare("UPDATE entrepreneur_apps SET status = 'rejected' WHERE id = ?")->execute([$appId]);
                flash_set('ok', 'আবেদন বাতিল করা হয়েছে।');
                redirect($back);
            }
            // Same approval flow as entrepreneur.php: unverified email
            // gets a verification mail first; approval links the office
            // profile and sends the account-setup email.
            $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
            $st->execute([$appId]);
            $app = $st->fetch() ?: null;
            if (!$app) {
                flash_set('error', 'আবেদন পাওয়া যায়নি।');
                redirect($back);
            }
            $appEmail = trim((string) ($app['email'] ?? ''));
            if ($appEmail !== '' && empty($app['email_verified_at'])) {
                $verifyToken = repdoc_ent_issue_token($appId, 'verify', 172800);
                $verifySent = $verifyToken !== '' && repdoc_ent_send_verification($app, $verifyToken);
                flash_set($verifySent ? 'ok' : 'error', $verifySent
                    ? 'যাচাইকরণ ইমেইল পাঠানো হয়েছে। আবেদনকারী ইমেইল যাচাই করার পর আবার অনুমোদন করুন।'
                    : 'আবেদনকারী এখনো ইমেইল যাচাই করেননি।');
                redirect($back);
            }
            $db->prepare("UPDATE entrepreneur_apps SET status = 'approved' WHERE id = ?")->execute([$appId]);
            if (!empty($app['email'])) {
                $st = $db->prepare('SELECT id FROM users WHERE email = ?');
                $st->execute([$app['email']]);
                $auid = (int) ($st->fetchColumn() ?: 0);
                if ($auid > 0) {
                    $existing = office_profile($auid);
                    save_office_profile($auid, array_merge($existing, [
                        'office_type'      => 'union',
                        'office_name'      => (string) ($app['union_parishad'] ?? ''),
                        'chairman_name'    => (string) (($app['chairman_name_bn'] ?? '') !== '' ? $app['chairman_name_bn'] : ($app['chairman_name_en'] ?? '')),
                        'chairman_name_en' => (string) ($app['chairman_name_en'] ?? ''),
                        'upazila'          => (string) ($app['upazila'] ?? ''),
                        'district'         => (string) ($app['district'] ?? ''),
                    ]));
                }
            }
            $setupSent = false;
            if ($appEmail !== '') {
                $setupToken = repdoc_ent_issue_token($appId, 'setup', 604800);
                $setupSent = $setupToken !== '' && repdoc_ent_send_setup($app, $setupToken);
            }
            flash_set('ok', 'আবেদন অনুমোদন করা হয়েছে।' . ($appEmail === '' ? '' : ($setupSent ? ' Setup email sent.' : ' Setup email could not be sent.')));
            redirect($back);
        }
    } catch (Throwable $e) {
        flash_set('error', 'Operation failed — please try again.');
        redirect($back);
    }

    if ($userId <= 0) {
        flash_set('error', 'ইউজার পাওয়া যায়নি।');
        redirect($back);
    }

    try {
        switch ($action) {
            case 'approve':
                $db->prepare("UPDATE users SET status = 'approved' WHERE id = ?")->execute([$userId]);
                flash_set('ok', 'ইউজার অনুমোদন করা হয়েছে।');
                break;

            case 'reject':
                if ($userId === $selfId) {
                    flash_set('error', 'নিজের অ্যাকাউন্ট বন্ধ করা যাবে না।');
                    break;
                }
                $db->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$userId]);
                flash_set('ok', 'অ্যাকাউন্ট বন্ধ করা হয়েছে।');
                break;

            case 'delete':
                if ($userId === $selfId) {
                    flash_set('error', 'নিজের অ্যাকাউন্ট মুছা যাবে না।');
                    break;
                }
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
                flash_set('ok', 'ইউজার মুছে ফেলা হয়েছে। (লেনদেনের রেকর্ড থেকে যাবে।)');
                break;

            case 'role':
                $target = (string) ($_POST['role_target'] ?? '');
                if ($target === '') {
                    // Legacy two-way posts: role=admin|user.
                    $target = ((string) ($_POST['role'] ?? 'user')) === 'admin' ? 'admin' : 'user';
                }
                $res = ua_apply_role($db, $userId, $target, $selfId);
                flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
                break;

            case 'password':
                $new = (string) ($_POST['new_password'] ?? '');
                if (strlen($new) < 8) {
                    flash_set('error', 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।');
                    break;
                }
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                   ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
                repdoc_device_unbind($userId);
                flash_set('ok', 'পাসওয়ার্ড সেট করা হয়েছে। ইউজারের সব সেশন শেষ হয়ে গেছে।');
                break;

            case 'device_reset':
                // The only recovery from a lost device: drop the binding
                // so the next successful login binds a fresh device.
                // No audit log — the owner is the only admin (2026-12-10).
                repdoc_device_unbind($userId);
                flash_set('ok', 'ডিভাইস রিসেট হয়েছে — পরের লগইনে নতুন ডিভাইস বাঁধা হবে।');
                break;

            case 'grant_sub':
                $months = max(1, min(120, (int) ($_POST['months'] ?? 0)));
                $expires = repdoc_subscription_grant($userId, $months, 0, 'manual', '', $selfId);
                flash_set($expires ? 'ok' : 'error', $expires
                    ? $months . ' মাসের সাবস্ক্রিপশন দেওয়া হয়েছে। মেয়াদ শেষ: ' . $expires
                    : 'গ্রান্ট করা যায়নি।');
                break;

            case 'balance':
                $amount = (int) ($_POST['amount'] ?? 0);
                $note   = trim((string) ($_POST['note'] ?? ''));
                if ($amount === 0) {
                    flash_set('error', 'সঠিক পরিমাণ লিখুন (যেমন 500 বা -200)।');
                    break;
                }
                $result = adjust_balance($userId, $amount, $note !== '' ? $note : 'admin-adjust', $selfId);
                flash_set($result['ok'] ? 'ok' : 'error', $result['ok']
                    ? 'ব্যালেন্স আপডেট হয়েছে। নতুন ব্যালেন্স: ' . ua_bn_money((int) ($result['balance'] ?? 0))
                    : $result['message']);
                break;

            default:
                flash_set('error', 'অজানা অ্যাকশন।');
        }
    } catch (Throwable $e) {
        flash_set('error', 'Operation failed — please try again.');
    }

    if (admin_live_request()) {
        admin_live_json(admin_users_live_payload($db, $action, $userId, $selfId, $returnQ, $returnStatus, $returnRole));
    }

    redirect($back);
}

/** Approved entrepreneur profiles by lowercase email (UDC badge + union). */
function admin_ent_map(?PDO $db): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = [];
    if ($db instanceof PDO) {
        try {
            foreach ($db->query("SELECT email, union_parishad FROM entrepreneur_apps WHERE status = 'approved'") as $r) {
                $em = strtolower(trim((string) ($r['email'] ?? '')));
                if ($em !== '') $map[$em] = (string) ($r['union_parishad'] ?? '');
            }
        } catch (Throwable $e) {
            $map = [];
        }
    }
    return $map;
}

/** Active subscription expiry per user id. */
function admin_sub_map(?PDO $db): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = [];
    foreach (repdoc_active_subscribers(1000) as $s) {
        $map[(int) ($s['id'] ?? 0)] = (string) ($s['until'] ?? '');
    }
    return $map;
}

/** Fresh row for one user, or null. */
function admin_user_find(?PDO $db, int $userId): ?array
{
    if (!$db instanceof PDO || $userId <= 0) return null;
    try {
        $st = $db->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$userId]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/** user_id => enrolled_at for accounts with a 2FA enrollment (src/totp.php). */
function admin_totp_map(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = [];
    $db = $GLOBALS['db'] ?? null;
    if ($db) {
        try {
            foreach ($db->query('SELECT user_id, enrolled_at FROM user_totp')->fetchAll() as $r) {
                $map[(int) $r['user_id']] = (string) ($r['enrolled_at'] ?? '');
            }
        } catch (Throwable $e) { $map = []; }
    }
    return $map;
}

/** Subscription chip HTML for one user (preview wording). */
function admin_sub_chip(?PDO $db, int $uid): string
{
    $info = ua_sub_info($db, $uid);
    if ($info['until'] === '') {
        return '<span class="adm-chip adm-chip-sub-off">নেই (ফ্রি)</span>';
    }
    if ($info['active']) {
        $days = (int) ($info['days_left'] ?? 0);
        if ($days <= 30) {
            $txt = $days <= 0 ? 'আজ শেষ হচ্ছে' : 'শেষ হতে ' . ua_bn_num($days) . ' দিন বাকি';
            return '<span class="adm-chip adm-chip-sub-exp">' . $txt . '</span>';
        }
        return '<span class="adm-chip adm-chip-sub-on">সক্রিয় · ' . e($info['plan_label']) . '</span>';
    }
    $ago = (int) floor((time() - (strtotime($info['until']) ?: time())) / 86400);
    return '<span class="adm-chip adm-chip-sub-exp">মেয়াদ শেষ · ' . ua_bn_num(max(0, $ago)) . ' দিন আগে</span>';
}

/** Plain-text subscription summary for the details modal. */
function admin_sub_text(?PDO $db, int $uid): string
{
    $info = ua_sub_info($db, $uid);
    if ($info['until'] === '') return 'নেই (ফ্রি)';
    if ($info['active']) {
        return 'সক্রিয় · ' . $info['plan_label'] . ' · মেয়াদ ' . ua_bn_date($info['until']) . ' পর্যন্ত';
    }
    return 'মেয়াদ শেষ (' . ua_bn_date($info['until']) . ')';
}

/** One table row — used by the initial render and by live action replies. */
function admin_user_row(array $u, int $selfId, string $q, string $status, string $role): string
{
    $db = $GLOBALS['db'] ?? null;
    $uid = (int) $u['id'];
    $entMap = admin_ent_map($db);
    $entUnion = $entMap[strtolower(trim((string) ($u['email'] ?? '')))] ?? null;
    $roleKey = (string) ($u['role'] ?? '') === 'admin' ? 'admin' : ($entUnion !== null ? 'entrepreneur' : 'user');
    $totpOn = isset(admin_totp_map()[$uid]);
    $devRow = ua_device_map($db)[$uid] ?? null;
    $devLabel = $devRow ? trim((string) ($devRow['label'] ?? '')) : '';
    $statusChip = match ((string) ($u['status'] ?? '')) {
        'approved' => '<span class="adm-chip adm-chip-ok">সক্রিয়</span>',
        'pending'  => '<span class="adm-chip adm-chip-amber">পেন্ডিং</span>',
        default    => '<span class="adm-chip adm-chip-bad">বন্ধ</span>',
    };
    $roleChip = match ($roleKey) {
        'admin'       => '<span class="adm-chip adm-chip-role-admin">অ্যাডমিন</span>',
        'entrepreneur'=> '<span class="adm-chip adm-chip-role-ent">উদ্যোক্তা</span>',
        default       => '<span class="adm-chip adm-chip-role-user">সাধারণ ইউজার</span>',
    };
    ob_start();
    ?>
    <tr id="user-row-<?= $uid ?>">
        <td class="admin-cell-title wrap">
            <span class="user-cell">
                <span class="admin-avatar" aria-hidden="true"><?= e(ua_initials((string) ($u['fullname'] ?? ''), (string) ($u['email'] ?? ''))) ?></span>
                <span class="user-cell-text">
                    <span class="cell-name"><?= e($u['fullname'] ?: '—') ?></span>
                    <span class="cell-sub"><?= e($u['email']) ?></span>
                    <span class="ub-status-under"><?= $statusChip ?></span>
                </span>
            </span>
        </td>
        <td data-label="রোল"><?= $roleChip ?></td>
        <td data-label="ব্যালেন্স"><span class="balance <?= ((int) $u['balance']) === 0 ? 'balance-zero' : '' ?>"><?= ua_bn_money((int) $u['balance']) ?></span></td>
        <td data-label="সাবস্ক্রিপশন"><?= admin_sub_chip($db, $uid) ?></td>
        <td data-label="নিরাপত্তা (2FA · ডিভাইস)">
            <span class="ub-sec-cell">
                <?php if ($totpOn): ?>
                    <span class="adm-chip adm-chip-info">2FA: চালু আছে</span>
                <?php else: ?>
                    <span class="adm-chip adm-chip-sub-off">2FA: সেটআপ হয়নি</span>
                <?php endif; ?>
                <span class="ub-dev-line"><span class="material-icons" aria-hidden="true">devices</span>ডিভাইস: <b><?= $devLabel !== '' ? e($devLabel) : 'বাঁধা নেই' ?></b></span>
            </span>
        </td>
        <td data-label="যোগদান"><?= ua_bn_date((string) ($u['created_at'] ?? '')) ?></td>
        <td class="admin-actions">
            <div class="ub-row-actions">
                <button type="button" class="ub-icon-btn" data-ub-act="details" data-uid="<?= $uid ?>" aria-label="বিবরণ">
                    <span class="material-icons" aria-hidden="true">visibility</span>
                </button>
                <a class="ub-icon-btn" href="user-edit.php?id=<?= $uid ?>" aria-label="সম্পাদনা">
                    <span class="material-icons" aria-hidden="true">edit</span>
                </a>
                <span class="ub-menu-wrap">
                    <button type="button" class="ub-icon-btn" data-ub-menu="<?= $uid ?>" aria-expanded="false" aria-label="আরও অ্যাকশন">
                        <span class="material-icons" aria-hidden="true">more_vert</span>
                    </button>
                    <span class="ub-menu" id="ub-menu-<?= $uid ?>" hidden>
                        <button type="button" class="ub-menu-item" data-ub-act="edit" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">edit</span>সম্পাদনা</button>
                        <button type="button" class="ub-menu-item" data-ub-act="approve" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">check_circle</span>অনুমোদন</button>
                        <button type="button" class="ub-menu-item" data-ub-act="balance" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">account_balance_wallet</span>ব্যালেন্স</button>
                        <button type="button" class="ub-menu-item" data-ub-act="password" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">lock_reset</span>পাসওয়ার্ড</button>
                        <span class="ub-menu-sep" aria-hidden="true"></span>
                        <p class="ub-menu-label">নিরাপত্তা</p>
                        <button type="button" class="ub-menu-item" data-ub-act="security" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">verified_user</span>2FA ও ডিভাইস</button>
                        <button type="button" class="ub-menu-item" data-ub-act="device_reset" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">phonelink_erase</span>ডিভাইস রিসেট</button>
                        <button type="button" class="ub-menu-item" data-ub-act="role" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">admin_panel_settings</span>রোল বদল</button>
                        <button type="button" class="ub-menu-item is-danger" data-ub-act="close" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">block</span>বন্ধ করুন</button>
                        <button type="button" class="ub-menu-item is-danger" data-ub-act="delete" data-uid="<?= $uid ?>"><span class="material-icons" aria-hidden="true">delete</span>মুছুন</button>
                    </span>
                </span>
            </div>
        </td>
    </tr>
    <?php
    return (string) ob_get_clean();
}

/** Reply for a live action: message + what to redraw. */
function admin_users_live_payload(?PDO $db, string $action, int $userId, int $selfId, string $q, string $status, string $role): array
{
    $flash = flash_get();
    $ok = ($flash['type'] ?? 'ok') !== 'error';
    $payload = ['ok' => $ok, 'message' => (string) ($flash['message'] ?? ($ok ? 'Saved.' : 'অ্যাকশনটি সম্পন্ন করা যায়নি।'))];

    if ($ok && $userId > 0) {
        if ($action === 'delete') {
            $payload['remove'] = '#user-row-' . $userId;
        } else {
            $fresh = admin_user_find($db, $userId);
            if ($fresh) {
                $payload['replace'] = ['selector' => '#user-row-' . $userId, 'html' => admin_user_row($fresh, $selfId, $q, $status, $role)];
            }
        }
    }

    return $payload + admin_live_counters($db);
}

// ── Filters: segment (all|udc|sub) + search + pagination ──
$q      = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$role   = trim((string) ($_GET['role'] ?? ''));
$seg    = trim((string) ($_GET['seg'] ?? ''));
if (!in_array($seg, ['all', 'udc', 'sub'], true)) {
    $seg = $role === 'entrepreneur' ? 'udc' : 'all';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$users = [];
$totalFiltered = 0;
$totalUsers = 0;
$sumBalance = 0;

if ($db) {
    $where  = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(fullname LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if ($seg === 'udc') {
        $where[] = "email IN (SELECT email FROM entrepreneur_apps WHERE status = 'approved')";
    }
    if ($seg === 'sub') {
        $where[] = 'id IN (SELECT user_id FROM subscription_grants WHERE expires_at > ?)';
        $params[] = date('Y-m-d H:i:s');
    }
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if (in_array($role, ['user', 'admin'], true)) {
        $where[] = 'role = ?';
        $params[] = $role;
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    try {
        $st = $db->prepare('SELECT COUNT(*) FROM users' . $whereSql);
        $st->execute($params);
        $totalFiltered = (int) $st->fetchColumn();

        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $st = $db->prepare('SELECT * FROM users' . $whereSql . " ORDER BY (status = 'pending') DESC, id DESC LIMIT $perPage OFFSET $offset");
        $st->execute($params);
        $users = $st->fetchAll();

        $totalUsers = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $sumBalance = (int) $db->query('SELECT COALESCE(SUM(balance), 0) FROM users')->fetchColumn();
    } catch (Throwable $e) {
        $db = null;
    }
}
$totalPages = max(1, (int) ceil($totalFiltered / $perPage));

$live = admin_live_counters($db);

$topBalances = [];
if ($db) {
    try {
        $topBalances = $db->query('SELECT id, fullname, email, balance FROM users ORDER BY balance DESC, id ASC LIMIT 5')->fetchAll();
    } catch (Throwable $e) {
        $topBalances = [];
    }
}

// ── Unified-page extras: queues + subscription settings ──
$pendingSubReqs = $db ? repdoc_subscription_requests('pending') : [];
$pendingApps = [];
if ($db) {
    try {
        $pendingApps = $db->query("SELECT * FROM entrepreneur_apps WHERE status = 'pending' ORDER BY id DESC LIMIT 50")->fetchAll();
    } catch (Throwable $e) {
        $pendingApps = [];
    }
}
$pendingTotpReqs = $db ? repdoc_totp_reset_pending_all() : [];
$entCount = count(admin_ent_map($db));
$subCount = 0;
if ($db) {
    try {
        // Count only users that still exist AND whose latest grant is
        // unexpired — the same definition repdoc_active_subscribers()
        // uses. Counting grant rows directly also picks up grants left
        // behind by deleted users (user rows are deleted, grants are
        // kept), which inflated this number (8 shown vs 5 real).
        $st = $db->prepare('SELECT COUNT(*) FROM users u WHERE EXISTS (
            SELECT 1 FROM subscription_grants g
            WHERE g.user_id = u.id AND g.expires_at > ?
        )');
        $st->execute([date('Y-m-d H:i:s')]);
        $subCount = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $subCount = count(admin_sub_map($db));
    }
}
$subSettings = repdoc_subscription_settings();
$subPlanRows = [];
foreach (repdoc_subscription_default_plans() as $def) {
    $subPlanRows[] = repdoc_subscription_plan($def['key']) ?? $def;
}
$migratable = 0; $migratableCredit = 0;
if ($db) {
    try {
        $mrow = $db->query('SELECT COUNT(*) AS c, COALESCE(SUM(balance),0) AS s FROM users WHERE balance >= 100')->fetch();
        if ($mrow) { $migratable = (int) $mrow['c']; $migratableCredit = (int) $mrow['s']; }
    } catch (Throwable $e) {
    }
}

// ── Data for the modal shell JS (per-user + per-request summaries) ──
$ubUsersJs = [];
foreach ($users as $u) {
    $uid = (int) $u['id'];
    $devRow = ua_device_map($db)[$uid] ?? null;
    $ubUsersJs[$uid] = [
        'name'       => (string) ($u['fullname'] ?: $u['email']),
        'email'      => (string) $u['email'],
        'roleKey'    => ua_role_key($db, $u),
        'status'     => (string) $u['status'],
        'balance'    => (int) $u['balance'],
        'balanceTxt' => ua_bn_money((int) $u['balance']),
        'subTxt'     => admin_sub_text($db, $uid),
        'totp'       => isset(admin_totp_map()[$uid]),
        'totpTxt'    => isset(admin_totp_map()[$uid]) ? 'চালু আছে' : 'সেটআপ হয়নি',
        'device'     => $devRow ? trim((string) ($devRow['label'] ?? '')) : '',
        'joined'     => ua_bn_date((string) ($u['created_at'] ?? '')),
        'editUrl'    => 'user-edit.php?id=' . $uid,
    ];
}
$ubTfaJs = [];
foreach ($pendingTotpReqs as $r) {
    $rid = (int) $r['id'];
    $ubTfaJs[$rid] = [
        'name'    => (string) ($r['fullname'] ?? ''),
        'email'   => (string) ($r['email'] ?? ''),
        'time'    => ua_bn_date((string) ($r['created_at'] ?? ''), true),
        'reason'  => (string) ($r['reason'] ?? ''),
        'nidUrl'  => '2fa-doc.php?request_id=' . $rid . '&kind=nid',
        'selfUrl' => '2fa-doc.php?request_id=' . $rid . '&kind=selfie',
    ];
}
$ubReturn = [
    'q' => $q, 'status' => $status, 'role' => $role,
    'seg' => $seg, 'page' => $page,
];

admin_page_start('ইউজার ও ব্যালেন্স', 'users.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-title">ইউজার ও ব্যালেন্স</h1>
        <p class="admin-sub">এক পেজেই ইউজার, উদ্যোক্তা, ব্যালেন্স ও সাবস্ক্রিপশন — সঙ্গে প্রতিটি ইউজারের 2FA অবস্থা, বাঁধা ডিভাইস ও ডিভাইস রিসেট।</p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেসে সংযোগ করা যায়নি।</div>
<?php else: ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">group</span></span>
        <span class="stat-text">
            <span class="k">মোট ইউজার</span>
            <span class="v"><?= ua_bn_num(number_format($totalUsers)) ?></span>
            <span class="s">নিবন্ধিত অ্যাকাউন্ট</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">storefront</span></span>
        <span class="stat-text">
            <span class="k">উদ্যোক্তা (UDC)</span>
            <span class="v"><?= ua_bn_num(number_format($entCount)) ?></span>
            <span class="s">সক্রিয় উদ্যোক্তা প্যানেল</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">workspace_premium</span></span>
        <span class="stat-text">
            <span class="k">সাবস্ক্রাইবার</span>
            <span class="v"><?= ua_bn_num(number_format($subCount)) ?></span>
            <span class="s">মেয়াদ চলমান</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">account_balance_wallet</span></span>
        <span class="stat-text">
            <span class="k">মোট ব্যালেন্স (ইউজারদের)</span>
            <span class="v"><?= ua_bn_money($sumBalance) ?></span>
            <span class="s"><?= ua_bn_num(count($pendingSubReqs)) ?>টি টপ-আপ অনুরোধ পেন্ডিং</span>
        </span>
    </div>
</div>

<?php
$segUrl = static function (string $s) use ($q, $status): string {
    $params = array_filter([
        'q' => $q,
        'seg' => $s === 'all' ? '' : $s,
        'status' => $status,
    ], static fn($v) => $v !== '');
    return 'users.php' . ($params ? '?' . http_build_query($params) : '');
};
?>
<div class="admin-filterbar">
    <div class="adm-segments" role="navigation" aria-label="ইউজার ফিল্টার">
        <a class="adm-seg<?= $seg === 'all' ? ' is-active' : '' ?>" href="<?= e($segUrl('all')) ?>">সব ইউজার <?= ua_bn_num(number_format($totalUsers)) ?></a>
        <a class="adm-seg<?= $seg === 'udc' ? ' is-active' : '' ?>" href="<?= e($segUrl('udc')) ?>">উদ্যোক্তা <?= ua_bn_num(number_format($entCount)) ?></a>
        <a class="adm-seg<?= $seg === 'sub' ? ' is-active' : '' ?>" href="<?= e($segUrl('sub')) ?>">সাবস্ক্রাইবার <?= ua_bn_num(number_format($subCount)) ?></a>
    </div>
    <form class="admin-search" method="get" action="users.php" role="search">
        <?php if ($seg !== 'all'): ?><input type="hidden" name="seg" value="<?= e($seg) ?>"><?php endif; ?>
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <span class="material-icons" aria-hidden="true">search</span>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="নাম, ইমেইল বা মোবাইল দিয়ে খুঁজুন…" aria-label="ইউজার খুঁজুন">
        <button type="submit" class="btn btn-secondary btn-sm">খুঁজুন</button>
    </form>
    <span class="spacer"></span>
    <button type="button" class="btn btn-primary" data-ub-create>
        <span class="material-icons" aria-hidden="true">person_add</span> নতুন ইউজার
    </button>
</div>

<?php if ($pendingTotpReqs): ?>
<div class="panel" id="tfa-queue">
    <div class="panel-head">
        <span class="material-icons" aria-hidden="true">verified_user</span>2FA রিসেট আবেদন
        <span class="ub-count-amber"><?= ua_bn_num(count($pendingTotpReqs)) ?>টি পেন্ডিং</span>
    </div>
    <div class="panel-body">
        <?php foreach ($pendingTotpReqs as $r): ?>
            <?php $rid = (int) $r['id']; $rName = (string) ($r['fullname'] ?? ''); ?>
            <div class="ub-queue-item">
                <span class="admin-avatar" aria-hidden="true"><?= e(ua_initials($rName, (string) ($r['email'] ?? ''))) ?></span>
                <div class="ub-qi-main">
                    <div class="ub-qi-name"><?= e($rName !== '' ? $rName : '—') ?> <span class="adm-chip adm-chip-amber">পেন্ডিং</span></div>
                    <div class="ub-qi-meta">
                        <span><span class="material-icons" aria-hidden="true">mail</span><?= e((string) ($r['email'] ?? '')) ?></span>
                        <span><span class="material-icons" aria-hidden="true">schedule</span><?= ua_bn_date((string) ($r['created_at'] ?? ''), true) ?></span>
                        <?php if (!empty($r['reason'])): ?>
                            <span><span class="material-icons" aria-hidden="true">smartphone</span>কারণ: <?= e((string) $r['reason']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="ub-qi-chips">
                        <span class="ub-vchip<?= !empty($r['nid_path']) ? '' : ' is-off' ?>"><span class="material-icons" aria-hidden="true">badge</span>NID সংযুক্ত</span>
                        <span class="ub-vchip<?= !empty($r['selfie_path']) ? '' : ' is-off' ?>"><span class="material-icons" aria-hidden="true">photo_camera</span>সেলফি সংযুক্ত</span>
                        <span class="ub-vchip"><span class="material-icons" aria-hidden="true">mark_email_read</span>ইমেইল কোড মিলেছে</span>
                    </div>
                    <div class="ub-qi-actions">
                        <button type="button" class="btn btn-secondary btn-sm" data-tfa="detail" data-rid="<?= $rid ?>"><span class="material-icons" aria-hidden="true">visibility</span> বিস্তারিত যাচাই</button>
                        <button type="button" class="btn btn-primary btn-sm" data-tfa="approve" data-rid="<?= $rid ?>"><span class="material-icons" aria-hidden="true">check</span> অনুমোদন — 2FA রিসেট</button>
                        <button type="button" class="btn ub-btn-danger-o btn-sm" data-tfa="reject" data-rid="<?= $rid ?>">বাতিল</button>
                        <button type="button" class="btn ub-btn-danger-o btn-sm" data-tfa="lock" data-rid="<?= $rid ?>"><span class="material-icons" aria-hidden="true">lock</span> অ্যাকাউন্ট লক</button>
                    </div>
                </div>
                <div class="ub-qi-thumbs">
                    <a class="ub-thumb" href="2fa-doc.php?request_id=<?= $rid ?>&kind=nid" target="_blank" rel="noopener">
                        <img src="2fa-doc.php?request_id=<?= $rid ?>&kind=nid" alt="NID কার্ড" loading="lazy">NID কার্ড
                    </a>
                    <a class="ub-thumb" href="2fa-doc.php?request_id=<?= $rid ?>&kind=selfie" target="_blank" rel="noopener">
                        <img src="2fa-doc.php?request_id=<?= $rid ?>&kind=selfie" alt="সেলফি" loading="lazy">সেলফি
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="panel-body">
        <p class="admin-sub">নিয়ম: প্যানেল থেকে সরাসরি 2FA রিসেট হয় না — ইউজারের NID + সেলফি + ইমেইল কোডের আবেদন যাচাই করেই সিদ্ধান্ত হয়। অনুমোদন করলে পুরনো 2FA মুছে যাবে; ইউজার চাইলে পরে আবার চালু করতে পারবেন। সিদ্ধান্তের পর জমা দেওয়া NID ও সেলফি মুছে ফেলা হয়।</p>
    </div>
</div>
<?php endif; ?>

<?php if ($pendingSubReqs): ?>
<div class="panel">
    <div class="panel-head">সাবস্ক্রিপশন পেমেন্ট অনুরোধ — যাচাইয়ের অপেক্ষায় <span class="count"><?= count($pendingSubReqs) ?></span></div>
    <div class="table-wrap">
        <table class="admin-table admin-table--cards">
            <thead><tr><th>ব্যবহারকারী</th><th>প্ল্যান</th><th>ট্রান্সাকশন আইডি</th><th>প্রেরকের নম্বর</th><th>তারিখ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pendingSubReqs as $r): ?>
                <tr>
                    <td class="admin-cell-title wrap"><span class="cell-name"><?= e((string) ($r['fullname'] ?? '')) ?></span><span class="cell-sub"><?= e((string) ($r['email'] ?? '')) ?></span></td>
                    <td data-label="প্ল্যান"><?= e((string) $r['plan_key']) ?> — ৳<?= (int) $r['price'] ?> (<?= (int) $r['months'] ?> মাস)</td>
                    <td data-label="ট্রান্সাকশন আইডি"><code><?= e((string) $r['trx_id']) ?></code></td>
                    <td data-label="প্রেরকের নম্বর"><?= e((string) $r['sender_phone']) ?></td>
                    <td data-label="তারিখ"><?= e((string) $r['created_at']) ?></td>
                    <td class="admin-actions">
                        <form method="post" action="users.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="sub_decide">
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <span class="admin-row-actions">
                                <button type="submit" name="decision" value="approve" class="btn btn-primary btn-sm">অনুমোদন</button>
                                <button type="submit" name="decision" value="reject" class="btn btn-secondary btn-sm">বাতিল</button>
                            </span>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body"><p class="admin-sub">অনুমোদনের আগে বিকাশে ট্রান্সাকশন আইডি মিলিয়ে নিন। অনুমোদন হলেই মেয়াদ যোগ হয়ে যাবে।</p></div>
</div>
<?php endif; ?>

<?php if ($pendingApps): ?>
<div class="panel">
    <div class="panel-head">উদ্যোক্তা আবেদন — পর্যালোচনার অপেক্ষায় <span class="count"><?= count($pendingApps) ?></span>
        <a class="panel-link" href="entrepreneur.php?status=pending">সব আবেদন</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table admin-table--cards">
            <thead><tr><th>আবেদনকারী</th><th>ইউনিয়ন পরিষদ</th><th>উপজেলা / জেলা</th><th>তারিখ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pendingApps as $a): ?>
                <tr>
                    <td class="admin-cell-title wrap">
                        <span class="cell-name"><?= e((string) ($a['fullname'] ?? '')) ?></span>
                        <span class="cell-sub"><?= e((string) ($a['email'] ?? '')) ?></span>
                        <span class="cell-sub"><?= e((string) ($a['mobile'] ?? '')) ?></span>
                    </td>
                    <td data-label="ইউনিয়ন পরিষদ"><?= e((string) ($a['union_parishad'] ?? '')) ?></td>
                    <td data-label="উপজেলা / জেলা"><?= e((string) ($a['upazila'] ?? '')) ?> / <?= e((string) ($a['district'] ?? '')) ?></td>
                    <td data-label="তারিখ"><?= e((string) ($a['created_at'] ?? '')) ?></td>
                    <td class="admin-actions">
                        <span class="admin-row-actions">
                            <form method="post" action="users.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="app_approve">
                                <input type="hidden" name="app_id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm">অনুমোদন</button>
                            </form>
                            <form method="post" action="users.php" onsubmit="return confirm('আবেদনটি বাতিল করবেন?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="app_reject">
                                <input type="hidden" name="app_id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">বাতিল</button>
                            </form>
                            <a class="btn btn-secondary btn-sm" href="entrepreneur.php?status=pending">বিস্তারিত</a>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body"><p class="admin-sub">ইমেইল যাচাই না হলে অনুমোদনে প্রথমে যাচাইকরণ ইমেইল যাবে; যাচাই হলে আবার অনুমোদন চাপলেই অ্যাকাউন্ট সক্রিয় হবে। আইডি ডকুমেন্ট দেখতে "বিস্তারিত" ব্যবহার করুন।</p></div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">ইউজার তালিকা <span class="count">মোট <?= ua_bn_num(number_format($totalFiltered)) ?> জন</span></div>

    <?php if (!$users): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">group</span></div>
            <div class="ae-title">কোনো ইউজার মেলেনি</div>
            <div class="ae-text">এই ফিল্টারে কোনো ইউজার নেই — ফিল্টার বদলে আবার দেখুন, অথবা নতুন ইউজার তৈরি করুন।</div>
            <button type="button" class="btn btn-primary btn-sm" data-ub-create>নতুন ইউজার</button>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead>
                    <tr>
                        <th>ইউজার</th>
                        <th>রোল</th>
                        <th>ব্যালেন্স</th>
                        <th>সাবস্ক্রিপশন</th>
                        <th>নিরাপত্তা (2FA · ডিভাইস)</th>
                        <th>যোগদান</th>
                        <th class="num">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u) echo admin_user_row($u, $selfId, $q, $status, $role); ?>
                </tbody>
            </table>
        </div>
        <?php
        $pageUrl = static function (int $p) use ($q, $seg, $status, $role): string {
            $params = array_filter([
                'q' => $q,
                'seg' => $seg === 'all' ? '' : $seg,
                'status' => $status,
                'role' => $role,
                'page' => $p > 1 ? $p : '',
            ], static fn($v) => $v !== '');
            return 'users.php' . ($params ? '?' . http_build_query($params) : '');
        };
        $winStart = max(1, min($page - 2, $totalPages - 4));
        $winEnd = min($totalPages, $winStart + 4);
        ?>
        <div class="panel-body ub-pager">
            <span class="admin-sub">মোট <?= ua_bn_num(number_format($totalFiltered)) ?> জন · এই পেজে <?= ua_bn_num(count($users)) ?>টি সারি দেখানো হচ্ছে</span>
            <span class="ub-pager-pages">
                <a class="ub-page-btn<?= $page <= 1 ? ' is-disabled' : '' ?>" href="<?= e($pageUrl($page - 1)) ?>">আগের</a>
                <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
                    <a class="ub-page-btn<?= $p === $page ? ' is-active' : '' ?>" href="<?= e($pageUrl($p)) ?>"><?= ua_bn_num($p) ?></a>
                <?php endfor; ?>
                <a class="ub-page-btn<?= $page >= $totalPages ? ' is-disabled' : '' ?>" href="<?= e($pageUrl($page + 1)) ?>">পরের</a>
            </span>
        </div>
    <?php endif; ?>
</div>

<div class="ub-side-panels">
    <div class="panel">
        <div class="panel-head">মনোযোগ দরকার</div>
        <div class="panel-body attention-list">
            <?php if ($live['badges']['users'] > 0): ?>
                <a class="attention-row" href="users.php?status=pending">
                    <span class="attention-n" data-live-stat="users_pending"><?= $live['stats']['users_pending'] ?></span>
                    <span class="attention-t">ইউজার অনুমোদনের অপেক্ষায়</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($live['badges']['entrepreneur'] > 0): ?>
                <a class="attention-row" href="entrepreneur.php?status=pending">
                    <span class="attention-n" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
                    <span class="attention-t">উদ্যোক্তা আবেদন রিভিউয়ের অপেক্ষায়</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($pendingTotpReqs): ?>
                <a class="attention-row" href="users.php#tfa-queue">
                    <span class="attention-n"><?= count($pendingTotpReqs) ?></span>
                    <span class="attention-t">2FA রিসেট আবেদন যাচাইয়ের অপেক্ষায়</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($live['pending'] === 0 && !$pendingTotpReqs): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
                    <div class="ae-title">সব ঠিক আছে</div>
                    <div class="ae-text">রিভিউয়ের কিছু নেই।</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">সর্বোচ্চ ব্যালেন্স <span class="count">সেরা ৫</span>
            <a class="panel-link" href="transactions.php">লেজার</a>
        </div>
        <?php if ($topBalances): ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead><tr><th>ইউজার</th><th>ক্রেডিট</th></tr></thead>
                    <tbody>
                        <?php foreach ($topBalances as $row): ?>
                            <tr>
                                <td class="admin-cell-title wrap">
                                    <span class="cell-name"><?= e($row['fullname'] ?: '—') ?></span>
                                    <span class="cell-sub"><?= e((string) $row['email']) ?></span>
                                </td>
                                <td data-label="ক্রেডিট"><span class="balance <?= ((int) $row['balance']) === 0 ? 'balance-zero' : '' ?>"><?= (int) $row['balance'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">account_balance_wallet</span></div>
                <div class="ae-title">এখনো কোনো ইউজার নেই</div>
                <div class="ae-text">নতুন ইউজার তৈরি হলে এখানে সর্বোচ্চ ব্যালেন্স দেখা যাবে।</div>
                <button type="button" class="btn btn-primary btn-sm" data-ub-create>নতুন ইউজার</button>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-head">কুইক লিংক</div>
        <div class="panel-body adm-row-links">
            <a class="adm-row-link" href="entrepreneur.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-id"/></svg>উদ্যোক্তা আবেদন</a>
            <a class="adm-row-link" href="transactions.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-wallet"/></svg>লেনদেন</a>
            <a class="adm-row-link" href="documents.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>ডকুমেন্ট লগ</a>
            <a class="adm-row-link" href="tool-manager.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-tag"/></svg>টুল ম্যানেজার</a>
        </div>
    </div>
</div>

<form class="panel" method="post" action="users.php">
    <div class="panel-head">সাবস্ক্রিপশন — প্ল্যান ও পেমেন্ট সেটিংস</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sub_settings">
        <div class="field">
            <label for="bkash_number">বিকাশ নম্বর (পেমেন্ট নেওয়ার)</label>
            <input type="text" id="bkash_number" name="bkash_number" value="<?= e($subSettings['bkash_number']) ?>" placeholder="01XXXXXXXXX" autocomplete="off">
            <p class="admin-sub">সাবস্ক্রাইব পেইজে এই নম্বরটাই ব্যবহারকারীকে দেখানো হবে। খালি থাকলে পেইজে "নম্বর শীঘ্রই আসছে" দেখাবে।</p>
        </div>
        <?php foreach ($subPlanRows as $p): ?>
            <div class="field-row">
                <div class="field">
                    <label>প্ল্যানের নাম (<?= e($p['key']) ?>)</label>
                    <input type="text" name="label_<?= e($p['key']) ?>" value="<?= e($p['label']) ?>">
                </div>
                <div class="field">
                    <label>মেয়াদ (মাস)</label>
                    <input type="number" name="months_<?= e($p['key']) ?>" value="<?= (int) $p['months'] ?>" min="1" max="120">
                </div>
                <div class="field">
                    <label>দাম (৳)</label>
                    <input type="number" name="price_<?= e($p['key']) ?>" value="<?= (int) $p['price'] ?>" min="0" max="100000">
                </div>
            </div>
        <?php endforeach; ?>
        <label class="field checkbox-inline">
            <input type="checkbox" name="subscription_only" value="1" <?= $subSettings['subscription_only'] ? 'checked' : '' ?>>
            <strong>শুধু সাবস্ক্রিপশন মোড</strong> — চালু থাকলে সাবস্ক্রিপশন ছাড়া জেনারেটর চলবে না, ব্যালেন্স থাকলেও না। (ব্যালেন্স মাইগ্রেশনের পরেই চালু করুন।)
        </label>
        <div class="field">
            <button type="submit" class="btn btn-primary">সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">ক্রেডিট → সাবস্ক্রিপশন মাইগ্রেশন (একবারই)</div>
    <div class="panel-body">
        <p>বর্তমানে <strong><?= $migratable ?> জন</strong> ব্যবহারকারীর ব্যালেন্স ৳১০০ বা বেশি (মোট ৳<?= $migratableCredit ?>)। নিয়ম: প্রতি ৳১০০ = ১ মাস; ১০০-র কম অবশিষ্ট অংশ ব্যালেন্সেই থেকে যাবে।</p>
        <form method="post" action="users.php" onsubmit="return confirm('সত্যিই সবার ব্যালেন্স রূপান্তর করবেন? এটি একবারের কাজ।');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="sub_migrate">
            <button type="submit" class="btn btn-primary" <?= $migratable === 0 ? 'disabled' : '' ?>>মাইগ্রেশন চালান</button>
        </form>
    </div>
</div>

<?php endif; ?>

<!-- ── One reusable modal shell (forms POST to users.php handlers) ── -->
<div class="ub-backdrop" id="ubBackdrop" hidden>
    <div class="ub-modal" id="ubModal" role="dialog" aria-modal="true" aria-labelledby="ubModalTitle">
        <div class="ub-modal-head">
            <span class="ub-modal-ico" id="ubModalIco"><span class="material-icons" aria-hidden="true">person</span></span>
            <h2 class="ub-modal-title" id="ubModalTitle"></h2>
            <button type="button" class="ub-modal-close" data-ub-close aria-label="বন্ধ করুন">
                <span class="material-icons" aria-hidden="true">close</span>
            </button>
        </div>
        <form method="post" action="users.php" id="ubForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="ubFAction" value="">
            <input type="hidden" name="user_id" id="ubFUser" value="">
            <input type="hidden" name="request_id" id="ubFReq" value="">
            <input type="hidden" name="decision" id="ubFDecision" value="">
            <input type="hidden" name="return_q" value="<?= e($ubReturn['q']) ?>">
            <input type="hidden" name="return_status" value="<?= e($ubReturn['status']) ?>">
            <input type="hidden" name="return_role" value="<?= e($ubReturn['role']) ?>">
            <input type="hidden" name="return_seg" value="<?= e($ubReturn['seg']) ?>">
            <input type="hidden" name="return_page" value="<?= (int) $ubReturn['page'] ?>">
            <div class="ub-modal-body" id="ubModalBody"></div>
            <div class="ub-modal-foot" id="ubModalFoot"></div>
        </form>
    </div>
</div>

<script>
(function () {
    var USERS = <?= json_encode($ubUsersJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var TFA = <?= json_encode($ubTfaJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var backdrop = document.getElementById('ubBackdrop');
    var modal = document.getElementById('ubModal');
    var ico = document.getElementById('ubModalIco');
    var title = document.getElementById('ubModalTitle');
    var body = document.getElementById('ubModalBody');
    var foot = document.getElementById('ubModalFoot');
    var form = document.getElementById('ubForm');
    var fAction = document.getElementById('ubFAction');
    var fUser = document.getElementById('ubFUser');
    var fReq = document.getElementById('ubFReq');
    var fDecision = document.getElementById('ubFDecision');
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    /* Page toasts use the shell's shared .admin-toast (bottom-right,
       same 3.4s fade as the live handler) instead of a bespoke
       bottom-centre bubble. */
    function toast(msg) {
        var host = document.getElementById('adminToasts');
        if (!host || !msg) return;
        var el = document.createElement('div');
        el.className = 'admin-toast';
        el.setAttribute('role', 'status');
        el.textContent = msg;
        host.appendChild(el);
        setTimeout(function () { el.classList.add('is-out'); }, 3400);
        setTimeout(function () { el.remove(); }, 4000);
    }
    function sumRows(rows) {
        var h = '<table class="ub-sumrows"><tbody>';
        rows.forEach(function (r) { h += '<tr><th>' + esc(r[0]) + '</th><td>' + esc(r[1]) + '</td></tr>'; });
        return h + '</tbody></table>';
    }
    function openModal(cfg) {
        ico.className = 'ub-modal-ico' + (cfg.danger ? ' is-danger' : '');
        ico.innerHTML = '<span class="material-icons" aria-hidden="true">' + cfg.icon + '</span>';
        title.textContent = cfg.title;
        body.innerHTML = cfg.body || '';
        foot.innerHTML = cfg.foot || '';
        modal.classList.toggle('wide', !!cfg.wide);
        fAction.value = cfg.action || '';
        fUser.value = cfg.uid || '';
        fReq.value = cfg.rid || '';
        fDecision.value = cfg.decision || '';
        backdrop.hidden = false;
        var first = body.querySelector('input, select, textarea');
        if (first) { setTimeout(function () { first.focus(); }, 30); }
    }
    function closeModal() { backdrop.hidden = true; }
    function btn(label, cls, submit, icon) {
        return '<button type="' + (submit ? 'submit' : 'button') + '" class="btn ' + cls + '"' +
            (submit ? '' : ' data-ub-close') + '>' +
            (icon ? '<span class="material-icons" aria-hidden="true">' + icon + '</span> ' : '') +
            esc(label) + '</button>';
    }
    function userRows(u) {
        return [
            ['নাম', u.name], ['ইমেইল', u.email],
            ['রোল', u.roleKey === 'admin' ? 'অ্যাডমিন' : (u.roleKey === 'entrepreneur' ? 'উদ্যোক্তা' : 'সাধারণ ইউজার')],
            ['ব্যালেন্স', u.balanceTxt], ['সাবস্ক্রিপশন', u.subTxt],
            ['2FA', u.totpTxt], ['বাঁধা ডিভাইস', u.device || 'বাঁধা নেই'], ['যোগদান', u.joined]
        ];
    }

    var MODALS = {
        details: function (u, uid) {
            openModal({
                icon: 'person', title: 'ইউজার বিবরণ', noForm: true,
                body: sumRows(userRows(u)),
                foot: btn('বন্ধ করুন', 'btn-secondary', false) +
                      '<a class="btn btn-primary" href="' + esc(u.editUrl) + '"><span class="material-icons" aria-hidden="true">edit</span> সম্পাদনা করুন</a>'
            });
        },
        approve: function (u, uid) {
            openModal({
                icon: 'check_circle', title: 'ইউজার অনুমোদন', action: 'approve', uid: uid,
                body: '<div class="ub-field">' + sumRows(userRows(u)) + '</div>' +
                    '<div class="ub-hint">অনুমোদন করলে অ্যাকাউন্টটি "সক্রিয়" হিসেবে চিহ্নিত হবে এবং ইউজার লগইন করতে পারবেন।</div>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('অনুমোদন করুন', 'btn-primary', true, 'check')
            });
        },
        balance: function (u, uid) {
            openModal({
                icon: 'account_balance_wallet', title: 'ব্যালেন্স সমন্বয়', action: 'balance', uid: uid,
                body: '<div class="ub-field"><p>বর্তমান ব্যালেন্স: <b>' + esc(u.balanceTxt) + '</b> · ' + esc(u.name) + '</p></div>' +
                    '<div class="ub-field"><label for="ubBalAmt">পরিমাণ (+ যোগ / − বিয়োগ)</label>' +
                    '<input type="number" id="ubBalAmt" name="amount" step="1" placeholder="যেমন: 500 বা -200"></div>' +
                    '<div class="ub-field"><label for="ubBalNote">নোট (লেজারের জন্য)</label>' +
                    '<input type="text" id="ubBalNote" name="note" placeholder="যেমন: bKash টপ-আপ যাচাই"></div>',
                foot: btn('বাতিল', 'btn-secondary', false) + btn('ব্যালেন্স আপডেট', 'btn-primary', true, 'payments')
            });
        },
        password: function (u, uid) {
            openModal({
                icon: 'lock_reset', title: 'পাসওয়ার্ড সেট করুন', action: 'password', uid: uid,
                body: '<div class="ub-field"><p>' + esc(u.name) + '-এর জন্য নতুন পাসওয়ার্ড দিন। সেট করলে ইউজারের সব সেশন থেকে লগআউট হয়ে যাবে।</p></div>' +
                    '<div class="ub-field"><label for="ubPw">নতুন পাসওয়ার্ড</label>' +
                    '<input type="password" id="ubPw" name="new_password" placeholder="কমপক্ষে ৮ অক্ষর" autocomplete="new-password"></div>',
                foot: btn('বাতিল', 'btn-secondary', false) + btn('পাসওয়ার্ড সেট করুন', 'btn-primary', true, 'lock')
            });
        },
        role: function (u, uid) {
            var cur = u.roleKey === 'admin' ? 'অ্যাডমিন' : (u.roleKey === 'entrepreneur' ? 'উদ্যোক্তা' : 'সাধারণ ইউজার');
            var sel = function (v, l) { return '<option value="' + v + '"' + (u.roleKey === v ? ' selected' : '') + '>' + l + '</option>'; };
            openModal({
                icon: 'admin_panel_settings', title: 'রোল বদল', action: 'role', uid: uid,
                body: '<div class="ub-field"><p>বর্তমান রোল: <b>' + esc(cur) + '</b></p></div>' +
                    '<div class="ub-field"><label for="ubRole">নতুন রোল</label>' +
                    '<select id="ubRole" name="role_target">' + sel('user', 'সাধারণ ইউজার') + sel('entrepreneur', 'উদ্যোক্তা') + sel('admin', 'অ্যাডমিন') + '</select></div>',
                foot: btn('বাতিল', 'btn-secondary', false) + btn('রোল বদল করুন', 'btn-primary', true, 'save')
            });
        },
        security: function (u, uid) {
            openModal({
                icon: 'verified_user', title: '2FA ও ডিভাইস', noForm: true,
                body: '<div class="ub-field">' + sumRows(userRows(u)) + '</div>' +
                    '<div class="ub-hint">2FA ঐচ্ছিক — ইউজার চাইলে নিজে চালু করেন; চালু থাকলে শুধু নতুন ডিভাইসে লগইনের সময় Google Authenticator (TOTP) কোড ব্যবহার করা যায়। সরাসরি 2FA রিসেট হয় না; রিসেট শুধু NID + সেলফি + ইমেইল কোডের আবেদন অনুমোদন হলে। ডিভাইস বদলাতে হলে "ডিভাইস রিসেট" ব্যবহার করুন।</div>',
                foot: btn('বন্ধ করুন', 'btn-secondary', false) +
                    '<button type="button" class="btn ub-btn-danger-o" id="ubSecReset"><span class="material-icons" aria-hidden="true">phonelink_erase</span> ডিভাইস রিসেট</button>'
            });
            document.getElementById('ubSecReset').addEventListener('click', function () { MODALS.device_reset(u, uid); });
        },
        device_reset: function (u, uid) {
            if (!u.device) { closeModal(); toast('"' + u.name + '"-এর কোনো ডিভাইস বাঁধা নেই — রিসেটের কিছু নেই।'); return; }
            openModal({
                icon: 'phonelink_erase', title: 'ডিভাইস রিসেট', action: 'device_reset', uid: uid, danger: true,
                body: '<div class="ub-field"><p>আপনি ' + esc(u.name) + '-এর বাঁধা ডিভাইস (' + esc(u.device) + ') রিসেট করতে যাচ্ছেন।</p></div>' +
                    '<p>রিসেট হলে ওই ডিভাইসের সেশন সঙ্গে সঙ্গে শেষ হয়ে যাবে। ইউজার পরের লগইনে পাসওয়ার্ড + 2FA কোড দিয়ে নতুন ডিভাইস বাঁধতে পারবেন — এটাই পুরনো ডিভাইস হারালে একমাত্র পুনরুদ্ধারের পথ।</p>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('হ্যাঁ, ডিভাইস রিসেট করুন', 'btn-danger', true)
            });
        },
        close: function (u, uid) {
            openModal({
                icon: 'warning', title: 'অ্যাকাউন্ট বন্ধ করুন', action: 'reject', uid: uid, danger: true,
                body: '<p>আপনি ' + esc(u.name) + '-এর অ্যাকাউন্ট বন্ধ করতে যাচ্ছেন। ইউজার লগইন করতে পারবেন না, তবে ডেটা থেকে যাবে এবং পরে আবার চালু করা যাবে।</p>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('হ্যাঁ, বন্ধ করুন', 'btn-danger', true)
            });
        },
        delete: function (u, uid) {
            openModal({
                icon: 'warning', title: 'অ্যাকাউন্ট মুছুন', action: 'delete', uid: uid, danger: true,
                body: '<p>আপনি ' + esc(u.name) + '-এর অ্যাকাউন্ট স্থায়ীভাবে মুছে ফেলতে যাচ্ছেন। সংশ্লিষ্ট রেকর্ডও মুছে যাবে — এটি ফেরানো যাবে না।</p>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('হ্যাঁ, মুছুন', 'btn-danger', true)
            });
        }
    };

    function openCreate() {
        openModal({
            icon: 'person_add', title: 'নতুন ইউজার', action: 'create_user',
            body: '<div class="ub-field"><label for="ubNuName">নাম</label><input type="text" id="ubNuName" name="fullname" placeholder="ইউজারের নাম"></div>' +
                '<div class="ub-field"><label for="ubNuEmail">ইমেইল</label><input type="email" id="ubNuEmail" name="email" placeholder="name@example.com"></div>' +
                '<div class="ub-field"><label for="ubNuPhone">মোবাইল</label><input type="text" id="ubNuPhone" name="phone" placeholder="01XXX-XXXXXX"></div>' +
                '<div class="ub-field"><label for="ubNuRole">রোল</label><select id="ubNuRole" name="role_target">' +
                '<option value="user">সাধারণ ইউজার</option><option value="entrepreneur">উদ্যোক্তা</option><option value="admin">অ্যাডমিন</option></select></div>' +
                '<div class="ub-hint">তৈরি হলেই একটি অস্থায়ী পাসওয়ার্ড দেখানো হবে — ইউজারকে জানিয়ে দিলে তিনি লগইন করে নিজের পাসওয়ার্ড ও 2FA সেটআপ করতে পারবেন।</div>',
            foot: btn('বাতিল', 'btn-secondary', false) + btn('ইউজার তৈরি করুন', 'btn-primary', true, 'person_add')
        });
    }

    // One shared submit validation, keyed by the modal's action.
    form.addEventListener('submit', function (e) {
        var a = fAction.value;
        if (a === 'balance') {
            var amt = document.getElementById('ubBalAmt');
            if (!amt || !parseInt(amt.value, 10)) { e.preventDefault(); toast('সঠিক পরিমাণ লিখুন (যেমন 500 বা -200)।'); }
        } else if (a === 'password') {
            var pw = document.getElementById('ubPw');
            if (!pw || pw.value.length < 8) { e.preventDefault(); toast('পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।'); }
        } else if (a === 'create_user') {
            var nm = document.getElementById('ubNuName');
            if (!nm || !nm.value.trim()) { e.preventDefault(); toast('ইউজারের নাম লিখুন।'); }
        }
    });

    function openTfa(kind, rid) {
        var r = TFA[rid];
        if (!r) return;
        if (kind === 'detail') {
            openModal({
                icon: 'badge', title: 'আবেদন যাচাই — ' + r.name, wide: true, noForm: true,
                body: '<div class="ub-doc-imgs">' +
                        '<figure><img src="' + esc(r.nidUrl) + '" alt="NID কার্ড"><figcaption>NID কার্ড</figcaption></figure>' +
                        '<figure><img src="' + esc(r.selfUrl) + '" alt="সেলফি"><figcaption>সেলফি</figcaption></figure>' +
                      '</div>' +
                      '<div class="ub-field">' + sumRows([['আবেদনকারী', r.name], ['যোগাযোগ ও সময়', r.email + ' · ' + r.time],
                               ['কারণ', r.reason || '—'], ['NID কার্ড', 'সংযুক্ত — ছবি মিলিয়ে দেখুন'],
                               ['সেলফি', 'সংযুক্ত — NID-র ছবির সঙ্গে মিলান'], ['ইমেইল কোড', 'মিলেছে']]) + '</div>' +
                      '<div class="ub-hint">জমা দেওয়া ছবি দুটি পাশাপাশি বড় করে দেখুন। মুখ ও NID-র ছবি মিললেই কেবল অনুমোদন করুন।</div>',
                foot: btn('বন্ধ করুন', 'btn-primary', false)
            });
            return;
        }
        var cfgs = {
            approve: {
                icon: 'verified_user', title: '2FA রিসেট অনুমোদন', decision: 'approve',
                body: '<p>আপনি ' + esc(r.name) + '-এর 2FA রিসেট অনুমোদন করতে যাচ্ছেন। অনুমোদন করলে পুরনো 2FA (Authenticator সেটআপ) মুছে যাবে; ইউজার চাইলে পরে আবার চালু করতে পারবেন। সিদ্ধান্তের পর জমা দেওয়া NID ও সেলফি মুছে ফেলা হয়।</p>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('অনুমোদন — 2FA রিসেট করুন', 'btn-primary', true)
            },
            reject: {
                icon: 'warning', title: '2FA রিসেট আবেদন বাতিল', decision: 'reject', danger: true,
                body: '<p>আপনি ' + esc(r.name) + '-এর 2FA রিসেট আবেদন বাতিল করতে যাচ্ছেন। ইউজারের বর্তমান 2FA অপরিবর্তিত থাকবে। সিদ্ধান্তের পর জমা দেওয়া NID ও সেলফি মুছে ফেলা হয়।</p>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('বাতিল নিশ্চিত করুন', 'btn-danger', true)
            },
            lock: {
                icon: 'lock', title: 'অ্যাকাউন্ট লক', decision: 'lock', danger: true,
                body: '<p>আপনি ' + esc(r.name) + '-এর অ্যাকাউন্ট লক করতে যাচ্ছেন। লক হলে ইউজার লগইন করতে পারবেন না এবং এই আবেদনটি নিষ্পত্তি হয়েছে বলে ধরা হবে। পরে Users তালিকা থেকে আবার চালু করা যাবে।</p>',
                foot: btn('ফিরে যান', 'btn-secondary', false) + btn('লক নিশ্চিত করুন', 'btn-danger', true)
            }
        };
        var c = cfgs[kind];
        if (!c) return;
        c.action = 'totp_reset_decide';
        c.rid = rid;
        openModal(c);
    }

    // ── Row menu ──
    var openMenu = null;
    function closeMenus() {
        document.querySelectorAll('.ub-menu').forEach(function (m) { m.hidden = true; });
        document.querySelectorAll('[data-ub-menu]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        openMenu = null;
    }
    document.querySelectorAll('[data-ub-menu]').forEach(function (button) {
        button.addEventListener('click', function (e) {
            e.stopPropagation();
            var menu = document.getElementById('ub-menu-' + button.getAttribute('data-ub-menu'));
            var wasOpen = menu && !menu.hidden;
            closeMenus();
            if (menu && !wasOpen) {
                var rect = button.getBoundingClientRect();
                menu.classList.toggle('open-up', rect.bottom + 380 > window.innerHeight);
                menu.hidden = false;
                button.setAttribute('aria-expanded', 'true');
                openMenu = menu;
            }
        });
    });
    document.addEventListener('click', function (e) {
        if (openMenu && !openMenu.contains(e.target)) closeMenus();
    });
    window.addEventListener('scroll', closeMenus, { passive: true });
    window.addEventListener('resize', closeMenus);

    document.querySelectorAll('[data-ub-act]').forEach(function (el) {
        el.addEventListener('click', function () {
            var act = el.getAttribute('data-ub-act');
            var uid = el.getAttribute('data-uid');
            var u = USERS[uid];
            closeMenus();
            if (act === 'edit') { if (u) window.location.href = u.editUrl; return; }
            if (!u) return;
            if (MODALS[act]) MODALS[act](u, uid);
        });
    });
    document.querySelectorAll('[data-tfa]').forEach(function (el) {
        el.addEventListener('click', function () {
            openTfa(el.getAttribute('data-tfa'), el.getAttribute('data-rid'));
        });
    });
    /* Every [data-ub-create] button (filter bar + empty states) opens
       the create-user modal. */
    document.querySelectorAll('[data-ub-create]').forEach(function (btn) {
        btn.addEventListener('click', openCreate);
    });

    backdrop.addEventListener('click', function (e) { if (e.target === backdrop) closeModal(); });
    document.querySelectorAll('[data-ub-close]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });
    foot.addEventListener('click', function (e) {
        if (e.target.closest('[data-ub-close]')) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closeModal(); closeMenus(); }
    });
})();
</script>

<?php admin_page_end(); ?>
