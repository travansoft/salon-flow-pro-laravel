<?php

namespace Tests\Unit\SuperAdmin;

use App\Models\Plan;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Services\PlatformSettingsService;
use App\Services\SuperAdmin\PlanService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use DomainException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class PlanServiceTest extends TestCase
{
    private PlanRepositoryInterface&MockInterface $plans;

    private PlatformSettingsService&MockInterface $settings;

    private SuperAdminActivityLogger&MockInterface $logger;

    private PlanService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plans = Mockery::mock(PlanRepositoryInterface::class);
        $this->settings = Mockery::mock(PlatformSettingsService::class);
        $this->logger = Mockery::mock(SuperAdminActivityLogger::class);
        $this->service = new PlanService($this->plans, $this->settings, $this->logger);
    }

    public function test_update_logs_old_and_new_price_and_limit_values(): void
    {
        $plan = new Plan(['name' => 'Growth', 'price_monthly' => 999, 'max_users' => 10, 'max_branches' => 1]);
        $updated = new Plan(['name' => 'Growth', 'price_monthly' => 1199, 'max_users' => 15, 'max_branches' => 1]);

        $this->plans->shouldReceive('update')->once()->andReturn($updated);
        $this->logger->shouldReceive('log')
            ->once()
            ->withArgs(fn (string $action, string $description) => $action === 'plan.updated'
                && str_contains($description, 'price_monthly 999 -> 1199')
                && str_contains($description, 'max_users 10 -> 15')
                && ! str_contains($description, 'max_branches'));

        $this->service->update($plan, ['price_monthly' => 1199, 'max_users' => 15]);
    }

    public function test_update_without_tracked_changes_logs_no_diff(): void
    {
        $plan = new Plan(['name' => 'Growth', 'price_monthly' => 999]);

        $this->plans->shouldReceive('update')->once()->andReturn(new Plan(['name' => 'Growth ', 'price_monthly' => 999]));
        $this->logger->shouldReceive('log')
            ->once()
            ->withArgs(fn (string $action, string $description) => ! str_contains($description, '->'));

        $this->service->update($plan, ['name' => 'Growth ']);
    }

    public function test_unknown_features_are_dropped_on_create(): void
    {
        $this->plans->shouldReceive('create')
            ->once()
            ->withArgs(fn (array $data) => $data['features'] === ['billing', 'bridal'])
            ->andReturn(new Plan(['name' => 'X']));
        $this->logger->shouldReceive('log')->once();

        $this->service->create(['name' => 'X', 'features' => ['billing', 'warp', 'bridal']]);
    }

    public function test_delete_is_blocked_when_tenants_use_the_plan(): void
    {
        $plan = new Plan(['name' => 'Growth', 'slug' => 'growth']);
        $this->plans->shouldReceive('tenantCount')->with($plan)->andReturn(2);
        $this->plans->shouldReceive('delete')->never();

        $this->expectException(DomainException::class);

        $this->service->delete($plan);
    }

    public function test_delete_is_blocked_for_the_default_trial_plan(): void
    {
        $plan = new Plan(['name' => 'Growth', 'slug' => 'growth']);
        $this->plans->shouldReceive('tenantCount')->andReturn(0);
        $this->settings->shouldReceive('trialPlanSlug')->andReturn('growth');
        $this->plans->shouldReceive('delete')->never();

        $this->expectException(DomainException::class);

        $this->service->delete($plan);
    }

    public function test_delete_removes_an_unused_plan_and_logs_it(): void
    {
        $plan = new Plan(['name' => 'Old', 'slug' => 'old']);
        $this->plans->shouldReceive('tenantCount')->andReturn(0);
        $this->settings->shouldReceive('trialPlanSlug')->andReturn('growth');
        $this->plans->shouldReceive('delete')->once()->with($plan);
        $this->logger->shouldReceive('log')->once()->with('plan.deleted', Mockery::type('string'));

        $this->service->delete($plan);
    }
}
