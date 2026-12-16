<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\ValidationException;

/**
 * Self-service sign-up: creates a normal (non super admin) user, their own company,
 * a Head Office branch and the default company roles, all in one transaction.
 */
final class Registration
{
    /**
     * @param array{name:string,email:string,password:string,company_name:string,state_code:string,gstin:?string} $d
     * @return array{user_id:int, company_id:int}
     */
    public static function register(array $d): array
    {
        $email = strtolower(trim($d['email']));
        $gstin = $d['gstin'] !== null && $d['gstin'] !== '' ? Gstin::normalize($d['gstin']) : null;
        if ($gstin !== null && substr($gstin, 0, 2) !== $d['state_code']) {
            throw new ValidationException(['gstin' => 'The GSTIN starts with state code ' . substr($gstin, 0, 2)
                . ', which does not match the state you selected.']);
        }

        return Database::transaction(static function () use ($d, $email, $gstin): array {
            if (Database::value('SELECT COUNT(*) FROM users WHERE email = ?', [$email]) > 0) {
                throw new ValidationException(['email' => 'An account with this email already exists. Log in instead, or reset your password.']);
            }
            $userId = Database::insert('users', [
                'name' => $d['name'],
                'email' => $email,
                'password_hash' => Auth::hashPassword($d['password']),
                'is_super_admin' => 0,
                'status' => 'active',
                'password_changed_at' => date('Y-m-d H:i:s'),
            ]);
            $companyId = Database::insert('companies', [
                'name' => $d['company_name'],
                'gstin' => $gstin,
                'pan' => $gstin !== null ? substr($gstin, 2, 10) : null,
                'state_code' => $d['state_code'],
                'email' => $email,
                'created_by' => $userId,
            ]);
            $branchId = Database::insert('branches', [
                'company_id' => $companyId, 'name' => 'Head Office', 'code' => 'HO', 'gstin' => $gstin,
                'state_code' => $d['state_code'], 'is_head_office' => 1,
            ]);
            $roles = Permissions::seedCompanyRoles($companyId);
            Database::insert('company_users', [
                'company_id' => $companyId, 'user_id' => $userId, 'role_id' => $roles['owner'], 'branch_id' => $branchId,
            ]);
            return ['user_id' => $userId, 'company_id' => $companyId];
        });
    }
}
