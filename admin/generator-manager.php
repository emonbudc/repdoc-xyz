<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Generator Manager (H3 redesign, 2026-12-08).
 *
 * Every generator in one preview-style list: category filter chips,
 * inline credit-price editing and the active switch — all on the
 * existing tool_prices store (set_tool_price), exactly like the
 * Tool Manager. Nothing new is priced here that was not priceable
 * before: generators without price keys (রিপোর্ট ও চিঠি, অফলাইন
 * প্রত্যয়ন) simply link to their editor. BDRIS Tools is not a
 * generator and stays free regardless.
 *
 * Group 14 fresh redo, 2026-12-11: markup rebuilt on the shared
 * components (.admin-page-head, .adm-segments, .panel,
 * .adm-mgr-row/.adm-mgr-icon/.adm-mgr-side, .adm-price-form,
 * .adm-switch, .adm-chip, .stat-grid/.stat-card); price forms are
 * data-live (shell handler) with a JSON branch returning the fresh
 * form for in-place replace, POST → flash → redirect kept as the
 * no-JS fallback; the switch submits via requestSubmit() so the
 * live handler sees the submit event; metrics added as mini stat
 * cards from the rows already built. Backend logic, queries and
 * permissions unchanged.
 */

require_once __DIR__ . '/includes/layout.php';

/** One inline price form (shared .adm-price-form + .adm-switch). */
function gm_price_form(string $key, array $row, string $name): string
{
    $id = 'gm-price-' . preg_replace('/[^a-z0-9_-]/i', '-', $key);
    ob_start();
    ?>
    <form class="adm-price-form" id="<?= e($id) ?>" method="post" action="generator-manager.php" data-live data-price-name="<?= e($name) ?>" data-old-price="<?= (int) ($row['price'] ?? 0) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="tool_key" value="<?= e($key) ?>">
        <input type="number" name="price" min="0" required step="1" value="<?= (int) ($row['price'] ?? 0) ?>" aria-label="<?= e($name) ?> — ক্রেডিট মূল্য">
        <span class="unit">ক্রেডিট</span>
        <label class="adm-switch" title="চালু / বন্ধ" aria-label="চালু / বন্ধ">
            <input type="checkbox" name="active" value="1"<?= !empty($row['active']) ? ' checked' : '' ?> onchange="this.form.requestSubmit()">
            <span class="track"></span>
        </label>
        <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
    </form>
    <?php
    return (string) ob_get_clean();
}

$db     = repdoc_db();
$prices = tool_prices();

// ── Inline price save (same store + validation as pricing.php) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    $key = '';
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
    } else {
        $key    = (string) ($_POST['tool_key'] ?? '');
        if (!isset($_POST['price']) || trim((string) $_POST['price']) === '') { flash_set('error', 'মূল্য খালি রাখা যাবে না — ফ্রি করতে 0 লিখুন।'); $price = -1; } else { $price = max(0, (int) $_POST['price']); }
        $active = isset($_POST['active']);
        if ($key === '' || !array_key_exists($key, repdoc_default_tools())) {
            flash_set('error', 'অজানা টুল।');
        } elseif ($price < 0) {
            /* empty price: error flash already set, nothing saved */
        } elseif (set_tool_price($key, $price, $active)) {
            flash_set('ok', ($prices[$key]['name'] ?? $key) . ' — ' . number_format($price) . ' ক্রেডিট · ' . ($active ? 'চালু' : 'বন্ধ'));
        } else {
            flash_set('error', 'সেভ করা যায়নি — ডেটাবেস পাওয়া যাচ্ছে না।');
        }
    }
    if (admin_live_request()) {
        $flash = flash_get();
        $ok    = ($flash['type'] ?? 'ok') !== 'error';
        $payload = [
            'ok'      => $ok,
            'message' => (string) ($flash['message'] ?? ($ok ? 'সেভ হয়েছে।' : 'সেভ হয়নি।')),
        ];
        if (!$ok && isset($_POST['price']) && trim((string) $_POST['price']) === '') $payload['field'] = 'price';
        if ($ok && $key !== '') {
            $fresh = tool_prices();
            if (isset($fresh[$key])) {
                $payload['replace'] = [
                    'selector' => '#gm-price-' . preg_replace('/[^a-z0-9_-]/i', '-', $key),
                    'html'     => gm_price_form($key, $fresh[$key], (string) ($fresh[$key]['name'] ?? $key)),
                ];
            }
        }
        admin_live_json($payload + admin_live_counters($db));
    }
    redirect('generator-manager.php');
}

// ── Generator list: registry entries mapped to the generators area ──
$map    = admin_nav_tool_map();
$subcats = admin_nav_generators_subcats();
$tools  = [];
foreach (array_merge(admin_tool_registry(), admin_nav_extra_tools()) as $tool) {
    $tools[(string) ($tool['slug'] ?? '')] = $tool;
}

