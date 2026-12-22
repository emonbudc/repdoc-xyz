<?php
declare(strict_types=1);

/**
 * TEMPORARY admin-only read endpoint (owner approved 2026-12-22).
 * Returns Jahid's saved Jorgacha (office_id 1358) villages from
 * user_villages so they can be installed permanently for all users.
 * Read-only. REMOVE after the list is read and installed.
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$db = repdoc_db();
if (!$db instanceof PDO) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'db unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $st = $db->prepare(
        "SELECT u.id AS user_id, u.fullname,
                v.ward_no, v.village_bn, v.village_en,
                v.post_bn, v.post_en, v.post_code
           FROM users u
           JOIN user_villages v ON v.user_id = u.id AND v.office_id = 1358
          WHERE u.fullname LIKE ? OR u.fullname LIKE ?
          ORDER BY u.id ASC, v.ward_no ASC, v.village_bn ASC"
    );
    $st->execute(['%Jahid%', '%জাহিদ%']);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $users = [];
    foreach ($rows as $r) {
        $uid = (int) $r['user_id'];
        if (!isset($users[$uid])) {
            $users[$uid] = ['user_id' => $uid, 'fullname' => (string) $r['fullname'], 'villages' => []];
        }
        $users[$uid]['villages'][] = [
            'ward_no' => (int) $r['ward_no'],
            'village_bn' => (string) $r['village_bn'],
            'village_en' => (string) $r['village_en'],
            'post_bn' => (string) $r['post_bn'],
            'post_en' => (string) $r['post_en'],
            'post_code' => (string) $r['post_code'],
        ];
    }

    echo json_encode([
        'ok' => true,
        'office_id' => 1358,
        'matched_users' => array_values($users),
        'total_villages' => count($rows),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'query failed'], JSON_UNESCAPED_UNICODE);
}
