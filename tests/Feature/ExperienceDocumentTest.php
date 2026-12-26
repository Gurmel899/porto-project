<?php

namespace Tests\Feature;

use App\Models\TimelineEntry;
use App\Models\User;
use App\Services\AdminTwoFactor;
use App\Services\ExperienceDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExperienceDocumentTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'title' => 'Application Support',
        'organization' => 'Example Studio',
        'location' => 'Jakarta',
        'started_at' => '2024-01',
        'description' => 'Monitoring dan troubleshooting.',
        'position' => 10,
        'published' => 1,
    ];

    public function test_upload_is_private_and_requires_explicit_publication_for_public_download(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/timeline/work/create')->assertOk()->assertSee('Unggah dokumen');
        $file = UploadedFile::fake()->createWithContent('confidential-name.pdf', "%PDF-1.4\n%%EOF");
        $this->post('/admin/timeline/work', ['document' => $file, 'document_public' => 1] + self::DATA)
            ->assertSessionHasNoErrors()->assertRedirect('/admin/timeline/work');

        $entry = TimelineEntry::firstOrFail();
        $this->assertTrue(ExperienceDocument::validPath($entry->document_path));
        $this->assertFalse($entry->document_public);
        Storage::disk('local')->assertExists($entry->document_path);
        $privateUrl = route('admin.timeline.document', $entry);
        $publicUrl = route('experience.document', $entry);
        $this->get($privateUrl)->assertOk()->assertDownload('application-support.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($publicUrl)->assertNotFound();
        $this->get('/')->assertSee('Pengalaman Kerja')->assertSee('Application Support')->assertDontSee('confidential-name.pdf')->assertDontSee($publicUrl);

        $this->patch('/admin/timeline/work/'.$entry->id, ['document_public' => 1] + self::DATA)->assertSessionHasNoErrors();
        $this->assertTrue($entry->fresh()->document_public);
        auth()->logout();
        $this->get($privateUrl)->assertRedirect('/admin/login');
        $this->get($publicUrl)->assertOk()->assertDownload('application-support.pdf')->assertHeader('Content-Type', 'application/octet-stream');
        $this->get('/')->assertSee($publicUrl)->assertDontSee('confidential-name.pdf');
        $this->actingAs(User::factory()->create())->get($privateUrl)->assertForbidden();
    }

    public function test_document_replacement_removal_archive_and_restoration_preserve_privacy(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/timeline/work', ['document' => UploadedFile::fake()->create('first.pdf', 30, 'application/pdf')] + self::DATA)->assertSessionHasNoErrors();
        $entry = TimelineEntry::firstOrFail();
        $url = '/admin/timeline/work/'.$entry->id;
        $firstPath = $entry->document_path;

        $this->patch($url, ['document_public' => 1] + self::DATA)->assertSessionHasNoErrors();
        $this->patch($url, ['document' => UploadedFile::fake()->image('replacement.png'), 'document_public' => 1] + self::DATA)->assertSessionHasNoErrors();
        $entry->refresh();
        $this->assertFalse($entry->document_public);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($entry->document_path);

        $this->patch($url, ['document_public' => 1] + self::DATA)->assertSessionHasNoErrors();
        $this->patch($url.'/archive')->assertRedirect('/admin/timeline/work');
        $this->assertFalse($entry->fresh()->document_public);
        $this->get(route('experience.document', $entry))->assertNotFound();
        $this->get(route('admin.timeline.document', $entry))->assertOk();
        $this->patch($url.'/restore')->assertRedirect('/admin/timeline/work');
        $this->assertFalse($entry->fresh()->published);
        $this->patch($url, ['document_public' => 1, 'published' => 0] + self::DATA)->assertSessionHasNoErrors();
        $this->assertFalse($entry->fresh()->document_public);
        $this->patch($url, ['remove_document' => 1] + self::DATA)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($entry->document_path);
        $this->assertNull($entry->fresh()->document_path);
        $this->get(route('admin.timeline.document', $entry))->assertNotFound();
    }

    public function test_validation_rejects_invalid_uploads_and_education_attachments(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ([
            UploadedFile::fake()->create('test.svg', 5, 'image/svg+xml'),
            UploadedFile::fake()->create('test.html', 5, 'text/html'),
            UploadedFile::fake()->create('test.pdf', 2049, 'application/pdf'),
            UploadedFile::fake()->create('bad.php', 5, 'application/pdf'),
        ] as $document) {
            $this->post('/admin/timeline/work', ['document' => $document] + self::DATA)->assertSessionHasErrors('document');
        }
        $this->post('/admin/timeline/education', ['document' => UploadedFile::fake()->create('test.pdf', 10, 'application/pdf')] + self::DATA)->assertSessionHasErrors('document');
        $this->post('/admin/timeline/work', ['document' => UploadedFile::fake()->create('test.pdf', 10, 'application/pdf'), 'remove_document' => 1] + self::DATA)->assertSessionHasErrors('document');
        $this->assertDatabaseCount('timeline_entries', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('experience'));
    }

    public function test_download_cannot_access_unrelated_paths_and_requires_current_two_factor_session(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/timeline/work', ['document' => UploadedFile::fake()->create('test.pdf', 10, 'application/pdf')] + self::DATA)->assertSessionHasNoErrors();
        $entry = TimelineEntry::firstOrFail();
        $privateUrl = route('admin.timeline.document', $entry);
        $publicUrl = route('experience.document', $entry);
        $this->get($privateUrl)->assertOk();

        $admin->two_factor_secret = app(AdminTwoFactor::class)->generateSecret();
        $admin->save();
        $this->actingAs($admin)->get($publicUrl)->assertNotFound();
        $this->get($privateUrl)->assertRedirect('/admin/login');
        $this->assertGuest();

        Storage::disk('local')->put('portfolio/private.pdf', 'unrelated file');
        $entry->forceFill(['document_path' => 'portfolio/private.pdf', 'document_public' => true])->save();
        $this->get($publicUrl)->assertNotFound();
    }

    public function test_search_filter_and_separate_public_navigation(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/timeline/work', self::DATA)->assertSessionHasNoErrors();
        $this->post('/admin/timeline/work', ['title' => 'Secret Draft', 'organization' => 'Other Company', 'published' => 0] + self::DATA)->assertSessionHasNoErrors();
        $this->post('/admin/timeline/education', ['title' => 'University Program'] + self::DATA)->assertSessionHasNoErrors();
        $this->get('/admin/timeline/work?q=example&publication=published')->assertOk()->assertSee('Application Support')->assertDontSee('Secret Draft');
        $this->get('/admin/timeline/work?publication=draft')->assertOk()->assertSee('Secret Draft')->assertDontSee('Application Support');
        $this->get('/')->assertOk()->assertSee('href="#timeline"', false)->assertSee('href="#education"', false)
            ->assertSeeInOrder(['Pengalaman Kerja', 'Application Support', 'University Program'])->assertDontSee('Secret Draft');
    }
}
