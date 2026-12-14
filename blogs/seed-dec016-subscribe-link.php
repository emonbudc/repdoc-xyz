<?php
declare(strict_types=1);
/** ONE-TIME update (DEC-016, 2026-12-15): add a descriptive internal
 *  link from the bdris-tools-ki post to the subscription page.
 *  Idempotent: skips if the link already exists. Stub to 404 after
 *  the live run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-dec016-sub-link') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('bdris-tools-ki', true);
if (!$post) { echo "NOT FOUND\n"; exit; }

$html = (string) ($post['content_html'] ?? '');
if (str_contains($html, 'public/subscribe')) {
    echo "ALREADY LINKED\nDONE\n";
    exit;
}
$para = '<p>BDRIS Tools ব্যবহারে সক্রিয় সাবস্ক্রিপশন লাগে — <a href="/public/subscribe/">Repdoc সাবস্ক্রিপশন প্ল্যান, দাম ও পেমেন্টের নিয়ম দেখুন</a>।</p>';
$new = preg_replace('/(আজই শুরু করুন:.*?<\/p>)/su', '$1' . $para, $html, 1, $n) ?? $html;
if ($n === 0) {
    $new = $html . $para;
    echo "appended at end\n";
} else {
    echo "inserted after start-cta\n";
}
$d = $post;
unset($d['cat_slug'], $d['cat_name']);
$d['content_html'] = $new;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "UPDATED\n" : "FAILED\n");
$after = blog_post_by_slug('bdris-tools-ki', true);
echo 'subscribe links: ' . substr_count((string) $after['content_html'], 'public/subscribe') . "\n";
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/bdris-tools-ki/'), repdoc_canonical('public/subscribe/')]);
echo 'indexnow: ' . json_encode($res) . "\nDONE\n";
