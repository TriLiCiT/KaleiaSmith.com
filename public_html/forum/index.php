<?php
/* Forum home: the boards, recent conversations and newest members. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();

$boards = kf_rows(
    'SELECT b.*,
            (SELECT COUNT(*) FROM kf_topics t WHERE t.board_id = b.id) AS topic_count,
            (SELECT COALESCE(SUM(t.reply_count + 1), 0) FROM kf_topics t WHERE t.board_id = b.id) AS post_count
       FROM kf_boards b
      ORDER BY b.sort_order, b.id'
);

// The most recently active topic in each board (a handful of boards, so one small query each).
$latest = [];
foreach ($boards as $board) {
    $latest[(int) $board['id']] = kf_row(
        'SELECT t.id, t.title, t.last_post_at, u.display_name
           FROM kf_topics t
           LEFT JOIN kf_users u ON u.id = t.last_post_user_id
          WHERE t.board_id = ?
          ORDER BY t.last_post_at DESC, t.id DESC
          LIMIT 1',
        [$board['id']]
    );
}

$recent = kf_rows(
    'SELECT t.id, t.title, t.reply_count, t.last_post_at, b.name AS board_name, b.id AS board_id,
            u.id AS user_id, u.display_name
       FROM kf_topics t
       JOIN kf_boards b ON b.id = t.board_id
       LEFT JOIN kf_users u ON u.id = t.last_post_user_id
      ORDER BY t.last_post_at DESC, t.id DESC
      LIMIT 8'
);

$memberCount = (int) kf_value('SELECT COUNT(*) FROM kf_users WHERE is_disabled = 0');
$newest = kf_rows('SELECT id, display_name, relation, created_at FROM kf_users WHERE is_disabled = 0 ORDER BY id DESC LIMIT 5');

kf_header('Boards', ['user' => $user, 'active' => 'boards']);
?>
      <section class="kf-hello">
         <h1>Welcome, <?= e($user['display_name']) ?></h1>
         <p class="kf-muted">A private place to remember Kaleia, share your story, and support one another.</p>
      </section>

      <div class="kf-layout">
         <section class="kf-col-main" aria-labelledby="boards-heading">
            <h2 id="boards-heading" class="kf-section-title">Boards</h2>
<?php if (!$boards): ?>
            <div class="kf-panel kf-empty">No boards yet.<?= kf_is_admin($user) ? ' <a href="' . e(kf_url('admin-boards.php')) . '">Add one</a>.' : '' ?></div>
<?php endif; ?>
            <ul class="kf-boards">
<?php foreach ($boards as $board):
        $last = $latest[(int) $board['id']] ?? null; ?>
               <li class="kf-panel kf-board">
                  <div class="kf-board-main">
                     <h3><a href="<?= e(kf_url('board.php', ['id' => $board['id']])) ?>"><?= e($board['name']) ?></a></h3>
<?php if ($board['description'] !== ''): ?>
                     <p class="kf-muted"><?= e($board['description']) ?></p>
<?php endif; ?>
                  </div>
                  <div class="kf-board-stats">
                     <span><?= e(kf_plural((int) $board['topic_count'], 'topic')) ?></span>
                     <span><?= e(kf_plural((int) $board['post_count'], 'post')) ?></span>
                  </div>
                  <div class="kf-board-last">
<?php if ($last): ?>
                     <a href="<?= e(kf_url('topic.php', ['id' => $last['id'], 'last' => 1])) ?>"><?= e(kf_excerpt($last['title'], 48)) ?></a>
                     <span class="kf-muted"><?= $last['display_name'] !== null ? e($last['display_name']) . ', ' : '' ?><?= kf_time($last['last_post_at']) ?></span>
<?php else: ?>
                     <span class="kf-muted">No posts yet</span>
<?php endif; ?>
                  </div>
               </li>
<?php endforeach; ?>
            </ul>
         </section>

         <aside class="kf-col-side">
            <section class="kf-panel">
               <h2 class="kf-side-title">Latest conversations</h2>
<?php if (!$recent): ?>
               <p class="kf-muted">Nothing yet. Why not say hello in Welcome &amp; Introductions?</p>
<?php else: ?>
               <ul class="kf-recent">
<?php foreach ($recent as $topic): ?>
                  <li>
                     <a href="<?= e(kf_url('topic.php', ['id' => $topic['id'], 'last' => 1])) ?>"><?= e($topic['title']) ?></a>
                     <span class="kf-muted"><?= e($topic['board_name']) ?> · <?= kf_time($topic['last_post_at']) ?></span>
                  </li>
<?php endforeach; ?>
               </ul>
<?php endif; ?>
            </section>

            <section class="kf-panel">
               <h2 class="kf-side-title">Our community</h2>
               <p class="kf-muted"><?= e(kf_plural($memberCount, 'member')) ?></p>
               <ul class="kf-people">
<?php foreach ($newest as $member): ?>
                  <li><?= kf_avatar($member, 'sm') ?> <?= kf_member_link((int) $member['id'], $member['display_name']) ?></li>
<?php endforeach; ?>
               </ul>
               <p><a href="<?= e(kf_url('members.php')) ?>">See everyone →</a></p>
            </section>
         </aside>
      </div>
<?php
kf_footer();
