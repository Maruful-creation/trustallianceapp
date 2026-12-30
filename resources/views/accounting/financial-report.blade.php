@extends('layouts.app')
@section('content')
@php
    $titles = [
        'trial-balance' => 'Trial Balance',
        'cash-flow' => 'Cash Flow Statement',
        'balance-sheet' => 'Balance Sheet',
        'notes' => 'Notes to the Accounts',
    ];
    $title = $titles[$report];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">{{ $title }}</h3>
        <small class="text-muted">{{ $companyName ?? ($activeCompany?->name ?? 'TRUST ALLIANCE') }} · Reporting period: {{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'accounting') }}">Financial Statements</a>
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><span class="material-symbols-rounded" aria-hidden="true">print</span>Print</button>
    </div>
</div>

<form method="GET" action="{{ route('accounting.reports', $report) }}" class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="report-from">From date</label>
                <input class="form-control" id="report-from" name="from" type="date" value="{{ $from }}">
            </div>
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="report-to">To date</label>
                <input class="form-control" id="report-to" name="to" type="date" value="{{ $to }}">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><span class="material-symbols-rounded" aria-hidden="true">filter_alt</span>Run Report</button>
                <a class="btn btn-outline-secondary" href="{{ route('accounting.reports', $report) }}" aria-label="Reset report dates"><span class="material-symbols-rounded" aria-hidden="true">refresh</span></a>
            </div>
        </div>
    </div>
</form>

