<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunicationFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_visitor_chat_and_preserve_filter_in_refresh(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $wanted = Conversation::send(null, 'Kerja Laravel 100% sukses', false);
        $other = Conversation::send(null, 'Kerja Laravel 1000 sukses', false);
        for ($i = 0; $i < 21; $i++) {
            Conversation::send(null, 'Tidak terkait '.$i, false);
        }

        $response = $this->get(route('admin.inbox.visitors', ['q' => '100% SUKSES']));
        $response->assertOk()->assertSee('Kerja Laravel 100% sukses')->assertDontSee('Kerja Laravel 1000 sukses');
        $response->assertViewHas('chats', fn ($chats) => $chats->pluck('id')->all() === [$wanted->id]);
        $response->assertSee('q=100%25%20SUKSES', false);

        $this->get(route('admin.inbox.threads', ['view' => 'visitors', 'q' => '100% SUKSES']))
            ->assertOk()->assertHeader('X-Portfolio-Partial', 'inbox-threads')
            ->assertSee('Kerja Laravel 100% sukses')->assertDontSee('Kerja Laravel 1000 sukses');
        $this->get(route('admin.inbox', ['q' => 'Pengunjung #'.$other->id]))->assertOk()
            ->assertViewHas('chats', fn ($chats) => $chats->pluck('id')->all() === [$other->id]);

        $this->get(route('admin.inbox.visitors', ['status' => 'active', 'page' => 1]))
            ->assertOk()->assertViewHas('chats', fn ($chats) => str_contains($chats->nextPageUrl(), 'status=active'));
    }

    public function test_waiting_chat_status_is_independent_of_unread_and_counts_only_active(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $waiting = Conversation::send(null, 'Sudah dibaca, perlu balasan', false);
        $waiting->messages()->update(['read_at' => now()]);
        $answered = Conversation::send(null, 'Sudah dijawab', false);
        Conversation::send($answered->id, 'Baik', true);
        $closed = Conversation::send(null, 'Ditutup tanpa balasan', false);
        $closed->closed = true;
        $closed->save();

        $this->getJson('/admin/unread')->assertOk()->assertJsonPath('count', 2)->assertJsonPath('waiting', 1);
        $this->get(route('admin.inbox', ['status' => 'waiting', 'read' => 'read']))->assertOk()
            ->assertViewHas('chats', fn ($chats) => $chats->pluck('id')->all() === [$waiting->id]);
        $this->get(route('admin.inbox.visitors', ['status' => 'closed', 'read' => 'unread']))->assertOk()
            ->assertViewHas('chats', fn ($chats) => $chats->pluck('id')->all() === [$closed->id]);

        Conversation::send($waiting->id, 'Balasan baru', true);
        $this->getJson('/admin/unread')->assertJsonPath('waiting', 0);
        Conversation::send($answered->id, 'Pertanyaan lagi', false);
        $this->getJson('/admin/unread')->assertJsonPath('waiting', 1);
    }

    public function test_contacts_search_all_pages_and_combine_read_reply_filters(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $wanted = $this->createContact('TargetABC', 'Bekerja 100%');
        $wanted->read_at = now();
        $wanted->save();

        $sent = $this->createContact('TargetABC2', 'Bekerja 1000');
        $reply = $sent->replies()->create(['body' => 'Jawab', 'user_id' => $admin->id, 'submission' => Str::uuid()->toString()]);
        $reply->status = 'sent';
        $reply->save();

        for ($i = 0; $i < 16; $i++) {
            $this->createContact('Visitor '.$i, 'Tidak terkait');
        }

        $this->get(route('admin.contacts', ['q' => '100%', 'read' => 'read', 'reply' => 'unanswered']))->assertOk()
            ->assertSee('Bekerja 100%')->assertDontSee('Bekerja 1000')
            ->assertViewHas('contacts', fn ($contacts) => $contacts->pluck('id')->all() === [$wanted->id]);
        $this->get(route('admin.contacts', ['q' => 'TARGETABC', 'reply' => 'replied']))->assertOk()
            ->assertViewHas('contacts', fn ($contacts) => $contacts->pluck('id')->all() === [$sent->id]);
        $this->get(route('admin.contacts', ['reply' => 'unanswered']))->assertOk()
            ->assertViewHas('contacts', fn ($contacts) => str_contains($contacts->nextPageUrl(), 'reply=unanswered'));
    }

    public function test_inbox_previews_are_bounded_and_unread_and_waiting_markers_are_distinct(): void
    {
        $chat = Conversation::send(null, 'Awal pesan '.str_repeat('a', 220).' bagian akhir privat', false);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.inbox', $chat))->assertOk()
            ->assertSee('Awal pesan')
            ->assertDontSee('bagian akhir privat')
            ->assertSee('class="thread-unread"', false)
            ->assertSee('class="thread-waiting"', false);
        $this->get(route('admin.inbox.threads', ['selected' => $chat->id]))->assertOk()
            ->assertSee('Awal pesan')
            ->assertDontSee('bagian akhir privat');
    }

    public function test_contact_list_previews_long_message_and_detail_retains_full_text(): void
    {
        $contact = ContactMessage::create([
            'name' => 'Pengirim',
            'email' => 'pengirim@example.test',
            'subject' => 'Dokumen lanjutan',
            'message' => 'Awal pesan '.str_repeat('x', 400).' Akhir pesan lengkap',
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.contacts'))->assertOk()
            ->assertSee('Awal pesan')
            ->assertDontSee('Akhir pesan lengkap')
            ->assertSee(route('admin.contact', $contact));
        $this->get(route('admin.contact', $contact))->assertOk()
            ->assertSee('Akhir pesan lengkap');
    }

    public function test_filters_are_admin_only_and_validation_rejects_malformed_values(): void
    {
        $this->get('/admin/contacts?q=hello')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/inbox/threads?q=hello')->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->getJson('/admin/inbox/threads?q%5B%5D=hello')->assertUnprocessable();
        $this->getJson('/admin/contacts?reply=invalid')->assertUnprocessable();
        $this->getJson('/admin/inbox?status=invalid')->assertUnprocessable();
    }

    private function createContact(string $name, string $subject): ContactMessage
    {
        return ContactMessage::create(['name' => $name, 'subject' => $subject, 'email' => Str::random(12).'@example.test', 'message' => 'Pesan contoh']);
    }
}
