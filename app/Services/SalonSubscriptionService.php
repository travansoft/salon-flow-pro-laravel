<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SalonSubscriptionService
{
    public const GstRatePercent = 18;

    private const BannerDays = 7;

    private const ReceiptDisk = 'local';

    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private PlatformSettingsService $settings,
        private PlanRepositoryInterface $plans,
        private PlanPricing $pricing,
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

    public function minimumAmount(Tenant $tenant, ?int $planId, int $months): ?float
    {
        $plan = $this->effectivePlan($tenant, $planId === null ? null : $this->plans->findById($planId));

        return $plan === null ? null : $this->pricing->amountForMonths($plan, $months, $tenant)['amount'];
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(Tenant $tenant, ?string $selectedSlug = null, ?string $requestedPeriod = null): array
    {
        $plans = $this->plans->getActive();
        $selected = $selectedSlug === null ? null : $plans->firstWhere('slug', $selectedSlug);
        $effective = $this->effectivePlan($tenant, $selected);
        $monthly = $this->monthlyPrice($tenant, $selected);
        $period = $this->pricing->normalizePeriod($requestedPeriod ?? $tenant->billing_period, $effective);
        $defaultMonths = $period === PlanPricing::Yearly ? PlanPricing::YearMonths : 1;

        $options = [];

        if ($effective !== null) {
            foreach ([1, 3, 6, 12] as $months) {
                $options[] = $this->pricing->amountForMonths($effective, $months, $tenant);
            }
        }

        $planPricing = $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => [
            'monthly' => $this->pricing->amountFor($plan, PlanPricing::Monthly, $tenant),
            'yearly' => $this->pricing->supportsYearly($plan) ? $this->pricing->amountFor($plan, PlanPricing::Yearly, $tenant) : null,
        ]])->all();

        return [
            'summary' => $this->summary($tenant),
            'tenant' => $tenant,
            'valid_until' => $this->subscriptions->validUntil($tenant),
            'monthly_price' => $monthly,
            'renewal_options' => $options,
            'plans' => $plans,
            'selected_plan' => $selected,
            'plan_prices' => $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => $this->monthlyPrice($tenant, $plan)])->all(),
            'plan_pricing' => $planPricing,
            'billing_period' => $period,
            'yearly_available' => collect($planPricing)->contains(fn (array $pricing): bool => $pricing['yearly'] !== null),
            'default_months' => $defaultMonths,
            'default_amount' => collect($options)->firstWhere('months', $defaultMonths)['amount'] ?? null,
            'period_amounts' => collect($options)->mapWithKeys(fn (array $option): array => [$option['months'] => $option['amount']])->all(),
            'quote' => $effective === null ? null : $this->pricing->amountFor($effective, $period, $tenant),
            'gst_percent' => self::GstRatePercent,
            'instructions' => $this->settings->paymentInstructions(),
            'qr_url' => $this->qrUrl(),
            'payments' => $this->subscriptionRepository->paymentsFor($tenant->id),
            'requests' => $this->subscriptionRepository->paymentRequestsFor($tenant->id),
        ];
    }

    /** @param array{amount: float|int|string, paid_on: string, mode: string, utr: string, months: int|string, plan_id?: int|string|null} $data */
    public function submitPaymentRequest(Tenant $tenant, User $user, array $data, ?UploadedFile $receipt): PaymentRequest
    {
        $receiptPath = $receipt?->store("payment-receipts/{$tenant->id}", self::ReceiptDisk);

        return $this->subscriptionRepository->createPaymentRequest([
            'tenant_id' => $tenant->id,
            'plan_id' => $data['plan_id'] ?? $tenant->plan_id,
            'submitted_by' => $user->id,
            'amount' => $data['amount'],
            'mode' => $data['mode'],
            'utr' => $data['utr'],
            'paid_on' => $data['paid_on'],
            'months' => (int) $data['months'],
            'receipt_path' => $receiptPath,
            'status' => 'pending',
        ]);
    }

    public function findOwnedRequest(Tenant $tenant, int $requestId): ?PaymentRequest
    {
        $request = $this->subscriptionRepository->findPaymentRequest($requestId);

        if ($request === null || $request->tenant_id !== $tenant->id) {
            return null;
        }

        return $request;
    }

    public function qrUrl(): ?string
    {
        $path = $this->settings->paymentInstructions()['upi']['qr_path'];

        if ($path === null || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public function receiptDisk(): string
    {
        return self::ReceiptDisk;
    }
}
