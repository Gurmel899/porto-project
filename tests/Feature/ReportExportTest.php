<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\ContactMessage;
use App\Models\Conversation;
use App\Models\User;
use App\Services\PortfolioReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $visitor, string $event, ?string $target = null): void
    {
        DB::table('analytics_events')->insert([
            'visitor' => str_pad($visitor, 64, '0'),
            'created_at' => now(),
            'event' => $event,
            'target' => $target,
            'source' => $event === 'page' ? 'Langsung' : null,
            'device' => $event === 'page' ? 'Desktop' : null,
        ]);
    }

    public function test_only_successful_tracked_contact_submission_counts_as_session_conversion(): void
    {
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->postJson('/portfolio/events', ['event' => 'page'])->assertNoContent();
        $contact = [
            'name' => 'Demo Person',
            'email' => 'private@example.test',
            'subject' => 'Confidential subject',
            'message' => 'This is a fictional contact detail.',
        ];
        $this->post('/contact', $contact)->assertSessionHas('contact_success');
        $this->post('/contact', $contact)->assertSessionHas('contact_success');
        $this->postJson('/contact', $contact, ['DNT' => '1'])->assertRedirect();
        $this->event('visitor-two', 'page');

        $report = app(PortfolioReport::class)->build(today(), today());
        $this->assertSame(2, $report['conversion']['sessions']);
        $this->assertSame(1, $report['conversion']['converted']);
        $this->assertEquals(50, $report['conversion']['rate']);
        $this->assertDatabaseCount('contact_messages', 3);
        $this->assertSame(2, DB::table('analytics_events')->where('event', 'contact')->count());
    }

    public function test_conversion_respects_event_order_with_equal_timestamps(): void
    {
        $this->freezeTime();
        $this->event('contact-first', 'contact');
        $this->event('contact-first', 'page');
        $this->event('page-first', 'page');
        $this->event('page-first', 'contact');

        $report = app(PortfolioReport::class)->build(today(), today());
        $this->assertSame(2, $report['conversion']['sessions']);
        $this->assertSame(1, $report['conversion']['converted']);
        $this->assertEquals(50, $report['conversion']['rate']);
    }

    public function test_chat_report_distinguishes_period_and_current_total_and_measures_first_reply(): void
    {
        $this->travelTo(today()->addHours(9));
        $first = Conversation::send(null, 'Demo first message', false);
        $this->travel(10)->minutes();
        Conversation::send($first->id, 'Demo reply', true);
        $this->travel(15)->minutes();
        Conversation::send($first->id, 'Another reply', true);
        Conversation::send(null, 'Unanswered test', false);
        $first->messages()->where('from_admin', false)->update(['read_at' => now()]);

        $past = Conversation::send(null, 'Old incoming', false);
        ChatMessage::where('conversation_id', $past->id)->update(['created_at' => today()->subDay()->addHours(10)]);
        $this->travel(5)->minutes();
        Conversation::send($past->id, 'Late reply', true);

        $response = $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get('/admin/dashboard?period=1')->assertOk()
            ->assertSee('Konversi kunjungan ke formulir')
            ->assertSee('Rata-rata respons pertama')
            ->assertSee('Ringkasan keseluruhan')
            ->assertSee('Unduh CSV')
            ->assertSee('Unduh PDF');
        $response->assertViewHas('chatMetrics', fn (array $metrics) => $metrics === [
            'conversations' => 2,
            'incoming' => 2,
            'unread' => 1,
            'answered' => 1,
            'averageSeconds' => 600,
        ]);
        $response->assertViewHas('stats', fn (array $stats) => $stats['Total percakapan chat'] === 3 && $stats['Pesan chat belum dibaca'] === 2);
    }

    public function test_aggregate_exports_are_private_safe_and_valid(): void
    {
        foreach (['csv', 'pdf'] as $type) {
            $this->get('/admin/reports/'.$type)->assertRedirect('/admin/login');
            $this->actingAs(User::factory()->create())->get('/admin/reports/'.$type)->assertForbidden();
            auth()->logout();
        }

        ContactMessage::create(['name' => 'Private Name', 'email' => 'private@example.test', 'subject' => 'Private subject', 'message' => 'Private message']);
        $this->event('visitor-one', 'page');
        $this->event('visitor-one', 'social', '=HYPERLINK("unsafe")');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $today = today()->toDateString();

        $csv = $this->get('/admin/reports/csv?period=1')->assertOk()
            ->assertDownload("laporan-portofolio-{$today}_{$today}.csv")
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('no-store', (string) $csv->headers->get('Cache-Control'));
        $csvData = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvData);
        $this->assertStringContainsString("'=HYPERLINK", $csvData);
        $this->assertStringNotContainsString('private@example.test', $csvData);
        $this->assertStringNotContainsString('Private subject', $csvData);

        $pdf = $this->get('/admin/reports/pdf?period=1')->assertOk()
            ->assertDownload("laporan-portofolio-{$today}_{$today}.pdf")
            ->assertHeader('Content-Type', 'application/pdf');
        $content = $pdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringEndsWith("%%EOF\n", $content);
        $this->assertStringContainsString('Laporan Analitik Portofolio', $content);
        $this->assertStringNotContainsString('private@example.test', $content);
        $this->assertStringNotContainsString('Private subject', $content);
        $this->assertMatchesRegularExpression('/startxref\n\d+\n%%EOF/', $content);
        preg_match('/startxref\n(\d+)\n%%EOF/', $content, $offset);
        $this->assertSame('xref', substr($content, (int) $offset[1], 4));
        preg_match('/xref\n0 (\d+)\n(.*?)trailer/s', $content, $xref);
        $entries = explode("\n", trim($xref[2]));
        $this->assertCount((int) $xref[1], $entries);
        foreach (array_slice($entries, 1) as $index => $entry) {
            $position = (int) substr($entry, 0, 10);
            $object = ($index + 1).' 0 obj';
            $this->assertSame($object, substr($content, $position, strlen($object)));
        }

        $this->getJson('/admin/reports/csv?period=custom')->assertUnprocessable();
        $this->getJson('/admin/reports/pdf?period=custom')->assertUnprocessable();
    }
}
