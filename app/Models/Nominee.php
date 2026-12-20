<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nominee extends Model
{
    use BelongsToCompany;

    protected $table = 'member_nominees';

    protected $fillable = [
        'company_id',
        'name',
        'relationship',
        'mobile',
        'nid_number',
        'percentage',
        'photo_path',
        'nid_document_path',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:2',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
