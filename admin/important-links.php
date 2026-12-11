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
$linksFinish = static function (string $url, array|string|null $field = null): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        $payload = [
            'ok'      => $flash !== null && $type !== 'error' && $field === null,
            'type'       => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url'     => $url,
        ];
        if (is_array($field) && $field !== []) $payload['fields'] = $field;
        elseif (is_string($field) && $field !== '') $payload['field'] = $field;
        admin_live_json($payload);
    }
    redirect($url);
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'সেশন শেষ হয়ে গেছে — আবার চেষ্টা করুন।');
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
    $fieldErrors = [];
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
        if (repdoc_link_text($row['title'], 120) === '') {
            $fieldErrors['title[' . $key . ']'] = 'লিংকের শিরোনাম দিন।';
        }
        if (repdoc_link_normalize_url(repdoc_link_raw_url($row['url'])) === '') {
            $fieldErrors['url[' . $key . ']'] = 'সঠিক https:// লিংক দিন।';
        }
        $rows[] = $row;
    }

    if ($action === 'delete' && $removed === 0) {
        flash_set('warn', 'মুছতে অন্তত একটি লিংক বেছে নিন।');
        $linksFinish('important-links.php');
    }

    $result = repdoc_links_save($rows);
    if (!$result['ok']) {
        flash_set('error', 'love/important_links.json লেখা যায়নি — ফোল্ডারের অনুমতি যাচাই করুন।');
        $linksFinish('important-links.php');
    }

    $parts = [];
    if ($removed > 0) {
        $parts[] = $removed . 'টি লিংক মোছা হয়েছে।';
    }
    $parts[] = $result['saved'] . 'টি লিংক সেভ হয়েছে।';
    if ($result['invalid'] > 0) {
        $parts[] = $result['invalid'] . 'টি এন্ট্রি যাচাই করা দরকার — চিহ্নিত ঘরগুলো ঠিক করুন।';
    }
    flash_set($result['invalid'] > 0 ? 'warn' : 'ok', implode(' ', $parts));
    $linksFinish('important-links.php', $fieldErrors !== [] ? $fieldErrors : null);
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

admin_page_start('গুরুত্বপূর্ণ লিংক', 'important-links.php');
admin_notice();
?>
<div class="admin-page-head">
    <div>
        <p class="kicker">প্রকাশনা</p>
        <h1 class="admin-title">গুরুত্বপূর্ণ লিংক</h1>
        <p class="admin-sub">পাবলিক ডিরেক্টরিতে দেখানো লিংক যোগ, এডিট, সাজানো ও সরানো এখান থেকে।</p>
    </div>
    <div class="admin-row-actions">
        <a class="btn btn-secondary btn-sm" href="../importantlinks/" target="_blank" rel="noopener">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-external"/></svg>
            পাবলিক পেজ দেখুন
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-link"/></svg></span><span class="stat-text"><span class="k">মোট সারি</span><span class="v"><?= e(number_format(count($links))) ?></span><span class="s">সব লিংক এন্ট্রি</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span><span class="stat-text"><span class="k">সাইটে লাইভ</span><span class="v"><?= e(number_format($validCount)) ?></span><span class="s">সাইটে দেখা যাচ্ছে</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pulse"/></svg></span><span class="stat-text"><span class="k">মনোযোগ দরকার</span><span class="v"><?= e(number_format($invalidCount)) ?></span><span class="s"><?= $invalidCount > 0 ? 'যাচাই করা দরকার' : 'সব ঠিক আছে' ?></span></span></div>
</div>

