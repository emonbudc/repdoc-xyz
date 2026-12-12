<?php
declare(strict_types=1);
/** ONE-TIME update (2026-12-12): BDRIS Tools became subscription-based
 *  (499/899/1299, 7-day grace for pre-2026-12-12 accounts until
 *  2026-12-19 23:59). Remove every "সম্পূর্ণ ফ্রি" claim from the
 *  bdris-tools-ki post (title, meta, excerpt, body incl. FAQ — the
 *  FAQPage schema is generated from the body). Idempotent: running
 *  again finds nothing to replace. Stub to 404 after the live run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-bdris-price') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (!function_exists('repdoc_indexnow_submit')) require_once dirname(__DIR__) . '/src/indexnow.php';
if (!function_exists('repdoc_canonical')) require_once dirname(__DIR__) . '/src/seo.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
blog_ensure_tables();
$post = blog_post_by_slug('bdris-tools-ki', true);
if (!$post) { echo "NOT FOUND\n"; exit; }

$priceLine = 'সাবস্ক্রিপশন মাসিক ৳৪৯৯, ৬ মাস ৳৮৯৯, ১ বছর ৳১,২৯৯';
$graceLine = '১২ ডিসেম্বর ২০২৬-এর আগে তৈরি অ্যাকাউন্ট ১৯ ডিসেম্বর ২০২৬ রাত ১১:৫৯ পর্যন্ত গ্রেস পিরিয়ডে আগের মতোই ব্যবহার করতে পারবে।';

/* [pattern, replacement] — patterns tolerate inline tags splitting words. */
$subs = [
    // Title / meta / excerpt free claims.
    ['/তাও আবার সম্পূর্ণ ফ্রি!/', 'একই ড্যাশবোর্ডে'],
    ['/Repdoc-এর এই টুল সম্পূর্ণ ফ্রি।/', 'Repdoc সাবস্ক্রিপশনে (' . $priceLine . ') BDRIS Toolsসহ সব টুল ও রিসোর্স আনলিমিটেড।'],
    ['/সম্পূর্ণ ফ্রি টুল/', 'সাবস্ক্রিপশন টুল'],
    // Intro claim.
    ['/আর সবচেয়ে বড় কথা\s*—\s*(<[^>]+>)?টুলটি ব্যবহার করতে কোনো টাকা লাগে না, সম্পূর্ণ ফ্রি।(<\/[^>]+>)?/',
     'আর সাবস্ক্রিপশন নিলে (' . $priceLine . ') BDRIS Tools-এর পাশাপাশি Repdoc-এর সব টুল ও রিসোর্স আনলিমিটেড ব্যবহার করা যায়।'],
    // "এক নজরে" cost row.
    ['/সম্পূর্ণ ফ্রি \(সরকারি ফি আগের নিয়মেই প্রযোজ্য\)/',
     $priceLine . ' (সরকারি ফি আগের নিয়মেই প্রযোজ্য)'],
    // Disclaimer sentence.
    ['/সরকারি ফিও আগের নিয়মেই প্রযোজ্য; ফ্রি হলো শুধু এই টুলের ব্যবহার।/',
     'সরকারি ফিও আগের নিয়মেই প্রযোজ্য; Repdoc সাবস্ক্রিপশনের খরচ (' . $priceLine . ') শুধু এই টুলসহ Repdoc-এর সব টুল ও রিসোর্স ব্যবহারের জন্য।'],
    // FAQ: how much does it cost.
    ['/টুলটি সম্পূর্ণ ফ্রি\s*—\s*ব্যবহারের জন্য কোনো চার্জ বা সাবস্ক্রিপশন লাগে না।/',
     'BDRIS Tools Repdoc সাবস্ক্রিপশনের অংশ — ' . $priceLine . '। বিকাশ বা নগদে সেন্ড মানি করে TrxID জমা দিলে যাচাই শেষে সাবস্ক্রিপশন চালু হয়, আর মেয়াদজুড়ে সব টুল ও রিসোর্স আনলিমিটেড। ' . $graceLine],
    // Who-can-use: access permission -> subscription.
    ['/অ্যাকাউন্টে BDRIS Tools-এর অ্যাক্সেস অনুমতি থাকতে হয়/',
     'অ্যাকাউন্টে সক্রিয় Repdoc সাবস্ক্রিপশন থাকতে হয় (' . $priceLine . ')'],
    ['/অ্যাকাউন্টে BDRIS Tools-এর অ্যাক্সেস অনুমতি আছে/',
     'অ্যাকাউন্টে সক্রিয় Repdoc সাবস্ক্রিপশন আছে'],
    // Any leftover bare claim.
    ['/সম্পূর্ণ ফ্রি/', $priceLine],
];

$d = $post;
unset($d['cat_slug'], $d['cat_name']);
$total = 0;
foreach (['title', 'meta_title', 'meta_desc', 'excerpt', 'content_html'] as $field) {
    $val = (string) ($d[$field] ?? '');
    foreach ($subs as [$pat, $rep]) {
        $val = preg_replace($pat, $rep, $val, -1, $n) ?? $val;
        if ($n > 0) { echo "$field: $n x $pat\n"; $total += $n; }
    }
    $d[$field] = $val;
}
/* Comparison table cost row: two bare "ফ্রি" cells — the first is the
 * government site (stays), the second is Repdoc BDRIS Tools. */
$seen = 0;
$d['content_html'] = preg_replace_callback('/>ফ্রি</', static function (array $m) use (&$seen, $priceLine): string {
    $seen++;
    return $seen === 2 ? '>' . $priceLine . '<' : $m[0];
}, (string) $d['content_html']) ?? (string) $d['content_html'];
echo "table free cells seen: $seen\n";

echo "replacements: $total\n";
echo 'title: ' . $d['title'] . "\n";
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
echo ($saved > 0 ? "UPDATED\n" : "FAILED\n");

$after = blog_post_by_slug('bdris-tools-ki', true);
$blob = implode("\n", [(string) $after['title'], (string) $after['meta_desc'], (string) $after['excerpt'], strip_tags((string) $after['content_html'])]);
echo 'সম্পূর্ণ ফ্রি remaining: ' . substr_count($blob, 'সম্পূর্ণ ফ্রি') . "\n";
echo '৪৯৯ mentions: ' . substr_count($blob, '৪৯৯') . "\n";
$res = repdoc_indexnow_submit([repdoc_canonical('blogs/bdris-tools-ki/')]);
echo 'indexnow: ' . json_encode($res) . "\nDONE\n";
