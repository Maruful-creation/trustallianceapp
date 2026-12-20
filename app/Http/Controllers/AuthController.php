<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'status' => 'active',
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended($this->landingPath($request->user()));
        }

        return back()->withErrors(['email' => 'The credentials provided are invalid.'])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    private function landingPath(User $user): string
    {
        if ($user->role === 'Super Admin') {
            return '/dashboard';
        }

        $paths = [
            'dashboard' => '/dashboard',
            'approvals' => '/approvals',
            'members' => '/members',
            'applications' => '/modules/applications',
            'kyc' => '/modules/kyc',
            'status' => '/modules/status',
            'shares' => '/shares',
            'register' => '/modules/register',
            'nav' => '/modules/nav',
            'accounting' => '/modules/accounting',
            'accounts' => '/modules/accounts',
            'vouchers' => '/modules/vouchers',
            'ledger' => '/modules/ledger',
            'bank' => '/modules/bank',
            'projects' => '/modules/projects',
            'governance' => '/modules/governance',
            'withdrawals' => '/modules/withdrawals',
            'reports' => '/modules/reports',
        ];

        $allowedModules = DB::table('role_module_permissions')
            ->where('role', $user->role)
            ->where('can_view', true)
            ->pluck('module_key')
            ->all();

        foreach ($paths as $module => $path) {
            if (in_array($module, $allowedModules, true)) {
                return $path;
            }
        }

        return '/login';
    }
}
