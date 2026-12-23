<?php
declare(strict_types=1);

require_once __DIR__ . '/my_union.php';

if (!function_exists('repdoc_doc_modes')) {
    function repdoc_doc_modes(): array
    {
        return [
            'prottoyon' => [
                'label' => 'Offline Prottoyon',
                'dir'   => 'offline-prottoyon',
                'app'   => 'repdoc-offline-prottoyon',
            ],
            'reports' => [
                'label' => 'Reports And Letters',
                'dir'   => 'reports-letters',
                'app'   => 'repdoc-reports-letters',
            ],
        ];
    }
}

if (!function_exists('repdoc_doc_meta')) {
    function repdoc_doc_meta(string $mode): ?array
    {
        return repdoc_doc_modes()[$mode] ?? null;
    }
}

if (!function_exists('repdoc_doc_root')) {
    function repdoc_doc_root(string $mode): string
    {
        $meta = repdoc_doc_meta($mode);
        return repdoc_union_root() . '/' . ($meta['dir'] ?? 'documents');
    }
}

if (!function_exists('repdoc_doc_records_file')) {
    function repdoc_doc_records_file(string $mode): string
    {
        return repdoc_doc_root($mode) . '/records.json';
    }
}

if (!function_exists('repdoc_doc_templates_file')) {
    function repdoc_doc_templates_file(string $mode): string
    {
        return repdoc_doc_root($mode) . '/templates.json';
    }
}

if (!function_exists('repdoc_doc_drafts_dir')) {
    function repdoc_doc_drafts_dir(string $mode): string
    {
        return repdoc_doc_root($mode) . '/drafts';
    }
}

if (!function_exists('repdoc_doc_draft_file')) {
    function repdoc_doc_draft_file(string $mode, int $userId): string
    {
        return repdoc_doc_drafts_dir($mode) . '/' . $userId . '.json';
    }
}

if (!function_exists('repdoc_doc_empty_data')) {
    function repdoc_doc_empty_data(string $mode): array
    {
        $meta = repdoc_doc_meta($mode);
        return ['app' => (string) ($meta['app'] ?? 'repdoc-documents'), 'version' => 1, 'records' => []];
    }
}

if (!function_exists('repdoc_doc_atomic_write')) {
    function repdoc_doc_atomic_write(string $file, string $contents): bool
    {
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return false;
        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $contents) === false) return false;
        @chmod($tmp, 0644);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }
}

if (!function_exists('repdoc_doc_new_uid')) {
    function repdoc_doc_new_uid(): string
    {
        return 'r' . bin2hex(random_bytes(8));
    }
}

if (!function_exists('repdoc_doc_valid_uid')) {
    function repdoc_doc_valid_uid(string $uid): bool
    {
        return (bool) preg_match('/^[a-z0-9]{6,40}$/', $uid);
    }
}

if (!function_exists('repdoc_doc_clean_text')) {
    function repdoc_doc_clean_text(string $value, int $max = 160): string
    {
        $value = strip_tags($value);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $value = (string) preg_replace('/\s+/u', ' ', $value);
        return trim(mb_substr(trim($value), 0, $max, 'UTF-8'));
    }
}

if (!function_exists('repdoc_doc_clean_template_name')) {
    function repdoc_doc_clean_template_name(string $name): string
    {
        $name = repdoc_doc_clean_text($name, 120);
        $name = trim($name, " \t\n\r\0\x0B.");
        return $name;
    }
}

if (!function_exists('repdoc_doc_title_from_html')) {
    function repdoc_doc_title_from_html(string $html): string
    {
        $html = (string) preg_replace(
            '/<div\b[^>]*\bclass\s*=\s*(?:"[^"]*\bref-line\b[^"]*"|\'[^\']*\bref-line\b[^\']*\')\s*[^>]*>.*?<\/div>/isu',
            ' ',
            $html,
            1
        );
        $text = repdoc_doc_clean_text($html, 80);
        return $text !== '' ? $text : 'Untitled';
    }
}

