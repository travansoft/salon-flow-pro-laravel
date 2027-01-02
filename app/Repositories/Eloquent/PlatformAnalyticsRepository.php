<?php

namespace App\Repositories\Eloquent;

use App\Enums\GatewayTransactionStatus;
use App\Enums\SubscriptionStatus;
use App\Models\GatewayTransaction;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class PlatformAnalyticsRepository implements PlatformAnalyticsRepositoryInterface
{
    public function __construct(
        private Tenant $tenants,
        private SubscriptionPayment $payments,
        private GatewayTransaction $transactions,
        private Plan $plans,
    ) {}

    /**
     * @param  array<int, int>  $excludedIds
     * @return Collection<int, Tenant>
     */
    public function signupsForExport(array $excludedIds): Collection
    {
        return $this->tenants
            ->whereNotNull('signup_mode')
            ->whereNotIn('id', $excludedIds)
            ->select(['id', 'created_at', 'subscription_status', 'utm_source', 'utm_campaign', 'utm_content'])
            // Only whether a salon has billed is read, across tenants, for the platform totals.
            ->selectRaw('EXISTS (SELECT 1 FROM bills WHERE bills.tenant_id = tenants.id) AS has_bill')
            ->withExists(['subscriptionPayments as has_payment'])
            ->get();
    }

    /** @return array<string, int> */
    public function signupsByDay(Carbon $from, Carbon $to): array
    {
        return $this->signupsBetween($from, $to)
            ->pluck('created_at')
            ->countBy(fn (Carbon $createdAt): string => $createdAt->toDateString())
            ->all();
    }

    public function signupCount(Carbon $from, Carbon $to): int
    {
        return $this->signupsBetween($from, $to)->count();
    }

    public function verifiedSignupCount(Carbon $from, Carbon $to): int
    {
        return $this->signupsBetween($from, $to)
            ->where('subscription_status', '!=', SubscriptionStatus::PendingVerification->value)
            ->count();
    }

    public function convertedSignupCount(Carbon $from, Carbon $to): int
    {
        return $this->signupsBetween($from, $to)
            ->whereHas('subscriptionPayments')
            ->count();
    }

    /** @return array<string, int> */
    public function signupModeCounts(Carbon $from, Carbon $to): array
    {
        return $this->signupsBetween($from, $to)
            ->whereNotNull('signup_mode')
            ->pluck('signup_mode')
            ->countBy()
            ->all();
    }

    /** @return array<string, float> */
    public function revenueByMonth(Carbon $from, Carbon $to): array
    {
        return $this->paymentsBetween($from, $to)
            ->get(['amount', 'created_at'])
            ->groupBy(fn (SubscriptionPayment $payment): string => $payment->created_at->format('Y-m'))
            ->map(fn ($group): float => round((float) $group->sum('amount'), 2))
            ->all();
    }

    public function revenueTotal(Carbon $from, Carbon $to): float
    {
        return round((float) $this->paymentsBetween($from, $to)->sum('amount'), 2);
    }

    public function payingTenantCount(Carbon $from, Carbon $to): int
    {
        return $this->paymentsBetween($from, $to)->distinct()->count('tenant_id');
    }

    /** @return array<int, array{plan_id: ?int, name: string, amount: float, payments: int}> */
    public function revenueByPlan(Carbon $from, Carbon $to): array
    {
        $planNames = $this->plans->pluck('name', 'id');

        return $this->paymentsBetween($from, $to)
            ->get(['plan_id', 'amount'])
            ->groupBy('plan_id')
            ->map(fn ($group, $planId): array => [
                'plan_id' => $planId === '' ? null : (int) $planId,
                'name' => $planNames[$planId] ?? 'No plan',
                'amount' => round((float) $group->sum('amount'), 2),
                'payments' => $group->count(),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /** @return array<string, array{amount: float, payments: int}> */
    public function revenueByMethod(Carbon $from, Carbon $to): array
    {
        return $this->paymentsBetween($from, $to)
            ->get(['method', 'amount'])
            ->groupBy('method')
            ->map(fn ($group): array => [
                'amount' => round((float) $group->sum('amount'), 2),
                'payments' => $group->count(),
            ])
            ->sortByDesc('amount')
            ->all();
    }

    /** @return array<string, int> */
    public function tenantStatusCounts(): array
    {
        return $this->tenants
            ->get(['subscription_status'])
            ->countBy(fn (Tenant $tenant): string => $tenant->subscription_status->value)
            ->all();
    }

    /** @return Collection<int, Tenant> */
    public function activeSubscribers(): Collection
    {
        return $this->tenants
            ->with('plan')
            ->where('is_active', true)
            ->where('subscription_status', SubscriptionStatus::Active->value)
            ->whereNotNull('plan_id')
            ->where(fn (Builder $query) => $query->whereNull('subscription_ends_at')->orWhere('subscription_ends_at', '>', now()))
            ->get();
    }

    /** @return array<string, int> */
    public function gatewayOutcomeCounts(Carbon $from, Carbon $to): array
    {
        return $this->transactions
            ->whereBetween('created_at', [$from, $to])
            ->get(['status'])
            ->countBy(fn (GatewayTransaction $transaction): string => $transaction->status instanceof GatewayTransactionStatus
                ? $transaction->status->value
                : (string) $transaction->status)
            ->all();
    }

    /** @return Collection<int, Tenant> */
    public function trialsEndingBetween(Carbon $from, Carbon $to, int $limit): Collection
    {
        return $this->tenants
            ->where('subscription_status', SubscriptionStatus::Trialing->value)
            ->whereBetween('trial_ends_at', [$from, $to])
            ->orderBy('trial_ends_at')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, Tenant> */
    public function lapsedTenants(int $limit): Collection
    {
        return $this->tenants
            ->with('plan')
            ->whereIn('subscription_status', [
                SubscriptionStatus::Locked->value,
                SubscriptionStatus::PastDue->value,
            ])
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, Tenant> */
    public function recentSignups(int $limit): Collection
    {
        return $this->tenants->with('plan')->latest('id')->limit($limit)->get();
    }

    /** @return array<int, array{tenant_id: int, name: string, amount: float, payments: int}> */
    public function topPayers(Carbon $from, Carbon $to, int $limit): array
    {
        return $this->paymentsBetween($from, $to)
            ->with('tenant:id,name')
            ->get(['tenant_id', 'amount'])
            ->groupBy('tenant_id')
            ->map(fn ($group, $tenantId): array => [
                'tenant_id' => (int) $tenantId,
                'name' => $group->first()->tenant?->name ?? 'Unknown',
                'amount' => round((float) $group->sum('amount'), 2),
                'payments' => $group->count(),
            ])
            ->sortByDesc('amount')
            ->take($limit)
            ->values()
            ->all();
    }

    /** @return LengthAwarePaginator<int, SubscriptionPayment> */
    public function paymentsPaginate(Carbon $from, Carbon $to, ?int $planId, ?string $method, int $perPage = 25): LengthAwarePaginator
    {
        return $this->paymentsBetween($from, $to)
            ->with(['tenant', 'plan'])
            ->when($planId, fn (Builder $query, int $planId) => $query->where('plan_id', $planId))
            ->when($method, fn (Builder $query, string $method) => $query->where('method', $method))
            ->latest('id')
            ->paginate($perPage);
    }

    /** @return Builder<Tenant> */
    private function signupsBetween(Carbon $from, Carbon $to): Builder
    {
        return $this->tenants->newQuery()->whereBetween('created_at', [$from, $to]);
    }

    /** @return Builder<SubscriptionPayment> */
    private function paymentsBetween(Carbon $from, Carbon $to): Builder
    {
        return $this->payments->newQuery()->whereBetween('created_at', [$from, $to]);
    }
}
