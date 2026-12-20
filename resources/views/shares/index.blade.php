@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-1">Share Purchases</h3>
        <small class="text-muted">Initial face value: {{ $currency }} {{ number_format((float) config('erp.share_face_value'), 0) }} per share. Purchase quantity is based on the current approved NAV.</small>
    </div>
    @if($currentNavRate)
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#shareModal"><span class="material-symbols-rounded" aria-hidden="true">add</span>Add New</button>
    @else
        <button class="btn btn-primary" type="button" disabled><span class="material-symbols-rounded" aria-hidden="true">lock</span>NAV Required</button>
    @endif
</div>
@unless($currentNavRate)
    <div class="alert alert-warning">
        No approved NAV rate is currently available, so new share purchase requests are disabled.
        @if($canViewNav)
            <a class="alert-link" href="{{ route('modules.show', 'nav') }}">Open NAV Management</a> to add and approve one.
        @endif
    </div>
@endunless
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Member</th><th>Quantity</th><th>NAV / Share</th><th>Amount</th><th>Reference</th><th>Status</th><th>Remarks</th><th>Action</th></tr></thead>
            <tbody>
            @foreach($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->member->full_name }}</td><td>{{ number_format((float) $transaction->quantity, 4) }}</td><td>{{ $currency }} {{ number_format((float) $transaction->nav_per_share, 4) }}</td><td>{{ $currency }} {{ number_format((float) $transaction->gross_amount, 2) }}</td><td>{{ $transaction->payment_reference }}</td><td><span class="badge text-bg-{{ $transaction->status === 'approved' ? 'success' : ($transaction->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($transaction->status) }}</span></td>
                    <td>{{ $transaction->review_notes ?: '—' }}</td>
                    <td>
                        @if($transaction->status === 'pending')
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('approvals') }}"><span class="material-symbols-rounded" aria-hidden="true">approval</span>Open Approval Center</a>
                        @elseif($transaction->status === 'approved')
                            <a class="btn btn-sm btn-outline-success btn-icon" href="{{ route('shares.receipt', ['shareTransaction' => $transaction->id, 'print' => 1]) }}" target="_blank" rel="noopener" aria-label="Print receipt" title="Print receipt"><span class="material-symbols-rounded" aria-hidden="true">print</span></a>
                        @else
                            <small>Not printable</small>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $transactions->links() }}</div>
</div>
<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog"><form method="POST" action="{{ route('shares.store') }}" class="modal-content">@csrf
        <div class="modal-header"><h5 class="modal-title">Share Purchase Request</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label" for="share-member">Member</label><select id="share-member" name="member_id" class="form-select" required><option value="">Select member</option>@foreach($members as $member)<option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>{{ $member->member_code }} - {{ $member->full_name }}</option>@endforeach</select></div>
            <div class="mb-3"><label class="form-label" for="share-amount">Amount to pay (Taka)</label><input id="share-amount" type="number" inputmode="decimal" name="gross_amount" class="form-control" min="0.0001" max="900000000000" step="0.0001" value="{{ old('gross_amount') }}" required></div>
            <input type="hidden" name="nav_rate_id" value="{{ $currentNavRate?->id }}">
            <div class="mb-3"><label class="form-label" for="share-nav">Current approved NAV per share (Taka)</label><input id="share-nav" type="number" class="form-control" value="{{ $currentNavRate?->nav_per_share }}" readonly></div>
            <div class="alert alert-light border mb-3">Calculated share quantity: <strong><output id="share-quantity-preview">—</output></strong> shares <small class="d-block text-muted">Taka amount ÷ NAV value; quantity is rounded to 4 decimal places.</small></div>
            <div class="mb-3"><label class="form-label">Payment method</label><select name="payment_method" class="form-select" required><option>Bank</option><option>Cash</option></select></div>
            <div class="mb-3"><label class="form-label" for="share-reference">Payment reference</label><input id="share-reference" name="payment_reference" class="form-control" value="{{ old('payment_reference') }}" required></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">send</span>Submit Request</button></div>
    </form></div>
</div>
<script>
(() => {
    const amount = document.getElementById('share-amount');
    const nav = document.getElementById('share-nav');
    const quantity = document.getElementById('share-quantity-preview');
    if (!amount || !nav || !quantity) return;
    const updateQuantity = () => {
        const amountValue = Number(amount.value);
        const navValue = Number(nav.value);
        quantity.value = amountValue > 0 && navValue > 0
            ? (Math.round((amountValue / navValue) * 10000) / 10000).toFixed(4)
            : '—';
    };
    amount.addEventListener('input', updateQuantity);
    nav.addEventListener('input', updateQuantity);
    updateQuantity();
})();
</script>
@endsection
