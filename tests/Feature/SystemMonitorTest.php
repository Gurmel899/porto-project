<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SystemMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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
