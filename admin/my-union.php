<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

$sections = [
    'chairman'   => ['label' => 'Chairman',   'icon' => 'a-id'],
    'members'    => ['label' => 'Members',    'icon' => 'a-users'],
    'secretary'  => ['label' => 'Secretary',  'icon' => 'a-file'],
    'udc'        => ['label' => 'UDC',        'icon' => 'a-shield'],
    'grampolice' => ['label' => 'Grampolice', 'icon' => 'a-shield'],
    'public'     => ['label' => 'Public',     'icon' => 'a-users'],
];

$section = strtolower(trim((string) ($_GET['section'] ?? 'chairman')));
if (!isset($sections[$section])) $section = 'chairman';
$meta = $sections[$section];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Session expired — please try again.');
        redirect('my-union.php?section=chairman');
    }

    $postSection = strtolower(trim((string) ($_POST['section'] ?? 'chairman')));
    if ($postSection !== 'chairman') redirect('my-union.php');

    $action = (string) ($_POST['action'] ?? '');
    $rel = repdoc_union_normalize_path((string) ($_POST['path'] ?? ''));

    $filesRoot = repdoc_union_files_root();
    if (!is_dir($filesRoot) && !@mkdir($filesRoot, 0755, true)) {
        flash_set('error', 'Storage folder is not writable: love/my-union/chairman/files');
        redirect('my-union.php?section=chairman');
    }

    $currentDir = repdoc_union_resolve_path($rel);
    if ($currentDir === null || !is_dir($currentDir)) {
        $rel = '';
        $currentDir = repdoc_union_resolve_path('');
    }

    $back = 'my-union.php?section=chairman' . ($rel !== '' ? '&path=' . rawurlencode($rel) : '');

    if ($action === 'save-info') {
        $ok = repdoc_union_profile_save([
            'name'  => (string) ($_POST['name'] ?? ''),
            'title' => (string) ($_POST['title'] ?? ''),
            'phone' => (string) ($_POST['phone'] ?? ''),
            'nid'   => (string) ($_POST['nid'] ?? ''),
        ]);
        flash_set($ok ? 'ok' : 'error', $ok ? 'Chairman information saved.' : 'Could not save — love/my-union is not writable.');
        redirect('my-union.php?section=chairman');
    }

    if ($action === 'upload-photo') {
        $file = $_FILES['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash_set('error', 'No photo received.');
            redirect('my-union.php?section=chairman');
        }
        if ((int) ($file['size'] ?? 0) <= 0 || (int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            flash_set('error', 'Photo must be 1 B – 5 MB.');
            redirect('my-union.php?section=chairman');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $info = $tmp !== '' ? @getimagesize($tmp) : false;
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        $ext = $info !== false ? (string) ($map[(int) $info[2]] ?? '') : '';
        if ($ext === '') {
            flash_set('error', 'Photo must be JPG, PNG, WebP or GIF.');
            redirect('my-union.php?section=chairman');
        }
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) {
            flash_set('error', 'Storage folder is not writable.');
            redirect('my-union.php?section=chairman');
        }
        $old = repdoc_union_photo_path();
        $target = $root . '/photo.' . $ext;
        if (!is_uploaded_file($tmp) || !@move_uploaded_file($tmp, $target)) {
            flash_set('error', 'Photo upload failed — please retry.');
            redirect('my-union.php?section=chairman');
        }
        @chmod($target, 0644);
        if ($old !== '' && $old !== $target) @unlink($old);
        flash_set('ok', 'Chairman photo updated.');
        redirect('my-union.php?section=chairman');
    }

    if ($action === 'remove-photo') {
        $photo = repdoc_union_photo_path();
        if ($photo !== '' && @unlink($photo)) {
            flash_set('ok', 'Chairman photo removed.');
        } else {
            flash_set('error', 'No photo to remove.');
        }
        redirect('my-union.php?section=chairman');
    }

    if ($action === 'upload-files') {
        $result = repdoc_union_store_uploads($_FILES['files'] ?? [], $currentDir);
        $summary = repdoc_union_upload_result($result);
        flash_set($summary['type'], $summary['message']);
        redirect($back);
    }

    if ($action === 'add-program') {
        $added = repdoc_union_program_add((string) ($_POST['program'] ?? ''));
        if (!$added['ok']) {
            flash_set('error', (string) ($added['error'] ?? 'Could not add the program.'));
            redirect('my-union.php?section=chairman');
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
        flash_set($type, $message);
        redirect('my-union.php?section=chairman&program=' . rawurlencode((string) $added['id']));
    }

    if ($action === 'upload-program-files') {
        $id = (string) ($_POST['program_id'] ?? '');
        $dir = repdoc_union_program_dir($id);
        if ($dir === null) {
            flash_set('error', 'Program not found.');
            redirect('my-union.php?section=chairman');
        }
        $summary = repdoc_union_upload_result(repdoc_union_store_uploads($_FILES['files'] ?? [], $dir));
        flash_set($summary['type'], $summary['message']);
        redirect('my-union.php?section=chairman&program=' . rawurlencode($id));
    }

    if ($action === 'delete-program-file') {
        $id = (string) ($_POST['program_id'] ?? '');
        $dir = repdoc_union_program_dir($id);
        $file = repdoc_union_normalize_path((string) ($_POST['file'] ?? ''));
        if ($dir === null || $file === '' || str_contains($file, '/')) {
            flash_set('error', 'File not found.');
            redirect('my-union.php?section=chairman');
        }
        $abs = realpath($dir . DIRECTORY_SEPARATOR . $file);
        if ($abs === false || !is_file($abs) || !str_starts_with($abs, $dir . DIRECTORY_SEPARATOR)) {
            flash_set('error', 'File not found.');
            redirect('my-union.php?section=chairman');
        }
        if (!@unlink($abs)) {
            flash_set('error', 'Could not delete the file.');
            redirect('my-union.php?section=chairman');
        }
        flash_set('ok', 'File deleted: ' . basename($abs));
        redirect('my-union.php?section=chairman&program=' . rawurlencode($id));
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
            flash_set('error', 'Program not found.');
            redirect('my-union.php?section=chairman');
        }
        flash_set('ok', 'Program deleted: ' . $name);
        redirect('my-union.php?section=chairman');
    }

    if ($action === 'mkdir') {
        $name = repdoc_union_safe_name((string) ($_POST['folder'] ?? ''));
        if ($name === '') {
            flash_set('error', 'Folder name is not usable.');
            redirect($back);
        }
        $target = $currentDir . '/' . $name;
        if (file_exists($target)) {
            flash_set('error', 'A file or folder with that name already exists.');
            redirect($back);
        }
        if (!@mkdir($target, 0755)) {
            flash_set('error', 'Could not create the folder.');
            redirect($back);
        }
        flash_set('ok', 'Folder created: ' . $name);
        redirect($back);
    }

    if ($action === 'delete') {
        $targetRel = repdoc_union_normalize_path((string) ($_POST['target'] ?? ''));
        $target = repdoc_union_resolve_path($targetRel);
        if ($targetRel === '' || $target === null || $target === repdoc_union_files_root()) {
            flash_set('error', 'Nothing to delete.');
            redirect($back);
        }
        $wasDir = is_dir($target);
        $name = basename($target);
        if (!repdoc_union_delete_tree($target)) {
            flash_set('error', 'Could not delete: ' . $name);
            redirect($back);
        }
        $parent = strpos($targetRel, '/') !== false ? substr($targetRel, 0, strrpos($targetRel, '/')) : '';
        $parentUrl = 'my-union.php?section=chairman' . ($parent !== '' ? '&path=' . rawurlencode($parent) : '');
        flash_set('ok', ($wasDir ? 'Folder deleted: ' : 'File deleted: ') . $name);
        redirect($parentUrl);
    }

    redirect('my-union.php?section=chairman');
}

