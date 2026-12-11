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
 *
 * Group 5 admin-theme conversion, 2026-12-11: the own style block is
 * gone — tabs are the shared .admin-pill-tab standard and status pills
 * are the shared .admin-pill-* classes (plan tokens: approved is BLUE,
 * not the old green ok pill). Stat cards already used the shared
 * .stat-card. No inline styles, no own style block.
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
    <div class="admin-page-head">
        <div>
            <p class="kicker">Site Portal</p>
            <h1 class="admin-title"><?= e($title) ?></h1>
            <p class="admin-sub">Repdoc Site Command Portal — Cloudflare, Search Console, নিরাপত্তা ও ডোমেইন হেলথ এক জায়গায়। এই ধাপ (ফেজ ১) সম্পূর্ণ read-only।</p>
        </div>
    </div>
    <nav class="admin-pill-tab" role="tablist" aria-label="Site Portal">
        <?php foreach ($tabs as $file => $label): ?>
            <a href="<?= e($file) ?>" role="tab" aria-selected="<?= $file === $active ? 'true' : 'false' ?>"<?= $file === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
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
        'ok'    => '<span class="admin-pill-ok">' . e($okText) . '</span>',
        'warn'  => '<span class="admin-pill-warn">মনোযোগ দিন</span>',
        'fail'  => '<span class="admin-pill-fail">সমস্যা</span>',
        default => '<span class="admin-pill-muted">তথ্য নেই</span>',
    };
}
