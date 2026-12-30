<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            $companyId = app(CompanyContext::class)->id();
            if ($companyId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('company_id'), $companyId);
            }
        });

        static::addGlobalScope('user_data', function (Builder $builder): void {
            $user = auth()->user();
            if ($user === null || $user->role === 'Super Admin') {
                return;
            }

            $table = $builder->getModel()->getTable();
            $userId = (int) $user->id;
            $memberIds = DB::table('members')
                ->where(function ($query) use ($userId): void {
                    $query->where('user_id', $userId)
                        ->orWhere('created_by', $userId);
                })
                ->when(
                    app(CompanyContext::class)->id() !== null,
                    fn ($query) => $query->where('company_id', app(CompanyContext::class)->id())
                )
                ->select('id');

            $builder->where(function (Builder $ownerQuery) use ($table, $userId, $memberIds): void {
                if ($table === 'members') {
                    $ownerQuery->where('user_id', $userId)
                        ->orWhere('created_by', $userId);
                } elseif ($table === 'share_transactions') {
                    $ownerQuery->where('created_by', $userId)
                        ->orWhereIn('member_id', $memberIds);
                } elseif ($table === 'share_transfers') {
                    $ownerQuery->where('created_by', $userId)
                        ->orWhereIn('from_member_id', $memberIds)
                        ->orWhereIn('to_member_id', $memberIds);
                } elseif (in_array($table, ['member_nominees', 'member_inactivity_reviews'], true)) {
                    $ownerQuery->whereIn('member_id', $memberIds);
                } elseif ($table === 'governance_resolution_voters') {
                    $ownerQuery->whereIn('member_id', $memberIds);
                } elseif ($table === 'governance_votes') {
                    $voterIds = DB::table('governance_resolution_voters')
                        ->whereIn('member_id', $memberIds)
                        ->select('id');
                    $ownerQuery->where('cast_by', $userId)
                        ->orWhereIn('voter_id', $voterIds);
                } elseif ($table === 'governance_resolutions') {
                    $resolutionIds = DB::table('governance_resolution_voters')
                        ->whereIn('member_id', $memberIds)
                        ->select('resolution_id');
                    $ownerQuery->where('created_by', $userId)
                        ->orWhereIn('id', $resolutionIds);
                } elseif ($table === 'governance_meetings') {
                    $meetingIds = DB::table('governance_resolutions')
                        ->join('governance_resolution_voters', 'governance_resolution_voters.resolution_id', '=', 'governance_resolutions.id')
                        ->whereIn('governance_resolution_voters.member_id', $memberIds)
                        ->select('governance_resolutions.meeting_id');
                    $ownerQuery->where('created_by', $userId)
                        ->orWhereIn('id', $meetingIds);
                } elseif ($table === 'journal_entries') {
                    $transactionIds = DB::table('share_transactions')
                        ->where('created_by', $userId)
                        ->orWhereIn('member_id', $memberIds)
                        ->select('id');
                    $ownerQuery->where('created_by', $userId)
                        ->orWhere(function (Builder $sourceQuery) use ($transactionIds): void {
                            $sourceQuery->where('source_type', \App\Models\ShareTransaction::class)
                                ->whereIn('source_id', $transactionIds);
                        });
                } elseif ($table === 'journal_entry_lines') {
                    $entryIds = DB::table('journal_entries')
                        ->where('created_by', $userId)
                        ->orWhere(function ($sourceQuery) use ($userId, $memberIds): void {
                            $sourceQuery->where('source_type', \App\Models\ShareTransaction::class)
                                ->whereIn('source_id', DB::table('share_transactions')
                                    ->where('created_by', $userId)
                                    ->orWhereIn('member_id', $memberIds)
                                    ->select('id'));
                        })
                        ->select('id');
                    $ownerQuery->whereIn('journal_entry_id', $entryIds);
                } elseif ($table === 'nav_rates') {
                    $ownerQuery->where('created_by', $userId)
                        ->orWhere('status', 'approved');
                } elseif (in_array($table, ['accounts', 'bank_accounts'], true)) {
                    $ownerQuery->whereRaw('1 = 1');
                } else {
                    $ownerColumn = match (true) {
                        Schema::hasColumn($table, 'created_by') => 'created_by',
                        Schema::hasColumn($table, 'prepared_by') => 'prepared_by',
                        Schema::hasColumn($table, 'user_id') => 'user_id',
                        Schema::hasColumn($table, 'cast_by') => 'cast_by',
                        default => null,
                    };
                    if ($ownerColumn === null) {
                        $ownerQuery->whereRaw('1 = 0');
                    } else {
                        $ownerQuery->where($ownerColumn, $userId);
                    }
                }
            });
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('company_id') !== null) {
                return;
            }

            $companyId = app(CompanyContext::class)->id() ?? Company::query()->orderBy('id')->value('id');
            if ($companyId === null) {
                throw new RuntimeException('Cannot create company-owned data before a company is registered.');
            }

            $model->setAttribute('company_id', $companyId);
        });
    }
}
