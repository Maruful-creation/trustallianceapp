<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\NavRate;
use App\Support\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NavController extends Controller
{
    public function index(Request $request): View
    {
        $previewSnapshot = $this->calculateSnapshot(now()->toDateString());
        $currentRate = NavRate::query()->currentApproved()->first();

        return view('nav.index', [
            'currentRate' => $currentRate,
            'shareFaceValue' => (float) config('erp.share_face_value'),
            'defaultMode' => $currentRate ? 'automatic' : 'manual',
            'previewSnapshot' => $previewSnapshot,
            'rates' => NavRate::with(['creator', 'approver'])
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->paginate(25),
            'canManage' => $request->user()->role === 'Super Admin',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeNavManagement($request);
        $currency = app(CompanyContext::class)->company()?->currency ?? 'BDT';
        $data = $request->validate([
            'mode' => ['required', Rule::in(['automatic', 'manual'])],
            'nav_per_share' => ['exclude_unless:mode,manual', 'required', 'numeric', 'min:0.0001', 'max:900000000000'],
            'effective_date' => ['required', 'date_format:Y-m-d'],
        ]);
        if (!NavRate::query()->where('status', 'approved')->exists()) {
            if ($data['mode'] !== 'manual') {
                throw ValidationException::withMessages([
                    'mode' => 'The initial NAV must be entered manually at the share face value of ' . $currency . ' ' .
                        number_format((float) config('erp.share_face_value'), 2) . '.',
                ]);
            }
            if (
                number_format((float) $data['nav_per_share'], 4, '.', '') !==
                number_format((float) config('erp.share_face_value'), 4, '.', '')
            ) {
                throw ValidationException::withMessages([
                    'nav_per_share' => 'The initial NAV must equal the share face value of ' . $currency . ' ' .
                        number_format((float) config('erp.share_face_value'), 2) . '.',
                ]);
            }
        }
        $snapshot = $data['mode'] === 'automatic'
            ? $this->calculateSnapshot($data['effective_date'])
            : null;
        if ($snapshot !== null && $snapshot['active_share_count'] <= 0) {
            throw ValidationException::withMessages([
                'mode' => 'Automatic NAV cannot be calculated because there are no approved shares on the effective date.',
            ]);
        }
        if ($snapshot !== null && $snapshot['net_assets'] <= 0) {
            throw ValidationException::withMessages([
                'mode' => 'Automatic NAV requires positive net assets on the effective date.',
            ]);
        }
        $navPerShare = $snapshot === null
            ? number_format((float) $data['nav_per_share'], 4, '.', '')
            : number_format((float) $snapshot['nav_per_share'], 4, '.', '');

        DB::transaction(function () use ($data, $request, $snapshot, $navPerShare): void {
            $rate = NavRate::create([
                'nav_per_share' => $navPerShare,
                'effective_date' => $data['effective_date'],
                'status' => 'draft',
                'calculation_mode' => $data['mode'],
                'total_assets' => $snapshot === null ? null : number_format($snapshot['total_assets'], 4, '.', ''),
                'total_liabilities' => $snapshot === null ? null : number_format($snapshot['total_liabilities'], 4, '.', ''),
                'active_share_count' => $snapshot === null ? null : number_format($snapshot['active_share_count'], 4, '.', ''),
                'created_by' => $request->user()->id,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'nav.rate.created',
                'entity_type' => NavRate::class,
                'entity_id' => $rate->id,
                'details' => json_encode([
                    'summary' => 'NAV rate submitted for approval.',
                    'after' => [
                        'nav_per_share' => $rate->nav_per_share,
                        'effective_date' => $rate->effective_date->toDateString(),
                        'status' => $rate->status,
                        'calculation_mode' => $rate->calculation_mode,
                        'total_assets' => $rate->total_assets,
                        'total_liabilities' => $rate->total_liabilities,
                        'active_share_count' => $rate->active_share_count,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('modules.show', 'nav')->with('success', 'NAV rate saved as a draft for approval.');
    }

    public function approve(Request $request, NavRate $navRate): RedirectResponse
    {
        $this->authorizeNavManagement($request);
        if ($navRate->status !== 'draft') {
            return back()->withErrors(['nav' => 'Only draft NAV rates can be approved.']);
        }
        if ($request->user()->role !== 'Super Admin' && (int) $navRate->created_by === (int) $request->user()->id) {
            return back()->withErrors(['nav' => 'A different committee member must approve this NAV rate.']);
        }

        DB::transaction(function () use ($request, $navRate): void {
            $rate = NavRate::query()->lockForUpdate()->findOrFail($navRate->id);
            abort_unless($rate->status === 'draft', 409, 'Only draft NAV rates can be approved.');
            $rate->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'nav.rate.approved',
                'entity_type' => NavRate::class,
                'entity_id' => $rate->id,
                'details' => json_encode([
                    'summary' => 'NAV rate approved and available to share purchase requests.',
                    'after' => [
                        'nav_per_share' => $rate->nav_per_share,
                        'effective_date' => $rate->effective_date->toDateString(),
                        'status' => $rate->status,
                        'calculation_mode' => $rate->calculation_mode,
                        'total_assets' => $rate->total_assets,
                        'total_liabilities' => $rate->total_liabilities,
                        'active_share_count' => $rate->active_share_count,
                    ],
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()->route('modules.show', 'nav')->with('success', 'NAV rate approved.');
    }

    private function authorizeNavManagement(Request $request): void
    {
        abort_unless(
            $request->user()->role === 'Super Admin',
            403,
            'Super Admin access is required.'
        );
    }

    private function calculateSnapshot(string $effectiveDate): array
    {
        $companyId = app(CompanyContext::class)->id();
        $accountBalances = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'lines.account_id')
            ->where('lines.company_id', $companyId)
            ->where('entries.company_id', $companyId)
            ->where('accounts.company_id', $companyId)
            ->where('entries.status', 'posted')
            ->whereDate('entries.transaction_date', '<=', $effectiveDate)
            ->select('accounts.type')
            ->selectRaw(
                'COALESCE(SUM(lines.debit), 0) as debit_total, ' .
                'COALESCE(SUM(lines.credit), 0) as credit_total'
            )
            ->groupBy('accounts.type')
            ->get()
            ->keyBy('type');
        $assetBalance = $accountBalances->get('asset');
        $liabilityBalance = $accountBalances->get('liability');
        $totalAssets = (float) ($assetBalance->debit_total ?? 0) - (float) ($assetBalance->credit_total ?? 0);
        $totalLiabilities = (float) ($liabilityBalance->credit_total ?? 0) - (float) ($liabilityBalance->debit_total ?? 0);
        $effectiveEnd = \Illuminate\Support\Carbon::parse($effectiveDate)->addDay()->startOfDay()->toDateTimeString();
        $activeShareCount = (float) DB::table('share_transactions')
            ->where('company_id', $companyId)
            ->where('status', 'approved')
            ->whereRaw(
                'COALESCE(approved_at, created_at) < ?',
                [$effectiveEnd]
            )
            ->sum('quantity');
        $netAssets = $totalAssets - $totalLiabilities;

        return [
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'active_share_count' => $activeShareCount,
            'net_assets' => $netAssets,
            'nav_per_share' => $activeShareCount > 0 ? round($netAssets / $activeShareCount, 4) : null,
        ];
    }
}
