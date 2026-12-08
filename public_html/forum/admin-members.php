<?php
/* Admin: everyone's role, pausing accounts, and password reset links. */
require __DIR__ . '/private/bootstrap.php';

$admin = kf_require_admin();
$adminId = (int) $admin['id'];
$resetLink = null;
$error = '';

if (kf_is_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $memberId = kf_int($_POST['member'] ?? null);
    $member = $memberId !== null ? kf_row('SELECT * FROM kf_users WHERE id = ?', [$memberId]) : null;

    if ($member === null) {
        $error = 'That member could not be found.';
    } elseif ($memberId === $adminId && in_array($action, ['role', 'pause'], true)) {
        // Stops the only admin from locking themselves out.
        $error = 'You can’t change your own role or pause your own account.';
    } elseif ($action === 'role') {
        $role = (string) ($_POST['role'] ?? '');
        if (isset(KF_ROLES[$role])) {
            kf_q('UPDATE kf_users SET role = ? WHERE id = ?', [$role, $memberId]);
            kf_redirect_to(kf_url('admin-members.php', ['done' => 'saved']) . '#m' . $memberId);
        }
        $error = 'Please choose a role.';
    } elseif ($action === 'pause') {
        kf_q('UPDATE kf_users SET is_disabled = 1 WHERE id = ?', [$memberId]);
        kf_end_all_sessions($memberId); // signs them out right away
        kf_redirect_to(kf_url('admin-members.php', ['done' => 'saved']) . '#m' . $memberId);
    } elseif ($action === 'unpause') {
        kf_q('UPDATE kf_users SET is_disabled = 0 WHERE id = ?', [$memberId]);
        kf_redirect_to(kf_url('admin-members.php', ['done' => 'saved']) . '#m' . $memberId);
    } elseif ($action === 'reset') {
        $token = kf_new_token();
        // A new link replaces any older unused one.
        kf_q('UPDATE kf_password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [kf_now(), $memberId]);
        kf_q('INSERT INTO kf_password_resets (token_hash, user_id, created_by, created_at, expires_at) VALUES (?, ?, ?, ?, ?)',
            [kf_token_hash($token), $memberId, $adminId, kf_now(), kf_now(2 * 86400)]);
        $link = kf_abs_url('reset.php', ['token' => $token]);
        $resetLink = [
            'name'    => $member['display_name'],
            'link'    => $link,
            'message' => "Hi {$member['display_name']},\n\nHere is a link to choose a new password for "
                . kf_config('forum_name') . ". It works once, for the next 2 days:\n{$link}\n\n" . $admin['display_name'],
        ];
    }
}

$members = kf_rows(
    'SELECT u.*, (SELECT COUNT(*) FROM kf_posts p WHERE p.user_id = u.id) AS post_count
       FROM kf_users u ORDER BY u.is_disabled, u.display_name'
);

kf_header('Admin: members', ['user' => $admin, 'active' => 'admin']);
?>
      <section class="kf-titlebar">
         <div>
            <h1>Admin</h1>
            <p class="kf-muted">Moderators can pin, lock, edit and remove any post. Admins can also manage invites, members and boards.</p>
         </div>
      </section>
      <?= kf_admin_tabs('members') ?>

<?php if ($error !== ''): ?>
      <div class="kf-error" role="alert"><p><?= e($error) ?></p></div>
<?php endif; ?>
<?php if ($resetLink !== null): ?>
      <?= kf_link_box('Password reset link for ' . $resetLink['name'], $resetLink['link'], $resetLink['message']) ?>
<?php endif; ?>

      <div class="kf-panel kf-table-wrap">
         <table class="kf-table">
            <thead>
               <tr><th>Member</th><th>Joined</th><th>Role</th><th>Account</th></tr>
            </thead>
            <tbody>
<?php foreach ($members as $member):
        $isSelf = (int) $member['id'] === $adminId;
        $paused = (int) $member['is_disabled'] === 1;
?>
               <tr id="m<?= (int) $member['id'] ?>"<?= $paused ? ' class="is-paused"' : '' ?>>
                  <td>
                     <?= kf_member_link((int) $member['id'], $member['display_name']) ?>
                     <br><span class="kf-muted kf-small"><?= e($member['email']) ?></span>
<?php if ($member['relation'] !== ''): ?>
                     <br><span class="kf-muted kf-small"><?= e($member['relation']) ?></span>
<?php endif; ?>
                  </td>
                  <td>
                     <?= kf_time($member['created_at'], true) ?>
                     <br><span class="kf-muted kf-small"><?= e(kf_plural((int) $member['post_count'], 'post')) ?><?= $member['last_seen_at'] !== null ? ' · seen ' . kf_time($member['last_seen_at'], true) : '' ?></span>
                  </td>
                  <td>
<?php if ($isSelf): ?>
                     <?= e(KF_ROLES[$member['role']] ?? $member['role']) ?> <span class="kf-muted kf-small">(you)</span>
<?php else: ?>
                     <form method="post" class="kf-inline kf-role-form">
                        <?= kf_csrf_field() ?>
                        <input type="hidden" name="member" value="<?= (int) $member['id'] ?>">
                        <input type="hidden" name="action" value="role">
                        <label class="kf-sr" for="role-<?= (int) $member['id'] ?>">Role for <?= e($member['display_name']) ?></label>
                        <select name="role" id="role-<?= (int) $member['id'] ?>">
<?php foreach (KF_ROLES as $value => $roleLabel): ?>
                           <option value="<?= e($value) ?>"<?= $value === $member['role'] ? ' selected' : '' ?>><?= e($roleLabel) ?></option>
<?php endforeach; ?>
                        </select>
                        <button type="submit" class="kf-btn kf-btn-sm">Save</button>
                     </form>
<?php endif; ?>
                  </td>
                  <td>
                     <form method="post" class="kf-inline">
                        <?= kf_csrf_field() ?>
                        <input type="hidden" name="member" value="<?= (int) $member['id'] ?>">
                        <button type="submit" name="action" value="reset" class="kf-linkbtn">Reset link</button>
<?php if (!$isSelf && !$paused): ?>
                        · <button type="submit" name="action" value="pause" class="kf-linkbtn kf-danger" data-confirm="Pause <?= e($member['display_name']) ?>'s account? They will be signed out and can't sign in until you unpause it. Their posts stay.">Pause</button>
<?php elseif ($paused): ?>
                        <span class="kf-status kf-status-off">Paused</span>
                        <button type="submit" name="action" value="unpause" class="kf-linkbtn">Unpause</button>
<?php endif; ?>
                     </form>
                  </td>
               </tr>
<?php endforeach; ?>
            </tbody>
         </table>
      </div>
<?php
kf_footer();
