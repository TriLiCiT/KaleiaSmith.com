<?php
/* One member's profile, with their latest topics and replies. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();
$memberId = kf_get_int('id');
$member = $memberId !== null ? kf_row('SELECT * FROM kf_users WHERE id = ?', [$memberId]) : null;
// Paused accounts are hidden from members, but the admin can still look them up.
if ($member === null || ((int) $member['is_disabled'] === 1 && !kf_is_admin($user))) {
    kf_error_page(404, 'Member not found', 'This person may no longer be part of the community.');
}

$postCount = (int) kf_value('SELECT COUNT(*) FROM kf_posts WHERE user_id = ?', [$memberId]);
$topics = kf_rows(
    'SELECT t.id, t.title, t.created_at, t.reply_count, b.name AS board_name
       FROM kf_topics t JOIN kf_boards b ON b.id = t.board_id
      WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 5', [$memberId]
);
$replies = kf_rows(
    'SELECT p.id, p.body, p.created_at, t.id AS topic_id, t.title
       FROM kf_posts p JOIN kf_topics t ON t.id = p.topic_id
      WHERE p.user_id = ? AND p.id <> (SELECT MIN(p2.id) FROM kf_posts p2 WHERE p2.topic_id = p.topic_id)
      ORDER BY p.id DESC LIMIT 5', [$memberId]
);
$isMe = (int) $member['id'] === (int) $user['id'];

kf_header($member['display_name'], ['user' => $user, 'active' => $isMe ? 'account' : 'members']);
?>
      <section class="kf-panel kf-profile">
         <?= kf_avatar($member, 'xl') ?>
         <div class="kf-profile-main">
            <h1><?= e($member['display_name']) ?><?= kf_role_badge($member['role']) ?></h1>
<?php if ($member['relation'] !== ''): ?>
            <p class="kf-relation"><?= e($member['relation']) ?></p>
<?php endif; ?>
            <p class="kf-muted">Joined <?= kf_time($member['created_at'], true) ?> · <?= e(kf_plural($postCount, 'post')) ?>
<?php if ($member['last_seen_at'] !== null): ?>
               · Last visit <?= kf_time($member['last_seen_at'], true) ?>
<?php endif; ?>
            </p>
<?php if (!empty($member['bio'])): ?>
            <div class="kf-text kf-bio"><?= kf_format_body($member['bio']) ?></div>
<?php elseif ($isMe): ?>
            <p class="kf-muted">You haven't written anything about yourself yet. <a href="<?= e(kf_url('account.php')) ?>">Add a few words</a> so others can get to know you.</p>
<?php endif; ?>
<?php if ($isMe): ?>
            <p><a class="kf-btn kf-btn-sm" href="<?= e(kf_url('account.php')) ?>">Edit my profile</a></p>
<?php elseif (kf_is_admin($user)): ?>
            <p class="kf-admin-note">
               Admin only: <?= e($member['email']) ?><?= (int) $member['is_disabled'] === 1 ? ' · paused' : '' ?>
               · <a href="<?= e(kf_url('admin-members.php')) ?>#m<?= (int) $member['id'] ?>">Manage</a>
            </p>
<?php endif; ?>
         </div>
      </section>

      <div class="kf-layout kf-layout-even">
         <section class="kf-panel">
            <h2 class="kf-side-title">Topics started</h2>
<?php if (!$topics): ?>
            <p class="kf-muted">None yet.</p>
<?php else: ?>
            <ul class="kf-recent">
<?php foreach ($topics as $topic): ?>
               <li>
                  <a href="<?= e(kf_url('topic.php', ['id' => $topic['id']])) ?>"><?= e($topic['title']) ?></a>
                  <span class="kf-muted"><?= e($topic['board_name']) ?> · <?= kf_time($topic['created_at']) ?></span>
               </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
         </section>
         <section class="kf-panel">
            <h2 class="kf-side-title">Latest replies</h2>
<?php if (!$replies): ?>
            <p class="kf-muted">None yet.</p>
<?php else: ?>
            <ul class="kf-recent">
<?php foreach ($replies as $reply): ?>
               <li>
                  <a href="<?= e(kf_post_url((int) $reply['topic_id'], (int) $reply['id'])) ?>"><?= e($reply['title']) ?></a>
                  <span class="kf-muted">“<?= e(kf_excerpt($reply['body'], 90)) ?>” · <?= kf_time($reply['created_at']) ?></span>
               </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
         </section>
      </div>
<?php
kf_footer();
