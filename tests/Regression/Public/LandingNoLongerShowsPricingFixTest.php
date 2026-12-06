<?php

namespace Tests\Regression\Public;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class LandingNoLongerShowsPricingFixTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration(false);
    }

    public function test_landing_page_no_longer_renders_plan_prices(): void
    {
        $response = $this->get($this->mainUrl('/'));

        $response->assertOk();
        foreach (Plan::query()->get() as $plan) {
            $response->assertDontSee('&#8377;'.number_format((float) $plan->price_monthly), false);
        }
    }

    public function test_pricing_page_never_lists_inactive_plans(): void
    {
        Plan::query()->update(['is_active' => false]);
        Plan::query()->where('slug', 'pro')->update(['is_active' => true]);

        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertSee('Pro')->assertDontSee('Starter')->assertDontSee('Growth');
    }
}
