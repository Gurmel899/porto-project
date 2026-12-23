<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_actions_reach_the_private_report(): void
    {
        $this->get('/')->assertSee('portfolio-events.js')->assertSee('data-project="Ruang Baca"', false);
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $payload = ['event' => 'page', 'source' => 'Google'];
        $this->withHeader('User-Agent', 'Mobile')->postJson('/portfolio/events', $payload)->assertNoContent();
        $this->postJson('/portfolio/events', $payload)->assertNoContent();
        $this->postJson('/portfolio/events', ['event' => 'project', 'target' => 'Ruang Baca'])->assertNoContent();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/')->assertDontSee('portfolio-events.js');
        $this->postJson('/portfolio/events', $payload)->assertNoContent();
        $this->assertDatabaseCount('analytics_events', 3);
        $this->get('/admin/dashboard?period=1')->assertOk()->assertSee('Ruang Baca')->assertSee('Google')->assertSee('Ponsel')
            ->assertViewHas('active', 1)
            ->assertViewHas('metrics', fn ($m) => $m['Sesi unik'] === 1 && $m['Halaman dibuka'] === 2)
            ->assertViewHas('series', fn ($s) => count($s) === 1 && $s[0]['views'] === 2);
        $this->travel(1)->days();
        $this->get('/admin/dashboard?period=1')->assertViewHas('active', 0)->assertViewHas('previous', fn ($m) => $m['Halaman dibuka'] === 2)->assertViewHas('metrics', fn ($m) => $m['Halaman dibuka'] === 0);
        $day = today()->subDay()->toDateString();
        $this->get("/admin/dashboard?period=custom&start={$day}&end={$day}")->assertSee('Ruang Baca');
        $this->getJson('/admin/dashboard?period=custom')->assertUnprocessable();
    }

    public function test_rejects_unknown_actions_and_excludes_bots_and_dnt(): void
    {
        $this->postJson('/portfolio/events', ['event' => 'project', 'target' => 'Langkah'])->assertUnprocessable();
        $this->postJson('/portfolio/events', ['event' => 'cv_download'])->assertUnprocessable();
        $this->postJson('/portfolio/events', ['event' => 'page', 'source' => 'unknown'])->assertUnprocessable();
        $this->postJson('/portfolio/events', ['event' => 'page'], ['DNT' => '1'])->assertNoContent();
        $this->postJson('/portfolio/events', ['event' => 'page'], ['User-Agent' => 'Googlebot'])->assertNoContent();
        $this->assertDatabaseCount('analytics_events', 0);
    }

    public function test_configured_social_and_certificate_clicks(): void
    {
        config(['footer.socials' => [['label' => 'GitHub', 'url' => 'https://github.com/']]]);
        $certificate = new Certificate(['title' => 'PHP', 'issuer' => 'Demo', 'category' => 'Web', 'issued_on' => '2025-01-01', 'published' => true]);
        $certificate->path = 'certificates/example.pdf';
        $certificate->extension = 'pdf';
        $certificate->save();
        $this->get('/')->assertSee('data-event="certificate"', false)->assertSee('data-event="social"', false);
        foreach (['social' => 'GitHub', 'certificate' => 'PHP'] as $event => $target) {
            $this->postJson('/portfolio/events', compact('event', 'target'))->assertNoContent();
            $this->assertDatabaseHas('analytics_events', compact('event', 'target'));
        }
    }
}
