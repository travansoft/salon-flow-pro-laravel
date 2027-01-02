<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class SalonLoginService
{
    private const LockSeconds = 60;

    private const InvalidMessage = 'Invalid credentials.';

    public function __construct(private RecoverySettingsService $settings) {}

    /**
     * Signs in under the current tenant context. Returns the error to show, or null on success.
     *
     * @param  array{username: string, password: string}  $credentials
     */
    public function attempt(string $salonId, array $credentials, string $ip, bool $salonFound = true): ?string
    {
        $key = 'login:'.hash('sha256', mb_strtolower("{$salonId}|{$credentials['username']}"))."|{$ip}";

        if (RateLimiter::tooManyAttempts($key, $this->settings->loginLimit())) {
            $seconds = RateLimiter::availableIn($key);

            return "Too many sign-in attempts. Try again in {$seconds} seconds.";
        }

        if (! $salonFound || ! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::LockSeconds);

            return self::InvalidMessage;
        }

        if (! Auth::user()->isLoginEnabled()) {
            Auth::logout();
            RateLimiter::hit($key, self::LockSeconds);

            return self::InvalidMessage;
        }

        RateLimiter::clear($key);

        return null;
    }
}
