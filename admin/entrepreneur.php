<?php
declare(strict_types=1);

/**
 * Repdoc — admin: entrepreneur applications.
 *
 * Review UDC entrepreneur account claims submitted via
 * Entrepreneur/apply/. Approve / reject / delete (POST → flash → redirect,
 * same pattern as users.php).
 *
 * Group 13 fresh redo, 2026-12-11: markup rebuilt on the shared
 * components (admin-table + card-rows, admin-filterbar, admin-empty);
 * all inline styles removed. Approved layout/behaviour kept: stat
 * grid, status segments, 6-column table, row action menu (.action-menu
 * positioned by the shell), native <dialog> editors, data-live Ajax
 * on the unfiltered view (the $liveAttr rule is untouched).
 * Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/user-admin.php';
require_once dirname(__DIR__) . '/src/entrepreneur_account.php';

$db = repdoc_db();

// ── Handle actions (POST → flash → redirect, so a refresh never re-posts) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মেলেনি — আবার চেষ্টা করুন।');
        redirect('entrepreneur.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $appId  = (int) ($_POST['app_id'] ?? 0);
    $returnQ      = (string) ($_POST['return_q'] ?? '');
    $returnStatus = (string) ($_POST['return_status'] ?? '');
    $returnPage   = (int) ($_POST['return_page'] ?? 0);
    $back   = 'entrepreneur.php?' . http_build_query(array_filter([
        'q'      => $returnQ,
        'status' => $returnStatus,
        'page'   => $returnPage > 1 ? $returnPage : '',
    ], static fn($v) => $v !== ''));

    if ($appId <= 0 && $action !== 'create_udc') {
        flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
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
                if (strlen($password) < 8) {
                    flash_set('error', 'পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।');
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
                       ->execute([$fullname, $mobile, $email, $union, $upazila, $district, 'অ্যাডমিনের তৈরি',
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
                    flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
                    break;
                }
                $appEmail = trim((string) ($app['email'] ?? ''));
                if ($appEmail !== '' && empty($app['email_verified_at'])) {
                    $verifyToken = repdoc_ent_issue_token($appId, 'verify', 172800);
                    $verifySent = $verifyToken !== '' && repdoc_ent_send_verification($app, $verifyToken);
                    flash_set($verifySent ? 'ok' : 'error', $verifySent
                        ? 'যাচাইকরণ ইমেইল পাঠানো হয়েছে। আবেদনকারী ইমেইল যাচাই করার পর আবার অনুমোদন করুন।'
                        : 'আবেদনকারী এখনো ইমেইল ঠিকানা যাচাই করেননি।');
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
                flash_set('ok', 'আবেদন অনুমোদিত হয়েছে।' . ($appEmail === '' ? '' : ($setupSent ? ' সেটআপ ইমেইল পাঠানো হয়েছে।' : ' সেটআপ ইমেইল পাঠানো যায়নি।')));
                break;

            case 'toggle_archive':
                $st = $db->prepare('SELECT archive_access FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $current = $st->fetchColumn();
                if ($current === false) {
                    flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
                    break;
                }
                $grant = ((int) $current === 1) ? 0 : 1;
                $db->prepare('UPDATE entrepreneur_apps SET archive_access = ? WHERE id = ?')->execute([$grant, $appId]);
                flash_set('ok', $grant === 1 ? 'ডকুমেন্ট আর্কাইভ অ্যাক্সেস দেওয়া হয়েছে।' : 'ডকুমেন্ট আর্কাইভ অ্যাক্সেস তুলে নেওয়া হয়েছে।');
                break;

            case 'toggle_birth_search':
                $st = $db->prepare('SELECT birth_search_access FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $current = $st->fetchColumn();
                if ($current === false) {
                    flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
                    break;
                }
                $grant = ((int) $current === 1) ? 0 : 1;
                $db->prepare('UPDATE entrepreneur_apps SET birth_search_access = ? WHERE id = ?')->execute([$grant, $appId]);
                flash_set('ok', $grant === 1 ? 'জন্ম সার্চ অ্যাক্সেস দেওয়া হয়েছে।' : 'জন্ম সার্চ অ্যাক্সেস তুলে নেওয়া হয়েছে।');
                break;

            case 'set_history_limit':
                $historyLimit = (int) ($_POST['history_limit'] ?? 0);
                if ($historyLimit < 1 || $historyLimit > 500) {
                    flash_set('error', 'হিস্ট্রি লিমিট ১ থেকে ৫০০-এর মধ্যে হতে হবে।');
                    break;
                }
                $st = $db->prepare('SELECT id FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                if ($st->fetchColumn() === false) {
                    flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
                    break;
                }
                $db->prepare('UPDATE entrepreneur_apps SET history_limit = ? WHERE id = ?')->execute([$historyLimit, $appId]);
                flash_set('ok', 'হিস্ট্রি লগ লিমিট ' . ua_bn_num($historyLimit) . ' করা হয়েছে।');
                break;

            case 'reject':
                $db->prepare("UPDATE entrepreneur_apps SET status = 'rejected' WHERE id = ?")->execute([$appId]);
                flash_set('ok', 'আবেদন বাতিল করা হয়েছে।');
                break;

            case 'delete':
                $db->prepare('DELETE FROM entrepreneur_apps WHERE id = ?')->execute([$appId]);
                flash_set('ok', 'আবেদন মুছে ফেলা হয়েছে।');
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
                    flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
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
                if (strlen($newPw) < 8) {
                    flash_set('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।');
                    break;
                }
                $st = $db->prepare('SELECT * FROM entrepreneur_apps WHERE id = ?');
                $st->execute([$appId]);
                $app = $st->fetch() ?: null;
                if (!$app || empty($app['email'])) {
                    flash_set('error', 'আবেদনটি পাওয়া যায়নি।');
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
                flash_set('error', 'অজানা অ্যাকশন।');
        }
    } catch (Throwable $e) {
        flash_set('error', 'কাজটি সম্পন্ন হয়নি — আবার চেষ্টা করুন।');
    }

    if (admin_live_request()) {
        admin_live_json(admin_apps_live_payload($db, $action, $appId, $newAppId ?? 0, $returnQ, $returnStatus));
    }

    redirect($back);
}

// ── Filters ──────────────────────────────────────────────────────
$q      = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 50;
$totalApps = 0;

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

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    try {
        $st = $db->prepare('SELECT COUNT(*) FROM entrepreneur_apps' . $whereSql);
        $st->execute($params);
        $totalApps = (int) $st->fetchColumn();
        $totalPages = max(1, (int) ceil($totalApps / $perPage));
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $perPage;
        $st = $db->prepare('SELECT * FROM entrepreneur_apps' . $whereSql
            . " ORDER BY (status = 'pending') DESC, id DESC LIMIT $perPage OFFSET $offset");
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
    $statusLabels = ['pending' => 'পেন্ডিং', 'approved' => 'অনুমোদিত', 'rejected' => 'বাতিল'];
    $statusLabel = $statusLabels[$appStatus] ?? $appStatus;
    $statusChip = ['pending' => 'adm-chip-amber', 'approved' => 'adm-chip-ok', 'rejected' => 'adm-chip-bad'][$appStatus] ?? 'adm-chip-sub-off';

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
    $leaderLabels = ['chairman' => 'চেয়ারম্যান', 'panel' => 'প্যানেল চেয়ারম্যান', 'mayor' => 'মেয়র', 'admin' => 'প্রশাসক'];
    $leaderLabel = $leaderTitle !== '' ? ($leaderLabels[$leaderTitle] ?? $leaderTitle) : 'চেয়ারম্যান';
    $createdRaw = (string) ($a['created_at'] ?? '');
    $createdTs = $createdRaw !== '' ? strtotime($createdRaw) : false;
    $createdDate = $createdTs ? ua_bn_date($createdRaw) : '—';
    $createdTime = $createdTs ? ua_bn_num(date('g:i', $createdTs)) . ' ' . ((int) date('H', $createdTs) < 12 ? 'পূর্বাহ্ণ' : 'অপরাহ্ণ') : '';
    $docUrl = !empty($a['id_doc_path']) ? 'entrepreneur-doc.php?id=' . $aid : '';
    $docLabel = $identityType === 'shop_owner' ? 'ট্রেড লাইসেন্স' : ($identityType === 'office_staff' ? 'অফিস আইডি কার্ড' : 'আইডি ডকুমেন্ট');
    $menuId = 'app-menu-' . $aid;
    $liveAttr = ($q === '' && $status === '' && (int) ($GLOBALS['page'] ?? 1) === 1) ? ' data-live' : '';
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
        <td class="admin-cell-title wrap">
            <span class="user-cell">
                <span class="admin-avatar" aria-hidden="true"><?= e($initial) ?></span>
                <span class="user-cell-text">
                    <span class="cell-name"><?= e($name !== '' ? $name : '—') ?></span>
                    <span class="cell-sub">#<?= ua_bn_num($aid) ?><?= !empty($a['mobile']) ? ' · ' . e((string) $a['mobile']) : '' ?></span>
                    <?php if ($email !== ''): ?><span class="cell-sub"><?= e($email) ?></span><?php endif; ?>
                    <span class="ent-tag-row">
                        <?php if ($identityLabel !== ''): ?>
                            <span class="adm-chip <?= $identityType === 'office_staff' ? 'adm-chip-info' : 'adm-chip-amber' ?>"><?= e($identityLabel) ?></span>
                        <?php endif; ?>
                        <?php if ($orgName !== ''): ?>
                            <span class="ent-org"><?= e($orgName) ?><?= $applicantRole !== '' ? ' · ' . e($applicantRole) : '' ?></span>
                        <?php endif; ?>
                        <?php if ($identityLabel === '' && $orgName === ''): ?>
                            <span class="ent-org">পুরনো আবেদন</span>
                        <?php endif; ?>
                    </span>
                </span>
            </span>
        </td>
        <td class="wrap" data-label="অবস্থান">
            <span class="cell-name"><?= e((string) ($a['union_parishad'] ?? '') !== '' ? (string) $a['union_parishad'] : '—') ?></span>
            <span class="cell-sub"><?= e(trim((string) ($a['upazila'] ?? '') . ', ' . (string) ($a['district'] ?? ''), ', ')) ?></span>
            <?php if ($chairman !== ''): ?>
                <span class="cell-sub"><?= e($leaderLabel) ?>: <?= e($chairman) ?></span>
            <?php endif; ?>
            <?php if (!empty($a['id_address'])): ?>
                <span class="cell-sub">ঠিকানা: <?= e((string) $a['id_address']) ?></span>
            <?php endif; ?>
        </td>
        <td class="wrap" data-label="বার্তা ও ডকুমেন্ট">
            <?php if ($message !== ''): ?>
                <span class="ent-message" title="<?= e($message) ?>"><?= e($message) ?></span>
            <?php else: ?>
                <span class="cell-sub">কোনো বার্তা নেই</span>
            <?php endif; ?>
            <?php if ($docUrl !== ''): ?>
                <a class="ent-doc-link" href="<?= e($docUrl) ?>" target="_blank" rel="noopener">
                    <span class="material-icons" aria-hidden="true">open_in_new</span>
                    <?= e($docLabel) ?>
                </a>
            <?php endif; ?>
        </td>
        <td data-label="অবস্থা">
            <span class="adm-chip <?= e($statusChip) ?>"><?= e($statusLabel) ?></span>
            <span class="ent-badges">
                <span class="adm-chip <?= $hasAccount ? 'adm-chip-info' : 'adm-chip-sub-off' ?>"><?= $hasAccount ? 'লগইন আছে' : 'লগইন নেই' ?></span>
                <?php if ($isApproved): ?>
                    <span class="adm-chip <?= $archiveAccess ? 'adm-chip-sub-on' : 'adm-chip-sub-off' ?>">আর্কাইভ: <?= $archiveAccess ? 'চালু' : 'বন্ধ' ?></span>
                    <span class="adm-chip <?= $birthSearchAccess ? 'adm-chip-sub-on' : 'adm-chip-sub-off' ?>">জন্ম সার্চ: <?= $birthSearchAccess ? 'চালু' : 'বন্ধ' ?></span>
                    <span class="adm-chip adm-chip-sub-off">হিস্ট্রি <?= ua_bn_num($historyLimit) ?></span>
                <?php endif; ?>
            </span>
        </td>
        <td data-label="আবেদনের তারিখ">
            <span class="ent-date"><?= e($createdDate) ?></span>
            <?php if ($createdTime !== ''): ?><span class="cell-sub"><?= e($createdTime) ?></span><?php endif; ?>
        </td>
        <td class="admin-actions">
            <div class="ub-row-actions">
                <?php if ($appStatus === 'pending'): ?>
                    <form method="post" action="entrepreneur.php" class="ent-inline-act"<?= $liveAttr ?> data-confirm="“<?= e($name !== '' ? $name : $email) ?>”-এর উদ্যোক্তা আবেদন অনুমোদন করবেন?" data-confirm-ok="হ্যাঁ, অনুমোদন করুন">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="app_id" value="<?= $aid ?>">
                        <input type="hidden" name="return_q" value="<?= e($q) ?>">
                        <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                        <button type="submit" class="btn btn-primary btn-sm" aria-label="<?= e($name !== '' ? $name : ($email !== '' ? $email : 'আবেদন #' . $aid)) ?> — অনুমোদন">
                            <span class="material-icons" aria-hidden="true">check_circle</span> অনুমোদন
                        </button>
                    </form>
                <?php endif; ?>
                <button type="button" class="ub-icon-btn" data-edit-app="<?= e(json_encode($editData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>" title="সম্পাদনা" aria-label="<?= e($name !== '' ? $name : ($email !== '' ? $email : 'আবেদন #' . $aid)) ?> — সম্পাদনা">
                    <span class="material-icons" aria-hidden="true">edit</span>
                </button>
                <span class="ub-menu-wrap">
                    <button type="button" class="ub-icon-btn" data-action-menu
                            aria-expanded="false" aria-haspopup="true" aria-controls="<?= e($menuId) ?>"
                            aria-label="<?= e($name !== '' ? $name : ($email !== '' ? $email : 'আবেদন #' . $aid)) ?> — অ্যাকশন">
                        <span class="material-icons" aria-hidden="true">more_vert</span>
                    </button>
                    <div class="action-menu ent-menu" id="<?= e($menuId) ?>" hidden>
                        <p class="action-menu-head"><?= e($name !== '' ? $name : ($email !== '' ? $email : 'আবেদন #' . $aid)) ?></p>
                        <p class="ent-menu-sub">#<?= ua_bn_num($aid) ?> · <?= e($statusLabel) ?><?= $hasAccount ? ' · লগইন সংযুক্ত' : '' ?></p>

                        <button type="button" class="ub-menu-item" data-edit-app="<?= e(json_encode($editData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                            <span class="material-icons" aria-hidden="true">edit</span>
                            <span>সম্পাদনা</span>
                        </button>

                        <?php if (!$isApproved): ?>
                            <form method="post" action="entrepreneur.php"<?= $liveAttr ?> data-confirm="“<?= e($name !== '' ? $name : $email) ?>”-এর উদ্যোক্তা আবেদন অনুমোদন করবেন?" data-confirm-ok="হ্যাঁ, অনুমোদন করুন">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                                <button type="submit" class="ub-menu-item">
                                    <span class="material-icons" aria-hidden="true">check_circle</span>
                                    <span>অনুমোদন</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($isApproved): ?>
                            <p class="ub-menu-label">অনুমতি</p>
                            <form method="post" action="entrepreneur.php"<?= $liveAttr ?> data-confirm="“<?= e($name !== '' ? $name : $email) ?>”-এর ডকুমেন্ট আর্কাইভ অ্যাক্সেস <?= $archiveAccess ? 'বন্ধ' : 'চালু' ?> করবেন?" data-confirm-ok="হ্যাঁ, <?= $archiveAccess ? 'বন্ধ' : 'চালু' ?> করুন">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_archive">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                                <button type="submit" class="ub-menu-item">
                                    <span class="material-icons" aria-hidden="true">folder</span>
                                    <span>আর্কাইভ: <?= $archiveAccess ? 'বন্ধ করুন' : 'চালু করুন' ?></span>
                                </button>
                            </form>
                            <form method="post" action="entrepreneur.php"<?= $liveAttr ?> data-confirm="“<?= e($name !== '' ? $name : $email) ?>”-এর জন্ম সার্চ অ্যাক্সেস <?= $birthSearchAccess ? 'বন্ধ' : 'চালু' ?> করবেন?" data-confirm-ok="হ্যাঁ, <?= $birthSearchAccess ? 'বন্ধ' : 'চালু' ?> করুন">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_birth_search">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                                <button type="submit" class="ub-menu-item">
                                    <span class="material-icons" aria-hidden="true">person_search</span>
                                    <span>জন্ম সার্চ: <?= $birthSearchAccess ? 'বন্ধ করুন' : 'চালু করুন' ?></span>
                                </button>
                            </form>
                            <form method="post" action="entrepreneur.php" class="ent-menu-form"<?= $liveAttr ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="set_history_limit">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                                <label class="ent-field-label" for="history-limit-<?= $aid ?>">হিস্ট্রি লগ লিমিট</label>
                                <div class="ent-inline-form">
                                    <input id="history-limit-<?= $aid ?>" type="number" name="history_limit" min="1" max="500" required inputmode="numeric" value="<?= $historyLimit ?>" aria-label="<?= e($name !== '' ? $name : $email) ?>-এর হিস্ট্রি লগ লিমিট">
                                    <button type="submit" class="btn btn-secondary btn-sm">সেভ করুন</button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <p class="ub-menu-label">লগইন অ্যাকাউন্ট</p>
                        <?php if ($hasAccount): ?>
                            <p class="ent-menu-note"><?= e($email) ?></p>
                            <form method="post" action="entrepreneur.php" class="action-menu-form"<?= $liveAttr ?>
                                  data-confirm="“<?= e($name !== '' ? $name : $email) ?>” (<?= e($email) ?>)-এর লগইন পাসওয়ার্ড রিসেট করবেন? তাঁর সব সেশন শেষ হয়ে যাবে।" data-confirm-danger data-confirm-ok="হ্যাঁ, রিসেট করুন">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reset_pw">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                                <input type="password" name="new_password" required minlength="8" placeholder="নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)" aria-label="<?= e($email) ?>-এর নতুন পাসওয়ার্ড">
                                <button type="submit" class="btn btn-secondary btn-sm">পাসওয়ার্ড রিসেট করুন</button>
                            </form>
                        <?php else: ?>
                            <p class="ent-menu-note">এই আবেদনের সঙ্গে এখনো কোনো লগইন অ্যাকাউন্ট যুক্ত নেই।</p>
                        <?php endif; ?>

                        <?php if ($appStatus !== 'rejected'): ?>
                            <form method="post" action="entrepreneur.php"<?= $liveAttr ?> data-confirm="“<?= e($name !== '' ? $name : $email) ?>”-এর উদ্যোক্তা আবেদন বাতিল করবেন?" data-confirm-danger data-confirm-ok="হ্যাঁ, বাতিল করুন">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="app_id" value="<?= $aid ?>">
                                <input type="hidden" name="return_q" value="<?= e($q) ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                                <button type="submit" class="ub-menu-item">
                                    <span class="material-icons" aria-hidden="true">block</span>
                                    <span>বাতিল করুন</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="entrepreneur.php"<?= $liveAttr ?>
                              data-confirm="“<?= e($name !== '' ? $name : $email) ?>”-এর আবেদন স্থায়ীভাবে মুছে ফেলবেন? এটি ফেরানো যাবে না।" data-confirm-danger data-confirm-ok="হ্যাঁ, মুছুন">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="app_id" value="<?= $aid ?>">
                            <input type="hidden" name="return_q" value="<?= e($q) ?>">
                            <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
                            <button type="submit" class="ub-menu-item is-danger">
                                <span class="material-icons" aria-hidden="true">delete</span>
                                <span>মুছুন</span>
                            </button>
                        </form>
                    </div>
                </span>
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
    $payload = ['ok' => $ok, 'type' => (string) ($flash['type'] ?? ''), 'message' => (string) ($flash['message'] ?? ($ok ? 'সেভ হয়েছে।' : 'কাজটি সম্পন্ন করা যায়নি।'))];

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

$totalPages = max(1, (int) ceil($totalApps / $perPage));
$entPageUrl = static function (int $p) use ($q, $status): string {
    $params = array_filter(['q' => $q, 'status' => $status, 'page' => $p > 1 ? $p : ''], static fn($v) => $v !== '');
    return 'entrepreneur.php' . ($params ? '?' . http_build_query($params) : '');
};
$live = admin_live_counters($db);
$liveAttr = ($q === '' && $status === '' && $page === 1) ? ' data-live' : '';

admin_page_start('উদ্যোক্তা আবেদন', 'entrepreneur.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div class="ent-head-copy">
        <p class="kicker">আবেদনসমূহ</p>
        <h1 class="admin-title">উদ্যোক্তা আবেদন</h1>
        <p class="admin-sub">UDC উদ্যোক্তা আবেদন রিভিউ, লগইন অ্যাক্সেস আর ডকুমেন্ট আর্কাইভ ও জন্ম সার্চ অনুমতি — সব এক পেজে। পূর্ণ তালিকায় অ্যাকশনগুলো সঙ্গে সঙ্গে কার্যকর হয়; ফিল্টার করা ভিউতে পরিবর্তনের পর পেজ রিফ্রেশ হয়।</p>
    </div>
    <div class="ent-head-actions">
        <?php if ($live['badges']['entrepreneur'] > 0): ?>
            <a class="btn btn-secondary btn-sm" href="entrepreneur.php?status=pending" data-live-pending-pill>
                পেন্ডিং রিভিউ <span class="ent-count-badge" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
            </a>
        <?php endif; ?>
        <button type="button" class="btn btn-primary btn-sm" data-open-dialog="createUdcDialog">
            <span class="material-icons" aria-hidden="true">person_add</span>
            নতুন UDC অ্যাকাউন্ট
        </button>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডাটাবেসে সংযোগ করা যায়নি।</div>
<?php else: ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">description</span></span>
        <span class="stat-text">
            <span class="k">মোট আবেদন</span>
            <span class="v" data-live-stat="apps"><?= $live['stats']['apps'] ?></span>
            <span class="s"><span data-live-stat="apps_approved"><?= $live['stats']['apps_approved'] ?></span>টি অনুমোদিত</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">pending_actions</span></span>
        <span class="stat-text">
            <span class="k">পেন্ডিং রিভিউ</span>
            <span class="v" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
            <span class="s">সিদ্ধান্তের অপেক্ষায়</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">check_circle</span></span>
        <span class="stat-text">
            <span class="k">অনুমোদিত</span>
            <span class="v" data-live-stat="apps_approved"><?= $live['stats']['apps_approved'] ?></span>
            <span class="s">UDC অপারেটর</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">folder</span></span>
        <span class="stat-text">
            <span class="k">আর্কাইভ অ্যাক্সেস</span>
            <span class="v" data-live-stat="apps_archive"><?= $live['stats']['apps_archive'] ?></span>
            <span class="s">ডকুমেন্ট আর্কাইভ ব্যবহারের অনুমতি</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">person_search</span></span>
        <span class="stat-text">
            <span class="k">জন্ম সার্চ অ্যাক্সেস</span>
            <span class="v" data-live-stat="apps_birth_search"><?= $live['stats']['apps_birth_search'] ?></span>
            <span class="s">জন্ম নিবন্ধন খোঁজার অনুমতি</span>
        </span>
    </div>
</div>

<div class="admin-filterbar">
    <div class="adm-segments" role="navigation" aria-label="অবস্থা অনুযায়ী আবেদন ফিল্টার">
        <?php foreach ([
            ''         => ['label' => 'সব',       'count' => 'all'],
            'pending'  => ['label' => 'পেন্ডিং',   'count' => 'pending'],
            'approved' => ['label' => 'অনুমোদিত', 'count' => 'approved'],
            'rejected' => ['label' => 'বাতিল',    'count' => 'rejected'],
        ] as $tabValue => $tab): ?>
            <a class="adm-seg<?= $status === $tabValue ? ' is-active' : '' ?>"
               href="<?= e($tabUrl($tabValue)) ?>" data-loading<?= $status === $tabValue ? ' aria-current="page"' : '' ?>>
                <?= e($tab['label']) ?>
                <span data-ent-count="<?= e($tab['count']) ?>"><?= ua_bn_num(number_format($statusCounts[$tab['count']])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form class="admin-search" method="get" action="entrepreneur.php" role="search">
        <?php if ($status !== ''): ?>
            <input type="hidden" name="status" value="<?= e($status) ?>">
        <?php endif; ?>
        <span class="material-icons" aria-hidden="true">search</span>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="নাম, মোবাইল, ইমেইল বা ইউনিয়ন দিয়ে খুঁজুন…" aria-label="আবেদন খুঁজুন">
        <button type="submit" class="btn btn-secondary btn-sm">খুঁজুন</button>
    </form>
    <?php if ($q !== ''): ?>
        <a class="btn btn-secondary btn-sm" href="<?= e($tabUrl($status)) ?>">মুছুন</a>
    <?php endif; ?>
</div>

<div class="panel ent-panel">
    <div class="panel-head">
        আবেদন তালিকা
        <span class="count"><span data-ent-shown><?= ua_bn_num(count($apps)) ?></span>টি দেখানো হচ্ছে</span>
    </div>

    <?php if (!$apps): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">badge</span></div>
            <div class="ae-title"><?= ($q !== '' || $status !== '') ? 'কোনো আবেদন মেলেনি' : 'এখনো কোনো আবেদন নেই' ?></div>
            <div class="ae-text">
                <?= ($q !== '' || $status !== '')
                    ? 'অন্য কিছু লিখে খুঁজুন, অথবা সব আবেদনে ফিরে যান।'
                    : 'আবেদন ফর্ম থেকে জমা দেওয়া নতুন UDC আবেদন এখানে রিভিউয়ের জন্য আসবে।' ?>
            </div>
            <?php if ($q !== '' || $status !== ''): ?>
                <a class="btn btn-secondary btn-sm" href="entrepreneur.php">ফিল্টার মুছুন</a>
            <?php else: ?>
                <button type="button" class="btn btn-primary btn-sm" data-open-dialog="createUdcDialog">প্রথম UDC অ্যাকাউন্ট তৈরি করুন</button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead>
                    <tr>
                        <th>আবেদনকারী</th>
                        <th>অবস্থান</th>
                        <th>বার্তা ও ডকুমেন্ট</th>
                        <th>অবস্থা</th>
                        <th>আবেদনের তারিখ</th>
                        <th>অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="app-rows">
                <?php foreach ($apps as $a) echo admin_app_row($a, $accountByEmail, $q, $status); ?>
                </tbody>
            </table>
        </div>
        <div class="ent-table-foot">
            মোট <span data-ent-total><?= ua_bn_num(number_format($totalApps)) ?></span>টি আবেদনের মধ্যে এই পেজে <span data-ent-shown><?= ua_bn_num(count($apps)) ?></span>টি দেখানো হচ্ছে<?= $q !== '' ? ' — “' . e($q) . '” মিলিয়ে' : '' ?>।
            <?= $liveAttr !== '' ? 'অ্যাকশনগুলো সঙ্গে সঙ্গে কার্যকর হয়।' : 'ফিল্টার/পেজার ভিউতে অ্যাকশনের পর পেজ রিফ্রেশ হয়, স্ক্রল অবস্থান ফিরে আসে।' ?>
        </div>
        <?php if ($totalPages > 1): ?>
            <?php $winStart = max(1, min($page - 2, $totalPages - 4)); $winEnd = min($totalPages, $winStart + 4); ?>
            <nav class="adm-pager" aria-label="আবেদনের পেজ">
                <span class="admin-sub">পেজ <?= ua_bn_num($page) ?> / <?= ua_bn_num($totalPages) ?></span>
                <span class="adm-pager-pages">
                    <?php if ($page <= 1): ?><span class="ub-page-btn is-disabled" aria-disabled="true">আগের</span><?php else: ?><a class="ub-page-btn" href="<?= e($entPageUrl($page - 1)) ?>" data-loading>আগের</a><?php endif; ?>
                    <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
                        <a class="ub-page-btn<?= $p === $page ? ' is-active' : '' ?>" href="<?= e($entPageUrl($p)) ?>" data-loading<?= $p === $page ? ' aria-current="page"' : '' ?>><?= ua_bn_num($p) ?></a>
                    <?php endfor; ?>
                    <?php if ($page >= $totalPages): ?><span class="ub-page-btn is-disabled" aria-disabled="true">পরের</span><?php else: ?><a class="ub-page-btn" href="<?= e($entPageUrl($page + 1)) ?>" data-loading>পরের</a><?php endif; ?>
                </span>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="ub-side-panels">
    <div class="panel">
        <div class="panel-head">মনোযোগ দরকার</div>
        <div class="panel-body attention-list">
            <?php if ($live['badges']['entrepreneur'] > 0): ?>
                <a class="attention-row" href="entrepreneur.php?status=pending">
                    <span class="attention-n" data-live-stat="apps_pending"><?= $live['stats']['apps_pending'] ?></span>
                    <span class="attention-t">টি আবেদন রিভিউয়ের অপেক্ষায়</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($live['badges']['users'] > 0): ?>
                <a class="attention-row" href="users.php?status=pending">
                    <span class="attention-n" data-live-stat="users_pending"><?= $live['stats']['users_pending'] ?></span>
                    <span class="attention-t">টি ইউজার অ্যাকাউন্ট অনুমোদনের অপেক্ষায়</span>
                    <span class="attention-go" aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
            <?php if ($live['pending'] === 0): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
                    <div class="ae-title">সব ঠিক আছে</div>
                    <div class="ae-text">রিভিউয়ের কিছু নেই।</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">কুইক লিংক</div>
        <div class="panel-body quick-grid">
            <a class="quick-link" href="users.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-users"/></svg>ইউজার ও ব্যালেন্স</a>
            <a class="quick-link" href="document-archive.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-file"/></svg>ডকুমেন্ট আর্কাইভ</a>
            <a class="quick-link" href="transactions.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-wallet"/></svg>লেনদেন</a>
            <a class="quick-link" href="tool-manager.php"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-tag"/></svg>টুল ম্যানেজার</a>
        </div>
    </div>
</div>

<dialog class="ent-dialog" id="editAppDialog" aria-labelledby="editAppTitle">
    <form method="post" action="entrepreneur.php" id="editAppForm" enctype="multipart/form-data"<?= $liveAttr ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit_app">
        <input type="hidden" name="app_id" value="0">
        <input type="hidden" name="return_q" value="<?= e($q) ?>">
        <input type="hidden" name="return_status" value="<?= e($status) ?>">
                        <input type="hidden" name="return_page" value="<?= (int) ($GLOBALS['page'] ?? 1) ?>">
        <div class="ent-dialog-head">
            <div>
                <p class="kicker">আবেদন সম্পাদনা</p>
                <h2 class="ent-dialog-title" id="editAppTitle">আবেদন</h2>
                <p class="ent-dialog-meta" id="editAppMeta"></p>
            </div>
            <button type="button" class="icon-btn" data-close-dialog aria-label="বন্ধ করুন">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-x"/></svg>
            </button>
        </div>
        <div class="ent-dialog-body">
            <section class="ent-form-section">
                <h3>আবেদনকারী</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="ea_fullname">পূর্ণ নাম *</label><input id="ea_fullname" name="fullname" required maxlength="100"></div>
                    <div class="field"><label for="ea_mobile">মোবাইল *</label><input id="ea_mobile" name="mobile" type="tel" inputmode="tel" required maxlength="20"></div>
                    <div class="field"><label for="ea_email">ইমেইল (লগইন)</label><input id="ea_email" type="email" name="email" maxlength="100"></div>
                    <div class="field"><label for="ea_message">বার্তা</label><input id="ea_message" name="message" maxlength="255"></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>পরিচয় ডকুমেন্ট</h3>
                <div class="ent-form-grid">
                    <div class="field">
                        <label for="ea_identity">পরিচয়ের ধরন</label>
                        <select id="ea_identity" name="identity_type">
                            <option value="">পুরনো / নির্ধারণ হয়নি</option>
                            <?php foreach (entrepreneur_identity_types() as $v => $l): ?>
                                <option value="<?= e($v) ?>"><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label for="ea_org">অফিস / দোকানের নাম</label><input id="ea_org" name="org_name" maxlength="190"></div>
                    <div class="field" id="eaRoleWrap"><label for="ea_role">পদবি (অফিস স্টাফ)</label><input id="ea_role" name="applicant_role" maxlength="100"></div>
                    <div class="field"><label for="ea_address">ঠিকানা</label><input id="ea_address" name="id_address" maxlength="255"></div>
                    <div class="field full">
                        <label for="ea_doc">ডকুমেন্ট বদলান</label>
                        <span class="adm-filepick"><input id="ea_doc" type="file" name="id_doc" class="adm-file-input" accept="image/jpeg,image/png" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'কোনো ফাইল বেছে নেওয়া হয়নি';}"><label class="btn btn-secondary btn-sm" for="ea_doc">ডকুমেন্ট বেছে নিন</label><span class="adm-file-name">কোনো ফাইল বেছে নেওয়া হয়নি</span></span>
                        <span class="cell-sub">JPG বা PNG, সর্বোচ্চ ২ MB। খালি রাখলে বর্তমান ফাইলই থাকবে।</span>
                    </div>
                </div>
                <a id="editDocLink" class="ent-doc-link" href="#" target="_blank" rel="noopener" hidden>বর্তমান ডকুমেন্ট খুলুন</a>
            </section>

            <section class="ent-form-section">
                <h3>অবস্থান</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="ea_union">ইউনিয়ন / এলাকা *</label><input id="ea_union" name="union_parishad" required maxlength="100"></div>
                    <div class="field"><label for="ea_upazila">উপজেলা *</label><input id="ea_upazila" name="upazila" required maxlength="100"></div>
                    <div class="field"><label for="ea_district">জেলা *</label><input id="ea_district" name="district" required maxlength="100"></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>নেতৃত্ব</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="ea_chairbn">চেয়ারম্যানের নাম (বাংলা)</label><input id="ea_chairbn" name="chairman_name_bn" maxlength="100"></div>
                    <div class="field"><label for="ea_chairen">চেয়ারম্যানের নাম (ইংরেজি)</label><input id="ea_chairen" name="chairman_name_en" maxlength="100"></div>
                    <div class="field">
                        <label for="ea_leader">পদ</label>
                        <select id="ea_leader" name="leader_title">
                            <?php foreach (['chairman' => 'চেয়ারম্যান', 'panel' => 'প্যানেল চেয়ারম্যান', 'mayor' => 'মেয়র', 'admin' => 'প্রশাসক'] as $v => $l): ?>
                                <option value="<?= e($v) ?>"><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>
        </div>
        <div class="ent-dialog-foot">
            <span class="ent-dialog-hint">পরিবর্তনগুলো আবেদন ও যুক্ত লগইন অ্যাকাউন্টে সেভ হবে।</span>
            <button type="button" class="btn btn-secondary btn-sm" data-close-dialog>বাতিল</button>
            <button type="submit" class="btn btn-primary btn-sm">পরিবর্তন সেভ করুন</button>
        </div>
    </form>
</dialog>

<dialog class="ent-dialog ent-dialog-wide" id="createUdcDialog" aria-labelledby="createUdcTitle">
    <form method="post" action="entrepreneur.php" id="createUdcForm" enctype="multipart/form-data"<?= $liveAttr ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_udc">
        <div class="ent-dialog-head">
            <div>
                <p class="kicker">অ্যাডমিন</p>
                <h2 class="ent-dialog-title" id="createUdcTitle">নতুন UDC অ্যাকাউন্ট</h2>
                <p class="ent-dialog-meta">লগইন অ্যাকাউন্ট ও অফিস প্রোফাইল একসঙ্গে তৈরি হবে — সঙ্গে সঙ্গে অনুমোদিত।</p>
            </div>
            <button type="button" class="icon-btn" data-close-dialog aria-label="বন্ধ করুন">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-x"/></svg>
            </button>
        </div>
        <div class="ent-dialog-body">
            <section class="ent-form-section">
                <h3>পরিচয় ও ডকুমেন্ট</h3>
                <div class="ent-form-grid">
                    <div class="field">
                        <label for="nu_identity">পরিচয়ের ধরন *</label>
                        <select id="nu_identity" name="identity_type" required>
                            <option value="">ধরন বাছুন</option>
                            <?php foreach (entrepreneur_identity_types() as $v => $l): ?>
                                <option value="<?= e($v) ?>"><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label for="nu_org" id="nu_orgLabel">অফিস / দোকানের নাম *</label><input id="nu_org" name="org_name" maxlength="190" required></div>
                    <div class="field" id="nu_roleWrap"><label for="nu_role">পদবি *</label><input id="nu_role" name="applicant_role" maxlength="100"></div>
                    <div class="field"><label for="nu_address">ঠিকানা *</label><input id="nu_address" name="id_address" maxlength="255" required></div>
                    <div class="field full">
                        <label for="nu_doc" id="nu_docLabel">পরিচয় ডকুমেন্ট *</label>
                        <span class="adm-filepick"><input id="nu_doc" type="file" name="id_doc" class="adm-file-input" accept="image/jpeg,image/png" onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'কোনো ফাইল বেছে নেওয়া হয়নি';}"><label class="btn btn-secondary btn-sm" for="nu_doc">ডকুমেন্ট বেছে নিন</label><span class="adm-file-name">কোনো ফাইল বেছে নেওয়া হয়নি</span></span>
                        <?php /* No `required` here on purpose: a required input hidden with display:none makes Chrome block the submit with no visible feedback ("invalid form control … not focusable"). The create_udc handler already enforces the document server-side with a clear flash message. */ ?>
                        <span class="cell-sub">JPG বা PNG, সর্বোচ্চ ২ MB।</span>
                    </div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>লগইন অ্যাকাউন্ট</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="nu_fullname" id="nu_nameLabel">পূর্ণ নাম *</label><input id="nu_fullname" name="fullname" required maxlength="100"></div>
                    <div class="field"><label for="nu_mobile">মোবাইল *</label><input id="nu_mobile" name="mobile" type="tel" inputmode="tel" required maxlength="20"></div>
                    <div class="field"><label for="nu_email">ইমেইল (লগইন) *</label><input id="nu_email" type="email" name="email" required maxlength="100"></div>
                    <div class="field"><label for="nu_password">পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর) *</label><input id="nu_password" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>অবস্থান</h3>
                <div class="ent-form-grid">
                    <div class="field full" id="nuGeoError" hidden>
                        <span class="adm-field-error" role="alert">অবস্থানের তালিকা লোড করা যায়নি — সংযোগ যাচাই করে আবার চেষ্টা করুন।</span>
                        <button type="button" class="btn btn-secondary btn-sm" id="nuGeoRetry">আবার চেষ্টা করুন</button>
                    </div>
                    <div class="field"><label for="nu_division">বিভাগ *</label><select id="nu_division" required><option value="">বিভাগ বাছুন</option></select></div>
                    <div class="field"><label for="nu_district">জেলা *</label><select id="nu_district" name="district" required><option value="">আগে বিভাগ বাছুন</option></select></div>
                    <div class="field"><label for="nu_upazila">উপজেলা *</label><select id="nu_upazila" name="upazila" required><option value="">আগে জেলা বাছুন</option></select></div>
                    <div class="field"><label for="area_type">এলাকার ধরন *</label><select id="area_type" required><option value="union">ইউনিয়ন</option><option value="municipality">পৌরসভা</option><option value="city">সিটি কর্পোরেশন</option></select></div>
                    <div class="field" id="nuUnionWrap"><label for="nu_union">ইউনিয়ন পরিষদ *</label><select id="nu_union" name="union_parishad" required><option value="">আগে উপজেলা বাছুন</option></select></div>
                    <div class="field" id="nuPouroWrap" hidden><label for="nu_pouro">পৌরসভা *</label><select id="nu_pouro" name="union_parishad" disabled><option value="">আগে জেলা বাছুন</option></select></div>
                    <div class="field" id="nuCityWrap" hidden><label for="nu_city">সিটি কর্পোরেশন *</label><select id="nu_city" name="union_parishad" disabled><option value="">আগে জেলা বাছুন</option></select></div>
                </div>
            </section>

            <section class="ent-form-section">
                <h3>অফিস প্রোফাইল</h3>
                <div class="ent-form-grid">
                    <div class="field"><label for="nu_office">অফিসের নাম</label><input id="nu_office" name="office_name" maxlength="150" placeholder="খালি রাখলে ইউনিয়নের নাম"></div>
                    <div class="field"><label for="nu_chairbn">চেয়ারম্যানের নাম (বাংলা) *</label><input id="nu_chairbn" name="chairman_name_bn" maxlength="100" required></div>
                    <div class="field"><label for="nu_chairen">চেয়ারম্যানের নাম (ইংরেজি)</label><input id="nu_chairen" name="chairman_name_en" maxlength="100"></div>
                    <div class="field">
                        <label for="nu_leader">পদ</label>
                        <select id="nu_leader" name="leader_title">
                            <option value="chairman">চেয়ারম্যান</option>
                            <option value="panel">প্যানেল চেয়ারম্যান</option>
                            <option value="mayor">মেয়র</option>
                            <option value="admin">প্রশাসক</option>
                        </select>
                    </div>
                </div>
            </section>
        </div>
        <div class="ent-dialog-foot">
            <span class="ent-dialog-hint">* চিহ্নিত ঘরগুলো আবশ্যক। অ্যাকাউন্টটি সঙ্গে সঙ্গে অনুমোদিত হবে।</span>
            <button type="button" class="btn btn-secondary btn-sm" data-close-dialog>বাতিল</button>
            <button type="submit" class="btn btn-primary btn-sm">UDC অ্যাকাউন্ট তৈরি করুন</button>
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
        if (title) title.textContent = data.fullname || 'আবেদন';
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

    /* Filtered/paged view posts plainly and reloads: remember the
       scroll position so the admin lands back on the same row. */
    try {
        var savedScroll = sessionStorage.getItem('entScrollRestore');
        if (savedScroll) {
            sessionStorage.removeItem('entScrollRestore');
            var parsed = JSON.parse(savedScroll);
            if (parsed && parsed.url === location.pathname + location.search) {
                window.scrollTo(0, parsed.y || 0);
            }
        }
    } catch (err) {}
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!form || form.tagName !== 'FORM') return;
        if ((form.getAttribute('method') || '').toLowerCase() !== 'post') return;
        if (form.hasAttribute('data-live')) return;
        try {
            sessionStorage.setItem('entScrollRestore', JSON.stringify({
                url: location.pathname + location.search, y: window.scrollY
            }));
        } catch (err) {}
    });

    var BN_DIGITS = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    function bnNum(n) { return String(n).replace(/[0-9]/g, function (d) { return BN_DIGITS[+d]; }); }

    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (pendingDialogForm) {
            if (res.ok) closeDialog(pendingDialogForm.closest('dialog'));
            pendingDialogForm = null;
        }
        var shown = document.querySelectorAll('#app-rows tr.ent-row').length;
        document.querySelectorAll('[data-ent-shown]').forEach(function (node) { node.textContent = bnNum(shown); });
        if (ENT_FILTERED || !res.stats) return;
        if (res.stats.apps !== undefined) {
            document.querySelectorAll('[data-ent-total]').forEach(function (node) { node.textContent = bnNum(res.stats.apps); });
        }
        var map = { all: 'apps', pending: 'apps_pending', approved: 'apps_approved', rejected: 'apps_rejected' };
        Object.keys(map).forEach(function (key) {
            var value = res.stats[map[key]];
            if (value === undefined) return;
            document.querySelectorAll('[data-ent-count="' + key + '"]').forEach(function (node) {
                node.textContent = bnNum(value);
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
        if (orgLabel) orgLabel.textContent = shop ? 'দোকানের নাম *' : 'অফিস / দোকানের নাম *';
        if (docLabel) docLabel.textContent = shop ? 'ট্রেড লাইসেন্স *' : 'অফিস আইডি কার্ড *';
        if (nameLabel) nameLabel.textContent = shop ? 'মালিকের নাম *' : (office ? 'ব্যবহারকারীর নাম *' : 'পূর্ণ নাম *');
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
    var pouroSel = document.getElementById('nu_pouro');
    var citySel = document.getElementById('nu_city');
    var geoError = document.getElementById('nuGeoError');
    var geoRetry = document.getElementById('nuGeoRetry');
    var divisionsLoaded = false;
    var divisionsLoading = false;
    /* Sequence guard: a slow earlier response must never overwrite a
       newer selection's list. */
    var seq = { division: 0, district: 0, upazila: 0, pouro: 0, city: 0 };
    var lastFailed = null;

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
    function showError(retryFn) {
        lastFailed = retryFn;
        if (geoError) geoError.hidden = false;
    }
    function hideError() {
        lastFailed = null;
        if (geoError) geoError.hidden = true;
    }
    if (geoRetry) geoRetry.addEventListener('click', function () {
        hideError();
        if (lastFailed) lastFailed();
        else if (!divisionsLoaded) loadDivisions();
    });
    function get(action, params) {
        var q = 'action=' + encodeURIComponent(action);
        Object.keys(params).forEach(function (k) { q += '&' + k + '=' + encodeURIComponent(params[k]); });
        return fetch(GEO + '?' + q, { credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        }).then(function (rows) {
            if (!Array.isArray(rows)) throw new Error('bad payload');
            return rows;
        });
    }
    function loadInto(sel, placeholder, action, params, seqKey, retryFn) {
        var mySeq = ++seq[seqKey];
        fill(sel, [], 'লোড হচ্ছে…');
        sel.disabled = true;
        sel.setAttribute('aria-busy', 'true');
        return get(action, params).then(function (rows) {
            if (seq[seqKey] !== mySeq) return;
            fill(sel, rows, placeholder);
            sel.disabled = false;
            sel.removeAttribute('aria-busy');
            hideError();
        }).catch(function () {
            if (seq[seqKey] !== mySeq) return;
            fill(sel, [], 'লোড করা যায়নি — আবার চেষ্টা করুন');
            sel.disabled = false;
            sel.removeAttribute('aria-busy');
            showError(retryFn);
        });
    }
    function loadDivisions() {
        if (divisionsLoaded || divisionsLoading) return;
        divisionsLoading = true;
        var mySeq = ++seq.division;
        fill(divSel, [], 'লোড হচ্ছে…');
        divSel.disabled = true;
        divSel.setAttribute('aria-busy', 'true');
        get('divisions', {}).then(function (rows) {
            divisionsLoading = false;
            if (seq.division !== mySeq) return;
            fill(divSel, rows, 'বিভাগ বাছুন');
            divSel.disabled = false;
            divSel.removeAttribute('aria-busy');
            divisionsLoaded = true;
            hideError();
        }).catch(function () {
            divisionsLoading = false;
            if (seq.division !== mySeq) return;
            fill(divSel, [], 'লোড করা যায়নি — আবার চেষ্টা করুন');
            divSel.disabled = false;
            divSel.removeAttribute('aria-busy');
            showError(loadDivisions);
        });
    }
    divSel.addEventListener('change', function () {
        var id = selId(divSel);
        fill(upaSel, [], 'আগে জেলা বাছুন');
        fill(uniSel, [], 'আগে উপজেলা বাছুন');
        seq.district++; seq.upazila++;
        if (!id) { fill(disSel, [], 'আগে বিভাগ বাছুন'); return; }
        loadInto(disSel, 'জেলা বাছুন', 'districts', { division_id: id }, 'district', function () {
            divSel.dispatchEvent(new Event('change'));
        });
    });
    disSel.addEventListener('change', function () {
        var id = selId(disSel);
        fill(uniSel, [], 'আগে উপজেলা বাছুন');
        seq.upazila++;
        if (!id) {
            fill(upaSel, [], 'আগে জেলা বাছুন');
            if (pouroSel) fill(pouroSel, [], 'আগে জেলা বাছুন');
            if (citySel) fill(citySel, [], 'আগে জেলা বাছুন');
            return;
        }
        var retry = function () { disSel.dispatchEvent(new Event('change')); };
        loadInto(upaSel, 'উপজেলা বাছুন', 'upazilas', { district_id: id }, 'district', retry);
        if (pouroSel) loadInto(pouroSel, 'পৌরসভা বাছুন', 'municipalities', { district_id: id }, 'pouro', retry);
        if (citySel) {
            var mySeq = ++seq.city;
            fill(citySel, [], 'লোড হচ্ছে…');
            citySel.disabled = true;
            get('city-corporations', { district_id: id }).then(function (rows) {
                if (seq.city !== mySeq) return;
                fill(citySel, rows, rows.length ? 'সিটি কর্পোরেশন বাছুন' : 'এখানে সিটি কর্পোরেশন নেই');
                citySel.disabled = areaMode() !== 'city';
            }).catch(function () {
                if (seq.city !== mySeq) return;
                fill(citySel, [], 'লোড করা যায়নি — আবার চেষ্টা করুন');
                citySel.disabled = areaMode() !== 'city';
                showError(retry);
            });
        }
    });
    upaSel.addEventListener('change', function () {
        var id = selId(upaSel);
        if (!id) { fill(uniSel, [], 'আগে উপজেলা বাছুন'); return; }
        loadInto(uniSel, 'ইউনিয়ন বাছুন', 'unions', { upazila_id: id }, 'upazila', function () {
            upaSel.dispatchEvent(new Event('change'));
        });
    });
    /* Divisions load when the create dialog first opens (not on page
       load), and again via retry if that fetch failed. */
    document.addEventListener('click', function (ev) {
        var opener = ev.target.closest ? ev.target.closest('[data-open-dialog="createUdcDialog"]') : null;
        if (opener) loadDivisions();
    });
    /* Union / Pouroshava / City toggle */
    var unionWrap = document.getElementById('nuUnionWrap');
    var pouroWrap = document.getElementById('nuPouroWrap');
    var cityWrap = document.getElementById('nuCityWrap');
    var pouroInput = pouroSel;
    var cityInput = citySel;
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
