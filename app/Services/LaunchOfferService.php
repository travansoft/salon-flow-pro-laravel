<?php

namespace App\Services;

use App\Models\Tenant;
use App\Repositories\Contracts\PlatformSettingRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Marketing\MarketingSettings;
use Illuminate\Support\Carbon;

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

        return "First {$this->settings->launchOfferLimit()} salons get {$this->settings->launchOfferDays()} days";
    }

    /** Test salons and salons that signed up before the offer first opened never qualify. */
    public function isEligible(Tenant $tenant): bool
    {
        if (in_array($tenant->id, $this->testSalonIds(), true)) {
            return false;
        }

        $startedAt = $this->settings->launchOfferStartedAt();

        return $startedAt === null || $tenant->created_at->greaterThanOrEqualTo(Carbon::parse($startedAt));
    }

    /**
     * Returns the offer length if this salon can take a place, null otherwise.
     * Call inside a transaction that also saves the place: the lock is held
     * until commit, so two salons cannot both take the last one.
     */
    public function claim(Tenant $tenant): ?int
    {
        if (! $this->settings->launchOfferEnabled() || ! $this->isEligible($tenant)) {
            return null;
        }

        $this->settingRepository->lock(self::LockKey);

        return $this->placesLeft() > 0 ? $this->settings->launchOfferDays() : null;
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
