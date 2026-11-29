<?php
declare(strict_types=1);

/**
 * Repdoc — PUBLIC Pdf Tools (free, no login): tool definitions, private
 * job storage, the Python runner and the token download.
 *
 * Separate from the gated operator converters in src/pdf_tools.php
 * (those stay subscription-only). The engine is love/pytools/pdftool.py
 * (PyMuPDF), already installed on the host for the gated tools.
 *
 * Privacy: uploads live only in love/uploads/pdf-public/<job>/, the
 * result is downloadable for 10 minutes after the first download
 * (token URL), and leftovers are purged after an hour. Nothing is
 * listed or kept.
 */

function pdf_pub_categories(): array
{
    return [
        'organize' => 'PDF সাজানো',
        'optimize' => 'অপ্টিমাইজ',
        'convert'  => 'কনভার্ট',
        'edit'     => 'এডিট',
        'security' => 'সিকিউরিটি',
    ];
}

/**
 * Tool definitions. 'input' is pdf (one PDF), pdfs (2–10 PDFs) or
 * images (1–10 JPG/PNG). 'fields' drive both the form and validation;
 * field types: text, select (choices value=>label), number (min/max).
 */
function pdf_pub_defs(): array
{
    $pagesField = ['name' => 'pages', 'label' => 'পৃষ্ঠা (যেমন: 1-3,5)', 'type' => 'text', 'required' => true, 'hint' => 'পৃষ্ঠা নম্বর ১ থেকে শুরু'];
    return [
        'merge' => [
            'tool' => 'merge', 'cat' => 'organize', 'input' => 'pdfs',
            'title' => 'PDF মার্জ', 'en' => 'Merge PDF',
            'desc' => 'একাধিক PDF ফাইলকে একটানা এক ফাইলে জোড়া দিন — যে ক্রমে আপলোড করবেন, সেই ক্রমেই পৃষ্ঠা সাজানো হবে।',
            'fields' => [],
        ],
        'split' => [
            'tool' => 'split', 'cat' => 'organize', 'input' => 'pdf',
            'title' => 'PDF স্প্লিট', 'en' => 'Split PDF',
            'desc' => 'একটি PDF-কে প্রতি পৃষ্ঠায় আলাদা ফাইলে, অথবা নিজের ঠিক করা রেঞ্জ অনুযায়ী ভাগ করুন।',
            'fields' => [
                ['name' => 'mode', 'label' => 'ভাগের ধরন', 'type' => 'select', 'choices' => ['each' => 'প্রতি পৃষ্ঠা আলাদা ফাইল', 'ranges' => 'রেঞ্জ অনুযায়ী'], 'def' => 'each'],
                ['name' => 'ranges', 'label' => 'রেঞ্জ (যেমন: 1-3,4-6)', 'type' => 'text', 'required' => false, 'hint' => 'শুধু "রেঞ্জ অনুযায়ী" বেছে নিলে লাগবে'],
            ],
        ],
        'extract-pages' => [
            'tool' => 'extract-pages', 'cat' => 'organize', 'input' => 'pdf',
            'title' => 'পৃষ্ঠা বের করুন', 'en' => 'Extract Pages',
            'desc' => 'PDF থেকে শুধু দরকারি পৃষ্ঠাগুলো নিয়ে নতুন একটি PDF বানান।',
            'fields' => [$pagesField],
        ],
        'remove-pages' => [
            'tool' => 'remove-pages', 'cat' => 'organize', 'input' => 'pdf',
            'title' => 'পৃষ্ঠা মুছুন', 'en' => 'Remove Pages',
            'desc' => 'PDF থেকে অদরকারি পৃষ্ঠাগুলো বাদ দিয়ে হালকা নতুন ফাইল নিন।',
            'fields' => [$pagesField],
        ],
        'organize' => [
            'tool' => 'organize', 'cat' => 'organize', 'input' => 'pdf',
            'title' => 'পৃষ্ঠা সাজান', 'en' => 'Organize PDF',
            'desc' => 'পৃষ্ঠাগুলো নিজের পছন্দের ক্রমে সাজান — যেমন 3,1,2 লিখলে তৃতীয় পৃষ্ঠা প্রথমে আসবে।',
            'fields' => [
                ['name' => 'order', 'label' => 'নতুন ক্রম (যেমন: 3,1,2)', 'type' => 'text', 'required' => true, 'hint' => 'সব পৃষ্ঠার নম্বর কমা দিয়ে লিখুন'],
            ],
        ],
        'compress' => [
            'tool' => 'compress', 'cat' => 'optimize', 'input' => 'pdf',
            'title' => 'PDF কমপ্রেস', 'en' => 'Compress PDF',
            'desc' => 'PDF-এর সাইজ কমান — ছবি অপ্টিমাইজ করে ও অদরকারি ডেটা ঝেড়ে। ইমেইল বা আপলোডের জন্য উপযোগী।',
            'fields' => [
                ['name' => 'level', 'label' => 'কমপ্রেসনের মাত্রা', 'type' => 'select', 'choices' => ['low' => 'কম (মান প্রায় একই)', 'medium' => 'মাঝারি (ব্যালান্সড)', 'high' => 'বেশি (সবচেয়ে ছোট সাইজ)'], 'def' => 'medium'],
            ],
        ],
        'repair' => [
            'tool' => 'repair', 'cat' => 'optimize', 'input' => 'pdf',
            'title' => 'PDF রিপেয়ার', 'en' => 'Repair PDF',
            'desc' => 'নষ্ট বা খুলতে-না-পারা PDF যতটা সম্ভব সারিয়ে নতুন ফাইল হিসেবে নিন।',
            'fields' => [],
        ],
        'pdf-to-jpg' => [
            'tool' => 'pdf-to-jpg', 'cat' => 'convert', 'input' => 'pdf',
            'title' => 'PDF থেকে JPG', 'en' => 'PDF to JPG',
            'desc' => 'PDF-এর প্রতি পৃষ্ঠাকে JPG ছবি বানান, অথবা PDF-এর ভেতরের আসল ছবিগুলো বের করে নিন।',
            'fields' => [
                ['name' => 'mode', 'label' => 'ধরন', 'type' => 'select', 'choices' => ['pages' => 'প্রতি পৃষ্ঠা ছবি হিসেবে', 'images' => 'ভেতরের ছবিগুলো বের করুন'], 'def' => 'pages'],
                ['name' => 'dpi', 'label' => 'ছবির মান (DPI)', 'type' => 'select', 'choices' => ['100' => '১০০ — ছোট সাইজ', '150' => '১৫০ — সাধারণ', '200' => '২০০ — ভালো', '300' => '৩০০ — প্রিন্টের জন্য'], 'def' => '150'],
            ],
        ],
        'jpg-to-pdf' => [
            'tool' => 'jpg-to-pdf', 'cat' => 'convert', 'input' => 'images',
            'title' => 'JPG থেকে PDF', 'en' => 'JPG to PDF',
            'desc' => 'এক বা একাধিক ছবি (JPG/PNG) দিয়ে একটানা PDF বানান — স্ক্যান করা কাগজ জমা দেওয়ার জন্য উপযোগী।',
            'fields' => [
                ['name' => 'margin', 'label' => 'পৃষ্ঠার মার্জিন', 'type' => 'select', 'choices' => ['0' => 'মার্জিন ছাড়া', '24' => 'ছোট', '36' => 'মাঝারি', '48' => 'বড়'], 'def' => '24'],
            ],
        ],
        'rotate' => [
            'tool' => 'rotate', 'cat' => 'edit', 'input' => 'pdf',
            'title' => 'PDF রোটেট', 'en' => 'Rotate PDF',
            'desc' => 'উল্টো বা পাশ-ফেরানো পৃষ্ঠাগুলো সোজা করুন — সব পৃষ্ঠা বা বেছে নেওয়া পৃষ্ঠায়।',
            'fields' => [
                ['name' => 'degrees', 'label' => 'ঘোরানোর কোণ', 'type' => 'select', 'choices' => ['90' => '৯০° ডানদিকে', '180' => '১৮০° উল্টে', '270' => '২৭০° বামদিকে'], 'def' => '90'],
                ['name' => 'pages', 'label' => 'পৃষ্ঠা (ফাঁকা রাখলে সব)', 'type' => 'text', 'required' => false, 'hint' => 'যেমন: 1-3,5'],
            ],
        ],
        'watermark' => [
            'tool' => 'watermark', 'cat' => 'edit', 'input' => 'pdf',
            'title' => 'ওয়াটারমার্ক', 'en' => 'Watermark',
            'desc' => 'প্রতি পৃষ্ঠায় হালকা আড়াআড়ি লেখা বসান — দোকানের নাম বা "কপি" জাতীয় স্ট্যাম্পের জন্য।',
            'fields' => [
                ['name' => 'text', 'label' => 'ওয়াটারমার্কের লেখা (ইংরেজি)', 'type' => 'text', 'required' => true, 'hint' => 'যেমন: Rahim Computer'],
                ['name' => 'opacity', 'label' => 'ঘনত্ব', 'type' => 'select', 'choices' => ['0.1' => 'খুব হালকা', '0.15' => 'হালকা', '0.25' => 'মাঝারি'], 'def' => '0.15'],
                ['name' => 'angle', 'label' => 'কোণ', 'type' => 'select', 'choices' => ['30' => '৩০°', '45' => '৪৫°', '60' => '৬০°'], 'def' => '45'],
                ['name' => 'size', 'label' => 'লেখার সাইজ', 'type' => 'number', 'min' => 20, 'max' => 96, 'def' => '48'],
            ],
        ],
        'page-numbers' => [
            'tool' => 'page-numbers', 'cat' => 'edit', 'input' => 'pdf',
            'title' => 'পৃষ্ঠা নম্বর', 'en' => 'Page Numbers',
            'desc' => 'PDF-এর প্রতি পৃষ্ঠায় ক্রমিক পৃষ্ঠা নম্বর বসান।',
            'fields' => [
                ['name' => 'position', 'label' => 'অবস্থান', 'type' => 'select', 'choices' => ['bottom-center' => 'নিচে মাঝখানে', 'bottom-right' => 'নিচে ডানদিকে', 'bottom-left' => 'নিচে বামদিকে'], 'def' => 'bottom-center'],
                ['name' => 'start', 'label' => 'শুরুর নম্বর', 'type' => 'number', 'min' => 0, 'max' => 9999, 'def' => '1'],
                ['name' => 'size', 'label' => 'লেখার সাইজ', 'type' => 'number', 'min' => 8, 'max' => 24, 'def' => '11'],
            ],
        ],
        'crop' => [
            'tool' => 'crop', 'cat' => 'edit', 'input' => 'pdf',
            'title' => 'PDF ক্রপ', 'en' => 'Crop PDF',
            'desc' => 'প্রতি পৃষ্ঠার চারপাশের অতিরিক্ত সাদা মার্জিন শতাংশ অনুযায়ী কেটে ফেলুন।',
            'fields' => [
                ['name' => 'left', 'label' => 'বাম (%)', 'type' => 'number', 'min' => 0, 'max' => 40, 'def' => '0'],
                ['name' => 'top', 'label' => 'উপর (%)', 'type' => 'number', 'min' => 0, 'max' => 40, 'def' => '0'],
                ['name' => 'right', 'label' => 'ডান (%)', 'type' => 'number', 'min' => 0, 'max' => 40, 'def' => '0'],
                ['name' => 'bottom', 'label' => 'নিচ (%)', 'type' => 'number', 'min' => 0, 'max' => 40, 'def' => '0'],
            ],
        ],
        'unlock' => [
            'tool' => 'unlock', 'cat' => 'security', 'input' => 'pdf',
            'title' => 'PDF আনলক', 'en' => 'Unlock PDF',
            'desc' => 'পাসওয়ার্ড জানা থাকলে PDF থেকে পাসওয়ার্ড সুরক্ষা তুলে ফেলুন।',
            'fields' => [
                ['name' => 'password', 'label' => 'PDF-এর পাসওয়ার্ড', 'type' => 'text', 'required' => false, 'hint' => 'পাসওয়ার্ড না থাকলে ফাঁকা রাখুন'],
            ],
        ],
        'protect' => [
            'tool' => 'protect', 'cat' => 'security', 'input' => 'pdf',
            'title' => 'PDF প্রোটেক্ট', 'en' => 'Protect PDF',
            'desc' => 'PDF-তে পাসওয়ার্ড বসান — পাসওয়ার্ড ছাড়া ফাইল খোলা যাবে না।',
            'fields' => [
                ['name' => 'user_password', 'label' => 'নতুন পাসওয়ার্ড', 'type' => 'text', 'required' => true],
                ['name' => 'owner_password', 'label' => 'মালিকের পাসওয়ার্ড (ঐচ্ছিক)', 'type' => 'text', 'required' => false],
            ],
        ],
    ];
}

