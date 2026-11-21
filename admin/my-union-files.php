<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'Session expired — please try again.', 'my-union-files.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $rel = repdoc_union_normalize_path((string) ($_POST['path'] ?? ''));

    $filesRoot = repdoc_union_files_root();
    if (!is_dir($filesRoot) && !@mkdir($filesRoot, 0755, true)) {
        repdoc_union_done('error', 'Storage folder is not writable: love/my-union/chairman/files', 'my-union-files.php');
    }

    $currentDir = repdoc_union_resolve_path($rel);
    if ($currentDir === null || !is_dir($currentDir)) {
        $rel = '';
        $currentDir = repdoc_union_resolve_path('');
    }

    $back = 'my-union-files.php' . ($rel !== '' ? '?path=' . rawurlencode($rel) : '');

    if ($action === 'upload-files') {
        $result = repdoc_union_store_uploads($_FILES['files'] ?? [], $currentDir);
        $summary = repdoc_union_upload_result($result);
        repdoc_union_done($summary['type'], $summary['message'], $back);
    }

    if ($action === 'add-program') {
        $added = repdoc_union_program_add((string) ($_POST['program'] ?? ''));
        if (!$added['ok']) {
            repdoc_union_done('error', (string) ($added['error'] ?? 'Could not add the program.'), 'my-union-files.php');
        }

        $type = 'ok';
        $message = 'Program added: ' . $added['name'];
        $files = $_FILES['files'] ?? null;
        if (is_array($files) && isset($files['name'])) {
            $first = is_array($files['name']) ? (string) ($files['name'][0] ?? '') : (string) $files['name'];
            if ($first !== '') {
                $dir = repdoc_union_program_dir((string) $added['id']);
                if ($dir !== null) {
                    $summary = repdoc_union_upload_result(repdoc_union_store_uploads($files, $dir));
                    $message .= ' · ' . $summary['message'];
                    $type = $summary['type'] === 'error' ? 'warn' : $summary['type'];
                }
            }
        }
        repdoc_union_done($type, $message, 'my-union-files.php?program=' . rawurlencode((string) $added['id']));
    }

    if ($action === 'upload-program-files') {
        $id = (string) ($_POST['program_id'] ?? '');
        $dir = repdoc_union_program_dir($id);
        if ($dir === null) {
            repdoc_union_done('error', 'Program not found.', 'my-union-files.php');
        }
        $summary = repdoc_union_upload_result(repdoc_union_store_uploads($_FILES['files'] ?? [], $dir));
        repdoc_union_done($summary['type'], $summary['message'], 'my-union-files.php?program=' . rawurlencode($id));
    }

    if ($action === 'delete-program-file') {
        $id = (string) ($_POST['program_id'] ?? '');
        $dir = repdoc_union_program_dir($id);
        $file = repdoc_union_normalize_path((string) ($_POST['file'] ?? ''));
        if ($dir === null || $file === '' || str_contains($file, '/')) {
            repdoc_union_done('error', 'File not found.', 'my-union-files.php');
        }
        $abs = realpath($dir . DIRECTORY_SEPARATOR . $file);
        if ($abs === false || !is_file($abs) || !str_starts_with($abs, $dir . DIRECTORY_SEPARATOR)) {
            repdoc_union_done('error', 'File not found.', 'my-union-files.php');
        }
        if (!@unlink($abs)) {
            repdoc_union_done('error', 'Could not delete the file.', 'my-union-files.php');
        }
        repdoc_union_done('ok', 'File deleted: ' . basename($abs), 'my-union-files.php?program=' . rawurlencode($id));
    }

    if ($action === 'delete-program') {
        $id = (string) ($_POST['program_id'] ?? '');
        $programs = repdoc_union_programs();
        $name = '';
        foreach ($programs as $program) {
            if ($program['id'] === $id) {
                $name = $program['name'];
                break;
            }
        }
        if ($name === '' || !repdoc_union_program_remove($id)) {
            repdoc_union_done('error', 'Program not found.', 'my-union-files.php');
        }
        repdoc_union_done('ok', 'Program deleted: ' . $name, 'my-union-files.php');
    }

    if ($action === 'mkdir') {
        $name = repdoc_union_safe_name((string) ($_POST['folder'] ?? ''));
        if ($name === '') {
            repdoc_union_done('error', 'Folder name is not usable.', $back);
        }
        $target = $currentDir . '/' . $name;
        if (file_exists($target)) {
            repdoc_union_done('error', 'A file or folder with that name already exists.', $back);
        }
        if (!@mkdir($target, 0755)) {
            repdoc_union_done('error', 'Could not create the folder.', $back);
        }
        repdoc_union_done('ok', 'Folder created: ' . $name, $back);
    }

    if ($action === 'delete') {
        $targetRel = repdoc_union_normalize_path((string) ($_POST['target'] ?? ''));
        $target = repdoc_union_resolve_path($targetRel);
        if ($targetRel === '' || $target === null || $target === repdoc_union_files_root()) {
            repdoc_union_done('error', 'Nothing to delete.', $back);
        }
        $wasDir = is_dir($target);
        $name = basename($target);
        if (!repdoc_union_delete_tree($target)) {
            repdoc_union_done('error', 'Could not delete: ' . $name, $back);
        }
        $parent = strpos($targetRel, '/') !== false ? substr($targetRel, 0, strrpos($targetRel, '/')) : '';
        $parentUrl = 'my-union-files.php' . ($parent !== '' ? '?path=' . rawurlencode($parent) : '');
        repdoc_union_done('ok', ($wasDir ? 'Folder deleted: ' : 'File deleted: ') . $name, $parentUrl);
    }

    redirect('my-union-files.php');
}

