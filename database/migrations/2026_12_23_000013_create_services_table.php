<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100)->unique();
            $table->string('icon', 32);
            $table->text('description');
            $table->text('scope')->nullable();
            $table->string('price', 80)->nullable();
            $table->string('duration', 60)->nullable();
            $table->integer('position')->default(10);
            $table->boolean('featured')->default(false);
            $table->boolean('published')->default(false);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
