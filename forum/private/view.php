<?php
/*
 * Page layout: the shared top and bottom of every forum page, plus small display helpers.
 */
declare(strict_types=1);

const KF_ASSET_VERSION = '6';

/** The sky video behind every page lives in the Cloudflare R2 videos bucket, like the site's other videos. */
const KF_SKY_VIDEO = 'https://pub-65ac96ef926b4c809280bb5995bf0456.r2.dev/sky.mp4';

/** The main site's stylesheet and script version (css/home.css, js/site.js). */
const KF_SITE_ASSET_VERSION = '5';

/** Short messages shown after an action, picked by ?done=... in the address. */
const KF_NOTICES = [
    'welcome'    => 'Welcome to the community. We are so glad you are here. 💜',
    'setup'      => 'The community is ready. Next, create invites for the people you would like to join.',
    'signed_in'  => 'You are signed in.',
    'signed_out' => 'You have been signed out.',
    'topic'      => 'Your topic was posted.',
    'reply'      => 'Your reply was posted.',
    'edited'     => 'Your changes were saved.',
    'removed'    => 'The post was removed.',
    'topic_gone' => 'The topic was removed.',
    'saved'      => 'Saved.',
    'password'   => 'Your password was changed.',
    'others_out' => 'You were signed out on all your other devices.',
    'reset'      => 'Your new password is set and you are signed in.',
    'followed'   => 'You are following this topic. You will get an email when someone replies.',
    'unfollowed' => 'You stopped following this topic.',
    'alerts'     => 'Your alert choices were saved.',
    'test_sent'  => 'A test email is on its way to you. If it isn’t there in a few minutes, check your spam folder.',
];

/**
 * Prints the top of a page.
 * $opts: 'active' => which forum menu item to highlight (boards, members, account, admin)
 *        'crumbs' => [['Label', '/forum/link'], ['Current page', null]]
 *        'bare'   => true for sign-in pages (no forum menu)
 *        'user'   => the signed-in member, when the page already has it
 *        'brand'  => false to leave out the community name bar (the sign-in page has its own big title)
 *        'notice' => false when the page shows kf_notice() itself, in its own spot
 *        'body'   => an extra class for <body>, for pages with their own layout
 */
function kf_header(string $title, array $opts = []): void
{
    kf_csrf_token(); // make sure the form cookie is set before any output
    $bare = !empty($opts['bare']);
    $user = $opts['user'] ?? ($bare ? null : kf_current_user_safe());
    $active = $opts['active'] ?? '';
    $showBrand = ($opts['brand'] ?? true) !== false;
    $bodyClass = trim('kf-body ' . (string) ($opts['body'] ?? ''));
    $forumName = kf_forum_name();
    $v = KF_ASSET_VERSION;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <meta name="robots" content="noindex, nofollow" />
   <meta name="theme-color" content="#070b1d" />
   <title><?= e($title) ?> | <?= e($forumName) ?></title>
   <link rel="manifest" href="<?= e(kf_url('manifest.json')) ?>" />
   <link rel="icon" type="image/png" sizes="192x192" href="<?= e(kf_url('assets/app-icon-192.png')) ?>" />
   <link rel="apple-touch-icon" href="<?= e(kf_url('assets/apple-touch-icon.png')) ?>" />
   <meta name="apple-mobile-web-app-title" content="Kaleia" />
   <meta name="mobile-web-app-capable" content="yes" />
   <link rel="preload" href="<?= e(kf_site_url('fonts/fraunces.woff2')) ?>" as="font" type="font/woff2" crossorigin />
   <link rel="preload" href="<?= e(kf_site_url('fonts/nunito-sans.woff2')) ?>" as="font" type="font/woff2" crossorigin />
   <link rel="stylesheet" href="<?= e(kf_site_url('css/home.css?v=' . KF_SITE_ASSET_VERSION)) ?>" />
   <link rel="stylesheet" href="<?= e(kf_url('assets/forum.css', ['v' => $v])) ?>" />
   <script src="<?= e(kf_site_url('js/site.js?v=' . KF_SITE_ASSET_VERSION)) ?>"></script>
</head>
<body class="<?= e($bodyClass) ?>">
<?php kf_site_header(); ?>

   <div class="kf">
<?php if ($showBrand || $user !== null): ?>
      <header class="kf-top">
         <a class="kf-brand" href="<?= e(kf_url('')) ?>">
            <span class="kf-brand-kicker">Private &amp; invite only</span>
            <span class="kf-brand-name"><?= e($forumName) ?></span>
         </a>
<?php if ($user !== null): ?>
         <nav class="kf-menu" aria-label="Community">
            <a href="<?= e(kf_url('')) ?>"<?= $active === 'boards' ? ' class="active" aria-current="page"' : '' ?>>Boards</a>
            <a href="<?= e(kf_url('members.php')) ?>"<?= $active === 'members' ? ' class="active" aria-current="page"' : '' ?>>Members</a>
<?php if (kf_is_admin($user)): ?>
            <a href="<?= e(kf_url('admin-invites.php')) ?>"<?= $active === 'admin' ? ' class="active" aria-current="page"' : '' ?>>Admin</a>
<?php endif; ?>
            <a href="<?= e(kf_url('account.php')) ?>" class="kf-menu-me<?= $active === 'account' ? ' active' : '' ?>"<?= $active === 'account' ? ' aria-current="page"' : '' ?>>
               <?= kf_avatar($user, 'sm') ?><span><?= e($user['display_name']) ?></span>
            </a>
            <form method="post" action="<?= e(kf_url('logout.php')) ?>" class="kf-inline">
               <?= kf_csrf_field() ?>
               <button type="submit" class="kf-linkbtn">Sign out</button>
            </form>
         </nav>
<?php endif; ?>
      </header>
<?php endif; ?>

      <main id="main" class="kf-main">
<?php
    if (!empty($opts['crumbs'])) {
        echo kf_breadcrumbs($opts['crumbs']);
    }
    if (($opts['notice'] ?? true) !== false) {
        echo kf_notice();
    }
}

