<?php
declare(strict_types=1);

/**
 * Repdoc — admin: entrepreneur applications.
 *
 * Review UDC entrepreneur account claims submitted via
 * Entrepreneur/apply/. Approve / reject / delete (POST → flash → redirect,
 * same pattern as users.php).
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/entrepreneur_account.php';

$db = repdoc_db();

// ── Handle actions (POST → flash → redirect, so a refresh never re-posts) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch — please try again.');
        redirect('entrepreneur.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $appId  = (int) ($_POST['app_id'] ?? 0);
    $returnQ      = (string) ($_POST['return_q'] ?? '');
    $returnStatus = (string) ($_POST['return_status'] ?? '');
    $back   = 'entrepreneur.php?' . http_build_query(array_filter([
        'q'      => $returnQ,
        'status' => $returnStatus,
    ], static fn($v) => $v !== ''));

    if ($appId <= 0 && $action !== 'create_udc') {
        flash_set('error', 'Application not found.');
        redirect($back);
    }

    try {
        switch ($action) {
            case 'create_udc':
                $fullname = trim((string) ($_POST['fullname'] ?? ''));
                $mobile   = trim((string) ($_POST['mobile'] ?? ''));
                $email    = trim((string) ($_POST['email'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                $union    = trim((string) ($_POST['union_parishad'] ?? ''));
                $upazila  = trim((string) ($_POST['upazila'] ?? ''));
                $district = trim((string) ($_POST['district'] ?? ''));
                $identity = entrepreneur_identity_clean($_POST);
                if ($fullname === '' || $mobile === '' || $email === '' || $union === '' || $upazila === '' || $district === '') {
                    flash_set('error', 'সব ঘর পূরণ করুন।');
                    break;
                }
                if (($identityError = entrepreneur_identity_error($identity)) !== '') {
                    flash_set('error', $identityError);
                    break;
                }
                $docFile = $_FILES['id_doc'] ?? null;
                if (!is_array($docFile) || ($docFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    flash_set('error', 'আইডি কার্ড / ট্রেড লাইসেন্সের ছবি দিন।');
                    break;
                }
                if (repdoc_validate_image_upload($docFile) === '') {
                    flash_set('error', 'ছবিটি JPG বা PNG হতে হবে (সর্বোচ্চ ২ MB)।');
                    break;
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    flash_set('error', 'ইমেইল ঠিকানা সঠিক নয়।');
                    break;
                }
                if (strlen($password) < 6) {
                    flash_set('error', 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।');
                    break;
                }
                $st = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
                $st->execute([$email]);
                if ((int) $st->fetchColumn() > 0) {
                    flash_set('error', 'এই ইমেইলে ইতিমধ্যে অ্যাকাউন্ট আছে।');
                    break;
                }
                $newAppId = 0;
                $stored = ['path' => ''];
                $db->beginTransaction();
                try {
                    $db->prepare("INSERT INTO users (fullname, email, phone, password, role, status, balance, created_at)
                                  VALUES (?, ?, ?, ?, 'user', 'approved', 0, ?)")
                       ->execute([$fullname, $email, $mobile, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
                    $newUid = (int) $db->lastInsertId();
                    $db->prepare("INSERT INTO entrepreneur_apps (fullname, mobile, email, union_parishad, upazila, district, message, status, chairman_name_bn, chairman_name_en, leader_title, identity_type, org_name, applicant_role, id_address, created_at)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, 'approved', ?, ?, ?, ?, ?, ?, ?, ?)")
                       ->execute([$fullname, $mobile, $email, $union, $upazila, $district, 'Created by admin',
                           trim((string) ($_POST['chairman_name_bn'] ?? '')), trim((string) ($_POST['chairman_name_en'] ?? '')),
                           trim((string) ($_POST['leader_title'] ?? 'chairman')),
                           $identity['identity_type'], $identity['org_name'], $identity['applicant_role'], $identity['id_address'],
                           date('Y-m-d H:i:s')]);
                    $newAppId = (int) $db->lastInsertId();
                    $stored = entrepreneur_store_identity_doc($docFile, $newAppId);
                    if (!$stored['ok']) {
                        throw new RuntimeException((string) $stored['message']);
                    }
                    $db->prepare('UPDATE entrepreneur_apps SET id_doc_path = ? WHERE id = ?')->execute([$stored['path'], $newAppId]);
                    $db->commit();
                } catch (Throwable $ex) {
                    if ($db->inTransaction()) $db->rollBack();
                    if (($stored['path'] ?? '') !== '') entrepreneur_remove_identity_doc((string) $stored['path']);
                    if ($ex instanceof RuntimeException) {
                        flash_set('error', $ex->getMessage());
                        break;
                    }
                    throw $ex;
                }
                $chairBn = trim((string) ($_POST['chairman_name_bn'] ?? ''));
                $chairEn = trim((string) ($_POST['chairman_name_en'] ?? ''));
                $officeSaved = save_office_profile($newUid, [
                    'office_type'      => 'union',
                    'office_name'      => trim((string) ($_POST['office_name'] ?? $union)),
                    'office_name_en'   => trim((string) ($_POST['office_name_en'] ?? '')),
                    'chairman_name'    => $chairBn !== '' ? $chairBn : $chairEn,
                    'chairman_name_en' => $chairEn,
                    'upazila'          => $upazila,
                    'upazila_en'       => trim((string) ($_POST['upazila_en'] ?? '')),
                    'district'         => $district,
                    'district_en'      => trim((string) ($_POST['district_en'] ?? '')),
                ]);
                flash_set('ok', 'UDC অ্যাকাউন্ট তৈরি হয়েছে (লগইন: ' . $email . ')' . ($officeSaved ? '' : ' — অফিস তথ্য সেভ হয়নি।'));
                break;

            case 'approve':
                $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $app = $st->fetch() ?: null;
                if (!$app) {
                    flash_set('error', 'Application not found.');
                    break;
                }
                $appEmail = trim((string) ($app['email'] ?? ''));
                if ($appEmail !== '' && empty($app['email_verified_at'])) {
                    $verifyToken = repdoc_ent_issue_token($appId, 'verify', 172800);
                    $verifySent = $verifyToken !== '' && repdoc_ent_send_verification($app, $verifyToken);
                    flash_set($verifySent ? 'ok' : 'error', $verifySent
                        ? 'Verification email sent. Approve again after the applicant verifies the email address.'
                        : 'Applicant has not verified the email address yet.');
                    break;
                }
                $db->prepare("UPDATE entrepreneur_apps SET status = 'approved' WHERE id = ?")->execute([$appId]);
                // Link office profile when the login account already exists.
                if (!empty($app['email'])) {
                    $st = $db->prepare('SELECT id FROM users WHERE email = ?');
                    $st->execute([$app['email']]);
                    $auid = (int) ($st->fetchColumn() ?: 0);
                    if ($auid > 0) {
                        $existing = office_profile($auid);
                        save_office_profile($auid, array_merge($existing, [
                            'office_type'      => 'union',
                            'office_name'      => (string) ($app['union_parishad'] ?? ''),
                            'chairman_name'    => (string) (($app['chairman_name_bn'] ?? '') !== '' ? $app['chairman_name_bn'] : ($app['chairman_name_en'] ?? '')),
                            'chairman_name_en' => (string) ($app['chairman_name_en'] ?? ''),
                            'upazila'          => (string) ($app['upazila'] ?? ''),
                            'district'         => (string) ($app['district'] ?? ''),
                        ]));
                    }
                }
                $setupSent = false;
                if ($appEmail !== '') {
                    $setupToken = repdoc_ent_issue_token($appId, 'setup', 604800);
                    $setupSent = $setupToken !== '' && repdoc_ent_send_setup($app, $setupToken);
                }
                flash_set('ok', 'Application approved.' . ($appEmail === '' ? '' : ($setupSent ? ' Setup email sent.' : ' Setup email could not be sent.')));
                break;

            case 'toggle_archive':
                $st = $db->prepare('SELECT archive_access FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $current = $st->fetchColumn();
                if ($current === false) {
                    flash_set('error', 'Application not found.');
                    break;
                }
                $grant = ((int) $current === 1) ? 0 : 1;
                $db->prepare('UPDATE entrepreneur_apps SET archive_access = ? WHERE id = ?')->execute([$grant, $appId]);
                flash_set('ok', $grant === 1 ? 'Document Archive access granted.' : 'Document Archive access revoked.');
                break;

            case 'toggle_birth_search':
                $st = $db->prepare('SELECT birth_search_access FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $current = $st->fetchColumn();
                if ($current === false) {
                    flash_set('error', 'Application not found.');
                    break;
                }
                $grant = ((int) $current === 1) ? 0 : 1;
                $db->prepare('UPDATE entrepreneur_apps SET birth_search_access = ? WHERE id = ?')->execute([$grant, $appId]);
                flash_set('ok', $grant === 1 ? 'Birth Search access granted.' : 'Birth Search access revoked.');
                break;

            case 'set_history_limit':
                $historyLimit = (int) ($_POST['history_limit'] ?? 0);
                if ($historyLimit < 1 || $historyLimit > 500) {
                    flash_set('error', 'History limit must be between 1 and 500.');
                    break;
                }
                $st = $db->prepare('SELECT id FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                if ($st->fetchColumn() === false) {
                    flash_set('error', 'Application not found.');
                    break;
                }
                $db->prepare('UPDATE entrepreneur_apps SET history_limit = ? WHERE id = ?')->execute([$historyLimit, $appId]);
                flash_set('ok', 'History log limit set to ' . $historyLimit . '.');
                break;

            case 'reject':
                $db->prepare("UPDATE entrepreneur_apps SET status = 'rejected' WHERE id = ?")->execute([$appId]);
                flash_set('ok', 'Application rejected.');
                break;

            case 'delete':
                $db->prepare('DELETE FROM entrepreneur_apps WHERE id = ?')->execute([$appId]);
                flash_set('ok', 'Application deleted.');
                break;

            case 'edit_app':
                $fullname = trim((string) ($_POST['fullname'] ?? ''));
                $mobile   = trim((string) ($_POST['mobile'] ?? ''));
                $email    = trim((string) ($_POST['email'] ?? ''));
                $union    = trim((string) ($_POST['union_parishad'] ?? ''));
                $upazila  = trim((string) ($_POST['upazila'] ?? ''));
                $district = trim((string) ($_POST['district'] ?? ''));
                $message  = trim((string) ($_POST['message'] ?? ''));
                $chairBn  = trim((string) ($_POST['chairman_name_bn'] ?? ''));
                $chairEn  = trim((string) ($_POST['chairman_name_en'] ?? ''));
                $leader   = trim((string) ($_POST['leader_title'] ?? ''));
                if ($fullname === '' || $mobile === '' || $union === '' || $upazila === '' || $district === '') {
                    flash_set('error', 'সব আবশ্যক ঘর পূরণ করুন।');
                    break;
                }
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    flash_set('error', 'ইমেইল ঠিকানা সঠিক নয়।');
                    break;
                }
                $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $app = $st->fetch() ?: null;
                if (!$app) {
                    flash_set('error', 'Application not found.');
                    break;
                }
                $oldEmail = (string) ($app['email'] ?? '');
                if ($email !== '' && $email !== $oldEmail) {
                    $st = $db->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
                    $st->execute([$email]);
                    if ((int) $st->fetchColumn() > 0) {
                        flash_set('error', 'এই ইমেইলে অন্য অ্যাকাউন্ট আছে।');
                        break;
                    }
                }

                $identity = entrepreneur_identity_clean($_POST);
                $docFile = $_FILES['id_doc'] ?? null;
                $hasNewDoc = is_array($docFile) && ($docFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                $existingType = (string) ($app['identity_type'] ?? '');
                $identityTouched = $identity['identity_type'] !== '' || $identity['org_name'] !== ''
                    || $identity['applicant_role'] !== '' || $identity['id_address'] !== '' || $hasNewDoc;
                $identityActive = $identityTouched || $existingType !== '';
                $oldDocPath = (string) ($app['id_doc_path'] ?? '');
                $newDocPath = $oldDocPath;
                if ($identityActive) {
                    if (($identityError = entrepreneur_identity_error($identity)) !== '') {
                        flash_set('error', $identityError);
                        break;
                    }
                    if ($hasNewDoc && repdoc_validate_image_upload($docFile) === '') {
                        flash_set('error', 'ছবিটি JPG বা PNG হতে হবে (সর্বোচ্চ ২ MB)।');
                        break;
                    }
                    if ($oldDocPath === '' && !$hasNewDoc && $identity['identity_type'] !== '') {
                        flash_set('error', 'আইডি কার্ড / ট্রেড লাইসেন্সের ছবি দিন।');
                        break;
                    }
                }

                $stored = ['path' => ''];
                $db->beginTransaction();
                try {
                    if ($hasNewDoc) {
                        $stored = entrepreneur_store_identity_doc($docFile, $appId);
                        if (!$stored['ok']) {
                            throw new RuntimeException((string) $stored['message']);
                        }
                        $newDocPath = (string) $stored['path'];
                    }
                    $db->prepare('UPDATE entrepreneur_apps SET fullname = ?, mobile = ?, email = ?, union_parishad = ?, upazila = ?, district = ?, message = ?, chairman_name_bn = ?, chairman_name_en = ?, leader_title = ?, identity_type = ?, org_name = ?, applicant_role = ?, id_address = ?, id_doc_path = ? WHERE id = ?')
                       ->execute([$fullname, $mobile, $email, $union, $upazila, $district, $message, $chairBn, $chairEn, $leader,
                           $identity['identity_type'], $identity['org_name'], $identity['applicant_role'], $identity['id_address'], $newDocPath, $appId]);
                    // Keep the linked login account in sync.
                    if ($oldEmail !== '') {
                        $db->prepare('UPDATE users SET fullname = ?, email = ?, phone = ? WHERE email = ?')
                           ->execute([$fullname, $email, $mobile, $oldEmail]);
                    }
                    $db->commit();
                } catch (Throwable $ex) {
                    if ($db->inTransaction()) $db->rollBack();
                    if (($stored['path'] ?? '') !== '') entrepreneur_remove_identity_doc((string) $stored['path']);
                    if ($ex instanceof RuntimeException) {
                        flash_set('error', $ex->getMessage());
                        break;
                    }
                    throw $ex;
                }
                if ($oldDocPath !== '' && $oldDocPath !== $newDocPath) entrepreneur_remove_identity_doc($oldDocPath);
                // Keep the office profile in sync when the account exists.
                if ($email !== '') {
                    $st = $db->prepare('SELECT id FROM users WHERE email = ?');
                    $st->execute([$email]);
                    $auid = (int) ($st->fetchColumn() ?: 0);
                    if ($auid > 0) {
                        $prof = office_profile($auid);
                        save_office_profile($auid, array_merge($prof, [
                            'office_type'      => $prof['office_type'],
                            'office_name'      => $prof['office_name'] !== '' ? $prof['office_name'] : $union,
                            'chairman_name'    => $chairBn !== '' ? $chairBn : $chairEn,
                            'chairman_name_en' => $chairEn !== '' ? $chairEn : $prof['chairman_name_en'],
                            'upazila'          => $upazila,
                            'district'         => $district,
                        ]));
                    }
                }
                flash_set('ok', 'সব তথ্য আপডেট হয়েছে।');
                break;

            case 'reset_pw':
                $newPw = (string) ($_POST['new_password'] ?? '');
                if (strlen($newPw) < 6) {
                    flash_set('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।');
                    break;
                }
                $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $app = $st->fetch() ?: null;
                if (!$app || empty($app['email'])) {
                    flash_set('error', 'Application not found.');
                    break;
                }
                $st = $db->prepare('SELECT id FROM users WHERE email = ?');
                $st->execute([$app['email']]);
                $auid = (int) ($st->fetchColumn() ?: 0);
                if ($auid <= 0) {
                    flash_set('error', 'এই ইমেইলে কোনো লগইন অ্যাকাউন্ট নেই।');
                    break;
                }
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                   ->execute([password_hash($newPw, PASSWORD_DEFAULT), $auid]);
                repdoc_device_unbind($auid);
                flash_set('ok', 'পাসওয়ার্ড রিসেট হয়েছে (' . $app['email'] . ')।');
                break;

            default:
                flash_set('error', 'Unknown action.');
        }
    } catch (Throwable $e) {
        flash_set('error', 'Operation failed — please try again.');
    }

    if (admin_live_request()) {
        admin_live_json(admin_apps_live_payload($db, $action, $appId, $newAppId ?? 0, $returnQ, $returnStatus));
    }

    redirect($back);
}

// ── Filters ──────────────────────────────────────────────────────
$q      = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$apps  = [];
$statusCounts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

if ($db) {
    $where  = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(fullname LIKE ? OR mobile LIKE ? OR email LIKE ? OR union_parishad LIKE ? OR upazila LIKE ? OR district LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }

    $sql = 'SELECT * FROM entrepreneur_apps';
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY (status = \'pending\') DESC, id DESC LIMIT 200';

    try {
        $st = $db->prepare($sql);
        $st->execute($params);
        $apps = $st->fetchAll();
    } catch (Throwable $e) {
        $db = null;
    }
}

// Counts per status for the tabs, narrowed by the active search only.
if ($db) {
    try {
        $countWhere  = [];
        $countParams = [];
        if ($q !== '') {
            $countWhere[] = '(fullname LIKE ? OR mobile LIKE ? OR email LIKE ? OR union_parishad LIKE ? OR upazila LIKE ? OR district LIKE ?)';
            $like = '%' . $q . '%';
            array_push($countParams, $like, $like, $like, $like, $like, $like);
        }
        $countSql = 'SELECT status, COUNT(*) AS n FROM entrepreneur_apps';
        if ($countWhere) $countSql .= ' WHERE ' . implode(' AND ', $countWhere);
        $countSql .= ' GROUP BY status';
        $st = $db->prepare($countSql);
        $st->execute($countParams);
        foreach ($st->fetchAll() as $row) {
            $key = (string) ($row['status'] ?? '');
            $n   = (int) ($row['n'] ?? 0);
            if (isset($statusCounts[$key])) $statusCounts[$key] = $n;
            $statusCounts['all'] += $n;
        }
    } catch (Throwable $e) {}
}

/** Link to this page with the current search and a given status tab. */
$tabUrl = static function (string $tabStatus) use ($q): string {
    $params = array_filter(['q' => $q, 'status' => $tabStatus], static fn($v) => $v !== '');
    return 'entrepreneur.php' . ($params ? '?' . http_build_query($params) : '');
};

