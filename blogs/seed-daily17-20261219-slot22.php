<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 22:00 sarkari chakri boyosh hishab 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot22') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['sarkari-seba']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category sarkari-seba id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "sarkari-chakri-boyosh-hishab-niyom", "title": "সরকারি চাকরির আবেদনে বয়স হিসাব করার নিয়ম: কোন তারিখে ধরবে?", "excerpt": "সরকারি চাকরির আবেদনে বয়স বিজ্ঞপ্তির নির্দিষ্ট তারিখে হিসাব হয়। পূর্ণ বয়সের নিয়ম, জন্মতারিখ মেলানো, বয়স ছাড়ের শর্ত ও আবেদনের আগের চেকলিস্ট জানুন।", "content_html": "<p>সরকারি চাকরির আবেদনে সবচেয়ে বেশি বিভ্রান্তি তৈরি হয় <strong>বয়সসীমা</strong> নিয়ে — আবেদনের শেষ তারিখে বয়স ধরবে, নাকি সার্কুলারে দেওয়া নির্দিষ্ট তারিখে? সাধারণ নিয়ম হলো, <strong>নিয়োগ বিজ্ঞপ্তিতে যে তারিখ উল্লেখ থাকে (যেমন ‘১ জানুয়ারি ২০২৭ তারিখে বয়স ১৮–৩২ বছর হতে হবে’), সেই তারিখেই আপনার বয়স হিসাব করা হয়</strong> — আবেদন জমা দেওয়ার দিনে নয়। বয়সসীমা ও বয়স ছাড়ের শর্ত পদ ও সার্কুলারভেদে ভিন্ন হয়, তাই প্রতিটি আবেদনের আগে সংশ্লিষ্ট বিজ্ঞপ্তির শর্তই চূড়ান্ত ধরে যাচাই করুন। এই গাইডে হিসাবের নিয়ম, জন্মতারিখ মেলানো ও আবেদনের আগের চেকলিস্ট সাজানো হলো।</p>\n<h2>বয়স হিসাবের মূল নিয়ম</h2>\n<ul>\n<li><strong>নির্দিষ্ট তারিখ:</strong> বিজ্ঞপ্তিতে ‘অমুক তারিখে বয়স সর্বোচ্চ/সর্বনিম্ন এত বছর’ লেখা থাকলে সেই তারিখ পর্যন্ত পূর্ণ বয়স ধরুন। তারিখ উল্লেখ না থাকলে সাধারণত আবেদনের শেষ তারিখ ধরা হয় — তবে বিজ্ঞপ্তির ভাষাই চূড়ান্ত।</li>\n<li><strong>পূর্ণ বছর:</strong> জন্মদিন পেরোলেই এক বছর পূর্ণ হয়। নির্দিষ্ট তারিখের পরের দিন জন্মদিন হলে সেই বছরটি তখনো পূর্ণ হয়নি।</li>\n<li><strong>উদাহরণ (শুধু হিসাব বোঝার জন্য):</strong> জন্মতারিখ ২ জানুয়ারি ১৯৯৭ হলে ১ জানুয়ারি ২০২৭ তারিখে বয়স ২৯ বছর পূর্ণ (৩০তম জন্মদিন পরের দিন)। আবার জন্মতারিখ ১ জানুয়ারি ১৯৯৭ হলে ওই তারিখেই ৩০ বছর পূর্ণ। এক দিনের পার্থক্যেই যোগ্যতা বদলে যেতে পারে।</li>\n<li><strong>সর্বনিম্ন ও সর্বোচ্চ দুটোই:</strong> শুধু সর্বোচ্চ সীমা নয়, সর্বনিম্ন বয়সের শর্তও মিলতে হবে।</li>\n</ul>\n<h2>জন্মতারিখ কোন কাগজ থেকে ধরবেন</h2>\n<p>আবেদন ফরমে জন্মতারিখ সাধারণত <strong>এসএসসি/সমমানের সনদ</strong> অনুযায়ী বসাতে হয় এবং জাতীয় পরিচয়পত্রের (NID) তারিখের সঙ্গে মিল থাকা জরুরি। সনদ ও NID-তে তারিখ আলাদা থাকলে আবেদনের আগেই সংশোধনের উদ্যোগ নিন — ভুল তারিখে আবেদন করলে যাচাইয়ের ধাপে বাতিল হওয়ার ঝুঁকি থাকে। এফিডেভিট দিয়ে বয়স প্রমাণ সাধারণত গ্রহণ করা হয় না; বিজ্ঞপ্তিতে যা বলা আছে সেটাই মানুন। জাতীয় পরিচয়পত্রে বয়স/জন্মতারিখ সংশোধনের কাগজপত্র জানতে দেখুন <a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্র</a>।</p>\n<h2>বয়স ছাড় (শিথিলতা) কারা পেতে পারেন</h2>\n<p>কিছু ক্ষেত্রে বিজ্ঞপ্তিতে নির্দিষ্ট শ্রেণির প্রার্থীদের জন্য বয়স ছাড়ের কথা থাকে — যেমন মুক্তিযোদ্ধার সন্তান/নাতি-নাতনি, প্রতিবন্ধী প্রার্থী বা বিভাগীয় প্রার্থী। <strong>কে, কত বছর ছাড় পাবেন তা সার্কুলারভেদে ভিন্ন</strong> এবং প্রমাণপত্রসহ শর্ত মেনে আবেদন করতে হয়। নিজের ক্ষেত্রে ছাড় প্রযোজ্য কি না, বিজ্ঞপ্তির সংশ্লিষ্ট অনুচ্ছেদ পড়ে নিশ্চিত হোন; অনুমান করে ছাড় ধরে আবেদন করবেন না।</p>\n<h2>আবেদনের আগে যাচাই চেকলিস্ট</h2>\n<ul>\n<li>বিজ্ঞপ্তিতে বয়স হিসাবের <strong>নির্দিষ্ট তারিখ</strong> ও সর্বনিম্ন–সর্বোচ্চ সীমা নোট করুন।</li>\n<li>এসএসসি সনদ ও NID-র জন্মতারিখ একই কি না মিলিয়ে নিন।</li>\n<li>নির্দিষ্ট তারিখে পূর্ণ বয়স হিসাব করুন — জন্মদিন ওই তারিখের আগে না পরে, খেয়াল করুন।</li>\n<li>বয়স ছাড়ের শর্ত থাকলে প্রমাণপত্র হাতে আছে কি না যাচাই করুন।</li>\n<li>ছবি ও স্বাক্ষরের সাইজ বিজ্ঞপ্তি অনুযায়ী ঠিক করুন — দেখুন <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li>ফি পরিশোধের আগে সব তথ্য আবার পড়ুন; ফি দেওয়ার ধাপ জানতে দেখুন <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ ভুল যেগুলো এড়াবেন</h2>\n<ul>\n<li>আবেদনের দিনের বয়স ধরে হিসাব করা, অথচ বিজ্ঞপ্তিতে অন্য তারিখ দেওয়া।</li>\n<li>চলতি বছর থেকে জন্মসাল বিয়োগ করে বয়স বের করা — জন্মদিন পেরিয়েছে কি না না দেখা।</li>\n<li>NID ও সনদের তারিখ না মিলিয়ে আবেদন করে ফেলা।</li>\n<li>বয়স ছাড় পাবেন ধরে নিয়ে শর্ত না পড়া।</li>\n</ul>\n<p>সন্দেহ থাকলে আবেদনের আগেই সংশ্লিষ্ট নিয়োগকারী প্রতিষ্ঠান বা বাংলাদেশ সরকারি কর্ম কমিশনের (BPSC) অফিসিয়াল বিজ্ঞপ্তি দেখে নিন। নিচের সরকারি সেবা ও তথ্যসূত্র অংশে অফিসিয়াল লিংক দেওয়া আছে।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. বয়স কোন তারিখে হিসাব করা হয়?</summary><p>নিয়োগ বিজ্ঞপ্তিতে উল্লেখ করা নির্দিষ্ট তারিখে। তারিখ উল্লেখ না থাকলে সাধারণত আবেদনের শেষ তারিখ ধরা হয়। প্রতিটি সার্কুলারের ভাষাই চূড়ান্ত, তাই আবেদনের আগে বিজ্ঞপ্তিটি পড়ে নিন।</p></details>\n<details><summary>২. জন্মতারিখ কোন কাগজ অনুযায়ী বসাব?</summary><p>সাধারণত এসএসসি/সমমানের সনদ অনুযায়ী, এবং NID-র তারিখের সঙ্গে মিল থাকতে হবে। অমিল থাকলে আবেদনের আগে সংশোধনের উদ্যোগ নিন।</p></details>\n<details><summary>৩. বয়স ছাড় কারা পান?</summary><p>বিজ্ঞপ্তিতে উল্লেখ থাকলে নির্দিষ্ট শ্রেণির প্রার্থীরা (যেমন মুক্তিযোদ্ধা পরিবার, প্রতিবন্ধী বা বিভাগীয় প্রার্থী) ছাড় পেতে পারেন। পরিমাণ ও শর্ত সার্কুলারভেদে ভিন্ন — বিজ্ঞপ্তির শর্ত পড়ে নিশ্চিত হোন।</p></details>\n<details><summary>৪. এক দিনের জন্য বয়স বেশি হলে কি আবেদন করা যাবে?</summary><p>সাধারণত না। নির্দিষ্ট তারিখে সর্বোচ্চ সীমার বেশি বয়স হলে যোগ্য ধরা হয় না, যদি না বিজ্ঞপ্তিতে ছাড়ের শর্ত থাকে।</p></details>\n<details><summary>৫. এফিডেভিট দিয়ে বয়স প্রমাণ করা যায় কি?</summary><p>সাধারণত এফিডেভিট বয়সের প্রমাণ হিসেবে গ্রহণ করা হয় না। সনদ ও NID-র তারিখ ঠিক রাখাই নিরাপদ পথ।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul>\n<li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li>\n<li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম (KB অনুযায়ী)</a></li>\n<li><a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের প্রয়োজনীয় কাগজপত্র</a></li>\n</ul>", "cover_image": "blogs/uploads/81-chakri-boyosh-hishab-cover.webp", "cover_alt": "চাকরির আবেদনে বয়স হিসাব গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "সরকারি চাকরির আবেদনে বয়স হিসাবের নিয়ম | Repdoc", "meta_desc": "চাকরির আবেদনে বয়স কোন তারিখে হিসাব হয়, সনদ-NID জন্মতারিখ মেলানো ও বয়স ছাড়ের শর্ত — আবেদনের আগে যাচাইয়ের পুরো নিয়ম জানুন।", "official_topic": "chakri", "related_tool_label": "", "related_tool_url": "", "tags": "সরকারি চাকরি বয়স হিসাব, চাকরির আবেদনে বয়সসীমা, বয়স ছাড়, জন্মতারিখ যাচাই, নিয়োগ বিজ্ঞপ্তি", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "chobir-size-komano-kb-niyom", "nid-boyosh-songshodhon-kagojpotro-guide"]}]
POSTS_JSON;
$posts = json_decode($postsJson, true);
if (!is_array($posts)) { echo "JSON DECODE FAILED\n"; exit; }
$urls = [];
foreach ($posts as $p) {
    $related = $p['related'] ?? []; unset($p['related'], $p['cat']);
    if (empty($p['official_topic'])) unset($p['official_topic']);
    $p['category_id'] = $catId;
    $p['published_at'] = date('Y-m-d H:i:s');
    $st = $db->prepare('SELECT id FROM blog_posts WHERE slug = ?');
    $st->execute([$p['slug']]);
    $existing = (int) ($st->fetchColumn() ?: 0);
    if ($existing > 0) echo "exists " . $p['slug'] . " id=$existing\n";
    else { $id = blog_admin_save_post($p, 0); echo ($id > 0 ? "created " . $p['slug'] . " id=$id\n" : "FAILED " . $p['slug'] . "\n"); }
    $urls[] = repdoc_canonical('blogs/' . $p['slug'] . '/');
    $newLi = '<li><a href="/blogs/' . $p['slug'] . '/">' . $p['title'] . '</a></li>';
    foreach ($related as $slug) {
        $post = blog_post_by_slug($slug, true);
        if (!$post) { echo "NOT FOUND $slug\n"; continue; }
        $c = (string) $post['content_html'];
        if (strpos($c, 'href="/blogs/' . $p['slug'] . '/"') !== false) { echo "SKIP linked $slug\n"; continue; }
        $pos = strpos($c, '<h2>সম্পর্কিত গাইড</h2>');
        if ($pos === false) $pos = strpos($c, '<h2>আরও পড়ুন</h2>');
        if ($pos !== false) {
            $ulEnd = strpos($c, '</ul>', $pos);
            if ($ulEnd === false) continue;
            $c = substr($c, 0, $ulEnd) . $newLi . substr($c, $ulEnd);
        } else $c .= "\n<h2>সম্পর্কিত গাইড</h2>\n<ul>" . $newLi . '</ul>' . "\n";
        $d = $post; unset($d['cat_slug'], $d['cat_name']);
        $d['content_html'] = $c;
        $d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
        $saved = blog_admin_save_post($d, (int) $post['id']);
        echo ($saved > 0 ? "BACKLINK $slug\n" : "SAVE FAILED $slug\n");
        if ($saved > 0) $urls[] = repdoc_canonical('blogs/' . $slug . '/');
    }
}
$urls[] = repdoc_canonical('blogs/category/sarkari-seba/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
