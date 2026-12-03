<?php
// Vorlage: als config.php kopieren und ausfüllen.
// config.php steht in .gitignore und wird NIE committet.
// Beim Deploy per GitHub Actions wird config.php automatisch aus den Repo-Secrets erzeugt.

return [
    // Datenbank (Ionos: Hosting > Datenbanken > MySQL)
    'db_dsn'  => 'mysql:host=DB-HOST.hosting-data.io;dbname=dbsXXXXXXX;charset=utf8mb4',
    'db_user' => 'dbuXXXXXXX',
    'db_pass' => 'PASSWORT',

    // Titel oben auf der Seite
    'site_title' => 'Berlin Besties Forever',

    // Ordner für Originale und Vorschaubilder (muss außerhalb von public/ liegen)
    'storage_dir' => __DIR__ . '/storage',

    // Maximale Dateigröße pro Foto in MB
    'max_upload_mb' => 40,
];
