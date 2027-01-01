<?php

namespace Tests\Unit\Subscriptions;

use App\Models\Tenant;
use App\Repositories\Contracts\PlatformSettingRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\LaunchOfferService;
use App\Services\Marketing\MarketingSettings;
use App\Services\PlatformSettingsService;
use Mockery;
use Tests\TestCase;

class LaunchOfferServiceTest extends TestCase
{
    /** @param array<int, int> $testIds */
    private function service(int $used, bool $enabled = true, array $testIds = [], int $locks = 0): LaunchOfferService
    {
        $settings = Mockery::mock(PlatformSettingsService::class);
        $settings->allows(['launchOfferEnabled' => $enabled, 'launchOfferLimit' => 10, 'launchOfferDays' => 90, 'trialDays' => 30]);

        $tenants = Mockery::mock(TenantRepositoryInterface::class);
        $tenants->allows('countLaunchOfferSalons')->with($testIds)->andReturn($used);

        $repository = Mockery::mock(PlatformSettingRepositoryInterface::class);
        $repository->shouldReceive('lock')->times($locks);

        $marketing = Mockery::mock(MarketingSettings::class);
        $marketing->allows(['tickedTestSalonIds' => $testIds]);

        return new LaunchOfferService($settings, $tenants, $repository, $marketing);
    }

    private function tenant(?int $offeredDays = 90): Tenant
    {
        return (new Tenant)->forceFill(['id' => 5, 'launch_offer_days' => $offeredDays]);
    }

    public function test_the_last_place_is_claimed_under_a_lock(): void
    {
        $this->assertSame(90, $this->service(used: 9, locks: 1)->claim($this->tenant()));
    }

    public function test_nothing_is_claimed_when_all_places_are_taken(): void
    {
        $this->assertNull($this->service(used: 10, locks: 1)->claim($this->tenant()));
    }

    public function test_a_new_signup_is_offered_no_place_when_the_offer_is_off_or_full(): void
    {
        $this->assertNull($this->service(used: 0, enabled: false)->daysToOffer());
        $this->assertNull($this->service(used: 10)->daysToOffer());
        $this->assertSame(90, $this->service(used: 9)->daysToOffer());
    }

    public function test_test_salons_and_salons_never_offered_a_place_are_not_eligible(): void
    {
        $this->assertNull($this->service(used: 0, testIds: [5])->claim($this->tenant()));
        $this->assertNull($this->service(used: 0)->claim($this->tenant(null)));
    }

    public function test_advertised_length_and_headline_follow_the_places_left(): void
    {
        $this->assertSame(90, $this->service(used: 9)->advertisedTrialDays());
        $this->assertSame('First 10 salons get 90 days free', $this->service(used: 9)->headline());
        $this->assertSame(30, $this->service(used: 10)->advertisedTrialDays());
        $this->assertNull($this->service(used: 10)->headline());
        $this->assertSame(0, $this->service(used: 12)->placesLeft());
    }
}
