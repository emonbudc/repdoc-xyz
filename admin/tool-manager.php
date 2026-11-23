<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

function tm_row_id(string $key): string
{
    return 'tm-row-' . preg_replace('/[^a-z0-9_-]/i', '-', $key);
}

function tm_price_row(string $key, string $name, int $price, bool $active): string
{
    ob_start();
    ?>
    <div class="tp-price-row" id="<?= e(tm_row_id($key)) ?>">
        <div class="tp-price-name">
            <span class="cell-name"><?= e($name) ?></span>
            <span class="cell-sub"><?= e($key) ?></span>
        </div>
        <form method="post" action="tool-manager.php" data-live class="tp-price-form">
            <?= csrf_field() ?>
            <input type="hidden" name="tool_key" value="<?= e($key) ?>">
            <input type="number" name="price" min="0" step="1" value="<?= $price ?>"
                   aria-label="<?= e($name) ?> — credits per use">
            <label class="tp-price-active">
                <input type="checkbox" name="active" value="1"<?= $active ? ' checked' : '' ?>>
                <span class="pill <?= $active ? 'pill-approved' : 'pill-rejected' ?>"><?= $active ? 'Active' : 'Off' ?></span>
            </label>
            <button type="submit" class="btn btn-secondary btn-sm">সেভ</button>
        </form>
    </div>
    <?php
    return (string) ob_get_clean();
}

function tm_price_rows(array $tool, array $prices): array
{
    $rows = [];
    foreach (admin_tool_price_keys($tool) as $key) {
        $row = $prices[$key] ?? ['name' => $key, 'price' => 0, 'active' => 1];
        $rows[$key] = [
            'name'   => (string) ($row['name'] ?? $key),
            'price'  => (int) ($row['price'] ?? 0),
            'active' => (int) ($row['active'] ?? 1) === 1,
        ];
    }
    return $rows;
}

function tm_price_badge(array $tool, array $prices): array
{
    $rows = tm_price_rows($tool, $prices);
    if ($rows === []) return ['label' => 'ফ্রি', 'class' => 'is-free'];

    $active = 0;
    foreach ($rows as $row) {
        if ($row['active']) $active++;
    }

    if (count($rows) === 1) {
        $row = reset($rows);
        if (!$row['active']) return ['label' => 'বন্ধ', 'class' => 'is-off'];
        return (int) $row['price'] > 0
            ? ['label' => number_format((int) $row['price']) . ' cr', 'class' => 'is-paid']
            : ['label' => 'ফ্রি', 'class' => 'is-free'];
    }

    return $active === count($rows)
        ? ['label' => count($rows) . ' key', 'class' => 'is-multi']
        : ['label' => $active . '/' . count($rows) . ' key', 'class' => 'is-off'];
}

function tm_group_meta(string $url): array
{
    return match (admin_tool_folder($url)) {
        'genaretor' => ['genaretor', 'Genaretor', 'a-layout'],
        'tools'     => ['tools', 'Tools', 'a-grid'],
        ''          => ['admin', 'Admin', 'a-lock'],
        default     => ['pages', 'Pages', 'a-file'],
    };
}

$db      = repdoc_db();
$prices  = tool_prices();
$tools   = admin_tool_registry();
$keyTool = [];

foreach ($tools as $index => &$tool) {
    $tool['live']       = is_file(__DIR__ . '/' . $tool['check']);
    $tool['price_rows'] = tm_price_rows($tool, $prices);
    $tool['keys']       = array_keys($tool['price_rows']);
    $tool['group']      = tm_group_meta((string) $tool['url']);
    $tool['badge']      = tm_price_badge($tool, $prices);
    foreach ($tool['keys'] as $key) $keyTool[$key] = $index;
}
unset($tool);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $key    = (string) ($_POST['tool_key'] ?? '');
    $price  = max(0, (int) ($_POST['price'] ?? 0));
    $active = isset($_POST['active']);

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch — please try again.');
    } elseif (!isset($keyTool[$key])) {
        flash_set('error', 'Unknown price key.');
    } elseif ($db && set_tool_price($key, $price, $active)) {
        flash_set('ok', ($prices[$key]['name'] ?? $key) . ' — ' . number_format($price) . ' ক্রেডিট · ' . ($active ? 'চালু' : 'বন্ধ'));
    } else {
        flash_set('error', 'সেভ করা যায়নি — ডেটাবেস unavailable।');
    }

    if (admin_live_request()) {
        $flash = flash_get();
        $ok    = ($flash['type'] ?? 'ok') !== 'error';
        $payload = [
            'ok'      => $ok,
            'message' => (string) ($flash['message'] ?? ($ok ? 'সেভ হয়েছে।' : 'সেভ হয়নি।')),
        ];
        if ($ok && $key !== '') {
            $fresh = tool_prices();
            $index = $keyTool[$key];
            $payload['replace'] = [
                'selector' => '#' . tm_row_id($key),
                'html'     => tm_price_row(
                    $key,
                    (string) ($fresh[$key]['name'] ?? $key),
                    (int) ($fresh[$key]['price'] ?? 0),
                    (int) ($fresh[$key]['active'] ?? 1) === 1
                ),
            ];
            $badge = tm_price_badge($tools[$index], $fresh);
            $payload['tmBadge'] = [
                'slug'  => (string) $tools[$index]['slug'],
                'label' => $badge['label'],
                'class' => $badge['class'],
            ];
        }
        admin_live_json($payload + admin_live_counters($db));
    }

    $redirectTool = isset($keyTool[$key]) ? (string) $tools[$keyTool[$key]]['slug'] : '';
    redirect('tool-manager.php' . ($redirectTool !== '' ? '?tool=' . rawurlencode($redirectTool) : ''));
}

