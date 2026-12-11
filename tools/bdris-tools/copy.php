<?php
declare(strict_types=1);

/**
 * BDRIS Tools — "আবেদন কপি" (application copy) for birth + correction.
 *
 * Renders the official BDRIS application-print form (জমনি ফরম-১ for
 * birth, জমনি ফরম-৮ for correction) filled from the user's own SAVED
 * application record (cache/apps) — no BDRIS server call is made.
 * Templates in templates/ are the official print HTMLs with the
 * sample person's values replaced by {{placeholders}}.
 *
 * Access mirrors saved.php exactly: guard.php (login + BDRIS Tools
 * grant) and the same ownership rule as sv_app_load() — only the
 * record's owner may open it; an admin may open another user's
 * record only with admin_view=1 (Tool Manager review).
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

require __DIR__ . '/guard.php';
require_once __DIR__ . '/house-ad.php';

function bc_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Latin digits -> Bengali digits (Bengali digits pass through). */
function bc_bn($v): string
{
    return strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

/** Bengali digits -> Latin digits. */
function bc_lat($v): string
{
    return strtr((string) $v, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
}

/**
 * Any saved date string ("12/09/2021", "07/12/2026, 01:39 AM",
 * "2021-09-12", Bengali digits) -> "DD/MM/YYYY" in Bengali digits,
 * exactly as the official forms print dates. '' when unparseable.
 */
function bc_date_bn($v): string
{
    $s = bc_lat(trim((string) $v));
    if ($s === '') {
        return '';
    }
    if (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})~', $s, $m)) {
        return bc_bn(sprintf('%02d/%02d/%04d', (int) $m[3], (int) $m[2], (int) $m[1]));
    }
    if (preg_match('~(\d{1,2})/(\d{1,2})/(\d{4})~', $s, $m)) {
        return bc_bn(sprintf('%02d/%02d/%04d', (int) $m[1], (int) $m[2], (int) $m[3]));
    }
    return '';
}

function bc_notice(string $msg, int $code = 404, bool $withAd = false): void
{
    http_response_code($code);
    header('Content-Type: text/html; charset=UTF-8');
    // House ad only where the caller asks for it (the death-copy
    // notice) — never on the official print forms or error notices.
    $adHtml = '';
    if ($withAd) {
        ob_start();
        bt_house_ad('copy-death-notice');
        $adHtml = '<div style="max-width:720px;margin:16px auto 0;">' . (string) ob_get_clean() . '</div>';
    }
    // Preview notice cards: amber icon disc (search_off for a missing
    // record, info for the not-yet-available notice), bold message,
    // plain back button. Chrome only — no form content lives here.
    $icon = str_contains($msg, 'এখনো চালু হয়নি') ? 'info' : 'search_off';
    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>আবেদন কপি</title>'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">'
        . '<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">'
        . '<style>body{font-family:\'Anek Bangla\',system-ui,-apple-system,\'Segoe UI\',sans-serif;background:#eef1f6;margin:0;padding:40px 16px}.mi{font-family:\'Material Icons Round\';font-weight:normal;font-style:normal;line-height:1;letter-spacing:normal;text-transform:none;display:inline-block;white-space:nowrap;direction:ltr;-webkit-font-smoothing:antialiased}.bc-notice{max-width:520px;margin:0 auto;background:#fff;border:1px solid #e4e8f0;border-radius:16px;box-shadow:0 18px 40px -30px rgba(10,37,64,.35);padding:30px 28px;text-align:center}.bc-notice-ic{width:56px;height:56px;border-radius:50%;background:#fef3c7;color:#d97706;display:grid;place-items:center;margin:0 auto 14px}.bc-notice-ic .mi{font-size:28px}.bc-notice p{font-size:16px;font-weight:600;color:#141a26;margin:0 0 18px}.bc-notice a{display:inline-flex;align-items:center;gap:7px;min-height:44px;padding:8px 16px;border:1px solid #e4e8f0;border-radius:9px;background:#fff;color:#141a26;font-weight:600;font-size:14px;text-decoration:none}</style></head>'
        . '<body><div class="bc-notice">'
        . '<span class="bc-notice-ic"><span class="mi" aria-hidden="true">' . $icon . '</span></span>'
        . '<p>' . bc_h($msg) . '</p>'
        . '<a href="saved.php"><span class="mi" aria-hidden="true">arrow_back</span>সংরক্ষিত আবেদনে ফিরে যান</a>'
        . '</div>' . $adHtml . '</body></html>';
    exit;
}

