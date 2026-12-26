<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Services\AdminAudit;
use App\Services\AdminTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TwoFactorController
{
    private function pendingUser(Request $request, AdminTwoFactor $factor): ?User
    {
        $pending = $request->session()->get(AdminTwoFactor::PENDING);
        if (! is_array($pending) || $pending['expires'] < now()->timestamp) {
            $request->session()->forget(AdminTwoFactor::PENDING);

            return null;
        }

        $user = User::find($pending['id']);
        if (! $user?->is_admin || ! $user->two_factor_secret || ! hash_equals($factor->marker($user), $pending['marker'])) {
            $request->session()->forget(AdminTwoFactor::PENDING);

            return null;
        }

        return $user;
    }

    public function challenge(Request $request, AdminTwoFactor $factor): Response|RedirectResponse
    {
        if ($request->user()) {
            return to_route('admin.dashboard');
        }

        return $this->pendingUser($request, $factor)
            ? response()->view('admin.two-factor-challenge')->header('Cache-Control', 'private, no-store')
            : to_route('login');
    }

    public function verifyChallenge(Request $request, AdminTwoFactor $factor, AdminAudit $audit): RedirectResponse
    {
        if ($request->user()) {
            return to_route('admin.dashboard');
        }

        $user = $this->pendingUser($request, $factor);
        if (! $user) {
            return to_route('login')->withErrors(['email' => 'Sesi verifikasi kedaluwarsa. Silakan masuk ulang.']);
        }

        $key = 'admin-two-factor-user:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            abort(429, 'Terlalu banyak percobaan. Coba kembali beberapa menit lagi.');
        }

        $code = $request->input('code');
        if (! is_string($code) || strlen($code) > 40 || ! $factor->consume($user, trim($code))) {
            RateLimiter::hit($key, 300);
            $audit->record('two_factor_failed', $user->id);

            return back()->withErrors(['code' => 'Kode tidak valid, sudah digunakan, atau kedaluwarsa.']);
        }

        $marker = $factor->marker($user);
        $user->refresh();
        if (! $user->is_admin || ! $user->two_factor_secret || ! hash_equals($marker, $factor->marker($user))) {
            $request->session()->forget(AdminTwoFactor::PENDING);

            return to_route('login');
        }

        RateLimiter::clear($key);
        $request->session()->invalidate();
        Auth::login($user);
        $request->session()->regenerate(true);
        $factor->bindPasswordSession($request, $user);
        $request->session()->put(AdminTwoFactor::VERIFIED, $factor->marker($user));
        $audit->record('login_two_factor', $user->id);

        return to_route('admin.dashboard');
    }

    private function passwordErrors(Request $request, bool $withCode = false): ?RedirectResponse
    {
        $rules = ['current_password' => ['required', 'string', 'max:255', 'current_password']];
        if ($withCode) {
            $rules['code'] = ['required', 'string', 'max:40'];
        }
        $validator = Validator::make($request->only(array_keys($rules)), $rules);

        // Avoid flashing passwords, OTPs or recovery codes to the session.
        return $validator->fails() ? back()->withErrors($validator) : null;
    }

    public function start(Request $request, AdminTwoFactor $factor): RedirectResponse
    {
        abort_unless($factor->available(), 503);
        abort_if($request->user()->two_factor_secret, 409);
        if ($error = $this->passwordErrors($request)) {
            return $error;
        }

        $request->session()->regenerate(true);
        $request->session()->put(AdminTwoFactor::SETUP, [
            'secret' => Crypt::encryptString($factor->generateSecret()),
            'marker' => $factor->marker($request->user()),
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return to_route('admin.security');
    }

    public function confirm(Request $request, AdminTwoFactor $factor, AdminAudit $audit): RedirectResponse
    {
        abort_unless($factor->available(), 503);
        if ($error = $this->passwordErrors($request, true)) {
            return $error;
        }

        $user = $request->user();
        $setup = $request->session()->get(AdminTwoFactor::SETUP);
        if (! is_array($setup) || $setup['expires'] < now()->timestamp || ! hash_equals($factor->marker($user), $setup['marker'])) {
            $request->session()->forget(AdminTwoFactor::SETUP);

            return to_route('admin.security')->withErrors(['code' => 'Persiapan 2FA kedaluwarsa. Mulai kembali.']);
        }

        $secret = Crypt::decryptString($setup['secret']);
        $counter = $factor->matchCounter($secret, trim($request->input('code')));
        if ($counter === null) {
            return back()->withErrors(['code' => 'Kode autentikator tidak valid.']);
        }

        $codes = $factor->codes();
        $enabled = DB::transaction(function () use ($user, $factor, $setup, $secret, $counter, $codes) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $locked?->is_admin || $locked->two_factor_secret || ! hash_equals($factor->marker($locked), $setup['marker'])) {
                return false;
            }

            $locked->two_factor_secret = $secret;
            $locked->two_factor_recovery_hashes = $factor->recoveryHashes($codes);
            $locked->two_factor_last_counter = $counter;
            $locked->save();

            return true;
        });
        if (! $enabled) {
            return to_route('admin.security')->withErrors(['code' => 'Akun telah berubah. Silakan mulai kembali.']);
        }

        $request->session()->forget(AdminTwoFactor::SETUP);
        $user->refresh();
        $request->session()->regenerate(true);
        $request->session()->put(AdminTwoFactor::VERIFIED, $factor->marker($user));
        $request->session()->put('admin.two_factor.new_codes', Crypt::encryptString(json_encode($codes, JSON_THROW_ON_ERROR)));
        $audit->record('two_factor_enabled', $user->id);

        return to_route('admin.security')->with('success', 'Autentikasi dua faktor aktif. Simpan kode pemulihan.');
    }

    public function disable(Request $request, AdminTwoFactor $factor, AdminAudit $audit): RedirectResponse
    {
        abort_unless($factor->available(), 503);
        if ($error = $this->passwordErrors($request, true)) {
            return $error;
        }

        $user = $request->user();
        $password = $request->input('current_password');
        if (! $factor->consume($user, trim($request->input('code')), function (User $locked) use ($password) {
            // Rotate the password hash (not the password) to revoke sessions from before 2FA.
            $locked->password = Hash::make($password);
            $locked->setRememberToken(Str::random(60));
            $locked->two_factor_secret = null;
            $locked->two_factor_recovery_hashes = null;
            $locked->two_factor_last_counter = null;
        })) {
            return back()->withErrors(['code' => 'Kode tidak valid atau sudah digunakan.']);
        }

        $user->refresh();
        $request->session()->forget([AdminTwoFactor::VERIFIED, AdminTwoFactor::SETUP, 'admin.two_factor.new_codes']);
        $request->session()->regenerate(true);
        $factor->bindPasswordSession($request, $user);
        $audit->record('two_factor_disabled', $user->id);

        return to_route('admin.security')->with('success', 'Autentikasi dua faktor dinonaktifkan.');
    }

    public function regenerateRecoveryCodes(Request $request, AdminTwoFactor $factor, AdminAudit $audit): RedirectResponse
    {
        abort_unless($factor->available(), 503);
        if ($error = $this->passwordErrors($request, true)) {
            return $error;
        }

        $user = $request->user();
        $codes = $factor->codes();
        if (! $factor->consume($user, trim($request->input('code')), function (User $locked) use ($factor, $codes) {
            $locked->two_factor_recovery_hashes = $factor->recoveryHashes($codes);
        })) {
            return back()->withErrors(['code' => 'Kode tidak valid atau sudah digunakan.']);
        }

        $request->session()->regenerate(true);
        $request->session()->put('admin.two_factor.new_codes', Crypt::encryptString(json_encode($codes, JSON_THROW_ON_ERROR)));
        $audit->record('two_factor_recovery_regenerated', $user->id);

        return to_route('admin.security')->with('success', 'Kode pemulihan baru dibuat. Kode lama tidak berlaku.');
    }
}
