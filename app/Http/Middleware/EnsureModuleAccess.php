<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        if ($user->role === 'Super Admin') {
            return $next($request);
        }

        $moduleKey = $module === 'route-module' ? $request->route('module') : $module;
        abort_unless(is_string($moduleKey) && array_key_exists($moduleKey, config('erp_modules', [])), 404);

        $hasAccess = DB::table('role_module_permissions')
            ->where('role', $user->role)
            ->where('module_key', $moduleKey)
            ->where('can_view', true)
            ->exists();

        abort_unless($hasAccess, 403, 'Your role does not have access to this panel.');

        return $next($request);
    }
}
