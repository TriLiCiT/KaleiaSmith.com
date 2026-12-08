<?php
/* Edit a post. Authors can edit their own; moderators can edit any. The opening post also edits the title. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();
$postId = kf_int($_POST['id'] ?? $_GET['id'] ?? null);
$post = $postId !== null ? kf_row(
    'SELECT p.*, t.title, t.board_id, b.name AS board_name,
            (SELECT MIN(p2.id) FROM kf_posts p2 WHERE p2.topic_id = p.topic_id) AS first_id
       FROM kf_posts p JOIN kf_topics t ON t.id = p.topic_id JOIN kf_boards b ON b.id = t.board_id
      WHERE p.id = ?', [$postId]
) : null;
if ($post === null) {
    kf_error_page(404, 'Post not found', 'It may have been removed.');
}
if ((int) $post['user_id'] !== (int) $user['id'] && !kf_is_mod($user)) {
    kf_error_page(403, 'Not your post', 'You can only edit your own posts.');
}

$isFirst = (int) $post['first_id'] === (int) $post['id'];
$isMod = kf_is_mod($user);
$boards = $isFirst && $isMod ? kf_rows('SELECT id, name FROM kf_boards ORDER BY sort_order, id') : [];
$title = $post['title'];
$body = $post['body'];
$boardId = (int) $post['board_id'];
$errors = [];

if (kf_is_post()) {
    $body = kf_post('body');
    if ($body === '') {
        $errors[] = 'A post can’t be empty. To take it down, use Remove instead.';
    } elseif (kf_len($body) > KF_BODY_MAX) {
        $errors[] = 'That post is too long. Please keep it under ' . number_format(KF_BODY_MAX) . ' characters.';
    }
    if ($isFirst) {
        $title = preg_replace('/\s+/u', ' ', kf_post('title')) ?? '';
        if (kf_len($title) < 3 || kf_len($title) > KF_TITLE_MAX) {
            $errors[] = 'Please give the topic a title between 3 and ' . KF_TITLE_MAX . ' characters.';
        }
        if ($isMod) {
            $wanted = kf_int($_POST['board'] ?? null);
            if ($wanted !== null && in_array($wanted, array_map('intval', array_column($boards, 'id')), true)) {
                $boardId = $wanted;
            }
        }
    }

    if (!$errors) {
        $db = kf_db();
        $db->beginTransaction();
        if ($body !== $post['body']) {
            kf_q('UPDATE kf_posts SET body = ?, edited_at = ? WHERE id = ?', [$body, kf_now(), $postId]);
        }
        if ($isFirst) {
            kf_q('UPDATE kf_topics SET title = ?, board_id = ? WHERE id = ?', [$title, $boardId, $post['topic_id']]);
        }
        $db->commit();
        kf_redirect_to(kf_post_url((int) $post['topic_id'], $postId, ['done' => 'edited']));
    }
}

kf_header('Edit post', [
    'user'   => $user,
    'active' => 'boards',
    'crumbs' => [
        [$post['board_name'], kf_url('board.php', ['id' => $post['board_id']])],
        [$post['title'], kf_url('topic.php', ['id' => $post['topic_id']])],
        ['Edit', null],
    ],
]);
?>
      <section class="kf-panel kf-wide-form">
         <h1>Edit <?= $isFirst ? 'topic' : 'reply' ?></h1>
         <?= kf_errors($errors) ?>
         <form method="post" action="<?= e(kf_url('edit-post.php')) ?>" class="kf-form">
            <?= kf_csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $postId ?>">
<?php if ($isFirst): ?>
<?php if ($isMod): ?>
            <label>Board
               <select name="board">
<?php foreach ($boards as $b): ?>
                  <option value="<?= (int) $b['id'] ?>"<?= (int) $b['id'] === $boardId ? ' selected' : '' ?>><?= e($b['name']) ?></option>
<?php endforeach; ?>
               </select>
            </label>
<?php endif; ?>
            <label>Title
               <input type="text" name="title" value="<?= e($title) ?>" required minlength="3" maxlength="<?= KF_TITLE_MAX ?>">
            </label>
<?php endif; ?>
            <label>Post
               <textarea name="body" rows="10" maxlength="<?= KF_BODY_MAX ?>" required><?= e($body) ?></textarea>
            </label>
            <div class="kf-actions">
               <button type="submit" class="kf-btn kf-btn-primary">Save changes</button>
               <a class="kf-btn" href="<?= e(kf_url('topic.php', ['id' => $post['topic_id']])) ?>">Cancel</a>
            </div>
         </form>
      </section>
<?php
kf_footer();
