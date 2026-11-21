<?php
declare(strict_types=1);

if (!function_exists('repdoc_send_logged_mail')) {
    require_once __DIR__ . '/mail.php';
}

if (!function_exists('repdoc_otp_clear_pending')) {
    function repdoc_otp_clear_pending(): void
    {
        unset(
            $_SESSION['repdoc_otp_user_id'],
            $_SESSION['repdoc_otp_email'],
            $_SESSION['repdoc_otp_next'],
            $_SESSION['repdoc_otp_started'],
            $_SESSION['repdoc_otp_last_sent']
        );
    }
}

if (!function_exists('repdoc_otp_mask_email')) {
    function repdoc_otp_mask_email(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) return $email;
        [$local, $domain] = $parts;
        $keep = mb_substr($local, 0, 2);
        return $keep . str_repeat('•', max(2, mb_strlen($local) - 2)) . '@' . $domain;
    }
}

if (!function_exists('repdoc_login_verified_recently')) {
    function repdoc_login_verified_recently(array $user): bool
    {
        $verified = (string) ($user['login_verified_at'] ?? '');
        if ($verified === '') return false;
        $ts = strtotime($verified);
        return $ts !== false && $ts >= time() - 86400;
    }
}

if (!function_exists('repdoc_otp_mark_verified')) {
    function repdoc_otp_mark_verified(int $userId): void
    {
        $db = repdoc_db();
        if (!$db) return;
        try {
            $db->prepare('UPDATE users SET login_verified_at = ? WHERE id = ?')
               ->execute([date('Y-m-d H:i:s'), $userId]);
        } catch (Throwable $e) {
        }
    }
}

if (!function_exists('repdoc_otp_pending_user')) {
    function repdoc_otp_pending_user(): ?array
    {
        $userId = (int) ($_SESSION['repdoc_otp_user_id'] ?? 0);
        $started = (int) ($_SESSION['repdoc_otp_started'] ?? 0);
        if ($userId <= 0 || $started <= 0 || $started < time() - 900) {
            repdoc_otp_clear_pending();
            return null;
        }

        $db = repdoc_db();
        if (!$db) return null;

        $st = $db->prepare('SELECT id, email, fullname, role, status FROM users WHERE id = ? LIMIT 1');
        $st->execute([$userId]);
        $user = $st->fetch();
        if (!$user || $user['status'] !== 'approved') {
            repdoc_otp_clear_pending();
            return null;
        }
        return $user;
    }
}

