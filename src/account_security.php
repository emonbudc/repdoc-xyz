<?php
declare(strict_types=1);

/**
 * Repdoc — account security page (shared by admin + UDC panels).
 *
 * One place for password change, optional TOTP 2FA and the bound
 * device / session state. Rendered inside each panel's own shell
 * (admin/accountsecurity.php, Entrepreneur/panel/accountsecurity.php);
 * every action is Ajax (JSON, same URL, CSRF-rotating) with loading
 * feedback in the UI. Reuses the exact server rules of the profile
 * password form and public/2fa/ (current password required, device
 * unbind on password change, TOTP replay protection + failure lock).
 */

require_once __DIR__ . '/bootstrap.php';

if (!function_exists('repdoc_acctsec_json')) {
    function repdoc_acctsec_json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('repdoc_acctsec_state')) {
    /** Live security state for the banner ring / pills / cards. */
    function repdoc_acctsec_state(int $userId): array
    {
        $totpRow = repdoc_totp_row($userId);
        $enrolled = $totpRow !== null && trim((string) ($totpRow['secret'] ?? '')) !== '';
        $device = repdoc_device_row($userId);
        $done = 1 + ($device !== null ? 1 : 0) + ($enrolled ? 1 : 0);
        return [
            'totp_enrolled' => $enrolled,
            'totp_enrolled_at' => $enrolled ? (string) ($totpRow['enrolled_at'] ?? '') : '',
            'device_bound' => $device !== null,
            'device_label' => $device !== null ? (string) ($device['label'] ?? '') : '',
            'device_bound_at' => $device !== null ? (string) ($device['bound_at'] ?? '') : '',
            'device_last_seen' => $device !== null ? (string) ($device['last_seen'] ?? '') : '',
            'device_is_this' => $device !== null && repdoc_device_cookie_matches($userId),
            'score_done' => $done,
            'score_total' => 3,
        ];
    }
}

if (!function_exists('repdoc_acctsec_handle_ajax')) {
    /** Handle an Ajax POST for the account security page; never returns on POST. */
    function repdoc_acctsec_handle_ajax(array $me): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        $userId = (int) $me['id'];
        if (!csrf_verify_request()) {
            repdoc_acctsec_json(['ok' => false, 'error' => 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।'], 403);
        }
        $action = (string) ($_POST['action'] ?? '');
        $db = repdoc_db();

        if ($action === 'password') {
            $limit = repdoc_rate_limit('acctsec_password', (string) $userId, 10, 900);
            if (!$limit['ok']) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'current_password',
                    'error' => 'অনেকবার চেষ্টা করা হয়েছে। ' . max(1, (int) ceil(((int) $limit['retry_after']) / 60)) . ' মিনিট পর আবার চেষ্টা করুন।']);
            }
            $row = repdoc_user_by_id($userId);
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            if ($row === null || !$db) {
                repdoc_acctsec_json(['ok' => false, 'error' => 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।']);
            }
            if (!password_verify($current, (string) ($row['password'] ?? ''))) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'current_password', 'popup' => true,
                    'error' => 'বর্তমান পাসওয়ার্ড ভুল']);
            }
            if (strlen($new) < 8) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'new_password',
                    'error' => 'কমপক্ষে ৮ অক্ষর হতে হবে']);
            }
            if ($new === $current) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'new_password',
                    'error' => 'নতুন পাসওয়ার্ড আগেরটার মতো হতে পারবে না']);
            }
            if ($new !== $confirm) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'confirm_password',
                    'error' => 'দুটি পাসওয়ার্ড মিলছে না']);
            }
            try {
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                   ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
                repdoc_device_unbind($userId);
            } catch (Throwable $ex) {
                repdoc_acctsec_json(['ok' => false, 'error' => 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।']);
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_regenerate_id(true);
            }
            repdoc_acctsec_json(['ok' => true,
                'message' => 'পাসওয়ার্ড বদলানো হয়েছে',
                'note' => 'সব ডিভাইস unbind হয়ে গেছে — পরের লগইনে এই ডিভাইস আবার বাঁধা হবে।',
                'state' => repdoc_acctsec_state($userId)]);
        }

        if ($action === 'totp_secret') {
            if (repdoc_totp_enrolled($userId)) {
                repdoc_acctsec_json(['ok' => false, 'error' => '2FA ইতিমধ্যে চালু আছে।',
                    'state' => repdoc_acctsec_state($userId)]);
            }
            $secret = (string) ($_SESSION['repdoc_totp_setup_secret'] ?? '');
            if ($secret === '') {
                $secret = repdoc_totp_new_secret();
                $_SESSION['repdoc_totp_setup_secret'] = $secret;
            }
            repdoc_acctsec_json(['ok' => true,
                'secret' => trim(chunk_split($secret, 4, ' ')),
                'qr_svg' => repdoc_totp_qr_svg(repdoc_totp_uri((string) $me['email'], $secret))]);
        }

        if ($action === 'totp_confirm') {
            $secret = (string) ($_SESSION['repdoc_totp_setup_secret'] ?? '');
            if ($secret === '') {
                repdoc_acctsec_json(['ok' => false, 'error' => 'সেটআপের মেয়াদ শেষ — আবার শুরু করুন।']);
            }
            $matched = repdoc_totp_match_step($secret, (string) ($_POST['code'] ?? ''));
            if ($matched === null) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'totp_code',
                    'error' => 'কোড মিলছে না, আবার চেষ্টা করুন']);
            }
            if (!repdoc_totp_enroll($userId, $secret, $matched)) {
                repdoc_acctsec_json(['ok' => false, 'error' => 'সেটআপ সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন।']);
            }
            unset($_SESSION['repdoc_totp_setup_secret']);
            repdoc_acctsec_json(['ok' => true, 'message' => '2FA চালু হয়েছে',
                'state' => repdoc_acctsec_state($userId)]);
        }

        if ($action === 'totp_disable') {
            $result = repdoc_totp_verify($userId, (string) ($_POST['code'] ?? ''));
            if ($result['status'] === 'ok') {
                if (!repdoc_totp_remove($userId)) {
                    repdoc_acctsec_json(['ok' => false, 'error' => '2FA বন্ধ করা যায়নি — আবার চেষ্টা করুন।']);
                }
                repdoc_acctsec_json(['ok' => true, 'message' => '2FA বন্ধ করা হয়েছে',
                    'state' => repdoc_acctsec_state($userId)]);
            }
            if ($result['status'] === 'replay') {
                repdoc_acctsec_json(['ok' => false, 'field' => 'totp_disable_code',
                    'error' => 'এই কোডটি ইতিমধ্যে ব্যবহার হয়ে গেছে — অ্যাপে নতুন কোড আসা পর্যন্ত অপেক্ষা করুন।']);
            }
            if ($result['status'] === 'locked') {
                repdoc_acctsec_json(['ok' => false, 'field' => 'totp_disable_code', 'locked' => true,
                    'error' => 'অনেকবার ভুল কোড — ' . (int) ($result['minutes'] ?? 30) . ' মিনিট পর আবার চেষ্টা করুন']);
            }
            if ($result['status'] === 'invalid') {
                repdoc_acctsec_json(['ok' => false, 'field' => 'totp_disable_code',
                    'error' => 'কোডটি সঠিক নয়। আরও ' . (int) ($result['remaining'] ?? 0) . ' বার ভুল হলে কোড যাচাই সাময়িকভাবে লক হয়ে যাবে।']);
            }
            repdoc_acctsec_json(['ok' => false,
                'error' => (string) ($result['error'] ?? 'কোড যাচাই করা যাচ্ছে না।')]);
        }

        repdoc_acctsec_json(['ok' => false, 'error' => 'অনুরোধটি বোঝা যায়নি — আবার চেষ্টা করুন।'], 400);
    }
}

