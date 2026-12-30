<?php
declare(strict_types=1);

/**
 * Repdoc — central bootstrap.
 *
 * One include that every tool and page uses for:
 *   • session + authentication (replaces the old per-tool auth/*.php files)
 *   • database access — all databases live in /love/ (see love/.htaccess)
 *   • CSRF tokens and flash messages
 *   • the credit wallet: per-tool prices, charging, ledger, usage log
 *
 * Storage: SQLite in /love/ on a development machine, MySQL on the production host.
 * The 'auto' driver keeps ONE config working in both places — see
 * repdoc_uses_mysql() for the decision and love/ for the files.
 *
 * Design system: design-system/repdoc/MASTER.md
 */

if (!defined('REPDOC_ROOT')) {
    define('REPDOC_ROOT', dirname(__DIR__));
}
if (!defined('REPDOC_LOVE')) {
    define('REPDOC_LOVE', REPDOC_ROOT . DIRECTORY_SEPARATOR . 'love');
}

// Schema version gate: repdoc_db() runs repdoc_ensure_schema() (full
// CREATE TABLE IF NOT EXISTS + column-migration checks) only when the
// flag file in love/ does not carry this version, instead of on every
// request. IMPORTANT: bump this version whenever tables or columns are
// added to repdoc_ensure_schema(), or the new DDL will never run on a
// host whose flag file already matches.
if (!defined('REPDOC_SCHEMA_VERSION')) {
    define('REPDOC_SCHEMA_VERSION', '2026-12-29-1');
}

// ── Server-side config (hosting only, never committed) ─────────────
// love/hosting-config.php is generated at deploy time from GitHub Secrets
// (see .github/workflows/deploy.yml) and excluded from Git + FTP sync.
// It calls putenv()/$_SERVER for MYSQL_*, DB_DRIVER, and API keys.
// Local dev has no such file, so SQLite `auto` behavior is unchanged.
$__hostingConfig = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'hosting-config.php';
if (is_file($__hostingConfig)) {
    require_once $__hostingConfig;
}
unset($__hostingConfig);

/**
 * Environment read that survives hosts with putenv() disabled.
 * Checks real env, then $_SERVER / $_ENV (both set by hosting-config.php).
 */
if (!function_exists('repdoc_env')) {
    function repdoc_env(string $key, string $default = ''): string
    {
        $v = getenv($key);
        if (is_string($v) && $v !== '') return $v;
        if (isset($_SERVER[$key]) && (string) $_SERVER[$key] !== '') return (string) $_SERVER[$key];
        if (isset($_ENV[$key]) && (string) $_ENV[$key] !== '') return (string) $_ENV[$key];
        return $default;
    }
}

// ── Database configuration ───────────────────────────────────────
// 'auto'  → SQLite locally, MySQL on the production host  (recommended)
// 'sqlite'|'mysql' → force one driver when debugging.
// Secrets come from environment only — no hardcoded defaults.
// See .env.example. Local dev uses SQLite so empty MySQL values are safe.
if (!defined('DB_DRIVER'))  define('DB_DRIVER',  repdoc_env('DB_DRIVER', 'auto') ?: 'auto');
if (!defined('MYSQL_HOST')) define('MYSQL_HOST', repdoc_env('MYSQL_HOST'));
if (!defined('MYSQL_DB'))   define('MYSQL_DB',   repdoc_env('MYSQL_DB'));
if (!defined('MYSQL_USER')) define('MYSQL_USER', repdoc_env('MYSQL_USER'));
if (!defined('MYSQL_PASS')) define('MYSQL_PASS', repdoc_env('MYSQL_PASS'));
if (!defined('MYSQL_PORT')) define('MYSQL_PORT', repdoc_env('MYSQL_PORT', '3306') ?: '3306');

// All databases live in /love/.
if (!defined('CENTRAL_DB_PATH')) define('CENTRAL_DB_PATH', REPDOC_LOVE . DIRECTORY_SEPARATOR . 'repdoc.db');
if (!defined('RECORDS_DB_PATH')) define('RECORDS_DB_PATH', REPDOC_LOVE . DIRECTORY_SEPARATOR . 'birth_records.db');

// ── Small helpers ────────────────────────────────────────────────
if (!function_exists('e')) {
    /** HTML-escape for text + quoted attributes. Bengali-safe, no double-encode. */
    function e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }
}

/**
 * Per-request CSP nonce (for Report-Only monitoring and future nonce-based enforcement).
 * No 'unsafe-eval' is ever emitted. Call repdoc_csp_nonce() and add nonce="..." to a script
 * once it is externalized; inline scripts remain allowed by the enforced policy until migrated.
 */
if (!function_exists('repdoc_csp_nonce')) {
    function repdoc_csp_nonce(): string
    {
        if (empty($GLOBALS['repdoc_csp_nonce'])) {
            $GLOBALS['repdoc_csp_nonce'] = bin2hex(random_bytes(16));
        }
        return (string) $GLOBALS['repdoc_csp_nonce'];
    }
}

/**
 * Send baseline security headers (defense-in-depth; NOT a substitute for output encoding).
 * Scripts are nonce-trusted: repdoc_nonce_buffer() stamps every <script> tag with the
 * per-request nonce, so modern browsers ignore 'unsafe-inline' (kept as a legacy fallback).
 * Inline event handlers remain allowed via script-src-attr until they are externalized.
 * Call before any output on document/form routes.
 */
if (!function_exists('repdoc_security_headers')) {
    function repdoc_security_headers(): void
    {
        if (headers_sent() || PHP_SAPI === 'cli') return;
        static $sent = false;
        if ($sent) return;
        $sent = true;
        // Hide PHP version where feasible (see also expose_php=Off recommendation).
        if (function_exists('header_remove')) @header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        // HSTS baseline (the root .htaccess asks for includeSubDomains +
        // preload too, but .htaccess uploads are rejected by the host FTP,
        // so the header is also sent from PHP where it always applies).
        header('Strict-Transport-Security: max-age=31536000');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
        header('Cross-Origin-Resource-Policy: same-site');
        header('X-Permitted-Cross-Domain-Policies: none');
        // Script elements must carry the request nonce (injected by repdoc_nonce_buffer).
        // 'strict-dynamic' lets trusted ad/QR loaders inject scripts; host allowlists stay
        // as fallback for browsers without nonce support.
        $nonce = repdoc_csp_nonce();
        $csp = "default-src 'self'; "
            . "script-src 'nonce-" . $nonce . "' 'strict-dynamic' 'unsafe-inline' https://cdnjs.cloudflare.com https://challenges.cloudflare.com https://connect.facebook.net https://bicea.org https://*.bicea.org; "
            . "script-src-attr 'unsafe-inline'; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.maateen.me https://sonnetdp.github.io; "
            . "font-src 'self' data: https://fonts.gstatic.com https://fonts.maateen.me; "
            . "img-src 'self' data: blob: https:; "
            . "connect-src 'self' https://challenges.cloudflare.com https://connect.facebook.net https://www.facebook.com https://bicea.org https://*.bicea.org; "
            . "frame-src 'self' https://challenges.cloudflare.com https://www.facebook.com https://bicea.org https://*.bicea.org; "
            . "object-src 'none'; base-uri 'self'; form-action 'self'; "
            . "frame-ancestors 'self'";
        header('Content-Security-Policy: ' . $csp);
    }
}

/**
 * True for endpoints that stream files/binaries; those must not be buffered.
 * Keeps downloads byte-identical and avoids holding large files in memory.
 */
if (!function_exists('repdoc_is_streaming_request')) {
    function repdoc_is_streaming_request(): bool
    {
        $script = strtolower((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script === '') return false;
        $base = basename($script);
        foreach (['download.php', 'file.php', 'photo.php', 'entrepreneur-doc.php', 'qrvect.php'] as $name) {
            if ($base === $name) return true;
        }
        return str_contains($script, '/api/');
    }
}

/**
 * Output-buffer filter: add the CSP nonce to <script> tags in HTML responses.
 * Non-HTML content types pass through untouched.
 */
if (!function_exists('repdoc_nonce_buffer')) {
    function repdoc_nonce_buffer(string $buffer): string
    {
        if ($buffer === '') return $buffer;
        $type = '';
        foreach (headers_list() as $h) {
            if (stripos($h, 'content-type:') === 0) {
                $type = strtolower($h);
                break;
            }
        }
        if ($type !== '' && !str_contains($type, 'text/html') && !str_contains($type, 'application/xhtml')) {
            return $buffer;
        }
        $nonce = repdoc_csp_nonce();
        return (string) preg_replace_callback(
            '/<script\b(?![^>]*\bnonce=)([^>]*)>/i',
            static fn(array $m): string => '<script' . $m[1] . ' nonce="' . $nonce . '">',
            $buffer
        );
    }
}

repdoc_security_headers();
if (PHP_SAPI !== 'cli' && !headers_sent() && empty($GLOBALS['repdoc_nonce_buffer_started']) && !repdoc_is_streaming_request()) {
    $GLOBALS['repdoc_nonce_buffer_started'] = true;
    ob_start('repdoc_nonce_buffer');
}

/**
 * Validate an image upload without trusting client-supplied MIME/filename.
 * Returns sanitized safe filename (uniqid + whitelisted ext) or '' when invalid.
 * Checks: upload error, size, whitelisted extension, finfo MIME, getimagesize.
 * Storage dir is created 0755; caller must move_uploaded_file() to dir . $safeName.
 */
if (!function_exists('repdoc_validate_image_upload')) {
    function repdoc_validate_image_upload(array $file, int $maxBytes = 2097152): string
    {
        if (($file['error'] ?? 1) !== 0) return '';
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) return '';
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            // CLI/test harness may pass a plain file path; allow it for validation only.
            if (!is_file($tmp)) return '';
        }
        $ext = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext === 'jpg') $ext = 'jpeg';
        if (!in_array($ext, ['jpeg', 'png'], true)) return '';
        // Server-side MIME check (never trust $_FILES['type']).
        $mime = '';
        try {
            if (class_exists('finfo')) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string) $finfo->file($tmp);
            }
        } catch (Throwable $e) {}
        if ($mime !== '' && !in_array($mime, ['image/jpeg', 'image/png'], true)) return '';
        // Ensure it is a real image (blocks polyglot PHP-in-image without GD re-encode).
        $info = @getimagesize($tmp);
        if ($info === false) return '';
        if (!in_array($info[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) return '';
        // Pixel-dimension cap (DEC-011): a tiny file can still declare
        // huge dimensions and exhaust memory when GD decodes it.
        $w = (int) ($info[0] ?? 0); $h = (int) ($info[1] ?? 0);
        if ($w <= 0 || $h <= 0 || $w > 12000 || $h > 12000 || $w * $h > 60000000) return '';
        $safeExt = ($info[2] === IMAGETYPE_PNG) ? 'png' : 'jpg';
        return uniqid('img_', true) . '.' . $safeExt;
    }
}

/** Entrepreneur identity kinds: key => Bengali label. */
function entrepreneur_identity_types(): array
{
    return [
        'office_staff' => 'অফিস স্টাফ',
        'shop_owner'   => 'দোকান মালিক',
    ];
}

/** Normalise the identity fields posted by the application / admin forms. */
function entrepreneur_identity_clean(array $post): array
{
    $type = (string) ($post['identity_type'] ?? '');
    if (!isset(entrepreneur_identity_types()[$type])) $type = '';
    return [
        'identity_type'  => $type,
        'org_name'       => trim((string) ($post['org_name'] ?? '')),
        'applicant_role' => $type === 'office_staff' ? trim((string) ($post['applicant_role'] ?? '')) : '',
        'id_address'     => trim((string) ($post['id_address'] ?? '')),
    ];
}

/** First validation error for the identity block, or '' when valid. */
function entrepreneur_identity_error(array $identity): string
{
    if ($identity['identity_type'] === '') return 'আইডেন্টিটির ধরন বেছে নিন।';
    if ($identity['org_name'] === '') {
        return $identity['identity_type'] === 'office_staff' ? 'অফিসের নাম দিন।' : 'দোকানের নাম দিন।';
    }
    if ($identity['identity_type'] === 'office_staff' && $identity['applicant_role'] === '') {
        return 'আপনার পদ/রোল লিখুন।';
    }
    if ($identity['id_address'] === '') return 'ঠিকানা লিখুন।';
    return '';
}

/** Store the office ID / trade licence in the private uploads tree. */
function entrepreneur_store_identity_doc(array $file, int $appId): array
{
    $name = repdoc_validate_image_upload($file, 2 * 1024 * 1024);
    if ($name === '') {
        return ['ok' => false, 'path' => '', 'message' => 'আইডি কার্ড / ট্রেড লাইসেন্সের ছবি JPG বা PNG হতে হবে (সর্বোচ্চ ২ MB)।'];
    }
    $rel = 'love/uploads/entrepreneur/' . $appId;
    $dir = REPDOC_ROOT . '/' . $rel;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'path' => '', 'message' => 'আপলোড ফোল্ডার তৈরি হয়নি।'];
    }
    if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $dir . '/' . $name)) {
        return ['ok' => false, 'path' => '', 'message' => 'ছবি সংরক্ষণ হয়নি — আবার চেষ্টা করুন।'];
    }
    return ['ok' => true, 'path' => $rel . '/' . $name, 'message' => ''];
}

/** Delete a previously stored identity document (rollbacks / replacements). */
function entrepreneur_remove_identity_doc(string $path): void
{
    $full = entrepreneur_identity_doc_full_path($path);
    if ($full !== '' && is_file($full)) @unlink($full);
}

/** Absolute path of a stored identity document, or '' when outside the allowed tree. */
function entrepreneur_identity_doc_full_path(string $path): string
{
    if ($path === '') return '';
    $root = realpath(REPDOC_ROOT . '/love/uploads/entrepreneur');
    if ($root === false) return '';
    $full = realpath(REPDOC_ROOT . '/' . ltrim($path, '/'));
    if ($full === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR) || !is_file($full)) return '';
    return $full;
}

/* ---------- Private generator uploads (love/uploads/genaretor/) ---------- */

if (!function_exists('repdoc_generator_upload_dir')) {
    /** Private per-tool upload directory under love/ (created on demand). */
    function repdoc_generator_upload_dir(string $tool): string
    {
        $tool = preg_replace('/[^a-z0-9_-]/', '', strtolower($tool)) ?: 'misc';
        $dir = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'genaretor' . DIRECTORY_SEPARATOR . $tool;
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir;
    }
}

if (!function_exists('repdoc_generator_upload_rel')) {
    /** Root-relative love/ path for a generator upload (what document_logs stores). */
    function repdoc_generator_upload_rel(string $tool, string $name): string
    {
        $tool = preg_replace('/[^a-z0-9_-]/', '', strtolower($tool)) ?: 'misc';
        return 'love/uploads/genaretor/' . $tool . '/' . $name;
    }
}

if (!function_exists('repdoc_private_image_data_uri')) {
    /**
     * Data-URI for an image stored under love/ (root-relative path), or ''
     * when the path is not a love/ image or the file is gone. Lets private
     * uploads render inside a page without any web-accessible URL.
     */
    function repdoc_private_image_data_uri(string $path): string
    {
        if ($path === '' || !str_starts_with($path, 'love/')) return '';
        $root = realpath(REPDOC_LOVE);
        $full = realpath(REPDOC_ROOT . '/' . ltrim($path, '/'));
        if ($root === false || $full === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR) || !is_file($full)) return '';
        $mime = '';
        try {
            if (class_exists('finfo')) {
                $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($full);
            }
        } catch (Throwable $e) {}
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) return '';
        $bytes = @file_get_contents($full);
        if ($bytes === false || $bytes === '') return '';
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}

/* ---------- Profile photos (users.photo) ---------- */

/** Full user row by id, or null. */
if (!function_exists('repdoc_user_by_id')) {
    function repdoc_user_by_id(int $userId): ?array
    {
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT * FROM users WHERE id = ?');
            $st->execute([$userId]);
            $row = $st->fetch();
            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

/** Stored profile-photo path (relative to the project root) for a user, or ''. */
if (!function_exists('repdoc_user_photo_path')) {
    function repdoc_user_photo_path(int $userId): string
    {
        static $cache = [];
        if (isset($cache[$userId])) return $cache[$userId];
        $row = repdoc_user_by_id($userId);
        $cache[$userId] = $row ? trim((string) ($row['photo'] ?? '')) : '';
        return $cache[$userId];
    }
}

/** URL that serves the user's own profile photo, or '' when none is set. */
if (!function_exists('repdoc_profile_photo_url')) {
    function repdoc_profile_photo_url(int $userId): string
    {
        $path = repdoc_user_photo_path($userId);
        if ($path === '') return '';
        return repdoc_url('public/profile-photo.php') . '?v=' . substr(md5($path), 0, 10);
    }
}

/** Absolute path of a stored profile photo, or '' when outside the allowed tree. */
if (!function_exists('repdoc_profile_photo_full_path')) {
    function repdoc_profile_photo_full_path(string $path, int $userId): string
    {
        if ($path === '' || $userId <= 0) return '';
        $root = realpath(REPDOC_ROOT . '/love/uploads/profile/' . $userId);
        if ($root === false) return '';
        $full = realpath(REPDOC_ROOT . '/' . ltrim($path, '/'));
        if ($full === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR) || !is_file($full)) return '';
        return $full;
    }
}

/** Store a new profile photo (JPG/PNG, max 2 MB) in the private uploads tree. */
if (!function_exists('repdoc_store_profile_photo')) {
    function repdoc_store_profile_photo(array $file, int $userId): array
    {
        $name = repdoc_validate_image_upload($file, 2 * 1024 * 1024);
        if ($name === '') {
            return ['ok' => false, 'path' => '', 'message' => 'প্রোফাইল ছবি JPG বা PNG হতে হবে (সর্বোচ্চ ২ MB)।'];
        }
        $rel = 'love/uploads/profile/' . $userId;
        $dir = REPDOC_ROOT . '/' . $rel;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['ok' => false, 'path' => '', 'message' => 'আপলোড ফোল্ডার তৈরি হয়নি।'];
        }
        if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $dir . '/' . $name)) {
            return ['ok' => false, 'path' => '', 'message' => 'ছবি সংরক্ষণ হয়নি — আবার চেষ্টা করুন।'];
        }
        return ['ok' => true, 'path' => $rel . '/' . $name, 'message' => ''];
    }
}

