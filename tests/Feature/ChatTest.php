<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_chat_round_trip(): void
    {
        $this->get('/')->assertOk()->assertSee('chat-toggle');
        $this->postJson('/chat', ['body' => 'Halo', 'from_admin' => true])->assertOk()->assertJsonPath('messages.0.from_admin', false);
        $chat = Conversation::firstOrFail();
        $this->flushSession();
        $this->getJson('/chat?chat_id='.$chat->id)->assertJsonCount(0, 'messages');
        $this->postJson('/chat', ['body' => 'Lain', 'conversation_id' => $chat->id])->assertJsonCount(1, 'messages');
        $this->get('/admin/inbox')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->postJson('/admin/chat/'.$chat->id, ['body' => 'No'])->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/inbox')->assertOk()->assertSee('belum dibaca');
        $this->get('/admin/contacts')->assertOk();
        $this->get('/admin/inbox/'.$chat->id)->assertOk()->assertSee('Selesaikan');
        $url = '/admin/chat/'.$chat->id;
        $this->getJson('/admin/unread')->assertJsonPath('count', 2);
        $this->postJson($url.'/read/'.$chat->messages()->first()->id)->assertOk();
        $this->getJson('/admin/unread')->assertJsonPath('count', 1);
        $this->postJson($url, ['body' => 'Balasan'])->assertOk()->assertJsonPath('messages.1.from_admin', true);
        $this->post('/admin/inbox/'.$chat->id.'/close')->assertRedirect();
        auth()->logout();
        $this->withSession(['chat_id' => $chat->id])->getJson('/chat')->assertJsonPath('messages.1.body', 'Balasan')->assertJsonPath('closed', true);
        $this->postJson('/chat', ['body' => 'Lanjut'])->assertJsonPath('closed', false);
    }

    public function test_receipts_are_scoped_to_recipient_and_session(): void
    {
        $chat = Conversation::send(null, 'Halo', false);
        Conversation::send($chat->id, 'Hai', true);
        $first = $chat->messages()->oldest('id')->first();
        $last = $chat->messages()->latest('id')->first();
        $url = '/chat/read/'.$last->id;
        $this->postJson($url)->assertNotFound();
        $other = Conversation::send(null, 'Lain', false);
        $this->withSession(['chat_id' => $other->id])->postJson($url)->assertNotFound();
        $this->withSession(['chat_id' => $chat->id])->postJson('/chat/read/'.$first->id)->assertNotFound();
        $this->postJson($url)->assertOk();
        $this->assertNull($first->fresh()->read_at);
        $this->assertNotNull($last->fresh()->read_at);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->postJson('/admin/chat/'.$chat->id.'/read/'.$first->id)->assertOk();
        auth()->logout();
        $this->assertNotNull($this->withSession(['chat_id' => $chat->id])->getJson('/chat')->json('messages.0.read_at'));
    }

    public function test_invalid_messages_do_not_create_threads(): void
    {
        foreach (['  ', str_repeat('a', 1501)] as $body) {
            $this->postJson('/chat', compact('body'))->assertUnprocessable();
        }
        $this->assertDatabaseCount('conversations', 0);
    }
}
