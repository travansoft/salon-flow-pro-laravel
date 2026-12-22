<?php

namespace Tests\Feature\Api\Services;

use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceProductUsage;
use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ServicesApiTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/services')->assertUnauthorized();
    }

    public function test_owner_lists_services_with_search_and_category_filter(): void
    {
        $category = ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Hair']);
        Service::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Haircut', 'category_id' => $category->id]);
        Service::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Pedicure']);
        Service::factory()->inactive()->create(['tenant_id' => $this->tenant->id, 'name' => 'Old Haircut']);

        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/services')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->apiJson('GET', '/services?search=pedi')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Pedicure');
        $this->apiJson('GET', "/services?category_id={$category->id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.category.name', 'Hair');
    }

    public function test_owner_creates_service_with_staff(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $response = $this->apiJson('POST', '/services', [
            'name' => 'Facial',
            'price' => 999,
            'duration_minutes' => 45,
            'tax_rate' => 12,
            'restrict_staff' => true,
            'staff_ids' => [$staff->id],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Facial')
            ->assertJsonPath('data.price', 999)
            ->assertJsonPath('data.tax_rate', 12)
            ->assertJsonPath('data.staff_ids.0', $staff->id);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/services', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'price', 'duration_minutes']);
    }

    public function test_combo_needs_two_components(): void
    {
        $component = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/services', [
            'name' => 'Combo',
            'is_combo' => true,
            'duration_minutes' => 60,
            'combo_items' => [['service_id' => $component->id, 'price' => 100]],
        ])->assertStatus(422)->assertJsonValidationErrors('combo_items');
    }

    public function test_owner_creates_combo_and_price_defaults_to_component_sum(): void
    {
        $first = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $second = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/services', [
            'name' => 'Combo',
            'is_combo' => true,
            'duration_minutes' => 60,
            'combo_items' => [
                ['service_id' => $first->id, 'price' => 300],
                ['service_id' => $second->id, 'price' => 200],
            ],
        ])->assertCreated()->assertJsonPath('data.price', 500)->assertJsonCount(2, 'data.combo_items');
    }

    public function test_show_returns_service_with_products_and_available_products(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $used = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        Product::factory()->create(['tenant_id' => $this->tenant->id]);
        ServiceProductUsage::factory()->create(['tenant_id' => $this->tenant->id, 'service_id' => $service->id, 'product_id' => $used->id, 'quantity_used' => 2]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', "/services/{$service->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $service->id)
            ->assertJsonPath('products.0.quantity_used', 2)
            ->assertJsonCount(1, 'available_products');
    }

    public function test_show_returns_404_for_another_tenants_service(): void
    {
        $other = Service::factory()->create();
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', "/services/{$other->id}")->assertNotFound();
    }

    public function test_owner_updates_and_disables_service(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 100]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('PUT', "/services/{$service->id}", ['price' => 250])->assertOk()->assertJsonPath('data.price', 250);
        $this->apiJson('DELETE', "/services/{$service->id}")->assertOk();

        $this->assertFalse($service->refresh()->is_active);
    }

    public function test_service_product_usage_can_be_added_updated_and_removed(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $usageId = $this->apiJson('POST', "/services/{$service->id}/products", ['product_id' => $product->id, 'quantity_used' => 1.5])
            ->assertCreated()->json('data.id');

        $this->apiJson('POST', "/services/{$service->id}/products", ['product_id' => $product->id, 'quantity_used' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('product_id');

        $this->apiJson('PUT', "/services/{$service->id}/products/{$usageId}", ['quantity_used' => 3])->assertOk()->assertJsonPath('data.quantity_used', 3);
        $this->apiJson('DELETE', "/services/{$service->id}/products/{$usageId}")->assertOk();
    }

    public function test_categories_crud_with_type(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $id = $this->apiJson('POST', '/service-categories', ['name' => 'Retail', 'type' => 'product'])
            ->assertCreated()->assertJsonPath('data.type', 'product')->json('data.id');

        $this->apiJson('GET', '/service-categories')->assertOk()->assertJsonCount(1, 'data');
        $this->apiJson('PUT', "/service-categories/{$id}", ['name' => 'Retail 2'])->assertOk()->assertJsonPath('data.name', 'Retail 2');
        $this->apiJson('POST', '/service-categories', ['name' => 'Retail 2'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->apiJson('DELETE', "/service-categories/{$id}")->assertOk();
    }

    public function test_options_lists_categories_components_and_staff(): void
    {
        ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id]);
        Service::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/services/options')
            ->assertOk()
            ->assertJsonCount(1, 'categories')
            ->assertJsonCount(1, 'component_services')
            ->assertJsonCount(1, 'staff');
    }

    public function test_front_desk_can_view_but_not_create_or_delete(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('FrontDesk'));

        $this->apiJson('GET', '/services')->assertOk();
        $this->apiJson('POST', '/services', ['name' => 'X', 'price' => 1, 'duration_minutes' => 10])->assertForbidden();
        $this->apiJson('PUT', "/services/{$service->id}", ['price' => 1])->assertForbidden();
        $this->apiJson('DELETE', "/services/{$service->id}")->assertForbidden();
        $this->apiJson('POST', '/service-categories', ['name' => 'X'])->assertForbidden();
    }

    public function test_stylist_without_services_permission_is_forbidden(): void
    {
        $this->actingAsApi($this->userWithRole('Stylist'));

        $this->apiJson('GET', '/services')->assertForbidden();
        $this->apiJson('GET', '/service-categories')->assertForbidden();
    }
}