<div class="panel">
    <div class="panel-head">
        লিংক ডিরেক্টরি
        <span class="count"><?= e(number_format(count($links))) ?>টি সারি</span>
        <span class="count"><?= $lastUpdated > 0 ? 'হালনাগাদ ' . e(date('d M Y, H:i', $lastUpdated)) : 'এখনো প্রকাশিত হয়নি' ?></span>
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
                                    <label for="link-title-<?= e((string) $i) ?>">শিরোনাম</label>
                                    <input type="text" id="link-title-<?= e((string) $i) ?>" name="title[<?= e((string) $i) ?>]"
                                           value="<?= e((string) ($link['title'] ?? '')) ?>"
                                           maxlength="120" placeholder="যেমন: জাতীয় তথ্য বাতায়ন">
                                </div>
                                <div class="field">
                                    <label for="link-url-<?= e((string) $i) ?>">URL</label>
                                    <input type="text" id="link-url-<?= e((string) $i) ?>" name="url[<?= e((string) $i) ?>]"
                                           value="<?= e((string) ($link['url'] ?? '')) ?>"
                                           maxlength="1000" placeholder="https://example.gov.bd/"
                                           <?= $error !== '' ? 'aria-invalid="true" aria-describedby="link-err-' . e((string) $i) . '"' : '' ?>>
                                    <?php if ($error !== ''): ?>
                                        <span class="adm-field-error" id="link-err-<?= e((string) $i) ?>" role="alert"><?= e($error) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="field">
                                    <label for="link-cat-<?= e((string) $i) ?>">ক্যাটাগরি</label>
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
                                <label for="link-desc-<?= e((string) $i) ?>">বর্ণনা</label>
                                <textarea id="link-desc-<?= e((string) $i) ?>" name="desc[<?= e((string) $i) ?>]" rows="2" maxlength="400"
                                          placeholder="শিরোনামের নিচে দেখানো ছোট নোট (ঐচ্ছিক)"><?= e((string) ($link['desc'] ?? '')) ?></textarea>
                            </div>
                            <div class="admin-row-actions">
                                <button type="submit" class="btn btn-danger btn-sm" name="remove[<?= e((string) $i) ?>]" value="1" data-remove-row>সরান</button>
                                <button type="button" class="admin-icon-btn" data-move="up" aria-label="«<?= e((string) ($link['title'] ?? '')) ?>» উপরে সরান" title="উপরে সরান"><span class="material-icons" aria-hidden="true">keyboard_arrow_up</span></button>
                                <button type="button" class="admin-icon-btn" data-move="down" aria-label="«<?= e((string) ($link['title'] ?? '')) ?>» নিচে সরান" title="নিচে সরান"><span class="material-icons" aria-hidden="true">keyboard_arrow_down</span></button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="admin-empty" id="linksEmptyNote"<?= $links !== [] ? ' hidden' : '' ?>>
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">link</span></div>
                <div class="ae-title">এখনো কোনো লিংক নেই</div>
                <div class="ae-text">“লিংক যোগ করুন” দিয়ে প্রথম সারিটি তৈরি করুন।</div>
            </div>

            <div class="admin-row-actions">
                <button type="button" class="btn btn-secondary" id="linkAdd"><span class="material-icons" aria-hidden="true">add</span> লিংক যোগ করুন</button>
                <button type="submit" class="btn btn-primary" name="action" value="save">লিংক সেভ করুন</button>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">লিংকের নিয়ম</div>
    <div class="panel-body">
        <ul>
            <li>বাইরের সাইটের জন্য পুরো <code>https://</code> ঠিকানা দিন; <code>/</code> দিয়ে শুরু সাইট-আপেক্ষিক পথও চলবে।</li>
            <li>শুধু <code>http</code> ও <code>https</code> লিংক গ্রহণ করা হয়। অনিরাপদ স্কিম বাতিল হয়।</li>
            <li>ভুল সারি এখানে দেখা ও এডিট করা যাবে, কিন্তু পাবলিক পেজে দেখাবে না।</li>
            <li>↑ ও ↓ দিয়ে সারির ক্রম বদলান — পাবলিক পেজে এই ক্রমই থাকবে। “সরান” চাপলে সারিটি তালিকা থেকে সরে যাবে; শেষে “লিংক সেভ করুন” চাপলেই পরিবর্তন প্রকাশিত হবে।</li>
        </ul>
    </div>
</div>

