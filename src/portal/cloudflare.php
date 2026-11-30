<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Cloudflare provider (READ-ONLY, Phase 1).
 *
 * Reads the API token + zone id from love/portal_settings.json:
 *   { "cloudflare": { "token": "...", "zone_id": "..." } }
 * The token value is used only as a Bearer header and is never printed,
 * logged or returned by any function here. Results are cached for 6h in
 * love/portal_cache/. No write endpoints are called in this phase —
 * DNS edit / cache purge arrive in Phase 3 behind confirmation + audit.
 */

require_once __DIR__ . '/common.php';

if (!function_exists('portal_cf_config')) {
    /** @return array{token:string,zone_id:string}|null */
    function portal_cf_config(): ?array
    {
        $cf = portal_settings()['cloudflare'] ?? null;
        if (!is_array($cf)) return null;
        $token = trim((string) ($cf['token'] ?? ''));
        $zone = trim((string) ($cf['zone_id'] ?? ''));
        if ($token === '' || $zone === '') return null;
        return ['token' => $token, 'zone_id' => $zone];
    }
}

if (!function_exists('portal_cf_configured')) {
    function portal_cf_configured(): bool
    {
        return portal_cf_config() !== null;
    }
}

if (!function_exists('portal_cf_api')) {
    /** @return array{ok:bool,data:?array,error:string} */
    function portal_cf_api(string $path): array
    {
        $cfg = portal_cf_config();
        if ($cfg === null) return ['ok' => false, 'data' => null, 'error' => 'not-configured'];
        $res = portal_http_get('https://api.cloudflare.com/client/v4' . $path, [
            'Authorization: Bearer ' . $cfg['token'],
            'Accept: application/json',
        ], 15);
        $json = $res['body'] !== '' ? json_decode($res['body'], true) : null;
        if (!$res['ok'] || !is_array($json) || empty($json['success'])) {
            $msg = '';
            if (is_array($json) && is_array($json['errors'] ?? null) && isset($json['errors'][0]['message'])) {
                $msg = (string) $json['errors'][0]['message'];
            }
            return ['ok' => false, 'data' => null, 'error' => $msg !== '' ? $msg : ('HTTP ' . $res['status'])];
        }
        return ['ok' => true, 'data' => $json, 'error' => ''];
    }
}

if (!function_exists('portal_cf_zone')) {
    /**
     * @return array{state:string,at:int,zone:?array,error:string}
     * state: ok | not-configured | error
     */
    function portal_cf_zone(): array
    {
        if (!portal_cf_configured()) return ['state' => 'not-configured', 'at' => 0, 'zone' => null, 'error' => ''];
        $cached = portal_cache_get('cf_zone', 21600);
        if ($cached !== null && is_array($cached['data'])) {
            return ['state' => 'ok', 'at' => $cached['at'], 'zone' => $cached['data'], 'error' => ''];
        }
        $cfg = portal_cf_config();
        $res = portal_cf_api('/zones/' . rawurlencode($cfg['zone_id']));
        if (!$res['ok']) return ['state' => 'error', 'at' => 0, 'zone' => null, 'error' => $res['error']];
        $zone = (array) ($res['data']['result'] ?? []);
        portal_cache_put('cf_zone', $zone);
        return ['state' => 'ok', 'at' => time(), 'zone' => $zone, 'error' => ''];
    }
}

if (!function_exists('portal_cf_dns_records')) {
    /**
     * @return array{state:string,at:int,records:array<int,array<string,mixed>>,error:string}
     */
    function portal_cf_dns_records(): array
    {
        if (!portal_cf_configured()) return ['state' => 'not-configured', 'at' => 0, 'records' => [], 'error' => ''];
        $cached = portal_cache_get('cf_dns', 21600);
        if ($cached !== null && is_array($cached['data'])) {
            return ['state' => 'ok', 'at' => $cached['at'], 'records' => (array) $cached['data'], 'error' => ''];
        }
        $cfg = portal_cf_config();
        $records = [];
        $page = 1;
        do {
            $res = portal_cf_api('/zones/' . rawurlencode($cfg['zone_id']) . '/dns_records?per_page=100&page=' . $page);
            if (!$res['ok']) return ['state' => 'error', 'at' => 0, 'records' => [], 'error' => $res['error']];
            foreach ((array) ($res['data']['result'] ?? []) as $row) {
                if (is_array($row)) $records[] = $row;
            }
            $totalPages = (int) ($res['data']['result_info']['total_pages'] ?? 1);
            $page++;
        } while ($page <= $totalPages && $page <= 5);
        portal_cache_put('cf_dns', $records);
        return ['state' => 'ok', 'at' => time(), 'records' => $records, 'error' => ''];
    }
}

if (!function_exists('portal_cf_summary')) {
    /**
     * Compact summary for the Overview dashboard.
     * @return array{state:string,at:int,name:string,status:string,plan:string,records:int,proxied:int,dns_only:int,error:string}
     */
    function portal_cf_summary(): array
    {
        $out = ['state' => 'not-configured', 'at' => 0, 'name' => '', 'status' => '', 'plan' => '', 'records' => 0, 'proxied' => 0, 'dns_only' => 0, 'error' => ''];
        $zone = portal_cf_zone();
        $out['state'] = $zone['state'];
        $out['at'] = $zone['at'];
        $out['error'] = $zone['error'];
        if ($zone['state'] !== 'ok' || !is_array($zone['zone'])) return $out;
        $out['name'] = (string) ($zone['zone']['name'] ?? '');
        $out['status'] = (string) ($zone['zone']['status'] ?? '');
        $out['plan'] = (string) ($zone['zone']['plan']['name'] ?? '');
        $dns = portal_cf_dns_records();
        if ($dns['state'] === 'ok') {
            $out['records'] = count($dns['records']);
            foreach ($dns['records'] as $r) {
                if (!empty($r['proxied'])) $out['proxied']++;
                elseif (in_array((string) ($r['type'] ?? ''), ['A', 'AAAA', 'CNAME'], true)) $out['dns_only']++;
            }
        }
        return $out;
    }
}
