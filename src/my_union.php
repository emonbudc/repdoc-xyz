<?php
declare(strict_types=1);

if (!function_exists('repdoc_union_root')) {
    function repdoc_union_root(): string
    {
        return REPDOC_ROOT . '/love/my-union';
    }
}

if (!function_exists('repdoc_union_files_root')) {
    function repdoc_union_files_root(): string
    {
        return repdoc_union_root() . '/chairman/files';
    }
}

if (!function_exists('repdoc_union_profile_defaults')) {
    function repdoc_union_profile_defaults(): array
    {
        return [
            'name'  => 'Md Abdur Razzak',
            'title' => 'Panel Chairman 1',
            'phone' => '01336710020',
            'nid'   => '1019510212252',
        ];
    }
}

if (!function_exists('repdoc_union_clean')) {
    function repdoc_union_clean(string $value, int $max = 160): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', trim($value));
        $value = strip_tags($value);
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $value = (string) preg_replace('/\s+/u', ' ', $value);
        return trim(mb_substr(trim($value), 0, $max, 'UTF-8'));
    }
}

if (!function_exists('repdoc_union_profile_file')) {
    function repdoc_union_profile_file(): string
    {
        return repdoc_union_root() . '/chairman.json';
    }
}

if (!function_exists('repdoc_union_profile')) {
    function repdoc_union_profile(): array
    {
        $out = repdoc_union_profile_defaults();
        $file = repdoc_union_profile_file();
        if (!is_file($file)) return $out;

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return $out;

        foreach ($out as $key => $default) {
            if (isset($decoded[$key])) $out[$key] = repdoc_union_clean((string) $decoded[$key]);
        }
        return $out;
    }
}

if (!function_exists('repdoc_union_profile_save')) {
    function repdoc_union_profile_save(array $input): bool
    {
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) return false;

        $data = [];
        foreach (repdoc_union_profile_defaults() as $key => $default) {
            $data[$key] = repdoc_union_clean((string) ($input[$key] ?? $default));
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) return false;
        return @file_put_contents(repdoc_union_profile_file(), $json . "\n") !== false;
    }
}

if (!function_exists('repdoc_union_photo_path')) {
    function repdoc_union_photo_path(): string
    {
        $found = glob(repdoc_union_root() . '/photo.*') ?: [];
        foreach ($found as $file) {
            if (is_file($file)) return $file;
        }
        return '';
    }
}

if (!function_exists('repdoc_union_safe_name')) {
    function repdoc_union_safe_name(string $raw): string
    {
        $base = basename(trim($raw));
        if ($base === '' || $base === '.' || $base === '..') return '';
        $base = str_replace(' ', '-', $base);
        $base = (string) preg_replace('/[^\p{L}\p{M}\p{N}._-]+/u', '_', $base);
        $base = trim($base, '._-');
        if ($base === '') return '';
        if (strlen($base) > 120) {
            $ext = strtolower((string) pathinfo($base, PATHINFO_EXTENSION));
            $stem = substr((string) pathinfo($base, PATHINFO_FILENAME), 0, 110 - strlen($ext));
            $base = rtrim($stem, '._-') . ($ext !== '' ? '.' . $ext : '');
        }
        if (str_starts_with($base, '.')) return '';
        return $base;
    }
}

if (!function_exists('repdoc_union_ext_blocked')) {
    function repdoc_union_ext_blocked(string $name): bool
    {
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        return in_array($ext, ['php', 'py', 'bin'], true);
    }
}

if (!function_exists('repdoc_union_normalize_path')) {
    function repdoc_union_normalize_path(string $raw): string
    {
        $raw = str_replace('\\', '/', trim($raw));
        if ($raw === '' || str_contains($raw, "\0")) return '';
        $parts = [];
        foreach (explode('/', $raw) as $part) {
            if ($part === '' || $part === '.') continue;
            if ($part === '..') return '';
            if (str_starts_with($part, '.')) return '';
            $parts[] = $part;
        }
        return implode('/', $parts);
    }
}