/** Sonatola office list (union names + ward id -> ward no), same file the forms use. */
function bc_offices(): array
{
    static $offices = null;
    if ($offices === null) {
        $j = json_decode((string) @file_get_contents(__DIR__ . '/sonatola-offices.json'), true);
        $offices = is_array($j['offices'] ?? null) ? $j['offices'] : [];
    }
    return $offices;
}

function bc_office_by_id(int $id): ?array
{
    foreach (bc_offices() as $o) {
        if ((int) ($o['id'] ?? 0) === $id) {
            return $o;
        }
    }
    return null;
}

/** "বালুয়া, সোনাতলা, বগুড়া, রাজশাহী বিভাগ, বাংলাদেশ" style chain for a union name. */
function bc_chain(string $unionBn): string
{
    $unionBn = trim($unionBn);
    return $unionBn === '' ? '' : $unionBn . ', সোনাতলা, বগুড়া, রাজশাহী বিভাগ, বাংলাদেশ';
}

/** Split a saved full address chain into parts, dropping country/division tails (mirrors saved.php sv_addr_chain). */
function bc_addr_chain(string $addr): array
{
    $p = array_values(array_filter(array_map('trim', explode(',', $addr)), 'strlen'));
    $last = $p ? mb_strtolower((string) end($p)) : '';
    if ($last === 'বাংলাদেশ' || $last === 'bangladesh') {
        array_pop($p);
    }
    $last = $p ? (string) end($p) : '';
    if ($last !== '' && preg_match('/(বিভাগ|division)\s*$/iu', $last)) {
        array_pop($p);
    }
    return $p;
}

// ---------------------------------------------------------------- load
$key = trim((string) ($_GET['id'] ?? ''));
$app = bt_app_get($key);
if (!is_array($app)) {
    bc_notice('আবেদনটি পাওয়া যায়নি।');
}
// Ownership — identical rule to saved.php sv_app_load().
if ((int) ($app['user_id'] ?? 0) !== bt_my_user_id()) {
    if (!(is_admin() && (string) ($_GET['admin_view'] ?? '') === '1')) {
        bc_notice('আবেদনটি পাওয়া যায়নি।');
    }
}

$kind = (string) ($app['kind'] ?? 'birth');
if ($kind === 'death') {
    bc_notice('মৃত্যু নিবন্ধন আবেদনের কপি এখনো চালু হয়নি।', 200, true);
}
if ($kind !== 'birth' && $kind !== 'correction') {
    bc_notice('আবেদনটি পাওয়া যায়নি।');
}

$v = static function (string $k) use ($app): string {
    return trim((string) ($app[$k] ?? ''));
};

$fill = [];

