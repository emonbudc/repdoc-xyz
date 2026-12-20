<?php
declare(strict_types=1);

/**
 * Repdoc Blog — engine (2026-12-03).
 *
 * Public blog at /blogs/ — only admins publish; logged-in users comment.
 * Storage: blog_* tables in the central Repdoc DB, created ensure-on-use
 * with dual-dialect DDL (SQLite locally, MySQL on the host). Every MySQL
 * CREATE carries ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 — without it the
 * table inherits the host default (latin1) and Bangla inserts fail
 * (lactating lesson, 2026-11-29).
 *
 * Comment moderation (owner-approved model): a user's FIRST comment
 * stays 'pending' until an admin approves one; after that, comments are
 * auto-approved. Comments with >2 links are always held for review.
 */

require_once __DIR__ . '/official_links.php';

if (!function_exists('blog_strip_expired_grace')) {
    /**
     * Expired grace-period notice (ended 13 Dec 2026): drop any block
     * (p/li/div/section/aside/blockquote) that pairs the ১৩ ডিসেম্বর
     * date with grace/মেয়াদ wording, then any leftover sentence with
     * the same pairing. Narrow on purpose — ordinary mentions of the
     * date stay untouched.
     */
    function blog_strip_expired_grace(string $html): string
    {
        if ($html === '' || (!str_contains($html, '১৩ ডিসেম্বর') && !str_contains($html, '13 ডিসেম্বর'))) {
            return $html;
        }
        $date = '(?:১৩|13)\s*ডিসেম্বর';
        $word = '(?:গ্রেস|grace|মেয়াদ)';
        $out = preg_replace(
            '#<(p|li|div|section|aside|blockquote)\b[^>]*>(?:(?!</\1>).)*?' . $date . '(?:(?!</\1>).)*?' . $word . '(?:(?!</\1>).)*?</\1>#isu',
            '',
            $html
        );
        if (is_string($out)) $html = $out;
        $out = preg_replace(
            '#<(p|li|div|section|aside|blockquote)\b[^>]*>(?:(?!</\1>).)*?' . $word . '(?:(?!</\1>).)*?' . $date . '(?:(?!</\1>).)*?</\1>#isu',
            '',
            $html
        );
        if (is_string($out)) $html = $out;
        // Plain-text / inline leftovers (excerpt, meta description).
        $out = preg_replace('/[^।.!?\n]*(?:' . $date . '[^।.!?\n]*' . $word . '|' . $word . '[^।.!?\n]*' . $date . ')[^।.!?\n]*[।.!?]?/isu', '', $html);
        if (is_string($out)) $html = trim(preg_replace('/\s{2,}/u', ' ', $out) ?? $out);
        return $html;
    }
}

if (!function_exists('blog_purge_expired_grace')) {
    /**
     * One-time DB cleanup (2026-12-20): permanently remove the expired
     * grace notice from stored post content/excerpt/meta, instead of
     * stripping it at render time forever. Originals are backed up to
     * love/grace-purge-backup-20261220.json before any UPDATE; a flag
     * file makes it run once. Fail-open: any error leaves posts as-is
     * and the render-time strip keeps covering the page.
     */
    function blog_purge_expired_grace(PDO $db): void
    {
        $flag = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'grace-purge-20261220.done';
        if (is_file($flag)) return;
        try {
            $rows = $db->query(
                "SELECT id, slug, excerpt, content_html, meta_desc FROM blog_posts
                 WHERE content_html LIKE '%১৩ ডিসেম্বর%' OR content_html LIKE '%13 ডিসেম্বর%'
                    OR excerpt LIKE '%১৩ ডিসেম্বর%' OR excerpt LIKE '%13 ডিসেম্বর%'
                    OR meta_desc LIKE '%১৩ ডিসেম্বর%' OR meta_desc LIKE '%13 ডিসেম্বর%'"
            )->fetchAll(PDO::FETCH_ASSOC);
            $changed = [];
            foreach ($rows as $row) {
                $new = [
                    'excerpt'      => blog_strip_expired_grace((string) $row['excerpt']),
                    'content_html' => blog_strip_expired_grace((string) $row['content_html']),
                    'meta_desc'    => blog_strip_expired_grace((string) $row['meta_desc']),
                ];
                if ($new['excerpt'] !== (string) $row['excerpt']
                    || $new['content_html'] !== (string) $row['content_html']
                    || $new['meta_desc'] !== (string) $row['meta_desc']) {
                    $changed[] = ['row' => $row, 'new' => $new];
                }
            }
            if ($changed !== []) {
                $backup = REPDOC_LOVE . DIRECTORY_SEPARATOR . 'grace-purge-backup-20261220.json';
                if (!is_file($backup)) {
                    $saved = @file_put_contents(
                        $backup,
                        json_encode(array_map(static fn (array $c): array => $c['row'], $changed), JSON_UNESCAPED_UNICODE),
                        LOCK_EX
                    );
                    if ($saved === false) return; // no backup, no purge
                }
                $st = $db->prepare('UPDATE blog_posts SET excerpt = ?, content_html = ?, meta_desc = ? WHERE id = ?');
                foreach ($changed as $c) {
                    $st->execute([$c['new']['excerpt'], $c['new']['content_html'], $c['new']['meta_desc'], (int) $c['row']['id']]);
                }
            }
            @file_put_contents($flag, date('c') . ' changed=' . count($changed) . "\n", LOCK_EX);
        } catch (Throwable $e) {
            // Leave the flag unwritten so a later request can retry.
        }
    }
}

