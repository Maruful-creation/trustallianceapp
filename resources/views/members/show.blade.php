@extends('layouts.app')
@section('content')
<div class="member-cv-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    @if(auth()->user()->role === 'Member')
        <a class="btn btn-outline-secondary" href="{{ route('member.status') }}">
            <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Status
        </a>
    @else
        <a class="btn btn-outline-secondary" href="{{ route('members') }}">
            <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>Members
        </a>
    @endif
    <div class="approval-actions">
        <button type="button" class="btn btn-outline-primary" data-print-profile>
            <span class="material-symbols-rounded" aria-hidden="true">print</span>Print CV
        </button>
        @if(auth()->user()->role === 'Super Admin')
            <a class="btn btn-primary" href="{{ route('members.edit', $member) }}" aria-label="Edit member profile" title="Edit member profile">
                <span class="material-symbols-rounded" aria-hidden="true">edit</span>Edit
            </a>
        @endif
    </div>
</div>

<article class="member-cv">
    <header class="member-cv-header">
        <div class="member-cv-avatar">
            @if((auth()->user()->role === 'Super Admin'
                || (auth()->user()->role === 'Member' && (int) $member->user_id === (int) auth()->id())) && $member->profile_image_path)
                <img src="{{ route('admin.members.profile-photo', $member) }}" alt="{{ $member->full_name }} profile photo">
            @else
                <span>{{ collect(explode(' ', trim($member->full_name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
            @endif
        </div>
        <div class="member-cv-heading">
            <div class="member-cv-eyebrow">TRUST ALLIANCE · MEMBER PROFILE</div>
            <h1>{{ $member->full_name }}</h1>
            <div class="member-cv-profession">{{ $member->profession ?: 'Member' }}</div>
            <div class="member-cv-tags">
                <span>{{ $member->member_code }}</span>
                <span class="member-cv-status member-cv-status-{{ $member->status }}">{{ ucfirst($member->status) }}</span>
            </div>
        </div>
    </header>

    <div class="member-cv-grid">
        <aside class="member-cv-sidebar">
            <section class="member-cv-section">
                <h2><span class="material-symbols-rounded" aria-hidden="true">contact_page</span>Contact</h2>
                <div class="member-cv-detail">
                    <span class="material-symbols-rounded" aria-hidden="true">call</span>
                    <div><small>Mobile</small><strong>{{ $member->mobile }}</strong></div>
                </div>
                <div class="member-cv-detail">
                    <span class="material-symbols-rounded" aria-hidden="true">mail</span>
                    <div><small>Email</small><strong>{{ $member->email ?: '—' }}</strong></div>
                </div>
            </section>

            <section class="member-cv-section">
                <h2><span class="material-symbols-rounded" aria-hidden="true">person</span>Personal Details</h2>
                <div class="member-cv-fact"><small>Date of birth</small><strong>{{ $member->date_of_birth?->format('d M Y') ?? '—' }}</strong></div>
                <div class="member-cv-fact"><small>Father</small><strong>{{ $member->father_name ?: '—' }}</strong></div>
                <div class="member-cv-fact"><small>Mother</small><strong>{{ $member->mother_name ?: '—' }}</strong></div>
            </section>
        </aside>

        <div class="member-cv-main">
            <section class="member-cv-section">
                <h2><span class="material-symbols-rounded" aria-hidden="true">badge</span>Membership Details</h2>
                <div class="member-cv-membership-grid">
                    <div class="member-cv-stat">
                        <small>Current share quantity</small>
                        <strong>{{ number_format($currentShareQuantity, 4) }}</strong>
                    </div>
                    <div class="member-cv-stat">
                        <small>Profession</small>
                        <strong>{{ $member->profession ?: '—' }}</strong>
                    </div>
                    <div class="member-cv-stat">
                        <small>Registered</small>
                        <strong>{{ $member->created_at->format('d M Y') }}</strong>
                    </div>
                    <div class="member-cv-stat">
                        <small>Member status</small>
                        <strong>{{ ucfirst($member->status) }}</strong>
                    </div>
                </div>
            </section>

            <section class="member-cv-section">
                <h2><span class="material-symbols-rounded" aria-hidden="true">groups</span>Nominee Allocation</h2>
                @forelse($member->nominees as $nominee)
                    <div class="member-cv-nominee">
                        <div class="member-cv-nominee-top">
                            <div class="member-cv-nominee-details">
                                @if($nominee->photo_path)
                                    <img class="member-cv-nominee-photo" src="{{ route('members.nominees.photo', [$member, $nominee]) }}" alt="{{ $nominee->name }} photo">
                                @else
                                    <span class="member-cv-nominee-photo member-cv-nominee-photo-empty material-symbols-rounded" aria-hidden="true">person</span>
                                @endif
                                <div class="member-cv-nominee-info">
                                    <strong>{{ $nominee->name }}</strong>
                                    <small>{{ $nominee->relationship }} · {{ $nominee->mobile }}</small>
                                    @if(auth()->user()->role === 'Super Admin')
                                        <small>NID: {{ $nominee->nid_number }}</small>
                                    @endif
                                </div>
                            </div>
                            <strong class="member-cv-percentage">{{ number_format((float) $nominee->percentage, 2) }}%</strong>
                        </div>
                        <div class="member-cv-progress" role="img" aria-label="{{ number_format((float) $nominee->percentage, 2) }} percent allocation">
                            <span style="width: {{ min(100, max(0, (float) $nominee->percentage)) }}%"></span>
                        </div>
                        @if(auth()->user()->role === 'Super Admin')
                            <div class="approval-actions mt-2">
                                <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.nominees.documents.download', [$member, $nominee, 'photo']) }}" aria-label="Download {{ $nominee->name }} photo" title="Download nominee photo"><span class="material-symbols-rounded" aria-hidden="true">person</span></a>
                                <a class="btn btn-sm btn-outline-primary btn-icon" href="{{ route('admin.nominees.documents.download', [$member, $nominee, 'nid']) }}" aria-label="Download {{ $nominee->name }} NID" title="Download nominee NID"><span class="material-symbols-rounded" aria-hidden="true">badge</span></a>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="member-cv-empty mb-0">No nominees are recorded for this member.</p>
                @endforelse
            </section>

            @if(auth()->user()->role === 'Super Admin')
                <section class="member-cv-section">
                    <h2><span class="material-symbols-rounded" aria-hidden="true">folder_open</span>Identity Documents</h2>
                    <div class="approval-actions">
                        @foreach(['nid' => ['badge', 'NID', 'nid_document_path'], 'profile' => ['person', 'Profile image', 'profile_image_path'], 'signature' => ['draw', 'Signature', 'signature_image_path']] as $document => $details)
                            @if($member->{$details[2]})
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.members.documents.download', [$member, $document]) }}">
                                    <span class="material-symbols-rounded" aria-hidden="true">{{ $details[0] }}</span>{{ $details[1] }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </section>

                <section class="member-cv-section member-cv-history">
                    <h2><span class="material-symbols-rounded" aria-hidden="true">history</span>Financial & Member History</h2>
                    <h3 class="h6 mt-3 mb-2">Financial workflow</h3>
                    @if($financialSummary)
                        <div class="row g-2 mb-3">
                            <div class="col-6"><div class="border rounded p-2 h-100"><small class="text-muted d-block">Current shares</small><strong>{{ number_format($financialSummary['current_shares'], 4) }}</strong></div></div>
                            <div class="col-6"><div class="border rounded p-2 h-100"><small class="text-muted d-block">Approved purchase amount</small><strong>{{ $currency }} {{ number_format($financialSummary['purchase_amount'], 2) }}</strong></div></div>
                            <div class="col-6"><div class="border rounded p-2 h-100"><small class="text-muted d-block">Transferred in</small><strong>{{ number_format($financialSummary['transferred_in'], 4) }}</strong></div></div>
                            <div class="col-6"><div class="border rounded p-2 h-100"><small class="text-muted d-block">Transferred out</small><strong>{{ number_format($financialSummary['transferred_out'], 4) }}</strong></div></div>
                        </div>
                    @endif
                    @forelse($financialHistory as $event)
                        <article class="member-cv-history-item">
                            <div class="member-cv-history-heading">
                                <strong>{{ $event->title }}</strong>
                                <time>{{ $event->created_at?->format('d M Y · H:i') ?? 'Date unavailable' }}</time>
                            </div>
                            <div class="member-cv-history-meta">
                                @if($event->type === 'purchase')
                                    Share purchase · NAV {{ $currency }} {{ number_format($event->unit_value, 4) }} · {{ $event->payment_method }} · Ref {{ $event->payment_reference }}
                                @else
                                    {{ $event->direction }} {{ $event->counterparty }}
                                @endif
                            </div>
                            <p class="member-cv-history-summary mb-1">
                                {{ number_format($event->quantity, 4) }} shares
                                @if($event->type === 'purchase')
                                    · Amount {{ $currency }} {{ number_format($event->amount, 2) }}
                                @else
                                    · {{ $event->reason }}
                                @endif
                                · <span class="badge text-bg-{{ $event->status === 'approved' ? 'success' : ($event->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($event->status) }}</span>
                            </p>
                            @if($event->voucher_number)
                                <div class="small">Posted accounting voucher: <strong>{{ $event->voucher_number }}</strong></div>
                            @endif
                            @if($event->reviewed_at)
                                <div class="small text-muted">Reviewed {{ $event->reviewed_at->format('d M Y · H:i') }}{{ $event->reviewer ? ' by ' . $event->reviewer : '' }}</div>
                            @endif
                            @if($event->review_notes)
                                <div class="small text-muted">Review note: {{ $event->review_notes }}</div>
                            @endif
                        </article>
                    @empty
                        <p class="member-cv-empty mb-3">No share purchases or transfers have been recorded for this member.</p>
                    @endforelse

                    <h3 class="h6 mt-4 mb-2">Member and financial audit history</h3>
                    @forelse($history as $event)
                        <article class="member-cv-history-item">
                            <div class="member-cv-history-heading">
                                <strong>{{ ucwords(str_replace('.', ' ', $event->action)) }}</strong>
                                <time>{{ $event->created_at->format('d M Y · H:i') }}</time>
                            </div>
                            <div class="member-cv-history-meta">
                                By {{ $event->user?->name ?? 'Former or system user' }}
                                @if(class_basename($event->entity_type) === 'ShareTransaction')
                                    · Share request #{{ $event->entity_id }}
                                @elseif(class_basename($event->entity_type) === 'User')
                                    · Linked login account
                                @endif
                            </div>
                            @if($event->history_summary)
                                <p class="member-cv-history-summary">{{ $event->history_summary }}</p>
                            @elseif($event->history_note)
                                <p class="member-cv-history-summary">{{ $event->history_note }}</p>
                            @endif
                            @if($event->history_files !== [])
                                <div class="small mb-2"><strong>Documents changed:</strong> {{ implode('; ', $event->history_files) }}</div>
                            @endif
                            @if($event->history_changes !== [])
                                <details class="member-cv-history-details">
                                    <summary>View recorded changes ({{ count($event->history_changes) }})</summary>
                                    <div class="member-cv-change-list">
                                        @foreach($event->history_changes as $field => $change)
                                            @php
                                                $beforeValue = $change['before'] ?? null;
                                                $afterValue = $change['after'] ?? null;
                                                $formatHistoryValue = static function ($value) {
                                                    if (is_array($value)) {
                                                        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                                                    }
                                                    if (is_bool($value)) {
                                                        return $value ? 'Yes' : 'No';
                                                    }
                                                    return $value === null ? '—' : (string) $value;
                                                };
                                            @endphp
                                            <div class="member-cv-change">
                                                <strong>{{ ucwords(str_replace(['.', '_'], [' / ', ' '], $field)) }}</strong>
                                                <span><small>Before:</small> {{ $formatHistoryValue($beforeValue) }}</span>
                                                <span><small>After:</small> {{ $formatHistoryValue($afterValue) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </article>
                    @empty
                        <p class="member-cv-empty mb-0">No history has been recorded for this member.</p>
                    @endforelse
                </section>
            @endif
        </div>
    </div>

    <footer class="member-cv-footer">TRUST ALLIANCE · {{ $member->member_code }} · Member record</footer>
</article>

<script>
    const printProfileButton = document.querySelector('[data-print-profile]');
    if (printProfileButton) {
        printProfileButton.addEventListener('click', function () {
            window.print();
        });
    }
</script>
@endsection
