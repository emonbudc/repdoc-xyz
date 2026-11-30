<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Search Console provider.
 *
 * Thin summary layer over the existing permanent connection in
 * src/gsc.php (OAuth refresh token in love/gsc-oauth.json). Cache-first,
 * like the admin SEO page: live API calls happen only when the portal
 * cache (6h) is empty or stale, and every failure degrades to a plain
 * "দেখানো যাচ্ছে না" state — the dashboard never breaks.
 */

require_once __DIR__ . '/common.php';
require_once dirname(__DIR__) . '/gsc.php';

if (!function_exists('portal_gsc_state')) {
    /**
     * @return array{connected:bool,mode:string,property:string}
     * mode: 'স্থায়ী' (own OAuth client) | 'অস্থায়ী' (playground token) | ''
     */
    function portal_gsc_state(): array
    {
        $creds = function_exists('repdoc_gsc_credentials_load') ? repdoc_gsc_credentials_load() : null;
        if ($creds === null) return ['connected' => false, 'mode' => '', 'property' => repdoc_gsc_site()];
        $permanent = ($creds['client_id'] ?? '') !== '' && ($creds['client_secret'] ?? '') !== '';
        return ['connected' => true, 'mode' => $permanent ? 'স্থায়ী' : 'অস্থায়ী', 'property' => repdoc_gsc_site()];
    }
}

if (!function_exists('portal_gsc_summary')) {
    /**
     * @return array{state:string,at:int,clicks:float,impressions:float,ctr:float,position:float,sitemaps:array<int,array<string,mixed>>,queries:array<int,array<string,mixed>>,error:string}
     * state: ok | not-connected | error
     */
    function portal_gsc_summary(int $days = 28): array
    {
        $out = ['state' => 'not-connected', 'at' => 0, 'clicks' => 0.0, 'impressions' => 0.0, 'ctr' => 0.0, 'position' => 0.0, 'sitemaps' => [], 'queries' => [], 'error' => ''];
        $state = portal_gsc_state();
        if (!$state['connected']) return $out;

        $cached = portal_cache_get('gsc_summary_' . $days, 21600);
        if ($cached !== null && is_array($cached['data'])) {
            $data = (array) $cached['data'];
            $data['state'] = 'ok';
            $data['at'] = $cached['at'];
            return array_merge($out, $data);
        }

        try {
            $totals = repdoc_gsc_perf([], $days, 1);
            if (!$totals['ok']) {
                $out['state'] = 'error';
                $out['error'] = (string) ($totals['error'] ?? 'API ত্রুটি');
                return $out;
            }
            $row = (array) (($totals['data']['rows'][0] ?? []));
            $out['clicks'] = (float) ($row['clicks'] ?? 0);
            $out['impressions'] = (float) ($row['impressions'] ?? 0);
            $out['ctr'] = (float) ($row['ctr'] ?? 0);
            $out['position'] = (float) ($row['position'] ?? 0);

            $queries = repdoc_gsc_perf(['query'], $days, 5);
            if ($queries['ok']) {
                foreach ((array) ($queries['data']['rows'] ?? []) as $q) {
                    if (is_array($q)) $out['queries'][] = $q;
                }
            }
            $sitemaps = repdoc_gsc_sitemaps();
            if ($sitemaps['ok']) {
                foreach ((array) ($sitemaps['data']['sitemap'] ?? []) as $s) {
                    if (is_array($s)) $out['sitemaps'][] = $s;
                }
            }
        } catch (Throwable $e) {
            $out['state'] = 'error';
            $out['error'] = 'Search Console থেকে তথ্য আনা যায়নি।';
            return $out;
        }

        $out['state'] = 'ok';
        $out['at'] = time();
        $store = $out;
        unset($store['state'], $store['at']);
        portal_cache_put('gsc_summary_' . $days, $store);
        return $out;
    }
}
