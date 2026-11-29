<?php
declare(strict_types=1);

/** মাতৃত্বকালীন ভাতা — shared screen chrome for the tool pages. */

if (!function_exists('lac_ui_head')) {
    function lac_ui_head(string $title): void
    {
        $me = current_user();
        ?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | Repdoc</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--blue:#1E4FE0;--ink:#0E1626;--navy:#0B1424;--paper:#F3F6FC;--line:#D8E0EE;--mut:#5A6B8A;--ok:#0E7A3D;--bad:#B3261E}
*{box-sizing:border-box}
body{margin:0;font-family:'Hind Siliguri',sans-serif;background:var(--paper);color:var(--ink)}
h1,h2,h3{font-family:'Anek Bangla','Hind Siliguri',sans-serif}
.topbar{background:var(--navy);color:#fff}
.topbar-in{max-width:1060px;margin:0 auto;padding:12px 16px;display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.brand{font-family:'Anek Bangla',sans-serif;font-weight:700;font-size:19px;color:#fff;text-decoration:none}
.topbar nav{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
.topbar nav a{color:#C9D6F2;text-decoration:none;font-size:14px;padding:6px 11px;border:1px solid #2A3B5E;border-radius:999px}
.topbar nav a:hover{color:#fff;border-color:#47609A}
.wrap{max-width:1060px;margin:0 auto;padding:22px 16px 46px}
.hero h1{margin:0 0 6px;font-size:27px}
.hero p{margin:0 0 18px;color:var(--mut);max-width:640px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:16px}
.btn{display:inline-block;background:var(--blue);color:#fff;border:0;border-radius:9px;padding:9px 16px;font:inherit;font-weight:600;font-size:14.5px;text-decoration:none;cursor:pointer}
.btn.ghost{background:#fff;color:var(--blue);border:1px solid var(--blue)}
.btn.small{padding:6px 11px;font-size:13.5px}
.btn.danger{background:#fff;color:var(--bad);border:1px solid #E3B6B2}
table.list{width:100%;border-collapse:collapse}
table.list th,table.list td{padding:9px 10px;border-bottom:1px solid var(--line);text-align:left;vertical-align:middle}
table.list th{font-size:13px;color:var(--mut)}
.flash{border-radius:10px;padding:11px 14px;margin-bottom:14px;font-weight:500}
.flash.ok{background:#E5F4EB;color:var(--ok);border:1px solid #BFE3CC}
.flash.err{background:#FBEAE9;color:var(--bad);border:1px solid #F0C4C0}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
label.fl{display:block;font-weight:600;font-size:14px;margin-bottom:5px}
input[type=text],input[type=date],select,textarea{width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:14.5px;background:#fff}
textarea{resize:vertical}
.field{margin-bottom:12px}
table.edit{width:100%;border-collapse:collapse}
table.edit th,table.edit td{padding:5px 4px;text-align:left}
table.edit th{font-size:13px;color:var(--mut)}
table.edit input[type=text]{padding:7px 9px;font-size:14px}
.rowbtn{background:#fff;border:1px solid var(--line);border-radius:8px;padding:5px 10px;cursor:pointer;font:inherit;font-size:13px}
.sec-title{margin:0 0 4px;font-size:19px}
.sec-sub{margin:0 0 14px;color:var(--mut);font-size:14px}
.foot{color:var(--mut);font-size:13px;text-align:center;padding:8px 16px 30px}
@media(max-width:720px){.grid2,.grid3{grid-template-columns:1fr}table.edit{min-width:640px}.tblwrap{overflow-x:auto}}
</style>
</head>
<body>
<header class="topbar"><div class="topbar-in">
    <a class="brand" href="<?= e(repdoc_url('tools/lactating/')) ?>">মাতৃত্বকালীন ভাতা</a>
    <nav>
        <a href="<?= e(repdoc_url('tools/lactating/')) ?>">প্যাকেজ তালিকা</a>
        <a href="<?= e(repdoc_url('tools/lactating/form.php')) ?>">নতুন প্যাকেজ</a>
        <a href="<?= e(repdoc_url('admin/')) ?>">অ্যাডমিন প্যানেল</a>
        <a href="<?= e(repdoc_url('admin/my-union-lactating.php')) ?>">My Union মডিউল</a>
    </nav>
</div></header>
<?php
    }
}

if (!function_exists('lac_ui_foot')) {
    function lac_ui_foot(): void
    {
        ?>
<div class="foot">Repdoc — মাতৃত্বকালীন (Lactating) ভাতা প্যাকেজ · শুধু অ্যাডমিনের জন্য</div>
</body>
</html>
<?php
    }
}

if (!function_exists('lac_flash')) {
    function lac_flash(): void
    {
        if (!empty($_SESSION['lac_flash_ok'])) {
            echo '<div class="flash ok">' . e((string) $_SESSION['lac_flash_ok']) . '</div>';
            unset($_SESSION['lac_flash_ok']);
        }
        if (!empty($_SESSION['lac_flash_err'])) {
            echo '<div class="flash err">' . e((string) $_SESSION['lac_flash_err']) . '</div>';
            unset($_SESSION['lac_flash_err']);
        }
    }
}
