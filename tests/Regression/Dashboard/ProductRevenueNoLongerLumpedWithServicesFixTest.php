<?php

namespace Tests\Regression\Dashboard;

use App\Models\Service;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\Concerns\CreatesSplitRevenueBills;
use Tests\TestCase;

class ProductRevenueNoLongerLumpedWithServicesFixTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, CreatesSplitRevenueBills, RefreshDatabase;

    public function test_product_sales_no_longer_count_in_service_revenue(): void
    {
        $this->setUpTenant();
        $this->useTenantAndBranchContext();
        $this->lineOnBill(Service::factory()->product()->create(['tenant_id' => $this->tenant->id]), '700');

        $summary = app(DashboardService::class)->summaryFor(Carbon::today());

        $this->assertSame('0.00', $summary['serviceRevenue']);
        $this->assertSame('700.00', $summary['productRevenue']);
    }
}