/** Promo band for the public catalog pages (officefiles/offlinefiles). */
function repdoc_pdf_tools_promo_html(): string
{
    $chips = '';
    foreach (['merge' => 'PDF মার্জ', 'compress' => 'কমপ্রেস', 'split' => 'স্প্লিট', 'pdf-to-jpg' => 'PDF → JPG', 'jpg-to-pdf' => 'JPG → PDF', 'protect' => 'প্রোটেক্ট'] as $s => $t) {
        $chips .= '<a href="' . e(repdoc_url('pdf-tools/' . $s . '/')) . '" style="background:#fff;border:1px solid #C9D6F2;color:#1E4FE0;border-radius:999px;padding:7px 14px;text-decoration:none;font-weight:600;font-size:14.5px">' . e($t) . '</a>';
    }
    return '<section aria-label="Pdf Tools" style="padding:6px 0 26px"><div class="container">'
        . '<div style="background:#EEF3FF;border:1px solid #C9D6F2;border-radius:18px;padding:20px;display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between">'
        . '<div style="max-width:520px"><h2 style="margin:0 0 6px;font-size:21px">Pdf Tools — ফ্রি অনলাইন PDF টুলস</h2>'
        . '<p style="margin:0;color:#45536E">ডাউনলোড করা ফাইল নিয়ে কাজ বাকি? মার্জ, কমপ্রেস, কনভার্টসহ ১৫টি টুল — লগইন ছাড়াই ফ্রি, ফাইল জমা থাকে না।</p></div>'
        . '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">' . $chips
        . '<a href="' . e(repdoc_url('pdf-tools/')) . '" style="background:#1E4FE0;color:#fff;border-radius:999px;padding:9px 18px;text-decoration:none;font-weight:600">সব টুল →</a>'
        . '</div></div></div></section>';
}

