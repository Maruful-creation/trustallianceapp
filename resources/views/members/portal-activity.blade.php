@extends('layouts.app')
@section('content')
<div class="mb-4">
    <h3 class="mb-1">My Activity</h3>
    <p class="text-muted mb-0">Your latest share purchases and transfers.</p>
</div>

<div class="card mb-4">
    <div class="card-header bg-white"><h5 class="mb-0">Share purchases</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Reference</th><th class="text-end">Shares</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($purchases as $purchase)
                <tr>
                    <td>{{ $purchase->created_at?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $purchase->payment_reference }}</td>
                    <td class="text-end">{{ number_format((float) $purchase->quantity, 4) }}</td>
                    <td class="text-end">{{ number_format((float) $purchase->gross_amount, 2) }}</td>
                    <td><span class="badge text-bg-{{ $purchase->status === 'approved' ? 'success' : ($purchase->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($purchase->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No share purchases have been recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">Share transfers</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Direction</th><th>Other member</th><th class="text-end">Shares</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($transfers as $transfer)
                @php($isSender = (int) $transfer->from_member_id === (int) $member->id)
                <tr>
                    <td>{{ $transfer->created_at?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $isSender ? 'Sent' : 'Received' }}</td>
                    <td>{{ $isSender ? $transfer->toMember?->full_name : $transfer->fromMember?->full_name }}</td>
                    <td class="text-end">{{ number_format((float) $transfer->quantity, 4) }}</td>
                    <td><span class="badge text-bg-{{ $transfer->status === 'approved' ? 'success' : ($transfer->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($transfer->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No share transfers have been recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
