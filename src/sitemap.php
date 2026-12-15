<?php
declare(strict_types=1);

/**
 * Repdoc — dynamic XML sitemap.
 *
 * Merges the static page registry with the live template catalogue, so new
 * files appear in /sitemap.xml as soon as they are published. Gated tools and
 * admin pages are excluded by the registry's `sitemap` flag.
 *
 * DEC-021 (owner-approved 2026-12-15): the blog lives in its own
 * /sitemap-blog.xml so Search Console reports blog discovery separately.
 * Both files come from this one generator, partitioned by URL path —
 * scope 'blog' carries only /blogs/ URLs, scope 'main' everything else —
 * so no URL can be lost or duplicated between the two.
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/filemeta.php';
require_once __DIR__ . '/templates.php';

if (!function_exists('repdoc_sitemap_entries')) {
    /**
     * @return array<int,array{loc:string,lastmod:string,changefreq:string,priority:string,images:array<int,array{loc:string,title:string,caption:string}>}>
     */
    function repdoc_sitemap_entries(string $scope = 'main'): array
    {
        $entries = [];

        foreach (repdoc_page_registry() as $page) {
            if (empty($page['sitemap'])) continue;
            if (!repdoc_seo_page_indexable((string) $page['path'])) continue;

            $file = REPDOC_ROOT . '/' . ltrim((string) $page['file'], '/');
            $lastmod = is_file($file) ? date('Y-m-d', (int) filemtime($file)) : date('Y-m-d');
            $images = [];
            if (!empty($page['images']) && is_array($page['images'])) {
                foreach ($page['images'] as $image) {
                    $path = (string) ($image['path'] ?? '');
                    if ($path === '') continue;
                    $images[] = [
                        'loc'     => repdoc_canonical($path),
                        'title'   => (string) ($image['title'] ?? ''),
                        'caption' => (string) ($image['caption'] ?? ''),
                    ];
                }
            } elseif (!empty($page['image'])) {
                $images[] = [
                    'loc'     => repdoc_canonical((string) $page['image']),
                    'title'   => (string) $page['label'] . ' — Repdoc',
                    'caption' => (string) $page['label'],
                ];
            }

            $entries[] = [
                'loc'        => repdoc_canonical((string) $page['path']),
                'lastmod'    => $lastmod,
                'changefreq' => (string) ($page['changefreq'] ?? 'monthly'),
                'priority'   => (string) ($page['priority'] ?? '0.5'),
                'images'     => $images,
            ];
        }

        // Blog: categories (only ones holding published posts) + every
        // published post. Tags, search and pagination never enter here.
        if (is_file(__DIR__ . '/blog.php')) {
            require_once __DIR__ . '/blog.php';
            try {
                blog_ensure_tables();
                $db = repdoc_db();
                $rows = [];
                if ($db) {
                    $rows = $db->query("SELECT slug, title, cover_image, cover_alt, category_id, updated_at FROM blog_posts WHERE status = 'published' ORDER BY published_at DESC")->fetchAll(PDO::FETCH_ASSOC);
                }
                // Real lastmod (DEC-021): a category / the blog index last
                // changed when its newest published post was updated —
                // never an artificial "today".
                $latestByCategory = [];
                $latestBlog = 0;
                foreach ($rows as $p) {
                    $ts = (int) strtotime((string) ($p['updated_at'] ?? ''));
                    if ($ts > $latestBlog) $latestBlog = $ts;
                    $cid = (int) ($p['category_id'] ?? 0);
                    if ($cid > 0 && $ts > (int) ($latestByCategory[$cid] ?? 0)) {
                        $latestByCategory[$cid] = $ts;
                    }
                }
                if ($latestBlog > 0) {
                    foreach ($entries as &$entry) {
                        if ($entry['loc'] === repdoc_canonical('blogs/')) {
                            $entry['lastmod'] = date('Y-m-d', $latestBlog);
                        }
                    }
                    unset($entry);
                }
                foreach (blog_categories() as $cat) {
                    if ((int) ($cat['post_count'] ?? 0) < 1) continue;
                    $catLatest = (int) ($latestByCategory[(int) $cat['id']] ?? 0);
                    $entries[] = [
                        'loc'        => repdoc_canonical('blogs/category/' . $cat['slug'] . '/'),
                        'lastmod'    => $catLatest > 0 ? date('Y-m-d', $catLatest) : date('Y-m-d'),
                        'changefreq' => 'weekly',
                        'priority'   => '0.6',
                        'images'     => [],
                    ];
                }
                if ($db) {
                    foreach ($rows as $p) {
                        $images = [];
                        if (!empty($p['cover_image'])) {
                            $images[] = [
                                'loc'     => repdoc_canonical((string) $p['cover_image']),
                                'title'   => (string) $p['title'],
                                'caption' => (string) ($p['cover_alt'] ?? ''),
                            ];
                        }
                        $entries[] = [
                            'loc'        => repdoc_canonical('blogs/' . $p['slug'] . '/'),
                            'lastmod'    => date('Y-m-d', (int) strtotime((string) ($p['updated_at'] ?? 'now'))),
                            'changefreq' => 'monthly',
                            'priority'   => '0.7',
                            'images'     => $images,
                        ];
                    }
                }
            } catch (Throwable $e) {}
        }

        foreach (repdoc_template_index()['files'] as $row) {
            // Bijoy variants are consolidated into their Unicode base
            // page (2026-12-06): the -bijoy showcase URL 301s to the base
            // page, so it stays out of the sitemap. The file itself
            // remains on disk, offered as a second download there.
            if (str_ends_with((string) ($row['slug'] ?? ''), '-bijoy')) {
                continue;
            }
            $lastmod = (int) ($row['mtime'] ?? 0);
            $images = [];
            $social = repdoc_template_social_image($row);
            if (!empty($social['url']) && !str_ends_with((string) $social['url'], '/src/assets/image/og-cover.png')) {
                $images[] = [
                    'loc'     => (string) $social['url'],
                    'title'   => (string) ($row['title'] ?? $row['name']),
                    'caption' => repdoc_template_trim((string) ($row['description'] ?? ''), 160),
                ];
            }

            $entries[] = [
                'loc'        => (string) $row['canonical'],
                'lastmod'    => $lastmod > 0 ? date('Y-m-d', $lastmod) : date('Y-m-d'),
                'changefreq' => 'monthly',
                'priority'   => '0.6',
                'images'     => $images,
            ];
        }

        // Partition by path (DEC-021): 'blog' = /blogs/ only, 'main' = the
        // rest. Filtering the one full list guarantees the two files sum
        // to the whole with zero overlap. 'all' is for internal callers
        // (IndexNow, admin count, SEO audit) that need every public URL.
        if ($scope === 'all') return $entries;
        $wantBlog = $scope === 'blog';
        return array_values(array_filter($entries, static function (array $entry) use ($wantBlog): bool {
            $path = (string) parse_url($entry['loc'], PHP_URL_PATH);
            return str_starts_with($path, '/blogs/') === $wantBlog;
        }));
    }
}

if (!function_exists('repdoc_sitemap_xml')) {
    function repdoc_sitemap_xml(string $scope = 'main'): string
    {
        $esc = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        foreach (repdoc_sitemap_entries($scope) as $entry) {
            $out .= "  <url>\n";
            $out .= '    <loc>' . $esc($entry['loc']) . "</loc>\n";
            $out .= '    <lastmod>' . $esc($entry['lastmod']) . "</lastmod>\n";
            $out .= '    <changefreq>' . $esc($entry['changefreq']) . "</changefreq>\n";
            $out .= '    <priority>' . $esc($entry['priority']) . "</priority>\n";
            foreach ($entry['images'] as $image) {
                $out .= "    <image:image>\n";
                $out .= '      <image:loc>' . $esc($image['loc']) . "</image:loc>\n";
                if ($image['title'] !== '') {
                    $out .= '      <image:title>' . $esc($image['title']) . "</image:title>\n";
                }
                if ($image['caption'] !== '') {
                    $out .= '      <image:caption>' . $esc($image['caption']) . "</image:caption>\n";
                }
                $out .= "    </image:image>\n";
            }
            $out .= "  </url>\n";
        }

        $out .= "</urlset>\n";
        return $out;
    }
}
