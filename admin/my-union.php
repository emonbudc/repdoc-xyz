<?php
declare(strict_types=1);

/**
 * Repdoc — admin: My Union, one page with tabs (H6 redesign, 2026-12-08).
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

admin_page_start('My Union', 'my-union.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <p class="kicker">My Union</p>
        <h1 class="admin-title">মাই ইউনিয়ন</h1>
        <p class="admin-sub">ইউনিয়ন পরিষদের তথ্য, স্টাফ ও ফাইল — এক পেজে।</p>
    </div>
</div>

<nav class="adm-tabs" aria-label="My Union">
    <a class="adm-tab<?= $tab === 'overview' ? ' is-active' : '' ?>" href="my-union.php"><span class="material-icons">account_balance</span>ওভারভিউ</a>
    <a class="adm-tab<?= $tab === 'staff' ? ' is-active' : '' ?>" href="my-union.php?tab=staff"><span class="material-icons">groups</span>স্টাফ</a>
    <a class="adm-tab<?= $tab === 'files' ? ' is-active' : '' ?>" href="my-union.php?tab=files"><span class="material-icons">folder</span>ফাইলসমূহ</a>
</nav>

<?php if ($tab === 'overview'): ?>

<div class="adm-profile-banner">
    <?php if ($photo !== ''): ?>
        <img class="pb-avatar" src="my-union-file.php?kind=photo&amp;v=<?= e($photoVer) ?>" alt="<?= e($profile['name']) ?>">
    <?php else: ?>
        <span class="pb-avatar" style="display:inline-flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:800" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $profile['name'], 0, 1))) ?></span>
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
            <span class="tv">Offline Prottoyon</span>
        </span>
        <span class="adm-tool-name">Offline Prottoyon</span>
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
        <div class="adm-info-rows" style="margin-bottom:12px">
            <div class="adm-info-row"><span class="k">নাম</span><span class="v"><?= e($profile['name']) ?></span></div>
            <div class="adm-info-row"><span class="k">পদবী</span><span class="v"><?= e($profile['title']) ?></span></div>
            <div class="adm-info-row"><span class="k">ফোন</span><span class="v"><?= e($profile['phone'] ?: '—') ?></span></div>
            <div class="adm-info-row"><span class="k">NID</span><span class="v"><?= e($profile['nid'] ?: '—') ?></span></div>
        </div>
        <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-start">
            <div>
                <?php if ($photo !== ''): ?>
                    <img src="my-union-file.php?kind=photo&amp;v=<?= e($photoVer) ?>" alt="<?= e($profile['name']) ?>" style="width:110px;height:110px;object-fit:cover;border-radius:12px;border:1px solid var(--border-color)">
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data" action="my-union-chairman.php" style="margin-top:8px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload-photo">
                    <div class="field"><span class="adm-filepick"><input type="file" id="chairman-photo" name="photo" class="adm-file-input" style="position:absolute;width:1px;height:1px;padding:0;border:0;opacity:0;overflow:hidden" accept="image/jpeg,image/png,image/webp,image/gif" required onchange="var n=this.parentNode.querySelector('.adm-file-name');if(n){n.textContent=this.files.length?this.files[0].name:'No file chosen';}"><label class="btn btn-secondary btn-sm" for="chairman-photo">ছবি বাছুন</label><span class="adm-file-name">No file chosen</span></span></div>
                    <button type="submit" class="btn btn-primary btn-sm">ছবি আপলোড</button>
                </form>
                <?php if ($photo !== ''): ?>
                    <form method="post" action="my-union-chairman.php" style="margin-top:6px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove-photo">
                        <button type="submit" class="btn btn-secondary btn-sm">ছবি সরান</button>
                    </form>
                <?php endif; ?>
            </div>
            <form method="post" action="my-union-chairman.php" style="flex:1 1 300px;min-width:260px">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save-info">
                <div class="field"><label>নাম</label><input type="text" name="name" value="<?= e($profile['name']) ?>" maxlength="160" required></div>
                <div class="field"><label>পদবী</label><input type="text" name="title" value="<?= e($profile['title']) ?>" maxlength="160"></div>
                <div class="field"><label>ফোন</label><input type="text" name="phone" value="<?= e($profile['phone']) ?>" maxlength="40"></div>
                <div class="field"><label>NID</label><input type="text" name="nid" value="<?= e($profile['nid']) ?>" maxlength="40"></div>
                <button type="submit" class="btn btn-primary btn-sm">সেভ করুন</button>
            </form>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">সদস্য (Members) <span class="count"><?= count($members) ?> জন</span></div>
    <div class="panel-body">
        <form method="post" action="my-union-members.php" style="margin-bottom:14px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mp-save">
            <input type="hidden" name="id" value="">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px">
                <div class="field"><label>নাম</label><input type="text" name="name" maxlength="160" required></div>
                <div class="field"><label>পদবী</label><input type="text" name="designation" maxlength="120" value="ইউনিয়ন পরিষদের মেম্বার"></div>
                <div class="field"><label>ওয়ার্ড</label><input type="text" name="ward" maxlength="40"></div>
                <div class="field"><label>মোবাইল</label><input type="text" name="phone" maxlength="60"></div>
                <div class="field"><label>ঠিকানা</label><input type="text" name="address" maxlength="300"></div>
                <div class="field"><label>মন্তব্য</label><input type="text" name="remark" maxlength="200"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">সদস্য যোগ করুন</button>
        </form>
    </div>
    <?php if ($members): ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>নাম</th><th>পদবী</th><th>ওয়ার্ড</th><th>মোবাইল</th><th>ঠিকানা</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td><span class="cell-name"><?= e((string) $m['name']) ?></span><?php if (($m['remark'] ?? '') !== ''): ?><span class="cell-sub"><?= e((string) $m['remark']) ?></span><?php endif; ?></td>
                        <td><?= e((string) $m['designation']) ?></td>
                        <td><?= e((string) $m['ward']) ?></td>
                        <td><?= e((string) $m['phone']) ?></td>
                        <td class="cell-sub"><?= e((string) $m['address']) ?></td>
                        <td style="white-space:nowrap">
                            <details>
                                <summary class="adm-details-btn">এডিট</summary>
                                <form method="post" action="my-union-members.php" style="margin-top:8px;min-width:230px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="mp-save">
                                    <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                                    <div class="field"><label>নাম</label><input type="text" name="name" value="<?= e((string) $m['name']) ?>" maxlength="160" required></div>
                                    <div class="field"><label>পদবী</label><input type="text" name="designation" value="<?= e((string) $m['designation']) ?>" maxlength="120"></div>
                                    <div class="field"><label>ওয়ার্ড</label><input type="text" name="ward" value="<?= e((string) $m['ward']) ?>" maxlength="40"></div>
                                    <div class="field"><label>মোবাইল</label><input type="text" name="phone" value="<?= e((string) $m['phone']) ?>" maxlength="60"></div>
                                    <div class="field"><label>ঠিকানা</label><input type="text" name="address" value="<?= e((string) $m['address']) ?>" maxlength="300"></div>
                                    <div class="field"><label>মন্তব্য</label><input type="text" name="remark" value="<?= e((string) ($m['remark'] ?? '')) ?>" maxlength="200"></div>
                                    <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
                                </form>
                            </details>
                            <form method="post" action="my-union-members.php" style="display:inline" onsubmit="return confirm('সদস্যকে মুছে ফেলবেন?')">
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
        <div class="empty-state-sm">এখনো কোনো সদস্য নেই।</div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">গ্রাম পুলিশ <span class="count"><?= count($grampolice) ?> জন</span></div>
    <div class="panel-body">
        <form method="post" action="my-union-grampolice.php" style="margin-bottom:14px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="gp-save">
            <input type="hidden" name="id" value="">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px">
                <div class="field"><label>নাম</label><input type="text" name="name" maxlength="160" required></div>
                <div class="field"><label>পদবী</label><input type="text" name="designation" maxlength="120"></div>
                <div class="field"><label>ইউনিয়ন</label><input type="text" name="union" maxlength="120"></div>
                <div class="field"><label>NID</label><input type="text" name="nid" maxlength="40"></div>
                <div class="field"><label>মোবাইল</label><input type="text" name="phone" maxlength="60"></div>
                <div class="field"><label>মন্তব্য</label><input type="text" name="remark" maxlength="200"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">যোগ করুন</button>
        </form>
    </div>
    <?php if ($grampolice): ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>নাম</th><th>পদবী</th><th>ইউনিয়ন</th><th>NID</th><th>মোবাইল</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                <?php foreach ($grampolice as $m): ?>
                    <tr>
                        <td><span class="cell-name"><?= e((string) $m['name']) ?></span><?php if (($m['remark'] ?? '') !== ''): ?><span class="cell-sub"><?= e((string) $m['remark']) ?></span><?php endif; ?></td>
                        <td><?= e((string) ($m['designation'] ?? '')) ?></td>
                        <td><?= e((string) ($m['union'] ?? '')) ?></td>
                        <td><?= e((string) ($m['nid'] ?? '')) ?></td>
                        <td><?= e((string) ($m['phone'] ?? '')) ?></td>
                        <td style="white-space:nowrap">
                            <details>
                                <summary class="adm-details-btn">এডিট</summary>
                                <form method="post" action="my-union-grampolice.php" style="margin-top:8px;min-width:230px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="gp-save">
                                    <input type="hidden" name="id" value="<?= e((string) $m['id']) ?>">
                                    <div class="field"><label>নাম</label><input type="text" name="name" value="<?= e((string) $m['name']) ?>" maxlength="160" required></div>
                                    <div class="field"><label>পদবী</label><input type="text" name="designation" value="<?= e((string) ($m['designation'] ?? '')) ?>" maxlength="120"></div>
                                    <div class="field"><label>ইউনিয়ন</label><input type="text" name="union" value="<?= e((string) ($m['union'] ?? '')) ?>" maxlength="120"></div>
                                    <div class="field"><label>NID</label><input type="text" name="nid" value="<?= e((string) ($m['nid'] ?? '')) ?>" maxlength="40"></div>
                                    <div class="field"><label>মোবাইল</label><input type="text" name="phone" value="<?= e((string) ($m['phone'] ?? '')) ?>" maxlength="60"></div>
                                    <div class="field"><label>মন্তব্য</label><input type="text" name="remark" value="<?= e((string) ($m['remark'] ?? '')) ?>" maxlength="200"></div>
                                    <button type="submit" class="btn btn-primary btn-sm">সেভ</button>
                                </form>
                            </details>
                            <form method="post" action="my-union-grampolice.php" style="display:inline" onsubmit="return confirm('মুছে ফেলবেন?')">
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
        <div class="empty-state-sm">এখনো কোনো গ্রাম পুলিশ নেই।</div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">অন্যান্য স্টাফ</div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">Secretary (সচিব)</span><span class="v">শীঘ্রই আসছে</span></div>
            <div class="adm-info-row"><span class="k">AACO</span><span class="v">শীঘ্রই আসছে</span></div>
            <div class="adm-info-row"><span class="k">UDC (উদ্যোক্তা)</span><span class="v">শীঘ্রই আসছে</span></div>
        </div>
    </div>
</div>

<?php else: /* files tab */ ?>

