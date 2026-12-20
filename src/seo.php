<?php
declare(strict_types=1);

require_once __DIR__ . '/seo_controls.php';
require_once __DIR__ . '/seo_settings.php';
require_once __DIR__ . '/sonod_guides.php';

/**
 * Repdoc — central SEO helpers.
 *
 * Single source of truth for canonical URLs, social-sharing metadata, and
 * JSON-LD structured data. Every public page should build its <head> through
 * these helpers so titles, descriptions, canonicals, and Open Graph tags stay
 * consistent. Gated (login-required) and administrative pages must NOT use
 * the indexable defaults here — they carry `noindex` instead (see each page).
 *
 * Canonical base URL: override with the REPDOC_PUBLIC_BASE environment
 * variable on the host when the production domain ever changes. The default
 * is the production domain (repdoc.xyz). Local/dev
 * hosts are never used as canonicals.
 */

if (!defined('REPDOC_PUBLIC_BASE')) {
    $seoEnvBase = getenv('REPDOC_PUBLIC_BASE');
    define(
        'REPDOC_PUBLIC_BASE',
        $seoEnvBase !== false && trim((string) $seoEnvBase) !== ''
            ? rtrim(trim((string) $seoEnvBase), '/')
            : 'https://repdoc.xyz'
    );
}

if (!function_exists('repdoc_canonical')) {
    /**
     * Absolute canonical URL for a project-relative path.
     * Example: repdoc_canonical('showcase/') → https://repdoc.xyz/showcase/
     */
    function repdoc_canonical(string $path = ''): string
    {
        $path = ltrim($path, '/');
        return $path === '' ? REPDOC_PUBLIC_BASE . '/' : REPDOC_PUBLIC_BASE . '/' . $path;
    }
}

