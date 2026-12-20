<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class ExternalInvestor extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'investor_name',
        'project_name',
        'contact_details',
        'investment_value',
        'quantity',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'investment_value' => 'decimal:4',
            'quantity' => 'decimal:4',
        ];
    }
}
