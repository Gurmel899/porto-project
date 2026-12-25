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
