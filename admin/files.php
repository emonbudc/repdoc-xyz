<?php
declare(strict_types=1);

/**
 * Repdoc — admin: file packs (PSD / AI / PLP + Word / Excel / PowerPoint).
 *
 * Admin-only (NOT UDC panel): upload new packs and manage the published
 * ones. Files live in:
 *   offlinefiles/{psd,ai,plp}/   → PSD, AI, PLP hub
 *   officefiles/{word,excel}/     → Word, Excel hub
 * The public pages auto-list whatever is on disk; downloads stay gated
 * behind approved login via each hub's download.php.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .field /
 * .field-row / .adm-filepick / .admin-table + card-rows /
 * .admin-chip-status / .admin-empty / .adm-segments /
 * summary.adm-details-btn; upload / describe / delete forms submit
 * via data-live with the repdoc:live-applied reload listener; no
 * inline styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/filemeta.php';

const FILES_MAX_BYTES = 10 * 1024 * 1024; // 10 MB per-file upload limit.
const FILES_DESC_MAX = 2000;

/** Format key => hub dir, label, allowed extensions. */
$FORMATS = [
    'psd'   => ['hub' => 'offlinefiles', 'label' => 'PSD',   'exts' => ['psd', 'psb', 'zip']],
    'ai'    => ['hub' => 'offlinefiles', 'label' => 'AI',    'exts' => ['ai', 'eps', 'zip']],
    'plp'   => ['hub' => 'offlinefiles', 'label' => 'PLP',   'exts' => ['plp', 'zip']],
    'word'  => ['hub' => 'officefiles',  'label' => 'Word',       'exts' => ['doc', 'docx', 'rtf', 'odt', 'zip']],
    'excel' => ['hub' => 'officefiles',  'label' => 'Excel',      'exts' => ['xls', 'xlsx', 'csv', 'zip']],
    'ppt'   => ['hub' => 'officefiles',  'label' => 'PowerPoint', 'exts' => ['ppt', 'pptx', 'zip']],
];

/** Format key => logo filename in src/assets/image/file-logos/. */
$FORMAT_LOGOS = [
    'psd'   => 'photoshop.svg',
    'ai'    => 'illustrator.svg',
    'plp'   => 'pixellab.png',
    'word'  => 'word.svg',
    'excel' => 'excel.svg',
    'ppt'   => 'powerpoint.svg',
];

function admin_format_logo_url(string $type): string
{
    global $FORMAT_LOGOS;
    $file = $FORMAT_LOGOS[$type] ?? 'microsoft-office.svg';
    return repdoc_url('src/assets/image/file-logos/' . $file);
}

$ROOT = dirname(__DIR__);

function files_human_size(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1024 * 1024) return number_format($bytes / 1024, 1) . ' KB';
    if ($bytes < 1024 * 1024 * 1024) return number_format($bytes / (1024 * 1024), 1) . ' MB';
    return number_format($bytes / (1024 * 1024 * 1024), 2) . ' GB';
}

/** Sanitize an uploaded filename; returns '' when unusable. */
function files_safe_name(string $raw): string
{
    $base = basename(trim($raw));
    if ($base === '' || $base === '.' || $base === '..') return '';
    // Spaces → dash, strip anything that is not a letter/mark/number/dot/dash/underscore.
    // \p{M} keeps Bangla vowel signs (ি ো ্) intact.
    $base = str_replace(' ', '-', $base);
    $base = (string) preg_replace('/[^\p{L}\p{M}\p{N}._-]+/u', '_', $base);
    $base = trim($base, '._-');
    if ($base === '') return '';
    // Keep the name reasonably short (ext preserved).
    if (strlen($base) > 120) {
        $ext = strtolower((string) pathinfo($base, PATHINFO_EXTENSION));
        $stem = substr((string) pathinfo($base, PATHINFO_FILENAME), 0, 110 - strlen($ext));
        $base = rtrim($stem, '._-') . ($ext !== '' ? '.' . $ext : '');
    }
    if (str_starts_with($base, '.')) return '';
    return $base;
}

