<?php
/*
 * Small helpers used everywhere: config, database, links, redirects and form input.
 */
declare(strict_types=1);

/**
 * Finds and loads the config file. Looks in these places, first match wins:
 *   1. The path in the KF_CONFIG environment variable (handy for local testing)
 *   2. kaleia-forum-config.php one folder ABOVE public_html (best: never reachable from the web)
 *   3. forum/private/config.php (blocked from the web by private/.htaccess)
 */
function kf_load_config(): ?array
{
    $candidates = [];
    $env = getenv('KF_CONFIG');
    if (is_string($env) && $env !== '') {
        $candidates[] = $env;
    }
    $candidates[] = dirname(KF_ROOT, 2) . '/kaleia-forum-config.php';
    $candidates[] = KF_PRIVATE . '/config.php';

    foreach ($candidates as $path) {
        if (is_file($path)) {
            $config = require $path;
            if (!is_array($config)) {
                throw new RuntimeException('Forum config file did not return an array: ' . $path);
            }
            return array_replace_recursive(kf_default_config(), $config);
        }
    }
    return null;
}

function kf_default_config(): array
{
    return [
        'db' => [
            'host' => 'localhost',
            'port' => 3306,
            'name' => '',
            'user' => '',
            'pass' => '',
        ],
        'setup_key'     => '',
        'site_url'      => 'https://kaleiasmith.com',
        'base_path'     => '/forum',
        'forum_name'    => "Kaleia's Community",
        'timezone'      => 'America/Chicago', // only for the time shown before the page's script swaps in the visitor's own time
        'cookie_secure' => true,              // set false only when testing on plain http://localhost
        // The mailbox that sends alert emails. Alerts stay off until from and smtp_pass are filled in.
        'mail' => [
            'from'      => '',
            'from_name' => '',
            'smtp_host' => 'smtp.titan.email',
            'smtp_port' => 465,
            'smtp_user' => '',
            'smtp_pass' => '',
        ],
    ];
}

/**
 * The community's name, shown in page titles, the header and invite messages.
 * Settings files written before December 2026 still say "Kaleia's Community Forum": that old name shows as the new one.
 */
function kf_forum_name(): string
{
    $name = trim((string) kf_config('forum_name', "Kaleia's Community"));
    return ($name === '' || $name === "Kaleia's Community Forum") ? "Kaleia's Community" : $name;
}

function kf_config(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['kf_config'] ?? null;
    if ($config === null) {
        return $default;
    }
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function kf_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = kf_config('db');
    $host = (string) ($db['host'] ?? 'localhost');
    $dsn = 'mysql:host=' . $host . ';port=' . (int) ($db['port'] ?? 3306) . ';dbname=' . $db['name'] . ';charset=utf8mb4';
    if (!empty($db['socket'])) {
        $dsn = 'mysql:unix_socket=' . $db['socket'] . ';dbname=' . $db['name'] . ';charset=utf8mb4';
    }
    $pdo = new PDO($dsn, (string) $db['user'], (string) $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

/** Runs a prepared query and returns the statement. */
function kf_q(string $sql, array $params = []): PDOStatement
{
    $stmt = kf_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function kf_row(string $sql, array $params = []): ?array
{
    $row = kf_q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function kf_rows(string $sql, array $params = []): array
{
    return kf_q($sql, $params)->fetchAll();
}

function kf_value(string $sql, array $params = []): mixed
{
    $value = kf_q($sql, $params)->fetchColumn();
    return $value === false ? null : $value;
}

/** Current time in UTC, in the format the database stores. */
function kf_now(int $plusSeconds = 0): string
{
    return gmdate('Y-m-d H:i:s', time() + $plusSeconds);
}

// ---------- Links ----------

/** A link inside the forum, e.g. kf_url('topic.php', ['id' => 4]) => /forum/topic.php?id=4 */
function kf_url(string $path = '', array $query = []): string
{
    $base = rtrim((string) kf_config('base_path', '/forum'), '/');
    $url = $base . '/' . ltrim($path, '/');
    if ($query) {
        $url .= '?' . http_build_query($query);
    }
    return $url;
}

/** A full link with https://domain, for invite and reset links that get sent to people. */
function kf_abs_url(string $path = '', array $query = []): string
{
    $site = rtrim((string) kf_config('site_url', ''), '/');
    if ($site === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $site = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $site . kf_url($path, $query);
}

/** A link straight to one post, on whichever page of its topic it sits. */
function kf_post_url(int $topicId, int $postId, array $query = []): string
{
    $position = (int) kf_value('SELECT COUNT(*) FROM kf_posts WHERE topic_id = ? AND id <= ?', [$topicId, $postId]);
    $page = max(1, (int) ceil($position / KF_POSTS_PER_PAGE));
    return kf_url('topic.php', ['id' => $topicId, 'page' => $page] + $query) . '#p' . $postId;
}

/** Main-site pages live one level up, e.g. /html/photos.html */
function kf_site_url(string $path): string
{
    return '/' . ltrim($path, '/');
}

function kf_redirect(string $path, array $query = []): never
{
    kf_redirect_to(kf_url($path, $query));
}

function kf_redirect_to(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Only allows "next" links that stay inside the forum (stops open-redirect tricks). */
function kf_safe_next(mixed $next): string
{
    if (!is_string($next) || $next === '') {
        return '';
    }
    $base = rtrim((string) kf_config('base_path', '/forum'), '/') . '/';
    if (!str_starts_with($next, $base)) {
        return '';
    }
    if (str_contains($next, '//') || str_contains($next, '\\') || preg_match('/[\x00-\x1F\x7F]/', $next)) {
        return '';
    }
    return $next;
}

// ---------- Form input ----------

function kf_is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** A trimmed text field from the submitted form ('' when missing). Line endings become \n. */
function kf_post(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    // Drop invisible control characters other than newlines and tabs.
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return trim($value);
}

/** A whole number from the query string or form, or null. */
function kf_int(mixed $value): ?int
{
    if (is_int($value)) {
        return $value;
    }
    if (is_string($value) && preg_match('/^\d{1,10}$/', $value)) {
        return (int) $value;
    }
    return null;
}

function kf_get_int(string $key): ?int
{
    return kf_int($_GET[$key] ?? null);
}

function kf_len(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}

function kf_normalize_email(string $email): string
{
    return mb_strtolower(trim($email), 'UTF-8');
}

function kf_valid_email(string $email): bool
{
    return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Page number from ?page=, at least 1. */
function kf_page(): int
{
    $page = kf_get_int('page');
    return ($page !== null && $page > 0) ? $page : 1;
}

/** Clears out expired sign-ins and old failed sign-in records. */
function kf_cleanup(): void
{
    try {
        kf_q('DELETE FROM kf_sessions WHERE expires_at < ?', [kf_now()]);
        kf_q('DELETE FROM kf_login_attempts WHERE created_at < ?', [kf_now(-86400)]);
        kf_mail_cleanup();
    } catch (Throwable $e) {
        error_log('[kaleia-forum] cleanup failed: ' . $e->getMessage());
    }
}
