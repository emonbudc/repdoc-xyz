<?php
declare(strict_types=1);

/**
 * Repdoc Temp Mail — public disposable inbox (free, no login), powered
 * by the mail.tm API (https://api.mail.tm). The visitor's mailbox account
 * (address + generated password + bearer token) lives only in the
 * visitor's own Repdoc session; nothing is stored server-side.
 *
 * Domain policy (owner's instruction, 2026-12-03): addresses are always
 * created on @euploading.com while mail.tm offers it; if that domain
 * ever disappears from mail.tm's public list, the first active public
 * domain is used instead so the tool keeps working.
 */

function tm_api_base(): string
{
    $env = getenv('REPDOC_TM_API_BASE');
    $base = ($env !== false && trim((string) $env) !== '') ? trim((string) $env) : 'https://api.mail.tm';
    return rtrim($base, '/');
}

/** Low-level mail.tm call. Returns ['status'=>int,'json'=>mixed,'error'=>?string]. */
function tm_http(string $method, string $path, ?array $body = null, ?string $token = null): array
{
    $ch = curl_init(tm_api_base() . $path);
    if ($ch === false) {
        return ['status' => 0, 'json' => null, 'error' => 'curl_init failed'];
    }
    $headers = ['Accept: application/json'];
    if ($token !== null && $token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => 20,
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($raw === false) {
        return ['status' => 0, 'json' => null, 'error' => $err !== '' ? $err : 'network error'];
    }
    $json = json_decode((string) $raw, true);
    return ['status' => $status, 'json' => $json, 'error' => null];
}

/**
 * List payloads arrive in two shapes depending on content negotiation:
 * Accept: application/json gives a bare array, application/ld+json gives
 * a Hydra wrapper with hydra:member. Accept either.
 */
function tm_members($json): array
{
    if (!is_array($json)) {
        return [];
    }
    if (isset($json['hydra:member']) && is_array($json['hydra:member'])) {
        return $json['hydra:member'];
    }
    if (array_is_list($json)) {
        return $json;
    }
    return [];
}

function tm_domains_cache_file(): string
{
    return dirname(__DIR__) . '/love/temp_mail_domains.json';
}

/** Active public domains from mail.tm, cached on disk for an hour. */
function tm_domains(): array
{
    $file = tm_domains_cache_file();
    $cached = null;
    if (is_file($file)) {
        $d = json_decode((string) @file_get_contents($file), true);
        if (is_array($d) && !empty($d['domains']) && is_array($d['domains'])) {
            $cached = array_values(array_map('strval', $d['domains']));
            if (time() - (int) ($d['at'] ?? 0) < 3600) {
                return $cached;
            }
        }
    }
    $r = tm_http('GET', '/domains');
    $out = [];
    if ($r['status'] === 200) {
        foreach (tm_members($r['json']) as $m) {
            if (!empty($m['domain']) && !empty($m['isActive']) && empty($m['isPrivate'])) {
                $out[] = (string) $m['domain'];
            }
        }
    }
    if ($out !== []) {
        @file_put_contents($file, json_encode(['at' => time(), 'domains' => $out]));
        return $out;
    }
    return $cached ?? [];
}

/** euploading.com while offered, else the first active public domain. */
function tm_preferred_domain(): ?string
{
    $list = tm_domains();
    if ($list === []) {
        return null;
    }
    if (in_array('euploading.com', $list, true)) {
        return 'euploading.com';
    }
    return $list[0];
}

function tm_account(): ?array
{
    $a = $_SESSION['tm_account'] ?? null;
    return is_array($a) && !empty($a['address']) ? $a : null;
}

function tm_set_account(?array $a): void
{
    if ($a === null) {
        unset($_SESSION['tm_account']);
    } else {
        $_SESSION['tm_account'] = $a;
    }
}

function tm_make_password(): string
{
    return bin2hex(random_bytes(9)) . 'Aa1';
}

/** Validate a visitor-chosen local part. Returns the cleaned name or null. */
function tm_clean_name(string $name): ?string
{
    $name = strtolower(trim($name));
    if (preg_match('/^[a-z0-9][a-z0-9._-]{1,28}[a-z0-9]$/', $name) !== 1) {
        return null;
    }
    if (str_contains($name, '..')) {
        return null;
    }
    return $name;
}

function tm_random_name(): string
{
    $w = ['sun', 'moon', 'star', 'river', 'cloud', 'green', 'blue', 'sky', 'desh', 'mail', 'box', 'fast', 'easy', 'bd', 'dhaka', 'padma'];
    return $w[array_rand($w)] . $w[array_rand($w)] . random_int(10, 99);
}

function tm_fetch_token(string $address, string $password): ?string
{
    $r = tm_http('POST', '/token', ['address' => $address, 'password' => $password]);
    if ($r['status'] === 200 && is_array($r['json']) && !empty($r['json']['token'])) {
        return (string) $r['json']['token'];
    }
    return null;
}

/**
 * Create a mailbox for $local (already cleaned, or '' for random) and
 * store it in the session. Returns ['ok'=>bool, ...] with Bangla errors.
 */
function tm_start(string $local): array
{
    $domain = tm_preferred_domain();
    if ($domain === null) {
        return ['ok' => false, 'error' => 'এই মুহূর্তে মেইল ডোমেইন পাওয়া যাচ্ছে না — একটু পরে আবার চেষ্টা করুন।'];
    }
    $attempts = $local !== '' ? [$local] : [tm_random_name(), tm_random_name(), tm_random_name(), tm_random_name()];
    $lastTaken = false;
    foreach ($attempts as $name) {
        $address = $name . '@' . $domain;
        $password = tm_make_password();
        $r = tm_http('POST', '/accounts', ['address' => $address, 'password' => $password]);
        if ($r['status'] === 201 && is_array($r['json'])) {
            $token = tm_fetch_token($address, $password);
            if ($token === null) {
                return ['ok' => false, 'error' => 'অ্যাড্রেস তৈরি হয়েছে, কিন্তু ইনবক্সে ঢোকা যাচ্ছে না — আবার চেষ্টা করুন।'];
            }
            tm_set_account([
                'address'  => $address,
                'password' => $password,
                'token'    => $token,
                'id'       => (string) ($r['json']['id'] ?? ''),
            ]);
            return ['ok' => true, 'address' => $address];
        }
        if ($r['status'] === 422) {
            $lastTaken = true;
            continue;
        }
        if ($r['status'] === 0 || $r['status'] >= 500) {
            return ['ok' => false, 'error' => 'মেইল সার্ভারে পৌঁছানো যাচ্ছে না — একটু পরে আবার চেষ্টা করুন।'];
        }
        return ['ok' => false, 'error' => 'অ্যাড্রেস তৈরি করা যায়নি — একটু পরে আবার চেষ্টা করুন।'];
    }
    if ($lastTaken) {
        return ['ok' => false, 'error' => 'এই নামটি ইতিমধ্যে নেওয়া হয়েছে — অন্য নাম চেষ্টা করুন।'];
    }
    return ['ok' => false, 'error' => 'অ্যাড্রেস তৈরি করা যায়নি — আবার চেষ্টা করুন।'];
}

/** Valid bearer token for the session account, refreshing on expiry. */
function tm_token(bool $refresh = false): ?string
{
    $a = tm_account();
    if ($a === null) {
        return null;
    }
    if (!$refresh && !empty($a['token'])) {
        return (string) $a['token'];
    }
    $t = tm_fetch_token((string) $a['address'], (string) $a['password']);
    if ($t !== null) {
        $a['token'] = $t;
        tm_set_account($a);
    }
    return $t;
}

/** GET with one automatic token refresh on 401. */
function tm_get(string $path): array
{
    $t = tm_token();
    if ($t === null) {
        return ['status' => 401, 'json' => null, 'error' => 'no token'];
    }
    $r = tm_http('GET', $path, null, $t);
    if ($r['status'] === 401) {
        $t2 = tm_token(true);
        if ($t2 !== null) {
            $r = tm_http('GET', $path, null, $t2);
        }
    }
    return $r;
}

function tm_messages(): array
{
    if (tm_account() === null) {
        return ['ok' => false, 'code' => 'noaccount', 'error' => 'আগে একটি অ্যাড্রেস তৈরি করুন।'];
    }
    $r = tm_get('/messages?page=1');
    if ($r['status'] !== 200) {
        return ['ok' => false, 'error' => 'ইনবক্স লোড করা যাচ্ছে না — একটু পরে আবার চেষ্টা করুন।'];
    }
    $out = [];
    foreach (tm_members($r['json']) as $m) {
        $out[] = [
            'id'      => (string) ($m['id'] ?? ''),
            'from'    => (string) ($m['from']['address'] ?? ''),
            'subject' => (string) ($m['subject'] ?? '(কোনো বিষয় নেই)'),
            'intro'   => (string) ($m['intro'] ?? ''),
            'seen'    => !empty($m['seen']),
            'at'      => (string) ($m['createdAt'] ?? ''),
            'attach'  => !empty($m['hasAttachments']),
        ];
    }
    return ['ok' => true, 'items' => $out];
}

/** Likely OTP / verification codes in a text: keyword-near first, then any 6-digit, then 4–8 digit. */
function tm_extract_codes(string $text): array
{
    $found = [];
    if (preg_match_all('/(?:code|otp|pin|verification|verify|কোড|যাচাই)\D{0,24}?(\d{4,8})(?!\d)/iu', $text, $m)) {
        $found = $m[1];
    }
    if ($found === [] && preg_match_all('/(?<!\d)(\d{6})(?!\d)/', $text, $m)) {
        $found = $m[1];
    }
    if ($found === [] && preg_match_all('/(?<!\d)(\d{4,8})(?!\d)/', $text, $m)) {
        $found = $m[1];
    }
    $found = array_values(array_unique($found));
    return array_slice($found, 0, 3);
}

function tm_message(string $id): array
{
    if (tm_account() === null) {
        return ['ok' => false, 'code' => 'noaccount', 'error' => 'আগে একটি অ্যাড্রেস তৈরি করুন।'];
    }
    if (preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1) {
        return ['ok' => false, 'error' => 'ভুল মেইল আইডি।'];
    }
    $r = tm_get('/messages/' . rawurlencode($id));
    if ($r['status'] !== 200 || !is_array($r['json'])) {
        return ['ok' => false, 'error' => 'মেইলটি খোলা যাচ্ছে না।'];
    }
    $j = $r['json'];
    $text = (string) ($j['text'] ?? '');
    $html = '';
    if (!empty($j['html'])) {
        $html = is_array($j['html']) ? implode("\n", array_map('strval', $j['html'])) : (string) $j['html'];
    }
    // Best-effort mark-as-seen; failure is fine.
    $t = tm_token();
    if ($t !== null && empty($j['seen'])) {
        tm_http('PATCH', '/messages/' . rawurlencode($id), ['seen' => true], $t);
    }
    return [
        'ok'      => true,
        'id'      => (string) ($j['id'] ?? $id),
        'from'    => (string) ($j['from']['address'] ?? ''),
        'subject' => (string) ($j['subject'] ?? '(কোনো বিষয় নেই)'),
        'at'      => (string) ($j['createdAt'] ?? ''),
        'text'    => $text,
        'html'    => $html,
        'codes'   => tm_extract_codes((string) ($j['subject'] ?? '') . "\n" . $text),
    ];
}

function tm_delete_account(): array
{
    $a = tm_account();
    if ($a === null) {
        return ['ok' => true];
    }
    $t = tm_token();
    if ($t !== null && !empty($a['id'])) {
        tm_http('DELETE', '/accounts/' . rawurlencode((string) $a['id']), null, $t);
    }
    tm_set_account(null);
    return ['ok' => true];
}
