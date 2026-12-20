<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('project_name');
            $table->string('reference', 100);
            $table->decimal('proposed_value', 20, 4);
            $table->decimal('proposed_quantity', 20, 4);
            $table->text('purpose');
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('project_valuations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('project_name');
            $table->date('valuation_date');
            $table->decimal('value', 20, 4);
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'valuation_date']);
        });

        Schema::create('external_investors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('investor_name');
            $table->string('project_name');
            $table->string('contact_details', 255);
            $table->decimal('investment_value', 20, 4);
            $table->decimal('quantity', 20, 4);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'project_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_investors');
        Schema::dropIfExists('project_valuations');
        Schema::dropIfExists('project_proposals');
    }
};
