<?php
declare(strict_types=1);

/**
 * Shared header navigation for the generator pages.
 * Include after src/bootstrap.php.
 */

if (!function_exists('repdoc_nav_tool_groups')) {
    function repdoc_nav_tool_groups(): array
    {
        return [
            [
                'label_bn' => 'ডকুমেন্টস',
                'label_en' => 'Documents',
                'items' => [
                    ['key' => 'prottoyon',   'label_bn' => 'প্রত্যয়ন',   'label_en' => 'Attestation',            'url' => 'genaretor/prottoyon/'],
                    ['key' => 'cvmaker', 'label_bn' => 'সিভি মেকার',  'label_en' => 'CV Maker',     'url' => 'genaretor/cvmaker/'],
                    ['key' => 'passport',  'label_bn' => 'পাসপোর্ট সাইজ ছবি', 'label_en' => 'Passport Photo', 'url' => 'tools/passport/'],
                ],
            ],
            [
                'label_bn' => 'টেমপ্লেট',
                'label_en' => 'Templates',
                'items' => [
                    ['key' => 'showcase',     'label_bn' => 'টেমপ্লেট শোকেস', 'label_en' => 'Template Showcase', 'url' => 'showcase/'],
                    ['key' => 'officefiles',  'label_bn' => 'Word / Excel',    'label_en' => 'Word / Excel',      'url' => 'officefiles/'],
                    ['key' => 'offlinefiles', 'label_bn' => 'PSD / AI',        'label_en' => 'PSD / AI',          'url' => 'offlinefiles/'],
                    ['key' => 'software',     'label_bn' => 'সফটওয়্যার',        'label_en' => 'Software',          'url' => 'software/'],
                ],
            ],
        ];
    }
}

