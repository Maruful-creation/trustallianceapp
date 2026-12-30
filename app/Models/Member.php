<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\CompanyContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Member extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'member_code', 'user_id', 'created_by', 'full_name', 'father_name', 'mother_name',
        'date_of_birth', 'mobile', 'email', 'profession', 'status',
        'reviewed_by', 'reviewed_at', 'review_notes', 'committed_share_quantity',
        'nid_document_path', 'profile_image_path', 'signature_image_path',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
            'committed_share_quantity' => 'decimal:4',
        ];
    }

    public static function nextMemberCode(?int $companyId = null, ?Carbon $date = null): string
    {
        $companyId ??= app(CompanyContext::class)->id() ?? (int) Company::query()->orderBy('id')->value('id');
        if ($companyId < 1) {
            throw new RuntimeException('Cannot generate a member ID without an active company.');
        }

        $period = $date ?? now();
        $prefix = 'ME-TA-Y' . $period->format('y') . '-M' . $period->format('m') . '-';
        $lastMemberCode = DB::table('members')
            ->where('company_id', $companyId)
            ->where('member_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->max('member_code');
        $nextSequence = $lastMemberCode === null
            ? 1
            : ((int) substr($lastMemberCode, strlen($prefix))) + 1;

        return $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public function shareTransactions(): HasMany
    {
        return $this->hasMany(ShareTransaction::class);
    }

    public function nominees(): HasMany
    {
        return $this->hasMany(Nominee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
