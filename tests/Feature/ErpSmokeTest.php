<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Company;
use Database\Seeders\ErpSeeder;
use Database\Seeders\RoleModulePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErpSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleModulePermissionSeeder::class);
    }

    private function companyId(): int
    {
        return (int) DB::table('companies')->orderBy('id')->value('id');
    }

    private function grantUserModules(User $user, array $view, array $post = []): void
    {
        foreach (array_unique([...$view, ...$post]) as $moduleKey) {
            DB::table('user_module_permissions')->updateOrInsert(
                ['user_id' => $user->id, 'module_key' => $moduleKey],
                [
                    'can_view' => in_array($moduleKey, $view, true),
                    'can_post' => in_array($moduleKey, $post, true),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    private function configureBootstrapAdminCredentials(): void
    {
        config([
            'erp.bootstrap_admin.email' => 'seed-admin@example.test',
            'erp.bootstrap_admin.password' => 'test-only-bootstrap-password-123',
        ]);
    }

    public function test_login_page_is_available(): void
    {
        $this->get('/login')->assertOk()->assertSee('TRUST ALLIANCE');
    }

    public function test_login_redirects_to_the_first_module_assigned_to_the_user(): void
    {
        $user = User::factory()->create(['role' => 'Operator']);
        DB::table('user_module_permissions')->insert([
            'user_id' => $user->id,
            'module_key' => 'bank',
            'can_view' => true,
            'can_post' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/modules/bank');
    }

    public function test_authenticated_user_can_open_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'Member']);
        DB::table('user_module_permissions')->insert([
            'user_id' => $user->id,
            'module_key' => 'dashboard',
            'can_view' => true,
            'can_post' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Executive Dashboard');
    }

    public function test_user_module_permissions_and_company_data_are_scoped_to_the_login(): void
    {
        $user = User::factory()->create(['role' => 'Accountant']);
        $otherUser = User::factory()->create(['role' => 'Auditor']);
        $admin = User::factory()->create(['role' => 'Super Admin']);

        DB::table('user_module_permissions')->insert([
            'user_id' => $user->id,
            'module_key' => 'bank',
            'can_view' => true,
            'can_post' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_module_permissions')->insert([
            'user_id' => $user->id,
            'module_key' => 'accounting.vouchers',
            'can_view' => true,
            'can_post' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ownedMember = \App\Models\Member::create([
            'member_code' => 'TA-OWNED-BY-USER',
            'created_by' => $user->id,
            'full_name' => 'Owned by User',
            'mobile' => '01700000090',
            'status' => 'active',
        ]);
        $otherMember = \App\Models\Member::create([
            'member_code' => 'TA-OWNED-BY-OTHER',
            'created_by' => $otherUser->id,
            'full_name' => 'Owned by Other User',
            'mobile' => '01700000091',
            'status' => 'active',
        ]);

        $permissions = app(\App\Support\ModulePermissions::class);
        $this->assertTrue($permissions->hasView($user, 'bank'));
        $this->assertFalse($permissions->hasView($otherUser, 'bank'));
        $this->assertTrue($permissions->canPost($user, 'vouchers'));
        $this->assertFalse($permissions->canPost($otherUser, 'vouchers'));
        $this->assertTrue($permissions->hasView($admin, 'bank'));
        $this->assertSame('User', $user->role);

        $this->actingAs($user);
        $this->assertSame([$ownedMember->id], \App\Models\Member::query()->pluck('id')->all());

        $this->actingAs($otherUser);
        $this->assertSame([$otherMember->id], \App\Models\Member::query()->pluck('id')->all());

        $this->actingAs($admin);
        $this->assertCount(2, \App\Models\Member::query()->get());
    }

    public function test_member_sees_only_member_portal_navigation_and_own_login_identifiers(): void
    {
        $user = User::factory()->create([
            'role' => 'Member',
            'email' => 'member.portal@example.test',
        ]);
        \App\Models\Member::create([
            'member_code' => 'TA-MEMBER-PORTAL',
            'user_id' => $user->id,
            'full_name' => 'Member Portal User',
            'mobile' => '01700000020',
            'status' => 'active',
        ]);
        foreach (['dashboard', 'reports', 'shares', 'status', 'members'] as $moduleKey) {
            DB::table('user_module_permissions')->insert([
                'user_id' => $user->id,
                'module_key' => $moduleKey,
                'can_view' => true,
                'can_post' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($user)
            ->get(route('member.login-ids'))
            ->assertOk()
            ->assertSee('Login IDs')
            ->assertSee('Reports')
            ->assertSee('Activity')
            ->assertSee('Status')
            ->assertSee('My Profile')
            ->assertSee('member.portal@example.test')
            ->assertSee('TA-MEMBER-PORTAL')
            ->assertSee('Dashboard')
            ->assertDontSee('Governance')
            ->assertDontSee('Users &amp; Roles');
    }

    public function test_individual_module_permissions_are_rendered_in_the_member_sidebar(): void
    {
        $user = User::factory()->create(['role' => 'Member']);
        \App\Models\Member::create([
            'member_code' => 'TA-PERMISSION-MEMBER',
            'user_id' => $user->id,
            'full_name' => 'Permission Member',
            'mobile' => '01700000025',
            'status' => 'active',
        ]);

        foreach (['dashboard', 'bank', 'accounting', 'vouchers'] as $moduleKey) {
            DB::table('user_module_permissions')->insert([
                'user_id' => $user->id,
                'module_key' => $moduleKey,
                'can_view' => true,
                'can_post' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($user)
            ->get(route('member.login-ids'))
            ->assertOk()
            ->assertSee('Banking')
            ->assertSee('Accounting')
            ->assertSee('Vouchers &amp; Journals', false);
    }

    public function test_member_portal_pages_only_show_the_authenticated_members_records(): void
    {
        $user = User::factory()->create(['role' => 'Member']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-OWN-PORTAL',
            'user_id' => $user->id,
            'full_name' => 'Own Portal Member',
            'mobile' => '01700000021',
            'status' => 'active',
        ]);
        $otherMember = \App\Models\Member::create([
            'member_code' => 'TA-OTHER-PORTAL',
            'full_name' => 'Other Portal Member',
            'mobile' => '01700000022',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1.25,
            'nav_per_share' => 10,
            'gross_amount' => 12.5,
            'payment_method' => 'Bank transfer',
            'payment_reference' => 'OWN-PORTAL-TX',
            'status' => 'approved',
            'created_by' => $user->id,
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $otherMember->id,
            'quantity' => 9,
            'nav_per_share' => 10,
            'gross_amount' => 90,
            'payment_method' => 'Bank transfer',
            'payment_reference' => 'OTHER-PORTAL-TX',
            'status' => 'approved',
            'created_by' => $user->id,
        ]);
        foreach (['reports', 'shares', 'status', 'members'] as $moduleKey) {
            DB::table('user_module_permissions')->insert([
                'user_id' => $user->id,
                'module_key' => $moduleKey,
                'can_view' => true,
                'can_post' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($user)
            ->get(route('member.reports', ['member_id' => $otherMember->id]))
            ->assertOk()
            ->assertSee('Own Portal Member')
            ->assertSee('OWN-PORTAL-TX')
            ->assertDontSee('OTHER-PORTAL-TX')
            ->assertDontSee('Other Portal Member');

        $this->get(route('member.activity'))
            ->assertOk()
            ->assertSee('OWN-PORTAL-TX')
            ->assertDontSee('OTHER-PORTAL-TX')
            ->assertDontSee('Other Portal Member');

        $this->get(route('member.status'))
            ->assertOk()
            ->assertSee('Own Portal Member')
            ->assertSee('1.2500')
            ->assertDontSee('Other Portal Member');

        $this->get(route('member.profile'))
            ->assertOk()
            ->assertSee('Own Portal Member')
            ->assertDontSee('Other Portal Member');
    }

    public function test_member_portal_requires_exactly_one_linked_member_record(): void
    {
        $user = User::factory()->create(['role' => 'Member']);

        $this->actingAs($user)
            ->get(route('member.login-ids'))
            ->assertForbidden();

        \App\Models\Member::create([
            'member_code' => 'TA-LINKED-ONE',
            'user_id' => $user->id,
            'full_name' => 'Linked Member One',
            'mobile' => '01700000026',
            'status' => 'active',
        ]);
        \App\Models\Member::create([
            'member_code' => 'TA-LINKED-TWO',
            'user_id' => $user->id,
            'full_name' => 'Linked Member Two',
            'mobile' => '01700000027',
            'status' => 'active',
        ]);

        $this->get(route('member.login-ids'))
            ->assertForbidden();
    }

    public function test_non_members_cannot_open_member_portal_pages(): void
    {
        $user = User::factory()->create(['role' => 'Operator']);

        $this->actingAs($user)
            ->get(route('member.login-ids'))
            ->assertForbidden();

        $this->get(route('member.activity'))->assertForbidden();
        $this->get(route('member.status'))->assertForbidden();
        $this->get(route('member.profile'))->assertForbidden();
        $this->get(route('member.reports'))->assertForbidden();
    }

    public function test_member_can_access_only_their_own_profile_document(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'Member']);
        DB::table('user_module_permissions')->insert([
            'user_id' => $user->id,
            'module_key' => 'members',
            'can_view' => true,
            'can_post' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-OWN-DOCUMENT',
            'user_id' => $user->id,
            'full_name' => 'Own Document Member',
            'mobile' => '01700000023',
            'status' => 'active',
            'profile_image_path' => 'member-documents/1/profile.png',
        ]);
        $otherMember = \App\Models\Member::create([
            'member_code' => 'TA-OTHER-DOCUMENT',
            'full_name' => 'Other Document Member',
            'mobile' => '01700000024',
            'status' => 'active',
            'profile_image_path' => 'member-documents/2/profile.png',
        ]);
        Storage::disk('local')->put($member->profile_image_path, 'own profile image');
        Storage::disk('local')->put($otherMember->profile_image_path, 'other profile image');

        $this->actingAs($user)
            ->get(route('admin.members.documents.download', [$member, 'profile']))
            ->assertOk();

        $this->get(route('admin.members.profile-photo', $member))
            ->assertOk();

        $this->get(route('member.profile'))
            ->assertOk()
            ->assertSee(route('admin.members.profile-photo', $member), false);

        $this->get(route('admin.members.documents.download', [$otherMember, 'profile']))
            ->assertNotFound();

        $this->get(route('admin.members.documents.download', [$member, 'nid']))
            ->assertNotFound();
    }

    public function test_dashboard_displays_share_growth_member_status_and_accounting_progress_charts(): void
    {
        $user = User::factory()->create(['role' => 'Member']);
        $this->grantUserModules($user, ['dashboard']);
        $activeMember = \App\Models\Member::create([
            'member_code' => 'TA-CHART-ACTIVE',
            'created_by' => $user->id,
            'full_name' => 'Active Chart Member',
            'mobile' => '01700000011',
            'status' => 'active',
        ]);
        \App\Models\Member::create([
            'member_code' => 'TA-CHART-PENDING',
            'created_by' => $user->id,
            'full_name' => 'Pending Chart Member',
            'mobile' => '01700000012',
            'status' => 'pending',
        ]);

        \App\Models\ShareTransaction::create([
            'member_id' => $activeMember->id,
            'quantity' => 3,
            'nav_per_share' => 1000,
            'gross_amount' => 3000,
            'payment_method' => 'Bank',
            'payment_reference' => 'DASHBOARD-APPROVED',
            'status' => 'approved',
            'created_by' => $user->id,
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $activeMember->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'DASHBOARD-PENDING',
            'status' => 'pending',
            'created_by' => $user->id,
        ]);
        \App\Models\NavRate::create([
            'nav_per_share' => '1250.5000',
            'effective_date' => now()->subDay()->toDateString(),
            'status' => 'approved',
            'created_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);
        \App\Models\NavRate::create([
            'nav_per_share' => '1000.0000',
            'effective_date' => now()->subMonths(5)->startOfMonth()->toDateString(),
            'status' => 'approved',
            'created_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now()->subMonths(5),
        ]);
        \App\Models\NavRate::create([
            'nav_per_share' => '9999.0000',
            'effective_date' => now()->addDay()->toDateString(),
            'status' => 'approved',
            'created_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);
        DB::table('accounts')->insert([
            'company_id' => $this->companyId(),
            'code' => 'DASH-1000',
            'name' => 'Dashboard Test Bank',
            'type' => 'asset',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach ([
            ['code' => 'DASH-3000', 'name' => 'Dashboard Share Capital', 'type' => 'equity'],
            ['code' => 'DASH-4000', 'name' => 'Dashboard Test Income', 'type' => 'income'],
            ['code' => 'DASH-5000', 'name' => 'Dashboard Test Expense', 'type' => 'expense'],
        ] as $account) {
            DB::table('accounts')->insert($account + [
                'company_id' => $this->companyId(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        foreach (['draft', 'posted'] as $status) {
            \App\Models\JournalEntry::create([
                'voucher_number' => 'DASH-' . strtoupper($status),
                'voucher_type' => 'journal',
                'transaction_date' => now()->toDateString(),
                'description' => 'Dashboard chart test',
                'status' => $status,
                'created_by' => $user->id,
            ]);
        }
        $accounts = DB::table('accounts')
            ->where('company_id', $this->companyId())
            ->whereIn('code', ['DASH-1000', 'DASH-3000', 'DASH-4000', 'DASH-5000'])
            ->pluck('id', 'code');
        $postedEntry = \App\Models\JournalEntry::where('voucher_number', 'DASH-POSTED')->firstOrFail();
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $postedEntry->id,
            'account_id' => $accounts['DASH-1000'],
            'debit' => '5000.0000',
            'credit' => '0.0000',
            'description' => 'Posted cash receipt',
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $postedEntry->id,
            'account_id' => $accounts['DASH-3000'],
            'debit' => '0.0000',
            'credit' => '4000.0000',
            'description' => 'Member share capital',
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $postedEntry->id,
            'account_id' => $accounts['DASH-4000'],
            'debit' => '0.0000',
            'credit' => '1000.0000',
            'description' => 'Posted income',
        ]);
        $expenseEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'DASH-EXPENSE',
            'voucher_type' => 'journal',
            'transaction_date' => now()->toDateString(),
            'description' => 'Dashboard expense test',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $expenseEntry->id,
            'account_id' => $accounts['DASH-5000'],
            'debit' => '250.0000',
            'credit' => '0.0000',
            'description' => 'Posted expense',
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $expenseEntry->id,
            'account_id' => $accounts['DASH-1000'],
            'debit' => '0.0000',
            'credit' => '250.0000',
            'description' => 'Expense payment',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Share Value Growth', 'Current approved NAV per share', 'Share Growth'])
            ->assertSee('Share Growth')
            ->assertSee('Approved NAV per share · last 6 months')
            ->assertSee('BDT 1,000.0000', false)
            ->assertSee('share-value-summary-card', false)
            ->assertSee('share-value-chart-card', false)
            ->assertDontSee('Member Status')
            ->assertDontSee('9,999.0000')
            ->assertDontSee('Active Accounts')
            ->assertSee('Registered Members')
            ->assertSee('All-Time Approved Shares')
            ->assertSee('Total Approved Share Value')
            ->assertSee('BDT 3,751.50')
            ->assertSee('handshake', false)
            ->assertSee('Approved Purchases This Month')
            ->assertSee('Pending Share Purchases')
            ->assertSee('Pending Member Applications')
            ->assertSee('<div class="text-muted">Registered Members</div><h2>2</h2>', false)
            ->assertSee('<div class="text-muted">Approved Purchases This Month</div><h2>1</h2>', false)
            ->assertSee('<div class="text-muted">Pending Share Purchases</div><h2>1</h2>', false)
            ->assertSee('<div class="text-muted">Pending Member Applications</div><h2>1</h2>', false)
            ->assertSee('Total Received')
            ->assertSee('BDT 5,000.00')
            ->assertSee('Total Income (YTD)')
            ->assertSee('BDT 1,000.00')
            ->assertSee('Total Expense (YTD)')
            ->assertSee('BDT 250.00')
            ->assertSee('Current approved NAV per share')
            ->assertSee('BDT 1,250.5000')
            ->assertDontSee('Accounting Progress')
            ->assertSee('3.0000 shares')
            ->assertDontSee('Share Request Progress')
            ->assertDontSee('Pending Share Requests');
    }

    public function test_dashboard_project_investment_totals_include_approved_records_only(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        \App\Models\ProjectInvestment::create([
            'project_name' => 'Pending Project',
            'reference' => 'PROJECT-PENDING-001',
            'transaction_date' => now()->toDateString(),
            'quantity' => '99.0000',
            'amount' => '999999.0000',
            'status' => 'pending',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Total Project Investment')
            ->assertSee('Project Investment Quantity')
            ->assertSee('BDT 0.00')
            ->assertSee('0.0000 units');

        $this->get(route('modules.show', 'projects'))
            ->assertOk()
            ->assertSee('Investments', false)
            ->assertSee('Submit for Approval');

        $this->post(route('project-investments.store'), [
            'project_name' => 'Approved Project',
            'reference' => 'PROJECT-APPROVED-001',
            'transaction_date' => now()->toDateString(),
            'quantity' => '3.2500',
            'amount' => '12500.0000',
            'description' => 'Approved project investment test.',
        ])->assertRedirect(route('modules.show', 'projects'));

        $investment = \App\Models\ProjectInvestment::where('reference', 'PROJECT-APPROVED-001')->firstOrFail();
        $this->assertSame('pending', $investment->status);

        $this->post(route('project-investments.approve', $investment))
            ->assertRedirect(route('modules.show', 'projects'));
        $this->assertDatabaseHas('project_investments', [
            'id' => $investment->id,
            'status' => 'approved',
            'approved_by' => $user->id,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('BDT 12,500.00')
            ->assertSee('3.2500 units');
    }

    public function test_projects_module_supports_proposals_valuations_and_external_investors(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $this->actingAs($user);

        $this->get(route('modules.show', 'projects'))
            ->assertOk()
            ->assertSee('Project Proposals')
            ->assertSee('Investment Ledger')
            ->assertSee('Project Valuations')
            ->assertSee('External Investors');

        $this->post(route('project-proposals.store'), [
            'project_name' => 'Solar Farm',
            'reference' => 'SOLAR-PROPOSAL-001',
            'proposed_value' => '125000.0000',
            'proposed_quantity' => '25.0000',
            'purpose' => 'Build a community solar farm.',
        ])->assertRedirect(route('modules.show', 'projects'));

        $proposal = \App\Models\ProjectProposal::where('reference', 'SOLAR-PROPOSAL-001')->firstOrFail();
        $this->assertSame('pending', $proposal->status);
        $this->post(route('project-proposals.review', $proposal), [
            'decision' => 'approved',
        ])->assertRedirect(route('modules.show', 'projects'));
        $this->assertDatabaseHas('project_proposals', [
            'id' => $proposal->id,
            'status' => 'approved',
            'reviewed_by' => $user->id,
        ]);

        $this->post(route('project-proposals.store'), [
            'project_name' => 'Water Project',
            'reference' => 'WATER-PROPOSAL-001',
            'proposed_value' => '50000',
            'proposed_quantity' => '10',
            'purpose' => 'Expand local water access.',
        ])->assertRedirect(route('modules.show', 'projects'));
        $rejectedProposal = \App\Models\ProjectProposal::where('reference', 'WATER-PROPOSAL-001')->firstOrFail();
        $this->post(route('project-proposals.review', $rejectedProposal), [
            'decision' => 'rejected',
        ])->assertSessionHasErrors('review_notes');
        $this->post(route('project-proposals.review', $rejectedProposal), [
            'decision' => 'rejected',
            'review_notes' => 'Please revise the project scope.',
        ])->assertRedirect(route('modules.show', 'projects'));
        $this->assertDatabaseHas('project_proposals', [
            'id' => $rejectedProposal->id,
            'status' => 'rejected',
            'review_notes' => 'Please revise the project scope.',
        ]);

        $this->post(route('project-valuations.store'), [
            'project_name' => 'Solar Farm',
            'valuation_date' => now()->toDateString(),
            'value' => '130000',
            'notes' => 'Initial valuation.',
        ])->assertRedirect(route('modules.show', 'projects'));
        $valuation = \App\Models\ProjectValuation::where('project_name', 'Solar Farm')->firstOrFail();
        $this->assertSame('pending', $valuation->status);
        $this->post(route('project-valuations.review', $valuation), [
            'decision' => 'approved',
        ])->assertRedirect(route('modules.show', 'projects'));
        $this->assertDatabaseHas('project_valuations', [
            'id' => $valuation->id,
            'status' => 'approved',
            'reviewed_by' => $user->id,
        ]);

        $this->post(route('external-investors.store'), [
            'investor_name' => 'Community Fund',
            'project_name' => 'Solar Farm',
            'contact_details' => 'fund@example.test',
            'investment_value' => '25000',
            'quantity' => '5',
            'notes' => 'Initial contribution.',
        ])->assertRedirect(route('modules.show', 'projects'));
        $this->assertDatabaseHas('external_investors', [
            'investor_name' => 'Community Fund',
            'project_name' => 'Solar Farm',
            'investment_value' => '25000.0000',
            'quantity' => '5.0000',
            'created_by' => $user->id,
        ]);
    }

    public function test_project_submissions_are_separate_from_super_admin_reviews_and_investor_management(): void
    {
        $user = User::factory()->create(['role' => 'Auditor']);
        $this->grantUserModules($user, ['projects']);

        $this->actingAs($user)
            ->post(route('project-proposals.store'), [
                'project_name' => 'Auditor Proposal',
                'reference' => 'AUDITOR-PROPOSAL-001',
                'proposed_value' => '1000',
                'proposed_quantity' => '2',
                'purpose' => 'Submit for Super Admin review.',
            ])
            ->assertRedirect(route('modules.show', 'projects'));
        $proposal = \App\Models\ProjectProposal::where('reference', 'AUDITOR-PROPOSAL-001')->firstOrFail();
        $this->assertSame('pending', $proposal->status);

        $this->post(route('project-proposals.review', $proposal), [
            'decision' => 'approved',
        ])->assertForbidden();

        $this->post(route('project-valuations.store'), [
            'project_name' => 'Auditor Project',
            'valuation_date' => now()->toDateString(),
            'value' => '1500',
        ])->assertRedirect(route('modules.show', 'projects'));
        $valuation = \App\Models\ProjectValuation::where('project_name', 'Auditor Project')->firstOrFail();
        $this->assertSame('pending', $valuation->status);

        $this->actingAs($user)
            ->post(route('external-investors.store'), [
                'investor_name' => 'Restricted Investor',
                'project_name' => 'Restricted Project',
                'contact_details' => 'restricted@example.test',
                'investment_value' => '1000',
                'quantity' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('external_investors', 0);
    }

    public function test_bank_register_cash_book_and_single_admin_reconciliation_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $ledgerAccountId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'BANK-TEST-01',
            'name' => 'Operating Bank Ledger',
            'type' => 'asset',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $expenseAccountId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'EXP-BANK-01',
            'name' => 'Bank Test Expense',
            'type' => 'expense',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('bank.accounts.store'), [
                'ledger_account_id' => $ledgerAccountId,
                'bank_name' => 'Example Bank',
                'account_name' => 'Operating Account',
                'branch' => 'Central Branch',
                'account_last4' => '4321',
            ])
            ->assertRedirect(route('modules.show', 'bank'));
        $bankAccount = \App\Models\BankAccount::where('ledger_account_id', $ledgerAccountId)->firstOrFail();

        $entry = \App\Models\JournalEntry::create([
            'voucher_number' => 'BANK-BOOK-TEST-001',
            'voucher_type' => 'payment',
            'transaction_date' => now()->toDateString(),
            'description' => 'Operating expense payment',
            'status' => 'posted',
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'posted_at' => now(),
        ]);
        $entry->lines()->createMany([
            ['account_id' => $expenseAccountId, 'debit' => '1000.0000', 'credit' => '0.0000', 'description' => 'Office expense'],
            ['account_id' => $ledgerAccountId, 'debit' => '0.0000', 'credit' => '1000.0000', 'description' => 'Bank payment'],
        ]);

        $this->get(route('modules.show', [
            'module' => 'bank',
            'tab' => 'cash-book',
            'account_id' => $ledgerAccountId,
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Operating Bank Ledger')
            ->assertSee('BANK-BOOK-TEST-001')
            ->assertSee('1,000.00');

        $treasurer = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($treasurer, ['bank']);
        $this->actingAs($treasurer)
            ->post(route('bank.reconciliations.store'), [
                'bank_account_id' => $bankAccount->id,
                'statement_date' => now()->toDateString(),
                'statement_balance' => '1200.0000',
            ])
            ->assertSessionHasErrors('notes');

        $this->post(route('bank.reconciliations.store'), [
            'bank_account_id' => $bankAccount->id,
            'statement_date' => now()->toDateString(),
            'statement_balance' => '0.0000',
            'notes' => 'The bank statement confirms the posted payment.',
        ])->assertRedirect(route('modules.show', ['module' => 'bank', 'tab' => 'reconciliation']));
        $reconciliation = \App\Models\BankReconciliation::where('bank_account_id', $bankAccount->id)->firstOrFail();
        $this->assertSame('pending', $reconciliation->status);
        $this->assertSame('0.0000', $reconciliation->difference);

        $this->post(route('bank.reconciliations.review', $reconciliation), [
            'decision' => 'approved',
        ])->assertForbidden();

        $this->actingAs($admin)
            ->post(route('bank.reconciliations.review', $reconciliation), [
                'decision' => 'approved',
            ])
            ->assertRedirect(route('modules.show', ['module' => 'bank', 'tab' => 'reconciliation']));
        $this->assertDatabaseHas('bank_reconciliations', [
            'id' => $reconciliation->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
    }

    public function test_registered_bank_ledger_posting_requires_super_admin_approval(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $ledgerAccountId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'BANK-POST-01',
            'name' => 'Restricted Bank Ledger',
            'type' => 'asset',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherAccountId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'EXP-POST-01',
            'name' => 'Restricted Bank Expense',
            'type' => 'expense',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($admin)->post(route('bank.accounts.store'), [
            'ledger_account_id' => $ledgerAccountId,
            'bank_name' => 'Example Bank',
            'account_name' => 'Restricted Account',
            'account_last4' => '9876',
        ])->assertRedirect(route('modules.show', 'bank'));

        $entry = \App\Models\JournalEntry::create([
            'voucher_number' => 'BANK-POST-TEST-001',
            'voucher_type' => 'payment',
            'transaction_date' => now()->toDateString(),
            'description' => 'Restricted bank payment',
            'status' => 'draft',
            'created_by' => $admin->id,
        ]);
        $entry->lines()->createMany([
            ['account_id' => $otherAccountId, 'debit' => '500.0000', 'credit' => '0.0000'],
            ['account_id' => $ledgerAccountId, 'debit' => '0.0000', 'credit' => '500.0000'],
        ]);
        $treasurer = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($treasurer, ['vouchers'], ['vouchers']);
        $this->grantUserModules($treasurer, ['vouchers']);

        $this->actingAs($treasurer)
            ->get(route('modules.show', 'vouchers'))
            ->assertOk()
            ->assertDontSee('BANK-POST-TEST-001');
        $this->post(route('accounting.vouchers.post', $entry))->assertNotFound();
        $this->assertDatabaseHas('journal_entries', ['id' => $entry->id, 'status' => 'draft']);

        $this->post(route('bank.accounts.store'), [
            'ledger_account_id' => $otherAccountId,
            'bank_name' => 'Unauthorized Bank',
            'account_name' => 'Unauthorized Account',
            'account_last4' => '1111',
        ])->assertForbidden();
    }

    public function test_governance_meetings_minutes_and_dual_threshold_voting_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $memberUsers = [];
        $members = [];

        for ($index = 1; $index <= 4; $index++) {
            $memberUser = User::factory()->create(['role' => 'Member']);
            $this->grantUserModules($memberUser, ['governance']);
            $shareQuantity = $index === 1 ? '5.0000' : '10.0000';
            $member = \App\Models\Member::create([
                'member_code' => 'TA-GOV-' . $index,
                'user_id' => $memberUser->id,
                'full_name' => 'Governance Member ' . $index,
                'mobile' => '0170000100' . $index,
                'status' => 'active',
            ]);
            \App\Models\ShareTransaction::create([
                'member_id' => $member->id,
                'quantity' => $shareQuantity,
                'nav_per_share' => '1000.0000',
                'gross_amount' => (string) ((float) $shareQuantity * 1000),
                'payment_method' => 'Bank',
                'payment_reference' => 'GOV-SHARE-' . $index,
                'status' => 'approved',
                'created_by' => $admin->id,
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);
            $memberUsers[] = $memberUser;
            $members[] = $member;
        }
        $sourceMember = \App\Models\Member::create([
            'member_code' => 'TA-GOV-SOURCE',
            'full_name' => 'Unlinked Transfer Source',
            'mobile' => '01700001005',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $sourceMember->id,
            'quantity' => '5.0000',
            'nav_per_share' => '1000.0000',
            'gross_amount' => '5000.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'GOV-SHARE-SOURCE',
            'status' => 'approved',
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $sourceMember->id,
            'to_member_id' => $members[0]->id,
            'quantity' => '5.0000',
            'reason' => 'Transfer shares to the eligible member.',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('modules.show', 'governance'))
            ->assertOk()
            ->assertSee('Schedule a Meeting')
            ->assertSee('75% of votes cast');

        $this->post(route('governance.meetings.store'), [
            'title' => 'Annual General Meeting',
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'agenda' => 'Review the annual report and vote on resolutions.',
        ])->assertRedirect(route('modules.show', 'governance'));
        $meeting = \App\Models\GovernanceMeeting::where('title', 'Annual General Meeting')->firstOrFail();

        $this->post(route('governance.meetings.minutes', $meeting), [
            'minutes' => 'The annual report was presented.',
        ])->assertRedirect(route('modules.show', 'governance'));
        $this->assertDatabaseHas('governance_meetings', [
            'id' => $meeting->id,
            'status' => 'completed',
            'minutes' => 'The annual report was presented.',
        ]);

        $this->post(route('governance.resolutions.store', $meeting), [
            'title' => 'Approve community project',
            'description' => 'Approve the proposed community project budget.',
            'closes_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('modules.show', 'governance'));
        $resolution = \App\Models\GovernanceResolution::where('title', 'Approve community project')->firstOrFail();
        $this->assertDatabaseCount('governance_resolution_voters', 4);
        $this->assertSame('10.0000', $resolution->voters()->firstOrFail()->share_quantity);

        foreach (array_slice($memberUsers, 0, 3) as $memberUser) {
            $this->actingAs($memberUser)
                ->get(route('modules.show', 'governance'))
                ->assertOk()
                ->assertSee('Cast Ballot');
            $this->post(route('governance.votes.store', $resolution), [
                'member_choice' => 'yes',
                'share_choice' => 'yes',
            ])->assertRedirect(route('modules.show', 'governance'));
        }

        $this->actingAs($memberUsers[0])
            ->post(route('governance.votes.store', $resolution), [
                'member_choice' => 'yes',
                'share_choice' => 'yes',
            ])
            ->assertSessionHasErrors('vote');

        $this->actingAs($admin)
            ->post(route('governance.resolutions.close', $resolution))
            ->assertRedirect(route('modules.show', 'governance'));
        $this->assertDatabaseHas('governance_resolutions', [
            'id' => $resolution->id,
            'status' => 'passed',
            'closed_by' => $admin->id,
        ]);

        $this->post(route('governance.resolutions.store', $meeting), [
            'title' => 'Approve second proposal',
            'description' => 'A second resolution with an insufficient share threshold.',
            'closes_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('modules.show', 'governance'));
        $failedResolution = \App\Models\GovernanceResolution::where('title', 'Approve second proposal')->firstOrFail();

        foreach ($memberUsers as $index => $memberUser) {
            $this->actingAs($memberUser)
                ->post(route('governance.votes.store', $failedResolution), [
                    'member_choice' => $index < 3 ? 'yes' : 'no',
                    'share_choice' => $index < 2 ? 'yes' : 'no',
                ])->assertRedirect(route('modules.show', 'governance'));
        }

        $this->actingAs($admin)
            ->post(route('governance.resolutions.close', $failedResolution))
            ->assertRedirect(route('modules.show', 'governance'));
        $this->assertDatabaseHas('governance_resolutions', [
            'id' => $failedResolution->id,
            'status' => 'failed',
        ]);
        $this->get(route('modules.show', 'governance'))
            ->assertOk()
            ->assertSee('40.0000 shares represented (abstentions excluded)')
            ->assertSee('Member threshold: Met')
            ->assertSee('Share threshold: Not met');
    }

    public function test_super_admin_can_assign_login_specific_module_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $operator = User::factory()->create(['role' => 'Operator']);

        $this->actingAs($admin)
            ->post(route('admin.users.permissions.update', $operator), [
                'permission_mode' => 'custom',
                'permissions' => ['approvals', 'membership.applications'],
                'post_permissions' => ['approvals', 'membership.applications'],
            ])
            ->assertRedirect(route('admin.users.permissions', $operator));

        $this->assertDatabaseHas('user_module_permissions', [
            'user_id' => $operator->id,
            'module_key' => 'approvals',
            'can_view' => 1,
            'can_post' => 1,
        ]);

        $this->actingAs($operator)
            ->get(route('approvals'))
            ->assertOk();

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_only_super_admin_can_manage_governance_meetings(): void
    {
        $auditor = User::factory()->create(['role' => 'Auditor']);

        $this->actingAs($auditor)
            ->post(route('governance.meetings.store'), [
                'title' => 'Restricted Meeting',
                'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
                'agenda' => 'This should not be created.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('governance_meetings', 0);
    }

    public function test_member_dashboard_shows_a_floating_ballot_until_the_member_votes(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $memberUser = User::factory()->create(['role' => 'Member']);
        $this->grantUserModules($memberUser, ['dashboard', 'governance']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-GOV-DASHBOARD',
            'user_id' => $memberUser->id,
            'full_name' => 'Dashboard Voting Member',
            'mobile' => '01700001006',
            'status' => 'active',
        ]);
        $meeting = \App\Models\GovernanceMeeting::create([
            'title' => 'Dashboard Voting Meeting',
            'scheduled_at' => now()->subMinute(),
            'agenda' => 'Review the community solar project.',
            'created_by' => $admin->id,
        ]);
        $resolution = \App\Models\GovernanceResolution::create([
            'meeting_id' => $meeting->id,
            'title' => 'Approve project budget',
            'description' => 'Approve the proposed budget.',
            'closes_at' => now()->addDays(2),
            'status' => 'open',
            'created_by' => $admin->id,
        ]);
        $voter = \App\Models\GovernanceResolutionVoter::create([
            'resolution_id' => $resolution->id,
            'member_id' => $member->id,
            'share_quantity' => '3.5000',
        ]);

        $this->actingAs($memberUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Today NAV Rate')
            ->assertSee('My Share Value')
            ->assertSee('My Total Investment')
            ->assertSee('Dashboard Voting Member')
            ->assertDontSee('Executive Dashboard')
            ->assertSee('Member voting')
            ->assertSee('Agenda')
            ->assertSee('Review the community solar project.')
            ->assertSee('Approve project budget')
            ->assertDontSee('Voting closes')
            ->assertSee('Cast Ballot');

        $this->post(route('governance.votes.store', $resolution), [
            'member_choice' => 'yes',
            'share_choice' => 'yes',
            'return_to' => 'dashboard',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('governance_votes', [
            'voter_id' => $voter->id,
            'member_choice' => 'yes',
            'share_choice' => 'yes',
        ]);
        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Approve project budget');
    }


    public function test_general_ledger_shows_posted_statement_with_opening_and_running_balances(): void
    {
        $user = User::factory()->create(['role' => 'Accountant']);
        $this->grantUserModules($user, ['ledger']);
        $accountId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'LEDGER-1000',
            'name' => 'Ledger Test Cash',
            'type' => 'asset',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $from = now()->startOfMonth()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        $openingEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'LEDGER-OPENING',
            'voucher_type' => 'journal',
            'transaction_date' => now()->startOfMonth()->subDay()->toDateString(),
            'description' => 'Opening deposit',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $openingEntry->id,
            'account_id' => $accountId,
            'debit' => 100,
            'credit' => 0,
            'description' => 'Opening deposit',
        ]);

        $activityEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'LEDGER-ACTIVITY',
            'voucher_type' => 'journal',
            'transaction_date' => now()->startOfMonth()->addDay()->toDateString(),
            'description' => 'Cash activity',
            'status' => 'posted',
            'created_by' => $user->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $activityEntry->id,
            'account_id' => $accountId,
            'debit' => 25,
            'credit' => 0,
            'description' => 'Cash received',
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $activityEntry->id,
            'account_id' => $accountId,
            'debit' => 0,
            'credit' => 10,
            'description' => 'Cash paid',
        ]);

        $draftEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'LEDGER-DRAFT',
            'voucher_type' => 'journal',
            'transaction_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'description' => 'Unposted draft',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $draftEntry->id,
            'account_id' => $accountId,
            'debit' => 999,
            'credit' => 0,
            'description' => 'Draft amount',
        ]);

        $this->actingAs($user)
            ->get('/modules/ledger?' . http_build_query([
                'account_id' => $accountId,
                'from' => $from,
                'to' => $to,
            ]))
            ->assertOk()
            ->assertSee('Opening Balance')
            ->assertSee('Period Debits')
            ->assertSee('Period Credits')
            ->assertSee('Closing Balance')
            ->assertSee('100.0000')
            ->assertSee('25.0000')
            ->assertSee('10.0000')
            ->assertSee('115.0000')
            ->assertSee('LEDGER-ACTIVITY')
            ->assertDontSee('LEDGER-OPENING')
            ->assertDontSee('LEDGER-DRAFT')
            ->assertDontSee('999.0000');
    }

    public function test_super_admin_can_manage_chart_of_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($admin)
            ->get('/modules/accounts')
            ->assertOk()
            ->assertSee('Chart of Accounts')
            ->assertSee('Add Account');

        $this->post(route('accounting.accounts.store'), [
            'code' => 'TEST-1200',
            'name' => 'Test Operating Cash',
            'type' => 'asset',
            'sub_type' => 'Current Asset',
        ])->assertRedirect(route('modules.show', 'accounts'));

        $this->assertDatabaseHas('accounts', [
            'code' => 'TEST-1200',
            'name' => 'Test Operating Cash',
            'type' => 'asset',
            'sub_type' => 'Current Asset',
            'is_active' => true,
        ]);
        $accountId = (int) DB::table('accounts')->where('code', 'TEST-1200')->value('id');

        $this->put(route('accounting.accounts.update', $accountId), [
            'code' => 'TEST-1201',
            'name' => 'Updated Operating Cash',
            'type' => 'asset',
            'sub_type' => 'Bank Cash',
        ])->assertRedirect(route('modules.show', 'accounts'));
        $this->assertDatabaseHas('accounts', [
            'id' => $accountId,
            'code' => 'TEST-1201',
            'name' => 'Updated Operating Cash',
            'sub_type' => 'Bank Cash',
        ]);

        $this->post(route('accounting.accounts.toggle', $accountId))
            ->assertRedirect(route('modules.show', 'accounts'));
        $this->assertDatabaseHas('accounts', ['id' => $accountId, 'is_active' => false]);
    }

    public function test_share_purchase_request_calculates_quantity_from_taka_amount_and_nav(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $navRate = \App\Models\NavRate::create([
            'nav_per_share' => '100.0000',
            'effective_date' => now()->toDateString(),
            'status' => 'approved',
            'created_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);
        $olderNavRate = \App\Models\NavRate::create([
            'nav_per_share' => '90.0000',
            'effective_date' => now()->subDay()->toDateString(),
            'status' => 'approved',
            'created_by' => $user->id,
            'approved_by' => $user->id,
            'approved_at' => now()->subDay(),
        ]);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-SHARE-AMOUNT',
            'full_name' => 'Share Amount Member',
            'mobile' => '01700000033',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get('/shares')
            ->assertOk()
            ->assertSee('Amount to pay (Taka)')
            ->assertSee('Calculated share quantity')
            ->assertSee('value="100.0000"', false);

        $this->from('/shares')
            ->post(route('shares.store'), [
                'member_id' => $member->id,
                'gross_amount' => '250.50',
                'nav_rate_id' => $olderNavRate->id,
                'payment_method' => 'Bank',
                'payment_reference' => 'SHARE-STALE-NAV-REF',
            ])
            ->assertSessionHasErrors('nav_rate_id');
        $this->assertDatabaseMissing('share_transactions', ['payment_reference' => 'SHARE-STALE-NAV-REF']);

        $this->post(route('shares.store'), [
            'member_id' => $member->id,
            'gross_amount' => '250.50',
            'nav_rate_id' => $navRate->id,
            'payment_method' => 'Bank',
            'payment_reference' => 'SHARE-AMOUNT-REF',
        ])->assertRedirect(route('shares'));

        $this->assertDatabaseHas('share_transactions', [
            'member_id' => $member->id,
            'quantity' => '2.5050',
            'nav_per_share' => '100.0000',
            'nav_rate_id' => $navRate->id,
            'gross_amount' => '250.5000',
            'payment_reference' => 'SHARE-AMOUNT-REF',
            'status' => 'pending',
        ]);
    }

    public function test_share_register_shows_member_holdings_history_and_printable_certificate(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-REGISTER-001',
            'full_name' => 'Register Member',
            'mobile' => '01700000048',
            'status' => 'active',
        ]);
        $sender = \App\Models\Member::create([
            'member_code' => 'TA-REGISTER-002',
            'full_name' => 'Transfer Sender',
            'mobile' => '01700000049',
            'status' => 'active',
        ]);
        $recipient = \App\Models\Member::create([
            'member_code' => 'TA-REGISTER-003',
            'full_name' => 'Transfer Recipient',
            'mobile' => '01700000050',
            'status' => 'active',
        ]);

        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => '2.0000',
            'nav_per_share' => '100.0000',
            'gross_amount' => '200.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'REGISTER-APPROVED',
            'status' => 'approved',
            'created_by' => $admin->id,
            'approved_at' => now(),
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => '0.1000',
            'nav_per_share' => '100.0000',
            'gross_amount' => '10.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'REGISTER-REVERSED',
            'status' => 'reversed',
            'created_by' => $admin->id,
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $sender->id,
            'to_member_id' => $member->id,
            'quantity' => '0.5000',
            'reason' => 'Approved incoming transfer',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $member->id,
            'to_member_id' => $recipient->id,
            'quantity' => '0.2500',
            'reason' => 'Approved outgoing transfer',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $member->id,
            'to_member_id' => $recipient->id,
            'quantity' => '0.3000',
            'reason' => 'Pending outgoing transfer',
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('modules.show', ['module' => 'register', 'search' => 'TA-REGISTER-001']))
            ->assertOk()
            ->assertSee('Share Register')
            ->assertSee('2.2500')
            ->assertSee('0.3000')
            ->assertSee('1.9500')
            ->assertSee('REGISTER-APPROVED')
            ->assertSee('REGISTER-REVERSED')
            ->assertSee('Reversed')
            ->assertSee('Approved incoming transfer');

        $this->get(route('modules.register.certificate', $member))
            ->assertOk()
            ->assertSee('SHAREHOLDING CERTIFICATE')
            ->assertSee('2.2500 shares')
            ->assertSee('TA-REGISTER-001');
    }

    public function test_approved_share_payment_has_a_printable_receipt_with_qr_and_member_totals(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-RECEIPT-MEMBER',
            'full_name' => 'Receipt Test Member',
            'mobile' => '01700000047',
            'status' => 'active',
        ]);
        $sender = \App\Models\Member::create([
            'member_code' => 'TA-RECEIPT-SENDER',
            'full_name' => 'Receipt Transfer Sender',
            'mobile' => '01700000048',
            'status' => 'active',
        ]);
        $receiptPurchase = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'RECEIPT-FIRST-PAYMENT',
            'status' => 'approved',
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now()->subDay(),
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 2,
            'nav_per_share' => 1250,
            'gross_amount' => 2500,
            'payment_method' => 'Cash',
            'payment_reference' => 'RECEIPT-LAST-PAYMENT',
            'status' => 'approved',
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $sender->id,
            'to_member_id' => $member->id,
            'quantity' => 0.5,
            'reason' => 'Receipt history incoming transfer',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);
        $pendingPurchase = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1250,
            'gross_amount' => 1250,
            'payment_method' => 'Bank',
            'payment_reference' => 'RECEIPT-PENDING-PAYMENT',
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('shares'))
            ->assertOk()
            ->assertSee('Remarks')
            ->assertSee('aria-label="Print receipt"', false)
            ->assertSee(route('shares.receipt', $receiptPurchase), false)
            ->assertSee('print=1', false);

        $this->get(route('shares.receipt', $receiptPurchase))
            ->assertOk()
            ->assertSee('TRUST ALLIANCE')
            ->assertSee('TA-RECEIPT-MEMBER')
            ->assertSee('RECEIPT-FIRST-PAYMENT')
            ->assertSee('RECEIPT-LAST-PAYMENT')
            ->assertSee('Receipt Transfer Sender')
            ->assertSee('BDT 1,000.00')
            ->assertSee('BDT 2,500.00')
            ->assertSee('BDT 1,250.0000')
            ->assertSee('3.5000')
            ->assertSee('data-receipt-qr', false)
            ->assertSee('data-auto-print="false"', false)
            ->assertSee('asset/icon.jpg')
            ->assertSee('data-print-receipt', false)
            ->assertSee('aria-label="Print payment receipt"', false)
            ->assertDontSee('Print Payment Receipt');

        $this->get(route('shares.receipt', ['shareTransaction' => $receiptPurchase->id, 'print' => 1]))
            ->assertOk()
            ->assertSee('data-auto-print="true"', false)
            ->assertSee('size:210mm 297mm', false)
            ->assertDontSee('Application header')
            ->assertSee('aria-label="Back to share purchases"', false)
            ->assertDontSee('Share Purchases');

        $this->get(route('shares.receipt', $pendingPurchase))
            ->assertNotFound();
    }

    public function test_nav_rates_require_approval_and_only_approved_effective_rate_is_current(): void
    {
        $maker = User::factory()->create(['role' => 'Super Admin']);
        $committee = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($maker)
            ->get('/modules/nav')
            ->assertOk()
            ->assertSee('No approved NAV')
            ->assertSee('Automatic NAV Preview')
            ->assertSee('Manual NAV entry')
            ->assertSee('Initial face value: BDT 1,000 per share.')
            ->assertSee('value="1000.0000"', false);

        $this->post(route('nav-rates.store'), [
            'mode' => 'automatic',
            'effective_date' => now()->toDateString(),
        ])->assertSessionHasErrors('mode');

        $this->post(route('nav-rates.store'), [
            'mode' => 'manual',
            'nav_per_share' => '125.5000',
            'effective_date' => now()->toDateString(),
        ])->assertSessionHasErrors('nav_per_share');

        $this->post(route('nav-rates.store'), [
            'mode' => 'manual',
            'nav_per_share' => '1000.0000',
            'effective_date' => now()->toDateString(),
        ])->assertRedirect(route('modules.show', 'nav'));
        $rate = \App\Models\NavRate::where('nav_per_share', '1000.0000')->firstOrFail();
        $this->assertSame('draft', $rate->status);
        $this->assertSame('manual', $rate->calculation_mode);
        $this->assertNull($rate->total_assets);
        $this->assertNull($rate->active_share_count);

        $this->actingAs($committee)
            ->post(route('nav-rates.approve', $rate))
            ->assertRedirect(route('modules.show', 'nav'));

        $this->assertDatabaseHas('nav_rates', [
            'id' => $rate->id,
            'status' => 'approved',
            'approved_by' => $committee->id,
        ]);
        $this->actingAs($maker)
            ->get('/shares')
            ->assertOk()
            ->assertSee('value="1000.0000"', false);
    }

    public function test_automatic_nav_uses_posted_assets_less_liabilities_over_approved_shares(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        \App\Models\NavRate::create([
            'nav_per_share' => '1000.0000',
            'effective_date' => now()->toDateString(),
            'status' => 'approved',
            'calculation_mode' => 'manual',
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-NAV-SHARES',
            'full_name' => 'NAV Share Member',
            'mobile' => '01700000034',
            'status' => 'active',
        ]);
        $assetId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'NAV-AUTO-ASSET',
            'name' => 'NAV Auto Asset',
            'type' => 'asset',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $liabilityId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'NAV-AUTO-LIABILITY',
            'name' => 'NAV Auto Liability',
            'type' => 'liability',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $equityId = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'NAV-AUTO-EQUITY',
            'name' => 'NAV Auto Equity',
            'type' => 'equity',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $entry = \App\Models\JournalEntry::create([
            'voucher_number' => 'NAV-AUTO-OPENING',
            'voucher_type' => 'journal',
            'transaction_date' => now()->toDateString(),
            'description' => 'NAV calculation opening balances',
            'status' => 'posted',
            'created_by' => $admin->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $assetId,
            'debit' => 10000,
            'credit' => 0,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $liabilityId,
            'debit' => 0,
            'credit' => 1000,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $equityId,
            'debit' => 0,
            'credit' => 9000,
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 90,
            'nav_per_share' => 100,
            'gross_amount' => 9000,
            'payment_method' => 'Bank',
            'payment_reference' => 'NAV-AUTO-APPROVED',
            'status' => 'approved',
            'approved_at' => now(),
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('nav-rates.store'), [
                'mode' => 'automatic',
                'effective_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('modules.show', 'nav'));

        $this->assertDatabaseHas('nav_rates', [
            'calculation_mode' => 'automatic',
            'total_assets' => '10000.0000',
            'total_liabilities' => '1000.0000',
            'active_share_count' => '90.0000',
            'nav_per_share' => '100.0000',
            'status' => 'draft',
        ]);
    }

    public function test_automatic_nav_rejects_missing_shares_and_non_positive_net_assets(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        \App\Models\NavRate::create([
            'nav_per_share' => '1000.0000',
            'effective_date' => now()->toDateString(),
            'status' => 'approved',
            'calculation_mode' => 'manual',
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        $this->actingAs($admin)->get('/modules/nav')->assertOk();

        $this->post(route('nav-rates.store'), [
            'mode' => 'automatic',
            'effective_date' => now()->toDateString(),
        ])->assertSessionHasErrors('mode');

        $member = \App\Models\Member::create([
            'member_code' => 'TA-NAV-ZERO-ASSETS',
            'full_name' => 'NAV Zero Asset Member',
            'mobile' => '01700000035',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 100,
            'gross_amount' => 100,
            'payment_method' => 'Bank',
            'payment_reference' => 'NAV-ZERO-ASSETS',
            'status' => 'approved',
            'approved_at' => now(),
            'created_by' => $admin->id,
        ]);

        $this->post(route('nav-rates.store'), [
            'mode' => 'automatic',
            'effective_date' => now()->toDateString(),
        ])->assertSessionHasErrors('mode');
        $this->assertDatabaseCount('nav_rates', 1);
    }

    public function test_granted_accounting_role_can_create_and_post_balanced_vouchers(): void
    {
        $accountant = User::factory()->create(['role' => 'Accountant']);
        $this->grantUserModules($accountant, ['vouchers'], ['vouchers']);
        $cashAccount = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'VOUCHER-CASH',
            'name' => 'Voucher Cash',
            'type' => 'asset',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $incomeAccount = DB::table('accounts')->insertGetId([
            'company_id' => $this->companyId(),
            'code' => 'VOUCHER-INCOME',
            'name' => 'Voucher Income',
            'type' => 'income',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $voucherData = [
            'voucher_type' => 'receipt',
            'transaction_date' => now()->toDateString(),
            'description' => 'Test share receipt',
            'lines' => [
                ['account_id' => $cashAccount, 'debit' => '125.5000', 'credit' => '0.0000'],
                ['account_id' => $incomeAccount, 'debit' => '0.0000', 'credit' => '125.5000'],
            ],
        ];

        $this->actingAs($accountant)
            ->get('/modules/vouchers')
            ->assertOk()
            ->assertSee('Create Voucher');
        $this->from('/modules/vouchers')
            ->post(route('accounting.vouchers.store'), array_replace($voucherData, [
                'lines' => [
                    ['account_id' => $cashAccount, 'debit' => '126.5000', 'credit' => '0.0000'],
                    ['account_id' => $incomeAccount, 'debit' => '0.0000', 'credit' => '125.5000'],
                ],
            ]))
            ->assertSessionHasErrors('lines');
        $this->assertDatabaseMissing('journal_entries', ['description' => 'Test share receipt']);

        $this->post(route('accounting.vouchers.store'), $voucherData)
            ->assertRedirect(route('modules.show', 'vouchers'));

        $entry = \App\Models\JournalEntry::where('description', 'Test share receipt')->firstOrFail();
        $this->assertSame('draft', $entry->status);
        $this->assertCount(2, $entry->lines);
        $this->post(route('accounting.vouchers.post', $entry))
            ->assertRedirect(route('modules.show', 'vouchers'));
        $this->assertDatabaseHas('journal_entries', [
            'id' => $entry->id,
            'status' => 'posted',
            'approved_by' => $accountant->id,
        ]);

        $viewer = User::factory()->create(['role' => 'Auditor']);
        $this->actingAs($viewer)
            ->post(route('accounting.vouchers.store'), $voucherData)
            ->assertForbidden();
    }

    public function test_super_admin_can_grant_voucher_posting_permission_to_a_user(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.permissions.update', $user), [
                'permission_mode' => 'custom',
                'permissions' => ['accounting.vouchers'],
                'post_permissions' => ['accounting.vouchers'],
            ])
            ->assertRedirect(route('admin.users.permissions', $user));

        $this->assertDatabaseHas('user_module_permissions', [
            'user_id' => $user->id,
            'module_key' => 'accounting.vouchers',
            'can_view' => true,
            'can_post' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.user_permissions.updated',
        ]);
    }

    public function test_financial_statements_use_posted_entries_only(): void
    {
        $accountant = User::factory()->create(['role' => 'Accountant']);
        $this->grantUserModules($accountant, ['accounting']);
        $accounts = [];
        foreach ([
            ['code' => 'STATEMENT-CASH', 'name' => 'Statement Cash', 'type' => 'asset'],
            ['code' => 'STATEMENT-INCOME', 'name' => 'Statement Income', 'type' => 'income'],
            ['code' => 'STATEMENT-EXPENSE', 'name' => 'Statement Expense', 'type' => 'expense'],
        ] as $account) {
            $accounts[$account['type']] = DB::table('accounts')->insertGetId($account + [
                'company_id' => $this->companyId(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $incomeEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'STATEMENT-INCOME',
            'voucher_type' => 'receipt',
            'transaction_date' => now()->startOfYear()->addMonth()->toDateString(),
            'description' => 'Posted income',
            'status' => 'posted',
            'created_by' => $accountant->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $incomeEntry->id,
            'account_id' => $accounts['asset'],
            'debit' => 100,
            'credit' => 0,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $incomeEntry->id,
            'account_id' => $accounts['income'],
            'debit' => 0,
            'credit' => 100,
        ]);

        $expenseEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'STATEMENT-EXPENSE',
            'voucher_type' => 'payment',
            'transaction_date' => now()->startOfYear()->addMonths(2)->toDateString(),
            'description' => 'Posted expense',
            'status' => 'posted',
            'created_by' => $accountant->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $expenseEntry->id,
            'account_id' => $accounts['expense'],
            'debit' => 30,
            'credit' => 0,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $expenseEntry->id,
            'account_id' => $accounts['asset'],
            'debit' => 0,
            'credit' => 30,
        ]);

        $draftEntry = \App\Models\JournalEntry::create([
            'voucher_number' => 'STATEMENT-DRAFT',
            'voucher_type' => 'journal',
            'transaction_date' => now()->toDateString(),
            'description' => 'Draft must not appear',
            'status' => 'draft',
            'created_by' => $accountant->id,
        ]);
        \App\Models\JournalEntryLine::create([
            'journal_entry_id' => $draftEntry->id,
            'account_id' => $accounts['asset'],
            'debit' => 999,
            'credit' => 0,
        ]);

        $this->actingAs($accountant)
            ->get('/modules/accounting?from=' . now()->startOfYear()->toDateString() . '&to=' . now()->toDateString())
            ->assertOk()
            ->assertSee('Trial Balance')
            ->assertSee('Income Statement')
            ->assertSee('Financial Position')
            ->assertSee('70.0000')
            ->assertDontSee('999.0000');
    }

    public function test_member_wise_collection_report_filters_approved_payments_by_member_and_date(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-COLLECT-001',
            'full_name' => 'Collection Member',
            'mobile' => '01700000031',
            'status' => 'active',
        ]);
        $otherMember = \App\Models\Member::create([
            'member_code' => 'TA-COLLECT-002',
            'full_name' => 'Other Collector',
            'mobile' => '01700000032',
            'status' => 'active',
        ]);

        foreach ([
            [
                'member_id' => $member->id,
                'quantity' => '1.0000',
                'gross_amount' => '100.0000',
                'payment_reference' => 'COLLECTION-APPROVED-1',
                'status' => 'approved',
                'approved_at' => now()->subDays(2),
            ],
            [
                'member_id' => $member->id,
                'quantity' => '0.5000',
                'gross_amount' => '50.2500',
                'payment_reference' => 'COLLECTION-APPROVED-2',
                'status' => 'approved',
                'approved_at' => now()->subDay(),
            ],
            [
                'member_id' => $otherMember->id,
                'quantity' => '3.0000',
                'gross_amount' => '300.0000',
                'payment_reference' => 'COLLECTION-OTHER-MEMBER',
                'status' => 'approved',
                'approved_at' => now()->subDay(),
            ],
            [
                'member_id' => $member->id,
                'quantity' => '9.0000',
                'gross_amount' => '900.0000',
                'payment_reference' => 'COLLECTION-PENDING',
                'status' => 'pending',
                'approved_at' => null,
            ],
        ] as $transaction) {
            \App\Models\ShareTransaction::create($transaction + [
                'nav_per_share' => 100,
                'payment_method' => 'Bank',
                'created_by' => $user->id,
            ]);
        }

        $this->actingAs($user)
            ->get('/modules/reports?' . http_build_query([
                'from' => now()->startOfMonth()->toDateString(),
                'to' => now()->toDateString(),
                'search' => 'TA-COLLECT-001',
            ]))
            ->assertOk()
            ->assertSee('Member-wise Collection')
            ->assertSee('Collection Member')
            ->assertSee('150.25')
            ->assertDontSee('Other Collector')
            ->assertDontSee('900.00');

        $this->get(route('shares'))->assertOk()->assertSee('Share Purchases');
    }

    public function test_member_ledger_report_calculates_approved_purchase_and_transfer_balances(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-LEDGER-001',
            'full_name' => 'Ledger Member',
            'mobile' => '01700000041',
            'status' => 'active',
        ]);
        $counterparty = \App\Models\Member::create([
            'member_code' => 'TA-LEDGER-002',
            'full_name' => 'Ledger Counterparty',
            'mobile' => '01700000042',
            'status' => 'active',
        ]);
        $createdAt = now()->subDays(10);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => '2.0000',
            'nav_per_share' => '100.0000',
            'gross_amount' => '200.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'LEDGER-OPENING-PURCHASE',
            'status' => 'approved',
            'approved_at' => $createdAt,
            'created_at' => $createdAt,
            'created_by' => $user->id,
        ]);
        $createdAt = now()->subDays(9);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $member->id,
            'to_member_id' => $counterparty->id,
            'quantity' => '0.5000',
            'reason' => 'Opening period transfer',
            'status' => 'approved',
            'reviewed_at' => $createdAt,
            'created_at' => $createdAt,
            'created_by' => $user->id,
        ]);
        $createdAt = now()->subDays(6);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => '1.5000',
            'nav_per_share' => '100.0000',
            'gross_amount' => '150.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'LEDGER-PERIOD-PURCHASE',
            'status' => 'approved',
            'approved_at' => $createdAt,
            'created_at' => $createdAt,
            'created_by' => $user->id,
        ]);
        $createdAt = now()->subDays(5);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => '9.0000',
            'nav_per_share' => '100.0000',
            'gross_amount' => '900.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'LEDGER-PENDING-PURCHASE',
            'status' => 'pending',
            'created_at' => $createdAt,
            'created_by' => $user->id,
        ]);
        $createdAt = now()->subDays(4);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $member->id,
            'to_member_id' => $counterparty->id,
            'quantity' => '0.2500',
            'reason' => 'Period outgoing transfer',
            'status' => 'approved',
            'reviewed_at' => $createdAt,
            'created_at' => $createdAt,
            'created_by' => $user->id,
        ]);
        $createdAt = now()->subDays(2);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $counterparty->id,
            'to_member_id' => $member->id,
            'quantity' => '0.7500',
            'reason' => 'Period incoming transfer',
            'status' => 'approved',
            'reviewed_at' => $createdAt,
            'created_at' => $createdAt,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('reports.member-ledger', [
                'member_id' => $member->id,
                'from' => now()->subDays(8)->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Member Ledger Report')
            ->assertSee('Member Ledger Reports')
            ->assertSee('LEDGER-PERIOD-PURCHASE')
            ->assertSee('Transfer from Ledger Counterparty')
            ->assertSee('Transfer to Ledger Counterparty')
            ->assertSeeInOrder([
                'LEDGER-PERIOD-PURCHASE',
                'Transfer to Ledger Counterparty',
                'Transfer from Ledger Counterparty',
                'Closing balance',
            ])
            ->assertSee('1.5000')
            ->assertSee('3.0000')
            ->assertSee('2.7500')
            ->assertSee('3.5000')
            ->assertSee('150.00')
            ->assertDontSee('LEDGER-OPENING-PURCHASE')
            ->assertDontSee('LEDGER-PENDING-PURCHASE');
    }

    public function test_monthly_activity_uses_approved_purchases_and_six_completed_months(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $inactiveReviewMember = \App\Models\Member::create([
            'member_code' => 'TA-ACTIVITY-DUE',
            'full_name' => 'Activity Review Member',
            'mobile' => '01700000021',
            'status' => 'active',
        ]);
        $qualifiedMember = \App\Models\Member::create([
            'member_code' => 'TA-ACTIVITY-CURRENT',
            'full_name' => 'Current Activity Member',
            'mobile' => '01700000022',
            'status' => 'active',
        ]);
        DB::table('members')->where('id', $inactiveReviewMember->id)
            ->update(['created_at' => now()->subMonths(8)]);
        DB::table('members')->where('id', $qualifiedMember->id)
            ->update(['created_at' => now()->subMonths(8)]);

        $createPurchase = function (\App\Models\Member $member, string $reference, float $quantity, string $status, $approvedAt) use ($user): void {
            \App\Models\ShareTransaction::create([
                'member_id' => $member->id,
                'quantity' => $quantity,
                'nav_per_share' => 1000,
                'gross_amount' => $quantity * 1000,
                'payment_method' => 'Bank',
                'payment_reference' => $reference,
                'status' => $status,
                'created_by' => $user->id,
                'approved_at' => $approvedAt,
            ]);
        };
        $currentMonthStart = now()->startOfMonth();
        $createPurchase(
            $inactiveReviewMember,
            'ACTIVITY-SMALL',
            0.5,
            'approved',
            $currentMonthStart->copy()->subMonth()->addDays(5)
        );
        $createPurchase(
            $inactiveReviewMember,
            'ACTIVITY-CURRENT',
            1.25,
            'approved',
            now()->subDay()
        );
        $createPurchase(
            $inactiveReviewMember,
            'ACTIVITY-PENDING',
            5,
            'pending',
            null
        );
        $createPurchase(
            $qualifiedMember,
            'ACTIVITY-MINIMUM',
            1,
            'approved',
            $currentMonthStart->copy()->subMonth()->addDays(3)
        );

        $this->actingAs($user)
            ->get('/modules/status?month=' . now()->format('Y-m'))
            ->assertOk()
            ->assertSee('Monthly Purchase Activity')
            ->assertSee('1.2500')
            ->assertSee('Review due')
            ->assertSee('6 consecutive months')
            ->assertDontSee('5.0000');

        $this->assertDatabaseHas('members', [
            'id' => $inactiveReviewMember->id,
            'status' => 'active',
        ]);
    }

    public function test_monthly_activity_search_matches_member_name_and_code(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        \App\Models\Member::create([
            'member_code' => 'TA-SEARCH-001',
            'full_name' => 'Searchable Member',
            'mobile' => '01700000024',
            'status' => 'active',
        ]);
        \App\Models\Member::create([
            'member_code' => 'TA-OTHER-002',
            'full_name' => 'Different Person',
            'mobile' => '01700000025',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get('/modules/status?month=' . now()->format('Y-m') . '&search=SEARCHABLE')
            ->assertOk()
            ->assertSee('Searchable Member')
            ->assertDontSee('Different Person')
            ->assertSee('value="SEARCHABLE"', false);

        $this->get('/modules/status?search=TA-OTHER-002')
            ->assertOk()
            ->assertSee('Different Person')
            ->assertDontSee('Searchable Member');
    }

    public function test_committee_can_issue_inactivity_notice_and_record_status_decision(): void
    {
        $committee = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-REVIEW-COMMITTEE',
            'full_name' => 'Committee Review Member',
            'mobile' => '01700000023',
            'status' => 'active',
        ]);
        DB::table('members')->where('id', $member->id)
            ->update(['created_at' => now()->subMonths(8)]);

        $this->actingAs($committee)
            ->get('/modules/status')
            ->assertOk()
            ->assertSee('Six-Month Inactivity Review')
            ->assertSee('Issue committee notice');

        $this->post(route('inactivity-reviews.store', $member), [
            'notice_text' => 'Please respond regarding your recent share-purchase activity.',
        ])->assertRedirect();

        $review = \App\Models\MemberInactivityReview::where('member_id', $member->id)->firstOrFail();
        $this->assertSame('notice_sent', $review->status);

        $this->post(route('inactivity-reviews.decide', $review), [
            'member_response' => 'The member confirmed they received the notice.',
            'decision' => 'mark_inactive',
            'decision_notes' => 'Committee reviewed the notice and response.',
            'effective_at' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'status' => 'inactive',
        ]);
        $this->assertDatabaseHas('member_inactivity_reviews', [
            'id' => $review->id,
            'status' => 'decided',
            'decision' => 'mark_inactive',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'member.inactivity.review.decided',
            'entity_id' => $member->id,
        ]);

        $this->get('/modules/status')
            ->assertOk()
            ->assertSee('Member Status History')
        ->assertSee('Committee Review Member')
            ->assertSee('Inactive');
    }

    public function test_maker_cannot_approve_own_share_request(): void
    {
        $user = User::factory()->create(['role' => 'Accountant']);
        $this->grantUserModules($user, ['approvals'], ['approvals']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-TEST',
            'full_name' => 'Test Member',
            'mobile' => '01700000001',
            'status' => 'active',
        ]);
        $transaction = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'TEST-REF',
            'status' => 'pending',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post('/shares/' . $transaction->id . '/approve')
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('share_transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
        ]);
    }

    public function test_super_admin_can_open_control_center(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Super Admin Control Center');

        $this->actingAs($user)
            ->get('/modules/bank')
            ->assertOk()
            ->assertSee('Banking');
    }

    public function test_super_admin_can_register_and_switch_between_isolated_companies(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        Storage::fake('public');
        $firstCompany = Company::query()->orderBy('id')->firstOrFail();
        $firstMember = \App\Models\Member::create([
            'company_id' => $firstCompany->id,
            'member_code' => 'TA-MULTI-001',
            'full_name' => 'First Company Member',
            'mobile' => '01700000061',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'company_id' => $firstCompany->id,
            'member_id' => $firstMember->id,
            'quantity' => '1.0000',
            'nav_per_share' => '1000.0000',
            'gross_amount' => '1000.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'COMPANY-SHARED-REF',
            'status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_company_id' => $firstCompany->id])
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Add New Company')
            ->assertSee('Company name')
            ->assertSee('Address')
            ->assertSee('Currency code')
            ->assertSee('Timezone');

        $this->post(route('admin.companies.store'), [
            'name' => 'Second Test Company',
            'address' => '22 Separate Road',
            'currency' => 'USD',
            'timezone' => 'America/New_York',
            'logo' => UploadedFile::fake()->create('second-company.png', 100, 'image/png'),
        ])->assertRedirect(route('admin.settings'))
            ->assertSessionHas('active_company_id');

        $secondCompany = Company::query()->where('name', 'Second Test Company')->firstOrFail();
        $this->assertSame('USD', $secondCompany->currency);
        $this->assertNotEmpty($secondCompany->logo_path);
        Storage::disk('public')->assertExists($secondCompany->logo_path);
        $this->assertDatabaseHas('accounts', ['company_id' => $secondCompany->id, 'code' => '1010']);
        $this->assertDatabaseHas('nav_rates', ['company_id' => $secondCompany->id, 'status' => 'draft']);

        $secondMember = \App\Models\Member::create([
            'company_id' => $secondCompany->id,
            'member_code' => 'TA-MULTI-001',
            'full_name' => 'Second Company Member',
            'mobile' => '01700000062',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'company_id' => $secondCompany->id,
            'member_id' => $secondMember->id,
            'quantity' => '2.0000',
            'nav_per_share' => '500.0000',
            'gross_amount' => '1000.0000',
            'payment_method' => 'Bank',
            'payment_reference' => 'COMPANY-SHARED-REF',
            'status' => 'approved',
            'created_by' => $admin->id,
        ]);

        $this->get(route('shares'))
            ->assertOk()
            ->assertSee('Second Company Member')
            ->assertSee('USD 1,000.00')
            ->assertSee($secondCompany->logo_path)
            ->assertDontSee('First Company Member');

        $this->post(route('admin.companies.active'), ['company_id' => $firstCompany->id])
            ->assertSessionHas('active_company_id', $firstCompany->id);

        $this->from(route('admin.settings'))->post(route('admin.settings.update'), [
            'name' => $firstCompany->name,
            'address' => $firstCompany->address ?? '',
            'currency' => $firstCompany->currency,
            'timezone' => $firstCompany->timezone,
            'logo' => UploadedFile::fake()->create('first-company.png', 100, 'image/png'),
        ])->assertRedirect(route('admin.settings'));
        $firstCompany->refresh();
        $this->assertNotEmpty($firstCompany->logo_path);
        Storage::disk('public')->assertExists($firstCompany->logo_path);

        $this->get(route('shares'))
            ->assertOk()
            ->assertSee('First Company Member')
            ->assertSee($firstCompany->logo_path)
            ->assertDontSee('Second Company Member');
    }

    public function test_member_ids_use_monthly_sequences_scoped_to_company(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();
        $date = \Illuminate\Support\Carbon::create(2026, 12, 12, 12, 0, 0, 'Asia/Dhaka');

        \App\Models\Member::create([
            'company_id' => $company->id,
            'member_code' => 'ME-TA-Y26-M12-0001',
            'full_name' => 'Monthly Sequence Member',
            'mobile' => '01700000065',
            'status' => 'active',
        ]);

        $this->assertSame('ME-TA-Y26-M12-0002', \App\Models\Member::nextMemberCode($company->id, $date));
        $this->assertSame('ME-TA-Y27-M01-0001', \App\Models\Member::nextMemberCode($company->id, $date->copy()->addMonth()));

        $otherCompany = Company::create([
            'name' => 'Monthly Sequence Company',
            'currency' => 'USD',
            'timezone' => 'Asia/Dhaka',
            'is_active' => true,
        ]);
        $this->assertSame('ME-TA-Y26-M12-0001', \App\Models\Member::nextMemberCode($otherCompany->id, $date));
    }

    public function test_founder_committee_role_merges_into_super_admin(): void
    {
        $founder = User::factory()->create(['role' => 'User']);
        DB::table('users')->where('id', $founder->id)->update(['role' => 'Founder / Committee']);
        DB::table('role_module_permissions')->insert([
            'role' => 'Founder / Committee',
            'module_key' => 'dashboard',
            'can_view' => true,
            'can_post' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_12_000009_merge_founder_committee_role_into_super_admin.php');
        $migration->up();

        $founder->refresh();
        $this->assertSame('Super Admin', $founder->role);
        $this->assertDatabaseMissing('role_module_permissions', ['role' => 'Founder / Committee']);

        $admin = User::factory()->create(['role' => 'Super Admin']);
        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertDontSee('Founder / Committee');

        $this->post('/admin/users/' . $founder->id, [
            'role' => 'Founder / Committee',
            'status' => 'active',
        ])->assertSessionHasErrors('role');
    }

    public function test_non_super_admin_cannot_switch_company_and_remains_assigned_to_own_company(): void
    {
        $company = Company::query()->orderBy('id')->firstOrFail();
        $user = User::factory()->create(['role' => 'Operator', 'company_id' => $company->id]);
        $this->grantUserModules($user, ['members']);
        $otherCompany = Company::create([
            'name' => 'Restricted Company',
            'address' => 'Separate address',
            'currency' => 'USD',
            'timezone' => 'America/New_York',
            'is_active' => true,
        ]);
        $member = \App\Models\Member::create([
            'company_id' => $company->id,
            'member_code' => 'TA-ASSIGNED-001',
            'created_by' => $user->id,
            'full_name' => 'Assigned Company Member',
            'mobile' => '01700000063',
            'status' => 'active',
        ]);
        $otherMember = \App\Models\Member::create([
            'company_id' => $otherCompany->id,
            'member_code' => 'TA-ASSIGNED-001',
            'full_name' => 'Other Company Member',
            'mobile' => '01700000064',
            'status' => 'active',
        ]);
        $this->actingAs($user)
            ->withSession(['active_company_id' => $otherCompany->id])
            ->post(route('admin.companies.active'), ['company_id' => $otherCompany->id])
            ->assertForbidden();

        $this->get(route('members'))
            ->assertOk()
            ->assertSee($member->full_name)
            ->assertDontSee('Other Company Member');

        $this->get(route('members.show', $otherMember))->assertNotFound();
    }

    public function test_super_admin_is_granted_all_laravel_abilities(): void
    {
        Gate::define('manage-any-system-resource', static fn (User $user): bool => false);

        $superAdmin = User::factory()->create(['role' => 'Super Admin']);
        $member = User::factory()->create(['role' => 'Member']);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('manage-any-system-resource'));
        $this->assertFalse(Gate::forUser($member)->allows('manage-any-system-resource'));
    }

    public function test_non_super_admin_cannot_open_control_center(): void
    {
        $user = User::factory()->create(['role' => 'Treasurer']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_module_menu_page_is_available(): void
    {
        $user = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($user, ['nav']);

        $this->actingAs($user)
            ->get('/modules/nav')
            ->assertOk()
            ->assertSee('NAV Management');
    }

    public function test_share_transfer_is_listed_under_shares_and_capital_and_shows_transfer_workflow(): void
    {
        $user = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($user, ['shares']);

        $this->actingAs($user)
            ->get('/shares')
            ->assertOk()
            ->assertSee('Share Capital', false)
            ->assertSee('Share Transfer')
            ->assertSee(route('shares.transfer'), false);

        $this->get(route('shares.transfer'))
            ->assertOk()
            ->assertSee('Share Transfer')
            ->assertSee('Submit Transfer Request')
            ->assertSee('Member Share Balances')
            ->assertSee('Transfer History')
            ->assertSee(route('shares.transfer.store'), false);
    }

    public function test_share_transfer_recipient_dropdown_includes_all_company_members(): void
    {
        $user = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($user, ['shares'], ['shares.transfer']);
        $otherOwner = User::factory()->create([
            'role' => 'Treasurer',
            'company_id' => $user->company_id,
        ]);
        $sender = \App\Models\Member::create([
            'company_id' => $user->company_id,
            'member_code' => 'TA-TRANSFER-ALL-SENDER',
            'created_by' => $user->id,
            'full_name' => 'All List Sender',
            'mobile' => '01700000045',
            'status' => 'active',
        ]);
        $recipient = \App\Models\Member::create([
            'company_id' => $user->company_id,
            'member_code' => 'TA-TRANSFER-ALL-RECIPIENT',
            'created_by' => $otherOwner->id,
            'full_name' => 'All List Recipient',
            'mobile' => '01700000046',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $sender->id,
            'quantity' => 3,
            'nav_per_share' => 1000,
            'gross_amount' => 3000,
            'payment_method' => 'Bank',
            'payment_reference' => 'TRANSFER-ALL-REGISTERED-MEMBERS',
            'status' => 'approved',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('shares.transfer'))
            ->assertOk()
            ->assertSee('TA-TRANSFER-ALL-RECIPIENT')
            ->assertSee('All List Recipient');

        $this->post(route('shares.transfer.store'), [
            'from_member_id' => $sender->id,
            'to_member_id' => $recipient->id,
            'quantity' => '1.0000',
            'reason' => 'Transfer to another registered member.',
        ])->assertRedirect(route('shares.transfer'));

        $this->assertDatabaseHas('share_transfers', [
            'from_member_id' => $sender->id,
            'to_member_id' => $recipient->id,
            'status' => 'pending',
        ]);
    }

    public function test_share_transfer_reserves_shares_and_updates_member_balances_after_approval(): void
    {
        $maker = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($maker, ['shares'], ['shares.transfer']);
        $reviewer = User::factory()->create(['role' => 'Super Admin']);
        $fromMember = \App\Models\Member::create([
            'member_code' => 'TA-TRANSFER-FROM',
            'created_by' => $maker->id,
            'full_name' => 'Transfer Sender',
            'mobile' => '01700000041',
            'status' => 'active',
        ]);
        $toMember = \App\Models\Member::create([
            'member_code' => 'TA-TRANSFER-TO',
            'created_by' => $maker->id,
            'full_name' => 'Transfer Recipient',
            'mobile' => '01700000042',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $fromMember->id,
            'quantity' => 10,
            'nav_per_share' => 1000,
            'gross_amount' => 10000,
            'payment_method' => 'Bank',
            'payment_reference' => 'TRANSFER-OPENING-SHARES',
            'status' => 'approved',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($maker)
            ->post(route('shares.transfer.store'), [
                'from_member_id' => $fromMember->id,
                'to_member_id' => $toMember->id,
                'quantity' => '4.0000',
                'reason' => 'Approved member share transfer',
            ])
            ->assertRedirect(route('shares.transfer'));

        $transfer = \App\Models\ShareTransfer::firstOrFail();
        $this->assertSame('pending', $transfer->status);
        $this->actingAs($maker)
            ->get(route('shares.transfer'))
            ->assertOk()
            ->assertSee('6.0000')
            ->assertSee('4.0000');

        $this->post(route('shares.transfer.approve', $transfer))
            ->assertSessionHasErrors('share_transfer');

        $this->actingAs($reviewer)
            ->post(route('shares.transfer.approve', $transfer))
            ->assertRedirect(route('shares.transfer'));

        $this->assertDatabaseHas('share_transfers', [
            'id' => $transfer->id,
            'status' => 'approved',
            'reviewed_by' => $reviewer->id,
        ]);
        $this->actingAs($reviewer)
            ->get(route('shares.transfer'))
            ->assertOk()
            ->assertSee('Transfer Sender')
            ->assertSee('Transfer Recipient');
    }

    public function test_share_transfer_cannot_exceed_available_shares_or_target_the_same_member(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-TRANSFER-ONLY',
            'full_name' => 'Only Share Member',
            'mobile' => '01700000043',
            'status' => 'active',
        ]);
        $recipient = \App\Models\Member::create([
            'member_code' => 'TA-TRANSFER-RECIPIENT',
            'full_name' => 'Another Share Member',
            'mobile' => '01700000044',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 2,
            'nav_per_share' => 1000,
            'gross_amount' => 2000,
            'payment_method' => 'Bank',
            'payment_reference' => 'TRANSFER-LIMIT-SHARES',
            'status' => 'approved',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('shares.transfer.store'), [
                'from_member_id' => $member->id,
                'to_member_id' => $recipient->id,
                'quantity' => '1.5000',
                'reason' => 'First pending transfer',
            ])
            ->assertRedirect(route('shares.transfer'));

        $this->post(route('shares.transfer.store'), [
            'from_member_id' => $member->id,
            'to_member_id' => $recipient->id,
            'quantity' => '1.0000',
            'reason' => 'Exceeds remaining balance',
        ])->assertSessionHasErrors('quantity');

        $this->post(route('shares.transfer.store'), [
            'from_member_id' => $member->id,
            'to_member_id' => $member->id,
            'quantity' => '0.5000',
            'reason' => 'Same member transfer',
        ])->assertSessionHasErrors('to_member_id');

        $this->assertDatabaseCount('share_transfers', 1);
        $transfer = \App\Models\ShareTransfer::firstOrFail();
        $this->post(route('shares.transfer.reject', $transfer), [
            'reason' => 'Supporting documents are incomplete.',
        ])->assertRedirect(route('shares.transfer'));
        $this->assertDatabaseHas('share_transfers', [
            'id' => $transfer->id,
            'status' => 'rejected',
        ]);
        $this->get(route('shares.transfer'))
            ->assertOk()
            ->assertSee('2.0000');
    }

    public function test_member_history_shows_full_share_purchase_transfer_and_accounting_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-FINANCIAL-HISTORY',
            'full_name' => 'Financial History Member',
            'mobile' => '01700000045',
            'status' => 'active',
            'committed_share_quantity' => '99',
        ]);
        $counterparty = \App\Models\Member::create([
            'member_code' => 'TA-FINANCIAL-COUNTERPARTY',
            'full_name' => 'Financial Counterparty',
            'mobile' => '01700000046',
            'status' => 'active',
        ]);
        $purchase = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 5,
            'nav_per_share' => 1000,
            'gross_amount' => 5000,
            'payment_method' => 'Bank',
            'payment_reference' => 'HISTORY-PURCHASE-REF',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        \App\Models\JournalEntry::create([
            'voucher_number' => 'HISTORY-PURCHASE-VOUCHER',
            'voucher_type' => 'Share Purchase Voucher',
            'transaction_date' => now()->toDateString(),
            'description' => 'Approved share purchase',
            'status' => 'posted',
            'source_type' => \App\Models\ShareTransaction::class,
            'source_id' => $purchase->id,
            'created_by' => $admin->id,
            'approved_by' => $admin->id,
            'posted_at' => now(),
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $counterparty->id,
            'to_member_id' => $member->id,
            'quantity' => 2,
            'reason' => 'Received shares from another member',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'review_notes' => 'Approved.',
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $member->id,
            'to_member_id' => $counterparty->id,
            'quantity' => 0.75,
            'reason' => 'Transferred shares to another member',
            'status' => 'approved',
            'created_by' => $admin->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'review_notes' => 'Approved.',
        ]);
        \App\Models\ShareTransfer::create([
            'from_member_id' => $member->id,
            'to_member_id' => $counterparty->id,
            'quantity' => 0.25,
            'reason' => 'Awaiting transfer review',
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('Financial workflow')
            ->assertSee('Current share quantity')
            ->assertDontSee('99.0000')
            ->assertSee('Current shares')
            ->assertSee('6.2500')
            ->assertSee('BDT 5,000.00')
            ->assertSee('Share purchase #' . $purchase->id)
            ->assertSee('HISTORY-PURCHASE-REF')
            ->assertSee('HISTORY-PURCHASE-VOUCHER')
            ->assertSee('Financial Counterparty')
            ->assertSee('Received shares from another member')
            ->assertSee('Awaiting transfer review');
    }

    public function test_application_register_form_creates_pending_application(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'Operator']);
        $this->grantUserModules($user, ['applications', 'members']);

        $this->actingAs($user)
            ->get('/modules/applications')
            ->assertRedirect(route('applications.register'));

        $this->actingAs($user)
            ->get('/applications/register')
            ->assertOk()
            ->assertSee('Application Register')
            ->assertSee('data-bs-target="#memberApplicationModal"', false)
            ->assertSee('name="full_name"', false)
            ->assertSee('name="mobile"', false)
            ->assertSee('name="nid_document"', false)
            ->assertSee('name="profile_image"', false)
            ->assertSee('Warning: Maximum file size is 5 MB.', false)
            ->assertSee('name="signature_image"', false)
            ->assertSee('name="committed_share_quantity"', false)
            ->assertSee('name="nominees[0][name]"', false)
            ->assertSee('data-nominee-add', false)
            ->assertSee('Percentages across all nominees must total 100%.');

        $this->actingAs($user)
            ->get('/members')
            ->assertOk()
            ->assertSee('data-bs-target="#memberApplicationModal"', false)
            ->assertSee('action="' . route('members.store') . '"', false)
            ->assertSee('name="nid_document"', false);

        $this->actingAs($user)
            ->post('/applications/register', [
                'full_name' => 'Application Form Test',
                'mobile' => '01700000030',
                'email' => 'application.form@example.test',
                'committed_share_quantity' => '120.5',
                'nid_document' => UploadedFile::fake()->create('national-id.pdf', 400, 'application/pdf'),
                'profile_image' => UploadedFile::fake()->create('profile.png', 150, 'image/png'),
                'signature_image' => UploadedFile::fake()->create('signature.png', 100, 'image/png'),
                'nominees' => [
                    [
                        'name' => 'Nominee One',
                        'relationship' => 'Spouse',
                        'mobile' => '01700000031',
                        'nid_number' => 'NID-ONE',
                        'percentage' => '60',
                        'photo' => UploadedFile::fake()->create('nominee-one.png', 150, 'image/png'),
                        'nid_document' => UploadedFile::fake()->create('nominee-one-nid.pdf', 200, 'application/pdf'),
                    ],
                    [
                        'name' => 'Nominee Two',
                        'relationship' => 'Child',
                        'mobile' => '01700000032',
                        'nid_number' => 'NID-TWO',
                        'percentage' => '40',
                        'photo' => UploadedFile::fake()->create('nominee-two.png', 150, 'image/png'),
                        'nid_document' => UploadedFile::fake()->create('nominee-two-nid.pdf', 200, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect(route('applications.register'));

        $application = \App\Models\Member::where('full_name', 'Application Form Test')->firstOrFail();
        $this->assertSame('Application Form Test', $application->full_name);
        $this->assertMatchesRegularExpression('/^ME-TA-Y\d{2}-M\d{2}-0001$/', $application->member_code);
        $this->assertSame('pending', $application->status);
        $this->assertSame('120.5000', $application->committed_share_quantity);
        Storage::disk('local')->assertExists($application->nid_document_path);
        Storage::disk('local')->assertExists($application->profile_image_path);
        Storage::disk('local')->assertExists($application->signature_image_path);
        $this->assertCount(2, $application->nominees);
        $this->assertSame('60.00', $application->nominees[0]->percentage);
        $this->assertSame('40.00', $application->nominees[1]->percentage);
        Storage::disk('local')->assertExists($application->nominees[0]->photo_path);
        Storage::disk('local')->assertExists($application->nominees[0]->nid_document_path);

        $admin = User::factory()->create(['role' => 'Super Admin']);
        $this->actingAs($admin)
            ->get('/approvals')
            ->assertOk()
            ->assertSee('Nominee One')
            ->assertSee('60.00%');
        $this->actingAs($admin)
            ->get('/applications/register')
            ->assertOk()
            ->assertSee('Nominee Two');
        $this->actingAs($admin)
            ->get(route('members.show', $application))
            ->assertOk()
            ->assertSee('Nominee One')
            ->assertSee(route('members.nominees.photo', [$application, $application->nominees[0]]), false)
            ->assertSee('NID: NID-ONE')
            ->assertSee('Member History')
            ->assertSee('Member application created.');
        $this->get(route('members.nominees.photo', [$application, $application->nominees[0]]))
            ->assertOk();
        $this->actingAs($admin)
            ->get('/members')
            ->assertOk()
            ->assertSee(route('members.show', $application), false)
            ->assertSee(route('members.edit', $application), false);
        $this->actingAs($admin)
            ->get(route('admin.members.documents.download', [$application, 'nid']))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.nominees.documents.download', [$application, $application->nominees[0], 'nid']))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('admin.members.documents.download', [$application, 'nid']))
            ->assertNotFound();
        $this->actingAs($user)
            ->get(route('admin.nominees.documents.download', [$application, $application->nominees[0], 'nid']))
            ->assertForbidden();
    }

    public function test_application_requires_one_nominee_and_percentages_to_total_one_hundred(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'Operator']);
        $this->grantUserModules($user, ['applications']);
        $basePayload = [
            'full_name' => 'Nominee Validation Test',
            'mobile' => '01700000040',
            'committed_share_quantity' => '10',
            'nid_document' => UploadedFile::fake()->create('national-id.pdf', 100, 'application/pdf'),
            'profile_image' => UploadedFile::fake()->create('profile.png', 100, 'image/png'),
            'signature_image' => UploadedFile::fake()->create('signature.png', 100, 'image/png'),
        ];

        $this->actingAs($user)
            ->post('/applications/register', $basePayload + ['nominees' => []])
            ->assertSessionHasErrors('nominees');

        $basePayload['nominees'] = [[
            'name' => 'Nominee One',
            'relationship' => 'Spouse',
            'mobile' => '01700000041',
            'nid_number' => 'NID-VALIDATION',
            'percentage' => '90',
            'photo' => UploadedFile::fake()->create('nominee.png', 100, 'image/png'),
            'nid_document' => UploadedFile::fake()->create('nominee-nid.pdf', 100, 'application/pdf'),
        ]];

        $this->actingAs($user)
            ->post('/applications/register', $basePayload)
            ->assertSessionHasErrors('nominees');

        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('member_nominees', 0);
    }

    public function test_member_and_nominee_image_and_pdf_uploads_cannot_exceed_five_megabytes(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'Operator']);
        $this->grantUserModules($user, ['applications']);
        $validPayload = static fn (): array => [
            'full_name' => 'Upload Size Validation Test',
            'mobile' => '01700000042',
            'committed_share_quantity' => '10',
            'nid_document' => UploadedFile::fake()->create('national-id.pdf', 100, 'application/pdf'),
            'profile_image' => UploadedFile::fake()->create('profile.png', 100, 'image/png'),
            'signature_image' => UploadedFile::fake()->create('signature.png', 100, 'image/png'),
            'nominees' => [[
                'name' => 'Nominee One',
                'relationship' => 'Spouse',
                'mobile' => '01700000043',
                'nid_number' => 'NID-UPLOAD-SIZE',
                'percentage' => '100',
                'photo' => UploadedFile::fake()->create('nominee.png', 100, 'image/png'),
                'nid_document' => UploadedFile::fake()->create('nominee-nid.pdf', 100, 'application/pdf'),
            ]],
        ];

        foreach ([
            ['nid_document', 'national-id.pdf', 'application/pdf'],
            ['profile_image', 'profile.png', 'image/png'],
            ['signature_image', 'signature.png', 'image/png'],
            ['nominees.0.photo', 'nominee.png', 'image/png'],
            ['nominees.0.nid_document', 'nominee-nid.pdf', 'application/pdf'],
        ] as [$field, $filename, $mimeType]) {
            $payload = $validPayload();
            data_set($payload, $field, UploadedFile::fake()->create($filename, 5121, $mimeType));

            $this->actingAs($user)
                ->post('/applications/register', $payload)
                ->assertSessionHasErrors($field);
        }

        $atLimitPayload = $validPayload();
        $atLimitPayload['nid_document'] = UploadedFile::fake()->create('national-id.pdf', 5120, 'application/pdf');

        $this->actingAs($user)
            ->post('/applications/register', $atLimitPayload)
            ->assertRedirect(route('applications.register'));

        $this->assertDatabaseCount('members', 1);
    }

    public function test_super_admin_can_edit_member_profile_and_replace_kyc_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $operator = User::factory()->create(['role' => 'Operator']);
        $linkedUser = User::factory()->create([
            'email' => 'original.member@example.test',
            'email_verified_at' => now(),
            'role' => 'Member',
        ]);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-EDIT-1',
            'user_id' => $linkedUser->id,
            'full_name' => 'Original Member',
            'mobile' => '01700000050',
            'email' => 'original.member@example.test',
            'status' => 'active',
            'committed_share_quantity' => '10',
            'nid_document_path' => 'member-documents/1/old-nid.pdf',
            'profile_image_path' => 'member-documents/1/profile.png',
        ]);
        $nomineePhotoPath = 'member-documents/1/nominees/old-photo.png';
        $nomineeNidPath = 'member-documents/1/nominees/nominee-nid.pdf';
        Storage::disk('local')->put($member->nid_document_path, 'old member NID');
        Storage::disk('local')->put($member->profile_image_path, 'profile image');
        Storage::disk('local')->put($nomineePhotoPath, 'old photo');
        Storage::disk('local')->put($nomineeNidPath, 'nominee NID');
        $nominee = $member->nominees()->create([
            'name' => 'Original Nominee',
            'relationship' => 'Spouse',
            'mobile' => '01700000051',
            'nid_number' => 'NID-EDIT-1',
            'percentage' => '100',
            'photo_path' => $nomineePhotoPath,
            'nid_document_path' => $nomineeNidPath,
        ]);

        $this->actingAs($operator)
            ->get(route('members.show', $member))
            ->assertNotFound();
        $this->get(route('members.nominees.photo', [$member, $nominee]))
            ->assertNotFound();
        $this->actingAs($operator)
            ->get(route('members.edit', $member))
            ->assertNotFound();
        $this->actingAs($operator)
            ->put(route('members.update', $member), [])
            ->assertNotFound();
        $this->actingAs($operator)
            ->get(route('admin.members.profile-photo', $member))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('members.edit', $member))
            ->assertOk()
            ->assertSee('Original Member')
            ->assertSee('Original Nominee');
        $this->actingAs($admin)
            ->get(route('admin.members.profile-photo', $member))
            ->assertOk();
        $this->get(route('members.nominees.photo', [$member, $nominee]))
            ->assertOk();
        $this->actingAs($linkedUser)
            ->get(route('members.nominees.photo', [$member, $nominee]))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('members.update', $member), [
                'full_name' => 'Updated Member',
                'father_name' => 'Updated Father',
                'mother_name' => 'Updated Mother',
                'date_of_birth' => '1990-01-02',
                'mobile' => '01700000052',
                'email' => 'updated.member@example.test',
                'profession' => 'Engineer',
                'committed_share_quantity' => '25.5',
                'nid_document' => UploadedFile::fake()->create('new-member-nid.pdf', 100, 'application/pdf'),
                'nominees' => [[
                    'id' => $nominee->id,
                    'name' => 'Updated Nominee',
                    'relationship' => 'Spouse',
                    'mobile' => '01700000053',
                    'nid_number' => 'NID-EDIT-2',
                    'percentage' => '100',
                    'photo' => UploadedFile::fake()->create('new-photo.png', 100, 'image/png'),
                ]],
            ])
            ->assertRedirect(route('members.show', $member));

        $member->refresh();
        $updatedNominee = $member->nominees()->firstOrFail();
        $this->assertSame('Updated Member', $member->full_name);
        $this->assertSame('25.5000', $member->committed_share_quantity);
        $this->assertSame('Updated Nominee', $updatedNominee->name);
        $this->assertSame('100.00', $updatedNominee->percentage);
        $this->assertSame('updated.member@example.test', $linkedUser->fresh()->email);
        $this->assertNull($linkedUser->fresh()->email_verified_at);
        Storage::disk('local')->assertMissing('member-documents/1/old-nid.pdf');
        Storage::disk('local')->assertMissing($nomineePhotoPath);
        Storage::disk('local')->assertExists($member->nid_document_path);
        Storage::disk('local')->assertExists($updatedNominee->photo_path);
        Storage::disk('local')->assertExists($updatedNominee->nid_document_path);

        $this->actingAs($admin)
            ->post('/shares', [
                'member_id' => $member->id,
                'gross_amount' => '500',
                'nav_rate_id' => \App\Models\NavRate::create([
                    'nav_per_share' => '100.0000',
                    'effective_date' => now()->toDateString(),
                    'status' => 'approved',
                    'created_by' => $admin->id,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ])->id,
                'payment_method' => 'Bank',
                'payment_reference' => 'HISTORY-SHARE-REF',
            ])
            ->assertRedirect(route('shares'));

        $this->actingAs($admin)
            ->post(route('admin.users.update', $linkedUser), [
                'role' => 'User',
                'status' => 'suspended',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('Member profile, nominees, or KYC documents updated.')
            ->assertSee('Original Member')
            ->assertSee('Updated Member')
            ->assertSee('Share purchase request submitted for Updated Member.')
            ->assertSee('User type or status updated.');
    }

    public function test_member_without_application_permission_cannot_open_application_register(): void
    {
        $user = User::factory()->create(['role' => 'Member']);

        $this->actingAs($user)
            ->get('/applications/register')
            ->assertForbidden();
    }

    public function test_approval_center_lists_pending_share_requests(): void
    {
        $user = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-APPROVAL',
            'full_name' => 'Approval Test Member',
            'mobile' => '01700000002',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'APPROVAL-REF',
            'status' => 'pending',
            'created_by' => User::factory()->create(['role' => 'Operator'])->id,
        ]);

        $this->actingAs($user)
            ->get('/approvals')
            ->assertOk()
            ->assertSee('Approval Center')
            ->assertSee('Approval Test Member')
            ->assertSee('aria-label="Approve and post share purchase"', false)
            ->assertSee('Admin Control Center')
            ->assertDontSee('Approval safeguards:');
    }

    public function test_member_role_cannot_approve_another_users_share_request(): void
    {
        $maker = User::factory()->create(['role' => 'Operator']);
        $memberUser = User::factory()->create(['role' => 'Auditor']);
        $this->grantUserModules($memberUser, ['approvals']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-ROLE',
            'full_name' => 'Role Test Member',
            'mobile' => '01700000003',
            'status' => 'active',
        ]);
        $transaction = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'ROLE-REF',
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($memberUser)
            ->get('/approvals')
            ->assertOk()
            ->assertDontSee('ROLE-REF');

        $this->actingAs($memberUser)
            ->post('/shares/' . $transaction->id . '/approve')
            ->assertNotFound();

        $this->assertDatabaseHas('share_transactions', [
            'id' => $transaction->id,
            'status' => 'pending',
        ]);
    }

    public function test_super_admin_sees_approve_and_reject_for_own_request(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-SELF',
            'full_name' => 'Self Approval Member',
            'mobile' => '01700000004',
            'status' => 'active',
        ]);
        \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'SELF-REF',
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get('/approvals')
            ->assertOk()
            ->assertSee('aria-label="Approve and post share purchase"', false)
            ->assertSee('aria-label="Reject share request"', false)
            ->assertDontSee('Maker cannot approve own request');
    }

    public function test_super_admin_can_approve_own_share_request(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-ADMIN-APPROVE',
            'full_name' => 'Admin Approval Member',
            'mobile' => '01700000008',
            'status' => 'active',
        ]);
        $transaction = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'ADMIN-SELF-APPROVE',
            'status' => 'pending',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        foreach ([
            ['code' => '1010', 'name' => 'Bank Accounts', 'type' => 'asset'],
            ['code' => '3000', 'name' => "Members' Share Capital", 'type' => 'equity'],
        ] as $account) {
            DB::table('accounts')->insert($account + ['company_id' => $this->companyId(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->actingAs($admin)
            ->post('/shares/' . $transaction->id . '/approve')
            ->assertRedirect('/approvals');

        $this->assertDatabaseHas('share_transactions', [
            'id' => $transaction->id,
            'status' => 'approved',
            'approved_by' => $admin->id,
            'review_notes' => 'Super Admin decision.',
        ]);
        $this->assertDatabaseHas('journal_entries', [
            'source_id' => $transaction->id,
            'status' => 'posted',
        ]);
    }

    public function test_super_admin_can_approve_membership_without_vote_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $treasurer = User::factory()->create(['role' => 'Treasurer']);
        $this->grantUserModules($treasurer, ['members', 'approvals']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-ADMIN-MEMBER',
            'full_name' => 'Admin Admitted Member',
            'mobile' => '01700000009',
            'status' => 'pending',
        ]);

        $this->actingAs($treasurer)
            ->get('/members')
            ->assertOk()
            ->assertDontSee('aria-label="Approve membership application"', false);

        $this->actingAs($treasurer)
            ->post('/approvals/members/' . $member->id . '/approve')
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/members')
            ->assertOk()
            ->assertSee('TA-ADMIN-MEMBER')
            ->assertSee('aria-label="Approve membership application"', false)
            ->assertSee('aria-label="Reject membership application"', false);

        $this->actingAs($admin)
            ->post('/approvals/members/' . $member->id . '/approve')
            ->assertRedirect('/approvals');

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'status' => 'active',
            'reviewed_by' => $admin->id,
            'review_notes' => 'Super Admin decision.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'member.application.approved',
            'entity_id' => $member->id,
        ]);
    }

    public function test_super_admin_can_edit_pending_share_request_with_audit_record(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $maker = User::factory()->create(['role' => 'Operator']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-EDIT',
            'full_name' => 'Edit Test Member',
            'mobile' => '01700000005',
            'status' => 'active',
        ]);
        $transaction = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1250,
            'gross_amount' => 1250,
            'payment_method' => 'Bank',
            'payment_reference' => 'EDIT-OLD',
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($admin)
            ->put('/approvals/shares/' . $transaction->id, [
                'gross_amount' => 2500,
                'payment_method' => 'Cash',
                'payment_reference' => 'EDIT-NEW',
            ])
            ->assertRedirect('/approvals');

        $this->assertDatabaseHas('share_transactions', [
            'id' => $transaction->id,
            'quantity' => '2.0000',
            'nav_per_share' => '1250.0000',
            'gross_amount' => '2500.0000',
            'payment_method' => 'Cash',
            'payment_reference' => 'EDIT-NEW',
            'updated_by' => $admin->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'share.request.edited',
            'entity_id' => $transaction->id,
        ]);
    }

    public function test_super_admin_can_reject_pending_request_with_reason(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $maker = User::factory()->create(['role' => 'Operator']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-REJECT',
            'full_name' => 'Reject Test Member',
            'mobile' => '01700000006',
            'status' => 'active',
        ]);
        $transaction = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'REJECT-REF',
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($admin)
            ->post('/approvals/shares/' . $transaction->id . '/reject', [
                'reason' => 'Payment reference could not be verified.',
            ])
            ->assertRedirect('/approvals');

        $this->assertDatabaseHas('share_transactions', [
            'id' => $transaction->id,
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
            'review_notes' => 'Payment reference could not be verified.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'share.request.rejected',
            'entity_id' => $transaction->id,
        ]);
    }

    public function test_non_admin_cannot_edit_pending_share_request(): void
    {
        $operator = User::factory()->create(['role' => 'Treasurer']);
        $maker = User::factory()->create(['role' => 'Member']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-NOEDIT',
            'full_name' => 'No Edit Member',
            'mobile' => '01700000007',
            'status' => 'active',
        ]);
        $transaction = \App\Models\ShareTransaction::create([
            'member_id' => $member->id,
            'quantity' => 1,
            'nav_per_share' => 1000,
            'gross_amount' => 1000,
            'payment_method' => 'Bank',
            'payment_reference' => 'NOEDIT-REF',
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($operator)
            ->put('/approvals/shares/' . $transaction->id, [
                'quantity' => 2,
                'nav_per_share' => '1000',
                'payment_method' => 'Bank',
                'payment_reference' => 'NOEDIT-REF',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('share_transactions', [
            'id' => $transaction->id,
            'quantity' => '1.0000',
            'status' => 'pending',
        ]);
    }

    public function test_super_admin_can_change_one_users_module_access_without_affecting_another(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $operator = User::factory()->create(['role' => 'Operator']);
        $otherUser = User::factory()->create();

        $this->actingAs($operator)
            ->get('/dashboard')
            ->assertForbidden();

        $this->actingAs($operator)
            ->get('/modules/bank')
            ->assertForbidden();

        $permissionsPage = $this->actingAs($admin)
            ->get(route('admin.users.permissions', $operator))
            ->assertOk()
            ->assertSee('User Permissions')
            ->assertSee('Finance &amp; Investments', false)
            ->assertSee('Submenu');
        foreach (array_keys(config('erp_modules')) as $moduleKey) {
            $permissionsPage->assertSee('value="' . $moduleKey . '"', false);
        }
        foreach (array_keys(config('erp_submodules')) as $submenuKey) {
            $permissionsPage->assertSee('value="' . $submenuKey . '"', false);
        }

        $this->actingAs($admin)
            ->post(route('admin.users.permissions.update', $operator), [
                'permission_mode' => 'custom',
                'permissions' => ['dashboard', 'members', 'bank'],
                'post_permissions' => [],
            ])
            ->assertRedirect(route('admin.users.permissions', $operator));

        $this->actingAs($operator)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Banking', false);

        $this->actingAs($operator)
            ->get('/modules/bank')
            ->assertOk()
            ->assertSee('Banking');

        $this->assertDatabaseHas('user_module_permissions', [
            'user_id' => $operator->id,
            'module_key' => 'bank',
            'can_view' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin.user_permissions.updated',
        ]);

        $this->actingAs($otherUser)
            ->get('/modules/bank')
            ->assertForbidden();
    }

    public function test_non_super_admin_cannot_change_user_permissions(): void
    {
        $user = User::factory()->create();
        $targetUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.users.permissions', $targetUser))
            ->assertForbidden();
    }

    public function test_super_admin_can_create_member_login_and_send_password_setup_link(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-LOGIN',
            'full_name' => 'Member Login Test',
            'mobile' => '01700000020',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Member Accounts')
            ->assertSee('TA-LOGIN');

        $this->actingAs($admin)
            ->post('/admin/members/' . $member->id . '/email', [
                'email' => 'member.login@example.test',
            ])
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->post('/admin/members/' . $member->id . '/invite')
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success');

        $account = User::where('email', 'member.login@example.test')->firstOrFail();
        $this->assertSame('User', $account->role);
        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'user_id' => $account->id,
        ]);

        $token = '';
        Notification::assertSentTo($account, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;
            return true;
        });

        $this->post('/reset-password', [
            'email' => $account->email,
            'token' => $token,
            'password' => 'MemberSecurePass#123',
            'password_confirmation' => 'MemberSecurePass#123',
        ])->assertRedirect('/login');

        $this->assertTrue(password_verify('MemberSecurePass#123', $account->fresh()->password));
    }

    public function test_super_admin_can_set_user_password_from_users_page(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $user = User::factory()->create(['role' => 'Member', 'status' => 'active']);
        $originalHash = $user->password;
        $originalRememberToken = $user->remember_token;

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);

        $this->actingAs($admin)
            ->post(route('admin.users.update', $user), [
                'role' => $user->role,
                'status' => $user->status,
            ])
            ->assertRedirect();
        $this->assertSame($originalHash, $user->fresh()->password);

        $this->actingAs($admin)
            ->post(route('admin.users.update', $user), [
                'role' => $user->role,
                'status' => $user->status,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
        $this->assertSame($originalHash, $user->fresh()->password);

        $newPassword = 'AdminControlledPassword#123';
        $this->actingAs($admin)
            ->post(route('admin.users.update', $user), [
                'role' => $user->role,
                'status' => $user->status,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'User type, status, and password updated.');

        $user->refresh();
        $this->assertTrue(password_verify($newPassword, $user->password));
        $this->assertNotSame($originalRememberToken, $user->remember_token);

        $audit = \App\Models\AuditLog::query()
            ->where('action', 'admin.user.updated')
            ->where('entity_id', $user->id)
            ->latest('id')
            ->firstOrFail();
        $details = json_decode($audit->details, true);
        $this->assertTrue($details['after']['password_changed']);
        $this->assertStringNotContainsString($newPassword, $audit->details);
    }

    public function test_non_super_admin_cannot_set_user_password(): void
    {
        $user = User::factory()->create(['role' => 'Member', 'status' => 'active']);
        $originalHash = $user->password;

        $this->actingAs(User::factory()->create(['role' => 'Treasurer']))
            ->post(route('admin.users.update', $user), [
                'role' => $user->role,
                'status' => $user->status,
                'password' => 'AdminControlledPassword#123',
                'password_confirmation' => 'AdminControlledPassword#123',
            ])
            ->assertForbidden();

        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_member_login_cannot_be_created_before_membership_is_approved(): void
    {
        $admin = User::factory()->create(['role' => 'Super Admin']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-PENDING-LOGIN',
            'full_name' => 'Pending Member Login',
            'mobile' => '01700000021',
            'email' => 'pending.member@example.test',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/admin/members/' . $member->id . '/invite')
            ->assertRedirect('/admin/users')
            ->assertSessionHasErrors('member');

        $this->assertDatabaseMissing('users', ['email' => 'pending.member@example.test']);
    }

    public function test_non_super_admin_cannot_create_member_login(): void
    {
        $treasurer = User::factory()->create(['role' => 'Treasurer']);
        $member = \App\Models\Member::create([
            'member_code' => 'TA-LOGIN-DENIED',
            'full_name' => 'Protected Member Login',
            'mobile' => '01700000022',
            'email' => 'protected.member@example.test',
            'status' => 'active',
        ]);

        $this->actingAs($treasurer)
            ->post('/admin/members/' . $member->id . '/invite')
            ->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'protected.member@example.test']);
    }

    public function test_demo_member_seed_does_not_link_the_super_admin_login(): void
    {
        $this->configureBootstrapAdminCredentials();
        $this->seed(ErpSeeder::class);

        $this->assertDatabaseHas('members', [
            'full_name' => 'Demo Member',
            'user_id' => null,
            'email' => null,
        ]);
    }

    public function test_erp_seeder_creates_initial_face_value_nav_as_a_draft(): void
    {
        $this->configureBootstrapAdminCredentials();
        $this->seed(ErpSeeder::class);

        $this->assertDatabaseHas('nav_rates', [
            'nav_per_share' => '1000.0000',
            'status' => 'draft',
            'calculation_mode' => 'manual',
        ]);
    }

    public function test_erp_seeder_requires_explicit_bootstrap_admin_credentials(): void
    {
        config([
            'erp.bootstrap_admin.email' => null,
            'erp.bootstrap_admin.password' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Set ERP_ADMIN_EMAIL');
        $this->seed(ErpSeeder::class);
    }

    public function test_erp_seeder_rejects_a_weak_bootstrap_admin_password(): void
    {
        config([
            'erp.bootstrap_admin.email' => 'seed-admin@example.test',
            'erp.bootstrap_admin.password' => 'short-password',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Set ERP_ADMIN_EMAIL');
        $this->seed(ErpSeeder::class);
    }

    public function test_erp_seeder_does_not_reset_an_existing_admin_password(): void
    {
        $this->configureBootstrapAdminCredentials();
        $this->seed(ErpSeeder::class);

        $admin = User::where('email', 'seed-admin@example.test')->firstOrFail();
        $replacementPassword = 'replacement-test-password-456';
        $admin->forceFill(['password' => Hash::make($replacementPassword)])->save();

        $this->seed(ErpSeeder::class);

        $this->assertTrue(Hash::check($replacementPassword, $admin->fresh()->password));
    }
}
