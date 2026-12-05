<?php
declare(strict_types=1);

// Central auth + wallet — same pattern as genaretor/birth (replaces the old
// per-tool auth: ../config/database.php + ../customer/index.php no longer exist).
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_login();
repdoc_security_headers();

$repdocUser    = current_user();
$repdocBalance = user_balance($repdocUser['id']);
$repdocPrice   = tool_price('nid');
$repdocIsAdmin = $repdocUser['role'] === 'admin';

$json = null;
$showFrom = true;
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
            $showFrom = false;
        }
    }
}

if (!$showFrom) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
}
?>

<?php if ($showFrom) { ?>

<!DOCTYPE html>
<html lang="bn">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="জাতীয় পরিচয়পত্র (NID) ফর্ম — তথ্য দিন, প্রিন্ট-রেডি কার্ড তৈরি করুন।">
    <meta name="theme-color" content="#F4F7FC">
    <meta name="robots" content="noindex">
    <title>NID — Repdoc</title>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= e(repdoc_url('public/icon-192.png')) ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(repdoc_url('public/icon-512.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/shell.css?v=2')) ?>">
    <!-- Apply the saved theme before paint so there is no flash of the wrong theme. -->
    <script>
        (function () {
            try {
                if (localStorage.getItem('siteTheme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    <noscript><style>.nid-card { opacity: 1 !important; transform: none !important; }</style></noscript>
    <style>
        /* ── Repdoc NID form — page extras on top of the shared
           tokens.css + shell.css (same header as genaretor/birth).
           MASTER: design-system/repdoc/MASTER.md. */
        :root {
            --on-primary: #FFFFFF;
            --ring: #0B57D0;
            --success-bg: #ECFDF5;
            --success-border: #6EE7B7;
            --success-text: #065F46;
            --error-bg: #FEF2F2;
            --error-border: #FCA5A5;
            --error-text: #991B1B;
            --shadow: 0 1px 2px rgba(15, 23, 42, .06);
            --shadow-hover: 0 8px 24px rgba(15, 23, 42, .10);
        }
        [data-theme="dark"] {
            --on-primary: #071426;
            --ring: #5AA2FF;
            --success-bg: rgba(52, 211, 153, .12);
            --success-border: #065F46;
            --success-text: #A7F3D0;
            --error-bg: rgba(251, 113, 133, .10);
            --error-border: #7F1D1D;
            --error-text: #FECDD3;
            --shadow: 0 1px 2px rgba(0, 0, 0, .4);
            --shadow-hover: 0 8px 24px rgba(0, 0, 0, .5);
        }

        *, *::before, *::after { box-sizing: border-box; }

        body.nid-page {
            margin: 0;
            font-family: var(--font-sans);
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-primary);
            background: var(--bg-base);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* Visible keyboard focus everywhere (shared :focus-visible lives in tokens.css) */
        .nid-page :focus-visible {
            outline: 3px solid var(--ring);
            outline-offset: 2px;
            border-radius: 6px;
        }

        .nid-wrap {
            max-width: 960px;
            margin: 0 auto;
            padding: 32px 20px 64px;
        }
        .nid-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: var(--radius-sm);
            font: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1.5px solid var(--border-color);
            background: var(--bg-surface);
            color: var(--text-primary);
            transition: background var(--transition-fast) ease, border-color var(--transition-fast) ease, transform var(--transition-fast) ease;
        }
        .nid-btn:hover { border-color: var(--primary); }
        .nid-btn svg { width: 18px; height: 18px; flex: none; }
        .nid-btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: var(--on-primary);
        }
        .nid-btn-primary:hover { background: var(--primary-hover); border-color: var(--primary-hover); }

        /* ── Error ── */
        .nid-error {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
            border-radius: var(--radius-md);
            padding: 14px 16px;
            margin: 0 0 24px;
            font-size: 15px;
            font-weight: 500;
        }
        .nid-error a { color: inherit; font-weight: 700; }

        /* ── Cards / sections ── */
        .nid-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow);
            padding: 24px;
            margin-bottom: 24px;
            scroll-margin-top: 84px;
            opacity: 0;
            transform: translateY(16px);
            transition: opacity var(--transition-normal) ease, transform var(--transition-normal) ease, box-shadow var(--transition-normal) ease;
        }
        .nid-card.is-visible { opacity: 1; transform: none; }
        .nid-card:hover { box-shadow: var(--shadow-hover); }
        .nid-card-head {
            margin-bottom: 4px;
        }
        .nid-card h2 { font-size: 19px; font-weight: 700; margin: 0; letter-spacing: -.01em; }
        .nid-card-sub { color: var(--text-muted); font-size: 14px; margin: 4px 0 20px; }

        /* ── Fields ── */
        .nid-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .nid-grid-3 { grid-template-columns: repeat(3, 1fr); }
        .nid-field { display: flex; flex-direction: column; min-width: 0; }
        .nid-field-full { grid-column: 1 / -1; }
        .nid-field label, .nid-field legend {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-primary);
        }
        .nid-field fieldset { border: 0; padding: 0; margin: 0; min-width: 0; }
        .nid-req { color: var(--destructive); font-weight: 700; }
        .nid-field input[type="text"] {
            font: inherit;
            font-size: 16px;
            color: var(--text-primary);
            background: var(--bg-base);
            border: 1.5px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 12px 14px;
            min-height: 48px;
            width: 100%;
            transition: border-color var(--transition-fast) ease, box-shadow var(--transition-fast) ease;
        }
        .nid-field input::placeholder { color: var(--text-muted); opacity: .75; }
        .nid-field input:hover { border-color: var(--text-muted); }
        .nid-field input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        .nid-hint { font-size: 13px; color: var(--text-muted); margin-top: 6px; }

        /* Segmented radios */
        .nid-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .nid-seg-opt span {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 52px;
            padding: 12px;
            border: 1.5px solid var(--border-color);
            border-radius: var(--radius-sm);
            background: var(--bg-base);
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all var(--transition-fast) ease;
        }
        .nid-seg-opt span:hover { border-color: var(--primary); }
        .nid-seg-opt input:checked + span {
            border-color: var(--primary);
            background: var(--primary);
            color: var(--on-primary);
            box-shadow: var(--shadow);
        }
        .nid-seg-opt input:focus-visible + span {
            outline: 3px solid var(--ring);
            outline-offset: 2px;
        }

        /* ── Upload cards ── */
        .nid-upload-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .nid-upload {
            border: 2px dashed var(--border-color);
            border-radius: var(--radius-md);
            background: var(--bg-base);
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-height: 250px;
            transition: border-color var(--transition-fast) ease, box-shadow var(--transition-fast) ease;
        }
        .nid-upload:hover { border-color: var(--primary); }
        .nid-upload.is-drag { border-color: var(--primary); background: var(--primary-light); }
        .nid-upload.has-file { border-style: solid; border-color: var(--primary); }
        .nid-upload-preview {
            flex: 1;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            color: var(--text-muted);
            font-size: 14px;
            overflow: hidden;
            position: relative;
        }
        .nid-upload-preview svg { width: 36px; height: 36px; }
        .nid-upload-preview img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: var(--bg-surface);
        }
        .nid-upload-row { display: flex; gap: 8px; align-items: stretch; }
        .nid-upload-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            background: var(--primary);
            color: var(--on-primary);
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: background var(--transition-fast) ease;
            text-align: center;
        }
        .nid-upload-btn:hover { background: var(--primary-hover); }
        .nid-upload-btn svg { width: 18px; height: 18px; flex: none; }
        .nid-upload-clear {
            flex: none;
            width: 44px;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--border-color);
            background: var(--bg-surface);
            color: var(--text-muted);
            cursor: pointer;
        }
        .nid-upload-clear:hover { color: var(--destructive); border-color: var(--destructive); }
        .nid-upload-clear svg { width: 18px; height: 18px; }
        .nid-upload-name {
            margin: 0;
            font-size: 13px;
            color: var(--text-muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* ── Submit ── */
        .nid-submit-card { text-align: center; }
        .nid-price-note { color: var(--text-muted); font-size: 15px; margin: 0 0 16px; }
        .nid-price-note strong { color: var(--text-primary); }
        .nid-submit {
            width: 100%;
            min-height: 52px;
            font-size: 17px;
            font-weight: 700;
        }
        .nid-submit[disabled] { opacity: .7; cursor: wait; }

        /* ── Footer (tools/bdris-tools standard, Repdoc token mapped) ── */
        .app-footer {
            background: var(--bg-surface);
            border-top: 1px solid var(--border-color);
            padding: 14px 16px;
            margin-top: auto;
        }
        .app-footer-inner { max-width: 960px; margin: 0 auto; }
        .app-footer p { font-size: 13px; color: var(--text-muted); text-align: center; margin: 0; }
        .app-footer a { color: var(--primary); font-weight: 600; }

        .nid-visually-hidden {
            position: absolute !important;
            width: 1px; height: 1px;
            margin: -1px; padding: 0; border: 0;
            clip: rect(0 0 0 0); clip-path: inset(50%);
            overflow: hidden; white-space: nowrap;
        }
        /* Keep radio focusable for keyboard + screen readers */
        .nid-seg-opt input.nid-visually-hidden:focus-visible + span {
            outline: 3px solid var(--ring);
            outline-offset: 2px;
        }

        @media (max-width: 640px) {
            .nid-grid, .nid-grid-3, .nid-upload-grid { grid-template-columns: 1fr; }
            .nid-card { padding: 18px; }
            .nid-wrap { padding: 24px 16px 48px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }
            .nid-card { opacity: 1; transform: none; }
            html { scroll-behavior: auto !important; }
        }
    </style>
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tool-form.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=6')) ?>">
        <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=1')) ?>">
</head>

<body class="nid-page">
    <a class="skip-link" href="#nidForm">ফর্মে যান (Skip to form)</a>

    <!-- Inline SVG sprite: birth header icons (i-*) + NID form icons (nid-i-*). -->
    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <g id="i-sun"><circle cx="12" cy="12" r="4"/><line x1="12" y1="1.5" x2="12" y2="4"/><line x1="12" y1="20" x2="12" y2="22.5"/><line x1="3.5" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="20.5" y2="12"/><line x1="5.6" y1="5.6" x2="7.4" y2="7.4"/><line x1="16.6" y1="16.6" x2="18.4" y2="18.4"/><line x1="5.6" y1="18.4" x2="7.4" y2="16.6"/><line x1="16.6" y1="7.4" x2="18.4" y2="5.6"/></g>
            <g id="i-moon"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></g>
            <g id="i-settings"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1A1.7 1.7 0 0 0 6.1 19l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 13.3H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 6.1l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.6V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></g>
            <g id="i-logout"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></g>
            <g id="i-menu"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></g>
            <g id="i-x"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></g>
            <g id="i-wallet"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h11A2.5 2.5 0 0 1 19 7.5"/><rect x="3" y="7.5" width="18" height="12" rx="2"/><circle cx="16.5" cy="13.5" r="1.2"/></g>
            <symbol id="nid-i-photo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></symbol>
            <symbol id="nid-i-pen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.8 2.8 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5z"/></symbol>
            <symbol id="nid-i-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></symbol>
            <symbol id="nid-i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></symbol>
        </defs>
    </svg>

    <!-- ─── Header (genaretor/birth পেজের same) ─── -->
    <?php repdoc_render_tool_header('nid', 'জাতীয় পরিচয়পত্র', (int) $repdocBalance, $repdocIsAdmin, 'ক্রেডিট ব্যালেন্স — ' . ($repdocUser['fullname'] !== '' ? $repdocUser['fullname'] : $repdocUser['email'])); ?>
    <?php repdoc_render_bdris_hero('জাতীয় পরিচয়পত্র', 'ছবি ও স্বাক্ষর দিয়ে প্রিন্ট-রেডি এনআইডি কার্ড তৈরি করুন — লাইভ প্রিভিউসহ।'); ?>

    <div class="nid-wrap">
        <?php if ($formError !== '') { ?>
        <div class="nid-error" role="alert" tabindex="-1" id="nidError">
            <?= e($formError) ?> <a href="#nidForm">ফর্মে ফিরে যান</a>
        </div>
        <?php } ?>

        <?php
        $nidAdDevice = repdoc_detect_device();
        $nidAdPosition = $nidAdDevice === 'mobile' ? 'home_mobile_banner' : 'home_middle_banner';
        $nidAd = repdoc_render_ad_slot($nidAdPosition, 'nid', $nidAdDevice);
        ?>
        <?php if ($nidAd !== ''): ?>
        <div class="nid-ad-frame tool-ad-frame" aria-label="বিজ্ঞাপন"><?= $nidAd ?></div>
        <?php endif; ?>

        <main>
            <form action="" method="POST" enctype="multipart/form-data" id="nidForm">
                <?= csrf_field() ?>
                <section class="nid-card" id="sec-photo" aria-labelledby="t-photo" data-reveal>
                    <div class="nid-card-head"><h2 id="t-photo">ছবি ও স্বাক্ষর</h2></div>
                    <p class="nid-card-sub">JPG বা PNG ছবি দিন (প্রতিটি সর্বোচ্চ ২MB)। কার্ডে যেমন দেখাবে, প্রিভিউতে তেমনই দেখুন।</p>
                    <div class="nid-upload-grid">
                        <div class="nid-upload" data-upload>
                            <div class="nid-upload-preview" id="photoPreview">
                                <svg aria-hidden="true"><use href="#nid-i-photo"/></svg>
                                <span>ছবির প্রিভিউ</span>
                            </div>
                            <div class="nid-upload-row">
                                <label class="nid-upload-btn" for="photoInput">
                                    <svg aria-hidden="true"><use href="#nid-i-photo"/></svg>
                                    <span>ছবি বেছে নিন</span>
                                </label>
                                <button type="button" class="nid-upload-clear" id="photoClearBtn" aria-label="ছবি মুছে ফেলুন" hidden>
                                    <svg aria-hidden="true"><use href="#nid-i-x"/></svg>
                                </button>
                            </div>
                            <input class="nid-visually-hidden" type="file" name="photo" id="photoInput" accept="image/jpeg,image/png,image/jpg">
                            <p class="nid-upload-name" id="photoName" aria-live="polite">কোনো ফাইল বাছা হয়নি</p>
                        </div>
                        <div class="nid-upload" data-upload>
                            <div class="nid-upload-preview" id="signaturePreview">
                                <svg aria-hidden="true"><use href="#nid-i-pen"/></svg>
                                <span>স্বাক্ষরের প্রিভিউ</span>
                            </div>
                            <div class="nid-upload-row">
                                <label class="nid-upload-btn" for="signatureInput">
                                    <svg aria-hidden="true"><use href="#nid-i-pen"/></svg>
                                    <span>স্বাক্ষর বেছে নিন</span>
                                </label>
                                <button type="button" class="nid-upload-clear" id="signatureClearBtn" aria-label="স্বাক্ষর মুছে ফেলুন" hidden>
                                    <svg aria-hidden="true"><use href="#nid-i-x"/></svg>
                                </button>
                            </div>
                            <input class="nid-visually-hidden" type="file" name="signature" id="signatureInput" accept="image/jpeg,image/png,image/jpg">
                            <p class="nid-upload-name" id="signatureName" aria-live="polite">কোনো ফাইল বাছা হয়নি</p>
                        </div>
                    </div>
                </section>

                <?php
                $nidAd2Device = repdoc_detect_device();
                $nidAd2Position = $nidAd2Device === 'mobile' ? 'home_mobile_banner' : 'home_middle_banner';
                $nidAd2 = repdoc_render_ad_slot($nidAd2Position, 'nid', $nidAd2Device);
                ?>
                <?php if ($nidAd2 !== ''): ?>
                <div class="nid-ad-frame tool-ad-frame" aria-label="বিজ্ঞাপন"><?= $nidAd2 ?></div>
                <?php endif; ?>

                <section class="nid-card" id="sec-personal" aria-labelledby="t-personal" data-reveal>
                    <div class="nid-card-head"><h2 id="t-personal">ব্যক্তিগত তথ্য</h2></div>
                    <p class="nid-card-sub">NID কার্ডে ঠিক যেমন ছাপা হবে, তেমন করে লিখুন।</p>
                    <div class="nid-grid">
                        <div class="nid-field">
                            <label for="f-name-bn">নাম (বাংলায়) <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-name-bn" name="name_bn" placeholder="নাম (বাংলায়)" required autocomplete="name">
                        </div>
                        <div class="nid-field">
                            <label for="f-name-en">Name (In English) <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-name-en" name="name_en" placeholder="Name (In English)" required autocomplete="name">
                        </div>
                        <div class="nid-field">
                            <label for="f-nid">NID Number <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-nid" name="nid" placeholder="NID Number" required inputmode="numeric" autocomplete="off">
                        </div>
                        <div class="nid-field">
                            <label for="f-pin">Pin Number <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-pin" name="pin" placeholder="Pin Number" required inputmode="numeric" autocomplete="off">
                        </div>
                        <div class="nid-field">
                            <label for="f-dob">Date of Birth <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-dob" name="dob" placeholder="01 Jan 2001" required autocomplete="bday">
                            <span class="nid-hint">উদাহরণ: 01 Jan 2001</span>
                        </div>
                        <div class="nid-field">
                            <label for="f-blood">Blood Group</label>
                            <input type="text" id="f-blood" name="blood" placeholder="যেমন: B+" autocomplete="off">
                        </div>
                    </div>
                </section>

                <section class="nid-card" id="sec-family" aria-labelledby="t-family" data-reveal>
                    <div class="nid-card-head"><h2 id="t-family">পারিবারিক তথ্য</h2></div>
                    <p class="nid-card-sub">পিতা অথবা স্বামী — যেকোনো একটি বেছে নিন।</p>
                    <div class="nid-grid">
                        <div class="nid-field nid-field-full">
                            <fieldset>
                                <legend>সম্পর্ক <span class="nid-req" aria-hidden="true">*</span></legend>
                                <div class="nid-seg" id="relationSeg">
                                    <label class="nid-seg-opt">
                                        <input class="nid-visually-hidden" type="radio" name="relation" value="father" required>
                                        <span>পিতা</span>
                                    </label>
                                    <label class="nid-seg-opt">
                                        <input class="nid-visually-hidden" type="radio" name="relation" value="husband" required>
                                        <span>স্বামী</span>
                                    </label>
                                </div>
                            </fieldset>
                        </div>
                        <div class="nid-field">
                            <label for="relationNameInput">পিতার / স্বামীর নাম <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="relationNameInput" name="relation_name" placeholder="পিতার / স্বামীর নাম" required autocomplete="off">
                        </div>
                        <div class="nid-field">
                            <label for="f-mother">মাতার নাম <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-mother" name="mother" placeholder="মাতার নাম" required autocomplete="off">
                        </div>
                    </div>
                </section>

                <section class="nid-card" id="sec-extra" aria-labelledby="t-extra" data-reveal>
                    <div class="nid-card-head"><h2 id="t-extra">অতিরিক্ত তথ্য</h2></div>
                    <p class="nid-card-sub">কার্ডের পেছনের অংশের তথ্য।</p>
                    <div class="nid-grid nid-grid-3">
                        <div class="nid-field">
                            <label for="f-birth">জন্মস্থান <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-birth" name="birth" placeholder="জন্মস্থান" required autocomplete="off">
                        </div>
                        <div class="nid-field">
                            <label for="f-card-date">প্রদানের তারিখ <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-card-date" name="card_date" placeholder="০১/১২/২০২৯" required autocomplete="off">
                        </div>
                        <div class="nid-field">
                            <label for="f-address">ভোটার ঠিকানা <span class="nid-req" aria-hidden="true">*</span></label>
                            <input type="text" id="f-address" name="address" placeholder="ভোটার ঠিকানা" required autocomplete="street-address">
                        </div>
                    </div>
                </section>

                <section class="nid-card nid-submit-card" aria-labelledby="t-submit" data-reveal>
                    <h2 id="t-submit" class="nid-visually-hidden">জমা দিন</h2>
                    <p class="nid-price-note">
                        <?php if ($repdocPrice > 0 && !$repdocIsAdmin): ?>
                        প্রতিটি জমায় <strong><?= (int) $repdocPrice ?> ক্রেডিট</strong> কাটা হবে (ব্যালেন্স: <?= (int) $repdocBalance ?>)।
                        <?php else: ?>
                        ফর্ম জমা <strong>সম্পূর্ণ ফ্রি</strong>।
                        <?php endif; ?>
                    </p>
                    <button type="submit" name="submit" value="Submit" class="nid-btn nid-btn-primary nid-submit" id="nidSubmit" data-default-label="কার্ড তৈরি করুন">
                        কার্ড তৈরি করুন
                    </button>
                </section>
            </form>
        </main>
    </div>

    <!-- ─── Footer ─── -->
    <?php repdoc_render_bdris_footer(); ?>
    
    <script>
        (function () {
            'use strict';
            var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            /* ── Mobile nav + theme (same as genaretor/birth/js/form.js) ── */
            function toggleNav() {
                var nav = document.getElementById('siteNav');
                if (!nav) return;
                var open = nav.classList.toggle('is-open');
                var btn = document.querySelector('.nav-toggle');
                if (btn) {
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    btn.setAttribute('aria-label', open ? 'মেনু বন্ধ করুন' : 'মেনু খুলুন');
                }
            }
            window.toggleNav = toggleNav;
            window.toggleTheme = toggleTheme;
            function applyThemeUI(theme) {
                var label = document.getElementById('themeToggleLabel');
                if (label) label.textContent = theme === 'dark' ? 'Light' : 'Dark';
            }
            function toggleTheme() {
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                var next = isDark ? 'light' : 'dark';
                if (next === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.removeAttribute('data-theme');
                }
                var meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', next === 'dark' ? '#071426' : '#F4F7FC');
                try { localStorage.setItem('siteTheme', next); } catch (e) {}
                applyThemeUI(next);
            }
            applyThemeUI(document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

            /* ── Section reveal (skipped under reduced motion) ── */
            var cards = document.querySelectorAll('[data-reveal]');
            if (reduceMotion || !('IntersectionObserver' in window)) {
                cards.forEach(function (c) { c.classList.add('is-visible'); });
            } else {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) {
                        if (en.isIntersecting) {
                            en.target.classList.add('is-visible');
                            io.unobserve(en.target);
                        }
                    });
                }, { threshold: 0.08 });
                cards.forEach(function (c) { io.observe(c); });
            }

            /* ── Relation placeholder sync ── */
            var relInput = document.getElementById('relationNameInput');
            var seg = document.getElementById('relationSeg');
            if (seg && relInput) {
                seg.addEventListener('change', function (ev) {
                    var v = ev.target && ev.target.value;
                    if (v === 'husband') relInput.placeholder = 'স্বামীর নাম';
                    else if (v === 'father') relInput.placeholder = 'পিতার নাম';
                });
            }

            /* ── File uploads: preview + drag/drop + clear, no alert() ── */
            function note(card, msg) {
                var name = card.querySelector('.nid-upload-name');
                if (name) {
                    name.textContent = msg;
                    name.style.color = 'var(--destructive)';
                    setTimeout(function () { name.style.color = ''; }, 3000);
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
                    card.classList.add('has-file');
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

            /* ── Submit feedback: loading state ── */
            var nidForm = document.getElementById('nidForm');
            var submitBtn = document.getElementById('nidSubmit');
            if (nidForm && submitBtn) {
                nidForm.addEventListener('submit', function () {
                    if (!nidForm.checkValidity()) return; // let native validation speak
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'অপেক্ষা করুন…';
                    // Re-enable if the navigation is aborted (offline / blocked submit).
                    setTimeout(function () {
                        submitBtn.disabled = false;
                        submitBtn.textContent = submitBtn.getAttribute('data-default-label') || 'কার্ড তৈরি করুন';
                    }, 6000);
                });
            }

            /* ── Move focus to server-side error summary ── */
            var errBox = document.getElementById('nidError');
            if (errBox) errBox.focus({ preventScroll: false });
        })();
    </script>

<?php if (!is_admin()): ?>
<div id="adblockWall" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.92);color:#fff;align-items:center;justify-content:center;text-align:center;padding:24px;">
  <div style="max-width:420px;">
    <h2 style="margin:0 0 12px;font-size:1.5rem;">বিজ্ঞাপন ব্লকার বন্ধ করুন</h2>
    <p style="margin:0 0 16px;line-height:1.5;">এই পেজ ব্যবহার করতে বিজ্ঞাপন ব্লকার বা Brave Shields বন্ধ করুন, তারপর রিফ্রেশ করুন।</p>
    <button onclick="location.reload()" style="padding:10px 22px;border:0;border-radius:8px;background:#0b57d0;color:#fff;font-size:1rem;cursor:pointer;">রিফ্রেশ</button>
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