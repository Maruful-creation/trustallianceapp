@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">General Ledger</h3>
        <small class="text-muted">Account statement with posted journal activity and running balance</small>
    </div>
</div>

<form method="GET" action="{{ route('modules.show', 'ledger') }}" class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-lg-5">
                <label class="form-label" for="account_id">Account</label>
                <select class="form-select" id="account_id" name="account_id">
                    <option value="">Select an account</option>
                    @foreach($accounts as $option)
                        <option value="{{ $option->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $option->id)>
                            {{ $option->code }} - {{ $option->name }} ({{ ucfirst($option->type) }}){{ $option->is_active ? '' : ' · Inactive' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="from">From date</label>
                <input class="form-control" id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="to">To date</label>
                <input class="form-control" id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-lg-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">
                    <span class="material-symbols-rounded" aria-hidden="true">filter_alt</span>View Statement
                </button>
                <a class="btn btn-outline-secondary" href="{{ route('modules.show', 'ledger') }}" aria-label="Clear statement filters">
                    <span class="material-symbols-rounded" aria-hidden="true">refresh</span>
                </a>
            </div>
        </div>
    </div>
</form>

@if($account)
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1">{{ $account->code }} - {{ $account->name }}</h4>
            <span class="badge text-bg-light border">{{ ucfirst($account->type) }} account</span>
            @if(!$account->is_active)
                <span class="badge text-bg-secondary">Inactive</span>
            @endif
        </div>
        <small class="text-muted">Normal balance: {{ in_array($account->type, ['liability', 'equity', 'income'], true) ? 'Credit' : 'Debit' }}</small>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Opening Balance</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($openingBalance, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Period Debits</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($debitTotal, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Period Credits</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($creditTotal, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Closing Balance</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($closingBalance, 4) }}</h5></div></div></div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Reference</th>
                        <th scope="col">Description</th>
                        <th scope="col" class="text-end">Debit ({{ $currency }})</th>
                        <th scope="col" class="text-end">Credit ({{ $currency }})</th>
                        <th scope="col" class="text-end">Balance ({{ $currency }})</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-light">
                        <td colspan="5"><strong>Opening balance</strong></td>
                        <td class="text-end fw-semibold">{{ number_format($openingBalance, 4) }}</td>
                    </tr>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d M Y') }}</td>
                            <td class="text-nowrap">{{ $transaction->voucher_number }}</td>
                            <td>{{ $transaction->line_description ?: $transaction->entry_description }}</td>
                            <td class="text-end">{{ (float) $transaction->debit !== 0.0 ? number_format((float) $transaction->debit, 4) : '—' }}</td>
                            <td class="text-end">{{ (float) $transaction->credit !== 0.0 ? number_format((float) $transaction->credit, 4) : '—' }}</td>
                            <td class="text-end fw-semibold">{{ number_format($transaction->running_balance, 4) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No posted transactions for this account and date range.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="5"><strong>Closing balance</strong></td>
                        <td class="text-end fw-semibold">{{ number_format($closingBalance, 4) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if($transactions->hasPages())
            <div class="p-3">{{ $transactions->links() }}</div>
        @endif
    </div>
@else
    <div class="card">
        <div class="card-body text-center py-5">
            <span class="material-symbols-rounded text-gold" style="font-size:42px" aria-hidden="true">account_balance</span>
            <h5 class="mt-2">Select an account to view its statement</h5>
            <p class="text-muted mb-0">The statement includes posted journal entries, date filters, and a running balance.</p>
        </div>
    </div>
@endif
@endsection
