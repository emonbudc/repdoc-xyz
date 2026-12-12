<?php
declare(strict_types=1);

/**
 * Repdoc — data backups (owner security decision, 2026-11-27).
 *
 * The runtime databases in love/ are no longer tracked in Git, so the
 * site needs its own backup routine. A backup "set" is a timestamped
 * folder holding:
 *  - every love/*.db AND love/<subfolder>/*.db (e.g.
 *    brn-search-v2/brn.db, kept at its relative path) copied with
 *    SQLite VACUUM INTO (a consistent snapshot even while the site
 *    is live; plain copy() is only a fallback when PDO cannot open
 *    the file) — backups/ and sessions/ are never entered,
 *  - every love/*.json settings file (top level only),
 *  - mysql-dump.sql.gz: a pure PHP/PDO chunked dump of the whole
 *    MySQL database when the site runs on MySQL (users, balances,
 *    subscriptions, payments, blog, drafts — the data that lives
 *    nowhere in love/),
 *  - manifest.json describing the set (files, sizes, sha256, source).
 *
 * Secret-bearing files are NEVER copied: PHP config files in love/
 * (hosting-config.php, mail-config.php), OAuth tokens, *.secret files
 * and the Turnstile settings (which hold the secret key). Their names
 * are listed in the manifest's "excluded" array so a restore knows
 * they must be re-entered by hand.
 *
 * Sets live OUTSIDE the web root when possible
 * (dirname(REPDOC_ROOT)/backups/repdoc), falling back to
 * love/backups (which is denied by love/.htaccess and gets its own
 * deny .htaccess). Rotation keeps the newest REPDOC_BACKUP_KEEP sets.
 *
 * Entry points: admin/backup.php (manual create / download / delete)
 * and scripts/backup.php (CLI only, for the hosting cron job).
 */

if (!defined('REPDOC_BACKUP_KEEP')) {
    define('REPDOC_BACKUP_KEEP', 10);
}

if (!function_exists('repdoc_backup_dir')) {
    /**
     * Resolve (and if needed create) the backup base directory.
     * Returns null when no candidate is writable.
     */
    function repdoc_backup_dir(): ?string
    {
        static $resolved = false;
        static $dir = null;
        if ($resolved) {
            return $dir;
        }
        $resolved = true;

        $candidates = [
            dirname(REPDOC_ROOT) . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'repdoc',
            REPDOC_LOVE . DIRECTORY_SEPARATOR . 'backups',
        ];
        foreach ($candidates as $candidate) {
            if (!is_dir($candidate)) {
                @mkdir($candidate, 0770, true);
            }
            if (is_dir($candidate) && is_writable($candidate)) {
                // Belt and braces for the in-webroot fallback: deny web access.
                $guard = $candidate . DIRECTORY_SEPARATOR . '.htaccess';
                if (!is_file($guard)) {
                    @file_put_contents($guard, "Require all denied\nDeny from all\n");
                }
                $dir = $candidate;
                return $dir;
            }
        }
        return null;
    }
}

if (!function_exists('repdoc_backup_is_secret')) {
    /** True when a love/ file must never be copied into a backup set. */
    function repdoc_backup_is_secret(string $name): bool
    {
        $lower = strtolower($name);
        if (str_ends_with($lower, '.php')) {
            return true; // hosting-config.php, mail-config.php, …
        }
        foreach (['secret', 'oauth', 'token', 'credential', 'password'] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }
        // The Turnstile settings file holds the secret key.
        if ($lower === 'turnstile_settings.json') {
            return true;
        }
        return false;
    }
}