if (!function_exists('repdoc_union_resolve_path')) {
    function repdoc_union_resolve_path(string $rel): ?string
    {
        $root = repdoc_union_files_root();
        if (!is_dir($root)) return null;
        $realRoot = realpath($root);
        if ($realRoot === false) return null;

        $rel = repdoc_union_normalize_path($rel);
        $target = $rel === '' ? $realRoot : $realRoot . '/' . $rel;
        $real = realpath($target);
        if ($real === false) return null;
        if ($real !== $realRoot && !str_starts_with($real, $realRoot . DIRECTORY_SEPARATOR)) return null;
        return $real;
    }
}

if (!function_exists('repdoc_union_delete_tree')) {
    function repdoc_union_delete_tree(string $path): bool
    {
        if (is_link($path) || is_file($path)) return @unlink($path);
        if (!is_dir($path)) return false;

        $items = @scandir($path);
        if ($items === false) return false;
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            if (!repdoc_union_delete_tree($path . DIRECTORY_SEPARATOR . $item)) return false;
        }
        return @rmdir($path);
    }
}

if (!function_exists('repdoc_union_store_uploads')) {
    function repdoc_union_store_uploads(array $incoming, string $dir): array
    {
        $out = ['saved' => 0, 'failed' => 0, 'blocked' => [], 'too_big' => false];
        if (!isset($incoming['name']) || !is_dir($dir)) return $out;

        $names = is_array($incoming['name']) ? $incoming['name'] : [$incoming['name']];
        foreach ($names as $i => $rawName) {
            $err = (int) ($incoming['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) continue;
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                $out['too_big'] = true;
                continue;
            }
            if ($err !== UPLOAD_ERR_OK) {
                $out['failed']++;
                continue;
            }
            $safe = repdoc_union_safe_name((string) $rawName);
            if ($safe === '') {
                $out['failed']++;
                continue;
            }
            if (repdoc_union_ext_blocked($safe)) {
                $out['blocked'][] = $safe;
                continue;
            }
            $target = $dir . '/' . $safe;
            if (file_exists($target)) {
                $stem = (string) pathinfo($safe, PATHINFO_FILENAME);
                $ext = strtolower((string) pathinfo($safe, PATHINFO_EXTENSION));
                $n = 2;
                do {
                    $candidate = $stem . '-' . $n . ($ext !== '' ? '.' . $ext : '');
                    $target = $dir . '/' . $candidate;
                    $n++;
                } while (file_exists($target) && $n < 1000);
            }
            $tmp = (string) ($incoming['tmp_name'][$i] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp) || !@move_uploaded_file($tmp, $target)) {
                $out['failed']++;
                continue;
            }
            @chmod($target, 0644);
            $out['saved']++;
        }
        return $out;
    }
}

if (!function_exists('repdoc_union_upload_result')) {
    function repdoc_union_upload_result(array $result): array
    {
        $parts = [];
        if ($result['saved'] > 0) {
            $parts[] = $result['saved'] . ' file' . ($result['saved'] === 1 ? '' : 's') . ' uploaded';
        }
        if ($result['blocked'] !== []) {
            $parts[] = 'refused (php, py, bin): ' . implode(', ', $result['blocked']);
        }
        if ($result['too_big']) {
            $parts[] = 'file too large for the server (max ' . ini_get('upload_max_filesize') . ')';
        }
        if ($result['failed'] > 0) {
            $parts[] = $result['failed'] . ' failed';
        }
        if ($parts === []) $parts[] = 'No files selected';

        $problem = $result['blocked'] !== [] || $result['failed'] > 0 || $result['too_big'];
        $type = $result['saved'] === 0 && $problem ? 'error' : ($problem ? 'warn' : 'ok');
        return ['type' => $type, 'message' => ucfirst(implode(' · ', $parts)) . '.'];
    }
}

if (!function_exists('repdoc_union_programs_root')) {
    function repdoc_union_programs_root(): string
    {
        return repdoc_union_root() . '/chairman/programs';
    }
}

if (!function_exists('repdoc_union_programs_file')) {
    function repdoc_union_programs_file(): string
    {
        return repdoc_union_root() . '/chairman/programs.json';
    }
}

if (!function_exists('repdoc_union_programs')) {
    function repdoc_union_programs(): array
    {
        $file = repdoc_union_programs_file();
        if (!is_file($file)) return [];

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return [];

        $out = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) continue;
            $id = repdoc_union_safe_name((string) ($row['id'] ?? ''));
            if ($id === '') continue;
            $out[] = [
                'id'      => $id,
                'name'    => repdoc_union_clean((string) ($row['name'] ?? $id), 120),
                'created' => (int) ($row['created'] ?? 0),
            ];
        }
        return $out;
    }
}