if (!function_exists('blog_ensure_tables')) {
    function blog_ensure_tables(): void
    {
        $db = repdoc_db();
        if (!$db) return;
        static $done = false;
        if ($done) return;
        $done = true;
        try {
            $mysql  = ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
            $idCol  = $mysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
            $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
            $slug   = $mysql ? 'VARCHAR(190)' : 'TEXT';
            $dt     = $mysql ? 'DATETIME' : 'TEXT';
            $topic  = $mysql ? 'VARCHAR(40)' : 'TEXT';

            $db->exec("CREATE TABLE IF NOT EXISTS blog_categories (
                id $idCol,
                slug $slug NOT NULL UNIQUE,
                name_bn TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                sort_order INTEGER NOT NULL DEFAULT 0
            )$suffix");
            $db->exec("CREATE TABLE IF NOT EXISTS blog_posts (
                id $idCol,
                slug $slug NOT NULL UNIQUE,
                title TEXT NOT NULL DEFAULT '',
                excerpt TEXT NOT NULL DEFAULT '',
                content_html TEXT NOT NULL DEFAULT '',
                cover_image TEXT NOT NULL DEFAULT '',
                cover_alt TEXT NOT NULL DEFAULT '',
                category_id INTEGER NOT NULL DEFAULT 0,
                author_id INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'draft',
                featured INTEGER NOT NULL DEFAULT 0,
                meta_title TEXT NOT NULL DEFAULT '',
                meta_desc TEXT NOT NULL DEFAULT '',
                related_tool_label TEXT NOT NULL DEFAULT '',
                related_tool_url TEXT NOT NULL DEFAULT '',
                official_topic $topic NULL,
                views INTEGER NOT NULL DEFAULT 0,
                published_at $dt NULL,
                created_at $dt NULL,
                updated_at $dt NULL
            )$suffix");
            $db->exec("CREATE TABLE IF NOT EXISTS blog_tags (
                id $idCol,
                slug $slug NOT NULL UNIQUE,
                name TEXT NOT NULL DEFAULT ''
            )$suffix");
            $db->exec("CREATE TABLE IF NOT EXISTS blog_post_tags (
                post_id INTEGER NOT NULL,
                tag_id INTEGER NOT NULL
            )$suffix");
            $db->exec("CREATE TABLE IF NOT EXISTS blog_comments (
                id $idCol,
                post_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                parent_id INTEGER NOT NULL DEFAULT 0,
                body TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                ip TEXT NOT NULL DEFAULT '',
                created_at $dt NULL,
                edited_at $dt NULL
            )$suffix");
            $db->exec("CREATE TABLE IF NOT EXISTS blog_comment_reports (
                id $idCol,
                comment_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                reason TEXT NOT NULL DEFAULT '',
                created_at $dt NULL
            )$suffix");
            try { $db->exec('CREATE INDEX idx_blog_comments_post ON blog_comments (post_id, status)'); } catch (Throwable $e) {}
            try { $db->exec('CREATE INDEX idx_blog_posts_status ON blog_posts (status, published_at)'); } catch (Throwable $e) {}

            if ($mysql) {
                foreach (['blog_categories', 'blog_posts', 'blog_tags', 'blog_post_tags', 'blog_comments', 'blog_comment_reports'] as $t) {
                    $coll = $db->query("SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t'")->fetchColumn();
                    if ($coll !== false && stripos((string) $coll, 'utf8mb4') !== 0) {
                        $db->exec("ALTER TABLE $t CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    }
                }
            }
            // Related-tool card columns (Editorial redesign, 2026-12-05) and
            // the official-links topic column (Blog Phase A, 2026-12-06) —
            // idempotent ADD COLUMN for installs whose blog_posts predates
            // them; the table itself is InnoDB/utf8mb4 on MySQL, so the new
            // columns inherit the table charset.
            try {
                $cols = [];
                if ($mysql) {
                    foreach ($db->query('SHOW COLUMNS FROM blog_posts')->fetchAll(PDO::FETCH_ASSOC) as $r) $cols[] = (string) $r['Field'];
                } else {
                    foreach ($db->query('PRAGMA table_info(blog_posts)')->fetchAll(PDO::FETCH_ASSOC) as $r) $cols[] = (string) $r['name'];
                }
                if (!in_array('related_tool_label', $cols, true)) {
                    $db->exec("ALTER TABLE blog_posts ADD COLUMN related_tool_label TEXT NOT NULL DEFAULT ''");
                }
                if (!in_array('related_tool_url', $cols, true)) {
                    $db->exec("ALTER TABLE blog_posts ADD COLUMN related_tool_url TEXT NOT NULL DEFAULT ''");
                }
                if (!in_array('official_topic', $cols, true)) {
                    $db->exec("ALTER TABLE blog_posts ADD COLUMN official_topic " . ($mysql ? 'VARCHAR(40)' : 'TEXT') . " NULL");
                }
                // Seed: the CV guide post carries the CV Maker card.
                $db->exec("UPDATE blog_posts SET related_tool_label = 'CV Maker খুলুন', related_tool_url = '/genaretor/cvmaker/' WHERE slug = 'professional-cv-banano-guide' AND related_tool_url = ''");
            } catch (Throwable $e) {}
        } catch (Throwable $e) {}
        blog_seed();
        blog_purge_expired_grace($db);
        // Flip due scheduled posts to published (checked on each ensure,
        // which runs once per request at most).
        try {
            $db2 = repdoc_db();
            if ($db2) {
                $db2->prepare("UPDATE blog_posts SET status = 'published' WHERE status = 'scheduled' AND published_at IS NOT NULL AND published_at <= ?")
                    ->execute([date('Y-m-d H:i:s')]);
            }
        } catch (Throwable $e) {}
    }
}

if (!function_exists('blog_seed')) {
    /** Seed categories + the 5 launch posts once (only when tables are empty). */
    function blog_seed(): void
    {
        $db = repdoc_db();
        if (!$db) return;
        try {
            $catCount = (int) $db->query('SELECT COUNT(*) FROM blog_categories')->fetchColumn();
            if ($catCount === 0) {
                require_once __DIR__ . '/blog_seed.php';
                $st = $db->prepare('INSERT INTO blog_categories (slug, name_bn, description, sort_order) VALUES (?, ?, ?, ?)');
                foreach (blog_seed_categories() as $i => $c) {
                    $st->execute([$c['slug'], $c['name'], $c['desc'], $i + 1]);
                }
            }
            $postCount = (int) $db->query('SELECT COUNT(*) FROM blog_posts')->fetchColumn();
            if ($postCount === 0) {
                if (!function_exists('blog_seed_posts')) {
                    require_once __DIR__ . '/blog_seed.php';
                }
                $catIds = [];
                foreach ($db->query('SELECT id, slug FROM blog_categories')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $catIds[(string) $r['slug']] = (int) $r['id'];
                }
                $tagIds = [];
                $tagSt = $db->prepare('INSERT INTO blog_tags (slug, name) VALUES (?, ?)');
                $ptSt  = $db->prepare('INSERT INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)');
                $st = $db->prepare('INSERT INTO blog_posts (slug, title, excerpt, content_html, cover_image, cover_alt, category_id, author_id, status, featured, meta_title, meta_desc, views, published_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, \'published\', ?, ?, ?, 0, ?, ?, ?)');
                foreach (blog_seed_posts() as $p) {
                    $now = (string) $p['published_at'];
                    $st->execute([
                        $p['slug'], $p['title'], $p['excerpt'], $p['content'],
                        'blogs/uploads/' . $p['cover'], $p['cover_alt'],
                        $catIds[$p['category']] ?? 0, !empty($p['featured']) ? 1 : 0,
                        $p['title'], $p['excerpt'], $now, $now, $now,
                    ]);
                    $postId = (int) $db->lastInsertId();
                    foreach (($p['tags'] ?? []) as $tag) {
                        $tslug = blog_slugify((string) $tag);
                        if (!isset($tagIds[$tslug])) {
                            $tagSt->execute([$tslug, (string) $tag]);
                            $tagIds[$tslug] = (int) $db->lastInsertId();
                        }
                        $ptSt->execute([$postId, $tagIds[$tslug]]);
                    }
                }
            }
        } catch (Throwable $e) {}
    }
}

if (!function_exists('blog_slugify')) {
    function blog_slugify(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        return trim($s, '-') ?: 'post';
    }
}

if (!function_exists('blog_categories')) {
    /** @return array<int,array> categories with published-post counts */
    function blog_categories(bool $withCounts = true): array
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $rows = $db->query('SELECT * FROM blog_categories ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
            if ($withCounts) {
                $counts = [];
                foreach ($db->query("SELECT category_id, COUNT(*) c FROM blog_posts WHERE status = 'published' GROUP BY category_id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $counts[(int) $r['category_id']] = (int) $r['c'];
                }
                foreach ($rows as &$r) $r['post_count'] = $counts[(int) $r['id']] ?? 0;
            }
            return $rows;
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('blog_category_by_slug')) {
    function blog_category_by_slug(string $slug): ?array
    {
        foreach (blog_categories(true) as $c) {
            if ($c['slug'] === $slug) return $c;
        }
        return null;
    }
}

if (!function_exists('blog_tag_by_slug')) {
    function blog_tag_by_slug(string $slug): ?array
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare('SELECT * FROM blog_tags WHERE slug = ?');
            $st->execute([$slug]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) { return null; }
    }
}

if (!function_exists('blog_posts_query')) {
    /**
     * Published posts, newest first. Filters: cat (category id), tag
     * (tag id), q (search). Returns [rows, total].
     */
    function blog_posts_query(int $page = 1, int $perPage = 9, int $catId = 0, int $tagId = 0, string $q = '', string $sort = 'new', int $excludeId = 0): array
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return [[], 0];
        $where = ["p.status = 'published'"];
        $args = [];
        if ($excludeId > 0) { $where[] = 'p.id != ?'; $args[] = $excludeId; }
        if ($catId > 0) { $where[] = 'p.category_id = ?'; $args[] = $catId; }
        if ($tagId > 0) { $where[] = 'p.id IN (SELECT post_id FROM blog_post_tags WHERE tag_id = ?)'; $args[] = $tagId; }
        if ($q !== '') {
            $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.content_html LIKE ?)';
            $like = '%' . $q . '%';
            $args[] = $like; $args[] = $like; $args[] = $like;
        }
        $order = $sort === 'popular' ? 'p.views DESC, p.published_at DESC' : 'p.published_at DESC, p.id DESC';
        $w = implode(' AND ', $where);
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM blog_posts p WHERE $w");
            $st->execute($args);
            $total = (int) $st->fetchColumn();
            $offset = max(0, ($page - 1) * $perPage);
            $st = $db->prepare(
                "SELECT p.*, c.slug AS cat_slug, c.name_bn AS cat_name,
                 (SELECT COUNT(*) FROM blog_comments cm WHERE cm.post_id = p.id AND cm.status = 'approved') AS comment_count
                 FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                 WHERE $w ORDER BY $order LIMIT $perPage OFFSET $offset"
            );
            $st->execute($args);
            return [$st->fetchAll(PDO::FETCH_ASSOC), $total];
        } catch (Throwable $e) { return [[], 0]; }
    }
}

