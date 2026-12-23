<?php

namespace Tests\Feature;

use App\Http\Controllers\CvController;
use App\Models\PortfolioProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FooterTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'name' => 'Nama Footer', 'description' => 'Deskripsi khusus', 'copyright' => 'Hak cipta saya', 'show_cv' => 0,
        'socials' => [
            ['label' => 'GitHub', 'icon' => 'GitHub', 'url' => 'https://github.com/example', 'position' => 20, 'visible' => 1],
            ['label' => 'Instagram', 'icon' => 'Instagram', 'url' => 'https://instagram.com/example', 'position' => 10, 'visible' => 1],
            ['label' => 'Video', 'icon' => 'YouTube', 'url' => 'https://youtube.com/example', 'position' => 30, 'visible' => 0],
        ],
    ];

    public function test_footer_is_private_and_rejects_unsafe_links(): void
    {
        $this->get('/admin/footer')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->patch('/admin/footer', self::DATA)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/footer')->assertOk()->assertSee('Simpan footer')->assertDontSee('Pratinjau');
        $data = self::DATA;
        $data['socials'][0]['url'] = 'javascript:alert(1)';
        $data['socials'][1]['icon'] = 'svg';
        $this->patch('/admin/footer', $data)->assertSessionHasErrors(['socials.0.url', 'socials.1.icon']);
        $this->assertDatabaseCount('portfolio_profiles', 0);
    }

    public function test_footer_changes_are_independent_and_tracked(): void
    {
        Storage::fake('local')->put(CvController::PATH, '%PDF-1.4');
        $profile = PortfolioProfile::current();
        $profile->contact = ['city' => 'Bandung'];
        $profile->save();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->patch('/admin/footer', self::DATA)->assertSessionHasNoErrors()->assertRedirect('/admin/footer');
        $this->get('/admin/footer')->assertOk()->assertSee('Nama Footer');
        $this->assertSame($profile->name, $profile->fresh()->name);
        $this->assertSame($profile->contact, $profile->fresh()->contact);
        auth()->logout();
        $page = $this->get('/')->assertOk()->assertSee('Unduh CV')->assertSee('Bandung');
        $footer = (string) str($page->getContent())->after('<footer id="footer">')->before('</footer>');
        foreach (['Nama Footer', 'Deskripsi khusus', 'Hak cipta saya'] as $text) {
            $this->assertStringContainsString($text, $footer);
        }
        $this->assertStringNotContainsString('Unduh CV', $footer);
        $this->assertStringNotContainsString('youtube.com/example', $footer);
        $this->assertStringContainsString('instagram.com/example', $footer);
        $this->assertStringContainsString('github.com/example', $footer);
        $this->assertLessThan(strpos($footer, 'github.com/example'), strpos($footer, 'instagram.com/example'));
        $this->postJson('/portfolio/events', ['event' => 'social', 'target' => 'Instagram'])->assertNoContent();
        $this->postJson('/portfolio/events', ['event' => 'social', 'target' => 'Video'])->assertUnprocessable();
        $this->actingAs($admin)->patch('/admin/footer', ['name' => null, 'show_cv' => 1] + self::DATA)->assertSessionHasNoErrors();
        $this->assertSame($profile->name, $profile->fresh()->footerSettings()['name']);
        $this->get('/')->assertDontSee('Nama Footer');
    }
}
