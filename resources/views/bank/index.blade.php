@extends('layouts.app')
@section('content')
@php
    $activeTab = in_array(request('tab'), ['cash-book', 'reconciliation'], true) ? request('tab') : 'bank-accounts';
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Bank &amp; Cash</h3>
        <small class="text-muted">Bank account register, posted cash book, statement reconciliation, and Super Admin approval.</small>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="alert alert-info">
    Bank-linked vouchers are draft entries until a Super Admin posts them. This workflow uses one administrator approval; separate signatory approvals are not required.
</div>

<ul class="nav nav-tabs" id="bank-tabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link {{ $activeTab === 'bank-accounts' ? 'active' : '' }}" id="bank-accounts-tab" data-bs-toggle="tab" data-bs-target="#bank-accounts" type="button" role="tab" aria-controls="bank-accounts" aria-selected="{{ $activeTab === 'bank-accounts' ? 'true' : 'false' }}">Bank Account Register</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link {{ $activeTab === 'cash-book' ? 'active' : '' }}" id="cash-book-tab" data-bs-toggle="tab" data-bs-target="#cash-book" type="button" role="tab" aria-controls="cash-book" aria-selected="{{ $activeTab === 'cash-book' ? 'true' : 'false' }}">Cash Book</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link {{ $activeTab === 'reconciliation' ? 'active' : '' }}" id="reconciliation-tab" data-bs-toggle="tab" data-bs-target="#reconciliation" type="button" role="tab" aria-controls="reconciliation" aria-selected="{{ $activeTab === 'reconciliation' ? 'true' : 'false' }}">Bank Reconciliation</button></li>
</ul>

