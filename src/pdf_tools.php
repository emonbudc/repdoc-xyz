<?php
declare(strict_types=1);

/**
 * Repdoc — Pdf Tools: shared backend for the PDF converters.
 *
 * Two subscription-only converters live under tools/pdf-tools/:
 *   - voter-list  (NID voter list PDF  -> JSON)  key pdf_voter_list
 *   - birth-book  (birth register book PDF -> JSON)  key pdf_birth_book
 *
 * The converters are the owner's Python scripts. They run on the host's
 * /bin/python3 (3.6) with libraries pip-installed into a private folder
 * (love/pytools/pylibs) by admin/pdf-tools-setup.php. Uploads and outputs
 * stay under love/ (web access denied) and are deleted after download
 * or after one hour.
 */

function pdf_tools_defs(): array
{
    return [
        'voter-list' => [
            'key'    => 'pdf_voter_list',
            'script' => 'voterlist.py',
            'title'  => 'NID Voter List Converter',
            'title_bn' => 'ভোটার তালিকা কনভার্টার',
            'desc_bn'  => 'নির্বাচন কমিশনের ভোটার তালিকার PDF আপলোড করুন — নাম, পিতা-মাতা, ভোটার নম্বর, জন্ম তারিখ ও ঠিকানাসহ পুরো তালিকা JSON ফাইলে পেয়ে যাবেন।',
        ],
        'birth-book' => [
            'key'    => 'pdf_birth_book',
            'script' => 'birthlist.py',
            'title'  => 'Birth Certificate Book Converter',
            'title_bn' => 'জন্ম নিবন্ধন বই কনভার্টার',
            'desc_bn'  => 'BDRIS জন্ম নিবন্ধন বইয়ের PDF আপলোড করুন — প্রতিটি নিবন্ধনের নাম, জন্ম তারিখ, পিতা-মাতা, ঠিকানা ও নিবন্ধন নম্বর JSON ফাইলে পেয়ে যাবেন।',
        ],
    ];
}

function pdf_tools_root(): string
{
    return defined('REPDOC_ROOT') ? REPDOC_ROOT : dirname(__DIR__);
}

function pdf_tools_py_dir(): string
{
    return pdf_tools_root() . '/love/pytools';
}

function pdf_tools_libs_dir(): string
{
    return pdf_tools_py_dir() . '/pylibs';
}

function pdf_tools_jobs_dir(): string
{
    return pdf_tools_root() . '/love/uploads/pdf-tools';
}

function pdf_tools_max_bytes(): int
{
    return 50 * 1024 * 1024; // 50 MB plan cap
}

/**
 * Access gate for one converter. Login is enforced by the tool's
 * config.php before this runs. Returns [ok, reason, message]:
 * admins pass free; everyone else needs an ACTIVE subscription
 * (these two tools are subscription-only regardless of the global
 * subscription_only switch). A tool switched off in Admin -> Tools
 * refuses everyone, mirroring charge_tool().
 */
function pdf_tools_gate(string $slug): array
{
    $defs = pdf_tools_defs();
    if (!isset($defs[$slug])) {
        return ['ok' => false, 'reason' => 'unknown', 'message' => 'অজানা টুল।'];
    }
    $user = current_user();
    if ($user === null) {
        return ['ok' => false, 'reason' => 'auth', 'message' => 'লগইন প্রয়োজন।'];
    }
    $key = $defs[$slug]['key'];
    $row = tool_prices()[$key] ?? null;
    if ($row !== null && (int) $row['active'] !== 1) {
        return ['ok' => false, 'reason' => 'inactive', 'message' => 'এই টুলটি বর্তমানে বন্ধ আছে।'];
    }
    if (is_admin()) {
        return ['ok' => true, 'reason' => 'admin', 'message' => ''];
    }
    if (user_has_active_subscription((int) $user['id'])) {
        return ['ok' => true, 'reason' => 'subscription', 'message' => ''];
    }
    return ['ok' => false, 'reason' => 'subscription', 'message' => 'এই টুলটি ব্যবহার করতে সক্রিয় সাবস্ক্রিপশন প্রয়োজন।'];
}

function pdf_tools_ensure_table(): void
{
    $db = repdoc_db();
    if (!$db) return;
    try {
        // The live host runs MySQL, local dev SQLite — pick the id
        // column dialect the same way bootstrap.php does.
        $idCol = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql')
            ? 'INT AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $db->exec(
            'CREATE TABLE IF NOT EXISTS pdf_conversions (
                id ' . $idCol . ',
                user_id INTEGER NOT NULL,
                tool_key TEXT NOT NULL,
                filename TEXT NOT NULL,
                size_bytes INTEGER NOT NULL DEFAULT 0,
                pages INTEGER NOT NULL DEFAULT 0,
                records INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )'
        );
    } catch (Throwable $e) {}
}

