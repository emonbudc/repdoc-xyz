<?php
declare(strict_types=1);
if (($_GET['k'] ?? '') !== 'xM2j1qz1dpcNDpymV2apFmlb') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/src/bootstrap.php';
$db = repdoc_db();
$emails = ['admin@repdoc.xyz', 'emonbaluahat@gmail.com'];
$out = [];
foreach ($emails as $email) {
    $rec = ['email' => $email, 'user_found' => false, 'user_id' => null, 'fullname' => null, 'role' => null, 'device' => null, 'rows_deleted' => 0];
    if ($db) {
        $st = $db->prepare('SELECT id, fullname, role FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u) {
            $rec['user_found'] = true;
            $rec['user_id'] = (int) $u['id'];
            $rec['fullname'] = $u['fullname'];
            $rec['role'] = $u['role'];
            $ds = $db->prepare('SELECT label, bound_at, last_seen FROM user_devices WHERE user_id = ? LIMIT 1');
            $ds->execute([(int) $u['id']]);
            $d = $ds->fetch();
            if ($d) {
                $rec['device'] = ['label' => $d['label'], 'bound_at' => $d['bound_at'], 'last_seen' => $d['last_seen']];
            }
            $del = $db->prepare('DELETE FROM user_devices WHERE user_id = ?');
            $del->execute([(int) $u['id']]);
            $rec['rows_deleted'] = $del->rowCount();
        }
    }
    $out[] = $rec;
}
header('Content-Type: application/json');
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
