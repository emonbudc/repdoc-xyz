<?php
declare(strict_types=1);

/**
 * Repdoc — passport photo tool settings.
 *
 * Stored in love/passport_settings.json and read by the tool itself
 * (tools/passport/lib.php) and by the admin page (admin/passport.php):
 *   prompt           default AI prompt offered on the tool page
 *   access           'udc'  → UDC operators + admins
 *                    'admin' → administrators only
 *   retention_hours  how long generated/uploaded copies are kept
 *
 * Also owns per-user Gemini API keys (BYOK): encrypted with AES-256-GCM in
 * user_settings, keyed by love/passport_keys.secret.
 */

if (!function_exists('repdoc_passport_settings_file')) {
    function repdoc_passport_settings_file(): string
    {
        return dirname(__DIR__) . '/love/passport_settings.json';
    }
}

if (!function_exists('repdoc_passport_builtin_prompt')) {
    /** The original fixed identity-preserving prompt (used until an admin changes it). */
    function repdoc_passport_builtin_prompt(): string
    {
        return 'Edit this photo into a clean professional passport-size photo. '
            . 'Preserve my exact facial identity, face structure, skin tone, eyes, nose, lips, beard, and natural expression without any alteration. '
            . 'Keep the head position straight and realistic. '
            . 'Use a clean white background, formal clothing, even studio lighting, natural skin texture, sharp details, and realistic proportions. '
            . 'Do not beautify or reshape my face.';
    }
}

if (!function_exists('repdoc_passport_text')) {
    function repdoc_passport_text(string $value, int $max = 3000): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", trim($value));
        $value = strip_tags($value);
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        return trim(mb_substr($value, 0, $max, 'UTF-8'));
    }
}

if (!function_exists('repdoc_passport_access_options')) {
    function repdoc_passport_access_options(): array
    {
        return [
            'udc'   => 'UDC অপারেটর + অ্যাডমিন',
            'admin' => 'শুধু অ্যাডমিন',
        ];
    }
}

if (!function_exists('repdoc_passport_defaults')) {
    function repdoc_passport_defaults(): array
    {
        return [
            'prompt'          => repdoc_passport_builtin_prompt(),
            'access'          => 'udc',
            'retention_hours' => 24,
        ];
    }
}

if (!function_exists('repdoc_passport_settings')) {
    /** Stored settings merged over the defaults (never throws). */
    function repdoc_passport_settings(): array
    {
        $out  = repdoc_passport_defaults();
        $file = repdoc_passport_settings_file();
        if (!is_file($file)) return $out;

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return $out;

        $prompt = repdoc_passport_text((string) ($decoded['prompt'] ?? ''), 3000);
        if ($prompt !== '') $out['prompt'] = $prompt;

        $access = (string) ($decoded['access'] ?? '');
        if (isset(repdoc_passport_access_options()[$access])) $out['access'] = $access;

        $hours = (int) ($decoded['retention_hours'] ?? 0);
        if ($hours >= 1 && $hours <= 168) $out['retention_hours'] = $hours;

        return $out;
    }
}

if (!function_exists('repdoc_passport_prompt')) {
    function repdoc_passport_prompt(): string
    {
        return (string) repdoc_passport_settings()['prompt'];
    }
}

if (!function_exists('repdoc_passport_retention_seconds')) {
    function repdoc_passport_retention_seconds(): int
    {
        return max(1, (int) repdoc_passport_settings()['retention_hours']) * 3600;
    }
}

/* ── Per-user Gemini API key (BYOK) ──────────────────────────────── */

if (!function_exists('repdoc_passport_key_file')) {
    /** Server-side encryption secret for stored user keys (never web-served). */
    function repdoc_passport_key_file(): string
    {
        return dirname(__DIR__) . '/love/passport_keys.secret';
    }
}

if (!function_exists('repdoc_passport_secret')) {
    /** 32-byte secret, generated once and kept in love/ (chmod 0600). */
    function repdoc_passport_secret(): string
    {
        static $secret = null;
        if (is_string($secret)) return $secret;

        $file = repdoc_passport_key_file();
        if (is_file($file)) {
            $raw = base64_decode(trim((string) @file_get_contents($file)), true);
            if (is_string($raw) && strlen($raw) === 32) return $secret = $raw;
        }

        $raw = random_bytes(32);
        $fh = @fopen($file, 'x');
        if ($fh !== false) {
            @fwrite($fh, base64_encode($raw));
            @fclose($fh);
            @chmod($file, 0600);
            return $secret = $raw;
        }

        // Another request created it first — read that copy.
        $raw = base64_decode(trim((string) @file_get_contents($file)), true);
        return $secret = (is_string($raw) && strlen($raw) === 32) ? $raw : '';
    }
}

if (!function_exists('repdoc_passport_encrypt')) {
    /** AES-256-GCM; returns '' when encryption is unavailable (never plaintext). */
    function repdoc_passport_encrypt(string $plain): string
    {
        if (!function_exists('openssl_encrypt')) return '';
        $secret = repdoc_passport_secret();
        if ($secret === '') return '';

        $iv  = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $secret, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false || strlen($tag) !== 16) return '';

        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }
}

