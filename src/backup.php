<?php
declare(strict_types=1);

/**
 * Repdoc — data backups (owner security decision, 2026-11-27).
 *
 * The runtime databases in love/ are no longer tracked in Git, so the
 * site needs its own backup routine. A backup "set" is a timestamped
 * folder holding:
 *  - every love/*.db copied with SQLite VACUUM INTO (a consistent
 *    snapshot even while the site is live; plain copy() is only a
 *    fallback when PDO cannot open the file),
 *  - every love/*.json settings file,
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
        try {
            $love = REPDOC_LOVE;
            $names = @scandir($love) ?: [];
            sort($names);
            foreach ($names as $name) {
                if ($name === '.' || $name === '..' || $name === 'backups') {
                    continue;
                }
                $path = $love . DIRECTORY_SEPARATOR . $name;
                if (!is_file($path)) {
                    continue;
                }
                $lower = strtolower($name);
                $isDb = str_ends_with($lower, '.db');
                $isJson = str_ends_with($lower, '.json');
                if (!$isDb && !$isJson) {
                    continue;
                }
                if (repdoc_backup_is_secret($name)) {
                    $excluded[] = $name;
                    continue;
                }
                $dst = $tmpDir . DIRECTORY_SEPARATOR . $name;
                $method = $isDb ? repdoc_backup_vacuum_copy($path, $dst) : 'copy';
                if ($method === 'copy' && $isJson && !@copy($path, $dst)) {
                    throw new RuntimeException('copy failed: ' . $name);
                }
                $size = (int) @filesize($dst);
                $bytes += $size;
                $files[] = [
                    'name'   => $name,
                    'size'   => $size,
                    'sha256' => (string) @hash_file('sha256', $dst),
                    'method' => $method,
                ];
            }

            $manifest = [
                'set'        => $set,
                'created_at' => date('c'),
                'source'     => $source,
                'php'        => PHP_VERSION,
                'files'      => $files,
                'excluded'   => $excluded,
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
        foreach (@scandir($dir) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            if (is_file($path)) {
                $zip->addFile($path, $set . '/' . $name);
            }
        }
        return $zip->close();
    }
}
