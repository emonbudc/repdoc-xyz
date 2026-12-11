<?php
declare(strict_types=1);

/**
 * Repdoc — admin: changelog, notable plan and TODO.
 *
 * Visual list with details and resource links (not markdown files).
 * TODO is the main content; Changelog is placed in the side column.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .field /
 * .field-row / .admin-empty / .ent-dialog (confirm modal) for the
 * page-owned markup; the TODO/plan item markup itself comes from
 * src/todo.php and src/plan.php and keeps its classes (see the gap
 * note in the report). No inline styles, no own style block. The
 * page keeps its own _ajax JSON flow (in-place updates) instead of
 * the shell data-live handler. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/todo.php';
require_once dirname(__DIR__) . '/src/plan.php';

// Seed defaults on first run.
repdoc_todo_seed_defaults();
repdoc_plan_seed_defaults();

// ── POST: add / toggle done / delete ────────────────────────────────
$isAjax = (($_POST['_ajax'] ?? '') === '1');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => 'সেশন শেষ হয়ে গেছে — আবার চেষ্টা করুন।']);
            exit;
        }
        flash_set('error', 'সেশন শেষ হয়ে গেছে — আবার চেষ্টা করুন।');
        redirect('changelog.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    $response = ['ok' => false, 'message' => 'অজানা অ্যাকশন।', 'action' => $action];
    if ($action === 'add') {
        $task = (string) ($_POST['task'] ?? '');
        $detail = (string) ($_POST['detail'] ?? '');
        if (repdoc_todo_add($task, $detail)) {
            $items = repdoc_todo_load_all();
            $newItem = $items[0] ?? null;
            $response = [
                'ok' => true,
                'message' => 'কাজ যোগ হয়েছে।',
                'action' => 'add',
                'html' => $newItem ? repdoc_todo_render_item($newItem) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'কাজের লেখা দরকার।', 'action' => 'add', 'field' => 'task'];
        }
    } elseif ($action === 'add_subtask') {
        $parentId = (string) ($_POST['parent_id'] ?? '');
        $text = (string) ($_POST['subtask_text'] ?? '');
        if (repdoc_todo_add_subtask($parentId, $text)) {
            $updated = repdoc_todo_find($parentId);
            $response = [
                'ok' => true,
                'message' => 'সাব-টাস্ক যোগ হয়েছে।',
                'action' => 'update_item',
                'parent_id' => $parentId,
                'html' => $updated ? repdoc_todo_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'সাব-টাস্কের লেখা দরকার।', 'action' => 'add_subtask', 'field' => 'subtask_text'];
        }
    } elseif ($action === 'toggle_subtask') {
        $parentId = (string) ($_POST['parent_id'] ?? '');
        $subId = (string) ($_POST['subtask_id'] ?? '');
        if (repdoc_todo_toggle_subtask($parentId, $subId)) {
            $updated = repdoc_todo_find($parentId);
            $response = [
                'ok' => true,
                'message' => 'সাব-টাস্ক হালনাগাদ হয়েছে।',
                'action' => 'update_item',
                'parent_id' => $parentId,
                'html' => $updated ? repdoc_todo_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'সাব-টাস্ক হালনাগাদ করা যায়নি।', 'action' => 'toggle_subtask'];
        }
    } elseif ($action === 'delete_subtask') {
        $parentId = (string) ($_POST['parent_id'] ?? '');
        $subId = (string) ($_POST['subtask_id'] ?? '');
        if (repdoc_todo_delete_subtask($parentId, $subId)) {
            $updated = repdoc_todo_find($parentId);
            $response = [
                'ok' => true,
                'message' => 'সাব-টাস্ক মুছে ফেলা হয়েছে।',
                'action' => 'update_item',
                'parent_id' => $parentId,
                'html' => $updated ? repdoc_todo_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'সাব-টাস্ক মোছা যায়নি।', 'action' => 'delete_subtask'];
        }
    } elseif ($action === 'add_plan') {
        $title = (string) ($_POST['title'] ?? '');
        $summary = (string) ($_POST['summary'] ?? '');
        $details = (string) ($_POST['details'] ?? '');
        if (repdoc_plan_add($title, $summary, $details)) {
            $items = repdoc_plan_load_all();
            $newItem = $items[0] ?? null;
            $response = [
                'ok' => true,
                'message' => 'পরিকল্পনা যোগ হয়েছে।',
                'action' => 'add_plan',
                'html' => $newItem ? repdoc_plan_render_item($newItem) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'পরিকল্পনার শিরোনাম দরকার।', 'action' => 'add_plan', 'field' => 'title'];
        }
    } elseif ($action === 'update_plan') {
        $id = (string) ($_POST['id'] ?? '');
        $title = (string) ($_POST['title'] ?? '');
        $summary = (string) ($_POST['summary'] ?? '');
        $details = (string) ($_POST['details'] ?? '');
        if (repdoc_plan_update($id, $title, $summary, $details)) {
            $updated = repdoc_plan_find($id);
            $response = [
                'ok' => true,
                'message' => 'পরিকল্পনা হালনাগাদ হয়েছে।',
                'action' => 'update_plan',
                'id' => $id,
                'html' => $updated ? repdoc_plan_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'পরিকল্পনা হালনাগাদ করা যায়নি — শিরোনাম দিয়েছেন কিনা দেখুন।', 'action' => 'update_plan'];
        }
    } elseif ($action === 'delete_plan') {
        $id = (string) ($_POST['id'] ?? '');
        if (repdoc_plan_delete($id)) {
            $response = ['ok' => true, 'message' => 'পরিকল্পনা মুছে ফেলা হয়েছে।', 'action' => 'delete_plan', 'id' => $id];
        } else {
            $response = ['ok' => false, 'message' => 'পরিকল্পনা মোছা যায়নি।', 'action' => 'delete_plan'];
        }
    } else {
        $id = (string) ($_POST['id'] ?? '');
        if ($action === 'toggle') {
            if (repdoc_todo_toggle_done($id)) {
                $updated = null;
                foreach (repdoc_todo_load_all() as $it) {
                    if ($it['id'] === $id) { $updated = $it; break; }
                }
                $response = [
                    'ok' => true,
                    'message' => 'কাজ হালনাগাদ হয়েছে।',
                    'action' => 'toggle',
                    'id' => $id,
                    'html' => $updated ? repdoc_todo_render_item($updated) : '',
                ];
            } else {
                $response = ['ok' => false, 'message' => 'কাজ হালনাগাদ করা যায়নি।', 'action' => 'toggle'];
            }
        } elseif ($action === 'delete') {
            if (repdoc_todo_delete($id)) {
                $response = ['ok' => true, 'message' => 'কাজ মুছে ফেলা হয়েছে।', 'action' => 'delete', 'id' => $id];
            } else {
                $response = ['ok' => false, 'message' => 'কাজ মোছা যায়নি।', 'action' => 'delete'];
            }
        }
    }
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!empty($response['ok'])) {
        flash_set('ok', (string) $response['message']);
    } else {
        flash_set('error', (string) $response['message']);
    }
    redirect('changelog.php');
}

$todoItems = repdoc_todo_load_all();

/**
 * Changelog entries, newest first.
 */
