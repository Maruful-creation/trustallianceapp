<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ExternalInvestor;
use App\Models\ProjectInvestment;
use App\Models\ProjectProposal;
use App\Models\ProjectValuation;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProjectInvestmentController extends Controller
{
    public function index(): View
    {
        $approvedInvestments = ProjectInvestment::query()->where('status', 'approved');

        return view('projects.index', [
            'investments' => ProjectInvestment::query()
                ->with(['creator', 'approver'])
                ->latest('transaction_date')
                ->latest('id')
                ->paginate(25),
            'proposals' => ProjectProposal::query()->latest('created_at')->paginate(15, ['*'], 'proposal_page')->withQueryString(),
            'valuations' => ProjectValuation::query()->latest('valuation_date')->latest('id')->paginate(15, ['*'], 'valuation_page')->withQueryString(),
            'externalInvestors' => ExternalInvestor::query()->latest('created_at')->paginate(15, ['*'], 'investor_page')->withQueryString(),
            'totalInvestmentValue' => (float) (clone $approvedInvestments)->sum('amount'),
            'totalInvestmentQuantity' => (float) (clone $approvedInvestments)->sum('quantity'),
            'pendingInvestments' => ProjectInvestment::query()->where('status', 'pending')->count(),
            'currency' => app(CompanyContext::class)->company()?->currency ?? 'BDT',
            'canManageProjects' => auth()->user()->role === 'Super Admin',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $companyId = app(CompanyContext::class)->id();
        $data = $request->validate([
            'project_name' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:100', Rule::unique('project_investments', 'reference')->where('company_id', $companyId)],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'amount' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $investment = ProjectInvestment::create($data + [
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'project.investment.created',
                'entity_type' => ProjectInvestment::class,
                'entity_id' => $investment->id,
                'details' => json_encode([
                    'summary' => 'Project investment submitted for approval.',
                    'after' => $investment->only(['project_name', 'reference', 'transaction_date', 'quantity', 'amount', 'status']),
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'Project investment submitted for approval.');
    }

    public function approve(Request $request, ProjectInvestment $projectInvestment): RedirectResponse
    {
        $this->authorizeManagement($request);

        DB::transaction(function () use ($request, $projectInvestment): void {
            $investment = ProjectInvestment::query()->lockForUpdate()->findOrFail($projectInvestment->id);
            if ($investment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'project_investment' => 'Only pending project investments can be approved.',
                ]);
            }

            $investment->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'project.investment.approved',
                'entity_type' => ProjectInvestment::class,
                'entity_id' => $investment->id,
                'details' => json_encode([
                    'summary' => 'Project investment approved.',
                    'after' => [
                        'status' => $investment->status,
                        'approved_by' => $request->user()->name,
                        'approved_at' => $investment->approved_at?->toDateTimeString(),
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'Project investment approved.');
    }

    public function storeProposal(Request $request): RedirectResponse
    {
        $companyId = app(CompanyContext::class)->id();
        $data = $request->validate([
            'project_name' => ['required', 'string', 'max:255'],
            'reference' => ['required', 'string', 'max:100', Rule::unique('project_proposals', 'reference')->where('company_id', $companyId)],
            'proposed_value' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'proposed_quantity' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'purpose' => ['required', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($data, $request): void {
            $proposal = ProjectProposal::create($data + [
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]);
            $this->recordAudit($request, 'project.proposal.created', ProjectProposal::class, $proposal->id, [
                'summary' => 'Project proposal submitted for approval.',
                'after' => $proposal->only(['project_name', 'reference', 'proposed_value', 'proposed_quantity', 'status']),
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'Project proposal submitted for approval.');
    }

    public function reviewProposal(Request $request, ProjectProposal $projectProposal): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($request, $projectProposal, $data): void {
            $proposal = ProjectProposal::query()->lockForUpdate()->findOrFail($projectProposal->id);
            if ($proposal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'project_proposal' => 'Only pending project proposals can be reviewed.',
                ]);
            }

            $proposal->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
            ]);
            $this->recordAudit($request, 'project.proposal.' . $data['decision'], ProjectProposal::class, $proposal->id, [
                'summary' => 'Project proposal ' . $data['decision'] . '.',
                'after' => [
                    'status' => $proposal->status,
                    'reviewed_by' => $request->user()->name,
                    'reviewed_at' => $proposal->reviewed_at?->toDateTimeString(),
                ],
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'Project proposal ' . $data['decision'] . '.');
    }

    public function storeValuation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'project_name' => ['required', 'string', 'max:255'],
            'valuation_date' => ['required', 'date_format:Y-m-d'],
            'value' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($data, $request): void {
            $valuation = ProjectValuation::create($data + [
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]);
            $this->recordAudit($request, 'project.valuation.created', ProjectValuation::class, $valuation->id, [
                'summary' => 'Project valuation submitted for approval.',
                'after' => $valuation->only(['project_name', 'valuation_date', 'value', 'status']),
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'Project valuation submitted for approval.');
    }

    public function reviewValuation(Request $request, ProjectValuation $projectValuation): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_notes' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($request, $projectValuation, $data): void {
            $valuation = ProjectValuation::query()->lockForUpdate()->findOrFail($projectValuation->id);
            if ($valuation->status !== 'pending') {
                throw ValidationException::withMessages([
                    'project_valuation' => 'Only pending project valuations can be reviewed.',
                ]);
            }

            $valuation->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $data['review_notes'] ?? null,
            ]);
            $this->recordAudit($request, 'project.valuation.' . $data['decision'], ProjectValuation::class, $valuation->id, [
                'summary' => 'Project valuation ' . $data['decision'] . '.',
                'after' => [
                    'status' => $valuation->status,
                    'reviewed_by' => $request->user()->name,
                    'reviewed_at' => $valuation->reviewed_at?->toDateTimeString(),
                ],
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'Project valuation ' . $data['decision'] . '.');
    }

    public function storeExternalInvestor(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'investor_name' => ['required', 'string', 'max:255'],
            'project_name' => ['required', 'string', 'max:255'],
            'contact_details' => ['required', 'string', 'max:255'],
            'investment_value' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'quantity' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:900000000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        DB::transaction(function () use ($data, $request): void {
            $investor = ExternalInvestor::create($data + ['created_by' => $request->user()->id]);
            $this->recordAudit($request, 'project.external_investor.created', ExternalInvestor::class, $investor->id, [
                'summary' => 'External investor registered.',
                'after' => $investor->only(['investor_name', 'project_name', 'investment_value', 'quantity']),
            ]);
        });

        return redirect()->route('modules.show', 'projects')->with('success', 'External investor registered.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()->role === 'Super Admin', 403, 'Super Admin access is required to manage project records.');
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
