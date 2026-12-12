<?php
declare(strict_types=1);

/**
 * Repdoc — admin: subscriptions.
 *
 * Business model (owner decision, 2026-11-24): template files are free
 * behind a short ad gate; the form-based generators run on a
 * subscription — monthly ৳499, 6 months ৳899, 1 year ৳1299 by default.
 * Payment is manual bKash: the user submits the transaction ID on
 * public/subscribe/, the request lands here, and approving it grants
 * the months (src/subscription.php, subscription_grants ledger).
 *
 * This page: plan prices + bKash number + the subscription-only switch,
 * pending payment requests, manual grants, the active-subscriber list,
 * and the one-time credit→subscription migration tool (every ৳100 of
 * balance converts to 1 month; the remainder stays as balance).
 *
 * Group 3 admin-theme conversion, 2026-12-11: shared .panel / .admin-table
 * + card-rows / .admin-chip-status / .admin-filterbar / .admin-empty;
 * all forms submit via data-live (the shell handler), with the
 * repdoc:live-applied reload listener for stale content. No inline
 * styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user-admin.php';
require_once dirname(__DIR__) . '/src/smpg.php';

$settings = repdoc_subscription_settings();
$adminId = (int) (current_user()['id'] ?? 0);

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$subFinish = static function (string $url): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        admin_live_json([
            'ok'      => $flash !== null && $type !== 'error',
            'type'       => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url'     => $url,
        ]);
    }
    redirect($url);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        $subFinish('subscriptions.php');
    }
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'settings') {
        // G2-03: empty price/months is an error (never silently 0/free);
        // bKash format checked. On error nothing is saved and the typed
        // values come back highlighted (old input, G2-10).
        $check = ua_validate_plan_settings($_POST);
        if ($check['errors'] !== []) {
            ua_old_store('sub_settings', $check['old'] + ['subscription_only' => !empty($_POST['subscription_only']) ? '1' : ''], $check['errors']);
            flash_set('error', 'কিছু ঘরে ভুল আছে — লাল চিহ্নিত ঘরগুলো ঠিক করে আবার সেভ করুন। কিছুই সেভ হয়নি।');
            $subFinish('subscriptions.php');
        }
        $saved = repdoc_subscription_save_settings([
            'bkash_number'      => $check['bkash'],
            'subscription_only' => !empty($_POST['subscription_only']),
            'plans'             => $check['plans'],
        ]);
        flash_set($saved ? 'ok' : 'error', $saved ? 'সাবস্ক্রিপশন সেটিংস সেভ হয়েছে।' : 'সেটিংস সেভ করা যায়নি — love/ ফোল্ডারের অনুমতি দেখুন।');
        $subFinish('subscriptions.php');
    }

    if ($action === 'smpg') {
        // Owner pastes SMPG_URL (bot /stores); stored only in
        // love/smpg-config.php, never echoed back.
        $res = repdoc_smpg_save_config((string) ($_POST['smpg_url'] ?? ''));
        flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
        $subFinish('subscriptions.php');
    }

    if ($action === 'decide') {
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $approve = (string) ($_POST['decision'] ?? '') === 'approve';
        $res = repdoc_subscription_request_decide($reqId, $approve, $adminId);
        flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
        $subFinish('subscriptions.php');
    }

    if ($action === 'grant' || $action === 'grant_lookup' || $action === 'grant_cancel') {
        // G2-04: recipient is verified and shown (name, email, new
        // expiry) for an explicit confirm BEFORE anything is granted.
        // JS path: grant_lookup JSON → custom confirm → grant+confirmed.
        // No-JS path: first POST stashes a pending grant in the session
        // and the page renders a confirm panel; only its confirm grants.
        if ($action === 'grant_cancel') {
            unset($_SESSION['repdoc_pending_grant']);
            flash_set('warn', 'ম্যানুয়াল গ্রান্ট বাতিল করা হয়েছে — কিছুই দেওয়া হয়নি।');
            $subFinish('subscriptions.php#grantPanel');
        }
        $confirmed = !empty($_POST['confirmed']);
        if ($confirmed && isset($_SESSION['repdoc_pending_grant']) && trim((string) ($_POST['user_ref'] ?? '')) === '') {
            $pendingGrant = $_SESSION['repdoc_pending_grant'];
            $who = (string) $pendingGrant['user_ref'];
            $months = max(1, min(120, (int) $pendingGrant['months']));
        } else {
            $who = trim((string) ($_POST['user_ref'] ?? ''));
            $months = max(1, min(120, (int) ($_POST['months'] ?? 0)));
        }
        $target = null;
        $db = repdoc_db();
        if ($db && $who !== '') {
            if (ctype_digit($who)) {
                $st = $db->prepare('SELECT id, fullname, email FROM users WHERE id = ?');
                $st->execute([(int) $who]);
            } else {
                $st = $db->prepare('SELECT id, fullname, email FROM users WHERE email = ?');
                $st->execute([$who]);
            }
            $target = $st->fetch() ?: null;
        }
        if ($who === '') {
            if ($action === 'grant_lookup') {
                admin_live_json(['ok' => false, 'message' => 'প্রাপকের ইমেইল বা আইডি লিখুন।']);
            }
            ua_old_store('grant', ['user_ref' => '', 'months' => (string) $months], ['user_ref' => 'প্রাপকের ইমেইল বা আইডি লিখুন।']);
            flash_set('error', 'প্রাপকের ইমেইল বা আইডি লিখুন।');
            $subFinish('subscriptions.php#grantPanel');
        }
        if ($target === null) {
            if ($action === 'grant_lookup') {
                admin_live_json(['ok' => false, 'message' => 'ব্যবহারকারী পাওয়া যায়নি — “' . $who . '” দিয়ে কোনো অ্যাকাউন্ট নেই। সঠিক ইমেইল বা আইডি দিন।']);
            }
            ua_old_store('grant', ['user_ref' => $who, 'months' => (string) $months], ['user_ref' => 'এই ইমেইল/আইডি দিয়ে কোনো ইউজার পাওয়া যায়নি।']);
            flash_set('error', 'ব্যবহারকারী পাওয়া যায়নি — সঠিক ইমেইল বা আইডি দিন।');
            $subFinish('subscriptions.php#grantPanel');
        }
        // Display-only preview of the stacking rule in
        // repdoc_subscription_grant() — the grant itself is unchanged.
        $currentUntil = user_subscription_until((int) $target['id']);
        $base = ($currentUntil !== null && $currentUntil > date('Y-m-d H:i:s'))
            ? new DateTimeImmutable($currentUntil) : new DateTimeImmutable('now');
        $newUntil = $base->modify('+' . $months . ' months')->format('Y-m-d H:i:s');
        $targetName = trim((string) ($target['fullname'] ?? '')) !== '' ? (string) $target['fullname'] : (string) $target['email'];
        if ($action === 'grant_lookup') {
            admin_live_json([
                'ok' => true,
                'name' => $targetName,
                'email' => (string) $target['email'],
                'months' => $months,
                'current_until' => $currentUntil ? ua_bn_date($currentUntil) : '',
                'new_until' => ua_bn_date($newUntil),
            ]);
        }
        if (!$confirmed) {
            $_SESSION['repdoc_pending_grant'] = ['user_ref' => $who, 'months' => $months];
            flash_set('warn', 'প্রাপক যাচাই করুন: ' . $targetName . ' (' . $target['email'] . ') — ' . ua_bn_num($months) . ' মাস, নতুন মেয়াদ শেষ ' . ua_bn_date($newUntil) . '। নিশ্চিত করলেই গ্রান্ট হবে।');
            $subFinish('subscriptions.php#grantPanel');
        }
        unset($_SESSION['repdoc_pending_grant']);
        $expires = repdoc_subscription_grant((int) $target['id'], $months, 0, 'manual', '', $adminId);
        flash_set($expires ? 'ok' : 'error', $expires
            ? $targetName . '-কে ' . ua_bn_num($months) . ' মাসের সাবস্ক্রিপশন দেওয়া হয়েছে। মেয়াদ শেষ: ' . ua_bn_date($expires)
            : 'গ্রান্ট করা যায়নি।');
        $subFinish('subscriptions.php');
    }

    if ($action === 'migrate') {
        $db = repdoc_db();
        $done = 0; $monthsTotal = 0; $creditTotal = 0;
        if ($db) {
            $rows = $db->query('SELECT id, balance FROM users WHERE balance >= 100')->fetchAll();
            foreach ($rows as $row) {
                $months = intdiv((int) $row['balance'], 100);
                if ($months <= 0) continue;
                $expires = repdoc_subscription_grant((int) $row['id'], $months, $months * 100, 'migration', 'balance-convert', $adminId);
                if ($expires === null) continue;
                $adj = adjust_balance((int) $row['id'], -$months * 100, 'subscription-migration', $adminId);
                if (!empty($adj['ok'])) { $done++; $monthsTotal += $months; $creditTotal += $months * 100; }
            }
        }
        flash_set('ok', 'মাইগ্রেশন শেষ: ' . ua_bn_num($done) . ' জন ব্যবহারকারীর মোট ' . ua_bn_money($creditTotal) . ' ব্যালেন্স ' . ua_bn_num($monthsTotal) . ' মাসের সাবস্ক্রিপশনে রূপান্তরিত হয়েছে। অবশিষ্ট ব্যালেন্স (১০০-র কম অংশ) অ্যাকাউন্টেই রয়ে গেছে।');
        $subFinish('subscriptions.php');
    }
}

$planRows = [];
foreach (repdoc_subscription_default_plans() as $def) {
    $planRows[] = repdoc_subscription_plan($def['key']) ?? $def;
}
$pending = repdoc_subscription_requests('pending');
$subscribers = repdoc_active_subscribers();
$migratable = 0; $migratableCredit = 0;
$db = repdoc_db();
if ($db) {
    $row = $db->query('SELECT COUNT(*) AS c, COALESCE(SUM(balance),0) AS s FROM users WHERE balance >= 100')->fetch();
    if ($row) { $migratable = (int) $row['c']; $migratableCredit = (int) $row['s']; }
}

$oldSettings = ua_old_take('sub_settings');
$oldGrant = ua_old_take('grant');
$pendingGrant = $_SESSION['repdoc_pending_grant'] ?? null;
$pendingGrantUser = null;
$pendingGrantUntil = '';
if (is_array($pendingGrant) && $db) {
    $who = (string) ($pendingGrant['user_ref'] ?? '');
    if ($who !== '') {
        if (ctype_digit($who)) {
            $st = $db->prepare('SELECT id, fullname, email FROM users WHERE id = ?');
            $st->execute([(int) $who]);
        } else {
            $st = $db->prepare('SELECT id, fullname, email FROM users WHERE email = ?');
            $st->execute([$who]);
        }
        $pendingGrantUser = $st->fetch() ?: null;
    }
    if ($pendingGrantUser) {
        $cur = user_subscription_until((int) $pendingGrantUser['id']);
        $base = ($cur !== null && $cur > date('Y-m-d H:i:s')) ? new DateTimeImmutable($cur) : new DateTimeImmutable('now');
        $pendingGrantUntil = ua_bn_date($base->modify('+' . max(1, min(120, (int) $pendingGrant['months'])) . ' months')->format('Y-m-d H:i:s'));
    }
}

admin_page_start('সাবস্ক্রিপশন', 'subscriptions.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">সিস্টেম ও ইউজার</p>
        <h1 class="admin-title">সাবস্ক্রিপশন</h1>
        <p class="admin-sub">জেনারেটরগুলো সাবস্ক্রিপশন-ভিত্তিক: প্ল্যানের দাম, বিকাশ নম্বর, পেমেন্ট অনুরোধের অনুমোদন ও মেয়াদ ব্যবস্থাপনা। টেমপ্লেট ডাউনলোড ফ্রি (অ্যাড-গেট) — সাবস্ক্রাইবারদের অ্যাড দেখতে হয় না।</p>
    </div>
</div>

<form class="panel" method="post" data-live action="subscriptions.php">
    <div class="panel-head">প্ল্যান ও পেমেন্ট সেটিংস</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="settings">
        <div class="field">
            <label for="bkash_number">বিকাশ নম্বর (পেমেন্ট নেওয়ার)</label>
            <input type="tel" id="bkash_number" name="bkash_number" value="<?= e($oldSettings['values']['bkash_number'] ?? $settings['bkash_number']) ?>" placeholder="01XXXXXXXXX" autocomplete="off" inputmode="tel"<?= ua_field_attrs($oldSettings['errors'], 'bkash_number', 'err-bkash') ?>>
            <?= ua_field_error_html($oldSettings['errors'], 'bkash_number', 'err-bkash') ?>
            <p class="admin-sub">সাবস্ক্রাইব পেইজে এই নম্বরটাই ব্যবহারকারীকে দেখানো হবে। খালি থাকলে পেইজে "নম্বর শীঘ্রই আসছে" দেখাবে।</p>
        </div>
        <?php foreach ($planRows as $p): ?>
            <?php $pk = (string) $p['key']; ?>
            <div class="field-row">
                <div class="field">
                    <label for="label_<?= e($pk) ?>">প্ল্যানের নাম (<?= e($pk) ?>)</label>
                    <input type="text" id="label_<?= e($pk) ?>" name="label_<?= e($pk) ?>" value="<?= e($oldSettings['values']['label_' . $pk] ?? $p['label']) ?>" required<?= ua_field_attrs($oldSettings['errors'], 'label_' . $pk, 'err-label-' . $pk) ?>>
                    <?= ua_field_error_html($oldSettings['errors'], 'label_' . $pk, 'err-label-' . $pk) ?>
                </div>
                <div class="field">
                    <label for="months_<?= e($pk) ?>">মেয়াদ (মাস)</label>
                    <input type="number" id="months_<?= e($pk) ?>" name="months_<?= e($pk) ?>" value="<?= e($oldSettings['values']['months_' . $pk] ?? (string) (int) $p['months']) ?>" min="1" max="120" required inputmode="numeric"<?= ua_field_attrs($oldSettings['errors'], 'months_' . $pk, 'err-months-' . $pk) ?>>
                    <?= ua_field_error_html($oldSettings['errors'], 'months_' . $pk, 'err-months-' . $pk) ?>
                </div>
                <div class="field">
                    <label for="price_<?= e($pk) ?>">দাম (৳)</label>
                    <input type="number" id="price_<?= e($pk) ?>" name="price_<?= e($pk) ?>" value="<?= e($oldSettings['values']['price_' . $pk] ?? (string) (int) $p['price']) ?>" min="0" max="100000" required inputmode="numeric"<?= ua_field_attrs($oldSettings['errors'], 'price_' . $pk, 'err-price-' . $pk) ?>>
                    <?= ua_field_error_html($oldSettings['errors'], 'price_' . $pk, 'err-price-' . $pk) ?>
                </div>
            </div>
        <?php endforeach; ?>
        <label class="field adm-switch-row">
            <span class="adm-switch"><input type="checkbox" name="subscription_only" value="1" aria-label="শুধু সাবস্ক্রিপশন মোড" <?= (isset($oldSettings['values']['subscription_only']) ? $oldSettings['values']['subscription_only'] === '1' : $settings['subscription_only']) ? 'checked' : '' ?>><span class="track"></span></span>
            <span class="adm-switch-text"><strong>শুধু সাবস্ক্রিপশন মোড</strong> — চালু থাকলে সাবস্ক্রিপশন ছাড়া জেনারেটর চলবে না, ব্যালেন্স থাকলেও না। (ব্যালেন্স মাইগ্রেশনের পরেই চালু করুন।)</span>
        </label>
        <div class="field">
            <button type="submit" class="btn btn-primary">সেভ করুন</button>
        </div>
    </div>
</form>

<form class="panel" method="post" data-live action="subscriptions.php">
    <div class="panel-head">SMPG পেমেন্ট গেটওয়ে (বিকাশ + নগদ)</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="smpg">
        <div class="field">
            <label for="smpg_url">SMPG_URL (Telegram বটে /stores থেকে কপি করুন)</label>
            <input type="password" id="smpg_url" name="smpg_url" value="" placeholder="<?= repdoc_smpg_enabled() ? 'সেট করা আছে — বদলাতে নতুনটা বসান, বন্ধ করতে খালি রেখে সেভ করুন' : 'smpg://…@….workers.dev' ?>" autocomplete="off">
            <p class="admin-sub">অবস্থা: <?= repdoc_smpg_enabled() ? '<strong>চালু</strong> — চেকআউটে বিকাশ+নগদ নম্বর SMPG থেকে আসবে, অনুমোদন Telegram বটে।' : 'বন্ধ — ম্যানুয়াল বিকাশ যাচাই চলছে।' ?> মানটা কখনো পেজে দেখানো হয় না।</p>
        </div>
        <div class="field"><button type="submit" class="btn btn-primary">SMPG সেভ করুন</button></div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">পেমেন্ট অনুরোধ — যাচাইয়ের অপেক্ষায় <span class="count"><?= ua_bn_num(count($pending)) ?>টি</span></div>
    <div class="panel-body">
        <?php if ($pending === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
                <div class="ae-title">কোনো অপেক্ষমাণ অনুরোধ নেই</div>
                <div class="ae-text">নতুন পেমেন্ট অনুরোধ এলে এখানে দেখা যাবে — অনুমোদনের আগে বিকাশে ট্রান্সাকশন আইডি মিলিয়ে নিন।</div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead><tr><th>ব্যবহারকারী</th><th>প্ল্যান</th><th>ট্রান্সাকশন আইডি</th><th>প্রেরকের নম্বর</th><th>তারিখ</th><th>অবস্থা</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($pending as $r): ?>
                        <tr>
                            <td class="admin-cell-title wrap"><span class="cell-name"><?= e((string) ($r['fullname'] ?? '')) ?></span><span class="cell-sub"><?= e((string) ($r['email'] ?? '')) ?></span></td>
                            <td data-label="প্ল্যান"><?= e((string) (repdoc_subscription_plan((string) $r['plan_key'])['label'] ?? $r['plan_key'])) ?> — <?= ua_bn_money((int) $r['price']) ?> (<?= ua_bn_num((int) $r['months']) ?> মাস)</td>
                            <td data-label="ট্রান্সাকশন আইডি"><code><?= e((string) $r['trx_id']) ?></code></td>
                            <td data-label="প্রেরকের নম্বর"><?= e((string) $r['sender_phone']) ?></td>
                            <td data-label="তারিখ"><?= ua_bn_date((string) $r['created_at'], true) ?></td>
                            <td data-label="অবস্থা"><span class="admin-chip-status is-pending">অপেক্ষমাণ</span></td>
                            <td class="admin-actions">
                                <form method="post" data-live action="subscriptions.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="decide">
                                    <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                                    <span class="admin-row-actions">
                                        <button type="submit" name="decision" value="approve" class="btn btn-primary btn-sm" data-confirm="“<?= e((string) ($r['fullname'] ?? $r['email'] ?? '')) ?>”-এর পেমেন্ট অনুরোধ অনুমোদন করবেন? <?= ua_bn_num((int) $r['months']) ?> মাসের মেয়াদ সঙ্গে সঙ্গে যোগ হয়ে যাবে।" data-confirm-ok="হ্যাঁ, অনুমোদন করুন">অনুমোদন</button>
                                        <button type="submit" name="decision" value="reject" class="btn btn-sm" data-confirm="“<?= e((string) ($r['fullname'] ?? $r['email'] ?? '')) ?>”-এর পেমেন্ট অনুরোধ বাতিল করবেন? কোনো মেয়াদ যোগ হবে না।" data-confirm-danger data-confirm-ok="হ্যাঁ, বাতিল করুন">বাতিল</button>
                                    </span>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="admin-sub">অনুমোদনের আগে বিকাশে ট্রান্সাকশন আইডি মিলিয়ে নিন। অনুমোদন হলেই মেয়াদ যোগ হয়ে যাবে (চলমান মেয়াদের ওপর স্ট্যাক হবে)।</p>
        <?php endif; ?>
    </div>
</div>

<div class="panel" id="grantPanel">
    <div class="panel-head">ম্যানুয়াল গ্রান্ট</div>
    <div class="panel-body">
        <?php if ($pendingGrantUser): ?>
            <div class="alert alert-warning" role="alert">
                প্রাপক যাচাই করুন: <strong><?= e((string) ($pendingGrantUser['fullname'] ?: $pendingGrantUser['email'])) ?></strong>
                (<?= e((string) $pendingGrantUser['email']) ?>) — <?= ua_bn_num((int) $pendingGrant['months']) ?> মাসের সাবস্ক্রিপশন,
                নতুন মেয়াদ শেষ হবে <?= e($pendingGrantUntil) ?>। নিশ্চিত না করা পর্যন্ত কিছুই দেওয়া হয়নি।
            </div>
            <div class="admin-row-actions">
                <form method="post" data-live action="subscriptions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="grant">
                    <input type="hidden" name="confirmed" value="1">
                    <button type="submit" class="btn btn-primary">হ্যাঁ, গ্রান্ট নিশ্চিত করুন</button>
                </form>
                <form method="post" data-live action="subscriptions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="grant_cancel">
                    <button type="submit" class="btn btn-secondary">বাতিল করুন</button>
                </form>
            </div>
        <?php endif; ?>
        <form method="post" data-live action="subscriptions.php" id="grantForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="grant">
            <input type="hidden" name="confirmed" value="" id="grantConfirmed">
            <div class="field-row">
                <div class="field">
                    <label for="user_ref">ব্যবহারকারীর ইমেইল বা আইডি</label>
                    <input type="text" id="user_ref" name="user_ref" value="<?= e($oldGrant['values']['user_ref'] ?? '') ?>" placeholder="email@example.com বা 42" required autocomplete="off"<?= ua_field_attrs($oldGrant['errors'], 'user_ref', 'err-user-ref') ?>>
                    <?= ua_field_error_html($oldGrant['errors'], 'user_ref', 'err-user-ref') ?>
                </div>
                <div class="field">
                    <label for="months">মেয়াদ (মাস)</label>
                    <input type="number" id="months" name="months" value="<?= e($oldGrant['values']['months'] ?? '1') ?>" min="1" max="120" required inputmode="numeric">
                </div>
            </div>
            <p class="admin-sub">গ্রান্টের আগে প্রাপকের নাম, ইমেইল ও নতুন মেয়াদ দেখিয়ে নিশ্চিত করা হবে।</p>
            <div class="field">
                <button type="submit" class="btn btn-primary">প্রাপক যাচাই করে গ্রান্ট করুন</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">সক্রিয় সাবস্ক্রাইবার <span class="count"><?= ua_bn_num(count($subscribers)) ?> জন</span></div>
    <div class="panel-body">
        <?php if ($subscribers === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">group</span></div>
                <div class="ae-title">এখনো কোনো সক্রিয় সাবস্ক্রাইবার নেই</div>
                <div class="ae-text">কাউকে সরাসরি সাবস্ক্রিপশন দিতে চাইলে ম্যানুয়াল গ্রান্ট ব্যবহার করুন।</div>
                <a class="btn btn-primary" href="#grantPanel">ম্যানুয়াল গ্রান্ট দিন</a>
            </div>
        <?php else: ?>
            <div class="admin-filterbar">
                <div class="admin-search">
                    <span class="material-icons" aria-hidden="true">search</span>
                    <input type="search" id="subsSearch" placeholder="নাম বা ইমেইল খুঁজুন…" aria-label="সাবস্ক্রাইবার খুঁজুন">
                    <button type="button" class="adm-search-clear" id="subsSearchClear" aria-label="খোঁজ মুছুন" hidden><span class="material-icons" aria-hidden="true">close</span></button>
                </div>
                <span class="admin-sub" id="subsMatchCount" role="status"></span>
            </div>
            <div class="table-wrap" id="subsWrap">
                <table class="admin-table admin-table--cards" id="subsTable">
                    <thead><tr><th>ব্যবহারকারী</th><th>ইমেইল</th><th>মেয়াদ শেষ</th><th>অবস্থা</th></tr></thead>
                    <tbody>
                    <?php foreach ($subscribers as $s): ?>
                        <tr>
                            <td class="admin-cell-title"><?= e((string) $s['fullname']) ?></td>
                            <td data-label="ইমেইল"><?= e((string) $s['email']) ?></td>
                            <td data-label="মেয়াদ শেষ"><?= ua_bn_date((string) $s['until']) ?></td>
                            <td data-label="অবস্থা"><span class="admin-chip-status is-approved">সক্রিয়</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-empty" id="subsFilterEmpty" hidden>
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">search_off</span></div>
                <div class="ae-title">কোনো সাবস্ক্রাইবার মেলেনি</div>
                <div class="ae-text">খোঁজার শব্দটি বদলে আবার চেষ্টা করুন।</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">ক্রেডিট → সাবস্ক্রিপশন মাইগ্রেশন (একবারই)</div>
    <div class="panel-body">
        <p>বর্তমানে <strong><?= ua_bn_num($migratable) ?> জন</strong> ব্যবহারকারীর ব্যালেন্স ৳১০০ বা বেশি (মোট <?= ua_bn_money($migratableCredit) ?>)। নিয়ম: প্রতি ৳১০০ = ১ মাস; ১০০-র কম অবশিষ্ট অংশ ব্যালেন্সেই থেকে যাবে। মাইগ্রেশনের পর শুধু-সাবস্ক্রিপশন মোড চালু করা নিরাপদ।</p>
        <form method="post" data-live action="subscriptions.php" data-confirm="সত্যিই <?= ua_bn_num($migratable) ?> জন ব্যবহারকারীর ব্যালেন্স (মোট <?= ua_bn_money($migratableCredit) ?>) সাবস্ক্রিপশনে রূপান্তর করবেন? এটি একবারের কাজ।" data-confirm-ok="হ্যাঁ, মাইগ্রেশন চালান">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="migrate">
            <button type="submit" class="btn btn-primary" <?= $migratable === 0 ? 'disabled' : '' ?>>মাইগ্রেশন চালান</button>
        </form>
    </div>
</div>

<script>
(function () {
    /* Subscriber search: client-side only. Rows are re-rendered from a
       cached copy, so no inline style and no [hidden] on a <tr> is needed
       (the card-row CSS would override it ≤720px). Same pattern as
       admin/seo.php. */
    var table = document.getElementById('subsTable');
    var wrap = document.getElementById('subsWrap');
    var search = document.getElementById('subsSearch');
    var empty = document.getElementById('subsFilterEmpty');
    var rows = table ? Array.prototype.slice.call(table.querySelectorAll('tbody tr')) : [];
    function applySubsFilter() {
        if (!table) return;
        var q = search ? search.value.trim().toLowerCase() : '';
        var shown = rows.filter(function (row) {
            return q === '' || row.textContent.toLowerCase().indexOf(q) !== -1;
        });
        var tbody = table.querySelector('tbody');
        if (tbody) {
            while (tbody.firstChild) tbody.removeChild(tbody.firstChild);
            shown.forEach(function (row) { tbody.appendChild(row); });
        }
        if (wrap) wrap.hidden = shown.length === 0;
        if (empty) empty.hidden = shown.length !== 0;
    }
    var matchCount = document.getElementById('subsMatchCount');
    var searchClear = document.getElementById('subsSearchClear');
    var BN = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    function bnNum(n) { return String(n).replace(/[0-9]/g, function (d) { return BN[+d]; }); }
    var baseApply = applySubsFilter;
    applySubsFilter = function () {
        baseApply();
        var q = search ? search.value.trim() : '';
        if (searchClear) searchClear.hidden = q === '';
        if (matchCount) {
            var shown = table ? table.querySelectorAll('tbody tr').length : 0;
            matchCount.textContent = q === '' ? '' : bnNum(shown) + ' জন মিলেছে';
        }
    };
    if (search) search.addEventListener('input', applySubsFilter);
    if (searchClear) searchClear.addEventListener('click', function () {
        if (search) { search.value = ''; applySubsFilter(); search.focus(); }
    });

    /* Manual grant (G2-04): look the recipient up first, show name /
       email / new expiry in the custom confirm, then submit confirmed.
       Without JS the server-side pending-grant panel does the same. */
    var grantForm = document.getElementById('grantForm');
    if (grantForm) {
        grantForm.addEventListener('submit', function (ev) {
            var confirmedField = document.getElementById('grantConfirmed');
            if (confirmedField && confirmedField.value === '1') return;
            if (!window.repdocConfirm) return; /* shell not ready: server pending-grant flow */
            ev.preventDefault();
            ev.stopImmediatePropagation();
            var ref = document.getElementById('user_ref');
            var monthsEl = document.getElementById('months');
            if (!ref || !ref.value.trim()) {
                if (ref) { ref.setAttribute('aria-invalid', 'true'); ref.focus(); }
                if (window.repdocToast) window.repdocToast('প্রাপকের ইমেইল বা আইডি লিখুন।', 'error');
                return;
            }
            var data = new FormData(grantForm);
            data.set('action', 'grant_lookup');
            fetch(grantForm.getAttribute('action') || location.pathname, {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: { 'X-Repdoc-Live': '1', 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res || !res.ok) {
                    ref.setAttribute('aria-invalid', 'true'); ref.focus();
                    if (window.repdocToast) window.repdocToast((res && res.message) || 'প্রাপক যাচাই করা যায়নি।', 'error');
                    return;
                }
                var msg = '“' + res.name + '” (' + res.email + ')-কে ' + bnNum(res.months) + ' মাসের সাবস্ক্রিপশন দেবেন?'
                    + (res.current_until ? ' বর্তমান মেয়াদ শেষ: ' + res.current_until + '।' : ' বর্তমানে কোনো সক্রিয় মেয়াদ নেই।')
                    + ' নতুন মেয়াদ শেষ হবে: ' + res.new_until + '।';
                window.repdocConfirm(msg, { okLabel: 'হ্যাঁ, গ্রান্ট করুন' }).then(function (yes) {
                    if (!yes) return;
                    if (confirmedField) confirmedField.value = '1';
                    grantForm.requestSubmit();
                });
            }).catch(function () {
                if (window.repdocToast) window.repdocToast('সংযোগে সমস্যা — প্রাপক যাচাই হয়নি, গ্রান্টও হয়নি। আবার চেষ্টা করুন।', 'error');
            });
        }, true);
    }

    /* Focus the first highlighted field after a validation error. */
    var firstInvalid = document.querySelector('[aria-invalid="true"]');
    if (firstInvalid) firstInvalid.focus({ preventScroll: false });

    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/seo.php — the shell handler itself does not
       act on res.refresh, so the page listens for repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) setTimeout(function () { location.reload(); }, 1200);
    });
})();
</script>

<?php admin_page_end(); ?>
