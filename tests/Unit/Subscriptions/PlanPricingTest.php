<?php

namespace Tests\Unit\Subscriptions;

use App\Models\Plan;
use App\Models\Tenant;
use App\Services\PlanPricing;
use Tests\TestCase;

class PlanPricingTest extends TestCase
{
    private function plan(float $monthly, ?float $yearly): Plan
    {
        return new Plan(['price_monthly' => $monthly, 'price_yearly' => $yearly]);
    }

    public function test_monthly_uses_the_monthly_price(): void
    {
        $quote = (new PlanPricing)->amountFor($this->plan(999, 9990), 'monthly');

        $this->assertSame(['amount' => 999.0, 'months' => 1, 'period' => 'monthly', 'saving' => 0.0, 'monthly_equivalent' => 999.0], $quote);
    }

    public function test_yearly_uses_the_yearly_price_and_reports_saving(): void
    {
        $quote = (new PlanPricing)->amountFor($this->plan(999, 9990), 'yearly');

        $this->assertSame(9990.0, $quote['amount']);
        $this->assertSame(12, $quote['months']);
        $this->assertSame('yearly', $quote['period']);
        $this->assertSame(1998.0, $quote['saving']);
        $this->assertSame(832.5, $quote['monthly_equivalent']);
    }

    public function test_yearly_without_a_yearly_price_is_twelve_monthly_payments(): void
    {
        $quote = (new PlanPricing)->amountFor($this->plan(499, null), 'yearly');

        $this->assertSame(5988.0, $quote['amount']);
        $this->assertSame(0.0, $quote['saving']);
    }

    public function test_custom_price_wins_and_has_no_yearly_discount(): void
    {
        $tenant = new Tenant(['custom_price' => 700]);

        $quote = (new PlanPricing)->amountFor($this->plan(999, 9990), 'yearly', $tenant);

        $this->assertSame(8400.0, $quote['amount']);
        $this->assertSame(0.0, $quote['saving']);
        $this->assertSame(700.0, (new PlanPricing)->amountFor($this->plan(999, 9990), 'monthly', $tenant)['amount']);
    }

    public function test_three_and_six_months_are_multiples_of_the_monthly_price(): void
    {
        $pricing = new PlanPricing;

        $this->assertSame(2997.0, $pricing->amountForMonths($this->plan(999, 9990), 3)['amount']);
        $this->assertSame(5994.0, $pricing->amountForMonths($this->plan(999, 9990), 6)['amount']);
    }

    public function test_twelve_months_uses_the_yearly_price(): void
    {
        $this->assertSame(9990.0, (new PlanPricing)->amountForMonths($this->plan(999, 9990), 12)['amount']);
    }

    public function test_amounts_are_rounded_to_two_decimals(): void
    {
        $quote = (new PlanPricing)->amountForMonths($this->plan(333.333, null), 3);

        $this->assertSame(999.99, $quote['amount']);
        $this->assertSame(333.33, $quote['monthly_equivalent']);
    }

    public function test_yearly_period_is_coerced_to_monthly_when_plan_has_no_yearly_price(): void
    {
        $pricing = new PlanPricing;

        $this->assertSame('monthly', $pricing->normalizePeriod('yearly', $this->plan(499, null)));
        $this->assertSame('monthly', $pricing->normalizePeriod('yearly', null));
        $this->assertSame('yearly', $pricing->normalizePeriod('yearly', $this->plan(499, 4990)));
        $this->assertSame('monthly', $pricing->normalizePeriod('weekly', $this->plan(499, 4990)));
    }
}