$changelog = [
    [
        'date' => '2026-11-04',
        'title' => 'UDC panel dashboard subtitle removed',
        'details' => [
            'Removed the subtitle line "আপনার প্রত্যয়ন ও ব্যালেন্স এক নজরে।" from the UDC dashboard head.',
            'Kept the UDC Panel kicker and dashboard title intact.',
        ],
        'links' => [
            'UDC dashboard' => '../Entrepreneur/panel/index.php',
        ],
    ],
    [
        'date' => '2026-11-04',
        'title' => 'Admin changelog section added',
        'details' => [
            'New admin page "Changelog" with visual lists for changelog, notable plan and TODO.',
            'Added sidebar entry under Manage; no markdown files are rendered.',
        ],
        'links' => [
            'Changelog page' => 'changelog.php',
            'Admin layout' => 'includes/layout.php',
        ],
    ],
    [
        'date' => '2026-10-28',
        'title' => 'Ad placements unified across generators',
        'details' => [
            'Unified tool header and restyled generator forms in the green theme.',
            'Added green-bordered ad frames to generator tools.',
            'Birth form ads made responsive with a desktop rail; death generator ad layout matched to birth.',
        ],
        'links' => [
            'Birth generator' => '../genaretor/birth/index.php',
            'Death generator' => '../genaretor/death/index.php',
            'Ad manager' => 'ads.php',
        ],
    ],
    [
        'date' => '2026-10-27',
        'title' => 'Admin ad manager simplified',
        'details' => [
            'Simplified admin ad manager and placement examples.',
            'Added four responsive ad placements to the birth form.',
        ],
        'links' => [
            'Ad manager' => 'ads.php',
            'Placements' => 'ad-positions.php',
        ],
    ],
    [
        'date' => '2026-10-27',
        'title' => 'Panel sidebars flattened and grouped',
        'details' => [
            'Flattened single-item sidebar groups in both admin and UDC panels.',
            'Grouped panel sidebar tools by folder (Genaretor, Tools, Showcase, Offline/Office Files).',
            'Reordered admin sidebar and removed duplicate entries.',
        ],
        'links' => [
            'Admin layout' => 'includes/layout.php',
        ],
    ],
    [
        'date' => '2026-10-26',
        'title' => 'Auth and panel redesign in green theme',
        'details' => [
            'Redesigned login and entrepreneur apply pages in the admin green theme.',
            'Reused the login brand panel as the apply page sidebar.',
            'Matched UDC panel theme to green auth pages.',
        ],
        'links' => [
            'Login' => '../public/login.php',
            'Apply' => '../Entrepreneur/apply/index.php',
            'UDC panel' => '../Entrepreneur/panel/index.php',
        ],
    ],
    [
        'date' => '2026-10-26',
        'title' => 'Office settings moved into UDC panel',
        'details' => [
            'Moved office settings into the UDC panel with panel design.',
            'Removed office card from UDC dashboard; moved all tools link into Tools submenu.',
        ],
        'links' => [
            'Office settings' => '../Entrepreneur/panel/office.php',
            'UDC dashboard' => '../Entrepreneur/panel/index.php',
        ],
    ],
    [
        'date' => '2026-10-25',
        'title' => 'Admin-managed marquee added',
        'details' => [
            'Added admin-managed marquee to the entrepreneur panel.',
            'Removed panel marquee description texts and input note.',
            'Hold panel marquee for two seconds before scrolling.',
        ],
        'links' => [
            'Panel marquee' => 'panel-marquee.php',
        ],
    ],
    [
        'date' => '2026-10-25',
        'title' => 'SEO & Health page added',
        'details' => [
            'New admin page for SEO and health checks.',
        ],
        'links' => [
            'SEO & Health' => 'seo.php',
        ],
    ],
    [
        'date' => '2026-10-24',
        'title' => 'Professional avatars in panels',
        'details' => [
            'Used professional portrait avatars in admin and entrepreneur panels.',
            'Cache-busted panel avatar images.',
        ],
        'links' => [
            'Admin panel' => 'index.php',
        ],
    ],
];

