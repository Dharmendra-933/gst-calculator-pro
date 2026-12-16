<?php
declare(strict_types=1);

namespace App\Core;

/** Minimal daily-file logger writing to storage/logs (outside the web root). */
final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        // Never log secrets.
        foreach (['password', 'pass', 'token', 'secret'] as $k) {
            if (isset($context[$k])) {
                $context[$k] = '***';
            }
        }
        $line = sprintf("[%s] %s: %s %s\n", date('Y-m-d H:i:s'), $level, $message,
            $context ? json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '');
        @file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
