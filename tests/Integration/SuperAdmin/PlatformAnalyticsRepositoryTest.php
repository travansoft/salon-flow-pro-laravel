<?php

namespace Tests\Integration\SuperAdmin;

use App\Enums\SubscriptionStatus;
use App\Models\GatewayTransaction;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAnalyticsRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PlatformAnalyticsRepositoryInterface $analytics;

    protected function setUp(): void
    {
        parent::setUp();

        $this->analytics = app(PlatformAnalyticsRepositoryInterface::class);
    }

    public function test_revenue_is_totalled_and_grouped_by_month_plan_and_method(): void
    {
        $plan = Plan::factory()->create(['name' => 'Studio']);
        SubscriptionPayment::factory()->create(['plan_id' => $plan->id, 'amount' => 1000, 'method' => 'upi']);
        SubscriptionPayment::factory()->create(['plan_id' => $plan->id, 'amount' => 500, 'method' => 'cash']);
        SubscriptionPayment::factory()->create(['amount' => 999, 'created_at' => now()->subMonths(2)]);

        $from = now()->startOfMonth();

        $this->assertSame(1500.0, $this->analytics->revenueTotal($from, now()->endOfMonth()));
        $this->assertSame(1500.0, $this->analytics->revenueByMonth($from->copy()->subMonths(3), now())[now()->format('Y-m')]);
        $this->assertSame('Studio', $this->analytics->revenueByPlan($from, now()->endOfMonth())[0]['name']);
        $this->assertSame(1000.0, $this->analytics->revenueByMethod($from, now()->endOfMonth())['upi']['amount']);
        $this->assertSame(2, $this->analytics->payingTenantCount($from, now()->endOfMonth()));
    }

    public function test_signup_funnel_counts_verified_and_converted_tenants(): void
    {
        $paid = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Active]);
        Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing]);
        Tenant::factory()->create(['subscription_status' => SubscriptionStatus::PendingVerification]);
        SubscriptionPayment::factory()->create(['tenant_id' => $paid->id]);

        $from = now()->subDay();

        $this->assertSame(3, $this->analytics->signupCount($from, now()->addDay()));
        $this->assertSame(2, $this->analytics->verifiedSignupCount($from, now()->addDay()));
        $this->assertSame(1, $this->analytics->convertedSignupCount($from, now()->addDay()));
    }

    public function test_active_subscribers_excludes_expired_unplanned_and_inactive_tenants(): void
    {
        $plan = Plan::factory()->create();
        $live = Tenant::factory()->create(['plan_id' => $plan->id, 'subscription_status' => SubscriptionStatus::Active, 'subscription_ends_at' => now()->addMonth()]);
        Tenant::factory()->create(['plan_id' => $plan->id, 'subscription_status' => SubscriptionStatus::Active, 'subscription_ends_at' => now()->subDay()]);
        Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Active]);
        Tenant::factory()->create(['plan_id' => $plan->id, 'subscription_status' => SubscriptionStatus::Active, 'is_active' => false]);

        $subscribers = $this->analytics->activeSubscribers();

        $this->assertCount(1, $subscribers);
        $this->assertTrue($subscribers->first()->is($live));
    }

    public function test_trials_ending_and_lapsed_tenants_are_listed(): void
    {
        $soon = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(3)]);
        Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(20)]);
        $locked = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Locked]);

        $trials = $this->analytics->trialsEndingBetween(now(), now()->addDays(7), 10);
        $lapsed = $this->analytics->lapsedTenants(10);

        $this->assertTrue($trials->sole()->is($soon));
        $this->assertTrue($lapsed->sole()->is($locked));
    }

    public function test_gateway_outcomes_and_top_payers_are_aggregated(): void
    {
        GatewayTransaction::factory()->successful()->create();
        GatewayTransaction::factory()->failed()->count(2)->create();
        $big = Tenant::factory()->create(['name' => 'Big Spender']);
        SubscriptionPayment::factory()->create(['tenant_id' => $big->id, 'amount' => 5000]);
        SubscriptionPayment::factory()->create(['amount' => 100]);

        $outcomes = $this->analytics->gatewayOutcomeCounts(now()->subDay(), now()->addDay());
        $payers = $this->analytics->topPayers(now()->subDay(), now()->addDay(), 5);

        $this->assertSame(1, $outcomes['success']);
        $this->assertSame(2, $outcomes['failed']);
        $this->assertSame('Big Spender', $payers[0]['name']);
        $this->assertSame(5000.0, $payers[0]['amount']);
    }
}
