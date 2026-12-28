<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\User;
use App\Services\PortfolioReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_query_budget_and_values(): void
    {
        $this->travelTo(today()->addHours(10));
        $visitor = str_repeat('a', 64);
        foreach (['page', 'page', 'cv_view', 'cv_download', 'contact'] as $event) {
            DB::table('analytics_events')->insert([
                'visitor' => $visitor,
                'event' => $event,
                'created_at' => now(),
                'source' => $event === 'page' ? 'Langsung' : null,
                'device' => $event === 'page' ? 'Desktop' : null,
            ]);
        }
        DB::table('analytics_events')->insert([
            'visitor' => str_repeat('b', 64), 'event' => 'page',
            'created_at' => now()->subDay(), 'source' => 'Langsung', 'device' => 'Desktop',
        ]);
        ContactMessage::create(['name' => 'Demo', 'email' => 'demo@example.test', 'subject' => 'Demo', 'message' => 'Demo']);
        $read = ContactMessage::create(['name' => 'Read', 'email' => 'read@example.test', 'subject' => 'Read', 'message' => 'Read']);
        $read->forceFill(['read_at' => now()])->save();
        Conversation::send(null, 'Demo visitor message', false);
        User::factory()->create(['is_admin' => true]);

        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $result = app(PortfolioReport::class)->build(today(), today());
            $queries = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertSame(21, $queries);
        $this->assertEquals(['Sesi unik' => 1, 'Halaman dibuka' => 2, 'Pratinjau CV' => 1, 'Unduhan CV' => 1, 'Pesan formulir' => 2], $result['metrics']);
        $this->assertEquals(1, $result['previous']['Sesi unik']);
        $this->assertSame(1, $result['conversion']['converted']);
        $this->assertSame(1, $result['chatMetrics']['unread']);
        $this->assertSame(2, $result['stats']['Total pesan formulir']);
        $this->assertSame(1, $result['stats']['Pesan formulir belum dibaca']);
        $this->assertSame(1, $result['stats']['Total percakapan chat']);
        $this->assertSame(1, $result['stats']['Akun admin']);
    }

    public function test_empty_report_returns_zero_counts(): void
    {
        $result = app(PortfolioReport::class)->build(today(), today());
        $this->assertEquals(array_fill_keys(array_keys($result['metrics']), 0), $result['metrics']);
        $this->assertSame(0, $result['chatMetrics']['incoming']);
        $this->assertSame(0, $result['chatMetrics']['unread']);
        $this->assertSame(0, $result['stats']['Total pesan formulir']);
        $this->assertSame(0, $result['stats']['Percakapan chat aktif']);
    }
}
