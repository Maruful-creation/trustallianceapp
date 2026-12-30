<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Account;
use App\Models\Company;
use App\Models\Member;
use App\Models\NavRate;
use App\Models\ShareTransaction;
use App\Support\CompanyContext;
use App\Support\ModulePermissions;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;

class AdminController extends Controller
{
    private function authorizeSuperAdmin(Request $request): void
    {
        if ($request->user()->role !== 'Super Admin') {
            abort(403, 'Super Admin access is required.');
        }
    }

    public function dashboard(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('admin.dashboard', [
            'members' => Member::count(),
            'users' => User::where('company_id', app(CompanyContext::class)->id())->count(),
            'pendingShares' => ShareTransaction::where('status', 'pending')->count(),
            'auditEvents' => AuditLog::count(),
        ]);
    }

    public function users(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $search = trim((string) $request->query('search'));
        $users = User::where('company_id', app(CompanyContext::class)->id())
            ->with('member')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhereHas('member', function ($memberQuery) use ($search): void {
                            $memberQuery->where('member_code', 'like', '%' . $search . '%')
                                ->orWhere('mobile', 'like', '%' . $search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'members' => Member::with('user')->latest()->paginate(20, ['*'], 'members_page'),
            'companyName' => app(CompanyContext::class)->company()?->name ?? 'Main Office',
            'search' => $search,
        ]);
    }

    public function createUser(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role' => ['required', 'in:Super Admin,User'],
            'status' => ['required', 'in:active,suspended'],
        ]);

        $user = DB::transaction(function () use ($data, $request): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => $data['role'],
                'status' => $data['status'],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'admin.user.created',
                'entity_type' => User::class,
                'entity_id' => $user->id,
                'details' => json_encode([
                    'summary' => 'User account created.',
                    'after' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'status' => $user->status,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);

            return $user;
        });

