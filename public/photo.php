<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$me = require_login();
$db = db();

$st = $db->prepare('SELECT p.*, u.name AS uploader FROM photos p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?');
$st->execute([(int)($_GET['id'] ?? $_POST['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) {
    redirect('./');
}
$canEdit = $me['is_admin'] || (int)$p['user_id'] === (int)$me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    check_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $db->prepare('DELETE FROM photos WHERE id = ?')->execute([$p['id']]);
        delete_photo_files($p);
        flash('Foto gelöscht.');
        redirect('year.php?y=' . (int)$p['year']);
    }
    if (($_POST['action'] ?? '') === 'date' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['date'] ?? ''))) {
        // Datum korrigieren (z. B. wenn ein Foto ohne Aufnahmedatum im falschen Jahr landet)
        $taken = $_POST['date'] . substr($p['taken_at'], 10);
        $db->prepare('UPDATE photos SET taken_at = ?, year = ?, taken_from_exif = 1 WHERE id = ?')->execute([$taken, (int)substr($taken, 0, 4), $p['id']]);
        redirect('photo.php?id=' . (int)$p['id']);
    }
}

// Vorheriges / nächstes Foto im selben Jahr (gleiche Sortierung wie im Raster)
$prev = $db->prepare('SELECT id FROM photos WHERE year = ? AND (taken_at < ? OR (taken_at = ? AND id < ?)) ORDER BY taken_at DESC, id DESC LIMIT 1');
$prev->execute([$p['year'], $p['taken_at'], $p['taken_at'], $p['id']]);
$prevId = $prev->fetchColumn();
$next = $db->prepare('SELECT id FROM photos WHERE year = ? AND (taken_at > ? OR (taken_at = ? AND id > ?)) ORDER BY taken_at, id LIMIT 1');
$next->execute([$p['year'], $p['taken_at'], $p['taken_at'], $p['id']]);
$nextId = $next->fetchColumn();

$date = date('d.m.Y, H:i', strtotime($p['taken_at']));
page_header($date);
?>
<div class="photo">
  <nav class="pager">
    <a href="year.php?y=<?= (int)$p['year'] ?>">← <?= (int)$p['year'] ?></a>
    <span>
      <?php if ($prevId): ?><a id="prev" href="photo.php?id=<?= (int)$prevId ?>">‹ zurück</a><?php endif ?>
      <?php if ($nextId): ?><a id="next" href="photo.php?id=<?= (int)$nextId ?>">weiter ›</a><?php endif ?>
    </span>
  </nav>
  <img id="pic" src="media.php?id=<?= (int)$p['id'] ?>&amp;s=medium" alt="">
  <p class="meta">
    <?= h($date) ?><?= $p['taken_from_exif'] ? '' : ' <span class="muted">(Datum geschätzt)</span>' ?>
    · von <?= h($p['uploader'] ?? 'gelöschtem Konto') ?>
    · <a href="media.php?id=<?= (int)$p['id'] ?>&amp;s=original">Original herunterladen</a>
    <span class="muted">(<?= $p['filesize'] >= 1048576 ? number_format($p['filesize'] / 1048576, 1, ',', '') . ' MB' : max(1, round($p['filesize'] / 1024)) . ' KB' ?>)</span>
  </p>
  <?php if ($canEdit): ?>
  <details class="edit">
    <summary>bearbeiten</summary>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="date">
      <label>Aufnahmedatum <input type="date" name="date" value="<?= h(substr($p['taken_at'], 0, 10)) ?>" required></label> <button>Speichern</button></form>
    <form method="post" onsubmit="return confirm('Foto wirklich löschen?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete"><button class="danger">Foto löschen</button></form>
  </details>
  <?php endif ?>
</div>
<script>
// Pfeiltasten und Wischen zum Blättern
(function () {
  var go = function (id) { var a = document.getElementById(id); if (a) location.href = a.href; };
  document.addEventListener('keydown', function (e) {
    if (e.target.tagName === 'INPUT') return;
    if (e.key === 'ArrowLeft') go('prev');
    if (e.key === 'ArrowRight') go('next');
  });
  var x = null, pic = document.getElementById('pic');
  pic.addEventListener('touchstart', function (e) { x = e.touches.length === 1 ? e.touches[0].clientX : null; }, {passive: true});
  pic.addEventListener('touchend', function (e) {
    if (x === null) return;
    var dx = e.changedTouches[0].clientX - x;
    if (Math.abs(dx) > 60) go(dx > 0 ? 'prev' : 'next');
    x = null;
  });
})();
</script>
<?php page_footer();
