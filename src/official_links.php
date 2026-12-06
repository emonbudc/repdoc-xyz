<?php
declare(strict_types=1);

/**
 * Repdoc — official government links registry (Blog Phase A, 2026-12-06).
 *
 * Standing owner rule (blog SEO doctrine): every blog post carries a
 * "সরকারি সেবা ও তথ্যসূত্র" section linking the topic's official .gov.bd
 * services. The links live HERE, in one registry keyed by topic slug —
 * never typed into post bodies — so a moved government URL is a one-line
 * fix and every post using the topic updates at once.
 *
 * Every URL in this file was opened and live-verified (HTTP 200) on the
 * date noted beside its topic. Re-verify before adding a topic, and on
 * each blog refresh cycle; a dead .gov.bd link is removed or replaced
 * here, never left to rot in published posts.
 *
 * To extend: add a topic key with 'label_bn' + 'links'; it then appears
 * automatically in the admin post editor's topic select.
 */

if (!function_exists('repdoc_official_links_registry')) {
    /** @return array<string, array{label_bn: string, links: list<array{label_bn: string, url: string, note_bn: string}>}> */
    function repdoc_official_links_registry(): array
    {
        return [
            // জমি ও দলিল — URLs live-verified 200 on 2026-12-06.
            'land' => [
                'label_bn' => 'জমি ও দলিল',
                'links' => [
                    [
                        'label_bn' => 'ভূমি মন্ত্রণালয়',
                        'url'      => 'https://minland.gov.bd',
                        'note_bn'  => 'ভূমি সংক্রান্ত নীতিমালা, বিজ্ঞপ্তি ও সার্কুলার দেখুন।',
                    ],
                    [
                        'label_bn' => 'ভূমি সেবা (land.gov.bd)',
                        'url'      => 'https://land.gov.bd',
                        'note_bn'  => 'সব ভূমি সেবার কেন্দ্রীয় পোর্টাল — এখান থেকে সংশ্লিষ্ট সেবায় যান।',
                    ],
                    [
                        'label_bn' => 'খতিয়ান/পর্চা যাচাই (DLRMS)',
                        'url'      => 'https://dlrms.land.gov.bd',
                        'note_bn'  => 'অনলাইনে খতিয়ান ও পর্চা যাচাই করে কপি ডাউনলোড করুন।',
                    ],
                    [
                        'label_bn' => 'অনলাইন নামজারি আবেদন',
                        'url'      => 'https://mutation.land.gov.bd',
                        'note_bn'  => 'নামজারি (মিউটেশন) আবেদন জমা দিন ও আবেদনের অবস্থা দেখুন।',
                    ],
                    [
                        'label_bn' => 'বাংলাদেশের আইন (bdlaws)',
                        'url'      => 'https://bdlaws.minlaw.gov.bd',
                        'note_bn'  => 'রেজিস্ট্রেশন আইনসহ সব আইনের মূল পাঠ্য পড়ুন।',
                    ],
                    [
                        'label_bn' => 'সরকারি ফরম ও প্রকাশনা',
                        'url'      => 'https://www.dpp.gov.bd',
                        'note_bn'  => 'সরকারি ফরম ও গেজেট প্রকাশনা ডাউনলোড করুন।',
                    ],
                ],
            ],
        ];
    }
}

if (!function_exists('repdoc_official_topics')) {
    /** Topic slug => Bangla label, for the admin editor's select. */
    function repdoc_official_topics(): array
    {
        $out = [];
        foreach (repdoc_official_links_registry() as $slug => $topic) {
            $out[$slug] = (string) $topic['label_bn'];
        }
        return $out;
    }
}

if (!function_exists('repdoc_official_topic_normalize')) {
    /** Valid registry slug or null — the only values a post may store. */
    function repdoc_official_topic_normalize($topic): ?string
    {
        $topic = trim((string) $topic);
        if ($topic === '') return null;
        return array_key_exists($topic, repdoc_official_links_registry()) ? $topic : null;
    }
}

if (!function_exists('repdoc_official_links_for')) {
    /** The link list for a topic slug (stored post value), [] when unset/unknown. */
    function repdoc_official_links_for($topic): array
    {
        $slug = repdoc_official_topic_normalize($topic);
        if ($slug === null) return [];
        return repdoc_official_links_registry()[$slug]['links'];
    }
}

