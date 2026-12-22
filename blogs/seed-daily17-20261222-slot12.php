<?php
declare(strict_types=1);
/** ONE-TIME seed — daily17 slot 12:00 mobile pdf password 2026-12-22. Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1222-slot12') { http_response_code(404); exit('Not found'); }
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
[{"slug": "mobile-pdf-password-deya-khola-niyom", "title": "মোবাইলে PDF-এ পাসওয়ার্ড দেওয়া ও খোলার নিয়ম", "excerpt": "মোবাইলে Adobe Acrobat দিয়ে PDF-এ পাসওয়ার্ড দেওয়ার ধাপ, জানা পাসওয়ার্ড দিয়ে কম্পিউটারে সুরক্ষা তোলার নিয়ম এবং পাসওয়ার্ড ভুলে গেলে করণীয়।", "content_html": "<p>দরখাস্ত, সনদ বা ব্যক্তিগত কাগজের PDF অন্যের কাছে পাঠানোর আগে অনেকেই তাতে <strong>পাসওয়ার্ড</strong> দিতে চান, যাতে ফাইলটি ভুল হাতে গেলেও সহজে খোলা না যায়। আবার উল্টো সমস্যাও হয় — নিজের PDF-এর পাসওয়ার্ড জানা আছে, কিন্তু প্রতিবার লিখতে বিরক্ত লাগে বলে পাসওয়ার্ড তুলে ফেলতে চান। এই গাইডে মোবাইলে Adobe Acrobat দিয়ে PDF-এ পাসওয়ার্ড দেওয়ার ধাপ, জানা পাসওয়ার্ড দিয়ে সুরক্ষা তোলার নিয়ম এবং পাসওয়ার্ড ভুলে গেলে আসল সীমাবদ্ধতা — সবই Adobe-র অফিসিয়াল নির্দেশিকা অনুযায়ী সাজানো হয়েছে। শুরুতেই জেনে রাখুন: মোবাইলে পাসওয়ার্ড বসাতে <strong>Acrobat সাবস্ক্রিপশন লাগে</strong> — এটি ফ্রি সুবিধা নয়।</p>\n<h2>মোবাইলে PDF-এ পাসওয়ার্ড দেওয়ার ধাপ (Android)</h2>\n<ol>\n<li>মোবাইলে <strong>Adobe Acrobat</strong> অ্যাপ খুলুন এবং নিচের মেনু থেকে <strong>Files</strong> বেছে নিন।</li>\n<li>ফাইলটি যেখানে আছে সেই <strong>অবস্থান (location)</strong> নির্বাচন করুন — ডিভাইস, Adobe ক্লাউড বা সংযুক্ত স্টোরেজ।</li>\n<li>যে PDF-টিতে পাসওয়ার্ড দেবেন, তার পাশে <strong>More options (⋯) &gt; Set password</strong> চাপুন।</li>\n<li>Set password বাক্সে পাসওয়ার্ড লিখুন এবং নিশ্চিত করতে <strong>আবার একই পাসওয়ার্ড</strong> লিখুন।</li>\n<li><strong>Done</strong> চাপুন।</li>\n<li>নিশ্চিতকরণ বার্তায় <strong>Open</strong> বেছে নিয়ে যাচাই করুন ফাইলটি সত্যিই পাসওয়ার্ড চাইছে কি না।</li>\n</ol>\n<p>Adobe জানিয়েছে, পাসওয়ার্ড বসালে মূল ফাইল বদলায় না — <strong>&lt;ফাইলের নাম&gt;_protected.pdf</strong> নামে একটি সুরক্ষিত কপি তৈরি হয়ে Adobe ক্লাউড স্টোরেজে সংরক্ষিত হয়। পাঠানোর সময় এই protected কপিটিই পাঠাচ্ছেন কি না নিশ্চিত হয়ে নিন; ভুল করে মূল (পাসওয়ার্ডছাড়া) ফাইল পাঠিয়ে দিলে সুরক্ষার কোনো মানে থাকে না। পাসওয়ার্ড-সুরক্ষিত ফাইলে মন্তব্য, হাইলাইট, এক্সপোর্ট, মার্জ, কমপ্রেস ও পৃষ্ঠা ক্রপের মতো কিছু সুবিধা কাজ করে না — সম্পাদনা দরকার হলে মূল ফাইলটি আলাদা করে রেখে দিন। মোবাইলে কাগজ স্ক্যান করে PDF বানাতে দেখুন: <a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a>।</p>\n<h2>ভালো পাসওয়ার্ড বাছাই ও নিরাপদে শেয়ার করা</h2>\n<ul>\n<li><strong>শক্ত পাসওয়ার্ড দিন:</strong> জন্মতারিখ, মোবাইল নম্বর বা 123456-এর মতো সহজে অনুমানযোগ্য পাসওয়ার্ড দেবেন না; বড়-ছোট হাতের অক্ষর, সংখ্যা ও চিহ্ন মিলিয়ে লম্বা পাসওয়ার্ড ব্যবহার করুন।</li>\n<li><strong>পাসওয়ার্ড আলাদা মাধ্যমে পাঠান:</strong> ফাইল যে মাধ্যমে পাঠালেন (যেমন ই-মেইল বা মেসেঞ্জার), পাসওয়ার্ড সেই একই বার্তায় না লিখে ফোন কল বা অন্য মাধ্যমে জানান — তাহলে একটি বার্তা ফাঁস হলেও ফাইল খোলা যাবে না।</li>\n<li><strong>নিজের কাছে লিখে রাখুন:</strong> পাসওয়ার্ড ভুলে গেলে তা উদ্ধারের কোনো উপায় নেই (নিচে দেখুন), তাই নিরাপদ জায়গায় লিখে রাখুন।</li>\n<li><strong>একই পাসওয়ার্ড সব জায়গায় নয়:</strong> ব্যাংক/মোবাইল ব্যাংকিংয়ের PIN বা অন্য অ্যাকাউন্টের পাসওয়ার্ড PDF-এর পাসওয়ার্ড হিসেবে ব্যবহার করবেন না।</li>\n<li>PDF সম্পাদনা বা সই করার দরকার হলে দেখুন: <a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সই করার নিয়ম</a>।</li>\n</ul>\n<h2>জানা পাসওয়ার্ড দিয়ে PDF-এর সুরক্ষা তোলা</h2>\n<p>পাসওয়ার্ড জানা থাকলে এবং ফাইলটি নিজের/অনুমতিপ্রাপ্ত হলে সুরক্ষা তুলে ফেলা যায়। Adobe-র নির্দেশিকা অনুযায়ী স্থায়ীভাবে পাসওয়ার্ড তুলতে <strong>কম্পিউটারে Acrobat</strong> (সাবস্ক্রিপশনসহ) ব্যবহার করতে হয়; মোবাইল অ্যাপে পাসওয়ার্ড দিয়ে ফাইল <em>খোলা</em> যায়, কিন্তু সুরক্ষা স্থায়ীভাবে ওঠে না। কম্পিউটারে ধাপগুলো:</p>\n<ol>\n<li>Acrobat-এ PDF-টি খুলুন; পাসওয়ার্ড চাইলে সঠিক পাসওয়ার্ড দিয়ে খুলুন।</li>\n<li><strong>All tools &gt; Protect a PDF</strong> বেছে নিন।</li>\n<li>বাম প্যানেলে <strong>Set security properties</strong> (Advanced Properties-এর অধীনে) খুলুন।</li>\n<li><strong>Security</strong> ট্যাবে গিয়ে <strong>Change Settings</strong> চাপুন।</li>\n<li>খোলার পাসওয়ার্ড তুলতে <strong>Require a password to open the document</strong> অপশনটি বন্ধ করুন; সম্পাদনা/ছাপার নিষেধাজ্ঞা তুলতে <strong>Restrict editing and printing of the document</strong> বন্ধ করুন — চাইলে permissions পাসওয়ার্ড লিখুন।</li>\n<li><strong>OK</strong> দিয়ে দুবার নিশ্চিত করে ফাইলটি <strong>Save</strong> করুন — সেভ না করলে নতুন সেটিং কার্যকর হবে না।</li>\n</ol>\n<p>সেভের পর ফাইলটি বন্ধ করে আবার খুলে দেখুন পাসওয়ার্ড আর চাইছে কি না। মনে রাখুন, সুরক্ষা তুলে ফেলা কপিটি যে কেউ খুলতে পারবে — তাই ব্যক্তিগত কাগজের ক্ষেত্রে সুরক্ষাহীন কপি কোথায় পাঠাচ্ছেন ভেবে নিন। ছবির সাইজ কমানোর দরকার হলে দেখুন: <a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ KB-তে কমানোর নিয়ম</a>।</p>\n<h2>পাসওয়ার্ড ভুলে গেলে কী হবে</h2>\n<ul>\n<li>Adobe স্পষ্ট জানিয়েছে: <strong>ভুলে যাওয়া পাসওয়ার্ড উদ্ধার করার কোনো উপায় নেই</strong> — Acrobat দিয়েও নয়। পাসওয়ার্ড সুরক্ষা এমনভাবেই তৈরি, যাতে পাসওয়ার্ড ছাড়া ফাইল খোলা না যায়।</li>\n<li>তাই পাসওয়ার্ড বসানোর আগেই তা নিরাপদ জায়গায় লিখে রাখুন এবং মূল ফাইলের একটি কপি নিজের কাছে সংরক্ষণ করুন।</li>\n<li>অন্যের পাঠানো PDF-এর পাসওয়ার্ড ভুলে গেলে প্রেরকের কাছে আবার পাসওয়ার্ড বা নতুন কপি চান — এটাই একমাত্র নির্ভরযোগ্য উপায়।</li>\n<li>অজানা ওয়েবসাইটে ব্যক্তিগত PDF আপলোড করে \"পাসওয়ার্ড ভাঙার\" চেষ্টা করবেন না — এতে আপনার কাগজ অন্যের হাতে চলে যেতে পারে, আর সফল হওয়ার নিশ্চয়তাও নেই। নিজের নয় এমন ফাইলের সুরক্ষা ভাঙার চেষ্টা করাও ঠিক নয়।</li>\n</ul>\n<h2>সাধারণ জিজ্ঞাসা (FAQ)</h2>\n<div class=\"blog-faq\">\n<details open><summary>১. মোবাইলে PDF-এ পাসওয়ার্ড দিতে কি টাকা লাগে?</summary><p>Adobe Acrobat মোবাইল অ্যাপে পাসওয়ার্ড বসাতে Acrobat সাবস্ক্রিপশন লাগে — এটি ফ্রি সুবিধা নয়। সাবস্ক্রিপশন থাকলে Android-এ Files থেকে ফাইল বেছে More options &gt; Set password দিয়ে পাসওয়ার্ড বসানো যায়।</p></details>\n<details><summary>২. পাসওয়ার্ড দিলে মূল ফাইলটির কী হয়?</summary><p>মূল ফাইল অপরিবর্তিত থাকে। &lt;ফাইলের নাম&gt;_protected.pdf নামে সুরক্ষিত কপি তৈরি হয়ে Adobe ক্লাউড স্টোরেজে জমা হয়। পাঠানোর সময় এই protected কপিটিই পাঠাতে হবে।</p></details>\n<details><summary>৩. মোবাইলেই কি PDF-এর পাসওয়ার্ড স্থায়ীভাবে তোলা যায়?</summary><p>মোবাইল অ্যাপে পাসওয়ার্ড দিয়ে ফাইল খোলা যায়, কিন্তু সুরক্ষা স্থায়ীভাবে তুলতে কম্পিউটারে Acrobat লাগে। সেখানে All tools &gt; Protect a PDF &gt; Set security properties থেকে পাসওয়ার্ডের অপশন বন্ধ করে সেভ করতে হয়।</p></details>\n<details><summary>৪. PDF-এর পাসওয়ার্ড ভুলে গেছি — উদ্ধার করা যাবে কি?</summary><p>না। Adobe জানিয়েছে ভুলে যাওয়া পাসওয়ার্ড উদ্ধারের কোনো উপায় নেই। নিজের ফাইল হলে মূল কপি থেকে আবার তৈরি করুন; অন্যের পাঠানো হলে প্রেরকের কাছে পাসওয়ার্ড বা নতুন কপি চান। অজানা সাইটে ব্যক্তিগত ফাইল আপলোড করবেন না।</p></details>\n<details><summary>৫. পাসওয়ার্ড কীভাবে নিরাপদে পাঠাব?</summary><p>ফাইল আর পাসওয়ার্ড একই বার্তায় পাঠাবেন না। ফাইল এক মাধ্যমে পাঠিয়ে পাসওয়ার্ড ফোন কল বা অন্য মাধ্যমে জানান। সহজে অনুমানযোগ্য পাসওয়ার্ড (জন্মতারিখ, মোবাইল নম্বর) এড়িয়ে চলুন এবং ব্যাংকের PIN PDF-এর পাসওয়ার্ড হিসেবে ব্যবহার করবেন না।</p></details>\n</div>\n<h2>সম্পর্কিত গাইড</h2>\n<ul><li><a href=\"/blogs/mobile-scan-pdf-banano-niyom/\">মোবাইলে স্ক্যান করে PDF বানানোর নিয়ম</a></li><li><a href=\"/blogs/mobile-pdf-edit-sign-korar-niyom/\">মোবাইলে PDF এডিট ও সই করার নিয়ম</a></li><li><a href=\"/blogs/chobir-size-komano-kb-niyom/\">ছবির সাইজ KB-তে কমানোর নিয়ম</a></li><li><a href=\"/blogs/category/tips/\">এই ক্যাটাগরির সব গাইড</a></li></ul>\n<p><em>তথ্যসূত্র: Adobe Acrobat অফিসিয়াল হেল্প — <a href=\"https://helpx.adobe.com/acrobat/mobile/share-files/password-protect.html\">Password-protect PDFs in Acrobat on mobile</a> (হালনাগাদ ১০ নভেম্বর ২০২৬) ও <a href=\"https://helpx.adobe.com/acrobat/desktop/protect-documents/protect-with-passwords/remove-passwords-from-pdfs.html\">Remove passwords from PDFs in Acrobat</a>; যাচাই করা হয়েছে ২২ ডিসেম্বর ২০২৬। অ্যাপের মেনু ও সাবস্ক্রিপশনের শর্ত হালনাগাদে বদলাতে পারে — অ্যাপে দেখানো তথ্যই চূড়ান্ত।</em></p>\n", "cover_image": "blogs/uploads/122-pdf-password-cover.webp", "cover_alt": "পিডিএফ পাসওয়ার্ড নিয়ম গাইডের কভার", "cat": "tips", "status": "published", "featured": 0, "meta_title": "মোবাইলে PDF-এ পাসওয়ার্ড দেওয়া ও খোলার নিয়ম | Repdoc", "meta_desc": "মোবাইলে PDF-এ পাসওয়ার্ড দেওয়ার ধাপ (Acrobat সাবস্ক্রিপশন লাগে), জানা পাসওয়ার্ড দিয়ে সুরক্ষা তোলা এবং পাসওয়ার্ড ভুলে গেলে করণীয় জানুন।", "official_topic": "", "related_tool_label": "", "related_tool_url": "", "tags": "PDF পাসওয়ার্ড, মোবাইলে PDF, Adobe Acrobat, PDF সুরক্ষা", "related": ["mobile-scan-pdf-banano-niyom", "mobile-pdf-edit-sign-korar-niyom", "chobir-size-komano-kb-niyom"]}]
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
