@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Projects & Investments</h3>
        <small class="text-muted">Manage project proposals, investments, valuations, and external investors.</small>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Approved Investment Value</small><h5 class="mb-0 mt-1">{{ $currency }} {{ number_format($totalInvestmentValue, 2) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-4"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Approved Investment Quantity</small><h5 class="mb-0 mt-1">{{ number_format($totalInvestmentQuantity, 4) }} units</h5></div></div></div>
    <div class="col-sm-6 col-xl-4"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Pending Investment Approval</small><h5 class="mb-0 mt-1">{{ number_format($pendingInvestments) }}</h5></div></div></div>
</div>

<ul class="nav nav-tabs" id="project-tabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="proposals-tab" data-bs-toggle="tab" data-bs-target="#proposals" type="button" role="tab" aria-controls="proposals" aria-selected="true">Project Proposals</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="investments-tab" data-bs-toggle="tab" data-bs-target="#investments" type="button" role="tab" aria-controls="investments" aria-selected="false">Investment Ledger</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="valuations-tab" data-bs-toggle="tab" data-bs-target="#valuations" type="button" role="tab" aria-controls="valuations" aria-selected="false">Project Valuations</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="investors-tab" data-bs-toggle="tab" data-bs-target="#investors" type="button" role="tab" aria-controls="investors" aria-selected="false">External Investors</button></li>
</ul>

<div class="tab-content pt-3" id="project-tab-content">
    <section class="tab-pane fade show active" id="proposals" role="tabpanel" aria-labelledby="proposals-tab" tabindex="0">
        <form method="POST" action="{{ route('project-proposals.store') }}" class="card mb-4">
                @csrf
                <div class="card-header bg-white"><h5 class="mb-0">Submit Project Proposal</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label" for="proposal-project">Project name</label><input class="form-control" id="proposal-project" name="project_name" value="{{ old('project_name') }}" maxlength="255" required></div>
                        <div class="col-md-3"><label class="form-label" for="proposal-reference">Reference</label><input class="form-control" id="proposal-reference" name="reference" value="{{ old('reference') }}" maxlength="100" required></div>
                        <div class="col-md-2"><label class="form-label" for="proposal-value">Proposed value ({{ $currency }})</label><input class="form-control" id="proposal-value" name="proposed_value" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('proposed_value') }}" required></div>
                        <div class="col-md-3"><label class="form-label" for="proposal-quantity">Proposed quantity (units)</label><input class="form-control" id="proposal-quantity" name="proposed_quantity" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('proposed_quantity') }}" required></div>
                        <div class="col-12"><label class="form-label" for="proposal-purpose">Purpose</label><textarea class="form-control" id="proposal-purpose" name="purpose" rows="2" maxlength="2000" required>{{ old('purpose') }}</textarea></div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Submit for Approval</button></div>
        </form>
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">Project Proposals</h5></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Reference</th><th>Project</th><th>Purpose</th><th class="text-end">Proposed Value</th><th class="text-end">Quantity</th><th>Status</th>@if($canManageProjects)<th>Review</th>@endif</tr></thead>
                    <tbody>
                        @forelse($proposals as $proposal)
                            <tr>
                                <td>{{ $proposal->reference }}</td>
                                <td>{{ $proposal->project_name }}</td>
                                <td>{{ $proposal->purpose }}</td>
                                <td class="text-end">{{ $currency }} {{ number_format((float) $proposal->proposed_value, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $proposal->proposed_quantity, 4) }}</td>
                                <td><span class="badge text-bg-{{ $proposal->status === 'approved' ? 'success' : ($proposal->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($proposal->status) }}</span>@if($proposal->review_notes)<small class="d-block text-muted">{{ $proposal->review_notes }}</small>@endif</td>
                                @if($canManageProjects)
                                    <td>
                                        @if($proposal->status === 'pending')
                                            <div class="d-flex flex-wrap gap-2">
                                                <form method="POST" action="{{ route('project-proposals.review', $proposal) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-success" type="submit">Approve</button></form>
                                                <form method="POST" action="{{ route('project-proposals.review', $proposal) }}" class="d-flex gap-1">@csrf<input type="hidden" name="decision" value="rejected"><input class="form-control form-control-sm" name="review_notes" placeholder="Reason" aria-label="Rejection reason" required><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
                                            </div>
                                        @else
                                            <span class="text-muted">Reviewed</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManageProjects ? 7 : 6 }}" class="text-center text-muted py-4">No project proposals have been submitted.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($proposals->hasPages())<div class="p-3">{{ $proposals->links() }}</div>@endif
        </div>
    </section>

    <section class="tab-pane fade" id="investments" role="tabpanel" aria-labelledby="investments-tab" tabindex="0">
        @if($canManageProjects)
            <form method="POST" action="{{ route('project-investments.store') }}" class="card mb-4">
                @csrf
                <div class="card-header bg-white"><h5 class="mb-0">Add Project Investment</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label" for="investment-project">Project name</label><input class="form-control" id="investment-project" name="project_name" value="{{ old('project_name') }}" maxlength="255" required></div>
                        <div class="col-md-3"><label class="form-label" for="investment-reference">Reference</label><input class="form-control" id="investment-reference" name="reference" value="{{ old('reference') }}" maxlength="100" required></div>
                        <div class="col-md-2"><label class="form-label" for="investment-date">Date</label><input class="form-control" id="investment-date" name="transaction_date" type="date" value="{{ old('transaction_date', now()->toDateString()) }}" required></div>
                        <div class="col-md-3"><label class="form-label" for="investment-amount">Investment value ({{ $currency }})</label><input class="form-control" id="investment-amount" name="amount" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('amount') }}" required></div>
                        <div class="col-md-3"><label class="form-label" for="investment-quantity">Investment quantity (units)</label><input class="form-control" id="investment-quantity" name="quantity" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('quantity') }}" required></div>
                        <div class="col-md-9"><label class="form-label" for="investment-description">Description</label><input class="form-control" id="investment-description" name="description" value="{{ old('description') }}" maxlength="1000"></div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Submit for Approval</button></div>
            </form>
        @endif
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">Investment Records</h5></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Date</th><th>Reference</th><th>Project</th><th class="text-end">Quantity (units)</th><th class="text-end">Value ({{ $currency }})</th><th>Status</th>@if($canManageProjects)<th>Action</th>@endif</tr></thead>
                    <tbody>
                        @forelse($investments as $investment)
                            <tr>
                                <td class="text-nowrap">{{ $investment->transaction_date->format('d M Y') }}</td>
                                <td>{{ $investment->reference }}</td>
                                <td><strong>{{ $investment->project_name }}</strong>@if($investment->description)<small class="d-block text-muted">{{ $investment->description }}</small>@endif</td>
                                <td class="text-end">{{ number_format((float) $investment->quantity, 4) }}</td>
                                <td class="text-end">{{ number_format((float) $investment->amount, 2) }}</td>
                                <td><span class="badge text-bg-{{ $investment->status === 'approved' ? 'success' : ($investment->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($investment->status) }}</span></td>
                                @if($canManageProjects)<td>@if($investment->status === 'pending')<form method="POST" action="{{ route('project-investments.approve', $investment) }}">@csrf<button class="btn btn-sm btn-success" type="submit">Approve</button></form>@else<span class="text-muted">—</span>@endif</td>@endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $canManageProjects ? 7 : 6 }}" class="text-center text-muted py-4">No project investments have been recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($investments->hasPages())<div class="p-3">{{ $investments->links() }}</div>@endif
        </div>
    </section>

    <section class="tab-pane fade" id="valuations" role="tabpanel" aria-labelledby="valuations-tab" tabindex="0">
        <form method="POST" action="{{ route('project-valuations.store') }}" class="card mb-4">
                @csrf
                <div class="card-header bg-white"><h5 class="mb-0">Submit Project Valuation</h5></div>
                <div class="card-body"><div class="row g-3">
                    <div class="col-md-4"><label class="form-label" for="valuation-project">Project name</label><input class="form-control" id="valuation-project" name="project_name" value="{{ old('project_name') }}" maxlength="255" required></div>
                    <div class="col-md-3"><label class="form-label" for="valuation-date">Valuation date</label><input class="form-control" id="valuation-date" name="valuation_date" type="date" value="{{ old('valuation_date', now()->toDateString()) }}" required></div>
                    <div class="col-md-3"><label class="form-label" for="valuation-value">Value ({{ $currency }})</label><input class="form-control" id="valuation-value" name="value" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('value') }}" required></div>
                    <div class="col-md-12"><label class="form-label" for="valuation-notes">Notes</label><textarea class="form-control" id="valuation-notes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea></div>
                </div></div>
                <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Submit for Approval</button></div>
        </form>
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">Project Valuations</h5></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Date</th><th>Project</th><th>Notes</th><th class="text-end">Value ({{ $currency }})</th><th>Status</th>@if($canManageProjects)<th>Review</th>@endif</tr></thead>
                <tbody>
                    @forelse($valuations as $valuation)
                        <tr>
                            <td class="text-nowrap">{{ $valuation->valuation_date->format('d M Y') }}</td><td>{{ $valuation->project_name }}</td><td>{{ $valuation->notes }}</td><td class="text-end">{{ number_format((float) $valuation->value, 2) }}</td>
                            <td><span class="badge text-bg-{{ $valuation->status === 'approved' ? 'success' : ($valuation->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($valuation->status) }}</span>@if($valuation->review_notes)<small class="d-block text-muted">{{ $valuation->review_notes }}</small>@endif</td>
                            @if($canManageProjects)<td>@if($valuation->status === 'pending')
                                <div class="d-flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('project-valuations.review', $valuation) }}">@csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-success" type="submit">Approve</button></form>
                                    <form method="POST" action="{{ route('project-valuations.review', $valuation) }}" class="d-flex gap-1">@csrf<input type="hidden" name="decision" value="rejected"><input class="form-control form-control-sm" name="review_notes" placeholder="Reason" aria-label="Rejection reason" required><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
                                </div>
                            @else<span class="text-muted">Reviewed</span>@endif</td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canManageProjects ? 6 : 5 }}" class="text-center text-muted py-4">No project valuations have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if($valuations->hasPages())<div class="p-3">{{ $valuations->links() }}</div>@endif
        </div>
    </section>

    <section class="tab-pane fade" id="investors" role="tabpanel" aria-labelledby="investors-tab" tabindex="0">
        @if($canManageProjects)
            <form method="POST" action="{{ route('external-investors.store') }}" class="card mb-4">
                @csrf
                <div class="card-header bg-white"><h5 class="mb-0">Register External Investor</h5></div>
                <div class="card-body"><div class="row g-3">
                    <div class="col-md-4"><label class="form-label" for="investor-name">Investor name</label><input class="form-control" id="investor-name" name="investor_name" value="{{ old('investor_name') }}" maxlength="255" required></div>
                    <div class="col-md-4"><label class="form-label" for="investor-project">Project</label><input class="form-control" id="investor-project" name="project_name" value="{{ old('project_name') }}" maxlength="255" required></div>
                    <div class="col-md-4"><label class="form-label" for="investor-contact">Contact details</label><input class="form-control" id="investor-contact" name="contact_details" value="{{ old('contact_details') }}" maxlength="255" required></div>
                    <div class="col-md-3"><label class="form-label" for="investor-value">Investment value ({{ $currency }})</label><input class="form-control" id="investor-value" name="investment_value" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('investment_value') }}" required></div>
                    <div class="col-md-3"><label class="form-label" for="investor-quantity">Quantity (units)</label><input class="form-control" id="investor-quantity" name="quantity" type="number" min="0.0001" max="900000000000" step="0.0001" value="{{ old('quantity') }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="investor-notes">Notes</label><input class="form-control" id="investor-notes" name="notes" value="{{ old('notes') }}" maxlength="2000"></div>
                </div></div>
                <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Register Investor</button></div>
            </form>
        @endif
        <div class="card">
            <div class="card-header bg-white"><h5 class="mb-0">External Investor Register</h5></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>Investor</th><th>Project</th><th>Contact</th><th class="text-end">Value ({{ $currency }})</th><th class="text-end">Quantity</th><th>Notes</th></tr></thead>
                <tbody>
                    @forelse($externalInvestors as $investor)
                        <tr><td>{{ $investor->investor_name }}</td><td>{{ $investor->project_name }}</td><td>{{ $investor->contact_details }}</td><td class="text-end">{{ number_format((float) $investor->investment_value, 2) }}</td><td class="text-end">{{ number_format((float) $investor->quantity, 4) }}</td><td>{{ $investor->notes }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No external investors have been registered.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if($externalInvestors->hasPages())<div class="p-3">{{ $externalInvestors->links() }}</div>@endif
        </div>
    </section>
</div>
@endsection