if (!function_exists('blog_featured_post')) {
    function blog_featured_post(): ?array
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $row = $db->query(
                "SELECT p.*, c.slug AS cat_slug, c.name_bn AS cat_name,
                 (SELECT COUNT(*) FROM blog_comments cm WHERE cm.post_id = p.id AND cm.status = 'approved') AS comment_count
                 FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                 WHERE p.status = 'published' AND p.featured = 1 ORDER BY p.published_at DESC LIMIT 1"
            )->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                [$rows] = blog_posts_query(1, 1);
                $row = $rows[0] ?? null;
            }
            return $row ?: null;
        } catch (Throwable $e) { return null; }
    }
}

if (!function_exists('blog_post_by_slug')) {
    function blog_post_by_slug(string $slug, bool $anyStatus = false): ?array
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return null;
        try {
            $st = $db->prepare(
                "SELECT p.*, c.slug AS cat_slug, c.name_bn AS cat_name
                 FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                 WHERE p.slug = ?" . ($anyStatus ? '' : " AND p.status = 'published'")
            );
            $st->execute([$slug]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) { return null; }
    }
}

if (!function_exists('blog_post_tags')) {
    function blog_post_tags(int $postId): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $st = $db->prepare('SELECT t.* FROM blog_tags t INNER JOIN blog_post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name');
            $st->execute([$postId]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('blog_related_posts')) {
    function blog_related_posts(array $post, int $limit = 3): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $st = $db->prepare(
                "SELECT p.*, c.slug AS cat_slug, c.name_bn AS cat_name,
                 (SELECT COUNT(*) FROM blog_comments cm WHERE cm.post_id = p.id AND cm.status = 'approved') AS comment_count
                 FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                 WHERE p.status = 'published' AND p.category_id = ? AND p.id <> ? ORDER BY p.published_at DESC LIMIT $limit"
            );
            $st->execute([(int) $post['category_id'], (int) $post['id']]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) < $limit) {
                $st = $db->prepare(
                    "SELECT p.*, c.slug AS cat_slug, c.name_bn AS cat_name,
                     (SELECT COUNT(*) FROM blog_comments cm WHERE cm.post_id = p.id AND cm.status = 'approved') AS comment_count
                     FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
                     WHERE p.status = 'published' AND p.id <> ? ORDER BY p.views DESC, p.published_at DESC LIMIT $limit"
                );
                $st->execute([(int) $post['id']]);
                $seen = array_column($rows, 'id');
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if (!in_array($r['id'], $seen) && count($rows) < $limit) $rows[] = $r;
                }
            }
            return $rows;
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('blog_prev_next')) {
    /** [prev (older), next (newer)] published neighbours by published_at. */
    function blog_prev_next(array $post): array
    {
        $db = repdoc_db();
        if (!$db) return [null, null];
        try {
            $st = $db->prepare("SELECT id, slug, title FROM blog_posts WHERE status = 'published' AND published_at < ? ORDER BY published_at DESC LIMIT 1");
            $st->execute([(string) $post['published_at']]);
            $prev = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            $st = $db->prepare("SELECT id, slug, title FROM blog_posts WHERE status = 'published' AND published_at > ? ORDER BY published_at ASC LIMIT 1");
            $st->execute([(string) $post['published_at']]);
            $next = $st->fetch(PDO::FETCH_ASSOC) ?: null;
            return [$prev, $next];
        } catch (Throwable $e) { return [null, null]; }
    }
}