/** Absolute dir for a format key (created on demand for upload). */
function files_dir(string $root, array $formats, string $type): string
{
    return $root . DIRECTORY_SEPARATOR . $formats[$type]['hub'] . DIRECTORY_SEPARATOR . $type;
}


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$filesFinish = static function (string $url): void {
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

// ── POST: upload / delete (PRG + flash) ─────────────────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Session expired — please try again.');
        $filesFinish('files.php');
    }

    if ($action === 'upload') {
        $type = strtolower((string) ($_POST['type'] ?? ''));
        if (!isset($FORMATS[$type])) {
            flash_set('error', 'Unknown format.');
            $filesFinish('files.php');
        }
        $file = $_FILES['pack'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $msg = 'No file received.';
            if (($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE) {
                $msg = 'File too large for the server (max ' . ini_get('upload_max_filesize') . ').';
            }
            flash_set('error', $msg);
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > FILES_MAX_BYTES) {
            flash_set('error', 'File must be 1 B – 10 MB.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        $safe = files_safe_name((string) ($file['name'] ?? ''));
        if ($safe === '') {
            flash_set('error', 'Unusable filename.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        $ext = strtolower((string) pathinfo($safe, PATHINFO_EXTENSION));
        if (!in_array($ext, $FORMATS[$type]['exts'], true)) {
            flash_set('error', $FORMATS[$type]['label'] . ' accepts: ' . implode(', ', $FORMATS[$type]['exts']) . '.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        $dir = files_dir($ROOT, $FORMATS, $type);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            flash_set('error', 'Storage folder is not writable.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        // Never overwrite silently: file-2, file-3, …
        $target = $dir . DIRECTORY_SEPARATOR . $safe;
        if (is_file($target)) {
            $stem = (string) pathinfo($safe, PATHINFO_FILENAME);
            $i = 2;
            do {
                $candidate = $stem . '-' . $i . '.' . $ext;
                $target = $dir . DIRECTORY_SEPARATOR . $candidate;
                $i++;
            } while (is_file($target) && $i < 1000);
            $safe = basename($target);
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp) || !@move_uploaded_file($tmp, $target)) {
            flash_set('error', 'Upload failed — please retry.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        @chmod($target, 0644);

        $description = trim((string) ($_POST['description'] ?? ''));
        $description = str_replace(["\r\n", "\r"], "\n", $description);
        if (mb_strlen($description, 'UTF-8') > FILES_DESC_MAX) {
            $description = mb_substr($description, 0, FILES_DESC_MAX, 'UTF-8');
        }
        $descSaved = false;
        if ($description !== '') {
            $descSaved = repdoc_file_description_save($type, $safe, $description);
        }

        $thumbNote = '';
        $thumbFile = $_FILES['thumb'] ?? null;
        if (is_array($thumbFile) && ($thumbFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$thumbOk, $thumbErr] = repdoc_file_thumb_save($type, $safe, $thumbFile);
            $thumbNote = $thumbOk ? ' · thumbnail added' : ' · thumbnail: ' . $thumbErr;
        }

        $me = current_user();
        if ($me !== null) {
            log_usage((int) $me['id'], 'admin-files', 'ok',
                'upload:' . $type . ':' . $safe . ($description !== '' ? ':described' : ''));
        }
        $note = $description !== ''
            ? ($descSaved ? ' · description saved' : ' · description not saved (database unavailable)')
            : ' · no description yet';
        $flashType = ($description !== '' && !$descSaved) || str_contains($thumbNote, 'thumbnail:') ? 'error' : 'ok';
        flash_set($flashType, $FORMATS[$type]['label'] . ' uploaded: ' . $safe . ' (' . files_human_size($size) . ')' . $note . $thumbNote . '.');
        $filesFinish('files.php?type=' . rawurlencode($type));
    }

    if ($action === 'describe') {
        $type = strtolower((string) ($_POST['type'] ?? ''));
        $name = basename((string) ($_POST['file'] ?? ''));
        if (!isset($FORMATS[$type]) || $name === '' || str_starts_with($name, '.')) {
            flash_set('error', 'Unknown file.');
            $filesFinish('files.php');
        }
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $dir = files_dir($ROOT, $FORMATS, $type);
        if (!in_array($ext, $FORMATS[$type]['exts'], true) || !is_file($dir . DIRECTORY_SEPARATOR . $name)) {
            flash_set('error', 'File not found.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        $description = trim((string) ($_POST['description'] ?? ''));
        $description = str_replace(["\r\n", "\r"], "\n", $description);
        if (mb_strlen($description, 'UTF-8') > FILES_DESC_MAX) {
            $description = mb_substr($description, 0, FILES_DESC_MAX, 'UTF-8');
        }
        $saved = repdoc_file_description_save($type, $name, $description);

        $thumbAction = '';
        $thumbError = '';
        if (!empty($_POST['remove_thumb'])) {
            repdoc_file_thumb_delete($type, $name);
            $thumbAction = 'thumbnail removed';
        }
        $thumb = $_FILES['thumb'] ?? null;
        if (is_array($thumb) && ($thumb['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$thumbOk, $thumbErr] = repdoc_file_thumb_save($type, $name, $thumb);
            if ($thumbOk) {
                $thumbAction = 'thumbnail updated';
            } else {
                $thumbError = $thumbErr;
            }
        }

        $me = current_user();
        if ($me !== null) {
            log_usage((int) $me['id'], 'admin-files', 'ok',
                'describe:' . $type . ':' . $name . ':' . ($description === '' ? 'cleared' : 'saved')
                . ($thumbAction !== '' ? ':' . $thumbAction : ''));
        }

        $parts = [];
        if ($saved) {
            $parts[] = $description === '' ? 'Description cleared' : 'Description saved';
        } else {
            $parts[] = 'Description could not be saved (database unavailable)';
        }
        if ($thumbAction !== '') $parts[] = ucfirst($thumbAction);
        if ($thumbError !== '') $parts[] = 'Thumbnail: ' . $thumbError;
        flash_set(($thumbError !== '' || !$saved) ? 'error' : 'ok', implode(' · ', $parts) . ': ' . $name . '.');
        $filesFinish('files.php?type=' . rawurlencode($type));
    }

    if ($action === 'delete') {
        $type = strtolower((string) ($_POST['type'] ?? ''));
        $name = basename((string) ($_POST['file'] ?? ''));
        if (!isset($FORMATS[$type]) || $name === '' || str_starts_with($name, '.')) {
            flash_set('error', 'Unknown file.');
            $filesFinish('files.php');
        }
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $FORMATS[$type]['exts'], true)) {
            flash_set('error', 'Unknown file.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        $dir = files_dir($ROOT, $FORMATS, $type);
        $real = realpath($dir . DIRECTORY_SEPARATOR . $name);
        $rootReal = realpath($dir);
        if ($real === false || $rootReal === false || !str_starts_with($real, $rootReal) || !is_file($real)) {
            flash_set('error', 'File not found.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        if (!@unlink($real)) {
            flash_set('error', 'Delete failed — check file permissions.');
            $filesFinish('files.php?type=' . rawurlencode($type));
        }
        repdoc_file_description_delete($type, $name);
        repdoc_file_thumb_delete($type, $name);
        $me = current_user();
        if ($me !== null) log_usage((int) $me['id'], 'admin-files', 'ok', 'delete:' . $type . ':' . $name);
        flash_set('ok', 'Deleted: ' . $name . '.');
        $filesFinish('files.php?type=' . rawurlencode($type));
    }

    flash_set('error', 'Unknown action.');
    $filesFinish('files.php');
}

// ── GET: filter + listing ───────────────────────────────────────────
$filter = strtolower((string) ($_GET['type'] ?? 'all'));
if ($filter !== 'all' && !isset($FORMATS[$filter])) $filter = 'all';

$rows = [];
$totals = [];
foreach ($FORMATS as $type => $meta) {
    $dir = files_dir($ROOT, $FORMATS, $type);
    $list = [];
    foreach (@scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..' || str_starts_with($name, '.')) continue;
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $meta['exts'], true)) continue;
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path)) continue;
        $list[] = [
            'name'  => $name,
            'type'  => $type,
            'hub'   => $meta['hub'],
            'ext'   => $ext,
            'size'  => (int) @filesize($path),
            'mtime' => (int) @filemtime($path),
        ];
    }
    usort($list, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
    $totals[$type] = ['n' => count($list), 'bytes' => array_sum(array_column($list, 'size'))];
    foreach ($list as $r) $rows[] = $r;
}
usort($rows, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
if ($filter !== 'all') {
    $rows = array_values(array_filter($rows, static fn(array $r): bool => $r['type'] === $filter));
}
$totalFiles = array_sum(array_column($totals, 'n'));
$totalBytes = array_sum(array_column($totals, 'bytes'));
$descriptions = repdoc_file_descriptions_all();
$described = 0;
foreach ($rows as $r) {
    if (($descriptions[repdoc_file_description_key($r['type'], $r['name'])] ?? '') !== '') $described++;
}

admin_page_start('File Packs', 'files.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">আপলোড</p>
        <h1 class="admin-title">ফাইল প্যাক</h1>
        <p class="admin-sub">PSD / AI / PLP + Word / Excel / PowerPoint — <?= number_format($totalFiles) ?> files · <?= e(files_human_size($totalBytes)) ?> total · <?= number_format($described) ?> with a description. Public pages update instantly.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Upload a pack <span class="count">max 10 MB</span></div>
    <div class="panel-body">
        <form method="post" enctype="multipart/form-data" action="files.php" data-live>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= FILES_MAX_BYTES ?>">
            <div class="field-row">
                <div class="field">
                    <label for="up-type">Format</label>
                    <select id="up-type" name="type" required>
                        <?php foreach ($FORMATS as $type => $meta): ?>
                            <option value="<?= e($type) ?>"<?= $filter === $type ? ' selected' : '' ?>>
                                <?= e($meta['label']) ?> — <?= e($meta['hub']) ?>/<?= e($type) ?>/ (<?= e(implode(', ', $meta['exts'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="up-pack">File (same name goes live)</label>
                    <span class="adm-filepick"><input type="file" id="up-pack" name="pack" class="adm-file-input" accept=".psd,.psb,.ai,.eps,.plp,.doc,.docx,.rtf,.odt,.xls,.xlsx,.csv,.ppt,.pptx,.zip" required onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'ফাইল বাছা হয়নি';}"><label class="btn btn-secondary btn-sm" for="up-pack">ফাইল বাছুন</label><span class="adm-file-name">ফাইল বাছা হয়নি</span></span>
                </div>
            </div>
            <div class="field">
                <label for="up-desc">Description <span class="hint">— optional, shown on the public showcase</span></label>
                <textarea id="up-desc" name="description" rows="2" maxlength="<?= FILES_DESC_MAX ?>" placeholder="এই ফাইলটি কী কাজে লাগবে, কীভাবে ব্যবহার করবেন — সংক্ষেপে লিখুন…"></textarea>
            </div>
            <div class="field">
                <label for="up-thumb">Thumbnail <span class="hint">— optional JPG, PNG, WebP or GIF · max 2 MB</span></label>
                <span class="adm-filepick"><input type="file" id="up-thumb" name="thumb" class="adm-file-input" accept="image/jpeg,image/png,image/webp,image/gif" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'ফাইল বাছা হয়নি';}"><label class="btn btn-secondary btn-sm" for="up-thumb">ছবি বাছুন</label><span class="adm-file-name">ফাইল বাছা হয়নি</span></span>
            </div>
            <div class="field"><button type="submit" class="btn btn-primary">Upload</button></div>
        </form>
        <p class="admin-sub">The description is saved against the final filename, so duplicates stay independent. Existing names are never overwritten — a duplicate becomes <span class="cell-sub">name-2.ext</span>. Server upload limit: <?= e((string) ini_get('upload_max_filesize')) ?>.</p>
    </div>
</div>

<div class="admin-filterbar">
    <div class="adm-segments" role="group" aria-label="Filter by format">
        <a class="adm-seg<?= $filter === 'all' ? ' is-active' : '' ?>" href="files.php"<?= $filter === 'all' ? ' aria-current="page"' : '' ?>>All <span class="n"><?= (int) $totalFiles ?></span></a>
        <?php foreach ($FORMATS as $type => $meta): ?>
            <a class="adm-seg<?= $filter === $type ? ' is-active' : '' ?>" href="files.php?type=<?= e($type) ?>"<?= $filter === $type ? ' aria-current="page"' : '' ?>><img src="<?= e(admin_format_logo_url($type)) ?>" alt="" width="14" height="14" loading="lazy" decoding="async"> <?= e($meta['label']) ?> <span class="n"><?= (int) $totals[$type]['n'] ?></span></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        Published files
        <span class="count"><?= number_format(count($rows)) ?><?= $filter !== 'all' ? ' · ' . e(strtoupper($filter)) : '' ?></span>
    </div>
    <?php if ($rows === []): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">upload_file</span></div>
            <div class="ae-title">No files here yet</div>
            <div class="ae-text">Upload the first pack above.</div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>File</th><th>Format</th><th>Size</th><th>Updated</th><th>Description</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $dl = '../' . $r['hub'] . '/download.php?type=' . rawurlencode($r['type']) . '&file=' . rawurlencode($r['name']);
                    $page = '../' . $r['hub'] . '/';
                    $desc = $descriptions[repdoc_file_description_key($r['type'], $r['name'])] ?? '';
                    $thumbUrl = repdoc_file_thumb_url($r['type'], $r['name']);
                    $rowKey = substr(md5($r['type'] . ':' . $r['name']), 0, 10);
                ?>
                    <tr id="file-<?= e($rowKey) ?>">
                        <td class="admin-cell-title wrap">
                            <span class="admin-user-cell">
                                <?php if ($thumbUrl !== ''): ?>
                                    <img class="admin-thumb" src="<?= e($thumbUrl) ?>" alt="" width="44" height="32" loading="lazy">
                                <?php else: ?>
                                    <span class="admin-thumb is-none" aria-hidden="true"><img src="<?= e(admin_format_logo_url($r['type'])) ?>" alt="" width="28" height="28" loading="lazy" decoding="async"></span>
                                <?php endif; ?>
                                <span><span class="cell-name"><?= e($r['name']) ?></span><span class="cell-sub"><?= e($r['hub']) ?>/<?= e($r['type']) ?>/</span></span>
                            </span>
                        </td>
                        <td data-label="Format"><span class="admin-chip-status is-approved"><img src="<?= e(admin_format_logo_url($r['type'])) ?>" alt="" width="12" height="12" loading="lazy" decoding="async"> <?= e(strtoupper($r['type']) . ' · ' . strtoupper($r['ext'])) ?></span></td>
                        <td class="num" data-label="Size"><?= e(files_human_size($r['size'])) ?></td>
                        <td data-label="Updated"><span class="cell-sub"><?= $r['mtime'] > 0 ? e(date('d-m-Y H:i', $r['mtime'])) : '—' ?></span></td>
                        <td class="wrap" data-label="Description">
                            <?php if ($desc !== ''): ?>
                                <span class="cell-sub" title="<?= e($desc) ?>"><?= e($desc) ?></span>
                            <?php else: ?>
                                <span class="cell-sub">No description</span>
                            <?php endif; ?>
                            <details>
                                <summary class="adm-details-btn"><?= ($desc === '' && $thumbUrl === '') ? 'Add description' : 'Edit description' ?></summary>
                                <form method="post" action="files.php" data-live enctype="multipart/form-data">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="describe">
                                    <input type="hidden" name="type" value="<?= e($r['type']) ?>">
                                    <input type="hidden" name="file" value="<?= e($r['name']) ?>">
                                    <div class="field">
                                        <label for="desc-<?= e($rowKey) ?>">Description</label>
                                        <textarea id="desc-<?= e($rowKey) ?>" name="description" rows="3" maxlength="<?= FILES_DESC_MAX ?>"
                                                  placeholder="Showcase text shown under this file on the public page…"
                                                  oninput="var c=this.closest('form').querySelector('.desc-count'); if(c){c.textContent=this.value.length+'/<?= FILES_DESC_MAX ?>';}"><?= e($desc) ?></textarea>
                                    </div>
                                    <div class="field">
                                        <label for="thumb-<?= e($rowKey) ?>">Thumbnail — JPG, PNG, WebP or GIF · max 2 MB</label>
                                        <?php if ($thumbUrl !== ''): ?>
                                            <img src="<?= e($thumbUrl) ?>" alt="Current thumbnail" width="84" height="56" loading="lazy">
                                        <?php endif; ?>
                                        <span class="adm-filepick"><input type="file" id="thumb-<?= e($rowKey) ?>" name="thumb" class="adm-file-input" accept="image/jpeg,image/png,image/webp,image/gif" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'ফাইল বাছা হয়নি';}"><label class="btn btn-secondary btn-sm" for="thumb-<?= e($rowKey) ?>">ছবি বাছুন</label><span class="adm-file-name">ফাইল বাছা হয়নি</span></span>
                                        <?php if ($thumbUrl !== ''): ?>
                                            <label><input type="checkbox" name="remove_thumb" value="1"> Remove thumbnail</label>
                                        <?php endif; ?>
                                    </div>
                                    <div class="admin-row-actions">
                                        <button type="submit" class="btn btn-primary btn-sm">Save description &amp; thumbnail</button>
                                        <span class="desc-count cell-sub"><?= mb_strlen($desc, 'UTF-8') ?>/<?= FILES_DESC_MAX ?></span>
                                    </div>
                                    <p class="admin-sub">Leave the description empty to remove it</p>
                                </form>
                            </details>
                        </td>
                        <td class="admin-actions">
                            <span class="admin-row-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= e($page) ?>" target="_blank" rel="noopener">View</a>
                                <a class="btn btn-secondary btn-sm" href="<?= e($dl) ?>">Download</a>
                                <form method="post" action="files.php" data-live data-confirm="‘<?= e($r['name']) ?>’ ফাইলটি মুছে ফেলবেন?" data-confirm-danger>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="type" value="<?= e($r['type']) ?>">
                                    <input type="hidden" name="file" value="<?= e($r['name']) ?>">
                                    <button type="submit" class="admin-icon-btn is-danger" aria-label="Delete <?= e($r['name']) ?>"><span class="material-icons" aria-hidden="true">delete</span></button>
                                </form>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <div class="panel-body">
        <p class="admin-sub">
            Storage: offlinefiles/psd+ai+plp → <a href="../offlinefiles/" target="_blank" rel="noopener">/offlinefiles/</a> ·
            officefiles/word+excel+ppt → <a href="../officefiles/" target="_blank" rel="noopener">/officefiles/</a>.
            Only the listed extensions are served; everything else in those folders is ignored.
            Descriptions appear under each file on <a href="../officefiles/" target="_blank" rel="noopener">the public showcase</a> — leave one empty to fall back to the format note.
        </p>
    </div>
</div>

<script>
(function () {
    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback).
       Same pattern as admin/seo.php — the shell handler itself does not
       act on res.refresh, so the page listens for repdoc:live-applied. */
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
