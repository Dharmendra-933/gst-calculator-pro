<?php
/**
 * Emergency password reset from the cPanel Terminal / SSH (works without SMTP):
 *   php cli/reset-password.php user@example.com
 * Prints a new random password once. The user should change it after logging in.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;

$email = strtolower(trim($argv[1] ?? ''));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php cli/reset-password.php user@example.com\n");
    exit(1);
}
$user = Database::fetch('SELECT id FROM users WHERE email = ?', [$email]);
if (!$user) {
    fwrite(STDERR, "No user with that email.\n");
    exit(1);
}
$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
$password = '';
for ($i = 0; $i < 14; $i++) {
    $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
}
$password .= '#' . random_int(10, 99);
Database::update('users', ['password_hash' => Auth::hashPassword($password), 'password_changed_at' => date('Y-m-d H:i:s'), 'status' => 'active'],
    'id = :id', ['id' => $user['id']]);
Database::query('DELETE FROM login_attempts WHERE email = ?', [$email]);
Audit::log('auth.password_reset_cli', 'user', (int) $user['id'], null, null, null);
echo "New temporary password for $email: $password\nChange it after logging in (Change password page).\n";
