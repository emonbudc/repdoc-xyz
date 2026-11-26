<?php
// Death Generator V2 endpoint — same JSON contract as V1's fetch-death.php,
// but the record comes from the main BDRIS portal (bdris.gov.bd/dr/correction)
// instead of everify. See ../proxy/init.php for the session flow.
ini_set('display_errors', '0');

require_once dirname(__DIR__, 3) . '/src/bootstrap.php';
if (!is_logged_in()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Authentication required. Please login first.']);
    exit;
}
require_once __DIR__ . '/../proxy/init.php';

header('Content-Type: application/json; charset=utf-8');

function deathV2TextDate($value): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') return '';
    foreach (['d/m/Y', 'Y-m-d', 'd-m-Y', 'Y/m/d', 'j F Y', 'd F Y'] as $fmt) {
        $dt = DateTimeImmutable::createFromFormat($fmt, $value);
        if ($dt instanceof DateTimeImmutable) return $dt->format('j F Y');
    }
    $ts = strtotime($value);
    return $ts !== false ? date('j F Y', $ts) : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'init') {
    $result = bdrisDrV2InitSession();
    if (!$result['ok']) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'Failed to initialize session']);
        exit;
    }

    $token = 'v2dr-' . bin2hex(random_bytes(8));
    $_SESSION['bdris_dr_v2_token'] = $token;

    echo json_encode([
        'ok' => true,
        'captcha_base64' => $result['captcha_base64'],
        'captcha_mime' => $result['captcha_mime'],
        'captcha_token' => $token,
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_request()) {
        csrf_fail_json();
    }
    $udrn = trim($_POST['udrn'] ?? '');
    $deathDate = trim($_POST['death_date'] ?? '');
    $captchaAnswer = trim($_POST['captcha_answer'] ?? '');
    $errors = [];

    if (!preg_match('/^\d{17}$/', $udrn)) {
        $errors[] = 'Death Registration Number must be exactly 17 digits.';
    }
    if (!preg_match('/^\d{4}-(0[1-9]|1[012])-(0[1-9]|[12][0-9]|3[01])$/', $deathDate)) {
        $errors[] = 'Date of Death must be in YYYY-MM-DD format.';
    }
    if (empty($captchaAnswer)) {
        $errors[] = 'Please enter the captcha answer.';
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'errors' => $errors]);
        exit;
    }

    $session = bdrisDrV2GetSession();
    $expectedToken = (string) ($_SESSION['bdris_dr_v2_token'] ?? '');
    $captchaToken = trim($_POST['captcha_token'] ?? '');

    // The portal captcha is bound to the session built at init; never submit
    // an answer against a different (or dead) session — ask for a refresh.
    if (!$session || $expectedToken === '' || $captchaToken === '' || !hash_equals($expectedToken, $captchaToken)) {
        unset($_SESSION['bdris_dr_v2']);
        echo json_encode([
            'ok' => false,
            'errors' => ['Captcha expired. Please solve the new captcha and try again.'],
            'captcha_expired' => true,
        ]);
        exit;
    }

    // Portal datepicker format: DD/MM/YYYY.
    $dodPortal = DateTimeImmutable::createFromFormat('Y-m-d', $deathDate)->format('d/m/Y');

    $result = bdrisDrV2Search($session, $udrn, $dodPortal, $captchaAnswer);

    // The portal captcha is one-shot: rebuild the session whatever happened,
    // so the client's automatic captcha refresh always has a fresh session.
    bdrisDrV2RefreshSession();

    if (!$result['ok']) {
        echo json_encode([
            'ok' => false,
            'errors' => [$result['error'] ?? 'Search failed.'],
            'captcha_expired' => true,
        ]);
        exit;
    }

    $row = $result['records'][0] ?? null;
    if (!is_array($row)) {
        echo json_encode([
            'ok' => false,
            'errors' => ['No record found. Please check the death registration number and date of death.'],
            'captcha_expired' => true,
        ]);
        exit;
    }

    $str = static fn($v): string => trim((string) ($v ?? ''));

    // Map the portal record onto V1's record shape. The correction search
    // returns names, parents' names, the death date, the registration date
    // and the registering office only — date of birth, sex, place/cause of
    // death and the issuance date are not in the response and stay manual
    // (the form already leaves them editable).
    $record = [
        'drn' => $str($row['udrn'] ?? '') !== '' ? $str($row['udrn']) : $udrn,
        'reg_date' => deathV2TextDate($row['dateOfRegistration'] ?? ''),
        'reg_office' => $str($row['officeAddressEn'] ?? '') !== '' ? $str($row['officeAddressEn']) : $str($row['officeAddressBn'] ?? ''),
        'issue_date' => '',
        'dod' => deathV2TextDate($row['personDod'] ?? ''),
        'dob' => '',
        'brn' => '',
        'sex' => '',
        'name_bn' => $str($row['personNameBn'] ?? ''),
        'name_en' => $str($row['personNameEn'] ?? ''),
        'pod_bn' => '',
        'pod_en' => '',
        'cause_bn' => '',
        'cause_en' => '',
        'mother_name_bn' => $str($row['motherNameBn'] ?? ''),
        'mother_name_en' => $str($row['motherNameEn'] ?? ''),
        'mother_nat_bn' => '',
        'mother_nat_en' => '',
        'father_name_bn' => $str($row['fatherNameBn'] ?? ''),
        'father_name_en' => $str($row['fatherNameEn'] ?? ''),
        'father_nat_bn' => '',
        'father_nat_en' => '',
    ];

    echo json_encode(['ok' => true, 'record' => $record]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
