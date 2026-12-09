<?php
/*
 * Security: response headers, form (CSRF) tokens and sign-in attempt limits.
 */
declare(strict_types=1);

function kf_send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // Pages only load the site's own styles, scripts and the sky video. Photos may come from Cloudflare R2.
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; media-src 'self' https:; "
        . "style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
    // Forum pages are private: never let a browser or proxy cache them for someone else.
    header('Cache-Control: no-store, private');
}

function kf_cookie_options(int $expires, string $sameSite = 'Lax'): array
{
    return [
        'expires'  => $expires,
        'path'     => rtrim((string) kf_config('base_path', '/forum'), '/') . '/',
        'secure'   => (bool) kf_config('cookie_secure', true),
        'httponly' => true,
        'samesite' => $sameSite,
    ];
}

// ---------- CSRF: every form carries a secret that only this browser has ----------

const KF_CSRF_COOKIE = 'kf_csrf';

function kf_csrf_token(): string
{
    static $token = null;
    if ($token !== null) {
        return $token;
    }
    $cookie = $_COOKIE[KF_CSRF_COOKIE] ?? '';
    if (is_string($cookie) && preg_match('/^[a-f0-9]{64}$/', $cookie)) {
        $token = $cookie;
    } else {
        $token = bin2hex(random_bytes(32));
        // Lax: the browser never sends it along with a form posted from another website.
        setcookie(KF_CSRF_COOKIE, $token, kf_cookie_options(time() + 60 * 60 * 24 * 30));
        $_COOKIE[KF_CSRF_COOKIE] = $token;
    }
    return $token;
}

function kf_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(kf_csrf_token()) . '">';
}

function kf_verify_csrf_on_post(): void
{
    if (!kf_is_post()) {
        return;
    }
    $cookie = $_COOKIE[KF_CSRF_COOKIE] ?? '';
    $sent = $_POST['csrf'] ?? '';
    $ok = is_string($cookie) && is_string($sent) && strlen($cookie) === 64 && hash_equals($cookie, $sent);

    // Extra check: if the browser says where the form came from, it must be this site.
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($ok && is_string($origin) && $origin !== '' && $origin !== 'null') {
        $host = parse_url($origin, PHP_URL_HOST);
        $ok = is_string($host) && strcasecmp($host, kf_request_host()) === 0;
    }

    if (!$ok) {
        http_response_code(400);
        kf_error_page(400, 'Please try that again',
            'This form expired or was opened in another tab. Go back, refresh the page, and send it again.');
    }
}

function kf_request_host(): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    return strtolower(preg_replace('/:\d+$/', '', $host) ?? '');
}

function kf_client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

// ---------- Sign-in attempt limits ----------

const KF_THROTTLE_WINDOW = 900;      // 15 minutes
const KF_THROTTLE_PER_EMAIL = 8;     // wrong passwords for one email in the window
const KF_THROTTLE_PER_IP = 25;       // wrong passwords from one network address in the window

function kf_login_allowed(string $email): bool
{
    $since = kf_now(-KF_THROTTLE_WINDOW);
    $byEmail = (int) kf_value('SELECT COUNT(*) FROM kf_login_attempts WHERE email = ? AND created_at > ?', [$email, $since]);
    if ($byEmail >= KF_THROTTLE_PER_EMAIL) {
        return false;
    }
    $byIp = (int) kf_value('SELECT COUNT(*) FROM kf_login_attempts WHERE ip = ? AND created_at > ?', [kf_client_ip(), $since]);
    return $byIp < KF_THROTTLE_PER_IP;
}

function kf_record_login_failure(string $email): void
{
    kf_q('INSERT INTO kf_login_attempts (ip, email, created_at) VALUES (?, ?, ?)',
        [kf_client_ip(), substr($email, 0, 190), kf_now()]);
}

function kf_clear_login_failures(string $email): void
{
    kf_q('DELETE FROM kf_login_attempts WHERE email = ?', [$email]);
}

/** A random secret for invite and reset links. Only its hash is stored. */
function kf_new_token(): string
{
    return bin2hex(random_bytes(24));
}

function kf_token_hash(string $token): string
{
    return hash('sha256', $token);
}

function kf_valid_token_format(mixed $token): bool
{
    return is_string($token) && preg_match('/^[a-f0-9]{48}$/', $token) === 1;
}