// ---------------------------------------------------------------- birth
if ($kind === 'birth') {
    $unionBn = $v('office_union_bn');
    $officeRow = bc_office_by_id((int) ($app['office_union_id'] ?? 0));
    if ($unionBn === '' && $officeRow !== null) {
        $unionBn = (string) ($officeRow['bn'] ?? '');
    }
    $unionEn = $officeRow !== null ? (string) ($officeRow['en'] ?? '') : '';

    $office = $v('office');
    if ($office !== '' && !str_contains($office, ',') && $unionBn !== '') {
        $office .= ', ' . bc_chain($unionBn);
    } elseif ($office === '' && $unionBn !== '') {
        $office = $unionBn . ' ইউনিয়ন পরিষদ, ' . bc_chain($unionBn);
    }

    $bnParts = bc_addr_chain($v('address_bn'));
    $enParts = bc_addr_chain($v('address_en'));
    $bnN = count($bnParts);
    $enN = count($enParts);

    $gender = $v('gender');
    $isMale = in_array($gender, ['পুরুষ', 'MALE', 'Male', 'male'], true);
    $isFemale = in_array($gender, ['মহিলা', 'FEMALE', 'Female', 'female', 'নারী'], true);
    $isThird = !$isMale && !$isFemale && $gender !== '';
    $chk = static fn(bool $on): string => $on ? ' checked="checked"' : '';

    $relMap = [
        'পিতা' => 'father', 'FATHER' => 'father',
        'মাতা' => 'mother', 'MOTHER' => 'mother',
        'নিজ' => 'self', 'নিজে' => 'self', 'SELF' => 'self',
        'দাদা' => 'pgf', 'GRANDFATHER' => 'pgf', 'পিতামহ' => 'pgf',
        'দাদি' => 'pgm', 'GRANDMOTHER' => 'pgm', 'পিতামহী' => 'pgm',
        'নানা' => 'mgf', 'MATERNALGRANDFATHER' => 'mgf', 'মাতামহ' => 'mgf',
        'নানি' => 'mgm', 'MATERNALGRANDMOTHER' => 'mgm', 'মাতামহী' => 'mgm',
        'অভিভাবক' => 'guardian', 'GUARDIAN' => 'guardian',
        'অন্যান্য' => 'others', 'OTHERS' => 'others',
    ];
    $rel = $relMap[$v('relation')] ?? '';
    $relChk = static fn(string $name): string => $chk($rel === $name);

    $fill = [
        '{{application_no}}' => $v('application'),
        '{{office_full}}' => $office,
        '{{name_bn}}' => $v('name_bn'),
        '{{name_en}}' => $v('name_en'),
        '{{dob_bn}}' => bc_date_bn($v('dob')),
        '{{th_child}}' => $v('th_child'),
        '{{gender_male_checked}}' => $chk($isMale),
        '{{gender_female_checked}}' => $chk($isFemale),
        '{{gender_third_checked}}' => $chk($isThird),
        '{{address_bn}}' => $v('address_bn'),
        '{{address_en}}' => $v('address_en'),
        '{{addr_union_bn}}' => $unionBn !== '' ? $unionBn : ($bnN >= 3 ? $bnParts[$bnN - 3] : ''),
        '{{addr_union_en}}' => $unionEn !== '' ? $unionEn : ($enN >= 3 ? $enParts[$enN - 3] : ''),
        '{{addr_upazila_bn}}' => $bnN >= 2 ? $bnParts[$bnN - 2] : '',
        '{{addr_upazila_en}}' => $enN >= 2 ? $enParts[$enN - 2] : '',
        '{{addr_district_bn}}' => $bnN >= 1 ? $bnParts[$bnN - 1] : '',
        '{{addr_district_en}}' => $enN >= 1 ? $enParts[$enN - 1] : '',
        '{{father_name_bn}}' => $v('father_bn'),
        '{{father_name_en}}' => $v('father_en'),
        '{{father_brn}}' => $v('father_ubrn'),
        '{{mother_name_bn}}' => $v('mother_bn'),
        '{{mother_name_en}}' => $v('mother_en'),
        '{{mother_brn}}' => $v('mother_ubrn'),
        '{{applicant_name}}' => $v('applicant_name'),
        '{{applicant_address}}' => $v('address_en'),
        '{{applicant_brn}}' => $v('applicant_brn'),
        '{{rel_father_checked}}' => $relChk('father'),
        '{{rel_mother_checked}}' => $relChk('mother'),
        '{{rel_self_checked}}' => $relChk('self'),
        '{{rel_pgf_checked}}' => $relChk('pgf'),
        '{{rel_pgm_checked}}' => $relChk('pgm'),
        '{{rel_mgf_checked}}' => $relChk('mgf'),
        '{{rel_mgm_checked}}' => $relChk('mgm'),
        '{{rel_guardian_checked}}' => $relChk('guardian'),
        '{{rel_others_checked}}' => $relChk('others'),
        '{{submitted_date_bn}}' => bc_date_bn($v('submitted_at')),
        '{{payment_receipt_no}}' => $v('payment_receipt_no'),
        '{{deadline_bn}}' => bc_date_bn($v('deadline')),
    ];
    $tplFile = __DIR__ . '/templates/birth-copy.html';
    $title = 'Birth Application Print';
}

