<?php

namespace Tests\Regression\Subscriptions;

use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Services\PlatformSettingsService;
use App\Services\SalonRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\OpensLaunchOffer;
use Tests\TestCase;

class ExistingTrialDatesStayPutFixTest extends TestCase
{
    use OpensLaunchOffer, RefreshDatabase;

    public function test_new_default_and_offer_leave_existing_trial_dates_alone(): void
    {
        PlatformSetting::query()->updateOrCreate(['key' => 'trial_days'], ['value' => '14']);
        $tenant = Tenant::factory()->create(['subscription_status' => 'trialing', 'trial_ends_at' => now()->addDays(9)->startOfSecond()]);
        $before = $tenant->trial_ends_at;

        foreach (glob(database_path('migrations/*_set_default_trial_days_to_thirty.php')) as $file) {
            (require $file)->up();
        }

        $this->openLaunchOffer();
        app(SalonRegistrationService::class)->verify($tenant);

        $this->assertSame(30, app(PlatformSettingsService::class)->trialDays());
        $this->assertTrue($tenant->refresh()->trial_ends_at->equalTo($before));
        $this->assertNull($tenant->launch_offer_at);
    }

    public function test_a_stale_second_verification_does_not_restart_the_trial(): void
    {
        $this->openLaunchOffer();
        $stale = Tenant::factory()->create(['subscription_status' => 'pending_verification', 'signup_mode' => 'trial']);
        $first = Tenant::query()->findOrFail($stale->id);

        app(SalonRegistrationService::class)->verify($first);
        $this->travel(2)->days();
        app(SalonRegistrationService::class)->verify($stale);

        $this->assertDatabaseCount('subscription_events', 1);
        $this->assertTrue($stale->trial_ends_at->equalTo($first->refresh()->trial_ends_at));
    }
}
