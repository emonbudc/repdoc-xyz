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
 *
 * Group 3 admin-theme conversion, 2026-12-11: shared .panel / .admin-table
 * + card-rows / .admin-chip-status / .admin-filterbar / .admin-empty;
 * all forms submit via data-live (the shell handler), with the
 * repdoc:live-applied reload listener for stale content. No inline
 * styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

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
        $subFinish('subscriptions.php');
    }

    if ($action === 'decide') {
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $approve = (string) ($_POST['decision'] ?? '') === 'approve';
        $res = repdoc_subscription_request_decide($reqId, $approve, $adminId);
        flash_set($res['ok'] ? 'ok' : 'error', $res['message']);
        $subFinish('subscriptions.php');
    }

    if ($action === 'grant') {
        $who = trim((string) ($_POST['user_ref'] ?? ''));
        $months = max(1, min(120, (int) ($_POST['months'] ?? 0)));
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
            $expires = repdoc_subscription_grant((int) $target['id'], $months, 0, 'manual', '', $adminId);
            flash_set($expires ? 'ok' : 'error', $expires
                ? $target['fullname'] . '-কে ' . $months . ' মাসের সাবস্ক্রিপশন দেওয়া হয়েছে। মেয়াদ শেষ: ' . $expires
                : 'গ্রান্ট করা যায়নি।');
        }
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
        flash_set('ok', "মাইগ্রেশন শেষ: {$done} জন ব্যবহারকারীর মোট ৳{$creditTotal} ব্যালেন্স {$monthsTotal} মাসের সাবস্ক্রিপশনে রূপান্তরিত হয়েছে। অবশিষ্ট ব্যালেন্স (১০০-র কম অংশ) অ্যাকাউন্টেই রয়ে গেছে।");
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

<form class="panel" method="post" data-live action="subscriptions.php">
    <div class="panel-head">প্ল্যান ও পেমেন্ট সেটিংস</div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="settings">
        <div class="field">
            <label for="bkash_number">বিকাশ নম্বর (পেমেন্ট নেওয়ার)</label>
            <input type="text" id="bkash_number" name="bkash_number" value="<?= e($settings['bkash_number']) ?>" placeholder="01XXXXXXXXX" autocomplete="off">
            <p class="admin-sub">সাবস্ক্রাইব পেইজে এই নম্বরটাই ব্যবহারকারীকে দেখানো হবে। খালি থাকলে পেইজে "নম্বর শীঘ্রই আসছে" দেখাবে।</p>
        </div>
        <?php foreach ($planRows as $p): ?>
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
        <label class="field adm-switch-row">
            <span class="adm-switch"><input type="checkbox" name="subscription_only" value="1" <?= $settings['subscription_only'] ? 'checked' : '' ?>><span class="track"></span></span>
            <span class="adm-switch-text"><strong>Subscription-only মোড</strong> — চালু থাকলে সাবস্ক্রিপশন ছাড়া জেনারেটর চলবে না, ব্যালেন্স থাকলেও না। (ব্যালেন্স মাইগ্রেশনের পরেই চালু করুন।)</span>
        </label>
        <div class="field">
            <button type="submit" class="btn btn-primary">সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">পেমেন্ট অনুরোধ — যাচাইয়ের অপেক্ষায় <span class="count"><?= count($pending) ?>টি</span></div>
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
                            <td data-label="প্ল্যান"><?= e((string) $r['plan_key']) ?> — ৳<?= (int) $r['price'] ?> (<?= (int) $r['months'] ?> মাস)</td>
                            <td data-label="ট্রান্সাকশন আইডি"><code><?= e((string) $r['trx_id']) ?></code></td>
                            <td data-label="প্রেরকের নম্বর"><?= e((string) $r['sender_phone']) ?></td>
                            <td data-label="তারিখ"><?= e((string) $r['created_at']) ?></td>
                            <td data-label="অবস্থা"><span class="admin-chip-status is-pending">অপেক্ষমাণ</span></td>
                            <td class="admin-actions">
                                <form method="post" data-live action="subscriptions.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="decide">
                                    <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                                    <span class="admin-row-actions">
                                        <button type="submit" name="decision" value="approve" class="btn btn-primary btn-sm">অনুমোদন</button>
                                        <button type="submit" name="decision" value="reject" class="btn btn-sm">বাতিল</button>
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
        <form method="post" data-live action="subscriptions.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="grant">
            <div class="field-row">
                <div class="field">
                    <label for="user_ref">ব্যবহারকারীর ইমেইল বা আইডি</label>
                    <input type="text" id="user_ref" name="user_ref" placeholder="email@example.com বা 42">
                </div>
                <div class="field">
                    <label for="months">মেয়াদ (মাস)</label>
                    <input type="number" id="months" name="months" value="1" min="1" max="120">
                </div>
            </div>
            <div class="field">
                <button type="submit" class="btn btn-primary">গ্রান্ট করুন</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">সক্রিয় সাবস্ক্রাইবার <span class="count"><?= count($subscribers) ?> জন</span></div>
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
                </div>
            </div>
            <div class="table-wrap" id="subsWrap">
                <table class="admin-table admin-table--cards" id="subsTable">
                    <thead><tr><th>ব্যবহারকারী</th><th>ইমেইল</th><th>মেয়াদ শেষ</th><th>অবস্থা</th></tr></thead>
                    <tbody>
                    <?php foreach ($subscribers as $s): ?>
                        <tr>
                            <td class="admin-cell-title"><?= e((string) $s['fullname']) ?></td>
                            <td data-label="ইমেইল"><?= e((string) $s['email']) ?></td>
                            <td data-label="মেয়াদ শেষ"><?= e((string) $s['until']) ?></td>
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
        <p>বর্তমানে <strong><?= $migratable ?> জন</strong> ব্যবহারকারীর ব্যালেন্স ৳১০০ বা বেশি (মোট ৳<?= $migratableCredit ?>)। নিয়ম: প্রতি ৳১০০ = ১ মাস; ১০০-র কম অবশিষ্ট অংশ ব্যালেন্সেই থেকে যাবে। মাইগ্রেশনের পর Subscription-only মোড চালু করা নিরাপদ।</p>
        <form method="post" data-live action="subscriptions.php" onsubmit="return confirm('সত্যিই সবার ব্যালেন্স রূপান্তর করবেন? এটি একবারের কাজ।');">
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
    if (search) search.addEventListener('input', applySubsFilter);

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
