<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 wifi qr share 2026-12-20. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1220-slot12') { http_response_code(404); exit('Not found'); }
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
[{"slug": "wifi-qr-code-share-niyom", "title": "Wi-Fi পাসওয়ার্ড QR কোডে শেয়ার করার নিয়ম", "excerpt": "পাসওয়ার্ড না বলে QR কোড স্ক্যান করিয়েই অতিথিকে Wi-Fi-তে যুক্ত করার ধাপ, দোকানের জন্য ছাপানোর QR এবং নিরাপত্তা সতর্কতা — অফিসিয়াল হেল্প যাচাই করে গাইড।", "content_html": "<p>বাসা বা দোকানে অতিথি এলে Wi-Fi পাসওয়ার্ড মুখে বলা বা কাগজে লিখে দেওয়ার ঝামেলা এড়াতে <strong>QR কোডে শেয়ার</strong> করাই সহজ উপায় — অতিথি ক্যামেরা দিয়ে স্ক্যান করলেই নেটওয়ার্কে যুক্ত হয়ে যাবেন, পাসওয়ার্ড টাইপ করতে হবে না। এই গাইডে অ্যান্ড্রয়েড ফোনে QR দেখানোর ধাপ, স্ক্যান করে যুক্ত হওয়া, দোকানের জন্য ছাপানোর মতো QR বানানো এবং নিরাপত্তা সতর্কতা Google-এর অফিসিয়াল হেল্প (support.google.com) যাচাই করে সাজানো হয়েছে।</p>\n<h2>অ্যান্ড্রয়েড ফোনে Wi-Fi QR দেখানোর ধাপ</h2>\n<ol>\n<li>যে Wi-Fi নেটওয়ার্ক শেয়ার করবেন, ফোনটি আগে সেই নেটওয়ার্কে <strong>যুক্ত</strong> থাকতে হবে।</li>\n<li><strong>Settings → Network &amp; internet → Internet</strong>-এ যান (কোনো কোনো ফোনে শুধু <strong>Wi-Fi</strong> নামে থাকে; Samsung ফোনে <strong>Settings → Connections → Wi-Fi</strong>)।</li>\n<li>যুক্ত নেটওয়ার্কের নামের পাশের <strong>গিয়ার (সেটিংস) আইকনে</strong> চাপুন।</li>\n<li><strong>Share</strong> চাপুন (Samsung-এ <strong>QR code</strong> বোতাম)। চাইলে ফিঙ্গারপ্রিন্ট, ফেস বা PIN দিয়ে পরিচয় যাচাই করুন।</li>\n<li>স্ক্রিনে <strong>QR কোড</strong> আসবে — অতিথিকে সেটি স্ক্যান করতে বলুন। অনেক ফোনে QR-এর নিচে পাসওয়ার্ড লেখাও দেখা যায়, তাই স্ক্রিন অন্যকে দেওয়ার আগে খেয়াল রাখুন।</li>\n</ol>\n<p>Pixel ফোনে আরও দ্রুত উপায় আছে: স্ক্রিনের উপর থেকে সোয়াইপ করে Quick Settings খুলুন, <strong>Internet</strong> টাইলে চাপুন, তারপর নিচে <strong>Share Wi-Fi</strong> চাপলেই QR আসবে। মেনুর নাম ও অবস্থান ফোনের ব্র্যান্ড ও অ্যান্ড্রয়েড ভার্সনভেদে সামান্য বদলাতে পারে; Google-এর হেল্প অনুযায়ী কিছু ধাপে অ্যান্ড্রয়েড ১২ বা তার পরের ভার্সন লাগতে পারে। Share অপশন না পেলে ফোনের সফটওয়্যার হালনাগাদ করে আবার দেখুন।</p>\n<h2>QR স্ক্যান করে নেটওয়ার্কে যুক্ত হওয়া</h2>\n<ul>\n<li><strong>অ্যান্ড্রয়েড:</strong> ক্যামেরা অ্যাপ খুলে QR কোডের দিকে ধরুন, নেটওয়ার্কের নামসহ প্রম্পট এলে তাতে চাপুন; অথবা Wi-Fi সেটিংসে <strong>Add network</strong>-এর পাশের QR আইকন দিয়ে স্ক্যান করুন। ক্যামেরায় না হলে Google Lens দিয়েও স্ক্যান করা যায়।</li>\n<li><strong>আইফোন:</strong> ক্যামেরা অ্যাপ দিয়ে QR স্ক্যান করলে উপরে নেটওয়ার্কে যুক্ত হওয়ার নোটিফিকেশন আসবে, তাতে চাপুন।</li>\n<li>যুক্ত হওয়ার পর ইন্টারনেট না চললে নেটওয়ার্কের নাম ঠিক আছে কিনা এবং রাউটারে ইন্টারনেট আছে কিনা দেখুন। হোটেল/ক্যাফের মতো জায়গায় ব্রাউজারে আলাদা লগইন (captive portal) লাগতে পারে।</li>\n</ul>\n<h2>দোকান বা অফিসের জন্য ছাপানোর QR</h2>\n<ul>\n<li>অনেক ফোনে QR স্ক্রিন থেকে <strong>Save as image</strong> করে ছবিটি ছাপিয়ে কাউন্টারে রাখা যায়।</li>\n<li>রাউটারের অ্যাপ বা অ্যাডমিন প্যানেলেও অনেক সময় গেস্ট নেটওয়ার্কের QR বানানোর অপশন থাকে — রাউটারভেদে মেনু আলাদা, তাই আপনার রাউটারের নির্দেশিকা দেখুন।</li>\n<li>অতিথিদের জন্য আলাদা <strong>গেস্ট নেটওয়ার্ক</strong> চালু করে সেটির QR শেয়ার করাই ভালো — মূল নেটওয়ার্কের পাসওয়ার্ড তখন সবার হাতে যায় না।</li>\n<li>পাসওয়ার্ড বদলালে পুরনো ছাপানো QR আর কাজ করবে না — নতুন QR ছাপিয়ে পুরনোটা সরিয়ে ফেলুন।</li>\n</ul>\n<h2>নিরাপত্তা সতর্কতা</h2>\n<ul>\n<li>Wi-Fi QR কোডের ভিতরে নেটওয়ার্কের নাম ও <strong>আসল পাসওয়ার্ডই</strong> থাকে — যে স্ক্যান করবে, সে যুক্ত হতে পারবে। তাই QR ছবি ফেসবুক বা অচেনা কারো কাছে পাঠাবেন না।</li>\n<li>অচেনা জায়গার QR স্ক্যানের আগে নেটওয়ার্কের নাম মিলিয়ে দেখুন; সন্দেহজনক নাম হলে যুক্ত হবেন না।</li>\n<li>মাঝে মাঝে Wi-Fi পাসওয়ার্ড বদলান এবং শক্তিশালী পাসওয়ার্ড ব্যবহার করুন।</li>\n<li>ফোন ধীর হয়ে গেলে দেখুন <a href=\"/blogs/android-phone-slow-druto-korar-upay/\">অ্যান্ড্রয়েড ফোন স্লো হলে দ্রুত করার উপায়</a>; ব্যাটারি দ্রুত শেষ হলে <a href=\"/blogs/mobile-battery-druto-sesh-koroniyo/\">মোবাইল ব্যাটারি দ্রুত শেষ হলে করণীয়</a>। অ্যাকাউন্ট নিরাপদ রাখতে <a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ/নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a>ও দেখে নিন — Repdoc বা কোনো প্রতিষ্ঠানের কেউ আপনার PIN বা OTP চাইবে না।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. QR স্ক্যান করলে কি পাসওয়ার্ড জানা যায়?</summary><p>QR-এর ভিতরে পাসওয়ার্ডই থাকে, তাই স্ক্যান করে যুক্ত হওয়ার পাশাপাশি অনেক ফোনে সেভ করা নেটওয়ার্কের পাসওয়ার্ড পরে দেখাও যায়। এ কারণে শুধু বিশ্বস্ত লোককেই QR দেখান, আর অতিথিদের জন্য গেস্ট নেটওয়ার্ক ব্যবহার করুন।</p></details>\n<details><summary>২. Share অপশন পাচ্ছি না, কী করব?</summary><p>প্রথমে দেখুন ফোনটি ওই নেটওয়ার্কে যুক্ত আছে কিনা এবং সফটওয়্যার হালনাগাদ কিনা। Samsung ফোনে Share-এর বদলে QR code বোতাম থাকে। পুরনো অ্যান্ড্রয়েড ভার্সনে এই সুবিধা নাও থাকতে পারে।</p></details>\n<details><summary>৩. আইফোন থেকে কি Wi-Fi QR শেয়ার করা যায়?</summary><p>আইফোনের ক্যামেরা দিয়ে QR স্ক্যান করে যুক্ত হওয়া যায়। আইফোন থেকে শেয়ারের অপশন ভার্সনভেদে আলাদা হতে পারে; না পেলে অ্যান্ড্রয়েড ফোন বা রাউটারের অ্যাপ থেকে QR বানিয়ে নিন।</p></details>\n<details><summary>৪. QR ছাপিয়ে দোকানে রাখা কি নিরাপদ?</summary><p>গেস্ট নেটওয়ার্কের QR হলে তুলনামূলক নিরাপদ। মূল নেটওয়ার্কের QR সবার সামনে রাখবেন না, আর পাসওয়ার্ড বদলালে ছাপানো QR-ও বদলে ফেলুন।</p></details>\n<details><summary>৫. এটা কি হটস্পট শেয়ার করা?</summary><p>না। QR দিয়ে বাসা/দোকানের রাউটারের Wi-Fi শেয়ার হয়। মোবাইল ডেটা শেয়ার করতে হটস্পট চালু করতে হয়, যা আলাদা সেটিংস।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/android-phone-slow-druto-korar-upay/\">অ্যান্ড্রয়েড ফোন স্লো হলে দ্রুত করার উপায়</a></li><li><a href=\"/blogs/bkash-nagad-account-nirapod-rakhar-niyom/\">বিকাশ/নগদ অ্যাকাউন্ট নিরাপদ রাখার নিয়ম</a></li><li><a href=\"/blogs/mobile-battery-druto-sesh-koroniyo/\">মোবাইল ব্যাটারি দ্রুত শেষ হলে করণীয়</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Google Pixel হেল্প — <a href=\"https://support.google.com/pixelphone/answer/2819519?hl=en\">Connect to Wi-Fi networks on your Pixel phone</a> (Share Wi-Fi QR ধাপ); যাচাই করা হয়েছে ২০ ডিসেম্বর ২০২৬। মেনুর নাম ফোনের ব্র্যান্ড ও ভার্সনভেদে বদলাতে পারে।</em></p>", "cover_image": "blogs/uploads/88-wifi-qr-share-cover.webp", "cover_alt": "ওয়াই-ফাই কিউআর শেয়ার গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "Wi-Fi পাসওয়ার্ড QR কোডে শেয়ার করার নিয়ম | Repdoc", "meta_desc": "অ্যান্ড্রয়েড ফোনে Wi-Fi QR কোড দেখানো, স্ক্যান করে যুক্ত হওয়া, দোকানের জন্য QR ছাপানো ও নিরাপত্তা সতর্কতা ধাপে ধাপে জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "Wi-Fi QR, পাসওয়ার্ড শেয়ার, QR কোড, অ্যান্ড্রয়েড", "related": ["android-phone-slow-druto-korar-upay", "bkash-nagad-account-nirapod-rakhar-niyom", "mobile-battery-druto-sesh-koroniyo"]}]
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
