<?php
declare(strict_types=1);

if (defined('REPDOC_LOVE')) {
    $__mailConfig = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'mail-config.php';
    if (is_file($__mailConfig)) require_once $__mailConfig;
    unset($__mailConfig);
}

if (!function_exists('repdoc_mail_from')) {
    function repdoc_mail_from(): string
    {
        $from = trim(repdoc_env('REPDOC_MAIL_FROM', 'noreply@repdoc.xyz'));
        return filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : 'noreply@repdoc.xyz';
    }
}

if (!function_exists('repdoc_mail_from_name')) {
    function repdoc_mail_from_name(): string
    {
        return trim(repdoc_env('REPDOC_MAIL_FROM_NAME', 'Repdoc'));
    }
}

if (!function_exists('repdoc_send_mail')) {
    function repdoc_send_mail(string $to, string $subject, string $html, string $text = ''): bool
    {
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

        $subject = trim(str_replace(["\r", "\n"], ' ', $subject));
        if ($subject === '') return false;

        if ($text === '') {
            $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim(preg_replace("/\n{3,}/", "\n\n", $text));
        }

        $from = repdoc_mail_from();
        $fromName = repdoc_mail_from_name();
        $replyTo = repdoc_env('REPDOC_MAIL_REPLY_TO', 'support@repdoc.xyz');
        if (!filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $replyTo = $from;

        $boundary = '=_repdoc_' . bin2hex(random_bytes(10));
        $body = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text), 76, "\r\n")
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . "--{$boundary}--";

        $headers = [
            'MIME-Version: 1.0',
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $from . '>',
            'Reply-To: ' . $replyTo,
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: Repdoc',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@repdoc.xyz>',
        ];

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $smtpHost = trim(repdoc_env('REPDOC_SMTP_HOST', ''));
        if ($smtpHost !== '') {
            $smtpPort = (int) repdoc_env('REPDOC_SMTP_PORT', '587');
            $smtpSecure = strtolower(trim(repdoc_env('REPDOC_SMTP_SECURE', $smtpPort === 465 ? 'ssl' : 'tls')));
            $smtpUser = trim(repdoc_env('REPDOC_SMTP_USER', $from));
            $smtpPass = (string) repdoc_env('REPDOC_SMTP_PASS', '');
            $message = 'To: ' . $to . "\r\n"
                . 'Date: ' . date('r') . "\r\n"
                . 'Subject: ' . $encodedSubject . "\r\n"
                . implode("\r\n", $headers) . "\r\n\r\n" . $body;
            return repdoc_smtp_send($smtpHost, $smtpPort, $smtpSecure, $smtpUser, $smtpPass, $from, $to, $message);
        }
        return @mail($to, $encodedSubject, $body, implode("\r\n", $headers), '-f' . $from);
    }
}


if (!function_exists('repdoc_smtp_read')) {
    function repdoc_smtp_read($fp): string
    {
        $out = '';
        while (($line = fgets($fp, 2048)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $out;
    }
}

if (!function_exists('repdoc_smtp_expect')) {
    function repdoc_smtp_expect($fp, array $codes, string &$error = ''): bool
    {
        $resp = repdoc_smtp_read($fp);
        $code = (int) substr($resp, 0, 3);
        if (in_array($code, $codes, true)) return true;
        $error = trim($resp);
        return false;
    }
}

if (!function_exists('repdoc_smtp_put')) {
    function repdoc_smtp_put($fp, string $line): bool
    {
        return fwrite($fp, $line . "\r\n") !== false;
    }
}

if (!function_exists('repdoc_smtp_send')) {
    function repdoc_smtp_send(string $host, int $port, string $secure, string $user, string $pass, string $from, string $to, string $message): bool
    {
        $error = '';
        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 20);
        if (!is_resource($fp)) {
            error_log('Repdoc SMTP connect failed: ' . $errstr);
            return false;
        }
        stream_set_timeout($fp, 20);

        try {
            if (!repdoc_smtp_expect($fp, [220], $error)) throw new RuntimeException('greeting: ' . $error);
            repdoc_smtp_put($fp, 'EHLO repdoc.xyz');
            if (!repdoc_smtp_expect($fp, [250], $error)) throw new RuntimeException('ehlo: ' . $error);

            if ($secure === 'tls') {
                repdoc_smtp_put($fp, 'STARTTLS');
                if (!repdoc_smtp_expect($fp, [220], $error)) throw new RuntimeException('starttls: ' . $error);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('tls negotiation failed');
                }
                repdoc_smtp_put($fp, 'EHLO repdoc.xyz');
                if (!repdoc_smtp_expect($fp, [250], $error)) throw new RuntimeException('ehlo tls: ' . $error);
            }

            if ($user !== '') {
                repdoc_smtp_put($fp, 'AUTH LOGIN');
                if (!repdoc_smtp_expect($fp, [334], $error)) throw new RuntimeException('auth: ' . $error);
                repdoc_smtp_put($fp, base64_encode($user));
                if (!repdoc_smtp_expect($fp, [334], $error)) throw new RuntimeException('auth user: ' . $error);
                repdoc_smtp_put($fp, base64_encode($pass));
                if (!repdoc_smtp_expect($fp, [235], $error)) throw new RuntimeException('auth pass: ' . $error);
            }

            repdoc_smtp_put($fp, 'MAIL FROM:<' . $from . '>');
            if (!repdoc_smtp_expect($fp, [250], $error)) throw new RuntimeException('mail from: ' . $error);
            repdoc_smtp_put($fp, 'RCPT TO:<' . $to . '>');
            if (!repdoc_smtp_expect($fp, [250, 251], $error)) throw new RuntimeException('rcpt: ' . $error);
            repdoc_smtp_put($fp, 'DATA');
            if (!repdoc_smtp_expect($fp, [354], $error)) throw new RuntimeException('data: ' . $error);

            $stuffed = preg_replace('/^\./m', '..', $message);
            $stuffed = rtrim($stuffed, "\r\n") . "\r\n.\r\n";
            if (fwrite($fp, $stuffed) === false) throw new RuntimeException('write body failed');
            if (!repdoc_smtp_expect($fp, [250], $error)) throw new RuntimeException('send: ' . $error);

            repdoc_smtp_put($fp, 'QUIT');
            @fclose($fp);
            return true;
        } catch (Throwable $e) {
            error_log('Repdoc SMTP error: ' . $e->getMessage());
            @fclose($fp);
            return false;
        }
    }
}

