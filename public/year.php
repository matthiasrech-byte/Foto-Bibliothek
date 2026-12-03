<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_login();

$year = (int)($_GET['y'] ?? 0);
$st = db()->prepare('SELECT id, taken_at FROM photos WHERE year = ? ORDER BY taken_at, id');
$st->execute([$year]);
$photos = $st->fetchAll();
if (!$photos) {
    redirect('./');
}

const MONTHS = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

page_header((string)$year);
echo '<h1>' . $year . ' <small class="muted">' . count($photos) . ' Fotos</small></h1>';
$month = null;
foreach ($photos as $p) {
    $m = (int)substr($p['taken_at'], 5, 2);
    if ($m !== $month) {
        if ($month !== null) {
            echo '</div>';
        }
        echo '<h2>' . MONTHS[$m] . '</h2><div class="grid">';
        $month = $m;
    }
    echo '<a href="photo.php?id=' . (int)$p['id'] . '"><img src="media.php?id=' . (int)$p['id'] . '&amp;s=thumb" alt="" loading="lazy" width="400" height="400"></a>';
}
echo '</div>';
page_footer();
