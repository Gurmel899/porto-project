<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timeline_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16);
            $table->string('title', 150);
            $table->string('organization', 150);
            $table->string('location', 100)->nullable();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->text('description')->nullable();
            $table->integer('position')->default(10);
            $table->boolean('published')->default(false);
            $table->boolean('archived')->default(false);
            $table->timestamps();
            $table->index(['kind', 'archived', 'published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timeline_entries');
    }
};
