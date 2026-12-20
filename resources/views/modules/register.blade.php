@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Share Register</h3>
        <small class="text-muted">Current member ownership is based on approved purchases and transfers.</small>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('shares') }}">
        <span class="material-symbols-rounded" aria-hidden="true">payments</span>Share Purchases
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Registered members</small>
            <div class="fs-4 fw-semibold">{{ number_format($memberCount) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Total shares issued</small>
            <div class="fs-4 fw-semibold">{{ number_format($issuedShareQuantity, 4) }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Pending transfers</small>
            <div class="fs-4 fw-semibold">{{ number_format($pendingTransferCount) }}</div>
        </div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0">Member holdings</h5>
        <form method="GET" action="{{ route('modules.show', 'register') }}" class="d-flex gap-2">
            <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search name or member code" aria-label="Search members">
            <button class="btn btn-outline-primary" type="submit" aria-label="Search" title="Search">
                <span class="material-symbols-rounded" aria-hidden="true">search</span>
            </button>
            @if($search !== '')
                <a class="btn btn-outline-secondary" href="{{ route('modules.show', 'register') }}" aria-label="Clear search" title="Clear search">
                    <span class="material-symbols-rounded" aria-hidden="true">close</span>
                </a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Member</th><th>Status</th><th>Owned shares</th><th>Reserved</th><th>Available</th><th>Certificate</th></tr></thead>
            <tbody>
            @forelse($members as $member)
                @php($holding = $holdings[$member->id])
                <tr>
                    <td><strong>{{ $member->full_name }}</strong><small class="d-block text-muted">{{ $member->member_code }}</small></td>
                    <td><span class="badge text-bg-{{ $member->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($member->status) }}</span></td>
                    <td>{{ number_format($holding['owned'], 4) }}</td>
                    <td>{{ number_format($holding['reserved'], 4) }}</td>
                    <td>{{ number_format($holding['available'], 4) }}</td>
                    <td>
                        @if($holding['owned'] > 0)
                            <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('modules.register.certificate', $member) }}" target="_blank" rel="noopener" aria-label="Print share certificate for {{ $member->full_name }}" title="Print share certificate">
                                <span class="material-symbols-rounded" aria-hidden="true">workspace_premium</span>
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No members match this search.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $members->links() }}</div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0">Purchase, transfer &amp; reversal history</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Member / parties</th><th>Activity</th><th>Quantity</th><th>Reference</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
            @forelse($history as $entry)
                <tr>
                    <td>{{ $entry['date']?->format('d M Y H:i') ?? '—' }}</td>
                    <td><strong>{{ $entry['member'] }}</strong><small class="d-block text-muted">{{ $entry['member_code'] }}</small></td>
                    <td>{{ $entry['type'] }}</td>
                    <td>{{ number_format($entry['quantity'], 4) }}</td>
                    <td>{{ $entry['reference'] }}</td>
                    <td><span class="badge text-bg-{{ $entry['status'] === 'approved' ? 'success' : (in_array($entry['status'], ['rejected', 'reversed'], true) ? 'danger' : 'warning') }}">{{ ucfirst($entry['status']) }}</span></td>
                    <td>{{ $entry['remarks'] ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No share transactions or transfers have been recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
