<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legacy_user_roles', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('role');
        });

        DB::table('users')
            ->where('role', '<>', 'Super Admin')
            ->get(['id', 'role'])
            ->each(function (object $user): void {
                DB::table('legacy_user_roles')->insert([
                    'user_id' => $user->id,
                    'role' => $user->role,
                ]);

                $hasUserOverrides = DB::table('user_module_permissions')
                    ->where('user_id', $user->id)
                    ->exists();
                if (!$hasUserOverrides) {
                    DB::table('role_module_permissions')
                        ->where('role', $user->role)
                        ->get(['module_key', 'can_view', 'can_post'])
                        ->each(function (object $permission) use ($user): void {
                            DB::table('user_module_permissions')->insertOrIgnore([
                                'user_id' => $user->id,
                                'module_key' => $permission->module_key,
                                'can_view' => $permission->can_view,
                                'can_post' => $permission->can_post,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        });
                }
            });

        DB::table('users')
            ->where('role', '<>', 'Super Admin')
            ->update(['role' => 'User', 'updated_at' => now()]);

        Schema::table('members', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
        });

        if (Schema::hasTable('legacy_user_roles')) {
            foreach (DB::table('legacy_user_roles')->get(['user_id', 'role']) as $legacyRole) {
                DB::table('users')
                    ->where('id', $legacyRole->user_id)
                    ->where('role', 'User')
                    ->update(['role' => $legacyRole->role, 'updated_at' => now()]);
            }
            Schema::drop('legacy_user_roles');
        }
    }
};