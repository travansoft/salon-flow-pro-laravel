<?php

namespace App\Services\SuperAdmin;

use App\Mail\OwnerEmailChangedMail;
use App\Models\AccountEmailChange;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\AccountEmailChangeRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\EmailConfirmationService;
use App\Services\RecoverySettingsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OwnerEmailChangeService
{
    public function __construct(
        private AccountEmailChangeRepositoryInterface $changes,
        private TenantRepositoryInterface $tenants,
        private EmailConfirmationService $confirmation,
        private RecoverySettingsService $settings,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @return Collection<int, AccountEmailChange> */
    public function history(Tenant $tenant, User $owner): Collection
    {
        return $this->changes->getForUser($tenant->id, $owner->id);
    }

    /** @param array{email: string, second_check_type: string, second_check_value: string, note: string} $data */
    public function change(Tenant $tenant, User $owner, PlatformAdmin $admin, array $data): void
    {
        $oldEmail = $owner->email;

        DB::transaction(function () use ($tenant, $owner, $admin, $data, $oldEmail): void {
            $this->changes->create([
                'platform_admin_id' => $admin->id,
                'platform_admin_name' => $admin->name,
                'tenant_id' => $tenant->id,
                'user_id' => $owner->id,
                'old_email' => $oldEmail,
                'new_email' => $data['email'],
                'checked_phone' => $tenant->phone,
                'second_check_type' => $data['second_check_type'],
                'second_check_value' => $data['second_check_value'],
                'note' => $data['note'],
            ]);

            $this->tenants->update($tenant, ['owner_email' => $data['email']]);
            $this->confirmation->changeEmail($owner, $tenant, $data['email']);
            $this->activityLogger->log('tenant_user.owner_email_changed', "Changed the owner email of \"{$owner->username}\" for tenant \"{$tenant->name}\"", $owner);
        });

        foreach (array_unique(array_filter([$oldEmail, $data['email']])) as $recipient) {
            Mail::to($recipient)->queue(new OwnerEmailChangedMail(
                $tenant->name,
                $this->settings->text(RecoverySettingsService::OwnerChangedSubject),
                $this->settings->text(RecoverySettingsService::OwnerChangedIntro),
            ));
        }
    }
}