if (!function_exists('repdoc_mail_reset_html')) {
    function repdoc_mail_reset_html(string $fullname, string $link, int $minutes): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'Repdoc ব্যবহারকারী';
        $safeName = e($name);
        $safeLink = e($link);
        $mins = (string) max(1, $minutes);

        return '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>পাসওয়ার্ড রিসেট</title></head>'
            . '<body style="margin:0;padding:0;background:#eef4fb;font-family:Inter,\'Noto Sans Bengali\',Arial,sans-serif;color:#0b1b3f;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4fb;padding:32px 14px;">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:22px;overflow:hidden;box-shadow:0 18px 40px rgba(15,40,80,.10);">'
            . '<tr><td style="padding:26px 30px;background:linear-gradient(135deg,#1d6ef5,#0b4fd6);color:#ffffff;">'
            . '<div style="font-size:22px;font-weight:800;letter-spacing:-.02em;">Repdoc</div>'
            . '<div style="margin-top:4px;font-size:13px;opacity:.85;">পাসওয়ার্ড রিসেট অনুরোধ</div>'
            . '</td></tr>'
            . '<tr><td style="padding:30px;">'
            . '<p style="margin:0 0 14px;font-size:16px;font-weight:700;">প্রিয় ' . $safeName . ',</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#475569;">আপনার Repdoc অ্যাকাউন্টের পাসওয়ার্ড রিসেট করার জন্য আমরা একটি অনুরোধ পেয়েছি। নিচের বাটনে ক্লিক করে নতুন পাসওয়ার্ড সেট করুন।</p>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr><td style="border-radius:12px;background:#1d6ef5;">'
            . '<a href="' . $safeLink . '" style="display:inline-block;padding:15px 30px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;border-radius:12px;">নতুন পাসওয়ার্ড সেট করুন</a>'
            . '</td></tr></table>'
            . '<p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#64748b;">এই লিংকটি ' . $mins . ' মিনিট পর্যন্ত সক্রিয় থাকবে এবং একবারই ব্যবহার করা যাবে।</p>'
            . '<p style="margin:0 0 18px;font-size:13px;line-height:1.7;color:#64748b;">আপনি অনুরোধ না করে থাকলে এই ইমেইলটি উপেক্ষা করুন — আপনার পাসওয়ার্ড অপরিবর্তিত থাকবে।</p>'
            . '<div style="padding:14px 16px;border-radius:12px;background:#f1f5fb;font-size:12px;line-height:1.7;color:#64748b;word-break:break-all;">'
            . 'বাটন কাজ না করলে এই লিংকটি ব্রাউজারে খুলুন:<br><a href="' . $safeLink . '" style="color:#1d6ef5;">' . $safeLink . '</a>'
            . '</div>'
            . '</td></tr>'
            . '<tr><td style="padding:18px 30px;background:#f8fafc;color:#94a3b8;font-size:12px;line-height:1.7;">'
            . 'এটি একটি স্বয়ংক্রিয় ইমেইল — সরাসরি উত্তর দেবেন না। সহায়তার জন্য <a href="mailto:support@repdoc.xyz" style="color:#1d6ef5;">support@repdoc.xyz</a>'
            . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}

