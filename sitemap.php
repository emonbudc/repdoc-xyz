<?php
declare(strict_types=1);

// The sitemap is a public, identical-for-everyone document: it must not
// start a session. With the auto session, every fetch carried a
// Set-Cookie plus PHP's no-store/Expires-1981 session headers, and
// Google Search Console persistently reported "Couldn't fetch" for
// /sitemap.xml (Nov–Dec 2026) while the identical content served as a
// static file (sitemap-static.xml) was read fine. Opt out via the same
// REPDOC_NO_AUTO_SESSION switch the guest homepage uses; the sitemap
// generator reads no session or per-user state.
define('REPDOC_NO_AUTO_SESSION', true);

require_once __DIR__ . '/src/sitemap.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=3600');

// DEC-021: /sitemap-blog.xml rewrites here with ?scope=blog and carries
// only /blogs/ URLs; /sitemap.xml (no scope) carries everything else.
$scope = (($_GET['scope'] ?? '') === 'blog') ? 'blog' : 'main';
$xml = repdoc_sitemap_xml($scope);

// sitemap-static.xml is the default sitemap submitted to search engines
// (owner decision, 2026-12-09: GSC read the static file immediately
// after months of "Couldn't fetch" on this dynamic one). It stays an
// alias of the MAIN sitemap only — a blog-scope fetch must never
// overwrite it. Keep it fresh from this generator: compare on every
// main fetch and write only when the content actually changed (the old
// 6-hour throttle left it up to 6 hours stale, e.g. still holding blog
// URLs after the DEC-021 split). Best-effort — a read-only web root or
// a failed write must never break this response.
if ($scope === 'main') {
    $staticSitemap = __DIR__ . '/sitemap-static.xml';
    $current = is_file($staticSitemap) ? @file_get_contents($staticSitemap) : false;
    if ($current !== $xml) {
        @file_put_contents($staticSitemap, $xml, LOCK_EX);
    }
}

echo $xml;