if (!function_exists('blog_popular_posts')) {
    function blog_popular_posts(int $limit = 5): array
    {
        [$rows] = blog_posts_query(1, $limit, 0, 0, '', 'popular');
        return $rows;
    }
}

if (!function_exists('blog_all_tags')) {
    function blog_all_tags(): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            return $db->query('SELECT * FROM blog_tags ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('blog_bump_view')) {
    /** One view per post per session. */
    function blog_bump_view(int $postId): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        $key = 'blog_viewed_' . $postId;
        if (!empty($_SESSION[$key])) return;
        $_SESSION[$key] = 1;
        $db = repdoc_db();
        if (!$db) return;
        try {
            $db->prepare('UPDATE blog_posts SET views = views + 1 WHERE id = ?')->execute([$postId]);
        } catch (Throwable $e) {}
    }
}

if (!function_exists('blog_reading_minutes')) {
    function blog_reading_minutes(string $html): int
    {
        $text = preg_replace('/\s+/u', ' ', strip_tags($html)) ?? '';
        $chars = mb_strlen(trim($text));
        return max(1, (int) ceil($chars / 1100));
    }
}

if (!function_exists('blog_bn_date')) {
    /** '2026-12-03 10:00:00' → '৩ ডিসেম্বর ২০২৬' (Bangla digits + month). */
    function blog_bn_date(?string $dt, bool $withTime = false): string
    {
        if (!$dt) return '';
        $ts = strtotime((string) $dt);
        if ($ts === false) return '';
        $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $out = (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        if ($withTime) $out .= ', ' . date('g:i A', $ts);
        return strtr($out, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯', 'AM' => 'AM', 'PM' => 'PM']);
    }
}

if (!function_exists('blog_bn_num')) {
    function blog_bn_num($n): string
    {
        return strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (!function_exists('blog_sanitize_html')) {
    /** Allowlist sanitiser for admin-authored post HTML. */
    function blog_sanitize_html(string $html): string
    {
        $allowed = '<p><br><h2><h3><h4><ul><ol><li><strong><b><em><i><u><a><img><figure><figcaption><blockquote><table><thead><tbody><tr><th><td><pre><code><div><span><details><summary><hr><sup><sub><dl><dt><dd>';
        $html = strip_tags($html, $allowed);
        // Drop event handlers / javascript: URLs / style attrs (except class on div/figure).
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html) ?? $html;
        $html = preg_replace('/href\s*=\s*("|\')\s*javascript:[^"\']*\1/i', 'href="#"', $html) ?? $html;
        return trim($html);
    }
}

if (!function_exists('blog_toc')) {
    /**
     * Inject ids into h2/h3 and build the TOC.
     * Returns [htmlWithIds, tocItems(array of ['id','text','level'])].
     */
    function blog_toc(string $html): array
    {
        $items = [];
        $i = 0;
        $out = preg_replace_callback('/<h([23])(\s[^>]*)?>(.*?)<\/h\1>/is', function ($m) use (&$items, &$i) {
            $i++;
            $id = 'blog-sec-' . $i;
            $text = trim(strip_tags($m[3]));
            $items[] = ['id' => $id, 'text' => $text, 'level' => (int) $m[1]];
            $attrs = (string) ($m[2] ?? '');
            if (preg_match('/\bid\s*=/i', $attrs)) return $m[0];
            return '<h' . $m[1] . $attrs . ' id="' . $id . '">' . $m[3] . '</h' . $m[1] . '>';
        }, $html);
        return [$out ?? $html, $items];
    }
}

if (!function_exists('blog_faq_items')) {
    /** Extract FAQ pairs from <div class="blog-faq"> <details><summary>Q</summary><p>A</p> blocks. */
    function blog_faq_items(string $html): array
    {
        if (!preg_match('/<div class="blog-faq">(.*?)<\/div>\s*(?:$|<h|<p|$)/is', $html, $sec)) {
            if (!preg_match('/blog-faq/', $html)) return [];
        }
        $items = [];
        if (preg_match_all('/<summary>(.*?)<\/summary>\s*<p>(.*?)<\/p>/is', $html, $m, PREG_SET_ORDER)) {
            foreach ($m as $pair) {
                $q = trim(strip_tags($pair[1]));
                $a = trim(strip_tags($pair[2]));
                if ($q !== '' && $a !== '') $items[] = ['q' => $q, 'a' => $a];
            }
        }
        return $items;
    }
}

if (!function_exists('blog_howto_steps')) {
    /**
     * Extract HowTo steps from a <div class="blog-howto"> wrapper: its
     * first <ol>'s <li> items. A leading <strong>…</strong> in an item is
     * the step name; the full item text is the step text. Returns [] when
     * the post carries no such block, so the head stays unchanged for
     * posts that don't teach a process (blog SEO doctrine, 2026-12-06).
     */
    function blog_howto_steps(string $html): array
    {
        if (!preg_match('/<div[^>]*class="[^"]*blog-howto[^"]*"[^>]*>(.*?)<\/div>/is', $html, $m)) return [];
        if (!preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $m[1], $lis)) return [];
        $steps = [];
        foreach ($lis[1] as $li) {
            $name = '';
            if (preg_match('/<strong>(.*?)<\/strong>/is', $li, $sm)) {
                // NOTE: rtrim() with a multibyte charlist is byte-based and
                // can chop a trailing Bengali character mid-sequence, which
                // silently breaks json_encode downstream — trim with /u.
                $name = trim((string) preg_replace('/[:：।\s]+$/u', '', trim(strip_tags($sm[1]))));
            }
            $text = trim(preg_replace('/\s+/u', ' ', strip_tags($li)) ?? '');
            if ($text === '') continue;
            if ($name === '') $name = mb_substr($text, 0, 60);
            $steps[] = ['name' => $name, 'text' => $text];
        }
        return $steps;
    }
}

if (!function_exists('blog_itemlist_items')) {
    /**
     * Extract ItemList entries from a <ul class="… blog-itemlist …">:
     * per <li>, the name is the <strong> text (else the text before the
     * first '—'), the url the first link's href (made absolute). Returns
     * [] when the post carries no such list (blog SEO doctrine).
     */
    function blog_itemlist_items(string $html): array
    {
        if (!preg_match('/<ul[^>]*class="[^"]*blog-itemlist[^"]*"[^>]*>(.*?)<\/ul>/is', $html, $m)) return [];
        if (!preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $m[1], $lis)) return [];
        $items = [];
        foreach ($lis[1] as $li) {
            $name = '';
            if (preg_match('/<strong>(.*?)<\/strong>/is', $li, $sm)) {
                $name = trim(strip_tags($sm[1]));
            }
            if ($name === '') {
                $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($li)) ?? '');
                $name = trim(explode('—', $plain)[0]);
            }
            if ($name === '') continue;
            $url = '';
            if (preg_match('/href="([^"]+)"/i', $li, $hm)) {
                $href = html_entity_decode($hm[1], ENT_QUOTES, 'UTF-8');
                $url = str_starts_with($href, 'http') ? $href : repdoc_canonical(ltrim($href, '/'));
            }
            $items[] = ['name' => $name, 'url' => $url];
        }
        return $items;
    }
}

