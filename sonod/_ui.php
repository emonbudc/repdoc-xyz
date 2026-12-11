<?php
declare(strict_types=1);

/**
 * Repdoc — sonod guide shared UI helpers (redesign 2026-12-12,
 * preview-exact). Used by sonod/index.php, sonod/guide.php and the
 * showcase related-guide card. Guide copy itself stays in
 * src/sonod_guides.php; showcase file facts come from
 * src/templates.php + src/officefiles_topics.php.
 */

if (!function_exists('repdoc_sonod_icon')) {
    /** Material icon per guide slug. */
    function repdoc_sonod_icon(string $slug): string
    {
        $icons = [
            'nagorik-sonod'       => 'badge',
            'warish-sonod'        => 'groups',
            'charitrik-sonod'     => 'verified_user',
            'jatiyota-sonod'      => 'flag',
            'sthayi-basinda-sonod' => 'home',
            'paribarik-sonod'     => 'family_restroom',
            'income-sonod'        => 'payments',
            'bhumihin-sonod'      => 'landscape',
            'protibondhi-sonod'   => 'accessible',
            'mrityu-pratyayon'    => 'article',
            'trade-license'       => 'storefront',
            'sonod-verification'  => 'qr_code_scanner',
        ];
        return $icons[$slug] ?? 'menu_book';
    }
}

if (!function_exists('repdoc_sonod_reading_minutes')) {
    /** Reading time from the guide's real copy (same rate as the blog). */
    function repdoc_sonod_reading_minutes(array $guide): int
    {
        $parts = [
            (string) ($guide['intro'] ?? ''),
            (string) ($guide['definition'] ?? ''),
            implode(' ', array_map('strval', (array) ($guide['uses'] ?? []))),
            implode(' ', array_map('strval', (array) ($guide['docs'] ?? []))),
            implode(' ', array_map('strval', (array) ($guide['steps'] ?? []))),
            (string) ($guide['repdoc'] ?? ''),
        ];
        foreach ((array) ($guide['faqs'] ?? []) as $faq) {
            $parts[] = (string) ($faq['q'] ?? '') . ' ' . (string) ($faq['a'] ?? '');
        }
        $chars = mb_strlen(trim(implode(' ', $parts)), 'UTF-8');
        return max(1, (int) ceil($chars / 1100));
    }
}

if (!function_exists('repdoc_sonod_guide_file_slugs')) {
    /**
     * Showcase file slugs (word) that belong to one sonod guide.
     * Mirrors the sonod entries of repdoc_template_guide_links()
     * (src/templates.php) so the two directions of the interlinking
     * can never point at different files, plus any template the
     * guide data itself lists.
     *
     * @return string[]
     */
    function repdoc_sonod_guide_file_slugs(string $guideSlug, array $guide = []): array
    {
        $map = [
            'income-sonod'      => ['pattayan-income'],
            'charitrik-sonod'   => ['pattayan-charitrik-sonod', 'pattayan-charitra-english'],
            'warish-sonod'      => ['pattayan-warish'],
            'mrityu-pratyayon'  => ['pattayan-death-2015', 'pattayan-death-english-2016'],
            'protibondhi-sonod' => ['pattayan-boyosko-disabled-person-2015'],
            'paribarik-sonod'   => ['application-family-certificate'],
        ];
        $slugs = $map[$guideSlug] ?? [];
        foreach ((array) ($guide['templates'] ?? []) as $templateLink) {
            $path = trim((string) ($templateLink['path'] ?? ''), '/');
            $parts = explode('/', $path);
            $fileSlug = (string) end($parts);
            if ($fileSlug !== '' && !in_array($fileSlug, $slugs, true)) {
                $slugs[] = $fileSlug;
            }
        }
        return $slugs;
    }
}

