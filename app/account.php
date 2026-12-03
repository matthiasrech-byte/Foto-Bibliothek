<?php
declare(strict_types=1);

/** Prüft Name/Passwort und legt den Nutzer an. Gibt [id, null] oder [null, Fehler] zurück. */
function create_user(string $name, string $pw, string $pw2, bool $admin): array
{
    $name = trim($name);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        return [null, 'Der Name muss 2 bis 60 Zeichen lang sein.'];
    }
    if (strlen($pw) < 8) {
        return [null, 'Das Passwort muss mindestens 8 Zeichen haben.'];
    }
    if ($pw !== $pw2) {
        return [null, 'Die Passwörter stimmen nicht überein.'];
    }
    $st = db()->prepare('SELECT 1 FROM users WHERE name = ?');
    $st->execute([$name]);
    if ($st->fetch()) {
        return [null, 'Diesen Namen gibt es schon.'];
    }
    db()->prepare('INSERT INTO users (name, password_hash, is_admin, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$name, password_hash($pw, PASSWORD_DEFAULT), $admin ? 1 : 0, now()]);
    return [(int)db()->lastInsertId(), null];
}

function account_form(string $button, ?string $error): void
{ ?>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif ?>
  <?= csrf_field() ?>
  <label>Dein Name <input name="name" autocomplete="username" required maxlength="60" value="<?= h($_POST['name'] ?? '') ?>"></label>
  <label>Passwort (mind. 8 Zeichen) <input type="password" name="password" autocomplete="new-password" required minlength="8"></label>
  <label>Passwort wiederholen <input type="password" name="password2" autocomplete="new-password" required minlength="8"></label>
  <button><?= h($button) ?></button>
<?php }
