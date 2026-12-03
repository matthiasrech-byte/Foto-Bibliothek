# Berlin Besties Forever

Fotobibliothek für Freunde.

Private, schlichte Foto-Website für eine kleine Gruppe. Freunde laden Fotos vom Handy hoch, die Fotos werden nach Jahren (und darin nach Monaten) sortiert.

- Login nur per Einladungslink, keine öffentliche Registrierung
- Mehrere Fotos auf einmal hochladen, auch vom Handy; doppelte Fotos werden erkannt
- Jahr aus dem Aufnahmedatum (EXIF), sonst Dateidatum vom Handy, sonst Upload-Datum; Datum lässt sich pro Foto korrigieren
- Vorschaubilder werden beim Hochladen erzeugt, Originale lassen sich herunterladen
- Fotos liegen außerhalb des öffentlichen Ordners und sind nur mit Login erreichbar
- Reines PHP + MySQL, läuft auf Ionos Webhosting ohne Zusatzsoftware

## Ordner

```
app/        PHP-Logik (nicht öffentlich)
public/     Web-Root: die (Sub-)Domain zeigt hierhin
storage/    Originale, Vorschaubilder, Sessions (wird auf dem Server angelegt, nie committet)
config.php  Zugangsdaten (wird beim Deploy aus den GitHub-Secrets erzeugt, nie committet)
```

## Einrichtung bei Ionos (einmalig)

### 1. Datenbank anlegen

1. Ionos-Login → **Hosting** → **Datenbanken** → **Datenbank anlegen** → MySQL (8.x).
2. Beschreibung z. B. „Fotos“, ein Passwort vergeben.
3. Danach stehen dort **Hostname** (z. B. `db5001234567.hosting-data.io`), **Datenbankname** (`dbs1234567`) und **Benutzername** (`dbu1234567`). Die brauchst du für die Secrets.

Tabellen musst du nicht anlegen, das macht die App beim ersten Aufruf selbst.

### 2. SFTP-Zugang

**Hosting** → **SFTP & SSH**: dort stehen **Server** (z. B. `access-5012345678.webspace-host.com`) und **Benutzername**. Lege bei Bedarf einen eigenen SFTP-Benutzer mit Passwort an.

### 3. Domain oder Subdomain

Entweder eine eigene Domain (z. B. `berlinbestiesforever.de`, im Webhosting-Paket meist inklusive) oder eine Subdomain einer vorhandenen Domain (z. B. `fotos.deine-domain.de`).

1. **Domains & SSL** → Domain registrieren bzw. bei einer vorhandenen Domain **Subdomain hinzufügen**.
2. Bei der (Sub-)Domain **Ziel/Verwendung** → **Webspace** → Verzeichnis **`/foto-bibliothek/public`** (den Ordner legt der erste Deploy an; notfalls vorher per SFTP anlegen).
3. **SSL-Zertifikat** für die (Sub-)Domain aktivieren. Die Seite leitet automatisch auf `https://` um.
4. Unter **Hosting** → **PHP-Version** mindestens **PHP 8.1** einstellen (8.3 empfohlen).

### 4. Secrets in GitHub eintragen

Im Repository: **Settings** → **Secrets and variables** → **Actions** → **New repository secret**:

| Secret          | Inhalt                                   | Beispiel                                   |
|-----------------|------------------------------------------|--------------------------------------------|
| `SFTP_HOST`     | SFTP-Server                              | `access-5012345678.webspace-host.com`      |
| `SFTP_USER`     | SFTP-Benutzername                        | `u12345678`                                |
| `SFTP_PASSWORD` | SFTP-Passwort                            |                                            |
| `SFTP_PATH`     | Zielordner auf dem Webspace              | `/foto-bibliothek`                         |
| `DB_HOST`       | Datenbank-Hostname                       | `db5001234567.hosting-data.io`             |
| `DB_NAME`       | Datenbankname                            | `dbs1234567`                               |
| `DB_USER`       | Datenbank-Benutzer                       | `dbu1234567`                               |
| `DB_PASSWORD`   | Datenbank-Passwort                       |                                            |

Optional unter **Variables** (nicht Secrets): `SITE_TITLE`, der Titel oben links (Standard: „Berlin Besties Forever“).

`SFTP_PATH` darf nicht `/` sein, damit deine anderen Websites auf dem Webspace nie berührt werden. Der Deploy lädt nur `app/`, `public/` und `config.php` hoch und löscht nichts auf dem Server.

### 5. Deploy

Jeder Push auf `main` startet den Deploy (**Actions** → „Deploy zu Ionos“). Manuell geht es dort über **Run workflow**. Solange Secrets fehlen, wird der Deploy mit einer Warnung übersprungen.

### 6. Erster Aufruf

1. `https://berlinbestiesforever.de` (bzw. deine Subdomain) öffnen → du landest auf der **Einrichtung** und legst dein Admin-Konto an.
2. Oben auf **Freunde** → **Neuen Einladungslink erstellen** → Link an genau eine Person schicken. Jeder Link funktioniert einmal.
3. Unter **Freunde** kannst du auch Passwörter zurücksetzen und Konten entfernen.

## Lokal ausprobieren

```bash
cp config.example.php config.php
# in config.php für einen schnellen Test:  'db_dsn' => 'sqlite:' . __DIR__ . '/storage/test.sqlite', 'db_user' => null, 'db_pass' => null,
php -S localhost:8000 -t public
```

Benötigt PHP 8.1+ mit den Erweiterungen `gd`, `exif` und `pdo_mysql` (bzw. `pdo_sqlite` lokal).

## Hinweise

- **Repository öffentlich?** Im Code stehen keine Zugangsdaten und keine Fotos. Du kannst das Repository trotzdem wieder auf privat stellen, sobald die Claude-GitHub-App Zugriff darauf hat.
- **Backups:** Fotos liegen nur auf dem Webspace unter `/foto-bibliothek/storage`. Ionos sichert den Webspace, eine eigene Kopie (SFTP-Download des `storage`-Ordners plus Datenbank-Export) schadet trotzdem nicht.
- **Ortsdaten:** Originale werden unverändert gespeichert, inklusive GPS-Daten aus dem Handy. Sichtbar ist das nur für eingeloggte Freunde, die das Original herunterladen.
