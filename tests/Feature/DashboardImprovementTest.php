<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardImprovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_has_one_chat_badge_and_direct_contact_links(): void
    {
        $contact = ContactMessage::create([
            'name' => 'Demo',
            'email' => 'demo@example.com',
            'subject' => 'Pesan demo',
            'message' => 'Isi pesan',
        ]);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $response = $this->get('/admin/dashboard')->assertOk()
            ->assertSee('Lihat semua pesan')
            ->assertSee(route('admin.contact', $contact));

        $this->assertSame(1, substr_count($response->getContent(), 'id="unread"'));
        $inbox = $this->get('/admin/inbox')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a href="'.preg_quote(route('admin.inbox'), '/').'"\s+aria-current="page"/', $inbox);
        $this->assertDoesNotMatchRegularExpression('/<a href="'.preg_quote(route('admin.testimonials.index'), '/').'"\s+aria-current="page"/', $inbox);
    }

    public function test_dashboard_priorities_link_to_real_pending_work_and_recent_status(): void
    {
        $pending = ContactMessage::create([
            'name' => 'Pengirim',
            'email' => 'pengirim@example.test',
            'subject' => 'Perlu dibalas',
            'message' => 'Isi',
        ]);
        $waiting = Conversation::send(null, 'Pertanyaan baru', false);
        $waiting->messages()->update(['read_at' => now()]);
        $closed = Conversation::send(null, 'Sudah selesai', false);
        $closed->closed = true;
        $closed->save();
        $answered = Conversation::send(null, 'Sudah dijawab', false);
        Conversation::send($answered->id, 'Balasan', true);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/dashboard')->assertOk()
            ->assertViewHas('pendingContacts', 1)
            ->assertViewHas('pendingChats', 1)
            ->assertSee('Prioritas komunikasi')
            ->assertSee(route('admin.contacts', ['read' => 'unread']))
            ->assertSee(route('admin.contacts', ['reply' => 'unanswered']))
            ->assertSee(route('admin.inbox', ['read' => 'unread']))
            ->assertSee(route('admin.inbox', ['status' => 'waiting']))
            ->assertSee(route('admin.contact', $pending))
            ->assertSee('Belum dibaca · Belum dibalas');
        $this->getJson('/admin/unread')->assertJsonPath('waiting', 1)->assertJsonPath('unanswered', 1);
    }

    public function test_unread_summary_preserves_null_latest_when_empty(): void
    {
        $chat = Conversation::send(null, 'Halo', false);
        $message = $chat->messages()->firstOrFail();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->getJson('/admin/unread')->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('latest', $message->id);

        $chat->messages()->update(['read_at' => now()]);
        $this->getJson('/admin/unread')->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('latest', null);
    }
}