// Login accounts linked by email (for password reset + badge).
$accountByEmail = [];
if ($db && $apps) {
    try {
        $emails = array_values(array_unique(array_filter(array_map(static fn($a) => trim((string) ($a['email'] ?? '')), $apps))));
        if ($emails) {
            $st = $db->prepare('SELECT id, email FROM users WHERE email IN (' . implode(',', array_fill(0, count($emails), '?')) . ')');
            $st->execute($emails);
            foreach ($st->fetchAll() as $u) {
                $accountByEmail[(string) $u['email']] = (int) $u['id'];
            }
        }
    } catch (Throwable $e) {}
}

/** Fresh application row, plus the login account it is linked to. */
function admin_app_find(?PDO $db, int $appId): ?array
{
    if (!$db instanceof PDO || $appId <= 0) return null;
    try {
        $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
        $st->execute([$appId]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/** One application row — used by the initial render and by live action replies. */
function admin_app_row(array $a, array $accountByEmail, string $q, string $status): string
{
    $aid = (int) $a['id'];
    $email = trim((string) ($a['email'] ?? ''));
    $hasAccount = $email !== '' && isset($accountByEmail[$email]);
    $appStatus = (string) ($a['status'] ?? 'pending');
    $isApproved = $appStatus === 'approved';
    $archiveAccess = (int) ($a['archive_access'] ?? 0) === 1;
    $birthSearchAccess = (int) ($a['birth_search_access'] ?? 0) === 1;
    $historyLimit = max(1, min(500, (int) ($a['history_limit'] ?? 5)));
    $statusLabels = ['pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'];
    $statusLabel = $statusLabels[$appStatus] ?? ucfirst($appStatus);

    $name = trim((string) ($a['fullname'] ?? ''));
    $initial = $name !== '' ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') : '?';
    $identityType = (string) ($a['identity_type'] ?? '');
    $identityLabels = entrepreneur_identity_types();
    $identityLabel = $identityType !== '' ? ($identityLabels[$identityType] ?? $identityType) : '';
    $orgName = trim((string) ($a['org_name'] ?? ''));
    $applicantRole = trim((string) ($a['applicant_role'] ?? ''));
    $message = trim((string) ($a['message'] ?? ''));
    $chairBn = trim((string) ($a['chairman_name_bn'] ?? ''));
    $chairEn = trim((string) ($a['chairman_name_en'] ?? ''));
    $chairman = trim($chairBn . ' ' . $chairEn);
    $leaderTitle = (string) ($a['leader_title'] ?? '');
    $leaderLabels = ['chairman' => 'Chairman', 'panel' => 'Panel Chairman', 'mayor' => 'Mayor', 'admin' => 'Administrator'];
    $leaderLabel = $leaderTitle !== '' ? ($leaderLabels[$leaderTitle] ?? $leaderTitle) : 'Chairman';
    $createdRaw = (string) ($a['created_at'] ?? '');
    $createdTs = $createdRaw !== '' ? strtotime($createdRaw) : false;
    $createdDate = $createdTs ? date('d M Y', $createdTs) : ($createdRaw !== '' ? $createdRaw : '—');
    $createdTime = $createdTs ? date('H:i', $createdTs) : '';
    $docUrl = !empty($a['id_doc_path']) ? 'entrepreneur-doc.php?id=' . $aid : '';
    $menuId = 'app-menu-' . $aid;
    $liveAttr = ($q === '' && $status === '') ? ' data-live' : '';
    $location = trim((string) ($a['union_parishad'] ?? '') . ', ' . (string) ($a['upazila'] ?? '') . ', ' . (string) ($a['district'] ?? ''), ', ');

    $editData = [
        'id' => $aid,
        'fullname' => $name,
        'mobile' => (string) ($a['mobile'] ?? ''),
        'email' => (string) ($a['email'] ?? ''),
        'union_parishad' => (string) ($a['union_parishad'] ?? ''),
        'upazila' => (string) ($a['upazila'] ?? ''),
        'district' => (string) ($a['district'] ?? ''),
        'message' => (string) ($a['message'] ?? ''),
        'chairman_name_bn' => $chairBn,
        'chairman_name_en' => $chairEn,
        'leader_title' => $leaderTitle !== '' ? $leaderTitle : 'chairman',
        'identity_type' => $identityType,
        'org_name' => $orgName,
        'applicant_role' => $applicantRole,
        'id_address' => (string) ($a['id_address'] ?? ''),
        'doc_url' => $docUrl,
    ];

    ob_start();
    ?>
    <tr id="app-row-<?= $aid ?>" class="ent-row" data-status="<?= e($appStatus) ?>">
        <td>
            <span class="user-cell">
                <span class="ent-avatar" aria-hidden="true"><?= e($initial) ?></span>
                <span class="user-cell-text">
                    <span class="cell-name"><?= e($name !== '' ? $name : '—') ?></span>
                    <span class="cell-sub">#<?= $aid ?><?= !empty($a['mobile']) ? ' · ' . e((string) $a['mobile']) : '' ?></span>
                    <?php if ($email !== ''): ?><span class="cell-sub"><?= e($email) ?></span><?php endif; ?>
                    <span class="ent-tag-row">
                        <?php if ($identityLabel !== ''): ?>
                            <span class="pill <?= $identityType === 'office_staff' ? 'pill-approved' : 'pill-pending' ?>"><?= e($identityLabel) ?></span>
                        <?php endif; ?>
                        <?php if ($orgName !== ''): ?>
                            <span class="ent-org"><?= e($orgName) ?><?= $applicantRole !== '' ? ' · ' . e($applicantRole) : '' ?></span>
                        <?php endif; ?>
                        <?php if ($identityLabel === '' && $orgName === ''): ?>
                            <span class="ent-org">Legacy application</span>
                        <?php endif; ?>
                    </span>
                </span>
            </span>
        </td>
        <td>
            <span class="cell-name"><?= e((string) ($a['union_parishad'] ?? '') !== '' ? (string) $a['union_parishad'] : '—') ?></span>
            <span class="cell-sub"><?= e(trim((string) ($a['upazila'] ?? '') . ', ' . (string) ($a['district'] ?? ''), ', ')) ?></span>
            <?php if ($chairman !== ''): ?>
                <span class="cell-sub"><?= e($leaderLabel) ?>: <?= e($chairman) ?></span>
            <?php endif; ?>
        </td>
        <td>
            <?php if ($message !== ''): ?>
                <span class="ent-message" title="<?= e($message) ?>"><?= e($message) ?></span>
            <?php else: ?>
                <span class="cell-sub">No message</span>
            <?php endif; ?>
            <?php if ($docUrl !== ''): ?>
                <a class="ent-doc-link" href="<?= e($docUrl) ?>" target="_blank" rel="noopener">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-external"/></svg>
                    ID document
                </a>
            <?php endif; ?>
        </td>
        <td>
            <span class="pill pill-<?= e($appStatus) ?>"><?= e($statusLabel) ?></span>
            <span class="ent-badges">
                <span class="pill <?= $hasAccount ? 'pill-approved' : 'pill-user' ?>"><?= $hasAccount ? 'Login ready' : 'No login' ?></span>
                <?php if ($isApproved): ?>
                    <span class="pill <?= $archiveAccess ? 'pill-approved' : 'pill-user' ?>"><?= $archiveAccess ? 'Archive on' : 'Archive off' ?></span>
                    <span class="pill <?= $birthSearchAccess ? 'pill-approved' : 'pill-user' ?>"><?= $birthSearchAccess ? 'Birth search on' : 'Birth search off' ?></span>
                    <span class="pill pill-user">History <?= $historyLimit ?></span>
                <?php endif; ?>
            </span>
        </td>
        <td>
            <span class="ent-date"><?= e($createdDate) ?></span>
            <?php if ($createdTime !== ''): ?><span class="cell-sub"><?= e($createdTime) ?></span><?php endif; ?>
        </td>
        <td>
            <div class="row-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-action-menu
                        aria-expanded="false" aria-controls="<?= e($menuId) ?>"
                        aria-label="Actions for <?= e($name !== '' ? $name : ($email !== '' ? $email : 'application #' . $aid)) ?>">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-dots"/></svg>
                    <span>Actions</span>
                </button>
                <div class="action-menu" id="<?= e($menuId) ?>" hidden>
                    <p class="action-menu-head"><?= e($name !== '' ? $name : ($email !== '' ? $email : 'Application #' . $aid)) ?></p>
                    <p class="ent-menu-sub">#<?= $aid ?> · <?= e($statusLabel) ?><?= $hasAccount ? ' · login linked' : '' ?></p>

                    <div class="action-menu-group">
                        <p class="action-menu-label">Application details</p>
                        <dl class="ent-details">
                            <div><dt>Location</dt><dd><?= e($location !== '' ? $location : '—') ?></dd></div>
                            <?php if ($chairman !== ''): ?>
                                <div><dt><?= e($leaderLabel) ?></dt><dd><?= e($chairman) ?></dd></div>
                            <?php endif; ?>
                            <?php if ($identityLabel !== ''): ?>
                                <div><dt>Identity</dt><dd><?= e($identityLabel) ?><?= $orgName !== '' ? ' · ' . e($orgName) : '' ?><?= $applicantRole !== '' ? ' · ' . e($applicantRole) : '' ?></dd></div>
                            <?php endif; ?>
                            <?php if (!empty($a['id_address'])): ?>
                                <div><dt>Address</dt><dd><?= e((string) $a['id_address']) ?></dd></div>
                            <?php endif; ?>
                            <?php if ($docUrl !== ''): ?>
                                <div><dt>Document</dt><dd><a href="<?= e($docUrl) ?>" target="_blank" rel="noopener">Open ID document</a></dd></div>
                            <?php endif; ?>
                            <div><dt>Applied</dt><dd><?= e($createdDate) ?><?= $createdTime !== '' ? ' · ' . e($createdTime) : '' ?></dd></div>
                        </dl>
                    </div>

                    <button type="button" class="btn btn-secondary btn-sm" data-edit-app="<?= e(json_encode($editData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-layout"/></svg>
                        <span>Edit all info</span>
                    </button>

                    <?php if (!$isApproved): ?>
                        <form method="post" action="entrepreneur.php"<?= $liveAttr ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="app_id" value="<?= $aid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-check"/></svg>
                                <span>Approve application</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($appStatus !== 'rejected'): ?>
                        <form method="post" action="entrepreneur.php"<?= $liveAttr ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reject">
                            <input type="hidden" name="app_id" value="<?= $aid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                            <button type="submit" class="btn btn-secondary btn-sm">
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-x"/></svg>
                                <span>Reject application</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="action-menu-group">
                        <p class="action-menu-label">Login account</p>
                        <?php if ($hasAccount): ?>
                            <p class="ent-menu-note"><?= e($email) ?></p>
                            <form method="post" action="entrepreneur.php" class="action-menu-form"<?= $liveAttr ?>
                                  onsubmit="return confirm('Reset the login password for this applicant?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reset_pw">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                <input type="password" name="new_password" required minlength="6" placeholder="New password (min 6)" aria-label="New password for <?= e($email) ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">Reset password</button>
                            </form>
                        <?php else: ?>
                            <p class="ent-menu-note">No login account is linked to this application yet.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($isApproved): ?>
                        <div class="action-menu-group">
                            <p class="action-menu-label">Document archive</p>
                            <form method="post" action="entrepreneur.php"<?= $liveAttr ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_archive">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                <button type="submit" class="btn btn-secondary btn-sm"><?= $archiveAccess ? 'Revoke archive access' : 'Allow archive access' ?></button>
                            </form>
                            <form method="post" action="entrepreneur.php" class="action-menu-form"<?= $liveAttr ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="set_history_limit">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                <label class="ent-field-label" for="history-limit-<?= $aid ?>">History log limit</label>
                                <div class="ent-inline-form">
                                    <input id="history-limit-<?= $aid ?>" type="number" name="history_limit" min="1" max="500" value="<?= $historyLimit ?>" aria-label="History log limit">
                                    <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                                </div>
                            </form>
                        </div>
                        <div class="action-menu-group">
                            <p class="action-menu-label">Birth record search</p>
                            <form method="post" action="entrepreneur.php"<?= $liveAttr ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_birth_search">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                <button type="submit" class="btn btn-secondary btn-sm"><?= $birthSearchAccess ? 'Revoke birth search access' : 'Allow birth search access' ?></button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="entrepreneur.php"<?= $liveAttr ?>
                          onsubmit="return confirm('Delete this application permanently?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="app_id" value="<?= $aid ?>">
                        <input type="hidden" name="return_q" value="<?= e($q) ?>">
                        <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-trash"/></svg>
                            <span>Delete application</span>
                        </button>
                    </form>
                </div>
            </div>
        </td>
    </tr>
    <?php
    return (string) ob_get_clean();
}

/** Linked login accounts (id by email) for the rows on screen. */
function admin_app_accounts(?PDO $db, array $apps): array
{
    $out = [];
    if (!$db instanceof PDO || !$apps) return $out;
    try {
        $emails = array_values(array_unique(array_filter(array_map(static fn($a) => trim((string) ($a['email'] ?? '')), $apps))));
        if ($emails) {
            $st = $db->prepare('SELECT id, email FROM users WHERE email IN (' . implode(',', array_fill(0, count($emails), '?')) . ')');
            $st->execute($emails);
            foreach ($st->fetchAll() as $u) {
                $out[(string) $u['email']] = (int) $u['id'];
            }
        }
    } catch (Throwable $e) {}
    return $out;
}

/** Reply for a live action: message + what to redraw. */
function admin_apps_live_payload(?PDO $db, string $action, int $appId, int $newAppId, string $q, string $status): array
{
    $flash = flash_get();
    $ok = ($flash['type'] ?? 'ok') !== 'error';
    $payload = ['ok' => $ok, 'message' => (string) ($flash['message'] ?? ($ok ? 'Saved.' : 'That action could not be completed.'))];

    if ($ok && $action === 'create_udc' && $newAppId > 0) {
        $fresh = admin_app_find($db, $newAppId);
        if ($fresh) {
            $payload['prepend'] = [
                'selector' => '#app-rows',
                'html'    => admin_app_row($fresh, admin_app_accounts($db, [$fresh]), $q, $status),
            ];
        }
        $payload['reset'] = '#createUdcForm';
    } elseif ($ok && $appId > 0) {
        if ($action === 'delete') {
            $payload['remove'] = '#app-row-' . $appId;
        } else {
            $fresh = admin_app_find($db, $appId);
            if ($fresh) {
                $payload['replace'] = [
                    'selector' => '#app-row-' . $appId,
                    'html'     => admin_app_row($fresh, admin_app_accounts($db, [$fresh]), $q, $status),
                ];
            }
        }
    }

    return $payload + admin_live_counters($db);
}

$live = admin_live_counters($db);
$liveAttr = ($q === '' && $status === '') ? ' data-live' : '';

admin_page_start('Entrepreneur Applications', 'entrepreneur.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div class="ent-head-copy">
        <p class="kicker">Applications</p>
        <h1 class="admin-title">Entrepreneur Applications</h1>
        <p class="admin-sub">Review UDC claims, manage login access and grant Document Archive or Birth Search permissions. Actions apply instantly on the full list; filtered views refresh after a change.</p>
    </div>
    <div class="ent-head-actions">
        <?php if ($live['badges']['entrepreneur'] > 0): ?>
            <a class="btn btn-secondary btn-sm" href="entrepreneur.php?status=pending" data-live-pending-pill>
                Review pending <span class="ent-count-badge" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary btn-sm" data-open-dialog="createUdcDialog">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-users"/></svg>
            New UDC account
        </button>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">Could not connect to the database.</div>
<?php else: ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-id"/></svg></span>
        <span class="stat-text">
            <span class="k">Total applications</span>
            <span class="v" data-live-stat="apps"><?= $live['stats']['apps'] ?></span>
            <span class="s"><span data-live-stat="apps_approved"><?= $live['stats']['apps_approved'] ?></span> approved</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-lock"/></svg></span>
        <span class="stat-text">
            <span class="k">Pending review</span>
            <span class="v" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
            <span class="s">waiting for a decision</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text">
            <span class="k">Approved</span>
            <span class="v" data-live-stat="apps_approved"><?= $live['stats']['apps_approved'] ?></span>
            <span class="s">UDC operators</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-file"/></svg></span>
        <span class="stat-text">
            <span class="k">Archive access</span>
            <span class="v" data-live-stat="apps_archive"><?= $live['stats']['apps_archive'] ?></span>
            <span class="s">granted for the document archive</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-search"/></svg></span>
        <span class="stat-text">
            <span class="k">Birth search access</span>
            <span class="v" data-live-stat="apps_birth_search"><?= $live['stats']['apps_birth_search'] ?></span>
            <span class="s">granted for birth record search</span>
        </span>
    </div>
</div>

<div class="dash-grid ent-dash">
    <div class="dash-main">
        <div class="panel ent-panel">
            <div class="panel-head">
                Application list
                <span class="count"><span data-ent-shown><?= count($apps) ?></span> shown</span>
            </div>

            <div class="ent-toolbar">
                <nav class="ent-tabs" aria-label="Filter applications by status">
                    <?php foreach ([
                        ''         => ['label' => 'All',      'count' => 'all'],
                        'pending'  => ['label' => 'Pending',  'count' => 'pending'],
                        'approved' => ['label' => 'Approved', 'count' => 'approved'],
                        'rejected' => ['label' => 'Rejected', 'count' => 'rejected'],
                    ] as $tabValue => $tab): ?>
                        <a class="ent-tab<?= $status === $tabValue ? ' is-active' : '' ?>"
                           href="<?= e($tabUrl($tabValue)) ?>"<?= $status === $tabValue ? ' aria-current="page"' : '' ?>>
                            <?= e($tab['label']) ?>
                            <span class="ent-tab-n" data-ent-count="<?= e($tab['count']) ?>"><?= number_format($statusCounts[$tab['count']]) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form class="ent-search" method="get" action="entrepreneur.php" role="search">
                    <?php if ($status !== ''): ?>
                        <input type="hidden" name="status" value="<?= e($status) ?>">
                    <?php endif; ?>
                    <label class="ent-search-box" for="q">
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-search"/></svg>
                        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Search name, mobile, union…" aria-label="Search applications">
                    </label>
                    <button type="submit" class="btn btn-secondary btn-sm">Search</button>
                    <?php if ($q !== ''): ?>
                        <a class="btn btn-secondary btn-sm" href="<?= e($tabUrl($status)) ?>">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (!$apps): ?>
                <div class="ent-empty">
                    <span class="ent-empty-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-id"/></svg></span>
                    <p class="ent-empty-title"><?= ($q !== '' || $status !== '') ? 'No applications match this view' : 'No applications yet' ?></p>
                    <p class="ent-empty-sub">
                        <?= ($q !== '' || $status !== '')
                            ? 'Try a different search term or switch back to all applications.'
                            : 'New UDC claims submitted from the application form will appear here for review.' ?>
                    </p>
                    <?php if ($q !== '' || $status !== ''): ?>
                        <a class="btn btn-secondary btn-sm" href="entrepreneur.php">Clear filters</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary btn-sm" data-open-dialog="createUdcDialog">Create the first UDC account</button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data ent-table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Location</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Applied</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="app-rows">
                        <?php foreach ($apps as $a) echo admin_app_row($a, $accountByEmail, $q, $status); ?>
                        </tbody>
                    </table>
                </div>
                <div class="ent-table-foot">
                    Showing <span data-ent-shown><?= count($apps) ?></span> of <span data-ent-total><?= number_format($statusCounts['all']) ?></span> applications<?= $q !== '' ? ' matching “' . e($q) . '”' : '' ?>. Actions apply instantly.
                </div>
            <?php endif; ?>
        </div>
    </div><!-- /dash-main -->

    <div class="dash-side">
        <div class="panel">
            <div class="panel-head">Needs attention</div>
            <div class="panel-body attention-list">
                <?php if ($live['badges']['entrepreneur'] > 0): ?>
                    <a class="attention-row" href="entrepreneur.php?status=pending">
                        <span class="attention-n" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
                        <span class="attention-t">applications awaiting review</span>
                        <span class="attention-go" aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>
                <?php if ($live['badges']['users'] > 0): ?>
                    <a class="attention-row" href="users.php?status=pending">
                        <span class="attention-n" data-live-stat="users_pending"><?= $live['stats']['users_pending'] ?></span>
                        <span class="attention-t">user accounts awaiting approval</span>
                        <span class="attention-go" aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>
                <?php if ($live['pending'] === 0): ?>
                    <p class="empty-state-sm" style="padding:8px 0">All clear — nothing needs review.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">Add an operator</div>
            <div class="panel-body">
                <p class="admin-sub" style="margin:0 0 14px">Create a UDC login with its office profile in one step. The account is approved instantly.</p>
                <button type="button" class="btn btn-primary btn-sm" data-open-dialog="createUdcDialog">Create UDC account</button>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">Quick links</div>
            <div class="panel-body quick-grid">
                <a class="quick-link" href="users.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-users"/></svg>Users &amp; Balance</a>
                <a class="quick-link" href="document-archive.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>Document Archive</a>
                <a class="quick-link" href="transactions.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-wallet"/></svg>Transactions</a>
                <a class="quick-link" href="pricing.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-tag"/></svg>Tool prices</a>
            </div>
        </div>
    </div><!-- /dash-side -->
</div><!-- /dash-grid -->

<dialog class="ent-dialog" id="editAppDialog" aria-labelledby="editAppTitle">
    <form method="post" action="entrepreneur.php" id="editAppForm" enctype="multipart/form-data"<?= $liveAttr ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit_app">
        <input type="hidden" name="app_id" value="0">
        <input type="hidden" name="return_q" value="<?= e($q) ?>">
        <input type="hidden" name="return_status" value="<?= e($status) ?>">
        <div class="ent-dialog-head">
            <div>
                <p class="kicker">Edit application</p>
                <h2 class="ent-dialog-title" id="editAppTitle">Application</h2>
                <p class="ent-dialog-meta" id="editAppMeta"></p>
            </div>
            <button type="button" class="icon-btn" data-close-dialog aria-label="Close editor">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-x"/></svg>
            </button>
        </div>
        <div class="ent-dialog-body">
            <section class="ent-form-section">
                <h3>Applicant</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="ea_fullname">Full name *</label><input id="ea_fullname" name="fullname" required maxlength="100"></div>
                    <div class="field"><label for="ea_mobile">Mobile *</label><input id="ea_mobile" name="mobile" required maxlength="20"></div>
                    <div class="field"><label for="ea_email">Email (login)</label><input id="ea_email" type="email" name="email" maxlength="100"></div>
                    <div class="field"><label for="ea_message">Message</label><input id="ea_message" name="message" maxlength="255"></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>Identity document</h3>
                <div class="ent-form-grid">
                    <div class="field">
                        <label for="ea_identity">Identity type</label>
                        <select id="ea_identity" name="identity_type">
                            <option value="">Legacy / not set</option>
                            <?php foreach (entrepreneur_identity_types() as $v => $l): ?>
                                <option value="<?= e($v) ?>"><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label for="ea_org">Office / shop name</label><input id="ea_org" name="org_name" maxlength="190"></div>
                    <div class="field" id="eaRoleWrap"><label for="ea_role">Designation (office staff)</label><input id="ea_role" name="applicant_role" maxlength="100"></div>
                    <div class="field"><label for="ea_address">Address</label><input id="ea_address" name="id_address" maxlength="255"></div>
                    <div class="field full">
                        <label for="ea_doc">Replace document</label>
                        <input id="ea_doc" type="file" name="id_doc" accept="image/jpeg,image/png">
                        <span class="cell-sub">JPG or PNG, max 2 MB. Leave empty to keep the current file.</span>
                    </div>
                </div>
                <a id="editDocLink" class="ent-doc-link" href="#" target="_blank" rel="noopener" hidden>Open current document</a>
            </section>

            <section class="ent-form-section">
                <h3>Location</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="ea_union">Union / area *</label><input id="ea_union" name="union_parishad" required maxlength="100"></div>
                    <div class="field"><label for="ea_upazila">Upazila *</label><input id="ea_upazila" name="upazila" required maxlength="100"></div>
                    <div class="field"><label for="ea_district">District *</label><input id="ea_district" name="district" required maxlength="100"></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>Leadership</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="ea_chairbn">Chairman name (Bangla)</label><input id="ea_chairbn" name="chairman_name_bn" maxlength="100"></div>
                    <div class="field"><label for="ea_chairen">Chairman name (English)</label><input id="ea_chairen" name="chairman_name_en" maxlength="100"></div>
                    <div class="field">
                        <label for="ea_leader">Post</label>
                        <select id="ea_leader" name="leader_title">
                            <?php foreach (['chairman' => 'Chairman', 'panel' => 'Panel Chairman', 'mayor' => 'Mayor', 'admin' => 'Administrator'] as $v => $l): ?>
                                <option value="<?= e($v) ?>"><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>
        </div>
        <div class="ent-dialog-foot">
            <span class="ent-dialog-hint">Changes are saved to the application and its linked login account.</span>
            <button type="button" class="btn btn-secondary btn-sm" data-close-dialog>Cancel</button>
            <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
        </div>
    </form>
</dialog>

<dialog class="ent-dialog ent-dialog-wide" id="createUdcDialog" aria-labelledby="createUdcTitle">
    <form method="post" action="entrepreneur.php" id="createUdcForm" enctype="multipart/form-data"<?= $liveAttr ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_udc">
        <div class="ent-dialog-head">
            <div>
                <p class="kicker">Admin</p>
                <h2 class="ent-dialog-title" id="createUdcTitle">Create UDC account</h2>
                <p class="ent-dialog-meta">The login account and office profile are created together, approved instantly.</p>
            </div>
            <button type="button" class="icon-btn" data-close-dialog aria-label="Close form">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-x"/></svg>
            </button>
        </div>
        <div class="ent-dialog-body">
            <section class="ent-form-section">
                <h3>Identity &amp; document</h3>
                <div class="ent-form-grid">
                    <div class="field">
                        <label for="nu_identity">Identity type *</label>
                        <select id="nu_identity" name="identity_type" required>
                            <option value="">Select type</option>
                            <?php foreach (entrepreneur_identity_types() as $v => $l): ?>
                                <option value="<?= e($v) ?>"><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label for="nu_org" id="nu_orgLabel">Office / shop name *</label><input id="nu_org" name="org_name" maxlength="190" required></div>
                    <div class="field" id="nu_roleWrap"><label for="nu_role">Designation *</label><input id="nu_role" name="applicant_role" maxlength="100"></div>
                    <div class="field"><label for="nu_address">Address *</label><input id="nu_address" name="id_address" maxlength="255" required></div>
                    <div class="field full">
                        <label for="nu_doc" id="nu_docLabel">Identity document *</label>
                        <input id="nu_doc" type="file" name="id_doc" accept="image/jpeg,image/png" required>
                        <span class="cell-sub">JPG or PNG, max 2 MB.</span>
                    </div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>Login account</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="nu_fullname" id="nu_nameLabel">Full name *</label><input id="nu_fullname" name="fullname" required maxlength="100"></div>
                    <div class="field"><label for="nu_mobile">Mobile *</label><input id="nu_mobile" name="mobile" required maxlength="20"></div>
                    <div class="field"><label for="nu_email">Email (login) *</label><input id="nu_email" type="email" name="email" required maxlength="100"></div>
                    <div class="field"><label for="nu_password">Password (min 6) *</label><input id="nu_password" type="password" name="password" required minlength="6"></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>Location</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="nu_division">Division *</label><select id="nu_division" required><option value="">Select division</option></select></div>
                    <div class="field"><label for="nu_district">District *</label><select id="nu_district" name="district" required><option value="">Select division first</option></select></div>
                    <div class="field"><label for="nu_upazila">Upazila *</label><select id="nu_upazila" name="upazila" required><option value="">Select district first</option></select></div>
                    <div class="field"><label for="area_type">Area type *</label><select id="area_type" required><option value="union">Union</option><option value="municipality">Pouroshava</option><option value="city">City Corporation</option></select></div>
                    <div class="field" id="nuUnionWrap"><label for="nu_union">Union Parishad *</label><select id="nu_union" name="union_parishad" required><option value="">Select upazila first</option></select></div>
                    <div class="field" id="nuPouroWrap" hidden><label for="nu_pouro">Pouroshava *</label><select id="nu_pouro" name="union_parishad" disabled><option value="">Select district first</option></select></div>
                    <div class="field" id="nuCityWrap" hidden><label for="nu_city">City Corporation *</label><select id="nu_city" name="union_parishad" disabled><option value="">Select district first</option></select></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>Office profile</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="nu_office">Office name</label><input id="nu_office" name="office_name" maxlength="150" placeholder="Default: union name"></div>
                    <div class="field"><label for="nu_chairbn">Chairman name (Bangla) *</label><input id="nu_chairbn" name="chairman_name_bn" maxlength="100" required></div>
                    <div class="field"><label for="nu_chairen">Chairman name (English)</label><input id="nu_chairen" name="chairman_name_en" maxlength="100"></div>
                    <div class="field">
                        <label for="nu_leader">Post</label>
                        <select id="nu_leader" name="leader_title">
                            <option value="chairman">Chairman</option>
                            <option value="panel">Panel Chairman</option>
                            <option value="mayor">Mayor</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>
            </section>
        </div>
        <div class="ent-dialog-foot">
            <span class="ent-dialog-hint">All fields marked * are required. The account is approved instantly.</span>
            <button type="button" class="btn btn-secondary btn-sm" data-close-dialog>Cancel</button>
            <button type="submit" class="btn btn-primary btn-sm">Create UDC account</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    var createDialog = document.getElementById('createUdcDialog');
    var editDialog = document.getElementById('editAppDialog');
    var editForm = document.getElementById('editAppForm');
    var ENT_FILTERED = <?= $q !== '' ? 'true' : 'false' ?>;
    var pendingDialogForm = null;

    function openDialog(dialog) {
        if (!dialog) return;
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                try { dialog.showModal(); } catch (err) { dialog.setAttribute('open', ''); }
            }
        } else {
            dialog.setAttribute('open', '');
        }
    }

    function closeDialog(dialog) {
        if (!dialog) return;
        if (typeof dialog.close === 'function' && dialog.open) {
            try { dialog.close(); } catch (err) { dialog.removeAttribute('open'); }
        } else {
            dialog.removeAttribute('open');
        }
    }

    function syncEditRole() {
        var type = document.getElementById('ea_identity');
        var wrap = document.getElementById('eaRoleWrap');
        var role = document.getElementById('ea_role');
        if (!type) return;
        var office = type.value === 'office_staff';
        if (wrap) wrap.hidden = !office;
        if (role) role.required = office;
    }

    function fillEditForm(data) {
        if (!editForm) return;
        editForm.reset();
        var fields = ['fullname', 'mobile', 'email', 'union_parishad', 'upazila', 'district', 'message',
            'chairman_name_bn', 'chairman_name_en', 'leader_title', 'identity_type', 'org_name',
            'applicant_role', 'id_address'];
        fields.forEach(function (name) {
            var el = editForm.elements.namedItem(name);
            if (el) el.value = (data[name] === undefined || data[name] === null) ? '' : data[name];
        });
        var idField = editForm.elements.namedItem('app_id');
        if (idField) idField.value = data.id || '';
        var title = document.getElementById('editAppTitle');
        var meta = document.getElementById('editAppMeta');
        if (title) title.textContent = data.fullname || 'Application';
        if (meta) meta.textContent = '#' + (data.id || '') + (data.email ? ' · ' + data.email : '');
        var doc = document.getElementById('editDocLink');
        if (doc) {
            if (data.doc_url) {
                doc.href = data.doc_url;
                doc.hidden = false;
            } else {
                doc.hidden = true;
                doc.removeAttribute('href');
            }
        }
        syncEditRole();
    }

    document.addEventListener('click', function (ev) {
        var opener = ev.target.closest ? ev.target.closest('[data-open-dialog]') : null;
        if (opener) {
            ev.preventDefault();
            openDialog(document.getElementById(opener.getAttribute('data-open-dialog')));
            return;
        }
        var closer = ev.target.closest ? ev.target.closest('[data-close-dialog]') : null;
        if (closer) {
            ev.preventDefault();
            closeDialog(closer.closest('dialog'));
            return;
        }
        var editBtn = ev.target.closest ? ev.target.closest('[data-edit-app]') : null;
        if (editBtn) {
            ev.preventDefault();
            var data = null;
            try { data = JSON.parse(editBtn.getAttribute('data-edit-app') || '{}'); } catch (err) { data = null; }
            if (!data) return;
            fillEditForm(data);
            document.querySelectorAll('.action-menu:not([hidden])').forEach(function (menu) { menu.hidden = true; });
            openDialog(editDialog);
        }
    });

    document.querySelectorAll('dialog.ent-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (ev) {
            if (ev.target === dialog) closeDialog(dialog);
        });
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') return;
        document.querySelectorAll('dialog.ent-dialog[open]').forEach(closeDialog);
    });

    var editIdentity = document.getElementById('ea_identity');
    if (editIdentity) editIdentity.addEventListener('change', syncEditRole);

    ['createUdcForm', 'editAppForm'].forEach(function (id) {
        var form = document.getElementById(id);
        if (!form) return;
        form.addEventListener('submit', function () { pendingDialogForm = form; });
    });

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (pendingDialogForm) {
            if (res.ok) closeDialog(pendingDialogForm.closest('dialog'));
            pendingDialogForm = null;
        }
        var shown = document.querySelectorAll('#app-rows tr.ent-row').length;
        document.querySelectorAll('[data-ent-shown]').forEach(function (node) { node.textContent = shown; });
        if (ENT_FILTERED || !res.stats) return;
        if (res.stats.apps !== undefined) {
            document.querySelectorAll('[data-ent-total]').forEach(function (node) { node.textContent = res.stats.apps; });
        }
        var map = { all: 'apps', pending: 'apps_pending', approved: 'apps_approved', rejected: 'apps_rejected' };
        Object.keys(map).forEach(function (key) {
            var value = res.stats[map[key]];
            if (value === undefined) return;
            document.querySelectorAll('[data-ent-count="' + key + '"]').forEach(function (node) {
                node.textContent = value;
            });
        });
    });
})();
</script>

