<?php

namespace Tests\Integration\Subscriptions;

use App\Models\Tenant;
use App\Repositories\Contracts\PlatformSettingRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\OpensLaunchOffer;
use Tests\TestCase;

class LaunchOfferDatabaseTest extends TestCase
{
    use OpensLaunchOffer, RefreshDatabase;

    public function test_claiming_a_place_persists_it_and_its_lock_row(): void
    {
        $this->openLaunchOffer();
        $tenant = Tenant::factory()->create(['subscription_status' => 'pending_verification']);

        app(SubscriptionService::class)->startTrial($tenant);

        $this->assertNotNull($tenant->refresh()->launch_offer_at);
        $this->assertDatabaseHas('platform_settings', ['key' => 'launch_offer_lock']);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'days' => 90, 'reason' => 'Email verified (launch offer)']);
    }

    public function test_locking_twice_keeps_one_row(): void
    {
        $repository = app(PlatformSettingRepositoryInterface::class);

        $repository->lock('launch_offer_lock');
        $repository->lock('launch_offer_lock');

        $this->assertDatabaseCount('platform_settings', 1);
    }

    public function test_count_skips_excluded_and_ordinary_salons(): void
    {
        $this->takePlaces(3);
        Tenant::factory()->create();
        $excluded = Tenant::query()->whereNotNull('launch_offer_at')->value('id');

        $this->assertSame(2, app(TenantRepositoryInterface::class)->countLaunchOfferSalons([$excluded]));
    }
}