$usage   = [];
$credits = [];

if ($db) {
    try {
        foreach ($db->query("SELECT tool_key, COUNT(*) AS calls,
                                    SUM(CASE WHEN status = 'ok' THEN 1 ELSE 0 END) AS ok_calls,
                                    MAX(created_at) AS last_use
                             FROM usage_log GROUP BY tool_key") as $row) {
            $usage[(string) $row['tool_key']] = [
                'calls'    => (int) $row['calls'],
                'ok'       => (int) $row['ok_calls'],
                'last_use' => (string) ($row['last_use'] ?? ''),
            ];
        }
        foreach ($db->query('SELECT tool_key, COALESCE(SUM(-delta), 0) AS credits
                             FROM transactions WHERE delta < 0 GROUP BY tool_key') as $row) {
            $credits[(string) $row['tool_key']] = (int) $row['credits'];
        }
    } catch (Throwable $e) {
        $usage = [];
        $credits = [];
    }
}

$totalCalls = $totalOk = $totalCredits = 0;
$pricedTools = 0;
$liveTools = 0;

foreach ($tools as &$tool) {
    $calls = $ok = $cred = 0;
    $last = '';
    foreach ($tool['keys'] as $key) {
        $calls += $usage[$key]['calls'] ?? 0;
        $ok    += $usage[$key]['ok'] ?? 0;
        $cred  += $credits[$key] ?? 0;
        $lastUse = (string) ($usage[$key]['last_use'] ?? '');
        if ($lastUse > $last) $last = $lastUse;
    }
    $tool['calls']     = $calls;
    $tool['ok_calls']  = $ok;
    $tool['credits']   = $cred;
    $tool['last_use']  = $last;
    $tool['has_price'] = false;
    foreach ($tool['price_rows'] as $row) {
        if ($row['price'] > 0) { $tool['has_price'] = true; break; }
    }
    if ($tool['live']) $liveTools++;
    if ($tool['has_price']) $pricedTools++;
    $totalCalls   += $calls;
    $totalOk      += $ok;
    $totalCredits += $cred;
}
unset($tool);

$keyNames = [];
foreach ($tools as $tool) {
    foreach ($tool['price_rows'] as $key => $row) $keyNames[$key] = (string) $row['name'];
}

$selectedSlug  = trim((string) ($_GET['tool'] ?? ''));
$selectedIndex = null;
foreach ($tools as $index => $tool) {
    if ((string) $tool['slug'] === $selectedSlug) {
        $selectedIndex = $index;
        break;
    }
}
if ($selectedIndex === null) {
    $selectedIndex = 0;
    $selectedSlug  = (string) ($tools[0]['slug'] ?? '');
}
$selected = $tools[$selectedIndex];

$selectedRecent = [];
if ($db && $selected['keys'] !== []) {
    $placeholders = implode(',', array_fill(0, count($selected['keys']), '?'));
    try {
        $stmt = $db->prepare("SELECT l.*, u.email FROM usage_log l
                              LEFT JOIN users u ON u.id = l.user_id
                              WHERE l.tool_key IN ($placeholders)
                              ORDER BY l.id DESC LIMIT 10");
        $stmt->execute($selected['keys']);
        $selectedRecent = $stmt->fetchAll();
    } catch (Throwable $e) {
        $selectedRecent = [];
    }
}

$selectedActiveKeys = 0;
foreach ($selected['price_rows'] as $row) {
    if ($row['active']) $selectedActiveKeys++;
}
$selectedSuccess = $selected['calls'] > 0 ? (int) round($selected['ok_calls'] * 100 / $selected['calls']) : 0;

$groupOrder = [
    'genaretor' => ['Genaretor', 'a-layout'],
    'tools'     => ['Tools', 'a-grid'],
    'pages'     => ['Pages', 'a-file'],
    'admin'     => ['Admin', 'a-lock'],
];
$grouped = [];
foreach (array_keys($groupOrder) as $groupKey) $grouped[$groupKey] = [];
foreach ($tools as $index => $tool) $grouped[$tool['group'][0]][] = $index;
$groupCounts = array_map('count', $grouped);

admin_page_start('Tools & Genaretor', 'tool-manager.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Services</p>
        <h1 class="admin-title">Tools &amp; Genaretor</h1>
        <p class="admin-sub">Every tool on the site in one place — usage, credit price and the maintenance switch.</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="pricing.php">শুধু দামের তালিকা</a>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-grid"/></svg></span>
        <span class="stat-text">
            <span class="k">সব টুল</span>
            <span class="v"><?= number_format(count($tools)) ?></span>
            <span class="s"><?= number_format($liveTools) ?> লাইভ</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-tag"/></svg></span>
        <span class="stat-text">
            <span class="k">দামযুক্ত টুল</span>
            <span class="v"><?= number_format($pricedTools) ?></span>
            <span class="s"><?= number_format(count($keyTool)) ?> প্রাইস কী</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pulse"/></svg></span>
        <span class="stat-text">
            <span class="k">মোট ব্যবহার</span>
            <span class="v"><?= number_format($totalCalls) ?></span>
            <span class="s"><?= number_format($totalOk) ?> সফল</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-wallet"/></svg></span>
        <span class="stat-text">
            <span class="k">সংগৃহীত ক্রেডিট</span>
            <span class="v"><?= number_format($totalCredits) ?></span>
            <span class="s">লেজার থেকে</span>
        </span>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেস unavailable — দাম এখন সেভ করা যাবে না, শুধু তালিকা দেখা যাবে।</div>
<?php endif; ?>

<div class="tm-layout">
    <aside class="tm-list-panel" aria-label="Tool list">
        <div class="tm-list-head">
            <label class="tm-search">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-search"/></svg>
                <input type="search" id="tmSearch" placeholder="টুল খুঁজুন..." autocomplete="off" aria-label="Search tools">
            </label>
            <div class="tm-chips" id="tmChips">
                <button type="button" class="tm-chip is-active" data-group="all">সব <span class="n"><?= number_format(count($tools)) ?></span></button>
                <?php foreach ($groupOrder as $groupKey => $groupMeta): ?>
                    <?php if ($groupCounts[$groupKey] === 0) continue; ?>
                    <button type="button" class="tm-chip" data-group="<?= e($groupKey) ?>"><?= e($groupMeta[0]) ?> <span class="n"><?= number_format($groupCounts[$groupKey]) ?></span></button>
                <?php endforeach; ?>
            </div>
            <div class="tm-list-tools">
                <select id="tmStatus" aria-label="Status">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="live">লাইভ</option>
                    <option value="missing">ফাইল নেই</option>
                    <option value="priced">দামযুক্ত</option>
                    <option value="free">ফ্রি</option>
                </select>
                <span class="tm-count" id="tmCount"><?= number_format(count($tools)) ?> টুল</span>
            </div>
        </div>
        <div class="tm-list-scroll" id="tmList">
            <?php foreach ($groupOrder as $groupKey => $groupMeta): ?>
                <?php if (empty($grouped[$groupKey])) continue; ?>
                <div class="tm-group" data-group="<?= e($groupKey) ?>">
                    <p class="tm-group-label"><?= e($groupMeta[0]) ?></p>
                    <?php foreach ($grouped[$groupKey] as $index): ?>
                        <?php
                        $tool = $tools[$index];
                        $badge = $tool['badge'];
                        ?>
                        <a class="tm-item<?= $index === $selectedIndex ? ' is-active' : '' ?>"
                           href="tool-manager.php?tool=<?= e((string) $tool['slug']) ?>"
                           data-slug="<?= e((string) $tool['slug']) ?>"
                           data-name="<?= e(strtolower((string) $tool['name'] . ' ' . $tool['cat'] . ' ' . $tool['slug'])) ?>"
                           data-group="<?= e($groupKey) ?>"
                           data-status="<?= $tool['live'] ? 'live' : 'missing' ?>"
                           data-priced="<?= $tool['has_price'] ? 'priced' : 'free' ?>">
                            <span class="tm-item-icon" aria-hidden="true">
                                <svg class="icon" viewBox="0 0 24 24"><use href="#<?= e(admin_tool_icon((string) $tool['cat'])) ?>"/></svg>
                            </span>
                            <span class="tm-item-text">
                                <span class="tm-item-name"><?= e((string) $tool['name']) ?></span>
                                <span class="tm-item-meta"><?= e((string) $tool['cat']) ?> · <?= number_format((int) $tool['calls']) ?> ব্যবহার</span>
                            </span>
                            <span class="tm-item-badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <p class="tm-list-empty" id="tmEmpty" hidden>কোনো টুল মেলেনি।</p>
        </div>
    </aside>

    <section class="tm-detail" id="tool-detail" data-slug="<?= e($selectedSlug) ?>">
        <header class="tm-detail-head">
            <span class="tm-detail-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24"><use href="#<?= e(admin_tool_icon((string) $selected['cat'])) ?>"/></svg>
            </span>
            <div class="tm-detail-title">
                <p class="kicker"><?= e((string) $selected['cat']) ?></p>
                <h2><?= e((string) $selected['name']) ?></h2>
                <p class="admin-sub"><code><?= e((string) $selected['check']) ?></code></p>
            </div>
            <span class="pill <?= $selected['live'] ? 'pill-approved' : 'pill-rejected' ?>"><?= $selected['live'] ? 'live' : 'missing' ?></span>
            <div class="tm-detail-actions">
                <a class="btn btn-primary btn-sm" href="<?= e((string) $selected['url']) ?>" target="_blank" rel="noopener">ভিজিট</a>
            </div>
        </header>

        <div class="tm-metrics">
            <div class="tm-metric">
                <span>মোট ব্যবহার</span>
                <strong><?= number_format((int) $selected['calls']) ?></strong>
            </div>
            <div class="tm-metric">
                <span>সফল</span>
                <strong><?= number_format((int) $selected['ok_calls']) ?></strong>
                <small><?= $selectedSuccess ?>%</small>
            </div>
            <div class="tm-metric">
                <span>সংগৃহীত ক্রেডিট</span>
                <strong><?= number_format((int) $selected['credits']) ?></strong>
            </div>
            <div class="tm-metric">
                <span>শেষ ব্যবহার</span>
                <strong class="is-date"><?= $selected['last_use'] !== '' ? e(substr((string) $selected['last_use'], 0, 16)) : '—' ?></strong>
            </div>
        </div>

        <div class="tm-section">
            <div class="tm-section-head">
                <h3>ক্রেডিট ও অ্যাক্সেস</h3>
                <span class="count"><?= number_format(count($selected['price_rows'])) ?> key · <?= number_format($selectedActiveKeys) ?> চালু</span>
                <a class="panel-link" href="pricing.php">সব দাম</a>
            </div>
            <?php if ($selected['price_rows']): ?>
                <div class="tp-price-list">
                    <?php foreach ($selected['price_rows'] as $key => $row): ?>
                        <?= tm_price_row((string) $key, $row['name'], $row['price'], $row['active']) ?>
                    <?php endforeach; ?>
                </div>
                <p class="tm-hint">প্রতি ব্যবহারে দাম · Off = মেইনটেন্যান্স</p>
            <?php else: ?>
                <p class="tm-free">ফ্রি টুল — কোনো ক্রেডিট কাটা হয় না, তাই দাম সেট করার কিছু নেই।</p>
            <?php endif; ?>
        </div>

        <div class="tm-section">
            <div class="tm-section-head">
                <h3>শেষ ব্যবহার</h3>
                <span class="count">শেষ ১০</span>
                <a class="panel-link" href="transactions.php">লেজার</a>
            </div>
            <?php if (!$selectedRecent): ?>
                <div class="empty-state-sm">এই টুলে কোনো ব্যবহার এখনো লগ হয়নি।</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>ইউজার</th><th>কী</th><th>ফলাফল</th><th>বিস্তারিত</th><th>সময়</th></tr></thead>
                        <tbody>
                            <?php foreach ($selectedRecent as $row): ?>
                                <?php
                                $status = (string) $row['status'];
                                $cls = $status === 'ok' ? 'pill-approved' : (str_starts_with($status, 'denied') ? 'pill-pending' : 'pill-rejected');
                                ?>
                                <tr>
                                    <td><span class="cell-sub"><?= e((string) ($row['email'] ?? '—')) ?></span></td>
                                    <td>
                                        <span class="cell-name"><?= e($keyNames[(string) $row['tool_key']] ?? (string) $row['tool_key']) ?></span>
                                        <span class="cell-sub"><?= e((string) $row['tool_key']) ?></span>
                                    </td>
                                    <td><span class="pill <?= $cls ?>"><?= e($status) ?></span></td>
                                    <td><span class="cell-sub"><?= e((string) ($row['detail'] ?? '')) ?></span></td>
                                    <td><span class="cell-sub"><?= e((string) $row['created_at']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <footer class="tm-detail-foot">
            <span>এন্ট্রি ফাইল: <code><?= e((string) $selected['check']) ?></code></span>
            <span><?= $selected['live'] ? 'ফাইল আছে' : 'ফাইল পাওয়া যায়নি' ?></span>
        </footer>
    </section>
</div>

<script>
(function () {
    var list   = document.getElementById('tmList');
    var search = document.getElementById('tmSearch');
    var status = document.getElementById('tmStatus');
    var chips  = Array.prototype.slice.call(document.querySelectorAll('.tm-chip'));
    var items  = Array.prototype.slice.call(document.querySelectorAll('.tm-item'));
    var groups = Array.prototype.slice.call(document.querySelectorAll('.tm-group'));
    var empty  = document.getElementById('tmEmpty');
    var count  = document.getElementById('tmCount');
    if (!list || !search || !items.length) return;

    try {
        var savedScroll = sessionStorage.getItem('tmListScroll');
        if (savedScroll !== null) list.scrollTop = parseInt(savedScroll, 10) || 0;
        list.addEventListener('scroll', function () {
            sessionStorage.setItem('tmListScroll', String(list.scrollTop));
        });
    } catch (e) {}

    var activeGroup = 'all';

    items.forEach(function (item) {
        item.addEventListener('click', function () {
            try { sessionStorage.setItem('tmPageScroll', String(window.scrollY)); } catch (e) {}
        });
    });

    function apply() {
        var q = search.value.trim().toLowerCase();
        var s = status ? status.value : '';
        var shown = 0;

        items.forEach(function (item) {
            var okName = q === '' || (item.getAttribute('data-name') || '').indexOf(q) !== -1;
            var okGroup = activeGroup === 'all' || item.getAttribute('data-group') === activeGroup;
            var okStatus = s === '' || item.getAttribute('data-status') === s || item.getAttribute('data-priced') === s;
            var show = okName && okGroup && okStatus;
            item.hidden = !show;
            if (show) shown++;
        });

        groups.forEach(function (group) {
            group.hidden = !group.querySelector('.tm-item:not([hidden])');
        });

        if (count) count.textContent = shown + ' টুল';
        if (empty) empty.hidden = shown !== 0;
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            activeGroup = chip.getAttribute('data-group') || 'all';
            chips.forEach(function (item) { item.classList.toggle('is-active', item === chip); });
            apply();
        });
    });

    search.addEventListener('input', apply);
    if (status) status.addEventListener('change', apply);
    apply();

    var params = new URLSearchParams(window.location.search);
    var slug = params.get('tool');
    if (slug && window.matchMedia('(min-width: 901px)').matches) {
        try {
            var pageY = sessionStorage.getItem('tmPageScroll');
            if (pageY !== null) {
                sessionStorage.removeItem('tmPageScroll');
                window.scrollTo(0, parseInt(pageY, 10) || 0);
            }
        } catch (e) {}
    }
    if (!slug && location.hash.indexOf('#tool-') === 0 && location.hash !== '#tool-detail') {
        location.replace('tool-manager.php?tool=' + encodeURIComponent(location.hash.slice(6)));
        return;
    }
    if (slug && window.matchMedia('(max-width: 900px)').matches) {
        var detail = document.getElementById('tool-detail');
        if (detail) detail.scrollIntoView({ block: 'start' });
    }

    document.addEventListener('repdoc:live-applied', function (event) {
        var badge = event.detail && event.detail.tmBadge;
        if (!badge || !badge.slug) return;
        var item = document.querySelector('.tm-item[data-slug="' + badge.slug + '"] .tm-item-badge');
        if (!item) return;
        item.textContent = badge.label;
        item.className = 'tm-item-badge ' + badge.class;
    });
})();
</script>

<?php admin_page_end(); ?>