if (!function_exists('repdoc_doc_sanitize_html')) {
    function repdoc_doc_sanitize_html(string $html): string
    {
        $html = trim($html);
        if ($html === '') return '';
        if (strlen($html) > 900000) $html = substr($html, 0, 900000);

        $previous = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $loaded = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="repdoc-doc-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) return '';

        $root = $doc->getElementById('repdoc-doc-root');
        if (!$root) $root = $doc->documentElement;
        if (!$root) return '';

        $allowed = [
            'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'span', 'div', 'font',
            'table', 'colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
            'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr',
            'small', 'sub', 'sup', 'blockquote',
        ];
        $drop = [
            'script', 'style', 'iframe', 'object', 'embed', 'link', 'meta', 'base',
            'form', 'input', 'button', 'textarea', 'select', 'option', 'optgroup',
            'svg', 'math', 'template', 'img', 'video', 'audio', 'source', 'track', 'canvas',
        ];
        $allowedAttrs = [
            'class', 'style', 'colspan', 'rowspan', 'contenteditable', 'title',
            'align', 'valign', 'width', 'height', 'size', 'color', 'face',
        ];

        $walk = function (DOMNode $node) use (&$walk, $allowed, $drop, $allowedAttrs, $doc): void {
            for ($child = $node->firstChild; $child !== null;) {
                $next = $child->nextSibling;
                if ($child instanceof DOMComment) {
                    $node->removeChild($child);
                    $child = $next;
                    continue;
                }
                if ($child instanceof DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (in_array($tag, $drop, true)) {
                        $node->removeChild($child);
                        $child = $next;
                        continue;
                    }
                    if (!in_array($tag, $allowed, true)) {
                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                        $node->removeChild($child);
                        $child = $next;
                        continue;
                    }

                    for ($i = $child->attributes->length - 1; $i >= 0; $i--) {
                        $attr = $child->attributes->item($i);
                        if (!$attr) continue;
                        $name = strtolower($attr->name);
                        $value = (string) $attr->value;
                        if (str_starts_with($name, 'on') || in_array($name, ['src', 'href', 'xlink:href', 'formaction', 'action', 'srcdoc', 'poster', 'background'], true)) {
                            $child->removeAttribute($attr->name);
                            continue;
                        }
                        if ($name === 'style') {
                            $value = (string) preg_replace('/expression\s*\(|javascript\s*:|vbscript\s*:|behavior\s*:|-moz-binding\s*:|url\s*\(/i', '', $value);
                            $child->setAttribute('style', $value);
                            continue;
                        }
                        if (in_array($name, $allowedAttrs, true) || str_starts_with($name, 'data-') || str_starts_with($name, 'aria-')) {
                            continue;
                        }
                        $child->removeAttribute($attr->name);
                    }
                    $walk($child);
                }
                $child = $next;
            }
        };
        $walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }
}

if (!function_exists('repdoc_doc_normalize_record')) {
    function repdoc_doc_normalize_record(array $row, string $mode): ?array
    {
        $html = isset($row['html']) && is_string($row['html']) ? repdoc_doc_sanitize_html($row['html']) : '';
        if (trim($html) === '') return null;

        $uid = isset($row['uid']) && is_string($row['uid']) ? strtolower($row['uid']) : '';
        if (!repdoc_doc_valid_uid($uid)) $uid = repdoc_doc_new_uid();

        $now = date('c');
        $year = (int) ($row['year'] ?? 0);
        if ($year < 2000 || $year > 2200) $year = (int) date('Y');
        $serial = null;
        if (isset($row['serial']) && $row['serial'] !== '' && $row['serial'] !== null) {
            $serial = (int) $row['serial'];
            if ($serial < 1) $serial = null;
        }

        $type = isset($row['type']) && is_string($row['type']) ? repdoc_doc_clean_text($row['type'], 120) : '';
        $title = isset($row['title']) && is_string($row['title']) ? repdoc_doc_clean_text($row['title'], 120) : '';
        if ($title === '') $title = repdoc_doc_title_from_html($html);

        $created = isset($row['created']) && is_string($row['created']) && $row['created'] !== '' ? $row['created'] : $now;
        $updated = isset($row['updated']) && is_string($row['updated']) && $row['updated'] !== '' ? $row['updated'] : $created;

        $history = [];
        if (isset($row['history']) && is_array($row['history'])) {
            foreach (array_slice($row['history'], -20) as $entry) {
                if (!is_array($entry)) continue;
                $oldHtml = isset($entry['html']) && is_string($entry['html']) ? repdoc_doc_sanitize_html($entry['html']) : '';
                if ($oldHtml === '') continue;
                $history[] = [
                    't'    => isset($entry['t']) && is_string($entry['t']) ? $entry['t'] : $updated,
                    'html' => $oldHtml,
                ];
            }
        }

        return [
            'uid'       => $uid,
            'year'      => $year,
            'serial'    => $serial,
            'type'      => $type,
            'title'     => $title,
            'html'      => $html,
            'created'   => $created,
            'updated'   => $updated,
            'cancelled' => !empty($row['cancelled']),
            'history'   => $history,
        ];
    }
}