$generators = [];
foreach ($map as $slug => $dest) {
    if ($dest[0] !== 'generators' || !isset($tools[$slug])) continue;
    $tool = $tools[$slug];
    $keys = admin_tool_price_keys($tool);
    $rows = [];
    foreach ($keys as $key) {
        $row = $prices[$key] ?? ['name' => $key, 'price' => 0, 'active' => 1];
        $rows[$key] = [
            'name'   => (string) ($row['name'] ?? $key),
            'price'  => (int) ($row['price'] ?? 0),
            'active' => (int) ($row['active'] ?? 1) === 1,
        ];
    }
    $generators[] = [
        'slug'  => $slug,
        'name'  => (string) $tool['name'],
        'cat'   => (string) ($tool['cat'] ?? ''),
        'sub'   => (string) $dest[1],
        'url'   => (string) ($tool['url'] ?? ''),
        'live'  => is_file(__DIR__ . '/' . (string) ($tool['check'] ?? '')),
        'rows'  => $rows,
    ];
}

// Admin-side generators with no price keys (document editor modules).
$editorGens = [
    ['name' => 'রিপোর্ট ও চিঠি', 'sub' => 'docs', 'url' => 'my-union-reports.php', 'icon' => 'article'],
    ['name' => 'অফলাইন প্রত্যয়ন', 'sub' => 'cert', 'url' => 'my-union-offline-prottoyon.php', 'icon' => 'badge'],
];

$subSettings = repdoc_subscription_settings();

// ── Mini stat cards (shared .stat-grid): totals from the rows above ──
$gmTotal = count($generators) + count($editorGens);
$gmLive = 0;
$gmKeys = 0;
$gmActiveKeys = 0;
$gmFree = count($editorGens);
foreach ($generators as $g) {
    if ($g['live']) $gmLive++;
    $gmKeys += count($g['rows']);
    foreach ($g['rows'] as $r) {
        if ($r['active']) $gmActiveKeys++;
    }
    if (!$g['rows']) $gmFree++;
}

