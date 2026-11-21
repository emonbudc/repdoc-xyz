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

    if ($action === 'delete-many') {
        $targets = $_POST['targets'] ?? [];
        if (!is_array($targets)) $targets = [];
        $doneCount = 0;
        $failed = 0;
        foreach ($targets as $item) {
            $targetRel = repdoc_union_normalize_path((string) $item);
            $target = repdoc_union_resolve_path($targetRel);
            if ($targetRel === '' || $target === null || $target === repdoc_union_files_root() || !file_exists($target)) {
                $failed++;
                continue;
            }
            if (repdoc_union_delete_tree($target)) {
                $doneCount++;
            } else {
                $failed++;
            }
        }
        $message = $doneCount . ' item' . ($doneCount === 1 ? '' : 's') . ' deleted';
        if ($failed > 0) $message .= ' · ' . $failed . ' failed';
        repdoc_union_done($failed > 0 ? 'warn' : 'ok', $message, $back);
    }

    if ($action === 'move') {
        $targetRel = repdoc_union_normalize_path((string) ($_POST['target'] ?? ''));
        $destRel = repdoc_union_normalize_path((string) ($_POST['dest'] ?? ''));
        $source = repdoc_union_resolve_path($targetRel);
        $destDir = repdoc_union_resolve_path($destRel);
        if ($targetRel === '' || $source === null || !file_exists($source) || $source === repdoc_union_files_root()) {
            repdoc_union_done('error', 'Item not found.', $back);
        }
        if ($destDir === null || !is_dir($destDir)) {
            repdoc_union_done('error', 'Destination folder not found.', $back);
        }
        $sourceReal = realpath($source);
        $destReal = realpath($destDir);
        if ($sourceReal === false || $destReal === false) {
            repdoc_union_done('error', 'Could not resolve the paths.', $back);
        }
        if (is_dir($sourceReal) && ($destReal === $sourceReal || str_starts_with($destReal . DIRECTORY_SEPARATOR, $sourceReal . DIRECTORY_SEPARATOR))) {
            repdoc_union_done('error', 'Cannot move a folder into itself.', $back);
        }
        $targetAbs = $destDir . DIRECTORY_SEPARATOR . basename($source);
        if (file_exists($targetAbs)) {
            repdoc_union_done('error', 'Destination already has an item named ' . basename($source) . '.', $back);
        }
        if (!@rename($source, $targetAbs)) {
            repdoc_union_done('error', 'Could not move: ' . basename($source), $back);
        }
        repdoc_union_done('ok', 'Moved: ' . basename($source), $back);
    }

    redirect('my-union-files.php');
}

$path = repdoc_union_normalize_path((string) ($_GET['path'] ?? ''));
$currentDir = repdoc_union_resolve_path($path);
if ($currentDir === null || !is_dir($currentDir)) {
    $path = '';
    $currentDir = repdoc_union_resolve_path('');
}

$entries = [];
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

