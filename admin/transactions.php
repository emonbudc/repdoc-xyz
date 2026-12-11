<?php
declare(strict_types=1);

/**
 * Repdoc — admin: transaction ledger.
 * Every credit, debit and tool charge, newest first.
 *
 * Group 7 admin-theme conversion, 2026-12-11: shared .admin-table +
 * card-rows / .admin-chip-status / .admin-empty; no inline styles.
 * Backend logic unchanged; the filter form is GET-only, so no
 * data-live here.
 */

require_once __DIR__ . '/includes/layout.php';

$db = repdoc_db();

$userId = (int) ($_GET['user_id'] ?? 0);
$limit  = (int) ($_GET['limit'] ?? 100);
$limit  = max(10, min(500, $limit));

$rows  = [];
$user  = null;
$total = 0;

if ($db) {
    try {
        if ($userId > 0) {
            $st = $db->prepare('SELECT id, fullname, email, balance FROM users WHERE id = ?');
            $st->execute([$userId]);
            $user = $st->fetch() ?: null;
        }

        $sql = 'SELECT t.*, u.fullname, u.email FROM transactions t
                LEFT JOIN users u ON u.id = t.user_id';
        $params = [];
        if ($userId > 0) {
            $sql .= ' WHERE t.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY t.id DESC LIMIT ' . $limit;

        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}

// Count separately, so a failure above cannot hide the table.
if ($db) {
    try {
        if ($userId > 0) {
            $st = $db->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = ?');
            $st->execute([$userId]);
            $total = (int) $st->fetchColumn();
        } else {
            $total = (int) $db->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
        }
    } catch (Throwable $e) {
        $total = count($rows);
    }
}

admin_page_start('Transactions', 'transactions.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">Logs</p>
        <h1 class="admin-title">Transaction log</h1>
        <p class="admin-sub">
            <?php if ($user): ?>
                <?= e($user['fullname'] ?: $user['email']) ?> — current balance
                <span class="balance"><?= (int) $user['balance'] ?></span> ·
                <a class="panel-link" href="transactions.php">View all transactions</a>
            <?php else: ?>
                Every balance change on the site — <?= number_format($total) ?> entries total.
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">Could not connect to the database.</div>
<?php else: ?>

<form class="filter-bar" method="get" action="transactions.php">
    <div class="field">
        <label for="user_id">User ID</label>
        <input type="number" id="user_id" name="user_id" min="0" value="<?= $userId > 0 ? (int) $userId : '' ?>" placeholder="e.g. 3">
    </div>
    <div class="field">
        <label for="limit">Max entries</label>
        <select id="limit" name="limit">
            <?php foreach ([50, 100, 200, 500] as $n): ?>
                <option value="<?= $n ?>"<?= $limit === $n ? ' selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">View</button>
</form>

<div class="panel">
    <div class="panel-head">Transactions <span class="count">Showing <?= count($rows) ?></span></div>

    <?php if (!$rows): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">receipt_long</span></div>
            <div class="ae-title">No transactions yet</div>
            <div class="ae-text">A tool priced at 0 is never charged, and admins are never charged.</div>
            <?php if ($userId > 0): ?>
                <a class="btn btn-secondary btn-sm" href="transactions.php">View all transactions</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead>
                    <tr><th>#</th><th>User</th><th>Change</th><th>Balance</th><th>Tool</th><th>Reason</th><th>By</th><th>Time</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $tx): ?>
                    <tr>
                        <td data-label="ID"><span class="cell-sub"><?= (int) $tx['id'] ?></span></td>
                        <td class="admin-cell-title">
                            <a class="cell-name" href="transactions.php?user_id=<?= (int) $tx['user_id'] ?>"><?= e($tx['fullname'] ?: ('#' . (int) $tx['user_id'])) ?></a><span class="cell-sub"><?= e((string) $tx['email']) ?></span>
                        </td>
                        <td data-label="Change" class="<?= ((int) $tx['delta']) >= 0 ? 'delta-plus' : 'delta-minus' ?>">
                            <?= ((int) $tx['delta']) >= 0 ? '+' : '' ?><?= (int) $tx['delta'] ?>
                        </td>
                        <td data-label="Balance"><span class="balance"><?= (int) $tx['balance_after'] ?></span></td>
                        <td data-label="Tool"><span class="cell-sub"><?= e((string) $tx['tool_key']) ?: '—' ?></span></td>
                        <td data-label="Reason"><?php if ((string) $tx['reason'] !== ''): ?><span class="admin-chip-status is-muted"><?= e((string) $tx['reason']) ?></span><?php else: ?>—<?php endif; ?></td>
                        <td data-label="By"><span class="cell-sub"><?= ((int) $tx['actor_id']) > 0 ? 'admin #' . (int) $tx['actor_id'] : '—' ?></span></td>
                        <td data-label="Time"><span class="cell-sub"><?= e((string) $tx['created_at']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>
<?php admin_page_end(); ?>
