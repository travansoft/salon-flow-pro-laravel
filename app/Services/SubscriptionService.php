<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Single place that changes a tenant's validity and lock state. Validity is
 * trial_ends_at while trialing, subscription_ends_at otherwise; a null
 * subscription_ends_at on an active tenant means it never expires.
 */
class SubscriptionService
{
    public function __construct(
        private TenantRepositoryInterface $tenants,
        private SubscriptionRepositoryInterface $subscriptions,
        private PlatformSettingsService $settings,
    ) {}

    public function validUntil(Tenant $tenant): ?Carbon
    {
        return $tenant->subscription_status === SubscriptionStatus::Trialing
            ? $tenant->trial_ends_at
            : $tenant->subscription_ends_at;
    }

    public function isLocked(Tenant $tenant): bool
    {
        $status = $tenant->subscription_status;

        if ($status === SubscriptionStatus::Locked || $status === SubscriptionStatus::Canceled) {
            return true;
        }

        if ($status === SubscriptionStatus::PendingVerification) {
            return false;
        }

        $validUntil = $this->validUntil($tenant);

        return $validUntil !== null && $validUntil->isPast();
    }

    public function daysLeft(Tenant $tenant): ?int
    {
        $validUntil = $this->validUntil($tenant);

        if ($validUntil === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInSeconds($validUntil, false) / 86400));
    }

    public function startTrial(Tenant $tenant): Tenant
    {
        $days = $this->settings->trialDays();

        $updated = $this->tenants->update($tenant, [
            'is_active' => true,
            'subscription_status' => $days > 0 ? SubscriptionStatus::Trialing : SubscriptionStatus::Locked,
            'trial_ends_at' => now()->addDays($days),
        ]);

        $this->event($updated, 'verified', days: $days, newEndsAt: $updated->trial_ends_at, reason: 'Email verified');

        return $updated;
    }

    public function activateAwaitingPayment(Tenant $tenant): Tenant
    {
        $updated = $this->tenants->update($tenant, [
            'is_active' => true,
            'subscription_status' => SubscriptionStatus::Locked,
            'trial_ends_at' => null,
        ]);

        $this->event($updated, 'verified', reason: 'Awaiting first payment');

        return $updated;
    }

    public function extendByDays(Tenant $tenant, int $days, string $reason, ?PlatformAdmin $admin = null): Tenant
    {
        $oldEndsAt = $this->validUntil($tenant);
        $base = $oldEndsAt !== null && $oldEndsAt->isFuture() ? $oldEndsAt : now();

        return $this->applyValidity($tenant, $base->copy()->addDays($days), $reason, $admin, $days, $oldEndsAt);
    }

    public function setValidUntil(Tenant $tenant, Carbon $endsAt, string $reason, ?PlatformAdmin $admin = null): Tenant
    {
        $oldEndsAt = $this->validUntil($tenant);

        return $this->applyValidity($tenant, $endsAt, $reason, $admin, null, $oldEndsAt);
    }

    public function lock(Tenant $tenant, string $reason, ?PlatformAdmin $admin = null): Tenant
    {
        $updated = $this->tenants->update($tenant, ['subscription_status' => SubscriptionStatus::Locked]);

        $this->event($updated, 'locked', reason: $reason, admin: $admin);

        return $updated;
    }

    public function unlock(Tenant $tenant, string $reason, ?PlatformAdmin $admin = null): Tenant
    {
        $updated = $this->tenants->update($tenant, ['subscription_status' => $this->statusAfterUnlock($tenant)]);

        $this->event($updated, 'unlocked', reason: $reason, admin: $admin);

        return $updated;
    }

    /**
     * Records a payment (manual or approved request) and extends validity by
     * the paid months, starting from today or the current end date if later.
     *
     * @param  array{amount: float|int|string, method: string, reference?: ?string, months: int, gst_amount?: float|int|string, notes?: ?string, plan_id?: ?int, payment_request_id?: ?int}  $data
     */
    public function recordPayment(Tenant $tenant, array $data, ?PlatformAdmin $admin = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($tenant, $data, $admin): SubscriptionPayment {
            $oldEndsAt = $this->validUntil($tenant);
            $start = $oldEndsAt !== null && $oldEndsAt->isFuture() ? $oldEndsAt->copy() : now();
            $end = $start->copy()->addMonthsNoOverflow($data['months']);

            $payment = $this->subscriptions->createPayment([
                'tenant_id' => $tenant->id,
                'plan_id' => $data['plan_id'] ?? $tenant->plan_id,
                'payment_request_id' => $data['payment_request_id'] ?? null,
                'amount' => $data['amount'],
                'gst_amount' => $data['gst_amount'] ?? 0,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'recorded_by' => $admin?->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $updated = $this->tenants->update($tenant, [
                'plan_id' => $data['plan_id'] ?? $tenant->plan_id,
                'subscription_status' => SubscriptionStatus::Active,
                'subscription_ends_at' => $end->endOfDay(),
            ]);

            $this->event($updated, 'payment', newEndsAt: $updated->subscription_ends_at, oldEndsAt: $oldEndsAt, reason: "Payment {$data['method']} {$data['amount']}", admin: $admin);

            return $payment;
        });
    }

    public function approvePaymentRequest(PaymentRequest $request, ?PlatformAdmin $admin = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($request, $admin): SubscriptionPayment {
            $payment = $this->recordPayment($request->tenant, [
                'amount' => $request->amount,
                'method' => $request->mode === 'upi' ? 'upi' : 'bank',
                'reference' => $request->utr,
                'months' => $request->months,
                'plan_id' => $request->plan_id,
                'payment_request_id' => $request->id,
            ], $admin);

            $this->subscriptions->updatePaymentRequest($request, [
                'status' => 'approved',
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
            ]);

            return $payment;
        });
    }

    public function rejectPaymentRequest(PaymentRequest $request, string $reason, ?PlatformAdmin $admin = null): PaymentRequest
    {
        return $this->subscriptions->updatePaymentRequest($request, [
            'status' => 'rejected',
            'reject_reason' => $reason,
            'reviewed_by' => $admin?->id,
            'reviewed_at' => now(),
        ]);
    }

    /** @return int number of tenants locked */
    public function lockExpired(): int
    {
        $locked = 0;

        foreach ($this->tenants->getAllActive() as $tenant) {
            if (in_array($tenant->subscription_status, [SubscriptionStatus::Trialing, SubscriptionStatus::Active, SubscriptionStatus::PastDue], true) && $this->isLocked($tenant)) {
                $this->lock($tenant, 'Validity expired');
                $locked++;
            }
        }

        return $locked;
    }

    private function applyValidity(Tenant $tenant, Carbon $endsAt, string $reason, ?PlatformAdmin $admin, ?int $days, ?Carbon $oldEndsAt): Tenant
    {
        $wasLocked = $tenant->subscription_status === SubscriptionStatus::Locked;
        $status = $wasLocked ? $this->statusAfterUnlock($tenant) : $tenant->subscription_status;
        $isTrial = $status === SubscriptionStatus::Trialing;

        $updated = $this->tenants->update($tenant, [
            'subscription_status' => $status,
            $isTrial ? 'trial_ends_at' : 'subscription_ends_at' => $endsAt,
        ]);

        $this->event($updated, $isTrial ? 'trial_extended' : 'extended_free', days: $days, newEndsAt: $endsAt, oldEndsAt: $oldEndsAt, reason: $reason, admin: $admin);

        if ($wasLocked) {
            $this->event($updated, 'unlocked', reason: 'Validity extended', admin: $admin);
        }

        return $updated;
    }

    private function statusAfterUnlock(Tenant $tenant): SubscriptionStatus
    {
        return $this->subscriptions->tenantHasPayments($tenant->id)
            ? SubscriptionStatus::Active
            : SubscriptionStatus::Trialing;
    }

    private function event(Tenant $tenant, string $type, ?int $days = null, ?Carbon $oldEndsAt = null, ?Carbon $newEndsAt = null, ?string $reason = null, ?PlatformAdmin $admin = null): void
    {
        $this->subscriptions->recordEvent([
            'tenant_id' => $tenant->id,
            'type' => $type,
            'days' => $days,
            'old_ends_at' => $oldEndsAt,
            'new_ends_at' => $newEndsAt,
            'reason' => $reason,
            'platform_admin_id' => $admin?->id,
            'actor_name' => $admin?->name,
        ]);
    }
}
