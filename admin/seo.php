<?php
declare(strict_types=1);

/**
 * Repdoc — admin: SEO (single page).
 *
 * Replaces the old English seo-health.php (audit / health / index controls /
 * keywords / Search Console tabs) and the separate meta-pixel.php settings
 * page. Same backends, ported handlers:
 *   - audit + health   → src/seo_audit.php (cached in love/seo-audit.json)
 *   - index controls   → src/seo_controls.php (love/seo-controls.json)
 *   - Search Console   → src/gsc.php (refresh token in love/gsc-oauth.json)
 *   - IndexNow         → src/indexnow.php (key file at site root,
 *                        state in love/indexnow_settings.json)
 *   - Meta Pixel       → love/meta_pixel_settings.json (unchanged)
 *   - Org identity, GSC/Bing snapshot, work log
 *                      → src/seo_settings.php (love/seo_settings.json,
 *                        love/seo-log.json)
 *
 * The page never calls Google on load; GSC data is cache-first and only
 * refreshes when a button posts back. Bing has no API integration — its
 * card shows the manually maintained snapshot, always with its date.
 */

require_once __DIR__ . '/includes/layout.php';
require_once dirname(__DIR__) . '/src/seo_audit.php';
require_once dirname(__DIR__) . '/src/gsc.php';
require_once dirname(__DIR__) . '/src/indexnow.php';
require_once dirname(__DIR__) . '/src/seo_settings.php';
require_once dirname(__DIR__) . '/src/sitemap.php';

@set_time_limit(60);

$tab = (string) ($_GET['tab'] ?? 'ov');
if (!in_array($tab, ['ov', 'controls', 'reports', 'settings'], true)) {
    $tab = 'ov';
}

