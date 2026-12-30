<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JournalEntry;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function accounts(Request $request): View
    {
        return view('accounting.accounts', [
            'accounts' => DB::table('accounts')
                ->where('company_id', app(CompanyContext::class)->id())
                ->orderBy('code')
                ->get(),
            'canManageAccounts' => $request->user()->role === 'Super Admin',
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $this->authorizeAccountManagement($request);
        $companyId = app(CompanyContext::class)->id();
        $request->merge(['code' => trim((string) $request->input('code'))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('accounts', 'code')->where('company_id', $companyId)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'sub_type' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $request, $companyId): void {
            $accountId = DB::table('accounts')->insertGetId([
                'company_id' => $companyId,
                'code' => trim($data['code']),
                'name' => trim($data['name']),
                'type' => $data['type'],
                'sub_type' => isset($data['sub_type']) ? trim($data['sub_type']) ?: null : null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit($request, 'account.created', 'Account', $accountId, [
                'summary' => 'Chart of accounts record created.',
                'after' => $data,
            ]);
        });

        return redirect()->route('modules.show', 'accounts')->with('success', 'Account created.');
    }

    public function updateAccount(Request $request, int $accountId): RedirectResponse
    {
        $this->authorizeAccountManagement($request);
        $companyId = app(CompanyContext::class)->id();
        $request->merge(['code' => trim((string) $request->input('code'))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('accounts', 'code')->where('company_id', $companyId)->ignore($accountId)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['asset', 'liability', 'equity', 'income', 'expense'])],
            'sub_type' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($accountId, $data, $request, $companyId): void {
            $account = DB::table('accounts')->where('company_id', $companyId)->where('id', $accountId)->lockForUpdate()->first();
            abort_unless($account, 404);
            $before = [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'sub_type' => $account->sub_type ?? null,
            ];
            $after = [
                'code' => trim($data['code']),
                'name' => trim($data['name']),
                'type' => $data['type'],
                'sub_type' => isset($data['sub_type']) ? trim($data['sub_type']) ?: null : null,
            ];

            DB::table('accounts')->where('company_id', $companyId)->where('id', $accountId)->update([
                ...$after,
                'updated_at' => now(),
            ]);
            $this->audit($request, 'account.updated', 'Account', $accountId, [
                'summary' => 'Chart of accounts record updated.',
                'before' => $before,
                'after' => $after,
            ]);
        });

        return redirect()->route('modules.show', 'accounts')->with('success', 'Account updated.');
    }

    public function toggleAccount(Request $request, int $accountId): RedirectResponse
    {
        $this->authorizeAccountManagement($request);
        $companyId = app(CompanyContext::class)->id();

        DB::transaction(function () use ($accountId, $request, $companyId): void {
            $account = DB::table('accounts')->where('company_id', $companyId)->where('id', $accountId)->lockForUpdate()->first();
            abort_unless($account, 404);
            $active = !(bool) $account->is_active;

            DB::table('accounts')->where('company_id', $companyId)->where('id', $accountId)->update([
                'is_active' => $active,
                'updated_at' => now(),
            ]);
            $this->audit($request, 'account.activation_changed', 'Account', $accountId, [
                'summary' => 'Chart of accounts activation changed.',
                'before' => ['is_active' => (bool) $account->is_active],
                'after' => ['is_active' => $active],
            ]);
        });

        return redirect()->route('modules.show', 'accounts')->with('success', 'Account status updated.');
    }

    public function vouchers(Request $request): View
    {
        return view('accounting.vouchers', [
            'accounts' => DB::table('accounts')
                ->where('company_id', app(CompanyContext::class)->id())
                ->where('is_active', true)
                ->orderBy('code')
                ->get(),
            'entries' => JournalEntry::with(['lines.account', 'creator', 'poster'])
                ->latest('transaction_date')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'canPostVouchers' => $this->canPostVouchers($request->user()),
            'bankAccountLedgerIds' => DB::table('bank_accounts')
                ->where('company_id', app(CompanyContext::class)->id())
                ->pluck('ledger_account_id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        ]);
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $this->authorizeVoucherPosting($request);
        $companyId = app(CompanyContext::class)->id();
        $data = $request->validate([
            'voucher_type' => ['required', Rule::in(['receipt', 'payment', 'journal'])],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2', 'max:20'],
            'lines.*.account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('company_id', $companyId)],
            'lines.*.debit' => ['required', 'numeric', 'min:0', 'max:900000000000', 'regex:/^\d+(?:\.\d{1,4})?$/'],
            'lines.*.credit' => ['required', 'numeric', 'min:0', 'max:900000000000', 'regex:/^\d+(?:\.\d{1,4})?$/'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
        ]);

        $accountIds = array_unique(array_map(
            static fn (array $line): int => (int) $line['account_id'],
            $data['lines']
        ));
        $activeAccounts = DB::table('accounts')
            ->where('company_id', $companyId)
            ->whereIn('id', $accountIds)
            ->where('is_active', true)
            ->count();
        if ($activeAccounts !== count($accountIds)) {
            throw ValidationException::withMessages([
                'lines' => 'Every voucher line must use an active account.',
            ]);
        }

        $debitUnits = 0;
        $creditUnits = 0;
        foreach ($data['lines'] as $index => $line) {
            $lineDebit = $this->amountUnits($line['debit']);
            $lineCredit = $this->amountUnits($line['credit']);
            if (($lineDebit > 0) === ($lineCredit > 0)) {
                throw ValidationException::withMessages([
                    "lines.{$index}.debit" => 'Enter an amount on exactly one side of each voucher line.',
                ]);
            }
            $debitUnits += $lineDebit;
            $creditUnits += $lineCredit;
        }
        if ($debitUnits === 0 || $debitUnits !== $creditUnits) {
            throw ValidationException::withMessages([
                'lines' => 'Total debits must equal total credits and be greater than zero.',
            ]);
        }

        DB::transaction(function () use ($data, $request, $debitUnits, $creditUnits): void {
            $entry = JournalEntry::create([
                'voucher_number' => 'TMP-' . Str::uuid(),
                'voucher_type' => $data['voucher_type'],
                'transaction_date' => $data['transaction_date'],
                'description' => trim($data['description']),
                'status' => 'draft',
                'created_by' => $request->user()->id,
            ]);
            $entry->update([
                'voucher_number' => 'JV-' . Carbon::parse($data['transaction_date'])->format('Ymd') . '-' .
                    str_pad((string) $entry->id, 6, '0', STR_PAD_LEFT),
            ]);

            foreach ($data['lines'] as $line) {
                $entry->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => $this->amountString($this->amountUnits($line['debit'])),
                    'credit' => $this->amountString($this->amountUnits($line['credit'])),
                    'description' => isset($line['description']) && trim($line['description']) !== ''
                        ? trim($line['description'])
                        : null,
                ]);
            }

            $this->audit($request, 'voucher.created', JournalEntry::class, $entry->id, [
                'summary' => 'Balanced accounting voucher created as a draft.',
                'after' => [
                    'voucher_number' => $entry->voucher_number,
                    'voucher_type' => $entry->voucher_type,
                    'transaction_date' => $entry->transaction_date->toDateString(),
                    'description' => $entry->description,
                    'debit_total' => $this->amountString($debitUnits),
                    'credit_total' => $this->amountString($creditUnits),
                ],
            ]);
        });

        return redirect()->route('modules.show', 'vouchers')->with('success', 'Voucher saved as a draft.');
    }

    public function postVoucher(Request $request, JournalEntry $entry): RedirectResponse
    {
        $this->authorizeVoucherPosting($request);

        DB::transaction(function () use ($entry, $request): void {
            $entry = JournalEntry::query()->lockForUpdate()->findOrFail($entry->id);
            abort_unless($entry->status === 'draft', 409, 'Only draft vouchers can be posted.');
            $lines = $entry->lines()->with('account')->get();
            abort_unless($lines->count() >= 2, 422, 'A voucher must contain at least two lines.');
            $bankAccountLedgerIds = DB::table('bank_accounts')
                ->where('company_id', app(CompanyContext::class)->id())
                ->pluck('ledger_account_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $usesRegisteredBankAccount = $lines->contains(
                fn ($line): bool => in_array((int) $line->account_id, $bankAccountLedgerIds, true)
            );
            abort_unless(
                !$usesRegisteredBankAccount || $request->user()->role === 'Super Admin',
                403,
                'Only a Super Admin can post vouchers affecting registered bank accounts.'
            );

            $debitUnits = 0;
            $creditUnits = 0;
            foreach ($lines as $line) {
                abort_unless($line->account && $line->account->is_active, 422, 'All voucher accounts must be active before posting.');
                $lineDebit = $this->amountUnits($line->debit);
                $lineCredit = $this->amountUnits($line->credit);
                abort_unless($lineDebit >= 0 && $lineCredit >= 0, 422, 'Voucher amounts cannot be negative.');
                abort_unless(($lineDebit > 0) !== ($lineCredit > 0), 422, 'Voucher lines must have exactly one non-zero side.');
                $debitUnits += $lineDebit;
                $creditUnits += $lineCredit;
            }
            abort_unless($debitUnits > 0 && $debitUnits === $creditUnits, 422, 'Voucher debits and credits must balance.');

            $entry->update([
                'status' => 'posted',
                'approved_by' => $request->user()->id,
                'posted_at' => now(),
            ]);
            $this->audit($request, 'voucher.posted', JournalEntry::class, $entry->id, [
                'summary' => 'Accounting voucher posted to the general ledger.',
                'after' => [
                    'voucher_number' => $entry->voucher_number,
                    'status' => 'posted',
                    'posted_by' => $request->user()->id,
                ],
            ]);
        });

        return redirect()->route('modules.show', 'vouchers')->with('success', 'Voucher posted to the general ledger.');
    }

    public function statements(Request $request): View
    {
        $companyId = app(CompanyContext::class)->id();
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $to = $filters['to'] ?? now()->toDateString();
        $from = $filters['from'] ?? Carbon::parse($to)->startOfYear()->toDateString();

        $postedBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '<=', $to)
            ->select('lines.account_id')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('lines.account_id')
            ->get()
            ->keyBy('account_id');

        $periodBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '>=', $from)
            ->whereDate('entries.transaction_date', '<=', $to)
            ->select('lines.account_id')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('lines.account_id')
            ->get()
            ->keyBy('account_id');

        $accounts = DB::table('accounts')->where('company_id', $companyId)->orderBy('code')->get();
        $trialBalanceRows = $accounts->map(function (object $account) use ($postedBalances): object {
            $balance = $postedBalances->get($account->id);
            $net = (float) ($balance->debit_total ?? 0) - (float) ($balance->credit_total ?? 0);
            $account->debit_balance = max($net, 0);
            $account->credit_balance = max(-$net, 0);

            return $account;
        });
        $trialDebitTotal = $trialBalanceRows->sum('debit_balance');
        $trialCreditTotal = $trialBalanceRows->sum('credit_balance');

        $incomeRows = $accounts->filter(fn (object $account): bool => in_array($account->type, ['income', 'expense'], true))
            ->map(function (object $account) use ($periodBalances): object {
                $balance = $periodBalances->get($account->id);
                $debit = (float) ($balance->debit_total ?? 0);
                $credit = (float) ($balance->credit_total ?? 0);
                $account->statement_amount = $account->type === 'income' ? $credit - $debit : $debit - $credit;

                return $account;
            })
            ->filter(fn (object $account): bool => abs($account->statement_amount) >= 0.00005)
            ->values();
        $incomeTotal = $incomeRows->where('type', 'income')->sum('statement_amount');
        $expenseTotal = $incomeRows->where('type', 'expense')->sum('statement_amount');
        $periodNetIncome = $incomeTotal - $expenseTotal;

        $yearStart = Carbon::parse($to)->startOfYear()->toDateString();
        $yearBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '>=', $yearStart)
            ->whereDate('entries.transaction_date', '<=', $to)
            ->select('lines.account_id')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('lines.account_id')
            ->get()
            ->keyBy('account_id');
        $yearNetIncome = 0.0;
        $positionTotals = ['asset' => 0.0, 'liability' => 0.0, 'equity' => 0.0];
        foreach ($accounts as $account) {
            $balance = $postedBalances->get($account->id);
            $debit = (float) ($balance->debit_total ?? 0);
            $credit = (float) ($balance->credit_total ?? 0);
            if ($account->type === 'asset') {
                $positionTotals['asset'] += $debit - $credit;
            } elseif ($account->type === 'liability') {
                $positionTotals['liability'] += $credit - $debit;
            } elseif ($account->type === 'equity') {
                $positionTotals['equity'] += $credit - $debit;
            }

            $yearBalance = $yearBalances->get($account->id);
            if ($account->type === 'income') {
                $yearNetIncome += (float) ($yearBalance->credit_total ?? 0) - (float) ($yearBalance->debit_total ?? 0);
            } elseif ($account->type === 'expense') {
                $yearNetIncome -= (float) ($yearBalance->debit_total ?? 0) - (float) ($yearBalance->credit_total ?? 0);
            }
        }

        return view('accounting.statements', [
            'accounts' => $accounts,
            'from' => $from,
            'to' => $to,
            'trialBalanceRows' => $trialBalanceRows,
            'trialDebitTotal' => $trialDebitTotal,
            'trialCreditTotal' => $trialCreditTotal,
            'incomeRows' => $incomeRows,
            'incomeTotal' => $incomeTotal,
            'expenseTotal' => $expenseTotal,
            'periodNetIncome' => $periodNetIncome,
            'positionTotals' => $positionTotals,
            'yearNetIncome' => $yearNetIncome,
            'positionDifference' => $positionTotals['asset'] - (
                $positionTotals['liability'] + $positionTotals['equity'] + $yearNetIncome
            ),
        ]);
    }

    public function financialReport(Request $request, string $report): View
    {
        abort_unless(in_array($report, ['trial-balance', 'cash-flow', 'balance-sheet', 'notes'], true), 404);

        $companyId = app(CompanyContext::class)->id();
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $to = $filters['to'] ?? now()->toDateString();
        $from = $filters['from'] ?? Carbon::parse($to)->startOfYear()->toDateString();

        $accounts = DB::table('accounts')
            ->where('company_id', $companyId)
            ->orderBy('code')
            ->get();

        $postedBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '<=', $to)
            ->select('lines.account_id')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('lines.account_id')
            ->get()
            ->keyBy('account_id');

        $trialBalanceRows = $accounts->map(function (object $account) use ($postedBalances): object {
            $balance = $postedBalances->get($account->id);
            $net = (float) ($balance->debit_total ?? 0) - (float) ($balance->credit_total ?? 0);
            $account->debit_balance = max($net, 0);
            $account->credit_balance = max(-$net, 0);
            return $account;
        });

        $periodBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '>=', $from)
            ->whereDate('entries.transaction_date', '<=', $to)
            ->select('lines.account_id')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('lines.account_id')
            ->get()
            ->keyBy('account_id');

        $assetRows = collect();
        $liabilityRows = collect();
        $equityRows = collect();
        $incomeRows = collect();
        $expenseRows = collect();
        $yearNetIncome = 0.0;
        $yearStart = Carbon::parse($to)->startOfYear()->toDateString();
        $yearBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '>=', $yearStart)
            ->whereDate('entries.transaction_date', '<=', $to)
            ->select('lines.account_id')
            ->selectRaw('COALESCE(SUM(lines.debit), 0) as debit_total, COALESCE(SUM(lines.credit), 0) as credit_total')
            ->groupBy('lines.account_id')
            ->get()
            ->keyBy('account_id');

        foreach ($accounts as $account) {
            $balance = $postedBalances->get($account->id);
            $debit = (float) ($balance->debit_total ?? 0);
            $credit = (float) ($balance->credit_total ?? 0);
            $account->balance = in_array($account->type, ['liability', 'equity', 'income'], true)
                ? $credit - $debit
                : $debit - $credit;

            $period = $periodBalances->get($account->id);
            $periodDebit = (float) ($period->debit_total ?? 0);
            $periodCredit = (float) ($period->credit_total ?? 0);

            if ($account->type === 'asset') $assetRows->push($account);
            elseif ($account->type === 'liability') $liabilityRows->push($account);
            elseif ($account->type === 'equity') $equityRows->push($account);
            elseif ($account->type === 'income') {
                $account->statement_amount = $periodCredit - $periodDebit;
                $incomeRows->push($account);
            } elseif ($account->type === 'expense') {
                $account->statement_amount = $periodDebit - $periodCredit;
                $expenseRows->push($account);
            }

            $year = $yearBalances->get($account->id);
            if ($account->type === 'income') {
                $yearNetIncome += (float) ($year->credit_total ?? 0) - (float) ($year->debit_total ?? 0);
            } elseif ($account->type === 'expense') {
                $yearNetIncome -= (float) ($year->debit_total ?? 0) - (float) ($year->credit_total ?? 0);
            }
        }

        $assetRows = $assetRows->filter(fn (object $account): bool => abs($account->balance) >= 0.00005)->values();
        $liabilityRows = $liabilityRows->filter(fn (object $account): bool => abs($account->balance) >= 0.00005)->values();
        $equityRows = $equityRows->filter(fn (object $account): bool => abs($account->balance) >= 0.00005)->values();
        $incomeRows = $incomeRows->filter(fn (object $account): bool => abs($account->statement_amount) >= 0.00005)->values();
        $expenseRows = $expenseRows->filter(fn (object $account): bool => abs($account->statement_amount) >= 0.00005)->values();

        $cashAccountIds = $accounts
            ->filter(fn (object $account): bool => in_array($account->code, ['1000', '1010'], true) || str_starts_with(strtolower((string) $account->name), 'cash'))
            ->pluck('id');
        $cashOpeningBalance = 0.0;
        $cashFlows = collect([
            'Operating' => collect(['inflows' => 0.0, 'outflows' => 0.0]),
            'Investing' => collect(['inflows' => 0.0, 'outflows' => 0.0]),
            'Financing' => collect(['inflows' => 0.0, 'outflows' => 0.0]),
        ]);

        if ($cashAccountIds->isNotEmpty()) {
            foreach ($accounts as $account) {
                if (!$cashAccountIds->contains($account->id)) continue;
                $balance = DB::table('journal_entry_lines as lines')
                    ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
                    ->where('lines.company_id', $companyId)
                    ->where('entries.company_id', $companyId)
                    ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
                    ->where('entries.status', 'posted')
                    ->where('lines.account_id', $account->id)
                    ->whereDate('entries.transaction_date', '<', $from)
                    ->selectRaw('COALESCE(SUM(lines.debit), 0) - COALESCE(SUM(lines.credit), 0) as balance')
                    ->value('balance');
                $cashOpeningBalance += (float) ($balance ?? 0);
            }

            $cashLines = DB::table('journal_entry_lines as lines')
                ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
                ->where('lines.company_id', $companyId)
                ->where('entries.company_id', $companyId)
                ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
                ->where('entries.status', 'posted')
                ->whereIn('lines.account_id', $cashAccountIds)
                ->whereDate('entries.transaction_date', '>=', $from)
                ->whereDate('entries.transaction_date', '<=', $to)
                ->select('lines.*', 'entries.voucher_number', 'entries.voucher_type', 'entries.transaction_date', 'entries.description')
                ->orderBy('entries.transaction_date')
                ->get();

            foreach ($cashLines as $cashLine) {
                $counterpartAccounts = DB::table('journal_entry_lines as counterpart')
                    ->join('accounts', 'accounts.id', '=', 'counterpart.account_id')
                    ->where('counterpart.company_id', $companyId)
                    ->where('counterpart.journal_entry_id', $cashLine->journal_entry_id)
                    ->where('counterpart.account_id', '!=', $cashLine->account_id)
                    ->select('accounts.code', 'accounts.name', 'accounts.type')
                    ->distinct()
                    ->get();

                $category = 'Operating';
                foreach ($counterpartAccounts as $counterpart) {
                    if (str_starts_with((string) $counterpart->code, '3')) {
                        $category = 'Financing';
                        break;
                    }
                    if (str_starts_with((string) $counterpart->code, '2') || str_contains(strtolower((string) $counterpart->name), 'project')) {
                        $category = 'Investing';
                        break;
                    }
                }

                $categoryValues = $cashFlows->get($category);
                if ((float) $cashLine->debit > 0) {
                    $categoryValues['inflows'] = (float) $categoryValues['inflows'] + (float) $cashLine->debit;
                }
                if ((float) $cashLine->credit > 0) {
                    $categoryValues['outflows'] = (float) $categoryValues['outflows'] + (float) $cashLine->credit;
                }
            }
        }

        $cashNet = $cashFlows->sum(function ($values): float {
            return (float) $values->get('inflows') - (float) $values->get('outflows');
        });
        $cashClosingBalance = $cashOpeningBalance + $cashNet;

        $postedVoucherCount = DB::table('journal_entries')
            ->where('company_id', $companyId)
            ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('created_by', $request->user()->id))
            ->where('status', 'posted')
            ->whereDate('transaction_date', '>=', $from)
            ->whereDate('transaction_date', '<=', $to)
            ->count();

        $assetTotal = $assetRows->sum('balance');
        $liabilityTotal = $liabilityRows->sum('balance');
        $equityTotal = $equityRows->sum('balance');
        $trialDebitTotal = $trialBalanceRows->sum('debit_balance');
        $trialCreditTotal = $trialBalanceRows->sum('credit_balance');
        $incomeTotal = $incomeRows->sum('statement_amount');
        $expenseTotal = $expenseRows->sum('statement_amount');

        $notes = [
            'reporting_period' => Carbon::parse($from)->format('d M Y') . ' to ' . Carbon::parse($to)->format('d M Y'),
            'account_count' => $accounts->count(),
            'active_account_count' => $accounts->where('is_active', true)->count(),
            'posted_voucher_count' => $postedVoucherCount,
            'posted_line_count' => DB::table('journal_entry_lines as lines')
                ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
                ->where('lines.company_id', $companyId)
                ->where('entries.company_id', $companyId)
                ->when($request->user()->role !== 'Super Admin', fn ($query) => $query->where('entries.created_by', $request->user()->id))
                ->where('entries.status', 'posted')
                ->whereDate('entries.transaction_date', '>=', $from)
                ->whereDate('entries.transaction_date', '<=', $to)
                ->count(),
        ];

        return view('accounting.financial-report', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'accounts' => $accounts,
            'trialBalanceRows' => $trialBalanceRows,
            'trialDebitTotal' => $trialDebitTotal,
            'trialCreditTotal' => $trialCreditTotal,
            'assetRows' => $assetRows,
            'liabilityRows' => $liabilityRows,
            'equityRows' => $equityRows,
            'incomeRows' => $incomeRows,
            'expenseRows' => $expenseRows,
            'incomeTotal' => $incomeTotal,
            'expenseTotal' => $expenseTotal,
            'netIncome' => $incomeTotal - $expenseTotal,
            'yearNetIncome' => $yearNetIncome,
            'assetTotal' => $assetTotal,
            'liabilityTotal' => $liabilityTotal,
            'equityTotal' => $equityTotal,
            'balanceSheetDifference' => $assetTotal - ($liabilityTotal + $equityTotal + $yearNetIncome),
            'cashOpeningBalance' => $cashOpeningBalance,
            'cashClosingBalance' => $cashClosingBalance,
            'cashFlows' => $cashFlows,
            'notes' => $notes,
        ]);
    }

    private function canPostVouchers(User $user): bool
    {
        return app(\App\Support\ModulePermissions::class)->canPost($user, 'vouchers');
    }

    private function authorizeVoucherPosting(Request $request): void
    {
        abort_unless($this->canPostVouchers($request->user()), 403, 'Voucher posting permission is required.');
    }

    private function authorizeAccountManagement(Request $request): void
    {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin access is required to manage the chart of accounts.');
    }

    private function amountUnits(mixed $amount): int
    {
        $parts = explode('.', trim((string) $amount), 2);
        $negative = str_starts_with($parts[0], '-');
        $whole = abs((int) $parts[0]);
        $fraction = (int) str_pad($parts[1] ?? '', 4, '0');
        $units = ($whole * 10000) + $fraction;

        return $negative ? -$units : $units;
    }

    private function amountString(int $units): string
    {
        $sign = $units < 0 ? '-' : '';
        $units = abs($units);

        return $sign . intdiv($units, 10000) . '.' . str_pad((string) ($units % 10000), 4, '0', STR_PAD_LEFT);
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
