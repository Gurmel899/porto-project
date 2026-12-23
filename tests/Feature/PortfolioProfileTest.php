<?php

namespace Tests\Feature;

use App\Models\PortfolioProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioProfileTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = ['name' => 'Demo User', 'bio' => 'Bio publik', 'roles' => "Developer\nDesigner"];

    public function test_only_admin_can_access_profile_editor(): void
    {
        $this->get('/admin/profile')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/profile')->assertForbidden();
        $this->patch('/admin/profile', self::DATA)->assertForbidden();
        $this->assertDatabaseCount('portfolio_profiles', 0);
    }

    public function test_invalid_files_and_duplicate_roles_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->patch('/admin/profile', [
                'photo' => UploadedFile::fake()->create('image.svg', 10, 'image/svg+xml'),
                'cv' => UploadedFile::fake()->create('test.pdf', 2049, 'application/pdf'),
                'roles' => "Web\nweb",
            ] + self::DATA)->assertSessionHasErrors(['photo', 'cv', 'roles.0']);
        $this->assertDatabaseCount('portfolio_profiles', 0);
    }

    public function test_profile_and_files_are_published_and_preserved(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin/profile')->assertOk();
        $this->patch('/admin/profile', self::DATA + [
            'photo' => UploadedFile::fake()->image('photo.png'),
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4'),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/profile');
        $profile = PortfolioProfile::current();
        $this->assertSame(['Developer', 'Designer'], $profile->roles);
        $this->patch('/admin/profile', ['bio' => 'Revisi'] + self::DATA)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('portfolio_profiles', 1);
        $this->assertSame($profile->photo_path, $profile->fresh()->photo_path);
        $this->assertSame($profile->cv_path, $profile->fresh()->cv_path);
        $this->get('/admin/profile')->assertOk()->assertSee('Lihat CV saat ini');
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Demo User')->assertSee('Revisi')->assertSee('Designer')->assertSee('Unduh CV');
        $this->get('/profile/photo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/cv')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/cv/download')->assertDownload('CV-Demo-User.pdf');
    }
}
