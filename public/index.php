<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_login();

$years = db()->query('SELECT year, COUNT(*) AS n, MAX(id) AS cover FROM photos GROUP BY year ORDER BY year DESC')->fetchAll();

page_header();
if (!$years): ?>
  <div class="empty">
    <p>Noch keine Fotos.</p>
    <p><a class="button" href="upload.php">Erste Fotos hochladen</a></p>
  </div>
<?php else: ?>
  <div class="years">
  <?php foreach ($years as $y): ?>
    <a class="year" href="year.php?y=<?= (int)$y['year'] ?>">
      <img src="media.php?id=<?= (int)$y['cover'] ?>&amp;s=thumb" alt="" loading="lazy">
      <span><?= (int)$y['year'] ?> <small><?= (int)$y['n'] ?></small></span>
    </a>
  <?php endforeach ?>
  </div>
<?php endif;
page_footer();