/** The short message picked by ?done=... in the address (see KF_NOTICES), or nothing. */
function kf_notice(): string
{
    $done = $_GET['done'] ?? '';
    if (is_string($done) && isset(KF_NOTICES[$done])) {
        return '<p class="kf-notice" role="status">' . e(KF_NOTICES[$done]) . "</p>\n";
    }
    return '';
}

function kf_footer(): void
{
    $v = KF_ASSET_VERSION;
    ?>
      </main>
   </div>

<?php kf_site_footer(); ?>

   <script src="<?= e(kf_url('assets/forum.js', ['v' => $v])) ?>"></script>
</body>
</html>
<?php
}

/** A line icon from the site's icon set (img/icons.svg). */
function kf_icon(string $name, string $class = 'icon'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true"><use href="' . e(kf_site_url('img/icons.svg') . '?v=' . KF_SITE_ASSET_VERSION . '#' . $name) . '"/></svg>';
}

/** The sky and the site header: the same as every page of kaleiasmith.com (see html/landing.html). */
function kf_site_header(): void
{
    $links = [
        'html/about.html'      => "Kaleia's Story",
        'html/photos.html'     => 'Photos',
        'forum/videos.php'     => 'Videos',
        'html/seizures.html'   => 'Seizure Knowledge',
        'html/community.html'  => 'Community',
        'html/kaleia-bot.html' => 'Kaleia Bot',
    ];
    ?>
   <a class="skip-link" href="#main">Skip to the content</a>

   <!-- THE SKY, FIXED BEHIND THE WHOLE PAGE -->
   <div class="page-bg" aria-hidden="true">
      <video autoplay loop muted playsinline poster="<?= e(kf_site_url('img/sky-poster.jpg')) ?>">
         <source src="<?= e(KF_SKY_VIDEO) ?>" type="video/mp4" />
      </video>
   </div>
   <div class="page-bg-overlay" aria-hidden="true"></div>

   <!-- SITE HEADER (same links as the rest of the site) -->
   <header class="site-header">
      <div class="wrap header-bar">
         <a class="brand" href="<?= e(kf_site_url('html/landing.html')) ?>"><?= kf_icon('sparkle') ?>Kaleia Alyssa Smith</a>
         <nav class="site-nav" id="site-nav" aria-label="Site">
            <ul>
<?php foreach ($links as $path => $label): ?>
               <li><a href="<?= e(kf_site_url($path)) ?>"<?= $path === 'html/community.html' ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
<?php endforeach; ?>
            </ul>
         </nav>
         <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <?= kf_icon('menu', 'icon icon-menu') ?><?= kf_icon('close', 'icon icon-close') ?><span class="label">Menu</span>
         </button>
      </div>
   </header>
<?php
}

