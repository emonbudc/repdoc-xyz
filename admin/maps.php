<?php
declare(strict_types=1);

/**
 * Repdoc — admin: mouza map browser (সারা বাংলাদেশ).
 *
 * Admin-only search over the Drive-hosted mouza maps: district → upazila →
 * mouza (name or JL) → sheet download. The files are never copied here; every
 * download goes through admin/maps-download.php, which logs and forwards to
 * Google Drive. Data comes from maps/data/manifest.php (see src/maps.php).
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/maps.php';

$self = 'maps.php';

if (repdoc_maps_district(0) === null) {
    admin_page_start('মৌজা ম্যাপ', $self);
    echo '<div class="alert alert-warning">ম্যানিফেস্ট পাওয়া যায়নি — maps/data/manifest.php নেই।</div>';
    admin_page_end();
    exit;
}

/** Group districts under their division so the cascade can grow with the data. */
$divisions = [];
foreach (repdoc_maps_districts() as $idx => $row) {
    $key = (string) ($row['division_bn'] ?? '');
    if (!isset($divisions[$key])) {
        $divisions[$key] = [
            'bn'        => $key,
            'en'        => (string) ($row['division_en'] ?? ''),
            'districts' => [],
        ];
    }
    $divisions[$key]['districts'][] = [
        'idx' => (int) $idx,
        'bn'  => (string) ($row['bn'] ?? ''),
        'en'  => (string) ($row['en'] ?? ''),
    ];
}
$divisions = array_values($divisions);

$divisionIdx  = isset($_GET['div']) ? (int) $_GET['div'] : 0;
$division     = $divisions[$divisionIdx] ?? $divisions[0];
$divisionIdx  = array_search($division, $divisions, true) ?: 0;
$districtIdx  = isset($_GET['dist']) ? (int) $_GET['dist'] : (int) $division['districts'][0]['idx'];
$districtRow  = null;
foreach ($division['districts'] as $candidate) {
    if ($candidate['idx'] === $districtIdx) {
        $districtRow = $candidate;
        break;
    }
}
if ($districtRow === null) {
    $districtRow = $division['districts'][0];
    $districtIdx = (int) $districtRow['idx'];
}

$district = repdoc_maps_district($districtIdx);
$upazilas = repdoc_maps_upazilas($district);
$stats    = repdoc_maps_stats($district);

/** Default to the first upazila that actually has files. */
$defaultUpazila = 0;
foreach ($upazilas as $i => $upazila) {
    if ((array) ($upazila['mouzas'] ?? []) !== []) {
        $defaultUpazila = $i;
        break;
    }
}

$requested   = isset($_GET['upazila']) ? (int) $_GET['upazila'] : $defaultUpazila;
$upazilaIdx  = isset($upazilas[$requested]) ? $requested : $defaultUpazila;
$upazila     = $upazilas[$upazilaIdx];
$query       = trim((string) ($_GET['q'] ?? ''));
$mouzas      = repdoc_maps_filter($upazila, $query);
$sheetTotal  = 0;
foreach ($mouzas as $mouza) {
    $sheetTotal += count(is_array($mouza['sheets'] ?? null) ? $mouza['sheets'] : []);
}
$updatedAt = (string) (repdoc_maps_manifest()['updated_at'] ?? '');

admin_page_start('মৌজা ম্যাপ', $self);
?>
<?php /* Page styles live in admin-theme.css (.mp-* preview components). */ ?>

