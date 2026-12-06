<?php

namespace Tests\Regression\Subscriptions;

use App\Models\Plan;
use App\Models\Tenant;
use App\Services\PlanPricing;
use Tests\TestCase;

class YearlyPaymentUsesYearlyPriceFixTest extends TestCase
{
    public function test_yearly_payment_no_longer_charges_twelve_times_monthly_when_yearly_price_exists(): void
    {
        $plan = new Plan(['price_monthly' => 999, 'price_yearly' => 9990]);

        $quote = app(PlanPricing::class)->amountForMonths($plan, 12, new Tenant);

        $this->assertSame(9990.0, $quote['amount']);
        $this->assertNotSame(11988.0, $quote['amount']);
    }

    public function test_custom_price_ignores_the_yearly_discount(): void
    {
        $plan = new Plan(['price_monthly' => 999, 'price_yearly' => 9990]);
        $tenant = new Tenant(['custom_price' => 800]);

        $quote = app(PlanPricing::class)->amountFor($plan, 'yearly', $tenant);

        $this->assertSame(9600.0, $quote['amount']);
        $this->assertSame(0.0, $quote['saving']);
    }
}
