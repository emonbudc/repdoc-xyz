<?php
declare(strict_types=1);

/**
 * Repdoc — Site Portal: Domain & Hosting Health provider (Phase 1).
 *
 * SSL expiry comes from the live TLS handshake, domain expiry from RDAP
 * (rdap.org redirector → the .xyz registry), SPF/DMARC/MX from DNS, and
 * the DNS table + proxy state from the Cloudflare provider when it is
 * configured. Anything that cannot be fetched is reported honestly as
 * "যাচাই করা যায়নি" — never guessed.
 */

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/cloudflare.php';

if (!function_exists('portal_domain_ssl')) {
    /**
     * @return array<string,array> keyed by host
     */
    function portal_domain_ssl(): array
    {
        $cached = portal_cache_get('ssl_info', 21600);
        if ($cached !== null && is_array($cached['data'])) return (array) $cached['data'];
        $out = [];
        foreach (['repdoc.xyz', 'tools.repdoc.xyz'] as $host) {
            $out[$host] = portal_ssl_info($host);
        }
        portal_cache_put('ssl_info', $out);
        return $out;
    }
}

if (!function_exists('portal_domain_rdap')) {
    /**
     * @return array{ok:bool,domain:string,registrar:string,registered:string,expires:string,days_left:?int,error:string}
     */
    function portal_domain_rdap(string $domain = 'repdoc.xyz'): array
    {
        $fail = ['ok' => false, 'domain' => $domain, 'registrar' => '', 'registered' => '', 'expires' => '', 'days_left' => null, 'error' => 'RDAP থেকে তথ্য আনা যায়নি'];
        $cached = portal_cache_get('rdap_' . $domain, 86400);
        if ($cached !== null && is_array($cached['data'])) return (array) $cached['data'];

        $res = portal_http_get('https://rdap.org/domain/' . rawurlencode($domain), ['Accept: application/rdap+json, application/json'], 15, true);
        $json = $res['body'] !== '' ? json_decode($res['body'], true) : null;
        if (!$res['ok'] || !is_array($json)) return $fail;

        $out = $fail;
        $out['ok'] = true;
        $out['error'] = '';
        $out['domain'] = (string) ($json['ldhName'] ?? $domain);
        foreach ((array) ($json['events'] ?? []) as $event) {
            if (!is_array($event)) continue;
            $action = (string) ($event['eventAction'] ?? '');
            $date = (string) ($event['eventDate'] ?? '');
            if ($action === 'registration') $out['registered'] = $date;
            if ($action === 'expiration') $out['expires'] = $date;
        }
        foreach ((array) ($json['entities'] ?? []) as $entity) {
            if (!is_array($entity)) continue;
            $roles = (array) ($entity['roles'] ?? []);
            if (!in_array('registrar', $roles, true)) continue;
            $vcard = (array) ($entity['vcardArray'][1] ?? []);
            foreach ($vcard as $field) {
                if (is_array($field) && ($field[0] ?? '') === 'fn') {
                    $out['registrar'] = (string) ($field[3] ?? '');
                    break 2;
                }
            }
        }
        if ($out['expires'] !== '') {
            $ts = strtotime($out['expires']);
            if ($ts !== false) $out['days_left'] = (int) floor(($ts - time()) / 86400);
        }
        portal_cache_put('rdap_' . $domain, $out);
        return $out;
    }
}

if (!function_exists('portal_domain_email_dns')) {
    /**
     * SPF / DMARC / MX straight from DNS.
     * @return array{spf:array{found:bool,value:string},dmarc:array{found:bool,value:string},mx:array<int,string>}
     */
    function portal_domain_email_dns(string $domain = 'repdoc.xyz'): array
    {
        $cached = portal_cache_get('dns_email_' . $domain, 21600);
        if ($cached !== null && is_array($cached['data'])) return (array) $cached['data'];
        $out = ['spf' => ['found' => false, 'value' => ''], 'dmarc' => ['found' => false, 'value' => ''], 'mx' => []];
        if (function_exists('dns_get_record')) {
            $txt = @dns_get_record($domain, DNS_TXT);
            foreach ((array) $txt as $row) {
                $value = (string) ($row['txt'] ?? '');
                if (str_starts_with($value, 'v=spf1')) {
                    $out['spf'] = ['found' => true, 'value' => $value];
                }
            }
            $dmarc = @dns_get_record('_dmarc.' . $domain, DNS_TXT);
            foreach ((array) $dmarc as $row) {
                $value = (string) ($row['txt'] ?? '');
                if (str_starts_with($value, 'v=DMARC1')) {
                    $out['dmarc'] = ['found' => true, 'value' => $value];
                }
            }
            $mx = @dns_get_record($domain, DNS_MX);
            foreach ((array) $mx as $row) {
                if (!empty($row['target'])) $out['mx'][] = (string) $row['target'];
            }
        }
        portal_cache_put('dns_email_' . $domain, $out);
        return $out;
    }
}

if (!function_exists('portal_domain_dns_rows')) {
    /**
     * DNS table for the page: Cloudflare records when configured, with a
     * leak warning on every DNS-only A/AAAA/CNAME row (the origin IP is
     * visible behind those — origin-bypass hardening steps 2/3 pending).
     * @return array{state:string,at:int,rows:array<int,array<string,mixed>>,error:string}
     */
    function portal_domain_dns_rows(): array
    {
        $dns = portal_cf_dns_records();
        if ($dns['state'] !== 'ok') {
            return ['state' => $dns['state'], 'at' => $dns['at'], 'rows' => [], 'error' => $dns['error']];
        }
        $rows = [];
        foreach ($dns['records'] as $r) {
            $type = (string) ($r['type'] ?? '');
            $proxied = !empty($r['proxied']);
            $leakRisk = !$proxied && in_array($type, ['A', 'AAAA', 'CNAME'], true);
            $rows[] = [
                'type' => $type,
                'name' => (string) ($r['name'] ?? ''),
                'content' => (string) ($r['content'] ?? ''),
                'proxied' => $proxied,
                'ttl' => (int) ($r['ttl'] ?? 0),
                'leak_risk' => $leakRisk,
            ];
        }
        usort($rows, static fn(array $a, array $b): int => [$a['type'], $a['name']] <=> [$b['type'], $b['name']]);
        return ['state' => 'ok', 'at' => $dns['at'], 'rows' => $rows, 'error' => ''];
    }
}
