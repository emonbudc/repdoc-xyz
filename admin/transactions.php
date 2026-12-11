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
 *
 * UX audit unit 3 (G2-09/14/15/22/26): name/email search + pager,
 * "user not found" notice for a bad user_id, limit snapped to the
 * offered values, Bangla copy/numbers/dates/money throughout.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user-admin.php';

$db = repdoc_db();

$userId = (int) ($_GET['user_id'] ?? 0);
$q      = trim((string) ($_GET['q'] ?? ''));
$limit  = (int) ($_GET['limit'] ?? 100);
if (!in_array($limit, [50, 100, 200, 500], true)) {
    // Snap an arbitrary limit to the nearest offered value (G2-14).
    $limit = $limit <= 75 ? 50 : ($limit <= 150 ? 100 : ($limit <= 350 ? 200 : 500));
}
$page = max(1, (int) ($_GET['page'] ?? 1));

$rows  = [];
$user  = null;
$total = 0;
$userNotFound = false;

if ($db) {
    try {
        if ($userId > 0) {
            $st = $db->prepare('SELECT id, fullname, email, balance FROM users WHERE id = ?');
            $st->execute([$userId]);
            $user = $st->fetch() ?: null;
            $userNotFound = $user === null;
        }

        $where = [];
        $params = [];
        if ($userId > 0) {
            $where[] = 't.user_id = ?';
            $params[] = $userId;
        }
        if ($q !== '') {
            $where[] = '(u.fullname LIKE ? OR u.email LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like);
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $st = $db->prepare('SELECT COUNT(*) FROM transactions t LEFT JOIN users u ON u.id = t.user_id' . $whereSql);
        $st->execute($params);
        $total = (int) $st->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $limit));
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $limit;

        $st = $db->prepare(
            'SELECT t.*, u.fullname, u.email FROM transactions t
             LEFT JOIN users u ON u.id = t.user_id'
            . $whereSql . ' ORDER BY t.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
        );
        $st->execute($params);
        $rows = $st->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}
$totalPages = max(1, (int) ceil($total / $limit));

$pageUrl = static function (int $p) use ($userId, $q, $limit): string {
    $params = array_filter([
        'user_id' => $userId > 0 ? $userId : '',
        'q'       => $q,
        'limit'   => $limit !== 100 ? $limit : '',
        'page'    => $p > 1 ? $p : '',
    ], static fn($v) => $v !== '');
    return 'transactions.php' . ($params ? '?' . http_build_query($params) : '');
};

