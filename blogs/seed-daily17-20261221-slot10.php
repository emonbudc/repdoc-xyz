<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 10:00 online gd 2026-12-21. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1221-slot10') { http_response_code(404); exit('Not found'); }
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
[{"slug": "online-gd-korar-niyom-thana", "title": "অনলাইনে থানায় সাধারণ ডায়েরি (GD) করার নিয়ম", "excerpt": "gd.police.gov.bd ও Online GD অ্যাপে ঘরে বসে জিডি করার নিয়ম: রেজিস্ট্রেশন, আবেদনের ধাপ, কোন বিষয়ে হবে, আর কখন থানায় যেতে হবে।", "content_html": "<p>মোবাইল, জাতীয় পরিচয়পত্র, সার্টিফিকেট বা অন্য কোনো জিনিস হারিয়ে গেলে থানায় <strong>সাধারণ ডায়েরি (GD)</strong> করা লাগে — পরে সিম তোলা, কার্ড রি-ইস্যু বা কাগজপত্রের কাজে এই জিডির কপি/নম্বর চাওয়া হয়। এখন বাংলাদেশ পুলিশের <strong>অনলাইন জিডি</strong> সেবায় ঘরে বসেই আবেদন করা যায়: অফিসিয়াল পোর্টাল <strong>gd.police.gov.bd</strong> ও <strong>Online GD</strong> মোবাইল অ্যাপের মাধ্যমে। এই গাইডে কোন ক্ষেত্রে অনলাইনে জিডি হবে, রেজিস্ট্রেশন ও আবেদনের ধাপ, আর কখন সরাসরি থানায় যেতে হবে — সব সাজানো হয়েছে। কার্ড হারালে দেখুন: <a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a>।</p>\n<h2>জিডি কখন লাগে, আর জিডি মানে মামলা নয়</h2>\n<ul>\n<li><strong>জিনিস হারানো বা পাওয়া:</strong> মোবাইল, পরিচয়পত্র, পাসপোর্ট, সার্টিফিকেট, ব্যাগ ইত্যাদি হারালে বা অন্যের হারানো জিনিস পেলে। অনলাইন জিডি মূলত এই হারানো/পাওয়া বিষয়ের জন্যই।</li>\n<li>জিডি হলো থানায় ঘটনার <strong>লিখিত রেকর্ড</strong> — এতে কারও বিচার শুরু হয় না।</li>\n<li>চুরি, ছিনতাই, মারধর বা অন্য <strong>আমলযোগ্য অপরাধ</strong> ঘটলে জিডি যথেষ্ট নয়; থানায় এজাহার দিয়ে মামলা করতে হয়। অনলাইনে আবেদন করলেও বিষয়টি মামলার যোগ্য হলে অভিযোগের কপি/কোড নিয়ে থানায় যেতে হতে পারে।</li>\n<li>জরুরি বিপদে জিডির অপেক্ষা না করে সরাসরি <strong>৯৯৯</strong>-এ কল করুন (দেখুন: <a href=\"/blogs/jatiyo-joruri-seba-999-333-niyom/\">জাতীয় জরুরি সেবা ৯৯৯ ও ৩৩৩</a>)।</li>\n</ul>\n<h2>শুরু করার আগে যা লাগবে</h2>\n<ul>\n<li><strong>জাতীয় পরিচয়পত্র (NID) নম্বর</strong> ও বর্তমান ঠিকানা।</li>\n<li>নিজের <strong>সচল মোবাইল নম্বর</strong> — SMS-এ OTP কোড আসবে, আর এই নম্বরটিই পরে ইউজার নেম হিসেবে কাজ করবে।</li>\n<li>রেজিস্ট্রেশনের সময় <strong>লাইভ ছবি</strong> তোলার জন্য ক্যামেরাসহ স্মার্টফোন।</li>\n<li>ঘটনার <strong>তারিখ, সময় ও স্থান</strong>, হারানো জিনিসের বিবরণ; থাকলে সংশ্লিষ্ট কাগজ/ছবি (যেমন কার্ডের কপি, মোবাইলের IMEI নম্বর)। ফোন হারালে দেখুন: <a href=\"/blogs/hariye-jawa-phone-khuje-pawar-niyom/\">হারিয়ে যাওয়া ফোন খুঁজে পাওয়ার নিয়ম</a>।</li>\n</ul>\n<h2>প্রথম ধাপ: অ্যাপে রেজিস্ট্রেশন</h2>\n<p>অফিসিয়াল পোর্টালের নির্দেশনা অনুযায়ী রেজিস্ট্রেশন করতে হয় <strong>Online GD অ্যাপ</strong> থেকে (Google Play-তে বাংলাদেশ পুলিশের অফিশিয়াল অ্যাপটি নামান; একই নামের ভুয়া অ্যাপ থেকে সাবধান)।</p>\n<ol>\n<li>অ্যাপে <strong>রেজিস্ট্রেশন</strong>-এ ক্লিক করে জাতীয় পরিচয়পত্র নম্বর ও বর্তমান ঠিকানা লিখুন।</li>\n<li>নিজের <strong>লাইভ ছবি</strong> তুলুন; তারপর সচল মোবাইল নম্বর, ই-মেইল (যদি থাকে) ও একটি পাসওয়ার্ড দিন।</li>\n<li>মোবাইলে SMS-এ আসা <strong>OTP কোড</strong> যথাস্থানে লিখলে রেজিস্ট্রেশন সম্পন্ন হবে।</li>\n<li>লগইন পেজে ইউজার হিসেবে <strong>মোবাইল নম্বর</strong> ও পাসওয়ার্ড দিয়ে লগইন করুন। রেজিস্ট্রেশনের পর অ্যাপ বা ওয়েবসাইট (gd.police.gov.bd) — যেকোনো মাধ্যমেই জিডির আবেদন করা যায়।</li>\n</ol>\n<h2>দ্বিতীয় ও তৃতীয় ধাপ: জিডির আবেদন</h2>\n<ol>\n<li>লগইন করে <strong>অভিযোগের ধরন</strong> বাছুন — কী হারিয়েছে অথবা কী খুঁজে পেয়েছেন তা নির্বাচন করুন।</li>\n<li>কোন <strong>জেলার কোন থানায়</strong> জিডি করতে চান তা বেছে নিন (ঘটনাস্থল/হারানোর এলাকার থানা), ঘটনার <strong>সময় ও স্থান</strong> লিখে \"পরবর্তী\" বাটনে ক্লিক করুন।</li>\n<li>বর্তমান ঠিকানা ও ঘটনা সম্পর্কে <strong>বিস্তারিত বিবরণ</strong> লিখুন; অভিযোগ-সংক্রান্ত কোনো ডকুমেন্ট থাকলে যুক্ত করুন।</li>\n<li>সব তথ্য মিলিয়ে দেখে <strong>\"সাবমিট\"</strong> বাটনে জমা দিন; ভুল থাকলে \"এডিট\" করে ঠিক করুন।</li>\n<li>আবেদন সম্পন্ন হলে পরে লগইন করে জিডির <strong>সর্বশেষ অবস্থা</strong> জানা যাবে। অভিযোগ জিডির যোগ্য হলে জিডি নম্বরসহ ডিজিটাল কপি পাওয়া যায় — সেটি ডাউনলোড/সংরক্ষণ করে রাখুন।</li>\n</ol>\n<h2>থানায় গিয়ে জিডি করতে হলে</h2>\n<ul>\n<li>ঘটনাস্থলের থানায় গিয়ে ভারপ্রাপ্ত কর্মকর্তা (ওসি) বরাবর লিখিত আবেদন দিন; থানায় নির্ধারিত ফরমও থাকতে পারে। নিজের পরিচয়পত্রের কপি সঙ্গে নিন।</li>\n<li>আবেদনের <strong>দুই কপি</strong> নিলে এক কপিতে জিডি নম্বর, তারিখ, সিল ও স্বাক্ষরসহ প্রাপ্তি-কপি পাওয়া যায় — সেই কপিটিই পরে সব কাজে লাগে, যত্নে রাখুন।</li>\n<li>জিডি করতে <strong>সরকারি ফি লাগে না</strong>। কেউ টাকা, PIN বা OTP চাইলে দেবেন না — পুলিশ বা Repdoc কেউ PIN/OTP চায় না।</li>\n</ul>\n<h2>সাধারণ ভুল ও সতর্কতা</h2>\n<ul>\n<li><strong>মিথ্যা বা ভুল তথ্য</strong> দিয়ে জিডি করা — তথ্য সত্য ও নির্ভুল হতে হবে; ভুল বিবরণ পরে নিজেরই ক্ষতি করে।</li>\n<li>ভুয়া ওয়েবসাইট/অ্যাপে NID নম্বর ও OTP দেওয়া — ঠিকানা নিজে টাইপ করে <strong>gd.police.gov.bd</strong>-তে ঢুকুন, অ্যাপের প্রকাশক বাংলাদেশ পুলিশ কি না যাচাই করুন।</li>\n<li>অপরাধের ঘটনায় শুধু জিডি করে বসে থাকা — আমলযোগ্য অপরাধে এজাহার/মামলাই সঠিক পথ।</li>\n<li>জিডি নম্বর/কপি সংরক্ষণ না করা — সিম তোলা বা কার্ড রি-ইস্যুতে আবার চাওয়া হতে পারে।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. অনলাইনে জিডি কোথা থেকে করা যায়?</summary><p>বাংলাদেশ পুলিশের অফিসিয়াল পোর্টাল gd.police.gov.bd ও Online GD মোবাইল অ্যাপ থেকে। রেজিস্ট্রেশন অ্যাপে করতে হয়; এরপর অ্যাপ বা ওয়েবসাইট যেকোনো মাধ্যমেই আবেদন করা যায়।</p></details>\n<details><summary>২. অনলাইন জিডিতে কী কী লাগবে?</summary><p>জাতীয় পরিচয়পত্র নম্বর, বর্তমান ঠিকানা, সচল মোবাইল নম্বর (OTP আসবে), রেজিস্ট্রেশনে লাইভ ছবি, আর ঘটনার তারিখ-সময়-স্থান ও বিবরণ।</p></details>\n<details><summary>৩. কোন বিষয়ে অনলাইনে জিডি হবে?</summary><p>মূলত জিনিস হারানো ও পাওয়া বিষয়ে। বিষয়টি মামলার যোগ্য অপরাধ হলে অনলাইনে নিষ্পত্তি হবে না — অভিযোগের কপি/কোড নিয়ে থানায় যেতে হতে পারে।</p></details>\n<details><summary>৪. জিডি করতে টাকা লাগে কি?</summary><p>জিডি করতে সরকারি ফি লাগে না। কেউ টাকা, PIN বা OTP চাইলে দেবেন না।</p></details>\n<details><summary>৫. জিডির কপি বা নম্বর কীভাবে পাব?</summary><p>অনলাইনে আবেদনের পর লগইন করে সর্বশেষ অবস্থা দেখা যায়; অভিযোগ গৃহীত হলে জিডি নম্বরসহ ডিজিটাল কপি পাওয়া যায়। থানায় করলে সিল-স্বাক্ষরসহ প্রাপ্তি-কপি সংরক্ষণ করুন।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/nid-hariye-gele-koroniyo-guide/\">NID হারিয়ে গেলে করণীয়</a></li><li><a href=\"/blogs/hariye-jawa-phone-khuje-pawar-niyom/\">হারিয়ে যাওয়া ফোন খুঁজে পাওয়ার নিয়ম</a></li><li><a href=\"/blogs/jatiyo-joruri-seba-999-333-niyom/\">জাতীয় জরুরি সেবা ৯৯৯ ও ৩৩৩ ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/category/sarkari-seba/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: বাংলাদেশ পুলিশ অনলাইন জিডি পোর্টাল (gd.police.gov.bd) — রেজিস্ট্রেশন ও আবেদনের ধাপ, ২১ ডিসেম্বর ২০২৬ যাচাই করা। সেবার নিয়ম বদলাতে পারে — চূড়ান্ত তথ্যের জন্য অফিসিয়াল পোর্টাল ও সংশ্লিষ্ট থানাই প্রযোজ্য। জরুরি প্রয়োজনে কল করুন ৯৯৯।</em></p>\n", "cover_image": "blogs/uploads/103-online-gd-cover.webp", "cover_alt": "অনলাইনে GD করার নিয়ম গাইডের কভার", "cat": "sarkari-seba", "status": "published", "featured": 0, "meta_title": "অনলাইনে GD করার নিয়ম: gd.police.gov.bd গাইড | Repdoc", "meta_desc": "অনলাইনে সাধারণ ডায়েরি (GD) করার ধাপে ধাপে নিয়ম: Online GD অ্যাপে রেজিস্ট্রেশন, OTP, হারানো/পাওয়া আবেদন, জিডি কপি ও থানায় যাওয়ার ক্ষেত্র।", "official_topic": "online-gd", "related_tool_label": "", "related_tool_url": "", "tags": "অনলাইন জিডি, সাধারণ ডায়েরি, GD, বাংলাদেশ পুলিশ, থানা", "related": ["nid-hariye-gele-koroniyo-guide", "hariye-jawa-phone-khuje-pawar-niyom", "jatiyo-joruri-seba-999-333-niyom"]}]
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
