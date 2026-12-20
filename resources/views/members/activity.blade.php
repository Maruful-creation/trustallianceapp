@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Monthly Purchase Activity</h3>
        <small class="text-muted">Approved share purchases and member activity review</small>
    </div>
</div>

<form method="GET" action="{{ route('modules.show', 'status') }}" class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="month">Activity month</label>
                <input class="form-control" id="month" name="month" type="month" value="{{ $month }}" required>
            </div>
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="member-search">Search members</label>
                <input class="form-control" id="member-search" name="search" type="search" value="{{ $search }}" placeholder="Name or member number">
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">
                    <span class="material-symbols-rounded" aria-hidden="true">search</span>Search
                </button>
                <a class="btn btn-outline-secondary" href="{{ route('modules.show', 'status') }}" aria-label="Show current month">
                    <span class="material-symbols-rounded" aria-hidden="true">refresh</span>
                </a>
            </div>
            <div class="col-md-2 text-md-end">
                <span class="badge text-bg-light border">{{ $monthLabel }}</span>
            </div>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Approved Shares</small><h5 class="mb-0 mt-1">{{ number_format($monthPurchasedQuantity, 4) }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Members with Purchases</small><h5 class="mb-0 mt-1">{{ $monthMemberCount }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Purchase Transactions</small><h5 class="mb-0 mt-1">{{ $monthPurchaseCount }}</h5></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card metric-card h-100"><div class="card-body"><small class="text-muted">Total Members</small><h5 class="mb-0 mt-1">{{ $totalMembers }}</h5></div></div></div>
</div>

<div class="alert alert-info">
    Only approved purchases count. A month qualifies when approved purchases total at least one share. Reviews use the six most recently completed calendar months; no monthly deadline or late fee applies, and no membership status changes without a committee decision.
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Member</th>
                    <th scope="col">Membership status</th>
                    <th scope="col" class="text-end">Approved shares</th>
                    <th scope="col" class="text-end">Purchases</th>
                    <th scope="col">Last approved purchase</th>
                    <th scope="col">Consecutive months below 1 share</th>
                    <th scope="col">Activity review</th>
                </tr>
            </thead>
            <tbody>
                @forelse($members as $member)
                    @php
                        $statusClass = match ($member->status) {
                            'active' => 'success',
                            'pending' => 'warning',
                            'rejected' => 'danger',
                            default => 'secondary',
                        };
                        $reviewClass = match ($member->activity_review) {
                            'Current' => 'success',
                            'Review due' => 'warning',
                            'Not active' => 'secondary',
                            default => 'light',
                        };
                    @endphp
                    <tr>
                        <td><strong>{{ $member->full_name }}</strong><small class="d-block text-muted">{{ $member->member_code }}</small></td>
                        <td><span class="badge text-bg-{{ $statusClass }}">{{ ucfirst($member->status) }}</span></td>
                        <td class="text-end">{{ number_format((float) $member->purchased_quantity, 4) }}</td>
                        <td class="text-end">{{ $member->purchase_count }}</td>
                        <td class="text-nowrap">{{ $member->last_purchase_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $member->status === 'active' ? $member->consecutive_inactive_months : '—' }}</td>
                        <td><span class="badge text-bg-{{ $reviewClass }}">{{ $member->activity_review }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No member records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($members->hasPages())
        <div class="p-3">{{ $members->links() }}</div>
    @endif
</div>

<section class="mt-5" aria-labelledby="inactivity-review-heading">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1" id="inactivity-review-heading">Six-Month Inactivity Review</h4>
            <small class="text-muted">Checks completed months through {{ \Illuminate\Support\Carbon::parse($reviewPeriodEnd)->format('F Y') }}.</small>
        </div>
        <span class="badge text-bg-{{ $inactivityCandidates->isEmpty() ? 'success' : 'warning' }}">{{ $inactivityCandidates->count() }} review{{ $inactivityCandidates->count() === 1 ? '' : 's' }} due</span>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Member</th>
                        <th scope="col">No-minimum months</th>
                        <th scope="col">Last approved purchase</th>
                        <th scope="col">Committee review</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inactivityCandidates as $candidate)
                        <tr>
                            <td><strong>{{ $candidate->full_name }}</strong><small class="d-block text-muted">{{ $candidate->member_code }}</small></td>
                            <td>{{ $candidate->consecutive_inactive_months }} consecutive months</td>
                            <td>{{ $candidate->last_purchase_at?->format('d M Y') ?? 'No purchase history' }}</td>
                            <td class="inactivity-review-actions">
                                @if(!$candidate->current_review)
                                    @if($canManageReviews)
                                        <details>
                                            <summary class="text-success fw-semibold">Issue committee notice</summary>
                                            <form method="POST" action="{{ route('inactivity-reviews.store', $candidate) }}" class="mt-2">
                                                @csrf
                                                <label class="form-label" for="notice-{{ $candidate->id }}">Notice text / contact summary</label>
                                                <textarea class="form-control mb-2" id="notice-{{ $candidate->id }}" name="notice_text" rows="3" minlength="10" maxlength="5000" required></textarea>
                                                <button class="btn btn-sm btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">send</span>Record Notice</button>
                                            </form>
                                        </details>
                                    @else
                                        <span class="badge text-bg-warning">Review due</span>
                                    @endif
                                @elseif($candidate->current_review->status === 'notice_sent')
                                    <details>
                                        <summary class="text-warning-emphasis fw-semibold">Notice sent · record decision</summary>
                                        <div class="small text-muted mt-2">{{ $candidate->current_review->notice_text }}</div>
                                        @if($canManageReviews)
                                            <form method="POST" action="{{ route('inactivity-reviews.decide', $candidate->current_review) }}" class="mt-2">
                                                @csrf
                                                <div class="mb-2">
                                                    <label class="form-label" for="response-{{ $candidate->id }}">Member response (optional)</label>
                                                    <textarea class="form-control" id="response-{{ $candidate->id }}" name="member_response" rows="2" maxlength="5000"></textarea>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label" for="decision-{{ $candidate->id }}">Committee decision</label>
                                                    <select class="form-select" id="decision-{{ $candidate->id }}" name="decision" required>
                                                        <option value="remain_active">Remain active</option>
                                                        <option value="follow_up">Follow-up required</option>
                                                        <option value="mark_inactive">Mark inactive</option>
                                                    </select>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label" for="effective-{{ $candidate->id }}">Effective date</label>
                                                    <input class="form-control" id="effective-{{ $candidate->id }}" name="effective_at" type="date" max="{{ now()->toDateString() }}">
                                                    <small class="text-muted">Required only when marking inactive.</small>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label" for="decision-notes-{{ $candidate->id }}">Decision notes</label>
                                                    <textarea class="form-control" id="decision-notes-{{ $candidate->id }}" name="decision_notes" rows="2" minlength="3" maxlength="5000" required></textarea>
                                                </div>
                                                <button class="btn btn-sm btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">gavel</span>Record Decision</button>
                                            </form>
                                        @endif
                                    </details>
                                @else
                                    <span class="badge text-bg-success">{{ ucfirst(str_replace('_', ' ', $candidate->current_review->decision)) }}</span>
                                    <small class="d-block text-muted">Decided {{ $candidate->current_review->decided_at?->format('d M Y') }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No active members currently meet the six-month review threshold.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="mt-5" aria-labelledby="committee-history-heading">
    <h4 class="mb-3" id="committee-history-heading">Committee Notices & Decisions</h4>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Issued</th><th scope="col">Member</th><th scope="col">Notice</th><th scope="col">Member response</th><th scope="col">Decision</th><th scope="col">Recorded by</th></tr></thead>
                <tbody>
                    @forelse($committeeReviews as $review)
                        <tr>
                            <td class="text-nowrap">{{ $review->notice_issued_at->format('d M Y') }}<small class="d-block text-muted">Review through {{ $review->review_period_end->format('M Y') }}</small></td>
                            <td><strong>{{ $review->member?->full_name ?? 'Deleted member' }}</strong><small class="d-block text-muted">{{ $review->member?->member_code ?? '—' }}</small></td>
                            <td>{{ $review->notice_text }}</td>
                            <td>{{ $review->member_response ?: '—' }}</td>
                            <td>
                                @if($review->decision)
                                    <strong>{{ ucfirst(str_replace('_', ' ', $review->decision)) }}</strong>
                                    <small class="d-block text-muted">{{ $review->decision_notes }}</small>
                                    @if($review->effective_at)
                                        <small class="d-block text-muted">Effective {{ $review->effective_at->format('d M Y') }}</small>
                                    @endif
                                @else
                                    <span class="badge text-bg-warning">Awaiting decision</span>
                                @endif
                            </td>
                            <td>{{ $review->decisionMaker?->name ?? $review->noticeIssuer?->name ?? 'Former user' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No committee notices have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="mt-5" aria-labelledby="member-status-history-heading">
    <h4 class="mb-3" id="member-status-history-heading">Member Status History</h4>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th scope="col">Date</th><th scope="col">Member</th><th scope="col">Previous status</th><th scope="col">New status</th><th scope="col">Reason</th><th scope="col">Recorded by</th></tr></thead>
                <tbody>
                    @forelse($statusHistory as $event)
                        <tr>
                            <td class="text-nowrap">{{ $event->created_at->format('d M Y H:i') }}</td>
                            <td><strong>{{ $event->full_name ?? 'Deleted member' }}</strong><small class="d-block text-muted">{{ $event->member_code ?? '—' }}</small></td>
                            <td>{{ $event->status_before ? ucfirst($event->status_before) : '—' }}</td>
                            <td>{{ ucfirst($event->status_after) }}</td>
                            <td>{{ $event->history_summary ?: ucwords(str_replace('.', ' ', $event->action)) }}</td>
                            <td>{{ $event->user?->name ?? 'Former or system user' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No member status changes have been recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
