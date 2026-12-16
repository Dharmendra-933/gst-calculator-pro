<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;

/** HTML-escape for output (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        // Many cPanel hosts terminate TLS at a proxy; this header is trusted only for scheme detection.
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/**
 * URL path prefix when installed in a subdirectory, e.g. "/gst".
 * Derived from SCRIPT_NAME (…/public/index.php or …/index.php).
 */
function base_path_prefix(): string
{
    static $prefix = null;
    if ($prefix !== null) {
        return $prefix;
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    // When the root .htaccess forwards to public/, hide "/public" from URLs.
    if (str_ends_with($dir, '/public')) {
        $dir = substr($dir, 0, -7);
    }
    return $prefix = ($dir === '.' ? '' : $dir);
}

/** Absolute path URL inside the app, e.g. url('/login') => /gst/login */
function url(string $path = '/'): string
{
    return base_path_prefix() . '/' . ltrim($path, '/');
}

/** Public asset URL with cache-busting version. */
function asset(string $path): string
{
    $file = PUBLIC_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string) filemtime($file), -6) : '1';
    return url('/assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function csrf_field(): string
{
    return Csrf::field();
}

function csrf_token(): string
{
    return Csrf::token();
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function old(string $key, mixed $default = ''): string
{
    static $old = null;
    $old ??= $GLOBALS['__old_input'] ?? [];
    return e($old[$key] ?? $default);
}

function money(mixed $v): string
{
    return App\Core\Money::format($v);
}

function app_version(): string
{
    static $v = null;
    return $v ??= trim((string) @file_get_contents(BASE_PATH . '/VERSION')) ?: '0.0.0';
}

function can(string $permission): bool
{
    return App\Core\Auth::can($permission);
}

/** Inline validation error for a form field (from the previous request). */
function field_error(string $field): string
{
    $errors = $GLOBALS['__errors'] ?? [];
    return isset($errors[$field]) ? '<p class="field-error">' . e($errors[$field]) . '</p>' : '';
}

/** Brand setting (config "brand.*"): name, product, tagline, website, email, phone, whatsapp, location. */
function brand(string $key = 'name'): string
{
    return (string) \App\Core\Config::get('brand.' . $key, '');
}

/** Is public sign-up open? (admin setting, falling back to config "registration.enabled") */
function registration_open(): bool
{
    return (bool) \App\Services\Settings::get('registration_enabled');
}
