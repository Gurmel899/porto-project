<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\PortfolioProfile;
use App\Models\User;
use App\Services\AnalyticsRecorder;
use App\Services\ReportRows;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use Tests\TestCase;

class InputSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_rejects_control_characters_and_escapes_untrusted_text(): void
    {
        $valid = ['name' => 'Visitor', 'email' => 'visitor@example.test', 'subject' => 'Test', 'message' => 'Hello world'];
        $this->postJson('/contact', array_replace($valid, ['name' => "Visit\0or", 'subject' => "Test\r\nFoo", 'message' => "Hello\0 world"]))->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'subject', 'message']);
        $this->assertDatabaseCount('contact_messages', 0);

        $markup = '<script>alert(1)</script>';
        $this->post('/contact', array_replace($valid, ['subject' => $markup, 'message' => "First line\n".$markup, 'read_at' => now()]))->assertSessionHas('contact_success');
        $contact = ContactMessage::firstOrFail();
        $this->assertNull($contact->read_at);
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.contact', $contact))
            ->assertOk()->assertSee($markup)->assertDontSee($markup, false);
    }

    public function test_failed_contact_insert_logs_only_safe_exception_metadata(): void
    {
        ContactMessage::creating(fn () => throw new QueryException('sqlite', 'insert into contact_messages', ['private fixture'], new \PDOException('sensitive fixture')));
        Log::shouldReceive('error')->once()->with('Penyimpanan pesan kontak gagal.', ['exception_type' => QueryException::class]);
        $this->post('/contact', ['name' => 'Visitor', 'email' => 'visitor@example.test', 'subject' => 'Test', 'message' => 'Hello world'])
            ->assertRedirect(route('portfolio.index').'#contact')->assertSessionHas('contact_error');
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_failed_transport_and_invalid_mail_addresses_are_logged_without_payloads(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1025, 'mail.mailers.smtp.url' => null]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $contact = ContactMessage::create(['name' => 'Test', 'email' => 'visitor@example.test', 'subject' => 'Example', 'message' => 'Hello world']);
        $url = route('admin.contact', $contact);
        foreach ([new TransportException('Sensitive fixture message'), new RfcComplianceException('Private fixture address')] as $exception) {
            Mail::shouldReceive('raw')->once()->andThrow($exception);
            Log::shouldReceive('error')->once()->with('Pengiriman balasan email gagal.', ['exception_type' => $exception::class]);
            $this->post($url, ['body' => 'Test reply', 'submission' => (string) Str::uuid()])->assertSessionHasErrors('body');
        }

        $this->assertSame(2, DB::table('contact_replies')->where('status', 'failed')->count());
        $this->post($url, ['body' => "Invalid\0reply", 'submission' => (string) Str::uuid()])->assertSessionHasErrors('body');
        $this->assertDatabaseCount('contact_replies', 2);
    }

    public function test_canonical_and_social_metadata_use_configured_site_not_request_host(): void
    {
        config(['app.url' => 'https://portfolio.example.test']);
        $profile = PortfolioProfile::current();
        $profile->seo = ['cover' => 'seo/cover-demo.png'];
        $profile->save();

        $this->get('/')->assertOk()
            ->assertSee('rel="canonical" href="https://portfolio.example.test/"', false)
            ->assertSee('property="og:url" content="https://portfolio.example.test/"', false)
            ->assertSee('property="og:image" content="https://portfolio.example.test/website/cover?v=cover-demo"', false)
            ->assertSee('name="twitter:image" content="https://portfolio.example.test/website/cover?v=cover-demo"', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>https://portfolio.example.test/</loc>', false);
    }

    public function test_mailto_encodes_uri_delimiters_in_valid_local_part(): void
    {
        $profile = PortfolioProfile::current();
        $profile->contact = ['email' => 'visitor?tag+news@example.test'];
        $profile->save();
        $this->get('/')->assertOk()->assertSee('mailto:visitor%3Ftag%2Bnews@example.test', false)
            ->assertDontSee('mailto:visitor?tag+news@example.test', false);
    }

    public function test_gpc_excludes_event_and_cv_monitoring_caps_optional_writes(): void
    {
        $this->postJson('/portfolio/events', ['event' => 'page'], ['Sec-GPC' => '1'])->assertNoContent();
        $this->assertDatabaseCount('analytics_events', 0);
        $request = Request::create('/cv', 'GET');
        $request->setLaravelSession(app('session')->driver());
        $recorder = app(AnalyticsRecorder::class);
        for ($i = 0; $i < 35; $i++) {
            $recorder->record($request, 'cv_view');
        }
        $this->assertSame(30, DB::table('analytics_events')->where('event', 'cv_view')->count());
        $this->travel(61)->seconds();
        $recorder->record($request, 'cv_download');
        $this->assertDatabaseHas('analytics_events', ['event' => 'cv_download']);
    }

    public function test_csv_cells_guard_full_width_and_whitespace_prefixed_formula_markers(): void
    {
        $rows = app(ReportRows::class);
        foreach (['＝1+1', '＋1', '＠SUM(1)', '－1', '  =1+1', "\ttext", '-1'] as $value) {
            $this->assertSame("'".$value, $rows->csvCell($value));
        }
        $this->assertSame(-1, $rows->csvCell(-1));
        $this->assertSame('Normal', $rows->csvCell('Normal'));
    }
}
