<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\Product;
use App\Models\StockPurchase;

class StockApiTest extends InventoryApiTestCase
{
    public function test_owner_can_record_a_multi_item_purchase_and_stock_increases(): void
    {
        $shampoo = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 5]);
        $serum = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 1]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('POST', '/stock-purchases', [
            'supplier_name' => 'Acme Beauty',
            'invoice_no' => 'INV-1',
            'purchased_at' => now()->toDateString(),
            'items' => [
                ['product_id' => $shampoo->id, 'quantity' => 10, 'unit_cost' => 120],
                ['product_id' => $serum->id, 'quantity' => 4, 'unit_cost' => 50.5],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.total_cost', 1200)
            ->assertJsonPath('data.1.supplier_name', 'Acme Beauty');
        $this->assertSame('15.00', $shampoo->fresh()->quantity_on_hand);
        $this->assertSame('5.00', $serum->fresh()->quantity_on_hand);
    }

    public function test_purchase_validation_rejects_bad_items_and_future_date(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('POST', '/stock-purchases', ['purchased_at' => now()->toDateString(), 'items' => []])
            ->assertStatus(422)->assertJsonValidationErrors('items');
        $api->apiJson('POST', '/stock-purchases', [
            'purchased_at' => now()->addDay()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 0], ['product_id' => 999999, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['purchased_at', 'items.0.quantity', 'items.1.product_id']);
    }

    public function test_owner_can_list_purchases_paginated(): void
    {
        StockPurchase::factory()->count(3)->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('GET', '/stock-purchases?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_manual_adjustment_and_write_off(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 10]);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('POST', "/products/{$product->id}/stock-adjustments", ['quantity_delta' => -3, 'reason' => 'Spill'])
            ->assertOk()->assertJsonPath('data.quantity_on_hand', 7);
        $api->apiJson('POST', "/products/{$product->id}/stock-adjustments", ['type' => 'expired', 'quantity_delta' => 2])
            ->assertOk()->assertJsonPath('data.quantity_on_hand', 5);
    }

    public function test_adjustment_validation_requires_reason_for_manual_and_positive_write_off(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('POST', "/products/{$product->id}/stock-adjustments", ['quantity_delta' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('reason');
        $api->apiJson('POST', "/products/{$product->id}/stock-adjustments", ['type' => 'damaged', 'quantity_delta' => -1])
            ->assertStatus(422)->assertJsonValidationErrors('quantity_delta');
    }

    public function test_stock_count_session_overrides_quantities_in_bulk(): void
    {
        $a = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 10]);
        $b = Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 4]);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('POST', '/stock-counts', ['counts' => [
            ['product_id' => $a->id, 'counted_quantity' => 8],
            ['product_id' => $b->id, 'counted_quantity' => 6.5],
        ]])->assertOk()->assertJsonCount(2, 'data');

        $this->assertSame('8.00', $a->fresh()->quantity_on_hand);
        $this->assertSame('6.50', $b->fresh()->quantity_on_hand);
        $api->apiJson('GET', '/stock-counts')->assertOk()->assertJsonCount(2, 'data')->assertJsonStructure(['data' => [['id', 'last_counted_at', 'usage_since_count']]]);
    }

    public function test_stock_count_validates_input(): void
    {
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('POST', '/stock-counts', [])->assertStatus(422)->assertJsonValidationErrors('counts');
        $api->apiJson('POST', '/stock-counts', ['counts' => [['product_id' => 999999, 'counted_quantity' => -1]]])
            ->assertStatus(422)->assertJsonValidationErrors(['counts.0.product_id', 'counts.0.counted_quantity']);
    }

    public function test_low_stock_report_lists_only_active_low_products_and_filters_by_category(): void
    {
        Product::factory()->lowStock()->create(['tenant_id' => $this->tenant->id, 'name' => 'Low One']);
        Product::factory()->lowStock()->create(['tenant_id' => $this->tenant->id, 'is_active' => false]);
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'quantity_on_hand' => 100, 'reorder_level' => 5]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('GET', '/inventory/low-stock');

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Low One');
        $this->actingAsApi($this->apiUser())->apiJson('GET', '/inventory/low-stock?category_id=999999')->assertJsonCount(0, 'data');
    }

    public function test_acl_for_stock_endpoints(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $front = $this->actingAsApi($this->apiUser('FrontDesk'));

        $front->apiJson('GET', '/stock-purchases')->assertOk();
        $front->apiJson('GET', '/inventory/low-stock')->assertOk();
        $front->apiJson('POST', '/stock-purchases', [])->assertForbidden();
        $front->apiJson('POST', "/products/{$product->id}/stock-adjustments", ['quantity_delta' => 1, 'reason' => 'x'])->assertForbidden();
        $front->apiJson('POST', '/stock-counts', [])->assertForbidden();
    }

    public function test_guest_gets_401_on_stock_endpoints(): void
    {
        $this->apiJson('GET', '/stock-purchases')->assertUnauthorized();
        $this->apiJson('POST', '/stock-counts', [])->assertUnauthorized();
        $this->apiJson('GET', '/inventory/low-stock')->assertUnauthorized();
    }
}
