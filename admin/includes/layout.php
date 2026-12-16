<?php
declare(strict_types=1);

/**
 * Repdoc — admin panel layout.
 * Shared header / navigation / footer so every admin page stays consistent.
 */

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';
require_admin();

/**
 * Navigation entries.
 *
 * file => [label, icon (a Google Material Icons name), optional badge key] —
 * a parent item may instead carry a `children` map and renders as a
 * collapsible group. The টুলস / জেনারেটর groups are built from the tool
 * registry, organised by service sub-category (see admin_nav_service_group()).
 */

/** Material Icon name per tool category (tool manager + dashboard cards). */
function admin_tool_icon(string $category): string
{
    $icons = [
        'Birth' => 'child_care', 'Death' => 'description', 'Identity' => 'badge', 'Education' => 'school',
        'Documents' => 'article', 'Voter' => 'how_to_vote', 'Land' => 'map', 'Templates' => 'view_module',
        'Public pages' => 'link', 'Admin' => 'lock', 'Applications' => 'storefront',
        'TCB' => 'credit_card', 'PDF' => 'picture_as_pdf', 'Union / Allowance' => 'favorite',
    ];
    return $icons[$category] ?? 'build';
}

/**
 * True when the BDRIS Tools "Fake Server Down" toggle is ON.
 * Loads the real src/bdris_tools.php helper (bdris_fake_down_enabled())
 * when it is not already loaded; the JSON read below is only a last
 * resort for trees without the helper. Never throws.
 */
function admin_bdris_fake_down_on(): bool
{
    try {
        if (!function_exists('bdris_fake_down_enabled')) {
            $helper = dirname(__DIR__, 2) . '/src/bdris_tools.php';
            if (is_file($helper)) require_once $helper;
        }
        if (function_exists('bdris_fake_down_enabled')) {
            return (bool) bdris_fake_down_enabled();
        }
        $file = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'bdris_tools_settings.json';
        if (is_file($file)) {
            $data = json_decode((string) @file_get_contents($file), true);
            if (is_array($data) && array_key_exists('fake_down', $data)) {
                return !empty($data['fake_down']);
            }
            return true; // the helper's default when the file exists
        }
    } catch (Throwable $e) {}
    return false;
}

/**
 * Status dot for one registry tool: ok = entry file exists, warn = BDRIS
 * fake-down currently ON, missing = registry check file not on disk.
 *
 * @return array{state:string,title:string}
 */
function admin_tool_status(array $tool): array
{
    $slug  = (string) ($tool['slug'] ?? '');
    $check = (string) ($tool['check'] ?? '');
    $live  = $check !== '' && is_file(dirname(__DIR__) . '/' . $check);
    if ($slug === 'bdris-tools' && $live && admin_bdris_fake_down_on()) {
        return ['state' => 'warn', 'title' => 'Fake Server Down চালু আছে — সাধারণ ব্যবহারকারীর OTP পাঠানো বন্ধ'];
    }
    if ($live) {
        return ['state' => 'ok', 'title' => 'চালু আছে'];
    }
    return ['state' => 'missing', 'title' => 'ফাইল পাওয়া যায়নি'];
}

/** Service sub-categories inside the টুলস section, in display order. */
function admin_nav_tools_subcats(): array
{
    return [
        'nid'       => ['label' => 'NID',               'icon' => 'badge'],
        'birthcert' => ['label' => 'জন্ম নিবন্ধন', 'search' => 'Birth Certificate', 'icon' => 'child_care'],
        'bdris'     => ['label' => 'BDRIS',             'icon' => 'travel_explore'],
        'voter'     => ['label' => 'ভোটার', 'search' => 'Voter',             'icon' => 'how_to_vote'],
        'land'      => ['label' => 'ভূমি', 'search' => 'Land',              'icon' => 'map'],
        'tcb'       => ['label' => 'TCB',               'icon' => 'credit_card'],
        'vwb'       => ['label' => 'VWB',               'icon' => 'volunteer_activism'],
        'pdf-files' => ['label' => 'PDF ও ফাইল',        'icon' => 'picture_as_pdf'],
    ];
}

/** Service sub-categories inside the জেনারেটর section, in display order. */
function admin_nav_generators_subcats(): array
{
    return [
        'birth-death' => ['label' => 'জন্ম ও মৃত্যু',    'icon' => 'family_restroom'],
        'nid-id'      => ['label' => 'NID ও পরিচয়',      'icon' => 'badge'],
        'cert'        => ['label' => 'সনদ ও প্রত্যয়ন',   'icon' => 'verified'],
        'docs'        => ['label' => 'ডকুমেন্ট',          'icon' => 'article'],
    ];
}

/**
 * Where each registry tool belongs in the new sidebar:
 * slug => [area ('tools'|'generators'), sub-category key].
 * Tools whose URL is an admin page itself (maps.php, files.php) link
 * straight to that page; everything else links to its Tool Manager detail.
 */
function admin_nav_tool_map(): array
{
    return [
        // টুলস
        'nid-face'          => ['tools', 'nid'],
        'passport-photo'    => ['tools', 'nid'],
        'bdris-tools'       => ['tools', 'bdris'],
        'votersearch'       => ['tools', 'voter'],
        'votersearch-v2'    => ['tools', 'voter'],
        'land-records'      => ['tools', 'land'],
        'mouza-maps'        => ['tools', 'land'],
        'tcb-card'          => ['tools', 'tcb'],
        'vwb'               => ['tools', 'vwb'],
        'pdf-voter-list'    => ['tools', 'pdf-files'],
        'pdf-birth-book'    => ['tools', 'pdf-files'],
        'file-packs'        => ['tools', 'pdf-files'],
        'template-showcase' => ['tools', 'pdf-files'],
        'psd-ai-files'      => ['tools', 'pdf-files'],
        'word-excel-files'  => ['tools', 'pdf-files'],
        // জেনারেটর
        'birth-certificate'    => ['generators', 'birth-death'],
        'birth-certificate-v2' => ['generators', 'birth-death'],
        'death-certificate'    => ['generators', 'birth-death'],
        'nid'                  => ['generators', 'nid-id'],
        'smart-nid'            => ['generators', 'nid-id'],
        'prottoyon'            => ['generators', 'cert'],
        'education-certificates' => ['generators', 'cert'],
        'lactating-allowance'  => ['generators', 'cert'],
        'cv-maker'             => ['generators', 'docs'],
        'dwamcbp'              => ['generators', 'docs'],
    ];
}

/**
 * Tools that newer trees register but this worktree's registry may lack.
 * A nav entry is only added when the tool's entry file actually exists,
 * so no dead links ever appear.
 */
function admin_nav_extra_tools(): array
{
    $extras = [
        ['name' => 'TCB Card Activation', 'cat' => 'TCB', 'slug' => 'tcb-card', 'url' => '../tools/tcb-card/index.php', 'check' => '../tools/tcb-card/index.php', 'keys' => []],
        ['name' => 'Voter List Converter (PDF)', 'cat' => 'PDF', 'slug' => 'pdf-voter-list', 'url' => '../tools/pdf-tools/voter-list/', 'check' => '../tools/pdf-tools/voter-list/index.php', 'keys' => ['pdf_voter_list']],
        ['name' => 'Birth Book Converter (PDF)', 'cat' => 'PDF', 'slug' => 'pdf-birth-book', 'url' => '../tools/pdf-tools/birth-book/', 'check' => '../tools/pdf-tools/birth-book/index.php', 'keys' => ['pdf_birth_book']],
    ];
    $known = array_column(admin_tool_registry(), 'slug');
    $out = [];
    foreach ($extras as $tool) {
        if (in_array($tool['slug'], $known, true)) continue;
        if (!is_file(dirname(__DIR__) . '/' . $tool['check'])) continue;
        $out[] = $tool;
    }
    return $out;
}

/**
 * Build one service-organised nav group (টুলস / জেনারেটর) from the tool
 * registry: children are sub-category groups, each holding Tool Manager
 * detail links (or the tool's own admin page where the URL is one).
 */
function admin_nav_service_group(string $area, array $subcats, array $extraChildren = []): array
{
    $map = admin_nav_tool_map();
    $bySub = [];
    $tools = [];
    foreach (array_merge(admin_tool_registry(), admin_nav_extra_tools()) as $tool) {
        $tools[(string) ($tool['slug'] ?? '')] = $tool;
    }
    foreach ($map as $slug => $dest) {
        if ($dest[0] !== $area || !isset($tools[$slug])) continue;
        $tool = $tools[$slug];
        $sub = $dest[1];
        $url = (string) ($tool['url'] ?? '');
        $href = (!str_starts_with($url, '../') && $url !== '')
            ? $url
            : 'tool-manager.php?tool=' . $slug;
        $status = admin_tool_status($tool);
        $bySub[$sub][$href] = [
            'label'     => (string) $tool['name'],
            'icon'      => admin_tool_icon((string) ($tool['cat'] ?? '')),
            'dot'       => $status['state'],
            'dot_title' => $status['title'],
        ];
    }
    foreach ($extraChildren as $sub => $children) {
        foreach ($children as $href => $child) {
            $bySub[$sub][$href] = $child;
        }
    }

    $children = [];
    foreach ($subcats as $sub => $meta) {
        if (empty($bySub[$sub])) continue;
        $children['sub-' . $area . '-' . $sub] = [
            'label'    => $meta['label'],
            'icon'     => $meta['icon'],
            'children' => $bySub[$sub],
        ];
        if (!empty($meta['search'])) $children['sub-' . $area . '-' . $sub]['search'] = $meta['search'];
    }
    return $children;
}

