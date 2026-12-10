<?php
declare(strict_types=1);

/**
 * Repdoc — admin: the unified user page (owner decision, 2026-12-08).
 *
 * Everything about a user lives here: accounts, roles, entrepreneur
 * applications + profiles, credit balances (every change is written to
 * the ledger) and subscriptions (payment-request queue, manual grants,
 * plan/bKash settings, credit→subscription migration). One database —
 * the users table carries role + balance; entrepreneur_apps (matched
 * by email) carries the UDC profile; subscription_requests/grants
 * carry subscriptions. The dedicated entrepreneur.php (create-UDC form,
 * ID-document review) and subscriptions.php pages remain as deep
 * links, but day-to-day work happens on this page.
 */

require_once __DIR__ . '/includes/layout.php';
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
    $back   = 'users.php?' . http_build_query(array_filter([
        'q'      => $returnQ,
        'status' => $returnStatus,
        'role'   => $returnRole,
    ], static fn($v) => $v !== ''));

    // ── Queue + settings actions (no user_id target) ──
    try {
        if ($action === 'totp_reset_decide') {
            // 2FA reset queue (src/totp.php): approve deletes the TOTP
            // enrollment (forced re-setup), reject just closes the
            // request, lock also closes the account. Documents are
            // deleted on any decision. There is deliberately NO direct
            // per-user 2FA reset here — this queue is the only route.
            $reqId = (int) ($_POST['request_id'] ?? 0);
            $decision = (string) ($_POST['decision'] ?? '');
            $res = repdoc_totp_reset_decide($reqId, $decision);
            flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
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
                flash_set('error', 'Application not found.');
                redirect($back);
            }
            if ($action === 'app_reject') {
                $db->prepare("UPDATE entrepreneur_apps SET status = 'rejected' WHERE id = ?")->execute([$appId]);
                flash_set('ok', 'Application rejected.');
                redirect($back);
            }
            // Same approval flow as entrepreneur.php: unverified email
            // gets a verification mail first; approval links the office
            // profile and sends the account-setup email.
            $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
            $st->execute([$appId]);
            $app = $st->fetch() ?: null;
            if (!$app) {
                flash_set('error', 'Application not found.');
                redirect($back);
            }
            $appEmail = trim((string) ($app['email'] ?? ''));
            if ($appEmail !== '' && empty($app['email_verified_at'])) {
                $verifyToken = repdoc_ent_issue_token($appId, 'verify', 172800);
                $verifySent = $verifyToken !== '' && repdoc_ent_send_verification($app, $verifyToken);
                flash_set($verifySent ? 'ok' : 'error', $verifySent
                    ? 'Verification email sent. Approve again after the applicant verifies the email address.'
                    : 'Applicant has not verified the email address yet.');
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
            flash_set('ok', 'Application approved.' . ($appEmail === '' ? '' : ($setupSent ? ' Setup email sent.' : ' Setup email could not be sent.')));
            redirect($back);
        }
    } catch (Throwable $e) {
        flash_set('error', 'Operation failed — please try again.');
        redirect($back);
    }

    if ($userId <= 0) {
        flash_set('error', 'User not found.');
        redirect($back);
    }

    try {
        switch ($action) {
            case 'approve':
                $db->prepare("UPDATE users SET status = 'approved' WHERE id = ?")->execute([$userId]);
                flash_set('ok', 'User approved.');
                break;

            case 'reject':
                if ($userId === $selfId) {
                    flash_set('error', 'You cannot deactivate your own account.');
                    break;
                }
                $db->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$userId]);
                flash_set('ok', 'User deactivated (rejected).');
                break;

            case 'delete':
                if ($userId === $selfId) {
                    flash_set('error', 'You cannot delete your own account.');
                    break;
                }
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
                flash_set('ok', 'User deleted. (Transaction records are kept.)');
                break;

            case 'role':
                if ($userId === $selfId) {
                    flash_set('error', 'You cannot change your own role.');
                    break;
                }
                $role = ((string) ($_POST['role'] ?? 'user')) === 'admin' ? 'admin' : 'user';
                $db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $userId]);
                flash_set('ok', $role === 'admin' ? 'Made admin.' : 'Made regular user.');
                break;

            case 'password':
                $new = (string) ($_POST['new_password'] ?? '');
                if (strlen($new) < 6) {
                    flash_set('error', 'Password must be at least 6 characters.');
                    break;
                }
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                   ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
                repdoc_device_unbind($userId);
                flash_set('ok', 'Password changed.');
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
                    flash_set('error', 'Enter an amount (positive to add, negative to deduct).');
                    break;
                }
                $result = adjust_balance($userId, $amount, $note !== '' ? $note : 'admin-adjust', $selfId);
                flash_set($result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            default:
                flash_set('error', 'Unknown action.');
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

/** One table row — used by the initial render and by live action replies. */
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

function admin_user_row(array $u, int $selfId, string $q, string $status, string $role): string
{
    $uid = (int) $u['id'];
    $isSelf = $uid === $selfId;
    $entMap = admin_ent_map($GLOBALS['db'] ?? null);
    $subMap = admin_sub_map($GLOBALS['db'] ?? null);
    $entUnion = $entMap[strtolower(trim((string) ($u['email'] ?? '')))] ?? null;
    $subUntil = $subMap[$uid] ?? '';
    $uInitial = strtoupper((string) mb_substr($u['fullname'] !== '' ? $u['fullname'] : $u['email'], 0, 1, 'UTF-8'));
    $menuId = 'menu-' . $uid;
    ob_start();
    ?>
    <tr id="user-row-<?= $uid ?>">
        <td class="adm-cell-user">
            <span class="user-cell">
                <span class="admin-avatar" aria-hidden="true"><?= e($uInitial !== '' ? $uInitial : 'U') ?></span>
                <span class="user-cell-text">
                    <span class="cell-name">
                        <?= e($u['fullname'] ?: '—') ?>
                        <?php if ($isSelf): ?><span class="pill pill-admin">You</span><?php endif; ?>
                    </span>
                    <span class="cell-sub">#<?= $uid ?> · <?= e($u['email']) ?></span>
                    <span class="cell-sub">Joined: <?= e((string) $u['created_at']) ?></span>
                </span>
            </span>
        </td>

        <td data-label="মোবাইল"><?= !empty($u['phone']) ? e($u['phone']) : '—' ?></td>

        <td data-label="ভূমিকা">
            <?php if (((string) $u['role']) === 'admin'): ?>
                <span class="adm-chip adm-chip-role-admin">অ্যাডমিন</span>
            <?php elseif ($entUnion !== null): ?>
                <span class="adm-chip adm-chip-role-ent">উদ্যোক্তা</span>
            <?php else: ?>
                <span class="adm-chip adm-chip-role-user">ব্যবহারকারী</span>
            <?php endif; ?>
        </td>

        <td data-label="ইউনিয়ন"><?= ($entUnion !== null && $entUnion !== '') ? e($entUnion) : '—' ?></td>

        <td data-label="ব্যালেন্স"><span class="balance <?= ((int) $u['balance']) === 0 ? 'balance-zero' : '' ?>"><?= (int) $u['balance'] ?></span></td>

        <td data-label="সাবস্ক্রিপশন">
            <?php if ($subUntil !== ''): ?>
                <span class="adm-chip adm-chip-sub-on">সক্রিয় · <?= e(date('d M Y', strtotime($subUntil) ?: time())) ?></span>
            <?php else: ?>
                <span class="adm-chip adm-chip-sub-off">নেই</span>
            <?php endif; ?>
        </td>

        <td data-label="স্ট্যাটাস">
            <?php $statusLabels = ['pending' => 'Pending', 'approved' => 'Active', 'rejected' => 'Closed']; ?>
            <?php $chipCls = $u['status'] === 'approved' ? 'adm-chip-ok' : ($u['status'] === 'pending' ? 'adm-chip-amber' : 'adm-chip-bad'); ?>
            <span class="adm-chip <?= $chipCls ?>"><?= e($statusLabels[$u['status']] ?? $u['status']) ?></span>
            <span class="cell-sub" style="display:block">2FA: <?= isset(admin_totp_map()[$uid]) ? 'চালু আছে' : 'সেটআপ হয়নি' ?></span>
        </td>

        <td class="adm-cell-actions">
            <div class="row-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-action-menu
                        aria-expanded="false" aria-controls="<?= $menuId ?>"
                        aria-label="Actions for <?= e($u['email']) ?>">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-dots"/></svg>
                    <span>Actions</span>
                </button>
                <div class="action-menu" id="<?= $menuId ?>" hidden>
                    <p class="action-menu-head"><?= e($u['fullname'] !== '' ? $u['fullname'] : $u['email']) ?></p>
                    <p class="action-menu-label">ভূমিকা ও স্ট্যাটাস</p>
                <?php if ($u['status'] !== 'approved'): ?>
                    <form method="post" action="users.php" data-live>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                        <input type="hidden" name="return_q" value="<?= e($q) ?>">
                        <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_role" value="<?= e($role) ?>">
                        <button type="submit" class="btn btn-primary btn-sm" aria-label="Approve <?= e($u['email']) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-check"/></svg>
                            <span>Approve</span>
                        </button>
                    </form>
                <?php endif; ?>

                    <div class="action-menu-group">
                        <p class="action-menu-label">ব্যালেন্স সমন্বয় · <span class="balance"><?= (int) $u['balance'] ?></span></p>
                        <form method="post" action="users.php" class="action-menu-form" data-live>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="balance">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <input type="hidden" name="return_role" value="<?= e($role) ?>">
                            <input type="number" name="amount" value="" step="1"
                                   aria-label="Adjustment amount for <?= e($u['email']) ?>" placeholder="+ / -">
                            <input type="text" name="note" value=""
                                   aria-label="Reason" placeholder="Reason (optional)">
                            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                        </form>
                    </div>

                    <div class="action-menu-group">
                        <p class="action-menu-label">সাবস্ক্রিপশন — মাস দিন<?php if ($subUntil !== ''): ?> · বর্তমান মেয়াদ <?= e(date('d M Y', strtotime($subUntil) ?: time())) ?> পর্যন্ত<?php endif; ?></p>
                        <form method="post" action="users.php" class="action-menu-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="grant_sub">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <input type="hidden" name="return_role" value="<?= e($role) ?>">
                            <input type="number" name="months" value="1" min="1" max="120" step="1"
                                   aria-label="Subscription months for <?= e($u['email']) ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Grant</button>
                        </form>
                    </div>

                    <div class="action-menu-group">
                        <p class="action-menu-label">ডিভাইস</p>
                        <form method="post" action="users.php" data-live
                              onsubmit="return confirm('এই ইউজারের বাঁধা ডিভাইস মুছে যাবে। পরের লগইনে নতুন ডিভাইস বাঁধা হবে। Continue?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="device_reset">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <input type="hidden" name="return_role" value="<?= e($role) ?>">
                            <button type="submit" class="btn btn-secondary btn-sm">
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-shield"/></svg>
                                <span>ডিভাইস রিসেট</span>
                            </button>
                        </form>
                    </div>

                    <div class="action-menu-group">
                        <p class="action-menu-label">পাসওয়ার্ড সেট করুন</p>
                        <form method="post" action="users.php" class="action-menu-form" data-live>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="password">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <input type="hidden" name="return_role" value="<?= e($role) ?>">
                            <input type="text" name="new_password" value=""
                                   aria-label="New password for <?= e($u['email']) ?>" placeholder="New password">
                            <button type="submit" class="btn btn-secondary btn-sm">Change</button>
                        </form>
                    </div>

                <?php if (!$isSelf): ?>
                    <?php if ($u['status'] !== 'rejected'): ?>
                        <form method="post" action="users.php" data-live>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <input type="hidden" name="return_role" value="<?= e($role) ?>">
                            <button type="submit" class="btn btn-secondary btn-sm" aria-label="Deactivate <?= e($u['email']) ?>">
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-x"/></svg>
                                <span>Deactivate</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="users.php" data-live>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="role">
                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                        <input type="hidden" name="role" value="<?= ((string) $u['role']) === 'admin' ? 'user' : 'admin' ?>">
                        <input type="hidden" name="return_q" value="<?= e($q) ?>">
                        <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_role" value="<?= e($role) ?>">
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-users"/></svg>
                            <span><?= ((string) $u['role']) === 'admin' ? 'Make user' : 'Make admin' ?></span>
                        </button>
                    </form>

                    <div class="action-menu-group is-danger">
                        <p class="action-menu-label">বিপদ অঞ্চল</p>
                    <form method="post" action="users.php" data-live
                          onsubmit="return confirm('This user will be deleted. Continue?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                        <input type="hidden" name="return_q" value="<?= e($q) ?>">
                        <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_role" value="<?= e($role) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" aria-label="Delete <?= e($u['email']) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-trash"/></svg>
                            <span>Delete</span>
                        </button>
                    </form>
                    </div>
                <?php endif; ?>
                </div><!-- /action-menu -->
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
    $payload = ['ok' => $ok, 'message' => (string) ($flash['message'] ?? ($ok ? 'Saved.' : 'That action could not be completed.'))];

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

// ── Filters ──────────────────────────────────────────────────────
$q      = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$role   = trim((string) ($_GET['role'] ?? ''));

$users = [];
$totalUsers = 0;

if ($db) {
    $where  = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(fullname LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if (in_array($role, ['user', 'admin'], true)) {
        $where[] = 'role = ?';
        $params[] = $role;
    }
    if ($role === 'entrepreneur') {
        $where[] = "email IN (SELECT email FROM entrepreneur_apps WHERE status = 'approved')";
    }

    $sql = 'SELECT * FROM users';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY (status = \'pending\') DESC, id DESC LIMIT 200';

    try {
        $st = $db->prepare($sql);
        $st->execute($params);
        $users = $st->fetchAll();
        $totalUsers = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    } catch (Throwable $e) {
        $db = null;
    }
}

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
$subCount = count(admin_sub_map($db));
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

admin_page_start('Users & Balance', 'users.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Accounts</p>
        <h1 class="admin-title">Users, Entrepreneurs, Balance &amp; Subscriptions</h1>
        <p class="admin-sub">সব এক পেজে: অ্যাকাউন্ট অনুমোদন, রোল, উদ্যোক্তা আবেদন, ব্যালেন্স ও সাবস্ক্রিপশন। Actions apply on the spot — the page only reloads when you switch sections.</p>
    </div>
    <span class="adm-head-chip">মোট ব্যবহারকারী <strong data-live-stat="users"><?= $live['stats']['users'] ?></strong></span>
    <?php if ($live['pending'] > 0): ?>
        <a class="btn btn-primary btn-sm" href="users.php?status=pending" data-live-pending-pill>Review pending (<?= number_format($live['pending']) ?>)</a>
    <?php endif; ?>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">Could not connect to the database.</div>
<?php else: ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-users"/></svg></span>
        <span class="stat-text">
            <span class="k">মোট ব্যবহারকারী</span>
            <span class="v" data-live-stat="users"><?= $live['stats']['users'] ?></span>
            <span class="s"><?= $live['stats']['users_active'] ?> active accounts</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-id"/></svg></span>
        <span class="stat-text">
            <span class="k">উদ্যোক্তা</span>
            <span class="v"><?= number_format($entCount) ?></span>
            <span class="s">অনুমোদিত UDC প্রোফাইল · <span data-live-stat="users_pending"><?= $live['stats']['users_pending'] ?></span> pending users</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text">
            <span class="k">সক্রিয়</span>
            <span class="v" data-live-stat="users_active"><?= $live['stats']['users_active'] ?></span>
            <span class="s">approved accounts</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-wallet"/></svg></span>
        <span class="stat-text">
            <span class="k">সাবস্ক্রিপশন সক্রিয়</span>
            <span class="v"><?= number_format($subCount) ?></span>
            <span class="s">মোট ব্যালেন্স <span data-live-stat="users_balance"><?= $live['stats']['users_balance'] ?></span> credits</span>
        </span>
    </div>
</div>

<div class="dash-grid">
<div class="dash-main">

<?php if ($pendingSubReqs): ?>
<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">সাবস্ক্রিপশন পেমেন্ট অনুরোধ — যাচাইয়ের অপেক্ষায় <span class="count"><?= count($pendingSubReqs) ?></span></div>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>ব্যবহারকারী</th><th>প্ল্যান</th><th>ট্রান্সাকশন আইডি</th><th>প্রেরকের নম্বর</th><th>তারিখ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pendingSubReqs as $r): ?>
                <tr>
                    <td><span class="cell-name"><?= e((string) ($r['fullname'] ?? '')) ?></span><span class="cell-sub"><?= e((string) ($r['email'] ?? '')) ?></span></td>
                    <td><?= e((string) $r['plan_key']) ?> — ৳<?= (int) $r['price'] ?> (<?= (int) $r['months'] ?> মাস)</td>
                    <td><code><?= e((string) $r['trx_id']) ?></code></td>
                    <td><?= e((string) $r['sender_phone']) ?></td>
                    <td><?= e((string) $r['created_at']) ?></td>
                    <td style="white-space:nowrap">
                        <form method="post" action="users.php" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="sub_decide">
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" name="decision" value="approve" class="btn btn-primary btn-sm">অনুমোদন</button>
                            <button type="submit" name="decision" value="reject" class="btn btn-secondary btn-sm">বাতিল</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body" style="padding-top:0"><p class="admin-sub" style="margin:0">অনুমোদনের আগে বিকাশে ট্রান্সাকশন আইডি মিলিয়ে নিন। অনুমোদন হলেই মেয়াদ যোগ হয়ে যাবে।</p></div>
</div>
<?php endif; ?>

<?php if ($pendingApps): ?>
<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">উদ্যোক্তা আবেদন — পর্যালোচনার অপেক্ষায় <span class="count"><?= count($pendingApps) ?></span>
        <a class="panel-link" href="entrepreneur.php?status=pending">সব আবেদন</a>
    </div>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>আবেদনকারী</th><th>ইউনিয়ন পরিষদ</th><th>উপজেলা / জেলা</th><th>তারিখ</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pendingApps as $a): ?>
                <tr>
                    <td>
                        <span class="cell-name"><?= e((string) ($a['fullname'] ?? '')) ?></span>
                        <span class="cell-sub"><?= e((string) ($a['email'] ?? '')) ?></span>
                        <span class="cell-sub"><?= e((string) ($a['mobile'] ?? '')) ?></span>
                    </td>
                    <td><?= e((string) ($a['union_parishad'] ?? '')) ?></td>
                    <td><?= e((string) ($a['upazila'] ?? '')) ?> / <?= e((string) ($a['district'] ?? '')) ?></td>
                    <td><?= e((string) ($a['created_at'] ?? '')) ?></td>
                    <td style="white-space:nowrap">
                        <form method="post" action="users.php" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="app_approve">
                            <input type="hidden" name="app_id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn btn-primary btn-sm">অনুমোদন</button>
                        </form>
                        <form method="post" action="users.php" style="display:inline" onsubmit="return confirm('আবেদনটি বাতিল করবেন?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="app_reject">
                            <input type="hidden" name="app_id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn btn-secondary btn-sm">বাতিল</button>
                        </form>
                        <a class="btn btn-secondary btn-sm" href="entrepreneur.php?status=pending">বিস্তারিত</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body" style="padding-top:0"><p class="admin-sub" style="margin:0">ইমেইল যাচাই না হলে অনুমোদনে প্রথমে যাচাইকরণ ইমেইল যাবে; যাচাই হলে আবার অনুমোদন চাপলেই অ্যাকাউন্ট সক্রিয় হবে। আইডি ডকুমেন্ট দেখতে "বিস্তারিত" ব্যবহার করুন।</p></div>
</div>
<?php endif; ?>

<?php if ($pendingTotpReqs): ?>
<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">2FA রিসেট আবেদন — যাচাইয়ের অপেক্ষায় <span class="count"><?= count($pendingTotpReqs) ?></span></div>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>ব্যবহারকারী</th><th>তারিখ</th><th>ডকুমেন্ট</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pendingTotpReqs as $r): ?>
                <tr>
                    <td><span class="cell-name"><?= e((string) ($r['fullname'] ?? '')) ?></span><span class="cell-sub"><?= e((string) ($r['email'] ?? '')) ?></span></td>
                    <td><?= e((string) $r['created_at']) ?></td>
                    <td style="white-space:nowrap">
                        <a class="btn btn-secondary btn-sm" href="2fa-doc.php?request_id=<?= (int) $r['id'] ?>&kind=nid" target="_blank" rel="noopener">NID</a>
                        <a class="btn btn-secondary btn-sm" href="2fa-doc.php?request_id=<?= (int) $r['id'] ?>&kind=selfie" target="_blank" rel="noopener">সেলফি</a>
                    </td>
                    <td style="white-space:nowrap">
                        <form method="post" action="users.php" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="totp_reset_decide">
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" name="decision" value="approve" class="btn btn-primary btn-sm">অনুমোদন</button>
                            <button type="submit" name="decision" value="reject" class="btn btn-secondary btn-sm">বাতিল</button>
                            <button type="submit" name="decision" value="lock" class="btn btn-danger btn-sm" onclick="return confirm('অ্যাকাউন্টটি লক (বন্ধ) হয়ে যাবে — নিশ্চিত?')">অ্যাকাউন্ট লক</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body" style="padding-top:0"><p class="admin-sub" style="margin:0">NID ও সেলফি মিলিয়ে যাচাই করুন। অনুমোদন = পুরনো Authenticator মুছে যাবে, পরের লগইনে নতুন সেটআপ বাধ্যতামূলক। সিদ্ধান্তের পর জমা দেওয়া ছবি মুছে ফেলা হয়।</p></div>
</div>
<?php endif; ?>

<form class="filter-bar" method="get" action="users.php">
    <div class="field">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, email or phone">
    </div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            <?php foreach (['pending' => 'Pending', 'approved' => 'Active', 'rejected' => 'Closed'] as $val => $label): ?>
                <option value="<?= e($val) ?>"<?= $status === $val ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">All</option>
            <option value="user"<?= $role === 'user' ? ' selected' : '' ?>>User</option>
            <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Admin</option>
            <option value="entrepreneur"<?= $role === 'entrepreneur' ? ' selected' : '' ?>>উদ্যোক্তা (Entrepreneur)</option>
        </select>
    </div>
    <div class="field" style="flex:0 0 auto">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </div>
    <div class="field" style="flex:0 0 auto">
        <a class="btn btn-secondary btn-sm" href="users.php">Reset</a>
    </div>
</form>

<?php
$segBase = 'users.php' . ($q !== '' ? '?q=' . urlencode($q) : '');
$segSep  = $q !== '' ? '&' : '?';
?>
<div class="adm-segments" role="navigation" aria-label="User segments">
    <a class="adm-seg<?= ($role === '' && $status === '') ? ' is-active' : '' ?>" href="<?= e($segBase) ?>">সকল</a>
    <a class="adm-seg<?= $role === 'admin' ? ' is-active' : '' ?>" href="<?= e($segBase . $segSep . 'role=admin') ?>">অ্যাডমিন</a>
    <a class="adm-seg<?= $role === 'entrepreneur' ? ' is-active' : '' ?>" href="<?= e($segBase . $segSep . 'role=entrepreneur') ?>">উদ্যোক্তা</a>
    <a class="adm-seg<?= $role === 'user' ? ' is-active' : '' ?>" href="<?= e($segBase . $segSep . 'role=user') ?>">সাধারণ</a>
    <a class="adm-seg<?= $status === 'pending' ? ' is-active' : '' ?>" href="<?= e($segBase . $segSep . 'status=pending') ?>">পেন্ডিং</a>
</div>

<div class="panel">
    <div class="panel-head">User list <span class="count">Showing <?= count($users) ?></span>
        <a class="panel-link" href="users.php?status=pending">Pending only</a>
    </div>

    <?php if (!$users): ?>
        <div class="empty-state-sm">No users match this filter.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data adm-users-table">
                <thead>
                    <tr>
                        <th>ব্যবহারকারী</th>
                        <th>মোবাইল</th>
                        <th>ভূমিকা</th>
                        <th>ইউনিয়ন</th>
                        <th>ব্যালেন্স</th>
                        <th>সাবস্ক্রিপশন</th>
                        <th>স্ট্যাটাস</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u) echo admin_user_row($u, $selfId, $q, $status, $role); ?>
                </tbody>
            </table>
        </div>
        <div class="panel-body" style="padding-top:0">
            <p class="admin-sub" style="margin:0">
                A positive number adds credit, a negative number deducts it. Every change is stored in the transaction log.
            </p>
        </div>
    <?php endif; ?>
</div>

</div><!-- /dash-main -->

<div class="dash-side">
    <div class="panel">
        <div class="panel-head">Needs attention</div>
        <div class="panel-body attention-list">
            <?php if ($live['badges']['users'] > 0): ?>
                <a class="attention-row" href="users.php?status=pending">
                    <span class="attention-n" data-live-stat="users_pending"><?= $live['stats']['users_pending'] ?></span>
                    <span class="attention-t">users awaiting approval</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($live['badges']['entrepreneur'] > 0): ?>
                <a class="attention-row" href="entrepreneur.php?status=pending">
                    <span class="attention-n" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
                    <span class="attention-t">entrepreneur apps awaiting review</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($live['pending'] === 0): ?>
                <p class="empty-state-sm" style="padding:8px 0">All clear — nothing needs review.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">Top balances <span class="count">Top 5</span>
            <a class="panel-link" href="transactions.php">Ledger</a>
        </div>
        <?php if ($topBalances): ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>User</th><th>Credits</th></tr></thead>
                    <tbody>
                        <?php foreach ($topBalances as $row): ?>
                            <tr>
                                <td>
                                    <span class="cell-name"><?= e($row['fullname'] ?: '—') ?></span>
                                    <span class="cell-sub"><?= e((string) $row['email']) ?></span>
                                </td>
                                <td><span class="balance <?= ((int) $row['balance']) === 0 ? 'balance-zero' : '' ?>"><?= (int) $row['balance'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state-sm">No users yet.</div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-head">Quick links</div>
        <div class="panel-body adm-row-links">
            <a class="adm-row-link" href="entrepreneur.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-id"/></svg>Entrepreneur apps</a>
            <a class="adm-row-link" href="transactions.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-wallet"/></svg>Transactions</a>
            <a class="adm-row-link" href="documents.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>Document log</a>
            <a class="adm-row-link" href="tool-manager.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-tag"/></svg>Tool Manager</a>
        </div>
    </div>
</div><!-- /dash-side -->
</div><!-- /dash-grid -->

<form class="panel" method="post" action="users.php" style="margin-bottom:16px">
    <div class="panel-head">সাবস্ক্রিপশন — প্ল্যান ও পেমেন্ট সেটিংস</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sub_settings">
        <div class="field">
            <label for="bkash_number">বিকাশ নম্বর (পেমেন্ট নেওয়ার)</label>
            <input type="text" id="bkash_number" name="bkash_number" value="<?= e($subSettings['bkash_number']) ?>" placeholder="01XXXXXXXXX" autocomplete="off">
            <p style="margin:6px 0 0;color:#5d6470;font-size:.85rem">সাবস্ক্রাইব পেইজে এই নম্বরটাই ব্যবহারকারীকে দেখানো হবে। খালি থাকলে পেইজে "নম্বর শীঘ্রই আসছে" দেখাবে।</p>
        </div>
        <?php foreach ($subPlanRows as $p): ?>
            <div class="field" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
                <div style="flex:2;min-width:140px">
                    <label>প্ল্যানের নাম (<?= e($p['key']) ?>)</label>
                    <input type="text" name="label_<?= e($p['key']) ?>" value="<?= e($p['label']) ?>">
                </div>
                <div style="flex:1;min-width:90px">
                    <label>মেয়াদ (মাস)</label>
                    <input type="number" name="months_<?= e($p['key']) ?>" value="<?= (int) $p['months'] ?>" min="1" max="120">
                </div>
                <div style="flex:1;min-width:90px">
                    <label>দাম (৳)</label>
                    <input type="number" name="price_<?= e($p['key']) ?>" value="<?= (int) $p['price'] ?>" min="0" max="100000">
                </div>
            </div>
        <?php endforeach; ?>
        <label class="field checkbox-inline" style="margin-top:6px">
            <input type="checkbox" name="subscription_only" value="1" <?= $subSettings['subscription_only'] ? 'checked' : '' ?>>
            <strong>Subscription-only মোড</strong> — চালু থাকলে সাবস্ক্রিপশন ছাড়া জেনারেটর চলবে না, ব্যালেন্স থাকলেও না। (ব্যালেন্স মাইগ্রেশনের পরেই চালু করুন।)
        </label>
        <div class="field" style="margin-top:14px">
            <button type="submit" class="btn btn-primary">সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">ক্রেডিট → সাবস্ক্রিপশন মাইগ্রেশন (একবারই)</div>
    <div class="panel-body">
        <p style="margin:0 0 10px">বর্তমানে <strong><?= $migratable ?> জন</strong> ব্যবহারকারীর ব্যালেন্স ৳১০০ বা বেশি (মোট ৳<?= $migratableCredit ?>)। নিয়ম: প্রতি ৳১০০ = ১ মাস; ১০০-র কম অবশিষ্ট অংশ ব্যালেন্সেই থেকে যাবে।</p>
        <form method="post" action="users.php" onsubmit="return confirm('সত্যিই সবার ব্যালেন্স রূপান্তর করবেন? এটি একবারের কাজ।');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="sub_migrate">
            <button type="submit" class="btn btn-primary" <?= $migratable === 0 ? 'disabled' : '' ?>>মাইগ্রেশন চালান</button>
        </form>
    </div>
</div>

<?php endif; ?>

<?php admin_page_end(); ?>
