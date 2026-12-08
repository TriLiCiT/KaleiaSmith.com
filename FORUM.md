# Kaleia's Community Forum

A private, invite-only forum at **kaleiasmith.com/forum/**. Only people with an invite link can join, and every forum page asks for a sign-in. It runs on the Hostinger plan the site already uses: plain PHP 8 and a MySQL database. There's no framework and nothing to install or build.

## What members can do

- Join with a personal invite link: they pick a name, an optional "how you know Kaleia's family" line, an email and a password.
- Read and post in **boards**: start topics, reply, edit their own posts, and remove their own replies.
- Browse **Members** and open anyone's profile (name, connection, an optional "about me", and their latest posts). Emails are never shown to other members.
- Manage their own account: profile, email, password, and "sign out everywhere else".

Admins also get an **Admin** menu:

- **Invites**: make a link for one person or for a group (up to 50 uses), valid for 3, 7, 14 or 30 days. You can cancel links and see who joined with each one. The forum doesn't send email: you copy the link and send it yourself. A ready-made message comes with each link.
- **Members**: make someone a Moderator or Admin, pause an account (signs them out at once and keeps their posts), or create a one-time password reset link that lasts 2 days.
- **Boards**: add, rename, reorder and remove empty boards.

Moderators can pin, lock, edit and remove any post.

## Files

```
public_html/
  html/community.html      public page: what the forum is, how to join, sign-in button
  html/forum.html          old address: forwards to community.html
  forum/                   the forum itself (PHP)
    index.php ...          one file per page
    assets/                forum.css, forum.js
    private/               code libraries, database schema, settings (blocked from the web)
      config.sample.php    copy this to make the settings file
      schema.sql           the database tables (setup.php creates them for you)
```

## Putting it live on Hostinger (one time)

1. **Create a database** in hPanel → Websites → kaleiasmith.com → Databases. Note the database name, user and password.
2. **Make the settings file.** Copy `forum/private/config.sample.php`, fill in the database details, and set a long random `setup_key`. Save it in **one** of these places:
   - `domains/kaleiasmith.com/kaleia-forum-config.php`, one folder **above** `public_html`. This is the best spot because the web can never reach it.
   - `public_html/forum/private/config.php`, which `private/.htaccess` blocks from the web.

   Never commit the filled-in file. `.gitignore` already skips both names.
3. **Upload** the `public_html/forum/` folder. The forum pages use the main site's `css/home.css`, `js/site.js`, `img/` and `fonts/`, so upload those too if they changed.
4. **Open `https://kaleiasmith.com/forum/setup.php`**, enter the setup key, and create your admin account. This creates the tables and five starting boards. After that, setup.php turns itself off.
5. Go to **Admin → Invites** and make your first invite links.

## Security, in short

- Passwords are stored as bcrypt hashes. Sign-ins, invite links and reset links are random secrets, and only their SHA-256 hashes are stored.
- Every form carries an anti-forgery token, and sign-out only works through a form.
- After 8 wrong passwords for one email (or 25 from one network) within 15 minutes, sign-in waits.
- Every database query uses placeholders. Everything members type is shown as plain text, and links are made clickable safely.
- Pages send strict browser security headers (no framing, scripts and styles only from this site, `noindex`) and are never cached.

## Trying it on your own computer

You need PHP 8.1+ and MySQL or MariaDB. Make a test database and a config file with `'cookie_secure' => false` and `'site_url' => 'http://localhost:8080'`, then run:

```
KF_CONFIG=/path/to/test-config.php php -S localhost:8080 -t public_html
```

Open http://localhost:8080/forum/setup.php.

## Ideas for later

- Email notifications for replies (Hostinger mailboxes can send through SMTP).
- Private messages between members.
- Photo uploads in posts (to the photos R2 bucket).
- "New since your last visit" markers.
