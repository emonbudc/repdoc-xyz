<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_login();
if (!is_admin() && !is_udc()) {
    redirect(repdoc_url('Entrepreneur/apply/'));
}
repdoc_security_headers();
require __DIR__ . '/afrs.php';

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$panelUrl = repdoc_panel_home();
$me = current_user();
$userId = (int) ($me['id'] ?? 0);
$isAdmin = is_admin();
$toolKey = 'nid_face';
$toolPrices = tool_prices();
$toolRow = $toolPrices[$toolKey] ?? ['price' => 0, 'active' => 1];
$price = (int) ($toolRow['price'] ?? 0);
$toolActive = (int) ($toolRow['active'] ?? 1) === 1;
$balance = user_balance($userId);
$hasSub = user_has_active_subscription($userId);
$subUntil = $hasSub ? user_subscription_until($userId) : null;
$subOnly = repdoc_subscription_only();
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$csrfOk = !$isPost || csrf_verify((string)($_POST['csrf_token'] ?? ''));
$urlValue = $isPost ? trim((string)($_POST['url'] ?? '')) : '';
$formUrl = $urlValue;

// ── Shell context (same pattern as genaretor/nid + BDRIS Tools) ──
$gName      = $me
    ? (trim((string)($me['fullname'] ?? '')) !== '' ? (string)$me['fullname'] : (string)($me['email'] ?? ''))
    : '';
$gPhoto     = $me ? repdoc_profile_photo_url($userId) : '';
$gAvatar    = 'https://repdoc.xyz' . ($gPhoto !== '' ? $gPhoto : repdoc_url($isAdmin ? 'admin/assets/image/avatar.svg?v=2' : 'src/assets/image/avatar-udc.svg?v=2')); // absolute apex: tools-host /admin/* 301 chain broke the avatar on phones
$gPanelHome = $isAdmin ? repdoc_url('admin/index.php') : repdoc_url('Entrepreneur/panel/index.php');
$gProfile   = $isAdmin ? repdoc_url('admin/profile.php') : repdoc_url('Entrepreneur/panel/profile.php');
$gRoleTag   = $isAdmin ? 'Admin' : 'UDC Panel';
$gLogout    = repdoc_url('public/logout.php');
$gSite      = repdoc_url('');
$gLogo      = repdoc_url('tools/bdris-tools/assets/repdoc/logo.png');
$gTools     = repdoc_url('tools/bdris-tools/');

