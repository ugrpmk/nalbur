<?php

declare(strict_types=1);

define('APP_VERSION', '1.6.0');
define('PRIVATE_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('STORAGE_PATH', PRIVATE_PATH . '/storage');
define('PUBLIC_PATH', dirname(PRIVATE_PATH) . '/public_html');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');

require PRIVATE_PATH . '/vendor/autoload.php';
require APP_PATH . '/Core/helpers.php';

App\Core\Env::load(PRIVATE_PATH . '/.env');

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

if (env('APP_DEBUG', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
}
