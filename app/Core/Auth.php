<?php
declare(strict_types=1);

namespace App\Core;

use App\Services\Permissions;

/**
 * Session authentication, company (tenant) context and role-based permissions.
 * The active company id lives in the session and is only set after a membership
 * check, so every tenant-scoped query can trust Auth::companyId().
 */
final class Auth
{
    private static ?array $user = null;

    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    /**
     * @return array{ok:bool, error?:string, user?:array}
     */
    public static function attempt(string $email, string $password, string $ip, string $userAgent): array
    {
        $email = strtolower(trim($email));
        if (RateLimiter::tooManyLoginAttempts($email, $ip)) {
            Audit::log('auth.login_blocked', 'user', null, null, ['email' => $email], null);
            return ['ok' => false, 'error' => 'Too many failed attempts. Try again in ' . (int) ceil(RateLimiter::window() / 60) . ' minutes.'];
        }

        $user = Database::fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
        // Always run a hash verification to keep timing similar for unknown emails.
        $hash = $user['password_hash'] ?? password_hash('timing-equaliser', PASSWORD_BCRYPT);
        $valid = password_verify($password, $hash) && $user !== null;

        RateLimiter::recordLogin($email, $ip, $valid);
        if (!$valid) {
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => 'This account is disabled. Contact your administrator.'];
        }

        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        if (password_needs_rehash($user['password_hash'], $algo)) {
            Database::update('users', ['password_hash' => self::hashPassword($password)], 'id = :id', ['id' => $user['id']]);
        }
        return ['ok' => true, 'user' => $user];
    }

    /** Complete login after password (and TOTP, if enabled) succeeded. */
    public static function login(array $user, string $ip): void
    {
        Session::regenerate();
        $_SESSION['_user_id'] = (int) $user['id'];
        self::$user = null;
        Database::update('users', ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => substr($ip, 0, 45)],
            'id = :id', ['id' => $user['id']]);

        $companyId = self::defaultCompanyFor((int) $user['id'], (bool) $user['is_super_admin']);
        if ($companyId !== null) {
            self::switchCompany($companyId);
        }
        Audit::log('auth.login', 'user', (int) $user['id']);
    }

    public static function logout(): void
    {
        if (self::check()) {
            Audit::log('auth.logout', 'user', self::id());
        }
        Session::destroy();
        self::$user = null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['_user_id']) ? (int) $_SESSION['_user_id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user === null && self::check()) {
            // SELECT * keeps working whether or not newer migrations have run yet; secrets are removed below.
            self::$user = Database::fetch('SELECT * FROM users WHERE id = ?', [self::id()]);
            if (self::$user !== null) {
                unset(self::$user['password_hash'], self::$user['totp_secret']);
            }
            if (self::$user === null || self::$user['status'] !== 'active') {
                // User deleted/disabled while logged in.
                Session::destroy();
                self::$user = null;
            }
        }
        return self::$user;
    }

    public static function isSuperAdmin(): bool
    {
        return (bool) (self::user()['is_super_admin'] ?? false);
    }

    public static function companyId(): ?int
    {
        return isset($_SESSION['_company_id']) ? (int) $_SESSION['_company_id'] : null;
    }

    public static function branchId(): ?int
    {
        return isset($_SESSION['_branch_id']) ? (int) $_SESSION['_branch_id'] : null;
    }

    /** Company id for tenant-scoped queries; throws if no company is selected. */
    public static function tenantId(): int
    {
        $id = self::companyId();
        if ($id === null) {
            throw new HttpException(403, 'No company selected. Create or select a company first.');
        }
        return $id;
    }

    public static function switchCompany(int $companyId): void
    {
        $userId = self::id();
        if ($userId === null) {
            throw new HttpException(401);
        }
        $membership = Database::fetch(
            'SELECT cu.role_id, cu.branch_id, r.slug AS role_slug, r.name AS role_name
               FROM company_users cu
               JOIN companies c ON c.id = cu.company_id AND c.is_active = 1
               LEFT JOIN roles r ON r.id = cu.role_id
              WHERE cu.company_id = ? AND cu.user_id = ? AND cu.is_active = 1',
            [$companyId, $userId]
        );
        $super = (bool) Database::value('SELECT is_super_admin FROM users WHERE id = ?', [$userId]);
        if ($membership === null && !$super) {
            throw new HttpException(403, 'You are not a member of this company.');
        }
        if ($membership === null) {
            // Super admins can open any active company with full permissions.
            if (!Database::value('SELECT 1 FROM companies WHERE id = ? AND is_active = 1', [$companyId])) {
                throw new HttpException(404, 'Company not found.');
            }
        }
        $_SESSION['_company_id'] = $companyId;
        $_SESSION['_branch_id'] = $membership['branch_id'] ?? null;
        $_SESSION['_role'] = $membership['role_name'] ?? 'Super Admin';
        $_SESSION['_permissions'] = $membership
            ? Database::query('SELECT permission FROM role_permissions WHERE role_id = ?', [(int) $membership['role_id']])->fetchAll(\PDO::FETCH_COLUMN)
            : array_keys(Permissions::all());
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isSuperAdmin()) {
            return true;
        }
        return in_array($permission, $_SESSION['_permissions'] ?? [], true);
    }

    /** Refresh cached permissions (after a role is edited). */
    public static function refreshPermissions(): void
    {
        if (self::companyId() !== null) {
            self::switchCompany(self::companyId());
        }
    }

    public static function defaultCompanyFor(int $userId, bool $super): ?int
    {
        $id = Database::value(
            'SELECT cu.company_id FROM company_users cu JOIN companies c ON c.id = cu.company_id
              WHERE cu.user_id = ? AND cu.is_active = 1 AND c.is_active = 1 ORDER BY cu.id LIMIT 1',
            [$userId]
        );
        if ($id === null && $super) {
            $id = Database::value('SELECT id FROM companies WHERE is_active = 1 ORDER BY id LIMIT 1');
        }
        return $id === null ? null : (int) $id;
    }

    /** Companies the current user may switch to. */
    public static function companies(): array
    {
        if (!self::check()) {
            return [];
        }
        if (self::isSuperAdmin()) {
            return Database::fetchAll('SELECT id, name FROM companies WHERE is_active = 1 ORDER BY name');
        }
        return Database::fetchAll(
            'SELECT c.id, c.name FROM companies c JOIN company_users cu ON cu.company_id = c.id
              WHERE cu.user_id = ? AND cu.is_active = 1 AND c.is_active = 1 ORDER BY c.name',
            [self::id()]
        );
    }
}
