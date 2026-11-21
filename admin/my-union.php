<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$sections = [
    'chairman'   => ['label' => 'Chairman',   'icon' => 'a-id'],
    'members'    => ['label' => 'Members',    'icon' => 'a-users'],
    'secretary'  => ['label' => 'Secretary',  'icon' => 'a-file'],
    'udc'        => ['label' => 'UDC',        'icon' => 'a-shield'],
    'grampolice' => ['label' => 'Grampolice', 'icon' => 'a-shield'],
    'public'     => ['label' => 'Public',     'icon' => 'a-users'],
];

$section = strtolower(trim((string) ($_GET['section'] ?? 'chairman')));
if (!isset($sections[$section])) $section = 'chairman';

$meta = $sections[$section];

admin_page_start('My Union — ' . $meta['label'], 'my-union.php?section=' . $section);
?>

<style>
    .mu-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .mu-tab {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 7px 13px;
        border: 1px solid var(--border-color); border-radius: 999px;
        background: var(--bg-surface); color: var(--text-muted);
        font-size: .78rem; font-weight: 700;
    }
    .mu-tab .icon { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .mu-tab:hover { border-color: var(--a-rose); color: var(--a-rose-deep); }
    .mu-tab.is-active { border-color: var(--a-rose-deep); background: var(--a-rose); color: var(--a-ink); }
    .mu-empty-icon { background: var(--a-lilac); color: var(--a-lilac-deep); }
    .mu-empty-icon .icon { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
</style>

<div class="admin-page-head">
    <h1 class="admin-title">My Union — <?= e($meta['label']) ?></h1>
</div>

<nav class="mu-tabs" aria-label="My Union sections">
    <?php foreach ($sections as $key => $s): ?>
        <a class="mu-tab<?= $key === $section ? ' is-active' : '' ?>"
           href="my-union.php?section=<?= e($key) ?>"<?= $key === $section ? ' aria-current="page"' : '' ?>>
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#<?= e($s['icon']) ?>"/></svg>
            <span><?= e($s['label']) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="panel">
    <div class="panel-body">
        <div class="ent-empty">
            <span class="ent-empty-icon mu-empty-icon">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#<?= e($meta['icon']) ?>"/></svg>
            </span>
            <p class="ent-empty-title">Coming Soon</p>
            <p class="ent-empty-sub"><?= e($meta['label']) ?> section is under construction. It will open here once it is ready.</p>
        </div>
    </div>
</div>

<?php
admin_page_end();
