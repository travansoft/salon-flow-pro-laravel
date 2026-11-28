<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\InventoryCategory;
use App\Models\Product;

class ProductsApiTest extends InventoryApiTestCase
{
    public function test_owner_can_list_products_with_pagination_meta_and_low_stock_flag(): void
    {
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Shampoo', 'quantity_on_hand' => 2, 'reorder_level' => 10]);
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Serum', 'quantity_on_hand' => 50, 'reorder_level' => 10]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('GET', '/products');

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('data.0.name', 'Serum')
            ->assertJsonPath('data.0.is_low_stock', false)
            ->assertJsonPath('data.1.is_low_stock', true);
    }

    public function test_products_can_be_filtered_by_search_category_and_low_stock(): void
    {
        $category = InventoryCategory::factory()->create(['tenant_id' => $this->tenant->id]);
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Keratin Mask', 'category_id' => $category->id, 'quantity_on_hand' => 1, 'reorder_level' => 5]);
        Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Hair Spray', 'quantity_on_hand' => 99, 'reorder_level' => 5]);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('GET', '/products?search=kerat')->assertJsonPath('meta.total', 1);
        $api->apiJson('GET', "/products?category_id={$category->id}")->assertJsonPath('meta.total', 1);
        $api->apiJson('GET', '/products?low_stock=1')->assertJsonPath('meta.total', 1);
    }

    public function test_owner_can_create_a_product(): void
    {
        $category = InventoryCategory::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('POST', '/products', [
            'name' => 'Face Wash',
            'sku' => 'FW-1',
            'category_id' => $category->id,
            'quantity_on_hand' => 12,
            'reorder_level' => 4,
            'unit' => 'pcs',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Face Wash')
            ->assertJsonPath('data.quantity_on_hand', 12)
            ->assertJsonPath('data.category.id', $category->id);
    }

    public function test_product_creation_validates_input(): void
    {
        $response = $this->actingAsApi($this->apiUser())->apiJson('POST', '/products', ['reorder_level' => -1]);

        $response->assertStatus(422)->assertJsonValidationErrors(['name', 'reorder_level']);
    }

    public function test_owner_can_view_a_product_with_stock_history(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $api = $this->actingAsApi($this->apiUser());
        $api->apiJson('POST', "/products/{$product->id}/stock-adjustments", ['quantity_delta' => 3, 'reason' => 'Found stock']);

        $response = $api->apiJson('GET', "/products/{$product->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('history.0.reason', 'Found stock')
            ->assertJsonPath('history.0.type', 'manual');
    }

    public function test_owner_can_update_a_product(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id, 'reorder_level' => 5]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('PUT', "/products/{$product->id}", ['reorder_level' => 20, 'name' => 'Renamed']);

        $response->assertOk()->assertJsonPath('data.reorder_level', 20)->assertJsonPath('data.name', 'Renamed');
    }

    public function test_owner_can_delete_a_product(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($this->apiUser())->apiJson('DELETE', "/products/{$product->id}")->assertOk();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->actingAsApi($this->apiUser())->apiJson('GET', '/products/999999')->assertNotFound();
    }

    public function test_front_desk_can_view_but_not_create_edit_or_delete_products(): void
    {
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $api = $this->actingAsApi($this->apiUser('FrontDesk'));

        $api->apiJson('GET', '/products')->assertOk();
        $api->apiJson('POST', '/products', ['name' => 'X'])->assertForbidden();
        $api->apiJson('PUT', "/products/{$product->id}", ['name' => 'Y'])->assertForbidden();
        $api->apiJson('DELETE', "/products/{$product->id}")->assertForbidden();
    }

    public function test_stylist_without_inventory_permission_gets_403(): void
    {
        $this->actingAsApi($this->apiUser('Stylist'))->apiJson('GET', '/products')->assertForbidden();
    }

    public function test_request_without_token_gets_401(): void
    {
        $this->apiJson('GET', '/products')->assertUnauthorized();
    }
}