$path = '';
$entries = [];
$programs = [];
$currentDir = null;
$path = repdoc_union_normalize_path((string) ($_GET['path'] ?? ''));
$currentDir = repdoc_union_resolve_path($path);
if ($currentDir === null || !is_dir($currentDir)) {
    $path = '';
    $currentDir = repdoc_union_resolve_path('');
}
if ($currentDir !== null) {
    foreach ((array) @scandir($currentDir) as $item) {
        if ($item === '.' || $item === '..' || str_starts_with((string) $item, '.')) continue;
        $abs = $currentDir . DIRECTORY_SEPARATOR . $item;
        $entries[] = [
            'name'  => (string) $item,
            'dir'   => is_dir($abs),
            'size'  => is_file($abs) ? (int) filesize($abs) : 0,
            'mtime' => (int) @filemtime($abs),
        ];
    }
    usort($entries, static function (array $a, array $b): int {
        if ($a['dir'] !== $b['dir']) return $a['dir'] ? -1 : 1;
        return strcasecmp($a['name'], $b['name']);
    });
}

$programs = array_reverse(repdoc_union_programs());
foreach ($programs as &$program) {
    $program['files'] = repdoc_union_program_files((string) $program['id']);
}
unset($program);

$activeProgram = null;
$programId = repdoc_union_normalize_path((string) ($_GET['program'] ?? ''));
foreach ($programs as $program) {
    if ($program['id'] === $programId) {
        $activeProgram = $program;
        break;
    }
}

admin_page_start('My Union — Files', 'my-union-files.php');
admin_notice();
?>

