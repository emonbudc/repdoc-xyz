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
                $relDir = 'love/uploads/2fa-reset/' . bin2hex(random_bytes(16)); // DEC-011: unguessable, no user id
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

// Ajax clients get JSON; plain form posts fall through to the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => $error === '',
        'done' => $done,
        'step' => $done ? 3 : $step,
        'error' => $error,
        'success' => $success,
        'masked_email' => $email !== '' ? repdoc_otp_mask_email($email) : '',
        'resend_wait' => max(0, 60 - (time() - (int) ($_SESSION['repdoc_2far_sent'] ?? 0))),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
$maskedEmail = $email !== '' ? repdoc_otp_mask_email($email) : '';
$resendWait = max(0, 60 - (time() - (int) ($_SESSION['repdoc_2far_sent'] ?? 0)));
$viewStep = $done ? 3 : $step;
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA রিসেট আবেদন — Repdoc</title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#0A2540">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <link rel="manifest" href="<?= e(repdoc_url('public/manifest.webmanifest')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/tokens.css?v=5')) ?>">
    <link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/2fa-reset.css?v=1')) ?>">
</head>
<body class="reset-body">
    <header class="reset-band">
        <a class="reset-brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — হোম">
            <img src="<?= e(repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp')) ?>" alt="Repdoc" height="28">
        </a>
        <h1>2FA রিসেট আবেদন</h1>
        <p>Authenticator হারালে পরিচয় যাচাই করে রিসেটের আবেদন করুন।</p>
    </header>

    <main class="reset-card" id="resetCard" data-step="<?= $viewStep ?>">
        <ol class="reset-steps" data-steps>
            <li data-step-item="1"><span class="reset-step-dot">১</span> ইমেইল কোড</li>
            <li class="reset-step-line" aria-hidden="true"></li>
            <li data-step-item="2"><span class="reset-step-dot">২</span> পরিচয় যাচাই</li>
            <li class="reset-step-line" aria-hidden="true"></li>
            <li data-step-item="3"><span class="reset-step-dot">৩</span> জমা</li>
        </ol>

        <div class="reset-alert reset-alert-error" data-alert="error" role="alert" <?= $error === '' ? 'hidden' : '' ?>><?= e($error) ?></div>
        <div class="reset-alert reset-alert-ok" data-alert="success" role="status" <?= $success === '' ? 'hidden' : '' ?>><?= e($success) ?></div>

        <section data-panel="1" <?= $viewStep !== 1 ? 'hidden' : '' ?>>
            <h2 tabindex="-1">ধাপ ১ — ইমেইল কোড নিন</h2>
            <form data-form="send" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="send">
                <div class="field">
                    <label for="reset-email">অ্যাকাউন্টের ইমেইল</label>
                    <input type="email" id="reset-email" name="email" value="<?= e($email) ?>"
                           placeholder="আপনার অ্যাকাউন্টের ইমেইল ঠিকানা" autocomplete="email" required>
                    <p class="reset-error" data-error="email" hidden></p>
                </div>
                <p class="reset-note">
                    <span class="material-icons" aria-hidden="true">info</span>
                    কোডটি ১০ মিনিট পর্যন্ত কার্যকর থাকবে।
                </p>
                <button type="submit" class="btn btn-primary reset-submit" data-submit>
                    <span class="reset-spinner" hidden></span><span data-submit-label>কোড পাঠান</span>
                </button>
            </form>
            <a class="reset-back" href="<?= e(repdoc_url('public/login/')) ?>">
                <span class="material-icons" aria-hidden="true">arrow_back</span> লগইন পেজে ফিরুন
            </a>
        </section>

        <section data-panel="2" <?= $viewStep !== 2 ? 'hidden' : '' ?>>
            <h2 tabindex="-1">ধাপ ২ — পরিচয় যাচাই</h2>
            <p class="reset-masked">কোড পাঠানো হয়েছে <strong data-masked><?= e($maskedEmail) ?></strong> ঠিকানায়</p>
            <form data-form="submit" method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit">
                <div class="field">
                    <label for="reset-code">ইমেইলে পাঠানো ৬ ডিজিটের কোড</label>
                    <input type="text" id="reset-code" name="code" class="reset-code"
                           inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           autocomplete="one-time-code" placeholder="000000" required>
                    <p class="reset-error" data-error="code" hidden></p>
                </div>
                <p class="reset-masked">NID ও সেলফি শুধু পরিচয় যাচাইয়ের জন্য নেওয়া হয় — শুধু অ্যাডমিন দেখতে পারেন, সিদ্ধান্তের পরপরই মুছে ফেলা হয়।</p>
                <div class="reset-uploads">
                    <div class="field">
                        <span class="reset-upload-label" id="reset-nid-label">NID কার্ডের ছবি</span>
                        <label class="reset-drop" data-drop="nid_photo" aria-labelledby="reset-nid-label">
                            <input type="file" name="nid_photo" accept="image/jpeg,image/png" required>
                            <span class="material-icons reset-drop-icon" aria-hidden="true">badge</span>
                            <span class="reset-drop-text">ছবি বাছুন বা এখানে ছাড়ুন</span>
                            <span class="reset-drop-hint">JPG/PNG · সর্বোচ্চ ৫ MB</span>
                            <img class="reset-thumb" alt="" hidden>
                            <span class="reset-progress" hidden><span></span></span>
                        </label>
                        <button type="button" class="reset-remove" data-remove="nid_photo" hidden>ছবি সরান</button>
                        <p class="reset-error" data-error="nid_photo" hidden></p>
                    </div>
                    <div class="field">
                        <span class="reset-upload-label" id="reset-selfie-label">আপনার সেলফি</span>
                        <label class="reset-drop" data-drop="selfie" aria-labelledby="reset-selfie-label">
                            <input type="file" name="selfie" accept="image/jpeg,image/png" required>
                            <span class="material-icons reset-drop-icon" aria-hidden="true">photo_camera</span>
                            <span class="reset-drop-text">ছবি বাছুন বা এখানে ছাড়ুন</span>
                            <span class="reset-drop-hint">JPG/PNG · সর্বোচ্চ ৫ MB</span>
                            <img class="reset-thumb" alt="" hidden>
                            <span class="reset-progress" hidden><span></span></span>
                        </label>
                        <button type="button" class="reset-remove" data-remove="selfie" hidden>ছবি সরান</button>
                        <p class="reset-error" data-error="selfie" hidden></p>
                    </div>
                </div>
                <div class="field">
                    <label for="reset-reason">রিসেটের কারণ (ঐচ্ছিক)</label>
                    <input type="text" id="reset-reason" name="reason" maxlength="255"
                           placeholder="যেমন: ফোন বদল — Authenticator হারিয়েছে">
                </div>
                <button type="submit" class="btn btn-primary reset-submit" data-submit>
                    <span class="reset-spinner" hidden></span><span data-submit-label>আবেদন জমা দিন</span>
                </button>
            </form>
            <form data-form="resend" method="post" class="reset-resend-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend">
                <button type="submit" class="reset-resend" data-resend data-wait="<?= $resendWait ?>" formnovalidate>
                    <span class="material-icons" aria-hidden="true">mail</span>
                    <span data-resend-label>কোড আবার পাঠান</span>
                </button>
            </form>
            <a class="reset-back" href="<?= e(repdoc_url('public/login/')) ?>">
                <span class="material-icons" aria-hidden="true">arrow_back</span> লগইন পেজে ফিরুন
            </a>
        </section>

        <section data-panel="3" <?= $viewStep !== 3 ? 'hidden' : '' ?>>
            <div class="reset-done">
                <span class="material-icons reset-done-icon" aria-hidden="true">check_circle</span>
                <h2 tabindex="-1">আবেদন জমা হয়েছে</h2>
                <p>অ্যাডমিন যাচাই করে সিদ্ধান্ত জানাবেন। অনুমোদন হলে আবার 2FA চালু করতে পারবেন।</p>
                <a class="btn btn-primary reset-submit" href="<?= e(repdoc_url('public/login/')) ?>">লগইন পেজে যান</a>
            </div>
        </section>
    </main>

    <footer class="reset-footer">© <?= strtr(date('Y'), ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']) ?> Repdoc · বগুড়া, বাংলাদেশ</footer>
    <div class="reset-toasts" data-toasts aria-live="polite"></div>
    <script>window.__resetCsrf = <?= json_encode(csrf_token()) ?>;</script>
    <script defer src="<?= e(repdoc_url('src/assets/js/2fa-reset.js?v=1')) ?>"></script>
</body>
</html>
