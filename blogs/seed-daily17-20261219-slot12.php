<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 facebook page name 2026-12-19. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1219-slot12') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
$st = $db->prepare('SELECT id FROM blog_categories WHERE slug = ?');
$st->execute(['tips']);
$catId = (int) ($st->fetchColumn() ?: 0);
echo "category tips id=$catId\n";
if ($catId === 0) exit;
$postsJson = <<<'POSTS_JSON'
[{"slug": "facebook-page-name-poriborton-niyom", "title": "Facebook পেজের নাম পরিবর্তন করার নিয়ম: মোবাইল ও কম্পিউটার", "excerpt": "Facebook পেজের নাম বদলানোর ধাপ মোবাইল ও কম্পিউটারে, নামের নিয়ম, অনুমোদন না পাওয়ার কারণ এবং ইউজারনেম বদলের নিয়ম Meta-র অফিসিয়াল নির্দেশনা অনুযায়ী।", "content_html": "<p>দোকান, প্রতিষ্ঠান বা ক্রিয়েটর পেজের নাম বদলাতে গেলে অনেকেই সেটিংসে অপশন খুঁজে পান না, আবার অনেকে ভাবেন নাম বদলালেই পেজের লিংকও বদলে যাবে। আসলে <strong>Facebook পেজের নাম পরিবর্তন</strong> সরাসরি সম্পাদনা নয় — এটি Meta-র কাছে একটি অনুরোধ (request), যা অনুমোদনের পর কার্যকর হয়। আর পেজের নাম আর ইউজারনেম (@নাম, যা লিংকে থাকে) দুটি আলাদা জিনিস; নাম বদলালে ইউজারনেম নিজে থেকে বদলায় না। এই গাইডে কম্পিউটার ও মোবাইল দুইভাবেই ধাপ, নামের নিয়ম, অনুমোদন না পাওয়ার কারণ ও ইউজারনেম বদলের নিয়ম দেওয়া হলো।</p>\n<h2>শুরু করার আগে: কার অ্যাক্সেস লাগবে</h2>\n<p>Meta-র নিয়ম অনুযায়ী, পেজে <strong>Facebook access</strong> থাকলে পেজে সুইচ করে নাম বদলের অনুরোধ পাঠানো যায়। শুধু <strong>task access</strong> (Meta Business Suite দিয়ে পোস্ট, বিজ্ঞাপন ইত্যাদি নির্দিষ্ট কাজের অনুমতি) থাকলে নাম বদলের অনুরোধ পাঠানো যায় না। তাই অপশন না পেলে প্রথমে দেখুন আপনার অ্যাক্সেসের ধরন কী; প্রয়োজনে পেজের মূল অ্যাডমিনকে দিয়ে অনুরোধ পাঠান।</p>\n<h2>কম্পিউটারে পেজের নাম বদলানোর ধাপ</h2>\n<ol>\n<li>Facebook-এ লগইন করে উপরের ডানদিকে প্রোফাইল ছবিতে ক্লিক করুন।</li>\n<li><strong>See all profiles</strong> থেকে যে পেজের নাম বদলাবেন, সেই পেজে সুইচ করুন — এখন আপনি পেজ হিসেবে কাজ করছেন।</li>\n<li>পেজের ছবিতে ক্লিক করে <strong>Settings &amp; privacy</strong>, তারপর <strong>Settings</strong>-এ যান।</li>\n<li><strong>Page setup</strong> খুলে <strong>Name</strong>-এ ক্লিক করুন।</li>\n<li>পেজের নামের পাশে <strong>Edit</strong>-এ ক্লিক করে নতুন নাম লিখুন।</li>\n<li><strong>Review change</strong> চাপুন, নামের বানান ও বড়-ছোট হাতের অক্ষর মিলিয়ে দেখুন।</li>\n<li>পাসওয়ার্ড দিয়ে <strong>Request change</strong> চাপলেই অনুরোধ Meta-র কাছে যাবে।</li>\n</ol>\n<h2>মোবাইল অ্যাপে পেজের নাম বদলানোর ধাপ</h2>\n<ol>\n<li>Facebook অ্যাপে <strong>Menu</strong> থেকে <strong>Options</strong> চেপে পেজে সুইচ করুন।</li>\n<li>আবার <strong>Menu</strong> খুলে নিচে স্ক্রল করে <strong>Settings &amp; privacy</strong>, তারপর <strong>Settings</strong>-এ যান।</li>\n<li><strong>Page setup</strong>, তারপর <strong>Name</strong>-এ ট্যাপ করুন।</li>\n<li>নতুন নাম লিখে <strong>Review change</strong> চাপুন।</li>\n<li><strong>Submit for approval</strong> চাপলেই অনুরোধ জমা হবে।</li>\n</ol>\n<p>মেনুর নাম অ্যাপের সংস্করণ ও ভাষা অনুযায়ী কিছুটা আলাদা হতে পারে; মূল পথ একই — পেজে সুইচ করে Page setup থেকে Name। অনুমোদনে কত সময় লাগবে, Meta নির্দিষ্ট কোনো সময় জানায় না, তাই ‘এত দিনে হয়ে যাবে’ ধরনের দাবিতে ভরসা করবেন না।</p>\n<h2>নতুন নামের নিয়ম: যা চলবে না</h2>\n<p>Meta-র নির্দেশনা অনুযায়ী পেজের নাম পেজটিকে সঠিকভাবে তুলে ধরতে হবে এবং নাম রাখা উচিত সহজ, নির্দিষ্ট ও ব্যাকরণসম্মত। সাধারণত যেসব নাম অনুমোদন পায় না:</p>\n<ul>\n<li>অদ্ভুত বড়-ছোট হাতের অক্ষর বা পুরো নাম বড় হাতের অক্ষরে (সংক্ষিপ্ত রূপ/অ্যাক্রোনিম ছাড়া)।</li>\n<li>প্রতীক, চিহ্ন বা অতিরিক্ত যতিচিহ্ন।</li>\n<li>বর্ণনা বা স্লোগান — যেমন ‘সেরা দোকান — সবচেয়ে কম দামে সব পণ্য’; স্লোগান About অংশে রাখুন।</li>\n<li>‘official’ শব্দ, যদি পেজটি সত্যিকার অর্থে ওই ব্র্যান্ড/প্রতিষ্ঠানের অফিসিয়াল পেজ না হয়।</li>\n<li>‘Facebook’ বা ‘Meta’ শব্দ নামের মধ্যে।</li>\n<li>শুধু সাধারণ শব্দ (যেমন শুধু ‘দোকান’ বা শুধু জায়গার নাম) দিয়ে তৈরি নাম।</li>\n<li>অন্যের অধিকার লঙ্ঘন করে বা বিভ্রান্তিকরভাবে অন্য প্রতিষ্ঠানের নামের অনুকরণ।</li>\n</ul>\n<h2>নাম বদলের অপশন না পেলে বা অনুমোদন না হলে</h2>\n<p>Meta চারটি প্রধান কারণের কথা বলে, যেকারণে নাম সম্পাদনার অপশন নাও থাকতে পারে:</p>\n<ul>\n<li><strong>অ্যাক্সেস যথেষ্ট নয়:</strong> শুধু task access থাকলে অনুরোধ পাঠানো যায় না — Facebook access আছে এমন কাউকে দিয়ে করান।</li>\n<li><strong>সম্প্রতি নাম বদল হয়েছে:</strong> আপনি বা অন্য কেউ সম্প্রতি নাম বদলে থাকলে কিছুদিন অপশন নাও থাকতে পারে। কতদিন অপেক্ষা করতে হবে, Meta নির্দিষ্ট সংখ্যা জানায় না।</li>\n<li><strong>পেজে সীমাবদ্ধতা (limits) আছে:</strong> পেজে কোনো বিধিনিষেধ থাকলে আগে সেটি মেটাতে হবে।</li>\n<li><strong>আঞ্চলিক পেজ:</strong> পেজটি কোনো গ্লোবাল পেজের অধীনে আঞ্চলিক (regional) পেজ হলে আলাদাভাবে নাম বদলানো যায় না।</li>\n</ul>\n<p>অনুরোধ বাতিল হলে নতুন নামটি উপরের নিয়মের সঙ্গে মিলিয়ে দেখুন — বিশেষ করে স্লোগান, অতিরিক্ত শব্দ বা আগের নামের সঙ্গে একেবারে সম্পর্কহীন বড় পরিবর্তন বিভ্রান্তিকর মনে হতে পারে। বারবার অনুরোধ না পাঠিয়ে নামটি সরল ও পেজের প্রকৃত পরিচয়ের সঙ্গে মিলিয়ে আবার চেষ্টা করুন।</p>\n<h2>ইউজারনেম (@নাম ও লিংক) বদলানো</h2>\n<p>পেজের নাম বদলালে ইউজারনেম বদলায় না; facebook.com/username লিংক আগেরটাই থাকে। ইউজারনেম বদলাতে হলে <strong>কম্পিউটার</strong> থেকে একই জায়গায় যেতে হয়: পেজে সুইচ করে <strong>Settings &amp; privacy → Settings → Page setup → Name</strong>, সেখানে ইউজারনেমের পাশে <strong>Edit</strong>। ইউজারনেমের নিয়ম: শুধু ইংরেজি অক্ষর, সংখ্যা ও ডট (.) চলবে; কমপক্ষে ৫ অক্ষর; অন্য পেজের নেওয়া ইউজারনেম নেওয়া যাবে না; .com-এর মতো ডোমেইন-জাতীয় শেষাংশ চলবে না। ইউজারনেম বদলালে পুরোনো লিংক আর কাজ নাও করতে পারে, তাই ছাপানো কার্ড, ব্যানার বা ওয়েবসাইটে লিংক দেওয়া থাকলে সেগুলোও হালনাগাদ করুন।</p>\n<h2>সতর্কতা</h2>\n<ul>\n<li>ঘন ঘন নাম বদলাবেন না — অনুসারীরা বিভ্রান্ত হন এবং অপশন সাময়িকভাবে বন্ধও থাকতে পারে।</li>\n<li>নাম বদলের পর প্রোফাইল ছবি, কভার ও About তথ্য নতুন নামের সঙ্গে মিলিয়ে হালনাগাদ করুন এবং অনুসারীদের একটি পোস্টে জানিয়ে দিন।</li>\n<li>কেউ টাকার বিনিময়ে ‘নাম অনুমোদন করিয়ে দেওয়ার’ বা পেজের অ্যাক্সেস চাইলে সাবধান — পাসওয়ার্ড বা OTP কাউকে দেবেন না; নাম বদল নিজের অ্যাকাউন্ট থেকেই বিনামূল্যে করা যায়।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. পেজের নাম বদলাতে কত সময় লাগে?</summary><p>Meta নির্দিষ্ট সময় জানায় না। অনুরোধ পর্যালোচনার পর অনুমোদিত হলে নতুন নাম দেখা যাবে; কারও ক্ষেত্রে দ্রুত, কারও ক্ষেত্রে বেশি সময় লাগতে পারে।</p></details>\n<details><summary>২. নাম বদলালে পেজের লিংকও কি বদলে যাবে?</summary><p>না। নাম আর ইউজারনেম আলাদা। লিংক বদলাতে চাইলে কম্পিউটার থেকে Page setup → Name-এ গিয়ে ইউজারনেম আলাদাভাবে বদলাতে হবে।</p></details>\n<details><summary>৩. আমার কাছে নাম বদলের অপশনই আসছে না কেন?</summary><p>সম্ভাব্য কারণ: শুধু task access আছে, সম্প্রতি নাম বদল হয়েছে, পেজে সীমাবদ্ধতা আছে, অথবা পেজটি গ্লোবাল পেজের অধীনে আঞ্চলিক পেজ। প্রথমে নিজের অ্যাক্সেসের ধরন যাচাই করুন।</p></details>\n<details><summary>৪. কতদিন পরপর নাম বদলানো যায়?</summary><p>Meta নির্দিষ্ট দিনের সংখ্যা জানায় না; তবে সম্প্রতি বদল হলে অপশন কিছুদিন নাও থাকতে পারে। তাই নাম চূড়ান্ত করে একবারেই অনুরোধ পাঠানো ভালো।</p></details>\n<details><summary>৫. নামে স্লোগান বা ‘official’ লেখা যাবে কি?</summary><p>স্লোগান নামে রাখা যায় না, About অংশে রাখুন। ‘official’ শুধু তখনই, যখন পেজটি সত্যিই ওই ব্র্যান্ড বা প্রতিষ্ঠানের অফিসিয়াল পেজ।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/facebook-monetization-joggota-check-niyom/\">Facebook মনিটাইজেশন যোগ্যতা যাচাই</a></li><li><a href=\"/blogs/facebook-account-hack-uddhar-niyom/\">Facebook অ্যাকাউন্ট হ্যাক হলে উদ্ধার</a></li><li><a href=\"/blogs/youtube-channel-khola-video-upload-niyom/\">YouTube চ্যানেল খোলা ও ভিডিও আপলোড</a></li><li><a href=\"/blogs/category/tips/\">টেক টিপস ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>সূত্র: Meta-র অফিসিয়াল Facebook Help Centre (<a href=\"https://www.facebook.com/help/\" rel=\"nofollow noopener\" target=\"_blank\">facebook.com/help</a>) — পেজের নাম পরিবর্তন, নামের নির্দেশনা ও ইউজারনেম সংক্রান্ত পাতা। মেনু ও নিয়ম Meta যেকোনো সময় বদলাতে পারে। তথ্য যাচাই: ১৯ ডিসেম্বর ২০২৬।</em></p>", "cover_image": "blogs/uploads/71-facebook-page-name-cover.webp", "cover_alt": "Facebook পেজের নাম বদল গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Facebook পেজের নাম পরিবর্তন করার নিয়ম | Repdoc", "meta_desc": "Facebook পেজের নাম বদলাবেন কীভাবে? মোবাইল ও কম্পিউটারের ধাপ, নাম অনুমোদন না পাওয়ার কারণ, ইউজারনেম বদলের নিয়ম — Meta-র নির্দেশনা অনুযায়ী।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Facebook পেজ, পেজের নাম পরিবর্তন, Facebook username, Meta, পেজ সেটিংস", "related": ["facebook-monetization-joggota-check-niyom", "facebook-account-hack-uddhar-niyom", "youtube-channel-khola-video-upload-niyom"]}]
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
$urls[] = repdoc_canonical('blogs/category/tips/');
$urls[] = repdoc_canonical('blogs/');
$res = repdoc_indexnow_submit(array_values(array_unique($urls)));
echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\nDONE\n";
