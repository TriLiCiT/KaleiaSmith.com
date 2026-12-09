<?php
/* Choose a new password with a reset link from the admin: /forum/reset.php?token=... */
require __DIR__ . '/private/bootstrap.php';

$token = $_POST['token'] ?? $_GET['token'] ?? '';

$reset = kf_valid_token_format($token)
    ? kf_row('SELECT r.*, u.display_name, u.is_disabled FROM kf_password_resets r JOIN kf_users u ON u.id = r.user_id
               WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ?', [kf_token_hash($token), kf_now()])
    : null;

if ($reset === null || (int) $reset['is_disabled'] === 1) {
    kf_error_page(404, 'This reset link has expired',
        'Reset links work once and only for 2 days. Please ask the community admin for a new one.');
}

$errors = [];
if (kf_is_post()) {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    if ($problem = kf_password_problem($password, $confirm)) {
        $errors[] = $problem;
    } else {
        $used = kf_q('UPDATE kf_password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL', [kf_now(), $reset['id']])->rowCount() === 1;
        if (!$used) {
            kf_error_page(410, 'This reset link has expired', 'Please ask the community admin for a new one.');
        }
        $userId = (int) $reset['user_id'];
        kf_q('UPDATE kf_users SET password_hash = ? WHERE id = ?', [kf_hash_password($password), $userId]);
        kf_end_session();                 // whoever was signed in on this browser
        kf_end_all_sessions($userId);     // and the member, everywhere
        kf_start_session($userId);
        kf_redirect('', ['done' => 'reset']);
    }
}

kf_header('Choose a new password', ['bare' => true]);
?>
      <section class="kf-panel kf-narrow">
         <h1>Choose a new password</h1>
         <p class="kf-muted">For <?= e($reset['display_name']) ?>.</p>
         <?= kf_errors($errors) ?>
         <form method="post" class="kf-form">
            <?= kf_csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label>New password (at least <?= KF_PASSWORD_MIN ?> characters)
               <input type="password" name="password" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password" autofocus>
            </label>
            <label>New password again
               <input type="password" name="password_confirm" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
            </label>
            <button type="submit" class="kf-btn kf-btn-primary">Save my new password</button>
         </form>
      </section>
<?php
kf_footer();