        return redirect()->route('admin.users')->with('success', 'User "' . $user->name . '" created successfully.');
    }

    public function updateMemberEmail(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $email = strtolower(trim((string) $request->input('email')));
        $emailRules = [
            'required',
            'email',
            'max:255',
            Rule::unique('members', 'email')->ignore($member->id)->where('company_id', app(CompanyContext::class)->id()),
        ];

        if ($member->user_id !== null) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($member->user_id);
        } else {
            $emailRules[] = Rule::unique('users', 'email');
        }

        $data = Validator::make(
            ['email' => $email],
            ['email' => $emailRules],
            ['email.unique' => 'This email is already assigned to another member or login account.']
        )->validate();

        $beforeEmail = $member->email;
        DB::transaction(function () use ($member, $data, $request, $beforeEmail) {
            $member->email = $data['email'];
            $member->save();

            if ($member->user) {
                $member->user->email = $data['email'];
                $member->user->email_verified_at = null;
                $member->user->save();
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'admin.member.email_updated',
                'entity_type' => Member::class,
                'entity_id' => $member->id,
                'details' => json_encode([
                    'summary' => 'Member email updated.',
                    'before' => ['email' => $beforeEmail],
                    'after' => ['email' => $data['email']],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Member email updated.');
    }

    public function inviteMemberAccount(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        if ($member->status !== 'active') {
            return back()->withErrors(['member' => 'Login accounts are available only for approved members.']);
        }

        $user = $member->user;
        if ($member->user_id !== null && $user === null) {
            return back()->withErrors(['member' => 'The linked login account could not be found.']);
        }

        if ($user === null) {
            $email = strtolower(trim((string) $member->email));
            $data = Validator::make(['email' => $email], [
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            ], [
                'email.required' => 'Add an email address before creating a login account.',
                'email.unique' => 'This email is already assigned to a login account.',
            ])->validate();

            $user = DB::transaction(function () use ($member, $data, $request) {
                $createdUser = User::create([
                    'name' => $member->full_name,
                    'email' => $data['email'],
                    'password' => Str::random(64),
                    'role' => 'User',
                    'status' => 'active',
                ]);
                $member->user()->associate($createdUser);
                $member->save();

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'admin.member.login_created',
                    'entity_type' => Member::class,
                    'entity_id' => $member->id,
                    'details' => json_encode([
                        'summary' => 'Member login account created.',
                        'after' => [
                            'user_id' => $createdUser->id,
                            'email' => $createdUser->email,
                            'role' => $createdUser->role,
                            'status' => $createdUser->status,
                        ],
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'ip_address' => $request->ip(),
                ]);

                return $createdUser;
            });
        }

        if ($user->status !== 'active') {
            return back()->withErrors(['member' => 'Activate the linked login account before sending a setup link.']);
        }

        $status = Password::sendResetLink(['email' => $user->email]);
        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors(['email' => __($status)]);
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'admin.member.password_setup_sent',
            'entity_type' => Member::class,
            'entity_id' => $member->id,
            'details' => json_encode([
                'summary' => 'Member password setup link issued.',
                'after' => ['user_id' => $user->id, 'email' => $user->email],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
        ]);

        $message = config('mail.default') === 'log'
            ? 'Login account is ready. The setup email was written to the application log because mail delivery is set to log.'
            : 'Login account is ready. A password setup link was sent to the member email.';

        return back()->with('success', $message);
    }

    private function permissionGroups(): array
    {
        return [
            'Dashboard & Approvals' => [
                'dashboard' => [],
                'approvals' => [],
            ],
            'Membership' => [
                'members' => ['membership.members'],
                'applications' => ['membership.applications'],
                'kyc' => [],
                'status' => ['membership.status'],
            ],
            'Share Capital' => [
                'shares' => ['shares.purchases', 'shares.transfer'],
                'register' => ['shares.register'],
                'nav' => ['shares.nav'],
            ],
            'Finance & Investments' => [
                'accounting' => ['accounting.overview'],
                'accounts' => ['accounting.accounts'],
                'vouchers' => ['accounting.vouchers'],
                'ledger' => ['accounting.ledger'],
                'bank' => ['accounting.bank'],
                'projects' => [],
            ],
            'Governance' => [
                'governance' => [],
                'withdrawals' => [],
            ],
            'Reports' => [
                'reports' => [],
            ],
        ];
    }

    public function userPermissions(Request $request, User $user): View
    {
        $this->authorizeSuperAdmin($request);
        abort_unless((int) $user->company_id === app(CompanyContext::class)->id(), 404);
        abort_unless($user->role === 'User', 404);

        $moduleKeys = array_unique([
            ...array_keys(config('erp_modules')),
            ...array_keys(config('erp_submodules', [])),
        ]);
        $permissions = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->where('can_view', true)
            ->pluck('module_key')
            ->all();
        $postPermissions = DB::table('user_module_permissions')
            ->where('user_id', $user->id)
            ->where('can_post', true)
            ->pluck('module_key')
            ->all();
        $hasOverrides = DB::table('user_module_permissions')->where('user_id', $user->id)->exists();
        $keyGroups = [];
        foreach ($this->permissionGroups() as $group => $items) {
            foreach ($items as $moduleKey => $submenuKeys) {
                $keyGroups[$moduleKey] = $group;
                foreach ($submenuKeys as $submenuKey) {
                    $keyGroups[$submenuKey] = $group;
                }
            }
        }
        $permissionOptions = [];
        foreach (array_merge(config('erp_modules'), config('erp_submodules', [])) as $moduleKey => $moduleLabel) {
            $normalizedLabel = mb_strtolower(trim($moduleLabel));
            if (!isset($permissionOptions[$normalizedLabel])) {
                $permissionOptions[$normalizedLabel] = [
                    'label' => $moduleLabel,
                    'keys' => [],
                    'group' => $keyGroups[$moduleKey] ?? 'Other',
                ];
            }
            $permissionOptions[$normalizedLabel]['keys'][] = $moduleKey;
        }
        $permissionOptionGroups = [];
        foreach ($permissionOptions as $option) {
            $permissionOptionGroups[$option['group']][] = $option;
        }
        $enabledPermissionCount = count(array_filter(
            $permissionOptions,
            static fn (array $option): bool => count(array_intersect($option['keys'], $permissions)) > 0
        ));
        $postPermissionOptions = [
            'approvals' => 'All Approvals',
            'vouchers' => 'Post Vouchers & Journals',
            'shares.purchases' => 'Approve Share Purchases',
            'membership.applications' => 'Approve Membership Applications',
        ];

        return view('admin.user-permissions', [
            'targetUser' => $user,
            'modules' => config('erp_modules'),
            'submodules' => config('erp_submodules', []),
            'permissionOptions' => $permissionOptions,
            'permissionOptionGroups' => $permissionOptionGroups,
            'permissionGroups' => $this->permissionGroups(),
            'moduleKeys' => $moduleKeys,
            'permissions' => $permissions,
            'postPermissions' => $postPermissions,
            'postPermissionOptions' => $postPermissionOptions,
            'enabledPermissionCount' => $enabledPermissionCount,
            'hasOverrides' => $hasOverrides,
        ]);
    }

    public function updateUserPermissions(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_unless((int) $user->company_id === app(CompanyContext::class)->id(), 404);
        abort_unless($user->role === 'User', 404);

        $moduleKeys = array_unique([
            ...array_keys(config('erp_modules')),
            ...array_keys(config('erp_submodules', [])),
        ]);
        $data = $request->validate([
            'permission_mode' => ['required', 'in:inherit,custom'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', 'in:' . implode(',', $moduleKeys)],
            'post_permissions' => ['nullable', 'array'],
            'post_permissions.*' => ['string', 'distinct', 'in:' . implode(',', $moduleKeys)],
        ]);

        DB::transaction(function () use ($data, $moduleKeys, $request, $user): void {
            if ($data['permission_mode'] === 'inherit') {
                DB::table('user_module_permissions')->where('user_id', $user->id)->delete();
            } else {
                $allowed = $data['permissions'] ?? [];
                $postAllowed = $data['post_permissions'] ?? [];
                foreach ($moduleKeys as $moduleKey) {
                    DB::table('user_module_permissions')->updateOrInsert(
                        ['user_id' => $user->id, 'module_key' => $moduleKey],
                        [
                            'can_view' => in_array($moduleKey, $allowed, true),
                            'can_post' => in_array($moduleKey, $postAllowed, true),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'admin.user_permissions.updated',
                'entity_type' => User::class,
                'entity_id' => $user->id,
                'details' => json_encode([
                    'summary' => 'User-specific module permissions updated.',
                    'target_user' => $user->email,
                    'permission_mode' => $data['permission_mode'],
                    'modules' => $data['permissions'] ?? [],
                    'post_modules' => $data['post_permissions'] ?? [],
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('admin.users.permissions', $user)
            ->with('success', 'Login-specific module permissions updated.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_unless((int) $user->company_id === app(CompanyContext::class)->id(), 404);

        $data = $request->validate([
            'role' => ['required', 'in:Super Admin,User'],
            'status' => ['required', 'in:active,suspended'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== 'Super Admin') {
            return back()->withErrors(['role' => 'You cannot remove your own Super Admin role.']);
        }

        $passwordChanged = filled($data['password'] ?? null);
        $before = $user->only(['role', 'status']);
        $user->fill([
            'role' => $data['role'],
            'status' => $data['status'],
        ]);
        if ($passwordChanged) {
            $user->password = $data['password'];
            $user->remember_token = Str::random(60);
        }
        $user->save();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'admin.user.updated',
            'entity_type' => User::class,
            'entity_id' => $user->id,
            'details' => json_encode([
                'summary' => $passwordChanged
                            ? 'User type, status, and password updated.'
                            : 'User type or status updated.',
                'before' => $before,
                'after' => $user->only(['role', 'status']) + ['password_changed' => $passwordChanged],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
        ]);

        return back()->with(
            'success',
            $passwordChanged ? 'User type, status, and password updated.' : 'User type and status updated.'
        );
    }

    public function modules(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        $modules = [
            ['key' => 'members', 'name' => 'Members & KYC', 'description' => 'Applications, documents, nominees, and member status.', 'status' => 'Core available'],
            ['key' => 'shares', 'name' => 'Share Register', 'description' => 'Share purchases, certificates, holdings, and monthly activity.', 'status' => 'Core available'],
            ['key' => 'accounting', 'name' => 'Accounting', 'description' => 'Chart of accounts, vouchers, journals, ledger, and statements.', 'status' => 'Starter available'],
            ['key' => 'nav', 'name' => 'NAV Management', 'description' => 'Valuation calculations, approval, history, and locking.', 'status' => 'Super Admin approval required'],
            ['key' => 'bank', 'name' => 'Bank & Cash', 'description' => 'Bank accounts, cash book, reconciliation, and Super Admin approval.', 'status' => 'Super Admin approval required'],
            ['key' => 'projects', 'name' => 'Projects & Investments', 'description' => 'Project proposals, ledgers, valuations, and external investors.', 'status' => 'Super Admin approval required'],
            ['key' => 'governance', 'name' => 'Governance & Voting', 'description' => 'Meetings, resolutions, committee records, and dual thresholds.', 'status' => 'Super Admin approval required'],
            ['key' => 'withdrawals', 'name' => 'Withdrawals', 'description' => 'Notice, NAV settlement, 10% positive-profit deduction, and payments.', 'status' => 'Super Admin approval required'],
            ['key' => 'reports', 'name' => 'Reports & Exports', 'description' => 'Financial, member, project, and governance reports.', 'status' => 'Starter available'],
        ];

        foreach ($modules as &$module) {
            $module['enabled'] = (DB::table('system_settings')
                ->where('company_id', app(CompanyContext::class)->id())
                ->where('key', 'module.' . $module['key'] . '.enabled')
                ->value('value') ?? '1') === '1';
        }

        return view('admin.modules', compact('modules'));
    }

    public function updateModule(Request $request, string $module): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $allowed = ['members', 'shares', 'accounting', 'nav', 'bank', 'projects', 'governance', 'withdrawals', 'reports'];
        if (!in_array($module, $allowed, true)) {
            abort(404);
        }

        $enabled = $request->boolean('enabled') ? '1' : '0';
        DB::table('system_settings')->updateOrInsert(
            ['company_id' => app(CompanyContext::class)->id(), 'key' => 'module.' . $module . '.enabled'],
            ['value' => $enabled, 'group' => 'modules', 'updated_at' => now(), 'created_at' => now()]
        );

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'admin.module.updated',
            'entity_type' => 'Module',
            'entity_id' => null,
            'details' => ucfirst($module) . ' enabled=' . $enabled,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', ucfirst($module) . ' module setting updated.');
    }

    public function settings(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('admin.settings', [
            'activeCompany' => app(CompanyContext::class)->company(),
            'companies' => Company::query()->orderBy('name')->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')->ignore(app(CompanyContext::class)->id())],
            'address' => ['nullable', 'string', 'max:2000'],
            'timezone' => ['required', 'timezone'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $data['currency'] = strtoupper($data['currency']);

        $company = app(CompanyContext::class)->company();
        abort_unless($company, 404);
        $previousLogoPath = $company->logo_path;
        unset($data['logo']);
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('company-logos', config('filesystems.company_logos_disk'));
            if (!is_string($logoPath)) {
                throw new RuntimeException('Unable to save the uploaded company logo.');
            }
            $data['logo_path'] = $logoPath;
        }

        $company->update($data);

        if (isset($logoPath) && is_string($previousLogoPath) && !Storage::disk(config('filesystems.company_logos_disk'))->delete($previousLogoPath)) {
            Log::warning('Unable to remove a replaced company logo.', ['company_id' => $company->id]);
        }

        foreach ([
            'organization_name' => $data['name'],
            'timezone' => $data['timezone'],
            'currency' => $data['currency'],
        ] as $key => $value) {
            DB::table('system_settings')->updateOrInsert(
                ['company_id' => $company->id, 'key' => $key],
                ['value' => $value, 'group' => 'general', 'updated_at' => now(), 'created_at' => now()]
            );
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'admin.settings.updated',
            'entity_type' => Company::class,
            'entity_id' => $company->id,
            'details' => 'Company profile, timezone, and currency updated.',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Company settings updated.');
    }

    public function createCompany(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('admin.companies.create');
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('companies', 'name')],
            'address' => ['required', 'string', 'max:2000'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'timezone' => ['required', 'timezone'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $data['currency'] = strtoupper($data['currency']);
        unset($data['logo']);
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('company-logos', config('filesystems.company_logos_disk'));
            if (!is_string($logoPath)) {
                throw new RuntimeException('Unable to save the uploaded company logo.');
            }
            $data['logo_path'] = $logoPath;
        }

        $company = DB::transaction(function () use ($data, $request): Company {
            $company = Company::create($data);
            foreach ([
                ['code' => '1000', 'name' => 'Cash on Hand', 'type' => 'asset'],
                ['code' => '1010', 'name' => 'Bank Accounts', 'type' => 'asset'],
                ['code' => '3000', 'name' => "Members' Share Capital", 'type' => 'equity'],
                ['code' => '4000', 'name' => 'Investment Income', 'type' => 'income'],
                ['code' => '5000', 'name' => 'Administration Expense', 'type' => 'expense'],
            ] as $account) {
                Account::create($account + ['company_id' => $company->id, 'is_active' => true]);
            }
            NavRate::create([
                'company_id' => $company->id,
                'nav_per_share' => number_format((float) config('erp.share_face_value'), 4, '.', ''),
                'effective_date' => now()->toDateString(),
                'status' => 'draft',
                'calculation_mode' => 'manual',
                'created_by' => $request->user()->id,
            ]);

            DB::table('system_settings')->insert([
                ['company_id' => $company->id, 'key' => 'organization_name', 'value' => $company->name, 'group' => 'general', 'created_at' => now(), 'updated_at' => now()],
                ['company_id' => $company->id, 'key' => 'timezone', 'value' => $company->timezone, 'group' => 'general', 'created_at' => now(), 'updated_at' => now()],
                ['company_id' => $company->id, 'key' => 'currency', 'value' => $company->currency, 'group' => 'general', 'created_at' => now(), 'updated_at' => now()],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'admin.company.created',
                'entity_type' => Company::class,
                'entity_id' => $company->id,
                'details' => 'New company registered: ' . $company->name,
                'ip_address' => $request->ip(),
            ]);

            return $company;
        });

        $request->session()->put('active_company_id', $company->id);

        return redirect()->route('admin.settings')->with('success', 'Company registered. You are now working in ' . $company->name . '.');
    }

    public function switchCompany(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $request->validate([
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->where('is_active', true)],
        ]);
        $company = Company::query()->findOrFail($data['company_id']);
        $request->session()->put('active_company_id', $company->id);

        return back()->with('success', 'Active company changed to ' . $company->name . '.');
    }

    public function audit(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('admin.audit', [
            'logs' => AuditLog::latest()->paginate(30),
        ]);
    }
}
