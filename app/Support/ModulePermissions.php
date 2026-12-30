<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModulePermissions
{
    private const SUBMODULE_ALIASES = [
        'membership.members' => 'members',
        'membership.applications' => 'applications',
        'membership.status' => 'status',
        'shares.purchases' => 'shares',
        'shares.transfer' => 'shares',
        'shares.register' => 'register',
        'shares.nav' => 'nav',
        'accounting.overview' => 'accounting',
        'accounting.accounts' => 'accounts',
        'accounting.vouchers' => 'vouchers',
        'accounting.ledger' => 'ledger',
        'accounting.bank' => 'bank',
    ];

    private function expandKeys(array $keys): array
    {
        $expanded = $keys;
        foreach ($keys as $key) {
            if (isset(self::SUBMODULE_ALIASES[$key])) {
                $expanded[] = self::SUBMODULE_ALIASES[$key];
            }
        }
        return array_fill_keys(array_values(array_unique($expanded)), true);
    }

    public function forUser(User $user): array
    {
        if ($user->role === 'Super Admin') {
            $keys = array_unique([
                ...array_keys(config('erp_modules', [])),
                ...array_keys(config('erp_submodules', [])),
            ]);
            return $this->expandKeys($keys);
        }

        $hasOverrides = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->exists();

        if ($hasOverrides) {
            return $this->expandKeys(
                DB::table('user_module_permissions')
                    ->where('user_id', $user->id)
                    ->where('can_view', true)
                    ->pluck('module_key')
                    ->all()
            );
        }

        return $this->expandKeys(
            DB::table('role_module_permissions')
                ->where('role', $user->role)
                ->where('can_view', true)
                ->pluck('module_key')
                ->all()
        );
    }

    public function hasView(User $user, string $moduleKey): bool
    {
        if ($user->role === 'Super Admin') {
            return true;
        }

        $permissionKeys = [$moduleKey];
        foreach (self::SUBMODULE_ALIASES as $submoduleKey => $canonicalKey) {
            if ($canonicalKey === $moduleKey) {
                $permissionKeys[] = $submoduleKey;
            }
        }

        $override = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->whereIn('module_key', $permissionKeys)
            ->orderByRaw('CASE WHEN module_key = ? THEN 0 ELSE 1 END', [$moduleKey])
            ->first();

        if ($override) {
            return (bool) $override->can_view;
        }

        $hasAnyOverride = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->exists();

        if ($hasAnyOverride) {
            return false;
        }

        return DB::table('role_module_permissions')
            ->where('role', $user->role)
            ->where('module_key', $moduleKey)
            ->where('can_view', true)
            ->exists();
    }

    public function canPost(User $user, string $moduleKey): bool
    {
        if ($user->role === 'Super Admin') {
            return true;
        }

        $override = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->where('module_key', $moduleKey)
            ->first();

        if ($override) {
            return (bool) $override->can_post;
        }

        $hasAnyOverride = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->exists();

        if ($hasAnyOverride) {
            return false;
        }

        return DB::table('role_module_permissions')
            ->where('role', $user->role)
            ->where('module_key', $moduleKey)
            ->where('can_post', true)
            ->exists();
    }
}