@if($report === 'trial-balance')
    <section class="card" aria-labelledby="trial-balance-heading">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0" id="trial-balance-heading">Trial Balance</h4>
            <span class="badge text-bg-light border">{{ number_format($trialDebitTotal, 4) === number_format($trialCreditTotal, 4) ? 'Balanced' : 'Out of balance' }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="text-end">Debit ({{ $currency }})</th><th class="text-end">Credit ({{ $currency }})</th></tr></thead>
                <tbody>
                    @forelse($trialBalanceRows as $account)
                        <tr>
                            <td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td>
                            <td class="text-end">{{ $account->debit_balance > 0 ? number_format($account->debit_balance, 4) : '—' }}</td>
                            <td class="text-end">{{ $account->credit_balance > 0 ? number_format($account->credit_balance, 4) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No accounts available.</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr class="table-light fw-semibold"><td colspan="3">Total</td><td class="text-end">{{ number_format($trialDebitTotal, 4) }}</td><td class="text-end">{{ number_format($trialCreditTotal, 4) }}</td></tr></tfoot>
            </table>
        </div>
    </section>
@elseif($report === 'cash-flow')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Cash at Beginning</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($cashOpeningBalance, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-4"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Net Cash Movement</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($cashClosingBalance - $cashOpeningBalance, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-4"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Cash at End</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($cashClosingBalance, 4) }}</h5></div></div></div>
    </div>
    <section class="card" aria-labelledby="cash-flow-heading">
        <div class="card-header"><h4 class="mb-0" id="cash-flow-heading">Cash Flow by Activity</h4></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Activity</th><th class="text-end">Cash inflows ({{ $currency }})</th><th class="text-end">Cash outflows ({{ $currency }})</th><th class="text-end">Net ({{ $currency }})</th></tr></thead>
                <tbody>
                    @foreach(['Operating', 'Investing', 'Financing'] as $activity)
                        @php($values = $cashFlows->get($activity))
                        <tr>
                            <td>{{ $activity }} activities</td>
                            <td class="text-end">{{ number_format((float) $values->get('inflows'), 4) }}</td>
                            <td class="text-end">{{ number_format((float) $values->get('outflows'), 4) }}</td>
                            <td class="text-end fw-semibold">{{ number_format((float) $values->get('inflows') - (float) $values->get('outflows'), 4) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light"><td><strong>Net increase/(decrease) in cash</strong></td><td colspan="2"></td><td class="text-end fw-semibold">{{ number_format($cashClosingBalance - $cashOpeningBalance, 4) }}</td></tr>
                    <tr class="table-light"><td>Cash at beginning</td><td colspan="2"></td><td class="text-end">{{ number_format($cashOpeningBalance, 4) }}</td></tr>
                    <tr class="table-light fw-semibold"><td>Cash at end</td><td colspan="2"></td><td class="text-end">{{ number_format($cashClosingBalance, 4) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </section>
@elseif($report === 'balance-sheet')
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Total Assets</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($assetTotal, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Total Liabilities</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($liabilityTotal, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Recorded Equity</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($equityTotal, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Current-Year Result</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($yearNetIncome, 4) }}</h5></div></div></div>
    </div>
    <section class="card" aria-labelledby="balance-sheet-heading">
        <div class="card-header"><h4 class="mb-0" id="balance-sheet-heading">Statement of Financial Position</h4></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Account</th><th>Section</th><th class="text-end">Amount ({{ $currency }})</th></tr></thead>
                <tbody>
                    @foreach($assetRows as $account)<tr><td>{{ $account->code }} - {{ $account->name }}</td><td>Assets</td><td class="text-end">{{ number_format($account->balance, 4) }}</td></tr>@endforeach
                    <tr class="table-light fw-semibold"><td colspan="2">Total assets</td><td class="text-end">{{ number_format($assetTotal, 4) }}</td></tr>
                    @foreach($liabilityRows as $account)<tr><td>{{ $account->code }} - {{ $account->name }}</td><td>Liabilities</td><td class="text-end">{{ number_format($account->balance, 4) }}</td></tr>@endforeach
                    <tr class="table-light fw-semibold"><td colspan="2">Total liabilities</td><td class="text-end">{{ number_format($liabilityTotal, 4) }}</td></tr>
                    @foreach($equityRows as $account)<tr><td>{{ $account->code }} - {{ $account->name }}</td><td>Equity</td><td class="text-end">{{ number_format($account->balance, 4) }}</td></tr>@endforeach
                    <tr><td>Retained/current-year result</td><td>Equity</td><td class="text-end">{{ number_format($yearNetIncome, 4) }}</td></tr>
                    <tr class="table-light fw-semibold"><td colspan="2">Total liabilities and equity</td><td class="text-end">{{ number_format($liabilityTotal + $equityTotal + $yearNetIncome, 4) }}</td></tr>
                </tbody>
            </table>
        </div>
        @if(abs($balanceSheetDifference) >= 0.00005)
            <div class="card-body small text-danger">Balance sheet difference: {{ $currency }} {{ number_format($balanceSheetDifference, 4) }}. Review unclosed prior-period earnings or opening balances.</div>
        @else
            <div class="card-body small text-success">The statement is in balance from the available posted entries.</div>
        @endif
    </section>
@else
    <section class="card mb-4" aria-labelledby="notes-heading">
        <div class="card-header"><h4 class="mb-0" id="notes-heading">1. Reporting Entity and Basis</h4></div>
        <div class="card-body">
            <p>These accounts cover {{ $activeCompany?->name ?? 'TRUST ALLIANCE' }} for the period {{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} to {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}.</p>
            <p class="mb-0">Financial reports are prepared from posted journal entries and the chart of accounts maintained in this ERP. Draft or rejected entries are excluded.</p>
        </div>
    </section>
    <section class="card mb-4" aria-labelledby="notes-summary-heading">
        <div class="card-header"><h4 class="mb-0" id="notes-summary-heading">2. Accounting Summary</h4></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                    <tr><td>Active accounts</td><td class="text-end">{{ $notes['active_account_count'] }} of {{ $notes['account_count'] }}</td></tr>
                    <tr><td>Posted vouchers in period</td><td class="text-end">{{ $notes['posted_voucher_count'] }}</td></tr>
                    <tr><td>Posted journal lines in period</td><td class="text-end">{{ $notes['posted_line_count'] }}</td></tr>
                    <tr><td>Reporting currency</td><td class="text-end">{{ $currency }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>
    <section class="card mb-4" aria-labelledby="account-balance-notes-heading">
        <div class="card-header"><h4 class="mb-0" id="account-balance-notes-heading">3. Account Balances</h4></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Status</th><th class="text-end">Balance ({{ $currency }})</th></tr></thead>
                <tbody>
                    @foreach($accounts as $account)
                        @php($posted = $trialBalanceRows->firstWhere('id', $account->id))
                        <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td><td>{{ $account->is_active ? 'Active' : 'Inactive' }}</td><td class="text-end">{{ number_format(in_array($account->type, ['liability', 'equity', 'income'], true) ? (float) ($posted?->credit_balance ?? 0) - (float) ($posted?->debit_balance ?? 0) : (float) ($posted?->debit_balance ?? 0) - (float) ($posted?->credit_balance ?? 0), 4) }}</td></tr>
                    @endforeach
                    @if($accounts->isEmpty())
                        <tr><td colspan="5" class="text-center text-muted py-4">No accounts available.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>
    <section class="card" aria-labelledby="accounting-policies-heading">
        <div class="card-header"><h4 class="mb-0" id="accounting-policies-heading">4. Accounting Policies and Estimates</h4></div>
        <div class="card-body">
            <ul class="mb-0">
                <li>Assets and expenses are generally recorded at debit; liabilities, equity, and income are generally recorded at credit.</li>
                <li>Cash flow classifications identify cash and bank accounts 1000/1010 and counterpart account codes for operating, investing, and financing activity.</li>
                <li>Management should review opening balances, prior-year retained earnings, accruals, reversals, and unposted vouchers before formal publication.</li>
            </ul>
        </div>
    </section>
@endif
@endsection
