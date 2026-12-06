<?php
declare(strict_types=1);
// One-shot (2026-12-06): remove the in-article <figure> from
// saf-kobla-dolil-guide — owner rule: no mid-body images in articles,
// only the header cover. Token-guarded, idempotent. Stub after use.
require_once dirname(__DIR__) . '/src/bootstrap.php';

if (($_GET['token'] ?? '') !== 'repdoc-strip-fig-2026') {
    http_response_code(404);
    exit('Not found');
}
header('Content-Type: text/plain; charset=utf-8');

$db = repdoc_db();
if ($db === null) {
    exit('NO DB');
}
$st = $db->prepare('SELECT id, content_html FROM blog_posts WHERE slug = ?');
$st->execute(['saf-kobla-dolil-guide']);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    exit('post not found');
}
$before = (string) $row['content_html'];
$figsBefore = preg_match_all('/<figure\b/i', $before);
$after = preg_replace('/<figure\b[^>]*>.*?<\/figure>\s*/is', '', $before);
$after = is_string($after) ? $after : $before;
$changed = $after !== $before;
if ($changed) {
    $db->prepare('UPDATE blog_posts SET content_html = ? WHERE id = ?')
       ->execute([$after, (int) $row['id']]);
}
echo 'figures before: ' . $figsBefore . "\n";
echo 'changed: ' . ($changed ? 'yes' : 'no') . "\n";
echo 'imgs left in body: ' . preg_match_all('/<img\b/i', $after) . "\n";
echo 'figures left in body: ' . preg_match_all('/<figure\b/i', $after) . "\n";
