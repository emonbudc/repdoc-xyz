<?php
declare(strict_types=1);

/**
 * Repdoc — admin: Prottoyon Manager (H3 redesign, 2026-12-08).
 *
 * Certificate types with their real fees: the fee for every type
 * lives in the existing tool_prices store under its prottoyon_* key
 * (the same store admin/pricing.php used) — this page only gives it
 * the preview layout. Types with no price key show "মূল্য-কি নেই"
 * instead of inventing one. Below the types: the most recent issued
 * certificates with the log's own revoke / restore action.
 *
 * Group 14 fresh redo, 2026-12-11: markup rebuilt on the shared
 * components (.admin-page-head, .stat-grid/.stat-card, .panel,
 * .adm-mgr-row/.adm-mgr-icon/.adm-mgr-side, .adm-price-form,
 * .adm-switch, .adm-chip, .admin-table + card-rows, .admin-empty,
 * .admin-chip-status, .btn-danger as the red-tint revoke); fee and
 * revoke/restore forms are data-live (shell handler) with a JSON
 * branch returning the fresh form / row for in-place replace, POST
 * → flash → redirect kept as the no-JS fallback; the switch submits
 * via requestSubmit() so the live handler sees the submit event.
 * Backend logic, queries and permissions unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/genaretor/prottoyon/types.php';

$db     = repdoc_db();
$prices = tool_prices();
$types  = prottoyon_all_types();

// ── Fee save (existing store, same validation as pricing.php) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db && (string) ($_POST['form'] ?? '') === 'fee') {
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
                    'selector' => '#pm-fee-' . preg_replace('/[^a-z0-9_-]/i', '-', $key),
                    'html'     => pm_fee_form($key, $fresh[$key], (string) ($fresh[$key]['name'] ?? $key)),
                ];
            }
        }
        admin_live_json($payload + admin_live_counters($db));
    }
    redirect('prottoyon-manager.php');
}

// ── Revoke / restore (same action + table as admin/prottoyon.php) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db && (string) ($_POST['form'] ?? '') === 'log') {
    $rid = 0;
    $logUpdated = false;
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি।');
    } else {
        $rid = (int) ($_POST['id'] ?? 0);
        $act = (string) ($_POST['act'] ?? '');
        if ($rid > 0 && in_array($act, ['revoke', 'restore'], true)) {
            try {
                $db->prepare("UPDATE document_logs SET status = ? WHERE id = ? AND tool_key LIKE 'prottoyon!_%' ESCAPE '!'")
                   ->execute([$act === 'revoke' ? 'revoked' : 'valid', $rid]);
                $logUpdated = true;
                flash_set('ok', $act === 'revoke' ? 'সনদ বাতিল হয়েছে।' : 'সনদ পুনর্বহাল হয়েছে।');
            } catch (Throwable $e) {
                flash_set('error', 'আপডেট হয়নি।');
            }
        }
    }
    if (admin_live_request()) {
        $flash = flash_get();
        $ok    = ($flash['type'] ?? 'ok') !== 'error' && ($logUpdated || $flash !== null);
        $payload = [
            'ok'      => $ok,
            'message' => (string) ($flash['message'] ?? ($ok ? 'সেভ হয়েছে।' : 'আপডেট হয়নি।')),
        ];
        if ($logUpdated && $rid > 0) {
            $st = $db->prepare('SELECT d.*, u.fullname, u.email FROM document_logs d
                                LEFT JOIN users u ON u.id = d.user_id WHERE d.id = ?');
            $st->execute([$rid]);
            $fresh = $st->fetch();
            if ($fresh) {
                $payload['replace'] = [
                    'selector' => '#pm-log-' . $rid,
                    'html'     => pm_log_row($fresh, $types),
                ];
            }
        }
        admin_live_json($payload + admin_live_counters($db));
    }
    redirect('prottoyon-manager.php');
}

/** Resolve a type's price row: prottoyon_<slug> or the underscore variant. */
function pm_price_row(array $prices, string $slug): ?array
{
    foreach (['prottoyon_' . $slug, 'prottoyon_' . str_replace('-', '_', $slug)] as $key) {
        if (isset($prices[$key])) {
            return ['key' => $key] + $prices[$key];
        }
    }
    return null;
}

