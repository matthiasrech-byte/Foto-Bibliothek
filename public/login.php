<?php
require dirname(__DIR__) . '/app/bootstrap.php';

if (!users_exist()) {
    redirect('setup.php');
}
if (current_user()) {
    redirect('./');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $db = db();
    $db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([date('Y-m-d H:i:s', time() - 900)]);
    $st = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 10) {
        $error = 'Zu viele Versuche. Bitte in 15 Minuten nochmal.';
    } else {
        $st = $db->prepare('SELECT id, password_hash FROM users WHERE name = ?');
        $st->execute([trim((string)($_POST['name'] ?? ''))]);
        $u = $st->fetch();
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            login_user((int)$u['id']);
            redirect('./');
        }
        $db->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')->execute([$ip, now()]);
        $error = 'Name oder Passwort falsch.';
    }
}

page_header('Anmelden');
?>
<form method="post" class="box">
  <h1>Anmelden</h1>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif ?>
  <?= csrf_field() ?>
  <label>Name <input name="name" autocomplete="username" required autofocus value="<?= h($_POST['name'] ?? '') ?>"></label>
  <label>Passwort <input type="password" name="password" autocomplete="current-password" required></label>
  <button>Anmelden</button>
</form>
<?php page_footer();
