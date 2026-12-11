<?php
declare(strict_types=1);

/**
 * Repdoc — admin: software downloads.
 *
 * Add, edit, reorder, activate/deactivate and remove the entries shown on
 * the public /software/ page. Metadata lives in love/software.json; the
 * thumbnail uses the shared file-thumb store keyed by the entry id.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .field / .field-row /
 * .adm-switch-row / .adm-filepick / .admin-table / .admin-empty;
 * create/update, toggle, move and delete forms submit via data-live with
 * the repdoc:live-applied reload listener; no inline styles, no own style
 * block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/filemeta.php';
require_once dirname(__DIR__) . '/src/software.php';

const SOFTWARE_DESC_MAX = 800;

function software_admin_input(): array
{
    return [
        'name'        => (string) ($_POST['name'] ?? ''),
        'platform'    => (string) ($_POST['platform'] ?? 'other'),
        'version'     => (string) ($_POST['version'] ?? ''),
        'size'        => (string) ($_POST['size'] ?? ''),
        'description' => (string) ($_POST['description'] ?? ''),
        'url'         => (string) ($_POST['url'] ?? ''),
        'active'      => isset($_POST['active']),
    ];
}


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$swFinish = static function (string $url): void {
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

// ── POST: create / update / delete / move / toggle ──────────────────
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Session expired — please try again.');
        $swFinish('software.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = $action === 'update'
            ? strtolower(trim((string) ($_POST['id'] ?? '')))
            : null;
        $input = software_admin_input();
        $result = repdoc_software_save_entry($input, $id);

        if (!$result['ok']) {
            flash_set('error', $result['error']);
            $swFinish($id !== null && $id !== '' ? 'software.php?edit=' . rawurlencode($id) : 'software.php');
        }

        $savedId = $result['id'];
        $thumbNotes = [];
        $thumbUploaded = false;
        $thumb = $_FILES['thumb'] ?? null;

        if (is_array($thumb) && ($thumb['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$thumbOk, $thumbErr] = repdoc_file_thumb_save('software', $savedId, $thumb);
            if ($thumbOk) {
                $thumbUploaded = true;
                $thumbNotes[] = 'thumbnail saved';
            } else {
                $thumbNotes[] = 'thumbnail: ' . $thumbErr;
            }
        }

        if (!$thumbUploaded && !empty($_POST['remove_thumb'])) {
            repdoc_file_thumb_delete('software', $savedId);
            $thumbNotes[] = 'thumbnail removed';
        }

        $me = current_user();
        if ($me !== null) {
            log_usage((int) $me['id'], 'admin-software', 'ok', $action . ':' . $result['entry']['name']);
        }

        $thumbFailed = false;
        foreach ($thumbNotes as $note) {
            if (str_starts_with($note, 'thumbnail: ')) $thumbFailed = true;
        }
        $message = ($action === 'create' ? 'Software added' : 'Software updated')
            . ': ' . $result['entry']['name'];
        if ($thumbNotes !== []) $message .= ' · ' . implode(' · ', $thumbNotes);
        flash_set($thumbFailed ? 'warn' : 'ok', $message . '.');
        $swFinish('software.php');
    }

    $id = strtolower(trim((string) ($_POST['id'] ?? '')));

    if ($action === 'delete') {
        $entry = repdoc_software_find($id);
        if ($entry === null) {
            flash_set('error', 'Software entry not found.');
            $swFinish('software.php');
        }
        if (!repdoc_software_delete_entry($id)) {
            flash_set('error', 'Could not delete the entry. Check love/ permissions.');
            $swFinish('software.php');
        }
        repdoc_file_thumb_delete('software', $id);
        $me = current_user();
        if ($me !== null) log_usage((int) $me['id'], 'admin-software', 'ok', 'delete:' . $entry['name']);
        flash_set('ok', 'Deleted: ' . $entry['name'] . '.');
        $swFinish('software.php');
    }

    if ($action === 'move') {
        $direction = (string) ($_POST['direction'] ?? '');
        if (!repdoc_software_move_entry($id, $direction)) {
            flash_set('warn', 'Could not move that entry.');
        }
        $swFinish('software.php');
    }

    if ($action === 'toggle') {
        $entry = repdoc_software_find($id);
        if ($entry === null || !repdoc_software_toggle_entry($id)) {
            flash_set('error', 'Could not update the entry status.');
            $swFinish('software.php');
        }
        $me = current_user();
        if ($me !== null) log_usage((int) $me['id'], 'admin-software', 'ok', 'toggle:' . $entry['name']);
        flash_set('ok', ($entry['active'] ? 'Paused: ' : 'Activated: ') . $entry['name'] . '.');
        $swFinish('software.php');
    }

    flash_set('error', 'Unknown action.');
    $swFinish('software.php');
}

// ── GET: editor + list ──────────────────────────────────────────────
$editId = strtolower(trim((string) ($_GET['edit'] ?? '')));
$editEntry = $editId !== '' ? repdoc_software_find($editId) : null;
if ($editId !== '' && $editEntry === null) {
    flash_set('error', 'Software entry not found.');
    redirect('software.php');
}

$entries = repdoc_software_load_all();
$total = count($entries);
$activeCount = count(array_filter($entries, static fn(array $row): bool => !empty($row['active']) && !empty($row['valid'])));
$invalidCount = count(array_filter($entries, static fn(array $row): bool => empty($row['valid'])));
$platformsUsed = [];
foreach ($entries as $row) {
    $platformsUsed[$row['platform']] = true;
}

$isEdit = $editEntry !== null;
$form = $isEdit ? $editEntry : [
    'id'          => '',
    'name'        => '',
    'platform'    => 'windows',
    'version'     => '',
    'size'        => '',
    'description' => '',
    'url'         => '',
    'active'      => true,
];
$formThumb = $isEdit ? repdoc_file_thumb_url('software', (string) $form['id']) : '';

$platforms = repdoc_software_platforms();

admin_page_start('Software Downloads', 'software.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">প্রকাশনা</p>
        <h1 class="admin-title">সফটওয়্যার ডাউনলোড</h1>
        <p class="admin-sub">Manage the public /software/ list, thumbnails and external download links. No installer is hosted on Repdoc.</p>
    </div>
    <div class="admin-row-actions">
        <a class="btn btn-secondary btn-sm" href="../software/" target="_blank" rel="noopener">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-external"/></svg>
            View public page
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-grid"/></svg></span><span class="stat-text"><span class="k">Total entries</span><span class="v"><?= e(number_format($total)) ?></span><span class="s">সব সফটওয়্যার এন্ট্রি</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span><span class="stat-text"><span class="k">Live on site</span><span class="v"><?= e(number_format($activeCount)) ?></span><span class="s">পাবলিক পেজে আছে</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-layout"/></svg></span><span class="stat-text"><span class="k">Platforms in use</span><span class="v"><?= e(number_format(count($platformsUsed))) ?></span><span class="s">ব্যবহৃত প্ল্যাটফর্ম</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pulse"/></svg></span><span class="stat-text"><span class="k">Needs attention</span><span class="v"><?= e(number_format($invalidCount)) ?></span><span class="s"><?= $invalidCount > 0 ? 'যাচাই করা দরকার' : 'সব ঠিক আছে' ?></span></span></div>
</div>

<div class="panel">
    <div class="panel-head">
        <?= $isEdit ? 'Edit software' : 'Add software' ?>
        <span class="count"><?= $isEdit ? e($form['name']) : 'external download link' ?></span>
        <?php if ($isEdit): ?>
            <a class="panel-link" href="software.php">Back to add form</a>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <form method="post" action="software.php" enctype="multipart/form-data" data-live>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= e((string) $form['id']) ?>">
            <?php endif; ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

            <div class="field-row">
                <div class="field">
                    <label for="sw-name">Software name</label>
                    <input type="text" id="sw-name" name="name" required maxlength="120" value="<?= e((string) $form['name']) ?>" placeholder="e.g. VLC Media Player">
                </div>

                <div class="field">
                    <label for="sw-platform">Platform</label>
                    <select id="sw-platform" name="platform">
                        <?php foreach ($platforms as $key => $meta): ?>
                            <option value="<?= e($key) ?>"<?= $form['platform'] === $key ? ' selected' : '' ?>>
                                <?= e($meta['admin']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="sw-version">Version</label>
                    <input type="text" id="sw-version" name="version" maxlength="40" value="<?= e((string) $form['version']) ?>" placeholder="e.g. 3.0.21">
                    <span class="hint">optional</span>
                </div>

                <div class="field">
                    <label for="sw-size">Size</label>
                    <input type="text" id="sw-size" name="size" maxlength="40" value="<?= e((string) $form['size']) ?>" placeholder="e.g. 40 MB">
                    <span class="hint">optional</span>
                </div>
            </div>

            <div class="field">
                <label for="sw-url">Download URL</label>
                <input type="url" id="sw-url" name="url" required maxlength="1000" value="<?= e((string) $form['url']) ?>" placeholder="https://example.com/download/vlc.exe">
                <span class="hint">must be a full http(s) link</span>
            </div>

            <div class="field">
                <label for="sw-desc">Description</label>
                <textarea id="sw-desc" name="description" rows="3" maxlength="<?= SOFTWARE_DESC_MAX ?>" placeholder="এই সফটওয়্যারটি কী কাজে লাগবে, কোন প্ল্যাটফর্মে চলবে — সংক্ষেপে লিখুন…"><?= e((string) $form['description']) ?></textarea>
                <span class="hint">shown on the public card</span>
            </div>

            <div class="field">
                <label for="sw-thumb">Thumbnail</label>
                <?php if ($formThumb !== ''): ?>
                    <img src="<?= e($formThumb) ?>" alt="Current thumbnail" width="96" height="72" loading="lazy">
                <?php endif; ?>
                <span class="adm-filepick"><input type="file" id="sw-thumb" name="thumb" class="adm-file-input" accept="image/jpeg,image/png,image/webp,image/gif" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'ফাইল বাছা হয়নি';}"><label class="btn btn-secondary btn-sm" for="sw-thumb">ছবি বাছুন</label><span class="adm-file-name">ফাইল বাছা হয়নি</span></span>
                <span class="hint">JPG, PNG, WebP or GIF · max 2 MB · 4:3 recommended</span>
                <?php if ($formThumb !== ''): ?>
                    <label><input type="checkbox" name="remove_thumb" value="1"> Remove thumbnail</label>
                <?php endif; ?>
            </div>

            <label class="field adm-switch-row">
                <span class="adm-switch"><input type="checkbox" name="active" value="1"<?= !empty($form['active']) ? ' checked' : '' ?>><span class="track"></span></span>
                <span class="adm-switch-text">Published on the public /software/ page</span>
            </label>

            <div class="admin-row-actions">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Add software' ?></button>
                <?php if ($isEdit): ?>
                    <a class="btn btn-secondary" href="software.php">Cancel</a>
                <?php endif; ?>
            </div>
            <p class="admin-sub">Links open in a new tab. Repdoc never mirrors the installer.</p>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        All software
        <span class="count"><?= e(number_format($total)) ?> entries</span>
    </div>
    <?php if ($entries === []): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">download</span></div>
            <div class="ae-title">No software yet</div>
            <div class="ae-text">Add the first entry above.</div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead>
                    <tr><th>Software</th><th>Platform</th><th>Download</th><th>Size</th><th>Updated</th><th>Status</th><th>Order</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($entries as $row):
                    $platform = repdoc_software_platform_meta((string) $row['platform']);
                    $thumbUrl = repdoc_file_thumb_url('software', (string) $row['id']);
                    $host = repdoc_software_host((string) $row['url']);
                    $valid = !empty($row['valid']);
                    $active = !empty($row['active']);
                ?>
                    <tr>
                        <td class="admin-cell-title wrap">
                            <span class="admin-user-cell">
                                <?php if ($thumbUrl !== ''): ?>
                                    <img class="admin-thumb" src="<?= e($thumbUrl) ?>" alt="" width="44" height="32" loading="lazy">
                                <?php else: ?>
                                    <span class="admin-thumb is-none" aria-hidden="true"><img src="<?= e(repdoc_url('src/assets/image/file-logos/software.svg')) ?>" alt="" width="26" height="26" loading="lazy"></span>
                                <?php endif; ?>
                                <span>
                                    <span class="cell-name"><?= e((string) $row['name']) ?></span>
                                    <span class="cell-sub"><?= e($platform['admin']) ?><?= $row['version'] !== '' ? ' · v' . e((string) $row['version']) : '' ?></span>
                                </span>
                            </span>
                        </td>
                        <td data-label="Platform"><span class="admin-chip-status is-approved"><?= e($platform['label']) ?></span></td>
                        <td class="wrap" data-label="Download">
                            <?php if ($valid): ?>
                                <a class="cell-name" href="<?= e((string) $row['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($host) ?> ↗</a>
                            <?php else: ?>
                                <span class="cell-name"><?= e($host) ?></span>
                            <?php endif; ?>
                            <span class="cell-sub"><?= e((string) $row['url']) ?></span>
                            <?php if (!$valid): ?>
                                <span class="field-error"><?= e((string) ($row['error'] ?? 'Invalid entry.')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="num" data-label="Size"><?= e($row['size'] !== '' ? (string) $row['size'] : '—') ?></td>
                        <td data-label="Updated"><span class="cell-sub"><?= (int) $row['updated_at'] > 0 ? e(date('d-m-Y H:i', (int) $row['updated_at'])) : '—' ?></span></td>
                        <td data-label="Status">
                            <?php if (!$valid): ?>
                                <span class="admin-chip-status is-revoked">Invalid</span>
                            <?php else: ?>
                                <form method="post" action="software.php" data-live>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm">
                                        <?= $active ? 'Pause' : 'Activate' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td data-label="Order">
                            <form method="post" action="software.php" data-live>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="move">
                                <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                <span class="admin-row-actions">
                                    <button type="submit" class="admin-icon-btn" name="direction" value="up" aria-label="Move up" title="Move up"><span class="material-icons" aria-hidden="true">keyboard_arrow_up</span></button>
                                    <button type="submit" class="admin-icon-btn" name="direction" value="down" aria-label="Move down" title="Move down"><span class="material-icons" aria-hidden="true">keyboard_arrow_down</span></button>
                                </span>
                            </form>
                        </td>
                        <td class="admin-actions">
                            <span class="admin-row-actions">
                                <a class="btn btn-secondary btn-sm" href="software.php?edit=<?= e(rawurlencode((string) $row['id'])) ?>">Edit</a>
                                <form method="post" action="software.php" data-live data-confirm="এই সফটওয়্যার এন্ট্রিটি মুছে ফেলবেন? থাম্বনেইলও মুছে যাবে।" data-confirm-danger>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                    <button type="submit" class="admin-icon-btn is-danger" aria-label="Delete <?= e((string) $row['name']) ?>"><span class="material-icons" aria-hidden="true">delete</span></button>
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
        <ul>
            <li>Entries are stored in <code>love/software.json</code>; the public page updates immediately.</li>
            <li>Download links must be full <code>http://</code> or <code>https://</code> URLs. Unsafe schemes are rejected.</li>
            <li>Thumbnails are optional JPG, PNG, WebP or GIF files up to 2 MB.</li>
            <li>Use ↑ and ↓ to set the public order. Paused entries stay here but disappear from the public page.</li>
            <li>Repdoc does not host the installer — visitors open the publisher’s download page in a new tab.</li>
        </ul>
    </div>
</div>

<script>
(function () {
    /* Live submit refresh: the shell handler ignores res.refresh, so the
       page reloads itself after the toast (same pattern as admin/seo.php). */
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