/** One inline fee form (shared .adm-price-form + .adm-switch). */
function pm_fee_form(string $key, array $row, string $title): string
{
    $id = 'pm-fee-' . preg_replace('/[^a-z0-9_-]/i', '-', $key);
    ob_start();
    ?>
    <form class="adm-price-form" id="<?= e($id) ?>" method="post" action="prottoyon-manager.php" data-live data-price-name="<?= e($title) ?>" data-old-price="<?= (int) ($row['price'] ?? 0) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="fee">
        <input type="hidden" name="tool_key" value="<?= e($key) ?>">
        <input type="number" name="price" min="0" required step="1" value="<?= (int) ($row['price'] ?? 0) ?>" aria-label="<?= e($title) ?> — ফি (ক্রেডিট)">
        <span class="unit">ক্রেডিট</span>
        <label class="adm-switch" title="চালু / বন্ধ" aria-label="চালু / বন্ধ">
            <input type="checkbox" name="active" value="1"<?= (int) ($row['active'] ?? 0) === 1 ? ' checked' : '' ?> onchange="this.form.requestSubmit()">
            <span class="track"></span>
        </label>
        <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
    </form>
    <?php
    return (string) ob_get_clean();
}

/** One recent-certificate row (shared .admin-table + card-rows). */
function pm_log_row(array $row, array $types): string
{
    $tkey = preg_replace('/^prottoyon_/', '', (string) $row['tool_key']);
    $revoked = ($row['status'] ?? 'valid') === 'revoked';
    ob_start();
    ?>
    <tr id="pm-log-<?= (int) $row['id'] ?>">
        <td class="admin-cell-title wrap">
            <span class="cell-name"><?= e($row['fullname'] ?: ('#' . (int) $row['user_id'])) ?></span>
            <span class="cell-sub"><?= e((string) $row['email']) ?></span>
        </td>
        <td data-label="প্রত্যয়ন"><?= e($types[$tkey]['title'] ?? (string) $row['tool_key']) ?></td>
        <td data-label="সনদ নং"><span class="cell-sub"><?= e((string) ($row['cert_no'] ?? '')) ?: '—' ?></span></td>
        <td data-label="স্ট্যাটাস"><span class="admin-chip-status <?= $revoked ? 'is-revoked' : 'is-approved' ?>"><?= $revoked ? 'বাতিল' : 'বৈধ' ?></span></td>
        <td data-label="সময়"><span class="cell-sub"><?= e((string) $row['created_at']) ?></span></td>
        <td class="admin-actions">
            <span class="admin-row-actions">
                <a class="btn btn-secondary btn-sm" href="prottoyon-view.php?id=<?= (int) $row['id'] ?>" target="_blank" rel="noopener">দেখুন</a>
                <form method="post" action="prottoyon-manager.php" data-live>
                    <?= csrf_field() ?>
                    <input type="hidden" name="form" value="log">
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <input type="hidden" name="act" value="<?= $revoked ? 'restore' : 'revoke' ?>">
                    <button type="submit" class="btn <?= $revoked ? 'btn-secondary' : 'btn-danger' ?> btn-sm" data-confirm="<?= $revoked ? 'সনদটি পুনর্বহাল করবেন?' : 'সনদটি বাতিল করবেন?' ?>"><?= $revoked ? 'পুনর্বহাল' : 'বাতিল' ?></button>
                </form>
            </span>
        </td>
    </tr>
    <?php
    return (string) ob_get_clean();
}

