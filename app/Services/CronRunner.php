<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use DateTimeImmutable;

/**
 * One cPanel cron entry (every 5 minutes) drives everything. This class decides which
 * tasks are due, runs them, and records the run in cron_runs for the admin panel.
 *   queue          every run      - background jobs
 *   maintenance    hourly         - purge expired data/files
 *   backup         daily >= 02:00 - scheduled database backup (if enabled)
 *   gst_reminders  daily >= 09:00 - GST due-date emails (if enabled and SMTP configured)
 */
final class CronRunner
{
    /** @param list<string> $force task names to run now regardless of schedule */
    public static function run(array $force = [], ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable();
        $started = microtime(true);
        $runId = self::logStart($now);
        Settings::put('cron_last_run', $now->format('Y-m-d H:i:s'));
        $summary = [];
        $errors = [];

        $tasks = [
            'queue' => static fn (): array => ['jobs' => JobQueue::work(40)],
            'maintenance' => static fn (): array => Maintenance::run(),
            'backup' => static function (): array {
                $b = Backup::create('scheduled');
                return ['file' => $b['filename'], 'size' => $b['size'], 'pruned' => Backup::prune((int) Settings::get('backup_keep'))];
            },
            'gst_reminders' => static fn (): array => GstReminders::run($now->setTime(0, 0)),
        ];

        foreach ($tasks as $name => $fn) {
            if (!in_array($name, $force, true) && !self::isDue($name, $now)) {
                continue;
            }
            try {
                $summary[$name] = $fn();
                Settings::put('task_last:' . $name, $now->format('Y-m-d H:i:s'));
            } catch (\Throwable $e) {
                $errors[$name] = $e->getMessage();
                Logger::error("Cron task $name failed: " . $e->getMessage());
            }
        }
        $result = ['tasks' => array_keys($summary + $errors), 'summary' => $summary, 'errors' => $errors,
            'ms' => (int) round((microtime(true) - $started) * 1000)];
        self::logFinish($runId, $result);
        return $result;
    }

    public static function isDue(string $task, DateTimeImmutable $now): bool
    {
        $last = Settings::raw('task_last:' . $task);
        $lastTs = $last ? strtotime($last) : 0;
        $hour = (int) $now->format('G');
        $today = $now->format('Y-m-d');
        return match ($task) {
            'queue' => true,
            'maintenance' => $now->getTimestamp() - $lastTs >= 55 * 60,
            'backup' => Settings::get('backup_daily_enabled') && $hour >= 2 && ($last === null || substr($last, 0, 10) !== $today),
            'gst_reminders' => Settings::get('gst_reminders_enabled') && $hour >= 9 && ($last === null || substr($last, 0, 10) !== $today),
            default => false,
        };
    }

    private static function logStart(DateTimeImmutable $now): ?int
    {
        try {
            return Database::insert('cron_runs', ['started_at' => $now->format('Y-m-d H:i:s'), 'status' => 'running']);
        } catch (\Throwable) {
            return null; // migration 002 not applied yet: still run the tasks
        }
    }

    private static function logFinish(?int $id, array $r): void
    {
        if ($id === null) {
            return;
        }
        Database::update('cron_runs', [
            'finished_at' => date('Y-m-d H:i:s'),
            'status' => $r['errors'] ? 'failed' : 'ok',
            'duration_ms' => $r['ms'],
            'tasks' => substr(implode(',', $r['tasks']), 0, 255),
            'summary' => json_encode($r['summary'], JSON_UNESCAPED_SLASHES),
            'error' => $r['errors'] ? substr(json_encode($r['errors'], JSON_UNESCAPED_SLASHES), 0, 4000) : null,
        ], 'id = :id', ['id' => $id]);
    }
}
