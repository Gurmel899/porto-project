<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_message_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->uuid('submission')->unique();
            $table->text('body');
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->index(['contact_message_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_replies');
    }
};