if (!function_exists('repdoc_backup_vacuum_copy')) {
    /**
     * Copy one SQLite database consistently via VACUUM INTO.
     * Falls back to a plain copy when PDO cannot open the source.
     * Returns the method used ('vacuum' or 'copy').
     */
    function repdoc_backup_vacuum_copy(string $src, string $dst): string
    {
        try {
            $pdo = new PDO('sqlite:' . $src, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $escaped = str_replace("'", "''", $dst);
            $pdo->exec("VACUUM INTO '" . $escaped . "'");
            $pdo = null;
            if (is_file($dst) && filesize($dst) > 0) {
                return 'vacuum';
            }
        } catch (Throwable $ignored) {
            // fall through to plain copy
        }
        if (!@copy($src, $dst)) {
            throw new RuntimeException('copy failed: ' . basename($src));
        }
        return 'copy';
    }
}


if (!function_exists('repdoc_backup_collect')) {
    /**
     * Files to copy: top-level love/*.db + love/*.json, plus .db files
     * in subfolders (relative path preserved). backups/ and sessions/
     * are never entered; secret-named files are reported as excluded.
     * @return array{files:list<array{rel:string,path:string,is_db:bool}>,excluded:list<string>}
     */
    function repdoc_backup_collect(): array
    {
        $love = REPDOC_LOVE;
        $files = [];
        $excluded = [];
        $skipDirs = ['backups' => true, 'sessions' => true];
        $walk = static function (string $dir, string $relPrefix) use (&$walk, &$files, &$excluded, $skipDirs): void {
            $names = @scandir($dir) ?: [];
            sort($names);
            foreach ($names as $name) {
                if ($name === '.' || $name === '..') {
                    continue;
                }
                $path = $dir . DIRECTORY_SEPARATOR . $name;
                $rel = $relPrefix === '' ? $name : $relPrefix . '/' . $name;
                if (is_dir($path) && !is_link($path)) {
                    if (!isset($skipDirs[strtolower($name)])) {
                        $walk($path, $rel);
                    }
                    continue;
                }
                if (!is_file($path) || is_link($path)) {
                    continue;
                }
                $lower = strtolower($name);
                $isDb = str_ends_with($lower, '.db');
                // Settings JSON only at the top level; subfolders
                // contribute databases only (no relay/session payloads).
                $isJson = $relPrefix === '' && str_ends_with($lower, '.json');
                if (!$isDb && !$isJson) {
                    continue;
                }
                if (repdoc_backup_is_secret($name)) {
                    $excluded[] = $rel;
                    continue;
                }
                $files[] = ['rel' => $rel, 'path' => $path, 'is_db' => $isDb];
            }
        };
        $walk($love, '');
        return ['files' => $files, 'excluded' => $excluded];
    }
}

if (!function_exists('repdoc_backup_sql_value')) {
    /** Format one MySQL value as a SQL literal for the dump. */
    function repdoc_backup_sql_value(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $str = (string) $value;
        // Binary / non-UTF-8 payloads go in as hex so nothing is mangled.
        if (str_contains($str, "\0") || preg_match('//u', $str) !== 1) {
            return "_binary X'" . bin2hex($str) . "'";
        }
        return $pdo->quote($str);
    }
}

if (!function_exists('repdoc_backup_mysql_dump')) {
    /**
     * Pure PHP/PDO chunked dump of the whole MySQL database to a
     * gzipped .sql file (no shell, no mysqldump dependency).
     * Rows are read in LIMIT/OFFSET chunks and INSERTs are flushed
     * in batches, so memory stays flat on big tables.
     * @return array{tables:int,views:int,rows:int}
     */
    function repdoc_backup_mysql_dump(PDO $pdo, string $dst): array
    {
        $gz = @gzopen($dst, 'wb6');
        if ($gz === false) {
            throw new RuntimeException('MySQL dump ফাইল খোলা যায়নি।');
        }
        $write = static function (string $sql) use ($gz): void {
            if (@gzwrite($gz, $sql) === false) {
                throw new RuntimeException('MySQL dump লেখা ব্যর্থ।');
            }
        };
        $tables = 0;
        $views = 0;
        $rows = 0;
        try {
            $write("-- Repdoc MySQL backup\n-- Created: " . date('c') . "\n");
            $write("SET NAMES utf8mb4;\nSET time_zone = '+00:00';\n");
            $write("SET FOREIGN_KEY_CHECKS = 0;\nSET UNIQUE_CHECKS = 0;\n");
            $write("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

            // Consistent snapshot for InnoDB; harmless for other engines.
            try {
                $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            } catch (Throwable $ignored) {
            }

            $objects = $pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
            $tableNames = [];
            $viewNames = [];
            foreach ($objects as $obj) {
                if (($obj[1] ?? '') === 'VIEW') {
                    $viewNames[] = (string) $obj[0];
                } else {
                    $tableNames[] = (string) $obj[0];
                }
            }
            sort($tableNames);
            sort($viewNames);

            foreach ($tableNames as $table) {
                $quoted = '`' . str_replace('`', '``', $table) . '`';
                $create = $pdo->query('SHOW CREATE TABLE ' . $quoted)->fetch(PDO::FETCH_NUM);
                if (!is_array($create) || !isset($create[1])) {
                    throw new RuntimeException('টেবিলের গঠন পড়া যায়নি: ' . $table);
                }
                $write("-- Table: {$table}\nDROP TABLE IF EXISTS {$quoted};\n" . $create[1] . ";\n");

                $columns = [];
                foreach ($pdo->query('SHOW COLUMNS FROM ' . $quoted)->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    $columns[] = (string) $col['Field'];
                }
                $colList = implode(', ', array_map(
                    static fn(string $c): string => '`' . str_replace('`', '``', $c) . '`',
                    $columns
                ));

                $chunk = 500;
                $offset = 0;
                while (true) {
                    $stmt = $pdo->query(
                        'SELECT * FROM ' . $quoted . ' LIMIT ' . $chunk . ' OFFSET ' . $offset
                    );
                    $batch = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $stmt->closeCursor();
                    if ($batch === []) {
                        break;
                    }
                    $tuples = [];
                    $tupleBytes = 0;
                    foreach ($batch as $row) {
                        $vals = [];
                        foreach ($columns as $col) {
                            $vals[] = repdoc_backup_sql_value($pdo, $row[$col] ?? null);
                        }
                        $tuple = '(' . implode(', ', $vals) . ')';
                        $tuples[] = $tuple;
                        $tupleBytes += strlen($tuple);
                        $rows++;
                        if (count($tuples) >= 100 || $tupleBytes >= 524288) {
                            $write('INSERT INTO ' . $quoted . ' (' . $colList . ") VALUES\n"
                                . implode(",\n", $tuples) . ";\n");
                            $tuples = [];
                            $tupleBytes = 0;
                        }
                    }
                    if ($tuples !== []) {
                        $write('INSERT INTO ' . $quoted . ' (' . $colList . ") VALUES\n"
                            . implode(",\n", $tuples) . ";\n");
                    }
                    $offset += count($batch);
                    if (count($batch) < $chunk) {
                        break;
                    }
                }
                $write("\n");
                $tables++;
            }

            foreach ($viewNames as $view) {
                $quoted = '`' . str_replace('`', '``', $view) . '`';
                $create = $pdo->query('SHOW CREATE VIEW ' . $quoted)->fetch(PDO::FETCH_NUM);
                if (is_array($create) && isset($create[1])) {
                    $write("-- View: {$view}\nDROP VIEW IF EXISTS {$quoted};\n" . $create[1] . ";\n\n");
                    $views++;
                }
            }

            try {
                $pdo->exec('COMMIT');
            } catch (Throwable $ignored) {
            }
            $write("SET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\n");
        } finally {
            @gzclose($gz);
        }
        if (!is_file($dst) || filesize($dst) === 0) {
            throw new RuntimeException('MySQL dump খালি হয়েছে।');
        }
        return ['tables' => $tables, 'views' => $views, 'rows' => $rows];
    }
}

if (!function_exists('repdoc_backup_create')) {
    /**
     * Create one backup set. $source is 'manual' (admin page) or 'cron'.
     * @return array{ok:bool,set?:string,files?:int,bytes?:int,error?:string}
     */
    function repdoc_backup_create(string $source = 'manual'): array
    {
        $base = repdoc_backup_dir();
        if ($base === null) {
            return ['ok' => false, 'error' => 'কোনো ব্যাকআপ ফোল্ডার লেখার উপযোগী নয় (backups/ ও love/backups দুটোই ব্যর্থ)।'];
        }

        $stamp = date('Ymd-His');
        $set = 'backup-' . $stamp;
        $n = 2;
        while (is_dir($base . DIRECTORY_SEPARATOR . $set)) {
            $set = 'backup-' . $stamp . '-' . $n;
            $n++;
        }
        $tmpDir = $base . DIRECTORY_SEPARATOR . $set . '.tmp';
        if (!@mkdir($tmpDir, 0770, true)) {
            return ['ok' => false, 'error' => 'অস্থায়ী ব্যাকআপ ফোল্ডার তৈরি করা যায়নি।'];
        }

        $files = [];
        $excluded = [];
        $bytes = 0;
        $mysqlInfo = ['status' => 'skipped', 'reason' => 'sqlite-mode'];
        try {
            $collected = repdoc_backup_collect();
            $excluded = $collected['excluded'];
            foreach ($collected['files'] as $item) {
                $rel = $item['rel'];
                $dst = $tmpDir . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                $dstDir = dirname($dst);
                if (!is_dir($dstDir) && !@mkdir($dstDir, 0770, true)) {
                    throw new RuntimeException('সাবফোল্ডার তৈরি করা যায়নি: ' . $rel);
                }
                $method = $item['is_db']
                    ? repdoc_backup_vacuum_copy($item['path'], $dst)
                    : 'copy';
                if ($method === 'copy' && !$item['is_db'] && !@copy($item['path'], $dst)) {
                    throw new RuntimeException('copy failed: ' . $rel);
                }
                $size = (int) @filesize($dst);
                $bytes += $size;
                $files[] = [
                    'name'   => $rel,
                    'size'   => $size,
                    'sha256' => (string) @hash_file('sha256', $dst),
                    'method' => $method,
                ];
            }

            // MySQL holds the real user/payment/blog data on the host —
            // a set without it is incomplete, so fail loudly instead of
            // silently shipping a partial backup.
            if (function_exists('repdoc_uses_mysql') && repdoc_uses_mysql()) {
                $pdo = function_exists('repdoc_mysql_pdo') ? repdoc_mysql_pdo() : null;
                if (!$pdo instanceof PDO) {
                    throw new RuntimeException(
                        'MySQL-এ সংযোগ করা যায়নি — পেমেন্ট/সাবস্ক্রিপশন ডেটা ছাড়া ব্যাকআপ অসম্পূর্ণ হতো, তাই বন্ধ করা হয়েছে।'
                    );
                }
                $dumpName = 'mysql-dump.sql.gz';
                $dumpPath = $tmpDir . DIRECTORY_SEPARATOR . $dumpName;
                $dump = repdoc_backup_mysql_dump($pdo, $dumpPath);
                $size = (int) @filesize($dumpPath);
                $bytes += $size;
                $files[] = [
                    'name'   => $dumpName,
                    'size'   => $size,
                    'sha256' => (string) @hash_file('sha256', $dumpPath),
                    'method' => 'mysql-dump',
                ];
                $mysqlInfo = [
                    'status' => 'ok',
                    'file'   => $dumpName,
                    'tables' => $dump['tables'],
                    'views'  => $dump['views'],
                    'rows'   => $dump['rows'],
                ];
            }

            $manifest = [
                'set'        => $set,
                'created_at' => date('c'),
                'source'     => $source,
                'php'        => PHP_VERSION,
                'files'      => $files,
                'excluded'   => $excluded,
                'mysql'      => $mysqlInfo,
            ];
            @file_put_contents(
                $tmpDir . DIRECTORY_SEPARATOR . 'manifest.json',
                json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n",
                LOCK_EX
            );
        } catch (Throwable $e) {
            repdoc_backup_remove_tree($tmpDir);
            return ['ok' => false, 'error' => 'ব্যাকআপ ব্যর্থ: ' . $e->getMessage()];
        }

        if (!@rename($tmpDir, $base . DIRECTORY_SEPARATOR . $set)) {
            repdoc_backup_remove_tree($tmpDir);
            return ['ok' => false, 'error' => 'ব্যাকআপ ফোল্ডার চূড়ান্ত করা যায়নি।'];
        }

        @file_put_contents(
            $base . DIRECTORY_SEPARATOR . 'last-run.json',
            json_encode(['at' => date('c'), 'source' => $source, 'set' => $set, 'ok' => true], JSON_UNESCAPED_SLASHES) . "\n",
            LOCK_EX
        );

        repdoc_backup_rotate(REPDOC_BACKUP_KEEP);

        return ['ok' => true, 'set' => $set, 'files' => count($files), 'bytes' => $bytes];
    }
}

if (!function_exists('repdoc_backup_sets')) {
    /**
     * All backup sets, newest first.
     * @return list<array{set:string,created_at:string,source:string,files:int,bytes:int}>
     */
    function repdoc_backup_sets(): array
    {
        $base = repdoc_backup_dir();
        if ($base === null) {
            return [];
        }
        $out = [];
        foreach (@scandir($base) ?: [] as $name) {
            if (preg_match('/^backup-\d{8}-\d{6}(-\d+)?$/', $name) !== 1) {
                continue;
            }
            $dir = $base . DIRECTORY_SEPARATOR . $name;
            if (!is_dir($dir)) {
                continue;
            }
            $created = '';
            $source = '';
            $count = 0;
            $bytes = 0;
            $manifestFile = $dir . DIRECTORY_SEPARATOR . 'manifest.json';
            $manifest = is_file($manifestFile) ? json_decode((string) @file_get_contents($manifestFile), true) : null;
            if (is_array($manifest)) {
                $created = (string) ($manifest['created_at'] ?? '');
                $source = (string) ($manifest['source'] ?? '');
                foreach ((array) ($manifest['files'] ?? []) as $f) {
                    $count++;
                    $bytes += (int) ($f['size'] ?? 0);
                }
            }
            if ($created === '') {
                $created = date('c', (int) @filemtime($dir));
            }
            $out[] = ['set' => $name, 'created_at' => $created, 'source' => $source, 'files' => $count, 'bytes' => $bytes];
        }
        usort($out, static fn(array $a, array $b): int => strcmp($b['set'], $a['set']));
        return $out;
    }
}

if (!function_exists('repdoc_backup_set_path')) {
    /** Validated absolute path of one set, or null. */
    function repdoc_backup_set_path(string $set): ?string
    {
        if (preg_match('/^backup-\d{8}-\d{6}(-\d+)?$/', $set) !== 1) {
            return null;
        }
        $base = repdoc_backup_dir();
        if ($base === null) {
            return null;
        }
        $real = realpath($base . DIRECTORY_SEPARATOR . $set);
        $realBase = realpath($base);
        if ($real === false || $realBase === false || !str_starts_with($real, $realBase)) {
            return null;
        }
        return $real;
    }
}

if (!function_exists('repdoc_backup_remove_tree')) {
    /** Recursively delete a directory that must live inside the backup base. */
    function repdoc_backup_remove_tree(string $dir): bool
    {
        $base = repdoc_backup_dir();
        if ($base === null) {
            return false;
        }
        $realBase = realpath($base);
        $real = realpath($dir);
        if ($real === false || $realBase === false || $real === $realBase || !str_starts_with($real, $realBase)) {
            return false;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($real, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        return @rmdir($real);
    }
}

if (!function_exists('repdoc_backup_rotate')) {
    /** Keep only the newest $keep sets. Returns how many were removed. */
    function repdoc_backup_rotate(int $keep): int
    {
        $sets = repdoc_backup_sets();
        $removed = 0;
        foreach (array_slice($sets, $keep) as $old) {
            $path = repdoc_backup_set_path($old['set']);
            if ($path !== null && repdoc_backup_remove_tree($path)) {
                $removed++;
            }
        }
        return $removed;
    }
}

if (!function_exists('repdoc_backup_last_run')) {
    /** @return array{at:string,source:string,set:string,ok:bool}|null */
    function repdoc_backup_last_run(): ?array
    {
        $base = repdoc_backup_dir();
        if ($base === null) {
            return null;
        }
        $file = $base . DIRECTORY_SEPARATOR . 'last-run.json';
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) @file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('repdoc_backup_zip')) {
    /**
     * Build a ZIP of one set at $zipPath (for the admin download).
     * Returns false when ZipArchive is unavailable or the set is bad.
     */
    function repdoc_backup_zip(string $set, string $zipPath): bool
    {
        $dir = repdoc_backup_set_path($set);
        if ($dir === null || !class_exists('ZipArchive')) {
            return false;
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $item) {
            if (!$item->isFile()) {
                continue;
            }
            $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($item->getPathname(), strlen($dir) + 1));
            $zip->addFile($item->getPathname(), $set . '/' . $rel);
        }
        return $zip->close();
    }
}
