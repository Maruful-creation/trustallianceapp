@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Vouchers &amp; Journals</h3>
        <small class="text-muted">Create balanced double-entry vouchers and explicitly post them to the general ledger.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'accounts') }}">Chart of Accounts</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'accounting') }}">Financial Statements</a>
        <a class="btn btn-outline-primary btn-sm" href="{{ route('modules.show', 'ledger') }}">General Ledger</a>
    </div>
</div>

@if($canPostVouchers)
    <form method="POST" action="{{ route('accounting.vouchers.store') }}" class="card mb-4">
        @csrf
        <div class="card-header bg-white"><h5 class="mb-0">Create Voucher</h5></div>
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="voucher-type">Voucher type</label>
                    <select class="form-select" id="voucher-type" name="voucher_type" required>
                        <option value="journal" @selected(old('voucher_type', 'journal') === 'journal')>Journal</option>
                        <option value="receipt" @selected(old('voucher_type') === 'receipt')>Receipt</option>
                        <option value="payment" @selected(old('voucher_type') === 'payment')>Payment</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="voucher-date">Transaction date</label>
                    <input class="form-control" id="voucher-date" name="transaction_date" type="date" value="{{ old('transaction_date', now()->toDateString()) }}" required>
                </div>
                <div class="col-lg-6">
                    <label class="form-label" for="voucher-description">Description</label>
                    <input class="form-control" id="voucher-description" name="description" maxlength="255" value="{{ old('description') }}" required>
                </div>
            </div>

            <h6>Debit and credit lines ({{ $currency }})</h6>
            <div id="voucher-lines">
                @for($index = 0; $index < 2; $index++)
                    <div class="row g-2 align-items-end voucher-line border-bottom pb-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label" for="account-{{ $index }}">Account</label>
                            <select class="form-select" id="account-{{ $index }}" name="lines[{{ $index }}][account_id]" required>
                                <option value="">Select account</option>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}" @selected(old("lines.{$index}.account_id") == $account->id)>{{ $account->code }} - {{ $account->name }} ({{ ucfirst($account->type) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4 col-md-2">
                            <label class="form-label" for="debit-{{ $index }}">Debit</label>
                            <input class="form-control" id="debit-{{ $index }}" name="lines[{{ $index }}][debit]" type="number" min="0" max="900000000000" step="0.0001" value="{{ old("lines.{$index}.debit", '0.0000') }}" required>
                        </div>
                        <div class="col-sm-4 col-md-2">
                            <label class="form-label" for="credit-{{ $index }}">Credit</label>
                            <input class="form-control" id="credit-{{ $index }}" name="lines[{{ $index }}][credit]" type="number" min="0" max="900000000000" step="0.0001" value="{{ old("lines.{$index}.credit", '0.0000') }}" required>
                        </div>
                        <div class="col-sm-8 col-md-3">
                            <label class="form-label" for="line-description-{{ $index }}">Line description</label>
                            <input class="form-control" id="line-description-{{ $index }}" name="lines[{{ $index }}][description]" maxlength="255" value="{{ old("lines.{$index}.description") }}">
                        </div>
                        <div class="col-md-1"><button class="btn btn-outline-danger w-100 remove-voucher-line" type="button" aria-label="Remove line">×</button></div>
                    </div>
                @endfor
            </div>
            <template id="voucher-line-template">
                <div class="row g-2 align-items-end voucher-line border-bottom pb-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label" for="account-__INDEX__">Account</label>
                        <select class="form-select" id="account-__INDEX__" name="lines[__INDEX__][account_id]" required>
                            <option value="">Select account</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} - {{ $account->name }} ({{ ucfirst($account->type) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4 col-md-2">
                        <label class="form-label" for="debit-__INDEX__">Debit</label>
                        <input class="form-control" id="debit-__INDEX__" name="lines[__INDEX__][debit]" type="number" min="0" max="900000000000" step="0.0001" value="0.0000" required>
                    </div>
                    <div class="col-sm-4 col-md-2">
                        <label class="form-label" for="credit-__INDEX__">Credit</label>
                        <input class="form-control" id="credit-__INDEX__" name="lines[__INDEX__][credit]" type="number" min="0" max="900000000000" step="0.0001" value="0.0000" required>
                    </div>
                    <div class="col-sm-8 col-md-3">
                        <label class="form-label" for="line-description-__INDEX__">Line description</label>
                        <input class="form-control" id="line-description-__INDEX__" name="lines[__INDEX__][description]" maxlength="255">
                    </div>
                    <div class="col-md-1"><button class="btn btn-outline-danger w-100 remove-voucher-line" type="button" aria-label="Remove line">×</button></div>
                </div>
            </template>
            <button class="btn btn-outline-secondary btn-sm" id="add-voucher-line" type="button"><span class="material-symbols-rounded" aria-hidden="true">add</span>Add line</button>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <small class="text-muted">Debits must equal credits. Saving creates a draft; posting makes the voucher permanent in the ledger.</small>
                <button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save Draft</button>
            </div>
        </div>
    </form>
@else
    <div class="alert alert-info">You can review vouchers, but only Super Admin or roles explicitly granted voucher posting permission can create and post entries.</div>
@endif

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Voucher Register</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Date / Voucher</th><th scope="col">Type and description</th><th scope="col">Lines</th><th scope="col">Status</th><th scope="col">Recorded by</th><th scope="col" class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($entries as $entry)
                    @php($usesRegisteredBankAccount = $entry->lines->contains(fn ($line) => in_array((int) $line->account_id, $bankAccountLedgerIds, true)))
                    <tr>
                        <td class="text-nowrap">{{ $entry->transaction_date->format('d M Y') }}<small class="d-block text-muted">{{ $entry->voucher_number }}</small></td>
                        <td><strong>{{ ucfirst($entry->voucher_type) }}</strong><small class="d-block text-muted">{{ $entry->description }}</small></td>
                        <td>
                            <details>
                                <summary>{{ $entry->lines->count() }} lines</summary>
                                <div class="small mt-2">
                                    @foreach($entry->lines as $line)
                                        <div>{{ $line->account?->code }} - {{ $line->account?->name }} · Dr {{ number_format((float) $line->debit, 4) }} / Cr {{ number_format((float) $line->credit, 4) }}</div>
                                    @endforeach
                                </div>
                            </details>
                        </td>
                        <td>
                            <span class="badge text-bg-{{ $entry->status === 'posted' ? 'success' : 'warning' }}">{{ ucfirst($entry->status) }}</span>
                            @if($entry->poster)
                                <small class="d-block text-muted">Posted by {{ $entry->poster->name }}</small>
                            @endif
                        </td>
                        <td>{{ $entry->creator?->name ?? 'Former user' }}</td>
                        <td class="text-end">
                            @if($entry->status === 'draft' && $canPostVouchers && (!$usesRegisteredBankAccount || auth()->user()->role === 'Super Admin'))
                                <form method="POST" action="{{ route('accounting.vouchers.post', $entry) }}" onsubmit="return confirm('Post this voucher to the general ledger?')">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" type="submit">Post Voucher</button>
                                </form>
                            @elseif($entry->status === 'draft' && $usesRegisteredBankAccount && auth()->user()->role !== 'Super Admin')
                                <span class="text-muted small">Super Admin approval required</span>
                            @else
                                <span class="text-muted small">Locked</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No vouchers have been recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($entries->hasPages())
        <div class="p-3">{{ $entries->links() }}</div>
    @endif
</div>

<script>
(() => {
    const rows = document.getElementById('voucher-lines');
    const template = document.getElementById('voucher-line-template');
    const addButton = document.getElementById('add-voucher-line');
    if (!rows || !template || !addButton) return;
    let nextIndex = 2;
    const updateRemoveButtons = () => {
        const lineRows = rows.querySelectorAll('.voucher-line');
        lineRows.forEach((line) => {
            line.querySelector('.remove-voucher-line').disabled = lineRows.length <= 2;
        });
        addButton.disabled = lineRows.length >= 20;
    };
    addButton.addEventListener('click', () => {
        if (rows.querySelectorAll('.voucher-line').length >= 20) return;
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
        updateRemoveButtons();
    });
    rows.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-voucher-line');
        if (button && rows.querySelectorAll('.voucher-line').length > 2) {
            button.closest('.voucher-line').remove();
            updateRemoveButtons();
        }
    });
    updateRemoveButtons();
})();
</script>
@endsection
