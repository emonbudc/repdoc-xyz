<?php
declare(strict_types=1);

/**
 * Repdoc — admin: prottoyon submissions.
 * All current and historical certificate types, newest first — ref, DOB and full submitted info.
 *
 * Group 7 admin-theme conversion, 2026-12-11: shared .admin-table +
 * card-rows / .admin-chip-status / .admin-empty / .adm-info-rows /
 * summary.adm-details-btn; the Revoke/Restore form submits via
 * data-live with the repdoc:live-applied reload listener; no inline
 * styles. Backend logic unchanged; the filter form is GET-only.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/genaretor/prottoyon/types.php';

$db = repdoc_db();
$types = prottoyon_all_types();
$q = trim((string) ($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 120);

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/bad-requests.php precedent ('refresh' => true, 'url' => ...).
 * The no-JS path keeps the existing flash + redirect. flash_get()
 * consumes the flash, so it is read only on the live path.
 */
$ptFinish = static function (string $url): void {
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

// Revoke / restore action.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি।');
    } else {
        $rid = (int) ($_POST['id'] ?? 0);
        $act = (string) ($_POST['act'] ?? '');
        if ($rid > 0 && in_array($act, ['revoke', 'restore'], true)) {
            try {
                $db->prepare("UPDATE document_logs SET status = ? WHERE id = ? AND tool_key LIKE 'prottoyon!_%' ESCAPE '!'")
                   ->execute([$act === 'revoke' ? 'revoked' : 'valid', $rid]);
                flash_set('ok', $act === 'revoke' ? 'সনদ বাতিল হয়েছে।' : 'সনদ পুনর্বহাল হয়েছে।');
            } catch (Throwable $e) {
                flash_set('error', 'আপডেট হয়নি।');
            }
        }
    }
    $ptFinish(repdoc_url('admin/prottoyon.php') . '?type=' . rawurlencode((string) ($_GET['type'] ?? 'all')) . ($q !== '' ? '&q=' . rawurlencode($q) : ''));
}

$type  = (string) ($_GET['type'] ?? 'all');
if ($type !== 'all' && !isset($types[$type])) $type = 'all';
$limit = (int) ($_GET['limit'] ?? 100);
$limit = max(10, min(500, $limit));

// Approved entrepreneur emails → UDC badge.
$udcEmails = [];
if ($db) {
    try {
        $udcEmails = $db->query("SELECT email FROM entrepreneur_apps WHERE status = 'approved'")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Throwable $e) {}
}

$rows  = [];
$total = 0;

