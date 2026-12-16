<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

/** Housekeeping run by cron. Keeps the database and storage/ small on shared hosting. */
final class Maintenance
{
    public static function run(): array
    {
        $out = [];
        $out['login_attempts'] = Database::query('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 30 DAY)')->rowCount();
        $out['password_resets'] = Database::query('DELETE FROM password_resets WHERE expires_at < (NOW() - INTERVAL 7 DAY)')->rowCount();
        $out['jobs'] = Database::query("DELETE FROM jobs WHERE status = 'done' AND finished_at < (NOW() - INTERVAL 14 DAY)")->rowCount();
        foreach (['cron_runs' => 'DELETE FROM cron_runs WHERE started_at < (NOW() - INTERVAL 30 DAY)',
                  'email_verifications' => 'DELETE FROM email_verifications WHERE expires_at < (NOW() - INTERVAL 7 DAY)',
                  'reminder_log' => 'DELETE FROM reminder_log WHERE created_at < (NOW() - INTERVAL 400 DAY)'] as $k => $sql) {
            try {
                $out[$k] = Database::query($sql)->rowCount();
            } catch (\Throwable) {
                // table arrives with migration 002
            }
        }
        $out['sessions'] = self::purgeFiles(STORAGE_PATH . '/sessions', (int) Config::get('session.absolute_timeout', 43200), 'sess_');
        $out['logs'] = self::purgeFiles(STORAGE_PATH . '/logs', 30 * 86400, 'app-');
        $out['tmp'] = self::purgeFiles(STORAGE_PATH . '/tmp', 86400, '');
        return $out;
    }

    private static function purgeFiles(string $dir, int $maxAge, string $prefix): int
    {
        $n = 0;
        foreach (glob($dir . '/' . $prefix . '*') ?: [] as $f) {
            if (is_file($f) && basename($f) !== '.gitignore' && basename($f) !== '.htaccess' && filemtime($f) < time() - $maxAge) {
                @unlink($f) && $n++;
            }
        }
        return $n;
    }
}
