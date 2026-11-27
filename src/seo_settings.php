<?php
declare(strict_types=1);

/**
 * Repdoc — admin SEO settings + work log.
 *
 * Two host-local JSON stores live in love/ (web-denied, not tracked):
 *
 *   love/seo_settings.json — Organization identity used by the JSON-LD
 *   graph and the default social image, plus the manually maintained
 *   search-engine snapshot (GSC verdict / Bing status). Every value has
 *   a built-in default equal to the previously hardcoded value in
 *   src/seo.php, so a missing or partial file changes nothing on the
 *   public site.
 *
 *   love/seo-log.json — dated SEO work log shown in the admin panel.
 *   When the file does not exist yet, the 2026-11-27 seed entries are
 *   returned (and written on the first save).
 *
 * Same storage pattern as the Meta Pixel / Turnstile settings:
 * CSRF-checked POST in the admin page → validate → JSON write with
 * LOCK_EX → flash → redirect.
 */

if (!defined('REPDOC_SEO_SETTINGS_FILE')) {
    $seoSettingsDir = defined('REPDOC_LOVE') ? REPDOC_LOVE : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'love';
    define('REPDOC_SEO_SETTINGS_FILE', $seoSettingsDir . DIRECTORY_SEPARATOR . 'seo_settings.json');
    define('REPDOC_SEO_LOG_FILE', $seoSettingsDir . DIRECTORY_SEPARATOR . 'seo-log.json');
}

if (!function_exists('repdoc_seo_settings_file')) {
    function repdoc_seo_settings_file(): string
    {
        return REPDOC_SEO_SETTINGS_FILE;
    }
}

if (!function_exists('repdoc_seo_settings_defaults')) {
    /**
     * Defaults are byte-for-byte the values that used to be hardcoded in
     * src/seo.php — do not change them here without changing the site.
     */
    function repdoc_seo_settings_defaults(): array
    {
        return [
            'version'  => 1,
            'org'      => [
                'name'      => 'Repdoc',
                'email'     => 'support@repdoc.xyz',
                'telephone' => '+8801456151169',
                'locality'  => 'Bogura',
                'region'    => 'Bogura, Bangladesh',
                'country'   => 'BD',
                'same_as'   => [
                    'https://github.com/Repdoc-BD',
                    'https://t.me/Repdocbdofficial',
                    'https://www.youtube.com/@Repdocbdofficial',
                    'https://x.com/Repdocbdofficial',
                    'https://www.facebook.com/Repdocbdofficial',
                ],
                'og_image'  => 'src/assets/image/og-cover.png',
            ],
            'snapshot' => [
                'gsc_sitemap_status'  => '',
                'gsc_last_read'       => '',
                'gsc_discovered'      => '',
                'bing_sitemap_status' => '',
                'bing_discovered'     => '',
                'bing_homepage_index' => '',
                'updated_at'          => 0,
            ],
            'updated_at' => 0,
        ];
    }
}

if (!function_exists('repdoc_seo_settings')) {
    /**
     * Stored settings merged over the defaults (per key, per section).
     * Cached per request; a save in the same request refreshes the cache.
     */
    function repdoc_seo_settings(): array
    {
        if (isset($GLOBALS['__repdoc_seo_settings'])) {
            return $GLOBALS['__repdoc_seo_settings'];
        }

        $data = repdoc_seo_settings_defaults();
        $file = REPDOC_SEO_SETTINGS_FILE;
        if (is_file($file)) {
            $raw  = @file_get_contents($file);
            $json = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($json)) {
                foreach (['org', 'snapshot'] as $section) {
                    if (isset($json[$section]) && is_array($json[$section])) {
                        foreach ($json[$section] as $key => $value) {
                            if (array_key_exists($key, $data[$section])) {
                                $data[$section][$key] = $value;
                            }
                        }
                    }
                }
                $data['updated_at'] = (int) ($json['updated_at'] ?? 0);
            }
        }

        // Normalize the two list/typed fields the public graph depends on.
        $sameAs = $data['org']['same_as'];
        $data['org']['same_as'] = is_array($sameAs)
            ? array_values(array_filter(array_map(static fn($v): string => trim((string) $v), $sameAs), static fn(string $v): bool => $v !== ''))
            : repdoc_seo_settings_defaults()['org']['same_as'];
        $data['snapshot']['updated_at'] = (int) ($data['snapshot']['updated_at'] ?? 0);

        $GLOBALS['__repdoc_seo_settings'] = $data;
        return $data;
    }
}

if (!function_exists('repdoc_seo_settings_save')) {
    function repdoc_seo_settings_save(array $data): bool
    {
        $file = REPDOC_SEO_SETTINGS_FILE;
        $dir  = dirname($file);
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }

        $data['version']    = 1;
        $data['updated_at'] = time();
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return false;
        }
        if (@file_put_contents($file, $json . "\n", LOCK_EX) === false) {
            return false;
        }
        @chmod($file, 0600);

        $GLOBALS['__repdoc_seo_settings'] = $data;
        return true;
    }
}

if (!function_exists('repdoc_seo_org')) {
    /** Organization identity for the JSON-LD graph + default OG image. */
    function repdoc_seo_org(): array
    {
        return repdoc_seo_settings()['org'];
    }
}

