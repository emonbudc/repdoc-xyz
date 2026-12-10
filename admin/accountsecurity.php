<?php
declare(strict_types=1);

/**
 * Repdoc — admin: account security.
 * Password change, optional 2FA, bound device and session state.
 * Shared renderer/handler: src/account_security.php (Ajax).
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/account_security.php';

$me = current_user();
repdoc_acctsec_handle_ajax($me);

admin_page_start('অ্যাকাউন্ট সিকিউরিটি', 'accountsecurity.php');
admin_notice();
repdoc_acctsec_render($me);
admin_page_end();