if (!function_exists('repdoc_sonod_file_card_data')) {
    /**
     * Display data for one showcase file card, or null when the file
     * is not published. Bangla title, topic thumbnail (real per-file
     * thumb first), size and the showcase URL.
     *
     * @return array{href:string,title:string,img:string,size:string,ext:string,anchor:string}|null
     */
    function repdoc_sonod_file_card_data(string $fileSlug, string $anchor = ''): ?array
    {
        if (!function_exists('repdoc_template_find_by_slug')) return null;
        $row = repdoc_template_find_by_slug('word', $fileSlug);
        if ($row === null) return null;
        $title = repdoc_template_bangla_subject((string) $row['description'])
            ?? (string) $row['title'];
        $img = !empty($row['thumb'])
            ? (string) $row['thumb']
            : repdoc_office_topic_img(repdoc_office_topic(
                (string) $row['name'],
                (string) $row['title'] . ' ' . (string) $row['description']
            ));
        return [
            'href'   => (string) $row['href'],
            'title'  => $title,
            'img'    => $img,
            'size'   => repdoc_catalog_human_size((int) $row['size']),
            'ext'    => strtoupper((string) $row['ext']),
            'anchor' => $anchor,
        ];
    }
}

if (!function_exists('repdoc_sonod_guide_files')) {
    /**
     * Published showcase files for one guide, as card data.
     *
     * @return array<int,array{href:string,title:string,img:string,size:string,ext:string,anchor:string}>
     */
    function repdoc_sonod_guide_files(string $guideSlug, array $guide = []): array
    {
        $anchors = [];
        foreach ((array) ($guide['templates'] ?? []) as $templateLink) {
            $path = trim((string) ($templateLink['path'] ?? ''), '/');
            $parts = explode('/', $path);
            $anchors[(string) end($parts)] = (string) ($templateLink['anchor'] ?? '');
        }
        $files = [];
        foreach (repdoc_sonod_guide_file_slugs($guideSlug, $guide) as $fileSlug) {
            $card = repdoc_sonod_file_card_data($fileSlug, $anchors[$fileSlug] ?? '');
            if ($card !== null) $files[] = $card;
        }
        return $files;
    }
}

if (!function_exists('repdoc_sonod_search_text')) {
    /**
     * Client-side search haystack for one guide card: label, title,
     * summary, aka line, group label and a small synonym map so basic
     * English / alternate Bangla terms also match.
     */
    function repdoc_sonod_search_text(string $slug, array $guide, string $groupLabel = ''): string
    {
        $synonyms = [
            'nagorik-sonod'        => 'citizenship nagorik nagarik নাগরিকত্ব পরিচয়পত্র',
            'warish-sonod'         => 'heir legal heir উত্তরাধিকার ওয়ারিশান সম্পত্তি',
            'charitrik-sonod'      => 'character চরিত্র চারিত্রিক',
            'jatiyota-sonod'       => 'nationality জাতীয়তা',
            'sthayi-basinda-sonod' => 'permanent resident domicile স্থায়ী বাসিন্দা ঠিকানা',
            'paribarik-sonod'      => 'family পরিবার পারিবারিক',
            'income-sonod'         => 'income salary আয় বেতন বার্ষিক আয়',
            'bhumihin-sonod'       => 'landless ভূমিহীন জমি নেই',
            'protibondhi-sonod'    => 'disability disabled প্রতিবন্ধী বয়স্ক',
            'mrityu-pratyayon'     => 'death মৃত্যু মরণ',
            'trade-license'        => 'trade license licence business ট্রেড লাইসেন্স ব্যবসা দোকান',
            'sonod-verification'   => 'verify verification qr যাচাই ভেরিফিকেশন',
        ];
        $text = implode(' ', [
            (string) ($guide['label'] ?? ''),
            (string) ($guide['title'] ?? ''),
            (string) ($guide['desc'] ?? ''),
            (string) ($guide['aka'] ?? ''),
            $groupLabel,
            $synonyms[$slug] ?? '',
        ]);
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)), 'UTF-8');
    }
}

if (!function_exists('repdoc_sonod_disclaimer')) {
    function repdoc_sonod_disclaimer(): void
    {
        ?>
        <p class="sonod-note">
            <span class="material-icons" aria-hidden="true">info</span>
            <span><strong>জরুরি:</strong> এখানে দেওয়া তথ্য সাধারণ ধারণার জন্য; সরকারি সনদ ইস্যু, ফি, সময় ও নিয়ম সংশ্লিষ্ট ইউনিয়ন পরিষদ, পৌরসভা, সিটি কর্পোরেশন বা দপ্তরের সর্বশেষ নির্দেশনা অনুযায়ীই প্রযোজ্য।</span>
        </p>
        <?php
    }
}

