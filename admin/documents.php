<?php
declare(strict_types=1);

/**
 * Repdoc — admin: document logs.
 * Every generated birth / NID / smart NID submission, newest first —
 * NID-BRN ref, DOB, photo + signature, and the full submitted info.
 *
 * Group 7 admin-theme conversion, 2026-12-11: shared .admin-table +
 * card-rows / .admin-chip-status / .admin-empty / .adm-info-rows /
 * summary.adm-details-btn; the Delete form submits via data-live with
 * the repdoc:live-applied reload listener; no inline styles. Backend
 * logic, thumbnail streaming and the doc_file_cell() / doc_pdf_link()
 * behaviour from Rounds 5–6 are unchanged. The table keeps the `data`
 * class alongside .admin-table because the .doc-thumb sizing and the
 * .is-missing placeholder swap in admin-theme.css are scoped to
 * table.data — dropping it would break the thumbnails.
 */

require_once __DIR__ . '/includes/layout.php';

$db = repdoc_db();

$allowedTools = [
    'birth_generator' => 'Birth',
    'death_generator' => 'Death',
    'nid'             => 'NID',
    'smartnid'        => 'Smart NID',
    'cvmaker'         => 'CV',
];
$tool  = (string) ($_GET['tool'] ?? 'all');
if ($tool !== 'all' && !isset($allowedTools[$tool])) $tool = 'all';
$limit = (int) ($_GET['limit'] ?? 100);
$limit = max(10, min(500, $limit));

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/bad-requests.php precedent ('refresh' => true, 'url' => ...).
 * The no-JS path keeps the existing flash + redirect. flash_get()
 * consumes the flash, so it is read only on the live path.
 */
$docFinish = static function (string $url): void {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch — please try again.');
        $docFinish('documents.php');
    }

    if ((string) ($_POST['action'] ?? '') === 'delete') {
        $logId = (int) ($_POST['id'] ?? 0);
        if ($logId > 0) {
            try {
                $db->prepare('DELETE FROM document_logs WHERE id = ?')->execute([$logId]);
                flash_set('ok', 'Document log deleted.');
            } catch (Throwable $e) {
                flash_set('error', 'Could not delete the log entry.');
            }
        } else {
            flash_set('error', 'Invalid log entry.');
        }
        $docFinish('documents.php?tool=' . rawurlencode($tool) . '&limit=' . $limit);
    }
}

$rows  = [];
$total = 0;