if (!function_exists('repdoc_passport_decrypt')) {
    function repdoc_passport_decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'v1:') || !function_exists('openssl_decrypt')) return '';

        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) < 29) return '';

        $secret = repdoc_passport_secret();
        if ($secret === '') return '';

        $plain = openssl_decrypt(
            substr($raw, 28),
            'aes-256-gcm',
            $secret,
            OPENSSL_RAW_DATA,
            substr($raw, 0, 12),
            substr($raw, 12, 16)
        );
        return is_string($plain) ? $plain : '';
    }
}

if (!function_exists('repdoc_passport_key_clean')) {
    function repdoc_passport_key_clean(string $raw): string
    {
        $raw = trim($raw);
        $raw = trim($raw, "\"'");
        return (string) preg_replace('/\s+/', '', $raw);
    }
}

if (!function_exists('repdoc_passport_key_valid')) {
    function repdoc_passport_key_valid(string $key): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_.\-]{20,200}$/', $key);
    }
}

if (!function_exists('repdoc_passport_user_gemini_key')) {
    /** Decrypted Gemini key saved by this user, or '' when none/broken. */
    function repdoc_passport_user_gemini_key(int $userId): string
    {
        if ($userId <= 0) return '';
        $db = repdoc_db();
        if (!$db) return '';

        try {
            $st = $db->prepare('SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_key = ?');
            $st->execute([$userId, 'passport_gemini_key']);
            $stored = (string) ($st->fetchColumn() ?: '');
            return $stored !== '' ? repdoc_passport_decrypt($stored) : '';
        } catch (Throwable $e) {
            return '';
        }
    }
}

if (!function_exists('repdoc_passport_save_user_gemini_key')) {
    function repdoc_passport_save_user_gemini_key(int $userId, string $key): bool
    {
        $key = repdoc_passport_key_clean($key);
        if ($userId <= 0 || !repdoc_passport_key_valid($key)) return false;

        $enc = repdoc_passport_encrypt($key);
        if ($enc === '') return false;

        $db = repdoc_db();
        if (!$db) return false;

        $now = date('Y-m-d H:i:s');
        try {
            $st = $db->prepare('UPDATE user_settings SET setting_value = ?, updated_at = ? WHERE user_id = ? AND setting_key = ?');
            $st->execute([$enc, $now, $userId, 'passport_gemini_key']);
            if ($st->rowCount() === 0) {
                $db->prepare('INSERT INTO user_settings (user_id, setting_key, setting_value, updated_at) VALUES (?, ?, ?, ?)')
                   ->execute([$userId, 'passport_gemini_key', $enc, $now]);
            }
            return true;
        } catch (Throwable $e) {
            // Unique-key race: the row appeared after our UPDATE.
            try {
                $db->prepare('UPDATE user_settings SET setting_value = ?, updated_at = ? WHERE user_id = ? AND setting_key = ?')
                   ->execute([$enc, $now, $userId, 'passport_gemini_key']);
                return true;
            } catch (Throwable $ignored) {
                return false;
            }
        }
    }
}

if (!function_exists('repdoc_passport_clear_user_gemini_key')) {
    function repdoc_passport_clear_user_gemini_key(int $userId): bool
    {
        if ($userId <= 0) return false;
        $db = repdoc_db();
        if (!$db) return false;

        try {
            $db->prepare('DELETE FROM user_settings WHERE user_id = ? AND setting_key = ?')
               ->execute([$userId, 'passport_gemini_key']);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('repdoc_passport_user_key_count')) {
    /** How many users have stored their own Gemini key (admin overview). */
    function repdoc_passport_user_key_count(): int
    {
        $db = repdoc_db();
        if (!$db) return 0;

        try {
            return (int) $db->query("SELECT COUNT(*) FROM user_settings WHERE setting_key = 'passport_gemini_key' AND setting_value <> ''")->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('repdoc_passport_save')) {
    /**
     * Normalize + persist the settings (atomic write, same pattern as links).
     *
     * @return array{ok:bool}
     */
    function repdoc_passport_save(array $input): array
    {
        $options = repdoc_passport_access_options();

        $prompt  = repdoc_passport_text((string) ($input['prompt'] ?? ''), 3000);
        if ($prompt === '') $prompt = repdoc_passport_builtin_prompt();
        if (mb_strlen($prompt, 'UTF-8') < 40) $prompt = repdoc_passport_builtin_prompt();

        $access = (string) ($input['access'] ?? 'udc');
        if (!isset($options[$access])) $access = 'udc';

        $hours = (int) ($input['retention_hours'] ?? 24);
        $hours = max(1, min(168, $hours));

        $payload = [
            'prompt'          => $prompt,
            'access'          => $access,
            'retention_hours' => $hours,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) return ['ok' => false];

        $file = repdoc_passport_settings_file();
        $dir  = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return ['ok' => false];

        $tmp = $file . '.tmp';
        if (@file_put_contents($tmp, $json . "\n") === false) return ['ok' => false];
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return ['ok' => false];
        }
        @chmod($file, 0644);
        return ['ok' => true];
    }
}

if (!function_exists('repdoc_passport_provider_status')) {
    /**
     * Which image providers are configured (never returns key values).
     *
     * @return array{mode:string,pollinations:bool,gemini:bool}
     */
    function repdoc_passport_provider_status(): array
    {
        return [
            'mode'         => strtolower(trim(repdoc_env('PASSPORT_IMAGE_PROVIDER', 'auto'))) ?: 'auto',
            'pollinations' => repdoc_env('POLLINATIONS_API_KEY') !== '',
            'gemini'       => repdoc_env('GEMINI_API_KEY') !== '',
        ];
    }
}
