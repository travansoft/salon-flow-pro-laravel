<?php

namespace Tests\Unit\SuperAdmin;

use App\Models\Plan;
use App\Models\Tenant;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use App\Services\PlanPricing;
use App\Services\SuperAdmin\PlatformDashboardService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class PlatformDashboardServiceTest extends TestCase
{
    private function repository(Collection $subscribers, float $revenue, float $previousRevenue, int $signups, int $converted): PlatformAnalyticsRepositoryInterface
    {
        $repository = Mockery::mock(PlatformAnalyticsRepositoryInterface::class);
        $repository->shouldReceive('tenantStatusCounts')->andReturn(['active' => $subscribers->count()]);
        $repository->shouldReceive('activeSubscribers')->andReturn($subscribers);
        $repository->shouldReceive('revenueTotal')->andReturn($revenue, $previousRevenue);
        $repository->shouldReceive('signupCount')->andReturn($signups, 0);
        $repository->shouldReceive('verifiedSignupCount')->andReturn($signups);
        $repository->shouldReceive('convertedSignupCount')->andReturn($converted);
        $repository->shouldReceive('payingTenantCount')->andReturn($converted);
        $repository->shouldReceive('signupModeCounts')->andReturn([]);
        $repository->shouldReceive('signupsByDay')->andReturn([]);
        $repository->shouldReceive('revenueByMonth')->andReturn([]);
        $repository->shouldReceive('revenueByPlan', 'revenueByMethod', 'gatewayOutcomeCounts', 'topPayers')->andReturn([]);
        $repository->shouldReceive('trialsEndingBetween', 'lapsedTenants', 'recentSignups')->andReturn(new Collection);

        return $repository;
    }

    /** @return array{0: array{0: Carbon, 1: Carbon}, 1: array{0: Carbon, 1: Carbon}} */
    private function ranges(): array
    {
        return [
            [now()->subDays(29)->startOfDay(), now()],
            [now()->subDays(59)->startOfDay(), now()->subDays(30)->startOfDay()->subSecond()],
        ];
    }

    public function test_mrr_uses_monthly_equivalent_of_yearly_billing(): void
    {
        $plan = new Plan(['name' => 'Pro', 'price_monthly' => 1000, 'price_yearly' => 9600]);
        $plan->id = 1;
        $monthly = (new Tenant(['billing_period' => 'monthly']))->setRelation('plan', $plan);
        $monthly->plan_id = 1;
        $yearly = (new Tenant(['billing_period' => 'yearly']))->setRelation('plan', $plan);
        $yearly->plan_id = 1;

        $service = new PlatformDashboardService($this->repository(new Collection([$monthly, $yearly]), 0, 0, 0, 0), new PlanPricing);
        [$range, $previous] = $this->ranges();

        $summary = $service->summary($range, $previous);

        $this->assertSame(1800.0, $summary['mrr']);
        $this->assertSame(21600.0, $summary['arr']);
        $this->assertSame(900.0, $summary['arpa']);
        $this->assertSame(2, $summary['mrrByPlan'][1]['count']);
    }

    public function test_conversion_rate_and_revenue_change_are_calculated(): void
    {
        $service = new PlatformDashboardService($this->repository(new Collection, 1500, 1000, 8, 2), new PlanPricing);
        [$range, $previous] = $this->ranges();

        $summary = $service->summary($range, $previous);

        $this->assertSame(25.0, $summary['conversionRate']);
        $this->assertSame(50.0, $summary['revenueChange']);
    }

    public function test_conversion_rate_and_change_are_null_without_data(): void
    {
        $service = new PlatformDashboardService($this->repository(new Collection, 500, 0, 0, 0), new PlanPricing);
        [$range, $previous] = $this->ranges();

        $summary = $service->summary($range, $previous);

        $this->assertNull($summary['conversionRate']);
        $this->assertNull($summary['revenueChange']);
        $this->assertSame(0.0, $summary['arpa']);
    }

    public function test_revenue_points_cover_twelve_months(): void
    {
        $service = new PlatformDashboardService($this->repository(new Collection, 0, 0, 0, 0), new PlanPricing);
        [$range, $previous] = $this->ranges();

        $summary = $service->summary($range, $previous);

        $this->assertCount(12, $summary['revenuePoints']);
        $this->assertSame(now()->format('Y-m'), $summary['revenuePoints'][11]['month']);
    }
}
