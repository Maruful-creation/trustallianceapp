@extends('layouts.app')
@section('content')
<div class="mb-4">
    <h3 class="mb-1">My Status</h3>
    <p class="text-muted mb-0">{{ $member->full_name }} · Your membership and purchase activity status.</p>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Membership status</small>
            <div class="fs-4 fw-semibold">{{ ucfirst($member->status) }}</div>
            <div class="text-muted">{{ $member->member_code }}</div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Purchase activity</small>
            <div class="fs-4 fw-semibold">{{ $activityStatus }}</div>
            <div class="text-muted">{{ $inactiveMonths }} consecutive completed months below one share</div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Approved shares</small>
            <div class="fs-4 fw-semibold">{{ number_format($approvedShares, 4) }}</div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <small class="text-muted">Last approved purchase</small>
            <div class="fs-5 fw-semibold">{{ $lastApprovedPurchase?->approved_at?->format('d M Y') ?? $lastApprovedPurchase?->created_at?->format('d M Y') ?? '—' }}</div>
        </div></div>
    </div>
</div>
@endsection
