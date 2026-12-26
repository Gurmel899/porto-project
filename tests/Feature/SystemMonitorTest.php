<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MonitorProbes;
use App\Services\SystemMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Tests\TestCase;

class SystemMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitoring_is_private_and_does_not_send_email(): void
    {
        $this->get(route('admin.monitoring'))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get(route('admin.monitoring'))->assertForbidden();

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.username' => 'hidden@example.test',
            'mail.mailers.smtp.password' => 'fixture-secret-not-real',
            'queue.default' => 'database',
            'cache.default' => 'database',
        ]);
        Mail::shouldReceive('raw')->never();

        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.monitoring'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Terhubung')
            ->assertSee('Dikonfigurasi')
            ->assertSee('pengiriman email belum diverifikasi')
            ->assertSee('Cache database tersedia')
            ->assertSee('Antrean database tersedia')
            ->assertSee('Ringkasan log aplikasi')
            ->assertDontSee('fixture-secret-not-real')
            ->assertDontSee('hidden@example.test');
    }

    public function test_incomplete_smtp_configuration_is_not_reported_as_ready(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.gmail.com', 'mail.mailers.smtp.username' => 'hidden@example.test', 'mail.mailers.smtp.password' => null]);

        $snapshot = app(SystemMonitor::class)->snapshot();

        $this->assertSame('Belum dikonfigurasi', $snapshot['checks']['SMTP']['status']);
        $this->assertSame('warning', $snapshot['checks']['SMTP']['severity']);
    }

    public function test_probe_actions_are_admin_only_and_partial_is_marked(): void
    {
        $this->post(route('admin.monitoring.smtp'))->assertRedirect('/admin/login');
        $this->post(route('admin.monitoring.queue'))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->post(route('admin.monitoring.smtp'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.monitoring', ['partial' => 1]))
            ->assertOk()->assertHeader('X-Portfolio-Monitor', 'snapshot')->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-monitor-snapshot', false)->assertDontSee('id="sidebar"', false);
    }

    public function test_smtp_connection_probe_does_not_send_mail_and_expires(): void
    {
        $this->freezeTime();
        config([
            'cache.default' => 'array',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.port' => 465,
            'mail.mailers.smtp.username' => 'fixture@example.test',
            'mail.mailers.smtp.password' => 'fixture-password-not-real',
        ]);
        $stream = new SocketStream;
        $transport = \Mockery::mock(SmtpTransport::class);
        $transport->shouldReceive('getStream')->twice()->andReturn($stream);
        $transport->shouldReceive('start')->once();
        $transport->shouldReceive('stop')->once();
        $mailer = \Mockery::mock(Mailer::class);
        $mailer->shouldReceive('getSymfonyTransport')->once()->andReturn($transport);
        Mail::shouldReceive('mailer')->once()->andReturn($mailer);
        Mail::shouldReceive('raw')->never();

        $this->actingAs(User::factory()->create(['is_admin' => true]))->post(route('admin.monitoring.smtp'))->assertRedirect(route('admin.monitoring'));
        $result = app(SystemMonitor::class)->snapshot()['checks']['SMTP'];
        $this->assertSame('ok', $result['severity']);
        $this->assertSame(5.0, $stream->getTimeout());
        $this->assertStringNotContainsString('fixture-password-not-real', json_encode($result));
        $this->travel(16)->minutes();
        $this->assertSame('neutral', app(SystemMonitor::class)->snapshot()['checks']['SMTP']['severity']);
    }

    public function test_queue_probe_is_processed_and_does_not_claim_permanent_worker_uptime(): void
    {
        $this->freezeTime();
        config(['queue.default' => 'database', 'cache.default' => 'database']);
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post(route('admin.monitoring.queue'))->assertRedirect(route('admin.monitoring'));
        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame('Menunggu worker', app(SystemMonitor::class)->snapshot()['checks']['Worker antrean']['status']);
        $this->assertFalse(app(MonitorProbes::class)->requestQueue());
        $this->assertDatabaseCount('jobs', 1);
        $this->travel(61)->seconds();
        $this->assertSame('Job uji tertunda', app(SystemMonitor::class)->snapshot()['checks']['Worker antrean']['status']);

        $job = Queue::connection()->pop(MonitorProbes::QUEUE);
        $this->assertNotNull($job);
        $job->fire();
        $this->assertDatabaseCount('jobs', 0);
        $worker = app(SystemMonitor::class)->snapshot()['checks']['Worker antrean'];
        $this->assertSame('Job uji berhasil', $worker['status']);
        $this->assertStringContainsString('bukan jaminan worker terus aktif', $worker['detail']);
        $this->travel(16)->minutes();
        $this->assertSame('Uji worker kedaluwarsa', app(SystemMonitor::class)->snapshot()['checks']['Worker antrean']['status']);
    }

    public function test_worker_heartbeat_automatically_probes_and_expiration_is_warning(): void
    {
        $this->freezeTime();
        config(['queue.default' => 'database', 'cache.default' => 'database']);
        $probes = app(MonitorProbes::class);
        $probes->pulseWorker();
        $probes->pulseWorker();
        $this->assertDatabaseCount('jobs', 1);
        $job = Queue::connection()->pop(MonitorProbes::QUEUE);
        $this->assertNotNull($job);
        $job->fire();
        $this->assertSame('Worker monitoring aktif', app(SystemMonitor::class)->snapshot()['checks']['Worker antrean']['status']);
        $this->travel(46)->seconds();
        $this->assertSame('warning', app(SystemMonitor::class)->snapshot()['checks']['Worker antrean']['severity']);
        $this->travel(5)->minutes();
        $probes->pulseWorker();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame('Menunggu worker', app(SystemMonitor::class)->snapshot()['checks']['Worker antrean']['status']);
    }

    public function test_queue_counts_distinguish_delayed_ready_and_expired_reservations(): void
    {
        $this->freezeTime();
        config(['queue.default' => 'database', 'queue.connections.database.retry_after' => 90, 'cache.default' => 'array']);
        $now = now()->timestamp;
        foreach ([[$now - 70, null], [$now + 60, null], [$now - 100, $now - 10], [$now - 100, $now - 100]] as [$available, $reserved]) {
            DB::table('jobs')->insert([
                'queue' => 'test', 'payload' => '{}', 'attempts' => 0, 'reserved_at' => $reserved,
                'available_at' => $available, 'created_at' => $now - 120,
            ]);
        }
        $queue = app(SystemMonitor::class)->snapshot()['checks']['Antrean'];
        $this->assertSame('warning', $queue['severity']);
        $this->assertStringContainsString('1 siap diproses, 1 terjadwal, 1 reservasi aktif, 1 reservasi kedaluwarsa', $queue['detail']);
        $this->assertStringContainsString('70 detik', $queue['detail']);
    }

    public function test_snapshot_round_trip_leaves_no_temporary_cache_or_file(): void
    {
        config(['cache.default' => 'database']);
        Storage::fake('local');
        $snapshot = app(SystemMonitor::class)->snapshot();
        $this->assertSame('ok', $snapshot['checks']['Penyimpanan']['severity']);
        $this->assertSame('ok', $snapshot['checks']['Cache']['severity']);
        $this->assertSame('Migration sinkron', $snapshot['checks']['Skema database']['status']);
        $this->assertSame([], Storage::disk('local')->allFiles('monitoring'));
        $this->assertSame(0, DB::table('cache')->where('key', 'like', '%portfolio:monitor:temporary:%')->count());
    }

    public function test_recent_log_window_does_not_count_old_error_as_current(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00'));
        $directory = sys_get_temp_dir().'/porto-monitor-'.Str::uuid();
        File::makeDirectory($directory);
        try {
            File::put($directory.'/laravel.log', "[2026-12-24 11:00:00] local.ERROR: old\n[2026-12-26 10:00:00] local.WARNING: new\n");
            File::put($directory.'/laravel-2026-12-25.log', "[2026-12-25 23:59:00] local.ERROR: recent\n");
            $summary = app(SystemMonitor::class)->logSummary($directory);
            $this->assertSame(2, $summary['counts']['ERROR']);
            $this->assertSame(1, $summary['recent_counts']['ERROR']);
            $this->assertSame(1, $summary['recent_counts']['WARNING']);
            $this->assertSame(2, $summary['files']);
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_safe_log_detail_contains_category_and_relative_source_without_payload(): void
    {
        $directory = sys_get_temp_dir().'/porto-monitor-'.Str::uuid();
        File::makeDirectory($directory);
        try {
            $source = base_path('app/Services/ContactResponder.php');
            File::put($directory.'/laravel.log', "[2026-12-26 10:00:00] local.ERROR: TransportException SECRET_FIXTURE at {$source}:42\n[2026-12-26 10:01:00] local.ERROR: unrelated\n[2026-12-26 10:02:00] local.INFO: SQLSTATE should not attach to earlier error\n");
            $summary = app(SystemMonitor::class)->logSummary($directory);
            $this->assertSame('Belum teridentifikasi', $summary['details'][0]['category']);
            $this->assertSame('SMTP', $summary['details'][1]['category']);
            $this->assertSame('app/Services/ContactResponder.php:42', $summary['details'][1]['source']);
            $this->assertStringNotContainsString('SECRET_FIXTURE', json_encode($summary));
            $this->assertStringNotContainsString(base_path(), json_encode($summary, JSON_UNESCAPED_SLASHES));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_log_summary_is_bounded_and_returns_only_safe_metadata(): void
    {
        $directory = sys_get_temp_dir().'/porto-monitor-'.Str::uuid();
        File::makeDirectory($directory);

        try {
            $log = "[2026-01-01 00:00:00] local.ERROR: excluded-older-error\n";
            $log .= str_repeat("unrelated sensitive line\n", 15000);
            $log .= "[2026-12-25 03:01:02] local.ERROR: smtp password=DO_NOT_EXPOSE\n";
            $log .= "[2026-12-25 03:02:03] local.WARNING: email=private@example.test\n";
            $log .= "[2026-12-25 03:03:04] local.INFO: ignored information\n";
            File::put($directory.'/laravel.log', $log);

            $summary = app(SystemMonitor::class)->logSummary($directory);

            $this->assertTrue($summary['available']);
            $this->assertSame(1, $summary['counts']['ERROR']);
            $this->assertSame(1, $summary['counts']['WARNING']);
            $this->assertSame([
                ['time' => '2026-12-25 03:02:03', 'level' => 'WARNING'],
                ['time' => '2026-12-25 03:01:02', 'level' => 'ERROR'],
            ], $summary['recent']);
            $this->assertStringNotContainsString('DO_NOT_EXPOSE', json_encode($summary));
            $this->assertStringNotContainsString('private@example.test', json_encode($summary));
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
