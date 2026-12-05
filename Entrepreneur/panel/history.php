<?php
declare(strict_types=1);

/**
 * Repdoc — UDC panel: the operator's own document history.
 *
 * Mirrors admin → Document Logs, but every query is scoped to the signed-in
 * user. Photos, signatures, submitted form data, edits and deletes are not
 * exposed — the only action is re-downloading the generated PDF.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/genaretor/prottoyon/types.php';

$me = current_user();
$db = repdoc_db();
$types = prottoyon_all_types();

$toolLabels = [
    'birth_generator' => 'জন্ম নিবন্ধন',
    'death_generator' => 'মৃত্যু নিবন্ধন',
    'nid'             => 'জাতীয় পরিচয়পত্র (NID)',
    'smartnid'        => 'স্মার্ট NID',
    'cvmaker'         => 'সিভি মেকার',
    'prottoyon'       => 'প্রত্যয়ন',
];

$limit = 5;

$rows  = [];
$total = 0;

if ($db) {
    try {
        $st = $db->prepare("SELECT history_limit FROM entrepreneur_apps WHERE email = ? AND status = 'approved' ORDER BY id DESC LIMIT 1");
        $st->execute([(string) $me['email']]);
        $savedLimit = $st->fetchColumn();
        if ($savedLimit !== false) $limit = max(1, min(500, (int) $savedLimit));

        $st = $db->prepare('SELECT * FROM document_logs WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit);
        $st->execute([$me['id']]);
        $rows = $st->fetchAll();

        $st = $db->prepare('SELECT COUNT(*) FROM document_logs WHERE user_id = ?');
        $st->execute([$me['id']]);
        $total = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $dbErr = $e->getMessage();
        $db = null;
    }
}

/** Human label for a log row, including the prottoyon certificate type. */
function udc_history_label(array $row, array $types, array $toolLabels): string
{
    $key = (string) ($row['tool_key'] ?? '');
    if (str_starts_with($key, 'prottoyon_')) {
        $type = substr($key, strlen('prottoyon_'));
        return (string) ($types[$type]['title'] ?? $toolLabels['prottoyon']);
    }
    return (string) ($toolLabels[$key] ?? $key);
}

/** Applicant name stored with the log (English first, then Bengali). */
function udc_history_name(array $row): string
{
    $key = (string) ($row['tool_key'] ?? '');

    if (str_starts_with($key, 'prottoyon_')) {
        $data = prottoyon_decode_row($row);
        $name = prottoyon_value($data, 'personal.name_en', '');
        if ($name === '') $name = prottoyon_value($data, 'personal.name_bn', '');
        return $name;
    }

    $data = [];
    if (!empty($row['data'])) {
        $decoded = json_decode((string) $row['data'], true);
        if (is_array($decoded)) $data = $decoded;
    }
    foreach (['name_en', 'full_name', 'name', 'name_bn'] as $field) {
        $value = $data[$field] ?? '';
        if (is_scalar($value) && trim((string) $value) !== '') return trim((string) $value);
    }
    return '';
}

/** PDF re-download link — no other detail is exposed from this page. */
function udc_history_pdf_link(array $row): string
{
    $key = (string) ($row['tool_key'] ?? '');
    $id  = (int) ($row['id'] ?? 0);

    if (str_starts_with($key, 'prottoyon_')) {
        return repdoc_url('Entrepreneur/panel/view.php?id=' . $id);
    }

    $map = [
        'birth_generator' => 'genaretor/birth/output.php',
        'death_generator' => 'genaretor/death/output.php',
        'nid'             => 'genaretor/nid/index.php',
        'smartnid'        => 'genaretor/smartnid/output.php',
    ];
    if (!isset($map[$key])) return '';
    $ver = @filemtime(dirname(__DIR__, 2) . '/' . $map[$key]) ?: 0;
    return repdoc_url($map[$key] . '?log=' . $id . '&v=' . $ver);
}

udc_page_start('History', 'history.php');
udc_notice();
?>

<div class="admin-page-head">
    <div>
        <h1 class="admin-title">History</h1>
        <p class="admin-sub">সর্বমোট <?= e(prottoyon_bn_digits(number_format($total))) ?>টি রেকর্ড — সর্বশেষ <?= e(prottoyon_bn_digits(number_format($limit))) ?>টি দেখানো হচ্ছে।</p>
        <p class="udc-note">শুধু PDF ডাউনলোড করা যাবে — ছবি, স্বাক্ষর ও বিস্তারিত তথ্য এখানে দেখানো হয় না।</p>
    </div>
</div>

<?php if (!$db): ?>
    <div class="alert alert-error" role="alert">ডেটাবেস পাওয়া যাচ্ছে না।<?= isset($dbErr) && $dbErr !== '' ? ' (' . e($dbErr) . ')' : '' ?></div>
<?php else: ?>

<div class="panel">
    <div class="panel-head">আমার রেকর্ড <span class="count"><?= count($rows) ?>টি</span></div>
    <?php if (!$rows): ?>
        <div class="empty-state-sm">কোনো রেকর্ড পাওয়া যায়নি।</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>#</th><th>ধরন</th><th>রেফারেন্স</th><th>নাম</th><th>সময়</th><th>PDF</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $pdf = udc_history_pdf_link($row); ?>
                    <tr>
                        <td class="cell-sub"><?= (int) $row['id'] ?></td>
                        <td>
                            <span class="pill pill-approved"><?= e(udc_history_label($row, $types, $toolLabels)) ?></span>
                            <?php if (str_starts_with((string) $row['tool_key'], 'prottoyon_') && (int) (prottoyon_decode_row($row)['v'] ?? 1) < 2): ?>
                                <span class="pill">পুরাতন</span>
                            <?php endif; ?>
                        </td>
                        <td class="balance"><?= e((string) ($row['ref'] ?? '')) ?: '—' ?></td>
                        <td><?= e(udc_history_name($row)) ?: '—' ?></td>
                        <td class="cell-sub"><?= e((string) $row['created_at']) ?></td>
                        <td style="white-space:nowrap">
                            <?php if ($pdf !== ''): ?>
                                <a class="btn btn-primary btn-sm" href="<?= e($pdf) ?>" target="_blank" rel="noopener">PDF</a>
                            <?php else: ?>
                                <span class="cell-sub">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>
<?php udc_page_end(); ?>