function admin_nav_items(): array
{
    $items = [
        'index.php'        => ['label' => 'ড্যাশবোর্ড', 'search' => 'Dashboard',          'icon' => 'dashboard'],
        'profile.php'      => ['label' => 'আমার প্রোফাইল', 'search' => 'My Profile',         'icon' => 'person'],
        'users.php'        => ['label' => 'ইউজার ও ব্যালেন্স', 'search' => 'Users & Balance',    'icon' => 'group',       'badge' => 'users'],
        'entrepreneur.php' => ['label' => 'উদ্যোক্তা আবেদন',  'icon' => 'storefront',  'badge' => 'entrepreneur'],
        'subscriptions.php' => ['label' => 'সাবস্ক্রিপশন', 'search' => 'Subscriptions',     'icon' => 'card_membership'],
        'reviews.php'      => ['label' => 'সাবস্ক্রাইবার রিভিউ', 'search' => 'Reviews',      'icon' => 'rate_review'],
        'transactions.php' => ['label' => 'লেনদেন', 'search' => 'Transactions',       'icon' => 'receipt_long'],
        'generator-manager.php' => ['label' => 'জেনারেটর ম্যানেজার', 'icon' => 'auto_fix_high'],
        'all-generators.php' => ['label' => 'সব জেনারেটর', 'icon' => 'auto_fix_high'],
        'tool-manager.php'   => ['label' => 'টুল ম্যানেজার', 'search' => 'Tool Manager', 'icon' => 'build'],
        'all-tools.php'      => ['label' => 'সব টুলস', 'icon' => 'build'],
        'prottoyon-manager.php' => ['label' => 'প্রত্যয়ন ম্যানেজার', 'icon' => 'verified'],
        'all-prottoyons.php' => ['label' => 'সব প্রত্যয়ন', 'icon' => 'verified'],
        'changelog.php'    => ['label' => 'আপডেট লগ', 'search' => 'Changelog',          'icon' => 'update'],
        'seo.php'          => ['label' => 'SEO',                'icon' => 'travel_explore'],
        'seo-health.php'   => ['label' => 'SEO অবস্থা', 'search' => 'SEO Health',         'icon' => 'monitor_heart'],
        'meta-pixel.php'   => ['label' => 'Meta Pixel',         'icon' => 'ads_click'],
        'ads'              => [
            'label'    => 'Adsterra বিজ্ঞাপন', 'search' => 'Adsterra Ads',
            'icon'     => 'campaign',
            'children' => [
                'ads.php'            => ['label' => 'বিজ্ঞাপন ম্যানেজার', 'search' => 'Ad Manager', 'icon' => 'campaign'],
                'ad-positions.php'   => ['label' => 'বিজ্ঞাপনের জায়গা', 'search' => 'Placements', 'icon' => 'view_quilt'],
                'ad-settings.php'    => ['label' => 'সেটিংস', 'search' => 'Settings',   'icon' => 'tune'],
                'ad-logs.php'        => ['label' => 'লগ', 'search' => 'Logs', 'icon' => 'receipt_long'],
            ],
        ],
        'important-links.php' => ['label' => 'গুরুত্বপূর্ণ লিংক', 'search' => 'Important Links',  'icon' => 'link'],
        'panel-marquee.php' => ['label' => 'মার্কিউ ম্যানেজার',      'icon' => 'view_day'],
        'software.php'     => ['label' => 'সফটওয়্যার ডাউনলোড', 'search' => 'Software Downloads', 'icon' => 'download'],
        'document-archive.php' => ['label' => 'ডকুমেন্ট আর্কাইভ', 'search' => 'Document Archive', 'icon' => 'archive'],
        'documents.php'    => ['label' => 'ডকুমেন্ট লগ', 'search' => 'Document Log',   'icon' => 'badge'],
        'prottoyon.php'    => ['label' => 'প্রত্যয়ন লগ', 'search' => 'Prottoyon Log',  'icon' => 'description'],
        'emails.php'       => ['label' => 'পাঠানো ইমেইল', 'search' => 'Sent Emails',    'icon' => 'mail'],
        'bad-requests.php' => ['label' => 'ত্রুটিপূর্ণ রিকোয়েস্ট', 'search' => 'Bad Requests',   'icon' => 'gpp_bad'],
        'turnstile.php'    => ['label' => 'Turnstile ক্যাপচা', 'search' => 'Turnstile Captcha', 'icon' => 'verified_user'],
        'backup.php'       => ['label' => 'ব্যাকআপ', 'search' => 'Backup',             'icon' => 'backup'],
        'nav-order.php'    => ['label' => 'সাইডবার সাজান', 'search' => 'Sidebar',      'icon' => 'reorder'],
        'pdf-tools-setup.php' => ['label' => 'PDF টুলস সেটআপ', 'search' => 'Pdf Tools Setup', 'icon' => 'picture_as_pdf'],
        'blogs'            => [
            'label'    => 'ব্লগ ম্যানেজার', 'search' => 'Blog Manager',
            'icon'     => 'article',
            'href'     => 'blogs/index.php',
            'children' => [
                'blogs/index.php'      => ['label' => 'সব পোস্ট', 'icon' => 'article'],
                'blogs/edit.php'       => ['label' => 'নতুন পোস্ট', 'icon' => 'edit_note'],
                'blogs/comments.php'   => ['label' => 'কমেন্ট মডারেশন', 'icon' => 'forum', 'badge' => 'blog_comments'],
                'blogs/categories.php' => ['label' => 'ক্যাটাগরি ও ট্যাগ', 'icon' => 'category'],
            ],
        ],
        'portal'           => [
            'label'    => 'সাইট পোর্টাল', 'search' => 'Site Portal',
            'icon'     => 'monitor_heart',
            'href'     => 'portal/index.php',
            'children' => [
                'portal/index.php'      => ['label' => 'ওভারভিউ', 'search' => 'Overview',          'icon' => 'dashboard'],
                'portal/cloudflare.php' => ['label' => 'Cloudflare',        'icon' => 'cloud'],
                'portal/security.php'   => ['label' => 'সিকিউরিটি সেন্টার', 'search' => 'Security Center',   'icon' => 'security'],
                'portal/domain.php'     => ['label' => 'ডোমেইন ও হোস্টিং', 'search' => 'Domain & Hosting',  'icon' => 'language'],
            ],
        ],
    ];

    // My Union — one sidebar item opening the tabbed page (H6).
    $items['my-union.php'] = ['label' => 'আমার ইউনিয়ন', 'search' => 'My Union', 'icon' => 'account_balance'];

    $flat = [];
    foreach ($items as $key => $item) {
        if (!empty($item['children']) && is_array($item['children']) && empty($item['keep_group']) && count($item['children']) === 1) {
            $childKey = (string) array_key_first($item['children']);
            $child = (array) $item['children'][$childKey];
            $flat[$childKey] = [
                'label' => (string) ($child['label'] ?? $item['label']),
                'icon'  => (string) ($child['icon'] ?? $item['icon']),
            ];
            if (!empty($child['search'])) $flat[$childKey]['search'] = $child['search'];
            elseif (!empty($item['search'])) $flat[$childKey]['search'] = $item['search'];
            if (!empty($child['badge'])) $flat[$childKey]['badge'] = $child['badge'];
            continue;
        }
        $flat[$key] = $item;
    }

    return $flat;
}

/** Where the owner-arranged sidebar order lives (Phase 4). */
function admin_nav_order_file(): string
{
    return REPDOC_LOVE . DIRECTORY_SEPARATOR . 'admin_nav_order.json';
}

/**
 * The saved sidebar order from admin/nav-order.php, or null when the
 * owner has never arranged it (the built-in merit order then applies).
 * Shape: ['sections' => [sectionKey, ...], 'items' => [sectionKey => [itemKey, ...]]].
 * Never throws — a broken file simply falls back to the default order.
 */
function admin_nav_saved_order(): ?array
{
    try {
        $file = admin_nav_order_file();
        if (!is_file($file)) return null;
        $data = json_decode((string) @file_get_contents($file), true);
        if (!is_array($data)) return null;
        $sections = [];
        foreach ((array) ($data['sections'] ?? []) as $key) {
            if (is_string($key) && $key !== '') $sections[] = $key;
        }
        $items = [];
        foreach ((array) ($data['items'] ?? []) as $sec => $list) {
            if (!is_array($list)) continue;
            $clean = [];
            foreach ($list as $key) {
                if (is_string($key) && $key !== '') $clean[] = $key;
            }
            $items[(string) $sec] = $clean;
        }
        if ($sections === [] && $items === []) return null;
        return ['sections' => $sections, 'items' => $items];
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * The sidebar sections in display order: the preview-Space order
 * (H1 redesign, 2026-12-08 — Dashboard, My Union, users, generators,
 * tools, prottoyon, content, logs, SEO, system), with the owner's
 * saved order from love/admin_nav_order.json
 * applied on top when present. Sections/items named in the saved file
 * come first in that order; anything new in code but missing from the
 * file keeps its default relative order at the end, so a new feature
 * can never vanish. The Dashboard strip ('top') always stays first,
 * and My Profile lives in the fixed bottom block, not in a section.
 * There is deliberately no "More" bucket: anything unassigned falls
 * into the last section so no destination can silently disappear.
 */
function admin_nav_sections_resolved(array $navItems): array
{
    $sections = [
        ['key' => 'top',        'label' => '', 'icon' => '', 'keys' => ['index.php']],
        ['key' => 'my-union',   'label' => 'আমার ইউনিয়ন', 'icon' => 'account_balance', 'pin' => true, 'keys' => ['my-union.php']],
        ['key' => 'users',      'label' => 'ব্যবহারকারী ও ব্যবসা', 'icon' => 'manage_accounts', 'keys' => ['users.php', 'entrepreneur.php', 'subscriptions.php', 'reviews.php', 'transactions.php']],
        ['key' => 'generators', 'label' => 'জেনারেটর', 'icon' => 'auto_fix_high', 'keys' => ['generator-manager.php', 'all-generators.php']],
        ['key' => 'tools',      'label' => 'টুলস', 'icon' => 'build', 'keys' => ['tool-manager.php', 'all-tools.php']],
        ['key' => 'prottoyon',  'label' => 'প্রত্যয়ন', 'icon' => 'verified', 'keys' => ['prottoyon-manager.php', 'all-prottoyons.php']],
        ['key' => 'content',    'label' => 'কনটেন্ট ও প্রকাশনা', 'icon' => 'article', 'keys' => ['blogs', 'document-archive.php', 'important-links.php', 'panel-marquee.php', 'software.php']],
        ['key' => 'logs',       'label' => 'লগ ও কার্যকলাপ', 'icon' => 'history', 'keys' => ['documents.php', 'prottoyon.php', 'emails.php', 'bad-requests.php']],
        ['key' => 'seo',        'label' => 'SEO ও মনিটাইজেশন', 'icon' => 'travel_explore', 'keys' => ['seo.php', 'seo-health.php', 'meta-pixel.php', 'ads']],
        ['key' => 'system',     'label' => 'সিস্টেম', 'icon' => 'settings', 'keys' => ['portal', 'backup.php', 'turnstile.php', 'pdf-tools-setup.php', 'nav-order.php', 'changelog.php']],
    ];

    $assigned = ['profile.php' => true];
    foreach ($sections as $section) {
        foreach ($section['keys'] as $key) $assigned[$key] = true;
    }
    $last = count($sections) - 1;
    foreach ($navItems as $key => $item) {
        if (!isset($assigned[$key])) {
            $sections[$last]['keys'][] = $key;
            $assigned[$key] = true;
        }
    }

    $saved = admin_nav_saved_order();
    if ($saved === null) return $sections;

    // Section order ('top' is pinned first).
    $rank = array_flip($saved['sections']);
    $decorated = [];
    foreach ($sections as $i => $section) {
        $r = $section['key'] === 'top' ? -1 : (int) ($rank[$section['key']] ?? PHP_INT_MAX);
        $decorated[] = [$r, $i, $section];
    }
    usort($decorated, static fn (array $a, array $b): int => ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]));
    $sections = array_map(static fn (array $row): array => $row[2], $decorated);

    // Item order within each section.
    foreach ($sections as &$section) {
        $savedItems = $saved['items'][$section['key']] ?? null;
        if (!is_array($savedItems) || $savedItems === []) continue;
        $itemRank = array_flip($savedItems);
        $rows = [];
        foreach ($section['keys'] as $i => $key) {
            $rows[] = [(int) ($itemRank[$key] ?? PHP_INT_MAX), $i, $key];
        }
        usort($rows, static fn (array $a, array $b): int => ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]));
        $section['keys'] = array_map(static fn (array $row): string => $row[2], $rows);
    }
    unset($section);

    return $sections;
}

