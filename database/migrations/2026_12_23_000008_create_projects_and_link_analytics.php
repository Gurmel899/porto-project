<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120)->unique();
            $table->string('category', 40);
            $table->string('status');
            $table->integer('year')->nullable();
            $table->text('description');
            foreach (['problem', 'solution', 'outcome', 'github_url', 'demo_url', 'stack', 'thumbnail'] as $field) {
                $table->text($field)->nullable();
            }
            $table->json('gallery')->nullable();
            $table->integer('position');
            foreach (['published', 'featured', 'archived'] as $flag) {
                $table->boolean($flag)->default(false);
            }
            $table->timestamps();
        });
        Schema::create('project_skill', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained();
            $table->foreignId('skill_id')->constrained();
            $table->primary(['project_id', 'skill_id']);
        });
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->index()->constrained();
        });

        DB::transaction(function () {
            $items = config('portfolio.projects');
            $items[] = ['title' => 'Langkah', 'category' => 'Mobile', 'description' => 'Jurnal perjalanan untuk mencatat rute, foto dan lokasi favorit.', 'stack' => 'Flutter / SQLite', 'published' => false];
            $ids = DB::table('skills')->pluck('id', 'name');
            foreach ($items as $index => $item) {
                $stack = explode(' / ', $item['stack']);
                $extras = [];
                $links = [];
                foreach ($stack as $name) {
                    $key = $name === 'Tailwind' ? 'Tailwind CSS' : $name;
                    if (isset($ids[$key])) {
                        $links[] = $ids[$key];
                    } else {
                        $extras[] = $name;
                    }
                }
                $id = DB::table('projects')->insertGetId([
                    'title' => $item['title'], 'description' => $item['description'], 'category' => $item['category'],
                    'stack' => implode(' / ', $extras) ?: null, 'status' => 'Selesai', 'position' => 10 * ($index + 1),
                    'published' => $item['published'] ?? true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ($links as $skill) {
                    DB::table('project_skill')->insert(['project_id' => $id, 'skill_id' => $skill]);
                }
                DB::table('analytics_events')->where('event', 'project')->where('target', $item['title'])->update(['project_id' => $id]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('analytics_events', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropConstrainedForeignId('project_id');
        });
        Schema::dropIfExists('project_skill');
        Schema::dropIfExists('projects');
    }
};
