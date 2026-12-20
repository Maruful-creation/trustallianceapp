<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $members = DB::table('members')
            ->select(['id', 'company_id', 'created_at'])
            ->orderBy('company_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $sequences = [];

        foreach ($members as $member) {
            $date = Carbon::parse($member->created_at ?? now());
            $year = $date->format('y');
            $month = $date->format('m');
            $sequenceKey = $member->company_id . '-' . $year . '-' . $month;
            $sequence = $sequences[$sequenceKey] = ($sequences[$sequenceKey] ?? 0) + 1;

            DB::table('members')
                ->where('id', $member->id)
                ->update([
                    'member_code' => sprintf('ME-TA-Y%s-M%s-%04d', $year, $month, $sequence),
                ]);
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('Member ID reformatting cannot be reversed without the original member codes.');
    }
};
