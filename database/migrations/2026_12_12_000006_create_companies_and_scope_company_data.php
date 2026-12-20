<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $companyTables = [
        'users',
        'members',
        'share_transactions',
        'share_transfers',
        'nav_rates',
        'accounts',
        'journal_entries',
        'journal_entry_lines',
        'member_nominees',
        'member_inactivity_reviews',
        'audit_logs',
        'system_settings',
    ];

    public function up(): void
    {
        $legacySettings = DB::table('system_settings')->pluck('value', 'key');

        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->text('address')->nullable();
            $table->string('currency', 3)->default('BDT');
            $table->string('timezone', 100)->default('Asia/Dhaka');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $companyId = DB::table('companies')->insertGetId([
            'name' => $legacySettings['organization_name'] ?? 'TRUST ALLIANCE',
            'address' => null,
            'currency' => strtoupper($legacySettings['currency'] ?? 'BDT'),
            'timezone' => $legacySettings['timezone'] ?? 'Asia/Dhaka',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($this->companyTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('company_id')->nullable()->constrained('companies');
            });
            DB::table($tableName)->update(['company_id' => $companyId]);
        }

        $this->replaceUniqueIndex('members', 'members_member_code_unique', 'member_code');
        $this->replaceUniqueIndex('share_transactions', 'share_transactions_payment_reference_unique', 'payment_reference');
        $this->replaceUniqueIndex('accounts', 'accounts_code_unique', 'code');
        $this->replaceUniqueIndex('journal_entries', 'journal_entries_voucher_number_unique', 'voucher_number');
        $this->replaceUniqueIndex('system_settings', 'system_settings_key_unique', 'key');
    }

    public function down(): void
    {
        $this->restoreUniqueIndex('members', ['company_id', 'member_code'], 'member_code');
        $this->restoreUniqueIndex('share_transactions', ['company_id', 'payment_reference'], 'payment_reference');
        $this->restoreUniqueIndex('accounts', ['company_id', 'code'], 'code');
        $this->restoreUniqueIndex('journal_entries', ['company_id', 'voucher_number'], 'voucher_number');
        $this->restoreUniqueIndex('system_settings', ['company_id', 'key'], 'key');

        foreach (array_reverse($this->companyTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('company_id');
            });
        }

        Schema::dropIfExists('companies');
    }

    private function replaceUniqueIndex(string $tableName, string $indexName, string $column): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($indexName, $column): void {
            $table->dropUnique($indexName);
            $table->unique(['company_id', $column]);
        });
    }

    private function restoreUniqueIndex(string $tableName, array $scopedColumns, string $column): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($scopedColumns, $column): void {
            $table->dropUnique($scopedColumns);
            $table->unique($column);
        });
    }
};
