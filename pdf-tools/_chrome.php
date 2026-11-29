<?php
declare(strict_types=1);

/** Public Pdf Tools — shared top bar + footer (light public chrome). */

function pdf_pub_topbar(): string
{
    $home = e(repdoc_url('/'));
    $hub = e(repdoc_url('pdf-tools/'));
    $login = e(repdoc_url('public/login/'));
    return <<<HTML
<header class="pub-top">
  <a class="pub-brand" href="{$home}"><img src="/public/icon-512.png" alt="" width="34" height="34"> Repdoc</a>
  <nav class="pub-nav">
    <a href="{$hub}">Pdf Tools</a>
    <a href="{$home}#tools">সব টুলস</a>
    <a class="pub-login" href="{$login}">লগইন</a>
  </nav>
</header>
HTML;
}

function pdf_pub_footer(): string
{
    $home = e(repdoc_url('/'));
    return <<<HTML
<footer class="pub-foot">
  <p><strong>Repdoc Pdf Tools</strong> — সম্পূর্ণ ফ্রি, লগইন ছাড়াই। আপলোড করা ফাইল সার্ভারে সংরক্ষণ করা হয় না; ফলাফল ডাউনলোডের কিছুক্ষণ পরেই সব মুছে যায়।</p>
  <p><a href="{$home}">Repdoc হোম</a> · বগুড়া, বাংলাদেশ</p>
</footer>
HTML;
}
