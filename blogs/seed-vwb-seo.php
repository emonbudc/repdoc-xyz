<?php
declare(strict_types=1);

/**
 * ONE-TIME SEO update — vwb-abedon-guide keyword strengthening
 * (owner instruction 2026-12-12, competitor SERP round 1).
 * Exact-anchor replacements/insertions only; each step reports
 * APPLIED/SKIP. Idempotent via marker check. Token-guarded;
 * replaced by a 404 stub right after the live run.
 */

if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seo-2026-vwb') {
    http_response_code(404);
    exit('Not found');
}

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) {
    require_once dirname(__DIR__) . '/src/indexnow.php';
}
if (!function_exists('repdoc_canonical')) {
    require_once dirname(__DIR__) . '/src/seo.php';
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}
blog_ensure_tables();
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }

$post = blog_post_by_slug('vwb-abedon-guide', true);
if (!$post) { echo "POST NOT FOUND\n"; exit; }
$id = (int) $post['id'];
$content = (string) $post['content_html'];

if (strpos($content, 'চালের কার্ড বনাম খাদ্যবান্ধব') !== false) {
    echo "SKIP already updated\nDONE\n";
    exit;
}

$steps = [
    // Intro: add চালের কার্ড / VWB Online Application / ঘরে বসে মোবাইল keywords.
    [
        'এই লেখায় জানবেন কারা আবেদন করতে পারবেন, কী কী লাগবে, আর অনলাইনে আবেদনের ধাপগুলো ঠিক কী।',
        'অনেকে এই কার্ডকে <strong>চালের কার্ড</strong> বলেও খোঁজেন। এই লেখায় জানবেন VWB আবেদনের যোগ্যতা, কী কী লাগবে, আর ঘরে বসে মোবাইল দিয়ে অনলাইনে VWB আবেদন (VWB Online Application) করার ধাপগুলো ঠিক কী।',
    ],
    // Heading: exact-phrase keywords VWB আবেদনের যোগ্যতা + ভিডব্লিউবি কার্ড কারা পাবেন.
    [
        '<h2>কারা আবেদন করতে পারবেন?</h2>',
        '<h2>VWB আবেদনের যোগ্যতা — ভিডব্লিউবি কার্ড কারা পাবেন?</h2>',
    ],
    // New sections before আবেদন করলেই কি কার্ড: কারা পাবেন না + বাছাই + পার্থক্য.
    [
        '<h2>আবেদন করলেই কি কার্ড পাওয়া যাবে?</h2>',
        '<h2>কারা ভিডব্লিউবি কার্ড পাবেন না?</h2>' . "\n"
        . '<ul><li>বয়স ২০ বছরের কম বা ৫০ বছরের বেশি হলে।</li><li>জাতীয় পরিচয়পত্র (NID) না থাকলে।</li><li>পরিবারে নিয়মিত বা স্থায়ী আয়ের উৎস থাকলে।</li><li>অন্য কোনো সরকারি সামাজিক নিরাপত্তা কর্মসূচির (যেমন বিধবা ভাতা, বয়স্ক ভাতা বা মা ও শিশু সহায়তা) সুবিধা পেলে — সাধারণত একই ব্যক্তি দুটি কর্মসূচির সুবিধা একসঙ্গে পান না।</li><li>সাম্প্রতিক চক্রে (যেমন ২০২৩-২৪ বা ২০২৫-২৭) VWB/ভিজিডি কার্ড পেয়ে থাকলে।</li><li>সিটি করপোরেশন বা পৌরসভা এলাকার বাসিন্দা হলে (কর্মসূচিটি মূলত গ্রামাঞ্চলের জন্য)।</li></ul>' . "\n"
        . '<h2>বাছাই প্রক্রিয়া কীভাবে হয়?</h2>' . "\n"
        . '<p>আবেদন জমা পড়ার পর তথ্য যাচাই হয়, তারপর ইউনিয়ন পর্যায়ের কমিটি যোগ্যতা ও অগ্রাধিকারের ভিত্তিতে তালিকা তৈরি করে এবং উপজেলা পর্যায়ে তা চূড়ান্ত হয়। প্রতিটি ইউনিয়নের বরাদ্দ অনুযায়ীই কার্ড দেওয়া হয়, তাই যোগ্য হলেও বরাদ্দের বাইরে থাকলে এই চক্রে কার্ড নাও মিলতে পারে। তালিকায় নাম না এলে হতাশ না হয়ে ইউনিয়ন পরিষদে খোঁজ নিন — অপেক্ষমাণ তালিকা বা পরের চক্রের সুযোগ সম্পর্কে সেখান থেকেই সঠিক তথ্য পাবেন।</p>' . "\n"
        . '<h2>চালের কার্ড বনাম খাদ্যবান্ধব ও টিসিবি কার্ড — পার্থক্য কোথায়?</h2>' . "\n"
        . '<p>অনেকে VWB কার্ডকে চালের কার্ড বলেন, কিন্তু সরকারের আরও দুটি পরিচিত কর্মসূচির সঙ্গে এটি গুলিয়ে ফেলা ঠিক নয়। <strong>খাদ্যবান্ধব কর্মসূচিতে</strong> দরিদ্র পরিবার নির্দিষ্ট কম দামে চাল কিনতে পারেন, আর <strong>টিসিবি কার্ডে</strong> ভর্তুকি দামে নিত্যপণ্য কেনা যায়। অন্যদিকে <strong>VWB (আগের ভিজিডি) কার্ডে</strong> নির্বাচিত অসচ্ছল নারী প্রতি মাসে বিনামূল্যে ৩০ কেজি চাল পান, সঙ্গে প্রশিক্ষণ ও সঞ্চয়ের সুযোগ থাকে — এটি নগদ টাকার ভাতা নয়।</p>' . "\n"
        . '<h2>আবেদন করলেই কি কার্ড পাওয়া যাবে?</h2>',
    ],
    // FAQ: exact phrase VWB আবেদন শেষ তারিখ.
    [
        '<summary>VWB আবেদনের শেষ তারিখ কবে?</summary>',
        '<summary>VWB আবেদন শেষ তারিখ কবে?</summary>',
    ],
    // FAQ additions before closing of blog-faq div (anchor: last existing FAQ end + </div>).
    [
        '<p>না। আবেদনের পর তথ্য যাচাই ও যোগ্যতার ভিত্তিতে ইউনিয়নের বরাদ্দ অনুযায়ী উপকারভোগী বাছাই করা হয়।</p></details></div>',
        '<p>না। আবেদনের পর তথ্য যাচাই ও যোগ্যতার ভিত্তিতে ইউনিয়নের বরাদ্দ অনুযায়ী উপকারভোগী বাছাই করা হয়।</p></details>'
        . '<details><summary>মাসে ৫০ কেজি চাল পাওয়া যাবে কি?</summary><p>না। VWB কর্মসূচিতে নির্বাচিত উপকারভোগী প্রতি মাসে ৩০ কেজি করে চাল পান। ৫০ কেজির কথা কোথাও শুনলে তা গুজব ধরে নিন এবং ইউনিয়ন পরিষদ থেকে যাচাই করুন।</p></details>'
        . '<details><summary>ভিজিডি আর ভিডব্লিউবি কি একই জিনিস?</summary><p>হ্যাঁ। আগের ভিজিডি (VGD) কর্মসূচিই এখন ভালনারেবল উইমেন বেনিফিট (VWB) নামে চলছে। তাই ভিজিডি কার্ড আবেদন আর ভিডব্লিউবি কার্ডের আবেদন একই কর্মসূচির আবেদন।</p></details>'
        . '<details><summary>বিধবা ভাতা পেলে কি VWB কার্ড পাওয়া যাবে?</summary><p>সাধারণত না। অন্য সরকারি সামাজিক নিরাপত্তা কর্মসূচির সুবিধাভোগীরা এই কর্মসূচির জন্য যোগ্য হন না — একই ব্যক্তি দুটি কর্মসূচির সুবিধা একসঙ্গে পান না।</p></details>'
        . '<details><summary>VWB কি নগদ টাকার ভাতা?</summary><p>না। এটি নগদ টাকার ভাতা নয় — নির্বাচিত নারী প্রতি মাসে ৩০ কেজি চাল পান, সঙ্গে প্রশিক্ষণ ও সঞ্চয়ের সুযোগ থাকে।</p></details>'
        . '<details><summary>একটি মোবাইল নম্বর দিয়ে কয়টি আবেদন করা যাবে?</summary><p>প্রকাশিত বিজ্ঞপ্তির তথ্য অনুযায়ী একটি মোবাইল নম্বর দিয়ে সর্বোচ্চ ১৫টি আবেদন করা যাবে। তবে প্রতিটি আবেদনে আবেদনকারীর নিজের তথ্য ও OTP যাচাই লাগবে।</p></details>'
        . '<details><summary>ইন্টারনেট না থাকলে অফলাইনে আবেদন করা যাবে কি?</summary><p>বিজ্ঞপ্তি অনুযায়ী দুর্গম এলাকায় মোবাইল অ্যাপে অফলাইনে আবেদন নেওয়ার সুযোগ আছে, তবে পরে সেই আবেদন অনলাইন সিস্টেমে এন্ট্রি করা বাধ্যতামূলক। নিজের এলাকায় এই সুযোগ আছে কি না ইউনিয়ন ডিজিটাল সেন্টার থেকে জেনে নিন।</p></details>'
        . '<details><summary>কার্ড না পেলে কী করব?</summary><p>ইউনিয়ন পরিষদে খোঁজ নিন — তালিকায় নাম না আসার কারণ, অপেক্ষমাণ তালিকা বা পরের চক্রের সুযোগ সম্পর্কে সেখান থেকেই সঠিক তথ্য পাবেন। কার্ড পাইয়ে দেওয়ার নামে কেউ টাকা চাইলে দেবেন না।</p></details>'
        . '</div>',
    ],
];

