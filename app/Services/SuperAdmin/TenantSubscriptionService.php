<?php

namespace App\Services\SuperAdmin;

use App\Enums\SubscriptionStatus;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\SubscriptionService;
use DomainException;
use Illuminate\Support\Carbon;

class TenantSubscriptionService
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private TenantRepositoryInterface $tenants,
        private PlanRepositoryInterface $plans,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    public function extendByDays(Tenant $tenant, int $days, string $reason, ?PlatformAdmin $admin): Tenant
    {
        $oldEndsAt = $this->subscriptions->validUntil($tenant);

        $updated = $this->subscriptions->extendByDays($tenant, $days, $reason, $admin);

        $this->activityLogger->log('tenant.validity_extended', "Extended \"{$tenant->name}\" by {$days} days ({$this->describeRange($oldEndsAt, $this->subscriptions->validUntil($updated))}): {$reason}", $tenant);

        return $updated;
    }

    public function setValidUntil(Tenant $tenant, Carbon $endsAt, string $reason, ?PlatformAdmin $admin): Tenant
    {
        $oldEndsAt = $this->subscriptions->validUntil($tenant);

        $updated = $this->subscriptions->setValidUntil($tenant, $endsAt, $reason, $admin);

        $this->activityLogger->log('tenant.validity_set', "Set \"{$tenant->name}\" valid until {$endsAt->toDateString()} ({$this->describeRange($oldEndsAt, $endsAt)}): {$reason}", $tenant);

        return $updated;
    }

    public function changePlan(Tenant $tenant, ?int $planId, ?string $customPrice, ?PlatformAdmin $admin): Tenant
    {
        $oldPlan = $tenant->plan?->name ?? 'none';
        $oldPrice = $tenant->custom_price ?? 'none';

        $updated = $this->tenants->update($tenant, [
            'plan_id' => $planId,
            'custom_price' => $customPrice,
        ]);

        $newPlan = $this->plans->findById((int) $planId)?->name ?? 'none';
        $newPrice = $customPrice ?? 'none';

        $this->subscriptionRepository->recordEvent([
            'tenant_id' => $tenant->id,
            'type' => 'plan_changed',
            'reason' => "Plan {$oldPlan} -> {$newPlan}, custom price {$oldPrice} -> {$newPrice}",
            'platform_admin_id' => $admin?->id,
            'actor_name' => $admin?->name,
        ]);

        $this->activityLogger->log('tenant.plan_changed', "Changed plan of \"{$tenant->name}\": {$oldPlan} -> {$newPlan}, custom price {$oldPrice} -> {$newPrice}", $tenant);

        return $updated;
    }

    public function lock(Tenant $tenant, string $reason, ?PlatformAdmin $admin): Tenant
    {
        if ($tenant->subscription_status === SubscriptionStatus::Locked) {
            throw new DomainException('This tenant is already locked.');
        }

        $updated = $this->subscriptions->lock($tenant, $reason, $admin);

        $this->activityLogger->log('tenant.locked', "Locked \"{$tenant->name}\": {$reason}", $tenant);

        return $updated;
    }

    public function unlock(Tenant $tenant, string $reason, ?PlatformAdmin $admin): Tenant
    {
        if ($tenant->subscription_status !== SubscriptionStatus::Locked) {
            throw new DomainException('This tenant is not locked.');
        }

        $updated = $this->subscriptions->unlock($tenant, $reason, $admin);

        $this->activityLogger->log('tenant.unlocked', "Unlocked \"{$tenant->name}\": {$reason}", $tenant);

        return $updated;
    }

    /** @param array{amount: float|int|string, method: string, reference?: ?string, months: int, notes?: ?string, plan_id?: ?int} $data */
    public function recordPayment(Tenant $tenant, array $data, ?PlatformAdmin $admin): SubscriptionPayment
    {
        $payment = $this->subscriptions->recordPayment($tenant, $data, $admin);

        $this->activityLogger->log('tenant.payment_recorded', "Recorded {$data['method']} payment of {$data['amount']} for \"{$tenant->name}\" ({$data['months']} months)", $tenant);

        return $payment;
    }

    private function describeRange(?Carbon $old, ?Carbon $new): string
    {
        $from = $old?->toDateString() ?? 'none';
        $to = $new?->toDateString() ?? 'none';

        return "{$from} -> {$to}";
    }
}
