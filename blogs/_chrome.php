<?php
declare(strict_types=1);

/**
 * Blog — shared top bar + footer.
 * Bento+Contemporary design (2026-12-06, owner-approved preview
 * repdoc-blog-bento-contemporary-pribhiu): sticky white bar with the
 * REAL Repdoc logo lockup (the same asset the shared site header
 * uses), a "ব্লগ" section label, and a slim footer.
 */

function blog_topbar(): string
{
    $home  = e(repdoc_url('/'));
    $blog  = e(repdoc_url('blogs/'));
    $lib   = e(repdoc_url('showcase/'));
    $sub   = e(repdoc_url('public/subscribe/'));
    $hub   = e(repdoc_url('blogs/sokol-doliler-format/'));
    $logo  = e(repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp'));
    $user  = current_user();
    $auth  = $user
        ? '<a class="blog-topnav-auth" href="' . e(repdoc_url('public/logout/')) . '">লগআউট</a>'
        : '<a class="blog-topnav-auth" href="' . e(repdoc_url('public/login/')) . '">লগইন</a>';
    return <<<HTML
<header class="blog-top">
  <div class="blog-top-in">
    <a class="blog-brand" href="{$home}">
      <span class="blog-brand-logo"><img src="{$logo}" alt="Repdoc" width="120" height="40"></span>
      <span class="blog-brand-tag">ডকুমেন্ট টেমপ্লেট ও ফরম</span>
    </a>
    <span class="blog-top-sec">ব্লগ</span>
    <nav class="blog-topnav" aria-label="প্রধান">
      <a href="{$home}">হোম</a>
      <a href="https://tools.repdoc.xyz/tools/bdris-tools/" style="color:#C21807;font-weight:800">BDRIS Tools <span class="hp-hot-badge hp-pulse" style="display:inline-flex;align-items:center;gap:3px;background:linear-gradient(120deg,#C21807,#C2410C);color:#fff;font-size:11.5px;font-weight:800;letter-spacing:.6px;padding:2.5px 9px 2.5px 6px;border-radius:999px;line-height:1.4;position:relative;flex:none"><span class="material-icons" aria-hidden="true" style="font-size:14px">bolt</span>HOT</span></a>
      <a href="{$lib}">টেমপ্লেট</a>
      <a href="{$hub}">দলিল ফরম্যাট</a>
      <a class="blog-topnav-keep" href="{$blog}" aria-current="page">ব্লগ</a>
      <a class="blog-topnav-keep" href="{$sub}">সাবস্ক্রিপশন</a>
      {$auth}
    </nav>
  </div>
</header>
HTML;
}

function blog_footer(): string
{
    $home = e(repdoc_url('/'));
    $lib  = e(repdoc_url('showcase/'));
    $blog = e(repdoc_url('blogs/'));
    $sub  = e(repdoc_url('public/subscribe/'));
    $logo = e(repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp'));
    return <<<HTML
<footer class="blog-foot">
  <div class="blog-foot-in">
    <img class="blog-foot-logo" src="{$logo}" alt="Repdoc" width="78" height="26">
    <span>ব্লগ — অপারেটর ও উদ্যোক্তাদের কাজের গাইড। বগুড়া, বাংলাদেশ</span>
    <nav class="blog-foot-links" aria-label="ফুটার">
      <a href="{$home}">repdoc.xyz</a>
      <a href="{$blog}">ব্লগ</a>
      <a href="{$lib}">টেমপ্লেট</a>
      <a href="{$sub}">সাবস্ক্রিপশন</a>
      <a href="/privacy/">গোপনীয়তা নীতি</a>
      <a href="/terms/">শর্তাবলি</a>
      <a href="/refund/">রিফান্ড নীতি</a>
      <a href="https://minland.gov.bd" target="_blank" rel="noopener">ভূমি মন্ত্রণালয়</a>
    </nav>
  </div>
</footer>
HTML;
}

/* ------------------------------ Ads ------------------------------ */

/**
 * Blog ads follow the download-gate model: admins and users with an
 * active subscription never see them. Guests and free users do (when a
 * unit is assigned to the position).
 */
function blog_ads_hidden(): bool
{
    $user = current_user();
    if (!$user) return false;
    if (is_admin()) return true;
    return user_has_active_subscription((int) $user['id']);
}

/** Card-sized ad tile for the list grid ('blog-list' position). '' = render nothing. */
function blog_ad_tile(): string
{
    if (blog_ads_hidden()) return '';
    $html = repdoc_render_ad_slot('blog-list', 'blog');
    if ($html === '') return '';
    return '<section class="blog-ad-tile" aria-label="বিজ্ঞাপন"><span class="blog-ad-label">বিজ্ঞাপন</span>' . $html . '</section>';
}

/** In-article ad block ('blog-article' position). '' = render nothing. */
function blog_ad_inarticle(): string
{
    if (blog_ads_hidden()) return '';
    $html = repdoc_render_ad_slot('blog-article', 'blog');
    if ($html === '') return '';
    return '<div class="blog-ad-inarticle"><span class="blog-ad-label">বিজ্ঞাপন</span>' . $html . '</div>';
}

/**
 * Insert the in-article ad into the article HTML by block counting
 * (Bento preview rule): count top-level p/h2/ul/ol blocks; with ≥3
 * blocks insert after block index min(3, n−2) so at least one counted
 * block always follows (never the last element, never directly above
 * the government-links section, which renders after the body); with
 * exactly 2 blocks insert after the 1st; fewer — no ad.
 */
function blog_insert_inarticle_ad(string $html, string $adHtml): string
{
    if ($adHtml === '' || $html === '') return $html;
    if (!class_exists('DOMDocument')) return $html;
    $prev = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="blog-frag">' . $html . '</div>');
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $wrap = $doc->getElementById('blog-frag');
    if (!$wrap) return $html;
    $blocks = [];
    foreach ($wrap->childNodes as $node) {
        if ($node instanceof DOMElement && in_array(strtolower($node->tagName), ['p', 'h2', 'ul', 'ol'], true)) {
            $blocks[] = $node;
        }
    }
    $n = count($blocks);
    if ($n < 2) return $html;
    $afterIdx = $n === 2 ? 0 : min(3, $n - 2);
    $marker = $doc->createElement('div');
    $marker->setAttribute('class', 'blog-ad-marker');
    $target = $blocks[$afterIdx];
    if ($target->nextSibling) $wrap->insertBefore($marker, $target->nextSibling);
    else $wrap->appendChild($marker);
    $out = '';
    foreach ($wrap->childNodes as $node) {
        $out .= $doc->saveHTML($node);
    }
    return str_replace('<div class="blog-ad-marker"></div>', $adHtml, $out);
}

/**
 * Expired grace-period notice (ended 13 Dec 2026) lives only in DB post
 * content, so strip it at render time: drop any block (p/li/div/section/
 * aside/blockquote) that pairs the ১৩ ডিসেম্বর date with grace/মেয়াদ
 * wording, then any leftover sentence with the same pairing. Narrow on
 * purpose — ordinary mentions of the date stay untouched.
 */
function blog_strip_expired_grace(string $html): string
{
    if ($html === '' || (!str_contains($html, '১৩ ডিসেম্বর') && !str_contains($html, '13 ডিসেম্বর'))) {
        return $html;
    }
    $date = '(?:১৩|13)\s*ডিসেম্বর';
    $word = '(?:গ্রেস|grace|মেয়াদ)';
    $out = preg_replace(
        '#<(p|li|div|section|aside|blockquote)\b[^>]*>(?:(?!</\1>).)*?' . $date . '(?:(?!</\1>).)*?' . $word . '(?:(?!</\1>).)*?</\1>#isu',
        '',
        $html
    );
    if (is_string($out)) $html = $out;
    $out = preg_replace(
        '#<(p|li|div|section|aside|blockquote)\b[^>]*>(?:(?!</\1>).)*?' . $word . '(?:(?!</\1>).)*?' . $date . '(?:(?!</\1>).)*?</\1>#isu',
        '',
        $html
    );
    if (is_string($out)) $html = $out;
    // Plain-text / inline leftovers (excerpt, meta description).
    $out = preg_replace('/[^।.!?\n]*(?:' . $date . '[^।.!?\n]*' . $word . '|' . $word . '[^।.!?\n]*' . $date . ')[^।.!?\n]*[।.!?]?/isu', '', $html);
    if (is_string($out)) $html = trim(preg_replace('/\s{2,}/u', ' ', $out) ?? $out);
    return $html;
}
