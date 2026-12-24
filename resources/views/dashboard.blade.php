@extends('layouts.app')
@section('content')
@php
    $growthMax = max(1, max(array_column($monthlyShareGrowth, 'value')));
    $growthPoints = [];
    foreach ($monthlyShareGrowth as $index => $month) {
        $growthPoints[] = [
            'x' => 56 + ($index * 126),
            'y' => 135 - (($month['value'] / $growthMax) * 105),
        ];
    }
    $growthPolyline = implode(' ', array_map(
        static fn (array $point): string => $point['x'] . ',' . $point['y'],
        $growthPoints
    ));
    $growthTicks = [
        ['y' => 30, 'fraction' => 1],
        ['y' => 65, 'fraction' => .6667],
        ['y' => 100, 'fraction' => .3333],
        ['y' => 135, 'fraction' => 0],
    ];
    $shareValueValues = array_column($shareValueGrowth, 'value');
    $shareValueMinimum = $shareValueValues === [] ? 0 : min($shareValueValues);
    $shareValueMaximum = $shareValueValues === [] ? 1 : max($shareValueValues);
    $shareValuePadding = max(
        ($shareValueMaximum - $shareValueMinimum) * .1,
        max(abs($shareValueMaximum), 1) * .01
    );
    $shareValueAxisMinimum = $shareValueMinimum - $shareValuePadding;
    $shareValueAxisMaximum = $shareValueMaximum + $shareValuePadding;
    $shareValueAxisRange = $shareValueAxisMaximum - $shareValueAxisMinimum;
    $shareValuePoints = [];
    foreach ($shareValueGrowth as $index => $rate) {
        $shareValuePoints[] = [
            'x' => count($shareValueGrowth) > 1
                ? 68 + ($index * (207 / (count($shareValueGrowth) - 1)))
                : 171.5,
            'y' => 100 - (($rate['value'] - $shareValueAxisMinimum) / $shareValueAxisRange * 72),
            'label' => $rate['label'],
            'date' => $rate['date'],
            'value' => $rate['value'],
        ];
    }
    $shareValuePolyline = implode(' ', array_map(
        static fn (array $point): string => $point['x'] . ',' . $point['y'],
        $shareValuePoints
    ));
    $shareValueTicks = [];
    for ($tickIndex = 0; $tickIndex < 4; $tickIndex++) {
        $shareValueTicks[] = [
            'y' => 22 + ($tickIndex * 26),
            'value' => $shareValueAxisMaximum - ($shareValueAxisRange * $tickIndex / 3),
        ];
    }
@endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        @if(auth()->user()->role === 'Member')
            <h3 class="mb-0">{{ $currentMember?->full_name }} Dashboard</h3>
            <small class="text-muted">{{ $currentMember?->member_code }} · Personal member overview</small>
        @else
            <h3 class="mb-0">Executive Dashboard</h3>
            <small class="text-muted">TRUST ALLIANCE operating overview</small>
        @endif
    </div>
