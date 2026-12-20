<?php
declare(strict_types=1);

/** Public PDF Tools — tool-page chrome (V2): dark top bar + full footer,
 *  matching the hub (pdf-tools/index.php). Used only by tool.php. */

function pdf_pub_topbar(): string
{
    $home  = e(repdoc_url('/'));
    $hub   = e(repdoc_url('pdf-tools/'));
    $login = e(repdoc_url('public/login/'));
    $logo  = e(repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp'));
    $blog  = e(repdoc_url('blogs/'));
    $lib   = e(repdoc_url('showcase/'));
    $sub   = e(repdoc_url('public/subscribe/'));
    return <<<HTML
<header class="topbar">
  <div class="wrap topbar-in">
    <a class="brand" href="{$home}" aria-label="Repdoc হোম">
      <img src="{$logo}" alt="Repdoc" width="120" height="40">
    </a>
    <nav class="topnav" aria-label="প্রধান">
      <a href="{$home}" class="hide-sm">হোম</a>
      <a href="{$lib}" class="hide-sm">টেমপ্লেট</a>
      <a href="{$blog}" class="hide-xs">ব্লগ</a>
      <a href="{$sub}" class="hide-xs">সাবস্ক্রিপশন</a>
      <a href="{$hub}">PDF Tools</a>
      <a href="{$login}" class="cta">লগইন</a>
    </nav>
  </div>
</header>
HTML;
}

function pdf_pub_footer(): string
{
    $home = e(repdoc_url('/'));
    $logo = e(repdoc_url('tools/bdris-tools/assets/repdoc/logo.webp'));
    $how  = e(repdoc_url('pdf-tools/')) . '#how';
    return <<<HTML
<footer class="pub-foot">
  <div class="ha-wrap">
    <div class="foot-in">
      <div>
        <a class="logo-txt" href="{$home}" aria-label="Repdoc হোম"><img src="{$logo}" alt="Repdoc" width="120" height="40"></a>
        <p class="brand-p">ডকুমেন্ট টেমপ্লেট ও ফরম — Word, Excel, PDF, PSD, Adobe Illustrator (AI), PLP আকারে। এক অনুমোদিত অ্যাকাউন্টেই সব টুল।</p>
        <p class="brand-addr">বগুড়া, বাংলাদেশ</p>
      </div>
      <div><p class="ftr-h">সেবাসমূহ</p><ul><li><a href="https://repdoc.xyz/showcase/">টেমপ্লেট শোকেস</a></li><li><a href="https://repdoc.xyz/blogs/">ব্লগ — গাইড ও টিপস</a></li><li><a href="https://repdoc.xyz/genaretor/cvmaker/">সিভি মেকার</a></li><li><a href="https://repdoc.xyz/software/">সফটওয়্যার ডাউনলোড</a></li><li><a href="https://repdoc.xyz/verify/">সনদ যাচাই</a></li></ul></div>
      <div><p class="ftr-h">সনদ গাইড</p><ul><li><a href="https://repdoc.xyz/sonod/">সব সনদের গাইড</a></li><li><a href="https://repdoc.xyz/sonod/nagorik-sonod/">নাগরিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/warish-sonod/">ওয়ারিশ সনদ</a></li><li><a href="https://repdoc.xyz/sonod/charitrik-sonod/">চারিত্রিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/jatiyota-sonod/">জাতীয়তা সনদ</a></li><li><a href="https://repdoc.xyz/sonod/income-sonod/">আয় সনদ</a></li><li><a href="https://repdoc.xyz/sonod/paribarik-sonod/">পারিবারিক সনদ</a></li><li><a href="https://repdoc.xyz/sonod/sthayi-basinda-sonod/">স্থায়ী বাসিন্দা সনদ</a></li><li><a href="https://repdoc.xyz/sonod/bhumihin-sonod/">ভূমিহীন সনদ</a></li><li><a href="https://repdoc.xyz/sonod/protibondhi-sonod/">প্রতিবন্ধী সনদ</a></li><li><a href="https://repdoc.xyz/sonod/mrityu-pratyayon/">মৃত্যু প্রত্যয়ন</a></li><li><a href="https://repdoc.xyz/sonod/trade-license/">ট্রেড লাইসেন্স</a></li><li><a href="https://repdoc.xyz/sonod/sonod-verification/">সনদ যাচাই গাইড</a></li></ul></div>
      <div><p class="ftr-h">সহায়তা</p><ul><li><a href="{$how}">কীভাবে কাজ করে</a></li><li><a href="https://repdoc.xyz/privacy/">গোপনীয়তা নীতি</a></li><li><a href="https://repdoc.xyz/terms/">শর্তাবলি</a></li><li><a href="https://repdoc.xyz/refund/">রিফান্ড নীতি</a></li><li><a href="https://repdoc.xyz/about/">আমাদের সম্পর্কে</a></li></ul></div>
      <div><p class="ftr-h">যোগাযোগ</p><ul class="contact-list"><li><a class="js-mail" href="#" data-u="support" data-d="repdoc.xyz">support [at] repdoc.xyz</a></li><li><a href="https://wa.me/8801336710020">WhatsApp: 01336710020</a></li><li class="addr">বগুড়া, বাংলাদেশ</li></ul><div class="socials" aria-label="সোশ্যাল মিডিয়া"><a class="soc" href="https://t.me/Repdocbdofficial" rel="noopener" aria-label="Telegram — Repdocbdofficial" title="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.88 4.02l-2.82 13.3c-.21.93-.77 1.16-1.56.72l-4.32-3.18-2.08 2c-.23.23-.42.42-.87.42l.31-4.44 8.08-7.3c.35-.31-.08-.49-.55-.17L6.7 13.36 2.4 12.02c-.94-.29-.96-.94.2-1.39l16.83-6.49c.78-.29 1.46.18 1.45 1.88z"/></svg></a><a class="soc" href="https://www.facebook.com/Repdocbdofficial" rel="noopener" aria-label="Facebook — Repdocbdofficial" title="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 21.9v-7.2h2.42l.36-2.8H13.6V10.1c0-.81.23-1.36 1.39-1.36h1.49V6.23c-.26-.03-1.14-.11-2.17-.11-2.15 0-3.62 1.31-3.62 3.72v2.06H8.27v2.8h2.42v7.2a12 12 0 0 0 2.91 0z"/></svg></a><a class="soc" href="https://github.com/Repdoc-BD" rel="noopener" aria-label="GitHub — Repdoc-BD" title="GitHub"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 1.695.57.42 1.605.42 1.305 0 1.605-.015 2.895-.015.58 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a></div></div>
    </div>
    <div class="foot-note">
      <span>© ২০২৬ Repdoc।</span>
      <span>বগুড়া, বাংলাদেশ</span>
    </div>
  </div>
</footer>
HTML;
}
