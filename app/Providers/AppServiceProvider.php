<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\Member;
use App\Models\User;
use App\Support\CompanyContext;
use App\Support\ModulePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CompanyContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::before(static function (?User $user): ?bool {
            return $user !== null && $user->role === 'Super Admin' ? true : null;
        });

        View::composer('layouts.app', static function ($view): void {
            $user = auth()->user();
            $moduleAccess = [];
            $companyContext = app(CompanyContext::class);
            $activeCompany = $companyContext->company();

            if ($user?->role === 'Super Admin') {
                $moduleAccess = app(ModulePermissions::class)->forUser($user);
            } elseif ($user) {
                $moduleAccess = app(ModulePermissions::class)->forUser($user);
            }

            $profileMember = $user?->role === 'Member'
                ? Member::query()->where('user_id', $user->id)->first()
                : null;

            $view->with([
                'moduleAccess' => $moduleAccess,
                'profileMember' => $profileMember,
                'activeCompany' => $activeCompany,
                'currency' => $activeCompany?->currency ?? 'BDT',
                'availableCompanies' => $user?->role === 'Super Admin'
                    ? Company::query()->where('is_active', true)->orderBy('name')->get()
                    : collect(),
            ]);
        });
    }
}
