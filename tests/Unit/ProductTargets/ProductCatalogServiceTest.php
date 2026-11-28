<?php

namespace Tests\Unit\ProductTargets;

use App\Enums\CatalogItemType;
use App\Models\Branch;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\ServiceComboItemRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Services\BranchContext;
use App\Services\ServiceCatalogService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ProductCatalogServiceTest extends TestCase
{
    use RefreshDatabase;

    private function catalogService(Tenant $tenant): ServiceCatalogService
    {
        $tenantContext = app(TenantContext::class);
        $tenantContext->set($tenant);
        $branchContext = app(BranchContext::class);
        $branchContext->set(Branch::factory()->create(['tenant_id' => $tenant->id]));

        $repository = Mockery::mock(ServiceRepositoryInterface::class);
        $repository->shouldReceive('create')->andReturnUsing(fn (array $data) => Service::create($data));

        return new ServiceCatalogService($repository, $tenantContext, $branchContext, Mockery::mock(ServiceComboItemRepositoryInterface::class));
    }

    public function test_create_stores_a_product_item_without_a_duration(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->for($tenant)->create();

        $product = $this->catalogService($tenant)->create([
            'name' => 'Aftercare Shampoo',
            'category_id' => ServiceCategory::factory()->product()->create(['tenant_id' => $tenant->id])->id,
            'price' => 650,
            'tax_rate' => 28,
        ], changedBy: $owner->id);

        $this->assertSame(CatalogItemType::Product, $product->type());
        $this->assertTrue($product->isProduct());
        $this->assertSame(0, $product->duration_minutes);
        $this->assertSame('28.00', $product->tax_rate);
    }

    public function test_create_defaults_to_a_service_when_no_type_is_given(): void
    {
        $tenant = Tenant::factory()->create();
        $owner = User::factory()->for($tenant)->create();

        $service = $this->catalogService($tenant)->create([
            'name' => 'Haircut',
            'price' => 499,
            'duration_minutes' => 45,
        ], changedBy: $owner->id);

        $this->assertSame(CatalogItemType::Service, $service->type());
    }
}
