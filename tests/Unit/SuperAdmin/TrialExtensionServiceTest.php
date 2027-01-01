<?php

namespace Tests\Unit\SuperAdmin;

use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\SuperAdmin\TenantSubscriptionService;
use App\Services\SuperAdmin\TrialExtensionService;
use DomainException;
use Mockery;
use Tests\TestCase;

class TrialExtensionServiceTest extends TestCase
{
    public function test_extend_delegates_for_a_running_trial(): void
    {
        $tenant = new Tenant(['subscription_status' => 'trialing', 'trial_ends_at' => now()->addDay()]);
        $tenant->id = 1;
        $admin = new PlatformAdmin;

        $subscriptions = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptions->allows(['tenantHasPayments' => false]);
        $delegate = Mockery::mock(TenantSubscriptionService::class);
        $delegate->shouldReceive('extendByDays')->once()->with($tenant, 7, 'why', $admin)->andReturn($tenant);

        $service = new TrialExtensionService($delegate, $subscriptions, Mockery::mock(TenantRepositoryInterface::class));

        $this->assertSame($tenant, $service->extend($tenant, 7, 'why', $admin));
    }

    public function test_extend_refuses_a_salon_without_a_trial(): void
    {
        $delegate = Mockery::mock(TenantSubscriptionService::class);
        $delegate->shouldReceive('extendByDays')->never();

        $service = new TrialExtensionService($delegate, Mockery::mock(SubscriptionRepositoryInterface::class), Mockery::mock(TenantRepositoryInterface::class));

        $this->expectException(DomainException::class);

        $service->extend(new Tenant(['subscription_status' => 'active']), 7, 'why', new PlatformAdmin);
    }
}
