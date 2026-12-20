<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareTransaction extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'member_id', 'quantity', 'nav_per_share', 'nav_rate_id', 'gross_amount',
        'payment_method', 'payment_reference', 'status', 'created_by',
        'updated_by', 'approved_by', 'approved_at', 'reviewed_by', 'reviewed_at', 'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'nav_per_share' => 'decimal:4',
            'gross_amount' => 'decimal:4',
            'approved_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function navRate(): BelongsTo
    {
        return $this->belongsTo(NavRate::class);
    }
}
