<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'title' => 'Aplikasi web khusus',
        'icon' => 'skills',
        'description' => 'Aplikasi sesuai kebutuhan bisnis.',
        'scope' => "Desain antarmuka\r\n\n Integrasi API ",
        'price' => 'Sesuai kebutuhan',
        'duration' => '4 minggu',
        'position' => 10,
        'featured' => 0,
        'published' => 1,
    ];

    public function test_access_and_validation(): void
    {
        $this->get('/admin/services')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post('/admin/services', self::DATA)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/services')->assertOk()->assertSee('Tambah layanan')->assertSee('Layanan Profesional');
        $this->get('/admin/services/create')->assertOk()->assertSee('Simpan layanan');
        $this->post('/admin/services', ['icon' => 'invalid', 'scope' => str_repeat("item\n", 9), 'position' => -1] + self::DATA)
            ->assertSessionHasErrors(['icon', 'scope', 'position']);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_drafts_publication_and_recovery(): void
    {
        $this->get('/')->assertDontSee('id="services"', false);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/services', ['published' => 0, 'archived' => true] + self::DATA)->assertRedirect('/admin/services');
        $service = Service::firstOrFail();
        $url = '/admin/services/'.$service->id;
        $this->assertFalse($service->archived);
        $this->assertSame(['Desain antarmuka', 'Integrasi API'], $service->items());
        $this->get('/')->assertDontSee($service->title);
        $this->get($url.'/edit')->assertOk()->assertSee($service->title);
        $this->patch($url, self::DATA)->assertRedirect('/admin/services');
        $this->get('/')->assertOk()->assertSee('href="#services"', false)->assertSee($service->title)
            ->assertSee('Diskusikan layanan')->assertSee('Integrasi API')->assertSee('4 minggu');
        $this->patch($url.'/archive')->assertRedirect('/admin/services');
        $this->get('/')->assertDontSee($service->title);
        $this->get($url.'/edit')->assertNotFound();
        $this->patch($url.'/restore')->assertRedirect('/admin/services');
        $this->assertFalse($service->fresh()->archived);
        $this->assertFalse($service->fresh()->published);
    }

    public function test_featured_services_first_and_safe_output(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/services', self::DATA);
        $this->post('/admin/services', ['title' => 'Audit sistem', 'position' => 99, 'featured' => 1, 'description' => '<script>unsafe()</script>'] + self::DATA);
        auth()->logout();
        $this->get('/')->assertOk()->assertSeeInOrder(['Audit sistem', 'Aplikasi web khusus'])
            ->assertSee('<script>unsafe()</script>')->assertDontSee('<script>unsafe()</script>', false);
    }
}
