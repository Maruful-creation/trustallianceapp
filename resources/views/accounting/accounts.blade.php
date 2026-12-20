@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Chart of Accounts</h3>
        <small class="text-muted">Manage the accounts used by vouchers, the general ledger, and financial statements.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'accounting') }}">Financial Statements</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'vouchers') }}">Vouchers &amp; Journals</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'ledger') }}">General Ledger</a>
    </div>
</div>

@if($canManageAccounts)
    <form method="POST" action="{{ route('accounting.accounts.store') }}" class="card mb-4">
        @csrf
        <div class="card-header bg-white"><h5 class="mb-0">Add Account</h5></div>
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="account-code">Account code</label>
                    <input class="form-control" id="account-code" name="code" maxlength="50" value="{{ old('code') }}" required>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label" for="account-name">Account name</label>
                    <input class="form-control" id="account-name" name="name" maxlength="255" value="{{ old('name') }}" required>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="account-type">Account type</label>
                    <select class="form-select" id="account-type" name="type" required>
                        <option value="">Select type</option>
                        @foreach(['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'] as $type => $label)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <button class="btn btn-primary w-100" type="submit"><span class="material-symbols-rounded" aria-hidden="true">add</span>Add Account</button>
                </div>
            </div>
            <small class="d-block text-muted mt-2">Only Super Admin can add or deactivate accounts. Accounts with activity are never deleted.</small>
        </div>
    </form>
@endif

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Accounts ({{ $accounts->count() }})</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th scope="col">Code</th><th scope="col">Account name</th><th scope="col">Type</th><th scope="col">Status</th>@if($canManageAccounts)<th scope="col" class="text-end">Action</th>@endif</tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                    <tr>
                        <td class="fw-semibold">{{ $account->code }}</td>
                        <td>{{ $account->name }}</td>
                        <td>{{ ucfirst($account->type) }}</td>
                        <td><span class="badge text-bg-{{ $account->is_active ? 'success' : 'secondary' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                        @if($canManageAccounts)
                            <td class="text-end">
                                <form method="POST" action="{{ route('accounting.accounts.toggle', $account->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-{{ $account->is_active ? 'secondary' : 'success' }}" type="submit">{{ $account->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManageAccounts ? 5 : 4 }}" class="text-center text-muted py-4">No accounts have been created.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
