<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->decimal('committed_share_quantity', 20, 4)->nullable();
            $table->string('nid_document_path')->nullable();
            $table->string('profile_image_path')->nullable();
            $table->string('signature_image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn([
                'committed_share_quantity',
                'nid_document_path',
                'profile_image_path',
                'signature_image_path',
            ]);
        });
    }
};
