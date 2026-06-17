<?php
/**
 * Application bootstrap.
 * Loads environment, registers a PSR-4 style autoloader (no Composer required),
 * sets up error handling, timezone and the service container.
 */

declare(strict_types=1);

define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('DATABASE_PATH', BASE_PATH . '/database');

require_once APP_PATH . '/Core/Env.php';
require_once APP_PATH . '/Core/Autoloader.php';

\App\Core\Autoloader::register([
    'App\\' => APP_PATH,
]);

// Global helper functions
require_once APP_PATH . '/Core/helpers.php';

// Load environment variables from .env (falls back to .env.example).
$envFile = is_file(BASE_PATH . '/.env') ? BASE_PATH . '/.env' : BASE_PATH . '/.env.example';
\App\Core\Env::load($envFile);

// Timezone
date_default_timezone_set(\App\Core\Env::get('APP_TIMEZONE', 'Asia/Kolkata'));

// Error reporting based on debug flag
$debug = filter_var(\App\Core\Env::get('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}

// Ensure storage directories exist
foreach (['cache', 'logs'] as $dir) {
    $path = STORAGE_PATH . '/' . $dir;
    if (!is_dir($path)) {
        @mkdir($path, 0775, true);
    }
}

return true;
