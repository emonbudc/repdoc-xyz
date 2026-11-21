<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'Session expired — please try again.', 'my-union-members.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'mp-save') {
        $id = trim((string) ($_POST['id'] ?? ''));
        $result = repdoc_union_members_upsert($id, [
            'name'        => (string) ($_POST['name'] ?? ''),
            'designation' => (string) ($_POST['designation'] ?? ''),
            'ward'        => (string) ($_POST['ward'] ?? ''),
            'phone'       => (string) ($_POST['phone'] ?? ''),
            'address'     => (string) ($_POST['address'] ?? ''),
            'remark'      => (string) ($_POST['remark'] ?? ''),
        ]);
        if (!$result['ok']) {
            repdoc_union_done('error', (string) ($result['error'] ?? 'Could not save the member.'), 'my-union-members.php');
        }
        repdoc_union_done('ok', $id !== '' ? 'Member updated.' : 'Member added.', 'my-union-members.php');
    }

    if ($action === 'mp-delete') {
        $id = (string) ($_POST['id'] ?? '');
        if (!repdoc_union_members_remove($id)) {
            repdoc_union_done('error', 'Member not found.', 'my-union-members.php');
        }
        repdoc_union_done('ok', 'Member deleted.', 'my-union-members.php');
    }

    redirect('my-union-members.php');
}

$members = repdoc_union_members_all();

admin_page_start('My Union — Members', 'my-union-members.php');
admin_notice();
?>

<div class="muf-page" id="muMembers">
    <div class="muf-head">
        <div class="muf-head-icon"><?= muf_icon('users') ?></div>
        <div class="muf-head-text">
            <h1>My Union – Members</h1>
            <p>ইউনিয়ন পরিষদের সদস্যদের তথ্য পরিচালনা করুন</p>
        </div>
        <nav class="muf-crumb-pill" aria-label="Breadcrumb">
            <a href="index.php" aria-label="Dashboard"><?= muf_icon('home') ?></a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <a href="my-union-chairman.php">My Union</a>
            <span class="muf-sep"><?= muf_icon('chevron') ?></span>
            <span class="muf-now">Members</span>
        </nav>
    </div>

    <div class="muf-card">
        <div class="muf-card-head">
            <span class="muf-tile muf-tile-blue"><?= muf_icon('user-plus') ?></span>
            <h2 class="muf-card-title">Add member</h2>
        </div>

        <form id="mpForm" class="muf-form-grid" method="post" data-live action="my-union-members.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mp-save">
            <input type="hidden" name="id" value="">
            <label class="muf-field"><span>নাম</span><input class="muf-input" type="text" name="name" maxlength="160" required></label>
            <label class="muf-field"><span>পদবী</span><input class="muf-input" type="text" name="designation" maxlength="120" value="ইউনিয়ন পরিষদের মেম্বার"></label>
            <label class="muf-field"><span>ওয়ার্ড</span><input class="muf-input" type="text" name="ward" maxlength="40"></label>
            <label class="muf-field"><span>মোবাইল নম্বর</span><input class="muf-input" type="text" name="phone" maxlength="60"></label>
            <label class="muf-field"><span>মন্তব্য</span><input class="muf-input" type="text" name="remark" maxlength="200"></label>
            <label class="muf-field"><span>ঠিকানা</span><input class="muf-input" type="text" name="address" maxlength="300"></label>
            <div class="muf-form-actions">
                <button type="submit" class="muf-btn muf-btn-primary"><?= muf_icon('save') ?> Add member</button>
                <button type="button" class="muf-btn muf-btn-outline" data-mp-cancel hidden>Cancel</button>
            </div>
        </form>
    </div>

    <div class="muf-card">
        <div class="muf-card-head">
            <span class="muf-tile muf-tile-cyan"><?= muf_icon('users') ?></span>
            <h2 class="muf-card-title">Union Parishad members</h2>
            <span class="muf-count-note"><?= number_format(count($members)) ?> members</span>
        </div>

        <?php if ($members === []): ?>
            <div class="muf-empty">No members yet — add the first one above.</div>
        <?php else: ?>
            <div class="muf-table-scroll">
                <table class="muf-table muf-table-wide">
                    <thead>
                        <tr>
                            <th>ক্রমিক</th>
                            <th>নাম</th>
                            <th>পদবী</th>
                            <th>ওয়ার্ড</th>
                            <th>মোবাইল নম্বর</th>
                            <th>ঠিকানা</th>
                            <th>মন্তব্য</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($members as $i => $member): ?>
                        <tr>
                            <td><?= e(repdoc_union_bn_digits(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT))) ?></td>
                            <td><strong><?= e($member['name']) ?></strong></td>
                            <td><?= e($member['designation'] !== '' ? $member['designation'] : '—') ?></td>
                            <td><?= e($member['ward'] !== '' ? $member['ward'] : '—') ?></td>
                            <td><?= e($member['phone'] !== '' ? $member['phone'] : '—') ?></td>
                            <td><?= e($member['address'] !== '' ? $member['address'] : '—') ?></td>
                            <td><?= e($member['remark'] !== '' ? $member['remark'] : '—') ?></td>
                            <td class="muf-actions-cell">
                                <div class="muf-row-actions">
                                    <button type="button" class="muf-btn muf-btn-sm muf-btn-outline"
                                            data-mp-edit
                                            data-id="<?= e($member['id']) ?>"
                                            data-name="<?= e($member['name']) ?>"
                                            data-designation="<?= e($member['designation']) ?>"
                                            data-ward="<?= e($member['ward']) ?>"
                                            data-phone="<?= e($member['phone']) ?>"
                                            data-address="<?= e($member['address']) ?>"
                                            data-remark="<?= e($member['remark']) ?>"><?= muf_icon('edit') ?> Edit</button>
                                    <form method="post" data-live action="my-union-members.php" onsubmit="return confirm('Delete this member?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="mp-delete">
                                        <input type="hidden" name="id" value="<?= e($member['id']) ?>">
                                        <button type="submit" class="muf-btn muf-btn-sm muf-btn-danger-soft"><?= muf_icon('trash') ?> Delete</button>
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
</div>

