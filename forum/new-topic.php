<?php
/* Start a new topic in a board. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();
$boards = kf_rows('SELECT id, name FROM kf_boards ORDER BY sort_order, id');
if (!$boards) {
    kf_error_page(404, 'No boards yet', 'The admin needs to add a board before topics can be started.');
}

$boardId = kf_int($_POST['board'] ?? $_GET['board'] ?? null) ?? (int) $boards[0]['id'];
$title = '';
$body = '';
$errors = [];

if (kf_is_post()) {
    $title = kf_post('title');
    $body = kf_post('body');
    $title = preg_replace('/\s+/u', ' ', $title) ?? $title;

    if (!in_array($boardId, array_map('intval', array_column($boards, 'id')), true)) {
        $errors[] = 'Please choose a board.';
    }
    if (kf_len($title) < 3 || kf_len($title) > KF_TITLE_MAX) {
        $errors[] = 'Please give your topic a title between 3 and ' . KF_TITLE_MAX . ' characters.';
    }
    if ($body === '') {
        $errors[] = 'Please write something in your first post.';
    } elseif (kf_len($body) > KF_BODY_MAX) {
        $errors[] = 'That post is too long. Please keep it under ' . number_format(KF_BODY_MAX) . ' characters.';
    }

    if (!$errors) {
        // Pressed "Post" twice? Send them to the topic they just made.
        $existing = kf_value('SELECT id FROM kf_topics WHERE user_id = ? AND board_id = ? AND title = ? AND created_at > ?',
            [$user['id'], $boardId, $title, kf_now(-120)]);
        if ($existing !== null) {
            kf_redirect('topic.php', ['id' => $existing]);
        }
        $db = kf_db();
        $db->beginTransaction();
        $now = kf_now();
        kf_q('INSERT INTO kf_topics (board_id, user_id, title, created_at, last_post_at, last_post_user_id) VALUES (?, ?, ?, ?, ?, ?)',
            [$boardId, $user['id'], $title, $now, $now, $user['id']]);
        $topicId = (int) $db->lastInsertId();
        kf_q('INSERT INTO kf_posts (topic_id, user_id, body, created_at) VALUES (?, ?, ?, ?)', [$topicId, $user['id'], $body, $now]);
        kf_follow((int) $user['id'], $topicId); // you hear about replies to your own topic
        $db->commit();
        $boardName = (string) array_column($boards, 'name', 'id')[$boardId];
        kf_notify_topic($user, $topicId, $title, $boardName, $body);
        kf_redirect('topic.php', ['id' => $topicId, 'done' => 'topic']);
    }
}

$boardName = '';
foreach ($boards as $b) {
    if ((int) $b['id'] === $boardId) {
        $boardName = $b['name'];
    }
}

kf_header('Start a topic', [
    'user'   => $user,
    'active' => 'boards',
    'crumbs' => $boardName !== ''
        ? [[$boardName, kf_url('board.php', ['id' => $boardId])], ['Start a topic', null]]
        : [['Start a topic', null]],
]);
?>
      <section class="kf-panel kf-wide-form">
         <h1>Start a topic</h1>
         <?= kf_errors($errors) ?>
         <form method="post" action="<?= e(kf_url('new-topic.php')) ?>" class="kf-form">
            <?= kf_csrf_field() ?>
            <label>Board
               <select name="board">
<?php foreach ($boards as $b): ?>
                  <option value="<?= (int) $b['id'] ?>"<?= (int) $b['id'] === $boardId ? ' selected' : '' ?>><?= e($b['name']) ?></option>
<?php endforeach; ?>
               </select>
            </label>
            <label>Title
               <input type="text" name="title" value="<?= e($title) ?>" required minlength="3" maxlength="<?= KF_TITLE_MAX ?>">
            </label>
            <label>Your post
               <textarea name="body" rows="10" maxlength="<?= KF_BODY_MAX ?>" required><?= e($body) ?></textarea>
            </label>
            <p class="kf-hint">Plain text. Leave a blank line between paragraphs. Web links become clickable.</p>
            <button type="submit" class="kf-btn kf-btn-primary">Post topic</button>
         </form>
      </section>
<?php
kf_footer();
