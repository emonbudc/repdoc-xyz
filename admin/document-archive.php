<?php
declare(strict_types=1);

/**
 * Repdoc — admin: UDC document archive editor.
 *
 * Manages the content items (cards) and their links on the archive landing
 * page Entrepreneur/panel/landing.php: title, description, category, stamp,
 * icon, tint, and the target (a blank file in Entrepreneur/data, an external
 * link, a live prottoyon generator type, or another page on this site).
 *
 * Rows live in love/archive_items.json (src/archive.php); the public archive
 * page reads the same file, so saving here changes the live page immediately.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .panel / .field /
 * .field-row / .admin-chip-status / .admin-icon-btn / .admin-row-actions;
 * the kind-conditional field hiding moved from page CSS to the page JS
 * (hidden attribute, same rules); the form submits via data-live with
 * the repdoc:live-applied reload listener; no inline styles, no own
 * style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/archive.php';

/** Posted row fields: input name => stored key. */
const ARCHIVE_FIELDS = [
    'title'  => 'title',
    'desc'   => 'desc',
    'cat'    => 'cat',
    'tag'    => 'tag',
    'icon'   => 'icon',
    'tint'   => 'tint',
    'kind'   => 'kind',
    'file'   => 'file',
    'url'    => 'url',
    'type'   => 'type',
    'meta'   => 'meta',
    'alabel' => 'action',
    'bn'     => 'bn',
];


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$daFinish = static function (string $url): void {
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
        flash_set('error', 'সেশন শেষ হয়ে গেছে — আবার চেষ্টা করুন।');
        $daFinish('document-archive.php');
    }

    $action = (string) ($_POST['action'] ?? 'save');

    // G3-01: move up/down saves ONLY the reorder of stored rows;
    // unsaved edits/removes in the same submit are not applied.
    $moveUp = (string) ($_POST['move_up'] ?? '');
    $moveDown = (string) ($_POST['move_down'] ?? '');
    if ($moveUp !== '' || $moveDown !== '') {
        $stored = repdoc_archive_items();
        $target = $moveUp !== '' ? $moveUp : $moveDown;
        foreach ($stored as $i => $row) {
            if ((string) $i !== $target) continue;
            $swap = $moveUp !== '' ? $i - 1 : $i + 1;
            if ($swap >= 0 && $swap < count($stored)) {
                $tmp = $stored[$swap]; $stored[$swap] = $stored[$i]; $stored[$i] = $tmp;
            }
            break;
        }
        $clean = [];
        foreach ($stored as $row) { unset($row['_key']); $clean[] = $row; }
        $result = repdoc_archive_save($clean);
        flash_set($result['ok'] ? 'ok' : 'error', $result['ok']
            ? 'ক্রম বদলানো হয়েছে। বাকি অসংরক্ষিত বদল সেভ হয়নি — সেভ বাটনে চাপুন।'
            : 'ক্রম বদলানো যায়নি — আবার চেষ্টা করুন।');
        $daFinish('document-archive.php');
    }
    $titles = $_POST['title'] ?? [];
    $removes = $_POST['remove'] ?? [];
    if (!is_array($titles)) $titles = [];
    if (!is_array($removes)) $removes = [];

    $rows = [];
    foreach (array_keys($titles) as $key) {
        $key = (string) $key;
        $row = ['_key' => $key];
        foreach (ARCHIVE_FIELDS as $input => $field) {
            $values = $_POST[$input] ?? [];
            $row[$field] = is_array($values) ? (string) ($values[$key] ?? '') : '';
        }
        // A brand-new row with nothing typed into it is discarded.
        if (trim($row['title']) === '' && trim($row['desc']) === '' && trim($row['file']) === '' && trim($row['url']) === '') {
            continue;
        }
        $rows[] = $row;
    }

    // Reorder: one step per submit, before anything is deleted.
    $up   = (string) ($_POST['move_up'] ?? '');
    $down = (string) ($_POST['move_down'] ?? '');
    if ($up !== '' || $down !== '') {
        $target = $up !== '' ? $up : $down;
        foreach ($rows as $i => $row) {
            if ($row['_key'] !== $target) continue;
            $swap = $up !== '' ? $i - 1 : $i + 1;
            if ($swap >= 0 && $swap < count($rows)) {
                $tmp = $rows[$swap];
                $rows[$swap] = $rows[$i];
                $rows[$i] = $tmp;
            }
            break;
        }
    }

    $removed = 0;
    $kept = [];
    foreach ($rows as $row) {
        if (isset($removes[$row['_key']]) && (string) $removes[$row['_key']] !== '') {
            $removed++;
            continue;
        }
        unset($row['_key']);
        $kept[] = $row;
    }

    if ($action === 'delete' && $removed === 0) {
        flash_set('warn', 'কোনো আইটেম বাছাই করা হয়নি — বাদ দেওয়ার ঘরটা টিক দিন।');
        $daFinish('document-archive.php');
    }

    $result = repdoc_archive_save($kept);
    if (!$result['ok']) {
        flash_set('error', 'love/archive_items.json লেখা যায়নি — ফোল্ডারটা লেখার অনুমতি পাচ্ছে কি না দেখুন।');
        $daFinish('document-archive.php');
    }

    $parts = [];
    if ($removed > 0)  $parts[] = $removed . 'টি আইটেম বাদ দেওয়া হয়েছে।';
    $parts[] = 'সেভ হয়েছে ' . $result['saved'] . 'টি আইটেম।';
    if ($result['invalid'] > 0) {
        $parts[] = $result['invalid'] . 'টি আইটেমে নজর দেওয়া দরকার (লাল চিহ্ন দেখুন)।';
    }
    flash_set($result['invalid'] > 0 ? 'warn' : 'ok', implode(' ', $parts));
    $daFinish('document-archive.php');
}

