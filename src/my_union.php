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

if (!function_exists('repdoc_union_upload_max_bytes')) {
    /** Per-file size cap for My Union uploads (20 MB). */
    function repdoc_union_upload_max_bytes(): int
    {
        return 20 * 1024 * 1024;
    }
}

if (!function_exists('repdoc_union_ext_allowed')) {
    /**
     * Allowlist for My Union uploads: images, PDF, office documents, zip
     * and plain text. Everything else — scripts, executables, svg, html —
     * is refused. (Replaces the old php/py/bin-only blocklist.)
     */
    function repdoc_union_ext_allowed(string $name): bool
    {
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'txt'], true);
    }
}

if (!function_exists('repdoc_union_mime_ok')) {
    /**
     * Content check for the types whose risk is in the bytes, not the name:
     * images and PDF must really be what their extension claims. Office
     * documents, zip and txt pass on the extension allowlist alone (their
     * finfo types are ambiguous). When finfo is unavailable the allowlist
     * still applies and the file is let through.
     */
    function repdoc_union_mime_ok(string $name, string $tmp): bool
    {
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $expect = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'pdf'         => 'application/pdf',
            default       => null,
        };
        if ($expect === null || $tmp === '' || !is_file($tmp) || !class_exists('finfo')) {
            return true;
        }
        try {
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        } catch (Throwable $e) {
            return true;
        }
        return $mime === $expect;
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
            if ((int) ($incoming['size'][$i] ?? 0) > repdoc_union_upload_max_bytes()) {
                $out['too_big'] = true;
                continue;
            }
            $tmp = (string) ($incoming['tmp_name'][$i] ?? '');
            if (!repdoc_union_ext_allowed($safe) || !repdoc_union_mime_ok($safe, $tmp)) {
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
            $parts[] = repdoc_union_bn_digits((string) $result['saved']) . 'টি ফাইল আপলোড হয়েছে';
        }
        if ($result['blocked'] !== []) {
            $parts[] = 'এই ধরনের ফাইল অনুমোদিত নয়: ' . implode(', ', $result['blocked']);
        }
        if ($result['too_big']) {
            $parts[] = 'ফাইল খুব বড় (প্রতিটি সর্বোচ্চ ২০ MB; সার্ভারের সীমা ' . ini_get('upload_max_filesize') . ')';
        }
        if ($result['failed'] > 0) {
            $parts[] = repdoc_union_bn_digits((string) $result['failed']) . 'টি ব্যর্থ হয়েছে';
        }
        if ($parts === []) $parts[] = 'কোনো ফাইল বাছাই করা হয়নি';

        $problem = $result['blocked'] !== [] || $result['failed'] > 0 || $result['too_big'];
        $type = $result['saved'] === 0 && $problem ? 'error' : ($problem ? 'warn' : 'ok');
        return ['type' => $type, 'message' => implode(' · ', $parts) . '।'];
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
    function repdoc_union_programs(bool $raw = false): array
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

        // Dedupe by display name: the same program was sometimes added
        // twice (two rows, two folders), which made it appear twice in
        // every program list. Keep one row per name — the folder that
        // actually holds files wins, so no program's files are hidden.
        // Internal save paths pass $raw = true so stored rows are
        // never dropped as a side effect of saving.
        if ($raw) return $out;
        $byName = [];
        foreach ($out as $i => $program) {
            $key = mb_strtolower($program['name']);
            if (!isset($byName[$key])) {
                $byName[$key] = $i;
                continue;
            }
            $kept = $out[$byName[$key]];
            $keptFiles = count(repdoc_union_program_files($kept['id']));
            $thisFiles = count(repdoc_union_program_files($program['id']));
            if ($thisFiles > $keptFiles
                || ($thisFiles === $keptFiles && $program['created'] < $kept['created'])) {
                $byName[$key] = $i;
            }
        }
        if (count($byName) !== count($out)) {
            $keep = array_flip(array_values($byName));
            $out = array_values(array_filter($out, static fn(array $p, int $i): bool => isset($keep[$i]), ARRAY_FILTER_USE_BOTH));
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
        if ($name === '') return ['ok' => false, 'error' => 'প্রোগ্রামের নাম লিখুন।'];

        // Same name already registered: reuse it instead of creating a
        // duplicate program (the cause of double listings).
        foreach (repdoc_union_programs() as $existing) {
            if (mb_strtolower($existing['name']) === mb_strtolower($name)) {
                return ['ok' => true, 'id' => $existing['id'], 'name' => $existing['name']];
            }
        }

        $root = repdoc_union_programs_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) {
            return ['ok' => false, 'error' => 'স্টোরেজ ফোল্ডারে লেখা যাচ্ছে না।'];
        }

        $base = repdoc_union_safe_name($name);
        if ($base === '') return ['ok' => false, 'error' => 'এই প্রোগ্রামের নাম ব্যবহার করা যাচ্ছে না — অন্য নাম দিন।'];

        $id = $base;
        $n = 2;
        while (file_exists($root . '/' . $id) && $n < 1000) {
            $id = $base . '-' . $n;
            $n++;
        }
        if (file_exists($root . '/' . $id) || !@mkdir($root . '/' . $id, 0755)) {
            return ['ok' => false, 'error' => 'প্রোগ্রামের ফোল্ডার তৈরি করা যায়নি।'];
        }

        $programs = repdoc_union_programs(true);
        $programs[] = ['id' => $id, 'name' => $name, 'created' => time()];
        if (!repdoc_union_programs_save($programs)) {
            @rmdir($root . '/' . $id);
            return ['ok' => false, 'error' => 'প্রোগ্রামের তালিকা সেভ করা যায়নি।'];
        }
        return ['ok' => true, 'id' => $id, 'name' => $name];
    }
}

