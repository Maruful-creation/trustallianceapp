<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nav_rates', function (Blueprint $table) {
            $table->string('calculation_mode')->default('manual')->after('status');
            $table->decimal('total_assets', 20, 4)->nullable()->after('calculation_mode');
            $table->decimal('total_liabilities', 20, 4)->nullable()->after('total_assets');
            $table->decimal('active_share_count', 20, 4)->nullable()->after('total_liabilities');
        });
    }

    public function down(): void
    {
        Schema::table('nav_rates', function (Blueprint $table) {
            $table->dropColumn([
                'calculation_mode',
                'total_assets',
                'total_liabilities',
                'active_share_count',
            ]);
        });
    }
};
