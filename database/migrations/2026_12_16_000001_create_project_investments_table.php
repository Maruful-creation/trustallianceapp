<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_investments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('project_name');
            $table->string('reference', 100);
            $table->date('transaction_date');
            $table->decimal('quantity', 20, 4);
            $table->decimal('amount', 20, 4);
            $table->text('description')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'status', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_investments');
    }
};
