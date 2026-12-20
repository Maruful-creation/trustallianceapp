@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-1 d-flex align-items-center gap-2"><span class="material-symbols-rounded text-gold">approval</span>Approval Center</h3>
        <small class="text-muted">Pending requests from implemented ERP workflows</small>
    </div>
    @if(auth()->user()->role === 'Super Admin')
        <a class="btn btn-primary" href="{{ route('admin.dashboard') }}"><span class="material-symbols-rounded" aria-hidden="true">admin_panel_settings</span>Admin Control Center</a>
    @endif
</div>

@unless(auth()->user()->role === 'Super Admin')
    <div class="alert alert-warning d-flex gap-2 align-items-start">
        <span class="material-symbols-rounded">gavel</span>
        <div><strong>Approval safeguards:</strong> Sensitive approvals require authorized roles and maker-checker separation. Constitutional member-vote thresholds must also be met where applicable.</div>
    </div>
@endunless

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 d-flex gap-2 align-items-center"><span class="material-symbols-rounded text-gold">payments</span>Share Purchase Approvals</h5>
        <span class="badge text-bg-warning">{{ $shareRequests->count() }} pending</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Request</th><th>Member</th><th>Shares</th><th>Amount</th><th>Payment Ref.</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($shareRequests as $transaction)
                <tr>
                    <td>#{{ $transaction->id }}<div class="small text-muted">{{ $transaction->created_at->format('d M Y') }}</div></td>
                    <td>{{ $transaction->member->full_name }}<div class="small text-muted">{{ $transaction->member->member_code }}</div></td>
                    <td>{{ $transaction->quantity }}</td>
                    <td>{{ $currency }} {{ number_format((float) $transaction->gross_amount, 2) }}</td>
                    <td>{{ $transaction->payment_reference }}</td>
                    <td class="text-nowrap">
                        <div class="approval-actions">
                        @if(auth()->user()->role === 'Super Admin')
                            <button type="button" class="btn btn-sm btn-outline-primary btn-icon" data-bs-toggle="modal" data-bs-target="#editShare{{ $transaction->id }}" aria-label="Edit share request" title="Edit share request">
                                <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                            </button>
                        @endif
                        @if(!$canApproveShares)
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" disabled aria-label="Approval unavailable" title="An authorized approver role is required">
                                <span class="material-symbols-rounded" aria-hidden="true">lock</span>
                            </button>
                        @elseif(auth()->user()->role !== 'Super Admin' && in_array(auth()->id(), [$transaction->created_by, $transaction->updated_by], true))
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" disabled aria-label="Cannot approve your own request" title="Maker-checker separation prevents self-approval">
                                <span class="material-symbols-rounded" aria-hidden="true">block</span>
                            </button>
                        @else
                            <form method="POST" action="{{ route('shares.approve', $transaction) }}" class="d-inline-flex m-0">
                                @csrf
                                <button class="btn btn-sm btn-success btn-icon" aria-label="Approve and post share purchase" title="Approve and post share purchase"><span class="material-symbols-rounded" aria-hidden="true">task_alt</span></button>
                            </form>
                        @endif
                        @if(auth()->user()->role === 'Super Admin')
                            <button type="button" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="modal" data-bs-target="#rejectShare{{ $transaction->id }}" aria-label="Reject share request" title="Reject share request">
                                <span class="material-symbols-rounded" aria-hidden="true">cancel</span>
                            </button>
                        @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No pending share purchase approvals.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->role === 'Super Admin')
    @foreach($shareRequests as $transaction)
        <div class="modal fade" id="editShare{{ $transaction->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('approvals.shares.update', $transaction) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Pending Share Request #{{ $transaction->id }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label" for="edit-share-amount-{{ $transaction->id }}">Amount to pay (Taka)</label><input class="form-control edit-share-amount" id="edit-share-amount-{{ $transaction->id }}" type="number" inputmode="decimal" name="gross_amount" min="0.0001" max="900000000000" step="0.0001" value="{{ $transaction->gross_amount }}" data-nav-id="edit-share-nav-{{ $transaction->id }}" data-quantity-id="edit-share-quantity-{{ $transaction->id }}" required></div>
                        <div class="mb-3"><label class="form-label" for="edit-share-nav-{{ $transaction->id }}">NAV value per share (Taka)</label><input class="form-control edit-share-nav" id="edit-share-nav-{{ $transaction->id }}" type="number" value="{{ $transaction->nav_per_share }}" readonly></div>
                        <div class="alert alert-light border mb-3">Calculated share quantity: <strong><output id="edit-share-quantity-{{ $transaction->id }}">{{ number_format((float) $transaction->quantity, 4) }}</output></strong> shares</div>
                        <div class="mb-3"><label class="form-label">Payment method</label><select class="form-select" name="payment_method" required><option value="Bank" @selected($transaction->payment_method === 'Bank')>Bank</option><option value="Cash" @selected($transaction->payment_method === 'Cash')>Cash</option></select></div>
                        <div class="mb-3"><label class="form-label">Payment reference</label><input class="form-control" name="payment_reference" maxlength="255" value="{{ $transaction->payment_reference }}" required></div>
                        <div class="small text-muted">Edits are audited. Super Admin can approve or reject any pending request.</div>
                    </div>
                    <div class="modal-footer"><button class="btn btn-primary"><span class="material-symbols-rounded" aria-hidden="true">save</span>Save Changes</button></div>
                </form>
            </div>
        </div>
        <div class="modal fade" id="rejectShare{{ $transaction->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('approvals.shares.reject', $transaction) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Reject Share Request #{{ $transaction->id }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Reason for rejection</label>
                        <textarea class="form-control" name="reason" minlength="10" maxlength="1000" rows="3" required></textarea>
                    </div>
                    <div class="modal-footer"><button class="btn btn-danger"><span class="material-symbols-rounded" aria-hidden="true">cancel</span>Reject Request</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endif

