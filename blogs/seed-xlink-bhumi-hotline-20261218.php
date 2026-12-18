<?php
declare(strict_types=1);
/** ONE-TIME cross-link fix — add mouja-map + bhumi-unnoyon-kor outbound links to bhumi-seba-hotline post (id 81), per @seo review 2026-12-18. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-xlink-2026-1218-hotline') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('bhumi-seba-hotline-obhijog-niyom', true);
if (!$post) { echo "NOT FOUND target\n"; exit; }
$c = (string) $post['content_html'];
$added = [];
foreach (['mouja-map-online-dekha-tolar-niyom', 'bhumi-unnoyon-kor-online-porishodh-guide'] as $slug) {
    if (strpos($c, 'href="/blogs/' . $slug . '/"') !== false) { echo "SKIP linked $slug\n"; continue; }
    $target = blog_post_by_slug($slug, true);
    if (!$target) { echo "NOT FOUND $slug\n"; continue; }
    $li = '<li><a href="/blogs/' . $slug . '/">' . htmlspecialchars((string) $target['title'], ENT_QUOTES, 'UTF-8') . '</a></li>';
    $pos = strpos($c, '<h2>সম্পর্কিত গাইড</h2>');
    if ($pos === false) { echo "NO related heading\n"; exit; }
    $ulEnd = strpos($c, '</ul>', $pos);
    if ($ulEnd === false) { echo "NO ul end\n"; exit; }
    $c = substr($c, 0, $ulEnd) . $li . substr($c, $ulEnd);
    $added[] = $slug;
    echo "ADD $slug\n";
}
if ($added) {
    $d = $post; unset($d['cat_slug'], $d['cat_name']);
    $d['content_html'] = $c;
    $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
    $saved = blog_admin_save_post($d, (int) $post['id']);
    echo ($saved > 0 ? "SAVED id=" . (int) $post['id'] . "\n" : "SAVE FAILED\n");
    if ($saved > 0) {
        $res = repdoc_indexnow_submit([repdoc_canonical('blogs/bhumi-seba-hotline-obhijog-niyom/')]);
        echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }
}
echo "DONE\n";