/* --------------------- Deed-cluster template downloads --------------------- */

if (!function_exists('blog_deed_download_map')) {
    /**
     * Deed-cluster guides → the Word template each guide is about
     * (blog post slug → showcase template slug, type 'word'). The same
     * pairing the showcase pages use in reverse via
     * repdoc_template_guide_links(). Only posts in this map render the
     * in-article download block (2026-12-06, owner instruction: readers
     * download the format from the article itself, like competitor
     * pages, instead of leaving for the showcase page).
     *
     * @return array<string,string>
     */
    function blog_deed_download_map(): array
    {
        return [
            'bainama-dolil-guide'          => 'baina-deed',
            'bainama-batil-guide'          => 'baina-cancellation-deed',
            'ammoktanama-rohitkoron-guide' => 'poa-cancellation-deed',
            'ghoshonapatra-guide'          => 'declaration-deed',
            'danpatra-guide'               => 'gift-deed',
            'heba-bil-ewaz-guide'          => 'heba-bil-ewaz-deed',
            'heba-ghoshonapatra-guide'     => 'heba-declaration-deed',
            'ammoktanama-guide'            => 'ammoktanama',
            'bontonnama-guide'             => 'partition-deed',
            'halafnama-guide'              => 'halafnama',
        ];
    }
}

