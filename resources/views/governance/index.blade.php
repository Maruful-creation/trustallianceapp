@extends('layouts.app')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h3 class="mb-1">Governance & Voting</h3>
        <small class="text-muted">Schedule meetings, record minutes, and conduct member and share votes.</small>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@if($currentMember === null && auth()->user()->role === 'Member')
    <div class="alert alert-warning">Your account is not linked to an active member record. Contact a Super Admin to enable voting.</div>
@endif

<div class="alert alert-info">
    A resolution passes only when at least 75% of votes cast in both the member ballot and the represented-share ballot are affirmative. Abstentions are excluded from each ballot's denominator.
</div>

@if($canManageGovernance)
    <form method="POST" action="{{ route('governance.meetings.store') }}" class="card mb-4">
        @csrf
        <div class="card-header bg-white"><h5 class="mb-0">Schedule a Meeting</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="meeting-title">Meeting title</label>
                    <input class="form-control" id="meeting-title" name="title" value="{{ old('title') }}" maxlength="255" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="meeting-date">Date and time</label>
                    <input class="form-control" id="meeting-date" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at', now()->addDay()->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div class="col-md-12">
                    <label class="form-label" for="meeting-agenda">Agenda</label>
                    <textarea class="form-control" id="meeting-agenda" name="agenda" rows="3" maxlength="10000" required>{{ old('agenda') }}</textarea>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end"><button class="btn btn-primary" type="submit">Schedule Meeting</button></div>
    </form>
@endif

