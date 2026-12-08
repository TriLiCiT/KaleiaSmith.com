<?php
/* Admin: create invite links, see who used them, and cancel ones that are no longer needed. */
require __DIR__ . '/private/bootstrap.php';

$admin = kf_require_admin();
$errors = [];
$created = null; // the new link, shown once
$label = '';
$email = '';
$uses = 1;
$days = 14;

if (kf_is_post()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $label = kf_post('label');
        $email = kf_normalize_email(kf_post('email'));
        $uses = kf_int($_POST['uses'] ?? null) ?? 1;
        $days = kf_int($_POST['days'] ?? null) ?? 14;

        if (kf_len($label) < 1 || kf_len($label) > 120) {
            $errors[] = 'Please say who the invite is for (up to 120 characters), so you can recognise it later.';
        }
        if ($email !== '' && !kf_valid_email($email)) {
            $errors[] = 'That email address doesn’t look right. You can also leave it empty.';
        }
        if ($uses < 1 || $uses > 50) {
            $errors[] = 'An invite can be used by 1 to 50 people.';
        }
        if (!in_array($days, [3, 7, 14, 30], true)) {
            $days = 14;
        }

        if (!$errors) {
            $token = kf_new_token();
            kf_q('INSERT INTO kf_invites (token_hash, label, email, max_uses, created_by, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [kf_token_hash($token), $label, $email !== '' ? $email : null, $uses, $admin['id'], kf_now(), kf_now($days * 86400)]);
            $link = kf_abs_url('join.php', ['token' => $token]);
            $forumName = (string) kf_config('forum_name');
            $created = [
                'link'    => $link,
                'message' => "Hi,\n\nYou're invited to join {$forumName}, a small private place to remember Kaleia and support one another."
                    . "\n\nUse this personal link to create your account (it works for {$days} days):\n{$link}\n\nWith love,\n" . $admin['display_name'],
                'label'   => $label,
            ];
            $label = $email = '';
            $uses = 1;
            $days = 14;
        }
    }

    if ($action === 'revoke') {
        $inviteId = kf_int($_POST['invite'] ?? null);
        if ($inviteId !== null) {
            kf_q('UPDATE kf_invites SET revoked_at = ? WHERE id = ? AND revoked_at IS NULL', [kf_now(), $inviteId]);
        }
        kf_redirect('admin-invites.php', ['done' => 'saved']);
    }
}

$now = kf_now();
$invites = kf_rows(
    'SELECT i.*, c.display_name AS creator_name
       FROM kf_invites i LEFT JOIN kf_users c ON c.id = i.created_by
      ORDER BY i.id DESC LIMIT 200'
);
$joined = [];
foreach (kf_rows('SELECT id, display_name, invite_id FROM kf_users WHERE invite_id IS NOT NULL') as $member) {
    $joined[(int) $member['invite_id']][] = $member;
}

kf_header('Admin: invites', ['user' => $admin, 'active' => 'admin']);
?>
      <section class="kf-titlebar">
         <div>
            <h1>Admin</h1>
            <p class="kf-muted">Only people with an invite link can join. Each link is personal and stops working when it is used up or expires.</p>
         </div>
      </section>
      <?= kf_admin_tabs('invites') ?>

<?php if ($created !== null): ?>
      <?= kf_link_box('Invite for ' . $created['label'] . ' is ready', $created['link'], $created['message']) ?>
<?php endif; ?>

      <div class="kf-layout">
         <section class="kf-col-main">
            <h2 class="kf-section-title">Invites</h2>
<?php if (!$invites): ?>
            <div class="kf-panel kf-empty">No invites yet. Create the first one with the form.</div>
<?php else: ?>
            <div class="kf-panel kf-table-wrap">
               <table class="kf-table">
                  <thead>
                     <tr><th>For</th><th>Used</th><th>Status</th><th>Joined with it</th><th></th></tr>
                  </thead>
                  <tbody>
<?php foreach ($invites as $invite):
        $status = match (true) {
            $invite['revoked_at'] !== null                         => ['Cancelled', 'off'],
            (int) $invite['use_count'] >= (int) $invite['max_uses'] => ['Used', 'done'],
            $invite['expires_at'] <= $now                          => ['Expired', 'off'],
            default                                                => ['Active', 'on'],
        };
        $people = $joined[(int) $invite['id']] ?? [];
?>
                     <tr>
                        <td>
                           <strong><?= e($invite['label']) ?></strong>
<?php if ($invite['email'] !== null): ?>
                           <br><span class="kf-muted kf-small"><?= e($invite['email']) ?></span>
<?php endif; ?>
                           <br><span class="kf-muted kf-small">Made <?= kf_time($invite['created_at'], true) ?><?= $invite['creator_name'] !== null ? ' by ' . e($invite['creator_name']) : '' ?></span>
                        </td>
                        <td><?= (int) $invite['use_count'] ?> of <?= (int) $invite['max_uses'] ?></td>
                        <td>
                           <span class="kf-status kf-status-<?= $status[1] ?>"><?= e($status[0]) ?></span>
<?php if ($status[1] === 'on'): ?>
                           <br><span class="kf-muted kf-small">until <?= kf_time($invite['expires_at'], true) ?></span>
<?php endif; ?>
                        </td>
                        <td>
<?php foreach ($people as $person): ?>
                           <?= kf_member_link((int) $person['id'], $person['display_name']) ?><br>
<?php endforeach; ?>
                        </td>
                        <td>
<?php if ($status[1] === 'on'): ?>
                           <form method="post" class="kf-inline">
                              <?= kf_csrf_field() ?>
                              <input type="hidden" name="invite" value="<?= (int) $invite['id'] ?>">
                              <button type="submit" name="action" value="revoke" class="kf-linkbtn kf-danger" data-confirm="Cancel this invite? The link will stop working.">Cancel</button>
                           </form>
<?php endif; ?>
                        </td>
                     </tr>
<?php endforeach; ?>
                  </tbody>
               </table>
            </div>
<?php endif; ?>
         </section>

         <aside class="kf-col-side">
            <section class="kf-panel">
               <h2 class="kf-side-title">Create an invite</h2>
               <?= kf_errors($errors) ?>
               <form method="post" class="kf-form">
                  <?= kf_csrf_field() ?>
                  <input type="hidden" name="action" value="create">
                  <label>Who is it for?
                     <input type="text" name="label" value="<?= e($label) ?>" required maxlength="120" placeholder="For example: Aunt Maria">
                  </label>
                  <label>Their email <span class="kf-optional">(optional, fills in the sign-up form)</span>
                     <input type="email" name="email" value="<?= e($email) ?>" maxlength="190">
                  </label>
                  <label>How many people can use it?
                     <input type="number" name="uses" value="<?= (int) $uses ?>" min="1" max="50" required>
                  </label>
                  <label>Works for
                     <select name="days">
<?php foreach ([3, 7, 14, 30] as $option): ?>
                        <option value="<?= $option ?>"<?= $option === $days ? ' selected' : '' ?>><?= $option ?> days</option>
<?php endforeach; ?>
                     </select>
                  </label>
                  <button type="submit" class="kf-btn kf-btn-primary">Create invite link</button>
               </form>
               <p class="kf-hint">You send the link yourself, by text, email or message. For a family group, one link can be used by several people.</p>
            </section>
         </aside>
      </div>
<?php
kf_footer();
