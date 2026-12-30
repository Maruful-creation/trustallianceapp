<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Support\CompanyContext;
use App\Support\ModulePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function memberReports(Request $request): View
    {
        abort_unless($request->user()->role === 'User', 403);

        return $this->memberLedger($request);
    }

    public function memberCollections(Request $request): View
    {
        $companyId = app(CompanyContext::class)->id();
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        $search = trim($filters['search'] ?? '');
        $fromDateTime = Carbon::parse($from)->startOfDay()->toDateTimeString();
        $toDateTime = Carbon::parse($to)->addDay()->startOfDay()->toDateTimeString();

        $query = DB::table('share_transactions as transactions')
            ->join('members', 'members.id', '=', 'transactions.member_id')
            ->where('transactions.company_id', $companyId)
            ->where('members.company_id', $companyId)
            ->where('transactions.status', 'approved')
            ->whereRaw(
                'COALESCE(transactions.approved_at, transactions.created_at) >= ? AND COALESCE(transactions.approved_at, transactions.created_at) < ?',
                [$fromDateTime, $toDateTime]
            );
        if ($request->user()->role !== 'Super Admin') {
            $query->where(function ($ownership) use ($request): void {
                $ownership->where('transactions.created_by', $request->user()->id)
                    ->orWhere('members.user_id', $request->user()->id)
                    ->orWhere('members.created_by', $request->user()->id);
            });
        }
        if ($search !== '') {
            $query->where(function ($memberQuery) use ($search): void {
                $memberQuery->where('members.full_name', 'like', '%' . $search . '%')
                    ->orWhere('members.member_code', 'like', '%' . $search . '%');
            });
        }

        $summary = (clone $query)
            ->selectRaw(
                'COUNT(*) as transaction_count, COUNT(DISTINCT transactions.member_id) as member_count, ' .
                'COALESCE(SUM(transactions.quantity), 0) as share_quantity, ' .
                'COALESCE(SUM(transactions.gross_amount), 0) as collected_amount'
            )
            ->first();

        $members = (clone $query)
            ->select([
                'members.id',
                'members.member_code',
                'members.full_name',
            ])
            ->selectRaw(
                'COUNT(transactions.id) as transaction_count, ' .
                'COALESCE(SUM(transactions.quantity), 0) as share_quantity, ' .
                'COALESCE(SUM(transactions.gross_amount), 0) as collected_amount, ' .
                'MAX(COALESCE(transactions.approved_at, transactions.created_at)) as last_collected_at'
            )
            ->groupBy('members.id', 'members.member_code', 'members.full_name')
            ->orderBy('members.member_code')
            ->paginate(25)
            ->withQueryString();

        return view('reports.member-collections', [
            'members' => $members,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'transactionCount' => (int) $summary->transaction_count,
            'memberCount' => (int) $summary->member_count,
            'shareQuantity' => (float) $summary->share_quantity,
            'collectedAmount' => (float) $summary->collected_amount,
            'canViewSharePurchases' => app(ModulePermissions::class)->hasView($request->user(), 'shares'),
        ]);
    }

    public function memberLedger(Request $request): View
    {
        $companyId = app(CompanyContext::class)->id();
        $currentMember = $request->user()->role === 'User'
            ? $request->attributes->get('memberPortalMember')
            : null;
        if ($request->user()->role === 'User' && !($currentMember instanceof Member)) {
            $members = Member::query()
                ->where('user_id', $request->user()->id)
                ->where('company_id', $companyId)
                ->get();
            abort_unless($members->count() <= 1, 403, 'Your account is linked to multiple member records.');
            $currentMember = $members->first();
        }
        $filters = $request->validate([
            'member_id' => ['nullable', 'integer', Rule::exists('members', 'id')->where('company_id', $companyId)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        $fromDateTime = Carbon::parse($from)->startOfDay()->toDateTimeString();
        $toDateTime = Carbon::parse($to)->addDay()->startOfDay()->toDateTimeString();
        $membersQuery = DB::table('members')
            ->where('company_id', $companyId);
        if ($currentMember !== null) {
            $membersQuery->where('id', $currentMember->id);
        } elseif ($request->user()->role !== 'Super Admin') {
            $membersQuery->where(function ($query) use ($request): void {
                $query->where('members.user_id', $request->user()->id)
                    ->orWhere('members.created_by', $request->user()->id)
                    ->orWhereExists(function ($transactions) use ($request): void {
                        $transactions->selectRaw('1')
                            ->from('share_transactions')
                            ->whereColumn('share_transactions.member_id', 'members.id')
                            ->where('share_transactions.created_by', $request->user()->id);
                    });
            });
        }
        $members = $membersQuery
            ->orderBy('member_code')
            ->get(['id', 'member_code', 'full_name', 'status']);
        $member = $currentMember !== null
            ? $members->first()
            : (isset($filters['member_id']) ? $members->firstWhere('id', (int) $filters['member_id']) : null);
        $entries = collect();
        $openingBalance = 0.0;
        $closingBalance = 0.0;
        $purchasedShares = 0.0;
        $transferredInShares = 0.0;
        $transferredOutShares = 0.0;
        $purchaseAmount = 0.0;

        if ($member) {
            $purchases = DB::table('share_transactions')
                ->where('company_id', $companyId)
                ->where('member_id', $member->id)
                ->where('status', 'approved');
            if ($currentMember === null && $request->user()->role !== 'Super Admin') {
                $purchases->where('created_by', $request->user()->id);
            }
            $openingPurchases = (clone $purchases)
                ->whereRaw('COALESCE(approved_at, created_at) < ?', [$fromDateTime])
                ->sum('quantity');
            $purchaseRows = (clone $purchases)
                ->whereRaw(
                    'COALESCE(approved_at, created_at) >= ? AND COALESCE(approved_at, created_at) < ?',
                    [$fromDateTime, $toDateTime]
                )
                ->selectRaw('id, quantity, gross_amount, payment_method, payment_reference, COALESCE(approved_at, created_at) as transaction_at')
                ->get();

            $incomingTransfers = DB::table('share_transfers')
                ->where('company_id', $companyId)
                ->where('to_member_id', $member->id)
                ->where('status', 'approved');
            $outgoingTransfers = DB::table('share_transfers')
                ->where('company_id', $companyId)
                ->where('from_member_id', $member->id)
                ->where('status', 'approved');
            if ($currentMember === null && $request->user()->role !== 'Super Admin') {
                $incomingTransfers->where('created_by', $request->user()->id);
                $outgoingTransfers->where('created_by', $request->user()->id);
            }
            $openingTransfersIn = (clone $incomingTransfers)
                ->whereRaw('COALESCE(reviewed_at, created_at) < ?', [$fromDateTime])
                ->sum('quantity');
            $openingTransfersOut = (clone $outgoingTransfers)
                ->whereRaw('COALESCE(reviewed_at, created_at) < ?', [$fromDateTime])
                ->sum('quantity');
            $incomingRows = DB::table('share_transfers as transfers')
                ->join('members as counterpart', 'counterpart.id', '=', 'transfers.from_member_id')
                ->where('transfers.company_id', $companyId)
                ->where('counterpart.company_id', $companyId)
                ->where('transfers.to_member_id', $member->id)
                ->where('transfers.status', 'approved')
                ->when(
                    $currentMember === null && $request->user()->role !== 'Super Admin',
                    fn ($query) => $query->where('transfers.created_by', $request->user()->id)
                )
                ->whereRaw(
                    'COALESCE(transfers.reviewed_at, transfers.created_at) >= ? AND COALESCE(transfers.reviewed_at, transfers.created_at) < ?',
                    [$fromDateTime, $toDateTime]
                )
                ->selectRaw('transfers.id, transfers.quantity, transfers.reason, counterpart.full_name as counterpart_name, counterpart.member_code as counterpart_code, COALESCE(transfers.reviewed_at, transfers.created_at) as transaction_at')
                ->get();
            $outgoingRows = DB::table('share_transfers as transfers')
                ->join('members as counterpart', 'counterpart.id', '=', 'transfers.to_member_id')
                ->where('transfers.company_id', $companyId)
                ->where('counterpart.company_id', $companyId)
                ->where('transfers.from_member_id', $member->id)
                ->where('transfers.status', 'approved')
                ->when(
                    $currentMember === null && $request->user()->role !== 'Super Admin',
                    fn ($query) => $query->where('transfers.created_by', $request->user()->id)
                )
                ->whereRaw(
                    'COALESCE(transfers.reviewed_at, transfers.created_at) >= ? AND COALESCE(transfers.reviewed_at, transfers.created_at) < ?',
                    [$fromDateTime, $toDateTime]
                )
                ->selectRaw('transfers.id, transfers.quantity, transfers.reason, counterpart.full_name as counterpart_name, counterpart.member_code as counterpart_code, COALESCE(transfers.reviewed_at, transfers.created_at) as transaction_at')
                ->get();

            foreach ($purchaseRows as $transaction) {
                $entries->push([
                    'date' => Carbon::parse($transaction->transaction_at),
                    'reference' => $transaction->payment_reference,
                    'description' => 'Share purchase · ' . $transaction->payment_method,
                    'type' => 'purchase',
                    'debit' => 0.0,
                    'credit' => (float) $transaction->quantity,
                    'amount' => (float) $transaction->gross_amount,
                ]);
            }
            foreach ($incomingRows as $transfer) {
                $entries->push([
                    'date' => Carbon::parse($transfer->transaction_at),
                    'reference' => 'TR-' . $transfer->id,
                    'description' => 'Transfer from ' . $transfer->counterpart_name . ' (' . $transfer->counterpart_code . ') · ' . $transfer->reason,
                    'type' => 'transfer_in',
                    'debit' => 0.0,
                    'credit' => (float) $transfer->quantity,
                    'amount' => null,
                ]);
            }
            foreach ($outgoingRows as $transfer) {
                $entries->push([
                    'date' => Carbon::parse($transfer->transaction_at),
                    'reference' => 'TR-' . $transfer->id,
                    'description' => 'Transfer to ' . $transfer->counterpart_name . ' (' . $transfer->counterpart_code . ') · ' . $transfer->reason,
                    'type' => 'transfer_out',
                    'debit' => (float) $transfer->quantity,
                    'credit' => 0.0,
                    'amount' => null,
                ]);
            }

            $entries = $entries->sort(function (array $left, array $right): int {
                return [$left['date']->getTimestamp(), $left['reference']]
                    <=> [$right['date']->getTimestamp(), $right['reference']];
            })->values();
            $openingBalance = round((float) $openingPurchases + (float) $openingTransfersIn - (float) $openingTransfersOut, 4);
            $runningBalance = $openingBalance;
            $entries = $entries->map(function (array $entry) use (&$runningBalance): array {
                $runningBalance = round($runningBalance + $entry['credit'] - $entry['debit'], 4);
                $entry['balance'] = $runningBalance;

                return $entry;
            });
            $closingBalance = $runningBalance;
            $purchasedShares = (float) $entries->where('type', 'purchase')->sum('credit');
            $transferredInShares = (float) $entries->where('type', 'transfer_in')->sum('credit');
            $transferredOutShares = (float) $entries->where('type', 'transfer_out')->sum('debit');
            $purchaseAmount = (float) $entries->where('type', 'purchase')->sum('amount');
        }

        return view('reports.member-ledger', [
            'members' => $members,
            'member' => $member,
            'profileMember' => $currentMember,
            'from' => $from,
            'to' => $to,
            'entries' => $entries,
            'openingBalance' => $openingBalance,
            'closingBalance' => $closingBalance,
            'purchasedShares' => $purchasedShares,
            'transferredInShares' => $transferredInShares,
            'transferredOutShares' => $transferredOutShares,
            'purchaseAmount' => $purchaseAmount,
        ]);
    }
}
