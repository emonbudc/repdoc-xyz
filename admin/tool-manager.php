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

$db      = repdoc_db();
$prices  = tool_prices();
$tools   = admin_tool_registry();
$keyTool = [];

foreach ($tools as $index => &$tool) {
    $tool['live']       = is_file(__DIR__ . '/' . $tool['check']);
    $tool['price_rows'] = tm_price_rows($tool, $prices);
    $tool['keys']       = array_keys($tool['price_rows']);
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
            $payload['replace'] = [
                'selector' => '#' . tm_row_id($key),
                'html'     => tm_price_row(
                    $key,
                    (string) ($fresh[$key]['name'] ?? $key),
                    (int) ($fresh[$key]['price'] ?? 0),
                    (int) ($fresh[$key]['active'] ?? 1) === 1
                ),
            ];
        }
        admin_live_json($payload + admin_live_counters($db));
    }

    redirect('tool-manager.php');
}

$usage   = [];
$credits = [];
$recent  = [];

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
        $recent = $db->query('SELECT l.*, u.email FROM usage_log l
                              LEFT JOIN users u ON u.id = l.user_id
                              ORDER BY l.id DESC LIMIT 15')->fetchAll();
    } catch (Throwable $e) {
        $recent = [];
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

$categories = [];
foreach ($tools as $tool) {
    $categories[(string) $tool['cat']] = true;
}
ksort($categories);

$keyNames = [];
foreach ($tools as $tool) {
    foreach ($tool['price_rows'] as $key => $row) $keyNames[$key] = (string) $row['name'];
}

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

<div class="tm-toolbar">
    <label class="tm-search">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-search"/></svg>
        <input type="search" id="tmSearch" placeholder="টুল খুঁজুন..." autocomplete="off" aria-label="Search tools">
    </label>
    <select id="tmCategory" aria-label="Category">
        <option value="">সব ক্যাটাগরি</option>
        <?php foreach (array_keys($categories) as $cat): ?>
            <option value="<?= e(strtolower((string) $cat)) ?>"><?= e((string) $cat) ?></option>
        <?php endforeach; ?>
    </select>
    <select id="tmStatus" aria-label="Status">
        <option value="">সব স্ট্যাটাস</option>
        <option value="live">লাইভ</option>
        <option value="missing">ফাইল নেই</option>
        <option value="priced">দামযুক্ত</option>
        <option value="free">ফ্রি</option>
    </select>
    <span class="tm-count" id="tmCount"><?= number_format(count($tools)) ?> টুল</span>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেস unavailable — দাম এখন সেভ করা যাবে না, শুধু তালিকা দেখা যাবে।</div>
<?php endif; ?>

<div class="tm-grid" id="tmGrid">
    <?php foreach ($tools as $tool): ?>
        <?php
        $cat  = (string) $tool['cat'];
        $name = (string) $tool['name'];
        $url  = (string) $tool['url'];
        $keys = $tool['keys'];
        ?>
        <article class="tm-card" id="tool-<?= e((string) $tool['slug']) ?>"
                 data-name="<?= e(strtolower($name . ' ' . $cat . ' ' . (string) $tool['slug'])) ?>"
                 data-cat="<?= e(strtolower($cat)) ?>"
                 data-status="<?= $tool['live'] ? 'live' : 'missing' ?>"
                 data-priced="<?= $tool['has_price'] ? 'priced' : 'free' ?>">
            <header class="tm-card-head">
                <span class="tm-icon" aria-hidden="true">
                    <svg class="icon" viewBox="0 0 24 24"><use href="#<?= e(admin_tool_icon($cat)) ?>"/></svg>
                </span>
                <div class="tm-title">
                    <h2><?= e($name) ?></h2>
                    <p><?= e($cat) ?> · <code><?= e((string) $tool['check']) ?></code></p>
                </div>
                <span class="pill <?= $tool['live'] ? 'pill-approved' : 'pill-rejected' ?>"><?= $tool['live'] ? 'live' : 'missing' ?></span>
            </header>

            <div class="tm-stats">
                <span class="tm-stat"><strong><?= number_format((int) $tool['calls']) ?></strong> ব্যবহার</span>
                <span class="tm-stat"><strong><?= number_format((int) $tool['ok_calls']) ?></strong> সফল</span>
                <span class="tm-stat"><strong><?= number_format((int) $tool['credits']) ?></strong> ক্রেডিট</span>
                <span class="tm-stat tm-last">শেষ: <strong><?= $tool['last_use'] !== '' ? e((string) $tool['last_use']) : 'কখনো নয়' ?></strong></span>
            </div>

            <?php if ($keys): ?>
                <details class="tm-details"<?= count($keys) <= 4 ? ' open' : '' ?>>
                    <summary>
                        <span>ক্রেডিট ও অ্যাক্সেস</span>
                        <span class="count"><?= count($keys) ?> key</span>
                    </summary>
                    <div class="tp-price-list">
                        <?php foreach ($tool['price_rows'] as $key => $row): ?>
                            <?= tm_price_row((string) $key, $row['name'], $row['price'], $row['active']) ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php else: ?>
                <p class="tm-free">ফ্রি টুল — কোনো ক্রেডিট কাটা হয় না, তাই দাম সেট করার কিছু নেই।</p>
            <?php endif; ?>

            <footer class="tm-foot">
                <a class="btn btn-primary btn-sm" href="<?= e($url) ?>" target="_blank" rel="noopener">ভিজিট সাইট</a>
                <?php if ($keys): ?>
                    <span class="tm-hint">প্রতি ব্যবহারে দাম · Off = মেইনটেন্যান্স</span>
                <?php endif; ?>
            </footer>
        </article>
    <?php endforeach; ?>
</div>

<div class="tm-empty" id="tmEmpty" hidden>কোনো টুল মেলেনি।</div>

<div class="panel" style="margin-top:22px">
    <div class="panel-head">
        শেষ ব্যবহার
        <span class="count">শেষ ১৫</span>
        <a class="panel-link" href="transactions.php">লেজার</a>
    </div>
    <?php if (!$recent): ?>
        <div class="empty-state-sm" style="padding:18px 22px">কোনো ব্যবহার এখনো লগ হয়নি।</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>ইউজার</th><th>টুল</th><th>ফলাফল</th><th>বিস্তারিত</th><th>সময়</th></tr></thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <?php
                        $status = (string) $row['status'];
                        $cls = $status === 'ok' ? 'pill-approved' : (str_starts_with($status, 'denied') ? 'pill-pending' : 'pill-rejected');
                        $label = $keyNames[(string) $row['tool_key']] ?? (string) $row['tool_key'];
                        ?>
                        <tr>
                            <td><span class="cell-sub"><?= e((string) ($row['email'] ?? '—')) ?></span></td>
                            <td>
                                <span class="cell-name"><?= e($label) ?></span>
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

<script>
(function () {
    var search = document.getElementById('tmSearch');
    var cat    = document.getElementById('tmCategory');
    var status = document.getElementById('tmStatus');
    var grid   = document.getElementById('tmGrid');
    var empty  = document.getElementById('tmEmpty');
    var count  = document.getElementById('tmCount');
    if (!search || !cat || !status || !grid) return;

    var cards = Array.prototype.slice.call(grid.querySelectorAll('.tm-card'));

    function filter() {
        var q = search.value.trim().toLowerCase();
        var c = cat.value;
        var s = status.value;
        var shown = 0;

        cards.forEach(function (card) {
            var okName = q === '' || (card.getAttribute('data-name') || '').indexOf(q) !== -1;
            var okCat  = c === '' || card.getAttribute('data-cat') === c;
            var okStatus = s === '' || card.getAttribute('data-status') === s || card.getAttribute('data-priced') === s;
            var show = okName && okCat && okStatus;
            card.hidden = !show;
            if (show) shown++;
        });

        if (count) count.textContent = shown + ' টুল';
        if (empty) empty.hidden = shown !== 0;
    }

    search.addEventListener('input', filter);
    cat.addEventListener('change', filter);
    status.addEventListener('change', filter);

    function focusTool(slug) {
        if (!slug) return;
        var card = document.getElementById('tool-' + slug.replace(/^#?tool-/, ''));
        if (!card) return;
        card.hidden = false;
        card.querySelectorAll('details').forEach(function (d) { d.open = true; });
        card.classList.add('is-focus');
        card.scrollIntoView({ block: 'center' });
    }

    var params = new URLSearchParams(window.location.search);
    focusTool(params.get('tool') || window.location.hash);
})();
</script>

<?php admin_page_end(); ?>