function pdf_pub_max_bytes(): int
{
    return 25 * 1024 * 1024; // 25 MB per file (approved plan cap)
}

function pdf_pub_jobs_dir(): string
{
    return pdf_tools_root() . '/love/uploads/pdf-public';
}

function pdf_pub_job_dir(string $jobId): ?string
{
    if (!preg_match('/^[a-f0-9]{16}$/', $jobId)) return null;
    $dir = pdf_pub_jobs_dir() . '/' . $jobId;
    return is_dir($dir) ? $dir : null;
}

function pdf_pub_cleanup(): void
{
    $base = pdf_pub_jobs_dir();
    if (!is_dir($base)) return;
    $cutoff = time() - 3600;
    foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
        if ((int) @filemtime($dir) < $cutoff) pdf_tools_rrmdir($dir);
    }
}

/**
 * Validate + store guest uploads in a fresh private job folder.
 * $files is one $_FILES entry (single or multi). Returns
 * [ok, job_id, token, error].
 */
function pdf_pub_store(string $slug, array $files): array
{
    $defs = pdf_pub_defs();
    $def = $defs[$slug];
    $kind = $def['input'];

    // Normalise $_FILES shape to a list.
    $list = [];
    if (isset($files['name']) && is_array($files['name'])) {
        foreach ($files['name'] as $i => $n) {
            $list[] = ['name' => $n, 'tmp_name' => $files['tmp_name'][$i] ?? '', 'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE, 'size' => $files['size'][$i] ?? 0];
        }
    } elseif (isset($files['name'])) {
        $list[] = $files;
    }
    $list = array_values(array_filter($list, static fn($f) => (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE));
    if ($list === []) return ['ok' => false, 'error' => 'কোনো ফাইল পাওয়া যায়নি।'];

    $min = $kind === 'pdfs' ? 2 : 1;
    $max = $kind === 'pdf' ? 1 : 10;
    if (count($list) < $min) return ['ok' => false, 'error' => 'এই টুলে অন্তত ' . repdoc_bn_digits((string) $min) . 'টি ফাইল লাগবে।'];
    if (count($list) > $max) return ['ok' => false, 'error' => 'একবারে সর্বোচ্চ ' . repdoc_bn_digits((string) $max) . 'টি ফাইল দেওয়া যাবে।'];

    pdf_pub_cleanup();
    $jobId = bin2hex(random_bytes(8));
    $dir = pdf_pub_jobs_dir() . '/' . $jobId;
    if (!@mkdir($dir . '/in', 0770, true) && !is_dir($dir . '/in')) {
        return ['ok' => false, 'error' => 'সার্ভারে জায়গা তৈরি করা যায়নি।'];
    }
    $names = [];
    $total = 0;
    foreach ($list as $i => $f) {
        if ((int) ($f['error'] ?? 1) !== UPLOAD_ERR_OK) { pdf_tools_rrmdir($dir); return ['ok' => false, 'error' => 'ফাইল আপলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।']; }
        $size = (int) ($f['size'] ?? 0);
        if ($size <= 0) { pdf_tools_rrmdir($dir); return ['ok' => false, 'error' => 'একটি ফাইল খালি।']; }
        if ($size > pdf_pub_max_bytes()) { pdf_tools_rrmdir($dir); return ['ok' => false, 'error' => 'প্রতি ফাইল সর্বোচ্চ ২৫ MB হতে পারবে।']; }
        $total += $size;
        if ($total > 60 * 1024 * 1024) { pdf_tools_rrmdir($dir); return ['ok' => false, 'error' => 'সব ফাইল মিলিয়ে সর্বোচ্চ ৬০ MB।']; }
        $orig = (string) ($f['name'] ?? 'file');
        $head = '';
        $fh = @fopen((string) $f['tmp_name'], 'rb');
        if ($fh) { $head = (string) fread($fh, 8); fclose($fh); }
        if ($kind === 'images') {
            if (str_starts_with($head, "\xFF\xD8")) $ext = 'jpg';
            elseif (str_starts_with($head, "\x89PNG")) $ext = 'png';
            else { pdf_tools_rrmdir($dir); return ['ok' => false, 'error' => 'শুধুমাত্র JPG বা PNG ছবি দেওয়া যাবে।']; }
        } else {
            if (!str_starts_with($head, '%PDF-')) { pdf_tools_rrmdir($dir); return ['ok' => false, 'error' => 'ফাইলটি আসল PDF নয়।']; }
            $ext = 'pdf';
        }
        $stored = sprintf('%02d.%s', $i + 1, $ext);
        if (!move_uploaded_file((string) $f['tmp_name'], $dir . '/in/' . $stored)) {
            pdf_tools_rrmdir($dir);
            return ['ok' => false, 'error' => 'ফাইল সংরক্ষণ করা যায়নি।'];
        }
        $names[] = $orig;
    }
    $token = bin2hex(random_bytes(16));
    file_put_contents($dir . '/job.json', json_encode([
        'slug' => $slug, 'token' => $token, 'created' => time(), 'names' => $names,
    ], JSON_UNESCAPED_UNICODE));
    return ['ok' => true, 'job_id' => $jobId, 'token' => $token];
}

/** Validate the posted option fields for one tool. Returns [ok, options, engine, error]. */
function pdf_pub_options(string $slug, array $post): array
{
    $defs = pdf_pub_defs();
    $def = $defs[$slug];
    $engine = $def['tool'];
    $opts = [];
    foreach ($def['fields'] as $field) {
        $name = $field['name'];
        $raw = trim((string) ($post[$name] ?? ''));
        if ($field['type'] === 'select') {
            $choices = $field['choices'] ?? [];
            $val = array_key_exists($raw, $choices) ? $raw : (string) ($field['def'] ?? array_key_first($choices));
            // Numeric-looking choices (dpi, degrees, opacity…) go to the engine as numbers.
            $opts[$name] = is_numeric($val) ? $val + 0 : $val;
        } elseif ($field['type'] === 'number') {
            $num = $raw === '' ? (int) ($field['def'] ?? 0) : (int) $raw;
            $num = max((int) ($field['min'] ?? 0), min((int) ($field['max'] ?? PHP_INT_MAX), $num));
            $opts[$name] = $num;
        } else {
            if (!empty($field['required']) && $raw === '') {
                return ['ok' => false, 'error' => '"' . $field['label'] . '" ঘরটি পূরণ করুন।'];
            }
            $opts[$name] = mb_substr($raw, 0, 200);
        }
    }
    // split: ranges are required when mode=ranges.
    if ($slug === 'split' && ($opts['mode'] ?? '') === 'ranges' && trim((string) ($opts['ranges'] ?? '')) === '') {
        return ['ok' => false, 'error' => 'রেঞ্জ লিখুন (যেমন: 1-3,4-6)।'];
    }
    if ($slug !== 'split') unset($opts['ranges']);
    // pdf-to-jpg: mode=images switches the engine tool.
    if ($slug === 'pdf-to-jpg') {
        if (($opts['mode'] ?? '') === 'images') { $engine = 'extract-images'; }
        unset($opts['mode']);
        if ($engine === 'extract-images') unset($opts['dpi']);
    }
    // rotate: empty pages means all pages.
    if ($slug === 'rotate' && trim((string) ($opts['pages'] ?? '')) === '') $opts['pages'] = 'all';
    // protect: owner falls back to user password.
    if ($slug === 'protect' && trim((string) ($opts['owner_password'] ?? '')) === '') {
        $opts['owner_password'] = (string) ($opts['user_password'] ?? '');
    }
    return ['ok' => true, 'options' => $opts, 'engine' => $engine];
}

/**
 * Run the engine over a stored job. Returns
 * [ok, job_id, token, items (summary), error].
 */
function pdf_pub_run(string $slug, string $jobId, string $engine, array $options): array
{
    $dir = pdf_pub_job_dir($jobId);
    if ($dir === null) return ['ok' => false, 'error' => 'আপলোড করা ফাইল পাওয়া যায়নি। আবার আপলোড করুন।'];
    $status = pdf_tools_status();
    if (!$status['python'] || !$status['fitz_ok']) {
        return ['ok' => false, 'error' => 'টুলটি এখনো প্রস্তুত নয় — কিছুক্ষণ পরে আবার চেষ্টা করুন।'];
    }
    $inputs = glob($dir . '/in/*') ?: [];
    sort($inputs);
    if ($inputs === []) return ['ok' => false, 'error' => 'আপলোড করা ফাইল পাওয়া যায়নি।'];
    $outDir = $dir . '/out';
    @mkdir($outDir, 0770, true);

    $script = pdf_tools_py_dir() . '/pdftool.py';
    $env = 'PYTHONPATH=' . escapeshellarg(pdf_tools_libs_dir() . ':' . pdf_tools_py_dir());
    // The engine expects a JSON object — an empty PHP array encodes as [].
    $optionsJson = (string) json_encode($options === [] ? new stdClass : $options, JSON_UNESCAPED_UNICODE);
    $cmd = $env . ' timeout 110 python3 ' . escapeshellarg($script)
         . ' ' . escapeshellarg($engine)
         . ' --out ' . escapeshellarg($outDir)
         . ' --options ' . escapeshellarg($optionsJson)
         . ' ' . implode(' ', array_map('escapeshellarg', $inputs)) . ' 2>&1';
    $output = (string) shell_exec($cmd);
    $lines = array_values(array_filter(array_map('trim', explode("\n", $output))));
    $last = $lines !== [] ? (string) end($lines) : '';
    $res = json_decode($last, true);
    if (!is_array($res) || empty($res['ok']) || !is_array($res['outputs'] ?? null) || $res['outputs'] === []) {
        $engineError = is_array($res) ? (string) ($res['error'] ?? '') : '';
        $known = [
            'wrong password' => 'পাসওয়ার্ড ভুল — সঠিক পাসওয়ার্ড দিয়ে আবার চেষ্টা করুন।',
            'no images'      => 'এই PDF-তে কোনো ছবি পাওয়া যায়নি।',
        ];
        foreach ($known as $needle => $message) {
            if ($engineError !== '' && stripos($engineError, $needle) !== false) {
                return ['ok' => false, 'error' => $message];
            }
        }
        return ['ok' => false, 'error' => 'প্রসেস করা যায়নি — ফাইলটি এই টুলের উপযোগী কিনা যাচাই করুন।'];
    }
    $outputs = array_values(array_filter(array_map('basename', $res['outputs']), static fn($o) => is_file($outDir . '/' . $o)));
    if ($outputs === []) return ['ok' => false, 'error' => 'প্রসেস করা যায়নি — আবার চেষ্টা করুন।'];

    // Multiple outputs are bundled into one zip (python stdlib zipfile).
    $dlFile = $outputs[0];
    $dlName = $outputs[0];
    if (count($outputs) > 1) {
        $zipCmd = 'cd ' . escapeshellarg($outDir) . ' && python3 -m zipfile -c bundle.zip '
                . implode(' ', array_map('escapeshellarg', $outputs)) . ' 2>&1';
        shell_exec($zipCmd);
        if (is_file($outDir . '/bundle.zip')) {
            $dlFile = 'bundle.zip';
            $dlName = $slug . '-files.zip';
        }
    }
    $meta = json_decode((string) @file_get_contents($dir . '/job.json'), true) ?: [];
    $meta['download_file'] = $dlFile;
    $meta['download_name'] = $dlName;
    file_put_contents($dir . '/job.json', json_encode($meta, JSON_UNESCAPED_UNICODE));

    $info = is_array($res['info'] ?? null) ? $res['info'] : [];
    $items = [];
    if (isset($info['pages'])) $items[] = ['label' => 'পৃষ্ঠা', 'value' => (int) $info['pages']];
    if (isset($info['size_in'], $info['size_out'])) {
        $items[] = ['label' => 'আগের সাইজ', 'value' => pdf_pub_fmt_size((int) $info['size_in'])];
        $items[] = ['label' => 'নতুন সাইজ', 'value' => pdf_pub_fmt_size((int) $info['size_out'])];
    }
    $items[] = ['label' => 'তৈরি ফাইল', 'value' => count($outputs) > 1 ? repdoc_bn_digits((string) count($outputs)) . 'টি (ZIP)' : $dlName];
    return ['ok' => true, 'job_id' => $jobId, 'token' => (string) ($meta['token'] ?? ''), 'items' => $items];
}

function pdf_pub_fmt_size(int $bytes): string
{
    if ($bytes >= 1048576) return repdoc_bn_digits(number_format($bytes / 1048576, 1)) . ' MB';
    if ($bytes >= 1024) return repdoc_bn_digits((string) round($bytes / 1024)) . ' KB';
    return repdoc_bn_digits((string) $bytes) . ' B';
}

/**
 * Stream a public job's result to whoever holds the token URL.
 * 10-minute grace after the first download (downloader retries),
 * then the job is deleted; the hourly cleanup is the outer bound.
 */
function pdf_pub_send_download(string $jobId, string $token): void
{
    $dir = pdf_pub_job_dir($jobId);
    $meta = $dir !== null ? json_decode((string) @file_get_contents($dir . '/job.json'), true) : null;
    if ($dir === null || !is_array($meta) || $token === '' || empty($meta['token'])
        || !hash_equals((string) $meta['token'], $token) || empty($meta['download_file'])) {
        http_response_code(404);
        exit('Not found');
    }
    $file = $dir . '/out/' . basename((string) $meta['download_file']);
    if (!is_file($file)) {
        http_response_code(404);
        exit('Not found');
    }
    $firstAt = (int) ($meta['downloaded_at'] ?? 0);
    if ($firstAt > 0 && time() - $firstAt > 600) {
        pdf_tools_rrmdir($dir);
        http_response_code(404);
        exit('Not found');
    }
    if ($firstAt === 0) {
        $meta['downloaded_at'] = time();
        @file_put_contents($dir . '/job.json', json_encode($meta, JSON_UNESCAPED_UNICODE));
    }
    $name = (string) ($meta['download_name'] ?? basename($file));
    $fallback = preg_replace('/[^\x20-\x7E]/', '_', $name);
    $fallback = trim(preg_replace('/_{2,}/', '_', str_replace(['"', '\\'], '_', $fallback)), '_');
    if ($fallback === '') $fallback = 'result.pdf';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'zip' => 'application/zip'][$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($file);
    exit;
}