<div class="admin-page-head mp-head">
        <div>
            <h1 class="admin-title">ম্যাপ ডাউনলোড — সারা বাংলাদেশ</h1>
            <p class="admin-sub">
                <?= e((string) ($district['division_bn'] ?? '')) ?> বিভাগ → <?= e((string) ($district['bn'] ?? '')) ?> জেলা →
                থানা → মৌজা বেছে নিন, তারপর ম্যাপের শিট ডাউনলোড করুন। ফাইলগুলো Google Drive থেকেই আসে।
            </p>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pin"/></svg></span><span class="stat-text"><span class="k">থানা</span><span class="v"><?= e(repdoc_maps_bn_digits($stats['upazilas'])) ?></span><span class="s">এই জেলায়</span></span></div>
        <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-target"/></svg></span><span class="stat-text"><span class="k">মৌজা</span><span class="v"><?= e(repdoc_maps_bn_digits($stats['mouzas'])) ?></span><span class="s">মোট মৌজা</span></span></div>
        <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-file"/></svg></span><span class="stat-text"><span class="k">ম্যাপ ফাইল</span><span class="v"><?= e(repdoc_maps_bn_digits($stats['files'])) ?></span><span class="s">ডাউনলোডযোগ্য শিট</span></span></div>
    </div>

    <form class="mp-toolbar" method="get" action="<?= e($self) ?>">
        <div class="mp-field">
            <label for="div">বিভাগ</label>
            <select name="div" id="div">
                <?php foreach ($divisions as $i => $row): ?>
                    <option value="<?= (int) $i ?>"<?= $i === $divisionIdx ? ' selected' : '' ?>>
                        <?= e((string) $row['bn']) ?><?= $row['en'] !== '' ? ' — ' . e((string) $row['en']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mp-field">
            <label for="dist">জেলা</label>
            <select name="dist" id="dist">
                <?php foreach ($division['districts'] as $row): ?>
                    <option value="<?= (int) $row['idx'] ?>"<?= (int) $row['idx'] === $districtIdx ? ' selected' : '' ?>>
                        <?= e((string) $row['bn']) ?><?= $row['en'] !== '' ? ' — ' . e((string) $row['en']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mp-field">
            <label for="upazila">থানা (উপজেলা)</label>
            <select name="upazila" id="upazila">
                <?php foreach ($upazilas as $i => $row): ?>
                    <?php $count = count((array) ($row['mouzas'] ?? [])); ?>
                    <option value="<?= (int) $i ?>"<?= $i === $upazilaIdx ? ' selected' : '' ?>>
                        <?= e((string) ($row['bn'] ?? '')) ?><?= ($row['en'] ?? '') !== '' ? ' — ' . e((string) $row['en']) : '' ?>
                        <?= $count > 0 ? ' (' . e(repdoc_maps_bn_digits($count)) . ' মৌজা)' : ' (ফাইল নেই)' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mp-field">
            <label for="q">মৌজা খুঁজুন</label>
            <input type="search" name="q" id="q" value="<?= e($query) ?>" placeholder="মৌজার নাম বা JL নম্বর (যেমন: ১২, Atkoriya)">
        </div>
        <div class="mp-actions">
            <button type="submit" class="btn btn-primary">খুঁজুন</button>
            <?php if ($query !== ''): ?>
                <a class="btn btn-secondary" href="<?= e($self . '?div=' . $divisionIdx . '&dist=' . $districtIdx . '&upazila=' . $upazilaIdx) ?>">রিসেট</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($sheetTotal === 0): ?>
        <div class="mp-empty">
            <h3><?= $query !== '' ? 'এই নামে কোনো মৌজা পাওয়া যায়নি' : 'এই থানার ম্যাপ এখনো যোগ হয়নি' ?></h3>
            <p>
                <?php if ($query !== ''): ?>
                    অন্য বানানে বা JL নম্বর দিয়ে খুঁজে দেখুন। রিসেট করে পুরো তালিকা দেখাও যাবে।
                <?php else: ?>
                    Drive-এ <strong><?= e((string) ($upazila['bn'] ?? '')) ?></strong> থানার ফোল্ডার তৈরি, কিন্তু ভেতরে এখনো কোনো ম্যাপ ফাইল নেই।
                    ফাইল যোগ হলে ম্যানিফেস্ট আপডেট করলেই এখানে দেখা যাবে।
                <?php endif; ?>
            </p>
        </div>
    <?php else: ?>
        <p class="mp-alias" style="margin-bottom:10px">
            <?= e((string) ($upazila['bn'] ?? '')) ?> থানায় <?= e(repdoc_maps_bn_digits(count($mouzas))) ?>টি মৌজা,
            মোট <?= e(repdoc_maps_bn_digits($sheetTotal)) ?>টি ম্যাপ শিট<?= $query !== '' ? ' (খোঁজার ফলাফল)' : '' ?>।
        </p>
        <div class="mp-grid">
            <?php foreach ($mouzas as $mouza): ?>
                <?php
                $sheets  = is_array($mouza['sheets'] ?? null) ? $mouza['sheets'] : [];
                $aliases = array_values(array_filter((array) ($mouza['aliases'] ?? []), static fn($a): bool => trim((string) $a) !== ''));
                ?>
                <article class="adm-tool-card">
                    <span class="adm-tool-visual" aria-hidden="true">
                        <svg class="wm" viewBox="0 0 24 24"><use href="#a-pin"/></svg>
                        <span class="tv"><?= e((string) ($mouza['name'] ?? '')) ?></span>
                    </span>
                    <span class="adm-tool-name"><?= e((string) ($mouza['name'] ?? '')) ?> <span class="mp-jl">JL <?= e(repdoc_maps_bn_digits((int) ($mouza['jl'] ?? 0))) ?></span></span>
                    <span class="adm-tool-cat"><?= $aliases !== [] ? e(implode(' · ', array_map('strval', $aliases))) : 'মৌজা ম্যাপ শিট' ?></span>
                    <div class="mp-sheets">
                        <?php foreach ($sheets as $sheet): ?>
                            <?php if (!is_array($sheet) || empty($sheet['id'])) continue; ?>
                            <a class="mp-sheet"
                               href="<?= e(repdoc_maps_download_url((string) $sheet['id'])) ?>"
                               target="_blank" rel="noopener"
                               aria-label="<?= e((string) ($mouza['name'] ?? '')) ?> মৌজার শিট <?= e(repdoc_maps_bn_digits((int) ($sheet['sheet'] ?? 1))) ?> ডাউনলোড করুন (নতুন ট্যাবে খুলবে)"
                               title="<?= e((string) ($sheet['file'] ?? '')) ?>">
                                শিট <?= e(repdoc_maps_bn_digits((int) ($sheet['sheet'] ?? 1))) ?>
                                <?php if (!empty($sheet['rs'])): ?><span class="tag">RS</span><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="mp-foot">
        উৎস: Google Drive মৌজা ম্যাপ সংগ্রহ<?= $updatedAt !== '' ? ' · হালনাগাদ ' . e($updatedAt) : '' ?> ·
        <a href="<?= e(repdoc_maps_folder_url((string) ($upazila['drive_folder'] ?? ''))) ?>" target="_blank" rel="noopener">ড্রাইভ ফোল্ডার খুলুন</a>।
        নতুন ফাইল যোগ হলে <code>maps/data/manifest.php</code> আপডেট করতে হবে। এই পেজ শুধু অ্যাডমিনের জন্য।
    </p>
<?php
admin_page_end();
