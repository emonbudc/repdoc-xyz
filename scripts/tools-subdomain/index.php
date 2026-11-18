<?php
declare(strict_types=1);

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
require_once REPDOC_ROOT . '/src/bootstrap.php';
require_login();

$user = current_user();
$name = (string) ($user['fullname'] ?? $user['email'] ?? '');

$groups = [
    [
        'title' => 'Tools',
        'subtitle' => 'রেকর্ড ও ফর্ম',
        'items' => [
            ['label' => 'BDRIS Forms', 'desc' => 'জন্ম, মৃত্যু ও সংশোধন আবেদন', 'url' => 'tools/bdris-tools/'],
            ['label' => 'Voter Search', 'desc' => 'ভোটার তথ্য ও ছবি খুঁজুন', 'url' => 'tools/votersearch-V2/find/'],
            ['label' => 'Land Records', 'desc' => 'ভূমি খতিয়ান ও রেকর্ড', 'url' => 'tools/land/'],
            ['label' => 'NID Service', 'desc' => 'জাতীয় পরিচয়পত্র সেবা', 'url' => 'tools/nid/'],
            ['label' => 'Passport Photo', 'desc' => 'পাসপোর্ট সাইজ ছবি', 'url' => 'tools/passport/'],
        ],
    ],
    [
        'title' => 'Generators',
        'subtitle' => 'সনদ ও ডকুমেন্ট',
        'items' => [
            ['label' => 'NID', 'desc' => 'জাতীয় পরিচয়পত্র', 'url' => 'genaretor/nid/'],
            ['label' => 'Birth Certificate', 'desc' => 'জন্ম নিবন্ধন সনদ', 'url' => 'genaretor/birth/'],
            ['label' => 'Death Certificate', 'desc' => 'মৃত্যু নিবন্ধন সনদ', 'url' => 'genaretor/death/'],
            ['label' => 'Smart NID', 'desc' => 'স্মার্ট এনআইডি', 'url' => 'genaretor/smartnid/'],
            ['label' => 'CV Maker', 'desc' => 'সিভি তৈরি করুন', 'url' => 'genaretor/cvmaker/'],
            ['label' => 'Certificates', 'desc' => 'শিক্ষা সনদ', 'url' => 'genaretor/certificate/'],
            ['label' => 'Attestation', 'desc' => 'প্রত্যয়ন', 'url' => 'genaretor/prottoyon/'],
        ],
    ],
];
?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Tools &amp; Generators — Repdoc</title>
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <style>
        :root {
            --blue: #0b57d0;
            --deep: #061c54;
            --ink: #12233f;
            --muted: #66758c;
            --line: #dfe7f2;
            --paper: #f4f7fc;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, "Noto Sans Bengali", system-ui, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(900px 420px at 8% -10%, #dce9ff 0, transparent 65%),
                radial-gradient(700px 360px at 100% 0, #e5f0ff 0, transparent 60%),
                var(--paper);
        }
        a { color: inherit; text-decoration: none; }
        .wrap { width: min(1100px, calc(100% - 32px)); margin: 0 auto; padding: 22px 0 48px; }
        .head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 16px;
            border: 1px solid rgba(255, 255, 255, .6);
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(11, 87, 208, .96), rgba(6, 28, 84, .96));
            box-shadow: 0 18px 40px rgba(6, 28, 84, .22);
            color: #fff;
        }
        .brand { display: flex; align-items: center; gap: 12px; font-weight: 800; letter-spacing: -.02em; }
        .brand img { width: 42px; height: 42px; border-radius: 12px; background: #fff; padding: 4px; }
        .brand small { display: block; font-size: 12px; font-weight: 500; opacity: .76; }
        .head-actions { display: flex; align-items: center; gap: 10px; font-size: 14px; }
        .head-actions a { padding: 9px 14px; border-radius: 999px; background: rgba(255, 255, 255, .14); }
        .head-actions a:hover { background: rgba(255, 255, 255, .24); }
        .intro { margin: 34px 0 22px; }
        .intro h1 { margin: 0 0 8px; font-size: clamp(28px, 5vw, 46px); letter-spacing: -.04em; }
        .intro p { margin: 0; color: var(--muted); font-size: 16px; }
        .group { margin-top: 26px; }
        .group-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
        .group-head h2 { margin: 0; font-size: 20px; }
        .group-head span { color: var(--muted); font-size: 13px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; }
        .card {
            display: flex;
            min-height: 116px;
            flex-direction: column;
            justify-content: space-between;
            padding: 18px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: rgba(255, 255, 255, .82);
            box-shadow: 0 8px 24px rgba(18, 35, 63, .06);
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .card:hover { transform: translateY(-3px); border-color: #b8cdf3; box-shadow: 0 18px 34px rgba(18, 35, 63, .12); }
        .card strong { font-size: 16px; }
        .card span { color: var(--muted); font-size: 13px; line-height: 1.45; }
        .card b { color: var(--blue); font-size: 13px; font-weight: 700; }
        .foot { margin-top: 34px; color: var(--muted); font-size: 13px; text-align: center; }
        .foot a { color: var(--blue); font-weight: 600; }
        @media (max-width: 560px) {
            .head { border-radius: 16px; padding: 10px 12px; }
            .head-actions a:first-child { display: none; }
            .brand small { display: none; }
            .wrap { width: min(100% - 20px, 1100px); }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="head">
        <a class="brand" href="/">
            <img src="<?= e(repdoc_url('public/icon-192.png')) ?>" alt="Repdoc">
            <span>Repdoc Tools<small><?= e($name !== '' ? $name : 'Logged in') ?></small></span>
        </a>
        <div class="head-actions">
            <a href="https://repdoc.xyz/">Main site</a>
            <a href="<?= e(repdoc_url('public/logout.php')) ?>">Logout</a>
        </div>
    </header>

    <section class="intro">
        <h1>Tools &amp; Generators</h1>
        <p>সব টুল ও জেনারেটর এক জায়গায়। ব্যবহার করতে লগইন থাকা আবশ্যক।</p>
    </section>

    <?php foreach ($groups as $group): ?>
        <section class="group">
            <div class="group-head">
                <h2><?= e($group['title']) ?></h2>
                <span><?= e($group['subtitle']) ?></span>
            </div>
            <div class="grid">
                <?php foreach ($group['items'] as $item): ?>
                    <a class="card" href="<?= e(repdoc_url($item['url'])) ?>">
                        <strong><?= e($item['label']) ?></strong>
                        <span><?= e($item['desc']) ?></span>
                        <b>Open &rarr;</b>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <p class="foot">Repdoc &middot; <a href="https://repdoc.xyz/">repdoc.xyz</a></p>
</div>
</body>
</html>
