<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timeline_entries', function (Blueprint $table) {
            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();
            $table->boolean('document_public')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('timeline_entries', function (Blueprint $table) {
            $table->dropColumn(['document_path', 'document_name', 'document_public']);
        });
    }
};
