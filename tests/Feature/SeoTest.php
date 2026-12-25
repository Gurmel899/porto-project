<?php

namespace Tests\Feature;

use App\Models\PortfolioProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_seo_editor_is_private_and_renders_for_admin(): void
    {
        $this->get('/admin/seo')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/seo')->assertForbidden();
        $this->patch('/admin/seo', ['title' => 'Tidak diizinkan'])->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/admin/seo')->assertOk()
            ->assertSee('Pratinjau pencarian')
            ->assertSee('Simpan SEO & Website');
    }

    public function test_public_sitemap_and_robots_use_configured_site_url(): void
    {
        config(['app.url' => 'https://portfolio.example.test']);

        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://portfolio.example.test/</loc>', false)
            ->assertDontSee('/admin')
            ->assertDontSee('/live-chat')
            ->assertDontSee('/cv/download');

        $this->get('/robots.txt')->assertOk()
            ->assertSee('Disallow: /admin/', false)
            ->assertSee('Sitemap: https://portfolio.example.test/sitemap.xml', false);
    }

    public function test_seo_can_be_saved_and_published_with_images(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch('/admin/seo', [
                'site_name' => 'Portofolio Demo',
                'brand' => 'PD',
                'title' => 'Demo Developer',
                'description' => 'Deskripsi pengujian',
                'favicon' => UploadedFile::fake()->image('favicon.png', 64, 64),
                'cover' => UploadedFile::fake()->image('cover.png', 600, 315),
            ])->assertSessionHasNoErrors()->assertRedirect('/admin/seo');

        $settings = PortfolioProfile::current()->seo;
        Storage::disk('local')->assertExists($settings['favicon']);
        Storage::disk('local')->assertExists($settings['cover']);

        $this->get('/admin/seo')->assertOk()->assertSee('Demo Developer');
        $this->patch('/admin/seo', ['title' => 'Revisi Demo'])->assertSessionHasNoErrors();
        $this->assertSame($settings['cover'], PortfolioProfile::current()->seo['cover']);

        auth()->logout();
        $this->get('/')->assertOk()
            ->assertSee('<title>Revisi Demo</title>', false)
            ->assertSee('name="description" content="Deskripsi pengujian"', false)
            ->assertSee('name="twitter:title" content="Revisi Demo"', false)
            ->assertSee('name="twitter:image"', false)
            ->assertSee('property="og:image"', false);

        $this->get('/website/favicon')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/website/cover')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_invalid_seo_inputs_do_not_create_settings(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch('/admin/seo', [
                'brand' => 'TOOLONG',
                'title' => str_repeat('a', 101),
                'favicon' => UploadedFile::fake()->image('not-square.png', 64, 32),
                'cover' => UploadedFile::fake()->create('unsafe.svg', 1, 'image/svg+xml'),
            ])->assertSessionHasErrors(['brand', 'title', 'favicon', 'cover']);

        $this->assertDatabaseCount('portfolio_profiles', 0);
        $this->get('/website/cover')->assertNotFound();
    }

    public function test_clearing_text_uses_profile_defaults(): void
    {
        $profile = PortfolioProfile::current();
        $profile->roles = [];
        $profile->seo = ['title' => 'Override'];
        $profile->save();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch('/admin/seo', ['title' => null])->assertSessionHasNoErrors();

        $this->assertSame('Portofolio | Full-stack Developer', $profile->fresh()->websiteSettings()['title']);
    }
}
