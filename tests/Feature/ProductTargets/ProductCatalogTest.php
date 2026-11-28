<?php

namespace Tests\Feature\ProductTargets;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaffProfile;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);

        $this->owner = User::factory()->for($this->tenant)->create();
        $this->owner->assignRole('Owner');
    }

    public function test_owner_can_add_a_product_with_its_own_gst_rate_and_no_duration(): void
    {
        $category = ServiceCategory::factory()->product()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->owner)->postToTenant('/services', [
            'name' => 'Aftercare Shampoo',
            'category_id' => $category->id,
            'price' => 650,
            'tax_rate' => 28,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('services', [
            'name' => 'Aftercare Shampoo',
            'category_id' => $category->id,
            'duration_minutes' => 0,
            'tax_rate' => 28,
            'tenant_id' => $this->tenant->id,
        ]);
    }

    public function test_a_service_still_needs_a_duration(): void
    {
        $category = ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->owner)->postToTenant('/services', [
            'name' => 'Haircut',
            'category_id' => $category->id,
            'price' => 499,
        ]);

        $response->assertSessionHasErrors('duration_minutes');
    }

    public function test_category_type_can_be_set_and_rejects_invalid_values(): void
    {
        $this->actingAs($this->owner)->postToTenant('/services/categories', ['name' => 'Retail', 'type' => 'product']);
        $invalid = $this->actingAs($this->owner)->postToTenant('/services/categories', ['name' => 'Mystery', 'type' => 'gadget']);

        $this->assertDatabaseHas('service_categories', ['name' => 'Retail', 'type' => 'product']);
        $invalid->assertSessionHasErrors('type');
    }

    public function test_service_list_can_be_filtered_to_products(): void
    {
        Service::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Deep Facial']);
        Service::factory()->product()->create(['tenant_id' => $this->tenant->id, 'name' => 'Aftercare Shampoo']);

        $response = $this->actingAs($this->owner)->getFromTenant('/services?type=product');

        $response->assertOk();
        $response->assertSee('Aftercare Shampoo');
        $response->assertDontSee('Deep Facial');
    }

    public function test_any_active_staff_is_eligible_for_a_product(): void
    {
        $product = Service::factory()->product()->create(['tenant_id' => $this->tenant->id]);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Haina Begum']);

        $response = $this->actingAs($this->owner)->getFromTenant("/services/{$product->id}/eligible-staff");

        $response->assertOk();
        $response->assertJsonFragment(['id' => $staff->id, 'name' => 'Haina Begum']);
    }

    public function test_appointment_service_search_excludes_products(): void
    {
        Service::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Glow Facial']);
        Service::factory()->product()->create(['tenant_id' => $this->tenant->id, 'name' => 'Glow Serum']);

        $response = $this->actingAs($this->owner)->getFromTenant('/appointments/services/search?q=Glow');

        $response->assertOk();
        $response->assertSee('Glow Facial');
        $response->assertDontSee('Glow Serum');
    }

    public function test_stylist_cannot_create_a_product(): void
    {
        $stylist = User::factory()->for($this->tenant)->create();
        $stylist->assignRole('Stylist');

        $response = $this->actingAs($stylist)->postToTenant('/services', [
            'name' => 'Aftercare Shampoo',
            'price' => 650,
        ]);

        $response->assertForbidden();
    }
}
