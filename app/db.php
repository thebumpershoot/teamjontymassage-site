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
    ];
    foreach ($indexes as [$t, $name, $cols]) {
        try {
            $pdo->exec($mysql ? "CREATE INDEX $name ON $t ($cols)" : "CREATE INDEX IF NOT EXISTS $name ON $t ($cols)");
        } catch (PDOException $e) {
            // index already exists (MySQL has no IF NOT EXISTS for indexes)
        }
    }
}
