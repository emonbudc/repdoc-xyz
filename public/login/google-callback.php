<?php
declare(strict_types=1);

/**
 * Repdoc — Google OAuth 2.0 callback handler.
 *
 * Exchanges the authorization code using the session PKCE verifier, verifies
 * the Google ID token, matches an existing approved account (linking google_sub
 * on first verified email match), and applies the exact same device-binding
 * and 2FA checks as password login.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/google_auth.php';
repdoc_security_headers();

if (is_logged_in()) {
    redirect(repdoc_panel_home());
}

if (!repdoc_google_auth_enabled()) {
    redirect(repdoc_url('public/login/') . '?msg=google_disabled');
}

$ipLimit = repdoc_rate_limit('login_google_cb_ip', repdoc_request_ip(), 30, 900);
if (!$ipLimit['ok']) {
    redirect(repdoc_url('public/login/') . '?msg=google_error');
}

// User cancelled or Google returned an error.
if (isset($_GET['error']) && (string) $_GET['error'] !== '') {
    unset($_SESSION[REPDOC_GOOGLE_OAUTH_SESSION_KEY]);
    redirect(repdoc_url('public/login/') . '?msg=google_denied');
}

$state = (string) ($_GET['state'] ?? '');
$code  = (string) ($_GET['code'] ?? '');
$handshake = repdoc_google_auth_consume_state($state);
if ($handshake === null || $code === '') {
    redirect(repdoc_url('public/login/') . '?msg=google_invalid');
}

$exchange = repdoc_google_auth_exchange($code, $handshake['code_verifier']);
if (!$exchange['ok']) {
    redirect(repdoc_url('public/login/') . '?msg=google_error');
}

$verified = repdoc_google_auth_verify_id_token((string) $exchange['id_token'], $handshake['nonce']);
if (!$verified['ok']) {
    redirect(repdoc_url('public/login/') . '?msg=google_invalid');
}

$db = repdoc_db();
if (!$db) {
    redirect(repdoc_url('public/login/') . '?msg=google_error');
}

$match = repdoc_google_auth_resolve_user($db, (string) $verified['sub'], (string) $verified['email']);
if (!$match['ok']) {
    $reason = (string) ($match['reason'] ?? 'error');
    if ($reason === 'unregistered') {
        redirect(repdoc_url('public/login/') . '?msg=google_unregistered');
    }
    if ($reason === 'mismatch') {
        redirect(repdoc_url('public/login/') . '?msg=google_mismatch');
    }
    redirect(repdoc_url('public/login/') . '?msg=google_error');
}

$user = $match['user'];
if (($user['status'] ?? '') !== 'approved') {
    redirect(repdoc_url('public/login/') . '?msg=google_pending');
}

$uid = (int) $user['id'];
$next = (string) $handshake['next'];
$deviceRow = repdoc_device_row($uid);
$boundHere = $deviceRow !== null && repdoc_device_cookie_matches($uid);

if ($deviceRow !== null && !$boundHere) {
    if (repdoc_totp_enrolled($uid)) {
        repdoc_totp_pending_start($user, $next);
        redirect(repdoc_url('public/2fa/'));
    }
    $req = repdoc_device_request_create($user, $next);
    if (!$req['ok']) {
        flash_set('error', (string) $req['error']);
        redirect(repdoc_url('public/login/'));
    }
    redirect(repdoc_url('public/login/') . '?pending=1');
}

login_user($user);
repdoc_device_bind($uid);
redirect($next !== '' ? repdoc_safe_next($next) : repdoc_panel_home());
