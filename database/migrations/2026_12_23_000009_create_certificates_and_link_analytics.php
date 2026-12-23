<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150)->unique();
            $table->string('issuer', 150);
            $table->string('category', 50);
            $table->date('issued_on');
            $table->date('expires_on')->nullable();
            $table->string('credential', 150)->nullable();
            $table->string('verification_url', 1000)->nullable();
            $table->string('path');
            $table->string('extension', 8);
            $table->integer('position')->default(10);
            $table->boolean('published')->default(false);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->foreignId('certificate_id')->nullable()->index()->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->dropIndex(['certificate_id']);
            $table->dropConstrainedForeignId('certificate_id');
        });
        Schema::dropIfExists('certificates');
    }
};
