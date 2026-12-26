<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 07:00 ashrayan ghor 2026-12-26. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1226-slot07') { http_response_code(404); exit('Not found'); }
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
[{"slug": "ashrayan-prokolpo-ghor-abedon-niyom", "title": "আশ্রয়ণ প্রকল্পের ঘর পাওয়ার নিয়ম ও যোগ্যতা", "excerpt": "আশ্রয়ণ প্রকল্পে কারা ঘর পেতে পারেন (ক ও খ শ্রেণি), তালিকা কীভাবে তৈরি হয়, কোথায় যোগাযোগ করবেন, নাম না উঠলে আপত্তির উপায় এবং টাকা চাইলে প্রতারণা সতর্কতা।", "content_html": "<p><strong>আশ্রয়ণ প্রকল্প</strong> ভূমিহীন ও গৃহহীন পরিবারকে জমিসহ ঘর দিয়ে পুনর্বাসনের সরকারি প্রকল্প — ১৯৯৭ সালে প্রধানমন্ত্রীর কার্যালয়ের অধীনে শুরু হয়ে ধাপে ধাপে সারা দেশে চলেছে। সবচেয়ে বড় বিভ্রান্তি হলো <strong>কোথায় আবেদন করবেন</strong>: এই প্রকল্পে সাধারণ অনলাইন আবেদনের কোনো একক ফরম বা লিংক ধরে ঘর পাওয়ার নিয়ম নেই; উপকারভোগী বাছাই হয় <strong>মাঠ প্রশাসনের তালিকা ও কমিটির যাচাই</strong> দিয়ে। তাই \"টাকা দিলে তালিকায় নাম তুলে দেব\" বললেই সতর্ক হোন। এই গাইডে কারা পেতে পারেন, তালিকা কীভাবে হয়, কোথায় যোগাযোগ করবেন এবং নাম না উঠলে কী করবেন — তা সাজানো হয়েছে। অন্যান্য সরকারি সহায়তার জন্য দেখুন: <a href=\"/blogs/vgf-vgd-card-pawar-niyom/\">ভিজিএফ/ভিজিডি কার্ড পাওয়ার নিয়ম</a> ও <a href=\"/blogs/family-card-vs-tcb-smart-card-guide/\">ফ্যামিলি কার্ড বনাম টিসিবি কার্ড গাইড</a>।</p>\n<h2>কারা আশ্রয়ণের ঘর পেতে পারেন</h2>\n<ul>\n<li><strong>ক শ্রেণি:</strong> একেবারে <strong>ভূমিহীন ও গৃহহীন</strong> পরিবার — নিজের জমিও নেই, ঘরও নেই। তালিকায় এদের অগ্রাধিকার আগে।</li>\n<li><strong>খ শ্রেণি:</strong> সামান্য জমি আছে কিন্তু <strong>ঘর নেই, অথবা ঘর জরাজীর্ণ/বসবাসের অনুপযোগী</strong> — এমন পরিবারও প্রকল্পের আওতায় আসতে পারে, তবে কর্মসূচিভেদে শর্ত আলাদা হতে পারে।</li>\n<li>বিধবা, স্বামী-পরিত্যক্তা ও <strong>নারী-প্রধান পরিবার</strong>, প্রতিবন্ধী ব্যক্তি, বয়স্ক, নদীভাঙনসহ দুর্যোগে ঘর হারানো এবং পিছিয়ে পড়া জনগোষ্ঠীর পরিবারকে অগ্রাধিকার দেওয়ার কথা প্রকল্পের বর্ণনায় এসেছে।</li>\n<li>নিজের জমিতে বসবাসযোগ্য পাকা ঘর থাকলে সাধারণত এই প্রকল্পের আওতায় পড়া যায় না — এটি সরকারি চাকরিজীবীদের কোয়ার্টার/ফ্ল্যাট বরাদ্দের প্রকল্প নয়।</li>\n</ul>\n<h2>ঘরের সঙ্গে সাধারণত যা থাকে</h2>\n<ul>\n<li>আশ্রয়ণ-২ ধাপগুলোতে সাধারণত <strong>২ শতক জমির ওপর দুই কক্ষের আধাপাকা ঘর</strong> (বারান্দা, রান্নাঘর ও স্যানিটারি ল্যাট্রিনসহ) দেওয়া হয়েছে; জমি ও ঘরের মালিকানা <strong>স্বামী-স্ত্রীর যৌথ নামে</strong> দেওয়ার নিয়ম ছিল।</li>\n<li>বিদ্যুৎ সংযোগ ও সুপেয় পানির ব্যবস্থা (কয়েকটি পরিবারের জন্য নলকূপ) প্রকল্প এলাকায় রাখা হয়।</li>\n<li>তবে ধাপ, এলাকা ও কর্মসূচিভেদে ঘরের ধরন ও সুবিধা বদলাতে পারে — আপনার এলাকায় বর্তমানে কোন ধাপ/কর্মসূচি চলছে, তা উপজেলা প্রশাসন থেকে জেনে নিন। বর্তমানে নতুন বরাদ্দ চলছে কি না, তা-ও স্থানীয়ভাবে যাচাই ছাড়া নিশ্চিত বলা যায় না।</li>\n</ul>\n<h2>তালিকা কীভাবে তৈরি হয়</h2>\n<ol>\n<li>জেলা প্রশাসনের মাধ্যমে <strong>ভূমিহীন ও গৃহহীন পরিবারের তালিকা</strong> তৈরি করা হয়; উপজেলা পর্যায়ের কমিটি/টাস্কফোর্স যাচাই করে নাম যোগ-বিয়োগ করে — এটি চলমান প্রক্রিয়া, একবারের তালিকাতেই শেষ নয়।</li>\n<li>উপজেলা নির্বাহী অফিসার (ইউএনও), সহকারী কমিশনার (ভূমি), উপজেলা প্রকৌশলী, ইউনিয়ন পরিষদ চেয়ারম্যানসহ সংশ্লিষ্টদের নিয়ে গঠিত কমিটি বাছাই ও বাস্তবায়ন তদারকি করে; জেলা ও কেন্দ্রীয় পর্যায়েও কমিটি থাকে।</li>\n<li>যোগ্য পরিবারের সংখ্যা ঘরের সংখ্যার চেয়ে বেশি হলে কোথাও কোথাও <strong>লটারির</strong> মাধ্যমে বাছাই হয়েছে বলে সংবাদে এসেছে — পদ্ধতি এলাকাভেদে ভিন্ন হতে পারে।</li>\n</ol>\n<h2>আপনি যোগ্য মনে হলে কোথায় যোগাযোগ করবেন</h2>\n<ol>\n<li>প্রথমে <strong>নিজের ইউনিয়ন পরিষদ কার্যালয়ে</strong> গিয়ে জানুন আপনার এলাকায় তালিকা হালনাগাদ/যাচাই চলছে কি না; চেয়ারম্যান/সচিবের কাছে নিজের অবস্থা লিখিতভাবে জানিয়ে রাখুন। ইউনিয়ন পর্যায়ের সেবার ধারণা পেতে দেখুন: <a href=\"/blogs/union-digital-center-seba-talika/\">ইউনিয়ন ডিজিটাল সেন্টারের সেবার তালিকা</a>।</li>\n<li>এরপর <strong>উপজেলা নির্বাহী অফিসার (ইউএনও) কার্যালয় ও উপজেলা ভূমি অফিসে</strong> যোগাযোগ করুন — তালিকায় নাম আছে কি না, না থাকলে যাচাইয়ের আবেদন কীভাবে জানাতে হবে, তা সেখান থেকেই নিশ্চিত হোন।</li>\n<li>সঙ্গে রাখুন <strong>জাতীয় পরিচয়পত্র, পরিবারের সদস্যদের তথ্য</strong> এবং ভূমিহীন/গৃহহীন অবস্থার প্রমাণ হিসেবে যা চাওয়া হয় তা; ঠিক কোন কাগজ লাগবে তা কার্যালয়ভেদে বদলাতে পারে, আগে জেনে নিন।</li>\n<li>লিখিত আবেদন দিলে <strong>গ্রহণের প্রমাণ/ডায়েরি নম্বর</strong> সংরক্ষণ করুন, যাতে পরে খোঁজ নিতে পারেন।</li>\n</ol>\n<h2>নাম না উঠলে বা ভুল নাম উঠলে</h2>\n<ul>\n<li>তালিকা প্রকাশ হলে নিজের নাম ও তথ্য মিলিয়ে দেখুন; নাম না উঠলে বা তথ্যে ভুল থাকলে <strong>ইউএনও কার্যালয়ে লিখিত আপত্তি</strong> জানান এবং প্রমাণপত্র যুক্ত করুন।</li>\n<li>কার্যালয়ে সমাধান না পেলে <strong>জেলা প্রশাসকের</strong> কাছে লিখিত অভিযোগের পথ নিন।</li>\n<li>অযোগ্য কারো নাম উঠেছে মনে হলেও একইভাবে লিখিতভাবে জানানো যায় — মৌখিক অভিযোগের চেয়ে লিখিত অভিযোগের ওজন বেশি।</li>\n</ul>\n<h2>টাকা চাইলে প্রতারণা সতর্কতা</h2>\n<ul>\n<li>তালিকায় নাম তোলা বা ঘর বরাদ্দের নামে <strong>কেউ টাকা চাইলে দেবেন না</strong> — বাছাই সরকারি কমিটির যাচাইয়ে হয়, টাকার বিনিময়ে নয়।</li>\n<li>অপরিচিত কেউ ফোন করে বিকাশ/নগদে টাকা বা <strong>PIN/OTP</strong> চাইলে দেবেন না; সরকারি কার্যালয় কখনো এভাবে টাকা বা PIN/OTP চায় না।</li>\n<li>প্রতারণার চেষ্টা হলে প্রমাণ (নম্বর, মেসেজ) রেখে ইউএনও কার্যালয়/থানায় জানান।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. আশ্রয়ণের ঘরের জন্য অনলাইনে আবেদন করা যায় কি?</summary><p>সাধারণ অনলাইন আবেদনের কোনো একক ফরম/লিংক ধরে ঘর পাওয়ার নিয়ম নেই; উপকারভোগী বাছাই হয় মাঠ প্রশাসনের তালিকা ও কমিটির যাচাই দিয়ে। নিজের ইউনিয়ন পরিষদ ও ইউএনও কার্যালয়ে যোগাযোগ করুন।</p></details>\n<details><summary>২. কারা অগ্রাধিকার পান?</summary><p>একেবারে ভূমিহীন ও গৃহহীন (ক শ্রেণি) পরিবার আগে; জমি থাকলেও ঘর নেই বা জরাজীর্ণ ঘর (খ শ্রেণি) পরিবারও আওতায় আসতে পারে। বিধবা/নারী-প্রধান, প্রতিবন্ধী, বয়স্ক ও দুর্যোগে ঘর হারানো পরিবারকে অগ্রাধিকার দেওয়ার কথা বলা হয়েছে।</p></details>\n<details><summary>৩. ঘরের সঙ্গে জমি পাওয়া যায় কি?</summary><p>আশ্রয়ণ-২ ধাপগুলোতে সাধারণত ২ শতক জমির ওপর দুই কক্ষের আধাপাকা ঘর দেওয়া হয়েছে এবং মালিকানা স্বামী-স্ত্রীর যৌথ নামে দেওয়ার নিয়ম ছিল। ধাপ ও এলাকাভেদে এটি বদলাতে পারে।</p></details>\n<details><summary>৪. তালিকায় নাম না উঠলে কী করব?</summary><p>ইউএনও কার্যালয়ে প্রমাণপত্রসহ লিখিত আপত্তি জানান; সমাধান না পেলে জেলা প্রশাসকের কাছে লিখিত অভিযোগ করুন। লিখিত আবেদনের গ্রহণ-প্রমাণ সংরক্ষণ করুন।</p></details>\n<details><summary>৫. নাম তুলে দেওয়ার কথা বলে টাকা চাইলে?</summary><p>টাকা দেবেন না — এটি প্রতারণা হতে পারে। বাছাই সরকারি কমিটির যাচাইয়ে হয়। প্রমাণ রেখে ইউএনও কার্যালয় বা থানায় জানান; কাউকে PIN/OTP দেবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/vgf-vgd-card-pawar-niyom/\">ভিজিএফ/ভিজিডি কার্ড পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/family-card-vs-tcb-smart-card-guide/\">ফ্যামিলি কার্ড বনাম টিসিবি কার্ড গাইড</a></li><li><a href=\"/blogs/union-digital-center-seba-talika/\">ইউনিয়ন ডিজিটাল সেন্টারের সেবার তালিকা</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: প্রধানমন্ত্রীর কার্যালয়ের আশ্রয়ণ প্রকল্পসংক্রান্ত সরকারি বর্ণনা ও প্রকল্প নির্দেশিকা (pmo.gov.bd), ভূমি মন্ত্রণালয় (land.gov.bd) — ২৬ ডিসেম্বর ২০২৬ যাচাই করা। বর্তমান ধাপে নতুন বরাদ্দ চলছে কি না এবং বাছাইয়ের বিস্তারিত শর্ত এলাকা ও কর্মসূচিভেদে ভিন্ন হতে পারে; চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট উপজেলা/জেলা প্রশাসনের। Repdoc দিয়ে আবেদনের তথ্য প্রস্তুত করা যায়; যাচাই ও চূড়ান্ত সিদ্ধান্ত সংশ্লিষ্ট কর্তৃপক্ষের।</em></p>\n", "cover_image": "blogs/uploads/185-ashrayan-ghor-cover.webp", "cover_alt": "আশ্রয়ণ প্রকল্পের ঘর গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "আশ্রয়ণ প্রকল্পের ঘর পাওয়ার নিয়ম ও যোগ্যতা | Repdoc", "meta_desc": "আশ্রয়ণ প্রকল্পের ঘর কারা পাবেন, উপকারভোগী তালিকা কীভাবে হয়, ইউনিয়ন পরিষদ ও ইউএনও কার্যালয়ে যোগাযোগের নিয়ম এবং প্রতারণা থেকে সতর্কতা জানুন।", "official_topic": "ashrayan", "related_tool_label": "", "related_tool_url": "", "tags": "আশ্রয়ণ প্রকল্প, গৃহহীন, ভূমিহীন, উপকারভোগী তালিকা, ইউনিয়ন পরিষদ", "related": ["vgf-vgd-card-pawar-niyom", "family-card-vs-tcb-smart-card-guide", "union-digital-center-seba-talika"]}]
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
