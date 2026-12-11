<?php
declare(strict_types=1);

/**
 * Repdoc — admin: passport photo tool.
 *
 * Two jobs:
 *   1. Settings — the default AI prompt, who may use the tool (UDC + admins,
 *      or admins only), how long generated files are kept and which provider
 *      keys exist. Users bring their own Gemini key (BYOK); server keys are
 *      admin fallbacks. Stored in love/passport_settings.json + user_settings.
 *   2. Review — every generated photo under love/passport/<user>/, with the
 *      owner, size and age, a preview (streamed through tools/passport/file.php)
 *      and a delete action.
 *
 * Group 6 admin-theme conversion, 2026-12-11: shared .dash-grid /
 * .field / .field-row / .adm-mgr-list / .admin-table / .admin-empty;
 * the files list is now a shared card-row table; settings and delete
 * forms submit via data-live with the repdoc:live-applied reload
 * listener; no inline styles, no own style block. Backend logic unchanged.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/passport.php';

/** Absolute path of a user's passport folder (never created here). */
function admin_passport_dir(int $userId): string
{
    return dirname(__DIR__) . '/love/passport/' . $userId;
}

/** A stored file name is always pass_ or src_ plus a safe image extension. */
function admin_passport_filename(string $name): string
{
    $name = trim($name);
    if (!preg_match('/^(pass|src)_[A-Za-z0-9]{6,64}\.(jpg|jpeg|png|webp)$/i', $name)) return '';
    return $name;
}

/**
 * The tool only streams the names it generates (pass_ + 32 hex, src_ + 24 hex,
 * see passport_file_path()). Anything else can be listed and deleted here, but
 * has no preview and no download — so the page says so instead of showing a
 * broken image.
 */
function admin_passport_streamable(string $name): bool
{
    return (bool) preg_match('/^(pass_[a-f0-9]{32}|src_[a-f0-9]{24})\.(jpg|png|webp)$/', $name);
}


/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the admin/seo.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$ppFinish = static function (string $url, array|string|null $field = null): void {
    if (admin_live_request()) {
        $flash = flash_get();
        $type = (string) ($flash['type'] ?? '');
        $payload = [
            'ok'      => $flash !== null && $type !== 'error' && $field === null,
            'type'       => $type,
            'message' => (string) ($flash['message'] ?? 'কিছুই হয়নি — আবার চেষ্টা করুন।'),
            'refresh' => true,
            'url'     => $url,
        ];
        if (is_array($field) && $field !== []) $payload['fields'] = $field;
        elseif (is_string($field) && $field !== '') $payload['field'] = $field;
        admin_live_json($payload);
    }
    redirect($url);
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'সেশন শেষ হয়ে গেছে — আবার চেষ্টা করুন।');
        $ppFinish('passport.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'settings' || $action === 'restore_prompt') {
        $prompt = $action === 'restore_prompt'
            ? repdoc_passport_builtin_prompt()
            : (string) ($_POST['prompt'] ?? '');

        $result = repdoc_passport_save([
            'prompt'          => $prompt,
            'access'          => (string) ($_POST['access'] ?? 'udc'),
            'retention_hours' => (string) ($_POST['retention_hours'] ?? '24'),
        ]);
        if (!$result['ok']) {
            flash_set('error', 'love/passport_settings.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
        } elseif ($action === 'restore_prompt') {
            flash_set('ok', 'ডিফল্ট প্রম্পট ফিরিয়ে আনা হয়েছে।');
        } else {
            flash_set('ok', 'পাসপোর্ট টুলের সেটিংস সেভ হয়েছে।');
        }
        $ppFinish('passport.php');
    }

    if ($action === 'delete_file') {
        $userId = (int) ($_POST['u'] ?? 0);
        $file   = admin_passport_filename((string) ($_POST['f'] ?? ''));
        $path   = ($userId > 0 && $file !== '') ? admin_passport_dir($userId) . '/' . $file : '';

        if ($path !== '' && is_file($path) && @unlink($path)) {
            flash_set('ok', 'ফাইলটি মুছে ফেলা হয়েছে (' . $file . ')।');
        } else {
            flash_set('warn', 'ফাইলটি পাওয়া যায়নি বা মুছে ফেলা যায়নি।');
        }
        $ppFinish('passport.php' . ($userId > 0 ? '?u=' . $userId : ''));
    }

    if ($action === 'delete_user') {
        $userId = (int) ($_POST['u'] ?? 0);
        $dir    = $userId > 0 ? admin_passport_dir($userId) : '';
        $count  = 0;

        if ($dir !== '' && is_dir($dir)) {
            foreach ((array) @scandir($dir) as $entry) {
                $entry = (string) $entry;
                if (admin_passport_filename($entry) === '') continue;
                if (@unlink($dir . '/' . $entry)) $count++;
            }
        }
        flash_set($count > 0 ? 'ok' : 'warn', $count > 0
            ? 'ইউজার #' . $userId . '-এর ' . $count . 'টি ফাইল মুছে ফেলা হয়েছে।'
            : 'মুছে ফেলার মতো ফাইল পাওয়া যায়নি।');
        $ppFinish('passport.php');
    }

    flash_set('warn', 'অজানা অনুরোধ — কিছুই বদলায়নি।');
    $ppFinish('passport.php');
}

