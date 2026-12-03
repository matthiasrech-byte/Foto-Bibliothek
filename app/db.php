<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(config('db_dsn'), config('db_user'), config('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Tabellen nur beim ersten Mal anlegen; danach merkt sich eine Marker-Datei das.
        $marker = rtrim(config('storage_dir'), '/') . '/.schema-v1';
        if (!is_file($marker)) {
            migrate($pdo);
            @file_put_contents($marker, now());
        }
    }
    return $pdo;
}

/** Legt die Tabellen an, falls sie fehlen. */
function migrate(PDO $pdo): void
{
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $suffix = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id $id,
        name VARCHAR(60) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        is_admin TINYINT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL
    )$suffix");

    $pdo->exec("CREATE TABLE IF NOT EXISTS invites (
        id $id,
        code VARCHAR(64) NOT NULL UNIQUE,
        created_by INT NOT NULL,
        created_at DATETIME NOT NULL,
        used_by INT NULL,
        used_at DATETIME NULL
    )$suffix");

    $pdo->exec("CREATE TABLE IF NOT EXISTS photos (
        id $id,
        user_id INT NOT NULL,
        file VARCHAR(64) NOT NULL,
        ext VARCHAR(8) NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        width INT NOT NULL DEFAULT 0,
        height INT NOT NULL DEFAULT 0,
        filesize INT NOT NULL DEFAULT 0,
        sha1 CHAR(40) NOT NULL,
        taken_at DATETIME NOT NULL,
        taken_from_exif TINYINT NOT NULL DEFAULT 0,
        year SMALLINT NOT NULL,
        uploaded_at DATETIME NOT NULL
    )$suffix");

    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id $id,
        ip VARCHAR(64) NOT NULL,
        attempted_at DATETIME NOT NULL
    )$suffix");

    // Indizes (IF NOT EXISTS kennt MySQL bei Indizes nicht, daher Fehler ignorieren)
    foreach ([
        'CREATE INDEX idx_photos_year ON photos (year, taken_at)',
        'CREATE INDEX idx_photos_sha1 ON photos (sha1)',
        'CREATE INDEX idx_login_ip ON login_attempts (ip, attempted_at)',
    ] as $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            // existiert schon
        }
    }
}

function users_exist(): bool
{
    return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}
