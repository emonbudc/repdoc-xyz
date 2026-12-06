<?php
declare(strict_types=1);

/**
 * Repdoc — template catalogue data layer.
 *
 * Single source of truth for the six downloadable template formats, their
 * files, descriptions, slugs and canonical URLs. Used by the public listing
 * pages, the per-template landing pages, the sitemap and the SEO audit.
 *
 * Descriptions resolve in this order: admin database row → bundled
 * officefiles/descriptions.json → format note. Every published file therefore
 * has indexable copy without waiting for an admin edit.
 */

require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/filemeta.php';

if (!function_exists('repdoc_template_formats')) {
    /** @return array<string,array<string,mixed>> */
    function repdoc_template_formats(): array
    {
        return [
            'word' => [
                'label' => 'MS Word',
                'full'  => 'Microsoft Word',
                'hub'   => 'officefiles',
                'group' => 'office',
                'brand' => '#2B579A',
                'soft'  => '#EEF3FB',
                'exts'  => ['doc', 'docx', 'rtf', 'odt', 'zip'],
                'mime'  => [
                    'doc'  => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'rtf'  => 'application/rtf',
                    'odt'  => 'application/vnd.oasis.opendocument.text',
                    'zip'  => 'application/zip',
                ],
                'note'  => 'চিঠি, আবেদন, নোটিশ ও অফিসের দৈনন্দিন কাজের জন্য রেডি Microsoft Word টেমপ্লেট — নাম, ঠিকানা ও তারিখ বদলে সরাসরি ব্যবহার করুন।',
            ],
            'excel' => [
                'label' => 'MS Excel',
                'full'  => 'Microsoft Excel',
                'hub'   => 'officefiles',
                'group' => 'office',
                'brand' => '#217346',
                'soft'  => '#EDF6F1',
                'exts'  => ['xls', 'xlsx', 'csv', 'zip'],
                'mime'  => [
                    'xls'  => 'application/vnd.ms-excel',
                    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'csv'  => 'text/csv',
                    'zip'  => 'application/zip',
                ],
                'note'  => 'হিসাব, তালিকা, বাজেট ও রিপোর্টের জন্য ফর্মুলা-সহ Microsoft Excel স্প্রেডশিট — নিজের ডেটা বসিয়ে সাথে সাথে ব্যবহারযোগ্য।',
            ],
            'ppt' => [
                'label' => 'PowerPoint',
                'full'  => 'Microsoft PowerPoint',
                'hub'   => 'officefiles',
                'group' => 'office',
                'brand' => '#C43E1C',
                'soft'  => '#FBEEE9',
                'exts'  => ['ppt', 'pptx', 'zip'],
                'mime'  => [
                    'ppt'  => 'application/vnd.ms-powerpoint',
                    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    'zip'  => 'application/zip',
                ],
                'note'  => 'মিটিং, প্রেজেন্টেশন ও অফিসিয়াল প্রেজেন্টেশনের জন্য প্রস্তুত Microsoft PowerPoint স্লাইড — নিজের তথ্য বসিয়ে ব্যবহার করুন।',
            ],
            'psd' => [
                'label' => 'PSD Files',
                'full'  => 'Adobe Photoshop',
                'hub'   => 'offlinefiles',
                'group' => 'psd',
                'brand' => '#1D4ED8',
                'soft'  => '#E9EFFD',
                'exts'  => ['psd', 'psb', 'zip'],
                'mime'  => [
                    'psd' => 'image/vnd.adobe.photoshop',
                    'psb' => 'image/vnd.adobe.photoshop',
                    'zip' => 'application/zip',
                ],
                'note'  => 'লেয়ার-ভিত্তিক Adobe Photoshop টেমপ্লেট — পোস্টার, ব্যানার ও প্রোফাইল কভার নিজের মতো এডিট করার জন্য সম্পূর্ণ রেডি।',
            ],
            'ai' => [
                'label' => 'AI Files',
                'full'  => 'Adobe Illustrator',
                'hub'   => 'offlinefiles',
                'group' => 'ai',
                'brand' => '#B45309',
                'soft'  => '#FDF3E3',
                'exts'  => ['ai', 'eps', 'zip'],
                'mime'  => [
                    'ai'  => 'application/postscript',
                    'eps' => 'application/postscript',
                    'zip' => 'application/zip',
                ],
                'note'  => 'ভেক্টর Adobe Illustrator ফাইল — লোগো, লেটারহেড ও প্রিন্ট-রেডি ডিজাইন, যেকোনো সাইজে স্কেল করা যায়।',
            ],
            'plp' => [
                'label' => 'PLP Files',
                'full'  => 'PixelLab',
                'hub'   => 'offlinefiles',
                'group' => 'plp',
                'brand' => '#7C3AED',
                'soft'  => '#F2EEFD',
                'exts'  => ['plp', 'zip'],
                'mime'  => [
                    'plp' => 'application/octet-stream',
                    'zip' => 'application/zip',
                ],
                'note'  => 'মোবাইলে PixelLab দিয়ে খোলা ও এডিট করার জন্য প্রস্তুত PLP প্রজেক্ট ফাইল — টেক্সট, ছবি ও কালার বদলে ব্যবহার করুন।',
            ],
        ];
    }
}

if (!function_exists('repdoc_template_groups')) {
    /** @return array<string,array{label:string,sub:string}> */
    function repdoc_template_groups(): array
    {
        return [
            'office' => ['label' => 'MS Office', 'sub' => 'Word, Excel, PowerPoint'],
            'psd'    => ['label' => 'PSD Files', 'sub' => 'Photoshop Design'],
            'ai'     => ['label' => 'AI Files',  'sub' => 'Illustrator Vector'],
            'plp'    => ['label' => 'PLP Files', 'sub' => 'Poster / Flex Design'],
        ];
    }
}

