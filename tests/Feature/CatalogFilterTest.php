<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_search_and_publication_filter(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $base = Project::firstOrFail()->getAttributes();
        unset($base['id'], $base['created_at'], $base['updated_at']);
        foreach ([['Alpha 100% Web', true, false], ['Alpha 100x App', false, false], ['Alpha Legacy', false, true]] as [$title, $published, $archived]) {
            $project = new Project;
            $project->forceFill(array_merge($base, compact('title', 'published', 'archived')))->save();
        }
        $this->get('/admin/projects?q=alpha&publication=published')->assertOk()->assertSee('Alpha 100% Web')->assertDontSee('Alpha 100x App')->assertDontSee('Alpha Legacy');
        $this->get('/admin/projects?q=100%25')->assertOk()->assertSee('Alpha 100% Web')->assertDontSee('Alpha 100x App');
        $this->get('/admin/projects?publication=archived')->assertOk()->assertSee('Alpha Legacy')->assertDontSee('Alpha 100% Web');
        $this->get('/admin/projects?q=no-result-xyz')->assertOk()->assertSee('Tidak ada proyek yang cocok');
    }

    public function test_certificate_search_issuer_and_status(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ([['Cloud A', 'Example Academy', true, false], ['Cloud B', 'Example Academy', false, false], ['Cloud Old', 'Other School', false, true]] as [$title, $issuer, $published, $archived]) {
            $certificate = new Certificate;
            $certificate->forceFill(compact('title', 'issuer', 'published', 'archived') + [
                'category' => 'Cloud', 'issued_on' => '2025-01-01',
                'path' => 'certificates/example.pdf', 'extension' => 'pdf',
            ])->save();
        }
        $this->get('/admin/certificates?q=example&publication=draft')->assertOk()->assertSee('Cloud B')->assertDontSee('Cloud A')->assertDontSee('Cloud Old');
        $this->get('/admin/certificates?q=no-result-xyz')->assertOk()->assertSee('Tidak ada sertifikat yang cocok');
        $this->getJson('/admin/certificates?publication=invalid')->assertUnprocessable();
    }
}
