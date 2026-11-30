<?php
declare(strict_types=1);

/**
 * Repdoc — admin: BDRIS Tools saved applications, per user.
 *
 * Saved BDRIS applications (birth / death / correction) are private to
 * the user who submitted them: tools/bdris-tools/saved.php only ever
 * lists the signed-in user's own. This page is the admin's review
 * window — pick any user as a filter and view/print their applications
 * (read-only; deleting stays with the owner).
 */

require_once __DIR__ . '/includes/layout.php';

function ba_apps_dir(): string
{
    return dirname(__DIR__) . '/tools/bdris-tools/cache/apps/';
}

function ba_apps(): array
{
    $dir = ba_apps_dir();
    $rows = [];
    $indexPath = $dir . 'index.json';
    if (is_file($indexPath)) {
        $j = json_decode((string) @file_get_contents($indexPath), true);
        if (is_array($j)) {
            foreach ($j as $key => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $row['key'] = (string) $key;
                $rows[] = $row;
            }
        }
    }
    if (!$rows && is_dir($dir)) {
        foreach (glob($dir . '*.json') ?: [] as $file) {
            $name = basename($file);
            if ($name === 'index.json') {
                continue;
            }
            $d = json_decode((string) @file_get_contents($file), true);
            if (!is_array($d)) {
                continue;
            }
            $d['key'] = preg_replace('/\.json$/', '', $name);
            $rows[] = $d;
        }
    }
    usort($rows, function ($a, $b) {
        return strcmp(
            (string) ($b['submitted_iso'] ?? $b['submitted_at'] ?? ''),
            (string) ($a['submitted_iso'] ?? $a['submitted_at'] ?? '')
        );
    });
    return $rows;
}

$apps = ba_apps();

// Owner labels: prefer the live users table, fall back to the name
// snapshot stored with each application.
$userNames = [];
try {
    $st = db()->query('SELECT id, fullname, email FROM users');
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $label = trim((string) ($u['fullname'] ?? ''));
        $userNames[(int) $u['id']] = $label !== '' ? $label : (string) ($u['email'] ?? '');
    }
} catch (Throwable $e) {
    $userNames = [];
}
$ownerCounts = [];
foreach ($apps as $row) {
    $uid = (int) ($row['user_id'] ?? 0);
    $ownerCounts[$uid] = ($ownerCounts[$uid] ?? 0) + 1;
    if (!isset($userNames[$uid]) && trim((string) ($row['user_name'] ?? '')) !== '') {
        $userNames[$uid] = (string) $row['user_name'];
    }
}
uksort($ownerCounts, function ($a, $b) use ($ownerCounts) {
    return $ownerCounts[$b] <=> $ownerCounts[$a];
});

$filterUser = (int) ($_GET['user'] ?? 0);
$typeFilter = (string) ($_GET['type'] ?? 'all');
if (!in_array($typeFilter, ['all', 'birth', 'death', 'correction'], true)) {
    $typeFilter = 'all';
}
$kindLabels = ['birth' => 'জন্ম নিবন্ধন', 'death' => 'মৃত্যু নিবন্ধন', 'correction' => 'সংশোধন আবেদন'];

$shown = array_values(array_filter($apps, function ($row) use ($filterUser, $typeFilter) {
    if ($filterUser > 0 && (int) ($row['user_id'] ?? 0) !== $filterUser) {
        return false;
    }
    if ($typeFilter !== 'all' && (string) ($row['kind'] ?? 'birth') !== $typeFilter) {
        return false;
    }
    return true;
}));

admin_page_start('BDRIS Tools — আবেদনসমূহ', 'bdris-tools.php');
?>

<div class="panel">
    <div class="panel-head">ইউজার ফিল্টার</div>
    <div class="panel-body">
        <p>মোট সংরক্ষিত আবেদন: <strong><?= e(repdoc_bn_digits((string) count($apps))) ?></strong>টি।
            প্রতিটি ইউজার টুলস পেজে শুধু নিজের আবেদনই দেখেন — এখানে আপনি যেকোনো ইউজারের আবেদন দেখে প্রিন্ট করতে পারবেন (শুধু view/print; মোছা যাবে না)।</p>
        <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
            <label>ইউজার
                <select name="user">
                    <option value="0"<?= $filterUser === 0 ? ' selected' : '' ?>>সব ইউজার (<?= e(repdoc_bn_digits((string) count($apps))) ?>)</option>
                    <?php foreach ($ownerCounts as $uid => $cnt): ?>
                        <option value="<?= (int) $uid ?>"<?= $filterUser === (int) $uid ? ' selected' : '' ?>>
                            <?= e($userNames[(int) $uid] ?? ('ইউজার #' . (int) $uid)) ?> (<?= e(repdoc_bn_digits((string) $cnt)) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>ধরন
                <select name="type">
                    <option value="all"<?= $typeFilter === 'all' ? ' selected' : '' ?>>সব ধরন</option>
                    <?php foreach ($kindLabels as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= $typeFilter === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn">ফিল্টার করুন</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-head">আবেদনসমূহ (<?= e(repdoc_bn_digits((string) count($shown))) ?>টি)</div>
    <div class="panel-body">
        <?php if (!$shown): ?>
            <p>এই ফিল্টারে কোনো আবেদন পাওয়া যায়নি।</p>
        <?php else: ?>
            <table class="data">
                <tr>
                    <th>ধরন</th><th>আবেদন নং</th><th>নাম</th><th>জন্ম / মৃত্যু</th>
                    <th>জমার সময়</th><th>অফিস</th><th>মালিক</th><th></th>
                </tr>
                <?php foreach ($shown as $row): ?>
                    <?php
                    $kind = (string) ($row['kind'] ?? 'birth');
                    $ownerId = (int) ($row['user_id'] ?? 0);
                    $when = (string) ($row['submitted_at'] ?? '');
                    if ($when === '' && !empty($row['submitted_iso'])) {
                        $ts = strtotime((string) $row['submitted_iso']);
                        $when = $ts ? date('d/m/Y, h:i A', $ts) : '';
                    }
                    $viewUrl = 'https://tools.repdoc.xyz/tools/bdris-tools/saved.php?id='
                        . rawurlencode((string) ($row['key'] ?? '')) . '&admin_view=1';
                    ?>
                    <tr>
                        <td><?= e($kindLabels[$kind] ?? $kindLabels['birth']) ?></td>
                        <td><?= e((string) ($row['application'] ?? '')) ?></td>
                        <td><?= e(trim((string) ($row['name_bn'] ?? '') . ' ' . (string) ($row['name_en'] ?? ''))) ?></td>
                        <td><?= e($kind === 'death' ? (string) ($row['dod'] ?? '') : (string) ($row['dob'] ?? '')) ?></td>
                        <td><?= e($when) ?></td>
                        <td><?= e((string) ($row['office'] ?? '')) ?></td>
                        <td><?= e($userNames[$ownerId] ?? ('#' . $ownerId)) ?></td>
                        <td><a href="<?= e($viewUrl) ?>" target="_blank" rel="noopener">দেখুন / প্রিন্ট</a></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php admin_page_end(); ?>
