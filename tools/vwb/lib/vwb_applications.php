<?php
/**
 * VWB applications API — Repdoc VWB rebuild, Phase 1 (plan §4–§5).
 *
 * Draft store + submission-fee ledger for the VWB direct-apply flow.
 * The government form itself is filled by the Phase 3 browser extension
 * (operator + human OTP/captcha on dwavwb.gov.bd); this API never talks
 * to the government submit endpoint and never stores an OTP or a captcha
 * token. It also never stores an NID photo or a password.
 *
 * Entry point: request this file directly with ?action=<name>.
 *   GET  actions: meta, list, get, check, geo, branches, banks, grants, balance
 *   POST actions (JSON body, CSRF required): save, delete, submission, grant
 * The dispatcher runs only when this file is the requested script, so
 * list.php / view.php (Phase 2) and CLI tests can include the functions
 * without triggering a response.
 *
 * Access: admin OR admin-granted user (tools/vwb/lib/guard.php +
 * vwb_access.php). Fee is always deducted from the *acting* user's own
 * balance, inside the submission transaction below.
 *
 * Fee rule (plan §10, locked): ৳5 per application, deducted ONLY on a
 * confirmed government submission, once only. Draft save / edit / failed
 * submission never deducts. Admin users are exempt (Boss decision
 * 2026-12-12, "অ্যাডমিন ছাড় পাবে"): their applicable fee is ৳0, no
 * balance gate, no ledger debit. Every other granted user still pays ৳5
 * from their own balance. The applicable fee is decided server-side
 * (vwb_app_direct_fee()) — the UI never decides it.
 *
 * Fee implementation note (documented deviation from the plan's §5 wording
 * "via adjust_balance()"): adjust_balance() cannot set the ledger ref /
 * tool_key and starts its own transaction, which would break the outer
 * atomicity. The submission handler therefore runs ONE explicit
 * transaction with conditional UPDATEs:
 *   1. UPDATE vwb_applications ... WHERE id=? AND status='pending'
 *      AND fee_deducted=0   (rowCount 0 → already submitted/deducted)
 *   2. (fee > 0 only) UPDATE users SET balance = balance - 5 WHERE id=?
 *      AND balance >= 5   (rowCount 0 → insufficient balance)
 *   3. (fee > 0 only) repdoc_ledger_insert(..., 'vwb', 'vwb_direct_fee',
 *      'vwb_application:<id>', ...) — the audit row carrying the
 *      application id.
 * For admin (fee ৳0) steps 2–3 are skipped and the application row is
 * recorded with fee_deducted=0, fee_amount=0.00; once-only is still
 * enforced by the status flip to 'submitted'.
 * Same guarantees as the plan: below-zero blocked, once-only via the
 * fee_deducted=0 guard, auditable ledger row.
 */

declare(strict_types=1);

require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/vwb_access.php';

if (!function_exists('repdoc_db') && is_file(dirname(__DIR__, 3) . '/src/bootstrap.php')) {
    require_once dirname(__DIR__, 3) . '/src/bootstrap.php';
}

define('VWB_APP_DIRECT_FEE', 5);
define('VWB_APP_MIN_AGE', 20);
define('VWB_APP_MAX_AGE', 49);
define('VWB_APP_CYCLE', '২০২৭–২০২৯');
define('VWB_APP_EXTENSION_REQUIRED_VERSION', '1.0.1');

/* ------------------------------------------------------------------ */
/* Option maps — government option ids → Bangla labels.                */
/* Values verified from the live government form analysis              */
/* (~/workspace/vwb-analysis/analysis/VWB-VGD-FORM-ANALYSIS.md).       */
/* ------------------------------------------------------------------ */

function vwb_app_options(): array
{
    return [
        'religions' => [
            '1' => 'ইসলাম', '2' => 'হিন্দুধর্ম', '3' => 'বৌদ্ধধর্ম',
            '4' => 'খ্রিস্টানধর্ম', '5' => 'অন্যান্য',
        ],
        'marital_statuses' => [
            '1' => 'বিবাহিত', '2' => 'অবিবাহিত', '3' => 'বিধবা',
            '4' => 'তালাকপ্রাপ্ত', '5' => 'স্বামী নিগৃহীতা',
        ],
        // DB stores the word ('husband'/'guardian'); govt form uses 1/2.
        'guardian_types' => ['husband' => 'স্বামী', 'guardian' => 'অভিভাবক'],
        'guardian_type_ids' => ['husband' => '1', 'guardian' => '2'],
        'occupations' => [
            '1' => 'রিক্সা/ভ্যান', '2' => 'কৃষি শ্রমিক', '12' => 'কৃষক',
            '3' => 'দিনমজুর', '4' => 'কামার', '5' => 'কুমার', '6' => 'ধোপা',
            '7' => 'নরসুন্দর', '8' => 'কুলি', '9' => 'মুচি', '10' => 'জেলে',
            '11' => 'অন্যান্য',
        ],
        'wall_materials' => [
            '1' => 'মাটি', '2' => 'পাটকাঠি', '3' => 'বাঁশ', '4' => 'ইট',
            '5' => 'টিন', '6' => 'গোলপাতা', '7' => 'অন্যান্য',
        ],
        'land_ownership' => [
            '1' => '৫ শতকের নিচে', '2' => '৫–১৫ শতক', '3' => '১৫ শতকের বেশি',
        ],
        'payment_methods' => ['mfs' => 'মোবাইল ব্যাংকিং', 'bank' => 'ব্যাংক'],
        // MFS provider NAME → government provider id (per plan §4).
        'mfs_provider_ids' => ['bKash' => 1, 'Rocket' => 2, 'Nagad' => 30],
        'mfs_providers' => ['1' => 'বিকাশ', '2' => 'রকেট', '30' => 'নগদ'],
    ];
}

