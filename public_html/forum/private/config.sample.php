<?php
/*
 * Kaleia's Community Forum: settings.
 *
 * Copy this file, fill it in, and save the copy as ONE of these (first match wins):
 *   - domains/kaleiasmith.com/kaleia-forum-config.php   (one folder ABOVE public_html; best, the web can never reach it)
 *   - public_html/forum/private/config.php              (also fine: private/ is blocked from the web)
 *
 * Never commit the filled-in copy to GitHub. .gitignore already skips private/config.php.
 */
return [
    // The MySQL database from hPanel > Databases. On Hostinger the forum talks to it on the same server.
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'u000000000_forum',
        'user' => 'u000000000_forum',
        'pass' => 'the database password',
    ],

    // A long random phrase. setup.php asks for it once, to create the first admin account.
    'setup_key' => 'replace with a long random phrase',

    // Used to build the invite and password links you send to people.
    'site_url' => 'https://kaleiasmith.com',

    // Where the forum lives on the site.
    'base_path' => '/forum',

    'forum_name' => "Kaleia's Community Forum",

    // Times are shown in each visitor's own time zone; this is the fallback.
    'timezone' => 'America/Chicago',

    // Keep true on the live site (https). Only set false when testing on http://localhost.
    'cookie_secure' => true,
];
