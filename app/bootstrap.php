<?php
declare(strict_types=1);

$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('config.php fehlt. Siehe README.md.');
}
$CONFIG = require $configFile;
$CONFIG += [
    'site_title' => 'Berlin Besties Forever',
    'storage_dir' => dirname(__DIR__) . '/storage',
    'max_upload_mb' => 40,
];

date_default_timezone_set('Europe/Berlin');
ini_set('display_errors', '0');
@ini_set('memory_limit', '512M');

// Eigene Session-Ablage, damit Logins nicht nach 24 Minuten vom Hoster aufgeräumt werden
$sessDir = rtrim($CONFIG['storage_dir'], '/') . '/sessions';
if (!is_dir($sessDir)) {
    @mkdir($sessDir, 0700, true);
}
if (is_dir($sessDir) && is_writable($sessDir)) {
    session_save_path($sessDir);
}
ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 60));
session_name('fotos');
session_set_cookie_params([
    'lifetime' => 60 * 60 * 24 * 60, // 60 Tage eingeloggt bleiben
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/images.php';

function config(string $key)
{
    global $CONFIG;
    return $CONFIG[$key] ?? null;
}

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Ungültige Anfrage. Bitte Seite neu laden.');
    }
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, name, is_admin FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (!users_exist()) {
            redirect('setup.php');
        }
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if (!$u['is_admin']) {
        http_response_code(403);
        exit('Nur für Admins.');
    }
    return $u;
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function page_header(string $title = ''): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    $site = config('site_title');
    $u = current_user();
    $full = $title ? "$title · $site" : $site;
    echo '<!doctype html><html lang="de"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex, nofollow">';
    echo '<title>' . h($full) . '</title>';
    echo '<link rel="stylesheet" href="assets/style.css?v=1">';
    echo '</head><body><header class="top"><a class="brand" href="./">' . h($site) . '</a>';
    if ($u) {
        echo '<nav><a href="upload.php">Hochladen</a>';
        if ($u['is_admin']) {
            echo '<a href="admin.php">Freunde</a>';
        }
        echo '<a href="logout.php">Abmelden</a></nav>';
    }
    echo '</header><main>';
    if ($m = flash()) {
        echo '<p class="flash">' . h($m) . '</p>';
    }
}

function page_footer(): void
{
    echo '</main></body></html>';
}