if (!function_exists('repdoc_page_registry')) {
    /**
     * Every public page the SEO audit and sitemap know about.
     *
     * `indexable` is the product decision (login/register stay indexable;
     * gated tools and the apply/verify forms carry noindex). `sitemap` is
     * separate because a page can be indexable but intentionally omitted.
     * `image` is a project-relative image used by the image sitemap and as
     * the page's default social card when a page does not pass its own.
     */
    function repdoc_page_registry(): array
    {
        $pages = [
            [
                'path' => '', 'file' => 'index.php', 'label' => 'Home', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '1.0', 'image' => 'src/assets/image/hero.webp',
                'images' => [
                    ['path' => 'src/assets/image/hero.webp', 'title' => 'Repdoc — ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম', 'caption' => 'ফরম পূরণ করে যেকোনো ডকুমেন্ট তৈরি করুন — Word, Excel, PDF, PSD, AI ও PLP।'],
                    ['path' => 'src/assets/image/tools-featured.png', 'title' => 'Repdoc-এর জনপ্রিয় ডকুমেন্ট টুলস', 'caption' => 'প্রত্যয়ন, সনদ, CV ও অফিস ফরমসহ জনপ্রিয় টুলের তালিকা।'],
                    ['path' => 'src/assets/image/step1.webp', 'title' => 'ধাপ ১ — টুল বেছে নিন', 'caption' => 'ফোন থেকে ডকুমেন্ট টেমপ্লেট বেছে নিচ্ছেন একজন অপারেটর।'],
                    ['path' => 'src/assets/image/step2.webp', 'title' => 'ধাপ ২ — তথ্য দিন', 'caption' => 'ফরমে তথ্য পূরণ ও যাচাইয়ের ধাপ।'],
                    ['path' => 'src/assets/image/step3.webp', 'title' => 'ধাপ ৩ — ডাউনলোড করুন', 'caption' => 'প্রিন্টার ও ল্যাপটপে Word ও PDF ডকুমেন্ট তৈরি।'],
                    ['path' => 'src/assets/image/why-us.webp', 'title' => 'কেন Repdoc', 'caption' => 'PDF, Word, Excel, PSD, AI ও PLP ফরম্যাট এবং মোবাইল ও ডেস্কটপ ইন্টারফেস।'],
                    ['path' => 'src/assets/image/about1.webp', 'title' => 'এলোমেলো কাগজ থেকে গোছানো ফাইল', 'caption' => 'এলোমেলো কাগজের স্তূপের পাশে গোছানো ডিজিটাল ডকুমেন্ট।'],
                    ['path' => 'src/assets/image/about2.webp', 'title' => 'একই ফরমে দ্রুত ডকুমেন্ট তৈরি', 'caption' => 'ডকুমেন্ট তৈরির ধাপগুলো একসঙ্গে চলছে এমন একটি কাজের দৃশ্য।'],
                    ['path' => 'src/assets/image/about3.webp', 'title' => 'প্রত্যয়ন, সনদ ও ফরম — Word ও PDF-এ প্রস্তুত', 'caption' => 'Repdoc থেকে প্রত্যয়ন, সনদ ও ফরম Word ও PDF আকারে বের হচ্ছে।'],
                    ['path' => 'src/assets/image/cta-start.webp', 'title' => 'শুরু করতে প্রস্তুত', 'caption' => 'ল্যাপটপে ডকুমেন্ট তৈরি করছেন একজন অপারেটর — চারপাশে আবেদনপত্র, সার্টিফিকেট ও প্রতিবেদনের টেমপ্লেট।'],
                    ['path' => 'src/assets/image/boyfromwhole.png', 'title' => 'কোনো টুল পাওয়া যায়নি', 'caption' => 'সার্চে কোনো টুল না মিললে দেখানো ইলাস্ট্রেশন।'],
                    ['path' => 'src/assets/image/logo.png', 'title' => 'Repdoc লোগো', 'caption' => 'Repdoc — বাংলাদেশের কম্পিউটার অপারেটরদের ডকুমেন্ট টুলকিট।'],
                    ['path' => 'src/assets/image/og-cover.png', 'title' => 'Repdoc — ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড', 'caption' => 'Word, Excel, PDF, PSD, AI ও PLP ফরম্যাটের ফ্রি বাংলা ডকুমেন্ট টেমপ্লেট ও ফরম।'],
                ],
            ],
            ['path' => 'about/', 'file' => 'about/index.php', 'label' => 'About', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.5', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'showcase/', 'file' => 'showcase/index.php', 'label' => 'Template Showcase', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '0.8', 'image' => 'src/assets/image/officefiles-hero.png', 'images' => [
                ['path' => 'src/assets/image/og-templates.png', 'title' => 'ফ্রি ডকুমেন্ট টেমপ্লেট লাইব্রেরি — Repdoc', 'caption' => 'Word, Excel, PSD, AI, PDF ও PLP ফরম্যাটের তৈরি টেমপ্লেট ফাইল।'],
                ['path' => 'src/assets/image/officefiles-hero.png', 'title' => 'Template Showcase — Repdoc', 'caption' => 'Template Showcase'],
            ]],
            ['path' => 'officefiles/', 'file' => 'officefiles/index.php', 'label' => 'Office Files', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '0.8', 'image' => 'src/assets/image/officefiles-hero.png'],
            ['path' => 'offlinefiles/', 'file' => 'offlinefiles/index.php', 'label' => 'Offline Files', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '0.8', 'image' => 'src/assets/image/officefiles-hero.png'],
            ['path' => 'software/', 'file' => 'software/index.php', 'label' => 'Software', 'indexable' => false, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '0.8', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'importantlinks/', 'file' => 'importantlinks/index.php', 'label' => 'Important Links', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'privacy/', 'file' => 'privacy/index.php', 'label' => 'Privacy', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'yearly', 'priority' => '0.3', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'terms/', 'file' => 'terms/index.php', 'label' => 'Terms', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'yearly', 'priority' => '0.3', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'refund/', 'file' => 'refund/index.php', 'label' => 'Refund', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'yearly', 'priority' => '0.3', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'genaretor/certificate/', 'file' => 'genaretor/certificate/index.php', 'label' => 'Certificate Generator', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.8', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'public/subscribe/', 'file' => 'public/subscribe/index.php', 'label' => 'Subscription', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp', 'images' => [
                ['path' => 'src/assets/image/og-subscribe.png', 'title' => 'সব টুল, এক সাবস্ক্রিপশনে — Repdoc', 'caption' => 'মাসিক ৪৯৯ টাকা, ৬ মাস ৮৯৯ টাকা, ১ বছর ১২৯৯ টাকা — BDRIS Tools ও সব জেনারেটর টুল এক সাবস্ক্রিপশনে।'],
                ['path' => 'src/assets/image/hero.webp', 'title' => 'Repdoc — ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম', 'caption' => 'ফরম পূরণ করে যেকোনো ডকুমেন্ট তৈরি করুন — Word, Excel, PDF, PSD, AI ও PLP।'],
            ]],
            ['path' => 'pdf-tools/', 'file' => 'pdf-tools/index.php', 'label' => 'Pdf Tools', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '0.8', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'temp-mail/', 'file' => 'temp-mail/index.php', 'label' => 'Temp Mail', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'weekly', 'priority' => '0.8', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'fee-calculator/', 'file' => 'fee-calculator/index.php', 'label' => 'Deed Fee Calculator', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.8', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'blogs/', 'file' => 'blogs/index.php', 'label' => 'Blog', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'daily', 'priority' => '0.8', 'image' => 'blogs/uploads/cover-1-welcome.webp'],
            ['path' => 'app/', 'file' => 'app/index.php', 'label' => 'Android App', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.7', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/merge/', 'file' => 'pdf-tools/tool.php', 'label' => 'Merge PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.7', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/split/', 'file' => 'pdf-tools/tool.php', 'label' => 'Split PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.7', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/extract-pages/', 'file' => 'pdf-tools/tool.php', 'label' => 'Extract Pages', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/remove-pages/', 'file' => 'pdf-tools/tool.php', 'label' => 'Remove Pages', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/organize/', 'file' => 'pdf-tools/tool.php', 'label' => 'Organize PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/compress/', 'file' => 'pdf-tools/tool.php', 'label' => 'Compress PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.7', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/repair/', 'file' => 'pdf-tools/tool.php', 'label' => 'Repair PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/pdf-to-jpg/', 'file' => 'pdf-tools/tool.php', 'label' => 'PDF to JPG', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.7', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/jpg-to-pdf/', 'file' => 'pdf-tools/tool.php', 'label' => 'JPG to PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.7', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/rotate/', 'file' => 'pdf-tools/tool.php', 'label' => 'Rotate PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/watermark/', 'file' => 'pdf-tools/tool.php', 'label' => 'Watermark PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/page-numbers/', 'file' => 'pdf-tools/tool.php', 'label' => 'Page Numbers', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/crop/', 'file' => 'pdf-tools/tool.php', 'label' => 'Crop PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/unlock/', 'file' => 'pdf-tools/tool.php', 'label' => 'Unlock PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'pdf-tools/protect/', 'file' => 'pdf-tools/tool.php', 'label' => 'Protect PDF', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'public/login/', 'file' => 'public/login/index.php', 'label' => 'Login', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.5', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'public/register/', 'file' => 'public/register/index.php', 'label' => 'Register', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.5', 'image' => 'src/assets/image/hero.webp'],
            ['path' => 'Entrepreneur/apply/', 'locked' => true, 'file' => 'Entrepreneur/apply/index.php', 'label' => 'Entrepreneur Apply', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
            ['path' => 'verify/', 'file' => 'verify/index.php', 'label' => 'Certificate Verify', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.6', 'image' => ''],
            ['path' => 'genaretor/birth/', 'locked' => true, 'file' => 'genaretor/birth/index.php', 'label' => 'Birth Generator', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
            ['path' => 'genaretor/death/', 'locked' => true, 'file' => 'genaretor/death/index.php', 'label' => 'Death Generator', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
            ['path' => 'genaretor/cvmaker/', 'locked' => true, 'file' => 'genaretor/cvmaker/index.php', 'label' => 'CV Maker', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
            ['path' => 'genaretor/prottoyon/', 'locked' => true, 'file' => 'genaretor/prottoyon/index.php', 'label' => 'Attestation Generator', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
            ['path' => 'tools/land/', 'locked' => true, 'file' => 'tools/land/index.php', 'label' => 'Land Records', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
            ['path' => 'tools/passport/', 'locked' => true, 'file' => 'tools/passport/index.php', 'label' => 'Passport Photo', 'indexable' => false, 'sitemap' => false, 'changefreq' => 'monthly', 'priority' => '0.3', 'image' => ''],
        ];

        $pages[] = ['path' => 'sonod/', 'file' => 'sonod/index.php', 'label' => 'Sonod Guides', 'indexable' => true, 'sitemap' => true, 'changefreq' => 'monthly', 'priority' => '0.9', 'image' => '', 'images' => [
            ['path' => 'src/assets/image/og-guides.png', 'title' => 'সনদ ও প্রত্যয়নের ধাপে ধাপে গাইড — Repdoc', 'caption' => 'নাগরিক, ওয়ারিশ, চারিত্রিক, আয়সহ ১২টি সনদের কাগজপত্র ও আবেদনের নিয়ম — সহজ বাংলায়।'],
        ]];
        foreach (repdoc_sonod_guides() as $slug => $guide) {
            $pages[] = [
                'path'       => 'sonod/' . $slug . '/',
                'file'       => 'sonod/guide.php',
                'label'      => (string) $guide['label'] . ' Guide',
                'indexable'  => true,
                'sitemap'    => true,
                'changefreq' => 'monthly',
                'priority'   => '0.7',
                'image'      => '',
            ];
        }

        return $pages;
    }
}

if (!function_exists('repdoc_jsonld_site')) {
    /**
     * Emit the site-wide Organization + WebSite entities once per request.
     * Every page uses the same @id values, so Google can resolve the graph
     * regardless of which page it lands on first.
     */
    function repdoc_jsonld_site(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;

        // Identity values come from love/seo_settings.json (admin SEO page)
        // with defaults identical to the previously hardcoded values, so an
        // absent settings file leaves this graph byte-for-byte unchanged.
        $org = function_exists('repdoc_seo_org') ? repdoc_seo_org() : [];
        $orgName  = trim((string) ($org['name'] ?? '')) !== '' ? (string) $org['name'] : 'Repdoc';
        $orgImage = trim((string) ($org['og_image'] ?? '')) !== '' ? (string) $org['og_image'] : 'src/assets/image/og-cover.png';

        $base = repdoc_canonical();
        repdoc_jsonld([
            '@type'       => 'Organization',
            '@id'         => $base . '#org',
            'name'        => $orgName,
            'url'         => $base,
            'logo'        => [
                '@type'  => 'ImageObject',
                '@id'    => $base . '#logo',
                'url'    => repdoc_canonical('src/assets/image/logo.png'),
                'width'  => 480,
                'height' => 160,
            ],
            'image'       => repdoc_canonical($orgImage),
            'description' => 'বাংলাদেশের কম্পিউটার অপারেটরদের জন্য স্বতন্ত্র ডকুমেন্ট-টেমপ্লেট টুলকিট।',
            'email'       => (string) ($org['email'] ?? 'support@repdoc.xyz'),
            'telephone'   => (string) ($org['telephone'] ?? '+8801336710020'),
            'address'     => [
                '@type'           => 'PostalAddress',
                'addressLocality' => (string) ($org['locality'] ?? 'Bogura'),
                'addressRegion'   => (string) ($org['region'] ?? 'Bogura, Bangladesh'),
                'addressCountry'  => (string) ($org['country'] ?? 'BD'),
            ],
            'areaServed'  => ['@type' => 'Country', 'name' => 'Bangladesh'],
            'audience'    => ['@type' => 'Audience', 'audienceType' => 'Computer operators with a business or job, Bangladesh'],
            'sameAs'      => is_array($org['same_as'] ?? null) && $org['same_as'] !== [] ? array_values($org['same_as']) : [
                'https://github.com/Repdoc-BD',
                'https://t.me/Repdocbdofficial',
                'https://www.youtube.com/@Repdocbdofficial',
                'https://x.com/Repdocbdofficial',
                'https://www.facebook.com/Repdocbdofficial',
            ],
        ]);
        repdoc_jsonld([
            '@type'       => 'WebSite',
            '@id'         => $base . '#website',
            'name'        => 'Repdoc',
            'alternateName' => ['repdoc.xyz', 'Repdoc BD'],
            'url'         => $base,
            'publisher'   => ['@id' => $base . '#org'],
            'inLanguage'  => ['bn'],
            'description' => 'ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম — Word, Excel, PDF, PSD, AI, PLP।',
        ]);
    }
}

if (!function_exists('repdoc_seo_head')) {
    /**
     * Echo the indexable-page <head> tags: canonical, robots, Open Graph,
     * Twitter cards, and the site-wide JSON-LD graph. Title + description
     * meta tags stay in each page's own <head> so copy remains page-specific.
     *
     * $opts: title, description, canonical (abs URL), type (website|article),
     *        image (abs URL), imageWidth, imageHeight, imageAlt, noindex (bool),
     *        twitterCard (summary|summary_large_image), locale (e.g. 'bn_BD'),
     *        modified (ISO 8601 for article pages), siteGraph (bool).
     */
    function repdoc_seo_head(array $opts): void
    {
        $title       = (string) ($opts['title'] ?? 'Repdoc');
        $desc        = (string) ($opts['description'] ?? '');
        $canonical   = (string) ($opts['canonical'] ?? repdoc_canonical());
        $type        = (string) ($opts['type'] ?? 'website');
        $imageGiven  = isset($opts['image']);
        $defaultOgImage = 'src/assets/image/og-cover.png';
        if (function_exists('repdoc_seo_org')) {
            $configuredOg = trim((string) (repdoc_seo_org()['og_image'] ?? ''));
            if ($configuredOg !== '') {
                $defaultOgImage = $configuredOg;
            }
        }
        $image       = (string) ($opts['image'] ?? repdoc_canonical($defaultOgImage));
        $imageAlt    = (string) ($opts['imageAlt'] ?? $title);
        $imageWidth  = $opts['imageWidth'] ?? ($imageGiven ? null : 1200);
        $imageHeight = $opts['imageHeight'] ?? ($imageGiven ? null : 630);
        $twitterCard = (string) ($opts['twitterCard'] ?? (($imageWidth !== null && (int) $imageWidth >= 600) ? 'summary_large_image' : 'summary'));
        $locale      = (string) ($opts['locale'] ?? 'bn_BD');
        $noindex     = !empty($opts['noindex']);
        if (!$noindex && function_exists('repdoc_current_path') && function_exists('repdoc_seo_page_indexable')) {
            $noindex = !repdoc_seo_page_indexable(repdoc_current_path());
        }

        echo '    <link rel="canonical" href="' . e($canonical) . '">' . "\n";
        echo '    <meta name="robots" content="' . ($noindex
            ? 'noindex,follow'
            : 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1') . '">' . "\n";
        echo '    <meta property="og:title" content="' . e($title) . '">' . "\n";
        if ($desc !== '') {
            echo '    <meta property="og:description" content="' . e($desc) . '">' . "\n";
        }
        echo '    <meta property="og:type" content="' . e($type) . '">' . "\n";
        echo '    <meta property="og:url" content="' . e($canonical) . '">' . "\n";
        echo '    <meta property="og:site_name" content="Repdoc">' . "\n";
        echo '    <meta property="og:locale" content="' . e($locale) . '">' . "\n";
        echo '    <meta property="og:image" content="' . e($image) . '">' . "\n";
        echo '    <meta property="og:image:alt" content="' . e($imageAlt) . '">' . "\n";
        if ($imageWidth !== null) {
            echo '    <meta property="og:image:width" content="' . (int) $imageWidth . '">' . "\n";
        }
        if ($imageHeight !== null) {
            echo '    <meta property="og:image:height" content="' . (int) $imageHeight . '">' . "\n";
        }
        if ($type === 'article' && !empty($opts['modified'])) {
            echo '    <meta property="article:modified_time" content="' . e((string) $opts['modified']) . '">' . "\n";
        }
        echo '    <meta name="twitter:card" content="' . e($twitterCard) . '">' . "\n";
        echo '    <meta name="twitter:title" content="' . e($title) . '">' . "\n";
        if ($desc !== '') {
            echo '    <meta name="twitter:description" content="' . e($desc) . '">' . "\n";
        }
        echo '    <meta name="twitter:image" content="' . e($image) . '">' . "\n";
        echo '    <meta name="twitter:image:alt" content="' . e($imageAlt) . '">' . "\n";

        if (($opts['siteGraph'] ?? true) !== false) {
            repdoc_jsonld_site();
        }

        if (function_exists('repdoc_meta_pixel_snippet')) {
            $pixel = repdoc_meta_pixel_snippet();
            if ($pixel !== '') {
                echo '    ' . $pixel . "\n";
            }
        }
        // Microsoft Clarity (owner-provided 2026-12-15, public pages only —
        // this head helper is not used by admin/tools private surfaces).
        echo '    <script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i+"?ref=bwt";y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","ztifausd4c");</script>' . "\n";
        // GA4 (DEC-017, owner-approved; public pages only via this helper).
        echo '    <script async src="https://www.googletagmanager.com/gtag/js?id=G-JB176LK4NM"></script>' . "\n";
        echo '    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","G-JB176LK4NM");</script>' . "\n";
    }
}

if (!function_exists('repdoc_jsonld')) {
    /**
     * Echo a JSON-LD block. $data must only describe content that is visible
     * on the page — never fabricate ratings, addresses, or authors.
     */
    function repdoc_jsonld(array $data): void
    {
        if (!isset($data['@context'])) {
            $data = ['@context' => 'https://schema.org'] + $data;
        }
        echo '    <script type="application/ld+json">'
            . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            . '</script>' . "\n";
    }
}

if (!function_exists('repdoc_jsonld_subscription_product')) {
    /**
     * Product + Offer JSON-LD for the Repdoc subscription, built from the
     * live plan settings so schema prices can never drift from the
     * visible plan cards. Emitted on the homepage and subscribe page,
     * where the plans are shown.
     */
    function repdoc_jsonld_subscription_product(): void
    {
        if (!function_exists('repdoc_subscription_settings')) return;
        $plans = repdoc_subscription_settings()['plans'] ?? [];
        if ($plans === []) return;
        $offers = [];
        foreach ($plans as $p) {
            $months = max(1, (int) ($p['months'] ?? 1));
            $offers[] = [
                '@type'         => 'Offer',
                'name'          => 'Repdoc সাবস্ক্রিপশন — ' . (string) ($p['label'] ?? ''),
                'url'           => repdoc_canonical('public/subscribe/') . '?plan_key=' . rawurlencode((string) ($p['key'] ?? '')),
                'price'         => (string) (int) ($p['price'] ?? 0),
                'priceCurrency' => 'BDT',
                'availability'  => 'https://schema.org/InStock',
                'eligibleDuration' => [
                    '@type'    => 'QuantitativeValue',
                    'value'    => $months,
                    'unitCode' => 'MON',
                ],
                // Digital service: no delivery charge, activated online
                // after payment verification. Merchant listings require
                // shipping + return-policy fields on every offer.
                'shippingDetails' => [
                    '@type' => 'OfferShippingDetails',
                    'shippingRate' => [
                        '@type' => 'MonetaryAmount',
                        'value' => '0',
                        'currency' => 'BDT',
                    ],
                    'shippingDestination' => [
                        '@type' => 'DefinedRegion',
                        'addressCountry' => 'BD',
                    ],
                    'deliveryTime' => [
                        '@type' => 'ShippingDeliveryTime',
                        'handlingTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 0,
                            'maxValue' => 0,
                            'unitCode' => 'DAY',
                        ],
                        'transitTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 0,
                            'maxValue' => 0,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'applicableCountry' => 'BD',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
                    'merchantReturnLink' => repdoc_canonical('refund/'),
                ],
            ];
        }
        $product = [
            '@type'       => 'Product',
            '@id'         => repdoc_canonical('public/subscribe/') . '#subscription',
            'name'        => 'Repdoc সাবস্ক্রিপশন (BDRIS Tools ও সব টুলস)',
            'description' => 'এক সাবস্ক্রিপশনে BDRIS Tools (জন্ম ও মৃত্যু নিবন্ধনের আবেদন, সংশোধন, সার্চ), মেয়াদজুড়ে সব জেনারেটর ও টুলস ব্যবহারের সুবিধা। বিকাশ বা নগদে পেমেন্ট।',
            'image'       => repdoc_canonical('src/assets/image/og-subscribe.png'),
            'brand'       => ['@type' => 'Brand', 'name' => 'Repdoc'],
            'offers'      => $offers,
        ];
        // Real subscriber reviews only (src/reviews.php): aggregateRating
        // + review are merged in ONLY when at least one admin-approved
        // review exists, mirroring the visible subscribe-page section.
        // With zero approved reviews both keys stay absent — a rating is
        // never invented to satisfy search-console warnings.
        if (is_file(__DIR__ . '/reviews.php')) {
            require_once __DIR__ . '/reviews.php';
        }
        if (function_exists('repdoc_reviews_summary') && function_exists('repdoc_reviews_approved')) {
            $summary = repdoc_reviews_summary();
            if ((int) ($summary['count'] ?? 0) >= 1) {
                $product['aggregateRating'] = [
                    '@type'       => 'AggregateRating',
                    'ratingValue' => number_format((float) $summary['average'], 1, '.', ''),
                    'reviewCount' => (int) $summary['count'],
                    'bestRating'  => '5',
                    'worstRating' => '1',
                ];
                $reviews = [];
                foreach (repdoc_reviews_approved(10) as $r) {
                    $date = strtotime((string) ($r['updated_at'] ?? $r['created_at'] ?? ''));
                    $reviews[] = [
                        '@type'         => 'Review',
                        'author'        => ['@type' => 'Person', 'name' => (string) ($r['fullname'] ?? '')],
                        'datePublished' => $date ? date('Y-m-d', $date) : '',
                        'reviewBody'    => (string) ($r['body'] ?? ''),
                        'reviewRating'  => [
                            '@type'       => 'Rating',
                            'ratingValue' => (string) max(1, min(5, (int) ($r['stars'] ?? 0))),
                            'bestRating'  => '5',
                            'worstRating' => '1',
                        ],
                    ];
                }
                if ($reviews !== []) {
                    $product['review'] = $reviews;
                }
            }
        }
        repdoc_jsonld($product);
    }
}
