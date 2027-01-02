<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Support\Facades\DB;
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
        private AdminNotificationService $adminNotifications,
        private LaunchOfferService $launchOffer,
        private EmailConfirmationService $emailConfirmation,
    ) {}

    /** @param array{salon_name: string, owner_name: string, email: string, phone?: ?string, username: string, password: string, plan_slug?: ?string, pay_now?: bool, salon_id?: ?string, billing_period?: ?string, source?: array<string, string>} $data */
    public function register(array $data): Tenant
    {
        $tenant = DB::transaction(function () use ($data): Tenant {
            $tenant = $this->provisioning->provision($data)['tenant'];

            return $tenant->signup_mode === 'pay_now' ? $tenant : $this->subscriptions->recordTrialTerms($tenant);
        });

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

    public function resendVerification(Tenant $tenant): void
    {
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

        // Re-read under a lock, so a double-clicked link verifies only once.
        $verified = DB::transaction(function () use ($tenant): ?Tenant {
            $pending = $this->tenants->findByIdForUpdate($tenant->id);

            if ($pending?->subscription_status !== SubscriptionStatus::PendingVerification) {
                return null;
            }

            return $pending->signup_mode === 'pay_now'
                ? $this->subscriptions->activateAwaitingPayment($pending)
                : $this->subscriptions->startTrial($pending);
        });

        if ($verified === null) {
            return $tenant->refresh();
        }

        $this->emailConfirmation->markOwnerVerified($verified);

        $this->adminNotifications->salonVerified($verified);

        return $verified;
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

    public function loginUrl(Tenant $tenant): string
    {
        $scheme = request()->getScheme();
        $host = config('tenancy.main_domain');
        $port = request()->getPort();
        $hostWithPort = in_array($port, [80, 443], true) ? $host : "{$host}:{$port}";

        return "{$scheme}://{$hostWithPort}/{$tenant->slug}/login";
    }

    public function trialDaysLeft(Tenant $tenant): ?int
    {
        return $this->subscriptions->daysLeft($tenant);
    }

    private function sendVerification(Tenant $tenant): void
    {
        $url = URL::temporarySignedRoute(
            'registration.verify',
            now()->addHours(self::VerificationLinkHours),
            ['tenantId' => $tenant->id],
        );

        $standardDays = $tenant->trial_days ?? $this->settings->trialDays();
        $offerDays = $this->launchOffer->isOpen() ? $tenant->launch_offer_days : null;

        Mail::to($tenant->owner_email)->send(new VerifySalonMail(
            $tenant,
            $url,
            $offerDays ?? $standardDays,
            $tenant->signup_mode === 'pay_now',
            $offerDays === null ? null : $standardDays,
        ));
    }
}