if (!function_exists('repdoc_sonod_card')) {
    /** One guide card on the index (whole card clickable). */
    function repdoc_sonod_card(string $slug, array $guide, string $groupLabel = ''): void
    {
        $files = repdoc_sonod_guide_files($slug, $guide);
        $minutes = repdoc_sonod_reading_minutes($guide);
        ?>
        <article class="sonod-card" data-sonod-card
                 data-group="<?= e((string) ($guide['group'] ?? '')) ?>"
                 data-search="<?= e(repdoc_sonod_search_text($slug, $guide, $groupLabel)) ?>">
            <span class="sonod-card-ico" aria-hidden="true"><span class="material-icons"><?= e(repdoc_sonod_icon($slug)) ?></span></span>
            <h3><a class="sonod-card-link" href="<?= e(repdoc_url('sonod/' . $slug . '/')) ?>"><?= e((string) $guide['label']) ?></a></h3>
            <p><?= e(repdoc_template_trim((string) $guide['desc'], 130)) ?></p>
            <p class="sonod-card-chips">
                <?php if ($files !== []): ?>
                <span class="sonod-chip"><span class="material-icons" aria-hidden="true">description</span><?= e(repdoc_bn_digits((string) count($files))) ?>টি ফাইল</span>
                <?php endif; ?>
                <span class="sonod-chip"><span class="material-icons" aria-hidden="true">schedule</span><?= e(repdoc_bn_digits((string) $minutes)) ?> মিনিটে পড়ুন</span>
            </p>
            <span class="sonod-card-cta"><?= e((string) $guide['label']) ?> গাইড পড়ুন <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
        </article>
        <?php
    }
}

if (!function_exists('repdoc_sonod_file_card')) {
    /**
     * One showcase file card (thumbnail, Bangla title, size, download
     * button to the showcase page). $guideLink optionally adds the
     * related-guide link under the card (index popular strip), so the
     * card keeps two distinct links.
     *
     * @param array{href:string,title:string,img:string,size:string,ext:string,anchor:string} $file
     * @param array{href:string,anchor:string}|null $guideLink
     */
    function repdoc_sonod_file_card(array $file, ?array $guideLink = null): void
    {
        $titleAnchor = $file['anchor'] !== '' ? $file['anchor'] : $file['title'];
        ?>
        <article class="sonod-file-card">
            <a class="sonod-file-thumb" href="<?= e($file['href']) ?>" tabindex="-1" aria-hidden="true">
                <img src="<?= e($file['img']) ?>" alt="" width="320" height="213" loading="lazy" decoding="async">
            </a>
            <div class="sonod-file-body">
                <p class="sonod-file-format">Microsoft Word · <?= e($file['ext']) ?> · <?= e($file['size']) ?></p>
                <h3><a href="<?= e($file['href']) ?>"><?= e($titleAnchor) ?></a></h3>
                <p class="sonod-file-actions">
                    <a class="sonod-file-dl" href="<?= e($file['href']) ?>">
                        <span class="material-icons" aria-hidden="true">file_download</span> ফ্রি ডাউনলোড
                    </a>
                    <?php if ($guideLink !== null): ?>
                    <a class="sonod-file-guide" href="<?= e($guideLink['href']) ?>">
                        <span class="material-icons" aria-hidden="true">menu_book</span> <?= e($guideLink['anchor']) ?>
                    </a>
                    <?php endif; ?>
                </p>
            </div>
        </article>
        <?php
    }
}

if (!function_exists('repdoc_sonod_updated_bar')) {
    /** Navy strip above the shared footer: last-updated + location. */
    function repdoc_sonod_updated_bar(): void
    {
        ?>
        <div class="sonod-updated-bar">
            <div class="container sonod-updated-inner">
                <span><span class="material-icons" aria-hidden="true">update</span> সনদ গাইড সর্বশেষ হালনাগাদ: <?= e(repdoc_sonod_updated_bn()) ?></span>
                <span><span class="material-icons" aria-hidden="true">place</span> বগুড়া, বাংলাদেশ</span>
            </div>
        </div>
        <?php
    }
}
