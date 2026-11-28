<?php

namespace Tests\Unit\Inventory;

use App\Models\Branch;
use App\Models\InventoryCategory;
use App\Models\Product;
use App\Models\StockPurchase;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\InventoryCategoryRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\StockPurchaseRepositoryInterface;
use App\Repositories\Eloquent\ProductRepository;
use App\Services\BranchContext;
use App\Services\InventoryService;
use App\Services\StockPurchaseService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class InventoryApiSupportTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set(Branch::factory()->create(['tenant_id' => $this->tenant->id]));
    }

    public function test_record_counts_delegates_each_count_to_a_single_count_correction(): void
    {
        $first = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 10]);
        $second = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 3]);
        $products = Mockery::mock(ProductRepositoryInterface::class);
        $products->shouldReceive('findById')->with($first->id)->andReturn($first);
        $products->shouldReceive('findById')->with($second->id)->andReturn($second);
        $products->shouldReceive('findForUpdate')->andReturnUsing(fn (int $id) => Product::find($id));
        $products->shouldReceive('update')->andReturnUsing(fn (Product $product, array $data) => tap($product)->update($data));
        $service = new InventoryService($products, Mockery::mock(InventoryCategoryRepositoryInterface::class), app(TenantContext::class), app(BranchContext::class));

        $result = $service->recordCounts([
            ['product_id' => $first->id, 'counted_quantity' => 7],
            ['product_id' => $second->id, 'counted_quantity' => 3],
        ], User::factory()->for($this->tenant)->create()->id);

        $this->assertCount(2, $result);
        $this->assertSame('7.00', $first->fresh()->quantity_on_hand);
        $this->assertDatabaseCount('stock_adjustments', 2);
    }

    public function test_record_counts_rejects_unknown_product(): void
    {
        $products = Mockery::mock(ProductRepositoryInterface::class);
        $products->shouldReceive('findById')->andReturn(null);
        $service = new InventoryService($products, Mockery::mock(InventoryCategoryRepositoryInterface::class), app(TenantContext::class), app(BranchContext::class));

        $this->expectException(InvalidArgumentException::class);

        $service->recordCounts([['product_id' => 1, 'counted_quantity' => 1]], 1);
    }

    public function test_record_purchases_records_one_purchase_per_item_with_shared_details(): void
    {
        $inventory = Mockery::mock(InventoryService::class);
        $inventory->shouldReceive('adjustStock')->twice();
        $repository = Mockery::mock(StockPurchaseRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->twice()
            ->with(Mockery::on(fn (array $data) => $data['supplier_name'] === 'Acme' && $data['invoice_no'] === 'A1'))
            ->andReturnUsing(fn (array $data) => new StockPurchase($data));
        $service = new StockPurchaseService($repository, $inventory, app(TenantContext::class), app(BranchContext::class));
        $a = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $b = Product::factory()->create(['tenant_id' => $this->tenant->id]);

        $purchases = $service->recordPurchases([
            ['product' => $a, 'quantity' => 2, 'unit_cost' => 10],
            ['product' => $b, 'quantity' => 3],
        ], ['supplier_name' => 'Acme', 'invoice_no' => 'A1', 'purchased_at' => now()->toDateString()], 1);

        $this->assertCount(2, $purchases);
    }

    public function test_paginate_filtered_applies_search_and_low_stock_filters(): void
    {
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Argan Oil', 'sku' => 'AO-1', 'quantity_on_hand' => 1, 'reorder_level' => 5]);
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Argan Mask', 'quantity_on_hand' => 50, 'reorder_level' => 5]);
        $repository = new ProductRepository(new Product);

        $this->assertSame(2, $repository->paginateFiltered(['search' => 'argan'], 10)->total());
        $this->assertSame(1, $repository->paginateFiltered(['search' => 'ao-1'], 10)->total());
        $this->assertSame(1, $repository->paginateFiltered(['low_stock' => true], 10)->total());
    }

    public function test_category_repository_counts_products(): void
    {
        $category = InventoryCategory::factory()->create(['tenant_id' => $this->tenant->id]);
        Product::factory()->count(3)->create(['tenant_id' => $this->tenant->id, 'category_id' => $category->id]);

        $result = app(InventoryCategoryRepositoryInterface::class)->getAllWithProductCounts();

        $this->assertSame(3, $result->first()->products_count);
    }
}
