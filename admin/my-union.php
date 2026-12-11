<?php
declare(strict_types=1);

/**
 * Repdoc — admin: My Union, one page with tabs (H6 redesign, 2026-12-08;
 * Group 2 admin-theme conversion, 2026-12-11).
 *
 * ওভারভিউ / স্টাফ / ফাইলসমূহ — a single sidebar item. The staff tab
 * carries the chairman / members / grampolice details with their real
 * edit forms; the forms post to the original handler pages
 * (my-union-chairman.php etc.), which keep every POST action and now
 * redirect back here. The files tab summarises the existing file
 * store and opens the full file browser (my-union-files.php), which
 * shows this same tab bar. The document editor pages
 * (my-union-reports.php, my-union-offline-prottoyon.php) are not
 * touched by this redesign.
 *
 * Tabs use the shared .admin-pill-tab standard; tables use the shared
 * .admin-table + card-rows; all forms submit via data-live (the shell
 * handler) with the POST → flash → redirect path as the no-JS
 * fallback. No inline styles, no own style block.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/my_union.php';

$tab = (string) ($_GET['tab'] ?? 'overview');
if (!in_array($tab, ['overview', 'staff', 'files'], true)) $tab = 'overview';

$profile  = repdoc_union_profile();
$photo    = repdoc_union_photo_path();
$photoVer = $photo !== '' ? filemtime($photo) . '-' . filesize($photo) : '0';
$members  = repdoc_union_members_all();
$grampolice = repdoc_union_grampolice_all();
$programs = repdoc_union_programs();

$rootFileCount = 0;
$filesRoot = repdoc_union_files_root();
if (is_dir($filesRoot)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($filesRoot, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { if ($f->isFile()) $rootFileCount++; }
}
$programFileCount = 0;
foreach ($programs as $prog) $programFileCount += count(repdoc_union_program_files((string) $prog['id']));

admin_page_start('আমার ইউনিয়ন', 'my-union.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">আমার ইউনিয়ন</p>
        <h1 class="admin-title">মাই ইউনিয়ন</h1>
        <p class="admin-sub">ইউনিয়ন পরিষদের তথ্য, স্টাফ ও ফাইল — এক পেজে।</p>
    </div>
</div>

<div class="admin-pill-tab" role="tablist" aria-label="আমার ইউনিয়ন">
    <a class="<?= $tab === 'overview' ? 'is-active' : '' ?>" href="my-union.php" role="tab" aria-selected="<?= $tab === 'overview' ? 'true' : 'false' ?>">ওভারভিউ</a>
    <a class="<?= $tab === 'staff' ? 'is-active' : '' ?>" href="my-union.php?tab=staff" role="tab" aria-selected="<?= $tab === 'staff' ? 'true' : 'false' ?>">স্টাফ</a>
    <a class="<?= $tab === 'files' ? 'is-active' : '' ?>" href="my-union.php?tab=files" role="tab" aria-selected="<?= $tab === 'files' ? 'true' : 'false' ?>">ফাইলসমূহ</a>
</div>

<?php if ($tab === 'overview'): ?>

<div class="adm-profile-banner">
    <?php if ($photo !== ''): ?>
        <img class="pb-avatar" src="my-union-file.php?kind=photo&amp;v=<?= e($photoVer) ?>" alt="<?= e($profile['name']) ?>">
    <?php else: ?>
        <img class="pb-avatar" src="assets/image/avatar.svg?v=1" alt="<?= e($profile['name']) ?>">
    <?php endif; ?>
    <div class="pb-main">
        <div class="pb-name"><?= e($profile['name']) ?></div>
        <div class="pb-contact"><?= e($profile['title']) ?><?= ($profile['phone'] ?? '') !== '' ? ' · ' . e($profile['phone']) : '' ?></div>
        <div class="pb-pills">
            <span class="adm-pill-glass">সদস্য <?= number_format(count($members)) ?> জন</span>
            <span class="adm-pill-glass">গ্রাম পুলিশ <?= number_format(count($grampolice)) ?> জন</span>
            <span class="adm-pill-glass">ফাইল <?= number_format($rootFileCount + $programFileCount) ?>টি</span>
        </div>
    </div>
    <a class="adm-btn-light" href="my-union.php?tab=staff">স্টাফ তথ্য</a>
</div>

<div class="adm-tools-grid adm-tools-grid-3">
    <a class="adm-tool-card" href="my-union-offline-prottoyon.php">
        <span class="adm-tool-visual" aria-hidden="true">
            <svg class="wm" viewBox="0 0 24 24"><use href="#a-shield"/></svg>
            <span class="tv">অফলাইন প্রত্যয়ন</span>
        </span>
        <span class="adm-tool-name">অফলাইন প্রত্যয়ন</span>
        <span class="adm-tool-cat">অফলাইন প্রত্যয়ন তৈরি ও প্রিন্ট করুন</span>
    </a>
    <a class="adm-tool-card" href="my-union-reports.php">
        <span class="adm-tool-visual" aria-hidden="true">
            <svg class="wm" viewBox="0 0 24 24"><use href="#a-file"/></svg>
            <span class="tv">রিপোর্ট ও চিঠি</span>
        </span>
        <span class="adm-tool-name">রিপোর্ট ও চিঠি</span>
        <span class="adm-tool-cat">চিঠি, প্রতিবেদন ও আবেদন তৈরি করুন</span>
    </a>
    <a class="adm-tool-card" href="my-union-lactating.php">
        <span class="adm-tool-visual" aria-hidden="true">
            <svg class="wm" viewBox="0 0 24 24"><use href="#a-users"/></svg>
            <span class="tv">মাতৃত্বকালীন ভাতা</span>
        </span>
        <span class="adm-tool-name">মাতৃত্বকালীন ভাতা</span>
        <span class="adm-tool-cat">রেজোলিউশন, ফরওয়ার্ডিং ও প্রত্যয়ন একসাথে তৈরি করুন</span>
    </a>
</div>

<div class="panel">
    <div class="panel-head">চেয়ারম্যানের তথ্য
        <a class="panel-link" href="my-union.php?tab=staff">সম্পাদনা</a>
    </div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">নাম</span><span class="v"><?= e($profile['name']) ?></span></div>
            <div class="adm-info-row"><span class="k">পদবী</span><span class="v"><?= e($profile['title']) ?></span></div>
            <div class="adm-info-row"><span class="k">ফোন</span><span class="v"><?= e($profile['phone'] ?: '—') ?></span></div>
            <div class="adm-info-row"><span class="k">NID</span><span class="v"><?= e($profile['nid'] ?: '—') ?></span></div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'staff'): ?>

<div class="panel">
    <div class="panel-head">চেয়ারম্যান</div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">নাম</span><span class="v"><?= e($profile['name']) ?></span></div>
            <div class="adm-info-row"><span class="k">পদবী</span><span class="v"><?= e($profile['title']) ?></span></div>
            <div class="adm-info-row"><span class="k">ফোন</span><span class="v"><?= e($profile['phone'] ?: '—') ?></span></div>
            <div class="adm-info-row"><span class="k">NID</span><span class="v"><?= e($profile['nid'] ?: '—') ?></span></div>
        </div>
        <div class="field-row">
            <div>
                <?php if ($photo !== ''): ?>
                    <img class="adm-blog-thumb" src="my-union-file.php?kind=photo&amp;v=<?= e($photoVer) ?>" alt="<?= e($profile['name']) ?>">
                <?php endif; ?>
                <form method="post" data-live enctype="multipart/form-data" action="my-union-chairman.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-photo">
                    <div class="field"><span class="adm-filepick"><input type="file" id="chairman-photo" name="photo" class="adm-file-input" accept="image/jpeg,image/png,image/webp,image/gif" required onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'কোনো ফাইল বাছাই করা হয়নি';}"><label class="btn btn-secondary btn-sm" for="chairman-photo">ছবি বাছুন</label><span class="adm-file-name">কোনো ফাইল বাছাই করা হয়নি</span></span></div>
                    <button type="submit" class="btn btn-primary btn-sm">ছবি আপলোড</button>
                </form>
                <?php if ($photo !== ''): ?>
                    <form method="post" data-live action="my-union-chairman.php" data-confirm="চেয়ারম্যানের ছবি সরিয়ে ফেলবেন?" data-confirm-danger>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove-photo">
                        <button type="submit" class="btn btn-secondary btn-sm">ছবি সরান</button>
                    </form>
                <?php endif; ?>
            </div>
            <form method="post" data-live action="my-union-chairman.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save-info">
                <div class="field"><label for="ch-name">নাম</label><input type="text" id="ch-name" name="name" value="<?= e($profile['name']) ?>" maxlength="160" required></div>
                <div class="field"><label for="ch-title">পদবী</label><input type="text" id="ch-title" name="title" value="<?= e($profile['title']) ?>" maxlength="160"></div>
                <div class="field"><label for="ch-phone">ফোন</label><input type="text" id="ch-phone" name="phone" inputmode="tel" value="<?= e($profile['phone']) ?>" maxlength="40"></div>
                <div class="field"><label for="ch-nid">NID</label><input type="text" id="ch-nid" name="nid" inputmode="numeric" value="<?= e($profile['nid']) ?>" maxlength="40"></div>
                <button type="submit" class="btn btn-primary btn-sm">সেভ করুন</button>
            </form>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">সদস্য <span class="count"><?= count($members) ?> জন</span></div>
    <div class="panel-body">
        <form method="post" data-live action="my-union-members.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mp-save">
            <input type="hidden" name="id" value="">
            <div class="field-row">
                <div class="field"><label for="mp-add-name">নাম</label><input type="text" id="mp-add-name" name="name" maxlength="160" required></div>
                <div class="field"><label for="mp-add-designation">পদবী</label><input type="text" id="mp-add-designation" name="designation" maxlength="120" value="ইউনিয়ন পরিষদের মেম্বার"></div>
                <div class="field"><label for="mp-add-ward">ওয়ার্ড</label><input type="text" id="mp-add-ward" name="ward" inputmode="numeric" maxlength="40"></div>
                <div class="field"><label for="mp-add-phone">মোবাইল</label><input type="text" id="mp-add-phone" name="phone" inputmode="tel" maxlength="60"></div>
                <div class="field"><label for="mp-add-address">ঠিকানা</label><input type="text" id="mp-add-address" name="address" maxlength="300"></div>
                <div class="field"><label for="mp-add-remark">মন্তব্য</label><input type="text" id="mp-add-remark" name="remark" maxlength="200"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">সদস্য যোগ করুন</button>
        </form>
    </div>
    <?php if ($members): ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>নাম</th><th>পদবী</th><th>ওয়ার্ড</th><th>মোবাইল</th><th>ঠিকানা</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td class="admin-cell-title wrap"><span class="cell-name"><?= e((string) $m['name']) ?></span><?php if (($m['remark'] ?? '') !== ''): ?><span class="cell-sub"><?= e((string) $m['remark']) ?></span><?php endif; ?></td>
                        <td data-label="পদবী"><?= e((string) $m['designation']) ?></td>
                        <td data-label="ওয়ার্ড"><?= e((string) $m['ward']) ?></td>
                        <td data-label="মোবাইল"><?= e((string) $m['phone']) ?></td>
                        <td class="wrap" data-label="ঠিকানা"><?= e((string) $m['address']) ?></td>
                        <td class="admin-actions">
                            <details>
                                <summary class="adm-details-btn">এডিট</summary>
                                <form method="post" data-live action="my-union-members.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="mp-save">
                                    <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                                    <div class="field"><label for="mp-edit-<?= e((string) $m['id']) ?>-name">নাম</label><input type="text" id="mp-edit-<?= e((string) $m['id']) ?>-name" name="name" value="<?= e((string) $m['name']) ?>" maxlength="160" required></div>
                                    <div class="field"><label for="mp-edit-<?= e((string) $m['id']) ?>-designation">পদবী</label><input type="text" id="mp-edit-<?= e((string) $m['id']) ?>-designation" name="designation" value="<?= e((string) $m['designation']) ?>" maxlength="120"></div>
                                    <div class="field"><label for="mp-edit-<?= e((string) $m['id']) ?>-ward">ওয়ার্ড</label><input type="text" id="mp-edit-<?= e((string) $m['id']) ?>-ward" name="ward" inputmode="numeric" value="<?= e((string) $m['ward']) ?>" maxlength="40"></div>
                                    <div class="field"><label for="mp-edit-<?= e((string) $m['id']) ?>-phone">মোবাইল</label><input type="text" id="mp-edit-<?= e((string) $m['id']) ?>-phone" name="phone" inputmode="tel" value="<?= e((string) $m['phone']) ?>" maxlength="60"></div>
                                    <div class="field"><label for="mp-edit-<?= e((string) $m['id']) ?>-address">ঠিকানা</label><input type="text" id="mp-edit-<?= e((string) $m['id']) ?>-address" name="address" value="<?= e((string) $m['address']) ?>" maxlength="300"></div>
                                    <div class="field"><label for="mp-edit-<?= e((string) $m['id']) ?>-remark">মন্তব্য</label><input type="text" id="mp-edit-<?= e((string) $m['id']) ?>-remark" name="remark" value="<?= e((string) ($m['remark'] ?? '')) ?>" maxlength="200"></div>
                                    <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
                                </form>
                            </details>
                            <form method="post" data-live action="my-union-members.php" data-confirm="“<?= e((string) $m['name']) ?>” সদস্যকে মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="mp-delete">
                                <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">groups</span></div>
            <div class="ae-title">এখনো কোনো সদস্য নেই</div>
            <div class="ae-text">উপরের ফরম থেকে প্রথম সদস্য যোগ করুন।</div>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">গ্রাম পুলিশ <span class="count"><?= count($grampolice) ?> জন</span></div>
    <div class="panel-body">
        <form method="post" data-live action="my-union-grampolice.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="gp-save">
            <input type="hidden" name="id" value="">
            <div class="field-row">
                <div class="field"><label for="gp-add-name">নাম</label><input type="text" id="gp-add-name" name="name" maxlength="160" required></div>
                <div class="field"><label for="gp-add-designation">পদবী</label><input type="text" id="gp-add-designation" name="designation" maxlength="120"></div>
                <div class="field"><label for="gp-add-union">ইউনিয়ন</label><input type="text" id="gp-add-union" name="union" maxlength="120"></div>
                <div class="field"><label for="gp-add-nid">NID</label><input type="text" id="gp-add-nid" name="nid" inputmode="numeric" maxlength="40"></div>
                <div class="field"><label for="gp-add-phone">মোবাইল</label><input type="text" id="gp-add-phone" name="phone" inputmode="tel" maxlength="60"></div>
                <div class="field"><label for="gp-add-remark">মন্তব্য</label><input type="text" id="gp-add-remark" name="remark" maxlength="200"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">যোগ করুন</button>
        </form>
    </div>
    <?php if ($grampolice): ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>নাম</th><th>পদবী</th><th>ইউনিয়ন</th><th>NID</th><th>মোবাইল</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php foreach ($grampolice as $m): ?>
                    <tr>
                        <td class="admin-cell-title wrap"><span class="cell-name"><?= e((string) $m['name']) ?></span><?php if (($m['remark'] ?? '') !== ''): ?><span class="cell-sub"><?= e((string) $m['remark']) ?></span><?php endif; ?></td>
                        <td data-label="পদবী"><?= e((string) ($m['designation'] ?? '')) ?></td>
                        <td data-label="ইউনিয়ন"><?= e((string) ($m['union'] ?? '')) ?></td>
                        <td data-label="NID"><?= e((string) ($m['nid'] ?? '')) ?></td>
                        <td data-label="মোবাইল"><?= e((string) ($m['phone'] ?? '')) ?></td>
                        <td class="admin-actions">
                            <details>
                                <summary class="adm-details-btn">এডিট</summary>
                                <form method="post" data-live action="my-union-grampolice.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="gp-save">
                                    <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                                    <div class="field"><label for="gp-edit-<?= e((string) $m['id']) ?>-name">নাম</label><input type="text" id="gp-edit-<?= e((string) $m['id']) ?>-name" name="name" value="<?= e((string) $m['name']) ?>" maxlength="160" required></div>
                                    <div class="field"><label for="gp-edit-<?= e((string) $m['id']) ?>-designation">পদবী</label><input type="text" id="gp-edit-<?= e((string) $m['id']) ?>-designation" name="designation" value="<?= e((string) ($m['designation'] ?? '')) ?>" maxlength="120"></div>
                                    <div class="field"><label for="gp-edit-<?= e((string) $m['id']) ?>-union">ইউনিয়ন</label><input type="text" id="gp-edit-<?= e((string) $m['id']) ?>-union" name="union" value="<?= e((string) ($m['union'] ?? '')) ?>" maxlength="120"></div>
                                    <div class="field"><label for="gp-edit-<?= e((string) $m['id']) ?>-nid">NID</label><input type="text" id="gp-edit-<?= e((string) $m['id']) ?>-nid" name="nid" inputmode="numeric" value="<?= e((string) ($m['nid'] ?? '')) ?>" maxlength="40"></div>
                                    <div class="field"><label for="gp-edit-<?= e((string) $m['id']) ?>-phone">মোবাইল</label><input type="text" id="gp-edit-<?= e((string) $m['id']) ?>-phone" name="phone" inputmode="tel" value="<?= e((string) ($m['phone'] ?? '')) ?>" maxlength="60"></div>
                                    <div class="field"><label for="gp-edit-<?= e((string) $m['id']) ?>-remark">মন্তব্য</label><input type="text" id="gp-edit-<?= e((string) $m['id']) ?>-remark" name="remark" value="<?= e((string) ($m['remark'] ?? '')) ?>" maxlength="200"></div>
                                    <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
                                </form>
                            </details>
                            <form method="post" data-live action="my-union-grampolice.php" data-confirm="“<?= e((string) $m['name']) ?>” গ্রাম পুলিশকে মুছে ফেলবেন? এটি ফেরত আনা যাবে না।" data-confirm-danger>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="gp-delete">
                                <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">মুছুন</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">local_police</span></div>
            <div class="ae-title">এখনো কোনো গ্রাম পুলিশ নেই</div>
            <div class="ae-text">উপরের ফরম থেকে প্রথম গ্রাম পুলিশ যোগ করুন।</div>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">অন্যান্য স্টাফ</div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">সচিব</span><span class="v">শীঘ্রই আসছে</span></div>
            <div class="adm-info-row"><span class="k">সহকারী হিসাবরক্ষক (AACO)</span><span class="v">শীঘ্রই আসছে</span></div>
            <div class="adm-info-row"><span class="k">উদ্যোক্তা (UDC)</span><span class="v">শীঘ্রই আসছে</span></div>
        </div>
    </div>
</div>

<?php else: /* files tab */ ?>