// Footer last-updated date (owner rule): latest mtime of this page,
// the shared shell CSS and this tool's JS, in Bangla (Dhaka).
$gUpdatedTs = max(
    (int)@filemtime(__FILE__),
    (int)@filemtime(dirname(__DIR__, 2) . '/genaretor/assets/gen-shell.css'),
    (int)@filemtime(__DIR__ . '/assets/app.js')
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

// Ajax run (JSON) + exactly-once guard, same pattern as
// genaretor/nid: each form render carries a random idempotency
// key; a finished run stores its result in the session under a
// random token and remembers key → token, so a retry after a
// lost response (or a refresh re-POST) returns the same result
// instead of running — and charging — again. The charge ref is
// also derived from the key, so charge_tool()'s own ref dedup
// is a second line of defence. JS-off native POST is unchanged
// and still renders the result directly.
$nfIsAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
$nfIdem = bin2hex(random_bytes(16));

function nf_json_exit(array $payload): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nf_result_store(): array
{
    $store = $_SESSION['nidface_results'] ?? [];
    if (!is_array($store)) $store = [];
    $now = time();
    foreach ($store as $tok => $row) {
        if (!is_array($row) || (int) ($row['expires'] ?? 0) < $now) unset($store[$tok]);
    }
    return $store;
}

if (!$toolActive) {
    $error = 'এই টুলটি বর্তমানে বন্ধ আছে। অ্যাডমিন প্যানেল থেকে অ্যাডমিন এটি চালু করতে পারবেন।';
} elseif ($isPost && !$csrfOk) {
    $error = 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
} else {
    $error = null;
}
$result = null;
$canRun = $toolActive && ($isAdmin || $hasSub || (!$subOnly && ($price <= 0 || $balance >= $price)));

// Ajax success lands here: ?result=TOKEN re-renders the finished
// run from the session (refresh-safe, never re-runs/re-charges).
if (!$isPost && isset($_GET['result']) && is_string($_GET['result'])) {
    $nfStore = nf_result_store();
    $_SESSION['nidface_results'] = $nfStore;
    $nfRow = $nfStore[$_GET['result']] ?? null;
    if (is_array($nfRow) && is_array($nfRow['result'] ?? null)) {
        $result = $nfRow['result'];
        $error = isset($nfRow['error']) && is_string($nfRow['error']) && $nfRow['error'] !== ''
            ? $nfRow['error'] : null;
        $formUrl = '';
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    } else {
        $error = 'ফলাফলের লিংকটির মেয়াদ শেষ হয়ে গেছে — আবার রান করুন।';
    }
}

if ($isPost && $nfIsAjax && $error !== null) {
    nf_json_exit(['ok' => false, 'error' => $error, 'field' => '', 'csrf_token' => csrf_token()]);
}

// Exactly-once: this idempotency key already finished a run
// (lost Ajax response / refresh re-POST) — return that result
// without running or charging again.
$nfPostedIdem = $isPost ? (string) ($_POST['nf_idem'] ?? '') : '';
if ($isPost && $csrfOk && $toolActive && preg_match('/^[a-f0-9]{32}$/', $nfPostedIdem)) {
    $nfProcessed = $_SESSION['nidface_processed'] ?? [];
    $nfDoneToken = is_array($nfProcessed) ? (string) ($nfProcessed[hash('sha256', $nfPostedIdem)] ?? '') : '';
    if ($nfDoneToken !== '' && isset(nf_result_store()[$nfDoneToken])) {
        if ($nfIsAjax) {
            nf_json_exit(['ok' => true, 'redirect' => 'index.php?result=' . $nfDoneToken, 'csrf_token' => csrf_token()]);
        }
        header('Location: index.php?result=' . $nfDoneToken);
        exit;
    }
}

if ($isPost && $csrfOk && $toolActive) {
    set_time_limit(180);
    $started = microtime(true);
    $steps = [];
    $mqttLog = [];
    $job = '';
    $fp = null;
    $buf = '';
    $photoLabel = 'ডিফল্ট ফেস ফটো';
    $charged = 0;
    $chargeError = false;

    try {
        if ($urlValue === '') {
            throw new RuntimeException('আগে ওয়ালেট লিংক পেস্ট করুন বা QR আপলোড করুন।');
        }

        $t = microtime(true);
        $info = afrs_decrypt($urlValue);
        $job = $info['jobId'];
        $steps[] = ['লিংক ডিক্রিপ্ট', 'ok', 'জব ' . afrs_mask($job), (int)round((microtime(true) - $t) * 1000)];

        $photoPath = REPDOC_LOVE . '/nid/face.jpg';
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('ছবি আপলোড সম্পূর্ণ হয়নি।');
            }
            if ((int)$_FILES['photo']['size'] > 8 * 1024 * 1024) {
                throw new RuntimeException('ফেস ছবিটি 8 MB-র নিচে রাখুন।');
            }
            $tmp = (string)$_FILES['photo']['tmp_name'];
            $infoImg = @getimagesize($tmp);
            if (!$infoImg || ($infoImg['mime'] ?? '') !== 'image/jpeg') {
                throw new RuntimeException('JPEG ফেস ছবি ব্যবহার করুন।');
            }
            $photoPath = $tmp;
            $photoLabel = (string)$_FILES['photo']['name'];
        }

        $bytes = file_get_contents($photoPath);
        if ($bytes === false || strlen($bytes) < 1000) {
            throw new RuntimeException('ফেস ছবিটি পড়া যায়নি।');
        }

        // Ref derived from the idempotency key (was random per POST,
        // so a retry could charge twice): charge_tool() dedups a
        // repeated ref for the same user.
        $nfRef = preg_match('/^[a-f0-9]{32}$/', $nfPostedIdem)
            ? 'nidface_' . substr(hash('sha256', $nfPostedIdem), 0, 16)
            : 'nidface_' . bin2hex(random_bytes(8));
        $charge = charge_tool($toolKey, $nfRef);
        if (!$charge['ok']) {
            $chargeError = true;
            throw new RuntimeException((string) $charge['message']);
        }
        $charged = (int) ($charge['charged'] ?? 0);

        $t = microtime(true);
        [$fp, $buf, $mqttError] = afrs_mqtt_connect($job);
        if ($fp) {
            $steps[] = ['লাইভ স্ট্যাটাস খোলা', 'ok', 'MQTT-তে সাবস্ক্রাইব হয়েছে', (int)round((microtime(true) - $t) * 1000)];
        } else {
            $steps[] = ['লাইভ স্ট্যাটাস খোলা', 'warn', (string)$mqttError, (int)round((microtime(true) - $t) * 1000)];
        }

        $t = microtime(true);
        [$code, $body, $curlError] = afrs_put($info['upload'], $bytes);
        if ($code !== 200) {
            throw new RuntimeException('ছবি আপলোড ব্যর্থ হয়েছে — HTTP ' . $code . ($curlError !== '' ? ' — ' . $curlError : ''));
        }
        $steps[] = ['ফেস আপলোড', 'ok', 'HTTP 200 · ' . number_format(strlen($bytes)) . ' বাইট', (int)round((microtime(true) - $t) * 1000)];

        $t = microtime(true);
        [$code, $body, $curlError] = afrs_commence($job);
        if ($code !== 202 && $code !== 200) {
            throw new RuntimeException('কমেন্স ব্যর্থ হয়েছে — HTTP ' . $code . ($curlError !== '' ? ' — ' . $curlError : ''));
        }
        $steps[] = ['জব কমেন্স', 'ok', 'HTTP ' . $code, (int)round((microtime(true) - $t) * 1000)];

        $final = null;
        if ($fp) {
            $t = microtime(true);
            $final = afrs_mqtt_wait($fp, $buf, 75, $mqttLog);
            afrs_mqtt_close($fp);
            $fp = null;
            $finalState = $final === null ? 'warn' : (strtoupper($final) === 'MATCH' ? 'ok' : 'warn');
            $steps[] = [
                'ফেস ম্যাচ',
                $finalState,
                $final ?? '৭৫ সেকেন্ডের মধ্যে কোনো ফাইনাল স্ট্যাটাস আসেনি',
                (int)round((microtime(true) - $t) * 1000),
            ];
        } else {
            $steps[] = ['ফেস ম্যাচ', 'warn', 'MQTT পাওয়া যাচ্ছে না — ক্লেইম ট্যাবটি লক্ষ্য করুন', 0];
        }

        $result = [
            'job' => $job,
            'final' => $final,
            'steps' => $steps,
            'mqtt' => $mqttLog,
            'elapsed' => microtime(true) - $started,
            'photo' => $photoLabel,
            'charged' => $charged,
            'failed' => false,
        ];
        log_usage($userId, $toolKey, 'ok', 'job:' . afrs_mask($job) . ' final:' . ($final ?? 'none') . ' charged:' . $charged);
        $formUrl = '';
    } catch (Throwable $e) {
        if ($fp) {
            afrs_mqtt_close($fp);
        }
        $error = $e->getMessage();
        $result = [
            'job' => $job,
            'final' => null,
            'steps' => $steps,
            'mqtt' => $mqttLog,
            'elapsed' => microtime(true) - $started,
            'photo' => $photoLabel,
            'charged' => $charged,
            'failed' => true,
        ];
        if (!$chargeError) {
            log_usage($userId, $toolKey, 'error', 'run-failed:' . mb_substr((string) $e->getMessage(), 0, 180));
        }
    }

    // Remember the finished run in the session so the Ajax
    // redirect (and any retry/refresh re-POST with the same
    // idempotency key) re-renders it without a second run/charge.
    // A failure before charging (bad link/photo, charge denied)
    // answers Ajax with a popup error instead — nothing was
    // charged, so the next try is a fresh attempt.
    $nfPreChargeFail = !empty($result['failed']) && (int) ($result['charged'] ?? 0) === 0
        && (string) ($result['job'] ?? '') === '';
    if ($nfIsAjax && $nfPreChargeFail) {
        $nfField = '';
        $nfMsg = (string) $error;
        if (str_contains($nfMsg, 'ছবি') || str_contains($nfMsg, 'photo') || str_contains($nfMsg, 'JPEG') || str_contains($nfMsg, '8 MB')) {
            $nfField = 'photo';
        } elseif (str_contains($nfMsg, 'ওয়ালেট') || str_contains($nfMsg, 'টোকেন') || str_contains($nfMsg, 'wallet') || str_contains($nfMsg, 'QR')
            || str_contains($nfMsg, 'Token') || str_contains($nfMsg, 'token')) {
            $nfField = 'url';
        }
        nf_json_exit(['ok' => false, 'error' => $nfMsg, 'field' => $nfField, 'csrf_token' => csrf_token()]);
    }
    $nfResultToken = bin2hex(random_bytes(16));
    $nfStore = nf_result_store();
    $nfStore[$nfResultToken] = [
        'result' => $result,
        'error' => $error,
        'expires' => time() + 1800,
    ];
    $_SESSION['nidface_results'] = array_slice($nfStore, -5, null, true);
    if (preg_match('/^[a-f0-9]{32}$/', $nfPostedIdem)) {
        $nfProcessed = $_SESSION['nidface_processed'] ?? [];
        if (!is_array($nfProcessed)) $nfProcessed = [];
        $nfProcessed[hash('sha256', $nfPostedIdem)] = $nfResultToken;
        $_SESSION['nidface_processed'] = array_slice($nfProcessed, -5, null, true);
    }
    if ($nfIsAjax) {
        nf_json_exit(['ok' => true, 'redirect' => 'index.php?result=' . $nfResultToken, 'csrf_token' => csrf_token()]);
    }
    // Native JS-off POST renders the result directly below, as before.
}

