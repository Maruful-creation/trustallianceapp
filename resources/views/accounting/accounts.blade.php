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
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="account-type">Account type</label>
                    <select class="form-select" id="account-type" name="type" required>
                        <option value="">Select type</option>
                        @foreach(['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'] as $type => $label)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="account-sub-type">Sub type</label>
                    <input class="form-control" id="account-sub-type" name="sub_type" maxlength="100" value="{{ old('sub_type') }}" placeholder="Optional">
                </div>
                <div class="col-sm-6 col-lg-2">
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
                <tr><th scope="col">Code</th><th scope="col">Account name</th><th scope="col">Type</th><th scope="col">Sub type</th><th scope="col">Status</th>@if($canManageAccounts)<th scope="col" class="text-end">Action</th>@endif</tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                    <tr>
                        <td class="fw-semibold">{{ $account->code }}</td>
                        <td>{{ $account->name }}</td>
                        <td>{{ ucfirst($account->type) }}</td>
                        <td>{{ $account->sub_type ?: '—' }}</td>
                        <td>
                            <span class="d-inline-flex align-items-center gap-1 text-{{ $account->is_active ? 'success' : 'secondary' }}" title="{{ $account->is_active ? 'Active' : 'Inactive' }}">
                                <span class="material-symbols-rounded" aria-hidden="true">{{ $account->is_active ? 'check_circle' : 'cancel' }}</span>
                                <span class="fw-semibold">{{ $account->is_active ? 'Active' : 'Inactive' }}</span>
                            </span>
                        </td>
                        @if($canManageAccounts)
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button class="btn btn-sm btn-outline-primary btn-icon" type="button" data-bs-toggle="modal" data-bs-target="#editAccount{{ $account->id }}" title="Edit account" aria-label="Edit {{ $account->name }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('accounting.accounts.toggle', $account->id) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-{{ $account->is_active ? 'secondary' : 'success' }} btn-icon" type="submit" title="{{ $account->is_active ? 'Deactivate account' : 'Activate account' }}" aria-label="{{ $account->is_active ? 'Deactivate' : 'Activate' }} {{ $account->name }}">
                                            <span class="material-symbols-rounded" aria-hidden="true">{{ $account->is_active ? 'toggle_off' : 'toggle_on' }}</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManageAccounts ? 6 : 5 }}" class="text-center text-muted py-4">No accounts have been created.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($canManageAccounts)
    @foreach($accounts as $account)
        <div class="modal fade" id="editAccount{{ $account->id }}" tabindex="-1" aria-labelledby="editAccountLabel{{ $account->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('accounting.accounts.update', $account->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title" id="editAccountLabel{{ $account->id }}">Edit Account</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="edit-code-{{ $account->id }}">Account code</label>
                                    <input class="form-control" id="edit-code-{{ $account->id }}" name="code" maxlength="50" value="{{ $account->code }}" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="edit-name-{{ $account->id }}">Account name</label>
                                    <input class="form-control" id="edit-name-{{ $account->id }}" name="name" maxlength="255" value="{{ $account->name }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="edit-type-{{ $account->id }}">Account type</label>
                                    <select class="form-select" id="edit-type-{{ $account->id }}" name="type" required>
                                        @foreach(['asset' => 'Asset', 'liability' => 'Liability', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'] as $type => $label)
                                            <option value="{{ $type }}" @selected($account->type === $type)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="edit-sub-type-{{ $account->id }}">Sub type</label>
                                    <input class="form-control" id="edit-sub-type-{{ $account->id }}" name="sub_type" maxlength="100" value="{{ $account->sub_type }}" placeholder="Optional">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endif
@endsection
