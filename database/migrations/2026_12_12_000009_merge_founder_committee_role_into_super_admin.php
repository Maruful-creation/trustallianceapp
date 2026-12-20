<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'Founder / Committee')
            ->update(['role' => 'Super Admin', 'updated_at' => now()]);

        DB::table('role_module_permissions')
            ->where('role', 'Founder / Committee')
            ->delete();
    }

    public function down(): void
    {
        throw new \RuntimeException('Founder / Committee users cannot be separated from Super Admin after merging.');
    }
};
