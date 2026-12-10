<?php
/* Buttons that change a topic or post: remove, pin, lock, follow. Form posts only. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();
if (!kf_is_post()) {
    kf_redirect('');
}
$isMod = kf_is_mod($user);
$action = (string) ($_POST['action'] ?? '');

// ---------- Remove one reply ----------
if ($action === 'delete_post') {
    $postId = kf_int($_POST['post'] ?? null);
    $post = $postId !== null ? kf_row(
        'SELECT p.*, (SELECT MIN(p2.id) FROM kf_posts p2 WHERE p2.topic_id = p.topic_id) AS first_id FROM kf_posts p WHERE p.id = ?',
        [$postId]
    ) : null;
    if ($post === null) {
        kf_error_page(404, 'Post not found', 'It may already have been removed.');
    }
    if ((int) $post['user_id'] !== (int) $user['id'] && !$isMod) {
        kf_error_page(403, 'Not your post', 'You can only remove your own posts.');
    }
    if ((int) $post['first_id'] === (int) $post['id']) {
        kf_error_page(400, 'That is the opening post', 'To take it down, remove the whole topic instead.');
    }
    $topicId = (int) $post['topic_id'];
    $db = kf_db();
    $db->beginTransaction();
    kf_q('DELETE FROM kf_posts WHERE id = ?', [$postId]);
    kf_topic_recount($topicId);
    $db->commit();
    kf_redirect('topic.php', ['id' => $topicId, 'last' => 1, 'done' => 'removed']);
}

// ---------- Topic actions ----------
$topicId = kf_int($_POST['topic'] ?? null);
$topic = $topicId !== null ? kf_row('SELECT * FROM kf_topics WHERE id = ?', [$topicId]) : null;
if ($topic === null) {
    kf_error_page(404, 'Topic not found', 'It may already have been removed.');
}

if ($action === 'delete_topic') {
    $ownEmpty = (int) $topic['user_id'] === (int) $user['id'] && (int) $topic['reply_count'] === 0;
    if (!$isMod && !$ownEmpty) {
        kf_error_page(403, 'Not allowed', 'Once others have replied, only a moderator can remove a topic.');
    }
    kf_q('DELETE FROM kf_topics WHERE id = ?', [$topicId]); // its posts go with it
    kf_redirect('board.php', ['id' => $topic['board_id'], 'done' => 'topic_gone']);
}

// Anyone can follow a topic to get an email when someone replies.
if ($action === 'follow' || $action === 'unfollow') {
    if ($action === 'follow') {
        kf_follow((int) $user['id'], (int) $topicId);
    } else {
        kf_unfollow((int) $user['id'], (int) $topicId);
    }
    kf_redirect('topic.php', ['id' => $topicId, 'done' => $action === 'follow' ? 'followed' : 'unfollowed']);
}

$flags = [
    'pin'    => ['is_pinned', 1],
    'unpin'  => ['is_pinned', 0],
    'lock'   => ['is_locked', 1],
    'unlock' => ['is_locked', 0],
];
if (isset($flags[$action])) {
    if (!$isMod) {
        kf_error_page(403, 'Moderators only', 'Only moderators can pin or lock topics.');
    }
    [$column, $value] = $flags[$action];
    kf_q("UPDATE kf_topics SET {$column} = ? WHERE id = ?", [$value, $topicId]);
    kf_redirect('topic.php', ['id' => $topicId, 'done' => 'saved']);
}

kf_error_page(400, 'Unknown action', 'Please go back and try again.');

/** Brings a topic's reply count and "latest post" back in line after a post is removed. */
function kf_topic_recount(int $topicId): void
{
    $last = kf_row('SELECT user_id, created_at FROM kf_posts WHERE topic_id = ? ORDER BY id DESC LIMIT 1', [$topicId]);
    $count = (int) kf_value('SELECT COUNT(*) FROM kf_posts WHERE topic_id = ?', [$topicId]);
    kf_q('UPDATE kf_topics SET reply_count = ?, last_post_at = ?, last_post_user_id = ? WHERE id = ?',
        [max(0, $count - 1), $last['created_at'], $last['user_id'], $topicId]);
}
