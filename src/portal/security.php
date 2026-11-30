<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Security Center provider (Phase 1, read-only).
 *
 * Checklist + token inventory (names and states only — never values) +
 * a sha256 file-integrity baseline for the files whose silent change
 * would matter most. The baseline lives in love/portal_file_hashes.json
 * (web-denied). Saving a new baseline is the one deliberate write in
 * this module and happens only from the admin page behind CSRF.
 */

require_once __DIR__ . '/common.php';

if (!defined('REPDOC_PORTAL_HASH_FILE')) {
    $portalLoveDir = defined('REPDOC_LOVE') ? REPDOC_LOVE : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'love';
    define('REPDOC_PORTAL_HASH_FILE', $portalLoveDir . DIRECTORY_SEPARATOR . 'portal_file_hashes.json');
}

if (!function_exists('portal_security_critical_files')) {
    /** @return array<int,string> Paths relative to the repo root. */
    function portal_security_critical_files(): array
    {
        return [
            'index.php',
            '.htaccess',
            'src/bootstrap.php',
            'src/setup.php',
            'src/gsc.php',
            'src/backup.php',
            'src/subscription.php',
            'admin/includes/layout.php',
            'admin/seo.php',
            'admin/subscriptions.php',
            'admin/backup.php',
            'public/login/index.php',
            'public/register/index.php',
        ];
    }
}

if (!function_exists('portal_security_baseline_load')) {
    /** @return array{saved_at:int,files:array<string,string>}|null */
    function portal_security_baseline_load(): ?array
    {
        if (!is_file(REPDOC_PORTAL_HASH_FILE)) return null;
        $raw = @file_get_contents(REPDOC_PORTAL_HASH_FILE);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($json) || !is_array($json['files'] ?? null)) return null;
        return ['saved_at' => (int) ($json['saved_at'] ?? 0), 'files' => $json['files']];
    }
}

if (!function_exists('portal_security_baseline_save')) {
    /** @return array{ok:bool,count:int,error:string} */
    function portal_security_baseline_save(): array
    {
        $root = defined('REPDOC_ROOT') ? REPDOC_ROOT : dirname(__DIR__, 2);
        $files = [];
        foreach (portal_security_critical_files() as $rel) {
            $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($path)) {
                $hash = @hash_file('sha256', $path);
                if (is_string($hash)) $files[$rel] = $hash;
            }
        }
        if ($files === []) return ['ok' => false, 'count' => 0, 'error' => 'কোনো ফাইল পড়া যায়নি।'];
        $payload = json_encode(['saved_at' => time(), 'files' => $files], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if (!is_string($payload)) return ['ok' => false, 'count' => 0, 'error' => 'বেসলাইন তৈরি করা যায়নি।'];
        $tmp = REPDOC_PORTAL_HASH_FILE . '.tmp.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $payload . "\n") === false) return ['ok' => false, 'count' => 0, 'error' => 'love/ ফোল্ডারে লেখা যায়নি।'];
        @chmod($tmp, 0600);
        if (!@rename($tmp, REPDOC_PORTAL_HASH_FILE)) {
            @unlink($tmp);
            return ['ok' => false, 'count' => 0, 'error' => 'বেসলাইন সংরক্ষণ করা যায়নি।'];
        }
        return ['ok' => true, 'count' => count($files), 'error' => ''];
    }
}

if (!function_exists('portal_security_hash_check')) {
    /**
     * @return array{has_baseline:bool,saved_at:int,rows:array<int,array{file:string,state:string,hash:string}>,changed:int,missing:int}
     * state per row: ok | changed | missing | new (not in baseline)
     */
    function portal_security_hash_check(): array
    {
        $root = defined('REPDOC_ROOT') ? REPDOC_ROOT : dirname(__DIR__, 2);
        $baseline = portal_security_baseline_load();
        $out = ['has_baseline' => $baseline !== null, 'saved_at' => $baseline['saved_at'] ?? 0, 'rows' => [], 'changed' => 0, 'missing' => 0];
        foreach (portal_security_critical_files() as $rel) {
            $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $exists = is_file($path);
            $hash = $exists ? (string) (@hash_file('sha256', $path) ?: '') : '';
            if (!$exists) {
                $state = 'missing';
                $out['missing']++;
            } elseif ($baseline === null || !isset($baseline['files'][$rel])) {
                $state = 'new';
            } elseif (!hash_equals((string) $baseline['files'][$rel], $hash)) {
                $state = 'changed';
                $out['changed']++;
            } else {
                $state = 'ok';
            }
            $out['rows'][] = ['file' => $rel, 'state' => $state, 'hash' => $hash];
        }
        return $out;
    }
}

