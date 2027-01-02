<?php

namespace App\Services;

use App\Mail\ConfirmEmailMail;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\AccountRecoveryTokenRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class EmailConfirmationService
{
    private const LinkHours = 48;

    public function __construct(
        private TenantUserRepositoryInterface $users,
        private TenantRepositoryInterface $tenants,
        private AccountRecoveryTokenRepositoryInterface $tokens,
        private TenantContext $tenantContext,
        private RecoverySettingsService $settings,
    ) {}

    public function changeEmail(User $user, Tenant $tenant, string $email): void
    {
        if ($email !== $user->email) {
            $this->users->update($user, ['email' => $email]);
            $this->users->markEmailVerified($user, null);
            $this->tokens->cancelOpenForUser($user->id);
        }

        $this->send($user, $tenant);
    }

    public function send(User $user, Tenant $tenant): void
    {
        if (blank($user->email) || $user->email_verified_at !== null) {
            return;
        }

        $url = URL::temporarySignedRoute('emailConfirmation.confirm', now()->addHours(self::LinkHours), [
            'salonId' => $tenant->slug,
            'userId' => $user->id,
            'hash' => $this->hash($user->email),
        ]);

        Mail::to($user->email)->queue(new ConfirmEmailMail(
            $tenant->name,
            $url,
            $this->settings->text(RecoverySettingsService::ConfirmSubject),
            $this->settings->text(RecoverySettingsService::ConfirmIntro),
        ));
    }

    public function confirm(string $salonId, int $userId, string $hash): bool
    {
        $tenant = $this->tenants->findActiveBySlug($salonId);

        if ($tenant === null) {
            return false;
        }

        return $this->tenantContext->runFor($tenant, function () use ($tenant, $userId, $hash): bool {
            $user = $this->users->findById($userId);

            if ($user === null || blank($user->email) || ! hash_equals($this->hash($user->email), $hash)) {
                return false;
            }

            $this->users->markEmailVerified($user, $user->email_verified_at ?? now());
            $this->adoptAsOwnerEmail($user, $tenant);

            return true;
        });
    }

    /** Records on the owner what the salon's own sign-up confirmation already proved. */
    public function markOwnerVerified(Tenant $tenant): void
    {
        if (blank($tenant->owner_email)) {
            return;
        }

        $this->tenantContext->runFor($tenant, function () use ($tenant): void {
            $this->users->searchInTenant($tenant, $tenant->owner_email)
                ->filter(fn (User $user): bool => mb_strtolower((string) $user->email) === mb_strtolower($tenant->owner_email))
                ->each(fn (User $user) => $this->users->markEmailVerified($user, now()));
        });
    }

    /** Billing mail goes to the salon's owner email, so it follows an owner who replaced it. */
    private function adoptAsOwnerEmail(User $user, Tenant $tenant): void
    {
        if (! $user->hasRole('Owner')) {
            return;
        }

        if (filled($tenant->owner_email) && $this->users->emailTakenByAnother($tenant, $tenant->owner_email, $user->id)) {
            return;
        }

        if ($this->tenants->ownerEmailTaken($user->email, $tenant->id)) {
            return;
        }

        $this->tenants->update($tenant, ['owner_email' => mb_strtolower($user->email)]);
    }

    private function hash(string $email): string
    {
        return hash('sha256', mb_strtolower($email));
    }
}