if (!function_exists('repdoc_template_title')) {
    /** Human-readable title from a filename (keeps Bengali stems intact). */
    function repdoc_template_title(string $name): string
    {
        $stem = (string) pathinfo($name, PATHINFO_FILENAME);
        $stem = str_replace(['-', '_'], ' ', $stem);
        $stem = (string) preg_replace('/\s+/u', ' ', trim($stem));
        if ($stem !== '' && preg_match('/^[\x20-\x7E]+$/', $stem)) {
            $words = explode(' ', $stem);
            foreach ($words as $i => $word) {
                if ($word !== '' && !preg_match('/^[A-Z0-9]{2,}$/', $word)) {
                    $words[$i] = mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');
                }
            }
            $stem = implode(' ', $words);
        }
        return $stem !== '' ? $stem : $name;
    }
}

if (!function_exists('repdoc_template_bundled_descriptions')) {
    /** @return array<string,string> keyed by "type:filename". */
    function repdoc_template_bundled_descriptions(): array
    {
        static $cache = null;
        if (is_array($cache)) return $cache;

        $cache = [];
        $path = REPDOC_ROOT . DIRECTORY_SEPARATOR . 'officefiles' . DIRECTORY_SEPARATOR . 'descriptions.json';
        if (!is_file($path)) return $cache;

        $raw = @file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                $text = trim((string) $value);
                if ($text !== '') $cache[(string) $key] = $text;
            }
        }
        return $cache;
    }
}

if (!function_exists('repdoc_template_description')) {
    /** Best available description for one published file. */
    function repdoc_template_description(string $type, string $name): string
    {
        $type = strtolower(trim($type));
        $name = trim($name);
        $key = $type . ':' . $name;

        if (function_exists('repdoc_file_descriptions_all')) {
            $rows = repdoc_file_descriptions_all();
            $custom = trim((string) ($rows[$key] ?? ''));
            if ($custom !== '') return $custom;
        }

        $bundled = repdoc_template_bundled_descriptions();
        $packaged = trim((string) ($bundled[$key] ?? ''));
        if ($packaged !== '') return $packaged;

        $formats = repdoc_template_formats();
        return (string) ($formats[$type]['note'] ?? '');
    }
}

if (!function_exists('repdoc_template_mime')) {
    function repdoc_template_mime(string $type, string $ext): string
    {
        $formats = repdoc_template_formats();
        return (string) ($formats[strtolower($type)]['mime'][strtolower($ext)] ?? 'application/octet-stream');
    }
}

if (!function_exists('repdoc_template_base_slug')) {
    /** ASCII slug from a filename; non-ASCII stems get a stable short hash. */
    function repdoc_template_base_slug(string $type, string $name): string
    {
        $stem = (string) pathinfo($name, PATHINFO_FILENAME);
        $slug = strtolower($stem);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'tpl-' . substr(sha1(strtolower(trim($type)) . ':' . trim($name)), 0, 10);
        }
        return $slug;
    }
}

if (!function_exists('repdoc_template_scan_type')) {
    /** Scan one format folder, newest first. */
    function repdoc_template_scan_type(string $type): array
    {
        $formats = repdoc_template_formats();
        $type = strtolower(trim($type));
        $meta = $formats[$type] ?? null;
        if ($meta === null) return [];

        $dir = REPDOC_ROOT . DIRECTORY_SEPARATOR . $meta['hub'] . DIRECTORY_SEPARATOR . $type;
        if (!is_dir($dir)) return [];

        $out = [];
        foreach (@scandir($dir) ?: [] as $name) {
            if ($name === '.' || $name === '..' || str_starts_with($name, '.')) continue;
            $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $meta['exts'], true)) continue;
            $path = $dir . DIRECTORY_SEPARATOR . $name;
            if (!is_file($path)) continue;
            $out[] = [
                'type'  => $type,
                'name'  => $name,
                'ext'   => $ext,
                'size'  => (int) @filesize($path),
                'mtime' => (int) @filemtime($path),
            ];
        }
        usort($out, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
        return $out;
    }
}

