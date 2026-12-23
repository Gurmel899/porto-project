<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = ['title' => 'Contoh Sertifikat', 'issuer' => 'Contoh Penerbit', 'category' => 'Web', 'issued_on' => '2020-01-01', 'expires_on' => '2021-01-01', 'credential' => 'WEB-456', 'verification_url' => 'https://example.org/verify', 'position' => 1, 'published' => 1];

    public function test_admin_access_and_validation(): void
    {
        $this->get('/admin/certificates')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post('/admin/certificates', self::DATA)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/certificates')->assertOk()->assertSee('Tambah sertifikat');
        $this->get('/admin/certificates/create')->assertOk()->assertSee('Simpan sertifikat');
        $this->post('/admin/certificates', [
            'document' => UploadedFile::fake()->create('bad.svg', 5, 'image/svg+xml'),
            'expires_on' => '2019-01-01', 'verification_url' => 'javascript:alert(1)',
        ] + self::DATA)->assertSessionHasErrors(['document', 'expires_on', 'verification_url']);
        $this->post('/admin/certificates', ['document' => UploadedFile::fake()->create('large.pdf', 2049, 'application/pdf')] + self::DATA)->assertSessionHasErrors('document');
        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_private_pdf_publication_tracking_and_archive(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/certificates', ['published' => 0, 'document' => UploadedFile::fake()->createWithContent('sample.pdf', '%PDF-1.4')] + self::DATA)->assertSessionHasNoErrors()->assertRedirect('/admin/certificates');
        $cert = Certificate::firstOrFail();
        $url = '/admin/certificates/'.$cert->id;
        $download = route('certificates.download', $cert);
        $this->get($url.'/edit')->assertOk()->assertSee('WEB-456');
        $this->get($download)->assertDownload('contoh-sertifikat.pdf');
        auth()->logout();
        $this->get($download)->assertNotFound();
        $this->get('/')->assertDontSee('WEB-456');
        $event = ['event' => 'certificate', 'target' => $cert->title];
        $this->postJson('/portfolio/events', $event)->assertUnprocessable();
        $this->actingAs($admin)->patch($url, self::DATA)->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('WEB-456')->assertSee('Kedaluwarsa pada')->assertSee('https://example.org/verify');
        $this->get($download)->assertDownload('contoh-sertifikat.pdf');
        $this->get(route('certificates.image', $cert))->assertNotFound();
        $this->postJson('/portfolio/events', $event)->assertNoContent();
        $this->assertDatabaseHas('analytics_events', ['certificate_id' => $cert->id]);
        $this->actingAs($admin)->patch($url, ['title' => 'Revisi Sertifikat'] + self::DATA)->assertSessionHasNoErrors();
        $this->get('/admin/dashboard')->assertOk()->assertSee('Revisi Sertifikat');
        $this->get('/admin/certificates')->assertOk()->assertSee('1 kali dibuka');
        $this->patch($url.'/archive')->assertRedirect('/admin/certificates');
        auth()->logout();
        $this->get($download)->assertNotFound();
        $this->actingAs($admin)->patch($url.'/restore')->assertRedirect('/admin/certificates');
        $this->assertFalse($cert->fresh()->published);
        $this->assertFalse($cert->fresh()->archived);
        $this->assertSame($cert->path, $cert->fresh()->path);
    }

    public function test_image_formats_and_categories(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        foreach (['png', 'jpg', 'webp'] as $extension) {
            $this->actingAs($admin)->post('/admin/certificates', [
                'title' => 'Kursus '.$extension, 'category' => $extension, 'document' => UploadedFile::fake()->image('test.'.$extension),
            ] + self::DATA)->assertSessionHasNoErrors();
            $cert = Certificate::latest('id')->firstOrFail();
            auth()->logout();
            $this->get(route('certificates.image', $cert))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $this->get('/')->assertOk()->assertSee('data-filter="png"', false)->assertSee('certificate-track')->assertSee('project-track');
    }
}
