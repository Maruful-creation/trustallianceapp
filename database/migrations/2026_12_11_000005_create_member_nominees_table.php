<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_nominees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship');
            $table->string('mobile', 30);
            $table->string('nid_number', 50);
            $table->decimal('percentage', 5, 2);
            $table->string('photo_path');
            $table->string('nid_document_path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_nominees');
    }
};
