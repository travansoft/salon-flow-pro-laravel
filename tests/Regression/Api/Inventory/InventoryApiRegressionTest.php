<?php

namespace Tests\Regression\Api\Inventory;

use App\Models\Product;
use Tests\Feature\Api\Inventory\InventoryApiTestCase;

class InventoryApiRegressionTest extends InventoryApiTestCase
{
    public function test_failed_item_in_multi_item_purchase_no_longer_leaves_partial_stock_changes(): void
    {
        $valid = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 5]);

        $this->actingAsApi($this->apiUser())->apiJson('POST', '/stock-purchases', [
            'purchased_at' => now()->toDateString(),
            'items' => [
                ['product_id' => $valid->id, 'quantity' => 5],
                ['product_id' => 999999, 'quantity' => 5],
            ],
        ])->assertStatus(422);

        $this->assertSame('5.00', $valid->fresh()->quantity_on_hand);
        $this->assertDatabaseCount('stock_purchases', 0);
    }

    public function test_duplicate_product_in_one_purchase_is_rejected_instead_of_double_counting(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($this->apiUser())->apiJson('POST', '/stock-purchases', [
            'purchased_at' => now()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');
    }

    public function test_updating_a_product_keeps_its_own_sku_without_unique_violation(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'sku' => 'KEEP-1']);

        $this->actingAsApi($this->apiUser())->apiJson('PUT', "/products/{$product->id}", ['sku' => 'KEEP-1', 'name' => 'Renamed'])->assertOk();
    }

    public function test_updating_a_product_cannot_take_another_products_sku(): void
    {
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'sku' => 'TAKEN']);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'sku' => 'MINE']);

        $this->actingAsApi($this->apiUser())->apiJson('PUT', "/products/{$product->id}", ['sku' => 'TAKEN'])
            ->assertStatus(422)->assertJsonValidationErrors('sku');
    }
}
