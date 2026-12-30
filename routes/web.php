<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ErpController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\NavController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProjectInvestmentController;
use App\Http\Controllers\GovernanceController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PasswordSetupController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/reset-password/{token}', [PasswordSetupController::class, 'show'])->name('password.reset');
Route::post('/reset-password', [PasswordSetupController::class, 'update'])->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'company.context'])->group(function () {
    Route::view('/no-access', 'auth.no-access')->name('no-access');
    Route::middleware('member.portal')->group(function () {
        Route::get('/member/login-ids', [ErpController::class, 'memberLoginIds'])
            ->middleware('module.access:dashboard')
            ->name('member.login-ids');
        Route::get('/member/activity', [ErpController::class, 'memberActivity'])
            ->middleware('module.access:shares')
            ->name('member.activity');
        Route::get('/member/status', [ErpController::class, 'memberStatus'])
            ->middleware('module.access:status')
            ->name('member.status');
        Route::get('/member/profile', [ErpController::class, 'memberProfile'])
            ->middleware('module.access:members')
            ->name('member.profile');
        Route::get('/member/reports', [ReportController::class, 'memberReports'])
            ->middleware('module.access:reports')
            ->name('member.reports');
    });
    Route::get('/members/{member}/nominees/{nominee}/photo', [ErpController::class, 'showNomineePhoto'])
        ->name('members.nominees.photo');

    Route::middleware('module.access:dashboard')->get('/dashboard', [ErpController::class, 'dashboard'])->name('dashboard');
    Route::middleware('module.access:accounts')->group(function () {
        Route::post('/accounting/accounts', [AccountingController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::put('/accounting/accounts/{accountId}', [AccountingController::class, 'updateAccount'])
            ->whereNumber('accountId')
            ->name('accounting.accounts.update');
        Route::post('/accounting/accounts/{accountId}/toggle', [AccountingController::class, 'toggleAccount'])
            ->whereNumber('accountId')
            ->name('accounting.accounts.toggle');
    });
    Route::middleware('module.access:accounting')->group(function () {
        Route::get('/accounting/reports/{report}', [AccountingController::class, 'financialReport'])
            ->whereIn('report', ['trial-balance', 'cash-flow', 'balance-sheet', 'notes'])
            ->name('accounting.reports');
    });
    Route::middleware('module.access:vouchers')->group(function () {
        Route::post('/accounting/vouchers', [AccountingController::class, 'storeVoucher'])->name('accounting.vouchers.store');
        Route::post('/accounting/vouchers/{entry}/post', [AccountingController::class, 'postVoucher'])->name('accounting.vouchers.post');
    });
    Route::middleware('module.access:nav')->group(function () {
        Route::post('/nav-rates', [NavController::class, 'store'])->name('nav-rates.store');
        Route::post('/nav-rates/{navRate}/approve', [NavController::class, 'approve'])->name('nav-rates.approve');
    });
    Route::post('/members/{member}/inactivity-reviews', [ErpController::class, 'issueInactivityNotice'])
        ->middleware('module.access:status')
        ->name('inactivity-reviews.store');
    Route::post('/inactivity-reviews/{review}/decision', [ErpController::class, 'decideInactivityReview'])
        ->middleware('module.access:status')
        ->name('inactivity-reviews.decide');

    Route::middleware('module.access:approvals')->group(function () {
        Route::get('/approvals', [ErpController::class, 'approvals'])->name('approvals');
        Route::post('/shares/{transaction}/approve', [ErpController::class, 'approveShare'])->name('shares.approve');
        Route::put('/approvals/shares/{transaction}', [ErpController::class, 'updateShareRequest'])->name('approvals.shares.update');
        Route::post('/approvals/shares/{transaction}/reject', [ErpController::class, 'rejectShareRequest'])->name('approvals.shares.reject');
        Route::post('/approvals/members/{member}/approve', [ErpController::class, 'approveMemberApplication'])->name('approvals.members.approve');
        Route::post('/approvals/members/{member}/reject', [ErpController::class, 'rejectMemberApplication'])->name('approvals.members.reject');
    });

    Route::middleware('module.access:members')->group(function () {
        Route::get('/members', [ErpController::class, 'members'])->name('members');
        Route::post('/members', [ErpController::class, 'storeMember'])->name('members.store');
        Route::get('/members/{member}/edit', [ErpController::class, 'editMember'])->name('members.edit');
        Route::put('/members/{member}', [ErpController::class, 'updateMember'])->name('members.update');
        Route::get('/members/{member}', [ErpController::class, 'showMember'])->name('members.show');
    });

    Route::middleware('module.access:applications')->group(function () {
        Route::get('/applications/register', [ErpController::class, 'applicationRegister'])->name('applications.register');
        Route::post('/applications/register', [ErpController::class, 'storeMember'])->name('applications.store');
        Route::get('/modules/applications', function () {
            return redirect()->route('applications.register');
        });
    });

    Route::middleware('module.access:shares')->group(function () {
        Route::get('/shares', [ErpController::class, 'shares'])->name('shares');
        Route::get('/shares/{shareTransaction}/receipt', [ErpController::class, 'shareReceipt'])->name('shares.receipt');
        Route::get('/shares/transfer', [ErpController::class, 'shareTransfer'])->name('shares.transfer');
        Route::post('/shares/transfer', [ErpController::class, 'storeShareTransfer'])->name('shares.transfer.store');
        Route::post('/shares/transfer/{shareTransfer}/approve', [ErpController::class, 'approveShareTransfer'])->name('shares.transfer.approve');
        Route::post('/shares/transfer/{shareTransfer}/reject', [ErpController::class, 'rejectShareTransfer'])->name('shares.transfer.reject');
        Route::post('/shares', [ErpController::class, 'storeShare'])->name('shares.store');
    });
    Route::middleware('module.access:projects')->group(function () {
        Route::post('/project-proposals', [ProjectInvestmentController::class, 'storeProposal'])->name('project-proposals.store');
        Route::post('/project-proposals/{projectProposal}/review', [ProjectInvestmentController::class, 'reviewProposal'])
            ->whereNumber('projectProposal')
            ->name('project-proposals.review');
        Route::post('/project-investments', [ProjectInvestmentController::class, 'store'])->name('project-investments.store');
        Route::post('/project-investments/{projectInvestment}/approve', [ProjectInvestmentController::class, 'approve'])
            ->whereNumber('projectInvestment')
            ->name('project-investments.approve');
        Route::post('/project-valuations', [ProjectInvestmentController::class, 'storeValuation'])->name('project-valuations.store');
        Route::post('/project-valuations/{projectValuation}/review', [ProjectInvestmentController::class, 'reviewValuation'])
            ->whereNumber('projectValuation')
            ->name('project-valuations.review');
        Route::post('/external-investors', [ProjectInvestmentController::class, 'storeExternalInvestor'])->name('external-investors.store');
    });
    Route::middleware('module.access:governance')->group(function () {
        Route::post('/governance/meetings', [GovernanceController::class, 'storeMeeting'])->name('governance.meetings.store');
        Route::post('/governance/meetings/{meeting}/minutes', [GovernanceController::class, 'storeMinutes'])
            ->whereNumber('meeting')
            ->name('governance.meetings.minutes');
        Route::post('/governance/meetings/{meeting}/resolutions', [GovernanceController::class, 'storeResolution'])
            ->whereNumber('meeting')
            ->name('governance.resolutions.store');
        Route::post('/governance/resolutions/{resolution}/votes', [GovernanceController::class, 'storeVote'])
            ->whereNumber('resolution')
            ->name('governance.votes.store');
        Route::post('/governance/resolutions/{resolution}/close', [GovernanceController::class, 'closeResolution'])
            ->whereNumber('resolution')
            ->name('governance.resolutions.close');
    });
    Route::middleware('module.access:bank')->group(function () {
        Route::post('/bank/accounts', [BankController::class, 'storeBankAccount'])->name('bank.accounts.store');
        Route::post('/bank/reconciliations', [BankController::class, 'storeReconciliation'])->name('bank.reconciliations.store');
        Route::post('/bank/reconciliations/{reconciliation}/review', [BankController::class, 'reviewReconciliation'])
            ->whereNumber('reconciliation')
            ->name('bank.reconciliations.review');
    });

    Route::get('/modules/{module}', [ErpController::class, 'module'])
        ->middleware('module.access:route-module')
        ->name('modules.show');
    Route::get('/reports/member-ledger', [ReportController::class, 'memberLedger'])
        ->middleware('module.access:reports')
        ->name('reports.member-ledger');
    Route::get('/modules/register/members/{member}/certificate', [ErpController::class, 'shareCertificate'])
        ->middleware('module.access:register')
        ->name('modules.register.certificate');
    Route::get('/company-logos/{path}', [ErpController::class, 'showCompanyLogo'])
        ->where('path', '.*')
        ->name('company.logo');
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'createUser'])->name('users.store');
        Route::post('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/users/{user}/permissions', [AdminController::class, 'userPermissions'])->name('users.permissions');
        Route::post('/users/{user}/permissions', [AdminController::class, 'updateUserPermissions'])->name('users.permissions.update');
        Route::post('/members/{member}/email', [AdminController::class, 'updateMemberEmail'])->name('members.email.update');
        Route::post('/members/{member}/invite', [AdminController::class, 'inviteMemberAccount'])->name('members.invite');
        Route::get('/members/{member}/profile-photo', [ErpController::class, 'showMemberProfilePhoto'])->name('members.profile-photo');
        Route::get('/members/{member}/documents/{document}', [ErpController::class, 'downloadMemberDocument'])->name('members.documents.download');
        Route::get('/members/{member}/nominees/{nominee}/documents/{document}', [ErpController::class, 'downloadNomineeDocument'])->name('nominees.documents.download');
        Route::get('/modules', [AdminController::class, 'modules'])->name('modules');
        Route::post('/modules/{module}', [AdminController::class, 'updateModule'])->name('modules.update');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
        Route::get('/companies/create', [AdminController::class, 'createCompany'])->name('companies.create');
        Route::post('/companies', [AdminController::class, 'storeCompany'])->name('companies.store');
        Route::post('/companies/active', [AdminController::class, 'switchCompany'])->name('companies.active');
        Route::get('/audit', [AdminController::class, 'audit'])->name('audit');
    });
});
