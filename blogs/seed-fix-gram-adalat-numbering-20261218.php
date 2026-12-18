<?php
declare(strict_types=1);
/** ONE-TIME fix — remove duplicated Bangla numerals inside the <ol> steps of id 80 (gram-adalat). Token-guarded; stub after run. */
if (PHP_SAPI !== 'cli' && (string) ($_GET['key'] ?? '') !== 'repdoc-seed-2026-1218-gramfix') { http_response_code(404); exit('Not found'); }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/blog.php';
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$post = blog_post_by_slug('gram-adalat-obhijog-korar-niyom', true);
if (!$post) { echo "NOT FOUND\n"; exit; }
$before = (string) $post['content_html'];
$pairs = [
    '<li>১. <strong>আবেদন ফরম সংগ্রহ করুন:</strong>' => '<li><strong>আবেদন ফরম সংগ্রহ করুন:</strong>',
    '<li>২. <strong>ফরম পূরণ করুন:</strong>' => '<li><strong>ফরম পূরণ করুন:</strong>',
    '<li>৩. <strong>চেয়ারম্যান বরাবর দাখিল করুন:</strong>' => '<li><strong>চেয়ারম্যান বরাবর দাখিল করুন:</strong>',
    '<li>৪. <strong>ফি দিয়ে রসিদ নিন:</strong>' => '<li><strong>ফি দিয়ে রসিদ নিন:</strong>',
    '<li>৫. <strong>সময়সীমা মেনে চলুন:</strong>' => '<li><strong>সময়সীমা মেনে চলুন:</strong>',
];
$after = $before;
$replaced = 0;
foreach ($pairs as $from => $to) {
    $count = 0;
    $after = str_replace($from, $to, $after, $count);
    $replaced += $count;
}
echo "id=" . (int) $post['id'] . " replaced=$replaced\n";
if ($replaced === 0) { echo "ALREADY FIXED\nDONE\n"; exit; }
if ($replaced !== 5) { echo "UNEXPECTED COUNT — not saving\n"; exit; }
$d = $post; unset($d['cat_slug'], $d['cat_name']);
$d['content_html'] = $after;
$d['tags'] = implode(',', array_map(static fn($t) => (string) $t['name'], blog_post_tags((int) $post['id'])));
$saved = blog_admin_save_post($d, (int) $post['id']);
$check = blog_post_by_slug('gram-adalat-obhijog-korar-niyom', true);
$left = 0;
foreach (array_keys($pairs) as $from) { $left += substr_count((string) $check['content_html'], $from); }
echo "saved=$saved remaining_double=$left\nDONE\n";
