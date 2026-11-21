<?php
declare(strict_types=1);

require_once __DIR__ . '/mail.php';

if (!function_exists('repdoc_ent_url')) {
    function repdoc_ent_url(string $path): string
    {
        if (function_exists('repdoc_canonical')) return repdoc_canonical($path);
        return rtrim(repdoc_env('REPDOC_PUBLIC_BASE', 'https://repdoc.xyz'), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('repdoc_ent_issue_token')) {
    function repdoc_ent_issue_token(int $appId, string $purpose, int $ttlSeconds): string
    {
        if ($appId <= 0 || !in_array($purpose, ['verify', 'setup'], true)) return '';
        $db = repdoc_db();
        if (!$db) return '';
        $token = bin2hex(random_bytes(32));
        $now = date('Y-m-d H:i:s');
        try {
            $db->prepare('DELETE FROM entrepreneur_email_tokens WHERE app_id = ? AND purpose = ? AND used_at IS NULL')
               ->execute([$appId, $purpose]);
            $db->prepare('INSERT INTO entrepreneur_email_tokens (app_id, purpose, token_hash, expires_at, ip, created_at) VALUES (?, ?, ?, ?, ?, ?)')
               ->execute([
                   $appId,
                   $purpose,
                   hash('sha256', $token),
                   date('Y-m-d H:i:s', time() + max(300, $ttlSeconds)),
                   repdoc_request_ip(),
                   $now,
               ]);
        } catch (Throwable $e) {
            return '';
        }
        return $token;
    }
}

if (!function_exists('repdoc_ent_find_token')) {
    function repdoc_ent_find_token(string $token, string $purpose): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
        if (!in_array($purpose, ['verify', 'setup'], true)) return null;
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT t.id AS token_id, a.*
                                FROM entrepreneur_email_tokens t
                                JOIN entrepreneur_apps a ON a.id = t.app_id
                                WHERE t.token_hash = ? AND t.purpose = ? AND t.used_at IS NULL AND t.expires_at >= ?
                                LIMIT 1');
            $st->execute([hash('sha256', $token), $purpose, date('Y-m-d H:i:s')]);
            $row = $st->fetch();
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('repdoc_ent_verify_email')) {
    function repdoc_ent_verify_email(int $appId, int $tokenId): bool
    {
        $db = repdoc_db();
        if (!$db || $appId <= 0 || $tokenId <= 0) return false;
        try {
            $now = date('Y-m-d H:i:s');
            $db->beginTransaction();
            $db->prepare('UPDATE entrepreneur_apps SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?')
               ->execute([$now, $appId]);
            $db->prepare('UPDATE entrepreneur_email_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL')
               ->execute([$now, $tokenId]);
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            return false;
        }
    }
}

if (!function_exists('repdoc_ent_complete_setup')) {
    function repdoc_ent_complete_setup(array $app, int $tokenId, string $password): array
    {
        if (($app['status'] ?? '') !== 'approved') {
            return ['ok' => false, 'user_id' => 0, 'error' => 'This application is not approved yet.'];
        }
        if (strlen($password) < 6) {
            return ['ok' => false, 'user_id' => 0, 'error' => 'Password must be at least 6 characters.'];
        }
        $email = trim((string) ($app['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'user_id' => 0, 'error' => 'This application has no valid email address.'];
        }
        $db = repdoc_db();
        if (!$db || $tokenId <= 0) {
            return ['ok' => false, 'user_id' => 0, 'error' => 'Account setup is unavailable right now.'];
        }
        try {
            $now = date('Y-m-d H:i:s');
            $fullname = trim((string) ($app['fullname'] ?? ''));
            $phone = trim((string) ($app['mobile'] ?? ''));
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->beginTransaction();

            $st = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $st->execute([$email]);
            $userId = (int) ($st->fetchColumn() ?: 0);

            if ($userId > 0) {
                $db->prepare("UPDATE users SET fullname = ?, phone = ?, password = ?, status = 'approved' WHERE id = ?")
                   ->execute([$fullname, $phone, $hash, $userId]);
            } else {
                $db->prepare("INSERT INTO users (fullname, email, phone, password, role, status, balance, created_at)
                              VALUES (?, ?, ?, ?, 'user', 'approved', 0, ?)")
                   ->execute([$fullname, $email, $phone, $hash, $now]);
                $userId = (int) $db->lastInsertId();
            }

            save_office_profile($userId, [
                'office_type'      => 'union',
                'office_name'      => (string) ($app['union_parishad'] ?? ''),
                'chairman_name'    => (string) (($app['chairman_name_bn'] ?? '') !== '' ? $app['chairman_name_bn'] : ($app['chairman_name_en'] ?? '')),
                'chairman_name_en' => (string) ($app['chairman_name_en'] ?? ''),
                'upazila'          => (string) ($app['upazila'] ?? ''),
                'district'         => (string) ($app['district'] ?? ''),
                'phone'            => $phone,
                'email'            => $email,
            ]);

            $db->prepare('UPDATE entrepreneur_email_tokens SET used_at = ? WHERE id = ? AND used_at IS NULL')
               ->execute([$now, $tokenId]);
            $db->prepare('DELETE FROM entrepreneur_email_tokens WHERE app_id = ? AND purpose = ? AND id <> ?')
               ->execute([(int) $app['id'], 'setup', $tokenId]);
            $db->commit();
            return ['ok' => true, 'user_id' => $userId, 'error' => ''];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            return ['ok' => false, 'user_id' => 0, 'error' => 'Account setup failed. Please try again.'];
        }
    }
}

if (!function_exists('repdoc_ent_mail_wrap')) {
    function repdoc_ent_mail_wrap(string $title, string $kicker, string $content): string
    {
        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
            . '<title>' . e($title) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#eef4fb;font-family:Inter,Arial,sans-serif;color:#0b1b3f;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4fb;padding:32px 14px;">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:22px;overflow:hidden;box-shadow:0 18px 40px rgba(15,40,80,.10);">'
            . '<tr><td style="padding:26px 30px;background:linear-gradient(135deg,#1d6ef5,#0b4fd6);color:#ffffff;">'
            . '<div style="font-size:22px;font-weight:800;letter-spacing:-.02em;">Repdoc</div>'
            . '<div style="margin-top:4px;font-size:13px;opacity:.85;">' . e($kicker) . '</div>'
            . '</td></tr>'
            . '<tr><td style="padding:30px;">' . $content . '</td></tr>'
            . '<tr><td style="padding:18px 30px;background:#f8fafc;color:#94a3b8;font-size:12px;line-height:1.7;">'
            . 'This is an automated email. Please do not reply. For help, contact <a href="mailto:support@repdoc.xyz" style="color:#1d6ef5;">support@repdoc.xyz</a>.'
            . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}

if (!function_exists('repdoc_mail_ent_verify_html')) {
    function repdoc_mail_ent_verify_html(string $fullname, string $link, int $hours): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'there';
        $safeName = e($name);
        $safeLink = e($link);
        $hrs = (string) max(1, $hours);
        $content = '<p style="margin:0 0 14px;font-size:16px;font-weight:700;">Hi ' . $safeName . ',</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#475569;">Thanks for applying for a Repdoc operator account. Please confirm your email address to continue.</p>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr><td style="border-radius:12px;background:#1d6ef5;">'
            . '<a href="' . $safeLink . '" style="display:inline-block;padding:15px 30px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;border-radius:12px;">Verify my email</a>'
            . '</td></tr></table>'
            . '<p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#64748b;">This link is valid for ' . $hrs . ' hours and can be used only once.</p>'
            . '<p style="margin:0 0 18px;font-size:13px;line-height:1.7;color:#64748b;">After verification, your application will wait for admin approval. We will email you when it is reviewed.</p>'
            . '<div style="padding:14px 16px;border-radius:12px;background:#f1f5fb;font-size:12px;line-height:1.7;color:#64748b;word-break:break-all;">'
            . 'If the button does not work, open this link in your browser:<br><a href="' . $safeLink . '" style="color:#1d6ef5;">' . $safeLink . '</a>'
            . '</div>';
        return repdoc_ent_mail_wrap('Verify your Repdoc application email', 'Operator application', $content);
    }
}

if (!function_exists('repdoc_mail_ent_verify_text')) {
    function repdoc_mail_ent_verify_text(string $fullname, string $link, int $hours): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'there';
        $hrs = (string) max(1, $hours);
        return "Hi {$name},\n\n"
            . "Thanks for applying for a Repdoc operator account. Confirm your email address:\n{$link}\n\n"
            . "This link is valid for {$hrs} hours and can be used only once.\n"
            . "After verification, your application will wait for admin approval. We will email you when it is reviewed.\n\n"
            . "Repdoc\nsupport@repdoc.xyz\n";
    }
}

if (!function_exists('repdoc_mail_ent_waiting_html')) {
    function repdoc_mail_ent_waiting_html(string $fullname): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'there';
        $safeName = e($name);
        $content = '<p style="margin:0 0 14px;font-size:16px;font-weight:700;">Hi ' . $safeName . ',</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#475569;">Your email address is verified. Your Repdoc operator application is now waiting for admin approval.</p>'
            . '<div style="margin:0 0 18px;padding:16px 18px;border-radius:12px;background:#eff6ff;border:1px solid #dbeafe;font-size:14px;line-height:1.8;color:#1e3a8a;">'
            . '<strong>What happens next?</strong><br>Our admin team will review your application and documents. You will receive another email as soon as your account is approved.'
            . '</div>'
            . '<p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#64748b;">No action is needed from you right now.</p>';
        return repdoc_ent_mail_wrap('Your Repdoc application is waiting for approval', 'Application received', $content);
    }
}

if (!function_exists('repdoc_mail_ent_waiting_text')) {
    function repdoc_mail_ent_waiting_text(string $fullname): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'there';
        return "Hi {$name},\n\n"
            . "Your email address is verified. Your Repdoc operator application is now waiting for admin approval.\n\n"
            . "Our admin team will review your application and documents. You will receive another email as soon as your account is approved.\n"
            . "No action is needed from you right now.\n\n"
            . "Repdoc\nsupport@repdoc.xyz\n";
    }
}

if (!function_exists('repdoc_mail_ent_setup_html')) {
    function repdoc_mail_ent_setup_html(string $fullname, string $link, int $days): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'there';
        $safeName = e($name);
        $safeLink = e($link);
        $d = (string) max(1, $days);
        $content = '<p style="margin:0 0 14px;font-size:16px;font-weight:700;">Hi ' . $safeName . ',</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#475569;">Good news. Your Repdoc operator account has been approved. Set your password to activate your login.</p>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr><td style="border-radius:12px;background:#1d6ef5;">'
            . '<a href="' . $safeLink . '" style="display:inline-block;padding:15px 30px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;border-radius:12px;">Set up my account</a>'
            . '</td></tr></table>'
            . '<p style="margin:0 0 8px;font-size:13px;line-height:1.7;color:#64748b;">This link is valid for ' . $d . ' days and can be used only once.</p>'
            . '<p style="margin:0 0 18px;font-size:13px;line-height:1.7;color:#64748b;">After setting your password, sign in with your email address and the new password.</p>'
            . '<div style="padding:14px 16px;border-radius:12px;background:#f1f5fb;font-size:12px;line-height:1.7;color:#64748b;word-break:break-all;">'
            . 'If the button does not work, open this link in your browser:<br><a href="' . $safeLink . '" style="color:#1d6ef5;">' . $safeLink . '</a>'
            . '</div>';
        return repdoc_ent_mail_wrap('Your Repdoc account is approved', 'Account approved', $content);
    }
}

if (!function_exists('repdoc_mail_ent_setup_text')) {
    function repdoc_mail_ent_setup_text(string $fullname, string $link, int $days): string
    {
        $name = trim($fullname) !== '' ? $fullname : 'there';
        $d = (string) max(1, $days);
        return "Hi {$name},\n\n"
            . "Good news. Your Repdoc operator account has been approved.\n"
            . "Set your password to activate your login:\n{$link}\n\n"
            . "This link is valid for {$d} days and can be used only once.\n"
            . "After setting your password, sign in with your email address and the new password.\n\n"
            . "Repdoc\nsupport@repdoc.xyz\n";
    }
}

if (!function_exists('repdoc_ent_send_verification')) {
    function repdoc_ent_send_verification(array $app, string $token): bool
    {
        $email = trim((string) ($app['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $token === '') return false;
        $link = repdoc_ent_url('Entrepreneur/verify/') . '?token=' . rawurlencode($token);
        return repdoc_send_logged_mail(
            $email,
            'Verify your Repdoc operator application',
            repdoc_mail_ent_verify_html((string) ($app['fullname'] ?? ''), $link, 48),
            repdoc_mail_ent_verify_text((string) ($app['fullname'] ?? ''), $link, 48),
            0
        );
    }
}

if (!function_exists('repdoc_ent_send_waiting')) {
    function repdoc_ent_send_waiting(array $app): bool
    {
        $email = trim((string) ($app['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
        return repdoc_send_logged_mail(
            $email,
            'Your Repdoc application is waiting for approval',
            repdoc_mail_ent_waiting_html((string) ($app['fullname'] ?? '')),
            repdoc_mail_ent_waiting_text((string) ($app['fullname'] ?? '')),
            0
        );
    }
}

if (!function_exists('repdoc_ent_send_setup')) {
    function repdoc_ent_send_setup(array $app, string $token): bool
    {
        $email = trim((string) ($app['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $token === '') return false;
        $link = repdoc_ent_url('Entrepreneur/setup/') . '?token=' . rawurlencode($token);
        return repdoc_send_logged_mail(
            $email,
            'Your Repdoc account is approved - set your password',
            repdoc_mail_ent_setup_html((string) ($app['fullname'] ?? ''), $link, 7),
            repdoc_mail_ent_setup_text((string) ($app['fullname'] ?? ''), $link, 7),
            0
        );
    }
}