$items = repdoc_archive_items();
$rows  = $items !== [] ? $items : [[
    'title' => '', 'desc' => '', 'cat' => 'certificate', 'tag' => '', 'icon' => 'i-file', 'tint' => 'tint-blue',
    'kind' => 'download', 'file' => '', 'url' => '', 'type' => 'birth', 'meta' => '', 'action' => '',
    'bn' => '', 'valid' => false, 'error' => '',
]];

$stats = ['total' => count($items), 'certificate' => 0, 'prottoyon' => 0, 'download' => 0, 'external' => 0, 'generator' => 0, 'page' => 0, 'missing' => 0];
foreach ($items as $item) {
    if (isset($stats[$item['cat']]))  $stats[$item['cat']]++;
    if (isset($stats[$item['kind']])) $stats[$item['kind']]++;
    if ($item['kind'] === 'download' && !repdoc_archive_file_ok((string) $item['file'])) $stats['missing']++;
}

$dataFiles  = repdoc_archive_files();
$categories = repdoc_archive_categories();
$kinds      = repdoc_archive_kinds();
$icons      = repdoc_archive_icons();
$tints      = repdoc_archive_tints();
$genGroups  = [];
foreach (repdoc_archive_generator_types() as $key => $meta) {
    $genGroups[(string) $meta['group']][(string) $key] = (string) $meta['label'];
}
$updatedAt  = repdoc_archive_last_updated();

