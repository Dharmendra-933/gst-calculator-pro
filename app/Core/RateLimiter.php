<?php
declare(strict_types=1);

namespace App\Core;

/** Database-backed login throttling (per email and per IP). */
final class RateLimiter
{
    public static function window(): int
    {
        return (int) Config::get('security.login_window', 900);
    }

    public static function tooManyLoginAttempts(string $email, string $ip): bool
    {
        $max = (int) Config::get('security.login_max_attempts', 5);
        $since = date('Y-m-d H:i:s', time() - self::window());
        $byEmail = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND success = 0 AND created_at >= ?', [$email, $since]);
        $byIp = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND success = 0 AND created_at >= ?', [$ip, $since]);
        return $byEmail >= $max || $byIp >= $max * 4;
    }

    public static function recordLogin(string $email, string $ip, bool $success): void
    {
        Database::insert('login_attempts', [
            'email' => substr($email, 0, 190),
            'ip_address' => substr($ip, 0, 45),
            'success' => $success ? 1 : 0,
        ]);
        if ($success) {
            // A successful login clears the failure counter for that email.
            Database::query('DELETE FROM login_attempts WHERE email = ? AND success = 0', [$email]);
        }
    }

    /** Generic throttle for other sensitive actions (password reset requests etc.). */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $since = date('Y-m-d H:i:s', time() - $windowSeconds);
        $count = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at >= ?', ['throttle:' . $key, $since]);
        if ($count >= $max) {
            return false;
        }
        Database::insert('login_attempts', ['email' => substr('throttle:' . $key, 0, 190), 'ip_address' => '-', 'success' => 0]);
        return true;
    }
}
