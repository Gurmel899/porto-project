<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\User;
use App\Services\AdminAudit;
use App\Services\AdminTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return Auth::user()?->is_admin ? to_route('admin.dashboard') : view('admin.login');
    }

    public function store(LoginRequest $request, AdminTwoFactor $factor, AdminAudit $audit): RedirectResponse
    {
        if ($request->user()?->is_admin) {
            return to_route('admin.dashboard');
        }

        if ($request->user()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $key = 'admin-login-account:'.hash('sha256', mb_strtolower($request->validated('email')));
        if (RateLimiter::tooManyAttempts($key, 10)) {
            abort(429, 'Terlalu banyak percobaan. Coba kembali beberapa menit lagi.');
        }

        $request->session()->forget([AdminTwoFactor::PENDING, AdminTwoFactor::VERIFIED, AdminTwoFactor::SETUP]);
        $pending = null;
        $authenticated = Auth::attemptWhen($request->validated() + ['is_admin' => true], function (User $user) use (&$pending) {
            if ($user->two_factor_secret) {
                $pending = $user;

                return false;
            }

            return true;
        });

        if ($pending) {
            RateLimiter::clear($key);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(AdminTwoFactor::PENDING, [
                'id' => $pending->id,
                'marker' => $factor->marker($pending),
                'expires' => now()->addMinutes(5)->timestamp,
            ]);
            $audit->record('password_verified', $pending->id);

            return to_route('admin.two-factor.challenge');
        }

        if (! $authenticated) {
            RateLimiter::hit($key, 300);
            $audit->record('login_failed');

            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate(true);
        $factor->bindPasswordSession($request, $request->user());
        $audit->record('login_success', $request->user()->id);

        return to_route('admin.dashboard');
    }

    public function destroy(Request $request, AdminAudit $audit): RedirectResponse
    {
        $audit->record('logout', $request->user()?->id);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
