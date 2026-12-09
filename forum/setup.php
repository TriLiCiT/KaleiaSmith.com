<?php
/*
 * One-time setup: creates the forum's tables, the starting boards and the first admin account.
 * It asks for the setup_key from the config file, and stops working once an admin exists.
 */
require __DIR__ . '/private/bootstrap.php';

// ---------- No config file yet: explain what to do ----------
if ($GLOBALS['kf_config'] === null) {
    http_response_code(503);
    kf_bare_header('Community setup');
    ?>
      <section class="kf-panel kf-narrow">
         <h1>Community setup</h1>
         <p>The community needs its settings file before it can start.</p>
         <ol class="kf-steps">
            <li>Create a MySQL database in hPanel (Websites → Databases).</li>
            <li>Copy <code>forum/private/config.sample.php</code>, fill in the database details and a setup key.</li>
            <li>Save it as <code>kaleia-forum-config.php</code> in the folder above <code>public_html</code>, or as <code>forum/private/config.php</code>.</li>
            <li>Reload this page.</li>
         </ol>
      </section>
   </main></div></body></html>
<?php
    exit;
}

$db = kf_db();

function kf_setup_done(): bool
{
    try {
        return (int) kf_value("SELECT COUNT(*) FROM kf_users WHERE role = 'admin'") > 0;
    } catch (PDOException $e) {
        return false; // tables don't exist yet
    }
}

function kf_install_schema(PDO $db): void
{
    $sql = file_get_contents(KF_PRIVATE . '/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', (string) $sql);
    foreach (preg_split('/;\s*(\n|$)/', (string) $sql) as $statement) {
        if (trim($statement) !== '') {
            $db->exec($statement);
        }
    }
    kf_q('REPLACE INTO kf_meta (name, value) VALUES (?, ?)', ['schema_version', (string) KF_SCHEMA_VERSION]);

    if ((int) kf_value('SELECT COUNT(*) FROM kf_boards') === 0) {
        $boards = [
            ['Welcome & Introductions', 'Say hello and share a little about yourself and your family.'],
            ['Remembering Kaleia', 'Memories, stories and messages for Kaleia.'],
            ['Support & Encouragement', 'A gentle place to share what you are going through and to lift each other up.'],
            ['Infant Seizures: Experiences & Questions', 'Share experiences, questions and helpful resources. This is not medical advice; please always talk with your doctor.'],
            ['General Chat', 'Anything else on your mind.'],
        ];
        foreach ($boards as $i => [$name, $description]) {
            kf_q('INSERT INTO kf_boards (name, description, sort_order, created_at) VALUES (?, ?, ?, ?)',
                [$name, $description, ($i + 1) * 10, kf_now()]);
        }
    }
}

if (kf_setup_done()) {
    kf_error_page(404, 'Setup is complete', 'The community is already set up. Sign in to continue.');
}

$errors = [];
$name = '';
$email = '';
$configuredKey = (string) kf_config('setup_key', '');
$keyMissing = strlen($configuredKey) < 16 || str_starts_with($configuredKey, 'replace with');

if (kf_is_post() && !$keyMissing) {
    $name = kf_post('display_name');
    $email = kf_normalize_email(kf_post('email'));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    $key = (string) ($_POST['setup_key'] ?? '');

    kf_install_schema($db); // safe to run more than once

    if (!kf_login_allowed('setup')) {
        $errors[] = 'Too many tries. Please wait 15 minutes and try again.';
    } elseif (!hash_equals($configuredKey, $key)) {
        kf_record_login_failure('setup');
        $errors[] = "That setup key doesn't match the one in the config file.";
    } else {
        if (!kf_valid_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($problem = kf_display_name_problem($name)) {
            $errors[] = $problem;
        }
        if ($problem = kf_password_problem($password, $confirm)) {
            $errors[] = $problem;
        }
    }

    if (!$errors) {
        kf_q('INSERT INTO kf_users (email, display_name, password_hash, role, relation, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$email, $name, kf_hash_password($password), 'admin', '', kf_now()]);
        $userId = (int) $db->lastInsertId();
        kf_clear_login_failures('setup');
        kf_start_session($userId);
        kf_redirect('admin-invites.php', ['done' => 'setup']);
    }
}

kf_header('Community setup', ['bare' => true]);
?>
      <section class="kf-panel kf-narrow">
         <h1>Set up the community</h1>
<?php if ($keyMissing): ?>
         <div class="kf-error" role="alert">
            <p>Add a <code>setup_key</code> of at least 16 characters to the settings file, then reload this page.</p>
         </div>
<?php else: ?>
         <p class="kf-muted">This creates the community's tables, five starting boards, and your admin account. It only works once.</p>
         <?= kf_errors($errors) ?>
         <form method="post" class="kf-form" autocomplete="off">
            <?= kf_csrf_field() ?>
            <label>Setup key (from the config file)
               <input type="password" name="setup_key" required autocomplete="off">
            </label>
            <label>Your name, as members will see it
               <input type="text" name="display_name" value="<?= e($name) ?>" required maxlength="60" autocomplete="name">
            </label>
            <label>Your email (you sign in with this)
               <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email">
            </label>
            <label>Password (at least <?= KF_PASSWORD_MIN ?> characters)
               <input type="password" name="password" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
            </label>
            <label>Password again
               <input type="password" name="password_confirm" required minlength="<?= KF_PASSWORD_MIN ?>" autocomplete="new-password">
            </label>
            <button type="submit" class="kf-btn kf-btn-primary">Create the community</button>
         </form>
<?php endif; ?>
      </section>
<?php
kf_footer();
