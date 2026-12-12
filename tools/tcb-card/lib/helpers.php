<?php
/**
 * TCB Card PHP — সাধারণ সহায়ক ফাংশন (সেশন, লেআউট, আপলোড)
 */
declare(strict_types=1);

require_once __DIR__ . '/tcb_api.php';

// --- Repdoc integration (2026-12-01, খোলা হলো উদ্যোক্তাদের জন্য 2026-12-12) ---
// This tool lives inside Repdoc (tools/tcb-card/). The Repdoc login
// session is checked for an admin OR an approved entrepreneur
// (is_udc(): entrepreneur_apps-এ status='approved' থাকা ইমেইল);
// entrepreneurs additionally need an active subscription (owner,
// 2026-12-12) — admins never need one. The session is then closed
// so the TCB flow keeps its own separate session — tcb_reset_flow()
// must never wipe the Repdoc login session.

/** ব্লকড পাতা (403) নতুন শেলেই রেন্ডার করা (P2-৩): আলাদা মিনিমাল
 * পাতা নয় — হিরো/টপবার/ফুটারসহ একই লেআউট, দুই পাতার CTA-ও এক
 * ধরনের (প্রধান .btn + গৌণ টেক্সট লিংক)। */
function tcb_blocked_page(string $title, string $icon, string $msg, string $cta, string $extra = ''): void
{
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    tcb_page_head($title, 0);
    echo '<div class="card card-center">'
        . '<span class="material-icons" aria-hidden="true">' . h($icon) . '</span>'
        . '<p>' . $msg . '</p>'
        . '<p>' . $cta . '</p>'
        . ($extra !== '' ? '<p>' . $extra . '</p>' : '')
        . '</div>';
    tcb_page_foot(0);
    exit;
}