if (!function_exists('repdoc_render_tool_header')) {
    function repdoc_render_tool_header(string $current, string $subtitle, int $balance, bool $isAdmin, string $balanceTitle = 'ক্রেডিট ব্যালেন্স', string $lang = 'bn'): void
    {
        $en = $lang === 'en';
        $pick = static fn(string $bn, string $valueEn): string => $en ? $valueEn : $bn;
        $user = function_exists('current_user') ? current_user() : null;
        $loggedIn = is_array($user);

        $links = [
            ['key' => 'home',      'url' => '/',                   'bn' => 'হোম',          'en' => 'Home'],
            ['key' => 'cvmaker',   'url' => 'https://tools.repdoc.xyz/genaretor/cvmaker/',   'bn' => 'সিভি',          'en' => 'CV'],
            ['key' => 'prottoyon', 'url' => 'https://tools.repdoc.xyz/genaretor/prottoyon/', 'bn' => 'প্রত্যয়ন',      'en' => 'Attestation'],
        ];
        // Inline stroke icons for the main nav links — shown only inside the
        // mobile menu panel (header.css hides .nav-ico on desktop).
        $navIcons = [
            'home'      => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .7-1.5l7-6a2 2 0 0 1 2.6 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
            'cvmaker'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><circle cx="12" cy="13" r="2.4"/><path d="M8.2 20c.5-2 2-3 3.8-3s3.3 1 3.8 3"/>',
            'prottoyon' => '<circle cx="12" cy="8.5" r="6"/><path d="M8.8 14 7.2 21.5 12 18.7l4.8 2.8L15.2 14"/>',
        ];
        ?>
        <header class="site-head bdris-head site-head-v2">
            <div class="wrap head-inner">
                <a class="brand" href="<?= e(repdoc_url('/')) ?>" aria-label="Repdoc — <?= $en ? 'Home' : 'হোম' ?>">
                    <img src="<?= e(repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp')) ?>" alt="Repdoc" width="120" height="40" fetchpriority="high" decoding="async">
                    <span class="brand-copy">
                        <strong>Repdoc</strong>
                        <small><?= e($subtitle) ?></small>
                    </span>
                </a>

                <nav class="main-nav" id="siteNav" aria-label="<?= $en ? 'Primary navigation' : 'প্রধান মেনু' ?>">
                    <?php foreach ($links as $item): ?>
                        <a class="<?= $current === $item['key'] ? 'active' : '' ?>"
                           href="<?= e(str_starts_with($item['url'], 'https://') ? $item['url'] : repdoc_url($item['url'])) ?>"<?= $current === $item['key'] ? ' aria-current="page"' : '' ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $navIcons[$item['key']] ?? '' ?></svg><?= e($pick($item['bn'], $item['en'])) ?></a>
                    <?php endforeach; ?>
                    <a class="nav-flat hp-hot-link" href="https://tools.repdoc.xyz/tools/bdris-tools/"><?= $en ? 'BDRIS Tools' : 'BDRIS Tools' ?> <span class="hp-hot-badge hp-pulse" style="display:inline-flex;align-items:center;gap:3px;background:linear-gradient(120deg,#C21807,#C2410C);color:#fff;font-size:11.5px;font-weight:800;letter-spacing:.6px;padding:2.5px 9px 2.5px 6px;border-radius:999px;line-height:1.4;position:relative;flex:none"><span class="material-icons" aria-hidden="true" style="font-size:14px">bolt</span>HOT</span></a>
                    <a class="nav-flat" href="https://tools.repdoc.xyz/tools/passport/"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="10.5" r="2"/><path d="M5.2 16.5c.5-1.6 1.5-2.4 2.8-2.4s2.3.8 2.8 2.4"/><path d="M14.5 9.5H18M14.5 13H18"/></svg><?= $en ? 'Passport photo' : 'পাসপোর্ট ছবি' ?></a>
                    <a class="nav-flat" href="<?= e(repdoc_url('showcase/')) ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg><?= $en ? 'Template showcase' : 'টেমপ্লেট শোকেস' ?></a>
                    <a class="nav-flat" href="<?= e(repdoc_url('officefiles/')) ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/></svg>Word / Excel</a>
                    <a class="nav-flat" href="<?= e(repdoc_url('offlinefiles/')) ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19 7-7 3 3-7 7-3-3z"/><path d="m18 13-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="m2 2 7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>PSD / AI</a>
                    <a class="nav-flat" href="<?= e(repdoc_url('software/')) ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M10 4v4M2 8h20M6 4v4"/></svg><?= $en ? 'Software' : 'সফটওয়্যার' ?></a>
                    <a class="nav-flat" href="<?= e(repdoc_url('blogs/')) ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg><?= $en ? 'Blog' : 'ব্লগ' ?></a>
                    <a class="nav-flat" href="<?= e(repdoc_url('public/subscribe/')) ?>"><svg class="hd-ico nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg><?= $en ? 'Subscription' : 'সাবস্ক্রিপশন' ?></a>
                </nav>

                <div class="head-actions">
                    <?php if ($loggedIn): ?>
                        <span class="bdris-balance" title="<?= e($balanceTitle) ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h11A2.5 2.5 0 0 1 19 7.5"/><rect x="3" y="7.5" width="18" height="12" rx="2"/><circle cx="16.5" cy="13.5" r="1.2"/></svg>
                            <span><?= (int) $balance ?></span>
                        </span>

                        <?php if ($isAdmin): ?>
                            <a class="bdris-admin" href="<?= e(repdoc_url('admin/')) ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1A1.7 1.7 0 0 0 6.1 19l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 13.3H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 6.1l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3.6V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
                                <span><?= $en ? 'Admin' : 'অ্যাডমিন' ?></span>
                            </a>
                        <?php endif; ?>

                        <a class="login-pill" style="min-height:44px" href="<?= e(repdoc_panel_home()) ?>" aria-label="<?= $en ? 'Dashboard' : 'ড্যাশবোর্ড' ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span><?= $en ? 'Dashboard' : 'ড্যাশবোর্ড' ?></span>
                        </a>
                    <?php else: ?>
                        <a class="login-pill" style="min-height:44px" href="<?= e(repdoc_url('public/login/')) ?>" aria-label="<?= $en ? 'Log in' : 'লগ ইন' ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span><?= $en ? 'Log in' : 'লগ ইন' ?></span>
                        </a>
                    <?php endif; ?>

                    <button type="button" class="icon-btn nav-toggle" style="width:44px;height:44px;min-width:44px;min-height:44px"
                            aria-label="<?= $en ? 'Open menu' : 'মেনু খুলুন' ?>" aria-expanded="false" aria-controls="siteNav">
                        <svg class="icon nav-toggle-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                        <svg class="icon nav-toggle-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </header>
        <script>
            if (typeof window.toggleNav !== 'function') {
                window.toggleNav = function () {
                    var nav = document.getElementById('siteNav');
                    if (!nav) return;
                    var open = nav.classList.toggle('is-open');
                    var btn = document.querySelector('.bdris-head .nav-toggle');
                    if (btn) {
                        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                        btn.setAttribute('aria-label', open ? '<?= $en ? 'Close menu' : 'মেনু বন্ধ করুন' ?>' : '<?= $en ? 'Open menu' : 'মেনু খুলুন' ?>');
                    }
                };
            }
            // Light only (owner rule): force light, drop any saved dark
            // preference. toggleTheme stays as a safe no-op so pages that
            // still call it never break.
            window.toggleTheme = function () {
                document.documentElement.setAttribute('data-theme', 'light');
                var meta = document.querySelector('meta[name="theme-color"]');
                if (meta) meta.setAttribute('content', '#F4F7FC');
                try { localStorage.removeItem('siteTheme'); } catch (e) {}
            };
            window.toggleTheme();
            var __navBtn = document.querySelector('.bdris-head .nav-toggle');
            if (__navBtn) __navBtn.addEventListener('click', function () { window.toggleNav(); });
            var __headV2 = document.querySelector('.bdris-head.site-head-v2');
            if (__headV2) {
                var __onScrollHeadV2 = function () { __headV2.classList.toggle('s', window.scrollY > 20); };
                window.addEventListener('scroll', __onScrollHeadV2, { passive: true });
            }
        </script>
        <?php
    }
}

