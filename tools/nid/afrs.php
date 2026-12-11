<?php
declare(strict_types=1);

const AFRS_KEY_B64 = 'fPAVeAfBuNFggJYJgo3sFA==';
const AFRS_MQTT_HOST = 'services.nidw.gov.bd';
const AFRS_MQTT_USER = 'client';
const AFRS_MQTT_PASS = 'ba55f9a1a31a2b638585e74169c96976';

function afrs_extract_token(string $input): string
{
    $input = trim($input);
    if (preg_match('/frs_token=([^&\s]+)/', $input, $m)) {
        $token = rawurldecode($m[1]);
    } else {
        $token = rawurldecode($input);
    }
    $token = str_replace(["\r", "\n", "\t"], '', $token);
    if (str_contains($token, ' ')) {
        $token = str_replace(' ', '+', $token);
    }
    if (str_contains($token, '-') || str_contains($token, '_')) {
        $token = strtr($token, '-_', '+/');
    }
    return $token;
}

function afrs_decrypt(string $input): array
{
    $token = afrs_extract_token($input);
    if (strlen($token) < 64 || !preg_match('#^[A-Za-z0-9+/=]+$#', $token)) {
        throw new RuntimeException('এটি বৈধ ওয়ালেট টোকেন বলে মনে হচ্ছে না।');
    }
    $raw = base64_decode($token, true);
    if ($raw === false || strlen($raw) < 33) {
        throw new RuntimeException('টোকেনের base64 ঠিক নেই।');
    }
    $iv = substr($raw, 0, 16);
    $tag = substr($raw, -16);
    $ct = substr($raw, 16, -16);
    $key = base64_decode(AFRS_KEY_B64, true);
    $json = openssl_decrypt($ct, 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($json === false) {
        throw new RuntimeException('টোকেন ডিক্রিপ্ট করা যায়নি।');
    }
    $info = json_decode($json, true);
    if (!is_array($info) || empty($info['jobId']) || empty($info['url'])) {
        throw new RuntimeException('টোকেনের পেলোডে জবের তথ্য নেই।');
    }
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string)$info['jobId'])) {
        throw new RuntimeException('টোকেনের jobId ঠিক নেই।');
    }
    $parts = parse_url((string)$info['url']);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || !str_ends_with($parts['host'] ?? '', 'nidw.gov.bd')) {
        throw new RuntimeException('টোকেনের আপলোড URL অফিসিয়াল NIDW হোস্ট নয়।');
    }
    return [
        'jobId' => (string)$info['jobId'],
        'upload' => (string)$info['url'],
        'opType' => (string)($info['opType'] ?? ''),
    ];
}

function ws_connect(string $host, int $port, string $path, int $timeout = 10)
{
    $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    $fp = @stream_socket_client("tls://$host:$port", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new RuntimeException("MQTT সংযোগ ব্যর্থ হয়েছে: $errno $errstr");
    }
    stream_set_timeout($fp, 1);
    $key = base64_encode(random_bytes(16));
    $req = "GET $path HTTP/1.1\r\nHost: $host\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Key: $key\r\nSec-WebSocket-Version: 13\r\nSec-WebSocket-Protocol: mqtt\r\n\r\n";
    fwrite($fp, $req);
    $hdr = '';
    while (($line = fgets($fp)) !== false) {
        $hdr .= $line;
        if ($line === "\r\n" || $line === "\n") {
            break;
        }
        if (strlen($hdr) > 8192) {
            break;
        }
    }
    if (!preg_match('#^HTTP/1\.[01] 101#', $hdr)) {
        fclose($fp);
        throw new RuntimeException('MQTT ওয়েবসকেট হ্যান্ডশেক ব্যর্থ হয়েছে।');
    }
    return $fp;
}

