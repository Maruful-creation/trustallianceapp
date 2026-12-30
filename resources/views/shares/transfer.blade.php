@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Share Transfer</h3>
        <small class="text-muted">Request an ownership transfer between active members. No payment or share issuance is created.</small>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Submit Transfer Request</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('shares.transfer.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="transfer-from">Transfer from</label>
                    <select class="form-select" id="transfer-from" name="from_member_id" required>
                        <option value="">Select current owner</option>
                        @foreach($members as $member)
                            @php($available = $holdings[$member->id]['available'] ?? 0)
                            <option value="{{ $member->id }}" data-available="{{ number_format($available, 4, '.', '') }}" @selected(old('from_member_id') == $member->id) @disabled($available < 0.0001)>
                                {{ $member->member_code }} — {{ $member->full_name }} ({{ number_format($available, 4) }} available)
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Available shares exclude quantities reserved by pending transfer requests.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="transfer-to">Transfer to</label>
                    <select class="form-select" id="transfer-to" name="to_member_id" required>
                        <option value="">Select receiving member</option>
                        @foreach($registeredMembers as $member)
                            <option value="{{ $member->id }}" data-member-status="{{ $member->status }}" @selected(old('to_member_id') == $member->id) @disabled($member->status !== 'active')>
                                {{ $member->member_code }} — {{ $member->full_name }}{{ $member->status === 'active' ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="transfer-quantity">Quantity to transfer</label>
                    <input class="form-control" id="transfer-quantity" name="quantity" type="number" min="0.0001" max="9999999999999999" step="0.0001" value="{{ old('quantity') }}" required>
                    <small class="text-muted">Maximum available: <strong id="transfer-available">Select a current owner</strong> shares.</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="transfer-reason">Reason</label>
                    <input class="form-control" id="transfer-reason" name="reason" minlength="5" maxlength="1000" value="{{ old('reason') }}" required>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">send</span>Submit for Approval</button>
                    <small class="text-muted ms-2">Ownership changes only after an authorized reviewer approves.</small>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Member Share Balances</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Member</th><th>Owned shares</th><th>Reserved (pending)</th><th>Available to transfer</th></tr></thead>
            <tbody>
                @forelse($members as $member)
                    @php($holding = $holdings[$member->id] ?? ['owned' => 0, 'reserved' => 0, 'available' => 0])
                    <tr>
                        <td>{{ $member->full_name }} <small class="text-muted">({{ $member->member_code }})</small></td>
                        <td>{{ number_format($holding['owned'], 4) }}</td>
                        <td>{{ number_format($holding['reserved'], 4) }}</td>
                        <td class="fw-semibold">{{ number_format($holding['available'], 4) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No active members are available.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Transfer History</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Requested</th><th>From</th><th>To</th><th>Quantity</th><th>Reason</th><th>Status</th><th>Review</th></tr></thead>
            <tbody>
                @forelse($transfers as $transfer)
                    <tr>
                        <td>{{ $transfer->created_at->format('d M Y') }}<small class="d-block text-muted">{{ $transfer->creator?->name ?? 'Former user' }}</small></td>
                        <td>{{ $transfer->fromMember->full_name }}<small class="d-block text-muted">{{ $transfer->fromMember->member_code }}</small></td>
                        <td>{{ $transfer->toMember->full_name }}<small class="d-block text-muted">{{ $transfer->toMember->member_code }}</small></td>
                        <td class="fw-semibold">{{ number_format((float) $transfer->quantity, 4) }}</td>
                        <td>{{ $transfer->reason }}</td>
                        <td><span class="badge text-bg-{{ $transfer->status === 'approved' ? 'success' : ($transfer->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($transfer->status) }}</span></td>
                        <td>
                            @if($transfer->status === 'pending' && $canReviewTransfers)
                                @if(auth()->user()->role === 'Super Admin' || $transfer->created_by !== auth()->id())
                                    <div class="d-flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('shares.transfer.approve', $transfer) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('shares.transfer.reject', $transfer) }}" class="d-flex gap-1">
                                            @csrf
                                            <input class="form-control form-control-sm" name="reason" minlength="10" maxlength="1000" placeholder="Rejection reason" aria-label="Rejection reason" required>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small">Cannot review own request</span>
                                @endif
                            @elseif($transfer->reviewer)
                                <span class="small">{{ $transfer->reviewer->name }}</span>
                                @if($transfer->review_notes)
                                    <small class="d-block text-muted">{{ $transfer->review_notes }}</small>
                                @endif
                            @else
                                <span class="text-muted">Awaiting review</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No share transfer requests have been submitted.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($transfers->hasPages())
        <div class="p-3">{{ $transfers->links() }}</div>
    @endif
</div>

<script>
(() => {
    const from = document.getElementById('transfer-from');
    const to = document.getElementById('transfer-to');
    const available = document.getElementById('transfer-available');
    const quantity = document.getElementById('transfer-quantity');
    if (!from || !to || !available || !quantity) return;

    const updateForm = () => {
        const selected = from.options[from.selectedIndex];
        const amount = selected?.dataset.available;
        available.textContent = amount || '0.0000';
        quantity.max = amount || '0';
        Array.from(to.options).forEach((option) => {
            const isSender = Boolean(from.value) && option.value === from.value;
            option.disabled = isSender;
            if (isSender && option.selected) to.value = '';
        });
    };

    from.addEventListener('change', updateForm);
    updateForm();
})();
</script>
@endsection