(function (): void {
    $root = dirname(__DIR__, 3);
    if (!function_exists('is_admin') && is_file($root . '/src/bootstrap.php')) {
        if (!defined('REPDOC_ROOT')) {
            define('REPDOC_ROOT', $root);
        }
        require_once $root . '/src/bootstrap.php';
    }
    $isAdmin = function_exists('is_admin') && is_admin();
    $isUdc = function_exists('is_udc') && is_udc();
    if (!$isAdmin && !$isUdc) {
        $loggedIn = function_exists('is_logged_in') && is_logged_in();
        $homeUrl = function_exists('repdoc_url') ? repdoc_url('/') : 'https://repdoc.xyz/';
        $loginUrl = 'https://repdoc.xyz/public/login/?next=' . rawurlencode('https://' . (string) ($_SERVER['HTTP_HOST'] ?? 'tools.repdoc.xyz') . (string) ($_SERVER['REQUEST_URI'] ?? '/tools/tcb-card/'));
        $cta = $loggedIn
            ? '<a class="btn" href="' . $homeUrl . '">হোমে ফিরুন</a>'
            : '<a class="btn" href="' . $loginUrl . '">লগইন করুন</a>';
        // P2-৪: লগইন করা ব্যবহারকারীকে উদ্যোক্তা আবেদনের পথ দেখানো হয়।
        $applyUrl = function_exists('repdoc_url') ? repdoc_url('Entrepreneur/apply/') : 'https://repdoc.xyz/Entrepreneur/apply/';
        $extra = $loggedIn ? '<a href="' . $applyUrl . '">উদ্যোক্তা হিসেবে আবেদন করুন</a>' : '';
        $msg = $loggedIn
            ? 'এই টুলটি শুধু Admin ও অনুমোদিত উদ্যোক্তারা ব্যবহার করতে পারবেন — আপনার অ্যাকাউন্টে অ্যাক্সেস নেই।'
            : 'এই টুলটি শুধু Admin ও অনুমোদিত উদ্যোক্তারা ব্যবহার করতে পারবেন। ব্যবহার করতে লগইন করুন।';
        tcb_blocked_page('এই টুলের অ্যাক্সেস নেই', 'lock', $msg, $cta, $extra);
    }
    // Subscription (owner, 2026-12-12): entrepreneurs need an active
    // subscription; admins never need one. Runs on every page load
    // (all 6 pages require this file), so a subscription expiring
    // mid-flow blocks the next step too. Note: the AJAX flow
    // (assets/flow.js) swaps #tcb_main — this page has no #tcb_main,
    // so it falls back to a full navigation to this page.
    if (!$isAdmin) {
        $tcbUser = function_exists('current_user') ? current_user() : null;
        $tcbUid = $tcbUser ? (int) ($tcbUser['id'] ?? 0) : 0;
        $tcbHasSub = $tcbUid > 0
            && function_exists('user_has_active_subscription')
            && user_has_active_subscription($tcbUid);
        if (!$tcbHasSub) {
            $subUrl = function_exists('repdoc_url') ? repdoc_url('public/subscribe/') : 'https://repdoc.xyz/public/subscribe/';
            $panelUrl = function_exists('repdoc_url') ? repdoc_url('Entrepreneur/panel/') : 'https://repdoc.xyz/Entrepreneur/panel/';
            $pending = $tcbUid > 0
                && function_exists('repdoc_subscription_user_pending_request')
                && repdoc_subscription_user_pending_request($tcbUid) !== null;
            $msg = $pending
                ? 'আপনার পেমেন্ট যাচাইয়ের অপেক্ষায় আছে — অ্যাডমিন অনুমোদন দিলেই TCB কার্ড অ্যাক্টিভেশন চালু হবে।'
                : 'TCB কার্ড অ্যাক্টিভেশন ব্যবহার করতে সক্রিয় সাবস্ক্রিপশন লাগবে। প্ল্যান বেছে পেমেন্ট করুন — অ্যাডমিন অনুমোদন দিলেই চালু হবে।';
            $cta = $pending
                ? '<a class="btn" href="' . $subUrl . '">সাবস্ক্রিপশন দেখুন</a>'
                : '<a class="btn" href="' . $subUrl . '">সাবস্ক্রিপশন কিনুন</a>';
            tcb_blocked_page('সাবস্ক্রিপশন প্রয়োজন', 'card_membership', $msg, $cta, '<a href="' . $panelUrl . '">প্যানেলে ফিরুন</a>');
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    session_name('TCBSESSID');
    // The session ID must change too, not just the name: otherwise the
    // TCB session resumes the Repdoc session's ID and both share one
    // session file — tcb_reset_flow() then wipes the Repdoc login as
    // well (the "another card logs me out" bug). A TCB cookie holding
    // the old shared ID is rejected for the same reason.
    $repdocSid = session_id();
    $tcbSid = $_COOKIE['TCBSESSID'] ?? '';
    if (is_string($tcbSid) && $tcbSid !== $repdocSid
        && preg_match('/^[A-Za-z0-9,-]{22,256}$/', $tcbSid)) {
        session_id($tcbSid);
    } else {
        session_id(bin2hex(random_bytes(16)));
    }
})();

/** সেশন শুরু + কুকি সুরক্ষা। */
function tcb_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
        ]);
    }
}

/** HTML escape। */
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** একবারের বার্তা (flash) রাখা/নেওয়া। */
function tcb_flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['tcb_flash'] = $msg;
        return null;
    }
    $msg = $_SESSION['tcb_flash'] ?? null;
    unset($_SESSION['tcb_flash']);
    return is_string($msg) ? $msg : null;
}

/** ফ্লো নতুন করে শুরু করা (আপলোড মুছে, সেশন আইডি বদলে)। */
function tcb_reset_flow(): void
{
    tcb_clear_uploads();
    $_SESSION = [];
    session_regenerate_id(true);
}

/**
 * ধাপের গার্ড: সেশনে প্রয়োজনীয় চাবিগুলো না থাকলে নির্দিষ্ট পাতায় ফেরত।
 */
