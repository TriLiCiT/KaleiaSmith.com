<?php
/* My account: profile, email alerts, email, password and signed-in devices. */
require __DIR__ . '/private/bootstrap.php';

const KF_BIO_MAX = 2000;

$user = kf_require_login();
$userId = (int) $user['id'];
$errors = ['profile' => [], 'alerts' => [], 'email' => [], 'password' => []];
$form = (string) ($_POST['form'] ?? '');

$name = $user['display_name'];
$relation = $user['relation'];
$bio = (string) ($user['bio'] ?? '');
$email = $user['email'];

if (kf_is_post()) {
    if ($form === 'profile') {
        $name = kf_post('display_name');
        $relation = kf_post('relation');
        $bio = kf_post('bio');
        if ($problem = kf_display_name_problem($name, $userId)) {
            $errors['profile'][] = $problem;
        }
        if (kf_len($relation) > 120) {
            $errors['profile'][] = 'Please keep "how you know Kaleia\'s family" under 120 characters.';
        }
        if (kf_len($bio) > KF_BIO_MAX) {
            $errors['profile'][] = 'Please keep "about me" under ' . number_format(KF_BIO_MAX) . ' characters.';
        }
        if (!$errors['profile']) {
            kf_q('UPDATE kf_users SET display_name = ?, relation = ?, bio = ? WHERE id = ?',
                [$name, $relation, $bio !== '' ? $bio : null, $userId]);
            kf_redirect('account.php', ['done' => 'saved']);
        }
    }

    // Changing email or password needs the current password, in case someone else is at an unlocked computer.
    if ($form === 'email' || $form === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        if (!kf_login_allowed($user['email'])) {
            $errors[$form][] = 'Too many wrong passwords. Please wait 15 minutes and try again.';
        } elseif (!password_verify($current, $user['password_hash'])) {
            kf_record_login_failure($user['email']);
            $errors[$form][] = 'Your current password isn’t right.';
        }
    }

    if ($form === 'email' && !$errors['email']) {
        $email = kf_normalize_email(kf_post('email'));
        if (!kf_valid_email($email)) {
            $errors['email'][] = 'Please enter a valid email address.';
        } elseif (kf_value('SELECT id FROM kf_users WHERE email = ? AND id <> ?', [$email, $userId]) !== null) {
            $errors['email'][] = 'Another account already uses that email.';
        } else {
            kf_q('UPDATE kf_users SET email = ? WHERE id = ?', [$email, $userId]);
            kf_redirect('account.php', ['done' => 'saved']);
        }
    }

    if ($form === 'password' && !$errors['password']) {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if ($problem = kf_password_problem($password, $confirm)) {
            $errors['password'][] = $problem;
        } else {
            kf_q('UPDATE kf_users SET password_hash = ? WHERE id = ?', [kf_hash_password($password), $userId]);
            kf_end_all_sessions($userId, $user['session_hash']); // other devices must sign in with the new password
            kf_redirect('account.php', ['done' => 'password']);
        }
    }

    if ($form === 'alerts') {
        $sets = [];
        foreach (KF_ALERT_KINDS as $kind => [$column]) {
            $sets[] = $column . ' = ' . (isset($_POST[$column]) ? '1' : '0');
        }
        kf_q('UPDATE kf_users SET ' . implode(', ', $sets) . ' WHERE id = ?', [$userId]);
        kf_redirect('account.php', ['done' => 'alerts']);
    }

    // Admins can check that the community's mailbox works.
    if ($form === 'test_email' && $user['role'] === 'admin') {
        if (!kf_mail_enabled()) {
            $errors['alerts'][] = 'The community\'s mailbox isn\'t in the settings file yet, so no email can be sent.';
        } else {
            $headline = 'This is a test email from ' . kf_forum_name() . '.';
            $why = 'If you can read this, alert emails are working.';
            try {
                kf_mail_send_now($user['email'], 'Test email from ' . kf_forum_name(), $headline . "\n\n" . $why . "\n",
                    kf_mail_html($headline, $why, 'Open the community', kf_abs_link(kf_url('')), 'Sent from My account.'));
                kf_redirect('account.php', ['done' => 'test_sent']);
            } catch (KfMailError $e) {
                $errors['alerts'][] = 'The test email could not be sent. The mail server said: ' . $e->getMessage();
            }
        }
    }

    if ($form === 'others_out') {
        kf_end_all_sessions($userId, $user['session_hash']);
        kf_redirect('account.php', ['done' => 'others_out']);
    }
}

$sessions = kf_rows('SELECT token_hash, created_at, last_seen_at, user_agent FROM kf_sessions WHERE user_id = ? AND expires_at > ? ORDER BY last_seen_at DESC',
    [$userId, kf_now()]);

/** "Chrome on Windows" from a browser's user-agent text, good enough to recognise your own devices. */
function kf_device_name(string $agent): string
{
    $browser = match (true) {
        str_contains($agent, 'Edg/')    => 'Edge',
        str_contains($agent, 'OPR/')    => 'Opera',
        str_contains($agent, 'Firefox') => 'Firefox',
        str_contains($agent, 'Chrome')  => 'Chrome',
        str_contains($agent, 'Safari')  => 'Safari',
        default                         => 'A browser',
    };
    $system = match (true) {
        str_contains($agent, 'iPhone')    => 'iPhone',
        str_contains($agent, 'iPad')      => 'iPad',
        str_contains($agent, 'Android')   => 'Android',
        str_contains($agent, 'Windows')   => 'Windows',
        str_contains($agent, 'Macintosh') => 'Mac',
        str_contains($agent, 'Linux')     => 'Linux',
        default                           => 'an unknown device',
    };
    return $browser . ' on ' . $system;
}

