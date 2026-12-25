<?php

namespace App\Http\Middleware;

use App\Services\AdminTwoFactor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->two_factor_secret) {
            $marker = $request->session()->get(AdminTwoFactor::VERIFIED);
            if (! is_string($marker) || ! hash_equals(app(AdminTwoFactor::class)->marker($user), $marker)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $request->expectsJson()
                    ? response()->json(['message' => 'Masuk ulang dengan autentikasi dua faktor.'], 401)
                    : redirect()->route('login');
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
