<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS Tools settings.
 *
 * Stored in love/bdris_tools_settings.json (same pattern as
 * subscription_settings.json), edited from the Tool Manager
 * (admin/tool-manager.php?tool=bdris-tools).
 *
 * Current setting:
 *   fake_down (bool) — the "Fake Server Down" toggle. While ON, the
 *   birth/death/correction forms stop non-admin users at the OTP-send
 *   step with the "BDRIS সার্ভার সাময়িকভাবে ডাউন আছে" message and no
 *   real OTP request reaches BDRIS. Admins are never blocked.
 *   Default is ON when no settings file exists yet — that preserves
 *   the behaviour that was live (hardcoded) before this toggle
 *   existed (owner's decision, 2026-12-01).
 */

if (!function_exists('bdris_tools_settings_file')) {
    function bdris_tools_settings_file(): string
    {
        return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'bdris_tools_settings.json';
    }
}

if (!function_exists('bdris_tools_settings')) {
    function bdris_tools_settings(): array
    {
        $defaults = ['fake_down' => true];
        $file = bdris_tools_settings_file();
        if (is_file($file)) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (is_array($data)) {
                return array_merge($defaults, $data);
            }
        }
        return $defaults;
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
        $file = bdris_tools_settings_file();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            return false;
        }
        $tmp = $file . '.tmp';
        if (@file_put_contents($tmp, $json) === false) {
            return false;
        }
        if (!@rename($tmp, $file)) {
            @file_put_contents($file, $json);
        }
        @chmod($file, 0664);
        return true;
    }
}