function tcb_require(array $keys, string $redirect): void
{
    foreach ($keys as $k) {
        if (empty($_SESSION[$k])) {
            header('Location: ' . $redirect);
            exit;
        }
    }
}

/** ছবি আপলোড যাচাই করে uploads/-এ রাখা; সফল হলে পাথ ফেরত, না হলে null। */
function tcb_save_upload(string $field, string $prefix, ?string &$error): ?string
{
    $error = null;
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $error = 'ছবি দেওয়া হয়নি।';
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $error = 'ছবি আপলোড হয়নি (কোড ' . (int) $file['error'] . ')। আবার চেষ্টা করুন।';
        return null;
    }
    if (($file['size'] ?? 0) > TCB_MAX_UPLOAD_BYTES) {
        $error = 'ছবির আকার ৫ MB-এর বেশি হতে পারবে না।';
        return null;
    }
    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        $error = 'অবৈধ আপলোড।';
        return null;
    }
    $info = @getimagesize($tmp);
    if ($info === false || !in_array($info['mime'], TCB_ALLOWED_IMAGE_MIME, true)) {
        $error = 'শুধু JPG বা PNG ছবি দেওয়া যাবে।';
        return null;
    }
    $ext = $info['mime'] === 'image/png' ? 'png' : 'jpg';
    if (!is_dir(TCB_UPLOAD_DIR) && !@mkdir(TCB_UPLOAD_DIR, 0755, true)) {
        $error = 'সার্ভারে আপলোড ফোল্ডার বানানো যায়নি।';
        return null;
    }
    $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = TCB_UPLOAD_DIR . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        $error = 'ছবি সংরক্ষণ করা যায়নি।';
        return null;
    }
    return $dest;
}

/** ধাপের তালিকা ও সূচক। */
function tcb_steps(): array
{
    return ['স্বাগতম', 'ক্যাপচা', 'কার্ড', 'OTP', 'মুখ যাচাই', 'সম্পন্ন'];
}

/** পাতার মাথা (head + হেডার + ধাপ-নির্দেশক)। $step: 0 = কোনো ধাপ নয়। */
function tcb_page_head(string $title, int $step = 0): void
{
    $steps = tcb_steps();
    $me = function_exists('current_user') ? current_user() : null;
    $meName = trim((string) ($me['fullname'] ?? ''));
    if ($meName === '') $meName = trim((string) ($me['email'] ?? ''));
    if ($meName === '') $meName = 'অপারেটর';
    $isAdmin = function_exists('is_admin') && is_admin();
    $roleLabel = $isAdmin ? 'অ্যাডমিন' : 'উদ্যোক্তা';
    $panelUrl = function_exists('repdoc_url')
        ? repdoc_url($isAdmin ? 'admin/' : 'Entrepreneur/panel/')
        : ($isAdmin ? 'https://repdoc.xyz/admin/' : 'https://repdoc.xyz/Entrepreneur/panel/');
    $panelLabel = $isAdmin ? 'অ্যাডমিন প্যানেল' : 'UDC প্যানেল';
    $logoUrl = function_exists('repdoc_url')
        ? repdoc_url('src/assets/image/logo.png')
        : 'https://repdoc.xyz/src/assets/image/logo.png';
    $totalSteps = count($steps);
    ?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1E4FE0">
<title><?= h($title) ?> — TCB কার্ড অ্যাক্টিভেশন</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=20261212-3">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body>
<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="index.php">
      <img src="<?= h($logoUrl) ?>" alt="Repdoc" height="30">
      <span class="brand-text">TCB কার্ড অ্যাক্টিভেশন<small>TCB Card Sheba — পাবলিক কার্ড অ্যাক্টিভেশন (ওয়েব)</small></span>
    </a>
    <?php if ($me !== null): ?>
    <span class="topbar-user">
      <span class="who"><strong><?= h($meName) ?></strong><span><?= h($roleLabel) ?></span></span>
      <a class="panel-link" href="<?= h($panelUrl) ?>"><span class="material-icons" aria-hidden="true">arrow_back</span><?= h($panelLabel) ?></a>
    </span>
    <?php endif; ?>
  </div>
</header>
<section class="hero">
  <div class="wrap">
    <h1><?= h($title) ?></h1>
    <p>কার্ডটি অ্যাক্টিভ করুন ধাপে ধাপে — ক্যাপচা থেকে মুখ যাচাই পর্যন্ত।</p>
    <?php if ($step > 0): ?>
    <p class="step-count">ধাপ <?= (int) $step ?> / <?= (int) $totalSteps ?></p>
    <?php endif; ?>
  </div>
</section>
<main class="wrap" id="tcb_main">
<?php if ($step > 0): ?>
  <ol class="steps" aria-label="অগ্রগতি">
    <?php foreach ($steps as $i => $label): $n = $i + 1; ?>
      <li class="<?= $n < $step ? 'done' : ($n === $step ? 'current' : '') ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
        <span class="num"><?= $n ?></span><?php if ($n < $step): ?><span class="visually-hidden">সম্পন্ন: </span><?php endif; ?> <?= h($label) ?>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>
<?php
}

