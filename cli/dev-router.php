<?php
/**
 * LOCAL DEVELOPMENT ONLY - router for PHP's built-in web server (emulates public/.htaccess):
 *   php -S 127.0.0.1:8000 -t public cli/dev-router.php
 * Never use the built-in server in production.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$public = dirname(__DIR__) . '/public';
if ($path !== '/' && is_file($public . $path) && !str_ends_with($path, '.php')) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $public . '/index.php';
