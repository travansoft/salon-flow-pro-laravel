<?php

namespace App\Services\SuperAdmin;

use App\Services\PlatformSettingsService;

class SubscriptionSettingsService
{
    private const Keys = [
        PlatformSettingsService::TrialDays,
        PlatformSettingsService::TrialPlanSlug,
        PlatformSettingsService::LaunchOfferEnabled,
        PlatformSettingsService::LaunchOfferDays,
        PlatformSettingsService::LaunchOfferLimit,
    ];

    public function __construct(
        private PlatformSettingsService $settings,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @return array<string, ?string> */
    public function current(): array
    {
        $current = [];

        foreach (self::Keys as $key) {
            $current[$key] = $this->settings->get($key);
        }

        $current[PlatformSettingsService::TrialDays] ??= (string) PlatformSettingsService::DefaultTrialDays;
        $current[PlatformSettingsService::TrialPlanSlug] = $this->settings->trialPlanSlug();

        $current[PlatformSettingsService::LaunchOfferEnabled] ??= '0';
        $current[PlatformSettingsService::LaunchOfferDays] ??= (string) PlatformSettingsService::DefaultLaunchOfferDays;
        $current[PlatformSettingsService::LaunchOfferLimit] ??= (string) PlatformSettingsService::DefaultLaunchOfferLimit;

        return $current;
    }

    /** @param array<string, mixed> $values */
    public function save(array $values): void
    {
        $before = $this->current();

        $this->settings->setMany($values);

        if ($this->settings->launchOfferEnabled() && $this->settings->launchOfferStartedAt() === null) {
            $this->settings->setMany([PlatformSettingsService::LaunchOfferStartedAt => now()->startOfSecond()->toIso8601String()]);
        }

        $this->logChanges($before, $this->current());
    }

    /**
     * @param  array<string, ?string>  $before
     * @param  array<string, ?string>  $after
     */
    private function logChanges(array $before, array $after): void
    {
        $changes = [];

        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) === $value) {
                continue;
            }

            $changes[] = "{$key} ".($before[$key] ?? 'none').' -> '.($value ?? 'none');
        }

        $summary = $changes === [] ? 'no changes' : implode(', ', $changes);

        $this->activityLogger->log('subscription_settings.updated', "Updated trial settings: {$summary}");
    }
}
