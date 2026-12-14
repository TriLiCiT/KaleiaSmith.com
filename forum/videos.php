<?php
/*
 * The videos page, for signed-in community members only.
 * The page itself lives in private/videos.html (blocked from the web); this file shows it after a sign-in.
 * Visitors who aren't signed in go to the sign-in page and come straight back here afterwards.
 * Its links use ../ like the pages in html/, which works because /forum/ is one folder deep too.
 */
require __DIR__ . '/private/bootstrap.php';

kf_require_login();

header('Content-Type: text/html; charset=UTF-8');
readfile(KF_PRIVATE . '/videos.html');
