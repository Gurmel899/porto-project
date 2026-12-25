<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ContactReplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_reply_access_validation_and_disabled_mailer(): void
    {
        $url = $this->contact();
        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($url)->assertOk()->assertSee('SMTP belum aktif');
        $this->post($url, [])->assertSessionHasErrors(['body', 'submission']);
        $this->post($url, ['body' => 'Balasan', 'submission' => Str::uuid()->toString()])->assertSessionHasErrors('body');
        $this->assertDatabaseCount('contact_replies', 0);
        $this->get('/admin/profile')->assertOk()->assertSee('/#chat');
    }

    public function test_reply_is_sent_once_to_original_sender_and_updates_status(): void
    {
        $url = $this->contact();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1025, 'mail.mailers.smtp.url' => null]);
        $this->getJson('/admin/unread')->assertJsonPath('unanswered', 1);
        Mail::shouldReceive('raw')->once()->andReturnUsing(function ($text, $callback) {
            $email = new Email;
            $callback(new Message($email));
            $this->assertSame('visitor@example.org', $email->getTo()[0]->getAddress());
            $this->assertSame('Balasan', $text);

            return true;
        });
        $data = ['body' => 'Balasan', 'email' => 'ignored@example.org', 'submission' => (string) Str::uuid()];
        $this->post($url, $data)->assertSessionHas('success');
        $this->post($url, $data)->assertSessionHasErrors('body');
        $this->assertDatabaseCount('contact_replies', 1);
        $this->get($url)->assertSee('Diterima server SMTP');
        $this->get('/admin/contacts')->assertSee('Sudah dibalas');
        $this->getJson('/admin/unread')->assertJsonPath('unanswered', 0);
    }

    public function test_failed_send_stays_unanswered(): void
    {
        $url = $this->contact();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1025, 'mail.mailers.smtp.url' => null]);
        Mail::shouldReceive('raw')->once()->andThrow(new TransportException('Test'));
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post($url, ['body' => 'Pesan', 'submission' => (string) Str::uuid()])->assertSessionHasErrors('body');
        $this->assertDatabaseHas('contact_replies', ['status' => 'failed']);
        $this->get('/admin/contacts')->assertSee('Belum dibalas');
    }

    public function test_read_status_is_independent_of_replies(): void
    {
        $url = $this->contact().'/read';
        $this->actingAs(User::factory()->create())->postJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/contacts')->assertSee('Belum dibaca');
        $this->getJson('/admin/unread')->assertJsonPath('unread_contacts', 1);
        $this->postJson($url)->assertOk();
        $first = ContactMessage::first()->read_at;
        $this->travel(1)->minute();
        $this->postJson($url)->assertOk();
        $this->assertSame($first, ContactMessage::first()->read_at);
        $this->getJson('/admin/unread')->assertJsonPath('unread_contacts', 0)->assertJsonPath('unanswered', 1);
        $this->get('/admin/contacts')->assertSee('Sudah dibaca')->assertSee('Belum dibalas');
    }

    private function contact(): string
    {
        return route('admin.contact', ContactMessage::create(['name' => 'Visitor', 'subject' => 'Test', 'email' => 'visitor@example.org', 'message' => 'Hello world']));
    }
}