/** Existing files under src/assets/image/ for the default-OG picker. */
$ogImageOptions = [];
foreach (glob(REPDOC_ROOT . '/src/assets/image/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [] as $ogFile) {
    $ogImageOptions[] = 'src/assets/image/' . basename($ogFile);
}
sort($ogImageOptions);

$postAction = (string) ($_POST['action'] ?? (isset($_POST['audit_refresh']) ? 'audit_refresh' : ''));

/**
 * Live (Ajax) finish for data-live forms: JSON + page refresh, following
 * the src/my_union.php precedent ('refresh' => true, 'url' => ...). The
 * no-JS path keeps the existing flash + redirect. flash_get() consumes
 * the flash, so it is read only on the live path.
 */
$seoFinish = static function (string $url, array|string|null $field = null): void {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $postAction !== '') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'নিরাপত্তা টোকেন মিলেনি — পেজ রিলোড করে আবার চেষ্টা করুন।');
        $seoFinish('seo.php?tab=' . $tab);
    }

    $seoField = null;
    switch ($postAction) {
        case 'audit_refresh':
            $fresh = repdoc_seo_audit(true);
            flash_set('ok', 'অডিট আবার চালানো হয়েছে — ' . count($fresh['pages']) . 'টি পেজ যাচাই হয়েছে।');
            break;

        case 'seo_toggle':
            $path = (string) ($_POST['path'] ?? '');
            $mode = (string) ($_POST['mode'] ?? '');
            if ($mode === 'reset') {
                $result = repdoc_seo_reset_indexable($path);
            } elseif ($mode === 'index' || $mode === 'noindex') {
                $result = repdoc_seo_set_indexable($path, $mode === 'index');
            } else {
                $result = ['ok' => false, 'error' => 'অজানা টগল অ্যাকশন।'];
            }
            if ($result['ok']) {
                @unlink(REPDOC_LOVE . DIRECTORY_SEPARATOR . 'seo-audit.json');
                flash_set('ok', '/' . $path . ' — index কন্ট্রোল সেভ হয়েছে।');
            } else {
                flash_set('error', $result['error']);
            }
            $seoFinish('seo.php?tab=controls');

        case 'gsc_connect':
            @set_time_limit(90);
            $token = trim((string) ($_POST['refresh_token'] ?? ''));
            $clientId = trim((string) ($_POST['client_id'] ?? ''));
            $clientSecret = trim((string) ($_POST['client_secret'] ?? ''));
            if ($token === '') {
                flash_set('error', 'আগে refresh token পেস্ট করুন।');
                $seoField = 'refresh_token';
            } elseif (($clientId === '') !== ($clientSecret === '')) {
                flash_set('error', 'Client ID ও Client secret দুটোই দিন, অথবা দুটোই খালি রাখুন।');
                $seoField = $clientId === '' ? 'client_id' : 'client_secret';
            } else {
                $check = repdoc_gsc_validate($token, $clientId, $clientSecret);
                if (!$check['ok']) {
                    flash_set('error', 'টোকেন গ্রহণ হয়নি: ' . $check['error']);
                } else {
                    $save = repdoc_gsc_token_save($token, $clientId, $clientSecret);
                    if (!$save['ok']) {
                        flash_set('error', $save['error']);
                    } else {
                        repdoc_gsc_cache_clear();
                        $entries = [];
                        $sitemaps = repdoc_gsc_sitemaps();
                        if ($sitemaps['ok']) $entries['sitemaps'] = ['data' => $sitemaps['data']];
                        $totals = repdoc_gsc_perf([], 30, 1);
                        if ($totals['ok']) $entries['totals'] = ['data' => $totals['data']];
                        $queries = repdoc_gsc_perf(['query'], 30, 10);
                        if ($queries['ok']) $entries['queries'] = ['data' => $queries['data']];
                        $pages = repdoc_gsc_perf(['page'], 30, 10);
                        if ($pages['ok']) $entries['pages'] = ['data' => $pages['data']];
                        if ($entries) repdoc_gsc_cache_put($entries);
                        flash_set('ok', 'Search Console কানেক্ট হয়েছে — ' . $check['property'] . ' (' . $check['permission'] . ')।');
                    }
                }
            }
            $seoFinish('seo.php?tab=ov', $seoField);

        case 'gsc_disconnect':
            repdoc_gsc_token_delete();
            repdoc_gsc_cache_clear();
            flash_set('ok', 'Search Console ডিসকানেক্ট হয়েছে।');
            $seoFinish('seo.php?tab=ov');

        case 'gsc_sync':
            @set_time_limit(120);
            $entries = [];
            $errors = [];
            $sitemaps = repdoc_gsc_sitemaps();
            if ($sitemaps['ok']) $entries['sitemaps'] = ['data' => $sitemaps['data']];
            else $errors[] = 'sitemaps: ' . $sitemaps['error'];
            $totals = repdoc_gsc_perf([], 30, 1);
            if ($totals['ok']) $entries['totals'] = ['data' => $totals['data']];
            else $errors[] = 'totals: ' . $totals['error'];
            $queries = repdoc_gsc_perf(['query'], 30, 10);
            if ($queries['ok']) $entries['queries'] = ['data' => $queries['data']];
            else $errors[] = 'queries: ' . $queries['error'];
            $pages = repdoc_gsc_perf(['page'], 30, 10);
            if ($pages['ok']) $entries['pages'] = ['data' => $pages['data']];
            else $errors[] = 'pages: ' . $pages['error'];
            if ($entries) repdoc_gsc_cache_put($entries);
            if ($errors) {
                flash_set('warn', 'আংশিক sync হয়েছে — ' . implode('; ', $errors));
            } else {
                flash_set('ok', 'Search Console sync সম্পন্ন।');
            }
            $seoFinish('seo.php?tab=ov');

        case 'gsc_inspect':
            @set_time_limit(180);
            $requested = trim((string) ($_POST['url'] ?? ''));
            $cachedInspect = repdoc_gsc_cache_read();
            $items = $cachedInspect['entries']['inspect']['data']['items'] ?? [];
            $items = is_array($items) ? $items : [];

            $targets = [];
            if ($requested !== '') {
                foreach (repdoc_page_registry() as $page) {
                    $candidate = repdoc_canonical((string) $page['path']);
                    if ($candidate === $requested) {
                        $targets[] = $candidate;
                        break;
                    }
                }
            } else {
                $all = [];
                foreach (repdoc_page_registry() as $page) {
                    $all[] = repdoc_canonical((string) $page['path']);
                }
                $fresh = array_values(array_filter($all, static fn(string $url): bool => !isset($items[$url])));
                $targets = array_slice($fresh !== [] ? $fresh : $all, 0, 5);
            }

            if ($targets === []) {
                flash_set('error', 'Inspect করার পেজ বেছে নিন।');
                $seoFinish('seo.php?tab=ov');
            }

            $done = 0;
            $errors = [];
            foreach ($targets as $url) {
                $inspect = repdoc_gsc_inspect($url);
                if (!$inspect['ok']) {
                    $errors[] = $url . ': ' . $inspect['error'];
                    continue;
                }
                $items[$url] = $inspect['item'];
                $done++;
                usleep(150000);
            }

            if ($done > 0) {
                repdoc_gsc_cache_put(['inspect' => ['data' => ['site' => repdoc_gsc_site(), 'items' => $items]]]);
            }
            if ($errors) {
                flash_set('warn', $done . 'টি inspected; ' . count($errors) . 'টি ব্যর্থ। ' . $errors[0]);
            } elseif ($done === 1 && $requested !== '') {
                flash_set('ok', '/' . ltrim((string) parse_url($requested, PHP_URL_PATH), '/') . ' inspected হয়েছে।');
            } else {
                flash_set('ok', $done . 'টি URL inspected — পরের ব্যাচের জন্য আবার চাপুন।');
            }
            $seoFinish('seo.php?tab=ov');

        case 'gsc_sitemap_submit':
            $submit = repdoc_gsc_sitemap_submit();
            if ($submit['ok']) {
                $sitemaps = repdoc_gsc_sitemaps();
                if ($sitemaps['ok']) {
                    repdoc_gsc_cache_put(['sitemaps' => ['data' => $sitemaps['data']]]);
                }
                flash_set('ok', 'Sitemap Search Console-এ জমা দেওয়া হয়েছে।');
            } else {
                flash_set('error', 'Sitemap জমা ব্যর্থ: ' . $submit['error']);
            }
            $seoFinish('seo.php?tab=ov');

        case 'indexnow_submit':
            @set_time_limit(120);
            $inResult = repdoc_indexnow_submit_all();
            if ($inResult['ok']) {
                $inMsg = 'IndexNow-তে ' . $inResult['count'] . 'টি URL পাঠানো হয়েছে (' . $inResult['endpoint'] . ', HTTP ' . $inResult['status'] . ')।';
                if ($inResult['key_remote'] === false) {
                    $inMsg .= ' সতর্কতা: লাইভ key ফাইল যাচাই মেলেনি — ডিপ্লয় সম্পূর্ণ হয়েছে কিনা দেখুন।';
                }
                flash_set('ok', $inMsg);
            } else {
                flash_set('error', 'IndexNow সাবমিশন ব্যর্থ: ' . $inResult['error'] . ($inResult['status'] > 0 ? ' (HTTP ' . $inResult['status'] . ')' : ''));
            }
            $seoFinish('seo.php?tab=ov');

        case 'pixel_save':
            // Ported from admin/meta-pixel.php — same file, same validation.
            $pixelEnvId = trim(repdoc_env('META_PIXEL_ID', ''));
            if ($pixelEnvId !== '') {
                flash_set('error', 'Pixel ID এখন environment (META_PIXEL_ID) থেকে আসছে — সেখানে বদলাতে হবে।');
                $seoFinish('seo.php?tab=settings');
            }
            $pixelId = trim((string) ($_POST['pixel_id'] ?? ''));
            if (!empty($_POST['clear'])) {
                $pixelId = '';
            }
            if ($pixelId !== '' && preg_match('/^\d{6,20}$/', $pixelId) !== 1) {
                flash_set('error', 'Pixel ID সঠিক নয় — শুধু সংখ্যার আইডিটা বসান (যেমন 123456789012345)।');
                $seoFinish('seo.php?tab=settings', 'pixel_id');
            }
            $pixelPayload = json_encode(['pixel_id' => $pixelId], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if (@file_put_contents(repdoc_meta_pixel_settings_file(), $pixelPayload . "\n", LOCK_EX) === false) {
                flash_set('error', 'love/meta_pixel_settings.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
            } elseif ($pixelId === '') {
                flash_set('ok', 'Pixel ID মুছে ফেলা হয়েছে — পিক্সেল এখন নিষ্ক্রিয়।');
            } else {
                flash_set('ok', 'Meta Pixel সেটিংস সেভ হয়েছে — পিক্সেল এখন সক্রিয়।');
            }
            $seoFinish('seo.php?tab=settings');

        case 'org_save':
            $seoSettings = repdoc_seo_settings();
            $org = $seoSettings['org'];
            foreach (['name', 'email', 'telephone', 'locality', 'region', 'country'] as $orgField) {
                $orgValue = trim((string) ($_POST['org_' . $orgField] ?? ''));
                if ($orgValue !== '') {
                    $org[$orgField] = $orgValue;
                }
            }
            if ($org['email'] !== '' && filter_var($org['email'], FILTER_VALIDATE_EMAIL) === false) {
                flash_set('error', 'ইমেইল ঠিকানাটা সঠিক নয়।');
                $seoFinish('seo.php?tab=settings', 'org_email');
            }
            $sameAsRaw = trim((string) ($_POST['org_same_as'] ?? ''));
            if ($sameAsRaw !== '') {
                $sameAs = [];
                foreach (preg_split('/\R/', $sameAsRaw) ?: [] as $sameLine) {
                    $sameLine = trim($sameLine);
                    if ($sameLine === '') continue;
                    if (filter_var($sameLine, FILTER_VALIDATE_URL) === false) {
                        flash_set('error', 'sameAs লিংক সঠিক নয়: ' . $sameLine);
                        $seoFinish('seo.php?tab=settings', 'org_same_as');
                    }
                    $sameAs[] = $sameLine;
                }
                if ($sameAs !== []) {
                    $org['same_as'] = $sameAs;
                }
            }
            $orgImage = trim((string) ($_POST['org_og_image'] ?? ''));
            if ($orgImage !== '') {
                if (!in_array($orgImage, $ogImageOptions, true)) {
                    flash_set('error', 'বেছে নেওয়া OG ছবিটি পাওয়া যায়নি।');
                    $seoFinish('seo.php?tab=settings', 'org_og_image');
                }
                $org['og_image'] = $orgImage;
            }
            $seoSettings['org'] = $org;
            if (repdoc_seo_settings_save($seoSettings)) {
                flash_set('ok', 'সাইট পরিচিতি (Organization) সেভ হয়েছে — JSON-LD এখন এই তথ্য ব্যবহার করবে।');
            } else {
                flash_set('error', 'love/seo_settings.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
            }
            $seoFinish('seo.php?tab=settings');

        case 'snapshot_save':
            $seoSettings = repdoc_seo_settings();
            foreach (['gsc_sitemap_status', 'gsc_last_read', 'gsc_discovered', 'bing_sitemap_status', 'bing_discovered', 'bing_homepage_index'] as $snapField) {
                $seoSettings['snapshot'][$snapField] = trim((string) ($_POST[$snapField] ?? ''));
            }
            $seoSettings['snapshot']['updated_at'] = time();
            if (repdoc_seo_settings_save($seoSettings)) {
                flash_set('ok', 'স্ন্যাপশট সেভ হয়েছে।');
            } else {
                flash_set('error', 'love/seo_settings.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
            }
            $seoFinish('seo.php?tab=reports');

        case 'log_add':
            $logTitle = trim((string) ($_POST['log_title'] ?? ''));
            $logDate = trim((string) ($_POST['log_date'] ?? ''));
            if ($logTitle === '') {
                flash_set('error', 'লগের শিরোনাম দিন।');
                $seoFinish('seo.php?tab=reports', 'log_title');
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $logDate) !== 1) {
                $logDate = date('Y-m-d');
            }
            $logStatus = (string) ($_POST['log_status'] ?? 'done');
            if (!in_array($logStatus, ['done', 'pending'], true)) {
                $logStatus = 'done';
            }
            $logEntries = repdoc_seo_log_load();
            array_unshift($logEntries, [
                'date'   => $logDate,
                'title'  => $logTitle,
                'detail' => trim((string) ($_POST['log_detail'] ?? '')),
                'status' => $logStatus,
            ]);
            if (repdoc_seo_log_save($logEntries)) {
                flash_set('ok', 'লগ এন্ট্রি যোগ হয়েছে।');
            } else {
                flash_set('error', 'love/seo-log.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
            }
            $seoFinish('seo.php?tab=reports');

        case 'log_delete':
            $logEntries = repdoc_seo_log_load();
            $logIdx = (int) ($_POST['idx'] ?? -1);
            if (!isset($logEntries[$logIdx])) {
                flash_set('error', 'এন্ট্রিটি পাওয়া যায়নি।');
                $seoFinish('seo.php?tab=reports');
            }
            array_splice($logEntries, $logIdx, 1);
            if (repdoc_seo_log_save($logEntries)) {
                flash_set('ok', 'লগ এন্ট্রি মোছা হয়েছে।');
            } else {
                flash_set('error', 'love/seo-log.json লেখা যায়নি — ফোল্ডারের অনুমতি দেখুন।');
            }
            $seoFinish('seo.php?tab=reports');
    }

    $seoFinish('seo.php?tab=' . $tab);
}

/* ---------- shared helpers ---------- */

/** Latin digits → Bangla digits, for headline numbers. */
$bn = static fn($value): string => strtr((string) $value, [
    '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
    '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
]);

$statusLabels = ['pass' => 'ঠিক আছে', 'warn' => 'সতর্কতা', 'fail' => 'ব্যর্থ', 'info' => 'প্রযোজ্য নয়'];
$statusChips = ['pass' => 'is-approved', 'warn' => 'is-pending', 'fail' => 'is-revoked', 'info' => 'is-muted'];
$pill = static function (array $check, string $short = '') use ($statusLabels, $statusChips): string {
    $status = (string) ($check['status'] ?? 'info');
    if (!isset($statusLabels[$status])) {
        $status = 'info';
    }
    $label = $short !== '' ? $short : $statusLabels[$status];
    $tip = trim(($check['label'] ?? '') . ' — ' . ($check['detail'] ?? ''), ' —');
    return '<span class="admin-chip-status ' . $statusChips[$status] . '" title="' . e($tip) . '">' . e($label) . '</span>';
};

/* ---------- data (GET only — every POST above redirects) ---------- */

$data = $tab === 'ov'
    ? repdoc_seo_audit(false)
    : ['base' => repdoc_canonical(), 'pages' => [], 'generated_at' => 0, 'cached' => true, 'counts' => [], 'scores' => [], 'site' => [], 'host' => [], 'health' => []];
$seoCounts = $data['counts']['seo'] ?? ['pass' => 0, 'warn' => 0, 'fail' => 0, 'info' => 0];
$healthCounts = $data['counts']['health'] ?? ['pass' => 0, 'warn' => 0, 'fail' => 0, 'info' => 0];
$seoScore = (int) ($data['scores']['seo'] ?? 0);
$healthScore = (int) ($data['scores']['health'] ?? 0);
$wallDetected = ($data['host']['wall']['status'] ?? '') === 'warn';

$problemPages = [];
foreach ($data['pages'] as $page) {
    if (in_array((string) $page['status'], ['warn', 'fail'], true)) {
        $problemPages[] = $page;
    }
}

$controlStates = repdoc_seo_page_states();
$controlCounts = ['index' => 0, 'noindex' => 0, 'locked' => 0, 'sitemap' => 0, 'overrides' => 0];
foreach ($controlStates as $state) {
    if ($state['locked']) {
        $controlCounts['locked']++;
    } elseif ($state['indexable']) {
        $controlCounts['index']++;
    } else {
        $controlCounts['noindex']++;
    }
    if ($state['in_sitemap']) $controlCounts['sitemap']++;
    if ($state['override'] !== null) $controlCounts['overrides']++;
}

$gscConnected = repdoc_gsc_token_load() !== null;
$gscCache = repdoc_gsc_cache_read();
$gscEntries = $gscCache['entries'] ?? [];
$gscSitemaps = $gscEntries['sitemaps']['data'] ?? null;
$gscTotals = $gscEntries['totals']['data'] ?? null;
$gscQueries = $gscEntries['queries']['data'] ?? null;
$gscPages = $gscEntries['pages']['data'] ?? null;
$inspectData = $gscEntries['inspect']['data'] ?? null;
$inspectItems = is_array($inspectData['items'] ?? null) ? $inspectData['items'] : [];
$gscSyncedAt = (int) ($gscEntries['totals']['at'] ?? 0);

$indexnowKey = repdoc_indexnow_key();
$indexnowFileOk = repdoc_indexnow_key_file_ok();
$indexnowLastRun = repdoc_indexnow_last_run();

/* Keyword coverage — same counting as the old Keywords tab. */
$kwFile = REPDOC_ROOT . '/repdoc_keyword_database.csv';
$kwFileOk = false;
$kwTotal = 0;
$kwMapped = 0;
$kwByPath = [];
$kwByLang = [];
$kwByPriority = [];
$kwUnmapped = [];
$kwUnmappedSamples = [];

if (is_file($kwFile) && ($kwHandle = @fopen($kwFile, 'rb')) !== false) {
    $kwFileOk = true;
    fgetcsv($kwHandle, 0, ',', '"', '\\');
    while (($kwRow = fgetcsv($kwHandle, 0, ',', '"', '\\')) !== false) {
        if (count($kwRow) < 6) continue;
        $kwTotal++;
        $kwUrl = trim((string) $kwRow[5]);
        $kwLang = trim((string) $kwRow[1]);
        $kwLang = $kwLang !== '' ? $kwLang : 'Unknown';
        $kwPriority = trim((string) $kwRow[6]);
        $kwPriority = $kwPriority !== '' ? $kwPriority : 'Unknown';
        $kwByLang[$kwLang] = ($kwByLang[$kwLang] ?? 0) + 1;
        $kwByPriority[$kwPriority] = ($kwByPriority[$kwPriority] ?? 0) + 1;

        if ($kwUrl === '' || strcasecmp($kwUrl, 'UNMAPPED') === 0) {
            $kwTopic = trim((string) $kwRow[4]);
            $kwTopic = $kwTopic !== '' ? $kwTopic : 'unmapped';
            $kwUnmapped[$kwTopic] = ($kwUnmapped[$kwTopic] ?? 0) + 1;
            if (count($kwUnmappedSamples[$kwTopic] ?? []) < 3) {
                $kwUnmappedSamples[$kwTopic][] = trim((string) $kwRow[0]);
            }
            continue;
        }

        $kwPath = (string) (parse_url($kwUrl, PHP_URL_PATH) ?: '/');
        if ($kwPath === '') $kwPath = '/';
        if ($kwPath !== '/' && !str_ends_with($kwPath, '/')) $kwPath .= '/';
        $kwByPath[$kwPath] = ($kwByPath[$kwPath] ?? 0) + 1;
        $kwMapped++;
    }
    fclose($kwHandle);
}

arsort($kwByPath);
uksort($kwByPriority, static fn(string $a, string $b): int => (['high' => 0, 'medium' => 1, 'low' => 2][$a] ?? 9) <=> (['high' => 0, 'medium' => 1, 'low' => 2][$b] ?? 9));
$kwUnmappedTotal = $kwTotal - $kwMapped;
$kwTargets = count($kwByPath);

/* Overview-only aggregates. */
$sitemapCount = 0;
$tplTotal = 0;
$tplUnique = 0;
$robotsInfo = ['exists' => false, 'sitemap_line' => false, 'ai_allow' => false, 'download_disallow' => false];
$areaCards = [];
if ($tab === 'ov') {
    $sitemapCount = count(repdoc_sitemap_entries('all'));

    $tplFormats = repdoc_template_formats();
    $tplTitles = [];
    foreach (repdoc_template_index()['files'] as $tplRow) {
        $tplMeta = $tplFormats[(string) $tplRow['type']] ?? [];
        $tplTitles[repdoc_template_meta_title(
            (string) $tplRow['title'],
            (string) ($tplMeta['full'] ?? ''),
            (string) ($tplRow['description'] ?? ''),
            (string) $tplRow['type'],
            (string) ($tplRow['slug'] ?? '')
        )] = true;
        $tplTotal++;
    }
    $tplUnique = count($tplTitles);

    $robotsRaw = @file_get_contents(REPDOC_ROOT . '/robots.txt');
    if (is_string($robotsRaw) && $robotsRaw !== '') {
        $robotsInfo['exists'] = true;
        $robotsInfo['sitemap_line'] = (bool) preg_match('/^Sitemap:/mi', $robotsRaw);
        $robotsInfo['ai_allow'] = str_contains($robotsRaw, 'ChatGPT-User') || str_contains($robotsRaw, 'PerplexityBot');
        $robotsInfo['download_disallow'] = str_contains($robotsRaw, 'download.php');
    }

    $areaDefs = [
        'home'      => ['label' => 'হোমপেজ', 'icon' => 'home', 'rep' => '', 'note' => 'OG ছবি + schema হালনাগাদ · ২৭ নভে', 'match' => static fn(string $p): bool => $p === ''],
        'guides'    => ['label' => 'সনদ গাইড · ১২টি', 'icon' => 'article', 'rep' => 'sonod/', 'note' => 'Article + HowTo schema · তারিখ ISO ফিক্স', 'match' => static fn(string $p): bool => str_starts_with($p, 'sonod/')],
        'showcase'  => ['label' => 'Showcase · টেমপ্লেট পেজ', 'icon' => 'grid_view', 'rep' => 'showcase/', 'note' => 'Unique title ' . $bn($tplUnique) . '/' . $bn($tplTotal), 'match' => static fn(string $p): bool => $p === 'showcase/'],
        'subscribe' => ['label' => 'Subscribe পেজ', 'icon' => 'mail', 'rep' => 'public/subscribe/', 'note' => 'FAQ schema', 'match' => static fn(string $p): bool => $p === 'public/subscribe/'],
        'office'    => ['label' => 'Office Files', 'icon' => 'folder', 'rep' => 'officefiles/', 'note' => 'ক্যাটালগ হাব পেজ', 'match' => static fn(string $p): bool => in_array($p, ['officefiles/', 'offlinefiles/'], true)],
    ];
    $areaScores = [];
    foreach ($data['pages'] as $page) {
        foreach ($areaDefs as $areaKey => $areaDef) {
            if ($areaDef['match']((string) $page['path'])) {
                $areaScores[$areaKey][] = (int) $page['score'];
                break;
            }
        }
    }
    foreach ($areaDefs as $areaKey => $areaDef) {
        $scores = $areaScores[$areaKey] ?? [];
        $repState = repdoc_seo_page_state($areaDef['rep']);
        $areaCards[] = [
            'label'      => $areaDef['label'],
            'icon'       => $areaDef['icon'],
            'note'       => $areaDef['note'],
            'score'      => $scores !== [] ? (int) round(array_sum($scores) / count($scores)) : null,
            'indexable'  => (bool) $repState['indexable'],
            'in_sitemap' => (bool) $repState['in_sitemap'],
            'locked'     => (bool) $repState['locked'],
        ];
    }
}

$seoSettings = repdoc_seo_settings();
$seoOrg = $seoSettings['org'];
$seoSnapshot = $seoSettings['snapshot'];
$seoLog = repdoc_seo_log_load();

$pixelEnvId = trim(repdoc_env('META_PIXEL_ID', ''));
$pixelStoredId = '';
$pixelFile = repdoc_meta_pixel_settings_file();
if (is_file($pixelFile)) {
    $pixelData = json_decode((string) @file_get_contents($pixelFile), true);
    if (is_array($pixelData)) {
        $pixelStoredId = trim((string) ($pixelData['pixel_id'] ?? ''));
    }
}
$pixelActiveId = repdoc_meta_pixel_id();

$healthGroups = [
    'runtime'    => ['label' => 'Runtime & PHP', 'icon' => 'a-layout'],
    'filesystem' => ['label' => 'Files & exposure', 'icon' => 'a-file'],
    'security'   => ['label' => 'Security', 'icon' => 'a-lock'],
    'content'    => ['label' => 'Live content', 'icon' => 'a-link'],
];

admin_page_start('SEO', 'seo.php');
admin_notice();
?>

<div class="admin-page-head dash-head">
    <div>
        <p class="kicker">SEO &amp; Monetization</p>
        <h1 class="admin-title">SEO</h1>
        <p class="admin-sub">সব SEO রিপোর্ট ও কন্ট্রোল এক পেজে — অডিট, index কন্ট্রোল, Search Console, সেটিংস।</p>
    </div>
    <div class="audit-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_canonical('sitemap.xml')) ?>" target="_blank" rel="noopener">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-external"/></svg>
            লাইভ sitemap.xml
        </a>
        <form method="post" data-live action="seo.php?tab=ov">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="audit_refresh">
            <button class="btn btn-primary btn-sm" type="submit"><span class="material-icons" aria-hidden="true">refresh</span> এখনই যাচাই করুন</button>
        </form>
    </div>
</div>

<nav class="admin-pill-tab" aria-label="SEO বিভাগ">
    <a class="<?= $tab === 'ov' ? 'is-active' : '' ?>" href="seo.php"<?= $tab === 'ov' ? ' aria-current="page"' : '' ?>>ওভারভিউ</a>
    <a class="<?= $tab === 'controls' ? 'is-active' : '' ?>" href="seo.php?tab=controls"<?= $tab === 'controls' ? ' aria-current="page"' : '' ?>>ইনডেক্স কন্ট্রোল</a>
    <a class="<?= $tab === 'reports' ? 'is-active' : '' ?>" href="seo.php?tab=reports"<?= $tab === 'reports' ? ' aria-current="page"' : '' ?>>রিপোর্ট ও লগ</a>
    <a class="<?= $tab === 'settings' ? 'is-active' : '' ?>" href="seo.php?tab=settings"<?= $tab === 'settings' ? ' aria-current="page"' : '' ?>>সেটিংস</a>
</nav>

<?php if ($tab === 'ov'): ?>

<div class="audit-meta">
    <span>শেষ অডিট <?= e(date('M j, Y · H:i', (int) $data['generated_at'])) ?></span>
    <span><?= $data['cached'] ? 'ক্যাশে (১৫ মিনিট)' : 'নতুন রান' ?></span>
    <span><?= $bn(count($data['pages'])) ?>টি পেজ</span>
    <span>বেস <code><?= e($data['base']) ?></code></span>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-search"/></svg></span>
        <span class="stat-text"><span class="k">SEO স্কোর</span><span class="v"><?= $bn($seoScore) ?>/১০০</span><span class="s">ঠিক <?= $bn($seoCounts['pass']) ?> · সতর্কতা <?= $bn($seoCounts['warn']) ?> · ব্যর্থ <?= $bn($seoCounts['fail']) ?></span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-pulse"/></svg></span>
        <span class="stat-text"><span class="k">সাইট হেলথ স্কোর</span><span class="v"><?= $bn($healthScore) ?>/১০০</span><span class="s">ঠিক <?= $bn($healthCounts['pass']) ?> · সতর্কতা <?= $bn($healthCounts['warn']) ?> · ব্যর্থ <?= $bn($healthCounts['fail']) ?> · বিস্তারিত নিচে</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-link"/></svg></span>
        <span class="stat-text"><span class="k">Sitemap URL</span><span class="v"><?= $bn(number_format($sitemapCount)) ?></span><span class="s">রেজিস্ট্রি + টেমপ্লেট ক্যাটালগ</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">আলাদা শিরোনাম (টেমপ্লেট)</span><span class="v"><?= $bn($tplUnique) ?>/<?= $bn($tplTotal) ?></span><span class="s"><?= $tplUnique === $tplTotal ? 'ডুপ্লিকেট ০টি' : 'ডুপ্লিকেট ' . $bn($tplTotal - $tplUnique) . 'টি' ?></span></span>
    </div>
</div>

<?php if ($wallDetected): ?>
    <div class="audit-note">
        <div>
            <strong>Host bot wall ধরা পড়েছে।</strong>
            ফ্রি হোস্টিং crawler whitelist-এর বাইরের browser user agent-কে JavaScript challenge দেখায়।
            তৃতীয় পক্ষের checker ও কিছু social fetcher আসল HTML-এর বদলে সেই challenge দেখে — ফলে title/description
            "নেই" বলে রিপোর্ট করতে পারে, যদিও পেজে আছে। Googlebot ও Bingbot whitelist-এ আছে।
        </div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">মনোযোগ দরকার <span class="count"><?= $bn(count($problemPages)) ?>টি পেজে warn/fail</span></div>
    <?php if (!$problemPages): ?>
        <div class="panel-body">
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">check_circle</span></div>
                <div class="ae-title">সব পেজ ঠিক আছে</div>
                <div class="ae-text">কোনো পেজে warn/fail নেই — নতুন অডিট চালাতে উপরের “এখনই যাচাই করুন” চাপুন।</div>
            </div>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>পেজ</th><th class="num">স্কোর</th><th>অবস্থা</th></tr></thead>
                <tbody>
                    <?php foreach ($problemPages as $page): ?>
                        <tr>
                            <td class="admin-cell-title wrap">
                                <span class="cell-name"><?= e((string) $page['label']) ?></span>
                                <span class="audit-path"><a href="<?= e($data['base'] . $page['path']) ?>" target="_blank" rel="noopener">/<?= e((string) $page['path']) ?></a></span>
                            </td>
                            <td class="audit-score num" data-label="স্কোর"><?= (int) $page['score'] ?></td>
                            <td data-label="অবস্থা"><?= $pill(['status' => $page['status'], 'label' => 'Page status', 'detail' => 'Score ' . (int) $page['score'] . '/100']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

    <div class="panel">
        <div class="panel-head">Schema কভারেজ</div>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>পেজের ধরন</th><th>JSON-LD</th></tr></thead>
                <tbody>
                    <tr><td class="admin-cell-title wrap">সব পাবলিক পেজ</td><td class="wrap" data-label="JSON-LD"><span class="cell-sub">Organization · WebSite</span></td></tr>
                    <tr><td class="admin-cell-title wrap">সনদ গাইড (১২টি)</td><td class="wrap" data-label="JSON-LD"><span class="cell-sub">Article · Breadcrumb · HowTo · FAQ</span></td></tr>
                    <tr><td class="admin-cell-title wrap">শোকেস টেমপ্লেট পেজ</td><td class="wrap" data-label="JSON-LD"><span class="cell-sub">DigitalDocument · HowTo</span></td></tr>
                    <tr><td class="admin-cell-title wrap">সাবস্ক্রাইব পেজ</td><td class="wrap" data-label="JSON-LD"><span class="cell-sub">WebPage · FAQPage</span></td></tr>
                </tbody>
            </table>
        </div>
        <div class="panel-body">
            <a class="btn btn-secondary btn-sm" href="https://search.google.com/test/rich-results" target="_blank" rel="noopener">Rich Results Test ↗</a>
        </div>
    </div>

        <div class="panel">
            <div class="panel-head">robots.txt অবস্থা</div>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <tbody>
                        <tr><td class="admin-cell-title wrap">ফাইল আছে</td><td data-label="ফাইল আছে"><?= $pill(['status' => $robotsInfo['exists'] ? 'pass' : 'fail', 'label' => 'robots.txt', 'detail' => $robotsInfo['exists'] ? 'present' : 'missing']) ?></td></tr>
                        <tr><td class="admin-cell-title wrap">Sitemap লাইন</td><td data-label="Sitemap লাইন"><?= $pill(['status' => $robotsInfo['sitemap_line'] ? 'pass' : 'warn', 'label' => 'Sitemap লাইন', 'detail' => $robotsInfo['sitemap_line'] ? 'আছে' : 'নেই']) ?></td></tr>
                        <tr><td class="admin-cell-title wrap">AI-সার্চ ক্রলার অনুমোদন</td><td data-label="AI-সার্চ ক্রলার অনুমোদন"><?= $pill(['status' => $robotsInfo['ai_allow'] ? 'pass' : 'warn', 'label' => 'AI সার্চ অনুমোদন', 'detail' => $robotsInfo['ai_allow'] ? 'আছে' : 'নেই']) ?></td></tr>
                        <tr><td class="admin-cell-title wrap">download.php Disallow</td><td data-label="download.php Disallow"><?= $pill(['status' => $robotsInfo['download_disallow'] ? 'pass' : 'warn', 'label' => 'Download disallow', 'detail' => $robotsInfo['download_disallow'] ? 'present' : 'missing']) ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="panel-body">
                <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_canonical('robots.txt')) ?>" target="_blank" rel="noopener">লাইভ robots.txt ↗</a>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">সার্চ ইঞ্জিন স্ন্যাপশট <span class="count">হাতে হালনাগাদ</span></div>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <tbody>
                        <tr><td class="admin-cell-title wrap">GSC sitemap</td><td class="wrap" data-label="GSC sitemap"><span class="cell-sub"><?= e((string) $seoSnapshot['gsc_sitemap_status'] !== '' ? (string) $seoSnapshot['gsc_sitemap_status'] : '—') ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">Bing sitemap</td><td class="wrap" data-label="Bing sitemap"><span class="cell-sub"><?= e((string) $seoSnapshot['bing_sitemap_status'] !== '' ? (string) $seoSnapshot['bing_sitemap_status'] : '—') ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">Bing হোমপেজ index</td><td class="wrap" data-label="Bing হোমপেজ index"><span class="cell-sub"><?= e((string) $seoSnapshot['bing_homepage_index'] !== '' ? (string) $seoSnapshot['bing_homepage_index'] : '—') ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">শেষ হালনাগাদ</td><td class="wrap" data-label="শেষ হালনাগাদ"><span class="cell-sub"><?= (int) $seoSnapshot['updated_at'] > 0 ? e(date('j M Y · H:i', (int) $seoSnapshot['updated_at'])) : 'এখনো সেভ হয়নি' ?></span></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="panel-body">
                <a class="btn btn-secondary btn-sm" href="seo.php?tab=reports">স্ন্যাপশট হালনাগাদ করুন</a>
            </div>
        </div>

<h2 class="adm-cat-head">এরিয়াভিত্তিক অবস্থা <span class="n">অডিট ডেটা থেকে গ্রুপ করা</span></h2>
<div class="stat-grid">
    <?php foreach ($areaCards as $area): ?>
        <div class="stat-card">
            <span class="stat-icon" aria-hidden="true"><span class="material-icons" aria-hidden="true"><?= e($area['icon']) ?></span></span>
            <span class="stat-text">
                <span class="k"><?= e($area['label']) ?></span>
                <span class="v"><?= $area['score'] !== null ? $bn($area['score']) . '/১০০' : 'অডিটে নেই' ?></span>
                <span>
                    <?php if ($area['locked']): ?>
                        <span class="admin-chip-status is-muted">লক (noindex)</span>
                    <?php elseif ($area['indexable']): ?>
                        <span class="admin-chip-status is-approved">ইনডেক্স</span>
                    <?php else: ?>
                        <span class="admin-chip-status is-pending">নোইনডেক্স</span>
                    <?php endif; ?>
                    <span class="admin-chip-status <?= $area['in_sitemap'] ? 'is-approved' : 'is-muted' ?>"><?= $area['in_sitemap'] ? 'Sitemap ✓' : 'Sitemap —' ?></span>
                </span>
                <span class="s"><?= e($area['note']) ?></span>
            </span>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel">
    <div class="panel-head">সাইট-জুড়ে SEO চেক <span class="count"><?= count($data['site']) ?>টি</span></div>
    <div class="table-wrap">
        <table class="admin-table admin-table--cards">
            <thead><tr><th>চেক</th><th>অবস্থা</th><th>বিস্তারিত</th></tr></thead>
            <tbody>
                <?php foreach ($data['site'] as $check): ?>
                    <tr>
                        <td class="admin-cell-title wrap"><?= e((string) $check['label']) ?></td>
                        <td data-label="অবস্থা"><?= $pill($check) ?></td>
                        <td class="wrap" data-label="বিস্তারিত"><span class="cell-sub"><?= e((string) $check['detail']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<details class="panel">
    <summary class="panel-head">সাইট হেলথ — বিস্তারিত চেক (স্কোর <?= $bn($healthScore) ?>/১০০)</summary>
    <div class="panel-body">
        <?php foreach ($data['host'] as $check): ?>
            <p><?= e((string) $check['label']) ?> <?= $pill($check) ?> <span class="cell-sub"><?= e((string) $check['detail']) ?></span></p>
        <?php endforeach; ?>
    </div>
    <?php foreach ($healthGroups as $groupKey => $group): ?>
        <?php $groupChecks = $data['health'][$groupKey] ?? []; ?>
        <?php if (!$groupChecks) continue; ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th><?= e($group['label']) ?></th><th>অবস্থা</th><th>বিস্তারিত</th></tr></thead>
                <tbody>
                    <?php foreach ($groupChecks as $check): ?>
                        <tr>
                            <td class="admin-cell-title wrap"><?= e((string) $check['label']) ?></td>
                            <td data-label="অবস্থা"><?= $pill($check) ?></td>
                            <td class="wrap" data-label="বিস্তারিত"><span class="cell-sub"><?= e((string) $check['detail']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</details>

<h2 class="adm-cat-head">সার্চ পারফরম্যান্স</h2>
    <div class="panel" id="gsc">
        <div class="panel-head">Google Search Console</div>
        <div class="panel-body">
            <?php if (!$gscConnected): ?>
                <div class="audit-note">
                    <div>
                        <strong>কানেক্ট করা নেই।</strong>
                        হোস্টে refresh token সেভ না থাকলে সার্ভার GSC ডেটা টানতে পারে না — তাই এখানে কোনো আনুমানিক সংখ্যা দেখানো হয় না।
                        <?= e(repdoc_gsc_site()) ?>-এর মালিক Google অ্যাকাউন্টের OAuth refresh token তৈরি করে নিচে পেস্ট করুন।
                        সব তথ্য <code>love/gsc-oauth.json</code>-এ (0600, web-denied) থাকে।
                        <strong>স্থায়ী কানেকশনের জন্য</strong> নিজের Google Cloud OAuth client-এর ID ও secret-ও দিন — Playground-এর টোকেন Google ~২৪ ঘণ্টা পর বাতিল করে দেয়, নিজের client-এর টোকেন বাতিল হয় না।
                        Client ID/secret খালি রাখলে অস্থায়ী (Playground) মোডে কানেক্ট হবে।
                    </div>
                </div>
                <form method="post" data-live action="seo.php?tab=ov">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="gsc_connect">
                    <div class="field">
                        <label for="gscRefresh">রিফ্রেশ টোকেন</label>
                        <input id="gscRefresh" type="password" name="refresh_token" autocomplete="off" spellcheck="false" required>
                    </div>
                    <div class="field">
                        <label for="gscClientId">ক্লায়েন্ট ID (স্থায়ী হলে)</label>
                        <input id="gscClientId" type="text" name="client_id" autocomplete="off" spellcheck="false">
                    </div>
                    <div class="field">
                        <label for="gscClientSecret">ক্লায়েন্ট সিক্রেট (স্থায়ী হলে)</label>
                        <input id="gscClientSecret" type="password" name="client_secret" autocomplete="off" spellcheck="false">
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit">যাচাই করে কানেক্ট করুন</button>
                </form>
                <p>
                    <a class="btn btn-secondary btn-sm" href="https://search.google.com/search-console" target="_blank" rel="noopener">GSC ড্যাশবোর্ড খুলুন ↗</a>
                </p>
                <p class="cell-sub">স্ন্যাপশট অনুযায়ী GSC sitemap: <?= e((string) $seoSnapshot['gsc_sitemap_status'] !== '' ? (string) $seoSnapshot['gsc_sitemap_status'] : '—') ?><?= (int) $seoSnapshot['updated_at'] > 0 ? ' · শেষ হালনাগাদ ' . e(date('j M Y', (int) $seoSnapshot['updated_at'])) : '' ?></p>
            <?php else: ?>
                <?php
                $fmtInt = static fn($value): string => number_format((float) $value);
                $fmtPct = static fn($value): string => number_format(((float) $value) * 100, 2) . '%';
                $fmtPos = static fn($value): string => number_format((float) $value, 1);
                $fmtWhen = static fn(int $ts): string => $ts > 0 ? date('M j · H:i', $ts) : 'কখনো না';
                $fmtIso = static fn(string $iso): string => $iso !== '' ? date('M j, Y', (int) strtotime($iso)) : '—';
                $trow = is_array($gscTotals['rows'][0] ?? null) ? $gscTotals['rows'][0] : [];
                ?>
                <div class="audit-actions">
                    <form method="post" data-live action="seo.php?tab=ov">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="gsc_sync">
                        <button class="btn btn-primary btn-sm" type="submit">ডেটা রিফ্রেশ</button>
                    </form>
                    <form method="post" data-live action="seo.php?tab=ov">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="gsc_sitemap_submit">
                        <button class="btn btn-secondary btn-sm" type="submit">Sitemap জমা দিন</button>
                    </form>
                    <form method="post" data-live action="seo.php?tab=ov">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="gsc_inspect">
                        <button class="btn btn-secondary btn-sm" type="submit">৫টি পেজ যাচাই করুন</button>
                    </form>
                    <form method="post" data-live action="seo.php?tab=ov" data-confirm="Search Console ডিসকানেক্ট করে সেভ করা টোকেন মুছে ফেলবেন?" data-confirm-danger>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="gsc_disconnect">
                        <button class="btn btn-secondary btn-sm" type="submit">ডিসকানেক্ট</button>
                    </form>
                </div>
                <div class="audit-meta">
                    <span>প্রপার্টি <code><?= e(repdoc_gsc_site()) ?></code></span>
                    <?php $gscCreds = repdoc_gsc_credentials_load(); ?>
                    <span>কানেকশন: <?= ($gscCreds && $gscCreds['client_id'] !== '') ? 'স্থায়ী (নিজস্ব OAuth client)' : 'অস্থায়ী (Playground — ~২৪ ঘণ্টা)' ?></span>
                    <span>পারফরম্যান্স সিঙ্ক: <?= e($fmtWhen($gscSyncedAt)) ?></span>
                    <span>কভারেজ সিঙ্ক: <?= e($fmtWhen((int) ($gscEntries['inspect']['at'] ?? 0))) ?></span>
                </div>
                <div class="stat-grid">
                    <div class="stat-card"><span class="stat-text"><span class="k">ক্লিক · ৩০ দিন</span><span class="v"><?= $fmtInt($trow['clicks'] ?? 0) ?></span></span></div>
                    <div class="stat-card"><span class="stat-text"><span class="k">ইমপ্রেশন</span><span class="v"><?= $fmtInt($trow['impressions'] ?? 0) ?></span></span></div>
                    <div class="stat-card"><span class="stat-text"><span class="k">CTR</span><span class="v"><?= $fmtPct($trow['ctr'] ?? 0) ?></span></span></div>
                    <div class="stat-card"><span class="stat-text"><span class="k">গড় পজিশন</span><span class="v"><?= $fmtPos($trow['position'] ?? 0) ?></span></span></div>
                </div>
                <?php $sitemapRows = is_array($gscSitemaps['sitemap'] ?? null) ? $gscSitemaps['sitemap'] : []; ?>
                <?php if ($sitemapRows): ?>
                    <div class="table-wrap">
                        <table class="admin-table admin-table--cards">
                            <thead><tr><th>Sitemap</th><th>শেষ জমা</th><th>শেষ ডাউনলোড</th><th class="num">ত্রুটি</th><th>অবস্থা</th></tr></thead>
                            <tbody>
                                <?php foreach ($sitemapRows as $sm): ?>
                                    <?php
                                    $smErrors = (int) ($sm['errors'] ?? 0);
                                    $smWarnings = (int) ($sm['warnings'] ?? 0);
                                    $smPending = !empty($sm['isPending']);
                                    $smClass = $smErrors > 0 ? 'is-revoked' : ($smWarnings > 0 ? 'is-pending' : ($smPending ? 'is-muted' : 'is-approved'));
                                    $smLabel = $smErrors > 0 ? 'ত্রুটি' : ($smWarnings > 0 ? 'সতর্কতা' : ($smPending ? 'অপেক্ষমাণ' : 'ঠিক আছে'));
                                    ?>
                                    <tr>
                                        <td class="admin-cell-title wrap"><span class="audit-path"><a href="<?= e((string) ($sm['path'] ?? '')) ?>" target="_blank" rel="noopener"><?= e((string) ($sm['path'] ?? '')) ?></a></span></td>
                                        <td data-label="শেষ জমা"><?= e($fmtIso((string) ($sm['lastSubmitted'] ?? ''))) ?></td>
                                        <td data-label="শেষ ডাউনলোড"><?= e($fmtIso((string) ($sm['lastDownloaded'] ?? ''))) ?></td>
                                        <td class="num" data-label="ত্রুটি"><?= $smErrors ?></td>
                                        <td data-label="অবস্থা"><span class="admin-chip-status <?= $smClass ?>"><?= e($smLabel) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="admin-empty">
                        <div class="ae-icon"><span class="material-icons" aria-hidden="true">account_tree</span></div>
                        <div class="ae-title">Sitemap ডেটা এখনো নেই</div>
                        <div class="ae-text">“ডেটা রিফ্রেশ” বা “Sitemap জমা দিন” চাপুন।</div>
                    </div>
                <?php endif; ?>
                <p>
                    <a class="btn btn-secondary btn-sm" href="seo.php?tab=reports">শীর্ষ কোয়েরি / পেজ / কভারেজ — রিপোর্ট ট্যাবে</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">Bing Webmaster</div>
        <div class="panel-body">
            <p class="cell-sub">API ইন্টিগ্রেশন নেই — নিচের তথ্য হাতে যাচাই করা স্ন্যাপশট, তারিখসহ।</p>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <tbody>
                        <tr><td class="admin-cell-title wrap">Sitemap</td><td class="wrap" data-label="Sitemap"><span class="cell-sub"><?= e((string) $seoSnapshot['bing_sitemap_status'] !== '' ? (string) $seoSnapshot['bing_sitemap_status'] : '—') ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">আবিষ্কৃত URL</td><td class="wrap" data-label="আবিষ্কৃত URL"><span class="cell-sub"><?= e((string) $seoSnapshot['bing_discovered'] !== '' ? (string) $seoSnapshot['bing_discovered'] : '—') ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">হোমপেজ index অবস্থা</td><td class="wrap" data-label="হোমপেজ index অবস্থা"><span class="cell-sub"><?= e((string) $seoSnapshot['bing_homepage_index'] !== '' ? (string) $seoSnapshot['bing_homepage_index'] : '—') ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">শেষ হালনাগাদ</td><td class="wrap" data-label="শেষ হালনাগাদ"><span class="cell-sub"><?= (int) $seoSnapshot['updated_at'] > 0 ? e(date('j M Y · H:i', (int) $seoSnapshot['updated_at'])) : 'এখনো সেভ হয়নি' ?></span></td></tr>
                    </tbody>
                </table>
            </div>
            <p>
                <a class="btn btn-secondary btn-sm" href="https://www.bing.com/webmasters" target="_blank" rel="noopener">Bing WMT খুলুন ↗</a>
                <a class="btn btn-secondary btn-sm" href="seo.php?tab=reports">স্ন্যাপশট হালনাগাদ করুন</a>
            </p>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">IndexNow (Bing)</div>
        <div class="panel-body">
            <p class="cell-sub">সাইটম্যাপ ক্রলের অপেক্ষা না করে সব পেজের URL সরাসরি Bing ও অংশীদার ইঞ্জিনগুলোকে জানিয়ে দেয়। এটি নোটিফিকেশন — ইনডেক্সের গ্যারান্টি নয়।</p>
            <div class="table-wrap">
                <table class="admin-table admin-table--cards">
                    <tbody>
                        <tr><td class="admin-cell-title wrap">Key ফাইল</td><td class="wrap" data-label="Key ফাইল"><span class="cell-sub"><?php if ($indexnowKey === ''): ?>পাওয়া যায়নি — key ফাইল ডিপ্লয় হয়নি<?php elseif ($indexnowFileOk): ?>আছে — <a href="<?= e(repdoc_indexnow_key_location()) ?>" target="_blank" rel="noopener"><?= e('/' . $indexnowKey . '.txt') ?></a><?php else: ?>ফাইল আছে, কিন্তু key মিলছে না<?php endif; ?></span></td></tr>
                        <tr><td class="admin-cell-title wrap">শেষ সাবমিশন</td><td class="wrap" data-label="শেষ সাবমিশন"><span class="cell-sub"><?php if ($indexnowLastRun === null): ?>এখনো পাঠানো হয়নি<?php else: ?><?= e(date('j M Y · H:i', (int) ($indexnowLastRun['at'] ?? 0))) ?> — <?= $bn(number_format((int) ($indexnowLastRun['count'] ?? 0))) ?>টি URL · <?= !empty($indexnowLastRun['ok']) ? 'সফল (HTTP ' . (int) ($indexnowLastRun['status'] ?? 0) . ')' : 'ব্যর্থ — ' . e((string) ($indexnowLastRun['error'] ?? '')) ?><?php endif; ?></span></td></tr>
                    </tbody>
                </table>
            </div>
            <form method="post" data-live>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="indexnow_submit">
                <button type="submit" class="btn btn-secondary btn-sm" <?= $indexnowKey === '' ? 'disabled' : '' ?>>সব পেজ IndexNow-তে পাঠান (<?= $bn(number_format($sitemapCount)) ?>টি)</button>
            </form>
        </div>
    </div>

<div class="panel">
    <div class="panel-head">কুইক লিংক</div>
    <div class="panel-body">
        <a class="btn btn-secondary btn-sm" href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console ↗</a>
        <a class="btn btn-secondary btn-sm" href="https://www.bing.com/webmasters" target="_blank" rel="noopener">Bing Webmaster ↗</a>
        <a class="btn btn-secondary btn-sm" href="https://search.google.com/test/rich-results" target="_blank" rel="noopener">Rich Results Test ↗</a>
        <a class="btn btn-secondary btn-sm" href="https://pagespeed.web.dev/" target="_blank" rel="noopener">PageSpeed Insights ↗</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_canonical('sitemap.xml')) ?>" target="_blank" rel="noopener">sitemap.xml ↗</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_canonical('robots.txt')) ?>" target="_blank" rel="noopener">robots.txt ↗</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(repdoc_canonical('llms.txt')) ?>" target="_blank" rel="noopener">llms.txt ↗</a>
    </div>
    <div class="panel-body">
        <p class="cell-sub">কীওয়ার্ড কভারেজ: মোট <?= $bn(number_format($kwTotal)) ?> · ম্যাপড <?= $bn(number_format($kwMapped)) ?> (<?= $bn(number_format($kwMapped / max($kwTotal, 1) * 100, 1)) ?>%) — বিস্তারিত রিপোর্ট ট্যাবে।</p>
    </div>
</div>

<?php elseif ($tab === 'controls'): ?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-check"/></svg></span>
        <span class="stat-text"><span class="k">ইনডেক্সযোগ্য</span><span class="v"><?= $bn($controlCounts['index']) ?></span><span class="s">সার্চে অনুমোদিত</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-x"/></svg></span>
        <span class="stat-text"><span class="k">নোইনডেক্স</span><span class="v"><?= $bn($controlCounts['noindex']) ?></span><span class="s">সার্চ থেকে লুকানো</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-lock"/></svg></span>
        <span class="stat-text"><span class="k">Gated (লক)</span><span class="v"><?= $bn($controlCounts['locked']) ?></span><span class="s">লগইন-গেটেড, সবসময় noindex</span></span>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true"><svg class="icon" viewBox="0 0 24 24"><use href="#a-link"/></svg></span>
        <span class="stat-text"><span class="k">Sitemap-এ আছে</span><span class="v"><?= $bn($controlCounts['sitemap']) ?></span><span class="s">জমা দেওয়া URL</span></span>
    </div>
</div>

<?php if ($controlCounts['overrides'] > 0): ?>
    <div class="audit-note">
        <div>
            <strong><?= $bn($controlCounts['overrides']) ?>টি ম্যানুয়াল ওভাররাইড সক্রিয়।</strong>
            বাকি সব রেজিস্ট্রি ডিফল্ট মেনে চলে। "Reset" চাপলে ওভাররাইড মুছে যায়; gated পেজ সবসময় noindex থাকে, কারণ তাদের নিজের layout সেটা enforce করে।
        </div>
    </div>
<?php endif; ?>

<div class="admin-filterbar">
    <div class="adm-segments" role="group" aria-label="অবস্থা অনুযায়ী ছাঁকুন">
        <button type="button" class="adm-seg is-active" data-seo-filter="all" aria-pressed="true">সব <span class="n"><?= $bn(count($controlStates)) ?></span></button>
        <button type="button" class="adm-seg" data-seo-filter="index" aria-pressed="false">ইনডেক্সযোগ্য <span class="n"><?= $bn($controlCounts['index']) ?></span></button>
        <button type="button" class="adm-seg" data-seo-filter="noindex" aria-pressed="false">নোইনডেক্স <span class="n"><?= $bn($controlCounts['noindex']) ?></span></button>
        <button type="button" class="adm-seg" data-seo-filter="locked" aria-pressed="false">গেটেড <span class="n"><?= $bn($controlCounts['locked']) ?></span></button>
        <button type="button" class="adm-seg" data-seo-filter="override" aria-pressed="false">ওভাররাইড <span class="n"><?= $bn($controlCounts['overrides']) ?></span></button>
    </div>
    <div class="admin-search">
        <span class="material-icons" aria-hidden="true">search</span>
        <input type="search" id="seoControlsSearch" placeholder="পেজ খুঁজুন…" aria-label="পেজ খুঁজুন">
    </div>
</div>

<div class="panel">
    <div class="panel-head">ইনডেক্স কন্ট্রোল <span class="count"><?= $bn(count($controlStates)) ?>টি পেজ</span></div>
    <div class="table-wrap" id="seoControlsWrap">
        <table class="admin-table admin-table--cards" id="seoControlsTable">
            <thead>
                <tr>
                    <th>পেজ</th>
                    <th>ডিফল্ট</th>
                    <th>Robots</th>
                    <th>Sitemap</th>
                    <th>অবস্থা</th>
                    <th>অ্যাকশন</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($controlStates as $state): ?>
                    <?php
                    $stateClass = $state['locked'] ? 'is-muted' : ($state['indexable'] ? 'is-approved' : 'is-pending');
                    $stateLabel = $state['locked'] ? 'গেটেড' : ($state['indexable'] ? 'ইনডেক্সযোগ্য' : 'নোইনডেক্স');
                    $pageUrl = repdoc_canonical($state['path']);
                    ?>
                    <tr data-seo-status="<?= $state['locked'] ? 'locked' : ($state['indexable'] ? 'index' : 'noindex') ?>"<?= $state['override'] !== null ? ' data-seo-override="1"' : '' ?>>
                        <td class="admin-cell-title wrap">
                            <span class="cell-name"><?= e($state['label']) ?></span>
                            <span class="audit-path"><a href="<?= e($pageUrl) ?>" target="_blank" rel="noopener">/<?= e($state['path']) ?></a></span>
                        </td>
                        <td data-label="ডিফল্ট"><?= $state['default'] ? 'ইনডেক্স' : 'নোইনডেক্স' ?></td>
                        <td data-label="Robots"><code><?= $state['indexable'] ? 'index,follow' : 'noindex,follow' ?></code></td>
                        <td data-label="Sitemap"><?= $state['in_sitemap'] ? 'হ্যাঁ' : 'না' ?></td>
                        <td data-label="অবস্থা">
                            <span class="admin-chip-status <?= $stateClass ?>"><?= e($stateLabel) ?></span>
                            <?php if ($state['override'] !== null): ?>
                                <span class="cell-sub">ম্যানুয়াল</span>
                            <?php endif; ?>
                        </td>
                        <td class="admin-actions">
                            <?php if ($state['locked']): ?>
                                <span class="cell-sub">গেটেড পেজ — সবসময় নোইনডেক্স</span>
                            <?php else: ?>
                                <form method="post" data-live action="seo.php?tab=controls">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="seo_toggle">
                                    <input type="hidden" name="path" value="<?= e($state['path']) ?>">
                                    <?php if ($state['indexable']): ?>
                                        <button class="btn btn-secondary btn-sm" type="submit" name="mode" value="noindex" data-confirm="«<?= e($state['label']) ?>» পেজটি নোইনডেক্স করবেন? সার্চ ইঞ্জিনে দেখানো বন্ধ হয়ে যাবে।" data-confirm-danger>নোইনডেক্স করুন</button>
                                    <?php else: ?>
                                        <button class="btn btn-primary btn-sm" type="submit" name="mode" value="index">ইনডেক্স চালু করুন</button>
                                    <?php endif; ?>
                                    <?php if ($state['override'] !== null): ?>
                                        <button class="btn btn-secondary btn-sm" type="submit" name="mode" value="reset" data-confirm="«<?= e($state['label']) ?>» পেজের ম্যানুয়াল সেটিং মুছে ডিফল্টে ফিরিয়ে দেবেন?">ডিফল্টে ফেরত</button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="admin-empty" id="seoControlsEmpty" hidden>
        <div class="ae-icon"><span class="material-icons" aria-hidden="true">search_off</span></div>
        <div class="ae-title">কোনো পেজ মিলল না</div>
        <div class="ae-text">অন্য শব্দ দিয়ে খুঁজুন, অথবা উপরের “সব” ছাঁকুনিতে ফিরে যান।</div>
    </div>
    <p class="audit-legend">পরিবর্তন পরের request থেকেই কার্যকর। Noindex করলে পেজ <code>/sitemap.xml</code> থেকে সরে যায়; Index চালু করলে ফিরে আসে।</p>
</div>

<?php elseif ($tab === 'reports'): ?>

    <div class="panel">
        <div class="panel-head">যাচাই স্ন্যাপশট</div>
        <div class="panel-body">
            <p class="cell-sub">বাইরের টুলে (GSC/Bing) হাতে যাচাই করা অবস্থা এখানে তুলে রাখুন — সবসময় তারিখসহ দেখায়, যাতে পুরোনো তথ্য নতুন বলে না চলে।</p>
            <form method="post" data-live action="seo.php?tab=reports">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="snapshot_save">
                <div class="field">
                    <label for="snapGsc">GSC sitemap অবস্থা</label>
                    <input type="text" id="snapGsc" name="gsc_sitemap_status" value="<?= e((string) $seoSnapshot['gsc_sitemap_status']) ?>" placeholder="যেমন: Couldn't fetch — পুনরায় জমা দেওয়া হয়েছে">
                </div>
                <div class="field">
                    <label for="snapGscRead">GSC sitemap — শেষ পড়া</label>
                    <input type="text" id="snapGscRead" name="gsc_last_read" value="<?= e((string) $seoSnapshot['gsc_last_read']) ?>" placeholder="যেমন: — (এখনো পড়েনি)">
                </div>
                <div class="field">
                    <label for="snapGscDisc">GSC আবিষ্কৃত URL</label>
                    <input type="text" id="snapGscDisc" name="gsc_discovered" value="<?= e((string) $seoSnapshot['gsc_discovered']) ?>" placeholder="যেমন: ০">
                </div>
                <div class="field">
                    <label for="snapBing">Bing sitemap অবস্থা</label>
                    <input type="text" id="snapBing" name="bing_sitemap_status" value="<?= e((string) $seoSnapshot['bing_sitemap_status']) ?>" placeholder="যেমন: Success">
                </div>
                <div class="field">
                    <label for="snapBingDisc">Bing আবিষ্কৃত URL</label>
                    <input type="text" id="snapBingDisc" name="bing_discovered" value="<?= e((string) $seoSnapshot['bing_discovered']) ?>" placeholder="যেমন: ২২৬">
                </div>
                <div class="field">
                    <label for="snapBingIdx">Bing হোমপেজ index অবস্থা</label>
                    <input type="text" id="snapBingIdx" name="bing_homepage_index" value="<?= e((string) $seoSnapshot['bing_homepage_index']) ?>" placeholder="যেমন: Discovered but not crawled">
                </div>
                <div class="field">
                    <button type="submit" class="btn btn-primary">স্ন্যাপশট সেভ করুন</button>
                    <span class="cell-sub">শেষ হালনাগাদ: <?= (int) $seoSnapshot['updated_at'] > 0 ? e(date('j M Y · H:i', (int) $seoSnapshot['updated_at'])) : 'এখনো সেভ হয়নি' ?></span>
                </div>
            </form>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">কাজের লগ <span class="count">love/seo-log.json</span></div>
        <div class="panel-body">
            <?php if (!$seoLog): ?>
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">history</span></div>
                    <div class="ae-title">এখনো কোনো লগ এন্ট্রি নেই</div>
                    <div class="ae-text">নিচের “নতুন এন্ট্রি যোগ করুন” থেকে প্রথম এন্ট্রি যোগ করুন।</div>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table admin-table--cards">
                        <thead><tr><th>শিরোনাম</th><th>অবস্থা</th><th>তারিখ</th><th>অ্যাকশন</th></tr></thead>
                        <tbody>
                            <?php foreach ($seoLog as $logIdx => $entry): ?>
                                <tr>
                                    <td class="admin-cell-title wrap">
                                        <span class="cell-name"><?= e($entry['title']) ?></span>
                                        <?php if ($entry['detail'] !== ''): ?>
                                            <span class="cell-sub"><?= e($entry['detail']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="অবস্থা"><span class="admin-chip-status <?= $entry['status'] === 'pending' ? 'is-pending' : 'is-approved' ?>"><?= $entry['status'] === 'pending' ? 'অপেক্ষমাণ' : 'সম্পন্ন' ?></span></td>
                                    <td data-label="তারিখ"><?= e($entry['date']) ?></td>
                                    <td class="admin-actions">
                                        <form method="post" data-live action="seo.php?tab=reports" data-confirm="«<?= e((string) $entry['title']) ?>» লগ এন্ট্রিটি মুছে ফেলবেন?" data-confirm-danger>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="log_delete">
                                            <input type="hidden" name="idx" value="<?= (int) $logIdx ?>">
                                            <button class="btn btn-secondary btn-sm" type="submit">মুছুন</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <details>
                <summary>+ নতুন এন্ট্রি যোগ করুন</summary>
                <form method="post" data-live action="seo.php?tab=reports">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="log_add">
                    <div class="field">
                        <label for="logDate">তারিখ</label>
                        <input type="date" id="logDate" name="log_date" value="<?= e(date('Y-m-d')) ?>">
                    </div>
                    <div class="field">
                        <label for="logTitle">শিরোনাম</label>
                        <input type="text" id="logTitle" name="log_title" required placeholder="যেমন: GSC sitemap verdict এসেছে">
                    </div>
                    <div class="field">
                        <label for="logDetail">বিবরণ</label>
                        <input type="text" id="logDetail" name="log_detail" placeholder="সংক্ষেপে কী হলো, কমিট নম্বরসহ">
                    </div>
                    <div class="field">
                        <label for="logStatus">অবস্থা</label>
                        <select id="logStatus" name="log_status">
                            <option value="done">সম্পন্ন</option>
                            <option value="pending">অপেক্ষমাণ</option>
                        </select>
                    </div>
                    <div class="field">
                        <button type="submit" class="btn btn-primary">যোগ করুন</button>
                    </div>
                </form>
            </details>
        </div>
    </div>

<?php if ($gscConnected): ?>
    <?php
    $fmtInt = static fn($value): string => number_format((float) $value);
    $fmtPct = static fn($value): string => number_format(((float) $value) * 100, 2) . '%';
    $fmtPos = static fn($value): string => number_format((float) $value, 1);
    $fmtIso = static fn(string $iso): string => $iso !== '' ? date('M j, Y', (int) strtotime($iso)) : '—';
    $queryRows = is_array($gscQueries['rows'] ?? null) ? $gscQueries['rows'] : [];
    $pageRows = is_array($gscPages['rows'] ?? null) ? $gscPages['rows'] : [];
    $perfTable = static function (array $rows, string $keyLabel, bool $isUrl) use ($fmtInt, $fmtPct, $fmtPos): void {
        ?>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th><?= e($keyLabel) ?></th><th class="num">ক্লিক</th><th class="num">ইমপ্রেশন</th><th class="num">CTR</th><th class="num">পজিশন</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $key = (string) ($row['keys'][0] ?? '');
                        if ($isUrl) {
                            $parts = parse_url($key);
                            $parts = is_array($parts) ? $parts : [];
                            $key = $parts['path'] ?? $key;
                            if (isset($parts['query'])) $key .= '?' . $parts['query'];
                        }
                        ?>
                        <tr>
                            <td class="admin-cell-title wrap"><?= e($key) ?></td>
                            <td class="num" data-label="ক্লিক"><?= $fmtInt($row['clicks'] ?? 0) ?></td>
                            <td class="num" data-label="ইমপ্রেশন"><?= $fmtInt($row['impressions'] ?? 0) ?></td>
                            <td class="num" data-label="CTR"><?= $fmtPct($row['ctr'] ?? 0) ?></td>
                            <td class="num" data-label="পজিশন"><?= $fmtPos($row['position'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    };
    $verdictPill = static function (string $verdict): array {
        return match ($verdict) {
            'PASS' => ['is-approved', 'Pass'],
            'PARTIAL' => ['is-pending', 'Partial'],
            'FAIL' => ['is-revoked', 'Fail'],
            default => ['is-muted', 'Unknown'],
        };
    };
    ?>
    <div class="panel">
        <div class="panel-head">শীর্ষ কোয়েরি <span class="count"><?= count($queryRows) ?> · শেষ সিঙ্ক <?= (int) $gscSyncedAt > 0 ? e(date('M j · H:i', $gscSyncedAt)) : '—' ?></span></div>
        <?php if (!$queryRows): ?>
            <div class="panel-body">
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">query_stats</span></div>
                    <div class="ae-title">গত ৩০ দিনের query ডেটা নেই</div>
                    <div class="ae-text">Search Console sync করলে এখানে দেখা যাবে।</div>
                </div>
            </div>
        <?php else: ?>
            <?php $perfTable($queryRows, 'Query', false); ?>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-head">শীর্ষ পেজ <span class="count"><?= count($pageRows) ?></span></div>
        <?php if (!$pageRows): ?>
            <div class="panel-body">
                <div class="admin-empty">
                    <div class="ae-icon"><span class="material-icons" aria-hidden="true">link</span></div>
                    <div class="ae-title">গত ৩০ দিনের page ডেটা নেই</div>
                    <div class="ae-text">Search Console sync করলে এখানে দেখা যাবে।</div>
                </div>
            </div>
        <?php else: ?>
            <?php $perfTable($pageRows, 'Page', true); ?>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-head">কভারেজ <span class="count"><?= count($inspectItems) ?>টি যাচাই করা</span></div>
        <div class="panel-body">
            <p class="cell-sub">Search Console-এর bulk coverage API নেই — প্রতিটি inspection একটা ধীর call, তাই একটা করে বা ব্যাচে ৫টা করে (ওভারভিউ ট্যাবে) হয়। ফল ক্যাশে থাকে।</p>
        </div>
        <div class="table-wrap">
            <table class="admin-table admin-table--cards">
                <thead><tr><th>পেজ</th><th>কভারেজ</th><th>রায়</th><th>শেষ ক্রল</th><th>Canonical</th><th>অ্যাকশন</th></tr></thead>
                <tbody>
                    <?php foreach (repdoc_page_registry() as $regPage): ?>
                        <?php
                        $inspectUrl = repdoc_canonical((string) $regPage['path']);
                        $item = $inspectItems[$inspectUrl] ?? null;
                        [$vClass, $vLabel] = $item !== null ? $verdictPill((string) ($item['verdict'] ?? '')) : ['info', 'Not inspected'];
                        $canonicalMismatch = $item !== null
                            && ($item['googleCanonical'] ?? '') !== ''
                            && ($item['userCanonical'] ?? '') !== ''
                            && $item['googleCanonical'] !== $item['userCanonical'];
                        ?>
                        <tr>
                            <td class="admin-cell-title wrap">
                                <span class="cell-name"><?= e((string) $regPage['label']) ?></span>
                                <span class="audit-path"><a href="<?= e($inspectUrl) ?>" target="_blank" rel="noopener">/<?= e((string) $regPage['path']) ?></a></span>
                            </td>
                            <td class="wrap" data-label="কভারেজ"><span class="cell-sub"><?= e((string) ($item['coverage'] ?? '—')) ?></span></td>
                            <td data-label="রায়"><span class="admin-chip-status <?= $vClass ?>"><?= e($vLabel) ?></span></td>
                            <td data-label="শেষ ক্রল"><?= e($item !== null ? $fmtIso((string) ($item['crawl'] ?? '')) : '—') ?></td>
                            <td data-label="Canonical">
                                <?php if ($item === null): ?>
                                    —
                                <?php elseif ($canonicalMismatch): ?>
                                    <span class="admin-chip-status is-pending" title="Google chose <?= e((string) $item['googleCanonical']) ?>">Mismatch</span>
                                <?php else: ?>
                                    <span class="cell-sub">OK</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-actions">
                                <form method="post" data-live action="seo.php?tab=ov">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="gsc_inspect">
                                    <input type="hidden" name="url" value="<?= e($inspectUrl) ?>">
                                    <button class="btn btn-secondary btn-sm" type="submit"><?= $item === null ? 'যাচাই করুন' : 'আবার যাচাই' ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">কীওয়ার্ড কভারেজ <span class="count"><?= $bn(number_format($kwTotal)) ?> সারি</span></div>
    <div class="panel-body">
        <?php if (!$kwFileOk): ?>
            <div class="admin-empty">
                <div class="ae-icon"><span class="material-icons" aria-hidden="true">folder_off</span></div>
                <div class="ae-title">Keyword ডেটাবেস পাওয়া যাচ্ছে না</div>
                <div class="ae-text"><code>repdoc_keyword_database.csv</code> প্রজেক্ট রুটে পাওয়া যাচ্ছে না — ফাইলটা ফিরিয়ে আনলে কভারেজ দেখা যাবে।</div>
            </div>
        <?php else: ?>
            <p>মোট <strong><?= $bn(number_format($kwTotal)) ?></strong> সারি · ম্যাপড <strong><?= $bn(number_format($kwMapped)) ?></strong> (<?= $bn(number_format($kwMapped / max($kwTotal, 1) * 100, 1)) ?>%) · আনম্যাপড <strong><?= $bn(number_format($kwUnmappedTotal)) ?></strong> · টার্গেট URL <strong><?= $bn(number_format($kwTargets)) ?></strong>টি</p>
            <details>
                <summary>বিস্তারিত — টার্গেট ও আনম্যাপড তালিকা</summary>
                <?php if (!$kwByPath): ?>
                    <div class="admin-empty">
                        <div class="ae-icon"><span class="material-icons" aria-hidden="true">search_off</span></div>
                        <div class="ae-title">কোনো ম্যাপড টার্গেট নেই</div>
                        <div class="ae-text">সব keyword আনম্যাপড — নিচের আনম্যাপড তালিকা দেখুন।</div>
                    </div>
                <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table admin-table--cards">
                        <thead><tr><th>টার্গেট</th><th class="num">সারি</th><th class="num">ম্যাপডের অংশ</th></tr></thead>
                        <tbody>
                            <?php foreach ($kwByPath as $kwPath => $kwCount): ?>
                                <tr>
                                    <td class="admin-cell-title wrap"><span class="audit-path"><a href="<?= e(repdoc_canonical(ltrim($kwPath, '/'))) ?>" target="_blank" rel="noopener"><?= e($kwPath) ?></a></span></td>
                                    <td class="num" data-label="সারি"><?= number_format($kwCount) ?></td>
                                    <td class="num" data-label="ম্যাপডের অংশ"><?= number_format($kwCount / max($kwMapped, 1) * 100, 1) ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                <?php if ($kwUnmapped): ?>
                    <div class="table-wrap">
                        <table class="admin-table admin-table--cards">
                            <thead><tr><th>আনম্যাপড টপিক</th><th class="num">সারি</th><th>নমুনা keyword</th></tr></thead>
                            <tbody>
                                <?php foreach ($kwUnmapped as $kwTopic => $kwCount): ?>
                                    <tr>
                                        <td class="admin-cell-title wrap"><code><?= e($kwTopic) ?></code></td>
                                        <td class="num" data-label="সারি"><?= number_format($kwCount) ?></td>
                                        <td class="wrap" data-label="নমুনা keyword"><span class="cell-sub"><?= e(implode(' · ', $kwUnmappedSamples[$kwTopic] ?? [])) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <div class="table-wrap">
                    <table class="admin-table admin-table--cards">
                        <thead><tr><th>মাত্রা</th><th>মান</th><th class="num">সারি</th><th class="num">অংশ</th></tr></thead>
                        <tbody>
                            <?php foreach ($kwByLang as $mixLang => $mixCount): ?>
                                <tr><td class="admin-cell-title wrap">ভাষা</td><td data-label="মান"><?= e($mixLang) ?></td><td class="num" data-label="সারি"><?= number_format($mixCount) ?></td><td class="num" data-label="অংশ"><?= number_format($mixCount / max($kwTotal, 1) * 100, 1) ?>%</td></tr>
                            <?php endforeach; ?>
                            <?php foreach ($kwByPriority as $mixPriority => $mixCount): ?>
                                <tr><td class="admin-cell-title wrap">অগ্রাধিকার</td><td data-label="মান"><?= e($mixPriority) ?></td><td class="num" data-label="সারি"><?= number_format($mixCount) ?></td><td class="num" data-label="অংশ"><?= number_format($mixCount / max($kwTotal, 1) * 100, 1) ?>%</td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>

        <div class="panel">
            <div class="panel-head">বর্তমান অবস্থা — Meta Pixel</div>
            <div class="panel-body">
                <?php if ($pixelActiveId === ''): ?>
                    <p><span class="admin-chip-status is-pending">নিষ্ক্রিয়</span> — কোনো Pixel ID সেট করা নেই। নিচে আইডিটা বসিয়ে সেভ করলেই পিক্সেল চালু হবে।</p>
                <?php elseif ($pixelEnvId !== ''): ?>
                    <p><span class="admin-chip-status is-approved">সক্রিয়</span> — Pixel ID: <code><?= e($pixelActiveId) ?></code> (environment থেকে)। এই পেজ থেকে বদলানো যাবে না।</p>
                <?php else: ?>
                    <p><span class="admin-chip-status is-approved">সক্রিয়</span> — Pixel ID: <code><?= e($pixelActiveId) ?></code> (এই পেজে সেভ করা)।</p>
                <?php endif; ?>
            </div>
        </div>

        <form class="panel" method="post" data-live action="seo.php?tab=settings">
            <div class="panel-head">Meta Pixel ID</div>
            <div class="panel-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pixel_save">
                <div class="field">
                    <label for="pixel_id">Pixel ID (শুধু সংখ্যা)</label>
                    <input type="text" id="pixel_id" name="pixel_id" autocomplete="off" spellcheck="false"
                           inputmode="numeric" value="<?= e($pixelStoredId) ?>" placeholder="যেমন 123456789012345"
                           <?= $pixelEnvId !== '' ? 'disabled' : '' ?>>
                </div>
                <label class="field adm-switch-row">
                    <span class="adm-switch"><input type="checkbox" id="pixel-clear" name="clear" value="1" <?= $pixelEnvId !== '' ? 'disabled' : '' ?>><span class="track"></span></span>
                    <span class="adm-switch-text">Pixel ID মুছে পিক্সেল বন্ধ করুন</span>
                </label>
                <div class="field">
                    <button type="submit" class="btn btn-primary" <?= $pixelEnvId !== '' ? 'disabled' : '' ?>>সেভ করুন</button>
                </div>
                <p>
                    আইডি পাবেন: Meta Events Manager → <strong>Data Sources</strong> → আপনার Pixel →
                    <strong>Settings</strong> ট্যাবে <strong>Pixel ID</strong>। পিক্সেল থাকলে সব পাবলিক পেজে
                    base code (PageView) বসে — <code>repdoc_meta_pixel_id()</code> আগের মতোই কাজ করে।
                </p>
            </div>
        </form>

    <form class="panel" method="post" data-live action="seo.php?tab=settings">
        <div class="panel-head">সাইট পরিচিতি (Organization Schema)</div>
        <div class="panel-body">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="org_save">
            <p class="cell-sub">এই তথ্য JSON-LD Organization graph-এ যায় (<code>love/seo_settings.json</code>)। কোনো ঘর খালি রাখলে বর্তমান মানই থেকে যাবে — সেভ না করলে সাইটে কোনো পরিবর্তন হয় না।</p>
            <div class="field">
                <label for="org_name">প্রতিষ্ঠানের নাম</label>
                <input type="text" id="org_name" name="org_name" value="<?= e((string) $seoOrg['name']) ?>">
            </div>
            <div class="field">
                <label for="org_email">ইমেইল</label>
                <input type="email" id="org_email" name="org_email" value="<?= e((string) $seoOrg['email']) ?>">
            </div>
            <div class="field">
                <label for="org_telephone">টেলিফোন</label>
                <input type="text" id="org_telephone" name="org_telephone" value="<?= e((string) $seoOrg['telephone']) ?>">
            </div>
            <div class="field">
                <label for="org_locality">শহর / এলাকা (Locality)</label>
                <input type="text" id="org_locality" name="org_locality" value="<?= e((string) $seoOrg['locality']) ?>">
            </div>
            <div class="field">
                <label for="org_region">অঞ্চল (Region)</label>
                <input type="text" id="org_region" name="org_region" value="<?= e((string) $seoOrg['region']) ?>">
            </div>
            <div class="field">
                <label for="org_country">দেশের কোড (Country)</label>
                <input type="text" id="org_country" name="org_country" value="<?= e((string) $seoOrg['country']) ?>">
            </div>
            <div class="field">
                <label for="org_same_as">sameAs লিংক (প্রতি লাইনে একটি)</label>
                <textarea id="org_same_as" name="org_same_as" rows="5"><?= e(implode("\n", (array) $seoOrg['same_as'])) ?></textarea>
            </div>
            <div class="field">
                <label for="org_og_image">ডিফল্ট OG ছবি</label>
                <select id="org_og_image" name="org_og_image">
                    <?php foreach ($ogImageOptions as $ogOption): ?>
                        <option value="<?= e($ogOption) ?>" <?= $ogOption === (string) $seoOrg['og_image'] ? 'selected' : '' ?>><?= e(basename($ogOption)) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="cell-sub">বর্তমান ডিফল্ট: <a href="<?= e(repdoc_canonical((string) $seoOrg['og_image'])) ?>" target="_blank" rel="noopener"><?= e(basename((string) $seoOrg['og_image'])) ?></a><br>এই ছবিই Organization schema-র <code>image</code>।</p>
            </div>
            <div class="field">
                <button type="submit" class="btn btn-primary">সেভ করুন</button>
            </div>
            <p>
                Turnstile সেটিংস সিস্টেম ও ইউজার বিভাগের নিজের পেজেই থাকে —
                <a href="turnstile.php">Turnstile পেজ খুলুন</a>।
            </p>
        </div>
    </form>

<?php endif; ?>

<script>
(function () {
    /* Index-control filter: segment + search, client-side only. Rows are
       re-rendered from a cached copy, so no inline style and no [hidden]
       on a <tr> is needed (the card-row CSS would override it ≤720px). */
    var table = document.getElementById('seoControlsTable');
    var wrap = document.getElementById('seoControlsWrap');
    var search = document.getElementById('seoControlsSearch');
    var empty = document.getElementById('seoControlsEmpty');
    var segs = document.querySelectorAll('[data-seo-filter]');
    var rows = table ? Array.prototype.slice.call(table.querySelectorAll('tbody tr')) : [];
    var active = 'all';
    function applySeoFilter() {
        if (!table) return;
        var q = search ? search.value.trim().toLowerCase() : '';
        var shown = rows.filter(function (row) {
            var status = row.getAttribute('data-seo-status') || '';
            var okSeg = active === 'all'
                || (active === 'override' ? row.hasAttribute('data-seo-override') : status === active);
            var okText = q === '' || row.textContent.toLowerCase().indexOf(q) !== -1;
            return okSeg && okText;
        });
        var tbody = table.querySelector('tbody');
        if (tbody) {
            while (tbody.firstChild) tbody.removeChild(tbody.firstChild);
            shown.forEach(function (row) { tbody.appendChild(row); });
        }
        if (wrap) wrap.hidden = shown.length === 0;
        if (empty) empty.hidden = shown.length !== 0;
    }
    segs.forEach(function (seg) {
        seg.addEventListener('click', function () {
            segs.forEach(function (s) { s.classList.remove('is-active'); s.setAttribute('aria-pressed', 'false'); });
            seg.classList.add('is-active');
            seg.setAttribute('aria-pressed', 'true');
            active = seg.getAttribute('data-seo-filter') || 'all';
            applySeoFilter();
        });
    });
    if (search) search.addEventListener('input', applySeoFilter);

    /* Live submits refresh the page: the toast shows first, then the
       reload (same 1200ms timing as the shell's non-JSON fallback). */
    document.addEventListener('repdoc:live-applied', function (ev) {
        var res = ev.detail || {};
        if (res.refresh) setTimeout(function () { location.reload(); }, 1200);
    });

    /* Clearing the Pixel ID disables the pixel: named confirm only
       when the clear switch is on (same pattern as turnstile.php). */
    var pixelClear = document.getElementById('pixel-clear');
    var pixelForm = pixelClear ? pixelClear.closest('form') : null;
    if (pixelClear && pixelForm) {
        var syncPixelConfirm = function () {
            if (pixelClear.checked) {
                pixelForm.setAttribute('data-confirm', 'Meta Pixel ID মুছে পিক্সেল বন্ধ করে দেবেন? সাইটে আর পিক্সেল ইভেন্ট যাবে না।');
                pixelForm.setAttribute('data-confirm-danger', '');
            } else {
                pixelForm.removeAttribute('data-confirm');
                pixelForm.removeAttribute('data-confirm-danger');
            }
        };
        pixelClear.addEventListener('change', syncPixelConfirm);
        syncPixelConfirm();
    }
})();
</script>

<?php admin_page_end(); ?>