if (!function_exists('repdoc_union_programs_save')) {
    function repdoc_union_programs_save(array $programs): bool
    {
        $root = repdoc_union_root() . '/chairman';
        if (!is_dir($root) && !@mkdir($root, 0755, true)) return false;

        $json = json_encode(array_values($programs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) return false;
        return @file_put_contents(repdoc_union_programs_file(), $json . "\n") !== false;
    }
}

if (!function_exists('repdoc_union_program_dir')) {
    function repdoc_union_program_dir(string $id): ?string
    {
        $id = repdoc_union_normalize_path($id);
        if ($id === '' || str_contains($id, '/')) return null;

        $root = repdoc_union_programs_root();
        $realRoot = realpath($root);
        if ($realRoot === false) return null;

        $real = realpath($realRoot . '/' . $id);
        if ($real === false || !is_dir($real)) return null;
        if (!str_starts_with($real, $realRoot . DIRECTORY_SEPARATOR)) return null;
        return $real;
    }
}

if (!function_exists('repdoc_union_program_add')) {
    function repdoc_union_program_add(string $name): array
    {
        $name = repdoc_union_clean($name, 120);
        if ($name === '') return ['ok' => false, 'error' => 'Program name is required.'];

        $root = repdoc_union_programs_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) {
            return ['ok' => false, 'error' => 'Storage folder is not writable.'];
        }

        $base = repdoc_union_safe_name($name);
        if ($base === '') return ['ok' => false, 'error' => 'Program name is not usable.'];

        $id = $base;
        $n = 2;
        while (file_exists($root . '/' . $id) && $n < 1000) {
            $id = $base . '-' . $n;
            $n++;
        }
        if (file_exists($root . '/' . $id) || !@mkdir($root . '/' . $id, 0755)) {
            return ['ok' => false, 'error' => 'Could not create the program folder.'];
        }

        $programs = repdoc_union_programs();
        $programs[] = ['id' => $id, 'name' => $name, 'created' => time()];
        if (!repdoc_union_programs_save($programs)) {
            @rmdir($root . '/' . $id);
            return ['ok' => false, 'error' => 'Could not save the program list.'];
        }
        return ['ok' => true, 'id' => $id, 'name' => $name];
    }
}

if (!function_exists('repdoc_union_program_remove')) {
    function repdoc_union_program_remove(string $id): bool
    {
        $id = repdoc_union_normalize_path($id);
        if ($id === '' || str_contains($id, '/')) return false;

        $programs = repdoc_union_programs();
        $kept = array_values(array_filter($programs, static function (array $program) use ($id): bool {
            return $program['id'] !== $id;
        }));
        if (count($kept) === count($programs)) return false;

        $dir = repdoc_union_program_dir($id);
        if ($dir !== null) repdoc_union_delete_tree($dir);
        return repdoc_union_programs_save($kept);
    }
}

if (!function_exists('repdoc_union_program_files')) {
    function repdoc_union_program_files(string $id): array
    {
        $dir = repdoc_union_program_dir($id);
        if ($dir === null) return [];

        $out = [];
        foreach ((array) @scandir($dir) as $item) {
            if ($item === '.' || $item === '..' || str_starts_with((string) $item, '.')) continue;
            $abs = $dir . DIRECTORY_SEPARATOR . $item;
            if (!is_file($abs)) continue;
            $out[] = [
                'name'  => (string) $item,
                'size'  => (int) filesize($abs),
                'mtime' => (int) @filemtime($abs),
            ];
        }
        usort($out, static function (array $a, array $b): int {
            return strcasecmp($a['name'], $b['name']);
        });
        return $out;
    }
}

if (!function_exists('repdoc_union_human_size')) {
    function repdoc_union_human_size(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1024 * 1024) return number_format($bytes / 1024, 1) . ' KB';
        if ($bytes < 1024 * 1024 * 1024) return number_format($bytes / (1024 * 1024), 1) . ' MB';
        return number_format($bytes / (1024 * 1024 * 1024), 2) . ' GB';
    }
}
