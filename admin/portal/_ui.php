<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: shared page chrome.
 *
 * Uses the standard admin layout (includes/layout.php enforces
 * require_admin()). Portal pages live one folder deeper than the other
 * admin pages, so layout.php emits a <base href="../"> for them and all
 * intra-portal links below are written relative to admin/ (e.g.
 * "portal/index.php").
 */

require_once dirname(__DIR__) . '/includes/layout.php';
require_once dirname(__DIR__, 2) . '/src/portal/common.php';

function portal_page_start(string $title, string $active): void
{
    admin_page_start($title, $active);
    admin_notice();
    $tabs = [
        'portal/index.php'      => 'ওভারভিউ',
        'portal/cloudflare.php' => 'Cloudflare',
        'portal/security.php'   => 'সিকিউরিটি সেন্টার',
        'portal/domain.php'     => 'ডোমেইন ও হোস্টিং হেলথ',
    ];
    ?>
    <style>
        .portal-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
        .portal-tabs a{padding:8px 14px;border:1px solid #D9E2F0;border-radius:999px;background:#fff;color:#0A2540;text-decoration:none;font-size:.9rem;font-weight:600}
        .portal-tabs a.is-active{background:linear-gradient(135deg,#1677FF,#1E4FE0);border-color:transparent;color:#fff}
        .portal-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;margin-bottom:14px}
        .portal-grid .stat-card:nth-child(4n+1){background:var(--a-rose)}
        .portal-grid .stat-card:nth-child(4n+2){background:var(--a-butter)}
        .portal-grid .stat-card:nth-child(4n+3){background:var(--a-lilac)}
        .portal-grid .stat-card:nth-child(4n+4){background:var(--a-sky)}
        .portal-ok{color:#047857;font-weight:700}
        .portal-warn{color:#b45309;font-weight:700}
        .portal-fail{color:#b91c1c;font-weight:700}
        .portal-muted{color:#66758c}
        .portal-mono{font-family:'JetBrains Mono',ui-monospace,monospace;font-size:.82rem;word-break:break-all}
    </style>
    <div class="admin-page-head">
        <div>
            <h1 class="admin-title"><?= e($title) ?></h1>
            <p class="admin-sub">Repdoc Site Command Portal — Cloudflare, Search Console, নিরাপত্তা ও ডোমেইন হেলথ এক জায়গায়। এই ধাপ (ফেজ ১) সম্পূর্ণ read-only।</p>
        </div>
    </div>
    <nav class="portal-tabs" aria-label="Site Portal">
        <?php foreach ($tabs as $file => $label): ?>
            <a href="<?= e($file) ?>"<?= $file === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php
}

function portal_page_end(): void
{
    admin_page_end();
}

/** One summary card for the Overview grid — the preview stat card. */
function portal_stat_card(string $label, string $valueHtml, string $note = ''): string
{
    $html = '<div class="stat-card">'
        . '<span class="stat-icon"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="#a-pulse"/></svg></span>'
        . '<div class="stat-text"><span class="k">' . e($label) . '</span>'
        . '<span class="v">' . $valueHtml . '</span>';
    if ($note !== '') $html .= '<span class="s">' . $note . '</span>';
    return $html . '</div></div>';
}

/** Coloured status word: ok | warn | fail | off. */
function portal_state_word(string $state, string $okText = 'ঠিক আছে'): string
{
    return match ($state) {
        'ok'    => '<span class="portal-ok">' . e($okText) . '</span>',
        'warn'  => '<span class="portal-warn">মনোযোগ দিন</span>',
        'fail'  => '<span class="portal-fail">সমস্যা</span>',
        default => '<span class="portal-muted">তথ্য নেই</span>',
    };
}
