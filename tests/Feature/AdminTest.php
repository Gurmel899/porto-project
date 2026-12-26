<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_routes_and_no_registration(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/account')->assertRedirect('/admin/login');
        $this->get('/admin/register')->assertNotFound();
        $this->get('/register')->assertNotFound();
        $this->get('/admin/logout')->assertStatus(405);
    }

    public function test_regular_user_cannot_access_or_elevate(): void
    {
        $user = User::factory()->create();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->patch('/admin/account', ['is_admin' => true])->assertForbidden();
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_login_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'unknown@example.com', 'password' => 'wrong'])->assertRedirect();
        }
        $this->post('/admin/login')->assertStatus(429);
    }

    public function test_create_login_dashboard_and_logout(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nama', 'Admin')
            ->expectsQuestion('Email', 'owner@example.com')
            ->expectsQuestion('Kata sandi (12-72 karakter)', 'testing-password')
            ->expectsQuestion('Ulangi kata sandi', 'testing-password')
            ->assertSuccessful();

        $this->post('/admin/login', ['email' => 'owner@example.com', 'password' => 'testing-password'])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
        $this->get('/admin/dashboard')->assertOk()->assertSee('Belum ada pesan');
        ContactMessage::create(['name' => 'Demo', 'email' => 'demo@example.com', 'subject' => '<b>Test</b>', 'message' => 'Pesan pengujian']);
        $this->get('/admin/dashboard')->assertSee('<b>Test</b>')->assertViewHas('stats', fn ($stats) => $stats['Total pesan formulir'] === 1
            && $stats['Pesan formulir 7 hari terakhir'] === 1 && $stats['Akun admin'] === 1);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_account_requires_password_and_preserves_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin/account')->assertOk();
        $data = ['name' => 'Revisi', 'email' => 'new@example.com', 'password' => 'password-changed', 'password_confirmation' => 'password-changed', 'is_admin' => false];
        $this->patch('/admin/account', $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->patch('/admin/account', $data + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $admin->refresh();
        $this->assertTrue($admin->is_admin);
        $this->assertSame('new@example.com', $admin->email);
        $this->assertTrue(Hash::check('password-changed', $admin->password));
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_login_account_limit_is_shared_across_ip_addresses(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $key = 'admin-login-account:'.hash('sha256', mb_strtolower($admin->email));
        RateLimiter::increment($key, 300, 9);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertSame(10, RateLimiter::attempts($key));
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
            ->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_bcrypt_rejects_new_password_over_72_bytes_even_below_72_characters(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $longPassword = str_repeat('é', 40);
        $this->actingAs($admin)->patch('/admin/account', [
            'name' => $admin->name, 'email' => $admin->email, 'current_password' => 'password',
            'password' => $longPassword, 'password_confirmation' => $longPassword,
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));

        $this->artisan('admin:create')
            ->expectsQuestion('Nama', 'Synthetic admin')
            ->expectsQuestion('Email', 'synthetic@example.test')
            ->expectsQuestion('Kata sandi (12-72 karakter)', $longPassword)
            ->expectsQuestion('Ulangi kata sandi', $longPassword)
            ->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }
}
