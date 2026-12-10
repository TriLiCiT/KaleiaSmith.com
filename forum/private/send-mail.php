<?php
/*
 * Optional: sends waiting alert emails from a Hostinger cron job, for when nobody is visiting the community.
 * Emails normally go out by themselves right after each post, so this is only a backup.
 *
 * hPanel > Advanced > Cron Jobs, every 10 minutes, command:
 *   php /home/u505143461/domains/kaleiasmith.com/public_html/forum/private/send-mail.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$_SERVER['SCRIPT_NAME'] = 'send-mail.php';
require __DIR__ . '/bootstrap.php';

$sent = kf_mail_process(100, 240);
echo 'Sent ' . $sent . " alert email(s).\n";
