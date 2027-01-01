<?php

namespace App\Services;

use App\Models\Tenant;
use App\Repositories\Contracts\PlatformSettingRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Marketing\MarketingSettings;

class LaunchOfferService
{
    private const LockKey = 'launch_offer_lock';

    public function __construct(
        private PlatformSettingsService $settings,
        private TenantRepositoryInterface $tenants,
        private PlatformSettingRepositoryInterface $settingRepository,
        private MarketingSettings $marketing,
    ) {}

    /** @return array<int, int> */
    public function testSalonIds(): array
    {
        return $this->marketing->tickedTestSalonIds();
    }

    public function placesUsed(): int
    {
        return $this->tenants->countLaunchOfferSalons($this->testSalonIds());
    }

    public function placesLeft(): int
    {
        return max(0, $this->settings->launchOfferLimit() - $this->placesUsed());
    }

    public function isOpen(): bool
    {
        return $this->settings->launchOfferEnabled() && $this->placesLeft() > 0;
    }

    /** The trial length a salon signing up right now would be offered. */
    public function advertisedTrialDays(): int
    {
        return $this->isOpen() ? $this->settings->launchOfferDays() : $this->settings->trialDays();
    }

    public function headline(): ?string
    {
        if (! $this->isOpen()) {
            return null;
        }

        return "First {$this->settings->launchOfferLimit()} salons get {$this->settings->launchOfferDays()} days free";
    }

    /** The offer length to save on a salon signing up now, null if it is not offered. */
    public function daysToOffer(): ?int
    {
        return $this->isOpen() ? $this->settings->launchOfferDays() : null;
    }

    /**
     * Returns the saved offer length if this salon can take a place, null
     * otherwise. Test salons and salons never offered a place do not qualify.
     * Call inside a transaction that also saves the place: the lock is held
     * until commit, so two salons cannot both take the last one.
     */
    public function claim(Tenant $tenant): ?int
    {
        if ($tenant->launch_offer_days === null || in_array($tenant->id, $this->testSalonIds(), true)) {
            return null;
        }

        $this->settingRepository->lock(self::LockKey);

        return $this->placesLeft() > 0 ? $tenant->launch_offer_days : null;
    }

    /** @return array{enabled: bool, days: int, limit: int, used: int, left: int} */
    public function summary(): array
    {
        $limit = $this->settings->launchOfferLimit();
        $used = $this->placesUsed();

        return [
            'enabled' => $this->settings->launchOfferEnabled(),
            'days' => $this->settings->launchOfferDays(),
            'limit' => $limit,
            'used' => $used,
            'left' => max(0, $limit - $used),
        ];
    }
}