/** Delete a stored profile photo file (after a replacement or removal). */
if (!function_exists('repdoc_remove_profile_photo')) {
    function repdoc_remove_profile_photo(string $path, int $userId): void
    {
        $full = repdoc_profile_photo_full_path($path, $userId);
        if ($full !== '' && is_file($full)) @unlink($full);
    }
}

/** True on a development machine: CLI, localhost/127.0.0.1/[::1], *.local, *.test. */
function repdoc_is_local_request(): bool
{
    if (PHP_SAPI === 'cli') return true;

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    if ($host === '') return false;

    if (preg_match('/^\[(.+)\](?::\d+)?$/', $host, $m)) {
        $host = $m[1];
    } else {
        $host = (string) preg_replace('/:\d+$/', '', $host);
    }
    $host = trim($host, '[]');

    if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) return true;
    return str_ends_with($host, '.local') || str_ends_with($host, '.test');
}

/** True when MySQL should be used instead of the local SQLite files. */
function repdoc_uses_mysql(): bool
{
    $driver = strtolower((string) DB_DRIVER);
    if ($driver === 'mysql')  return true;
    if ($driver === 'sqlite') return false;

    // 'auto' — decide per request.
    if (is_file(CENTRAL_DB_PATH)) return false;   // local files exist → local
    if (repdoc_is_local_request()) return false;  // never dial the host from a dev box
    return true;                                   // production host: use MySQL
}

/** Web path of the project root relative to the document root ('' when at the root). */
function repdoc_base_url(): string
{
    static $base = null;
    if ($base !== null) return $base;

    // Manual override (set on setup.php, stored in love/hosting-config.php).
    $override = repdoc_env('REPDOC_BASE_URL');
    if (!is_string($override) || $override === '') {
        $override = defined('REPDOC_BASE_URL') ? (string) REPDOC_BASE_URL : '';
    }
    if ($override !== '') {
        $override = trim($override);
        if (preg_match('#^https?://#i', $override)) {
            $urlPath  = parse_url($override, PHP_URL_PATH);
            $override = is_string($urlPath) ? $urlPath : '';
        }
        $override = trim($override, '/');
        $base     = $override === '' ? '' : '/' . $override;
        return $base;
    }

    $docRoot = str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root    = str_replace('\\', '/', REPDOC_ROOT);
    if ($docRoot !== '' && str_starts_with($root, $docRoot)) {
        $base = rtrim(substr($root, strlen($docRoot)), '/');
    } else {
        $base = '';
    }
    return $base;
}

/** Absolute site path for a project-relative path, e.g. repdoc_url('public/login/'). */
function repdoc_url(string $path = ''): string
{
    return repdoc_base_url() . '/' . ltrim($path, '/');
}

/**
 * Turn a `?next=` value into a safe, same-site URL (blocks open redirects).
 * `next` is stored project-relative, e.g. /genaretor/birth/search/index.php.
 */
function repdoc_safe_next(?string $next): string
{
    $next = (string) $next;
    // Absolute https URLs are allowed ONLY on our own domains (apex or a
    // subdomain, e.g. returning to tools.repdoc.xyz after the single apex
    // login). Anything else absolute stays rejected below.
    if (preg_match('#^https://#i', $next) && !preg_match('/[\x00-\x1F\x7F\\\\]/', $next)) {
        $absHost = strtolower((string) parse_url($next, PHP_URL_HOST));
        if ($absHost === 'repdoc.xyz' || str_ends_with($absHost, '.repdoc.xyz')) {
            return $next;
        }
    }
    // Only project-relative paths are allowed. Reject absolute URLs,
    // protocol-relative URLs (//host), backslash tricks (/\host), CR/LF and
    // other control characters (header/response splitting).
    if ($next === '' || $next[0] !== '/') return repdoc_url('/');
    if (preg_match('/[\x00-\x1F\x7F\\\\]/', $next)) return repdoc_url('/');
    if (str_starts_with($next, '//')) return repdoc_url('/');
    $host = parse_url($next, PHP_URL_HOST);
    $scheme = parse_url($next, PHP_URL_SCHEME);
    if ($host !== null || $scheme !== null) return repdoc_url('/');
    return repdoc_base_url() . $next;
}

/**
 * Default landing page by role: admins → admin panel, approved UDC
 * entrepreneurs → UDC panel, everyone else → homepage.
 */
function repdoc_panel_home(): string
{
    if (is_admin()) return repdoc_url('admin/');
    if (is_udc()) return repdoc_url('Entrepreneur/panel/');
    return repdoc_url('/');
}

/** Send a redirect and stop. */
function redirect(string $url): never
{
    if (!headers_sent()) {
        header('Location: ' . $url);
    }
    exit;
}

// ── Session ──────────────────────────────────────────────────────
if (!function_exists('repdoc_session_cookie_domain')) {
    function repdoc_session_cookie_domain(): string
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = (string) preg_replace('/:\d+$/', '', $host);
        if ($host === 'repdoc.xyz' || str_ends_with($host, '.repdoc.xyz')) {
            return '.repdoc.xyz';
        }
        return '';
    }
}

if (!function_exists('repdoc_session')) {
    function repdoc_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        @ini_set('session.cookie_secure', $https ? '1' : '0');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.sid_length', '48');
        @ini_set('session.sid_bits_per_character', '6');
        // Apex and subdomains (tools, portal) must read the SAME session
        // store — see src/session_store.php. Standalone session starters
        // (public/captcha.php) pin the same store via that file; if any of
        // them is missed, its requests mint a rival session and overwrite
        // the shared cookie (the 2026-12-06 CSRF-mismatch bug).
        require_once __DIR__ . '/session_store.php';
        repdoc_session_store_init();
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => repdoc_session_cookie_domain(),
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => $https,
            ]);
            session_name('repdoc_sid');
        }
        @session_start();
    }
}
// A page may opt out of the automatic session start by defining
// REPDOC_NO_AUTO_SESSION before including this file. Public pages do
// this only when the request carries no session cookie (guest
// homepage, blog list/post, Pdf Tools hub, About, Subscribe), so
// Cloudflare can edge-cache the guest response: with
// no session_start() there is no Set-Cookie and no no-store cache
// limiter. Anything that truly needs a session (captcha verify, login)
// starts it explicitly itself, as it already does.
if (!defined('REPDOC_NO_AUTO_SESSION') || !REPDOC_NO_AUTO_SESSION) {
    repdoc_session();
}

// ── BDRIS Tools canonical host ────────────────────────────────────
// Owner rule (2026-12-11): BDRIS Tools runs ONLY on
// tools.repdoc.xyz/tools/bdris-tools/. The root .htaccess already
// bounces /tools/* and /genaretor/* to the subdomain, but the
// tools/bdris-tools/.htaccess RewriteEngine stops parent rules from
// applying under that directory, and .htaccess uploads are rejected
// by the host FTP — so the apex bounce lives here in PHP, where
// every BDRIS page/endpoint (guard, relay, copy, merge) loads it.
// GET/HEAD get a permanent 301; POST/Ajax get 308 so the method and
// body survive (an in-flight submit or relay upload never turns
// into a GET). Static assets do not load PHP and stay reachable on
// the apex, but no page links to them from there any more.
if (PHP_SAPI !== 'cli') {
    $btHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $btHost = (string) preg_replace('/:\d+$/', '', $btHost);
    $btUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $btPath = (string) (parse_url($btUri, PHP_URL_PATH) ?: '');
    if (($btHost === 'repdoc.xyz' || $btHost === 'www.repdoc.xyz')
        && ($btPath === '/tools/bdris-tools' || str_starts_with($btPath, '/tools/bdris-tools/'))) {
        $btMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!headers_sent()) {
            header('Location: https://tools.repdoc.xyz' . $btUri, true, ($btMethod === 'GET' || $btMethod === 'HEAD') ? 301 : 308);
        }
        exit;
    }
}

// ── Single login page ─────────────────────────────────────────────
// There is exactly ONE login/register/logout surface: the apex
// (repdoc.xyz/public/...). The tools subdomain serves the same tree, so
// its copies are bounced to the apex here — the subdomain gate loads this
// bootstrap before its own path checks, which makes this the one place
// that reliably covers every tools-host auth URL. A path-only ?next= is
// rewritten to the absolute tools URL so the user lands back on the
// subdomain after logging in (repdoc_safe_next allows own-domain URLs).
if (PHP_SAPI !== 'cli') {
    $repdocHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $repdocHost = (string) preg_replace('/:\d+$/', '', $repdocHost);
    $repdocPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
    if ($repdocHost === 'tools.repdoc.xyz'
        && (preg_match('#^/public/(?:login|register)(?:/|$)#', $repdocPath)
            || $repdocPath === '/public/logout.php')) {
        $repdocQuery = [];
        parse_str((string) ($_SERVER['QUERY_STRING'] ?? ''), $repdocQuery);
        if (isset($repdocQuery['next']) && is_string($repdocQuery['next'])
            && str_starts_with($repdocQuery['next'], '/')
            && !str_starts_with($repdocQuery['next'], '//')) {
            $repdocQuery['next'] = 'https://tools.repdoc.xyz' . $repdocQuery['next'];
        }
        $repdocQs = http_build_query($repdocQuery);
        redirect('https://repdoc.xyz' . $repdocPath . ($repdocQs !== '' ? '?' . $repdocQs : ''));
    }
}

// ── Device binding + idle session policy ─────────────────────────
// One account = one bound device, and a session dies after 1 hour of
// inactivity (the clock resets on every request — never from login).
// See src/device_auth.php and repdoc-session-device-plan-2026-12-10.md.
require_once __DIR__ . '/device_auth.php';
repdoc_device_enforce_request();

// ── Two-factor authentication (Google Authenticator / TOTP) ──────
// OPTIONAL per account (owner decision 2026-12-10, superseding the
// mandatory design): 2FA is never asked on the bound device; it only
// serves as an alternative verification on a NEW device, for accounts
// that chose to enroll from the self-service page (public/2fa/).
// There is deliberately no per-request enrollment guard here.
require_once __DIR__ . '/totp.php';

// Count public page views for the homepage counter. No-op for CLI, admin
// panels, bots and non-GET requests (see repdoc_track_view()).
repdoc_track_view();

// ── Database connections ─────────────────────────────────────────
/** Shared PDO options for every connection. */
function repdoc_pdo_options(): array
{
    return [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
}

/** MySQL connection (one per request, shared by central + records). */
function repdoc_mysql_pdo(): ?PDO
{
    static $pdo = null;
    static $failed = false;
    if ($pdo instanceof PDO) return $pdo;
    if ($failed) return null;

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', MYSQL_HOST, MYSQL_PORT, MYSQL_DB);
    try {
        $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASS, repdoc_pdo_options());
    } catch (Throwable $e) {
        $failed = true;
        return null;
    }
    return $pdo;
}

/**
 * Open a SQLite file, read-write with a read-only fallback (shared-host safe).
 * $create = true lets PDO create an empty database (used for love/repdoc.db).
 */
function repdoc_sqlite_pdo(string $path, bool $create = false): ?PDO
{
    if (!is_file($path)) {
        if (!$create) return null;
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return null;
        if (!is_writable($dir)) return null;
    }

    $dir = dirname($path);
    if (is_dir($dir) && !is_writable($dir)) @chmod($dir, 0755);
    if (is_file($path) && !is_writable($path)) @chmod($path, 0644);

    try {
        $pdo = new PDO('sqlite:' . $path, null, null, repdoc_pdo_options());
        foreach (['PRAGMA journal_mode=DELETE', 'PRAGMA synchronous=NORMAL', 'PRAGMA busy_timeout=5000'] as $pragma) {
            try { $pdo->exec($pragma); } catch (Throwable $e) {}
        }
        return $pdo;
    } catch (Throwable $e) {
        try {
            return new PDO('sqlite:' . $path . '?mode=ro', null, null, repdoc_pdo_options());
        } catch (Throwable $e2) {
            return null;
        }
    }
}

/**
 * Central database (users, wallet, prices, ledger, usage).
 * Returns null when it is not reachable so pages can degrade instead of 500-ing.
 */
function repdoc_db(): ?PDO
{
    static $pdo = null;
    static $resolved = false;
    if ($resolved) return $pdo;
    $resolved = true;

    $pdo = repdoc_uses_mysql() ? repdoc_mysql_pdo() : repdoc_sqlite_pdo(CENTRAL_DB_PATH, true);
    if ($pdo instanceof PDO) {
        // Skip the DDL checks when the schema flag already matches the
        // current version (see REPDOC_SCHEMA_VERSION). Fail-open: any
        // flag read/write problem simply runs ensure as before.
        $schemaFlag = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'schema_version.txt';
        $schemaCurrent = is_file($schemaFlag)
            && trim((string) @file_get_contents($schemaFlag)) === REPDOC_SCHEMA_VERSION;
        if (!$schemaCurrent) {
            try {
                repdoc_ensure_schema($pdo);
                @file_put_contents($schemaFlag, REPDOC_SCHEMA_VERSION . "\n", LOCK_EX);
            } catch (Throwable $e) {
                // Leave the connection; callers surface their own errors.
            }
        }
    }
    return $pdo;
}

/** Records database (the indexed birth records). On MySQL it is the same connection. */
function repdoc_records_db(): ?PDO
{
    static $pdo = null;
    static $resolved = false;
    if ($resolved) return $pdo;
    $resolved = true;

    $pdo = repdoc_uses_mysql() ? repdoc_mysql_pdo() : repdoc_sqlite_pdo(RECORDS_DB_PATH);
    return $pdo;
}

