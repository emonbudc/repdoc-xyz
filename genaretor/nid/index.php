<?php
declare(strict_types=1);

// Central auth + wallet — same pattern as genaretor/birth (replaces the old
// per-tool auth: ../config/database.php + ../customer/index.php no longer exist).
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/bdris_drafts.php';
require_once dirname(__DIR__, 2) . '/src/claude_draft.php';
require_login();
repdoc_security_headers();

$repdocUser    = current_user();
$repdocBalance = user_balance($repdocUser['id']);
$repdocPrice   = tool_price('nid');
$repdocIsAdmin = $repdocUser['role'] === 'admin';

// ── Shell context (same pattern as genaretor/birth + BDRIS Tools) ──
function gen_h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$gMe        = current_user();
$gIsAdmin   = is_admin();
$gName      = $gMe
    ? (trim((string)($gMe['fullname'] ?? '')) !== '' ? (string)$gMe['fullname'] : (string)($gMe['email'] ?? ''))
    : '';
$gPhoto     = $gMe ? repdoc_profile_photo_url((int)($gMe['id'] ?? 0)) : '';
$gAvatar    = 'https://repdoc.xyz' . ($gPhoto !== '' ? $gPhoto : repdoc_url($gIsAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
$gPanelHome = $gIsAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$gProfile   = $gIsAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$gRoleTag   = $gIsAdmin ? 'Admin' : 'UDC Panel';
$gLogout    = repdoc_url('public/logout.php');
$gSite      = repdoc_url('');
$gLogo      = repdoc_url('tools/bdris-tools/assets/repdoc/logo.png');
$gTools     = repdoc_url('tools/bdris-tools/');

// Footer last-updated date (owner rule): latest mtime of this page
// and the shared shell CSS, in Bangla (Dhaka) — generator method.
$gUpdatedTs = max(
    (int)@filemtime(__FILE__),
    (int)@filemtime(dirname(__DIR__) . '/assets/gen-shell.css')
);
if ($gUpdatedTs <= 0) {
    $gUpdatedTs = time();
}
$gUpdatedDt = (new DateTimeImmutable('@' . $gUpdatedTs))->setTimezone(new DateTimeZone('Asia/Dhaka'));
$gBnMonths = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
$gUpdated = strtr(
    $gUpdatedDt->format('j') . ' ' . $gBnMonths[(int)$gUpdatedDt->format('n') - 1] . ' ' . $gUpdatedDt->format('Y'),
    ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
);

// Ajax submit (JSON) + exactly-once guard: each form render carries
// a random idempotency key; a successful charge stores the result
// in the session under a random token and remembers key → token,
// so a retry after a lost response (or a refresh re-POST) returns
// the same card instead of charging again. JS-off native POST is
// unchanged and still renders the card directly.
$nidIsAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
$nidIdem = bin2hex(random_bytes(16));

function nid_json_exit(array $payload): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nid_result_store(): array
{
    $store = $_SESSION['nid_results'] ?? [];
    if (!is_array($store)) $store = [];
    $now = time();
    foreach ($store as $tok => $row) {
        if (!is_array($row) || (int) ($row['expires'] ?? 0) < $now) unset($store[$tok]);
    }
    return $store;
}

$json = null;
$showFrom = true;

/* ── NID drafts (owner order 2026-12-26): server drafts kind 'nid'
 * with photo+signature on the existing draft-file mechanism.
 * Ajax only; login already required above; own drafts only. */
$nidUid = (int) ($repdocUser['id'] ?? 0);
$nidDraftAction = (string) ($_GET['draft_action'] ?? '');
if ($nidDraftAction === 'file') {
    $slot = (string) ($_GET['slot'] ?? '');
    $files = bd_nid_files($nidUid, (int) ($_GET['id'] ?? 0));
    $row = $files[$slot] ?? null;
    if (!is_array($row)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'ছবি পাওয়া যায়নি';
        exit;
    }
    header('Content-Type: ' . ((string) ($row['mime'] ?? '') !== '' ? (string) $row['mime'] : 'image/jpeg'));
    header('Content-Length: ' . filesize((string) $row['file_path']));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    readfile((string) $row['file_path']);
    exit;
}
if ($nidDraftAction !== '') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
        nid_json_exit(['ok' => false, 'code' => 'csrf', 'message' => 'নিরাপত্তা টোকেন মেলেনি — আবার চেষ্টা করুন।', 'csrf_token' => csrf_token()]);
    }
    if ($nidDraftAction === 'list') {
        nid_json_exit(['ok' => true, 'drafts' => bd_list($nidUid, 'nid'), 'csrf_token' => csrf_token()]);
    }
    if ($nidDraftAction === 'get') {
        $draft = bd_get($nidUid, (int) ($_POST['id'] ?? 0));
        if ($draft === null || (string) ($draft['kind'] ?? '') !== 'nid') {
            nid_json_exit(['ok' => false, 'code' => 'not_found', 'message' => 'খসড়াটি পাওয়া যায়নি।', 'csrf_token' => csrf_token()]);
        }
        $files = bd_nid_files($nidUid, (int) $draft['id']);
        $draft['has_photo'] = isset($files['photo']);
        $draft['has_signature'] = isset($files['signature']);
        nid_json_exit(['ok' => true, 'draft' => $draft, 'csrf_token' => csrf_token()]);
    }
    if ($nidDraftAction === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $draft = bd_get($nidUid, $id);
        $ok = $draft !== null && (string) ($draft['kind'] ?? '') === 'nid' && bd_delete($nidUid, $id);
        nid_json_exit(['ok' => $ok, 'code' => $ok ? 'deleted' : 'not_found',
            'message' => $ok ? 'খসড়া মুছে ফেলা হয়েছে' : 'খসড়াটি পাওয়া যায়নি।', 'csrf_token' => csrf_token()]);
    }
    if ($nidDraftAction === 'save') {
        $fields = json_decode((string) ($_POST['fields'] ?? ''), true);
        $res = bd_save($nidUid, 'nid', (int) ($_POST['id'] ?? 0), is_array($fields) ? $fields : null, '', (int) ($_POST['base_ts'] ?? 0));
        if (empty($res['ok'])) {
            $msg = (string) ($res['code'] ?? '') === 'conflict'
                ? 'এই খসড়া অন্য জায়গায় হালনাগাদ হয়েছে — তালিকা থেকে আবার খুলুন।'
                : 'খসড়া সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন।';
            nid_json_exit(['ok' => false, 'code' => (string) ($res['code'] ?? 'invalid'), 'message' => $msg, 'csrf_token' => csrf_token()]);
        }
        $draftId = (int) ($res['draft']['id'] ?? 0);
        foreach (['photo', 'signature'] as $slot) {
            $err = $_FILES[$slot]['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_OK) {
                $safe = repdoc_validate_image_upload($_FILES[$slot], 2 * 1024 * 1024);
                $info = $safe !== '' ? @getimagesize((string) $_FILES[$slot]['tmp_name']) : false;
                $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
                if ($safe === '' || !in_array($mime, ['image/jpeg', 'image/png'], true)
                    || !bd_nid_store_file($nidUid, $draftId, $slot, (string) $_FILES[$slot]['tmp_name'], $mime)) {
                    nid_json_exit(['ok' => false, 'code' => 'file',
                        'message' => ($slot === 'photo' ? 'ছবি' : 'স্বাক্ষর') . ' সঠিক নয় — শুধু JPG/PNG, সর্বোচ্চ ২MB। তথ্য সংরক্ষিত হয়েছে, ছবি হয়নি।',
                        'draft' => $res['draft'], 'csrf_token' => csrf_token()]);
                }
            } elseif ($err !== UPLOAD_ERR_NO_FILE) {
                nid_json_exit(['ok' => false, 'code' => 'file',
                    'message' => ($slot === 'photo' ? 'ছবি' : 'স্বাক্ষর') . ' আপলোড ব্যর্থ হয়েছে। তথ্য সংরক্ষিত হয়েছে।',
                    'draft' => $res['draft'], 'csrf_token' => csrf_token()]);
            } elseif ((string) ($_POST[$slot . '_clear'] ?? '') === '1') {
                bd_nid_delete_file($nidUid, $draftId, $slot);
            }
        }
        $files = bd_nid_files($nidUid, $draftId);
        $res['draft']['has_photo'] = isset($files['photo']);
        $res['draft']['has_signature'] = isset($files['signature']);
        nid_json_exit(['ok' => true, 'code' => 'saved', 'message' => 'খসড়া সংরক্ষিত হয়েছে',
            'draft' => $res['draft'], 'csrf_token' => csrf_token()]);
    }
    nid_json_exit(['ok' => false, 'code' => 'unknown', 'message' => 'অজানা অনুরোধ।', 'csrf_token' => csrf_token()]);
}
$userPhotoPath = '';
$userSignaturePath = '';
$userPhotoRel = '';
$userSignatureRel = '';
$formError = '';

$repdocAdminLog = isset($_GET['log']) && is_scalar($_GET['log'])
    ? repdoc_admin_document_log((int) $_GET['log'])
    : null;
$repdocAdminRender = $repdocAdminLog !== null
    && ($repdocAdminLog['tool_key'] ?? '') === 'nid';
if ($repdocAdminRender) {
    $repdocAdminData = json_decode((string) ($repdocAdminLog['data'] ?? ''), true);
    if (is_array($repdocAdminData)) $_POST = array_merge($_POST, $repdocAdminData);
    $adminPhoto = (string) ($repdocAdminLog['photo'] ?? '');
    $adminSignature = (string) ($repdocAdminLog['signature'] ?? '');
    // New logs store private love/ paths (rendered as data-URIs); older logs
    // store web paths under genaretor/ and keep their direct URLs.
    $userPhotoPath = $adminPhoto !== '' ? (str_starts_with($adminPhoto, 'love/') ? repdoc_private_image_data_uri($adminPhoto) : repdoc_url($adminPhoto)) : '';
    $userSignaturePath = $adminSignature !== '' ? (str_starts_with($adminSignature, 'love/') ? repdoc_private_image_data_uri($adminSignature) : repdoc_url($adminSignature)) : '';
    $showFrom = false;
}