if (!function_exists('repdoc_acctsec_handle_plain')) {
    /**
     * No-JS fallback for the security forms (G1-07): a plain POST (no
     * X-Requested-With) for password / totp_confirm / totp_disable is
     * handled with the same rules as the Ajax handler, then flash +
     * redirect back. Other actions (e.g. profile) are left untouched
     * for the caller's own handler, CSRF included. Never returns when
     * it handles an action.
     */
    function repdoc_acctsec_handle_plain(array $me, string $backUrl, string $hashPrefix): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            return;
        }
        $action = (string) ($_POST['action'] ?? '');
        if (!in_array($action, ['password', 'totp_confirm', 'totp_disable'], true)) {
            return;
        }
        $view = $action === 'password' ? 'password' : 'totp';
        $back = $backUrl . $hashPrefix . $view;
        if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
            redirect($back);
        }
        $userId = (int) $me['id'];
        $db = repdoc_db();

        if ($action === 'password') {
            $limit = repdoc_rate_limit('acctsec_password', (string) $userId, 10, 900);
            if (!$limit['ok']) {
                flash_set('error', 'অনেকবার চেষ্টা করা হয়েছে। ' . max(1, (int) ceil(((int) $limit['retry_after']) / 60)) . ' মিনিট পর আবার চেষ্টা করুন।');
                redirect($back);
            }
            $row = repdoc_user_by_id($userId);
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            if ($row === null || !$db) {
                flash_set('error', 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।');
                redirect($back);
            }
            if (!password_verify($current, (string) ($row['password'] ?? ''))) {
                flash_set('error', 'বর্তমান পাসওয়ার্ড ভুল।');
                redirect($back);
            }
            if (strlen($new) < 8) {
                flash_set('error', 'নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে।');
                redirect($back);
            }
            if ($new === $current) {
                flash_set('error', 'নতুন পাসওয়ার্ড আগেরটার মতো হতে পারবে না।');
                redirect($back);
            }
            if ($new !== $confirm) {
                flash_set('error', 'দুটি পাসওয়ার্ড মিলছে না।');
                redirect($back);
            }
            try {
                $db->prepare('UPDATE users SET password = ? WHERE id = ?')
                   ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
                repdoc_device_unbind($userId);
            } catch (Throwable $ex) {
                flash_set('error', 'পাসওয়ার্ড বদল হয়নি — আবার চেষ্টা করুন।');
                redirect($back);
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                @session_regenerate_id(true);
            }
            flash_set('ok', 'পাসওয়ার্ড বদলানো হয়েছে। সব ডিভাইস unbind হয়ে গেছে — পরের লগইনে এই ডিভাইস আবার বাঁধা হবে।');
            redirect($back);
        }

        if ($action === 'totp_confirm') {
            $secret = (string) ($_SESSION['repdoc_totp_setup_secret'] ?? '');
            if ($secret === '') {
                flash_set('error', '2FA সেটআপ শুরু করা যায়নি — এই ধাপের জন্য JavaScript চালু করে আবার চেষ্টা করুন।');
                redirect($back);
            }
            $matched = repdoc_totp_match_step($secret, (string) ($_POST['code'] ?? ''));
            if ($matched === null) {
                flash_set('error', 'কোড মিলছে না, আবার চেষ্টা করুন।');
                redirect($back);
            }
            if (!repdoc_totp_enroll($userId, $secret, $matched)) {
                flash_set('error', 'সেটআপ সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন।');
                redirect($back);
            }
            unset($_SESSION['repdoc_totp_setup_secret']);
            flash_set('ok', '2FA চালু হয়েছে।');
            redirect($back);
        }

        $result = repdoc_totp_verify($userId, (string) ($_POST['code'] ?? ''));
        if ($result['status'] === 'ok') {
            if (!repdoc_totp_remove($userId)) {
                flash_set('error', '2FA বন্ধ করা যায়নি — আবার চেষ্টা করুন।');
                redirect($back);
            }
            flash_set('ok', '2FA বন্ধ করা হয়েছে।');
            redirect($back);
        }
        if ($result['status'] === 'replay') {
            flash_set('error', 'এই কোডটি ইতিমধ্যে ব্যবহার হয়ে গেছে — অ্যাপে নতুন কোড আসা পর্যন্ত অপেক্ষা করুন।');
        } elseif ($result['status'] === 'locked') {
            flash_set('error', 'অনেকবার ভুল কোড — ' . (int) ($result['minutes'] ?? 30) . ' মিনিট পর আবার চেষ্টা করুন।');
        } elseif ($result['status'] === 'invalid') {
            flash_set('error', 'কোডটি সঠিক নয়। আরও ' . (int) ($result['remaining'] ?? 0) . ' বার ভুল হলে কোড যাচাই সাময়িকভাবে লক হয়ে যাবে।');
        } else {
            flash_set('error', (string) ($result['error'] ?? 'কোড যাচাই করা যাচ্ছে না।'));
        }
        redirect($back);
    }
}

