<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('governance_meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('title');
            $table->dateTime('scheduled_at');
            $table->text('agenda');
            $table->longText('minutes')->nullable();
            $table->string('status')->default('scheduled');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('minutes_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('minutes_recorded_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'scheduled_at']);
        });

        Schema::create('governance_resolutions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('meeting_id')->constrained('governance_meetings')->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->dateTime('closes_at');
            $table->string('status')->default('open');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'closes_at']);
        });

        Schema::create('governance_resolution_voters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('resolution_id')->constrained('governance_resolutions')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->decimal('share_quantity', 20, 4)->default(0);
            $table->timestamps();

            $table->unique(['resolution_id', 'member_id']);
            $table->index(['company_id', 'resolution_id']);
        });

        Schema::create('governance_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->foreignId('voter_id')->unique()->constrained('governance_resolution_voters')->cascadeOnDelete();
            $table->string('member_choice');
            $table->string('share_choice')->nullable();
            $table->foreignId('cast_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('cast_at');
            $table->timestamps();
        });

        DB::table('role_module_permissions')->updateOrInsert(
            ['role' => 'Member', 'module_key' => 'governance'],
            ['can_view' => true, 'can_post' => false, 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        DB::table('role_module_permissions')
            ->where('role', 'Member')
            ->where('module_key', 'governance')
            ->update(['can_view' => false, 'updated_at' => now()]);

        Schema::dropIfExists('governance_votes');
        Schema::dropIfExists('governance_resolution_voters');
        Schema::dropIfExists('governance_resolutions');
        Schema::dropIfExists('governance_meetings');
    }
};