@forelse($meetings as $meeting)
    <article class="card mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-1">{{ $meeting->title }}</h5>
                <small class="text-muted">{{ $meeting->scheduled_at->format('d M Y, h:i A') }}</small>
            </div>
            <span class="badge text-bg-{{ $meeting->status === 'completed' ? 'success' : 'primary' }}">{{ ucfirst($meeting->status) }}</span>
        </div>
        <div class="card-body">
            <h6>Agenda</h6>
            <p class="mb-3">{{ $meeting->agenda }}</p>

            @if($meeting->minutes)
                <div class="border rounded p-3 mb-3">
                    <h6>Minutes</h6>
                    <p class="mb-0" style="white-space: pre-wrap">{{ $meeting->minutes }}</p>
                </div>
            @endif

            @if($canManageGovernance)
                <form method="POST" action="{{ route('governance.meetings.minutes', $meeting) }}" class="border rounded p-3 mb-4">
                    @csrf
                    <label class="form-label" for="meeting-minutes-{{ $meeting->id }}">Record or update minutes</label>
                    <textarea class="form-control" id="meeting-minutes-{{ $meeting->id }}" name="minutes" rows="3" maxlength="20000" required>{{ old('minutes', $meeting->minutes) }}</textarea>
                    <div class="d-flex justify-content-end mt-2"><button class="btn btn-outline-primary" type="submit">Save Minutes</button></div>
                </form>

                <form method="POST" action="{{ route('governance.resolutions.store', $meeting) }}" class="border rounded p-3 mb-4">
                    @csrf
                    <h6 class="mb-3">Create a Resolution</h6>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="resolution-title-{{ $meeting->id }}">Resolution title</label>
                            <input class="form-control" id="resolution-title-{{ $meeting->id }}" name="title" value="{{ old('title') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="resolution-close-{{ $meeting->id }}">Voting closes</label>
                            <input class="form-control" id="resolution-close-{{ $meeting->id }}" name="closes_at" type="datetime-local" value="{{ old('closes_at', now()->addDays(7)->format('Y-m-d\TH:i')) }}" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="resolution-description-{{ $meeting->id }}">Resolution text</label>
                            <textarea class="form-control" id="resolution-description-{{ $meeting->id }}" name="description" rows="2" maxlength="10000" required>{{ old('description') }}</textarea>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3"><button class="btn btn-primary" type="submit">Open Member and Share Vote</button></div>
                </form>
            @endif

            <h6 class="mb-3">Resolution History</h6>
            @forelse($meeting->resolutions as $resolution)
                @php($tally = $resolution->getAttribute('tally'))
                <section class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <h6 class="mb-1">{{ $resolution->title }}</h6>
                            <p class="mb-1">{{ $resolution->description }}</p>
                            <small class="text-muted">Voting deadline: {{ $resolution->closes_at->format('d M Y, h:i A') }}</small>
                        </div>
                        <span class="badge text-bg-{{ $resolution->status === 'passed' ? 'success' : ($resolution->status === 'failed' ? 'danger' : 'warning') }}">{{ ucfirst($resolution->status) }}</span>
                    </div>

                    @if($resolution->status === 'open')
                        <div class="mt-3">
                            @if($resolution->closes_at->isPast())
                                <div class="alert alert-warning py-2 mb-2">Voting deadline passed. The result will be recorded when a Super Admin closes the vote.</div>
                            @else
                                <div class="alert alert-light border py-2 mb-2">Voting is open. Results remain hidden until the vote is closed.</div>
                            @endif

                            @if($canManageGovernance)
                                <form method="POST" action="{{ route('governance.resolutions.close', $resolution) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Close Vote and Record Result</button>
                                </form>
                            @elseif($currentMember)
                                @if($resolution->currentVoter)
                                    @if($resolution->currentVoter->vote)
                                        <span class="badge text-bg-success">Your ballot has been recorded</span>
                                    @elseif($resolution->closes_at->isFuture())
                                        <form method="POST" action="{{ route('governance.votes.store', $resolution) }}" class="row g-3 align-items-end mt-1">
                                            @csrf
                                            <div class="col-md-4">
                                                <label class="form-label" for="member-vote-{{ $resolution->id }}">Your member vote</label>
                                                <select class="form-select" id="member-vote-{{ $resolution->id }}" name="member_choice" required>
                                                    <option value="">Select a vote</option>
                                                    <option value="yes">Yes</option>
                                                    <option value="no">No</option>
                                                    <option value="abstain">Abstain</option>
                                                </select>
                                            </div>
                                            @if((float) $resolution->currentVoter->share_quantity > 0)
                                                <div class="col-md-4">
                                                    <label class="form-label" for="share-vote-{{ $resolution->id }}">Your share vote ({{ number_format((float) $resolution->currentVoter->share_quantity, 4) }} shares)</label>
                                                    <select class="form-select" id="share-vote-{{ $resolution->id }}" name="share_choice" required>
                                                        <option value="">Select a vote</option>
                                                        <option value="yes">Yes</option>
                                                        <option value="no">No</option>
                                                        <option value="abstain">Abstain</option>
                                                    </select>
                                                </div>
                                            @else
                                                <div class="col-md-4"><span class="text-muted">No eligible shares are linked to your member record.</span></div>
                                            @endif
                                            <div class="col-md-4"><button class="btn btn-primary" type="submit">Cast Ballot</button></div>
                                        </form>
                                    @endif
                                @else
                                    <span class="text-muted">Your member record was not eligible when this vote opened.</span>
                                @endif
                            @endif
                        </div>
                    @else
                        <div class="row g-3 mt-2">
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <strong>Member vote</strong>
                                    <div>{{ $tally['member_yes'] }} yes / {{ $tally['member_no'] }} no</div>
                                    <small class="text-muted">{{ $tally['member_votes_cast'] }} votes cast (abstentions excluded)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <strong>Share vote</strong>
                                    <div>{{ number_format($tally['share_yes'], 4) }} yes / {{ number_format($tally['share_no'], 4) }} no shares</div>
                                    <small class="text-muted">{{ number_format($tally['share_votes_cast'], 4) }} shares represented (abstentions excluded)</small>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <span class="badge text-bg-{{ $tally['member_passed'] ? 'success' : 'secondary' }}">Member threshold: {{ $tally['member_passed'] ? 'Met' : 'Not met' }}</span>
                            <span class="badge text-bg-{{ $tally['share_passed'] ? 'success' : 'secondary' }}">Share threshold: {{ $tally['share_passed'] ? 'Met' : 'Not met' }}</span>
                        </div>
                    @endif
                </section>
            @empty
                <p class="text-muted mb-0">No resolutions are recorded for this meeting.</p>
            @endforelse
        </div>
    </article>
@empty
    <div class="card"><div class="card-body text-center text-muted py-5">No governance meetings have been scheduled.</div></div>
@endforelse

@if($meetings->hasPages())
    <div class="mt-3">{{ $meetings->links() }}</div>
@endif
@endsection
