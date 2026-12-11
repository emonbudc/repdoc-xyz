<?php
declare(strict_types=1);

/**
 * Repdoc — admin: prottoyon certificate detail view.
 *
 * Group 11 admin-theme conversion, 2026-12-11: the not-found state is
 * rebuilt with the shared .admin-page-head + .panel + .admin-empty;
 * the revoke/restore action uses the shared .btn classes (same form
 * as admin/prottoyon.php, data-live) and the flash notice is passed
 * as plain text — the certificate's own .pv2-notice / .pack-notice /
 * legacy wrapper already carries the banner styling. No inline
 * styles. Backend logic unchanged.
 *
 * Scope note: a found record renders the certificate itself through
 * the shared prottoyon_render_saved() renderer (src/), which outputs
 * a standalone print document also used by the public generator and
 * the Entrepreneur panel — its markup lives outside this file, so
 * the panel / code-row conversion does not apply to it here.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/bootstrap.php';
repdoc_security_headers();

$id = (int) ($_GET['id'] ?? 0);
$row = null;
if ($id > 0 && repdoc_db()) {
    try {
        $st = repdoc_db()->prepare('SELECT * FROM document_logs WHERE id = ?');
        $st->execute([$id]);
        $candidate = $st->fetch();
        if ($candidate && str_starts_with((string) $candidate['tool_key'], 'prottoyon_')) $row = $candidate;
    } catch (Throwable $e) {}
}

if (!$row) {
    admin_page_start('Prottoyon', 'prottoyon.php');
    ?>
    <div class="admin-page-head">
        <div>
            <p class="kicker">Prottoyon</p>
            <h1 class="admin-title">Prottoyon</h1>
            <p class="admin-sub">প্রত্যয়নপত্রের বিস্তারিত — সনদ নম্বর, অবস্থা ও আবেদনকারীর তথ্য।</p>
        </div>
    </div>

    <div class="panel">
        <div class="panel-body">
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">search_off</span></div>
                <div class="ae-title">সনদ পাওয়া যায়নি।</div>
                <div class="ae-text">এই আইডির কোনো প্রত্যয়নপত্র নেই — তালিকা থেকে সঠিক সনদটি খুলুন।</div>
                <a class="btn btn-primary btn-sm" href="prottoyon.php">ফিরে যান</a>
            </div>
        </div>
    </div>
    <?php
    admin_page_end();
    exit;
}

$flash = flash_get();
$notice = '';
if ($flash) {
    // Plain text only: the certificate wrappers (.pv2-notice, .pack-notice,
    // legacy notice div) already carry the banner styling — the old inner
    // div only duplicated it inline.
    $notice = e((string) ($flash['message'] ?? ''));
}

$revoked = (($row['status'] ?? 'valid') === 'revoked');
$action = '<form method="post" action="' . e(repdoc_url('admin/prottoyon.php')) . '" data-live>'
    . csrf_field()
    . '<input type="hidden" name="id" value="' . (int) $row['id'] . '">'
    . '<input type="hidden" name="act" value="' . ($revoked ? 'restore' : 'revoke') . '">'
    . '<button type="submit" class="btn btn-sm ' . ($revoked ? 'btn-secondary' : 'btn-danger') . '" data-confirm="' . ($revoked ? 'সনদটি পুনর্বহাল করবেন?' : 'সনদটি বাতিল করবেন?') . '">' . ($revoked ? 'পুনর্বহাল' : 'বাতিল') . '</button>'
    . '</form>';

$options = [
    'back_url' => repdoc_url('admin/prottoyon.php'),
    'self_url' => repdoc_url('admin/prottoyon-view.php?id=' . (int) $row['id']),
    'lang' => (isset($_GET['lang']) && $_GET['lang'] === 'en') ? 'en' : 'bn',
    'notice' => $notice,
    'actions' => $action,
];
echo prottoyon_render_saved($row, $options);
