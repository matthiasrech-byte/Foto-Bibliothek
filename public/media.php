<?php
// Liefert Fotos nur an eingeloggte Nutzer aus. s = thumb | medium | original
require dirname(__DIR__) . '/app/bootstrap.php';
if (!current_user()) {
    http_response_code(403);
    exit;
}
session_write_close(); // Session nicht blockieren, damit viele Bilder parallel laden

$st = db()->prepare('SELECT file, ext, original_name FROM photos WHERE id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    exit;
}

$size = $_GET['s'] ?? 'thumb';
if ($size === 'original') {
    $path = storage_path('originals', $p['file'], $p['ext']);
    $type = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$p['ext']] ?? 'application/octet-stream';
} else {
    $path = storage_path($size === 'medium' ? 'medium' : 'thumbs', $p['file']);
    $type = 'image/jpeg';
}
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$etag = '"' . $p['file'] . '-' . $size . '"';
header('Cache-Control: private, max-age=31536000, immutable');
header('ETag: ' . $etag);
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: ' . $type);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
if ($size === 'original') {
    $fn = preg_replace('/[^\w.\- ]+/u', '_', $p['original_name']) ?: ('foto.' . $p['ext']);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $fn) . '"; filename*=UTF-8\'\'' . rawurlencode($p['original_name']));
}
readfile($path);