if (!function_exists('portal_security_checklist')) {
    /**
     * Each row: key, label, state (ok|warn|fail|unknown), detail.
     * Every check reads local facts only — nothing here guesses.
     * @return array<int,array{key:string,label:string,state:string,detail:string}>
     */
    function portal_security_checklist(): array
    {
        $root = defined('REPDOC_ROOT') ? REPDOC_ROOT : dirname(__DIR__, 2);
        $love = defined('REPDOC_LOVE') ? REPDOC_LOVE : $root . DIRECTORY_SEPARATOR . 'love';
        $rows = [];

        // 1) Setup guard fails closed (fix verified 2026-11-27).
        $setup = @file_get_contents($root . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'setup.php');
        $setupGuarded = is_string($setup)
            && str_contains($setup, "role = 'admin'")
            && str_contains($setup, 'http_response_code(403)')
            && str_contains($setup, 'FAILS CLOSED');
        $rows[] = [
            'key' => 'setup_guard',
            'label' => 'সেটআপ গার্ড (fail-closed)',
            'state' => $setupGuarded ? 'ok' : 'warn',
            'detail' => $setupGuarded
                ? 'src/setup.php — অ্যাডমিন সংখ্যা নিশ্চিত না হলে সেটআপ বন্ধ (403) থাকে।'
                : 'src/setup.php-তে প্রত্যাশিত গার্ড প্যাটার্ন পাওয়া যায়নি — হাতে যাচাই করুন।',
        ];

        // 2) Login captcha active (math captcha on live; Turnstile in older code).
        $login = @file_get_contents($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'login' . DIRECTORY_SEPARATOR . 'index.php');
        $captchaOn = is_string($login) && (stripos($login, 'captcha') !== false || str_contains($login, 'turnstile_verify'));
        $rows[] = [
            'key' => 'login_captcha',
            'label' => 'লগইন ক্যাপচা সক্রিয়',
            'state' => $captchaOn ? 'ok' : 'fail',
            'detail' => $captchaOn
                ? 'লগইন ফর্মে ক্যাপচা যাচাই বসানো আছে (লাইভে ম্যাথ ক্যাপচা; Turnstile সুপ্ত)।'
                : 'লগইন পেজে কোনো ক্যাপচা যাচাই পাওয়া যায়নি!',
        ];

        // 3) love/ (databases + secrets) denied from the web.
        $loveHt = @file_get_contents($love . DIRECTORY_SEPARATOR . '.htaccess');
        $loveDenied = is_string($loveHt) && str_contains($loveHt, 'Require all denied');
        $rootDb = glob($root . DIRECTORY_SEPARATOR . '*.db') ?: [];
        $rows[] = [
            'key' => 'db_web_block',
            'label' => 'ডাটাবেস ওয়েব থেকে বন্ধ',
            'state' => ($loveDenied && $rootDb === []) ? 'ok' : 'warn',
            'detail' => $loveDenied
                ? 'love/.htaccess সব অনুরোধ deny করে; ডাটাবেস love/-এর ভিতরেই থাকে।' . ($rootDb !== [] ? ' তবে রুটে .db ফাইল পাওয়া গেছে — দেখুন!' : '')
                : 'love/.htaccess-এ deny নিয়ম পাওয়া যায়নি — যাচাই করুন!',
        ];

        // 4) Backup freshness.
        $backup = portal_backup_state();
        if (!$backup['has']) {
            $rows[] = ['key' => 'backup_age', 'label' => 'ব্যাকআপের অবস্থা', 'state' => 'warn', 'detail' => 'এখনো কোনো ব্যাকআপের রেকর্ড নেই — Admin → Backup থেকে প্রথম ব্যাকআপ নিন ও দৈনিক cron বসান।'];
        } else {
            $age = $backup['age_days'];
            $rows[] = [
                'key' => 'backup_age',
                'label' => 'ব্যাকআপের অবস্থা',
                'state' => ($age !== null && $age <= 7) ? 'ok' : 'warn',
                'detail' => 'শেষ ব্যাকআপ: ' . $backup['at'] . ($age !== null ? ' (' . portal_bn_num($age) . ' দিন আগে)' : '') . ', মোট ' . portal_bn_num($backup['sets']) . 'টি সেট।' . ($age !== null && $age > 7 ? ' ৭ দিনের বেশি পুরনো — cron চালু আছে কিনা দেখুন।' : ''),
            ];
        }

        // 5) File integrity baseline.
        $hash = portal_security_hash_check();
        if (!$hash['has_baseline']) {
            $rows[] = ['key' => 'file_hash', 'label' => 'ফাইল ইন্টিগ্রিটি বেসলাইন', 'state' => 'warn', 'detail' => 'এখনো বেসলাইন তৈরি হয়নি — নিচের বোতামে তৈরি করুন, তারপর থেকে অচেনা বদল ধরা পড়বে।'];
        } elseif ($hash['changed'] > 0 || $hash['missing'] > 0) {
            $rows[] = ['key' => 'file_hash', 'label' => 'ফাইল ইন্টিগ্রিটি বেসলাইন', 'state' => 'fail', 'detail' => 'বেসলাইনের পর ' . portal_bn_num($hash['changed']) . 'টি ফাইল বদলেছে, ' . portal_bn_num($hash['missing']) . 'টি পাওয়া যাচ্ছে না — নিচের তালিকা দেখুন। বদলটা নিজের ডিপ্লয় হলে বেসলাইন আবার সেভ করুন।'];
        } else {
            $rows[] = ['key' => 'file_hash', 'label' => 'ফাইল ইন্টিগ্রিটি বেসলাইন', 'state' => 'ok', 'detail' => 'সব গুরুত্বপূর্ণ ফাইল বেসলাইনের সঙ্গে মিলছে (' . portal_fmt_date($hash['saved_at']) . '-এর বেসলাইন)।'];
        }

        return $rows;
    }
}

