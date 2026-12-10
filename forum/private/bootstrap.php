<?php
/*
 * Kaleia's Community Forum: shared start-up code.
 * Every page in /forum/ begins with:  require __DIR__ . '/private/bootstrap.php';
 *
 * The private/ folder is blocked from the web by its own .htaccess, and none of
 * these files print anything if they are opened directly.
 */
declare(strict_types=1);

define('KF_VERSION', '1.0.0');
define('KF_SCHEMA_VERSION', 3);
define('KF_ROOT', dirname(__DIR__));   // .../public_html/forum
define('KF_PRIVATE', __DIR__);         // .../public_html/forum/private

// Limits shared by several pages.
const KF_POSTS_PER_PAGE = 25;
const KF_TITLE_MAX = 150;
const KF_BODY_MAX = 20000;

// A real bcrypt hash of a throwaway password. Checked when an email isn't found,
// so a wrong email takes as long as a wrong password and doesn't give itself away.
const KF_DUMMY_HASH = '$2y$10$eXrYnS16DoqNbRAPmOg03OS4XsfreKkqFhd1LF.xGhIdgInwV5Oxa';

require KF_PRIVATE . '/helpers.php';
require KF_PRIVATE . '/security.php';
require KF_PRIVATE . '/auth.php';
require KF_PRIVATE . '/format.php';
require KF_PRIVATE . '/view.php';
require KF_PRIVATE . '/mailer.php';
require KF_PRIVATE . '/notify.php';
require KF_PRIVATE . '/webpush.php';
require KF_PRIVATE . '/upgrade.php';

// ---------- Errors: log them, show a calm page instead of PHP output ----------
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('[kaleia-forum] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    kf_error_page(500, 'Something went wrong', 'Sorry, the community hit a problem loading this page. Please try again in a moment.');
});

kf_send_security_headers();

// ---------- Config ----------
$GLOBALS['kf_config'] = kf_load_config();

if ($GLOBALS['kf_config'] === null) {
    // setup.php explains how to add the config file; every other page just says "not ready yet".
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'setup.php') {
        kf_error_page(503, 'The community is almost ready', 'The community is still being set up. Please check back soon.');
    }
} else {
    date_default_timezone_set('UTC'); // everything is stored in UTC; pages show local times
    // Every form post must carry this browser's CSRF token. The unsubscribe page checks its own signed link instead,
    // because mail apps press "unsubscribe" for the member without a form.
    if (!defined('KF_SIGNED_LINK_PAGE')) {
        kf_verify_csrf_on_post();
    }
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'setup.php') {
        // After an update, add any new tables or columns (once).
        kf_upgrade_schema();
        // Emails still waiting (say the mail server was busy earlier) go out after this page.
        try {
            kf_mail_check_waiting();
        } catch (PDOException $e) {
            error_log('[kaleia-forum] mail queue check failed: ' . $e->getMessage());
        }
        // Housekeeping now and then: expired sign-ins, old failed-attempt records, old emails.
        if (random_int(1, 100) === 1) {
            kf_cleanup();
        }
    }
}
