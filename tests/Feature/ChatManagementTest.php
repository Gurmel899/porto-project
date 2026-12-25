<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_refresh_is_private_and_updates_threads(): void
    {
        $this->get('/admin/inbox/threads')->assertRedirect('/admin/login');
        $this->postJson('/chat', ['body' => 'Pesan pengunjung'])->assertOk();

        $chat = Conversation::firstOrFail();
        $this->actingAs(User::factory()->create())->get('/admin/inbox/threads')->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/inbox')->assertOk()->assertSee('chat.css')->assertSee('inbox-threads');
        $this->get('/admin/inbox/threads?selected='.$chat->id)->assertOk()
            ->assertHeader('X-Portfolio-Partial', 'inbox-threads')
            ->assertSee('Pengunjung #'.$chat->id)
            ->assertSee('1 belum dibaca')
            ->assertSee('aria-current="page"', false);
        $this->get('/admin/inbox/'.$chat->id)->assertOk()->assertSee('Konfirmasi hapus');
    }

    public function test_delete_requires_admin_and_explicit_confirmation(): void
    {
        $chat = Conversation::send(null, 'Pesan pertama', false);
        Conversation::send($chat->id, 'Balasan', true);
        $other = Conversation::send(null, 'Percakapan lain', false);
        $url = route('admin.inbox.destroy', $chat);

        $this->delete($url, ['confirm_delete' => 1])->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->delete($url, ['confirm_delete' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->delete($url)->assertSessionHasErrors('confirm_delete');
        $this->assertDatabaseCount('chat_messages', 3);

        $this->delete($url, ['confirm_delete' => 1])->assertRedirect('/admin/inbox');
        $this->assertDatabaseMissing('conversations', ['id' => $chat->id]);
        $this->assertDatabaseMissing('chat_messages', ['conversation_id' => $chat->id]);
        $this->assertDatabaseHas('conversations', ['id' => $other->id]);

        $this->getJson('/admin/chat/'.$chat->id)->assertNotFound();
        auth()->logout();
        $this->withSession(['chat_id' => $chat->id])->postJson('/chat', ['body' => 'Percakapan baru'])->assertOk()
            ->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Percakapan baru');
        $this->assertDatabaseCount('conversations', 2);
    }
}
