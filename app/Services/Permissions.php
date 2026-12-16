<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Permission registry (source of truth, in code) and default role templates.
 * Keys for modules delivered in later phases are registered now so roles
 * created today keep working as modules are added.
 */
final class Permissions
{
    private const MODULES = [
        'dashboard' => ['view'],
        'calculator' => ['use', 'history', 'history_delete'],
        'billing' => ['view', 'create', 'edit', 'cancel'],
        'quotations' => ['view', 'create', 'edit', 'delete'],
        'sales' => ['view', 'create', 'edit', 'cancel'],
        'purchases' => ['view', 'create', 'edit', 'cancel'],
        'products' => ['view', 'create', 'edit', 'delete'],
        'inventory' => ['view', 'adjust'],
        'warehouses' => ['view', 'manage'],
        'customers' => ['view', 'create', 'edit', 'delete'],
        'suppliers' => ['view', 'create', 'edit', 'delete'],
        'payments' => ['view', 'create', 'verify', 'delete'],
        'expenses' => ['view', 'create', 'edit', 'delete'],
        'income' => ['view', 'create', 'edit', 'delete'],
        'accounting' => ['view', 'journal', 'close_period'],
        'reports' => ['view', 'export'],
        'gst' => ['view', 'returns', 'einvoice', 'ewaybill'],
        'notes' => ['view', 'create', 'cancel'],
        'import_export' => ['import', 'export'],
        'backups' => ['create', 'restore', 'download'],
        'companies' => ['manage'],
        'branches' => ['manage'],
        'users' => ['view', 'manage'],
        'roles' => ['manage'],
        'settings' => ['manage'],
        'audit' => ['view'],
    ];

    /** Default role templates copied into each new company. */
    private const ROLE_TEMPLATES = [
        'owner' => ['name' => 'Owner', 'description' => 'Full access to this company.', 'grant' => '*'],
        'accountant' => ['name' => 'Accountant', 'description' => 'Accounting, GST, reports and transactions.',
            'grant' => ['dashboard.*', 'calculator.*', 'billing.*', 'quotations.*', 'sales.*', 'purchases.*', 'products.view',
                'inventory.view', 'customers.*', 'suppliers.*', 'payments.*', 'expenses.*', 'income.*', 'accounting.*',
                'reports.*', 'gst.*', 'notes.*', 'import_export.*', 'audit.view']],
        'billing' => ['name' => 'Billing Staff', 'description' => 'Create invoices, quotations and receipts.',
            'grant' => ['dashboard.view', 'calculator.use', 'calculator.history', 'billing.view', 'billing.create',
                'quotations.view', 'quotations.create', 'quotations.edit', 'sales.view', 'sales.create', 'products.view',
                'inventory.view', 'customers.view', 'customers.create', 'customers.edit', 'payments.view', 'payments.create']],
        'viewer' => ['name' => 'Viewer', 'description' => 'Read-only access.',
            'grant' => ['dashboard.view', 'calculator.use', 'calculator.history', 'billing.view', 'quotations.view', 'sales.view',
                'purchases.view', 'products.view', 'inventory.view', 'customers.view', 'suppliers.view', 'payments.view',
                'expenses.view', 'income.view', 'accounting.view', 'reports.view', 'gst.view', 'notes.view']],
    ];

    /** @return array<string,string> key => label */
    public static function all(): array
    {
        $out = [];
        foreach (self::MODULES as $module => $actions) {
            foreach ($actions as $a) {
                $out["$module.$a"] = ucfirst(str_replace('_', ' ', $module)) . ': ' . str_replace('_', ' ', $a);
            }
        }
        return $out;
    }

    public static function grouped(): array
    {
        return self::MODULES;
    }

    public static function expand(array|string $grant): array
    {
        $all = array_keys(self::all());
        if ($grant === '*') {
            return $all;
        }
        $out = [];
        foreach ($grant as $g) {
            if (str_ends_with($g, '.*')) {
                $prefix = substr($g, 0, -1);
                foreach ($all as $p) {
                    if (str_starts_with($p, $prefix)) {
                        $out[] = $p;
                    }
                }
            } elseif (in_array($g, $all, true)) {
                $out[] = $g;
            }
        }
        return array_values(array_unique($out));
    }

    /** Create the default roles for a company; returns slug => role id. */
    public static function seedCompanyRoles(int $companyId): array
    {
        $ids = [];
        foreach (self::ROLE_TEMPLATES as $slug => $tpl) {
            $roleId = Database::insert('roles', [
                'company_id' => $companyId,
                'name' => $tpl['name'],
                'slug' => $slug,
                'description' => $tpl['description'],
                'is_system' => 1,
            ]);
            foreach (self::expand($tpl['grant']) as $perm) {
                Database::insert('role_permissions', ['role_id' => $roleId, 'permission' => $perm]);
            }
            $ids[$slug] = $roleId;
        }
        return $ids;
    }

    /** Give owner roles any permission added in a newer version (run after updates). */
    public static function syncOwnerRoles(): void
    {
        $all = array_keys(self::all());
        $owners = Database::fetchAll("SELECT id FROM roles WHERE slug = 'owner'");
        foreach ($owners as $r) {
            foreach ($all as $perm) {
                Database::query('INSERT IGNORE INTO role_permissions (role_id, permission) VALUES (?, ?)', [(int) $r['id'], $perm]);
            }
        }
    }
}
