<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberInactivityReview extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'member_id',
        'review_period_end',
        'consecutive_inactive_months',
        'last_purchase_at',
        'notice_text',
        'notice_issued_at',
        'notice_issued_by',
        'member_response',
        'decision',
        'decision_notes',
        'effective_at',
        'status',
        'decided_at',
        'decided_by',
    ];

    protected function casts(): array
    {
        return [
            'review_period_end' => 'date',
            'last_purchase_at' => 'datetime',
            'notice_issued_at' => 'datetime',
            'effective_at' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function noticeIssuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notice_issued_by');
    }

    public function decisionMaker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