if (!function_exists('repdoc_pw_toggle_script')) {
    // Password show/hide toggle (2026-11-27): tiny vanilla-JS enhancer that
    // adds an eye button inside every password input on the page. No-op on
    // pages without password fields. Emitted by the shared footer and by
    // pages with their own layout (e.g. the Entrepreneur panel).
    function repdoc_pw_toggle_script(): string
    {
        return '<script>(function(){'
            . 'if(window.__repdocPwToggle)return;window.__repdocPwToggle=true;'
            . 'var EYE=\'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>\';'
            . 'var OFF=\'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>\';'
            . 'document.querySelectorAll(\'input[type="password"]\').forEach(function(inp){'
            . 'var wrap=document.createElement("span");'
            . 'wrap.style.cssText="position:relative;display:block";'
            . 'inp.parentNode.insertBefore(wrap,inp);wrap.appendChild(inp);'
            . 'inp.style.paddingRight="44px";'
            . 'var btn=document.createElement("button");btn.type="button";btn.innerHTML=EYE;'
            . 'btn.setAttribute("aria-label","পাসওয়ার্ড দেখান");btn.title="পাসওয়ার্ড দেখান";'
            . 'btn.style.cssText="position:absolute;right:6px;top:50%;transform:translateY(-50%);background:none;border:0;padding:6px;cursor:pointer;color:#888;display:flex;align-items:center";'
            . 'btn.addEventListener("click",function(){'
            . 'var show=inp.type==="password";inp.type=show?"text":"password";'
            . 'btn.innerHTML=show?OFF:EYE;'
            . 'btn.setAttribute("aria-label",show?"পাসওয়ার্ড লুকান":"পাসওয়ার্ড দেখান");'
            . 'btn.title=show?"পাসওয়ার্ড লুকান":"পাসওয়ার্ড দেখান";'
            . 'inp.focus();});'
            . 'wrap.appendChild(btn);});'
            . '})();</script>';
    }
}

