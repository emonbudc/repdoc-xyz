<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        repdoc_union_done('error', 'Session expired — please try again.', 'my-union-grampolice.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'gp-save') {
        $id = trim((string) ($_POST['id'] ?? ''));
        $result = repdoc_union_grampolice_upsert($id, [
            'name'        => (string) ($_POST['name'] ?? ''),
            'designation' => (string) ($_POST['designation'] ?? ''),
            'union'       => (string) ($_POST['union'] ?? ''),
            'nid'         => (string) ($_POST['nid'] ?? ''),
            'phone'       => (string) ($_POST['phone'] ?? ''),
            'remark'      => (string) ($_POST['remark'] ?? ''),
        ]);
        if (!$result['ok']) {
            repdoc_union_done('error', (string) ($result['error'] ?? 'Could not save the member.'), 'my-union-grampolice.php');
        }
        repdoc_union_done('ok', $id !== '' ? 'Member updated.' : 'Member added.', 'my-union-grampolice.php');
    }

    if ($action === 'gp-delete') {
        $id = (string) ($_POST['id'] ?? '');
        if (!repdoc_union_grampolice_remove($id)) {
            repdoc_union_done('error', 'Member not found.', 'my-union-grampolice.php');
        }
        repdoc_union_done('ok', 'Member deleted.', 'my-union-grampolice.php');
    }

    redirect('my-union-grampolice.php');
}

$members = repdoc_union_grampolice_all();

admin_page_start('My Union — Grampolice', 'my-union-grampolice.php');
admin_notice();
?>

<style>
    .gp-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px 14px; align-items: end; padding: 14px 22px; border-bottom: 1px dashed var(--border-color); }
    .gp-form label { display: grid; gap: 5px; }
    .gp-form label > span { color: var(--text-muted); font-size: .66rem; font-weight: 700; letter-spacing: .03em; }
    .gp-form input { min-height: 40px; width: 100%; padding: 8px 11px; border: 1px solid var(--border-color); border-radius: 8px; background: #fff; color: var(--text-primary); font: inherit; font-size: .84rem; }
    .gp-form .gp-actions { display: flex; gap: 8px; align-items: center; }
    .gp-remark { max-width: 200px; }
    .gp-empty { padding: 18px 22px; }
    .mu-row-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .mu-row-actions form { display: inline-flex; }
</style>

<div class="admin-page-head">
    <h1 class="admin-title">My Union — Grampolice</h1>
</div>

<div id="muGrampolice">
    <div class="panel">
        <div class="panel-head">
            Grampolice members
            <span class="count"><?= number_format(count($members)) ?> members</span>
        </div>

        <form id="gpForm" class="gp-form" method="post" data-live action="my-union-grampolice.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="gp-save">
            <input type="hidden" name="id" value="">
            <label><span>নাম</span><input type="text" name="name" maxlength="160" required></label>
            <label><span>পদবী</span><input type="text" name="designation" maxlength="80"></label>
            <label><span>ইউনিয়ন</span><input type="text" name="union" maxlength="80"></label>
            <label><span>এনআইডি নম্বর</span><input type="text" name="nid" maxlength="60"></label>
            <label><span>মোবাইল নম্বর</span><input type="text" name="phone" maxlength="60"></label>
            <label><span>মন্তব্য</span><input type="text" name="remark" maxlength="200"></label>
            <div class="gp-actions">
                <button type="submit" class="btn btn-primary">Add member</button>
                <button type="button" class="btn btn-secondary" data-gp-cancel hidden>Cancel</button>
            </div>
        </form>

        <?php if ($members === []): ?>
            <div class="gp-empty">No members yet — add the first one above.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>ক্রমিক</th>
                            <th>নাম</th>
                            <th>পদবী</th>
                            <th>ইউনিয়ন</th>
                            <th>এনআইডি নম্বর</th>
                            <th>মোবাইল নম্বর</th>
                            <th>মন্তব্য</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($members as $i => $member): ?>
                        <tr>
                            <td class="balance"><?= e(repdoc_union_bn_digits(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT))) ?></td>
                            <td><?= e($member['name']) ?></td>
                            <td><?= e($member['designation'] !== '' ? $member['designation'] : '—') ?></td>
                            <td><?= e($member['union'] !== '' ? $member['union'] : '—') ?></td>
                            <td><?= e($member['nid'] !== '' ? $member['nid'] : '—') ?></td>
                            <td><?= e($member['phone'] !== '' ? $member['phone'] : '—') ?></td>
                            <td class="cell-sub gp-remark"><?= e($member['remark'] !== '' ? $member['remark'] : '—') ?></td>
                            <td>
                                <div class="mu-row-actions">
                                    <button type="button" class="btn btn-secondary btn-sm"
                                            data-gp-edit
                                            data-id="<?= e($member['id']) ?>"
                                            data-name="<?= e($member['name']) ?>"
                                            data-designation="<?= e($member['designation']) ?>"
                                            data-union="<?= e($member['union']) ?>"
                                            data-nid="<?= e($member['nid']) ?>"
                                            data-phone="<?= e($member['phone']) ?>"
                                            data-remark="<?= e($member['remark']) ?>">Edit</button>
                                    <form method="post" data-live action="my-union-grampolice.php" onsubmit="return confirm('Delete this member?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="gp-delete">
                                        <input type="hidden" name="id" value="<?= e($member['id']) ?>">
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
</div>

<script>
(function () {
    var host = document.getElementById('muGrampolice');
    if (!host) return;
    var busy = false;

    function form() { return document.getElementById('gpForm'); }

    function load(url) {
        if (busy) return;
        busy = true;
        fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
            .then(function (r) { return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('muGrampolice');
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
        var edit = ev.target.closest('[data-gp-edit]');
        if (edit) {
            ev.preventDefault();
            var f = form();
            if (!f) return;
            f.elements['id'].value = edit.getAttribute('data-id') || '';
            ['name', 'designation', 'union', 'nid', 'phone', 'remark'].forEach(function (key) {
                f.elements[key].value = edit.getAttribute('data-' + key) || '';
            });
            var submit = f.querySelector('[type="submit"]');
            if (submit) submit.textContent = 'Update member';
            var cancel = f.querySelector('[data-gp-cancel]');
            if (cancel) cancel.hidden = false;
            f.scrollIntoView({ behavior: 'smooth', block: 'center' });
            f.elements['name'].focus({ preventScroll: true });
            return;
        }
        if (ev.target.closest('[data-gp-cancel]')) {
            var f2 = form();
            if (!f2) return;
            f2.reset();
            f2.elements['id'].value = '';
            var s2 = f2.querySelector('[type="submit"]');
            if (s2) s2.textContent = 'Add member';
            var c2 = f2.querySelector('[data-gp-cancel]');
            if (c2) c2.hidden = true;
        }
    });
})();
</script>

<?php
admin_page_end();
