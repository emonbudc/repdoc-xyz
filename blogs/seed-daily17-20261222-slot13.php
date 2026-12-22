<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 13:00 namjari shunani 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot13') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['land-deeds']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category land-deeds id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "namjari-shunani-kagojpotro-koroniyo", "title": "নামজারি শুনানিতে কী কী কাগজ নিতে হয় ও শুনানির দিন করণীয়", "excerpt": "নামজারি শুনানির তারিখ SMS-এ পাওয়ার পর করণীয়, শুনানির দিন সঙ্গে নেওয়ার কাগজপত্রের তালিকা, আপত্তি থাকলে কী হয় এবং ৭০ ও ১,১০০ টাকা ফি পরিশোধের ধাপ।", "content_html": "<p>অনলাইনে <strong>ই-নামজারি</strong> আবেদন করার পর সবচেয়ে গুরুত্বপূর্ণ ধাপ হলো <strong>শুনানি</strong>। ভূমি মন্ত্রণালয়ের মিউটেশন সিস্টেম অনুযায়ী ইউনিয়ন ভূমি অফিসের তদন্ত প্রতিবেদন, প্রস্তাব ও খসড়া খতিয়ান পাওয়ার পর সহকারী কমিশনার (ভূমি) শুনানির তারিখ ধার্য করেন এবং নাগরিক <strong>SMS-এর মাধ্যমে শুনানির তারিখ</strong> জানতে পারেন। শুনানির দিন কোন কাগজ সঙ্গে নেবেন, আপত্তি থাকলে কী হয় এবং মঞ্জুরের পর ফি কীভাবে দেবেন — এই গাইডে অফিসিয়াল নির্দেশিকা অনুযায়ী সাজানো হয়েছে। অনলাইন আবেদনের পুরো ধাপ আগে দেখে নিতে পারেন: <a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a>।</p>\n<h2>শুনানির নোটিশ পাওয়ার পর করণীয়</h2>\n<ul>\n<li>আবেদনে দেওয়া মোবাইল নম্বরে আসা <strong>SMS-এ শুনানির তারিখ</strong> দেখে নিন; তারিখটি লিখে রাখুন এবং আবেদন নম্বর সঙ্গে রাখুন।</li>\n<li>mutation.land.gov.bd-তে <strong>আবেদন ট্র্যাকিং</strong> করে আবেদনের বর্তমান অবস্থা মিলিয়ে নিন।</li>\n<li>শুনানির আগে <strong>খসড়া খতিয়ান</strong> নাগরিক কর্নার থেকে দেখা যায় বলে নির্দেশিকায় বলা হয়েছে — নাম, দাগ, জমির পরিমাণে ভুল থাকলে শুনানির সময় সহকারী কমিশনার (ভূমি)-কে জানান।</li>\n<li>অনলাইনে শুনানি চাইলে পেমেন্টের পর্যায়ে সেই প্রশ্নে হ্যাঁ নির্বাচন করতে হয় অথবা নির্দেশিকায় দেওয়া লিংকে অনুরোধ জানাতে হয়; চূড়ান্ত সিদ্ধান্ত সহকারী কমিশনার (ভূমি) দেন এবং অনলাইন শুনানির লিংক আবেদনে দেওয়া মোবাইলে পাঠানো হয়।</li>\n</ul>\n<h2>শুনানির দিন সঙ্গে নেওয়ার কাগজপত্র</h2>\n<p>মিউটেশন নির্দেশিকা অনুযায়ী আবেদনের সঙ্গে যেসব প্রমাণক সংযুক্ত করতে হয়, শুনানির দিন সেগুলোর <strong>মূল কপি ও ফটোকপি</strong> সঙ্গে নেওয়াই নিরাপদ। কারিগরি কারণে আবেদনের সময় ডকুমেন্ট সংযুক্ত না হলে নির্দেশিকায় দুটি বিকল্প দেওয়া আছে: আবেদন সাবমিটের <strong>৩ কর্মদিবসের মধ্যে</strong> এসিল্যান্ড অফিসে জমা দেওয়া, অথবা <strong>শুনানির দিন সব প্রয়োজনীয় কাগজপত্র জমা</strong> দেওয়া।</p>\n<ul>\n<li><strong>জাতীয় পরিচয়পত্র</strong> (প্রযোজ্য ক্ষেত্রে পাসপোর্ট/জন্ম নিবন্ধন সনদ) — আবেদনকারী প্রত্যেকের; প্রতিনিধি গেলে প্রতিনিধিরটিও।</li>\n<li><strong>পাসপোর্ট সাইজ ছবি ও স্বাক্ষর</strong> — আবেদনকারী পক্ষের প্রত্যেকের।</li>\n<li><strong>খতিয়ানের কপি</strong> — আবেদনকৃত জমির সর্বশেষ খতিয়ান।</li>\n<li><strong>দলিলের কপি</strong> — ক্রয়সূত্রে হলে; বায়া দলিল থাকলে মালিকানার ধারাবাহিকতা বোঝাতে সঙ্গে রাখুন।</li>\n<li><strong>উত্তরাধিকার/ওয়ারিশ সনদ</strong> — ওয়ারিশ সূত্রে নামজারি হলে। ওয়ারিশ সূত্রের বিস্তারিত দেখুন: <a href=\"/blogs/warish-sutre-namjari-niyom/\">ওয়ারিশ সূত্রে নামজারির নিয়ম</a>।</li>\n<li><strong>রায়-ডিক্রির কপি</strong> — আদালতের রায়-ডিক্রি সূত্রে হলে; অন্য সূত্রে হলে সংশ্লিষ্ট কাগজ।</li>\n<li><strong>সর্বশেষ ভূমি উন্নয়ন কর পরিশোধের দাখিলা</strong>।</li>\n<li><strong>আবেদন ও ফি পরিশোধের রশিদ/প্রিন্ট</strong> — আবেদন নম্বরসহ পেজের প্রিন্ট বা স্ক্রিনশট সঙ্গে রাখুন।</li>\n</ul>\n<h2>শুনানিতে কী হয়, আপত্তি থাকলে কী হবে</h2>\n<p>অফিসিয়াল ধাপ অনুযায়ী শুনানি গ্রহণ করা হয় <strong>আবেদনকারী ও বিবাদীদের উপস্থিতিতে</strong>। ইউনিয়ন ভূমি সহকারী কর্মকর্তার প্রস্তাব, সার্ভেয়ার/কানুনগোর প্রতিবেদন এবং কাগজপত্র পর্যালোচনা করে সহকারী কমিশনার (ভূমি) সিদ্ধান্ত দেন। অর্থাৎ কারও আপত্তি থাকলে তা শুনানিতেই ওঠে এবং কাগজপত্রের ভিত্তিতে সিদ্ধান্ত হয় — তাই নিজের দাবির পক্ষের মূল কাগজ সঙ্গে থাকা জরুরি।</p>\n<ul>\n<li><strong>মঞ্জুর হলে:</strong> মিউটেশন খতিয়ান প্রস্তুতের জন্য অফিস সহকারীকে পাঠানো হয়; খতিয়ান প্রস্তুত হলে মোবাইলে SMS আসে।</li>\n<li><strong>না-মঞ্জুর হলে:</strong> আবেদনকারী SMS-এর মাধ্যমে জানতে পারেন, অথবা mutation.land.gov.bd-তে গিয়ে না-মঞ্জুরের কারণের বিস্তারিত দেখতে পারেন।</li>\n<li>আপত্তি/আপিলের পরবর্তী ধাপ সম্পর্কে দেখুন: <a href=\"/blogs/namjari-apotti-apil-korar-niyom/\">নামজারিতে আপত্তি ও আপিল করার নিয়ম</a>। এটি আইনি পরামর্শ নয় — জটিল বিরোধে অভিজ্ঞ আইনজীবীর পরামর্শ নিন।</li>\n</ul>\n<h2>শুনানির তারিখ মিস হলে করণীয়</h2>\n<p>শুনানি মিস হলে ঠিক কী হবে, তা নিয়ে অফিসিয়াল নির্দেশিকায় নির্দিষ্ট নিয়ম উল্লেখ নেই — তাই অনুমান করে বসে থাকবেন না। যত দ্রুত সম্ভব <strong>সংশ্লিষ্ট উপজেলা/সার্কেল ভূমি অফিসে</strong> আবেদন নম্বর নিয়ে যোগাযোগ করুন এবং পরবর্তী তারিখ বা করণীয় জেনে নিন। পাশাপাশি অনলাইনে আবেদন ট্র্যাকিং করে অবস্থা দেখুন। মিউটেশন বিষয়ক তথ্যের জন্য নির্দেশিকায় কলসেন্টার <strong>16122</strong> এবং ভূমিসেবা সংক্রান্ত সমস্যা জানাতে hotline.land.gov.bd ব্যবহারের কথা বলা হয়েছে।</p>\n<h2>ফি পরিশোধের ধাপ</h2>\n<ul>\n<li><strong>আবেদনের সময়:</strong> আবেদন ফি ২০ টাকা ও নোটিশ জারি ফি ৫০ টাকা — মোট <strong>৭০ টাকা শুধুমাত্র অনলাইনে</strong> পরিশোধ করতে হয় (নগদ, রকেট, বিকাশ, উপায়, ভিসা/মাস্টারকার্ডসহ অন্যান্য মাধ্যম)।</li>\n<li><strong>মঞ্জুরের পর:</strong> খতিয়ান প্রস্তুত হলে <strong>DCR ফি ১,১০০ টাকা</strong> অনলাইনে পরিশোধের সুযোগ পাওয়া যায়; পরিশোধের পর আবেদন ট্র্যাকিং করে QR-যুক্ত খতিয়ান ও DCR প্রিন্ট নেওয়া যায়।</li>\n<li>নির্দেশিকা অনুযায়ী QR-যুক্ত অনলাইন DCR ম্যানুয়াল DCR-এর সমতুল্য ও আইনগতভাবে বৈধ — আলাদা করে ভূমি অফিস থেকে ম্যানুয়াল DCR সংগ্রহের দরকার নেই।</li>\n<li>সাধারণত একটি মিউটেশন প্রক্রিয়া <strong>২৮ দিনে</strong> নিষ্পত্তি হয় বলে নির্দেশিকায় উল্লেখ আছে; তবে ধাপভেদে গড় সময় অফিসিয়াল পেজে আলাদা করে দেওয়া আছে, প্রকৃত সময় ক্ষেত্রভেদে বদলাতে পারে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. নামজারি শুনানির তারিখ কীভাবে জানব?</summary><p>ইউনিয়ন ভূমি অফিসের প্রতিবেদন পাওয়ার পর সহকারী কমিশনার (ভূমি) শুনানির তারিখ ধার্য করেন এবং নাগরিক SMS-এর মাধ্যমে তারিখ জানতে পারেন। অনলাইনে আবেদন ট্র্যাকিং করেও অবস্থা দেখা যায়।</p></details>\n<details><summary>২. শুনানির দিন কোন কাগজ অবশ্যই নিতে হবে?</summary><p>জাতীয় পরিচয়পত্র, ছবি, খতিয়ানের কপি, সূত্র অনুযায়ী দলিল/ওয়ারিশ সনদ/রায়-ডিক্রির কপি, সর্বশেষ ভূমি উন্নয়ন করের দাখিলা এবং আবেদন ও ফি-র রশিদ সঙ্গে নিন। আবেদনের সময় ডকুমেন্ট সংযুক্ত না হলে শুনানির দিন জমা দেওয়ার বিকল্প নির্দেশিকায় আছে।</p></details>\n<details><summary>৩. শুনানিতে আপত্তি উঠলে কী হয়?</summary><p>শুনানি আবেদনকারী ও বিবাদীদের উপস্থিতিতে হয়। ইউনিয়ন ভূমি সহকারী কর্মকর্তার প্রস্তাব, সার্ভেয়ার/কানুনগোর প্রতিবেদন ও কাগজপত্র পর্যালোচনা করে সহকারী কমিশনার (ভূমি) মঞ্জুর বা না-মঞ্জুরের সিদ্ধান্ত দেন।</p></details>\n<details><summary>৪. শুনানির তারিখ মিস হয়ে গেলে কী করব?</summary><p>এ বিষয়ে নির্দেশিকায় নির্দিষ্ট নিয়ম নেই। দ্রুত সংশ্লিষ্ট ভূমি অফিসে আবেদন নম্বর নিয়ে যোগাযোগ করুন, অনলাইনে ট্র্যাকিং দেখুন এবং প্রয়োজনে কলসেন্টার 16122-এ তথ্য নিন।</p></details>\n<details><summary>৫. নামজারিতে মোট কত ফি লাগে?</summary><p>অফিসিয়াল নির্দেশিকা অনুযায়ী আবেদনের সময় আবেদন ফি ২০ ও নোটিশ ফি ৫০ — মোট ৭০ টাকা অনলাইনে; মঞ্জুরের পর DCR ফি ১,১০০ টাকা অনলাইনে পরিশোধ করতে হয়। এর বাইরে কেউ অর্থ দাবি করলে সতর্ক থাকুন ও অফিসে যাচাই করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/e-namjari-online-abedon-niyom/\">ই-নামজারি অনলাইন আবেদনের নিয়ম</a></li><li><a href=\"/blogs/namjari-apotti-apil-korar-niyom/\">নামজারিতে আপত্তি ও আপিল করার নিয়ম</a></li><li><a href=\"/blogs/warish-sutre-namjari-niyom/\">ওয়ারিশ সূত্রে নামজারির নিয়ম</a></li><li><a href=\"/blogs/category/land-deeds/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: ভূমি মন্ত্রণালয়ের মিউটেশন সিস্টেম — <a href=\"https://mutation.land.gov.bd/nirdeshika\">আবেদন নির্দেশিকা</a> ও <a href=\"https://mutation.land.gov.bd/namjari-steps\">ই-মিউটেশন আবেদন নিষ্পত্তির ধাপসমূহ</a>; যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। ফি, ধাপ ও সময় হালনাগাদে বদলাতে পারে — আবেদনের আগে অফিসিয়াল সাইটে দেখানো তথ্যই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/123-namjari-shunani-cover.webp", "cover_alt": "নামজারি শুনানির কাগজ গাইডের কভার", "cat": "land-deeds", "status": "published", "featured": 0, "meta_title": "নামজারি শুনানির কাগজপত্র ও শুনানির দিন করণীয় | Repdoc", "meta_desc": "নামজারি শুনানিতে কোন কাগজ নিতে হয়, আপত্তি থাকলে কী হয়, শুনানি মিস হলে করণীয় এবং আবেদন ৭০ ও DCR ১,১০০ টাকা ফি-র ধাপ জানুন।", "official_topic": "land", "related_tool_label": "", "related_tool_url": "", "tags": "নামজারি শুনানি, ই-নামজারি, মিউটেশন, ভূমি অফিস", "related": ["e-namjari-online-abedon-niyom", "namjari-apotti-apil-korar-niyom", "warish-sutre-namjari-niyom"]}]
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
$urls[] = repdoc_canonical('blogs/category/land-deeds/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
