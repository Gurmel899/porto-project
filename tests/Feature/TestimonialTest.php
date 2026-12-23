<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TestimonialTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'name' => 'Klien Pertama',
        'rating' => 4,
        'company' => 'Perusahaan Contoh',
        'review' => 'Pengerjaan tepat waktu.',
        'position' => 10,
        'featured' => 0,
        'published' => 1,
    ];

    public function test_access_and_validation(): void
    {
        $this->get('/admin/testimonials')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post('/admin/testimonials', self::DATA)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/testimonials')->assertOk()->assertSee('Tambah testimoni')->assertSee('Testimoni Klien');
        $this->get('/admin/testimonials/create')->assertOk()->assertSee('Simpan testimoni');
        $this->post('/admin/testimonials', ['rating' => 6, 'photo' => UploadedFile::fake()->create('file.pdf', 10, 'application/pdf'), 'position' => -1] + self::DATA)
            ->assertSessionHasErrors(['rating', 'photo', 'position']);
        $this->assertDatabaseCount('testimonials', 0);
    }

    public function test_drafts_publication_and_recovery(): void
    {
        Storage::fake('local');
        $this->get('/')->assertDontSee('id="testimonials"', false);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/testimonials', ['published' => 0, 'archived' => true, 'photo' => UploadedFile::fake()->image('avatar.jpg')] + self::DATA)->assertRedirect('/admin/testimonials');
        $testimonial = Testimonial::firstOrFail();
        $url = '/admin/testimonials/'.$testimonial->id;
        $this->assertFalse($testimonial->archived);
        $photo = route('testimonials.photo', $testimonial);
        $this->get($photo)->assertNotFound();
        $this->get('/')->assertDontSee($testimonial->name);
        $this->get($url.'/edit')->assertOk()->assertSee($testimonial->name);
        $this->patch($url, self::DATA)->assertRedirect('/admin/testimonials');
        $this->get('/')->assertOk()->assertSee('href="#testimonials"', false)->assertSee($testimonial->name)
            ->assertSee('testimonial-track')->assertSee('4 dari 5 bintang')->assertSee('Perusahaan Contoh');
        $this->get($photo)->assertOk();
        $this->get('/admin/testimonials')->assertOk()->assertSee('Klien Pertama');
        $this->patch($url.'/archive')->assertRedirect('/admin/testimonials');
        $this->get('/')->assertDontSee($testimonial->name);
        $this->get($photo)->assertNotFound();
        $this->get($url.'/edit')->assertNotFound();
        $this->patch($url.'/restore')->assertRedirect('/admin/testimonials');
        $this->assertFalse($testimonial->fresh()->archived);
        $this->assertFalse($testimonial->fresh()->published);
    }

    public function test_featured_testimonials_first_and_safe_output(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/testimonials', self::DATA);
        $this->post('/admin/testimonials', ['name' => 'Klien Kedua', 'position' => 99, 'featured' => 1, 'review' => '<script>unsafe()</script>'] + self::DATA);
        auth()->logout();
        $this->get('/')->assertOk()->assertSeeInOrder(['Klien Kedua', 'Klien Pertama'])
            ->assertSee('<script>unsafe()</script>')->assertDontSee('<script>unsafe()</script>', false);
    }
}