/** The site footer: the same as every page of kaleiasmith.com. */
function kf_site_footer(): void
{
    $u = fn(string $path): string => e(kf_site_url($path));
    ?>
   <footer class="site-footer">
      <div class="wrap">
         <div class="footer-grid">
            <div class="footer-brand">
               <a class="brand" href="<?= $u('html/landing.html') ?>"><?= kf_icon('sparkle') ?>Kaleia Alyssa Smith</a>
               <p>Spreading knowledge, faith, and support to families.</p>
            </div>
            <nav class="footer-col" aria-label="Remember Kaleia">
               <h2>Remember</h2>
               <ul>
                  <li><a href="<?= $u('html/about.html') ?>">Kaleia's Story</a></li>
                  <li><a href="<?= $u('html/photos.html') ?>">Photos</a></li>
                  <li><a href="<?= e(kf_url('videos.php')) ?>">Videos</a></li>
               </ul>
            </nav>
            <nav class="footer-col" aria-label="Learn and connect">
               <h2>Learn &amp; connect</h2>
               <ul>
                  <li><a href="<?= $u('html/seizures.html') ?>">Seizure Knowledge</a></li>
                  <li><a href="<?= $u('html/community.html') ?>">Community</a></li>
                  <li><a href="<?= e(kf_url('')) ?>">Community sign in</a></li>
               </ul>
            </nav>
            <nav class="footer-col" aria-label="More">
               <h2>More</h2>
               <ul>
                  <li><a href="<?= $u('html/landing.html') ?>">Home</a></li>
                  <li><a href="<?= $u('html/kaleia-bot.html') ?>">Kaleia Bot</a></li>
               </ul>
            </nav>
         </div>
         <p class="footer-base"><?= kf_icon('heart') ?>A private, invite-only space in loving memory of Kaleia Alyssa Smith</p>
      </div>
   </footer>
<?php
}

/** Shows a friendly full page for errors (not found, not allowed, server problems) and stops. */
function kf_error_page(int $status, string $title, string $message): never
{
    if (!headers_sent()) {
        http_response_code($status);
    }
    $configured = ($GLOBALS['kf_config'] ?? null) !== null;
    if ($configured) {
        kf_header($title, ['user' => kf_current_user_safe()]);
    } else {
        // No config yet: keep it simple, with no database or cookies involved.
        kf_bare_header($title);
    }
    ?>
      <section class="kf-panel kf-narrow kf-center">
         <h1><?= e($title) ?></h1>
         <p class="kf-muted"><?= e($message) ?></p>
         <p><a class="kf-btn" href="<?= e($configured ? kf_url('') : '/') ?>">Go to the community home</a></p>
      </section>
<?php
    if ($configured) {
        kf_footer();
    } else {
        echo "</main></div></body></html>\n";
    }
    exit;
}

/** A minimal page top used before the forum is configured. */
function kf_bare_header(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <meta name="robots" content="noindex, nofollow" />
   <title><?= e($title) ?></title>
   <link rel="stylesheet" href="/css/home.css?v=<?= KF_SITE_ASSET_VERSION ?>" />
   <link rel="stylesheet" href="assets/forum.css?v=<?= KF_ASSET_VERSION ?>" />
</head>
<body class="kf-body">
   <div class="page-bg-overlay"></div>
   <div class="kf"><main class="kf-main">
<?php
}

function kf_breadcrumbs(array $crumbs): string
{
    $html = '<nav class="kf-crumbs" aria-label="Breadcrumb"><ol>';
    $html .= '<li><a href="' . e(kf_url('')) . '">Boards</a></li>';
    foreach ($crumbs as [$label, $link]) {
        $html .= $link === null
            ? '<li aria-current="page">' . e($label) . '</li>'
            : '<li><a href="' . e($link) . '">' . e($label) . '</a></li>';
    }
    return $html . "</ol></nav>\n";
}

