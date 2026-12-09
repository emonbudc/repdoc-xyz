<?php
// JSON-only endpoint: never let a PHP notice/warning corrupt the response.
ini_set('display_errors', '0');

// Birth Generator V2 — verifies against bdris.gov.bd (correction-portal
// search) instead of everify (V1). Same request/response contract as
// api/fetch-birth.php so the form fill logic stays identical; the record is
// mapped into V1's field shape. Fields the portal does not return (sex,
// registration/issuance dates, place of birth) come back empty and are
// filled in by the operator, exactly like any other manual field.

// Central auth + wallet (replaces the old per-tool auth/config.php).
require_once dirname(__DIR__, 3) . '/src/bootstrap.php';
if (!is_logged_in()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Authentication required. Please login first.']);
    exit;
}
require_once __DIR__ . '/../proxy/init.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'init') {
    // Reuse-first: a stored session's captcha is unconsumed by definition —
    // the only consumer is the search POST below, and it unsets the session
    // after every attempt (bdrisV2RefreshSession). So when a valid session
    // exists, serve its captcha straight back with zero upstream calls
    // instead of paying for a full portal bootstrap on every page load.
    // ?force=1 (the manual refresh button) always builds a fresh session.
    if (($_GET['force'] ?? '') !== '1') {
        $existing = bdrisV2GetSession();
        if ($existing) {
            echo json_encode([
                'ok' => true,
                'captcha_base64' => $existing['captcha_base64'],
                'captcha_mime' => 'image/png',
                'captcha_token' => $existing['marker'],
            ]);
            exit;
        }
    }

    $result = bdrisV2InitSession();
    if (!$result['ok']) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'Failed to initialize session']);
        exit;
    }

    $session = $_SESSION['bdris_v2'] ?? null;
    if (!$session) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Session not created']);
        exit;
    }

    // The portal serves the captcha inline as a base64 PNG — no second
    // fetch needed (unlike V1's everify captcha image URL).
    echo json_encode([
        'ok' => true,
        'captcha_base64' => $session['captcha_base64'],
        'captcha_mime' => 'image/png',
        'captcha_token' => $session['marker'],
    ]);
    exit;
}

// Fresh-token source for the form's self-healing generate submit: returns
// the session's CURRENT token. csrf_token() never rotates, and this GET
// deliberately does NOT csrf_verify — it exists so a page whose hidden
// field went stale (tokens rotate on every verified call) can adopt the
// current token and retry without a reload.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'csrf') {
    echo json_encode(['ok' => true, 'csrf_token' => csrf_token()]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_request()) {
        csrf_fail_json();
    }
    $ubrn = trim($_POST['ubrn'] ?? '');
    $birthDate = trim($_POST['birth_date'] ?? '');
    $captchaAnswer = trim($_POST['captcha_answer'] ?? '');
    $errors = [];

    if (!preg_match('/^\d{17}$/', $ubrn)) {
        $errors[] = 'Birth Registration Number must be exactly 17 digits.';
    }
    if (!preg_match('/^\d{4}-(0[1-9]|1[012])-(0[1-9]|[12][0-9]|3[01])$/', $birthDate)) {
        $errors[] = 'Date of Birth must be in YYYY-MM-DD format.';
    }
    if (empty($captchaAnswer)) {
        $errors[] = 'Please enter the captcha answer.';
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'errors' => $errors]);
        exit;
    }

    // The captcha the operator solved belongs to the stored portal session.
    // If it is gone, do not guess — the frontend auto-loads a fresh captcha
    // on any failure, so send it back with captcha_expired.
    if (!bdrisV2GetSession()) {
        echo json_encode(['ok' => false, 'errors' => ['Session expired. A new captcha has been loaded — please try again.'], 'captcha_expired' => true]);
        exit;
    }

    // Portal wants DD/MM/YYYY; the form's date input gives YYYY-MM-DD.
    $dt = DateTime::createFromFormat('Y-m-d', $birthDate);
    $dobPortal = $dt ? $dt->format('d/m/Y') : $birthDate;
    $dobText = $dt ? $dt->format('j F Y') : '';

    $result = bdrisV2Search($ubrn, $dobPortal, $captchaAnswer);

    // The portal captcha is one-shot — whatever happened, the next attempt
    // needs a fresh session (same pattern as V1's refreshSession()).
    bdrisV2RefreshSession();

    if (!$result['ok']) {
        if (!empty($result['error'])) {
            http_response_code(502);
            echo json_encode(['ok' => false, 'error' => $result['error'], 'captcha_expired' => true]);
            exit;
        }
        echo json_encode(['ok' => false, 'errors' => $result['errors'] ?? ['Verification failed. Please try again.'], 'captcha_expired' => true]);
        exit;
    }

    $records = $result['records'];
    if (empty($records)) {
        echo json_encode(['ok' => false, 'errors' => ['No record found for this birth registration number and date of birth.'], 'captcha_expired' => true]);
        exit;
    }

    $rec = $records[0];
    $str = function ($key) use ($rec) {
        $v = $rec[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    };

    // Map into V1's record shape so js/form.js fills the same fields.
    // Fields the correction search does not return stay empty on purpose.
    $record = [
        'brn' => $ubrn,
        'dob' => $dobText,
        'name_bn' => $str('personNameBn'),
        'name_en' => $str('personNameEn'),
        'mother_name_bn' => $str('motherNameBn'),
        'mother_name_en' => $str('motherNameEn'),
        'father_name_bn' => $str('fatherNameBn'),
        'father_name_en' => $str('fatherNameEn'),
        'reg_office' => $str('registrationOfficeNameEn') !== '' ? $str('registrationOfficeNameEn') : $str('registrationOfficeNameBn'),
        'sex' => '',
        'reg_date' => '',
        'issuance_date' => '',
        'place_of_birth_bn' => '',
        'place_of_birth_en' => '',
    ];

    echo json_encode(['ok' => true, 'record' => $record]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
