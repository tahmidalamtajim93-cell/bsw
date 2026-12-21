<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/core.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/modules.php';
require __DIR__ . '/crud.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/public.php';
require __DIR__ . '/documents.php';

$autoload = getenv('BSW_AUTOLOAD') ?: __DIR__ . '/../vendor/autoload.php';
if (is_file($autoload)) require $autoload;

set_exception_handler(function (Throwable $e) {
    error_log((string)$e);
    if (!headers_sent()) http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><p style="font-family:sans-serif;padding:2rem">Something went wrong. Please try again shortly.</p>';
});

$https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !empty($_SERVER['HTTPS']);
define('IS_HTTPS', $https);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
if (IS_HTTPS) header('Strict-Transport-Security: max-age=31536000');

session_name('bsw_session');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => IS_HTTPS, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();
// Idle timeout: 1 hour
if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 3600) { $_SESSION = []; session_regenerate_id(true); }
$_SESSION['seen'] = time();

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'bn'], true)) {
    setcookie('lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => IS_HTTPS]);
    $_COOKIE['lang'] = $_GET['lang'];
}
define('LANG', ($_COOKIE['lang'] ?? 'en') === 'bn' ? 'bn' : 'en');
