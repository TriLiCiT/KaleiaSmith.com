<?php
/*
 * Alerts: following topics, each member's choices, the email queue, and phone alerts (see webpush.php).
 *
 * What sends an email:
 *   - A reply in a topic you follow. You follow topics you start or reply to, or press Follow.
 *     After one email you get no more about that topic until you open it, so a busy topic can't flood your inbox.
 *   - A new topic anywhere in the community.
 *   - A new member joining.
 * Each member turns these on or off in My account, for email and for phone alerts separately,
 * or with the link at the bottom of every email. Page views never send anything.
 * Phone alerts come for every reply, but each topic has one alert on the phone that updates
 * instead of piling up.
 *
 * Emails wait in kf_mail_queue and go out right after the page that caused them has finished loading,
 * so posting never feels slow. A failed email is tried again later, up to 5 times.
 */
declare(strict_types=1);

/** The kinds of alert a member can turn on or off: kind => [email column, label, what "turn off" names, phone column]. */
const KF_ALERT_KINDS = [
    'replies' => ['email_replies', 'Replies in topics I follow', 'reply emails', 'push_replies'],
    'topics'  => ['email_topics', 'New topics', 'new topic emails', 'push_topics'],
    'members' => ['email_members', 'New members joining', 'new member emails', 'push_members'],
];

const KF_MAIL_TRIES = 5;

// ---------- Following topics ----------

function kf_follow(int $userId, int $topicId): void
{
    kf_q('INSERT IGNORE INTO kf_follows (user_id, topic_id, created_at) VALUES (?, ?, ?)', [$userId, $topicId, kf_now()]);
}

function kf_unfollow(int $userId, int $topicId): void
{
    kf_q('DELETE FROM kf_follows WHERE user_id = ? AND topic_id = ?', [$userId, $topicId]);
}

function kf_is_following(int $userId, int $topicId): bool
{
    return kf_value('SELECT 1 FROM kf_follows WHERE user_id = ? AND topic_id = ?', [$userId, $topicId]) !== null;
}

/** A member opened the topic, so they're caught up: the next reply may email them again. */
function kf_topic_seen(int $userId, int $topicId): void
{
    kf_q('UPDATE kf_follows SET emailed_at = NULL WHERE user_id = ? AND topic_id = ? AND emailed_at IS NOT NULL', [$userId, $topicId]);
}

// ---------- What happened ----------

function kf_notify_reply(array $author, array $topic, int $postId, string $body): void
{
    $topicId = (int) $topic['id'];
    $link = kf_abs_link(kf_post_url($topicId, $postId));

    if (kf_mail_enabled()) {
        // One email per topic until the member opens it again.
        $people = kf_rows(
            'SELECT u.id, u.email FROM kf_follows f JOIN kf_users u ON u.id = f.user_id
              WHERE f.topic_id = ? AND f.user_id <> ? AND f.emailed_at IS NULL AND u.is_disabled = 0 AND u.email_replies = 1',
            [$topicId, $author['id']]
        );
        if ($people) {
            $ids = array_map(static fn(array $p): int => (int) $p['id'], $people);
            kf_q('UPDATE kf_follows SET emailed_at = ? WHERE topic_id = ? AND user_id IN (' . implode(',', $ids) . ')', [kf_now(), $topicId]);
        }
        foreach ($people as $person) {
            kf_queue_alert($person, 'replies', [
                'subject'  => $author['display_name'] . ' replied: ' . $topic['title'],
                'headline' => $author['display_name'] . ' replied to “' . $topic['title'] . '”',
                'quote'    => kf_mail_excerpt($body),
                'button'   => 'Read and reply',
                'link'     => $link,
                'why'      => 'You follow this topic. You won’t get another email about it until you open it.',
            ]);
        }
    }

    kf_push_to('SELECT s.* FROM kf_push_subscriptions s JOIN kf_users u ON u.id = s.user_id JOIN kf_follows f ON f.user_id = u.id
                 WHERE f.topic_id = ? AND u.id <> ? AND u.is_disabled = 0 AND u.push_replies = 1', [$topicId, $author['id']], [
        'title' => $author['display_name'] . ' replied',
        'body'  => $topic['title'] . ': ' . kf_excerpt($body, 140),
        'url'   => $link,
        'tag'   => 'topic-' . $topicId,
    ]);
}

