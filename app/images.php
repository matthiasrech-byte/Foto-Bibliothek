<?php
declare(strict_types=1);

const THUMB_SIZE = 400;    // quadratische Vorschau im Raster
const MEDIUM_SIZE = 1800;  // Ansicht auf der Fotoseite (längste Kante)

const ALLOWED_TYPES = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG => 'png',
    IMAGETYPE_WEBP => 'webp',
];

function storage_path(string $kind, string $file, string $ext = 'jpg'): string
{
    // Unterordner nach den ersten 2 Zeichen, damit kein Ordner riesig wird
    return rtrim(config('storage_dir'), '/') . "/$kind/" . substr($file, 0, 2) . "/$file.$ext";
}

/**
 * Speichert ein hochgeladenes Foto, erzeugt Vorschaubilder und legt den DB-Eintrag an.
 * Gibt ['ok' => true, 'id' => ..] oder ['ok' => false, 'error' => '..'] zurück.
 */
function store_upload(array $f, int $userId, ?int $clientMtimeMs = null): array
{
    $name = (string)($f['name'] ?? 'foto');
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $msg = match ($f['error'] ?? null) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Datei ist zu groß für den Server.',
            UPLOAD_ERR_PARTIAL => 'Upload abgebrochen.',
            UPLOAD_ERR_NO_FILE => 'Keine Datei.',
            default => 'Upload fehlgeschlagen.',
        };
        return ['ok' => false, 'error' => "$name: $msg"];
    }
    $tmp = $f['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => "$name: Ungültiger Upload."];
    }
    if (filesize($tmp) > config('max_upload_mb') * 1024 * 1024) {
        return ['ok' => false, 'error' => "$name: Größer als " . config('max_upload_mb') . ' MB.'];
    }

    $info = @getimagesize($tmp);
    if (!$info || !isset(ALLOWED_TYPES[$info[2]])) {
        return ['ok' => false, 'error' => "$name: Kein unterstütztes Bild (JPG, PNG, WebP)."];
    }
    $ext = ALLOWED_TYPES[$info[2]];

    $sha1 = sha1_file($tmp);
    $st = db()->prepare('SELECT id FROM photos WHERE sha1 = ? LIMIT 1');
    $st->execute([$sha1]);
    if ($dup = $st->fetchColumn()) {
        return ['ok' => true, 'id' => (int)$dup, 'duplicate' => true];
    }

    [$takenAt, $fromExif, $orientation] = read_exif($tmp, $info[2]);
    if (!$takenAt && $clientMtimeMs) {
        // Fallback: Änderungsdatum der Datei auf dem Handy (meist = Aufnahmezeit)
        $ts = intdiv($clientMtimeMs, 1000);
        if ($ts > 946684800 && $ts < time() + 86400) {
            $takenAt = date('Y-m-d H:i:s', $ts);
        }
    }
    $takenAt = $takenAt ?: now();

    $file = bin2hex(random_bytes(16));
    $orig = storage_path('originals', $file, $ext);
    @mkdir(dirname($orig), 0755, true);
    if (!move_uploaded_file($tmp, $orig)) {
        return ['ok' => false, 'error' => "$name: Konnte Datei nicht speichern."];
    }

    try {
        [$w, $h] = make_derivatives($orig, $info[2], $orientation, $file);
    } catch (Throwable $e) {
        @unlink($orig);
        return ['ok' => false, 'error' => "$name: Bild konnte nicht verarbeitet werden (zu groß?)."];
    }

    $st = db()->prepare('INSERT INTO photos (user_id, file, ext, original_name, width, height, filesize, sha1, taken_at, taken_from_exif, year, uploaded_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $st->execute([
        $userId, $file, $ext, mb_substr(basename($name), 0, 255), $w, $h, filesize($orig), $sha1,
        $takenAt, $fromExif ? 1 : 0, (int)substr($takenAt, 0, 4), now(),
    ]);
    return ['ok' => true, 'id' => (int)db()->lastInsertId()];
}

/** @return array{0: ?string, 1: bool, 2: int} [Aufnahmedatum, aus EXIF?, Orientation] */
function read_exif(string $path, int $type): array
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return [null, false, 1];
    }
    $exif = @exif_read_data($path);
    if (!$exif) {
        return [null, false, 1];
    }
    $orientation = (int)($exif['Orientation'] ?? 1);
    foreach (['DateTimeOriginal', 'DateTimeDigitized', 'DateTime'] as $k) {
        $v = $exif[$k] ?? null;
        if (is_string($v) && preg_match('/^(\d{4}):(\d{2}):(\d{2}) (\d{2}):(\d{2}):(\d{2})/', $v, $m) && $m[1] > 1990) {
            return ["$m[1]-$m[2]-$m[3] $m[4]:$m[5]:$m[6]", true, $orientation];
        }
    }
    return [null, false, $orientation];
}

/** Erzeugt mittlere Ansicht und quadratisches Vorschaubild. Gibt die (gedrehte) Originalgröße zurück. */
function make_derivatives(string $src, int $type, int $orientation, string $file): array
{
    $img = match ($type) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($src),
        IMAGETYPE_PNG => imagecreatefrompng($src),
        IMAGETYPE_WEBP => imagecreatefromwebp($src),
    };
    if (!$img) {
        throw new RuntimeException('decode failed');
    }
    $img = apply_orientation($img, $orientation);
    $w = imagesx($img);
    $h = imagesy($img);

    // Mittlere Größe
    $scale = min(1, MEDIUM_SIZE / max($w, $h));
    $mw = max(1, (int)round($w * $scale));
    $mh = max(1, (int)round($h * $scale));
    $medium = imagecreatetruecolor($mw, $mh);
    imagefill($medium, 0, 0, imagecolorallocate($medium, 255, 255, 255));
    imagecopyresampled($medium, $img, 0, 0, 0, 0, $mw, $mh, $w, $h);
    imagedestroy($img);
    save_jpeg($medium, storage_path('medium', $file), 82);

    // Quadratisches Vorschaubild aus der mittleren Größe (spart Speicher und Zeit)
    $side = min($mw, $mh);
    $thumb = imagecreatetruecolor(THUMB_SIZE, THUMB_SIZE);
    imagecopyresampled($thumb, $medium, 0, 0, (int)(($mw - $side) / 2), (int)(($mh - $side) / 2), THUMB_SIZE, THUMB_SIZE, $side, $side);
    imagedestroy($medium);
    save_jpeg($thumb, storage_path('thumbs', $file), 78);
    imagedestroy($thumb);

    return [$w, $h];
}

function apply_orientation(GdImage $img, int $o): GdImage
{
    $rotated = match ($o) {
        3, 4 => imagerotate($img, 180, 0),
        5, 6 => imagerotate($img, -90, 0),
        7, 8 => imagerotate($img, 90, 0),
        default => $img,
    };
    if ($rotated !== $img) {
        imagedestroy($img);
    }
    if (in_array($o, [2, 4, 5, 7], true)) {
        imageflip($rotated, IMG_FLIP_HORIZONTAL);
    }
    return $rotated;
}

function save_jpeg(GdImage $img, string $path, int $quality): void
{
    @mkdir(dirname($path), 0755, true);
    imageinterlace($img, true);
    if (!imagejpeg($img, $path, $quality)) {
        throw new RuntimeException('write failed');
    }
}

function delete_photo_files(array $p): void
{
    @unlink(storage_path('originals', $p['file'], $p['ext']));
    @unlink(storage_path('medium', $p['file']));
    @unlink(storage_path('thumbs', $p['file']));
}