// Ajax success lands here: ?result=TOKEN re-renders the charged
// card from the session (refresh-safe, never re-charges).
if (!$repdocAdminRender && isset($_GET['result']) && is_string($_GET['result'])) {
    $nidStore = nid_result_store();
    $_SESSION['nid_results'] = $nidStore;
    $nidRow = $nidStore[$_GET['result']] ?? null;
    if (is_array($nidRow)) {
        $_POST = array_merge($_POST, is_array($nidRow['data'] ?? null) ? $nidRow['data'] : []);
        $resPhoto = (string) ($nidRow['photo'] ?? '');
        $resSignature = (string) ($nidRow['signature'] ?? '');
        $userPhotoPath = $resPhoto !== '' ? (str_starts_with($resPhoto, 'love/') ? repdoc_private_image_data_uri($resPhoto) : repdoc_url($resPhoto)) : '';
        $userSignaturePath = $resSignature !== '' ? (str_starts_with($resSignature, 'love/') ? repdoc_private_image_data_uri($resSignature) : repdoc_url($resSignature)) : '';
        $showFrom = false;
    } else {
        $formError = 'কার্ডের লিংকটির মেয়াদ শেষ হয়ে গেছে — ফর্মটি আবার পূরণ করে কার্ড তৈরি করুন।';
    }
}

if (!$repdocAdminRender && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $formError = 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    }
    // PHP throws away $_POST and $_FILES entirely when the request body is
    // bigger than post_max_size, which used to look like "submit did nothing".
    // Detect it from CONTENT_LENGTH so the user gets a real message instead.
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 0 && $_POST === [] && $_FILES === []) {
        $formError = 'আপলোড অনেক বড় — সার্ভার সর্বোচ্চ ' . ini_get('post_max_size')
            . ' পর্যন্ত নেয়। ছবি ও স্বাক্ষর ২MB-এর নিচে রেখে আবার চেষ্টা করুন।';
    }

    // Exactly-once: this idempotency key already produced a card
    // (lost Ajax response / refresh re-POST) — return that card
    // without charging again.
    $nidPostedIdem = (string) ($_POST['nid_idem'] ?? '');
    if ($formError === '' && preg_match('/^[a-f0-9]{32}$/', $nidPostedIdem)) {
        $nidProcessed = $_SESSION['nid_processed'] ?? [];
        $nidDoneToken = is_array($nidProcessed) ? (string) ($nidProcessed[hash('sha256', $nidPostedIdem)] ?? '') : '';
        if ($nidDoneToken !== '' && isset(nid_result_store()[$nidDoneToken])) {
            if ($nidIsAjax) {
                nid_json_exit(['ok' => true, 'redirect' => 'index.php?result=' . $nidDoneToken, 'csrf_token' => csrf_token()]);
            }
            header('Location: index.php?result=' . $nidDoneToken);
            exit;
        }
    }

    // Handle photo upload (server-side validated: ext + finfo MIME + getimagesize + ≤2MB).
    $photoUploadError = $_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($formError === '' && $photoUploadError !== UPLOAD_ERR_NO_FILE) {
        if ($photoUploadError === UPLOAD_ERR_OK) {
            $safe = repdoc_validate_image_upload($_FILES['photo'], 2 * 1024 * 1024);
            if ($safe !== '') {
                $userPhotoRel = repdoc_generator_upload_rel('nid', $safe);
                if (@move_uploaded_file($_FILES['photo']['tmp_name'], repdoc_generator_upload_dir('nid') . '/' . $safe)) {
                    $userPhotoPath = repdoc_private_image_data_uri($userPhotoRel);
                } else {
                    $userPhotoRel = '';
                    $formError = "Could not save photo. Try again.";
                }
            } else {
                $formError = "ছবি সঠিক নয় — শুধু JPG/PNG, সর্বোচ্চ ২MB।";
            }
        } elseif ($photoUploadError === UPLOAD_ERR_INI_SIZE || $photoUploadError === UPLOAD_ERR_FORM_SIZE) {
            $formError = 'ছবি সার্ভারের সীমার চেয়ে বড় (max ' . ini_get('upload_max_filesize') . ')। ছবি ২MB-এর নিচে করুন।';
        } elseif ($photoUploadError !== UPLOAD_ERR_NO_FILE) {
            $formError = 'ছবি আপলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
        }
    }

    // Handle signature upload
    $signatureUploadError = $_FILES['signature']['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($formError === '' && $signatureUploadError !== UPLOAD_ERR_NO_FILE) {
        if ($signatureUploadError === UPLOAD_ERR_OK) {
            $safe = repdoc_validate_image_upload($_FILES['signature'], 2 * 1024 * 1024);
            if ($safe !== '') {
                $userSignatureRel = repdoc_generator_upload_rel('nid', $safe);
                if (@move_uploaded_file($_FILES['signature']['tmp_name'], repdoc_generator_upload_dir('nid') . '/' . $safe)) {
                    $userSignaturePath = repdoc_private_image_data_uri($userSignatureRel);
                } else {
                    $userSignatureRel = '';
                    $formError = "Could not save signature. Try again.";
                }
            } else {
                $formError = "স্বাক্ষর সঠিক নয় — শুধু JPG/PNG, সর্বোচ্চ ২MB।";
            }
        } elseif ($signatureUploadError === UPLOAD_ERR_INI_SIZE || $signatureUploadError === UPLOAD_ERR_FORM_SIZE) {
            $formError = 'স্বাক্ষর সার্ভারের সীমার চেয়ে বড় (max ' . ini_get('upload_max_filesize') . ')। স্বাক্ষর ২MB-এর নিচে করুন।';
        } elseif ($signatureUploadError !== UPLOAD_ERR_NO_FILE) {
            $formError = 'স্বাক্ষর আপলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
        }
    }

    // Draft photo/signature: loaded draft submits without re-upload —
    // copy its stored files into the generator upload dir.
    $nidDraftId = (int) ($_POST['nid_draft_id'] ?? 0);
    if ($formError === '' && $nidDraftId > 0 && ($userPhotoRel === '' || $userSignatureRel === '')) {
        $nidDraftRow = bd_get($nidUid, $nidDraftId);
        if ($nidDraftRow !== null && (string) ($nidDraftRow['kind'] ?? '') === 'nid') {
            $nidDraftFiles = bd_nid_files($nidUid, $nidDraftId);
            foreach (['photo' => 'userPhoto', 'signature' => 'userSignature'] as $slot => $prefix) {
                if (${$prefix . 'Rel'} !== '' || !isset($nidDraftFiles[$slot])) {
                    continue;
                }
                $src = (string) $nidDraftFiles[$slot]['file_path'];
                $ext = ((string) ($nidDraftFiles[$slot]['mime'] ?? '')) === 'image/png' ? 'png' : 'jpg';
                $safe = bin2hex(random_bytes(16)) . '.' . $ext;
                if (@copy($src, repdoc_generator_upload_dir('nid') . '/' . $safe)) {
                    ${$prefix . 'Rel'} = repdoc_generator_upload_rel('nid', $safe);
                    ${$prefix . 'Path'} = repdoc_private_image_data_uri(${$prefix . 'Rel'});
                }
            }
        }
    }

    // Billing: one charge per generated NID (price 0 = free, admins free).
    // Validated BEFORE charging so a bad upload never costs credits.
    if ($formError === '') {
        $charge = charge_tool('nid');
        if (!$charge['ok']) {
            $formError = $charge['message'];
        } else {
            $repdocBalance = $charge['balance'];
            // Full submission goes to the database (admin → Document Logs).
            log_document('nid', (string) ($_POST['nid'] ?? ''), (string) ($_POST['dob'] ?? ''),
                $userPhotoRel,
                $userSignatureRel,
                $_POST);
            // Remember the charged card in the session so the Ajax
            // redirect (and any retry/refresh) re-renders it without
            // a second charge. Native JS-off POST still renders the
            // card directly below, exactly as before.
            $nidResultToken = bin2hex(random_bytes(16));
            $nidData = $_POST;
            unset($nidData['csrf_token'], $nidData['nid_idem'], $nidData['submit'], $nidData['nid_draft_id']);
            // Successful card removes its own draft (birth-form rule).
            if (($nidDraftId ?? 0) > 0) {
                $doneDraft = bd_get($nidUid, $nidDraftId);
                if ($doneDraft !== null && (string) ($doneDraft['kind'] ?? '') === 'nid') {
                    bd_delete($nidUid, $nidDraftId);
                }
            }
            $nidStore = nid_result_store();
            $nidStore[$nidResultToken] = [
                'data' => $nidData,
                'photo' => $userPhotoRel,
                'signature' => $userSignatureRel,
                'expires' => time() + 1800,
            ];
            $_SESSION['nid_results'] = array_slice($nidStore, -5, null, true);
            if (preg_match('/^[a-f0-9]{32}$/', $nidPostedIdem)) {
                $nidProcessed = $_SESSION['nid_processed'] ?? [];
                if (!is_array($nidProcessed)) $nidProcessed = [];
                $nidProcessed[hash('sha256', $nidPostedIdem)] = $nidResultToken;
                $_SESSION['nid_processed'] = array_slice($nidProcessed, -5, null, true);
            }
            if ($nidIsAjax) {
                nid_json_exit(['ok' => true, 'redirect' => 'index.php?result=' . $nidResultToken, 'csrf_token' => csrf_token()]);
            }
            $showFrom = false;
        }
    }
}

// Ajax failure: JSON only — the form (and everything typed in it)
// stays on screen; the client shows the error in a popup and
// highlights the offending upload card when there is one.
if ($nidIsAjax && $formError !== '') {
    $nidField = '';
    if (str_contains($formError, 'স্বাক্ষর')) $nidField = 'signature';
    elseif (str_contains($formError, 'ছবি')) $nidField = 'photo';
    nid_json_exit(['ok' => false, 'error' => $formError, 'field' => $nidField, 'csrf_token' => csrf_token()]);
}

if (!$showFrom) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}
?>

<?php if ($showFrom) { ?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title>জাতীয় পরিচয়পত্র (NID) — Repdoc</title>
    <meta name="robots" content="noindex">
    <meta name="description" content="জাতীয় পরিচয়পত্র (NID) ফর্ম — তথ্য দিন, প্রিন্ট-রেডি কার্ড তৈরি করুন।">
    <meta name="theme-color" content="#0A2540">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('genaretor/assets/gen-shell.css?v=10')) ?>">
    <script>/* Rail state before paint, so the sidebar never flashes wide. */
    try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
