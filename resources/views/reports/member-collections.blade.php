@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Member-wise Collection</h3>
        <small class="text-muted">Approved share purchase payments collected from each member.</small>
    </div>
    @if($canViewSharePurchases)
        <a class="btn btn-outline-primary btn-sm" href="{{ route('shares') }}">Share Purchases</a>
    @endif
</div>

<form method="GET" action="{{ route('modules.show', 'reports') }}" class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="collection-from">Collection from</label>
                <input class="form-control" id="collection-from" name="from" type="date" value="{{ $from }}" required>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="collection-to">Collection to</label>
                <input class="form-control" id="collection-to" name="to" type="date" value="{{ $to }}" required>
            </div>
            <div class="col-sm-8 col-lg-4">
                <label class="form-label" for="member-search">Search member</label>
                <input class="form-control" id="member-search" name="search" type="search" value="{{ $search }}" maxlength="100" placeholder="Member name or number">
            </div>
            <div class="col-sm-4 col-lg-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit" aria-label="Search collections"><span class="material-symbols-rounded" aria-hidden="true">search</span></button>
                <a class="btn btn-outline-secondary" href="{{ route('modules.show', 'reports') }}" aria-label="Reset filters"><span class="material-symbols-rounded" aria-hidden="true">refresh</span></a>
            </div>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Total Collected</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($collectedAmount, 2) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Members with Collections</small><h5 class="mb-0 mt-1">{{ number_format($memberCount) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Approved Transactions</small><h5 class="mb-0 mt-1">{{ number_format($transactionCount) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Shares Purchased</small><h5 class="mb-0 mt-1">{{ number_format($shareQuantity, 4) }}</h5></div></div></div>
</div>

<div class="alert alert-info">
    Only approved share purchases are counted. The collection date is the approval date (or the transaction creation date when no approval timestamp exists); pending and rejected requests are excluded.
</div>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0">Collection by Member</h5>
        <span class="text-muted small">{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Member</th>
                    <th scope="col" class="text-end">Approved transactions</th>
                    <th scope="col" class="text-end">Shares purchased</th>
                    <th scope="col">Last collection</th>
                    <th scope="col" class="text-end">Total collected ({{ $currency }})</th>
                </tr>
            </thead>
            <tbody>
                @forelse($members as $member)
                    <tr>
                        <td><strong>{{ $member->full_name }}</strong><small class="d-block text-muted">{{ $member->member_code }}</small></td>
                        <td class="text-end">{{ number_format($member->transaction_count) }}</td>
                        <td class="text-end">{{ number_format((float) $member->share_quantity, 4) }}</td>
                        <td class="text-nowrap">{{ $member->last_collected_at ? \Illuminate\Support\Carbon::parse($member->last_collected_at)->format('d M Y') : '—' }}</td>
                        <td class="text-end fw-semibold">{{ number_format((float) $member->collected_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No approved collections found for the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($members->hasPages())
        <div class="p-3">{{ $members->links() }}</div>
    @endif
</div>
@endsection
