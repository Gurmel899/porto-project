<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use App\Services\ContactResponder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmtpConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_gmail_without_app_password_remains_disabled(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => 'demo@example.com',
            'mail.mailers.smtp.password' => null,
        ]);
        $this->assertFalse(app(ContactResponder::class)->enabled());
        $contact = ContactMessage::create(['name' => 'Demo', 'email' => 'visitor@example.org', 'subject' => 'Test', 'message' => 'Hello']);
        Mail::shouldReceive('raw')->never();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.contact', $contact))->assertOk()->assertSee('SMTP belum aktif');
        $this->post(route('admin.contact.reply', $contact), ['body' => 'Balasan', 'submission' => (string) Str::uuid()])
            ->assertSessionHasErrors('body');
        $this->assertDatabaseCount('contact_replies', 0);
    }

    public function test_gmail_configuration_is_not_reported_as_successful_delivery(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => 'demo@example.com',
            'mail.mailers.smtp.password' => 'test-fixture-not-a-real-secret',
        ]);

        $this->assertTrue(app(ContactResponder::class)->enabled());
        $contact = ContactMessage::create(['name' => 'Demo', 'email' => 'visitor@example.org', 'subject' => 'Test', 'message' => 'Hello']);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.contact', $contact))->assertOk()->assertSee('SMTP dikonfigurasi')->assertDontSee('test-fixture-not-a-real-secret');
    }
}
