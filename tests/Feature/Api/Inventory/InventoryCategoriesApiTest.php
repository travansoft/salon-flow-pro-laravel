<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\InventoryCategory;
use App\Models\Product;

class InventoryCategoriesApiTest extends InventoryApiTestCase
{
    public function test_owner_can_list_categories_with_product_counts(): void
    {
        $category = InventoryCategory::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Hair']);
        Product::factory()->count(2)->create(['tenant_id' => $this->tenant->id, 'category_id' => $category->id]);

        $response = $this->actingAsApi($this->apiUser())->apiJson('GET', '/inventory-categories');

        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Hair')
            ->assertJsonPath('data.0.products_count', 2);
    }

    public function test_owner_can_create_update_and_delete_a_category(): void
    {
        $api = $this->actingAsApi($this->apiUser());

        $id = $api->apiJson('POST', '/inventory-categories', ['name' => 'Skin'])
            ->assertCreated()->json('data.id');

        $api->apiJson('PUT', "/inventory-categories/{$id}", ['name' => 'Skincare', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.name', 'Skincare')->assertJsonPath('data.is_active', false);

        $api->apiJson('DELETE', "/inventory-categories/{$id}")->assertOk();
        $this->assertSoftDeleted('inventory_categories', ['id' => $id]);
    }

    public function test_category_name_must_be_unique_and_present(): void
    {
        InventoryCategory::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Hair']);
        $api = $this->actingAsApi($this->apiUser());

        $api->apiJson('POST', '/inventory-categories', ['name' => 'Hair'])->assertStatus(422)->assertJsonValidationErrors('name');
        $api->apiJson('POST', '/inventory-categories', [])->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_unknown_category_returns_404(): void
    {
        $this->actingAsApi($this->apiUser())->apiJson('PUT', '/inventory-categories/999999', ['name' => 'X'])->assertNotFound();
    }

    public function test_front_desk_cannot_modify_categories(): void
    {
        $category = InventoryCategory::factory()->create(['tenant_id' => $this->tenant->id]);
        $api = $this->actingAsApi($this->apiUser('FrontDesk'));

        $api->apiJson('GET', '/inventory-categories')->assertOk();
        $api->apiJson('POST', '/inventory-categories', ['name' => 'New'])->assertForbidden();
        $api->apiJson('PUT', "/inventory-categories/{$category->id}", ['name' => 'New'])->assertForbidden();
        $api->apiJson('DELETE', "/inventory-categories/{$category->id}")->assertForbidden();
    }

    public function test_guest_gets_401(): void
    {
        $this->apiJson('GET', '/inventory-categories')->assertUnauthorized();
    }
}
