-- Kaleia's Community Forum: database tables (MySQL / MariaDB).
-- setup.php runs this for you. You can also paste it into phpMyAdmin.
-- All times are stored in UTC. Every table name starts with kf_ so the forum
-- can share a database with other things without clashing.

CREATE TABLE IF NOT EXISTS kf_meta (
  name VARCHAR(64) NOT NULL PRIMARY KEY,
  value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  display_name VARCHAR(60) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(16) NOT NULL DEFAULT 'member',
  relation VARCHAR(120) NOT NULL DEFAULT '',
  bio TEXT NULL,
  invite_id INT UNSIGNED NULL,
  is_disabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  last_seen_at DATETIME NULL,
  email_replies TINYINT(1) NOT NULL DEFAULT 1,
  email_topics TINYINT(1) NOT NULL DEFAULT 1,
  email_members TINYINT(1) NOT NULL DEFAULT 1,
  push_replies TINYINT(1) NOT NULL DEFAULT 1,
  push_topics TINYINT(1) NOT NULL DEFAULT 1,
  push_members TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_kf_users_email (email),
  UNIQUE KEY uq_kf_users_name (display_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_sessions (
  token_hash CHAR(64) NOT NULL PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  KEY ix_kf_sessions_user (user_id),
  KEY ix_kf_sessions_expires (expires_at),
  CONSTRAINT fk_kf_sessions_user FOREIGN KEY (user_id) REFERENCES kf_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_invites (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL,
  label VARCHAR(120) NOT NULL DEFAULT '',
  email VARCHAR(190) NULL,
  max_uses SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  use_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  UNIQUE KEY uq_kf_invites_token (token_hash),
  CONSTRAINT fk_kf_invites_creator FOREIGN KEY (created_by) REFERENCES kf_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  UNIQUE KEY uq_kf_resets_token (token_hash),
  CONSTRAINT fk_kf_resets_user FOREIGN KEY (user_id) REFERENCES kf_users (id) ON DELETE CASCADE,
  CONSTRAINT fk_kf_resets_creator FOREIGN KEY (created_by) REFERENCES kf_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_boards (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_topics (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  board_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  reply_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  last_post_at DATETIME NOT NULL,
  last_post_user_id INT UNSIGNED NULL,
  KEY ix_kf_topics_board (board_id, is_pinned, last_post_at),
  KEY ix_kf_topics_recent (last_post_at),
  KEY ix_kf_topics_user (user_id),
  CONSTRAINT fk_kf_topics_board FOREIGN KEY (board_id) REFERENCES kf_boards (id),
  CONSTRAINT fk_kf_topics_user FOREIGN KEY (user_id) REFERENCES kf_users (id),
  CONSTRAINT fk_kf_topics_last_user FOREIGN KEY (last_post_user_id) REFERENCES kf_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_posts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  topic_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  edited_at DATETIME NULL,
  KEY ix_kf_posts_topic (topic_id, id),
  KEY ix_kf_posts_user (user_id, id),
  CONSTRAINT fk_kf_posts_topic FOREIGN KEY (topic_id) REFERENCES kf_topics (id) ON DELETE CASCADE,
  CONSTRAINT fk_kf_posts_user FOREIGN KEY (user_id) REFERENCES kf_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  KEY ix_kf_attempts_ip (ip, created_at),
  KEY ix_kf_attempts_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Added in schema version 2 (alert emails). upgrade.php adds these to older databases by itself.

CREATE TABLE IF NOT EXISTS kf_follows (
  user_id INT UNSIGNED NOT NULL,
  topic_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  emailed_at DATETIME NULL,
  PRIMARY KEY (user_id, topic_id),
  KEY ix_kf_follows_topic (topic_id),
  CONSTRAINT fk_kf_follows_user FOREIGN KEY (user_id) REFERENCES kf_users (id) ON DELETE CASCADE,
  CONSTRAINT fk_kf_follows_topic FOREIGN KEY (topic_id) REFERENCES kf_topics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kf_mail_queue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body_text MEDIUMTEXT NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  unsubscribe_url VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  send_after DATETIME NOT NULL,
  claim CHAR(16) NULL,
  claimed_until DATETIME NULL,
  sent_at DATETIME NULL,
  failed_at DATETIME NULL,
  tries TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NOT NULL DEFAULT '',
  KEY ix_kf_mail_waiting (sent_at, failed_at, send_after),
  KEY ix_kf_mail_claim (claim),
  CONSTRAINT fk_kf_mail_user FOREIGN KEY (user_id) REFERENCES kf_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Added in schema version 3 (phone alerts): one row per phone or browser that turned alerts on.

CREATE TABLE IF NOT EXISTS kf_push_subscriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  endpoint_hash CHAR(64) NOT NULL,
  endpoint VARCHAR(700) NOT NULL,
  p256dh VARCHAR(120) NOT NULL,
  auth VARCHAR(40) NOT NULL,
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  last_used_at DATETIME NULL,
  fail_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_kf_push_endpoint (endpoint_hash),
  KEY ix_kf_push_user (user_id),
  CONSTRAINT fk_kf_push_user FOREIGN KEY (user_id) REFERENCES kf_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