/** True when the current page is a child (or nested child) of a nav group. */
function admin_nav_child_active(array $children, string $active, string $selectedTool = ''): bool
{
    foreach ($children as $childFile => $child) {
        $childFile = (string) $childFile;
        if ($childFile === $active) return true;
        if ($selectedTool !== '' && $childFile === 'tool-manager.php?tool=' . $selectedTool) return true;
        if (!empty($child['children']) && is_array($child['children']) && admin_nav_child_active($child['children'], $active, $selectedTool)) {
            return true;
        }
    }
    return false;
}

/** Pending-approval counts for nav badges. Never throws — degrades to zeros. */
function admin_pending_counts(): array
{
    $out = ['users' => 0, 'entrepreneur' => 0, 'blog_comments' => 0];
    try {
        $db = repdoc_db();
        if ($db instanceof PDO) {
            $out['users'] = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
            $out['entrepreneur'] = (int) $db->query("SELECT COUNT(*) FROM entrepreneur_apps WHERE status = 'pending'")->fetchColumn();
            try {
                $out['blog_comments'] = (int) $db->query("SELECT COUNT(*) FROM blog_comments WHERE status = 'pending'")->fetchColumn();
            } catch (Throwable $e2) {}
        }
    } catch (Throwable $e) {}
    return $out;
}

/**
 * Every tool the panel knows about: name, category, url (relative to admin/)
 * and the entry file used to check that it really exists on disk.
 * admin/tool-manager.php lists exactly this registry.
 */
function admin_tool_registry(): array
{
    return [
        ['name' => 'Birth Certificate Generator', 'cat' => 'Birth', 'slug' => 'birth-certificate', 'url' => '../genaretor/birth/index.php', 'check' => '../genaretor/birth/index.php', 'keys' => ['birth_generator']],
        ['name' => 'Birth Certificate Generator V2', 'cat' => 'Birth', 'slug' => 'birth-certificate-v2', 'url' => '../genaretor/birth-v2/index.php', 'check' => '../genaretor/birth-v2/index.php', 'keys' => ['birth_generator']],
        ['name' => 'Death Certificate Generator', 'cat' => 'Death', 'slug' => 'death-certificate', 'url' => '../genaretor/death/index.php', 'check' => '../genaretor/death/index.php', 'keys' => ['death_generator']],
        ['name' => 'BDRIS Tools', 'cat' => 'Birth', 'slug' => 'bdris-tools', 'url' => '../tools/bdris-tools/index.php', 'check' => '../tools/bdris-tools/index.php', 'keys' => []],
        ['name' => 'TCB Card Activation', 'cat' => 'TCB', 'slug' => 'tcb-card', 'url' => '../tools/tcb-card/index.php', 'check' => '../tools/tcb-card/index.php', 'keys' => []],
        ['name' => 'VWB আবেদন', 'cat' => 'VWB', 'slug' => 'vwb', 'url' => '../tools/vwb/index.php', 'check' => '../tools/vwb/index.php', 'keys' => []],
        ['name' => 'Voter List Search', 'cat' => 'Voter', 'slug' => 'votersearch', 'url' => '../tools/votersearch/index.php', 'check' => '../tools/votersearch/index.php', 'keys' => []],
        ['name' => 'Voter Search V2', 'cat' => 'Voter', 'slug' => 'votersearch-v2', 'url' => '../tools/votersearch-V2/find/index.php', 'check' => '../tools/votersearch-V2/find/index.php', 'keys' => ['voter_search']],
        ['name' => 'Voter List Converter (PDF)', 'cat' => 'PDF', 'slug' => 'pdf-voter-list', 'url' => '../tools/pdf-tools/voter-list/', 'check' => '../tools/pdf-tools/voter-list/index.php', 'keys' => ['pdf_voter_list']],
        ['name' => 'Birth Book Converter (PDF)', 'cat' => 'PDF', 'slug' => 'pdf-birth-book', 'url' => '../tools/pdf-tools/birth-book/', 'check' => '../tools/pdf-tools/birth-book/index.php', 'keys' => ['pdf_birth_book']],
        ['name' => 'National ID Card (NID)', 'cat' => 'Identity', 'slug' => 'nid', 'url' => '../genaretor/nid/', 'check' => '../genaretor/nid/index.php', 'keys' => ['nid']],
        ['name' => 'Smart NID', 'cat' => 'Identity', 'slug' => 'smart-nid', 'url' => '../genaretor/smartnid/', 'check' => '../genaretor/smartnid/index.php', 'keys' => ['smartnid']],
        ['name' => 'Passport Size Photo', 'cat' => 'Identity', 'slug' => 'passport-photo', 'url' => '../tools/passport/', 'check' => '../tools/passport/index.php', 'keys' => ['passport_photo']],
        ['name' => 'NID Face Verification', 'cat' => 'Identity', 'slug' => 'nid-face', 'url' => '../tools/nid/', 'check' => '../tools/nid/index.php', 'keys' => ['nid_face']],
        ['name' => 'Education Certificates', 'cat' => 'Education', 'slug' => 'education-certificates', 'url' => '../genaretor/certificate/', 'check' => '../genaretor/certificate/index.php', 'keys' => ['certificate']],
        ['name' => 'Prottoyon (Attestation)', 'cat' => 'Education', 'slug' => 'prottoyon', 'url' => '../genaretor/prottoyon/', 'check' => '../genaretor/prottoyon/index.php', 'keys' => [], 'key_prefix' => 'prottoyon_'],
        ['name' => 'CV Maker', 'cat' => 'Documents', 'slug' => 'cv-maker', 'url' => '../genaretor/cvmaker/', 'check' => '../genaretor/cvmaker/index.php', 'keys' => ['cvmaker']],
        ['name' => 'Land Record Search (Khatiyan)', 'cat' => 'Land', 'slug' => 'land-records', 'url' => '../tools/land/', 'check' => '../tools/land/index.php', 'keys' => []],
        ['name' => 'DWAMCBP', 'cat' => 'Documents', 'slug' => 'dwamcbp', 'url' => '../tools/dwamcbp/', 'check' => '../tools/dwamcbp/index.php', 'keys' => []],
        ['name' => 'মাতৃত্বকালীন ভাতা (Lactating)', 'cat' => 'Union / Allowance', 'slug' => 'lactating-allowance', 'url' => '../tools/lactating/', 'check' => '../tools/lactating/index.php', 'keys' => []],
        ['name' => 'Template Showcase', 'cat' => 'Templates', 'slug' => 'template-showcase', 'url' => '../showcase/', 'check' => '../showcase/index.php', 'keys' => []],
        ['name' => 'PSD / AI / PLP Files', 'cat' => 'Templates', 'slug' => 'psd-ai-files', 'url' => '../offlinefiles/', 'check' => '../offlinefiles/index.php', 'keys' => []],
        ['name' => 'Word / Excel Files', 'cat' => 'Templates', 'slug' => 'word-excel-files', 'url' => '../officefiles/', 'check' => '../officefiles/index.php', 'keys' => []],
        ['name' => 'Mouza Map Browser (admin)', 'cat' => 'Land', 'slug' => 'mouza-maps', 'url' => 'maps.php', 'check' => 'maps.php', 'keys' => []],
        ['name' => 'Important Links Directory', 'cat' => 'Public pages', 'slug' => 'important-links', 'url' => '../importantlinks/', 'check' => '../importantlinks/index.php', 'keys' => []],
        ['name' => 'File Packs (admin upload)', 'cat' => 'Admin', 'slug' => 'file-packs', 'url' => 'files.php', 'check' => 'files.php', 'keys' => []],
        ['name' => 'Important Links (admin editor)', 'cat' => 'Admin', 'slug' => 'important-links-editor', 'url' => 'important-links.php', 'check' => 'important-links.php', 'keys' => []],
        ['name' => 'Entrepreneur Application Form', 'cat' => 'Applications', 'slug' => 'entrepreneur-apply', 'url' => '../Entrepreneur/apply/', 'check' => '../Entrepreneur/apply/index.php', 'keys' => []],
    ];
}

/**
 * Price keys a tool is charged under: its own keys plus every price key that
 * matches its prefix (Prottoyon spans ~50 keys).
 */
function admin_tool_price_keys(array $tool): array
{
    $keys = array_values(array_filter(array_map('strval', (array) ($tool['keys'] ?? []))));
    $prefix = (string) ($tool['key_prefix'] ?? '');
    if ($prefix !== '') {
        foreach (array_keys(repdoc_default_tools()) as $key) {
            if (str_starts_with((string) $key, $prefix)) $keys[] = (string) $key;
        }
    }
    return array_values(array_unique($keys));
}

/** Top-level folder a registry tool lives in, or '' for local admin pages. */
function admin_tool_folder(string $url): string
{
    $parts = explode('/', trim($url, '/'));
    if (count($parts) < 2 || $parts[0] !== '..') return '';
    return (string) $parts[1];
}

/**
 * Live actions — the panel's forms post in the background and the page
 * updates in place; only switching sections reloads the whole page.
 */
function admin_live_request(): bool
{
    return (($_SERVER['HTTP_X_REPDOC_LIVE'] ?? '') === '1') || ((string) ($_POST['_live'] ?? '') === '1');
}

/** Finish a live action with JSON: no redirect, no page render. */
function admin_live_json(array $payload): never
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Shared counters: `stats` feeds every [data-live-stat] node, `badges` the
 * sidebar pills, `pending` the topbar review pill.
 */
function admin_live_counters(?PDO $db): array
{
    $raw = [
        'users' => 0, 'users_pending' => 0, 'users_active' => 0, 'users_balance' => 0,
        'apps' => 0, 'apps_pending' => 0, 'apps_approved' => 0, 'apps_rejected' => 0, 'apps_archive' => 0, 'apps_birth_search' => 0,
    ];

    if ($db instanceof PDO) {
        try {
            $raw['users']         = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $raw['users_pending'] = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
            $raw['users_active']  = (int) $db->query("SELECT COUNT(*) FROM users WHERE status = 'approved'")->fetchColumn();
            $raw['users_balance'] = (int) $db->query('SELECT COALESCE(SUM(balance), 0) FROM users')->fetchColumn();
            $raw['apps']          = (int) $db->query('SELECT COUNT(*) FROM entrepreneur_apps')->fetchColumn();
            $raw['apps_pending']  = (int) $db->query("SELECT COUNT(*) FROM entrepreneur_apps WHERE status = 'pending'")->fetchColumn();
            $raw['apps_approved'] = (int) $db->query("SELECT COUNT(*) FROM entrepreneur_apps WHERE status = 'approved'")->fetchColumn();
            $raw['apps_rejected'] = (int) $db->query("SELECT COUNT(*) FROM entrepreneur_apps WHERE status = 'rejected'")->fetchColumn();
            $raw['apps_archive']  = (int) $db->query('SELECT COUNT(*) FROM entrepreneur_apps WHERE archive_access = 1')->fetchColumn();
            $raw['apps_birth_search'] = (int) $db->query('SELECT COUNT(*) FROM entrepreneur_apps WHERE birth_search_access = 1')->fetchColumn();
        } catch (Throwable $e) {}
    }

    $pending = $raw['users_pending'] + $raw['apps_pending'];
    $stats   = [];
    foreach ($raw as $key => $value) $stats[$key] = number_format($value);

    return [
        'stats'   => $stats,
        'badges'  => ['users' => $raw['users_pending'], 'entrepreneur' => $raw['apps_pending'], 'all' => $pending],
        'pending' => $pending,
    ];
}

