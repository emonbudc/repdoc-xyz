<?php
declare(strict_types=1);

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

<style>
    .em-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; padding: 18px 22px; border-bottom: 1px solid var(--border-color); }
    .em-meta dt { color: var(--text-muted); font-size: .68rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .em-meta dd { margin: 4px 0 0; font-weight: 700; overflow-wrap: anywhere; }
    .em-preview { padding: 0; overflow: hidden; }
    .em-frame { display: block; width: 100%; height: 640px; border: 0; background: #fff; }
    .em-subject { max-width: 360px; overflow-wrap: anywhere; }
    .em-time { white-space: nowrap; }
    .em-error { color: var(--danger); font-size: .78rem; }
</style>

<div class="admin-page-head">
    <h1 class="admin-title">Sent Emails</h1>
    <p class="admin-sub">সিস্টেমের পাঠানো সব ইমেইলের লগ — ডেলিভারি ও ব্যর্থতা একসাথে।</p>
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
    <div class="panel" style="margin-bottom:18px">
        <div class="panel-head">Email details <span class="count">#<?= (int) $view['id'] ?></span></div>
        <dl class="em-meta">
            <div><dt>To</dt><dd><?= e($view['to_email']) ?></dd></div>
            <div><dt>Subject</dt><dd><?= e($view['subject']) ?></dd></div>
            <div><dt>Status</dt><dd><span class="pill <?= $view['status'] === 'sent' ? 'pill-pass' : 'pill-fail' ?>"><?= e(ucfirst((string) $view['status'])) ?></span></dd></div>
            <div><dt>Sent at</dt><dd><?= e(date('d M Y, h:i A', strtotime((string) $view['created_at']))) ?></dd></div>
            <div><dt>IP</dt><dd><?= e((string) ($view['ip'] ?? '—')) ?></dd></div>
            <?php if (($view['error'] ?? '') !== ''): ?>
                <div><dt>Error</dt><dd class="em-error"><?= e((string) $view['error']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </div>

    <div class="panel em-preview">
        <div class="panel-head">Rendered email</div>
        <?php if (trim((string) ($view['body_html'] ?? '')) !== ''): ?>
            <iframe class="em-frame" sandbox srcdoc="<?= e((string) $view['body_html']) ?>" title="Email preview"></iframe>
        <?php else: ?>
            <div class="empty-state-sm">No stored body for this email.</div>
        <?php endif; ?>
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
        <div class="field" style="flex:0 0 auto">
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </div>
        <div class="field" style="flex:0 0 auto">
            <a class="btn btn-secondary btn-sm" href="emails.php">Reset</a>
        </div>
    </form>

    <div class="panel">
        <div class="panel-head">Email log <span class="count">Showing <?= number_format(count($rows)) ?></span></div>
        <?php if (!$db): ?>
            <div class="empty-state-sm">Database is not available right now.</div>
        <?php elseif ($rows === []): ?>
            <div class="empty-state-sm">No emails have been sent yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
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
                            <td><strong><?= e($row['to_email']) ?></strong></td>
                            <td class="em-subject"><?= e($row['subject']) ?></td>
                            <td>
                                <span class="pill <?= $row['status'] === 'sent' ? 'pill-pass' : 'pill-fail' ?>"><?= e(ucfirst((string) $row['status'])) ?></span>
                                <?php if (($row['error'] ?? '') !== ''): ?>
                                    <span class="em-error"><?= e((string) $row['error']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="em-time"><?= e(date('d M Y, h:i A', strtotime((string) $row['created_at']))) ?></td>
                            <td><a class="btn btn-secondary btn-sm" href="emails.php?view=<?= (int) $row['id'] ?>">View</a></td>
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