/**
 * The 12 yes/no questions. Labels follow the government form analysis;
 * exact government wording is re-verified in the Phase 4 live test.
 * `form` = government form field name, `key` = vwb_applications column.
 */
function vwb_app_questions(): array
{
    return [
        ['key' => 'q_other_benefit',        'form' => 'isAnyGovsubsidy',    'label' => 'অন্য কোনো সরকারি সুবিধা পান কি?'],
        ['key' => 'q_has_permanent_income', 'form' => 'permanentIncome',    'label' => 'স্থায়ী আয় আছে কি?'],
        ['key' => 'q_has_toilet',           'form' => 'hasToilet',          'label' => 'স্বাস্থ্যসম্মত পায়খানা আছে কি?'],
        ['key' => 'q_village_electricity',  'form' => 'hasElectricityInVill','label' => 'গ্রামে বিদ্যুৎ আছে কি?'],
        ['key' => 'q_home_electricity',     'form' => 'hasElectricity',     'label' => 'বাড়িতে বিদ্যুৎ আছে কি?'],
        ['key' => 'q_has_fan',              'form' => 'hasFan',             'label' => 'বাড়িতে ফ্যান আছে কি?'],
        ['key' => 'q_has_tubewell',         'form' => 'hasTubewell',        'label' => 'নলকূপ আছে কি?'],
        ['key' => 'q_has_adolescent_girl',  'form' => 'childGoToSchool',    'label' => 'কিশোরী মেয়ে স্কুলে যায় কি?'],
        ['key' => 'q_has_unmarried_girl_15_18', 'form' => 'hasUnmarriedGirl', 'label' => '১৫–১৮ বছরের অবিবাহিত মেয়ে আছে কি?'],
        ['key' => 'q_has_disabled_member',  'form' => 'hasAbnormalChild',   'label' => 'প্রতিবন্ধী সদস্য আছে কি?'],
        ['key' => 'q_has_acid_survivor',    'form' => 'hasAcidSurvivor',    'label' => 'এসিডদগ্ধ সদস্য আছে কি?'],
        ['key' => 'q_has_returnee_migrant', 'form' => 'isMigrantWoman',     'label' => 'প্রবাসফেরত নারী কি?'],
    ];
}

/** Government form field name → vwb_applications column. */
function vwb_app_field_map(): array
{
    $map = [
        'applicationNid' => 'nid', 'applicationDob' => 'dob',
        'applicantNameEn' => 'name_en', 'applicantNameBan' => 'name_bn',
        'fatherName' => 'father_name', 'motherName' => 'mother_name',
        'parentsName' => 'guardian_name', 'guardianType' => 'guardian_type',
        'applicationNumber' => 'mobile',
        'religion' => 'religion', 'maritalStatus' => 'marital_status',
        'divisionIdPresent' => 'present_division',
        'districtIdPresent' => 'present_district',
        'upazilaIdPresent' => 'present_upazila',
        'unionIdPresent' => 'present_union',
        'ddWardPresent' => 'present_ward',
        'ddVillagePresent' => 'present_village',
        'tbPresentPostalCode' => 'present_post_code',
        'tbPresentAddress' => 'present_house',
        'sameAsPresent' => 'permanent_same',
        'divisionId' => 'permanent_division',
        'districtId' => 'permanent_district',
        'upazilaId' => 'permanent_upazila',
        'unionId' => 'permanent_union',
        'ddWard' => 'permanent_ward',
        'ddVillage' => 'permanent_village',
        'tbPermanentPostalCode' => 'permanent_post_code',
        'tbPermanentAddress' => 'permanent_house',
        'familyMember' => 'family_members',
        'familyOccupation' => 'earner_occupation',
        'homeWallType' => 'wall_material',
        'landSize' => 'land_ownership',
        'paymentTypeId' => 'payment_method',
        'mobileBankingProviderId' => 'payment_provider',
        'bankId' => 'payment_bank',
        'branchId' => 'payment_branch',
        'accountNo' => 'payment_account_no',
        'applicantAccountName' => 'payment_account_name',
        'declarationAccepted' => 'declaration',
        'guarantee' => 'guarantee',
        'agreement' => 'agreement',
    ];
    foreach (vwb_app_questions() as $q) {
        $map[$q['form']] = $q['key'];
    }
    return $map;
}

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */

function vwb_app_db(): PDO
{
    return repdoc_db();
}

function vwb_app_bengali_digits(string $s): string
{
    return str_replace(
        ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'],
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        $s
    );
}

/** English digits → Bengali digits (for Bangla UI amounts, e.g. ৳৫). */
function vwb_app_to_bengali_digits(string $s): string
{
    return str_replace(
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'],
        $s
    );
}

function vwb_app_clean_nid($v): string
{
    return preg_replace('/\D+/', '', vwb_app_bengali_digits((string) $v));
}

function vwb_app_clean_mobile($v): string
{
    return preg_replace('/\D+/', '', vwb_app_bengali_digits((string) $v));
}

function vwb_app_age(string $dob): ?int
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
    if ($d === false) {
        return null;
    }
    return (new DateTimeImmutable('today'))->diff($d)->y;
}

/** NID masked for display: only the last 4 digits shown (plan §6). Never log a full NID. */
function vwb_app_mask_nid(string $nid): string
{
    $len = strlen($nid);
    if ($len <= 4) {
        return str_repeat('*', $len);
    }
    return str_repeat('*', $len - 4) . substr($nid, -4);
}

