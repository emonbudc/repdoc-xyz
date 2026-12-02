<?php
declare(strict_types=1);

/** Temp Mail — shared top bar + footer (light public chrome, mirrors Pdf Tools). */

function tm_topbar(): string
{
    $home = e(repdoc_url('/'));
    $hub = e(repdoc_url('temp-mail/'));
    $pdf = e(repdoc_url('pdf-tools/'));
    $login = e(repdoc_url('public/login/'));
    return <<<HTML
<header class="pub-top">
  <a class="pub-brand" href="{$home}"><img src="/public/icon-68.png" alt="" width="34" height="34"> Repdoc</a>
  <nav class="pub-nav">
    <a href="{$hub}">Temp Mail</a>
    <a href="{$pdf}">Pdf Tools</a>
    <a href="{$home}#tools">সব টুলস</a>
    <a class="pub-login" href="{$login}">লগইন</a>
  </nav>
</header>
HTML;
}

function tm_footer(): string
{
    $home = e(repdoc_url('/'));
    return <<<HTML
<footer class="pub-foot">
  <p><strong>Repdoc Temp Mail</strong> — সম্পূর্ণ ফ্রি, লগইন ছাড়াই। ইনবক্স সেবাটি <a href="https://mail.tm" rel="noopener" target="_blank">Mail.tm</a>-এর API দিয়ে চলে; আপনার অ্যাড্রেস ও মেইল শুধু আপনার ব্রাউজার সেশনেই থাকে, Repdoc সার্ভারে জমা থাকে না।</p>
  <p><a href="{$home}">Repdoc হোম</a> · বগুড়া, বাংলাদেশ</p>
</footer>
HTML;
}
