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
repdoc_acctsec_handle_ajax($me);

udc_page_start('অ্যাকাউন্ট সিকিউরিটি', 'accountsecurity.php');
udc_notice();
repdoc_acctsec_render($me);
udc_page_end();
