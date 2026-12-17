<?php
declare(strict_types=1);
/** ONE-TIME update seed — mouja map post (id 60) alternative route, 2026-12-17.
 *  Ainul (@legal) verified live: eporcha.gov.bd DNS not resolving / not linked
 *  from land.gov.bd, so that route must NOT be added. Official alternative is
 *  map.land.gov.bd (ভূমি নকশা), Search Menu: বিভাগ/জেলা/থানা-উপজেলা/মৌজা/সিট নং/প্লট.
 *  CEO final check re-verified map.land.gov.bd live 2026-12-17.
 *  Token-guarded; replace with 404 stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-mouja-alt') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }

// Old-guide check: any live post still pointing at eporcha.gov.bd?
$st = $db->prepare("SELECT slug FROM blog_posts WHERE content_html LIKE '%eporcha%'");
$st->execute();
$eporchaPosts = $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
echo 'eporcha_posts=' . count($eporchaPosts) . ($eporchaPosts ? ' ' . implode(',', $eporchaPosts) : '') . "\n";

$post = blog_post_by_slug('mouja-map-online-dekha-tolar-niyom', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
$c = (string) $post['content_html'];

if (strpos($c, 'বিকল্প: ভূমি নকশা পোর্টালে ম্যাপ খোঁজা') !== false) {
    echo "SKIP already updated id=" . (int) $post['id'] . "\n";
    exit;
}

$section = "<h3>বিকল্প: ভূমি নকশা পোর্টালে ম্যাপ খোঁজা</h3>\n"
    . "<p>ভূমি মন্ত্রণালয়ের <strong>\"ভূমি নকশা\"</strong> পোর্টাল (<a href=\"https://map.land.gov.bd/\" rel=\"noopener\">map.land.gov.bd</a>) থেকেও মৌজা ম্যাপ খোঁজা যায়। সেখানে Search Menu-তে <strong>বিভাগ, জেলা, থানা/উপজেলা, মৌজা ও সিট নম্বর</strong> বেছে অনুসন্ধান করলে সংশ্লিষ্ট সিটের নকশা দেখা যায়; <strong>প্লট (দাগ) নম্বর</strong> দিয়েও খোঁজার সুযোগ আছে। সার্টিফাইড কপির আবেদনের জন্য ভূমি রেকর্ড ও ম্যাপ সেবা (dlrms.land.gov.bd) ব্যবহার করুন। পুরনো <strong>eporcha.gov.bd</strong> ঠিকানাটি এখন চালু পাওয়া যাচ্ছে না (যাচাই: ১৭ ডিসেম্বর ২০২৬) — ওই লিংক ধরে ম্যাপ খুঁজতে যাবেন না, উপরের সরকারি ঠিকানাগুলোই ব্যবহার করুন।</p>\n";

$anchor = '<h2>দাগ নম্বর মেলানো</h2>';
if (strpos($c, $anchor) === false) { echo "ANCHOR NOT FOUND\n"; exit; }
$c = str_replace($anchor, $section . $anchor, $c);
$c = str_replace('(যাচাই: ১৬ ডিসেম্বর ২০২৬)', '(যাচাই: ১৭ ডিসেম্বর ২০২৬)', $c);

$d = $post;
unset($d['cat_slug'], $d['cat_name']);
$d['content_html'] = $c;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "UPDATED id=$saved\n" : "FAILED\n");
if ($saved > 0) {
    $res = repdoc_indexnow_submit([repdoc_canonical('blogs/mouja-map-online-dekha-tolar-niyom/')]);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