if (!function_exists('repdoc_otp_issue')) {
    function repdoc_otp_issue(array $user): array
    {
        $db = repdoc_db();
        if (!$db) return ['ok' => false, 'error' => 'ডেটাবেসে সংযোগ করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।'];

        $email = mb_strtolower((string) $user['email'], 'UTF-8');
        $emailLimit = repdoc_rate_limit('login_otp_email', $email, 10, 900);
        $ipLimit = repdoc_rate_limit('login_otp_ip', repdoc_request_ip(), 20, 900);
        if (!$emailLimit['ok'] || !$ipLimit['ok']) {
            $wait = max(1, (int) max($emailLimit['retry_after'], $ipLimit['retry_after']));
            return ['ok' => false, 'error' => 'অনেকবার কোড চাওয়া হয়েছে। ' . max(1, (int) ceil($wait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।'];
        }

        $code = (string) random_int(100000, 999999);
        $now = time();
        $expires = date('Y-m-d H:i:s', $now + 600);

        try {
            $db->prepare('DELETE FROM login_otps WHERE user_id = ? AND (used_at IS NOT NULL OR expires_at < ?)')
               ->execute([(int) $user['id'], date('Y-m-d H:i:s')]);
            $db->prepare('DELETE FROM login_otps WHERE user_id = ? AND used_at IS NULL')
               ->execute([(int) $user['id']]);
            $st = $db->prepare('INSERT INTO login_otps (user_id, code_hash, expires_at, attempts, ip, created_at) VALUES (?, ?, ?, 0, ?, ?)');
            $st->execute([
                (int) $user['id'],
                hash('sha256', $code),
                $expires,
                repdoc_request_ip(),
                date('Y-m-d H:i:s', $now),
            ]);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'কোড তৈরি করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }

        $_SESSION['repdoc_otp_user_id'] = (int) $user['id'];
        $_SESSION['repdoc_otp_email'] = (string) $user['email'];
        $_SESSION['repdoc_otp_last_sent'] = $now;
        if (empty($_SESSION['repdoc_otp_started'])) {
            $_SESSION['repdoc_otp_started'] = $now;
        }

        $html = repdoc_mail_otp_html((string) $user['fullname'], $code, 10);
        $text = repdoc_mail_otp_text((string) $user['fullname'], $code, 10);
        $sent = repdoc_send_logged_mail((string) $user['email'], 'Repdoc login verification code', $html, $text, (int) $user['id']);
        if (!$sent) {
            try {
                $db->prepare('DELETE FROM login_otps WHERE user_id = ? AND used_at IS NULL')->execute([(int) $user['id']]);
            } catch (Throwable $e) {
            }
            repdoc_otp_clear_pending();
            return ['ok' => false, 'error' => 'ভেরিফিকেশন কোড পাঠানো যায়নি — কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }

        return ['ok' => true, 'error' => ''];
    }
}

if (!function_exists('repdoc_otp_start')) {
    function repdoc_otp_start(array $user, string $next): array
    {
        $_SESSION['repdoc_otp_next'] = $next !== '' ? repdoc_safe_next($next) : '';
        $_SESSION['repdoc_otp_started'] = time();
        $result = repdoc_otp_issue($user);
        if (!$result['ok']) {
            repdoc_otp_clear_pending();
        }
        return $result;
    }
}

if (!function_exists('repdoc_otp_resend')) {
    function repdoc_otp_resend(array $user): array
    {
        $lastSent = (int) ($_SESSION['repdoc_otp_last_sent'] ?? 0);
        $wait = 60 - (time() - $lastSent);
        if ($lastSent > 0 && $wait > 0) {
            return ['ok' => false, 'error' => 'নতুন কোডের জন্য ' . $wait . ' সেকেন্ড অপেক্ষা করুন।'];
        }
        return repdoc_otp_issue($user);
    }
}

if (!function_exists('repdoc_otp_verify')) {
    function repdoc_otp_verify(int $userId, string $code): array
    {
        $db = repdoc_db();
        if (!$db) return ['status' => 'error', 'error' => 'ডেটাবেসে সংযোগ করা যাচ্ছে না।'];

        try {
            $st = $db->prepare('SELECT id, code_hash, expires_at, attempts FROM login_otps WHERE user_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
            $st->execute([$userId]);
            $row = $st->fetch();
            if (!$row) return ['status' => 'expired'];

            if (strtotime((string) $row['expires_at']) < time()) {
                $db->prepare('UPDATE login_otps SET used_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int) $row['id']]);
                return ['status' => 'expired'];
            }

            $attempts = (int) $row['attempts'];
            if ($attempts >= 5) {
                $db->prepare('UPDATE login_otps SET used_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int) $row['id']]);
                return ['status' => 'locked'];
            }

            if (!hash_equals((string) $row['code_hash'], hash('sha256', $code))) {
                $attempts++;
                $db->prepare('UPDATE login_otps SET attempts = ? WHERE id = ?')->execute([$attempts, (int) $row['id']]);
                if ($attempts >= 5) {
                    $db->prepare('UPDATE login_otps SET used_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int) $row['id']]);
                    return ['status' => 'locked'];
                }
                return ['status' => 'invalid', 'remaining' => 5 - $attempts];
            }

            $db->prepare('UPDATE login_otps SET used_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int) $row['id']]);
            $db->prepare('DELETE FROM login_otps WHERE user_id = ? AND id <> ?')->execute([$userId, (int) $row['id']]);
            return ['status' => 'ok'];
        } catch (Throwable $e) {
            return ['status' => 'error', 'error' => 'কোড যাচাই করা যাচ্ছে না — কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }
    }
}
