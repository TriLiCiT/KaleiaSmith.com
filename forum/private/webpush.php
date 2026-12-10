<?php
/*
 * Phone alerts (Web Push), with no extra libraries: PHP's openssl does the cryptography.
 *
 * How it works: a member presses "Turn on phone alerts" in My account. Their browser asks the phone's
 * push service (Google's on Android, Apple's on iPhone, Mozilla's in Firefox) for an address, and the
 * community keeps that address in kf_push_subscriptions. To alert them, the community encrypts a short
 * message that only that browser can read (RFC 8291) and posts it to the address, signed with the
 * community's own key (VAPID, RFC 8292). The key pair is made once and kept in kf_meta.
 *
 * iPhones and iPads only allow this once the community is added to the Home Screen (iOS 16.4 or later).
 */
declare(strict_types=1);

const KF_PUSH_TTL = 86400;      // a phone that's off for a day still gets the alert when it comes back
const KF_PUSH_MAX_FAILS = 5;    // a subscription that keeps failing is dropped

function kf_b64url(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function kf_b64url_decode(string $text): string
{
    $bytes = base64_decode(strtr($text, '-_', '+/'), true);
    return $bytes === false ? '' : $bytes;
}

/** True when this server can make the keys (it needs OpenSSL with elliptic curves). */
function kf_push_available(): bool
{
    static $ok = null;
    if ($ok === null) {
        try {
            $ok = function_exists('openssl_pkey_derive') && function_exists('curl_init') && kf_push_public_key() !== '';
        } catch (Throwable $e) {
            error_log('[kaleia-forum] phone alerts unavailable: ' . $e->getMessage());
            $ok = false;
        }
    }
    return $ok;
}

/** A fresh P-256 key pair: [OpenSSL key, the 65-byte public point, the 32-byte private number]. */
function kf_push_new_keypair(): array
{
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if ($key === false) {
        throw new RuntimeException('OpenSSL could not make a key: ' . (openssl_error_string() ?: 'unknown error'));
    }
    $ec = openssl_pkey_get_details($key)['ec'];
    $pad = static fn(string $n): string => str_pad($n, 32, "\0", STR_PAD_LEFT);
    return [$key, "\x04" . $pad($ec['x']) . $pad($ec['y']), $pad($ec['d'])];
}

/** The community's own key pair for signing alerts, made once. Returns [public point, private number]. */
function kf_push_vapid(): array
{
    static $keys = null;
    if ($keys !== null) {
        return $keys;
    }
    $public = kf_value("SELECT value FROM kf_meta WHERE name = 'vapid_public'");
    $private = kf_value("SELECT value FROM kf_meta WHERE name = 'vapid_private'");
    if (!is_string($public) || !is_string($private) || $public === '' || $private === '') {
        [, $pub, $priv] = kf_push_new_keypair();
        // INSERT IGNORE: if two pages make keys at the same moment, the first one wins and both use it.
        kf_q("INSERT IGNORE INTO kf_meta (name, value) VALUES ('vapid_public', ?), ('vapid_private', ?)", [kf_b64url($pub), kf_b64url($priv)]);
        $public = (string) kf_value("SELECT value FROM kf_meta WHERE name = 'vapid_public'");
        $private = (string) kf_value("SELECT value FROM kf_meta WHERE name = 'vapid_private'");
    }
    return $keys = [kf_b64url_decode($public), kf_b64url_decode($private)];
}

/** The public key, as the browser needs it when subscribing. */
function kf_push_public_key(): string
{
    return kf_b64url(kf_push_vapid()[0]);
}

/** Turns a raw private number plus public point into an OpenSSL key (an SEC1 "EC PRIVATE KEY"). */
function kf_push_private_key(string $d, string $publicPoint): OpenSSLAsymmetricKey
{
    $der = "\x30\x77\x02\x01\x01\x04\x20" . $d
        . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"
        . "\xa1\x44\x03\x42\x00" . $publicPoint;
    $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    $key = openssl_pkey_get_private($pem);
    if ($key === false) {
        throw new RuntimeException('Could not load the community push key.');
    }
    return $key;
}

/** Turns a browser's 65-byte public point into an OpenSSL key (a "PUBLIC KEY"). */
function kf_push_public_key_object(string $point): OpenSSLAsymmetricKey
{
    $der = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00" . $point;
    $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    $key = openssl_pkey_get_public($pem);
    if ($key === false) {
        throw new RuntimeException('That browser key is not valid.');
    }
    return $key;
}

/** Encrypts a message so only one browser can read it (RFC 8291, "aes128gcm"). */
function kf_push_encrypt(string $payload, string $uaPublic, string $authSecret): string
{
    [$ephemeral, $asPublic] = kf_push_new_keypair();
    $shared = openssl_pkey_derive(kf_push_public_key_object($uaPublic), $ephemeral, 32);
    if ($shared === false || strlen($shared) !== 32) {
        throw new RuntimeException('Could not agree a key with that browser.');
    }
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
    $salt = random_bytes(16);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $tag = '';
    $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('Could not encrypt the alert.');
    }
    return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
}

