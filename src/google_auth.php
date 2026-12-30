<?php
declare(strict_types=1);

/**
 * Repdoc — Google OAuth 2.0 login helper (Authorization Code + PKCE).
 *
 * Uses zero external dependencies and never modifies the site's strict CSP:
 * the login page links to public/login/google.php, which redirects to Google,
 * and Google redirects back to public/login/google-callback.php.
 *
 * Configuration (via love/hosting-config.php or environment variables):
 *   GOOGLE_OAUTH_CLIENT_ID      (required)
 *   GOOGLE_OAUTH_CLIENT_SECRET  (required)
 *   GOOGLE_OAUTH_REDIRECT_URI   (optional; auto-detected if empty)
 *
 * Policy:
 *   - Matches existing Repdoc accounts only (by google_sub, or verified email).
 *   - Never auto-creates accounts, preserving the UDC approval gate.
 *   - Links google_sub on first verified email match; rejects conflicting subs.
 *   - Callback applies the exact same device-binding and 2FA checks as password login.
 */

if (!defined('REPDOC_GOOGLE_OAUTH_TTL')) {
    define('REPDOC_GOOGLE_OAUTH_TTL', 600); // 10 minutes
}
if (!defined('REPDOC_GOOGLE_OAUTH_SESSION_KEY')) {
    define('REPDOC_GOOGLE_OAUTH_SESSION_KEY', 'repdoc_google_oauth');
}

if (!function_exists('repdoc_google_auth_client_id')) {
    function repdoc_google_auth_client_id(): string
    {
        return trim(repdoc_env('GOOGLE_OAUTH_CLIENT_ID'));
    }
}

if (!function_exists('repdoc_google_auth_client_secret')) {
    function repdoc_google_auth_client_secret(): string
    {
        return trim(repdoc_env('GOOGLE_OAUTH_CLIENT_SECRET'));
    }
}

if (!function_exists('repdoc_google_auth_enabled')) {
    function repdoc_google_auth_enabled(): bool
    {
        return repdoc_google_auth_client_id() !== '' && repdoc_google_auth_client_secret() !== '';
    }
}

if (!function_exists('repdoc_google_auth_redirect_uri')) {
    function repdoc_google_auth_redirect_uri(): string
    {
        $configured = trim(repdoc_env('GOOGLE_OAUTH_REDIRECT_URI'));
        if ($configured !== '') {
            return $configured;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return 'http' . ($https ? 's' : '') . '://' . $host . repdoc_url('public/login/google-callback.php');
    }
}

if (!function_exists('repdoc_google_base64url')) {
    function repdoc_google_base64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }
}

if (!function_exists('repdoc_google_auth_http')) {
    /**
     * Minimal HTTPS helper (cURL preferred, stream fallback).
     * @return array{ok:bool,status:int,body:string,error:string}
     */
    function repdoc_google_auth_http(string $method, string $url, ?string $postBody = null, array $headers = []): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            if (strtoupper($method) === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, (string) $postBody);
            }
            if ($headers !== []) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false) {
                return ['ok' => false, 'status' => $status, 'body' => '', 'error' => $err ?: 'cURL error'];
            }
            return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => (string) $body, 'error' => ''];
        }

        $opts = [
            'http' => [
                'method'        => strtoupper($method),
                'timeout'       => 15,
                'ignore_errors' => true,
                'header'        => implode("\r\n", $headers),
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ];
        if (strtoupper($method) === 'POST') {
            $opts['http']['content'] = (string) $postBody;
        }
        $ctx = stream_context_create($opts);
        $body = @file_get_contents($url, false, $ctx);
        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                    $status = (int) $m[1];
                }
            }
        }
        if ($body === false) {
            return ['ok' => false, 'status' => $status, 'body' => '', 'error' => 'HTTP request failed'];
        }
        return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => (string) $body, 'error' => ''];
    }
}