/** Create the central tables when missing (idempotent, cheap). */
function repdoc_ensure_schema(PDO $db): void
{
    static $done = false;
    if ($done) return;

    $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
    $id    = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $text  = $mysql ? 'VARCHAR(255)' : 'TEXT';
    $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $longtext = $mysql ? 'MEDIUMTEXT' : 'TEXT';

    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id $id,
        fullname $text NOT NULL,
        email $text NOT NULL UNIQUE,
        phone $text DEFAULT '',
        password $text NOT NULL,
        role VARCHAR(32) NOT NULL DEFAULT 'user',
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        balance INT NOT NULL DEFAULT 0,
        note TEXT,
        photo $text NOT NULL DEFAULT '',
        google_sub VARCHAR(64) NULL,
        last_login_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS user_settings (
        user_id INT NOT NULL,
        setting_key VARCHAR(64) NOT NULL,
        setting_value TEXT,
        updated_at DATETIME NULL,
        PRIMARY KEY (user_id, setting_key)
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS tools (
        tool_key $text PRIMARY KEY,
        name $text NOT NULL,
        price INT NOT NULL DEFAULT 0,
        active INT NOT NULL DEFAULT 1,
        updated_at DATETIME NULL
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS transactions (
        id $id,
        user_id INT NOT NULL,
        delta INT NOT NULL,
        balance_after INT NOT NULL,
        tool_key $text DEFAULT '',
        reason $text DEFAULT '',
        ref $text DEFAULT '',
        actor_id INT NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    // Subscriptions (src/subscription.php): manual-bKash purchase
    // requests awaiting admin approval, and the append-only grant
    // ledger — current expiry is MAX(expires_at) over a user's grants.
    $db->exec("CREATE TABLE IF NOT EXISTS subscription_requests (
        id $id,
        user_id INT NOT NULL,
        plan_key VARCHAR(32) NOT NULL DEFAULT '',
        months INT NOT NULL DEFAULT 0,
        price INT NOT NULL DEFAULT 0,
        trx_id VARCHAR(64) NOT NULL DEFAULT '',
        sender_phone VARCHAR(32) NOT NULL DEFAULT '',
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        decided_at DATETIME NULL,
        decided_by INT NOT NULL DEFAULT 0,
        payment_method VARCHAR(16) NOT NULL DEFAULT 'bkash',
        smpg_payment_id VARCHAR(64) NOT NULL DEFAULT '',
        received_amount INT NOT NULL DEFAULT 0,
        granted_days INT NOT NULL DEFAULT 0,
        trx_active_key VARCHAR(64) NULL
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS subscription_grants (
        id $id,
        user_id INT NOT NULL,
        months INT NOT NULL DEFAULT 0,
        days INT NOT NULL DEFAULT 0,
        price INT NOT NULL DEFAULT 0,
        source VARCHAR(32) NOT NULL DEFAULT 'purchase',
        ref VARCHAR(64) NOT NULL DEFAULT '',
        starts_at DATETIME NOT NULL,
        expires_at DATETIME NOT NULL,
        created_by INT NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS usage_log (
        id $id,
        user_id INT NOT NULL,
        tool_key $text NOT NULL,
        status VARCHAR(32) NOT NULL,
        detail TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS entrepreneur_apps (
        id $id,
        fullname $text NOT NULL,
        mobile $text NOT NULL,
        email $text DEFAULT '',
        union_parishad $text NOT NULL,
        upazila $text NOT NULL,
        district $text NOT NULL,
        message TEXT,
        status VARCHAR(32) NOT NULL DEFAULT 'pending',
        identity_type VARCHAR(16) NOT NULL DEFAULT '',
        org_name VARCHAR(190) NOT NULL DEFAULT '',
        applicant_role VARCHAR(100) NOT NULL DEFAULT '',
        id_address TEXT,
        id_doc_path VARCHAR(255) NOT NULL DEFAULT '',
        history_limit INT NOT NULL DEFAULT 5,
        email_verified_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS document_logs (
        id $id,
        user_id INT NOT NULL,
        tool_key $text NOT NULL,
        ref $text DEFAULT '',
        dob $text DEFAULT '',
        photo $text DEFAULT '',
        signature $text DEFAULT '',
        data TEXT,
        cert_no $text DEFAULT '',
        status VARCHAR(32) NOT NULL DEFAULT 'valid',
        office TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    // Per-file descriptions for the public file showcase (admin/files.php).
    // Keyed by format folder + filename; edited from the admin panel.
    $db->exec("CREATE TABLE IF NOT EXISTS file_descriptions (
        file_type VARCHAR(32) NOT NULL,
        file_name VARCHAR(150) NOT NULL,
        description TEXT,
        updated_at DATETIME NULL,
        PRIMARY KEY (file_type, file_name)
    )$suffix");

    // UDC office profile: chairman/pouro admin + office identity per operator.
    $db->exec("CREATE TABLE IF NOT EXISTS office_profiles (
        user_id INT PRIMARY KEY,
        office_type VARCHAR(32) NOT NULL DEFAULT 'union',
        office_name $text NOT NULL DEFAULT '',
        office_name_en $text NOT NULL DEFAULT '',
        chairman_name $text NOT NULL DEFAULT '',
        chairman_name_en $text NOT NULL DEFAULT '',
        upazila $text DEFAULT '',
        upazila_en $text DEFAULT '',
        district $text DEFAULT '',
        district_en $text DEFAULT '',
        union_code VARCHAR(7) NOT NULL DEFAULT '',
        postcode VARCHAR(16) DEFAULT '',
        phone VARCHAR(32) DEFAULT '',
        email VARCHAR(190) DEFAULT '',
        website VARCHAR(190) DEFAULT '',
        logo_path $text DEFAULT '',
        stamp_path $text DEFAULT '',
        updated_at DATETIME NULL
    )$suffix");

    // Atomic certificate-number allocation (YY + union_code + 8-digit sequence).
    $db->exec("CREATE TABLE IF NOT EXISTS number_sequences (
        prefix VARCHAR(16) NOT NULL PRIMARY KEY,
        last_value INT NOT NULL DEFAULT 0
    )$suffix");

    // Server-side rate limiting (login, verify, public application).
    $db->exec("CREATE TABLE IF NOT EXISTS rate_limits (
        bucket VARCHAR(64) NOT NULL,
        subject CHAR(64) NOT NULL,
        hits INT NOT NULL DEFAULT 0,
        window_start BIGINT NOT NULL,
        PRIMARY KEY (bucket, subject)
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id $id,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        ip VARCHAR(64) DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS mail_log (
        id $id,
        user_id INT NOT NULL DEFAULT 0,
        to_email VARCHAR(190) NOT NULL,
        subject VARCHAR(255) NOT NULL DEFAULT '',
        status VARCHAR(16) NOT NULL DEFAULT 'sent',
        error VARCHAR(255) DEFAULT '',
        body_html $longtext,
        ip VARCHAR(64) DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS login_otps (
        id $id,
        user_id INT NOT NULL,
        code_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        used_at DATETIME NULL,
        ip VARCHAR(64) DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    // Device binding + new-device approval requests (src/device_auth.php):
    // one bound device per account; the only recovery from a lost device
    // is an admin device reset.
    $db->exec("CREATE TABLE IF NOT EXISTS user_devices (
        user_id INT NOT NULL PRIMARY KEY,
        token_hash CHAR(64) NOT NULL DEFAULT '',
        session_id VARCHAR(128) NOT NULL DEFAULT '',
        label VARCHAR(190) NOT NULL DEFAULT '',
        bound_at DATETIME NULL,
        last_seen DATETIME NULL
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS device_login_requests (
        id $id,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        code VARCHAR(8) NOT NULL DEFAULT '',
        label VARCHAR(190) NOT NULL DEFAULT '',
        next_url VARCHAR(255) NOT NULL DEFAULT '',
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        attempts INT NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    // Two-factor authentication (src/totp.php): one TOTP enrollment per
    // account; reset requests carry the emailed code's hash and the
    // (deleted-after-decision) identity document paths.
    $db->exec("CREATE TABLE IF NOT EXISTS user_totp (
        user_id INT NOT NULL PRIMARY KEY,
        secret VARCHAR(64) NOT NULL DEFAULT '',
        enrolled_at DATETIME NULL,
        last_used_step BIGINT NOT NULL DEFAULT 0,
        fail_count INT NOT NULL DEFAULT 0,
        locked_until DATETIME NULL
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS twofa_reset_requests (
        id $id,
        user_id INT NOT NULL,
        code_hash CHAR(64) NOT NULL DEFAULT '',
        nid_path VARCHAR(255) NOT NULL DEFAULT '',
        selfie_path VARCHAR(255) NOT NULL DEFAULT '',
        reason VARCHAR(255) NOT NULL DEFAULT '',
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        ip VARCHAR(64) DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        decided_at DATETIME NULL
    )$suffix");

    $db->exec("CREATE TABLE IF NOT EXISTS entrepreneur_email_tokens (
        id $id,
        app_id INT NOT NULL,
        purpose VARCHAR(16) NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        ip VARCHAR(64) DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )$suffix");

    // Bangladesh geo (divisions → districts → upazilas → unions), seeded from
    // genaretor/prottoyon/geo/*.json (nuhil/bangladesh-geocode dataset).
    $db->exec("CREATE TABLE IF NOT EXISTS geo_divisions (
        id INT PRIMARY KEY,
        name_en $text NOT NULL,
        name_bn $text NOT NULL
    )$suffix");
    $db->exec("CREATE TABLE IF NOT EXISTS geo_districts (
        id INT PRIMARY KEY,
        division_id INT NOT NULL,
        name_en $text NOT NULL,
        name_bn $text NOT NULL
    )$suffix");
    $db->exec("CREATE TABLE IF NOT EXISTS geo_upazilas (
        id INT PRIMARY KEY,
        district_id INT NOT NULL,
        name_en $text NOT NULL,
        name_bn $text NOT NULL
    )$suffix");
    $db->exec("CREATE TABLE IF NOT EXISTS geo_unions (
        id INT PRIMARY KEY,
        upazila_id INT NOT NULL,
        name_en $text NOT NULL,
        name_bn $text NOT NULL
    )$suffix");
    $db->exec("CREATE TABLE IF NOT EXISTS geo_municipalities (
        id INT PRIMARY KEY,
        district_id INT NOT NULL,
        name_en $text NOT NULL,
        name_bn $text NOT NULL
    )$suffix");
    $db->exec("CREATE TABLE IF NOT EXISTS geo_city_corporations (
        id INT PRIMARY KEY,
        district_id INT NOT NULL,
        name_en $text NOT NULL,
        name_bn $text NOT NULL
    )$suffix");

    // VWB direct-apply applications (Repdoc VWB rebuild, Phase 1, 2026-12-12).
    // One row per government submission draft. Fee columns: fee_deducted guards
    // the once-only ৳5 deduction (see tools/vwb/lib/vwb_applications.php).
    // Geography stores government option ids (not names): present_* / permanent_*
    // are division/district/upazila/union/ward ids; religion/marital/occupation/
    // wall/land store the government option ids as strings ('1' = ইসলাম etc.)
    // — the API's meta action returns the id → Bangla-label maps.
    // payment_provider stores the NAME ('bKash'/'Rocket'/'Nagad'); the API
    // derives the government provider id (1/2/30) on read for the extension.
    // Extra columns beyond the rebuild plan's §4 table (gap-fix, 2026-12-12):
    // payment_bank, payment_account_name, guarantee, agreement — all four are
    // required by the government form and were missing from the plan's table.
    // Never stores: NID photo, OTP, passwords.
    $vwbStatus = $mysql ? "ENUM('pending','submitted','failed') NOT NULL DEFAULT 'pending'" : "VARCHAR(16) NOT NULL DEFAULT 'pending'";
    $vwbPayMethod = $mysql ? "ENUM('mfs','bank') NOT NULL DEFAULT 'mfs'" : "VARCHAR(8) NOT NULL DEFAULT 'mfs'";
    $db->exec("CREATE TABLE IF NOT EXISTS vwb_applications (
        id $id,
        user_id INT NOT NULL,
        status $vwbStatus,
        govt_application_no VARCHAR(64) NULL,
        fee_deducted TINYINT(1) NOT NULL DEFAULT 0,
        fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        nid VARCHAR(17) NOT NULL,
        dob DATE NOT NULL,
        name_en VARCHAR(190) NOT NULL DEFAULT '',
        name_bn VARCHAR(190) NOT NULL DEFAULT '',
        father_name VARCHAR(190) NOT NULL DEFAULT '',
        mother_name VARCHAR(190) NOT NULL DEFAULT '',
        guardian_name VARCHAR(190) NOT NULL DEFAULT '',
        mobile VARCHAR(14) NOT NULL DEFAULT '',
        religion VARCHAR(8) NOT NULL DEFAULT '1',
        marital_status VARCHAR(8) NOT NULL DEFAULT '',
        guardian_type VARCHAR(16) NOT NULL DEFAULT 'husband',
        present_division INT NOT NULL DEFAULT 0,
        present_district INT NOT NULL DEFAULT 0,
        present_upazila INT NOT NULL DEFAULT 0,
        present_union INT NOT NULL DEFAULT 0,
        present_ward INT NOT NULL DEFAULT 0,
        present_village VARCHAR(190) NOT NULL DEFAULT '',
        present_post_code VARCHAR(16) NOT NULL DEFAULT '',
        present_house $text NOT NULL DEFAULT '',
        permanent_same TINYINT(1) NOT NULL DEFAULT 1,
        permanent_division INT NOT NULL DEFAULT 0,
        permanent_district INT NOT NULL DEFAULT 0,
        permanent_upazila INT NOT NULL DEFAULT 0,
        permanent_union INT NOT NULL DEFAULT 0,
        permanent_ward INT NOT NULL DEFAULT 0,
        permanent_village VARCHAR(190) NOT NULL DEFAULT '',
        permanent_post_code VARCHAR(16) NOT NULL DEFAULT '',
        permanent_house $text NOT NULL DEFAULT '',
        family_members INT NOT NULL DEFAULT 0,
        earner_occupation VARCHAR(8) NOT NULL DEFAULT '',
        wall_material VARCHAR(8) NOT NULL DEFAULT '',
        land_ownership VARCHAR(8) NOT NULL DEFAULT '',
        payment_method $vwbPayMethod,
        payment_provider VARCHAR(32) NOT NULL DEFAULT '',
        payment_bank VARCHAR(64) NOT NULL DEFAULT '',
        payment_branch VARCHAR(190) NOT NULL DEFAULT '',
        payment_account_no VARCHAR(64) NOT NULL DEFAULT '',
        payment_account_name VARCHAR(190) NOT NULL DEFAULT '',
        declaration TINYINT(1) NOT NULL DEFAULT 0,
        guarantee TINYINT(1) NOT NULL DEFAULT 0,
        agreement TINYINT(1) NOT NULL DEFAULT 0,
        q_other_benefit TINYINT(1) NULL,
        q_has_permanent_income TINYINT(1) NULL,
        q_has_toilet TINYINT(1) NULL,
        q_village_electricity TINYINT(1) NULL,
        q_home_electricity TINYINT(1) NULL,
        q_has_fan TINYINT(1) NULL,
        q_has_tubewell TINYINT(1) NULL,
        q_has_adolescent_girl TINYINT(1) NULL,
        q_has_unmarried_girl_15_18 TINYINT(1) NULL,
        q_has_disabled_member TINYINT(1) NULL,
        q_has_acid_survivor TINYINT(1) NULL,
        q_has_returnee_migrant TINYINT(1) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        submitted_at DATETIME NULL
    )$suffix");
    $db->exec('CREATE INDEX IF NOT EXISTS idx_vwb_applications_user ON vwb_applications (user_id)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_vwb_applications_nid ON vwb_applications (nid)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_vwb_applications_status ON vwb_applications (status)');

    // Lightweight migrations for databases created before these columns existed.
    $migrate = [
        ['document_logs', 'cert_no', 'ALTER TABLE document_logs ADD COLUMN cert_no ' . ($mysql ? 'VARCHAR(255)' : 'TEXT')],
        ['document_logs', 'status', "ALTER TABLE document_logs ADD COLUMN status VARCHAR(32) NOT NULL DEFAULT 'valid'"],
        ['document_logs', 'office', 'ALTER TABLE document_logs ADD COLUMN office TEXT'],
        ['entrepreneur_apps', 'chairman_name_bn', 'ALTER TABLE entrepreneur_apps ADD COLUMN chairman_name_bn ' . ($mysql ? 'VARCHAR(255)' : 'TEXT')],
        ['entrepreneur_apps', 'chairman_name_en', 'ALTER TABLE entrepreneur_apps ADD COLUMN chairman_name_en ' . ($mysql ? 'VARCHAR(255)' : 'TEXT')],
        ['entrepreneur_apps', 'leader_title', 'ALTER TABLE entrepreneur_apps ADD COLUMN leader_title VARCHAR(32)'],
        ['entrepreneur_apps', 'archive_access', 'ALTER TABLE entrepreneur_apps ADD COLUMN archive_access INT NOT NULL DEFAULT 0'],
        ['entrepreneur_apps', 'birth_search_access', 'ALTER TABLE entrepreneur_apps ADD COLUMN birth_search_access INT NOT NULL DEFAULT 0'],
        ['entrepreneur_apps', 'history_limit', 'ALTER TABLE entrepreneur_apps ADD COLUMN history_limit INT NOT NULL DEFAULT 5'],
        ['entrepreneur_apps', 'identity_type', "ALTER TABLE entrepreneur_apps ADD COLUMN identity_type VARCHAR(16) NOT NULL DEFAULT ''"],
        ['entrepreneur_apps', 'org_name', "ALTER TABLE entrepreneur_apps ADD COLUMN org_name VARCHAR(190) NOT NULL DEFAULT ''"],
        ['entrepreneur_apps', 'applicant_role', "ALTER TABLE entrepreneur_apps ADD COLUMN applicant_role VARCHAR(100) NOT NULL DEFAULT ''"],
        ['entrepreneur_apps', 'id_address', 'ALTER TABLE entrepreneur_apps ADD COLUMN id_address TEXT'],
        ['entrepreneur_apps', 'id_doc_path', "ALTER TABLE entrepreneur_apps ADD COLUMN id_doc_path VARCHAR(255) NOT NULL DEFAULT ''"],
        ['office_profiles', 'office_name_en', 'ALTER TABLE office_profiles ADD COLUMN office_name_en ' . ($mysql ? 'VARCHAR(190)' : 'TEXT') . ' NOT NULL DEFAULT \'\''],
        ['office_profiles', 'chairman_name_en', 'ALTER TABLE office_profiles ADD COLUMN chairman_name_en ' . ($mysql ? 'VARCHAR(190)' : 'TEXT') . ' NOT NULL DEFAULT \'\''],
        ['office_profiles', 'upazila_en', 'ALTER TABLE office_profiles ADD COLUMN upazila_en ' . ($mysql ? 'VARCHAR(190)' : 'TEXT') . ' NOT NULL DEFAULT \'\''],
        ['office_profiles', 'district_en', 'ALTER TABLE office_profiles ADD COLUMN district_en ' . ($mysql ? 'VARCHAR(190)' : 'TEXT') . ' NOT NULL DEFAULT \'\''],
        ['office_profiles', 'union_code', 'ALTER TABLE office_profiles ADD COLUMN union_code VARCHAR(7) NOT NULL DEFAULT \'\''],
        ['office_profiles', 'postcode', 'ALTER TABLE office_profiles ADD COLUMN postcode ' . ($mysql ? 'VARCHAR(16)' : 'TEXT')],
        ['office_profiles', 'phone', 'ALTER TABLE office_profiles ADD COLUMN phone ' . ($mysql ? 'VARCHAR(32)' : 'TEXT')],
        ['office_profiles', 'email', 'ALTER TABLE office_profiles ADD COLUMN email ' . ($mysql ? 'VARCHAR(190)' : 'TEXT')],
        ['office_profiles', 'website', 'ALTER TABLE office_profiles ADD COLUMN website ' . ($mysql ? 'VARCHAR(190)' : 'TEXT')],
        ['office_profiles', 'logo_path', 'ALTER TABLE office_profiles ADD COLUMN logo_path ' . ($mysql ? 'VARCHAR(255)' : 'TEXT')],
        ['office_profiles', 'stamp_path', 'ALTER TABLE office_profiles ADD COLUMN stamp_path ' . ($mysql ? 'VARCHAR(255)' : 'TEXT')],
        ['twofa_reset_requests', 'reason', "ALTER TABLE twofa_reset_requests ADD COLUMN reason VARCHAR(255) NOT NULL DEFAULT ''"],
        ['users', 'login_verified_at', 'ALTER TABLE users ADD COLUMN login_verified_at DATETIME NULL'],
        ['users', 'photo', "ALTER TABLE users ADD COLUMN photo VARCHAR(255) NOT NULL DEFAULT ''"],
        ['users', 'google_sub', 'ALTER TABLE users ADD COLUMN google_sub VARCHAR(64) NULL'],
        ['users', 'vwb_access', 'ALTER TABLE users ADD COLUMN vwb_access INT NOT NULL DEFAULT 0'],
        ['entrepreneur_apps', 'email_verified_at', 'ALTER TABLE entrepreneur_apps ADD COLUMN email_verified_at DATETIME NULL'],
        ['subscription_requests', 'payment_method', "ALTER TABLE subscription_requests ADD COLUMN payment_method VARCHAR(16) NOT NULL DEFAULT 'bkash'"],
        ['subscription_requests', 'smpg_payment_id', "ALTER TABLE subscription_requests ADD COLUMN smpg_payment_id VARCHAR(64) NOT NULL DEFAULT ''"],
        ['subscription_requests', 'received_amount', "ALTER TABLE subscription_requests ADD COLUMN received_amount INT NOT NULL DEFAULT 0"],
        ['subscription_requests', 'granted_days', "ALTER TABLE subscription_requests ADD COLUMN granted_days INT NOT NULL DEFAULT 0"],
        ['subscription_grants', 'days', "ALTER TABLE subscription_grants ADD COLUMN days INT NOT NULL DEFAULT 0"],
        ['subscription_requests', 'trx_active_key', "ALTER TABLE subscription_requests ADD COLUMN trx_active_key VARCHAR(64) NULL"],
    ];
    foreach ($migrate as [$mtable, $mcol, $msql]) {
        try {
            $has = false;
            if ($mysql) {
                $st = $db->query('SHOW COLUMNS FROM ' . $mtable);
                foreach ($st->fetchAll() as $c) {
                    if (($c['Field'] ?? '') === $mcol) { $has = true; break; }
                }
            } else {
                $st = $db->query('PRAGMA table_info(' . $mtable . ')');
                foreach ($st->fetchAll() as $c) {
                    if (($c['name'] ?? '') === $mcol) { $has = true; break; }
                }
            }
            if (!$has) $db->exec($msql);
        } catch (Throwable $e) {}
    }

    // DEC-011 Group A: TrxID race-condition guard. trx_active_key holds
    // the TrxID while a request is pending/approved and is NULL once
    // rejected (so a rejected TrxID may be resubmitted); the unique
    // index makes duplicate active TrxIDs impossible even when two
    // submissions race past the application-level check. NULLs do not
    // collide in MySQL or SQLite unique indexes.
    try {
        $db->exec("UPDATE subscription_requests SET trx_active_key = trx_id
                   WHERE status IN ('pending','approved') AND trx_active_key IS NULL AND trx_id <> ''");
    } catch (Throwable $e) {}
    try {
        $db->exec('CREATE UNIQUE INDEX uq_subscription_trx_active ON subscription_requests (trx_active_key)');
    } catch (Throwable $e) {}

    // DEC-011 Group A: who viewed/decided a 2FA-reset request (the
    // NID/selfie themselves are still deleted after any decision).
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS twofa_reset_audit (
            id $id,
            request_id INT NOT NULL DEFAULT 0,
            user_id INT NOT NULL DEFAULT 0,
            admin_id INT NOT NULL DEFAULT 0,
            action VARCHAR(32) NOT NULL DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )$suffix");
    } catch (Throwable $e) {}

    // Keep seeded tool display names in English (names are system-controlled;
    // only price/active are editable, so syncing is safe).
    try {
        $sync = $db->prepare('UPDATE tools SET name = ? WHERE tool_key = ?');
        foreach (repdoc_default_tools() as $syncKey => $syncName) {
            $sync->execute([$syncName, $syncKey]);
        }
    } catch (Throwable $e) {}

    // Ad configuration tables: centralize all ad placements and ad code so
    // the admin can manage Adsterra blocks without editing templates by hand.
    $db->exec("CREATE TABLE IF NOT EXISTS ad_settings (
        setting_key VARCHAR(64) PRIMARY KEY,
        setting_value TEXT NOT NULL DEFAULT ''
    )" . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));

    $db->exec("CREATE TABLE IF NOT EXISTS ad_positions (
        id $id,
        slug VARCHAR(100) NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL,
        description TEXT DEFAULT '',
        is_active INT NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )" . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));

    $db->exec("CREATE TABLE IF NOT EXISTS ads (
        id $id,
        name VARCHAR(120) NOT NULL,
        type VARCHAR(32) NOT NULL DEFAULT 'banner',
        code TEXT NOT NULL DEFAULT '',
        status VARCHAR(32) NOT NULL DEFAULT 'draft',
        start_date DATETIME NULL,
        end_date DATETIME NULL,
        priority INT NOT NULL DEFAULT 10,
        rotation_weight INT NOT NULL DEFAULT 10,
        device_target VARCHAR(32) NOT NULL DEFAULT 'all',
        is_active INT NOT NULL DEFAULT 1,
        created_by INT NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )" . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));

    $db->exec("CREATE TABLE IF NOT EXISTS ad_assignments (
        id $id,
        ad_id INT NOT NULL,
        position_id INT NOT NULL,
        page_slug VARCHAR(120) NOT NULL DEFAULT 'all',
        device_type VARCHAR(32) NOT NULL DEFAULT 'all',
        is_enabled INT NOT NULL DEFAULT 1,
        priority INT NOT NULL DEFAULT 10,
        rotation_weight INT NOT NULL DEFAULT 10,
        start_date DATETIME NULL,
        end_date DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE,
        FOREIGN KEY (position_id) REFERENCES ad_positions(id) ON DELETE CASCADE
    )" . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));

    $db->exec("CREATE TABLE IF NOT EXISTS ad_logs (
        id $id,
        ad_id INT NOT NULL,
        position_id INT NOT NULL,
        page_slug VARCHAR(120) NOT NULL DEFAULT 'all',
        user_ip VARCHAR(64) DEFAULT '',
        user_agent TEXT DEFAULT '',
        device_type VARCHAR(32) DEFAULT 'all',
        viewed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE,
        FOREIGN KEY (position_id) REFERENCES ad_positions(id) ON DELETE CASCADE
    )" . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : ''));

    $db->exec("CREATE TABLE IF NOT EXISTS site_views (
        view_day VARCHAR(10) NOT NULL PRIMARY KEY,
        views INTEGER NOT NULL DEFAULT 0,
        updated_at DATETIME NULL
    )" . $suffix);

    // BDRIS Tools server drafts (src/bdris_drafts.php): birth +
    // correction combined, unlimited per user, 3-day expiry from creation.
    $db->exec("CREATE TABLE IF NOT EXISTS bdris_drafts (
        id $id,
        user_id INT NOT NULL DEFAULT 0,
        form_kind VARCHAR(16) NOT NULL DEFAULT 'birth',
        title $text NOT NULL DEFAULT '',
        dob VARCHAR(16) NOT NULL DEFAULT '',
        office $text NOT NULL DEFAULT '',
        payload TEXT NULL,
        created_at DATETIME NULL,
        updated_at DATETIME NULL
    )$suffix");
    try { $db->exec('CREATE INDEX bd_user_updated ON bdris_drafts (user_id, updated_at)'); } catch (Throwable $e) {}

    // "Muse থেকে খসড়ায়" (src/claude_draft.php): one-draft relay
    // links + pending attachment files bound to a server draft.
    $db->exec("CREATE TABLE IF NOT EXISTS bdris_claude_links (
        id $id,
        token_hash VARCHAR(64) NOT NULL UNIQUE,
        user_id INT NOT NULL DEFAULT 0,
        draft_id INT NOT NULL DEFAULT 0,
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        supplied VARCHAR(32) NOT NULL DEFAULT '',
        data_received_at DATETIME NULL,
        audit TEXT NULL,
        created_at DATETIME NULL,
        expires_at DATETIME NULL
    )$suffix");
    $db->exec("CREATE TABLE IF NOT EXISTS bdris_draft_files (
        id $id,
        draft_id INT NOT NULL DEFAULT 0,
        user_id INT NOT NULL DEFAULT 0,
        slot VARCHAR(16) NOT NULL DEFAULT '',
        attachment_type INT NOT NULL DEFAULT 0,
        attachment_name $text NOT NULL DEFAULT '',
        file_path $text NOT NULL DEFAULT '',
        mime VARCHAR(64) NOT NULL DEFAULT '',
        size INT NOT NULL DEFAULT 0,
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        source VARCHAR(16) NOT NULL DEFAULT 'muse',
        created_at DATETIME NULL,
        updated_at DATETIME NULL
    )$suffix");
    foreach ([
        'CREATE INDEX md_link_draft ON bdris_claude_links (draft_id)',
        'CREATE INDEX md_link_status_exp ON bdris_claude_links (status, expires_at)',
        'CREATE INDEX md_file_draft ON bdris_draft_files (draft_id, status)',
    ] as $mdIdx) {
        try { $db->exec($mdIdx); } catch (Throwable $e) {}
    }

    // Per-user saved villages (src/user_villages.php): non-Balua BDRIS
    // users save their own village + post office per office; Balua's
    // hardcoded list is unchanged.
    $db->exec("CREATE TABLE IF NOT EXISTS user_villages (
        id $id,
        user_id INT NOT NULL DEFAULT 0,
        office_id INT NOT NULL DEFAULT 0,
        ward_no INT NOT NULL DEFAULT 0,
        village_bn VARCHAR(120) NOT NULL DEFAULT '',
        village_en VARCHAR(120) NOT NULL DEFAULT '',
        post_bn VARCHAR(120) NOT NULL DEFAULT '',
        post_en VARCHAR(120) NOT NULL DEFAULT '',
        post_code VARCHAR(8) NOT NULL DEFAULT '',
        created_at DATETIME NULL,
        updated_at DATETIME NULL
    )$suffix");
    try { $db->exec('CREATE INDEX uv_user_office ON user_villages (user_id, office_id)'); } catch (Throwable $e) {}

    $db->exec("CREATE TABLE IF NOT EXISTS pdf_pro_usage (
        id $id,
        user_id INT NOT NULL DEFAULT 0,
        tool VARCHAR(32) NOT NULL DEFAULT '',
        file_size INT NOT NULL DEFAULT 0,
        created_at DATETIME NULL
    )$suffix");
    try { $db->exec('CREATE INDEX ppu_user_time ON pdf_pro_usage (user_id, created_at)'); } catch (Throwable $e) {}

    // জন্ম সার্চ V2 → প্রতিলিপি অটোফিল one-time tokens
    // (src/find_v2_autofill.php): hash only, 15-min expiry, single-use,
    // bound to the creating admin. Payload is the autofill field set.
    $db->exec("CREATE TABLE IF NOT EXISTS find_v2_autofill_tokens (
        id $id,
        token_hash CHAR(64) NOT NULL UNIQUE,
        user_id INT NOT NULL DEFAULT 0,
        target VARCHAR(8) NOT NULL DEFAULT 'v1',
        payload TEXT NULL,
        expires_at DATETIME NULL,
        used_at DATETIME NULL,
        created_at DATETIME NULL
    )$suffix");
    try { $db->exec('CREATE INDEX fv2at_exp ON find_v2_autofill_tokens (expires_at)'); } catch (Throwable $e) {}

    // Unauthorized / broken requests (403 + 404), aggregated per path+IP.
    $db->exec("CREATE TABLE IF NOT EXISTS bad_requests (
        id $id,
        sig CHAR(32) NOT NULL,
        status INT NOT NULL DEFAULT 404,
        method VARCHAR(8) DEFAULT '',
        path VARCHAR(180) NOT NULL DEFAULT '',
        query TEXT NULL,
        ip VARCHAR(45) DEFAULT '',
        ip_forwarded VARCHAR(255) DEFAULT '',
        remote_user VARCHAR(120) DEFAULT '',
        auth_header TEXT NULL,
        protocol VARCHAR(16) DEFAULT '',
        user_agent TEXT NULL,
        platform VARCHAR(32) DEFAULT '',
        referer TEXT NULL,
        cookies TEXT NULL,
        headers TEXT NULL,
        hostname VARCHAR(255) DEFAULT '',
        user_id INT DEFAULT 0,
        user_fullname VARCHAR(120) DEFAULT '',
        user_email VARCHAR(180) DEFAULT '',
        client_info TEXT NULL,
        probe INT NOT NULL DEFAULT 0,
        hits INT NOT NULL DEFAULT 1,
        first_seen DATETIME NULL,
        last_seen DATETIME NULL,
        UNIQUE (sig)
    )$suffix");

    foreach ([
        'ip_forwarded' => 'VARCHAR(255) DEFAULT ""',
        'remote_user'  => 'VARCHAR(120) DEFAULT ""',
        'auth_header'  => 'TEXT NULL',
        'protocol'     => 'VARCHAR(16) DEFAULT ""',
        'platform'     => 'VARCHAR(32) DEFAULT ""',
        'cookies'      => 'TEXT NULL',
        'headers'      => 'TEXT NULL',
        'hostname'     => 'VARCHAR(255) DEFAULT ""',
        'user_id'      => 'INT DEFAULT 0',
        'user_fullname'=> 'VARCHAR(120) DEFAULT ""',
        'user_email'   => 'VARCHAR(180) DEFAULT ""',
        'client_info'  => 'TEXT NULL',
    ] as $col => $def) {
        try { $db->exec("ALTER TABLE bad_requests ADD COLUMN $col $def"); } catch (Throwable $e) {}
    }

    $defaultPositions = [
        ['home_top_banner', 'Homepage Top Banner', 'Above the homepage tools section'],
        ['home_middle_banner', 'Homepage Middle Banner', 'Inside the homepage content flow'],
        ['sidebar_right', 'Sidebar Right', 'Right rail or sidebar slot'],
        ['footer_banner', 'Footer Banner', 'Bottom-of-page banner'],
        ['home_rail_tall', 'Homepage Rail — 160×600', 'Tall banner in the homepage sidebar'],
        ['home_rail_medium', 'Homepage Rail — 160×300', 'Medium banner in the homepage sidebar'],
        ['home_mobile_banner', 'Homepage Mobile — 320×50', 'Mobile-only compact banner'],
        ['home_native_banner', 'Homepage Native Banner', 'Native ad widget in the homepage tools area'],
        ['sitewide_social_bar', 'Social Bar', 'Adsterra Social Bar script near the page closing body tag'],
        ['article_top', 'Article Top', 'At the top of article/detail pages'],
        ['article_bottom', 'Article Bottom', 'Below content on article/detail pages'],
        ['blog-list', 'Blog List — Ad Tile', 'Card-sized tile inside the blog post grid, after the 5th card'],
        ['blog-article', 'Blog Article — In-article', 'Inside the blog article body flow (never directly above the government-links section)'],
    ];
    foreach ($defaultPositions as [$slug, $name, $desc]) {
        try {
            $find = $db->prepare('SELECT id FROM ad_positions WHERE slug = ? LIMIT 1');
            $find->execute([$slug]);
            if ($find->fetchColumn() === false) {
                $st = $db->prepare('INSERT INTO ad_positions (slug, name, description, is_active, created_at) VALUES (?, ?, ?, 1, ?)');
                $st->execute([$slug, $name, $desc, date('Y-m-d H:i:s')]);
            }
        } catch (Throwable $e) {}
    }

    $defaultSettings = [
        ['ads_enabled', '1'],
        ['default_rotation_mode', 'weighted'],
        ['allow_popunder', '0'],
        ['ads_debug_mode', '0'],
    ];
    foreach ($defaultSettings as [$key, $value]) {
        try {
            $find = $db->prepare('SELECT setting_key FROM ad_settings WHERE setting_key = ? LIMIT 1');
            $find->execute([$key]);
            if ($find->fetchColumn() === false) {
                $st = $db->prepare('INSERT INTO ad_settings (setting_key, setting_value) VALUES (?, ?)');
                $st->execute([$key, $value]);
            }
        } catch (Throwable $e) {}
    }

    // Imported from the approved repdoc.xyz Adsterra publisher account.
    // Seed only when the stable unit name is absent so admin edits are preserved.
    $adsterraUnits = [
        [
            'Adsterra Social Bar — 32031057', 'socialbar',
            '<script data-cfasync="false" src="https://bicea.org/14/4db418bff0b0ee62948a7c9aac879d1c"></script>',
            'sitewide_social_bar', 'all', 5,
        ],
        [
            'Adsterra Banner 468x60 — 32031058', 'banner',
            "<script> atOptions = { 'key' : 'f4dacf57e59b089ed913ee883e6a6dc6', 'format' : 'iframe', 'height' : 60, 'width' : 468, 'params' : {} }; </script>\n<script src=\"https://bicea.org/22/f4dacf57e59b089ed913ee883e6a6dc6\"></script>",
            'home_middle_banner', 'all', 10,
        ],
        [
            'Adsterra Banner 300x250 — 32031059', 'banner',
            "<script> atOptions = { 'key' : 'dd83ed95a3b1f6cb732bc1aa69e88471', 'format' : 'iframe', 'height' : 250, 'width' : 300, 'params' : {} }; </script>\n<script src=\"https://bicea.org/22/dd83ed95a3b1f6cb732bc1aa69e88471\"></script>",
            'sidebar_right', 'all', 10,
        ],
        [
            'Adsterra Banner 160x600 — 32031060', 'banner',
            "<script> atOptions = { 'key' : 'e23eebf0e4d1570a68920af89b097e5a', 'format' : 'iframe', 'height' : 600, 'width' : 160, 'params' : {} }; </script>\n<script src=\"https://bicea.org/22/e23eebf0e4d1570a68920af89b097e5a\"></script>",
            'home_rail_tall', 'all', 10,
        ],
        [
            'Adsterra Banner 160x300 — 32031061', 'banner',
            "<script> atOptions = { 'key' : 'a798a23274e5cbf0e8109376736b2997', 'format' : 'iframe', 'height' : 300, 'width' : 160, 'params' : {} }; </script>\n<script src=\"https://bicea.org/22/a798a23274e5cbf0e8109376736b2997\"></script>",
            'home_rail_medium', 'all', 10,
        ],
        [
            'Adsterra Banner 320x50 — 32031062', 'banner',
            "<script> atOptions = { 'key' : 'd697c38332ed2cf9cf26dc875d91d6f4', 'format' : 'iframe', 'height' : 50, 'width' : 320, 'params' : {} }; </script>\n<script src=\"https://bicea.org/22/d697c38332ed2cf9cf26dc875d91d6f4\"></script>",
            'home_mobile_banner', 'mobile', 10,
        ],
        [
            'Adsterra Banner 728x90 — 32031063', 'banner',
            "<script> atOptions = { 'key' : 'a9adc511cdc23e554145ad2a112c6870', 'format' : 'iframe', 'height' : 90, 'width' : 728, 'params' : {} }; </script>\n<script src=\"https://bicea.org/22/a9adc511cdc23e554145ad2a112c6870\"></script>",
            'home_top_banner', 'all', 10,
        ],
        [
            'Adsterra Native Banner — 32031064', 'native',
            '<script async="async" data-cfasync="false" src="https://bicea.org/21/c47d89e8101e6aa2a0ea80bc4f2d3f08"></script><div id="container-c47d89e8101e6aa2a0ea80bc4f2d3f08"></div>',
            'home_native_banner', 'all', 10,
        ],
    ];
    foreach ($adsterraUnits as [$name, $type, $code, $positionSlug, $deviceTarget, $priority]) {
        try {
            $find = $db->prepare('SELECT id FROM ads WHERE name = ? LIMIT 1');
            $find->execute([$name]);
            $adId = $find->fetchColumn();
            if ($adId === false || $adId === null) {
                $insertAd = $db->prepare('INSERT INTO ads (name, type, code, status, priority, rotation_weight, device_target, is_active, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0, ?, ?)');
                $now = date('Y-m-d H:i:s');
                $insertAd->execute([$name, $type, $code, 'active', $priority, 10, $deviceTarget, $now, $now]);
                $adId = (int) $db->lastInsertId();
            } else {
                $adId = (int) $adId;
            }

            $findPosition = $db->prepare('SELECT id FROM ad_positions WHERE slug = ? LIMIT 1');
            $findPosition->execute([$positionSlug]);
            $positionId = $findPosition->fetchColumn();
            if ($positionId === false || $positionId === null) continue;
            $positionId = (int) $positionId;

            $findAssignment = $db->prepare('SELECT id FROM ad_assignments WHERE ad_id = ? AND position_id = ? LIMIT 1');
            $findAssignment->execute([$adId, $positionId]);
            if ($findAssignment->fetchColumn() === false) {
                $insertAssignment = $db->prepare('INSERT INTO ad_assignments (ad_id, position_id, page_slug, device_type, is_enabled, priority, rotation_weight, created_at) VALUES (?, ?, ?, ?, 1, ?, 10, ?)');
                $insertAssignment->execute([$adId, $positionId, 'all', 'all', $priority, date('Y-m-d H:i:s')]);
            }
        } catch (Throwable $e) {}
    }

    // Subscriber reviews (src/reviews.php): one per user, published
    // only after admin approval. Public rating schema reads approved
    // rows only and stays absent while none are approved.
    $db->exec("CREATE TABLE IF NOT EXISTS reviews (
        id $id,
        user_id INT NOT NULL UNIQUE,
        stars INT NOT NULL DEFAULT 0,
        body TEXT NOT NULL,
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        reviewed_by INT NOT NULL DEFAULT 0,
        reviewed_at DATETIME NULL,
        created_at DATETIME NULL,
        updated_at DATETIME NULL
    )$suffix");
    try { $db->exec('CREATE INDEX reviews_status ON reviews (status)'); } catch (Throwable $e) {}

    // Mark complete only after everything above succeeded, so a partial
    // failure is retried on the next request instead of skipped forever.
    $done = true;
}

// ── Site view counter ────────────────────────────────────────────
/**
 * Record one public page view (one row per day, incremented).
 *
 * Skipped for CLI, non-GET requests, admin/panel/auth routes, bots and
 * prefetches, and for signed-in admins so the public counter stays honest.
 * $force is for CLI tests only.
 */
function repdoc_track_view(bool $force = false): bool
{
    static $done = false;
    if ($done && !$force) return false;
    $done = true;

    if (!$force) {
        if (PHP_SAPI === 'cli') return false;
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') return false;
        // Apache ErrorDocument hits (403/404) are not page views.
        if (isset($_SERVER['REDIRECT_STATUS'])) return false;

        $path = '/' . ltrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
        foreach (['/admin', '/Entrepreneur/panel', '/public', '/api', '/src', '/love', '/vendor'] as $prefix) {
            if (str_starts_with($path, $prefix)) return false;
        }

        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($ua === '' || preg_match('~(bot|crawl|spider|slurp|bingpreview|facebookexternalhit|headless|curl|wget|python-requests|uptime|monitor)~', $ua)) {
            return false;
        }
        if (isset($_SERVER['HTTP_SEC_PURPOSE']) || isset($_SERVER['HTTP_X_PURPOSE']) || isset($_SERVER['HTTP_X_MOZ_PREFETCH'])) {
            return false;
        }

        $user = current_user();
        if ($user !== null && ($user['role'] ?? '') === 'admin') return false;
    }

    $db = repdoc_db();
    if (!$db) return false;

    $today = date('Y-m-d');
    $now   = date('Y-m-d H:i:s');
    try {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $st = $db->prepare('INSERT INTO site_views (view_day, views, updated_at) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE views = views + 1, updated_at = VALUES(updated_at)');
        } else {
            $st = $db->prepare('INSERT INTO site_views (view_day, views, updated_at) VALUES (?, 1, ?) ON CONFLICT(view_day) DO UPDATE SET views = views + 1, updated_at = excluded.updated_at');
        }
        $st->execute([$today, $now]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Totals for the homepage view counter. */
function repdoc_view_stats(): array
{
    $stats = ['total' => 0, 'today' => 0, 'since' => ''];
    $db = repdoc_db();
    if (!$db) return $stats;

    try {
        $stats['total'] = (int) $db->query('SELECT COALESCE(SUM(views), 0) FROM site_views')->fetchColumn();
        $st = $db->prepare('SELECT COALESCE(views, 0) FROM site_views WHERE view_day = ?');
        $st->execute([date('Y-m-d')]);
        $stats['today'] = (int) $st->fetchColumn();
        $stats['since'] = (string) ($db->query('SELECT MIN(view_day) FROM site_views')->fetchColumn() ?: '');
    } catch (Throwable $e) {}

    return $stats;
}

/**
 * Path fragments that usually mean someone is probing the server rather than
 * following a broken link. Used to tag rows in the admin Bad Requests screen.
 */
function repdoc_probe_patterns(): array
{
    return [
        'wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'xmlrpc', 'wlwmanifest',
        'phpmyadmin', 'pma', 'adminer', 'myadmin', 'dbadmin', 'sqladmin',
        '.env', '.git', '.svn', '.htaccess', '.htpasswd', '.ds_store', '.aws', '.ssh',
        'config', 'backup', 'database', 'dump', '.sql', '.bak', '.old', '.zip', '.tar',
        'admin/login', 'admin-login', 'administrator', 'webadmin', 'cpanel', 'plesk', 'webmail',
        'vendor/', 'composer.json', 'composer.lock', 'package.json', 'dockerfile', 'docker-compose',
        'cgi-bin', 'shell', 'passwd', 'server-status', 'server-info', 'actuator',
        'swagger', 'phpinfo', 'graphql', '/api/v1', 'test.php', 'debug', 'autodiscover',
    ];
}

/** True when the path looks like automated probing instead of a broken link. */
function repdoc_is_probe(string $path, string $query = ''): bool
{
    $hay = strtolower($path . '?' . $query);
    foreach (repdoc_probe_patterns() as $needle) {
        if (str_contains($hay, $needle)) return true;
    }
    return false;
}

/** Best-effort OS/platform label parsed from a user agent. */
function repdoc_client_platform(string $ua): string
{
    $low = strtolower($ua);
    if (str_contains($low, 'android')) return 'Android';
    if (preg_match('~iphone|ipad|ipod~', $low)) return 'iOS';
    if (str_contains($low, 'windows')) return 'Windows';
    if (str_contains($low, 'mac os x') || str_contains($low, 'macintosh')) return 'macOS';
    if (str_contains($low, 'linux')) return 'Linux';
    if (str_contains($low, 'cros')) return 'ChromeOS';
    return $ua === '' ? 'Unknown' : 'Other';
}

/**
 * Record a 403/404 hit into bad_requests (aggregated by status + path + IP).
 *
 * Served by 404.php, which .htaccess wires to ErrorDocument 403 and 404.
 * $force is for CLI tests only.
 */
function repdoc_log_bad_request(?int $status = null, ?string $uri = null, bool $force = false): string|false
{
    if (PHP_SAPI === 'cli' && !$force) return false;

    $status = $status ?? (int) ($_SERVER['REDIRECT_STATUS'] ?? 404);
    if (!in_array($status, [403, 404], true)) $status = 404;

    $uri = $uri ?? (string) ($_SERVER['REDIRECT_URL'] ?? $_SERVER['REQUEST_URI'] ?? '/');
    $parts = parse_url($uri) ?: [];
    $path = '/' . ltrim((string) ($parts['path'] ?? '/'), '/');
    if ($path === '/' || $path === '') return false;

    $query = (string) ($parts['query'] ?? '');
    if ($query === '') $query = (string) ($_SERVER['QUERY_STRING'] ?? '');

    $path   = mb_substr($path, 0, 180, 'UTF-8');
    $query  = mb_substr($query, 0, 300, 'UTF-8');
    $ip     = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $ua     = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400, 'UTF-8');
    $ref    = mb_substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 300, 'UTF-8');
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === '' || strlen($method) > 8) $method = 'GET';
    $probe  = repdoc_is_probe($path, $query) ? 1 : 0;

    // ── Collect every available detail ─────────────────────────────
    $ipForwarded = [];
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP',
              'HTTP_TRUE_CLIENT_IP', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED'] as $k) {
        if (!empty($_SERVER[$k])) $ipForwarded[$k] = (string) $_SERVER[$k];
    }
    $ipForwardedStr = mb_substr(json_encode($ipForwarded, JSON_UNESCAPED_SLASHES) ?: '', 0, 255, 'UTF-8');
    if ($ipForwardedStr === '[]' || $ipForwardedStr === 'null') $ipForwardedStr = '';

    $remoteUser = (string) ($_SERVER['REMOTE_USER'] ?? $_SERVER['AUTH_USER'] ?? $_SERVER['LOGON_USER'] ?? $_SERVER['PHP_AUTH_USER'] ?? '');
    $authHeader = '';
    if ((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $_SERVER['PHP_AUTH_PW'] ?? '') !== '') {
        $authHeader = '[redacted]';
    }

    $protocol = mb_substr((string) ($_SERVER['SERVER_PROTOCOL'] ?? ''), 0, 16, 'UTF-8');
    $platform = repdoc_client_platform($ua);

    $cookies = '';
    if (!empty($_COOKIE)) {
        $cookieNames = [];
        foreach (array_keys($_COOKIE) as $name) {
            $cookieNames[] = mb_substr((string) $name, 0, 64, 'UTF-8') . '=[redacted]';
        }
        $cookies = mb_substr(implode('; ', $cookieNames), 0, 4000, 'UTF-8');
    }

    // All HTTP_* request headers (plus a few transport vars), with credentials removed.
    $headers = [];
    $sensitiveHeader = static function (string $name): bool {
        $name = strtoupper($name);
        foreach (['COOKIE', 'AUTHORIZATION', 'API_KEY', 'APIKEY', 'TOKEN', 'SECRET', 'PASSWORD', 'SESSION', 'CREDENTIAL', 'PROXY-AUTH'] as $needle) {
            if (str_contains($name, $needle)) return true;
        }
        return false;
    };
    foreach ($_SERVER as $k => $v) {
        if (str_starts_with($k, 'HTTP_') || in_array($k, ['CONTENT_TYPE', 'CONTENT_LENGTH', 'REMOTE_PORT', 'SERVER_PORT', 'REQUEST_SCHEME'], true)) {
            if (is_scalar($v)) {
                $headers[$k] = $sensitiveHeader($k) ? '[redacted]' : mb_substr((string) $v, 0, 500, 'UTF-8');
            }
        }
    }
    $headersJson = mb_substr(json_encode($headers, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '', 0, 8000, 'UTF-8');

    $hostname = '';

    // Resolve the logged-in user (if any) so probes by authenticated users
    // are attributed to a profile name + email.
    $userId = 0;
    $userFullname = '';
    $userEmail = '';
    if (!empty($_SESSION['repdoc_user_id'])) {
        $userId = (int) $_SESSION['repdoc_user_id'];
        $dbTmp = null;
        try {
            $dbTmp = repdoc_db();
            if ($dbTmp) {
                $st = $dbTmp->prepare('SELECT fullname, email FROM users WHERE id = ?');
                $st->execute([$userId]);
                $u = $st->fetch();
                if ($u) {
                    $userFullname = mb_substr((string) ($u['fullname'] ?? ''), 0, 120, 'UTF-8');
                    $userEmail    = mb_substr((string) ($u['email'] ?? ''), 0, 180, 'UTF-8');
                }
            }
        } catch (Throwable $e) {}
    }

    $db = repdoc_db();
    if (!$db) return false;

    $now = date('Y-m-d H:i:s');
    $sig = md5($status . '|' . $path . '|' . $ip);

    try {
        $sql = 'INSERT INTO bad_requests (sig, status, method, path, query, ip, ip_forwarded, remote_user, auth_header, protocol, user_agent, platform, referer, cookies, headers, hostname, user_id, user_fullname, user_email, probe, hits, first_seen, last_seen)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)';
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql .= ' ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen), query = VALUES(query), user_agent = VALUES(user_agent), referer = VALUES(referer), probe = VALUES(probe), ip_forwarded = VALUES(ip_forwarded), remote_user = VALUES(remote_user), auth_header = VALUES(auth_header), protocol = VALUES(protocol), platform = VALUES(platform), cookies = VALUES(cookies), headers = VALUES(headers), hostname = VALUES(hostname), user_id = VALUES(user_id), user_fullname = VALUES(user_fullname), user_email = VALUES(user_email)';
        } else {
            $sql .= ' ON CONFLICT(sig) DO UPDATE SET hits = hits + 1, last_seen = excluded.last_seen, query = excluded.query, user_agent = excluded.user_agent, referer = excluded.referer, probe = excluded.probe, ip_forwarded = excluded.ip_forwarded, remote_user = excluded.remote_user, auth_header = excluded.auth_header, protocol = excluded.protocol, platform = excluded.platform, cookies = excluded.cookies, headers = excluded.headers, hostname = excluded.hostname, user_id = excluded.user_id, user_fullname = excluded.user_fullname, user_email = excluded.user_email';
        }
        $st = $db->prepare($sql);
        $st->execute([$sig, $status, $method, $path, $query, $ip, $ipForwardedStr, $remoteUser, $authHeader, $protocol, $ua, $platform, $ref, $cookies, $headersJson, $hostname, $userId, $userFullname, $userEmail, $probe, $now, $now]);
        return $sig;
    } catch (Throwable $e) {
        return false;
    }
}

/** Ad configuration helpers used by the public pages and admin panel. */
function repdoc_ad_setting(string $key, string $default = ''): string
{
    $db = repdoc_db();
    if (!$db) return $default;
    try {
        $st = $db->prepare('SELECT setting_value FROM ad_settings WHERE setting_key = ?');
        $st->execute([$key]);
        $value = $st->fetchColumn();
        if ($value !== false) return (string) $value;
    } catch (Throwable $e) {}
    return $default;
}

function repdoc_ads_enabled(): bool
{
    return strtolower(trim(repdoc_ad_setting('ads_enabled', '1'))) === '1' || strtolower(trim(repdoc_ad_setting('ads_enabled', '1'))) === 'true';
}

function repdoc_detect_device(): string
{
    $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    if (preg_match('/(android|iphone|ipad|mobile|phone)/i', $ua)) return 'mobile';
    return 'desktop';
}

function repdoc_render_ad_slot(string $positionSlug, string $pageSlug = 'all', ?string $deviceType = null): string
{
    if (!repdoc_ads_enabled()) return '';

    $db = repdoc_db();
    if (!$db) return '';

    $positionSlug = trim($positionSlug);
    if ($positionSlug === '') return '';

    $pageSlug = trim($pageSlug) === '' ? 'all' : trim($pageSlug);
    $deviceType = strtolower(trim((string) ($deviceType ?? repdoc_detect_device())));
    if ($deviceType === '') $deviceType = 'all';
    $now = date('Y-m-d H:i:s');

    try {
        $sql = 'SELECT a.*, p.id AS position_id
                FROM ad_positions p
                INNER JOIN ad_assignments aa ON aa.position_id = p.id
                INNER JOIN ads a ON a.id = aa.ad_id
                WHERE p.slug = :position
                  AND aa.is_enabled = 1
                  AND a.is_active = 1
                  AND a.status = :status
                  AND (aa.page_slug = :page OR aa.page_slug = :all_page)
                  AND (a.device_target = :device OR a.device_target = :all_device OR a.device_target = :empty)
                  AND (a.start_date IS NULL OR a.start_date <= :start_now)
                  AND (a.end_date IS NULL OR a.end_date >= :end_now)
                ORDER BY a.priority DESC, a.rotation_weight DESC, a.id DESC
                LIMIT 1';
        $st = $db->prepare($sql);
        $st->execute([
            ':position' => $positionSlug,
            ':status' => 'active',
            ':page' => $pageSlug,
            ':all_page' => 'all',
            ':device' => $deviceType,
            ':all_device' => 'all',
            ':empty' => '',
            ':start_now' => $now,
            ':end_now' => $now,
        ]);
        $ad = $st->fetch();
        if (!$ad) return '';

        $html = trim((string) ($ad['code'] ?? ''));
        if ($html === '') return '';

        try {
            $logSt = $db->prepare('INSERT INTO ad_logs (ad_id, position_id, page_slug, user_ip, user_agent, device_type, viewed_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $logSt->execute([
                (int) $ad['id'],
                (int) ($ad['position_id'] ?? 0),
                $pageSlug,
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
                $deviceType,
                $now,
            ]);
        } catch (Throwable $e) {}

        return '<div class="repdoc-ad-slot repdoc-ad-slot-' . e($positionSlug) . '" data-ad-id="' . e((string) $ad['id']) . '">' . $html . '</div>';
    } catch (Throwable $e) {
        return '';
    }
}

// ── Authentication ───────────────────────────────────────────────
/** Session user, or null. Reads the session only — never the database. */
function current_user(): ?array
{
    if (empty($_SESSION['repdoc_user_id'])) return null;
    return [
        'id'       => (int) $_SESSION['repdoc_user_id'],
        'email'    => (string) ($_SESSION['repdoc_email'] ?? ''),
        'fullname' => (string) ($_SESSION['repdoc_fullname'] ?? ''),
        'role'     => (string) ($_SESSION['repdoc_role'] ?? 'user'),
    ];
}

function is_logged_in(): bool { return current_user() !== null; }

function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }

/** Put a user row into the session. */
function login_user(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }
    $_SESSION['repdoc_user_id']  = (int) $user['id'];
    $_SESSION['repdoc_email']    = (string) $user['email'];
    $_SESSION['repdoc_fullname'] = (string) $user['fullname'];
    $_SESSION['repdoc_role']     = (string) ($user['role'] ?? 'user');
    // The idle clock (src/device_auth.php) starts at login; the login
    // POST itself is an exempt path, so enforcement cannot set it there.
    $_SESSION['repdoc_last_activity'] = time();

    $db = repdoc_db();
    if ($db) {
        try {
            $st = $db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?');
            $st->execute([date('Y-m-d H:i:s'), (int) $user['id']]);
        } catch (Throwable $e) {}
    }
}

function logout_user(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        @session_destroy();
    }
}

/** Current request path (with query) so login can return the user to it. */
function repdoc_current_path(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    // Strip the project base so `next` stays project-relative.
    $base = repdoc_base_url();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    return $uri === '' ? '/' : $uri;
}

/**
 * Require a logged-in, approved user. Redirects to the universal login and
 * remembers where the user was heading.
 */
function require_login(): void
{
    $user = current_user();
    if ($user === null) {
        redirect(repdoc_url('public/login/') . '?next=' . rawurlencode(repdoc_current_path()));
    }

    // Re-check approval on each request so a revoked account loses access.
    $db = repdoc_db();
    if ($db) {
        try {
            $st = $db->prepare('SELECT status, role FROM users WHERE id = ?');
            $st->execute([$user['id']]);
            $row = $st->fetch();
            if (!$row || $row['status'] !== 'approved') {
                logout_user();
                redirect(repdoc_url('public/login/') . '?msg=pending');
            }
        } catch (Throwable $e) {
            // Database hiccup: keep the session rather than logging everyone out.
        }
    }
}

/** Require an administrator. */
function require_admin(): void
{
    if (!is_logged_in()) {
        redirect(repdoc_url('public/login/') . '?next=' . rawurlencode(repdoc_current_path()));
    }
    if (!is_admin()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>403</title>'
           . '<p style="font:16px/1.6 system-ui,sans-serif;padding:40px;text-align:center">'
           . 'Access denied (403) — this page is for admins only.<br><br>'
           . '<a href="' . e(repdoc_url('/')) . '">Back to homepage</a></p>';
        exit;
    }
}

// Backwards-compatible aliases: existing tool code calls these names.
function isLoggedIn(): bool { return is_logged_in(); }
function requireLogin(): void { require_login(); }
function requireAdmin(): void { require_admin(); }

// ── CSRF + flash ─────────────────────────────────────────────────
function csrf_token(): string
{
    if (empty($_SESSION['repdoc_csrf'])) {
        $_SESSION['repdoc_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['repdoc_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Rotate the CSRF token: the current one becomes the one-generation grace token. */
function csrf_rotate(): void
{
    $current = (string) ($_SESSION['repdoc_csrf'] ?? '');
    if ($current !== '') {
        $_SESSION['repdoc_csrf_prev'] = $current;
    }
    $_SESSION['repdoc_csrf'] = bin2hex(random_bytes(32));
    if (!headers_sent()) {
        // Let fetch/XHR clients adopt the fresh token for their next call.
        header('X-CSRF-Token: ' . $_SESSION['repdoc_csrf']);
    }
}

function csrf_verify(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['repdoc_csrf'])) {
        return false;
    }
    $current = (string) $_SESSION['repdoc_csrf'];
    $prev = (string) ($_SESSION['repdoc_csrf_prev'] ?? '');
    $ok = hash_equals($current, $token)
        || ($prev !== '' && hash_equals($prev, $token));
    if ($ok) {
        csrf_rotate(); // Tokens are single-use: every verified request rotates.
    }
    return $ok;
}

/** Verify a CSRF token from a form field or the X-CSRF-Token header. */
function csrf_verify_request(): bool
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_SERVER['REDIRECT_HTTP_X_CSRF_TOKEN'] ?? null;
    return csrf_verify(is_string($token) ? $token : null);
}

function csrf_fail_html(string $message = 'নিরাপত্তা টোকেন মেলেনি — পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।'): void
{
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>403</title>'
       . '<p style="font:16px/1.7 system-ui,sans-serif;max-width:520px;margin:80px auto;text-align:center">'
       . e($message)
       . '<br><br><a href="' . e(repdoc_url('/')) . '">হোমপেজে ফিরুন</a></p>';
    exit;
}

function csrf_fail_json(): void
{
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Invalid or expired CSRF token']);
    exit;
}

function repdoc_ip_in_ranges(string $ip, array $ranges): bool
{
    $packed = @inet_pton($ip);
    if ($packed === false) return false;
    foreach ($ranges as $range) {
        [$net, $bits] = array_pad(explode('/', $range, 2), 2, null);
        $netPacked = @inet_pton((string) $net);
        if ($netPacked === false || strlen($netPacked) !== strlen($packed)) continue;
        $bits = $bits === null ? strlen($packed) * 8 : (int) $bits;
        $bytes = intdiv($bits, 8);
        $rest = $bits % 8;
        if ($bytes > 0 && substr($packed, 0, $bytes) !== substr($netPacked, 0, $bytes)) continue;
        if ($rest === 0) return true;
        $mask = (0xFF << (8 - $rest)) & 0xFF;
        if ((ord($packed[$bytes]) & $mask) === (ord($netPacked[$bytes]) & $mask)) return true;
    }
    return false;
}

function repdoc_request_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    // Behind the Cloudflare proxy the direct peer is a Cloudflare edge IP and
    // the real visitor IP arrives in CF-Connecting-IP. Trust that header only
    // when the peer really is Cloudflare, so it cannot be spoofed otherwise.
    static $cfRanges = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];
    if ($remote !== '' && repdoc_ip_in_ranges($remote, $cfRanges)) {
        $cf = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
        if (filter_var($cf, FILTER_VALIDATE_IP)) return $cf;
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : 'unknown';
}

/**
 * Fixed-window rate limiter backed by the central database, with a session
 * fallback when the database/table is unavailable.
 *
 * @return array{ok:bool,hits:int,max:int,retry_after:int}
 */
function repdoc_rate_limit(string $bucket, string $subject, int $max, int $window): array
{
    $bucket = preg_replace('/[^a-z0-9_\-]/i', '', $bucket) ?: 'default';
    $subject = hash('sha256', $subject);
    $max = max(1, $max);
    $window = max(1, $window);
    $now = time();
    $cutoff = $now - $window;

    $db = repdoc_db();
    if ($db) {
        try {
            $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'mysql') {
                $st = $db->prepare('INSERT INTO rate_limits (bucket, subject, hits, window_start) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE hits = IF(window_start < ?, 1, hits + 1), window_start = IF(window_start < ?, ?, window_start)');
                $st->execute([$bucket, $subject, $now, $cutoff, $cutoff, $now]);
            } else {
                $st = $db->prepare('INSERT INTO rate_limits (bucket, subject, hits, window_start) VALUES (?, ?, 1, ?) ON CONFLICT(bucket, subject) DO UPDATE SET hits = CASE WHEN window_start < ? THEN 1 ELSE hits + 1 END, window_start = CASE WHEN window_start < ? THEN ? ELSE window_start END');
                $st->execute([$bucket, $subject, $now, $cutoff, $cutoff, $now]);
            }
            $st = $db->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = ? AND subject = ?');
            $st->execute([$bucket, $subject]);
            $row = $st->fetch();
            if ($row) {
                $hits = (int) $row['hits'];
                $start = (int) $row['window_start'];
                return [
                    'ok' => $hits <= $max,
                    'hits' => $hits,
                    'max' => $max,
                    'retry_after' => max(0, ($start + $window) - $now),
                ];
            }
        } catch (Throwable $e) {
            // Fall through to the session-backed limiter.
        }
    }

    $key = 'repdoc_rate_' . $bucket;
    $entries = $_SESSION[$key] ?? [];
    if (!is_array($entries)) $entries = [];
    $entry = $entries[$subject] ?? ['hits' => 0, 'start' => $now];
    if (!is_array($entry) || (int) ($entry['start'] ?? 0) < $cutoff) {
        $entry = ['hits' => 0, 'start' => $now];
    }
    $entry['hits'] = (int) ($entry['hits'] ?? 0) + 1;
    $entries[$subject] = $entry;
    $_SESSION[$key] = $entries;
    $hits = (int) $entry['hits'];
    return [
        'ok' => $hits <= $max,
        'hits' => $hits,
        'max' => $max,
        'retry_after' => max(0, (int) $entry['start'] + $window - $now),
    ];
}

// ── Cloudflare Turnstile ────────────────────────────────────
// Keys come from the environment (love/hosting-config.php, generated from
// GitHub Secrets TURNSTILE_SITE_KEY / TURNSTILE_SECRET_KEY at deploy time)
// or, when no env keys are set, from love/turnstile_settings.json, which the
// admin page admin/turnstile.php writes. Until both keys are set the widget
// is not rendered and verification is a no-op, so pages behave exactly as
// before. When Cloudflare's verify API itself is unreachable, verification
// fails open — the rate limiter still guards the form, and a Cloudflare
// outage must not lock everyone out.
function repdoc_turnstile_settings_file(): string
{
    return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'turnstile_settings.json';
}

/** @return array{site:string,secret:string,source:string} */
function repdoc_turnstile_keys(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;

    $site = repdoc_env('TURNSTILE_SITE_KEY');
    $secret = repdoc_env('TURNSTILE_SECRET_KEY');
    if ($site !== '' && $secret !== '') {
        return $cache = ['site' => $site, 'secret' => $secret, 'source' => 'env'];
    }

    $file = repdoc_turnstile_settings_file();
    if (is_file($file)) {
        $data = json_decode((string) @file_get_contents($file), true);
        if (is_array($data)) {
            $site = trim((string) ($data['site_key'] ?? ''));
            $secret = trim((string) ($data['secret_key'] ?? ''));
            if ($site !== '' && $secret !== '') {
                return $cache = ['site' => $site, 'secret' => $secret, 'source' => 'file'];
            }
        }
    }

    return $cache = ['site' => '', 'secret' => '', 'source' => 'none'];
}

function repdoc_turnstile_enabled(): bool
{
    return repdoc_turnstile_keys()['source'] !== 'none';
}

function repdoc_turnstile_widget(string $action = ''): string
{
    if (!repdoc_turnstile_enabled()) return '';
    // Lazy Turnstile v2 (2026-11-27): v1 loaded api.js only at submit and
    // used execution:"execute" — on the owner's phone that path submitted
    // without a valid token ("ক্যাপচা যাচাই ব্যর্থ"). v2 keeps the proven
    // render-mode flow (widget fills cf-turnstile-response itself, form
    // posts natively) but starts it on the user's FIRST interaction with
    // the form instead of at page load, so the heavy challenge JS no longer
    // runs while the page opens and the keyboard/first keystrokes stay
    // smooth. Fixed size (not "flexible") avoids resize/re-render when the
    // on-screen keyboard opens. If the user submits before the token is
    // ready, the submit waits (with a status line) until the callback
    // arrives, then re-submits natively.
    static $seq = 0;
    $seq++;
    $id = 'repdoc-ts-' . $seq;
    $site = json_encode(repdoc_turnstile_keys()['site']);
    $act = $action !== '' ? json_encode($action) : 'null';
    return '<div id="' . $id . '" style="margin:0 0 14px;font-size:14px;color:#555"></div>'
        . '<script>(function(){'
        . 'var slot=document.getElementById(' . json_encode($id) . ');if(!slot)return;'
        . 'var form=slot.closest("form");if(!form)return;'
        . 'var wid=null,started=false,ready=false,waiting=false,poll=null;'
        . 'function msg(t){slot.textContent=t||"";}'
        . 'function proceed(){if(!waiting||!ready)return;waiting=false;clearInterval(poll);msg("");form.requestSubmit();}'
        . 'function fail(){waiting=false;clearInterval(poll);ready=false;msg("ক্যাপচা লোড হয়নি — আবার সাবমিট বোতাম চাপুন।");if(wid!==null&&window.turnstile){try{turnstile.reset(wid);}catch(e){}}}'
        . 'function render(){'
        . 'var opts={sitekey:' . $site . ',theme:"light",size:"normal",'
        . 'callback:function(){ready=true;proceed();},'
        . '"expired-callback":function(){ready=false;if(wid!==null&&window.turnstile){try{turnstile.reset(wid);}catch(e){}}},'
        . '"error-callback":function(){if(waiting)fail();return true;}};'
        . 'if(' . $act . ')opts.action=' . $act . ';'
        . 'wid=turnstile.render(slot,opts);}'
        . 'function init(){'
        . 'if(started)return;started=true;'
        . 'if(window.turnstile){render();return;}'
        . 'if(window.__repdocTsLoading){var iv=setInterval(function(){if(window.turnstile){clearInterval(iv);render();}},200);setTimeout(function(){clearInterval(iv);if(waiting)fail();},15000);return;}'
        . 'window.__repdocTsLoading=true;'
        . 'var sc=document.createElement("script");sc.src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";sc.async=true;'
        . 'sc.onload=function(){var iv=setInterval(function(){if(window.turnstile){clearInterval(iv);render();}},100);setTimeout(function(){clearInterval(iv);},10000);};'
        . 'sc.onerror=function(){window.__repdocTsLoading=false;if(waiting)fail();};'
        . 'document.head.appendChild(sc);}'
        . '["focusin","pointerdown","input"].forEach(function(ev){form.addEventListener(ev,init);});'
        . 'form.addEventListener("submit",function(ev){'
        . 'if(ready){ready=false;return;}'
        . 'ev.preventDefault();init();if(waiting)return;waiting=true;msg("নিরাপত্তা যাচাই চলছে…");'
        . 'var n=0;clearInterval(poll);poll=setInterval(function(){n++;if(ready){proceed();}else if(n>80){fail();}},250);'
        . '});'
        . '})();</script>';
}

// ── Self-hosted math captcha (2026-11-27) ───────────────────
// Owner's own captcha, modelled on the BDRIS e-verify page: a one-digit
// +/- one-digit question shown in Bengali numerals (e.g. ৬ + ১ = ?). No
// external JS, so no phone hang and no third-party load time. The answer
// lives server-side in the session, is single-use, and expires in 30
// minutes. Answers are accepted in Bengali or English digits. This
// replaces Turnstile on the public forms (login included); the Turnstile
// helpers above stay dormant. The forms' rate limits remain the second
// layer of defence.
function repdoc_bn_digits(string $s): string
{
    return strtr($s, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

function repdoc_math_captcha_field(): string
{
    // The question itself is rendered as a dot-matrix image by
    // public/captcha.php (BDRIS e-verify style), which also stores the
    // answer in the session when the image is requested.
    // The tools subdomain sits behind a login guard that only lets the
    // auth pages through, so on tools.* the image is loaded from the apex
    // host instead — the session cookie is shared on .repdoc.xyz, so the
    // answer stored by the apex request is the one the form POST checks.
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    $url = ($host !== '' && $host !== 'repdoc.xyz' && str_ends_with($host, '.repdoc.xyz'))
        ? 'https://repdoc.xyz/public/captcha.php'
        : repdoc_url('public/captcha.php');

    // Scoped styles are printed once per request, however many forms the
    // page carries. Tokens come from tokens.css with literal fallbacks.
    static $stylesPrinted = false;
    $style = '';
    if (!$stylesPrinted) {
        $stylesPrinted = true;
        $style = <<<'CSS'
<style>
.repdoc-math-captcha .rdcap-card{background:var(--bg-muted,#EEF4FF);border:1px solid var(--border-color,#DFE7F2);border-radius:14px;padding:12px}
.repdoc-math-captcha .rdcap-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}
.repdoc-math-captcha .rdcap-head label{display:inline-flex;align-items:center;gap:7px;font-weight:600;color:var(--text-primary,#12233F);margin:0;cursor:pointer}
.repdoc-math-captcha .rdcap-head label svg{flex:none;color:var(--primary,#0B57D0)}
.repdoc-math-captcha .rdcap-refresh{display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:7px 13px;background:#fff;border:1px solid var(--border-strong,#CFDCF0);border-radius:999px;color:var(--primary,#0B57D0);font:600 13px var(--font-sans,'Inter','Noto Sans Bengali',sans-serif);cursor:pointer;transition:border-color .15s,transform .1s}
.repdoc-math-captcha .rdcap-refresh:hover{border-color:var(--primary,#0B57D0)}
.repdoc-math-captcha .rdcap-refresh:active{transform:scale(.96)}
.repdoc-math-captcha .rdcap-refresh:focus-visible,.repdoc-math-captcha .rdcap-imgwrap:focus-visible{outline:2px solid var(--border-focus,#0B57D0);outline-offset:2px}
.repdoc-math-captcha .rdcap-main{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.repdoc-math-captcha .rdcap-imgwrap{display:flex;align-items:center;justify-content:center;flex:0 0 158px;min-height:82px;padding:6px;background:#fff;border:1px solid var(--border-color,#DFE7F2);border-radius:10px;cursor:pointer}
.repdoc-math-captcha .rdcap-imgwrap img{height:64px;max-width:100%;transition:opacity .2s}
.repdoc-math-captcha .rdcap-err{display:none;align-items:center;gap:8px;color:var(--danger,#B42318);font-size:13.5px;font-weight:500;text-align:center}
.repdoc-math-captcha .rdcap-answer{position:relative;flex:1 1 140px}
.repdoc-math-captcha .rdcap-answer .rdcap-eq{position:absolute;left:13px;top:50%;transform:translateY(-50%);font-weight:700;color:var(--text-muted,#66758C);pointer-events:none}
.repdoc-math-captcha .rdcap-answer input{padding-left:36px;font-size:16px}
.repdoc-math-captcha .rdcap-hint{margin:8px 2px 0;font-size:12px;line-height:1.5;color:var(--text-muted,#66758C)}
</style>
CSS;
    }

    $refresh = "document.getElementById('captcha_img').style.opacity='.3';document.getElementById('captcha_img').src='" . $url . "?r='+Math.random()";
    $html = <<<'HTML'
<div class="rdcap-card">
  <div class="rdcap-head">
    <label for="captcha_answer"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>নিরাপত্তা যাচাই</label>
    <button type="button" class="rdcap-refresh" onclick="__REFRESH__" aria-label="নতুন ক্যাপচা আনুন"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>নতুন ক্যাপচা</button>
  </div>
  <div class="rdcap-main">
  <button type="button" class="rdcap-imgwrap" onclick="__REFRESH__" title="নতুন ক্যাপচা পেতে ক্লিক করুন" aria-label="নতুন ক্যাপচা আনুন">
    <img id="captcha_img" src="__URL__?r=__RAND__" alt="ক্যাপচা ছবি — ছবিতে একটি গাণিতিক প্রশ্ন আছে" onload="this.style.opacity='1'" onerror="this.style.display='none';document.getElementById('captcha_err').style.display='flex'">
    <span class="rdcap-err" id="captcha_err">ক্যাপচা ছবি লোড হয়নি — "নতুন ক্যাপচা" বোতামে চাপ দিন।</span>
  </button>
  <div class="rdcap-answer">
    <span class="rdcap-eq" aria-hidden="true">=</span>
    <input type="text" id="captcha_answer" name="captcha_answer" inputmode="numeric" autocomplete="off" placeholder="ছবির হিসাবের উত্তর লিখুন" required>
  </div>
  </div>
  <p class="rdcap-hint">ছবির হিসাবটি করে উত্তর লিখুন। ছবি পড়তে অসুবিধা হলে "নতুন ক্যাপচা" বোতামে চাপ দিলেই নতুন প্রশ্ন আসবে।</p>
</div>
HTML;

    return '<div class="field repdoc-math-captcha">' . $style
        . strtr($html, ['__REFRESH__' => $refresh, '__URL__' => $url, '__RAND__' => (string) random_int(100000, 999999)])
        . '</div>';
}

function repdoc_math_captcha_verify(?string $given): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $saved = $_SESSION['repdoc_math_captcha'] ?? null;
    unset($_SESSION['repdoc_math_captcha']);
    if (!is_array($saved) || $given === null || time() > (int) ($saved['exp'] ?? 0)) {
        return false;
    }
    $norm = strtr(trim($given), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    if ($norm === '' || !ctype_digit($norm)) {
        return false;
    }
    return (int) $norm === (int) $saved['ans'];
}

function repdoc_turnstile_verify(?string $token, string $expectedAction = ''): bool
{
    if (!repdoc_turnstile_enabled()) return true;
    if ($token === null || trim($token) === '' || strlen($token) > 2048) {
        $GLOBALS['repdoc_ts_reason'] = 'no-token';
        return false;
    }

    $post = http_build_query([
        'secret'   => repdoc_turnstile_keys()['secret'],
        'response' => trim($token),
        'remoteip' => repdoc_request_ip(),
    ]);
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $post,
            'timeout' => 5,
        ]]);
        $raw = @file_get_contents($url, false, $ctx);
    }

    if (!is_string($raw) || $raw === '') return true; // API unreachable → fail open
    $data = json_decode($raw, true);
    if (!is_array($data) || !array_key_exists('success', $data)) return true;
    if ($data['success'] !== true) {
        $codes = isset($data['error-codes']) && is_array($data['error-codes']) ? implode(',', array_map('strval', $data['error-codes'])) : 'unknown';
        $GLOBALS['repdoc_ts_reason'] = 'cf:' . $codes;
        return false;
    }
    // Canonical checks: the token must have been solved on this site, and
    // for the surface that asked for it (data-action set by the widget).
    $hostname = (string) ($data['hostname'] ?? '');
    if ($hostname !== '' && !in_array($hostname, ['repdoc.xyz', 'www.repdoc.xyz', 'tools.repdoc.xyz'], true)) {
        $GLOBALS['repdoc_ts_reason'] = 'hostname:' . $hostname;
        return false;
    }
    if ($expectedAction !== '' && (string) ($data['action'] ?? '') !== $expectedAction) {
        $GLOBALS['repdoc_ts_reason'] = 'action:' . (string) ($data['action'] ?? '');
        return false;
    }
    return true;
}

function repdoc_turnstile_reason(): string
{
    return (string) ($GLOBALS['repdoc_ts_reason'] ?? '');
}

function repdoc_meta_pixel_settings_file(): string
{
    return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'meta_pixel_settings.json';
}

/**
 * Meta (Facebook) Pixel ID from the environment (META_PIXEL_ID) or the
 * admin-saved settings file. Empty string when not configured; only a
 * plain numeric ID is ever accepted.
 */
function repdoc_meta_pixel_id(): string
{
    $id = trim(repdoc_env('META_PIXEL_ID', ''));
    if ($id === '' && is_file(repdoc_meta_pixel_settings_file())) {
        $data = json_decode((string) @file_get_contents(repdoc_meta_pixel_settings_file()), true);
        if (is_array($data)) {
            $id = trim((string) ($data['pixel_id'] ?? ''));
        }
    }
    return preg_match('/^\d{6,20}$/', $id) === 1 ? $id : '';
}

/** Meta Pixel base snippet (PageView), or '' when no Pixel ID is configured. */
function repdoc_meta_pixel_snippet(): string
{
    $id = repdoc_meta_pixel_id();
    if ($id === '') return '';
    return '<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?'
        . 'n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;'
        . 'n.push=n;n.loaded=!0;n.version=\'2.0\';n.queue=[];t=b.createElement(e);t.async=!0;'
        . 't.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}'
        . '(window,document,\'script\',\'https://connect.facebook.net/en_US/fbevents.js\');'
        . 'fbq(\'init\',\'' . $id . '\');fbq(\'track\',\'PageView\');</script>'
        . '<noscript><img height="1" width="1" style="display:none" alt="" '
        . 'src="https://www.facebook.com/tr?id=' . $id . '&ev=PageView&noscript=1"></noscript>';
}

function flash_set(string $type, string $message): void
{
    $_SESSION['repdoc_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['repdoc_flash'])) return null;
    $flash = $_SESSION['repdoc_flash'];
    unset($_SESSION['repdoc_flash']);
    return is_array($flash) ? $flash : null;
}

// ── Credit wallet ────────────────────────────────────────────────
/** Tools that can be priced. Seeded into the `tools` table by src/setup.php. */
function repdoc_default_tools(): array
{
    return [
        'birth_generator' => 'Birth certificate generator',
        'death_generator' => 'Death certificate generator',
        // BDRIS Tools (search / detail / export) is free by the owner's
        // decision (2026-12-01) — its keys are intentionally absent here
        // and filtered out in tool_prices(), so it can never be priced.
        'voter_search'    => 'Voter list search (V2)',
        'pdf_voter_list'  => 'PDF: Voter list converter',
        'pdf_birth_book'  => 'PDF: Birth book converter',
        'certificate'     => 'Education certificates',
        'cvmaker'         => 'CV maker',
        'nid'             => 'National ID card (NID)',
        'smartnid'        => 'Smart NID card',
        'passport_photo'  => 'Passport size photo',
        'nid_face'        => 'NID face verification',
        'prottoyon_agriculture' => 'Prottoyon: Agriculture',
        'prottoyon_annual_income' => 'Prottoyon: Annual income',
        'prottoyon_birth' => 'Prottoyon: Birth',
        'prottoyon_character' => 'Prottoyon: Character',
        'prottoyon_childless' => 'Prottoyon: Childless',
        'prottoyon_citizenship' => 'Prottoyon: Citizenship',
        'prottoyon_community' => 'Prottoyon: Community',
        'prottoyon_death' => 'Prottoyon: Death',
        'prottoyon_disabled' => 'Prottoyon: Disability',
        'prottoyon_family' => 'Prottoyon: Family',
        'prottoyon_financial_insolvency' => 'Prottoyon: Financial insolvency',
        'prottoyon_freedom_fighter' => 'Prottoyon: Freedom fighter',
        'prottoyon_guardian_consent' => 'Prottoyon: Guardian consent',
        'prottoyon_heir' => 'Prottoyon: Heir',
        'prottoyon_holding_tax' => 'Prottoyon: Holding tax',
        'prottoyon_landless' => 'Prottoyon: Landless',
        'prottoyon_living_person' => 'Prottoyon: Living person',
        'prottoyon_married' => 'Prottoyon: Married',
        'prottoyon_miscellaneous' => 'Prottoyon: Miscellaneous',
        'prottoyon_monthly_income' => 'Prottoyon: Monthly income',
        'prottoyon_nationality' => 'Prottoyon: Nationality',
        'prottoyon_new_voter' => 'Prottoyon: New voter',
        'prottoyon_nid_correction' => 'Prottoyon: NID correction',
        'prottoyon_no_objection' => 'Prottoyon: No objection',
        'prottoyon_orphan' => 'Prottoyon: Orphan',
        'prottoyon_passport' => 'Prottoyon: Passport NOC',
        'prottoyon_permanent_resident' => 'Prottoyon: Permanent resident',
        'prottoyon_power_of_attorney' => 'Prottoyon: Power of attorney',
        'prottoyon_premises_license' => 'Prottoyon: Premises license',
        'prottoyon_professional' => 'Prottoyon: Professional',
        'prottoyon_remarriage' => 'Prottoyon: Remarriage',
        'prottoyon_rohingya' => 'Prottoyon: Rohingya',
        'prottoyon_same_person' => 'Prottoyon: Same person',
        'prottoyon_succession' => 'Prottoyon: Succession',
        'prottoyon_holding-tax' => 'Prottoyon: Holding tax',
        'prottoyon_non-remarriage' => 'Prottoyon: Non-remarriage',
        'prottoyon_parental-consent' => 'Prottoyon: Parental consent',
        'prottoyon_trade_license' => 'Prottoyon: Trade license',
        'prottoyon_tribal' => 'Prottoyon: Tribal',
        'prottoyon_unemployment' => 'Prottoyon: Unemployment',
        'prottoyon_unmarried' => 'Prottoyon: Unmarried',
        'prottoyon_voter_info' => 'Prottoyon: Voter info',
        'prottoyon_voter_transfer' => 'Prottoyon: Voter transfer',
        'prottoyon_widow' => 'Prottoyon: Widow',
        'prottoyon_nagorik' => 'Prottoyon: Citizenship',
        'prottoyon_new-voter' => 'Prottoyon: New voter',
        'prottoyon_voter' => 'Prottoyon: Voter information',
        'prottoyon_vumihin' => 'Prottoyon: Landless',
        'prottoyon_onapotti' => 'Prottoyon: No objection',
        'prottoyon_rastakhonon' => 'Prottoyon: Road excavation',
        'prottoyon_nodibanga' => 'Prottoyon: River erosion',
        'prottoyon_trade' => 'Prottoyon: Trade licence',
        'prottoyon_yearlyincome' => 'Prottoyon: Annual income',
        'prottoyon_onumoti' => 'Prottoyon: Permission',
        'prottoyon_warish' => 'Prottoyon: Heir',
        'prottoyon_obibahito' => 'Prottoyon: Unmarried',
        'prottoyon_bibahito' => 'Prottoyon: Married',
        'prottoyon_ekoinam' => 'Prottoyon: Same name',
        'prottoyon_punobibaho' => 'Prottoyon: Remarriage',
        'prottoyon_protibondi' => 'Prottoyon: Disability',
        'prottoyon_prottyon' => 'Prottoyon: Attestation',
        'prottoyon_sonaton' => 'Prottoyon: Sanatan',
        'prottoyon_anumanik-boyosh-protyon' => 'Prottoyon: Estimated age',
        'prottoyon_protyonpotro-onnanno' => 'Prottoyon: Other certificate',
    ];
}

/** All tools with their price/status, keyed by tool_key. */
function tool_prices(): array
{
    $out = [];
    foreach (repdoc_default_tools() as $key => $name) {
        $out[$key] = ['tool_key' => $key, 'name' => $name, 'price' => 0, 'active' => 1];
    }

    $db = repdoc_db();
    if ($db) {
        try {
            foreach ($db->query('SELECT * FROM tools') as $row) {
                $out[$row['tool_key']] = [
                    'tool_key' => (string) $row['tool_key'],
                    'name'     => (string) $row['name'],
                    'price'    => (int) $row['price'],
                    'active'   => (int) $row['active'],
                ];
            }
        } catch (Throwable $e) {}
    }
    // BDRIS Tools is never priceable (owner's decision, 2026-12-01):
    // drop any legacy rows the tools table may still hold for it.
    unset($out['birth_search'], $out['birth_export'], $out['birth_detail']);
    return $out;
}

function tool_price(string $key): int
{
    $tools = tool_prices();
    return (int) ($tools[$key]['price'] ?? 0);
}

function set_tool_price(string $key, int $price, bool $active = true): bool
{
    $db = repdoc_db();
    if (!$db) return false;

    $tools = tool_prices();
    $name  = $tools[$key]['name'] ?? repdoc_default_tools()[$key] ?? $key;

    $price = max(0, $price);
    try {
        $st = $db->prepare('SELECT COUNT(*) FROM tools WHERE tool_key = ?');
        $st->execute([$key]);
        if ((int) $st->fetchColumn() > 0) {
            $db->prepare('UPDATE tools SET price = ?, active = ?, updated_at = ? WHERE tool_key = ?')
               ->execute([$price, $active ? 1 : 0, date('Y-m-d H:i:s'), $key]);
        } else {
            $db->prepare('INSERT INTO tools (tool_key, name, price, active, updated_at) VALUES (?, ?, ?, ?, ?)')
               ->execute([$key, $name, $price, $active ? 1 : 0, date('Y-m-d H:i:s')]);
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function user_balance(int $userId): int
{
    $db = repdoc_db();
    if (!$db) return 0;
    try {
        $st = $db->prepare('SELECT balance FROM users WHERE id = ?');
        $st->execute([$userId]);
        $v = $st->fetchColumn();
        return $v === false ? 0 : (int) $v;
    } catch (Throwable $e) {
        return 0;
    }
}

function log_usage(int $userId, string $toolKey, string $status, string $detail = ''): void
{
    $db = repdoc_db();
    if (!$db) return;
    try {
        $db->prepare('INSERT INTO usage_log (user_id, tool_key, status, detail, created_at) VALUES (?, ?, ?, ?, ?)')
           ->execute([$userId, $toolKey, $status, $detail, date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {}
}

/**
 * Log one generated document with ALL submitted info.
 * Quick columns (ref/dob/photo/signature) power the admin list;
 * $data keeps every form field as JSON so nothing is lost.
 */
function log_document(string $toolKey, string $ref = '', string $dob = '', string $photo = '', string $signature = '', array $data = [], string $certNo = '', array $office = []): int
{
    $user = current_user();
    if ($user === null) return 0;
    $db = repdoc_db();
    if (!$db) return 0;
    try {
        $json = $data ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $officeJson = $office ? json_encode($office, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $db->prepare('INSERT INTO document_logs (user_id, tool_key, ref, dob, photo, signature, data, cert_no, status, office, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
           ->execute([$user['id'], $toolKey, $ref, $dob, $photo, $signature, $json, $certNo, 'valid', $officeJson, date('Y-m-d H:i:s')]);
        return (int) $db->lastInsertId();
    } catch (Throwable $e) {}
    return 0;
}

/**
 * Load a document-log row for a PDF re-download.
 * Admins may reload any entry; UDC operators only their own generated records.
 */
function repdoc_admin_document_log(int $id): ?array
{
    if ($id <= 0 || !is_logged_in()) return null;
    $db = repdoc_db();
    if (!$db) return null;
    try {
        $st = $db->prepare('SELECT * FROM document_logs WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!is_array($row)) return null;
        if (is_admin()) return $row;
        $user = current_user();
        if ($user !== null && is_udc() && (int) $row['user_id'] === (int) $user['id']) {
            return $row;
        }
        return null;
    } catch (Throwable $e) {
        return null;
    }
}

/** True when the current user is an approved entrepreneur (UDC office operator). */
function is_udc(): bool
{
    $user = current_user();
    if ($user === null || ($user['email'] ?? '') === '') return false;
    $db = repdoc_db();
    if (!$db) return false;
    try {
        $st = $db->prepare("SELECT COUNT(*) FROM entrepreneur_apps WHERE email = ? AND status = 'approved'");
        $st->execute([$user['email']]);
        return (int) $st->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * True when the current user may open the UDC document archive.
 * Admins always can; UDC users need a per-application grant from the admin
 * panel (entrepreneur_apps.archive_access).
 */
function has_archive_access(): bool
{
    if (is_admin()) return true;

    $user = current_user();
    if ($user === null || ($user['email'] ?? '') === '') return false;

    $db = repdoc_db();
    if (!$db) return false;

    try {
        $st = $db->prepare("SELECT COUNT(*) FROM entrepreneur_apps WHERE email = ? AND status = 'approved' AND archive_access = 1");
        $st->execute([$user['email']]);
        return (int) $st->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * True when the current user may open the birth record search tool.
 * Admins always can; UDC users need a per-application grant from the admin
 * panel (entrepreneur_apps.birth_search_access).
 */
function has_birth_search_access(): bool
{
    if (is_admin()) return true;

    $user = current_user();
    if ($user === null || ($user['email'] ?? '') === '') return false;

    $db = repdoc_db();
    if (!$db) return false;

    try {
        $st = $db->prepare("SELECT COUNT(*) FROM entrepreneur_apps WHERE email = ? AND status = 'approved' AND birth_search_access = 1");
        $st->execute([$user['email']]);
        return (int) $st->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/** This operator's office profile, or defaults when not set yet. */
function office_profile(?int $userId = null): array
{
    $out = [
        'office_type' => 'union', 'office_name' => '', 'office_name_en' => '',
        'chairman_name' => '', 'chairman_name_en' => '',
        'upazila' => '', 'upazila_en' => '', 'district' => '', 'district_en' => '',
        'union_code' => '', 'postcode' => '', 'phone' => '', 'email' => '', 'website' => '',
        'logo_path' => '', 'stamp_path' => '',
    ];
    if ($userId === null) {
        $user = current_user();
        if ($user === null) return $out;
        $userId = $user['id'];
    }
    $db = repdoc_db();
    if (!$db) return $out;
    try {
        $st = $db->prepare('SELECT office_type, office_name, office_name_en, chairman_name, chairman_name_en, upazila, upazila_en, district, district_en, union_code, postcode, phone, email, website, logo_path, stamp_path FROM office_profiles WHERE user_id = ?');
        $st->execute([$userId]);
        $row = $st->fetch();
        if ($row) {
            foreach (array_keys($out) as $k) {
                if (isset($row[$k]) && $row[$k] !== '') $out[$k] = (string) $row[$k];
            }
        }
    } catch (Throwable $e) {}
    return $out;
}

/** Save this operator's office profile (insert or update). */
function save_office_profile(int $userId, array $profile): bool
{
    $db = repdoc_db();
    if (!$db) return false;
    $type = in_array($profile['office_type'] ?? '', ['union', 'municipality', 'city_corporation'], true)
        ? (string) $profile['office_type'] : 'union';
    $vals = [
        $userId, $type,
        (string) ($profile['office_name'] ?? ''), (string) ($profile['office_name_en'] ?? ''),
        (string) ($profile['chairman_name'] ?? ''), (string) ($profile['chairman_name_en'] ?? ''),
        (string) ($profile['upazila'] ?? ''), (string) ($profile['upazila_en'] ?? ''),
        (string) ($profile['district'] ?? ''), (string) ($profile['district_en'] ?? ''),
        substr(preg_replace('/\D/', '', (string) ($profile['union_code'] ?? '')) ?? '', 0, 7),
        (string) ($profile['postcode'] ?? ''), (string) ($profile['phone'] ?? ''),
        (string) ($profile['email'] ?? ''), (string) ($profile['website'] ?? ''),
        (string) ($profile['logo_path'] ?? ''), (string) ($profile['stamp_path'] ?? ''),
        date('Y-m-d H:i:s'),
    ];
    try {
        $mysql = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
        if ($mysql) {
            $db->prepare('INSERT INTO office_profiles (user_id, office_type, office_name, office_name_en, chairman_name, chairman_name_en, upazila, upazila_en, district, district_en, union_code, postcode, phone, email, website, logo_path, stamp_path, updated_at)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                          ON DUPLICATE KEY UPDATE office_type = VALUES(office_type), office_name = VALUES(office_name),
                          office_name_en = VALUES(office_name_en), chairman_name = VALUES(chairman_name),
                          chairman_name_en = VALUES(chairman_name_en), upazila = VALUES(upazila),
                          upazila_en = VALUES(upazila_en), district = VALUES(district), district_en = VALUES(district_en),
                          union_code = VALUES(union_code), postcode = VALUES(postcode), phone = VALUES(phone),
                          email = VALUES(email), website = VALUES(website), logo_path = VALUES(logo_path),
                          stamp_path = VALUES(stamp_path), updated_at = VALUES(updated_at)')->execute($vals);
        } else {
            $db->prepare('INSERT INTO office_profiles (user_id, office_type, office_name, office_name_en, chairman_name, chairman_name_en, upazila, upazila_en, district, district_en, union_code, postcode, phone, email, website, logo_path, stamp_path, updated_at)
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                          ON CONFLICT(user_id) DO UPDATE SET office_type = excluded.office_type, office_name = excluded.office_name,
                          office_name_en = excluded.office_name_en, chairman_name = excluded.chairman_name,
                          chairman_name_en = excluded.chairman_name_en, upazila = excluded.upazila,
                          upazila_en = excluded.upazila_en, district = excluded.district, district_en = excluded.district_en,
                          union_code = excluded.union_code, postcode = excluded.postcode, phone = excluded.phone,
                          email = excluded.email, website = excluded.website, logo_path = excluded.logo_path,
                          stamp_path = excluded.stamp_path, updated_at = excluded.updated_at')->execute($vals);
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Seed Bangladesh geo tables once from the bundled JSON dataset. */
function repdoc_seed_geo(): bool
{
    static $done = false;
    if ($done) return true;
    $done = true;

    $db = repdoc_db();
    if (!$db) return false;

    $dir = REPDOC_ROOT . DIRECTORY_SEPARATOR . 'genaretor' . DIRECTORY_SEPARATOR . 'prottoyon' . DIRECTORY_SEPARATOR . 'geo' . DIRECTORY_SEPARATOR;
    $load = static function (string $file) use ($dir): array {
        $raw = @file_get_contents($dir . $file);
        if ($raw === false) return [];
        $json = json_decode($raw, true);
        if (!is_array($json)) return [];
        foreach ($json as $entry) {
            if (is_array($entry) && isset($entry['data']) && is_array($entry['data'])) return $entry['data'];
        }
        // Flat array format (municipalities.json).
        if (isset($json[0]) && is_array($json[0]) && isset($json[0]['id'])) return $json;
        return [];
    };
    $countOf = static function (string $table) use ($db): int {
        try {
            return (int) $db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        } catch (Throwable $e) {
            return -1;
        }
    };

    try {
        $db->beginTransaction();
        if ($countOf('geo_divisions') === 0) {
        $st = $db->prepare('INSERT INTO geo_divisions (id, name_en, name_bn) VALUES (?, ?, ?)');
        foreach ($load('divisions.json') as $r) {
            $st->execute([(int) ($r['id'] ?? 0), (string) ($r['name'] ?? ''), (string) ($r['bn_name'] ?? '')]);
        }
        }
        if ($countOf('geo_districts') === 0) {
        $st = $db->prepare('INSERT INTO geo_districts (id, division_id, name_en, name_bn) VALUES (?, ?, ?, ?)');
        foreach ($load('districts.json') as $r) {
            $st->execute([(int) ($r['id'] ?? 0), (int) ($r['division_id'] ?? 0), (string) ($r['name'] ?? ''), (string) ($r['bn_name'] ?? '')]);
        }
        }
        if ($countOf('geo_upazilas') === 0) {
        $st = $db->prepare('INSERT INTO geo_upazilas (id, district_id, name_en, name_bn) VALUES (?, ?, ?, ?)');
        foreach ($load('upazilas.json') as $r) {
            $st->execute([(int) ($r['id'] ?? 0), (int) ($r['district_id'] ?? 0), (string) ($r['name'] ?? ''), (string) ($r['bn_name'] ?? '')]);
        }
        }
        if ($countOf('geo_unions') === 0) {
        $st = $db->prepare('INSERT INTO geo_unions (id, upazila_id, name_en, name_bn) VALUES (?, ?, ?, ?)');
        foreach ($load('unions.json') as $r) {
            $st->execute([(int) ($r['id'] ?? 0), (int) ($r['upazilla_id'] ?? 0), (string) ($r['name'] ?? ''), (string) ($r['bn_name'] ?? '')]);
        }
        }
        if ($countOf('geo_municipalities') === 0) {
        $st = $db->prepare('INSERT INTO geo_municipalities (id, district_id, name_en, name_bn) VALUES (?, ?, ?, ?)');
        foreach ($load('municipalities.json') as $r) {
            $st->execute([(int) ($r['id'] ?? 0), (int) ($r['district_id'] ?? 0), (string) ($r['name'] ?? ''), (string) ($r['bn_name'] ?? '')]);
        }
        }
        if ($countOf('geo_city_corporations') === 0) {
        $st = $db->prepare('INSERT INTO geo_city_corporations (id, district_id, name_en, name_bn) VALUES (?, ?, ?, ?)');
        foreach ($load('city_corporations.json') as $r) {
            $st->execute([(int) ($r['id'] ?? 0), (int) ($r['district_id'] ?? 0), (string) ($r['name'] ?? ''), (string) ($r['bn_name'] ?? '')]);
        }
        }
        $db->commit();
        return true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return false;
    }
}

/** Write a ledger row. Must be called inside the surrounding transaction. */
function repdoc_ledger_insert(PDO $db, int $userId, int $delta, int $balanceAfter, string $toolKey, string $reason, string $ref, int $actorId): void
{
    $db->prepare('INSERT INTO transactions (user_id, delta, balance_after, tool_key, reason, ref, actor_id, created_at)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
       ->execute([$userId, $delta, $balanceAfter, $toolKey, $reason, $ref, $actorId, date('Y-m-d H:i:s')]);
}

/**
 * Charge a user for one use of a tool. Atomic: the balance can never go negative.
 *
 * @return array{ok:bool,charged:int,balance:int,reason:string,message:string}
 */
function charge_tool(string $toolKey, string $ref = ''): array
{
    $user = current_user();
    if ($user === null) {
        return ['ok' => false, 'charged' => 0, 'balance' => 0, 'reason' => 'auth', 'message' => 'লগইন প্রয়োজন।'];
    }

    $userId  = $user['id'];
    $balance = user_balance($userId);

    // A tool switched Off in the admin panel (admin/tool-*.php, the Active
    // switch) refuses to run — admins included, because that switch is the
    // maintenance/close switch for the tool.
    $toolRow = tool_prices()[$toolKey] ?? null;
    if ($toolRow !== null && (int) $toolRow['active'] !== 1) {
        log_usage($userId, $toolKey, 'denied_inactive', 'tool-off');
        return [
            'ok'      => false,
            'charged' => 0,
            'balance' => $balance,
            'reason'  => 'inactive',
            'message' => 'এই টুলটি বর্তমানে বন্ধ আছে। Admin → Tools থেকে আবার চালু করা যাবে।',
        ];
    }

    // Admins are never charged.
    if (is_admin()) {
        log_usage($userId, $toolKey, 'ok', 'admin-free');
        return ['ok' => true, 'charged' => 0, 'balance' => $balance, 'reason' => 'admin', 'message' => ''];
    }

    // An active subscription covers every generator — no per-use charge
    // (src/subscription.php; loaded at the end of this file).
    if (user_has_active_subscription($userId)) {
        log_usage($userId, $toolKey, 'ok', 'subscription');
        return ['ok' => true, 'charged' => 0, 'balance' => $balance, 'reason' => 'subscription', 'message' => ''];
    }

    $price = tool_price($toolKey);

    // A price of 0 means the tool is free — no ledger noise.
    if ($price <= 0) {
        log_usage($userId, $toolKey, 'ok', 'free');
        return ['ok' => true, 'charged' => 0, 'balance' => $balance, 'reason' => 'free', 'message' => ''];
    }

    // Subscription-only mode (admin switch, after balance migration):
    // without an active subscription the generator stays locked even
    // when the user still holds credit balance.
    if (repdoc_subscription_only()) {
        log_usage($userId, $toolKey, 'denied_subscription', 'no-subscription');
        return [
            'ok'      => false,
            'charged' => 0,
            'balance' => $balance,
            'reason'  => 'subscription',
            'message' => 'এই টুলটি এখন সাবস্ক্রিপশন-ভিত্তিক। সাবস্ক্রিপশন কিনতে: ' . repdoc_url('public/subscribe/'),
        ];
    }

    $db = repdoc_db();
    if (!$db) {
        log_usage($userId, $toolKey, 'error', 'db-unavailable');
        return ['ok' => false, 'charged' => 0, 'balance' => 0, 'reason' => 'db', 'message' => 'ডেটাবেস unavailable।'];
    }

    // Idempotency: a repeated ref (e.g. a retried generation) is not charged twice.
    if ($ref !== '') {
        try {
            $st = $db->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = ? AND ref = ?');
            $st->execute([$userId, $ref]);
            if ((int) $st->fetchColumn() > 0) {
                log_usage($userId, $toolKey, 'ok', 'duplicate-ref:' . $ref);
                return ['ok' => true, 'charged' => 0, 'balance' => $balance, 'reason' => 'duplicate', 'message' => ''];
            }
        } catch (Throwable $e) {}
    }

    try {
        $db->beginTransaction();

        // Conditional UPDATE = the "insufficient funds" check and the debit in one step.
        $st = $db->prepare('UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?');
        $st->execute([$price, $userId, $price]);

        if ($st->rowCount() === 0) {
            $db->rollBack();
            log_usage($userId, $toolKey, 'denied_insufficient', 'need:' . $price . ' have:' . $balance);
            return [
                'ok'      => false,
                'charged' => 0,
                'balance' => $balance,
                'reason'  => 'insufficient',
                'message' => 'ব্যালেন্স পর্যাপ্ত নয় — প্রয়োজন ' . $price . ', আছে ' . $balance . '।',
            ];
        }

        $st2 = $db->prepare('SELECT balance FROM users WHERE id = ?');
        $st2->execute([$userId]);
        $after = (int) $st2->fetchColumn();

        repdoc_ledger_insert($db, $userId, -$price, $after, $toolKey, 'tool-use', $ref, 0);
        $db->commit();

        log_usage($userId, $toolKey, 'ok', 'charged:' . $price);
        return ['ok' => true, 'charged' => $price, 'balance' => $after, 'reason' => 'charged', 'message' => ''];
    } catch (Throwable $ex) {
        if ($db->inTransaction()) $db->rollBack();
        log_usage($userId, $toolKey, 'error', 'charge-failed');
        return ['ok' => false, 'charged' => 0, 'balance' => $balance, 'reason' => 'error', 'message' => 'চার্জ করা যায়নি।'];
    }
}

/**
 * Admin credit/debit adjustment.
 *
 * @return array{ok:bool,balance:int,message:string}
 */
function adjust_balance(int $userId, int $delta, string $reason, int $actorId = 0): array
{
    $db = repdoc_db();
    if (!$db) return ['ok' => false, 'balance' => 0, 'message' => 'Database unavailable.'];
    if ($delta === 0) return ['ok' => false, 'balance' => user_balance($userId), 'message' => 'Amount cannot be zero.'];

    try {
        $db->beginTransaction();

        // Conditional UPDATE also blocks a manual debit below zero.
        if ($delta < 0) {
            $st = $db->prepare('UPDATE users SET balance = balance + ? WHERE id = ? AND balance >= ?');
            $st->execute([$delta, $userId, abs($delta)]);
            if ($st->rowCount() === 0) {
                $db->rollBack();
                return ['ok' => false, 'balance' => user_balance($userId), 'message' => 'Balance cannot go below zero.'];
            }
        } else {
            $db->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$delta, $userId]);
        }

        $st2 = $db->prepare('SELECT balance FROM users WHERE id = ?');
        $st2->execute([$userId]);
        $after = (int) $st2->fetchColumn();

        repdoc_ledger_insert($db, $userId, $delta, $after, '', $reason, '', $actorId);
        $db->commit();

        return ['ok' => true, 'balance' => $after, 'message' => 'Balance updated.'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['ok' => false, 'balance' => user_balance($userId), 'message' => 'Could not update.'];
    }
}

/** Ledger rows for one user (or everyone when $userId is null). */
function ledger(int $limit = 50, ?int $userId = null): array
{
    $db = repdoc_db();
    if (!$db) return [];
    $limit = max(1, min(500, $limit));

    try {
        if ($userId === null) {
            $st = $db->prepare('SELECT t.*, u.fullname, u.email FROM transactions t
                                LEFT JOIN users u ON u.id = t.user_id
                                ORDER BY t.id DESC LIMIT ' . $limit);
            $st->execute();
        } else {
            $st = $db->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit);
            $st->execute([$userId]);
        }
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

require_once __DIR__ . '/prottoyon.php';
require_once __DIR__ . '/prottoyon_certificate.php';
require_once __DIR__ . '/subscription.php';
