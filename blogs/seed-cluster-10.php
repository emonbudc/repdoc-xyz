<?php
declare(strict_types=1);
/* One-shot: restore intended display order of the cluster-10 posts by
   permuting their existing published_at values (same time window). */
if (($_GET['key'] ?? '') !== 'repdoc-seed-2026-cluster10') { http_response_code(404); exit; }
header('Content-Type: text/plain; charset=utf-8');
$root = dirname(__DIR__);
require_once $root . '/src/bootstrap.php';
require_once $root . '/src/blog.php';
$db = repdoc_db();
if (!$db) { echo "NO DB\n"; exit; }
// Intended order: index 0 = newest.
$order = ['bainama-dolil-guide','ammoktanama-guide','danpatra-guide','bontonnama-guide',
          'heba-ghoshonapatra-guide','heba-bil-ewaz-guide','ghoshonapatra-guide',
          'halafnama-guide','bainama-batil-guide','ammoktanama-rohitkoron-guide'];
$rows = [];
$st = $db->prepare('SELECT id, published_at FROM blog_posts WHERE slug = ?');
foreach ($order as $slug) { $st->execute([$slug]); $r = $st->fetch(PDO::FETCH_ASSOC); if ($r) $rows[$slug] = $r; }
if (count($rows) !== count($order)) { echo "MISSING POSTS — abort\n"; exit; }
$times = array_map(fn($r) => (string) $r['published_at'], array_values($rows));
rsort($times, SORT_STRING); // newest first
$up = $db->prepare('UPDATE blog_posts SET published_at = ? WHERE id = ?');
foreach ($order as $i => $slug) {
    $up->execute([$times[$i], (int) $rows[$slug]['id']]);
    echo "$slug -> {$times[$i]}\n";
}
echo "DONE\n";
