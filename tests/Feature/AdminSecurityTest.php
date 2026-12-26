<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Conversation;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Services\AdminTwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    public function test_draft_media_requires_current_two_factor_session(): void
    {
        Storage::fake('local');
        $service = app(AdminTwoFactor::class);
        $admin = User::factory()->create(['is_admin' => true]);
        $certificate = new Certificate([
            'title' => 'Draft document', 'issuer' => 'Issuer', 'category' => 'Other', 'issued_on' => '2025-01-01',
            'published' => false,
        ]);
        $certificate->forceFill(['path' => 'certificates/example.pdf', 'extension' => 'pdf'])->save();
        $project = Project::firstOrFail();
        $project->forceFill(['published' => false, 'thumbnail' => 'projects/example.png'])->save();
        $skill = Skill::firstOrFail();
        $skill->forceFill(['visible' => false, 'icon' => 'skills/example.png'])->save();
        Storage::disk('local')->put('certificates/example.pdf', '%PDF-1.4');
        Storage::disk('local')->put('projects/example.png', UploadedFile::fake()->image('project.png')->getContent());
        Storage::disk('local')->put('skills/example.png', UploadedFile::fake()->image('skill.png')->getContent());
        $urls = [route('certificates.download', $certificate), route('project.media', [$project, 'cover']), route('skill.icon', $skill)];
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $admin->two_factor_secret = $service->generateSecret();
        $admin->save();
        $this->actingAs($admin);
        foreach ($urls as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->withSession([AdminTwoFactor::VERIFIED => $service->marker($admin)]);
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $certificate->update(['published' => true]);
        $project->update(['published' => true]);
        $skill->update(['visible' => true]);
        auth()->logout();
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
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

    public function test_password_change_revokes_stale_draft_and_preview_chat_session(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['is_admin' => true]);
        $certificate = new Certificate([
            'title' => 'Test private file', 'issuer' => 'Test issuer', 'category' => 'Other', 'issued_on' => '2025-01-01',
            'published' => false,
        ]);
        $certificate->forceFill(['path' => 'certificates/example.pdf', 'extension' => 'pdf'])->save();
        Storage::disk('local')->put('certificates/example.pdf', '%PDF-1.4');
        $chat = Conversation::send(null, 'Synthetic private preview', false);

        // Login must bind the password before the first request to the admin middleware.
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/dashboard');
        $this->assertIsString(session('password_hash_web'));
        $url = route('certificates.download', $certificate);
        $this->get($url)->assertOk();
        $this->withSession(['chat_admin_preview_id' => $chat->id])->getJson('/chat')->assertJsonPath('messages.0.body', 'Synthetic private preview');

        // Simulate a password change from another authenticated device.
        $admin->password = 'another-test-password';
        $admin->save();
        $this->actingAs($admin->fresh());
        $this->get($url)->assertNotFound();
        $this->getJson('/chat')->assertUnauthorized();
    }

    public function test_disabling_two_factor_revokes_sessions_from_before_enrollment(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $service = app(AdminTwoFactor::class);
        $oldHash = $admin->getAuthPassword();
        $oldSessionHash = auth()->guard()->hashPasswordForCookie($oldHash);
        $codes = $service->codes();
        $admin->two_factor_secret = $service->generateSecret();
        $admin->two_factor_recovery_hashes = $service->recoveryHashes($codes);
        $admin->save();
        $this->actingAs($admin)->withSession([
            AdminTwoFactor::VERIFIED => $service->marker($admin),
            'password_hash_web' => $oldSessionHash,
        ])->post('/admin/security/two-factor/disable', [
            'current_password' => 'password', 'code' => $codes[0],
        ])->assertRedirect('/admin/security');

        $admin->refresh();
        $this->assertNull($admin->two_factor_secret);
        $this->assertNotSame($oldHash, $admin->getAuthPassword());
        $this->assertTrue(Hash::check('password', $admin->getAuthPassword()));
        $this->get('/admin/dashboard')->assertOk();

        // Another already-authenticated session still carries the former hash.
        $this->withSession(['password_hash_web' => $oldSessionHash])->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
