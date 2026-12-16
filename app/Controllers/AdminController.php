<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Services\Backup;
use App\Services\Mailer;
use App\Services\Migrator;
use App\Services\Permissions;
use App\Services\Settings;
use App\Services\SystemHealth;

/** Super admin: system health, settings, email, cron, backups, updates and logs. Routes are behind RequireSuperAdmin. */
final class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        $counts = [
            'users' => (int) Database::value('SELECT COUNT(*) FROM users'),
            'users_7d' => (int) Database::value('SELECT COUNT(*) FROM users WHERE created_at >= (NOW() - INTERVAL 7 DAY)'),
            'companies' => (int) Database::value('SELECT COUNT(*) FROM companies'),
            'calculations' => (int) Database::value('SELECT COUNT(*) FROM calculation_history'),
        ];
        return $this->view('admin/index', ['title' => 'System health', 'checks' => SystemHealth::checks(), 'counts' => $counts]);
    }

    // ---------- Settings ----------

    public function settings(Request $request): Response
    {
        $values = [];
        foreach (array_keys(Settings::DEFINITIONS) as $k) {
            $values[$k] = Settings::get($k);
        }
        return $this->view('admin/settings', ['title' => 'Settings', 'values' => $values, 'mailReady' => Mailer::isConfigured()]);
    }

    public function saveSettings(Request $request): Response
    {
        $in = $request->all();
        Validator::validate($in, [
            'gst_reminder_days' => 'required|int|min:1|maxval:15',
            'backup_keep' => 'required|int|min:1|maxval:60',
            'mail_max_per_run' => 'required|int|min:1|maxval:500',
        ], ['gst_reminder_days' => 'Reminder days', 'backup_keep' => 'Backups to keep', 'mail_max_per_run' => 'Emails per cron run']);
        $old = [];
        foreach (Settings::DEFINITIONS as $k => [$type]) {
            $old[$k] = Settings::get($k);
            Settings::set($k, $type === 'bool' ? !empty($in[$k]) : (int) $in[$k]);
        }
        Audit::log('admin.settings_changed', 'settings', null, $old, $in ? array_intersect_key($in, Settings::DEFINITIONS) : null);
        return $this->back('/admin/settings', 'success', 'Settings saved.');
    }

    // ---------- Email (SMTP) ----------

    public function mail(Request $request): Response
    {
        return $this->view('admin/mail', [
            'title' => 'Email (SMTP)',
            'mail' => [
                'enabled' => (bool) Config::get('mail.enabled'),
                'host' => (string) Config::get('mail.host'),
                'port' => (int) Config::get('mail.port', 465),
                'encryption' => (string) Config::get('mail.encryption', 'ssl'),
                'username' => (string) Config::get('mail.username'),
                'has_password' => (string) Config::get('mail.password') !== '',
                'from_email' => (string) Config::get('mail.from_email'),
                'from_name' => (string) Config::get('mail.from_name', brand()),
            ],
            'status' => Mailer::status(),
            'libraryOk' => class_exists(\PHPMailer\PHPMailer\PHPMailer::class),
            'configWritable' => is_writable(CONFIG_PATH) && (!is_file(CONFIG_PATH . '/config.php') || is_writable(CONFIG_PATH . '/config.php')),
        ]);
    }

    public function saveMail(Request $request): Response
    {
        $in = $request->all();
        $data = Validator::validate($in, [
            'host' => 'required|max:190|regex:/^[A-Za-z0-9.-]+$/',
            'port' => 'required|int|min:1|maxval:65535',
            'encryption' => 'required|in:ssl,tls,none',
            'username' => 'nullable|max:190',
            'password' => 'nullable|max:500',
            'from_email' => 'required|email',
            'from_name' => 'required|max:120',
        ], ['host' => 'SMTP server', 'from_email' => 'From email', 'from_name' => 'From name']);
        $values = [
            'enabled' => !empty($in['enabled']),
            'host' => strtolower($data['host']),
            'port' => (int) $data['port'],
            'encryption' => $data['encryption'],
            'username' => (string) ($data['username'] ?? ''),
            'from_email' => strtolower($data['from_email']),
            'from_name' => $data['from_name'],
        ];
        // The password field is write-only: blank keeps the stored password; the "clear" box removes it.
        if (!empty($in['clear_password'])) {
            $values['password'] = '';
        } elseif ((string) ($in['password'] ?? '') !== '') {
            $values['password'] = (string) $in['password'];
        }
        try {
            Config::writeSection('mail', $values);
        } catch (\Throwable $e) {
            throw new ValidationException(['host' => 'Could not save: ' . $e->getMessage()]);
        }
        unset($values['password']);
        Audit::log('admin.mail_settings_changed', 'settings', null, null, $values);
        return $this->back('/admin/mail', 'success', 'Email settings saved. Send a test email to confirm they work.');
    }

    public function testMail(Request $request): Response
    {
        $to = trim((string) $request->input('to', ''));
        if ($to === '') {
            $to = (string) Auth::user()['email'];
        }
        Validator::validate(['to' => $to], ['to' => 'required|email'], ['to' => 'Send test to']);
        if (!Mailer::isConfigured()) {
            return $this->back('/admin/mail', 'error', 'Email is not enabled or not configured yet. Save the settings with "Enable email" ticked first.');
        }
        $ok = Mailer::send($to, (string) Auth::user()['name'], 'Test email - ' . brand(),
            "This is a test email from " . brand() . ".\nIf you can read this, password resets, email verification and GST reminders can be sent.\n\nSent: " . date('Y-m-d H:i:s'));
        Mailer::recordTest($ok, $ok ? 'Sent to ' . $to : Mailer::lastError());
        Audit::log('admin.mail_test', 'settings', null, null, ['to' => $to, 'ok' => $ok]);
        return $ok
            ? $this->back('/admin/mail', 'success', "Test email sent to $to. Check the inbox (and spam folder) to confirm delivery.")
            : $this->back('/admin/mail', 'error', 'Sending failed: ' . Mailer::lastError());
    }

    // ---------- Cron ----------

    public function cron(Request $request): Response
    {
        $runs = [];
        try {
            $runs = Database::fetchAll('SELECT * FROM cron_runs ORDER BY id DESC LIMIT 50');
        } catch (\Throwable) {
        }
        $tasks = [];
        foreach (['maintenance', 'backup', 'gst_reminders'] as $t) {
            $tasks[$t] = Settings::raw('task_last:' . $t);
        }
        return $this->view('admin/cron', [
            'title' => 'Cron job',
            'cron' => SystemHealth::cron(),
            'runs' => $runs,
            'tasks' => $tasks,
            'basePath' => str_replace('\\', '/', BASE_PATH),
        ]);
    }

    // ---------- Backups ----------

    public function backups(Request $request): Response
    {
        $list = [];
        try {
            $list = Database::fetchAll('SELECT b.*, u.name AS user_name FROM backups b LEFT JOIN users u ON u.id = b.created_by ORDER BY b.id DESC LIMIT 100');
        } catch (\Throwable) {
        }
        return $this->view('admin/backups', ['title' => 'Backups', 'list' => $list, 'free' => Backup::diskFree(),
            'keep' => (int) Settings::get('backup_keep'), 'daily' => (bool) Settings::get('backup_daily_enabled')]);
    }

    public function createBackup(Request $request): Response
    {
        try {
            $b = Backup::create('manual', Auth::id());
        } catch (\Throwable $e) {
            return $this->back('/admin/backups', 'error', 'Backup failed: ' . $e->getMessage());
        }
        Audit::log('admin.backup_created', 'backup', $b['id']);
        return $this->back('/admin/backups', 'success', 'Backup created: ' . $b['tables'] . ' tables, ' . $b['rows'] . ' rows, ' . SystemHealth::size($b['size']) . '.');
    }

    public function downloadBackup(Request $request, string $id): Response
    {
        $b = Database::fetch("SELECT id, filename FROM backups WHERE id = ? AND status = 'ok'", [(int) $id]);
        $path = $b ? Backup::path((string) $b['filename']) : null;
        if ($path === null || !is_file($path)) {
            throw new HttpException(404);
        }
        Audit::log('admin.backup_downloaded', 'backup', (int) $b['id']);
        return Response::file($path, (string) $b['filename'], 'application/gzip');
    }

    public function deleteBackup(Request $request, string $id): Response
    {
        if (!Backup::delete((int) $id)) {
            throw new HttpException(404);
        }
        Audit::log('admin.backup_deleted', 'backup', (int) $id);
        return $this->back('/admin/backups', 'success', 'Backup deleted.');
    }

    // ---------- Updates (database migrations) ----------

    public function updates(Request $request): Response
    {
        $m = new Migrator(Database::pdo());
        return $this->view('admin/updates', [
            'title' => 'Updates',
            'pending' => $m->pending(),
            'dbVersion' => (string) Database::value("SELECT setting_value FROM app_settings WHERE setting_key = 'app_version'"),
            'history' => Database::fetchAll('SELECT * FROM app_updates ORDER BY id DESC LIMIT 20'),
            'applied' => Database::fetchAll('SELECT version, applied_at FROM schema_migrations ORDER BY version DESC'),
        ]);
    }

    public function runUpdates(Request $request): Response
    {
        $m = new Migrator(Database::pdo());
        $dbVersion = (string) Database::value("SELECT setting_value FROM app_settings WHERE setting_key = 'app_version'");
        if (!$m->pending() && $dbVersion === app_version()) {
            return $this->back('/admin/updates', 'success', 'Already up to date.');
        }
        // Safety first: a full backup before any schema change. The backups table may not exist yet
        // on the very first upgrade, in which case the backup is skipped and the admin is told so.
        $backupNote = 'No automatic backup (the backups table is created by this update). Take a cPanel backup if you have not.';
        try {
            $b = Backup::create('pre_update', Auth::id());
            $backupNote = 'Backup taken first: ' . $b['filename'] . '.';
        } catch (\Throwable $e) {
            if (!str_contains($e->getMessage(), 'backups')) {
                return $this->back('/admin/updates', 'error', 'Update stopped because the safety backup failed: ' . $e->getMessage());
            }
        }
        $updateId = Database::insert('app_updates', ['from_version' => $dbVersion ?: '0.0.0', 'to_version' => app_version(), 'status' => 'started',
            'performed_by' => Auth::id()]);
        try {
            $done = $m->migrate();
            Permissions::syncOwnerRoles();
            Settings::put('app_version', app_version());
            Database::update('app_updates', ['status' => 'completed', 'migrations_run' => implode(',', $done), 'notes' => $backupNote],
                'id = :id', ['id' => $updateId]);
        } catch (\Throwable $e) {
            Database::update('app_updates', ['status' => 'failed', 'notes' => substr($e->getMessage(), 0, 2000)], 'id = :id', ['id' => $updateId]);
            return $this->back('/admin/updates', 'error', 'Update failed: ' . $e->getMessage() . ' ' . $backupNote);
        }
        Audit::log('admin.updated', 'app', null, ['version' => $dbVersion], ['version' => app_version(), 'migrations' => $done]);
        return $this->back('/admin/updates', 'success', 'Updated to ' . app_version() . '. Applied: ' . ($done ? implode(', ', $done) : 'no migrations') . '. ' . $backupNote);
    }

    // ---------- Logs ----------

    public function logs(Request $request): Response
    {
        $files = glob(STORAGE_PATH . '/logs/app-*.log') ?: [];
        rsort($files);
        $names = array_map('basename', $files);
        $pick = (string) $request->query('file', $names[0] ?? '');
        if ($pick !== '' && !in_array($pick, $names, true)) {
            throw new HttpException(404);
        }
        $lines = $pick !== '' ? self::tail(STORAGE_PATH . '/logs/' . $pick, 300) : [];
        return $this->view('admin/logs', ['title' => 'Error log', 'files' => array_slice($names, 0, 30), 'pick' => $pick, 'lines' => $lines]);
    }

    /** Last $n lines of a file without reading the whole file. */
    private static function tail(string $path, int $n): array
    {
        $size = (int) @filesize($path);
        $fh = @fopen($path, 'rb');
        if ($fh === false) {
            return [];
        }
        $chunk = min($size, 256 * 1024);
        fseek($fh, -$chunk, SEEK_END);
        $data = (string) fread($fh, $chunk);
        fclose($fh);
        $lines = preg_split('/\r?\n/', rtrim($data)) ?: [];
        if ($chunk < $size) {
            array_shift($lines); // first line may be partial
        }
        return array_reverse(array_slice($lines, -$n));
    }
}
