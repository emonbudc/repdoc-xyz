<?php
declare(strict_types=1);
// TEMP diagnostic probe — key-gated; delete after use (blocked in .htaccess too).
if (($_GET['k'] ?? '') !== 'bp7f3a91') { http_response_code(404); exit; }
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/plain; charset=UTF-8');

require_once __DIR__ . '/src/bootstrap.php';
echo "bootstrap ok\n";
$db = repdoc_db();
echo 'driver: ' . ($db ? $db->getAttribute(PDO::ATTR_DRIVER_NAME) : 'NULL') . "\n";

require_once __DIR__ . '/src/blog.php';
echo "blog.php loaded\n";

try {
    blog_ensure_tables();
    echo "ensure ok\n";
} catch (Throwable $e) {
    echo 'ensure THREW: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n";
}
try {
    $cats = blog_categories();
    echo 'categories: ' . count($cats) . "\n";
    [$rows, $total] = blog_posts_query(1, 9);
    echo 'posts total: ' . $total . "\n";
    $f = blog_featured_post();
    echo 'featured: ' . ($f ? (string) $f['slug'] : 'NULL') . "\n";
    if ($db) {
        foreach (['blog_categories', 'blog_posts', 'blog_tags', 'blog_comments'] as $t) {
            try {
                $c = $db->query("SELECT COUNT(*) FROM $t")->fetchColumn();
                echo "$t rows: $c\n";
            } catch (Throwable $e2) {
                echo "$t ERR: " . $e2->getMessage() . "\n";
            }
        }
        $coll = $db->query("SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'blog_%'")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($coll as $r) echo 'collation ' . $r['TABLE_NAME'] . ': ' . $r['TABLE_COLLATION'] . "\n";
    }
} catch (Throwable $e) {
    echo 'query THREW: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n";
}
echo "probe done\n";
