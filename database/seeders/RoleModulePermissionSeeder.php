<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleModulePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roleModules = [
            'Treasurer' => ['dashboard', 'approvals', 'members', 'applications', 'shares', 'register', 'nav', 'accounting', 'accounts', 'vouchers', 'ledger', 'bank', 'projects', 'governance', 'withdrawals', 'reports'],
            'Accountant' => ['dashboard', 'approvals', 'shares', 'accounting', 'accounts', 'vouchers', 'ledger', 'bank', 'reports'],
            'Operator' => ['dashboard', 'members', 'applications', 'shares'],
            'Auditor' => ['dashboard', 'approvals', 'members', 'register', 'nav', 'accounting', 'accounts', 'vouchers', 'ledger', 'bank', 'projects', 'governance', 'withdrawals', 'reports'],
            'Member' => ['dashboard', 'members', 'applications', 'status', 'shares', 'reports'],
        ];

        foreach ($roleModules as $role => $allowedModules) {
            foreach (config('erp_modules') as $moduleKey => $moduleName) {
                DB::table('role_module_permissions')->updateOrInsert(
                    ['role' => $role, 'module_key' => $moduleKey],
                    [
                        'can_view' => in_array($moduleKey, $allowedModules, true),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
