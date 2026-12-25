<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 20:00 dak bibhag niyog 2026-12-25. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1225-slot20') { http_response_code(404); exit('Not found'); }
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
[{"slug": "dak-bibhag-niyog-abedon-niyom-2026", "title": "ডাক বিভাগ নিয়োগ বিজ্ঞপ্তি ২০২৬: ৪৯০ পদে আবেদনের নিয়ম ও শেষ তারিখ", "excerpt": "ডাক বিভাগ কেন্দ্রীয় সার্কেলে ৪৯০ পদে নিয়োগ: কোন গ্রেডে কত ফি, বয়স ও যোগ্যতা, pmgcc.teletalk.com.bd-এ আবেদনের ধাপ ও SMS ফি জমার নিয়ম।", "content_html": "<p>বাংলাদেশ ডাক বিভাগের <strong>পোস্টমাস্টার জেনারেলের কার্যালয়, কেন্দ্রীয় সার্কেল, ঢাকা</strong> দুটি আলাদা নিয়োগ বিজ্ঞপ্তিতে মোট <strong>৪৯০ পদে</strong> নিয়োগ দিচ্ছে। একটি বিজ্ঞপ্তিতে ১৪–১৬তম গ্রেডের ৮ ক্যাটাগরিতে ১৯৫টি পদ, অন্যটিতে ১৭–২০তম গ্রেডের ১১ ক্যাটাগরিতে ২৯৫টি পদ। আবেদন শুরু হয়েছে <strong>৩০ নভেম্বর ২০২৬ সকাল ১০টায়</strong> এবং শেষ সময় <strong>৩০ ডিসেম্বর ২০২৬ বিকেল ৫টা</strong> — আবেদন শুধু অনলাইনে, টেলিটকের অফিসিয়াল পোর্টালে। এই গাইডে কোন গ্রেডে কত ফি, বয়স ও যোগ্যতার সাধারণ শর্ত, ধাপে ধাপে আবেদন এবং ফি জমার SMS নিয়ম সাজানো হয়েছে। পদভিত্তিক যোগ্যতা ও কোন জেলার প্রার্থী কোন অফিসে আবেদন করতে পারবেন, তা বিজ্ঞপ্তিতে পদ/অফিসভেদে আলাদা — আবেদনের আগে অফিসিয়াল বিজ্ঞপ্তিতে নিজের পদ ও জেলা মিলিয়ে নেওয়া বাধ্যতামূলক।</p>\n<h2>এক নজরে নিয়োগ</h2>\n<ul>\n<li><strong>প্রতিষ্ঠান:</strong> পোস্টমাস্টার জেনারেলের কার্যালয়, কেন্দ্রীয় সার্কেল, ঢাকা (বাংলাদেশ ডাক বিভাগ)।</li>\n<li><strong>মোট পদ:</strong> ৪৯০টি — ১৪–১৬তম গ্রেডে ১৯৫টি (৮ ক্যাটাগরি) এবং ১৭–২০তম গ্রেডে ২৯৫টি (১১ ক্যাটাগরি)।</li>\n<li><strong>আবেদনের সময়:</strong> ৩০ নভেম্বর ২০২৬ সকাল ১০টা থেকে ৩০ ডিসেম্বর ২০২৬ বিকেল ৫টা পর্যন্ত, শুধু অনলাইনে।</li>\n<li><strong>আবেদন পোর্টাল:</strong> pmgcc.teletalk.com.bd — এই নিয়োগের একমাত্র অফিসিয়াল আবেদন মাধ্যম; অন্য কোনো সাইট থেকে আবেদন করবেন না।</li>\n<li><strong>বয়স:</strong> ৩০ ডিসেম্বর ২০২৬ তারিখে ১৮ থেকে ৩২ বছরের মধ্যে হতে হবে; বয়স প্রমাণে এফিডেভিট গ্রহণ করা হবে না বলে বিজ্ঞপ্তিতে উল্লেখ আছে। বয়সের হিসাবের নিয়ম দেখুন: <a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a>।</li>\n</ul>\n<h2>যোগ্যতা: পদভেদে আলাদা</h2>\n<p>পদভেদে শিক্ষাগত যোগ্যতা অষ্টম শ্রেণি থেকে স্নাতক পর্যন্ত হতে পারে — সাধারণভাবে উচ্চ গ্রেডের পদে স্নাতক/এইচএসসি এবং নিচের গ্রেডের পদে এসএসসি বা অষ্টম শ্রেণি চাওয়া হয়েছে; কোনো কোনো পদে টাইপিং দক্ষতা, ড্রাইভিং লাইসেন্স বা অভিজ্ঞতার মতো বাড়তি শর্তও থাকতে পারে। এছাড়া প্রতিটি পদের শূন্যপদ নির্দিষ্ট অফিসের অধীনে, এবং সেই অফিসের আওতাভুক্ত জেলার স্থায়ী বাসিন্দারাই সাধারণত আবেদন করতে পারেন। তাই ফরম পূরণের আগে অফিসিয়াল বিজ্ঞপ্তিতে <strong>পদের নাম, গ্রেড, যোগ্যতা ও আবেদনযোগ্য জেলা</strong> — এই চারটি জিনিস নিজের ক্ষেত্রে মিলিয়ে নিন। ভুল পদ/অফিসে আবেদন করলে ফি জমা দিলেও আবেদন বাতিল হতে পারে।</p>\n<h2>আবেদন ফি কত</h2>\n<ul>\n<li><strong>১৪–১৬তম গ্রেডের পদ:</strong> পরীক্ষার ফি ও টেলিটক সার্ভিস চার্জসহ মোট <strong>১১২ টাকা</strong>; অনগ্রসর শ্রেণির প্রার্থীদের জন্য মোট <strong>৫৬ টাকা</strong>।</li>\n<li><strong>১৭–২০তম গ্রেডের পদ:</strong> সব প্রার্থীর জন্য মোট <strong>৫৬ টাকা</strong> (অনগ্রসর শ্রেণির প্রার্থীদের ক্ষেত্রেও একই)।</li>\n<li>ফি জমা দিতে হবে <strong>টেলিটক প্রিপেইড নম্বর থেকে SMS</strong> পাঠিয়ে; ফরম জমার পর সর্বোচ্চ <strong>৭২ ঘণ্টার মধ্যে</strong> ফি না দিলে আবেদন গৃহীত হবে না। শেষ দিন ৩০ ডিসেম্বর বিকেল ৫টার মধ্যে ফরম জমা দিয়ে User ID পেলে পরবর্তী ৭২ ঘণ্টার মধ্যে ফি দেওয়া যাবে। টেলিটক ফি পরিশোধের সাধারণ নিয়ম: <a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a>।</li>\n</ul>\n<h2>অনলাইনে আবেদনের ধাপ</h2>\n<ol>\n<li>ব্রাউজারে অফিসিয়াল পোর্টাল <strong>pmgcc.teletalk.com.bd</strong>-এ যান এবং Application Form অপশনে ক্লিক করুন।</li>\n<li>আপনার গ্রেডের বিজ্ঞপ্তি বেছে <strong>পদ ও অফিস</strong> নির্বাচন করুন — নিজের জেলা সেই অফিসের আওতায় আছে কি না আগে যাচাই করুন।</li>\n<li>ব্যক্তিগত তথ্য, শিক্ষাগত যোগ্যতা ও ঠিকানা সঠিকভাবে পূরণ করুন; সরকারি/আধা-সরকারি/স্বায়ত্তশাসিত প্রতিষ্ঠানে কর্মরত হলে কর্তৃপক্ষের অনুমতি নিয়ে বিভাগীয় প্রার্থী হিসেবে আবেদনের শর্ত বিজ্ঞপ্তিতে দেখে নিন।</li>\n<li>ছবি আপলোড করুন <strong>৩০০×৩০০ পিক্সেল, সর্বোচ্চ ১০০ কিলোবাইট</strong> এবং স্বাক্ষর <strong>৩০০×৮০ পিক্সেল, সর্বোচ্চ ৬০ কিলোবাইট</strong> মাপে। ছবির সাইজ কমানোর নিয়ম: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ কমানোর নিয়ম</a>।</li>\n<li>সব তথ্য মিলিয়ে Submit করুন এবং <strong>Applicant's Copy</strong> ডাউনলোড করে সংরক্ষণ করুন — এতে থাকা <strong>User ID</strong> ফি জমার সময় লাগবে। ফি জমার পর তথ্য বদলানো যায় না, তাই জমার আগে Applicant's Copy ভালো করে যাচাই করুন।</li>\n</ol>\n<h2>ফি জমার SMS নিয়ম</h2>\n<ol>\n<li>টেলিটক প্রিপেইড নম্বর থেকে প্রথম SMS: <strong>PMGCC</strong> লিখে স্পেস দিয়ে <strong>User ID</strong> পাঠান <strong>16222</strong> নম্বরে। ফিরতি SMS-এ আপনার নাম, ফির পরিমাণ ও একটি PIN আসবে।</li>\n<li>দ্বিতীয় SMS: <strong>PMGCC Yes PIN</strong> লিখে একই 16222 নম্বরে পাঠান।</li>\n<li>ফি কেটে নেওয়ার নিশ্চিতকরণ SMS এলে আবেদন সম্পূর্ণ হবে; সেই SMS ও Applicant's Copy পরীক্ষা পর্যন্ত সংরক্ষণ করুন।</li>\n</ol>\n<p>আবেদনে সমস্যা হলে টেলিটক নম্বর থেকে <strong>121</strong>-এ যোগাযোগ করা যায়; এছাড়া alljobs.query@teletalk.com.bd বা pmgcentral.r2026@gmail.com ঠিকানায় ই-মেইল করা যাবে বলে বিজ্ঞপ্তিতে উল্লেখ আছে।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>চাকরি পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে দেবেন না — নিয়োগ প্রক্রিয়া সম্পূর্ণ অফিসিয়াল পোর্টাল ও পরীক্ষার মাধ্যমে হয়; আবেদন ফি ছাড়া অন্য কোনো টাকা লাগে না।</li>\n<li>শেষ দিনের ভিড়ে সার্ভার ধীর হতে পারে — ৩০ ডিসেম্বরের আগেই আবেদন ও ফি জমা শেষ করুন।</li>\n<li>প্রবেশপত্র ও পরীক্ষার তারিখ পরে অফিসিয়াল পোর্টাল/ওয়েবসাইটে জানানো হবে; নিয়মিত pmgcc.teletalk.com.bd ও ডাক বিভাগের ওয়েবসাইট দেখুন। অন্য চলমান নিয়োগের উদাহরণ: <a href=\"/blogs/bepza-niyog-abedon-niyom-2026/\">বেপজা নিয়োগে আবেদনের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. ডাক বিভাগে মোট কত পদে নিয়োগ হচ্ছে?</summary><p>কেন্দ্রীয় সার্কেলে দুটি বিজ্ঞপ্তিতে মোট ৪৯০ পদে — ১৪–১৬তম গ্রেডে ১৯৫টি এবং ১৭–২০তম গ্রেডে ২৯৫টি পদে নিয়োগ দেওয়া হবে।</p></details>\n<details><summary>২. আবেদনের শেষ তারিখ কবে?</summary><p>৩০ ডিসেম্বর ২০২৬ বিকেল ৫টা পর্যন্ত অনলাইনে আবেদন করা যাবে। ফরম জমার পর ৭২ ঘণ্টার মধ্যে টেলিটক SMS-এ ফি জমা দিতে হবে।</p></details>\n<details><summary>৩. আবেদন ফি কত টাকা?</summary><p>১৪–১৬তম গ্রেডের পদে মোট ১১২ টাকা (অনগ্রসর শ্রেণির জন্য ৫৬ টাকা) এবং ১৭–২০তম গ্রেডের পদে সবার জন্য মোট ৫৬ টাকা, সার্ভিস চার্জসহ।</p></details>\n<details><summary>৪. কোথা থেকে আবেদন করতে হবে?</summary><p>শুধু অফিসিয়াল টেলিটক পোর্টাল pmgcc.teletalk.com.bd থেকে অনলাইনে আবেদন করতে হবে। অন্য কোনো সাইট বা ব্যক্তির মাধ্যমে আবেদন করবেন না।</p></details>\n<details><summary>৫. ছবি ও স্বাক্ষরের মাপ কত হতে হবে?</summary><p>ছবি ৩০০×৩০০ পিক্সেল (সর্বোচ্চ ১০০ কিলোবাইট) এবং স্বাক্ষর ৩০০×৮০ পিক্সেল (সর্বোচ্চ ৬০ কিলোবাইট) হতে হবে।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/teletalk-chakrir-abedon-fee-porishodh-niyom/\">টেলিটকে চাকরির আবেদন ফি পরিশোধের নিয়ম</a></li><li><a href=\"/blogs/sarkari-chakri-boyosh-hishab-niyom/\">সরকারি চাকরিতে বয়স হিসাবের নিয়ম</a></li><li><a href=\"/blogs/bepza-niyog-abedon-niyom-2026/\">বেপজা নিয়োগে আবেদনের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: অফিসিয়াল আবেদন পোর্টাল pmgcc.teletalk.com.bd (২৫ ডিসেম্বর ২০২৬ লাইভ যাচাই করা) এবং নিয়োগ বিজ্ঞপ্তির তথ্য। পদভিত্তিক যোগ্যতা, জেলা-শর্ত ও পরীক্ষার তারিখ অফিসিয়াল বিজ্ঞপ্তি/পোর্টালেই চূড়ান্ত — আবেদনের আগে সেখানে মিলিয়ে নিন।</em></p>\n", "cover_image": "blogs/uploads/181-dak-bibhag-niyog-cover.webp", "cover_alt": "ডাক বিভাগ নিয়োগ গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "ডাক বিভাগ নিয়োগ ২০২৬: ৪৯০ পদে আবেদনের নিয়ম | Repdoc", "meta_desc": "ডাক বিভাগে ৪৯০ পদে নিয়োগ ২০২৬: আবেদনের শেষ তারিখ ৩০ ডিসেম্বর, ফি ৫৬/১১২ টাকা, অনলাইন আবেদন ও টেলিটক SMS ফি জমার নিয়ম জানুন।", "official_topic": "dak-niyog", "related_tool_label": "", "related_tool_url": "", "tags": "ডাক বিভাগ নিয়োগ, PMGCC, সরকারি চাকরি, টেলিটক আবেদন", "related": ["teletalk-chakrir-abedon-fee-porishodh-niyom", "sarkari-chakri-boyosh-hishab-niyom", "bepza-niyog-abedon-niyom-2026"]}]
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