$folderOptions = ['' => 'Files (root)'];
$filesRoot = repdoc_union_files_root();
if (is_dir($filesRoot)) {
    try {
        $dirIterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($filesRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($dirIterator as $dirInfo) {
            if (!$dirInfo->isDir()) continue;
            $abs = str_replace('\\', '/', $dirInfo->getPathname());
            $relDir = ltrim(substr($abs, strlen(str_replace('\\', '/', $filesRoot))), '/');
            if ($relDir !== '') $folderOptions[$relDir] = $relDir;
        }
    } catch (Throwable $e) {
    }
}

$crumbNow = $activeProgram !== null ? $activeProgram['name'] : ($path !== '' ? basename($path) : 'PROGRAMS');

function muf_icon(string $name, string $class = 'muf-svg'): string
{
    $icons = [
        'folder'      => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'folder-plus' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><line x1="12" y1="11" x2="12" y2="17"/><line x1="9" y1="14" x2="15" y2="14"/>',
        'file'        => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'grid'        => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'list'        => '<line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1.2" fill="currentColor" stroke="none"/><circle cx="4.5" cy="12" r="1.2" fill="currentColor" stroke="none"/><circle cx="4.5" cy="18" r="1.2" fill="currentColor" stroke="none"/>',
        'plus'        => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'cloud'       => '<path d="M16 16l-4-4-4 4"/><path d="M12 12v9"/><path d="M20.4 17.5A5 5 0 0 0 18 8.2 7 7 0 0 0 4.3 10.5 4 4 0 0 0 5 18.5h1"/>',
        'calendar'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'home'        => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        'chevron'     => '<polyline points="9 6 15 12 9 18"/>',
        'external'    => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'dots'        => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'trash'       => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'move'        => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9.5 13 12 10.5 14.5 13"/><line x1="12" y1="10.5" x2="12" y2="17"/>',
        'download'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'check'       => '<circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/>',
        'arrow'       => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="13 6 19 12 13 18"/>',
    ];
    if (!isset($icons[$name])) return '';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true">' . $icons[$name] . '</svg>';
}

admin_page_start('My Union — Files', 'my-union-files.php');
admin_notice();
?>

<style>
    .muf-page {
        margin: -24px -24px 0;
        padding: 26px 24px 48px;
        min-height: calc(100vh - 60px);
        background:
            radial-gradient(900px 420px at 8% 0%, #dbeafe 0%, rgba(219, 234, 254, 0) 62%),
            radial-gradient(760px 420px at 92% 6%, #ccfbf1 0%, rgba(204, 251, 241, 0) 58%),
            linear-gradient(180deg, #eef6ff 0%, #f6fbff 46%, #f8fafc 100%);
        color: #0b1b3f;
        font-family: Inter, Roboto, "Noto Sans Bengali", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }
    .muf-page *, .muf-page *::before, .muf-page *::after { box-sizing: border-box; }
    .muf-svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; flex: 0 0 auto; }
    .muf-head { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; margin: 4px 0 26px; }
    .muf-head-icon { width: 64px; height: 64px; border-radius: 18px; display: grid; place-items: center; color: #fff; background: linear-gradient(150deg, #3b82f6, #1d4ed8); box-shadow: 0 12px 24px rgba(37, 99, 235, .32); }
    .muf-head-icon .muf-svg { width: 32px; height: 32px; }
    .muf-head-text { min-width: 0; }
    .muf-head-text h1 { margin: 0; font-size: clamp(1.55rem, 2.6vw, 2.1rem); font-weight: 800; letter-spacing: -.025em; }
    .muf-head-text p { margin: 3px 0 0; color: #4b5b76; font-size: .98rem; font-weight: 500; }
    .muf-crumb-pill { margin-inline-start: auto; display: inline-flex; align-items: center; gap: 10px; padding: 13px 22px; border-radius: 999px; background: #fff; box-shadow: 0 10px 24px rgba(15, 40, 80, .09); font-size: .92rem; font-weight: 700; }
    .muf-crumb-pill a { color: #0b1b3f; text-decoration: none; }
    .muf-crumb-pill a:hover { color: #0b4fd6; }
    .muf-crumb-pill .muf-svg { width: 18px; height: 18px; color: #1d6ef5; }
    .muf-crumb-pill .muf-sep { color: #94a3b8; display: inline-flex; }
    .muf-crumb-pill .muf-now { text-transform: uppercase; font-size: .8rem; letter-spacing: .04em; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .muf-card { background: #fff; border-radius: 24px; box-shadow: 0 20px 44px rgba(15, 40, 80, .08); padding: 22px 26px; margin-bottom: 22px; }
    .muf-tabs { display: inline-flex; gap: 6px; padding: 6px; border-radius: 16px; background: #f1f5fb; margin-bottom: 20px; }
    .muf-tab { display: inline-flex; align-items: center; gap: 10px; border: 0; background: none; border-radius: 12px; padding: 14px 26px; font: inherit; font-size: 1rem; font-weight: 700; color: #0b1b3f; cursor: pointer; }
    .muf-tab .muf-svg { width: 19px; height: 19px; }
    .muf-tab.is-active { color: #fff; background: linear-gradient(135deg, #1d6ef5, #0b4fd6); box-shadow: 0 10px 20px rgba(29, 110, 245, .32); }
    .muf-tab:not(.is-active):hover { background: #e7eef9; }
    .muf-addform { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(280px, 1.35fr) auto; gap: 20px; align-items: end; }
    .muf-field { display: grid; gap: 9px; min-width: 0; }
    .muf-field > label, .muf-tool-label { color: #0b1b3f; font-size: .95rem; font-weight: 800; }
    .muf-input, .muf-select {
        width: 100%; height: 56px; padding: 0 18px;
        border: 1.5px solid #dfe8f5; border-radius: 13px;
        background: #fff; color: #0b1b3f; font: inherit; font-size: .95rem;
        outline: none; transition: border-color .15s ease, box-shadow .15s ease;
    }
    .muf-input::placeholder { color: #94a3b8; }
    .muf-input:focus, .muf-select:focus { border-color: #1d6ef5; box-shadow: 0 0 0 4px rgba(29, 110, 245, .12); }
    .muf-filepick {
        position: relative; display: flex; align-items: center; gap: 12px;
        min-height: 56px; padding: 8px 10px;
        border: 1.5px solid #dfe8f5; border-radius: 13px; background: #fff;
        cursor: pointer; overflow: hidden;
    }
    .muf-filepick:hover { border-color: #bcd3f5; }
    .muf-file-input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .muf-filepick-btn { flex: 0 0 auto; padding: 10px 16px; border-radius: 9px; background: #eef2f8; color: #1e293b; font-size: .9rem; font-weight: 700; }
    .muf-filepick-name { color: #64748b; font-size: .9rem; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .muf-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 13px; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; white-space: nowrap; }
    .muf-btn-primary { height: 56px; padding: 0 30px; color: #fff; font-size: 1rem; background: linear-gradient(135deg, #1d6ef5, #0b4fd6); box-shadow: 0 12px 24px rgba(29, 110, 245, .3); }
    .muf-btn-primary:hover { filter: brightness(1.04); }
    .muf-btn-outline { height: 56px; padding: 0 24px; border: 1.5px solid #cfdcf0; background: #fff; color: #0b1b3f; font-size: .96rem; }
    .muf-btn-outline:hover { border-color: #1d6ef5; color: #0b4fd6; }
    .muf-btn-ghost { height: 46px; padding: 0 18px; border: 1.5px solid #e2e8f0; background: #fff; color: #334155; font-size: .9rem; }
    .muf-card-head { display: flex; align-items: center; gap: 14px; margin-bottom: 18px; }
    .muf-tile { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; flex: 0 0 auto; }
    .muf-tile .muf-svg { width: 24px; height: 24px; }
    .muf-tile-cyan { background: #cffafe; color: #0891b2; }
    .muf-tile-purple { background: #f3e8ff; color: #8b5cf6; }
    .muf-tile-blue { background: #dbeafe; color: #1d6ef5; }
    .muf-card-title { margin: 0; font-size: 1.4rem; font-weight: 800; letter-spacing: -.02em; }
    .muf-card-title span { color: #1d6ef5; font-weight: 800; }
    .muf-viewall { margin-inline-start: auto; display: inline-flex; align-items: center; gap: 8px; border: 0; background: none; color: #1d6ef5; font: inherit; font-size: .95rem; font-weight: 800; cursor: pointer; text-decoration: none; }
    .muf-viewall .muf-svg { width: 18px; height: 18px; }
    .muf-newfolder { margin-inline-start: auto; display: inline-flex; align-items: center; gap: 8px; border: 0; background: none; color: #1d6ef5; font: inherit; font-size: .95rem; font-weight: 800; cursor: pointer; }
    .muf-newfolder .muf-svg { width: 20px; height: 20px; }
    .muf-prog { display: flex; align-items: center; gap: 16px; padding: 16px 18px; margin-bottom: 12px; border: 1px solid #e6eefc; border-radius: 16px; background: #f2f6ff; }
    .muf-prog:last-child { margin-bottom: 0; }
    .muf-prog-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; background: #fff; color: #2f7bf6; box-shadow: 0 6px 12px rgba(37, 99, 235, .12); flex: 0 0 auto; }
    .muf-prog-icon .muf-svg { width: 24px; height: 24px; }
    .muf-prog-body { min-width: 0; }
    .muf-prog-name { margin: 0; font-size: 1.02rem; font-weight: 800; overflow-wrap: anywhere; }
    .muf-prog-meta { display: flex; align-items: center; gap: 8px; margin-top: 4px; color: #64748b; font-size: .85rem; font-weight: 600; }
    .muf-prog-meta .muf-svg { width: 16px; height: 16px; }
    .muf-prog-actions { margin-inline-start: auto; display: flex; align-items: center; gap: 10px; }
    .muf-open { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 22px; border: 1.5px solid #bfd4f7; border-radius: 999px; background: #fff; color: #0b4fd6; font-size: .92rem; font-weight: 700; text-decoration: none; }
    .muf-open:hover { background: #eef4ff; }
    .muf-open .muf-svg { width: 17px; height: 17px; }
    .muf-kebab { width: 40px; height: 40px; display: grid; place-items: center; border: 0; border-radius: 10px; background: none; color: #334155; cursor: pointer; }
    .muf-kebab:hover { background: #e6eefc; }
    .muf-kebab .muf-svg { width: 20px; height: 20px; }
    .muf-menu-wrap { position: relative; display: inline-flex; }
    .muf-menu { position: fixed; z-index: 600; min-width: 216px; padding: 8px; border-radius: 14px; background: #fff; box-shadow: 0 22px 48px rgba(15, 23, 42, .2); display: grid; gap: 2px; }
    .muf-menu[hidden] { display: none; }
    .muf-menu form { margin: 0; }
    .muf-menu-item { display: flex; align-items: center; gap: 12px; width: 100%; padding: 11px 14px; border: 0; border-radius: 10px; background: none; color: #0f172a; font: inherit; font-size: .92rem; font-weight: 600; text-align: start; text-decoration: none; cursor: pointer; }
    .muf-menu-item:hover { background: #f1f5fb; }
    .muf-menu-item.is-danger { color: #dc2626; }
    .muf-menu-item.is-danger:hover { background: #fef2f2; }
    .muf-menu-item.is-disabled { color: #94a3b8; cursor: default; }
    .muf-menu-item .muf-svg { width: 18px; height: 18px; }
    .muf-toolbar { display: grid; grid-template-columns: minmax(250px, 1.2fr) auto minmax(200px, .85fr) auto; gap: 16px; align-items: end; padding-bottom: 18px; border-bottom: 1px solid #eef2f7; }
    .muf-upgroup { display: grid; gap: 9px; min-width: 0; }
    .muf-bulk { display: none; align-items: center; gap: 14px; padding: 12px 16px; margin-bottom: 12px; border-radius: 12px; background: #eef4ff; color: #0b1b3f; font-size: .9rem; font-weight: 700; }
    .muf-files-card.is-selecting .muf-bulk { display: flex; }
    .muf-bulk .muf-btn { height: 38px; padding: 0 16px; font-size: .85rem; }
    .muf-bulk .muf-btn-danger { background: #dc2626; color: #fff; }
    .muf-table-wrap { margin-top: 8px; }
    .muf-table { width: 100%; border-collapse: separate; border-spacing: 0; }
    .muf-table th { padding: 14px 16px; background: #f3f7ff; color: #0b1b3f; font-size: .9rem; font-weight: 800; text-align: left; white-space: nowrap; }
    .muf-table th:first-child { border-radius: 12px 0 0 12px; }
    .muf-table th:last-child { border-radius: 0 12px 12px 0; text-align: right; }
    .muf-table td { padding: 15px 16px; border-bottom: 1px solid #eef2f7; font-size: .92rem; vertical-align: middle; }
    .muf-table tbody tr:last-child td { border-bottom: 0; }
    .muf-sort { display: inline-flex; align-items: center; gap: 7px; border: 0; background: none; padding: 0; color: #0b1b3f; font: inherit; font-weight: 800; cursor: pointer; }
    .muf-arrow { color: #94a3b8; font-size: .82rem; font-weight: 700; }
    .muf-sort.is-active .muf-arrow { color: #1d6ef5; }
    .muf-name { display: inline-flex; align-items: center; gap: 12px; max-width: 100%; color: #0b4fd6; font-weight: 700; text-decoration: none; overflow-wrap: anywhere; }
    .muf-name:hover { text-decoration: underline; }
    .muf-name .muf-svg { width: 22px; height: 22px; }
    .muf-name .is-folder { color: #f5b301; fill: #fde68a; stroke: #e2a800; }
    .muf-name .is-file { color: #2f7bf6; }
    .muf-type { display: inline-flex; align-items: center; gap: 9px; color: #475569; font-weight: 600; }
    .muf-type .muf-svg { width: 19px; height: 19px; }
    .muf-type .is-folder { color: #f5b301; fill: #fde68a; stroke: #e2a800; }
    .muf-type .is-file { color: #64748b; }
    .muf-size { color: #0b1b3f; font-weight: 600; }
    .muf-mod { color: #334155; white-space: nowrap; }
    .muf-check { display: none; width: 46px; }
    .muf-files-card.is-selecting .muf-check { display: table-cell; }
    .muf-checkbox { width: 18px; height: 18px; accent-color: #1d6ef5; cursor: pointer; }
    .muf-actions-cell { text-align: right; white-space: nowrap; }
    .muf-path { display: flex; align-items: center; flex-wrap: wrap; gap: 7px; margin-top: 14px; color: #64748b; font-size: .86rem; font-weight: 600; }
    .muf-path a { color: #0b4fd6; text-decoration: none; font-weight: 700; }
    .muf-path .muf-sep { color: #94a3b8; }
    .muf-empty { padding: 30px 18px; text-align: center; color: #64748b; font-size: .95rem; font-weight: 600; }
    .muf-detail-head { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 20px; }
    .muf-detail-head .muf-card-title { min-width: 0; overflow-wrap: anywhere; }
    .muf-detail-actions { margin-inline-start: auto; display: flex; align-items: center; gap: 10px; }
    .muf-detail-actions .muf-btn-danger { height: 46px; padding: 0 20px; background: #dc2626; color: #fff; font-size: .9rem; }
    .muf-modal { position: fixed; inset: 0; z-index: 700; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .muf-modal[hidden] { display: none; }
    .muf-modal-backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, .48); }
    .muf-modal-card { position: relative; width: min(440px, 100%); padding: 26px; border-radius: 20px; background: #fff; box-shadow: 0 30px 70px rgba(15, 23, 42, .28); }
    .muf-modal-card h3 { margin: 0 0 6px; font-size: 1.25rem; font-weight: 800; }
    .muf-modal-card p { margin: 0 0 18px; color: #64748b; font-size: .9rem; }
    .muf-modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
    .muf-modal-actions .muf-btn { height: 46px; padding: 0 22px; font-size: .92rem; }
    @media (max-width: 900px) {
        .muf-addform { grid-template-columns: 1fr; }
        .muf-toolbar { grid-template-columns: 1fr; }
        .muf-toolbar .muf-btn { width: 100%; }
        .muf-crumb-pill { margin-inline-start: 0; }
        .muf-page { margin: -16px -16px 0; padding: 20px 16px 36px; }
        .muf-card { padding: 18px 16px; border-radius: 18px; }
        .muf-table th:nth-child(3), .muf-table td:nth-child(3) { display: none; }
        .muf-prog { flex-wrap: wrap; }
        .muf-prog-actions { margin-inline-start: 0; width: 100%; justify-content: flex-end; }
        .muf-tab { padding: 12px 16px; font-size: .9rem; }
    }
</style>

<div class="muf-page" id="muFiles">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon('folder') ?></div>
        <div class="muf-head-text">
            <h1>My Union – Files</h1>
            <p>আপনার ইউনিয়নের সকল ফাইল এখানে পরিচালনা করুন</p>
        </div>
        <nav class="muf-crumb-pill" aria-label="Breadcrumb">
            <a href="my-union-files.php" data-mu-nav aria-label="Files home"><?= muf_icon('home') ?></a>
            <a href="my-union-files.php" data-mu-nav>Programs</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now"><?= e($crumbNow) ?></span>
        </nav>
    </div>

    <?php if ($activeProgram !== null): ?>
        <div class="muf-card">
            <div class="muf-detail-head">
                <span class="muf-tile muf-tile-cyan"><?= muf_icon('file') ?></span>
                <h2 class="muf-card-title"><?= e($activeProgram['name']) ?></h2>
                <div class="muf-detail-actions">
                    <a class="muf-btn muf-btn-outline" href="my-union-files.php" data-mu-nav>All programs</a>
                    <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete this program and all its files?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete-program">
                        <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                        <button type="submit" class="muf-btn muf-btn-danger"><?= muf_icon('trash') ?> Delete program</button>
                    </form>
                </div>
            </div>

            <div class="muf-toolbar" style="grid-template-columns:minmax(250px,1fr) auto">
                <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data" class="muf-upgroup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-program-files">
                    <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                    <span class="muf-tool-label">Add files — any type except php, py, bin</span>
                    <label class="muf-filepick">
                        <input class="muf-file-input" type="file" name="files[]" multiple required>
                        <span class="muf-filepick-btn">Choose files</span>
                        <span class="muf-filepick-name">No file chosen</span>
                    </label>
                    <button type="submit" class="muf-btn muf-btn-primary" style="width:100%"><?= muf_icon('cloud') ?> Upload files</button>
                </form>
            </div>

            <?php if ($activeProgram['files'] === []): ?>
                <div class="muf-empty">No files in this program yet.</div>
            <?php else: ?>
                <div class="muf-table-wrap">
                    <table class="muf-table">
                        <thead><tr><th>File</th><th>Size</th><th>Modified</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($activeProgram['files'] as $file): ?>
                            <tr>
                                <td>
                                    <span class="muf-name">
                                        <?= muf_icon('file', 'muf-svg is-file') ?><?= e($file['name']) ?>
                                    </span>
                                </td>
                                <td class="muf-size"><?= e(repdoc_union_human_size($file['size'])) ?></td>
                                <td class="muf-mod"><?= $file['mtime'] > 0 ? e(date('d-m-Y H:i', $file['mtime'])) : '—' ?></td>
                                <td class="muf-actions-cell">
                                    <div class="muf-menu-wrap">
                                        <button type="button" class="muf-kebab" data-muf-menu aria-label="Actions"><?= muf_icon('dots') ?></button>
                                        <div class="muf-menu" hidden>
                                            <a class="muf-menu-item" href="my-union-file.php?kind=program&amp;id=<?= e(rawurlencode($activeProgram['id'])) ?>&amp;file=<?= e(rawurlencode($file['name'])) ?>"><?= muf_icon('download') ?> Download</a>
                                            <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete this file?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete-program-file">
                                                <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                                                <input type="hidden" name="file" value="<?= e($file['name']) ?>">
                                                <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="muf-card">
            <div class="muf-tabs" role="tablist" aria-label="Programs view">
                <button type="button" class="muf-tab is-active" data-muf-tab="cards" role="tab" aria-selected="true"><?= muf_icon('grid') ?> Programs</button>
                <button type="button" class="muf-tab" data-muf-tab="list" role="tab" aria-selected="false"><?= muf_icon('list') ?> PROGRAMS</button>
            </div>

            <form class="muf-addform" id="mufAddForm" method="post" data-live action="my-union-files.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add-program">
                <div class="muf-field">
                    <label for="mufProgramName">Program name:</label>
                    <input class="muf-input" id="mufProgramName" type="text" name="program" maxlength="120" placeholder="Program name" required>
                </div>
                <div class="muf-field">
                    <label>Related files — any type except php, py, bin</label>
                    <label class="muf-filepick">
                        <input class="muf-file-input" type="file" name="files[]" multiple>
                        <span class="muf-filepick-btn">Choose files</span>
                        <span class="muf-filepick-name">No file chosen</span>
                    </label>
                </div>
                <button type="submit" class="muf-btn muf-btn-primary"><?= muf_icon('plus') ?> Add program</button>
            </form>
        </div>

        <div class="muf-card" id="mufProgCards">
            <div class="muf-card-head">
                <span class="muf-tile muf-tile-cyan"><?= muf_icon('file') ?></span>
                <h2 class="muf-card-title">Programs <span>(<?= number_format(count($programs)) ?>)</span></h2>
                <button type="button" class="muf-viewall" data-muf-tab-go="list">View all <?= muf_icon('arrow') ?></button>
            </div>

            <?php if ($programs === []): ?>
                <div class="muf-empty">No programs yet — add the first one above.</div>
            <?php else: ?>
                <?php foreach (array_slice($programs, 0, 3) as $program): ?>
                    <div class="muf-prog">
                        <span class="muf-prog-icon"><?= muf_icon('file') ?></span>
                        <div class="muf-prog-body">
                            <p class="muf-prog-name"><?= e($program['name']) ?></p>
                            <div class="muf-prog-meta">
                                <?= muf_icon('calendar') ?>
                                <?= number_format(count($program['files'])) ?> files • created <?= (int) $program['created'] > 0 ? e(date('d-m-Y', (int) $program['created'])) : '—' ?>
                            </div>
                        </div>
                        <div class="muf-prog-actions">
                            <a class="muf-open" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav>Open <?= muf_icon('external') ?></a>
                            <div class="muf-menu-wrap">
                                <button type="button" class="muf-kebab" data-muf-menu aria-label="Actions"><?= muf_icon('dots') ?></button>
                                <div class="muf-menu" hidden>
                                    <a class="muf-menu-item" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav><?= muf_icon('external') ?> Open</a>
                                    <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete this program and all its files?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete-program">
                                        <input type="hidden" name="program_id" value="<?= e($program['id']) ?>">
                                        <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> Delete program</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="muf-card" id="mufProgList" hidden>
            <div class="muf-card-head">
                <span class="muf-tile muf-tile-cyan"><?= muf_icon('file') ?></span>
                <h2 class="muf-card-title">All Programs <span>(<?= number_format(count($programs)) ?>)</span></h2>
                <button type="button" class="muf-viewall" data-muf-tab-go="cards">Cards view <?= muf_icon('grid') ?></button>
            </div>
            <?php if ($programs === []): ?>
                <div class="muf-empty">No programs yet.</div>
            <?php else: ?>
                <div class="muf-table-wrap">
                    <table class="muf-table">
                        <thead><tr><th>Program</th><th>Files</th><th>Created</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($programs as $program): ?>
                            <tr>
                                <td>
                                    <a class="muf-name" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav>
                                        <?= muf_icon('file', 'muf-svg is-file') ?><?= e($program['name']) ?>
                                    </a>
                                </td>
                                <td class="muf-size"><?= number_format(count($program['files'])) ?></td>
                                <td class="muf-mod"><?= (int) $program['created'] > 0 ? e(date('d-m-Y', (int) $program['created'])) : '—' ?></td>
                                <td class="muf-actions-cell">
                                    <div class="muf-menu-wrap">
                                        <button type="button" class="muf-kebab" data-muf-menu aria-label="Actions"><?= muf_icon('dots') ?></button>
                                        <div class="muf-menu" hidden>
                                            <a class="muf-menu-item" href="my-union-files.php?program=<?= e(rawurlencode($program['id'])) ?>" data-mu-nav><?= muf_icon('external') ?> Open</a>
                                            <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete this program and all its files?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete-program">
                                                <input type="hidden" name="program_id" value="<?= e($program['id']) ?>">
                                                <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> Delete program</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="muf-card muf-files-card" id="mufFilesCard">
            <div class="muf-card-head">
                <span class="muf-tile muf-tile-purple"><?= muf_icon('folder') ?></span>
                <h2 class="muf-card-title">Files <span>(<?= number_format(count($entries)) ?> ITEMS)</span></h2>
                <button type="button" class="muf-newfolder" data-muf-newfolder><?= muf_icon('folder-plus') ?> New folder</button>
            </div>

            <div class="muf-toolbar">
                <form method="post" data-live action="my-union-files.php" enctype="multipart/form-data" class="muf-upgroup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-files">
                    <input type="hidden" name="path" value="<?= e($path) ?>">
                    <span class="muf-tool-label">Upload files — any type except php, py, bin</span>
                    <label class="muf-filepick">
                        <input class="muf-file-input" type="file" name="files[]" multiple required>
                        <span class="muf-filepick-btn">Choose files</span>
                        <span class="muf-filepick-name">No file chosen</span>
                    </label>
                </form>

                <button type="submit" form="" class="muf-btn muf-btn-primary" data-muf-upload-trigger><?= muf_icon('cloud') ?> Upload</button>

                <input class="muf-input" id="mufFolderName" type="text" name="folder" form="mufMkdirForm" maxlength="120" placeholder="Folder name" required>
                <button type="submit" form="mufMkdirForm" class="muf-btn muf-btn-outline"><?= muf_icon('folder-plus') ?> Create folder</button>
            </div>

            <form id="mufMkdirForm" method="post" data-live action="my-union-files.php" hidden>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mkdir">
                <input type="hidden" name="path" value="<?= e($path) ?>">
            </form>

            <?php if ($path !== ''): ?>
                <div class="muf-path">
                    <a href="my-union-files.php" data-mu-nav>Files</a>
                    <?php
                    $crumbRel = '';
                    foreach (explode('/', $path) as $crumbPart):
                        $crumbRel = $crumbRel === '' ? $crumbPart : $crumbRel . '/' . $crumbPart;
                    ?>
                        <span class="muf-sep">/</span>
                        <a href="my-union-files.php?path=<?= e(rawurlencode($crumbRel)) ?>" data-mu-nav><?= e($crumbPart) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="muf-bulk">
                <span><span data-muf-count>0</span> selected</span>
                <button type="submit" form="mufBulkForm" class="muf-btn muf-btn-danger"><?= muf_icon('trash') ?> Delete selected</button>
                <button type="button" class="muf-btn muf-btn-ghost" data-muf-cancel>Cancel</button>
            </div>

            <?php if ($entries === []): ?>
                <div class="muf-empty">No files or folders here yet.</div>
            <?php else: ?>
                <div class="muf-table-wrap">
                    <table class="muf-table" id="mufFilesTable">
                        <thead>
                            <tr>
                                <th class="muf-check"></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="name">Name <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="type">Type <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="size">Size <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-sort" data-muf-sort="mtime">Modified <span class="muf-arrow">↕</span></button></th>
                                <th><button type="button" class="muf-kebab" data-muf-selectall aria-label="Select multiple"><?= muf_icon('dots') ?></button></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($entries as $entry):
                            $entryRel = $path === '' ? $entry['name'] : $path . '/' . $entry['name'];
                            $entryType = $entry['dir'] ? 'folder' : strtolower((string) pathinfo($entry['name'], PATHINFO_EXTENSION));
                            $entryDownload = 'my-union-file.php?path=' . rawurlencode($entryRel);
                        ?>
                            <tr data-name="<?= e(mb_strtolower($entry['name'])) ?>" data-type="<?= e($entryType !== '' ? $entryType : 'file') ?>" data-size="<?= (int) $entry['size'] ?>" data-mtime="<?= (int) $entry['mtime'] ?>">
                                <td class="muf-check"><input class="muf-checkbox" type="checkbox" name="targets[]" value="<?= e($entryRel) ?>" form="mufBulkForm"></td>
                                <td>
                                    <?php if ($entry['dir']): ?>
                                        <a class="muf-name" href="my-union-files.php?path=<?= e(rawurlencode($entryRel)) ?>" data-mu-nav>
                                            <?= muf_icon('folder', 'muf-svg is-folder') ?><?= e($entry['name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="muf-name"><?= muf_icon('file', 'muf-svg is-file') ?><?= e($entry['name']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="muf-type">
                                        <?php if ($entry['dir']): ?>
                                            <?= muf_icon('folder', 'muf-svg is-folder') ?> Folder
                                        <?php else: ?>
                                            <?= muf_icon('file', 'muf-svg is-file') ?> <?= e(strtoupper((string) pathinfo($entry['name'], PATHINFO_EXTENSION)) ?: 'File') ?>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="muf-size"><?= $entry['dir'] ? '—' : e(repdoc_union_human_size($entry['size'])) ?></td>
                                <td class="muf-mod"><?= $entry['mtime'] > 0 ? e(date('d-m-Y H:i', $entry['mtime'])) : '—' ?></td>
                                <td class="muf-actions-cell">
                                    <div class="muf-menu-wrap">
                                        <button type="button" class="muf-kebab" data-muf-menu aria-label="Actions"><?= muf_icon('dots') ?></button>
                                        <div class="muf-menu" hidden>
                                            <form method="post" data-live action="my-union-files.php" onsubmit="return confirm('Delete <?= $entry['dir'] ? 'this folder and everything inside it' : 'this file' ?>?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="path" value="<?= e($path) ?>">
                                                <input type="hidden" name="target" value="<?= e($entryRel) ?>">
                                                <button type="submit" class="muf-menu-item is-danger"><?= muf_icon('trash') ?> Delete</button>
                                            </form>
                                            <button type="button" class="muf-menu-item" data-muf-move="<?= e($entryRel) ?>"><?= muf_icon('move') ?> Move to Folder</button>
                                            <?php if ($entry['dir']): ?>
                                                <span class="muf-menu-item is-disabled"><?= muf_icon('download') ?> Download</span>
                                            <?php else: ?>
                                                <a class="muf-menu-item" href="<?= e($entryDownload) ?>"><?= muf_icon('download') ?> Download</a>
                                            <?php endif; ?>
                                            <button type="button" class="muf-menu-item" data-muf-select="<?= e($entryRel) ?>"><?= muf_icon('check') ?> Select Multiple</button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <form id="mufBulkForm" method="post" data-live action="my-union-files.php" hidden onsubmit="return confirm('Delete the selected items?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete-many">
                <input type="hidden" name="path" value="<?= e($path) ?>">
            </form>
        </div>
    <?php endif; ?>

    <div class="muf-modal" id="mufMoveModal" hidden>
        <div class="muf-modal-backdrop" data-muf-close></div>
        <div class="muf-modal-card" role="dialog" aria-modal="true" aria-labelledby="mufMoveTitle">
            <h3 id="mufMoveTitle">Move to Folder</h3>
            <p>Choose a destination for <strong data-muf-move-name></strong></p>
            <form method="post" data-live action="my-union-files.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="move">
                <input type="hidden" name="path" value="<?= e($path) ?>">
                <input type="hidden" name="target" value="" data-muf-move-target>
                <label class="muf-field" style="gap:9px">
                    <span class="muf-tool-label">Destination folder</span>
                    <select class="muf-select" name="dest" required>
                        <?php foreach ($folderOptions as $relDir => $label): ?>
                            <option value="<?= e($relDir) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="muf-modal-actions">
                    <button type="button" class="muf-btn muf-btn-ghost" data-muf-close>Cancel</button>
                    <button type="submit" class="muf-btn muf-btn-primary">Move</button>
                </div>
            </form>
        </div>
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

    function closeMenus() {
        host.querySelectorAll('.muf-menu:not([hidden])').forEach(function (menu) { menu.hidden = true; });
    }

    function setTab(name) {
        host.querySelectorAll('[data-muf-tab]').forEach(function (tab) {
            var active = tab.getAttribute('data-muf-tab') === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        var add = host.querySelector('#mufAddForm');
        var cards = host.querySelector('#mufProgCards');
        var list = host.querySelector('#mufProgList');
        if (add) add.hidden = name !== 'cards';
        if (cards) cards.hidden = name !== 'cards';
        if (list) list.hidden = name !== 'list';
    }

    function updateCount() {
        var card = host.querySelector('#mufFilesCard');
        var counter = host.querySelector('[data-muf-count]');
        if (!card || !counter) return;
        counter.textContent = card.querySelectorAll('.muf-checkbox:checked').length;
    }

    function setSelecting(on) {
        var card = host.querySelector('#mufFilesCard');
        if (!card) return;
        card.classList.toggle('is-selecting', on);
        if (!on) card.querySelectorAll('.muf-checkbox').forEach(function (box) { box.checked = false; });
        updateCount();
    }

    function sortTable(key) {
        var table = host.querySelector('#mufFilesTable');
        if (!table) return;
        var header = table.querySelector('[data-muf-sort="' + key + '"]');
        if (!header) return;
        var dir = header.getAttribute('data-dir') === 'asc' ? -1 : 1;
        table.querySelectorAll('[data-muf-sort]').forEach(function (btn) {
            btn.removeAttribute('data-dir');
            btn.classList.remove('is-active');
            var arrow = btn.querySelector('.muf-arrow');
            if (arrow) arrow.textContent = '↕';
        });
        header.setAttribute('data-dir', dir === 1 ? 'asc' : 'desc');
        header.classList.add('is-active');
        var arrow = header.querySelector('.muf-arrow');
        if (arrow) arrow.textContent = dir === 1 ? '↑' : '↓';
        var rows = Array.prototype.slice.call(table.tBodies[0].rows);
        rows.sort(function (a, b) {
            var x = a.getAttribute('data-' + key) || '';
            var y = b.getAttribute('data-' + key) || '';
            if (key === 'size' || key === 'mtime') return dir * (parseFloat(x) - parseFloat(y));
            return dir * x.localeCompare(y);
        });
        rows.forEach(function (row) { table.tBodies[0].appendChild(row); });
    }

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh && res.url) load(res.url, true);
    });

    host.addEventListener('click', function (ev) {
        if (ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;

        var navLink = ev.target.closest('a[data-mu-nav]');
        if (navLink) {
            ev.preventDefault();
            load(navLink.href, true);
            return;
        }

        var tab = ev.target.closest('[data-muf-tab]');
        if (tab) {
            setTab(tab.getAttribute('data-muf-tab'));
            return;
        }

        var tabGo = ev.target.closest('[data-muf-tab-go]');
        if (tabGo) {
            setTab(tabGo.getAttribute('data-muf-tab-go'));
            return;
        }

        var trigger = ev.target.closest('[data-muf-menu]');
        if (trigger) {
            ev.preventDefault();
            var wrap = trigger.closest('.muf-menu-wrap');
            var menu = wrap ? wrap.querySelector('.muf-menu') : null;
            var wasOpen = menu && !menu.hidden;
            closeMenus();
            if (menu && !wasOpen) {
                menu.hidden = false;
                var rect = trigger.getBoundingClientRect();
                var width = menu.offsetWidth;
                var height = menu.offsetHeight;
                var left = Math.min(Math.max(12, rect.right - width), window.innerWidth - width - 12);
                var top = rect.bottom + 8;
                if (top + height > window.innerHeight - 12) top = Math.max(12, rect.top - height - 8);
                menu.style.left = left + 'px';
                menu.style.top = top + 'px';
            }
            return;
        }

        if (!ev.target.closest('.muf-menu')) closeMenus();

        var sortBtn = ev.target.closest('[data-muf-sort]');
        if (sortBtn) {
            sortTable(sortBtn.getAttribute('data-muf-sort'));
            return;
        }

        var selectAll = ev.target.closest('[data-muf-selectall]');
        if (selectAll) {
            var filesCard = host.querySelector('#mufFilesCard');
            if (!filesCard) return;
            var entering = !filesCard.classList.contains('is-selecting');
            setSelecting(entering);
            if (entering) {
                filesCard.querySelectorAll('.muf-checkbox').forEach(function (box) { box.checked = true; });
                updateCount();
            }
            closeMenus();
            return;
        }

        var selectOne = ev.target.closest('[data-muf-select]');
        if (selectOne) {
            var value = selectOne.getAttribute('data-muf-select');
            setSelecting(true);
            var box = Array.prototype.slice.call(host.querySelectorAll('.muf-checkbox')).filter(function (item) { return item.value === value; })[0];
            if (box) box.checked = true;
            updateCount();
            closeMenus();
            return;
        }

        var cancel = ev.target.closest('[data-muf-cancel]');
        if (cancel) {
            setSelecting(false);
            return;
        }

        var moveBtn = ev.target.closest('[data-muf-move]');
        if (moveBtn) {
            var modal = host.querySelector('#mufMoveModal');
            if (!modal) return;
            var moveTarget = modal.querySelector('[data-muf-move-target]');
            var moveName = modal.querySelector('[data-muf-move-name]');
            if (moveTarget) moveTarget.value = moveBtn.getAttribute('data-muf-move');
            if (moveName) moveName.textContent = moveBtn.getAttribute('data-muf-move');
            modal.hidden = false;
            closeMenus();
            return;
        }

        var closer = ev.target.closest('[data-muf-close]');
        if (closer) {
            var openModal = closer.closest('.muf-modal');
            if (openModal) openModal.hidden = true;
            return;
        }

        var newFolder = ev.target.closest('[data-muf-newfolder]');
        if (newFolder) {
            var folderInput = host.querySelector('#mufFolderName');
            if (folderInput) folderInput.focus();
            return;
        }

        var uploadTrigger = ev.target.closest('[data-muf-upload-trigger]');
        if (uploadTrigger) {
            var uploadForm = uploadTrigger.closest('.muf-toolbar').querySelector('form');
            if (uploadForm) {
                if (typeof uploadForm.requestSubmit === 'function') uploadForm.requestSubmit();
                else uploadForm.submit();
            }
            return;
        }
    });

    host.addEventListener('change', function (ev) {
        if (ev.target.matches('.muf-file-input')) {
            var pick = ev.target.closest('.muf-filepick');
            var name = pick ? pick.querySelector('.muf-filepick-name') : null;
            if (!name) return;
            var files = ev.target.files;
            if (!files || files.length === 0) {
                name.textContent = 'No file chosen';
            } else if (files.length === 1) {
                name.textContent = files[0].name;
            } else {
                name.textContent = files.length + ' files selected';
            }
            return;
        }
        if (ev.target.matches('.muf-checkbox')) updateCount();
    });

    window.addEventListener('popstate', function () {
        load(location.pathname + location.search, false);
    });

    document.addEventListener('click', function (ev) {
        if (!ev.target.closest('.muf-menu') && !ev.target.closest('[data-muf-menu]')) closeMenus();
    });

    window.addEventListener('resize', closeMenus);
    window.addEventListener('scroll', closeMenus, true);
})();
</script>

<?php
admin_page_end();