foreach ($steps as $i => [$anchor, $replacement]) {
    $n = substr_count($content, $anchor);
    if ($n !== 1) {
        echo "ABORT step " . ($i + 1) . " anchor count=$n\n";
        exit;
    }
    $content = str_replace($anchor, $replacement, $content);
    echo "APPLIED step " . ($i + 1) . "\n";
}

$tags = array_map(static fn($t) => (string) $t['name'], blog_post_tags($id));
foreach (['চালের কার্ড', 'VWB Online Application', 'VGD Card', 'ভিডব্লিউবি কার্ড', '৩০ কেজি চাল'] as $t) {
    if (!in_array($t, $tags, true)) $tags[] = $t;
}

$data = $post;
unset($data['cat_slug'], $data['cat_name']);
$data['content_html'] = $content;
$data['title'] = 'VWB আবেদন ২০২৭-২০২৯ (ভিজিডি কার্ড) — মাসে ৩০ কেজি চালের কার্ডে কারা, কীভাবে আবেদন করবেন';
$data['meta_title'] = 'VWB আবেদন ২০২৭-২০২৯ (ভিজিডি কার্ড) — ৩০ কেজি চালের কার্ডে আবেদনের নিয়ম | Repdoc';
$data['meta_desc'] = 'চালের কার্ড অনলাইন আবেদন ২০২৬: বিজ্ঞপ্তি অনুযায়ী VWB (ভিজিডি) আবেদন ৩১ ডিসেম্বর পর্যন্ত। যোগ্যতা ও dwavwb.gov.bd-তে আবেদনের ধাপ জেনে নিন।';
$data['excerpt'] = $data['meta_desc'];
$data['tags'] = implode(',', $tags);

$saved = blog_admin_save_post($data, $id);
echo $saved > 0 ? "SEO UPDATED: vwb-abedon-guide id=$id\n" : "SAVE FAILED\n";

if ($saved > 0) {
    $res = repdoc_indexnow_submit([
        repdoc_canonical('blogs/vwb-abedon-guide/'),
        repdoc_canonical('blogs/category/sarkari-seba/'),
        repdoc_canonical('blogs/'),
        repdoc_canonical(''),
    ]);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
