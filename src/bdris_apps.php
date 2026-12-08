<?php
declare(strict_types=1);

/**
 * Repdoc — BDRIS Tools saved-applications storage (Phase 1, step 1ক).
 *
 * ONE entry point for every reader/writer of the saved-applications
 * store. Step 1ক kept the original storage: one payload JSON per
 * application plus a shared index.json map under
 * tools/bdris-tools/cache/apps/, written atomically (tmp + rename,
 * chmod 0600) with the index update held under an flock.
 *
 * Step 1খ (this version) adds the database as the primary store —
 * table bdris_applications in the shared Repdoc DB — in DUAL-WRITE
 * mode: every save still writes the JSON files exactly as before AND
 * upserts the DB row; readers try the DB first and fall back to the
 * JSON files whenever the DB is unavailable, empty or missing the
 * record. If the DB has no rows yet while the JSON store has some,
 * the first list read migrates everything automatically (the same
 * self-healing pattern as the guard.php owners migration). No caller
 * changed: the bt_* signatures and return shapes are identical.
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

    /* -----------------------------------------------------------------
     * Step 1খ — database backing (dual-write).
     *
     * The handle comes from repdoc_db() (the shared central DB, MySQL
     * live / SQLite fallback — same dual-dialect approach as
     * repdoc_ensure_schema() and src/bdris_tools.php). Tests may inject
     * a PDO through $GLOBALS['BT_APPS_PDO']. Every DB helper swallows
     * its own errors and reports failure as null/false, so a missing or
     * broken DB silently degrades the whole layer to the JSON store —
     * no page may ever break because of this step.
     * --------------------------------------------------------------- */

    function bt_apps_db(): ?PDO
    {
        if (isset($GLOBALS['BT_APPS_PDO']) && $GLOBALS['BT_APPS_PDO'] instanceof PDO) {
            bt_apps_db_ensure($GLOBALS['BT_APPS_PDO']);
            return $GLOBALS['BT_APPS_PDO'];
        }
        static $pdo = null;
        static $resolved = false;
        if ($resolved) {
            return $pdo;
        }
        $resolved = true;
        try {
            if (function_exists('repdoc_db')) {
                $db = repdoc_db();
                if ($db instanceof PDO) {
                    bt_apps_db_ensure($db);
                    $pdo = $db;
                }
            }
        } catch (Throwable $e) {
            $pdo = null;
        }
        return $pdo;
    }

    /** Create the bdris_applications table + indexes when missing (idempotent). */
    function bt_apps_db_ensure(PDO $db): void
    {
        static $done = [];
        $oid = spl_object_id($db);
        if (!empty($done[$oid])) {
            return;
        }
        $done[$oid] = true;
        try {
            $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $id = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $text = $mysql ? 'VARCHAR(255)' : 'TEXT';
            $longtext = $mysql ? 'MEDIUMTEXT' : 'TEXT';
            $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $db->exec("CREATE TABLE IF NOT EXISTS bdris_applications (
                id $id,
                app_key VARCHAR(191) NOT NULL UNIQUE,
                user_id INT NOT NULL DEFAULT 0,
                user_name $text NOT NULL DEFAULT '',
                kind VARCHAR(32) NOT NULL DEFAULT 'birth',
                application_id VARCHAR(191) NOT NULL DEFAULT '',
                brn VARCHAR(32) NOT NULL DEFAULT '',
                name_bn $text NOT NULL DEFAULT '',
                name_en $text NOT NULL DEFAULT '',
                submitted_iso VARCHAR(64) NOT NULL DEFAULT '',
                payload $longtext,
                index_row $longtext,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NULL
            )$suffix");
            foreach ([
                'CREATE INDEX bt_apps_user_kind ON bdris_applications (user_id, kind)',
                'CREATE INDEX bt_apps_brn ON bdris_applications (brn)',
                'CREATE INDEX bt_apps_appid ON bdris_applications (application_id)',
            ] as $sql) {
                try {
                    $db->exec($sql);
                } catch (Throwable $e) {
                    // MySQL has no CREATE INDEX IF NOT EXISTS — a duplicate is fine.
                }
            }
        } catch (Throwable $e) {
            // DB mode stays off; callers fall back to the JSON store.
        }
    }

    /** Scalar search columns derived from a payload + index row pair. */
    function bt_apps_db_columns(string $key, array $details, array $row): array
    {
        return [
            'user_id' => (int) ($row['user_id'] ?? $details['user_id'] ?? 0),
            'user_name' => (string) ($row['user_name'] ?? $details['user_name'] ?? ''),
            'kind' => (string) ($row['kind'] ?? $details['kind'] ?? 'birth'),
            'application_id' => (string) ($row['application'] ?? $details['application'] ?? $key),
            'brn' => (string) ($row['brn'] ?? $details['brn'] ?? ''),
            'name_bn' => (string) ($row['name_bn'] ?? $details['name_bn'] ?? ''),
            'name_en' => (string) ($row['name_en'] ?? $details['name_en'] ?? ''),
            'submitted_iso' => (string) ($row['submitted_iso'] ?? $details['submitted_iso']
                ?? $row['submitted_at'] ?? $details['submitted_at'] ?? ''),
        ];
    }

    /**
     * Upsert one DB row. Either part may be null (payload-only write
     * from bt_app_put_payload(), index-only write from
     * bt_apps_write_index()); the missing part keeps its stored value.
     * Returns false when the DB is unavailable — callers ignore it.
     */
    function bt_apps_db_put(string $key, ?array $details, ?array $indexRow): bool
    {
        if (!bt_apps_key_valid($key)) {
            return false;
        }
        $db = bt_apps_db();
        if ($db === null) {
            return false;
        }
        try {
            $stmt = $db->prepare('SELECT payload, index_row FROM bdris_applications WHERE app_key = ?');
            $stmt->execute([$key]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            $now = date('Y-m-d H:i:s');
            $payloadJson = null;
            if ($details !== null) {
                $enc = bt_apps_encode($details);
                $payloadJson = $enc === false ? null : $enc;
            }
            $rowJson = null;
            if ($indexRow !== null) {
                $enc = bt_apps_encode($indexRow);
                $rowJson = $enc === false ? null : $enc;
            }
            if (is_array($existing)) {
                $curDetails = $details;
                if ($curDetails === null) {
                    $dec = json_decode((string) ($existing['payload'] ?? ''), true);
                    $curDetails = is_array($dec) ? $dec : [];
                }
                $curRow = $indexRow;
                if ($curRow === null) {
                    $dec = json_decode((string) ($existing['index_row'] ?? ''), true);
                    $curRow = is_array($dec) ? $dec : [];
                }
                $cols = bt_apps_db_columns($key, $curDetails, $curRow);
                $upd = $db->prepare('UPDATE bdris_applications SET user_id = ?, user_name = ?, kind = ?, '
                    . 'application_id = ?, brn = ?, name_bn = ?, name_en = ?, submitted_iso = ?, '
                    . 'payload = ?, index_row = ?, updated_at = ? WHERE app_key = ?');
                return $upd->execute([
                    $cols['user_id'], $cols['user_name'], $cols['kind'], $cols['application_id'],
                    $cols['brn'], $cols['name_bn'], $cols['name_en'], $cols['submitted_iso'],
                    $payloadJson ?? (string) ($existing['payload'] ?? ''),
                    $rowJson ?? (string) ($existing['index_row'] ?? ''),
                    $now, $key,
                ]);
            }
            $cols = bt_apps_db_columns($key, $details ?? [], $indexRow ?? []);
            $ins = $db->prepare('INSERT INTO bdris_applications (app_key, user_id, user_name, kind, '
                . 'application_id, brn, name_bn, name_en, submitted_iso, payload, index_row, created_at, updated_at) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            return $ins->execute([
                $key, $cols['user_id'], $cols['user_name'], $cols['kind'], $cols['application_id'],
                $cols['brn'], $cols['name_bn'], $cols['name_en'], $cols['submitted_iso'],
                $payloadJson, $rowJson, $now, $now,
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }

    /** One payload straight from the DB, or null (unavailable / no row / bad JSON). */
    function bt_apps_db_get(string $key): ?array
    {
        $db = bt_apps_db();
        if ($db === null) {
            return null;
        }
        try {
            $stmt = $db->prepare('SELECT payload FROM bdris_applications WHERE app_key = ?');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            if ($val === false) {
                return null;
            }
            $j = json_decode((string) $val, true);
            return is_array($j) ? $j : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * The whole index map from the DB. null = DB unavailable (caller
     * falls back to files); [] = DB up but no rows yet. Rows without a
     * stored index_row are rebuilt from their payload with the same
     * union mapping saved.php used (bt_apps_row_from_details()).
     */
    function bt_apps_db_index(): ?array
    {
        $db = bt_apps_db();
        if ($db === null) {
            return null;
        }
        try {
            $rows = $db->query('SELECT app_key, payload, index_row FROM bdris_applications')
                ->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return null;
        }
        $map = [];
        foreach ($rows ?: [] as $r) {
            $row = json_decode((string) ($r['index_row'] ?? ''), true);
            if (!is_array($row)) {
                $payload = json_decode((string) ($r['payload'] ?? ''), true);
                $row = is_array($payload) ? bt_apps_row_from_details($payload) : [];
            }
            $map[(string) $r['app_key']] = $row;
        }
        return $map;
    }

    /** One-shot self-heal: empty DB + non-empty JSON store → migrate (once per request). */
    function bt_apps_automigrate(): void
    {
        static $tried = false;
        if ($tried) {
            return;
        }
        $tried = true;
        try {
            bt_apps_migrate_to_db();
        } catch (Throwable $e) {
            // Never let migration break a page; the script can be run manually.
        }
    }

    /**
     * Copy every JSON-store record into the DB (idempotent: records
     * already identical in the DB are skipped, changed ones updated).
     * Reads the FILES directly (never the DB-first readers) so it is
     * safe to call from bt_apps_index() itself. Returns a report:
     * totals, per-kind counts on both sides, and a payload-equality
     * verification over a spread sample of up to 5 records.
     */
    function bt_apps_migrate_to_db(bool $dryRun = false): array
    {
        $report = [
            'db_available' => false,
            'dry_run' => $dryRun,
            'json_rows' => 0,
            'inserted' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'kind_json' => [],
            'kind_db' => [],
            'verified' => 0,
            'verify_failed' => 0,
        ];
        $db = bt_apps_db();
        if ($db === null) {
            return $report;
        }
        $report['db_available'] = true;
        $index = bt_apps_index_file();
        $keys = array_values(array_unique(array_merge(array_keys($index), bt_apps_keys())));
        sort($keys);
        $report['json_rows'] = count($keys);
        foreach ($keys as $key) {
            $key = (string) $key;
            if (!bt_apps_key_valid($key)) {
                $report['failed']++;
                continue;
            }
            $payload = bt_apps_get_file($key);
            $row = $index[$key] ?? null;
            if (!is_array($row)) {
                $row = is_array($payload) ? bt_apps_row_from_details($payload) : null;
            }
            if (!is_array($payload) && !is_array($row)) {
                $report['failed']++;
                continue;
            }
            if (!is_array($payload)) {
                $payload = $row;
            }
            if (!is_array($row)) {
                $row = bt_apps_row_from_details($payload);
            }
            $kind = (string) ($row['kind'] ?? $payload['kind'] ?? 'birth');
            $report['kind_json'][$kind] = (int) ($report['kind_json'][$kind] ?? 0) + 1;
            try {
                $stmt = $db->prepare('SELECT payload, index_row FROM bdris_applications WHERE app_key = ?');
                $stmt->execute([$key]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                $existing = false;
            }
            $same = false;
            if (is_array($existing)) {
                $dp = json_decode((string) ($existing['payload'] ?? ''), true);
                $dr = json_decode((string) ($existing['index_row'] ?? ''), true);
                $same = ($dp == $payload) && ($dr == $row);
            }
            if ($same) {
                $report['skipped']++;
                continue;
            }
            if ($dryRun) {
                $report[is_array($existing) ? 'updated' : 'inserted']++;
                continue;
            }
            if (bt_apps_db_put($key, $payload, $row)) {
                $report[is_array($existing) ? 'updated' : 'inserted']++;
            } else {
                $report['failed']++;
            }
        }
        if (!$dryRun && $keys) {
            $step = max(1, (int) floor(count($keys) / 5));
            for ($i = 0; $i < count($keys); $i += $step) {
                if ($report['verified'] + $report['verify_failed'] >= 5) {
                    break;
                }
                $key = (string) $keys[$i];
                $filePayload = bt_apps_get_file($key);
                if (!is_array($filePayload)) {
                    continue;
                }
                if (bt_apps_db_get($key) == $filePayload) {
                    $report['verified']++;
                } else {
                    $report['verify_failed']++;
                }
            }
        }
        try {
            $rows = $db->query('SELECT kind, COUNT(*) AS n FROM bdris_applications GROUP BY kind')
                ->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows ?: [] as $r) {
                $report['kind_db'][(string) $r['kind']] = (int) $r['n'];
            }
        } catch (Throwable $e) {
            // Report keeps kind_db empty; counts above still describe the run.
        }
        return $report;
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
        $ok = bt_apps_write_file(bt_apps_payload_path($key), $payload);
        if ($ok) {
            // Dual-write (step 1খ): mirror into the DB; failure is silent.
            bt_apps_db_put($key, $details, null);
        }
        return $ok;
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
        // Dual-write (step 1খ): the DB row mirrors payload + index row.
        bt_apps_db_put($key, $details, $indexRow);
        return true;
    }

    /** Load one application's payload from its JSON file only, or null. */
    function bt_apps_get_file(string $key): ?array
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

    /** Load one application's payload by key, or null. DB first, file fallback. */
    function bt_app_get(string $key): ?array
    {
        if (!bt_apps_key_valid($key)) {
            return null;
        }
        $fromDb = bt_apps_db_get($key);
        if (is_array($fromDb)) {
            return $fromDb;
        }
        return bt_apps_get_file($key);
    }

    /** The raw index map (key => row) from index.json only, [] when absent/invalid. */
    function bt_apps_index_file(): array
    {
        $p = bt_apps_dir() . 'index.json';
        if (!is_file($p)) {
            return [];
        }
        $j = json_decode((string) @file_get_contents($p), true);
        return is_array($j) ? $j : [];
    }

    /**
     * The raw index map (key => row). DB first: a non-empty DB map is
     * authoritative; an empty DB under a non-empty JSON store triggers
     * the one-shot auto-migration, then the DB is read again. Any DB
     * problem falls back to index.json, exactly as step 1ক behaved.
     */
    function bt_apps_index(): array
    {
        $map = bt_apps_db_index();
        if ($map === null) {
            return bt_apps_index_file();
        }
        if ($map === []) {
            $fileIndex = bt_apps_index_file();
            if ($fileIndex !== []) {
                bt_apps_automigrate();
                $map = bt_apps_db_index();
                if (is_array($map) && $map !== []) {
                    return $map;
                }
            }
            return $fileIndex;
        }
        return $map;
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
        if ($ok) {
            // Dual-write (step 1খ): sync every row into the DB as well.
            foreach ($index as $k => $row) {
                if (is_array($row)) {
                    bt_apps_db_put((string) $k, null, $row);
                }
            }
        }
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
