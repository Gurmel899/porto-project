<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\PortfolioProfile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Testimonial;
use App\Services\PortfolioBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class MediaSecurityTest extends TestCase
{
    use RefreshDatabase;

    private string $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = storage_path('framework/testing/media-security-'.Str::uuid());
        File::makeDirectory($this->workspace.'/local', 0700, true);
        File::makeDirectory($this->workspace.'/web', 0700, true);
        config(['filesystems.disks.local.root' => $this->workspace.'/local']);
        Storage::forgetDisk('local');
        $this->app->usePublicPath($this->workspace.'/web');
    }

    protected function tearDown(): void
    {
        // Remove only this test's uniquely named synthetic fixture directory.
        if (isset($this->workspace) && str_starts_with($this->workspace, storage_path('framework/testing/media-security-'))) {
            File::deleteDirectory($this->workspace);
        }

        parent::tearDown();
    }

    public function test_media_endpoints_reject_traversal_links_and_active_content(): void
    {
        $disk = Storage::disk('local');
        $png = UploadedFile::fake()->image('safe.png')->getContent();
        $disk->put('experience/secret.png', $png);
        $disk->put('projects/valid.png', $png);
        $disk->put('projects/active.png', '<!DOCTYPE html><script>unsafe()</script>');
        $disk->makeDirectory('skills');
        $disk->makeDirectory('certificates');
        $disk->makeDirectory('seo');
        $disk->makeDirectory('testimonials');
        symlink($disk->path('experience/secret.png'), $disk->path('projects/linked.png'));
        symlink($disk->path('experience/secret.png'), $disk->path('skills/linked.png'));
        symlink($disk->path('experience/secret.png'), $disk->path('certificates/linked.png'));
        symlink($disk->path('experience/secret.png'), $disk->path('seo/linked.png'));
        symlink($disk->path('experience/secret.png'), $disk->path('testimonials/linked.png'));
        symlink($disk->path('experience'), $disk->path('projects/linked-directory'));

        $project = Project::firstOrFail();
        $project->forceFill(['published' => true, 'archived' => false, 'thumbnail' => 'projects/valid.png'])->save();
        $url = route('project.media', [$project, 'cover']);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        foreach (['projects/../experience/secret.png', 'projects/linked.png', 'projects/linked-directory/secret.png', 'projects/active.png'] as $unsafe) {
            $project->forceFill(['thumbnail' => $unsafe])->save();
            $this->get($url)->assertNotFound();
        }

        $skill = Skill::firstOrFail();
        $skill->forceFill(['visible' => true, 'archived' => false, 'icon' => 'skills/linked.png'])->save();
        $this->get(route('skill.icon', $skill))->assertNotFound();

        $certificate = new Certificate([
            'title' => 'Synthetic certificate', 'issuer' => 'Fixture', 'category' => 'Demo',
            'issued_on' => '2026-01-01', 'position' => 10, 'published' => true,
        ]);
        $certificate->forceFill(['path' => 'certificates/linked.png', 'extension' => 'png'])->save();
        $this->get(route('certificates.image', $certificate))->assertNotFound();
        $this->get(route('certificates.download', $certificate))->assertNotFound();

        $testimonial = new Testimonial([
            'name' => 'Synthetic author', 'review' => 'Fixture', 'rating' => 5,
            'published' => true, 'featured' => false, 'position' => 10,
        ]);
        $testimonial->forceFill(['photo_path' => 'testimonials/linked.png'])->save();
        $this->get(route('testimonials.photo', $testimonial))->assertNotFound();

        $profile = PortfolioProfile::current();
        $profile->seo = ['favicon' => 'seo/linked.png'];
        $profile->save();
        $this->get(route('seo.image', 'favicon'))->assertNotFound();
    }

    public function test_profile_and_cv_cannot_serve_unrelated_private_documents(): void
    {
        $disk = Storage::disk('local');
        $disk->put('experience/secret.pdf', '%PDF-1.4');
        $disk->put('experience/secret.png', UploadedFile::fake()->image('safe.png')->getContent());
        $disk->put('portfolio/photo/valid.png', UploadedFile::fake()->image('portrait.png')->getContent());
        $disk->put('portfolio/cv/valid.pdf', '%PDF-1.4');

        $profile = PortfolioProfile::current();
        $profile->forceFill(['cv_path' => 'experience/secret.pdf', 'photo_path' => 'experience/secret.png'])->save();
        $this->get(route('profile.photo'))->assertNotFound();
        $this->get(route('cv.show'))->assertNotFound();
        $this->get(route('cv.download'))->assertNotFound();
        $profile->forceFill(['cv_path' => 'portfolio/cv/valid.pdf', 'photo_path' => 'portfolio/photo/valid.png'])->save();
        $this->get(route('profile.photo'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('cv.show'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_backup_directory_cannot_overlap_public_or_media_roots(): void
    {
        foreach ([$this->workspace.'/local/archives', $this->workspace.'/web/archives', $this->workspace] as $unsafe) {
            config(['backup.path' => $unsafe]);
            try {
                app(PortfolioBackup::class)->archives();
                $this->fail('Unsafe backup location accepted.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('terpisah', $exception->getMessage());
            }
        }
        config(['backup.path' => $this->workspace.'/archives']);
        $this->assertSame([], app(PortfolioBackup::class)->archives());
    }
}