function admin_page_start(string $title, string $active): void
{
    repdoc_security_headers();
    $me = current_user();
    $badges = admin_pending_counts();
    $photoUrl = repdoc_profile_photo_url((int) ($me['id'] ?? 0));
    $avatarSrc = $photoUrl !== '' ? $photoUrl : 'assets/image/avatar.svg?v=1';
    $selectedTool = $active === 'tool-manager.php' ? trim((string) ($_GET['tool'] ?? '')) : '';

    $navItems = admin_nav_items();
    /* Merit order by default; the owner's arrangement from
       admin/nav-order.php (love/admin_nav_order.json) wins when saved. */
    $navSections = admin_nav_sections_resolved($navItems);
    ?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/portal/') || str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/blogs/')): ?>
        <base href="../">
    <?php endif; ?>
    <title><?= e($title) ?> — Repdoc অ্যাডমিন</title>
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="../public/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="../public/icon-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="../public/icon-512.png">
    <link rel="manifest" href="../public/manifest.webmanifest">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../src/assets/css/tokens.css?v=3">
    <link rel="stylesheet" href="../src/assets/css/app.css?v=2">
    <link rel="stylesheet" href="../src/assets/css/admin.css?v=16">
    <?php if (in_array($active, ['ads.php', 'ad-positions.php', 'ad-assignments.php', 'ad-settings.php', 'ad-logs.php', 'ad-health.php'], true)): ?>
        <link rel="stylesheet" href="../src/assets/css/admin-ads.css?v=3">
    <?php endif; ?>
    <link rel="stylesheet" href="../src/assets/css/admin-atum.css?v=9">
    <link rel="stylesheet" href="../src/assets/css/admin-content.css?v=6">
    <?php if ($active === 'index.php'): ?>
        <link rel="stylesheet" href="../src/assets/css/admin-dashboard.css?v=4">
    <?php endif; ?>
    <link rel="stylesheet" href="../src/assets/css/admin-theme.css?v=22">
    <?php if (in_array($active, ['users.php', 'entrepreneur.php'], true)): ?>
        <link rel="stylesheet" href="../src/assets/css/admin-users.css?v=7">
    <?php endif; ?>
    <?php if (str_starts_with($active, 'my-union-')): ?>
        <link rel="stylesheet" href="../src/assets/css/my-union.css?v=4">
    <?php endif; ?>
    <?php if (in_array($active, ['my-union-offline-prottoyon.php', 'my-union-reports.php'], true)): ?>
        <link rel="stylesheet" href="../src/assets/css/my-union-docs.css?v=8">
        <script defer src="../src/assets/js/my-union-docs.js?v=9"></script>
    <?php endif; ?>
    <script>/* Rail state before paint, so the sidebar never flashes wide. */
    try { if (localStorage.getItem('repdoc-admin-rail') === '1') document.documentElement.classList.add('admin-rail'); } catch (e) {}</script>
</head>
<body class="admin-body">
    <!-- Inline SVG sprite: outline icons only, decorative here. -->
    <svg class="sprite" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <symbol id="a-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></symbol>
            <symbol id="a-home" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></symbol>
            <symbol id="a-pin" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.6"/></symbol>
            <symbol id="a-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.2"/><line x1="12" y1="2" x2="12" y2="5"/><line x1="12" y1="19" x2="12" y2="22"/><line x1="2" y1="12" x2="5" y2="12"/><line x1="19" y1="12" x2="22" y2="12"/></symbol>
            <symbol id="a-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></symbol>
            <symbol id="a-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></symbol>
            <symbol id="a-users" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/></symbol>
            <symbol id="a-id" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><circle cx="8.5" cy="10" r="2"/><path d="M5 16.5a3.6 3.6 0 0 1 7 0"/><line x1="14.5" y1="9.5" x2="19" y2="9.5"/><line x1="14.5" y1="13.5" x2="19" y2="13.5"/></symbol>
            <symbol id="a-layout" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></symbol>
            <symbol id="a-wallet" viewBox="0 0 24 24"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h11A2.5 2.5 0 0 1 19 7.5"/><rect x="3" y="7.5" width="18" height="12" rx="2"/><circle cx="16.5" cy="13.5" r="1.2"/></symbol>
            <symbol id="a-tag" viewBox="0 0 24 24"><path d="M20.59 13.41 11 3H4v7l9.59 9.59a2 2 0 0 0 2.82 0l4.18-4.18a2 2 0 0 0 0-2.82z"/><circle cx="7.5" cy="7.5" r=".8"/></symbol>
            <symbol id="a-check" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></symbol>
            <symbol id="a-trash" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></symbol>
            <symbol id="a-lock" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></symbol>
            <symbol id="a-dots" viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.4" fill="currentColor" stroke="none"/></symbol>
            <symbol id="a-menu" viewBox="0 0 24 24"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></symbol>
            <symbol id="a-x" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></symbol>
            <symbol id="a-login" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></symbol>
            <symbol id="a-external" viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></symbol>
            <symbol id="a-link" viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></symbol>
            <symbol id="a-download" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></symbol>
            <symbol id="a-camera" viewBox="0 0 24 24"><path d="M4 8h3l1.5-2h7L17 8h3a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z"/><circle cx="12" cy="14" r="3.2"/></symbol>
            <symbol id="a-log" viewBox="0 0 24 24"><path d="M4 4h11l5 5v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z"/><polyline points="14 4 14 9 19 9"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></symbol>
            <symbol id="a-chevron" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></symbol>
            <symbol id="a-sidebar" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></symbol>
            <symbol id="a-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></symbol>
            <symbol id="a-pulse" viewBox="0 0 24 24"><polyline points="3 12 7 12 10 5 14 19 17 12 21 12"/></symbol>
            <symbol id="a-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11.2 14.2 15.5 9.9"/></symbol>
        </defs>
    </svg>

    <a class="admin-skip" href="#adminMain">মূল কন্টেন্টে যান</a>
    <div class="admin-shell">
        <div class="admin-scrim" id="adminScrim" hidden></div>

        <aside class="admin-sidebar" id="adminSidebar" aria-label="অ্যাডমিন প্যানেল">
            <a class="admin-brand" href="index.php" aria-label="Repdoc অ্যাডমিন — ড্যাশবোর্ড">
                <img src="assets/image/logo.png" alt="Repdoc" height="36">
            </a>

            <div class="admin-nav-search">
                <span class="material-icons admin-mi" aria-hidden="true">search</span>
                <input type="search" id="adminNavSearch" placeholder="মেনু খুঁজুন…" autocomplete="off" aria-label="মেনু খুঁজুন">
                <kbd>/</kbd>
            </div>
            <p class="admin-nav-empty" id="adminNavEmpty" role="status" aria-live="polite" hidden>কিছু পাওয়া যায়নি</p>

            <nav aria-label="অ্যাডমিন নেভিগেশন">
                <?php foreach ($navSections as $navSection): ?>
                    <?php
                    $sectionItems = [];
                    foreach ($navSection['keys'] as $navKey) {
                        if (isset($navItems[$navKey])) $sectionItems[$navKey] = $navItems[$navKey];
                    }
                    if ($sectionItems === []) continue;
                    ?>
                    <?php if (($navSection['label'] ?? '') !== '' && empty($navSection['pin'])): ?>
                        <p class="admin-side-label" data-nav-label><?= e($navSection['label']) ?></p>
                    <?php endif; ?>
                    <ul class="admin-links" data-nav-list>
                    <?php foreach ($sectionItems as $file => $item): ?>
                        <?php if (!empty($item['children']) && is_array($item['children'])): ?>
                            <?php
                            $childActive = admin_nav_child_active($item['children'], $active, $selectedTool);
                            $badgeSum = 0;
                            foreach ($item['children'] as $child) {
                                if (!empty($child['badge'])) $badgeSum += (int) ($badges[$child['badge']] ?? 0);
                            }
                            $groupId = 'navgroup-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $file);
                            $href    = (string) ($item['href'] ?? '');
                            ?>
                            <li class="admin-navgroup<?= $childActive ? ' is-current' : '' ?><?= ($href !== '' && $href === $active) ? ' is-active' : '' ?>"<?= !empty($item['search']) ? ' data-search="' . e($item['search']) . '"' : '' ?>>
                                <?php if ($href !== ''): ?>
                                    <div class="admin-link-row">
                                        <a class="admin-link" href="<?= e($href) ?>" title="<?= e($item['label']) ?>"<?= $href === $active ? ' aria-current="page"' : '' ?>>
                                            <span class="material-icons admin-mi" aria-hidden="true"><?= e($item['icon']) ?></span>
                                            <span class="admin-link-label"><?= e($item['label']) ?></span>
                                        </a>
                                        <button type="button"
                                                class="admin-group-toggle admin-caret<?= $childActive ? ' is-open' : '' ?>"
                                                id="<?= e($groupId) ?>-btn"
                                                aria-expanded="<?= $childActive ? 'true' : 'false' ?>"
                                                aria-controls="<?= e($groupId) ?>"
                                                aria-label="<?= e($item['label']) ?> — তালিকা">
                                            <span class="material-icons admin-chevron" aria-hidden="true">expand_more</span>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button type="button"
                                            class="admin-link admin-group-toggle<?= $childActive ? ' is-open' : '' ?>"
                                            title="<?= e($item['label']) ?>"
                                            id="<?= e($groupId) ?>-btn"
                                            aria-expanded="<?= $childActive ? 'true' : 'false' ?>"
                                            aria-controls="<?= e($groupId) ?>">
                                        <span class="material-icons admin-mi" aria-hidden="true"><?= e($item['icon']) ?></span>
                                        <span class="admin-link-label"><?= e($item['label']) ?></span>
                                        <span class="admin-badge" data-live-badge="all"<?= $badgeSum > 0 ? '' : ' hidden' ?>><?= $badgeSum ?></span><span class="admin-sr-only" data-live-badge-label="all"<?= $badgeSum > 0 ? '' : ' hidden' ?>>টি রিভিউয়ের অপেক্ষায়</span>
                                        <span class="material-icons admin-chevron" aria-hidden="true">expand_more</span>
                                    </button>
                                <?php endif; ?>
                                <ul class="admin-sublinks" id="<?= e($groupId) ?>"<?= $childActive ? '' : ' hidden' ?>>
                                    <?php foreach ($item['children'] as $childFile => $child): ?>
                                        <?php if (!empty($child['children']) && is_array($child['children'])): ?>
                                            <?php
                                            $nestedActive = admin_nav_child_active($child['children'], $active, $selectedTool);
                                            $nestedId = 'navsub-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $childFile);
                                            ?>
                                            <li class="admin-subgroup<?= $nestedActive ? ' is-current' : '' ?>"<?= !empty($child['search']) ? ' data-search="' . e($child['search']) . '"' : '' ?>>
                                                <button type="button"
                                                        class="admin-sublink admin-subtoggle<?= $nestedActive ? ' is-open' : '' ?>"
                                                        aria-expanded="<?= $nestedActive ? 'true' : 'false' ?>"
                                                        aria-controls="<?= e($nestedId) ?>">
                                                    <span class="material-icons admin-mi-sub" aria-hidden="true"><?= e($child['icon']) ?></span>
                                                    <span><?= e($child['label']) ?></span>
                                                    <span class="material-icons admin-chevron" aria-hidden="true">expand_more</span>
                                                </button>
                                                <ul class="admin-sublinks admin-sublinks-nested" id="<?= e($nestedId) ?>"<?= $nestedActive ? '' : ' hidden' ?>>
                                                    <?php foreach ($child['children'] as $subFile => $sub): ?>
                                                        <?php $subIsActive = $subFile === $active || ($selectedTool !== '' && $subFile === 'tool-manager.php?tool=' . $selectedTool); ?>
                                                        <li<?= $subIsActive ? ' class="is-active"' : '' ?><?= !empty($sub['search']) ? ' data-search="' . e($sub['search']) . '"' : '' ?>>
                                                            <a class="admin-sublink<?= $subIsActive ? ' is-active' : '' ?>"
                                                               href="<?= e($subFile) ?>"<?= $subIsActive ? ' aria-current="page"' : '' ?>>
                                                                <span class="material-icons admin-mi-sub" aria-hidden="true"><?= e($sub['icon']) ?></span>
                                                                <span><?= e($sub['label']) ?></span>
                                                                <?php if (!empty($sub['dot'])): ?>
                                                                    <span class="tool-dot is-<?= e($sub['dot']) ?>" title="<?= e($sub['dot_title'] ?? '') ?>" aria-hidden="true"></span><span class="admin-sr-only">(<?= e($sub['dot_title'] ?? '') ?>)</span>
                                                                <?php endif; ?>
                                                                <?php if (!empty($sub['tag'])): ?>
                                                                    <span class="admin-soon"><?= e($sub['tag']) ?></span>
                                                                <?php endif; ?>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </li>
                                        <?php else: ?>
                                            <?php
                                            $childIsActive = $childFile === $active || ($selectedTool !== '' && $childFile === 'tool-manager.php?tool=' . $selectedTool);
                                            if ($childFile === 'tool-manager.php' && $selectedTool !== '') $childIsActive = false;
                                            ?>
                                            <li<?= $childIsActive ? ' class="is-active"' : '' ?><?= !empty($child['search']) ? ' data-search="' . e($child['search']) . '"' : '' ?>>
                                                <a class="admin-sublink<?= $childIsActive ? ' is-active' : '' ?>"
                                                   href="<?= e($childFile) ?>"<?= $childIsActive ? ' aria-current="page"' : '' ?>>
                                                    <span class="material-icons admin-mi-sub" aria-hidden="true"><?= e($child['icon']) ?></span>
                                                    <span><?= e($child['label']) ?></span>
                                                    <?php if (!empty($child['dot'])): ?>
                                                        <span class="tool-dot is-<?= e($child['dot']) ?>" title="<?= e($child['dot_title'] ?? '') ?>" aria-hidden="true"></span><span class="admin-sr-only">(<?= e($child['dot_title'] ?? '') ?>)</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($child['tag'])): ?>
                                                        <span class="admin-soon"><?= e($child['tag']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($child['badge'])): $childCount = (int) ($badges[$child['badge']] ?? 0); ?>
                                                        <span class="admin-badge" data-live-badge="<?= e($child['badge']) ?>"<?= $childCount > 0 ? '' : ' hidden' ?>><?= $childCount ?></span><span class="admin-sr-only" data-live-badge-label="<?= e($child['badge']) ?>"<?= $childCount > 0 ? '' : ' hidden' ?>>টি রিভিউয়ের অপেক্ষায়</span>
                                                    <?php endif; ?>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php else: ?>
                            <?php
                            $isActive = $file === $active;
                            if ($file === 'tool-manager.php' && $selectedTool !== '') $isActive = false;
                            ?>
                            <li<?= $isActive ? ' class="is-active"' : '' ?><?= !empty($item['search']) ? ' data-search="' . e($item['search']) . '"' : '' ?>>
                                <a class="admin-link<?= $isActive ? ' is-active' : '' ?>"
                                   href="<?= e($file) ?>" title="<?= e($item['label']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                                    <span class="material-icons admin-mi" aria-hidden="true"><?= e($item['icon']) ?></span>
                                    <span class="admin-link-label"><?= e($item['label']) ?></span>
                                    <?php if (!empty($item['badge'])): $itemCount = (int) ($badges[$item['badge']] ?? 0); ?>
                                        <span class="admin-badge" data-live-badge="<?= e($item['badge']) ?>"<?= $itemCount > 0 ? '' : ' hidden' ?>><?= $itemCount ?></span><span class="admin-sr-only" data-live-badge-label="<?= e($item['badge']) ?>"<?= $itemCount > 0 ? '' : ' hidden' ?>>টি রিভিউয়ের অপেক্ষায়</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
            </nav>

            <div class="admin-side-user">
                <a href="profile.php" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
                    <img class="admin-avatar" src="<?= e($avatarSrc) ?>" alt="" aria-hidden="true">
                </a>
                <span class="who">
                    <strong><?= e($me['fullname'] !== '' ? $me['fullname'] : $me['email']) ?></strong>
                    <span><?= e(($me['role'] ?? '') === 'admin' ? 'অ্যাডমিন' : 'ইউজার') ?></span>
                </span>
                <span class="admin-side-actions">
                    <a class="icon-btn" href="../index.php" aria-label="সাইট দেখুন" title="সাইট দেখুন">
                        <span class="material-icons admin-mi" aria-hidden="true">open_in_new</span>
                    </a>
                    <a class="icon-btn" href="../public/logout.php" aria-label="লগআউট" title="লগআউট">
                        <span class="material-icons admin-mi" aria-hidden="true">logout</span>
                    </a>
                </span>
            </div>
        </aside>

        <div class="admin-content">
            <header class="admin-topbar">
                <button type="button" class="icon-btn" id="adminMenuBtn"
                        aria-label="নেভিগেশন খুলুন" aria-controls="adminSidebar" aria-expanded="false">
                    <span class="material-icons admin-mi" aria-hidden="true">menu</span>
                </button>
                <button type="button" class="icon-btn admin-rail-toggle" id="adminRailBtn"
                        aria-label="নেভিগেশন লুকান" title="সাইডবার দেখান / লুকান" aria-pressed="false">
                    <span class="material-icons admin-mi" aria-hidden="true">view_sidebar</span>
                </button>
                <a class="admin-topbar-brand" href="index.php" aria-label="Repdoc অ্যাডমিন — ড্যাশবোর্ড">
                    <img src="assets/image/logo.png" alt="Repdoc অ্যাডমিন" height="30">
                </a>
                <p class="admin-crumb">অ্যাডমিন <span aria-hidden="true">/</span> <?= e($title) ?></p>
                <div class="admin-topbar-right">
                    <?php if (($badges['users'] + $badges['entrepreneur']) > 0): ?>
                        <a class="pending-pill" href="users.php?status=pending" data-live-pending-pill
                           title="<?= (int) ($badges['users'] + $badges['entrepreneur']) ?>টি রিভিউয়ের অপেক্ষায়">
                            <span class="admin-badge" data-live-badge="all"><?= (int) ($badges['users'] + $badges['entrepreneur']) ?></span>
                            <span>পেন্ডিং</span><span class="admin-sr-only">(রিভিউয়ের অপেক্ষায়)</span>
                        </a>
                    <?php endif; ?>
                    <span class="admin-topbar-user" title="<?= e($me['email']) ?>">
                        <a href="profile.php" aria-label="আমার প্রোফাইল" title="আমার প্রোফাইল">
                            <img class="admin-avatar" src="<?= e($avatarSrc) ?>" alt="" aria-hidden="true">
                        </a>
                        <span class="who"><strong><?= e($me['fullname'] !== '' ? $me['fullname'] : $me['email']) ?></strong></span>
                    </span>
                    <a class="icon-btn" href="../public/logout.php" aria-label="লগআউট" title="লগআউট">
                        <span class="material-icons admin-mi" aria-hidden="true">logout</span>
                    </a>
                </div>
            </header>

            <main class="admin-main" id="adminMain" tabindex="-1">
                <div class="container">
    <?php
}