$settings  = repdoc_passport_settings();
$providers = repdoc_passport_provider_status();
$keyUsers  = repdoc_passport_user_key_count();
$price     = tool_price('passport_photo');

/** Collect every stored file for every user folder. */
$files = [];
$dirs  = (array) @glob(dirname(__DIR__) . '/love/passport/*', GLOB_ONLYDIR);
foreach ($dirs as $dir) {
    $userId = (int) basename((string) $dir);
    if ($userId <= 0) continue;
    foreach ((array) @scandir((string) $dir) as $entry) {
        $entry = (string) $entry;
        $name  = admin_passport_filename($entry);
        if ($name === '') continue;
        $path = $dir . '/' . $entry;
        if (!is_file($path)) continue;

        $files[] = [
            'user'       => $userId,
            'name'       => $name,
            'kind'       => str_starts_with($name, 'pass_') ? 'generated' : 'upload',
            'streamable' => admin_passport_streamable($name),
            'size'       => (int) @filesize($path),
            'mtime'      => (int) @filemtime($path),
        ];
    }
}
usort($files, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

/** Owner names for the ids we show. */
$owners = [];
$ids = array_values(array_unique(array_map(static fn(array $f): int => (int) $f['user'], $files)));
if ($ids !== []) {
    $db = repdoc_db();
    if ($db) {
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = $db->prepare('SELECT id, fullname, email, role FROM users WHERE id IN (' . $in . ')');
            $st->execute($ids);
            foreach ($st->fetchAll() as $row) {
                $owners[(int) $row['id']] = $row;
            }
        } catch (Throwable $e) {}
    }
}

$filterUser = isset($_GET['u']) ? (int) $_GET['u'] : 0;
$query      = trim((string) ($_GET['q'] ?? ''));

$shown = [];
foreach ($files as $file) {
    if ($filterUser > 0 && (int) $file['user'] !== $filterUser) continue;
    if ($query !== '') {
        $owner = $owners[(int) $file['user']] ?? null;
        $haystack = mb_strtolower(
            $file['name'] . ' ' . $file['user'] . ' '
            . (string) ($owner['fullname'] ?? '') . ' ' . (string) ($owner['email'] ?? ''),
            'UTF-8'
        );
        if (mb_stripos($haystack, mb_strtolower($query, 'UTF-8')) === false) continue;
    }
    $shown[] = $file;
}

$totalSize = 0;
$generated = 0;
foreach ($files as $file) {
    $totalSize += (int) $file['size'];
    if ($file['kind'] === 'generated') $generated++;
}
$sizeLabel = static function (int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1024 * 1024) return number_format($bytes / 1024, 1) . ' KB';
    return number_format($bytes / (1024 * 1024), 2) . ' MB';
};
$aged = static function (int $mtime): string {
    $diff = time() - $mtime;
    if ($diff < 60) return 'এইমাত্র';
    if ($diff < 3600) return intdiv($diff, 60) . ' মিনিট আগে';
    if ($diff < 86400) return intdiv($diff, 3600) . ' ঘণ্টা আগে';
    return intdiv($diff, 86400) . ' দিন আগে';
};