if (!function_exists('repdoc_seo_snapshot')) {
    /** Manually maintained GSC/Bing snapshot (always shown with its date). */
    function repdoc_seo_snapshot(): array
    {
        return repdoc_seo_settings()['snapshot'];
    }
}

if (!function_exists('repdoc_seo_log_file')) {
    function repdoc_seo_log_file(): string
    {
        return REPDOC_SEO_LOG_FILE;
    }
}

if (!function_exists('repdoc_seo_log_seed')) {
    /**
     * Seed entries for 2026-11-27 — the day the SEO overhaul landed.
     * General wording only (no gated-tool names), per the public-copy rule.
     *
     * @return array<int,array{date:string,title:string,detail:string,status:string}>
     */
    function repdoc_seo_log_seed(): array
    {
        return [
            ['date' => '2026-11-27', 'title' => 'OG ইমেজ সেট লাইভ', 'status' => 'done',
             'detail' => 'বাংলা OG ছবি ৫টি (হোম/গাইড/টেমপ্লেট/CV/সাবস্ক্রাইব) + Organization schema-তে image + sitemap image এন্ট্রি। কমিট 2d6f3cfb।'],
            ['date' => '2026-11-27', 'title' => 'গাইডের Article তারিখ ISO ফিক্স', 'status' => 'done',
             'detail' => 'datePublished/dateModified এখন timezone-সহ পূর্ণ ISO তারিখ। কমিট 39e7de07।'],
            ['date' => '2026-11-27', 'title' => 'Schema bundle + Rich Results Test', 'status' => 'done',
             'detail' => 'Organization ডুপ্লিকেট অপসারণ, HowTo (গাইড + showcase), isAccessibleForFree। Rich Results Test: হোম 2 item, গাইড 4 item, 0 error। কমিট 818511b6।'],
            ['date' => '2026-11-27', 'title' => 'Internal linking', 'status' => 'done',
             'detail' => 'গাইড ↔ টেমপ্লেট লিংক, homepage footer-এ গাইড তালিকা, টুল হেডারে সাবস্ক্রিপশন লিংক। কমিট 408e6d25।'],
            ['date' => '2026-11-27', 'title' => 'Title/Meta পুনর্লিখন', 'status' => 'done',
             'detail' => '204/204 unique title, ডুপ্লিকেট ০টি। কমিট ec438253 + ad578783।'],
            ['date' => '2026-11-27', 'title' => 'Bing Webmaster জমা', 'status' => 'done',
             'detail' => 'সাইট import সম্পন্ন, sitemap Success (226 URL আবিষ্কৃত), মূল ১৯টি URL হাতে জমা। হোমপেজ index অবস্থা crawl-এর অপেক্ষায়।'],
            ['date' => '2026-11-27', 'title' => 'GSC sitemap পুনরায় জমা', 'status' => 'pending',
             'detail' => 'পুরোনো sitemap এন্ট্রি মুছে নতুন করে জমা দেওয়া হয়েছে — Last read তারিখের অপেক্ষায়। পুনঃযাচাই: ২৮ নভেম্বর সকাল ১০টা।'],
            ['date' => '2026-11-27', 'title' => 'Indexing লাইভ যাচাই', 'status' => 'done',
             'detail' => '"Not indexed" তালিকার 34টি পেজ লাইভে যাচাই করে 33টিই ইতিমধ্যে indexed পাওয়া গেছে — Pages রিপোর্টটি ছিল stale।'],
            ['date' => '2026-11-27', 'title' => 'Download endpoint noindex', 'status' => 'done',
             'detail' => 'X-Robots-Tag: noindex হেডার + robots.txt-এ Disallow। কমিট 27972664।'],
        ];
    }
}

if (!function_exists('repdoc_seo_log_load')) {
    /**
     * Log entries, newest first. Falls back to the seed entries when the
     * file has not been created yet (nothing is written on load).
     *
     * @return array<int,array{date:string,title:string,detail:string,status:string}>
     */
    function repdoc_seo_log_load(): array
    {
        $file = REPDOC_SEO_LOG_FILE;
        if (is_file($file)) {
            $raw  = @file_get_contents($file);
            $json = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($json) && isset($json['entries']) && is_array($json['entries'])) {
                $entries = [];
                foreach ($json['entries'] as $entry) {
                    if (!is_array($entry)) continue;
                    $entries[] = [
                        'date'   => (string) ($entry['date'] ?? ''),
                        'title'  => (string) ($entry['title'] ?? ''),
                        'detail' => (string) ($entry['detail'] ?? ''),
                        'status' => (string) ($entry['status'] ?? 'done'),
                    ];
                }
                return $entries;
            }
        }
        return repdoc_seo_log_seed();
    }
}

if (!function_exists('repdoc_seo_log_save')) {
    /** @param array<int,array{date:string,title:string,detail:string,status:string}> $entries */
    function repdoc_seo_log_save(array $entries): bool
    {
        $file = REPDOC_SEO_LOG_FILE;
        $dir  = dirname($file);
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }

        $payload = [
            'version'    => 1,
            'updated_at' => time(),
            'entries'    => array_values($entries),
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return false;
        }
        if (@file_put_contents($file, $json . "\n", LOCK_EX) === false) {
            return false;
        }
        @chmod($file, 0600);
        return true;
    }
}