function pdf_tools_history(int $userId, int $limit = 10): array
{
    pdf_tools_ensure_table();
    $db = repdoc_db();
    if (!$db) return [];
    try {
        $st = $db->prepare('SELECT tool_key, filename, size_bytes, pages, records, created_at FROM pdf_conversions WHERE user_id = ? ORDER BY id DESC LIMIT ?');
        $st->bindValue(1, $userId, PDO::PARAM_INT);
        $st->bindValue(2, max(1, min(50, $limit)), PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function pdf_tools_record_history(int $userId, string $toolKey, string $filename, int $size, int $pages, int $records): void
{
    pdf_tools_ensure_table();
    $db = repdoc_db();
    if (!$db) return;
    try {
        $db->prepare('INSERT INTO pdf_conversions (user_id, tool_key, filename, size_bytes, pages, records, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
           ->execute([$userId, $toolKey, $filename, $size, $pages, $records, date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {}
}

/** Delete job folders older than one hour (called on each convert). */
function pdf_tools_cleanup_old_jobs(): void
{
    $base = pdf_tools_jobs_dir();
    if (!is_dir($base)) return;
    $cutoff = time() - 3600;
    foreach (glob($base . '/*/*', GLOB_ONLYDIR) ?: [] as $jobDir) {
        if ((int) @filemtime($jobDir) < $cutoff) {
            pdf_tools_rrmdir($jobDir);
        }
    }
}

function pdf_tools_rrmdir(string $dir): void
{
    if (!is_dir($dir)) return;
    foreach (glob($dir . '/*') ?: [] as $f) {
        is_dir($f) ? pdf_tools_rrmdir($f) : @unlink($f);
    }
    @rmdir($dir);
}

function pdf_tools_job_dir(int $userId, string $jobId): ?string
{
    if (!preg_match('/^[a-f0-9]{16}$/', $jobId)) return null;
    $dir = pdf_tools_jobs_dir() . '/' . $userId . '/' . $jobId;
    return is_dir($dir) ? $dir : null;
}

/**
 * Stream a job's result JSON as a download and exit. Shared by
 * tools/pdf-tools/download.php and public/pdf-download.php.
 *
 * Two ways in:
 *  1. Logged-in owner with an active subscription (the normal flow).
 *  2. The job's one-time token (?t=...) — phone download managers often
 *     fetch the URL WITHOUT the browser's session cookie, so the cookie
 *     alone cannot be the only key.
 *
 * The job is NOT deleted on the first download: some downloaders retry
 * or re-request, and an instant delete turned those into 404s. The job
 * expires 10 minutes after its first download (the hourly cleanup
 * remains the outer bound).
 */
function pdf_tools_send_download(string $slug, string $jobId, string $token): void
{
    $defs = pdf_tools_defs();
    if (!isset($defs[$slug])) {
        http_response_code(404);
        exit('Not found');
    }

    $me = current_user();
    $dir = null;
    if ($me !== null) {
        $gate = pdf_tools_gate($slug);
        if ($gate['ok']) {
            $dir = pdf_tools_job_dir((int) $me['id'], $jobId);
        }
    }
    $jobMeta = null;
    if ($dir !== null) {
        $jobMeta = json_decode((string) @file_get_contents($dir . '/job.json'), true);
    }
    if ($dir === null && $token !== '') {
        $found = pdf_tools_find_job($jobId);
        if ($found !== null) {
            $meta = json_decode((string) @file_get_contents($found[1] . '/job.json'), true);
            if (is_array($meta) && !empty($meta['token']) && hash_equals((string) $meta['token'], $token)) {
                $dir = $found[1];
                $jobMeta = $meta;
            }
        }
    }

    $json = $dir !== null ? $dir . '/out/input.json' : null;
    if ($dir === null || $json === null || !is_file($json) || !is_array($jobMeta)) {
        http_response_code(404);
        exit('Not found');
    }

    // Grace window: expire 10 minutes after the first successful download.
    $firstAt = (int) ($jobMeta['downloaded_at'] ?? 0);
    if ($firstAt > 0 && time() - $firstAt > 600) {
        pdf_tools_rrmdir($dir);
        http_response_code(404);
        exit('Not found');
    }
    if ($firstAt === 0) {
        $jobMeta['downloaded_at'] = time();
        @file_put_contents($dir . '/job.json', json_encode($jobMeta, JSON_UNESCAPED_UNICODE));
    }

    $orig = (string) ($jobMeta['orig_name'] ?? 'converted.pdf');
    $downloadName = preg_replace('/\.pdf$/i', '', $orig) . '.json';
    // RFC 5987: ASCII fallback + UTF-8 filename* (a raw percent-encoded
    // filename= is non-standard and breaks some phone downloaders).
    $fallback = preg_replace('/[^\x20-\x7E]/', '_', $downloadName);
    $fallback = str_replace(['"', '\\'], '_', $fallback);
    $fallback = trim(preg_replace('/_{2,}/', '_', $fallback), '_');
    if ($fallback === '' || $fallback === '.json') $fallback = 'converted.json';

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($json);
    exit;
}

/** Locate a job folder by id alone (for token downloads). Returns [user_id, dir] or null. */
function pdf_tools_find_job(string $jobId): ?array
{
    if (!preg_match('/^[a-f0-9]{16}$/', $jobId)) return null;
    foreach (glob(pdf_tools_jobs_dir() . '/*', GLOB_ONLYDIR) ?: [] as $udir) {
        $dir = $udir . '/' . $jobId;
        if (is_dir($dir)) return [(int) basename($udir), $dir];
    }
    return null;
}

/**
 * Validate and store one uploaded PDF in a fresh private job folder.
 * Returns [ok, job_id, orig_name, size, error].
 */
function pdf_tools_store_upload(int $userId, array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'ফাইল আপলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।'];
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'ফাইলটি খালি।'];
    }
    if ($size > pdf_tools_max_bytes()) {
        return ['ok' => false, 'error' => 'ফাইল খুব বড় — সর্বোচ্চ ৫০ MB।'];
    }
    $orig = (string) ($file['name'] ?? 'file.pdf');
    if (!preg_match('/\.pdf$/i', $orig)) {
        return ['ok' => false, 'error' => 'শুধুমাত্র PDF ফাইল আপলোড করা যাবে।'];
    }
    $head = '';
    $fh = @fopen((string) $file['tmp_name'], 'rb');
    if ($fh) { $head = (string) fread($fh, 5); fclose($fh); }
    if ($head !== '%PDF-') {
        return ['ok' => false, 'error' => 'ফাইলটি আসল PDF নয়।'];
    }

    pdf_tools_cleanup_old_jobs();
    $jobId = bin2hex(random_bytes(8));
    $dir = pdf_tools_jobs_dir() . '/' . $userId . '/' . $jobId;
    if (!@mkdir($dir, 0770, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'সার্ভারে জায়গা তৈরি করা যায়নি।'];
    }
    if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/input.pdf')) {
        return ['ok' => false, 'error' => 'ফাইল সংরক্ষণ করা যায়নি।'];
    }
    file_put_contents($dir . '/job.json', json_encode([
        'orig_name' => $orig,
        'size' => $size,
        'created' => time(),
        // One-time download token: lets phone download managers that
        // don't carry the session cookie still fetch the result.
        'token' => bin2hex(random_bytes(16)),
    ], JSON_UNESCAPED_UNICODE));
    return ['ok' => true, 'job_id' => $jobId, 'orig_name' => $orig, 'size' => $size];
}

/**
 * Run one converter over a stored job. Returns
 * [ok, stats summary..., error]. The Python scripts write
 * <out>/input.json (+ _manifest.json) for input.pdf.
 */
function pdf_tools_convert(array $user, string $slug, string $jobId): array
{
    $defs = pdf_tools_defs();
    $def = $defs[$slug];
    $userId = (int) $user['id'];
    $dir = pdf_tools_job_dir($userId, $jobId);
    if ($dir === null || !is_file($dir . '/input.pdf')) {
        return ['ok' => false, 'error' => 'আপলোড করা ফাইল পাওয়া যায়নি। আবার আপলোড করুন।'];
    }
    $status = pdf_tools_status();
    $libReady = $slug === 'birth-book' ? $status['fitz_ok'] : $status['pypdf_ok'];
    if (!$status['python'] || !$libReady) {
        return ['ok' => false, 'error' => 'কনভার্টার এখনো প্রস্তুত নয় — Admin → Pdf Tools Setup থেকে সেটআপ চালান।'];
    }

    $outDir = $dir . '/out';
    @mkdir($outDir, 0770, true);
    $script = pdf_tools_py_dir() . '/' . $def['script'];
    $env = 'PYTHONPATH=' . escapeshellarg(pdf_tools_libs_dir() . ':' . pdf_tools_py_dir());
    $cmd = $env . ' timeout 110 python3 ' . escapeshellarg($script)
         . ' ' . escapeshellarg($dir . '/input.pdf')
         . ' -o ' . escapeshellarg($outDir) . ' 2>&1';
    $output = (string) shell_exec($cmd);
    $jsonPath = $outDir . '/input.json';
    if (!is_file($jsonPath)) {
        log_usage($userId, $def['key'], 'failed', 'convert-error');
        $tail = trim(mb_substr($output, -300));
        return ['ok' => false, 'error' => 'কনভার্সন ব্যর্থ হয়েছে। PDF ফাইলটি এই টুলের ফরম্যাটের কিনা যাচাই করুন।', 'debug' => $tail];
    }

    $data = json_decode((string) file_get_contents($jsonPath), true);
    $stats = is_array($data['stats'] ?? null) ? $data['stats'] : [];
    $meta  = is_array($data['meta'] ?? null) ? $data['meta'] : [];
    $pages = (int) ($data['pages'] ?? 0);
    $records = (int) ($stats['records'] ?? (is_array($data['records'] ?? null) ? count($data['records']) : 0));

    $jobMeta = json_decode((string) @file_get_contents($dir . '/job.json'), true);
    $orig = (string) ($jobMeta['orig_name'] ?? 'file.pdf');
    $size = (int) ($jobMeta['size'] ?? 0);

    pdf_tools_record_history($userId, $def['key'], $orig, $size, $pages, $records);
    log_usage($userId, $def['key'], 'ok', 'records:' . $records);

    return [
        'ok' => true,
        'job_id' => $jobId,
        'pages' => $pages,
        'records' => $records,
        'stats' => $stats,
        'meta' => $meta,
        'orig_name' => $orig,
        'token' => (string) ($jobMeta['token'] ?? ''),
    ];
}

/**
 * Environment status for the converters: python, libraries, limits.
 * Used by the admin setup page and as a readiness gate for converts.
 */
function pdf_tools_status(): array
{
    $libs = pdf_tools_libs_dir();
    $env = 'PYTHONPATH=' . escapeshellarg($libs . ':' . pdf_tools_py_dir());
    $py = trim((string) @shell_exec('python3 --version 2>&1'));
    $pypdf = trim((string) @shell_exec($env . ' python3 -c "import PyPDF2; print(PyPDF2.__version__)" 2>&1'));
    $miner = trim((string) @shell_exec($env . ' python3 -c "import fitz; print(getattr(fitz, \'VersionBind\', \'ok\'))" 2>&1'));
    $stateFile = pdf_tools_py_dir() . '/setup_state.json';
    $state = is_file($stateFile) ? json_decode((string) file_get_contents($stateFile), true) : null;

    $jobsOk = is_dir(pdf_tools_jobs_dir()) || @mkdir(pdf_tools_jobs_dir(), 0770, true);
    return [
        'python' => $py,
        'pypdf' => $pypdf,
        'fitz' => $miner,
        'pdfminer' => $miner,
        'pypdf_ok' => $pypdf !== '' && stripos($pypdf, 'error') === false && stripos($pypdf, 'Traceback') === false,
        'pdfminer_ok' => $miner !== '' && stripos($miner, 'error') === false && stripos($miner, 'Traceback') === false,
        'fitz_ok' => $miner !== '' && stripos($miner, 'error') === false && stripos($miner, 'Traceback') === false,
        'jobs_writable' => $jobsOk && is_writable(pdf_tools_jobs_dir()),
        'upload_max' => ini_get('upload_max_filesize'),
        'post_max' => ini_get('post_max_size'),
        'state' => is_array($state) ? $state : null,
        'ready' => $py !== '' && $pypdf !== '' && stripos($pypdf, 'Traceback') === false,
    ];
}

/**
 * One-time (re-runnable) library installation into love/pytools/pylibs.
 * Versions are pinned to the last Python 3.6-compatible releases.
 */
function pdf_tools_install(): array
{
    @set_time_limit(280);
    $libs = pdf_tools_libs_dir();
    if (!is_dir($libs)) @mkdir($libs, 0770, true);
    $cmd = 'python3 -m pip install --no-cache-dir --target ' . escapeshellarg($libs)
         . ' "PyPDF2==2.12.1" "PyMuPDF==1.18.19" 2>&1 | tail -5';
    $log = trim((string) shell_exec($cmd));
    $status = pdf_tools_status();
    file_put_contents(pdf_tools_py_dir() . '/setup_state.json', json_encode([
        'installed_at' => date('Y-m-d H:i:s'),
        'python' => $status['python'],
        'pypdf' => $status['pypdf_ok'] ? $status['pypdf'] : '',
        'fitz' => $status['fitz_ok'] ? $status['fitz'] : '',
        'log_tail' => mb_substr($log, -500),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    return ['log' => $log, 'status' => $status];
}
