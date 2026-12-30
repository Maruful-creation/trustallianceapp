<?php

namespace App\Http\Middleware;

use App\Models\Member;
use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'Member', 403);

        $companyId = app(CompanyContext::class)->id();
        $members = Member::query()
            ->where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->get();

        abort_unless($members->count() === 1, 403, 'Your account is not linked to exactly one member record.');

        $request->attributes->set('memberPortalMember', $members->first());

        return $next($request);
    }
}
