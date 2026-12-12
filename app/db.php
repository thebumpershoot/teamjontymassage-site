<?php
defined('TJM') || exit;

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!has_config()) throw new RuntimeException('Missing configuration file.');
    $pdo = new PDO((string) cfg('db_dsn'), (string) cfg('db_user', ''), (string) cfg('db_pass', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (db_driver($pdo) === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function db_driver(?PDO $pdo = null): string
{
    return ($pdo ?? db())->getAttribute(PDO::ATTR_DRIVER_NAME);
}

/** Creates tables if they don't exist. Safe to run more than once. */
function db_migrate(): void
{
    $pdo = db();
    $mysql = db_driver($pdo) === 'mysql';
    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk = $mysql ? 'INT UNSIGNED' : 'INTEGER';
    $tail = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $tables = [
        "CREATE TABLE IF NOT EXISTS treatments (
            id $id,
            slug VARCHAR(60) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            duration_min SMALLINT NOT NULL,
            first_visit_min SMALLINT NULL,
            price_pence INT NOT NULL,
            summary VARCHAR(500) NOT NULL DEFAULT '',
            active TINYINT NOT NULL DEFAULT 1,
            bookable TINYINT NOT NULL DEFAULT 1,
            sort_order SMALLINT NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS bookings (
            id $id,
            ref CHAR(8) NOT NULL UNIQUE,
            source VARCHAR(20) NOT NULL DEFAULT 'website',
            status VARCHAR(20) NOT NULL DEFAULT 'requested',
            treatment_id $fk NULL,
            treatment_name VARCHAR(120) NOT NULL,
            price_pence INT NOT NULL DEFAULT 0,
            duration_min SMALLINT NOT NULL DEFAULT 60,
            client_name VARCHAR(100) NOT NULL,
            client_email VARCHAR(150) NOT NULL DEFAULT '',
            client_phone VARCHAR(30) NOT NULL DEFAULT '',
            first_visit TINYINT NOT NULL DEFAULT 0,
            preferred_date DATE NULL,
            preferred_time VARCHAR(20) NOT NULL DEFAULT '',
            start_at DATETIME NULL,
            message_enc TEXT NULL,
            notes_enc TEXT NULL,
            consent_at DATETIME NULL,
            ip_hash CHAR(64) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS booking_events (
            id $id,
            booking_id $fk NOT NULL,
            at DATETIME NOT NULL,
            action VARCHAR(40) NOT NULL,
            detail VARCHAR(255) NOT NULL DEFAULT ''
        )$tail",
        "CREATE TABLE IF NOT EXISTS admins (
            id $id,
            email VARCHAR(150) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL DEFAULT '',
            password_hash VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            last_login_at DATETIME NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS meta (
            k VARCHAR(40) NOT NULL PRIMARY KEY,
            v VARCHAR(255) NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS content_plans (
            id $id,
            slug VARCHAR(80) NOT NULL UNIQUE,
            title VARCHAR(200) NOT NULL,
            intro TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            feedback TEXT NULL,
            feedback_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS content_posts (
            id $id,
            plan_id $fk NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            phase VARCHAR(200) NOT NULL DEFAULT '',
            post_date DATE NULL,
            format VARCHAR(200) NOT NULL DEFAULT '',
            topic VARCHAR(300) NOT NULL DEFAULT '',
            purpose TEXT NULL,
            caption TEXT NULL,
            hashtags TEXT NULL,
            notes TEXT NULL,
            review_status VARCHAR(20) NOT NULL DEFAULT 'pending',
            client_comment TEXT NULL,
            reviewed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS content_media (
            id $id,
            post_id $fk NOT NULL,
            file VARCHAR(200) NOT NULL,
            mime VARCHAR(80) NOT NULL,
            original_name VARCHAR(200) NOT NULL DEFAULT '',
            bytes INT NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS availability_hours (
            id $id,
            weekday TINYINT NOT NULL,
            start_time CHAR(5) NOT NULL,
            end_time CHAR(5) NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS availability_days (
            id $id,
            day DATE NOT NULL,
            start_time CHAR(5) NOT NULL,
            end_time CHAR(5) NOT NULL,
            note VARCHAR(200) NOT NULL DEFAULT ''
        )$tail",
        "CREATE TABLE IF NOT EXISTS time_off (
            id $id,
            start_at DATETIME NOT NULL,
            end_at DATETIME NOT NULL,
            reason VARCHAR(200) NOT NULL DEFAULT '',
            source VARCHAR(20) NOT NULL DEFAULT 'manual',
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS throttle (
            id $id,
            bucket VARCHAR(20) NOT NULL,
            key_hash CHAR(64) NOT NULL,
            at DATETIME NOT NULL
        )$tail",
    ];
    foreach ($tables as $sql) $pdo->exec($sql);

    $indexes = [
        ['bookings', 'idx_bookings_status', 'status'],
        ['bookings', 'idx_bookings_start', 'start_at'],
        ['bookings', 'idx_bookings_pref', 'preferred_date'],
        ['booking_events', 'idx_events_booking', 'booking_id'],
        ['throttle', 'idx_throttle', 'bucket, key_hash, at'],
        ['content_posts', 'idx_cposts_plan', 'plan_id, sort_order'],
        ['content_media', 'idx_cmedia_post', 'post_id, sort_order'],
        ['time_off', 'idx_timeoff', 'start_at, end_at'],
        ['availability_days', 'idx_availdays', 'day'],
    ];
    foreach ($indexes as [$t, $name, $cols]) {
        try {
            $pdo->exec($mysql ? "CREATE INDEX $name ON $t ($cols)" : "CREATE INDEX IF NOT EXISTS $name ON $t ($cols)");
        } catch (PDOException $e) {
            // index already exists (MySQL has no IF NOT EXISTS for indexes)
        }
    }
}

const TJM_SCHEMA_VERSION = '3';

/** Runs migrations once after an update that adds tables. Cheap on every other request. */
function ensure_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $v = db()->query("SELECT v FROM meta WHERE k = 'schema'")->fetchColumn();
        if ($v === TJM_SCHEMA_VERSION) return;
    } catch (Throwable $e) {
        // meta table missing: older install
    }
    db_migrate();
    if (function_exists('seed_availability')) seed_availability();
    db()->prepare('DELETE FROM meta WHERE k = ?')->execute(['schema']);
    db()->prepare('INSERT INTO meta (k, v) VALUES (?, ?)')->execute(['schema', TJM_SCHEMA_VERSION]);
}