/** Yes/no form value → 1/0, anything else (unanswered) → NULL. */
function vwb_app_q($v): ?int
{
    if ($v === 1 || $v === '1' || $v === true || $v === 'true' || $v === 'yes') {
        return 1;
    }
    if ($v === 0 || $v === '0' || $v === false || $v === 'false' || $v === 'no') {
        return 0;
    }
    return null;
}

function vwb_app_bool($v): int
{
    return vwb_app_q($v) === 1 ? 1 : 0;
}

/** CSRF for state-changing actions: header X-CSRF-Token or body csrf_token. */
function vwb_app_csrf_ok(array $data): bool
{
    if (!function_exists('csrf_verify')) {
        return false;
    }
    $token = $data['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || $token === '') {
        return false;
    }
    return csrf_verify($token);
}

function vwb_app_err(string $code, string $message, int $http = 400): array
{
    return ['http' => $http, 'body' => ['ok' => false, 'error' => $code, 'message' => $message]];
}

function vwb_app_ok(array $body, int $http = 200): array
{
    $body['ok'] = true;
    return ['http' => $http, 'body' => $body];
}

function vwb_app_current_user(): ?array
{
    $u = function_exists('current_user') ? current_user() : null;
    return ($u && !empty($u['id'])) ? $u : null;
}

function vwb_app_is_admin(): bool
{
    return function_exists('is_admin') && is_admin();
}

/**
 * Applicable direct-apply fee for the ACTING user (server-side only —
 * the UI never decides the fee). Admin users are exempt (Boss decision
 * 2026-12-12, "অ্যাডমিন ছাড় পাবে"): ৳0. Every other granted user: ৳5.
 */
function vwb_app_direct_fee(): int
{
    return vwb_app_is_admin() ? 0 : VWB_APP_DIRECT_FEE;
}

/** Owner-or-admin check for one application row. */
function vwb_app_can_touch(array $row): bool
{
    if (vwb_app_is_admin()) {
        return true;
    }
    $u = vwb_app_current_user();
    return $u !== null && (int) $row['user_id'] === (int) $u['id'];
}

/** Form-named input → DB columns (only mapped fields, typed). */
function vwb_app_form_to_row(array $data): array
{
    $row = [];
    foreach (vwb_app_field_map() as $form => $col) {
        if (!array_key_exists($form, $data)) {
            continue;
        }
        $v = $data[$form];
        if ($col === 'nid') {
            $row[$col] = vwb_app_clean_nid($v);
        } elseif ($col === 'mobile') {
            $row[$col] = vwb_app_clean_mobile($v);
        } elseif ($col === 'guardian_type') {
            $row[$col] = ($v === '2' || $v === 2 || $v === 'guardian') ? 'guardian' : 'husband';
        } elseif ($col === 'payment_method') {
            $row[$col] = ($v === '1' || $v === 1 || $v === 'bank') ? 'bank' : 'mfs';
        } elseif ($col === 'payment_provider') {
            // Accept a provider NAME ('bKash') or a government id (1/2/30).
            $opts = vwb_app_options();
            if (isset($opts['mfs_providers'][(string) $v])) {
                $row[$col] = $opts['mfs_providers'][(string) $v];
            } else {
                $row[$col] = trim((string) $v);
            }
        } elseif (in_array($col, ['declaration', 'guarantee', 'agreement', 'permanent_same'], true)) {
            $row[$col] = vwb_app_bool($v);
        } elseif (str_starts_with($col, 'q_')) {
            $row[$col] = vwb_app_q($v);
        } elseif (in_array($col, ['present_division', 'present_district', 'present_upazila', 'present_union', 'present_ward', 'permanent_division', 'permanent_district', 'permanent_upazila', 'permanent_union', 'permanent_ward', 'family_members'], true)) {
            $row[$col] = (int) $v;
        } elseif ($col === 'dob') {
            $row[$col] = trim((string) $v);
        } else {
            $row[$col] = trim((string) $v);
        }
    }
    return $row;
}

/** DB row → form-named array (for get + the extension). */
function vwb_app_row_to_form(array $row): array
{
    $form = [];
    foreach (vwb_app_field_map() as $formName => $col) {
        if (!array_key_exists($col, $row)) {
            continue;
        }
        $v = $row[$col];
        if ($col === 'guardian_type') {
            $form[$formName] = ($v === 'guardian') ? '2' : '1';
        } elseif ($col === 'payment_method') {
            $form[$formName] = ($v === 'bank') ? '1' : '2';
        } elseif ($col === 'payment_provider') {
            $opts = vwb_app_options();
            $form[$formName] = $opts['mfs_provider_ids'][$v] ?? $v;
        } else {
            $form[$formName] = $v;
        }
    }
    return $form;
}

/**
 * Validate a save payload. Drafts may be partial (only the identity core
 * is required at save time); the full government-required set is checked
 * by vwb_app_is_complete() before direct-apply / submission.
 * Returns an error string, or '' when valid.
 */
