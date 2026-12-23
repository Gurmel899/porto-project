<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = ['title' => 'Atlas', 'category' => 'Desktop', 'status' => 'Selesai', 'year' => 2025, 'description' => 'Aplikasi contoh', 'featured' => 1, 'published' => 1, 'position' => 1, 'outcome' => 'Hasil pengujian', 'demo_url' => 'https://example.org/app', 'github_url' => 'https://github.com/demo/app'];

    public function test_access_and_validation(): void
    {
        $this->get('/admin/projects')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post('/admin/projects', self::DATA)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/projects')->assertOk()->assertSee('Tambah proyek')->assertSee('Langkah');
        $this->get('/admin/projects/create')->assertOk()->assertSee('Tambah gambar galeri');
        $this->post('/admin/projects', ['demo_url' => 'javascript:alert(1)', 'github_url' => 'https://example.org', 'cover' => UploadedFile::fake()->create('icon.svg', 12, 'image/svg+xml'), 'skills' => [123456]] + self::DATA)->assertSessionHasErrors(['demo_url', 'github_url', 'cover', 'skills']);
        $this->assertDatabaseCount('projects', 3);
    }

    public function test_publishing_gallery_analytics_and_archiving(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $data = self::DATA + ['skills' => [Skill::where('name', 'PHP')->firstOrFail()->id]];
        $this->actingAs($admin)->post('/admin/projects', $data + ['cover' => UploadedFile::fake()->image('a.png'), 'images' => [UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors()->assertRedirect('/admin/projects');
        $project = Project::where('title', 'Atlas')->firstOrFail();
        $url = '/admin/projects/'.$project->id;
        $media = route('project.media', [$project, 0]);
        $this->get($url.'/edit')->assertOk()->assertSee('Atlas');
        auth()->logout();
        $this->get('/')->assertOk()->assertSeeInOrder(['data-project="Atlas"', 'Hasil pengujian', 'data-project="Ruang Baca"'], false)->assertSee($media)->assertSee('data-filter="Desktop"', false)->assertDontSee('Langkah');
        $this->get($media)->assertOk();
        $this->postJson('/portfolio/events', ['event' => 'project', 'target' => 'Atlas'])->assertNoContent();
        $this->assertDatabaseHas('analytics_events', ['project_id' => $project->id]);
        $this->actingAs($admin)->patch($url, ['title' => 'Atlas Edit'] + $data)->assertSessionHasNoErrors();
        $this->get('/admin/projects')->assertSee('1 kali dibuka');
        $this->get('/admin/dashboard')->assertOk()->assertSee('Atlas Edit');
        $this->patch($url.'/archive')->assertRedirect('/admin/projects');
        auth()->logout();
        $this->get($media)->assertNotFound();
        $this->get('/')->assertDontSee('Atlas Edit');
        $this->actingAs($admin)->patch($url.'/restore')->assertRedirect('/admin/projects');
        $this->assertFalse($project->fresh()->published);
        $this->assertCount(1, $project->fresh()->gallery);
        $this->patch($url, ['remove' => [0]] + $data)->assertSessionHasNoErrors();
        $this->get($media)->assertNotFound();
    }
}
