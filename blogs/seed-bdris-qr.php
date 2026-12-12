<?php
declare(strict_types=1);
/** ONE-TIME seed — expand QR relay section in post 36 (2026-12-12). Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-bdris-qr') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('bdris-tools-bebohar-guide', true);
if (!$post) { echo "POST NOT FOUND\n"; exit; }
$c = (string) $post['content_html'];
if (strpos($c, 'shot-36-relay-qr') !== false) { echo "ALREADY DONE\n"; exit; }
$section = <<<'SECTION'
<h2>QR স্ক্যান করে মোবাইল থেকে সরাসরি ছবি আপলোড</h2>
<p>সংযুক্তির কাগজ হাতে থাকলে কম্পিউটারে ছবি তুলে আপলোড করার ঝামেলা নেই — জন্ম ও সংশোধন ফরমে <strong>QR কোড</strong> দেখায়, মোবাইলে স্ক্যান করলেই ছবি পাঠানোর পেজ খুলে যায়। মোবাইলে লগইন লাগে না; লিংকটি একবারের জন্য, মেয়াদ <strong>১০ মিনিট</strong>।</p>
<div class="blog-howto"><ol class="blog-steps">
<li><strong>QR দেখান:</strong> জন্ম ফরমে প্রতিটি সংযুক্তির ঘরে (যেমন টিকা কার্ড, হাসপাতালের ছাড়পত্র) QR বাটন থাকে; সংশোধন ফরমে সংযুক্তি অংশে এক QR দিয়েই সব ছবি পাঠানো যায়, প্রতিটি ছবির ধরন মোবাইল থেকেই বেছে নিতে হয়।</li>
<li><strong>মোবাইলে স্ক্যান করুন:</strong> ফোনের ক্যামেরা দিয়ে QR স্ক্যান করলে ছবি পাঠানোর পেজ খুলবে — প্রতিটি সংযুক্তির জন্য আলাদা কার্ড, অবস্থা দেখাবে অপেক্ষমাণ / পাঠানো হয়েছে / গৃহীত হয়েছে।</li>
<li><strong>ছবি তুলুন বা গ্যালারি থেকে নিন:</strong> কার্ডের ক্যামেরা বাটনে সরাসরি ছবি তুলুন, অথবা গ্যালারি থেকে আগের তোলা ছবি বাছুন।</li>
<li><strong>ক্রপ ও সোজা করুন:</strong> ছবি বাঁকা হলে চার কোণ টেনে কাগজের কিনারা মিলিয়ে দিন — পারস্পেক্টিভ ঠিক হয়ে কাগজ সোজা হয়ে যাবে। Magic Color-এ ছবি পরিষ্কারও করা যায়।</li>
<li><strong>ছবি পাঠান:</strong> পাঠান বাটনে চাপ দিলে ছবি সরাসরি কম্পিউটারের ফরমের ওই ঘরে বসে যাবে — কার্ডে গৃহীত হয়েছে দেখালে বুঝবেন পৌঁছেছে।</li>
</ol></div>
<figure><img src="/blogs/uploads/shot-36-relay-qr.webp" width="780" height="600" alt="QR স্ক্যানের পর মোবাইলে ছবি পাঠানোর পেজ — টিকা কার্ডের কার্ডে ক্যামেরা ও গ্যালারি বাটন, অপেক্ষমাণ অবস্থা" loading="lazy"><figcaption>QR স্ক্যানের পর মোবাইলের ছবি পাঠানোর পেজ — প্রতিটি সংযুক্তির আলাদা কার্ড।</figcaption></figure>
<p>খেয়াল রাখুন: QR লিংকের মেয়াদ ১০ মিনিট, মেয়াদ শেষ হলে ফরম থেকে নতুন QR নিন। ছবি সর্বোচ্চ ১৬০০ পিক্সেলে সঙ্কুচিত হয়ে যায়, তাই বড় ছবিতেও আপলোড দ্রুত হয়।</p>

SECTION;
$anchor = '<h2>সাবস্ক্রিপশন: দাম ও যা যা পাবেন</h2>';
$pos = strpos($c, $anchor);
if ($pos === false) { echo "ANCHOR NOT FOUND\n"; exit; }
$c = substr($c, 0, $pos) . $section . "\n" . substr($c, $pos);
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['content_html'] = $c;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "UPDATED id=$saved\n" : "SAVE FAILED\n");
if ($saved > 0) {
    $res = repdoc_indexnow_submit([repdoc_canonical('blogs/bdris-tools-bebohar-guide/')]);
    echo 'indexnow: ' . json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}
echo "DONE\n";
