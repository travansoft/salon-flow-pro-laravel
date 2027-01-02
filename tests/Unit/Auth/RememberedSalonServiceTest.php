<?php

namespace Tests\Unit\Auth;

use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\RememberedSalonService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Mockery;
use Tests\TestCase;

class RememberedSalonServiceTest extends TestCase
{
    public function test_remember_queues_the_salon_cookie(): void
    {
        $service = new RememberedSalonService(Mockery::mock(TenantRepositoryInterface::class));

        $service->remember('mejora');

        $this->assertSame('mejora', Cookie::queued(RememberedSalonService::CookieName)->getValue());
    }

    public function test_current_returns_the_active_salon_named_in_the_cookie(): void
    {
        $salon = new Tenant;
        $tenants = Mockery::mock(TenantRepositoryInterface::class);
        $tenants->shouldReceive('findActiveBySlug')->once()->with('mejora')->andReturn($salon);

        $request = Request::create('/login', 'GET', [], [RememberedSalonService::CookieName => 'mejora']);

        $this->assertSame($salon, (new RememberedSalonService($tenants))->current($request));
    }

    public function test_current_is_empty_without_a_cookie(): void
    {
        $tenants = Mockery::mock(TenantRepositoryInterface::class);
        $tenants->shouldReceive('findActiveBySlug')->never();

        $this->assertNull((new RememberedSalonService($tenants))->current(Request::create('/login')));
    }

    public function test_current_forgets_a_salon_that_is_no_longer_active(): void
    {
        $tenants = Mockery::mock(TenantRepositoryInterface::class);
        $tenants->shouldReceive('findActiveBySlug')->once()->andReturnNull();

        $request = Request::create('/login', 'GET', [], [RememberedSalonService::CookieName => 'gone']);

        $this->assertNull((new RememberedSalonService($tenants))->current($request));
        $this->assertTrue(Cookie::queued(RememberedSalonService::CookieName)->isCleared());
    }
}
