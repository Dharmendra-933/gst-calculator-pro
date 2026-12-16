<?php
/**
 * Application bootstrap: constants, autoloading, configuration, error handling.
 * Loaded by public/index.php, cron/cron.php and tests.
 */
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('GST Calculator Pro requires PHP 8.1 or newer. Current version: ' . PHP_VERSION);
}

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('DATABASE_PATH', BASE_PATH . '/database');
define('PUBLIC_PATH', BASE_PATH . '/public');

// Simple PSR-4 autoloader for the App\ namespace (no Composer needed at runtime).
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Optional Composer libraries (PHPMailer, Dompdf, PhpSpreadsheet ...).
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

// Bundled free libraries (lib/), used when Composer did not provide them.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'PHPMailer\\PHPMailer\\', 20) === 0) {
        $file = BASE_PATH . '/lib/PHPMailer/src/' . substr($class, 20) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require APP_PATH . '/helpers.php';

App\Core\Config::load();
date_default_timezone_set((string) App\Core\Config::get('app.timezone', 'Asia/Kolkata'));
App\Core\ErrorHandler::register();