<template id="linkRowTemplate">
    <div class="link-row panel">
        <div class="panel-body">
            <div class="field-row">
                <div class="field">
                    <label for="link-title-__key__">শিরোনাম</label>
                    <input type="text" id="link-title-__key__" name="title[__key__]" value="" maxlength="120" placeholder="যেমন: জাতীয় তথ্য বাতায়ন">
                </div>
                <div class="field">
                    <label for="link-url-__key__">URL</label>
                    <input type="text" id="link-url-__key__" name="url[__key__]" value="" maxlength="1000" placeholder="https://example.gov.bd/">
                </div>
                <div class="field">
                    <label for="link-cat-__key__">ক্যাটাগরি</label>
                    <select id="link-cat-__key__" name="category[__key__]">
                        <?php foreach (repdoc_link_categories() as $key => $meta): ?>
                            <option value="<?= e($key) ?>"<?= $key === 'other' ? ' selected' : '' ?>><?= e($meta['admin']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="link-desc-__key__">বর্ণনা</label>
                <textarea id="link-desc-__key__" name="desc[__key__]" rows="2" maxlength="400"
                          placeholder="শিরোনামের নিচে দেখানো ছোট নোট (ঐচ্ছিক)"></textarea>
            </div>
            <div class="admin-row-actions">
                <button type="submit" class="btn btn-danger btn-sm" name="remove[__key__]" value="1" data-remove-row>সরান</button>
                <button type="button" class="admin-icon-btn" data-move="up" aria-label="লিংক উপরে সরান" title="উপরে সরান"><span class="material-icons" aria-hidden="true">keyboard_arrow_up</span></button>
                <button type="button" class="admin-icon-btn" data-move="down" aria-label="লিংক নিচে সরান" title="নিচে সরান"><span class="material-icons" aria-hidden="true">keyboard_arrow_down</span></button>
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

    var liveNote = document.createElement('p');
    liveNote.className = 'admin-sr-only';
    liveNote.setAttribute('aria-live', 'polite');
    rows.parentNode.insertBefore(liveNote, rows);

    function syncEmpty() {
        if (emptyNote) emptyNote.hidden = rows.querySelector('.link-row') !== null;
        var all = rows.querySelectorAll('.link-row');
        all.forEach(function (row, i) {
            var up = row.querySelector('[data-move="up"]');
            var down = row.querySelector('[data-move="down"]');
            if (up) up.disabled = i === 0;
            if (down) down.disabled = i === all.length - 1;
        });
    }

    function rowTitle(row) {
        var input = row.querySelector('input[name^="title"]');
        return input && input.value.trim() !== '' ? input.value.trim() : 'নতুন লিংক';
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
        /* Remove: one consistent pattern for saved and new rows alike.
           With JS the row leaves the list only after a named confirm and
           nothing is published until “লিংক সেভ করুন” — other rows'
           unsaved edits are never silently saved. Without JS the same
           button still submits remove[...] to the server as before. */
        var removeBtn = event.target.closest('[data-remove-row]');
        if (removeBtn) {
            event.preventDefault();
            var removeRow = removeBtn.closest('.link-row');
            if (!removeRow) return;
            var name = rowTitle(removeRow);
            var doRemove = function (yes) {
                if (!yes) return;
                var next = removeRow.nextElementSibling || removeRow.previousElementSibling;
                removeRow.remove();
                syncEmpty();
                liveNote.textContent = '«' + name + '» তালিকা থেকে সরানো হয়েছে। প্রকাশ করতে লিংক সেভ করুন চাপুন।';
                if (window.repdocToast) repdocToast('«' + name + '» সরানো হয়েছে — প্রকাশ করতে “লিংক সেভ করুন” চাপুন।', 'warn');
                var target = next ? next.querySelector('input[name^="title"]') : addButton;
                if (target) target.focus();
            };
            if (window.repdocConfirm) {
                repdocConfirm('«' + name + '» লিংকটি তালিকা থেকে সরিয়ে দেবেন? সেভ না করা পর্যন্ত প্রকাশিত তালিকা বদলাবে না।',
                    { danger: true, okLabel: 'সরিয়ে দিন' }).then(doRemove);
            } else { doRemove(true); }
            return;
        }

        var button = event.target.closest('[data-move]');
        if (!button) return;

        var row = button.closest('.link-row');
        if (!row) return;

        if (button.getAttribute('data-move') === 'up' && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
        } else if (button.getAttribute('data-move') === 'down' && row.nextElementSibling) {
            rows.insertBefore(row.nextElementSibling, row);
        } else {
            return;
        }
        syncEmpty();
        var all = rows.querySelectorAll('.link-row');
        liveNote.textContent = '«' + rowTitle(row) + '» এখন ' + (Array.prototype.indexOf.call(all, row) + 1) + ' নম্বরে।';
        /* Keep keyboard focus on the move control; if it just became
           disabled at the edge, hand focus to its pair. */
        if (!button.disabled) button.focus();
        else {
            var pair = row.querySelector('[data-move="' + (button.getAttribute('data-move') === 'up' ? 'down' : 'up') + '"]');
            if (pair) pair.focus();
        }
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
