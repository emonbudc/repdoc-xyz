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

$db = repdoc_db();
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