/** A round badge with a member's initials, in a colour that stays the same for them. */
function kf_avatar(array $user, string $size = ''): string
{
    $hue = ((int) ($user['id'] ?? $user['user_id'] ?? 0) * 47 + 280) % 360;
    $name = (string) ($user['display_name'] ?? '?');
    $class = 'kf-avatar kf-hue-' . intdiv($hue, 30) . ($size !== '' ? ' kf-avatar-' . $size : '');
    return '<span class="' . $class . '" aria-hidden="true">' . e(kf_initials($name)) . '</span>';
}

/** A link to a member's profile. */
function kf_member_link(int $id, string $name): string
{
    return '<a class="kf-member" href="' . e(kf_url('member.php', ['id' => $id])) . '">' . e($name) . '</a>';
}

/**
 * A date and time. The server writes it in the forum's home time zone; forum.js then
 * rewrites it in each visitor's own time zone.
 */
function kf_time(?string $utc, bool $dateOnly = false): string
{
    if ($utc === null || $utc === '') {
        return '';
    }
    $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    $local = $dt->setTimezone(new DateTimeZone((string) kf_config('timezone', 'UTC')));
    $text = $dateOnly ? $local->format('M j, Y') : $local->format('M j, Y, g:i A');
    return '<time datetime="' . e($dt->format('Y-m-d\TH:i:s\Z')) . '" data-local="' . ($dateOnly ? 'date' : 'datetime') . '">'
        . e($text) . '</time>';
}

/** Page links: « 1 2 3 » */
function kf_pagination(int $page, int $pages, string $path, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="kf-pages" aria-label="Pages">';
    for ($i = 1; $i <= $pages; $i++) {
        // Show the first, last and the pages near the current one.
        if ($i !== 1 && $i !== $pages && abs($i - $page) > 2) {
            if ($i === 2 || $i === $pages - 1) {
                $html .= '<span class="kf-gap">…</span>';
            }
            continue;
        }
        $url = kf_url($path, $query + ['page' => $i]);
        $html .= $i === $page
            ? '<span class="kf-page current" aria-current="page">' . $i . '</span>'
            : '<a class="kf-page" href="' . e($url) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

/** A red message box listing what to fix in a form. */
function kf_errors(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $html = '<div class="kf-error" role="alert"><ul>';
    foreach ($errors as $error) {
        $html .= '<li>' . e($error) . '</li>';
    }
    return $html . '</ul></div>';
}

function kf_role_badge(string $role): string
{
    if ($role === 'member') {
        return '';
    }
    return ' <span class="kf-badge kf-badge-' . e($role) . '">' . e(KF_ROLES[$role] ?? $role) . '</span>';
}

/** The tabs across the top of the admin pages. */
function kf_admin_tabs(string $active): string
{
    $tabs = [
        'invites' => ['Invites', 'admin-invites.php'],
        'members' => ['Members', 'admin-members.php'],
        'boards'  => ['Boards', 'admin-boards.php'],
    ];
    $html = '<nav class="kf-tabs" aria-label="Admin">';
    foreach ($tabs as $key => [$label, $path]) {
        $html .= $key === $active
            ? '<a class="kf-tab active" aria-current="page" href="' . e(kf_url($path)) . '">' . e($label) . '</a>'
            : '<a class="kf-tab" href="' . e(kf_url($path)) . '">' . e($label) . '</a>';
    }
    return $html . '</nav>';
}

/** A link shown once (invite or reset), with a copy button and a message ready to paste. */
function kf_link_box(string $heading, string $link, string $message): string
{
    $id = 'kf-link-' . bin2hex(random_bytes(4));
    return '<div class="kf-linkbox" role="status">'
        . '<h2>' . e($heading) . '</h2>'
        . '<p class="kf-muted kf-small">Copy it now: for safety it is only shown this once.</p>'
        . '<div class="kf-copyrow"><input type="text" readonly id="' . $id . '" value="' . e($link) . '">'
        . '<button type="button" class="kf-btn kf-btn-primary kf-btn-sm" data-copy="#' . $id . '">Copy link</button></div>'
        . '<details><summary>A message you can send with it</summary>'
        . '<textarea readonly rows="6" id="' . $id . '-msg">' . e($message) . '</textarea>'
        . '<button type="button" class="kf-btn kf-btn-sm" data-copy="#' . $id . '-msg">Copy message</button></details>'
        . '</div>';
}