admin_page_start('পাসপোর্ট ছবি', 'passport.php');
admin_notice();
?>

<div class="admin-page-head">
    <div>
        <span class="kicker">টুলস</span>
        <h1 class="admin-title">পাসপোর্ট ছবি</h1>
        <p class="admin-sub">
            টুলের ডিফল্ট AI প্রম্পট, কে ব্যবহার করতে পারবে আর ফাইল কতক্ষণ রাখা হবে — সব এখান থেকে।
            নিচে ইউজারদের তৈরি করা ছবিগুলো দেখা, ডাউনলোড আর মুছে ফেলা যাবে।
        </p>
    </div>
    <div class="admin-row-actions">
        <a class="btn btn-secondary" href="../tools/passport/" target="_blank" rel="noopener">ভিজিট সাইট</a>
        <a class="btn btn-secondary" href="pricing.php">দাম: <?= (int) $price ?> ক্রেডিট</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-file"/></svg></span><span class="stat-text"><span class="k">সংরক্ষিত ফাইল</span><span class="v"><?= count($files) ?></span><span class="s">আপলোড করা ফাইল</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-camera"/></svg></span><span class="stat-text"><span class="k">তৈরি করা ছবি</span><span class="v"><?= $generated ?></span><span class="s">জেনারেট করা ছবি</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-wallet"/></svg></span><span class="stat-text"><span class="k">মোট সাইজ</span><span class="v"><?= e($sizeLabel($totalSize)) ?></span><span class="s">সব ফাইল মিলিয়ে</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-users"/></svg></span><span class="stat-text"><span class="k">ইউজার ফোল্ডার</span><span class="v"><?= count(array_unique(array_map(static fn(array $f): int => (int) $f['user'], $files))) ?></span><span class="s">আলাদা ইউজার</span></span></div>
    <div class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pulse"/></svg></span><span class="stat-text"><span class="k">রিটেনশন</span><span class="v"><?= (int) $settings['retention_hours'] ?> ঘণ্টা</span><span class="s">এর পর ফাইল মুছে যায়</span></span></div>
</div>