function vwb_app_validate_save(array $row, bool $isUpdate): string
{
    $nid = $row['nid'] ?? '';
    if ($nid === '') {
        return 'NID নম্বর দিন।';
    }
    if (!in_array(strlen($nid), [10, 17], true)) {
        return 'NID ১০ অথবা ১৭ সংখ্যার হতে হবে।';
    }
    $dob = $row['dob'] ?? '';
    if ($dob === '') {
        return 'জন্ম তারিখ দিন।';
    }
    $age = vwb_app_age($dob);
    if ($age === null) {
        return 'জন্ম তারিখ সঠিক নয়।';
    }
    if ($age < VWB_APP_MIN_AGE || $age > VWB_APP_MAX_AGE) {
        return 'বয়স ' . VWB_APP_MIN_AGE . '–' . VWB_APP_MAX_AGE . ' বছরের মধ্যে হতে হবে।';
    }
    $mobile = $row['mobile'] ?? '';
    if ($mobile === '') {
        return 'মোবাইল নম্বর দিন।';
    }
    if (!preg_match('/^01\d{9}$/', $mobile)) {
        return 'মোবাইল নম্বর ১১ সংখ্যার (01 দিয়ে শুরু) হতে হবে।';
    }
    if (($row['name_en'] ?? '') === '' && ($row['name_bn'] ?? '') === '') {
        return 'আবেদনকারীর নাম (বাংলা অথবা ইংরেজি) দিন।';
    }
    if (isset($row['declaration']) && !in_array((int) $row['declaration'], [0, 1], true)) {
        return 'ঘোষণা সঠিক নয়।';
    }
    return '';
}

/** Fields the government form requires before a direct application. */
function vwb_app_is_complete(array $row): array
{
    $missing = [];
    $need = [
        'nid' => 'NID', 'dob' => 'জন্ম তারিখ', 'name_en' => 'নাম (ইংরেজি)',
        'name_bn' => 'নাম (বাংলা)', 'father_name' => 'বাবার নাম',
        'mother_name' => 'মায়ের নাম', 'guardian_name' => 'অভিভাবকের নাম',
        'mobile' => 'মোবাইল', 'religion' => 'ধর্ম',
        'marital_status' => 'বৈবাহিক অবস্থা',
        'present_division' => 'বর্তমান বিভাগ', 'present_district' => 'বর্তমান জেলা',
        'present_upazila' => 'বর্তমান উপজেলা', 'present_union' => 'বর্তমান ইউনিয়ন',
        'present_ward' => 'বর্তমান ওয়ার্ড', 'present_village' => 'বর্তমান গ্রাম',
        'present_post_code' => 'বর্তমান পোস্ট কোড', 'present_house' => 'বর্তমান ঠিকানা',
        'permanent_division' => 'স্থায়ী বিভাগ', 'permanent_district' => 'স্থায়ী জেলা',
        'permanent_upazila' => 'স্থায়ী উপজেলা', 'permanent_union' => 'স্থায়ী ইউনিয়ন',
        'permanent_ward' => 'স্থায়ী ওয়ার্ড', 'permanent_village' => 'স্থায়ী গ্রাম',
        'permanent_post_code' => 'স্থায়ী পোস্ট কোড', 'permanent_house' => 'স্থায়ী ঠিকানা',
        'family_members' => 'পরিবারের সদস্য সংখ্যা',
        'earner_occupation' => 'উপার্জনকারীর পেশা',
        'wall_material' => 'বাড়ির দেয়াল', 'land_ownership' => 'জমির পরিমাণ',
        'payment_provider' => 'পেমেন্ট মাধ্যম',
        'payment_account_no' => 'পেমেন্ট অ্যাকাউন্ট নম্বর',
        'payment_account_name' => 'অ্যাকাউন্টধারীর নাম',
    ];
    foreach ($need as $col => $label) {
        $v = $row[$col] ?? null;
        if ($v === null || $v === '' || $v === 0 || $v === '0') {
            $missing[] = $label;
        }
    }
    if (($row['payment_method'] ?? 'mfs') === 'bank') {
        if (empty($row['payment_bank'])) {
            $missing[] = 'ব্যাংক';
        }
        if (empty($row['payment_branch'])) {
            $missing[] = 'শাখা';
        }
    }
    foreach (vwb_app_questions() as $q) {
        if (!isset($row[$q['key']]) || $row[$q['key']] === null) {
            $missing[] = $q['label'];
        }
    }
    if ((int) ($row['declaration'] ?? 0) !== 1) {
        $missing[] = 'ঘোষণা';
    }
    if ((int) ($row['guarantee'] ?? 0) !== 1) {
        $missing[] = 'অঙ্গীকার';
    }
    if ((int) ($row['agreement'] ?? 0) !== 1) {
        $missing[] = 'সম্মতি';
    }
    return $missing;
}

