<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('company', 120)->nullable();
            $table->string('photo_path')->nullable();
            $table->smallInteger('rating');
            $table->text('review');
            $table->integer('position')->default(10);
            $table->boolean('featured')->default(false);
            $table->boolean('published')->default(false);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