<script>
(() => {
    const updateQuantity = (amount) => {
        const nav = document.getElementById(amount.dataset.navId);
        const quantity = document.getElementById(amount.dataset.quantityId);
        if (!nav || !quantity) return;
        const amountValue = Number(amount.value);
        const navValue = Number(nav.value);
        quantity.value = amountValue > 0 && navValue > 0
            ? (Math.round((amountValue / navValue) * 10000) / 10000).toFixed(4)
            : '—';
    };
    document.querySelectorAll('.edit-share-amount').forEach((amount) => {
        const nav = document.getElementById(amount.dataset.navId);
        amount.addEventListener('input', () => updateQuantity(amount));
        nav?.addEventListener('input', () => updateQuantity(amount));
    });
})();
</script>

<div class="card mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 d-flex gap-2 align-items-center"><span class="material-symbols-rounded text-gold">group_add</span>Membership Applications</h5>
        <span class="badge text-bg-warning">{{ $memberApplications->count() }} awaiting review</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Application</th><th>Applicant</th><th>Mobile</th><th>Share quantity</th><th>Documents</th><th>Submitted</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($memberApplications as $member)
                <tr>
                    <td>{{ $member->member_code }}</td>
                    <td>{{ $member->full_name }}</td>
                    <td>{{ $member->mobile }}</td>
                    <td>{{ $member->committed_share_quantity !== null ? number_format((float) $member->committed_share_quantity, 4) : '—' }}</td>
                    <td>
                        @if(auth()->user()->role === 'Super Admin')
                            <div class="approval-actions">
                                @foreach(['nid' => ['badge', 'NID', 'nid_document_path'], 'profile' => ['person', 'Profile image', 'profile_image_path'], 'signature' => ['draw', 'Signature', 'signature_image_path']] as $document => $details)
                                    @if($member->{$details[2]})
                                        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.members.documents.download', [$member, $document]) }}" aria-label="Download {{ $details[1] }}" title="Download {{ $details[1] }}"><span class="material-symbols-rounded" aria-hidden="true">{{ $details[0] }}</span></a>
                                    @endif
                                @endforeach
                                @foreach($member->nominees as $nominee)
                                    <div class="small">
                                        {{ $nominee->name }} ({{ number_format((float) $nominee->percentage, 2) }}%)
                                        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.nominees.documents.download', [$member, $nominee, 'photo']) }}" aria-label="Download {{ $nominee->name }} photo" title="Download nominee photo"><span class="material-symbols-rounded" aria-hidden="true">person</span></a>
                                        <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.nominees.documents.download', [$member, $nominee, 'nid']) }}" aria-label="Download {{ $nominee->name }} NID" title="Download nominee NID"><span class="material-symbols-rounded" aria-hidden="true">badge</span></a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>{{ $member->created_at->format('d M Y') }}</td>
                    <td class="text-nowrap">
                        @if(auth()->user()->role === 'Super Admin')
                            <div class="approval-actions">
                            <form method="POST" action="{{ route('approvals.members.approve', $member) }}" class="d-inline-flex m-0">
                                @csrf
                                <button class="btn btn-sm btn-success btn-icon" aria-label="Approve membership application" title="Approve membership application"><span class="material-symbols-rounded" aria-hidden="true">person_add</span></button>
                            </form>
                            <form method="POST" action="{{ route('approvals.members.reject', $member) }}" class="d-inline-flex m-0">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger btn-icon" aria-label="Reject membership application" title="Reject membership application"><span class="material-symbols-rounded" aria-hidden="true">person_remove</span></button>
                            </form>
                            </div>
                        @else
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" disabled aria-label="Awaiting Super Admin decision" title="Awaiting Super Admin decision"><span class="material-symbols-rounded" aria-hidden="true">lock</span></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No pending membership applications.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->role === 'Super Admin')
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.users') }}"><span class="material-symbols-rounded" aria-hidden="true">manage_accounts</span>Users & Roles</a>
        <a class="btn btn-outline-primary" href="{{ route('admin.modules') }}"><span class="material-symbols-rounded" aria-hidden="true">widgets</span>Module Control</a>
        <a class="btn btn-outline-primary" href="{{ route('admin.audit') }}"><span class="material-symbols-rounded" aria-hidden="true">history</span>Audit Trail</a>
    </div>
@endif
@endsection
