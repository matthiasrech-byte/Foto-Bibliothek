<?php
// Einladungslink: join.php?code=...
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/account.php';

$code = (string)($_GET['code'] ?? '');
$st = db()->prepare('SELECT id FROM invites WHERE code = ? AND used_by IS NULL');
$st->execute([$code]);
$inviteId = $code !== '' ? $st->fetchColumn() : false;

if (!$inviteId) {
    page_header('Einladung');
    echo '<div class="box"><h1>Einladung ungültig</h1><p class="muted">Der Link wurde schon benutzt oder ist falsch. Frag nach einem neuen.</p><p><a href="login.php">Zur Anmeldung</a></p></div>';
    page_footer();
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$id, $error] = create_user((string)($_POST['name'] ?? ''), (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''), false);
    if ($id) {
        db()->prepare('UPDATE invites SET used_by = ?, used_at = ? WHERE id = ?')->execute([$id, now(), $inviteId]);
        login_user($id);
        flash('Willkommen!');
        redirect('./');
    }
}

page_header('Einladung');
?>
<form method="post" class="box">
  <h1>Du bist eingeladen</h1>
  <p class="muted">Leg dir ein Konto an, um die Fotos zu sehen und eigene hochzuladen.</p>
  <?php account_form('Konto anlegen', $error) ?>
</form>
<?php page_footer();
