<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MemberInactivityReview;
use App\Models\NavRate;
use App\Models\Nominee;
use App\Models\ProjectInvestment;
use App\Models\ShareTransaction;
use App\Models\ShareTransfer;
use App\Models\User;
use App\Support\CompanyContext;
use App\Support\ModulePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ErpController extends Controller
{
    public function memberLoginIds(Request $request): View
    {
        $member = $this->memberForPortal($request);

        return view('members.login-ids', [
            'member' => $member,
            'user' => $request->user(),
        ]);
    }

    public function memberActivity(Request $request): View
    {
        $member = $this->memberForPortal($request);
        $purchases = $member->shareTransactions()
            ->latest()
            ->limit(50)
            ->get();
        $transfers = ShareTransfer::with([
            'fromMember:id,full_name,member_code',
            'toMember:id,full_name,member_code',
        ])
            ->where(function ($query) use ($member): void {
                $query->where('from_member_id', $member->id)
                    ->orWhere('to_member_id', $member->id);
            })
            ->latest()
            ->limit(50)
            ->get();

        return view('members.portal-activity', compact('member', 'purchases', 'transfers'));
    }

    public function memberStatus(Request $request): View
    {
        $member = $this->memberForPortal($request);
        $lastApprovedPurchase = $member->shareTransactions()
            ->where('status', 'approved')
            ->orderByRaw('COALESCE(approved_at, created_at) desc')
            ->first();
        $approvedShares = (float) $member->shareTransactions()
            ->where('status', 'approved')
            ->sum('quantity');
        $inactivity = $member->status === 'active'
            ? $this->memberInactivityData()->firstWhere('id', $member->id)
            : null;
        $inactiveMonths = $inactivity?->consecutive_inactive_months ?? 0;
        $activityStatus = $member->status !== 'active'
            ? 'Not active'
            : ($inactiveMonths >= 6 ? 'Review due' : 'Current');

        return view('members.portal-status', compact(
            'member',
            'lastApprovedPurchase',
            'approvedShares',
            'inactiveMonths',
            'activityStatus'
        ));
    }

    public function memberProfile(Request $request): View
    {
        return $this->showMember($request, $this->memberForPortal($request));
    }

    private function memberForPortal(Request $request): Member
    {
        abort_unless($request->user()->role === 'User', 403);

        $member = $request->attributes->get('memberPortalMember');

        if ($member instanceof Member) {
            return $member;
        }

        $members = Member::query()
            ->where('user_id', $request->user()->id)
            ->where('company_id', app(CompanyContext::class)->id())
            ->get();
        abort_unless($members->count() === 1, 403, 'Your account is not linked to exactly one member record.');

        return $members->first();
    }

    public function module(string $module): View
    {
        if ($module === 'accounting') {
            return app(AccountingController::class)->statements(request());
        }
        if ($module === 'accounts') {
            return app(AccountingController::class)->accounts(request());
        }
        if ($module === 'vouchers') {
            return app(AccountingController::class)->vouchers(request());
        }
        if ($module === 'reports') {
            return app(ReportController::class)->memberCollections(request());
        }
        if ($module === 'projects') {
            return app(ProjectInvestmentController::class)->index();
        }
        if ($module === 'bank') {
            return app(BankController::class)->index(request());
        }
        if ($module === 'governance') {
            return app(GovernanceController::class)->index(request());
        }
        if ($module === 'nav') {
            return app(NavController::class)->index(request());
        }
        if ($module === 'ledger') {
            return $this->ledger(request());
        }
        if ($module === 'status') {
            return $this->memberPurchaseActivity(request());
        }
        if ($module === 'register') {
            return $this->shareRegister(request());
        }

        $modules = [
            'applications' => ['title' => 'Membership Applications', 'icon' => 'assignment', 'status' => 'MVP', 'features' => ['Application register', '75% member consent tracking', 'Approval history', 'KYC document review']],
            'kyc' => ['title' => 'KYC & Nominees', 'icon' => 'contact_page', 'status' => 'Planned', 'features' => ['Identity documents', 'Nominee records', 'Document access control', 'Nominee percentage allocation']],
            'status' => ['title' => 'Member Status & Inactivity', 'icon' => 'event_busy', 'status' => 'Starter available', 'features' => ['Monthly purchase activity', 'Six-month inactivity review', 'Status history', 'Committee notice and decision']],
            'register' => ['title' => 'Share Register', 'icon' => 'confirmation_number', 'status' => 'Planned', 'features' => ['Approved share ownership', 'Share certificates', 'Reversal history', 'Member holdings']],
            'nav' => ['title' => 'NAV Management', 'icon' => 'monitoring', 'status' => 'Super Admin approval required', 'features' => ['Monthly NAV draft', 'Asset and liability reconciliation', 'Super Admin approval', 'Immutable NAV history']],
            'accounting' => ['title' => 'Accounting', 'icon' => 'calculate', 'status' => 'Starter available', 'features' => ['Chart of accounts', 'Vouchers and journals', 'General ledger', 'Financial statements']],
            'accounts' => ['title' => 'Chart of Accounts', 'icon' => 'category', 'status' => 'Starter available', 'features' => ['Asset, liability, equity, income and expense accounts', 'Account activation', 'Cost centers', 'Approved account structure']],
            'vouchers' => ['title' => 'Vouchers & Journals', 'icon' => 'receipt_long', 'status' => 'Starter available', 'features' => ['Receipt, payment and journal vouchers', 'Balanced debit and credit lines', 'Posting and reversal', 'Voucher attachments']],
            'ledger' => ['title' => 'General Ledger', 'icon' => 'menu_book', 'status' => 'Starter available', 'features' => ['General ledger', 'Trial balance', 'Period closing', 'Financial year controls']],
            'bank' => ['title' => 'Bank & Cash', 'icon' => 'account_balance_wallet', 'status' => 'Super Admin approval required', 'features' => ['Bank account register', 'Cash book', 'Bank reconciliation', 'Super Admin transaction approval']],
            'projects' => ['title' => 'Projects & Investments', 'icon' => 'real_estate_agent', 'status' => 'Super Admin approval required', 'features' => ['Project proposals', 'Investment ledger', 'Project valuations', 'External investor register']],
            'governance' => ['title' => 'Governance & Voting', 'icon' => 'how_to_vote', 'status' => 'Super Admin approval required', 'features' => ['Meetings and minutes', 'Member and share voting', '75% dual thresholds', 'Resolution history']],
            'withdrawals' => ['title' => 'Withdrawals & Settlements', 'icon' => 'published_with_changes', 'status' => 'Super Admin approval required', 'features' => ['Three-month notice', 'NAV-based entitlement', 'Positive-profit 10% deduction', 'Settlement payments']],
            'reports' => ['title' => 'Financial & Management Reports', 'icon' => 'assessment', 'status' => 'Starter available', 'features' => ['Member reports', 'Trial balance and financial statements', 'Project performance', 'PDF, Excel and CSV exports']],
        ];

        abort_unless(isset($modules[$module]), 404);

        return view('modules.placeholder', [
            'module' => $modules[$module],
            'moduleKey' => $module,
        ]);
    }

    public function memberPurchaseActivity(Request $request): View
    {
        $companyId = app(CompanyContext::class)->id();
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');
        $monthStart = isset($filters['month'])
            ? Carbon::createFromFormat('Y-m-d', $filters['month'] . '-01')->startOfMonth()
            : now()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();
        $monthStartValue = $monthStart->toDateTimeString();
        $nextMonthStartValue = $nextMonthStart->toDateTimeString();
        $monthlyActivityQuery = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->select('member_id')
            ->selectRaw('COUNT(*) as purchase_count, SUM(quantity) as purchased_quantity')
            ->where('status', 'approved')
            ->whereRaw(
                'COALESCE(approved_at, created_at) >= ? AND COALESCE(approved_at, created_at) < ?',
                [$monthStartValue, $nextMonthStartValue]
            )
            ->groupBy('member_id');
        $lastPurchaseQuery = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->select('member_id')
            ->selectRaw('MAX(COALESCE(approved_at, created_at)) as last_purchase_at')
            ->where('status', 'approved')
            ->groupBy('member_id');
        $members = Member::query()
            ->leftJoinSub($monthlyActivityQuery, 'monthly_activity', function ($join) {
                $join->on('members.id', '=', 'monthly_activity.member_id');
            })
            ->leftJoinSub($lastPurchaseQuery, 'last_purchase', function ($join) {
                $join->on('members.id', '=', 'last_purchase.member_id');
            })
            ->select([
                'members.id',
                'members.member_code',
                'members.full_name',
                'members.status',
            ])
            ->selectRaw(
                'COALESCE(monthly_activity.purchase_count, 0) as purchase_count, ' .
                'COALESCE(monthly_activity.purchased_quantity, 0) as purchased_quantity, ' .
                'last_purchase.last_purchase_at'
            );
        if ($search !== '') {
            $members->where(function ($query) use ($search): void {
                $query->where('members.full_name', 'like', '%' . $search . '%')
                    ->orWhere('members.member_code', 'like', '%' . $search . '%');
            });
        }
        $members = $members->orderBy('members.member_code')
            ->paginate(20)
            ->withQueryString();
        $inactivityData = $this->memberInactivityData();
        $inactivityByMember = $inactivityData->keyBy('id');
        $members->getCollection()->transform(function (Member $member) use ($inactivityByMember): Member {
            $inactivity = $inactivityByMember->get($member->id);
            $member->last_purchase_date = $inactivity?->last_purchase_at
                ?? ($member->last_purchase_at === null ? null : Carbon::parse($member->last_purchase_at));
            $member->consecutive_inactive_months = $inactivity?->consecutive_inactive_months ?? 0;
            $member->activity_review = match (true) {
                $member->status !== 'active' => 'Not active',
                $member->consecutive_inactive_months >= 6 => 'Review due',
                $member->last_purchase_date === null => 'No purchase history',
                default => 'Current',
            };

            return $member;
        });
        $reviewPeriodEnd = now()->startOfMonth()->subDay()->toDateString();
        $inactivityCandidates = $inactivityData
            ->filter(fn (Member $member): bool => $member->consecutive_inactive_months >= 6)
            ->values();
        $currentReviews = $inactivityCandidates->isEmpty()
            ? collect()
            : MemberInactivityReview::with(['noticeIssuer', 'decisionMaker'])
                ->whereDate('review_period_end', $reviewPeriodEnd)
                ->whereIn('member_id', $inactivityCandidates->pluck('id'))
                ->get()
                ->keyBy('member_id');
        $inactivityCandidates->each(function (Member $member) use ($currentReviews): void {
            $member->current_review = $currentReviews->get($member->id);
        });
        $monthSummary = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereRaw(
                'COALESCE(approved_at, created_at) >= ? AND COALESCE(approved_at, created_at) < ?',
                [$monthStartValue, $nextMonthStartValue]
            )
            ->selectRaw(
                'COUNT(*) as purchase_count, COUNT(DISTINCT member_id) as member_count, ' .
                'COALESCE(SUM(quantity), 0) as purchased_quantity'
            )
            ->first();
        $statusHistory = AuditLog::query()
            ->with('user')
            ->leftJoin('members', 'members.id', '=', 'audit_logs.entity_id')
            ->where('members.company_id', $companyId)
            ->where('audit_logs.entity_type', Member::class)
            ->whereIn('audit_logs.action', [
                'member.created',
                'member.application.approved',
                'member.application.rejected',
                'member.inactivity.review.decided',
            ])
            ->select([
                'audit_logs.*',
                'members.member_code',
                'members.full_name',
            ])
            ->orderByDesc('audit_logs.created_at')
            ->limit(100)
            ->get()
            ->map(function (AuditLog $log): AuditLog {
                $details = json_decode((string) $log->details, true);
                $details = is_array($details) ? $details : [];
                $log->status_before = data_get($details, 'before.status')
                    ?? data_get($details, 'before.profile.status');
                $log->status_after = data_get($details, 'after.status')
                    ?? data_get($details, 'after.profile.status');
                $log->history_summary = $details['summary'] ?? null;

                return $log;
            })
            ->filter(fn (AuditLog $log): bool => $log->status_after !== null && $log->status_before !== $log->status_after)
            ->values();
        $committeeReviews = MemberInactivityReview::with(['member', 'noticeIssuer', 'decisionMaker'])
            ->latest('notice_issued_at')
            ->limit(100)
            ->get();

        return view('members.activity', [
            'members' => $members,
            'month' => $monthStart->format('Y-m'),
            'search' => $search,
            'monthLabel' => $monthStart->format('F Y'),
            'totalMembers' => Member::count(),
            'monthMemberCount' => (int) $monthSummary->member_count,
            'monthPurchaseCount' => (int) $monthSummary->purchase_count,
            'monthPurchasedQuantity' => (float) $monthSummary->purchased_quantity,
            'inactivityCandidates' => $inactivityCandidates,
            'reviewPeriodEnd' => $reviewPeriodEnd,
            'committeeReviews' => $committeeReviews,
            'statusHistory' => $statusHistory,
            'canManageReviews' => $request->user()->role === 'Super Admin',
        ]);
    }

    private function memberInactivityData(): Collection
    {
        $companyId = app(CompanyContext::class)->id();
        $currentMonthStart = now()->startOfMonth();
        $periodStart = $currentMonthStart->copy()->subMonths(6);
        $activityRows = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereRaw(
                'COALESCE(approved_at, created_at) >= ? AND COALESCE(approved_at, created_at) < ?',
                [$periodStart->toDateTimeString(), $currentMonthStart->toDateTimeString()]
            )
            ->get(['member_id', 'quantity', 'approved_at', 'created_at']);
        $monthlyQuantities = [];
        foreach ($activityRows as $row) {
            $activityAt = Carbon::parse($row->approved_at ?? $row->created_at);
            $monthKey = $activityAt->format('Y-m');
            $monthlyQuantities[$row->member_id][$monthKey] =
                ($monthlyQuantities[$row->member_id][$monthKey] ?? 0) + (float) $row->quantity;
        }

        $lastPurchaseDates = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->select('member_id')
            ->selectRaw('MAX(COALESCE(approved_at, created_at)) as last_purchase_at')
            ->groupBy('member_id')
            ->pluck('last_purchase_at', 'member_id');
        $activeMembers = Member::where('status', 'active')
            ->orderBy('member_code')
            ->get(['id', 'member_code', 'full_name', 'status', 'created_at']);

        foreach ($activeMembers as $member) {
            $joinedMonth = $member->created_at->copy()->startOfMonth();
            $consecutiveInactiveMonths = 0;
            for ($offset = 1; $offset <= 6; $offset++) {
                $month = $currentMonthStart->copy()->subMonths($offset);
                if ($month->lte($joinedMonth)) {
                    break;
                }

                $monthQuantity = $monthlyQuantities[$member->id][$month->format('Y-m')] ?? 0;
                if ($monthQuantity >= 1.0) {
                    break;
                }

                $consecutiveInactiveMonths++;
            }

            $lastPurchaseAt = $lastPurchaseDates->get($member->id);
            $member->last_purchase_at = $lastPurchaseAt === null ? null : Carbon::parse($lastPurchaseAt);
            $member->consecutive_inactive_months = $consecutiveInactiveMonths;
        }

        return $activeMembers;
    }

    public function issueInactivityNotice(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeInactivityCommittee($request);
        $data = $request->validate([
            'notice_text' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $candidate = $this->memberInactivityData()->firstWhere('id', $member->id);
        abort_unless(
            $member->status === 'active' && $candidate !== null && $candidate->consecutive_inactive_months >= 6,
            422,
            'This member does not currently meet the six-month inactivity review criteria.'
        );
        $reviewPeriodEnd = now()->startOfMonth()->subDay()->toDateString();
        $existingReview = MemberInactivityReview::where('member_id', $member->id)
            ->whereDate('review_period_end', $reviewPeriodEnd)
            ->exists();
        if ($existingReview) {
            return back()->withErrors(['review' => 'A committee review already exists for this period.']);
        }

        DB::transaction(function () use ($request, $member, $candidate, $reviewPeriodEnd, $data) {
            $review = MemberInactivityReview::create([
                'member_id' => $member->id,
                'review_period_end' => $reviewPeriodEnd,
                'consecutive_inactive_months' => $candidate->consecutive_inactive_months,
                'last_purchase_at' => $candidate->last_purchase_at,
                'notice_text' => $data['notice_text'],
                'notice_issued_at' => now(),
                'notice_issued_by' => $request->user()->id,
                'status' => 'notice_sent',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'member.inactivity.notice.issued',
                'entity_type' => Member::class,
                'entity_id' => $member->id,
                'details' => json_encode([
                    'summary' => 'Committee inactivity notice issued.',
                    'review_id' => $review->id,
                    'review_period_end' => $reviewPeriodEnd,
                    'notice' => $review->notice_text,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Committee notice recorded for ' . $member->full_name . '.');
    }

    public function decideInactivityReview(Request $request, MemberInactivityReview $review): RedirectResponse
    {
        $this->authorizeInactivityCommittee($request);
        $data = $request->validate([
            'member_response' => ['nullable', 'string', 'max:5000'],
            'decision' => ['required', 'in:remain_active,mark_inactive,follow_up'],
            'decision_notes' => ['required', 'string', 'min:3', 'max:5000'],
            'effective_at' => ['nullable', 'required_if:decision,mark_inactive', 'date', 'before_or_equal:today'],
        ]);
        if ($review->status !== 'notice_sent') {
            return back()->withErrors(['review' => 'This committee review has already been decided.']);
        }

        DB::transaction(function () use ($request, $review, $data) {
            $lockedReview = MemberInactivityReview::whereKey($review->id)->lockForUpdate()->firstOrFail();
            if ($lockedReview->status !== 'notice_sent') {
                abort(409, 'This committee review has already been decided.');
            }

            $member = Member::whereKey($lockedReview->member_id)->lockForUpdate()->firstOrFail();
            if ($data['decision'] === 'mark_inactive' && $member->status !== 'active') {
                abort(409, 'Only an active member can be marked inactive by this review.');
            }

            $statusBefore = $member->status;
            $statusAfter = $data['decision'] === 'mark_inactive' ? 'inactive' : $statusBefore;
            $lockedReview->update([
                'member_response' => $data['member_response'] ?? null,
                'decision' => $data['decision'],
                'decision_notes' => $data['decision_notes'],
                'effective_at' => $data['effective_at'] ?? null,
                'status' => 'decided',
                'decided_at' => now(),
                'decided_by' => $request->user()->id,
            ]);
            if ($statusAfter !== $statusBefore) {
                $member->update(['status' => $statusAfter]);
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'member.inactivity.review.decided',
                'entity_type' => Member::class,
                'entity_id' => $member->id,
                'details' => json_encode([
                    'summary' => 'Committee inactivity review decided.',
                    'review_id' => $lockedReview->id,
                    'decision' => $lockedReview->decision,
                    'decision_notes' => $lockedReview->decision_notes,
                    'member_response' => $lockedReview->member_response,
                    'effective_at' => $lockedReview->effective_at?->toDateString(),
                    'before' => ['status' => $statusBefore],
                    'after' => ['status' => $statusAfter],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Committee decision recorded.');
    }

    private function authorizeInactivityCommittee(Request $request): void
    {
        abort_unless(
            $request->user()->role === 'Super Admin',
            403,
            'Only Super Admin users can issue inactivity notices or record decisions.'
        );
    }

    public function ledger(Request $request): View
    {
        $companyId = app(CompanyContext::class)->id();
        $filters = $request->validate([
            'account_id' => ['nullable', 'integer', 'min:1', Rule::exists('accounts', 'id')->where('company_id', $companyId)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $accounts = DB::table('accounts')->where('company_id', $companyId)->orderBy('code')->get([
            'id',
            'code',
            'name',
            'type',
            'is_active',
        ]);
        $accountId = isset($filters['account_id']) ? (int) $filters['account_id'] : null;
        $account = $accountId === null
            ? null
            : $accounts->firstWhere('id', $accountId);
        $transactions = null;
        $openingBalance = null;
        $debitTotal = null;
        $creditTotal = null;
        $closingBalance = null;

        if ($account !== null) {
            $normalBalanceSign = in_array($account->type, ['liability', 'equity', 'income'], true) ? -1 : 1;
            $baseQuery = DB::table('journal_entry_lines as lines')
                ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
                ->where('lines.company_id', $companyId)
                ->where('entries.company_id', $companyId)
                ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
                ->where('lines.account_id', $accountId)
                ->where('entries.status', 'posted');
            $startDate = $filters['from'] ?? null;
            $endDate = $filters['to'] ?? null;
            $openingBalance = 0.0;

            if ($startDate !== null) {
                $openingDebitNet = (clone $baseQuery)
                    ->whereDate('entries.transaction_date', '<', $startDate)
                    ->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')
                    ->value('balance');
                $openingBalance = (float) $openingDebitNet * $normalBalanceSign;
            }

            $statementQuery = clone $baseQuery;
            if ($startDate !== null) {
                $statementQuery->whereDate('entries.transaction_date', '>=', $startDate);
            }
            if ($endDate !== null) {
                $statementQuery->whereDate('entries.transaction_date', '<=', $endDate);
            }

            $periodTotals = (clone $statementQuery)
                ->selectRaw(
                    'COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total'
                )
                ->first();
            $debitTotal = (float) $periodTotals->debit_total;
            $creditTotal = (float) $periodTotals->credit_total;
            $closingBalance = round(
                $openingBalance + (($debitTotal - $creditTotal) * $normalBalanceSign),
                4
            );

            $transactions = (clone $statementQuery)
                ->select([
                    'entries.transaction_date',
                    'entries.voucher_number',
                    'entries.description as entry_description',
                    'entries.id as entry_id',
                    'lines.id as line_id',
                    'lines.description as line_description',
                    'lines.debit',
                    'lines.credit',
                ])
                ->orderBy('entries.transaction_date')
                ->orderBy('entries.id')
                ->orderBy('lines.id')
                ->paginate(50)
                ->withQueryString();

            $pageOpeningBalance = $openingBalance;
            $priorRowsCount = max(0, ($transactions->firstItem() ?? 1) - 1);
            if ($priorRowsCount > 0) {
                $priorRows = (clone $statementQuery)
                    ->orderBy('entries.transaction_date')
                    ->orderBy('entries.id')
                    ->orderBy('lines.id')
                    ->limit($priorRowsCount)
                    ->get(['lines.debit', 'lines.credit']);
                foreach ($priorRows as $priorRow) {
                    $pageOpeningBalance += ((float) $priorRow->debit - (float) $priorRow->credit) * $normalBalanceSign;
                }
            }

            foreach ($transactions as $transaction) {
                $pageOpeningBalance += ((float) $transaction->debit - (float) $transaction->credit) * $normalBalanceSign;
                $transaction->running_balance = round($pageOpeningBalance, 4);
            }
        }

        return view('ledger.index', compact(
            'accounts',
            'account',
            'filters',
            'transactions',
            'openingBalance',
            'debitTotal',
            'creditTotal',
            'closingBalance'
        ));
    }

    public function dashboard(Request $request): View
    {
        $companyId = app(CompanyContext::class)->id();
        $dashboardModuleAccess = app(ModulePermissions::class)->forUser($request->user());
        $linkedMembers = $request->user()->role === 'User'
            ? Member::query()->where('user_id', $request->user()->id)->get()
            : collect();
        abort_unless($linkedMembers->count() <= 1, 403, 'Your account is linked to multiple member records.');
        $currentMember = $linkedMembers->first();
        $memberApprovedShares = 0.0;
        $memberShareInvestment = 0.0;
        if ($currentMember) {
            $purchasedShares = (float) $currentMember->shareTransactions()
                ->where('status', 'approved')
                ->sum('quantity');
            $receivedShares = (float) ShareTransfer::query()
                ->where('status', 'approved')
                ->where('to_member_id', $currentMember->id)
                ->sum('quantity');
            $transferredShares = (float) ShareTransfer::query()
                ->where('status', 'approved')
                ->where('from_member_id', $currentMember->id)
                ->sum('quantity');
            $memberApprovedShares = max(0, $purchasedShares + $receivedShares - $transferredShares);
            $memberShareInvestment = (float) $currentMember->shareTransactions()
                ->where('status', 'approved')
                ->sum('gross_amount');
        }
        $governanceController = app(GovernanceController::class);
        $memberVotingResolutions = $governanceController->pendingMemberVotes($request);
        $upcomingMemberVotes = $governanceController->upcomingMemberVotes($request);
        $nextMemberVotingAt = $upcomingMemberVotes
            ->map(fn ($resolution) => $resolution->meeting->scheduled_at)
            ->filter()
            ->sort()
            ->first();
        $members = Member::count();
        $activeMembers = Member::where('status', 'active')->count();
        $shares = ShareTransaction::where('status', 'approved')->sum('quantity');
        $currentNav = NavRate::query()->currentApproved()->first();
        $totalApprovedShareValue = $currentNav
            ? (float) $shares * (float) $currentNav->nav_per_share
            : null;
        $totalProjectInvestmentValue = (float) ProjectInvestment::query()->where('status', 'approved')->sum('amount');
        $totalProjectInvestmentQuantity = (float) ProjectInvestment::query()->where('status', 'approved')->sum('quantity');
        $reportThrough = now()->toDateString();
        $yearStart = now()->startOfYear()->toDateString();
        $totalReceived = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'lines.account_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->where('accounts.company_id', $companyId)
            ->where('entries.status', 'posted')
            ->when(
                $request->user()->role !== 'Super Admin',
                fn ($query) => $query->where('entries.created_by', $request->user()->id)
            )
            ->whereDate('entries.transaction_date', '<=', $reportThrough)
            ->where('accounts.type', 'asset')
            ->where(function ($query): void {
                $query->whereRaw('LOWER(accounts.name) LIKE ?', ['%cash%'])
                    ->orWhereRaw('LOWER(accounts.name) LIKE ?', ['%bank%']);
            })
            ->sum('lines.debit');
        $incomeExpenseTotals = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'lines.account_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->where('accounts.company_id', $companyId)
            ->where('entries.status', 'posted')
            ->when(
                $request->user()->role !== 'Super Admin',
                fn ($query) => $query->where('entries.created_by', $request->user()->id)
            )
            ->whereDate('entries.transaction_date', '>=', $yearStart)
            ->whereDate('entries.transaction_date', '<=', $reportThrough)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN accounts.type = ? THEN lines.credit - lines.debit ELSE 0 END), 0) as income_total, ' .
                'COALESCE(SUM(CASE WHEN accounts.type = ? THEN lines.debit - lines.credit ELSE 0 END), 0) as expense_total',
                ['income', 'expense']
            )
            ->first();
        $totalIncome = (float) $incomeExpenseTotals->income_total;
        $totalExpense = (float) $incomeExpenseTotals->expense_total;
        $currency = app(CompanyContext::class)->company()?->currency ?? 'BDT';
        $monthStart = now()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();
        $recentMonthPurchases = ShareTransaction::where('status', 'approved')
            ->whereRaw(
                'COALESCE(approved_at, created_at) >= ? AND COALESCE(approved_at, created_at) < ?',
                [$monthStart->toDateTimeString(), $nextMonthStart->toDateTimeString()]
            )
            ->count();
        $pendingSharePurchases = ShareTransaction::where('status', 'pending')->count();
        $pendingMemberApplications = Member::where('status', 'pending')->count();
        $navHistoryStart = now()->startOfMonth()->subMonths(5);
        $shareValueGrowth = NavRate::query()
            ->where('status', 'approved')
            ->whereDate('effective_date', '>=', $navHistoryStart->toDateString())
            ->whereDate('effective_date', '<=', now()->toDateString())
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get(['effective_date', 'nav_per_share'])
            ->map(fn (NavRate $rate): array => [
                'label' => $rate->effective_date->format('M y'),
                'date' => $rate->effective_date->format('d M Y'),
                'value' => (float) $rate->nav_per_share,
            ])
            ->all();

        $chartStart = now()->startOfMonth()->subMonths(5);
        $monthlyTransactions = ShareTransaction::where('status', 'approved')
            ->whereBetween('created_at', [$chartStart, now()])
            ->get(['created_at', 'quantity'])
            ->groupBy(fn (ShareTransaction $transaction): string => $transaction->created_at->format('Y-m'));
        $monthlyShareGrowth = [];
        for ($monthOffset = 0; $monthOffset < 6; $monthOffset++) {
            $month = $chartStart->copy()->addMonths($monthOffset);
            $monthlyShareGrowth[] = [
                'label' => $month->format('M y'),
                'value' => (float) ($monthlyTransactions->get($month->format('Y-m'), collect())->sum('quantity')),
            ];
        }

        return view('dashboard', compact(
            'members',
            'activeMembers',
            'shares',
            'currentNav',
            'totalApprovedShareValue',
            'totalProjectInvestmentValue',
            'totalProjectInvestmentQuantity',
            'totalReceived',
            'totalIncome',
            'totalExpense',
            'currency',
            'recentMonthPurchases',
            'pendingSharePurchases',
            'pendingMemberApplications',
            'shareValueGrowth',
            'monthlyShareGrowth',
            'memberVotingResolutions',
            'nextMemberVotingAt',
            'dashboardModuleAccess',
            'currentMember',
            'memberApprovedShares',
            'memberShareInvestment'
        ));
    }

    public function approvals(): View
    {
        $user = auth()->user();
        $permissions = app(ModulePermissions::class);
        return view('approvals.index', [
            'shareRequests' => ShareTransaction::with('member')
                ->where('status', 'pending')
                ->latest()
                ->get(),
            'memberApplications' => Member::where('status', 'pending')
                ->with('nominees')
                ->latest()
                ->get(),
            'canApproveShares' => $permissions->canPost($user, 'approvals')
                || $permissions->canPost($user, 'shares.purchases')
                || $user->role === 'Super Admin',
            'canApproveMembers' => $permissions->canPost($user, 'approvals')
                || $permissions->canPost($user, 'membership.applications')
                || $user->role === 'Super Admin',
        ]);
    }

    public function members(): View
    {
        return view('members.index', ['members' => Member::latest()->paginate(20)]);
    }

    public function showMember(Request $request, Member $member): View
    {
        $member->load('nominees');
        $currentShareQuantity = $this->shareHoldings(collect([$member]))[$member->id]['owned'];
        $history = collect();
        $financialHistory = collect();
        $financialSummary = null;

        if ($request->user()->role === 'Super Admin') {
            $shareTransactions = $member->shareTransactions()->orderBy('created_at')->get();
            $transactionIds = $shareTransactions->pluck('id');
            $shareTransfers = ShareTransfer::with(['fromMember', 'toMember', 'reviewer'])
                ->where(function ($query) use ($member) {
                    $query->where('from_member_id', $member->id)
                        ->orWhere('to_member_id', $member->id);
                })
                ->orderBy('created_at')
                ->get();
            $transferIds = $shareTransfers->pluck('id');
            $purchaseVouchers = $transactionIds->isEmpty()
                ? collect()
                : JournalEntry::query()
                    ->where('source_type', ShareTransaction::class)
                    ->whereIn('source_id', $transactionIds)
                    ->pluck('voucher_number', 'source_id');
            $reviewerIds = $shareTransactions->pluck('reviewed_by')
                ->merge($shareTransfers->pluck('reviewed_by'))
                ->filter()
                ->unique()
                ->values();
            $reviewerNames = $reviewerIds->isEmpty()
                ? collect()
                : User::query()->whereIn('id', $reviewerIds)->pluck('name', 'id');

            foreach ($shareTransactions as $transaction) {
                $financialHistory->push((object) [
                    'type' => 'purchase',
                    'title' => 'Share purchase #' . $transaction->id,
                    'created_at' => $transaction->created_at,
                    'status' => $transaction->status,
                    'quantity' => (float) $transaction->quantity,
                    'unit_value' => (float) $transaction->nav_per_share,
                    'amount' => (float) $transaction->gross_amount,
                    'payment_method' => $transaction->payment_method,
                    'payment_reference' => $transaction->payment_reference,
                    'direction' => null,
                    'counterparty' => null,
                    'reason' => null,
                    'reviewed_at' => $transaction->reviewed_at,
                    'reviewer' => $reviewerNames->get($transaction->reviewed_by),
                    'review_notes' => $transaction->review_notes,
                    'voucher_number' => $purchaseVouchers->get($transaction->id),
                ]);
            }

            foreach ($shareTransfers as $transfer) {
                $isSender = (int) $transfer->from_member_id === (int) $member->id;
                $financialHistory->push((object) [
                    'type' => 'transfer',
                    'title' => 'Share transfer #' . $transfer->id,
                    'created_at' => $transfer->created_at,
                    'status' => $transfer->status,
                    'quantity' => (float) $transfer->quantity,
                    'unit_value' => null,
                    'amount' => null,
                    'payment_method' => null,
                    'payment_reference' => null,
                    'direction' => $isSender ? 'Transferred to' : 'Received from',
                    'counterparty' => $isSender ? $transfer->toMember->full_name : $transfer->fromMember->full_name,
                    'reason' => $transfer->reason,
                    'reviewed_at' => $transfer->reviewed_at,
                    'reviewer' => $reviewerNames->get($transfer->reviewed_by),
                    'review_notes' => $transfer->review_notes,
                    'voucher_number' => null,
                ]);
            }
            $financialHistory = $financialHistory
                ->sortByDesc(fn ($event) => $event->created_at?->timestamp ?? 0)
                ->values();

            $approvedPurchases = $shareTransactions->where('status', 'approved');
            $approvedIncoming = $shareTransfers
                ->where('status', 'approved')
                ->where('to_member_id', $member->id)
                ->sum('quantity');
            $approvedOutgoing = $shareTransfers
                ->where('status', 'approved')
                ->where('from_member_id', $member->id)
                ->sum('quantity');
            $financialSummary = [
                'purchased_shares' => (float) $approvedPurchases->sum('quantity'),
                'purchase_amount' => (float) $approvedPurchases->sum('gross_amount'),
                'transferred_in' => (float) $approvedIncoming,
                'transferred_out' => (float) $approvedOutgoing,
                'current_shares' => max(
                    0,
                    round((float) $approvedPurchases->sum('quantity') + (float) $approvedIncoming - (float) $approvedOutgoing, 4)
                ),
            ];

            $history = AuditLog::with('user')
                ->where(function ($query) use ($member, $transactionIds) {
                    $query->where(function ($memberQuery) use ($member) {
                        $memberQuery->where('entity_type', Member::class)
                            ->where('entity_id', $member->id);
                    });

                    if ($transactionIds->isNotEmpty()) {
                        $query->orWhere(function ($transactionQuery) use ($transactionIds) {
                            $transactionQuery->where('entity_type', ShareTransaction::class)
                                ->whereIn('entity_id', $transactionIds);
                        });
                    }

                    $transferIds = ShareTransfer::query()
                        ->where('from_member_id', $member->id)
                        ->orWhere('to_member_id', $member->id)
                        ->pluck('id');
                    if ($transferIds->isNotEmpty()) {
                        $query->orWhere(function ($transferQuery) use ($transferIds) {
                            $transferQuery->where('entity_type', ShareTransfer::class)
                                ->whereIn('entity_id', $transferIds);
                        });
                    }

                    if ($member->user_id !== null) {
                        $query->orWhere(function ($userQuery) use ($member) {
                            $userQuery->where('entity_type', User::class)
                                ->where('entity_id', $member->user_id);
                        });
                    }
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(function (AuditLog $log) {
                    $details = json_decode((string) $log->details, true);
                    $log->history_summary = is_array($details) ? ($details['summary'] ?? null) : null;
                    $log->history_note = is_array($details) ? null : $log->details;
                    $log->history_changes = is_array($details)
                        ? $this->flattenHistoryChanges(
                            is_array($details['before'] ?? null) ? $details['before'] : [],
                            is_array($details['after'] ?? null) ? $details['after'] : []
                        )
                        : [];
                    $historyFiles = [];
                    if (is_array($details)) {
                        foreach (($details['replaced_documents'] ?? []) as $document) {
                            $historyFiles[] = 'Member ' . str_replace('_', ' ', $document);
                        }
                        foreach (($details['replaced_nominee_documents'] ?? []) as $nomineeDocuments) {
                            if (is_array($nomineeDocuments)) {
                                $historyFiles[] = ($nomineeDocuments['nominee'] ?? 'Nominee')
                                    . ': ' . implode(', ', array_map(
                                        static fn ($document): string => str_replace('_', ' ', $document),
                                        $nomineeDocuments['documents'] ?? []
                                    ));
                            }
                        }
                    }
                    $log->history_files = $historyFiles;

                    return $log;
                });
        }

        return view('members.show', [
            'member' => $member,
            'currentShareQuantity' => $currentShareQuantity,
            'history' => $history,
            'financialHistory' => $financialHistory,
            'financialSummary' => $financialSummary,
        ]);
    }

    public function editMember(Request $request, Member $member): View
    {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin access is required.');

        return view('members.edit', [
            'member' => $member->load('nominees'),
        ]);
    }

    public function applicationRegister(): View
    {
        return view('applications.register', [
            'applications' => Member::with('nominees')->latest()->paginate(20),
        ]);
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'profession' => ['nullable', 'string', 'max:255'],
            'committed_share_quantity' => ['required', 'numeric', 'min:0.0001', 'max:9999999999999999'],
            'nid_document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'profile_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'signature_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nominees' => ['required', 'array', 'min:1'],
            'nominees.*.name' => ['required', 'string', 'max:255'],
            'nominees.*.relationship' => ['required', 'string', 'max:100'],
            'nominees.*.mobile' => ['required', 'string', 'max:30'],
            'nominees.*.nid_number' => ['required', 'string', 'max:50'],
            'nominees.*.percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
            'nominees.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nominees.*.nid_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $nominees = $data['nominees'];
        $uploadErrors = [];
        foreach ($nominees as $index => $nominee) {
            foreach (['photo', 'nid_document'] as $field) {
                if (!$request->hasFile("nominees.$index.$field")) {
                    $uploadErrors["nominees.$index.$field"] = 'This document is required.';
                }
            }
        }
        if ($uploadErrors !== []) {
            throw ValidationException::withMessages($uploadErrors);
        }

        $percentageTotal = array_sum(array_map(
            static fn (array $nominee): int => (int) round((float) $nominee['percentage'] * 100),
            $nominees
        ));
        if ($percentageTotal !== 10000) {
            return back()
                ->withErrors(['nominees' => 'Nominee percentages must total exactly 100%.'])
                ->withInput();
        }

        $uploadFields = [
            'nid_document' => 'nid_document_path',
            'profile_image' => 'profile_image_path',
            'signature_image' => 'signature_image_path',
        ];
        $memberData = array_diff_key($data, array_flip(array_merge(array_keys($uploadFields), ['nominees'])));
        $storedPaths = [];
        $saved = false;

        try {
            $member = DB::transaction(function () use ($memberData, $nominees, $uploadFields, $request, &$storedPaths) {
                $member = Member::create($memberData + [
                    'member_code' => Member::nextMemberCode(app(CompanyContext::class)->id()),
                    'status' => 'pending',
                    'created_by' => $request->user()->id,
                ]);
                $documentPaths = [];

                foreach ($uploadFields as $field => $column) {
                    $path = $request->file($field)->store('member-documents/' . $member->id, config('filesystems.member_documents_disk'));
                    if (!is_string($path)) {
                        throw new RuntimeException('Unable to store the uploaded member document.');
                    }

                    $storedPaths[] = $path;
                    $documentPaths[$column] = $path;
                }

                $member->update($documentPaths);

                foreach ($nominees as $index => $nomineeData) {
                    $photoPath = $request->file("nominees.$index.photo")->store('member-documents/' . $member->id . '/nominees', config('filesystems.member_documents_disk'));
                    if (!is_string($photoPath)) {
                        throw new RuntimeException('Unable to store the uploaded nominee photo.');
                    }
                    $storedPaths[] = $photoPath;

                    $nidPath = $request->file("nominees.$index.nid_document")->store('member-documents/' . $member->id . '/nominees', config('filesystems.member_documents_disk'));
                    if (!is_string($nidPath)) {
                        throw new RuntimeException('Unable to store the uploaded nominee NID document.');
                    }
                    $storedPaths[] = $nidPath;
                    $member->nominees()->create([
                        'name' => $nomineeData['name'],
                        'relationship' => $nomineeData['relationship'],
                        'mobile' => $nomineeData['mobile'],
                        'nid_number' => $nomineeData['nid_number'],
                        'percentage' => number_format((float) $nomineeData['percentage'], 2, '.', ''),
                        'photo_path' => $photoPath,
                        'nid_document_path' => $nidPath,
                    ]);
                }

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'member.created',
                    'entity_type' => Member::class,
                    'entity_id' => $member->id,
                    'details' => json_encode([
                        'summary' => 'Member application created.',
                        'after' => $this->memberHistorySnapshot($member->load('nominees')),
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'ip_address' => $request->ip(),
                ]);

                return $member;
            });
            $saved = true;
        } finally {
            if (!$saved && $storedPaths !== []) {
                Storage::disk(config('filesystems.member_documents_disk'))->delete($storedPaths);
            }
        }

        $destination = $request->routeIs('applications.store') ? 'applications.register' : 'members';

        return redirect()->route($destination)->with('success', 'Member application created.');
    }

    public function updateMember(Request $request, Member $member): RedirectResponse
    {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin access is required.');

        $request->merge([
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
        ]);
        $emailRules = [
            $member->user_id === null ? 'nullable' : 'required',
            'email',
            'max:255',
            Rule::unique('members', 'email')->ignore($member->id)->where('company_id', app(CompanyContext::class)->id()),
            $member->user_id === null
                ? Rule::unique('users', 'email')
                : Rule::unique('users', 'email')->ignore($member->user_id),
        ];
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => $emailRules,
            'profession' => ['nullable', 'string', 'max:255'],
            'committed_share_quantity' => ['required', 'numeric', 'min:0.0001', 'max:9999999999999999'],
            'nid_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'signature_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nominees' => ['required', 'array', 'min:1'],
            'nominees.*.id' => ['nullable', 'integer', 'distinct'],
            'nominees.*.name' => ['required', 'string', 'max:255'],
            'nominees.*.relationship' => ['required', 'string', 'max:100'],
            'nominees.*.mobile' => ['required', 'string', 'max:30'],
            'nominees.*.nid_number' => ['required', 'string', 'max:50'],
            'nominees.*.percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
            'nominees.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nominees.*.nid_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $nominees = $data['nominees'];
        $percentageTotal = array_sum(array_map(
            static fn (array $nominee): int => (int) round((float) $nominee['percentage'] * 100),
            $nominees
        ));
        if ($percentageTotal !== 10000) {
            return back()
                ->withErrors(['nominees' => 'Nominee percentages must total exactly 100%.'])
                ->withInput();
        }

        $existingNominees = $member->nominees()->get()->keyBy('id');
        $nomineeErrors = [];
        foreach ($nominees as $index => $nomineeData) {
            $id = $nomineeData['id'] ?? null;
            if ($id !== null && !$existingNominees->has((int) $id)) {
                $nomineeErrors['nominees'] = 'One or more submitted nominees do not belong to this member.';
                continue;
            }

            if ($id === null && !$request->hasFile("nominees.$index.photo")) {
                $nomineeErrors["nominees.$index.photo"] = 'A photo is required for a new nominee.';
            }
            if ($id === null && !$request->hasFile("nominees.$index.nid_document")) {
                $nomineeErrors["nominees.$index.nid_document"] = 'An NID copy is required for a new nominee.';
            }
        }
        if ($nomineeErrors !== []) {
            return back()->withErrors($nomineeErrors)->withInput();
        }

        $memberUploadFields = [
            'nid_document' => 'nid_document_path',
            'profile_image' => 'profile_image_path',
            'signature_image' => 'signature_image_path',
        ];
        $memberData = array_diff_key($data, array_flip(array_merge(array_keys($memberUploadFields), ['nominees'])));
        $beforeSnapshot = $this->memberHistorySnapshot($member->load('nominees'));
        $newPaths = [];
        $oldPaths = [];
        $replacedDocuments = [];
        $replacedNomineeDocuments = [];
        $saved = false;

        try {
            DB::transaction(function () use ($member, $memberData, $memberUploadFields, $nominees, $existingNominees, $request, $beforeSnapshot, &$newPaths, &$oldPaths, &$replacedDocuments, &$replacedNomineeDocuments) {
                $memberDocumentUpdates = [];
                foreach ($memberUploadFields as $field => $column) {
                    if (!$request->hasFile($field)) {
                        continue;
                    }

                    $path = $request->file($field)->store('member-documents/' . $member->id, config('filesystems.member_documents_disk'));
                    if (!is_string($path)) {
                        throw new RuntimeException('Unable to store the uploaded member document.');
                    }

                    $newPaths[] = $path;
                    if (is_string($member->{$column})) {
                        $oldPaths[] = $member->{$column};
                    }
                    $memberDocumentUpdates[$column] = $path;
                    $replacedDocuments[] = str_replace('_path', '', $column);
                }
                $member->update($memberData + $memberDocumentUpdates);
                $linkedUser = $member->user;
                if ($linkedUser && $linkedUser->email !== $member->email) {
                    $linkedUser->email = $member->email;
                    $linkedUser->email_verified_at = null;
                    $linkedUser->save();
                }

                $retainedIds = [];
                foreach ($nominees as $index => $nomineeData) {
                    $nominee = isset($nomineeData['id'])
                        ? $existingNominees->get((int) $nomineeData['id'])
                        : $member->nominees()->make();
                    $nomineeDocumentUpdates = [];
                    $nomineeReplacements = [];

                    foreach (['photo' => 'photo_path', 'nid_document' => 'nid_document_path'] as $field => $column) {
                        if (!$request->hasFile("nominees.$index.$field")) {
                            continue;
                        }

                        $path = $request->file("nominees.$index.$field")->store('member-documents/' . $member->id . '/nominees', config('filesystems.member_documents_disk'));
                        if (!is_string($path)) {
                            throw new RuntimeException('Unable to store the uploaded nominee document.');
                        }

                        $newPaths[] = $path;
                        if (is_string($nominee->{$column})) {
                            $oldPaths[] = $nominee->{$column};
                        }
                        $nomineeDocumentUpdates[$column] = $path;
                        $nomineeReplacements[] = str_replace('_path', '', $column);
                    }

                    $nominee->fill([
                        'name' => $nomineeData['name'],
                        'relationship' => $nomineeData['relationship'],
                        'mobile' => $nomineeData['mobile'],
                        'nid_number' => $nomineeData['nid_number'],
                        'percentage' => number_format((float) $nomineeData['percentage'], 2, '.', ''),
                    ] + $nomineeDocumentUpdates);
                    $nominee->save();
                    $retainedIds[] = $nominee->id;
                    if ($nomineeReplacements !== []) {
                        $replacedNomineeDocuments[] = [
                            'nominee' => $nominee->name,
                            'documents' => $nomineeReplacements,
                        ];
                    }
                }

                foreach ($existingNominees as $existingNominee) {
                    if (in_array($existingNominee->id, $retainedIds, true)) {
                        continue;
                    }

                    $oldPaths[] = $existingNominee->photo_path;
                    $oldPaths[] = $existingNominee->nid_document_path;
                    $existingNominee->delete();
                }

                $afterSnapshot = $this->memberHistorySnapshot($member->load('nominees'));
                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'member.updated',
                    'entity_type' => Member::class,
                    'entity_id' => $member->id,
                    'details' => json_encode([
                        'summary' => 'Member profile, nominees, or KYC documents updated.',
                        'before' => $beforeSnapshot,
                        'after' => $afterSnapshot,
                        'replaced_documents' => $replacedDocuments,
                        'replaced_nominee_documents' => $replacedNomineeDocuments,
                    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'ip_address' => $request->ip(),
                ]);
            });
            $saved = true;
        } finally {
            if (!$saved && $newPaths !== []) {
                Storage::disk(config('filesystems.member_documents_disk'))->delete($newPaths);
            }
        }

        foreach (array_unique($oldPaths) as $path) {
            if (Storage::disk(config('filesystems.member_documents_disk'))->exists($path) && !Storage::disk(config('filesystems.member_documents_disk'))->delete($path)) {
                throw new RuntimeException('Unable to remove a replaced or deleted member document.');
            }
        }

        return redirect()->route('members.show', $member)->with('success', 'Member profile updated.');
    }

    private function memberHistorySnapshot(Member $member): array
    {
        $member->loadMissing('nominees');

        return [
            'profile' => [
                'member_code' => $member->member_code,
                'full_name' => $member->full_name,
                'father_name' => $member->father_name,
                'mother_name' => $member->mother_name,
                'date_of_birth' => $member->date_of_birth?->toDateString(),
                'mobile' => $member->mobile,
                'email' => $member->email,
                'profession' => $member->profession,
                'committed_share_quantity' => $member->committed_share_quantity,
                'status' => $member->status,
            ],
            'documents' => [
                'nid_uploaded' => is_string($member->nid_document_path),
                'profile_image_uploaded' => is_string($member->profile_image_path),
                'signature_uploaded' => is_string($member->signature_image_path),
            ],
            'nominees' => $member->nominees
                ->sortBy('id')
                ->values()
                ->map(fn (Nominee $nominee) => [
                    'name' => $nominee->name,
                    'relationship' => $nominee->relationship,
                    'mobile' => $nominee->mobile,
                    'nid_number' => $nominee->nid_number,
                    'percentage' => $nominee->percentage,
                    'photo_uploaded' => is_string($nominee->photo_path),
                    'nid_document_uploaded' => is_string($nominee->nid_document_path),
                ])
                ->all(),
        ];
    }

    private function flattenHistoryChanges(array $before, array $after, string $prefix = ''): array
    {
        $changes = [];
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));

        foreach ($keys as $key) {
            $hasBefore = array_key_exists($key, $before);
            $hasAfter = array_key_exists($key, $after);
            $oldValue = $before[$key] ?? null;
            $newValue = $after[$key] ?? null;
            $field = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            $oldIsAssociative = !$hasBefore || !is_array($oldValue) || $oldValue === [] || !array_is_list($oldValue);
            $newIsAssociative = !$hasAfter || !is_array($newValue) || $newValue === [] || !array_is_list($newValue);

            if ($oldIsAssociative && $newIsAssociative && (is_array($oldValue) || is_array($newValue))) {
                $changes += $this->flattenHistoryChanges(
                    is_array($oldValue) ? $oldValue : [],
                    is_array($newValue) ? $newValue : [],
                    $field
                );
                continue;
            }

            if (!$hasBefore || !$hasAfter || $oldValue !== $newValue) {
                $changes[$field] = [
                    'before' => $oldValue,
                    'after' => $newValue,
                ];
            }
        }

        return $changes;
    }

    public function downloadMemberDocument(Request $request, Member $member, string $document): StreamedResponse
    {
        $documentColumns = [
            'nid' => 'nid_document_path',
            'profile' => 'profile_image_path',
            'signature' => 'signature_image_path',
        ];
        abort_unless(array_key_exists($document, $documentColumns), 404);
        $this->authorizeMemberDocumentAccess($request, $member, $document);

        $path = $member->{$documentColumns[$document]};
        $disk = Storage::disk(config('filesystems.member_documents_disk'));
        abort_unless(is_string($path) && $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return $disk->download(
            $path,
            $member->member_code . '-' . $document . ($extension ? '.' . $extension : '')
        );
    }

    public function showMemberProfilePhoto(Request $request, Member $member): StreamedResponse
    {
        $this->authorizeMemberDocumentAccess($request, $member, 'profile');

        $path = $member->profile_image_path;
        $disk = Storage::disk(config('filesystems.member_documents_disk'));
        abort_unless(is_string($path) && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store'], 'inline');
    }

    public function showNomineePhoto(Request $request, Member $member, Nominee $nominee): StreamedResponse
    {
        $this->authorizeMemberDocumentAccess($request, $member, 'profile');
        abort_unless($nominee->member_id === $member->id, 404);

        $path = $nominee->photo_path;
        $disk = Storage::disk(config('filesystems.member_documents_disk'));
        abort_unless(is_string($path) && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    private function authorizeMemberDocumentAccess(Request $request, Member $member, string $document): void
    {
        if ($request->user()->role === 'Super Admin') {
            return;
        }

        abort_unless($request->user()->role === 'User', 403, 'Super Admin access is required.');
        abort_unless(
            $document === 'profile' && (int) $member->user_id === (int) $request->user()->id,
            404
        );
    }

    public function showCompanyLogo(Request $request, string $path): StreamedResponse
    {
        abort_unless(str_starts_with($path, 'company-logos/'), 404);

        $disk = Storage::disk(config('filesystems.company_logos_disk'));
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function downloadNomineeDocument(
        Request $request,
        Member $member,
        Nominee $nominee,
        string $document
    ): StreamedResponse {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin access is required.');
        abort_unless($nominee->member_id === $member->id, 404);

        $documentColumns = [
            'photo' => 'photo_path',
            'nid' => 'nid_document_path',
        ];
        abort_unless(array_key_exists($document, $documentColumns), 404);

        $path = $nominee->{$documentColumns[$document]};
        $disk = Storage::disk(config('filesystems.member_documents_disk'));
        abort_unless(is_string($path) && $disk->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return $disk->download(
            $path,
            $member->member_code . '-nominee-' . $nominee->id . '-' . $document . ($extension ? '.' . $extension : '')
        );
    }

    public function shares(): View
    {
        $currentNavRate = NavRate::query()->currentApproved()->first();

        return view('shares.index', [
            'members' => Member::where('status', 'active')->get(),
            'transactions' => ShareTransaction::with('member')->latest()->paginate(20),
            'currentNavRate' => $currentNavRate,
            'canViewNav' => app(ModulePermissions::class)->hasView(auth()->user(), 'nav'),
        ]);
    }

    public function shareRegister(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');
        $members = Member::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('full_name', 'like', '%' . $search . '%')
                    ->orWhere('member_code', 'like', '%' . $search . '%');
            }))
            ->orderBy('full_name')
            ->paginate(25)
            ->withQueryString();

        $purchaseHistory = ShareTransaction::query()
            ->with('member')
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->map(fn (ShareTransaction $transaction): array => [
                'date' => $transaction->approved_at ?? $transaction->reviewed_at ?? $transaction->created_at,
                'member' => $transaction->member->full_name,
                'member_code' => $transaction->member->member_code,
                'type' => 'Purchase',
                'quantity' => (float) $transaction->quantity,
                'reference' => $transaction->payment_reference,
                'status' => $transaction->status,
                'remarks' => $transaction->review_notes,
            ]);
        $transferHistory = ShareTransfer::query()
            ->with(['fromMember', 'toMember'])
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->map(fn (ShareTransfer $transfer): array => [
                'date' => $transfer->reviewed_at ?? $transfer->created_at,
                'member' => $transfer->fromMember->full_name . ' → ' . $transfer->toMember->full_name,
                'member_code' => $transfer->fromMember->member_code . ' → ' . $transfer->toMember->member_code,
                'type' => 'Transfer',
                'quantity' => (float) $transfer->quantity,
                'reference' => 'TR-' . $transfer->id,
                'status' => $transfer->status,
                'remarks' => $transfer->review_notes ?: $transfer->reason,
            ]);

        return view('modules.register', [
            'members' => $members,
            'holdings' => $this->shareHoldings($members->getCollection()),
            'history' => $purchaseHistory->concat($transferHistory)
                ->sortByDesc(fn (array $entry) => $entry['date']?->timestamp ?? 0)
                ->take(25)
                ->values(),
            'search' => $search,
            'memberCount' => Member::count(),
            'issuedShareQuantity' => (float) ShareTransaction::query()->where('status', 'approved')->sum('quantity'),
            'pendingTransferCount' => ShareTransfer::query()->where('status', 'pending')->count(),
        ]);
    }

    public function shareCertificate(Member $member): View
    {
        $holdings = $this->shareHoldings(collect([$member]))[$member->id];
        abort_unless($holdings['owned'] > 0, 404);
        $company = app(CompanyContext::class)->company();

        return view('shares.certificate', [
            'member' => $member,
            'shareQuantity' => $holdings['owned'],
            'companyName' => $company->name,
            'companyAddress' => $company->address,
            'currency' => $company->currency,
            'certificateReference' => 'SR-' . $member->member_code . '-' . now()->format('Ymd'),
        ]);
    }

    public function shareReceipt(ShareTransaction $shareTransaction): View
    {
        abort_unless($shareTransaction->status === 'approved', 404);
        $shareTransaction->load('member');
        $member = $shareTransaction->member;

        $approvedPurchases = ShareTransaction::query()
            ->where('member_id', $member->id)
            ->where('status', 'approved');
        $lastPaidTransaction = (clone $approvedPurchases)
            ->orderByRaw('COALESCE(approved_at, created_at) DESC')
            ->first();
        $purchasedShares = (float) (clone $approvedPurchases)->sum('quantity');
        $transferredIn = (float) ShareTransfer::query()
            ->where('to_member_id', $member->id)
            ->where('status', 'approved')
            ->sum('quantity');
        $transferredOut = (float) ShareTransfer::query()
            ->where('from_member_id', $member->id)
            ->where('status', 'approved')
            ->sum('quantity');

        $recentPurchases = ShareTransaction::query()
            ->where('member_id', $member->id)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (ShareTransaction $transaction): array => [
                'date' => $transaction->reviewed_at ?? $transaction->approved_at ?? $transaction->created_at,
                'type' => 'Share purchase',
                'details' => $transaction->quantity . ' shares · ' . $transaction->payment_reference,
                'amount' => (float) $transaction->gross_amount,
                'status' => $transaction->status,
            ]);
        $recentTransfers = ShareTransfer::query()
            ->with(['fromMember', 'toMember'])
            ->where(fn ($query) => $query->where('from_member_id', $member->id)->orWhere('to_member_id', $member->id))
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(function (ShareTransfer $transfer) use ($member): array {
                $isSender = (int) $transfer->from_member_id === (int) $member->id;

                return [
                    'date' => $transfer->reviewed_at ?? $transfer->created_at,
                    'type' => 'Share transfer',
                    'details' => ($isSender ? 'To ' . $transfer->toMember->full_name : 'From ' . $transfer->fromMember->full_name)
                        . ' · ' . $transfer->quantity . ' shares',
                    'amount' => null,
                    'status' => $transfer->status,
                ];
            });
        $recentHistory = $recentPurchases
            ->concat($recentTransfers)
            ->sortByDesc(fn (array $event) => $event['date']?->timestamp ?? 0)
            ->take(5)
            ->values();
        $company = app(CompanyContext::class)->company();

        return view('shares.receipt', [
            'transaction' => $shareTransaction,
            'member' => $member,
            'companyName' => $company->name,
            'companyAddress' => $company->address,
            'currency' => $company->currency,
            'lastPaidAmount' => $lastPaidTransaction?->gross_amount,
            'lastPaidDate' => $lastPaidTransaction?->approved_at ?? $lastPaidTransaction?->created_at,
            'lastNav' => $lastPaidTransaction?->nav_per_share ?? $shareTransaction->nav_per_share,
            'totalShareQuantity' => max(0, round($purchasedShares + $transferredIn - $transferredOut, 4)),
            'recentHistory' => $recentHistory,
            'qrUrl' => route('shares.receipt', $shareTransaction),
        ]);
    }

    public function shareTransfer(): View
    {
        $members = Member::query()
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get();
        $registeredMembers = Member::withoutGlobalScope('user_data')
            ->orderBy('full_name')
            ->get();
        $holdings = $this->shareHoldings($members);

        return view('shares.transfer', [
            'members' => $members,
            'registeredMembers' => $registeredMembers,
            'holdings' => $holdings,
            'transfers' => ShareTransfer::with(['fromMember', 'toMember', 'creator', 'reviewer'])
                ->latest()
                ->paginate(25),
            'canReviewTransfers' => $this->canReviewShareTransfers(auth()->user()),
        ]);
    }

    public function storeShareTransfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_member_id' => ['required', 'integer', Rule::exists('members', 'id')->where('company_id', app(CompanyContext::class)->id())],
            'to_member_id' => ['required', 'integer', 'different:from_member_id', Rule::exists('members', 'id')->where('company_id', app(CompanyContext::class)->id())],
            'quantity' => ['required', 'numeric', 'min:0.0001', 'max:9999999999999999'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $transfer = DB::transaction(function () use ($data, $request): ShareTransfer {
            $fromMember = Member::query()
                ->whereKey($data['from_member_id'])
                ->lockForUpdate()
                ->first();
            $toMember = Member::withoutGlobalScope('user_data')
                ->whereKey($data['to_member_id'])
                ->first();

            if (!$fromMember || $fromMember->status !== 'active') {
                throw ValidationException::withMessages([
                    'from_member_id' => 'The sending member must be active.',
                ]);
            }
            if (!$toMember || $toMember->status !== 'active') {
                throw ValidationException::withMessages([
                    'to_member_id' => 'The receiving member must be active.',
                ]);
            }

            $quantity = number_format((float) $data['quantity'], 4, '.', '');
            $available = $this->availableShareQuantity((int) $fromMember->id);
            if ((float) $quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => 'The transfer quantity exceeds the sender’s available shares (' .
                        number_format($available, 4) . ').',
                ]);
            }

            $transfer = ShareTransfer::create([
                'from_member_id' => $fromMember->id,
                'to_member_id' => $toMember->id,
                'quantity' => $quantity,
                'reason' => $data['reason'],
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'share.transfer.created',
                'entity_type' => ShareTransfer::class,
                'entity_id' => $transfer->id,
                'details' => json_encode([
                    'summary' => 'Share transfer request submitted.',
                    'after' => [
                        'from_member_id' => $fromMember->id,
                        'to_member_id' => $toMember->id,
                        'quantity' => $transfer->quantity,
                        'reason' => $transfer->reason,
                        'status' => $transfer->status,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);

            return $transfer;
        });

        return redirect()->route('shares.transfer')->with(
            'success',
            'Share transfer request submitted. Shares remain with the sender until approval.'
        );
    }

    public function approveShareTransfer(Request $request, ShareTransfer $shareTransfer): RedirectResponse
    {
        abort_unless($this->canReviewShareTransfers($request->user()), 403, 'Your role cannot approve share transfers.');
        if ($request->user()->role !== 'Super Admin' && (int) $shareTransfer->created_by === (int) $request->user()->id) {
            return back()->withErrors(['share_transfer' => 'You cannot approve a transfer you submitted.']);
        }

        DB::transaction(function () use ($request, $shareTransfer): void {
            $transfer = ShareTransfer::query()->lockForUpdate()->findOrFail($shareTransfer->id);
            if ($transfer->status !== 'pending') {
                throw ValidationException::withMessages([
                    'share_transfer' => 'Only pending share transfers can be approved.',
                ]);
            }

            $members = Member::query()
                ->whereIn('id', [$transfer->from_member_id, $transfer->to_member_id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            if (
                $members->get($transfer->from_member_id)?->status !== 'active'
                || $members->get($transfer->to_member_id)?->status !== 'active'
            ) {
                throw ValidationException::withMessages([
                    'share_transfer' => 'Both members must remain active to approve this transfer.',
                ]);
            }

            $available = $this->availableShareQuantity((int) $transfer->from_member_id, (int) $transfer->id);
            if ((float) $transfer->quantity > $available) {
                throw ValidationException::withMessages([
                    'share_transfer' => 'The sender no longer has enough available shares to approve this transfer.',
                ]);
            }

            $transfer->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => 'Approved.',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'share.transfer.approved',
                'entity_type' => ShareTransfer::class,
                'entity_id' => $transfer->id,
                'details' => json_encode([
                    'summary' => 'Share transfer approved and ownership updated.',
                    'after' => [
                        'status' => $transfer->status,
                        'from_member_id' => $transfer->from_member_id,
                        'to_member_id' => $transfer->to_member_id,
                        'quantity' => $transfer->quantity,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('shares.transfer')->with('success', 'Share transfer approved and ownership updated.');
    }

    public function rejectShareTransfer(Request $request, ShareTransfer $shareTransfer): RedirectResponse
    {
        abort_unless($this->canReviewShareTransfers($request->user()), 403, 'Your role cannot reject share transfers.');
        if ($request->user()->role !== 'Super Admin' && (int) $shareTransfer->created_by === (int) $request->user()->id) {
            return back()->withErrors(['share_transfer' => 'You cannot reject a transfer you submitted.']);
        }
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $shareTransfer, $data): void {
            $transfer = ShareTransfer::query()->lockForUpdate()->findOrFail($shareTransfer->id);
            if ($transfer->status !== 'pending') {
                throw ValidationException::withMessages([
                    'share_transfer' => 'Only pending share transfers can be rejected.',
                ]);
            }
            $transfer->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $data['reason'],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'share.transfer.rejected',
                'entity_type' => ShareTransfer::class,
                'entity_id' => $transfer->id,
                'details' => json_encode([
                    'summary' => 'Share transfer rejected.',
                    'after' => ['status' => $transfer->status, 'reason' => $transfer->review_notes],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('shares.transfer')->with('success', 'Share transfer rejected.');
    }

    private function canReviewShareTransfers(?User $user): bool
    {
        return $user !== null && (
            $user->role === 'Super Admin'
            || app(ModulePermissions::class)->canPost($user, 'shares.transfer')
            || app(ModulePermissions::class)->canPost($user, 'approvals')
        );
    }

    private function shareHoldings(Collection $members): array
    {
        $companyId = app(CompanyContext::class)->id();
        $purchases = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->selectRaw('member_id, COALESCE(SUM(quantity), 0) as share_quantity')
            ->groupBy('member_id')
            ->get()
            ->keyBy('member_id');
        $approvedIncoming = DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->selectRaw('to_member_id as member_id, COALESCE(SUM(quantity), 0) as share_quantity')
            ->groupBy('to_member_id')
            ->get()
            ->keyBy('member_id');
        $approvedOutgoing = DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->selectRaw('from_member_id as member_id, COALESCE(SUM(quantity), 0) as share_quantity')
            ->groupBy('from_member_id')
            ->get()
            ->keyBy('member_id');
        $pendingOutgoing = DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->selectRaw('from_member_id as member_id, COALESCE(SUM(quantity), 0) as share_quantity')
            ->groupBy('from_member_id')
            ->get()
            ->keyBy('member_id');

        $holdings = [];
        foreach ($members as $member) {
            $memberId = $member->id;
            $owned = (float) ($purchases->get($memberId)->share_quantity ?? 0)
                + (float) ($approvedIncoming->get($memberId)->share_quantity ?? 0)
                - (float) ($approvedOutgoing->get($memberId)->share_quantity ?? 0);
            $reserved = (float) ($pendingOutgoing->get($memberId)->share_quantity ?? 0);
            $holdings[$memberId] = [
                'owned' => max(0, round($owned, 4)),
                'reserved' => round($reserved, 4),
                'available' => max(0, round($owned - $reserved, 4)),
            ];
        }

        return $holdings;
    }

    private function availableShareQuantity(int $memberId, ?int $excludePendingTransferId = null): float
    {
        $companyId = app(CompanyContext::class)->id();
        $purchased = (float) DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('member_id', $memberId)
            ->where('status', 'approved')
            ->sum('quantity');
        $received = (float) DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('to_member_id', $memberId)
            ->where('status', 'approved')
            ->sum('quantity');
        $sent = (float) DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('from_member_id', $memberId)
            ->where('status', 'approved')
            ->sum('quantity');
        $reservedQuery = DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('from_member_id', $memberId)
            ->where('status', 'pending');
        if ($excludePendingTransferId !== null) {
            $reservedQuery->where('id', '!=', $excludePendingTransferId);
        }
        $reserved = (float) $reservedQuery->sum('quantity');

        return max(0, round($purchased + $received - $sent - $reserved, 4));
    }

    public function storeShare(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->where('company_id', app(CompanyContext::class)->id())],
            'gross_amount' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'nav_rate_id' => ['required', 'integer', Rule::exists('nav_rates', 'id')->where('company_id', app(CompanyContext::class)->id())],
            'payment_method' => ['required', 'string', 'max:100'],
            'payment_reference' => ['required', 'string', 'max:255', Rule::unique('share_transactions', 'payment_reference')->where('company_id', app(CompanyContext::class)->id())],
        ]);

        $navRate = NavRate::query()->currentApproved()->first();
        if (!$navRate || (int) $data['nav_rate_id'] !== $navRate->id) {
            throw ValidationException::withMessages([
                'nav_rate_id' => 'The approved NAV has changed or is not configured. Refresh the page and try again.',
            ]);
        }
        $grossAmount = number_format((float) $data['gross_amount'], 4, '.', '');
        $nav = number_format((float) $navRate->nav_per_share, 4, '.', '');
        $quantityValue = round((float) $grossAmount / (float) $nav, 4);
        if ($quantityValue < 0.0001) {
            throw ValidationException::withMessages([
                'gross_amount' => 'The amount must buy at least 0.0001 share at the selected NAV.',
            ]);
        }
        $quantity = number_format($quantityValue, 4, '.', '');

        $transaction = ShareTransaction::create([
            'member_id' => $data['member_id'],
            'quantity' => $quantity,
            'nav_per_share' => $nav,
            'nav_rate_id' => $navRate->id,
            'gross_amount' => $grossAmount,
            'payment_method' => $data['payment_method'],
            'payment_reference' => $data['payment_reference'],
            'status' => 'pending',
            'created_by' => $request->user()->id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'share.request.created',
            'entity_type' => ShareTransaction::class,
            'entity_id' => $transaction->id,
            'details' => json_encode([
                'summary' => 'Share purchase request submitted for ' . $transaction->member->full_name . '.',
                'after' => [
                    'member_code' => $transaction->member->member_code,
                    'quantity' => $transaction->quantity,
                    'nav_per_share' => $transaction->nav_per_share,
                    'gross_amount' => $transaction->gross_amount,
                    'payment_method' => $transaction->payment_method,
                    'payment_reference' => $transaction->payment_reference,
                    'status' => $transaction->status,
                ],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('shares')->with('success', 'Share purchase request submitted. Ownership will change only after approval.');
    }

    public function approveShare(Request $request, ShareTransaction $transaction): RedirectResponse
    {
        $permissions = app(ModulePermissions::class);
        $canApprove = $permissions->canPost($request->user(), 'approvals')
            || $permissions->canPost($request->user(), 'shares.purchases')
            || $request->user()->role === 'Super Admin';
        if (!$canApprove) {
            return back()->withErrors(['share' => 'Your role is not authorized to approve share purchases.']);
        }

        if ($transaction->status !== 'pending') {
            return back()->withErrors(['share' => 'Only pending share transactions can be approved.']);
        }
        if ($request->user()->role !== 'Super Admin'
            && in_array($request->user()->id, [$transaction->created_by, $transaction->updated_by], true)) {
            return back()->withErrors(['share' => 'Maker-checker separation prevents the creator from approving this transaction.']);
        }

        DB::transaction(function () use ($request, $transaction) {
            $companyId = app(CompanyContext::class)->id();
            $bankAccount = DB::table('accounts')->where('company_id', $companyId)->where('code', '1010')->value('id');
            $capitalAccount = DB::table('accounts')->where('company_id', $companyId)->where('code', '3000')->value('id');

            $entry = JournalEntry::create([
                'voucher_number' => 'SP-' . now()->format('Ymd') . '-' . str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT),
                'voucher_type' => 'Share Purchase Voucher',
                'transaction_date' => now()->toDateString(),
                'description' => 'Approved share purchase for ' . $transaction->member->full_name,
                'status' => 'posted',
                'source_type' => ShareTransaction::class,
                'source_id' => $transaction->id,
                'created_by' => $request->user()->id,
                'approved_by' => $request->user()->id,
                'posted_at' => now(),
            ]);

            $entry->lines()->createMany([
                ['account_id' => $bankAccount, 'debit' => $transaction->gross_amount, 'credit' => 0, 'description' => 'Share purchase receipt'],
                ['account_id' => $capitalAccount, 'debit' => 0, 'credit' => $transaction->gross_amount, 'description' => 'Members share capital'],
            ]);

            $debit = $entry->lines()->sum('debit');
            $credit = $entry->lines()->sum('credit');
            if (number_format((float) $debit, 4, '.', '') !== number_format((float) $credit, 4, '.', '')) {
                throw new \RuntimeException('Journal entry does not balance.');
            }

            $before = ['status' => $transaction->status];
            $transaction->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $request->user()->role === 'Super Admin'
                    ? 'Super Admin decision.'
                    : null,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'share.request.approved',
                'entity_type' => ShareTransaction::class,
                'entity_id' => $transaction->id,
                'details' => json_encode([
                    'summary' => 'Share purchase approved and posted.',
                    'before' => $before,
                    'after' => [
                        'status' => $transaction->status,
                        'voucher_number' => $entry->voucher_number,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('approvals')->with('success', 'Share purchase approved and posted.');
    }

    public function updateShareRequest(Request $request, ShareTransaction $transaction): RedirectResponse
    {
        $permissions = app(ModulePermissions::class);
        abort_unless(
            $request->user()->role === 'Super Admin'
            || $permissions->canPost($request->user(), 'approvals')
            || $permissions->canPost($request->user(), 'shares.purchases'),
            403,
            'Share approval permission is required.'
        );

        if ($transaction->status !== 'pending') {
            return back()->withErrors(['share' => 'Only pending share requests can be edited.']);
        }

        $data = $request->validate([
            'gross_amount' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'payment_method' => ['required', 'in:Bank,Cash'],
            'payment_reference' => ['required', 'string', 'max:255', Rule::unique('share_transactions', 'payment_reference')->ignore($transaction->id)->where('company_id', app(CompanyContext::class)->id())],
        ]);

        $before = $transaction->only(['quantity', 'nav_per_share', 'gross_amount', 'payment_method', 'payment_reference']);
        $grossAmount = number_format((float) $data['gross_amount'], 4, '.', '');
        $nav = number_format((float) $transaction->nav_per_share, 4, '.', '');
        $quantityValue = round((float) $grossAmount / (float) $nav, 4);
        if ($quantityValue < 0.0001) {
            throw ValidationException::withMessages([
                'gross_amount' => 'The amount must buy at least 0.0001 share at the selected NAV.',
            ]);
        }
        $quantity = number_format($quantityValue, 4, '.', '');

        $transaction->update([
            'quantity' => $quantity,
            'nav_per_share' => $nav,
            'gross_amount' => $grossAmount,
            'payment_method' => $data['payment_method'],
            'payment_reference' => $data['payment_reference'],
            'updated_by' => $request->user()->id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'share.request.edited',
            'entity_type' => ShareTransaction::class,
            'entity_id' => $transaction->id,
            'details' => json_encode([
                'summary' => 'Pending share purchase request edited.',
                'before' => $before,
                'after' => $transaction->only(['quantity', 'nav_per_share', 'gross_amount', 'payment_method', 'payment_reference']),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('approvals')->with('success', 'Pending share request updated and recorded in the audit trail.');
    }

    public function rejectShareRequest(Request $request, ShareTransaction $transaction): RedirectResponse
    {
        $permissions = app(ModulePermissions::class);
        abort_unless(
            $request->user()->role === 'Super Admin'
            || $permissions->canPost($request->user(), 'approvals')
            || $permissions->canPost($request->user(), 'shares.purchases'),
            403,
            'Share approval permission is required.'
        );

        if ($transaction->status !== 'pending') {
            return back()->withErrors(['share' => 'Only pending share requests can be rejected.']);
        }
        if ($request->user()->role !== 'Super Admin'
            && in_array($request->user()->id, [$transaction->created_by, $transaction->updated_by], true)) {
            return back()->withErrors(['share' => 'Maker-checker separation prevents the creator or editor from deciding this request.']);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $transaction, $data) {
            $before = ['status' => $transaction->status];
            $transaction->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $data['reason'],
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'share.request.rejected',
                'entity_type' => ShareTransaction::class,
                'entity_id' => $transaction->id,
                'details' => json_encode([
                    'summary' => 'Share purchase request rejected.',
                    'before' => $before,
                    'after' => [
                        'status' => $transaction->status,
                        'reason' => $data['reason'],
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('approvals')->with('success', 'Share request rejected and recorded in the audit trail.');
    }

    public function approveMemberApplication(Request $request, Member $member): RedirectResponse
    {
        $permissions = app(ModulePermissions::class);
        abort_unless(
            $request->user()->role === 'Super Admin'
            || $permissions->canPost($request->user(), 'approvals')
            || $permissions->canPost($request->user(), 'membership.applications'),
            403,
            'Membership approval permission is required.'
        );

        if ($member->status !== 'pending') {
            return back()->withErrors(['member' => 'Only pending membership applications can be approved.']);
        }

        DB::transaction(function () use ($request, $member) {
            $before = ['status' => $member->status];
            $member->update([
                'status' => 'active',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => 'Super Admin decision.',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'member.application.approved',
                'entity_type' => Member::class,
                'entity_id' => $member->id,
                'details' => json_encode([
                    'summary' => 'Member application approved.',
                    'before' => $before,
                    'after' => [
                        'status' => $member->status,
                        'reviewed_by' => $request->user()->name,
                        'reviewed_at' => $member->reviewed_at?->toDateTimeString(),
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('approvals')->with('success', 'Membership application approved.');
    }

    public function rejectMemberApplication(Request $request, Member $member): RedirectResponse
    {
        $permissions = app(ModulePermissions::class);
        abort_unless(
            $request->user()->role === 'Super Admin'
            || $permissions->canPost($request->user(), 'approvals')
            || $permissions->canPost($request->user(), 'membership.applications'),
            403,
            'Membership approval permission is required.'
        );

        if ($member->status !== 'pending') {
            return back()->withErrors(['member' => 'Only pending membership applications can be rejected.']);
        }

        DB::transaction(function () use ($request, $member) {
            $before = ['status' => $member->status];
            $member->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => 'Super Admin decision.',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'member.application.rejected',
                'entity_type' => Member::class,
                'entity_id' => $member->id,
                'details' => json_encode([
                    'summary' => 'Member application rejected.',
                    'before' => $before,
                    'after' => [
                        'status' => $member->status,
                        'reviewed_by' => $request->user()->name,
                        'reviewed_at' => $member->reviewed_at?->toDateTimeString(),
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('approvals')->with('success', 'Membership application rejected.');
    }
}
