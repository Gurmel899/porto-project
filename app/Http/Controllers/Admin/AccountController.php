<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Services\AdminTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(): View
    {
        return view('admin.account');
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }

        $user->save();
        $request->session()->regenerate(true);
        if ($user->two_factor_secret) {
            $request->session()->put(AdminTwoFactor::VERIFIED, app(AdminTwoFactor::class)->marker($user));
        }

        return to_route('admin.account')->with('success', 'Akun berhasil diperbarui.');
    }
}
