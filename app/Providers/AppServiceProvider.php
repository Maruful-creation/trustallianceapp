<?php

namespace App\Providers;

use App\Filesystem\VercelBlobAdapter;
use App\Models\Company;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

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
        Storage::extend('vercel_blob', function ($app, array $config): FilesystemAdapter {
            $adapter = new VercelBlobAdapter(
                $config['token'] ?? '',
                $config['store_id'] ?? ''
            );

            return new FilesystemAdapter(
                new Filesystem($adapter, $config),
                $adapter,
                $config
            );
        });

        Gate::before(static function (?User $user): ?bool {
            return $user !== null && $user->role === 'Super Admin' ? true : null;
        });

        View::composer('layouts.app', static function ($view): void {
            $user = auth()->user();
            $moduleAccess = [];
            $companyContext = app(CompanyContext::class);
            $activeCompany = $companyContext->company();

            if ($user?->role === 'Super Admin') {
                $moduleAccess = array_fill_keys(array_keys(config('erp_modules')), true);
            } elseif ($user) {
                $moduleAccess = array_fill_keys(
                    DB::table('role_module_permissions')
                        ->where('role', $user->role)
                        ->where('can_view', true)
                        ->pluck('module_key')
                        ->all(),
                    true
                );
            }

            $view->with([
                'moduleAccess' => $moduleAccess,
                'activeCompany' => $activeCompany,
                'currency' => $activeCompany?->currency ?? 'BDT',
                'availableCompanies' => $user?->role === 'Super Admin'
                    ? Company::query()->where('is_active', true)->orderBy('name')->get()
                    : collect(),
            ]);
        });
    }
}