<div class="dash-grid">
    <div class="dash-main panel">
        <div class="panel-head">সেটিংস</div>
        <div class="panel-body">
            <form method="post" action="passport.php" data-live>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="settings">

                <div class="field">
                    <label for="pp-prompt">ডিফল্ট প্রম্পট (AI ছবি তৈরির নির্দেশনা)</label>
                    <textarea id="pp-prompt" name="prompt" rows="8" maxlength="3000"><?= e((string) $settings['prompt']) ?></textarea>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="pp-access">কে ব্যবহার করতে পারবে</label>
                        <select id="pp-access" name="access">
                            <?php foreach (repdoc_passport_access_options() as $value => $label): ?>
                                <option value="<?= e($value) ?>"<?= $settings['access'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="pp-retention">ফাইল কতক্ষণ রাখা হবে (ঘণ্টা, ১–১৬৮)</label>
                        <input type="number" id="pp-retention" name="retention_hours" min="1" max="168" step="1" value="<?= (int) $settings['retention_hours'] ?>">
                    </div>
                </div>

                <div class="admin-row-actions">
                    <button type="submit" class="btn btn-primary">সেটিংস সেভ করুন</button>
                    <button type="submit" class="btn btn-secondary" name="action" value="restore_prompt" data-confirm="কাস্টম প্রম্পট মুছে ডিফল্ট প্রম্পট ফিরিয়ে আনবেন?">ডিফল্ট প্রম্পট ফিরিয়ে আনুন</button>
                </div>

                <p class="admin-sub">
                    প্রম্পট খুব ছোট হলে (৪০ অক্ষরের কম) সেভ হবে না — তখন পুরনো ডিফল্টটাই থাকবে।
                    ব্যবহারকারী চাইলে টুল পেজে নিজের প্রম্পট লিখতে পারবে; এটা শুধু ডিফল্ট।
                </p>
            </form>
        </div>
    </div>

    <div class="dash-side panel">
        <div class="panel-head">ইমেজ প্রোভাইডার <span class="count"><?= e(strtoupper((string) $providers['mode'])) ?></span></div>
        <div class="panel-body">
            <div class="adm-mgr-list">
                <div class="adm-mgr-row">
                    <span class="tool-dot<?= $keyUsers > 0 ? ' is-ok' : '' ?>"></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name">ইউজারের নিজের Gemini key</div>
                        <div class="adm-mgr-sub"><?= $keyUsers > 0 ? $keyUsers . ' জন সেভ করেছেন' : 'এখনো কেউ সেভ করেনি' ?></div>
                    </div>
                </div>
                <div class="adm-mgr-row">
                    <span class="tool-dot<?= $providers['pollinations'] ? ' is-ok' : '' ?>"></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name">Pollinations / FLUX (সার্ভার fallback)</div>
                        <div class="adm-mgr-sub"><?= $providers['pollinations'] ? 'কী সেট আছে' : 'কী নেই' ?></div>
                    </div>
                </div>
                <div class="adm-mgr-row">
                    <span class="tool-dot<?= $providers['gemini'] ? ' is-ok' : '' ?>"></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name">Gemini image (সার্ভার fallback)</div>
                        <div class="adm-mgr-sub"><?= $providers['gemini'] ? 'কী সেট আছে' : 'কী নেই' ?></div>
                    </div>
                </div>
                <div class="adm-mgr-row">
                    <span class="tool-dot is-ok"></span>
                    <div class="adm-mgr-main">
                        <div class="adm-mgr-name">কী না থাকলে সাধারণ ক্রপ (AI ছাড়া)</div>
                    </div>
                </div>
            </div>
            <p class="admin-sub">
                ইউজাররা <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">AI Studio</a>
                থেকে নিজের Gemini key নিয়ে টুল পেজে সেভ করে। key <code>user_settings</code>-এ
                AES-256-GCM দিয়ে এনক্রিপ্ট থাকে (secret: <code class="adm-code">love/passport_keys.secret</code>) এবং
                কখনো এই পেজে বা টুল পেজে দেখানো হয় না। সার্ভারের
                <code>GEMINI_API_KEY</code> / <code>POLLINATIONS_API_KEY</code> শুধু অ্যাডমিনের
                fallback হিসেবে ব্যবহৃত হয়।
            </p>
            <div class="adm-code-row"><span>এনক্রিপশন সিক্রেট</span><code>love/passport_keys.secret</code></div>
            <div class="adm-code-row"><span>ইউজার ছবির ফোল্ডার</span><code>love/passport/&lt;ইউজার-আইডি&gt;/</code></div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        ইউজারদের ছবি
        <span class="count"><?= count($shown) ?> দেখানো হচ্ছে / <?= count($files) ?></span>
    </div>
    <div class="panel-body">
        <form class="filter-bar" method="get" action="passport.php">
            <div class="field">
                <label for="pp-q">খুঁজুন (নাম, ইমেইল বা ফাইল)</label>
                <input type="search" id="pp-q" name="q" value="<?= e($query) ?>" placeholder="যেমন: rahim@ বা pass_9f2c">
            </div>
            <div class="field">
                <label for="pp-u">ইউজার আইডি</label>
                <input type="number" id="pp-u" name="u" min="0" step="1" value="<?= $filterUser > 0 ? (int) $filterUser : '' ?>" placeholder="সব">
            </div>
            <div class="admin-row-actions">
                <button type="submit" class="btn btn-primary btn-sm">ফিল্টার</button>
                <?php if ($query !== '' || $filterUser > 0): ?>
                    <a class="btn btn-secondary btn-sm" href="passport.php">রিসেট</a>
                <?php endif; ?>
                <?php if ($filterUser > 0): ?>
                    <button type="submit" class="btn btn-danger btn-sm" form="ppDeleteUser" data-confirm="এই ইউজারের সব ছবি মুছে ফেলবেন? এটি ফেরানো যাবে না।" data-confirm-danger>এই ইউজারের সব মুছুন</button>
                <?php endif; ?>
            </div>
        </form>

        <form id="ppDeleteUser" method="post" action="passport.php" data-live>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="u" value="<?= (int) $filterUser ?>">
        </form>

        <?php if ($shown === []): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">photo_camera</span></div>
                <div class="ae-title">এখানে কোনো ছবি নেই</div>
                <div class="ae-text"><?= $files === [] ? 'এখনো কোনো ছবি তৈরি হয়নি — অথবা রিটেনশন সময় পেরিয়ে সব মুছে গেছে।' : 'এই ফিল্টারে কোনো ফাইল নেই।' ?></div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <thead><tr><th>ফাইল</th><th>মালিক</th><th>সাইজ</th><th>বয়স</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($shown as $file): ?>
                        <?php
                        $owner = $owners[(int) $file['user']] ?? null;
                        $url   = '../tools/passport/file.php?u=' . (int) $file['user'] . '&amp;f=' . rawurlencode((string) $file['name']);
                        ?>
                        <tr>
                            <td class="admin-cell-title wrap">
                                <span class="admin-user-cell">
                                    <?php if ($file['streamable']): ?>
                                        <img class="admin-thumb" src="<?= $url ?>" alt="<?= e((string) $file['name']) ?>" loading="lazy" width="44" height="32">
                                    <?php else: ?>
                                        <span class="admin-thumb is-none"><span class="material-icons" aria-hidden="true">broken_image</span></span>
                                    <?php endif; ?>
                                    <span><span class="cell-name"><?= e((string) $file['name']) ?></span>
                                    <span class="admin-chip-status<?= $file['kind'] === 'generated' ? ' is-approved' : ' is-muted' ?>"><?= $file['kind'] === 'generated' ? 'তৈরি' : 'আপলোড' ?></span>
                                    <?php if (!$file['streamable']): ?>
                                        <span class="cell-sub">নামটা টুলের নিয়মে নেই (পুরনো ফাইল) — প্রিভিউ/ডাউনলোড হয় না, তবে মুছে ফেলা যাবে।</span>
                                    <?php endif; ?></span>
                                </span>
                            </td>
                            <td data-label="মালিক">
                                <span class="cell-name">ইউজার #<?= (int) $file['user'] ?></span>
                                <?php if ($owner): ?>
                                    <span class="cell-sub"><?= e((string) ($owner['fullname'] !== '' ? $owner['fullname'] : $owner['email'])) ?><?php if (!empty($owner['email'])): ?> (<?= e((string) $owner['email']) ?>)<?php endif; ?></span>
                                <?php else: ?>
                                    <span class="cell-sub">(ডেটাবেসে ইউজার নেই)</span>
                                <?php endif; ?>
                            </td>
                            <td class="num" data-label="সাইজ"><span class="cell-sub"><?= e($sizeLabel((int) $file['size'])) ?></span></td>
                            <td data-label="বয়স"><span class="cell-sub"><?= e($aged((int) $file['mtime'])) ?> · <?= e(date('d M Y, H:i', (int) $file['mtime'])) ?></span></td>
                            <td class="admin-actions">
                                <span class="admin-row-actions">
                                    <?php if ($file['streamable']): ?>
                                        <a class="btn btn-secondary btn-sm" href="<?= $url ?>&amp;download=1">ডাউনলোড</a>
                                    <?php endif; ?>
                                    <form method="post" action="passport.php" data-live>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_file">
                                        <input type="hidden" name="u" value="<?= (int) $file['user'] ?>">
                                        <input type="hidden" name="f" value="<?= e((string) $file['name']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="«<?= e((string) $file['name']) ?>» ফাইলটি মুছে ফেলবেন?" data-confirm-danger>মুছুন</button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="admin-sub">
                ফাইলগুলো থাকে <code>love/passport/&lt;ইউজার-আইডি&gt;/</code>-তে এবং সরাসরি ওয়েব-পাথ নয় —
                শুধু <code>tools/passport/file.php</code> দিয়ে স্ট্রিম হয় (মালিক বা অ্যাডমিন)।
                রিটেনশন পার হলে টুল খোলার সময় পুরনো ফাইল নিজে নিজেই মুছে যায়।
            </p>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    /* Live submit refresh: the shell handler ignores res.refresh, so the
       page reloads itself after the toast (same pattern as admin/seo.php). */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) {
            setTimeout(function () { location.reload(); }, 1200);
        }
    });
})();
</script>

<?php admin_page_end(); ?>
