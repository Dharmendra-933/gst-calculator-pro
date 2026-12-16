<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Hardened PHP session: HttpOnly + SameSite=Lax + Secure (on HTTPS), strict mode,
 * file storage inside storage/sessions (not the shared /tmp), idle and absolute timeouts.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = STORAGE_PATH . '/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) max(1800, (int) Config::get('session.absolute_timeout', 43200)));
        session_name((string) Config::get('session.name', 'gstpro_sid'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => base_path_prefix() . '/',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $idle = (int) Config::get('session.idle_timeout', 1800);
        $absolute = (int) Config::get('session.absolute_timeout', 43200);
        if (isset($_SESSION['_user_id'])) {
            $last = (int) ($_SESSION['_last_activity'] ?? $now);
            $started = (int) ($_SESSION['_started'] ?? $now);
            if (($now - $last) > $idle || ($now - $started) > $absolute) {
                self::destroy();
                session_start();
                $_SESSION['_flash']['warning'] = 'Your session expired. Please log in again.';
            }
        }
        $_SESSION['_last_activity'] = $now;
        $_SESSION['_started'] ??= $now;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_started'] = time();
        unset($_SESSION['_csrf']);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => 'Lax',
            ]);
            session_destroy();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** Keep old form input for one request after a validation failure. */
    public static function flashInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['_csrf'], $input['db_pass']);
        $_SESSION['_old'] = $input;
    }

    public static function pullOld(): array
    {
        $o = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return $o;
    }
}