// ------------------------------------------------------------ correction
if ($kind === 'correction') {
    // Official Bengali field names, verbatim from the BDRIS print page.
    $fieldBn = [
        'permAddrEn' => 'স্থায়ী ঠিকানা (ইংরেজিতে)',
        'personLastNameBn' => 'নামের দ্বিতীয় অংশ (বাংলা)',
        'gender' => 'লিঙ্গ',
        'prsntAddrLocationId' => 'বর্তমান ঠিকানার লোকেশন',
        'personNameEn' => 'নাম ( ইংরেজি )',
        'birthPlaceEn' => 'জন্মস্থান (ইংরেজিতে)',
        'fatherNameEn' => 'পিতার নাম ( ইংরেজি )',
        'motherNameEn' => 'মাতার নাম ( ইংরেজি )',
        'personFirstNameEn' => 'নামের প্রথম অংশ (ইংরেজি)',
        'personBirthDate' => 'জন্ম তারিখ',
        'personLastNameEn' => 'নামের দ্বিতীয় অংশ (ইংরেজি)',
        'prsntAddrBn' => 'বর্তমান ঠিকানা (বাংলায়)',
        'motherNationality' => 'মাতার জাতীয়তা',
        'thChild' => 'কততম সন্তান',
        'prsntAddrWardInPaurasavaOrUnion' => 'বর্তমান ঠিকানার ওয়ার্ড',
        'permAddrBn' => 'স্থায়ী ঠিকানা (বাংলায়)',
        'permAddrWardInPaurasavaOrUnion' => 'স্থায়ী ঠিকানার ওয়ার্ড',
        'personFirstNameBn' => 'নামের প্রথম অংশ (বাংলা)',
        'personNationality' => 'জাতীয়তা',
        'birthPlaceLocationId' => 'জন্মস্থানের লোকেশন',
        'personNameBn' => 'নাম ( বাংলা )',
        'fatherNameBn' => 'পিতার নাম ( বাংলা )',
        'birthPlaceBn' => 'জন্মস্থান (বাংলায়)',
        'motherNameBn' => 'মাতার নাম ( বাংলা )',
        'fatherNationality' => 'পিতার জাতীয়তা',
        'permAddrLocationId' => 'স্থায়ী ঠিকানার লোকেশন',
        'birthPlaceWardInPaurasavaOrUnion' => 'জন্মস্থানের ওয়ার্ড',
        'prsntAddrEn' => 'বর্তমান ঠিকানা (ইংরেজিতে)',
    ];
    $addrIds = [
        'birthPlaceLocationId', 'birthPlaceWardInPaurasavaOrUnion', 'birthPlaceEn', 'birthPlaceBn',
        'permAddrLocationId', 'permAddrWardInPaurasavaOrUnion', 'permAddrEn', 'permAddrBn',
        'prsntAddrLocationId', 'prsntAddrWardInPaurasavaOrUnion', 'prsntAddrEn', 'prsntAddrBn',
    ];

    $unionBn = $v('office_union_bn');
    $officeRow = bc_office_by_id((int) ($app['office_union_id'] ?? 0));
    if ($unionBn === '' && $officeRow !== null) {
        $unionBn = (string) ($officeRow['bn'] ?? '');
    }
    $officeAddr = bc_chain($unionBn);
    $officeName = $v('office');
    if ($officeName === '' && $unionBn !== '') {
        $officeName = $unionBn . ' ইউনিয়ন পরিষদ';
    }
    if ($officeAddr === '') {
        $officeAddr = $officeName;
    }

    // Ward id (e.g. 30477) -> "ওয়ার্ড - 7" as the official form prints it.
    $wardLabel = static function (string $val) use ($v): string {
        $val = trim($val);
        if ($val === '' || str_contains($val, 'ওয়ার্ড')) {
            return $val;
        }
        if (preg_match('/^\d+$/', bc_lat($val))) {
            $n = (int) bc_lat($val);
            if ($n > 31) {
                foreach (bc_offices() as $o) {
                    foreach (($o['wards'] ?? []) as $w) {
                        if ((int) ($w['id'] ?? 0) === $n) {
                            return 'ওয়ার্ড - ' . (int) ($w['no'] ?? 0);
                        }
                    }
                }
                return $val;
            }
            return 'ওয়ার্ড - ' . $n;
        }
        return $val;
    };

    $items = is_array($app['corrections'] ?? null) ? $app['corrections'] : [];
    if (!$items) {
        // Older/leaner records: rebuild items from the corrected_* fields.
        $fall = [
            'personNameBn' => $v('corrected_name_bn'),
            'personNameEn' => $v('corrected_name_en'),
            'personBirthDate' => $v('corrected_dob'),
            'gender' => $v('corrected_gender'),
            'fatherNameBn' => $v('corrected_father_bn'),
            'fatherNameEn' => $v('corrected_father_en'),
            'motherNameBn' => $v('corrected_mother_bn'),
            'motherNameEn' => $v('corrected_mother_en'),
            'thChild' => $v('corrected_th_child'),
            'personNationality' => $v('corrected_nationality'),
            'personNid' => $v('corrected_nid'),
            'passportNumber' => $v('corrected_passport'),
        ];
        foreach ($fall as $fid => $fval) {
            if ($fval !== '') {
                $items[] = ['id' => $fid, 'val' => $fval, 'reason' => $v('correction_details')];
            }
        }
    }

    $rows = '';
    foreach ($items as $it) {
        if (!is_array($it)) {
            continue;
        }
        $fid = (string) ($it['id'] ?? '');
        $label = $fieldBn[$fid] ?? (string) ($it['label'] ?? $fid);
        $val = trim((string) ($it['val'] ?? ''));
        if (str_ends_with($fid, 'LocationId')) {
            // Saved val is the numeric office id; the form prints the place chain.
            $val = $officeAddr !== '' ? $officeAddr : $val;
        } elseif (str_contains($fid, 'WardInPaurasavaOrUnion')) {
            $val = $wardLabel($val);
        } elseif ($fid === 'gender') {
            $val = ['MALE' => 'পুরুষ', 'FEMALE' => 'মহিলা', 'THIRD_GENDER' => 'তৃতীয় লিঙ্গ'][$val] ?? $val;
        }
        // The official copy prints no cause for the address group; other
        // items carry the operator's reason (default cause 2 text).
        $reason = '';
        if (!in_array($fid, $addrIds, true)) {
            $reason = trim((string) ($it['reason'] ?? ''));
            if ($reason === '' && (string) ($it['cause'] ?? '') === '2') {
                $reason = 'ভুল লিপিবদ্ধ করা হয়েছিল';
            }
        }
        $rows .= '<tr><td>' . bc_h($label) . '</td><td>' . bc_h($val) . '</td><td>' . bc_h($reason) . '</td></tr>' . "\n            ";
    }

    $rel = $v('relation');
    $signature = $v('applicant_name');
    if ($signature !== '' && $rel !== '') {
        $signature .= ' (' . $rel . ')';
    }

    $appNo = $v('live_application_no') !== '' ? $v('live_application_no') : $v('application');
    $fill = [
        '{{application_id_bn}}' => bc_bn(bc_lat($appNo)),
        '{{applied_date_bn}}' => bc_date_bn($v('submitted_at')),
        '{{office_name}}' => $officeName,
        '{{office_address}}' => $officeAddr,
        '{{brn_bn}}' => bc_bn(bc_lat($v('brn'))),
        '{{registration_date_bn}}' => bc_date_bn($v('registration_date')),
        '{{name_bn}}' => $v('name_bn'),
        '{{dob_bn}}' => bc_date_bn($v('dob')),
        '{{correction_rows}}' => $rows,
        '{{applicant_signature}}' => $signature,
        '{{applicant_name}}' => $v('applicant_name'),
    ];
    $tplFile = __DIR__ . '/templates/correction-copy.html';
    $title = 'Birth Correction Application Print';
}

