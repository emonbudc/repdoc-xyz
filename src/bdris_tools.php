<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS Tools settings.
 *
 * Edited from the Tool Manager (admin/tool-manager.php?tool=bdris-tools).
 *
 * Storage: the shared database (site_settings table) is authoritative.
 * The main domain and the tools subdomain keep per-tree files under
 * love/, so the old love/bdris_tools_settings.json never reached the
 * forms on the other tree — the Tool Manager toggle appeared dead.
 * Both trees share ONE database, so the setting lives there now; the
 * JSON file is still written as a mirror for any legacy reader, and a
 * file value found before the DB has one is migrated into the DB on
 * first read. If the DB is unreachable, behaviour falls back to the
 * JSON file exactly as before.
 *
 * Current setting:
 *   fake_down (bool) — the "Fake Server Down" toggle. While ON, the
 *   birth/death/correction forms stop non-admin users at the OTP-send
 *   step with the "BDRIS সার্ভার সাময়িকভাবে ডাউন আছে" message and no
 *   real OTP request reaches BDRIS. Admins are never blocked.
 *   Default is ON when nothing is stored yet — that preserves the
 *   behaviour that was live (hardcoded) before this toggle existed
 *   (owner's decision, 2026-12-01).
 */

if (!function_exists('bdris_tools_settings_file')) {
    function bdris_tools_settings_file(): string
    {
        return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'bdris_tools_settings.json';
    }
}

if (!function_exists('bdris_tools_db')) {
    /** Shared-DB handle for the settings store, or null when unavailable. */
    function bdris_tools_db(): ?PDO
    {
        try {
            if (function_exists('repdoc_db')) {
                $db = repdoc_db();
                if ($db instanceof PDO) {
                    static $ensured = false;
                    if (!$ensured) {
                        $ensured = true;
                        $mysql = function_exists('repdoc_uses_mysql') && repdoc_uses_mysql();
                        $db->exec("CREATE TABLE IF NOT EXISTS site_settings (
                            setting_key VARCHAR(64) PRIMARY KEY,
                            setting_value TEXT NOT NULL DEFAULT ''
                        )" . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));
                    }
                    return $db;
                }
            }
        } catch (Throwable $e) {
            // Fall through: callers degrade to the JSON file.
        }
        return null;
    }
}

if (!function_exists('bdris_tools_db_get')) {
    /** Stored value for a key, or null when absent / DB unavailable. */
    function bdris_tools_db_get(string $key): ?string
    {
        $db = bdris_tools_db();
        if ($db === null) {
            return null;
        }
        try {
            $stmt = $db->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ?');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            return $val === false ? null : (string) $val;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('bdris_tools_db_set')) {
    function bdris_tools_db_set(string $key, string $value): bool
    {
        $db = bdris_tools_db();
        if ($db === null) {
            return false;
        }
        try {
            // REPLACE INTO is a portable upsert (MySQL + SQLite).
            $stmt = $db->prepare('REPLACE INTO site_settings (setting_key, setting_value) VALUES (?, ?)');
            return $stmt->execute([$key, $value]);
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('bdris_tools_file_data')) {
    /** Raw decoded JSON settings file, or null when missing/invalid. */
    function bdris_tools_file_data(): ?array
    {
        $file = bdris_tools_settings_file();
        if (is_file($file)) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (is_array($data)) {
                return $data;
            }
        }
        return null;
    }
}

if (!function_exists('bdris_tools_settings')) {
    function bdris_tools_settings(): array
    {
        $defaults = ['fake_down' => true];
        $fileData = bdris_tools_file_data();
        $settings = $fileData !== null ? array_merge($defaults, $fileData) : $defaults;

        // The shared DB wins: it is the only store both site trees see.
        $dbVal = bdris_tools_db_get('bdris_fake_down');
        if ($dbVal !== null) {
            $settings['fake_down'] = ($dbVal === '1' || $dbVal === 'true');
        } elseif ($fileData !== null && array_key_exists('fake_down', $fileData)) {
            // One-time migration: the file had a value, the DB doesn't
            // yet — adopt the file's value and write it through.
            bdris_tools_db_set('bdris_fake_down', !empty($fileData['fake_down']) ? '1' : '0');
        }
        return $settings;
    }
}

if (!function_exists('bdris_fake_down_enabled')) {
    function bdris_fake_down_enabled(): bool
    {
        return !empty(bdris_tools_settings()['fake_down']);
    }
}

if (!function_exists('bdris_fake_down_blocks_user')) {
    /** True when the fake-down must stop the current user at OTP send. */
    function bdris_fake_down_blocks_user(): bool
    {
        return bdris_fake_down_enabled() && !is_admin();
    }
}

if (!function_exists('bdris_tools_settings_save')) {
    function bdris_tools_settings_save(array $settings): bool
    {
        // Authoritative write: the shared DB.
        $dbOk = false;
        if (array_key_exists('fake_down', $settings)) {
            $dbOk = bdris_tools_db_set('bdris_fake_down', !empty($settings['fake_down']) ? '1' : '0');
        }

        // Mirror write: the JSON file, exactly as before.
        $fileOk = false;
        $file = bdris_tools_settings_file();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json !== false) {
            $tmp = $file . '.tmp';
            if (@file_put_contents($tmp, $json) !== false) {
                if (!@rename($tmp, $file)) {
                    @file_put_contents($file, $json);
                }
                @chmod($file, 0664);
                $fileOk = true;
            }
        }
        return $dbOk || $fileOk;
    }
}

/*
 * BDRIS service hours (Registrar General notice, 22 Dec 2026):
 * Saturday–Thursday 09:00–21:00 Asia/Dhaka, Friday closed.
 * Outside those hours bdris.gov.bd answers HTTP 503 with a
 * "Currently Closed" page (verified 2026-12-23 23:12). This is
 * separate from the Fake Server Down toggle above: the toggle is
 * an owner-controlled simulation, these helpers follow the real
 * government schedule. Owner decision 2026-12-23: while closed,
 * application submission/OTP is blocked with a clear Bangla
 * message, but drafts (with photos) stay fully open.
 */

if (!function_exists('bdris_bn_digits')) {
    /** English digits → Bangla digits. */
    function bdris_bn_digits($v): string
    {
        return strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (!function_exists('bdris_dhaka_now')) {
    function bdris_dhaka_now(?int $ts = null): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . ($ts ?? time())))
            ->setTimezone(new DateTimeZone('Asia/Dhaka'));
    }
}

if (!function_exists('bdris_closed_now')) {
    /** True when BDRIS is outside service hours at $ts (default now). */
    function bdris_closed_now(?int $ts = null): bool
    {
        $now = bdris_dhaka_now($ts);
        if ((int) $now->format('N') === 5) { // Friday
            return true;
        }
        $mins = (int) $now->format('G') * 60 + (int) $now->format('i');
        return $mins < 9 * 60 || $mins >= 21 * 60;
    }
}

if (!function_exists('bdris_next_open')) {
    /**
     * Next opening moment (09:00 Asia/Dhaka, not a Friday) after $ts,
     * or null when BDRIS is open at $ts.
     */
    function bdris_next_open(?int $ts = null): ?DateTimeImmutable
    {
        if (!bdris_closed_now($ts)) {
            return null;
        }
        $day = bdris_dhaka_now($ts)->setTime(9, 0, 0);
        for ($i = 0; $i < 8; $i++) {
            if ((int) $day->format('N') !== 5 && $day->getTimestamp() > ($ts ?? time())) {
                return $day;
            }
            $day = $day->modify('+1 day');
        }
        return $day;
    }
}

if (!function_exists('bdris_next_open_label')) {
    /** e.g. "বৃহস্পতিবার, ২৪ ডিসেম্বর সকাল ৯টায়" for the next opening. */
    function bdris_next_open_label(?int $ts = null): string
    {
        $next = bdris_next_open($ts);
        if ($next === null) {
            return '';
        }
        $days = [1 => 'সোমবার', 2 => 'মঙ্গলবার', 3 => 'বুধবার', 4 => 'বৃহস্পতিবার', 5 => 'শুক্রবার', 6 => 'শনিবার', 7 => 'রবিবার'];
        $months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        return $days[(int) $next->format('N')] . ', '
            . bdris_bn_digits($next->format('j')) . ' '
            . $months[(int) $next->format('n') - 1]
            . ' সকাল ৯টায়';
    }
}

if (!function_exists('bdris_closed_message')) {
    /** User-facing Bangla message for a blocked BDRIS action. */
    function bdris_closed_message(?int $ts = null): string
    {
        $label = bdris_next_open_label($ts);
        $when = $label !== '' ? ' আবার খুলবে ' . $label . '।' : '';
        return 'BDRIS এখন বন্ধ আছে। সেবা চলে শনিবার–বৃহস্পতিবার সকাল ৯টা–রাত ৯টা, শুক্রবার বন্ধ।'
            . $when
            . ' খসড়া ছবিসহ সেভ করে রাখতে পারবেন — খুললেই পাঠাতে পারবেন।';
    }
}

if (!function_exists('bdris_response_is_closed')) {
    /** True for BDRIS's own closed-hours response (503 + marker). */
    function bdris_response_is_closed(int $status, string $body): bool
    {
        return $status === 503 && stripos($body, 'Currently Closed') !== false;
    }
}

if (!function_exists('bdris_closed_banner_html')) {
    /**
     * Closed-hours banner for the BDRIS forms + dashboard, or ''
     * while open. Self-contained inline CSS (navy brand, Anek
     * Bangla, light, compact, Material Icon, no emoji).
     */
    function bdris_closed_banner_html(?int $ts = null): string
    {
        if (!bdris_closed_now($ts)) {
            return '';
        }
        $label = bdris_next_open_label($ts);
        $text = 'BDRIS এখন বন্ধ — আবেদন পাঠানো যাবে '
            . ($label !== '' ? $label . ' থেকে' : 'সেবা খুললে')
            . '। খসড়া ছবিসহ তৈরি করে রাখুন।';
        return '<style>'
            . '.bt-closed-banner{display:flex;gap:10px;align-items:flex-start;background:#eef2fb;border:1px solid #c3d0ee;border-left:4px solid #1b3a6b;color:#1b3a6b;border-radius:10px;padding:11px 14px;margin:12px 0;font-size:.95rem;font-weight:600;line-height:1.55;font-family:\'Anek Bangla\',\'Noto Sans Bengali\',system-ui,-apple-system,\'Segoe UI\',sans-serif}'
            . '.bt-closed-banner .mi{font-family:\'Material Icons\';font-size:22px;line-height:1.3;flex:0 0 auto}'
            . '@media print{.bt-closed-banner{display:none!important}}'
            . '</style>'
            . '<div class="bt-closed-banner" role="status"><span class="mi" aria-hidden="true">schedule</span><span>'
            . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</span></div>';
    }
}
