<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BankController extends Controller
{
    public function index(Request $request): View
    {
        $companyId = (int) app(CompanyContext::class)->id();
        $bankAccounts = BankAccount::query()
            ->with(['ledgerAccount', 'creator'])
            ->orderBy('bank_name')
            ->orderBy('account_name')
            ->get();
        $registeredLedgerIds = $bankAccounts->pluck('ledger_account_id')->all();
        $cashBookAccounts = DB::table('accounts')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('type', 'asset')
            ->where(function ($query) use ($registeredLedgerIds): void {
                $query->whereRaw('LOWER(name) LIKE ?', ['%cash%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%bank%']);
                if ($registeredLedgerIds !== []) {
                    $query->orWhereIn('id', $registeredLedgerIds);
                }
            })
            ->orderBy('code')
            ->get();
        $filters = $request->validate([
            'account_id' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        $allowedAccountIds = $cashBookAccounts->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $selectedAccountId = isset($filters['account_id']) ? (int) $filters['account_id'] : null;
        if ($selectedAccountId !== null && !in_array($selectedAccountId, $allowedAccountIds, true)) {
            throw ValidationException::withMessages([
                'account_id' => 'Select an active cash or bank ledger account.',
            ]);
        }
        $accountIds = $selectedAccountId === null ? $allowedAccountIds : [$selectedAccountId];
        $openingBalance = $accountIds === [] ? 0.0 : $this->bookBalance($companyId, $accountIds, $from, true);
        $cashBookEntries = $accountIds === []
            ? collect()
            : DB::table('journal_entry_lines as lines')
                ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
                ->join('accounts', 'accounts.id', '=', 'lines.account_id')
                ->where('lines.company_id', $companyId)
                ->where('entries.company_id', $companyId)
                ->where('accounts.company_id', $companyId)
                ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
                ->where('entries.status', 'posted')
                ->whereIn('lines.account_id', $accountIds)
                ->whereDate('entries.transaction_date', '>=', $from)
                ->whereDate('entries.transaction_date', '<=', $to)
                ->orderBy('entries.transaction_date')
                ->orderBy('entries.id')
                ->orderBy('lines.id')
                ->get([
                    'lines.id',
                    'lines.account_id',
                    'entries.transaction_date',
                    'entries.voucher_number',
                    'entries.description as voucher_description',
                    'lines.description as line_description',
                    'lines.debit',
                    'lines.credit',
                    'accounts.code as account_code',
                    'accounts.name as account_name',
                ]);
        $runningBalance = $openingBalance;
        foreach ($cashBookEntries as $entry) {
            $runningBalance += (float) $entry->debit - (float) $entry->credit;
            $entry->running_balance = $runningBalance;
        }

        return view('bank.index', [
            'bankAccounts' => $bankAccounts,
            'eligibleLedgerAccounts' => DB::table('accounts')
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->where('type', 'asset')
                ->whereNotIn('id', $registeredLedgerIds ?: [0])
                ->orderBy('code')
                ->get(),
            'cashBookAccounts' => $cashBookAccounts,
            'cashBookEntries' => $cashBookEntries,
            'openingBalance' => $openingBalance,
            'closingBalance' => $runningBalance,
            'from' => $from,
            'to' => $to,
            'selectedAccountId' => $selectedAccountId,
            'reconciliations' => BankReconciliation::query()
                ->with(['bankAccount.ledgerAccount', 'preparer', 'reviewer'])
                ->latest('statement_date')
                ->paginate(15)
                ->withQueryString(),
            'canManageBankAccounts' => $request->user()->role === 'Super Admin',
            'canReviewReconciliations' => $request->user()->role === 'Super Admin',
            'currency' => app(CompanyContext::class)->company()?->currency ?? 'BDT',
        ]);
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $companyId = app(CompanyContext::class)->id();
        $data = $request->validate([
            'ledger_account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('company_id', $companyId)
                    ->where('type', 'asset')
                    ->where('is_active', true)),
                Rule::unique('bank_accounts', 'ledger_account_id')->where('company_id', $companyId),
            ],
            'bank_name' => ['required', 'string', 'max:255'],
            'account_name' => ['required', 'string', 'max:255'],
            'branch' => ['nullable', 'string', 'max:255'],
            'account_last4' => ['required', 'regex:/^\d{4}$/'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $bankAccount = BankAccount::create($data + ['created_by' => $request->user()->id]);
            $this->audit($request, 'bank_account.created', BankAccount::class, $bankAccount->id, [
                'summary' => 'Bank account registered.',
                'after' => $bankAccount->only(['bank_name', 'account_name', 'branch', 'account_last4', 'ledger_account_id']),
            ]);
        });

        return redirect()->route('modules.show', 'bank')->with('success', 'Bank account registered.');
    }

    public function storeReconciliation(Request $request): RedirectResponse
    {
        $companyId = app(CompanyContext::class)->id();
        $data = $request->validate([
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')->where(fn ($query) => $query
                    ->where('company_id', $companyId)
                    ->where('is_active', true)),
                Rule::unique('bank_reconciliations', 'statement_date')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->where('bank_account_id', $request->input('bank_account_id'))),
            ],
            'statement_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'statement_balance' => ['required', 'numeric', 'decimal:0,4', 'min:-900000000000', 'max:900000000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $bankAccount = BankAccount::query()->findOrFail($data['bank_account_id']);
        $bookBalance = $this->bookBalance(
            (int) $companyId,
            [(int) $bankAccount->ledger_account_id],
            $data['statement_date'],
        );
        $difference = round((float) $data['statement_balance'] - $bookBalance, 4);
        if (abs($difference) >= 0.00005 && trim((string) ($data['notes'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'notes' => 'Explain the statement-to-ledger difference before submitting this reconciliation.',
            ]);
        }

        DB::transaction(function () use ($data, $request, $bankAccount, $bookBalance, $difference): void {
            $reconciliation = BankReconciliation::create([
                'bank_account_id' => $bankAccount->id,
                'statement_date' => $data['statement_date'],
                'statement_balance' => $data['statement_balance'],
                'book_balance' => number_format($bookBalance, 4, '.', ''),
                'difference' => number_format($difference, 4, '.', ''),
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'prepared_by' => $request->user()->id,
            ]);
            $this->audit($request, 'bank_reconciliation.created', BankReconciliation::class, $reconciliation->id, [
                'summary' => 'Bank reconciliation submitted for Super Admin approval.',
                'after' => $reconciliation->only(['bank_account_id', 'statement_date', 'statement_balance', 'book_balance', 'difference', 'status']),
            ]);
        });

        return redirect()->route('modules.show', [
            'module' => 'bank',
            'tab' => 'reconciliation',
        ])->with('success', 'Reconciliation submitted for Super Admin approval.');
    }

    public function reviewReconciliation(Request $request, BankReconciliation $reconciliation): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($data, $request, $reconciliation): void {
            $record = BankReconciliation::query()->lockForUpdate()->findOrFail($reconciliation->id);
            if ($record->status !== 'pending') {
                throw ValidationException::withMessages([
                    'reconciliation' => 'Only pending bank reconciliations can be reviewed.',
                ]);
            }
            $record->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
            ]);
            $this->audit($request, 'bank_reconciliation.' . $data['decision'], BankReconciliation::class, $record->id, [
                'summary' => 'Bank reconciliation ' . $data['decision'] . '.',
                'after' => [
                    'status' => $record->status,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => $record->reviewed_at?->toDateTimeString(),
                    'difference' => $record->difference,
                ],
            ]);
        });

        return redirect()->route('modules.show', [
            'module' => 'bank',
            'tab' => 'reconciliation',
        ])->with('success', 'Bank reconciliation ' . $data['decision'] . '.');
    }

    private function bookBalance(int $companyId, array $accountIds, string $throughDate, bool $beforeDate = false): float
    {
        $query = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when(
                auth()->user()?->role !== 'Super Admin',
                fn ($query) => $query->where('entries.created_by', auth()->id())
            )
            ->where('entries.status', 'posted')
            ->whereIn('lines.account_id', $accountIds);
        if ($beforeDate) {
            $query->whereDate('entries.transaction_date', '<', $throughDate);
        } else {
            $query->whereDate('entries.transaction_date', '<=', $throughDate);
        }

        return (float) $query->selectRaw('COALESCE(SUM(lines.debit - lines.credit), 0) as balance')->value('balance');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin approval is required for this bank operation.');
    }

    private function audit(Request $request, string $action, string $entityType, int $entityId, array $details): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
        ]);
    }
}
