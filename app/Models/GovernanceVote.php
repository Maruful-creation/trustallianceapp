<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GovernanceVote extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'voter_id', 'member_choice', 'share_choice', 'cast_by', 'cast_at'];

    protected function casts(): array
    {
        return ['cast_at' => 'datetime'];
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(GovernanceResolutionVoter::class, 'voter_id');
    }

    public function caster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cast_by');
    }
}
