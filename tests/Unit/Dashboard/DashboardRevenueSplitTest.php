<?php

namespace Tests\Unit\Dashboard;

use App\Models\Service;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\Concerns\CreatesSplitRevenueBills;
use Tests\TestCase;

class DashboardRevenueSplitTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, CreatesSplitRevenueBills, RefreshDatabase;

    public function test_summary_splits_revenue_between_services_and_products(): void
    {
        $this->setUpTenant();
        $this->useTenantAndBranchContext();
        $this->lineOnBill(Service::factory()->create(['tenant_id' => $this->tenant->id]), '1500');
        $this->lineOnBill(Service::factory()->product()->create(['tenant_id' => $this->tenant->id]), '400');

        $summary = app(DashboardService::class)->summaryFor(Carbon::today());

        $this->assertSame('1500.00', $summary['serviceRevenue']);
        $this->assertSame('400.00', $summary['productRevenue']);
    }

    public function test_split_is_zero_when_there_are_no_bills(): void
    {
        $this->setUpTenant();
        $this->useTenantAndBranchContext();

        $summary = app(DashboardService::class)->summaryFor(Carbon::today());

        $this->assertSame('0.00', $summary['serviceRevenue']);
        $this->assertSame('0.00', $summary['productRevenue']);
    }
}
