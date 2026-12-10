<?php
/* Join the forum with an invite link: /forum/join.php?token=... */
require __DIR__ . '/private/bootstrap.php';

$token = $_POST['token'] ?? $_GET['token'] ?? '';

function kf_find_invite(mixed $token): ?array
{
    if (!kf_valid_token_format($token)) {
        return null;
    }
    return kf_row('SELECT * FROM kf_invites WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > ? AND use_count < max_uses',
        [kf_token_hash($token), kf_now()]);
}

if (($signedIn = kf_current_user()) !== null) {
    kf_header('You are already a member', ['user' => $signedIn]);
    ?>
      <section class="kf-panel kf-narrow kf-center">
         <h1>You're already signed in</h1>
         <p class="kf-muted">You're signed in as <?= e($signedIn['display_name']) ?>. To use this invite for someone else, sign out first or send them the link.</p>
         <p><a class="kf-btn kf-btn-primary" href="<?= e(kf_url('')) ?>">Go to the community</a></p>
      </section>
<?php
    kf_footer();
    exit;
}

$invite = kf_find_invite($token);

if ($invite === null) {
    kf_error_page(404, 'This invite link has expired',
        'The link may be old, already used, or copied only in part. Please ask the person who invited you for a new link.');
}

$errors = [];
$name = '';
$email = (string) ($invite['email'] ?? '');
$relation = '';

if (kf_is_post()) {
    $name = kf_post('display_name');
    $email = kf_normalize_email(kf_post('email'));
    $relation = kf_post('relation');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (!kf_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (kf_value('SELECT id FROM kf_users WHERE email = ?', [$email]) !== null) {
        $errors[] = 'That email already has an account. Sign in instead, or use a different email.';
    }
    if ($problem = kf_display_name_problem($name)) {
        $errors[] = $problem;
    }
    if (kf_len($relation) > 120) {
        $errors[] = 'Please keep "how you know Kaleia\'s family" under 120 characters.';
    }
    if ($problem = kf_password_problem($password, $confirm)) {
        $errors[] = $problem;
    }

    if (!$errors) {
        $db = kf_db();
        $db->beginTransaction();
        // Claim one use of the invite. If two people use the last spot at once, only one gets it.
        $claimed = kf_q('UPDATE kf_invites SET use_count = use_count + 1
                          WHERE id = ? AND revoked_at IS NULL AND expires_at > ? AND use_count < max_uses',
            [$invite['id'], kf_now()])->rowCount() === 1;
        if (!$claimed) {
            $db->rollBack();
            kf_error_page(410, 'This invite link has expired', 'Please ask the person who invited you for a new link.');
        }
        try {
            kf_q('INSERT INTO kf_users (email, display_name, password_hash, role, relation, invite_id, created_at)
                  VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$email, $name, kf_hash_password($password), 'member', $relation, $invite['id'], kf_now()]);
            $userId = (int) $db->lastInsertId();
            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            if ($e->getCode() !== '23000') { // 23000 = that email or name was just taken
                throw $e;
            }
            $errors[] = 'That email or name was just taken. Please try a different one.';
        }
        if (!$errors) {
            kf_notify_member($userId, $name, $relation);
            kf_start_session($userId);
            kf_redirect('account.php', ['done' => 'welcome']);
        }
    }
}

kf_header('Join the community', ['bare' => true]);
?>
      <section class="kf-panel kf-narrow">
         <span class="kf-kicker">You're invited</span>
         <h1>Join Kaleia's community</h1>
         <p class="kf-muted">This is a small, private place for family, friends and families like ours to share memories and support each other. Only people with an invite can see it.</p>
         <?= kf_errors($errors) ?>
         <form method="post" class="kf-form">
            <?= kf_csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label>Your name, as others will see it
               <input type="text" name="display_name" value="<?= e($name) ?>" required minlength="2" maxlength="60" autocomplete="name">
            </label>
            <label>How you know Kaleia's family <span class="kf-optional">(optional)</span>
               <input type="text" name="relation" value="<?= e($relation) ?>" maxlength="120" placeholder="For example: Kaleia's aunt, a friend from church, a fellow parent">
            </label>
            <label>Your email (you'll sign in with this; only the admin sees it)
               <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email">
            </label>
            <label>Choose a password (at least <?= KF_PASSWORD_MIN ?> characters)
               <input type="password" name="password" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
            </label>
            <label>Password again
               <input type="password" name="password_confirm" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
            </label>
            <button type="submit" class="kf-btn kf-btn-primary">Create my account</button>
         </form>
         <p class="kf-help">Already a member? <a href="<?= e(kf_url('login.php')) ?>">Sign in</a>.</p>
      </section>
<?php
kf_footer();
