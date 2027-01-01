<?php

namespace Tests\Concerns;

use App\Models\Tenant;
use App\Services\PlatformSettingsService;
use App\Services\SuperAdmin\MarketingSettingsService;
use Illuminate\Support\Facades\URL;

trait OpensLaunchOffer
{
    protected function openLaunchOffer(int $limit = 10): void
    {
        app(PlatformSettingsService::class)->setMany([
            PlatformSettingsService::LaunchOfferEnabled => '1',
            PlatformSettingsService::LaunchOfferLimit => (string) $limit,
        ]);
    }

    protected function closeLaunchOffer(): void
    {
        app(PlatformSettingsService::class)->setMany([PlatformSettingsService::LaunchOfferEnabled => '0']);
    }

    protected function takePlaces(int $count): void
    {
        Tenant::factory()->count($count)->create(['launch_offer_at' => now()]);
    }

    /** @param array<int, int> $tenantIds */
    protected function markAsTestSalons(array $tenantIds): void
    {
        app(MarketingSettingsService::class)->save('test_salons', false, ['salon_ids' => $tenantIds]);
    }

    protected function signUp(string $id): Tenant
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload([
            'salon_name' => "Salon {$id}",
            'salon_id' => $id,
            'email' => "{$id}@example.com",
        ]));

        return Tenant::query()->where('slug', $id)->firstOrFail();
    }

    protected function verifyEmail(Tenant $tenant): Tenant
    {
        $this->get(URL::temporarySignedRoute('registration.verify', now()->addHours(48), ['tenantId' => $tenant->id]));

        return $tenant->refresh();
    }

    protected function assertTrialDays(int $days, Tenant $tenant): void
    {
        $this->assertEqualsWithDelta(now()->addDays($days)->timestamp, $tenant->trial_ends_at->timestamp, 5);
    }
}