/** পাতার পা (footer)। $step: বর্তমান ধাপ — "আবার শুরু করুন" শুধু
 * স্বাগতম (১) ও সাফল্য (৬) পাতায় দেখানো হয়; মাঝ-ফ্লোতে (২–৫) ভুল
 * ট্যাপে পুরো অগ্রগতি মুছে যেত বলে সেখানে লিংক রাখা হয় না (P1-১০)। */
function tcb_page_foot(int $step = 0): void
{
    $isAdmin = function_exists('is_admin') && is_admin();
    $panelUrl = function_exists('repdoc_url')
        ? repdoc_url($isAdmin ? 'admin/' : 'Entrepreneur/panel/')
        : ($isAdmin ? 'https://repdoc.xyz/admin/' : 'https://repdoc.xyz/Entrepreneur/panel/');
    $logoUrl = function_exists('repdoc_url')
        ? repdoc_url('src/assets/image/logo.png')
        : 'https://repdoc.xyz/src/assets/image/logo.png';
    ?>
</main>
<footer class="bd-footer">
  <div class="bd-footer-inner">
    <div class="bd-footer-brand">
      <img src="<?= h($logoUrl) ?>" alt="Repdoc" height="38" loading="lazy">
      <div><strong>Repdoc</strong><small>টিসিবি কার্ড অ্যাক্টিভেশন</small></div>
    </div>
    <nav class="bd-footer-nav" aria-label="ফুটার মেনু">
      <a href="<?= h(function_exists('repdoc_url') ? repdoc_url('/') : 'https://repdoc.xyz/') ?>">হোম</a>
      <a href="index.php">TCB কার্ড</a>
      <a href="<?= h($panelUrl) ?>">প্যানেল</a>
      <?php if ($step === 1 || $step === 6): ?>
      <a href="index.php?reset=1">আবার শুরু করুন</a>
      <?php endif; ?>
    </nav>
    <div class="bd-footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="assets/app.js?v=20261212-1"></script>
<script src="assets/flow.js?v=20261212-1"></script>
</body>
</html>
<?php
}

/** flash বার্তা থাকলে দেখানো। role="alert" + tabindex দিয়ে স্ক্রিন
 * রিডারে ঘোষণা হয় ও flow.js সোয়াপের পর ফোকাস নিতে পারে (P1-২)। */
function tcb_show_flash(): void
{
    $msg = tcb_flash();
    if ($msg !== null && $msg !== '') {
        echo '<div class="alert" role="alert" tabindex="-1" id="tcb_alert">' . h($msg) . '</div>';
    }
}
