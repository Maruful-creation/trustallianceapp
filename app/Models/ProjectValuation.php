<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class ProjectValuation extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'project_name',
        'valuation_date',
        'value',
        'notes',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'valuation_date' => 'date',
            'value' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }
}
