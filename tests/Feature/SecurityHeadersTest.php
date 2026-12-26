<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_and_admin_have_baseline_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'")
            ->assertHeaderMissing('Strict-Transport-Security');
        $this->get('/admin/login')->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/live-chat')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_production_rejects_untrusted_host_and_sets_hsts_on_https_only(): void
    {
        config(['app.url' => 'https://portfolio.example.test', 'app.debug' => false]);
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->get('https://portfolio.example.test/')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
            $this->get('http://portfolio.example.test/')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
            $this->get('https://malicious.example.test/')->assertStatus(400);
        } finally {
            Request::setTrustedHosts([]);
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }
}
