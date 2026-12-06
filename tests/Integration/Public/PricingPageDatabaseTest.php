<?php

namespace Tests\Integration\Public;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class PricingPageDatabaseTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    public function test_pricing_reflects_plan_price_changes_from_the_database(): void
    {
        $this->setUpRegistration(false);
        Plan::query()->where('slug', 'starter')->update(['price_monthly' => 777, 'features' => ['billing']]);

        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertSee('777');
    }
}
