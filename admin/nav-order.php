<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Sidebar সাজান (Phase 4 of the admin redesign).
 *
 * Lets the owner reorder the sidebar's sections and the top-level
 * items inside each section — by drag handle or the ↑ / ↓ buttons
 * (the phone-friendly path). The arrangement is saved as JSON to
 * love/admin_nav_order.json and applied by admin_nav_sections_resolved()
 * in includes/layout.php on every page. Deleting the file (the
 * "ডিফল্টে ফেরত" button) restores the built-in merit order.
 *
 * Only sections and their top-level items move here. The service
 * sub-categories inside টুলস / জেনারেটর (NID, BDRIS, …) and the tools
 * inside them keep the tool registry's own order — they are not
 * editable on this page.
 *
 * Group 8 admin-theme conversion, 2026-12-11: shared .panel / .admin-sub /
 * .pill-* / .empty-state-sm / .form-actions; both forms submit via
 * data-live with the repdoc:live-applied reload listener so the sidebar
 * shows the new order. No inline styles. The locked Dashboard row stays
 * white via the admin-theme.css backstop (Round 6 !important pin) —
 * untouched. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

/** Keep only known section/item keys; append anything missing. */
function navord_sanitize(array $posted, array $resolvedSections): array
{
    $knownSections = [];
    $knownItems = [];
    foreach ($resolvedSections as $section) {
        $knownSections[] = $section['key'];
        $knownItems[$section['key']] = $section['keys'];
    }

    $sections = [];
    foreach ((array) ($posted['sections'] ?? []) as $key) {
        if (is_string($key) && $key !== 'top' && in_array($key, $knownSections, true) && !in_array($key, $sections, true)) {
            $sections[] = $key;
        }
    }
    foreach ($knownSections as $key) {
        if ($key !== 'top' && !in_array($key, $sections, true)) $sections[] = $key;
    }

    $items = [];
    foreach ($knownItems as $sec => $keys) {
        if ($sec === 'top') continue;
        $list = [];
        foreach ((array) (($posted['items'] ?? [])[$sec] ?? []) as $key) {
            if (is_string($key) && in_array($key, $keys, true) && !in_array($key, $list, true)) {
                $list[] = $key;
            }
        }
        foreach ($keys as $key) {
            if (!in_array($key, $list, true)) $list[] = $key;
        }
        $items[$sec] = $list;
    }

    return ['sections' => $sections, 'items' => $items];
}

/**
 * Live (Ajax) finish for the data-live forms: JSON + page refresh,
 * following the admin/seo.php precedent ('refresh' => true, 'url' => ...).
 * The no-JS path keeps the existing flash + redirect. flash_get()
 * consumes the flash, so it is read only on the live path.
 */
$navordFinish = static function (string $url, array|string|null $field = null): void {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
        $navordFinish('nav-order.php');
    }
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'reset') {
        $file = admin_nav_order_file();
        if (is_file($file)) @unlink($file);
        flash_set('ok', 'সাইডবারের ক্রম ডিফল্টে ফিরিয়ে দেওয়া হয়েছে।');
        $navordFinish('nav-order.php');
    }

    if ($action === 'save') {
        $posted = json_decode((string) ($_POST['nav_order_json'] ?? ''), true);
        if (!is_array($posted)) {
            flash_set('error', 'ক্রমের তথ্য ঠিকমতো আসেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
            $navordFinish('nav-order.php');
        }
        $clean = navord_sanitize($posted, admin_nav_sections_resolved(admin_nav_items()));
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $ok = $json !== false
            && @file_put_contents(admin_nav_order_file(), $json, LOCK_EX) !== false;
        if ($ok) {
            flash_set('ok', 'সাইডবারের নতুন ক্রম সংরক্ষণ করা হয়েছে।');
        } else {
            flash_set('error', 'ক্রম সংরক্ষণ করা যায়নি — love/ ফোল্ডারে লেখার অনুমতি আছে কিনা দেখুন।');
        }
        $navordFinish('nav-order.php');
    }

    $navordFinish('nav-order.php');
}

$navItems = admin_nav_items();
$sections = admin_nav_sections_resolved($navItems);
$savedExists = is_file(admin_nav_order_file());

