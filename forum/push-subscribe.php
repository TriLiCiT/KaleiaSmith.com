<?php
/* Phone alerts on this device: the My account page's buttons talk to this page. Form posts only, answers in JSON. */
require __DIR__ . '/private/bootstrap.php';

$user = kf_require_login();
header('Content-Type: application/json; charset=utf-8');

/** Answers the page's script and stops. */
function kf_push_reply(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (!kf_is_post()) {
    kf_push_reply(405, ['ok' => false, 'message' => 'Use the buttons in My account.']);
}
if (!kf_push_available()) {
    kf_push_reply(503, ['ok' => false, 'message' => 'Phone alerts aren’t available on this server.']);
}

$action = (string) ($_POST['action'] ?? '');
$endpoint = (string) ($_POST['endpoint'] ?? '');
if (!kf_push_endpoint_ok($endpoint)) {
    kf_push_reply(400, ['ok' => false, 'message' => 'This browser gave an alert address the community doesn’t recognise.']);
}

if ($action === 'subscribe') {
    $p256dh = (string) ($_POST['p256dh'] ?? '');
    $auth = (string) ($_POST['auth'] ?? '');
    if (strlen(kf_b64url_decode($p256dh)) !== 65 || strlen(kf_b64url_decode($auth)) !== 16) {
        kf_push_reply(400, ['ok' => false, 'message' => 'This browser sent keys the community can’t use.']);
    }
    kf_push_save_subscription((int) $user['id'], $endpoint, $p256dh, $auth, (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    kf_push_reply(200, ['ok' => true]);
}

if ($action === 'unsubscribe') {
    kf_push_remove_subscription((int) $user['id'], $endpoint);
    kf_push_reply(200, ['ok' => true]);
}

if ($action === 'test') {
    $subscription = kf_row('SELECT * FROM kf_push_subscriptions WHERE user_id = ? AND endpoint_hash = ?', [$user['id'], hash('sha256', $endpoint)]);
    if ($subscription === null) {
        kf_push_reply(404, ['ok' => false, 'message' => 'Alerts aren’t on for this device yet.']);
    }
    $status = kf_push_send_batch([[$subscription, [
        'title' => kf_forum_name(),
        'body'  => 'Phone alerts are working on this device. 💜',
        'url'   => kf_abs_link(kf_url('account.php')) . '#alerts',
        'tag'   => 'test',
    ]]])[0] ?? 0;
    if ($status >= 200 && $status < 300) {
        kf_push_reply(200, ['ok' => true]);
    }
    kf_push_reply(502, ['ok' => false, 'message' => 'The phone’s alert service didn’t take the test (' . ($status ?: 'no answer') . '). Try turning alerts off and on again.']);
}

kf_push_reply(400, ['ok' => false, 'message' => 'Unknown action.']);