<div class="tab-content pt-3" id="bank-tab-content">
    <section class="tab-pane fade {{ $activeTab === 'bank-accounts' ? 'show active' : '' }}" id="bank-accounts" role="tabpanel" aria-labelledby="bank-accounts-tab" tabindex="0">
        @if($canManageBankAccounts)
            <form method="POST" action="{{ route('bank.accounts.store') }}" class="card mb-4">
                @csrf
                <div class="card-header bg-white"><h5 class="mb-0">Register a Bank Account</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="bank-name">Bank name</label>
                            <input class="form-control" id="bank-name" name="bank_name" value="{{ old('bank_name') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="bank-account-name">Account name</label>
                            <input class="form-control" id="bank-account-name" name="account_name" value="{{ old('account_name') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="bank-branch">Branch</label>
                            <input class="form-control" id="bank-branch" name="branch" value="{{ old('branch') }}" maxlength="255">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="bank-last4">Account last 4 digits</label>
                            <input class="form-control" id="bank-last4" name="account_last4" value="{{ old('account_last4') }}" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bank-ledger-account">Linked asset ledger account</label>
                            <select class="form-select" id="bank-ledger-account" name="ledger_account_id" required>
                                <option value="">Select ledger account</option>
                                @foreach($eligibleLedgerAccounts as $account)
                                    <option value="{{ $account->id }}" @selected(old('ledger_account_id') == $account->id)>{{ $account->code }} - {{ $account->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Create a separate asset ledger account for each bank account.</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Register Account</button></div>
            </form>
        @endif

        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">Registered Bank Accounts</h5></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Bank / Branch</th><th>Account name</th><th>Account number</th><th>Ledger account</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($bankAccounts as $bankAccount)
                            <tr>
                                <td><strong>{{ $bankAccount->bank_name }}</strong><small class="d-block text-muted">{{ $bankAccount->branch ?: 'Branch not specified' }}</small></td>
                                <td>{{ $bankAccount->account_name }}</td>
                                <td>****{{ $bankAccount->account_last4 }}</td>
                                <td>{{ $bankAccount->ledgerAccount?->code }} - {{ $bankAccount->ledgerAccount?->name }}</td>
                                <td><span class="badge text-bg-{{ $bankAccount->is_active ? 'success' : 'secondary' }}">{{ $bankAccount->is_active ? 'Active' : 'Inactive' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No bank accounts have been registered.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="tab-pane fade {{ $activeTab === 'cash-book' ? 'show active' : '' }}" id="cash-book" role="tabpanel" aria-labelledby="cash-book-tab" tabindex="0">
        <form method="GET" action="{{ route('modules.show', 'bank') }}" class="card mb-3">
            <div class="card-body">
                <input type="hidden" name="tab" value="cash-book">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label" for="cash-book-account">Cash or bank account</label>
                        <select class="form-select" id="cash-book-account" name="account_id">
                            <option value="">All cash and bank ledgers</option>
                            @foreach($cashBookAccounts as $account)
                                <option value="{{ $account->id }}" @selected($selectedAccountId === (int) $account->id)>{{ $account->code }} - {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label" for="cash-book-from">From</label><input class="form-control" id="cash-book-from" type="date" name="from" value="{{ $from }}" required></div>
                    <div class="col-md-3"><label class="form-label" for="cash-book-to">To</label><input class="form-control" id="cash-book-to" type="date" name="to" value="{{ $to }}" required></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Apply</button></div>
                </div>
            </div>
        </form>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Opening balance</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($openingBalance, 2) }}</h5></div></div></div>
            <div class="col-md-6"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Closing balance</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($closingBalance, 2) }}</h5></div></div></div>
        </div>
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">Posted Cash Book Entries</h5><small class="text-muted">Opening balance is calculated from posted ledger entries before {{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }}.</small></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Date / Voucher</th><th>Ledger account</th><th>Description</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Running balance</th></tr></thead>
                    <tbody>
                        @forelse($cashBookEntries as $entry)
                            <tr>
                                <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($entry->transaction_date)->format('d M Y') }}<small class="d-block text-muted">{{ $entry->voucher_number }}</small></td>
                                <td>{{ $entry->account_code }} - {{ $entry->account_name }}</td>
                                <td>{{ $entry->line_description ?: $entry->voucher_description }}</td>
                                <td class="text-end">{{ number_format((float) $entry->debit, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $entry->credit, 2) }}</td>
                                <td class="text-end">{{ $currency }} {{ number_format($entry->running_balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No posted cash or bank activity matches these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="tab-pane fade {{ $activeTab === 'reconciliation' ? 'show active' : '' }}" id="reconciliation" role="tabpanel" aria-labelledby="reconciliation-tab" tabindex="0">
        @if($bankAccounts->where('is_active', true)->isNotEmpty())
            <form method="POST" action="{{ route('bank.reconciliations.store') }}" class="card mb-4">
                @csrf
                <div class="card-header bg-white"><h5 class="mb-0">Submit Bank Reconciliation</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="reconciliation-account">Bank account</label>
                            <select class="form-select" id="reconciliation-account" name="bank_account_id" required>
                                <option value="">Select bank account</option>
                                @foreach($bankAccounts->where('is_active', true) as $bankAccount)
                                    <option value="{{ $bankAccount->id }}" @selected(old('bank_account_id') == $bankAccount->id)>{{ $bankAccount->bank_name }} · ****{{ $bankAccount->account_last4 }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><label class="form-label" for="statement-date">Statement date</label><input class="form-control" id="statement-date" type="date" name="statement_date" value="{{ old('statement_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                        <div class="col-md-3"><label class="form-label" for="statement-balance">Statement ending balance ({{ $currency }})</label><input class="form-control" id="statement-balance" type="number" name="statement_balance" min="-900000000000" max="900000000000" step="0.0001" value="{{ old('statement_balance') }}" required></div>
                        <div class="col-md-12"><label class="form-label" for="reconciliation-notes">Notes / difference explanation</label><textarea class="form-control" id="reconciliation-notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea><small class="text-muted">Any difference from the posted ledger balance must be explained for the Super Admin reviewer.</small></div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Submit for Admin Approval</button></div>
            </form>
        @else
            <div class="alert alert-info">Register an active bank account before starting a reconciliation.</div>
        @endif

        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">Reconciliation History</h5></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Statement date</th><th>Bank account</th><th class="text-end">Statement</th><th class="text-end">Ledger</th><th class="text-end">Difference</th><th>Status / Notes</th>@if($canReviewReconciliations)<th>Admin review</th>@endif</tr></thead>
                    <tbody>
                        @forelse($reconciliations as $reconciliation)
                            <tr>
                                <td class="text-nowrap">{{ $reconciliation->statement_date->format('d M Y') }}</td>
                                <td>{{ $reconciliation->bankAccount?->bank_name }} · ****{{ $reconciliation->bankAccount?->account_last4 }}</td>
                                <td class="text-end">{{ number_format((float) $reconciliation->statement_balance, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $reconciliation->book_balance, 2) }}</td>
                                <td class="text-end {{ abs((float) $reconciliation->difference) >= 0.00005 ? 'text-danger fw-semibold' : 'text-success' }}">{{ number_format((float) $reconciliation->difference, 2) }}</td>
                                <td><span class="badge text-bg-{{ $reconciliation->status === 'approved' ? 'success' : ($reconciliation->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($reconciliation->status) }}</span>@if($reconciliation->notes)<small class="d-block text-muted">{{ $reconciliation->notes }}</small>@endif @if($reconciliation->review_notes)<small class="d-block text-muted">Admin: {{ $reconciliation->review_notes }}</small>@endif</td>
                                @if($canReviewReconciliations)
                                    <td>
                                        @if($reconciliation->status === 'pending')
                                            <div class="d-flex flex-wrap gap-2 align-items-start">
                                                <form method="POST" action="{{ route('bank.reconciliations.review', $reconciliation) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-success" type="submit">Approve</button></form>
                                                <form method="POST" action="{{ route('bank.reconciliations.review', $reconciliation) }}" class="d-flex gap-1">@csrf<input type="hidden" name="decision" value="rejected"><input class="form-control form-control-sm" name="review_notes" placeholder="Reason" aria-label="Rejection reason" required><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
                                            </div>
                                        @else
                                            <span class="text-muted">Reviewed by {{ $reconciliation->reviewer?->name ?? '—' }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canReviewReconciliations ? 7 : 6 }}" class="text-center text-muted py-4">No bank reconciliations have been submitted.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($reconciliations->hasPages())<div class="p-3">{{ $reconciliations->links() }}</div>@endif
        </div>
    </section>
</div>
@endsection
