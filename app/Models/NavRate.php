<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NavRate extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'nav_per_share', 'effective_date', 'status', 'calculation_mode', 'total_assets',
        'total_liabilities', 'active_share_count', 'created_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'nav_per_share' => 'decimal:4',
            'total_assets' => 'decimal:4',
            'total_liabilities' => 'decimal:4',
            'active_share_count' => 'decimal:4',
            'effective_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeCurrentApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')
            ->whereDate('effective_date', '<=', now()->toDateString())
            ->orderByDesc('effective_date')
            ->orderByDesc('id');
    }
}
