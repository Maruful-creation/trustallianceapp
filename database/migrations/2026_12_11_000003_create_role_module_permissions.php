<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_module_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->string('module_key');
            $table->boolean('can_view')->default(false);
            $table->timestamps();
            $table->unique(['role', 'module_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_module_permissions');
    }
};
