<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;

/**
 * Cheap per-IP throttle for public (no-login) endpoints: 120 requests per minute.
 * Uses one small file per IP per minute in storage/tmp (no database writes);
 * cron maintenance deletes old files.
 */
final class PublicThrottle
{
    private const LIMIT_PER_MINUTE = 120;

    public function handle(Request $request, callable $next, ?string $arg = null): Response
    {
        $file = STORAGE_PATH . '/tmp/thr_' . sha1($request->ip()) . '_' . date('YmdHi');
        clearstatcache(true, $file);
        if (is_file($file) && filesize($file) >= self::LIMIT_PER_MINUTE) {
            throw new HttpException(429);
        }
        @file_put_contents($file, '.', FILE_APPEND | LOCK_EX);
        return $next($request);
    }
}