$planItems = repdoc_plan_load_all();

admin_page_start('পরিবর্তনের লগ', 'changelog.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">প্রকল্প</p>
        <h1 class="admin-title">পরিবর্তনের লগ</h1>
        <p class="admin-sub">Repdoc-এর সাম্প্রতিক পরিবর্তন, উল্লেখযোগ্য পরিকল্পনা ও বাকি কাজের তালিকা।</p>
    </div>
</div>

<div class="dash-grid">
    <div class="dash-main">
        <div class="panel">
            <div class="panel-head">
                বাকি কাজ
                <span class="count"><?= count($todoItems) ?>টি কাজ</span>
            </div>
            <div class="panel-body">
                <form method="post" action="changelog.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="field-row">
                        <div class="field"><input type="text" name="task" required maxlength="200" placeholder="নতুন কাজ…" aria-label="নতুন কাজ"></div>
                        <div class="field"><input type="text" name="detail" maxlength="500" placeholder="বিবরণ (ঐচ্ছিক)" aria-label="বিবরণ (ঐচ্ছিক)"></div>
                    </div>
                    <div class="field"><button type="submit" class="btn btn-primary btn-sm">যোগ করুন</button></div>
                </form>

                <?php if ($todoItems === []): ?>
                    <div class="admin-empty" id="todoEmpty">
                        <div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
                        <div class="ae-title">এখনো কোনো কাজ নেই</div>
                        <div class="ae-text">উপরে প্রথম কাজটি যোগ করুন।</div>
                    </div>
                <?php else: ?>
                    <ul class="cl-todo-list" id="todoList">
                        <?php foreach ($todoItems as $t): ?>
                            <?= repdoc_todo_render_item($t) ?>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                উল্লেখযোগ্য পরিকল্পনা
                <span class="count"><?= count($planItems) ?>টি</span>
            </div>
            <div class="panel-body">
                <form method="post" action="changelog.php" class="plan-add-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_plan">
                    <div class="field-row">
                        <div class="field"><input type="text" name="title" required maxlength="200" placeholder="পরিকল্পনার শিরোনাম…" aria-label="পরিকল্পনার শিরোনাম"></div>
                        <div class="field"><input type="text" name="summary" maxlength="500" placeholder="সারসংক্ষেপ (ঐচ্ছিক)" aria-label="সারসংক্ষেপ (ঐচ্ছিক)"></div>
                    </div>
                    <div class="field"><textarea name="details" rows="3" placeholder="প্রতি লাইনে একটি বিবরণ (ঐচ্ছিক)" aria-label="পরিকল্পনার বিবরণ"></textarea></div>
                    <div class="field"><button type="submit" class="btn btn-primary btn-sm">পরিকল্পনা যোগ করুন</button></div>
                </form>

                <?php if ($planItems === []): ?>
                    <div class="admin-empty" id="planEmpty">
                        <div class="ae-icon"><span class="material-icons" aria-hidden="true">lightbulb</span></div>
                        <div class="ae-title">এখনো কোনো পরিকল্পনা নেই</div>
                        <div class="ae-text">উপরে প্রথম পরিকল্পনাটি যোগ করুন।</div>
                    </div>
                <?php else: ?>
                    <div id="planList">
                        <?php foreach ($planItems as $p): ?>
                            <?= repdoc_plan_render_item($p) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dash-side">
        <div class="panel">
            <div class="panel-head">
                পরিবর্তনের লগ
                <span class="count"><?= count($changelog) ?>টি এন্ট্রি</span>
            </div>
            <div class="panel-body">
                <div>
                    <?php foreach ($changelog as $entry): ?>
                        <div class="cl-item">
                            <div>
                                <span class="cell-sub"><?= e($entry['date']) ?></span>
                                <span class="cell-name"><?= e($entry['title']) ?></span>
                            </div>
                            <div class="admin-sub">
                                <ul>
                                    <?php foreach ($entry['details'] as $d): ?>
                                        <li><?= e($d) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php if (!empty($entry['links'])): ?>
                                <div class="admin-row-actions">
                                    <?php foreach ($entry['links'] as $label => $url): ?>
                                        <a class="btn btn-secondary btn-sm" href="<?= e($url) ?>"><?= e($label) ?> ↗</a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">দ্রুত লিংক</div>
            <div class="panel-body quick-grid">
                <a class="quick-link" href="index.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-grid"/></svg>ড্যাশবোর্ড</a>
                <a class="quick-link" href="../Plan/plan.MD" target="_blank" rel="noopener"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>পুরো পরিকল্পনার ফাইল</a>
            </div>
        </div>
    </div>
</div>

<dialog class="ent-dialog" id="todoModalBackdrop" aria-labelledby="todoModalTitle">
    <div class="ent-dialog-head">
        <div>
            <h2 class="ent-dialog-title" id="todoModalTitle">কাজ মুছবেন?</h2>
        </div>
    </div>
    <div class="ent-dialog-body">
        <p id="todoModalText">এই কাজটি মুছে ফেলবেন? এটি ফেরানো যাবে না।</p>
    </div>
    <div class="ent-dialog-foot">
        <button type="button" class="btn btn-secondary btn-sm" id="todoModalCancel">বাতিল</button>
        <button type="button" class="btn btn-danger btn-sm" id="todoModalConfirm">মুছুন</button>
    </div>
</dialog>

<script>
(function () {
    var list = document.getElementById('todoList');
    var empty = document.getElementById('todoEmpty');
    var addForm = document.querySelector('form[action="changelog.php"]');
    var planList = document.getElementById('planList');
    var planEmpty = document.getElementById('planEmpty');
    var planAddForm = document.querySelector('.plan-add-form');

    function ensurePlanList() {
        if (planList) return planList;
        planList = document.createElement('div');
        planList.id = 'planList';
        if (planEmpty && planEmpty.parentNode) {
            planEmpty.parentNode.replaceChild(planList, planEmpty);
            planEmpty = null;
        } else if (planAddForm && planAddForm.parentNode) {
            planAddForm.parentNode.insertBefore(planList, planAddForm.nextSibling);
        }
        return planList;
    }
    var backdrop = document.getElementById('todoModalBackdrop');
    var cancelBtn = document.getElementById('todoModalCancel');
    var confirmBtn = document.getElementById('todoModalConfirm');
    var pendingDeleteForm = null;

    function ensureList() {
        if (list) return list;
        list = document.createElement('ul');
        list.className = 'cl-todo-list';
        list.id = 'todoList';
        if (empty && empty.parentNode) {
            empty.parentNode.replaceChild(list, empty);
            empty = null;
        } else if (addForm && addForm.parentNode) {
            addForm.parentNode.insertBefore(list, addForm.nextSibling);
        }
        return list;
    }

    function submitForm(form) {
        if (form.dataset.busy === '1') return;
        form.dataset.busy = '1';
        var data = new FormData(form);
        data.set('_ajax', '1');
        var submitter = form.querySelector('[type="submit"]');
        var spinner = null;
        form.setAttribute('aria-busy', 'true');
        if (submitter) {
            submitter.disabled = true;
            submitter.setAttribute('aria-busy', 'true');
            spinner = document.createElement('span');
            spinner.className = 'admin-btn-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            submitter.insertBefore(spinner, submitter.firstChild);
        }
        form.querySelectorAll('[data-live-field-error]').forEach(function (n) { n.remove(); });
        /* Remember where focus was so an in-place replace/delete does
           not drop keyboard users back to the top of the page. */
        var focusName = document.activeElement && form.contains(document.activeElement)
            ? (document.activeElement.getAttribute('aria-label') || document.activeElement.textContent.trim())
            : '';
        fetch(form.getAttribute('action') || 'changelog.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (!res || !res.ok) {
                var msg = (res && res.message) || 'অনুরোধ ব্যর্থ হয়েছে।';
                if (res && res.field) {
                    var input = form.querySelector('[name="' + res.field + '"]');
                    if (input) {
                        input.setAttribute('aria-invalid', 'true');
                        var note = document.createElement('span');
                        note.className = 'adm-field-error';
                        note.setAttribute('data-live-field-error', '1');
                        note.setAttribute('role', 'alert');
                        note.textContent = msg;
                        input.insertAdjacentElement('afterend', note);
                        input.focus();
                    }
                }
                if (window.repdocToast) repdocToast(msg, 'error');
                return;
            }
            if (window.repdocToast && res.message) repdocToast(res.message, 'ok');
            if (res.action === 'add') {
                ensureList();
                if (res.html && list) list.insertAdjacentHTML('afterbegin', res.html);
                if (addForm) addForm.reset();
                var taskInput = addForm ? addForm.querySelector('[name="task"]') : null;
                if (taskInput) taskInput.focus();
            } else if (res.action === 'add_plan') {
                ensurePlanList();
                if (res.html && planList) planList.insertAdjacentHTML('afterbegin', res.html);
                if (planAddForm) planAddForm.reset();
                var titleInput = planAddForm ? planAddForm.querySelector('[name="title"]') : null;
                if (titleInput) titleInput.focus();
            } else if (res.action === 'toggle' || res.action === 'update_item') {
                var targetId = res.id || res.parent_id;
                if (list && targetId) {
                    var item = list.querySelector('li[data-id="' + targetId + '"]');
                    if (item && res.html) {
                        var wasOpen = !!item.querySelector('.cl-subtask-wrap:not([hidden])');
                        item.outerHTML = res.html;
                        var fresh = list.querySelector('li[data-id="' + targetId + '"]');
                        if (fresh && wasOpen) {
                            var wrap = fresh.querySelector('.cl-subtask-wrap');
                            var toggle = fresh.querySelector('.cl-subtask-toggle-btn');
                            if (wrap) wrap.hidden = false;
                            if (toggle) {
                                toggle.setAttribute('aria-expanded', 'true');
                                toggle.textContent = toggle.textContent.replace('▸', '▾');
                            }
                        }
                        if (fresh && focusName) {
                            var peer = null;
                            fresh.querySelectorAll('button').forEach(function (b) {
                                if (!peer && ((b.getAttribute('aria-label') || '') === focusName || b.textContent.trim() === focusName)) peer = b;
                            });
                            if (peer) peer.focus();
                        }
                    }
                }
            } else if (res.action === 'update_plan') {
                if (planList) {
                    var card = planList.querySelector('[data-plan="' + res.id + '"]');
                    if (card && res.html) {
                        card.outerHTML = res.html;
                        var freshCard = planList.querySelector('[data-plan="' + res.id + '"]');
                        var editBtn = freshCard ? freshCard.querySelector('.plan-edit-btn') : null;
                        if (editBtn) editBtn.focus();
                    }
                }
            } else if (res.action === 'delete') {
                if (list) {
                    var item2 = list.querySelector('li[data-id="' + res.id + '"]');
                    var nextItem = item2 ? (item2.nextElementSibling || item2.previousElementSibling) : null;
                    if (item2) item2.remove();
                    if (list.children.length === 0) {
                        var ph = document.createElement('div');
                        ph.className = 'admin-empty';
                        ph.id = 'todoEmpty';
                        ph.innerHTML = '<div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div><div class="ae-title">এখনো কোনো কাজ নেই</div><div class="ae-text">উপরে প্রথম কাজটি যোগ করুন।</div>';
                        list.parentNode.replaceChild(ph, list);
                        list = null;
                        empty = ph;
                        var ti = addForm ? addForm.querySelector('[name="task"]') : null;
                        if (ti) ti.focus();
                    } else if (nextItem) {
                        var nb = nextItem.querySelector('button');
                        if (nb) nb.focus();
                    }
                }
            } else if (res.action === 'delete_plan') {
                if (planList) {
                    var card2 = planList.querySelector('[data-plan="' + res.id + '"]');
                    var nextCard = card2 ? (card2.nextElementSibling || card2.previousElementSibling) : null;
                    if (card2) card2.remove();
                    if (planList.children.length === 0) {
                        var ph2 = document.createElement('div');
                        ph2.className = 'admin-empty';
                        ph2.id = 'planEmpty';
                        ph2.innerHTML = '<div class="ae-icon"><span class="material-icons" aria-hidden="true">lightbulb</span></div><div class="ae-title">এখনো কোনো পরিকল্পনা নেই</div><div class="ae-text">উপরে প্রথম পরিকল্পনাটি যোগ করুন।</div>';
                        planList.parentNode.replaceChild(ph2, planList);
                        planList = null;
                        planEmpty = ph2;
                        var pi = planAddForm ? planAddForm.querySelector('[name="title"]') : null;
                        if (pi) pi.focus();
                    } else if (nextCard) {
                        var eb = nextCard.querySelector('.plan-edit-btn');
                        if (eb) eb.focus();
                    }
                }
            }
        }).catch(function () {
            if (window.repdocToast) repdocToast('সংযোগে সমস্যা — আবার চেষ্টা করুন।', 'error');
        }).finally(function () {
            delete form.dataset.busy;
            form.removeAttribute('aria-busy');
            if (spinner && spinner.parentNode) spinner.remove();
            if (submitter && document.contains(submitter)) {
                submitter.disabled = false;
                submitter.removeAttribute('aria-busy');
            }
        });
    }

    var modalReturnFocus = null;
    function showModal(form) {
        pendingDeleteForm = form;
        modalReturnFocus = document.activeElement;
        var title = document.getElementById('todoModalTitle');
        var msg = document.getElementById('todoModalText');
        var btn = form.querySelector('[type="submit"]');
        var name = btn ? (btn.getAttribute('aria-label') || '').replace(/\s*মুছুন$/, '') : '';
        if (form.classList.contains('subtask-delete-form')) {
            if (title) title.textContent = 'সাব-টাস্ক মুছবেন?';
            if (msg) msg.textContent = '«' + name + '» সাব-টাস্কটি মুছে ফেলবেন? এটি ফেরানো যাবে না।';
        } else if (form.classList.contains('plan-delete-form')) {
            if (title) title.textContent = 'পরিকল্পনা মুছবেন?';
            if (msg) msg.textContent = '«' + name + '» পরিকল্পনাটি মুছে ফেলবেন? এটি ফেরানো যাবে না।';
        } else {
            if (title) title.textContent = 'কাজ মুছবেন?';
            if (msg) msg.textContent = '«' + name + '» কাজটি মুছে ফেলবেন? এটি ফেরানো যাবে না।';
        }
        if (backdrop) {
            if (typeof backdrop.showModal === 'function') {
                try { backdrop.showModal(); } catch (err) { backdrop.setAttribute('open', ''); }
            } else {
                backdrop.setAttribute('open', '');
            }
            if (cancelBtn) cancelBtn.focus();
        }
    }
    function hideModal() {
        pendingDeleteForm = null;
        if (backdrop) {
            try { backdrop.close(); } catch (err) { backdrop.removeAttribute('open'); }
        }
        if (modalReturnFocus && document.contains(modalReturnFocus)) modalReturnFocus.focus();
        modalReturnFocus = null;
    }

    if (cancelBtn) cancelBtn.addEventListener('click', hideModal);
    if (backdrop) backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) hideModal();
    });
    if (backdrop) backdrop.addEventListener('close', function () { pendingDeleteForm = null; });
    if (confirmBtn) confirmBtn.addEventListener('click', function () {
        if (pendingDeleteForm) {
            var f = pendingDeleteForm;
            hideModal();
            submitForm(f);
        }
    });

    // Expand/collapse sub-tasks
    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.cl-subtask-toggle-btn') : null;
        if (!btn) return;
        var parent = btn.getAttribute('data-parent');
        var wrap = document.querySelector('.cl-subtask-wrap[data-parent="' + parent + '"]');
        if (!wrap) return;
        var expanded = wrap.hidden;
        wrap.hidden = !expanded;
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        var count = (wrap.querySelector('.cl-subtask-list') ? wrap.querySelector('.cl-subtask-list').children.length : 0);
        btn.textContent = 'সাব-টাস্ক (' + count + ') ' + (expanded ? '▾' : '▸');
    });
    // Todo submit delegation
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form')) return;
        if (form === addForm) {
            e.preventDefault();
            submitForm(form);
            return;
        }
        var li = form.closest ? form.closest('li.cl-todo-item') : null;
        if (!li) return;
        if (!list || !list.contains(li)) return;
        e.preventDefault();
        if (form.classList.contains('todo-delete-form') || form.classList.contains('subtask-delete-form')) {
            showModal(form);
        } else {
            submitForm(form);
        }
    });
    // Plan add form
    if (planAddForm) {
        planAddForm.addEventListener('submit', function (e) {
            e.preventDefault();
            submitForm(planAddForm);
        });
    }
    // Plan edit toggle + cancel + submit + delete delegation
    document.addEventListener('click', function (e) {
        var editBtn = e.target && e.target.closest ? e.target.closest('.plan-edit-btn') : null;
        if (editBtn) {
            var id = editBtn.getAttribute('data-id');
            var card = planList ? planList.querySelector('[data-plan="' + id + '"]') : null;
            if (card) {
                var view = card.querySelector('.cl-plan-view');
                var form = card.querySelector('.plan-edit-form');
                if (view) view.hidden = true;
                if (form) {
                    form.hidden = false;
                    var first = form.querySelector('[name="title"]');
                    if (first) { first.focus(); first.select(); }
                }
            }
            return;
        }
        var cancelBtn2 = e.target && e.target.closest ? e.target.closest('.plan-edit-cancel') : null;
        if (cancelBtn2) {
            var id2 = cancelBtn2.getAttribute('data-id');
            var card2 = planList ? planList.querySelector('[data-plan="' + id2 + '"]') : null;
            if (card2) {
                var view2 = card2.querySelector('.cl-plan-view');
                var form2 = card2.querySelector('.plan-edit-form');
                if (view2) view2.hidden = false;
                if (form2) form2.hidden = true;
                var back = card2.querySelector('.plan-edit-btn');
                if (back) back.focus();
            }
        }
    });
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form')) return;
        if (form === planAddForm) return;
        if (form.classList.contains('plan-edit-form')) {
            e.preventDefault();
            submitForm(form);
            return;
        }
        if (form.classList.contains('plan-delete-form')) {
            var li2 = form.closest ? form.closest('[data-plan]') : null;
            if (!li2) return;
            e.preventDefault();
            showModal(form);
        }
    });

})();
</script>

<?php admin_page_end(); ?>
