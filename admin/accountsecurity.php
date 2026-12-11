<?php
declare(strict_types=1);

/**
 * Repdoc — admin: account security.
 * Password change, optional 2FA, bound device and session state.
 * Shared renderer/handler: src/account_security.php (Ajax).
 *
 * Group 14 fresh redo, 2026-12-11: verified — this file carries no
 * page markup of its own (everything renders via the shared
 * repdoc_acctsec_render() in src/account_security.php), so there is
 * nothing to convert here; zero inline styles, zero <style>. The
 * renderer, its CSS (account-security.css, 2fa-reset.css) and its JS
 * are untouched. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/account_security.php';

$me = current_user();
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
    repdoc_acctsec_handle_ajax($me);
}
repdoc_acctsec_handle_plain($me, 'accountsecurity.php', '#');

admin_page_start('সিকিউরিটি সেন্টার', 'accountsecurity.php');
admin_notice();
repdoc_acctsec_render($me);
admin_page_end();