if (!function_exists('blog_deed_download')) {
    /**
     * Download data for a post's deed template, or null when the post
     * has none. URLs are built EXACTLY like showcase/template.php: the
     * hub's download.php endpoint with type + file name, so the same
     * 15-second ad gate and per-file daily cap apply (the gate keys per
     * file — officefiles:word:<filename>); nothing is bypassed. The
     * Bijoy (SutonnyMJ) sibling is offered as a second download when
     * published, mirroring the showcase base page.
     *
     * @return array{url:string,bijoy_url:?string,showcase_url:string}|null
     */
    function blog_deed_download(string $postSlug): ?array
    {
        $map = blog_deed_download_map();
        $tplSlug = $map[strtolower(trim($postSlug))] ?? null;
        if ($tplSlug === null) return null;

        require_once __DIR__ . '/templates.php';
        $row = repdoc_template_find_by_slug('word', $tplSlug);
        if ($row === null) return null;

        $formats = repdoc_template_formats();
        $hub = (string) ($formats['word']['hub'] ?? 'officefiles');
        $endpoint = repdoc_url($hub . '/download.php');
        $url = $endpoint . '?type=word&file=' . rawurlencode((string) $row['name']);

        $bijoyUrl = null;
        $bijoyRow = repdoc_template_bijoy_sibling('word', $tplSlug);
        if ($bijoyRow !== null) {
            $bijoyUrl = $endpoint . '?type=word&file=' . rawurlencode((string) $bijoyRow['name']);
        }

        return [
            'url'          => $url,
            'bijoy_url'    => $bijoyUrl,
            'showcase_url' => repdoc_url('showcase/word/' . $tplSlug . '/'),
        ];
    }
}

if (!function_exists('blog_fee_calculator_slugs')) {
    /**
     * Posts that render the deed fee-calculator card (Phase B,
     * 2026-12-06): the two pillar deed guides named in the plan —
     * the Saf Kobla guide and the formats hub. The card links the
     * public /fee-calculator/ tool; showcase deed pages link it too
     * via repdoc_template_guide_links().
     *
     * @return array<int,string>
     */
    function blog_fee_calculator_slugs(): array
    {
        return ['saf-kobla-dolil-guide', 'sokol-doliler-format'];
    }
}

if (!function_exists('blog_shows_fee_calculator')) {
    function blog_shows_fee_calculator(string $postSlug): bool
    {
        return in_array(strtolower(trim($postSlug)), blog_fee_calculator_slugs(), true);
    }
}

/* ------------------------------ Comments ------------------------------ */

