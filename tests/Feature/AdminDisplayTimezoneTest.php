<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDisplayTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_contact_chat_and_monitoring_display_wib_without_changing_storage_timezone(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 07:12:00', 'UTC'));
        $admin = User::factory()->create(['is_admin' => true]);
        $contact = ContactMessage::create([
            'name' => 'Demo',
            'email' => 'dummy@example.test',
            'subject' => 'Timezone test',
            'message' => 'Contoh pesan pengujian',
        ]);
        $contact->replies()->create(['body' => 'Contoh balasan', 'user_id' => $admin->id, 'submission' => (string) Str::uuid()]);
        Conversation::send(null, 'Contoh chat', false);

        $this->actingAs($admin);
        $this->get('/admin/contacts')->assertOk()->assertSee('25/12/2026 14:12 WIB');
        $detail = $this->get(route('admin.contact', $contact))->assertOk();
        $this->assertSame(2, substr_count($detail->getContent(), '25/12/2026 14:12 WIB'));
        $this->get('/admin/inbox/visitors')->assertOk()->assertSee('25/12 14:12 WIB');
        $this->get('/admin/monitoring')->assertOk()->assertSee('25/12/2026 14:12:00 WIB');
        $this->get('/admin/dashboard?period=1')->assertOk()->assertSee('14:12 WIB')->assertSee('(UTC)');
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertDatabaseHas('contact_messages', ['id' => $contact->id, 'created_at' => '2026-12-25 07:12:00']);
    }
}
