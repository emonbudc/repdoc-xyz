<?php
declare(strict_types=1);

// Guest page-cache readiness: when the request carries no session cookie
// (cookie name set in repdoc_session(), src/bootstrap.php), the visitor
// is a guest and the rendered page contains nothing per-user — so skip
// the session entirely (no Set-Cookie, no no-store limiter) and mark the
// response edge-cacheable for the Cloudflare guest cache rule. Requests
// WITH the cookie keep the exact previous behaviour (session, no-store).
$__homeGuestCache = !isset($_COOKIE['repdoc_sid']) || (string) $_COOKIE['repdoc_sid'] === '';
if ($__homeGuestCache) {
    define('REPDOC_NO_AUTO_SESSION', true);
}

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/seo.php';
require_once __DIR__ . '/src/nav.php';

$__homeUser = current_user();
$__homeLoggedIn = is_array($__homeUser);
$__homeAccountUrl = $__homeLoggedIn ? repdoc_panel_home() : repdoc_url('public/login/');
$__homeBalance = $__homeLoggedIn ? user_balance((int) $__homeUser['id']) : 0;

if ($__homeGuestCache && !headers_sent()) {
    header('Cache-Control: public, max-age=0, s-maxage=3600');
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড — Word, PDF, PSD | Repdoc</title>
<meta name="description" content="ইউনিয়ন পরিষদ ও কম্পিউটার দোকানের অপারেটরদের জন্য ফ্রি বাংলা টেমপ্লেট: প্রত্যয়ন, সনদ গাইড, সিভি, আবেদনপত্র ও অফিস ফরম — Word, Excel, PDF ও PSD ফরম্যাটে।">
<?php repdoc_seo_head([
    'title'       => 'ফ্রি ডকুমেন্ট টেমপ্লেট ও ফরম ডাউনলোড — Word, PDF, PSD | Repdoc',
    'description' => 'ইউনিয়ন পরিষদ ও কম্পিউটার দোকানের অপারেটরদের জন্য ফ্রি বাংলা টেমপ্লেট: প্রত্যয়ন, সনদ গাইড, সিভি, আবেদনপত্র ও অফিস ফরম — Word, Excel, PDF ও PSD ফরম্যাটে।',
    'canonical'   => 'https://repdoc.xyz/',
]); ?>
<meta name="theme-color" content="#F4F7FC">
<meta name="color-scheme" content="light dark">
<link rel="icon" type="image/png" href="/public/icon-512.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="image" fetchpriority="high" imagesrcset="/src/assets/image/repdocv2/hero-640.webp 640w, /src/assets/image/repdocv2/hero-800.webp 800w, /src/assets/image/repdocv2/hero.webp 1280w" imagesizes="(max-width:820px) 100vw, 1120px">
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Sora:wght@600;700&display=swap">
<link id="gfonts" rel="stylesheet" media="print" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Sora:wght@600;700&display=swap">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@700;800&family=Hind+Siliguri:wght@400;500;600;700&family=Sora:wght@600;700&display=swap"></noscript>
<script>document.getElementById('gfonts').addEventListener('load',function(){this.media='all'});</script>
<?php $__shellCss = __DIR__ . '/src/assets/css/bdris-shell.css'; if (is_file($__shellCss)) { echo '<style>/* bdris-shell.css inlined for the homepage (Round 2 PageSpeed) */', file_get_contents($__shellCss), '</style>'; } else { echo '<link rel="stylesheet" href="/src/assets/css/bdris-shell.css?v=5">'; } ?>
<style>
:root{--paper:#F3F6FC;--card:#fff;--ink:#0E1626;--mute:#566178;--line:#DAE1EE;--blue:#1E4FE0;--blue-d:#1840B8;--mint:#E0E8FF;--stamp:#C8323F;--seal:#1A9E54;--seal-d:#128544;--r:22px;--head:'Anek Bangla','Hind Siliguri',sans-serif;--body:'Hind Siliguri','Noto Sans Bengali',system-ui,sans-serif;--lat:'Sora',sans-serif}
*{box-sizing:border-box;margin:0}
html{scroll-behavior:smooth}
body{background:var(--paper);color:var(--ink);font:400 17px/1.75 var(--body);-webkit-font-smoothing:antialiased;overflow-x:hidden}
h1,h2,h3{font-family:var(--head);line-height:1.25;font-weight:800}
a{color:inherit}
:focus-visible{outline:3px solid var(--blue);outline-offset:3px;border-radius:8px}
.skip{position:absolute;left:16px;top:-60px;z-index:100;background:var(--ink);color:#fff;padding:10px 18px;border-radius:999px;text-decoration:none;transition:top .2s}
.skip:focus{top:12px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:12px 26px;border-radius:999px;font:600 17px var(--body);text-decoration:none;border:1.5px solid var(--ink);transition:transform .2s,background .2s;cursor:pointer;background:#fff}
.btn:hover{transform:translateY(-2px)}
.btn.p{background:var(--blue);border-color:var(--blue);color:#fff}
.hero .acts .btn{transition:background .2s,border-color .2s,color .2s}
.btn.w{background:#fff;border-color:#fff;color:var(--blue)}
.btn.o{background:transparent}
.btn.ow{border-color:rgba(255,255,255,.55);color:#fff;background:transparent}
.nav{position:fixed;z-index:50;top:14px;left:50%;transform:translateX(-50%);width:min(1080px,calc(100% - 24px));display:flex;align-items:center;gap:16px;padding:8px 10px 8px 18px;border-radius:999px;background:rgba(255,255,255,.82);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid transparent;transition:border-color .3s,box-shadow .3s,translate .38s cubic-bezier(.22,.9,.26,1)}
.nav.s{border-color:var(--line);box-shadow:0 10px 30px -18px rgba(14,22,38,.25)}
.nav.hide{translate:0 calc(-100% - 30px)}
.nav:focus-within{translate:0 0}
.logo{display:flex;align-items:center;gap:10px;font:800 22px var(--head);text-decoration:none;margin-right:auto;min-height:44px}
.logo-img{width:36px;height:36px;flex:none;display:block;object-fit:contain;border-radius:8px}
.user-login{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;min-height:44px;border-radius:50%;background:var(--blue);color:#fff;text-decoration:none;flex:none;transition:background .2s,transform .2s}
.user-login:hover{background:var(--blue-d);transform:translateY(-1px)}
.user-login svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;display:block}
.hero{padding:158px 20px 60px;text-align:center;overflow-x:clip}
.badge{display:inline-flex;align-items:center;gap:8px;padding:7px 16px;border-radius:999px;background:#fff;border:1px solid var(--line);font-weight:600;font-size:15px;margin-bottom:20px}
.badge i{width:9px;height:9px;border-radius:50%;background:var(--blue);flex:none}
.hero h1{font-size:clamp(17px,5.3vw,64px);letter-spacing:-.01em;line-height:1.45}
.hero h1.term{display:inline-flex;max-width:100%;padding:clamp(10px,1.1vw,15px) clamp(14px,1.6vw,24px);border-radius:14px;background:linear-gradient(180deg,rgba(255,255,255,.055),rgba(255,255,255,0) 38%),#0B1424;border:1px solid rgba(126,231,135,.24);box-shadow:0 30px 70px -38px rgba(7,18,40,.9),inset 0 1px 0 rgba(255,255,255,.08);color:#F2F7FF;text-align:left;vertical-align:middle}
.hero h1.term .l{display:inline-flex;overflow:hidden;padding:.02em 0 .12em}
.hero h1.term .l i{display:flex;align-items:center;gap:.42em;font-style:normal;white-space:nowrap}
.term .tp{flex:none;color:#7EE787;font:700 .68em/1 ui-monospace,'Sora',monospace;text-shadow:0 0 14px rgba(126,231,135,.35)}
.term .cur{flex:none;width:.46em;height:1.04em;border-radius:2px;background:#7EE787;box-shadow:0 0 14px rgba(126,231,135,.55);animation:cur .95s steps(1) infinite}
@keyframes cur{0%,55%{opacity:1}56%,100%{opacity:.18}}
.hero p{max-width:36em;margin:22px auto 12px;color:var(--mute);font-size:19px}
.hero .note{font-size:15.5px;color:var(--mute);max-width:40em;margin:0 auto 26px}
.hero .note strong{color:var(--ink)}
.hero .acts{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.hero{position:relative;isolation:isolate}
.hero>:not(.hero-bg){position:relative;z-index:1}
.hero-bg{position:absolute;inset:0;z-index:0;pointer-events:none;overflow:hidden;contain:strict}
.hb-aurora{position:absolute;width:54vw;max-width:720px;aspect-ratio:1;border-radius:50%;filter:blur(64px);opacity:.5;will-change:transform}
.hb-aurora.a1{left:-16vw;top:-20vw;background:radial-gradient(circle at 38% 38%,rgba(30,79,224,.30),rgba(30,79,224,0) 64%);animation:hbA 17s ease-in-out infinite alternate}
.hb-aurora.a2{right:-18vw;top:-6vw;background:radial-gradient(circle at 55% 45%,rgba(123,97,255,.24),rgba(26,158,84,.10) 52%,rgba(0,0,0,0) 70%);animation:hbB 22s ease-in-out infinite alternate}
@keyframes hbA{to{transform:translate3d(4vw,3vw,0) scale(1.09)}}
@keyframes hbB{to{transform:translate3d(-3vw,4vw,0) scale(.94)}}
.hb-glow{position:absolute;left:0;top:0;width:52vw;max-width:760px;aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,rgba(255,255,255,.95),rgba(255,255,255,0) 62%);filter:blur(6px);opacity:.55;transform:translate3d(-50%,-50%,0);will-change:transform}
.hb-doc{position:absolute;display:block;padding:22px 16px 18px;border-radius:16px;background:linear-gradient(155deg,#fff 0%,#F7FAFF 62%,#EDF3FF 100%);border:1px solid #DCE6F8;box-shadow:0 30px 70px -34px rgba(15,40,110,.42),inset 0 1px 0 rgba(255,255,255,.95);will-change:transform;backface-visibility:hidden;overflow:hidden}
.hb-doc::before{content:"";position:absolute;inset:0;background:radial-gradient(120% 90% at 18% 0%,rgba(30,79,224,.09),rgba(30,79,224,0) 58%);pointer-events:none}
.hb-doc::after{content:"";position:absolute;left:16px;right:16px;top:11px;height:5px;border-radius:99px;background:#D7E2F7}
.hb-doc .hb-line{display:block;height:6px;border-radius:99px;background:#E5ECF9;margin:0 0 8px}
.hb-doc .hb-line.m{width:84%}.hb-doc .hb-line.s{width:58%}.hb-doc .hb-line.xs{width:38%}
.hb-doc .hb-seal{display:block;width:32px;height:32px;margin-top:12px;border-radius:50%;border:2px solid rgba(26,158,84,.5);box-shadow:inset 0 0 0 3px #fff,inset 0 0 0 4.5px rgba(26,158,84,.3)}
.hb-doc .hb-qr{position:absolute;right:12px;bottom:12px;width:24px;height:24px;border-radius:4px;background:conic-gradient(#0E1626 25%,#fff 0 50%,#0E1626 0 75%,#fff 0) 0 0/7px 7px;opacity:.18}
.hb-doc.d1{left:clamp(6px,3.5vw,74px);top:17%;width:clamp(132px,13vw,216px);opacity:.62;transform:rotate(-11deg)}
.hb-doc.d2{right:clamp(6px,4.5vw,86px);top:8%;width:clamp(150px,15vw,258px);opacity:.56;transform:rotate(9deg)}
.hb-doc.d3{left:clamp(20px,11vw,190px);bottom:-2%;width:clamp(96px,10vw,164px);opacity:.4;transform:rotate(6deg)}
@media(max-width:980px){.hb-doc.d3{display:none}}
@media(max-width:820px){.hb-doc{display:none}.hb-aurora{opacity:.38;animation:none}.hb-glow{display:none}}
.paper-tilt{position:relative;perspective:1200px;transform-style:preserve-3d;will-change:transform;transition:transform .28s cubic-bezier(.22,.9,.26,1)}
.fr img[data-par]{will-change:transform}
.hero h1,.hero p,.hero .acts .btn{will-change:transform,opacity}
.rows{display:flex;flex-direction:column;gap:12px;margin:16px 0 36px;overflow:hidden}
.row{display:flex;gap:12px;width:max-content;will-change:transform}
.pill{display:flex;align-items:center;gap:12px;padding:8px 26px 8px 18px;border-radius:999px;background:var(--card);border:1px solid var(--line);font:700 26px var(--head);white-space:nowrap}
.pill b{width:14px;height:14px;border-radius:50%;background:var(--c);flex:none}
.pill small{font:600 13px var(--body);color:var(--mute)}
.fmt-badge{width:34px;height:34px;flex:none;display:block;border-radius:8px}
.rows .fmt-badge{width:24px;height:24px;border-radius:6px}
.rows .pill{gap:10px}
.rows .pill b{width:10px;height:10px}
.dl .fmt-badge{width:26px;height:26px;border-radius:6px}
.fmt-row{display:flex;gap:14px;flex-wrap:wrap;margin:2px 0 10px}
.fmt-row .fi{display:inline-flex;align-items:center;gap:7px;font:600 13px var(--lat);color:var(--mute)}
.fmt-row .fmt-badge{width:28px;height:28px;border-radius:7px}
.stage{height:430vh;position:relative}
.pin{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;justify-content:center;gap:20px;padding:84px 24px 22px;max-width:1120px;margin:0 auto}
.pin h2{font-size:clamp(28px,4vw,44px)}
.steps{display:flex;gap:8px;list-style:none;padding:0;flex-wrap:wrap}
.steps li{padding:6px 18px;border-radius:999px;border:1px solid var(--line);color:var(--mute);font-weight:500;transition:all .35s}
.steps li.on{background:var(--ink);border-color:var(--ink);color:#fff}
.bar{height:3px;background:var(--line);border-radius:3px;overflow:hidden}
.bar i{display:block;height:100%;background:var(--blue);transform-origin:left;transform:scaleX(0)}
.body{display:grid;grid-template-columns:1fr 1fr;gap:32px;align-items:center;min-height:0}
.form{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:24px}
.tabs{position:relative;display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px}
.tabs span{position:relative;z-index:1;padding:4px 16px;border-radius:999px;border:1px solid var(--line);color:var(--mute);background:var(--card);transition:background .3s,color .3s,box-shadow .3s;will-change:transform}
.tabs span.on{background:var(--blue);border-color:var(--blue);color:#fff;box-shadow:0 8px 18px -8px rgba(30,79,224,.55)}
.tabs span.sel-cursor{position:absolute;left:0;top:0;z-index:6;width:24px;height:24px;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none;pointer-events:none;opacity:0;will-change:transform,opacity;filter:drop-shadow(0 4px 7px rgba(14,22,38,.35))}
.sel-cursor svg{display:block;width:100%;height:100%}
.fld{margin-bottom:12px}
.fld small{display:block;color:var(--mute);font-size:14px;line-height:1.5;margin-bottom:2px}
.inp{display:flex;align-items:center;min-height:46px;padding:0 14px;border:1.5px solid var(--line);border-radius:12px;transition:border-color .2s}
.inp.t{border-color:var(--blue)}
.inp.t::after{content:"";width:2px;height:1.2em;margin-left:2px;background:var(--blue);animation:blink 1s steps(1) infinite}
@keyframes blink{50%{opacity:0}}
.dl{margin-top:18px;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.dl .pill{font-size:15px;padding:4px 14px 4px 10px;gap:8px;opacity:0;visibility:hidden;transform:translateY(10px);transition:opacity .4s,transform .4s,visibility .4s;font-family:var(--body);font-weight:600}
.dl .pill b{width:9px;height:9px}
.dl.on .pill{opacity:1;visibility:visible;transform:none}
.dl.on .pill:nth-child(2){transition-delay:.06s}.dl.on .pill:nth-child(3){transition-delay:.12s}.dl.on .pill:nth-child(4){transition-delay:.18s}.dl.on .pill:nth-child(5){transition-delay:.24s}.dl.on .pill:nth-child(6){transition-delay:.3s}
.dl .btn{padding:6px 22px;margin-left:auto;opacity:0;visibility:hidden;transition:opacity .4s,visibility .4s}
.dl.on .btn{opacity:1;visibility:visible}
.paper{position:relative;justify-self:center;height:min(62vh,560px);aspect-ratio:210/297;background:#fff;border:1px solid var(--line);border-radius:6px;box-shadow:0 30px 60px -30px rgba(15,26,21,.35);overflow:hidden}
.pc{container-type:inline-size;position:absolute;inset:0}
.pi{padding:7cqw 8cqw;font-size:4.5cqw;line-height:1.85}
.paper .top{display:flex;justify-content:space-between;color:var(--mute);font-size:3cqw}
.paper h3{text-align:center;font-size:8cqw;margin:6cqw 0 4cqw;opacity:0;visibility:hidden;transform:translateY(2cqw);transition:all .5s}
.paper.go h3{opacity:1;visibility:visible;transform:none}
.v{font-weight:600;border-bottom:1px dotted var(--blue);color:var(--blue)}
.v:empty::before{content:"\00a0\00a0\00a0\00a0\00a0\00a0"}
.wm{position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20viewBox%3D%270%200%20400%20150%27%3E%3Ctext%20x%3D%27200%27%20y%3D%27103%27%20font-family%3D%27sans-serif%27%20font-size%3D%2796%27%20font-weight%3D%27800%27%20fill%3D%27%230B57D0%27%20fill-opacity%3D%270.12%27%20text-anchor%3D%27middle%27%3E%E0%A6%A8%E0%A6%AE%E0%A7%81%E0%A6%A8%E0%A6%BE%3C%2Ftext%3E%3C%2Fsvg%3E") center/82% auto no-repeat;transform:rotate(-24deg) scale(1.15);pointer-events:none}
.qr{position:absolute;left:8cqw;bottom:7cqw;width:16cqw;aspect-ratio:1;background:conic-gradient(var(--ink) 25%,#fff 0 50%,var(--ink) 0 75%,#fff 0) 0 0/4cqw 4cqw;opacity:.14;transition:opacity .5s}
.paper.done .qr{opacity:.85}
.sig{position:absolute;right:9cqw;bottom:10cqw;width:30cqw;border-top:1px solid var(--ink);text-align:center;font-size:2.8cqw;padding-top:1cqw}
.stamp{position:absolute;right:14cqw;bottom:14cqw;width:24cqw;aspect-ratio:1;border:.7cqw solid var(--seal);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4cqw;line-height:1.1;color:var(--seal);font:800 4.2cqw var(--head);box-shadow:inset 0 0 0 1cqw #fff,inset 0 0 0 1.6cqw var(--seal);opacity:0;transform:rotate(-30deg) scale(2.4);transition:all .55s cubic-bezier(.2,1.5,.4,1)}
.stamp svg{width:8.5cqw;height:8.5cqw;flex:none}
.paper.done .stamp{opacity:.92;transform:rotate(-12deg) scale(1)}
.kb{position:relative;margin-top:2px;background:linear-gradient(180deg,#1D2026,#0A0C0F 70%);border:1px solid #000;border-radius:18px;padding:17px 14px 15px;display:grid;gap:6px;opacity:0;pointer-events:none;will-change:transform,opacity;box-shadow:0 24px 44px -16px rgba(5,8,18,.6),0 4px 10px rgba(5,8,18,.35),inset 0 1px 0 rgba(255,255,255,.09),inset 0 -2px 6px rgba(0,0,0,.85)}
.kb::before{content:"";position:absolute;top:6px;right:34px;width:4px;height:4px;border-radius:50%;background:#37D67A;box-shadow:11px 0 0 rgba(255,255,255,.22),22px 0 0 rgba(255,255,255,.22)}
.krow{display:flex;gap:6px;justify-content:center}
.krow.fnrow{margin-bottom:7px}
.key{position:relative;flex:1 1 0;min-width:0;height:42px;display:grid;place-items:center;background:linear-gradient(180deg,#3B3F47 0%,#26292F 52%,#1B1E23 100%);border:1px solid #040508;border-bottom:4px solid #000;border-radius:6px;font-size:13px;font-weight:600;color:#EEF1F6;line-height:1;box-shadow:inset 0 1px 0 rgba(255,255,255,.15),inset 0 -7px 9px rgba(0,0,0,.38),inset 1px 0 0 rgba(255,255,255,.04),0 2px 3px rgba(0,0,0,.6)}
.kb-main{font-size:14px;line-height:1;font-weight:600;transform:translateY(2px)}
.kb-sub{position:absolute;top:3px;left:4px;font:700 7.5px/1 var(--lat);letter-spacing:.02em;color:rgba(255,255,255,.52);text-transform:uppercase}
.key.fn{height:27px;border-bottom-width:3px}
.key.fn .kb-main{font:600 10px/1 var(--lat);color:#B9BECB;transform:none}
.key.grp{margin-left:16px}
.key.mod{overflow:hidden}
.key.mod .kb-main{font:600 10.5px/1 var(--lat);letter-spacing:.05em;color:#C9CEDA;transform:none;white-space:nowrap}
.key.w125{flex-grow:1.25}.key.w15{flex-grow:1.5}.key.w175{flex-grow:1.75}.key.w2{flex-grow:2}.key.w225{flex-grow:2.25}.key.w275{flex-grow:2.75}
.key.hit{background:var(--blue);border-color:#0E2E8C;border-bottom-color:#0A2470;color:#fff;transform:translateY(2px);box-shadow:0 0 0 1px rgba(30,79,224,.9),0 0 14px rgba(30,79,224,.95),0 0 26px rgba(30,79,224,.55),inset 0 1px 0 rgba(255,255,255,.28)}
.key.hit .kb-sub{color:rgba(255,255,255,.88)}
.key.hit .kb-main{color:#fff}
.key.space{flex:6.4 1 0;font-size:11px;letter-spacing:.06em;color:rgba(255,255,255,.6)}
.key.space .kb-main{font-size:11px;transform:none}
.pwrap{position:relative;justify-self:center;display:flex;perspective:1200px}
.paper-dl{position:absolute;left:50%;top:50%;z-index:6;width:104px;height:104px;display:grid;place-items:center;color:var(--blue);background:transparent;border:0;box-shadow:none;padding:0;opacity:0;pointer-events:none;will-change:transform,opacity;filter:drop-shadow(0 16px 22px rgba(30,79,224,.30))}
.paper-dl svg{width:100%;height:100%;display:block;overflow:visible}
.paper-dl-txt{position:absolute;left:50%;top:calc(50% + 70px);z-index:6;width:max-content;max-width:min(600px,calc(100vw - 32px));text-align:center;font:800 clamp(30px,4vw,44px)/1.35 var(--head);color:var(--blue);opacity:0;pointer-events:none;will-change:transform,opacity}
@media(max-width:820px){.kb{padding:12px 8px 10px;gap:4px;border-radius:14px}.kb::before{top:4px;right:22px;width:3px;height:3px;box-shadow:8px 0 0 rgba(255,255,255,.22),16px 0 0 rgba(255,255,255,.22)}.krow{gap:3px}.krow.fnrow{margin-bottom:4px}.key{height:30px;font-size:11px;border-radius:5px;border-bottom-width:3px}.key.fn{height:19px;border-bottom-width:2px}.key.fn .kb-main{font-size:6.5px}.key.grp{margin-left:6px}.key.mod .kb-main{font-size:6.2px;letter-spacing:0}.kb-main{font-size:11.5px}.kb-sub{font-size:6px;top:2px;left:3px}.key.space{height:30px}.paper-dl{width:84px;height:84px}.paper-dl-txt{top:calc(50% + 56px);font-size:25px}}
@media(max-width:820px){.stage{height:380vh}.body{grid-template-columns:1fr;gap:16px}.fields{display:none}.form{order:2;padding:0;border:0;background:none}.tabs{display:flex;flex-wrap:nowrap;gap:5px;margin:0 auto 10px;padding:5px;width:max-content;max-width:100%;background:var(--card);border:1px solid var(--line);border-radius:999px}.tabs span{padding:3px 10px;font-size:13.5px;white-space:nowrap}.tabs span.sel-cursor{width:20px;height:20px;padding:0}.dl{margin:0;min-height:84px;align-content:flex-start}.dl .btn{opacity:0}.dl.on .btn{opacity:1}.steps{flex-wrap:nowrap;gap:6px}.steps li{padding:4px 11px;font-size:14px;white-space:nowrap}.paper{height:min(46vh,420px)}}
.fr{position:relative;overflow:hidden;border-radius:var(--r);background:var(--mint)}
.fr img{position:absolute;left:0;top:0;width:100%;height:100%;object-fit:contain}
.hw{max-width:820px;margin:0 auto 26px;padding:0 20px}
.hi{aspect-ratio:3/2;transform:scale(.85);transform-origin:center top;background:transparent;border-radius:18px}
.hi img{position:absolute;top:0;height:100%}
.hs{height:340vh;position:relative}
.hpin{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;justify-content:center;gap:26px;overflow:hidden}
.htrack{display:flex;gap:28px;align-items:center;width:max-content;padding:70px max(24px,calc((100vw - 1120px)/2)) 0;will-change:transform}
.hp{flex:0 0 auto;width:min(76vw,620px,calc((100vh - 300px)*1.5))}
.hp.intro{width:min(80vw,400px)}
.hp.intro h2{font-size:clamp(34px,5vw,60px);margin-bottom:12px}
.hp.intro p{color:var(--mute)}
.hp .fr{aspect-ratio:3/2}
.hp .fr img{top:0;height:100%;object-fit:contain}
.hp .meta{display:flex;gap:18px;margin-top:16px;align-items:flex-start}
.hp .n{font:800 64px/1 var(--head);color:var(--blue)}
.hp h3{font-size:26px}
.hp p{color:var(--mute);line-height:1.6}
.hbar{height:3px;background:var(--line);margin:0 max(24px,calc((100vw - 1120px)/2));border-radius:3px;overflow:hidden}
.hbar i{display:block;height:100%;background:var(--blue);transform-origin:left;transform:scaleX(0)}
.i{width:26px;height:26px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.cl{display:grid;grid-template-columns:1fr 1.3fr;gap:60px;max-width:1120px;margin:0 auto;padding:130px 24px 40px}
.cl aside>div{position:sticky;top:120px}
.cl h2{font-size:clamp(34px,5vw,60px);margin-bottom:10px}
.cl aside p{color:var(--mute);max-width:22em}
.ver{font:800 clamp(96px,16vw,190px)/1 var(--head);color:var(--blue);letter-spacing:-.02em;margin-bottom:18px;font-variant-numeric:tabular-nums}
.ver small{display:block;font:600 17px var(--body);color:var(--mute);letter-spacing:0;margin-top:6px}
.tl{position:relative;padding-left:76px}
.tl::before,.tl .fl{content:"";position:absolute;left:27px;top:0;bottom:0;width:3px;border-radius:3px;background:var(--line)}
.tl .fl{background:var(--blue);transform-origin:top;transform:scaleY(0)}
.ev{position:relative;padding-bottom:52px}
.ev:last-child{padding-bottom:0}
.ev .ic{position:absolute;left:-76px;top:0;width:58px;height:58px;border-radius:50%;background:var(--card);border:2px solid var(--line);color:var(--mute);display:grid;place-items:center;transition:background .35s,border-color .35s,color .35s,transform .5s cubic-bezier(.2,1.6,.4,1)}
.ev.on .ic{background:var(--blue);border-color:var(--blue);color:#fff;transform:scale(1.1)}
.ev.on .ic::after{content:"";position:absolute;inset:-2px;border-radius:50%;animation:ring .9s ease-out}
@keyframes ring{from{box-shadow:0 0 0 0 rgba(30,79,224,.5)}to{box-shadow:0 0 0 24px rgba(30,79,224,0)}}
.ev .bd{padding-top:6px;opacity:.92;transform:translateX(18px);transition:opacity .5s,transform .5s}
.ev.on .bd{opacity:1;transform:none}
.ev h3{font-size:clamp(22px,2.6vw,28px);display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.ev h3 span{font:600 14px var(--body);padding:0 12px;border-radius:999px;background:var(--mint);color:var(--blue)}
.ev p{color:var(--mute);margin-top:4px;max-width:28em}
@media(max-width:820px){.cl{grid-template-columns:1fr;gap:34px;padding-top:90px}.cl aside>div{position:static}.ver{font-size:96px}}
.feat{display:grid;grid-template-columns:1fr 1.25fr;gap:50px;align-items:center;max-width:1120px;margin:0 auto;padding:120px 24px 20px}
.feat h2{font-size:clamp(34px,5vw,60px);margin-bottom:12px}
.feat p{color:var(--mute);margin-bottom:26px}
.feat .fr{aspect-ratio:3/2}
@media(max-width:820px){.feat{grid-template-columns:1fr;gap:26px;padding-top:90px}}
.about-block{max-width:1120px;margin:0 auto;padding:110px 24px 30px}
.about-block .btn{margin-top:30px}
.about-block .about3{padding:52px 0 0;max-width:none}
.about-block .tag{padding:56px 0 10px}
@media(max-width:820px){.about-block{padding-top:90px}}
.fillsec{max-width:1120px;margin:0 auto;padding:150px 24px 30px}
#fill{font:700 clamp(26px,4.4vw,50px)/1.55 var(--head)}
#fill span{color:#55677F;transition:color .25s}
#fill span.on{color:var(--ink)}
.fillsec .btn{margin-top:32px}
.about3{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;max-width:1120px;margin:0 auto;padding:70px 24px 20px}
.cc .fr{aspect-ratio:3/2}
.cc figcaption{margin-top:12px;font-weight:500;line-height:1.5}
.tag{text-align:center;font:800 clamp(34px,7vw,88px)/1.2 var(--head);padding:70px 20px 10px}
@media(max-width:820px){.about3{grid-template-columns:1fr;gap:36px}.cc .fr{aspect-ratio:3/2}}
.sec{max-width:1120px;margin:0 auto;padding:110px 24px 40px}
.sec>h2{font-size:clamp(32px,5vw,56px);margin-bottom:12px}
.sec>p{color:var(--mute);margin-bottom:40px;max-width:36em}
.grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px}
.c4{grid-column:span 4}.c3{grid-column:span 3}.c2{grid-column:span 2}.c6{grid-column:span 6}
.tool{display:flex;flex-direction:column;justify-content:space-between;gap:30px;min-height:210px;padding:28px;border-radius:var(--r);background:var(--card);border:1px solid var(--line);text-decoration:none;transition:background .3s,border-color .3s}
.tool:hover{background:var(--mint);border-color:var(--mint)}
.tool h3{font-size:26px;margin-bottom:4px}
.tool p{color:var(--mute);font-size:16px;line-height:1.6}
.tool em{font:600 16px var(--body);font-style:normal;align-self:flex-start;padding-bottom:2px}
.tool.d{background:var(--blue);border-color:var(--blue);color:#fff;min-height:260px}
.tool.d p{color:rgba(255,255,255,.8)}.tool.d h3{font-size:clamp(30px,4vw,44px)}
.tool.d:hover{background:var(--blue-d)}
.tool.s{min-height:0;flex-direction:row;align-items:center;justify-content:space-between;padding:22px 28px}
@media(max-width:820px){.c4,.c3,.c2{grid-column:span 6}.tool{min-height:0}}
@media(min-width:821px) and (max-width:1000px){.c2{grid-column:span 3}}
/* why + proof */
.why{display:grid;grid-template-columns:1fr 1.5fr;gap:60px;max-width:1120px;margin:0 auto;padding:110px 24px 60px}
.why aside>div{position:sticky;top:120px}.why aside h2{font-size:clamp(34px,5vw,60px);margin-bottom:22px}.why aside .fr{aspect-ratio:3/2}
.wr{padding:44px 0;border-top:1px solid var(--line);opacity:.92}
.wr h3{font-size:clamp(28px,3.6vw,42px);margin-bottom:8px}
.wr p{color:var(--mute);font-size:19px;max-width:30em}
@media(max-width:820px){.why{grid-template-columns:1fr;gap:20px}.why aside>div{position:static}}
/* pricing */
.pricing{max-width:1120px;margin:0 auto;padding:110px 24px 40px}
.pricing>h2{font-size:clamp(32px,5vw,56px);margin-bottom:12px}
.pricing>p{color:var(--mute);max-width:36em;margin-bottom:8px}
.price-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:36px}
.plan{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:32px 28px;display:flex;flex-direction:column;gap:16px}
.plan.featured{border-color:var(--blue);box-shadow:0 18px 36px -22px rgba(30,79,224,.45)}
.plan h3{font-size:26px;line-height:1.3}
.plan h3 span{font-family:var(--lat);font-size:.92em}
.plan .price{font:800 clamp(38px,4.2vw,52px)/1.1 var(--head);color:var(--blue);letter-spacing:-.01em}
.plan .price small{font:700 18px var(--body);color:var(--mute)}
.plan .plan-note{color:var(--mute);font-size:16px;line-height:1.65;border:1.5px dashed var(--line);border-radius:14px;padding:12px 14px;background:var(--paper)}
.plan .btn{margin-top:auto;width:100%;text-align:center}
@media(max-width:820px){.pricing{padding:90px 16px 30px}.price-grid{grid-template-columns:1fr;gap:14px}.plan{padding:26px 22px}.plan .price{font-size:40px}}
.proof{max-width:1120px;margin:0 auto;padding:80px 24px 40px}
.proof>h2{font-size:clamp(32px,5vw,56px);margin-bottom:12px}
.proof>p{color:var(--mute);max-width:38em;margin-bottom:30px}
.pgrid{display:grid;grid-template-columns:1.1fr 1fr;gap:22px}
@media(max-width:820px){.pgrid{grid-template-columns:1fr}}
.pcard{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:28px}
.pcard h3{font-size:24px;margin-bottom:14px}
.pcard a{color:var(--blue);font-weight:600;overflow-wrap:anywhere}
.pcard li{margin-bottom:10px}
.pcard ul{list-style:none;padding:0}
.todo{border:1.5px dashed var(--blue);background:var(--mint);border-radius:16px;padding:18px;margin-top:16px}
.todo b{color:var(--blue)}
.samples{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px}
.samples figure .fr{aspect-ratio:3/2}
.samples figcaption{font-size:14px;color:var(--mute);margin-top:8px;font-weight:600}
.tst{margin-top:38px}
.tst h3{font-size:26px;margin-bottom:10px}
.tnote{display:inline-block;background:var(--mint);color:var(--blue-d);border:1.5px dashed var(--blue);border-radius:12px;padding:8px 16px;font-weight:600;font-size:15.5px;margin-bottom:20px}
.tgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
.tcard{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:22px;display:flex;flex-direction:column;gap:14px}
.tcard blockquote{font-size:17px;line-height:1.65}
.tmeta{display:flex;align-items:center;gap:10px}
.trole{font-weight:700;color:var(--blue);font-size:15px}
.tbadge{margin-left:auto;background:var(--blue);color:#fff;font-weight:600;font-size:13px;line-height:1.4;padding:3px 12px;border-radius:999px;flex:none}
@media(max-width:820px){.tgrid{grid-template-columns:1fr}.tcard blockquote{font-size:16px}}
.join{margin:20px 16px;border-radius:36px;background:var(--blue);color:#fff;padding:clamp(34px,7vw,90px);display:grid;grid-template-columns:1.4fr 1fr;gap:40px;align-items:end;max-width:1120px;margin-inline:auto}
.join h2{font-size:clamp(34px,5vw,60px);margin-bottom:14px}
.join p{color:rgba(255,255,255,.85);max-width:30em;margin-bottom:28px}
.join .acts{display:flex;flex-wrap:wrap;gap:12px}
.join aside{display:flex;flex-direction:column;gap:18px}.join .fr{aspect-ratio:3/2;background:transparent;border-radius:18px}
.join ul{list-style:none;padding:0;display:flex;flex-wrap:wrap;gap:10px}
.join li{padding:6px 18px;border-radius:999px;background:rgba(255,255,255,.14);font-weight:500}
@media(max-width:820px){.join{grid-template-columns:1fr;margin-inline:12px}}
footer{max-width:1120px;margin:0 auto;padding:80px 24px 40px;display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr 1fr;gap:30px;font-size:16px}
footer h4,footer .ftr-h{font:700 17px var(--head);margin-bottom:10px}
footer ul{list-style:none;padding:0}
footer li a,footer li{color:var(--mute);text-decoration:none;line-height:2}
footer li a:hover{color:var(--ink)}
footer li a{display:inline-flex;min-height:32px;align-items:center}
footer .brand p{color:var(--mute);max-width:24em;margin-top:8px}
.contact-list{list-style:none;padding:0}
.contact-list li{color:var(--mute);line-height:1.9}
.contact-list li a{color:var(--mute);text-decoration:none;display:inline-flex;min-height:32px;align-items:center;overflow-wrap:anywhere}
.contact-list li a:hover{color:var(--ink)}
.contact-list .addr{line-height:1.6;padding-top:2px}
.contact-list .addr span{display:block;font-family:var(--lat);font-size:13.5px;color:var(--mute)}
.socials{display:flex;gap:10px;margin-top:14px;flex-wrap:wrap}
.soc{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;min-height:44px;border-radius:50%;background:#fff;border:1px solid var(--line);color:var(--ink);text-decoration:none;transition:background .2s,border-color .2s,color .2s,transform .2s}
.soc:hover{background:var(--blue);border-color:var(--blue);color:#fff;transform:translateY(-2px)}
.soc svg{width:20px;height:20px;fill:currentColor;display:block;flex:none}
.copy{grid-column:1/-1;border-top:1px solid var(--line);padding-top:20px;color:var(--mute);font-size:15px}
@media(max-width:820px){footer{grid-template-columns:1fr 1fr}.brand{grid-column:1/-1}}
.pin h2,.steps,.bar,.form{will-change:opacity,transform}
@media(max-width:820px){body{font-size:15.5px;line-height:1.65}.badge{font-size:13.5px;padding:6px 12px}.hero{padding:118px 16px 40px}.hero p{font-size:16px;line-height:1.6}.hero .note{font-size:14px;line-height:1.6}.btn{font-size:15px;padding:10px 20px}.pill{font-size:19px;padding:6px 18px 6px 12px;gap:8px}.rows .fmt-badge{width:20px;height:20px;border-radius:5px}.rows .pill{gap:8px}.rows .pill b{width:8px;height:8px}.pin{padding:74px 16px 16px;gap:14px}.pin h2{font-size:26px}.sec>h2,.courses>h2,.proof>h2{font-size:29px}.cl h2,.feat h2,.why aside h2,.join h2,.hp.intro h2{font-size:29px}.hp h3{font-size:22px}.hp .n{font-size:48px}.tool h3{font-size:21px}.tool p{font-size:15px}.tool.d h3{font-size:27px}.crow h3{font-size:23px}.crow p,.feat p,.sec>p,.proof>p{font-size:15.5px}.wr h3{font-size:23px}.wr p{font-size:16px}.ev h3{font-size:20px}.ev p{font-size:15.5px}#fill{font-size:23px;line-height:1.5}.tag{font-size:30px;padding:50px 16px 8px}.ver{font-size:72px}footer{font-size:14.5px;padding:60px 16px 32px}.join{padding:28px 20px}.join p{font-size:15.5px}.disamb p{font-size:14.5px}.pcard h3{font-size:21px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.sel-cursor{display:none!important}.tabs span{transition:none}.kb{display:none}.stage{height:auto}.pin{position:static;height:auto;padding-top:40px}.hs{height:auto}.hpin{position:static;height:auto;padding:60px 0}.htrack{overflow-x:auto;width:auto;padding-top:0;max-width:100vw}.wr{opacity:1}.inp.t::after{animation:none}.ev .bd{opacity:1;transform:none}.ev .ic{background:var(--blue);border-color:var(--blue);color:#fff}.tl .fl{transform:none}#fill span{opacity:1}.hi{transform:none}.nav{transition:none}.hb-aurora{animation:none}.hb-glow{display:none}.paper-tilt{transition:none}.term .cur{animation:none;opacity:1}}

html{scroll-padding-top:108px}
.home-v2 .bdris-head{position:fixed;top:14px;left:50%;transform:translateX(-50%);width:min(1200px,calc(100% - 24px));background:linear-gradient(135deg,rgba(7,36,99,.88),rgba(11,87,208,.72) 48%,rgba(45,130,240,.78));-webkit-backdrop-filter:blur(28px) saturate(190%);backdrop-filter:blur(28px) saturate(190%);border:1px solid rgba(255,255,255,.24);border-radius:24px;box-shadow:0 24px 60px -24px rgba(6,28,84,.6),0 8px 24px rgba(6,28,84,.2),inset 0 1px 0 rgba(255,255,255,.4),inset 0 -1px 0 rgba(0,0,0,.12);z-index:120;transition:translate .38s cubic-bezier(.22,.9,.26,1),box-shadow .3s,background .3s}
.home-v2 .bdris-head.s{background:linear-gradient(135deg,rgba(6,31,88,.92),rgba(10,77,190,.82) 48%,rgba(38,118,230,.86));box-shadow:0 28px 70px -24px rgba(4,20,62,.68),0 10px 28px rgba(4,20,62,.24),inset 0 1px 0 rgba(255,255,255,.45)}
.home-v2 .bdris-head.hide{translate:0 calc(-100% - 28px)}
@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){.home-v2 .bdris-head{background:linear-gradient(135deg,#072463,#0b57d0 48%,#2d82f0)}.home-v2 .bdris-head.s{background:linear-gradient(135deg,#061f58,#0a4dbe 48%,#2676e6)}}
.home-v2 .bdris-head .wrap{width:100%}
.home-v2 .bdris-head .head-inner{min-height:68px;padding:0 12px;gap:18px}
.home-v2 .bdris-head .brand{padding:5px 12px 5px 5px;border-radius:15px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);box-shadow:inset 0 1px 0 rgba(255,255,255,.24);min-width:0}
.home-v2 .bdris-head .brand img{height:32px;padding:3px 5px;background:#fff;border-radius:9px;box-shadow:0 4px 10px rgba(4,18,54,.26)}
.home-v2 .bdris-head .brand-copy strong{color:#fff;font-size:13.5px;letter-spacing:.1px;text-shadow:0 1px 2px rgba(2,12,35,.28)}
.home-v2 .bdris-head .brand-copy small{color:rgba(255,255,255,.66)}
.home-v2 .bdris-head .main-nav{gap:2px;font-size:12.5px}
.home-v2 .bdris-head .main-nav a{color:rgba(255,255,255,.84);padding:9px 10px;border-radius:11px;transition:background .2s,color .2s,box-shadow .2s}
.home-v2 .bdris-head .main-nav a:hover,.home-v2 .bdris-head .main-nav a.active{background:rgba(255,255,255,.15);color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.2)}
.home-v2 .bdris-head .main-nav-more>summary{color:rgba(255,255,255,.84);padding:9px 10px;border-radius:11px;transition:background .2s,color .2s}
.home-v2 .bdris-head .main-nav-more>summary:hover{background:rgba(255,255,255,.15);color:#fff}
.home-v2 .bdris-head .main-nav-more-menu{background:#fff;border:1px solid rgba(255,255,255,.72);border-radius:14px;box-shadow:0 22px 48px -20px rgba(3,15,45,.55);padding:8px}
.home-v2 .bdris-head .main-nav-more-menu a{color:#223a63;font-weight:600;padding:9px 10px;border-radius:9px}
.home-v2 .bdris-head .main-nav-more-menu a:hover{background:#eef4ff;color:#0b57d0}
.home-v2 .bdris-head .head-actions{gap:8px;margin-left:auto}
.home-v2 .bdris-head .main-nav,.home-v2 .bdris-head .nav-toggle{display:none!important}
.home-v2 .bdris-head .icon-btn{width:40px;height:40px;padding:0;border-radius:12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.17);color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.2);align-items:center;justify-content:center;cursor:pointer;transition:background .2s,color .2s}
.home-v2 .bdris-head .icon-btn:hover{background:rgba(255,255,255,.18);color:#fff;border-color:rgba(255,255,255,.26)}
.home-v2 .bdris-head .theme-toggle{display:none}
.home-v2 .bdris-head .nav-toggle-close{display:none}
.home-v2 .bdris-head .nav-toggle[aria-expanded="true"] .nav-toggle-open{display:none}
.home-v2 .bdris-head .nav-toggle[aria-expanded="true"] .nav-toggle-close{display:block}
.home-v2 .bdris-head .brand-copy strong{display:none}
.home-v2 .bdris-head .login-pill{background:rgba(255,255,255,.94);color:#0b3fae;border:1px solid rgba(255,255,255,.68);box-shadow:0 12px 26px -12px rgba(3,15,45,.6),inset 0 1px 0 #fff;transition:background .2s,color .2s,transform .2s}
.home-v2 .bdris-head .login-pill:hover{background:#fff;color:#083ea9;transform:translateY(-1px)}
.home-v2 .bdris-head .bdris-balance{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.22);color:#fff}
.home-v2 .bdris-head .bdris-admin{color:rgba(255,255,255,.84)}
.home-v2 .bdris-head .bdris-admin:hover{color:#fff}
@media(max-width:1120px){
.home-v2 .bdris-head .main-nav{top:calc(100% + 6px);inset-inline:0;padding:10px 10px 12px;background:linear-gradient(180deg,#0a2a70,#061e52);-webkit-backdrop-filter:blur(30px) saturate(180%);backdrop-filter:blur(30px) saturate(180%);border:1px solid rgba(255,255,255,.22);border-radius:18px;box-shadow:0 26px 50px -20px rgba(3,15,45,.62),inset 0 1px 0 rgba(255,255,255,.2);max-height:calc(100vh - 110px);overflow-y:auto}
.home-v2 .bdris-head .main-nav a{padding:12px 12px;border-radius:11px}
.home-v2 .bdris-head .main-nav a:hover,.home-v2 .bdris-head .main-nav a.active{background:rgba(255,255,255,.15)}
.home-v2 .bdris-head .main-nav-more>summary{padding:12px;color:rgba(255,255,255,.84)}
.home-v2 .bdris-head .main-nav-more-menu{border:0;border-inline-start:2px solid rgba(255,255,255,.2);background:transparent;box-shadow:none;padding:2px 0 4px 14px}
.home-v2 .bdris-head .main-nav-more-menu a{color:rgba(255,255,255,.8);padding:9px 10px;border-radius:9px}
.home-v2 .bdris-head .main-nav-more-menu a:hover{background:rgba(255,255,255,.12);color:#fff}
}
@media(max-width:640px){
.home-v2 .bdris-head .brand-copy{display:none}
.home-v2 .bdris-head{top:8px;width:calc(100% - 16px);border-radius:20px}
.home-v2 .bdris-head .head-inner{min-height:60px;padding:0 9px;gap:8px}
.home-v2 .bdris-head .brand{padding:4px 9px 4px 4px;border-radius:13px}
.home-v2 .bdris-head .brand img{height:28px;padding:2px 4px;border-radius:8px}
.home-v2 .bdris-head .brand-copy strong{font-size:12.5px}
.home-v2 .bdris-head .login-pill{padding:9px 12px;font-size:12px}
.home-v2 .bdris-head .icon-btn{width:38px;height:38px;border-radius:11px}
}
</style>
<?php $__themeCss = __DIR__ . '/src/assets/css/public-theme.css'; if (is_file($__themeCss)) { echo '<style>/* public-theme.css inlined for the homepage (Round 2 PageSpeed) */', file_get_contents($__themeCss), '</style>'; } else { echo '<link rel="stylesheet" href="/src/assets/css/public-theme.css?v=3">'; } ?>
<style>
/* Round 2 contrast pass (light theme only; dark theme untouched). public-theme styles most homepage
   muted text through var(--pub-muted) (#66758C = 4.36:1 on the page background), which the Round 1
   --mute override never reached; redefining both tokens here (after public-theme in the cascade)
   darkens every muted text on the page to #4A5A74 (6.33-6.99:1 on paper/white/mint/surface-alt). */
html:not([data-theme="dark"]) body.home-v2{--mute:#4A5A74;--pub-muted:#4A5A74}
/* public-theme's .home-v2 .tabs span rule also recoloured the ACTIVE tab's text to muted grey on the
   blue pill (1.36:1); restore white text (6.39:1) for the active tab and step pills. */
html:not([data-theme="dark"]) body.home-v2 .tabs span.on{color:#fff}
</style>
</head>
<body class="home-v2">
<a class="skip" href="#tools">মূল কন্টেন্টে যান</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="i-sp" viewBox="0 0 24 24"><path d="M11 3l1.9 5.1L18 10l-5.1 1.9L11 17l-1.9-5.1L4 10l5.1-1.9z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></symbol><symbol id="i-qr" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M17 20h4M20 17v.01"/></symbol><symbol id="i-sh" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2.2 2.2L15.5 10"/></symbol><symbol id="i-dl" viewBox="0 0 24 24"><path d="M12 3v12M7 10.5l5 5 5-5M4 20h16"/></symbol><symbol id="i-ln" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></symbol><symbol id="i-fl" viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></symbol></svg>

<?php repdoc_render_tool_header('home', 'ডকুমেন্ট টেমপ্লেট ও ফরম', (int) $__homeBalance, $__homeLoggedIn && is_admin()); ?>

<main id="top">
<section class="hero">
  <div class="hero-bg" id="heroBg" aria-hidden="true">
    <span class="hb-aurora a1"></span>
    <span class="hb-aurora a2"></span>
    <span class="hb-glow"></span>
    <span class="hb-doc d1" data-depth="1" data-rot="-11"><i class="hb-line m"></i><i class="hb-line"></i><i class="hb-line s"></i><i class="hb-line xs"></i><span class="hb-seal"></span><span class="hb-qr"></span></span>
    <span class="hb-doc d2" data-depth="1.7" data-rot="9"><i class="hb-line s"></i><i class="hb-line"></i><i class="hb-line m"></i><i class="hb-line"></i><i class="hb-line xs"></i><span class="hb-seal"></span><span class="hb-qr"></span></span>
    <span class="hb-doc d3" data-depth=".6" data-rot="6"><i class="hb-line xs"></i><i class="hb-line m"></i><i class="hb-line s"></i><span class="hb-seal"></span></span>
  </div>
  <div class="badge"><i aria-hidden="true"></i>টেমপ্লেট ডাউনলোড সবার জন্য ফ্রি — জেনারেটর স্বল্পমূল্যের সাবস্ক্রিপশনে</div>
  <h1 class="term" aria-label="ফরম পূরণ করুন। ডকুমেন্ট নিন।"><span class="l"><i><span class="tp" aria-hidden="true">&gt;</span><span>ফরম পূরণ করুন। ডকুমেন্ট নিন।</span><span class="cur" aria-hidden="true"></span></i></span></h1>
  <p>প্রত্যয়ন, সনদ, সিভি, চুক্তিপত্র ও অফিস ফরম — তথ্য দিলেই তৈরি। অপারেটরদের জন্য, ঘষামাজা ছাড়াই।</p>
  <p class="note"><strong>ব্রাউজ ও টেমপ্লেট ডাউনলোড সম্পূর্ণ ফ্রি — অ্যাকাউন্ট লাগে না।</strong> ডকুমেন্ট তৈরির জেনারেটর নামমাত্র সাবস্ক্রিপশনে: মাসিক মাত্র ৩০০৳, ৬ মাস ৭০০৳, ১ বছর ১০০০৳।</p>
  <div class="acts">
    <a class="btn p" href="/Entrepreneur/apply/">অপারেটর হিসেবে আবেদন করুন</a>
    <a class="btn o" href="#tools">সব টুলস দেখুন</a>
  </div>
  <?php
  require_once __DIR__ . '/src/blog.php';
  blog_ensure_tables();
  $__blogFeat = blog_featured_post();
  if ($__blogFeat):
  ?>
  <style>
  .hero-blog{display:flex;align-items:center;gap:14px;max-width:640px;margin:26px auto 0;text-align:left;background:linear-gradient(120deg,rgba(27,110,243,.16),rgba(11,176,123,.14));border:1px solid rgba(126,231,135,.35);border-radius:16px;padding:14px 18px;text-decoration:none;color:#F2F7FF;transition:transform .2s,box-shadow .2s}
  .hero-blog:hover{transform:translateY(-2px);box-shadow:0 18px 40px -18px rgba(7,18,40,.8)}
  .hero-blog .hb-badge{background:#0BB07B;color:#fff;font-weight:700;font-size:12.5px;padding:4px 11px;border-radius:999px;white-space:nowrap}
  .hero-blog .hb-txt{flex:1;min-width:0}
  .hero-blog .hb-txt small{display:block;color:#9FB2D4;font-size:13px}
  .hero-blog .hb-txt b{display:block;font-size:16.5px;line-height:1.45;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .hero-blog .hb-arrow{font-weight:700;color:#2BD98F;white-space:nowrap}
  @media(max-width:820px){.hero-blog .hb-txt b{white-space:normal}}
  </style>
  <a class="hero-blog" href="/blogs/<?= e((string) $__blogFeat['slug']) ?>/">
    <span class="hb-badge">নতুন ব্লগ</span>
    <span class="hb-txt"><small>Repdoc ব্লগ — গাইড, টিপস ও আপডেট</small><b><?= e((string) $__blogFeat['title']) ?></b></span>
    <span class="hb-arrow">পড়ুন →</span>
  </a>
  <?php endif; ?>
</section>

<div class="hw" id="hw"><div class="fr hi" id="hi"><img src="/src/assets/image/repdocv2/hero.webp" srcset="/src/assets/image/repdocv2/hero-640.webp 640w, /src/assets/image/repdocv2/hero-800.webp 800w, /src/assets/image/repdocv2/hero.webp 1280w" sizes="(max-width:820px) 100vw, 1120px" width="1280" height="853" alt="Repdoc — ডকুমেন্ট টেমপ্লেট ও ফরম তৈরি ও ডাউনলোডের হিরো ইলাস্ট্রেশন" fetchpriority="high"></div></div>

<div class="rows" aria-hidden="true" id="rows"><div class="row" data-dir="1"></div><div class="row" data-dir="-1"></div></div>

<section class="stage" id="how" aria-labelledby="how-h">
  <div class="pin">
    <h2 id="how-h">কীভাবে কাজ করে</h2>
    <ol class="steps" id="steps"><li class="on">১. টুল বেছে নিন</li><li>২. তথ্য দিন</li><li>৩. ডাউনলোড করুন</li></ol>
    <div class="bar" aria-hidden="true"><i id="prog"></i></div>
    <div class="body" aria-hidden="true">
      <div class="form">
        <div class="tabs" id="tabs"><span>প্রত্যয়ন</span><span>সনদ</span><span>সিভি</span><span>চুক্তিপত্র</span><span class="sel-cursor" id="selCursor" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M5 2.5 L20.5 13.2 L13.4 14.6 L16.2 21.6 L13.3 23 L10.5 16 L6.2 20.4 Z" fill="#fff" stroke="#0E1626" stroke-width="1.6" stroke-linejoin="round"/></svg></span></div>
        <div class="fields">
          <div class="fld"><small>নাম</small><div class="inp" data-i="0"><span></span></div></div>
          <div class="fld"><small>পিতার নাম</small><div class="inp" data-i="1"><span></span></div></div>
          <div class="fld"><small>গ্রাম</small><div class="inp" data-i="2"><span></span></div></div>
          <div class="fld"><small>জেলা</small><div class="inp" data-i="3"><span></span></div></div>
        </div>
        <div class="kb" id="kb" aria-hidden="true"></div>
        <div class="dl" id="dl">
          <span class="pill" title="Word"><svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#2B579A"/><text x="24" y="35" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">W</text></svg>Word</span>
          <span class="pill" title="PDF"><svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#D93025"/><text x="24" y="31" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="#FFFFFF">PDF</text></svg>PDF</span>
          <span class="pill" title="Excel"><svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#1D6F42"/><text x="24" y="35" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">X</text></svg>Excel</span>
          <span class="pill" title="PSD — Photoshop সোর্স ফাইল"><svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#001E36"/><text x="24" y="34" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#31A8FF">Ps</text></svg>PSD <small>Photoshop সোর্স ফাইল</small></span>
          <span class="pill" title="Adobe Illustrator (Ai)"><svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#330000"/><text x="24" y="34" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#FF9A00">Ai</text></svg>Adobe Illustrator (Ai)</span>
          <span class="pill" title="PLP"><svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#211A3F"/><text x="24" y="31" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="16" font-weight="700" fill="#7B61FF">PLP</text></svg>PLP</span>
          <span class="btn p">ডাউনলোড</span>
        </div>
      </div>
      <div class="pwrap"><div class="paper-tilt" id="paperTilt"><div class="paper" id="paper"><div class="pc"><div class="wm" aria-hidden="true"></div>
        <div class="pi"><div class="top"><span>Repdoc নমুনা ফরম</span><span>তারিখ: ১৮/১১/২০২৬</span></div>
        <h3>প্রত্যয়ন পত্র</h3>
        <p>এই মর্মে প্রত্যয়ন করা যাচ্ছে যে, <span class="v" data-i="0"></span>, পিতা <span class="v" data-i="1"></span>, গ্রাম <span class="v" data-i="2"></span>, জেলা <span class="v" data-i="3"></span>-এর একজন স্থায়ী বাসিন্দা।</p></div>
        <div class="qr"></div><div class="sig">স্বাক্ষর</div><div class="stamp"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4.5 12.5l5 5L19.5 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg><span>অনুমোদিত</span></div></div>
      </div></div><div class="paper-dl" id="paperDl" aria-hidden="true"><svg viewBox="0 0 96 96" focusable="false"><g fill="none" stroke="currentColor" stroke-linecap="round"><path d="M18 6v20" stroke-width="6" opacity=".38"/><path d="M32 2v22" stroke-width="6" opacity=".62"/><path d="M64 2v22" stroke-width="6" opacity=".62"/><path d="M78 6v20" stroke-width="6" opacity=".38"/></g><path d="M39 16h18v30h16L48 82 23 46h16z" fill="currentColor"/><path d="M55 40 42 60h8l-4 14L62 52h-9l6-12z" fill="#fff"/><path d="M14 90h68" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" opacity=".28"/></svg></div><div class="paper-dl-txt" id="paperDlTxt" aria-hidden="true">চলুন জেনে নেই বিস্তারিত।</div></div>
    </div>
  </div>
</section>

<section class="hs" id="hs" aria-label="তিন ধাপে কাজ">
  <div class="hpin"><div class="htrack" id="htrack">
      <div class="hp intro"><h2>তিন ধাপে কাজ শেষ</h2><p>ফোন বা ল্যাপটপ — যেটাতেই কাজ করুন, ধাপ একই।</p></div>
      <article class="hp"><div class="fr"><img src="/src/assets/image/repdocv2/how-step-1.webp" srcset="/src/assets/image/repdocv2/how-step-1-800.webp 800w, /src/assets/image/repdocv2/how-step-1.webp 1280w" sizes="(max-width:820px) 76vw, 620px" width="1280" height="853" alt="ফোন থেকে ডকুমেন্ট টেমপ্লেট বেছে নিচ্ছেন একজন অপারেটর" loading="lazy"></div><div class="meta"><span class="n">১</span><div><h3>টুল বেছে নিন</h3><p>দরকারি ডকুমেন্টস টুল খুলুন।</p></div></div></article>
      <article class="hp"><div class="fr"><img src="/src/assets/image/repdocv2/how-step-2.webp" srcset="/src/assets/image/repdocv2/how-step-2-800.webp 800w, /src/assets/image/repdocv2/how-step-2.webp 1280w" sizes="(max-width:820px) 76vw, 620px" width="1280" height="853" alt="ফরমে তথ্য পূরণ ও যাচাইয়ের ধাপ" loading="lazy"></div><div class="meta"><span class="n">২</span><div><h3>তথ্য দিন</h3><p>ফরমে আপনার তথ্য পূরণ করুন।</p></div></div></article>
      <article class="hp"><div class="fr"><img src="/src/assets/image/repdocv2/how-step-3.webp" srcset="/src/assets/image/repdocv2/how-step-3-800.webp 800w, /src/assets/image/repdocv2/how-step-3.webp 1280w" sizes="(max-width:820px) 76vw, 620px" width="1280" height="853" alt="প্রিন্টার ও ল্যাপটপে Word ও PDF ডকুমেন্ট তৈরি" loading="lazy"></div><div class="meta"><span class="n">৩</span><div><h3>ডাউনলোড করুন</h3><p>Word ও PDF আকারে ফাইল নিন — প্রিন্ট বা ডাউনলোড করুন।</p></div></div></article>
    </div><div class="hbar" aria-hidden="true"><i id="hbar"></i></div></div>
</section>

<section class="about-block" id="about" aria-labelledby="fill" style="overflow-x:clip">
  <h2 id="fill">এক ছাদের নিচে সকল দরকারি টুলস এবং রিসোর্স সরবরাহই আমাদের উদ্দেশ্য।</h2>
  <a class="btn o" href="/about">আমাদের সম্পর্কে আরও জানুন</a>
  <div class="about3" id="collage">
    <figure class="cc"><div class="fr"><img src="/src/assets/image/repdocv2/about-1.webp" srcset="/src/assets/image/repdocv2/about-1-800.webp 800w, /src/assets/image/repdocv2/about-1.webp 1280w" sizes="(max-width:820px) 100vw, 360px" width="1280" height="853" alt="এলোমেলো কাগজের স্তূপের পাশে গোছানো ডিজিটাল ডকুমেন্ট" loading="lazy"></div><figcaption>বারবার ফাইল হারানোর ভয় নেই।</figcaption></figure>
    <figure class="cc"><div class="fr"><img src="/src/assets/image/repdocv2/about-2.webp" srcset="/src/assets/image/repdocv2/about-2-800.webp 800w, /src/assets/image/repdocv2/about-2.webp 1280w" sizes="(max-width:820px) 100vw, 360px" width="1280" height="853" alt="ডকুমেন্ট তৈরির ধাপগুলো একসঙ্গে চলছে এমন একটি কাজের দৃশ্য" loading="lazy"></div><figcaption>নির্ভুল ও দ্রুত সেবা প্রদানের নিশ্চয়তা।</figcaption></figure>
    <figure class="cc"><div class="fr"><img src="/src/assets/image/repdocv2/about-3.webp" srcset="/src/assets/image/repdocv2/about-3-800.webp 800w, /src/assets/image/repdocv2/about-3.webp 1280w" sizes="(max-width:820px) 100vw, 360px" width="1280" height="853" alt="Repdoc থেকে প্রত্যয়ন, সনদ ও ফরম Word ও PDF আকারে বের হচ্ছে" loading="lazy"></div><figcaption>নানা ফরম্যাটের ফাইল — Word, Excel, PSD ও Adobe Illustrator (Ai)।</figcaption></figure>
  </div>
  <p class="tag">সহজ, দ্রুত, নির্ভরযোগ্য।</p>
</section>

<section class="cl" id="changelog" aria-labelledby="cl-h">
  <aside><div><div class="ver" id="ver" aria-hidden="true">২.০</div><h2 id="cl-h">চেঞ্জলগ</h2><p>Repdoc-এর দ্বিতীয় সংস্করণে কী কী নতুন, এক নজরে।</p></div></aside>
  <div class="tl" id="tl"><i class="fl" id="fl" aria-hidden="true"></i>
    <article class="ev"><div class="ic"><svg class="i" aria-hidden="true"><use href="#i-sp"/></svg></div><div class="bd"><h3>নতুন ডিজাইন<span>নতুন</span></h3><p>নীল থিম, স্ক্রলের সাথে চলা অ্যানিমেশন ও আরও গোছানো হোমপেইজ।</p></div></article>
    <article class="ev"><div class="ic"><svg class="i" aria-hidden="true"><use href="#i-qr"/></svg></div><div class="bd"><h3>QR কোডসহ প্রত্যয়ন<span>উন্নত</span></h3><p>জনপ্রিয় সব প্রত্যয়ন প্রিন্ট বা PDF আকারে, QR কোডসহ।</p></div></article>
    <article class="ev"><div class="ic"><svg class="i" aria-hidden="true"><use href="#i-sh"/></svg></div><div class="bd"><h3>সনদ যাচাই<span>নতুন</span></h3><p>সনদের সত্যতা যাচাই পেইজ থেকেই দেখে নেওয়া যায়।</p></div></article>
    <article class="ev"><div class="ic"><svg class="i" aria-hidden="true"><use href="#i-fl"/></svg></div><div class="bd"><h3>সব ফরম্যাটে টেমপ্লেট<span>উন্নত</span></h3><p>PDF, Word, Excel, PSD — Photoshop সোর্স ফাইল, Adobe Illustrator (Ai) ও PLP — এক অ্যাকাউন্টেই সব।</p></div></article>
    <article class="ev"><div class="ic"><svg class="i" aria-hidden="true"><use href="#i-dl"/></svg></div><div class="bd"><h3>সফটওয়্যার ডাউনলোড<span>নতুন</span></h3><p>Windows, Android, macOS ও Linux-এর সফটওয়্যার, লগ ইন ছাড়াই।</p></div></article>
    <article class="ev"><div class="ic"><svg class="i" aria-hidden="true"><use href="#i-ln"/></svg></div><div class="bd"><h3>গুরুত্বপূর্ণ লিংক<span>নতুন</span></h3><p>দরকারি ওয়েবসাইট ও সেবার লিংক এক জায়গায়।</p></div></article>
  </div>
</section>

<section class="feat" id="featured"><div><h2>জনপ্রিয় টুলস</h2><p>টেমপ্লেট ও ফরম — Word ও PDF আকারে। ব্রাউজ ও টেমপ্লেট ডাউনলোড সবার জন্য ফ্রি; ডকুমেন্ট তৈরি সাবস্ক্রিপশনে।</p><a class="btn p" href="/showcase/">খুলুন</a></div><div class="fr"><img src="/src/assets/image/repdocv2/featured.webp" srcset="/src/assets/image/repdocv2/featured-800.webp 800w, /src/assets/image/repdocv2/featured.webp 1280w" sizes="(max-width:820px) 100vw, 660px" width="1280" height="853" data-par alt="Repdoc-এর জনপ্রিয় ডকুমেন্ট টুলস — প্রত্যয়ন, সনদ, CV ও অফিস ফরম" loading="lazy"></div></section>

<section class="sec" id="tools"><h2>সকল টুলস</h2><p>দরকারি ডকুমেন্ট, ফরম ও সফটওয়্যার — এক জায়গায়।</p>
  <div class="grid">
    <a class="tool d c4" href="/showcase/"><div><h3>টেমপ্লেট শোকেস</h3><p>সব টেমপ্লেট ও ফরম একসাথে দেখুন এবং Word বা PDF-এ নিন।</p></div><em>সব টেমপ্লেট দেখুন →</em></a>
    <a class="tool c2" href="/genaretor/cvmaker/"><div><h3>সিভি মেকার</h3><p>টেমপ্লেট বেছে সিভি বানিয়ে ডাউনলোড করুন।</p></div><em>সিভি বানান →</em></a>
    <a class="tool c2" href="/genaretor/prottoyon/"><div><h3>অনলাইন প্রত্যয়ন</h3><p>জনপ্রিয় সব প্রত্যয়ন, প্রিন্ট বা PDF, QR কোডসহ।</p></div><em>প্রত্যয়ন তৈরি করুন →</em></a>
    <a class="tool c2" href="/genaretor/certificate/"><div><h3>সনদ টেমপ্লেট</h3><p>প্রত্যয়নপত্রসহ সব ধরনের সনদের টেমপ্লেট — তথ্য দিলেই ড্রাফট তৈরি।</p></div><em>সনদ টেমপ্লেট দেখুন →</em></a>
    <a class="tool c2" href="/offlinefiles/"><div><h3>PSD / Adobe Illustrator (Ai) / PLP</h3><div class="fmt-row" aria-hidden="true"><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#001E36"/><text x="24" y="34" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#31A8FF">Ps</text></svg>PSD</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#330000"/><text x="24" y="34" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#FF9A00">Ai</text></svg>Ai</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#211A3F"/><text x="24" y="31" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="16" font-weight="700" fill="#7B61FF">PLP</text></svg>PLP</span></div><p>প্রিন্ট-রেডি ডিজাইন ফাইল ডাউনলোড করুন। PSD — Photoshop সোর্স ফাইল।</p></div><em>ডিজাইন ফাইল ডাউনলোড করুন →</em></a>
    <a class="tool c3" href="/officefiles/"><div><h3>Word / Excel টেমপ্লেট</h3><div class="fmt-row" aria-hidden="true"><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#2B579A"/><text x="24" y="35" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">W</text></svg>Word</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#1D6F42"/><text x="24" y="35" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">X</text></svg>Excel</span><span class="fi"><svg class="fmt-badge" viewBox="0 0 48 48" focusable="false"><rect width="48" height="48" rx="10" fill="#D93025"/><text x="24" y="31" text-anchor="middle" font-family="'Sora',Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="#FFFFFF">PDF</text></svg>PDF</span></div><p>অফিসের দৈনন্দিন কাজের ফাইল, এডিট করে ব্যবহারের জন্য তৈরি।</p></div><em>ফাইল ডাউনলোড করুন →</em></a>
    <a class="tool c3" href="/software/"><div><h3>সফটওয়্যার ডাউনলোড</h3><p>Windows, Android, macOS ও Linux — লগ ইন ছাড়াই।</p></div><em>সফটওয়্যার ডাউনলোড করুন →</em></a>
    <a class="tool s c6" href="/importantlinks/"><div><h3>গুরুত্বপূর্ণ লিংক</h3><p>দরকারি ওয়েবসাইট ও সেবার লিংক এক জায়গায়।</p></div><em>লিংক তালিকা দেখুন →</em></a>
    <a class="tool s c6" href="/sonod/"><div><h3>সনদ গাইড</h3><p>নাগরিক সনদ, ওয়ারিশ সনদ, চারিত্রিক সনদ, জাতীয়তা সনদসহ — কোন সনদে কী কাগজ লাগে, কোথায় আবেদন করবেন, ধাপে ধাপে বাংলা গাইড।</p></div><em>সনদ গাইড পড়ুন →</em></a>
  </div>
</section>

<section class="sec" id="pdf-tools"><h2>Pdf Tools</h2><p>PDF নিয়ে প্রতিদিনের কাজের ১৫টি ফ্রি অনলাইন টুল — লগইন ছাড়াই, ফাইল সার্ভারে জমা থাকে না।</p>
<style>
.pdf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;margin-top:14px}
.pdf-card{display:flex;flex-direction:column;gap:3px;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:14px;text-decoration:none;color:inherit}
.pdf-card:hover{border-color:var(--blue)}
.pdf-card b{font-size:16px}
.pdf-card span{color:var(--mute);font-size:13.5px;line-height:1.5}
.pdf-card em{font-style:normal;color:var(--blue);font-weight:600;font-size:13.5px;margin-top:6px}
.pdf-hub{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;background:var(--ink);color:#fff;border-radius:16px;padding:16px;margin-bottom:10px;text-decoration:none}
.pdf-hub b{font-size:18px}.pdf-hub span{color:#B9C8E8;font-size:14px}
.pdf-hub em{font-style:normal;background:var(--blue);color:#fff;padding:9px 18px;border-radius:999px;font-weight:600}
</style>
  <a class="pdf-hub" href="/pdf-tools/"><div><b>সব Pdf Tools এক জায়গায়</b><br><span>মার্জ, স্প্লিট, কমপ্রেস, কনভার্ট, ওয়াটারমার্ক, পাসওয়ার্ড — সম্পূর্ণ ফ্রি</span></div><em>হাব খুলুন →</em></a>
  <div class="pdf-grid">
    <a class="pdf-card" href="/pdf-tools/merge/"><b>PDF মার্জ</b><span>একাধিক PDF এক ফাইলে জোড়া দিন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/split/"><b>PDF স্প্লিট</b><span>পৃষ্ঠা অনুযায়ী ভাগ করুন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/extract-pages/"><b>পৃষ্ঠা বের করুন</b><span>শুধু দরকারি পৃষ্ঠা নিন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/remove-pages/"><b>পৃষ্ঠা মুছুন</b><span>অদরকারি পৃষ্ঠা বাদ দিন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/organize/"><b>পৃষ্ঠা সাজান</b><span>নিজের ক্রমে পৃষ্ঠা সাজান</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/compress/"><b>PDF কমপ্রেস</b><span>PDF-এর সাইজ কমান</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/repair/"><b>PDF রিপেয়ার</b><span>নষ্ট PDF সারিয়ে নিন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/pdf-to-jpg/"><b>PDF থেকে JPG</b><span>পৃষ্ঠা ছবি হিসেবে নিন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/jpg-to-pdf/"><b>JPG থেকে PDF</b><span>ছবি দিয়ে PDF বানান</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/rotate/"><b>PDF রোটেট</b><span>উল্টো পৃষ্ঠা সোজা করুন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/watermark/"><b>ওয়াটারমার্ক</b><span>পৃষ্ঠায় নামের স্ট্যাম্প</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/page-numbers/"><b>পৃষ্ঠা নম্বর</b><span>প্রতি পৃষ্ঠায় নম্বর বসান</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/crop/"><b>PDF ক্রপ</b><span>অতিরিক্ত মার্জিন কাটুন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/unlock/"><b>PDF আনলক</b><span>জানা পাসওয়ার্ড তুলুন</span><em>খুলুন →</em></a>
    <a class="pdf-card" href="/pdf-tools/protect/"><b>PDF প্রোটেক্ট</b><span>PDF-তে পাসওয়ার্ড বসান</span><em>খুলুন →</em></a>
  </div>
</section>

<section class="sec" id="temp-mail"><h2>Temp Mail</h2><p>সাইনআপ আর OTP-র জন্য ফ্রি টেম্পরারি ইমেইল — নিজের পছন্দের নামে ডিসপোজেবল অ্যাড্রেস বানান, আসল ইমেইল ঠিকানা গোপন রাখুন। লগইন লাগবে না।</p>
  <a class="pdf-hub" href="/temp-mail/"><div><b>টেম্পরারি ইনবক্স খুলুন</b><br><span>কাস্টম নামে অ্যাড্রেস · অটো-রিফ্রেশ ইনবক্স · OTP কোড আলাদা করে দেখায়</span></div><em>ইনবক্স খুলুন →</em></a>
</section>

<?php [$__blogLatest] = blog_posts_query(1, 3); if ($__blogLatest): ?>
<section class="sec" id="blog"><h2>ব্লগ থেকে</h2><p>অপারেটরদের জন্য ধাপে ধাপে গাইড, রোজকার কাজের টিপস আর Repdoc-এর নতুন ফিচারের আপডেট — Repdoc ব্লগে।</p>
<style>
.blog-band{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:14px}
.blog-band a{background:#fff;border:1px solid #E2E9F5;border-radius:16px;overflow:hidden;text-decoration:none;color:#0E1626;transition:transform .2s,box-shadow .2s;display:block}
.blog-band a:hover{transform:translateY(-4px);box-shadow:0 16px 32px rgba(11,20,36,.13)}
.blog-band .bb-img{display:block;aspect-ratio:16/9;overflow:hidden}
.blog-band .bb-img img{width:100%;height:100%;object-fit:cover;object-position:center;display:block}
.blog-band .bb-t{display:block;padding:14px 16px}
.blog-band .bb-t small{color:#1E4FE0;font-weight:600}
.blog-band .bb-t b{display:block;margin-top:4px;line-height:1.5}
@media(max-width:820px){.blog-band{grid-template-columns:1fr}}
</style>
  <div class="blog-band">
    <?php foreach ($__blogLatest as $__bp): ?>
    <a href="/blogs/<?= e((string) $__bp['slug']) ?>/"><span class="bb-img"><img src="/<?= e((string) $__bp['cover_image']) ?>" alt="<?= e((string) $__bp['cover_alt']) ?>" width="1280" height="720" loading="lazy"></span><span class="bb-t"><small><?= e((string) ($__bp['cat_name'] ?? 'ব্লগ')) ?></small><b><?= e((string) $__bp['title']) ?></b></span></a>
    <?php endforeach; ?>
  </div>
  <a class="pdf-hub" href="/blogs/"><div><b>সব ব্লগ পোস্ট পড়ুন</b><br><span>টুল গাইড · টিপস ও টিউটোরিয়াল · ইউনিয়ন পরিষদ · আপডেট</span></div><em>ব্লগ খুলুন →</em></a>
</section>
<?php endif; ?>

<?php if (!str_contains((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 'RepdocAndroid')): ?>
<section class="sec" id="app-download"><h2>Android অ্যাপ</h2><p>Repdoc-এর অফিসিয়াল Android অ্যাপ — সব টুল, টেমপ্লেট ডাউনলোড আর প্রিন্ট এখন মোবাইল অ্যাপে। সম্পূর্ণ ফ্রি, মাত্র ২.৮ MB।</p>
<style>
.app-band{display:flex;flex-wrap:wrap;align-items:center;gap:16px;background:var(--ink);color:#fff;border-radius:16px;padding:18px;margin-top:14px}
.app-band img{width:72px;height:72px;border-radius:18px;flex:0 0 auto}
.app-band .app-band-copy{flex:1 1 260px}
.app-band b{font-size:18px}
.app-band span{color:#B9C8E8;font-size:14px;line-height:1.5}
.app-band .app-band-btns{display:flex;flex-wrap:wrap;gap:10px}
.app-band a{text-decoration:none;font-weight:600;padding:10px 20px;border-radius:999px}
.app-band a.app-dl{background:#0E9F6E;color:#fff}
.app-band a.app-more{background:transparent;color:#fff;border:1px solid #B9C8E8}
</style>
  <div class="app-band">
    <img src="/app/icon.png" alt="Repdoc অ্যাপ আইকন" width="72" height="72" loading="lazy">
    <div class="app-band-copy"><b>Repdoc অ্যাপ ডাউনলোড করুন</b><br><span>ভার্সন ১.১.০ · Android ৭.০ বা তার উপরে চলবে · লগইন করলেই টুলস ড্যাশবোর্ড</span></div>
    <div class="app-band-btns">
      <a class="app-dl" href="/app/repdoc.apk" download="Repdoc.apk">APK ডাউনলোড</a>
      <a class="app-more" href="/app/">বিস্তারিত ও ইনস্টল নির্দেশনা →</a>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="why" id="why"><aside><div><h2>কেন Repdoc</h2><div class="fr"><img src="/src/assets/image/repdocv2/why.webp" srcset="/src/assets/image/repdocv2/why-800.webp 800w, /src/assets/image/repdocv2/why.webp 1280w" sizes="(max-width:820px) 100vw, 430px" width="1280" height="853" data-par alt="PDF, Word, Excel, PSD, Adobe Illustrator (Ai) ও PLP ফরম্যাট এবং Repdoc-এর মোবাইল ও ডেস্কটপ ইন্টারফেস" loading="lazy"></div></div></aside>
  <div>
    <div class="wr"><h3>সব ফরম্যাট এক জায়গায়</h3><p>PDF, Word, Excel, PSD — Photoshop সোর্স ফাইল, Adobe Illustrator (Ai), PLP — রেডি-টু-ইউজ থেকে প্রিন্ট-রেডি, সব টেমপ্লেট।</p></div>
    <div class="wr"><h3>এক অ্যাকাউন্টেই সব</h3><p>একটি অনুমোদিত লগইনে সব টুল, সব টেমপ্লেট, সব ফরম্যাট খোলা।</p></div>
    <div class="wr"><h3>যেকোনো ডিভাইসে</h3><p>ফোন, ট্যাবলেট ও ডেস্কটপ — যেখান থেকে খুশি কাজ করুন।</p></div>
  </div>
</section>

<!-- TODO: Add confirmed plan details / features for each subscription tier when supplied by owner. Do not invent billing period or features. -->
<section class="pricing" id="pricing" aria-labelledby="pricing-h">
  <h2 id="pricing-h">সাবস্ক্রিপশন</h2>
  <p>টেমপ্লেট ডাউনলোড সবসময় ফ্রি। জেনারেটরের জন্য নামমাত্র সাবস্ক্রিপশন — মেয়াদজুড়ে সব জেনারেটর আনলিমিটেড, আর টেমপ্লেট ডাউনলোডেও বিজ্ঞাপন দেখতে হয় না।</p>
  <div class="price-grid">
    <article class="plan">
      <h3><span>মাসিক</span></h3>
      <div class="price">৩০০৳</div>
      <p class="plan-note">১ মাস — সব জেনারেটর আনলিমিটেড</p>
      <a class="btn p" href="/public/subscribe/">সাবস্ক্রিপশন কিনুন</a>
    </article>
    <article class="plan">
      <h3><span>৬ মাস</span></h3>
      <div class="price">৭০০৳</div>
      <p class="plan-note">মাসপ্রতি মাত্র ≈ ১১৭৳</p>
      <a class="btn p" href="/public/subscribe/">সাবস্ক্রিপশন কিনুন</a>
    </article>
    <article class="plan featured">
      <h3><span>১ বছর</span></h3>
      <div class="price">১০০০৳</div>
      <p class="plan-note">মাসপ্রতি মাত্র ≈ ৮৩৳ — সেরা অফার</p>
      <a class="btn p" href="/public/subscribe/">সাবস্ক্রিপশন কিনুন</a>
    </article>
  </div>
</section>

<section class="join"><div><h2>সারা দেশ থেকেই আবেদন চলছে</h2><p>কম্পিউটার অপারেটর বা অফিস হিসেবে আবেদন করুন। দ্রুত অনুমোদনের জন্য প্রতিষ্ঠানের প্রমাণক যুক্ত করুন — অনুমোদনের পর সব টুল ব্যবহার করতে পারবেন।</p><div class="acts"><a class="btn w" href="/Entrepreneur/apply/">অপারেটর হিসেবে আবেদন করুন</a><a class="btn ow" href="<?= e($__homeAccountUrl) ?>"><?= $__homeLoggedIn ? 'ড্যাশবোর্ড' : 'প্রবেশ করুন' ?></a></div></div>
<aside><div class="fr"><img src="/src/assets/image/repdocv2/join.webp" srcset="/src/assets/image/repdocv2/join-800.webp 800w, /src/assets/image/repdocv2/join.webp 1280w" sizes="(max-width:820px) 100vw, 400px" width="1280" height="853" data-par alt="ল্যাপটপে ডকুমেন্ট তৈরি করছেন একজন অপারেটর — চারপাশে আবেদনপত্র, সার্টিফিকেট ও টেমপ্লেট" loading="lazy" style="position:absolute;top:0;height:100%"></div><ul><li>রেডি টেমপ্লেট</li><li>নিরাপদ লগইন</li><li>সব ডিভাইসে</li><li>দ্রুত ডাউনলোড</li></ul></aside></section>
</main>

<footer id="contact">
  <div class="brand"><a class="logo" href="#top"><img class="logo-img" src="/public/icon-192.webp" alt="Repdoc লোগো" width="192" height="192">Repdoc V2</a><p>ডকুমেন্ট টেমপ্লেট ও ফরম — Word, Excel, PDF, PSD, Adobe Illustrator (Ai), PLP আকারে। এক অনুমোদিত অ্যাকাউন্টেই সব টুল।</p><p style="margin-top:10px">বগুড়া, বাংলাদেশ<br><span style="font-family:var(--lat);font-size:14px">Bogura, Bangladesh</span></p></div>
  <div><p class="ftr-h">সেবাসমূহ</p><ul><li><a href="/showcase/">টেমপ্লেট শোকেস</a></li><li><a href="/blogs/">ব্লগ — গাইড ও টিপস</a></li><li><a href="/genaretor/cvmaker/">সিভি মেকার</a></li><li><a href="/software/">সফটওয়্যার ডাউনলোড</a></li><li><a href="/verify/">সনদ যাচাই</a></li></ul></div>
  <div><p class="ftr-h">সনদ গাইড</p><ul><li><a href="/sonod/">সব সনদের গাইড</a></li><li><a href="/sonod/nagorik-sonod/">নাগরিক সনদ</a></li><li><a href="/sonod/warish-sonod/">ওয়ারিশ সনদ</a></li><li><a href="/sonod/charitrik-sonod/">চারিত্রিক সনদ</a></li><li><a href="/sonod/jatiyota-sonod/">জাতীয়তা সনদ</a></li><li><a href="/sonod/income-sonod/">আয় সনদ</a></li><li><a href="/sonod/paribarik-sonod/">পারিবারিক সনদ</a></li><li><a href="/sonod/sthayi-basinda-sonod/">স্থায়ী বাসিন্দা সনদ</a></li><li><a href="/sonod/bhumihin-sonod/">ভূমিহীন সনদ</a></li><li><a href="/sonod/protibondhi-sonod/">প্রতিবন্ধী সনদ</a></li><li><a href="/sonod/mrityu-pratyayon/">মৃত্যু প্রত্যয়ন</a></li><li><a href="/sonod/trade-license/">ট্রেড লাইসেন্স</a></li><li><a href="/sonod/sonod-verification/">সনদ যাচাই গাইড</a></li></ul></div>
  <div><p class="ftr-h">সহায়তা</p><ul><li><a href="#how">কীভাবে কাজ করে</a></li><li><a href="/privacy/">গোপনীয়তা নীতি</a></li><li><a href="/about/">আমাদের সম্পর্কে</a></li></ul></div>
  <div><p class="ftr-h">যোগাযোগ</p><ul class="contact-list"><li><a class="js-mail" href="#" data-u="support" data-d="repdoc.xyz">support [at] repdoc.xyz</a></li><li><a href="tel:+8801456151169">+880 145-6151169</a></li><li class="addr">বগুড়া, বাংলাদেশ<span>Bogura, Bangladesh</span></li></ul><div class="socials" aria-label="সোশ্যাল মিডিয়া"><a class="soc" href="https://t.me/Repdocbdofficial" rel="noopener" aria-label="Telegram — Repdocbdofficial" title="Telegram"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21.88 4.02l-2.82 13.3c-.21.93-.77 1.16-1.56.72l-4.32-3.18-2.08 2c-.23.23-.42.42-.87.42l.31-4.44 8.08-7.3c.35-.31-.08-.49-.55-.17L6.7 13.36 2.4 12.02c-.94-.29-.96-.94.2-1.39l16.83-6.49c.78-.29 1.46.18 1.45 1.88z"/></svg></a><a class="soc" href="https://www.facebook.com/Repdocbdofficial" rel="noopener" aria-label="Facebook — Repdocbdofficial" title="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.6 21.9v-7.2h2.42l.36-2.8H13.6V10.1c0-.81.23-1.36 1.39-1.36h1.49V6.23c-.26-.03-1.14-.11-2.17-.11-2.15 0-3.62 1.31-3.62 3.72v2.06H8.27v2.8h2.42v7.2a12 12 0 0 0 2.91 0z"/></svg></a><a class="soc" href="https://github.com/Repdoc-BD" rel="noopener" aria-label="GitHub — Repdoc-BD" title="GitHub"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 1.695.57.42 1.605.42 1.305 2.22 0 1.605-.015 2.895-.015.58 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></svg></a></div></div>
  <div class="copy">© ২০২৬ Repdoc। স্বতন্ত্র টুলস সাইট — সরকারি পোর্টাল নয়।</div>
</footer>

<script>
(function(){
var $=function(s,r){return (r||document).querySelector(s)}, $$=function(s,r){return Array.prototype.slice.call((r||document).querySelectorAll(s))};
var clamp=function(v,a,b){a=a===undefined?0:a;b=b===undefined?1:b;return Math.min(b,Math.max(a,v))};
var reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var fine=!reduce&&window.matchMedia('(hover:hover) and (pointer:fine)').matches;
var pmx=0,pmy=0,tmx=0,tmy=0;
/* format marquee rows */
var BADGE={
ps:'<svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#001E36"/><text x="24" y="34" text-anchor="middle" font-family="\'Sora\',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#31A8FF">Ps</text></svg>',
ai:'<svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#330000"/><text x="24" y="34" text-anchor="middle" font-family="\'Sora\',Arial,Helvetica,sans-serif" font-size="25" font-weight="700" fill="#FF9A00">Ai</text></svg>',
plp:'<svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#211A3F"/><text x="24" y="31" text-anchor="middle" font-family="\'Sora\',Arial,Helvetica,sans-serif" font-size="16" font-weight="700" fill="#7B61FF">PLP</text></svg>',
word:'<svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#2B579A"/><text x="24" y="35" text-anchor="middle" font-family="\'Sora\',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">W</text></svg>',
excel:'<svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#1D6F42"/><text x="24" y="35" text-anchor="middle" font-family="\'Sora\',Arial,Helvetica,sans-serif" font-size="27" font-weight="700" fill="#FFFFFF">X</text></svg>',
pdf:'<svg class="fmt-badge" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect width="48" height="48" rx="10" fill="#D93025"/><text x="24" y="31" text-anchor="middle" font-family="\'Sora\',Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="#FFFFFF">PDF</text></svg>'};
var fm=[['Word','word'],['Excel','excel'],['PDF','pdf'],['PSD — Photoshop সোর্স ফাইল','ps'],['Adobe Illustrator (Ai)','ai'],['PLP','plp']];
var rows=$$('.row');
rows.forEach(function(r){r.innerHTML=Array(4).fill(fm.map(function(x){var mark=BADGE[x[1]]||('<b style="--c:'+x[1]+'"></b>');return '<span class="pill">'+mark+x[0]+'</span>'}).join('')).join('')});
/* typing demo */
function seg(t){if(window.Intl&&Intl.Segmenter){try{return Array.from(new Intl.Segmenter('bn',{granularity:'grapheme'}).segment(t),function(s){return s.segment})}catch(e){}}return Array.from(t)}
var F=[['মো. রাকিব হাসান',.30,.42],['মো. আব্দুল করিম',.42,.54],['রামপুর',.54,.62],['নেত্রকোনা',.62,.70]].map(function(x){return{g:seg(x[0]),a:x[1],b:x[2]}});
var inp=$$('.inp'),vals=$$('.v'),steps=$$('#steps li'),tabs=$$('#tabs > span:not(.sel-cursor)'),selCursor=$('#selCursor');
/* tab geometry is measured once (and re-measured on resize/font load) so render() never reads layout right after writing classes/styles - that read-after-write was the forced-reflow source */
var tabGeo=null;
function measureTabs(){tabGeo=tabs.map(function(t){return{l:t.offsetLeft,w:t.offsetWidth,tp:t.offsetTop,h:t.offsetHeight}})}
var paper=$('#paper'),dl=$('#dl'),prog=$('#prog'),stage=$('#how'),paperDl=$('#paperDl'),paperDlTxt=$('#paperDlTxt'),howH=$('#how-h'),stepsEl=$('#steps'),barEl=$('.bar'),formEl=$('.form');
/* on-screen keyboard: keys built once, presses driven purely by scroll progress in render() */
var kb=$('#kb'),keyEls=[],lastHit=-1;
/* Bijoy unshifted layout — source: published Bijoy unshifted layout chart. Each entry: [Bengali primary legend, Latin physical key] */
/* desktop-keyboard build: function row (Esc, F1-F12) on top, wide Tab / Caps Lock / Shift / Enter / Backspace modifiers and a full Ctrl/Win/Alt bottom row, all around the unchanged Bijoy letter keys. Every key joins keyEls, so the scroll-driven key-lighting sync works exactly as before. */
var LET=[[['','`'],['১','1'],['২','2'],['৩','3'],['৪','4'],['৫','5'],['৬','6'],['৭','7'],['৮','8'],['৯','9'],['০','0'],['-','-'],['=','=']],[['ঙ','Q'],['য','W'],['ড','E'],['প','R'],['ট','T'],['চ','Y'],['জ','U'],['হ','I'],['গ','O'],['ড়','P'],['[','['],[']',']'],['ঃ','\\']],[['ৃ','A'],['ু','S'],['ি','D'],['া','F'],['্','G'],['ব','H'],['ক','J'],['ত','K'],['দ','L'],[';',';'],["'","'"]],[['্র','Z'],['ো','X'],['ে','C'],['র','V'],['ন','B'],['স','N'],['ম','M'],[',',','],['.','.'],['/','/']]];
function mkKey(main,sub,cls){var k=document.createElement('span');k.className='key'+(cls?' '+cls:'');var m=document.createElement('span');m.className='kb-main';m.textContent=main;k.appendChild(m);if(sub){var s=document.createElement('span');s.className='kb-sub';s.textContent=sub;k.appendChild(s)}keyEls.push(k);return k}
function mkRow(cls){var r=document.createElement('div');r.className='krow'+(cls?' '+cls:'');kb.appendChild(r);return r}
(function(){var fr=mkRow('fnrow');fr.appendChild(mkKey('Esc','','fn'));['F1','F2','F3','F4','F5','F6','F7','F8','F9','F10','F11','F12'].forEach(function(f,ix){fr.appendChild(mkKey(f,'','fn'+((ix===4||ix===8)?' grp':'')))});LET.forEach(function(row,ri){var r=mkRow();if(ri===1)r.appendChild(mkKey('Tab','','mod w15'));if(ri===2)r.appendChild(mkKey('Caps Lock','','mod w175'));if(ri===3)r.appendChild(mkKey('Shift','','mod w225'));row.forEach(function(pair){r.appendChild(mkKey(pair[0],pair[1],''))});if(ri===0)r.appendChild(mkKey('Backspace','','mod w2'));if(ri===2)r.appendChild(mkKey('Enter','','mod w225'));if(ri===3)r.appendChild(mkKey('Shift','','mod w275'))});var br=mkRow();br.appendChild(mkKey('Ctrl','','mod w125'));br.appendChild(mkKey('Win','','mod w125'));br.appendChild(mkKey('Alt','','mod w125'));br.appendChild(mkKey('স্পেস','','space'));br.appendChild(mkKey('Alt','','mod w125'));br.appendChild(mkKey('Fn','','mod w125'));br.appendChild(mkKey('Ctrl','','mod w125'))})();
/* grapheme -> key lookup, built from the legends actually printed on the keys (unshifted Bijoy), never from key order. A typed grapheme lights its own key when a legend matches it exactly; otherwise the first code point of the grapheme that has a key — its base character — so conjuncts and vowel-sign clusters (মো, রা, ব্দু, ত্র…) light their base key. Independent vowels, which are the shift layer in Bijoy, fall back to the physical key of their vowel sign (আ->া, ই->ি, উ->ু, এ->ে, ও->ো). A grapheme with no mappable character at all (e.g. ল, which has no unshifted key on this keyboard) lights nothing. Space lights the spacebar. */
var keyByLegend={},spaceIx=-1;
keyEls.forEach(function(k,ix){var m=k.querySelector('.kb-main');if(m){var t=m.textContent;if(t&&!(t in keyByLegend))keyByLegend[t]=ix}if(k.classList.contains('space'))spaceIx=ix});
var VSIGN={'আ':'া','ই':'ি','ঈ':'ি','উ':'ু','ঊ':'ু','এ':'ে','ঐ':'ে','ও':'ো','ঔ':'ো'};
function keyFor(g){if(!g)return -1;if(g===' ')return spaceIx;if(g in keyByLegend)return keyByLegend[g];var cps=Array.from(g);for(var i=0;i<cps.length;i++){var c=cps[i];if(c in keyByLegend)return keyByLegend[c];var v=VSIGN[c];if(v&&(v in keyByLegend))return keyByLegend[v]}return -1}
function render(p){var s=p<.3?0:p<.7?1:2;steps.forEach(function(li,i){li.classList.toggle('on',i===s)});
/* tool selection — phase 1 only (p 0-.30, step 1 active): the four tabs highlight in sequence, driven purely by scroll progress (no timers). A cursor glides to each tab and presses it; the sequence settles on প্রত্যয়ন (tab 0), matching the document filled next. Scrolling back reverses it. */
var SEQ=[0,1,2,3,0];
if(reduce){tabs.forEach(function(t,i){t.classList.toggle('on',i===0);t.style.transform=''});if(selCursor)selCursor.style.opacity='0'}
else{var q=clamp(p/.30),sf=q*5,slot=Math.min(4,Math.floor(sf)),sl=q>=1?1:(sf-slot),act=SEQ[slot],prev=slot===0?SEQ[0]:SEQ[slot-1];var press=(sl>.68&&sl<1)?Math.sin((sl-.68)/.32*Math.PI):0;tabs.forEach(function(t,i){t.classList.toggle('on',i===act);t.style.transform=(i===act&&press>0)?('scale('+(1-.07*press).toFixed(3)+')'):''});if(selCursor&&tabs[prev]&&tabs[act]){var g=clamp(sl/.35),ge=g*g*(3-2*g);if(!tabGeo)measureTabs();var pg=tabGeo[prev],ag=tabGeo[act];var px=pg.l+pg.w/2,cx=ag.l+ag.w/2,py=pg.tp+pg.h,cy=ag.tp+ag.h;var x=px+(cx-px)*ge,y=py+(cy-py)*ge-Math.sin(ge*Math.PI)*5+press*3;var co=clamp(p/.02)*(1-clamp((p-.275)/.025));selCursor.style.opacity=co.toFixed(3);selCursor.style.transform='translate3d('+(x-3).toFixed(1)+'px,'+(y-6).toFixed(1)+'px,0) scale('+(1-.16*press).toFixed(3)+')'}else if(selCursor){selCursor.style.opacity='0'}}
paper.classList.toggle('go',p>.12);var pressing=false,curG=null;F.forEach(function(f,i){var k=clamp((p-f.a)/(f.b-f.a));var n=Math.round(f.g.length*k);if(k>0&&k<1){pressing=true;if(n>0)curG=f.g[n-1]}var txt=f.g.slice(0,n).join('');if(inp[i])inp[i].firstElementChild.textContent=txt;vals[i].textContent=txt;if(inp[i])inp[i].classList.toggle('t',k>0&&k<1)});
/* keyboard: visible only while typing; the lit key is the Bijoy key of the grapheme being typed at this same p (keyFor above) — it follows the text being typed, never the order of keys on the keyboard */
var kbO=reduce?0:clamp((p-.27)/.03)*(1-clamp((p-.695)/.025));kb.style.opacity=kbO.toFixed(3);kb.style.transform='translate3d(0,'+((1-kbO)*8).toFixed(1)+'px,0)';var hit=pressing?keyFor(curG):-1;if(hit!==lastHit){if(lastHit>=0&&keyEls[lastHit])keyEls[lastHit].classList.remove('hit');if(hit>=0)keyEls[hit].classList.add('hit');lastHit=hit}
dl.classList.toggle('on',p>.76);paper.classList.toggle('done',p>=.7);prog.style.transform='scaleX('+p+')';
/* download: paper blends gradually into a super-fast download icon (blend p .84-.90). Descent is DEEPER and LONGER: position window p .85-1.00 with smoothstep easing (gentle at both ends, no plunge) and travel extended to 50vh (46vh on narrow screens), so the icon stays visible further down, gliding toward the bottom edge. Its fade is a slow blend-out spread across p .89-1.00 smoothstep — gradual while it is still visible and descending — reaching exactly 0% at p=1.00, the exact moment the stage unpins, so there is no dead scroll range and never an empty blank pinned frame after the icon leaves: the next section follows immediately. Below the icon, the text "চলুন জেনে নেই বিস্তারিত।" sits centered under it (left 50%, translateX(-50%), anchored 70px below the icon's center on desktop / 56px on mobile) at heading size (800 clamp(30px,4vw,44px) desktop, 25px mobile): it fades in p .855-.905 and RISES on the same descent easing (from +16vh to -14vh relative to its below-icon anchor) while the icon goes down and fades as it descends toward/past the text's area — both driven purely by scroll progress p, fully reversible. */
if(reduce){paper.style.transform='';paper.style.opacity='';paperDl.style.opacity='1';paperDl.style.transform='translate(-50%,-50%) scale(1)';if(paperDlTxt){paperDlTxt.style.opacity='1';paperDlTxt.style.transform='translate3d(-50%,-50%,0)'}[howH,stepsEl,barEl,formEl].forEach(function(el){if(el){el.style.opacity='';el.style.transform='';el.style.pointerEvents=''}})}
else{var m=clamp((p-.84)/.06),ms=m*m*(3-2*m),d=clamp((p-.85)/.15),de=d*d*(3-2*d),fo=clamp((p-.89)/.11),fe=fo*fo*(3-2*fo),dlTravel=window.innerWidth<820?46:50;if(ms>0){paper.style.transform='scale('+(1-.55*ms).toFixed(3)+') rotate('+(-2*ms).toFixed(2)+'deg)';paper.style.opacity=(1-ms).toFixed(3)}else{paper.style.transform='';paper.style.opacity=''}paperDl.style.opacity=(ms*(1-fe)).toFixed(3);paperDl.style.transform='translate(-50%,calc(-50% + '+(de*dlTravel).toFixed(1)+'vh)) scale('+(.7+.3*ms).toFixed(3)+')';if(paperDlTxt){var ti=clamp((p-.855)/.05),tie=ti*ti*(3-2*ti),ty=16-30*de;paperDlTxt.style.opacity=tie.toFixed(3);paperDlTxt.style.transform='translate3d(-50%,calc(-50% '+(ty>=0?'+ ':'- ')+Math.abs(ty).toFixed(1)+'vh),0)'}
/* final-phase clearing, top to bottom, scroll-driven + reversible: heading first, then step indicators, then progress bar, then the whole form (tabs/fields/keyboard/format pills). Paper already blends out .84-.90 above. All gone by p .93, leaving only the download icon as the last element. Windows: heading .76-.84, steps .79-.87, bar .82-.90, form .85-.93. */
[[howH,.76,.84],[stepsEl,.79,.87],[barEl,.82,.90],[formEl,.85,.93]].forEach(function(pair){var el=pair[0];if(!el)return;var t=clamp((p-pair[1])/(pair[2]-pair[1]));if(t<=0){el.style.opacity='';el.style.transform='';el.style.pointerEvents=''}else{var e=t*t*(3-2*t);el.style.opacity=(1-e).toFixed(3);el.style.transform='translate3d(0,'+(-14*e).toFixed(1)+'px,0)';el.style.pointerEvents=t>=1?'none':''}})}}
var wr=$$('.wr');var fill=$('#fill');fill.innerHTML=fill.textContent.trim().split(/\s+/).map(function(w){return '<span>'+w+'</span>'}).join(' ');var fw=$$('#fill span');if(reduce)fw.forEach(function(x){x.classList.add('on')});
var hw=$('#hw'),hi=$('#hi'),par=$$('[data-par]'),hs=$('#hs'),htrack=$('#htrack'),hbar=$('#hbar'),col=$('#collage'),cards=$$('.cc');
/* hero image lock: #hi's transform is a pure function of scrollY, so it is only recomputed when scrollY actually changes (resize resets the lock below). Without this, the post-load fonts.ready update() re-measured #hw after the webfont swap and nudged the scale (e.g. .983 -> .984) seconds after first paint — a transform-only change (CLS stays 0) that still re-fired Largest Contentful Paint and pinned LCP at the font-swap moment (~2.7s) even though the image itself had loaded in ~60ms. Frozen while idle, the hero paints at its final size in the first frame. */
var hiLockY=null;
var CC=[[-260,70,-8],[0,-90,5],[260,100,9]];
/* mobile scatter offsets for the same About cards when stacked: sideways shift kept to 14px (inside the 24px page padding even once rotation widens the bounding box), scatter carried mainly by vertical offset + rotation so no card overflows or leaves the viewport sideways */
var MCC=[[-14,64,-4],[14,88,3.5],[-14,72,-3.5]];
/* untransformed document top of an element (offset chain ignores transforms, so a card's own scatter transform cannot feed back into its scroll progress) */
var docTop=function(el){var t=0;while(el){t+=el.offsetTop;el=el.offsetParent}return t};
var tl=$('#tl'),fl=$('#fl'),evs=$$('.ev'),ver=$('#ver');
var bn=function(t){return t.replace(/\d/g,function(d){return '০১২৩৪৫৬৭৮৯'[+d]})};
if(reduce)evs.forEach(function(e){e.classList.add('on')});
var hero=$('.hero'),h1=$('.hero h1'),hp=$('.hero p'),hb=$$('.hero .acts .btn'),badgeEl=$('.hero .badge');
var heroBg=$('#heroBg'),glowEl=$('.hb-glow'),hbDocs=$$('.hb-doc'),paperTilt=$('#paperTilt'),hpCards=$$('.hp');
function rowsW(){return rows.map(function(r){return r.scrollWidth/4})}var W=rowsW();
var tick=false;
var navEl=$('.bdris-head'),lastY=window.scrollY,navHidden=false;
function update(){tick=false;if(fine){var ddx=Math.abs(tmx-pmx),ddy=Math.abs(tmy-pmy);pmx+=(tmx-pmx)*.14;pmy+=(tmy-pmy)*.14;if(ddx>.001||ddy>.001)req()}var y=window.scrollY,vh=window.innerHeight;navEl.classList.toggle('s',y>20);
/* auto-hide header: the hide offset lives on the independent CSS translate property, so it composes with — never fights — any transform animation on this same element. Past 120px, scrolling down slides the header away; any upward scroll brings it back; at the top it is always visible. 4px dead zone avoids jitter. Runs before the reduced-motion return so the toggle still applies there, where the CSS transition is disabled and the switch is instant. */
if(y<=120){if(navHidden){navHidden=false;navEl.classList.remove('hide')}lastY=y}
else if(y>lastY+4){if(!navHidden){navHidden=true;navEl.classList.add('hide')}lastY=y}
else if(y<lastY-4){if(navHidden){navHidden=false;navEl.classList.remove('hide')}lastY=y}
if(reduce){return}
  var R={hero:hero.getBoundingClientRect(),tl:tl.getBoundingClientRect(),stage:stage.getBoundingClientRect(),hw:hw.getBoundingClientRect(),fill:fill.getBoundingClientRect(),hs:hs.getBoundingClientRect(),col:col.getBoundingClientRect()};
  (function(){if(!heroBg)return;var bw=heroBg.clientWidth,bh=heroBg.clientHeight,hr=R.hero;if(hr.bottom<-120)return;if(glowEl)glowEl.style.transform='translate3d('+(bw*.5+pmx*bw*.18).toFixed(1)+'px,'+(bh*.44+pmy*bh*.14).toFixed(1)+'px,0) translate(-50%,-50%)';hbDocs.forEach(function(el){var d=parseFloat(el.getAttribute('data-depth')||'1'),ro=parseFloat(el.getAttribute('data-rot')||'0'),sy=(-hr.top)*d*.055;el.style.transform='translate3d('+(pmx*d*18).toFixed(1)+'px,'+(pmy*d*12+sy).toFixed(1)+'px,0) rotate('+(ro+pmx*d*1.8).toFixed(2)+'deg)'})})();
  (function(){var b=R.hero,q=clamp(-b.top/(b.height*.6));function f(k,d){return Math.max(0,1-clamp((q-(d||0))*k))}h1.style.opacity=f(1.5).toFixed(3);h1.style.transform='translate3d('+(pmx*9).toFixed(1)+'px,'+(-q*80+pmy*6).toFixed(1)+'px,0) scale('+(1-q*.06).toFixed(3)+')';h1.style.filter=q>.02?('blur('+(q*8).toFixed(1)+'px)') : '';if(badgeEl)badgeEl.style.transform='translate3d('+(-pmx*12).toFixed(1)+'px,'+(-pmy*8).toFixed(1)+'px,0)';hp.style.opacity=f(1.9).toFixed(3);hp.style.transform='translate3d('+(pmx*4).toFixed(1)+'px,'+(-q*50).toFixed(1)+'px,0)';var x=q*window.innerWidth*.6;hb.forEach(function(el,i){el.style.transform='translate3d('+(((i?1:-1)*x).toFixed(1))+'px,0,0)';el.style.opacity=f(1.6,.25).toFixed(3);el.style.pointerEvents=q>.7?'none':''})})();
  (function(){var b=R.tl,pt=vh*.6,h=clamp(pt-b.top,0,b.height),r=h/b.height;fl.style.transform='scaleY('+r.toFixed(3)+')';evs.forEach(function(e){e.classList.toggle('on',e.getBoundingClientRect().top+29<pt)});ver.textContent=bn((Math.round(r*20)/10).toFixed(1))})();
  var r=R.stage,sp=clamp(-r.top/(r.height-vh));render(sp);
  if(paperTilt){var tp=clamp(1-sp/.82,0,1);paperTilt.style.transform=(fine&&tp>.01)?('rotateX('+(-pmy*3.4*tp).toFixed(2)+'deg) rotateY('+(pmx*4.8*tp).toFixed(2)+'deg)'):''}
  rows.forEach(function(el,i){var w=W[i]||1,d=(y*.35)%w;el.style.transform='translate3d('+(el.dataset.dir==='1'?-d:d-w)+'px,0,0)'});
  wr.forEach(function(el){var b=el.getBoundingClientRect();var d=Math.abs(b.top+b.height/2-vh*.5)/vh;el.style.opacity=clamp(1-d*1.7,.92,1).toFixed(2);el.style.transform='translate3d(0,'+((b.top+b.height/2-vh*.5)/vh*-26).toFixed(1)+'px,0)'});
  (function(){if(hiLockY===y)return;hiLockY=y;var b=R.hw,p=clamp((vh-b.top)/(vh*.85)),q=1-Math.pow(1-p,3);hi.style.transform='translate3d(0,'+((1-q)*26).toFixed(1)+'px,0) scale('+(.85+.15*q).toFixed(3)+')'})();
  par.forEach(function(im){var b=im.parentElement.getBoundingClientRect();if(b.bottom<-80||b.top>vh+80)return;var p=clamp((vh-b.top)/(vh+b.height));im.style.transform='translate3d(0,'+((p-.5)*-60).toFixed(1)+'px,0) scale(1.08)'});
  (function(){var b=R.fill,p=clamp((vh*.8-b.top)/(b.height+vh*.35)),n=p*fw.length;fw.forEach(function(x,i){x.classList.toggle('on',i<n)})})();
  (function(){var b=R.hs,p=clamp((-b.top/(b.height-vh)-.06)/.88),m=Math.max(0,htrack.scrollWidth-window.innerWidth);htrack.style.transform='translate3d('+(-p*m).toFixed(1)+'px,0,0)';hbar.style.transform='scaleX('+p+')'})();
  if(!reduce){var hv=window.innerWidth*.5;hpCards.forEach(function(card){if(card.classList.contains('intro'))return;var cb=card.getBoundingClientRect(),dist=Math.abs(cb.left+cb.width/2-hv)/(hv*.95),dep=clamp(1-dist);dep=dep*dep*(3-2*dep);card.style.transform='translate3d(0,'+((1-dep)*24).toFixed(1)+'px,0) rotate('+((1-dep)*(cb.left<hv?2.2:-2.2)).toFixed(2)+'deg)';card.style.opacity=(.92+.08*dep).toFixed(3);var im=card.querySelector('.fr img');if(im)im.style.transform='translate3d('+((dep-.5)*-34).toFixed(1)+'px,0,0) scale(1.06)'})}
  (function(){if(window.innerWidth<=820){/* mobile: the three cards stack vertically, so a single group progress finished before the lower cards ever entered the viewport and their scatter was never seen. Each card now runs the desktop scatter -> assemble on its own scroll progress instead: same entry point (top at 95% of the viewport), same .7vh travel, same cubic ease-out and the same .35 -> 1 opacity ramp, measured on the card's untransformed layout top and driven purely by scroll position, so scrolling back reverses it exactly like desktop. The assembled end state (progress 1) applies no offset at all, leaving the current stacked mobile layout untouched. */
    cards.forEach(function(c,i){var top=docTop(c)-y,p=clamp((vh*.95-top)/(vh*.7)),q=1-Math.pow(1-p,3),v=MCC[i];c.style.transform='translate3d('+(v[0]*(1-q)).toFixed(1)+'px,'+(v[1]*(1-q)).toFixed(1)+'px,0) rotate('+(v[2]*(1-q)).toFixed(2)+'deg)';c.style.opacity=(.92+.08*q).toFixed(2)})}
    else{var b=R.col,p=clamp((vh*.95-b.top)/(vh*.7)),q=1-Math.pow(1-p,3);cards.forEach(function(c,i){var v=CC[i];c.style.transform='translate3d('+(v[0]*(1-q)).toFixed(1)+'px,'+(v[1]*(1-q)).toFixed(1)+'px,0) rotate('+(v[2]*(1-q)).toFixed(2)+'deg)';c.style.opacity=(.92+.08*q).toFixed(2)})}})();
}
function req(){if(!tick){tick=true;requestAnimationFrame(update)}}
if(fine){window.addEventListener('pointermove',function(e){tmx=(e.clientX/window.innerWidth-.5)*2;tmy=(e.clientY/window.innerHeight-.5)*2;req()},{passive:true});window.addEventListener('pointerleave',function(){tmx=0;tmy=0;req()},{passive:true})}
window.addEventListener('scroll',req,{passive:true});var __rzT;window.addEventListener('resize',function(){clearTimeout(__rzT);__rzT=setTimeout(function(){W=rowsW();tabGeo=null;hiLockY=null;req()},120)});
if(document.fonts)document.fonts.ready.then(function(){W=rowsW();tabGeo=null;req()});
if(reduce)render(1);
update();
/* contact email assembled in JS so Cloudflare's email-obfuscation rewrite (and its CSP-blocked decode script) is never triggered on this page */
$$('.js-mail').forEach(function(a){var addr=a.getAttribute('data-u')+'@'+a.getAttribute('data-d');a.href='mailto:'+addr;a.textContent=addr});
/* page-load intro removed: hero content must paint fully visible in the first frame (the staggered WAAPI reveal kept every hero element at opacity:0 via fill:backwards for up to ~1.7s, which intermittently produced NO_LCP under Lighthouse throttling). The hero now relies on the CSS/scroll motion only. */
})();
</script>
</body>
</html>