if (!function_exists('blog_comments_for_post')) {
    /** Approved comments (tree: parents with 'replies'), for public display. */
    function blog_comments_for_post(int $postId): array
    {
        $db = repdoc_db();
        if (!$db) return [];
        try {
            $st = $db->prepare(
                "SELECT cm.*, u.fullname AS user_name, u.role AS user_role
                 FROM blog_comments cm LEFT JOIN users u ON u.id = cm.user_id
                 WHERE cm.post_id = ? AND cm.status = 'approved' ORDER BY cm.created_at ASC, cm.id ASC"
            );
            $st->execute([$postId]);
            $parents = [];
            $replies = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ((int) $row['parent_id'] === 0) $parents[(int) $row['id']] = $row + ['replies' => []];
                else $replies[] = $row;
            }
            foreach ($replies as $r) {
                $pid = (int) $r['parent_id'];
                if (isset($parents[$pid])) $parents[$pid]['replies'][] = $r;
            }
            return array_values($parents);
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('blog_user_has_approved_comment')) {
    function blog_user_has_approved_comment(int $userId): bool
    {
        $db = repdoc_db();
        if (!$db) return false;
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM blog_comments WHERE user_id = ? AND status = 'approved'");
            $st->execute([$userId]);
            return (int) $st->fetchColumn() > 0;
        } catch (Throwable $e) { return false; }
    }
}

if (!function_exists('blog_comment_rate_ok')) {
    /** 5 comments per 10 minutes per session. */
    function blog_comment_rate_ok(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return true;
        $now = time();
        $hits = array_values(array_filter((array) ($_SESSION['blog_cmt_hits'] ?? []), fn($t) => $now - (int) $t < 600));
        $_SESSION['blog_cmt_hits'] = $hits;
        return count($hits) < 5;
    }
}

if (!function_exists('blog_comment_rate_hit')) {
    function blog_comment_rate_hit(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        $_SESSION['blog_cmt_hits'][] = time();
    }
}

if (!function_exists('blog_add_comment')) {
    /** Returns ['ok'=>bool,'status'=>string,'error'=>string]. */
    function blog_add_comment(int $postId, int $userId, int $parentId, string $body, string $ip): array
    {
        $db = repdoc_db();
        if (!$db) return ['ok' => false, 'status' => '', 'error' => 'ডাটাবেস পাওয়া যাচ্ছে না।'];
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 2000) {
            return ['ok' => false, 'status' => '', 'error' => 'কমেন্ট খালি বা বেশি লম্বা।'];
        }
        if ($parentId > 0) {
            try {
                $st = $db->prepare('SELECT parent_id FROM blog_comments WHERE id = ? AND post_id = ?');
                $st->execute([$parentId, $postId]);
                $p = $st->fetch(PDO::FETCH_ASSOC);
                if (!$p || (int) $p['parent_id'] !== 0) $parentId = 0; // one reply level only
            } catch (Throwable $e) { $parentId = 0; }
        }
        $linkCount = preg_match_all('/https?:\/\//i', $body);
        $status = 'approved';
        if ($linkCount > 2 || !blog_user_has_approved_comment($userId)) $status = 'pending';
        if (is_admin()) $status = 'approved';
        try {
            $now = date('Y-m-d H:i:s');
            $db->prepare('INSERT INTO blog_comments (post_id, user_id, parent_id, body, status, ip, created_at, edited_at) VALUES (?, ?, ?, ?, ?, ?, ?, NULL)')
               ->execute([$postId, $userId, $parentId, $body, $status, $ip, $now]);
            return ['ok' => true, 'status' => $status, 'error' => ''];
        } catch (Throwable $e) {
            return ['ok' => false, 'status' => '', 'error' => 'কমেন্ট সংরক্ষণ করা যায়নি।'];
        }
    }
}

if (!function_exists('blog_pending_comment_count')) {
    function blog_pending_comment_count(): int
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return 0;
        try {
            return (int) $db->query("SELECT COUNT(*) FROM blog_comments WHERE status = 'pending'")->fetchColumn();
        } catch (Throwable $e) { return 0; }
    }
}

/* ------------------------------ Admin CRUD ------------------------------ */

