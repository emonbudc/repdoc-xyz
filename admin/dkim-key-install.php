<?php
declare(strict_types=1);

/**
 * Repdoc — one-time DKIM private-key install endpoint (2026-12-13).
 *
 * Token endpoint (no admin session): POST only, header X-Dkim-Token
 * checked against the sha256 hash below. mode=install accepts
 * private_key_pem, verifies it matches the expected public-key
 * fingerprint, and writes REPDOC_LOVE/dkim-private.pem (0600).
 * mode=test-send sends one DKIM test mail to the owner.
 * This file is stubbed to 410 Gone right after use.
 */

define('REPDOC_NO_AUTO_SESSION', true);
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/mail.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function dkim_install_reply(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    dkim_install_reply(405, ['ok' => false, 'error' => 'method_not_allowed']);
}

// sha256 of the install token; the token itself is never stored in code.
$expectedHash = '8906726a99e553854ca22e245123c0ad9b6efbef1b8b689c4a17dd6bcdd7dd8a';
$given = (string) ($_SERVER['HTTP_X_DKIM_TOKEN'] ?? '');
if ($given === '' || !hash_equals($expectedHash, hash('sha256', $given))) {
    dkim_install_reply(403, ['ok' => false, 'error' => 'forbidden']);
}

// sha256 of the expected DKIM public key (DER). Public value, safe in code.
$expectedFingerprint = '714cc6b31d44648e9aeeecb56f7060e2c59d74968cf0ed8e01e00de0c54aa44d';

$mode = (string) ($_POST['mode'] ?? 'install');

if ($mode === 'test-send') {
    $html = '<p>আসসালামু আলাইকুম,</p>'
        . '<p>এটি Repdoc-এর DKIM টেস্ট ইমেইল। Gmail-এ মেইলটি খুলে '
        . '<strong>Show original</strong>-এ DKIM: PASS দেখা উচিত।</p>'
        . '<p>Repdoc টিম<br>https://repdoc.xyz</p>';
    $text = "আসসালামু আলাইকুম,\n\nএটি Repdoc-এর DKIM টেস্ট ইমেইল। "
        . "Gmail-এ Show original-এ DKIM: PASS দেখা উচিত।\n\nRepdoc টিম\nhttps://repdoc.xyz\n";
    $sent = repdoc_send_logged_mail('emonbaluahat@gmail.com', 'Repdoc DKIM test', $html, $text, 0);
    dkim_install_reply(200, ['ok' => $sent, 'sent' => $sent]);
}

if ($mode !== 'install') {
    dkim_install_reply(400, ['ok' => false, 'error' => 'bad_mode']);
}

$pem = (string) ($_POST['private_key_pem'] ?? '');
$key = $pem !== '' ? @openssl_pkey_get_private($pem) : false;
if ($key === false) {
    dkim_install_reply(400, ['ok' => false, 'error' => 'bad_key']);
}
$details = openssl_pkey_get_details($key);
$pubPem = is_array($details) ? (string) ($details['key'] ?? '') : '';
$pubDer = base64_decode((string) preg_replace('/-----[^-]+-----|\s+/', '', $pubPem), true);
if (!is_string($pubDer) || $pubDer === '') {
    dkim_install_reply(400, ['ok' => false, 'error' => 'bad_key']);
}
$fingerprint = hash('sha256', $pubDer);
if (!hash_equals($expectedFingerprint, $fingerprint)) {
    dkim_install_reply(400, ['ok' => false, 'error' => 'fingerprint_mismatch']);
}

$target = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'dkim-private.pem';
if (@file_put_contents($target, $pem, LOCK_EX) === false) {
    dkim_install_reply(500, ['ok' => false, 'error' => 'write_failed']);
}
@chmod($target, 0600);

dkim_install_reply(200, ['ok' => true, 'fingerprint' => $fingerprint]);