</head>
<body class="bt-form bt-nid">
<a class="nid-skip" href="#nidForm">ফর্মে যান</a>
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?php echo $gIsAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc'; ?>" id="btSidebar" aria-label="<?php echo gen_h($gRoleTag); ?> panel">
  <?php if ($gIsAdmin) { ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc <?php echo gen_h($gRoleTag); ?> — প্যানেল হোম">
      <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="30">
      <span class="bt-brand-tag">Admin</span>
    </a>
    <button type="button" class="bt-icon-btn bt-collapse" id="btCollapse" aria-label="সাইডবার ছোট করুন" title="সাইডবার ছোট করুন">
      <span class="mi" aria-hidden="true">chevron_left</span>
    </button>
  </div>

  <div class="bt-nav-search">
    <span class="mi" aria-hidden="true">search</span>
    <input type="search" id="btNavSearch" placeholder="Search menu..." autocomplete="off" aria-label="মেনু খুঁজুন">
    <kbd aria-hidden="true">/</kbd>
  </div>
  <?php } else { ?>
  <a class="bt-brand-udc" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php } ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="<?php echo gen_h($gTools . 'index.php'); ?>"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'form.php'); ?>"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'death.php'); ?>"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'correction.php'); ?>"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'saved.php'); ?>"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <?php echo bd_sidebar_link($gTools); ?>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'merge.php'); ?>"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="<?php echo gen_h($gTools . 'find/index.php'); ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($gIsAdmin) { ?><a class="bt-link" href="<?php echo gen_h($gTools . 'find-v2/index.php'); ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php } ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/birth/')); ?>"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/birth-v2/')); ?>"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('genaretor/death/')); ?>"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link is-active" href="<?php echo gen_h(repdoc_url('genaretor/nid/')); ?>" aria-current="page"><span class="mi" aria-hidden="true">portrait</span><span class="bt-link-label">জাতীয় পরিচয়পত্র</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link" href="<?php echo gen_h(repdoc_url('tools/nid/')); ?>"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?php echo gen_h($gProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
      <img class="bt-avatar" src="<?php echo gen_h($gAvatar); ?>" alt="" aria-hidden="true">
      <span class="bt-who"><strong><?php echo gen_h($gName); ?></strong><span><?php echo gen_h($gRoleTag); ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?php echo gen_h($gSite); ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?php echo gen_h($gLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </span>
  </div>
</aside>

<div class="bt-content">
  <header class="bt-topbar">
    <button type="button" class="bt-icon-btn bt-menu-btn" id="btMenuBtn" aria-label="মেনু খুলুন" aria-controls="btSidebar" aria-expanded="false">
      <span class="mi" aria-hidden="true">menu</span>
    </button>
    <button type="button" class="bt-icon-btn bt-rail-btn" id="btRailBtn" aria-label="সাইডবার দেখান/লুকান" title="সাইডবার দেখান/লুকান" aria-pressed="false">
      <span class="mi" aria-hidden="true">view_sidebar</span>
    </button>
    <a class="bt-topbar-brand" href="<?php echo gen_h($gPanelHome); ?>" aria-label="Repdoc <?php echo gen_h($gRoleTag); ?> — প্যানেল হোম">
      <img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="28">
    </a>
    <p class="bt-topbar-title"><?php if (!$gIsAdmin) { ?>UDC<span class="bt-crumb-sep">/</span><?php } ?><span class="bt-crumb-cur">জাতীয় পরিচয়পত্র</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="<?php echo gen_h($gTools . 'find/index.php'); ?>" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?php echo gen_h($gProfile); ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?php echo gen_h($gAvatar); ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?php echo gen_h($gName); ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?php echo gen_h($gLogout); ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require dirname(__DIR__, 2) . '/tools/bdris-tools/marquee.php'; ?></div>

    <div class="gen-col">
      <div class="nid-page-head">
        <h1>জাতীয় পরিচয়পত্র</h1>
        <p>ছবি ও স্বাক্ষর দিয়ে প্রিন্ট-রেডি এনআইডি কার্ড তৈরি করুন — লাইভ প্রিভিউসহ।</p>
      </div>

      <?php if ($formError !== '') { ?>
      <div class="alert err" role="alert" id="nidServerError"><?= e($formError) ?></div>
      <?php } ?>

      <?php
      $nidAdDevice = repdoc_detect_device();
      $nidAdPosition = $nidAdDevice === 'mobile' ? 'home_mobile_banner' : 'home_middle_banner';
      $nidAd = repdoc_render_ad_slot($nidAdPosition, 'nid', $nidAdDevice);
      ?>
      <?php if ($nidAd !== ''): ?>
      <div class="nid-ad-frame" aria-label="বিজ্ঞাপন"><?= $nidAd ?></div>
      <?php endif; ?>

      <form action="" method="POST" enctype="multipart/form-data" id="nidForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="nid_idem" id="nidIdem" value="<?= e($nidIdem) ?>">
        <input type="hidden" name="nid_draft_id" id="nidDraftId" value="">

        <div class="nid-draft-bar">
          <button type="button" class="btn btn-ghost" id="nidDraftSaveBtn"><span class="mi" aria-hidden="true">save</span>খসড়া সংরক্ষণ</button>
          <button type="button" class="btn btn-ghost" id="nidDraftListBtn"><span class="mi" aria-hidden="true">drafts</span>সংরক্ষিত খসড়া <span id="nidDraftCount"></span></button>
          <span class="nid-draft-note" id="nidDraftNote" aria-live="polite"></span>
        </div>

        <section class="card" id="sec-photo" aria-labelledby="t-photo">
          <div class="card-head">
            <span class="card-ic"><span class="mi" aria-hidden="true">photo_camera</span></span>
            <h2 id="t-photo">ছবি ও স্বাক্ষর</h2>
          </div>
          <div class="card-body">
            <p class="nid-card-sub">JPG বা PNG ছবি দিন (প্রতিটি সর্বোচ্চ ২MB)। কার্ডে যেমন দেখাবে, প্রিভিউতে তেমনই দেখুন।</p>
            <div class="nid-upload-grid">
              <div class="nid-upload" data-upload id="photoCard">
                <div class="nid-upload-preview" id="photoPreview">
                  <span class="mi" aria-hidden="true">image</span>
                  <span>ছবির প্রিভিউ</span>
                </div>
                <div class="nid-upload-row">
                  <label class="nid-upload-btn" for="photoInput">
                    <span class="mi" aria-hidden="true">image</span>
                    <span>ছবি বেছে নিন</span>
                  </label>
                  <button type="button" class="nid-upload-clear" id="photoClearBtn" aria-label="ছবি মুছে ফেলুন" hidden>
                    <span class="mi" aria-hidden="true">close</span>
                  </button>
                </div>
                <input class="nid-sr-only" type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/jpg">
                <p class="nid-upload-name" id="photoName" aria-live="polite">কোনো ফাইল বাছা হয়নি</p>
              </div>
              <div class="nid-upload" data-upload id="signatureCard">
                <div class="nid-upload-preview" id="signaturePreview">
                  <span class="mi" aria-hidden="true">draw</span>
                  <span>স্বাক্ষরের প্রিভিউ</span>
                </div>
                <div class="nid-upload-row">
                  <label class="nid-upload-btn" for="signatureInput">
                    <span class="mi" aria-hidden="true">draw</span>
                    <span>স্বাক্ষর বেছে নিন</span>
                  </label>
                  <button type="button" class="nid-upload-clear" id="signatureClearBtn" aria-label="স্বাক্ষর মুছে ফেলুন" hidden>
                    <span class="mi" aria-hidden="true">close</span>
                  </button>
                </div>
                <input class="nid-sr-only" type="file" name="signature" id="signatureInput" accept="image/jpeg,image/png,image/jpg">
                <p class="nid-upload-name" id="signatureName" aria-live="polite">কোনো ফাইল বাছা হয়নি</p>
              </div>
            </div>
          </div>
        </section>

        <?php
        $nidAd2Device = repdoc_detect_device();
        $nidAd2Position = $nidAd2Device === 'mobile' ? 'home_mobile_banner' : 'home_middle_banner';
        $nidAd2 = repdoc_render_ad_slot($nidAd2Position, 'nid', $nidAd2Device);
        ?>
        <?php if ($nidAd2 !== ''): ?>
        <div class="nid-ad-frame" aria-label="বিজ্ঞাপন"><?= $nidAd2 ?></div>
        <?php endif; ?>

        <section class="card" id="sec-personal" aria-labelledby="t-personal">
          <div class="card-head">
            <span class="card-ic"><span class="mi" aria-hidden="true">person</span></span>
            <h2 id="t-personal">ব্যক্তিগত তথ্য</h2>
          </div>
          <div class="card-body">
            <p class="nid-card-sub">NID কার্ডে ঠিক যেমন ছাপা হবে, তেমন করে লিখুন।</p>
            <div class="grid2">
              <div class="field">
                <label for="f-name-bn">নাম (বাংলায়) <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-name-bn" name="name_bn" placeholder="নাম (বাংলায়)" required autocomplete="name">
              </div>
              <div class="field">
                <label for="f-name-en">Name (In English) <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-name-en" name="name_en" placeholder="Name (In English)" required autocomplete="name">
              </div>
              <div class="field">
                <label for="f-nid">NID Number <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-nid" name="nid" placeholder="NID Number" required inputmode="numeric" autocomplete="off">
              </div>
              <div class="field">
                <label for="f-pin">Pin Number <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-pin" name="pin" placeholder="Pin Number" required inputmode="numeric" autocomplete="off">
              </div>
              <div class="field">
                <label for="f-dob">Date of Birth <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-dob" name="dob" placeholder="01 Jan 2001" required autocomplete="bday" aria-describedby="f-dob-hint">
                <span class="hint" id="f-dob-hint">উদাহরণ: 01 Jan 2001</span>
              </div>
              <div class="field">
                <label for="f-blood">Blood Group</label>
                <input type="text" id="f-blood" name="blood" placeholder="যেমন: B+" autocomplete="off">
              </div>
            </div>
          </div>
        </section>

        <section class="card" id="sec-family" aria-labelledby="t-family">
          <div class="card-head">
            <span class="card-ic"><span class="mi" aria-hidden="true">family_restroom</span></span>
            <h2 id="t-family">পারিবারিক তথ্য</h2>
          </div>
          <div class="card-body">
            <p class="nid-card-sub">পিতা অথবা স্বামী — যেকোনো একটি বেছে নিন।</p>
            <div class="grid2">
              <div class="field nid-field span2">
                <fieldset>
                  <legend>সম্পর্ক <span class="nid-req" aria-hidden="true">*</span></legend>
                  <div class="nid-seg" id="relationSeg">
                    <label class="nid-seg-opt">
                      <input class="nid-sr-only" type="radio" name="relation" value="father" required>
                      <span>পিতা</span>
                    </label>
                    <label class="nid-seg-opt">
                      <input class="nid-sr-only" type="radio" name="relation" value="husband" required>
                      <span>স্বামী</span>
                    </label>
                  </div>
                </fieldset>
              </div>
              <div class="field">
                <label for="relationNameInput">পিতার / স্বামীর নাম <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="relationNameInput" name="relation_name" placeholder="পিতার / স্বামীর নাম" required autocomplete="off">
              </div>
              <div class="field">
                <label for="f-mother">মাতার নাম <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-mother" name="mother" placeholder="মাতার নাম" required autocomplete="off">
              </div>
            </div>
          </div>
        </section>

        <section class="card" id="sec-extra" aria-labelledby="t-extra">
          <div class="card-head">
            <span class="card-ic"><span class="mi" aria-hidden="true">info</span></span>
            <h2 id="t-extra">অতিরিক্ত তথ্য</h2>
          </div>
          <div class="card-body">
            <p class="nid-card-sub">কার্ডের পেছনের অংশের তথ্য।</p>
            <div class="grid3">
              <div class="field">
                <label for="f-birth">জন্মস্থান <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-birth" name="birth" placeholder="জন্মস্থান" required autocomplete="off">
              </div>
              <div class="field">
                <label for="f-card-date">প্রদানের তারিখ <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-card-date" name="card_date" placeholder="০১/১২/২০২৯" required autocomplete="off">
              </div>
              <div class="field">
                <label for="f-address">ভোটার ঠিকানা <span class="nid-req" aria-hidden="true">*</span></label>
                <input type="text" id="f-address" name="address" placeholder="ভোটার ঠিকানা" required autocomplete="street-address">
              </div>
            </div>
          </div>
        </section>

        <section class="card nid-submit-card" aria-labelledby="t-submit">
          <div class="card-body">
            <h2 id="t-submit" class="nid-sr-only">জমা দিন</h2>
            <button type="submit" name="submit" value="Submit" class="btn btn-main nid-submit" id="nidSubmit">
              <span class="mi" aria-hidden="true">portrait</span>
              <span id="nidSubmitLabel">কার্ড তৈরি করুন</span>
            </button>
          </div>
        </section>
      </form>
    </div>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="<?php echo gen_h($gLogo); ?>" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>জাতীয় পরিচয়পত্র</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="<?php echo gen_h($gSite); ?>">হোম</a><a href="<?php echo gen_h($gTools . 'index.php'); ?>">BDRIS টুলস</a><a href="<?php echo gen_h($gTools . 'saved.php'); ?>">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?php echo gen_h($gUpdated); ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="<?php echo gen_h($gTools . 'index.php'); ?>"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="<?php echo gen_h($gTools . 'form.php'); ?>"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="<?php echo gen_h($gTools . 'correction.php'); ?>"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="<?php echo gen_h($gTools . 'death.php'); ?>"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="<?php echo gen_h($gTools . 'saved.php'); ?>"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<!-- Loading overlay -->
<div class="loading-overlay" id="loadingOverlay" role="status" aria-live="polite">
    <div class="loading-spinner" aria-hidden="true"></div>
    <div class="loading-text">কার্ড তৈরি হচ্ছে…</div>
</div>

<!-- NID draft list popup (same bd-modal language as BDRIS forms) -->
<div class="bd-modal-overlay" id="nidDraftModal" hidden>
  <div class="bd-modal bd-draft-modal" role="dialog" aria-modal="true" aria-labelledby="nidDraftTitle">
    <div class="bd-modal-head">
      <h3 class="bd-modal-title" id="nidDraftTitle">সংরক্ষিত খসড়া</h3>
      <button type="button" class="bd-modal-x" id="nidDraftClose" aria-label="বন্ধ করুন"><span class="mi" aria-hidden="true">close</span></button>
    </div>
    <div class="bd-draft-tools">
      <label class="bd-draft-search"><span class="mi" aria-hidden="true">search</span><input type="search" id="nidDraftSearch" placeholder="নাম দিয়ে খুঁজুন" autocomplete="off" aria-label="খসড়া খুঁজুন"></label>
      <button type="button" class="btn btn-main btn-sm" id="nidDraftNew"><span class="mi" aria-hidden="true">add</span>নতুন খসড়া</button>
    </div>
    <div class="bd-draft-list" id="nidDraftList" aria-live="polite"></div>
    <div class="bd-draft-foot">
      <span class="bd-draft-foot-note">খসড়ার মেয়াদ তৈরির পর ৩ দিন · ছবি ও স্বাক্ষরসহ সংরক্ষিত থাকে</span>
    </div>
  </div>
</div>
<div class="toast" id="nidToast" role="status" aria-live="polite"></div>
<style>
.nid-draft-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 14px}
.nid-draft-note{font-size:13px;font-weight:600;color:#3d4659}
.nid-draft-bar .btn[disabled]{opacity:.6;pointer-events:none}
</style>

<!-- In-page error popup (same pattern as the BDRIS/generator forms):
     failures float over the form — the page never navigates away
     and no entered data is lost. -->
<div class="err-pop-overlay" id="nidErrPop" hidden>
    <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="nidErrPopMsg">
        <span class="err-pop-icon" aria-hidden="true"><span class="mi">error</span></span>
        <p class="err-pop-msg" id="nidErrPopMsg"></p>
        <button type="button" class="btn btn-main err-pop-btn" id="nidErrPopBtn">ঠিক আছে</button>
    </div>
</div>

<script>
/* Shell behaviour — same IIFE the BDRIS Tools pages run. */
(function () {
  var sidebar = document.getElementById('btSidebar');
  var scrim = document.getElementById('btScrim');
  var menuBtn = document.getElementById('btMenuBtn');
  function setDrawer(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('is-open', open);
    if (scrim) scrim.hidden = !open;
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (menuBtn) menuBtn.addEventListener('click', function () {
    setDrawer(!sidebar.classList.contains('is-open'));
  });
  if (scrim) scrim.addEventListener('click', function () { setDrawer(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setDrawer(false);
  });

  function setRail(on) {
    document.documentElement.classList.toggle('bt-rail', on);
    try { localStorage.setItem('bdris-tools-rail', on ? '1' : '0'); } catch (e) {}
    var rb = document.getElementById('btRailBtn');
    if (rb) rb.setAttribute('aria-pressed', on ? 'true' : 'false');
    var cb = document.getElementById('btCollapse');
    if (cb) cb.innerHTML = '<span class="mi" aria-hidden="true">' + (on ? 'chevron_right' : 'chevron_left') + '</span>';
  }
  var railBtn = document.getElementById('btRailBtn');
  if (railBtn) railBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  var collapseBtn = document.getElementById('btCollapse');
  if (collapseBtn) collapseBtn.addEventListener('click', function () {
    setRail(!document.documentElement.classList.contains('bt-rail'));
  });
  if (document.documentElement.classList.contains('bt-rail')) setRail(true);

  /* Sidebar menu filter (same behaviour as the panel layouts). */
  var search = document.getElementById('btNavSearch');
  if (search) {
    var links = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-link'));
    var labels = Array.prototype.slice.call(document.querySelectorAll('.bt-nav .bt-side-label'));
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      links.forEach(function (a) {
        a.style.display = q === '' || a.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
      labels.forEach(function (p) { p.style.display = q === '' ? '' : 'none'; });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === '/' && !/^(input|textarea|select)$/i.test((e.target && e.target.tagName) || '')) {
        e.preventDefault();
        search.focus();
      }
    });
  }
})();
</script>

<script>
(function () {
    'use strict';

    /* ── Error popup ── */
    var pop = document.getElementById('nidErrPop');
    var popMsg = document.getElementById('nidErrPopMsg');
    var popBtn = document.getElementById('nidErrPopBtn');
    var popOnClose = null;
    function showError(msg, onClose) {
        if (!pop || !popMsg || !popBtn) return;
        popMsg.textContent = msg;
        popOnClose = typeof onClose === 'function' ? onClose : null;
        pop.hidden = false;
        popBtn.focus();
    }
    function hideError() {
        if (!pop) return;
        pop.hidden = true;
        var cb = popOnClose;
        popOnClose = null;
        if (cb) cb();
    }
    if (popBtn) popBtn.addEventListener('click', hideError);
    if (pop) pop.addEventListener('click', function (e) { if (e.target === pop) hideError(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && pop && !pop.hidden) hideError();
    });

    /* Server-rendered error (e.g. expired result link): popup it,
       keeping the inline box only as the no-JS fallback. */
    var serverErr = document.getElementById('nidServerError');
    if (serverErr) {
        var serverMsg = serverErr.textContent.trim();
        serverErr.remove();
        if (serverMsg) showError(serverMsg);
    }

    /* ── Relation placeholder sync ── */
    var relInput = document.getElementById('relationNameInput');
    var seg = document.getElementById('relationSeg');
    if (seg && relInput) {
        seg.addEventListener('change', function (ev) {
            var v = ev.target && ev.target.value;
            if (v === 'husband') relInput.placeholder = 'স্বামীর নাম';
            else if (v === 'father') relInput.placeholder = 'পিতার নাম';
            seg.classList.remove('is-invalid');
        });
    }

    /* ── File uploads: preview + drag/drop + clear, no alert() ── */
    function note(card, msg) {
        var name = card.querySelector('.nid-upload-name');
        if (name) {
            name.textContent = msg;
            name.classList.add('is-err');
            setTimeout(function () { name.classList.remove('is-err'); }, 3000);
        }
    }
    function setupUpload(inputId, previewId, nameId, clearId, emptyText) {
        var input = document.getElementById(inputId);
        var preview = document.getElementById(previewId);
        var nameEl = document.getElementById(nameId);
        var clearBtn = document.getElementById(clearId);
        if (!input || !preview || !nameEl || !clearBtn) return;
        var card = input.closest('[data-upload]');
        var placeholder = preview.innerHTML;

        function showFile(file, displayName) {
            nameEl.textContent = displayName;
            nameEl.classList.remove('is-err');
            card.classList.add('has-file');
            card.classList.remove('is-invalid');
            clearBtn.hidden = false;
            var reader = new FileReader();
            reader.onload = function (e) {
                preview.innerHTML = '';
                var img = document.createElement('img');
                img.src = e.target.result;
                img.alt = 'Selected image preview';
                preview.appendChild(img);
            };
            reader.readAsDataURL(file);
        }
        function resetFile() {
            input.value = '';
            preview.innerHTML = placeholder;
            nameEl.textContent = emptyText;
            nameEl.classList.remove('is-err');
            card.classList.remove('has-file');
            clearBtn.hidden = true;
        }
        function compressFile(file, done) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                var max = 1600;
                var w = img.naturalWidth || img.width;
                var h = img.naturalHeight || img.height;
                var scale = Math.min(1, max / Math.max(w, h));
                w = Math.max(1, Math.round(w * scale));
                h = Math.max(1, Math.round(h * scale));
                var canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);
                URL.revokeObjectURL(url);
                canvas.toBlob(function (blob) {
                    if (!blob) { done(null); return; }
                    var name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                    try {
                        done(new File([blob], name, { type: 'image/jpeg' }));
                    } catch (err) {
                        done(null);
                    }
                }, 'image/jpeg', 0.85);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                done(null);
            };
            img.src = url;
        }
        function setFile(file) {
            if (!file) return;
            if (!/^image\/(jpeg|png|jpg)$/i.test(file.type || '')) {
                resetFile();
                note(card, 'শুধু JPG বা PNG ছবি দিন');
                return;
            }
            if (file.size <= 2 * 1024 * 1024) {
                showFile(file, file.name);
                return;
            }
            // Phone photos are often 3–10MB. Shrink locally so the POST
            // stays under the server limit instead of silently failing.
            compressFile(file, function (small) {
                if (small && small.size <= 2 * 1024 * 1024) {
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(small);
                        input.files = dt.files;
                    } catch (err) {
                        resetFile();
                        note(card, 'ছবিটি ২MB-এর বেশি — ছোট ছবি বেছে নিন');
                        return;
                    }
                    showFile(small, file.name);
                } else {
                    resetFile();
                    note(card, 'ছবিটি ২MB-এর বেশি — ছোট ছবি বেছে নিন');
                }
            });
        }
        input.addEventListener('change', function () {
            if (input.files && input.files[0]) setFile(input.files[0]);
        });
        ['dragenter', 'dragover'].forEach(function (ev) {
            card.addEventListener(ev, function (e) {
                e.preventDefault();
                card.classList.add('is-drag');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            card.addEventListener(ev, function (e) {
                e.preventDefault();
                card.classList.remove('is-drag');
            });
        });
        card.addEventListener('drop', function (e) {
            var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (f) {
                try { input.files = e.dataTransfer.files; } catch (err) {}
                setFile(f);
            }
        });
        clearBtn.addEventListener('click', function () {
            resetFile();
            input.focus();
        });
    }
    setupUpload('photoInput', 'photoPreview', 'photoName', 'photoClearBtn', 'কোনো ফাইল বাছা হয়নি');
    setupUpload('signatureInput', 'signaturePreview', 'signatureName', 'signatureClearBtn', 'কোনো ফাইল বাছা হয়নি');

    /* ── Field-error marking ── */
    var nidForm = document.getElementById('nidForm');
    function markInvalid(el, bad) {
        if (!el) return;
        el.classList.toggle('invalid', !!bad);
        if (bad) el.setAttribute('aria-invalid', 'true');
        else el.removeAttribute('aria-invalid');
    }
    function focusField(el) {
        if (!el) return;
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        setTimeout(function () { el.focus({ preventScroll: true }); }, 60);
    }
    if (nidForm) {
        nidForm.addEventListener('input', function (e) {
            if (e.target && e.target.classList) markInvalid(e.target, false);
        });
    }

    /* Client-side required check: highlight every empty required
       field, popup once, then scroll/focus the first one. */
    function validateRequired() {
        var firstBad = null;
        var seenRadio = {};
        var required = nidForm.querySelectorAll('[required]');
        required.forEach(function (el) {
            if (el.type === 'radio') {
                if (seenRadio[el.name]) return;
                seenRadio[el.name] = true;
                var checked = nidForm.querySelector('input[name="' + el.name + '"]:checked');
                var segEl = document.getElementById('relationSeg');
                if (!checked) {
                    if (segEl) segEl.classList.add('is-invalid');
                    if (!firstBad) firstBad = el;
                } else if (segEl) {
                    segEl.classList.remove('is-invalid');
                }
                return;
            }
            var bad = !el.value || el.value.trim() === '';
            markInvalid(el, bad);
            if (bad && !firstBad) firstBad = el;
        });
        return firstBad;
    }

    /* ── Ajax submit: spinner + double-submit lock, popup errors,
       entered data never lost. On success the server has charged
       exactly once and returns a one-session result link; the
       card page itself is the untouched official output. ── */
    var submitBtn = document.getElementById('nidSubmit');
    var submitLabel = document.getElementById('nidSubmitLabel');
    var overlay = document.getElementById('loadingOverlay');
    var busy = false;

    function setBusy(on) {
        busy = on;
        if (submitBtn) {
            submitBtn.disabled = on;
            submitBtn.classList.toggle('btn-busy', on);
        }
        if (submitLabel) submitLabel.textContent = on ? 'কার্ড তৈরি হচ্ছে…' : 'কার্ড তৈরি করুন';
        if (overlay) overlay.style.display = on ? 'flex' : 'none';
    }
    function adoptCsrf(tok) {
        if (!tok) return;
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', tok);
        nidForm.querySelectorAll('input[name="csrf_token"]').forEach(function (f) { f.value = tok; });
    }
    function newIdem() {
        var idem = document.getElementById('nidIdem');
        if (!idem) return;
        var bytes = new Uint8Array(16);
        if (window.crypto && crypto.getRandomValues) crypto.getRandomValues(bytes);
        else for (var i = 0; i < 16; i++) bytes[i] = Math.floor(Math.random() * 256);
        idem.value = Array.prototype.map.call(bytes, function (b) {
            return ('0' + b.toString(16)).slice(-2);
        }).join('');
    }
    function fieldEl(name) {
        if (name === 'photo') return document.getElementById('photoCard');
        if (name === 'signature') return document.getElementById('signatureCard');
        return null;
    }

    if (nidForm && submitBtn) {
        nidForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (busy) return;
            var firstBad = validateRequired();
            if (firstBad) {
                showError('লাল চিহ্নিত ঘরগুলো পূরণ করুন।', function () { focusField(firstBad); });
                return;
            }
            setBusy(true);
            var data = new FormData(nidForm);
            data.append('submit', 'Submit');
            fetch(window.location.pathname, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (resp) {
                adoptCsrf(resp.headers.get('X-CSRF-Token'));
                return resp.json().catch(function () { return null; });
            }).then(function (json) {
                if (json && json.ok && json.redirect) {
                    window.location.assign(json.redirect);
                    return; /* stay busy/overlay until navigation */
                }
                setBusy(false);
                if (json && json.csrf_token) adoptCsrf(json.csrf_token);
                if (json && json.error) {
                    /* Server answered and did not charge: next try is a
                       new attempt, so mint a fresh idempotency key. */
                    newIdem();
                    var card = fieldEl(json.field);
                    if (card) card.classList.add('is-invalid');
                    showError(json.error, function () {
                        if (card) {
                            card.scrollIntoView({ block: 'center', behavior: 'smooth' });
                            var inp = card.querySelector('input[type="file"]');
                            if (inp) setTimeout(function () { inp.focus({ preventScroll: true }); }, 60);
                        }
                    });
                } else {
                    /* Non-JSON reply (e.g. session expired → login page):
                       outcome unknown, keep the idempotency key so a
                       retry cannot double-charge. */
                    showError('সার্ভার থেকে সঠিক উত্তর আসেনি — লগইন সেশন শেষ হয়ে থাকতে পারে। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
                }
            }).catch(function () {
                /* Network failure: the request may still have reached
                   the server, so keep idem + CSRF as-is — the retry is
                   de-duplicated server-side and cannot double-charge. */
                setBusy(false);
                showError('সংযোগ করা যায়নি — ইন্টারনেট দেখে আবার চেষ্টা করুন। আবার জমা দিলে দ্বিগুণ চার্জ হবে না।');
            });
        });
    }
})();
</script>
<script>
/* ── NID drafts: save / list / load / delete, all Ajax ── */
(function () {
    'use strict';
    var form = document.getElementById('nidForm');
    if (!form) return;
    var FIELDS = ['name_bn','name_en','nid','pin','dob','blood','relation','relation_name','mother','birth','card_date','address'];
    var currentId = 0, currentTs = 0, drafts = [];
    var cleared = { photo: false, signature: false };
    var BN = '০১২৩৪৫৬৭৮৯';
    function bn(v) { return String(v).replace(/\d/g, function (d) { return BN.charAt(Number(d)); }); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    var toastEl = document.getElementById('nidToast'), toastTimer = 0;
    function toast(msg, bad) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.toggle('bad', !!bad);
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.classList.remove('show'); }, 3600);
    }
    function csrf() {
        var f = form.querySelector('input[name="csrf_token"]');
        return f ? f.value : '';
    }
    function adopt(tok) {
        if (!tok) return;
        form.querySelectorAll('input[name="csrf_token"]').forEach(function (f) { f.value = tok; });
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', tok);
    }
    function api(action, data) {
        var fd = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData)) Object.keys(data || {}).forEach(function (k) { fd.set(k, data[k]); });
        fd.set('csrf_token', csrf());
        return fetch(window.location.pathname + '?draft_action=' + encodeURIComponent(action), {
            method: 'POST', body: fd, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) { return r.json().catch(function () { return null; }); })
          .then(function (j) { if (j && j.csrf_token) adopt(j.csrf_token); return j; });
    }
    function note(msg) {
        var el = document.getElementById('nidDraftNote');
        if (el) el.textContent = msg || '';
    }
    function collect() {
        var out = {}, has = false;
        FIELDS.forEach(function (name) {
            var el = form.querySelector('[name="' + name + '"]:checked') || form.querySelector('[name="' + name + '"]');
            var v = el ? String(el.value || '').trim() : '';
            out[name] = v;
            if (v !== '') has = true;
        });
        return { fields: out, has: has };
    }
    function setPreview(slot, url, label) {
        var prev = document.getElementById(slot + 'Preview');
        var nameEl = document.getElementById(slot + 'Name');
        var clearBtn = document.getElementById(slot + 'ClearBtn');
        if (prev) prev.innerHTML = '<img src="' + url + '" alt="">';
        if (nameEl) nameEl.textContent = label;
        if (clearBtn) clearBtn.hidden = false;
    }
    function resetPreview(slot) {
        var prev = document.getElementById(slot + 'Preview');
        var nameEl = document.getElementById(slot + 'Name');
        var clearBtn = document.getElementById(slot + 'ClearBtn');
        var input = document.getElementById(slot + 'Input');
        if (input) input.value = '';
        if (prev) prev.innerHTML = '<span class="mi" aria-hidden="true">' + (slot === 'photo' ? 'image' : 'draw') + '</span><span>' + (slot === 'photo' ? 'ছবির প্রিভিউ' : 'স্বাক্ষরের প্রিভিউ') + '</span>';
        if (nameEl) nameEl.textContent = 'কোনো ফাইল বাছা হয়নি';
        if (clearBtn) clearBtn.hidden = true;
    }
    ['photo', 'signature'].forEach(function (slot) {
        var clearBtn = document.getElementById(slot + 'ClearBtn');
        if (clearBtn) clearBtn.addEventListener('click', function () { cleared[slot] = true; });
        var input = document.getElementById(slot + 'Input');
        if (input) input.addEventListener('change', function () { if (input.files && input.files[0]) cleared[slot] = false; });
    });
    function applyDraft(d) {
        var f = d.fields || {};
        FIELDS.forEach(function (name) {
            if (name === 'relation') {
                form.querySelectorAll('input[name="relation"]').forEach(function (r) { r.checked = r.value === (f.relation || ''); });
                return;
            }
            var el = form.querySelector('[name="' + name + '"]');
            if (el) el.value = f[name] || '';
        });
        currentId = Number(d.id) || 0;
        currentTs = Number(d.updated_ts) || 0;
        document.getElementById('nidDraftId').value = currentId ? String(currentId) : '';
        cleared = { photo: false, signature: false };
        if (d.has_photo) setPreview('photo', window.location.pathname + '?draft_action=file&id=' + currentId + '&slot=photo', 'খসড়া থেকে ছবি');
        else resetPreview('photo');
        if (d.has_signature) setPreview('signature', window.location.pathname + '?draft_action=file&id=' + currentId + '&slot=signature', 'খসড়া থেকে স্বাক্ষর');
        else resetPreview('signature');
        note('খসড়া খোলা হয়েছে: ' + (d.title || 'নামহীন'));
    }
    function paintCount() {
        var el = document.getElementById('nidDraftCount');
        if (el) el.textContent = drafts.length ? '(' + bn(drafts.length) + ')' : '';
    }
    function stamp(ts) {
        if (!ts) return '—';
        try { return new Date(ts * 1000).toLocaleString('bn-BD', { dateStyle: 'short', timeStyle: 'short' }); }
        catch (e) { return new Date(ts * 1000).toLocaleString(); }
    }
    function renderList() {
        var box = document.getElementById('nidDraftList');
        var q = (document.getElementById('nidDraftSearch').value || '').trim().toLowerCase();
        var rows = drafts.filter(function (d) { return !q || (d.title || '').toLowerCase().indexOf(q) !== -1; });
        if (!rows.length) {
            box.innerHTML = '<div class="bd-draft-empty">' + (drafts.length ? 'খোঁজার সঙ্গে মিলে এমন খসড়া নেই।' : 'এখনো কোনো খসড়া নেই। ফর্ম পূরণ করে “খসড়া সংরক্ষণ” চাপুন।') + '</div>';
            return;
        }
        box.innerHTML = rows.map(function (d) {
            var meta = [];
            if (d.dob) meta.push('জন্ম তারিখ: ' + esc(d.dob));
            meta.push('শেষ সেভ: ' + esc(stamp(d.updated_ts)));
            meta.push('<span class="bd-draft-days' + (d.warn ? ' is-warn' : '') + '">মেয়াদ বাকি ' + bn(Math.max(0, d.hours_left || 0)) + ' ঘণ্টা</span>');
            return '<div class="bd-draft-card"><div class="bd-draft-main"><div class="bd-draft-name">'
                + '<span class="bd-draft-kind">এনআইডি</span>' + esc(d.title || 'নামহীন খসড়া')
                + '</div><div class="bd-draft-meta">' + meta.join(' · ') + '</div></div>'
                + '<div class="bd-draft-actions">'
                + '<button type="button" class="btn btn-main btn-sm" data-nid-open="' + d.id + '"><span class="mi" aria-hidden="true">folder_open</span>খুলুন</button>'
                + '<button type="button" class="btn btn-ghost btn-sm" data-nid-delete="' + d.id + '"><span class="mi" aria-hidden="true">delete</span>মুছুন</button>'
                + '</div></div>';
        }).join('');
        box.querySelectorAll('[data-nid-open]').forEach(function (b) {
            b.addEventListener('click', function () { openDraft(Number(b.getAttribute('data-nid-open')), b); });
        });
        box.querySelectorAll('[data-nid-delete]').forEach(function (b) {
            b.addEventListener('click', function () { deleteDraft(Number(b.getAttribute('data-nid-delete')), b); });
        });
    }
    function loadList() {
        return api('list', {}).then(function (j) {
            if (j && j.ok) { drafts = j.drafts || []; paintCount(); renderList(); }
            return j;
        }).catch(function () { return null; });
    }
    function openDraft(id, btn) {
        if (btn) { btn.disabled = true; btn.classList.add('btn-busy'); }
        api('get', { id: String(id) }).then(function (j) {
            if (btn) { btn.disabled = false; btn.classList.remove('btn-busy'); }
            if (j && j.ok && j.draft) {
                applyDraft(j.draft);
                document.getElementById('nidDraftModal').hidden = true;
                toast('খসড়া খোলা হয়েছে');
                form.scrollIntoView({ block: 'start', behavior: 'smooth' });
            } else toast((j && j.message) || 'খসড়া খোলা যায়নি', true);
        }).catch(function () {
            if (btn) { btn.disabled = false; btn.classList.remove('btn-busy'); }
            toast('সংযোগ করা যায়নি — আবার চেষ্টা করুন', true);
        });
    }
    function deleteDraft(id, btn) {
        if (btn) { btn.disabled = true; btn.classList.add('btn-busy'); }
        api('delete', { id: String(id) }).then(function (j) {
            if (j && j.ok) {
                drafts = drafts.filter(function (d) { return d.id !== id; });
                if (currentId === id) { currentId = 0; currentTs = 0; document.getElementById('nidDraftId').value = ''; note(''); }
                paintCount(); renderList(); toast('খসড়া মুছে ফেলা হয়েছে');
            } else {
                if (btn) { btn.disabled = false; btn.classList.remove('btn-busy'); }
                toast((j && j.message) || 'খসড়া মোছা যায়নি', true);
            }
        }).catch(function () {
            if (btn) { btn.disabled = false; btn.classList.remove('btn-busy'); }
            toast('সংযোগ করা যায়নি — আবার চেষ্টা করুন', true);
        });
    }
    var saveBtn = document.getElementById('nidDraftSaveBtn');
    saveBtn.addEventListener('click', function () {
        var data = collect();
        var photoInput = document.getElementById('photoInput');
        var sigInput = document.getElementById('signatureInput');
        var hasFile = (photoInput.files && photoInput.files[0]) || (sigInput.files && sigInput.files[0]);
        if (!data.has && !hasFile && !currentId) { toast('আগে কিছু তথ্য বা ছবি দিন, তারপর খসড়া সংরক্ষণ করুন', true); return; }
        var fd = new FormData();
        fd.set('id', String(currentId));
        fd.set('base_ts', String(currentTs));
        fd.set('fields', JSON.stringify(data.fields));
        if (photoInput.files && photoInput.files[0]) fd.set('photo', photoInput.files[0]);
        else if (cleared.photo) fd.set('photo_clear', '1');
        if (sigInput.files && sigInput.files[0]) fd.set('signature', sigInput.files[0]);
        else if (cleared.signature) fd.set('signature_clear', '1');
        saveBtn.disabled = true; saveBtn.classList.add('btn-busy');
        note('সংরক্ষণ হচ্ছে…');
        api('save', fd).then(function (j) {
            saveBtn.disabled = false; saveBtn.classList.remove('btn-busy');
            if (j && j.draft) {
                currentId = Number(j.draft.id) || currentId;
                currentTs = Number(j.draft.updated_ts) || currentTs;
                document.getElementById('nidDraftId').value = String(currentId);
                cleared = { photo: false, signature: false };
                loadList();
            }
            if (j && j.ok) { note('খসড়া সংরক্ষিত হয়েছে'); toast('খসড়া সংরক্ষিত হয়েছে'); }
            else { note(''); toast((j && j.message) || 'খসড়া সংরক্ষণ করা যায়নি', true); }
        }).catch(function () {
            saveBtn.disabled = false; saveBtn.classList.remove('btn-busy');
            note(''); toast('সংযোগ করা যায়নি — আবার চেষ্টা করুন', true);
        });
    });
    document.getElementById('nidDraftListBtn').addEventListener('click', function () {
        document.getElementById('nidDraftModal').hidden = false;
        document.getElementById('nidDraftList').innerHTML = '<div class="bd-draft-loading"><span class="bd-spinner" aria-hidden="true"></span>খসড়া লোড হচ্ছে…</div>';
        loadList().then(function (j) {
            if (!j || !j.ok) document.getElementById('nidDraftList').innerHTML = '<div class="bd-draft-empty">খসড়া লোড করা যায়নি। আবার চেষ্টা করুন।</div>';
        });
    });
    document.getElementById('nidDraftClose').addEventListener('click', function () {
        document.getElementById('nidDraftModal').hidden = true;
    });
    document.getElementById('nidDraftSearch').addEventListener('input', renderList);
    document.getElementById('nidDraftNew').addEventListener('click', function () {
        currentId = 0; currentTs = 0;
        document.getElementById('nidDraftId').value = '';
        FIELDS.forEach(function (name) {
            if (name === 'relation') {
                form.querySelectorAll('input[name="relation"]').forEach(function (r) { r.checked = false; });
                return;
            }
            var el = form.querySelector('[name="' + name + '"]');
            if (el) el.value = '';
        });
        resetPreview('photo'); resetPreview('signature');
        cleared = { photo: false, signature: false };
        note('');
        document.getElementById('nidDraftModal').hidden = true;
        toast('নতুন খসড়া — ফর্ম পূরণ করে সংরক্ষণ করুন');
    });
    loadList();
    var openId = Number(new URLSearchParams(window.location.search).get('draft')) || 0;
    if (openId > 0) openDraft(openId, null);
})();
</script>