<div class="panel">
    <div class="panel-head">প্রোগ্রামসমূহ <span class="count"><?= count($programs) ?>টি</span>
        <a class="panel-link" href="my-union-files.php">ফাইল ব্রাউজার</a>
    </div>
    <?php if (!$programs): ?>
        <div class="empty-state-sm">এখনো কোনো প্রোগ্রাম নেই — ফাইল ব্রাউজার থেকে যোগ করুন।</div>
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

<div class="panel" style="margin-top:14px">
    <div class="panel-head">সব ফাইল</div>
    <div class="panel-body">
        <div class="adm-info-rows">
            <div class="adm-info-row"><span class="k">রুট ফোল্ডারে ফাইল</span><span class="v"><?= number_format($rootFileCount) ?>টি</span></div>
            <div class="adm-info-row"><span class="k">প্রোগ্রামে ফাইল</span><span class="v"><?= number_format($programFileCount) ?>টি</span></div>
        </div>
        <p class="admin-sub" style="margin:12px 0 0">আপলোড, ফোল্ডার তৈরি, নাম বদল ও মুছে ফেলাসহ সম্পূর্ণ ফাইল ব্যবস্থাপনা ফাইল ব্রাউজারে — উপরের প্রোগ্রাম তালিকা থেকেও সরাসরি যাওয়া যায়।</p>
        <p style="margin:12px 0 0"><a class="btn btn-primary btn-sm" href="my-union-files.php">ফাইল ব্রাউজার খুলুন</a></p>
    </div>
</div>

<?php endif; ?>

<?php admin_page_end(); ?>
