<?php
declare(strict_types=1);

/**
 * Repdoc — admin: shared renderer for the catalogue pages
 * (সব টুলস / সব জেনারেটর / সব প্রত্যয়ন, H4 redesign 2026-12-08).
 * Cards are direct-access links only — no stats, prices or toggles,
 * in the UDC tool-card style the dashboard already uses.
 */

/** Slug → sprite icon id (same map as the dashboard launch grid). */
function adm_catalogue_icon(string $slug): string
{
    $icons = [
        'birth-certificate'      => 'a-id',
        'birth-certificate-v2'   => 'a-id',
        'death-certificate'      => 'a-file',
        'bdris-tools'            => 'a-layout',
        'votersearch'            => 'a-search',
        'votersearch-v2'         => 'a-search',
        'nid'                    => 'a-id',
        'smart-nid'              => 'a-id',
        'passport-photo'         => 'a-camera',
        'nid-face'               => 'a-shield',
        'education-certificates' => 'a-file',
        'prottoyon'              => 'a-shield',
        'cv-maker'               => 'a-file',
        'land-records'           => 'a-target',
        'dwamcbp'                => 'a-grid',
        'lactating-allowance'    => 'a-users',
        'pdf-voter-list'         => 'a-file',
        'pdf-birth-book'         => 'a-file',
        'tcb-card'               => 'a-id',
        'vwb'                    => 'a-users',
        'mouza-maps'             => 'a-target',
        'template-showcase'      => 'a-layout',
        'psd-ai-files'           => 'a-layout',
        'word-excel-files'       => 'a-file',
        'file-packs'             => 'a-download',
        'important-links'        => 'a-link',
        'important-links-editor' => 'a-link',
        'entrepreneur-apply'     => 'a-users',
    ];
    return $icons[$slug] ?? 'a-grid';
}

/** Slug → generated card image (admin/all-tools.php), or '' when none exists.
 * Images live in src/assets/image/all-tools/<slug>.webp (4:3, same visual
 * family as the dashboard My Union cards). Paths are relative to admin/. */
function adm_catalogue_image(string $slug): string
{
    if ($slug === '') return '';
    $rel = '../src/assets/image/all-tools/' . $slug . '.webp';
    return is_file(__DIR__ . '/../../' . substr($rel, 3)) ? $rel : '';
}

/** Slug → generated card image (admin/all-generators.php), or '' when none.
 * Navy-style images in src/assets/image/all-generators/<slug>.webp. */
function adm_generator_image(string $slug): string
{
    if ($slug === '') return '';
    $rel = '../src/assets/image/all-generators/' . $slug . '.webp';
    return is_file(__DIR__ . '/../../' . substr($rel, 3)) ? $rel : '';
}

/** One direct-access card. */
function adm_catalogue_card(string $name, string $url, string $catLabel, string $icon, string $image = ''): void
{
    ?>
    <a class="adm-tool-card" href="<?= e($url) ?>">
        <span class="adm-tool-visual" aria-hidden="true">
            <?php if ($image !== ''): ?>
                <img src="<?= e($image) ?>" alt="" loading="lazy">
            <?php else: ?>
                <svg class="wm" viewBox="0 0 24 24"><use href="#<?= e($icon) ?>"/></svg>
                <span class="tv"><?= e($name) ?></span>
            <?php endif; ?>
        </span>
        <span class="adm-tool-name"><?= e($name) ?></span>
        <span class="adm-tool-cat"><?= e($catLabel) ?></span>
    </a>
    <?php
}

/** Category heading above a card grid. */
function adm_catalogue_head(string $label, int $count, string $icon = 'category'): void
{
    ?>
    <h2 class="adm-cat-head"><?= e($label) ?> <span class="n"><?= number_format($count) ?>টি</span></h2>
    <?php
}
