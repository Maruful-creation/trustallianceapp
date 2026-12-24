<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModulePermissions
{
    public function forUser(User $user): array
    {
        if ($user->role === 'Super Admin') {
            $keys = array_unique([
                ...array_keys(config('erp_modules', [])),
                ...array_keys(config('erp_submodules', [])),
            ]);
            return array_fill_keys($keys, true);
        }

        $hasOverrides = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->exists();

        if ($hasOverrides) {
            return array_fill_keys(
                DB::table('user_module_permissions')
                    ->where('user_id', $user->id)
                    ->where('can_view', true)
                    ->pluck('module_key')
                    ->all(),
                true
            );
        }

        return array_fill_keys(
            DB::table('role_module_permissions')
                ->where('role', $user->role)
                ->where('can_view', true)
                ->pluck('module_key')
                ->all(),
            true
        );
    }

    public function hasView(User $user, string $moduleKey): bool
    {
        if ($user->role === 'Super Admin') {
            return true;
        }

        $override = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->where('module_key', $moduleKey)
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
