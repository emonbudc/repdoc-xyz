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

echo repdoc_sitemap_xml();
