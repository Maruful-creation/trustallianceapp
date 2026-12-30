@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Member Ledger Report</h3>
        <small class="text-muted">Approved share purchases and transfers with a running share balance.</small>
    </div>
</div>

<form method="GET" action="{{ auth()->user()->role === 'User' && $profileMember ? route('member.reports') : route('reports.member-ledger') }}" class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            @if(auth()->user()->role === 'User' && $profileMember)
                <div class="col-md-5">
                    <label class="form-label" for="ledger-member">Member</label>
                    <input class="form-control" id="ledger-member" value="{{ $member?->member_code }} · {{ $member?->full_name }}" readonly>
                </div>
            @else
                <div class="col-md-5">
                    <label class="form-label" for="ledger-member">Member</label>
                    <select class="form-select" id="ledger-member" name="member_id">
                        <option value="">Select a member</option>
                        @foreach($members as $option)
                            <option value="{{ $option->id }}" @selected($member && (int) $member->id === (int) $option->id)>
                                {{ $option->member_code }} · {{ $option->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-3">
                <label class="form-label" for="ledger-from">From</label>
                <input class="form-control" id="ledger-from" name="from" type="date" value="{{ $from }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ledger-to">To</label>
                <input class="form-control" id="ledger-to" name="to" type="date" value="{{ $to }}" required>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" type="submit" aria-label="View member ledger">
                    <span class="material-symbols-rounded" aria-hidden="true">search</span>
                </button>
            </div>
        </div>
    </div>
</form>

@if(!$member)
    <div class="alert alert-info">Select a member to view their share ledger.</div>
@else
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Opening Shares</small><h5 class="mb-0 mt-1">{{ number_format($openingBalance, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Shares Purchased</small><h5 class="mb-0 mt-1">{{ number_format($purchasedShares, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Transfers In / Out</small><h5 class="mb-0 mt-1">{{ number_format($transferredInShares, 4) }} / {{ number_format($transferredOutShares, 4) }}</h5></div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Closing Shares</small><h5 class="mb-0 mt-1">{{ number_format($closingBalance, 4) }}</h5></div></div></div>
    </div>

    <div class="alert alert-info">
        Ledger for <strong>{{ $member->full_name }}</strong> ({{ $member->member_code }}) from
        {{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }} to
        {{ \Illuminate\Support\Carbon::parse($to)->format('d M Y') }}.
        Only approved purchases and transfers are included. Purchase value in this period:
        {{ $currency }} {{ number_format($purchaseAmount, 2) }}.
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Share Transaction Ledger</h5>
            <span class="text-muted small">Opening balance: {{ number_format($openingBalance, 4) }} shares</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Reference</th>
                        <th scope="col">Description</th>
                        <th scope="col" class="text-end">Shares Out</th>
                        <th scope="col" class="text-end">Shares In</th>
                        <th scope="col" class="text-end">Balance</th>
                        <th scope="col" class="text-end">Purchase Value ({{ $currency }})</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-light">
                        <td colspan="5"><strong>Opening balance</strong></td>
                        <td class="text-end fw-semibold">{{ number_format($openingBalance, 4) }}</td>
                        <td class="text-end">—</td>
                    </tr>
                    @forelse($entries as $entry)
                        <tr>
                            <td class="text-nowrap">{{ $entry['date']->format('d M Y') }}</td>
                            <td class="text-nowrap">{{ $entry['reference'] }}</td>
                            <td>{{ $entry['description'] }}</td>
                            <td class="text-end">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 4) : '—' }}</td>
                            <td class="text-end">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 4) : '—' }}</td>
                            <td class="text-end fw-semibold">{{ number_format($entry['balance'], 4) }}</td>
                            <td class="text-end">{{ $entry['amount'] !== null ? number_format($entry['amount'], 2) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No approved share transactions in this period.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="5" scope="row">Closing balance</th>
                        <th class="text-end">{{ number_format($closingBalance, 4) }}</th>
                        <th class="text-end">{{ number_format($purchaseAmount, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endif
@endsection