if (!function_exists('repdoc_render_bdris_footer')) {
    function repdoc_render_bdris_footer(): void
    {
        $logo = repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp');
        ?>
        <footer class="site-footer bdris-footer site-footer-v2">
            <div class="wrap footer-inner">
                <div class="footer-brand">
                    <img src="<?= e($logo) ?>" alt="Repdoc" width="114" height="38" loading="lazy">
                    <div>
                        <strong>Repdoc</strong>
                        <small>সনদ ও ডকুমেন্ট টুলস</small>
                    </div>
                </div>
                <nav class="footer-nav" aria-label="ফুটার মেনু">
                    <a href="<?= e(repdoc_url('/')) ?>">হোম</a>
                    <a class="hp-hot-link" href="https://tools.repdoc.xyz/tools/bdris-tools/">BDRIS Tools <span class="hp-hot-badge hp-pulse" style="display:inline-flex;align-items:center;gap:3px;background:linear-gradient(120deg,#C21807,#C2410C);color:#fff;font-size:11.5px;font-weight:800;letter-spacing:.6px;padding:2.5px 9px 2.5px 6px;border-radius:999px;line-height:1.4;position:relative;flex:none"><span class="material-icons" aria-hidden="true" style="font-size:14px">bolt</span>HOT</span></a>
                    <a href="https://tools.repdoc.xyz/genaretor/prottoyon/">প্রত্যয়ন জেনারেটর</a>
                    <a href="https://tools.repdoc.xyz/genaretor/cvmaker/">সিভি মেকার</a>
                    <a href="<?= e(repdoc_url('blogs/')) ?>">ব্লগ</a>
                    <a href="<?= e(repdoc_url('public/subscribe/')) ?>">সাবস্ক্রিপশন</a>
                </nav>
                <div class="footer-tag">সবার জন্য সহজ সেবা,<br>ডিজিটাল বাংলাদেশ গড়ার পথে</div>
            </div>
        </footer>
        <?= repdoc_pw_toggle_script() ?>
        <?php
    }
}

if (!function_exists('repdoc_render_bdris_hero')) {
    function repdoc_render_bdris_hero(string $title, string $subtitle): void
    {
        ?>
        <section class="hero-banner bdris-hero">
            <div class="wrap hero-inner">
                <div class="hero-copy">
                    <h1><?= e($title) ?></h1>
                    <p><?= e($subtitle) ?></p>
                </div>
                <svg class="hero-art" viewBox="0 0 300 140" fill="none" aria-hidden="true">
                    <path d="M18 121h264" stroke="rgba(255,255,255,.35)" stroke-width="2" stroke-linecap="round"/>
                    <path d="M36 121V78l22-13 22 13v43M46 121V92h24v29M88 121V66l18-10 18 10v55M96 121V92h20v29M188 121V84l16-9 16 9v37M196 121V98h16v23" stroke="rgba(255,255,255,.3)" stroke-width="2"/>
                    <rect x="118" y="14" width="92" height="112" rx="8" fill="#fff" opacity=".97"/>
                    <rect x="132" y="31" width="64" height="7" rx="3.5" fill="#d9e7ff"/>
                    <rect x="132" y="47" width="49" height="6" rx="3" fill="#d9e7ff"/>
                    <rect x="132" y="60" width="64" height="6" rx="3" fill="#d9e7ff"/>
                    <rect x="132" y="73" width="57" height="6" rx="3" fill="#d9e7ff"/>
                    <rect x="132" y="86" width="40" height="6" rx="3" fill="#d9e7ff"/>
                    <circle cx="230" cy="82" r="28" fill="#12a065"/>
                    <path d="m217 82 9 9 17-18" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </section>
        <?php
    }
}

