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
            echo json_encode(['ok' => false, 'message' => 'Session expired — please try again.']);
            exit;
        }
        flash_set('error', 'Session expired — please try again.');
        redirect('changelog.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    $response = ['ok' => false, 'message' => 'Unknown action.', 'action' => $action];
    if ($action === 'add') {
        $task = (string) ($_POST['task'] ?? '');
        $detail = (string) ($_POST['detail'] ?? '');
        if (repdoc_todo_add($task, $detail)) {
            $items = repdoc_todo_load_all();
            $newItem = $items[0] ?? null;
            $response = [
                'ok' => true,
                'message' => 'TODO added.',
                'action' => 'add',
                'html' => $newItem ? repdoc_todo_render_item($newItem) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'Task text is required.', 'action' => 'add'];
        }
    } elseif ($action === 'add_subtask') {
        $parentId = (string) ($_POST['parent_id'] ?? '');
        $text = (string) ($_POST['subtask_text'] ?? '');
        if (repdoc_todo_add_subtask($parentId, $text)) {
            $updated = repdoc_todo_find($parentId);
            $response = [
                'ok' => true,
                'message' => 'Sub-task added.',
                'action' => 'update_item',
                'parent_id' => $parentId,
                'html' => $updated ? repdoc_todo_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'Sub-task text is required.', 'action' => 'add_subtask'];
        }
    } elseif ($action === 'toggle_subtask') {
        $parentId = (string) ($_POST['parent_id'] ?? '');
        $subId = (string) ($_POST['subtask_id'] ?? '');
        if (repdoc_todo_toggle_subtask($parentId, $subId)) {
            $updated = repdoc_todo_find($parentId);
            $response = [
                'ok' => true,
                'message' => 'Sub-task updated.',
                'action' => 'update_item',
                'parent_id' => $parentId,
                'html' => $updated ? repdoc_todo_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'Could not update sub-task.', 'action' => 'toggle_subtask'];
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
                'message' => 'Plan added.',
                'action' => 'add_plan',
                'html' => $newItem ? repdoc_plan_render_item($newItem) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'Plan title is required.', 'action' => 'add_plan'];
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
                'message' => 'Plan updated.',
                'action' => 'update_plan',
                'id' => $id,
                'html' => $updated ? repdoc_plan_render_item($updated) : '',
            ];
        } else {
            $response = ['ok' => false, 'message' => 'Could not update plan.', 'action' => 'update_plan'];
        }
    } elseif ($action === 'delete_plan') {
        $id = (string) ($_POST['id'] ?? '');
        if (repdoc_plan_delete($id)) {
            $response = ['ok' => true, 'message' => 'Plan deleted.', 'action' => 'delete_plan', 'id' => $id];
        } else {
            $response = ['ok' => false, 'message' => 'Could not delete plan.', 'action' => 'delete_plan'];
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
                    'message' => 'TODO updated.',
                    'action' => 'toggle',
                    'id' => $id,
                    'html' => $updated ? repdoc_todo_render_item($updated) : '',
                ];
            } else {
                $response = ['ok' => false, 'message' => 'Could not update TODO.', 'action' => 'toggle'];
            }
        } elseif ($action === 'delete') {
            if (repdoc_todo_delete($id)) {
                $response = ['ok' => true, 'message' => 'TODO deleted.', 'action' => 'delete', 'id' => $id];
            } else {
                $response = ['ok' => false, 'message' => 'Could not delete TODO.', 'action' => 'delete'];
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

admin_page_start('Changelog', 'changelog.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">Project</p>
        <h1 class="admin-title">Changelog</h1>
        <p class="admin-sub">Recent changes, the notable plan, and the pending TODO list for Repdoc.</p>
    </div>
</div>

<div class="dash-grid">
    <div class="dash-main">
        <div class="panel">
            <div class="panel-head">
                TODO
                <span class="count"><?= count($todoItems) ?> tasks</span>
            </div>
            <div class="panel-body">
                <form method="post" action="changelog.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="field-row">
                        <div class="field"><input type="text" name="task" required maxlength="200" placeholder="New task…" aria-label="New task"></div>
                        <div class="field"><input type="text" name="detail" maxlength="500" placeholder="Details (optional)" aria-label="Details (optional)"></div>
                    </div>
                    <div class="field"><button type="submit" class="btn btn-primary btn-sm">Add</button></div>
                </form>

                <?php if ($todoItems === []): ?>
                    <div class="admin-empty" id="todoEmpty">
                        <div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
                        <div class="ae-title">No TODO items yet</div>
                        <div class="ae-text">Add the first task above.</div>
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
                Notable plan
                <span class="count"><?= count($planItems) ?> items</span>
            </div>
            <div class="panel-body">
                <form method="post" action="changelog.php" class="plan-add-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_plan">
                    <div class="field-row">
                        <div class="field"><input type="text" name="title" required maxlength="200" placeholder="Plan title…" aria-label="Plan title"></div>
                        <div class="field"><input type="text" name="summary" maxlength="500" placeholder="Summary (optional)" aria-label="Summary (optional)"></div>
                    </div>
                    <div class="field"><textarea name="details" rows="3" placeholder="One detail per line (optional)" aria-label="Plan details"></textarea></div>
                    <div class="field"><button type="submit" class="btn btn-primary btn-sm">Add plan</button></div>
                </form>

                <?php if ($planItems === []): ?>
                    <div class="admin-empty" id="planEmpty">
                        <div class="ae-icon"><span class="material-icons" aria-hidden="true">lightbulb</span></div>
                        <div class="ae-title">No plans yet</div>
                        <div class="ae-text">Add the first plan above.</div>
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
                Changelog
                <span class="count"><?= count($changelog) ?> entries</span>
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
            <div class="panel-head">Quick links</div>
            <div class="panel-body quick-grid">
                <a class="quick-link" href="index.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-grid"/></svg>Dashboard</a>
                <a class="quick-link" href="../Plan/plan.MD" target="_blank" rel="noopener"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>Full plan file</a>
            </div>
        </div>
    </div>
</div>

<dialog class="ent-dialog" id="todoModalBackdrop" aria-labelledby="todoModalTitle">
    <div class="ent-dialog-head">
        <div>
            <h2 class="ent-dialog-title" id="todoModalTitle">TODO মুছবেন?</h2>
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
        var data = new FormData(form);
        data.set('_ajax', '1');
        var submitter = form.querySelector('[type="submit"]');
        if (submitter) submitter.disabled = true;
        fetch(form.getAttribute('action') || 'changelog.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (!res || !res.ok) {
                (window.repdocToast ? repdocToast((res && res.message) || 'অনুরোধ ব্যর্থ হয়েছে।', 'error') : alert((res && res.message) || 'অনুরোধ ব্যর্থ হয়েছে।'));
                return;
            }
            if (res.action === 'add') {
                ensureList();
                if (res.html && list) list.insertAdjacentHTML('afterbegin', res.html);
                if (addForm) addForm.reset();
            } else if (res.action === 'add_plan') {
                ensurePlanList();
                if (res.html && planList) planList.insertAdjacentHTML('afterbegin', res.html);
                if (planAddForm) planAddForm.reset();
            } else if (res.action === 'toggle' || res.action === 'update_item') {
                var targetId = res.id || res.parent_id;
                if (list && targetId) {
                    var item = list.querySelector('li[data-id="' + targetId + '"]');
                    if (item && res.html) item.outerHTML = res.html;
                }
            } else if (res.action === 'update_plan') {
                if (planList) {
                    var card = planList.querySelector('[data-plan="' + res.id + '"]');
                    if (card && res.html) card.outerHTML = res.html;
                }
            } else if (res.action === 'delete') {
                if (list) {
                    var item = list.querySelector('li[data-id="' + res.id + '"]');
                    if (item) item.remove();
                    if (list.children.length === 0) {
                        var ph = document.createElement('div');
                        ph.className = 'admin-empty';
                        ph.id = 'todoEmpty';
                        ph.innerHTML = '<div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div><div class="ae-title">No TODO items yet</div><div class="ae-text">Add the first task above.</div>';
                        list.parentNode.replaceChild(ph, list);
                        list = null;
                        empty = ph;
                    }
                }
            } else if (res.action === 'delete_plan') {
                if (planList) {
                    var card = planList.querySelector('[data-plan="' + res.id + '"]');
                    if (card) card.remove();
                    if (planList.children.length === 0) {
                        var ph2 = document.createElement('div');
                        ph2.className = 'admin-empty';
                        ph2.id = 'planEmpty';
                        ph2.innerHTML = '<div class="ae-icon"><span class="material-icons" aria-hidden="true">lightbulb</span></div><div class="ae-title">No plans yet</div><div class="ae-text">Add the first plan above.</div>';
                        planList.parentNode.replaceChild(ph2, planList);
                        planList = null;
                        planEmpty = ph2;
                    }
                }
            }
        }).catch(function () {
            (window.repdocToast ? repdocToast('সংযোগে সমস্যা — আবার চেষ্টা করুন।', 'error') : alert('সংযোগে সমস্যা — আবার চেষ্টা করুন।'));
        }).finally(function () {
            if (submitter) submitter.disabled = false;
        });
    }

    function showModal(form) {
        pendingDeleteForm = form;
        var title = document.getElementById('todoModalTitle');
        var msg = document.getElementById('todoModalText');
        if (form.classList.contains('subtask-delete-form')) {
            if (title) title.textContent = 'Delete sub-task?';
            if (msg) msg.textContent = 'Are you sure you want to delete this sub-task?';
        } else if (form.classList.contains('plan-delete-form')) {
            if (title) title.textContent = 'Delete plan?';
            if (msg) msg.textContent = 'Are you sure you want to delete this plan?';
        } else {
            if (title) title.textContent = 'Delete TODO?';
            if (msg) msg.textContent = 'এই কাজটি মুছে ফেলবেন? এটি ফেরানো যাবে না।';
        }
        if (backdrop) {
            if (typeof backdrop.showModal === 'function') {
                try { backdrop.showModal(); } catch (err) { backdrop.setAttribute('open', ''); }
            } else {
                backdrop.setAttribute('open', '');
            }
        }
    }
    function hideModal() {
        pendingDeleteForm = null;
        if (backdrop) {
            try { backdrop.close(); } catch (err) { backdrop.removeAttribute('open'); }
        }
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
        btn.textContent = 'Sub-tasks (' + count + ') ' + (expanded ? '▾' : '▸');
    });
    // Todo submit delegation
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.matches || !form.matches('form')) return;
        if (form === addForm) return;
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
                if (form) form.hidden = false;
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
