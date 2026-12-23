<?php

namespace Tests\Feature;

use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelineTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'title' => 'Pengembang aplikasi',
        'organization' => 'Studio Contoh',
        'started_at' => '2023-09',
        'position' => 10,
        'published' => 1,
    ];

    public function test_access_and_period_validation(): void
    {
        $this->get('/admin/timeline/work')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post('/admin/timeline/education', self::DATA)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/timeline/invalid')->assertNotFound();
        $this->post('/admin/timeline/work', ['ended_at' => '2020-01'] + self::DATA)->assertSessionHasErrors('ended_at');
        $this->post('/admin/timeline/education', ['started_at' => '2024-15'] + self::DATA)->assertSessionHasErrors('started_at');
        $this->assertDatabaseCount('timeline_entries', 0);
    }

    public function test_admin_can_manage_both_timelines_without_cross_editing(): void
    {
        $this->get('/')->assertDontSee('id="timeline"', false);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['work', 'education'] as $kind) {
            $base = '/admin/timeline/'.$kind;
            $other = $kind === 'work' ? 'education' : 'work';
            $this->get($base)->assertOk()->assertSee('Tambah');
            $this->get($base.'/create')->assertOk()->assertSee('Bulan mulai');
            $this->post($base, ['published' => 0, 'kind' => $other] + self::DATA)->assertSessionHasNoErrors()->assertRedirect($base);
            $entry = TimelineEntry::where('kind', $kind)->firstOrFail();
            $url = $base.'/'.$entry->id;
            $this->get($url.'/edit')->assertOk()->assertSee('2023-09');
            $this->patch('/admin/timeline/'.$other.'/'.$entry->id, self::DATA)->assertNotFound();
            $this->get('/')->assertDontSee('Studio Contoh');
            $this->patch($url, self::DATA)->assertSessionHasNoErrors()->assertRedirect($base);
            $this->get('/')->assertSee('Studio Contoh')->assertSee('Sekarang')->assertSee('href="#timeline"', false);
            $this->patch($url.'/archive')->assertRedirect($base);
            $this->get('/')->assertDontSee('Studio Contoh');
            $this->patch($url.'/restore')->assertRedirect($base);
            $this->assertFalse($entry->fresh()->archived);
            $this->assertFalse($entry->fresh()->published);
        }
    }

    public function test_public_order_and_html_escaping(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/admin/timeline/work', self::DATA);
        $this->post('/admin/timeline/work', ['title' => 'Urutan utama', 'position' => 1, 'ended_at' => '2024-01', 'description' => '<script>bad()</script>'] + self::DATA);
        $this->post('/admin/timeline/education', ['title' => 'Informatika'] + self::DATA);
        auth()->logout();
        $this->get('/')->assertOk()->assertSeeInOrder(['Urutan utama', 'Pengembang aplikasi', 'Informatika'])
            ->assertSee('datetime="2024-01"', false)->assertSee('<script>bad()</script>')->assertDontSee('<script>bad()</script>', false);
    }
}
