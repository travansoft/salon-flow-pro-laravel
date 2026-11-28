<?php

namespace Tests\Integration\Api\Inventory;

use App\Models\Product;
use App\Models\Tenant;
use Tests\Feature\Api\Inventory\InventoryApiTestCase;

class InventoryApiDatabaseTest extends InventoryApiTestCase
{
    public function test_purchase_writes_purchase_rows_and_linked_stock_movements(): void
    {
        $user = $this->apiUser();
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 0]);

        $this->actingAsApi($user)->apiJson('POST', '/stock-purchases', [
            'supplier_name' => 'Acme',
            'purchased_at' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 6, 'unit_cost' => 20]],
        ])->assertCreated();

        $this->assertDatabaseHas('stock_purchases', ['product_id' => $product->id, 'created_by' => $user->id, 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $this->assertDatabaseHas('stock_adjustments', ['product_id' => $product->id, 'type' => 'purchase', 'quantity_delta' => 6]);
    }

    public function test_product_created_via_api_is_stored_with_tenant_and_branch(): void
    {
        $this->actingAsApi($this->apiUser())->apiJson('POST', '/products', ['name' => 'Gel', 'sku' => 'G-1'])->assertCreated();

        $this->assertDatabaseHas('products', ['name' => 'Gel', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'quantity_on_hand' => 0]);
    }

    public function test_count_records_correction_movement_for_the_difference(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 10]);

        $this->actingAsApi($this->apiUser())->apiJson('POST', '/stock-counts', ['counts' => [['product_id' => $product->id, 'counted_quantity' => 4]]])->assertOk();

        $this->assertDatabaseHas('stock_adjustments', ['product_id' => $product->id, 'type' => 'count_correction', 'quantity_delta' => -6]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity_on_hand' => 4]);
    }

    public function test_products_of_another_tenant_are_never_listed_or_reachable(): void
    {
        $other = Tenant::factory()->create();
        $foreign = Product::factory()->create(['tenant_id' => $other->id, 'name' => 'Foreign']);
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Mine']);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('GET', '/products')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Mine');
        $api->apiJson('GET', "/products/{$foreign->id}")->assertNotFound();
    }
}
