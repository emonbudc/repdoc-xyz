<?php
declare(strict_types=1);

/**
 * Repdoc — admin: subscriptions.
 *
 * Business model (owner decision, 2026-11-24): template files are free
 * behind a short ad gate; the form-based generators run on a
 * subscription — monthly ৳300, 6 months ৳700, 1 year ৳1000 by default.
 * Payment is manual bKash: the user submits the transaction ID on
 * public/subscribe/, the request lands here, and approving it grants
 * the months (src/subscription.php, subscription_grants ledger).
 *
 * This page: plan prices + bKash number + the subscription-only switch,
 * pending payment requests, manual grants, the active-subscriber list,
 * and the one-time credit→subscription migration tool (every ৳100 of
 * balance converts to 1 month; the remainder stays as balance).
 */

require_once __DIR__ . '/includes/layout.php';

$settings = repdoc_subscription_settings();
$adminId = (int) (current_user()['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        redirect('subscriptions.php');
    }
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'settings') {
        $plans = [];
        foreach (repdoc_subscription_default_plans() as $def) {
            $key = $def['key'];
            $label = trim((string) ($_POST['label_' . $key] ?? $def['label']));
            $months = max(1, (int) ($_POST['months_' . $key] ?? $def['months']));
            $price = max(0, (int) ($_POST['price_' . $key] ?? $def['price']));
            $plans[] = [
                'key' => $key, 'label' => $label !== '' ? $label : $def['label'], 'months' => $months, 'price' => $price,
                'tool_quota' => max(0, (int) ($_POST['tool_quota_' . $key] ?? $def['tool_quota'] ?? 0)),
                'bdris_quota' => max(0, (int) ($_POST['bdris_quota_' . $key] ?? $def['bdris_quota'] ?? 0)),
                'generator_quota' => max(0, (int) ($_POST['generator_quota_' . $key] ?? $def['generator_quota'] ?? 0)),
            ];
        }
        $saved = repdoc_subscription_save_settings([
            'bkash_number'      => trim((string) ($_POST['bkash_number'] ?? '')),
            'subscription_only' => !empty($_POST['subscription_only']),
            'plans'             => $plans,
        ]);
        flash_set($saved ? 'ok' : 'error', $saved ? 'সাবস্ক্রিপশন সেটিংস সেভ হয়েছে।' : 'সেটিংস সেভ করা যায়নি — love/ ফোল্ডারের অনুমতি দেখুন।');
        redirect('subscriptions.php');
    }

    if ($action === 'decide') {
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $approve = (string) ($_POST['decision'] ?? '') === 'approve';
        $res = repdoc_subscription_request_decide($reqId, $approve, $adminId);
        flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
        redirect('subscriptions.php');
    }

    if ($action === 'grant') {
        $who = trim((string) ($_POST['user_ref'] ?? ''));
        $months = max(1, min(120, (int) ($_POST['months'] ?? 0)));
        $price = 0;
        $planKey = '';
        $planLabel = '';
        $grantPlan = repdoc_subscription_plan(trim((string) ($_POST['grant_plan'] ?? '')));
        if ($grantPlan !== null) {
            // Plan selected: months/price/quotas come from the plan and
            // the grant carries its key, so the monthly quotas bind.
            $months = max(1, (int) $grantPlan['months']);
            $price = max(0, (int) $grantPlan['price']);
            $planKey = (string) $grantPlan['key'];
            $planLabel = (string) $grantPlan['label'];
        }
        $target = null;
        $db = repdoc_db();
        if ($db && $who !== '') {
            if (ctype_digit($who)) {
                $st = $db->prepare('SELECT id, fullname FROM users WHERE id = ?');
                $st->execute([(int) $who]);
            } else {
                $st = $db->prepare('SELECT id, fullname FROM users WHERE email = ?');
                $st->execute([$who]);
            }
            $target = $st->fetch() ?: null;
        }
        if ($target === null) {
            flash_set('error', 'ব্যবহারকারী পাওয়া যায়নি — সঠিক ইমেইল বা আইডি দিন।');
        } else {
            $expires = repdoc_subscription_grant((int) $target['id'], $months, $price, 'manual', '', $adminId, $planKey);
            flash_set($expires ? 'ok' : 'error', $expires
                ? $target['fullname'] . '-কে ' . ($planLabel !== '' ? $planLabel . ' প্ল্যানে ' : '') . $months . ' মাসের সাবস্ক্রিপশন দেওয়া হয়েছে। মেয়াদ শেষ: ' . $expires
                : 'গ্রান্ট করা যায়নি।');
        }
        redirect('subscriptions.php');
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
        flash_set('ok', "মাইগ্রেশন শেষ: {$done} জন ব্যবহারকারীর মোট ৳{$creditTotal} ব্যালেন্স {$monthsTotal} মাসের সাবস্ক্রিপশনে রূপান্তরিত হয়েছে। অবশিষ্ট ব্যালেন্স (১০০-র কম অংশ) অ্যাকাউন্টেই রয়ে গেছে।");
        redirect('subscriptions.php');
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

admin_page_start('Subscriptions', 'subscriptions.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">System &amp; Users</p>
        <h1 class="admin-title">Subscriptions</h1>
        <p class="admin-sub">জেনারেটরগুলো সাবস্ক্রিপশন-ভিত্তিক: প্ল্যানের দাম, বিকাশ নম্বর, পেমেন্ট অনুরোধের অনুমোদন ও মেয়াদ ব্যবস্থাপনা। টেমপ্লেট ডাউনলোড ফ্রি (অ্যাড-গেট) — সাবস্ক্রাইবারদের অ্যাড দেখতে হয় না।</p>
    </div>
</div>

<form class="panel" method="post" action="subscriptions.php" style="margin-bottom:16px">
    <div class="panel-head">প্ল্যান ও পেমেন্ট সেটিংস</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="settings">
        <div class="field">
            <label for="bkash_number">বিকাশ নম্বর (পেমেন্ট নেওয়ার)</label>
            <input type="text" id="bkash_number" name="bkash_number" value="<?= e($settings['bkash_number']) ?>" placeholder="01XXXXXXXXX" autocomplete="off">
            <p style="margin:6px 0 0;color:#5d6470;font-size:.85rem">সাবস্ক্রাইব পেইজে এই নম্বরটাই ব্যবহারকারীকে দেখানো হবে। খালি থাকলে পেইজে "নম্বর শীঘ্রই আসছে" দেখাবে।</p>
        </div>
        <?php foreach ($planRows as $p): ?>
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
                <div style="flex:1;min-width:90px">
                    <label>টুল কোটা/মাস (০ = আনলিমিটেড)</label>
                    <input type="number" name="tool_quota_<?= e($p['key']) ?>" value="<?= (int) ($p['tool_quota'] ?? 0) ?>" min="0" max="100000">
                </div>
                <div style="flex:1;min-width:90px">
                    <label>BDRIS কোটা/মাস (০ = আনলিমিটেড)</label>
                    <input type="number" name="bdris_quota_<?= e($p['key']) ?>" value="<?= (int) ($p['bdris_quota'] ?? 0) ?>" min="0" max="100000">
                </div>
                <div style="flex:1;min-width:90px">
                    <label>জেনারেটর কোটা/মাস (০ = আনলিমিটেড)</label>
                    <input type="number" name="generator_quota_<?= e($p['key']) ?>" value="<?= (int) ($p['generator_quota'] ?? 0) ?>" min="0" max="100000">
                </div>
            </div>
        <?php endforeach; ?>
        <label class="field adm-switch-row" style="margin-top:6px">
            <span class="adm-switch"><input type="checkbox" name="subscription_only" value="1" <?= $settings['subscription_only'] ? 'checked' : '' ?>><span class="track"></span></span>
            <span class="adm-switch-text"><strong>Subscription-only মোড</strong> — চালু থাকলে সাবস্ক্রিপশন ছাড়া জেনারেটর চলবে না, ব্যালেন্স থাকলেও না। (ব্যালেন্স মাইগ্রেশনের পরেই চালু করুন।)</span>
        </label>
        <div class="field" style="margin-top:14px">
            <button type="submit" class="btn btn-primary">সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">পেমেন্ট অনুরোধ — যাচাইয়ের অপেক্ষায় (<?= count($pending) ?>)</div>
    <div class="panel-body">
        <?php if ($pending === []): ?>
            <p style="margin:0">কোনো অপেক্ষমাণ অনুরোধ নেই।</p>
        <?php else: ?>
            <table class="data">
                <thead><tr><th>ব্যবহারকারী</th><th>প্ল্যান</th><th>ট্রান্সাকশন আইডি</th><th>প্রেরকের নম্বর</th><th>তারিখ</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $r): ?>
                    <tr>
                        <td><?= e((string) ($r['fullname'] ?? '')) ?><br><small><?= e((string) ($r['email'] ?? '')) ?></small></td>
                        <td><?= e((string) $r['plan_key']) ?> — ৳<?= (int) $r['price'] ?> (<?= (int) $r['months'] ?> মাস)</td>
                        <td><code><?= e((string) $r['trx_id']) ?></code></td>
                        <td><?= e((string) $r['sender_phone']) ?></td>
                        <td><?= e((string) $r['created_at']) ?></td>
                        <td style="white-space:nowrap">
                            <form method="post" action="subscriptions.php" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="decide">
                                <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" name="decision" value="approve" class="btn btn-primary">অনুমোদন</button>
                                <button type="submit" name="decision" value="reject" class="btn">বাতিল</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin:10px 0 0;color:#5d6470;font-size:.85rem">অনুমোদনের আগে বিকাশে ট্রান্সাকশন আইডি মিলিয়ে নিন। অনুমোদন হলেই মেয়াদ যোগ হয়ে যাবে (চলমান মেয়াদের ওপর স্ট্যাক হবে)।</p>
        <?php endif; ?>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">ম্যানুয়াল গ্রান্ট</div>
    <div class="panel-body">
        <form method="post" action="subscriptions.php" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="grant">
            <div class="field" style="flex:2;min-width:200px;margin:0">
                <label for="user_ref">ব্যবহারকারীর ইমেইল বা আইডি</label>
                <input type="text" id="user_ref" name="user_ref" placeholder="email@example.com বা 42">
            </div>
            <div class="field" style="flex:1;min-width:170px;margin:0">
                <label for="grant_plan">প্ল্যান (কোটাসহ)</label>
                <select id="grant_plan" name="grant_plan">
                    <option value="">কাস্টম — শুধু মাস (কোটা নেই)</option>
                    <?php foreach ($planRows as $p): ?>
                        <option value="<?= e($p['key']) ?>"><?= e($p['label']) ?> — <?= (int) $p['months'] ?> মাস · ৳<?= (int) $p['price'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="flex:1;min-width:110px;margin:0">
                <label for="months">মেয়াদ (মাস) — শুধু কাস্টমে</label>
                <input type="number" id="months" name="months" value="1" min="1" max="120">
            </div>
            <button type="submit" class="btn btn-primary">গ্রান্ট করুন</button>
        </form>
    </div>
</div>

<div class="panel" style="margin-bottom:16px">
    <div class="panel-head">সক্রিয় সাবস্ক্রাইবার (<?= count($subscribers) ?>)</div>
    <div class="panel-body">
        <?php if ($subscribers === []): ?>
            <p style="margin:0">এখনো কোনো সক্রিয় সাবস্ক্রাইবার নেই।</p>
        <?php else: ?>
            <table class="data">
                <thead><tr><th>ব্যবহারকারী</th><th>ইমেইল</th><th>প্ল্যান</th><th>মেয়াদ শেষ</th></tr></thead>
                <tbody>
                <?php foreach ($subscribers as $s): ?>
                    <?php $sPlan = user_current_plan((int) $s['id']); ?>
                    <tr><td><?= e((string) $s['fullname']) ?></td><td><?= e((string) $s['email']) ?></td><td><?= $sPlan !== null ? e((string) $sPlan['label']) : '—' ?></td><td><?= e((string) $s['until']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">ক্রেডিট → সাবস্ক্রিপশন মাইগ্রেশন (একবারই)</div>
    <div class="panel-body">
        <p style="margin:0 0 10px">বর্তমানে <strong><?= $migratable ?> জন</strong> ব্যবহারকারীর ব্যালেন্স ৳১০০ বা বেশি (মোট ৳<?= $migratableCredit ?>)। নিয়ম: প্রতি ৳১০০ = ১ মাস; ১০০-র কম অবশিষ্ট অংশ ব্যালেন্সেই থেকে যাবে। মাইগ্রেশনের পর Subscription-only মোড চালু করা নিরাপদ।</p>
        <form method="post" action="subscriptions.php" onsubmit="return confirm('সত্যিই সবার ব্যালেন্স রূপান্তর করবেন? এটি একবারের কাজ।');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="migrate">
            <button type="submit" class="btn btn-primary" <?= $migratable === 0 ? 'disabled' : '' ?>>মাইগ্রেশন চালান</button>
        </form>
    </div>
</div>

<?php admin_page_end(); ?>
