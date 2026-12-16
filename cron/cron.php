<?php
/**
 * Cron entry point. cPanel > Cron Jobs, every 5 minutes (one entry is enough):
 *   /usr/local/bin/php /home/CPANEL_USER/APP_FOLDER/cron/cron.php >/dev/null 2>&1
 * Options:  --task=backup | --task=gst_reminders | --task=maintenance   (run a task now)
 * An exclusive file lock prevents overlapping runs.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Services\CronRunner;
use App\Services\JobQueue;
use App\Services\Maintenance;

if (!Config::isInstalled()) {
    fwrite(STDERR, "Not installed.\n");
    exit(1);
}

$lock = fopen(STORAGE_PATH . '/cron.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Another cron run is in progress; exiting.\n";
    try {
        Database::insert('cron_runs', ['started_at' => date('Y-m-d H:i:s'), 'finished_at' => date('Y-m-d H:i:s'),
            'status' => 'skipped', 'summary' => 'Previous run still in progress (lock held).']);
    } catch (Throwable) {
    }
    exit(0);
}

@set_time_limit(280);

// Register job handlers here as modules are added (e.g. 'report.export').
JobQueue::register('maintenance', static function (array $payload): void {
    Maintenance::run();
});

$force = [];
foreach ($argv ?? [] as $arg) {
    if (str_starts_with($arg, '--task=')) {
        $force[] = substr($arg, 7);
    }
    if ($arg === '--maintenance') {
        $force[] = 'maintenance';
    }
}

try {
    $r = CronRunner::run($force);
    echo 'Cron ' . ($r['errors'] ? 'finished with errors' : 'OK') . ': tasks=' . implode(',', $r['tasks']) . ' time=' . $r['ms'] . "ms\n";
    foreach ($r['errors'] as $task => $msg) {
        fwrite(STDERR, "Task $task failed: $msg\n");
    }
    exit($r['errors'] ? 1 : 0);
} catch (Throwable $e) {
    Logger::error('Cron failed: ' . $e->getMessage());
    fwrite(STDERR, 'Cron failed: ' . $e->getMessage() . "\n");
    exit(1);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
