<?php
declare(strict_types=1);

/**
 * Repdoc — UDC panel: account security.
 * Password change, optional 2FA, bound device and session state.
 * Shared renderer/handler: src/account_security.php (Ajax).
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/src/account_security.php';

$me = current_user();
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
    repdoc_acctsec_handle_ajax($me);
}
repdoc_acctsec_handle_plain($me, repdoc_url('Entrepreneur/panel/accountsecurity.php'), '#');

udc_page_start('সিকিউরিটি সেন্টার', 'accountsecurity.php');
udc_notice();
repdoc_acctsec_render($me);
udc_page_end();
