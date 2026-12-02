<?php
declare(strict_types=1);

/** Repdoc Blog — RSS 2.0 feed (/blogs/feed.xml via root .htaccess). */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/seo.php';
require_once dirname(__DIR__) . '/src/blog.php';

blog_ensure_tables();
[$posts] = blog_posts_query(1, 20);

$esc = static fn(string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$blogHome = repdoc_canonical('blogs/');
$self = repdoc_canonical('blogs/feed.xml');

header('Content-Type: application/rss+xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=1800');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>Repdoc ব্লগ</title>
    <link><?= $esc($blogHome) ?></link>
    <atom:link href="<?= $esc($self) ?>" rel="self" type="application/rss+xml"/>
    <description>অপারেটর ও উদ্যোক্তাদের জন্য গাইড, টিপস ও আপডেট — Repdoc ব্লগ।</description>
    <language>bn</language>
    <lastBuildDate><?= $esc(date(DATE_RSS)) ?></lastBuildDate>
<?php foreach ($posts as $p): $url = repdoc_canonical('blogs/' . $p['slug'] . '/'); ?>
    <item>
      <title><?= $esc((string) $p['title']) ?></title>
      <link><?= $esc($url) ?></link>
      <guid isPermaLink="true"><?= $esc($url) ?></guid>
      <pubDate><?= $esc(date(DATE_RSS, (int) strtotime((string) $p['published_at']))) ?></pubDate>
      <?php if (!empty($p['cat_name'])): ?><category><?= $esc((string) $p['cat_name']) ?></category><?php endif; ?>
      <description><?= $esc((string) $p['excerpt']) ?></description>
    </item>
<?php endforeach; ?>
  </channel>
</rss>
