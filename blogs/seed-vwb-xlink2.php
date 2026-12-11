<?php
declare(strict_types=1);
/** ONE-TIME: VWB backlinks from 3 more guide posts. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-xlink-2026-vwb2') {
    http_response_code(404);
    exit('Not found');
}
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$li = '<li><a href="/blogs/vwb-abedon-guide/">VWB আবেদন ২০২৭-২০২৯ (ভিজিডি কার্ড) — মাসে ৩০ কেজি চালের কার্ডে আবেদনের নিয়ম</a></li>';
$urls = [];
foreach (['warish-sonod-guide', 'mrittu-nibondhon-guide', 'jonmo-nibondhon-hariye-guide'] as $slug) {
    $p = blog_post_by_slug($slug, true);
    if (!$p) { echo "NOT FOUND $slug\n"; continue; }
    $c = (string) $p['content_html'];
    if (strpos($c, '/blogs/vwb-abedon-guide/') !== false) { echo "SKIP $slug already linked\n"; continue; }
    $pos = strpos($c, 'আরও পড়ুন');
    $ulEnd = $pos === false ? false : strpos($c, '</ul>', $pos);
    if ($ulEnd === false) { echo "NO ANCHOR $slug\n"; continue; }
    $c = substr($c, 0, $ulEnd) . $li . substr($c, $ulEnd);
    $d = $p; unset($d['cat_slug'], $d['cat_name']);
    $d['content_html'] = $c;
    $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $p['id'])));
    $saved = blog_admin_save_post($d, (int) $p['id']);
    echo ($saved > 0 ? "LINKED $slug\n" : "SAVE FAILED $slug\n");
    if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $slug . '/');
}
if ($urls) {
    $res = repdoc_indexnow_submit($urls);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