function admin_page_end(): void
{
    ?>
                </div>
            </main>
        </div>
    </div>

    <footer class="admin-footer">
        <span>Repdoc অ্যাডমিন · বগুড়া, বাংলাদেশ</span>
        <span>সর্বশেষ হালনাগাদ: <?= e(strtr(date('d/m/Y', (int) filemtime(__FILE__)), ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'])) ?></span>
    </footer>
    <div class="admin-toasts" id="adminToasts" aria-live="polite"></div>

    <?php
    /* Mobile quick bar (≤860px only, styled in admin-theme.css): the four
       most-used destinations, reachable without opening the drawer. */
    $qbScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $qbTool = $qbScript === 'tool-manager.php' ? trim((string) ($_GET['tool'] ?? '')) : '';
    ?>
    <nav class="admin-quickbar" aria-label="দ্রুত অ্যাক্সেস">
        <a class="admin-quick-item<?= $qbScript === 'users.php' ? ' is-active' : '' ?>" href="users.php">
            <span class="material-icons" aria-hidden="true">group</span><span>ইউজার</span>
        </a>
        <a class="admin-quick-item<?= $qbTool === 'bdris-tools' ? ' is-active' : '' ?>" href="tool-manager.php?tool=bdris-tools">
            <span class="material-icons" aria-hidden="true">travel_explore</span><span>BDRIS Tools</span>
        </a>
        <a class="admin-quick-item<?= str_starts_with($qbScript, 'my-union') ? ' is-active' : '' ?>" href="my-union.php">
            <span class="material-icons" aria-hidden="true">account_balance</span><span>আমার ইউনিয়ন</span>
        </a>
        <a class="admin-quick-item<?= $qbScript === 'backup.php' ? ' is-active' : '' ?>" href="backup.php">
            <span class="material-icons" aria-hidden="true">backup</span><span>ব্যাকআপ</span>
        </a>
    </nav>

    <script>
    (function () {
        var btn = document.getElementById('adminMenuBtn');
        var sidebar = document.getElementById('adminSidebar');
        var scrim = document.getElementById('adminScrim');
        if (!btn || !sidebar) return;
        var content = document.querySelector('.admin-content');
        var quickbar = document.querySelector('.admin-quickbar');
        var mobile = window.matchMedia('(max-width: 1023px)');

        function isOpen() { return sidebar.classList.contains('is-open'); }

        /* Closed drawer on mobile must not be tabbable; open drawer
           traps focus and makes the rest of the page inert. */
        function syncInert() {
            var open = isOpen() && mobile.matches;
            if ('inert' in sidebar) sidebar.inert = mobile.matches && !open;
            if (content && 'inert' in content) content.inert = open;
            if (quickbar && 'inert' in quickbar) quickbar.inert = open;
            document.body.classList.toggle('admin-drawer-open', open);
        }

        function setOpen(open, restoreFocus) {
            var was = isOpen();
            sidebar.classList.toggle('is-open', open);
            if (scrim) scrim.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.setAttribute('aria-label', open ? 'নেভিগেশন বন্ধ করুন' : 'নেভিগেশন খুলুন');
            syncInert();
            if (open && mobile.matches) {
                var search = document.getElementById('adminNavSearch');
                var first = search || sidebar.querySelector('a[href], button');
                if (first) first.focus();
            } else if (!open && was && restoreFocus !== false && mobile.matches) {
                btn.focus();
            }
        }
        window.repdocAdminOpenDrawer = function () { setOpen(true); };

        btn.addEventListener('click', function () { setOpen(!isOpen()); });
        if (scrim) scrim.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (ev) {
            if (!isOpen() || !mobile.matches) return;
            if (ev.key === 'Escape') { setOpen(false); return; }
            if (ev.key !== 'Tab') return;
            var focusable = Array.prototype.filter.call(
                sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])'),
                function (el) { return el.offsetParent !== null || el === document.activeElement; }
            );
            if (!focusable.length) return;
            var first = focusable[0], last = focusable[focusable.length - 1];
            if (ev.shiftKey && (document.activeElement === first || !sidebar.contains(document.activeElement))) {
                ev.preventDefault(); last.focus();
            } else if (!ev.shiftKey && (document.activeElement === last || !sidebar.contains(document.activeElement))) {
                ev.preventDefault(); first.focus();
            }
        });
        if (mobile.addEventListener) mobile.addEventListener('change', function () {
            if (!mobile.matches) setOpen(false, false); else syncInert();
        });
        syncInert();

        // Collapsible nav groups. The group holding the current page
        // starts open; toggling only changes this panel.
        document.querySelectorAll('.admin-group-toggle').forEach(function (toggle) {
            var list = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!list) return;
            toggle.addEventListener('click', function () {
                var open = toggle.getAttribute('aria-expanded') === 'true';
                if (!open) {
                    /* One-open accordion: opening a top-level group closes
                       the other top-level groups in the sidebar. */
                    document.querySelectorAll('.admin-links > li .admin-group-toggle[aria-expanded="true"]').forEach(function (other) {
                        if (other === toggle) return;
                        var otherList = document.getElementById(other.getAttribute('aria-controls'));
                        other.setAttribute('aria-expanded', 'false');
                        other.classList.remove('is-open');
                        if (otherList) otherList.hidden = true;
                    });
                }
                toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
                toggle.classList.toggle('is-open', !open);
                list.hidden = open;
            });
        });
        document.querySelectorAll('.admin-subtoggle').forEach(function (toggle) {
            var list = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!list) return;
            toggle.addEventListener('click', function () {
                var open = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
                toggle.classList.toggle('is-open', !open);
                list.hidden = open;
            });
        });
    })();

    /* Desktop: collapse the sidebar to an icon rail (or bring it back).
       Remembered per browser, and applied before paint in <head>. */
    (function () {
        var btn = document.getElementById('adminRailBtn');
        var root = document.documentElement;
        if (!btn) return;

        function save(rail) {
            try { localStorage.setItem('repdoc-admin-rail', rail ? '1' : '0'); } catch (e) {}
        }

        function paint() {
            var rail = root.classList.contains('admin-rail');
            btn.setAttribute('aria-pressed', rail ? 'true' : 'false');
            btn.setAttribute('aria-label', rail ? 'নেভিগেশন দেখান' : 'নেভিগেশন লুকান');
        }

        function setRail(rail) {
            root.classList.toggle('admin-rail', rail);
            save(rail);
            paint();
        }

        paint();
        btn.addEventListener('click', function () {
            setRail(!root.classList.contains('admin-rail'));
        });

        var btn2 = document.getElementById('adminRailBtn2');
        if (btn2) btn2.addEventListener('click', function () {
            setRail(!root.classList.contains('admin-rail'));
        });

        /* A collapsed group is unusable inside an icon rail: clicking one
           brings the labels back and opens it. */
        document.addEventListener('click', function (ev) {
            var toggle = ev.target.closest ? ev.target.closest('.admin-group-toggle') : null;
            if (!toggle || !root.classList.contains('admin-rail')) return;
            setRail(false);
            var list = document.getElementById(toggle.getAttribute('aria-controls'));
            if (list) {
                list.hidden = false;
                toggle.setAttribute('aria-expanded', 'true');
                toggle.classList.add('is-open');
            }
        });
    })();
    </script>

    <script>
    /* Persistent panel actions: a form marked data-live posts in the background
       and the row / counters / badges update in place, with a toast for the
       result. The page fully reloads only when you switch sections.
       UX audit unit 1: busy-guard + spinner, no auto-reload on error
       (input stays, popup offers retry), refresh ignored on ok:false,
       warn toasts distinct + closeable, focus restored after replace. */
    (function () {
        var toasts = document.getElementById('adminToasts');

        function toast(message, kind) {
            if (!toasts || !message) return;
            var el = document.createElement('div');
            el.className = 'admin-toast' + (kind === 'error' ? ' is-error' : kind === 'warn' ? ' is-warn' : '');
            el.setAttribute('role', kind === 'ok' ? 'status' : 'alert');
            var text = document.createElement('span');
            text.className = 'admin-toast-text';
            text.textContent = message;
            el.appendChild(text);
            var timer = null;
            function dismiss() {
                if (timer) clearTimeout(timer);
                el.classList.add('is-out');
                setTimeout(function () { el.remove(); }, 380);
            }
            if (kind !== 'ok') {
                var close = document.createElement('button');
                close.type = 'button';
                close.className = 'admin-toast-close';
                close.setAttribute('aria-label', 'বার্তা বন্ধ করুন');
                close.innerHTML = '<span class="material-icons" aria-hidden="true">close</span>';
                close.addEventListener('click', dismiss);
                el.appendChild(close);
            }
            toasts.appendChild(el);
            /* Success auto-dismisses as before; warn stays longer,
               error stays until closed. */
            if (kind === 'ok') timer = setTimeout(dismiss, 3400);
            else if (kind === 'warn') timer = setTimeout(dismiss, 9000);
        }

        /* Error popup: input is untouched; retry resubmits the same form. */
        var popup = null, popupReturnFocus = null;
        function closePopup() {
            if (!popup) return;
            popup.remove(); popup = null;
            document.body.classList.remove('admin-drawer-open');
            if (popupReturnFocus && document.contains(popupReturnFocus)) popupReturnFocus.focus();
            popupReturnFocus = null;
        }
        function errorPopup(message, onRetry, loginUrl) {
            closePopup();
            popupReturnFocus = document.activeElement;
            popup = document.createElement('div');
            popup.className = 'admin-live-error-wrap';
            var box = document.createElement('div');
            box.className = 'admin-live-error';
            box.setAttribute('role', 'alertdialog');
            box.setAttribute('aria-modal', 'true');
            box.setAttribute('aria-label', 'ত্রুটি');
            var icon = document.createElement('span');
            icon.className = 'material-icons admin-live-error-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = 'error_outline';
            var msg = document.createElement('p');
            msg.textContent = message;
            var actions = document.createElement('div');
            actions.className = 'admin-live-error-actions';
            var primary = null;
            if (loginUrl) {
                primary = document.createElement('a');
                primary.className = 'btn btn-primary';
                primary.href = loginUrl;
                primary.target = '_blank';
                primary.rel = 'noopener';
                primary.textContent = 'আলাদা ট্যাবে লগইন করুন';
            } else if (onRetry) {
                primary = document.createElement('button');
                primary.type = 'button';
                primary.className = 'btn btn-primary';
                primary.textContent = 'আবার চেষ্টা করুন';
                primary.addEventListener('click', function () { closePopup(); onRetry(); });
            }
            var cancel = document.createElement('button');
            cancel.type = 'button';
            cancel.className = 'btn';
            cancel.textContent = 'বন্ধ করুন';
            cancel.addEventListener('click', closePopup);
            if (primary) actions.appendChild(primary);
            actions.appendChild(cancel);
            box.appendChild(icon); box.appendChild(msg); box.appendChild(actions);
            popup.appendChild(box);
            popup.addEventListener('click', function (ev) { if (ev.target === popup) closePopup(); });
            popup.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape') { ev.preventDefault(); closePopup(); }
                if (ev.key === 'Tab') {
                    var f = box.querySelectorAll('a[href], button');
                    if (!f.length) return;
                    var first = f[0], last = f[f.length - 1];
                    if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
                    else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
                }
            });
            document.body.appendChild(popup);
            document.body.classList.add('admin-drawer-open');
            (primary || cancel).focus();
        }


        /* ── Unit 3 shared helpers: custom confirm, plain-POST guard,
           GET loading, field-invalid marking (G2-01/10/15/25) ── */
        window.repdocToast = toast;
        window.repdocErrorPopup = errorPopup;

        var confirmState = null;
        function repdocConfirm(message, opts) {
            opts = opts || {};
            return new Promise(function (resolve) {
                if (confirmState) confirmState.finish(false);
                var returnFocus = document.activeElement;
                var wrap = document.createElement('div');
                wrap.className = 'admin-live-error-wrap admin-confirm-wrap';
                var box = document.createElement('div');
                box.className = 'admin-live-error';
                box.setAttribute('role', 'alertdialog');
                box.setAttribute('aria-modal', 'true');
                box.setAttribute('aria-label', opts.title || 'নিশ্চিত করুন');
                var icon = document.createElement('span');
                icon.className = 'material-icons admin-live-error-icon' + (opts.danger ? '' : ' is-info');
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = opts.danger ? 'warning' : 'help_outline';
                var msg = document.createElement('p');
                msg.textContent = message;
                var actions = document.createElement('div');
                actions.className = 'admin-live-error-actions';
                var cancel = document.createElement('button');
                cancel.type = 'button'; cancel.className = 'btn';
                cancel.textContent = opts.cancelLabel || 'ফিরে যান';
                var ok = document.createElement('button');
                ok.type = 'button';
                ok.className = 'btn ' + (opts.danger ? 'btn-danger' : 'btn-primary');
                ok.textContent = opts.okLabel || 'হ্যাঁ, নিশ্চিত করুন';
                actions.appendChild(cancel); actions.appendChild(ok);
                box.appendChild(icon); box.appendChild(msg); box.appendChild(actions);
                wrap.appendChild(box);
                function finish(v) {
                    if (confirmState && confirmState.wrap === wrap) confirmState = null;
                    wrap.remove();
                    document.body.classList.remove('admin-drawer-open');
                    if (returnFocus && document.contains(returnFocus)) returnFocus.focus({ preventScroll: true });
                    resolve(v);
                }
                confirmState = { wrap: wrap, finish: finish };
                cancel.addEventListener('click', function () { finish(false); });
                ok.addEventListener('click', function () { finish(true); });
                wrap.addEventListener('click', function (ev) { if (ev.target === wrap) finish(false); });
                wrap.addEventListener('keydown', function (ev) {
                    if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); finish(false); }
                    if (ev.key === 'Tab') {
                        var f = [cancel, ok];
                        var first = f[0], last = f[f.length - 1];
                        if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
                        else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
                    }
                });
                document.body.appendChild(wrap);
                document.body.classList.add('admin-drawer-open');
                cancel.focus();
            });
        }
        window.repdocConfirm = repdocConfirm;
        /* G3-02: switches in live forms save on toggle (Ajax + busy). */
        document.addEventListener('change', function (ev) {
            var input = ev.target;
            if (!input || input.type !== 'checkbox' || !input.closest('.adm-switch')) return;
            var form = input.closest('form[data-live]');
            if (!form || form.dataset.liveBusy === '1') return;
            input.setAttribute('aria-busy', 'true');
            if (form.requestSubmit) form.requestSubmit();
        });

        /* data-confirm on a form or its submitter: custom named confirm
           instead of native confirm(). Capture phase so it runs before
           the data-live handler; the confirmed resubmit carries the
           original submitter so decision buttons keep their value. */
        document.addEventListener('submit', function (ev) {
            var form = ev.target;
            if (!form || form.tagName !== 'FORM') return;
            var submitter = ev.submitter || null;
            var msg = (submitter && submitter.getAttribute('data-confirm'))
                || form.getAttribute('data-confirm') || '';
            if (!msg || form.dataset.confirmOk === '1') return;
            ev.preventDefault();
            ev.stopPropagation();
            if (form.dataset.confirmPending === '1') return;
            form.dataset.confirmPending = '1';
            var danger = (submitter && submitter.hasAttribute('data-confirm-danger'))
                || form.hasAttribute('data-confirm-danger');
            var okLabel = (submitter && submitter.getAttribute('data-confirm-ok'))
                || form.getAttribute('data-confirm-ok') || '';
            repdocConfirm(msg, { danger: danger, okLabel: okLabel || undefined }).then(function (yes) {
                delete form.dataset.confirmPending;
                if (!yes) return;
                form.dataset.confirmOk = '1';
                try {
                    if (submitter && document.contains(submitter) && form.requestSubmit) form.requestSubmit(submitter);
                    else if (form.requestSubmit) form.requestSubmit();
                    else form.submit();
                } finally {
                    setTimeout(function () { delete form.dataset.confirmOk; }, 0);
                }
            });
        }, true);

        function markBusy(form, submitter) {
            form.classList.add('is-busy');
            form.setAttribute('aria-busy', 'true');
            var btn = submitter || form.querySelector('[type="submit"]');
            if (btn && btn.tagName === 'BUTTON' && !btn.querySelector('.admin-btn-spinner')) {
                btn.setAttribute('aria-busy', 'true');
                var spinner = document.createElement('span');
                spinner.className = 'admin-btn-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                btn.insertBefore(spinner, btn.firstChild);
            }
            /* Disable the OTHER submit buttons only: disabling the
               submitter itself in the submit handler drops its
               name/value from the posted data. The dataset guard below
               is what actually blocks a second submit. */
            form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(function (b) {
                if (b !== btn && !b.disabled) b.disabled = true;
            });
        }

        /* Plain-POST double-submit lock + spinner, and a loading
           indicator on GET search/filter submits. Bubble phase, so
           page validation that preventDefault()s runs first. */
        document.addEventListener('submit', function (ev) {
            var form = ev.target;
            if (!form || form.tagName !== 'FORM' || ev.defaultPrevented) return;
            var method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'post' && !form.hasAttribute('data-live')) {
                if (form.dataset.postBusy === '1') { ev.preventDefault(); return; }
                form.dataset.postBusy = '1';
                markBusy(form, ev.submitter || null);
            } else if (method === 'get') {
                if (form.dataset.getBusy === '1') { ev.preventDefault(); return; }
                form.dataset.getBusy = '1';
                markBusy(form, ev.submitter || null);
            }
        });

        /* Loading indicator on pager/filter links (data-loading). */
        document.addEventListener('click', function (ev) {
            var a = ev.target.closest ? ev.target.closest('a[data-loading]') : null;
            if (!a || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
            if (a.classList.contains('is-disabled') || a.getAttribute('aria-disabled') === 'true') {
                ev.preventDefault(); return;
            }
            if (a.dataset.loadingBusy === '1') { ev.preventDefault(); return; }
            a.dataset.loadingBusy = '1';
            a.classList.add('is-loading');
            a.setAttribute('aria-busy', 'true');
            var spinner = document.createElement('span');
            spinner.className = 'admin-btn-spinner';
            spinner.setAttribute('aria-hidden', 'true');
            a.insertBefore(spinner, a.firstChild);
        });

        /* Native validation failures: highlight + aria-invalid, cleared
           as soon as the field is edited. */
        document.addEventListener('invalid', function (ev) {
            if (ev.target && ev.target.setAttribute) ev.target.setAttribute('aria-invalid', 'true');
        }, true);
        document.addEventListener('input', function (ev) {
            if (ev.target && ev.target.removeAttribute) ev.target.removeAttribute('aria-invalid');
        });
        document.addEventListener('change', function (ev) {
            if (ev.target && ev.target.removeAttribute) ev.target.removeAttribute('aria-invalid');
        });

        /* Action menus: aria-haspopup everywhere; opening focuses the
           first item (not a password input buried in the menu). */
        document.querySelectorAll('[data-action-menu]').forEach(function (b) {
            b.setAttribute('aria-haspopup', 'true');
        });

        function closeMenus() {
            document.querySelectorAll('.action-menu:not([hidden])').forEach(function (card) {
                card.hidden = true;
                var owner = document.querySelector('[data-action-menu][aria-controls="' + card.id + '"]');
                if (owner) owner.setAttribute('aria-expanded', 'false');
            });
        }

        var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        /* Field-level error (res.field = input name, res.fields =
           {name: message}): highlight + message under the field +
           focus, so a server validation error points at its field
           instead of only a toast (G3-07). */
        function markFieldErrors(form, res) {
            if (!form || !document.contains(form)) return;
            var fields = {};
            if (res.fields && typeof res.fields === 'object') fields = res.fields;
            else if (res.field) fields[res.field] = res.message || '';
            var first = null;
            Object.keys(fields).forEach(function (name) {
                var input = form.querySelector('[name="' + CSS.escape(name) + '"]');
                if (!input) return;
                input.setAttribute('aria-invalid', 'true');
                var pick = input.closest ? input.closest('.adm-filepick') : null;
                if (pick) pick.classList.add('is-invalid');
                var anchor = pick || input;
                var note = document.createElement('span');
                note.className = 'adm-field-error';
                note.setAttribute('data-live-field-error', '1');
                note.setAttribute('role', 'alert');
                note.textContent = fields[name] || res.message || '';
                if (note.textContent) anchor.insertAdjacentElement('afterend', note);
                if (!first) first = input;
            });
            if (first) {
                first.scrollIntoView({ block: 'center', behavior: 'smooth' });
                first.focus({ preventScroll: true });
            }
        }

        function apply(res, form) {
            /* An error result must never reload the page away from the
               user's input: page listeners reload on res.refresh. */
            if (res.ok === false) delete res.refresh;

            if (res.remove) document.querySelectorAll(res.remove).forEach(function (el) { el.remove(); });

            if (res.replace && res.replace.selector) {
                var host = document.querySelector(res.replace.selector);
                if (host) {
                    /* Remember the focused control so focus can return to
                       its equivalent in the swapped-in markup. */
                    var active = document.activeElement;
                    var focusKey = null;
                    if (active && host.contains(active)) {
                        var peers = Array.prototype.slice.call(host.querySelectorAll(FOCUSABLE));
                        focusKey = {
                            id: active.id || '',
                            name: active.getAttribute('name') || '',
                            value: active.getAttribute('value') || '',
                            tag: active.tagName,
                            type: active.getAttribute('type') || '',
                            index: peers.indexOf(active)
                        };
                    }
                    host.outerHTML = res.replace.html;
                    if (focusKey) {
                        var fresh = document.querySelector(res.replace.selector);
                        var target = null;
                        if (fresh) {
                            if (focusKey.id) target = fresh.querySelector('#' + CSS.escape(focusKey.id));
                            if (!target && focusKey.name) {
                                var named = fresh.querySelectorAll('[name="' + CSS.escape(focusKey.name) + '"]');
                                named.forEach(function (el) {
                                    if (!target && (el.getAttribute('value') || '') === focusKey.value) target = el;
                                });
                                if (!target && named.length) target = named[0];
                            }
                            if (!target) {
                                var list = fresh.querySelectorAll(FOCUSABLE);
                                target = list[Math.min(focusKey.index, list.length - 1)] || list[0] || null;
                            }
                            if (!target && fresh.matches(FOCUSABLE)) target = fresh;
                        }
                        if (target) target.focus();
                    }
                }
            }

            if (res.prepend && res.prepend.selector) {
                var list = document.querySelector(res.prepend.selector);
                if (list) list.insertAdjacentHTML('afterbegin', res.prepend.html);
            }

            if (res.reset && res.ok !== false) {
                var form = document.querySelector(res.reset);
                if (form) form.reset();
            }

            if (res.stats) {
                Object.keys(res.stats).forEach(function (key) {
                    document.querySelectorAll('[data-live-stat="' + key + '"]').forEach(function (node) {
                        node.textContent = res.stats[key];
                    });
                });
            }

            if (res.badges) {
                Object.keys(res.badges).forEach(function (key) {
                    var value = parseInt(res.badges[key], 10) || 0;
                    document.querySelectorAll('[data-live-badge="' + key + '"]').forEach(function (badge) {
                        badge.textContent = value;
                        badge.hidden = value <= 0;
                    });
                    document.querySelectorAll('[data-live-badge-label="' + key + '"]').forEach(function (label) {
                        label.hidden = value <= 0;
                    });
                });
            }

            if (typeof res.pending === 'number') {
                document.querySelectorAll('[data-live-pending-pill]').forEach(function (pill) {
                    pill.hidden = res.pending <= 0;
                });
            }

            closeMenus();
            if (res.ok === false) markFieldErrors(form, res);
            document.dispatchEvent(new CustomEvent('repdoc:live-applied', { detail: res }));
        }

        function submitLive(form, submitter) {
            if (form.dataset.liveBusy === '1') return;
            form.dataset.liveBusy = '1';

            var data = new FormData(form);
            if (submitter && submitter.name) data.set(submitter.name, submitter.value);

            var btn = submitter || form.querySelector('[type="submit"]');
            var disabledByUs = [];
            form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(function (b) {
                if (!b.disabled) { b.disabled = true; disabledByUs.push(b); }
            });
            form.classList.add('is-busy');
            form.setAttribute('aria-busy', 'true');
            var spinner = null;
            if (btn && btn.tagName === 'BUTTON') {
                btn.setAttribute('aria-busy', 'true');
                spinner = document.createElement('span');
                spinner.className = 'admin-btn-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                btn.insertBefore(spinner, btn.firstChild);
            }

            form.querySelectorAll('[data-live-field-error]').forEach(function (n) { n.remove(); });
            form.querySelectorAll('.adm-filepick.is-invalid').forEach(function (n) { n.classList.remove('is-invalid'); });

            var controller = ('AbortController' in window) ? new AbortController() : null;
            var timeoutMs = parseInt(form.getAttribute('data-live-timeout') || '30000', 10) || 30000;
            var timedOut = false;
            var timer = controller ? setTimeout(function () { timedOut = true; controller.abort(); }, timeoutMs) : null;

            function retry() { submitLive(form, submitter && document.contains(submitter) ? submitter : null); }

            function finish() {
                if (timer) clearTimeout(timer);
                if (progressBox && progressBox.parentNode) progressBox.remove();
                disabledByUs.forEach(function (b) { if (document.contains(b)) b.disabled = false; });
                if (spinner && spinner.parentNode) spinner.remove();
                if (btn && document.contains(btn)) btn.removeAttribute('aria-busy');
                form.classList.remove('is-busy');
                form.removeAttribute('aria-busy');
                delete form.dataset.liveBusy;
            }
            function handleResult(status, okHttp, finalUrl, redirected, text) {
                var json = null;
                try { json = JSON.parse(text); } catch (err) { json = null; }
                var loginRedirect = redirected && /login/i.test(finalUrl || '');
                if (loginRedirect || status === 401) {
                    errorPopup('সেশন শেষ হয়ে গেছে। আপনার লেখা তথ্য এই পেজেই আছে — আলাদা ট্যাবে আবার লগইন করে তারপর আবার চেষ্টা করুন।',
                        null, finalUrl || '../public/login.php');
                    return;
                }
                if (!json) {
                    errorPopup('সার্ভার থেকে অপ্রত্যাশিত উত্তর এসেছে (HTTP ' + status + ')। আপনার লেখা তথ্য মুছেনি — আবার চেষ্টা করুন, অথবা পেজ রিফ্রেশ করে যাচাই করুন কাজটি হয়েছে কিনা।', retry);
                    return;
                }
                if (!okHttp && json.ok === undefined) json.ok = false;
                apply(json, form);
                var kind = (json.type === 'warn' || json.warn) ? 'warn'
                    : (json.ok === false || json.type === 'error') ? 'error' : 'ok';
                toast(json.message || (kind === 'ok' ? 'সংরক্ষণ হয়েছে।' : 'কাজটি সম্পন্ন করা যায়নি।'), kind);
            }
            function handleError(err) {
                if (timedOut || (err && err.name === 'AbortError')) {
                    errorPopup('সময় শেষ — সার্ভার উত্তর দেয়নি। কাজটি সার্ভারে চলতেও পারে, তাই আবার চেষ্টার আগে পেজ রিফ্রেশ করে যাচাই করুন। আপনার লেখা তথ্য এই পেজেই আছে।', retry);
                } else {
                    errorPopup('সংযোগে সমস্যা হয়েছে — কিছুই বদলায়নি। আপনার লেখা তথ্য এই পেজেই আছে, আবার চেষ্টা করুন।', retry);
                }
            }

            /* Upload progress (G3-R1): fetch() cannot report upload
               progress, so a form carrying a chosen file goes through
               XHR with a progress bar + percentage in the form. */
            var hasFile = Array.prototype.some.call(
                form.querySelectorAll('input[type="file"]'),
                function (f) { return f.files && f.files.length > 0; });
            var progressBox = null;
            if (hasFile && window.XMLHttpRequest) {
                progressBox = document.createElement('div');
                progressBox.className = 'adm-upload-progress';
                progressBox.innerHTML = '<div class="adm-upload-track" role="progressbar" aria-label="আপলোডের অগ্রগতি" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span class="adm-upload-bar"></span></div>'
                    + '<span class="adm-upload-text" role="status">আপলোড হচ্ছে… 0%</span>';
                form.appendChild(progressBox);
                var bar = progressBox.querySelector('.adm-upload-bar');
                var track = progressBox.querySelector('.adm-upload-track');
                var ptext = progressBox.querySelector('.adm-upload-text');
                var xhr = new XMLHttpRequest();
                xhr.open('POST', form.getAttribute('action') || location.pathname, true);
                xhr.withCredentials = true;
                xhr.setRequestHeader('X-Repdoc-Live', '1');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.timeout = timeoutMs;
                xhr.upload.addEventListener('progress', function (ev) {
                    if (!ev.lengthComputable) return;
                    var pct = Math.min(100, Math.round(ev.loaded * 100 / ev.total));
                    bar.style.width = pct + '%';
                    track.setAttribute('aria-valuenow', String(pct));
                    ptext.textContent = pct >= 100
                        ? 'আপলোড শেষ — সার্ভারে প্রসেস হচ্ছে…'
                        : 'আপলোড হচ্ছে… ' + pct + '% (' + (ev.loaded / 1048576).toFixed(1) + ' / ' + (ev.total / 1048576).toFixed(1) + ' MB)';
                });
                xhr.addEventListener('load', function () {
                    handleResult(xhr.status, xhr.status >= 200 && xhr.status < 300,
                        xhr.responseURL || '', !!xhr.responseURL && xhr.responseURL !== location.href,
                        xhr.responseText || '');
                    finish();
                });
                xhr.addEventListener('error', function () { handleError(null); finish(); });
                xhr.addEventListener('timeout', function () { timedOut = true; handleError(null); finish(); });
                xhr.send(data);
                return;
            }

            fetch(form.getAttribute('action') || location.pathname, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Repdoc-Live': '1', 'Accept': 'application/json' },
                signal: controller ? controller.signal : undefined
            })
            .then(function (response) {
                return response.text().then(function (text) {
                    handleResult(response.status, response.ok, response.url || '', response.redirected, text);
                });
            })
            .catch(handleError)
            .finally(finish);
        }

        document.addEventListener('submit', function (ev) {
            var form = ev.target;
            if (!form.matches || !form.matches('form[data-live]') || ev.defaultPrevented) return;
            ev.preventDefault();
            if (form.dataset.liveBusy === '1') return;
            submitLive(form, ev.submitter || null);
        });

        /* Full-row action menu: one Actions button opens a popup with every
           action for that row. Delegated, so rows swapped in by a live action
           keep working. */
        function placeMenu(card, owner) {
            var rect = owner.getBoundingClientRect();
            var width = Math.min(300, window.innerWidth - 16);
            card.style.width = width + 'px';
            card.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8)) + 'px';
            var top = rect.bottom + 6;
            var height = card.offsetHeight || 300;
            if (top + height > window.innerHeight - 8) top = Math.max(8, rect.top - height - 6);
            card.style.top = top + 'px';
        }

        function openMenu() {
            var card = document.querySelector('.action-menu:not([hidden])');
            if (!card) return null;
            var owner = document.querySelector('[data-action-menu][aria-controls="' + card.id + '"]');
            return owner ? { card: card, owner: owner } : null;
        }

        function repositionMenus() {
            var open = openMenu();
            if (open) placeMenu(open.card, open.owner);
        }

        document.addEventListener('click', function (ev) {
            var trigger = ev.target.closest ? ev.target.closest('[data-action-menu]') : null;
            if (trigger) {
                ev.preventDefault();
                var card = document.getElementById(trigger.getAttribute('aria-controls'));
                if (!card) return;
                var willOpen = card.hidden;
                closeMenus();
                card.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (willOpen) {
                    placeMenu(card, trigger);
                    var first = card.querySelector('button:not([disabled]), a[href], input:not([disabled])');
                    if (first) first.focus({ preventScroll: true });
                }
                return;
            }
            if (!ev.target.closest || !ev.target.closest('.action-menu')) closeMenus();
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Escape') return;
            var open = openMenu();
            closeMenus();
            if (open && open.owner) open.owner.focus({ preventScroll: true });
        });

        document.addEventListener('focusin', function (ev) {
            var open = openMenu();
            if (open && !open.card.contains(ev.target)
                && !(ev.target.closest && ev.target.closest('[data-action-menu]'))) {
                closeMenus();
            }
        });

        window.addEventListener('scroll', repositionMenus, { capture: true, passive: true });
        window.addEventListener('resize', repositionMenus);
    })();
    </script>

    <script>
    (function () {
        var input = document.getElementById('adminNavSearch');
        if (!input) return;
        var empty = document.getElementById('adminNavEmpty');
        var snapshot = null;

        function haystack(el) {
            var text = el.textContent;
            if (el.getAttribute('data-search')) text += ' ' + el.getAttribute('data-search');
            el.querySelectorAll('[data-search]').forEach(function (n) {
                text += ' ' + n.getAttribute('data-search');
            });
            return text.toLowerCase();
        }

        /* Remember the pre-search group state so clearing the query
           restores exactly what was open/closed before. */
        function takeSnapshot() {
            snapshot = [];
            document.querySelectorAll('#adminSidebar nav [data-nav-list], #adminSidebar nav [data-nav-label], #adminSidebar nav li, #adminSidebar nav .admin-sublinks').forEach(function (el) {
                snapshot.push({ el: el, hidden: el.hidden });
            });
            document.querySelectorAll('#adminSidebar .admin-group-toggle, #adminSidebar .admin-subtoggle').forEach(function (el) {
                snapshot.push({ el: el, expanded: el.getAttribute('aria-expanded'), open: el.classList.contains('is-open') });
            });
        }
        function restoreSnapshot() {
            if (!snapshot) return;
            snapshot.forEach(function (row) {
                if ('hidden' in row) row.el.hidden = row.hidden;
                if ('expanded' in row) {
                    row.el.setAttribute('aria-expanded', row.expanded);
                    row.el.classList.toggle('is-open', row.open);
                }
            });
            snapshot = null;
        }

        function filter() {
            var query = input.value.trim().toLowerCase();
            if (query === '') {
                restoreSnapshot();
                if (empty) empty.hidden = true;
                return;
            }
            if (!snapshot) takeSnapshot();
            var anyVisible = false;
            document.querySelectorAll('#adminSidebar nav [data-nav-list]').forEach(function (list) {
                var visible = 0;
                list.querySelectorAll(':scope > li').forEach(function (item) {
                    var match = haystack(item).indexOf(query) !== -1;
                    item.hidden = !match;
                    if (match) {
                        visible++;
                        item.querySelectorAll('.admin-sublinks').forEach(function (sub) { sub.hidden = false; });
                        item.querySelectorAll('.admin-group-toggle, .admin-subtoggle').forEach(function (toggle) {
                            toggle.setAttribute('aria-expanded', 'true');
                            toggle.classList.add('is-open');
                        });
                    }
                });
                list.querySelectorAll('.admin-sublinks > li').forEach(function (nested) {
                    nested.hidden = haystack(nested).indexOf(query) === -1;
                });
                list.hidden = visible === 0;
                if (visible > 0) anyVisible = true;
                var label = list.previousElementSibling;
                if (label && label.hasAttribute('data-nav-label')) label.hidden = list.hidden;
            });
            if (empty) empty.hidden = anyVisible;
        }

        input.addEventListener('input', filter);

        document.addEventListener('keydown', function (ev) {
            if (ev.key !== '/' || ev.ctrlKey || ev.metaKey || ev.altKey) return;
            var target = ev.target;
            if (target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.isContentEditable)) return;
            ev.preventDefault();
            /* On mobile the search lives in the drawer: open it first. */
            var sidebar = document.getElementById('adminSidebar');
            if (window.innerWidth <= 1023 && sidebar && !sidebar.classList.contains('is-open')
                && window.repdocAdminOpenDrawer) {
                window.repdocAdminOpenDrawer();
            }
            input.focus();
        });
    })();
    </script>
<?php if (function_exists('repdoc_device_popup_html')) echo repdoc_device_popup_html(); ?>
</body>
</html>
    <?php
}

/** Render a flash/notice alert once. */
function admin_notice(): void
{
    $flash = flash_get();
    if (!$flash) return;

    $map = ['ok' => 'alert-success', 'error' => 'alert-error', 'warn' => 'alert-warning'];
    $class = $map[$flash['type']] ?? 'alert-info';
    $role = ($flash['type'] ?? '') === 'error' ? 'alert' : 'status';
    echo '<div class="alert ' . $class . '" role="' . $role . '">' . e((string) $flash['message']) . '</div>';
}