kf_header('My account', ['user' => $user, 'active' => 'account']);
?>
      <section class="kf-titlebar">
         <div>
            <h1>My account</h1>
            <p class="kf-muted">This is how others in the community see you. <a href="<?= e(kf_url('member.php', ['id' => $userId])) ?>">View my profile</a></p>
         </div>
      </section>

      <div class="kf-layout kf-layout-even">
         <section class="kf-panel">
            <h2 class="kf-side-title">Profile</h2>
            <?= kf_errors($errors['profile']) ?>
            <form method="post" class="kf-form">
               <?= kf_csrf_field() ?>
               <input type="hidden" name="form" value="profile">
               <label>Name
                  <input type="text" name="display_name" value="<?= e($name) ?>" required minlength="2" maxlength="60">
               </label>
               <label>How you know Kaleia's family <span class="kf-optional">(optional)</span>
                  <input type="text" name="relation" value="<?= e($relation) ?>" maxlength="120" placeholder="For example: Kaleia's aunt, a friend from church, a fellow parent">
               </label>
               <label>About me <span class="kf-optional">(optional)</span>
                  <textarea name="bio" rows="6" maxlength="<?= KF_BIO_MAX ?>" placeholder="A few words about you and your family, if you'd like to share."><?= e($bio) ?></textarea>
               </label>
               <button type="submit" class="kf-btn kf-btn-primary">Save profile</button>
            </form>
         </section>

         <div class="kf-stack">
            <section class="kf-panel" id="alerts">
               <h2 class="kf-side-title">Email alerts</h2>
<?php if (!kf_mail_enabled()): ?>
               <p class="kf-muted kf-small">Alert emails start once the community's mailbox is set up. You can choose what you'd like now.</p>
<?php else: ?>
               <p class="kf-muted kf-small">Sent to <?= e($user['email']) ?>. Every email also has a link to turn that kind off.</p>
<?php endif; ?>
               <?= kf_errors($errors['alerts']) ?>
               <form method="post" class="kf-form">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="form" value="alerts">
                  <fieldset class="kf-checks">
                     <legend class="kf-sr">Email me about</legend>
<?php foreach (KF_ALERT_KINDS as $kind => [$column, $label]): ?>
                     <label class="kf-check"><input type="checkbox" name="<?= e($column) ?>" value="1"<?= (int) ($user[$column] ?? 1) === 1 ? ' checked' : '' ?>> <?= e($label) ?></label>
<?php endforeach; ?>
                  </fieldset>
                  <p class="kf-hint">You follow topics you start or reply to. After one email about a topic, the next waits until you've opened it.</p>
                  <button type="submit" class="kf-btn">Save email choices</button>
               </form>
<?php if ($user['role'] === 'admin'): ?>
               <form method="post" class="kf-test-email">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="form" value="test_email">
                  <button type="submit" class="kf-btn kf-btn-sm">Send me a test email</button>
               </form>
<?php endif; ?>
            </section>

            <section class="kf-panel">
               <h2 class="kf-side-title">Email</h2>
               <p class="kf-muted kf-small">You sign in with this. Only the community admin can see it.</p>
               <?= kf_errors($errors['email']) ?>
               <form method="post" class="kf-form">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="form" value="email">
                  <label>Email
                     <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email">
                  </label>
                  <label>Current password
                     <input type="password" name="current_password" required autocomplete="current-password">
                  </label>
                  <button type="submit" class="kf-btn">Change email</button>
               </form>
            </section>

            <section class="kf-panel">
               <h2 class="kf-side-title">Password</h2>
               <?= kf_errors($errors['password']) ?>
               <form method="post" class="kf-form">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="form" value="password">
                  <label>Current password
                     <input type="password" name="current_password" required autocomplete="current-password">
                  </label>
                  <label>New password (at least <?= KF_PASSWORD_MIN ?> characters)
                     <input type="password" name="password" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
                  </label>
                  <label>New password again
                     <input type="password" name="password_confirm" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
                  </label>
                  <button type="submit" class="kf-btn">Change password</button>
               </form>
            </section>

            <section class="kf-panel">
               <h2 class="kf-side-title">Where you're signed in</h2>
               <ul class="kf-recent">
<?php foreach ($sessions as $session): ?>
                  <li>
                     <span><?= e(kf_device_name($session['user_agent'])) ?><?= $session['token_hash'] === $user['session_hash'] ? ' <span class="kf-tag">This device</span>' : '' ?></span>
                     <span class="kf-muted">Last active <?= kf_time($session['last_seen_at']) ?></span>
                  </li>
<?php endforeach; ?>
               </ul>
<?php if (count($sessions) > 1): ?>
               <form method="post">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="form" value="others_out">
                  <button type="submit" class="kf-btn kf-btn-sm">Sign out everywhere else</button>
               </form>
<?php endif; ?>
            </section>
         </div>
      </div>
<?php
kf_footer();
