<?php

namespace Tests\Feature;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SkillTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_and_validation(): void
    {
        $this->get('/admin/skills')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post('/admin/skills')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/skills')->assertOk()->assertSee('Tambah keahlian')->assertSee('php.svg');
        $this->post('/admin/skills', ['name' => 'PHP', 'position' => -1, 'visible' => 2, 'icon' => UploadedFile::fake()->create('bad.svg', 5, 'image/svg+xml')])->assertSessionHasErrors(['name', 'position', 'visible', 'icon']);
        $this->assertDatabaseCount('skills', 5);
    }

    public function test_skill_publication_and_archive(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $data = ['name' => 'PostgreSQL', 'position' => 1, 'visible' => 1];
        $this->actingAs($admin)->post('/admin/skills', $data + ['icon' => UploadedFile::fake()->image('db.png')])->assertRedirect('/admin/skills');
        $skill = Skill::where('name', 'PostgreSQL')->firstOrFail();
        $url = '/admin/skills/'.$skill->id;
        $this->get($url.'/edit')->assertOk()->assertSee('Simpan perubahan');
        $this->get('/')->assertOk()->assertSeeInOrder(['PostgreSQL', 'php.svg']);
        $this->get($skill->iconUrl())->assertOk();
        $this->patch($url, ['visible' => 0] + $data)->assertSessionHasNoErrors();
        $this->assertSame($skill->icon, $skill->fresh()->icon);
        auth()->logout();
        $this->get('/')->assertDontSee('PostgreSQL');
        $this->get($skill->iconUrl())->assertNotFound();
        $this->actingAs($admin)->patch($url, $data)->assertRedirect('/admin/skills');
        $this->patch($url.'/archive')->assertRedirect('/admin/skills');
        $this->get('/')->assertDontSee('PostgreSQL');
        $this->get('/admin/skills')->assertSee('Pulihkan');
        $this->patch($url.'/restore')->assertRedirect('/admin/skills');
        $this->get('/')->assertSee('PostgreSQL');
    }
}
