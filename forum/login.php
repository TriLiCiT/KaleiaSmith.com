<?php
/* Sign in with email and password. */
require __DIR__ . '/private/bootstrap.php';

$next = kf_safe_next($_POST['next'] ?? $_GET['next'] ?? '');
if (kf_current_user() !== null) {
    kf_redirect_to($next !== '' ? $next : kf_url(''));
}

$error = '';
$email = '';

if (kf_is_post()) {
    $email = kf_normalize_email(kf_post('email'));
    $password = (string) ($_POST['password'] ?? '');

    if (!kf_login_allowed($email)) {
        $error = 'Too many sign-in attempts. Please wait 15 minutes and try again.';
    } else {
        $user = kf_valid_email($email) ? kf_row('SELECT * FROM kf_users WHERE email = ?', [$email]) : null;
        // Always check a password, so a wrong email takes as long as a wrong password.
        $ok = password_verify($password, $user['password_hash'] ?? KF_DUMMY_HASH) && $user !== null;

        if ($ok && (int) $user['is_disabled'] === 1) {
            $error = 'This account is paused. Please contact the community admin.';
        } elseif ($ok) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                kf_q('UPDATE kf_users SET password_hash = ? WHERE id = ?', [kf_hash_password($password), $user['id']]);
            }
            kf_clear_login_failures($email);
            kf_start_session((int) $user['id']);
            kf_redirect_to($next !== '' ? $next : kf_url('', ['done' => 'signed_in']));
        } else {
            kf_record_login_failure($email);
            $error = "That email and password don't match. Please try again.";
        }
    }
}

kf_header('Sign in', ['bare' => true]);
?>
      <section class="kf-panel kf-narrow">
         <h1>Sign in</h1>
         <p class="kf-muted">This community is private. Members join with a personal invite link.</p>
<?php if ($error !== ''): ?>
         <div class="kf-error" role="alert"><p><?= e($error) ?></p></div>
<?php endif; ?>
         <form method="post" class="kf-form">
            <?= kf_csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <label>Email
               <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" autofocus>
            </label>
            <label>Password
               <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button type="submit" class="kf-btn kf-btn-primary">Sign in</button>
         </form>
         <div class="kf-help">
            <p><strong>Forgot your password?</strong> Ask the community admin for a reset link.</p>
            <p><strong>Have an invite?</strong> Open the link from your invite to create your account.</p>
            <p><strong>New here?</strong> <a href="<?= e(kf_site_url('html/community.html#join')) ?>">Learn how joining works</a>.</p>
         </div>
      </section>
<?php
kf_footer();
