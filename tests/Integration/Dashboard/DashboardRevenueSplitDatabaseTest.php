<?php

namespace Tests\Integration\Dashboard;

use App\Models\Bill;
use App\Models\Service;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\Concerns\CreatesSplitRevenueBills;
use Tests\TestCase;

class DashboardRevenueSplitDatabaseTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, CreatesSplitRevenueBills, RefreshDatabase;

    public function test_voided_bills_and_manual_lines_are_handled(): void
    {
        $this->setUpTenant();
        $this->useTenantAndBranchContext();
        $this->lineOnBill(Service::factory()->product()->create(['tenant_id' => $this->tenant->id]), '999', Bill::StatusVoid);
        $this->lineOnBill(null, '250');

        $summary = app(DashboardService::class)->summaryFor(Carbon::today());

        $this->assertSame('250.00', $summary['serviceRevenue']);
        $this->assertSame('0.00', $summary['productRevenue']);
    }
}