// ── Recent issued certificates ──
$recent = [];
if ($db) {
    try {
        $st = $db->query("SELECT d.*, u.fullname, u.email FROM document_logs d
                          LEFT JOIN users u ON u.id = d.user_id
                          WHERE d.tool_key LIKE 'prottoyon!_%' ESCAPE '!'
                          ORDER BY d.id DESC LIMIT 10");
        $recent = $st ? $st->fetchAll() : [];
    } catch (Throwable $e) {
        $recent = [];
    }
}

// ── Mini stat cards (shared .stat-grid): totals from the rows above ──
$pmPriced = 0;
$pmActive = 0;
foreach ($types as $slug => $t) {
    $pr = pm_price_row($prices, (string) $slug);
    if ($pr) {
        $pmPriced++;
        if ((int) ($pr['active'] ?? 0) === 1) $pmActive++;
    }
}

admin_page_start('প্রত্যয়ন ম্যানেজার', 'prottoyon-manager.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">প্রত্যয়ন</p>
        <h1 class="admin-title">প্রত্যয়ন ম্যানেজার</h1>
        <p class="admin-sub">সব প্রত্যয়নের ধরন, ফি ও চালু/বন্ধ অবস্থা — ফি বসে বিদ্যমান প্রাইস ব্যবস্থাতেই (prottoyon_* কী)।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="prottoyon.php">সম্পূর্ণ লগ</a>
</div>

<div class="stat-grid stat-grid-3">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">verified</span></span>
        <span class="stat-text">
            <span class="k">সব ধরন</span>
            <span class="v"><?= number_format(count($types)) ?></span>
            <span class="s"><?= number_format($pmPriced) ?>টিতে ফি আছে</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">sell</span></span>
        <span class="stat-text">
            <span class="k">ফি চালু</span>
            <span class="v"><?= number_format($pmActive) ?></span>
            <span class="s">মোট <?= number_format($pmPriced) ?>টি ফি</span>
        </span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><span class="material-icons">history</span></span>
        <span class="stat-text">
            <span class="k">সাম্প্রতিক ইস্যু</span>
            <span class="v"><?= number_format(count($recent)) ?></span>
            <span class="s">শেষ ১০-এর মধ্যে</span>
        </span>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেস unavailable — ফি এখন সেভ করা যাবে না।</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">প্রত্যয়নের ধরন <span class="count"><?= count($types) ?>টি</span>
        <a class="panel-link" href="all-prottoyons.php">সব প্রত্যয়ন (কার্ড)</a>
    </div>
    <div class="adm-mgr-list">
        <?php foreach ($types as $slug => $t): ?>
            <?php $row = pm_price_row($prices, (string) $slug); ?>
            <div class="adm-mgr-row">
                <span class="adm-mgr-icon" aria-hidden="true"><span class="material-icons">verified</span></span>
                <div class="adm-mgr-main">
                    <div class="adm-mgr-name"><?= e((string) ($t['title'] ?? $slug)) ?></div>
                    <div class="adm-mgr-sub"><?= e((string) ($t['title_en'] ?? '')) ?><?= !empty($t['legacy']) ? ' · পুরাতন' : '' ?><?= $row ? ' · ' . e($row['key']) : '' ?></div>
                </div>
                <div class="adm-mgr-side">
                    <?php if ($row): ?>
                        <?= pm_fee_form($row['key'], $row, (string) ($t['title'] ?? $slug)) ?>
                    <?php else: ?>
                        <span class="adm-chip adm-chip-sub-off">মূল্য-কি নেই</span>
                    <?php endif; ?>
                    <a class="btn btn-primary btn-sm" href="../genaretor/prottoyon/" target="_blank" rel="noopener">খুলুন</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">সাম্প্রতিক ইস্যু করা প্রত্যয়ন <span class="count">শেষ <?= count($recent) ?></span>
        <a class="panel-link" href="prottoyon.php">Prottoyon Log</a>
    </div>
    <?php if (!$recent): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">verified</span></div>
            <div class="ae-title">এখনো কোনো প্রত্যয়ন ইস্যু হয়নি</div>
            <div class="ae-text">প্রত্যয়ন ইস্যু হলে সাম্প্রতিক তালিকায় এখানে দেখা যাবে।</div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>ব্যবহারকারী</th><th>প্রত্যয়ন</th><th>সনদ নং</th><th>স্ট্যাটাস</th><th>সময়</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $row): ?>
                    <?= pm_log_row($row, $types) ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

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
