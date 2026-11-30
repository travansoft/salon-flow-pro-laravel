<?php

namespace Tests\Unit\Subscriptions;

use App\Enums\PlanFeature;
use App\Services\PlanCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class PlanCatalogPricingListingTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    public function test_pricing_listing_contains_every_known_feature_label(): void
    {
        $this->setUpRegistration(false);

        $listing = app(PlanCatalogService::class)->pricingListing();

        $this->assertSame(PlanFeature::values(), array_keys($listing['features']));
        $this->assertSame('Consolidated reports', $listing['features']['consolidated_reports']);
        $this->assertNotEmpty($listing['plans']);
    }

    public function test_trial_days_matches_listing(): void
    {
        $this->setUpRegistration(false);
        $service = app(PlanCatalogService::class);

        $this->assertSame($service->publicListing()['trial_days'], $service->trialDays());
    }
}
