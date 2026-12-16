<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Read-only diagnostics for the super admin. Never returns secrets. */
final class SystemHealth
{
    /** @return list<array{label:string, state:string, value:string, help:string}> state: ok | warn | bad */
    public static function checks(): array
    {
        $out = [];
        $add = static function (string $label, string $state, string $value, string $help = '') use (&$out): void {
            $out[] = compact('label', 'state', 'value', 'help');
        };

        $add('PHP version', PHP_VERSION_ID >= 80100 ? 'ok' : 'bad', PHP_VERSION, 'PHP 8.1 or newer is required (cPanel > Select PHP Version).');
        foreach (['pdo_mysql' => true, 'bcmath' => true, 'mbstring' => true, 'json' => true, 'openssl' => true, 'zlib' => false, 'fileinfo' => false, 'gd' => false] as $ext => $required) {
            $loaded = extension_loaded($ext);
            $add("PHP extension: $ext", $loaded ? 'ok' : ($required ? 'bad' : 'warn'), $loaded ? 'Loaded' : 'Missing',
                $required ? 'Required. Enable it in cPanel > Select PHP Version > Extensions.' : 'Recommended (zlib: backups; fileinfo/gd: uploads and images).');
        }
        $mem = self::bytes((string) ini_get('memory_limit'));
        $add('PHP memory_limit', $mem < 0 || $mem >= 128 * 1048576 ? 'ok' : 'warn', (string) ini_get('memory_limit'), '128M or more is recommended.');
        $add('upload_max_filesize / post_max_size', 'ok', ini_get('upload_max_filesize') . ' / ' . ini_get('post_max_size'));

        foreach (['storage/logs', 'storage/sessions', 'storage/backups', 'storage/tmp', 'storage/cache', 'storage/uploads', 'config'] as $dir) {
            $path = BASE_PATH . '/' . $dir;
            $add("Writable: $dir", is_dir($path) && is_writable($path) ? 'ok' : 'bad', is_dir($path) ? (is_writable($path) ? 'Writable' : 'Not writable') : 'Missing',
                'Set folder permission to 755 (or 750) in File Manager.');
        }
        $free = Backup::diskFree();
        $add('Free disk space', $free === null ? 'warn' : ($free > 200 * 1048576 ? 'ok' : 'warn'), $free === null ? 'Unknown' : self::size($free),
            'Keep a few hundred MB free for backups and logs.');

        try {
            $add('Database server', 'ok', (string) Database::value('SELECT VERSION()'));
            $pending = (new Migrator(Database::pdo()))->pending();
            $dbVersion = (string) Database::value("SELECT setting_value FROM app_settings WHERE setting_key = 'app_version'");
            $add('Database migrations', $pending ? 'bad' : 'ok', $pending ? count($pending) . ' pending: ' . implode(', ', $pending) : 'Up to date',
                'Open Admin > Updates to apply them (a backup is taken first).');
            $add('Version (files / database)', $dbVersion === app_version() ? 'ok' : 'warn', app_version() . ' / ' . ($dbVersion ?: 'unknown'));
        } catch (\Throwable $e) {
            $add('Database', 'bad', 'Error', substr($e->getMessage(), 0, 200));
        }

        $cron = self::cron();
        $add('Cron job', $cron['state'], $cron['value'], 'See Admin > Cron for the exact cPanel command.');

        $mail = Mailer::status();
        $add('SMTP email', ['not_configured' => 'warn', 'untested' => 'warn', 'ok' => 'ok', 'failed' => 'bad'][$mail['status']],
            ['not_configured' => 'Not configured', 'untested' => 'Configured, not yet tested', 'ok' => 'Test email sent ' . $mail['at'],
                'failed' => 'Last test failed ' . $mail['at']][$mail['status']],
            'Admin > Email: enter your cPanel email account, then send a test email.');

        $last = self::lastBackup();
        $add('Last successful backup', $last ? (strtotime((string) $last['created_at']) > time() - 2 * 86400 ? 'ok' : 'warn') : 'warn',
            $last ? $last['created_at'] . ' (' . self::size((int) $last['size_bytes']) . ')' : 'None yet', 'Admin > Backups. Scheduled backups need the cron job.');
        $add('Debug mode', \App\Core\Config::get('app.debug') ? 'bad' : 'ok', \App\Core\Config::get('app.debug') ? 'ON' : 'Off', 'Must be off on a live site.');
        $add('HTTPS', is_https() ? 'ok' : 'warn', is_https() ? 'Yes' : 'No', 'Enable free AutoSSL in cPanel and keep force_https on.');
        return $out;
    }

    /** @return array{state:string, value:string, last:?string} */
    public static function cron(): array
    {
        $last = Settings::raw('cron_last_run');
        if (!$last) {
            return ['state' => 'bad', 'value' => 'Never run', 'last' => null];
        }
        $mins = (int) floor((time() - (int) strtotime($last)) / 60);
        $state = $mins <= 15 ? 'ok' : ($mins <= 120 ? 'warn' : 'bad');
        return ['state' => $state, 'value' => 'Last run ' . $last . ' (' . ($mins < 1 ? 'just now' : $mins . ' min ago') . ')', 'last' => $last];
    }

    public static function lastBackup(): ?array
    {
        try {
            return Database::fetch("SELECT created_at, size_bytes, filename FROM backups WHERE status = 'ok' ORDER BY id DESC LIMIT 1");
        } catch (\Throwable) {
            return null;
        }
    }

    public static function size(int $bytes): string
    {
        $u = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $v = (float) $bytes;
        while ($v >= 1024 && $i < 4) {
            $v /= 1024;
            $i++;
        }
        return round($v, $i ? 1 : 0) . ' ' . $u[$i];
    }

    public static function bytes(string $ini): int
    {
        $ini = trim($ini);
        if ($ini === '' || $ini === '-1') {
            return -1;
        }
        $n = (int) $ini;
        return match (strtolower(substr($ini, -1))) {
            'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n,
        };
    }
}