/** The signed note that tells the push service this alert really comes from the community (VAPID, ES256). */
function kf_push_vapid_header(string $endpoint): string
{
    [$public, $private] = kf_push_vapid();
    $parts = parse_url($endpoint);
    $audience = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $site = rtrim((string) kf_config('site_url', 'https://kaleiasmith.com'), '/');
    $subject = str_starts_with($site, 'https://') ? $site : 'mailto:' . (kf_mail_setting('from') ?: 'admin@kaleiasmith.com');
    $unsigned = kf_b64url((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256']))
        . '.' . kf_b64url((string) json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => $subject], JSON_UNESCAPED_SLASHES));
    if (!openssl_sign($unsigned, $der, kf_push_private_key($private, $public), OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Could not sign the alert.');
    }
    return 'vapid t=' . $unsigned . '.' . kf_b64url(kf_push_der_to_raw($der)) . ', k=' . kf_b64url($public);
}

/** OpenSSL signs in DER; JWTs want the two 32-byte numbers side by side. */
function kf_push_der_to_raw(string $der): string
{
    $offset = 3 + (ord($der[1]) & 0x80 ? 1 : 0); // skip SEQUENCE header and the INTEGER tag
    $rLen = ord($der[$offset]);
    $r = substr($der, $offset + 1, $rLen);
    $offset += 1 + $rLen + 1;
    $sLen = ord($der[$offset]);
    $s = substr($der, $offset + 1, $sLen);
    $fix = static fn(string $n): string => str_pad(ltrim($n, "\0"), 32, "\0", STR_PAD_LEFT);
    return $fix($r) . $fix($s);
}

// ---------- Members' devices ----------

function kf_push_save_subscription(int $userId, string $endpoint, string $p256dh, string $auth, string $userAgent): void
{
    $hash = hash('sha256', $endpoint);
    kf_q('INSERT INTO kf_push_subscriptions (user_id, endpoint_hash, endpoint, p256dh, auth, user_agent, created_at)
          VALUES (?, ?, ?, ?, ?, ?, ?)
          ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), p256dh = VALUES(p256dh), auth = VALUES(auth),
                                  user_agent = VALUES(user_agent), fail_count = 0',
        [$userId, $hash, $endpoint, $p256dh, $auth, mb_substr($userAgent, 0, 255), kf_now()]);
}

function kf_push_remove_subscription(int $userId, string $endpoint): void
{
    kf_q('DELETE FROM kf_push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$userId, hash('sha256', $endpoint)]);
}

/** A push address must be https and come from one of the real push services, so the server never posts anywhere else. */
function kf_push_endpoint_ok(string $endpoint): bool
{
    if (strlen($endpoint) > 700 || !str_starts_with($endpoint, 'https://')) {
        return false;
    }
    $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
    $allowed = (array) kf_config('push_hosts', []) ?: [
        'fcm.googleapis.com', 'android.googleapis.com', 'updates.push.services.mozilla.com',
        'web.push.apple.com', 'wns2-*.notify.windows.com', '*.notify.windows.com', '*.push.apple.com',
    ];
    foreach ($allowed as $pattern) {
        if (fnmatch($pattern, $host)) {
            return true;
        }
    }
    return false;
}

// ---------- Sending ----------

/** Alerts waiting to go out after this page: [subscription row, message] pairs. */
function kf_push_queue(array $subscription, array $message): void
{
    $GLOBALS['kf_push_waiting'][] = [$subscription, $message];
    kf_after_response();
}

/** Sends the alerts waiting from this page. Several go out at once. */
function kf_push_flush(): void
{
    $waiting = $GLOBALS['kf_push_waiting'] ?? [];
    $GLOBALS['kf_push_waiting'] = [];
    foreach (array_chunk($waiting, 20) as $batch) {
        kf_push_send_batch($batch);
    }
}

/**
 * Posts alerts to the push services, in parallel. Returns each one's HTTP status (0 = no answer).
 * Gone subscriptions (404/410: the member turned alerts off or reset their phone) are removed.
 */
function kf_push_send_batch(array $batch): array
{
    $multi = curl_multi_init();
    $handles = [];
    foreach ($batch as $i => [$sub, $message]) {
        try {
            $body = kf_push_encrypt((string) json_encode($message, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                kf_b64url_decode($sub['p256dh']), kf_b64url_decode($sub['auth']));
            $headers = [
                'Authorization: ' . kf_push_vapid_header($sub['endpoint']),
                'Content-Encoding: aes128gcm',
                'Content-Type: application/octet-stream',
                'TTL: ' . KF_PUSH_TTL,
                'Urgency: normal',
            ];
            if (!empty($message['tag'])) {
                $headers[] = 'Topic: ' . substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $message['tag']) ?? '', 0, 32);
            }
        } catch (Throwable $e) {
            error_log('[kaleia-forum] phone alert for subscription ' . (int) $sub['id'] . ' not built: ' . $e->getMessage());
            continue;
        }
        $ch = curl_init($sub['endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ]);
        curl_multi_add_handle($multi, $ch);
        $handles[$i] = $ch;
    }
    do {
        $status = curl_multi_exec($multi, $running);
        if ($running) {
            curl_multi_select($multi, 1.0);
        }
    } while ($running && $status === CURLM_OK);

    $results = [];
    foreach ($handles as $i => $ch) {
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $results[$i] = $code;
        $sub = $batch[$i][0];
        if ($code === 404 || $code === 410) {
            kf_q('DELETE FROM kf_push_subscriptions WHERE id = ?', [$sub['id']]);
        } elseif ($code >= 200 && $code < 300) {
            kf_q('UPDATE kf_push_subscriptions SET last_used_at = ?, fail_count = 0 WHERE id = ?', [kf_now(), $sub['id']]);
        } else {
            error_log('[kaleia-forum] phone alert failed (' . $code . '): ' . mb_substr((string) curl_multi_getcontent($ch), 0, 200));
            kf_q('UPDATE kf_push_subscriptions SET fail_count = fail_count + 1 WHERE id = ?', [$sub['id']]);
            kf_q('DELETE FROM kf_push_subscriptions WHERE id = ? AND fail_count >= ?', [$sub['id'], KF_PUSH_MAX_FAILS]);
        }
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);
    return $results;
}
