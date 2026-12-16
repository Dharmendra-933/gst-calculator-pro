<?php
/**
 * Apply pending database migrations after uploading a new version:
 *   php cli/migrate.php            (shows pending migrations, asks for --yes)
 *   php cli/migrate.php --yes      (applies them)
 * Take a database backup first (cPanel > Backup or phpMyAdmin > Export).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Migrator;
use App\Services\Permissions;

$m = new Migrator(Database::pdo());
$pending = $m->pending();
$dbVersion = (string) Database::value("SELECT setting_value FROM app_settings WHERE setting_key = 'app_version'");
echo 'Database version: ' . ($dbVersion ?: 'unknown') . ', files version: ' . app_version() . "\n";
if (!$pending && $dbVersion === app_version()) {
    echo "Nothing to do.\n";
    exit(0);
}
echo "Pending migrations:\n" . ($pending ? ' - ' . implode("\n - ", $pending) : ' (none)') . "\n";
if (!in_array('--yes', $argv, true)) {
    echo "Back up the database first, then re-run with --yes to apply.\n";
    exit(0);
}
$updateId = Database::insert('app_updates', ['from_version' => $dbVersion ?: '0.0.0', 'to_version' => app_version(), 'status' => 'started']);
try {
    $done = $m->migrate();
    Permissions::syncOwnerRoles();
    Database::query("INSERT INTO app_settings (setting_key, setting_value) VALUES ('app_version', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [app_version()]);
    Database::update('app_updates', ['status' => 'completed', 'migrations_run' => implode(',', $done)], 'id = :id', ['id' => $updateId]);
    echo 'Applied: ' . (count($done) ? implode(', ', $done) : 'none') . "\nDone.\n";
} catch (Throwable $e) {
    Database::update('app_updates', ['status' => 'failed', 'notes' => substr($e->getMessage(), 0, 2000)], 'id = :id', ['id' => $updateId]);
    fwrite(STDERR, 'FAILED: ' . $e->getMessage() . "\nRestore your backup if the database is inconsistent (see CPANEL_DEPLOYMENT.md).\n");
    exit(1);
}