function ws_send($fp, string $data, int $opcode = 2): void
{
    $len = strlen($data);
    $frame = chr(0x80 | $opcode);
    if ($len < 126) {
        $frame .= chr(0x80 | $len);
    } elseif ($len < 65536) {
        $frame .= chr(0x80 | 126) . pack('n', $len);
    } else {
        $frame .= chr(0x80 | 127) . pack('J', $len);
    }
    $mask = random_bytes(4);
    $frame .= $mask;
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $data[$i] ^ $mask[$i % 4];
    }
    fwrite($fp, $frame . $out);
}

function ws_read($fp): ?array
{
    $h = @fread($fp, 2);
    if (strlen($h) < 2) {
        return null;
    }
    $b1 = ord($h[0]);
    $b2 = ord($h[1]);
    $op = $b1 & 0x0F;
    $len = $b2 & 0x7F;
    if ($len === 126) {
        $x = @fread($fp, 2);
        $len = unpack('n', $x)[1];
    } elseif ($len === 127) {
        $x = @fread($fp, 8);
        $len = unpack('J', $x)[1];
    }
    $mask = null;
    if ($b2 & 0x80) {
        $mask = @fread($fp, 4);
    }
    $payload = '';
    while (strlen($payload) < $len) {
        $chunk = @fread($fp, $len - strlen($payload));
        if ($chunk === '' || $chunk === false) {
            break;
        }
        $payload .= $chunk;
    }
    if ($mask !== null) {
        for ($i = 0; $i < strlen($payload); $i++) {
            $payload[$i] = $payload[$i] ^ $mask[$i % 4];
        }
    }
    return [$op, $payload];
}

function mqtt_len(int $n): string
{
    $s = '';
    do {
        $b = $n % 128;
        $n = intdiv($n, 128);
        if ($n > 0) {
            $b |= 0x80;
        }
        $s .= chr($b);
    } while ($n > 0);
    return $s;
}

function mqtt_str(string $s): string
{
    return pack('n', strlen($s)) . $s;
}

function mqtt_pkt(int $type, int $flags, string $body): string
{
    return chr(($type << 4) | $flags) . mqtt_len(strlen($body)) . $body;
}

function mqtt_read_pkt($fp, string &$buf): ?string
{
    while (true) {
        if (strlen($buf) >= 2) {
            $mul = 1;
            $rem = 0;
            $i = 1;
            $ok = false;
            while ($i < strlen($buf)) {
                $b = ord($buf[$i]);
                $rem += ($b & 0x7F) * $mul;
                $mul *= 128;
                $i++;
                if (!($b & 0x80)) {
                    $ok = true;
                    break;
                }
                if ($i > 4) {
                    break;
                }
            }
            if ($ok && strlen($buf) >= $i + $rem) {
                $pkt = substr($buf, 0, $i + $rem);
                $buf = substr($buf, $i + $rem);
                return $pkt;
            }
        }
        $r = [$fp];
        $w = null;
        $e = null;
        if (@stream_select($r, $w, $e, 1) > 0) {
            $fr = ws_read($fp);
            if ($fr === null) {
                return null;
            }
            [$op, $p] = $fr;
            if ($op === 9) {
                ws_send($fp, $p, 10);
                continue;
            }
            if ($op === 8) {
                return null;
            }
            if ($op === 2 || $op === 1 || $op === 0) {
                $buf .= $p;
            }
        }
    }
}

function mqtt_remaining(string $pkt): array
{
    $mul = 1;
    $rem = 0;
    $i = 1;
    while ($i < strlen($pkt)) {
        $b = ord($pkt[$i]);
        $rem += ($b & 0x7F) * $mul;
        $mul *= 128;
        $i++;
        if (!($b & 0x80)) {
            break;
        }
    }
    return [$rem, $i];
}