if (!function_exists('repdoc_doc_read_records')) {
    function repdoc_doc_read_records(string $mode): array
    {
        $out = repdoc_doc_empty_data($mode);
        $file = repdoc_doc_records_file($mode);
        if (!is_file($file)) return $out;

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return $out;

        if (isset($decoded['app']) && is_string($decoded['app'])) $out['app'] = $decoded['app'];
        if (isset($decoded['version'])) $out['version'] = (int) $decoded['version'];
        $rows = isset($decoded['records']) && is_array($decoded['records']) ? $decoded['records'] : (array_is_list($decoded) ? $decoded : []);
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $record = repdoc_doc_normalize_record($row, $mode);
            if ($record !== null) $out['records'][] = $record;
        }
        return $out;
    }
}

if (!function_exists('repdoc_doc_mutate_records')) {
    function repdoc_doc_mutate_records(string $mode, callable $mutator): array
    {
        if (!repdoc_doc_meta($mode)) return ['ok' => false, 'error' => 'অজানা নথির ধরন।'];
        $dir = repdoc_doc_root($mode);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return ['ok' => false, 'error' => 'স্টোরেজ ফোল্ডারে লেখা যাচ্ছে না।'];
        }
        $lock = @fopen($dir . '/records.lock', 'c');
        $locked = $lock ? @flock($lock, LOCK_EX) : false;
        if ($lock && !$locked) {
            @fclose($lock);
            $lock = null;
        }
        $lockDir = $dir . '/.records.lock.d';
        if (!$locked) {
            $deadline = microtime(true) + 3;
            while (!@mkdir($lockDir, 0755)) {
                if (microtime(true) >= $deadline) {
                    return ['ok' => false, 'error' => 'রেকর্ড ফাইল লক করা যায়নি — আবার চেষ্টা করুন।'];
                }
                usleep(50000);
            }
        }

        try {
            $data = repdoc_doc_read_records($mode);
            $result = $mutator($data);
            if (!is_array($result)) $result = ['ok' => false, 'error' => 'অবৈধ অনুরোধ।'];
            if (!empty($result['changed'])) {
                $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
                if ($json === false) {
                    $result = ['ok' => false, 'error' => 'রেকর্ড তৈরি করা যায়নি।'];
                } elseif (!repdoc_doc_atomic_write(repdoc_doc_records_file($mode), $json . "\n")) {
                    $result = ['ok' => false, 'error' => 'রেকর্ড ফাইলে লেখা যায়নি।'];
                }
            }
            return $result;
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'রেকর্ড হালনাগাদ করা যায়নি।'];
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
            if (!$locked) @rmdir($lockDir);
        }
    }
}

if (!function_exists('repdoc_doc_read_templates')) {
    function repdoc_doc_read_templates(string $mode): array
    {
        $file = repdoc_doc_templates_file($mode);
        if (!is_file($file)) return [];
        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded)) return [];
        $out = [];
        foreach ($decoded as $name => $html) {
            if (!is_string($name) || !is_string($html)) continue;
            $name = repdoc_doc_clean_template_name($name);
            if ($name === '' || trim($html) === '') continue;
            $clean = repdoc_doc_sanitize_html($html);
            if ($clean === '') continue;
            $out[$name] = $clean;
            if (count($out) >= 300) break;
        }
        return $out;
    }
}

