<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use PDO;

/** Installation logic used by the browser wizard (InstallController). */
final class Installer
{
    public const MIN_PHP = '8.1.0';

    /** @return list<array{label:string, ok:bool, required:bool, detail:string}> */
    public static function requirements(): array
    {
        $checks = [];
        $checks[] = ['label' => 'PHP ' . self::MIN_PHP . ' or newer', 'ok' => version_compare(PHP_VERSION, self::MIN_PHP, '>='),
            'required' => true, 'detail' => 'Current: ' . PHP_VERSION];
        $ext = [
            'pdo_mysql' => [true, 'MySQL/MariaDB database access'],
            'bcmath' => [true, 'Exact decimal arithmetic for money'],
            'mbstring' => [true, 'Unicode text handling'],
            'json' => [true, 'API and data storage'],
            'openssl' => [true, 'Secure random tokens, SMTP TLS'],
            'session' => [true, 'Login sessions'],
            'fileinfo' => [true, 'Upload type validation'],
            'zip' => [false, 'Backups and Excel files (needed in later modules)'],
            'gd' => [false, 'Image processing for logos / PDFs'],
            'curl' => [false, 'Optional integrations'],
            'intl' => [false, 'Optional locale formatting'],
        ];
        foreach ($ext as $name => [$required, $why]) {
            $checks[] = ['label' => "PHP extension: $name", 'ok' => extension_loaded($name), 'required' => $required, 'detail' => $why];
        }
        foreach (['config', 'storage', 'storage/logs', 'storage/sessions', 'storage/cache', 'storage/backups', 'storage/uploads', 'storage/tmp'] as $dir) {
            $path = BASE_PATH . '/' . $dir;
            $checks[] = ['label' => "Writable: $dir/", 'ok' => is_dir($path) && is_writable($path), 'required' => true,
                'detail' => is_dir($path) ? 'Set folder permission to 755 (or 775 if your host requires it)' : 'Folder missing - re-upload the package'];
        }
        $checks[] = ['label' => 'HTTPS connection', 'ok' => is_https(), 'required' => false,
            'detail' => 'Enable the free AutoSSL certificate in cPanel > SSL/TLS Status'];
        $checks[] = ['label' => 'Memory limit', 'ok' => self::memoryBytes() === -1 || self::memoryBytes() >= 128 * 1024 * 1024, 'required' => false,
            'detail' => 'Current: ' . ini_get('memory_limit') . ' (128M or more recommended)'];
        $checks[] = ['label' => 'max_execution_time', 'ok' => (int) ini_get('max_execution_time') === 0 || (int) ini_get('max_execution_time') >= 30,
            'required' => false, 'detail' => 'Current: ' . ini_get('max_execution_time') . 's'];
        $checks[] = ['label' => 'Redis extension (optional cache)', 'ok' => extension_loaded('redis'), 'required' => false, 'detail' => 'Optional'];
        $checks[] = ['label' => 'Memcached extension (optional cache)', 'ok' => extension_loaded('memcached'), 'required' => false, 'detail' => 'Optional'];
        return $checks;
    }

    public static function requirementsMet(): bool
    {
        foreach (self::requirements() as $c) {
            if ($c['required'] && !$c['ok']) {
                return false;
            }
        }
        return true;
    }

