<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\GatewayTransaction;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Repositories\Contracts\GatewayTransactionRepositoryInterface;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SalonSubscriptionService
{
    public const GstRatePercent = 18;

    private const BannerDays = 7;

    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private PlanRepositoryInterface $plans,
        private PlanPricing $pricing,
        private GatewayTransactionRepositoryInterface $gatewayTransactions,
    ) {}

    /**
     * @return array{
     *     status: string,
     *     plan: ?array{slug: string, name: string},
     *     valid_until: ?string,
     *     days_left: ?int,
     *     locked: bool,
     *     renew_url: string,
     * }
     */
    public function summary(Tenant $tenant): array
    {
        $validUntil = $this->subscriptions->validUntil($tenant);

        return [
            'status' => $tenant->subscription_status->value,
            'plan' => $tenant->plan ? ['slug' => $tenant->plan->slug, 'name' => $tenant->plan->name] : null,
            'valid_until' => $validUntil?->toIso8601String(),
            'days_left' => $this->subscriptions->daysLeft($tenant),
            'locked' => $this->subscriptions->isLocked($tenant),
            'renew_url' => $this->renewUrl($tenant),
        ];
    }

    /** @return ?array{kind: string, days_left: ?int} */
    public function banner(Tenant $tenant): ?array
    {
        if ($this->subscriptions->isLocked($tenant)) {
            return ['kind' => 'locked', 'days_left' => 0];
        }

        $daysLeft = $this->subscriptions->daysLeft($tenant);

        if ($daysLeft === null || $daysLeft > self::BannerDays) {
            return null;
        }

        $trialing = $tenant->subscription_status === SubscriptionStatus::Trialing;

        return ['kind' => $trialing ? 'trial' : 'expiring', 'days_left' => $daysLeft];
    }

    public function renewUrl(Tenant $tenant): string
    {
        return route('subscription.show.bySlug', ['slug' => $tenant->slug]);
    }

    public function monthlyPrice(Tenant $tenant, ?Plan $plan = null): ?float
    {
        $price = $tenant->custom_price ?? ($plan ?? $tenant->plan)?->price_monthly;

        return $price === null ? null : (float) $price;
    }

    public function effectivePlan(Tenant $tenant, ?Plan $plan = null): ?Plan
    {
        $plan ??= $tenant->plan;

        if ($plan === null && $tenant->custom_price !== null) {
            return new Plan(['price_monthly' => $tenant->custom_price]);
        }

        return $plan;
    }

    /**
     * @return array{base: float, gst: float, total: float, months: int, period: string, saving: float, monthly_equivalent: float}
     */
    public function payableQuote(Tenant $tenant, Plan $plan, string $period): array
    {
        $period = $this->pricing->normalizePeriod($period, $plan);
        $quote = $this->pricing->amountFor($plan, $period, $tenant);
        $gst = round($quote['amount'] * self::GstRatePercent / 100, 2);

        return [
            'base' => $quote['amount'],
            'gst' => $gst,
            'total' => round($quote['amount'] + $gst, 2),
            'months' => $quote['months'],
            'period' => $quote['period'],
            'saving' => $quote['saving'],
            'monthly_equivalent' => $quote['monthly_equivalent'],
        ];
    }

    /** @return ?array{amount: float, months: int, period: string, saving: float, monthly_equivalent: float} */
    private function tenantQuote(Tenant $tenant): ?array
    {
        $plan = $this->effectivePlan($tenant);

        if ($plan === null) {
            return null;
        }

        return $this->pricing->amountFor($plan, $this->pricing->normalizePeriod($tenant->billing_period, $plan), $tenant);
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(Tenant $tenant, ?string $selectedSlug = null, ?string $requestedPeriod = null): array
    {
        $plans = $this->plans->getActive();
        $selected = ($selectedSlug === null ? null : $plans->firstWhere('slug', $selectedSlug))
            ?? $plans->firstWhere('id', $tenant->plan_id)
            ?? $plans->first();
        $period = $this->pricing->normalizePeriod($requestedPeriod ?? $tenant->billing_period, $selected);

        $planQuotes = $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => [
            'monthly' => $this->payableQuote($tenant, $plan, PlanPricing::Monthly),
            'yearly' => $this->pricing->supportsYearly($plan) ? $this->payableQuote($tenant, $plan, PlanPricing::Yearly) : null,
        ]])->all();

        return [
            'summary' => $this->summary($tenant),
            'tenant' => $tenant,
            'valid_until' => $this->subscriptions->validUntil($tenant),
            'plans' => $plans,
            'selected_plan' => $selected,
            'plan_quotes' => $planQuotes,
            'selected_quote' => $selected === null ? null : ($planQuotes[$selected->id][$period] ?? $planQuotes[$selected->id]['monthly']),
            'billing_period' => $period,
            'quote' => $this->tenantQuote($tenant),
            'yearly_available' => $plans->contains(fn (Plan $plan): bool => $this->pricing->supportsYearly($plan)),
            'gst_percent' => self::GstRatePercent,
        ];
    }

    /** @return Collection<int, GatewayTransaction> */
    public function onlineTransactions(Tenant $tenant): Collection
    {
        return $this->gatewayTransactions->forTenant($tenant->id, 100);
    }

    /** @return Collection<int, SubscriptionPayment> */
    public function paymentHistory(Tenant $tenant): Collection
    {
        return $this->subscriptionRepository->paymentsFor($tenant->id);
    }
}
