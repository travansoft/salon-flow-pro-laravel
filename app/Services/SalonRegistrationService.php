<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SalonRegistrationService
{
    private const VerificationLinkHours = 48;

    public function __construct(
        private TenantProvisioningService $provisioning,
        private TenantRepositoryInterface $tenants,
        private SubscriptionService $subscriptions,
        private PlatformSettingsService $settings,
        private SalonSubscriptionService $salonSubscriptions,
        private PlanRepositoryInterface $plans,
        private PlanPricing $pricing,
    ) {}

    /** @param array{salon_name: string, owner_name: string, email: string, phone?: ?string, username: string, password: string, plan_slug?: ?string, pay_now?: bool, salon_id?: ?string, billing_period?: ?string} $data */
    public function register(array $data): Tenant
    {
        $tenant = $this->provisioning->provision($data)['tenant'];

        $this->sendVerification($tenant);

        return $tenant;
    }

    /** @param array{salon_name: string, salon_id?: ?string} $data */
    public function previewSalonId(array $data): string
    {
        return filled($data['salon_id'] ?? null) ? $data['salon_id'] : $this->provisioning->uniqueIdentifier($data['salon_name']);
    }

    public function resend(string $email): void
    {
        $tenant = $this->tenants->findPendingByOwnerEmail($email);

        if ($tenant === null) {
            return;
        }

        $this->sendVerification($tenant);
    }

    public function findTenant(int $id): ?Tenant
    {
        return $this->tenants->findById($id);
    }

    public function verify(Tenant $tenant): Tenant
    {
        if ($tenant->subscription_status !== SubscriptionStatus::PendingVerification) {
            return $tenant;
        }

        if ($tenant->signup_mode === 'pay_now') {
            return $this->subscriptions->activateAwaitingPayment($tenant);
        }

        return $this->subscriptions->startTrial($tenant);
    }

    /**
     * @param  array{plan_slug?: ?string, pay_now?: bool, billing_period?: ?string}  $data
     * @return array{pay_now: bool, plan: ?array{slug: string, name: string, price_monthly: float}, renew_url: string, billing_period: string, amount_due: ?float, period_months: int}
     */
    public function describeChoice(string $slug, array $data): array
    {
        $plan = $this->plans->findBySlug($data['plan_slug'] ?? $this->settings->trialPlanSlug());
        $period = $this->pricing->normalizePeriod($data['billing_period'] ?? null, $plan);
        $quote = $plan === null ? null : $this->pricing->amountFor($plan, $period);

        return [
            'pay_now' => $data['pay_now'] ?? false,
            'plan' => $plan === null ? null : [
                'slug' => $plan->slug,
                'name' => $plan->name,
                'price_monthly' => (float) $plan->price_monthly,
            ],
            'renew_url' => route('subscription.show.bySlug', ['slug' => $slug]),
            'billing_period' => $period,
            'amount_due' => $quote['amount'] ?? null,
            'period_months' => $quote['months'] ?? 1,
        ];
    }

    /** @return array<string, mixed> */
    public function paymentDue(Tenant $tenant): array
    {
        return $this->salonSubscriptions->pageData($tenant);
    }

    /** @return array{subdomain: string, path: string} */
    public function loginUrls(Tenant $tenant): array
    {
        $scheme = request()->getScheme();
        $host = config('tenancy.main_domain');
        $port = request()->getPort();
        $hostWithPort = in_array($port, [80, 443], true) ? $host : "{$host}:{$port}";

        return [
            'subdomain' => "{$scheme}://{$tenant->subdomain}.{$hostWithPort}/login",
            'path' => "{$scheme}://{$hostWithPort}/{$tenant->slug}/login",
        ];
    }

    public function trialDays(): int
    {
        return $this->settings->trialDays();
    }

    private function sendVerification(Tenant $tenant): void
    {
        $url = URL::temporarySignedRoute(
            'registration.verify',
            now()->addHours(self::VerificationLinkHours),
            ['tenantId' => $tenant->id],
        );

        Mail::to($tenant->owner_email)->send(new VerifySalonMail($tenant, $url, $this->settings->trialDays(), $tenant->signup_mode === 'pay_now'));
    }
}