// ---------------------------------------------------------------- render
$tpl = @file_get_contents($tplFile);
if ($tpl === false) {
    bc_notice('কপির টেমপ্লেট পাওয়া যায়নি।', 500);
}
// correction_rows and the *_checked attribute tokens are pre-built
// HTML; everything else is escaped text.
$rawKeys = ['{{correction_rows}}'];
foreach (array_keys($fill) as $k) {
    if (str_ends_with($k, '_checked}}')) {
        $rawKeys[] = $k;
    }
}
$raw = [];
foreach ($rawKeys as $k) {
    if (array_key_exists($k, $fill)) {
        $raw[$k] = $fill[$k];
        unset($fill[$k]);
    }
}
foreach ($fill as $k => $val) {
    $fill[$k] = bc_h($val);
}
$fill = array_merge($fill, $raw);
$html = strtr($tpl, $fill);
// Any placeholder a record could not fill renders blank, never raw.
$html = (string) preg_replace('/\{\{[a-z_]+\}\}/', '', $html);

// Inject the toolbar + auto-print into the standalone form page.
$backUrl = 'saved.php?id=' . rawurlencode($key)
    . ((is_admin() && (string) ($_GET['admin_view'] ?? '') === '1') ? '&admin_view=1' : '');
$toolbar = '<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">'
    . '<style>.bc-toolbar{position:sticky;top:0;z-index:99;display:flex;gap:10px;align-items:center;justify-content:space-between;padding:10px 14px;background:rgba(255,255,255,.94);backdrop-filter:blur(8px);border-bottom:1px solid #e4e8f0;font-family:\'Anek Bangla\',system-ui,-apple-system,\'Segoe UI\',sans-serif}.bc-toolbar .mi{font-family:\'Material Icons Round\';font-weight:normal;font-style:normal;font-size:18px;line-height:1;letter-spacing:normal;text-transform:none;display:inline-block;white-space:nowrap;direction:ltr;-webkit-font-smoothing:antialiased}.bc-toolbar button,.bc-toolbar a{display:inline-flex;align-items:center;gap:7px;min-height:44px;padding:7px 15px;font-size:14px;font-weight:600;border-radius:9px;cursor:pointer;text-decoration:none;font-family:inherit}.bc-toolbar button{background:linear-gradient(135deg,#0f66d0 0%,#1e4fe0 100%);color:#fff;border:0;box-shadow:0 6px 14px -8px rgba(22,119,255,.55)}.bc-toolbar a{background:#fff;color:#141a26;border:1px solid #e4e8f0}@media print{.bc-toolbar{display:none!important}}</style>'
    . '<div class="bc-toolbar"><a href="' . bc_h($backUrl) . '"><span class="mi" aria-hidden="true">arrow_back</span>ফিরে যান</a><button type="button" onclick="window.print()"><span class="mi" aria-hidden="true">picture_as_pdf</span>প্রিন্ট / PDF</button></div>'
    . '<script>window.addEventListener(\'load\',function(){setTimeout(function(){window.print();},250);});</script>';
$pos = stripos($html, '<body');
if ($pos !== false) {
    $end = strpos($html, '>', $pos);
    if ($end !== false) {
        $html = substr($html, 0, $end + 1) . $toolbar . substr($html, $end + 1);
    }
}
$html = str_replace('<html lang="en">', '<html lang="bn">', $html);

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
echo $html;
