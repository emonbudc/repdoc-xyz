<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 23:00 TIN certificate guide 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot23') { http_response_code(404); exit('Not found'); }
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
[{"slug": "tin-certificate-online-khola-ereturn-guide", "title": "TIN সার্টিফিকেট অনলাইনে খোলার নিয়ম ও e-Return প্রস্তুতি", "excerpt": "NBR-এর পোর্টালে বিনামূল্যে e-TIN খোলার ধাপ, প্রয়োজনীয় তথ্য, আর TIN খোলার পর e-Return জমার প্রস্তুতি ও সময়সীমা।", "content_html": "<p>ব্যাংক হিসাব, ট্রেড লাইসেন্স, গাড়ি বা জমি কেনা, ক্রেডিট কার্ড — নানা কাজেই এখন <strong>TIN (Taxpayer Identification Number)</strong> সার্টিফিকেট চাওয়া হয়। জাতীয় রাজস্ব বোর্ডের (NBR) অনলাইন পোর্টালে ঘরে বসেই বিনামূল্যে <strong>e-TIN</strong> খোলা যায়, সার্টিফিকেটও সঙ্গে সঙ্গে ডাউনলোড করা যায়। এই গাইডে কাদের TIN লাগে, অনলাইনে খোলার ধাপ, আর TIN খোলার পর <strong>e-Return</strong> জমার প্রস্তুতি — সব সহজ করে সাজানো হলো।</p>\n<h2>এক নজরে মূল তথ্য</h2>\n<ul>\n<li><strong>কোথায় খুলবেন:</strong> NBR-এর e-TIN পোর্টাল <strong>secure.incometax.gov.bd/TINHome</strong> থেকে।</li>\n<li><strong>খরচ:</strong> অনলাইনে নিবন্ধনে সরকারি ফি নেই — সম্পূর্ণ বিনামূল্যে। দোকান থেকে করালে তারা নিজেদের সেবার টাকা নিতে পারে, সেটি সরকারি ফি নয়।</li>\n<li><strong>কী লাগে:</strong> জাতীয় পরিচয়পত্র (এনআইডি) নম্বর, জন্মতারিখ এবং নিজের নামে নিবন্ধিত সচল মোবাইল নম্বর।</li>\n<li><strong>TIN নম্বর:</strong> ১২ অঙ্কের নম্বর, সাবমিটের পরপরই সার্টিফিকেট ডাউনলোড/প্রিন্ট করা যায়।</li>\n</ul>\n<h2>কাদের TIN লাগে?</h2>\n<p>আয়কর আইন অনুযায়ী করযোগ্য আয় থাকলে করদাতা হিসেবে নিবন্ধন নিতে হয়। এছাড়া নানা সেবা পেতে TIN বা রিটার্ন দাখিলের প্রমাণ (PSR) লাগতে পারে — যেমন ট্রেড লাইসেন্স নেওয়া/নবায়ন, ব্যাংক হিসাব ও ঋণ, জমি-ফ্ল্যাট কেনাবেচা, গাড়ি নিবন্ধন ইত্যাদি। কোন সেবায় ঠিক কী লাগবে তা সেবাভেদে বদলাতে পারে, তাই আবেদনের আগে সংশ্লিষ্ট প্রতিষ্ঠানের শর্ত মিলিয়ে নিন। ব্যবসা শুরু করতে চাইলে <a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a> গাইডটিও কাজে লাগবে।</p>\n<h2>অনলাইনে e-TIN খোলার ধাপ</h2>\n<ul>\n<li><strong>ধাপ ১ — পোর্টালে অ্যাকাউন্ট:</strong> secure.incometax.gov.bd/TINHome খুলে Register-এ ক্লিক করুন। ইউজার আইডি, শক্ত পাসওয়ার্ড, নিরাপত্তা প্রশ্ন ও উত্তর, নিজের সচল মোবাইল নম্বর ও ইমেইল দিয়ে নিবন্ধন করুন।</li>\n<li><strong>ধাপ ২ — মোবাইল যাচাই:</strong> মোবাইলে SMS-এ আসা কোড দিয়ে অ্যাকাউন্ট চালু (Activate) করুন। অন্যের সিম ব্যবহার করলে পরে OTP পেতে সমস্যা হবে — নিজের এনআইডির বিপরীতে নিবন্ধিত নম্বর ব্যবহার করুন।</li>\n<li><strong>ধাপ ৩ — লগইন করে আবেদন:</strong> ইউজার আইডি ও পাসওয়ার্ড দিয়ে Login করে TIN নিবন্ধনের অপশনে যান। করদাতার ধরন (ব্যক্তি/Individual) ও নতুন নিবন্ধন বেছে নিন।</li>\n<li><strong>ধাপ ৪ — তথ্য দিন:</strong> আয়ের প্রধান উৎস ও স্থান, তারপর এনআইডি অনুযায়ী নাম, জন্মতারিখ, পিতা-মাতার নাম ও ঠিকানা হুবহু কার্ডের মতো দিন — তথ্য এনআইডি ডেটাবেজ থেকে যাচাই হয়, ভুল থাকলে আবেদন আটকে যাবে।</li>\n<li><strong>ধাপ ৫ — সার্টিফিকেট ডাউনলোড:</strong> সাবমিটের পর ১২ অঙ্কের TIN তৈরি হয়ে যাবে। View Certificate থেকে PDF ডাউনলোড করে সংরক্ষণ করুন, প্রয়োজনে প্রিন্ট নিন।</li>\n</ul>\n<p>\"এই এনআইডির বিপরীতে আগেই TIN আছে\" এমন বার্তা এলে বুঝবেন আপনার নামে আগেই TIN খোলা হয়েছে — নতুন করে খোলার চেষ্টা না করে পুরনো অ্যাকাউন্ট/সার্টিফিকেট উদ্ধারের চেষ্টা করুন, প্রয়োজনে কর অফিসে যোগাযোগ করুন।</p>\n<h2>TIN খোলার পর: e-Return-এর প্রস্তুতি</h2>\n<p>TIN খোলা মানেই দায়িত্ব শেষ নয়। TIN থাকলে প্রতি করবছরে আয়কর রিটার্ন জমা দেওয়ার বাধ্যবাধকতা আসতে পারে — আয় করযোগ্য সীমার নিচে হলেও অনেক ক্ষেত্রে রিটার্ন (প্রযোজ্য হলে জিরো রিটার্ন) দিতে হয়। রিটার্ন জমা হয় NBR-এর <strong>e-Return</strong> সিস্টেমে (<strong>etaxnbr.gov.bd</strong>), যেখানে TIN, এনআইডি ও এনআইডির সঙ্গে যুক্ত মোবাইল নম্বর দিয়ে আলাদা অ্যাকাউন্ট খুলতে হয়। মনে রাখুন, e-TIN পোর্টালের অ্যাকাউন্ট আর e-Return-এর অ্যাকাউন্ট আলাদা — দুটির লগইন তথ্য আলাদা করে সংরক্ষণ করুন।</p>\n<ul>\n<li><strong>সময়সীমা:</strong> ২০২৬-২৭ করবছরের (১ জুলাই ২০২৫ – ৩০ জুন ২০২৬ আয়) রিটার্নের ক্ষেত্রে প্রকাশিত নির্দেশনা অনুযায়ী <strong>৩১ ডিসেম্বর ২০২৬</strong> পর্যন্ত অতিরিক্ত কর ছাড়াই রিটার্ন জমা দেওয়া যায়; এরপর দেরি অনুযায়ী অতিরিক্ত কর প্রযোজ্য হতে পারে। সর্বশেষ তারিখ NBR-এর নোটিশে মিলিয়ে নিন।</li>\n<li><strong>কাগজপত্র গুছিয়ে রাখুন:</strong> বেতনের বিবরণী, ব্যাংক স্টেটমেন্ট, সঞ্চয়পত্র/বিনিয়োগের কাগজ, উৎসে কর কর্তনের সার্টিফিকেট — যা যা প্রযোজ্য, আগেভাগে গুছিয়ে রাখলে e-Return পূরণ সহজ হয়।</li>\n<li><strong>জিরো রিটার্ন নিয়ে ভুল ধারণা:</strong> \"আয় নেই, তাই রিটার্নও লাগবে না\" — TIN থাকলে এই ধারণা সবসময় ঠিক নয়। নিজের ক্ষেত্রে রিটার্ন লাগবে কিনা নিশ্চিত না হলে কর অফিস বা অভিজ্ঞ কর পরামর্শকের কাছে জেনে নিন।</li>\n<li><strong>সহায়তা:</strong> e-Return সংক্রান্ত সমস্যায় NBR-এর কল সেন্টার <strong>09643 71 71 71</strong> নম্বরে ফোন করা যায় বলে অফিসিয়াল বিজ্ঞপ্তিতে জানানো হয়েছে।</li>\n</ul>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li><strong>ভুয়া ওয়েবসাইট:</strong> শুধু .gov.bd ডোমেইনের অফিসিয়াল পোর্টাল ব্যবহার করুন। e-TIN করে দেওয়ার নামে টাকা চাওয়া পেজ/ওয়েবসাইট থেকে সাবধান — সরকারি নিবন্ধন বিনামূল্যে।</li>\n<li><strong>পাসওয়ার্ড/OTP শেয়ার নয়:</strong> কারও কাছে অ্যাকাউন্টের পাসওয়ার্ড বা মোবাইলে আসা OTP দেবেন না।</li>\n<li><strong>তথ্যের মিল:</strong> এনআইডিতে নাম/জন্মতারিখে ভুল থাকলে আগে সংশোধন করুন, নইলে যাচাই মিলবে না। এ বিষয়ে <a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের কাগজপত্র</a> গাইডটি দেখুন।</li>\n<li><strong>প্রয়োজন ছাড়া TIN নয়:</strong> শুধু \"থাকুক\" ভেবে TIN খুললে পরে প্রতি বছর রিটার্নের ঝামেলা আসতে পারে — প্রয়োজন বুঝে খুলুন।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. অনলাইনে TIN খুলতে কত টাকা লাগে?</summary><p>সরকারি ফি নেই — NBR-এর পোর্টালে অনলাইন নিবন্ধন সম্পূর্ণ বিনামূল্যে। দোকান থেকে করালে তারা সেবার জন্য টাকা নিতে পারে।</p></details><details><summary>২. TIN খুলতে কী কী লাগে?</summary><p>এনআইডি নম্বর, জন্মতারিখ এবং নিজের নামে নিবন্ধিত সচল মোবাইল নম্বর লাগে। তথ্য এনআইডি ডেটাবেজ থেকে যাচাই হয়।</p></details><details><summary>৩. TIN সার্টিফিকেট পেতে কতদিন লাগে?</summary><p>তথ্য ঠিক থাকলে সাবমিটের পরপরই ১২ অঙ্কের TIN তৈরি হয় এবং সার্টিফিকেট সঙ্গে সঙ্গে ডাউনলোড করা যায়।</p></details><details><summary>৪. TIN খুললেই কি রিটার্ন দিতে হবে?</summary><p>TIN থাকলে প্রতি করবছরে রিটার্ন জমার বাধ্যবাধকতা আসতে পারে, আয় করযোগ্য সীমার নিচে হলেও। নিজের ক্ষেত্রে প্রযোজ্য কিনা কর অফিসে জেনে নিন।</p></details><details><summary>৫. e-Return কোথায় জমা দিতে হয়?</summary><p>NBR-এর e-Return সিস্টেম etaxnbr.gov.bd-তে। TIN, এনআইডি ও এনআইডির সঙ্গে যুক্ত মোবাইল নম্বর দিয়ে সেখানে আলাদা অ্যাকাউন্ট খুলতে হয়।</p></details></div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/trade-license-online-korar-niyom/\">ট্রেড লাইসেন্স অনলাইনে করার নিয়ম</a></li><li><a href=\"/blogs/nid-boyosh-songshodhon-kagojpotro-guide/\">জাতীয় পরিচয়পত্রে বয়স সংশোধনের কাগজপত্র</a></li><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ-নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য, কর পরামর্শ নয়। TIN, রিটার্ন ও সময়সীমার সর্বশেষ নির্দেশনা জাতীয় রাজস্ব বোর্ডের (NBR) অফিসিয়াল নোটিশেই প্রযোজ্য হবে।</em></p>", "cover_image": "blogs/uploads/31-tin-certificate-cover.webp", "cover_alt": "TIN সার্টিফিকেট অনলাইনে খোলার নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "TIN সার্টিফিকেট অনলাইনে খোলার নিয়ম | Repdoc", "meta_desc": "TIN সার্টিফিকেট অনলাইনে খোলার নিয়ম: এনআইডি দিয়ে বিনামূল্যে e-TIN, সার্টিফিকেট ডাউনলোড ও e-Return প্রস্তুতি জানুন।", "official_topic": "tin", "related_tool_label": "", "related_tool_url": "", "tags": "TIN সার্টিফিকেট, e-TIN, e-Return, NBR, আয়কর রিটার্ন", "related": ["trade-license-online-korar-niyom", "nid-boyosh-songshodhon-kagojpotro-guide", "bkash-nagad-account-nirapod-rakhar-niyom"]}]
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
