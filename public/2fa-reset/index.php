<?php
declare(strict_types=1);

/**
 * Repdoc — 2FA reset request (the ONLY recovery from a lost
 * authenticator, per the owner's plan).
 *
 * Logged-out flow: account email → a 6-digit code is emailed → the
 * code + an NID photo + a selfie are submitted together → a pending
 * row lands in the admin queue (admin/users.php), where the admin
 * approves (TOTP enrollment deleted; the user may enroll again from
 * the self-service page if they wish), rejects, or locks the
 * account. Documents live under love/uploads/2fa-reset/
 * (web-blocked) and are deleted after any decision.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/seo.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/mail.php';
require_once dirname(__DIR__, 2) . '/src/login_otp.php'; // repdoc_otp_mask_email()
repdoc_security_headers();

if (is_logged_in()) {
    redirect(repdoc_panel_home());
}

$error = '';
$success = '';
$done = false;
$step = ((int) ($_SESSION['repdoc_2far_user_id'] ?? 0) > 0
    && (int) ($_SESSION['repdoc_2far_expires'] ?? 0) > time()) ? 2 : 1;
$email = (string) ($_SESSION['repdoc_2far_email'] ?? '');

$clearState = static function (): void {
    unset(
        $_SESSION['repdoc_2far_user_id'],
        $_SESSION['repdoc_2far_email'],
        $_SESSION['repdoc_2far_code_hash'],
        $_SESSION['repdoc_2far_expires'],
        $_SESSION['repdoc_2far_attempts'],
        $_SESSION['repdoc_2far_sent']
    );
};

$issueCode = static function (array $user): bool {
    $code = (string) random_int(100000, 999999);
    $_SESSION['repdoc_2far_user_id'] = (int) $user['id'];
    $_SESSION['repdoc_2far_email'] = (string) $user['email'];
    $_SESSION['repdoc_2far_code_hash'] = hash('sha256', $code);
    $_SESSION['repdoc_2far_expires'] = time() + 600;
    $_SESSION['repdoc_2far_attempts'] = 0;
    $_SESSION['repdoc_2far_sent'] = time();
    $html = repdoc_mail_otp_html((string) $user['fullname'], $code, 10);
    $text = repdoc_mail_otp_text((string) $user['fullname'], $code, 10);
    return repdoc_send_logged_mail((string) $user['email'], 'Repdoc 2FA reset code', $html, $text, (int) $user['id']);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'send');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif ($action === 'send') {
        $emailIn = trim((string) ($_POST['email'] ?? ''));
        if ($emailIn === '' || !filter_var($emailIn, FILTER_VALIDATE_EMAIL)) {
            $error = 'সঠিক ইমেইল ঠিকানা দিন।';
        } else {
            $ipLimit = repdoc_rate_limit('totp_reset_ip', repdoc_request_ip(), 10, 900);
            $emailLimit = repdoc_rate_limit('totp_reset_email', mb_strtolower($emailIn, 'UTF-8'), 5, 900);
            if (!$ipLimit['ok'] || !$emailLimit['ok']) {
                $wait = max(1, (int) max($ipLimit['retry_after'], $emailLimit['retry_after']));
                $error = 'অনেকবার চেষ্টা করা হয়েছে। ' . max(1, (int) ceil($wait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
            } else {
                $db = repdoc_db();
                $user = null;
                if ($db) {
                    try {
                        $st = $db->prepare('SELECT id, email, fullname, status FROM users WHERE email = ? LIMIT 1');
                        $st->execute([$emailIn]);
                        $user = $st->fetch() ?: null;
                        if ($user === null) {
                            $st->execute([mb_strtolower($emailIn, 'UTF-8')]);
                            $user = $st->fetch() ?: null;
                        }
                    } catch (Throwable $e) {
                        $user = null;
                    }
                }
                // Same outward answer whether or not the account exists;
                // a code is only really sent for an approved account.
                if ($user && (string) $user['status'] === 'approved') {
                    if (!$issueCode($user)) {
                        $clearState();
                        $error = 'কোড পাঠানো যায়নি — কিছুক্ষণ পর আবার চেষ্টা করুন।';
                    } else {
                        $step = 2;
                        $email = (string) $user['email'];
                        $success = 'আপনার ইমেইলে ৬ ডিজিটের কোড পাঠানো হয়েছে। কোডটি ১০ মিনিট সক্রিয় থাকবে।';
                    }
                } else {
                    $step = 2;
                    $email = $emailIn;
                    $success = 'আপনার ইমেইলে ৬ ডিজিটের কোড পাঠানো হয়েছে। কোডটি ১০ মিনিট সক্রিয় থাকবে।';
                }
            }
        }
    } elseif ($action === 'resend') {
        $userId = (int) ($_SESSION['repdoc_2far_user_id'] ?? 0);
        $sentAt = (int) ($_SESSION['repdoc_2far_sent'] ?? 0);
        $wait = 60 - (time() - $sentAt);
        if ($userId <= 0) {
            $error = 'আগে আপনার ইমেইল ঠিকানা দিন।';
            $step = 1;
        } elseif ($sentAt > 0 && $wait > 0) {
            $error = 'নতুন কোডের জন্য ' . $wait . ' সেকেন্ড অপেক্ষা করুন।';
            $step = 2;
        } else {
            $db = repdoc_db();
            $user = null;
            if ($db) {
                try {
                    $st = $db->prepare('SELECT id, email, fullname, status FROM users WHERE id = ? LIMIT 1');
                    $st->execute([$userId]);
                    $user = $st->fetch() ?: null;
                } catch (Throwable $e) {
                    $user = null;
                }
            }
            if ($user && $issueCode($user)) {
                $success = 'নতুন কোড পাঠানো হয়েছে।';
            } else {
                $error = 'কোড পাঠানো যায়নি — কিছুক্ষণ পর আবার চেষ্টা করুন।';
            }
            $step = 2;
        }
    } elseif ($action === 'submit') {
        $userId = (int) ($_SESSION['repdoc_2far_user_id'] ?? 0);
        $hash = (string) ($_SESSION['repdoc_2far_code_hash'] ?? '');
        $expires = (int) ($_SESSION['repdoc_2far_expires'] ?? 0);
        $attempts = (int) ($_SESSION['repdoc_2far_attempts'] ?? 0);
        $code = preg_replace('/\D+/', '', (string) ($_POST['code'] ?? '')) ?? '';

        if ($userId <= 0 || $hash === '' || $expires < time()) {
            $clearState();
            $step = 1;
            $error = 'কোডের মেয়াদ শেষ হয়ে গেছে — আবার কোড নিন।';
        } elseif (!hash_equals($hash, hash('sha256', $code))) {
            $attempts++;
            $_SESSION['repdoc_2far_attempts'] = $attempts;
            $step = 2;
            if ($attempts >= 5) {
                $clearState();
                $step = 1;
                $error = 'অনেকবার ভুল কোড দেওয়া হয়েছে — আবার শুরু করুন।';
            } else {
                $error = 'কোডটি সঠিক নয়। আরও ' . (5 - $attempts) . ' বার চেষ্টা করতে পারবেন।';
            }
        } elseif (repdoc_totp_reset_pending_for_user($userId) !== null) {
            $clearState();
            $step = 1;
            $error = 'এই অ্যাকাউন্টের একটি রিসেট আবেদন ইতিমধ্যে অ্যাডমিনের যাচাইয়ের অপেক্ষায় আছে।';
        } else {
            $nidName = repdoc_validate_image_upload($_FILES['nid_photo'] ?? [], 5 * 1024 * 1024);
            $selfieName = repdoc_validate_image_upload($_FILES['selfie'] ?? [], 5 * 1024 * 1024);
            if ($nidName === '') {
                $error = 'NID-র ছবি JPG বা PNG হতে হবে (সর্বোচ্চ ৫ MB)।';
                $step = 2;
            } elseif ($selfieName === '') {
                $error = 'সেলফি JPG বা PNG হতে হবে (সর্বোচ্চ ৫ MB)।';
                $step = 2;
            } else {
                $relDir = 'love/uploads/2fa-reset/' . $userId . '-' . bin2hex(random_bytes(4));
                $absDir = REPDOC_ROOT . '/' . $relDir;
                $stored = false;
                if (is_dir($absDir) || @mkdir($absDir, 0755, true)) {
                    $nidRel = $relDir . '/nid.' . pathinfo($nidName, PATHINFO_EXTENSION);
                    $selfieRel = $relDir . '/selfie.' . pathinfo($selfieName, PATHINFO_EXTENSION);
                    $stored = @move_uploaded_file((string) ($_FILES['nid_photo']['tmp_name'] ?? ''), REPDOC_ROOT . '/' . $nidRel)
                        && @move_uploaded_file((string) ($_FILES['selfie']['tmp_name'] ?? ''), REPDOC_ROOT . '/' . $selfieRel);
                    if ($stored) {
                        @chmod(REPDOC_ROOT . '/' . $nidRel, 0600);
                        @chmod(REPDOC_ROOT . '/' . $selfieRel, 0600);
                        $db = repdoc_db();
                        try {
                            $reason = substr(trim((string) ($_POST['reason'] ?? '')), 0, 255);
                            $db->prepare('INSERT INTO twofa_reset_requests (user_id, code_hash, nid_path, selfie_path, reason, status, ip, created_at)
                                          VALUES (?, ?, ?, ?, ?, \'pending\', ?, ?)')
                               ->execute([$userId, $hash, $nidRel, $selfieRel, $reason, repdoc_request_ip(), date('Y-m-d H:i:s')]);
                            $done = true;
                            $clearState();
                        } catch (Throwable $e) {
                            $stored = false;
                        }
                    }
                    if (!$stored) {
                        @unlink(REPDOC_ROOT . '/' . $nidRel);
                        @unlink(REPDOC_ROOT . '/' . $selfieRel);
                        $error = 'আবেদন জমা দেওয়া যায়নি — আবার চেষ্টা করুন।';
                        $step = 2;
                    }
                } else {
                    $error = 'আপলোড ফোল্ডার তৈরি হয়নি — আবার চেষ্টা করুন।';
                    $step = 2;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA রিসেট আবেদন — Repdoc</title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#F4F7FC">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=3')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/apply.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/login.css?v=7')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/bdris-shell.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/header.css?v=8')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/footer.css?v=3')) ?>">
</head>
<body class="apply-body login-body bdris-auth auth-v4">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/auth.css?v=2')) ?>">

    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
            <symbol id="i-back" viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></symbol>
            <symbol id="i-arrow" viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></symbol>
            <symbol id="i-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></symbol>
            <symbol id="i-id" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><circle cx="8.5" cy="10" r="2"/><path d="M5 16.5a3.6 3.6 0 0 1 7 0"/><line x1="14.5" y1="9.5" x2="19" y2="9.5"/><line x1="14.5" y1="13.5" x2="19" y2="13.5"/></symbol>
        </defs>
    </svg>

    <?php repdoc_render_tool_header('login', 'লগইন', 0, false); ?>
    <?php repdoc_render_bdris_hero('2FA রিসেট আবেদন', 'Authenticator হারিয়ে গেলে পরিচয় যাচাইয়ের মাধ্যমে 2FA রিসেটের আবেদন করুন।'); ?>

    <main class="bdris-auth-shell">
        <div class="bdris-auth-formcol">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success" role="status"><?= e($success) ?></div>
            <?php endif; ?>

            <?php if ($done): ?>
            <section class="panel login-card" aria-labelledby="resetPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-shield"/></svg></span>
                    <div>
                        <h2 id="resetPanelTitle">আবেদন জমা হয়েছে</h2>
                        <p>অ্যাডমিন যাচাই করে সিদ্ধান্ত নেবেন।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <p style="margin:0 0 14px;font-size:15px;line-height:1.65">
                        আপনার NID, সেলফি ও ইমেইল কোড অ্যাডমিনের কাছে পৌঁছেছে। অনুমোদন পেলে পুরনো Authenticator সেটআপ মুছে যাবে — চাইলে পরে আবার চালু করতে পারবেন।
                    </p>
                    <a class="btn btn-primary login-submit" href="<?= e(repdoc_url('public/login/')) ?>" style="text-align:center;text-decoration:none">
                        লগইনে ফিরুন
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                    </a>
                </div>
            </section>
            <?php elseif ($step === 1): ?>
            <section class="panel login-card" aria-labelledby="resetPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-mail"/></svg></span>
                    <div>
                        <h2 id="resetPanelTitle">ধাপ ১ — ইমেইল কোড নিন</h2>
                        <p>অ্যাকাউন্টের ইমেইল ঠিকানায় একটি কোড পাঠানো হবে।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="send">
                        <div class="field">
                            <label for="email">অ্যাকাউন্টের ইমেইল</label>
                            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                                   autocomplete="email" required autofocus>
                        </div>
                        <button type="submit" class="btn btn-primary login-submit">
                            কোড পাঠান
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                    </form>
                    <div class="otp-actions">
                        <a class="otp-back" href="<?= e(repdoc_url('public/login/')) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            লগইনে ফিরুন
                        </a>
                    </div>
                </div>
            </section>
            <?php else: ?>
            <section class="panel login-card" aria-labelledby="resetPanelTitle">
                <div class="panel-head">
                    <span class="step-chip" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#i-id"/></svg></span>
                    <div>
                        <h2 id="resetPanelTitle">ধাপ ২ — পরিচয় যাচাই</h2>
                        <p><strong><?= e(repdoc_otp_mask_email($email)) ?></strong> ঠিকানায় পাঠানো কোড, NID ও সেলফি জমা দিন।</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="post" enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit">
                        <div class="field">
                            <label for="code">ইমেইলে পাঠানো ৬ ডিজিটের কোড</label>
                            <input type="text" id="code" name="code" class="otp-input"
                                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                                   autocomplete="one-time-code" placeholder="000000" required autofocus>
                        </div>
                        <div class="field">
                            <label for="nid_photo">NID কার্ডের ছবি (JPG/PNG, সর্বোচ্চ ৫ MB)</label>
                            <input type="file" id="nid_photo" name="nid_photo" accept="image/jpeg,image/png" required>
                        </div>
                        <div class="field">
                            <label for="selfie">আপনার সেলফি (JPG/PNG, সর্বোচ্চ ৫ MB)</label>
                            <input type="file" id="selfie" name="selfie" accept="image/jpeg,image/png" required>
                        </div>
                        <div class="field">
                            <label for="reason">রিসেটের কারণ (ঐচ্ছিক)</label>
                            <input type="text" id="reason" name="reason" maxlength="255"
                                   placeholder="যেমন: ফোন বদল — Authenticator হারিয়েছে">
                        </div>
                        <button type="submit" class="btn btn-primary login-submit">
                            আবেদন জমা দিন
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-arrow"/></svg>
                        </button>
                    </form>
                    <div class="otp-actions">
                        <form method="post" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="resend">
                            <button type="submit" class="otp-resend" formnovalidate>
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-mail"/></svg>
                                নতুন কোড পাঠান
                            </button>
                        </form>
                        <a class="otp-back" href="<?= e(repdoc_url('public/login/')) ?>">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg>
                            লগইনে ফিরুন
                        </a>
                    </div>
                    <p class="otp-note">জমা দেওয়া ছবি শুধু অ্যাডমিন দেখতে পারবেন; সিদ্ধান্তের পর ছবিগুলো মুছে ফেলা হয়।</p>
                </div>
            </section>
            <?php endif; ?>

        </div>

        <aside class="login-brandpanel" aria-label="Repdoc পরিচিতি">
            <a class="apply-brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — হোমপেজ">
                <img src="<?= e(repdoc_url('src/assets/image/logo.png')) ?>" alt="Repdoc" width="96" height="28">
            </a>

            <div class="login-pitch">
                <span class="kicker"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-lock"/></svg> Account recovery</span>
                <h1>Authenticator হারালেও অ্যাকাউন্ট ফিরে পাওয়া যাবে</h1>
                <p>NID, সেলফি ও ইমেইল কোড দিয়ে পরিচয় যাচাইয়ের পর অ্যাডমিন আপনার 2FA রিসেট করে দেবেন।</p>
            </div>

            <p class="login-panel-foot">
                <a href="<?= e(repdoc_url('/')) ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#i-back"/></svg> সাইটে ফিরুন</a>
            </p>
        </aside>
    </main>

    <?php repdoc_render_bdris_footer(); ?>
    <script src="<?= e(repdoc_url('src/assets/js/auth.js?v=1')) ?>" defer></script>
</body>
</html>
