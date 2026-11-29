<?php
declare(strict_types=1);

/** মাতৃত্বকালীন ভাতা — print view: রেজোলিউশন | ফরওয়ার্ডিং | প্রত্যয়ন. */

require_once __DIR__ . '/config.php';

$me = current_user();
$userId = (int) ($me['id'] ?? 0);
$id = (int) ($_GET['id'] ?? 0);
$doc = (string) ($_GET['doc'] ?? 'resolution');
if (!in_array($doc, ['resolution', 'forwarding', 'prottoyon', 'all'], true)) $doc = 'resolution';

$pkg = $id > 0 ? lactating_get($id, $userId) : null;
if (!$pkg) {
    $_SESSION['lac_flash_err'] = 'প্যাকেজটি পাওয়া যায়নি।';
    header('Location: index.php');
    exit;
}
$d = $pkg['data'];
$tabs = [
    'resolution' => 'রেজোলিউশন',
    'forwarding' => 'ফরওয়ার্ডিং চিঠি',
    'prottoyon'  => 'প্রত্যয়নপত্র',
    'all'        => 'সব একসাথে',
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($tabs[$doc]) ?> — <?= e($d['month_label']) ?> | মাতৃত্বকালীন ভাতা</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#E8EDF6;font-family:'Hind Siliguri',sans-serif}
.bar{position:sticky;top:0;z-index:5;background:#0B1424;color:#fff;padding:10px 14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.bar .t{font-weight:700;margin-right:6px}
.bar a{color:#C9D6F2;text-decoration:none;padding:6px 12px;border:1px solid #2A3B5E;border-radius:999px;font-size:14px}
.bar a.on{background:#1E4FE0;color:#fff;border-color:#1E4FE0}
.bar .print{margin-left:auto;background:#1E4FE0;color:#fff;border:0;padding:8px 18px;border-radius:9px;font:inherit;font-weight:600;cursor:pointer}
.stage{padding:22px 10px 40px}
.lac-page{box-shadow:0 4px 24px rgba(11,20,36,.18);margin-bottom:22px}
.flash{max-width:210mm;margin:0 auto 14px;border-radius:10px;padding:11px 14px;font-weight:500;background:#E5F4EB;color:#0E7A3D;border:1px solid #BFE3CC}
<?= lactating_print_css() ?>
@media print{ .bar{display:none} .stage{padding:0} .flash{display:none} body{background:#fff} }
</style>
</head>
<body>
<div class="bar">
    <span class="t">মাতৃত্বকালীন ভাতা — <?= e($d['month_label']) ?></span>
    <?php foreach ($tabs as $k => $label): ?>
        <a class="<?= $doc === $k ? 'on' : '' ?>" href="print.php?id=<?= $id ?>&doc=<?= $k ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="form.php?id=<?= $id ?>">সম্পাদনা</a>
    <a href="index.php">তালিকা</a>
    <button class="print" onclick="window.print()">প্রিন্ট করুন</button>
</div>
<div class="stage">
<?php if (!empty($_SESSION['lac_flash_ok'])): ?>
    <div class="flash"><?= e((string) $_SESSION['lac_flash_ok']) ?></div>
    <?php unset($_SESSION['lac_flash_ok']); ?>
<?php endif; ?>
<?php
if ($doc === 'resolution' || $doc === 'all') echo lactating_render_resolution($d);
if ($doc === 'forwarding' || $doc === 'all') echo lactating_render_forwarding($d);
if ($doc === 'prottoyon' || $doc === 'all') echo lactating_render_prottoyon($d);
?>
</div>
</body>
</html>
