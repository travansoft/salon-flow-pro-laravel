<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Mail\VerifySalonMail;
use App\Models\Tenant;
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
    ) {}

    /** @param array{salon_name: string, owner_name: string, email: string, phone?: ?string, username: string, password: string} $data */
    public function register(array $data): Tenant
    {
        $tenant = $this->provisioning->provision($data)['tenant'];

        $this->sendVerification($tenant);

        return $tenant;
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

        return $this->subscriptions->startTrial($tenant);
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

        Mail::to($tenant->owner_email)->send(new VerifySalonMail($tenant, $url, $this->settings->trialDays()));
    }
}
