<?php
declare(strict_types=1);
/** ONE-TIME update (2026-12-12 evening, owner order): BDRIS grace
 *  shortened from 2026-12-19 to 2026-12-13 23:59. Update grace
 *  dates in bdris-tools-ki (id 33) + bdris-tools-bebohar-guide
 *  (id 36). Idempotent. Stub to 404 after the live run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-bdris-grace') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();

$subs = [
    ['/১৯ ডিসেম্বর/', '১৩ ডিসেম্বর'],
    ['/২০ ডিসেম্বর থেকে/', '১৪ ডিসেম্বর থেকে'],
    ['/19 December 2026/', '13 December 2026'],
    ['/7-day grace/', 'grace'],
    ['/৭ দিনের গ্রেস/', 'গ্রেস'],
];

foreach (['bdris-tools-ki', 'bdris-tools-bebohar-guide'] as $slug) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "$slug NOT FOUND\n"; continue; }
    $d = $post;
    unset($d['cat_slug'], $d['cat_name']);
    $total = 0;
    foreach (['title', 'meta_title', 'meta_desc', 'excerpt', 'content_html'] as $field) {
        $val = (string) ($d[$field] ?? '');
        foreach ($subs as [$pat, $rep]) {
            $val = preg_replace($pat, $rep, $val, -1, $n) ?? $val;
            if ($n > 0) { echo "$slug $field: $n x $pat\n"; $total += $n; }
        }
        $d[$field] = $val;
    }
    echo "$slug replacements: $total\n";
    if ($total > 0) {
        $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
        $saved = blog_admin_save_post($d, (int) $post['id']);
        echo ($saved > 0 ? "$slug UPDATED\n" : "$slug FAILED\n");
    }
    $after = blog_post_by_slug($slug, true);
    $blob = implode("\n", [(string) $after['title'], (string) $after['meta_desc'], (string) $after['excerpt'], strip_tags((string) $after['content_html'])]);
    echo "$slug ১৯ ডিসেম্বর remaining: " . substr_count($blob, '১৯ ডিসেম্বর') . "\n";
    echo "$slug ১৩ ডিসেম্বর mentions: " . substr_count($blob, '১৩ ডিসেম্বর') . "\n";
}
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/bdris-tools-ki/'), repdoc_canonical('blogs/bdris-tools-bebohar-guide/')]);
echo 'indexnow: ' . json_encode($res) . "\nDONE\n";
