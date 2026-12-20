<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GovernanceResolutionVoter extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'resolution_id', 'member_id', 'share_quantity'];

    protected function casts(): array
    {
        return ['share_quantity' => 'decimal:4'];
    }

    public function resolution(): BelongsTo
    {
        return $this->belongsTo(GovernanceResolution::class, 'resolution_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function vote(): HasOne
    {
        return $this->hasOne(GovernanceVote::class, 'voter_id');
    }
}
