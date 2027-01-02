<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Jobs\SendAccountRecoveryMail;
use App\Mail\AccountRecoveryMail;
use App\Models\AccountRecoveryToken;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\AccountRecoveryTokenRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AccountRecoveryService
{
    private const LimitWindowSeconds = 3600;

    public function __construct(
        private AccountRecoveryTokenRepositoryInterface $tokens,
        private TenantUserRepositoryInterface $users,
        private TenantRepositoryInterface $tenants,
        private TenantContext $tenantContext,
        private RecoverySettingsService $settings,
        private AccessRevocationService $access,
        private SalonRegistrationService $registration,
    ) {}

    /**
     * Returns false only when this IP address asked too often. A used-up email limit
     * looks like success, so the answer never depends on the address.
     */
    public function request(string $email, string $ip): bool
    {
        $ipKey = "recovery-ip:{$ip}";

        if (RateLimiter::tooManyAttempts($ipKey, $this->settings->ipLimit())) {
            return false;
        }

        RateLimiter::hit($ipKey, self::LimitWindowSeconds);

        $emailKey = 'recovery-email:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($emailKey, $this->settings->emailLimit())) {
            return true;
        }

        RateLimiter::hit($emailKey, self::LimitWindowSeconds);

        // The lookup happens in the queue, so a known and an unknown address take the same time.
        SendAccountRecoveryMail::dispatch($email, $ip, url('/'));

        return true;
    }

    public function sendMail(string $email, ?string $ip): void
    {
        $users = $this->users->findRecoverableByEmail($email);

        [$pending, $rest] = $users->partition(
            fn (User $user): bool => $user->tenant->subscription_status === SubscriptionStatus::PendingVerification
        );

        $pending->pluck('tenant')->unique('id')
            ->each(fn (Tenant $tenant) => $this->registration->resendVerification($tenant));

        $usable = $rest->filter(fn (User $user): bool => $user->tenant->is_active);

        if ($usable->isEmpty()) {
            return;
        }

        // The log mailer would write the links into the log file.
        if (config('mail.default') === 'log' && app()->isProduction()) {
            Log::warning('Account recovery mail was not sent: the active mailer only writes to the log.');

            return;
        }

        Mail::to($email)->send(new AccountRecoveryMail(
            $this->accounts($usable, $ip),
            $this->settings->text(RecoverySettingsService::RecoverySubject),
            $this->settings->text(RecoverySettingsService::RecoveryIntro),
            $this->settings->linkMinutes(),
        ));
    }

    /** Finds the link behind "{salon id}.{token}", if it still works. */
    public function findByLink(string $link): ?AccountRecoveryToken
    {
        [$salonId, $plain] = array_pad(explode('.', $link, 2), 2, '');

        $tenant = $this->tenants->findActiveBySlug($salonId);

        if ($tenant === null) {
            return null;
        }

        return $this->tenantContext->runFor($tenant, function () use ($plain): ?AccountRecoveryToken {
            $token = $this->tokens->findByHash(hash('sha256', $plain));

            return $this->isUsable($token) ? $token : null;
        });
    }

    public function isStillUsable(string $salonId, int $tokenId): bool
    {
        $tenant = $this->tenants->findActiveBySlug($salonId);

        if ($tenant === null) {
            return false;
        }

        return $this->tenantContext->runFor($tenant, fn (): bool => $this->isUsable($this->tokens->findById($tokenId)));
    }

    /** @return array{salon_id: string, username: string}|null null when the link no longer works */
    public function resetPassword(string $salonId, int $tokenId, string $password): ?array
    {
        $tenant = $this->tenants->findActiveBySlug($salonId);

        if ($tenant === null) {
            return null;
        }

        return $this->tenantContext->runFor($tenant, fn (): ?array => DB::transaction(function () use ($tenant, $tokenId, $password): ?array {
            $token = $this->tokens->findByIdForUpdate($tokenId);

            if (! $this->isUsable($token)) {
                return null;
            }

            $user = $this->users->update($token->user, ['password' => $password]);

            $this->tokens->markUsed($token);
            $this->tokens->cancelOpenForUser($user->id);
            // Opening the mailed link proves the address belongs to this user.
            $this->users->markEmailVerified($user, $user->email_verified_at ?? now());
            $this->access->passwordChanged($user, $tenant);

            return ['salon_id' => $tenant->slug, 'username' => $user->username];
        }));
    }

    private function isUsable(?AccountRecoveryToken $token): bool
    {
        if ($token === null || $token->used_at !== null || $token->cancelled_at !== null) {
            return false;
        }

        if ($token->expires_at->isPast()) {
            return false;
        }

        $user = $token->user;

        if ($user === null || ! $user->isLoginEnabled()) {
            return false;
        }

        return hash_equals($token->password_fingerprint, hash('sha256', $user->password));
    }

    /**
     * @param  Collection<int, User>  $users
     * @return array<int, array{salon_name: string, salon_id: string, username: string, url: string}>
     */
    private function accounts(Collection $users, ?string $ip): array
    {
        return $users->map(fn (User $user): array => $this->tenantContext->runFor($user->tenant, function () use ($user, $ip): array {
            $plain = Str::random(64);

            $this->tokens->cancelOpenForUser($user->id);
            $this->tokens->create([
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $plain),
                'password_fingerprint' => hash('sha256', $user->password),
                'expires_at' => now()->addMinutes($this->settings->linkMinutes()),
                'requested_ip' => $ip,
            ]);

            return [
                'salon_name' => $user->tenant->name,
                'salon_id' => $user->tenant->slug,
                'username' => $user->username,
                // After "#", so the token never reaches a server or its logs.
                'url' => route('passwordReset.open')."#{$user->tenant->slug}.{$plain}",
            ];
        }))->values()->all();
    }
}
