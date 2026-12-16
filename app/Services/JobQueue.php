<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/**
 * Database-backed job queue processed by cron (no daemons on shared hosting).
 * Handlers are registered by job type; each handler gets the decoded payload.
 */
final class JobQueue
{
    /** @var array<string, callable(array):void> */
    private static array $handlers = [];

    public static function register(string $type, callable $handler): void
    {
        self::$handlers[$type] = $handler;
    }

    public static function dispatch(string $type, array $payload = [], ?int $companyId = null, int $delaySeconds = 0): int
    {
        return Database::insert('jobs', [
            'company_id' => $companyId,
            'type' => $type,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'available_at' => date('Y-m-d H:i:s', time() + $delaySeconds),
        ]);
    }

    /** Process jobs until none are left or the time budget is used. Returns processed count. */
    public static function work(int $maxSeconds = 45, int $maxJobs = 50): int
    {
        $start = time();
        $count = 0;
        // Recover jobs stuck in "running" (worker killed by host limits).
        Database::query("UPDATE jobs SET status = 'pending', reserved_at = NULL
                          WHERE status = 'running' AND reserved_at < (NOW() - INTERVAL 15 MINUTE) AND attempts < max_attempts");
        while ($count < $maxJobs && (time() - $start) < $maxSeconds) {
            $job = self::reserve();
            if ($job === null) {
                break;
            }
            $count++;
            try {
                $handler = self::$handlers[$job['type']] ?? null;
                if ($handler === null) {
                    throw new \RuntimeException('No handler registered for job type ' . $job['type']);
                }
                $handler(json_decode((string) $job['payload'], true) ?: []);
                Database::query("UPDATE jobs SET status = 'done', finished_at = NOW(), last_error = NULL WHERE id = ?", [$job['id']]);
            } catch (\Throwable $e) {
                $final = (int) $job['attempts'] >= (int) $job['max_attempts'];
                Database::query(
                    'UPDATE jobs SET status = ?, last_error = ?, reserved_at = NULL, available_at = (NOW() + INTERVAL ? MINUTE) WHERE id = ?',
                    [$final ? 'failed' : 'pending', substr($e->getMessage(), 0, 2000), 5 * (int) $job['attempts'], $job['id']]
                );
                Logger::error('Job failed', ['id' => $job['id'], 'type' => $job['type'], 'error' => $e->getMessage()]);
            }
        }
        return $count;
    }

    /** Atomically claim one job (safe if two workers ever overlap). */
    private static function reserve(): ?array
    {
        return Database::transaction(static function (): ?array {
            $job = Database::fetch("SELECT * FROM jobs WHERE status = 'pending' AND available_at <= NOW() ORDER BY id LIMIT 1 FOR UPDATE");
            if ($job === null) {
                return null;
            }
            Database::query("UPDATE jobs SET status = 'running', reserved_at = NOW(), attempts = attempts + 1 WHERE id = ?", [$job['id']]);
            $job['attempts'] = (int) $job['attempts'] + 1;
            return $job;
        });
    }
}
