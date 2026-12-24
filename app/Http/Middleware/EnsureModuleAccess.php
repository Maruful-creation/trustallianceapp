<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ModulePermissions;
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
        abort_unless(
            is_string($moduleKey)
            && (
                array_key_exists($moduleKey, config('erp_modules', []))
                || array_key_exists($moduleKey, config('erp_submodules', []))
            ),
            404
        );

        $hasAccess = app(ModulePermissions::class)->hasView($user, $moduleKey);

        abort_unless($hasAccess, 403, 'Your role does not have access to this panel.');

        return $next($request);
    }
}
