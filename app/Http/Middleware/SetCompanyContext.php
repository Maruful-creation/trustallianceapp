<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 401);
        $companyContext = app(CompanyContext::class);

        if ($user->role === 'Super Admin') {
            $companyId = (int) $request->session()->get('active_company_id');
            $company = $companyId > 0
                ? Company::query()->where('is_active', true)->find($companyId)
                : null;

            if ($company === null) {
                $company = Company::query()->where('is_active', true)->orderBy('id')->first();
                abort_unless($company, 503, 'No active company is configured.');
                $request->session()->put('active_company_id', $company->id);
            }
        } else {
            $company = Company::query()
                ->where('is_active', true)
                ->find($user->company_id);
            abort_unless($company, 403, 'Your account is not assigned to an active company.');
        }

        $companyContext->set((int) $company->id);
        config(['app.timezone' => $company->timezone]);
        date_default_timezone_set($company->timezone);
        $request->attributes->set('activeCompany', $company);
        View::share('activeCompany', $company);
        View::share('currency', $company->currency);

        return $next($request);
    }
}
