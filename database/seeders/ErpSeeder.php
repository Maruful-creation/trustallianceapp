<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\NavRate;
use App\Models\User;
use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ErpSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = Company::query()->orderBy('id')->value('id');
        if ($companyId === null) {
            throw new \RuntimeException('Register a company before running the ERP seeder.');
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@trustalliance.local'],
            ['company_id' => $companyId, 'name' => 'Trust Alliance Admin', 'password' => Hash::make('ChangeMe123!'), 'role' => 'Super Admin', 'status' => 'active']
        );

        $accounts = [
            ['code' => '1000', 'name' => 'Cash on Hand', 'type' => 'asset'],
            ['code' => '1010', 'name' => 'Bank Accounts', 'type' => 'asset'],
            ['code' => '3000', 'name' => "Members' Share Capital", 'type' => 'equity'],
            ['code' => '4000', 'name' => 'Investment Income', 'type' => 'income'],
            ['code' => '5000', 'name' => 'Administration Expense', 'type' => 'expense'],
        ];

        foreach ($accounts as $account) {
            DB::table('accounts')->updateOrInsert(
                ['company_id' => $companyId, 'code' => $account['code']],
                $account + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $demoMember = Member::query()
            ->where('company_id', $companyId)
            ->where('full_name', 'Demo Member')
            ->first();
        if ($demoMember === null) {
            $demoMember = new Member([
                'company_id' => $companyId,
                'member_code' => Member::nextMemberCode($companyId),
                'full_name' => 'Demo Member',
            ]);
        }
        $demoMember->fill([
                'user_id' => null,
                'mobile' => '01700000000',
                'email' => null,
                'status' => 'active',
            ])->save();

        if (!NavRate::query()->where('company_id', $companyId)->exists()) {
            NavRate::create([
                'company_id' => $companyId,
                'nav_per_share' => number_format((float) config('erp.share_face_value'), 4, '.', ''),
                'effective_date' => now()->toDateString(),
                'status' => 'draft',
                'calculation_mode' => 'manual',
                'created_by' => $admin->id,
            ]);
        }

        $this->call(RoleModulePermissionSeeder::class);
    }
}
