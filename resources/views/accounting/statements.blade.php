@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Accounting &amp; Financial Statements</h3>
        <small class="text-muted">Trial balance, income statement, and financial position from posted vouchers only.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'accounts') }}">Chart of Accounts</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'vouchers') }}">Vouchers &amp; Journals</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'ledger') }}">General Ledger</a>
    </div>
</div>

<form method="GET" action="{{ route('modules.show', 'accounting') }}" class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="statement-from">Income statement from</label>
                <input class="form-control" id="statement-from" name="from" type="date" value="{{ $from }}" required>
            </div>
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="statement-to">Report through</label>
                <input class="form-control" id="statement-to" name="to" type="date" value="{{ $to }}" required>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><span class="material-symbols-rounded" aria-hidden="true">filter_alt</span>Run Statements</button>
                <a class="btn btn-outline-secondary" href="{{ route('modules.show', 'accounting') }}" aria-label="Reset statement dates"><span class="material-symbols-rounded" aria-hidden="true">refresh</span></a>
            </div>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Trial Balance Debits</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($trialDebitTotal, 4) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Trial Balance Credits</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($trialCreditTotal, 4) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Income for Selected Period</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($incomeTotal, 4) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Net Result for Selected Period</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($periodNetIncome, 4) }}</h5></div></div></div>
</div>

<section class="mb-5" aria-labelledby="trial-balance-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h4 class="mb-1" id="trial-balance-heading">Trial Balance</h4><small class="text-muted">Net account balances from all posted entries through {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}.</small></div>
        <span class="badge text-bg-light border">{{ number_format($trialDebitTotal, 4) === number_format($trialCreditTotal, 4) ? 'Balanced' : 'Out of balance' }}</span>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Code</th><th scope="col">Account</th><th scope="col">Type</th><th scope="col" class="text-end">Debit balance ({{ $currency }})</th><th scope="col" class="text-end">Credit balance ({{ $currency }})</th></tr></thead>
                <tbody>
                    @forelse($trialBalanceRows as $account)
                        <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td><td class="text-end">{{ $account->debit_balance > 0 ? number_format($account->debit_balance, 4) : '—' }}</td><td class="text-end">{{ $account->credit_balance > 0 ? number_format($account->credit_balance, 4) : '—' }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No accounts available.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr class="table-light fw-semibold"><td colspan="3">Total</td><td class="text-end">{{ number_format($trialDebitTotal, 4) }}</td><td class="text-end">{{ number_format($trialCreditTotal, 4) }}</td></tr></tfoot>
            </table>
        </div>
    </div>
</section>

<section class="mb-5" aria-labelledby="income-statement-heading">
    <div class="mb-3"><h4 class="mb-1" id="income-statement-heading">Income Statement</h4><small class="text-muted">Income and expenses from {{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} through {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}.</small></div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Code</th><th scope="col">Account</th><th scope="col">Category</th><th scope="col" class="text-end">Amount ({{ $currency }})</th></tr></thead>
                <tbody>
                    @forelse($incomeRows as $account)
                        <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td><td class="text-end">{{ number_format($account->statement_amount, 4) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No posted income or expense activity for this period.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-light"><td colspan="3">Total income</td><td class="text-end">{{ number_format($incomeTotal, 4) }}</td></tr>
                    <tr class="table-light"><td colspan="3">Total expenses</td><td class="text-end">{{ number_format($expenseTotal, 4) }}</td></tr>
                    <tr class="table-light fw-semibold"><td colspan="3">Net result</td><td class="text-end">{{ number_format($periodNetIncome, 4) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>

<section aria-labelledby="position-heading">
    <div class="mb-3"><h4 class="mb-1" id="position-heading">Financial Position</h4><small class="text-muted">Asset, liability, and equity account balances through {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}.</small></div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Position</th><th scope="col" class="text-end">Amount ({{ $currency }})</th></tr></thead>
                <tbody>
                    <tr><td>Total assets</td><td class="text-end">{{ number_format($positionTotals['asset'], 4) }}</td></tr>
                    <tr><td>Total liabilities</td><td class="text-end">{{ number_format($positionTotals['liability'], 4) }}</td></tr>
                    <tr><td>Recorded equity</td><td class="text-end">{{ number_format($positionTotals['equity'], 4) }}</td></tr>
                    <tr><td>Current calendar-year net result through report date</td><td class="text-end">{{ number_format($yearNetIncome, 4) }}</td></tr>
                    <tr class="table-light fw-semibold"><td>Assets less liabilities, equity, and current-year result</td><td class="text-end">{{ number_format($positionDifference, 4) }}</td></tr>
                </tbody>
            </table>
        </div>
        <div class="card-body small text-muted">A non-zero difference can indicate missing opening balances or prior-year earnings that have not been closed into equity. No closing entries are generated automatically.</div>
    </div>
</section>
@endsection
