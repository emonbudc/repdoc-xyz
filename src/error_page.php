<?php
declare(strict_types=1);

/**
 * Repdoc — custom error pages (404 / 403 / 500 / 503).
 *
 * Owner-approved design (preview space, 2026-12-12), reproduced exactly.
 * Fully self-contained: inline CSS/JS and absolute asset URLs so the page
 * renders correctly from any deep path and even when the app/bootstrap is
 * the thing that failed. Used by 404.php; 500.html / 503.html are static
 * copies generated from this same renderer.
 */

if (!function_exists('repdoc_error_page')) {
    function repdoc_error_page(int $status, ?string $badSig = null): void
    {
        if (!in_array($status, [403, 404, 500, 503], true)) {
            $status = 404;
        }
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
            header('X-Robots-Tag: noindex');
            if ($status === 503) {
                header('Retry-After: 300');
            }
        }

        $pages = [
            404 => [
                'title'   => 'পাতাটি পাওয়া যায়নি (404) — Repdoc',
                'head'    => 'পাতাটি পাওয়া যায়নি',
                'sub'     => 'আপনি যে ঠিকানায় এসেছেন সেটি নেই, অথবা অন্য জায়গায় সরিয়ে নেওয়া হয়েছে। নিচের জনপ্রিয় পেজগুলো থেকে আবার শুরু করুন।',
                'primary' => ['হোমপেজে যান', 'https://repdoc.xyz/', 'home'],
                'second'  => ['আগের পেজে ফিরুন', 'back', 'arrow_back'],
                'search'  => true,
            ],
            403 => [
                'title'   => 'প্রবেশ নিষিদ্ধ (403) — Repdoc',
                'head'    => 'এই পেজে প্রবেশের অনুমতি নেই',
                'sub'     => 'এই অংশটি শুধু অনুমোদিত ব্যবহারকারীদের জন্য। লগইন করে আবার চেষ্টা করুন, অথবা হোমপেজ থেকে শুরু করুন।',
                'primary' => ['লগইন করুন', 'https://repdoc.xyz/public/login/', 'lock'],
                'second'  => ['হোমপেজে যান', 'https://repdoc.xyz/', 'home'],
                'search'  => false,
            ],
            500 => [
                'title'   => 'সার্ভার সমস্যা (500) — Repdoc',
                'head'    => 'সার্ভারে সাময়িক সমস্যা হয়েছে',
                'sub'     => 'আমাদের দিক থেকে কিছু একটা আটকে গেছে। একটু পরে আবার চেষ্টা করুন — সমস্যা চলতে থাকলে support@repdoc.xyz-এ জানান।',
                'primary' => ['আবার চেষ্টা করুন', 'retry', 'sync'],
                'second'  => ['হোমপেজে যান', 'https://repdoc.xyz/', 'home'],
                'search'  => false,
            ],
            503 => [
                'title'   => 'রক্ষণাবেক্ষণ চলছে (503) — Repdoc',
                'head'    => 'রক্ষণাবেক্ষণ চলছে',
                'sub'     => 'সাইটটি আরও ভালো করতে অল্প সময়ের জন্য বন্ধ রাখা হয়েছে। কিছুক্ষণ পর নিজে থেকেই ফিরে আসবে।',
                'primary' => ['আবার চেষ্টা করুন', 'retry', 'sync'],
                'second'  => ['হোমপেজে যান', 'https://repdoc.xyz/', 'home'],
                'search'  => false,
            ],
        ];
        $p = $pages[$status];
        $bn = [403 => '৪০৩', 404 => '৪০৪', 500 => '৫০০', 503 => '৫০৩'][$status];

        $tiles = [
            ['হোমপেজ', 'https://repdoc.xyz/', 'home'],
            ['ব্লগ গাইড', 'https://repdoc.xyz/blogs/', 'menu_book'],
            ['Pdf Tools', 'https://repdoc.xyz/pdf-tools/', 'picture_as_pdf'],
            ['টেমপ্লেট শোকেস', 'https://repdoc.xyz/showcase/', 'grid_view'],
            ['সনদ গাইড', 'https://repdoc.xyz/sonod/', 'workspace_premium'],
        ];

        $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        ?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $e($p['title']) ?></title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#0B1424">
<link rel="icon" type="image/webp" href="https://repdoc.xyz/public/icon-192.webp">
<link rel="preload" as="font" type="font/woff2" crossorigin href="https://repdoc.xyz/src/assets/fonts/anek-bangla-bengali.woff2">
<link rel="preload" as="font" type="font/woff2" crossorigin href="https://repdoc.xyz/src/assets/fonts/material-icons-sub2.woff2">
<style>
@font-face{font-family:'Anek Bangla';font-style:normal;font-weight:400 800;font-stretch:100%;font-display:swap;src:url(https://repdoc.xyz/src/assets/fonts/anek-bangla-bengali.woff2) format('woff2');unicode-range:U+0951-0952,U+0964-0965,U+0980-09FE,U+1CD0,U+1CD2,U+1CD5-1CD6,U+1CD8,U+1CE1,U+1CEA,U+1CED,U+1CF2,U+1CF5-1CF7,U+200C-200D,U+20B9,U+25CC,U+A8F1,U+11DF0-11DF1}
@font-face{font-family:'Anek Bangla';font-style:normal;font-weight:400 800;font-stretch:100%;font-display:swap;src:url(https://repdoc.xyz/src/assets/fonts/anek-bangla-latin.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'Material Icons';font-style:normal;font-weight:400;font-display:swap;src:url(https://repdoc.xyz/src/assets/fonts/material-icons-sub2.woff2) format('woff2')}
.material-icons{font-family:'Material Icons';font-weight:normal;font-style:normal;font-size:24px;line-height:1;letter-spacing:normal;text-transform:none;display:inline-block;white-space:nowrap;word-wrap:normal;direction:ltr;-webkit-font-smoothing:antialiased;text-rendering:optimizeLegibility;-moz-osx-font-smoothing:grayscale;font-feature-settings:'liga';opacity:0;transition:opacity .25s ease}
html.ep-icons-on .material-icons{opacity:1}
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{font-family:'Anek Bangla',system-ui,-apple-system,sans-serif;background:#F4F7FC;color:#12233F;font-size:16px;line-height:1.6;display:flex;flex-direction:column;min-height:100vh}
a{text-decoration:none}
:focus-visible{outline:2px solid #1E4FE0;outline-offset:3px;border-radius:6px}
.ep-wrap{max-width:1240px;margin:0 auto;padding:0 16px;width:100%}
@media(min-width:768px){.ep-wrap{padding:0 24px}}
/* header */
.ep-header{background:#fff;border-bottom:1px solid #DFE7F2}
.ep-header-in{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 0}
.ep-brand{display:flex;align-items:center;gap:12px;color:#12233F}
.ep-brand img{width:120px;height:40px;object-fit:contain;display:block}
.ep-brand-txt{display:flex;flex-direction:column;line-height:1.25}
.ep-brand-txt strong{font-size:19px;font-weight:800}
.ep-brand-txt small{font-size:12.5px;color:#66758C}
.ep-home-link{display:inline-flex;align-items:center;gap:6px;color:#1E4FE0;font-weight:600;font-size:15px;padding:10px 14px;border-radius:999px;border:1px solid #DFE7F2;background:#fff;min-height:48px;transition:transform .15s ease,background .15s ease}
.ep-home-link:hover{background:#EAF0FF}
.ep-home-link:active{transform:scale(.97)}
.ep-home-link .material-icons{font-size:19px}
/* main */
.ep-main{flex:1;display:flex;align-items:center;padding:36px 0 48px}
.ep-hero{max-width:760px;margin:0 auto;text-align:center;width:100%}
.ep-anim{opacity:0;transform:translateY(14px);animation:ep-in .55s cubic-bezier(.22,.8,.32,1) forwards}
.ep-d1{animation-delay:.05s}.ep-d2{animation-delay:.14s}.ep-d3{animation-delay:.23s}.ep-d4{animation-delay:.32s}.ep-d5{animation-delay:.41s}.ep-d6{animation-delay:.5s}
@keyframes ep-in{to{opacity:1;transform:translateY(0)}}
.ep-illus{width:190px;height:150px;margin:0 auto 6px;position:relative}
.ep-doc{animation:ep-float 4.2s ease-in-out infinite;transform-origin:50% 55%}
@keyframes ep-float{0%,100%{transform:translateY(0) rotate(-1.2deg)}50%{transform:translateY(-8px) rotate(1.2deg)}}
.ep-shadow{animation:ep-shadow 4.2s ease-in-out infinite;transform-origin:50% 50%}
@keyframes ep-shadow{0%,100%{transform:scaleX(1);opacity:.16}50%{transform:scaleX(.82);opacity:.1}}
.ep-mag{animation:ep-scan 3.4s ease-in-out infinite}
@keyframes ep-scan{0%,100%{transform:translate(0,0)}30%{transform:translate(34px,10px)}55%{transform:translate(10px,30px)}80%{transform:translate(-16px,12px)}}
.ep-gear{animation:ep-spin 7s linear infinite;transform-origin:center;transform-box:fill-box}
@keyframes ep-spin{to{transform:rotate(360deg)}}
.ep-hand-m{animation:ep-spin 12s linear infinite;transform-origin:center;transform-box:fill-box}
.ep-hand-h{animation:ep-spin 72s linear infinite;transform-origin:center;transform-box:fill-box}
.ep-pulse{animation:ep-pulse 2.2s ease-out infinite;transform-origin:center;transform-box:fill-box}
@keyframes ep-pulse{0%{transform:scale(.72);opacity:.55}70%{transform:scale(1.25);opacity:0}100%{transform:scale(1.25);opacity:0}}
.ep-code{font-size:76px;line-height:1;font-weight:800;letter-spacing:.01em;margin:2px 0 4px;background:linear-gradient(92deg,#0B1424 10%,#1E4FE0 55%,#4D7CFE 95%);-webkit-background-clip:text;background-clip:text;color:transparent}
@media(max-width:560px){.ep-code{font-size:60px}.ep-illus{width:160px;height:128px}}
.ep-hero h1{font-size:30px;line-height:1.3;font-weight:800;margin:6px 0 8px}
@media(max-width:560px){.ep-hero h1{font-size:24px}}
.ep-sub{color:#4A5B76;font-size:16px;max-width:56ch;margin:0 auto}
.ep-actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px}
.ep-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:52px;padding:12px 24px;border-radius:14px;font-family:inherit;font-size:16px;font-weight:700;cursor:pointer;border:1px solid transparent;transition:transform .15s ease,background .15s ease,box-shadow .15s ease}
.ep-btn .material-icons{font-size:20px}
.ep-btn:active{transform:scale(.97)}
.ep-btn-primary{background:#1E4FE0;color:#fff;box-shadow:0 10px 24px rgba(30,79,224,.28)}
.ep-btn-primary:hover{background:#163BB0;transform:translateY(-1px)}
.ep-btn-ghost{background:#fff;color:#12233F;border-color:#CFDCF0}
.ep-btn-ghost:hover{background:#EAF0FF;transform:translateY(-1px)}
.ep-btn[disabled]{opacity:.75;cursor:wait;transform:none}
.ep-spin{width:19px;height:19px;border-radius:50%;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;animation:ep-rot .7s linear infinite;display:none}
.ep-btn.is-loading .ep-spin{display:block}
.ep-btn.is-loading .material-icons{display:none}
@keyframes ep-rot{to{transform:rotate(360deg)}}
.ep-count{display:inline-flex;align-items:center;gap:10px;margin-top:18px;color:#4A5B76;font-size:14.5px;font-weight:600}
.ep-ring{width:38px;height:38px;transform:rotate(-90deg)}
.ep-ring circle{fill:none;stroke-width:3.5}
.ep-ring .ep-ring-bg{stroke:#DFE7F2}
.ep-ring .ep-ring-fg{stroke:#1E4FE0;stroke-linecap:round;stroke-dasharray:100.5;stroke-dashoffset:0;transition:stroke-dashoffset 1s linear}
.ep-search{display:flex;gap:10px;max-width:520px;margin:24px auto 0}
.ep-search input{flex:1;min-height:52px;border:1.5px solid #CFDCF0;border-radius:14px;padding:12px 16px;font-family:inherit;font-size:16px;color:#12233F;background:#fff;min-width:0}
.ep-search input::placeholder{color:#8A99B2}
.ep-search input:focus{outline:none;border-color:#1E4FE0;box-shadow:0 0 0 3px rgba(30,79,224,.18)}
.ep-search button{min-height:52px;padding:12px 20px;border-radius:14px;border:0;background:#0B1424;color:#fff;font-family:inherit;font-size:15.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:transform .15s ease,background .15s ease}
.ep-search button:hover{background:#1E4FE0}
.ep-search button:active{transform:scale(.97)}
.ep-search button .material-icons{font-size:19px}
.ep-tiles{display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-top:34px}
@media(max-width:760px){.ep-tiles{grid-template-columns:repeat(2,1fr)}.ep-tile:last-child{grid-column:span 2}}
.ep-tile{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:96px;padding:16px 10px;background:#fff;border:1px solid #DFE7F2;border-radius:16px;color:#12233F;font-weight:700;font-size:15px;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
.ep-tile .material-icons{font-size:27px;color:#1E4FE0;transition:transform .18s ease}
.ep-tile:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(15,23,42,.10);border-color:#B9CCF5}
.ep-tile:hover .material-icons{transform:scale(1.12)}
.ep-tile:active{transform:scale(.98)}
/* footer (live homepage footer, replicated) */
.ep-footer{background:#0B1424;color:#AFC0DB;margin-top:auto}
.ep-foot-in{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,.85fr) minmax(0,1.05fr) minmax(0,.8fr) minmax(0,1.1fr);gap:32px;padding:40px 0 24px}
@media(max-width:1000px){.ep-foot-in{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}}
@media(max-width:560px){.ep-foot-in{gap:24px}}
.ep-footer .ftr-h{font-family:'Anek Bangla',sans-serif;color:#fff;font-size:16px;line-height:1.4;margin:0 0 8px;font-weight:700}
.ep-footer ul{list-style:none;margin:0;padding:0}
.ep-footer a{display:block;padding:4px 0;color:#AFC0DB;font-size:14px;line-height:1.6;min-height:32px}
.ep-footer a:hover{color:#fff}
.ep-footer .logo-txt{font-family:'Anek Bangla',sans-serif;font-weight:800;font-size:24px;color:#fff;display:flex;align-items:center;gap:10px;padding:0;min-height:0}
.ep-footer .logo-txt img{width:36px;height:36px;border-radius:9px}
.ep-footer .brand-p{margin:8px 0 0;color:#8FA3C2;font-size:14px;max-width:36ch;line-height:1.65}
.ep-footer .brand-addr{margin-top:10px;color:#8FA3C2;font-size:14px;line-height:1.6}
.ep-footer .brand-addr .lat{font-size:13px;color:#7A8AA3}
.ep-footer .contact-list li{color:#AFC0DB;font-size:14px;padding:4px 0;min-height:32px}
.ep-footer .contact-list li a{display:inline;padding:0;min-height:0}
.ep-footer .contact-list .addr span{display:block;font-size:13px;color:#7A8AA3}
.ep-footer .socials{display:flex;gap:10px;margin-top:12px}
.ep-footer .soc{width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);display:grid;place-items:center;padding:0;min-height:0}
.ep-footer .soc svg{width:19px;height:19px;fill:#CBD6EA}
.ep-footer .soc:hover{background:#1E4FE0}
.ep-footer .soc:hover svg{fill:#fff}
.ep-foot-note{border-top:1px solid rgba(255,255,255,.1);padding:16px 0 calc(24px + env(safe-area-inset-bottom));display:flex;gap:16px;flex-wrap:wrap;justify-content:space-between;align-items:center;font-size:13px;color:#8FA3C2}
@media(prefers-reduced-motion:reduce){
  .ep-anim{opacity:1;transform:none;animation:none}
  .ep-doc,.ep-shadow,.ep-mag,.ep-gear,.ep-hand-m,.ep-hand-h,.ep-pulse{animation:none}
  .ep-btn,.ep-tile,.ep-home-link,.ep-search button{transition:none}
  .ep-btn:hover,.ep-tile:hover{transform:none}
}
</style>
</head>
<body>
<header class="ep-header">
  <div class="ep-wrap ep-header-in">
    <a class="ep-brand" href="https://repdoc.xyz/" aria-label="Repdoc — হোম">
      <img src="https://repdoc.xyz/src/assets/image/logo.png" alt="Repdoc লোগো" width="120" height="40">
      <span class="ep-brand-txt"><strong>Repdoc</strong><small>ফাইল লাইব্রেরি · অপারেটর টুলকিট</small></span>
    </a>
    <a class="ep-home-link" href="https://repdoc.xyz/"><span class="material-icons" aria-hidden="true">home</span>হোমপেজ</a>
  </div>
</header>

<main class="ep-main">
  <div class="ep-wrap">
    <section class="ep-hero" aria-labelledby="ep-title">
      <div class="ep-illus ep-anim ep-d1" aria-hidden="true">
        <svg viewBox="0 0 190 150" width="100%" height="100%" role="img" aria-label="">
          <ellipse class="ep-shadow" cx="95" cy="138" rx="52" ry="7" fill="#0B1424"/>
          <g class="ep-doc">
            <path d="M58 18h52l24 24v84a8 8 0 0 1-8 8H58a8 8 0 0 1-8-8V26a8 8 0 0 1 8-8z" fill="#fff" stroke="#CFDCF0" stroke-width="2"/>
            <path d="M110 18v24h24" fill="#EAF0FF" stroke="#CFDCF0" stroke-width="2" stroke-linejoin="round"/>
            <rect x="64" y="58" width="56" height="8" rx="4" fill="#1E4FE0" opacity=".85"/>
            <rect x="64" y="74" width="62" height="6" rx="3" fill="#C9D7F2"/>
            <rect x="64" y="87" width="48" height="6" rx="3" fill="#C9D7F2"/>
            <rect x="64" y="100" width="56" height="6" rx="3" fill="#DFE7F2"/>
            <circle cx="118" cy="116" r="11" fill="none" stroke="#F59E0B" stroke-width="2.5"/>
            <path d="M112.5 116.5l4 4 7-8" fill="none" stroke="#F59E0B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          </g>
          <?php if ($status === 404): ?>
          <g class="ep-mag">
            <circle cx="122" cy="92" r="21" fill="rgba(234,240,255,.55)" stroke="#1E4FE0" stroke-width="4"/>
            <line x1="137" y1="107" x2="152" y2="122" stroke="#0B1424" stroke-width="7" stroke-linecap="round"/>
            <path d="M112 86a13 13 0 0 1 8-7" fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round"/>
          </g>
          <?php elseif ($status === 403): ?>
          <circle class="ep-pulse" cx="128" cy="104" r="24" fill="none" stroke="#1E4FE0" stroke-width="2.5"/>
          <g>
            <circle cx="128" cy="104" r="23" fill="#0B1424"/>
            <path d="M118 104v-7a10 10 0 0 1 20 0v7" fill="none" stroke="#FBBF24" stroke-width="4" stroke-linecap="round"/>
            <rect x="114" y="102" width="28" height="21" rx="5" fill="#FBBF24"/>
            <circle cx="128" cy="110" r="3.4" fill="#0B1424"/>
            <rect x="126.4" y="110" width="3.2" height="7" rx="1.6" fill="#0B1424"/>
          </g>
          <?php elseif ($status === 500): ?>
          <g class="ep-gear">
            <path d="M128 78l4.6 8.1 9.2-1.6 1 9.3 8.9 2.7-3.4 8.7 6.5 6.7-7.2 5.9 2.9 8.9-9.2 1.6-1 9.3-9.3-1.4-4.6 8.1-7.8-5.2-8.5 3.9-4-8.4-9.3.6-.4-9.4-8.7-3.5 3.6-8.6-6.3-6.9 7.4-5.7-2.7-9 9.3-1.3 1.2-9.3 9.2 1.7z" fill="#1E4FE0" transform="translate(-14 -6) scale(.92)"/>
            <circle cx="114" cy="106" r="10.5" fill="#F4F7FC"/>
            <circle cx="114" cy="106" r="4.5" fill="#0B1424"/>
          </g>
          <?php else: ?>
          <g>
            <circle cx="128" cy="104" r="24" fill="#fff" stroke="#1E4FE0" stroke-width="4"/>
            <circle cx="128" cy="104" r="2.8" fill="#0B1424"/>
            <g class="ep-hand-h"><line x1="128" y1="104" x2="128" y2="91" stroke="#0B1424" stroke-width="4" stroke-linecap="round"/></g>
            <g class="ep-hand-m"><line x1="128" y1="104" x2="140" y2="104" stroke="#1E4FE0" stroke-width="3.4" stroke-linecap="round"/></g>
            <circle cx="128" cy="86" r="2.2" fill="#8FA3C2"/><circle cx="146" cy="104" r="2.2" fill="#8FA3C2"/>
            <circle cx="128" cy="122" r="2.2" fill="#8FA3C2"/><circle cx="110" cy="104" r="2.2" fill="#8FA3C2"/>
          </g>
          <?php endif; ?>
        </svg>
      </div>

      <p class="ep-code ep-anim ep-d2" aria-hidden="true"><?= $e($bn) ?></p>
      <h1 id="ep-title" class="ep-anim ep-d3"><?= $e($p['head']) ?></h1>
      <p class="ep-sub ep-anim ep-d3"><?= $e($p['sub']) ?></p>

      <?php if ($p['search']): ?>
      <form class="ep-search ep-anim ep-d4" action="https://repdoc.xyz/blogs/" method="get" role="search">
        <input type="search" name="q" placeholder="টেমপ্লেট বা গাইড খুঁজুন…" aria-label="টেমপ্লেট বা গাইড খুঁজুন">
        <button type="submit"><span class="material-icons" aria-hidden="true">search</span>খুঁজুন</button>
      </form>
      <?php endif; ?>

      <div class="ep-actions ep-anim ep-d4">
        <?php [$pl, $ph, $pi] = $p['primary']; [$sl, $sh, $si] = $p['second']; ?>
        <?php if ($ph === 'retry'): ?>
        <button type="button" class="ep-btn ep-btn-primary" id="ep-retry"><span class="material-icons" aria-hidden="true"><?= $e($pi) ?></span><span class="ep-spin" aria-hidden="true"></span><?= $e($pl) ?></button>
        <?php else: ?>
        <a class="ep-btn ep-btn-primary" href="<?= $e($ph) ?>"><span class="material-icons" aria-hidden="true"><?= $e($pi) ?></span><?= $e($pl) ?></a>
        <?php endif; ?>
        <?php if ($sh === 'back'): ?>
        <button type="button" class="ep-btn ep-btn-ghost" id="ep-back"><span class="material-icons" aria-hidden="true"><?= $e($si) ?></span><?= $e($sl) ?></button>
        <?php else: ?>
        <a class="ep-btn ep-btn-ghost" href="<?= $e($sh) ?>"><span class="material-icons" aria-hidden="true"><?= $e($si) ?></span><?= $e($sl) ?></a>
        <?php endif; ?>
      </div>

      <?php if ($status === 503): ?>
      <div class="ep-count ep-anim ep-d5" aria-live="off">
        <svg class="ep-ring" viewBox="0 0 38 38" aria-hidden="true">
          <circle class="ep-ring-bg" cx="19" cy="19" r="16"></circle>
          <circle class="ep-ring-fg" id="ep-ring-fg" cx="19" cy="19" r="16"></circle>
        </svg>
        <span><span id="ep-secs">৩০</span> সেকেন্ডে আবার চেষ্টা হবে</span>
      </div>
      <?php endif; ?>

      <nav class="ep-tiles ep-anim ep-d5" aria-label="জনপ্রিয় পেজ">
        <?php foreach ($tiles as [$label, $href, $icon]): ?>
        <a class="ep-tile" href="<?= $e($href) ?>"><span class="material-icons" aria-hidden="true"><?= $e($icon) ?></span><?= $e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </section>
  </div>
</main>

<footer class="ep-footer" id="contact">
  <div class="ep-wrap">
    <div class="ep-foot-in">
      <div>
        <a class="logo-txt" href="https://repdoc.xyz/"><img src="https://repdoc.xyz/public/icon-192.webp" alt="Repdoc লোগো" width="192" height="192">Repdoc V2</a>
        <p class="brand-p">ডকুমেন্ট টেমপ্লেট ও ফরম — Word, Excel, PDF, PSD, Adobe Illustrator (Ai), PLP আকারে। এক অনুমোদিত অ্যাকাউন্টেই সব টুল।</p>
        <p class="brand-addr">বগুড়া, বাংলাদেশ<br><span class="lat">Bogura, Bangladesh</span></p>
      </div>
      <div><p class="ftr-h">সেবাসমূহ</p><ul><li><a href="https://repdoc.xyz/showcase/">টেমপ্লেট শোকেস</a></li><li><a href="https://repdoc.xyz/blogs/">ব্লগ — গাইড ও টিপস</a></li><li><a href="https://repdoc.xyz/genaretor/cvmaker/">সিভি মেকার</a></li><li><a href="https://repdoc.xyz/software/">সফটওয়্যার ডাউনলোড</a></li><li><a href="https://repdoc.xyz/verify/">সনদ যাচাই</a></li></ul></div>
      <div><p class="ftr-h">সনদ গাইড</p><ul><li><a href="https://repdoc.xyz/sonod/">সব সনদের গাইড</a></li><li><a href="https://repdoc.xyz/sonod/nagorik-sonod/">নাগরিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/warish-sonod/">ওয়ারিশ সনদ</a></li><li><a href="https://repdoc.xyz/sonod/charitrik-sonod/">চারিত্রিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/jatiyota-sonod/">জাতীয়তা সনদ</a></li><li><a href="https://repdoc.xyz/sonod/income-sonod/">আয় সনদ</a></li><li><a href="https://repdoc.xyz/sonod/paribarik-sonod/">পারিবারিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/sthayi-basinda-sonod/">স্থায়ী বাসিন্দা সনদ</a></li><li><a href="https://repdoc.xyz/sonod/bhumihin-sonod/">ভূমিহীন সনদ</a></li><li><a href="https://repdoc.xyz/sonod/protibondhi-sonod/">প্রতিবন্ধী সনদ</a></li><li><a href="https://repdoc.xyz/sonod/mrityu-pratyayon/">মৃত্যু প্রত্যয়ন</a></li><li><a href="https://repdoc.xyz/sonod/trade-license/">ট্রেড লাইসেন্স</a></li><li><a href="https://repdoc.xyz/sonod/sonod-verification/">সনদ যাচাই গাইড</a></li></ul></div>
      <div><p class="ftr-h">সহায়তা</p><ul><li><a href="https://repdoc.xyz/#how">কীভাবে কাজ করে</a></li><li><a href="https://repdoc.xyz/privacy/">গোপনীয়তা নীতি</a></li><li><a href="https://repdoc.xyz/terms/">সেবার শর্তাবলি</a></li><li><a href="https://repdoc.xyz/refund/">ফেরত নীতি</a></li><li><a href="https://repdoc.xyz/about/">আমাদের সম্পর্কে</a></li></ul></div>
      <div><p class="ftr-h">যোগাযোগ</p><ul class="contact-list"><li><a href="mailto:support@repdoc.xyz">support@repdoc.xyz</a></li><li><a href="https://wa.me/8801336710020">WhatsApp: 01336710020</a></li><li class="addr">বগুড়া, বাংলাদেশ<span>Bogura, Bangladesh</span></li></ul><div class="socials" aria-label="সোশ্যাল মিডিয়া"><a class="soc" href="https://t.me/Repdocbdofficial" rel="noopener" aria-label="Telegram — Repdocbdofficial" title="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.88 4.02l-2.82 13.3c-.21.93-.77 1.16-1.56.72l-4.32-3.18-2.08 2c-.23.23-.42.42-.87.42l.31-4.44 8.08-7.3c.35-.31-.08-.49-.55-.17L6.7 13.36 2.4 12.02c-.94-.29-.96-.94.2-1.39l16.83-6.49c.78-.29 1.46.18 1.45 1.88z"/></svg></a><a class="soc" href="https://www.facebook.com/Repdocbdofficial" rel="noopener" aria-label="Facebook — Repdocbdofficial" title="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 21.9v-7.2h2.42l.36-2.8H13.6V10.1c0-.81.23-1.36 1.39-1.36h1.49V6.23c-.26-.03-1.14-.11-2.17-.11-2.15 0-3.62 1.31-3.62 3.72v2.06H8.27v2.8h2.42v7.2a12 12 0 0 0 2.91 0z"/></svg></a><a class="soc" href="https://github.com/Repdoc-BD" rel="noopener" aria-label="GitHub — Repdoc-BD" title="GitHub"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.55v-2.17c-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.15.08 1.76 1.18 1.76 1.18 1.03 1.76 2.69 1.25 3.35.96.1-.75.4-1.26.73-1.55-2.55-.29-5.23-1.28-5.23-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.47.11-3.06 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.78 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.77.11 3.06.74.81 1.19 1.83 1.19 3.09 0 4.41-2.68 5.39-5.24 1.67.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5z"/></svg></a></div></div>
    </div>
    <div class="ep-foot-note">
      <span>© ২০২৬ Repdoc।</span>
      <span>বগুড়া, বাংলাদেশ</span>
    </div>
  </div>
</footer>

<script>
(function () {
  /* Icon font: reveal icons when loaded; timeout fallback so slots
     never stay invisible if the font fails. */
  var done = false;
  function show() { if (!done) { done = true; document.documentElement.classList.add('ep-icons-on'); } }
  if (document.fonts && document.fonts.load) {
    document.fonts.load('24px "Material Icons"').then(show, show);
    setTimeout(show, 1200);
  } else { show(); }

  var back = document.getElementById('ep-back');
  if (back) back.addEventListener('click', function () {
    if (window.history.length > 1) window.history.back();
    else window.location.href = 'https://repdoc.xyz/';
  });

  var retry = document.getElementById('ep-retry');
  function doRetry() {
    if (retry) { retry.disabled = true; retry.classList.add('is-loading'); }
    setTimeout(function () { window.location.reload(); }, 650);
  }
  if (retry) retry.addEventListener('click', doRetry);

  <?php if ($status === 503): ?>
  var secs = 30, ring = document.getElementById('ep-ring-fg'), label = document.getElementById('ep-secs');
  var bnDigits = '০১২৩৪৫৬৭৮৯';
  function bnNum(n) { return String(n).replace(/[0-9]/g, function (d) { return bnDigits[+d]; }); }
  var timer = setInterval(function () {
    secs--;
    if (label) label.textContent = bnNum(Math.max(secs, 0));
    if (ring) ring.style.strokeDashoffset = String(100.5 * (1 - Math.max(secs, 0) / 30));
    if (secs <= 0) { clearInterval(timer); doRetry(); }
  }, 1000);
  <?php endif; ?>
})();
</script>
<?php if (is_string($badSig) && $badSig !== ''): ?>
<script>
(function () {
    var sig = <?= json_encode($badSig) ?>;
    var info = {
        platform: navigator.platform || '',
        userAgent: navigator.userAgent || '',
        language: navigator.language || '',
        languages: navigator.languages || [],
        cookieEnabled: navigator.cookieEnabled,
        onLine: navigator.onLine,
        hardwareConcurrency: navigator.hardwareConcurrency || null,
        deviceMemory: navigator.deviceMemory || null,
        screen: { width: screen.width, height: screen.height, availWidth: screen.availWidth, availHeight: screen.availHeight, colorDepth: screen.colorDepth, pixelDepth: screen.pixelDepth },
        timezone: (typeof Intl !== 'undefined' ? (Intl.DateTimeFormat().resolvedOptions().timeZone || '') : ''),
        timezoneOffset: new Date().getTimezoneOffset(),
        connection: (function () { var c = navigator.connection || navigator.mozConnection || navigator.webkitConnection; return c ? { effectiveType: c.effectiveType, downlink: c.downlink, rtt: c.rtt, saveData: c.saveData } : null; })()
    };
    var uaData = navigator.userAgentData;
    function send() {
        try {
            var body = 'sig=' + encodeURIComponent(sig) + '&info=' + encodeURIComponent(JSON.stringify(info));
            fetch('https://repdoc.xyz/bad-request-beacon.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body, credentials: 'same-origin', keepalive: true });
        } catch (e) {}
    }
    if (uaData && typeof uaData.getHighEntropyValues === 'function') {
        uaData.getHighEntropyValues(['platformVersion', 'architecture', 'bitness', 'model', 'uaFullVersion']).then(function (v) { info.uaHighEntropy = v; send(); }).catch(function () { send(); });
    } else {
        send();
    }
})();
</script>
<?php endif; ?>
</body>
</html>
        <?php
    }
}