<style>
    .mu-toolbar { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: flex-end; padding: 14px 22px; border-bottom: 1px dashed var(--border-color); }
    .mu-toolbar form { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; }
    .mu-toolbar label { display: grid; gap: 5px; }
    .mu-toolbar label > span { color: var(--text-muted); font-size: .66rem; font-weight: 700; letter-spacing: .03em; }
    .mu-toolbar input[type="text"] {
        min-height: 40px; width: 180px; padding: 8px 11px;
        border: 1px solid var(--border-color); border-radius: 8px;
        background: #fff; color: var(--text-primary); font: inherit; font-size: .84rem;
    }
    .mu-toolbar input[type="file"] { font-size: .74rem; max-width: 230px; }
    .mu-crumb { padding: 12px 22px 0; font-size: .8rem; color: var(--text-muted); }
    .mu-crumb a { color: var(--a-sky-deep); font-weight: 700; }
    .mu-crumb span { margin: 0 6px; opacity: .6; }
    .mu-row-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .mu-row-actions form { display: inline-flex; }
    .mu-folder { font-weight: 700; }
    .mu-folder .icon, .mu-file .icon { width: 15px; height: 15px; vertical-align: -2px; margin-right: 6px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .mu-folder { color: var(--a-sky-deep); }

    .mu-folders { display: grid; gap: 8px; padding: 14px 22px 18px; }
    .mu-folder-card {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--border-color); border-radius: 12px;
        background: var(--a-sky); color: var(--a-ink);
    }
    .mu-folder-card:hover { border-color: var(--a-sky-deep); background: #DDF0FA; text-decoration: none; }
    .mu-folder-icon {
        width: 38px; height: 38px; flex: 0 0 auto;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 10px; background: #fff; color: var(--a-sky-deep);
    }
    .mu-folder-icon .icon { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .mu-folder-text { display: grid; gap: 2px; min-width: 0; }
    .mu-folder-name { font-size: .92rem; font-weight: 800; overflow-wrap: anywhere; }
    .mu-folder-meta { color: var(--text-muted); font-size: .72rem; font-weight: 600; }
    .mu-folder-open { margin-inline-start: auto; font-size: .72rem; font-weight: 800; color: var(--a-sky-deep); }
    .mu-program-files { margin-top: 10px; }
</style>

<div class="admin-page-head">
    <h1 class="admin-title">My Union — Files</h1>
</div>

<div id="muFiles">
    <div class="panel" style="margin-bottom:16px">
        <div class="panel-head">
            Programs
            <span class="count"><?= number_format(count($programs)) ?> programs</span>
        </div>

        <?php if ($activeProgram === null): ?>
            <div class="mu-toolbar">
                <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add-program">
                    <label>
                        <span>Program name</span>
                        <input type="text" name="program" maxlength="120" placeholder="Program name" required>
                    </label>
                    <label>
                        <span>Related files — any type except php, py, bin</span>
                        <input type="file" name="files[]" multiple>
                    </label>
                    <button type="submit" class="btn btn-primary">Add program</button>
                </form>
            </div>

            <?php if ($programs === []): ?>
                <div class="empty-state-sm" style="padding:18px 22px">No programs yet — add the first one above.</div>
            <?php else: ?>
                <div class="mu-folders">
                    <?php foreach ($programs as $program): ?>
                        <a class="mu-folder-card" data-mu-nav href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>">
                            <span class="mu-folder-icon">
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-layout"/></svg>
                            </span>
                            <span class="mu-folder-text">
                                <span class="mu-folder-name"><?= e($program['name']) ?></span>
                                <span class="mu-folder-meta">
                                    <?= number_format(count($program['files'])) ?> file<?= count($program['files']) === 1 ? '' : 's' ?>
                                    <?php if ((int) $program['created'] > 0): ?> · created <?= e(date('d-m-Y', (int) $program['created'])) ?><?php endif; ?>
                                </span>
                            </span>
                            <span class="mu-folder-open">Open</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="mu-crumb">
                <a data-mu-nav href="my-union-files.php">Programs</a>
                <span aria-hidden="true">/</span>
                <strong><?= e($activeProgram['name']) ?></strong>
            </div>

            <div class="mu-toolbar">
                <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-program-files">
                    <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                    <label>
                        <span>Add files — any type except php, py, bin</span>
                        <input type="file" name="files[]" multiple required>
                    </label>
                    <button type="submit" class="btn btn-primary">Upload files</button>
                </form>
                <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete this program and all its files?')" style="margin-inline-start:auto">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete-program">
                    <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                    <button type="submit" class="btn btn-danger">Delete program</button>
                </form>
            </div>

            <?php if ($activeProgram['files'] !== []): ?>
                <div class="table-wrap mu-program-files">
                    <table class="data">
                        <thead><tr><th>File</th><th>Size</th><th>Modified</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($activeProgram['files'] as $file): ?>
                            <tr>
                                <td>
                                    <span class="mu-file">
                                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg><?= e($file['name']) ?>
                                    </span>
                                </td>
                                <td class="balance"><?= e(repdoc_union_human_size($file['size'])) ?></td>
                                <td class="cell-sub"><?= $file['mtime'] > 0 ? e(date('d-m-Y H:i', $file['mtime'])) : '—' ?></td>
                                <td>
                                    <div class="mu-row-actions">
                                        <a class="btn btn-secondary btn-sm" href="my-union-file.php?kind=program&amp;id=<?= e(rawurlencode($activeProgram['id'])) ?>&amp;file=<?= e(rawurlencode($file['name'])) ?>">Download</a>
                                        <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete this file?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete-program-file">
                                            <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                                            <input type="hidden" name="file" value="<?= e($file['name']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state-sm" style="padding:18px 22px">No files in this program yet — upload the first files above.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-head">
            Files
            <span class="count"><?= number_format(count($entries)) ?> items</span>
        </div>

        <div class="mu-toolbar">
            <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload-files">
                <input type="hidden" name="path" value="<?= e($path) ?>">
                <label>
                    <span>Upload files — any type except php, py, bin</span>
                    <input type="file" name="files[]" multiple required>
                </label>
                <button type="submit" class="btn btn-primary">Upload</button>
            </form>

            <form method="post" data-live action="my-union-files.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mkdir">
                <input type="hidden" name="path" value="<?= e($path) ?>">
                <label>
                    <span>New folder</span>
                    <input type="text" name="folder" maxlength="120" placeholder="Folder name" required>
                </label>
                <button type="submit" class="btn btn-secondary">Create folder</button>
            </form>
        </div>

        <div class="mu-crumb">
            <a data-mu-nav href="my-union-files.php">Files</a>
            <?php
            $crumbParts = $path === '' ? [] : explode('/', $path);
            $crumbRel = '';
            foreach ($crumbParts as $crumb):
                $crumbRel = $crumbRel === '' ? $crumb : $crumbRel . '/' . $crumb;
            ?>
                <span aria-hidden="true">/</span>
                <a data-mu-nav href="my-union-files.php?path=<?= e(rawurlencode($crumbRel)) ?>"><?= e($crumb) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($entries === []): ?>
            <div class="empty-state-sm" style="padding:18px 22px">No files or folders here yet.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Name</th><th>Type</th><th>Size</th><th>Modified</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($entries as $entry):
                        $entryRel = $path === '' ? $entry['name'] : $path . '/' . $entry['name'];
                    ?>
                        <tr>
                            <td>
                                <?php if ($entry['dir']): ?>
                                    <a class="mu-folder" data-mu-nav href="my-union-files.php?path=<?= e(rawurlencode($entryRel)) ?>">
                                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-layout"/></svg><?= e($entry['name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="mu-file">
                                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg><?= e($entry['name']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="cell-sub"><?= $entry['dir'] ? 'Folder' : e(strtoupper((string) pathinfo($entry['name'], PATHINFO_EXTENSION)) ?: 'File') ?></td>
                            <td class="balance"><?= $entry['dir'] ? '—' : e(repdoc_union_human_size($entry['size'])) ?></td>
                            <td class="cell-sub"><?= $entry['mtime'] > 0 ? e(date('d-m-Y H:i', $entry['mtime'])) : '—' ?></td>
                            <td>
                                <div class="mu-row-actions">
                                    <?php if (!$entry['dir']): ?>
                                        <a class="btn btn-secondary btn-sm" href="my-union-file.php?path=<?= e(rawurlencode($entryRel)) ?>">Download</a>
                                    <?php endif; ?>
                                    <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete <?= $entry['dir'] ? 'this folder and everything inside it' : 'this file' ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="path" value="<?= e($path) ?>">
                                        <input type="hidden" name="target" value="<?= e($entryRel) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var host = document.getElementById('muFiles');
    if (!host) return;
    var busy = false;

    function load(url, push) {
        if (busy) return;
        busy = true;
        host.classList.add('is-busy');
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('muFiles');
                if (!next) { location.href = url; return; }
                host.innerHTML = next.innerHTML;
                if (push) history.pushState({ mu: url }, '', url);
            })
            .catch(function () { location.href = url; })
            .finally(function () {
                busy = false;
                host.classList.remove('is-busy');
            });
    }

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh && res.url) load(res.url, true);
    });

    host.addEventListener('click', function (ev) {
        if (ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
        var link = ev.target.closest('a[data-mu-nav]');
        if (!link) return;
        ev.preventDefault();
        load(link.href, true);
    });

    window.addEventListener('popstate', function () {
        load(location.pathname + location.search, false);
    });
})();
</script>

<?php
admin_page_end();
