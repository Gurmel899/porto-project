<?php

namespace Tests\Feature;

use App\Services\OperationalTelemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class ObservabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_is_public_minimal_uncached_and_read_only(): void
    {
        $this->get('/ready')->assertOk()->assertExactJson(['status' => 'ready'])->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeaderMissing('Set-Cookie');
        $this->artisan('portfolio:readiness')->expectsOutput('ready')->assertExitCode(0);
        DB::shouldReceive('select')->with('select 1')->twice()->andThrow(new \RuntimeException('postgres password=private-fixture'));
        $this->get('/ready')->assertStatus(503)->assertExactJson(['status' => 'unavailable'])->assertDontSee('private-fixture');
        $this->artisan('portfolio:readiness')->expectsOutput('unavailable')->assertExitCode(1);
    }

    public function test_request_id_is_generated_and_only_safe_http_metadata_is_logged(): void
    {
        $logger = \Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('log')->once()->with('info', 'http.request', \Mockery::on(function ($data) {
            return array_keys($data) === ['at', 'id', 'route', 'method', 'status', 'duration_ms']
                && Str::isUuid($data['id']) && $data['route'] === 'portfolio.index' && $data['status'] === 200
                && ! str_contains(json_encode($data), 'PII_FIXTURE');
        }));
        Log::shouldReceive('channel')->with('observability')->once()->andReturn($logger);

        $response = $this->withHeaders(['X-Request-ID' => 'PII_FIXTURE'])->get('/?secret=PII_FIXTURE')->assertOk();
        $this->assertTrue(Str::isUuid($response->headers->get('X-Request-ID')));
        $this->assertNotSame('PII_FIXTURE', $response->headers->get('X-Request-ID'));
    }

    public function test_telemetry_failure_does_not_break_response(): void
    {
        Log::shouldReceive('channel')->with('observability')->once()->andThrow(new \RuntimeException('log disk full'));
        $this->get('/')->assertOk()->assertHeader('X-Request-ID');
    }

    public function test_telemetry_summary_alerts_and_never_returns_raw_records(): void
    {
        $this->freezeTime();
        $dir = sys_get_temp_dir().'/porto-sre-'.Str::uuid();
        File::makeDirectory($dir);
        $id = (string) Str::uuid();
        $row = fn ($msg, $fields) => json_encode(['message' => $msg, 'context' => $fields])."\n";
        try {
            $log = '';
            for ($i = 1; $i <= 20; $i++) {
                $log .= $row('http.request', ['at' => now()->timestamp, 'id' => $id, 'status' => $i <= 3 ? 500 : 200, 'duration_ms' => 100 * $i, 'secret' => 'SECRET_FIXTURE']);
            }
            $log .= $row('http.request', ['at' => now()->subMinutes(16)->timestamp, 'status' => 500, 'duration_ms' => 99999]);
            $log .= $row('app.exception', ['at' => now()->timestamp, 'id' => $id, 'category' => 'database', 'source' => 'app/Services/Readiness.php:15', 'message' => 'SECRET_FIXTURE']);
            File::put($dir.'/observability-'.today()->format('Y-m-d').'.log', $log);
            $stats = app(OperationalTelemetry::class)->summary($dir);
            $this->assertSame(20, $stats['total']);
            $this->assertSame(3, $stats['errors']);
            $this->assertSame(1900.0, $stats['p95']);
            $this->assertSame(15.0, $stats['rate']);
            $this->assertSame('danger', $stats['alert']);
            $this->assertSame($id, $stats['exceptions'][0]['id']);
            $this->assertStringNotContainsString('SECRET_FIXTURE', json_encode($stats));
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_exception_logging_does_not_include_message_or_stack_trace(): void
    {
        $logger = \Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('log')->once()->with('error', 'app.exception', \Mockery::on(fn ($data) => $data['category'] === 'runtime'
            && array_keys($data) === ['at', 'id', 'category', 'source']
            && ! str_contains(json_encode($data), 'SECRET_FIXTURE')));
        Log::shouldReceive('channel')->with('observability')->once()->andReturn($logger);
        app(OperationalTelemetry::class)->exception(new \TypeError('SECRET_FIXTURE'), null);
    }
}
