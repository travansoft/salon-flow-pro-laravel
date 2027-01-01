<?php

namespace App\Repositories\Contracts;

use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

interface PlatformAnalyticsRepositoryInterface
{
    /**
     * Self-registered salons, each with has_bill and has_payment flags.
     *
     * @param  array<int, int>  $excludedIds
     * @return Collection<int, Tenant>
     */
    public function signupsForExport(array $excludedIds): Collection;

    /** @return array<string, int> */
    public function signupsByDay(Carbon $from, Carbon $to): array;

    public function signupCount(Carbon $from, Carbon $to): int;

    public function verifiedSignupCount(Carbon $from, Carbon $to): int;

    public function convertedSignupCount(Carbon $from, Carbon $to): int;

    /** @return array<string, int> */
    public function signupModeCounts(Carbon $from, Carbon $to): array;

    /** @return array<string, float> */
    public function revenueByMonth(Carbon $from, Carbon $to): array;

    public function revenueTotal(Carbon $from, Carbon $to): float;

    public function payingTenantCount(Carbon $from, Carbon $to): int;

    /** @return array<int, array{plan_id: ?int, name: string, amount: float, payments: int}> */
    public function revenueByPlan(Carbon $from, Carbon $to): array;

    /** @return array<string, array{amount: float, payments: int}> */
    public function revenueByMethod(Carbon $from, Carbon $to): array;

    /** @return array<string, int> */
    public function tenantStatusCounts(): array;

    /** @return Collection<int, Tenant> */
    public function activeSubscribers(): Collection;

    /** @return array<string, int> */
    public function gatewayOutcomeCounts(Carbon $from, Carbon $to): array;

    /** @return Collection<int, Tenant> */
    public function trialsEndingBetween(Carbon $from, Carbon $to, int $limit): Collection;

    /** @return Collection<int, Tenant> */
    public function lapsedTenants(int $limit): Collection;

    /** @return Collection<int, Tenant> */
    public function recentSignups(int $limit): Collection;

    /** @return array<int, array{tenant_id: int, name: string, amount: float, payments: int}> */
    public function topPayers(Carbon $from, Carbon $to, int $limit): array;

    /** @return LengthAwarePaginator<int, SubscriptionPayment> */
    public function paymentsPaginate(Carbon $from, Carbon $to, ?int $planId, ?string $method, int $perPage = 25): LengthAwarePaginator;
}
