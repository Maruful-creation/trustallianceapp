<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_inactivity_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->date('review_period_end');
            $table->unsignedTinyInteger('consecutive_inactive_months');
            $table->timestamp('last_purchase_at')->nullable();
            $table->text('notice_text');
            $table->timestamp('notice_issued_at');
            $table->foreignId('notice_issued_by')->constrained('users');
            $table->text('member_response')->nullable();
            $table->string('decision')->nullable();
            $table->text('decision_notes')->nullable();
            $table->date('effective_at')->nullable();
            $table->string('status')->default('notice_sent');
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['member_id', 'review_period_end']);
            $table->index(['status', 'review_period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_inactivity_reviews');
    }
};
