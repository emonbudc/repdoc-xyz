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

        $st = $db->prepare('SELECT id, user_id, to_email, subject, status, error, ip, created_at FROM mail_log' . $whereSql . ' ORDER BY id DESC LIMIT 300');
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

admin_page_start('Sent Emails', 'emails.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">Logs</p>
        <h1 class="admin-title">Sent Emails</h1>
        <p class="admin-sub">সিস্টেমের পাঠানো সব ইমেইলের লগ — ডেলিভারি ও ব্যর্থতা একসাথে।</p>
    </div>
    <?php if ($view !== null): ?>
        <a class="btn btn-secondary" href="emails.php">Back to all emails</a>
    <?php endif; ?>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-mail"/></svg></span>
        <span class="stat-text"><span class="k">Total sent</span><span class="v"><?= number_format($total) ?></span><span class="s"><?= number_format($todayCount) ?> today</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">Delivered to mailer</span><span class="v"><?= number_format($sentCount) ?></span><span class="s">accepted by the server</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon is-bad" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-shield"/></svg></span>
        <span class="stat-text"><span class="k">Failed</span><span class="v"><?= number_format($failedCount) ?></span><span class="s">check the error column</span></span>
    </div>
</div>

<?php if ($view !== null): ?>
    <div class="panel">
        <div class="panel-head">Email details <span class="count">#<?= (int) $view['id'] ?></span></div>
        <div class="panel-body">
            <div class="adm-info-rows">
                <div class="adm-info-row"><span class="k">To</span><span class="v"><?= e($view['to_email']) ?></span></div>
                <div class="adm-info-row"><span class="k">Subject</span><span class="v"><?= e($view['subject']) ?></span></div>
                <div class="adm-info-row"><span class="k">Status</span><span class="v"><span class="admin-chip-status <?= $view['status'] === 'sent' ? 'is-approved' : 'is-revoked' ?>"><?= e(ucfirst((string) $view['status'])) ?></span></span></div>
                <div class="adm-info-row"><span class="k">Sent at</span><span class="v"><?= e(date('d M Y, h:i A', strtotime((string) $view['created_at']))) ?></span></div>
                <div class="adm-info-row"><span class="k">IP</span><span class="v"><?= e((string) ($view['ip'] ?? '—')) ?></span></div>
                <?php if (($view['error'] ?? '') !== ''): ?>
                    <div class="adm-info-row"><span class="k">Error</span><span class="v"><?= e((string) $view['error']) ?></span></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">Rendered email</div>
        <div class="panel-body">
            <?php if (trim((string) ($view['body_html'] ?? '')) !== ''): ?>
                <iframe width="100%" height="640" sandbox srcdoc="<?= e((string) $view['body_html']) ?>" title="Email preview"></iframe>
            <?php else: ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">mail</span></div>
                    <div class="ae-title">No stored body for this email</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <form class="filter-bar" method="get" action="emails.php">
        <div class="field">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Recipient or subject">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                <option value="sent"<?= $status === 'sent' ? ' selected' : '' ?>>Sent</option>
                <option value="failed"<?= $status === 'failed' ? ' selected' : '' ?>>Failed</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a class="btn btn-secondary btn-sm" href="emails.php">Reset</a>
    </form>

    <div class="panel">
        <div class="panel-head">Email log <span class="count">Showing <?= number_format(count($rows)) ?></span></div>
        <?php if (!$db): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">cloud_off</span></div>
                <div class="ae-title">Database is not available right now</div>
                <div class="ae-text">The email log cannot be read until the database is back.</div>
            </div>
        <?php elseif ($rows === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">mail</span></div>
                <div class="ae-title">No emails have been sent yet</div>
                <div class="ae-text">Emails sent by the system will appear here.</div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead>
                        <tr>
                            <th>Recipient</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Sent at</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="admin-cell-title"><span class="cell-name"><?= e($row['to_email']) ?></span></td>
                            <td class="wrap" data-label="Subject"><?= e($row['subject']) ?></td>
                            <td data-label="Status">
                                <span class="admin-chip-status <?= $row['status'] === 'sent' ? 'is-approved' : 'is-revoked' ?>"><?= e(ucfirst((string) $row['status'])) ?></span>
                                <?php if (($row['error'] ?? '') !== ''): ?>
                                    <span class="cell-sub"><?= e((string) $row['error']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Sent at"><?= e(date('d M Y, h:i A', strtotime((string) $row['created_at']))) ?></td>
                            <td class="admin-actions"><a class="btn btn-secondary btn-sm" href="emails.php?view=<?= (int) $row['id'] ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
admin_page_end();
