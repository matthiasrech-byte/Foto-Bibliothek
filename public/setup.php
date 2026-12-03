<?php
// Einmalige Einrichtung: legt den ersten Nutzer (Admin) an.
// Funktioniert nur, solange es noch keinen Nutzer gibt.
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/account.php';

if (users_exist()) {
    redirect('./');
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$id, $error] = create_user((string)($_POST['name'] ?? ''), (string)($_POST['password'] ?? ''), (string)($_POST['password2'] ?? ''), true);
    if ($id) {
        login_user($id);
        flash('Willkommen! Lade unter „Freunde“ deine Freunde ein.');
        redirect('./');
    }
}

page_header('Einrichtung');
?>
<form method="post" class="box">
  <h1>Einrichtung</h1>
  <p class="muted">Lege dein Admin-Konto an. Danach kannst du Freunde per Link einladen.</p>
  <?php account_form('Konto anlegen', $error) ?>
</form>
<?php page_footer();
