<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class GovernanceResolution extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'meeting_id',
        'title',
        'description',
        'closes_at',
        'status',
        'created_by',
        'closed_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(GovernanceMeeting::class, 'meeting_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function voters(): HasMany
    {
        return $this->hasMany(GovernanceResolutionVoter::class, 'resolution_id');
    }

    public function votes(): HasManyThrough
    {
        return $this->hasManyThrough(
            GovernanceVote::class,
            GovernanceResolutionVoter::class,
            'resolution_id',
            'voter_id',
            'id',
            'id',
        );
    }
}
