<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GovernanceMeeting extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'title',
        'scheduled_at',
        'agenda',
        'minutes',
        'status',
        'created_by',
        'minutes_recorded_by',
        'minutes_recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'minutes_recorded_at' => 'datetime',
        ];
    }

    public function resolutions(): HasMany
    {
        return $this->hasMany(GovernanceResolution::class, 'meeting_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function minutesRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'minutes_recorded_by');
    }
}
