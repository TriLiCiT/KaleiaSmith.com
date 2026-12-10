<?php
/*
 * Brings an older database up to date, once, the first time a page loads after an update.
 * setup.php builds new databases from schema.sql, which already has everything below.
 */
declare(strict_types=1);

function kf_upgrade_schema(): void
{
    try {
        $version = (int) (kf_value("SELECT value FROM kf_meta WHERE name = 'schema_version'") ?? 0);
    } catch (PDOException $e) {
        return; // no tables yet: setup.php hasn't run
    }
    if ($version >= KF_SCHEMA_VERSION || $version === 0) {
        return;
    }
    // Only one page at a time does the upgrade; any other waits for it.
    if ((int) kf_value("SELECT GET_LOCK('kf_schema_upgrade', 20)") !== 1) {
        return;
    }
    try {
        $version = (int) kf_value("SELECT value FROM kf_meta WHERE name = 'schema_version'");
        if ($version < 2) {
            kf_upgrade_to_2();
        }
        kf_q('REPLACE INTO kf_meta (name, value) VALUES (?, ?)', ['schema_version', (string) KF_SCHEMA_VERSION]);
    } finally {
        kf_value("SELECT RELEASE_LOCK('kf_schema_upgrade')");
    }
}

/** Version 2: alert emails (each member's email choices, followed topics, the email queue). */
function kf_upgrade_to_2(): void
{
    foreach (['email_replies', 'email_topics', 'email_members'] as $column) {
        if (!kf_column_exists('kf_users', $column)) {
            kf_db()->exec('ALTER TABLE kf_users ADD COLUMN ' . $column . ' TINYINT(1) NOT NULL DEFAULT 1');
        }
    }
    // The CREATE TABLE statements for the new tables are at the end of schema.sql.
    $sql = (string) file_get_contents(KF_PRIVATE . '/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    foreach (preg_split('/;\s*(\n|$)/', $sql) ?: [] as $statement) {
        if (preg_match('/^\s*CREATE TABLE IF NOT EXISTS (kf_follows|kf_mail_queue)\b/', $statement)) {
            kf_db()->exec($statement);
        }
    }
    // Everyone follows the topics they started or replied to before alerts existed.
    kf_q('INSERT IGNORE INTO kf_follows (user_id, topic_id, created_at) SELECT DISTINCT user_id, topic_id, ? FROM kf_posts', [kf_now()]);
}

function kf_column_exists(string $table, string $column): bool
{
    return (int) kf_value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [$table, $column]) > 0;
}