if (!function_exists('repdoc_doc_mutate_templates')) {
    function repdoc_doc_mutate_templates(string $mode, callable $mutator): array
    {
        if (!repdoc_doc_meta($mode)) return ['ok' => false, 'error' => 'অজানা নথির ধরন।'];
        $dir = repdoc_doc_root($mode);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return ['ok' => false, 'error' => 'স্টোরেজ ফোল্ডারে লেখা যাচ্ছে না।'];
        }
        $lock = @fopen($dir . '/templates.lock', 'c');
        $locked = $lock ? @flock($lock, LOCK_EX) : false;
        if ($lock && !$locked) {
            @fclose($lock);
            $lock = null;
        }
        $lockDir = $dir . '/.templates.lock.d';
        if (!$locked) {
            $deadline = microtime(true) + 3;
            while (!@mkdir($lockDir, 0755)) {
                if (microtime(true) >= $deadline) {
                    return ['ok' => false, 'error' => 'টেমপ্লেট ফাইল লক করা যায়নি — আবার চেষ্টা করুন।'];
                }
                usleep(50000);
            }
        }

        try {
            $templates = repdoc_doc_read_templates($mode);
            $result = $mutator($templates);
            if (!is_array($result)) $result = ['ok' => false, 'error' => 'অবৈধ অনুরোধ।'];
            if (!empty($result['changed'])) {
                $json = json_encode($templates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
                if ($json === false) {
                    $result = ['ok' => false, 'error' => 'টেমপ্লেট তৈরি করা যায়নি।'];
                } elseif (!repdoc_doc_atomic_write(repdoc_doc_templates_file($mode), $json . "\n")) {
                    $result = ['ok' => false, 'error' => 'টেমপ্লেট ফাইলে লেখা যায়নি।'];
                }
            }
            $result['templates'] = $templates;
            return $result;
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'টেমপ্লেট হালনাগাদ করা যায়নি।'];
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
            if (!$locked) @rmdir($lockDir);
        }
    }
}

if (!function_exists('repdoc_doc_next_serial')) {
    function repdoc_doc_next_serial(array $records, int $year): int
    {
        $max = 0;
        foreach ($records as $record) {
            if ((int) ($record['year'] ?? 0) !== $year) continue;
            if (!isset($record['serial']) || $record['serial'] === null) continue;
            $max = max($max, (int) $record['serial']);
        }
        return $max + 1;
    }
}

if (!function_exists('repdoc_doc_sort_records')) {
    function repdoc_doc_sort_records(array &$records): void
    {
        usort($records, static function (array $a, array $b): int {
            $yearA = (int) ($a['year'] ?? 0);
            $yearB = (int) ($b['year'] ?? 0);
            if ($yearA !== $yearB) return $yearB <=> $yearA;
            $serialA = $a['serial'] !== null ? (int) $a['serial'] : 0;
            $serialB = $b['serial'] !== null ? (int) $b['serial'] : 0;
            if ($serialA !== $serialB) return $serialB <=> $serialA;
            return strcmp((string) ($b['created'] ?? ''), (string) ($a['created'] ?? ''));
        });
    }
}

if (!function_exists('repdoc_doc_public_record')) {
    function repdoc_doc_public_record(array $record, bool $withHtml = false): array
    {
        $out = [
            'uid'       => (string) ($record['uid'] ?? ''),
            'year'      => (int) ($record['year'] ?? 0),
            'serial'    => $record['serial'] !== null ? (int) $record['serial'] : null,
            'type'      => (string) ($record['type'] ?? ''),
            'title'     => (string) ($record['title'] ?? ''),
            'created'   => (string) ($record['created'] ?? ''),
            'updated'   => (string) ($record['updated'] ?? ''),
            'cancelled' => !empty($record['cancelled']),
        ];
        if ($withHtml) $out['html'] = (string) ($record['html'] ?? '');
        return $out;
    }
}

if (!function_exists('repdoc_doc_merge_records')) {
    function repdoc_doc_merge_records(array &$data, $incoming, string $mode): array
    {
        $rows = $incoming;
        if (is_array($incoming) && isset($incoming['records']) && is_array($incoming['records'])) {
            $rows = $incoming['records'];
        }
        if (!is_array($rows)) return ['add' => 0, 'upd' => 0, 'skipped' => 0];

        $add = 0;
        $upd = 0;
        $skipped = 0;
        $seen = 0;
        foreach ($rows as $row) {
            if (++$seen > 2000) break;
            if (!is_array($row)) { $skipped++; continue; }
            $record = repdoc_doc_normalize_record($row, $mode);
            if ($record === null) { $skipped++; continue; }
            $record['html'] = repdoc_doc_sanitize_html($record['html']);
            if ($record['html'] === '') { $skipped++; continue; }

            $found = null;
            foreach ($data['records'] as $i => $existing) {
                if (($existing['uid'] ?? '') === $record['uid']) { $found = $i; break; }
            }
            if ($found === null) {
                $data['records'][] = $record;
                $add++;
                continue;
            }
            if (strcmp($record['updated'], (string) ($data['records'][$found]['updated'] ?? '')) <= 0) {
                $skipped++;
                continue;
            }
            $old = $data['records'][$found];
            $history = $old['history'] ?? [];
            $history[] = ['t' => (string) ($old['updated'] ?? ''), 'html' => (string) ($old['html'] ?? '')];
            $record['history'] = array_slice(array_merge($history, $record['history']), -20);
            $data['records'][$found] = $record;
            $upd++;
        }
        return ['add' => $add, 'upd' => $upd, 'skipped' => $skipped];
    }
}

