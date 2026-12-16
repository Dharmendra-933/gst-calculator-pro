<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

/**
 * Non-secret application settings that the super admin can change in the browser.
 * Stored in app_settings (key/value). Secrets (DB, SMTP password) stay in config/config.php.
 */
final class Settings
{
    /** key => [type, default (null = fall back to config), label] */
    public const DEFINITIONS = [
        'registration_enabled' => ['bool', null],
        'registration_require_verification' => ['bool', true],
        'gst_reminders_enabled' => ['bool', true],
        'gst_reminder_days' => ['int', 3],
        'backup_daily_enabled' => ['bool', true],
        'backup_keep' => ['int', 7],
        'mail_max_per_run' => ['int', 40],
    ];

    private static ?array $cache = null;

    public static function get(string $key): mixed
    {
        if (!isset(self::DEFINITIONS[$key])) {
            throw new \InvalidArgumentException("Unknown setting $key");
        }
        [$type, $default] = self::DEFINITIONS[$key];
        $raw = self::all()[$key] ?? null;
        if ($raw === null) {
            if ($key === 'registration_enabled') {
                return (bool) Config::get('registration.enabled', true);
            }
            return $default;
        }
        return $type === 'bool' ? $raw === '1' : (int) $raw;
    }

    public static function set(string $key, mixed $value): void
    {
        if (!isset(self::DEFINITIONS[$key])) {
            throw new \InvalidArgumentException("Unknown setting $key");
        }
        $stored = self::DEFINITIONS[$key][0] === 'bool' ? ($value ? '1' : '0') : (string) (int) $value;
        self::put($key, $stored);
    }

    /** Raw key/value store (also used for internal markers such as task_last:backup). */
    public static function raw(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    public static function put(string $key, ?string $value): void
    {
        Database::query('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
                         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
        if (self::$cache !== null) {
            self::$cache[$key] = $value;
        }
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    private static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = [];
                foreach (Database::fetchAll('SELECT setting_key, setting_value FROM app_settings') as $r) {
                    self::$cache[$r['setting_key']] = $r['setting_value'];
                }
            } catch (\Throwable) {
                self::$cache = []; // not installed yet / DB unavailable: defaults apply
            }
        }
        return self::$cache;
    }
}
