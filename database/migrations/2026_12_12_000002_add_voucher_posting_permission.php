<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('role_module_permissions', function (Blueprint $table) {
            $table->boolean('can_post')->default(false)->after('can_view');
        });
    }

    public function down(): void
    {
        Schema::table('role_module_permissions', function (Blueprint $table) {
            $table->dropColumn('can_post');
        });
    }
};
