<?php
declare(strict_types=1);
/** ONE-TIME seed — create চাকরি ও ভর্তি (chakri-bhorti) category, move job/admission posts. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1226-chakri-cat') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }

$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['chakri-bhorti']);
$catId = (int) ($st->fetchColumn() ?: 0);
if ($catId === 0) {
    $st = $db->prepare('SELECT sort_order FROM blog_categories WHERE slug = ?');
    $st->execute(['sarkari-seba']);
    $after = (int) ($st->fetchColumn() ?: 0);
    $db->prepare('UPDATE blog_categories SET sort_order = sort_order + 1 WHERE sort_order > ?')->execute([$after]);
    $db->prepare('INSERT INTO blog_categories (slug, name_bn, description, sort_order) VALUES (?, ?, ?, ?)')
        ->execute(['chakri-bhorti', 'চাকরি ও ভর্তি', 'সরকারি চাকরির নিয়োগ বিজ্ঞপ্তি, আবেদনের নিয়ম, বিশ্ববিদ্যালয় ও স্কুল-কলেজ ভর্তি গাইড — ধাপে ধাপে বাংলা নির্দেশিকা।', $after + 1]);
    $catId = (int) $db->lastInsertId();
    echo "category created id=$catId\n";
} else {
    echo "category exists id=$catId\n";
}

$slugs = [
    'bepza-niyog-abedon-niyom-2026',
    'bpsc-non-cadre-niyog-abedon-niyom-2026',
    'buet-bhorti-abedon-niyom-2026-27',
    'chattogram-bishwabidyaloy-bhorti-abedon-niyom',
    'civil-surgeon-sylhet-niyog-abedon-niyom',
    'dak-bibhag-niyog-abedon-niyom-2026',
    'dudok-niyog-abedon-niyom-2026',
    'gst-guccho-bhorti-abedon-niyom-2026',
    'medical-bhorti-folafol-jachai-niyom',
    'nsi-niyog-abedon-niyom-2026',
    'nu-honours-bhorti-abedon-niyom',
    'pani-unnyon-board-niyog-abedon-niyom',
    'police-cadet-si-abedon-niyom-2026',
    'prathomik-bidyaloy-bhorti-kagojpotro-guide',
    'prathomik-shikkhok-niyog-abedon-niyom',
    'sarkari-chakri-boyosh-hishab-niyom',
    'sarkari-school-bhorti-folafol-jachai-niyom',
    'school-bhorti-lottery-folafol-jachai-niyom',
    'sust-bhorti-abedon-niyom-2026-27',
    'teletalk-chakrir-abedon-fee-porishodh-niyom',
];

$urls = [repdoc_canonical('blogs/category/chakri-bhorti/'), repdoc_canonical('blogs/')];
$moved = 0;
foreach ($slugs as $slug) {
    $post = blog_post_by_slug($slug, true);
    if (!$post) { echo "NOT FOUND $slug\n"; continue; }
    $c = str_replace('/blogs/category/sarkari-seba/', '/blogs/category/chakri-bhorti/', (string) $post['content_html']);
    $c = str_replace('/blogs/category/updates/', '/blogs/category/chakri-bhorti/', $c);
    $d = $post;
    unset($d['cat_slug'], $d['cat_name']);
    $d['category_id'] = $catId;
    $d['content_html'] = $c;
    $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
    $saved = blog_admin_save_post($d, (int) $post['id']);
    if ($saved > 0) { $moved++; echo "MOVED $slug\n"; $urls[] = repdoc_canonical('blogs/' . $slug . '/'); }
    else echo "SAVE FAILED $slug\n";
}
echo "moved=$moved/" . count($slugs) . "\n";
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