<div class="panel">
    <div class="panel-head">প্রোগ্রামসমূহ <span class="count"><?= count($programs) ?>টি</span>
        <a class="panel-link" href="my-union-files.php">ফাইল ব্রাউজার</a>
    </div>
    <?php if (!$programs): ?>
        <div class="admin-empty">
            <div class="ae-icon"><span class="material-icons" aria-hidden="true">folder</span></div>
            <div class="ae-title">এখনো কোনো প্রোগ্রাম নেই</div>
            <div class="ae-text">ফাইল ব্রাউজার থেকে প্রথম প্রোগ্রাম যোগ করুন।</div>
            <a class="btn btn-primary btn-sm" href="my-union-files.php">ফাইল ব্রাউজার খুলুন</a>
        </div>
    <?php else: ?>
        <div class="adm-mgr-list">
            <?php foreach ($programs as $prog): ?>
                <div class="adm-mgr-row">
                    <span class="adm-mgr-icon" aria-hidden="true"><span class="material-icons">folder</span></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name"><?= e((string) $prog['name']) ?></div>
                        <div class="adm-mgr-sub"><?= count(repdoc_union_program_files((string) $prog['id'])) ?>টি ফাইল</div>
                    </div>
                    <div class="adm-mgr-side">
                        <a class="btn btn-primary btn-sm" href="my-union-files.php?program=<?= e(rawurlencode((string) $prog['id'])) ?>">খুলুন</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">সব ফাইল</div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">রুট ফোল্ডারে ফাইল</span><span class="v"><?= number_format($rootFileCount) ?>টি</span></div>
            <div class="adm-info-row"><span class="k">প্রোগ্রামে ফাইল</span><span class="v"><?= number_format($programFileCount) ?>টি</span></div>
        </div>
        <p class="admin-sub">আপলোড, ফোল্ডার তৈরি, নাম বদল ও মুছে ফেলাসহ সম্পূর্ণ ফাইল ব্যবস্থাপনা ফাইল ব্রাউজারে — উপরের প্রোগ্রাম তালিকা থেকেও সরাসরি যাওয়া যায়।</p>
        <a class="btn btn-primary btn-sm" href="my-union-files.php">ফাইল ব্রাউজার খুলুন</a>
    </div>
</div>

<?php endif; ?>

<script>
/* Live submits refresh the page: the toast shows first, then the
   reload (same 1200ms timing as the shell's non-JSON fallback).
   Same pattern as admin/seo.php — the shell handler itself does not
   act on res.refresh, so the page listens for repdoc:live-applied. */
(function () {
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) setTimeout(function () { location.reload(); }, 1200);
    });
})();
</script>

<?php admin_page_end(); ?>
