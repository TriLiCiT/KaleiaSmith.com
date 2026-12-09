<?php
/* Sign out. Only by form post (so a link on another site can't sign anyone out). */
require __DIR__ . '/private/bootstrap.php';

if (kf_is_post()) {
    kf_end_session();
    kf_redirect('login.php', ['done' => 'signed_out']);
}

$user = kf_require_login();
kf_header('Sign out', ['user' => $user]);
?>
      <section class="kf-panel kf-narrow kf-center">
         <h1>Sign out?</h1>
         <form method="post">
            <?= kf_csrf_field() ?>
            <button type="submit" class="kf-btn kf-btn-primary">Sign out</button>
         </form>
      </section>
<?php
kf_footer();
