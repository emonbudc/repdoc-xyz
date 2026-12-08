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
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/genaretor/prottoyon/types.php';

$db     = repdoc_db();
$prices = tool_prices();
$types  = prottoyon_all_types();

// ── Fee save (existing store, same validation as pricing.php) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db && (string) ($_POST['form'] ?? '') === 'fee') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Security token mismatch — please try again.');
    } else {
        $key    = (string) ($_POST['tool_key'] ?? '');
        $price  = max(0, (int) ($_POST['price'] ?? 0));
        $active = isset($_POST['active']);
        if ($key === '' || !array_key_exists($key, repdoc_default_tools())) {
            flash_set('error', 'Unknown tool.');
        } elseif (set_tool_price($key, $price, $active)) {
            flash_set('ok', ($prices[$key]['name'] ?? $key) . ' — ' . number_format($price) . ' ক্রেডিট · ' . ($active ? 'চালু' : 'বন্ধ'));
        } else {
            flash_set('error', 'সেভ করা যায়নি — ডেটাবেস unavailable।');
        }
    }
    redirect('prottoyon-manager.php');
}

// ── Revoke / restore (same action + table as admin/prottoyon.php) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db && (string) ($_POST['form'] ?? '') === 'log') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি।');
    } else {
        $rid = (int) ($_POST['id'] ?? 0);
        $act = (string) ($_POST['act'] ?? '');
        if ($rid > 0 && in_array($act, ['revoke', 'restore'], true)) {
            try {
                $db->prepare("UPDATE document_logs SET status = ? WHERE id = ? AND tool_key LIKE 'prottoyon!_%' ESCAPE '!'")
                   ->execute([$act === 'revoke' ? 'revoked' : 'valid', $rid]);
                flash_set('ok', $act === 'revoke' ? 'সনদ বাতিল হয়েছে।' : 'সনদ পুনর্বহাল হয়েছে।');
            } catch (Throwable $e) {
                flash_set('error', 'আপডেট হয়নি।');
            }
        }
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

admin_page_start('প্রত্যয়ন ম্যানেজার', 'prottoyon-manager.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">Prottoyon</p>
        <h1 class="admin-title">প্রত্যয়ন ম্যানেজার</h1>
        <p class="admin-sub">সব প্রত্যয়নের ধরন, ফি ও চালু/বন্ধ অবস্থা — ফি বসে বিদ্যমান প্রাইস ব্যবস্থাতেই (prottoyon_* কী)।</p>
    </div>
    <a class="btn btn-secondary btn-sm" href="prottoyon.php">সম্পূর্ণ লগ</a>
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
                        <form class="adm-price-form" method="post" action="prottoyon-manager.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form" value="fee">
                            <input type="hidden" name="tool_key" value="<?= e($row['key']) ?>">
                            <input type="number" name="price" min="0" step="1" value="<?= (int) $row['price'] ?>" aria-label="<?= e((string) ($t['title'] ?? $slug)) ?> — ফি (ক্রেডিট)">
                            <span class="unit">ক্রেডিট</span>
                            <label class="adm-switch" title="চালু / বন্ধ">
                                <input type="checkbox" name="active" value="1"<?= (int) $row['active'] === 1 ? ' checked' : '' ?> onchange="this.form.submit()">
                                <span class="track"></span>
                            </label>
                            <button type="submit" class="btn btn-secondary btn-sm">সেভ</button>
                        </form>
                    <?php else: ?>
                        <span class="adm-chip adm-chip-sub-off">মূল্য-কি নেই</span>
                    <?php endif; ?>
                    <a class="btn btn-primary btn-sm" href="../genaretor/prottoyon/" target="_blank" rel="noopener">খুলুন</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel" style="margin-top:14px">
    <div class="panel-head">সাম্প্রতিক ইস্যু করা প্রত্যয়ন <span class="count">শেষ <?= count($recent) ?></span>
        <a class="panel-link" href="prottoyon.php">Prottoyon Log</a>
    </div>
    <?php if (!$recent): ?>
        <div class="empty-state-sm">এখনো কোনো প্রত্যয়ন ইস্যু হয়নি।</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>ব্যবহারকারী</th><th>প্রত্যয়ন</th><th>সনদ নং</th><th>স্ট্যাটাস</th><th>সময়</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $row): ?>
                    <?php $tkey = preg_replace('/^prottoyon_/', '', (string) $row['tool_key']); ?>
                    <tr>
                        <td>
                            <span class="cell-name"><?= e($row['fullname'] ?: ('#' . (int) $row['user_id'])) ?></span>
                            <span class="cell-sub"><?= e((string) $row['email']) ?></span>
                        </td>
                        <td><?= e($types[$tkey]['title'] ?? (string) $row['tool_key']) ?></td>
                        <td class="cell-sub"><?= e((string) ($row['cert_no'] ?? '')) ?: '—' ?></td>
                        <td>
                            <?php if (($row['status'] ?? 'valid') === 'revoked'): ?>
                                <span class="pill pill-rejected">বাতিল</span>
                            <?php else: ?>
                                <span class="pill pill-approved">বৈধ</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-sub"><?= e((string) $row['created_at']) ?></td>
                        <td style="white-space:nowrap">
                            <a class="btn btn-secondary btn-sm" href="prottoyon-view.php?id=<?= (int) $row['id'] ?>" target="_blank" rel="noopener">View</a>
                            <form method="post" action="prottoyon-manager.php" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form" value="log">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <input type="hidden" name="act" value="<?= ($row['status'] ?? 'valid') === 'revoked' ? 'restore' : 'revoke' ?>">
                                <button type="submit" class="btn btn-sm" onclick="return confirm('নিশ্চিত?')"><?= ($row['status'] ?? 'valid') === 'revoked' ? 'Restore' : 'Revoke' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php admin_page_end(); ?>
