<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminTwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_matches_rfc_vector(): void
    {
        $service = app(AdminTwoFactor::class);
        // RFC 6238 SHA-1 vector at Unix time 59, reduced to six digits.
        $this->assertSame('287082', $service->codeAt('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
    }

    public function test_security_page_is_admin_only_and_requires_password_for_enrollment(): void
    {
        $this->get('/admin/security')->assertRedirect('/admin/login');
        $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/security')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/security')->assertOk()->assertSee('2FA belum aktif');
        $this->post('/admin/security/two-factor/start', ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertNull($admin->fresh()->two_factor_secret);
        $this->assertNull(session(AdminTwoFactor::SETUP));
    }

    public function test_non_admin_can_open_login_and_switch_to_admin_account(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin/login')->assertOk()->assertSee('Masuk admin')->assertDontSee('Navigasi admin');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/login')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_full_enrollment_challenge_recovery_and_disable(): void
    {
        $this->freezeTime();
        $service = app(AdminTwoFactor::class);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/security/two-factor/start', ['current_password' => 'password'])
            ->assertRedirect('/admin/security');
        $setup = session(AdminTwoFactor::SETUP);
        $secret = Crypt::decryptString($setup['secret']);
        $this->assertNotSame($secret, $setup['secret']);
        $this->get('/admin/security')->assertOk()->assertSee($secret)->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/admin/security/two-factor/confirm', ['current_password' => 'password', 'code' => 'invalid'])
            ->assertSessionHasErrors('code');
        $this->assertNull($admin->fresh()->two_factor_secret);
        $this->post('/admin/security/two-factor/confirm', [
            'current_password' => 'password',
            'code' => $service->codeAt($secret, intdiv(now()->timestamp, 30)),
        ])->assertRedirect('/admin/security');
        $stored = DB::table('users')->where('id', $admin->id)->first();
        $this->assertNotSame($secret, $stored->two_factor_secret);
        $this->assertSame($secret, $admin->fresh()->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', $admin->fresh()->toArray());
        $codes = json_decode(Crypt::decryptString(session('admin.two_factor.new_codes')), true);
        $this->assertCount(8, $codes);
        $this->assertStringNotContainsString($codes[0], $stored->two_factor_recovery_hashes);
        $this->get('/admin/security')->assertOk()->assertSee($codes[0])->assertDontSee($secret);
        $this->get('/admin/security')->assertOk()->assertDontSee($codes[0]);
        $this->get('/admin/dashboard')->assertOk();
        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/two-factor-challenge')->assertOk();
        // A TOTP code used during enrollment must not work again.
        $this->post('/admin/two-factor-challenge', ['code' => $service->codeAt($secret, intdiv(now()->timestamp, 30))])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->travel(30)->seconds();
        $this->post('/admin/two-factor-challenge', ['code' => $service->codeAt($secret, intdiv(now()->timestamp, 30))])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/dashboard')->assertOk();
        $this->post('/admin/logout');

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        $this->post('/admin/two-factor-challenge', ['code' => $codes[0]])->assertRedirect('/admin/dashboard');
        $this->assertCount(7, $admin->fresh()->two_factor_recovery_hashes);
        $this->post('/admin/security/two-factor/disable', ['current_password' => 'password', 'code' => $codes[0]])
            ->assertSessionHasErrors('code');
        $this->post('/admin/security/two-factor/disable', ['current_password' => 'wrong', 'code' => $codes[1]])
            ->assertSessionHasErrors('current_password');
        $this->post('/admin/security/two-factor/disable', ['current_password' => 'password', 'code' => $codes[1]])
            ->assertRedirect('/admin/security');
        $this->assertNull($admin->fresh()->two_factor_secret);
        $this->assertNull($admin->fresh()->two_factor_recovery_hashes);
    }

    public function test_old_session_and_expired_challenge_cannot_bypass_second_factor(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->two_factor_secret = app(AdminTwoFactor::class)->generateSecret();
        $admin->save();
        $this->actingAs($admin)->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        $this->travel(6)->minutes();
        $this->get('/admin/two-factor-challenge')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_challenge_rate_limit_and_recovery_regeneration(): void
    {
        $this->freezeTime();
        $service = app(AdminTwoFactor::class);
        $admin = User::factory()->create(['is_admin' => true]);
        $admin->two_factor_secret = $service->generateSecret();
        $old = $service->codes();
        $admin->two_factor_recovery_hashes = $service->recoveryHashes($old);
        $admin->save();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/two-factor-challenge', ['code' => 'wrong'])->assertSessionHasErrors('code');
        }
        $this->post('/admin/two-factor-challenge', ['code' => $old[0]])->assertStatus(429);
        $this->assertGuest();
        $this->travel(301)->seconds();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/two-factor-challenge');
        $this->post('/admin/two-factor-challenge', ['code' => $old[0]])->assertRedirect('/admin/dashboard');
        $this->post('/admin/security/two-factor/recovery', ['current_password' => 'password', 'code' => $old[1]])
            ->assertRedirect('/admin/security');
        $new = json_decode(Crypt::decryptString(session('admin.two_factor.new_codes')), true);
        $this->assertCount(8, $new);
        $this->assertFalse($service->consume($admin->fresh(), $old[2]));
        $this->assertTrue($service->consume($admin->fresh(), $new[0]));
    }

    public function test_audit_contains_only_safe_activity_metadata(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/dashboard');
        $this->patch('/admin/account', ['name' => 'Renamed', 'email' => $admin->email, 'current_password' => 'password'])
            ->assertRedirect('/admin/account');
        $this->get('/admin/security')->assertOk()->assertSee('login_success')->assertSee('admin.account.update');
        $this->assertDatabaseHas('admin_audit_logs', ['user_id' => $admin->id, 'event' => 'login_success']);
        $this->assertDatabaseHas('admin_audit_logs', ['user_id' => $admin->id, 'route_name' => 'admin.account.update']);
        $all = json_encode(DB::table('admin_audit_logs')->get());
        $this->assertStringNotContainsString('password', $all);
        $this->assertStringNotContainsString($admin->email, $all);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertDatabaseHas('admin_audit_logs', ['user_id' => $admin->id, 'event' => 'logout']);
    }
}
