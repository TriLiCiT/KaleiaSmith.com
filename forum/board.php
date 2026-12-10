<?php
/* One board: its topics, pinned ones first, then the most recently active. */
require __DIR__ . '/private/bootstrap.php';

const KF_TOPICS_PER_PAGE = 30;

$user = kf_require_login();
$boardId = kf_get_int('id');
$board = $boardId !== null ? kf_row('SELECT * FROM kf_boards WHERE id = ?', [$boardId]) : null;
if ($board === null) {
    kf_error_page(404, 'Board not found', 'That board may have been renamed or removed.');
}

$total = (int) kf_value('SELECT COUNT(*) FROM kf_topics WHERE board_id = ?', [$boardId]);
$pages = max(1, (int) ceil($total / KF_TOPICS_PER_PAGE));
$page = min(kf_page(), $pages);

$topics = kf_rows(
    'SELECT t.*, a.display_name AS author_name, l.display_name AS last_name
       FROM kf_topics t
       JOIN kf_users a ON a.id = t.user_id
       LEFT JOIN kf_users l ON l.id = t.last_post_user_id
      WHERE t.board_id = ?
      ORDER BY t.is_pinned DESC, t.last_post_at DESC, t.id DESC
      LIMIT ' . KF_TOPICS_PER_PAGE . ' OFFSET ' . (($page - 1) * KF_TOPICS_PER_PAGE),
    [$boardId]
);

kf_header($board['name'], ['user' => $user, 'active' => 'boards', 'crumbs' => [[$board['name'], null]]]);
?>
      <section class="kf-titlebar">
         <div>
            <h1><?= e($board['name']) ?></h1>
<?php if ($board['description'] !== ''): ?>
            <p class="kf-muted"><?= e($board['description']) ?></p>
<?php endif; ?>
         </div>
         <a class="kf-btn kf-btn-primary" href="<?= e(kf_url('new-topic.php', ['board' => $boardId])) ?>">+ Start a topic</a>
      </section>

<?php if (!$topics): ?>
      <div class="kf-panel kf-empty">
         <p>No topics here yet.</p>
         <p><a href="<?= e(kf_url('new-topic.php', ['board' => $boardId])) ?>">Be the first to start one.</a></p>
      </div>
<?php else: ?>
      <ul class="kf-topics">
<?php foreach ($topics as $topic): ?>
         <li class="kf-panel kf-topic-row<?= $topic['is_pinned'] ? ' is-pinned' : '' ?>">
            <?= kf_avatar(['id' => $topic['user_id'], 'display_name' => $topic['author_name']]) ?>
            <div class="kf-topic-main">
               <h2>
<?php if ($topic['is_pinned']): ?><span class="kf-tag">📌 Pinned</span><?php endif; ?>
<?php if ($topic['is_locked']): ?><span class="kf-tag">🔒 Locked</span><?php endif; ?>
                  <a href="<?= e(kf_url('topic.php', ['id' => $topic['id']])) ?>"><?= e($topic['title']) ?></a>
               </h2>
               <p class="kf-muted">Started by <?= e($topic['author_name']) ?>, <?= kf_time($topic['created_at']) ?></p>
            </div>
            <div class="kf-topic-stats">
               <span><?= e(kf_plural((int) $topic['reply_count'], 'reply', 'replies')) ?></span>
               <a class="kf-muted" href="<?= e(kf_url('topic.php', ['id' => $topic['id'], 'last' => 1])) ?>">
                  Latest<?= $topic['last_name'] !== null ? ' by ' . e($topic['last_name']) : '' ?>, <?= kf_time($topic['last_post_at']) ?>
               </a>
            </div>
         </li>
<?php endforeach; ?>
      </ul>
      <?= kf_pagination($page, $pages, 'board.php', ['id' => $boardId]) ?>
<?php endif; ?>
<?php
kf_footer();