function kf_notify_topic(array $author, int $topicId, string $title, string $boardName, string $body): void
{
    $link = kf_abs_link(kf_url('topic.php', ['id' => $topicId]));
    if (kf_mail_enabled()) {
        $people = kf_rows('SELECT id, email FROM kf_users WHERE id <> ? AND is_disabled = 0 AND email_topics = 1', [$author['id']]);
        foreach ($people as $person) {
            kf_queue_alert($person, 'topics', [
                'subject'  => 'New topic: ' . $title,
                'headline' => $author['display_name'] . ' started “' . $title . '” in ' . $boardName,
                'quote'    => kf_mail_excerpt($body),
                'button'   => 'Read the topic',
                'link'     => $link,
                'why'      => 'You asked for an email when someone starts a new topic.',
            ]);
        }
    }
    kf_push_to('SELECT s.* FROM kf_push_subscriptions s JOIN kf_users u ON u.id = s.user_id
                 WHERE u.id <> ? AND u.is_disabled = 0 AND u.push_topics = 1', [$author['id']], [
        'title' => 'New topic from ' . $author['display_name'],
        'body'  => $title . ': ' . kf_excerpt($body, 120),
        'url'   => $link,
        'tag'   => 'topic-' . $topicId,
    ]);
}

function kf_notify_member(int $memberId, string $name, string $relation): void
{
    $link = kf_abs_link(kf_url('member.php', ['id' => $memberId]));
    if (kf_mail_enabled()) {
        $people = kf_rows('SELECT id, email FROM kf_users WHERE id <> ? AND is_disabled = 0 AND email_members = 1', [$memberId]);
        foreach ($people as $person) {
            kf_queue_alert($person, 'members', [
                'subject'  => $name . ' joined ' . kf_forum_name(),
                'headline' => $name . ' just joined ' . kf_forum_name() . '.',
                'quote'    => $relation,
                'button'   => 'Say hello',
                'link'     => $link,
                'why'      => 'You asked for an email when someone new joins.',
            ]);
        }
    }
    kf_push_to('SELECT s.* FROM kf_push_subscriptions s JOIN kf_users u ON u.id = s.user_id
                 WHERE u.id <> ? AND u.is_disabled = 0 AND u.push_members = 1', [$memberId], [
        'title' => $name . ' joined the community',
        'body'  => ($relation !== '' ? $relation . '. ' : '') . 'Tap to say hello.',
        'url'   => $link,
        'tag'   => 'member-' . $memberId,
    ]);
}

/** Queues one phone alert for every device the query finds. Never stops a post from going through. */
function kf_push_to(string $sql, array $params, array $message): void
{
    try {
        if (!kf_push_available()) {
            return;
        }
        foreach (kf_rows($sql, $params) as $subscription) {
            kf_push_queue($subscription, $message);
        }
    } catch (Throwable $e) {
        error_log('[kaleia-forum] phone alerts skipped: ' . $e->getMessage());
    }
}

// ---------- Building the emails ----------

/** The start of a post, for the email: at most $max characters, no more than 3 paragraphs. */
function kf_mail_excerpt(string $body, int $max = 400): string
{
    $text = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $body)) ?? $body);
    $paragraphs = explode("\n\n", $text);
    $cut = count($paragraphs) > 3;
    $text = implode("\n\n", array_slice($paragraphs, 0, 3));
    if (mb_strlen($text) > $max) {
        $text = rtrim(mb_substr($text, 0, $max));
        $cut = true;
    }
    return $cut ? rtrim($text, " \t\n.,;:") . '…' : $text;
}

/** A full https:// link from a /forum/... path. */
function kf_abs_link(string $path): string
{
    $site = rtrim((string) kf_config('site_url', ''), '/');
    return $site . $path;
}

