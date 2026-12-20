<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nav_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('nav_per_share', 20, 4);
            $table->date('effective_date');
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'effective_date']);
        });

        Schema::table('share_transactions', function (Blueprint $table) {
            $table->foreignId('nav_rate_id')->nullable()->after('nav_per_share')->constrained('nav_rates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('share_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nav_rate_id');
        });

        Schema::dropIfExists('nav_rates');
    }
};
