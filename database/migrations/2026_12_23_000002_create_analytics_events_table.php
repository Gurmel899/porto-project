<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->timestamp('created_at')->index();
            $table->char('visitor', 64);
            $table->string('event', 24);
            $table->string('target')->nullable();
            $table->string('source', 32)->nullable();
            $table->string('device', 16)->nullable();
            $table->index(['event', 'created_at']);
            $table->index(['visitor', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_events');
    }
};
