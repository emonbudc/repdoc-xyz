<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Tool Manager (Tools & Generator).
 *
 * Every tool on the site in one place: usage, credit price and the
 * maintenance switch, plus the BDRIS Tools detail extras (Fake
 * Server Down toggle, saved-applications review). Price saves are
 * data-live with in-place row + badge replace; POST → flash →
 * redirect is kept as the no-JS fallback.
 *
 * Group 14 fresh redo, 2026-12-11: markup rebuilt on the shared
 * components (.admin-page-head, .stat-grid/.stat-card, .tm-* list /
 * detail layout, .admin-table + card-rows, .admin-filterbar,
 * .admin-empty, .admin-chip-status, .adm-switch-row); the one
 * inline style (Fake Server Down label) is gone — the checkbox is
 * now a shared .adm-switch; status pills are the shared
 * .admin-chip-status (approved blue, pending amber, revoked red).
 * Backend logic, queries and permissions unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/bdris_tools.php';
require_once dirname(__DIR__) . '/src/bdris_apps.php';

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
        <form method="post" action="tool-manager.php" data-live class="tp-price-form" data-price-name="<?= e($name) ?>" data-old-price="<?= $price ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="tool_key" value="<?= e($key) ?>">
            <input type="number" name="price" min="0" required step="1" value="<?= $price ?>"
                   aria-label="<?= e($name) ?> — প্রতি ব্যবহারে ক্রেডিট">
            <label class="tp-price-active adm-switch" title="চালু / বন্ধ" aria-label="চালু / বন্ধ">
                <input type="checkbox" name="active" value="1"<?= $active ? ' checked' : '' ?>>
                <span class="track"></span>
            </label>
            <span class="admin-chip-status <?= $active ? 'is-approved' : 'is-revoked' ?>"><?= $active ? 'চালু' : 'বন্ধ' ?></span>
            <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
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
            ? ['label' => number_format((int) $row['price']) . ' ক্রেডিট', 'class' => 'is-paid']
            : ['label' => 'ফ্রি', 'class' => 'is-free'];
    }

    return $active === count($rows)
        ? ['label' => count($rows) . 'টি কী', 'class' => 'is-multi']
        : ['label' => $active . '/' . count($rows) . 'টি কী', 'class' => 'is-off'];
}