if (!function_exists('repdoc_google_auth_start_url')) {
    /**
     * Start a Google OAuth 2.0 flow with CSRF state, OIDC nonce, and PKCE S256.
     * Stores the single-use handshake in the session and returns the Google URL.
     */
    function repdoc_google_auth_start_url(string $next = ''): string
    {
        $state = bin2hex(random_bytes(32));
        $nonce = bin2hex(random_bytes(24));
        $codeVerifier = repdoc_google_base64url(random_bytes(32));
        $codeChallenge = repdoc_google_base64url(hash('sha256', $codeVerifier, true));
        $safeNext = $next !== '' ? repdoc_safe_next($next) : '';

        $_SESSION[REPDOC_GOOGLE_OAUTH_SESSION_KEY] = [
            'state'         => $state,
            'nonce'         => $nonce,
            'code_verifier' => $codeVerifier,
            'next'          => $safeNext,
            'expires_at'    => time() + REPDOC_GOOGLE_OAUTH_TTL,
        ];

        $params = [
            'client_id'             => repdoc_google_auth_client_id(),
            'redirect_uri'          => repdoc_google_auth_redirect_uri(),
            'response_type'         => 'code',
            'scope'                 => 'openid email profile',
            'state'                 => $state,
            'nonce'                 => $nonce,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt'                => 'select_account',
            'access_type'           => 'online',
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}

if (!function_exists('repdoc_google_auth_consume_state')) {
    /**
     * Validate and immediately clear the single-use session OAuth state.
     * @return array{state:string,nonce:string,code_verifier:string,next:string,expires_at:int}|null
     */
    function repdoc_google_auth_consume_state(string $returnedState): ?array
    {
        $stored = $_SESSION[REPDOC_GOOGLE_OAUTH_SESSION_KEY] ?? null;
        unset($_SESSION[REPDOC_GOOGLE_OAUTH_SESSION_KEY]);

        if (!is_array($stored) || $returnedState === '') {
            return null;
        }
        $expectedState = (string) ($stored['state'] ?? '');
        $expiresAt = (int) ($stored['expires_at'] ?? 0);
        if ($expectedState === '' || $expiresAt < time()) {
            return null;
        }
        if (!hash_equals($expectedState, $returnedState)) {
            return null;
        }
        return [
            'state'         => $expectedState,
            'nonce'         => (string) ($stored['nonce'] ?? ''),
            'code_verifier' => (string) ($stored['code_verifier'] ?? ''),
            'next'          => (string) ($stored['next'] ?? ''),
            'expires_at'    => $expiresAt,
        ];
    }
}

if (!function_exists('repdoc_google_auth_exchange')) {
    /**
     * Exchange an authorization code + PKCE verifier for Google tokens.
     * @return array{ok:bool,id_token?:string,error?:string}
     */
    function repdoc_google_auth_exchange(string $code, string $codeVerifier): array
    {
        $post = http_build_query([
            'code'          => $code,
            'client_id'     => repdoc_google_auth_client_id(),
            'client_secret' => repdoc_google_auth_client_secret(),
            'redirect_uri'  => repdoc_google_auth_redirect_uri(),
            'grant_type'    => 'authorization_code',
            'code_verifier' => $codeVerifier,
        ], '', '&', PHP_QUERY_RFC3986);

        $res = repdoc_google_auth_http(
            'POST',
            'https://oauth2.googleapis.com/token',
            $post,
            ['Content-Type: application/x-www-form-urlencoded']
        );
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'token_exchange_failed'];
        }
        $json = json_decode($res['body'], true);
        if (!is_array($json) || empty($json['id_token']) || !is_string($json['id_token'])) {
            return ['ok' => false, 'error' => 'missing_id_token'];
        }
        return ['ok' => true, 'id_token' => $json['id_token']];
    }
}

