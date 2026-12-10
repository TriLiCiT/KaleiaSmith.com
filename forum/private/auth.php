<?php
/*
 * Sign-in: who is visiting, starting and ending sign-ins, roles and passwords.
 *
 * A sign-in is a random secret kept in the "kf_session" cookie. The database stores
 * only its SHA-256 hash, so a copy of the database can't be used to sign in as anyone.
 */
declare(strict_types=1);

const KF_SESSION_COOKIE = 'kf_session';
const KF_SESSION_DAYS = 30;          // stay signed in this long after the last visit
const KF_PASSWORD_MIN = 8;

const KF_ROLES = [
    'member'    => 'Member',
    'moderator' => 'Moderator',
    'admin'     => 'Admin',
];

/** The signed-in member for this request, or null. */
function kf_current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $token = $_COOKIE[KF_SESSION_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $hash = kf_token_hash($token);
    $row = kf_row(
        'SELECT u.*, s.token_hash AS session_hash, s.last_seen_at AS session_seen_at
           FROM kf_sessions s JOIN kf_users u ON u.id = s.user_id
          WHERE s.token_hash = ? AND s.expires_at > ?',
        [$hash, kf_now()]
    );
    if ($row === null || (int) $row['is_disabled'] === 1) {
        kf_forget_session_cookie();
        return null;
    }

    // Slide the 30 days forward, at most every 5 minutes so we don't write on every click.
    if (strtotime($row['session_seen_at'] . ' UTC') < time() - 300) {
        kf_q('UPDATE kf_sessions SET last_seen_at = ?, expires_at = ? WHERE token_hash = ?',
            [kf_now(), kf_now(KF_SESSION_DAYS * 86400), $hash]);
        kf_q('UPDATE kf_users SET last_seen_at = ? WHERE id = ?', [kf_now(), $row['id']]);
        setcookie(KF_SESSION_COOKIE, $token, kf_cookie_options(time() + KF_SESSION_DAYS * 86400));
    }

    $user = $row;
    return $user;
}

/** Like kf_current_user(), but never throws (used on error pages). */
function kf_current_user_safe(): ?array
{
    try {
        return $GLOBALS['kf_config'] === null ? null : kf_current_user();
    } catch (Throwable $e) {
        return null;
    }
}

/** Sends visitors who aren't signed in to the sign-in page, then back here afterwards. */
function kf_require_login(): array
{
    $user = kf_current_user();
    if ($user === null) {
        $next = kf_safe_next($_SERVER['REQUEST_URI'] ?? '');
        kf_redirect('login.php', $next !== '' ? ['next' => $next] : []);
    }
    return $user;
}

function kf_require_admin(): array
{
    $user = kf_require_login();
    if (!kf_is_admin($user)) {
        kf_error_page(403, 'Admins only', 'This page is only for the community admin.');
    }
    return $user;
}

function kf_is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

/** Moderators and admins can pin, lock, edit and remove any post. */
function kf_is_mod(?array $user): bool
{
    return $user !== null && in_array($user['role'], ['moderator', 'admin'], true);
}

function kf_start_session(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    kf_q('INSERT INTO kf_sessions (token_hash, user_id, created_at, last_seen_at, expires_at, ip, user_agent)
          VALUES (?, ?, ?, ?, ?, ?, ?)', [
        kf_token_hash($token), $userId, kf_now(), kf_now(), kf_now(KF_SESSION_DAYS * 86400),
        kf_client_ip(), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255, 'UTF-8'),
    ]);
    kf_q('UPDATE kf_users SET last_seen_at = ? WHERE id = ?', [kf_now(), $userId]);
    setcookie(KF_SESSION_COOKIE, $token, kf_cookie_options(time() + KF_SESSION_DAYS * 86400));
}

function kf_end_session(): void
{
    $token = $_COOKIE[KF_SESSION_COOKIE] ?? '';
    if (is_string($token) && $token !== '') {
        kf_q('DELETE FROM kf_sessions WHERE token_hash = ?', [kf_token_hash($token)]);
    }
    kf_forget_session_cookie();
}

/** Signs a member out on every device, except (optionally) the one they're using now. */
function kf_end_all_sessions(int $userId, ?string $keepHash = null): void
{
    if ($keepHash !== null) {
        kf_q('DELETE FROM kf_sessions WHERE user_id = ? AND token_hash <> ?', [$userId, $keepHash]);
    } else {
        kf_q('DELETE FROM kf_sessions WHERE user_id = ?', [$userId]);
    }
}

function kf_forget_session_cookie(): void
{
    if (!headers_sent()) {
        setcookie(KF_SESSION_COOKIE, '', kf_cookie_options(time() - 3600));
    }
    unset($_COOKIE[KF_SESSION_COOKIE]);
}

/** Returns an error message, or null when the password is fine. */
function kf_password_problem(string $password, string $confirm): ?string
{
    if (kf_len($password) < KF_PASSWORD_MIN) {
        return 'Please choose a password with at least ' . KF_PASSWORD_MIN . ' characters.';
    }
    if (strlen($password) > 200) {
        return 'That password is too long. Please keep it under 200 characters.';
    }
    if (!hash_equals($password, $confirm)) {
        return "The two passwords don't match.";
    }
    return null;
}

function kf_hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/** Returns an error message, or null when the display name is fine. */
function kf_display_name_problem(string $name, ?int $ignoreUserId = null): ?string
{
    $length = kf_len($name);
    if ($length < 2 || $length > 60) {
        return 'Please use a name between 2 and 60 characters.';
    }
    $taken = kf_value('SELECT id FROM kf_users WHERE display_name = ? AND id <> ?', [$name, $ignoreUserId ?? 0]);
    if ($taken !== null) {
        return 'Someone in the community already uses that name. Try adding a last initial.';
    }
    return null;
}
