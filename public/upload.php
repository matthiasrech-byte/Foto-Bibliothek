<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$me = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    @set_time_limit(120);
    $files = [];
    if (isset($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
        foreach ($_FILES['photos']['name'] as $i => $n) {
            $files[] = array_combine(array_keys($_FILES['photos']), array_column($_FILES['photos'], $i));
        }
    }
    $mtimes = (array)($_POST['mtime'] ?? []);
    $results = [];
    foreach ($files as $i => $f) {
        $results[] = store_upload($f, (int)$me['id'], isset($mtimes[$i]) ? (int)$mtimes[$i] : null);
    }
    // Leere $_FILES bei zu großem Request (post_max_size überschritten)
    if (!$files) {
        $results[] = ['ok' => false, 'error' => 'Keine Datei angekommen (evtl. zu groß für den Server).'];
    }

    if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        header('Content-Type: application/json');
        echo json_encode($results);
        exit;
    }
    $ok = count(array_filter($results, fn($r) => $r['ok']));
    $errors = array_column(array_filter($results, fn($r) => !$r['ok']), 'error');
    flash("$ok Foto(s) hochgeladen." . ($errors ? ' Fehler: ' . implode(' ', $errors) : ''));
    redirect('upload.php');
}

$maxIni = min(ini_bytes(ini_get('upload_max_filesize')), ini_bytes(ini_get('post_max_size')));
$maxMb = min((int)config('max_upload_mb'), (int)floor($maxIni / 1048576));

function ini_bytes(string $v): int
{
    $n = (int)$v;
    return match (strtoupper(substr(trim($v), -1))) {
        'G' => $n * 1073741824,
        'M' => $n * 1048576,
        'K' => $n * 1024,
        default => $n,
    } ?: PHP_INT_MAX;
}

page_header('Hochladen');
?>
<h1>Fotos hochladen</h1>
<form id="upload" method="post" enctype="multipart/form-data" class="box" data-max="<?= $maxMb ?>">
  <?= csrf_field() ?>
  <label class="drop">
    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
    <span>Fotos auswählen</span>
  </label>
  <p class="muted">JPG, PNG oder WebP, bis <?= $maxMb ?> MB pro Foto. Das Jahr wird aus dem Aufnahmedatum gelesen. Doppelte Fotos werden übersprungen.</p>
  <button>Hochladen</button>
  <div id="progress" hidden>
    <progress max="100" value="0"></progress>
    <p id="status"></p>
    <ul id="errors" class="errors"></ul>
  </div>
</form>
<script src="assets/upload.js?v=1"></script>
<?php page_footer();