</div>
@if(auth()->user()->role === 'Member')
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card metric-card h-100">
                <div class="card-body">
                    <div class="text-muted">Today NAV Rate</div>
                    <h3 class="mb-1">{{ $currentNav ? $currency . ' ' . number_format((float) $currentNav->nav_per_share, 4) : '—' }}</h3>
                    <small class="text-muted">{{ $currentNav?->effective_date?->format('d M Y') ?? 'No approved NAV' }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card metric-card h-100">
                <div class="card-body">
                    <div class="text-muted">My Share Value</div>
                    <h3 class="mb-1">{{ $currentNav ? $currency . ' ' . number_format($memberApprovedShares * (float) $currentNav->nav_per_share, 2) : '—' }}</h3>
                    <small class="text-muted">{{ number_format($memberApprovedShares, 4) }} approved shares</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card metric-card h-100">
                <div class="card-body">
                    <div class="text-muted">My Total Investment</div>
                    <h3 class="mb-1">{{ $currency }} {{ number_format($memberShareInvestment, 2) }}</h3>
                    <small class="text-muted">Approved share purchases</small>
                </div>
            </div>
        </div>
    </div>
@endif
@if(isset($dashboardModuleAccess['dashboard']) && auth()->user()->role !== 'Member')
<div class="row g-3">
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Registered Members</div><h2>{{ $members }}</h2></div><span class="material-symbols-rounded text-gold" style="font-size:38px">group</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Active Members</div><h2>{{ $activeMembers }}</h2></div><span class="material-symbols-rounded text-gold" style="font-size:38px">verified_user</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">All-Time Approved Shares</div><h2>{{ number_format((float) $shares, 4) }}</h2></div><span class="material-symbols-rounded text-gold" style="font-size:38px">handshake</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Total Approved Share Value</div><h2 class="h4 text-nowrap">{{ $totalApprovedShareValue !== null ? $currency . ' ' . number_format($totalApprovedShareValue, 2) : '—' }}</h2><small class="text-muted">Approved shares × current NAV</small></div><span class="material-symbols-rounded text-gold" style="font-size:38px">monitoring</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Total Project Investment</div><h2 class="h4 text-nowrap">{{ $currency }} {{ number_format($totalProjectInvestmentValue, 2) }}</h2><small class="text-muted">Approved investments</small></div><span class="material-symbols-rounded text-gold" style="font-size:38px">account_balance</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Project Investment Quantity</div><h2 class="h4 text-nowrap">{{ number_format($totalProjectInvestmentQuantity, 4) }} units</h2><small class="text-muted">Approved investments</small></div><span class="material-symbols-rounded text-gold" style="font-size:38px">dataset</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Total Received</div><h2 class="h4 text-nowrap">{{ $currency }} {{ number_format((float) $totalReceived, 2) }}</h2><small class="text-muted">Posted cash and bank debits</small></div><span class="material-symbols-rounded text-gold" style="font-size:38px">payments</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Total Income (YTD)</div><h2 class="h4 text-nowrap">{{ $currency }} {{ number_format($totalIncome, 2) }}</h2><small class="text-muted">Posted income accounts</small></div><span class="material-symbols-rounded text-gold" style="font-size:38px">trending_up</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Total Expense (YTD)</div><h2 class="h4 text-nowrap">{{ $currency }} {{ number_format($totalExpense, 2) }}</h2><small class="text-muted">Posted expense accounts</small></div><span class="material-symbols-rounded text-gold" style="font-size:38px">trending_down</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Approved Purchases This Month</div><h2>{{ $recentMonthPurchases }}</h2></div><span class="material-symbols-rounded text-gold" style="font-size:38px">shopping_cart</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Pending Share Purchases</div><h2>{{ $pendingSharePurchases }}</h2></div><span class="material-symbols-rounded text-gold" style="font-size:38px">pending_actions</span></div></div></div>
    <div class="col-md-3"><div class="card metric-card h-100"><div class="card-body d-flex justify-content-between"><div><div class="text-muted">Pending Member Applications</div><h2>{{ $pendingMemberApplications }}</h2></div><span class="material-symbols-rounded text-gold" style="font-size:38px">person_search</span></div></div></div>
</div>
<div class="row g-3 mt-1 dashboard-chart-row">
    <section class="col-lg-6" aria-labelledby="share-value-growth-heading">
        <div class="card chart-card share-value-chart-card">
            <div class="card-body">
                <h4 class="chart-heading mb-1" id="share-value-growth-heading">Share Value Growth</h4>
                <p class="chart-subheading mb-0">Approved NAV per share · last 6 months</p>
                @if($shareValuePoints !== [])
                    <div class="share-value-chart-wrap">
                        <svg class="growth-chart" viewBox="0 0 280 150" role="img" aria-label="Approved NAV per share trend for the last six months">
                            @foreach($shareValueTicks as $tick)
                                <line class="growth-chart-grid" x1="64" y1="{{ $tick['y'] }}" x2="278" y2="{{ $tick['y'] }}"></line>
                                <text class="growth-chart-label" x="60" y="{{ $tick['y'] + 3 }}" text-anchor="end">{{ number_format($tick['value'], 2) }}</text>
                            @endforeach
                            @if(count($shareValuePoints) > 1)
                                <polyline class="growth-chart-line" points="{{ $shareValuePolyline }}"></polyline>
                            @endif
                            @foreach($shareValuePoints as $point)
                                <circle class="growth-chart-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4">
                                    <title>{{ $currency }} {{ number_format($point['value'], 4) }} · {{ $point['date'] }}</title>
                                </circle>
                                <text class="growth-chart-label" x="{{ $point['x'] }}" y="132" text-anchor="middle">{{ $point['label'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                @else
                    <p class="chart-subheading text-center my-5">No approved NAV history in the last six months.</p>
                @endif
            </div>
        </div>
    </section>
    <section class="col-lg-6" aria-labelledby="share-growth-heading">
        <div class="dashboard-right-card-stack">
            <div class="card share-value-summary-card">
                <div class="card-body">
                    <small class="text-muted">Current approved NAV per share</small>
                    @if($currentNav)
                        <div class="h5 mb-0">{{ $currency }} {{ number_format((float) $currentNav->nav_per_share, 4) }}</div>
                        <small class="text-muted">Effective {{ $currentNav->effective_date->format('d M Y') }}</small>
                    @else
                        <div class="text-muted">No approved NAV</div>
                    @endif
                </div>
            </div>
            <div class="card chart-card share-growth-chart-card">
                <div class="card-body">
                    <h4 class="chart-heading mb-1" id="share-growth-heading">Share Growth</h4>
                    <p class="chart-subheading mb-0">Approved share purchases per month · last 6 months</p>
                    <svg class="growth-chart" viewBox="0 0 720 180" role="img" aria-label="Monthly approved share purchase quantities">
                        @foreach($growthTicks as $tick)
                            <line class="growth-chart-grid" x1="50" y1="{{ $tick['y'] }}" x2="690" y2="{{ $tick['y'] }}"></line>
                            <text class="growth-chart-label" x="42" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ number_format($growthMax * $tick['fraction'], 1) }}</text>
                        @endforeach
                        <polyline class="growth-chart-line" points="{{ $growthPolyline }}"></polyline>
                        @foreach($monthlyShareGrowth as $index => $month)
                            <circle class="growth-chart-point" cx="{{ $growthPoints[$index]['x'] }}" cy="{{ $growthPoints[$index]['y'] }}" r="5">
                                <title>{{ $month['label'] }}: {{ number_format($month['value'], 4) }} shares</title>
                            </circle>
                            <text class="growth-chart-label" x="{{ $growthPoints[$index]['x'] }}" y="166" text-anchor="middle">{{ $month['label'] }}</text>
                        @endforeach
                    </svg>
                    @if(array_sum(array_column($monthlyShareGrowth, 'value')) === 0.0)
                        <p class="chart-subheading text-center mb-0">No approved share purchases in this period.</p>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endif
@php
    $activeMemberVotingResolutions = $memberVotingResolutions->filter(
        fn ($resolution) => $resolution->meeting->scheduled_at->lessThanOrEqualTo(now())
    );
@endphp
@if($activeMemberVotingResolutions->isNotEmpty())
    <details class="card shadow-lg position-fixed member-voting-ballot" open style="right:1rem;bottom:1rem;z-index:1045;width:min(30rem, calc(100vw - 2rem));max-height:80vh;border-top:4px solid #2563eb">
        <summary class="card-header bg-white d-flex justify-content-between align-items-center gap-2" style="cursor:pointer">
            <span class="fw-semibold d-flex align-items-center gap-2"><span class="material-symbols-rounded text-primary">how_to_vote</span>Member voting ballot</span>
            <span class="badge text-bg-primary">{{ $activeMemberVotingResolutions->count() }} pending</span>
        </summary>
        <div class="p-3" style="max-height:68vh;overflow-y:auto">
            @foreach($activeMemberVotingResolutions as $resolution)
                @php($eligibleVote = $resolution->voters->first())
                <section class="border rounded p-3 mb-3">
                    <small class="text-muted d-block mb-1">Voting deadline: {{ $resolution->closes_at->format('d M Y, h:i A') }}</small>
                    <h6 class="mb-1">Agenda</h6>
                    <p class="mb-2">{{ $resolution->meeting->agenda }}</p>
                    <div class="fw-semibold mb-3">{{ $resolution->title }}</div>
                    <form method="POST" action="{{ route('governance.votes.store', $resolution) }}">
                        @csrf
                        <input type="hidden" name="return_to" value="dashboard">
                        <h6 class="mb-2">Voting option</h6>
                        <label class="form-label" for="dashboard-member-vote-{{ $resolution->id }}">Your member vote</label>
                        <select class="form-select mb-3" id="dashboard-member-vote-{{ $resolution->id }}" name="member_choice" required>
                            <option value="">Select a vote</option>
                            <option value="yes" @selected(old('member_choice') === 'yes')>Yes</option>
                            <option value="no" @selected(old('member_choice') === 'no')>No</option>
                            <option value="abstain" @selected(old('member_choice') === 'abstain')>Abstain</option>
                        </select>
                        @if((float) $eligibleVote->share_quantity > 0)
                            <label class="form-label" for="dashboard-share-vote-{{ $resolution->id }}">Share vote ({{ number_format((float) $eligibleVote->share_quantity, 4) }} shares)</label>
                            <select class="form-select mb-3" id="dashboard-share-vote-{{ $resolution->id }}" name="share_choice" required>
                                <option value="">Select a vote</option>
                                <option value="yes" @selected(old('share_choice') === 'yes')>Yes</option>
                                <option value="no" @selected(old('share_choice') === 'no')>No</option>
                                <option value="abstain" @selected(old('share_choice') === 'abstain')>Abstain</option>
                            </select>
                        @endif
                        <button class="btn btn-primary w-100" type="submit">Cast Ballot</button>
                    </form>
                </section>
            @endforeach
            <a class="btn btn-outline-secondary btn-sm w-100" href="{{ route('modules.show', 'governance') }}">View meetings and minutes</a>
        </div>
    </details>
@endif
@if($nextMemberVotingAt)
    <script>
        (() => {
            const scheduledAt = Date.parse(@json($nextMemberVotingAt->toIso8601String()));
            const refreshAtMeetingTime = () => {
                const millisecondsRemaining = scheduledAt - Date.now();
                if (millisecondsRemaining <= 0) {
                    window.location.reload();
                    return;
                }
                window.setTimeout(refreshAtMeetingTime, Math.min(millisecondsRemaining + 250, 2147483647));
            };
            refreshAtMeetingTime();
        })();
    </script>
@endif
@endsection
