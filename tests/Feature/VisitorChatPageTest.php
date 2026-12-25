<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorChatPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_standalone_visitor_blade_has_open_chat_without_redirect(): void
    {
        $this->get('/live-chat')->assertOk()
            ->assertViewIs('chat.visitor')
            ->assertSee('Live Chat Pengunjung')
            ->assertSee('id="live-chat" data-chat-role="visitor"', false)
            ->assertDontSee('id="chat-toggle"', false)
            ->assertDontSee('id="message-panel"', false)
            ->assertSee(route('chat'));
    }

    public function test_admin_inbox_links_to_private_visitor_list(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/admin/inbox')->assertOk()
            ->assertSee('href="'.route('admin.inbox.visitors').'" target="_blank"', false);

        $this->get('/live-chat')->assertOk()
            ->assertSee('Pemilik situs')
            ->assertDontSee('Mode uji admin')
            ->assertDontSee('Mode Uji Admin')
            ->assertSee('data-chat-role="visitor"', false);
    }

    public function test_visitor_list_requires_admin_and_shows_incoming_messages(): void
    {
        $chat = Conversation::send(null, 'Pesan rahasia pengunjung', false);
        Conversation::send($chat->id, 'Balasan admin', true);
        $url = route('admin.inbox.visitors');

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get($url)->assertOk()
            ->assertViewIs('admin.inbox-visitors')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Daftar Chat Pengunjung')
            ->assertSee('Pesan rahasia pengunjung')
            ->assertDontSee('Balasan admin')
            ->assertSee('1 belum dibaca')
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('href="'.route('admin.inbox', $chat).'"', false);

        Conversation::send(null, 'Pesan berikutnya', false);
        $this->get(route('admin.inbox.threads', ['view' => 'visitors', 'page' => 1]))->assertOk()
            ->assertHeader('X-Portfolio-Partial', 'inbox-threads')
            ->assertSee('Pesan berikutnya');

        auth()->logout();
        $this->get('/live-chat')->assertOk()->assertDontSee('Pesan rahasia pengunjung');
    }

    public function test_contact_panel_is_initially_hidden_and_reopened_after_submission(): void
    {
        $this->get('/')->assertOk()->assertSee('id="message-panel" class="contact-panel"  hidden', false);
        $this->withSession(['contact_success' => 'Pesan tersimpan'])
            ->get('/')->assertOk()
            ->assertSee('Pesan tersimpan')
            ->assertDontSee('id="message-panel" class="contact-panel"  hidden', false);
    }
}