if (!function_exists('repdoc_acctsec_bn_date')) {
    function repdoc_acctsec_bn_date(string $value): string
    {
        $ts = strtotime($value);
        if (!$ts) return '—';
        $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
                   'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $bn = static fn ($n) => strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
                                                    '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        return $bn(date('j', $ts)) . ' ' . $months[(int) date('n', $ts)] . ' ' . $bn(date('Y', $ts));
    }
}

if (!function_exists('repdoc_acctsec_render')) {
    /** Render the account security content inside the caller's panel shell. */
    function repdoc_acctsec_render(array $me, bool $embedded = false): void
    {
        $userId = (int) $me['id'];
        $state = repdoc_acctsec_state($userId);
        $name = trim((string) ($me['fullname'] ?? '')) !== '' ? (string) $me['fullname'] : (string) $me['email'];
        $roleLabel = ($me['role'] ?? '') === 'admin' ? 'অ্যাডমিন' : 'উদ্যোক্তা';
        $photoUrl = repdoc_profile_photo_url($userId);
        $initial = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');
        $enrolled = $state['totp_enrolled'];
        $ringCirc = 188.5; // 2πr, r=30
        $ringOff = $ringCirc * (1 - $state['score_done'] / $state['score_total']);
        $bn = static fn ($n) => strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
                                                    '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
        ?>
<?php if (!str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/')): ?><link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons"><?php endif; ?>
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/account-security.css?v=8')) ?>">
<div class="acctsec" id="acctsec"
     data-state="<?= e(json_encode($state, JSON_UNESCAPED_UNICODE)) ?>"
     data-reset-url="<?= e(repdoc_url('public/2fa-reset/')) ?>">
    <?php if (!$embedded): ?>
    <div class="admin-page-head">
        <div>
            <p class="kicker">Account</p>
            <h1 class="admin-title">সিকিউরিটি সেন্টার</h1>
            <p class="admin-sub">পাসওয়ার্ড, 2FA আর লগড ইন ব্রাউজার — সব সুরক্ষা সেটিংস এক জায়গায়।</p>
        </div>
    </div>

    <div class="acctsec-banner">
        <?php if ($photoUrl !== ''): ?>
            <img class="acctsec-avatar" src="<?= e($photoUrl) ?>" alt="">
        <?php else: ?>
            <span class="acctsec-avatar acctsec-avatar-initial" aria-hidden="true"><?= e($initial) ?></span>
        <?php endif; ?>
        <div class="acctsec-banner-main">
            <div class="acctsec-banner-name"><?= e($name) ?></div>
            <div class="acctsec-banner-contact"><?= e((string) $me['email']) ?></div>
            <div class="acctsec-pills">
                <span class="adm-pill-glass is-blue"><?= e($roleLabel) ?></span>
                <span class="adm-pill-glass <?= $state['device_bound'] ? 'is-green' : 'is-amber' ?>" data-pill="device">
                    <?= $state['device_bound'] ? 'ডিভাইস বাঁধা আছে' : 'ডিভাইস বাঁধা নেই' ?>
                </span>
                <span class="adm-pill-glass <?= $enrolled ? 'is-green' : 'is-amber' ?>" data-pill="totp">
                    <?= $enrolled ? '2FA চালু' : '2FA বন্ধ' ?>
                </span>
            </div>
        </div>
        <div class="acctsec-ring-wrap">
            <svg class="acctsec-ring" width="76" height="76" viewBox="0 0 76 76" role="img"
                 aria-label="সুরক্ষা অবস্থা <?= $bn($state['score_done']) ?>/<?= $bn($state['score_total']) ?>">
                <circle class="acctsec-ring-track" cx="38" cy="38" r="30"></circle>
                <circle class="acctsec-ring-fill" cx="38" cy="38" r="30"
                        stroke-dasharray="<?= $ringCirc ?>" stroke-dashoffset="<?= round($ringOff, 1) ?>"></circle>
            </svg>
            <div class="acctsec-ring-center"><strong data-ring-text><?= $bn($state['score_done']) ?>/<?= $bn($state['score_total']) ?></strong></div>
            <div class="acctsec-ring-caption">সুরক্ষা অবস্থা</div>
        </div>
    </div>

    <?php endif; ?>
    <noscript><p class="acctsec-note"><span class="material-icons" aria-hidden="true">info</span> JavaScript বন্ধ আছে — পাসওয়ার্ড বদল ও 2FA বন্ধ করা যাবে, তবে নতুন 2FA চালু করতে JavaScript লাগবে।</p></noscript>
    <div data-view="list">
        <div class="acctsec-list-card">
            <button type="button" class="acctsec-row" data-open="password">
                <span class="acctsec-chip acctsec-chip-blue"><span class="material-icons" aria-hidden="true">lock</span></span>
                <span class="acctsec-row-main">
                    <span class="acctsec-row-title">পাসওয়ার্ড পরিবর্তন</span>
                    <span class="acctsec-row-sub" data-sub="password">পাসওয়ার্ড সেট করা আছে</span>
                </span>
                <span class="acctsec-status acctsec-status-blue" data-status="password">সেট করা আছে</span>
                <span class="material-icons acctsec-chev" aria-hidden="true">chevron_right</span>
                <span class="acctsec-more">বিস্তারিত <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
            </button>
            <button type="button" class="acctsec-row" data-open="totp">
                <span class="acctsec-chip acctsec-chip-green"><span class="material-icons" aria-hidden="true">phonelink_lock</span></span>
                <span class="acctsec-row-main">
                    <span class="acctsec-row-title">2FA · Google Authenticator</span>
                    <span class="acctsec-row-sub" data-sub="totp">
                        <span class="acctsec-dot <?= $enrolled ? 'is-on' : 'is-off' ?>"></span>
                        <?= $enrolled ? 'চালু আছে' : 'বন্ধ আছে' ?>
                    </span>
                </span>
                <span class="acctsec-status <?= $enrolled ? 'acctsec-status-green' : 'acctsec-status-amber' ?>" data-status="totp">
                    <?= $enrolled ? 'চালু আছে' : 'বন্ধ আছে' ?>
                </span>
                <span class="material-icons acctsec-chev" aria-hidden="true">chevron_right</span>
                <span class="acctsec-more">বিস্তারিত <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
            </button>
            <button type="button" class="acctsec-row" data-open="device">
                <span class="acctsec-chip acctsec-chip-teal"><span class="material-icons" aria-hidden="true">devices</span></span>
                <span class="acctsec-row-main">
                    <span class="acctsec-row-title">লগড ইন ব্রাউজার</span>
                    <span class="acctsec-row-sub" data-sub="device">
                        <?= $state['device_bound']
                            ? e($state['device_label']) . ($state['device_is_this'] ? ' · এই ডিভাইস' : '')
                            : 'কোনো ডিভাইস বাঁধা নেই' ?>
                    </span>
                </span>
                <span class="acctsec-status <?= $state['device_bound'] ? 'acctsec-status-green' : 'acctsec-status-amber' ?>" data-status="device">
                    <?= $state['device_bound'] ? ($state['device_is_this'] ? 'এই ডিভাইস' : 'বাঁধা আছে') : 'বাঁধা নেই' ?>
                </span>
                <span class="material-icons acctsec-chev" aria-hidden="true">chevron_right</span>
                <span class="acctsec-more">বিস্তারিত <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
            </button>
        </div>
    </div>

    <div data-view="password" hidden>
        <button type="button" class="acctsec-back" data-back>
            <span class="material-icons" aria-hidden="true">arrow_back</span> ফিরে যান
        </button>
        <section class="panel acctsec-panel">
            <div class="panel-head">
                <span class="acctsec-chip acctsec-chip-blue"><span class="material-icons" aria-hidden="true">lock</span></span>
                <h2 tabindex="-1">পাসওয়ার্ড পরিবর্তন</h2>
            </div>
            <div class="panel-body">
                <form class="acctsec-form" data-form="password" method="post" action="<?= e((string) ($_SERVER['SCRIPT_NAME'] ?? '')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="acctsec-banner-ok" data-success hidden role="status"></div>
                    <div class="field">
                        <label for="acctsec-current">বর্তমান পাসওয়ার্ড</label>
                        <span class="acctsec-input-wrap">
                            <input type="password" id="acctsec-current" name="current_password" aria-describedby="acctsec-err-current"
                                   placeholder="বর্তমান পাসওয়ার্ড দিন" autocomplete="current-password">
                            <button type="button" class="acctsec-eye" data-eye aria-label="পাসওয়ার্ড দেখান">
                                <span class="material-icons" aria-hidden="true">visibility</span>
                            </button>
                        </span>
                        <p class="acctsec-error" id="acctsec-err-current" data-error="current_password" role="alert" hidden></p>
                    </div>
                    <div class="field">
                        <label for="acctsec-new">নতুন পাসওয়ার্ড</label>
                        <span class="acctsec-input-wrap">
                            <input type="password" id="acctsec-new" name="new_password" aria-describedby="acctsec-err-new" minlength="8"
                                   placeholder="নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর)" autocomplete="new-password">
                            <button type="button" class="acctsec-eye" data-eye aria-label="পাসওয়ার্ড দেখান">
                                <span class="material-icons" aria-hidden="true">visibility</span>
                            </button>
                        </span>
                        <div class="acctsec-meter" data-meter hidden>
                            <span></span><span></span><span></span><span></span>
                            <em data-meter-label></em>
                        </div>
                        <p class="acctsec-error" id="acctsec-err-new" data-error="new_password" role="alert" hidden></p>
                    </div>
                    <div class="field">
                        <label for="acctsec-confirm">নতুন পাসওয়ার্ড আবার লিখুন</label>
                        <span class="acctsec-input-wrap">
                            <input type="password" id="acctsec-confirm" name="confirm_password" aria-describedby="acctsec-err-confirm"
                                   placeholder="নতুন পাসওয়ার্ড আবার লিখুন" autocomplete="new-password">
                            <button type="button" class="acctsec-eye" data-eye aria-label="পাসওয়ার্ড দেখান">
                                <span class="material-icons" aria-hidden="true">visibility</span>
                            </button>
                        </span>
                        <p class="acctsec-error" id="acctsec-err-confirm" data-error="confirm_password" role="alert" hidden></p>
                    </div>
                    <p class="acctsec-caps" data-caps hidden>
                        <span class="material-icons" aria-hidden="true">keyboard_capslock</span> Caps Lock চালু আছে
                    </p>
                    <p class="acctsec-note">
                        <span class="material-icons" aria-hidden="true">info</span>
                        পাসওয়ার্ড বদলালে সব ডিভাইস unbind হয়ে যাবে।
                    </p>
                    <button type="submit" class="btn btn-primary acctsec-submit" data-submit>
                        <span class="acctsec-spinner" hidden></span><span data-submit-label>পাসওয়ার্ড বদলান</span>
                    </button>
                </form>
            </div>
        </section>
    </div>

    <div data-view="totp" hidden>
        <button type="button" class="acctsec-back" data-back>
            <span class="material-icons" aria-hidden="true">arrow_back</span> ফিরে যান
        </button>
        <section class="panel acctsec-panel">
            <div class="panel-head">
                <span class="acctsec-chip acctsec-chip-green"><span class="material-icons" aria-hidden="true">phonelink_lock</span></span>
                <h2 tabindex="-1">2FA · Google Authenticator</h2>
                <span class="acctsec-status <?= $enrolled ? 'acctsec-status-green' : 'acctsec-status-amber' ?>" data-status="totp-head">
                    <?= $enrolled ? 'চালু আছে' : 'বন্ধ আছে' ?>
                </span>
            </div>
            <div class="panel-body">
                <div class="acctsec-banner-ok" data-totp-success hidden role="status"></div>

                <div data-totp-off <?= $enrolled ? 'hidden' : '' ?>>
                    <p class="acctsec-lead">নতুন ডিভাইসে লগইনের সময় অতিরিক্ত যাচাই।</p>
                    <ol class="acctsec-steps" data-totp-steps>
                        <li class="is-active"><span>১</span> অ্যাপে QR স্ক্যান</li>
                        <li><span>২</span> কোড দিন</li>
                        <li><span>৩</span> চালু</li>
                    </ol>
                    <div data-totp-step="1">
                        <div class="acctsec-qr" data-qr>
                            <span class="acctsec-spinner acctsec-spinner-dark"></span>
                        </div>
                        <div class="acctsec-secret-error" data-secret-error role="alert" hidden>
                            <span>QR / সিক্রেট কী লোড হয়নি।</span>
                            <button type="button" class="btn btn-secondary btn-sm" data-secret-retry>আবার চেষ্টা করুন</button>
                        </div>
                        <p class="acctsec-secret-label">স্ক্যান না হলে এই কী অ্যাপে লিখুন — গোপন রাখুন</p>
                        <div class="acctsec-secret">
                            <code data-secret>····</code>
                            <button type="button" class="acctsec-copy" data-copy disabled aria-label="সিক্রেট কী কপি করুন">
                                <span class="material-icons" aria-hidden="true">content_copy</span>
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary acctsec-submit" data-totp-next disabled>
                            <span class="acctsec-spinner" hidden></span><span>স্ক্যান হয়েছে, পরের ধাপ</span>
                        </button>
                    </div>
                    <form data-form="totp-confirm" data-totp-step="2" method="post" action="<?= e((string) ($_SERVER['SCRIPT_NAME'] ?? '')) ?>" hidden novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="totp_confirm">
                        <div class="field">
                            <label for="acctsec-totp-code">অ্যাপের ৬ ডিজিটের কোড</label>
                            <input type="text" id="acctsec-totp-code" name="code" class="acctsec-code" aria-describedby="acctsec-err-totp-code"
                                   inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000">
                            <p class="acctsec-error" id="acctsec-err-totp-code" data-error="totp_code" role="alert" hidden></p>
                        </div>
                        <button type="submit" class="btn btn-primary acctsec-submit" data-submit>
                            <span class="acctsec-spinner" hidden></span><span data-submit-label>2FA চালু করুন</span>
                        </button>
                        <button type="button" class="acctsec-textbtn" data-totp-prev>আগের ধাপ</button>
                    </form>
                </div>

                <div data-totp-on <?= $enrolled ? '' : 'hidden' ?>>
                    <p class="acctsec-lead" data-totp-since>
                        চালু হয়েছে: <?= $enrolled ? e(repdoc_acctsec_bn_date($state['totp_enrolled_at'])) : '' ?>
                    </p>
                    <form data-form="totp-disable" method="post" action="<?= e((string) ($_SERVER['SCRIPT_NAME'] ?? '')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="totp_disable">
                        <div class="field">
                            <label for="acctsec-totp-disable-code">বন্ধ করতে বর্তমান কোড দিন</label>
                            <input type="text" id="acctsec-totp-disable-code" name="code" class="acctsec-code" aria-describedby="acctsec-err-totp-disable"
                                   inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000">
                            <p class="acctsec-error" id="acctsec-err-totp-disable" data-error="totp_disable_code" role="alert" hidden></p>
                        </div>
                        <button type="submit" class="btn acctsec-btn-danger-outline acctsec-submit" data-submit>
                            <span class="acctsec-spinner" hidden></span><span data-submit-label>2FA বন্ধ করুন</span>
                        </button>
                    </form>
                    <button type="button" class="acctsec-textbtn" data-reset-open>অথেনটিকেটর হারিয়েছেন? রিসেট আবেদন করুন</button>
                </div>
            </div>
        </section>
    </div>

    <div data-view="device" hidden>
        <button type="button" class="acctsec-back" data-back>
            <span class="material-icons" aria-hidden="true">arrow_back</span> ফিরে যান
        </button>
        <section class="panel acctsec-panel">
            <div class="panel-head">
                <span class="acctsec-chip acctsec-chip-teal"><span class="material-icons" aria-hidden="true">devices</span></span>
                <h2 tabindex="-1">লগড ইন ব্রাউজার</h2>
            </div>
            <div class="panel-body">
                <div data-device-body>
                    <?php if ($state['device_bound']): ?>
                    <div class="acctsec-device-row">
                        <span class="material-icons acctsec-device-icon" aria-hidden="true">smartphone</span>
                        <span class="acctsec-row-main">
                            <span class="acctsec-row-title"><?= e($state['device_label']) ?></span>
                            <span class="acctsec-row-sub">বাঁধা হয়েছে: <?= e(repdoc_acctsec_bn_date($state['device_bound_at'])) ?></span>
                            <span class="acctsec-row-sub">শেষ সক্রিয়: <?= $state['device_is_this'] ? 'এখনই' : e(repdoc_acctsec_bn_date($state['device_last_seen'])) ?></span>
                        </span>
                        <?php if ($state['device_is_this']): ?>
                            <span class="acctsec-status acctsec-status-green">এই ডিভাইস</span>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <p class="acctsec-lead">কোনো ডিভাইস বাঁধা নেই — পরের লগইনে সেই ডিভাইস বাঁধা হবে।</p>
                    <?php endif; ?>
                    <p class="acctsec-note">
                        <span class="material-icons" aria-hidden="true">info</span>
                        একটি অ্যাকাউন্টে একটি ডিভাইসই বাঁধা থাকে। নতুন ডিভাইসে লগইন করলে এই ডিভাইস থেকে অনুমোদন লাগবে।
                    </p>
                    <p class="acctsec-note">
                        <span class="material-icons" aria-hidden="true">info</span>
                        ডিভাইস হারালে অ্যাডমিনের কাছে ডিভাইস রিসেট চাইতে হবে।
                    </p>
                </div>
            </div>
        </section>

        <section class="panel acctsec-panel">
            <div class="panel-head">
                <span class="acctsec-chip acctsec-chip-blue"><span class="material-icons" aria-hidden="true">schedule</span></span>
                <h2>সেশন</h2>
            </div>
            <div class="panel-body">
                <div class="adm-info-rows">
                    <div class="adm-info-row"><span class="k">Idle timeout</span><span class="v">১ ঘণ্টা (শেষ কার্যকলাপ থেকে)</span></div>
                    <div class="adm-info-row"><span class="k">নতুন ডিভাইস যাচাই</span><span class="v">পুরনো ডিভাইসের অনুমোদন অথবা 2FA কোড</span></div>
                    <div class="adm-info-row"><span class="k">এই সেশন শেষ হতে বাকি</span><span class="v" data-session-timer data-remaining="<?= max(0, 3600 - (time() - (int) ($_SESSION['repdoc_last_activity'] ?? time()))) ?>">৫৯:৫৯</span></div>
                </div>
                <p class="acctsec-note">
                    <span class="material-icons" aria-hidden="true">info</span>
                    পেজে যেকোনো কাজ করলেই সময় আবার শুরু থেকে গোনা হয়। সেশন শেষ হলে আবার লগইন করতে হবে।
                </p>
            </div>
        </section>
    </div>

    <?php if (!$embedded): ?><div class="acctsec-footer">© <?= $bn(date('Y')) ?> Repdoc · বগুড়া, বাংলাদেশ</div><?php endif; ?>

    <div class="acctsec-modal" data-modal="disable-confirm" hidden>
        <div class="acctsec-modal-card" role="dialog" aria-modal="true" aria-labelledby="acctsec-disable-title">
            <h3 id="acctsec-disable-title">2FA বন্ধ করবেন?</h3>
            <p>নতুন ডিভাইসে লগইনে তখন শুধু পুরনো ডিভাইসের অনুমোদনই ভরসা থাকবে।</p>
            <div class="acctsec-modal-actions">
                <button type="button" class="btn btn-secondary" data-modal-close>বাতিল</button>
                <button type="button" class="btn acctsec-btn-danger" data-disable-yes>
                    <span class="acctsec-spinner" hidden></span><span>হ্যাঁ, বন্ধ করুন</span>
                </button>
            </div>
        </div>
    </div>

    <div class="acctsec-modal" data-modal="reset-info" hidden>
        <div class="acctsec-modal-card" role="dialog" aria-modal="true" aria-labelledby="acctsec-reset-title">
            <h3 id="acctsec-reset-title">2FA রিসেট আবেদন</h3>
            <p>অথেনটিকেটর হারালে ইমেইল কোড, NID কার্ডের ছবি আর সেলফি দিয়ে আবেদন করতে হয়। অ্যাডমিন যাচাই করে অনুমোদন দিলে 2FA মুছে যাবে, তখন আবার চালু করতে পারবেন।</p>
            <div class="acctsec-modal-actions">
                <button type="button" class="btn btn-secondary" data-modal-close>বাতিল</button>
                <a class="btn btn-primary" href="<?= e(repdoc_url('public/2fa-reset/')) ?>">রিসেট আবেদন পেজে যান</a>
            </div>
        </div>
    </div>

    <div class="acctsec-modal" data-modal="alert" hidden>
        <div class="acctsec-modal-card" role="alertdialog" aria-modal="true" aria-labelledby="acctsec-alert-title">
            <h3 id="acctsec-alert-title">সমস্যা হয়েছে</h3>
            <p data-alert-text></p>
            <div class="acctsec-modal-actions">
                <button type="button" class="btn btn-primary" data-modal-close>ঠিক আছে</button>
            </div>
        </div>
    </div>

    <div class="acctsec-toasts" data-toasts aria-live="polite"></div>
</div>
<script>window.__acctsecCsrf = <?= json_encode(csrf_token()) ?>;</script>
<script defer src="<?= e(repdoc_url('src/assets/js/account-security.js?v=3')) ?>"></script>
        <?php
    }
}


if (!function_exists('repdoc_profile_section_tabs')) {
    /**
     * Profile page two sections: ব্যক্তিগত তথ্য | সিকিউরিটি সেন্টার.
     * Emits the segmented tab bar + switcher script; the caller wraps
     * its personal-info markup in [data-profile-section="personal"]
     * and the embedded security render in [data-profile-section="security"].
     */
    function repdoc_profile_section_tabs(): void
    {
        ?>
<?php if (!str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/')): ?><link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons"><?php endif; ?>
<link rel="stylesheet" href="<?= e(repdoc_url('src/assets/css/account-security.css?v=8')) ?>">
<div class="profile-sections" role="tablist" aria-label="প্রোফাইল অংশ">
    <button type="button" role="tab" id="tab-personal" aria-selected="true"
            aria-controls="section-personal" data-profile-tab="personal">
        <span class="material-icons" aria-hidden="true">person</span> ব্যক্তিগত তথ্য
    </button>
    <button type="button" role="tab" id="tab-security" aria-selected="false" tabindex="-1"
            aria-controls="section-security" data-profile-tab="security">
        <span class="material-icons" aria-hidden="true">shield</span> সিকিউরিটি সেন্টার
    </button>
</div>
<script>
(function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-profile-tab]'));
    if (!tabs.length) return;
    function show(name, focus, push) {
        tabs.forEach(function (t) {
            var on = t.getAttribute('data-profile-tab') === name;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            if (on && focus) t.focus();
        });
        document.querySelectorAll('[data-profile-section]').forEach(function (s) {
            s.hidden = s.getAttribute('data-profile-section') !== name;
        });
        if (push && history.pushState) history.pushState(null, '', '#' + name);
    }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { show(t.getAttribute('data-profile-tab'), false, true); });
        t.addEventListener('keydown', function (ev) {
            if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') return;
            ev.preventDefault();
            var next = tabs[(i + (ev.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
            show(next.getAttribute('data-profile-tab'), true, true);
        });
    });
    window.addEventListener('popstate', function () {
        if (location.hash.indexOf('#security') === 0) show('security', false, false);
        else if (location.hash === '#personal' || location.hash === '') show('personal', false, false);
    });
    show(location.hash.indexOf('#security') === 0 ? 'security' : 'personal', false, false);
})();
</script>
        <?php
    }
}

