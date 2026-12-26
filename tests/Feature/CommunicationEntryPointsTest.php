<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationEntryPointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_choose_chat_or_contact_form(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('class="cta" href="#projects">Lihat proyek', false)
            ->assertDontSee('hero-contact-link')
            ->assertSee('href="#chat" data-chat-open', false)
            ->assertSee('href="#message-form"', false)
            ->assertSee('Live Chat')
            ->assertSee('Kirim Pesan Langsung')
            ->assertSee('id="chat-toggle"', false)
            ->assertSee('id="message-form"', false)
            ->assertSee('data-message-open', false)
            ->assertSee('id="message-panel"', false)
            ->assertSee(route('contact.store'));
    }

    public function test_admin_sees_normal_live_chat_on_portfolio(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/')->assertOk()
            ->assertSee('href="#chat" data-chat-open', false)
            ->assertSee('id="chat"', false)
            ->assertSee('CHAT WEBSITE')
            ->assertSee('Tanya jawab singkat langsung melalui website.')
            ->assertSee('Pemilik situs')
            ->assertDontSee('MODE UJI ADMIN')
            ->assertDontSee('Mode Uji Admin')
            ->assertDontSee('Pesan uji')
            ->assertSee('href="#message-form"', false)
            ->assertSee('id="chat-toggle"', false)
            ->assertDontSee('href="'.route('admin.inbox').'"', false)
            ->assertDontSee('portfolio-events.js');
    }

    public function test_admin_preview_does_not_reuse_visitor_session(): void
    {
        $visitor = Conversation::send(null, 'Pesan pengunjung', false);
        $this->withSession(['chat_id' => $visitor->id])
            ->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/dashboard')->assertOk();

        $this->getJson('/chat')->assertOk()->assertJsonCount(0, 'messages');
        $this->postJson('/chat', ['body' => 'Pesan uji admin'])->assertOk()
            ->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Pesan uji admin');
        $previewId = session('chat_admin_preview_id');
        $this->assertNotSame($visitor->id, $previewId);
        $this->assertSame($visitor->id, session('chat_id'));
        $this->get('/admin/inbox')->assertOk()->assertSee('Pengunjung #'.$previewId);

        auth()->logout();
        $this->withSession(['chat_id' => $visitor->id])->getJson('/chat')->assertOk()
            ->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Pesan pengunjung');
    }
}