/** Puts one alert email in the queue for one member. */
function kf_queue_alert(array $person, string $kind, array $m): void
{
    $userId = (int) $person['id'];
    $unsubscribe = kf_unsubscribe_url($userId, $kind);
    $settings = kf_abs_link(kf_url('account.php')) . '#alerts';
    $offLabel = 'Turn off ' . KF_ALERT_KINDS[$kind][2];

    $text = $m['headline'] . "\n\n"
        . ($m['quote'] !== '' ? $m['quote'] . "\n\n" : '')
        . $m['button'] . ': ' . $m['link'] . "\n\n"
        . "-- \n" . $m['why'] . "\n"
        . $offLabel . ': ' . $unsubscribe . "\n"
        . 'All email settings: ' . $settings . "\n";

    $html = kf_mail_html($m['headline'], $m['quote'], $m['button'], $m['link'],
        kf_mail_e($m['why']) . '<br><a href="' . kf_mail_e($unsubscribe) . '" style="color:#5f5873;">' . kf_mail_e($offLabel) . '</a>'
        . ' &nbsp;·&nbsp; <a href="' . kf_mail_e($settings) . '" style="color:#5f5873;">All email settings</a>');

    kf_q('INSERT INTO kf_mail_queue (user_id, to_email, subject, body_text, body_html, unsubscribe_url, created_at, send_after)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$userId, $person['email'], mb_substr($m['subject'], 0, 200), $text, $html, $unsubscribe, kf_now(), kf_now()]);
    kf_mail_soon();
}

/** Like e(), but with &#039; instead of &apos;, which some older mail programs don't know. */
function kf_mail_e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');
}

/** The email's HTML: a simple card that looks right in Gmail, Outlook and phone mail apps (styles must be inline). */
function kf_mail_html(string $headline, string $quote, string $button, string $link, string $footerHtml): string
{
    $quoteHtml = $quote === '' ? '' :
        '<div style="margin:0 0 24px;padding:14px 18px;border-left:4px solid #ff8fe8;background:#f8f3fb;border-radius:8px;'
        . 'font-size:16px;line-height:1.6;color:#2e2840;">' . nl2br(kf_mail_e($quote), false) . '</div>';
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . kf_mail_e($headline) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#eef0f7;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef0f7;"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;'
        . 'font-family:\'Nunito Sans\',\'Segoe UI\',Helvetica,Arial,sans-serif;color:#1f1a2e;">'
        . '<tr><td style="background:#070b1d;padding:18px 28px;font-family:Georgia,\'Times New Roman\',serif;font-size:20px;color:#ffffff;">'
        . '<span style="color:#ff8fe8;">&#9829;</span>&nbsp; ' . kf_mail_e(kf_forum_name()) . '</td></tr>'
        . '<tr><td style="padding:28px 28px 32px;">'
        . '<p style="margin:0 0 18px;font-size:19px;line-height:1.4;font-weight:700;color:#1f1a2e;">' . kf_mail_e($headline) . '</p>'
        . $quoteHtml
        . '<a href="' . kf_mail_e($link) . '" style="display:inline-block;background:#ff8fe8;color:#070b1d;text-decoration:none;font-weight:700;'
        . 'font-size:16px;padding:12px 24px;border-radius:999px;">' . kf_mail_e($button) . '</a>'
        . '</td></tr>'
        . '<tr><td style="padding:18px 28px 22px;border-top:1px solid #ece8f2;font-size:13px;line-height:1.6;color:#5f5873;">' . $footerHtml . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

// ---------- One-click "turn this off" links ----------

/** A random secret made once and kept in the database, used to sign the links in emails. */
function kf_mail_secret(): string
{
    static $secret = null;
    if (is_string($secret)) {
        return $secret;
    }
    $value = kf_value("SELECT value FROM kf_meta WHERE name = 'mail_secret'");
    if (!is_string($value) || strlen($value) < 32) {
        kf_q("INSERT IGNORE INTO kf_meta (name, value) VALUES ('mail_secret', ?)", [bin2hex(random_bytes(32))]);
        $value = (string) kf_value("SELECT value FROM kf_meta WHERE name = 'mail_secret'");
    }
    return $secret = $value;
}

function kf_unsubscribe_token(int $userId, string $kind): string
{
    return substr(hash_hmac('sha256', 'unsubscribe|' . $userId . '|' . $kind, kf_mail_secret()), 0, 32);
}

function kf_unsubscribe_url(int $userId, string $kind): string
{
    return kf_abs_link(kf_url('unsubscribe.php', ['u' => $userId, 'what' => $kind, 't' => kf_unsubscribe_token($userId, $kind)]));
}

// ---------- The queue ----------

/** Sends queued emails once this page has finished loading for the visitor. */
function kf_mail_soon(): void
{
    $GLOBALS['kf_mail_due'] = true;
    kf_after_response();
}

/** Sends this page's phone alerts and waiting emails after the page has finished loading for the visitor. */
function kf_after_response(): void
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;
    register_shutdown_function(static function (): void {
        // Hand the finished page to the visitor first, so they never wait on the mail or push servers.
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } elseif (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        ignore_user_abort(true);
        @set_time_limit(120);
        try {
            kf_push_flush();
        } catch (Throwable $e) {
            error_log('[kaleia-forum] sending phone alerts failed: ' . $e->getMessage());
        }
        if (!empty($GLOBALS['kf_mail_due'])) {
            try {
                kf_mail_process();
            } catch (Throwable $e) {
                error_log('[kaleia-forum] sending alert emails failed: ' . $e->getMessage());
            }
        }
    });
}

