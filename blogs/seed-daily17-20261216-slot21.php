<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 21:00 mobile battery guide 2026-12-16. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1216-slot21') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-battery-druto-sesh-koroniyo", "title": "মোবাইলের ব্যাটারি দ্রুত শেষ হলে করণীয় — চার্জ ধরে রাখার টিপস", "excerpt": "কোন অ্যাপ বেশি চার্জ খাচ্ছে বের করা, সেটিংস ঠিক করা, চার্জিং অভ্যাস ও ব্যাটারি হেলথ দেখে কখন বদলাতে হবে — ধাপে ধাপে পুরো গাইড।", "content_html": "<p>সকালে পুরো চার্জ দিয়ে বের হলেন, দুপুরেই ব্যাটারি ২০ শতাংশে নেমে গেল — এই সমস্যা শীতকালে আরও বাড়ে, কারণ ঠান্ডায় ব্যাটারির কার্যক্ষমতা সাময়িকভাবে কমে যায়। তবে বেশিরভাগ ক্ষেত্রেই কারণ থাকে কোনো একটি অ্যাপের ব্যাকগ্রাউন্ডে চলা, স্ক্রিনের অতিরিক্ত উজ্জ্বলতা কিংবা দুর্বল নেটওয়ার্ক। এই গাইডে ধাপে ধাপে দেখানো হলো কীভাবে নিজেই কারণ খুঁজে বের করে চার্জ ধরে রাখবেন, আর কখন বুঝবেন ব্যাটারি বদলানোর সময় এসেছে।</p>\n<h2>ধাপ ১: কোন অ্যাপ বেশি চার্জ খাচ্ছে দেখুন</h2>\n<ul>\n<li><strong>অ্যান্ড্রয়েড:</strong> Settings → Battery → Battery usage-এ যান। কোন অ্যাপ কত শতাংশ চার্জ খেয়েছে তা দেখা যাবে। ব্র্যান্ডভেদে মেনুর নাম কিছুটা আলাদা হতে পারে (যেমন Samsung-এ Battery and device care)।</li>\n<li><strong>আইফোন:</strong> Settings → Battery-তে গেলে গত ২৪ ঘণ্টা ও ১০ দিনের অ্যাপভিত্তিক ব্যবহার দেখা যায়।</li>\n<li>যে অ্যাপ আপনি কম ব্যবহার করেন অথচ তালিকার ওপরে আছে, সেটাই সন্দেহের জায়গা। Google-এর অফিসিয়াল গাইড অনুযায়ী, রাতে ফোন অব্যবহৃত রেখে সকালে ১০ শতাংশের বেশি চার্জ কমলে ব্যাকগ্রাউন্ডে কিছু চলছে বলে ধরে নেওয়া যায়।</li>\n</ul>\n<h2>ধাপ ২: ব্যাকগ্রাউন্ড ব্যবহার সীমিত করুন</h2>\n<ul>\n<li>সমস্যা করা অ্যাপের App info → Battery-তে গিয়ে <strong>Restricted</strong> বা ব্যাকগ্রাউন্ড ব্যবহার বন্ধ করে দিন। তবে মেসেজিং, ব্যাংকিং ও ইমেইল অ্যাপে এটি করলে নোটিফিকেশন দেরিতে আসতে পারে — সেগুলো Optimized-এই রাখুন।</li>\n<li>অপ্রয়োজনীয় অ্যাপ আনইনস্টল করুন; বিশেষ করে সম্প্রতি ইনস্টল করার পর থেকে সমস্যা শুরু হলে সেটি সরিয়ে পরীক্ষা করুন।</li>\n<li>অ্যাপ ও সিস্টেম আপডেট রাখুন — আপডেটে প্রায়ই ব্যাটারি-খরচের বাগ ঠিক করা হয়। তবে বড় সিস্টেম আপডেটের পর প্রথম কয়েক দিন চার্জ একটু বেশি খরচ হওয়া স্বাভাবিক বলে Google জানিয়েছে।</li>\n<li>ফোন একবার রিস্টার্ট করুন — আটকে থাকা কোনো প্রসেস থাকলে তা বন্ধ হয়ে যায়।</li>\n</ul>\n<h2>ধাপ ৩: স্ক্রিন ও সেটিংস ঠিক করুন</h2>\n<ul>\n<li><strong>উজ্জ্বলতা:</strong> Adaptive brightness চালু রাখুন, সবসময় সর্বোচ্চ উজ্জ্বলতায় রাখবেন না।</li>\n<li><strong>স্ক্রিন টাইমআউট:</strong> ৩০ সেকেন্ড বা ১ মিনিটে রাখুন, যাতে অব্যবহৃত স্ক্রিন জ্বলে না থাকে।</li>\n<li><strong>রিফ্রেশ রেট:</strong> ১২০Hz স্ক্রিন থাকলে প্রয়োজনে ৬০Hz-এ নামিয়ে আনলে চার্জ বাঁচে।</li>\n<li><strong>লোকেশন:</strong> Settings → Location-এ দেখুন কোন অ্যাপ সবসময় লোকেশন নিচ্ছে; বেশিরভাগ অ্যাপের জন্য “শুধু ব্যবহারের সময়” যথেষ্ট।</li>\n<li><strong>দুর্বল নেটওয়ার্ক:</strong> সিগন্যাল কম থাকলে ফোন বারবার নেটওয়ার্ক খুঁজতে গিয়ে বেশি চার্জ খায়। এমন জায়গায় অপ্রয়োজনে মোবাইল ডাটা বন্ধ রাখা বা বিমান মোড ব্যবহার করা যেতে পারে।</li>\n<li><strong>Battery Saver:</strong> চার্জ কম থাকলে Battery Saver / Low Power Mode চালু করুন — ব্যাকগ্রাউন্ড কাজ ও ভিজ্যুয়াল এফেক্ট কমিয়ে এটি চার্জ বাঁচায়।</li>\n</ul>\n<h2>ধাপ ৪: চার্জিং অভ্যাস</h2>\n<ul>\n<li>সম্ভব হলে ফোনের সঙ্গে আসা বা নির্মাতার অনুমোদিত চার্জার ও কেবল ব্যবহার করুন; নিম্নমানের চার্জারে চার্জ ধীর হয় এবং ব্যাটারির ক্ষতি হতে পারে।</li>\n<li>চার্জ দেওয়ার সময় ফোন গরম হলে কভার খুলে রাখুন এবং গেম/ভারী কাজ এড়িয়ে চলুন — অতিরিক্ত তাপ ব্যাটারির আয়ু কমায়।</li>\n<li>অনেক ফোনে Adaptive Charging বা ৮০ শতাংশে চার্জ সীমিত রাখার অপশন থাকে; রাতে চার্জে রাখলে এটি চালু রাখা ব্যাটারির জন্য ভালো।</li>\n<li>প্রতিদিন ০ শতাংশে নামিয়ে তারপর চার্জ দেওয়ার দরকার নেই — আধুনিক লিথিয়াম ব্যাটারিতে মাঝামাঝি চার্জে রাখাই স্বাভাবিক ব্যবহার।</li>\n</ul>\n<h2>ব্যাটারি হেলথ ও কখন বদলাতে হবে</h2>\n<ul>\n<li><strong>আইফোন:</strong> Settings → Battery → Battery Health-এ Maximum Capacity দেখা যায়। Apple-এর নকশা অনুযায়ী ব্যাটারি শত শত পূর্ণ চার্জ চক্রের পর মূল ধারণক্ষমতার প্রায় ৮০ শতাংশ ধরে রাখার কথা; এর নিচে নামলে বা “সার্ভিস” বার্তা এলে বদলানোর কথা ভাবুন।</li>\n<li><strong>অ্যান্ড্রয়েড:</strong> সব ফোনে হেলথ শতাংশ দেখা যায় না; কিছু মডেলে Battery সেটিংসে হেলথ বা চক্র সংখ্যা থাকে। না থাকলে লক্ষণ দেখে সিদ্ধান্ত নিন।</li>\n<li><strong>বদলানোর লক্ষণ:</strong> চার্জ থাকা অবস্থায় হঠাৎ বন্ধ হয়ে যাওয়া, স্বাভাবিক ব্যবহারে দিন না পারা, ফোন অস্বাভাবিক গরম হওয়া।</li>\n<li><strong>সতর্কতা:</strong> ব্যাটারি ফুলে গেলে (স্ক্রিন বা পেছনের ঢাকনা উঠে গেলে) ফোন ব্যবহার ও চার্জ দেওয়া বন্ধ করে দ্রুত সার্ভিস সেন্টারে যান — ফোলা ব্যাটারি নিরাপত্তার ঝুঁকি।</li>\n<li>ব্যাটারি বদলালে নির্মাতার অনুমোদিত সার্ভিস সেন্টার বা বিশ্বস্ত দোকান থেকে মানসম্মত ব্যাটারি লাগান; সস্তা নকল ব্যাটারিতে চার্জ আরও কম ধরে এবং ঝুঁকি থাকে।</li>\n</ul>\n<p>ফোন ধীর হয়ে যাওয়ার সমস্যাও থাকলে <a href=\"/blogs/android-phone-slow-druto-korar-upay/\">অ্যান্ড্রয়েড ফোন দ্রুত করার গাইডটি</a> দেখুন, আর ছবি-ভিডিওতে স্টোরেজ ভরে গেলে <a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a> গাইডটি কাজে লাগবে।</p>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\"><details open><summary>১. রাতে চার্জ কত শতাংশ কমলে সমস্যা বুঝব?</summary><p>Google-এর গাইড অনুযায়ী, পুরো চার্জ দিয়ে রাতে অব্যবহৃত রেখে সকালে ১০ শতাংশের বেশি কমলে ব্যাকগ্রাউন্ডে কোনো অ্যাপ বা সিস্টেম প্রসেস বেশি চার্জ খাচ্ছে — তখন Battery usage তালিকা দেখুন।</p></details><details><summary>২. শীতে ব্যাটারি দ্রুত শেষ হয় কেন?</summary><p>ঠান্ডায় লিথিয়াম ব্যাটারির রাসায়নিক বিক্রিয়া ধীর হয়ে যায়, ফলে চার্জ দ্রুত কম দেখায় এবং কখনো ফোন আগেভাগে বন্ধও হতে পারে। ফোন পকেটে বা উষ্ণ জায়গায় রাখলে এই প্রভাব কমে; এটি সাধারণত স্থায়ী ক্ষতি নয়।</p></details><details><summary>৩. সারারাত চার্জে রাখলে কি ব্যাটারি নষ্ট হয়?</summary><p>আধুনিক ফোন পুরো চার্জ হলে চার্জ নেওয়া নিজে থেকেই নিয়ন্ত্রণ করে। তবু দীর্ঘদিন ধরে ১০০ শতাংশে থাকা ও তাপ ব্যাটারির আয়ু কিছুটা কমাতে পারে — ফোনে Adaptive Charging বা চার্জ সীমার অপশন থাকলে চালু রাখুন।</p></details><details><summary>৪. ব্যাটারি সেভার সবসময় চালু রাখা কি ভালো?</summary><p>রাখা যায়, তবে এতে ব্যাকগ্রাউন্ড সিঙ্ক ও নোটিফিকেশন দেরি হতে পারে এবং পারফরম্যান্স কমতে পারে। চার্জ কম থাকলে বা বাইরে থাকলে চালু করাই বেশি কার্যকর।</p></details><details><summary>৫. ব্যাটারি হেলথ কত শতাংশ হলে বদলাতে হবে?</summary><p>সাধারণ নির্দেশনা হিসেবে মূল ধারণক্ষমতার প্রায় ৮০ শতাংশের নিচে নামলে বদলানোর কথা ভাবা যায়, বিশেষ করে যদি চার্জে দিন না পারে বা ফোন হঠাৎ বন্ধ হয়। শুধু সংখ্যা নয়, লক্ষণ দেখেই সিদ্ধান্ত নিন।</p></details></div>\n<h2>তথ্যসূত্র</h2>\n<ul><li>Google Pixel ব্যাটারি সমস্যা সমাধানের অফিসিয়াল গাইড: <a href=\"https://support.google.com/pixelphone/answer/14101646?hl=eN\" rel=\"noopener\">https://support.google.com/pixelphone/answer/14101646</a> (যাচাই: ১৬ ডিসেম্বর ২০২৬)</li></ul>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/android-phone-slow-druto-korar-upay/\">অ্যান্ড্রয়েড ফোন স্লো হলে দ্রুত করার উপায়</a></li><li><a href=\"/blogs/google-photos-storage-full-koroniyo/\">Google Photos স্টোরেজ ফুল হলে করণীয়</a></li><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>এই লেখা সাধারণ ধারণার জন্য। মেনুর নাম ও অপশন ফোনের মডেল ও সফটওয়্যার সংস্করণভেদে আলাদা হতে পারে; ব্যাটারি বদলানোর আগে নির্মাতার অফিসিয়াল নির্দেশনা বা অনুমোদিত সার্ভিস সেন্টারের পরামর্শ নিন।</em></p>", "cover_image": "blogs/uploads/29-mobile-battery-cover.webp", "cover_alt": "ব্যাটারি দ্রুত শেষ হলে করণীয় গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলের ব্যাটারি দ্রুত শেষ হলে করণীয় | Repdoc", "meta_desc": "মোবাইলের ব্যাটারি দ্রুত শেষ হলে কোন অ্যাপ চার্জ খাচ্ছে দেখুন, ব্যাকগ্রাউন্ড ব্যবহার সীমিত করুন, চার্জিং অভ্যাস বদলান ও ব্যাটারি হেলথ যাচাই করুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "মোবাইল ব্যাটারি, ব্যাটারি চার্জ, ব্যাটারি হেলথ, মোবাইল টিপস", "related": ["android-phone-slow-druto-korar-upay", "google-photos-storage-full-koroniyo", "mobile-scan-pdf-banano-niyom"]}]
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