if (!function_exists('repdoc_doc_draft_get')) {
    function repdoc_doc_draft_get(string $mode, int $userId): ?array
    {
        $file = repdoc_doc_draft_file($mode, $userId);
        if (!is_file($file)) return null;
        $decoded = json_decode((string) @file_get_contents($file), true);
        if (!is_array($decoded) || !isset($decoded['html']) || !is_string($decoded['html'])) return null;
        $cur = isset($decoded['cur']) && is_string($decoded['cur']) && repdoc_doc_valid_uid($decoded['cur']) ? $decoded['cur'] : null;
        return [
            'html'    => repdoc_doc_sanitize_html($decoded['html']),
            'cur'     => $cur,
            'updated' => isset($decoded['updated']) && is_string($decoded['updated']) ? $decoded['updated'] : '',
        ];
    }
}

if (!function_exists('repdoc_doc_draft_save')) {
    function repdoc_doc_draft_save(string $mode, int $userId, string $html, ?string $cur): bool
    {
        if (!repdoc_doc_meta($mode) || $userId < 1) return false;
        $data = [
            'html'    => $html,
            'cur'     => $cur !== null && repdoc_doc_valid_uid($cur) ? $cur : null,
            'updated' => date('c'),
        ];
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) return false;
        return repdoc_doc_atomic_write(repdoc_doc_draft_file($mode, $userId), $json . "\n");
    }
}

if (!function_exists('repdoc_doc_draft_clear')) {
    function repdoc_doc_draft_clear(string $mode, int $userId): bool
    {
        $file = repdoc_doc_draft_file($mode, $userId);
        return !is_file($file) || @unlink($file);
    }
}

if (!function_exists('repdoc_doc_bangla_number')) {
    function repdoc_doc_bangla_number(int $number): string
    {
        $digits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $out = '';
        foreach (str_split((string) $number) as $digit) {
            $out .= $digits[(int) $digit] ?? $digit;
        }
        return $out;
    }
}

if (!function_exists('repdoc_doc_set_serial')) {
    function repdoc_doc_set_serial(string $html, int $serial): string
    {
        $value = repdoc_doc_bangla_number($serial);
        $pattern = '/(<[a-zA-Z0-9]+\b[^>]*\bclass\s*=\s*(?:"[^"]*\bsr-no\b[^"]*"|\'[^\']*\bsr-no\b[^\']*\')[^>]*>)(.*?)(<\/[a-zA-Z0-9]+>)/isu';
        $updated = preg_replace($pattern, '${1}' . $value . '${3}', $html, 1);
        return is_string($updated) ? $updated : $html;
    }
}

if (!function_exists('repdoc_doc_find_record')) {
    function repdoc_doc_find_record(array $records, string $uid): ?int
    {
        foreach ($records as $index => $record) {
            if (($record['uid'] ?? '') === $uid) return (int) $index;
        }
        return null;
    }
}

if (!function_exists('repdoc_doc_search_records')) {
    function repdoc_doc_search_records(array $records, string $query): array
    {
        $query = mb_strtolower(trim($query), 'UTF-8');
        if ($query === '') return $records;
        return array_values(array_filter($records, static function (array $record) use ($query): bool {
            $haystack = mb_strtolower(implode(' ', [
                (string) ($record['title'] ?? ''),
                (string) ($record['type'] ?? ''),
                (string) ($record['year'] ?? ''),
                $record['serial'] !== null ? (string) $record['serial'] : '',
                (string) ($record['serial'] ?? ''),
            ]), 'UTF-8');
            return mb_strpos($haystack, $query) !== false;
        }));
    }
}