if (!function_exists('portal_security_token_inventory')) {
    /**
     * Names + states only. Secret values are never read into output —
     * existence checks use is_file / settings keys, nothing more.
     * @return array<int,array{name:string,state:string,detail:string}>
     * state: ok | warn | fail | off
     */
    function portal_security_token_inventory(): array
    {
        $love = defined('REPDOC_LOVE') ? REPDOC_LOVE : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'love';
        $rows = [];

        $gscFile = $love . DIRECTORY_SEPARATOR . 'gsc-oauth.json';
        if (is_file($gscFile)) {
            $raw = @file_get_contents($gscFile);
            $json = is_string($raw) ? json_decode($raw, true) : null;
            $permanent = is_array($json) && trim((string) ($json['client_id'] ?? '')) !== '';
            $rows[] = ['name' => 'Google Search Console (OAuth)', 'state' => 'ok', 'detail' => $permanent ? 'স্থায়ী মোড — নিজস্ব OAuth ক্লায়েন্টসহ সংরক্ষিত (love/gsc-oauth.json)।' : 'অস্থায়ী মোড — শুধু refresh token আছে; স্থায়ী করতে client_id/secret যোগ করুন।'];
        } else {
            $rows[] = ['name' => 'Google Search Console (OAuth)', 'state' => 'off', 'detail' => 'সংযুক্ত নয় — love/gsc-oauth.json নেই।'];
        }

        $rows[] = portal_cf_configured()
            ? ['name' => 'Cloudflare API টোকেন (পোর্টাল)', 'state' => 'ok', 'detail' => 'portal_settings.json-এ সংরক্ষিত, শুধু repdoc.xyz জোনে সীমাবদ্ধ রাখুন।']
            : ['name' => 'Cloudflare API টোকেন (পোর্টাল)', 'state' => 'off', 'detail' => 'পোর্টালে বসানো হয়নি — love/portal_settings.json-এ টোকেন + zone_id দিন।'];

        $tsFile = $love . DIRECTORY_SEPARATOR . 'turnstile_settings.json';
        $rows[] = is_file($tsFile)
            ? ['name' => 'Turnstile কীসমূহ', 'state' => 'warn', 'detail' => 'সেটিংস ফাইল আছে — বর্তমানে সুপ্ত (ম্যাথ ক্যাপচা সক্রিয়), কীগুলো অক্ষত আছে।']
            : ['name' => 'Turnstile কীসমূহ', 'state' => 'off', 'detail' => 'সেটিংস ফাইল নেই (পরিবেশ-ভেরিয়েবল থেকেও আসতে পারে)।'];

        // Standing owner item: two older Cloudflare tokens were shared in
        // chat and still await revocation in the Cloudflare dashboard.
        $rows[] = ['name' => 'পুরনো Cloudflare টোকেন (চ্যাটে শেয়ার হওয়া) × ২', 'state' => 'fail', 'detail' => 'রিভোক এখনো বাকি — Cloudflare ড্যাশবোর্ড → API Tokens থেকে দুটোই রিভোক করুন। এটি পোর্টাল থেকে করা যায় না; রিভোক হলে এই সতর্কতা হাতে সরাতে হবে (src/portal/security.php)।'];

        return $rows;
    }
}
