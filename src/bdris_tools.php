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
