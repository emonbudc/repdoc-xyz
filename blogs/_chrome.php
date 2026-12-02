<?php
declare(strict_types=1);

/** Blog — shared public top bar + footer (mirrors the Temp Mail chrome). */

function blog_topbar(): string
{
    $home  = e(repdoc_url('/'));
    $blog  = e(repdoc_url('blogs/'));
    $pdf   = e(repdoc_url('pdf-tools/'));
    $tm    = e(repdoc_url('temp-mail/'));
    $login = e(repdoc_url('public/login/'));
    $user  = current_user();
    $auth  = $user
        ? '<a class="pub-login" href="' . e(repdoc_url('public/logout/')) . '">লগআউট</a>'
        : '<a class="pub-login" href="' . $login . '">লগইন</a>';
    return <<<HTML
<header class="pub-top">
  <a class="pub-brand" href="{$home}"><img src="/public/icon-68.png" alt="" width="34" height="34"> Repdoc</a>
  <nav class="pub-nav">
    <a href="{$blog}" aria-current="page">ব্লগ</a>
    <a href="{$pdf}">Pdf Tools</a>
    <a href="{$tm}">Temp Mail</a>
    <a href="{$home}#tools">সব টুলস</a>
    {$auth}
  </nav>
</header>
HTML;
}

function blog_footer(): string
{
    $home = e(repdoc_url('/'));
    $blog = e(repdoc_url('blogs/'));
    $feed = e(repdoc_url('blogs/feed.xml'));
    return <<<HTML
<footer class="pub-foot">
  <p><strong>Repdoc ব্লগ</strong> — অপারেটর ও উদ্যোক্তাদের জন্য গাইড, টিপস আর আপডেট। লেখা: Repdoc সম্পাদনা টিম।</p>
  <p><a href="{$blog}">ব্লগ হোম</a> · <a href="{$feed}">RSS ফিড</a> · <a href="{$home}">Repdoc হোম</a> · বগুড়া, বাংলাদেশ</p>
</footer>
HTML;
}