if (!function_exists('repdoc_google_auth_verify_id_token')) {
    /**
     * Verify a Google ID token via Google's tokeninfo endpoint and enforce
     * audience, issuer, expiry, email_verified, and nonce checks.
     * @return array{ok:bool,sub?:string,email?:string,name?:string,error?:string}
     */
    function repdoc_google_auth_verify_id_token(string $idToken, string $expectedNonce = ''): array
    {
        $clientId = repdoc_google_auth_client_id();
        if ($idToken === '' || $clientId === '') {
            return ['ok' => false, 'error' => 'invalid_token'];
        }

        $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken);
        $res = repdoc_google_auth_http('GET', $url);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'tokeninfo_failed'];
        }
        $claims = json_decode($res['body'], true);
        if (!is_array($claims)) {
            return ['ok' => false, 'error' => 'tokeninfo_invalid_json'];
        }

        $aud = (string) ($claims['aud'] ?? '');
        if ($aud === '' || !hash_equals($clientId, $aud)) {
            return ['ok' => false, 'error' => 'invalid_audience'];
        }

        $iss = (string) ($claims['iss'] ?? '');
        if ($iss !== 'https://accounts.google.com' && $iss !== 'accounts.google.com') {
            return ['ok' => false, 'error' => 'invalid_issuer'];
        }

        $exp = (int) ($claims['exp'] ?? 0);
        if ($exp <= time()) {
            return ['ok' => false, 'error' => 'token_expired'];
        }

        $emailVerified = $claims['email_verified'] ?? false;
        if ($emailVerified !== true && $emailVerified !== 'true') {
            return ['ok' => false, 'error' => 'email_not_verified'];
        }

        if ($expectedNonce !== '') {
            $tokenNonce = (string) ($claims['nonce'] ?? '');
            if ($tokenNonce === '') {
                $parts = explode('.', $idToken);
                if (count($parts) === 3) {
                    $rawPayload = base64_decode(strtr($parts[1], '-_', '+/'), true);
                    if (is_string($rawPayload)) {
                        $jwtPayload = json_decode($rawPayload, true);
                        if (is_array($jwtPayload)) {
                            $tokenNonce = (string) ($jwtPayload['nonce'] ?? '');
                        }
                    }
                }
            }
            if ($tokenNonce === '' || !hash_equals($expectedNonce, $tokenNonce)) {
                return ['ok' => false, 'error' => 'invalid_nonce'];
            }
        }

        $sub = trim((string) ($claims['sub'] ?? ''));
        $email = trim((string) ($claims['email'] ?? ''));
        if ($sub === '' || $email === '') {
            return ['ok' => false, 'error' => 'missing_identity'];
        }

        return [
            'ok'    => true,
            'sub'   => $sub,
            'email' => $email,
            'name'  => trim((string) ($claims['name'] ?? '')),
        ];
    }
}

if (!function_exists('repdoc_google_auth_resolve_user')) {
    /**
     * Match a verified Google identity to an existing Repdoc user.
     * Links google_sub on first email match; refuses if email is linked to another sub.
     * @return array{ok:bool,user?:array,reason?:string}
     */
    function repdoc_google_auth_resolve_user(PDO $db, string $sub, string $email): array
    {
        $st = $db->prepare('SELECT * FROM users WHERE google_sub = ? LIMIT 1');
        $st->execute([$sub]);
        $user = $st->fetch();
        if ($user) {
            return ['ok' => true, 'user' => $user];
        }

        $st = $db->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $st->execute([$email]);
        $user = $st->fetch();
        if (!$user) {
            return ['ok' => false, 'reason' => 'unregistered'];
        }

        $existingSub = trim((string) ($user['google_sub'] ?? ''));
        if ($existingSub !== '' && !hash_equals($existingSub, $sub)) {
            return ['ok' => false, 'reason' => 'mismatch'];
        }

        if ($existingSub === '') {
            try {
                $upd = $db->prepare('UPDATE users SET google_sub = ? WHERE id = ?');
                $upd->execute([$sub, (int) $user['id']]);
                $user['google_sub'] = $sub;
            } catch (Throwable $e) {
                return ['ok' => false, 'reason' => 'error'];
            }
        }

        return ['ok' => true, 'user' => $user];
    }
}