if (!function_exists('blog_admin_posts')) {
    function blog_admin_posts(string $q = '', string $status = ''): array
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return [];
        $where = [];
        $args = [];
        if ($q !== '') { $where[] = '(p.title LIKE ? OR p.slug LIKE ?)'; $args[] = '%' . $q . '%'; $args[] = '%' . $q . '%'; }
        if ($status !== '') { $where[] = 'p.status = ?'; $args[] = $status; }
        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        try {
            $st = $db->prepare(
                "SELECT p.*, c.name_bn AS cat_name,
                 (SELECT COUNT(*) FROM blog_comments cm WHERE cm.post_id = p.id) AS comment_total,
                 (SELECT COUNT(*) FROM blog_comments cm WHERE cm.post_id = p.id AND cm.status = 'pending') AS comment_pending
                 FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id $w
                 ORDER BY p.updated_at DESC, p.id DESC LIMIT 200"
            );
            $st->execute($args);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('blog_admin_save_post')) {
    /** Create/update a post. $data keys mirror blog_posts columns + 'tags' (comma string). Returns post id or 0. */
    function blog_admin_save_post(array $data, int $id): int
    {
        blog_ensure_tables();
        $db = repdoc_db();
        if (!$db) return 0;
        $now = date('Y-m-d H:i:s');
        $slug = blog_slugify((string) ($data['slug'] ?? ''));
        if ($slug === 'post' && !empty($data['title'])) $slug = blog_slugify((string) $data['title']);
        // Unique slug (suffix -2, -3 …) excluding self.
        try {
            $base = $slug; $n = 1;
            while (true) {
                $st = $db->prepare('SELECT id FROM blog_posts WHERE slug = ?');
                $st->execute([$slug]);
                $found = $st->fetch(PDO::FETCH_ASSOC);
                if (!$found || (int) $found['id'] === $id) break;
                $n++; $slug = $base . '-' . $n;
            }
        } catch (Throwable $e) {}
        $status = in_array(($data['status'] ?? 'draft'), ['draft', 'published', 'scheduled', 'archived'], true) ? (string) $data['status'] : 'draft';
        $publishedAt = (string) ($data['published_at'] ?? '');
        if ($status === 'published' && $publishedAt === '') $publishedAt = $now;
        if ($status === 'scheduled' && $publishedAt === '') $status = 'draft';
        $fields = [
            'slug' => $slug,
            'title' => trim((string) ($data['title'] ?? '')),
            'excerpt' => trim((string) ($data['excerpt'] ?? '')),
            'content_html' => blog_sanitize_html((string) ($data['content_html'] ?? '')),
            'cover_image' => trim((string) ($data['cover_image'] ?? '')),
            'cover_alt' => trim((string) ($data['cover_alt'] ?? '')),
            'category_id' => (int) ($data['category_id'] ?? 0),
            'status' => $status,
            'featured' => !empty($data['featured']) ? 1 : 0,
            'meta_title' => trim((string) ($data['meta_title'] ?? '')),
            'meta_desc' => trim((string) ($data['meta_desc'] ?? '')),
            'related_tool_label' => trim((string) ($data['related_tool_label'] ?? '')),
            'related_tool_url' => trim((string) ($data['related_tool_url'] ?? '')),
            'official_topic' => repdoc_official_topic_normalize($data['official_topic'] ?? ''),
            'published_at' => $publishedAt !== '' ? $publishedAt : null,
            'updated_at' => $now,
        ];
        try {
            if ($id > 0) {
                $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields)));
                $db->prepare("UPDATE blog_posts SET $set WHERE id = ?")->execute([...array_values($fields), $id]);
            } else {
                $fields['author_id'] = (int) (current_user()['id'] ?? 0);
                $fields['created_at'] = $now;
                $fields['views'] = 0;
                $cols = implode(', ', array_keys($fields));
                $ph = implode(', ', array_fill(0, count($fields), '?'));
                $db->prepare("INSERT INTO blog_posts ($cols) VALUES ($ph)")->execute(array_values($fields));
                $id = (int) $db->lastInsertId();
            }
            // Tags: replace set.
            $db->prepare('DELETE FROM blog_post_tags WHERE post_id = ?')->execute([$id]);
            $tags = array_filter(array_map('trim', explode(',', (string) ($data['tags'] ?? ''))));
            $tagSt = $db->prepare('INSERT INTO blog_tags (slug, name) VALUES (?, ?)');
            $findSt = $db->prepare('SELECT id FROM blog_tags WHERE slug = ?');
            $ptSt = $db->prepare('INSERT INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)');
            foreach ($tags as $tag) {
                $tslug = blog_slugify($tag);
                $findSt->execute([$tslug]);
                $tid = $findSt->fetchColumn();
                if ($tid === false) {
                    $tagSt->execute([$tslug, $tag]);
                    $tid = $db->lastInsertId();
                }
                $ptSt->execute([$id, (int) $tid]);
            }
            return $id;
        } catch (Throwable $e) { return 0; }
    }
}

if (!function_exists('blog_admin_delete_post')) {
    function blog_admin_delete_post(int $id): bool
    {
        $db = repdoc_db();
        if (!$db) return false;
        try {
            $db->prepare('DELETE FROM blog_post_tags WHERE post_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM blog_comments WHERE post_id = ?')->execute([$id]);
            $db->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([$id]);
            return true;
        } catch (Throwable $e) { return false; }
    }
}

if (!function_exists('blog_handle_cover_upload')) {
    /**
     * Validate + store a cover upload as WebP (GD), max width 1280.
     * Returns repo-relative path ('blogs/uploads/…') or '' on failure.
     */
    function blog_handle_cover_upload(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) return '';
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) return '';
        $info = @getimagesize((string) $file['tmp_name']);
        if ($info === false) return '';
        $img = null;
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg((string) $file['tmp_name']); break;
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng((string) $file['tmp_name']); break;
            case IMAGETYPE_WEBP: $img = @imagecreatefromwebp((string) $file['tmp_name']); break;
            case IMAGETYPE_GIF:  $img = @imagecreatefromgif((string) $file['tmp_name']); break;
        }
        if (!$img) return '';
        $w = imagesx($img); $h = imagesy($img);
        if ($w > 1280) {
            $nh = (int) round($h * 1280 / $w);
            $resized = imagecreatetruecolor(1280, $nh);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, 1280, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }
        $dir = REPDOC_ROOT . '/blogs/uploads';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = 'cover-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.webp';
        $ok = imagewebp($img, $dir . '/' . $name, 82);
        imagedestroy($img);
        return $ok ? 'blogs/uploads/' . $name : '';
    }
}