/** One editor row. Keeps PHP and JS rendering identical. */
function archive_row_html(string $key, array $item, array $ctx): void
{
    $cats = $ctx['cats']; $kinds = $ctx['kinds']; $icons = $ctx['icons']; $tints = $ctx['tints']; $genGroups = $ctx['gen'];
    $valid = !empty($item['valid']);
    $name = static fn(string $field): string => $field . '[' . e($key) . ']';
    ?>
    <div class="da-item panel" data-kind="<?= e((string) $item['kind']) ?>">
        <div class="panel-head">
            <span class="cell-name"><?= e((string) ($item['title'] !== '' ? $item['title'] : 'নতুন আইটেম')) ?></span>
            <span class="admin-chip-status is-approved" data-kind-pill><?= e((string) ($kinds[(string) $item['kind']] ?? '')) ?></span>
            <?php if (!$valid && (string) $item['error'] !== ''): ?>
                <span class="admin-chip-status is-revoked"><?= e((string) $item['error']) ?></span>
            <?php endif; ?>
            <span class="admin-row-actions">
                <button type="submit" class="admin-icon-btn" name="move_up" value="<?= e($key) ?>" title="উপরে নিন" aria-label="উপরে নিন"><span class="material-icons" aria-hidden="true">keyboard_arrow_up</span></button>
                <button type="submit" class="admin-icon-btn" name="move_down" value="<?= e($key) ?>" title="নিচে নিন" aria-label="নিচে নিন"><span class="material-icons" aria-hidden="true">keyboard_arrow_down</span></button>
                <button type="submit" class="btn btn-danger btn-sm" name="remove[<?= e($key) ?>]" value="1" data-confirm="‘<?= e((string) ($item['title'] !== '' ? $item['title'] : 'নতুন আইটেম')) ?>’ আইটেমটি বাদ দেবেন? বাকি সব পরিবর্তনও একসঙ্গে সেভ হবে।" data-confirm-danger>বাদ দিন</button>
            </span>
        </div>

        <div class="panel-body">
            <div class="field-row">
                <div class="field">
                    <label for="da-title-<?= e($key) ?>">নাম (কার্ডের শিরোনাম)</label>
                    <input type="text" id="da-title-<?= e($key) ?>" name="<?= $name('title') ?>" value="<?= e((string) $item['title']) ?>" maxlength="120">
                </div>
                <div class="field">
                    <label for="da-desc-<?= e($key) ?>">বর্ণনা</label>
                    <input type="text" id="da-desc-<?= e($key) ?>" name="<?= $name('desc') ?>" value="<?= e((string) $item['desc']) ?>" maxlength="300">
                </div>
                <div class="field">
                    <label for="da-cat-<?= e($key) ?>">বিভাগ</label>
                    <select id="da-cat-<?= e($key) ?>" name="cat[<?= e($key) ?>]">
                        <?php foreach ($cats as $value => $meta): ?>
                            <option value="<?= e((string) $value) ?>"<?= $item['cat'] === $value ? ' selected' : '' ?>><?= e((string) $meta['admin']) ?> · <?= e((string) $meta['bn']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="da-tag-<?= e($key) ?>">স্ট্যাম্প</label>
                    <input type="text" id="da-tag-<?= e($key) ?>" name="<?= $name('tag') ?>" value="<?= e((string) $item['tag']) ?>" maxlength="40">
                </div>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="da-kind-<?= e($key) ?>">ধরন (লিংক কোথায় যাবে)</label>
                    <select id="da-kind-<?= e($key) ?>" name="kind[<?= e($key) ?>]" data-kind-select>
                        <?php foreach ($kinds as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $item['kind'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" data-when="download">
                    <label for="da-file-<?= e($key) ?>">ফাইল (Entrepreneur/data)</label>
                    <input type="text" id="da-file-<?= e($key) ?>" name="<?= $name('file') ?>" value="<?= e((string) $item['file']) ?>" list="da-files" maxlength="160" placeholder="oldblank.PNG">
                </div>
                <div class="field" data-when="external page">
                    <label for="da-url-<?= e($key) ?>">লিংক (https://… অথবা সাইটের পাথ যেমন genaretor/certificate/)</label>
                    <input type="text" id="da-url-<?= e($key) ?>" name="<?= $name('url') ?>" value="<?= e((string) $item['url']) ?>" maxlength="1000" placeholder="https://drive.google.com/…">
                </div>
                <div class="field" data-when="generator">
                    <label for="da-type-<?= e($key) ?>">জেনারেটর টাইপ</label>
                    <select id="da-type-<?= e($key) ?>" name="type[<?= e($key) ?>]">
                        <?php foreach ($genGroups as $group => $options): ?>
                            <optgroup label="<?= e($group) ?>">
                                <?php foreach ($options as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= $item['type'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="da-icon-<?= e($key) ?>">আইকন</label>
                    <select id="da-icon-<?= e($key) ?>" name="icon[<?= e($key) ?>]">
                        <?php foreach ($icons as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $item['icon'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="da-tint-<?= e($key) ?>">রং</label>
                    <select id="da-tint-<?= e($key) ?>" name="tint[<?= e($key) ?>]">
                        <?php foreach ($tints as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $item['tint'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="da-alabel-<?= e($key) ?>">বাটনের লেখা</label>
                    <input type="text" id="da-alabel-<?= e($key) ?>" name="<?= $name('alabel') ?>" value="<?= e((string) $item['action']) ?>" maxlength="40" placeholder="ডাউনলোড">
                </div>
                <div class="field">
                    <label for="da-meta-<?= e($key) ?>">মেটা লাইন</label>
                    <input type="text" id="da-meta-<?= e($key) ?>" name="<?= $name('meta') ?>" value="<?= e((string) $item['meta']) ?>" maxlength="80" placeholder="ডাউনলোডে ফাইলের সাইজ নিজে বসে">
                </div>
                <div class="field">
                    <label for="da-bn-<?= e($key) ?>">বাংলা সার্চ শব্দ</label>
                    <input type="text" id="da-bn-<?= e($key) ?>" name="<?= $name('bn') ?>" value="<?= e((string) $item['bn']) ?>" maxlength="200" placeholder="যেমন: জন্ম সনদ জন্মনিবন্ধন">
                </div>
            </div>
        </div>
    </div>
    <?php
}

admin_page_start('ডকুমেন্ট আর্কাইভ', 'document-archive.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <span class="kicker">কনটেন্ট</span>
        <h1 class="admin-title">ডকুমেন্ট আর্কাইভ</h1>
        <p class="admin-sub">
            ডকুমেন্ট আর্কাইভ পেজের (Entrepreneur/panel/landing.php) কার্ড, লিংক, আইকন আর রং এখান থেকে বদলান।
            সেভ করলেই লাইভ পেজে দেখা যাবে। ফাইল দিতে হবে <code>Entrepreneur/data/</code> ফোল্ডারে।
        </p>
    </div>
    <div class="admin-row-actions">
        <a class="btn btn-secondary" href="../Entrepreneur/panel/landing.php" target="_blank" rel="noopener">ভিজিট সাইট</a>
        <button type="submit" form="daForm" class="btn btn-primary">সেভ করুন</button>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-grid"/></svg></span><span class="stat-text"><span class="k">মোট আইটেম</span><span class="v"><?= (int) $stats['total'] ?></span><span class="s">আর্কাইভের সব এন্ট্রি</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-file"/></svg></span><span class="stat-text"><span class="k">সার্টিফিকেট</span><span class="v"><?= (int) $stats['certificate'] ?></span><span class="s">সার্টিফিকেট আইটেম</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span><span class="stat-text"><span class="k">প্রত্যয়ন</span><span class="v"><?= (int) $stats['prottoyon'] ?></span><span class="s">প্রত্যয়ন আইটেম</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-layout"/></svg></span><span class="stat-text"><span class="k">জেনারেটর</span><span class="v"><?= (int) $stats['generator'] ?></span><span class="s">জেনারেটর আইটেম</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-download"/></svg></span><span class="stat-text"><span class="k">ফাইল ডাউনলোড</span><span class="v"><?= (int) $stats['download'] ?></span><span class="s">ডাউনলোড আইটেম</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-search"/></svg></span><span class="stat-text"><span class="k">ফাইল পাওয়া যায়নি</span><span class="v"><?= (int) $stats['missing'] ?></span><span class="s"><?= $stats['missing'] > 0 ? 'যাচাই করা দরকার' : 'সব ফাইল ঠিক আছে' ?></span></span></div>
</div>

<form class="panel" id="daForm" method="post" action="document-archive.php" data-live>
    <div class="panel-head">
        কার্ড তালিকা
        <span class="count"><?= count($rows) ?> আইটেম</span>
        <?php if ($updatedAt > 0): ?>
            <span class="count">হালনাগাদ <?= e(date('d M Y, H:i', $updatedAt)) ?></span>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">

        <datalist id="da-files">
            <?php foreach ($dataFiles as $file): ?>
                <option value="<?= e($file) ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <div id="daEditor">
            <?php
            $ctx = ['cats' => $categories, 'kinds' => $kinds, 'icons' => $icons, 'tints' => $tints, 'gen' => $genGroups];
            foreach ($rows as $i => $item) {
                archive_row_html((string) $i, $item, $ctx);
            }
            ?>
        </div>

        <div class="admin-row-actions">
            <p class="admin-sub">
                উপরে/নিচে বোতাম দিয়ে ক্রম বদলান · "বাদ দিন" চাপলে আইটেম মুছে যাবে।
                ফাইল কলামে <code>Entrepreneur/data/</code>-র নাম লিখুন (নতুন ফাইল আপলোড করতে হবে FTP/হোস্টিং থেকে)।
            </p>
            <button type="button" class="btn btn-secondary btn-sm" id="daAdd"><span class="material-icons" aria-hidden="true">add</span> নতুন আইটেম</button>
            <button type="submit" class="btn btn-primary btn-sm">সেভ করুন</button>
        </div>
    </div>
</form>

<div class="panel">
    <div class="panel-head">এই পেজ কীভাবে কাজ করে</div>
    <div class="panel-body">
        <ul>
            <li><strong>ফাইল ডাউনলোড</strong> — কার্ডের বাটন <code>Entrepreneur/panel/download.php?file=…</code> দিয়ে ফাইলটা দেয়; ফাইল না থাকলে কার্ডে “ফাইল নেই” দেখায়।</li>
            <li><strong>বাইরের লিংক</strong> — Google Drive/Docs লিংক সরাসরি খোলে (নতুন ট্যাবে)।</li>
            <li><strong>জেনারেটর</strong> — প্রোট্যায়ন জেনারেটরের নির্দিষ্ট ফরম খোলে (<code>?type=…</code>)।</li>
            <li><strong>সাইটের পেজ</strong> — যেমন <code>genaretor/certificate/</code>; পুরো <code>https://</code> লিংকও চলবে।</li>
            <li>সব তথ্য থাকে <code>love/archive_items.json</code>-এ; ফাইলটা না থাকলে পুরনো ডিফল্ট তালিকা দেখানো হয়।</li>
        </ul>
    </div>
</div>

<template id="daTemplate">
    <?php
    archive_row_html('__key__', [
        'title' => '', 'desc' => '', 'cat' => 'certificate', 'tag' => '', 'icon' => 'i-file', 'tint' => 'tint-blue',
        'kind' => 'download', 'file' => '', 'url' => '', 'type' => 'birth', 'meta' => '', 'action' => '',
        'bn' => '', 'valid' => true, 'error' => '',
    ], ['cats' => $categories, 'kinds' => $kinds, 'icons' => $icons, 'tints' => $tints, 'gen' => $genGroups]);
    ?>
</template>

<script>
(function () {
    var editor = document.getElementById('daEditor');
    var tpl = document.getElementById('daTemplate');
    var addBtn = document.getElementById('daAdd');
    if (!editor || !tpl || !addBtn) return;

    var seq = 0;

    function syncItem(item) {
        var select = item.querySelector('[data-kind-select]');
        var pill = item.querySelector('[data-kind-pill]');
        if (!select) return;
        item.setAttribute('data-kind', select.value);
        if (pill) pill.textContent = select.options[select.selectedIndex] ? select.options[select.selectedIndex].textContent : '';
        /* Kind-conditional fields (was page CSS; now the hidden attribute):
           download shows only the file field, external/page only the URL
           field, generator only the type field. */
        Array.prototype.forEach.call(item.querySelectorAll('[data-when]'), function (field) {
            var kinds = field.getAttribute('data-when').split(' ');
            field.hidden = kinds.indexOf(select.value) === -1;
        });
    }

    editor.addEventListener('change', function (ev) {
        var select = ev.target.closest ? ev.target.closest('[data-kind-select]') : null;
        if (select) syncItem(select.closest('.da-item'));
    });

    addBtn.addEventListener('click', function () {
        var key = 'n' + (++seq) + '_' + Date.now();
        var html = tpl.innerHTML.split('__key__').join(key);
        var holder = document.createElement('div');
        holder.innerHTML = html.trim();
        var item = holder.firstElementChild;
        if (!item) return;

        // Re-number the new row's fields from the template placeholder.
        editor.appendChild(item);
        syncItem(item);

        var title = item.querySelector('input[name^="title["]');
        if (title) title.focus();
        item.scrollIntoView({ block: 'center', behavior: 'smooth' });
    });

    Array.prototype.forEach.call(editor.querySelectorAll('.da-item'), syncItem);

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