<script>
(function () {
    var type = document.getElementById('nu_identity');
    if (!type) return;
    var orgLabel = document.getElementById('nu_orgLabel');
    var roleWrap = document.getElementById('nu_roleWrap');
    var roleInput = document.getElementById('nu_role');
    var docLabel = document.getElementById('nu_docLabel');
    var nameLabel = document.getElementById('nu_nameLabel');
    function update() {
        var office = type.value === 'office_staff';
        var shop = type.value === 'shop_owner';
        if (orgLabel) orgLabel.textContent = shop ? 'Shop name *' : 'Office / shop name *';
        if (docLabel) docLabel.textContent = shop ? 'Trade licence *' : 'Office ID card *';
        if (nameLabel) nameLabel.textContent = shop ? 'Owner name *' : (office ? 'User name *' : 'Full name *');
        if (roleWrap) roleWrap.hidden = !office;
        if (roleInput) roleInput.required = office;
    }
    type.addEventListener('change', update);
    update();
})();
</script>

<script>
(function () {
    var GEO = <?= json_encode(repdoc_url('genaretor/prottoyon/api/geo.php')) ?>;
    var divSel = document.getElementById('nu_division');
    var disSel = document.getElementById('nu_district');
    var upaSel = document.getElementById('nu_upazila');
    var uniSel = document.getElementById('nu_union');
    if (!divSel || !disSel || !upaSel || !uniSel) return;
    function fill(sel, rows, placeholder) {
        sel.innerHTML = '';
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = placeholder;
        sel.appendChild(opt);
        rows.forEach(function (r) {
            var o = document.createElement('option');
            o.value = r.name_bn;
            o.textContent = r.name_bn + ' (' + r.name_en + ')';
            o.setAttribute('data-id', r.id);
            sel.appendChild(o);
        });
    }
    function selId(sel) {
        var o = sel.options[sel.selectedIndex];
        return o ? parseInt(o.getAttribute('data-id') || '0', 10) : 0;
    }
    function get(action, params) {
        var q = 'action=' + encodeURIComponent(action);
        Object.keys(params).forEach(function (k) { q += '&' + k + '=' + encodeURIComponent(params[k]); });
        return fetch(GEO + '?' + q, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).catch(function () { return []; });
    }
    divSel.addEventListener('change', function () {
        var id = selId(divSel);
        fill(disSel, [], 'Loading…');
        fill(upaSel, [], 'Select district first');
        fill(uniSel, [], 'Select upazila first');
        if (!id) { fill(disSel, [], 'Select division first'); return; }
        get('districts', { division_id: id }).then(function (rows) { fill(disSel, rows, 'Select district'); });
    });
    disSel.addEventListener('change', function () {
        var id = selId(disSel);
        fill(upaSel, [], 'Loading…');
        fill(uniSel, [], 'Select upazila first');
        var p = document.getElementById('nu_pouro');
        if (p) fill(p, [], 'Loading…');
        if (!id) { fill(upaSel, [], 'Select district first'); if (p) fill(p, [], 'Select district first'); var c0 = document.getElementById('nu_city'); if (c0) fill(c0, [], 'Select district first'); return; }
        get('upazilas', { district_id: id }).then(function (rows) { fill(upaSel, rows, 'Select upazila'); });
        if (p) get('municipalities', { district_id: id }).then(function (rows) { fill(p, rows, 'Select pouroshava'); });
        var c1 = document.getElementById('nu_city');
        if (c1) { fill(c1, [], 'Loading…'); get('city-corporations', { district_id: id }).then(function (rows) { fill(c1, rows.length ? rows : [], rows.length ? 'Select city corporation' : 'No city corporation here'); }); }
    });
    upaSel.addEventListener('change', function () {
        var id = selId(upaSel);
        fill(uniSel, [], 'Loading…');
        if (!id) { fill(uniSel, [], 'Select upazila first'); return; }
        get('unions', { upazila_id: id }).then(function (rows) { fill(uniSel, rows, 'Select union'); });
    });
    get('divisions', {}).then(function (rows) { fill(divSel, rows, 'Select division'); });
    /* Union / Pouroshava / City toggle */
    var unionWrap = document.getElementById('nuUnionWrap');
    var pouroWrap = document.getElementById('nuPouroWrap');
    var cityWrap = document.getElementById('nuCityWrap');
    var pouroInput = document.getElementById('nu_pouro');
    var cityInput = document.getElementById('nu_city');
    function areaMode() {
        var s = document.getElementById('area_type');
        return s ? s.value : 'union';
    }
    function applyAreaMode() {
        var m = areaMode();
        if (unionWrap) unionWrap.hidden = (m !== 'union');
        if (pouroWrap) pouroWrap.hidden = (m !== 'municipality');
        if (cityWrap) cityWrap.hidden = (m !== 'city');
        if (uniSel) { uniSel.disabled = (m !== 'union'); uniSel.required = (m === 'union'); }
        if (pouroInput) { pouroInput.disabled = (m !== 'municipality'); pouroInput.required = (m === 'municipality'); }
        if (cityInput) { cityInput.disabled = (m !== 'city'); cityInput.required = (m === 'city'); }
    }
    var areaTypeSel = document.getElementById('area_type');
    if (areaTypeSel) areaTypeSel.addEventListener('change', applyAreaMode);
    applyAreaMode();
})();
</script>

<?php endif; ?>
<?php admin_page_end(); ?>
