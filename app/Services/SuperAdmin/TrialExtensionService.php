<?php

namespace App\Services\SuperAdmin;

use App\Enums\SubscriptionStatus;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionEvent;
use App\Models\Tenant;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use DomainException;
use Illuminate\Support\Collection;

class TrialExtensionService
{
    public function __construct(
        private TenantSubscriptionService $tenantSubscriptions,
        private SubscriptionRepositoryInterface $subscriptions,
        private TenantRepositoryInterface $tenants,
    ) {}

    /** @return Collection<int, Tenant> */
    public function trialSalons(?string $search): Collection
    {
        return $this->tenants->getUnpaidTrialSalons($search)
            ->filter(fn (Tenant $tenant): bool => $this->isExtendable($tenant))
            ->values();
    }

    /**
     * A running trial, or one that ended by itself. Paid salons and salons an
     * admin locked are left to full admins.
     */
    public function isExtendable(Tenant $tenant): bool
    {
        if ($tenant->trial_ends_at === null || $this->subscriptions->tenantHasPayments($tenant->id)) {
            return false;
        }

        if ($tenant->subscription_status === SubscriptionStatus::Trialing) {
            return true;
        }

        return $tenant->subscription_status === SubscriptionStatus::Locked
            && $tenant->trial_ends_at->isPast()
            && ! $this->subscriptions->lockedByAdmin($tenant->id);
    }

    /** @return Collection<int, SubscriptionEvent> */
    public function extensions(Tenant $tenant): Collection
    {
        return $this->subscriptions->eventsFor($tenant->id)->where('type', 'trial_extended')->values();
    }

    public function extend(Tenant $tenant, int $days, string $reason, PlatformAdmin $admin): Tenant
    {
        if (! $this->isExtendable($tenant)) {
            throw new DomainException('Only a running or naturally expired trial can be extended here.');
        }

        return $this->tenantSubscriptions->extendByDays($tenant, $days, $reason, $admin);
    }
}
