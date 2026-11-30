<?php

namespace Tests\Integration\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YearlyPaymentApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function approve(Tenant $tenant): SubscriptionPayment
    {
        $request = PaymentRequest::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => Plan::factory()->create(['price_monthly' => 999, 'price_yearly' => 9990])->id,
            'amount' => 9990,
            'months' => 12,
        ]);

        return app(SubscriptionService::class)->approvePaymentRequest($request);
    }

    public function test_approving_a_twelve_month_request_from_locked_extends_exactly_twelve_months(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->startOfDay());
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Locked, 'subscription_ends_at' => now()->subDays(10)]);

        $payment = $this->approve($tenant);

        $tenant->refresh();
        $this->assertSame(SubscriptionStatus::Active, $tenant->subscription_status);
        $this->assertSame('2027-03-15', $tenant->subscription_ends_at->toDateString());
        $this->assertSame('2026-03-15', $payment->period_start->toDateString());
        $this->assertSame('2027-03-15', $payment->period_end->toDateString());
    }

    public function test_approving_from_a_still_valid_active_end_date_extends_from_that_date(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->startOfDay());
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Active, 'subscription_ends_at' => now()->addDays(20)]);

        $this->approve($tenant);

        $this->assertSame('2027-04-04', $tenant->refresh()->subscription_ends_at->toDateString());
    }

    public function test_approving_while_trialing_extends_from_the_trial_end_date(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->startOfDay());
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(5)]);

        $this->approve($tenant);

        $tenant->refresh();
        $this->assertSame(SubscriptionStatus::Active, $tenant->subscription_status);
        $this->assertSame('2027-03-20', $tenant->subscription_ends_at->toDateString());
    }

    public function test_payment_row_reports_twelve_months(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Locked]);

        $payment = $this->approve($tenant);

        $this->assertSame(12, $payment->period_months);
    }
}
