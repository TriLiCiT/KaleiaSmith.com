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

// The sign-in landing page: kaleiasmith.com/login comes here (see the .htaccess at the top of the site).
kf_header('Sign in', ['bare' => true, 'brand' => false, 'notice' => false, 'body' => 'kf-login-page']);
$photo = fn(string $name): string => e(kf_site_url('photos/thumbs/' . $name));
?>
      <section class="kf-login" aria-labelledby="login-title">
         <div class="kf-login-intro">
            <p class="kicker"><?= kf_icon('lock') ?>Private &amp; invite only</p>
            <h1 id="login-title" class="kf-login-title"><span>Welcome to</span> <?= e(kf_forum_name()) ?></h1>
            <p class="lead">A small, safe place for family, friends and families like ours to remember Kaleia, share our stories and lift each other up.</p>
         </div>

         <div class="kf-login-card">
            <h2>Sign in</h2>
            <p class="kf-muted">Welcome back. Use the email and password you chose when you joined.</p>
<?= kf_notice() ?>
<?php if (str_starts_with($next, kf_url('videos.php'))): ?>
            <p class="kf-notice" role="status">Kaleia's videos are for community members. Sign in to watch them.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
            <div class="kf-error" role="alert"><p><?= e($error) ?></p></div>
<?php endif; ?>
            <form method="post" class="kf-form kf-login-form">
               <?= kf_csrf_field() ?>
               <input type="hidden" name="next" value="<?= e($next) ?>">
               <label>Email
                  <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" autofocus>
               </label>
               <div class="kf-field">
                  <label for="kf-password">Password</label>
                  <div class="kf-password">
                     <input type="password" id="kf-password" name="password" required autocomplete="current-password">
                     <button type="button" class="kf-reveal" data-reveal="#kf-password" aria-controls="kf-password" aria-pressed="false" hidden>Show</button>
                  </div>
               </div>
               <button type="submit" class="kf-btn kf-btn-primary kf-btn-block"><?= kf_icon('log-in') ?>Sign in</button>
            </form>
            <div class="kf-login-help">
               <details>
                  <summary>Forgot your password?</summary>
                  <p>Ask the community admin for a reset link. It works once and lasts two days.</p>
               </details>
               <details>
                  <summary>Have an invite?</summary>
                  <p>Open the link from your invite to create your account. There's no public sign-up: every member joins with a personal invite.</p>
               </details>
            </div>
            <p class="kf-login-new">New here? <a href="<?= e(kf_site_url('html/community.html#join')) ?>">Learn how joining works</a></p>
         </div>

         <div class="kf-login-more">
            <div class="kf-login-prints" aria-hidden="true">
               <img src="<?= $photo('kaleia_sleeping_2.jpg') ?>" alt="" width="720" height="960" decoding="async">
               <img src="<?= $photo('kaleia_has_awakened_4.jpg') ?>" alt="" width="720" height="960" decoding="async">
               <img src="<?= $photo('kaleia_stretch_2.jpg') ?>" alt="" width="960" height="720" decoding="async">
            </div>
            <ul class="kf-login-points">
               <li><span class="icon-badge"><?= kf_icon('heart') ?></span><div><strong>Remember Kaleia</strong><span>Share memories, stories and messages for her.</span></div></li>
               <li><span class="icon-badge"><?= kf_icon('users') ?></span><div><strong>Lift each other up</strong><span>Support from family, friends and families who understand.</span></div></li>
               <li><span class="icon-badge"><?= kf_icon('chat') ?></span><div><strong>Stay close</strong><span>Get an email or a phone alert when someone replies.</span></div></li>
            </ul>
            <a class="kf-login-back" href="<?= e(kf_site_url('html/landing.html')) ?>"><?= kf_icon('arrow-left') ?>Back to Kaleia's memorial</a>
         </div>
      </section>
<?php
kf_footer();