function afrs_mqtt_connect(string $job): array
{
    try {
        $fp = ws_connect(AFRS_MQTT_HOST, 443, '/mqtt');
        $cid = 'repdoc-' . bin2hex(random_bytes(4));
        $vh = mqtt_str('MQTT') . chr(4) . chr(0xC2) . pack('n', 60);
        $pl = mqtt_str($cid) . mqtt_str(AFRS_MQTT_USER) . mqtt_str(AFRS_MQTT_PASS);
        ws_send($fp, mqtt_pkt(1, 0, $vh . $pl));
        $buf = '';
        $pkt = mqtt_read_pkt($fp, $buf);
        if (!$pkt || (ord($pkt[0]) >> 4) !== 2) {
            fclose($fp);
            throw new RuntimeException('MQTT সংযোগ প্রত্যাখ্যান করা হয়েছে।');
        }
        $rc = ord(substr($pkt, -1));
        if ($rc !== 0) {
            fclose($fp);
            throw new RuntimeException("MQTT ব্রোকার $rc কোড ফেরত দিয়েছে।");
        }
        $vh = pack('n', 1) . mqtt_str('/frs/job/' . $job) . chr(1);
        ws_send($fp, mqtt_pkt(8, 2, $vh));
        return [$fp, $buf, null];
    } catch (Throwable $e) {
        return [null, '', $e->getMessage()];
    }
}

function afrs_mqtt_wait($fp, string &$buf, int $timeout, array &$log): ?string
{
    $final = null;
    $end = time() + $timeout;
    $pinged = false;
    while (time() < $end) {
        $pkt = mqtt_read_pkt($fp, $buf);
        if ($pkt === null) {
            $log[] = ['mqtt', 'ফাইনাল স্ট্যাটাস আসার আগেই সংযোগ বন্ধ হয়ে গেছে।'];
            break;
        }
        $type = ord($pkt[0]) >> 4;
        if ($type === 9) {
            $log[] = ['mqtt', 'জব টপিকে সাবস্ক্রাইব হয়েছে।'];
            continue;
        }
        if ($type === 12) {
            ws_send($fp, mqtt_pkt(13, 0, ''));
            continue;
        }
        if ($type !== 3) {
            continue;
        }
        [$rem, $hl] = mqtt_remaining($pkt);
        $i = $hl;
        $qos = (ord($pkt[0]) >> 1) & 3;
        $tl = unpack('n', substr($pkt, $i, 2))[1];
        $i += 2;
        $topic = substr($pkt, $i, $tl);
        $i += $tl;
        $pid = null;
        if ($qos > 0) {
            $pid = unpack('n', substr($pkt, $i, 2))[1];
            $i += 2;
        }
        $payload = substr($pkt, $i);
        $log[] = ['mqtt', $payload];
        if ($qos === 1 && $pid !== null) {
            ws_send($fp, mqtt_pkt(4, 0, pack('n', $pid)));
        }
        if (strtoupper(trim($payload)) !== 'PROCESSING') {
            $final = trim($payload);
            break;
        }
        if (!$pinged && time() > $end - $timeout + 25) {
            ws_send($fp, mqtt_pkt(12, 0, ''));
            $pinged = true;
        }
    }
    return $final;
}

function afrs_mqtt_close($fp): void
{
    if ($fp) {
        @ws_send($fp, '', 8);
        @fclose($fp);
    }
}

function afrs_put(string $url, string $bytes): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $bytes,
        CURLOPT_HTTPHEADER => ['Content-Type: image/jpeg', 'Content-Length: ' . strlen($bytes), 'Expect:', 'User-Agent: okhttp/4.12.0'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    return [$code, (string)$body, $err];
}

function afrs_commence(string $job): array
{
    $ch = curl_init('https://prportal.nidw.gov.bd/nid-pub/afrs/v3/commence');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['jobId' => $job]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json', 'Expect:', 'User-Agent: okhttp/4.12.0'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    return [$code, (string)$body, $err];
}

function afrs_mask(string $job): string
{
    return substr($job, 0, 8) . '...' . substr($job, -4);
}
