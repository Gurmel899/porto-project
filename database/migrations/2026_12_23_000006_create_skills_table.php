<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('icon')->nullable();
            $table->integer('position');
            $table->boolean('visible')->default(true);
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });

        foreach (config('skills') as $index => $skill) {
            DB::table('skills')->insert([
                'name' => $skill['name'], 'icon' => $skill['icon'] ?? null, 'position' => ($index + 1) * 10,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('skills');
    }
};