if (!function_exists('repdoc_template_index')) {
    /**
     * Build the complete catalogue index once per request.
     *
     * @return array{files:array<string,array<string,mixed>>,by_slug:array<string,array<string,string>>}
     */
    function repdoc_template_index(bool $refresh = false): array
    {
        static $cache = null;
        if (!$refresh && is_array($cache)) return $cache;

        $formats = repdoc_template_formats();
        $rows = [];
        foreach ($formats as $type => $meta) {
            foreach (repdoc_template_scan_type($type) as $row) {
                $row['title'] = repdoc_template_title((string) $row['name']);
                $row['description'] = repdoc_template_description($type, (string) $row['name']);
                $row['thumb'] = repdoc_file_thumb_url($type, (string) $row['name']);
                $row['slug'] = repdoc_template_base_slug($type, (string) $row['name']);
                $row['key'] = $type . ':' . $row['name'];
                $rows[] = $row;
            }
        }

        $groups = [];
        foreach ($rows as $i => $row) {
            $groups[$row['type']][$row['slug']][] = $i;
        }
        foreach ($groups as $type => $slugs) {
            $used = [];
            $dupes = [];
            foreach ($slugs as $base => $idxs) {
                if (count($idxs) === 1) {
                    $used[$base] = true;
                } else {
                    $dupes[$base] = $idxs;
                }
            }
            foreach ($dupes as $base => $idxs) {
                usort($idxs, static fn(int $a, int $b): int => strnatcasecmp(
                    (string) $rows[$a]['name'],
                    (string) $rows[$b]['name']
                ));
                foreach ($idxs as $idx) {
                    $ext = (string) $rows[$idx]['ext'];
                    $candidate = $base . '-' . $ext;
                    if (isset($used[$candidate])) {
                        $candidate = $base . '-' . $ext . '-' . substr(sha1(strtolower((string) $rows[$idx]['name'])), 0, 6);
                    }
                    $unique = $candidate;
                    $suffix = 2;
                    while (isset($used[$unique])) {
                        $unique = $candidate . '-' . $suffix;
                        $suffix++;
                    }
                    $rows[$idx]['slug'] = $unique;
                    $used[$unique] = true;
                }
            }
        }

        usort($rows, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

        $files = [];
        $bySlug = [];
        foreach ($rows as $row) {
            $path = 'showcase/' . $row['type'] . '/' . $row['slug'] . '/';
            $row['path'] = $path;
            $row['href'] = repdoc_url($path);
            $row['canonical'] = repdoc_canonical($path);
            $files[$row['key']] = $row;
            $bySlug[$row['type']][$row['slug']] = $row['key'];
        }

        // Bijoy variants are consolidated into their Unicode base page
        // (2026-12-06): the -bijoy showcase URL 301s to the base page, so
        // every listing card, related list and structured-data link for a
        // -bijoy file points straight at the base page instead of at the
        // redirecting URL. The file itself stays published and is offered
        // as a second download on the base page.
        foreach ($files as $key => $row) {
            $slug = (string) $row['slug'];
            if (!str_ends_with($slug, '-bijoy')) continue;
            $baseKey = $bySlug[$row['type']][substr($slug, 0, -6)] ?? null;
            if ($baseKey === null || !isset($files[$baseKey])) continue;
            $files[$key]['href'] = $files[$baseKey]['href'];
            $files[$key]['canonical'] = $files[$baseKey]['canonical'];
        }

        $cache = ['files' => $files, 'by_slug' => $bySlug];
        return $cache;
    }
}

if (!function_exists('repdoc_template_find')) {
    function repdoc_template_find(string $type, string $name): ?array
    {
        $index = repdoc_template_index();
        return $index['files'][strtolower(trim($type)) . ':' . trim($name)] ?? null;
    }
}

if (!function_exists('repdoc_template_find_by_slug')) {
    function repdoc_template_find_by_slug(string $type, string $slug): ?array
    {
        $type = strtolower(trim($type));
        $slug = strtolower(trim(rawurldecode($slug)));
        $index = repdoc_template_index();
        $key = $index['by_slug'][$type][$slug] ?? null;
        return $key !== null ? ($index['files'][$key] ?? null) : null;
    }
}

if (!function_exists('repdoc_template_bijoy_sibling')) {
    /**
     * The Bijoy (SutonnyMJ) sibling file of a template, when one is
     * published: the GAP-9 deed formats ship as <slug>.docx (Unicode)
     * plus <slug>-bijoy.docx. The base page offers both downloads; the
     * sibling's own showcase URL 301s to the base page (2026-12-06).
     */
    function repdoc_template_bijoy_sibling(string $type, string $slug): ?array
    {
        $slug = strtolower(trim($slug));
        if ($slug === '' || str_ends_with($slug, '-bijoy')) return null;
        return repdoc_template_find_by_slug($type, $slug . '-bijoy');
    }
}

if (!function_exists('repdoc_template_href')) {
    function repdoc_template_href(string $type, string $name): string
    {
        $row = repdoc_template_find($type, $name);
        return $row !== null ? (string) $row['href'] : '';
    }
}

if (!function_exists('repdoc_template_canonical')) {
    function repdoc_template_canonical(string $type, string $name): string
    {
        $row = repdoc_template_find($type, $name);
        return $row !== null ? (string) $row['canonical'] : '';
    }
}

if (!function_exists('repdoc_template_files')) {
    /**
     * Published files, newest first.
     * @param string|string[] $types Empty = every format.
     * @return array<int,array<string,mixed>>
     */
    function repdoc_template_files(string|array $types = []): array
    {
        $index = repdoc_template_index();
        $wanted = is_array($types) ? array_map('strtolower', $types) : ($types !== '' ? [strtolower($types)] : []);
        $out = [];
        foreach ($index['files'] as $row) {
            if ($wanted !== [] && !in_array($row['type'], $wanted, true)) continue;
            $out[] = $row;
        }
        usort($out, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
        return $out;
    }
}

if (!function_exists('repdoc_template_topic_family')) {
    /**
     * Coarse topic family from a file's slug (internal-linking plan B4):
     * cv-*, pattayan-*, application-* … cluster by their first slug segment;
     * anything sale/deed-shaped clusters together. Hashed tpl-* stems carry
     * no topic signal, so each is its own family (no artificial boost).
     */
    function repdoc_template_topic_family(string $type, string $name): string
    {
        $slug = repdoc_template_base_slug($type, $name);
        if (str_starts_with($slug, 'tpl-')) return $slug;
        if (str_contains($slug, 'sale') || str_contains($slug, 'deed')) return 'sale-deed';
        $first = explode('-', $slug)[0] ?? '';
        return $first !== '' ? $first : $slug;
    }
}

if (!function_exists('repdoc_template_related')) {
    /** Same topic family first, then same format, then other formats as filler. */
    function repdoc_template_related(string $type, string $name, int $limit = 6): array
    {
        $index = repdoc_template_index();
        $formats = repdoc_template_formats();
        $type = strtolower(trim($type));
        $group = (string) ($formats[$type]['group'] ?? '');
        $family = repdoc_template_topic_family($type, $name);

        $sameTopic = [];
        $same = [];
        $groupOther = [];
        $rest = [];
        foreach ($index['files'] as $row) {
            if ($row['type'] === $type && $row['name'] === $name) continue;
            if ($row['type'] === $type) {
                if (repdoc_template_topic_family($type, (string) $row['name']) === $family) {
                    $sameTopic[] = $row;
                } else {
                    $same[] = $row;
                }
            } elseif ($group !== '' && (string) ($formats[$row['type']]['group'] ?? '') === $group) {
                $groupOther[] = $row;
            } else {
                $rest[] = $row;
            }
        }

        $pick = array_slice(array_merge($sameTopic, $same, $groupOther, $rest), 0, max(1, $limit));
        return $pick;
    }
}

if (!function_exists('repdoc_template_guide_links')) {
    /**
     * Internal-linking plan Batch B: topic links for a showcase detail page.
     * The 8 verified pattayan/family topics link to their matching sonod
     * guide; every pattayan-* page also links to the certificate generator
     * and every cv-* page to the CV maker. Future files with those slug
     * prefixes inherit the links automatically.
     *
     * @return array<int,array{url:string,anchor:string,kind:string}>
     */
    function repdoc_template_guide_links(string $type, string $slug): array
    {
        if (strtolower(trim($type)) !== 'word') return [];
        $slug = strtolower(trim($slug));

        $guideMap = [
            'pattayan-income' => ['sonod/income-sonod/', 'আয় সনদ পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'pattayan-charitrik-sonod' => ['sonod/charitrik-sonod/', 'চারিত্রিক সনদ পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'pattayan-charitra-english' => ['sonod/charitrik-sonod/', 'চারিত্রিক সনদ পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'pattayan-warish' => ['sonod/warish-sonod/', 'ওয়ারিশ সনদ পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'pattayan-death-2015' => ['sonod/mrityu-pratyayon/', 'মৃত্যু প্রত্যয়ন পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'pattayan-death-english-2016' => ['sonod/mrityu-pratyayon/', 'মৃত্যু প্রত্যয়ন পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'pattayan-boyosko-disabled-person-2015' => ['sonod/protibondhi-sonod/', 'প্রতিবন্ধী সনদ পেতে কী কাগজ লাগে — বাংলা গাইড'],
            'application-family-certificate' => ['sonod/paribarik-sonod/', 'পারিবারিক সনদ পেতে কী কাগজ লাগে — বাংলা গাইড'],
            // Deed cluster (blog guides, 2026-12-06): the sale-deed page
            // points at the full Saf Kobla guide; each GAP-9 deed-format
            // page points at its own deed guide, with the formats hub
            // post kept as a secondary link (added below).
            'land-sale' => ['blogs/saf-kobla-dolil-guide/', 'সাফ কবলা দলিলের সম্পূর্ণ গাইড — ধাপে ধাপে'],
            'baina-deed' => ['blogs/bainama-dolil-guide/', 'বায়নানামা দলিলের সম্পূর্ণ গাইড — ফরম্যাট, শর্ত ও ধাপ'],
            'baina-cancellation-deed' => ['blogs/bainama-batil-guide/', 'বায়নানামা বাতিলকরণ দলিলের সম্পূর্ণ গাইড'],
            'gift-deed' => ['blogs/danpatra-guide/', 'দানপত্র দলিলের সম্পূর্ণ গাইড — ধাপ ও কাগজপত্র'],
            'partition-deed' => ['blogs/bontonnama-guide/', 'বণ্টননামা দলিলের পূর্ণ গাইড — ওয়ারিশদের সম্পত্তি ভাগ'],
            'declaration-deed' => ['blogs/ghoshonapatra-guide/', 'ঘোষণাপত্র দলিলের গাইড — কোন কাজে লাগে ও কীভাবে করতে হয়'],
            'heba-bil-ewaz-deed' => ['blogs/heba-bil-ewaz-guide/', 'হেবা বিল এওয়াজ দলিলের পূর্ণ গাইড'],
            'heba-declaration-deed' => ['blogs/heba-ghoshonapatra-guide/', 'হেবার ঘোষণাপত্র দলিলের গাইড — শর্ত, ধাপ ও কাগজ'],
            'halafnama' => ['blogs/halafnama-guide/', 'হলফনামা গাইড — কোথায় ও কীভাবে করতে হয়'],
            'poa-irrevocable' => ['blogs/ammoktanama-guide/', 'আমমোক্তারনামা গাইড — ধরন, ধাপ ও সতর্কতা'],
            'poa-cancellation-deed' => ['blogs/ammoktanama-rohitkoron-guide/', 'আমমোক্তারনামা রহিতকরণ ও প্রত্যাহার গাইড'],
            'ammoktanama' => ['blogs/ammoktanama-guide/', 'আমমোক্তারনামা গাইড — ধরন, ধাপ ও সতর্কতা'],
            'poa-withdrawal-notice' => ['blogs/ammoktanama-rohitkoron-guide/', 'আমমোক্তারনামা রহিতকরণ ও প্রত্যাহার গাইড'],
            'poa-termination-notice-form-1' => ['blogs/ammoktanama-rohitkoron-guide/', 'আমমোক্তারনামা রহিতকরণ ও প্রত্যাহার গাইড'],
            'poa-termination-notice-form-3-kha' => ['blogs/ammoktanama-rohitkoron-guide/', 'আমমোক্তারনামা রহিতকরণ ও প্রত্যাহার গাইড'],
            'poa-authentication-form-3-ka' => ['blogs/ammoktanama-guide/', 'আমমোক্তারনামা গাইড — ধরন, ধাপ ও সতর্কতা'],
        ];

        $links = [];
        if (isset($guideMap[$slug])) {
            $links[] = ['url' => repdoc_url($guideMap[$slug][0]), 'anchor' => $guideMap[$slug][1], 'kind' => 'guide'];
        }
        // Deed cluster: every GAP-9 deed page also links the formats
        // hub post as its secondary guide link.
        $deedHubSlugs = [
            'baina-deed', 'baina-cancellation-deed', 'gift-deed',
            'partition-deed', 'declaration-deed', 'heba-bil-ewaz-deed',
            'heba-declaration-deed', 'halafnama', 'poa-irrevocable',
            'poa-cancellation-deed', 'ammoktanama', 'poa-withdrawal-notice',
            'poa-termination-notice-form-1', 'poa-termination-notice-form-3-kha',
            'poa-authentication-form-3-ka',
        ];
        if (in_array($slug, $deedHubSlugs, true)) {
            $links[] = ['url' => repdoc_url('blogs/sokol-doliler-format/'), 'anchor' => 'সকল দলিলের ফরম্যাট — কোন দলিল কখন লাগে', 'kind' => 'guide'];
        }
        // Deed fee calculator (Phase B, 2026-12-06): the sale-deed page
        // and every GAP-9 deed-format page link the registration-cost
        // calculator — the linkable asset the deed cluster funnels to.
        if ($slug === 'land-sale' || in_array($slug, $deedHubSlugs, true)) {
            $links[] = ['url' => repdoc_url('fee-calculator/'), 'anchor' => 'দলিল রেজিস্ট্রি খরচ ক্যালকুলেটর — ফি ও করের আনুমানিক হিসাব', 'kind' => 'tool'];
        }
        if (str_starts_with($slug, 'pattayan-')) {
            $links[] = ['url' => repdoc_url('genaretor/certificate/'), 'anchor' => 'অনলাইনে প্রত্যয়নপত্র তৈরি করুন (জেনারেটর)', 'kind' => 'generator'];
        }
        if (str_starts_with($slug, 'cv-')) {
            $links[] = ['url' => repdoc_url('genaretor/cvmaker/'), 'anchor' => 'এই ফরম্যাটে অনলাইনে সিভি বানান', 'kind' => 'generator'];
        }
        return $links;
    }
}

if (!function_exists('repdoc_template_thumb_canonical')) {
    function repdoc_template_thumb_canonical(array $row): string
    {
        $type = (string) ($row['type'] ?? '');
        $name = (string) ($row['name'] ?? '');
        if ($type === '' || $name === '') return '';
        $path = repdoc_file_thumb_path($type, $name);
        if ($path === '') return '';
        return repdoc_canonical('file-thumbs/' . strtolower($type) . '/' . basename($path));
    }
}

if (!function_exists('repdoc_template_social_image')) {
    /** @return array{url:string,width:?int,height:?int,alt:string} */
    function repdoc_template_social_image(array $row): array
    {
        $type = (string) ($row['type'] ?? '');
        $name = (string) ($row['name'] ?? '');
        $title = (string) ($row['title'] ?? repdoc_template_title($name));
        $formats = repdoc_template_formats();
        $full = (string) ($formats[$type]['full'] ?? 'Repdoc');

        $path = $type !== '' && $name !== '' ? repdoc_file_thumb_path($type, $name) : '';
        if ($path !== '') {
            $info = @getimagesize($path);
            return [
                'url'    => repdoc_canonical('file-thumbs/' . strtolower($type) . '/' . basename($path)),
                'width'  => $info !== false ? (int) $info[0] : null,
                'height' => $info !== false ? (int) $info[1] : null,
                'alt'    => $title . ' — ' . $full . ' টেমপ্লেট প্রিভিউ',
            ];
        }

        return [
            'url'    => repdoc_canonical('src/assets/image/og-cover.png'),
            'width'  => 1200,
            'height' => 630,
            'alt'    => $title . ' — ' . $full . ' টেমপ্লেট',
        ];
    }
}

if (!function_exists('repdoc_template_trim')) {
    /** Trim at a word boundary and append an ellipsis. */
    function repdoc_template_trim(string $text, int $max): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text, 'UTF-8') <= $max) return $text;
        $cut = mb_substr($text, 0, max(1, $max - 1), 'UTF-8');
        $pos = mb_strrpos($cut, ' ', 0, 'UTF-8');
        if ($pos !== false && $pos > max(10, (int) ($max * 0.5))) {
            $cut = mb_substr($cut, 0, $pos, 'UTF-8');
        }
        return rtrim($cut, " -–—") . '…';
    }
}

if (!function_exists('repdoc_template_format_short')) {
    /** Short format name for meta copy ("Word", "PSD", …), per the SEO audit formula. */
    function repdoc_template_format_short(string $type, string $formatFull): string
    {
        $map = [
            'word'  => 'Word',
            'excel' => 'Excel',
            'ppt'   => 'PowerPoint',
            'psd'   => 'PSD',
            'ai'    => 'AI',
            'plp'   => 'PLP',
        ];
        $key = strtolower(trim($type));
        if (isset($map[$key])) return $map[$key];

        $short = trim(str_replace('Microsoft ', '', $formatFull));
        return $short !== '' ? $short : $formatFull;
    }
}

if (!function_exists('repdoc_template_bangla_subject')) {
    /**
     * Bangla subject for a template's meta title, derived from the file's own
     * description (SEO audit, 2026-11-27): the subject is the description's
     * head phrase before the "—", qualified by the description's own
     * distinguishing clause where one exists — "বিক্রয় দলিল — জমি বিক্রির …"
     * becomes "জমি বিক্রয় দলিল", "জয়েনিং লেটার — শিক্ষক পদের …" becomes
     * "শিক্ষকের জয়েনিং লেটার", and a "নমুনা ১"-type clause is kept so
     * numbered variants stay distinct. Returns null when the description has
     * no usable Bangla subject (the caller then falls back to the filename
     * title). A head containing a long Latin word (e.g. the generic format
     * notes' "Microsoft Word") is not a per-file subject, so it is rejected.
     */
    function repdoc_template_bangla_subject(string $description): ?string
    {
        $description = trim((string) preg_replace('/\s+/u', ' ', $description));
        if ($description === '' || !preg_match('/\p{Bengali}/u', $description)) return null;

        $parts = preg_split('/\s+—\s+/u', $description, 2);
        $head  = trim((string) ($parts[0] ?? ''));
        $rest  = trim((string) ($parts[1] ?? ''));

        // Drop Latin-only parentheticals such as "(CV)"; Bengali ones stay.
        $head = trim((string) preg_replace('/\s*\([A-Za-z][^)]*\)/u', '', $head));
        if ($head === '' || !preg_match('/\p{Bengali}/u', $head)) return null;
        if (preg_match('/[A-Za-z]{3,}/', $head)) return null;

        $clause = trim((string) (preg_split('/[;।]/u', $rest, 2)[0] ?? ''));
        if ($clause !== '') {
            $tokens = preg_split('/\s+/u', $clause) ?: [];
            $first  = (string) ($tokens[0] ?? '');
            $second = (string) ($tokens[1] ?? '');

            // "শিক্ষক পদের …" → possessive qualifier: "শিক্ষকের জয়েনিং লেটার".
            // (Checked first: "পদের" also ends in র, so the rule below would
            // otherwise claim it.)
            if (in_array($second, ['পদের', 'বিষয়ক', 'সংক্রান্ত'], true)
                && preg_match('/^\p{Bengali}+$/u', $first)) {
                $suffix = preg_match('/(া|ি|ী|ু|ূ|ৃ|ে|ৈ|ো|ৌ|ং)$/u', $first) ? 'র' : 'ের';
                return $first . $suffix . ' ' . $head;
            }

            // "জমি বিক্রির …" → qualify the head with the bare noun: "জমি বিক্রয় দলিল".
            if (count($tokens) >= 2
                && preg_match('/^\p{Bengali}+$/u', $first)
                && mb_strlen($first, 'UTF-8') <= 8
                && !preg_match('/(র|এর|তে|য়|শে|কে)$/u', $first)
                && str_ends_with($second, 'র')) {
                return $first . ' ' . $head;
            }

            // "নমুনা ১" → keep the variant marker: "দুই পৃষ্ঠার সিভি নমুনা ১".
            if (preg_match('/^নমুনা\s+\S+$/u', $clause)) {
                return $head . ' ' . $clause;
            }

            // Any other short distinguishing clause (a name, a variant,
            // the subject matter) is appended so files sharing one head
            // keep distinct titles.
            if (mb_strlen($clause, 'UTF-8') <= 30) {
                return $head . ' — ' . $clause;
            }
        }

        return $head;
    }
}

if (!function_exists('repdoc_template_title_overrides')) {
    /**
     * Per-file meta-title subjects for the files whose description-derived
     * subject collides with another file's (SEO follow-up, 2026-11-27).
     * Keyed by "type:slug"; the value is the Bangla subject, taken from the
     * file's own description, and is used with the standard free-download
     * suffix. Files not listed here keep the derived subject. Within each
     * formerly-duplicated group the plain/base file keeps the shared title
     * as its anchor and only the specific variants are listed here:
     * CV-Marriage-English (base), Resign-Letter-Asad (base) and Shop Sale
     * (সাধারণ ফরম্যাট) therefore do not appear.
     *
     * @return array<string,string>
     */
    function repdoc_template_title_overrides(): array
    {
        return [
            // বিক্রয় দলিল group — subject is the item sold, per each description.
            'word:3-p-motor-cycle-anisuzzaman'                  => 'থ্রি-হুইলার মোটরসাইকেল বিক্রয় দলিল',
            'word:auto-cng-2'                                   => 'অটো সিএনজি বিক্রয় দলিল',
            'word:bakery-sale-did-ponir'                        => 'বেকারি ব্যবসা বিক্রয় দলিল',
            'word:car-parking-sale-deed-joynal-abedin'          => 'কার পার্কিং স্থান বিক্রয় দলিল',
            'word:land-sale-araihajar-narayangonj-khaja-to-asma-begum' => 'আরাইহাজার জমি বিক্রয় দলিল',
            'word:motor-cycle-sale-mithu-2-mozammel-hoque'      => 'মোটরসাইকেল বিক্রয় দলিল',
            'word:rickshaw-number-sale-deed-zakir-hossain'      => 'রিকশার নম্বর হস্তান্তর দলিল',
            'word:share-sale-deed'                              => 'কোম্পানির শেয়ার হস্তান্তর দলিল',
            // বিবাহের জীবনবৃত্তান্ত (ইংরেজি) group — the numbered variant.
            'word:cv-marriage-english-1'                        => 'বিবাহের জীবনবৃত্তান্ত (ইংরেজি) নমুনা',
            // হলফনামা (ইংরেজি) group — subject is what the affidavit declares.
            'word:christianity-to-muslim-english-tjan'          => 'ধর্ম গ্রহণের হলফনামা (ইংরেজি)',
            'word:date-of-birth-n-relationship-eng-siddiqur-rahman' => 'জন্মতারিখের হলফনামা (ইংরেজি)',
            'word:name-in-english-ssc-rejwan-ahmed-shohan'      => 'এসএসসি নামের হলফনামা (ইংরেজি)',
            // পাওয়ার অব অ্যাটর্নি group — subject is the power's purpose.
            'word:power-biddut'                                 => 'বিদ্যুৎ সংযোগের পাওয়ার অব অ্যাটর্নি',
            'word:power-rajia-rashid-deed'                      => 'সম্পত্তির পাওয়ার অব অ্যাটর্নি',
            // পদত্যাগপত্র — আসাদ group — the notice variant.
            'word:resign-letter-asad-1'                         => 'পদত্যাগপত্র — আসাদ (নোটিশসহ)',
            // দোকান বিক্রয় দলিল group — the contract with boundary/price fields.
            'word:shop-sale-masud-rana-and-apon'                => 'দোকান বিক্রয় দলিল (সীমানা ও মূল্যসহ)',
        ];
    }
}

if (!function_exists('repdoc_template_keyword_entry')) {
    /**
     * Keyword-plan entry for one Word template (2026-12-06), from the
     * generated map in src/template_keywords.php: planned title, primary
     * and secondary Bangla phrases, Banglish/English variants, the full
     * keyword set and the document cluster. Returns null for non-Word
     * types and for any slug the plan does not cover, so callers keep
     * their existing formula behaviour.
     *
     * @return array<string,mixed>|null
     */
    function repdoc_template_keyword_entry(string $type, string $slug): ?array
    {
        static $map = null;
        if (strtolower(trim($type)) !== 'word') return null;
        $slug = strtolower(trim($slug));
        if ($slug === '') return null;
        if ($map === null) {
            $path = __DIR__ . '/template_keywords.php';
            $data = is_file($path) ? require $path : [];
            $map  = is_array($data) ? $data : [];
        }
        $entry = $map[$slug] ?? null;
        return is_array($entry) ? $entry : null;
    }
}

if (!function_exists('repdoc_template_meta_title')) {
    function repdoc_template_meta_title(string $title, string $formatFull, string $description = '', string $type = '', string $slug = ''): string
    {
        // Keyword plan (2026-12-06): a Word template with a planned title
        // in the keyword map uses that title verbatim; every other file
        // keeps the override + derived-subject formula below, untouched.
        if ($slug !== '') {
            $kwEntry = repdoc_template_keyword_entry($type, $slug);
            $kwTitle = $kwEntry !== null ? trim((string) ($kwEntry['title'] ?? '')) : '';
            if ($kwTitle !== '') return $kwTitle;
        }

        // Per-file override subjects (duplicate-title fix, 2026-11-27):
        // same suffix and 75-char cap as the derived formula.
        if ($slug !== '') {
            $override = repdoc_template_title_overrides()[strtolower(trim($type)) . ':' . strtolower(trim($slug))] ?? null;
            if ($override !== null) {
                $suffix = ' — ফ্রি ' . repdoc_template_format_short($type, $formatFull) . ' টেমপ্লেট ডাউনলোড | Repdoc';
                $full = $override . $suffix;
                if (mb_strlen($full, 'UTF-8') <= 75) return $full;
                return repdoc_template_trim($override, 75 - mb_strlen($suffix, 'UTF-8')) . $suffix;
            }
        }

        // SEO audit formula (2026-11-27): Bangla subject first, then the
        // free-download phrase. A file whose own name is already Bangla
        // keeps that name as its subject (it is the document's real name);
        // other files derive the subject from their description. Falls
        // back to the filename title when neither gives a Bangla subject.
        $subject = null;
        $fileTitle = trim($title);
        if ($fileTitle !== '' && preg_match('/\p{Bengali}/u', $fileTitle) && !preg_match('/[A-Za-z]{3,}/', $fileTitle)) {
            $subject = $fileTitle;
        } elseif ($description !== '') {
            $subject = repdoc_template_bangla_subject($description);
        }
        if ($subject !== null) {
            $suffix = ' — ফ্রি ' . repdoc_template_format_short($type, $formatFull) . ' টেমপ্লেট ডাউনলোড | Repdoc';
            $full = $subject . $suffix;
            if (mb_strlen($full, 'UTF-8') <= 75) return $full;

            // Too long with the distinguishing clause appended: first cut
            // the clause itself at a word boundary to fit (keeping at
            // least its first word, which carries the distinction), then
            // fall back to the bare head subject, then to a hard trim.
            $parts = preg_split('/\s+—\s+/u', $subject, 2);
            if (count($parts) === 2) {
                [$headPart, $clausePart] = $parts;
                $room = 75 - mb_strlen($suffix, 'UTF-8') - mb_strlen($headPart, 'UTF-8') - 3;
                $cut = '';
                foreach (preg_split('/\s+/u', $clausePart) ?: [] as $word) {
                    $try = $cut === '' ? $word : $cut . ' ' . $word;
                    if ($cut !== '' && mb_strlen($try, 'UTF-8') > $room) break;
                    $cut = $try;
                }
                if ($cut !== '') {
                    $full = $headPart . ' — ' . $cut . $suffix;
                    if (mb_strlen($full, 'UTF-8') <= 78) return $full;
                }
                $subject = $headPart;
                $full = $subject . $suffix;
                if (mb_strlen($full, 'UTF-8') <= 75) return $full;
            }

            $room = 75 - mb_strlen($suffix, 'UTF-8');
            return repdoc_template_trim($subject, $room) . $suffix;
        }

        $title = trim($title);
        $withFormat = $title . ' — ' . $formatFull . ' টেমপ্লেট | Repdoc';
        if (mb_strlen($withFormat, 'UTF-8') <= 60) return $withFormat;

        $suffix = ' — Repdoc';
        $room = 60 - mb_strlen($suffix, 'UTF-8');
        return repdoc_template_trim($title, $room) . $suffix;
    }
}

if (!function_exists('repdoc_template_meta_description')) {
    function repdoc_template_meta_description(string $description, string $formatFull, string $type = '', string $slug = ''): string
    {
        $description = trim((string) preg_replace('/\s+/u', ' ', $description));
        // SEO audit formula (2026-11-27): downloads are free with no login —
        // the suffix says exactly that (the old one wrongly asked for login).
        $suffix = 'Repdoc থেকে ফ্রি ডাউনলোড করুন — লগ ইন লাগবে না, '
            . repdoc_template_format_short($type, $formatFull) . '-এ এডিট করে ব্যবহার করুন।';

        if ($description === '') return repdoc_template_trim($suffix, 160);

        // Keyword plan (2026-12-06): weave two of the file's Bangla
        // secondary phrases into one natural sentence between its own
        // description and the free-download suffix. Description +
        // woven sentence + the full suffix can never all fit in the
        // 160-char cap, so the description part is trimmed first (the
        // site's usual word-boundary trim) to a budget that always
        // leaves the woven sentence whole and the suffix's opening
        // visible; the final trim enforces the cap exactly as before.
        if ($slug !== '') {
            $kwEntry   = repdoc_template_keyword_entry($type, $slug);
            $secondary = $kwEntry !== null && is_array($kwEntry['secondary'] ?? null) ? $kwEntry['secondary'] : [];
            $phrases   = [];
            foreach ($secondary as $phrase) {
                $phrase = trim((string) $phrase);
                if ($phrase !== '') $phrases[] = $phrase;
            }
            // UTF-8-safe word-boundary trim for this path only: the shared
            // repdoc_template_trim() rtrims a multibyte character list,
            // which is byte-based and can split a Bangla character when
            // its output is fed into a second trim (invalid UTF-8 makes
            // the /u preg_replace in the next call return null).
            $safeTrim = static function (string $text, int $max): string {
                $text = trim((string) preg_replace('/\s+/u', ' ', $text));
                if (mb_strlen($text, 'UTF-8') <= $max) return $text;
                $cut = mb_substr($text, 0, max(1, $max - 1), 'UTF-8');
                $pos = mb_strrpos($cut, ' ', 0, 'UTF-8');
                if ($pos !== false && $pos > max(10, (int) ($max * 0.5))) {
                    $cut = mb_substr($cut, 0, $pos, 'UTF-8');
                }
                return rtrim($cut, ' ') . '…';
            };
            // Bijoy consolidation (2026-12-06): a file with a published
            // Bijoy sibling says so in its meta description — the woven
            // budget below already reserves room by measuring $woven, so
            // the note simply trades a little description length for it.
            $bijoyNote = repdoc_template_bijoy_sibling($type, $slug) !== null
                ? ' ইউনিকোড ও বিজয় (SutonnyMJ) দুই সংস্করণেই পাওয়া যায়।'
                : '';
            foreach ([2, 1] as $take) {
                $picked = array_slice($phrases, 0, $take);
                if ($picked === []) break;
                $woven = ($take === 2
                    ? 'এই ফরম্যাটটি ' . $picked[0] . ' ও ' . $picked[1] . ' হিসেবেও ব্যবহার করা যায়।'
                    : 'এই ফরম্যাটটি ' . $picked[0] . ' হিসেবেও ব্যবহার করা যায়।') . $bijoyNote;
                $budget = 160 - mb_strlen($woven, 'UTF-8') - 16;
                // With the Bijoy note woven in, one secondary phrase plus
                // a shorter description head still names the document and
                // its purpose, so the description floor relaxes to 28.
                if ($budget < ($bijoyNote !== '' ? 28 : 40)) continue;
                $descPart = mb_strlen($description, 'UTF-8') <= $budget
                    ? $description
                    : $safeTrim($description, $budget);
                return $safeTrim($descPart . ' ' . $woven . ' ' . $suffix, 160);
            }
        }

        // Same Bijoy note on the no-keyword-entry path (2026-12-06).
        if ($slug !== '' && repdoc_template_bijoy_sibling($type, $slug) !== null) {
            return $safeTrim($description . ' ইউনিকোড ও বিজয় (SutonnyMJ) দুই সংস্করণেই পাওয়া যায়। ' . $suffix, 160);
        }

        return repdoc_template_trim($description . ' ' . $suffix, 160);
    }
}

if (!function_exists('repdoc_template_usage_steps')) {
    /** @return string[] */
    function repdoc_template_usage_steps(string $type): array
    {
        return match (strtolower($type)) {
            'word' => [
                'ডাউনলোড করা ফাইলটি Microsoft Word-এ খুলুন।',
                'নাম, ঠিকানা, তারিখ ও প্রতিষ্ঠানের তথ্য নিজের মতো বদলান।',
                'প্রিন্ট করুন অথবা PDF হিসেবে সংরক্ষণ করুন।',
            ],
            'excel' => [
                'ফাইলটি Microsoft Excel-এ খুলুন।',
                'নিজের হিসাব, তালিকা বা বাজেটের ডেটা বসান; ফর্মুলা ঠিক আছে কি না দেখে নিন।',
                'প্রয়োজন হলে PDF বা প্রিন্ট আউট নিন।',
            ],
            'ppt' => [
                'ফাইলটি Microsoft PowerPoint-এ খুলুন।',
                'স্লাইডের টেক্সট, ছবি ও ব্র্যান্ডের তথ্য নিজের মতো সাজান।',
                'প্রেজেন্টেশন হিসেবে সংরক্ষণ করুন বা PDF-এ এক্সপোর্ট করুন।',
            ],
            'psd' => [
                'ফাইলটি Adobe Photoshop-এ খুলুন।',
                'লেয়ার, টেক্সট ও ছবি এডিট করে নিজের ব্র্যান্ডের তথ্য বসান।',
                'প্রিন্ট বা ওয়েবের জন্য PNG/JPG হিসেবে এক্সপোর্ট করুন।',
            ],
            'ai' => [
                'ফাইলটি Adobe Illustrator-এ খুলুন।',
                'ভেক্টর লোগো, টেক্সট ও রঙ নিজের প্রয়োজন অনুযায়ী এডিট করুন।',
                'প্রিন্ট-রেডি PDF বা SVG হিসেবে এক্সপোর্ট করুন।',
            ],
            'plp' => [
                'PLP ফাইলটি PixelLab-এ ইমপোর্ট করুন।',
                'টেক্সট, ছবি ও কালার বদলে নিজের ডিজাইন তৈরি করুন।',
                'প্রজেক্টটি সংরক্ষণ করুন বা ছবি হিসেবে এক্সপোর্ট করুন।',
            ],
            default => [
                'ফাইলটি ডাউনলোড করুন।',
                'নিজের তথ্য বসিয়ে প্রয়োজনে এডিট করুন।',
                'প্রিন্ট করুন বা সংরক্ষণ করুন।',
            ],
        };
    }
}
