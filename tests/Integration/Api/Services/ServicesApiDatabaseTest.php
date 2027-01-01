<?php

namespace Tests\Integration\Api\Services;

use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ServicesApiDatabaseTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
        $this->actingAsApi($this->userWithRole('Owner'));
    }

    public function test_created_service_is_persisted_with_tenant_branch_price_history_and_staff(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $id = $this->apiJson('POST', '/services', [
            'name' => 'Hair Spa',
            'code' => 'HS1',
            'price' => 1200,
            'duration_minutes' => 60,
            'hsn_sac_code' => '9997',
            'restrict_staff' => true,
            'staff_ids' => [$staff->id],
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('services', [
            'id' => $id,
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'code' => 'HS1',
            'hsn_sac_code' => '9997',
        ]);
        $this->assertDatabaseHas('service_price_histories', ['service_id' => $id, 'price' => 1200]);
        $this->assertDatabaseHas('staff_service', ['service_id' => $id, 'staff_profile_id' => $staff->id]);
    }

    public function test_price_update_records_new_history_row(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 500]);

        $this->apiJson('PUT', "/services/{$service->id}", ['price' => 650])->assertOk();

        $this->assertDatabaseHas('service_price_histories', ['service_id' => $service->id, 'price' => 650]);
    }

    public function test_combo_items_are_persisted_and_resynced(): void
    {
        $first = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $second = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $third = Service::factory()->create(['tenant_id' => $this->tenant->id]);

        $comboId = $this->apiJson('POST', '/services', [
            'name' => 'Bridal Combo',
            'is_combo' => true,
            'duration_minutes' => 120,
            'combo_items' => [['service_id' => $first->id, 'price' => 100], ['service_id' => $second->id, 'price' => 200]],
        ])->assertCreated()->json('data.id');

        $this->apiJson('PUT', "/services/{$comboId}", [
            'is_combo' => true,
            'combo_items' => [['service_id' => $second->id, 'price' => 150], ['service_id' => $third->id, 'price' => 250]],
        ])->assertOk()->assertJsonPath('data.price', 400);

        $this->assertDatabaseMissing('service_combo_items', ['combo_service_id' => $comboId, 'component_service_id' => $first->id]);
        $this->assertDatabaseHas('service_combo_items', ['combo_service_id' => $comboId, 'component_service_id' => $third->id, 'price' => 250]);
    }

    public function test_product_category_marks_item_type_and_skips_duration_requirement(): void
    {
        $category = ServiceCategory::factory()->product()->create(['tenant_id' => $this->tenant->id]);

        $this->apiJson('POST', '/services', ['name' => 'Shampoo', 'price' => 300, 'category_id' => $category->id])
            ->assertCreated()
            ->assertJsonPath('data.type', 'product');
    }

    public function test_disable_keeps_row_but_deactivates_and_deleted_category_is_soft_deleted(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $category = ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->apiJson('DELETE', "/services/{$service->id}")->assertOk();
        $this->apiJson('DELETE', "/service-categories/{$category->id}")->assertOk();

        $this->assertDatabaseHas('services', ['id' => $service->id, 'is_active' => false]);
        $this->assertSoftDeleted('service_categories', ['id' => $category->id]);
    }

    public function test_service_product_usage_rows_are_written_with_tenant_and_branch(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

        $usageId = $this->apiJson('POST', "/services/{$service->id}/products", ['product_id' => $product->id, 'quantity_used' => 2.5])
            ->assertCreated()->json('data.id');

        $this->assertDatabaseHas('service_product_usages', [
            'id' => $usageId,
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'quantity_used' => 2.5,
        ]);

        $this->apiJson('DELETE', "/services/{$service->id}/products/{$usageId}")->assertOk();
        $this->assertDatabaseMissing('service_product_usages', ['id' => $usageId]);
    }
}
