<?php
declare(strict_types=1);
/** ONE-TIME fix seed — khatian-jachai-guide dead eporcha route, 2026-12-17.
 *  Found by live DB scan in seed-mouja-map-alt-route-20261217: this was the
 *  only live post still pointing readers at eporcha.gov.bd, which Ainul
 *  (@legal) verified dead (DNS not resolving, not linked from land.gov.bd).
 *  Replace with dlrms.land.gov.bd + a dated dead-address warning.
 *  Token-guarded; replace with 404 stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1217-khatian-eporcha') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();

$post = blog_post_by_slug('khatian-jachai-guide', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
$c = (string) $post['content_html'];
$before = $c;

$c = str_replace(
    'সরকারি পোর্টাল ই-পর্চা (eporcha.gov.bd)',
    'সরকারি পোর্টাল ভূমি রেকর্ড ও ম্যাপ সেবা (dlrms.land.gov.bd); পুরনো ই-পর্চা (eporcha.gov.bd) ঠিকানাটি এখন চালু পাওয়া যাচ্ছে না (যাচাই: ১৭ ডিসেম্বর ২০২৬), ওই ঠিকানায় যাবেন না',
    $c
);
$c = str_replace(
    'ই-পর্চা পোর্টালে এলাকা ও নাম দিয়ে অনুসন্ধান করে',
    'dlrms.land.gov.bd পোর্টালে এলাকা, দাগ নম্বর ও মালিকের নাম দিয়ে অনুসন্ধান করে',
    $c
);

if ($c === $before) { echo "SKIP no pattern matched id=" . (int) $post['id'] . "\n"; exit; }

$d = $post;
unset($d['cat_slug'], $d['cat_name']);
$d['content_html'] = $c;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "UPDATED id=$saved\n" : "FAILED\n");
if ($saved > 0) {
    $res = repdoc_indexnow_submit([repdoc_canonical('blogs/khatian-jachai-guide/')]);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
