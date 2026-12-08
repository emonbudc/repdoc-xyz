<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS Tools saved-applications storage (Phase 1, step 1ক).
 *
 * ONE entry point for every reader/writer of the saved-applications
 * store. The storage itself is unchanged in this step: one payload JSON
 * per application plus a shared index.json map under
 * tools/bdris-tools/cache/apps/, written atomically (tmp + rename,
 * chmod 0600) with the index update held under an flock — exactly the
 * behaviour the per-form ff_/cp_/dp_ save functions and the saved.php /
 * copy.php / index.php / Tool Manager readers had before. Step 1খ will
 * swap the inside of this file for the database without touching the
 * callers again.
 *
 * Ownership rules do NOT live here: this layer returns raw records.
 * Callers keep enforcing the per-user rule (only the owner may open a
 * record; admins only via admin_view=1) exactly as before.
 *
 * Directory resolution (lazy, at call time): BT_APPS_DIR constant when
 * defined (tests), else FF_CACHE . 'apps/' when the calling page defined
 * FF_CACHE, else the canonical tools/bdris-tools/cache/apps/ path.
 */

if (!function_exists('bt_apps_dir')) {

    function bt_apps_dir(): string
    {
        if (defined('BT_APPS_DIR')) {
            $dir = (string) BT_APPS_DIR;
        } elseif (defined('FF_CACHE')) {
            $dir = FF_CACHE . 'apps/';
        } else {
            $dir = dirname(__DIR__) . '/tools/bdris-tools/cache/apps/';
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        return $dir;
    }

    /** A key is usable as a payload filename (same rule saved.php/copy.php applied). */
    function bt_apps_key_valid(string $key): bool
    {
        return $key !== '' && $key !== 'index' && preg_match('/^[0-9A-Za-z_-]+$/', $key) === 1;
    }

    function bt_apps_payload_path(string $key): string
    {
        return bt_apps_dir() . $key . '.json';
    }

    /** Atomic write: tmp file + rename, direct write as fallback, chmod 0600. */
    function bt_apps_write_file(string $path, string $contents): bool
    {
        $tmp = $path . '.tmp';
        if (@file_put_contents($tmp, $contents) !== false) {
            @rename($tmp, $path);
        } else {
            @file_put_contents($path, $contents);
        }
        @chmod($path, 0600);
        return is_file($path);
    }

    function bt_apps_encode(array $data): string|false
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Write one application's payload file only (no index update).
     * Used by bt_app_save() and by the guard.php owners migration.
     * The key is NOT validated here — callers pass keys they derived
     * themselves (application numbers, CR- refs, existing filenames),
     * exactly as the old per-form functions did.
     */
    function bt_app_put_payload(string $key, array $details): bool
    {
        $payload = bt_apps_encode($details);
        if ($payload === false) {
            return false;
        }
        return bt_apps_write_file(bt_apps_payload_path($key), $payload);
    }

    /**
     * Save one application: payload file + index row, index held under
     * flock. Mirrors the old ff_app_save()/cp_save()/dp_save() sequence:
     * returns false when the store is not writable or the payload cannot
     * be encoded; once the payload is on disk a missing index lock still
     * counts as saved (true), as cp_save()/dp_save() did. With
     * $requirePayload = false the index row is written even when the
     * payload could not be encoded — the old ff_app_save() behaviour.
     */
    function bt_app_save(string $key, array $details, array $indexRow, bool $requirePayload = true): bool
    {
        $dir = bt_apps_dir();
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
        if (!bt_app_put_payload($key, $details) && $requirePayload) {
            return false;
        }
        $indexPath = $dir . 'index.json';
        $lock = @fopen($indexPath . '.lock', 'c+');
        if ($lock === false) {
            return true;
        }
        @flock($lock, LOCK_EX);
        $index = json_decode((string) @file_get_contents($indexPath), true);
        if (!is_array($index)) {
            $index = [];
        }
        $index[$key] = $indexRow;
        ksort($index);
        $json = bt_apps_encode($index);
        if ($json !== false) {
            bt_apps_write_file($indexPath, $json);
        }
        @flock($lock, LOCK_UN);
        @fclose($lock);
        return true;
    }

    /** Load one application's payload by key, or null. Key is validated. */
    function bt_app_get(string $key): ?array
    {
        if (!bt_apps_key_valid($key)) {
            return null;
        }
        $path = bt_apps_payload_path($key);
        if (!is_file($path)) {
            return null;
        }
        $j = json_decode((string) @file_get_contents($path), true);
        return is_array($j) ? $j : null;
    }

    /** The raw index map (key => row) from index.json, [] when absent/invalid. */
    function bt_apps_index(): array
    {
        $p = bt_apps_dir() . 'index.json';
        if (!is_file($p)) {
            return [];
        }
        $j = json_decode((string) @file_get_contents($p), true);
        return is_array($j) ? $j : [];
    }

    /** Replace the whole index map under flock (owners migration). */
    function bt_apps_write_index(array $index): bool
    {
        $indexPath = bt_apps_dir() . 'index.json';
        $lock = @fopen($indexPath . '.lock', 'c+');
        if ($lock === false) {
            return false;
        }
        @flock($lock, LOCK_EX);
        $json = bt_apps_encode($index);
        $ok = $json !== false && bt_apps_write_file($indexPath, $json);
        @flock($lock, LOCK_UN);
        @fclose($lock);
        return $ok;
    }

    /** Keys of all payload files on disk (index.json excluded). */
    function bt_apps_keys(): array
    {
        $keys = [];
        foreach (glob(bt_apps_dir() . '*.json') ?: [] as $file) {
            $name = basename($file);
            if ($name === 'index.json') {
                continue;
            }
            $keys[] = preg_replace('/\.json$/', '', $name);
        }
        return $keys;
    }

    /**
     * Index rows as a list, each with its 'key' set, newest first
     * (submitted_iso, falling back to submitted_at — the ordering
     * ff_apps_list() and ix_apps() used). When the index is empty and
     * $filesFallback is true, rows are built from the payload files
     * themselves (raw payloads, as ix_apps() did).
     */
    function bt_apps_list(bool $filesFallback = false): array
    {
        $items = [];
        foreach (bt_apps_index() as $key => $row) {
            if (!is_array($row)) {
                continue;
            }
            $row['key'] = (string) $key;
            $items[] = $row;
        }
        if (!$items && $filesFallback) {
            foreach (bt_apps_keys() as $key) {
                $row = bt_app_get($key);
                if (!is_array($row)) {
                    continue;
                }
                $row['key'] = $key;
                $row['file'] = $key . '.json';
                $items[] = $row;
            }
        }
        usort($items, function ($a, $b) {
            return strcmp(
                (string) ($b['submitted_iso'] ?? $b['submitted_at'] ?? ''),
                (string) ($a['submitted_iso'] ?? $a['submitted_at'] ?? '')
            );
        });
        return $items;
    }

    /** Count saved applications, optionally for one user and/or kind. */
    function bt_apps_count(?int $userId = null, ?string $kind = null): int
    {
        $n = 0;
        foreach (bt_apps_list() as $row) {
            if ($userId !== null && (int) ($row['user_id'] ?? 0) !== $userId) {
                continue;
            }
            if ($kind !== null && (string) ($row['kind'] ?? 'birth') !== $kind) {
                continue;
            }
            $n++;
        }
        return $n;
    }

    /**
     * Build an index-style row from a full payload record. This is the
     * union field mapping saved.php used when rebuilding rows from
     * payload files (its index-missing fallback).
     */
    function bt_apps_row_from_details(array $d): array
    {
        return [
            'kind' => (string) ($d['kind'] ?? 'birth'),
            'user_id' => (int) ($d['user_id'] ?? 0),
            'user_name' => (string) ($d['user_name'] ?? ''),
            'application' => (string) ($d['application'] ?? ''),
            'submitted_at' => (string) ($d['submitted_at'] ?? ''),
            'submitted_iso' => (string) ($d['submitted_iso'] ?? ''),
            'office' => (string) ($d['office'] ?? ''),
            'office_union_id' => (int) ($d['office_union_id'] ?? 0),
            'office_union_bn' => (string) ($d['office_union_bn'] ?? ''),
            'deadline' => (string) ($d['deadline'] ?? ''),
            'live' => !empty($d['live']),
            'live_application_no' => (string) ($d['live_application_no'] ?? ''),
            'name_bn' => (string) ($d['name_bn'] ?? ''),
            'name_en' => (string) ($d['name_en'] ?? ''),
            'dob' => (string) ($d['dob'] ?? ''),
            'dod' => (string) ($d['dod'] ?? ''),
            'cause' => (string) ($d['cause'] ?? ''),
            'gender' => (string) ($d['gender'] ?? ''),
            'phone' => (string) ($d['phone'] ?? ''),
            'email' => (string) ($d['email'] ?? ''),
            'correction_type' => (string) ($d['correction_type'] ?? ''),
            'corrected_name_bn' => (string) ($d['corrected_name_bn'] ?? ''),
            'corrected_name_en' => (string) ($d['corrected_name_en'] ?? ''),
            'corrected_dob' => (string) ($d['corrected_dob'] ?? ''),
            'address_correction' => !empty($d['address_correction']),
            'corrected_birth_place_ward' => (string) ($d['corrected_birth_place_ward'] ?? ''),
            'corrected_birth_place_village' => (string) ($d['corrected_birth_place_village'] ?? ''),
            'corrected_birth_place_village_en' => (string) ($d['corrected_birth_place_village_en'] ?? ''),
            'perm_present_correction' => !empty($d['perm_present_correction']),
            'corrected_perm_ward' => (string) ($d['corrected_perm_ward'] ?? ''),
            'corrected_perm_village' => (string) ($d['corrected_perm_village'] ?? ''),
            'corrected_perm_village_en' => (string) ($d['corrected_perm_village_en'] ?? ''),
            'file' => '',
        ];
    }
}