admin_page_start('সাইডবার সাজান', 'nav-order.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">সিস্টেম ও পোর্টাল</p>
        <h1 class="admin-title">সাইডবার সাজান</h1>
        <p class="admin-sub">সেকশন ও আইটেমের ক্রম বদলান — ড্র্যাগ করে, ↑ ↓ বোতামে, অথবা কীবোর্ডে হ্যান্ডলে ফোকাস করে অ্যারো কী চেপে। সংরক্ষণ করলেই সব পেজের সাইডবারে নতুন ক্রম দেখা যাবে।</p>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <p><strong>কীভাবে কাজ করে</strong></p>
        <ul class="admin-sub">
            <li>ড্যাশবোর্ড সবসময় সবার উপরে থাকে — ওটা সরানো যায় না।</li>
            <li>প্রতিটা সেকশনের পাশের চেভরন চাপলে ভেতরের আইটেমগুলো দেখা যাবে; আইটেমের ক্রমও একইভাবে বদলানো যায়। গ্রুপ আইটেম (যেমন আমার ইউনিয়ন, সাইট পোর্টাল) একসঙ্গে সরবে।</li>
            <li>টুলস ও জেনারেটর সেকশনের ভেতরের সাব-ক্যাটাগরি (NID, BDRIS ইত্যাদি) ও সেগুলোর টুলের ক্রম টুল রেজিস্ট্রি থেকে আসে — এই পেজে তা বদলানো যায় না।</li>
            <li>নতুন কোনো পেজ বা টুল যোগ হলে তা নিজের সেকশনের শেষে নিজে থেকেই এসে যাবে — হারিয়ে যাবে না।</li>
        </ul>
        <?php if ($savedExists): ?>
            <p class="admin-sub"><span class="pill pill-pending">কাস্টম ক্রম চালু আছে</span></p>
        <?php else: ?>
            <p class="admin-sub"><span class="pill pill-user">এখন ডিফল্ট (যোগ্যতা অনুযায়ী) ক্রম চলছে</span></p>
        <?php endif; ?>
    </div>
</div>

<form method="post" data-live id="navordForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="nav_order_json" id="navordJson" value="">

    <ol class="navord-list" id="navordSections">
        <?php foreach ($sections as $section): ?>
            <?php
            $secKey = (string) $section['key'];
            $isTop = $secKey === 'top';
            $secLabel = $isTop ? 'ড্যাশবোর্ড' : (string) $section['label'];
            $secIcon = $isTop ? 'dashboard' : (string) ($section['icon'] ?? 'folder');
            ?>
            <li class="navord-section" data-section="<?= e($secKey) ?>">
                <div class="navord-row<?= $isTop ? ' is-locked' : '' ?>">
                    <?php if ($isTop): ?>
                        <span class="navord-handle" aria-hidden="true"><span class="material-icons">lock</span></span>
                    <?php else: ?>
                        <button type="button" class="navord-handle" data-drag-handle aria-label="<?= e($secLabel) ?> — ড্র্যাগ করুন, অথবা অ্যারো কী দিয়ে সরান">
                            <span class="material-icons" aria-hidden="true">drag_indicator</span>
                        </button>
                    <?php endif; ?>
                    <span class="material-icons navord-ic" aria-hidden="true"><?= e($secIcon) ?></span>
                    <span class="navord-name"><?= e($secLabel) ?></span>
                    <span class="navord-tag"><?= $isTop ? 'সবসময় উপরে' : 'সেকশন' ?></span>
                    <?php if (!$isTop): ?>
                        <button type="button" class="navord-move" data-move="up" aria-label="<?= e($secLabel) ?> উপরে সরান">
                            <span class="material-icons" aria-hidden="true">keyboard_arrow_up</span>
                        </button>
                        <button type="button" class="navord-move" data-move="down" aria-label="<?= e($secLabel) ?> নিচে সরান">
                            <span class="material-icons" aria-hidden="true">keyboard_arrow_down</span>
                        </button>
                        <button type="button" class="navord-move navord-toggle" data-toggle-items aria-expanded="false" aria-label="<?= e($secLabel) ?> — আইটেম দেখুন">
                            <span class="material-icons" aria-hidden="true">expand_more</span>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (!$isTop): ?>
                    <div class="navord-items" data-items-panel hidden>
                        <ol class="navord-list" data-items-for="<?= e($secKey) ?>">
                            <?php foreach ($section['keys'] as $itemKey): ?>
                                <?php
                                $item = $navItems[$itemKey] ?? null;
                                if ($item === null) continue;
                                $isGroup = !empty($item['children']) && is_array($item['children']);
                                ?>
                                <li class="navord-item" data-item="<?= e((string) $itemKey) ?>">
                                    <div class="navord-row">
                                        <button type="button" class="navord-handle" data-drag-handle aria-label="<?= e((string) $item['label']) ?> — ড্র্যাগ করুন, অথবা অ্যারো কী দিয়ে সরান">
                                            <span class="material-icons" aria-hidden="true">drag_indicator</span>
                                        </button>
                                        <span class="material-icons navord-ic" aria-hidden="true"><?= e((string) ($item['icon'] ?? 'link')) ?></span>
                                        <span class="navord-name"><?= e((string) $item['label']) ?></span>
                                        <?php if ($isGroup): ?><span class="navord-tag">গ্রুপ</span><?php endif; ?>
                                        <button type="button" class="navord-move" data-move="up" aria-label="<?= e((string) $item['label']) ?> উপরে সরান">
                                            <span class="material-icons" aria-hidden="true">keyboard_arrow_up</span>
                                        </button>
                                        <button type="button" class="navord-move" data-move="down" aria-label="<?= e((string) $item['label']) ?> নিচে সরান">
                                            <span class="material-icons" aria-hidden="true">keyboard_arrow_down</span>
                                        </button>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                        <?php if ($secKey === 'tools' || $secKey === 'generators'): ?>
                            <p class="empty-state-sm">সাব-ক্যাটাগরি ও টুলের ভেতরের ক্রম টুল রেজিস্ট্রি থেকে আসে — এখানে বদলানো যায় না।</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">
            <span class="material-icons" aria-hidden="true">save</span> সংরক্ষণ করুন
        </button>
    </div>
</form>

<?php if ($savedExists): ?>
    <form method="post" data-live data-confirm="সাইডবারের ক্রম ডিফল্টে ফিরিয়ে দেবেন? আপনার সাজানো ক্রম মুছে যাবে।" data-confirm-danger>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">
        <div class="form-actions">
            <button type="submit" class="btn btn-danger">
                <span class="material-icons" aria-hidden="true">restart_alt</span> ডিফল্টে ফেরত
            </button>
        </div>
    </form>
<?php endif; ?>

<script>
(function () {
    var form = document.getElementById('navordForm');
    var jsonField = document.getElementById('navordJson');
    if (!form || !jsonField) return;

    function siblings(row) {
        return Array.prototype.slice.call(row.parentElement.children);
    }

    function refreshButtons(list) {
        var rows = list.children;
        for (var i = 0; i < rows.length; i++) {
            var up = rows[i].querySelector('[data-move="up"]');
            var down = rows[i].querySelector('[data-move="down"]');
            var prevLocked = i > 0 && !!rows[i - 1].querySelector('.is-locked');
            if (up) up.disabled = i === 0 || prevLocked;
            if (down) down.disabled = i === rows.length - 1;
        }
    }

    function refreshAll() {
        document.querySelectorAll('.navord-list').forEach(refreshButtons);
    }

    /* ↑ / ↓ buttons — move the row inside its own list only. The locked
       Dashboard row is a plain <li> without move buttons, but it shares
       the sections list: moving the second row up must not pass it. */
    var liveNote = document.createElement('p');
    liveNote.className = 'admin-sr-only';
    liveNote.setAttribute('aria-live', 'polite');
    form.insertBefore(liveNote, form.firstChild);

    function moveRow(row, dir, focusEl) {
        if (!row) return false;
        var moved = false;
        if (dir === 'up') {
            var prev = row.previousElementSibling;
            if (prev && !prev.querySelector('.is-locked')) {
                row.parentElement.insertBefore(row, prev);
                moved = true;
            }
        } else {
            var next = row.nextElementSibling;
            if (next) {
                row.parentElement.insertBefore(next, row);
                moved = true;
            }
        }
        refreshAll();
        if (moved) {
            var nameEl = row.querySelector('.navord-name');
            var rows = row.parentElement.children;
            liveNote.textContent = (nameEl ? nameEl.textContent : '') + ' এখন '
                + (Array.prototype.indexOf.call(rows, row) + 1) + ' নম্বরে।';
        }
        /* Focus must survive the move: if the pressed button just became
           disabled at the edge, hand focus to its pair (or the handle). */
        if (focusEl) {
            if (!focusEl.disabled) focusEl.focus();
            else {
                var pair = row.querySelector('[data-move="' + (dir === 'up' ? 'down' : 'up') + '"]')
                    || row.querySelector('[data-drag-handle]');
                if (pair) pair.focus();
            }
        }
        return moved;
    }

    document.querySelectorAll('[data-move]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            moveRow(btn.closest('.navord-section, .navord-item'), btn.getAttribute('data-move'), btn);
        });
    });

    /* Keyboard: ArrowUp/ArrowDown on the drag handle or a move button
       moves the row (the handle alone did nothing from the keyboard);
       Home/End jump to the ends of the list. */
    form.addEventListener('keydown', function (ev) {
        if (['ArrowUp', 'ArrowDown', 'Home', 'End'].indexOf(ev.key) === -1) return;
        var el = ev.target.closest ? ev.target.closest('[data-drag-handle], [data-move]') : null;
        if (!el) return;
        var row = el.closest('.navord-section, .navord-item');
        if (!row) return;
        ev.preventDefault();
        if (ev.key === 'ArrowUp') moveRow(row, 'up', el);
        else if (ev.key === 'ArrowDown') moveRow(row, 'down', el);
        else {
            var list = row.parentElement;
            if (ev.key === 'Home') {
                var first = list.firstElementChild;
                if (first && first.querySelector('.is-locked')) first = first.nextElementSibling;
                if (first && first !== row) list.insertBefore(row, first);
            } else if (list.lastElementChild !== row) {
                list.appendChild(row);
            }
            refreshAll();
            var nameEl = row.querySelector('.navord-name');
            liveNote.textContent = (nameEl ? nameEl.textContent : '') + ' এখন '
                + (Array.prototype.indexOf.call(list.children, row) + 1) + ' নম্বরে।';
            if (!el.disabled) el.focus();
        }
    });

    /* Expand / collapse a section's item list. */
    document.querySelectorAll('[data-toggle-items]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var section = btn.closest('.navord-section');
            var panel = section ? section.querySelector('[data-items-panel]') : null;
            if (!panel) return;
            var open = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', open ? 'false' : 'true');
            panel.hidden = open;
        });
    });

    /* Drag & drop: the handle arms dragging for its row; dropping is
       only accepted inside the same list. */
    var dragRow = null;
    document.querySelectorAll('[data-drag-handle]').forEach(function (handle) {
        var row = handle.closest('.navord-section, .navord-item');
        if (!row) return;
        handle.addEventListener('mousedown', function () { row.draggable = true; });
        handle.addEventListener('touchstart', function () { row.draggable = true; }, { passive: true });
        row.addEventListener('dragstart', function (ev) {
            dragRow = row;
            row.classList.add('is-dragging');
            if (ev.dataTransfer) ev.dataTransfer.effectAllowed = 'move';
        });
        row.addEventListener('dragend', function () {
            row.classList.remove('is-dragging');
            row.draggable = false;
            dragRow = null;
            refreshAll();
        });
        row.addEventListener('dragover', function (ev) {
            if (!dragRow || dragRow === row || dragRow.parentElement !== row.parentElement) return;
            ev.preventDefault();
            var rect = row.getBoundingClientRect();
            var after = (ev.clientY - rect.top) > rect.height / 2;
            row.parentElement.insertBefore(dragRow, after ? row.nextElementSibling : row);
        });
    });

    /* Serialize the DOM order on submit. */
    form.addEventListener('submit', function () {
        var sections = [];
        var items = {};
        document.querySelectorAll('#navordSections > .navord-section').forEach(function (li) {
            var key = li.getAttribute('data-section');
            if (!key || key === 'top') return;
            sections.push(key);
            var list = li.querySelector('[data-items-for]');
            if (list) {
                items[key] = Array.prototype.map.call(list.children, function (row) {
                    return row.getAttribute('data-item');
                });
            }
        });
        jsonField.value = JSON.stringify({ sections: sections, items: items });
    });

    /* Live submits refresh the page so the sidebar shows the new order:
       the toast shows first, then the reload (same 1200ms timing as the
       shell's non-JSON fallback). Same pattern as admin/seo.php — the
       shell handler itself does not act on res.refresh, so the page
       listens for repdoc:live-applied. */
    document.addEventListener('repdoc:live-applied', function (ev) {
        if ((ev.detail || {}).refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });

    refreshAll();
})();
</script>

<?php admin_page_end(); ?>
