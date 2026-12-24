<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\GovernanceMeeting;
use App\Models\GovernanceResolution;
use App\Models\GovernanceResolutionVoter;
use App\Models\GovernanceVote;
use App\Models\Member;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GovernanceController extends Controller
{
    public function pendingMemberVotes(Request $request): Collection
    {
        $user = $request->user();
        if ($user->role !== 'Member') {
            return collect();
        }

        $member = $this->activeMemberForUser($user);
        return $member ? $this->memberVotableResolutions($member, false) : collect();
    }

    public function upcomingMemberVotes(Request $request): Collection
    {
        $user = $request->user();
        if ($user->role !== 'Member') {
            return collect();
        }

        $member = $this->activeMemberForUser($user);
        return $member ? $this->memberVotableResolutions($member, true) : collect();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $currentMember = $user->role === 'Member'
            ? Member::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereHas('user', fn ($query) => $query->where('role', 'Member')->where('status', 'active'))
                ->first()
            : null;

        $meetings = GovernanceMeeting::query()
            ->with([
                'creator:id,name',
                'resolutions.voters:id,company_id,resolution_id,member_id,share_quantity',
                'resolutions.voters.vote:id,company_id,voter_id,member_choice,share_choice,cast_at',
                'resolutions.votes.voter:id,company_id,resolution_id,member_id,share_quantity',
            ])
            ->latest('scheduled_at')
            ->paginate(15)
            ->withQueryString();

        foreach ($meetings as $meeting) {
            foreach ($meeting->resolutions as $resolution) {
                $resolution->setAttribute('tally', $this->tally($resolution->votes));
                $currentVoter = $currentMember
                    ? $resolution->voters->firstWhere('member_id', $currentMember->id)
                    : null;
                $resolution->setRelation('currentVoter', $currentVoter);
            }
        }

        return view('governance.index', [
            'meetings' => $meetings,
            'currentMember' => $currentMember,
            'canManageGovernance' => $user->role === 'Super Admin',
        ]);
    }

    public function storeMeeting(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'agenda' => ['required', 'string', 'max:10000'],
        ]);
        $data['scheduled_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $data['scheduled_at']);

        DB::transaction(function () use ($data, $request): void {
            $meeting = GovernanceMeeting::create($data + ['created_by' => $request->user()->id]);
            $this->recordAudit($request, 'governance.meeting.created', GovernanceMeeting::class, $meeting->id, [
                'summary' => 'Governance meeting scheduled.',
                'after' => $meeting->only(['title', 'scheduled_at', 'status']),
            ]);
        });

        return redirect()->route('modules.show', 'governance')->with('success', 'Governance meeting scheduled.');
    }

    public function storeMinutes(Request $request, GovernanceMeeting $meeting): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'minutes' => ['required', 'string', 'max:20000'],
        ]);

        DB::transaction(function () use ($data, $meeting, $request): void {
            $record = GovernanceMeeting::query()->lockForUpdate()->findOrFail($meeting->id);
            $record->update([
                'minutes' => $data['minutes'],
                'status' => 'completed',
                'minutes_recorded_by' => $request->user()->id,
                'minutes_recorded_at' => now(),
            ]);
            $this->recordAudit($request, 'governance.meeting.minutes_recorded', GovernanceMeeting::class, $record->id, [
                'summary' => 'Meeting minutes recorded.',
                'after' => ['status' => $record->status, 'minutes_recorded_at' => $record->minutes_recorded_at?->toDateTimeString()],
            ]);
        });

        return redirect()->route('modules.show', 'governance')->with('success', 'Meeting minutes saved.');
    }

    public function storeResolution(Request $request, GovernanceMeeting $meeting): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'closes_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
        ]);
        $data['closes_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $data['closes_at']);

        DB::transaction(function () use ($data, $meeting, $request): void {
            GovernanceMeeting::query()->lockForUpdate()->findOrFail($meeting->id);
            $resolution = GovernanceResolution::create($data + [
                'meeting_id' => $meeting->id,
                'status' => 'open',
                'created_by' => $request->user()->id,
            ]);

            $members = Member::query()
                ->where('status', 'active')
                ->whereNotNull('user_id')
                ->whereHas('user', fn ($query) => $query->where('role', 'Member')->where('status', 'active'))
                ->get();
            if ($members->isEmpty()) {
                throw ValidationException::withMessages([
                    'resolution' => 'At least one active member account must be linked before voting can open.',
                ]);
            }

            $shareHoldings = $this->approvedShareHoldings((int) app(CompanyContext::class)->id());
            $totalEligibleShares = 0.0;
            foreach ($members as $member) {
                $quantity = max(0, (float) ($shareHoldings[$member->id] ?? 0));
                $totalEligibleShares += $quantity;
                GovernanceResolutionVoter::create([
                    'resolution_id' => $resolution->id,
                    'member_id' => $member->id,
                    'share_quantity' => number_format($quantity, 4, '.', ''),
                ]);
            }

            if ($totalEligibleShares <= 0) {
                throw ValidationException::withMessages([
                    'resolution' => 'Active linked members need approved shares before a dual-threshold vote can open.',
                ]);
            }

            $this->recordAudit($request, 'governance.resolution.opened', GovernanceResolution::class, $resolution->id, [
                'summary' => 'Resolution opened for member and share voting.',
                'after' => [
                    'meeting_id' => $meeting->id,
                    'title' => $resolution->title,
                    'closes_at' => $resolution->closes_at?->toDateTimeString(),
                    'eligible_voters' => $members->count(),
                    'eligible_share_quantity' => number_format($totalEligibleShares, 4, '.', ''),
                ],
            ]);
        });

        return redirect()->route('modules.show', 'governance')->with('success', 'Resolution opened for voting.');
    }

    public function storeVote(Request $request, GovernanceResolution $resolution): RedirectResponse
    {
        abort_unless($request->user()->role === 'Member', 403);
        $members = Member::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->whereHas('user', fn ($query) => $query->where('role', 'Member')->where('status', 'active'))
            ->get();
        abort_unless($members->count() === 1, 403, 'An active member record must be linked to your account.');
        $member = $members->first();

        $data = $request->validate([
            'member_choice' => ['required', Rule::in(['yes', 'no', 'abstain'])],
            'share_choice' => ['nullable', Rule::in(['yes', 'no', 'abstain'])],
        ]);

        DB::transaction(function () use ($data, $member, $request, $resolution): void {
            $record = GovernanceResolution::query()->lockForUpdate()->findOrFail($resolution->id);
            if ($record->status !== 'open' || $record->closes_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'resolution' => 'Voting for this resolution is closed.',
                ]);
            }

            $voter = GovernanceResolutionVoter::query()
                ->where('resolution_id', $record->id)
                ->where('member_id', $member->id)
                ->lockForUpdate()
                ->first();
            if (!$voter) {
                abort(403, 'You are not eligible to vote on this resolution.');
            }
            if ($voter->vote()->exists()) {
                throw ValidationException::withMessages([
                    'vote' => 'Your ballot has already been recorded.',
                ]);
            }

            if ((float) $voter->share_quantity > 0 && empty($data['share_choice'])) {
                throw ValidationException::withMessages([
                    'share_choice' => 'Cast a share vote to represent your eligible shares.',
                ]);
            }
            if ((float) $voter->share_quantity <= 0 && !empty($data['share_choice'])) {
                throw ValidationException::withMessages([
                    'share_choice' => 'This account has no eligible shares to vote.',
                ]);
            }

            GovernanceVote::create([
                'voter_id' => $voter->id,
                'member_choice' => $data['member_choice'],
                'share_choice' => (float) $voter->share_quantity > 0 ? $data['share_choice'] : null,
                'cast_by' => $request->user()->id,
                'cast_at' => now(),
            ]);
            $this->recordAudit($request, 'governance.vote.cast', GovernanceResolution::class, $record->id, [
                'summary' => 'A member ballot was recorded.',
                'after' => ['member_id' => $member->id, 'cast_at' => now()->toDateTimeString()],
            ]);
        });

        $destination = $request->input('return_to') === 'dashboard'
            ? route('dashboard')
            : route('modules.show', 'governance');

        return redirect($destination)->with('success', 'Your ballot has been recorded.');
    }

    public function closeResolution(Request $request, GovernanceResolution $resolution): RedirectResponse
    {
        $this->authorizeManagement($request);

        DB::transaction(function () use ($request, $resolution): void {
            $record = GovernanceResolution::query()->lockForUpdate()->findOrFail($resolution->id);
            if ($record->status !== 'open') {
                throw ValidationException::withMessages([
                    'resolution' => 'This resolution has already been closed.',
                ]);
            }

            $tally = $this->tally($record->votes()->with('voter')->get());
            $status = $tally['member_passed'] && $tally['share_passed'] ? 'passed' : 'failed';
            $record->update([
                'status' => $status,
                'closed_by' => $request->user()->id,
                'closed_at' => now(),
            ]);
            $this->recordAudit($request, 'governance.resolution.' . $status, GovernanceResolution::class, $record->id, [
                'summary' => 'Resolution voting closed.',
                'after' => [
                    'status' => $status,
                    'member_yes' => $tally['member_yes'],
                    'member_no' => $tally['member_no'],
                    'member_votes_cast' => $tally['member_votes_cast'],
                    'share_yes' => $tally['share_yes'],
                    'share_no' => $tally['share_no'],
                    'share_votes_cast' => $tally['share_votes_cast'],
                ],
            ]);
        });

        return redirect()->route('modules.show', 'governance')->with('success', 'Resolution voting closed.');
    }

    private function approvedShareHoldings(int $companyId): Collection
    {
        $purchases = DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->selectRaw('member_id, COALESCE(SUM(quantity), 0) as quantity')
            ->groupBy('member_id')
            ->get()
            ->pluck('quantity', 'member_id');
        $incoming = DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->selectRaw('to_member_id as member_id, COALESCE(SUM(quantity), 0) as quantity')
            ->groupBy('to_member_id')
            ->get()
            ->pluck('quantity', 'member_id');
        $outgoing = DB::table('share_transfers')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->selectRaw('from_member_id as member_id, COALESCE(SUM(quantity), 0) as quantity')
            ->groupBy('from_member_id')
            ->get()
            ->pluck('quantity', 'member_id');

        $holdings = collect();
        foreach (Member::query()->where('status', 'active')->whereNotNull('user_id')->get(['id']) as $member) {
            $holdings->put(
                $member->id,
                (float) ($purchases[$member->id] ?? 0)
                    + (float) ($incoming[$member->id] ?? 0)
                    - (float) ($outgoing[$member->id] ?? 0),
            );
        }

        return $holdings;
    }

    private function activeMemberForUser($user): ?Member
    {
        return Member::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('user', fn ($query) => $query->where('role', 'Member')->where('status', 'active'))
            ->first();
    }

    private function memberVotableResolutions(Member $member, bool $upcoming): Collection
    {
        return GovernanceResolution::query()
            ->with([
                'meeting:id,agenda,scheduled_at',
                'voters' => fn ($query) => $query->where('member_id', $member->id)->with('vote'),
            ])
            ->where('status', 'open')
            ->where('closes_at', '>', now())
            ->whereHas('voters', fn ($query) => $query->where('member_id', $member->id))
            ->orderBy('closes_at')
            ->get()
            ->filter(function (GovernanceResolution $resolution) use ($upcoming): bool {
                if ($resolution->voters->first()?->vote !== null) {
                    return false;
                }

                $meetingIsUpcoming = $resolution->meeting->scheduled_at->isAfter(now());
                return $upcoming ? $meetingIsUpcoming : !$meetingIsUpcoming;
            })
            ->values();
    }

    private function tally(Collection $votes): array
    {
        $memberYes = $votes->where('member_choice', 'yes')->count();
        $memberNo = $votes->where('member_choice', 'no')->count();
        $memberVotesCast = $memberYes + $memberNo;
        $shareYes = (float) $votes
            ->where('share_choice', 'yes')
            ->sum(fn (GovernanceVote $vote): float => (float) $vote->voter->share_quantity);
        $shareNo = (float) $votes
            ->where('share_choice', 'no')
            ->sum(fn (GovernanceVote $vote): float => (float) $vote->voter->share_quantity);
        $shareVotesCast = $shareYes + $shareNo;

        return [
            'member_yes' => $memberYes,
            'member_no' => $memberNo,
            'member_votes_cast' => $memberVotesCast,
            'share_yes' => $shareYes,
            'share_no' => $shareNo,
            'share_votes_cast' => $shareVotesCast,
            'member_passed' => $memberVotesCast > 0 && $memberYes >= $memberVotesCast * 0.75,
            'share_passed' => $shareVotesCast > 0 && $shareYes >= $shareVotesCast * 0.75,
        ];
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin access is required to manage governance records.');
    }

    private function recordAudit(Request $request, string $action, string $entityType, int $entityId, array $details): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address' => $request->ip(),
        ]);
    }
}
