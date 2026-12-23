<?php

namespace Tests\Feature;

use App\Http\Controllers\CvController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContactTest extends TestCase
{
    private const URL = '/admin/public-contact';

    use RefreshDatabase;

    public function test_editor_requires_admin_and_valid_contacts(): void
    {
        $this->get(self::URL)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->patch(self::URL)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(self::URL)->assertOk()->assertSee('Simpan kontak publik');
        $this->patch(self::URL, [
            'email' => 'bad', 'linkedin' => 'https://linkedin.com.evil.org/in/user',
            'github' => 'javascript:alert(1)', 'phone' => 'test',
        ])->assertSessionHasErrors(['heading', 'intro', 'email', 'linkedin', 'github', 'phone']);
    }

    public function test_public_contacts_can_be_set_and_cleared_without_affecting_cv(): void
    {
        Storage::fake('local')->put(CvController::PATH, '%PDF-1.4');
        $admin = User::factory()->create(['is_admin' => true]);
        $copy = ['heading' => 'Diskusi proyek', 'intro' => 'Ceritakan kebutuhan Anda.'];
        $this->actingAs($admin)->patch(self::URL, $copy + [
            'email' => 'public@example.org', 'city' => 'Bandung', 'phone' => '+62 812-3456-7890',
            'linkedin' => 'https://www.linkedin.com/in/sample', 'github' => 'https://github.com/sample',
        ])->assertSessionHasNoErrors()->assertRedirect(self::URL);
        auth()->logout();
        $response = $this->get('/')->assertOk()->assertSee('Unduh CV')->assertSee('chat-toggle')->assertDontSee($admin->email);
        $section = str($response->getContent())->after('<section id="contact">')->before('</section>');
        foreach (['Diskusi proyek', 'Ceritakan kebutuhan Anda.', 'mailto:public@example.org', 'Bandung', 'tel:+6281234567890', 'linkedin.com/in/sample', 'github.com/sample', 'copy-email'] as $text) {
            $this->assertStringContainsString($text, (string) $section);
        }
        $this->assertStringNotContainsString('Unduh CV', (string) $section);
        $this->assertStringNotContainsString('contact-chat', (string) $section);
        $this->postJson('/portfolio/events', ['event' => 'social', 'target' => 'LinkedIn'])->assertNoContent();
        $this->actingAs($admin)->patch(self::URL, $copy + ['phone' => '', 'email' => ''])->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('public@example.org')->assertDontSee('github.com/sample')->assertDontSee('tel:+628')->assertSee('Unduh CV');
    }
}
