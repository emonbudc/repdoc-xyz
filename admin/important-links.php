<?php
declare(strict_types=1);

/**
 * Repdoc — admin: important links directory.
 * Add, edit, reorder and remove the links shown on importantlinks/.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .panel / .field /
 * .field-row / .admin-icon-btn / .admin-row-actions / .admin-empty;
 * the form submits via data-live with the repdoc:live-applied reload
 * listener; no inline styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/links.php';


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$linksFinish = static function (string $url): void {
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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Session expired — please try again.');
        $linksFinish('important-links.php');
    }

    $action  = (string) ($_POST['action'] ?? 'save');
    $titles  = $_POST['title'] ?? [];
    $urls    = $_POST['url'] ?? [];
    $descs   = $_POST['desc'] ?? [];
    $cats    = $_POST['category'] ?? [];
    $removes = $_POST['remove'] ?? [];

    if (!is_array($titles))  $titles = [];
    if (!is_array($urls))    $urls = [];
    if (!is_array($descs))   $descs = [];
    if (!is_array($cats))    $cats = [];
    if (!is_array($removes)) $removes = [];

    $rows = [];
    $removed = 0;
    foreach ($titles as $key => $title) {
        $key = (string) $key;
        if (isset($removes[$key]) && (string) $removes[$key] !== '') {
            $removed++;
            continue;
        }

        $row = [
            'title'    => (string) $title,
            'url'      => (string) ($urls[$key] ?? ''),
            'desc'     => (string) ($descs[$key] ?? ''),
            'category' => (string) ($cats[$key] ?? 'other'),
        ];
        if (repdoc_link_text($row['title'], 120) === ''
            && repdoc_link_raw_url($row['url']) === ''
            && repdoc_link_text($row['desc'], 400) === '') {
            continue;
        }
        $rows[] = $row;
    }

    if ($action === 'delete' && $removed === 0) {
        flash_set('warn', 'Check at least one link to delete.');
        $linksFinish('important-links.php');
    }

    $result = repdoc_links_save($rows);
    if (!$result['ok']) {
        flash_set('error', 'Could not write love/important_links.json. Check that the folder is writable.');
        $linksFinish('important-links.php');
    }

    $parts = [];
    if ($removed > 0) {
        $parts[] = 'Deleted ' . $removed . ' ' . ($removed === 1 ? 'link' : 'links') . '.';
    }
    $parts[] = 'Saved ' . $result['saved'] . ' ' . ($result['saved'] === 1 ? 'link' : 'links') . '.';
    if ($result['invalid'] > 0) {
        $parts[] = $result['invalid'] . ' ' . ($result['invalid'] === 1 ? 'entry needs' : 'entries need') . ' attention.';
    }
    flash_set($result['invalid'] > 0 ? 'warn' : 'ok', implode(' ', $parts));
    $linksFinish('important-links.php');
}

$links = repdoc_links_load();
$validCount = 0;
foreach ($links as $link) {
    if (!empty($link['valid'])) $validCount++;
}
$invalidCount = count($links) - $validCount;
$displayLinks = $links !== [] ? $links : [[
    'title' => '', 'url' => '', 'desc' => '', 'category' => 'other', 'valid' => false, 'error' => '',
]];
$lastUpdated = repdoc_links_last_updated();

admin_page_start('Important Links', 'important-links.php');
admin_notice();
?>
<div class="admin-page-head">
    <div>
        <p class="kicker">Publishing</p>
        <h1 class="admin-title">Important Links</h1>
        <p class="admin-sub">Add, edit, reorder and remove the links shown on the public directory.</p>
    </div>
    <div class="admin-row-actions">
        <a class="btn btn-secondary btn-sm" href="../importantlinks/" target="_blank" rel="noopener">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-external"/></svg>
            View public page
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-link"/></svg></span><span class="stat-text"><span class="k">Total rows</span><span class="v"><?= e(number_format(count($links))) ?></span><span class="s">সব লিংক এন্ট্রি</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span><span class="stat-text"><span class="k">Live on site</span><span class="v"><?= e(number_format($validCount)) ?></span><span class="s">সাইটে দেখা যাচ্ছে</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pulse"/></svg></span><span class="stat-text"><span class="k">Needs attention</span><span class="v"><?= e(number_format($invalidCount)) ?></span><span class="s"><?= $invalidCount > 0 ? 'যাচাই করা দরকার' : 'সব ঠিক আছে' ?></span></span></div>
</div>

<div class="panel">
    <div class="panel-head">
        Link directory
        <span class="count"><?= e(number_format(count($links))) ?> rows</span>
        <span class="count"><?= $lastUpdated > 0 ? 'Updated ' . e(date('d M Y, H:i', $lastUpdated)) : 'Not published yet' ?></span>
    </div>
    <div class="panel-body">
        <form method="post" action="important-links.php" id="linksForm" data-live>
            <?= csrf_field() ?>

            <div class="link-editor" id="linkRows">
                <?php foreach ($displayLinks as $i => $link): ?>
                    <?php
                    $error = (string) ($link['error'] ?? '');
                    $category = repdoc_link_category((string) ($link['category'] ?? 'other'));
                    ?>
                    <div class="link-row panel">
                        <div class="panel-body">
                            <div class="field-row">
                                <div class="field">
                                    <label for="link-title-<?= e((string) $i) ?>">Title</label>
                                    <input type="text" id="link-title-<?= e((string) $i) ?>" name="title[<?= e((string) $i) ?>]"
                                           value="<?= e((string) ($link['title'] ?? '')) ?>"
                                           maxlength="120" placeholder="e.g. জাতীয় তথ্য বাতায়ন">
                                </div>
                                <div class="field">
                                    <label for="link-url-<?= e((string) $i) ?>">URL</label>
                                    <input type="text" id="link-url-<?= e((string) $i) ?>" name="url[<?= e((string) $i) ?>]"
                                           value="<?= e((string) ($link['url'] ?? '')) ?>"
                                           maxlength="1000" placeholder="https://example.gov.bd/">
                                    <?php if ($error !== ''): ?>
                                        <span class="field-error"><?= e($error) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="field">
                                    <label for="link-cat-<?= e((string) $i) ?>">Category</label>
                                    <select id="link-cat-<?= e((string) $i) ?>" name="category[<?= e((string) $i) ?>]">
                                        <?php foreach (repdoc_link_categories() as $key => $meta): ?>
                                            <option value="<?= e($key) ?>"<?= $category === $key ? ' selected' : '' ?>>
                                                <?= e($meta['admin']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="field">
                                <label for="link-desc-<?= e((string) $i) ?>">Description</label>
                                <textarea id="link-desc-<?= e((string) $i) ?>" name="desc[<?= e((string) $i) ?>]" rows="2" maxlength="400"
                                          placeholder="Short note shown under the link title (optional)"><?= e((string) ($link['desc'] ?? '')) ?></textarea>
                            </div>
                            <div class="admin-row-actions">
                                <button type="submit" class="btn btn-danger btn-sm" name="remove[<?= e((string) $i) ?>]" value="1" data-confirm="এই লিংকটি সরিয়ে দেবেন?" data-confirm-danger>সরান</button>
                                <button type="button" class="admin-icon-btn" data-move="up" aria-label="Move link up" title="Move up"><span class="material-icons" aria-hidden="true">keyboard_arrow_up</span></button>
                                <button type="button" class="admin-icon-btn" data-move="down" aria-label="Move link down" title="Move down"><span class="material-icons" aria-hidden="true">keyboard_arrow_down</span></button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="admin-empty" id="linksEmptyNote"<?= $links !== [] ? ' hidden' : '' ?>>
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">link</span></div>
                <div class="ae-title">No links yet</div>
                <div class="ae-text">Use “Add link” to create the first row.</div>
            </div>

            <div class="admin-row-actions">
                <button type="button" class="btn btn-secondary" id="linkAdd"><span class="material-icons" aria-hidden="true">add</span> Add link</button>
                <button type="submit" class="btn btn-primary" name="action" value="save">Save links</button>
                <button type="submit" class="btn btn-secondary" name="action" value="delete"
                        data-confirm="বাছাই করা লিংকগুলো মুছে ফেলবেন?" data-confirm-danger>বাছাই করা মুছুন</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Link rules</div>
    <div class="panel-body">
        <ul>
            <li>Use a full <code>https://</code> address for external sites; site-relative paths starting with <code>/</code> also work.</li>
            <li>Only <code>http</code> and <code>https</code> links are accepted. Unsafe schemes are rejected.</li>
            <li>Invalid rows stay visible and editable here, but they are not shown on the public page.</li>
            <li>Use ↑ and ↓ to reorder rows — the public page keeps this order. Check “Remove” and save to delete.</li>
        </ul>
    </div>
</div>

<template id="linkRowTemplate">
    <div class="link-row panel">
        <div class="panel-body">
            <div class="field-row">
                <div class="field">
                    <label for="link-title-__key__">Title</label>
                    <input type="text" id="link-title-__key__" name="title[__key__]" value="" maxlength="120" placeholder="e.g. জাতীয় তথ্য বাতায়ন">
                </div>
                <div class="field">
                    <label for="link-url-__key__">URL</label>
                    <input type="text" id="link-url-__key__" name="url[__key__]" value="" maxlength="1000" placeholder="https://example.gov.bd/">
                </div>
                <div class="field">
                    <label for="link-cat-__key__">Category</label>
                    <select id="link-cat-__key__" name="category[__key__]">
                        <?php foreach (repdoc_link_categories() as $key => $meta): ?>
                            <option value="<?= e($key) ?>"<?= $key === 'other' ? ' selected' : '' ?>><?= e($meta['admin']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="link-desc-__key__">Description</label>
                <textarea id="link-desc-__key__" name="desc[__key__]" rows="2" maxlength="400"
                          placeholder="Short note shown under the link title (optional)"></textarea>
            </div>
            <div class="admin-row-actions">
                <label>
                    <input type="checkbox" name="remove[__key__]" value="1">
                    Remove
                </label>
                <button type="button" class="admin-icon-btn" data-move="up" aria-label="Move link up" title="Move up"><span class="material-icons" aria-hidden="true">keyboard_arrow_up</span></button>
                <button type="button" class="admin-icon-btn" data-move="down" aria-label="Move link down" title="Move down"><span class="material-icons" aria-hidden="true">keyboard_arrow_down</span></button>
            </div>
        </div>
    </div>
</template>

<script>
(function () {
    'use strict';

    var rows = document.getElementById('linkRows');
    var template = document.getElementById('linkRowTemplate');
    var addButton = document.getElementById('linkAdd');
    var emptyNote = document.getElementById('linksEmptyNote');
    var counter = 0;

    if (!rows || !template || !addButton) return;

    function syncEmpty() {
        if (emptyNote) emptyNote.hidden = rows.querySelector('.link-row') !== null;
    }

    addButton.addEventListener('click', function () {
        var key = 'new-' + (++counter);
        var wrapper = document.createElement('div');
        wrapper.innerHTML = template.innerHTML.replace(/__key__/g, key).trim();
        var row = wrapper.firstElementChild;
        if (!row) return;

        rows.appendChild(row);
        syncEmpty();
        var firstInput = row.querySelector('input[name^="title"]');
        if (firstInput) firstInput.focus();
    });

    rows.addEventListener('click', function (event) {
        var button = event.target.closest('[data-move]');
        if (!button) return;

        var row = button.closest('.link-row');
        if (!row) return;

        if (button.getAttribute('data-move') === 'up' && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
        } else if (button.getAttribute('data-move') === 'down' && row.nextElementSibling) {
            rows.insertBefore(row.nextElementSibling, row);
        }
        syncEmpty();

        var firstInput = row.querySelector('input[name^="title"]');
        if (firstInput) firstInput.focus();
    });

    syncEmpty();

    /* Live submit refresh: the shell handler ignores res.refresh, so the
       page reloads itself after the toast (same pattern as admin/seo.php). */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>
<?php admin_page_end(); ?>