admin_page_start('My Union — ' . $meta['label'], 'my-union.php?section=' . $section);
admin_notice();

$profile = repdoc_union_profile();
$photo = repdoc_union_photo_path();
$photoVersion = $photo !== '' ? (string) filemtime($photo) : '0';

$path = '';
$entries = [];
$programs = [];
$currentDir = null;
if ($section === 'chairman') {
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
}
?>

<style>
    .mu-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .mu-tab {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 7px 13px;
        border: 1px solid var(--border-color); border-radius: 999px;
        background: var(--bg-surface); color: var(--text-muted);
        font-size: .78rem; font-weight: 700;
    }
    .mu-tab .icon { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .mu-tab:hover { border-color: var(--a-rose); color: var(--a-rose-deep); }
    .mu-tab.is-active { border-color: var(--a-rose-deep); background: var(--a-rose); color: var(--a-ink); }

    .mu-profile-body { display: flex; gap: 22px; flex-wrap: wrap; align-items: flex-start; padding: 20px 22px; }
    .mu-photo-wrap { display: grid; gap: 10px; justify-items: center; width: 132px; }
    .mu-photo {
        width: 132px; height: 132px;
        display: flex; align-items: center; justify-content: center;
        border: 1px solid var(--border-color); border-radius: 20px;
        background: var(--a-lilac); color: var(--a-lilac-deep);
        font-size: 2.6rem; font-weight: 800;
        overflow: hidden;
    }
    .mu-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .mu-photo-form { display: grid; gap: 6px; width: 132px; }
    .mu-photo-form input[type="file"] { font-size: .68rem; max-width: 132px; }
    .mu-photo-form .btn { width: 100%; justify-content: center; }
    .mu-info { flex: 1 1 340px; min-width: 0; }
    .mu-name { margin: 0 0 2px; font-size: 1.25rem; font-weight: 800; letter-spacing: -.01em; }
    .mu-role { margin: 0 0 16px; color: var(--text-muted); font-size: .84rem; font-weight: 600; }
    .mu-dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin: 0 0 18px; }
    .mu-dl dt { color: var(--text-muted); font-size: .66rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .mu-dl dd { margin: 3px 0 0; font-weight: 700; overflow-wrap: anywhere; }
    .mu-edit summary { display: inline-flex; cursor: pointer; list-style: none; }
    .mu-edit summary::-webkit-details-marker { display: none; }
    .mu-edit summary::marker { content: ""; }
    .mu-edit-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border-color); }
    .mu-edit-form label { display: grid; gap: 6px; }
    .mu-edit-form label > span { color: var(--text-muted); font-size: .68rem; font-weight: 700; letter-spacing: .03em; }
    .mu-edit-form input {
        width: 100%; min-height: 42px; padding: 9px 12px;
        border: 1px solid var(--border-color); border-radius: 8px;
        background: #fff; color: var(--text-primary); font: inherit; font-size: .86rem;
    }
    .mu-edit-form .mu-submit { grid-column: 1 / -1; justify-self: start; }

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

    .mu-empty-icon { background: var(--a-lilac); color: var(--a-lilac-deep); }
    .mu-empty-icon .icon { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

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
    <h1 class="admin-title">My Union — <?= e($meta['label']) ?></h1>
</div>

<nav class="mu-tabs" aria-label="My Union sections">
    <?php foreach ($sections as $key => $s): ?>
        <a class="mu-tab<?= $key === $section ? ' is-active' : '' ?>"
           href="my-union.php?section=<?= e($key) ?>"<?= $key === $section ? ' aria-current="page"' : '' ?>>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#<?= e($s['icon']) ?>"/></svg>
            <span><?= e($s['label']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($section !== 'chairman'): ?>
    <div class="panel">
        <div class="panel-body">
            <div class="ent-empty">
                <span class="ent-empty-icon mu-empty-icon">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#<?= e($meta['icon']) ?>"/></svg>
                </span>
                <p class="ent-empty-title">Coming Soon</p>
                <p class="ent-empty-sub"><?= e($meta['label']) ?> section is under construction. It will open here once it is ready.</p>
            </div>
        </div>
    </div>
<?php else: ?>

    <div class="panel" style="margin-bottom:16px">
        <div class="panel-head">Chairman information</div>
        <div class="mu-profile-body">
            <div class="mu-photo-wrap">
                <div class="mu-photo">
                    <?php if ($photo !== ''): ?>
                        <img src="my-union-file.php?kind=photo&amp;v=<?= e($photoVersion) ?>" alt="<?= e($profile['name']) ?>">
                    <?php else: ?>
                        <span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($profile['name'], 0, 1))) ?></span>
                    <?php endif; ?>
                </div>
                <form class="mu-photo-form" method="post" enctype="multipart/form-data" action="my-union.php?section=chairman">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="chairman">
                    <input type="hidden" name="action" value="upload-photo">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" required>
                    <button type="submit" class="btn btn-primary">Upload photo</button>
                </form>
                <?php if ($photo !== ''): ?>
                    <form class="mu-photo-form" method="post" action="my-union.php?section=chairman">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="chairman">
                        <input type="hidden" name="action" value="remove-photo">
                        <button type="submit" class="btn btn-secondary">Remove photo</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="mu-info">
                <h2 class="mu-name"><?= e($profile['name']) ?></h2>
                <p class="mu-role"><?= e($profile['title']) ?></p>

                <dl class="mu-dl">
                    <div><dt>Name</dt><dd><?= e($profile['name']) ?></dd></div>
                    <div><dt>Title</dt><dd><?= e($profile['title']) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= e($profile['phone']) ?></dd></div>
                    <div><dt>NID</dt><dd><?= e($profile['nid']) ?></dd></div>
                </dl>

                <details class="mu-edit">
                    <summary class="btn btn-secondary">Edit info</summary>
                    <form class="mu-edit-form" method="post" action="my-union.php?section=chairman">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="chairman">
                        <input type="hidden" name="action" value="save-info">
                        <label><span>Name</span><input type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="160" required></label>
                        <label><span>Title</span><input type="text" name="title" value="<?= e($profile['title']) ?>" maxlength="160"></label>
                        <label><span>Phone</span><input type="text" name="phone" value="<?= e($profile['phone']) ?>" maxlength="40"></label>
                        <label><span>NID</span><input type="text" name="nid" value="<?= e($profile['nid']) ?>" maxlength="40"></label>
                        <button type="submit" class="btn btn-primary mu-submit">Save changes</button>
                    </form>
                </details>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:16px">
        <div class="panel-head">
            Programs related files
            <span class="count"><?= number_format(count($programs)) ?> programs</span>
        </div>

        <?php if ($activeProgram === null): ?>
            <div class="mu-toolbar">
                <form method="post" action="my-union.php?section=chairman" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="chairman">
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
                        <a class="mu-folder-card" href="my-union.php?section=chairman&amp;program=<?= e(rawurlencode($program['id'])) ?>">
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
                <a href="my-union.php?section=chairman">Programs</a>
                <span aria-hidden="true">/</span>
                <strong><?= e($activeProgram['name']) ?></strong>
            </div>

            <div class="mu-toolbar">
                <form method="post" action="my-union.php?section=chairman" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="chairman">
                    <input type="hidden" name="action" value="upload-program-files">
                    <input type="hidden" name="program_id" value="<?= e($activeProgram['id']) ?>">
                    <label>
                        <span>Add files — any type except php, py, bin</span>
                        <input type="file" name="files[]" multiple required>
                    </label>
                    <button type="submit" class="btn btn-primary">Upload files</button>
                </form>
                <form method="post" action="my-union.php?section=chairman" onsubmit="return confirm('Delete this program and all its files?')" style="margin-inline-start:auto">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="chairman">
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
                                        <form method="post" action="my-union.php?section=chairman" onsubmit="return confirm('Delete this file?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="section" value="chairman">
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
            Chairman's files
            <span class="count"><?= number_format(count($entries)) ?> items</span>
        </div>

        <div class="mu-toolbar">
            <form method="post" action="my-union.php?section=chairman" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="chairman">
                <input type="hidden" name="action" value="upload-files">
                <input type="hidden" name="path" value="<?= e($path) ?>">
                <label>
                    <span>Upload files — any type except php, py, bin</span>
                    <input type="file" name="files[]" multiple required>
                </label>
                <button type="submit" class="btn btn-primary">Upload</button>
            </form>

            <form method="post" action="my-union.php?section=chairman">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="chairman">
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
            <a href="my-union.php?section=chairman">Chairman</a>
            <?php
            $crumbParts = $path === '' ? [] : explode('/', $path);
            $crumbRel = '';
            foreach ($crumbParts as $crumb):
                $crumbRel = $crumbRel === '' ? $crumb : $crumbRel . '/' . $crumb;
            ?>
                <span aria-hidden="true">/</span>
                <a href="my-union.php?section=chairman&amp;path=<?= e(rawurlencode($crumbRel)) ?>"><?= e($crumb) ?></a>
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
                                    <a class="mu-folder" href="my-union.php?section=chairman&amp;path=<?= e(rawurlencode($entryRel)) ?>">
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
                                    <form method="post" action="my-union.php?section=chairman" onsubmit="return confirm('Delete <?= $entry['dir'] ? 'this folder and everything inside it' : 'this file' ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="section" value="chairman">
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

<?php endif; ?>

<?php
admin_page_end();