function tm_group_meta(string $url): array
{
    return match (admin_tool_folder($url)) {
        'genaretor' => ['genaretor', 'জেনারেটর', 'a-layout'],
        'tools'     => ['tools', 'টুলস', 'a-grid'],
        ''          => ['admin', 'অ্যাডমিন', 'a-lock'],
        default     => ['pages', 'পেজ', 'a-file'],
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

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'fake_down') {
    // BDRIS Tools "Fake Server Down" toggle (lives in this tool's detail).
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
    } else {
        $fdOn = !empty($_POST['fake_down']);
        if (bdris_tools_settings_save(['fake_down' => $fdOn])) {
            flash_set('ok', $fdOn
                ? 'ফেক সার্ভার ডাউন চালু করা হয়েছে।'
                : 'ফেক সার্ভার ডাউন বন্ধ করা হয়েছে — এখন সবাই স্বাভাবিকভাবে OTP পাঠাতে পারবে।');
        } else {
            flash_set('error', 'সেটিং সংরক্ষণ করা যায়নি — আবার চেষ্টা করুন।');
        }
    }
    if (admin_live_request()) {
        $flash = flash_get();
        $ok    = ($flash['type'] ?? 'ok') !== 'error';
        admin_live_json([
            'ok'      => $ok,
            'message' => (string) ($flash['message'] ?? ($ok ? 'সেভ হয়েছে।' : 'সেভ হয়নি।')),
        ] + admin_live_counters($db));
    }
    redirect('tool-manager.php?tool=bdris-tools');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $key    = (string) ($_POST['tool_key'] ?? '');
    $priceEmpty = !isset($_POST['price']) || trim((string) $_POST['price']) === '';
    $price  = $priceEmpty ? -1 : max(0, (int) $_POST['price']);
    $active = isset($_POST['active']);

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — আবার চেষ্টা করুন।');
    } elseif (!isset($keyTool[$key])) {
        flash_set('error', 'অজানা মূল্য-কী।');
    } elseif ($priceEmpty) {
        flash_set('error', 'মূল্য খালি রাখা যাবে না — ফ্রি করতে 0 লিখুন।');
    } elseif ($db && set_tool_price($key, $price, $active)) {
        flash_set('ok', ($prices[$key]['name'] ?? $key) . ' — ' . number_format($price) . ' ক্রেডিট · ' . ($active ? 'চালু' : 'বন্ধ'));
    } else {
        flash_set('error', 'সেভ করা যায়নি — ডেটাবেস পাওয়া যাচ্ছে না।');
    }

    if (admin_live_request()) {
        $flash = flash_get();
        $ok    = ($flash['type'] ?? 'ok') !== 'error';
        $payload = [
            'ok'      => $ok,
            'message' => (string) ($flash['message'] ?? ($ok ? 'সেভ হয়েছে।' : 'সেভ হয়নি।')),
        ];
        if (!$ok && $priceEmpty) $payload['field'] = 'price';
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

// BDRIS Tools detail extras: Fake Server Down state + the per-user
// saved-applications review (moved here from the old admin/bdris-tools.php
// page on 2026-12-01 — everything for a tool lives in the Tool Manager).
$tmApps = null;
if ($selectedSlug === 'bdris-tools') {
    // Saved applications have ONE home: the main tree's
    // tools/bdris-tools/cache/apps/index.json. The tools subdomain
    // reaches the same physical file through its docroot symlink
    // (tools.repdoc.xyz/tools -> public_html/tools, live-verified
    // 2026-12-08), so this single read serves both domains.
    // The index is a map keyed by application key; rows carry
    // name_bn/name_en and submitted_iso/submitted_at (no 'key',
    // 'person_name' or 'saved_at' fields inside the rows).
    $appRows = [];
    foreach (bt_apps_index() as $k => $r) {
        if (!is_array($r)) continue;
        $key = (string) ($r['key'] ?? $k);
        if ($key === '') continue;
        $appRows[] = [
            'key'         => $key,
            'kind'        => (string) ($r['kind'] ?? ''),
            'person_name' => (string) (($r['name_bn'] ?? '') !== '' ? $r['name_bn'] : ($r['name_en'] ?? '')),
            'saved_at'    => (string) (($r['submitted_iso'] ?? '') !== '' ? $r['submitted_iso'] : ($r['submitted_at'] ?? '')),
            'user_id'     => (int) ($r['user_id'] ?? 0),
            'user_name'   => (string) ($r['user_name'] ?? ''),
        ];
    }
    usort($appRows, static fn($a, $b) => strcmp((string) $b['saved_at'], (string) $a['saved_at']));
    if ($db) {
        try {
            $names = [];
            foreach ($db->query('SELECT id, fullname, email FROM users') as $u) {
                $names[(int) $u['id']] = trim((string) ($u['fullname'] ?? '')) !== '' ? (string) $u['fullname'] : (string) $u['email'];
            }
            foreach ($appRows as &$r) {
                if ($r['user_name'] === '' && isset($names[$r['user_id']])) $r['user_name'] = $names[$r['user_id']];
            }
            unset($r);
        } catch (Throwable $e) {
            // Stored snapshots still label the rows.
        }
    }
    $owners = [];
    foreach ($appRows as $r) {
        $uid = $r['user_id'];
        if (!isset($owners[$uid])) {
            $owners[$uid] = ['name' => $r['user_name'] !== '' ? $r['user_name'] : ('User #' . $uid), 'count' => 0];
        }
        $owners[$uid]['count']++;
    }
    uasort($owners, static fn($a, $b) => $b['count'] <=> $a['count']);
    $fUser = isset($_GET['user']) && $_GET['user'] !== '' ? (int) $_GET['user'] : null;
    $fKind = (string) ($_GET['kind'] ?? '');
    if (!in_array($fKind, ['birth', 'death', 'correction'], true)) $fKind = '';
    $shownApps = array_values(array_filter($appRows, static function ($r) use ($fUser, $fKind) {
        if ($fUser !== null && $r['user_id'] !== $fUser) return false;
        if ($fKind !== '' && $r['kind'] !== $fKind) return false;
        return true;
    }));
    $tmApps = [
        'all'      => $appRows,
        'owners'   => $owners,
        'shown'    => $shownApps,
        'fUser'    => $fUser,
        'fKind'    => $fKind,
        'fakeDown' => bdris_fake_down_enabled(),
    ];
}

$selectedActiveKeys = 0;
foreach ($selected['price_rows'] as $row) {
    if ($row['active']) $selectedActiveKeys++;
}
$selectedSuccess = $selected['calls'] > 0 ? (int) round($selected['ok_calls'] * 100 / $selected['calls']) : 0;

$groupOrder = [
    'genaretor' => ['Generator', 'a-layout'],
    'tools'     => ['Tools', 'a-grid'],
    'pages'     => ['Pages', 'a-file'],
    'admin'     => ['Admin', 'a-lock'],
];
$grouped = [];
foreach (array_keys($groupOrder) as $groupKey) $grouped[$groupKey] = [];
foreach ($tools as $index => $tool) $grouped[$tool['group'][0]][] = $index;
$groupCounts = array_map('count', $grouped);

admin_page_start('Tools & Generator', 'tool-manager.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">সেবা</p>
        <h1 class="admin-title">টুলস ও জেনারেটর</h1>
        <p class="admin-sub">সাইটের সব টুল এক জায়গায় — ব্যবহার, ক্রেডিট মূল্য ও মেইনটেন্যান্স সুইচ।</p>
    </div>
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
    <aside class="tm-list-panel" aria-label="টুলের তালিকা">
        <div class="tm-list-head">
            <label class="tm-search">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-search"/></svg>
                <input type="search" id="tmSearch" placeholder="টুল খুঁজুন..." autocomplete="off" aria-label="টুল খুঁজুন">
            </label>
            <div class="tm-chips" id="tmChips">
                <button type="button" class="tm-chip is-active" aria-pressed="true" data-group="all">সব <span class="n"><?= number_format(count($tools)) ?></span></button>
                <?php foreach ($groupOrder as $groupKey => $groupMeta): ?>
                    <?php if ($groupCounts[$groupKey] === 0) continue; ?>
                    <button type="button" class="tm-chip" data-group="<?= e($groupKey) ?>"><?= e($groupMeta[0]) ?> <span class="n"><?= number_format($groupCounts[$groupKey]) ?></span></button>
                <?php endforeach; ?>
            </div>
            <div class="tm-list-tools">
                <select id="tmStatus" aria-label="স্ট্যাটাস">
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
                                <span class="material-icons" aria-hidden="true"><?= e(admin_tool_icon((string) $tool['cat'])) ?></span>
                            </span>
                            <span class="tm-item-text">
                                <span class="tm-item-name"><?= e((string) $tool['name']) ?></span>
                                <span class="tm-item-meta"><?= e((string) $tool['cat']) ?> · <?= number_format((int) $tool['calls']) ?> ব্যবহার</span>
                            </span>
                            <?php $tmStatus = admin_tool_status($tool); ?>
                            <span class="tool-dot is-<?= e($tmStatus['state']) ?>" title="<?= e($tmStatus['title']) ?>" aria-label="<?= e($tmStatus['title']) ?>"></span>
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
                <span class="material-icons" aria-hidden="true"><?= e(admin_tool_icon((string) $selected['cat'])) ?></span>
            </span>
            <div class="tm-detail-title">
                <p class="kicker"><?= e((string) $selected['cat']) ?></p>
                <h2><?= e((string) $selected['name']) ?></h2>
                <p class="admin-sub"><code><?= e((string) $selected['check']) ?></code></p>
            </div>
            <span class="admin-chip-status <?= $selected['live'] ? 'is-approved' : 'is-revoked' ?>"><?= $selected['live'] ? 'লাইভ' : 'ফাইল নেই' ?></span>
            <?php $selStatus = admin_tool_status($selected); ?>
            <span class="tool-dot is-<?= e($selStatus['state']) ?>" title="<?= e($selStatus['title']) ?>" aria-label="<?= e($selStatus['title']) ?>"></span>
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
                <span class="count"><?= number_format(count($selected['price_rows'])) ?>টি কী · <?= number_format($selectedActiveKeys) ?> চালু</span>
            </div>
            <?php if ($selected['price_rows']): ?>
                <div class="tp-price-list">
                    <?php foreach ($selected['price_rows'] as $key => $row): ?>
                        <?= tm_price_row((string) $key, $row['name'], $row['price'], $row['active']) ?>
                    <?php endforeach; ?>
                </div>
                <p class="tm-hint">প্রতি ব্যবহারে দাম · বন্ধ = মেইনটেন্যান্স</p>
            <?php else: ?>
                <p class="tm-free">ফ্রি টুল — কোনো ক্রেডিট কাটা হয় না, তাই দাম সেট করার কিছু নেই।</p>
            <?php endif; ?>
        </div>

        <?php if ($tmApps !== null): ?>
        <div class="tm-section">
            <div class="tm-section-head">
                <h3>ফেক সার্ভার ডাউন</h3>
                <span class="count"><?= $tmApps['fakeDown'] ? 'চালু আছে' : 'বন্ধ আছে' ?></span>
            </div>
            <p class="tm-hint">চালু থাকলে OTP পাঠানোর সময় Entrepreneur ইউজাররা "BDRIS সার্ভার সাময়িকভাবে ডাউন আছে" বার্তা দেখবে — আসল OTP BDRIS-এ যাবে না। Admin-এর ক্ষেত্রে সবসময় স্বাভাবিক।</p>
            <form method="post" action="tool-manager.php?tool=bdris-tools" data-live>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="fake_down">
                <label class="field adm-switch-row">
                    <span class="adm-switch"><input type="checkbox" name="fake_down" value="1"<?= $tmApps['fakeDown'] ? ' checked' : '' ?>><span class="track" aria-hidden="true"></span></span>
                    <span class="adm-switch-text">ফেক সার্ভার ডাউন চালু রাখুন</span>
                </label>
                <p><button type="submit" class="btn btn-primary btn-sm">সংরক্ষণ করুন</button></p>
            </form>
        </div>

        <div class="tm-section">
            <div class="tm-section-head">
                <h3>সেভ করা আবেদনসমূহ</h3>
                <span class="count">মোট <?= number_format(count($tmApps['all'])) ?>টি</span>
            </div>
            <form method="get" action="tool-manager.php" class="admin-filterbar">
                <input type="hidden" name="tool" value="bdris-tools">
                <div class="field">
                    <label for="tmFUser">ইউজার</label>
                    <select id="tmFUser" name="user">
                        <option value="">সব ইউজার</option>
                        <?php foreach ($tmApps['owners'] as $uid => $o): ?>
                            <option value="<?= (int) $uid ?>"<?= $tmApps['fUser'] === (int) $uid ? ' selected' : '' ?>><?= e($o['name']) ?> (<?= number_format($o['count']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tmFKind">ধরন</label>
                    <select id="tmFKind" name="kind">
                        <option value="">সব</option>
                        <option value="birth"<?= $tmApps['fKind'] === 'birth' ? ' selected' : '' ?>>জন্ম</option>
                        <option value="death"<?= $tmApps['fKind'] === 'death' ? ' selected' : '' ?>>মৃত্যু</option>
                        <option value="correction"<?= $tmApps['fKind'] === 'correction' ? ' selected' : '' ?>>সংশোধন</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">ফিল্টার</button>
            </form>
            <?php if (!$tmApps['shown']): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">inbox</span></div>
                    <div class="ae-title">কোনো আবেদন পাওয়া যায়নি</div>
                    <div class="ae-text">এই ফিল্টারে কোনো সেভ করা আবেদন নেই — ফিল্টার বদলে আবার দেখুন।</div>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table admin-table--cards">
                        <thead><tr><th>নাম</th><th>ধরন</th><th>মালিক</th><th>সময়</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($tmApps['shown'] as $r): ?>
                                <?php $viewUrl = 'https://tools.repdoc.xyz/tools/bdris-tools/saved.php?id=' . rawurlencode($r['key']) . '&admin_view=1'; ?>
                                <tr>
                                    <td class="admin-cell-title wrap"><span class="cell-name"><?= e($r['person_name'] !== '' ? $r['person_name'] : '—') ?></span><span class="cell-sub"><?= e($r['key']) ?></span></td>
                                    <td data-label="ধরন"><?= $r['kind'] === 'death' ? 'মৃত্যু' : ($r['kind'] === 'correction' ? 'সংশোধন' : 'জন্ম') ?></td>
                                    <td data-label="মালিক"><span class="cell-name"><?= e($r['user_name'] !== '' ? $r['user_name'] : '—') ?></span><span class="cell-sub">#<?= (int) $r['user_id'] ?></span></td>
                                    <td data-label="সময়"><span class="cell-sub"><?= e($r['saved_at']) ?></span></td>
                                    <td class="admin-actions"><span class="admin-row-actions"><a href="<?= e($viewUrl) ?>" target="_blank" rel="noopener">দেখুন</a> · <a href="<?= e($viewUrl . '&print=1') ?>" target="_blank" rel="noopener">প্রিন্ট</a></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="tm-section">
            <div class="tm-section-head">
                <h3>শেষ ব্যবহার</h3>
                <span class="count">শেষ ১০</span>
                <a class="panel-link" href="transactions.php">লেজার</a>
            </div>
            <?php if (!$selectedRecent): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">history</span></div>
                    <div class="ae-title">কোনো ব্যবহার লগ হয়নি</div>
                    <div class="ae-text">এই টুলটি এখনো ব্যবহার হয়নি — প্রথম ব্যবহার এখানে দেখা যাবে।</div>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table admin-table--cards">
                        <thead><tr><th>ইউজার</th><th>কী</th><th>ফলাফল</th><th>বিস্তারিত</th><th>সময়</th></tr></thead>
                        <tbody>
                            <?php foreach ($selectedRecent as $row): ?>
                                <?php
                                $status = (string) $row['status'];
                                $cls = $status === 'ok' ? 'is-approved' : (str_starts_with($status, 'denied') ? 'is-pending' : 'is-revoked');
                                ?>
                                <tr>
                                    <td data-label="ইউজার"><span class="cell-sub"><?= e((string) ($row['email'] ?? '—')) ?></span></td>
                                    <td class="admin-cell-title wrap">
                                        <span class="cell-name"><?= e($keyNames[(string) $row['tool_key']] ?? (string) $row['tool_key']) ?></span>
                                        <span class="cell-sub"><?= e((string) $row['tool_key']) ?></span>
                                    </td>
                                    <td data-label="ফলাফল"><span class="admin-chip-status <?= $cls ?>"><?= e($status) ?></span></td>
                                    <td data-label="বিস্তারিত" class="wrap"><span class="cell-sub"><?= e((string) ($row['detail'] ?? '')) ?></span></td>
                                    <td data-label="সময়"><span class="cell-sub"><?= e((string) $row['created_at']) ?></span></td>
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
