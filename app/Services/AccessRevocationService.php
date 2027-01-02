<?php

namespace App\Services;

use App\Mail\PasswordChangedMail;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Illuminate\Support\Facades\Mail;

class AccessRevocationService
{
    public function __construct(
        private TenantUserRepositoryInterface $users,
        private RecoverySettingsService $settings,
    ) {}

    public function signOutEverywhere(User $user, ?string $keepSessionId = null, ?int $keepTokenId = null): void
    {
        $this->users->endSessions($user, $keepSessionId);
        $this->users->expireTokens($user, $keepTokenId);
        $this->users->forgetRememberToken($user);
    }

    public function passwordChanged(User $user, Tenant $tenant, ?string $keepSessionId = null, ?int $keepTokenId = null): void
    {
        $this->signOutEverywhere($user, $keepSessionId, $keepTokenId);

        if (blank($user->email)) {
            return;
        }

        Mail::to($user->email)->queue(new PasswordChangedMail(
            $tenant->name,
            $user->username,
            $this->settings->text(RecoverySettingsService::ChangedSubject),
            $this->settings->text(RecoverySettingsService::ChangedIntro),
        ));
    }
}