if (!function_exists('repdoc_official_domain')) {
    /** Bare host of a registry URL, for the domain pill (land.gov.bd). */
    function repdoc_official_domain(string $url): string
    {
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? '');
        return preg_replace('/^www\./', '', $host) ?? $host;
    }
}

if (!function_exists('repdoc_render_official_links_section')) {
    /**
     * The "সরকারি সেবা ও তথ্যসূত্র" section for a blog post page —
     * directory look (Bento+Contemporary blog design, 2026-12-06): navy
     * badge header, green "অফিসিয়াল" chip, per-link rows with icon,
     * description and domain pill, verified footer note. Data flow is
     * unchanged (official_topic → registry). Returns '' when the post
     * has no topic — the page then renders exactly as before.
     */
    function repdoc_render_official_links_section($topic): string
    {
        $links = repdoc_official_links_for($topic);
        if (!$links) return '';
        $slug = repdoc_official_topic_normalize($topic);
        $label = $slug !== null ? (string) repdoc_official_links_registry()[$slug]['label_bn'] : '';
        $html = '<aside class="blog-gov" aria-label="সরকারি সেবা ও তথ্যসূত্র">'
            . '<div class="blog-gov-head">'
            . '<span class="blog-gov-badge"><span class="material-icons" aria-hidden="true">account_balance</span></span>'
            . '<div class="blog-gov-headtxt"><h2>সরকারি সেবা ও তথ্যসূত্র</h2>'
            . '<p class="blog-gov-sub">' . e($label) . ' — অফিসিয়াল পোর্টাল ও অনলাইন সেবা</p></div>'
            . '<span class="blog-gov-verified"><span class="material-icons" aria-hidden="true">verified</span> অফিসিয়াল</span>'
            . '</div>'
            . '<ul class="blog-gov-list">';
        foreach ($links as $l) {
            $html .= '<li><a href="' . e((string) $l['url']) . '" target="_blank" rel="noopener">'
                . '<span class="blog-gov-ico"><span class="material-icons" aria-hidden="true">public</span></span>'
                . '<span class="blog-gov-main"><span class="blog-gov-name">' . e((string) $l['label_bn']) . '</span>'
                . '<span class="blog-gov-desc">' . e((string) $l['note_bn']) . '</span></span>'
                . '<span class="blog-gov-dom">' . e(repdoc_official_domain((string) $l['url'])) . '</span>'
                . '<span class="material-icons blog-gov-arrow" aria-hidden="true">open_in_new</span>'
                . '</a></li>';
        }
        $html .= '</ul>'
            . '<p class="blog-gov-foot"><span class="material-icons" aria-hidden="true">verified_user</span> সব লিংক সরকারি অফিসিয়াল ডোমেইন (.gov.bd) — সেবা নেওয়ার আগে মূল পোর্টালে তথ্য মিলিয়ে নিন।</p>'
            . '</aside>';
        return $html;
    }
}

if (!function_exists('repdoc_render_official_links_tile')) {
    /**
     * Compact variant of the same section for the blog list grid
     * (Bento tile): same registry data, rows without descriptions.
     * Returns '' when the topic has no links.
     */
    function repdoc_render_official_links_tile($topic): string
    {
        $links = repdoc_official_links_for($topic);
        if (!$links) return '';
        $html = '<section class="blog-gov blog-gov-tile" aria-label="সরকারি সেবা ও তথ্যসূত্র">'
            . '<div class="blog-gov-head">'
            . '<span class="blog-gov-badge"><span class="material-icons" aria-hidden="true">account_balance</span></span>'
            . '<div class="blog-gov-headtxt"><h2>সরকারি সেবা ও তথ্যসূত্র</h2></div>'
            . '<span class="blog-gov-verified"><span class="material-icons" aria-hidden="true">verified</span> অফিসিয়াল</span>'
            . '</div>'
            . '<ul class="blog-gov-list">';
        foreach ($links as $l) {
            $html .= '<li><a href="' . e((string) $l['url']) . '" target="_blank" rel="noopener">'
                . '<span class="blog-gov-main"><span class="blog-gov-name">' . e((string) $l['label_bn']) . '</span></span>'
                . '<span class="blog-gov-dom">' . e(repdoc_official_domain((string) $l['url'])) . '</span>'
                . '<span class="material-icons blog-gov-arrow" aria-hidden="true">open_in_new</span>'
                . '</a></li>';
        }
        return $html . '</ul></section>';
    }
}
