<?php

declare(strict_types=1);

require dirname(__DIR__) . '/private/app/bootstrap.php';

use App\Core\DB;
use App\Core\Router;
use App\Core\Session;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

// Ayar dosyası yoksa veritabanı kurulum adımı
if (!is_file(PRIVATE_PATH . '/.env')) {
    Session::start();
    (new App\Controllers\SetupController())->handle();
    exit;
}

Session::start();

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH) ?: '/';

try {
    $installed = DB::tableExists('users') && (int) DB::value('SELECT COUNT(*) FROM users') > 0;
} catch (PDOException $e) {
    http_response_code(500);
    error_log('DB: ' . $e->getMessage());
    exit('Veritabanına bağlanılamadı. private/.env ayarlarını kontrol edin.');
}

if (!$installed && !str_starts_with($path, '/kurulum')) {
    redirect('/kurulum');
}

$router = new Router();
require APP_PATH . '/routes.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    if (env('APP_DEBUG', false)) {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        echo 'Beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.';
    }
}
