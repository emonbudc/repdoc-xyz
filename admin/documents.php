<?php
declare(strict_types=1);

/**
 * Repdoc — admin: document logs.
 * Every generated birth / NID / smart NID submission, newest first —
 * NID-BRN ref, DOB, photo + signature, and the full submitted info.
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch — please try again.');
        redirect('documents.php');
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
        redirect('documents.php?tool=' . rawurlencode($tool) . '&limit=' . $limit);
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
    <h1 class="admin-title">Document Logs</h1>
    <p class="admin-sub">Birth, NID &amp; Smart NID submissions — <?= number_format($total) ?> entries total. Newest first.</p>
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
    <div class="field" style="flex:0 0 auto">
        <button type="submit" class="btn btn-primary btn-sm">View</button>
    </div>
</form>

<div class="panel">
    <div class="panel-head">Submissions <span class="count">Showing <?= count($rows) ?></span></div>

    <?php if (!$rows): ?>
        <div class="empty-state-sm">No submissions yet. Entries appear here each time birth, NID or Smart NID is generated.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data adm-log-table adm-doc-table">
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
                        <td class="cell-sub"><?= (int) $row['id'] ?></td>
                        <td class="adm-inline-cell">
                            <span class="cell-name"><?= e($row['fullname'] ?: ('#' . (int) $row['user_id'])) ?></span><span class="cell-sub"><?= e((string) $row['email']) ?></span>
                        </td>
                        <td><span class="pill pill-approved"><?= e($allowedTools[$row['tool_key']] ?? $row['tool_key']) ?></span></td>
                        <td class="balance"><?= e((string) $row['ref']) ?: '—' ?></td>
                        <td class="cell-sub"><?= e((string) $row['dob']) ?: '—' ?></td>
                        <td><?= doc_file_cell($row, 'photo') ?></td>
                        <td><?= doc_file_cell($row, 'signature') ?></td>
                        <td>
                            <?php if ($info): ?>
                                <details>
                                    <summary style="cursor:pointer;color:var(--primary);font-weight:600">দেখুন (<?= count($info) ?>)</summary>
                                    <div class="cell-sub" style="max-width:280px">
                                        <?php foreach ($info as $k => $v): ?>
                                            <div><strong><?= e((string) $k) ?>:</strong> <?= e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= doc_pdf_link($row) ?></td>
                        <td>
                            <form method="post" action="documents.php?tool=<?= e($tool) ?>&amp;limit=<?= $limit ?>" onsubmit="return confirm('Delete this log entry permanently?');" style="margin:0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                        <td class="cell-sub"><?= e((string) $row['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>
<?php admin_page_end(); ?>