$final = $result['final'] ?? null;
$isMatch = $final !== null && strtoupper((string)$final) === 'MATCH';
$claimUrl = $final !== null
    ? 'https://services.nidw.gov.bd/nid-pub/claim-account/v2-afrs-check/' . rawurlencode((string)$final)
    : '';

$broker = [];
foreach (($result['mqtt'] ?? []) as $entry) {
    $value = trim((string)($entry[1] ?? ''));
    if ($value === '' || stripos($value, 'Subscribed') !== false || stripos($value, 'সাবস্ক্রাইব') !== false) {
        continue;
    }
    if (!in_array($value, $broker, true)) {
        $broker[] = $value;
    }
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#0A2540">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title>এনআইডি ফেস ভেরিফিকেশন — Repdoc</title>
<link rel="icon" href="<?= e(repdoc_url('public/favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
<link rel="stylesheet" href="<?= e(repdoc_url('genaretor/assets/gen-shell.css?v=7')) ?>">
<script>/* Rail state before paint, so the sidebar never flashes wide. */
try { if (localStorage.getItem('bdris-tools-rail') === '1') document.documentElement.classList.add('bt-rail'); } catch (e) {}</script>
<script src="assets/jsQR.js?v=1" defer></script>
<script src="assets/app.js?v=3" defer></script>
</head>
<body class="bt-form bt-nidface" data-has-result="<?= $result ? '1' : '0' ?>">
<a class="nf-skip" href="#runPanel">ফর্মে যান</a>
<div class="bt-shell">
<div class="bt-scrim" id="btScrim" hidden></div>

<aside class="bt-sidebar <?= $isAdmin ? 'bt-sidebar-admin' : 'bt-sidebar-udc' ?>" id="btSidebar" aria-label="<?= h($gRoleTag) ?> panel">
  <?php if ($isAdmin): ?>
  <div class="bt-brand-row">
    <a class="bt-brand" href="<?= h($gPanelHome) ?>" aria-label="Repdoc <?= h($gRoleTag) ?> — প্যানেল হোম">
      <img src="<?= h($gLogo) ?>" alt="Repdoc" height="30">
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
  <?php else: ?>
  <a class="bt-brand-udc" href="<?= h($gPanelHome) ?>" aria-label="Repdoc UDC Panel — প্যানেল হোম">
    <img src="<?= h($gLogo) ?>" alt="Repdoc" height="28">
  </a>
  <p class="bt-side-caption">UDC Panel</p>
  <?php endif; ?>

  <nav class="bt-nav" aria-label="BDRIS Tools মেনু">
    <a class="bt-link" href="<?= h($gTools . 'index.php') ?>"><span class="mi" aria-hidden="true">grid_view</span><span class="bt-link-label">ড্যাশবোর্ড</span></a>
    <p class="bt-side-label">আবেদন</p>
    <a class="bt-link" href="<?= h($gTools . 'form.php') ?>"><span class="mi" aria-hidden="true">child_care</span><span class="bt-link-label">জন্ম নিবন্ধন</span></a>
    <a class="bt-link" href="<?= h($gTools . 'death.php') ?>"><span class="mi" aria-hidden="true">church</span><span class="bt-link-label">মৃত্যু নিবন্ধন</span></a>
    <a class="bt-link" href="<?= h($gTools . 'correction.php') ?>"><span class="mi" aria-hidden="true">edit_note</span><span class="bt-link-label">সংশোধন আবেদন</span></a>
    <p class="bt-side-label">রেকর্ড</p>
    <a class="bt-link" href="<?= h($gTools . 'saved.php') ?>"><span class="mi" aria-hidden="true">folder_open</span><span class="bt-link-label">সংরক্ষিত আবেদন</span></a>
    <a class="bt-link" href="<?= h($gTools . 'merge.php') ?>"><span class="mi" aria-hidden="true">merge</span><span class="bt-link-label">রেকর্ড মার্জ</span></a>
    <a class="bt-link" href="<?= h($gTools . 'find/index.php') ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ</span></a>
    <?php if ($isAdmin): ?><a class="bt-link" href="<?= h($gTools . 'find-v2/index.php') ?>"><span class="mi" aria-hidden="true">search</span><span class="bt-link-label">জন্ম সার্চ V2</span></a><?php endif; ?>
    <p class="bt-side-label">জেনারেটর</p>
    <a class="bt-link" href="<?= h(repdoc_url('genaretor/birth/')) ?>"><span class="mi" aria-hidden="true">badge</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="<?= h(repdoc_url('genaretor/birth-v2/')) ?>"><span class="mi" aria-hidden="true">card_membership</span><span class="bt-link-label">জন্ম নিবন্ধন প্রতিলিপি V2</span></a>
    <a class="bt-link" href="<?= h(repdoc_url('genaretor/death/')) ?>"><span class="mi" aria-hidden="true">approval</span><span class="bt-link-label">মৃত্যু নিবন্ধন প্রতিলিপি</span></a>
    <a class="bt-link" href="<?= h(repdoc_url('genaretor/nid/')) ?>"><span class="mi" aria-hidden="true">portrait</span><span class="bt-link-label">জাতীয় পরিচয়পত্র</span></a>
    <p class="bt-side-label">টুলস</p>
    <a class="bt-link is-active" href="<?= h(repdoc_url('tools/nid/')) ?>" aria-current="page"><span class="mi" aria-hidden="true">face</span><span class="bt-link-label">এনআইডি ফেস ভেরিফিকেশন</span></a>
    <a class="bt-link" href="<?= h(repdoc_url('tools/votersearch/')) ?>"><span class="mi" aria-hidden="true">how_to_vote</span><span class="bt-link-label">ভোটার সার্চ</span></a>
  </nav>

  <div class="bt-side-user">
    <a class="bt-side-profile" href="<?= h($gProfile) ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
      <img class="bt-avatar" src="<?= h($gAvatar) ?>" alt="" aria-hidden="true">
      <span class="bt-who"><strong><?= h($gName) ?></strong><span><?= h($gRoleTag) ?></span></span>
    </a>
    <span class="bt-side-actions">
      <a class="bt-icon-btn" href="<?= h($gSite) ?>" aria-label="সাইট দেখুন" title="সাইট দেখুন"><span class="mi" aria-hidden="true">open_in_new</span></a>
      <a class="bt-icon-btn" href="<?= h($gLogout) ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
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
    <a class="bt-topbar-brand" href="<?= h($gPanelHome) ?>" aria-label="Repdoc <?= h($gRoleTag) ?> — প্যানেল হোম">
      <img src="<?= h($gLogo) ?>" alt="Repdoc" height="28">
    </a>
    <p class="bt-topbar-title"><?php if (!$isAdmin): ?>UDC<span class="bt-crumb-sep">/</span><?php endif; ?><span class="bt-crumb-cur">এনআইডি ফেস ভেরিফিকেশন</span></p>
    <div class="bt-topbar-right">
      <a class="bt-icon-btn" href="<?= h($gTools . 'find/index.php') ?>" aria-label="জন্ম রেকর্ড অনুসন্ধান" title="জন্ম রেকর্ড অনুসন্ধান"><span class="mi" aria-hidden="true">search</span></a>
      <a class="bt-topbar-user" href="<?= h($gProfile) ?>" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
        <img class="bt-avatar" src="<?= h($gAvatar) ?>" alt="" aria-hidden="true">
        <span class="bt-who"><strong><?= h($gName) ?></strong></span>
      </a>
      <a class="bt-icon-btn" href="<?= h($gLogout) ?>" aria-label="লগআউট" title="লগআউট"><span class="mi" aria-hidden="true">logout</span></a>
    </div>
  </header>

  <main class="bt-main">
    <div class="bt-marquee-wrap"><?php require dirname(__DIR__) . '/bdris-tools/marquee.php'; ?></div>

    <div class="gen-col">
      <div class="nf-page-head">
        <div>
          <h1>এনআইডি ফেস ভেরিফিকেশন</h1>
          <p>ওয়ালেট লিংক পেস্ট করুন বা QR স্ক্রিনশট আপলোড করুন — ফেস ফটোসহ লাইভ স্ট্যাটাস পান।</p>
        </div>
        <?php if ($isAdmin): ?>
        <a class="btn btn-ghost nf-settings" href="<?= e(repdoc_url('admin/tool-manager.php') . '?tool=nid-face') ?>"><span class="mi" aria-hidden="true">settings</span>সেটিংস</a>
        <?php endif; ?>
      </div>

      <div class="nf-status-row" aria-label="টুলের অবস্থা">
        <span class="nf-chip"><span class="mi" aria-hidden="true">payments</span>প্রতি রান <strong><?= $hasSub ? 'সাবস্ক্রিপশন' : ($price > 0 ? e(number_format($price)) . ' ক্রেডিট' : 'ফ্রি') ?></strong></span>
        <span class="nf-chip"><span class="mi" aria-hidden="true">account_balance_wallet</span>ব্যালেন্স <strong><?= $isAdmin ? 'অ্যাডমিন' : e(number_format($balance)) ?></strong></span>
        <span class="nf-chip"><span class="mi" aria-hidden="true"><?= $toolActive ? 'check_circle' : 'cancel' ?></span>টুল <strong><?= $toolActive ? 'চালু' : 'বন্ধ' ?></strong></span>
      </div>

      <section class="card" id="runPanel" aria-labelledby="t-run">
        <div class="card-head">
          <span class="card-ic"><span class="mi" aria-hidden="true">face</span></span>
          <h2 id="t-run">ওয়ালেট লিংক দিন</h2>
        </div>
        <div class="card-body">
          <p class="nf-card-sub">লিংক পেস্ট করুন, ফেস ফটো বেছে নিন, তারপর রান করুন।</p>
          <?php if ($error && !$result): ?>
          <div class="alert err" role="alert" id="nfServerError"><?= h($error) ?></div>
          <?php elseif ($subOnly && !$isAdmin && !$hasSub): ?>
          <div class="alert err" role="alert">এই টুলটি এখন সাবস্ক্রিপশন-ভিত্তিক — <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন কিনুন</a></div>
          <?php elseif ($price > 0 && !$isAdmin && !$hasSub && $balance < $price): ?>
          <div class="alert err" role="alert">ব্যালেন্স যথেষ্ট নয় — প্রতি রানে <?= number_format($price) ?> ক্রেডিট লাগবে; আপনার ব্যালেন্স <?= number_format($balance) ?>।</div>
          <?php endif; ?>
          <form method="post" action="index.php" enctype="multipart/form-data" id="runForm" novalidate autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="nf_idem" id="nfIdem" value="<?= e($nfIdem) ?>">
            <div class="nf-tabs" role="tablist" aria-label="ইনপুট পদ্ধতি">
              <button type="button" class="nf-tab active" data-tab="url" role="tab" aria-selected="true"><span class="mi" aria-hidden="true">link</span>লিংক পেস্ট</button>
              <button type="button" class="nf-tab" data-tab="qr" role="tab" aria-selected="false"><span class="mi" aria-hidden="true">qr_code_2</span>QR আপলোড</button>
            </div>
            <div class="nf-tab-panel" data-panel="url">
              <div class="nf-input-wrap">
                <textarea id="urlInput" name="url" rows="3" spellcheck="false" class="nf-input" aria-label="ওয়ালেট লিংক" placeholder="https://services.nidw.gov.bd/...frs_token=..."><?= h($formUrl) ?></textarea>
                <button type="button" class="btn btn-ghost nf-paste-btn" id="pasteBtn"><span class="mi" aria-hidden="true">content_paste</span>পেস্ট</button>
              </div>
            </div>
            <div class="nf-tab-panel nf-hidden" data-panel="qr">
              <div class="nf-dropzone" id="dropzone" role="button" tabindex="0" aria-label="QR স্ক্রিনশট আপলোড করুন">
                <input type="file" id="qrFile" accept="image/*" hidden>
                <img class="nf-qr-preview" id="qrPreview" alt="" hidden>
                <span class="nf-drop-icon"><span class="mi" aria-hidden="true">qr_code_scanner</span></span>
                <strong>QR স্ক্রিনশট ছেড়ে দিন</strong>
                <span>অথবা ক্লিক করে ছবি বেছে নিন</span>
                <small>ড্র্যাগ, ক্লিক বা Ctrl+V পেস্ট · ব্রাউজারেই ডিকোড হয়</small>
              </div>
              <div class="nf-decode-status" id="decodeStatus" aria-live="polite"></div>
            </div>
            <div class="nf-photo-row" id="photoRow">
              <div class="nf-photo-thumb" id="photoThumb"><img src="photo.php?thumb=1" alt="ডিফল্ট ফেস ফটো" width="46" height="46"></div>
              <div class="nf-photo-copy"><strong>ফেস ফটো</strong><span id="photoName">ডিফল্ট ফেস ফটো</span></div>
              <label class="btn btn-ghost nf-photo-btn" for="photoInput"><span class="mi" aria-hidden="true">photo_camera</span>পরিবর্তন</label>
              <input type="file" id="photoInput" name="photo" accept="image/jpeg" hidden>
            </div>
            <div class="nf-cost-line<?= (($price > 0 && !$isAdmin && !$hasSub && $balance < $price) || ($subOnly && !$isAdmin && !$hasSub)) ? ' warn' : '' ?>">
              <?php if ($isAdmin): ?>
              অ্যাডমিন — কোনো চার্জ নেই
              <?php elseif ($hasSub): ?>
              সাবস্ক্রিপশন চালু আছে — প্রতি রানে কোনো চার্জ নেই<?php if ($subUntil): ?> · মেয়াদ <strong><?= e(date('d M Y', (int) strtotime((string) $subUntil))) ?></strong> পর্যন্ত<?php endif; ?>
              <?php elseif ($subOnly): ?>
              এই টুলটি সাবস্ক্রিপশন-ভিত্তিক — <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন কিনুন</a>
              <?php elseif ($price > 0): ?>
              প্রতি সাবমিটে <strong><?= number_format($price) ?></strong> ক্রেডিট · ব্যালেন্স <strong><?= number_format($balance) ?></strong>
              <?php else: ?>
              ফ্রি টুল — কোনো চার্জ নেই
              <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-main nf-run-btn" id="runBtn"<?= $canRun ? '' : ' disabled' ?>>
              <span class="mi" aria-hidden="true">play_arrow</span>
              <span id="runBtnLabel">ফেস স্টেপ চালান</span>
            </button>
            <div class="nf-form-foot"><span class="nf-live-dot" aria-hidden="true"></span>এনক্রিপ্টেড টোকেন · সাইনড আপলোড · লাইভ স্ট্যাটাস</div>
          </form>
        </div>
      </section>

      <?php if ($result): ?>
      <section class="card" id="resultCard" aria-labelledby="t-result">
        <div class="card-head">
          <span class="card-ic"><span class="mi" aria-hidden="true">fact_check</span></span>
          <h2 id="t-result">রানের অবস্থা</h2>
          <span class="card-sub"><?= h(number_format((float)$result['elapsed'], 1)) ?>s</span>
        </div>
        <div class="card-body">
          <div class="nf-result-top">
            <?php if ($error): ?>
            <span class="nf-status-badge bad">থেমে গেছে</span>
            <?php elseif ($isMatch): ?>
            <span class="nf-status-badge ok">ম্যাচ</span>
            <?php elseif ($final !== null): ?>
            <span class="nf-status-badge warn"><?= h($final) ?></span>
            <?php else: ?>
            <span class="nf-status-badge neutral">কোনো ফাইনাল নেই</span>
            <?php endif; ?>
          </div>
          <div class="nf-result-charge">
            <?php if ((int)($result['charged'] ?? 0) > 0): ?>
            চার্জ হয়েছে <?= number_format((int)$result['charged']) ?> ক্রেডিট
            <?php elseif ($isAdmin): ?>
            অ্যাডমিন — কোনো চার্জ নেই
            <?php else: ?>
            কোনো চার্জ নেই
            <?php endif; ?>
          </div>
          <?php if ($error): ?>
          <h3 class="nf-result-title">রান থেমে গেছে।</h3>
          <p class="nf-muted"><?= h($error) ?></p>
          <?php elseif ($isMatch): ?>
          <h3 class="nf-result-title">ফেস স্টেপ সম্পন্ন।</h3>
          <p class="nf-muted">AFRS <strong>MATCH</strong> ফেরত দিয়েছে। ক্লেইম ট্যাবটি এখন এগিয়ে যাওয়ার কথা — সেটি সামনে খোলা রাখুন।</p>
          <?php elseif ($final !== null): ?>
          <h3 class="nf-result-title">AFRS উত্তর দিয়েছে।</h3>
          <p class="nf-muted">ব্রোকার <strong><?= h($final) ?></strong> ফেরত দিয়েছে। ক্লেইম ট্যাবে একই স্ট্যাটাস দেখাবে।</p>
          <?php else: ?>
          <h3 class="nf-result-title">জব পাঠানো হয়েছে।</h3>
          <p class="nf-muted">সময়ের মধ্যে কোনো ফাইনাল MQTT স্ট্যাটাস আসেনি। ক্লেইম ট্যাবটি কিছুক্ষণ লক্ষ্য করুন।</p>
          <?php endif; ?>
          <?php if (!empty($result['job'])): ?>
          <div class="nf-job-line">জব <span><?= h($result['job']) ?></span></div>
          <?php endif; ?>
          <?php if (!empty($result['steps'])): ?>
          <ol class="nf-run-steps">
            <?php foreach ($result['steps'] as $step): ?>
            <li class="nf-step <?= h($step[1]) ?>">
              <span class="nf-step-dot" aria-hidden="true"></span>
              <div><strong><?= h($step[0]) ?></strong><span><?= h($step[2]) ?></span></div>
              <span class="nf-step-time"><?= (int)$step[3] ?>ms</span>
            </li>
            <?php endforeach; ?>
          </ol>
          <?php endif; ?>
          <?php if (!empty($broker)): ?>
          <div class="nf-broker-log"><span class="nf-broker-label">ব্রোকার</span><?= h(implode(' → ', $broker)) ?></div>
          <?php endif; ?>
          <?php if ($claimUrl !== ''): ?>
          <div class="nf-claim-box">
            <strong>ক্লেইম স্ট্যাটাস</strong>
            <p>ক্লেইম ট্যাব এই URL পোল করে। ট্যাবটি খোলা ও সামনে রাখুন।</p>
            <div class="nf-claim-url"><?= h($claimUrl) ?></div>
            <div class="nf-claim-actions">
              <button type="button" class="btn btn-ghost" data-copy="<?= h($claimUrl) ?>"><span class="mi" aria-hidden="true">content_copy</span>URL কপি</button>
              <button type="button" class="btn btn-ghost" data-copy="<?= h((string)$result['job']) ?>"><span class="mi" aria-hidden="true">content_copy</span>জব আইডি কপি</button>
            </div>
          </div>
          <?php endif; ?>
          <a class="nf-again-link" href="index.php"><span class="mi" aria-hidden="true">restart_alt</span>আরেকটি লিংক রান করুন</a>
        </div>
      </section>
      <?php endif; ?>
    </div>
  </main>
  <footer class="bd-footer"><div class="bd-footer-inner"><div class="bd-footer-brand"><img src="<?= h($gLogo) ?>" alt="Repdoc" height="38" loading="lazy"><div><strong>Repdoc</strong><small>এনআইডি ফেস ভেরিফিকেশন</small></div></div><nav class="bd-footer-nav" aria-label="ফুটার মেনু"><a href="<?= h($gSite) ?>">হোম</a><a href="<?= h($gTools . 'index.php') ?>">BDRIS টুলস</a><a href="<?= h($gTools . 'saved.php') ?>">সংরক্ষিত আবেদন</a></nav><div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে<span class="bd-footer-updated">সর্বশেষ আপডেট: <?= h($gUpdated) ?></span></div></div></footer>
</div>
</div>

<nav class="bt-bottomnav" aria-label="দ্রুত মেনু">
  <a href="<?= h($gTools . 'index.php') ?>"><span class="mi" aria-hidden="true">grid_view</span>ড্যাশবোর্ড</a>
  <a href="<?= h($gTools . 'form.php') ?>"><span class="mi" aria-hidden="true">child_care</span>জন্ম</a>
  <a href="<?= h($gTools . 'correction.php') ?>"><span class="mi" aria-hidden="true">edit_note</span>সংশোধন</a>
  <a href="<?= h($gTools . 'death.php') ?>"><span class="mi" aria-hidden="true">church</span>মৃত্যু</a>
  <a href="<?= h($gTools . 'saved.php') ?>"><span class="mi" aria-hidden="true">folder_open</span>সংরক্ষিত</a>
</nav>

<div class="loading-overlay" id="runOverlay" role="status" aria-live="polite">
  <div class="loading-spinner" aria-hidden="true"></div>
  <div class="loading-text">ফেস স্টেপ চলছে — ডিক্রিপ্ট → আপলোড → কমেন্স → শোনা</div>
  <div class="nf-overlay-note">এই ট্যাবটি খোলা রাখুন</div>
</div>

<!-- In-page error popup (same pattern as the BDRIS/generator forms):
     failures float over the form — the page never navigates away
     and no entered data is lost. -->
<div class="err-pop-overlay" id="nfErrPop" hidden>
  <div class="err-pop" role="alertdialog" aria-modal="true" aria-labelledby="nfErrPopMsg">
    <span class="err-pop-icon" aria-hidden="true"><span class="mi">error</span></span>
    <p class="err-pop-msg" id="nfErrPopMsg"></p>
    <button type="button" class="btn btn-main err-pop-btn" id="nfErrPopBtn">ঠিক আছে</button>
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
</body>
</html>
