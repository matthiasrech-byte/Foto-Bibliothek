<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$me = require_admin();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'invite') {
        $db->prepare('INSERT INTO invites (code, created_by, created_at) VALUES (?, ?, ?)')
            ->execute([bin2hex(random_bytes(16)), $me['id'], now()]);
        flash('Neuer Einladungslink erstellt. Schick ihn an genau eine Person.');
    } elseif ($action === 'revoke') {
        $db->prepare('DELETE FROM invites WHERE id = ? AND used_by IS NULL')->execute([(int)$_POST['id']]);
    } elseif ($action === 'password') {
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 8) {
            flash('Das Passwort muss mindestens 8 Zeichen haben.');
        } else {
            $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), (int)$_POST['id']]);
            flash('Passwort geändert.');
        }
    } elseif ($action === 'delete_user' && (int)$_POST['id'] !== (int)$me['id']) {
        // Fotos bleiben erhalten, nur das Konto wird entfernt
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('Konto gelöscht. Die Fotos bleiben erhalten.');
    }
    redirect('admin.php');
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
$base = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';

$invites = $db->query('SELECT id, code, created_at FROM invites WHERE used_by IS NULL ORDER BY id DESC')->fetchAll();
$users = $db->query('SELECT u.id, u.name, u.is_admin, u.created_at, (SELECT COUNT(*) FROM photos p WHERE p.user_id = u.id) AS n FROM users u ORDER BY u.name')->fetchAll();

page_header('Freunde');
?>
<h1>Freunde einladen</h1>
<p class="muted">Jeder Link funktioniert genau einmal.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="invite"><button>Neuen Einladungslink erstellen</button></form>
<?php if ($invites): ?>
<ul class="list">
  <?php foreach ($invites as $i): $link = $base . 'join.php?code=' . $i['code']; ?>
  <li>
    <input class="copy" readonly value="<?= h($link) ?>" onclick="this.select()">
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><button class="link">zurückziehen</button></form>
  </li>
  <?php endforeach ?>
</ul>
<?php endif ?>

<h1>Konten</h1>
<ul class="list">
  <?php foreach ($users as $u): ?>
  <li>
    <strong><?= h($u['name']) ?></strong><?= $u['is_admin'] ? ' (Admin)' : '' ?>
    <span class="muted"><?= (int)$u['n'] ?> Fotos</span>
    <details>
      <summary>verwalten</summary>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <input type="password" name="password" placeholder="Neues Passwort" minlength="8" required autocomplete="new-password"> <button>Passwort setzen</button></form>
      <?php if ((int)$u['id'] !== (int)$me['id']): ?>
      <form method="post" onsubmit="return confirm('Konto wirklich löschen? Die Fotos bleiben.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="danger">Konto löschen</button></form>
      <?php endif ?>
    </details>
  </li>
  <?php endforeach ?>
</ul>
<?php page_footer();