if (!function_exists('repdoc_profile_edit_ajax')) {
    /** Ajax profile edit (photo/name/phone) from the banner pen popup. */
    function repdoc_profile_edit_ajax(array $me): void
    {
        $userId = (int) $me['id'];
        if (!csrf_verify_request()) {
            repdoc_acctsec_json(['ok' => false, 'error' => 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।'], 403);
        }
        $db = repdoc_db();
        $row = repdoc_user_by_id($userId);
        if ($row === null || !$db) {
            repdoc_acctsec_json(['ok' => false, 'error' => 'প্রোফাইল সেভ হয়নি — আবার চেষ্টা করুন।']);
        }
        $fullname = trim((string) ($_POST['fullname'] ?? ''));
        $fullname = function_exists('mb_substr') ? mb_substr($fullname, 0, 120, 'UTF-8') : substr($fullname, 0, 120);
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $phone = function_exists('mb_substr') ? mb_substr($phone, 0, 32, 'UTF-8') : substr($phone, 0, 32);
        if ($fullname === '') {
            repdoc_acctsec_json(['ok' => false, 'field' => 'fullname', 'error' => 'নাম খালি রাখা যাবে না।']);
        }
        if ($phone !== '' && preg_match('/^[0-9+\-\s]+$/', $phone) !== 1) {
            repdoc_acctsec_json(['ok' => false, 'field' => 'phone', 'error' => 'ফোন নম্বরটি সঠিক নয়।']);
        }
        $oldPhoto = (string) ($row['photo'] ?? '');
        $newPhoto = $oldPhoto;
        if (isset($_FILES['photo']) && is_array($_FILES['photo'])
            && (int) ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = repdoc_store_profile_photo($_FILES['photo'], $userId);
            if (empty($stored['ok'])) {
                repdoc_acctsec_json(['ok' => false, 'field' => 'photo',
                    'error' => (string) ($stored['message'] ?? 'ছবি আপলোড হয়নি।')]);
            }
            $newPhoto = (string) $stored['path'];
        } elseif (!empty($_POST['remove_photo'])) {
            $newPhoto = '';
        }
        try {
            $db->prepare('UPDATE users SET fullname = ?, phone = ?, photo = ? WHERE id = ?')
               ->execute([$fullname, $phone, $newPhoto, $userId]);
        } catch (Throwable $ex) {
            if ($newPhoto !== $oldPhoto && $newPhoto !== '') {
                repdoc_remove_profile_photo($newPhoto, $userId);
            }
            repdoc_acctsec_json(['ok' => false, 'error' => 'প্রোফাইল সেভ হয়নি — আবার চেষ্টা করুন।']);
        }
        if ($newPhoto !== $oldPhoto && $oldPhoto !== '') {
            repdoc_remove_profile_photo($oldPhoto, $userId);
        }
        $_SESSION['repdoc_fullname'] = $fullname;
        repdoc_acctsec_json(['ok' => true, 'message' => 'প্রোফাইল সেভ হয়েছে',
            'fullname' => $fullname, 'phone' => $phone,
            'photo_url' => repdoc_profile_photo_url($userId)]);
    }
}

if (!function_exists('repdoc_profile_edit_pen')) {
    /** Small pen button on the profile banner card. */
    function repdoc_profile_edit_pen(): void
    {
        ?>
<button type="button" class="profile-edit-pen" data-profile-edit-open>
    <span class="material-icons" aria-hidden="true">edit</span><span>তথ্য এডিট করুন</span>
</button>
        <?php
    }
}

if (!function_exists('repdoc_profile_edit_modal')) {
    /** Edit popup (photo/name/phone) — security-center animation/UX style. */
    function repdoc_profile_edit_modal(array $row, string $avatarSrc, bool $hasPhoto): void
    {
        ?>
<div class="acctsec-modal" data-modal="profile-edit" hidden>
    <div class="acctsec-modal-card profile-edit-card" role="dialog" aria-modal="true" aria-labelledby="profile-edit-title">
        <h3 id="profile-edit-title">তথ্য এডিট করুন</h3>
        <form data-form="profile-edit" method="post" action="<?= e((string) ($_SERVER['SCRIPT_NAME'] ?? '')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="profile-edit-photo">
                <img src="<?= e($avatarSrc) ?>" alt="" data-edit-preview>
                <label class="btn btn-secondary btn-sm profile-edit-pick">
                    <span class="material-icons" aria-hidden="true">photo_camera</span> ছবি বাছুন
                    <input type="file" name="photo" accept="image/jpeg,image/png" hidden>
                </label>
                <?php if ($hasPhoto): ?>
                <label class="profile-edit-remove">
                    <input type="checkbox" name="remove_photo" value="1"> বর্তমান ছবি মুছুন
                </label>
                <?php endif; ?>
            </div>
            <p class="acctsec-error" id="profile-err-photo" data-error="photo" role="alert" hidden></p>
            <div class="field">
                <label for="profile-edit-name">নাম</label>
                <input type="text" id="profile-edit-name" name="fullname" required maxlength="120" aria-describedby="profile-err-fullname"
                       placeholder="আপনার নাম" value="<?= e((string) ($row['fullname'] ?? '')) ?>">
                <p class="acctsec-error" id="profile-err-fullname" data-error="fullname" role="alert" hidden></p>
            </div>
            <div class="field">
                <label for="profile-edit-phone">ফোন</label>
                <input type="text" id="profile-edit-phone" name="phone" maxlength="32" inputmode="tel" aria-describedby="profile-err-phone"
                       placeholder="মোবাইল নম্বর" value="<?= e((string) ($row['phone'] ?? '')) ?>">
                <p class="acctsec-error" id="profile-err-phone" data-error="phone" role="alert" hidden></p>
            </div>
            <div class="field">
                <label for="profile-edit-email">ইমেইল (লগইন আইডি — বদলানো যায় না)</label>
                <input type="text" id="profile-edit-email" value="<?= e((string) ($row['email'] ?? '')) ?>" disabled>
            </div>
            <div class="acctsec-modal-actions">
                <button type="button" class="btn btn-secondary" data-profile-edit-close>বাতিল</button>
                <button type="submit" class="btn btn-primary" data-submit>
                    <span class="acctsec-spinner" hidden></span><span data-submit-label>সেভ করুন</span>
                </button>
            </div>
        </form>
    </div>
</div>
<div class="acctsec-toasts" data-profile-toasts aria-live="polite"></div>
<script>
(function () {
    var modal = document.querySelector('[data-modal="profile-edit"]');
    if (!modal) return;
    var csrf = window.__acctsecCsrf || '';
    var form = modal.querySelector('[data-form="profile-edit"]');
    function toast(msg) {
        var box = document.querySelector('[data-profile-toasts]');
        var el = document.createElement('div');
        el.className = 'acctsec-toast';
        el.textContent = msg;
        box.appendChild(el);
        setTimeout(function () { el.remove(); }, 3400);
    }
    var lastTrigger = null;
    function open(ev) {
        lastTrigger = (ev && ev.currentTarget) || document.activeElement;
        modal.hidden = false;
        var name = form.querySelector('[name="fullname"]');
        if (name) name.focus();
    }
    function close() {
        if (modal.dataset.loading === '1') return;
        modal.hidden = true;
        if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus({ preventScroll: true });
        lastTrigger = null;
    }
    function fieldError(field, msg) {
        var el = form.querySelector('[data-error="' + field + '"]');
        if (el) { el.textContent = msg; el.hidden = false; }
        var input = form.querySelector('[name="' + field + '"]');
        if (input && input.type !== 'file') {
            input.setAttribute('aria-invalid', 'true');
            input.scrollIntoView({ block: 'center' });
            input.focus({ preventScroll: true });
        } else if (el) {
            el.scrollIntoView({ block: 'center' });
        }
    }
    document.querySelectorAll('[data-profile-edit-open]').forEach(function (b) {
        b.addEventListener('click', open);
    });
    modal.querySelector('[data-profile-edit-close]').addEventListener('click', close);
    modal.addEventListener('click', function (ev) { if (ev.target === modal) close(); });
    document.addEventListener('keydown', function (ev) {
        if (modal.hidden) return;
        if (ev.key === 'Escape') { close(); return; }
        if (ev.key !== 'Tab') return;
        var items = Array.prototype.slice.call(modal.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), [tabindex]:not([tabindex="-1"])'))
            .filter(function (el) { return el.offsetParent !== null; });
        if (!items.length) return;
        var first = items[0], last = items[items.length - 1];
        if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
        else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
        else if (!modal.contains(document.activeElement)) { ev.preventDefault(); first.focus(); }
    });
    var file = form.querySelector('input[type="file"]');
    var preview = form.querySelector('[data-edit-preview]');
    file.addEventListener('change', function () {
        if (file.files && file.files[0]) preview.src = URL.createObjectURL(file.files[0]);
    });
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        form.querySelectorAll('.acctsec-error').forEach(function (el) { el.hidden = true; });
        form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
        var name = form.querySelector('[name="fullname"]').value.trim();
        if (!name) { fieldError('fullname', 'নাম খালি রাখা যাবে না।'); return; }
        var phone = form.querySelector('[name="phone"]').value.trim();
        if (phone && !/^[0-9+\-\s]+$/.test(phone)) { fieldError('phone', 'ফোন নম্বরটি সঠিক নয়।'); return; }
        var btn = form.querySelector('[data-submit]');
        var spin = btn.querySelector('.acctsec-spinner');
        var lab = btn.querySelector('[data-submit-label]');
        modal.dataset.loading = '1';
        btn.disabled = true;
        spin.hidden = false;
        lab.textContent = 'অপেক্ষা করুন…';
        var body = new FormData(form);
        body.set('action', 'profile');
        body.set('csrf_token', window.__acctsecCsrf || csrf);
        var ctrl = ('AbortController' in window) ? new AbortController() : null;
        var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 30000) : null;
        fetch(window.location.pathname, {
            method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: ctrl ? ctrl.signal : undefined
        }).then(function (res) {
            var fresh = res.headers.get('X-CSRF-Token');
            if (fresh) { csrf = fresh; window.__acctsecCsrf = fresh; }
            return res.json();
        }).then(function (res) {
            if (timer) clearTimeout(timer);
            modal.dataset.loading = '';
            btn.disabled = false;
            spin.hidden = true;
            lab.textContent = 'সেভ করুন';
            if (res.ok) {
                close();
                document.querySelectorAll('.pb-name').forEach(function (el) { el.textContent = res.fullname; });
                document.querySelectorAll('[data-profile-phone]').forEach(function (el) { el.textContent = res.phone || '—'; });
                if (res.photo_url) {
                    document.querySelectorAll('.pb-avatar').forEach(function (el) { el.src = res.photo_url; });
                    preview.src = res.photo_url;
                }
                toast(res.message);
            } else if (res.field) {
                fieldError(res.field, res.error);
            } else {
                toast(res.error || 'প্রোফাইল সেভ হয়নি — আবার চেষ্টা করুন।');
            }
        }).catch(function (err) {
            if (timer) clearTimeout(timer);
            modal.dataset.loading = '';
            btn.disabled = false;
            spin.hidden = true;
            lab.textContent = 'সেভ করুন';
            toast(err && err.name === 'AbortError'
                ? 'সময় বেশি লাগছে — নেটওয়ার্ক চেক করে আবার চেষ্টা করুন।'
                : 'সংযোগে সমস্যা হয়েছে — আবার চেষ্টা করুন।');
        });
    });
})();
</script>
        <?php
    }
}