/** Another pending/submitted row with the same NID (optionally excluding one id). */
function vwb_app_duplicate_row(string $nid, ?int $excludeId = null): ?array
{
    if ($nid === '') {
        return null;
    }
    $db = vwb_app_db();
    $sql = "SELECT id, status FROM vwb_applications WHERE nid = ? AND status IN ('pending','submitted')";
    $params = [$nid];
    if ($excludeId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeId;
    }
    $sql .= ' ORDER BY id DESC LIMIT 1';
    $st = $db->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

/* ------------------------------------------------------------------ */
/* Handlers — each returns ['http' => int, 'body' => array].            */
/* ------------------------------------------------------------------ */

function vwb_app_action_meta(array $data): array
{
    $u = vwb_app_current_user();
    $balance = $u !== null && function_exists('user_balance')
        ? (int) user_balance((int) $u['id']) : 0;
    return vwb_app_ok([
        'cycle' => VWB_APP_CYCLE,
        'min_age' => VWB_APP_MIN_AGE,
        'max_age' => VWB_APP_MAX_AGE,
        'direct_fee' => vwb_app_direct_fee(),
        'fee' => 0,
        'balance' => $balance,
        'options' => vwb_app_options(),
        'questions' => vwb_app_questions(),
        // The three consents the government form requires before submission.
        // Short descriptive labels; exact government wording is re-verified
        // in the Phase 4 live test.
        'declarations' => [
            ['key' => 'declaration', 'form' => 'declarationAccepted', 'label' => 'ঘোষণা — তথ্য সত্য'],
            ['key' => 'guarantee', 'form' => 'guarantee', 'label' => 'অঙ্গীকার'],
            ['key' => 'agreement', 'form' => 'agreement', 'label' => 'সম্মতি'],
        ],
        'csrf_token' => function_exists('csrf_token') ? csrf_token() : '',
        'extension' => [
            'required_version' => VWB_APP_EXTENSION_REQUIRED_VERSION,
            'download' => 'extension/',
        ],
    ]);
}

function vwb_app_action_balance(array $data): array
{
    $u = vwb_app_current_user();
    $balance = $u !== null && function_exists('user_balance')
        ? (int) user_balance((int) $u['id']) : 0;
    $fee = vwb_app_direct_fee();
    return vwb_app_ok([
        'balance' => $balance,
        'direct_fee' => $fee,
        'can_afford' => $balance >= $fee,
    ]);
}

function vwb_app_action_list(array $data): array
{
    $db = vwb_app_db();
    $u = vwb_app_current_user();
    $isAdmin = vwb_app_is_admin();
    $sql = 'SELECT a.*, u.fullname AS owner_name, u.email AS owner_email
            FROM vwb_applications a LEFT JOIN users u ON u.id = a.user_id';
    $params = [];
    if (!$isAdmin) {
        $sql .= ' WHERE a.user_id = ?';
        $params[] = (int) $u['id'];
    }
    $sql .= ' ORDER BY a.created_at DESC, a.id DESC LIMIT 200';
    $st = $db->prepare($sql);
    $st->execute($params);
    $rows = [];
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = [
            'id' => (int) $r['id'],
            'name_bn' => $r['name_bn'], 'name_en' => $r['name_en'],
            'nid_masked' => vwb_app_mask_nid((string) $r['nid']),
            'ward' => (int) $r['present_ward'],
            'village' => $r['present_village'],
            'status' => $r['status'],
            'govt_application_no' => $r['govt_application_no'],
            'fee_deducted' => (int) $r['fee_deducted'],
            'fee_amount' => (float) $r['fee_amount'],
            'owner_name' => $isAdmin ? ($r['owner_name'] ?? '') : null,
            'owner_email' => $isAdmin ? ($r['owner_email'] ?? '') : null,
            'created_at' => $r['created_at'],
            'updated_at' => $r['updated_at'],
            'submitted_at' => $r['submitted_at'],
        ];
    }
    return vwb_app_ok(['applications' => $rows]);
}

function vwb_app_action_get(array $data): array
{
    $id = (int) ($data['id'] ?? 0);
    if ($id <= 0) {
        return vwb_app_err('bad_id', 'আবেদন নম্বর সঠিক নয়।');
    }
    $db = vwb_app_db();
    $st = $db->prepare('SELECT * FROM vwb_applications WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return vwb_app_err('not_found', 'আবেদন পাওয়া যায়নি।', 404);
    }
    if (!vwb_app_can_touch($row)) {
        return vwb_app_err('forbidden', 'এই আবেদন দেখার অনুমতি নেই।', 403);
    }
    $u = vwb_app_current_user();
    $balance = $u !== null && function_exists('user_balance')
        ? (int) user_balance((int) $u['id']) : 0;
    $missing = vwb_app_is_complete($row);
    $blockers = [];
    if ($row['status'] !== 'pending') {
        $blockers[] = 'আবেদনটি ইতিমধ্যে জমা দেওয়া হয়েছে।';
    }
    if (!empty($missing)) {
        $blockers[] = 'অসম্পূর্ণ ঘর আছে: ' . implode(', ', $missing) . '।';
    }
    $fee = vwb_app_direct_fee();
    if ($balance < $fee) {
        $blockers[] = 'ব্যালেন্স কম — সরাসরি আবেদনে ৳' . $fee . ' লাগবে।';
    }
    $opts = vwb_app_options();
    return vwb_app_ok([
        'application' => vwb_app_row_to_form($row),
        'meta' => [
            'id' => (int) $row['id'],
            'status' => $row['status'],
            'govt_application_no' => $row['govt_application_no'],
            'fee_deducted' => (int) $row['fee_deducted'],
            'fee_amount' => (float) $row['fee_amount'],
            'age' => vwb_app_age((string) $row['dob']),
            'nid_masked' => vwb_app_mask_nid((string) $row['nid']),
            'payment_provider_id' => $opts['mfs_provider_ids'][$row['payment_provider']] ?? null,
            'guardian_type_id' => $opts['guardian_type_ids'][$row['guardian_type']] ?? '1',
            'balance' => $balance,
            'direct_fee' => $fee,
            'can_direct_apply' => empty($blockers),
            'direct_apply_blockers' => $blockers,
            'missing_fields' => $missing,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'submitted_at' => $row['submitted_at'],
        ],
    ]);
}

