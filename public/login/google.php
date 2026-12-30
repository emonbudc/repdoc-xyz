<?php
declare(strict_types=1);

/**
 * Repdoc — Google OAuth 2.0 login initiator.
 *
 * Redirects the browser to Google's authorization endpoint with a single-use
 * CSRF state, OIDC nonce, and PKCE S256 challenge.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/google_auth.php';
repdoc_security_headers();

$next = (string) ($_GET['next'] ?? '');

if (is_logged_in()) {
    redirect($next !== '' ? repdoc_safe_next($next) : repdoc_panel_home());
}

if (!repdoc_google_auth_enabled()) {
    redirect(repdoc_url('public/login/') . '?msg=google_disabled');
}

$ipLimit = repdoc_rate_limit('login_google_ip', repdoc_request_ip(), 30, 900);
if (!$ipLimit['ok']) {
    redirect(repdoc_url('public/login/') . '?msg=google_error');
}

redirect(repdoc_google_auth_start_url($next));