if ($db) {
    try {
        $sql = 'SELECT d.*, u.fullname, u.email FROM document_logs d
                LEFT JOIN users u ON u.id = d.user_id';
        $params = [];
        if ($tool !== 'all') {
            $sql .= ' WHERE d.tool_key = ?';
            $params[] = $tool;
        }
        $sql .= ' ORDER BY d.id DESC LIMIT ' . $limit;

        $st = $db->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}

if ($db) {
    try {
        if ($tool !== 'all') {
            $st = $db->prepare('SELECT COUNT(*) FROM document_logs WHERE tool_key = ?');
            $st->execute([$tool]);
            $total = (int) $st->fetchColumn();
        } else {
            $total = (int) $db->query('SELECT COUNT(*) FROM document_logs')->fetchColumn();
        }
    } catch (Throwable $e) {
        $total = count($rows);
    }
}

/** Render a stored project-relative file as a thumbnail link (or — when empty). */
function doc_file_cell(array $row, string $kind): string
{
    $path = (string) ($row[$kind] ?? '');
    if ($path === '') return '—';
    // Resolve the file on disk first. The root .htaccess 301-redirects
    // every genaretor/ URL to the login-guarded tools host, so a direct
    // <img src> never reaches the file — it rendered as a blank grey box
    // (and the onerror placeholder never fired for love/ paths that
    // streamed a 404 page either). When the file exists, stream it
    // through the admin-only endpoint; when it doesn't, render the
    // placeholder tile server-side. No blank boxes either way.
    $rel = ltrim($path, '/');
    // Any root-relative stored path that resolves to a real file goes
    // through the admin streamer (which re-checks the love//genaretor/
    // sandbox itself and 404s otherwise → the onerror swap below then
    // shows the placeholder tile). Round 5: the prefix-only check here
    // kept app-submitted rows (whose stored paths don't always carry
    // the love/ prefix) from ever reaching the streamer.
    $exists = !str_contains($rel, '://') && is_file(REPDOC_ROOT . '/' . $rel);
    if (!$exists) {
        return '<span class="doc-thumb-ph doc-thumb-ph-only" aria-hidden="true"><span class="material-icons">image</span></span>';
    }
    $url = repdoc_url('admin/document-file.php?log=' . (int) $row['id'] . '&kind=' . $kind);
    return '<a href="' . e($url) . '" target="_blank" rel="noopener">'
         . '<img class="doc-thumb" src="' . e($url) . '" alt="" loading="lazy" onerror="this.classList.add(\'is-missing\')">'
         . '<span class="doc-thumb-ph" aria-hidden="true"><span class="material-icons">image</span></span>'
         . '</a>';
}

/** Re-download link: renders the logged submission again (no charge, no new log). */
function doc_pdf_link(array $row): string
{
    $map = [
        'birth_generator' => 'genaretor/birth/output.php',
        'death_generator' => 'genaretor/death/output.php',
        'nid'             => 'genaretor/nid/index.php',
        'smartnid'        => 'genaretor/smartnid/output.php',
    ];
    $tool = (string) ($row['tool_key'] ?? '');
    if (!isset($map[$tool])) return '—';
    $ver = @filemtime(dirname(__DIR__) . '/' . $map[$tool]) ?: 0;
    $url = repdoc_url($map[$tool] . '?log=' . (int) $row['id'] . '&v=' . $ver);
    return '<a class="btn btn-primary btn-sm" href="' . e($url) . '" target="_blank" rel="noopener">PDF</a>';
}

admin_page_start('Document Logs', 'documents.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">লগ</p>
        <h1 class="admin-title">ডকুমেন্ট লগ</h1>
        <p class="admin-sub">Birth, NID &amp; Smart NID submissions — <?= number_format($total) ?> entries total. Newest first.</p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">Could not connect to the database.</div>
<?php else: ?>

<form class="filter-bar" method="get" action="documents.php">
    <div class="field">
        <label for="tool">Tool</label>
        <select id="tool" name="tool">
            <option value="all"<?= $tool === 'all' ? ' selected' : '' ?>>All tools</option>
            <?php foreach ($allowedTools as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $tool === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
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
    <div class="panel-head">Submissions <span class="count">Showing <?= count($rows) ?></span></div>

    <?php if (!$rows): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">description</span></div>
            <div class="ae-title">No submissions yet</div>
            <div class="ae-text">Entries appear here each time birth, NID or Smart NID is generated.</div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data admin-table admin-table--cards adm-doc-table">
                <thead>
                    <tr><th>#</th><th>User</th><th>Tool</th><th>NID / BRN</th><th>DOB</th><th>Photo</th><th>Signature</th><th>সব তথ্য</th><th>PDF</th><th>Action</th><th>Time</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $info = [];
                    if (!empty($row['data'])) {
                        $decoded = json_decode((string) $row['data'], true);
                        if (is_array($decoded)) $info = $decoded;
                    }
                    ?>
                    <tr>
                        <td data-label="ID"><span class="cell-sub"><?= (int) $row['id'] ?></span></td>
                        <td class="admin-cell-title">
                            <span class="cell-name"><?= e($row['fullname'] ?: ('#' . (int) $row['user_id'])) ?></span><span class="cell-sub"><?= e((string) $row['email']) ?></span>
                        </td>
                        <td data-label="Tool"><span class="admin-chip-status is-muted"><?= e($allowedTools[$row['tool_key']] ?? $row['tool_key']) ?></span></td>
                        <td data-label="NID / BRN"><span class="cell-sub"><?= e((string) $row['ref']) ?: '—' ?></span></td>
                        <td data-label="DOB"><span class="cell-sub"><?= e((string) $row['dob']) ?: '—' ?></span></td>
                        <td data-label="Photo"><?= doc_file_cell($row, 'photo') ?></td>
                        <td data-label="Signature"><?= doc_file_cell($row, 'signature') ?></td>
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
                        <td data-label="PDF"><?= doc_pdf_link($row) ?></td>
                        <td class="admin-actions">
                            <span class="admin-row-actions">
                                <form method="post" action="documents.php?tool=<?= e($tool) ?>&amp;limit=<?= $limit ?>" data-live data-confirm="এই লগ এন্ট্রিটি স্থায়ীভাবে মুছে ফেলবেন?" data-confirm-danger>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </span>
                        </td>
                        <td data-label="Time"><span class="cell-sub"><?= e((string) $row['created_at']) ?></span></td>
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
