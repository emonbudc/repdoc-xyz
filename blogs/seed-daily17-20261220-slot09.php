<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 09:00 whatsapp channel 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot09') { http_response_code(404); exit('Not found'); }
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
[{"slug": "whatsapp-channel-khola-niyom", "title": "WhatsApp চ্যানেল খোলা ও ফলোয়ার বাড়ানোর নিয়ম", "excerpt": "WhatsApp চ্যানেল খোলার ধাপ, গ্রুপ থেকে পার্থক্য, লিংক ও QR শেয়ার করে ফলোয়ার বাড়ানো এবং প্রাইভেসি সেটিং — অফিসিয়াল হেল্প যাচাই করে গাইড।", "content_html": "<p>দোকান, পেজ বা প্রতিষ্ঠানের খবর একসঙ্গে অনেকের কাছে পৌঁছে দিতে <strong>WhatsApp চ্যানেল</strong> এখন সহজ উপায়। চ্যানেল হলো একমুখী সম্প্রচার (one-way broadcast) — অ্যাডমিন আপডেট পোস্ট করেন, ফলোয়াররা পড়েন, ইমোজি রিঅ্যাকশন দিতে বা পোলে ভোট দিতে পারেন, কিন্তু সরাসরি রিপ্লাই করতে পারেন না। এই গাইডে চ্যানেল খোলার ধাপ, লিংক শেয়ার, ফলোয়ার বাড়ানোর উপায় ও প্রাইভেসির বিষয়গুলো WhatsApp-এর অফিসিয়াল হেল্প সেন্টার (faq.whatsapp.com) যাচাই করে সাজানো হয়েছে।</p>\n<h2>চ্যানেল আর গ্রুপের পার্থক্য</h2>\n<ul>\n<li><strong>গ্রুপ:</strong> সবাই মেসেজ করতে পারে, সবার নম্বর সবার কাছে দেখা যায়, সদস্য সংখ্যার সীমা আছে।</li>\n<li><strong>চ্যানেল:</strong> শুধু অ্যাডমিন পোস্ট করেন; ফলোয়াররা অ্যাডমিনের প্রোফাইল নাম, ছবি বা <strong>ফোন নম্বর দেখতে পান না</strong> — আপডেট যায় চ্যানেলের নামে। ফলোয়ারের নম্বরও অ্যাডমিন দেখতে পান না।</li>\n<li>চ্যানেল <strong>পাবলিক</strong> — প্রাইভেট চ্যানেল খোলা যায় না। যে কেউ লিংক দিয়ে খুঁজে ফলো করতে ও গত <strong>৩০ দিনের</strong> আপডেট দেখতে পারে।</li>\n<li>চ্যানেলের আপডেট <strong>এন্ড-টু-এন্ড এনক্রিপ্টেড নয়</strong> এবং WhatsApp-এর Channels Guidelines অনুযায়ী যাচাই হয় — তাই ব্যক্তিগত তথ্য বা নিষিদ্ধ কনটেন্ট পোস্ট করা যাবে না।</li>\n</ul>\n<h2>চ্যানেল খোলার ধাপ (অ্যান্ড্রয়েড ও আইফোন)</h2>\n<ol>\n<li>WhatsApp হালনাগাদ (update) করে নিন — পুরনো ভার্সনে অপশন নাও থাকতে পারে।</li>\n<li><strong>Updates</strong> ট্যাবে যান (স্ট্যাটাস যেখানে থাকে)।</li>\n<li>Channels অংশে <strong>+</strong> আইকন বা তিন ডটের মেনু থেকে <strong>Create channel</strong> চাপুন, তারপর <strong>Continue</strong>।</li>\n<li><strong>চ্যানেলের নাম</strong> দিন — দোকান/প্রতিষ্ঠানের পরিচিত নামই ভালো, নাম যেন কনটেন্টের সঙ্গে মেলে।</li>\n<li>ছোট <strong>বিবরণ (description)</strong> লিখুন: কী পোস্ট করবেন, কত ঘন ঘন। ক্যামেরা আইকনে চাপ দিয়ে <strong>চ্যানেল আইকন/লোগো</strong> যোগ করুন। নাম, বিবরণ ও আইকন পরে বদলানো যায়।</li>\n<li><strong>Create channel</strong> চাপলেই চ্যানেল তৈরি। এরপর কনট্যাক্টদের আমন্ত্রণ পাঠানোর অপশন আসবে — চাইলে তখনই পাঠান, নইলে Skip করে পরে পাঠান।</li>\n</ol>\n<p>WhatsApp Business অ্যাপেও একইভাবে চ্যানেল খোলা যায়; কম্পিউটারে WhatsApp Web/ডেস্কটপ অ্যাপে Channels আইকন থেকে + চেপে একই ধাপে খোলা যায়। মেনুর নাম অ্যাপের ভার্সনভেদে সামান্য বদলাতে পারে। Create channel অপশন না পেলে অ্যাপ আপডেট করুন — ফিচারটি ধাপে ধাপে সব অ্যাকাউন্টে পৌঁছায়, তাই কারো কারো ক্ষেত্রে দেরি হতে পারে।</p>\n<h2>লিংক ও QR কোড শেয়ার করে ফলোয়ার বাড়ানো</h2>\n<ul>\n<li>চ্যানেল খুললেই একটি <strong>লিংক</strong> (whatsapp.com/channel/...) ও <strong>QR কোড</strong> পাওয়া যায় — চ্যানেলের তথ্য (info) পেজ থেকে লিংক কপি বা QR শেয়ার করুন।</li>\n<li>লিংকটি Facebook পেজ, দোকানের সাইনবোর্ড, ক্যাশ মেমো ও স্ট্যাটাসে দিন। পেজের নাম ঠিকঠাক রাখতে দেখুন <a href=\"/blogs/facebook-page-name-poriborton-niyom/\">Facebook পেজের নাম পরিবর্তনের নিয়ম</a>; দোকান Google Maps-এ থাকলে সেখানেও লিংক যোগ করুন — <a href=\"/blogs/google-maps-dokan-jog-korar-niyom/\">Google Maps-এ দোকান যোগ করার নিয়ম</a>।</li>\n<li>নিয়মিত কিন্তু পরিমিত পোস্ট করুন — প্রতিদিনের অফার/খবর, সপ্তাহে কয়েকবারই যথেষ্ট। অতিরিক্ত পোস্টে ফলোয়ার বিরক্ত হয়ে আনফলো করে।</li>\n<li>মাঝে মাঝে <strong>পোল</strong> দিন (কোন পণ্য আগে আনবেন ইত্যাদি) — ফলোয়ার অংশ নিলে চ্যানেল সক্রিয় থাকে।</li>\n<li>কাউকে জোর করে ফলো করাবেন না, অচেনা নম্বরে বারবার আমন্ত্রণ পাঠাবেন না — স্প্যাম আচরণে চ্যানেলের বিরুদ্ধে ব্যবস্থা হতে পারে।</li>\n</ul>\n<h2>প্রাইভেসি ও নিরাপত্তা</h2>\n<ul>\n<li>ফলোয়াররা আপনার নম্বর দেখেন না, তবে <strong>অ্যাডমিনরা পরস্পরের নম্বর, নাম ও ছবি দেখতে পান</strong> — তাই শুধু বিশ্বস্ত লোককেই অ্যাডমিন করুন। অ্যাডমিন আমন্ত্রণ পাঠালে আমন্ত্রিত ব্যক্তি আপনার নম্বর দেখতে পাবেন।</li>\n<li>সব অ্যাডমিনের অ্যাকাউন্টে <strong>two-step verification</strong> চালু রাখুন।</li>\n<li>চ্যানেলে নিজের বা অন্যের ব্যক্তিগত তথ্য (নম্বর, ঠিকানা, NID ইত্যাদি) পোস্ট করবেন না — আপডেট পাবলিক এবং ফলোয়াররা মিডিয়া সেভ করে রাখতে পারেন।</li>\n<li>Repdoc বা WhatsApp-এর কেউ আপনার PIN বা OTP চাইবে না — কেউ চাইলে দেবেন না। অ্যাকাউন্ট নিরাপদ রাখার আরও নিয়ম দেখুন <a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a>।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. WhatsApp চ্যানেল খুলতে কি টাকা লাগে?</summary><p>না, চ্যানেল খোলা ও ফলো করা ফ্রি। সাধারণ WhatsApp বা WhatsApp Business — দুটো অ্যাপেই খোলা যায়।</p></details>\n<details><summary>২. ফলোয়াররা কি আমার ফোন নম্বর দেখতে পাবেন?</summary><p>না। আপডেট চ্যানেলের নামে যায়; ফলোয়াররা অ্যাডমিনের প্রোফাইল নাম, ছবি বা নম্বর দেখতে পান না। তবে অ্যাডমিনরা পরস্পরের নম্বর দেখতে পান।</p></details>\n<details><summary>৩. চ্যানেল কি প্রাইভেট করা যায়?</summary><p>না, সব চ্যানেল পাবলিক। যে কেউ লিংক দিয়ে ফলো করতে পারে এবং গত ৩০ দিনের আপডেট দেখতে পারে।</p></details>\n<details><summary>৪. Create channel অপশন পাচ্ছি না, কী করব?</summary><p>প্রথমে WhatsApp আপডেট করুন এবং Updates ট্যাবের Channels অংশে খুঁজুন। ফিচারটি ধাপে ধাপে চালু হয়, তাই কোনো কোনো অ্যাকাউন্টে পৌঁছাতে দেরি হতে পারে।</p></details>\n<details><summary>৫. ফলোয়াররা কি মেসেজ করতে পারবেন?</summary><p>না, চ্যানেল একমুখী। ফলোয়াররা শুধু ইমোজি রিঅ্যাকশন দিতে ও পোলে ভোট দিতে পারেন, সরাসরি রিপ্লাই বা মেসেজ করতে পারেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/whatsapp-notun-feature-bebohar-niyom/\">WhatsApp-এর নতুন ফিচার ব্যবহারের নিয়ম</a></li><li><a href=\"/blogs/facebook-page-name-poriborton-niyom/\">Facebook পেজের নাম পরিবর্তনের নিয়ম</a></li><li><a href=\"/blogs/google-maps-dokan-jog-korar-niyom/\">Google Maps-এ দোকান যোগ করার নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: WhatsApp হেল্প সেন্টার — <a href=\"https://faq.whatsapp.com/671443411431514\">চ্যানেলে নিরাপত্তা ও প্রাইভেসি (অ্যাডমিন)</a> ও <a href=\"https://faq.whatsapp.com/809740894165112/?helpref=hc_fnav\">WhatsApp Business-এ চ্যানেল</a>; যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। মেনুর নাম ও ফিচার অ্যাপের ভার্সনভেদে বদলাতে পারে।</em></p>", "cover_image": "blogs/uploads/85-whatsapp-channel-cover.webp", "cover_alt": "হোয়াটসঅ্যাপ চ্যানেল খোলার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "WhatsApp চ্যানেল খোলার নিয়ম ও ফলোয়ার বাড়ানো | Repdoc", "meta_desc": "WhatsApp চ্যানেল কীভাবে খুলবেন, লিংক ও QR কোড শেয়ার করে ফলোয়ার বাড়াবেন এবং প্রাইভেসি ঠিক রাখবেন — ধাপে ধাপে জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "WhatsApp চ্যানেল, চ্যানেল খোলা, ফলোয়ার, WhatsApp Business", "related": ["whatsapp-notun-feature-bebohar-niyom", "facebook-page-name-poriborton-niyom", "google-maps-dokan-jog-korar-niyom"]}]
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
