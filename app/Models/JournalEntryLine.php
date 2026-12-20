<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntryLine extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'journal_entry_id', 'account_id', 'debit', 'credit', 'description'];

    protected function casts(): array
    {
        return ['debit' => 'decimal:4', 'credit' => 'decimal:4'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }
}
