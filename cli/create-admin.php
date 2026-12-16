<?php
/**
 * For MANUAL installs (database/install.sql imported via phpMyAdmin, config/config.php written by hand).
 * Creates the first super admin, the first company with default roles, and locks the installer.
 *   php cli/create-admin.php "Admin Name" admin@example.com "Business Name" 27
 * The password is read from the terminal (never pass it as an argument: it would be saved in shell history).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Services\IndianStates;
use App\Services\Permissions;

[$_, $name, $email, $company, $state] = array_pad($argv, 5, '');
$email = strtolower(trim($email));
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $company === '' || IndianStates::name($state) === null) {
    fwrite(STDERR, "Usage: php cli/create-admin.php \"Admin Name\" admin@example.com \"Business Name\" <2-digit state code>\n");
    exit(1);
}
if (is_file(STORAGE_PATH . '/installed.lock')) {
    fwrite(STDERR, "Already installed (storage/installed.lock exists).\n");
    exit(1);
}
if ((int) Database::value('SELECT COUNT(*) FROM users') > 0) {
    fwrite(STDERR, "Users already exist. This tool only creates the first administrator.\n");
    exit(1);
}
echo 'Password for ' . $email . ': ';
$password = trim((string) fgets(STDIN));
if (($err = Validator::passwordStrength($password)) !== null) {
    fwrite(STDERR, $err . "\n");
    exit(1);
}
Database::transaction(static function () use ($name, $email, $company, $state, $password): void {
    $userId = Database::insert('users', ['name' => $name, 'email' => $email, 'password_hash' => Auth::hashPassword($password),
        'is_super_admin' => 1, 'email_verified_at' => date('Y-m-d H:i:s'), 'password_changed_at' => date('Y-m-d H:i:s')]);
    $companyId = Database::insert('companies', ['name' => $company, 'state_code' => $state, 'created_by' => $userId]);
    $branchId = Database::insert('branches', ['company_id' => $companyId, 'name' => 'Head Office', 'code' => 'HO', 'state_code' => $state, 'is_head_office' => 1]);
    $roles = Permissions::seedCompanyRoles($companyId);
    Database::insert('company_users', ['company_id' => $companyId, 'user_id' => $userId, 'role_id' => $roles['owner'], 'branch_id' => $branchId]);
    Database::query("INSERT INTO app_settings (setting_key, setting_value) VALUES ('app_version', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", [app_version()]);
});
file_put_contents(STORAGE_PATH . '/installed.lock', 'Installed (CLI) ' . date('c') . "\n");
echo "Administrator created and installer locked. You can log in now.\n";
