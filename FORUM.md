# Kaleia's Community Forum

A private, invite-only forum at **kaleiasmith.com/forum/**. Only people with an invite link can join, and every forum page asks for a sign-in. It runs on the Hostinger plan the site already uses: plain PHP 8 and a MySQL database. There's no framework and nothing to install or build.

## What members can do

- Join with a personal invite link: they pick a name, an optional "how you know Kaleia's family" line, an email and a password.
- Read and post in **boards**: start topics, reply, edit their own posts, and remove their own replies.
- Browse **Members** and open anyone's profile (name, connection, an optional "about me", and their latest posts). Emails are never shown to other members.
- Manage their own account: profile, email alerts, email, password, and "sign out everywhere else".
- **Follow** a topic to get an email when someone replies. Members follow the topics they start or reply to on their own.

## Email alerts

Once the community's mailbox is in the settings file (see below), members get emails for:

- **Replies in topics they follow.** After one email about a topic, the next one waits until they've opened that topic, so a busy topic can't flood anyone's inbox.
- **New topics** anywhere in the community.
- **New members** joining.

Each member turns these on or off under **My account → Email alerts**, and every email ends with a one-click link that turns that kind off. Viewing a page never sends anything. Admins also get a **Send me a test email** button there.

Emails wait in the `kf_mail_queue` table and go out right after the page that caused them has loaded, so posting never feels slow. If the mail server is busy, they're tried again later, up to 5 times. An optional backup, for quiet times when nobody visits, is a Hostinger cron job (hPanel → Advanced → Cron Jobs, every 10 minutes):

```
php /home/u505143461/domains/kaleiasmith.com/public_html/forum/private/send-mail.php
```

Admins also get an **Admin** menu:

- **Invites**: make a link for one person or for a group (up to 50 uses), valid for 3, 7, 14 or 30 days. You can cancel links and see who joined with each one. Invites aren't emailed: you copy the link and send it yourself. A ready-made message comes with each link.
- **Members**: make someone a Moderator or Admin, pause an account (signs them out at once and keeps their posts), or create a one-time password reset link that lasts 2 days.
- **Boards**: add, rename, reorder and remove empty boards.

Moderators can pin, lock, edit and remove any post.

## Files

```
(repo root = Hostinger public_html; every push to main deploys there)
  html/community.html      public page: what the forum is, how to join, sign-in button
  html/forum.html          old address: forwards to community.html
  forum/                   the forum itself (PHP)
    index.php ...          one file per page
    assets/                forum.css, forum.js
    unsubscribe.php        the "turn off these emails" link at the bottom of each email
    private/               code libraries, database schema (blocked from the web)
      config.sample.php    copy this to make the settings file
      schema.sql           the database tables (setup.php creates them for you)
      upgrade.php          adds new tables and columns to an older database by itself after an update
      mailer.php           sends email through the community's mailbox (SMTP)
      notify.php           who gets which alert, and the email queue
      send-mail.php        optional cron job that sends waiting emails
```

## Turning on email alerts

1. In hPanel → Emails, create a mailbox such as `community@kaleiasmith.com` (the domain's email runs on Titan).
2. Add this to the settings file in `domains/kaleiasmith.com/kaleia-forum-config.php`, before the last `];`:

   ```php
   'mail' => [
       'from'      => 'community@kaleiasmith.com',
       'smtp_pass' => 'the mailbox password',
   ],
   ```

   The server settings default to Titan's (`smtp.titan.email`, port 465). `config.sample.php` lists the rest.
3. Sign in, open **My account**, and press **Send me a test email**. If something's wrong, the page shows what the mail server said.

## Putting it live on Hostinger (one time)

1. **Create a database** in hPanel → Websites → kaleiasmith.com → Databases. Note the database name, user and password.
2. **Make the settings file.** Copy `forum/private/config.sample.php`, fill in the database details, and set a long random `setup_key`. Save it in **one** of these places:
   - `domains/kaleiasmith.com/kaleia-forum-config.php`, one folder **above** `public_html`. This is where the live one is, because neither the web nor a Git deploy can reach it.
   - `public_html/forum/private/config.php`, which `private/.htaccess` blocks from the web. Don't use this one while the site deploys from Git.

   Never commit the filled-in file: this repo is public. `.gitignore` skips both names.
3. **Deploy** the repo (Hostinger deploys `main` into `public_html` on every push).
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
KF_CONFIG=/path/to/test-config.php php -S localhost:8080 -t .
```

Open http://localhost:8080/forum/setup.php.

## Ideas for later

- Phone (push) alerts.
- Private messages between members.
- Photo uploads in posts (to the photos R2 bucket).
- "New since your last visit" markers.