if (!function_exists('repdoc_mail_reset_text')) {
    function repdoc_mail_reset_text(string $fullname, string $link, int $minutes): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'Repdoc ব্যবহারকারী';
        $mins = (string) max(1, $minutes);
        return "প্রিয় {$name},\n\n"
            . "আপনার Repdoc অ্যাকাউন্টের পাসওয়ার্ড রিসেট করার জন্য একটি অনুরোধ পাওয়া গেছে।\n"
            . "নতুন পাসওয়ার্ড সেট করতে এই লিংকটি খুলুন:\n{$link}\n\n"
            . "লিংকটি {$mins} মিনিট পর্যন্ত সক্রিয় থাকবে এবং একবারই ব্যবহার করা যাবে।\n"
            . "আপনি অনুরোধ না করে থাকলে এই ইমেইল উপেক্ষা করুন।\n\n"
            . "Repdoc\nsupport@repdoc.xyz\n";
    }
}

if (!function_exists('repdoc_mail_otp_html')) {
    function repdoc_mail_otp_html(string $fullname, string $code, int $minutes): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'Repdoc ব্যবহারকারী';
        $safeName = e($name);
        $safeCode = e($code);
        $mins = (string) max(1, $minutes);

        return '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>লগইন কোড</title></head>'
            . '<body style="margin:0;padding:0;background:#eef4fb;font-family:Inter,\'Noto Sans Bengali\',Arial,sans-serif;color:#0b1b3f;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4fb;padding:32px 14px;">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:22px;overflow:hidden;box-shadow:0 18px 40px rgba(15,40,80,.10);">'
            . '<tr><td style="padding:26px 30px;background:linear-gradient(135deg,#1d6ef5,#0b4fd6);color:#ffffff;">'
            . '<div style="font-size:22px;font-weight:800;letter-spacing:-.02em;">Repdoc</div>'
            . '<div style="margin-top:4px;font-size:13px;opacity:.85;">লগইন ভেরিফিকেশন</div>'
            . '</td></tr>'
            . '<tr><td style="padding:30px;">'
            . '<p style="margin:0 0 14px;font-size:16px;font-weight:700;">প্রিয় ' . $safeName . ',</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#475569;">আপনার Repdoc অ্যাকাউন্টে লগইন করার জন্য এই ৬ ডিজিটের কোডটি ব্যবহার করুন।</p>'
            . '<div style="margin:0 0 20px;padding:18px;border-radius:14px;background:#f1f5fb;text-align:center;font-size:34px;font-weight:800;letter-spacing:.28em;color:#0b4fd6;font-family:Consolas,Menlo,monospace;">' . $safeCode . '</div>'
            . '<p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#64748b;">কোডটি ' . $mins . ' মিনিট পর্যন্ত সক্রিয় থাকবে এবং একবারই ব্যবহার করা যাবে।</p>'
            . '<p style="margin:0 0 18px;font-size:13px;line-height:1.7;color:#64748b;">আপনি লগইন না করে থাকলে এই ইমেইলটি উপেক্ষা করুন এবং আপনার পাসওয়ার্ড পরিবর্তন করুন।</p>'
            . '</td></tr>'
            . '<tr><td style="padding:18px 30px;background:#f8fafc;color:#94a3b8;font-size:12px;line-height:1.7;">'
            . 'এটি একটি স্বয়ংক্রিয় ইমেইল — সরাসরি উত্তর দেবেন না। সহায়তার জন্য <a href="mailto:support@repdoc.xyz" style="color:#1d6ef5;">support@repdoc.xyz</a>'
            . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}

if (!function_exists('repdoc_mail_otp_text')) {
    function repdoc_mail_otp_text(string $fullname, string $code, int $minutes): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'Repdoc ব্যবহারকারী';
        $mins = (string) max(1, $minutes);
        return "প্রিয় {$name},\n\n"
            . "আপনার Repdoc অ্যাকাউন্টে লগইন করার কোড: {$code}\n\n"
            . "কোডটি {$mins} মিনিট পর্যন্ত সক্রিয় থাকবে এবং একবারই ব্যবহার করা যাবে।\n"
            . "আপনি লগইন না করে থাকলে এই ইমেইল উপেক্ষা করুন।\n\n"
            . "Repdoc\nsupport@repdoc.xyz\n";
    }
}

if (!function_exists('repdoc_send_logged_mail')) {
    function repdoc_send_logged_mail(string $to, string $subject, string $html, string $text = '', int $userId = 0): bool
    {
        $sent = repdoc_send_mail($to, $subject, $html, $text);

        $db = function_exists('repdoc_db') ? repdoc_db() : null;
        if ($db) {
            try {
                $st = $db->prepare('INSERT INTO mail_log (user_id, to_email, subject, status, error, body_html, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([
                    $userId,
                    $to,
                    $subject,
                    $sent ? 'sent' : 'failed',
                    $sent ? '' : 'send failed',
                    $html,
                    function_exists('repdoc_request_ip') ? repdoc_request_ip() : '',
                    date('Y-m-d H:i:s'),
                ]);
            } catch (Throwable $e) {
            }
        }

        return $sent;
    }
}
