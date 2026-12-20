@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">NAV Management</h3>
        <small class="text-muted">Approved NAV rates are used automatically for new share purchase requests.</small>
        <small class="d-block text-muted">Initial face value: {{ $currency }} {{ number_format($shareFaceValue, 0) }} per share. NAV may change as the fund’s net assets change.</small>
    </div>
</div>

@if($currentRate)
    <div class="card metric-card mb-4">
        <div class="card-body">
            <small class="text-muted">Current approved NAV per share</small>
            <h4 class="mb-1 mt-1">{{ $currency }} {{ number_format((float) $currentRate->nav_per_share, 4) }}</h4>
            <small class="text-muted">Effective {{ $currentRate->effective_date->format('d M Y') }} · {{ ucfirst($currentRate->calculation_mode) }} calculation</small>
        </div>
    </div>
@else
    <div class="alert alert-warning">No approved NAV is effective today. Share purchase requests are disabled until a NAV rate is added and approved.</div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <h5 class="mb-1">Automatic NAV Preview</h5>
        <small class="text-muted">Uses posted ledger balances and approved share purchases through today.</small>
        <div class="row g-3 mt-1">
            <div class="col-sm-6 col-lg-3"><small class="text-muted">Total assets</small><div class="fw-semibold">{{ $currency }} {{ number_format($previewSnapshot['total_assets'], 4) }}</div></div>
            <div class="col-sm-6 col-lg-3"><small class="text-muted">Total liabilities</small><div class="fw-semibold">{{ $currency }} {{ number_format($previewSnapshot['total_liabilities'], 4) }}</div></div>
            <div class="col-sm-6 col-lg-3"><small class="text-muted">Approved shares</small><div class="fw-semibold">{{ number_format($previewSnapshot['active_share_count'], 4) }}</div></div>
            <div class="col-sm-6 col-lg-3"><small class="text-muted">Calculated NAV per share</small><div class="fw-semibold">{{ $previewSnapshot['nav_per_share'] !== null && $previewSnapshot['nav_per_share'] > 0 ? $currency . ' ' . number_format($previewSnapshot['nav_per_share'], 4) : 'Not available' }}</div></div>
        </div>
        <small class="d-block text-muted mt-2">Formula: (total assets − total liabilities) ÷ total approved shares. Pending and rejected purchases are excluded.</small>
    </div>
</div>

@if($canManage)
    <form method="POST" action="{{ route('nav-rates.store') }}" class="card mb-4">
        @csrf
        <div class="card-header bg-white"><h5 class="mb-0">Submit NAV Rate</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label" for="nav-mode">Calculation mode</label>
                    <select class="form-select" id="nav-mode" name="mode" required>
                        <option value="automatic" @selected(old('mode', $defaultMode) === 'automatic')>Automatic from assets, liabilities, and shares</option>
                        <option value="manual" @selected(old('mode', $defaultMode) === 'manual')>Manual NAV entry</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <label class="form-label" for="nav-effective-date">Effective date</label>
                    <input class="form-control" id="nav-effective-date" name="effective_date" type="date" value="{{ old('effective_date', now()->toDateString()) }}" required>
                </div>
                <div class="col-sm-6 col-lg-4" id="manual-nav-field">
                    <label class="form-label" for="nav-value">Manual NAV per share ({{ $currency }})</label>
                    <input class="form-control" id="nav-value" name="nav_per_share" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('nav_per_share', $currentRate ? '' : number_format($shareFaceValue, 4, '.', '')) }}">
                </div>
                <div class="col-12">
                    <small class="text-muted">The initial NAV must be entered manually at the {{ $currency }} {{ number_format($shareFaceValue, 0) }} face value. Later NAVs can be calculated from posted assets and liabilities or entered manually. Drafts require approval before use.</small>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save NAV Draft</button>
                </div>
            </div>
            <small class="d-block text-muted mt-2">Approved rates are immutable. Submit a new NAV rate to change the value.</small>
        </div>
    </form>
@endif

<div class="card">
    <div class="card-header bg-white"><h5 class="mb-0">NAV History</h5></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th scope="col">Effective date</th><th scope="col">Mode</th><th scope="col">Assets ({{ $currency }})</th><th scope="col">Liabilities ({{ $currency }})</th><th scope="col">Approved shares</th><th scope="col">NAV per share ({{ $currency }})</th><th scope="col">Status</th><th scope="col">Submitted by</th><th scope="col">Approved by</th><th scope="col" class="text-end">Action</th></tr>
            </thead>
            <tbody>
                @forelse($rates as $rate)
                    <tr>
                        <td>{{ $rate->effective_date->format('d M Y') }}</td>
                        <td>{{ ucfirst($rate->calculation_mode) }}</td>
                        <td>{{ $rate->total_assets !== null ? number_format((float) $rate->total_assets, 4) : '—' }}</td>
                        <td>{{ $rate->total_liabilities !== null ? number_format((float) $rate->total_liabilities, 4) : '—' }}</td>
                        <td>{{ $rate->active_share_count !== null ? number_format((float) $rate->active_share_count, 4) : '—' }}</td>
                        <td class="fw-semibold">{{ number_format((float) $rate->nav_per_share, 4) }}</td>
                        <td><span class="badge text-bg-{{ $rate->status === 'approved' ? 'success' : 'warning' }}">{{ ucfirst($rate->status) }}</span></td>
                        <td>{{ $rate->creator?->name ?? 'Former user' }}</td>
                        <td>{{ $rate->approver?->name ?? '—' }}</td>
                        <td class="text-end">
                            @if($canManage && $rate->status === 'draft')
                                @if(auth()->user()->role === 'Super Admin' || $rate->created_by !== auth()->id())
                                    <form method="POST" action="{{ route('nav-rates.approve', $rate) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                    </form>
                                @else
                                    <span class="text-muted small">Awaiting another approver</span>
                                @endif
                            @else
                                <span class="text-muted small">Immutable</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">No NAV rates have been recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($rates->hasPages())
        <div class="p-3">{{ $rates->links() }}</div>
    @endif
</div>
<script>
(() => {
    const mode = document.getElementById('nav-mode');
    const manualField = document.getElementById('manual-nav-field');
    const navInput = document.getElementById('nav-value');
    if (!mode || !manualField || !navInput) return;
    const updateMode = () => {
        const manual = mode.value === 'manual';
        manualField.hidden = !manual;
        navInput.disabled = !manual;
        navInput.required = manual;
    };
    mode.addEventListener('change', updateMode);
    updateMode();
})();
</script>
@endsection