admin_page_start('লেনদেনের লেজার', 'transactions.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">লগ</p>
        <h1 class="admin-title">লেনদেনের লেজার</h1>
        <p class="admin-sub">
            <?php if ($user): ?>
                <?= e($user['fullname'] ?: $user['email']) ?> — বর্তমান ব্যালেন্স
                <span class="balance"><?= ua_bn_money((int) $user['balance']) ?></span> ·
                <a class="panel-link" href="transactions.php" data-loading>সব লেনদেন দেখুন</a>
            <?php elseif ($userNotFound): ?>
                ইউজার আইডি <?= ua_bn_num($userId) ?> পাওয়া যায়নি — আইডিটি যাচাই করে আবার দেখুন, অথবা
                <a class="panel-link" href="transactions.php" data-loading>সব লেনদেন দেখুন</a>।
            <?php else: ?>
                সাইটের সব ব্যালেন্স পরিবর্তন — মোট <?= ua_bn_num(number_format($total)) ?>টি এন্ট্রি।
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেসে সংযোগ করা যায়নি।</div>
<?php else: ?>

<?php if ($userNotFound): ?>
    <div class="alert alert-warning" role="alert">ইউজার পাওয়া যায়নি — <?= ua_bn_num($userId) ?> নম্বর আইডির কোনো ইউজার নেই। নিচে ওই আইডির পুরনো লেনদেন থাকলে তা-ই দেখানো হচ্ছে।</div>
<?php endif; ?>

<form class="filter-bar" method="get" action="transactions.php" role="search">
    <div class="field">
        <label for="tx_q">নাম বা ইমেইল দিয়ে খুঁজুন</label>
        <input type="search" id="tx_q" name="q" value="<?= e($q) ?>" placeholder="নাম বা ইমেইল…" autocomplete="off">
    </div>
    <div class="field">
        <label for="user_id">ইউজার আইডি</label>
        <input type="number" id="user_id" name="user_id" min="0" inputmode="numeric" value="<?= $userId > 0 ? (int) $userId : '' ?>" placeholder="যেমন: 3">
    </div>
    <div class="field">
        <label for="limit">প্রতি পেজে এন্ট্রি</label>
        <select id="limit" name="limit">
            <?php foreach ([50, 100, 200, 500] as $n): ?>
                <option value="<?= $n ?>"<?= $limit === $n ? ' selected' : '' ?>><?= ua_bn_num($n) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">দেখুন</button>
    <?php if ($q !== '' || $userId > 0): ?>
        <a class="btn btn-secondary btn-sm" href="transactions.php" data-loading>ফিল্টার মুছুন</a>
    <?php endif; ?>
</form>

<div class="panel">
    <div class="panel-head">লেনদেন <span class="count">মোট <?= ua_bn_num(number_format($total)) ?>টির মধ্যে <?= ua_bn_num(count($rows)) ?>টি দেখানো হচ্ছে</span></div>

    <?php if (!$rows): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">receipt_long</span></div>
            <div class="ae-title"><?= ($q !== '' || $userId > 0) ? 'কোনো লেনদেন মেলেনি' : 'এখনো কোনো লেনদেন নেই' ?></div>
            <div class="ae-text">দাম ০ টাকার টুলে কখনো চার্জ হয় না, আর অ্যাডমিনের কাছ থেকেও চার্জ নেওয়া হয় না।</div>
            <?php if ($q !== '' || $userId > 0): ?>
                <a class="btn btn-secondary btn-sm" href="transactions.php" data-loading>ফিল্টার মুছুন — সব লেনদেন দেখুন</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead>
                    <tr><th>#</th><th>ইউজার</th><th>পরিবর্তন</th><th>ব্যালেন্স</th><th>টুল</th><th>কারণ</th><th>কার দ্বারা</th><th>সময়</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $tx): ?>
                    <?php $delta = (int) $tx['delta']; ?>
                    <tr>
                        <td data-label="আইডি"><span class="cell-sub"><?= ua_bn_num((int) $tx['id']) ?></span></td>
                        <td class="admin-cell-title">
                            <a class="cell-name" href="transactions.php?user_id=<?= (int) $tx['user_id'] ?>" data-loading><?= e($tx['fullname'] ?: ('#' . ua_bn_num((int) $tx['user_id']))) ?></a><span class="cell-sub"><?= e((string) $tx['email']) ?></span>
                        </td>
                        <td data-label="পরিবর্তন" class="<?= $delta >= 0 ? 'delta-plus' : 'delta-minus' ?>">
                            <?= $delta >= 0 ? '+' : '−' ?><?= ua_bn_money(abs($delta)) ?>
                        </td>
                        <td data-label="ব্যালেন্স"><span class="balance"><?= ua_bn_money((int) $tx['balance_after']) ?></span></td>
                        <td data-label="টুল"><span class="cell-sub"><?= e((string) $tx['tool_key']) ?: '—' ?></span></td>
                        <td data-label="কারণ"><?php if ((string) $tx['reason'] !== ''): ?><span class="admin-chip-status is-muted"><?= e((string) $tx['reason']) ?></span><?php else: ?>—<?php endif; ?></td>
                        <td data-label="কার দ্বারা"><span class="cell-sub"><?= ((int) $tx['actor_id']) > 0 ? 'অ্যাডমিন #' . ua_bn_num((int) $tx['actor_id']) : '—' ?></span></td>
                        <td data-label="সময়"><span class="cell-sub"><?= ua_bn_date((string) $tx['created_at'], true) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <?php $winStart = max(1, min($page - 2, $totalPages - 4)); $winEnd = min($totalPages, $winStart + 4); ?>
            <nav class="adm-pager" aria-label="লেনদেনের পেজ">
                <span class="admin-sub">পেজ <?= ua_bn_num($page) ?> / <?= ua_bn_num($totalPages) ?></span>
                <span class="adm-pager-pages">
                    <?php if ($page <= 1): ?>
                        <span class="ub-page-btn is-disabled" aria-disabled="true">আগের</span>
                    <?php else: ?>
                        <a class="ub-page-btn" href="<?= e($pageUrl($page - 1)) ?>" data-loading>আগের</a>
                    <?php endif; ?>
                    <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
                        <a class="ub-page-btn<?= $p === $page ? ' is-active' : '' ?>" href="<?= e($pageUrl($p)) ?>" data-loading<?= $p === $page ? ' aria-current="page"' : '' ?>><?= ua_bn_num($p) ?></a>
                    <?php endfor; ?>
                    <?php if ($page >= $totalPages): ?>
                        <span class="ub-page-btn is-disabled" aria-disabled="true">পরের</span>
                    <?php else: ?>
                        <a class="ub-page-btn" href="<?= e($pageUrl($page + 1)) ?>" data-loading>পরের</a>
                    <?php endif; ?>
                </span>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php endif; ?>
<?php admin_page_end(); ?>