    private static function memoryBytes(): int
    {
        $v = trim((string) ini_get('memory_limit'));
        if ($v === '-1') {
            return -1;
        }
        $unit = strtolower(substr($v, -1));
        $n = (int) $v;
        return match ($unit) { 'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n };
    }

    /** @return array{ok:bool, version?:string, error?:string, has_tables?:bool} */
    public static function testConnection(array $db): array
    {
        try {
            $pdo = Database::connect($db);
            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $isMaria = stripos($version, 'mariadb') !== false;
            $num = preg_replace('/[^0-9.].*$/', '', $version);
            $supported = $isMaria ? version_compare($num, '10.3.0', '>=') : version_compare($num, '5.7.0', '>=');
            if (!$supported) {
                return ['ok' => false, 'error' => "Database server $version is too old. Need MySQL 5.7+ or MariaDB 10.3+."];
            }
            $engines = $pdo->query("SELECT SUPPORT FROM information_schema.ENGINES WHERE ENGINE = 'InnoDB'")->fetchColumn();
            if (!in_array($engines, ['YES', 'DEFAULT'], true)) {
                return ['ok' => false, 'error' => 'InnoDB storage engine is not available.'];
            }
            $hasTables = (bool) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'")->fetchColumn();
            return ['ok' => true, 'version' => $version, 'has_tables' => $hasTables];
        } catch (\PDOException $e) {
            $msg = $e->getMessage();
            // Never echo the password; PDO messages do not include it, but strip DSN details anyway.
            $msg = preg_replace('/\(using password: (YES|NO)\)/', '', $msg);
            return ['ok' => false, 'error' => 'Connection failed: ' . $msg];
        }
    }

    /**
     * Perform installation. $data keys: db (array), app_url, force_https, admin_name, admin_email,
     * admin_password, company (array), demo (bool).
     */
    public static function install(array $data): void
    {
        if (Config::isInstalled()) {
            throw new \RuntimeException('Application is already installed.');
        }
        $pdo = Database::connect($data['db']);
        Database::setPdo($pdo);

        (new Migrator($pdo))->migrate();

        $existing = Database::value('SELECT COUNT(*) FROM users');
        if ((int) $existing > 0) {
            throw new \RuntimeException('The database already contains users. Use an empty database or remove the existing tables.');
        }

        $companyId = Database::transaction(static function () use ($data): int {
            $userId = Database::insert('users', [
                'name' => $data['admin_name'],
                'email' => strtolower($data['admin_email']),
                'password_hash' => Auth::hashPassword($data['admin_password']),
                'is_super_admin' => 1,
                'email_verified_at' => date('Y-m-d H:i:s'), // the installing administrator; same rule as existing users at upgrade
                'status' => 'active',
                'password_changed_at' => date('Y-m-d H:i:s'),
            ]);
            $c = $data['company'];
            $companyId = Database::insert('companies', [
                'name' => $c['name'],
                'legal_name' => $c['legal_name'] ?: null,
                'gstin' => $c['gstin'] ?: null,
                'pan' => $c['pan'] ?: null,
                'state_code' => $c['state_code'],
                'address_line1' => $c['address_line1'] ?: null,
                'city' => $c['city'] ?: null,
                'pincode' => $c['pincode'] ?: null,
                'phone' => $c['phone'] ?: null,
                'email' => $c['email'] ?: null,
                'created_by' => $userId,
            ]);
            $branchId = Database::insert('branches', [
                'company_id' => $companyId, 'name' => 'Head Office', 'code' => 'HO', 'gstin' => $c['gstin'] ?: null,
                'state_code' => $c['state_code'], 'address_line1' => $c['address_line1'] ?: null, 'city' => $c['city'] ?: null,
                'pincode' => $c['pincode'] ?: null, 'is_head_office' => 1,
            ]);
            $roles = Permissions::seedCompanyRoles($companyId);
            Database::insert('company_users', ['company_id' => $companyId, 'user_id' => $userId, 'role_id' => $roles['owner'], 'branch_id' => $branchId]);
            Database::query('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?), (?, ?)',
                ['app_version', app_version(), 'installed_at', date('c')]);
            Database::insert('app_updates', ['from_version' => '0.0.0', 'to_version' => app_version(), 'status' => 'completed',
                'notes' => 'Initial installation', 'performed_by' => $userId]);
            if (!empty($data['demo'])) {
                self::installDemo($companyId, $userId);
            }
            return $companyId;
        });

        Config::write([
            'app' => [
                'name' => 'AMJAM Solutions',
                'url' => rtrim($data['app_url'], '/'),
                'env' => 'production',
                'debug' => false,
                'timezone' => 'Asia/Kolkata',
                'force_https' => (bool) $data['force_https'],
                'key' => bin2hex(random_bytes(32)),
            ],
            'db' => [
                'host' => $data['db']['host'],
                'port' => (int) $data['db']['port'],
                'name' => $data['db']['name'],
                'user' => $data['db']['user'],
                'pass' => $data['db']['pass'],
            ],
            'mail' => [
                'enabled' => false, 'host' => '', 'port' => 587, 'encryption' => 'tls',
                'username' => '', 'password' => '', 'from_email' => $data['admin_email'], 'from_name' => 'AMJAM Solutions',
            ],
        ]);
        file_put_contents(STORAGE_PATH . '/installed.lock', 'Installed ' . date('c') . ' company=' . $companyId . "\n", LOCK_EX);
    }

    private static function installDemo(int $companyId, int $userId): void
    {
        $sql = (string) file_get_contents(DATABASE_PATH . '/demo_data.sql');
        $sql = str_replace(['{{COMPANY_ID}}', '{{USER_ID}}'], [(string) $companyId, (string) $userId], $sql);
        foreach (Migrator::splitStatements($sql) as $stmt) {
            Database::pdo()->exec($stmt);
        }
    }
}