if (!function_exists('repdoc_union_program_remove')) {
    function repdoc_union_program_remove(string $id): bool
    {
        $id = repdoc_union_normalize_path($id);
        if ($id === '' || str_contains($id, '/')) return false;

        $programs = repdoc_union_programs(true);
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

if (!function_exists('repdoc_union_done')) {
    function repdoc_union_done(string $type, string $message, string $url, string $field = ''): never
    {
        if (admin_live_request()) {
            $payload = [
                'ok'      => $type !== 'error',
                'message' => $message,
                'refresh' => true,
                'url'     => $url,
            ];
            if ($field !== '' && $type === 'error') $payload['field'] = $field;
            admin_live_json($payload);
        }
        flash_set($type, $message);
        redirect($url);
    }
}

if (!function_exists('repdoc_union_bn_digits')) {
    function repdoc_union_bn_digits(string $value): string
    {
        return strtr($value, [
            '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
            '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
        ]);
    }
}

if (!function_exists('repdoc_union_grampolice_defaults')) {
    function repdoc_union_grampolice_defaults(): array
    {
        return [
            ['id' => 'gp-1',  'name' => 'শ্রীঃ নরেশ চন্দ্র দাস',  'designation' => 'দফাদার',     'union' => 'বালুয়া', 'nid' => '১০১৯৫১০৪২৩৬৭২', 'phone' => '০১৭৯৬৩৮৯০১৫', 'remark' => ''],
            ['id' => 'gp-2',  'name' => 'শ্রীঃ গোপাল চন্দ্র দাস',  'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '১০১৯৫১০৪২৯৩৮৩', 'phone' => '০১৭৭৬৯২৩৮৮৩', 'remark' => ''],
            ['id' => 'gp-3',  'name' => 'মোছাঃ আবেদা বেগম',        'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '১০১৯৫১০৪২৮৯৪৯', 'phone' => '০১৭২৯-৪০৫১৯২', 'remark' => ''],
            ['id' => 'gp-4',  'name' => 'শ্রীঃ সুভাষ দাস',           'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '১০১৯৫১০৪২৮০৫৭', 'phone' => '০১৭৬৪-৫৬৮০৭১', 'remark' => ''],
            ['id' => 'gp-5',  'name' => 'শ্রীঃ নির্মল রবিদাস',      'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '৫০৯৭২৮৩২৭৮',   'phone' => '০১৭১৯-০৯৪৩২৬', 'remark' => ''],
            ['id' => 'gp-6',  'name' => 'শ্রীঃ নয়ন চন্দ্র দাস',     'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '২৩৯১০২৬৬৮৫',   'phone' => '০১৭৩৮১৩৫৭২৮', 'remark' => ''],
            ['id' => 'gp-7',  'name' => 'শ্রীঃ বিমল চন্দ্র দাস',    'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '৩৭৫৯৯১১৫৪৮',   'phone' => '০১৮০৬-১৬০৮১০', 'remark' => ''],
            ['id' => 'gp-8',  'name' => 'শ্রীঃ মহনলাল দাস',         'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '১০১৯৫১০৪২৮০১১', 'phone' => '০১৭৯৯০২৬৮৪৮', 'remark' => ''],
            ['id' => 'gp-9',  'name' => 'শ্রীমতিঃ লক্ষ্মী রানী',     'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => '৫৫২০৮০৫৪৫৭',   'phone' => '০১৩০৮-১৭৩৫৩৩', 'remark' => ''],
            ['id' => 'gp-10', 'name' => 'মৃতঃ মোঃ ছোলেমান আলী',    'designation' => 'মহল্লাদার', 'union' => 'বালুয়া', 'nid' => 'নাই',            'phone' => 'নাই',            'remark' => ''],
        ];
    }
}

if (!function_exists('repdoc_union_grampolice_file')) {
    function repdoc_union_grampolice_file(): string
    {
        return repdoc_union_root() . '/grampolice.json';
    }
}

if (!function_exists('repdoc_union_grampolice_all')) {
    function repdoc_union_grampolice_all(): array
    {
        $file = repdoc_union_grampolice_file();
        if (!is_file($file)) return repdoc_union_grampolice_defaults();

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return repdoc_union_grampolice_defaults();

        $out = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) continue;
            $id = repdoc_union_safe_name((string) ($row['id'] ?? ''));
            if ($id === '') continue;
            $out[] = [
                'id'          => $id,
                'name'        => repdoc_union_clean((string) ($row['name'] ?? ''), 160),
                'designation' => repdoc_union_clean((string) ($row['designation'] ?? ''), 80),
                'union'       => repdoc_union_clean((string) ($row['union'] ?? ''), 80),
                'nid'         => repdoc_union_clean((string) ($row['nid'] ?? ''), 60),
                'phone'       => repdoc_union_clean((string) ($row['phone'] ?? ''), 60),
                'remark'      => repdoc_union_clean((string) ($row['remark'] ?? ''), 200),
            ];
        }
        return $out;
    }
}

if (!function_exists('repdoc_union_grampolice_save')) {
    function repdoc_union_grampolice_save(array $rows): bool
    {
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) return false;

        $json = json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) return false;
        return @file_put_contents(repdoc_union_grampolice_file(), $json . "\n") !== false;
    }
}

if (!function_exists('repdoc_union_grampolice_upsert')) {
    function repdoc_union_grampolice_upsert(string $id, array $input): array
    {
        $name = repdoc_union_clean((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'নাম লিখুন।'];

        $data = [
            'name'        => $name,
            'designation' => repdoc_union_clean((string) ($input['designation'] ?? ''), 80),
            'union'       => repdoc_union_clean((string) ($input['union'] ?? ''), 80),
            'nid'         => repdoc_union_clean((string) ($input['nid'] ?? ''), 60),
            'phone'       => repdoc_union_clean((string) ($input['phone'] ?? ''), 60),
            'remark'      => repdoc_union_clean((string) ($input['remark'] ?? ''), 200),
        ];

        $id = repdoc_union_safe_name($id);
        $rows = repdoc_union_grampolice_all();

        if ($id !== '') {
            foreach ($rows as $i => $row) {
                if ($row['id'] !== $id) continue;
                $rows[$i] = ['id' => $id] + $data;
                if (!repdoc_union_grampolice_save($rows)) {
                    return ['ok' => false, 'error' => 'সেভ করা যায়নি — স্টোরেজে লেখা যাচ্ছে না।'];
                }
                return ['ok' => true, 'id' => $id];
            }
            return ['ok' => false, 'error' => 'রেকর্ডটি পাওয়া যায়নি।'];
        }

        $id = 'gp-' . bin2hex(random_bytes(4));
        $rows[] = ['id' => $id] + $data;
        if (!repdoc_union_grampolice_save($rows)) {
            return ['ok' => false, 'error' => 'সেভ করা যায়নি — স্টোরেজে লেখা যাচ্ছে না।'];
        }
        return ['ok' => true, 'id' => $id];
    }
}

if (!function_exists('repdoc_union_grampolice_remove')) {
    function repdoc_union_grampolice_remove(string $id): bool
    {
        $id = repdoc_union_safe_name($id);
        if ($id === '') return false;

        $rows = repdoc_union_grampolice_all();
        $kept = array_values(array_filter($rows, static function (array $row) use ($id): bool {
            return $row['id'] !== $id;
        }));
        if (count($kept) === count($rows)) return false;
        return repdoc_union_grampolice_save($kept);
    }
}

if (!function_exists('repdoc_union_members_defaults')) {
    function repdoc_union_members_defaults(): array
    {
        return [
            ['id' => 'mp-1',  'name' => 'মোছাঃ মেনেকা বেগম কাজল',   'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '১,২,৩', 'phone' => '০১৭৮১৮৮১২৮৪', 'address' => 'গ্রামঃ কর্নিপাড়া, ডাকঘর: বালুয়াহাট, উপজেলা: সোনাতলা, জেলা: বগুড়া', 'remark' => ''],
            ['id' => 'mp-2',  'name' => 'মোছাঃ শিউলী বেগম',           'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '৪,৫,৬', 'phone' => '০১৭৬৫৫১১৯৮০', 'address' => 'গ্রামঃ উত্তর আটকড়িয়া, ডাকঘর: বালুয়াহাট, উপজেলা: সোনাতলা, জেলা: বগুড়া।', 'remark' => ''],
            ['id' => 'mp-3',  'name' => 'মোছাঃ তাসলিমা বেগম',         'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '৭,৮,৯', 'phone' => '০১৭৬৮৬২৪০৪৪', 'address' => 'গ্রামঃ নগরপাড়া, ডাকঘর: বালুয়াহাট, উপজেলা: সোনাতলা, জেলা: বগুড়া', 'remark' => ''],
            ['id' => 'mp-4',  'name' => 'মোঃ মোস্তাফিজার রহমান',      'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০২',    'phone' => '০১৭২৫৫৬৯৪৮২', 'address' => 'গ্রামঃ কর্নিপাড়া, ডাকঘরঃ বালুয়াহাট, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া', 'remark' => ''],
            ['id' => 'mp-5',  'name' => 'মোঃ আব্দুর রশিদ',            'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০৩',    'phone' => '০১৭৫১৪৯১০৮০', 'address' => 'গ্রামঃ গবারপাড়া, ডাকঘরঃ বালুয়াহাট, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া', 'remark' => ''],
            ['id' => 'mp-6',  'name' => 'মোঃ আপেল মাহমুদ',            'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০৪',    'phone' => '০১৭৩৪৩৬৮৬৫৭', 'address' => 'গ্রামঃ উত্তর আটকড়িয়া, ডাকঘরঃ বালুয়াহাট, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া', 'remark' => ''],
            ['id' => 'mp-7',  'name' => 'মোঃ জুয়েল আহম্মেদ',          'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০৫',    'phone' => '০১৭১৪৯৭৯১৪০', 'address' => 'গ্রামঃ দক্ষিন আটকড়িয়া, ডাকঘরঃ বালুয়াহাট, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া', 'remark' => ''],
            ['id' => 'mp-8',  'name' => 'মোঃ শাহীন আলম',              'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০৭',    'phone' => '০১৭১০৭৮৬৭৪০', 'address' => 'গ্রামঃ রশিদপুর, ডাকঘরঃ বালুয়াহাট, উপজেলাঃ সোনাতলা, জেলাঃ বগুড়া', 'remark' => ''],
            ['id' => 'mp-9',  'name' => 'মোঃ আশাদুজ্জামান সোহেল',     'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০৮',    'phone' => '০১৭১৩৬৪২৮১০', 'address' => 'গ্রামঃ ধর্মকুল, ডাকঘর: বালুয়াহাট, উপজেলা: সোনাতলা, জেলা: বগুড়া', 'remark' => ''],
            ['id' => 'mp-10', 'name' => 'মোঃ তরিকুল ইসলাম',           'designation' => 'ইউনিয়ন পরিষদের মেম্বার', 'ward' => '০৯',    'phone' => '০১৭৯০৫৬৩৩২৪', 'address' => 'গ্রামঃ বড় বালুয়া, ডাকঘর: বালুয়াহাট, উপজেলা: সোনাতলা, জেলাঃ বগুড়া', 'remark' => ''],
        ];
    }
}

if (!function_exists('repdoc_union_members_file')) {
    function repdoc_union_members_file(): string
    {
        return repdoc_union_root() . '/members.json';
    }
}

if (!function_exists('repdoc_union_members_all')) {
    function repdoc_union_members_all(): array
    {
        $file = repdoc_union_members_file();
        if (!is_file($file)) return repdoc_union_members_defaults();

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return repdoc_union_members_defaults();

        $out = [];
        foreach ($decoded as $row) {
            if (!is_array($row)) continue;
            $id = repdoc_union_safe_name((string) ($row['id'] ?? ''));
            if ($id === '') continue;
            $out[] = [
                'id'          => $id,
                'name'        => repdoc_union_clean((string) ($row['name'] ?? ''), 160),
                'designation' => repdoc_union_clean((string) ($row['designation'] ?? ''), 120),
                'ward'        => repdoc_union_clean((string) ($row['ward'] ?? ''), 40),
                'phone'       => repdoc_union_clean((string) ($row['phone'] ?? ''), 60),
                'address'     => repdoc_union_clean((string) ($row['address'] ?? ''), 300),
                'remark'      => repdoc_union_clean((string) ($row['remark'] ?? ''), 200),
            ];
        }
        return $out;
    }
}

if (!function_exists('repdoc_union_members_save')) {
    function repdoc_union_members_save(array $rows): bool
    {
        $root = repdoc_union_root();
        if (!is_dir($root) && !@mkdir($root, 0755, true)) return false;

        $json = json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) return false;
        return @file_put_contents(repdoc_union_members_file(), $json . "\n") !== false;
    }
}

if (!function_exists('repdoc_union_members_upsert')) {
    function repdoc_union_members_upsert(string $id, array $input): array
    {
        $name = repdoc_union_clean((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'নাম লিখুন।'];

        $data = [
            'name'        => $name,
            'designation' => repdoc_union_clean((string) ($input['designation'] ?? ''), 120),
            'ward'        => repdoc_union_clean((string) ($input['ward'] ?? ''), 40),
            'phone'       => repdoc_union_clean((string) ($input['phone'] ?? ''), 60),
            'address'     => repdoc_union_clean((string) ($input['address'] ?? ''), 300),
            'remark'      => repdoc_union_clean((string) ($input['remark'] ?? ''), 200),
        ];

        $id = repdoc_union_safe_name($id);
        $rows = repdoc_union_members_all();

        if ($id !== '') {
            foreach ($rows as $i => $row) {
                if ($row['id'] !== $id) continue;
                $rows[$i] = ['id' => $id] + $data;
                if (!repdoc_union_members_save($rows)) {
                    return ['ok' => false, 'error' => 'সেভ করা যায়নি — স্টোরেজে লেখা যাচ্ছে না।'];
                }
                return ['ok' => true, 'id' => $id];
            }
            return ['ok' => false, 'error' => 'রেকর্ডটি পাওয়া যায়নি।'];
        }

        $id = 'mp-' . bin2hex(random_bytes(4));
        $rows[] = ['id' => $id] + $data;
        if (!repdoc_union_members_save($rows)) {
            return ['ok' => false, 'error' => 'সেভ করা যায়নি — স্টোরেজে লেখা যাচ্ছে না।'];
        }
        return ['ok' => true, 'id' => $id];
    }
}

if (!function_exists('repdoc_union_members_remove')) {
    function repdoc_union_members_remove(string $id): bool
    {
        $id = repdoc_union_safe_name($id);
        if ($id === '') return false;

        $rows = repdoc_union_members_all();
        $kept = array_values(array_filter($rows, static function (array $row) use ($id): bool {
            return $row['id'] !== $id;
        }));
        if (count($kept) === count($rows)) return false;
        return repdoc_union_members_save($kept);
    }
}

if (!function_exists('muf_icon')) {
function muf_icon(string $name, string $class = 'muf-svg'): string
{
    $icons = [
        'folder'      => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'folder-plus' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><line x1="12" y1="11" x2="12" y2="17"/><line x1="9" y1="14" x2="15" y2="14"/>',
        'file'        => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'grid'        => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'list'        => '<line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1.2" fill="currentColor" stroke="none"/><circle cx="4.5" cy="12" r="1.2" fill="currentColor" stroke="none"/><circle cx="4.5" cy="18" r="1.2" fill="currentColor" stroke="none"/>',
        'plus'        => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'cloud'       => '<path d="M16 16l-4-4-4 4"/><path d="M12 12v9"/><path d="M20.4 17.5A5 5 0 0 0 18 8.2 7 7 0 0 0 4.3 10.5 4 4 0 0 0 5 18.5h1"/>',
        'calendar'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'home'        => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        'chevron'     => '<polyline points="9 6 15 12 9 18"/>',
        'external'    => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'dots'        => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'trash'       => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'move'        => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9.5 13 12 10.5 14.5 13"/><line x1="12" y1="10.5" x2="12" y2="17"/>',
        'download'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'check'       => '<circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/>',
        'arrow'       => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="13 6 19 12 13 18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
        'save' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
        'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.6 2.6a2 2 0 0 1-.5 2.1L8 9.6a16 16 0 0 0 6.4 6.4l1.2-1.2a2 2 0 0 1 2.1-.5c.8.3 1.7.5 2.6.6a2 2 0 0 1 1.7 2z"/>',
        'id' => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="11" r="2.2"/><path d="M4.5 17c.6-1.8 2-2.6 3.5-2.6s2.9.8 3.5 2.6"/><line x1="14" y1="9" x2="19" y2="9"/><line x1="14" y1="13" x2="19" y2="13"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ];
    if (!isset($icons[$name])) return '';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true">' . $icons[$name] . '</svg>';
}
}