<script>
(function () {
    var host = document.getElementById('muMembers');
    if (!host) return;
    var busy = false;

    function form() { return document.getElementById('mpForm'); }

    function load(url) {
        if (busy) return;
        busy = true;
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('muMembers');
                if (!next) { location.reload(); return; }
                host.innerHTML = next.innerHTML;
            })
            .catch(function () { location.reload(); })
            .finally(function () { busy = false; });
    }

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh && res.url) load(res.url);
    });

    document.addEventListener('click', function (ev) {
        var edit = ev.target.closest('[data-mp-edit]');
        if (edit) {
            ev.preventDefault();
            var f = form();
            if (!f) return;
            f.elements['id'].value = edit.getAttribute('data-id') || '';
            ['name', 'designation', 'ward', 'phone', 'address', 'remark'].forEach(function (key) {
                f.elements[key].value = edit.getAttribute('data-' + key) || '';
            });
            var submit = f.querySelector('[type="submit"]');
            if (submit) submit.textContent = 'Update member';
            var cancel = f.querySelector('[data-mp-cancel]');
            if (cancel) cancel.hidden = false;
            f.scrollIntoView({ behavior: 'smooth', block: 'center' });
            f.elements['name'].focus({ preventScroll: true });
            return;
        }
        if (ev.target.closest('[data-mp-cancel]')) {
            var f2 = form();
            if (!f2) return;
            f2.reset();
            f2.elements['id'].value = '';
            var s2 = f2.querySelector('[type="submit"]');
            if (s2) s2.textContent = 'Add member';
            var c2 = f2.querySelector('[data-mp-cancel]');
            if (c2) c2.hidden = true;
        }
    });
})();
</script>

<?php
admin_page_end();
