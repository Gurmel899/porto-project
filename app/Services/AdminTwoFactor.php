<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminTwoFactor
{
    public const VERIFIED = 'admin.two_factor.verified';

    public const PENDING = 'admin.two_factor.pending';

    public const SETUP = 'admin.two_factor.setup';

    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function available(): bool
    {
        return Schema::hasColumn('users', 'two_factor_secret') && Schema::hasColumn('users', 'two_factor_last_counter') && Schema::hasColumn('users', 'two_factor_recovery_hashes');
    }

    public function generateSecret(): string
    {
        $bits = '';
        foreach (str_split(random_bytes(20)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $secret = '';
        foreach (str_split($bits, 5) as $chunk) {
            $secret .= self::ALPHABET[bindec($chunk)];
        }

        return $secret;
    }

    private function decodeSecret(string $secret): string
    {
        if (strlen($secret) !== 32 || preg_match('/[^A-Z2-7]/', $secret)) {
            throw new \InvalidArgumentException('Invalid TOTP secret.');
        }

        $bits = '';
        foreach (str_split($secret) as $character) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $character)), 5, '0', STR_PAD_LEFT);
        }

        $key = '';
        foreach (str_split($bits, 8) as $chunk) {
            $key .= chr(bindec($chunk));
        }

        return $key;
    }

    public function codeAt(string $secret, int $counter): string
    {
        $digest = hash_hmac('sha1', pack('J', $counter), $this->decodeSecret($secret), true);
        $offset = ord($digest[19]) & 15;
        $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function matchCounter(string $secret, string $code, ?int $after = null): ?int
    {
        if (! preg_match('/^\d{6}$/D', $code)) {
            return null;
        }

        $current = intdiv(now()->timestamp, 30);
        foreach ([$current, $current - 1, $current + 1] as $counter) {
            if ($counter >= 0 && ($after === null || $counter > $after) && hash_equals($this->codeAt($secret, $counter), $code)) {
                return $counter;
            }
        }

        return null;
    }

    public function codes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = implode('-', str_split(strtoupper(bin2hex(random_bytes(16))), 8));
        }

        return $codes;
    }

    private function recoveryHash(string $code): ?string
    {
        $normalized = strtoupper(str_replace(['-', ' '], '', $code));

        return preg_match('/^[A-F0-9]{32}$/D', $normalized) ? hash('sha256', $normalized) : null;
    }

    public function recoveryHashes(array $codes): array
    {
        return array_map(fn (string $code) => $this->recoveryHash($code), $codes);
    }

    public function marker(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->getAuthPassword().'|'.$user->two_factor_secret, config('app.key'));
    }

    // Match Laravel's authenticated-session password binding, including legacy hashes.
    public function bindPasswordSession(Request $request, User $user): void
    {
        $request->session()->put('password_hash_'.Auth::getDefaultDriver(), Auth::guard()->hashPasswordForCookie($user->getAuthPassword()));
    }

    public function canPreview(Request $request): bool
    {
        $user = $request->user();
        if (! $user?->can('access-admin') || ! $request->hasSession()) {
            return false;
        }

        $passwordHash = $user->getAuthPassword();
        $sessionHash = $request->session()->get('password_hash_'.Auth::getDefaultDriver());
        if (! is_string($sessionHash) || (! hash_equals(Auth::guard()->hashPasswordForCookie($passwordHash), $sessionHash) && ! hash_equals($passwordHash, $sessionHash))) {
            return false;
        }

        if (! $user->two_factor_secret) {
            return true;
        }

        $marker = $request->hasSession() ? $request->session()->get(self::VERIFIED) : null;

        return is_string($marker) && hash_equals($this->marker($user), $marker);
    }

    // Lock the account so each authenticator/recovery code can be consumed only once.
    public function consume(User $user, string $code, ?callable $change = null): bool
    {
        return DB::transaction(function () use ($user, $code, $change) {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->first();
            if (! $locked?->is_admin || ! $locked->two_factor_secret || ! hash_equals($this->marker($user), $this->marker($locked))) {
                return false;
            }

            $counter = $this->matchCounter($locked->two_factor_secret, $code, $locked->two_factor_last_counter);
            if ($counter !== null) {
                $locked->two_factor_last_counter = $counter;
            } else {
                $hash = $this->recoveryHash($code);
                $hashes = $locked->two_factor_recovery_hashes ?? [];
                $index = $hash === null ? false : array_search($hash, $hashes, true);
                if ($index === false) {
                    return false;
                }

                unset($hashes[$index]);
                $locked->two_factor_recovery_hashes = array_values($hashes);
            }

            if ($change !== null) {
                $change($locked);
            }

            $locked->save();

            return true;
        });
    }
}
