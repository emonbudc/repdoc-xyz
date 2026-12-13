<?php
declare(strict_types=1);

/**
 * Repdoc — admin: sent-email log.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .admin-table +
 * card-rows / .admin-chip-status / .admin-empty / .adm-info-rows; no
 * inline styles, no own style block. Backend logic unchanged; the
 * filter form is GET-only, so no data-live here.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/grace_notice_mail.php';

/** Live (Ajax) finish for data-live forms, following admin/ad-positions.php. */
$graceFinish = static function (string $url): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        admin_live_json([
            'ok' => $flash !== null && $type !== 'error',
            'type' => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url' => $url,
        ]);
    }
    redirect($url);
};

$db = repdoc_db();

/*
 * Grace notice panel actions (2026-12-13): test mail to the current
 * admin, or send the next batch of 25 to eligible users. Idempotent —
 * already-sent users are excluded by src/grace_notice_mail.php.
 */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!$db) {
        flash_set('error', 'ডাটাবেস এখন পাওয়া যাচ্ছে না।');
        $graceFinish('emails.php');
    }
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
        $graceFinish('emails.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'grace-test') {
            $me = current_user();
            $to = trim((string) ($me['email'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                flash_set('error', 'আপনার অ্যাকাউন্টের ইমেইল পাওয়া যায়নি।');
            } elseif (repdoc_send_logged_mail(
                $to,
                '[টেস্ট] ' . repdoc_grace_notice_subject(),
                repdoc_grace_notice_html(),
                repdoc_grace_notice_text(),
                (int) ($me['id'] ?? 0)
            )) {
                flash_set('ok', 'টেস্ট ইমেইল পাঠানো হয়েছে: ' . $to);
            } else {
                flash_set('error', 'টেস্ট ইমেইল পাঠানো যায়নি — মেইল লগে ত্রুটি দেখুন।');
            }
        } elseif ($action === 'grace-send') {
            $result = repdoc_grace_notice_send_batch($db, 25);
            if ($result['sent'] === 0 && $result['failed'] === 0) {
                flash_set('ok', 'পাঠানোর মতো কেউ বাকি নেই — সবাইকে আগেই পাঠানো হয়েছে।');
            } else {
                flash_set(
                    $result['failed'] > 0 ? 'error' : 'ok',
                    'গ্রেস নোটিস পাঠানো হয়েছে: ' . $result['sent'] . ' জন'
                    . ($result['failed'] > 0 ? ', ব্যর্থ: ' . $result['failed'] . ' জন' : '')
                    . '। বাকি: ' . $result['remaining'] . ' জন'
                    . ($result['remaining'] > 0 ? ' — আবার বাটনে চাপ দিলে পরের ব্যাচ যাবে।' : '।')
                );
            }
        } else {
            flash_set('error', 'অজানা অ্যাকশন।');
        }
    } catch (Throwable $e) {
        flash_set('error', 'ইমেইল পাঠাতে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
    }
    $graceFinish('emails.php');
}

$graceCounts = ['eligible_remaining' => 0, 'already_sent' => 0];
if ($db) {
    try {
        $graceCounts = repdoc_grace_notice_counts($db);
    } catch (Throwable $e) {
        $graceCounts = ['eligible_remaining' => 0, 'already_sent' => 0];
    }
}
$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? '');
$viewId = (int) ($_GET['view'] ?? 0);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(to_email LIKE ? OR subject LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, ['sent', 'failed'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}
$whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

$rows = [];
$view = null;
$page = 1;
$pageCount = 1;
$filteredTotal = 0;
$total = 0;
$sentCount = 0;
$failedCount = 0;
$todayCount = 0;

if ($db) {
    try {
        $total = (int) $db->query('SELECT COUNT(*) FROM mail_log')->fetchColumn();
        $sentCount = (int) $db->query("SELECT COUNT(*) FROM mail_log WHERE status = 'sent'")->fetchColumn();
        $failedCount = (int) $db->query("SELECT COUNT(*) FROM mail_log WHERE status = 'failed'")->fetchColumn();
        $st = $db->prepare('SELECT COUNT(*) FROM mail_log WHERE created_at >= ?');
        $st->execute([date('Y-m-d 00:00:00')]);
        $todayCount = (int) $st->fetchColumn();

        $cst = $db->prepare('SELECT COUNT(*) FROM mail_log' . $whereSql);
        $cst->execute($params);
        $filteredTotal = (int) $cst->fetchColumn();
        $perPage = 50;
        $pageCount = max(1, (int) ceil($filteredTotal / $perPage));
        $page = max(1, min($pageCount, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * $perPage;
        $st = $db->prepare('SELECT id, user_id, to_email, subject, status, error, ip, created_at FROM mail_log' . $whereSql . " ORDER BY id DESC LIMIT $perPage OFFSET $offset");
        $st->execute($params);
        $rows = $st->fetchAll();

        if ($viewId > 0) {
            $st = $db->prepare('SELECT * FROM mail_log WHERE id = ? LIMIT 1');
            $st->execute([$viewId]);
            $view = $st->fetch() ?: null;
        }
    } catch (Throwable $e) {
        $rows = [];
    }
}

admin_page_start('পাঠানো ইমেইল', 'emails.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">লগ</p>
        <h1 class="admin-title">পাঠানো ইমেইল</h1>
        <p class="admin-sub">সিস্টেমের পাঠানো সব ইমেইলের লগ — ডেলিভারি ও ব্যর্থতা একসাথে।</p>
    </div>
    <?php if ($view !== null): ?>
        <a class="btn btn-secondary" href="emails.php">সব ইমেইলে ফিরুন</a>
    <?php endif; ?>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-mail"/></svg></span>
        <span class="stat-text"><span class="k">মোট পাঠানো</span><span class="v"><?= number_format($total) ?></span><span class="s">আজ <?= number_format($todayCount) ?>টি</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">মেইলারে পৌঁছেছে</span><span class="v"><?= number_format($sentCount) ?></span><span class="s">সার্ভার গ্রহণ করেছে</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon is-bad" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-shield"/></svg></span>
        <span class="stat-text"><span class="k">ব্যর্থ</span><span class="v"><?= number_format($failedCount) ?></span><span class="s">ত্রুটির কলাম দেখুন</span></span>
    </div>
</div>

<?php if ($view !== null): ?>
    <div class="panel">
        <div class="panel-head">ইমেইলের বিবরণ <span class="count">#<?= (int) $view['id'] ?></span></div>
        <div class="panel-body">
            <div class="adm-info-rows">
                <div class="adm-info-row"><span class="k">প্রাপক</span><span class="v"><?= e($view['to_email']) ?></span></div>
                <div class="adm-info-row"><span class="k">বিষয়</span><span class="v"><?= e($view['subject']) ?></span></div>
                <div class="adm-info-row"><span class="k">স্ট্যাটাস</span><span class="v"><span class="admin-chip-status <?= $view['status'] === 'sent' ? 'is-approved' : 'is-revoked' ?>"><?= $view['status'] === 'sent' ? 'পাঠানো' : 'ব্যর্থ' ?></span></span></div>
                <div class="adm-info-row"><span class="k">পাঠানোর সময়</span><span class="v"><?= e(date('d M Y, h:i A', strtotime((string) $view['created_at']))) ?></span></div>
                <div class="adm-info-row"><span class="k">IP</span><span class="v"><?= e((string) ($view['ip'] ?? '—')) ?></span></div>
                <?php if (($view['error'] ?? '') !== ''): ?>
                    <div class="adm-info-row"><span class="k">ত্রুটি</span><span class="v"><?= e((string) $view['error']) ?></span></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">ইমেইলের রূপ</div>
        <div class="panel-body">
            <?php if (trim((string) ($view['body_html'] ?? '')) !== ''): ?>
                <iframe width="100%" height="640" sandbox srcdoc="<?= e((string) $view['body_html']) ?>" title="ইমেইল প্রিভিউ"></iframe>
            <?php else: ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">mail</span></div>
                    <div class="ae-title">এই ইমেইলের সংরক্ষিত বডি নেই</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="panel">
        <div class="panel-head">গ্রেস নোটিস ইমেইল <span class="count">১৩ ডিসেম্বর ২০২৬</span></div>
        <div class="panel-body">
            <div class="adm-info-rows">
                <div class="adm-info-row"><span class="k">বিষয়</span><span class="v"><?= e(repdoc_grace_notice_subject()) ?></span></div>
                <div class="adm-info-row"><span class="k">প্রাপক</span><span class="v">১২ ডিসেম্বরের আগের অনুমোদিত অ্যাকাউন্ট, সক্রিয় সাবস্ক্রিপশন নেই (অ্যাডমিন বাদ)</span></div>
                <div class="adm-info-row"><span class="k">বাকি আছে</span><span class="v"><?= number_format($graceCounts['eligible_remaining']) ?> জন</span></div>
                <div class="adm-info-row"><span class="k">আগেই পাঠানো হয়েছে</span><span class="v"><?= number_format($graceCounts['already_sent']) ?> জন</span></div>
            </div>
            <p class="admin-sub">এক ক্লিকে সর্বোচ্চ ২৫ জনকে যাবে। যাকে একবার পাঠানো হয়েছে তাকে আবার যাবে না — বাকি থাকলে আবার চাপ দিন। শিডিউল অনুযায়ী আজ সকাল ১১টায় অটো-পাঠানোর ব্যবস্থাও আছে।</p>
            <div class="form-actions">
                <form method="post" action="emails.php" data-live>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="grace-test">
                    <button type="submit" class="btn btn-secondary">নিজের ইমেইলে টেস্ট পাঠান</button>
                </form>
                <form method="post" action="emails.php" data-live data-confirm="গ্রেস নোটিস ইমেইল পরের <?= e((string) min(25, $graceCounts['eligible_remaining'])) ?> জনকে পাঠাবেন?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="grace-send">
                    <button type="submit" class="btn btn-primary"<?= $graceCounts['eligible_remaining'] === 0 ? ' disabled' : '' ?>>সবাইকে পাঠান (ব্যাচে ২৫ জন)</button>
                </form>
            </div>
        </div>
    </div>

    <form class="filter-bar" method="get" action="emails.php">
        <div class="field">
            <label for="q">খুঁজুন</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="প্রাপক বা বিষয়">
        </div>
        <div class="field">
            <label for="status">স্ট্যাটাস</label>
            <select id="status" name="status">
                <option value="">সব</option>
                <option value="sent"<?= $status === 'sent' ? ' selected' : '' ?>>পাঠানো</option>
                <option value="failed"<?= $status === 'failed' ? ' selected' : '' ?>>ব্যর্থ</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">ফিল্টার</button>
        <a class="btn btn-secondary btn-sm" href="emails.php">রিসেট</a>
    </form>

    <div class="panel">
        <div class="panel-head">ইমেইল লগ <span class="count">দেখানো হচ্ছে <?= number_format(count($rows)) ?></span></div>
        <?php if (!$db): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">cloud_off</span></div>
                <div class="ae-title">ডাটাবেস এখন পাওয়া যাচ্ছে না</div>
                <div class="ae-text">ডাটাবেস ফিরে না আসা পর্যন্ত ইমেইল লগ পড়া যাবে না।</div>
            </div>
        <?php elseif ($rows === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">mail</span></div>
                <div class="ae-title">এখনো কোনো ইমেইল পাঠানো হয়নি</div>
                <div class="ae-text">সিস্টেমের পাঠানো ইমেইল এখানে দেখা যাবে।</div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead>
                        <tr>
                            <th>প্রাপক</th>
                            <th>বিষয়</th>
                            <th>স্ট্যাটাস</th>
                            <th>পাঠানোর সময়</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="admin-cell-title"><span class="cell-name"><?= e($row['to_email']) ?></span></td>
                            <td class="wrap" data-label="বিষয়"><?= e($row['subject']) ?></td>
                            <td data-label="স্ট্যাটাস">
                                <span class="admin-chip-status <?= $row['status'] === 'sent' ? 'is-approved' : 'is-revoked' ?>"><?= $row['status'] === 'sent' ? 'পাঠানো' : 'ব্যর্থ' ?></span>
                                <?php if (($row['error'] ?? '') !== ''): ?>
                                    <span class="cell-sub"><?= e((string) $row['error']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="পাঠানোর সময়"><?= e(date('d M Y, h:i A', strtotime((string) $row['created_at']))) ?></td>
                            <td class="admin-actions"><a class="btn btn-secondary btn-sm" href="emails.php?view=<?= (int) $row['id'] ?>">দেখুন</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($pageCount > 1): ?>
<nav class="admin-pager" aria-label="পেজ">
    <?php $qs = http_build_query(array_filter(['q' => $q, 'status' => $status])); ?>
    <?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="emails.php?<?= e($qs . ($qs !== '' ? '&' : '') . 'page=' . ($page - 1)) ?>">আগের</a><?php endif; ?>
    <span>পেজ <?= e(strtr((string) $page, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'])) ?> / <?= e(strtr((string) $pageCount, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'])) ?></span>
    <?php if ($page < $pageCount): ?><a class="btn btn-secondary btn-sm" href="emails.php?<?= e($qs . ($qs !== '' ? '&' : '') . 'page=' . ($page + 1)) ?>">পরের</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php
admin_page_end();