function vwb_app_action_save(array $data): array
{
    if (!vwb_app_csrf_ok($data)) {
        return vwb_app_err('csrf', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।', 419);
    }
    $u = vwb_app_current_user();
    if ($u === null) {
        return vwb_app_err('auth', 'লগইন প্রয়োজন।', 401);
    }
    $db = vwb_app_db();
    $id = (int) ($data['id'] ?? 0);
    $row = vwb_app_form_to_row(is_array($data['fields'] ?? null) ? $data['fields'] : $data);
    if ($id > 0) {
        $st = $db->prepare('SELECT * FROM vwb_applications WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $existing = $st->fetch(PDO::FETCH_ASSOC);
        if ($existing === false) {
            return vwb_app_err('not_found', 'আবেদন পাওয়া যায়নি।', 404);
        }
        if (!vwb_app_can_touch($existing)) {
            return vwb_app_err('forbidden', 'এই আবেদন সম্পাদনার অনুমতি নেই।', 403);
        }
        if ($existing['status'] !== 'pending') {
            return vwb_app_err('locked', 'জমা দেওয়া আবেদন সম্পাদনা করা যায় না।', 409);
        }
        // Merge: only supplied fields overwrite the stored row.
        $merged = $existing;
        foreach ($row as $col => $v) {
            $merged[$col] = $v;
        }
        $row = $merged;
    }
    $err = vwb_app_validate_save($row, $id > 0);
    if ($err !== '') {
        return vwb_app_err('validation', $err, 422);
    }
    $dup = vwb_app_duplicate_row((string) ($row['nid'] ?? ''), $id > 0 ? $id : null);
    if ($dup !== null) {
        return vwb_app_err('duplicate', 'এই NID দিয়ে ইতিমধ্যে একটি আবেদন আছে (' . ($dup['status'] === 'submitted' ? 'জমা দেওয়া' : 'খসড়া') . ')।', 409);
    }
    $now = date('Y-m-d H:i:s');
    if ($id > 0) {
        $row['updated_at'] = $now;
        $sets = [];
        $params = [];
        foreach ($row as $col => $v) {
            if ($col === 'id' || $col === 'user_id' || $col === 'status'
                || $col === 'govt_application_no' || $col === 'fee_deducted'
                || $col === 'fee_amount' || $col === 'created_at'
                || $col === 'submitted_at') {
                continue;
            }
            $sets[] = "`$col` = ?";
            $params[] = $v;
        }
        $params[] = $id;
        $st = $db->prepare('UPDATE vwb_applications SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $st->execute($params);
        return vwb_app_ok(['id' => $id, 'action' => 'updated']);
    }
    $row['user_id'] = (int) $u['id'];
    $row['status'] = 'pending';
    $row['created_at'] = $now;
    $row['updated_at'] = $now;
    $cols = array_keys($row);
    $placeholders = array_fill(0, count($cols), '?');
    $st = $db->prepare('INSERT INTO vwb_applications (' . implode(', ', array_map(fn($c) => "`$c`", $cols)) . ') VALUES (' . implode(', ', $placeholders) . ')');
    $st->execute(array_values($row));
    return vwb_app_ok(['id' => (int) $db->lastInsertId(), 'action' => 'created'], 201);
}

function vwb_app_action_delete(array $data): array
{
    if (!vwb_app_csrf_ok($data)) {
        return vwb_app_err('csrf', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।', 419);
    }
    $id = (int) ($data['id'] ?? 0);
    if ($id <= 0) {
        return vwb_app_err('bad_id', 'আবেদন নম্বর সঠিক নয়।');
    }
    $db = vwb_app_db();
    $st = $db->prepare('SELECT * FROM vwb_applications WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return vwb_app_err('not_found', 'আবেদন পাওয়া যায়নি।', 404);
    }
    if (!vwb_app_can_touch($row)) {
        return vwb_app_err('forbidden', 'এই আবেদন মোছার অনুমতি নেই।', 403);
    }
    if ($row['status'] !== 'pending') {
        return vwb_app_err('locked', 'জমা দেওয়া আবেদন মোছা যায় না।', 409);
    }
    $db->prepare('DELETE FROM vwb_applications WHERE id = ?')->execute([$id]);
    return vwb_app_ok(['id' => $id]);
}

function vwb_app_action_check(array $data): array
{
    $nid = vwb_app_clean_nid($data['nid'] ?? '');
    if ($nid === '') {
        return vwb_app_err('bad_nid', 'NID নম্বর দিন।');
    }
    $exclude = isset($data['exclude_id']) ? (int) $data['exclude_id'] : null;
    $dup = vwb_app_duplicate_row($nid, $exclude);
    $out = ['duplicate' => $dup !== null, 'status' => $dup['status'] ?? null];
    if ($dup !== null && vwb_app_is_admin()) {
        $out['id'] = (int) $dup['id'];
    }
    return vwb_app_ok($out);
}

/**
 * Submission — the ONLY place the fee moves. One transaction:
 * conditional application UPDATE (pending + fee_deducted=0 guard) →
 * (fee > 0 only) conditional balance UPDATE (balance >= fee guard) →
 * ledger row with ref 'vwb_application:<id>'. Any failure rolls
 * everything back, so a double submission or a low-balance submission
 * can never deduct twice. Admin users are exempt (fee ৳0): the balance
 * and ledger steps are skipped and the row is recorded with
 * fee_deducted=0, fee_amount=0.00; once-only is still enforced by the
 * status flip to 'submitted'.
 */
function vwb_app_action_submission(array $data): array
{
    if (!vwb_app_csrf_ok($data)) {
        return vwb_app_err('csrf', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।', 419);
    }
    $u = vwb_app_current_user();
    if ($u === null) {
        return vwb_app_err('auth', 'লগইন প্রয়োজন।', 401);
    }
    $fee = vwb_app_direct_fee(); // acting user: admin ৳0, others ৳5
    $id = (int) ($data['id'] ?? 0);
    $govtNo = trim((string) ($data['govt_application_no'] ?? ''));
    $govtNo = preg_replace('/[\x00-\x1F\x7F]+/', '', $govtNo);
    if ($id <= 0) {
        return vwb_app_err('bad_id', 'আবেদন নম্বর সঠিক নয়।');
    }
    if ($govtNo === '' || strlen($govtNo) > 64) {
        return vwb_app_err('bad_govt_no', 'সরকারি আবেদন নম্বর সঠিক নয়।');
    }
    $db = vwb_app_db();
    $st = $db->prepare('SELECT * FROM vwb_applications WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return vwb_app_err('not_found', 'আবেদন পাওয়া যায়নি।', 404);
    }
    if (!vwb_app_can_touch($row)) {
        return vwb_app_err('forbidden', 'এই আবেদনের ফি কাটার অনুমতি নেই।', 403);
    }
    if ($row['status'] !== 'pending' || (int) $row['fee_deducted'] !== 0) {
        return vwb_app_err('already_submitted', $fee > 0 ? 'এই আবেদনের ফি ইতিমধ্যে কাটা হয়েছে।' : 'এই আবেদন ইতিমধ্যে জমা দেওয়া হয়েছে।', 409);
    }
    $missing = vwb_app_is_complete($row);
    if (!empty($missing)) {
        return vwb_app_err('incomplete', 'আবেদন অসম্পূর্ণ: ' . implode(', ', $missing) . '।', 422);
    }
    $userId = (int) $row['user_id'];
    $balance = function_exists('user_balance') ? (int) user_balance($userId) : 0;
    if ($fee > 0 && $balance < $fee) {
        return vwb_app_err('insufficient_balance', 'ব্যালেন্স কম — সরাসরি আবেদনে ৳' . $fee . ' লাগবে।', 402);
    }
    $mysql = function_exists('repdoc_uses_mysql') && repdoc_uses_mysql();
    $nowExpr = $mysql ? 'NOW()' : "datetime('now')";
    try {
        $db->beginTransaction();
        $deductedFlag = $fee > 0 ? 1 : 0;
        $amount = $fee > 0 ? (float) VWB_APP_DIRECT_FEE : 0.00;
        $st = $db->prepare(
            "UPDATE vwb_applications SET status = 'submitted', govt_application_no = ?, " .
            "fee_deducted = ?, fee_amount = ?, submitted_at = $nowExpr, updated_at = $nowExpr " .
            "WHERE id = ? AND status = 'pending' AND fee_deducted = 0"
        );
        $st->execute([$govtNo, $deductedFlag, $amount, $id]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('already_submitted');
        }
        $after = function_exists('user_balance') ? (int) user_balance($userId) : 0;
        if ($fee > 0) {
            $st = $db->prepare('UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?');
            $st->execute([$fee, $userId, $fee]);
            if ($st->rowCount() !== 1) {
                throw new RuntimeException('insufficient_balance');
            }
            $after = (int) $db->query('SELECT balance FROM users WHERE id = ' . $userId)->fetchColumn();
            if (function_exists('repdoc_ledger_insert')) {
                repdoc_ledger_insert($db, $userId, -$fee, $after, 'vwb', 'vwb_direct_fee', 'vwb_application:' . $id, (int) $u['id']);
            }
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e->getMessage() === 'already_submitted') {
            return vwb_app_err('already_submitted', $fee > 0 ? 'এই আবেদনের ফি ইতিমধ্যে কাটা হয়েছে।' : 'এই আবেদন ইতিমধ্যে জমা দেওয়া হয়েছে।', 409);
        }
        if ($e->getMessage() === 'insufficient_balance') {
            return vwb_app_err('insufficient_balance', 'ব্যালেন্স কম — সরাসরি আবেদনে ৳' . $fee . ' লাগবে।', 402);
        }
        return vwb_app_err('submission_failed', $fee > 0 ? 'ফি কাটা যায়নি — আবার চেষ্টা করুন।' : 'নিশ্চিত করা যায়নি — আবার চেষ্টা করুন।', 500);
    }
    return vwb_app_ok([
        'id' => $id,
        'govt_application_no' => $govtNo,
        'fee_deducted' => $fee,
        'balance' => $after,
    ]);
}

/**
 * Geography — verified Balua chain only (plan §5: "Reuse the embedded
 * Balua geography already in the tool"). The one-page form's embedded
 * lists (64 districts / 506 upazilas / 4,751 unions) remain the primary
 * source for the form itself; this endpoint serves list/view/extension
 * pages that only need the Balua chain. Unknown parents return an empty
 * list instead of guessed data.
 */
function vwb_app_action_geo(array $data): array
{
    $level = (string) ($data['level'] ?? '');
    $parent = (int) ($data['parent'] ?? $data['parent_id'] ?? 0);
    $chain = [
        'division' => [0 => [['id' => 50, 'name_en' => 'Rajshahi', 'name_bn' => 'রাজশাহী']]],
        'district' => [50 => [['id' => 10, 'name_en' => 'Bogura', 'name_bn' => 'বগুড়া']]],
        'upazila' => [10 => [['id' => 1095, 'name_en' => 'Sonatala', 'name_bn' => 'সোনাতলা']]],
        'union' => [1095 => [['id' => 109510, 'name_en' => 'Balua', 'name_bn' => 'বালুয়া']]],
    ];
    if (!isset($chain[$level])) {
        return vwb_app_err('bad_level', 'ভূগোলের স্তর সঠিক নয় (division/district/upazila/union)।');
    }
    return vwb_app_ok(['level' => $level, 'parent' => $parent, 'items' => $chain[$level][$parent] ?? []]);
}

/** Government bank / branch lists, proxied via the shared bc_curl transport. */
function vwb_app_govt_list(string $path, array $query): array
{
    $shared = dirname(__DIR__, 3) . '/src/bdris_client.php';
    if (is_file($shared)) {
        require_once $shared;
    }
    if (!function_exists('bc_curl')) {
        return vwb_app_err('upstream_unavailable', 'সরকারি সার্ভারে সংযোগ পাওয়া যাচ্ছে না।', 502);
    }
    $url = 'https://dwavwb.gov.bd/vwb/' . $path;
    if (!empty($query)) {
        $url .= '?' . http_build_query($query);
    }
    try {
        [$status, $head, $body] = bc_curl($url, ['timeout' => 30, 'connect_timeout' => 15], 'সরকারি সার্ভারে সংযোগ ব্যর্থ: ');
    } catch (Throwable $e) {
        return vwb_app_err('upstream_unavailable', 'সরকারি সার্ভারে সংযোগ পাওয়া যাচ্ছে না।', 502);
    }
    if ($status !== 200) {
        return vwb_app_err('upstream_unavailable', 'সরকারি সার্ভার থেকে তালিকা পাওয়া যায়নি।', 502);
    }
    $decoded = json_decode((string) $body, true);
    if (!is_array($decoded)) {
        return vwb_app_err('upstream_unavailable', 'সরকারি সার্ভার থেকে তালিকা পাওয়া যায়নি।', 502);
    }
    return vwb_app_ok(['items' => $decoded]);
}

function vwb_app_action_branches(array $data): array
{
    $bank = (int) ($data['bank'] ?? $data['bankId'] ?? 0);
    $district = (int) ($data['district'] ?? $data['districtId'] ?? 0);
    if ($bank <= 0) {
        return vwb_app_err('bad_bank', 'ব্যাংক নির্বাচন করুন।');
    }
    return vwb_app_govt_list('branch/get-branch-list', ['bankId' => $bank, 'districtId' => $district]);
}

function vwb_app_action_banks(array $data): array
{
    return vwb_app_govt_list('bank/get-bank-list', []);
}

/** Per-user grant — admin only. {user_id} or {email}, {access: 0|1}. */
function vwb_app_action_grant(array $data): array
{
    if (!vwb_app_is_admin()) {
        return vwb_app_err('forbidden', 'শুধুমাত্র Admin অনুমতি দিতে পারবেন।', 403);
    }
    if (!vwb_app_csrf_ok($data)) {
        return vwb_app_err('csrf', 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পাতা রিফ্রেশ করে আবার চেষ্টা করুন।', 419);
    }
    $access = vwb_app_bool($data['access'] ?? 0);
    $db = vwb_app_db();
    $userId = (int) ($data['user_id'] ?? 0);
    if ($userId <= 0 && !empty($data['email'])) {
        $st = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $st->execute([trim((string) $data['email'])]);
        $found = $st->fetch(PDO::FETCH_ASSOC);
        $userId = $found !== false ? (int) $found['id'] : 0;
    }
    if ($userId <= 0) {
        return vwb_app_err('bad_user', 'ব্যবহারকারী পাওয়া যায়নি।');
    }
    $st = $db->prepare('UPDATE users SET vwb_access = ? WHERE id = ?');
    $st->execute([$access, $userId]);
    if ($st->rowCount() !== 1) {
        return vwb_app_err('not_found', 'ব্যবহারকারী পাওয়া যায়নি।', 404);
    }
    return vwb_app_ok(['user_id' => $userId, 'access' => $access]);
}

/** Granted users — admin only. */
function vwb_app_action_grants(array $data): array
{
    if (!vwb_app_is_admin()) {
        return vwb_app_err('forbidden', 'শুধুমাত্র Admin তালিকা দেখতে পারবেন।', 403);
    }
    $db = vwb_app_db();
    $st = $db->query("SELECT id, fullname, email FROM users WHERE vwb_access = 1 ORDER BY fullname ASC LIMIT 200");
    $rows = [];
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = ['id' => (int) $r['id'], 'name' => $r['fullname'], 'email' => $r['email']];
    }
    return vwb_app_ok(['grants' => $rows]);
}

/* ------------------------------------------------------------------ */
/* Dispatcher + entry point                                            */
/* ------------------------------------------------------------------ */

function vwb_app_dispatch(string $action, array $data, string $method = 'GET'): array
{
    $reads = [
        'meta' => 'vwb_app_action_meta', 'list' => 'vwb_app_action_list',
        'get' => 'vwb_app_action_get', 'check' => 'vwb_app_action_check',
        'geo' => 'vwb_app_action_geo', 'branches' => 'vwb_app_action_branches',
        'banks' => 'vwb_app_action_banks', 'grants' => 'vwb_app_action_grants',
        'balance' => 'vwb_app_action_balance',
    ];
    $writes = [
        'save' => 'vwb_app_action_save', 'delete' => 'vwb_app_action_delete',
        'submission' => 'vwb_app_action_submission', 'grant' => 'vwb_app_action_grant',
    ];
    if (isset($reads[$action])) {
        return $reads[$action]($data);
    }
    if (isset($writes[$action])) {
        if (strtoupper($method) !== 'POST') {
            return vwb_app_err('method', 'এই কাজের জন্য POST লাগবে।', 405);
        }
        return $writes[$action]($data);
    }
    return vwb_app_err('bad_action', 'অজানা কাজ: ' . $action, 404);
}

// Entry point — only when this file itself is the requested script.
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $input = [];
    if (strtoupper($method) === 'POST') {
        $raw = file_get_contents('php://input');
        $decoded = $raw !== false && $raw !== '' ? json_decode($raw, true) : null;
        $input = is_array($decoded) ? $decoded : $_POST;
    }
    $action = (string) ($_GET['action'] ?? $input['action'] ?? '');
    $data = is_array($input['data'] ?? null) ? $input['data'] : $input;
    if (strtoupper($method) !== 'POST') {
        $data = $_GET;
        $data['action'] = $action;
    }
    $result = vwb_app_dispatch($action, $data, $method);
    http_response_code((int) $result['http']);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
