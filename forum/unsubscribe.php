<?php
/*
 * Turns off one kind of alert email from the link at the bottom of the email. No sign-in needed:
 * the link is signed with the community's secret, so it only works for the member it was sent to.
 * Opening the link only asks; pressing the button (or a mail app's own "Unsubscribe") turns it off.
 */
define('KF_SIGNED_LINK_PAGE', true);
require __DIR__ . '/private/bootstrap.php';

$userId = kf_int($_GET['u'] ?? null);
$kind = (string) ($_GET['what'] ?? '');
$token = (string) ($_GET['t'] ?? '');

$member = null;
if ($userId !== null && isset(KF_ALERT_KINDS[$kind]) && hash_equals(kf_unsubscribe_token($userId, $kind), $token)) {
    $member = kf_row('SELECT id, display_name, email FROM kf_users WHERE id = ?', [$userId]);
}
if ($member === null) {
    kf_error_page(404, 'This link doesn’t work', 'It may be incomplete. You can change your email choices in My account after you sign in.');
}

[$column, , $what] = KF_ALERT_KINDS[$kind];

if (kf_is_post()) {
    kf_q('UPDATE kf_users SET ' . $column . ' = 0 WHERE id = ?', [$userId]);
    // A mail app's one-click unsubscribe only needs to hear that it worked.
    if (($_POST['List-Unsubscribe'] ?? '') === 'One-Click') {
        http_response_code(200);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Unsubscribed.\n";
        exit;
    }
    kf_header('Emails turned off', ['bare' => true]);
?>
      <section class="kf-panel kf-narrow">
         <h1>Done</h1>
         <p>You won't get <?= e($what) ?> from <?= e(kf_forum_name()) ?> anymore.</p>
         <p class="kf-muted">Changed your mind? You can turn them back on in <a href="<?= e(kf_url('account.php')) ?>#alerts">My account</a>.</p>
      </section>
<?php
    kf_footer();
    exit;
}

kf_header('Turn off ' . $what, ['bare' => true]);
?>
      <section class="kf-panel kf-narrow">
         <h1>Turn off <?= e($what) ?>?</h1>
         <p>This stops <?= e($what) ?> to <?= e($member['email']) ?>. Other emails from the community stay as they are.</p>
         <form method="post" class="kf-form">
            <button type="submit" class="kf-btn kf-btn-primary">Turn off <?= e($what) ?></button>
         </form>
      </section>
<?php
kf_footer();
