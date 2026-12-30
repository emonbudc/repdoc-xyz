<?php
declare(strict_types=1);

/**
 * Repdoc — operator application.
 *
 * Public form for any computer operator with a business or job to claim an
 * operator account. Submissions land in the `entrepreneur_apps` table as
 * 'pending' for admin review (see admin/entrepreneur.php). Field names,
 * option values, and the geo API contract are unchanged.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_once dirname(__DIR__, 2) . '/src/nav.php';
require_once dirname(__DIR__, 2) . '/src/entrepreneur_account.php';

if (is_logged_in()) {
    redirect(repdoc_url('/'));
}

$error   = '';
$success = false;
$verifySent = false;
$fullname = '';
$mobile   = '';
$email    = '';
$leader   = '';
$chairBn  = '';
$chairEn  = '';
$union    = '';
$upazila  = '';
$district = '';
$message  = '';
$identityType = '';
$orgName      = '';
$applicantRole = '';
$idAddress    = '';

function repdoc_apply_rate_wait(): int
{
    $ip = repdoc_request_ip();
    $hour = repdoc_rate_limit('apply_hour', $ip, 10, 3600);
    $day = repdoc_rate_limit('apply_day', $ip, 30, 86400);
    if ($hour['ok'] && $day['ok']) return 0;
    return max(1, (int) max($hour['retry_after'], $day['retry_after']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim((string) ($_POST['fullname'] ?? ''));
    $mobile   = trim((string) ($_POST['mobile'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $leader   = trim((string) ($_POST['leader_title'] ?? ''));
    $chairBn  = trim((string) ($_POST['chairman_name_bn'] ?? ''));
    $chairEn  = trim((string) ($_POST['chairman_name_en'] ?? ''));
    $union    = trim((string) ($_POST['union_parishad'] ?? ''));
    $upazila  = trim((string) ($_POST['upazila'] ?? ''));
    $district = trim((string) ($_POST['district'] ?? ''));
    $message  = trim((string) ($_POST['message'] ?? ''));

    $identity = entrepreneur_identity_clean($_POST);
    $identityType  = $identity['identity_type'];
    $orgName       = $identity['org_name'];
    $applicantRole = $identity['applicant_role'];
    $idAddress     = $identity['id_address'];

    $docFile = $_FILES['id_doc'] ?? null;
    $docMissing = !is_array($docFile) || ($docFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE;

    $db = repdoc_db();

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'নিরাপত্তা টোকেন মিলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (!repdoc_math_captcha_verify($_POST['captcha_answer'] ?? null)) {
        $error = 'ক্যাপচা যাচাই ব্যর্থ হয়েছে — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (($applyWait = repdoc_apply_rate_wait()) > 0) {
        @header('Retry-After: ' . $applyWait);
        $error = 'অনেকবার আবেদন জমা হয়েছে। ' . max(1, (int) ceil($applyWait / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
    } elseif ($fullname === '' || $mobile === '' || $union === '' || $upazila === '' || $district === '' || $chairBn === '') {
        $error = 'সব আবশ্যক ঘর পূরণ করুন।';
    } elseif (($identityError = entrepreneur_identity_error($identity)) !== '') {
        $error = $identityError;
    } elseif ($docMissing) {
        $error = $identityType === 'office_staff' ? 'অফিস আইডি কার্ডের ছবি দিন।' : 'ট্রেড লাইসেন্সের ছবি দিন।';
    } elseif (repdoc_validate_image_upload($docFile) === '') {
        $error = 'ছবিটি JPG বা PNG হতে হবে (সর্বোচ্চ ২ MB)।';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'ভেরিফিকেশনের জন্য সঠিক ইমেইল ঠিকানা দিন।';
    } elseif (!$db) {
        $error = 'ডেটাবেস পাওয়া যায়নি — একবার /src/setup.php চালান।';
    } else {
        $stored = ['path' => ''];
        try {
            $db->beginTransaction();
            $db->prepare("INSERT INTO entrepreneur_apps
                          (fullname, mobile, email, union_parishad, upazila, district, message, status, chairman_name_bn, chairman_name_en, leader_title, identity_type, org_name, applicant_role, id_address, created_at)
                          VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?)")
               ->execute([$fullname, $mobile, $email, $union, $upazila, $district, $message, $chairBn, $chairEn, $leader, $identityType, $orgName, $applicantRole, $idAddress, date('Y-m-d H:i:s')]);
            $newAppId = (int) $db->lastInsertId();
            $stored = entrepreneur_store_identity_doc($docFile, $newAppId);
            if (!$stored['ok']) {
                throw new RuntimeException((string) $stored['message']);
            }
            $db->prepare('UPDATE entrepreneur_apps SET id_doc_path = ? WHERE id = ?')->execute([$stored['path'], $newAppId]);
            $db->commit();
            $success = true;
            $verifyToken = repdoc_ent_issue_token($newAppId, 'verify', 172800);
            $verifySent = $verifyToken !== '' && repdoc_ent_send_verification([
                'fullname' => $fullname,
                'email'    => $email,
            ], $verifyToken);
        } catch (Throwable $ex) {
            if ($db->inTransaction()) $db->rollBack();
            if (($stored['path'] ?? '') !== '') entrepreneur_remove_identity_doc((string) $stored['path']);
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'আবেদন জমা হয়নি — আবার চেষ্টা করুন।';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>অপারেটর অ্যাকাউন্টের আবেদন — Repdoc</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#f2f6fc">
    <link rel="icon" type="image/png" href="<?= e(repdoc_url('public/favicon.png')) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= e(repdoc_url('public/apple-touch-icon.png')) ?>">
    <script>(function(){try{var l=localStorage.getItem('repdoc_lang');if(l==='en'){document.documentElement.lang='en';document.documentElement.dataset.lang='en';}}catch(e){}})();</script>
    <link rel="stylesheet" href="/src/assets/v4/css/tokens-v4.css?v=42">
    <link rel="stylesheet" href="/src/assets/v4/css/repdoc-v4.css?v=42">
</head>
<body>
    <div class="rd-wrap" style="max-width:920px;">
        <header class="rd-mhead">
            <a href="<?= e(repdoc_url('/')) ?>" class="rd-brand-mini">
                <img src="/public/icon-192.webp" alt="Repdoc লোগো" width="30" height="30">
                <span>Repdoc <small style="color:var(--rd-primary);font-weight:700">v4.0</small></span>
            </a>
            <div style="display:flex;gap:6px;align-items:center;">
                <div class="rd-lang" role="group" aria-label="Language switcher">
                    <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
                    <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
                </div>
                <a href="<?= e(repdoc_url('/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm rd-mhead__hide-xs">হোম</a>
                <a href="<?= e(repdoc_url('public/login/')) ?>" class="rd-btn rd-btn--primary rd-btn--sm">লগইন</a>
            </div>
        </header>

        <div class="rd-topbar">
            <div class="rd-topbar__left">
                <span class="rd-dot" aria-hidden="true"></span>
                <a href="<?= e(repdoc_url('/')) ?>" class="rd-brand-mini">
                    <img src="/public/icon-192.webp" alt="Repdoc" width="30" height="30">
                    <span>Repdoc</span>
                </a>
            </div>
            <div class="rd-topbar__center">
                <b>নতুন অপারেটর আবেদন</b>
                <span>কেবল ইমেইলের মাধ্যমে নিবন্ধন · যাচাইয়ের পর সক্রিয়</span>
            </div>
            <div class="rd-topbar__tools">
                <div class="rd-lang" role="group" aria-label="Language switcher">
                    <button type="button" class="is-active" data-set-lang="bn" aria-pressed="true">বাং</button>
                    <button type="button" data-set-lang="en" aria-pressed="false">EN</button>
                </div>
                <a href="<?= e(repdoc_url('/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm">হোমপেজ</a>
                <a href="<?= e(repdoc_url('public/login/')) ?>" class="rd-btn rd-btn--glass rd-btn--sm">লগইন</a>
            </div>
        </div>

        <main style="display:grid;gap:14px;">
            <?php if ($success): ?>
                <section class="rd-glass rd-pad" style="text-align:center;padding:34px 24px;" aria-labelledby="successTitle">
                    <span class="rd-sq rd-sq--wa" style="width:58px;height:58px;min-width:58px;border-radius:18px;margin-bottom:14px;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
                    </span>
                    <h1 id="successTitle" style="font-size:1.5rem;margin-bottom:8px;">আবেদন পৌঁছেছে</h1>
                    <?php if ($verifySent): ?>
                        <p style="font-size:14.5px;color:var(--rd-body);max-width:480px;margin:0 auto 20px;">আমরা আপনার ইমেইলে একটি ভেরিফিকেশন লিংক পাঠিয়েছি। লিংকটি খুলে ইমেইল যাচাই করুন — এরপর আপনার আবেদন অ্যাডমিনের অনুমোদনের অপেক্ষায় থাকবে।</p>
                    <?php else: ?>
                        <p style="font-size:14.5px;color:var(--rd-body);max-width:480px;margin:0 auto 20px;">আপনার আবেদন জমা হয়েছে, তবে ভেরিফিকেশন ইমেইল পাঠানো যায়নি। support@repdoc.xyz এ যোগাযোগ করুন।</p>
                    <?php endif; ?>
                    <a class="rd-btn rd-btn--primary" href="<?= e(repdoc_url('/')) ?>">হোমপেজে ফিরুন →</a>
                </section>
            <?php else: ?>
                <div>
                    <h1 style="font-size:clamp(1.45rem,2.5vw,1.9rem);font-weight:800;margin-bottom:6px;">অপারেটর অ্যাকাউন্টের আবেদন</h1>
                    <div class="rd-stepper" style="margin-bottom:0;margin-top:10px;">
                        <span class="rd-step current">১. ইমেইলে আবেদন</span>
                        <span class="rd-step">২. যাচাই ও অনুমোদন</span>
                        <span class="rd-step">৩. সাবস্ক্রিপশন ও সক্রিয়</span>
                    </div>
                </div>

                <div class="rd-notice rd-notice--info">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                    <span>নতুন নিবন্ধন <b>কেবল ইমেইলের মাধ্যমে</b>। অনুমোদনের পর পাসওয়ার্ড অথবা Google দিয়ে লগইন করা যাবে।</span>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="rd-notice rd-notice--err" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" novalidate style="display:grid;gap:14px;">
                    <?= csrf_field() ?>

                    <section class="rd-glass rd-pad" id="identity" style="display:grid;gap:14px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <span class="rd-sq" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;">০১</span>
                            <div>
                                <h2 style="font-size:1.1rem;">পরিচয় ও প্রতিষ্ঠান</h2>
                                <p style="font-size:13px;color:var(--rd-muted);">আইডেন্টিটির ধরন, প্রতিষ্ঠানের তথ্য ও ডকুমেন্ট দিন।</p>
                            </div>
                        </div>

                        <div class="rd-grid-2">
                            <div class="rd-field">
                                <label for="identity_type" class="rd-label">আইডেন্টিটির ধরন <em>*</em></label>
                                <select id="identity_type" name="identity_type" class="rd-select" required>
                                    <option value="">ধরন বেছে নিন</option>
                                    <?php foreach (entrepreneur_identity_types() as $v => $l): ?>
                                        <option value="<?= e($v) ?>"<?= $identityType === $v ? ' selected' : '' ?>><?= e($l) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="rd-field">
                                <label for="org_name" id="orgLabel" class="rd-label">প্রতিষ্ঠানের নাম <em>*</em></label>
                                <input type="text" id="org_name" name="org_name" class="rd-input" value="<?= e($orgName) ?>" maxlength="190" required>
                            </div>
                        </div>

                        <div class="rd-field" id="roleWrap">
                            <label for="applicant_role" class="rd-label">আপনার পদ / রোল <em>*</em></label>
                            <input type="text" id="applicant_role" name="applicant_role" class="rd-input" value="<?= e($applicantRole) ?>" maxlength="100">
                        </div>

                        <div class="rd-field">
                            <label for="id_address" class="rd-label">ঠিকানা <em>*</em></label>
                            <textarea id="id_address" name="id_address" class="rd-textarea" rows="2" required><?= e($idAddress) ?></textarea>
                        </div>

                        <div class="rd-field">
                            <label for="id_doc" id="docLabel" class="rd-label">আইডেন্টিটির ছবি <em>*</em></label>
                            <div class="rd-file-drop">
                                <span class="rd-file-drop__btn">ছবি নির্বাচন করুন</span>
                                <span class="rd-file-drop__hint">JPG বা PNG · সর্বোচ্চ ২ MB</span>
                                <input type="file" id="id_doc" name="id_doc" accept="image/jpeg,image/png" required>
                            </div>
                        </div>
                    </section>

                    <section class="rd-glass rd-pad" id="contact" style="display:grid;gap:14px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <span class="rd-sq rd-sq--2" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;">০২</span>
                            <div>
                                <h2 style="font-size:1.1rem;">যোগাযোগ</h2>
                                <p style="font-size:13px;color:var(--rd-muted);">যাচাই ও অনুমোদনের জন্য যোগাযোগের তথ্য।</p>
                            </div>
                        </div>

                        <div class="rd-field">
                            <label for="fullname" id="nameLabel" class="rd-label">আপনার নাম <em>*</em></label>
                            <input type="text" id="fullname" name="fullname" class="rd-input" value="<?= e($fullname) ?>" autocomplete="name" required>
                        </div>

                        <div class="rd-grid-2">
                            <div class="rd-field">
                                <label for="mobile" class="rd-label">মোবাইল <em>*</em></label>
                                <input type="tel" id="mobile" name="mobile" class="rd-input rd-tabular" value="<?= e($mobile) ?>" autocomplete="tel" required>
                            </div>
                            <div class="rd-field">
                                <label for="email" class="rd-label">ইমেইল <em>*</em></label>
                                <input type="email" id="email" name="email" class="rd-input" value="<?= e($email) ?>" autocomplete="email" required>
                            </div>
                        </div>
                    </section>

                    <section class="rd-glass rd-pad" id="area" style="display:grid;gap:14px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <span class="rd-sq rd-sq--3" style="width:36px;height:36px;min-width:36px;border-radius:11px;font-weight:800;">০৩</span>
                            <div>
                                <h2 style="font-size:1.1rem;">এলাকা ও প্রতিনিধি</h2>
                                <p style="font-size:13px;color:var(--rd-muted);">কাজের এলাকা ও স্থানীয় জনপ্রতিনিধির তথ্য।</p>
                            </div>
                        </div>

                        <div class="rd-field">
                            <label for="leader_title" class="rd-label">জনপ্রতিনিধি / প্রশাসকের পদ <em>*</em></label>
                            <select id="leader_title" name="leader_title" class="rd-select" required>
                                <option value="">পদ বেছে নিন</option>
                                <?php foreach (['chairman' => 'চেয়ারম্যান', 'panel' => 'প্যানেল চেয়ারম্যান', 'mayor' => 'মেয়র', 'admin' => 'প্রশাসক'] as $v => $l): ?>
                                    <option value="<?= e($v) ?>"<?= $leader === $v ? ' selected' : '' ?>><?= e($l) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="rd-grid-2">
                            <div class="rd-field">
                                <label for="chairman_name_bn" class="rd-label">চেয়ারম্যানের নাম (বাংলা) <em>*</em></label>
                                <input type="text" id="chairman_name_bn" name="chairman_name_bn" class="rd-input" value="<?= e($chairBn) ?>" placeholder="চেয়ারম্যানের নাম" required>
                            </div>
                            <div class="rd-field">
                                <label for="chairman_name_en" class="rd-label">চেয়ারম্যানের নাম (ইংরেজি)</label>
                                <input type="text" id="chairman_name_en" name="chairman_name_en" class="rd-input" value="<?= e($chairEn) ?>" placeholder="Name in English">
                            </div>
                        </div>

                        <div class="rd-grid-3">
                            <div class="rd-field">
                                <label for="division" class="rd-label">বিভাগ <em>*</em></label>
                                <select id="division" name="division" class="rd-select" required>
                                    <option value="">বিভাগ বেছে নিন</option>
                                </select>
                            </div>
                            <div class="rd-field">
                                <label for="district" class="rd-label">জেলা <em>*</em></label>
                                <select id="district" name="district" class="rd-select" required>
                                    <option value="">আগে বিভাগ বেছে নিন</option>
                                </select>
                            </div>
                            <div class="rd-field">
                                <label for="upazila" class="rd-label">উপজেলা <em>*</em></label>
                                <select id="upazila" name="upazila" class="rd-select" required>
                                    <option value="">আগে জেলা বেছে নিন</option>
                                </select>
                            </div>
                        </div>

                        <div class="rd-grid-2">
                            <div class="rd-field">
                                <label for="area_type" class="rd-label">এলাকার ধরন <em>*</em></label>
                                <select id="area_type" class="rd-select" required>
                                    <option value="union">ইউনিয়ন পরিষদ</option>
                                    <option value="municipality">পৌরসভা</option>
                                    <option value="city">সিটি কর্পোরেশন</option>
                                </select>
                            </div>
                            <div class="rd-field" id="unionWrap">
                                <label for="union_parishad" class="rd-label">ইউনিয়ন পরিষদ <em>*</em></label>
                                <select id="union_parishad" name="union_parishad" class="rd-select" required>
                                    <option value="">আগে উপজেলা বেছে নিন</option>
                                </select>
                            </div>
                            <div class="rd-field" id="pouroWrap" hidden>
                                <label for="pouro_name" class="rd-label">পৌরসভা <em>*</em></label>
                                <select id="pouro_name" name="union_parishad" class="rd-select" disabled>
                                    <option value="">আগে জেলা বেছে নিন</option>
                                </select>
                            </div>
                            <div class="rd-field" id="cityWrap" hidden>
                                <label for="city_name" class="rd-label">সিটি কর্পোরেশন <em>*</em></label>
                                <select id="city_name" name="union_parishad" class="rd-select" disabled>
                                    <option value="">আগে জেলা বেছে নিন</option>
                                </select>
                            </div>
                        </div>

                        <div class="rd-field">
                            <label for="message" class="rd-label">বার্তা <span style="font-weight:500;color:var(--rd-muted);">(ঐচ্ছিক)</span></label>
                            <textarea id="message" name="message" class="rd-textarea" rows="3"><?= e($message) ?></textarea>
                        </div>
                    </section>

                    <div class="rd-glass rd-pad" style="display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between;">
                        <div class="rd-captcha-wrap">
                            <?= repdoc_math_captcha_field() ?>
                        </div>
                        <div class="rd-apply-actions" style="display:flex;flex-wrap:wrap;gap:10px;">
                            <a class="rd-btn rd-btn--glass" href="<?= e(repdoc_url('/')) ?>">হোমপেজ</a>
                            <button type="submit" class="rd-btn rd-btn--primary" style="min-height:48px;padding-inline:26px;">আবেদন জমা দিন →</button>
                        </div>
                    </div>
                </form>

                <script>
                (function () {
                    var type = document.getElementById('identity_type');
                    if (!type) return;
                    var orgLabel = document.getElementById('orgLabel');
                    var roleWrap = document.getElementById('roleWrap');
                    var roleInput = document.getElementById('applicant_role');
                    var docLabel = document.getElementById('docLabel');
                    var nameLabel = document.getElementById('nameLabel');
                    function update() {
                        var office = type.value === 'office_staff';
                        var shop = type.value === 'shop_owner';
                        if (orgLabel) orgLabel.innerHTML = shop ? 'দোকানের নাম <em>*</em>' : 'অফিসের নাম <em>*</em>';
                        if (docLabel) docLabel.innerHTML = shop ? 'ট্রেড লাইসেন্সের ছবি <em>*</em>' : 'অফিস আইডি কার্ডের ছবি <em>*</em>';
                        if (nameLabel) nameLabel.innerHTML = shop ? 'মালিকের নাম <em>*</em>' : (office ? 'কর্মীর নাম <em>*</em>' : 'আপনার নাম <em>*</em>');
                        if (roleWrap) roleWrap.hidden = !office;
                        if (roleInput) roleInput.required = office;
                    }
                    type.addEventListener('change', update);
                    update();
                })();
                </script>
                <script>
                (function () {
                    var GEO = <?= json_encode(repdoc_url('genaretor/prottoyon/api/geo.php')) ?>;
                    var prev = {
                        district: <?= json_encode($district) ?>,
                        upazila: <?= json_encode($upazila) ?>,
                        union: <?= json_encode($union) ?>
                    };
                    var divSel = document.getElementById('division');
                    var disSel = document.getElementById('district');
                    var upaSel = document.getElementById('upazila');
                    var uniSel = document.getElementById('union_parishad');
                    if (!divSel || !disSel || !upaSel || !uniSel) return;
                    function fill(sel, rows, placeholder) {
                        sel.innerHTML = '';
                        var opt = document.createElement('option');
                        opt.value = ''; opt.textContent = placeholder; sel.appendChild(opt);
                        rows.forEach(function (r) {
                            var o = document.createElement('option');
                            o.value = r.name_bn; o.textContent = r.name_bn + ' (' + r.name_en + ')';
                            o.setAttribute('data-id', r.id); sel.appendChild(o);
                        });
                    }
                    function selId(sel) {
                        var o = sel.options[sel.selectedIndex];
                        return o ? parseInt(o.getAttribute('data-id') || '0', 10) : 0;
                    }
                    function pick(sel, name) {
                        if (!name) return false;
                        var found = false;
                        Array.prototype.forEach.call(sel.options, function (o) {
                            if (o.value === name) { sel.value = name; found = true; }
                        });
                        return found;
                    }
                    function get(action, params) {
                        var q = 'action=' + encodeURIComponent(action);
                        Object.keys(params).forEach(function (k) { q += '&' + k + '=' + encodeURIComponent(params[k]); });
                        return fetch(GEO + '?' + q).then(function (r) { return r.json(); }).catch(function () { return []; });
                    }
                    function loadDistricts(divId, keep) {
                        fill(disSel, [], 'লোড হচ্ছে…'); fill(upaSel, [], 'আগে জেলা বেছে নিন'); fill(uniSel, [], 'আগে উপজেলা বেছে নিন');
                        if (!divId) { fill(disSel, [], 'আগে বিভাগ বেছে নিন'); return; }
                        get('districts', { division_id: divId }).then(function (rows) {
                            fill(disSel, rows, 'জেলা বেছে নিন');
                            if (keep && pick(disSel, keep)) loadUpazilas(selId(disSel), prev.upazila, prev.union);
                        });
                    }
                    function loadUpazilas(disId, keepU, keepN) {
                        fill(upaSel, [], 'লোড হচ্ছে…'); fill(uniSel, [], 'আগে উপজেলা বেছে নিন');
                        if (!disId) { fill(upaSel, [], 'আগে জেলা বেছে নিন'); return; }
                        get('upazilas', { district_id: disId }).then(function (rows) {
                            fill(upaSel, rows, 'উপজেলা বেছে নিন');
                            if (keepU && pick(upaSel, keepU)) loadUnions(selId(upaSel), keepN);
                        });
                    }
                    function loadUnions(upaId, keep) {
                        fill(uniSel, [], 'লোড হচ্ছে…');
                        if (!upaId) { fill(uniSel, [], 'আগে উপজেলা বেছে নিন'); return; }
                        get('unions', { upazila_id: upaId }).then(function (rows) {
                            fill(uniSel, rows, 'ইউনিয়ন বেছে নিন');
                            if (keep) pick(uniSel, keep);
                        });
                    }
                    function loadMunicipalities(disId, keep) {
                        var p = document.getElementById('pouro_name'); if (!p) return;
                        fill(p, [], 'লোড হচ্ছে…');
                        if (!disId) { fill(p, [], 'আগে জেলা বেছে নিন'); return; }
                        get('municipalities', { district_id: disId }).then(function (rows) {
                            fill(p, rows, 'পৌরসভা বেছে নিন');
                            if (keep) pick(p, keep);
                        });
                    }
                    function loadCities(disId) {
                        var c = document.getElementById('city_name'); if (!c) return;
                        fill(c, [], 'লোড হচ্ছে…');
                        if (!disId) { fill(c, [], 'আগে জেলা বেছে নিন'); return; }
                        get('city-corporations', { district_id: disId }).then(function (rows) {
                            fill(c, rows.length ? rows : [], rows.length ? 'সিটি কর্পোরেশন বেছে নিন' : 'এখানে সিটি কর্পোরেশন নেই');
                        });
                    }
                    divSel.addEventListener('change', function () { loadDistricts(selId(divSel), ''); });
                    disSel.addEventListener('change', function () { var id = selId(disSel); loadUpazilas(id, '', ''); loadMunicipalities(id, ''); loadCities(id); });
                    upaSel.addEventListener('change', function () { loadUnions(selId(upaSel), ''); });
                    var unionWrap = document.getElementById('unionWrap');
                    var pouroWrap = document.getElementById('pouroWrap');
                    var cityWrap = document.getElementById('cityWrap');
                    var pouroInput = document.getElementById('pouro_name');
                    var cityInput = document.getElementById('city_name');
                    function applyAreaMode() {
                        var s = document.getElementById('area_type');
                        var m = s ? s.value : 'union';
                        if (unionWrap) unionWrap.hidden = (m !== 'union');
                        if (pouroWrap) pouroWrap.hidden = (m !== 'municipality');
                        if (cityWrap) cityWrap.hidden = (m !== 'city');
                        if (uniSel) { uniSel.disabled = (m !== 'union'); uniSel.required = (m === 'union'); }
                        if (pouroInput) { pouroInput.disabled = (m !== 'municipality'); pouroInput.required = (m === 'municipality'); }
                        if (cityInput) { cityInput.disabled = (m !== 'city'); cityInput.required = (m === 'city'); }
                    }
                    var areaTypeSel = document.getElementById('area_type');
                    if (areaTypeSel) areaTypeSel.addEventListener('change', applyAreaMode);
                    applyAreaMode();
                    get('divisions', {}).then(function (rows) {
                        fill(divSel, rows, 'বিভাগ বেছে নিন');
                        if (prev.district) {
                            get('locate', { district: prev.district, upazila: prev.upazila }).then(function (loc) {
                                if (!loc || !loc.division_id) return;
                                get('divisions', {}).then(function () {
                                    Array.prototype.forEach.call(divSel.options, function (o) {
                                        if (o.getAttribute('data-id') === String(loc.division_id)) divSel.value = o.value;
                                    });
                                    if (divSel.value) loadDistricts(loc.division_id, prev.district);
                                });
                            });
                        }
                    });
                })();
                </script>
            <?php endif; ?>
        </main>
    </div>

    <nav class="rd-bottomnav" aria-label="কুইক নেভিগেশন ডক">
        <a href="<?= e(repdoc_url('/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg><span>হোম</span></a>
        <a href="<?= e(repdoc_url('public/login/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>লগইন</span></a>
        <a href="<?= e(repdoc_url('Entrepreneur/apply/')) ?>" class="active" aria-current="page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg><span>আবেদন</span></a>
        <a href="<?= e(repdoc_url('public/forgot/')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7.5" cy="15.5" r="4.5"/><path d="M11 12l9-9M17 6l3 3"/></svg><span>রিসেট</span></a>
        <a href="https://wa.me/8801336710020" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg><span>সহায়তা</span></a>
    </nav>
    <script src="/src/assets/v4/js/ui-polish.js?v=42" defer></script>
    <script src="/src/assets/v4/js/i18n-v4.js?v=42" defer></script>
</body>
</html>
