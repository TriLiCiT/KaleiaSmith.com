<?php
/* One topic: its posts in order, and a reply box. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();
$isMod = kf_is_mod($user);
$topicId = kf_get_int('id');
$topic = $topicId !== null ? kf_row(
    'SELECT t.*, b.name AS board_name FROM kf_topics t JOIN kf_boards b ON b.id = t.board_id WHERE t.id = ?', [$topicId]
) : null;
if ($topic === null) {
    kf_error_page(404, 'Topic not found', 'It may have been removed by the person who posted it or by a moderator.');
}
$canReply = !$topic['is_locked'] || $isMod;

// ---------- Posting a reply ----------
$errors = [];
$draft = '';
if (kf_is_post()) {
    $draft = kf_post('body');
    if (!$canReply) {
        $errors[] = 'This topic is locked, so new replies are turned off.';
    } elseif ($draft === '') {
        $errors[] = 'Please write something before posting.';
    } elseif (kf_len($draft) > KF_BODY_MAX) {
        $errors[] = 'That reply is too long. Please keep it under ' . number_format(KF_BODY_MAX) . ' characters.';
    }

    if (!$errors) {
        // Pressed "Post" twice? Don't post the same words again.
        $postId = kf_value('SELECT id FROM kf_posts WHERE topic_id = ? AND user_id = ? AND body = ? AND created_at > ?',
            [$topicId, $user['id'], $draft, kf_now(-120)]);
        if ($postId === null) {
            $db = kf_db();
            $db->beginTransaction();
            $now = kf_now();
            kf_q('INSERT INTO kf_posts (topic_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$topicId, $user['id'], $draft, $now]);
            $postId = (int) $db->lastInsertId();
            kf_q('UPDATE kf_topics SET reply_count = reply_count + 1, last_post_at = ?, last_post_user_id = ? WHERE id = ?',
                [$now, $user['id'], $topicId]);
            kf_follow((int) $user['id'], $topicId); // you hear about replies after yours
            $db->commit();
            kf_notify_reply($user, $topic, (int) $postId, $draft);
        }
        kf_redirect_to(kf_post_url($topicId, (int) $postId, ['done' => 'reply']));
    }
}

// Opening the topic catches you up, so the next reply can email you again.
kf_topic_seen((int) $user['id'], (int) $topicId);
$following = kf_is_following((int) $user['id'], (int) $topicId);

// ---------- Which page of posts ----------
$total = (int) kf_value('SELECT COUNT(*) FROM kf_posts WHERE topic_id = ?', [$topicId]);
$pages = max(1, (int) ceil($total / KF_POSTS_PER_PAGE));
$page = isset($_GET['last']) ? $pages : min(kf_page(), $pages);

$firstPostId = (int) kf_value('SELECT MIN(id) FROM kf_posts WHERE topic_id = ?', [$topicId]);
$posts = kf_rows(
    'SELECT p.*, u.display_name, u.role, u.relation, u.is_disabled
       FROM kf_posts p JOIN kf_users u ON u.id = p.user_id
      WHERE p.topic_id = ?
      ORDER BY p.id
      LIMIT ' . KF_POSTS_PER_PAGE . ' OFFSET ' . (($page - 1) * KF_POSTS_PER_PAGE),
    [$topicId]
);

kf_header($topic['title'], [
    'user'   => $user,
    'active' => 'boards',
    'crumbs' => [[$topic['board_name'], kf_url('board.php', ['id' => $topic['board_id']])], [$topic['title'], null]],
]);
?>
      <section class="kf-titlebar">
         <div>
            <h1>
<?php if ($topic['is_pinned']): ?><span class="kf-tag">📌 Pinned</span><?php endif; ?>
<?php if ($topic['is_locked']): ?><span class="kf-tag">🔒 Locked</span><?php endif; ?>
               <?= e($topic['title']) ?>
            </h1>
            <p class="kf-muted"><?= e(kf_plural((int) $topic['reply_count'], 'reply', 'replies')) ?> · in <a href="<?= e(kf_url('board.php', ['id' => $topic['board_id']])) ?>"><?= e($topic['board_name']) ?></a></p>
         </div>
         <form method="post" action="<?= e(kf_url('post-action.php')) ?>" class="kf-inline kf-follow">
            <?= kf_csrf_field() ?>
            <input type="hidden" name="topic" value="<?= (int) $topicId ?>">
<?php if ($following): ?>
            <button class="kf-btn kf-btn-sm is-following" name="action" value="unfollow" aria-describedby="follow-hint">&#10003; Following</button>
            <span class="kf-muted kf-small" id="follow-hint">You get an email when someone replies. Press to stop.</span>
<?php else: ?>
            <button class="kf-btn kf-btn-sm" name="action" value="follow" aria-describedby="follow-hint">Follow</button>
            <span class="kf-muted kf-small" id="follow-hint">Get an email when someone replies.</span>
<?php endif; ?>
         </form>
<?php if ($isMod): ?>
         <div class="kf-modtools" aria-label="Moderator tools">
            <form method="post" action="<?= e(kf_url('post-action.php')) ?>" class="kf-inline">
               <?= kf_csrf_field() ?>
               <input type="hidden" name="topic" value="<?= (int) $topicId ?>">
               <button class="kf-btn kf-btn-sm" name="action" value="<?= $topic['is_pinned'] ? 'unpin' : 'pin' ?>"><?= $topic['is_pinned'] ? 'Unpin' : '📌 Pin' ?></button>
               <button class="kf-btn kf-btn-sm" name="action" value="<?= $topic['is_locked'] ? 'unlock' : 'lock' ?>"><?= $topic['is_locked'] ? 'Unlock' : '🔒 Lock' ?></button>
               <button class="kf-btn kf-btn-sm kf-btn-danger" name="action" value="delete_topic" data-confirm="Remove this whole topic and all its replies? This can't be undone.">Remove topic</button>
            </form>
         </div>
<?php endif; ?>
      </section>

      <?= kf_pagination($page, $pages, 'topic.php', ['id' => $topicId]) ?>

      <ol class="kf-posts">
<?php foreach ($posts as $post):
        $isFirst = (int) $post['id'] === $firstPostId;
        $isMine = (int) $post['user_id'] === (int) $user['id'];
        $canEdit = $isMine || $isMod;
        // The opening post goes with the whole topic: its author can remove it while nobody has replied.
        $canRemove = $isFirst ? ($isMod || ($isMine && (int) $topic['reply_count'] === 0)) : ($isMine || $isMod);
?>
         <li class="kf-panel kf-post" id="p<?= (int) $post['id'] ?>">
            <div class="kf-post-author">
               <?= kf_avatar(['id' => $post['user_id'], 'display_name' => $post['display_name']], 'lg') ?>
               <div>
                  <?= kf_member_link((int) $post['user_id'], $post['display_name']) ?><?= kf_role_badge($post['role']) ?>
<?php if ($post['relation'] !== ''): ?>
                  <span class="kf-relation"><?= e($post['relation']) ?></span>
<?php endif; ?>
               </div>
            </div>
            <div class="kf-post-body">
               <div class="kf-post-meta">
                  <a href="#p<?= (int) $post['id'] ?>" class="kf-muted"><?= kf_time($post['created_at']) ?></a>
<?php if ($post['edited_at'] !== null): ?>
                  <span class="kf-muted">· edited</span>
<?php endif; ?>
               </div>
               <div class="kf-text"><?= kf_format_body($post['body']) ?></div>
<?php if ($canEdit || $canRemove): ?>
               <div class="kf-post-actions">
<?php if ($canEdit): ?>
                  <a href="<?= e(kf_url('edit-post.php', ['id' => $post['id']])) ?>">Edit</a>
<?php endif; ?>
<?php if ($canRemove): ?>
                  <form method="post" action="<?= e(kf_url('post-action.php')) ?>" class="kf-inline">
                     <?= kf_csrf_field() ?>
<?php if ($isFirst): ?>
                     <input type="hidden" name="topic" value="<?= (int) $topicId ?>">
                     <button type="submit" class="kf-linkbtn kf-danger" name="action" value="delete_topic" data-confirm="Remove this topic? This can't be undone.">Remove</button>
<?php else: ?>
                     <input type="hidden" name="post" value="<?= (int) $post['id'] ?>">
                     <button type="submit" class="kf-linkbtn kf-danger" name="action" value="delete_post" data-confirm="Remove this reply? This can't be undone.">Remove</button>
<?php endif; ?>
                  </form>
<?php endif; ?>
               </div>
<?php endif; ?>
            </div>
         </li>
<?php endforeach; ?>
      </ol>

      <?= kf_pagination($page, $pages, 'topic.php', ['id' => $topicId]) ?>

      <section class="kf-panel kf-reply" id="reply">
<?php if ($canReply): ?>
         <h2>Write a reply</h2>
<?php if ($topic['is_locked']): ?>
         <p class="kf-muted">This topic is locked. As a moderator you can still reply.</p>
<?php endif; ?>
         <?= kf_errors($errors) ?>
         <form method="post" action="<?= e(kf_url('topic.php', ['id' => $topicId])) ?>#reply" class="kf-form">
            <?= kf_csrf_field() ?>
            <label class="kf-sr" for="reply-body">Your reply</label>
            <textarea id="reply-body" name="body" rows="6" maxlength="<?= KF_BODY_MAX ?>" required placeholder="Share your thoughts, a memory, or some encouragement…"><?= e($draft) ?></textarea>
            <p class="kf-hint">Plain text. Leave a blank line between paragraphs. Web links become clickable.</p>
            <button type="submit" class="kf-btn kf-btn-primary">Post reply</button>
         </form>
<?php else: ?>
         <p class="kf-muted">🔒 This topic is locked, so new replies are turned off.</p>
<?php endif; ?>
      </section>
<?php
kf_footer();