if (!function_exists('repdoc_render_site_nav')) {
    function repdoc_render_site_nav(string $current = '', string $lang = 'bn'): void
    {
        $en = $lang === 'en';
        $pick = static fn(string $bn, string $valueEn): string => $en ? $valueEn : $bn;
        // Catalog sprite icons (repdoc_catalog_sprite()) for the tool links.
        $menuIcons = [
            'prottoyon'    => 'cat-i-award',
            'cvmaker'      => 'cat-i-file',
            'passport'     => 'cat-i-id',
            'showcase'     => 'cat-i-grid',
            'officefiles'  => 'cat-i-table',
            'offlinefiles' => 'cat-i-pen',
            'software'     => 'cat-i-apps',
        ];
        ?>
        <nav class="site-nav" id="siteNav" aria-label="<?= $en ? 'Primary navigation' : 'প্রধান নেভিগেশন' ?>">
            <a class="nav-link" href="<?= e(repdoc_url('/')) ?>"><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-home"/></svg><?= $pick('হোম', 'Home') ?></a>
            <?php
            // Tool links flattened into the bar (v6 — no dropdown group).
            // An item is skipped if its href duplicates a direct nav link.
            $__directHrefs = [repdoc_url('/'), repdoc_url('sonod/'), repdoc_url('/') . '#featured', repdoc_url('/') . '#how', repdoc_url('/') . '#about', repdoc_url('/') . '#tools'];
            // Generators/passport live on the tools subdomain (the apex
            // 301s tools/* and genaretor/* there) — link there directly.
            $__toolsKeys = ['prottoyon', 'cvmaker', 'passport'];
            foreach (repdoc_nav_tool_groups() as $group) {
                foreach ($group['items'] as $item) {
                    if (in_array(repdoc_url($item['url']), $__directHrefs, true)) continue;
                    $__itemHref = in_array($item['key'], $__toolsKeys, true)
                        ? 'https://tools.repdoc.xyz/' . ltrim($item['url'], '/')
                        : repdoc_url($item['url']);
                    ?>
            <a class="nav-link" href="<?= e($__itemHref) ?>"<?= $current === $item['key'] ? ' aria-current="page"' : '' ?>><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#<?= e($menuIcons[$item['key']] ?? 'cat-i-file') ?>"/></svg><?= e($pick($item['label_bn'], $item['label_en'])) ?></a>
                    <?php
                }
            }
            ?>
            <a class="nav-link" href="<?= e(repdoc_url('/')) ?>#tools"><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-arrow"/></svg><?= $pick('সব টুল দেখুন', 'See all tools') ?></a>
            <a class="nav-link" href="<?= e(repdoc_url('sonod/')) ?>"><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-award"/></svg><?= $pick('সনদ গাইড', 'Certificate guides') ?></a>
            <a class="nav-link" href="<?= e(repdoc_url('/')) ?>#featured"><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-bolt"/></svg><?= $pick('জনপ্রিয়', 'Popular') ?></a>
            <a class="nav-link" href="<?= e(repdoc_url('/')) ?>#how"><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-check"/></svg><?= $pick('কীভাবে কাজ করে', 'How it works') ?></a>
            <a class="nav-link" href="<?= e(repdoc_url('/')) ?>#about"><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-user"/></svg><?= $pick('সম্পর্কে', 'About') ?></a>
            <a class="nav-link" href="<?= e(repdoc_url('blogs/')) ?>"<?= $current === 'blog' ? ' aria-current="page"' : '' ?>><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-file"/></svg><?= $pick('ব্লগ', 'Blog') ?></a>
            <a class="nav-link" href="<?= e(repdoc_url('public/subscribe/')) ?>"<?= $current === 'subscribe' ? ' aria-current="page"' : '' ?>><svg class="icon hd-ico nav-ico" viewBox="0 0 24 24" aria-hidden="true"><use href="#cat-i-wallet"/></svg><?= $pick('সাবস্ক্রিপশন', 'Subscription') ?></a>
        </nav>
        <?php
    }
}
