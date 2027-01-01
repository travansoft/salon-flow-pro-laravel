<?php

namespace Tests\Integration\Subscriptions;

use App\Models\PlatformSetting;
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
        $tenant = Tenant::factory()->create(['subscription_status' => 'pending_verification', 'trial_days' => 30, 'launch_offer_days' => 90]);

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

        $this->assertSame(1, PlatformSetting::query()->where('key', 'launch_offer_lock')->count());
    }

    public function test_setting_defaults_are_added_without_overwriting_saved_values(): void
    {
        PlatformSetting::query()->where('key', 'launch_offer_enabled')->update(['value' => '0']);
        PlatformSetting::query()->where('key', 'launch_offer_limit')->delete();

        foreach (glob(database_path('migrations/*_add_trial_offer_setting_defaults.php')) as $file) {
            (require $file)->up();
        }

        $this->assertDatabaseHas('platform_settings', ['key' => 'launch_offer_enabled', 'value' => '0']);
        $this->assertDatabaseHas('platform_settings', ['key' => 'launch_offer_limit', 'value' => '10']);
    }

    public function test_count_skips_excluded_and_ordinary_salons(): void
    {
        $this->takePlaces(3);
        Tenant::factory()->create();
        $excluded = Tenant::query()->whereNotNull('launch_offer_at')->value('id');

        $this->assertSame(2, app(TenantRepositoryInterface::class)->countLaunchOfferSalons([$excluded]));
    }
}