<?php if (!is_admin()): ?>
<div class="nid-adblock-wall" id="adblockWall">
  <div>
    <h2>বিজ্ঞাপন ব্লকার বন্ধ করুন</h2>
    <p>এই পেজ ব্যবহার করতে বিজ্ঞাপন ব্লকার বা Brave Shields বন্ধ করুন, তারপর রিফ্রেশ করুন।</p>
    <button type="button" onclick="location.reload()">রিফ্রেশ</button>
  </div>
</div>
<script>
setTimeout(function(){
  var slots=document.querySelectorAll('.repdoc-ad-slot');
  var blocked = slots.length > 0;
  slots.forEach(function(s){
    if(!s) return;
    var real = Array.prototype.filter.call(s.children, function(c){ return c.tagName !== 'SCRIPT' && c.tagName !== 'NOSCRIPT'; });
    if(real.length > 0 && s.offsetHeight > 10){ blocked = false; }
  });
  if(blocked){
    var w=document.getElementById('adblockWall');
    if(w){ w.style.display='flex'; }
    document.body.style.overflow='hidden';
  }
}, 6000);
</script>
<?php endif; ?>

</body>
</html>
<?php } else {
    $nid_digits = preg_replace('/[^0-9]/', '', (string) ($_POST['nid'] ?? ''));
    $pdf_basename = 'NID-Card' . ($nid_digits !== '' ? '-' . $nid_digits : '') . '.pdf';
    $pdf_basename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $pdf_basename) ?: 'NID-Card.pdf';
    $pdf_basename_json = json_encode($pdf_basename, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
?>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex">
        <title>nid-<?= e(isset($_POST['nid']) ? (string) $_POST['nid'] : '') ?></title>
        <link href="https://sonnetdp.github.io/nikosh/css/nikosh.css" rel="stylesheet" type="text/css">
        <link href="https://fonts.maateen.me/kalpurush/font.css" rel="stylesheet">
        <link href="assets/css/bootstrap.min.css" rel="stylesheet">
        <script src="assets/JavaScript/popper.min.js"></script>
        <script src="assets/JavaScript/bootstrap.min.js"></script>
        <script src="assets/JavaScript/jquery-1.11.1.min.js"></script>
        <link rel="stylesheet" href="assets/css/nidxnx.css" data-n-g="" />
        <style>
            body { margin: 0; background: #F4F7FC; color: #12233F; font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans Bengali", sans-serif; }
            .nid-result-shell { max-width: 760px; margin: 0 auto; padding: 20px 16px 48px; }
            .nid-result-bar { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
            .nid-result-title { margin: 0; font-size: 17px; font-weight: 700; letter-spacing: -.01em; }
            .nid-result-actions { display: flex; gap: 8px; flex-wrap: wrap; }
            .nid-result-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 10px 16px; border-radius: 10px; border: 1.5px solid #CBD5E1; background: #FFFFFF; color: #12233F; font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; }
            .nid-result-btn:hover { border-color: #0B57D0; }
            .nid-result-btn.is-primary { background: #0B57D0; border-color: #0B57D0; color: #FFFFFF; }
            .nid-result-btn.is-primary:hover { background: #093B9C; border-color: #093B9C; }
            .nid-result-btn[aria-disabled="true"] { opacity: .6; pointer-events: none; }
            .nid-result-preview { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; padding: 12px; box-shadow: 0 8px 24px rgba(15, 23, 42, .08); }
            .nid-result-preview img { display: block; width: 100%; height: auto; border-radius: 8px; }
            .nid-result-hint { margin: 12px 2px 0; font-size: 13px; line-height: 1.6; color: #66758C; }
            #__next {
                position: absolute !important;
                top: 0 !important;
                left: -20000px !important;
                width: 720px !important;
                background: #ffffff;
            }

            @media print {
                @page {
                    margin: 0;
                }
                #__next {
                    position: static !important;
                    left: auto !important;
                    width: auto !important;
                }
            }
            @font-face {
                font-family: 'NID Arial';
                src: url('../smartnid/fonts/arial.ttf') format('truetype');
                font-weight: 400;
                font-style: normal;
                font-display: block;
            }
            #nid_wrapper {
                position: relative;
                display: flex;
                align-items: flex-start;
                gap: 8.5067px;
                width: 655.1733px;
                height: 205.2533px;
                margin: 0 auto;
                background: #ffffff;
            }
            #nid_wrapper, #nid_wrapper * { box-sizing: border-box; }
            #nid_wrapper .nid-card {
                position: relative;
                flex: 0 0 auto;
                width: 323.3333px;
                height: 205.2533px;
                overflow: hidden;
                background: #ffffff;
            }
            #nid_wrapper .nid-frame {
                position: absolute;
                left: 0; top: 0; right: 0; bottom: 0;
                border: 1.3333px solid #000;
                z-index: 4;
                pointer-events: none;
            }
            #nid_wrapper .nid-run {
                position: absolute;
                margin: 0;
                padding: 0;
                border: 0;
                line-height: 1;
                white-space: nowrap;
                font-weight: 400;
                font-style: normal;
                color: #000;
                z-index: 2;
            }
            #nid_wrapper .nid-en { font-family: 'NID Arial', Arial, Helvetica, sans-serif; }
            #nid_wrapper .nid-run.nid-addr {
                width: 273.05px;
                white-space: normal;
                overflow-wrap: break-word;
                line-height: 11px;
            }
            #nid_wrapper .nid-divider {
                position: absolute;
                left: 1.3333px;
                right: 1.3333px;
                height: 1.3333px;
                background: #000;
                z-index: 1;
            }
            #nid_wrapper .nid-logo {
                position: absolute;
                left: 6px; top: 9.3333px;
                width: 37.3333px; height: 36.84px;
                z-index: 2;
            }
            #nid_wrapper .nid-photo {
                position: absolute;
                left: 8px; top: 70.6667px;
                width: 60px; height: 80px;
                z-index: 2;
            }
            #nid_wrapper .nid-signbox {
                position: absolute;
                left: 8.5067px; top: 153.3333px;
                width: 61.3333px; height: 15.4933px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 2;
            }
            #nid_wrapper .nid-signbox img {
                display: block;
                width: 100%;
                height: 100%;
                object-fit: fill;
            }
            #nid_wrapper .nid-watermark {
                position: absolute;
                left: 74.88px; top: 64px;
                width: 247.12px; height: 135.92px;
                z-index: 0;
                pointer-events: none;
            }
            #nid_wrapper .nid-stamp {
                position: absolute;
                left: 291.1867px; top: 91.3733px;
                width: 30.8133px; height: 11.6667px;
                background: #000;
                z-index: 2;
            }
            #nid_wrapper .nid-stamp-text { z-index: 3; }
            #nid_wrapper .nid-adminsig {
                position: absolute;
                left: 27.5733px; top: 107.2667px;
                width: 77.3333px; height: 28.6667px;
                z-index: 2;
            }
            #nid_wrapper .nid-barcode {
                position: absolute;
                left: 9.3333px; top: 156px;
                width: 308.8667px; height: 38.6667px;
                overflow: hidden;
                z-index: 2;
            }
            #nid_wrapper .nid-barcode canvas {
                display: block !important;
                width: 100% !important;
                height: 100% !important;
                image-rendering: -webkit-optimize-contrast;
                image-rendering: crisp-edges;
            }
        </style>
        <script>
            window.onload = function() {
                <?php $nid_hub3 = '<pin>' . (isset($_POST['pin']) ? (string) $_POST['pin'] : '') . '</pin><n>' . (isset($_POST['name_en']) ? (string) $_POST['name_en'] : '') . '</n><DOB>' . (isset($_POST['dob']) ? (string) $_POST['dob'] : '') . '</DOB><FP></FP><F>Right Index</F><TYPE>A</TYPE><V>2.0</V><ds>302c0214103fc01240542ed736c0b48858c1c03d80006215021416e73728de9618fedcd368c88d8f3a2e72096d</ds>'; ?>
                var hub3_code = <?php echo json_encode($nid_hub3, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;

                PDF417.init(hub3_code);

                var barcode = PDF417.getBarcodeArray();

                // block sizes (width and height) in pixels
                var bw = 2;
                var bh = 2;

                // create canvas element based on number of columns and rows in barcode
                var canvas = document.createElement('canvas');
                canvas.width = bw * barcode['num_cols'];
                canvas.height = bh * barcode['num_rows'];
                
                // Clear the barcode container before appending
                var barcodeContainer = document.getElementById('barcode');
                while (barcodeContainer.firstChild) {
                    barcodeContainer.removeChild(barcodeContainer.firstChild);
                }
                
                barcodeContainer.appendChild(canvas);

                var ctx = canvas.getContext('2d');
                // Make sure the rendering context is properly scaled
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                // graph barcode elements
                var y = 0;
                // for each row
                for (var r = 0; r < barcode['num_rows']; ++r) {
                    var x = 0;
                    // for each column
                    for (var c = 0; c < barcode['num_cols']; ++c) {
                        if (barcode['bcode'][r][c] == 1) {
                            ctx.fillRect(x, y, bw, bh);
                        }
                        x += bw;
                    }
                    y += bh;
                }

                var h2cBaseline = function (fontFamily, fontSize) {
                    var probe = document.createElement('div');
                    probe.style.cssText = 'visibility:hidden;position:absolute;left:0;top:0;margin:0;padding:0;white-space:nowrap;font-family:' + fontFamily + ';font-size:' + fontSize + 'px';
                    document.body.appendChild(probe);
                    var img = document.createElement('img');
                    img.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
                    img.width = 1;
                    img.height = 1;
                    img.style.cssText = 'margin:0;padding:0;vertical-align:baseline';
                    var span = document.createElement('span');
                    span.style.cssText = 'margin:0;padding:0;font-family:' + fontFamily + ';font-size:' + fontSize + 'px';
                    span.appendChild(document.createTextNode('Hidden Text'));
                    probe.appendChild(span);
                    probe.appendChild(img);
                    var baseline = img.offsetTop - span.offsetTop + 2;
                    document.body.removeChild(probe);
                    return baseline;
                };

                var alignNidText = function () {
                    var wrap = document.getElementById('nid_wrapper');
                    if (!wrap) return;
                    var wrapTop = wrap.getBoundingClientRect().top;
                    var runs = wrap.querySelectorAll('[data-baseline]');
                    for (var i = 0; i < runs.length; i++) {
                        var el = runs[i];
                        var cs = getComputedStyle(el);
                        var baseline = h2cBaseline(cs.fontFamily, parseFloat(cs.fontSize));
                        var range = document.createRange();
                        range.selectNodeContents(el);
                        var rects = range.getClientRects();
                        var rangeTop = rects.length ? rects[0].top : el.getBoundingClientRect().top;
                        var want = wrapTop + parseFloat(el.getAttribute('data-baseline'));
                        var curTop = parseFloat(el.style.top) || 0;
                        el.style.top = (curTop + (want - (rangeTop + baseline))) + 'px';
                    }
                };

                var exportPdf = function () {
                    if (!window.repdocExportPdf) return;
                    repdocExportPdf({
                        target: '#nid_wrapper',
                        filename: <?php echo $pdf_basename_json; ?>,
                        fonts: ['18px Bangla', '18px Kalpurush', '18px arial'],
                        orientation: 'portrait',
                        format: 'letter',
                        fit: 'natural',
                        scale: 3.125,
                        x: 19.35,
                        y: 19.4,
                        imageType: 'PNG',
                        previewTarget: '#nidPreview',
                        onReady: function (url) {
                            var a = document.getElementById('nidDownloadAgain');
                            if (!a) return;
                            a.href = url;
                            a.download = <?php echo $pdf_basename_json; ?>;
                            a.removeAttribute('aria-disabled');
                            a.textContent = 'PDF ডাউনলোড';
                        }
                    });
                };

                var fontsReady = (document.fonts && document.fonts.load)
                    ? Promise.all([
                        document.fonts.load('400 20px Bangla'),
                        document.fonts.load('400 12px "NID Arial"')
                    ])
                    : Promise.resolve();

                fontsReady.then(function () {
                    alignNidText();
                    setTimeout(exportPdf, 100);
                });
            }
        </script>
        <script src="assets/JavaScript/bcmath-min.js" type="text/javascript"></script>
        <script src="assets/JavaScript/pdf417-min.js" type="text/javascript"></script>
    </head>

    <body>
        <div class="nid-result-shell">
            <div class="nid-result-bar">
                <p class="nid-result-title">NID কার্ড</p>
                <div class="nid-result-actions">
                    <a class="nid-result-btn" href="index.php">নতুন কার্ড</a>
                    <a class="nid-result-btn is-primary" href="#" id="nidDownloadAgain" aria-disabled="true">PDF তৈরি হচ্ছে…</a>
                </div>
            </div>
            <div class="nid-result-preview" id="nidPreview">
                <p class="nid-result-hint">কার্ড তৈরি হচ্ছে, অপেক্ষা করুন…</p>
            </div>
            <p class="nid-result-hint">PDF স্বয়ংক্রিয়ভাবে ডাউনলোড হয়। না হলে উপরের “PDF ডাউনলোড” বোতামে চাপুন।</p>
        </div>
        <div id="__next" data-reactroot="">
            <main>
                <div>
                    <main class="w-full overflow-hidden">
                        <div class="container w-full py-12 lg:flex lg:items-start" style="padding-top: 0;">
                            <div class="w-full lg:pl-6">
                                <div class="flex items-center justify-center">
                                    <div class="w-full">
                                        <div id="nid_wrapper">
                                            <div id="nid_front" class="nid-card">
                                                <div class="nid-frame"></div>
                                                <img class="nid-logo" src="assets/Images/logo-emblem.jpg" alt="" />
                                                <div class="nid-run bn" style="left:90.4px;font-size:20px" data-baseline="22.96">গণপ্রজাতন্ত্রী বাংলাদেশ সরকার</div>
                                                <div class="nid-run nid-en" style="left:49.72px;font-size:11.4667px;color:#007700" data-baseline="36.9733">Government of the People's Republic of Bangladesh</div>
                                                <div class="nid-run nid-en" style="left:101.69px;font-size:10px;color:#ff0000" data-baseline="52.68">National ID Card</div>
                                                <div class="nid-run nid-en" style="left:179.264px;font-size:13.3333px" data-baseline="52.68">/</div>
                                                <div class="nid-run bn" style="left:186.64px;font-size:13.3333px" data-baseline="52.68">জাতীয় পরিচয় পত্র</div>
                                                <div class="nid-divider" style="top:62.6667px"></div>
                                                <img class="nid-watermark" src="assets/Images/watermark-flower.png" alt="" />
                                                <img id="userPhoto" class="nid-photo" alt="photo" src="<?php echo e(isset($userPhotoPath) && $userPhotoPath !== '' ? $userPhotoPath : 'default_photo.png'); ?>" />
                                                <div class="nid-signbox"><img id="sign" src="<?php echo e(isset($userSignaturePath) && $userSignaturePath !== '' ? $userSignaturePath : 'default_signature.png'); ?>" alt="sign" /></div>
                                                <div class="nid-run bn" style="left:81.5467px;font-size:16.5333px" data-baseline="83.88">নাম:</div>
                                                <div class="nid-run bn" style="left:121.5733px;font-size:16.5333px;-webkit-text-stroke:0.551px #000" data-baseline="83.88" id="nameBn"><?php echo e(isset($_POST['name_bn']) ? (string) $_POST['name_bn'] : ''); ?></div>
                                                <div class="nid-run nid-en" style="left:81.5467px;font-size:10.6667px" data-baseline="107.7067">Name:</div>
                                                <div class="nid-run nid-en" style="left:121.5733px;font-size:13.7333px;font-kerning:none" data-baseline="108.76" id="nameEn"><?php echo e(isset($_POST['name_en']) ? (string) $_POST['name_en'] : ''); ?></div>
                                                <div class="nid-run bn" style="left:81.5467px;font-size:14px" data-baseline="129.7467" id="fatherOrHusband"><?php if (isset($_POST['relation']) && $_POST['relation'] == 'father') { echo 'পিতা:'; } elseif (isset($_POST['relation']) && $_POST['relation'] == 'husband') { echo 'স্বামী:'; } ?></div>
                                                <div class="nid-run bn" style="left:121.5733px;font-size:14px" data-baseline="129.7467" id="card_father_name"><?php echo e(isset($_POST['relation_name']) ? (string) $_POST['relation_name'] : ''); ?></div>
                                                <div class="nid-run bn" style="left:81.5467px;font-size:14px" data-baseline="151.08">মাতা:</div>
                                                <div class="nid-run bn" style="left:121.5733px;font-size:14px" data-baseline="151.08" id="card_mother_name"><?php echo e(isset($_POST['mother']) ? (string) $_POST['mother'] : ''); ?></div>
                                                <div class="nid-run nid-en" style="left:80.2133px;font-size:12px" data-baseline="170.5333">Date of Birth:</div>
                                                <div class="nid-run nid-en" style="left:153.4933px;font-size:12px;color:#ff0000" data-baseline="170.5333" id="card_date_of_birth"><?php echo e(isset($_POST['dob']) ? (string) $_POST['dob'] : ''); ?></div>
                                                <div class="nid-run nid-en" style="left:80.2133px;font-size:12px" data-baseline="188.6133">ID NO:</div>
                                                <div class="nid-run nid-en" style="left:120.16px;font-size:12px;color:#ff0000;-webkit-text-stroke:0.4px #ff0000" data-baseline="188.6133" id="card_nid_no"><?php echo e(isset($_POST['nid']) ? (string) $_POST['nid'] : ''); ?></div>
                                            </div>
                                            <div id="nid_back" class="nid-card">
                                                <div class="nid-frame"></div>
                                                <div class="nid-run bn" style="left:10.6667px;font-size:11.3333px" data-baseline="14.24">এই কার্ডটি গণপ্রজাতন্ত্রী বাংলাদেশ সরকারের সম্পত্তি। কার্ডটি ব্যবহারকারী ব্যতীত অন্য</div>
                                                <div class="nid-run bn" style="left:10.6667px;font-size:11.3333px" data-baseline="27.5733">কোথাও পাওয়া গেলে নিকটস্থ পোস্ট অফিসে জমা দেবার জন্য অনুরোধ করা হলো।</div>
                                                <div class="nid-divider" style="top:35.3333px"></div>
                                                <div class="nid-run bn" style="left:9.3333px;font-size:11.7333px" data-baseline="47.6933">ঠিকানা:</div>
                                                <div class="nid-run bn nid-addr" style="left:38.6533px;font-size:11.7333px" data-baseline="47.6933" id="card_address"><?php echo e(isset($_POST['address']) ? (string) $_POST['address'] : ''); ?></div>
                                                <div class="nid-divider" style="top:103.3333px"></div>
                                                <div class="nid-run bn" style="left:6.6667px;font-size:11.6px" data-baseline="100.1867">রক্তের গ্রুপ</div>
                                                <div class="nid-run nid-en" style="left:46.3867px;font-size:9.3333px" data-baseline="100.1867">/</div>
                                                <div class="nid-run nid-en" style="left:48.9733px;font-size:9.3333px" data-baseline="100.1867">Blood Group:</div>
                                                <div class="nid-run nid-en" style="left:106.52px;font-size:9.3333px;color:#ff0000;-webkit-text-stroke:0.31px #ff0000" data-baseline="100.1867" id="card_blood"><?php echo e(isset($_POST['blood']) ? (string) $_POST['blood'] : ''); ?></div>
                                                <div class="nid-run bn" style="left:133.68px;font-size:10.6667px" data-baseline="99.8933">জন্মস্থান:</div>
                                                <div class="nid-run bn" style="left:163.1333px;font-size:10.6667px" data-baseline="99.8933" id="card_birth_place"><?php echo e(isset($_POST['birth']) ? (string) $_POST['birth'] : ''); ?></div>
                                                <div class="nid-stamp"></div>
                                                <div class="nid-run bn nid-stamp-text" style="left:291.1867px;font-size:10.6667px;color:#fff" data-baseline="100.56">মুদ্রণ: ০১</div>
                                                <img class="nid-adminsig" src="assets/Images/admin-signature.png" alt="" />
                                                <div class="nid-run bn" style="left:9.3333px;font-size:14px" data-baseline="145.7467">প্রদানকারী কর্তৃপক্ষের স্বাক্ষর</div>
                                                <div class="nid-run bn" style="left:183.7733px;font-size:12px" data-baseline="145.62">প্রদানের তারিখ:</div>
                                                <div class="nid-run bn" style="left:250.3933px;font-size:12px" data-baseline="145.62"><span id="card_date"></span><?php echo e(isset($_POST['card_date']) ? (string) $_POST['card_date'] : ''); ?></div>
                                                <div id="barcode" class="nid-barcode"></div>
                                            </div>
                                        </div>
                                        </div>
                                     </div>
                                  </div>
                               </div>
                            </div>
                     </div>
                  </div>
               </div>
            </main>
            <br /><br /><br /><br /><br /><br /><br />
            <footer></footer>
         </div>
         <div class="Toastify"></div>
         </main>
         </div>
         <script>
            var finalEnlishToBanglaNumber = {
               '0': '০',
               '1': '১',
               '2': '২',
               '3': '৩',
               '4': '৪',
               '5': '৫',
               '6': '৬',
               '7': '৭',
               '8': '৮',
               '9': '৯'
            };
            
            String.prototype.getDigitBanglaFromEnglish = function() {
               var retStr = this;
               for (var x in finalEnlishToBanglaNumber) {
                  retStr = retStr.replace(new RegExp(x, 'g'), finalEnlishToBanglaNumber[x]);
               }
               return retStr;
            };

            var date_number = "";
            var bangla_date_number = date_number.getDigitBanglaFromEnglish();

            document.getElementById("card_date").innerHTML = bangla_date_number;
         </script>
         
      <script src="../../src/assets/js/html2canvas.min.js"></script>
      <script src="../../src/assets/js/jspdf.umd.min.js"></script>
      <script src="../../src/assets/js/pdf-export.js?v=20261110d"></script>
</body>

      </html>
   <?php } ?>