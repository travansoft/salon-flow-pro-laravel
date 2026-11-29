<?php

namespace Tests\Unit\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\SalonSubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalonSubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): SalonSubscriptionService
    {
        return app(SalonSubscriptionService::class);
    }

    public function test_banner_is_null_for_tenant_without_expiry(): void
    {
        $this->assertNull($this->service()->banner(Tenant::factory()->create()));
    }

    public function test_banner_is_null_when_more_than_seven_days_remain(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(9)]);

        $this->assertNull($this->service()->banner($tenant));
    }

    public function test_banner_reports_trial_days_left(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(3)]);

        $this->assertSame(['kind' => 'trial', 'days_left' => 3], $this->service()->banner($tenant));
    }

    public function test_banner_reports_locked(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Locked]);

        $this->assertSame('locked', $this->service()->banner($tenant)['kind']);
    }

    public function test_monthly_price_prefers_custom_price_over_plan(): void
    {
        $plan = Plan::factory()->create(['price_monthly' => 999]);
        $tenant = Tenant::factory()->create(['plan_id' => $plan->id, 'custom_price' => 600]);

        $this->assertSame(600.0, $this->service()->monthlyPrice($tenant));
    }

    public function test_monthly_price_is_null_without_plan_or_custom_price(): void
    {
        $this->assertNull($this->service()->monthlyPrice(Tenant::factory()->create()));
    }

    public function test_summary_without_plan_has_null_plan(): void
    {
        $summary = $this->service()->summary(Tenant::factory()->create());

        $this->assertNull($summary['plan']);
        $this->assertFalse($summary['locked']);
    }
}
