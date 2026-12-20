<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class ProjectProposal extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'project_name',
        'reference',
        'proposed_value',
        'proposed_quantity',
        'purpose',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'proposed_value' => 'decimal:4',
            'proposed_quantity' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }
}