/** On any page: if emails are waiting (say the mail server was down earlier), send them after this page. */
function kf_mail_check_waiting(): void
{
    if (!kf_mail_enabled()) {
        return;
    }
    $now = kf_now();
    $waiting = kf_value('SELECT id FROM kf_mail_queue WHERE sent_at IS NULL AND failed_at IS NULL AND send_after <= ?
                         AND (claimed_until IS NULL OR claimed_until < ?) LIMIT 1', [$now, $now]);
    if ($waiting !== null) {
        kf_mail_soon();
    }
}

/**
 * Sends up to $limit waiting emails within about $seconds seconds. Returns how many went out.
 * Each batch is "claimed" first, so two pages finishing at once never send the same email twice.
 */
function kf_mail_process(int $limit = 40, int $seconds = 50): int
{
    if (!kf_mail_enabled()) {
        return 0;
    }
    $claim = bin2hex(random_bytes(8));
    $now = kf_now();
    kf_q('UPDATE kf_mail_queue SET claim = ?, claimed_until = ?
           WHERE sent_at IS NULL AND failed_at IS NULL AND send_after <= ? AND (claimed_until IS NULL OR claimed_until < ?)
           ORDER BY id LIMIT ' . $limit, [$claim, kf_now(600), $now, $now]);
    $rows = kf_rows('SELECT * FROM kf_mail_queue WHERE claim = ? AND sent_at IS NULL ORDER BY id', [$claim]);
    if (!$rows) {
        return 0;
    }

    $smtp = new KfSmtp();
    $started = time();
    $sent = 0;
    foreach ($rows as $row) {
        if (time() - $started > $seconds) {
            break;
        }
        try {
            $smtp->send($row['to_email'], kf_mail_build($row['to_email'], $row['subject'], $row['body_text'], $row['body_html'], $row['unsubscribe_url']));
            // Once sent, the words of the post don't need to stay in the queue.
            kf_q("UPDATE kf_mail_queue SET sent_at = ?, claimed_until = NULL, body_text = '', body_html = '' WHERE id = ?", [kf_now(), $row['id']]);
            $sent++;
        } catch (KfMailError $e) {
            $tries = (int) $row['tries'] + 1;
            $giveUp = $e->permanent || $tries >= KF_MAIL_TRIES;
            kf_q('UPDATE kf_mail_queue SET tries = ?, last_error = ?, claimed_until = NULL, send_after = ?, failed_at = ? WHERE id = ?',
                [$tries, mb_substr($e->getMessage(), 0, 250), kf_now(300 * $tries * $tries), $giveUp ? kf_now() : null, $row['id']]);
            error_log('[kaleia-forum] alert email to user ' . (int) $row['user_id'] . ' failed: ' . $e->getMessage());
            if (!$e->permanent) {
                // The mail server itself is having trouble: leave the rest for a few minutes.
                kf_q('UPDATE kf_mail_queue SET send_after = ? WHERE claim = ? AND sent_at IS NULL AND failed_at IS NULL AND id <> ?',
                    [kf_now(300), $claim, $row['id']]);
                break;
            }
        }
    }
    $smtp->quit();
    // Anything this batch didn't get to goes back in line.
    kf_q('UPDATE kf_mail_queue SET claimed_until = NULL WHERE claim = ? AND sent_at IS NULL', [$claim]);
    return $sent;
}

/** Sends one email straight away (the admin's test email). Throws KfMailError with the server's reason. */
function kf_mail_send_now(string $to, string $subject, string $text, string $html): void
{
    $smtp = new KfSmtp();
    try {
        $smtp->send($to, kf_mail_build($to, $subject, $text, $html));
    } finally {
        $smtp->quit();
    }
}

/** Housekeeping: forget sent and failed emails after 30 days. */
function kf_mail_cleanup(): void
{
    kf_q('DELETE FROM kf_mail_queue WHERE (sent_at IS NOT NULL OR failed_at IS NOT NULL) AND created_at < ?', [kf_now(-30 * 86400)]);
}