admin_page_start('জেনারেটর ম্যানেজার', 'generator-manager.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">জেনারেটর</p>
        <h1 class="admin-title">জেনারেটর ম্যানেজার</h1>
        <p class="admin-sub">সব জেনারেটরের ক্রেডিট মূল্য ও চালু/বন্ধ অবস্থা এখান থেকেই — দাম বসে বিদ্যমান প্রাইস ব্যবস্থাতেই।</p>
    </div>
    <span class="adm-head-chip">Subscription-only মোড <strong><?= $subSettings['subscription_only'] ? 'চালু' : 'বন্ধ' ?></strong></span>
</div>

<div class="stat-grid stat-grid-3">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">grid_view</span></span>
        <span class="stat-text">
            <span class="k">সব জেনারেটর</span>
            <span class="v"><?= number_format($gmTotal) ?></span>
            <span class="s"><?= number_format($gmLive) ?> লাইভ</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">sell</span></span>
        <span class="stat-text">
            <span class="k">প্রাইস কী</span>
            <span class="v"><?= number_format($gmKeys) ?></span>
            <span class="s"><?= number_format($gmActiveKeys) ?> চালু</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">money_off</span></span>
        <span class="stat-text">
            <span class="k">ফ্রি জেনারেটর</span>
            <span class="v"><?= number_format($gmFree) ?></span>
            <span class="s">প্রাইস কী নেই</span>
        </span>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেস unavailable — দাম এখন সেভ করা যাবে না।</div>
<?php endif; ?>

<div class="adm-segments" id="gmChips" role="navigation" aria-label="Generator categories">
    <button type="button" class="adm-seg is-active" aria-pressed="true" data-sub="all">সব</button>
    <?php foreach ($subcats as $sub => $meta): ?>
        <button type="button" class="adm-seg" data-sub="<?= e($sub) ?>"><?= e($meta['label']) ?></button>
    <?php endforeach; ?>
</div>

<div class="panel">
    <div class="panel-head">সব জেনারেটর <span class="count"><?= count($generators) + count($editorGens) ?>টি</span>
        <a class="panel-link" href="all-generators.php">সব জেনারেটর (কার্ড)</a>
    </div>
    <div class="adm-mgr-list" id="gmList">
        <?php foreach ($generators as $g): ?>
            <?php
            $rowCount = count($g['rows']);
            $firstKey = $rowCount ? array_key_first($g['rows']) : '';
            $first    = $rowCount ? $g['rows'][$firstKey] : null;
            ?>
            <div class="adm-mgr-block" data-sub="<?= e($g['sub']) ?>">
                <div class="adm-mgr-row">
                    <span class="adm-mgr-icon" aria-hidden="true"><span class="material-icons"><?= e(admin_tool_icon($g['cat'])) ?></span></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name"><?= e($g['name']) ?></div>
                        <div class="adm-mgr-sub"><?= e($subcats[$g['sub']]['label'] ?? $g['cat']) ?> · <?= $g['live'] ? 'লাইভ' : 'ফাইল নেই' ?><?= $rowCount > 1 ? ' · ' . $rowCount . 'টি প্রাইস কী' : '' ?></div>
                    </div>
                    <div class="adm-mgr-side">
                        <span class="adm-chip adm-chip-cat"><?= e($subcats[$g['sub']]['label'] ?? $g['cat']) ?></span>
                        <?php if ($rowCount === 1 && $first): ?>
                            <?= gm_price_form($firstKey, $first, $g['name']) ?>
                        <?php elseif ($rowCount > 1): ?>
                            <button type="button" class="btn btn-secondary btn-sm" data-gm-toggle aria-expanded="false">দামসমূহ</button>
                        <?php else: ?>
                            <span class="adm-chip adm-chip-sub-on">ফ্রি</span>
                        <?php endif; ?>
                        <a class="btn btn-secondary btn-sm" href="tool-manager.php?tool=<?= e($g['slug']) ?>">সম্পাদনা</a>
                        <?php if ($g['url'] !== ''): ?>
                            <a class="btn btn-primary btn-sm" href="<?= e($g['url']) ?>" target="_blank" rel="noopener">খুলুন</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($rowCount > 1): ?>
                    <div class="adm-mgr-keys" hidden>
                        <?php foreach ($g['rows'] as $key => $row): ?>
                            <div class="tp-price-row">
                                <div class="tp-price-name">
                                    <span class="cell-name"><?= e($row['name']) ?></span>
                                    <span class="cell-sub"><?= e($key) ?></span>
                                </div>
                                <?= gm_price_form($key, $row, $row['name']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php foreach ($editorGens as $g): ?>
            <div class="adm-mgr-block" data-sub="<?= e($g['sub']) ?>">
                <div class="adm-mgr-row">
                    <span class="adm-mgr-icon" aria-hidden="true"><span class="material-icons"><?= e($g['icon']) ?></span></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name"><?= e($g['name']) ?></div>
                        <div class="adm-mgr-sub"><?= e($subcats[$g['sub']]['label'] ?? '') ?> · ডকুমেন্ট এডিটর — প্রাইস কী নেই</div>
                    </div>
                    <div class="adm-mgr-side">
                        <span class="adm-chip adm-chip-cat"><?= e($subcats[$g['sub']]['label'] ?? '') ?></span>
                        <span class="adm-chip adm-chip-sub-on">ফ্রি</span>
                        <a class="btn btn-primary btn-sm" href="<?= e($g['url']) ?>">এডিটর খুলুন</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function () {
    var chips = Array.prototype.slice.call(document.querySelectorAll('#gmChips .adm-seg'));
    var blocks = Array.prototype.slice.call(document.querySelectorAll('#gmList .adm-mgr-block'));
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            var sub = chip.getAttribute('data-sub') || 'all';
            chips.forEach(function (c) { c.classList.toggle('is-active', c === chip); });
            blocks.forEach(function (b) {
                b.hidden = !(sub === 'all' || b.getAttribute('data-sub') === sub);
            });
        });
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-gm-toggle]'), function (btn) {
        btn.addEventListener('click', function () {
            var keys = btn.closest('.adm-mgr-block').querySelector('.adm-mgr-keys');
            if (!keys) return;
            keys.hidden = !keys.hidden;
            btn.setAttribute('aria-expanded', keys.hidden ? 'false' : 'true');
        });
    });
})();
</script>

<script>
(function () {
    /* G2-03: price change confirm showing old -> new. */
    document.addEventListener('input', function (ev) {
        var input = ev.target;
        if (!input || input.name !== 'price') return;
        var form = input.closest('form[data-old-price]');
        if (!form) return;
        var oldP = form.getAttribute('data-old-price');
        var name = form.getAttribute('data-price-name') || '';
        if (input.value !== '' && String(parseInt(input.value, 10)) !== String(parseInt(oldP, 10))) {
            form.setAttribute('data-confirm', '“' + name + '”-এর দাম ' + oldP + ' ক্রেডিট থেকে ' + input.value + ' ক্রেডিট করবেন?');
            form.setAttribute('data-confirm-ok', 'হ্যাঁ, দাম বদলান');
        } else {
            form.removeAttribute('data-confirm');
        }
    });
})();
</script>
<?php admin_page_end(); ?>
