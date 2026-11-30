<?php
/**
 * TCB Card PHP — সাধারণ সহায়ক ফাংশন (সেশন, লেআউট, আপলোড)
 */
declare(strict_types=1);

require_once __DIR__ . '/tcb_api.php';

// --- Repdoc integration (2026-12-01): Admin-only + session isolation ---
// This tool lives inside Repdoc (tools/tcb-card/). The Repdoc login
// session is checked for an admin; it is then closed so the TCB flow
// keeps its own separate session — tcb_reset_flow() must never wipe
// the Repdoc login session.
(function (): void {
    $root = dirname(__DIR__, 3);
    if (!function_exists('is_admin') && is_file($root . '/src/bootstrap.php')) {
        if (!defined('REPDOC_ROOT')) {
            define('REPDOC_ROOT', $root);
        }
        require_once $root . '/src/bootstrap.php';
    }
    if (!function_exists('is_admin') || !is_admin()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>403 — Admin Only</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:60px 20px">'
            . '<h1>শুধুমাত্র Admin-এর জন্য</h1><p>এই টুলটি শুধু Admin ব্যবহার করতে পারবেন।</p>'
            . '<p><a href="https://repdoc.xyz/public/login/">লগইন করুন</a></p></body></html>';
        exit;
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
    ?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> — TCB কার্ড অ্যাক্টিভেশন</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=20261201-6">
</head>
<body>
<header class="topbar">
  <div class="wrap">
    <a class="brand" href="index.php">TCB কার্ড অ্যাক্টিভেশন</a>
    <span class="brand-sub">TCB Card Sheba — পাবলিক কার্ড অ্যাক্টিভেশন (ওয়েব)</span>
  </div>
</header>
<main class="wrap" id="tcb_main">
<?php if ($step > 0): ?>
  <ol class="steps">
    <?php foreach ($steps as $i => $label): $n = $i + 1; ?>
      <li class="<?= $n < $step ? 'done' : ($n === $step ? 'current' : '') ?>">
        <span class="num"><?= $n ?></span> <?= h($label) ?>
      </li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>
  <h1><?= h($title) ?></h1>
<?php
}

/** পাতার পা (footer)। */
function tcb_page_foot(): void
{
    ?>
</main>
<footer class="footer">
  <div class="wrap">
    <p>এটি TCB Card Sheba অ্যাপের পাবলিক কার্ড অ্যাক্টিভেশন ফ্লো-র ওয়েব সংস্করণ।
       আপনার তথ্য শুধু এই সেশনে ব্যবহৃত হয়; ফ্লো শেষে আপলোড করা ছবি মুছে ফেলা হয়।</p>
    <p><a href="index.php?reset=1">আবার শুরু করুন</a></p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js"></script>
<script src="assets/app.js?v=20261201-6"></script>
<script src="assets/flow.js?v=20261201-6"></script>
</body>
</html>
<?php
}

/** flash বার্তা থাকলে দেখানো। */
function tcb_show_flash(): void
{
    $msg = tcb_flash();
    if ($msg !== null && $msg !== '') {
        echo '<div class="alert">' . h($msg) . '</div>';
    }
}