if ($db) {
    try {
        $where = 'd.tool_key LIKE \'prottoyon!_%\' ESCAPE \'!\'';
        $params = [];
        if ($type !== 'all') {
            $where .= ' AND d.tool_key = ?';
            $params[] = 'prottoyon_' . $type;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where .= ' AND (d.cert_no LIKE ? OR d.ref LIKE ? OR u.fullname LIKE ? OR u.email LIKE ? OR d.data LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT d.*, u.fullname, u.email FROM document_logs d
                LEFT JOIN users u ON u.id = d.user_id
                WHERE ' . $where . ' ORDER BY d.id DESC LIMIT ' . $limit;

        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        $csql = 'SELECT COUNT(*) FROM document_logs d
                 LEFT JOIN users u ON u.id = d.user_id
                 WHERE ' . $where;
        $st = $db->prepare($csql);
        $st->execute($params);
        $total = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $db = null;
    }
}

admin_page_start('প্রত্যয়ন লগ', 'prottoyon.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">প্রত্যয়ন</p>
        <h1 class="admin-title">প্রত্যয়ন লগ</h1>
        <p class="admin-sub">বর্তমান <?= count(prottoyon_registry()) ?>টি + পুরাতন <?= count(prottoyon_legacy_types()) ?>টি টেমপ্লেট (মোট <?= count(prottoyon_all_types()) ?>টি আলাদা কী) — মোট <?= number_format($total) ?>টি জমা। নতুনগুলো আগে।</p>
    </div>
    <a class="btn btn-primary btn-sm" href="prottoyon-manager.php">ফি সেট</a>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেসে সংযোগ করা যায়নি।</div>
<?php else: ?>

<form class="filter-bar" method="get" action="prottoyon.php">
    <div class="field">
        <label for="type">প্রত্যয়ন</label>
        <select id="type" name="type">
            <option value="all"<?= $type === 'all' ? ' selected' : '' ?>>সব প্রত্যয়নের ধরন</option>
            <?php foreach ($types as $key => $t): ?>
                <option value="<?= e($key) ?>"<?= $type === $key ? ' selected' : '' ?>><?= e($t['title']) ?><?= !empty($t['legacy']) ? ' (পুরাতন)' : '' ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="q">খুঁজুন</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="নাম, সনদ নং, আবেদন আইডি, ইমেইল">
    </div>
    <div class="field">
        <label for="limit">সর্বোচ্চ এন্ট্রি</label>
        <select id="limit" name="limit">
            <?php foreach ([50, 100, 200, 500] as $n): ?>
                <option value="<?= $n ?>"<?= $limit === $n ? ' selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">দেখুন</button>
</form>

<div class="panel">
    <div class="panel-head">জমা <span class="count">দেখানো হচ্ছে <?= count($rows) ?>টি</span></div>

    <?php if (!$rows): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">verified</span></div>
            <div class="ae-title">এখনো কোনো প্রত্যয়ন জমা নেই</div>
            <div class="ae-text">প্রত্যয়ন তৈরি হলেই জমাগুলো এখানে দেখা যাবে।</div>
            <a class="btn btn-primary btn-sm" href="prottoyon-manager.php">ফি সেট</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead>
                    <tr><th>#</th><th>ব্যবহারকারী</th><th>প্রত্যয়ন</th><th>সনদ নং</th><th>স্ট্যাটাস</th><th>সব তথ্য</th><th>সময়</th><th>অ্যাকশন</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $tkey = preg_replace('/^prottoyon_/', '', (string) $row['tool_key']);
                    $info = [];
                    if (!empty($row['data'])) {
                        $decoded = json_decode((string) $row['data'], true);
                        if (is_array($decoded)) $info = $decoded;
                    }
                    $isLegacy = (int) ($info['v'] ?? 1) < 2;
                    ?>
                    <tr>
                        <td data-label="ID"><span class="cell-sub"><?= (int) $row['id'] ?></span></td>
                        <td class="admin-cell-title">
                            <span class="cell-name"><?= e($row['fullname'] ?: ('#' . (int) $row['user_id'])) ?></span>
                            <span class="cell-sub"><?= e((string) $row['email']) ?></span>
                            <?php if (in_array((string) $row['email'], $udcEmails, true)): ?>
                                <span class="admin-chip-status is-approved">UDC</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="প্রত্যয়ন">
                            <span class="admin-chip-status is-muted"><?= e($types[$tkey]['title'] ?? $row['tool_key']) ?></span>
                            <?php if ($isLegacy): ?><span class="admin-chip-status is-muted">পুরাতন</span><?php endif; ?>
                        </td>
                        <td data-label="সনদ নং"><span class="cell-sub"><?= e((string) ($row['cert_no'] ?? '')) ?: '—' ?></span></td>
                        <td data-label="স্ট্যাটাস">
                            <?php if (($row['status'] ?? 'valid') === 'revoked'): ?>
                                <span class="admin-chip-status is-revoked">বাতিল</span>
                            <?php else: ?>
                                <span class="admin-chip-status is-approved">বৈধ</span>
                            <?php endif; ?>
                        </td>
                        <td class="wrap" data-label="সব তথ্য">
                            <?php if ($info): ?>
                                <details>
                                    <summary class="adm-details-btn">দেখুন (<?= count($info) ?>)</summary>
                                    <div class="adm-info-rows">
                                        <?php foreach ($info as $k => $v): ?>
                                            <div class="adm-info-row"><span class="k"><?= e((string) $k) ?></span><span class="v"><?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></span></div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td data-label="সময়"><span class="cell-sub"><?= e((string) $row['created_at']) ?></span></td>
                        <td class="admin-actions">
                            <span class="admin-row-actions">
                                <a class="btn btn-secondary btn-sm" href="prottoyon-view.php?id=<?= (int) $row['id'] ?>" target="_blank" rel="noopener">দেখুন</a>
                                <form method="post" action="prottoyon.php?type=<?= e($type) ?>&amp;q=<?= e($q) ?>" data-live>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <input type="hidden" name="act" value="<?= ($row['status'] ?? 'valid') === 'revoked' ? 'restore' : 'revoke' ?>">
                                    <button type="submit" class="btn btn-sm <?= ($row['status'] ?? 'valid') === 'revoked' ? 'btn-secondary' : 'btn-danger' ?>" data-confirm="<?= ($row['status'] ?? 'valid') === 'revoked' ? 'সনদটি পুনর্বহাল করবেন?' : 'সনদটি বাতিল করবেন?' ?><?= !empty($row['cert_no']) ? ' (সনদ নং ' . e((string) $row['cert_no']) . ')' : '' ?>"><?= ($row['status'] ?? 'valid') === 'revoked' ? 'পুনর্বহাল' : 'বাতিল' ?></button>
                                </form>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<script>
(function () {
    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/bad-requests.php — the shell handler itself
       does not act on res.refresh, so the page listens for
       repdoc:live-applied. */
        try { var sy = sessionStorage.getItem('admScroll'); if (sy !== null) { sessionStorage.removeItem('admScroll'); window.scrollTo(0, parseInt(sy, 10) || 0); } } catch (e) {}
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            try { sessionStorage.setItem('admScroll', String(window.scrollY)); } catch (e) {}
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>

<?php admin_page_end(); ?>
